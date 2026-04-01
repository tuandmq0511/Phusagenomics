<?php

namespace App\Http\Controllers\Ajax;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Ward;

class LocationController extends Controller
{
    public function getLocation(Request $request)
    {
        $get = $request->input();
        $html = '';
        
        // Validate input
        $target = $get['target'] ?? '';
        $locationId = $get['data']['location_id'] ?? '';
        
        // Kiểm tra locationId không rỗng
        if (empty($locationId) || $locationId == '0') {
            return response()->json([
                'html' => '<option value="0">[Chọn Phường/Xã]</option>'
            ]);
        }
        
        // Chỉ xử lý wards - lấy theo province_code
        if($target == 'wards' || $target == 'payment_wards' || $target == 'shipping_wards'){
            $wards = Ward::where('province_code', '=', $locationId)
                            ->orderBy('name', 'ASC')
                            ->get();
            $html = $this->renderHtml($wards, '[Chọn Phường/Xã]');
        }
        
        $response = [
            'html' => $html
        ];
        return response()->json($response);
    }

    public function renderHtml($locations, $root = '[Chọn Phường/Xã]'){
        $html = '<option value="0">'.$root.'</option>';
        foreach($locations as $location){
            $html.= '<option value="'.$location->code.'">'.$location->name.'</option>';
        }
        return $html;
    }
}

