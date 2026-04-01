<?php

namespace App\Http\Controllers;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Response;

class BookingController extends Controller
{
    public function index()
    {
        return view('booking.index');
    }
    
    public function showQrCode($id)
    {
        $path = public_path('qrcodes/bookings/booking_' . $id . '.svg');

        if (!File::exists($path)) {
            abort(404, 'QR Code not found.');
        }

        $file = File::get($path);
        $type = 'image/svg+xml';

        $response = Response::make($file, 200);
        $response->header("Content-Type", $type);

        return $response;
    }
}
