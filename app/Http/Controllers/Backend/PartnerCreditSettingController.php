<?php

namespace App\Http\Controllers\Backend;

use App\Http\Controllers\Controller;
use App\Models\PartnerCreditSetting;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;

class PartnerCreditSettingController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        $settings = PartnerCreditSetting::orderBy('setting_key')->get();
        
        $config = [
            'seo' => [
                'index' => [
                    'title' => 'Cấu hình cộng tiền đối tác',
                    'canonical' => route('partner-credit-settings.index'),
                ]
            ],
            'model' => 'PartnerCreditSetting'
        ];

        return view('backend.partner-credit-settings.index', compact('settings', 'config'));
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        $config = [
            'seo' => [
                'create' => [
                    'title' => 'Thêm cấu hình mới',
                    'canonical' => route('partner-credit-settings.create'),
                ]
            ],
            'model' => 'PartnerCreditSetting'
        ];

        return view('backend.partner-credit-settings.create', compact('config'));
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $request->validate([
            'setting_key' => 'required|string|max:255|unique:partner_credit_settings,setting_key',
            'setting_value' => 'required',
            'description' => 'nullable|string|max:500',
            'setting_type' => 'required|in:string,number,boolean,json',
        ]);

        try {
            $setting = PartnerCreditSetting::create([
                'setting_key' => $request->setting_key,
                'setting_value' => $request->setting_value,
                'description' => $request->description,
                'setting_type' => $request->setting_type,
                'is_active' => $request->has('is_active'),
                'created_by' => Auth::id(),
                'updated_by' => Auth::id(),
            ]);

            Log::info('Partner credit setting created', [
                'setting_key' => $setting->setting_key,
                'created_by' => Auth::id(),
            ]);

            return redirect()->route('partner-credit-settings.index')
                ->with('success', __('messages.success.created'));

        } catch (\Exception $e) {
            Log::error('Failed to create partner credit setting', [
                'error' => $e->getMessage(),
                'request' => $request->all(),
            ]);

            return redirect()->back()
                ->withInput()
                ->with('error', __('messages.error.create_failed'));
        }
    }

    /**
     * Display the specified resource.
     */
    public function show(PartnerCreditSetting $partnerCreditSetting)
    {
        $config = [
            'seo' => [
                'show' => [
                    'title' => 'Chi tiết cấu hình: ' . $partnerCreditSetting->setting_key,
                    'canonical' => route('partner-credit-settings.show', $partnerCreditSetting),
                ]
            ],
            'model' => 'PartnerCreditSetting'
        ];

        return view('backend.partner-credit-settings.show', compact('partnerCreditSetting', 'config'));
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(PartnerCreditSetting $partnerCreditSetting)
    {
        $config = [
            'seo' => [
                'edit' => [
                    'title' => 'Sửa cấu hình: ' . $partnerCreditSetting->setting_key,
                    'canonical' => route('partner-credit-settings.edit', $partnerCreditSetting),
                ]
            ],
            'model' => 'PartnerCreditSetting'
        ];

        return view('backend.partner-credit-settings.edit', compact('partnerCreditSetting', 'config'));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, PartnerCreditSetting $partnerCreditSetting)
    {
        $request->validate([
            'setting_key' => 'required|string|max:255|unique:partner_credit_settings,setting_key,' . $partnerCreditSetting->id,
            'setting_value' => 'required',
            'description' => 'nullable|string|max:500',
            'setting_type' => 'required|in:string,number,boolean,json',
        ]);

        try {
            $oldValue = $partnerCreditSetting->setting_value;
            
            $partnerCreditSetting->update([
                'setting_key' => $request->setting_key,
                'setting_value' => $request->setting_value,
                'description' => $request->description,
                'setting_type' => $request->setting_type,
                'is_active' => $request->has('is_active'),
                'updated_by' => Auth::id(),
            ]);

            Log::info('Partner credit setting updated', [
                'setting_key' => $partnerCreditSetting->setting_key,
                'old_value' => $oldValue,
                'new_value' => $partnerCreditSetting->setting_value,
                'updated_by' => Auth::id(),
            ]);

            return redirect()->route('partner-credit-settings.index')
                ->with('success', __('messages.success.updated'));

        } catch (\Exception $e) {
            Log::error('Failed to update partner credit setting', [
                'error' => $e->getMessage(),
                'setting_id' => $partnerCreditSetting->id,
                'request' => $request->all(),
            ]);

            return redirect()->back()
                ->withInput()
                ->with('error', __('messages.error.update_failed'));
        }
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(PartnerCreditSetting $partnerCreditSetting)
    {
        try {
            $settingKey = $partnerCreditSetting->setting_key;
            $partnerCreditSetting->delete();

            Log::info('Partner credit setting deleted', [
                'setting_key' => $settingKey,
                'deleted_by' => Auth::id(),
            ]);

            return redirect()->route('partner-credit-settings.index')
                ->with('success', __('messages.success.deleted'));

        } catch (\Exception $e) {
            Log::error('Failed to delete partner credit setting', [
                'error' => $e->getMessage(),
                'setting_id' => $partnerCreditSetting->id,
            ]);

            return redirect()->back()
                ->with('error', __('messages.error.delete_failed'));
        }
    }

    /**
     * Cập nhật cấu hình nhanh
     */
    public function quickUpdate(Request $request)
    {
        $request->validate([
            'setting_key' => 'required|string',
            'setting_value' => 'required',
        ]);

        try {
            $userId = Auth::id();
            $setting = PartnerCreditSetting::setSetting(
                $request->setting_key,
                $request->setting_value,
                null,
                'string',
                $userId
            );

            Log::info('Partner credit setting quick updated', [
                'setting_key' => $setting->setting_key,
                'setting_value' => $setting->setting_value,
                'updated_by' => $userId,
            ]);

            return response()->json([
                'success' => true,
                'message' => 'Cập nhật thành công',
                'data' => $setting
            ]);

        } catch (\Exception $e) {
            Log::error('Failed to quick update partner credit setting', [
                'error' => $e->getMessage(),
                'request' => $request->all(),
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Cập nhật thất bại: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Test chạy command cộng tiền
     */
    public function testCommand(Request $request)
    {
        try {
            // Chạy command với dry-run
            $output = shell_exec('php artisan partner:monthly-credit --dry-run 2>&1');

            Log::info('Partner credit test command executed', [
                'output' => $output,
                'executed_by' => Auth::id(),
            ]);

            return response()->json([
                'success' => true,
                'message' => 'Test command thành công',
                'output' => $output
            ]);

        } catch (\Exception $e) {
            Log::error('Failed to test partner credit command', [
                'error' => $e->getMessage(),
                'executed_by' => Auth::id(),
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Test command thất bại: ' . $e->getMessage()
            ], 500);
        }
    }
}