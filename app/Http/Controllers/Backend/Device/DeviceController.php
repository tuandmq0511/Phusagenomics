<?php

namespace App\Http\Controllers\Backend\Device;

use App\Http\Controllers\Controller;
use App\Http\Requests\Device\StoreDevice;
use App\Http\Requests\Device\UpdateDevice;
use App\Models\Device;
use App\Models\Lab;
use App\Models\Language;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class DeviceController extends Controller
{
    protected $language;

    protected $config = [
        'model' => 'Device',
        'method' => 'index',
        'seo' => [
            'index' => [
                'title' => 'lab.backend.device.title',
                'description' => 'lab.backend.device.list_title'
            ],
            'create' => [
                'title' => 'lab.backend.device.add_device',
                'description' => 'lab.backend.device.add_device'
            ],
            'edit' => [
                'title' => 'lab.backend.common.update',
                'description' => 'lab.backend.common.update'
            ]
        ]
    ];

    protected function localizeSeo(): void
    {
        $this->config['seo']['index']['title'] = __('lab.backend.device.title');
        $this->config['seo']['index']['description'] = __('lab.backend.device.list_title');
        $this->config['seo']['create']['title'] = __('lab.backend.device.add_device');
        $this->config['seo']['create']['description'] = __('lab.backend.device.add_device');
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
        
        $devices = Device::query()
            ->leftJoin('device_language as dl', function ($join) {
                $join->on('dl.device_id', '=', 'devices.id')
                    ->where('dl.language_id', '=', $this->language);
            })
            ->select([
                'devices.*',
                \DB::raw('COALESCE(dl.name, devices.name) as translated_name'),
                \DB::raw('COALESCE(dl.description, devices.description) as translated_description'),
            ])
            ->with(['labs', 'languages'])
            ->when($request->keyword, function($query, $keyword) {
                return $query->whereRaw('COALESCE(dl.name, devices.name) LIKE ?', ['%'.$keyword.'%']);
            })
            ->when($request->lab_id, function($query, $labId) {
                return $query->whereHas('labs', function($q) use ($labId) {
                    $q->where('labs.id', $labId);
                });
            })
            ->when($request->status, function($query, $status) {
                return $query->where('status', $status);
            })
            ->orderBy('devices.id', 'DESC')
            ->paginate($perpage)
            ->withQueryString();

        $labs = Lab::all();

        $template = 'backend.lab.device.index';

        return view('backend.dashboard.layout', compact(
            'template',
            'devices',
            'labs'
        ))->with('config', $this->config);
    }

    public function create()
    {
        $this->localizeSeo();
        $this->config['method'] = 'create';
        
        $labs = Lab::all();
        $template = 'backend.lab.device.store';

        return view('backend.dashboard.layout', compact(
            'template',
            'labs'
        ))->with('config', $this->config);
    }

    public function store(StoreDevice $request)
    {
        $device = Device::create([
            'name' => $request->name,
            'price' => $request->price,
            'status' => $request->status,
            'description' => $request->description,
        ]);
        $this->syncLanguageData($device, $request);

        // Sync selected labs
        if ($request->has('lab_ids') && is_array($request->lab_ids)) {
            $device->labs()->sync($request->lab_ids);
        }

        return redirect()->route('device.index')->with('success', __('messages.success.create'));
    }

    public function edit($id)
    {
        $this->localizeSeo();
        $this->config['method'] = 'edit';
        
        $model = Device::with('labs')->findOrFail($id);
        $labs = Lab::all();
        $template = 'backend.lab.device.store';

        return view('backend.dashboard.layout', compact(
            'template',
            'model',
            'labs'
        ))->with('config', $this->config);
    }

    public function update(UpdateDevice $request, $id)
    {
        $device = Device::findOrFail($id);
        
        $device->update([
            'name' => $request->name,
            'price' => $request->price,
            'status' => $request->status,
            'description' => $request->description,
        ]);
        $this->syncLanguageData($device, $request);

        // Sync selected labs
        if ($request->has('lab_ids') && is_array($request->lab_ids)) {
            $device->labs()->sync($request->lab_ids);
        } else {
            $device->labs()->sync([]);
        }

        return redirect()->route('device.index')->with('success', __('messages.success.update'));
    }

    public function delete($id)
    {
        $device = Device::findOrFail($id);
        $device->delete();

        return redirect()->route('device.index')->with('success', __('messages.success.delete'));
    }

    private function syncLanguageData(Device $device, Request $request): void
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
            'canonical' => Str::slug($name ?: ('device-' . $device->id)),
            'meta_title' => $name,
            'meta_keyword' => $name,
            'meta_description' => $description,
            'url' => null,
        ];

        $existing = $device->languages()->where('language_id', $languageId)->exists();
        if ($existing) {
            $device->languages()->updateExistingPivot($languageId, $payload);
            return;
        }
        $device->languages()->attach($languageId, $payload);
    }
}