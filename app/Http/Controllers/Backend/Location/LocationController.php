<?php

namespace App\Http\Controllers\Backend\Location;

use App\Http\Controllers\Controller;
use App\Http\Requests\Location\StoreLocation;
use App\Http\Requests\Location\UpdateLocation;
use App\Models\Language;
use App\Models\Location;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class LocationController extends Controller
{
    protected $language;

    protected $config = [
        'model' => 'Location',
        'method' => 'index',
        'seo' => [
            'index' => [
                'title' => 'lab.backend.location.title',
                'description' => 'lab.backend.location.list_title'
            ],
            'create' => [
                'title' => 'lab.backend.location.add_new',
                'description' => 'lab.backend.location.add_new'
            ],
            'edit' => [
                'title' => 'lab.backend.common.update',
                'description' => 'lab.backend.common.update'
            ]
        ]
    ];

    public function __construct()
    {
        $this->middleware(function ($request, $next) {
            $locale = app()->getLocale();
            $language = Language::where('canonical', $locale)->first();
            $this->language = $language?->id ?? 1;
            return $next($request);
        });
    }

    public function index(Request $request)
    {
        $this->config['method'] = 'index';
        
        $perpage = $request->integer('perpage', 20);
        
        $locations = Location::query()
            ->leftJoin('location_language as ll', function ($join) {
                $join->on('ll.location_id', '=', 'locations.id')
                    ->where('ll.language_id', '=', $this->language);
            })
            ->select([
                'locations.*',
                \DB::raw('COALESCE(ll.name, locations.name) as translated_name'),
            ])
            ->withCount('labs')
            ->with('languages')
            ->when($request->keyword, function($query, $keyword) {
                return $query->whereRaw('COALESCE(ll.name, locations.name) LIKE ?', ['%'.$keyword.'%']);
            })
            ->orderBy('locations.id', 'DESC')
            ->paginate($perpage)
            ->withQueryString();

        $template = 'backend.location.location.index';

        return view('backend.dashboard.layout', compact(
            'template',
            'locations'
        ))->with('config', $this->config);
    }

    public function create()
    {
        $this->config['method'] = 'create';
        
        $provinces = \App\Models\Province::orderBy('name', 'ASC')->get();
        
        $template = 'backend.location.location.store';

        return view('backend.dashboard.layout', compact(
            'template',
            'provinces'
        ))->with('config', $this->config);
    }

    public function store(StoreLocation $request)
    {
        $province = \App\Models\Province::where('code', $request->province_code)->first();
        
        $location = Location::create([
            'name' => $province->name,
            'province_code' => $request->province_code,
        ]);
        $this->syncLanguageData($location, $province->name);

        return redirect()->route('location.index')->with('success', __('messages.success.create'));
    }

    public function edit($id)
    {
        $this->config['method'] = 'edit';
        
        $model = Location::findOrFail($id);
        $provinces = \App\Models\Province::orderBy('name', 'ASC')->get();
        
        $template = 'backend.location.location.store';

        return view('backend.dashboard.layout', compact(
            'template',
            'model',
            'provinces'
        ))->with('config', $this->config);
    }

    public function update(UpdateLocation $request, $id)
    {
        $model = Location::findOrFail($id);
        $province = \App\Models\Province::where('code', $request->province_code)->first();
        
        $model->update([
            'name' => $province->name,
            'province_code' => $request->province_code,
        ]);
        $this->syncLanguageData($model, $province->name);

        return redirect()->route('location.index')->with('success', __('messages.success.update'));
    }

    public function delete($id)
    {
        $model = Location::findOrFail($id);
        
        // Kiểm tra xem location có đang được sử dụng bởi lab nào không
        if ($model->labs()->count() > 0) {
            return redirect()->route('location.index')->with('error', __('messages.error.delete_has_relation'));
        }
        
        $model->delete();

        return redirect()->route('location.index')->with('success', __('messages.success.delete'));
    }

    private function syncLanguageData(Location $location, string $name): void
    {
        $languageId = $this->language ?? 1;
        if (!$languageId) {
            return;
        }

        $payload = [
            'name' => $name,
            'description' => null,
            'content' => null,
            'canonical' => Str::slug($name),
            'meta_title' => $name,
            'meta_keyword' => $name,
            'meta_description' => null,
            'url' => null,
        ];

        $existing = $location->languages()->where('language_id', $languageId)->exists();
        if ($existing) {
            $location->languages()->updateExistingPivot($languageId, $payload);
            return;
        }

        $location->languages()->attach($languageId, $payload);
    }
}

