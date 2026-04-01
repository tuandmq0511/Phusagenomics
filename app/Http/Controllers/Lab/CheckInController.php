<?php

namespace App\Http\Controllers\Lab;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use App\Http\Controllers\Controller;

class CheckInController extends Controller
{
    public function verifyQr(Request $request)
    {
        $code = $request->query('code'); // lấy mã QR từ param hoặc request

        if (!$code) {
            return response()->json(['error' => 'Thiếu mã QR'], 400);
        }

        try {
            $response = Http::timeout(5)->get('http://localhost:3000/api/check-status', [
                'code' => $code
            ]);

            if ($response->successful()) {
                return response()->json($response->json());
            } else {
                return response()->json(['error' => 'Không thể xác thực QR từ server'], 500);
            }

        } catch (\Exception $e) {
            return response()->json(['error' => 'Lỗi kết nối: ' . $e->getMessage()], 500);
        }
    }
}

