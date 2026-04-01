<?php

namespace App\Http\Controllers\Backend;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\OligoSequence;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class OligoAdminController extends Controller
{
    public function updateStatus($id, Request $request)
    {
        $sequence = OligoSequence::findOrFail($id);
        $status = $request->input('status');
        if (!in_array($status, ['pending', 'processing', 'completed', 'cancelled'])) {
            return response()->json(['success' => false, 'message' => 'Invalid status'], 422);
        }
        $sequence->status = $status;
        $sequence->save();
        return response()->json(['success' => true]);
    }

    public function show($id)
    {
        $sequence = OligoSequence::findOrFail($id);
        return view('backend.order.oligo-show', compact('sequence'));
    }

    public function export(Request $request)
    {
        $orderId = $request->query('order_id');
        $sequences = OligoSequence::query()
            ->when($orderId, fn($q) => $q->where('order_id', $orderId))
            ->get();
        // Tạo file CSV tạm thời đơn giản (có thể thay bằng Excel sau)
        $tmp = tempnam(sys_get_temp_dir(), 'oligo_');
        $fh = fopen($tmp, 'w');
        fputcsv($fh, ['ID', 'Tên', 'Chuỗi', 'Độ dài', 'Loại', 'Dạng', 'Đơn giá', 'Phụ phí', 'Thành tiền', 'Trạng thái']);
        foreach ($sequences as $s) {
            fputcsv($fh, [
                $s->id, $s->name, $s->sequence, $s->length, $s->oligo_type, $s->oligo_form,
                $s->unit_price, $s->surcharge, $s->total_price, $s->status
            ]);
        }
        fclose($fh);
        $filename = 'oligo_sequences_' . ($orderId ?: 'all') . '.csv';
        return new BinaryFileResponse($tmp, 200, [
            'Content-Type' => 'text/csv',
            'Content-Disposition' => 'attachment; filename="' . $filename . '"'
        ]);
    }
}




