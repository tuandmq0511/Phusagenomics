<?php
namespace App\Http\Controllers\Backend;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\ChemicalSupply;
use App\Models\Language;
use Illuminate\Support\Str;

class ChemicalSuppliesController extends Controller
{
    protected $language;

    public function __construct()
    {
        $this->middleware(function ($request, $next) {
            $locale = app()->getLocale();
            $language = Language::where('canonical', $locale)->first();
            $this->language = $language?->id ?? 1;
            return $next($request);
        });
    }

    public function index()
    {
        $supplies = ChemicalSupply::query()
            ->leftJoin('chemical_supply_language as csl', function ($join) {
                $join->on('csl.chemical_supply_id', '=', 'chemical_supplies.id')
                    ->where('csl.language_id', '=', $this->language);
            })
            ->select([
                'chemical_supplies.*',
                \DB::raw('COALESCE(csl.name, chemical_supplies.name) as translated_name'),
                \DB::raw('COALESCE(csl.description, chemical_supplies.description) as translated_description'),
            ])
            ->with('languages')
            ->orderByDesc('chemical_supplies.id')
            ->get();
        return view('backend.chemical-supplies.index', compact('supplies'));
    }

    public function create()
    {
        return view('backend.chemical-supplies.create');
    }

    public function store(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'price' => 'required|integer|min:0',
            'description' => 'nullable|string',
            'status' => 'boolean',
        ]);
        $supply = ChemicalSupply::create($request->only('name', 'price', 'description', 'status'));
        $this->syncLanguageData($supply, $request);
        return redirect()->route('chemical-supplies.index')->with('success', __('chemical.backend.success_create'));
    }

    public function edit($id)
    {
        $supply = ChemicalSupply::findOrFail($id);
        return view('backend.chemical-supplies.edit', compact('supply'));
    }

    public function update(Request $request, $id)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'price' => 'required|integer|min:0',
            'description' => 'nullable|string',
            'status' => 'boolean',
        ]);
        $supply = ChemicalSupply::findOrFail($id);
        $supply->update($request->only('name', 'price', 'description', 'status'));
        $this->syncLanguageData($supply, $request);
        return redirect()->route('chemical-supplies.index')->with('success', __('chemical.backend.success_update'));
    }

    public function destroy($id)
    {
        $supply = ChemicalSupply::findOrFail($id);
        $supply->delete();
        return redirect()->route('chemical-supplies.index')->with('success', __('chemical.backend.success_delete'));
    }

    private function syncLanguageData(ChemicalSupply $supply, Request $request): void
    {
        $languageId = $this->language ?? 1;
        if (!$languageId) {
            return;
        }

        $name = $request->input('name');
        $description = $request->input('description');
        $payload = [
            'name' => $name,
            'description' => $description,
            'content' => null,
            'canonical' => Str::slug($name ?: ('chemical-supply-' . $supply->id)),
            'meta_title' => $name,
            'meta_keyword' => $name,
            'meta_description' => $description,
            'url' => null,
        ];

        $existing = $supply->languages()->where('language_id', $languageId)->exists();
        if ($existing) {
            $supply->languages()->updateExistingPivot($languageId, $payload);
            return;
        }

        $supply->languages()->attach($languageId, $payload);
    }
} 