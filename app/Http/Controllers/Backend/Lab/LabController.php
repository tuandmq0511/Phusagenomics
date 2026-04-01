<?php

namespace App\Http\Controllers\Backend\Lab;

use App\Http\Controllers\Controller;
use App\Http\Requests\Lab\StoreLab;
use App\Http\Requests\Lab\UpdateLab;
use App\Models\Lab;
use App\Models\Language;
use App\Models\Location;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class LabController extends Controller
{
    protected $language;

    protected $config = [
        'model' => 'Lab',
        'method' => 'index',
        'seo' => [
            'index' => [
                'title' => 'lab.backend.lab.title',
                'description' => 'lab.backend.lab.list_title'
            ],
            'create' => [
                'title' => 'lab.backend.lab.add_room',
                'description' => 'lab.backend.lab.add_room'
            ],
            'edit' => [
                'title' => 'lab.backend.common.update',
                'description' => 'lab.backend.common.update'
            ]
        ]
    ];

    protected function localizeSeo(): void
    {
        $this->config['seo']['index']['title'] = __('lab.backend.lab.title');
        $this->config['seo']['index']['description'] = __('lab.backend.lab.list_title');
        $this->config['seo']['create']['title'] = __('lab.backend.lab.add_room');
        $this->config['seo']['create']['description'] = __('lab.backend.lab.add_room');
        $this->config['seo']['edit']['title'] = __('lab.backend.common.update');
        $this->config['seo']['edit']['description'] = __('lab.backend.common.update');
    }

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
        $this->localizeSeo();
        $this->config['method'] = 'index';
        
        $perpage = $request->integer('perpage', 20);
        
        $labs = Lab::query()
            ->leftJoin('lab_language as ll', function ($join) {
                $join->on('ll.lab_id', '=', 'labs.id')
                    ->where('ll.language_id', '=', $this->language);
            })
            ->select([
                'labs.*',
                \DB::raw('COALESCE(ll.name, labs.name) as translated_name'),
                \DB::raw('COALESCE(ll.description, labs.description) as translated_description'),
            ])
            ->with(['location', 'devices', 'languages'])
            ->when($request->keyword, function($query, $keyword) {
                return $query->whereRaw('COALESCE(ll.name, labs.name) LIKE ?', ['%'.$keyword.'%']);
            })
            ->when($request->location_id, function($query, $locationId) {
                return $query->where('location_id', $locationId);
            })
            ->orderBy('labs.id', 'DESC')
            ->paginate($perpage)
            ->withQueryString();

        $locations = Location::all();

        $template = 'backend.lab.lab.index';

        return view('backend.dashboard.layout', compact(
            'template',
            'labs',
            'locations'
            
        ))->with('config', $this->config);

        // return view('backend.lab.lab.index', compact(
        //     'labs',
        //     'locations'
        // ))->with('config', $this->config);
    }

    public function create()
    {
        $this->localizeSeo();
        $this->config['method'] = 'create';
        
        $locations = Location::all();

        $template = 'backend.lab.lab.store';
        
    

        return view('backend.dashboard.layout', compact(
            'template',
            'locations'
        ))->with('config', $this->config);
    }

    public function store(StoreLab $request)
    {
        $lab = Lab::create([
            'name' => $request->name,
            'location_id' => $request->location_id,
            'description' => $request->description,
            'address' => $request->address,
            'latitude' => $request->latitude,
            'longitude' => $request->longitude,
            'google_maps_url' => $request->google_maps_url,
        ]);

        $this->syncLanguageData($lab, $request);

        // Tự động tạo 3 thiết bị cho mỗi lab (với quan hệ nhiều-nhiều)
        // for ($i = 1; $i <= 3; $i++) {
        //     $device = \App\Models\Device::create([
        //         'name' => "Máy {$i} - {$lab->name}",
        //         'price' => 100000,
        //         'status' => 'active',
        //         'description' => 'Thiết bị tự động tạo'
        //     ]);
        //     $lab->devices()->attach($device->id);
        // }
        // Note: Đã comment vì tạo device nên thông qua Device Management để chọn nhiều labs

        return redirect()->route('lab.index')->with('success', __('messages.success.create'));
    }

    public function edit($id)
    {
        $this->localizeSeo();
        $this->config['method'] = 'edit';
        
        $model = Lab::query()
            ->leftJoin('lab_language as ll', function ($join) {
                $join->on('ll.lab_id', '=', 'labs.id')
                    ->where('ll.language_id', '=', $this->language);
            })
            ->select([
                'labs.*',
                \DB::raw('COALESCE(ll.name, labs.name) as name'),
                \DB::raw('COALESCE(ll.description, labs.description) as description'),
            ])
            ->with(['devices', 'languages'])
            ->findOrFail($id);
        $locations = Location::all();
        
        // return view('backend.lab.lab.store', compact(
        //     'model',
        //     'locations'
        // ))->with('config', $this->config);
        $template = 'backend.lab.lab.store';
        
    

        return view('backend.dashboard.layout', compact(
            'template',
            'model',
            'locations'
        ))->with('config', $this->config);
    }

    public function update(UpdateLab $request, $id)
    {
        $lab = Lab::findOrFail($id);
        
        $lab->update([
            'name' => $request->name,
            'location_id' => $request->location_id,
            'description' => $request->description,
            'address' => $request->address,
            'latitude' => $request->latitude,
            'longitude' => $request->longitude,
            'google_maps_url' => $request->google_maps_url,
            'staff_name' => $request->staff_name,
            'staff_phone' => $request->staff_phone,
            'staff_email' => $request->staff_email,
        ]);

        $this->syncLanguageData($lab, $request);

        return redirect()->route('lab.index')->with('success', __('messages.success.update'));
    }

    public function delete($id)
    {
        $lab = Lab::findOrFail($id);
        $lab->delete();

        return redirect()->route('lab.index')->with('success', __('messages.success.delete'));
    }

    private function syncLanguageData(Lab $lab, Request $request): void
    {
        if (!$this->language) {
            return;
        }

        $payload = [
            'name' => $request->input('name'),
            'description' => $request->input('description'),
            'content' => null,
            'canonical' => Str::slug($request->input('name', 'lab-' . $lab->id)),
            'meta_title' => $request->input('name'),
            'meta_keyword' => $request->input('name'),
            'meta_description' => $request->input('description'),
            'url' => null,
        ];

        $existing = $lab->languages()->where('language_id', $this->language)->exists();
        if ($existing) {
            $lab->languages()->updateExistingPivot($this->language, $payload);
            return;
        }

        $lab->languages()->attach($this->language, $payload);
    }
}