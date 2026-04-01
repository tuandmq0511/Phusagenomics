<?php

namespace App\Http\Controllers\Backend;

use App\Http\Controllers\Controller;
use App\Models\OligoSetting;
use Illuminate\Http\Request;

class OligoSettingController extends Controller
{
    public function index()
    {
        // Auto-create 9 default oligo types if they don't exist
        $this->ensureDefaultOligoTypes();
        $this->updateHiODSettingsIfNeeded();
        $tabs = $this->getTabsData();
        return view('backend.oligo.settings.index', compact('tabs'));
    }

    public function modifications()
    {
        // Get all modification types from database
        $modificationTypes = $this->getModificationTypes();
        return view('backend.oligo.settings.modifications', compact('modificationTypes'));
    }



    public function edit(string $productType)
    {
        $setting = OligoSetting::where('product_type', $productType)->first();
        
        if (!$setting) {
            // Redirect to index with error - admin must create settings manually
            return redirect()
                ->route('admin.oligo-settings.index')
                ->with('error', __('messages.error.oligo_setting_not_found') . $productType . '. ' . __('oligo.backend.settings.please_create_new'));
        }
        
        // Force refresh from database to get latest data
        $setting->refresh();
        
        // Debug logging
        \Illuminate\Support\Facades\Log::info('OligoSetting edit view', [
            'product_type' => $productType,
            'setting_id' => $setting->id,
            'setting_data' => $setting->toArray(),
            'items_count' => count($setting->items ?? []),
            'extras_count' => count($setting->extras ?? [])
        ]);
        
        return view('backend.oligo.settings.edit', compact('setting'));
    }

    public function update(Request $request, string $productType)
    {
        // Debug logging
        \Illuminate\Support\Facades\Log::info('OligoSetting update request', [
            'product_type' => $productType,
            'request_data' => $request->all(),
            'user_id' => auth()->id(),
            'user_email' => currentAdminUser() ? currentAdminUser()->email : null,
            'method' => $request->method(),
            'url' => $request->url(),
            'headers' => $request->headers->all()
        ]);
        
        try {
            $request->validate([
                'code_chars' => 'nullable|string',
                'name_min' => 'required|integer|min:1|max:100',
                'name_max' => 'required|integer|min:1|max:200|gte:name_min',
                'items' => 'required|array|min:1',
                'items.*.label' => 'required|string|max:150',
                'items.*.min' => 'nullable',
                'items.*.max' => 'nullable',
                'items.*.od' => 'nullable|string|max:100',
                'items.*.purity' => 'nullable|string|max:20',
                'items.*.tat' => 'nullable|string|max:50',
                'items.*.unit_price' => 'nullable',
                'extras' => 'nullable|array',
                'dry_form_surcharge' => 'nullable|integer|min:0',
                'packaging_fee' => 'nullable|integer|min:0',
                'packaging_fee_threshold' => 'nullable|integer|min:0',
                'enable_modifications' => 'nullable|boolean',
            ]);
        } catch (\Illuminate\Validation\ValidationException $e) {
            \Illuminate\Support\Facades\Log::error('OligoSetting validation failed', [
                'product_type' => $productType,
                'errors' => $e->errors(),
                'request_data' => $request->all()
            ]);
            throw $e;
        }

        $setting = OligoSetting::firstOrCreate(
            ['product_type' => $productType]
        );

        // Normalize items and extras
        $items = $this->normalizeItems($request->input('items', []));

        $extras = $this->normalizeExtras($request->input('extras', []), $productType);
        
        // Add enable_modifications flag
        if ($request->has('enable_modifications')) {
            $extras['enable_modifications'] = (bool) $request->input('enable_modifications');
        }

        // Debug logging before update
        \Illuminate\Support\Facades\Log::info('OligoSetting before update', [
            'product_type' => $productType,
            'setting_id' => $setting->id,
            'current_items' => $setting->items,
            'new_items' => $items,
            'current_extras' => $setting->extras,
            'new_extras' => $extras
        ]);

        $updateData = [
            'code_chars' => $request->input('code_chars'),
            'name_min' => $request->integer('name_min'),
            'name_max' => $request->integer('name_max'),
            'items' => $items,
            'extras' => $extras,
            'dry_form_surcharge' => $request->input('dry_form_surcharge') ? (int) $request->input('dry_form_surcharge') : null,
            'packaging_fee' => $request->input('packaging_fee') ? (int) $request->input('packaging_fee') : null,
            'packaging_fee_threshold' => $request->input('packaging_fee_threshold') ? (int) $request->input('packaging_fee_threshold') : null,
        ];

        // Debug logging update data
        \Illuminate\Support\Facades\Log::info('OligoSetting update data', [
            'product_type' => $productType,
            'update_data' => $updateData
        ]);

        $result = $setting->update($updateData);

        // Debug logging update result
        \Illuminate\Support\Facades\Log::info('OligoSetting update result', [
            'product_type' => $productType,
            'update_result' => $result,
            'setting_after_update' => $setting->fresh()->toArray()
        ]);

        // Debug logging after successful update
        \Illuminate\Support\Facades\Log::info('OligoSetting updated successfully', [
            'product_type' => $productType,
            'setting_id' => $setting->id,
            'updated_data' => [
                'code_chars' => $request->input('code_chars'),
                'name_min' => $request->integer('name_min'),
                'name_max' => $request->integer('name_max'),
                'items_count' => count($items),
                'extras_keys' => array_keys($extras)
            ]
        ]);

        return redirect()
            ->route('admin.oligo-settings.index')
            ->with('success', __('messages.success.update'));
    }



    /**
     * Ensure all 9 default oligo types exist in database
     */
    private function ensureDefaultOligoTypes(): void
    {
        $productTypes = ['premium', 'long', 'hiod', 'genomic', 'osp', 'gspga', 'endo_exo', 'single_fluor', 'probe'];
        
        foreach ($productTypes as $type) {
            if (!OligoSetting::where('product_type', $type)->exists()) {
                $defaultConfig = $this->getDefaultConfig($type);
                OligoSetting::create($defaultConfig);
                \Illuminate\Support\Facades\Log::info('Created default oligo setting', ['product_type' => $type]);
            }
        }
    }

    /**
     * Get default configuration for a product type
     */
    private function getDefaultConfig(string $productType): array
    {
        $common = [
            'product_type' => $productType,
            'code_chars' => "A, T, C, G, Y, R, W, S, K, M, D, V, H, B, X, N",
            'name_min' => 3,
            'name_max' => 15,
            'items' => $this->getDefaultItems($productType),
            'extras' => [],
        ];

        // Add default modification types
        $common['extras'] = [
            'modifications' => [
                ['[I]', '2\'-deoxyInosine', 25000],
                ['[O]', '5-Methyl-dC', 30000],
                ['[U]', '2\'-DeoxyUridine', 25000],
                ['[BHQ1dT]', 'BHQ1dT', 40000],
                ['[A-LA]', 'A-Locked nucleic acid', 50000],
                ['[T-LA]', 'T-Locked nucleic acid', 50000],
                ['[G-LA]', 'G-Locked nucleic acid', 50000],
                ['[C-LA]', 'C-Locked nucleic acid', 50000],
                ['(S)', 'Sulfuziration', 35000],
            ],
            'enable_modifications' => false // Default disabled
        ];

        // Add specific modifications for endo_exo
        if ($productType === 'endo_exo') {
            $common['extras']['mod5'] = [
                ['/5Phos/', '5\' Phosphate', 50000],
                ['/5AmMC6/', '5\' Amino Modifier C6', 75000],
                ['/5Biosg/', '5\' Biotin', 100000],
                ['/5Cy5/', '5\' Cy5', 150000],
                ['/5FAM/', '5\' FAM', 120000],
            ];
            $common['extras']['mod3'] = [
                ['/3Phos/', '3\' Phosphate', 50000],
                ['/3AmMC7/', '3\' Amino Modifier C7', 75000],
                ['/3Biosg/', '3\' Biotin', 100000],
                ['/3Cy5/', '3\' Cy5', 150000],
                ['/3FAM/', '3\' FAM', 120000],
            ];
        }

        return $common;
    }

    /**
     * Update HiOD settings if they don't have proper items configured
     */
    private function updateHiODSettingsIfNeeded(): void
    {
        $hiodSetting = OligoSetting::where('product_type', 'hiod')->first();
        
        if ($hiodSetting && (empty($hiodSetting->items) || count($hiodSetting->items) == 0)) {
            $hiodSetting->update([
                'items' => $this->getDefaultItems('hiod'),
                'dry_form_surcharge' => 50000, // Default dry form surcharge for HiOD
                'packaging_fee' => 0,
                'packaging_fee_threshold' => 0
            ]);
            
            \Illuminate\Support\Facades\Log::info('Updated HiOD settings with default items');
        }
    }

    /**
     * Get default items for a product type
     */
    private function getDefaultItems(string $productType): array
    {
        switch ($productType) {
            case 'hiod':
                return [
                    [
                        'code' => 'HiOD Oligo.01.30',
                        'label' => 'HiOD Oligo.01.30',
                        'min' => 6,
                        'max' => 30,
                        'od' => '1.5+',
                        'purity' => '100%',
                        'tat' => '48h',
                        'unit_price' => 17300,
                        'surcharge' => 0
                    ],
                    [
                        'code' => 'HiOD Oligo.31.65',
                        'label' => 'HiOD Oligo.31.65',
                        'min' => 31,
                        'max' => 65,
                        'od' => '1.5+',
                        'purity' => '100%',
                        'tat' => '48h',
                        'unit_price' => 23100,
                        'surcharge' => 0
                    ]
                ];
            
            case 'premium':
                return [
                    [
                        'code' => 'PremiumOligo.01',
                        'label' => 'PremiumOligo.01',
                        'min' => 15,
                        'max' => 35,
                        'od' => '1.5+',
                        'purity' => '100%',
                        'tat' => '48h',
                        'unit_price' => 4700,
                        'surcharge' => 0
                    ],
                    [
                        'code' => 'PremiumOligo.02',
                        'label' => 'PremiumOligo.02',
                        'min' => 36,
                        'max' => 75,
                        'od' => '1.5+',
                        'purity' => '100%',
                        'tat' => '48h',
                        'unit_price' => 6300,
                        'surcharge' => 0
                    ]
                ];
            
            case 'long':
                return [
                    [
                        'code' => 'LongOligo.01',
                        'label' => 'LongOligo.01',
                        'min' => 76,
                        'max' => 120,
                        'od' => '1.5+',
                        'purity' => '100%',
                        'tat' => '96h',
                        'unit_price' => 12600,
                        'surcharge' => 0
                    ]
                ];
            
            default:
                return [];
        }
    }

    /**
     * Get all modification types from database
     */
    private function getModificationTypes(): array
    {
        // Get modification types from any oligo setting (they should be the same across all types)
        $setting = OligoSetting::whereNotNull('extras->modifications')->first();
        
        if ($setting && isset($setting->extras['modifications'])) {
            return $setting->extras['modifications'];
        }
        
        // Return default modification types if none found
        return [
            ['[I]', '2\'-deoxyInosine', 25000],
            ['[O]', '5-Methyl-dC', 30000],
            ['[U]', '2\'-DeoxyUridine', 25000],
            ['[BHQ1dT]', 'BHQ1dT', 40000],
            ['[A-LA]', 'A-Locked nucleic acid', 50000],
            ['[T-LA]', 'T-Locked nucleic acid', 50000],
            ['[G-LA]', 'G-Locked nucleic acid', 50000],
            ['[C-LA]', 'C-Locked nucleic acid', 50000],
            ['(S)', 'Sulfuziration', 35000],
        ];
    }

    /**
     * Update modification types for all oligo settings
     */
    public function updateModifications(Request $request)
    {
        $request->validate([
            'modifications' => 'required|array|min:1',
            'modifications.*.code' => 'required|string|max:50',
            'modifications.*.description' => 'required|string|max:200',
            'modifications.*.price' => 'required|integer|min:0',
        ]);

        $modifications = [];
        foreach ($request->input('modifications') as $mod) {
            $modifications[] = [
                $mod['code'],
                $mod['description'],
                (int) $mod['price']
            ];
        }

        // Update all oligo settings with new modification types
        OligoSetting::whereNotNull('extras')->chunk(100, function ($settings) use ($modifications) {
            foreach ($settings as $setting) {
                $extras = $setting->extras ?? [];
                $extras['modifications'] = $modifications;
                $setting->update(['extras' => $extras]);
            }
        });

        return redirect()
            ->route('admin.oligo-settings.modifications')
            ->with('success', __('messages.success.update'));
    }

    /**
     * Get modification types for API
     */
    public function getModificationTypesApi()
    {
        $modificationTypes = $this->getModificationTypes();
        
        $formatted = [];
        foreach ($modificationTypes as $mod) {
            $formatted[] = [
                'code' => $mod[0],
                'description' => $mod[1],
                'price' => (int) $mod[2]
            ];
        }
        
        return response()->json([
            'success' => true,
            'data' => $formatted
        ]);
    }

    /**
     * Check if modification is enabled for specific oligo type
     */
    public function checkModificationEnabled($oligoType)
    {
        $setting = OligoSetting::where('product_type', $oligoType)->first();
        
        if (!$setting) {
            return response()->json([
                'success' => false,
                'enabled' => false,
                'message' => 'Oligo type not found'
            ]);
        }
        
        $enabled = data_get($setting->extras, 'enable_modifications', false);
        
        return response()->json([
            'success' => true,
            'enabled' => (bool) $enabled
        ]);
    }

    private function getTabsData(): array
    {
        $tabs = [];
        $productTypes = ['premium', 'long', 'hiod', 'genomic', 'osp', 'gspga', 'endo_exo', 'single_fluor', 'probe'];
        
        foreach ($productTypes as $type) {
            $setting = OligoSetting::where('product_type', $type)->first();
            
            if ($setting) {
                // Lấy dữ liệu từ database
                $tabs[$type] = [
                    'title' => ucfirst($type),
                    'code' => $setting->code_chars ?? 'A, T, C, G, Y, R, W, S, K, M, D, V, H, B, X, N',
                    'name_length' => ($setting->name_min ?? 3) . ' - ' . ($setting->name_max ?? 15),
                    'columns' => [
                        __('oligo.backend.settings.item_col'),
                        __('oligo.backend.settings.length_col'),
                        __('oligo.backend.settings.guarantee_col'),
                        __('oligo.backend.settings.normalizing_col'),
                        __('oligo.backend.settings.turnaround_col'),
                        __('oligo.backend.settings.pricing_col'),
                        __('oligo.backend.settings.surcharge_col'),
                    ],
                    'rows' => $this->formatItemsForDisplay($setting->items ?? []),
                    'surcharges' => $this->formatSurchargesForDisplay($setting),
                ];
                
                // Thêm extras nếu có
                if ($setting->extras) {
                    if ($type === 'endo_exo' && isset($setting->extras['mod5'])) {
                        $tabs[$type]['mod5'] = $setting->extras['mod5'];
                    }
                    if ($type === 'endo_exo' && isset($setting->extras['mod3'])) {
                        $tabs[$type]['mod3'] = $setting->extras['mod3'];
                    }
                    if (in_array($type, ['single_fluor', 'probe']) && isset($setting->extras['fee_list'])) {
                        $tabs[$type]['fee_list'] = $setting->extras['fee_list'];
                    }
                    if (isset($setting->extras['modifications'])) {
                        $tabs[$type]['modifications'] = $setting->extras['modifications'];
                    }
                    // Add modification status
                    $tabs[$type]['enable_modifications'] = isset($setting->extras['enable_modifications']) 
                        ? (bool) $setting->extras['enable_modifications'] 
                        : false;
                } else {
                    $tabs[$type]['enable_modifications'] = false;
                }
            } else {
                // Nếu chưa có setting, hiển thị thông báo tạo mới
                $tabs[$type] = [
                    'title' => ucfirst($type),
                    'code' => __('messages.error.no_data_available'),
                    'name_length' => __('messages.error.no_data_available'),
                    'columns' => [
                        __('oligo.backend.settings.item_col'),
                        __('oligo.backend.settings.length_col'),
                        __('oligo.backend.settings.guarantee_col'),
                        __('oligo.backend.settings.normalizing_col'),
                        __('oligo.backend.settings.turnaround_col'),
                        __('oligo.backend.settings.pricing_col'),
                        __('oligo.backend.settings.surcharge_col'),
                    ],
                    'rows' => [[__('oligo.backend.settings.no_data'), __('oligo.backend.settings.no_data'), __('oligo.backend.settings.no_data'), __('oligo.backend.settings.no_data'), __('oligo.backend.settings.no_data'), __('oligo.backend.settings.no_data'), __('oligo.backend.settings.no_data')]],
                    'no_data' => true,
                    'enable_modifications' => false,
                ];
            }
        }
        
        return $tabs;
    }
    
    /**
     * Format items data for display in tabs
     */
    private function formatItemsForDisplay(array $items): array
    {
        if (empty($items)) {
            return [[__('oligo.backend.settings.no_data'), __('oligo.backend.settings.no_data'), __('oligo.backend.settings.no_data'), __('oligo.backend.settings.no_data'), __('oligo.backend.settings.no_data'), __('oligo.backend.settings.no_data'), __('oligo.backend.settings.no_data')]];
        }
        
        return collect($items)->map(function($item) {
            return [
                $item['label'] ?? __('oligo.backend.settings.na'),
                ($item['min'] ?? 0) . ' - ' . ($item['max'] ?? 0),
                $item['od'] ?? __('oligo.backend.settings.na'),
                $item['purity'] ?? __('oligo.backend.settings.na'),
                $item['tat'] ?? __('oligo.backend.settings.na'),
                number_format($item['unit_price'] ?? 0) . ' ' . __('oligo.backend.settings.vnd'),
                number_format($item['surcharge'] ?? 0) . ' ' . __('oligo.backend.settings.vnd')
            ];
        })->toArray();
    }

    /**
     * Format surcharges data for display in tabs
     */
    private function formatSurchargesForDisplay($setting): array
    {
        $surcharges = [];
        
        if ($setting->dry_form_surcharge) {
            $surcharges[] = [
                'label' => __('oligo.backend.settings.dry_surcharge_label'),
                'value' => number_format($setting->dry_form_surcharge, 0, '.', '') . ' ' . __('oligo.backend.settings.vnd'),
                'description' => __('oligo.backend.settings.dry_surcharge_desc')
            ];
        }
        
        // Hiển thị phí đóng gói và ngưỡng như một nhóm
        if ($setting->packaging_fee !== null || $setting->packaging_fee_threshold !== null) {
            $packagingFee = $setting->packaging_fee ? number_format($setting->packaging_fee, 0, '.', '') . ' ' . __('oligo.backend.settings.vnd') : '0 ' . __('oligo.backend.settings.vnd');
            $threshold = $setting->packaging_fee_threshold ? number_format($setting->packaging_fee_threshold, 0, '.', '') . ' ' . __('oligo.backend.settings.vnd') : '0 ' . __('oligo.backend.settings.vnd');
            
            $surcharges[] = [
                'label' => __('oligo.backend.settings.packaging_label'),
                'value' => $packagingFee . ' / ' . $threshold,
                'description' => __('oligo.backend.settings.packaging_desc', ['fee' => $packagingFee, 'threshold' => $threshold])
            ];
        }
        
        return $surcharges;
    }

    private function normalizeExtras(array $extras, string $productType): array
    {
        if (in_array($productType, ['single_fluor','probe'])) {
            $fees = collect(data_get($extras, 'fee_list', []))
                ->filter(function($row){ return !empty($row[0]); })
                ->map(function($row){ return [$row[0], isset($row[1]) ? (int)$row[1] : 0]; })
                ->values()->all();
            return ['fee_list' => $fees];
        }
        if ($productType === 'endo_exo') {
            $mod5 = collect(data_get($extras, 'mod5', []))
                ->filter(function($row){ return !empty($row[0]) || !empty($row[1]); })
                ->map(function($row){ return [$row[0] ?? '', $row[1] ?? '', isset($row[2]) ? (int)$row[2] : 0]; })
                ->values()->all();
            $mod3 = collect(data_get($extras, 'mod3', []))
                ->filter(function($row){ return !empty($row[0]) || !empty($row[1]); })
                ->map(function($row){ return [$row[0] ?? '', $row[1] ?? '', isset($row[2]) ? (int)$row[2] : 0]; })
                ->values()->all();
            return ['mod5' => $mod5, 'mod3' => $mod3];
        }
        return [];
    }

    /**
     * Normalize items data for consistent storage
     */
    private function normalizeItems(array $items): array
    {
        return collect($items)
            ->filter(function($item){ return !empty($item['label']); })
            ->map(function($item){
                // Đảm bảo code và label đều có giá trị
                if (empty($item['code']) && !empty($item['label'])) {
                    $item['code'] = $item['label'];
                } elseif (empty($item['label']) && !empty($item['code'])) {
                    $item['label'] = $item['code'];
                }
                
                // Handle unit_price
                if (isset($item['unit_price']) && is_numeric($item['unit_price'])) {
                    $item['unit_price'] = (int) $item['unit_price'];
                } else {
                    $item['unit_price'] = 0; // Default to 0 instead of null
                }
                
                // Handle min value
                if (isset($item['min']) && is_numeric($item['min'])) {
                    $item['min'] = (int) $item['min'];
                } else {
                    $item['min'] = 0; // Default to 0 instead of null
                }
                
                // Handle max value
                if (isset($item['max']) && is_numeric($item['max'])) {
                    $item['max'] = (int) $item['max'];
                } else {
                    $item['max'] = 0; // Default to 0 instead of null
                }
                
                // Handle surcharge value
                if (isset($item['surcharge']) && is_numeric($item['surcharge'])) {
                    $item['surcharge'] = (int) $item['surcharge'];
                } else {
                    $item['surcharge'] = 0; // Default to 0 instead of null
                }
                
                return $item;
            })->values()->all();
    }




}


