<?php

namespace App\Http\Controllers\Backend;

use App\Http\Controllers\Controller;
use App\Models\PriceQuote;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class PriceQuoteController extends Controller
{
    public function index(Request $request)
    {
        $this->authorize('modules', 'order.index');

        $perPage = (int) $request->input('perpage', 20);
        if ($perPage < 5) {
            $perPage = 20;
        }

        $searchCode = trim((string) $request->input('q_code', ''));
        $searchCustomer = trim((string) $request->input('q_customer', ''));
        $searchPhone = trim((string) $request->input('q_phone', ''));
        $searchCreator = trim((string) $request->input('q_creator', ''));
        $searchStatus = trim((string) $request->input('q_status', ''));

        $hasActiveFilters = $searchCode !== ''
            || $searchCustomer !== ''
            || $searchPhone !== ''
            || $searchCreator !== ''
            || $searchStatus !== '';

        $quotes = PriceQuote::query()
            ->when($searchCode !== '', static fn ($q) => $q->where('code', '=', $searchCode))
            ->when($searchCustomer !== '', static fn ($q) => $q->where('customer_label', '=', $searchCustomer))
            ->when($searchPhone !== '', static fn ($q) => $q->where('phone', '=', $searchPhone))
            ->when($searchCreator !== '', static fn ($q) => $q->where('creator_name', '=', $searchCreator))
            ->when($searchStatus === 'open', static fn ($q) => $q->whereNull('order_id'))
            ->when($searchStatus === 'converted', static fn ($q) => $q->whereNotNull('order_id'))
            ->orderByDesc('id')
            ->paginate($perPage)
            ->withQueryString();

        $config = [
            'js' => [],
            'seo' => __('price_quote.backend.index.title'),
        ];
        $template = 'backend.price-quote.index';

        return view('backend.dashboard.layout', compact(
            'template',
            'config',
            'quotes',
            'searchCode',
            'searchCustomer',
            'searchPhone',
            'searchCreator',
            'searchStatus',
            'hasActiveFilters'
        ));
    }

    /**
     * Chuyển sang trang tạo đơn hàng và nạp dữ liệu báo giá (session một lần).
     */
    public function openAsOrder(int $id)
    {
        $this->authorize('modules', 'order.index');

        $quote = PriceQuote::findOrFail($id);
        session([
            'order_create_prefill_payload' => $quote->form_payload,
            'order_create_from_quote_id' => $quote->id,
        ]);

        return redirect()->route('order.create');
    }

    public function downloadExcel(int $id)
    {
        $this->authorize('modules', 'order.index');

        $quote = PriceQuote::findOrFail($id);
        if (empty($quote->excel_file_path) || !Storage::disk('public')->exists($quote->excel_file_path)) {
            abort(404, 'File không tồn tại.');
        }

        $downloadName = $quote->code . '.xlsx';

        return Storage::disk('public')->download($quote->excel_file_path, $downloadName);
    }

    public function destroy(int $id)
    {
        $this->authorize('modules', 'order.index');

        $quote = PriceQuote::findOrFail($id);

        if (! empty($quote->excel_file_path) && Storage::disk('public')->exists($quote->excel_file_path)) {
            Storage::disk('public')->delete($quote->excel_file_path);
        }

        $quote->delete();

        return redirect()
            ->route('price-quote.index')
            ->with('success', __('price_quote.backend.index.delete_success'));
    }
}
