<?php

namespace App\Http\Controllers\Backend;

use App\Http\Controllers\Controller;
use App\Models\OligoSequence;
use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use App\Helpers\OligoDisplayHelper;
use ZipArchive;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

class OligoController extends Controller
{
    /**
     * Validate HiOD Oligo length based on database settings
     */
    private function validateHiODLength($oligoType, $length)
    {
        if (strpos(strtoupper($oligoType), 'HIOD') !== false) {
            $productType = 'hiod';
            $setting = \App\Models\OligoSetting::where('product_type', $productType)->first();
            
            if ($setting && $setting->items) {
                $validLength = false;
                $validRanges = [];
                
                foreach ($setting->items as $item) {
                    if (isset($item['min']) && isset($item['max'])) {
                        $validRanges[] = $item['min'] . '-' . $item['max'];
                        if ($length >= $item['min'] && $length <= $item['max']) {
                            $validLength = true;
                            break;
                        }
                    }
                }
                
                if (!$validLength) {
                    $rangeText = implode(', ', $validRanges);
                    return __('messages.error.hiod_length_validation_failed', [
                        'ranges' => $rangeText,
                        'length' => $length
                    ]);
                }
            }
        }
        
        return null; // No error
    }

    /**
     * Display a listing of oligo sequences
     */
    public function index(Request $request)
    {
        $query = OligoSequence::with(['user', 'product']);

        // Filter by status
        if ($request->has('status') && $request->status !== '') {
            $query->where('status', $request->status);
        }

        // Filter by oligo type
        if ($request->has('oligo_type') && $request->oligo_type !== '') {
            $query->where('oligo_type', $request->oligo_type);
        }

        // Filter by date range
        if ($request->has('date_from') && $request->date_from) {
            $query->whereDate('created_at', '>=', $request->date_from);
        }
        if ($request->has('date_to') && $request->date_to) {
            $query->whereDate('created_at', '<=', $request->date_to);
        }

        // Search by name or sequence
        if ($request->has('search') && $request->search) {
            $search = $request->search;
            $query->where(function($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('sequence', 'like', "%{$search}%");
            });
        }

        // Filter by order id when coming from order detail page
        if ($request->has('order_id') && $request->order_id) {
            $query->where('order_id', $request->order_id);
        }

        $oligoSequences = $query->orderBy('created_at', 'desc')->paginate(20);

        $stats = [
            'total' => OligoSequence::count(),
            'pending' => OligoSequence::where('status', 'pending')->count(),
            'processing' => OligoSequence::where('status', 'processing')->count(),
            'completed' => OligoSequence::where('status', 'completed')->count(),
            'cancelled' => OligoSequence::where('status', 'cancelled')->count(),
        ];

        return view('backend.oligo.index', compact('oligoSequences', 'stats'));
    }

    /**
     * Show the form for creating a new oligo sequence
     */
    public function create()
    {
        // Tìm tất cả sản phẩm oligo (tubes, modification, plate) - không phụ thuộc vào product_id cụ thể
        $products = Product::whereHas('product_catalogues', function($query) {
            $query->whereIn('canonical', ['oligo-tubes', 'oligo-modification', 'oligo-plate']);
        })->get();

        return view('backend.oligo.create', compact('products'));
    }

    /**
     * Store a newly created oligo sequence
     */
    public function store(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:100',
            'sequence' => 'required|string|max:1000',
            'oligo_type' => 'required|string',
            'oligo_form' => 'required|in:solution,dry,custom',
            'product_id' => 'required|exists:products,id',
        ]);

        // Validate DNA sequence (including special characters and modifications)
        $sequence = strtoupper($request->sequence);
        // Remove modification brackets and parentheses before validation
        $sequenceWithoutModifications = preg_replace('/\[[^\]]+\]|\([^)]+\)/', '', $sequence);
        if (!preg_match('/^[ATCGYRWSKMDVHBNX]+$/i', $sequenceWithoutModifications)) {
            return back()->withErrors(['sequence' => __('messages.error.sequence_invalid_characters')]);
        }

        // Use sequence without modifications for accurate base counting
        $length = strlen($sequenceWithoutModifications);
        
        // Validate length based on oligo type
        if ($request->oligo_type === 'PremiumOligo.01' && ($length < 15 || $length > 35)) {
            return back()->withErrors(['sequence' => __('messages.error.hiod_length_validation_failed', ['ranges' => '15-35', 'length' => $length])]);
        }

        if ($request->oligo_type === 'PremiumOligo.02' && ($length < 36 || $length > 75)) {
            return back()->withErrors(['sequence' => __('messages.error.hiod_length_validation_failed', ['ranges' => '36-75', 'length' => $length])]);
        }

        // Validate HiOD Oligo length
        $hiodError = $this->validateHiODLength($request->oligo_type, $length);
        if ($hiodError) {
            return back()->withErrors(['sequence' => $hiodError]);
        }

        // Calculate pricing from database
        $pricing = OligoSequence::calculatePricing($sequence, $request->oligo_type, $request->oligo_form);
        
        // Get specifications from database
        $oligoInfo = OligoSequence::getSpecificationsSafe($request->oligo_type);

        $oligoSequence = OligoSequence::create([
            'name' => $request->name,
            'sequence' => $sequence,
            'length' => $length,
            'oligo_type' => $request->oligo_type,
            'oligo_form' => $request->oligo_form,
            'unit_price' => $pricing['unit_price'],
            'surcharge' => $pricing['surcharge'],
            'dry_form_surcharge' => $pricing['dry_form_surcharge'],
            'item_surcharge' => $pricing['item_surcharge'],
            'total_price' => $pricing['total_price'],
            'purity' => $oligoInfo['purity'] ?? '3+',
            'yield' => $oligoInfo['yield'] ?? '100%',
            'tat' => $oligoInfo['tat'] ?? '48h',
            'od' => $oligoInfo['od'] ?? '1+',
            'base_price' => $pricing['unit_price'] * $length,
            'sequence_price' => $pricing['unit_price'] * $length,
            'modified_price' => 0,
            'customization' => 'Không',
            'product_type' => OligoSequence::mapOligoTypeToProductType($request->oligo_type),
            'product_id' => $request->product_id,
            'user_id' => Auth::id(),
            'status' => 'pending'
        ]);

        return redirect()->route('admin.oligo.index')->with('success', __('messages.success.create'));
    }

    /**
     * Display the specified oligo sequence
     */
    public function show($id)
    {
        $oligoSequence = OligoSequence::with(['user', 'product'])->findOrFail($id);
        return view('backend.oligo.show', compact('oligoSequence'));
    }

    /**
     * Quick show for modal popup
     */
    public function quickShow($id)
    {
        $sequence = OligoSequence::findOrFail($id);
        return view('backend.order.oligo-show', compact('sequence'));
    }

    /**
     * Show the form for editing the specified oligo sequence
     */
    public function edit($id)
    {
        $oligoSequence = OligoSequence::findOrFail($id);
        // Tìm tất cả sản phẩm oligo (tubes, modification, plate) - không phụ thuộc vào product_id cụ thể
        $products = Product::whereHas('product_catalogues', function($query) {
            $query->whereIn('canonical', ['oligo-tubes', 'oligo-modification', 'oligo-plate']);
        })->get();

        return view('backend.oligo.edit', compact('oligoSequence', 'products'));
    }

    /**
     * Update the specified oligo sequence
     */
    public function update(Request $request, $id)
    {
        $oligoSequence = OligoSequence::findOrFail($id);

        $request->validate([
            'name' => 'required|string|max:100',
            'sequence' => 'required|string|max:1000',
            'oligo_type' => 'required|string',
            'oligo_form' => 'required|in:solution,dry,custom',
            'product_id' => 'required|exists:products,id',
            'status' => 'required|in:pending,processing,completed,cancelled',
        ]);

        // Validate DNA sequence (including special characters and modifications)
        $sequence = strtoupper($request->sequence);
        // Remove modification brackets and parentheses before validation
        $sequenceWithoutModifications = preg_replace('/\[[^\]]+\]|\([^)]+\)/', '', $sequence);
        if (!preg_match('/^[ATCGYRWSKMDVHBNX]+$/i', $sequenceWithoutModifications)) {
            return back()->withErrors(['sequence' => __('messages.error.sequence_invalid_characters')]);
        }

        // Use sequence without modifications for accurate base counting
        $length = strlen($sequenceWithoutModifications);
        
        // Validate length based on oligo type
        if ($request->oligo_type === 'PremiumOligo.01' && ($length < 15 || $length > 35)) {
            return back()->withErrors(['sequence' => __('messages.error.hiod_length_validation_failed', ['ranges' => '15-35', 'length' => $length])]);
        }

        if ($request->oligo_type === 'PremiumOligo.02' && ($length < 36 || $length > 75)) {
            return back()->withErrors(['sequence' => __('messages.error.hiod_length_validation_failed', ['ranges' => '36-75', 'length' => $length])]);
        }

        // Validate HiOD Oligo length
        $hiodError = $this->validateHiODLength($request->oligo_type, $length);
        if ($hiodError) {
            return back()->withErrors(['sequence' => $hiodError]);
        }

        // Calculate pricing from database
        $pricing = OligoSequence::calculatePricing($sequence, $request->oligo_type, $request->oligo_form);
        
        // Get specifications from database
        $oligoInfo = OligoSequence::getSpecificationsSafe($request->oligo_type);

        $oligoSequence->update([
            'name' => $request->name,
            'sequence' => $sequence,
            'length' => $length,
            'oligo_type' => $request->oligo_type,
            'oligo_form' => $request->oligo_form,
            'unit_price' => $pricing['unit_price'],
            'surcharge' => $pricing['surcharge'],
            'dry_form_surcharge' => $pricing['dry_form_surcharge'],
            'item_surcharge' => $pricing['item_surcharge'],
            'total_price' => $pricing['total_price'],
            'purity' => $oligoInfo['purity'] ?? '3+',
            'yield' => $oligoInfo['yield'] ?? '100%',
            'tat' => $oligoInfo['tat'] ?? '48h',
            'od' => $oligoInfo['od'] ?? '1+',
            'base_price' => $pricing['unit_price'] * $length,
            'sequence_price' => $pricing['unit_price'] * $length,
            'modified_price' => 0,
            'customization' => 'Không',
            'product_type' => OligoSequence::mapOligoTypeToProductType($request->oligo_type),
            'product_id' => $request->product_id,
            'status' => $request->status
        ]);

        return redirect()->route('admin.oligo.index')->with('success', __('messages.success.update'));
    }

    /**
     * Remove the specified oligo sequence
     */
    public function destroy($id)
    {
        $oligoSequence = OligoSequence::findOrFail($id);
        $oligoSequence->delete();

        return redirect()->route('admin.oligo.index')->with('success', __('messages.success.delete'));
    }

    /**
     * Update status of oligo sequence
     */
    public function updateStatus(Request $request, $id)
    {
        $oligoSequence = OligoSequence::findOrFail($id);
        $oligoSequence->update(['status' => $request->status]);

        return response()->json([
            'success' => true,
            'message' => __('messages.success.update')
        ]);
    }

    /**
     * Trả về nhãn cột modifier theo tên sản phẩm: PROBE | 5'-3' MODIFICATION | FLUORESCENCE.
     * Dùng cho xuất Excel để header khớp với từng loại Oligo.
     */
    protected function getOligoModifierLabelForExport(string $productName): string
    {
        $n = mb_strtolower($productName, 'UTF-8');
        if (str_contains($n, 'taqman') || (str_contains($n, 'probe') && str_contains($n, 'taqman'))) {
            return 'PROBE';
        }
        if ((str_contains($n, 'endo-exo') || str_contains($n, 'endo exo')) && (str_contains($n, 'modification') || str_contains($n, 'mod'))) {
            return "5'-3' MODIFICATION";
        }
        if (str_contains($n, 'single') && (str_contains($n, 'fluor') || str_contains($n, 'flourescene'))) {
            return 'FLUORESCENCE';
        }
        if (str_contains($n, 'probe')) {
            return 'PROBE';
        }
        if (str_contains($n, 'endo-exo') || str_contains($n, 'modification')) {
            return "5'-3' MODIFICATION";
        }
        if (str_contains($n, 'fluorescence') || str_contains($n, 'flourescene')) {
            return 'FLUORESCENCE';
        }
        return 'PROBE';
    }

    /**
     * Tìm record order_product theo id, fallback theo product_type/product_name
     * khi id không khớp (link cũ, id=0 trước khi fix AUTO_INCREMENT).
     */
    protected function findOrderProductRecord(int $orderId, $orderProductId, ?string $productType = null, ?string $productName = null): ?object
    {
        if (!$orderProductId && !$orderId) {
            return null;
        }

        if ($orderProductId) {
            $record = DB::table('order_product')
                ->where('id', $orderProductId)
                ->where('order_id', $orderId)
                ->first();
            if ($record) {
                return $record;
            }
        }

        // Fallback: khớp theo product_type hoặc product_name
        if ($orderId && ($productType || $productName)) {
            $candidates = DB::table('order_product')->where('order_id', $orderId)->get();
            foreach ($candidates as $candidate) {
                $opt           = json_decode($candidate->option ?? '{}', true);
                $candType      = strtolower(trim($opt['product_type'] ?? ''));
                $urlType       = strtolower(trim($productType ?? ''));
                $urlName       = strtolower(trim($productName ?? ''));
                $candName      = strtolower(trim($candidate->name ?? ''));

                if (($urlType && $candType && (str_contains($candType, $urlType) || str_contains($urlType, $candType)))
                    || ($urlName && $candName && (str_contains($candName, $urlName) || str_contains($urlName, $candName)))
                ) {
                    return $candidate;
                }
            }
        }

        return null;
    }

    /**
     * Export từ option (manual order: oligo_sequences hoặc gblock_items)
     * Trả về Response hoặc null nếu không có dữ liệu
     */
    protected function exportManualOrderFromOption(Request $request)
    {
        $orderProduct = $this->findOrderProductRecord(
            (int) $request->order_id,
            $request->order_product_id,
            $request->get('product_type'),
            $request->get('product_name')
        );
        if (!$orderProduct) {
            return null;
        }
        $option = json_decode($orderProduct->option ?? '{}', true);
        $items = $option['oligo_sequences'] ?? $option['gblock_items'] ?? null;
        if (empty($items) || !is_array($items)) {
            return null;
        }
        $isOligo = isset($option['oligo_sequences']);

        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $poCode = preg_replace('/[\/\\\\:*?"<>|]/', '_', $request->get('po_code', 'manual'));
        $sheet->setTitle(substr($poCode ?: 'export', 0, 31));

        $hasModifier = $isOligo && collect($items)->contains(fn ($i) => ! empty(trim((string) ($i['modifier'] ?? ''))));
        $productName = $orderProduct->name ?? $request->get('product_name', '');
        $modifierLabel = $hasModifier ? $this->getOligoModifierLabelForExport((string) $productName) : '';
        if ($isOligo) {
            $headers = $hasModifier
                ? [
                    $this->tJs('export_header_no', 'No.'),
                    $this->tJs('export_header_name', 'Name'),
                    $this->tJs('export_header_sequence', 'Sequence'),
                    $modifierLabel,
                    $this->tJs('export_header_od', 'OD'),
                    $this->tJs('import_detail_th_wet_dry', 'Wet / Dry'),
                    $this->tJs('export_header_uom', 'UoM'),
                    $this->tJs('export_header_unit_price', 'Unit price'),
                    $this->tJs('export_header_qty', 'Qty'),
                    $this->tJs('export_header_total', 'Amount') . ' (VND)',
                ]
                : [
                    $this->tJs('export_header_no', 'No.'),
                    $this->tJs('export_header_name', 'Name'),
                    $this->tJs('export_header_sequence', 'Sequence'),
                    $this->tJs('export_header_od', 'OD'),
                    $this->tJs('import_detail_th_wet_dry', 'Wet / Dry'),
                    $this->tJs('import_detail_th_normalization_pmol', 'Normalization (pmol/µL)'),
                    $this->tJs('export_header_uom', 'UoM'),
                    $this->tJs('export_header_unit_price', 'Unit price'),
                    $this->tJs('export_header_qty', 'Qty'),
                    $this->tJs('export_header_total', 'Amount') . ' (VND)',
                ];
        } else {
            $headers = [
                $this->tJs('export_header_no', 'No.'),
                $this->tJs('export_header_name', 'Name'),
                $this->tJs('export_header_description', 'Description'),
                $this->tJs('export_header_length', 'Length'),
                $this->tJs('export_header_weight', 'Weight'),
                $this->tJs('export_header_uom', 'UoM'),
                $this->tJs('export_header_unit_price', 'Unit price'),
                $this->tJs('export_header_qty', 'Qty'),
                $this->tJs('export_header_total', 'Amount') . ' (VND)',
            ];
        }
        $sheet->fromArray($headers, null, 'A1');
        $row = 2;
        foreach ($items as $item) {
            // Hỗ trợ cả format đơn tay (don_gia/sl/thanh_tien) và đơn frontend (unit_price/total_price)
            $donGia    = (float)($item['don_gia'] ?? $item['unit_price'] ?? $item['unitPrice'] ?? 0);
            $sl        = (int)($item['sl'] ?? $item['qty'] ?? 1);
            $thanhTien = (float)($item['thanh_tien'] ?? $item['total_price'] ?? $item['totalPrice'] ?? ($donGia * $sl));
            // Tên, sequence number, modifier - hỗ trợ cả 2 format
            $itemName  = $item['ten'] ?? $item['name'] ?? '';
            $itemStt   = $item['stt'] ?? '';
            $modifier  = $item['modifier'] ?? $item['probe'] ?? $item['five_prime_mod'] ?? $item['modified5prime'] ?? '';
            $wetDry    = $item['wet_dry'] ?? ($item['oligo_form'] ?? $item['oligoForm'] ?? 'solution');
            $norm      = $item['normalization'] ?? $item['customization'] ?? '';
            if ($isOligo) {
                if ($hasModifier) {
                    $sheet->fromArray([
                        $itemStt,
                        $itemName,
                        $item['sequence'] ?? '',
                        $modifier,
                        $item['od'] ?? '',
                        $wetDry,
                        $item['dvt'] ?? '',
                        $donGia,
                        $sl,
                        $thanhTien,
                    ], null, 'A' . $row);
                } else {
                    $sheet->fromArray([
                        $itemStt,
                        $itemName,
                        $item['sequence'] ?? '',
                        $item['od'] ?? '',
                        $wetDry,
                        $norm,
                        $item['dvt'] ?? '',
                        $donGia,
                        $sl,
                        $thanhTien,
                    ], null, 'A' . $row);
                }
            } else {
                $sheet->fromArray([
                    $item['stt'] ?? '',
                    $item['ten'] ?? '',
                    $item['mo_ta'] ?? '',
                    $item['chieu_dai'] ?? '',
                    $item['khoi_luong'] ?? '',
                    $item['dvt'] ?? '',
                    $donGia,
                    $sl,
                    $thanhTien,
                ], null, 'A' . $row);
            }
            $row++;
        }

        $filename = ($poCode ?: 'export') . '.xlsx';
        $writer = new Xlsx($spreadsheet);
        $tempFile = tempnam(sys_get_temp_dir(), 'oligo_export_');
        $writer->save($tempFile);

        return response()->download($tempFile, $filename, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ])->deleteFileAfterSend(true);
    }

    /**
     * Tạo file Excel SER (G-Block/Dịch vụ) theo template như OLI, ghi ra file tạm. Trả về đường dẫn file hoặc null.
     * Dùng cho cả download và đính kèm mail.
     */
    protected function buildSerExportToPath(Request $request, $orderProduct, array $items, $order = null)
    {
        if (!class_exists('ZipArchive')) {
            return null;
        }
        $tableConfig = $this->getTableConfigForSer();
        $poCode = preg_replace('/[\/\\\\:*?"<>|]/', '_', $request->get('po_code', ''));
        if ($poCode === '') {
            $poCode = $order && $order->po_code ? $order->po_code : ('export_' . ($order->id ?? 'manual'));
        }
        $filename = $poCode . '.xlsx';
        $tempFile = tempnam(sys_get_temp_dir(), 'excel_');
        if ($tempFile === false) {
            return null;
        }
        $zip = new \ZipArchive();
        if ($zip->open($tempFile, \ZipArchive::CREATE | \ZipArchive::OVERWRITE) !== true) {
            @unlink($tempFile);
            return null;
        }
        try {
            $contentTypes = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>' . "\n";
            $contentTypes .= '<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">';
            $contentTypes .= '<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>';
            $contentTypes .= '<Default Extension="xml" ContentType="application/xml"/>';
            $contentTypes .= '<Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>';
            $contentTypes .= '<Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>';
            if ($order) {
                $contentTypes .= '<Override PartName="/xl/worksheets/sheet2.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>';
            }
            $contentTypes .= '<Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/>';
            $contentTypes .= '</Types>';
            $zip->addFromString('[Content_Types].xml', $contentTypes);

            $rels = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>' . "\n";
            $rels .= '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">';
            $rels .= '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/>';
            $rels .= '</Relationships>';
            $zip->addFromString('_rels/.rels', $rels);

            $workbookRels = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>' . "\n";
            $workbookRels .= '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">';
            $workbookRels .= '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/>';
            if ($order) {
                $workbookRels .= '<Relationship Id="rId3" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet2.xml"/>';
            }
            $workbookRels .= '<Relationship Id="rId2" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/>';
            $workbookRels .= '</Relationships>';
            $zip->addFromString('xl/_rels/workbook.xml.rels', $workbookRels);

            $workbook = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>' . "\n";
            $workbook .= '<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">';
            $workbook .= '<sheets>';
            $workbook .= '<sheet name="Details" sheetId="1" r:id="rId1"/>';
            if ($order) {
                $workbook .= '<sheet name="Order Info" sheetId="2" r:id="rId3"/>';
            }
            $workbook .= '</sheets>';
            $workbook .= '</workbook>';
            $zip->addFromString('xl/workbook.xml', $workbook);

            $styles = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>' . "\n";
            $styles .= '<styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">';
            $styles .= '<fonts count="3">';
            $styles .= '<font><sz val="11"/><color theme="1"/><name val="Calibri"/><family val="2"/><scheme val="minor"/></font>';
            $styles .= '<font><b/><sz val="11"/><color theme="1"/><name val="Calibri"/><family val="2"/><scheme val="minor"/></font>';
            $styles .= '<font><b/><sz val="18"/><color theme="1"/><name val="Calibri"/><family val="2"/><scheme val="minor"/></font>';
            $styles .= '</fonts>';
            $styles .= '<fills count="2"><fill><patternFill patternType="none"/></fill><fill><patternFill patternType="gray125"/></fill></fills>';
            $styles .= '<borders count="1"><border><left/><right/><top/><bottom/><diagonal/></border></borders>';
            $styles .= '<cellStyleXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellStyleXfs>';
            $styles .= '<cellXfs count="6">';
            $styles .= '<xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0"/>';
            $styles .= '<xf numFmtId="0" fontId="1" fillId="0" borderId="0" xfId="0" applyFont="1"/>';
            $styles .= '<xf numFmtId="0" fontId="2" fillId="0" borderId="0" xfId="0" applyFont="1"><alignment horizontal="center" vertical="center"/></xf>';
            $styles .= '<xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0"><alignment horizontal="left" vertical="top" wrapText="1"/></xf>';
            $styles .= '<xf numFmtId="0" fontId="1" fillId="0" borderId="0" xfId="0" applyFont="1"><alignment horizontal="center" vertical="center"/></xf>';
            $styles .= '<xf numFmtId="0" fontId="1" fillId="0" borderId="0" xfId="0" applyFont="1"><alignment horizontal="center" vertical="center"/></xf>';
            $styles .= '</cellXfs>';
            $styles .= '</styleSheet>';
            $zip->addFromString('xl/styles.xml', $styles);

            $headerCount = count($tableConfig['headers']);
            $serWidths = [10, 25, 40, 12, 15, 10, 15, 8, 18];
            $worksheet = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>' . "\n";
            $worksheet .= '<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">';
            $worksheet .= '<cols>';
            for ($i = 0; $i < $headerCount; $i++) {
                $w = $serWidths[$i] ?? 15;
                $worksheet .= '<col min="' . ($i + 1) . '" max="' . ($i + 1) . '" width="' . $w . '" customWidth="1"/>';
            }
            $worksheet .= '</cols>';
            $worksheet .= '<sheetData>';

            $rowIndex = 0;
            if ($order) {
                // SER dùng prefix "SER-PO#" (không dùng "OLI-PO#")
                $displayPoCode = $poCode;
                if (!empty($poCode) && strpos($poCode, 'SER-PO#') !== 0) {
                    $displayPoCode = 'SER-PO#' . $poCode;
                }
                $rowIndex++;
                $worksheet .= '<row r="' . $rowIndex . '"><c r="A' . $rowIndex . '" s="1" t="inlineStr"><is><t>PO No.</t></is></c><c r="B' . $rowIndex . '"/><c r="C' . $rowIndex . '" s="0" t="inlineStr"><is><t>' . $this->xmlEscape($displayPoCode) . '</t></is></c></row>';
                $rowIndex++;
                $worksheet .= '<row r="' . $rowIndex . '"><c r="A' . $rowIndex . '" s="1" t="inlineStr"><is><t>Order time</t></is></c><c r="B' . $rowIndex . '"/><c r="C' . $rowIndex . '" s="0" t="inlineStr"><is><t>' . optional($order->created_at)->format('Y-m-d H:i:s') . '</t></is></c></row>';
                $rowIndex++;
                $worksheet .= '<row r="' . $rowIndex . '"><c r="A' . $rowIndex . '" s="1" t="inlineStr"><is><t>Detail ID</t></is></c><c r="B' . $rowIndex . '"/><c r="C' . $rowIndex . '" s="0"><v>' . $order->id . '</v></c></row>';
                $rowIndex++;
            }

            $lastColLetter = $this->numberToColumnLetter($headerCount - 1);
            $rowIndex++;
            $headerRowIndex = $rowIndex;
            $worksheet .= '<row r="' . $rowIndex . '">';
            // SER: tiêu đề riêng, không dùng "Oligo"
            $worksheet .= '<c r="A' . $rowIndex . '" s="2" t="inlineStr"><is><t>Danh sách chi tiết sản phẩm SER</t></is></c>';
            $worksheet .= '</row>';
            $rowIndex++;
            $worksheet .= '<row r="' . $rowIndex . '">';
            for ($colIndex = 0; $colIndex < $headerCount; $colIndex++) {
                $colLetter = $this->numberToColumnLetter($colIndex);
                $worksheet .= '<c r="' . $colLetter . $rowIndex . '" s="1" t="inlineStr"><is><t>' . $this->xmlEscape($tableConfig['headers'][$colIndex]) . '</t></is></c>';
            }
            $worksheet .= '</row>';

            $total = 0;
            $numericColumns = ['don_gia', 'sl', 'thanh_tien'];
            foreach ($items as $index => $item) {
                $rowIndex++;
                $worksheet .= '<row r="' . $rowIndex . '">';
                foreach ($tableConfig['columns'] as $colIndex => $column) {
                    $colLetter = $this->numberToColumnLetter($colIndex);
                    $value = $this->getColumnValueForSerItem($item, $column, $index + 1);
                    $total += ($column === 'thanh_tien' ? (float) $value : 0);
                    if (in_array($column, $numericColumns) && is_numeric($value)) {
                        $worksheet .= '<c r="' . $colLetter . $rowIndex . '"><v>' . $value . '</v></c>';
                    } else {
                        $worksheet .= '<c r="' . $colLetter . $rowIndex . '" t="inlineStr"><is><t>' . $this->xmlEscape((string) $value) . '</t></is></c>';
                    }
                }
                $worksheet .= '</row>';
            }

            $thanhTienIndex = array_search('THÀNH TIỀN', $tableConfig['headers']);
            if ($thanhTienIndex !== false && count($items) > 0) {
                $rowIndex++;
                $totalColLetter = $this->numberToColumnLetter($thanhTienIndex);
                $worksheet .= '<row r="' . $rowIndex . '">';
                for ($i = 0; $i < $thanhTienIndex - 1; $i++) {
                    $worksheet .= '<c r="' . $this->numberToColumnLetter($i) . $rowIndex . '"/>';
                }
                $worksheet .= '<c r="' . $this->numberToColumnLetter($thanhTienIndex - 1) . $rowIndex . '" s="5" t="inlineStr"><is><t>Tổng thành tiền:</t></is></c>';
                $worksheet .= '<c r="' . $totalColLetter . $rowIndex . '" s="5"><v>' . (int) $total . '</v></c>';
                $worksheet .= '</row>';
            }

            $worksheet .= '</sheetData>';
            $worksheet .= '<mergeCells>';
            if ($order) {
                $worksheet .= '<mergeCell ref="A1:B1"/>';
                $worksheet .= '<mergeCell ref="A2:B2"/>';
                $worksheet .= '<mergeCell ref="A3:B3"/>';
            }
            $worksheet .= '<mergeCell ref="A' . $headerRowIndex . ':' . $lastColLetter . $headerRowIndex . '"/>';
            $worksheet .= '</mergeCells>';
            $worksheet .= '</worksheet>';
            $zip->addFromString('xl/worksheets/sheet1.xml', $worksheet);

            if ($order) {
                $sheet2 = $this->buildOrderInfoSheet($order, $request);
                $zip->addFromString('xl/worksheets/sheet2.xml', $sheet2);
            }

            $zip->close();
            return $tempFile;
        } catch (\Throwable $e) {
            if (isset($zip) && $zip->numFiles > 0) {
                $zip->close();
            }
            if (isset($tempFile) && file_exists($tempFile)) {
                @unlink($tempFile);
            }
            Log::error('buildSerExportToPath error', ['message' => $e->getMessage()]);
            return null;
        }
    }

    /**
     * Xuất Excel SER (G-Block/Dịch vụ) theo template giống OLI — trả về Response download (dùng cho trang export).
     */
    protected function buildSerExportResponse(Request $request, $orderProduct, array $items, $order = null)
    {
        $path = $this->buildSerExportToPath($request, $orderProduct, $items, $order);
        if (!$path) {
            return null;
        }
        $poCode = preg_replace('/[\/\\\\:*?"<>|]/', '_', $request->get('po_code', ''));
        if ($poCode === '') {
            $poCode = $order && $order->po_code ? $order->po_code : ('export_' . ($order?->id ?? 'manual'));
        }
        $filename = $poCode . '.xlsx';
        return response()->download($path, $filename, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Content-Disposition' => 'attachment; filename="' . $filename . '"',
        ])->deleteFileAfterSend(true);
    }

    /**
     * Chuẩn hóa oligo_sequences trong option (manual order) thành collection giống OligoSequence
     * để dùng chung pipeline export Oligo chuẩn.
     */
    protected function buildManualOligoSequencesFromOption(array $items, string $fallbackProductName = '', ?string $resolvedProductType = null): \Illuminate\Support\Collection
    {
        return collect($items)->values()->map(function ($item, $index) use ($fallbackProductName, $resolvedProductType) {
            $sequence = trim((string) ($item['sequence'] ?? ''));
            $length = (int) ($item['length'] ?? 0);
            if ($length <= 0 && $sequence !== '') {
                $length = mb_strlen(preg_replace('/\s+/', '', $sequence));
            }

            $qty = max(1, (int)($item['sl'] ?? $item['qty'] ?? 1));

            // Hỗ trợ format đơn tay (thanh_tien/don_gia) và đơn frontend (total_price/unit_price)
            $totalPrice   = (float)($item['thanh_tien'] ?? $item['total_price'] ?? $item['totalPrice'] ?? 0);
            $donGia       = (float)($item['don_gia'] ?? $item['unit_price'] ?? $item['unitPrice'] ?? 0);
            if ($totalPrice <= 0) {
                $totalPrice = $donGia * $qty;
            }
            $seqPrice     = (float)($item['sequence_price'] ?? $item['sequencePrice'] ?? $item['thanh_tien'] ?? $totalPrice);
            $modPrice     = (float)($item['modified_price'] ?? $item['modifiedPrice'] ?? 0);
            $surcharge    = (float)($item['surcharge'] ?? 0);
            $unitPrice    = $donGia ?: ($length > 0 ? $totalPrice / $length : 0);

            $oligoFormRaw = trim((string)($item['wet_dry'] ?? $item['oligo_form'] ?? $item['oligoForm'] ?? ''));
            $oligoForm    = $oligoFormRaw !== '' ? $oligoFormRaw : 'solution';

            // Dùng oligo_type đã lưu nếu có (đơn frontend), fallback tính từ length (đơn tay)
            $oligoType = trim((string)($item['oligo_type'] ?? $item['oligoType'] ?? ''));
            if ($oligoType === '' && $resolvedProductType !== null && $resolvedProductType !== '') {
                $oligoType = $this->resolveOligoTypeByLength($resolvedProductType, $length, $fallbackProductName);
            }
            if ($oligoType === '') {
                $oligoType = $fallbackProductName;
            }

            return (object) [
                'id'            => $item['id'] ?? $item['oligo_sequence_id'] ?? ($index + 1),
                'stt'           => isset($item['stt']) ? (string)$item['stt'] : null,
                'name'          => trim((string)($item['ten'] ?? $item['name'] ?? ('Oligo ' . ($index + 1)))),
                'sequence'      => $sequence,
                'length'        => $length,
                'od'            => trim((string)($item['od'] ?? '3+')),
                'oligo_form'    => $oligoForm,
                'customization' => $item['normalization'] ?? $item['customization'] ?? null,
                'purity'        => $item['purity'] ?? null,
                'output_amount' => $item['output_amount'] ?? $item['outputAmount'] ?? $item['normalization'] ?? null,
                'unit_price'    => $unitPrice,
                'surcharge'     => $surcharge,
                'dry_form_surcharge' => (float)($item['dry_form_surcharge'] ?? $item['dryFormSurcharge'] ?? 0),
                'item_surcharge'     => (float)($item['item_surcharge'] ?? $item['itemSurcharge'] ?? 0),
                'sequence_price' => $seqPrice,
                'modified_price' => $modPrice,
                'total_price'    => $totalPrice,
                'base_price'     => (float)($item['base_price'] ?? $item['basePrice'] ?? $seqPrice),
                'oligo_type'     => $oligoType,
                'five_prime_mod' => $item['five_prime_mod'] ?? $item['modified5prime'] ?? $item['modifier'] ?? null,
                'three_prime_mod' => $item['three_prime_mod'] ?? $item['modified3prime'] ?? null,
                'probe'          => $item['probe'] ?? ($resolvedProductType === 'probe' ? ($item['modifier'] ?? null) : null),
                'fluorescent_range' => $item['fluorescent_range'] ?? $item['fluorescentRange'] ?? null,
                'quenching_range'   => $item['quenching_range'] ?? $item['quenchingRange'] ?? null,
                's_count'        => (int)($item['s_count'] ?? $item['sCount'] ?? 0),
                'position'       => $item['position'] ?? null,
                'product'        => null,
            ];
        });
    }

    /**
     * Export oligo sequences to Excel
     */
    public function export(Request $request)
    {
        // Đơn tay SER (gblock): xuất theo template giống OLI (ZIP + sheet Details + sheet Order Info)
        if (strtolower((string) $request->get('product_type')) === 'ser'
            && $request->get('order_id') && $request->get('order_product_id')) {
            $orderProduct = $this->findOrderProductRecord(
                (int) $request->order_id,
                $request->order_product_id,
                $request->get('product_type'),
                $request->get('product_name')
            );
            if ($orderProduct) {
                $option = json_decode($orderProduct->option ?? '{}', true);
                $items = $option['gblock_items'] ?? null;
                if (!empty($items) && is_array($items)) {
                    $order = \App\Models\Order::with(['customer'])->find($request->order_id);
                    $response = $this->buildSerExportResponse($request, $orderProduct, $items, $order);
                    if ($response) {
                        return $response;
                    }
                }
            }
            // Fallback: export đơn giản (Spreadsheet) nếu build template lỗi
            $manualResponse = $this->exportManualOrderFromOption($request);
            if ($manualResponse) {
                return $manualResponse;
            }
        }

        $query = OligoSequence::with(['user', 'product.productCatalogue']);

        // Apply filters
        if ($request->has('status') && $request->status !== '') {
            $query->where('status', $request->status);
        }

        if ($request->has('date_from') && $request->date_from) {
            $query->whereDate('created_at', '>=', $request->date_from);
        }

        if ($request->has('date_to') && $request->date_to) {
            $query->whereDate('created_at', '<=', $request->date_to);
        }

        // Filter by order_id if provided
        if ($request->has('order_id') && $request->order_id) {
            $query->where('order_id', $request->order_id);
        }

        // Filter by product_id if provided (for specific product export)
        if ($request->has('product_id') && $request->product_id) {
            $query->where('product_id', $request->product_id);
        }
        
        // Filter by order_product_id if provided (MOST ACCURATE for specific product item export)
        if ($request->has('order_product_id') && $request->order_product_id && $request->has('order_id') && $request->order_id) {
            // Get the order_product record to find the correct product_id and oligo_ids
            $orderProduct = $this->findOrderProductRecord(
                (int) $request->order_id,
                $request->order_product_id,
                $request->get('product_type'),
                $request->get('product_name')
            );
            
            if ($orderProduct) {
                // Parse option to get oligo_ids (most accurate)
                $option = json_decode($orderProduct->option ?? '{}', true);
                $oligoIds = [];
                
                // Try to get oligo IDs from option
                if (isset($option['oligo_ids']) && is_array($option['oligo_ids'])) {
                    $oligoIds = $option['oligo_ids'];
                } elseif (isset($option['oligo_sequence_id'])) {
                    $oligoIds = [$option['oligo_sequence_id']];
                } elseif (isset($option['oligo_sequences']) && is_array($option['oligo_sequences'])) {
                    $oligoIds = array_column($option['oligo_sequences'], 'id');
                }
                
                // If we have specific oligo IDs, use them (MOST ACCURATE)
                if (!empty($oligoIds)) {
                    $query->whereIn('id', $oligoIds);
                    
                    \Illuminate\Support\Facades\Log::info('Admin Export - Filtering by oligo_ids', [
                        'order_product_id' => $request->order_product_id,
                        'product_id' => $orderProduct->product_id,
                        'oligo_ids_count' => count($oligoIds),
                        'order_id' => $request->order_id
                    ]);
                } else {
                    // Fallback to product_id if no oligo_ids found
                    $query->where('product_id', $orderProduct->product_id);
                    
                    \Illuminate\Support\Facades\Log::info('Admin Export - Filtering by product_id (no oligo_ids)', [
                        'order_product_id' => $request->order_product_id,
                        'product_id' => $orderProduct->product_id,
                        'order_id' => $request->order_id
                    ]);
                }
            }
        }
        
        // Filter by product_identifier if provided (for specific product item export)
        if ($request->has('product_identifier') && $request->product_identifier && $request->has('order_id') && $request->order_id) {
            // Similar logic as in orderDetail method
            $order = \App\Models\Order::with(['products'])->find($request->order_id);
            if ($order) {
                $matchingProductPivot = null;
                $matchingProductIndex = -1;
                foreach ($order->products as $index => $product) {
                    $pivotUuid = $product->pivot->uuid ?? '';
                    $pivotIndex = 'item_' . $index;
                    
                    if ($pivotUuid === $request->product_identifier || $pivotIndex === $request->product_identifier) {
                        $matchingProductPivot = $product->pivot;
                        $matchingProductIndex = $index;
                        break;
                    }
                }
                
                if ($matchingProductPivot && $matchingProductIndex >= 0) {
                    // Thử lọc dựa trên option data trước
                    $pivotOption = json_decode($matchingProductPivot->option ?? '{}', true);
                    $filteredSequenceIds = [];
                    
                    // Nếu có oligo_ids trong option, sử dụng chúng
                    if (isset($pivotOption['oligo_ids']) && is_array($pivotOption['oligo_ids'])) {
                        $filteredSequenceIds = $pivotOption['oligo_ids'];
                    }
                    // Nếu có oligo_sequence_id trong option, sử dụng nó
                    elseif (isset($pivotOption['oligo_sequence_id'])) {
                        $filteredSequenceIds = [$pivotOption['oligo_sequence_id']];
                    }
                    // Nếu có oligo_sequences trong option, lấy IDs từ đó
                    elseif (isset($pivotOption['oligo_sequences']) && is_array($pivotOption['oligo_sequences'])) {
                        $filteredSequenceIds = array_column($pivotOption['oligo_sequences'], 'id');
                    }
                    
                    // Nếu tìm thấy sequence IDs từ option data, sử dụng chúng
                    if (!empty($filteredSequenceIds)) {
                        $query->whereIn('id', $filteredSequenceIds);
                    } else {
                        // Fallback: sử dụng logic thứ tự
                        $sameNameCount = 0;
                        for ($i = 0; $i < $matchingProductIndex; $i++) {
                            if ($order->products[$i]->pivot->name === $matchingProductPivot->name) {
                                $sameNameCount++;
                            }
                        }
                        
                        $allSequences = $query->orderBy('id')->get();
                        $sequencesPerProduct = $matchingProductPivot->qty ?? 1;
                        $startIndex = $sameNameCount * $sequencesPerProduct;
                        
                        $filteredSequences = $allSequences->sortBy('id')->values()->slice($startIndex, $sequencesPerProduct);
                        
                        if ($filteredSequences->count() > 0) {
                            $query->whereIn('id', $filteredSequences->pluck('id')->toArray());
                        } else {
                            $query->where('id', -1);
                        }
                    }
                }
            }
        }

        // Filter by selected IDs if provided (for bulk export)
        if ($request->has('selected_ids') && is_array($request->selected_ids)) {
            $query->whereIn('id', $request->selected_ids);
        }

        $oligoSequences = $query->orderBy('id')->get();

        // Nếu không có OligoSequence từ DB, thử export từ option (manual order: oligo_sequences/gblock_items)
        if ($oligoSequences->isEmpty() && $request->has('order_product_id') && $request->order_product_id && $request->order_id) {
            $orderProduct = $this->findOrderProductRecord(
                (int) $request->order_id,
                $request->order_product_id,
                $request->get('product_type'),
                $request->get('product_name')
            );

            $option = $orderProduct ? json_decode($orderProduct->option ?? '{}', true) : [];
            $manualOligoItems = is_array($option) ? ($option['oligo_sequences'] ?? null) : null;

            if (is_array($manualOligoItems) && !empty($manualOligoItems)) {
                $fallbackProductName = $request->get('product_name', $orderProduct->name ?? '');
                $resolvedProductType = $this->determineProductType($fallbackProductName, collect());
                $oligoSequences = $this->buildManualOligoSequencesFromOption($manualOligoItems, (string) $fallbackProductName, $resolvedProductType);
            } else {
                // gblock_items vẫn dùng nhánh export manual hiện tại.
                $manualResponse = $this->exportManualOrderFromOption($request);
                if ($manualResponse) {
                    return $manualResponse;
                }
            }
        }

        if ($oligoSequences->isEmpty()) {
            return back()->with('error', __('messages.error.no_data_to_export'));
        }

        $order = null;
        $poCode = '';
        if ($request->has('order_id') && $request->order_id) {
            // Load order with related data for sheet2
            $order = \App\Models\Order::with(['customer'])->find($request->order_id);
            if ($order) {
                // Load province and ward names if available
                if ($order->province_id) {
                    $province = \App\Models\Province::where('code', $order->province_id)->first();
                    $order->province_name = $province->name ?? '';
                }
                if ($order->ward_id) {
                    $ward = \App\Models\Ward::where('code', $order->ward_id)->first();
                    $order->ward_name = $ward->name ?? '';
                }
                
                // Lấy poCode để dùng làm tên file
                $poCode = $request->get('po_code') ?? '';
                $productId = $request->get('product_id');
                
                if (!$poCode && $productId && $order->po_codes && is_array($order->po_codes)) {
                    $filteredSequences = $oligoSequences->where('product_id', $productId);
                    if ($filteredSequences->count() > 0) {
                        $productType = $this->determineProductType('', $filteredSequences);
                        if ($productType) {
                            foreach ($order->po_codes as $po) {
                                if (isset($po['product_type']) && $po['product_type'] === $productType) {
                                    $poCode = $po['po_code'] ?? '';
                                    break;
                                }
                            }
                        }
                    }
                }
                
                if (!$poCode) {
                    if ($order->po_codes && is_array($order->po_codes) && count($order->po_codes) > 0) {
                        $poCodes = collect($order->po_codes)->pluck('po_code')->filter()->toArray();
                        $poCode = count($poCodes) > 1 ? implode(', ', $poCodes) : ($poCodes[0] ?? '');
                    } elseif ($order->po_code) {
                        $poCode = $order->po_code;
                    }
                }
            }
        }
        
        // Tạo tên file từ poCode, loại bỏ các ký tự không hợp lệ cho tên file
        if (!empty($poCode)) {
            // Loại bỏ các ký tự không hợp lệ: / \ : * ? " < > |
            $sanitizedPoCode = preg_replace('/[\/\\\\:*?"<>|]/', '_', $poCode);
            $filename = $sanitizedPoCode . '.xlsx';
        } else {
            $filename = 'oligo_sequences_' . date('Y-m-d_H-i-s') . '.xlsx';
        }

        // Tạo file Excel thực sự (.xlsx) bằng cách tạo temporary file
        if (!class_exists('ZipArchive')) {
            return back()->with('error', __('messages.error.zip_extension_not_installed'));
        }
        
        $tempFile = tempnam(sys_get_temp_dir(), 'excel_');
        if ($tempFile === false) {
            return back()->with('error', __('messages.error.temp_transaction_create_failed'));
        }
        
        $zip = new \ZipArchive();
        
        if ($zip->open($tempFile, \ZipArchive::CREATE | \ZipArchive::OVERWRITE) !== TRUE) {
            @unlink($tempFile); // Clean up temp file on failure
            return back()->with('error', __('messages.error.cannot_create_excel'));
        }

        try {
            // Determine oligo type and get appropriate table structure
            $oligoType = $this->determineOligoTypeFromSequences($oligoSequences, $request);
            $tableConfig = $this->getTableConfigForOligoType($oligoType);

            // Oligo Plate (genomic, gspga, osp): gán position theo plate_fill_order khi chưa có
            if (in_array(strtolower($oligoType), ['genomic', 'gspga', 'osp'])) {
                $plateFillOrder = 'column';
                if ($request->has('order_id') && $request->order_id && $request->has('order_product_id') && $request->order_product_id) {
                    $opRow = DB::table('order_product')
                        ->where('id', $request->order_product_id)
                        ->where('order_id', $request->order_id)
                        ->first();
                    if ($opRow) {
                        $opt = json_decode($opRow->option ?? '{}', true);
                        $plateFillOrder = $opt['plate_fill_order'] ?? 'column';
                    }
                }
                $this->applyPlatePositionsForExport($oligoSequences, $plateFillOrder);
            }

            // Tạo [Content_Types].xml
            $contentTypes = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>' . "\n";
            $contentTypes .= '<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">';
            $contentTypes .= '<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>';
            $contentTypes .= '<Default Extension="xml" ContentType="application/xml"/>';
            $contentTypes .= '<Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>';
            $contentTypes .= '<Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>';
            if ($order) {
                $contentTypes .= '<Override PartName="/xl/worksheets/sheet2.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>';
            }
            $contentTypes .= '<Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/>';
            $contentTypes .= '</Types>';
            $zip->addFromString('[Content_Types].xml', $contentTypes);

            // Tạo _rels/.rels
            $rels = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>' . "\n";
            $rels .= '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">';
            $rels .= '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/>';
            $rels .= '</Relationships>';
            $zip->addFromString('_rels/.rels', $rels);

            // Tạo xl/_rels/workbook.xml.rels
            $workbookRels = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>' . "\n";
            $workbookRels .= '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">';
            $workbookRels .= '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/>';
            if ($order) {
                $workbookRels .= '<Relationship Id="rId3" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet2.xml"/>';
            }
            $workbookRels .= '<Relationship Id="rId2" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/>';
            $workbookRels .= '</Relationships>';
            $zip->addFromString('xl/_rels/workbook.xml.rels', $workbookRels);

            // Tạo xl/workbook.xml
            $workbook = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>' . "\n";
            $workbook .= '<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">';
            $workbook .= '<sheets>';
            $workbook .= '<sheet name="' . htmlspecialchars($this->tJs('export_sheet_details', 'Details'), ENT_XML1, 'UTF-8') . '" sheetId="1" r:id="rId1"/>';
            if ($order) {
                $workbook .= '<sheet name="' . htmlspecialchars($this->tJs('export_sheet_order_info', 'Order Info'), ENT_XML1, 'UTF-8') . '" sheetId="2" r:id="rId3"/>';
            }
            $workbook .= '</sheets>';
            $workbook .= '</workbook>';
            $zip->addFromString('xl/workbook.xml', $workbook);

            // Tạo xl/styles.xml
            $styles = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>' . "\n";
            $styles .= '<styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">';
            $styles .= '<fonts count="3">';
            $styles .= '<font><sz val="11"/><color theme="1"/><name val="Calibri"/><family val="2"/><scheme val="minor"/></font>'; // Normal
            $styles .= '<font><b/><sz val="11"/><color theme="1"/><name val="Calibri"/><family val="2"/><scheme val="minor"/></font>'; // Bold size 11
            $styles .= '<font><b/><sz val="18"/><color theme="1"/><name val="Calibri"/><family val="2"/><scheme val="minor"/></font>'; // Title bold size 18
            $styles .= '</fonts>';
            $styles .= '<fills count="2"><fill><patternFill patternType="none"/></fill><fill><patternFill patternType="gray125"/></fill></fills>';
            $styles .= '<borders count="1"><border><left/><right/><top/><bottom/><diagonal/></border></borders>';
            $styles .= '<cellStyleXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellStyleXfs>';
            $styles .= '<cellXfs count="6">';
            $styles .= '<xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0"/>'; // Style 0: Normal
            $styles .= '<xf numFmtId="0" fontId="1" fillId="0" borderId="0" xfId="0" applyFont="1"/>'; // Style 1: Bold size 11
            $styles .= '<xf numFmtId="0" fontId="2" fillId="0" borderId="0" xfId="0" applyFont="1"><alignment horizontal="center" vertical="center"/></xf>'; // Style 2: Title bold size 18, center
            $styles .= '<xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0"><alignment horizontal="left" vertical="top" wrapText="1"/></xf>'; // Style 3: Wrapped text
            $styles .= '<xf numFmtId="0" fontId="1" fillId="0" borderId="0" xfId="0" applyFont="1"><alignment horizontal="center" vertical="center"/></xf>'; // Style 4: Bold size 11, center (for section headers)
            $styles .= '<xf numFmtId="0" fontId="1" fillId="0" borderId="0" xfId="0" applyFont="1"><alignment horizontal="center" vertical="center"/></xf>'; // Style 5: Bold, center (for total row)
            $styles .= '</cellXfs>';
            $styles .= '</styleSheet>';
            $zip->addFromString('xl/styles.xml', $styles);

            // Tạo xl/worksheets/sheet1.xml với dữ liệu
            $worksheet = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>' . "\n";
            $worksheet .= '<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">';
            
            // Column widths for better readability
            $headerCount = count($tableConfig['headers']);
            $worksheet .= '<cols>';
            // Set appropriate width based on column index and oligo type
            // Default widths for standard types
            $widths = [
                0 => 10,  // A: No
                1 => 20,  // B: TÊN
                2 => 35,  // C: CHUỖI TRÌNH TỰ (or 5' MODIFICATION for endo_exo)
                3 => 12,  // D: OD (or CHUỖI TRÌNH TỰ for endo_exo)
                4 => 15,  // E: DẠNG OLIG (or 3' MODIFICATION for endo_exo)
                5 => 18,  // F: TÙY CHỈNH (or ĐỘ DÀI for endo_exo)
                6 => 15,  // G: ĐƠN GIÁ (or OD for endo_exo)
                7 => 15,  // H: PHỤ PHÍ (or GIÁ TRÌNH TỰ for endo_exo)
                8 => 18,  // I: (if exists) - increased for "Tổng thành tiền:" label
                9 => 20,  // J: THÀNH TIỀN
                10 => 30, // K: LOẠI OLIGO
            ];
            
            // Special handling for endo_exo type
            if ($oligoType === 'endo_exo') {
                $widths = [
                    0 => 10,  // A: №
                    1 => 20,  // B: TÊN
                    2 => 20,  // C: 5' MODIFICATION (reduced width)
                    3 => 50,  // D: CHUỖI TRÌNH TỰ
                    4 => 20,  // E: 3' MODIFICATION
                    5 => 12,  // F: ĐỘ DÀI
                    6 => 15,  // G: OD
                    7 => 15,  // H: GIÁ TRÌNH TỰ
                    8 => 15,  // I: GIÁ MODIFICATION
                    9 => 15,  // J: PHỤ PHÍ
                    10 => 20, // K: THÀNH TIỀN
                    11 => 30, // L: LOẠI OLIGO
                ];
            }
            
            for ($i = 0; $i < $headerCount; $i++) {
                $width = isset($widths[$i]) ? $widths[$i] : 15; // Default 15 for other columns
                $worksheet .= '<col min="' . ($i + 1) . '" max="' . ($i + 1) . '" width="' . $width . '" customWidth="1"/>';
            }
            $worksheet .= '</cols>';
            
            $worksheet .= '<sheetData>';

            $rowIndex = 0;

            // Header information nếu có order
            if ($order) {
                $poCode = $request->get('po_code') ?? '';
                $productId = $request->get('product_id');
                
                if (!$poCode && $productId && $order->po_codes && is_array($order->po_codes)) {
                    $filteredSequences = $oligoSequences->where('product_id', $productId);
                    if ($filteredSequences->count() > 0) {
                        $productType = $this->determineProductType('', $filteredSequences);
                        if ($productType) {
                            foreach ($order->po_codes as $po) {
                                if (isset($po['product_type']) && $po['product_type'] === $productType) {
                                    $poCode = $po['po_code'] ?? '';
                                    break;
                                }
                            }
                        }
                    }
                }
                
                if (!$poCode) {
                    if ($order->po_codes && is_array($order->po_codes) && count($order->po_codes) > 0) {
                        $poCodes = collect($order->po_codes)->pluck('po_code')->filter()->toArray();
                        $poCode = count($poCodes) > 1 ? implode(', ', $poCodes) : ($poCodes[0] ?? '');
                    } elseif ($order->po_code) {
                        $poCode = $order->po_code;
                    } else {
                        $poCode = $order->code ?? $order->id;
                    }
                }

                // Kiểm tra nếu $poCode đã có prefix "OLI-PO#" thì không thêm lại
                $displayPoCode = $poCode;
                if (!empty($poCode) && strpos($poCode, 'OLI-PO#') !== 0) {
                    $displayPoCode = 'OLI-PO#' . $poCode;
                }

                $rowIndex++;
                $worksheet .= '<row r="' . $rowIndex . '"><c r="A' . $rowIndex . '" s="1" t="inlineStr"><is><t>' . htmlspecialchars($this->tJs('export_po_no', 'PO No.')) . '</t></is></c><c r="B' . $rowIndex . '"/><c r="C' . $rowIndex . '" s="0" t="inlineStr"><is><t>' . htmlspecialchars($displayPoCode) . '</t></is></c></row>'; // Label A-B, value C
                $rowIndex++;
                $worksheet .= '<row r="' . $rowIndex . '"><c r="A' . $rowIndex . '" s="1" t="inlineStr"><is><t>' . htmlspecialchars($this->tJs('export_order_time', 'Order time')) . '</t></is></c><c r="B' . $rowIndex . '"/><c r="C' . $rowIndex . '" s="0" t="inlineStr"><is><t>' . optional($order->created_at)->format('Y-m-d H:i:s') . '</t></is></c></row>'; // Label A-B, value C
                $rowIndex++;
                $worksheet .= '<row r="' . $rowIndex . '"><c r="A' . $rowIndex . '" s="1" t="inlineStr"><is><t>' . htmlspecialchars($this->tJs('export_detail_id', 'Detail ID')) . '</t></is></c><c r="B' . $rowIndex . '"/><c r="C' . $rowIndex . '" s="0"><v>' . $order->id . '</v></c></row>'; // Label A-B, value C
                $rowIndex++; // Empty row
            }

            // Row 4: "Danh sách chi tiết các Oligo" (merged and centered, bold size 18)
            // Calculate last column letter based on headers count
            $headerCount = count($tableConfig['headers']);
            $lastColLetter = $this->numberToColumnLetter($headerCount - 1);
            
            $rowIndex++;
            $headerRowIndex = $rowIndex;
            $worksheet .= '<row r="' . $rowIndex . '">';
            $worksheet .= '<c r="A' . $rowIndex . '" s="2" t="inlineStr"><is><t>' . htmlspecialchars($this->tJs('export_oligo_list_title', 'Oligo details list')) . '</t></is></c>'; // Style 2: Title bold size 18, center
            $worksheet .= '</row>';

            // Column headers
            $rowIndex++;
            $worksheet .= '<row r="' . $rowIndex . '">';
            $colIndex = 0;
            foreach ($tableConfig['headers'] as $header) {
                $colLetter = $this->numberToColumnLetter($colIndex++);
                $worksheet .= '<c r="' . $colLetter . $rowIndex . '" s="1" t="inlineStr"><is><t>' . htmlspecialchars($header) . '</t></is></c>';
            }
            $worksheet .= '</row>';

            // Data rows
            $index = 1;
            $total = 0;
            foreach ($oligoSequences as $sequence) {
                $rowIndex++;
                $worksheet .= '<row r="' . $rowIndex . '">';
                $colIndex = 0;
                foreach ($tableConfig['columns'] as $column) {
                    $colLetter = $this->numberToColumnLetter($colIndex++);
                    $value = $this->getColumnValue($sequence, $column, $index, $oligoType);
                    $isNumber = in_array($column, ['id', 'length', 'sequencePrice', 'modifiedPrice', 'unitPrice', 'surcharge', 'totalPrice']);
                    
                    if ($isNumber && is_numeric($value)) {
                        $worksheet .= '<c r="' . $colLetter . $rowIndex . '"><v>' . $value . '</v></c>';
                    } else {
                        $worksheet .= '<c r="' . $colLetter . $rowIndex . '" t="inlineStr"><is><t>' . htmlspecialchars($value) . '</t></is></c>';
                    }
                }
                $worksheet .= '</row>';
                $index++;
                $total += (int)$sequence->total_price;
            }

            // Total row - place in "THÀNH TIỀN" column
            $totalRowIndex = null;
            $totalColLetter = null;
            if ($order && count($oligoSequences) > 0) {
                // Find the index of "THÀNH TIỀN" column
                $thanhTienIndex = array_search('totalPrice', $tableConfig['columns']);
                if ($thanhTienIndex !== false) {
                    $rowIndex++;
                    $totalRowIndex = $rowIndex;
                    $totalColLetter = $this->numberToColumnLetter($thanhTienIndex);
                    $worksheet .= '<row r="' . $rowIndex . '">';
                    // Fill empty cells before the label column (if label column exists)
                    if ($thanhTienIndex > 0) {
                        for ($i = 0; $i < $thanhTienIndex - 1; $i++) {
                            $colLetter = $this->numberToColumnLetter($i);
                            $worksheet .= '<c r="' . $colLetter . $rowIndex . '"/>';
                        }
                        // Place label "Tổng thành tiền:" in the cell before "THÀNH TIỀN" column - use style 5 (bold)
                        $labelColLetter = $this->numberToColumnLetter($thanhTienIndex - 1);
                        $worksheet .= '<c r="' . $labelColLetter . $rowIndex . '" s="5" t="inlineStr"><is><t>' . htmlspecialchars($this->tJs('export_total_amount_label', 'Total amount:')) . '</t></is></c>';
                    }
                    // Place total amount in "THÀNH TIỀN" column - use style 5 (bold, center)
                    $worksheet .= '<c r="' . $totalColLetter . $rowIndex . '" s="5"><v>' . $total . '</v></c>';
                    $worksheet .= '</row>';
                }
            }

            // Plate Grid for Genomic Plate products
            $isGenomicPlate = $this->isGenomicPlateProduct($oligoType, $oligoSequences);
            $plateGridMergeCells = [];
            if ($isGenomicPlate) {
                $rowIndex += 2; // Empty rows before plate grid
                $plateGridData = $this->buildPlateGrid($oligoSequences, $rowIndex);
                $worksheet .= $plateGridData['rows'];
                $plateGridMergeCells = $plateGridData['mergeCells'];
                $rowIndex = $plateGridData['endRow'];
            }

            $worksheet .= '</sheetData>';
            
            // Merge cells
            $worksheet .= '<mergeCells>';
            // Merge A:B for PO No., Order time, Detail ID (labels span columns A and B)
            if ($order) {
                $worksheet .= '<mergeCell ref="A1:B1"/>';
                $worksheet .= '<mergeCell ref="A2:B2"/>';
                $worksheet .= '<mergeCell ref="A3:B3"/>';
            }
            // Merge cells for "Danh sách chi tiết các Oligo" header
            $worksheet .= '<mergeCell ref="A' . $headerRowIndex . ':' . $lastColLetter . $headerRowIndex . '"/>';
            // No merge needed for "Tổng thành tiền" - it's placed directly in the "THÀNH TIỀN" column
            // Merge cells for Plate Grid titles if exists
            foreach ($plateGridMergeCells as $mergeCell) {
                $worksheet .= '<mergeCell ref="' . $mergeCell . '"/>';
            }
            $worksheet .= '</mergeCells>';
            
            $worksheet .= '</worksheet>';
            $zip->addFromString('xl/worksheets/sheet1.xml', $worksheet);

            // Tạo sheet2.xml với thông tin đơn hàng (Order Info)
            if ($order) {
                $sheet2 = $this->buildOrderInfoSheet($order, $request);
                $zip->addFromString('xl/worksheets/sheet2.xml', $sheet2);
            }

            $zip->close();

            return response()->download($tempFile, $filename, [
                'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
                'Content-Disposition' => 'attachment; filename="' . $filename . '"',
            ])->deleteFileAfterSend(true);
            
        } catch (\Exception $e) {
            // Đảm bảo đóng zip và xóa temp file nếu có lỗi
            if (isset($zip) && $zip->numFiles > 0) {
                $zip->close();
            }
            if (isset($tempFile) && file_exists($tempFile)) {
                @unlink($tempFile);
            }
            
            \Illuminate\Support\Facades\Log::error('Error exporting Excel file', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);
            
            return back()->with('error', __('messages.error.export_failed') . ': ' . $e->getMessage());
        }
    }

    /**
     * Show detailed order-level oligo page for admin
     */
    public function orderDetail(Request $request)
    {
        $orderId = (int) $request->get('order_id');
        $orderProductId = $request->get('order_product_id');
        $productId = $request->get('product_id'); // Keep for backward compatibility
        $productName = $request->get('product_name');
        $poCode = $request->get('po_code');
        $productIdentifier = $request->get('product_identifier');
        $productType = $request->get('product_type');
        $productCount = $request->get('product_count');
        $poIndex = $request->get('po_index');
        
        if (!$orderId) {
            abort(404, __('messages.error.order_not_found'));
        }

        // Get order information ONCE
        $order = \App\Models\Order::with(['products'])->find($orderId);
        if (!$order) {
            abort(404, __('messages.error.order_not_found'));
        }

        // Build query for oligo sequences
        $query = OligoSequence::with(['product', 'user'])
            ->where('order_id', $orderId)
            ->orderBy('id');
        
        // Initialize variables
        $orderCode = '';
        $orderProductName = $productName ?: ($order->products->count() > 0 ? ($order->products->first()->name ?? '') : '');
        $matchingProductPivot = null;
        $matchingProductIndex = -1;
        
        // Filter by order_product_id (most accurate method)
        if ($orderProductId) {
            $orderProduct = DB::table('order_product')
                ->where('id', $orderProductId)
                ->where('order_id', $orderId)
                ->first();

            // Fallback: khi id không khớp (link cũ hoặc id=0 do thiếu AUTO_INCREMENT),
            // tìm theo product_type hoặc product_name từ URL
            if (!$orderProduct) {
                $allOrderProducts = DB::table('order_product')->where('order_id', $orderId)->get();
                foreach ($allOrderProducts as $candidate) {
                    $candidateOption = json_decode($candidate->option ?? '{}', true);
                    $candidateType   = strtolower(trim($candidateOption['product_type'] ?? ''));
                    $urlType         = strtolower(trim($productType ?? ''));
                    $urlName         = strtolower(trim($productName ?? ''));
                    $candidateName   = strtolower(trim($candidate->name ?? ''));
                    if (($urlType && $candidateType && str_contains($candidateType, $urlType))
                        || ($urlType && $candidateType && str_contains($urlType, $candidateType))
                        || ($urlName && $candidateName && str_contains($candidateName, $urlName))
                        || ($urlName && $candidateName && str_contains($urlName, $candidateName))
                    ) {
                        $orderProduct = $candidate;
                        \Illuminate\Support\Facades\Log::info('Admin Order Detail - Fallback match by product_type/name', [
                            'order_product_id_from_url' => $orderProductId,
                            'matched_id'    => $candidate->id,
                            'product_type'  => $candidateType,
                            'order_id'      => $orderId,
                        ]);
                        break;
                    }
                }
            }

            if ($orderProduct) {
                // Parse option to get oligo_ids (most accurate)
                $option = json_decode($orderProduct->option ?? '{}', true);
                $oligoIds = [];
                
                // Try to get oligo IDs from option
                if (isset($option['oligo_ids']) && is_array($option['oligo_ids'])) {
                    $oligoIds = $option['oligo_ids'];
                } elseif (isset($option['oligo_sequence_id'])) {
                    $oligoIds = [$option['oligo_sequence_id']];
                } elseif (isset($option['oligo_sequences']) && is_array($option['oligo_sequences'])) {
                    $oligoIds = array_column($option['oligo_sequences'], 'id');
                }
                
                // If we have specific oligo IDs, use them (MOST ACCURATE)
                if (!empty($oligoIds)) {
                    $query->whereIn('id', $oligoIds);
                    
                    \Illuminate\Support\Facades\Log::info('Admin Order Detail - Filtering by oligo_ids', [
                        'order_product_id' => $orderProductId,
                        'product_id' => $orderProduct->product_id,
                        'oligo_ids_count' => count($oligoIds),
                        'order_id' => $orderId
                    ]);
                } else {
                    // Fallback to product_id if no oligo_ids found
                    $query->where('product_id', $orderProduct->product_id);
                    
                    \Illuminate\Support\Facades\Log::info('Admin Order Detail - Filtering by product_id (no oligo_ids)', [
                        'order_product_id' => $orderProductId,
                        'product_id' => $orderProduct->product_id,
                        'order_id' => $orderId
                    ]);
                }
            }
        }
        // Fallback: filter by product_id
        elseif ($productId) {
            $query->where('product_id', $productId);
            
            \Illuminate\Support\Facades\Log::info('Admin Order Detail - Filtering by product_id', [
                'product_id' => $productId,
                'order_id' => $orderId
            ]);
        }
        
        // Execute query
        $allSequences = $query->get();
        
        \Illuminate\Support\Facades\Log::info('Admin Order Detail - Sequences loaded', [
            'order_id' => $orderId,
            'order_product_id' => $orderProductId,
            'product_id' => $productId,
            'sequences_count' => $allSequences->count()
        ]);

        // Manual order: hiển thị từ option (oligo_sequences/gblock_items) khi không có OligoSequence trong DB
        if ($allSequences->isEmpty() && $orderProductId) {
            $op = $this->findOrderProductRecord($orderId, $orderProductId, $productType, $productName);
            if ($op) {
                $opt = json_decode($op->option ?? '{}', true);
                $items = $opt['oligo_sequences'] ?? $opt['gblock_items'] ?? null;
                if (!empty($items) && is_array($items)) {
                    $isOligo = isset($opt['oligo_sequences']);

                    if (!$isOligo) {
                        // G-block: giữ nguyên view đơn giản
                        return view('backend.oligo.order-detail-manual', [
                            'order'        => $order,
                            'orderProduct' => $op,
                            'items'        => $items,
                            'isOligo'      => false,
                            'orderCode'    => $request->get('po_code', ''),
                            'productName'  => $request->get('product_name', $op->name ?? ''),
                        ]);
                    }

                    // Oligo: chuyển đổi sang formattedSequences và dùng order-detail.blade.php
                    $manualProductName = $request->get('product_name', $op->name ?? '');
                    // Luôn dùng determineProductType từ tên sản phẩm để lấy đúng sub-type
                    // (premium, probe, endo_exo, single_fluor...) thay vì short-code từ URL ('oli').
                    $resolvedType = $this->determineProductType($manualProductName, collect())
                        ?: 'standard';
                    // Nếu type vẫn là 'standard' nhưng items có modifier → cố xác định thêm từ modifier content
                    if ($resolvedType === 'standard') {
                        $hasModifier = collect($items)->contains(fn($i) => isset($i['modifier']) && trim((string)($i['modifier'])) !== '');
                        if ($hasModifier) {
                            // Fallback: dùng product name để phân biệt probe/endo_exo/single_fluor
                            $nameLow = mb_strtolower($manualProductName, 'UTF-8');
                            if (str_contains($nameLow, 'probe') || str_contains($nameLow, 'taqman'))                           $resolvedType = 'probe';
                            elseif (str_contains($nameLow, 'endo') || str_contains($nameLow, 'exo'))                           $resolvedType = 'endo_exo';
                            elseif (str_contains($nameLow, 'single') || str_contains($nameLow, 'fluor'))                       $resolvedType = 'single_fluor';
                            else                                                                                                $resolvedType = 'endo_exo';
                        }
                    }

                    $formattedItems = array_values(array_map(function ($item) use ($resolvedType, $manualProductName) {
                        $seq    = $item['sequence'] ?? '';
                        $length = strlen(preg_replace('/[^ATCGatcgRYSWKMBDHVNryswkmbdhvn]/u', '', $seq)) ?: strlen($seq);

                        // Hỗ trợ cả 2 format:
                        //   - Đơn tay: don_gia / sl / thanh_tien / modifier / wet_dry
                        //   - Đơn frontend: total_price / totalPrice / sequence_price / modified_price / probe / oligo_form
                        $isSystemOrder = isset($item['total_price']) || isset($item['totalPrice']);

                        if ($isSystemOrder) {
                            $totalPrice    = (float)($item['total_price']    ?? $item['totalPrice']    ?? 0);
                            $seqPrice      = (float)($item['sequence_price'] ?? $item['sequencePrice'] ?? 0);
                            $modPrice      = (float)($item['modified_price'] ?? $item['modifiedPrice'] ?? 0);
                            $surcharge     = (float)($item['surcharge']      ?? 0);
                            $unitPrice     = (float)($item['unit_price']     ?? $item['unitPrice']     ?? 0);
                            $norm          = $item['customization'] ?? $item['normalization'] ?? null;
                            $wetDry        = strtolower(trim($item['oligo_form'] ?? $item['oligoForm'] ?? 'solution'));
                            $form          = ($wetDry === 'dry' || $wetDry === 'khô') ? 'dry' : 'solution';
                            $probeVal      = ($resolvedType === 'probe') ? ($item['probe'] ?? $item['modifier'] ?? null) : null;
                            $fivePrimeMod  = ($resolvedType !== 'probe') ? ($item['five_prime_mod'] ?? $item['modified5prime'] ?? $item['modifier'] ?? null) : null;
                            $threePrimeMod = $item['three_prime_mod'] ?? $item['modified3prime'] ?? null;
                            // Dùng oligo_type đã lưu nếu có, không tính lại từ length
                            $oligoTypeLabel = $item['oligo_type'] ?? $item['oligoType'] ?? $this->resolveOligoTypeByLength($resolvedType, $length, $manualProductName);
                        } else {
                            // Đơn tay thủ công
                            $donGia        = (float)($item['don_gia'] ?? 0);
                            $sl            = (int)($item['sl'] ?? 1);
                            $totalPrice    = (float)($item['thanh_tien'] ?? ($donGia * $sl));
                            $seqPrice      = $totalPrice;
                            $modPrice      = 0;
                            $surcharge     = 0;
                            $unitPrice     = $length > 0 ? $totalPrice / $length : $donGia;
                            $norm          = $item['normalization'] ?? null;
                            $wetDry        = strtolower(trim($item['wet_dry'] ?? 'wet'));
                            $form          = ($wetDry === 'dry' || $wetDry === 'khô') ? 'dry' : 'solution';
                            $modifier      = $item['modifier'] ?? null;
                            $probeVal      = ($resolvedType === 'probe') ? $modifier : null;
                            $fivePrimeMod  = ($resolvedType !== 'probe') ? $modifier : null;
                            $threePrimeMod = null;
                            $oligoTypeLabel = $this->resolveOligoTypeByLength($resolvedType, $length, $manualProductName);
                        }

                        return \App\Helpers\OligoDisplayHelper::formatOligoSequence([
                            'name'           => $item['ten'] ?? $item['name'] ?? '',
                            'sequence'       => $seq,
                            'length'         => $length,
                            'od'             => $item['od'] ?? '3+',
                            'oligo_form'     => $form,
                            'oligo_type'     => $oligoTypeLabel,
                            'unit_price'     => $unitPrice,
                            'sequence_price' => $seqPrice,
                            'modified_price' => $modPrice,
                            'total_price'    => $totalPrice,
                            'surcharge'      => $surcharge,
                            'five_prime_mod' => $fivePrimeMod,
                            'three_prime_mod' => $threePrimeMod,
                            'probe'          => $probeVal,
                            'customization'  => $norm,
                        ]);
                    }, $items));

                    $totalAmount = array_sum(array_map(
                        fn($i) => (float)($i['thanh_tien'] ?? $i['total_price'] ?? $i['totalPrice'] ?? 0),
                        $items
                    ));
                    $avgLength   = count($formattedItems) > 0
                        ? (int)round(array_sum(array_column($formattedItems, 'length')) / count($formattedItems))
                        : 0;

                    $totalBasePrice = array_sum(array_map(
                        fn($i) => (float)($i['sequence_price'] ?? $i['sequencePrice'] ?? $i['thanh_tien'] ?? $i['total_price'] ?? $i['totalPrice'] ?? 0),
                        $items
                    ));
                    $totalSurcharge = array_sum(array_map(
                        fn($i) => (float)($i['surcharge'] ?? 0),
                        $items
                    ));

                    $manualStats = [
                        'total_sequences'  => count($items),
                        'total_amount'     => $totalAmount,
                        'total_base_price' => $totalBasePrice ?: $totalAmount,
                        'total_surcharge'  => $totalSurcharge,
                        'packaging_fee'    => 0,
                        'avg_length'       => $avgLength,
                    ];

                    $manualPaginator = new \Illuminate\Pagination\LengthAwarePaginator(
                        collect($formattedItems),
                        count($formattedItems),
                        max(count($formattedItems), 1),
                        1,
                        ['path' => request()->url(), 'pageName' => 'page']
                    );

                    $plateFillOrder = $opt['plate_fill_order'] ?? 'column';
                    // Oligo Plate types: Genomic Plate + Oligo Screening Plate (osp)
                    $isOligoPlate = in_array(strtolower($resolvedType ?: ''), ['genomic-plate', 'gspga', 'genomic', 'osp']);

                    return view('backend.oligo.order-detail', [
                        'sequences'           => $manualPaginator,
                        'formattedSequences'  => $formattedItems,
                        'allFormattedSequences' => $formattedItems,
                        'order'               => $order,
                        'orderId'             => $orderId,
                        'orderCode'           => $request->get('po_code', ''),
                        'orderProductName'    => $manualProductName,
                        'productType'         => $resolvedType ?: 'standard',
                        'productId'           => $productId,
                        'poCode'              => $request->get('po_code'),
                        'stats'               => $manualStats,
                        'isManualOrder'       => true,
                        'orderProductId'      => (int) $op->id,
                        'plateFillOrder'      => $plateFillOrder,
                        'showPlateLayoutOption' => $isOligoPlate,
                    ]);
                }
            }
        }
        
        // ✅ Hiển thị TẤT CẢ sequences trên cùng 1 trang (không pagination)
        $perPage = max(1, $allSequences->count()); // Set perPage = total để hiển thị tất cả (min 1 to avoid division by zero)
        $currentPage = 1;
        $offset = 0;
        $paginatedSequences = $allSequences; // Sử dụng tất cả sequences
        
        $sequences = new \Illuminate\Pagination\LengthAwarePaginator(
            $paginatedSequences,
            $allSequences->count(),
            $perPage,
            $currentPage,
            [
                'path' => request()->url(),
                'pageName' => 'page',
            ]
        );
        
        $sequences->appends(request()->query());

        // Get the correct PO code - improved logic
        if ($poCode) {
            // Nếu có po_code từ URL, sử dụng nó
            $orderCode = $poCode;
        } elseif ($productId && $order->po_codes && is_array($order->po_codes)) {
            // Tìm PO code dựa trên product_type và thứ tự sản phẩm
            $productType = null;
            if ($sequences->count() > 0) {
                $productType = $this->determineProductType($orderProductName, $sequences);
            }
            
            if ($productType) {
                // Đếm số sản phẩm cùng loại trước sản phẩm hiện tại
                $sameTypeCount = 0;
                if ($matchingProductIndex >= 0) {
                    for ($i = 0; $i < $matchingProductIndex; $i++) {
                        $tempProductType = $this->determineProductType($order->products[$i]->pivot->name, collect());
                        if ($tempProductType === $productType) {
                            $sameTypeCount++;
                        }
                    }
                }
                
                foreach ($order->po_codes as $po) {
                    if (isset($po['product_type']) && $po['product_type'] === $productType) {
                        // Nếu có nhiều PO codes cùng type, chọn theo thứ tự
                        if ($sameTypeCount > 0) {
                            $sameTypeCount--;
                            continue;
                        }
                        $orderCode = $po['po_code'] ?? '';
                        break;
                    }
                }
            }
        }
        
        // Fallback to general logic if no specific product PO code found
        if (!$orderCode) {
            if ($order->po_codes && is_array($order->po_codes) && count($order->po_codes) > 0) {
                // If multiple PO codes, use the first one or combine them
                $poCodes = collect($order->po_codes)->pluck('po_code')->filter()->toArray();
                $orderCode = count($poCodes) > 1 ? implode(', ', $poCodes) : ($poCodes[0] ?? '');
            } elseif ($order->po_code) {
                $orderCode = $order->po_code;
            } else {
                $orderCode = $order->code ?: ('#' . $orderId);
            }
        }
        
        // Determine product type for proper display
        $productType = $this->determineProductType($orderProductName, $sequences);
        
        // Debug product type detection
        \Illuminate\Support\Facades\Log::info('Admin Order Detail Debug', [
            'order_id' => $orderId,
            'product_id' => $productId,
            'product_identifier' => $productIdentifier,
            'order_product_name' => $orderProductName,
            'detected_product_type' => $productType,
            'sequences_count' => $sequences->count(),
            'first_sequence_oligo_type' => $sequences->first()?->oligo_type ?? 'N/A',
            'first_sequence_five_prime_mod' => $sequences->first()?->five_prime_mod ?? 'N/A',
            'first_sequence_three_prime_mod' => $sequences->first()?->three_prime_mod ?? 'N/A',
            'all_oligo_types' => $sequences->pluck('oligo_type')->toArray(),
            'has_modifications' => $sequences->where(function($seq) { 
                return !empty($seq->five_prime_mod) || !empty($seq->three_prime_mod); 
            })->count(),
            'sequence_ids' => $sequences->pluck('id')->toArray(),
            'order_products_info' => $order->products->map(function($product) {
                return [
                    'product_id' => $product->id,
                    'name' => $product->pivot->name,
                    'qty' => $product->pivot->qty,
                    'uuid' => $product->pivot->uuid ?? 'N/A',
                    'option' => $product->pivot->option ?? 'N/A'
                ];
            })->toArray()
        ]);

        // Calculate packaging fee (order_product.price - sum of sequences total_price)
        $packagingFee = 0;
        if ($orderProductId && isset($orderProduct)) {
            $totalSequencesPrice = $allSequences->sum('total_price');
            $packagingFee = $orderProduct->price - $totalSequencesPrice;
            
            \Illuminate\Support\Facades\Log::info('Admin Order Detail - Packaging Fee Calculation', [
                'order_product_id' => $orderProductId,
                'order_product_price' => $orderProduct->price,
                'total_sequences_price' => $totalSequencesPrice,
                'packaging_fee' => $packagingFee
            ]);
        }
        
        // Calculate statistics from ALL sequences (not paginated)
        $stats = [
            'total_sequences' => $allSequences->count(),
            'total_base_price' => $allSequences->sum('sequence_price'),
            'total_surcharge' => $allSequences->sum('surcharge'),
            'packaging_fee' => $packagingFee,
            'total_amount' => $allSequences->sum('total_price') + $packagingFee,
            'total_length' => $allSequences->sum('length'),
            'avg_length' => $allSequences->count() > 0 ? round($allSequences->avg('length'), 1) : 0,
            'status_counts' => $allSequences->groupBy('status')->map->count(),
            'oligo_types' => $allSequences->pluck('oligo_type')->unique()->values(),
            'form_counts' => $allSequences->groupBy('oligo_form')->map->count(),
        ];

        // Log sequences before formatting
        \Illuminate\Support\Facades\Log::info('Admin Order Detail - Sequences before formatting', [
            'total_sequences' => $sequences->count(),
            'sequences_with_null' => $sequences->filter(function($seq) { return $seq === null; })->count(),
            'sequence_ids' => $sequences->pluck('id')->toArray()
        ]);
        
        // Check if sequences is empty after filtering
        if ($sequences->count() === 0) {
            \Illuminate\Support\Facades\Log::warning('Admin Order Detail - No sequences after filtering', [
                'order_id' => $orderId,
                'product_id' => $productId,
                'product_identifier' => $productIdentifier,
                'original_sequences_count' => OligoSequence::where('order_id', $orderId)->count()
            ]);
        }
        
        // Format sequences using OligoDisplayHelper for consistency with cart-details
        $formattedSequences = $sequences->filter(function($seq) {
            return $seq !== null;
        })->map(function($seq) use ($productType) {
            return \App\Helpers\OligoDisplayHelper::formatOligoSequence([
                'id' => $seq->id,
                'name' => $seq->name,
                'sequence' => $seq->sequence,
                'sequence_with_s' => $seq->sequence_with_s,
                'length' => $seq->length,
                'oligo_type' => $seq->oligo_type,
                'oligo_form' => $seq->oligo_form,
                'unit_price' => $seq->unit_price,
                'surcharge' => $seq->surcharge,
                'dry_form_surcharge' => $seq->dry_form_surcharge ?? 0,
                'item_surcharge' => $seq->item_surcharge ?? 0,
                'total_price' => $seq->total_price,
                'five_prime_mod' => $seq->five_prime_mod,
                'three_prime_mod' => $seq->three_prime_mod,
                'probe' => $seq->probe,
                'fluorescent_range' => $seq->fluorescent_range,
                'quenching_range' => $seq->quenching_range,
                'output_amount' => $seq->output_amount,
                's_count' => $seq->s_count,
                'od' => $seq->od,
                'purity' => $seq->purity,
                'yield' => $seq->yield,
                'tat' => $seq->tat,
                'customization' => $seq->customization,
                'base_price' => $seq->base_price,
                'sequence_price' => $seq->sequence_price,
                'modified_price' => $seq->modified_price,
                'position' => $seq->position, // Thêm field position cho Genomic Plate
                'product_type' => $productType,
                'created_at' => $seq->created_at ? $seq->created_at->format('d/m/Y H:i') : now()->format('d/m/Y H:i'),
            ]);
        });
        
        // Debug log để kiểm tra dữ liệu
        \Illuminate\Support\Facades\Log::info('Admin Order Detail - Final Data', [
            'order_id' => $orderId,
            'product_id' => $productId,
            'product_identifier' => $productIdentifier,
            'product_name' => $productName,
            'po_code' => $poCode,
            'order_product_name' => $orderProductName,
            'final_order_code' => $orderCode,
            'order_po_codes_raw' => $order->po_codes,
            'sequences_count' => $sequences->count(),
            'sample_sequence' => ($first = $sequences->first()) ? [
                'id'             => $first->id,
                'name'           => $first->name,
                'sequence'       => $first->sequence,
                'sequence_with_s' => $first->sequence_with_s,
                'five_prime_mod' => $first->five_prime_mod,
                'three_prime_mod' => $first->three_prime_mod,
                's_count'        => $first->s_count,
                'oligo_type'     => $first->oligo_type,
                'total_price'    => $first->total_price,
            ] : null,
            'formatted_sample' => $formattedSequences->first()
        ]);

        // Thêm debug trực tiếp cho formattedSequences
        \Illuminate\Support\Facades\Log::info('Admin Order Detail - FormattedSequences Debug', [
            'formatted_sequences_count' => $formattedSequences->count(),
            'formatted_sequences_data' => $formattedSequences->toArray(),
            'sequences_count' => $sequences->count(),
            'sequences_data' => $sequences->toArray(),
            'order_id' => $orderId,
            'product_id' => $productId,
            'po_code' => $poCode,
            'product_type' => $productType
        ]);
        
        // ✅ Format TẤT CẢ sequences (không chỉ trang hiện tại) để render plate grid
        $allFormattedSequences = $allSequences->map(function($seq) use ($productType) {
            return \App\Helpers\OligoDisplayHelper::formatOligoSequence([
                'id' => $seq->id,
                'name' => $seq->name,
                'sequence' => $seq->sequence,
                'sequence_with_s' => $seq->sequence_with_s,
                'length' => $seq->length,
                'oligo_type' => $seq->oligo_type,
                'oligo_form' => $seq->oligo_form,
                'unit_price' => $seq->unit_price,
                'surcharge' => $seq->surcharge,
                'dry_form_surcharge' => $seq->dry_form_surcharge ?? 0,
                'item_surcharge' => $seq->item_surcharge ?? 0,
                'total_price' => $seq->total_price,
                'five_prime_mod' => $seq->five_prime_mod,
                'three_prime_mod' => $seq->three_prime_mod,
                'probe' => $seq->probe,
                'fluorescent_range' => $seq->fluorescent_range,
                'quenching_range' => $seq->quenching_range,
                'output_amount' => $seq->output_amount,
                's_count' => $seq->s_count,
                'od' => $seq->od,
                'purity' => $seq->purity,
                'yield' => $seq->yield,
                'tat' => $seq->tat,
                'customization' => $seq->customization,
                'base_price' => $seq->base_price,
                'sequence_price' => $seq->sequence_price,
                'modified_price' => $seq->modified_price,
                'position' => $seq->position, // Thêm field position cho Genomic Plate
                'product_type' => $productType,
                'created_at' => $seq->created_at ? $seq->created_at->format('d/m/Y H:i') : now()->format('d/m/Y H:i'),
            ]);
        })->values()->toArray();
        
        $orderProduct = $orderProductId
            ? DB::table('order_product')->where('id', $orderProductId)->where('order_id', $orderId)->first()
            : null;
        $opOption = $orderProduct ? (json_decode($orderProduct->option ?? '{}', true) ?: []) : [];
        $isManualOrder = !empty($opOption['manual_order']);
        $plateFillOrder = $opOption['plate_fill_order'] ?? 'column';
        // Oligo Plate types: Genomic Plate + Oligo Screening Plate (osp)
        $isOligoPlate = in_array(strtolower($productType ?? ''), ['genomic-plate', 'gspga', 'genomic', 'osp']);
        $showPlateLayoutOption = $isManualOrder && $isOligoPlate;

        return view('backend.oligo.order-detail', [
            'sequences' => $sequences, // Keep paginator for pagination
            'formattedSequences' => $formattedSequences->values()->toArray(), // Convert to array for JavaScript (chỉ trang hiện tại)
            'allFormattedSequences' => $allFormattedSequences, // ✅ TẤT CẢ sequences để render plate grid
            'order' => $order,
            'orderId' => $orderId,
            'orderCode' => $orderCode,
            'orderProductName' => $orderProductName,
            'productType' => $productType,
            'productId' => $productId,
            'poCode' => $poCode,
            'stats' => $stats,
            'isManualOrder' => $isManualOrder,
            'orderProductId' => $orderProductId ? (int) $orderProductId : null,
            'plateFillOrder' => $plateFillOrder,
            'showPlateLayoutOption' => $showPlateLayoutOption,
        ]);
    }

    /**
     * Check if a sequence product name matches a given product type
     */
    private function sequenceMatchesProductType($sequenceProductName, $productType)
    {
        $typePatterns = [
            'hiod' => ['hiod oligo'],
            'long' => ['long oligo'],
            'premium' => ['premium oligo'],
            'probe' => ['taqman probe'],
            'endo_exo' => ['endo-exo modification'],
            'single_fluor' => ['single flourescene modification'],
            'oligo' => ['oligo', 'primer', 'probe', 'single', 'fluor', 'modification'],
            'bio' => ['bio', 'biological', 'enzyme'],
            'service' => ['service', 'dịch vụ'],
            'equipment' => ['equipment', 'thiết bị', 'instrument']
        ];
        
        if (isset($typePatterns[$productType])) {
            foreach ($typePatterns[$productType] as $pattern) {
                if (strpos($sequenceProductName, $pattern) !== false) {
                    return true;
                }
            }
        }
        
        return false;
    }

    /**
     * Lưu cách xếp plate (xếp dọc / xếp ngang) cho đơn tay - Oligo Plate.
     * POST: order_product_id, plate_fill_order (column|row)
     */
    public function savePlateLayout(Request $request)
    {
        $request->validate([
            'order_product_id' => 'required|integer',
            'order_id'         => 'required|integer',
            'plate_fill_order' => 'required|in:column,row',
        ]);

        $orderProductId = (int) $request->order_product_id;
        $orderId        = (int) $request->order_id;
        $plateFillOrder = $request->plate_fill_order;

        $op = DB::table('order_product')->where('id', $orderProductId)->where('order_id', $orderId)->first();
        if (!$op) {
            return response()->json(['success' => false, 'message' => __('messages.error.not_found')]);
        }

        $option = json_decode($op->option ?? '{}', true);
        if (!is_array($option)) {
            $option = [];
        }
        $option['plate_fill_order'] = $plateFillOrder;

        DB::table('order_product')
            ->where('id', $orderProductId)
            ->where('order_id', $orderId)
            ->update(['option' => json_encode($option)]);

        return response()->json([
            'success' => true,
            'message' => __('messages.success.update'),
            'plate_fill_order' => $plateFillOrder,
        ]);
    }

    /**
     * Get sequences by product index with improved logic
     */
    private function getSequencesByProductIndex($order, $productIndex, $sequences)
    {
        $allSequences = $sequences->sortBy('id')->values();
        $currentProduct = $order->products[$productIndex];
        $currentProductName = $currentProduct->pivot->name;
        $currentProductQty = $currentProduct->pivot->qty ?? 1;
        
        // Calculate start index for current product - IMPROVED LOGIC
        $startIndex = 0;
        for ($i = 0; $i < $productIndex; $i++) {
            $productQty = $order->products[$i]->pivot->qty ?? 1;
            $startIndex += $productQty;
        }
        
        \Illuminate\Support\Facades\Log::info('Admin Order Detail - Improved Fallback Logic', [
            'product_index' => $productIndex,
            'product_name' => $currentProductName,
            'product_qty' => $currentProductQty,
            'start_index' => $startIndex,
            'total_sequences' => $allSequences->count(),
            'all_products_info' => $order->products->map(function($product, $index) {
                return [
                    'index' => $index,
                    'name' => $product->pivot->name,
                    'qty' => $product->pivot->qty ?? 1
                ];
            })->toArray()
        ]);
        
        // Get sequences for this specific product instance
        $productSequences = $allSequences->slice($startIndex, $currentProductQty);
        
        \Illuminate\Support\Facades\Log::info('Admin Order Detail - Product Sequences Result', [
            'product_index' => $productIndex,
            'start_index' => $startIndex,
            'product_qty' => $currentProductQty,
            'sequences_found' => $productSequences->count(),
            'sequence_ids' => $productSequences->pluck('id')->toArray()
        ]);
        
        return $productSequences;
    }

    /**
     * Test and fix filtering logic
     */
    private function testAndFixFiltering($order, $sequences, $formattedSequences, $productIdentifier, $productId)
    {
        // Nếu formattedSequences trống, thử sửa lỗi
        if ($formattedSequences->count() === 0 && $productIdentifier) {
            \Illuminate\Support\Facades\Log::warning('Admin Order Detail - Attempting to fix empty sequences', [
                'product_identifier' => $productIdentifier,
                'product_id' => $productId
            ]);
            
            // Thử lấy tất cả sequences của order và filter lại
            $allSequences = OligoSequence::where('order_id', $order->id)
                ->where('product_id', $productId)
                ->orderBy('id')
                ->get();
                
            \Illuminate\Support\Facades\Log::info('Admin Order Detail - All sequences for product', [
                'product_id' => $productId,
                'all_sequences_count' => $allSequences->count(),
                'all_sequence_ids' => $allSequences->pluck('id')->toArray()
            ]);
            
            // Nếu vẫn có sequences, có thể là vấn đề với pagination
            if ($allSequences->count() > 0) {
                \Illuminate\Support\Facades\Log::info('Admin Order Detail - Found sequences, pagination might be the issue');
            }
        }
    }

    /**
     * Debug method để kiểm tra dữ liệu order detail
     */
    private function debugOrderDetailData($order, $sequences, $formattedSequences, $productIdentifier)
    {
        \Illuminate\Support\Facades\Log::info('Admin Order Detail - Final Debug Summary', [
            'order_id' => $order->id,
            'product_identifier' => $productIdentifier,
            'total_products_in_order' => $order->products->count(),
            'products_info' => $order->products->map(function($product, $index) {
                return [
                    'index' => $index,
                    'name' => $product->pivot->name,
                    'uuid' => $product->pivot->uuid,
                    'qty' => $product->pivot->qty,
                    'option_keys' => array_keys(json_decode($product->pivot->option ?? '{}', true))
                ];
            })->toArray(),
            'sequences_count' => $sequences->count(),
            'formatted_sequences_count' => $formattedSequences->count(),
            'sequences_ids' => $sequences->pluck('id')->toArray(),
            'formatted_sequences_ids' => $formattedSequences->pluck('id')->toArray()
        ]);
    }

    /**
     * Xác định label loại oligo (vd: "Premium Oligo", "Oligo Thường") theo product type và độ dài trình tự.
     * Lookup từ OligoSetting DB để khớp min/max length của từng band giá.
     */
    private function resolveOligoTypeByLength(string $productType, int $length, string $fallback = ''): string
    {
        try {
            $setting = \App\Models\OligoSetting::getByProductType($productType);
            if ($setting && is_array($setting->items)) {
                // Tìm band khớp với độ dài
                foreach ($setting->items as $item) {
                    $min = (int)($item['min'] ?? 0);
                    $max = (int)($item['max'] ?? PHP_INT_MAX);
                    if ($length >= $min && $length <= $max) {
                        return $item['label'] ?? $item['code'] ?? $fallback;
                    }
                }
                // Không khớp chính xác → trả về label của band gần nhất (band cuối nếu dài hơn max)
                $lastItems = array_slice($setting->items, -1);
                $last = $lastItems[0] ?? null;
                if ($last) {
                    return $last['label'] ?? $last['code'] ?? $fallback;
                }
            }
        } catch (\Throwable $e) {
            // Ignore — fallback bên dưới
        }
        return $fallback ?: $productType;
    }

    /**
     * Determine product type from order product name and sequences
     */
    private function determineProductType($orderProductName, $sequences)
    {
        $productType = 'standard';
        
        // Priority 1: Check for modifications and determine type based on modification type
        if ($sequences->count() > 0) {
            $hasEndoExoModifications = false;
            $hasFluorescenceModifications = false;
            
            foreach ($sequences as $seq) {
                $fivePrimeMod = strtolower($seq->five_prime_mod ?? '');
                $threePrimeMod = strtolower($seq->three_prime_mod ?? '');
                
                // Check for endo-exo modifications (thiol, nh2, biotin, etc.)
                if (strpos($fivePrimeMod, 'thiol') !== false || 
                    strpos($threePrimeMod, 'thiol') !== false ||
                    strpos($fivePrimeMod, 'nh2') !== false || 
                    strpos($threePrimeMod, 'nh2') !== false ||
                    strpos($fivePrimeMod, 'biotin') !== false || 
                    strpos($threePrimeMod, 'biotin') !== false) {
                    $hasEndoExoModifications = true;
                }
                
                // Check for fluorescence modifications (fam, hex, texas red, cy, etc.)
                if (strpos($fivePrimeMod, 'fam') !== false || 
                    strpos($threePrimeMod, 'fam') !== false ||
                    strpos($fivePrimeMod, 'hex') !== false || 
                    strpos($threePrimeMod, 'hex') !== false ||
                    strpos($fivePrimeMod, 'texas') !== false || 
                    strpos($threePrimeMod, 'texas') !== false ||
                    strpos($fivePrimeMod, 'cy') !== false || 
                    strpos($threePrimeMod, 'cy') !== false) {
                    $hasFluorescenceModifications = true;
                }
            }
            
            // Determine product type based on modification type (ENHANCED LOGIC)
            if ($hasEndoExoModifications) {
                $productType = 'endo_exo';
            } elseif ($hasFluorescenceModifications) {
                $productType = 'single_fluor';
            } else {
                $firstSequence = $sequences->first();
                $oligoType = $firstSequence->oligo_type ?? '';
                
                // Check for modification patterns in oligo_type
                $oligoTypeLower = strtolower($oligoType);
                
                if (strpos($oligoTypeLower, 'modi') !== false || 
                    strpos($oligoTypeLower, 'thiol') !== false ||
                    strpos($oligoTypeLower, 'nh2') !== false ||
                    strpos($oligoTypeLower, 'biotin') !== false) {
                    $productType = 'endo_exo';
                } elseif (strpos($oligoTypeLower, 'single') !== false && strpos($oligoTypeLower, 'premium') === false) {
                    $productType = 'single_fluor';
                } elseif (strpos($oligoTypeLower, 'probe') !== false || strpos($oligoTypeLower, 'taqman') !== false) {
                    $productType = 'probe';
                } else {
                    // Use OligoSequence mapping as fallback
                    try {
                        $productType = OligoSequence::mapOligoTypeToProductType($oligoType) ?: 'standard';
                    } catch (\Throwable $e) {
                        $productType = 'standard';
                    }
                }
            }
        }
        
        // Priority 2: Check order product name if sequence detection inconclusive
        if ($productType === 'standard' && !empty($orderProductName)) {
            $orderProductNameLower = strtolower($orderProductName);
            // Ưu tiên single_fluor trước "modification" (Single Flourescene Modification chứa cả hai)
            if (strpos($orderProductNameLower, 'single') !== false && (strpos($orderProductNameLower, 'fluor') !== false || strpos($orderProductNameLower, 'flourescene') !== false)) {
                $productType = 'single_fluor';
            } elseif (strpos($orderProductNameLower, 'probe') !== false || strpos($orderProductNameLower, 'taqman') !== false) {
                $productType = 'probe';
            } else {
                $typeMapping = [
                    'endo' => 'endo_exo',
                    'exo' => 'endo_exo',
                    'modification' => 'endo_exo',
                    'genomic' => 'genomic',
                    'gspga' => 'gspga',
                    'screening' => 'osp',  // Oligo Screening Plate
                    'osp' => 'osp',
                    'premium' => 'premium',
                    'hiod' => 'hiod',
                    'long' => 'long',
                ];
                foreach ($typeMapping as $keyword => $type) {
                    if (strpos($orderProductNameLower, $keyword) !== false) {
                        $productType = $type;
                        break;
                    }
                }
            }
        }
        
        return $productType;
    }

    /**
     * Download template file for Excel import
     * Optimized for compatibility with all Excel applications
     */
    public function downloadTemplate()
    {
        try {
            $filePath = $this->generateOligoTemplateXlsx();
        } catch (\Throwable $exception) {
            Log::error('Unable to build oligo Excel template', [
                'message' => $exception->getMessage(),
            ]);
            return back()->with('error', __('messages.error.file_not_found'));
        }

        $headers = [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Content-Disposition' => 'attachment; filename="template-oligo.xlsx"',
            'Cache-Control' => 'max-age=0, must-revalidate',
            'Expires' => 'Mon, 26 Jul 1997 05:00:00 GMT',
            'Last-Modified' => gmdate('D, d M Y H:i:s') . ' GMT',
            'Pragma' => 'public',
        ];

        return response()
            ->download($filePath, 'template-oligo.xlsx', $headers)
            ->deleteFileAfterSend(true);
    }

    /**
     * Debug method to test order detail logic
     */
    public function debugOrderDetail(Request $request)
    {
        $orderId = (int) $request->get('order_id', 64);
        
        if (!$orderId) {
            return response()->json(['error' => 'order_id required']);
        }

        // Get order with products
        $order = \App\Models\Order::with(['products'])->find($orderId);
        if (!$order) {
            return response()->json(['error' => 'Order not found']);
        }

        // Get all sequences for this order
        $allSequences = OligoSequence::where('order_id', $orderId)->orderBy('id')->get();

        $debugInfo = [
            'order_id' => $orderId,
            'order_po_codes' => $order->po_codes,
            'total_sequences' => $allSequences->count(),
            'products' => [],
            'sequences_by_product' => []
        ];

        foreach ($order->products as $index => $product) {
            $productInfo = [
                'index' => $index,
                'product_id' => $product->id,
                'name' => $product->pivot->name,
                'qty' => $product->pivot->qty,
                'uuid' => $product->pivot->uuid ?? 'N/A',
                'option' => json_decode($product->pivot->option ?? '{}', true),
                'product_identifier' => $product->pivot->uuid ?? ('item_' . $index)
            ];

            // Get sequences for this product
            $productSequences = $allSequences->where('product_id', $product->id);
            $productInfo['sequences_count'] = $productSequences->count();
            $productInfo['sequence_ids'] = $productSequences->pluck('id')->toArray();

            $debugInfo['products'][] = $productInfo;
        }

        // Group sequences by product
        $sequencesByProduct = $allSequences->groupBy('product_id');
        foreach ($sequencesByProduct as $productId => $sequences) {
            $debugInfo['sequences_by_product'][$productId] = [
                'count' => $sequences->count(),
                'ids' => $sequences->pluck('id')->toArray(),
                'names' => $sequences->pluck('name')->toArray()
            ];
        }

        return response()->json($debugInfo, 200, [], JSON_PRETTY_PRINT);
    }

    /**
     * Determine oligo type from sequences and request
     */
    private function determineOligoTypeFromSequences($oligoSequences, $request)
    {
        // Các sub-type thực sự (không phải mã nhóm như 'oli', 'bio', 'ser', 'ist')
        $knownSubTypes = ['standard', 'premium', 'hiod', 'long', 'genomic', 'gspga', 'osp', 'endo_exo', 'single_fluor', 'probe'];

        // Chỉ tin product_type từ request khi nó là sub-type thực sự, bỏ qua mã nhóm (oli, bio, ser, ist...)
        if ($request->has('product_type') && in_array(strtolower($request->get('product_type')), $knownSubTypes)) {
            return strtolower($request->get('product_type'));
        }

        // Try to determine from product name in request
        if ($request->has('product_name')) {
            $productName = strtolower($request->get('product_name'));
            if (strpos($productName, 'endo') !== false || strpos($productName, 'exo') !== false || strpos($productName, 'modification') !== false) {
                return 'endo_exo';
            } elseif (strpos($productName, 'single') !== false || strpos($productName, 'fluor') !== false) {
                return 'single_fluor';
            } elseif (strpos($productName, 'probe') !== false || strpos($productName, 'taqman') !== false) {
                return 'probe';
            } elseif (strpos($productName, 'premium') !== false) {
                return 'premium';
            } elseif (strpos($productName, 'hiod') !== false) {
                return 'hiod';
            } elseif (strpos($productName, 'long') !== false) {
                return 'long';
            } elseif (strpos($productName, 'genomic') !== false) {
                return 'genomic';
            } elseif (strpos($productName, 'gspga') !== false) {
                return 'gspga';
            } elseif (strpos($productName, 'osp') !== false) {
                return 'osp';
            }
        }

        // Try to determine from first sequence's oligo_type
        if ($oligoSequences->count() > 0) {
            $firstSequence = $oligoSequences->first();
            $oligoType = strtolower($firstSequence->oligo_type ?? '');
            
            if (strpos($oligoType, 'modi') !== false || strpos($oligoType, 'thiol') !== false || 
                strpos($oligoType, 'nh2') !== false || strpos($oligoType, 'biotin') !== false) {
                return 'endo_exo';
            } elseif (strpos($oligoType, 'single') !== false && strpos($oligoType, 'premium') === false) {
                return 'single_fluor';
            } elseif (strpos($oligoType, 'probe') !== false || strpos($oligoType, 'taqman') !== false) {
                return 'probe';
            } elseif (strpos($oligoType, 'premium') !== false) {
                return 'premium';
            } elseif (strpos($oligoType, 'hiod') !== false) {
                return 'hiod';
            } elseif (strpos($oligoType, 'long') !== false) {
                return 'long';
            } elseif (strpos($oligoType, 'genomic') !== false) {
                return 'genomic';
            } elseif (strpos($oligoType, 'gspga') !== false) {
                return 'gspga';
            } elseif (strpos($oligoType, 'osp') !== false) {
                return 'osp';
            }
        }

        // Default to standard
        return 'standard';
    }

    protected function generateOligoTemplateXlsx(): string
    {
        $tempFile = tempnam(sys_get_temp_dir(), 'oligo-template-');

        if ($tempFile === false) {
            throw new \RuntimeException('Cannot create temporary file for template');
        }

        $zip = new ZipArchive();

        if ($zip->open($tempFile, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            @unlink($tempFile);
            throw new \RuntimeException('Cannot open template archive');
        }

        $rows = [
            ['Seq. name', "Sequence (5' - 3')"],
        ];

        $zip->addFromString('[Content_Types].xml', $this->buildContentTypesXml());
        $zip->addFromString('_rels/.rels', $this->buildRootRelsXml());
        $zip->addFromString('docProps/core.xml', $this->buildCorePropertiesXml());
        $zip->addFromString('docProps/app.xml', $this->buildAppPropertiesXml());
        $zip->addFromString('xl/workbook.xml', $this->buildWorkbookXml());
        $zip->addFromString('xl/styles.xml', $this->buildStylesXml());
        $zip->addFromString('xl/_rels/workbook.xml.rels', $this->buildWorkbookRelsXml());
        $zip->addFromString('xl/worksheets/sheet1.xml', $this->buildWorksheetXml($rows));

        $zip->close();

        return $tempFile;
    }

    protected function buildWorksheetXml(array $rows): string
    {
        $sheetRows = [];

        foreach ($rows as $rowIndex => $columns) {
            $cells = [];
            $rowNumber = $rowIndex + 1;

            foreach ($columns as $columnIndex => $value) {
                $cellRef = $this->columnLetter($columnIndex) . $rowNumber;
                $cells[] = sprintf(
                    '<c r="%s" t="inlineStr"><is><t>%s</t></is></c>',
                    $cellRef,
                    $this->xmlEscape($value)
                );
            }

            $sheetRows[] = sprintf('<row r="%d">%s</row>', $rowNumber, implode('', $cells));
        }

        $sheetData = implode('', $sheetRows);

        return <<<XML
<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">
  <cols>
    <col min="1" max="1" width="22" customWidth="1"/>
    <col min="2" max="2" width="36" customWidth="1"/>
  </cols>
  <sheetData>{$sheetData}</sheetData>
</worksheet>
XML;
    }

    protected function buildContentTypesXml(): string
    {
        return <<<XML
<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">
  <Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>
  <Default Extension="xml" ContentType="application/xml"/>
  <Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>
  <Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>
  <Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/>
  <Override PartName="/docProps/core.xml" ContentType="application/vnd.openxmlformats-package.core-properties+xml"/>
  <Override PartName="/docProps/app.xml" ContentType="application/vnd.openxmlformats-officedocument.extended-properties+xml"/>
</Types>
XML;
    }

    protected function buildRootRelsXml(): string
    {
        return <<<XML
<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">
  <Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/>
  <Relationship Id="rId2" Type="http://schemas.openxmlformats.org/package/2006/relationships/metadata/core-properties" Target="docProps/core.xml"/>
  <Relationship Id="rId3" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/extended-properties" Target="docProps/app.xml"/>
</Relationships>
XML;
    }

    protected function buildWorkbookXml(): string
    {
        return <<<XML
<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">
  <sheets>
    <sheet name="Oligo Import" sheetId="1" r:id="rId1"/>
  </sheets>
</workbook>
XML;
    }

    protected function buildWorkbookRelsXml(): string
    {
        return <<<XML
<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">
  <Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/>
  <Relationship Id="rId2" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/>
</Relationships>
XML;
    }

    protected function buildStylesXml(): string
    {
        return <<<XML
<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
<styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">
  <fonts count="1">
    <font>
      <sz val="11"/>
      <color theme="1"/>
      <name val="Calibri"/>
      <family val="2"/>
      <scheme val="minor"/>
    </font>
  </fonts>
  <fills count="2">
    <fill>
      <patternFill patternType="none"/>
    </fill>
    <fill>
      <patternFill patternType="gray125"/>
    </fill>
  </fills>
  <borders count="1">
    <border>
      <left/>
      <right/>
      <top/>
      <bottom/>
      <diagonal/>
    </border>
  </borders>
  <cellStyleXfs count="1">
    <xf numFmtId="0" fontId="0" fillId="0" borderId="0"/>
  </cellStyleXfs>
  <cellXfs count="1">
    <xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0"/>
  </cellXfs>
  <cellStyles count="1">
    <cellStyle name="Normal" xfId="0" builtinId="0"/>
  </cellStyles>
</styleSheet>
XML;
    }

    protected function buildCorePropertiesXml(): string
    {
        $now = Carbon::now()->toIso8601String();

        return <<<XML
<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
<cp:coreProperties xmlns:cp="http://schemas.openxmlformats.org/package/2006/metadata/core-properties" xmlns:dc="http://purl.org/dc/elements/1.1/" xmlns:dcterms="http://purl.org/dc/terms/" xmlns:dcmitype="http://purl.org/dc/dcmitype/" xmlns:xsi="http://www.w3.org/2001/XMLSchema-instance">
  <dc:creator>PhuSa Oligo Builder</dc:creator>
  <cp:lastModifiedBy>PhuSa Oligo Builder</cp:lastModifiedBy>
  <dcterms:created xsi:type="dcterms:W3CDTF">{$now}</dcterms:created>
  <dcterms:modified xsi:type="dcterms:W3CDTF">{$now}</dcterms:modified>
  <dc:title>Oligo Excel Template</dc:title>
</cp:coreProperties>
XML;
    }

    protected function buildAppPropertiesXml(): string
    {
        return <<<XML
<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
<Properties xmlns="http://schemas.openxmlformats.org/officeDocument/2006/extended-properties" xmlns:vt="http://schemas.openxmlformats.org/officeDocument/2006/docPropsVTypes">
  <Application>Microsoft Excel</Application>
  <DocSecurity>0</DocSecurity>
  <ScaleCrop>false</ScaleCrop>
  <HeadingPairs>
    <vt:vector size="2" baseType="variant">
      <vt:variant>
        <vt:lpstr>Worksheets</vt:lpstr>
      </vt:variant>
      <vt:variant>
        <vt:i4>1</vt:i4>
      </vt:variant>
    </vt:vector>
  </HeadingPairs>
  <TitlesOfParts>
    <vt:vector size="1" baseType="lpstr">
      <vt:lpstr>Oligo Import</vt:lpstr>
    </vt:vector>
  </TitlesOfParts>
  <Company>PhuSa</Company>
  <LinksUpToDate>false</LinksUpToDate>
  <SharedDoc>false</SharedDoc>
  <HyperlinksChanged>false</HyperlinksChanged>
  <AppVersion>16.0000</AppVersion>
</Properties>
XML;
    }

    protected function columnLetter(int $index): string
    {
        $index++;
        $letters = '';

        while ($index > 0) {
            $remainder = ($index - 1) % 26;
            $letters = chr(65 + $remainder) . $letters;
            $index = intdiv($index - 1, 26);
        }

        return $letters;
    }

    protected function xmlEscape(string $value): string
    {
        return htmlspecialchars($value, ENT_XML1 | ENT_COMPAT, 'UTF-8');
    }

    private function tJs(string $key, string $fallback = ''): string
    {
        $full = 'order.backend.js.' . $key;
        $value = __($full);
        return ($value === $full) ? $fallback : $value;
    }

    /**
     * Get table configuration for oligo type
     */
    private function getTableConfigForOligoType($oligoType)
    {
        $hNo = $this->tJs('export_header_no', 'No.');
        $hName = $this->tJs('export_header_name', 'Name');
        $hSequence = $this->tJs('export_header_sequence', 'Sequence');
        $hLength = $this->tJs('export_header_length', 'Length');
        $hOd = $this->tJs('export_header_od', 'OD');
        $hOligoForm = $this->tJs('export_header_oligo_form', 'Oligo form');
        $hCustomization = $this->tJs('export_header_customization', 'Customization');
        $hUnitPrice = $this->tJs('export_header_unit_price', 'Unit price');
        $hSurcharge = $this->tJs('export_header_surcharge', 'Surcharge');
        $hTotal = $this->tJs('export_header_total', 'Amount');
        $hOligoType = $this->tJs('export_header_oligo_type', 'Oligo type');
        $hPosition = $this->tJs('export_header_position', 'Position');
        $hMod5 = $this->tJs('export_header_mod_5', "5' MODIFICATION");
        $hMod3 = $this->tJs('export_header_mod_3', "3' MODIFICATION");
        $hSequencePrice = $this->tJs('export_header_sequence_price', 'Sequence price');
        $hModPrice = $this->tJs('export_header_mod_price', 'Modification price');
        $hFluor = $this->tJs('export_header_fluorescence', 'FLUORESCENCE');
        $hFluorPrice = $this->tJs('export_header_fluor_price', 'Fluor price');
        $hProbe = $this->tJs('export_header_probe', 'PROBE');
        $hProbePrice = $this->tJs('export_header_probe_price', 'Probe price');

        $configs = [
            'standard' => [
                'headers' => [$hNo, $hName, $hSequence, $hLength, $hOd, $hOligoForm, $hCustomization, $hUnitPrice, $hSurcharge, $hTotal, $hOligoType],
                'columns' => ['id', 'name', 'sequence', 'length', 'od', 'oligoForm', 'customization', 'unitPrice', 'surcharge', 'totalPrice', 'oligoType']
            ],
            'premium' => [
                'headers' => [$hNo, $hName, $hSequence, $hLength, $hOd, $hOligoForm, $hCustomization, $hUnitPrice, $hSurcharge, $hTotal, $hOligoType],
                'columns' => ['id', 'name', 'sequence', 'length', 'od', 'oligoForm', 'customization', 'unitPrice', 'surcharge', 'totalPrice', 'oligoType']
            ],
            'hiod' => [
                'headers' => [$hNo, $hName, $hSequence, $hLength, $hOd, $hOligoForm, $hCustomization, $hUnitPrice, $hSurcharge, $hTotal, $hOligoType],
                'columns' => ['id', 'name', 'sequence', 'length', 'od', 'oligoForm', 'customization', 'unitPrice', 'surcharge', 'totalPrice', 'oligoType']
            ],
            'long' => [
                'headers' => [$hNo, $hName, $hSequence, $hLength, $hOd, $hOligoForm, $hCustomization, $hUnitPrice, $hSurcharge, $hTotal, $hOligoType],
                'columns' => ['id', 'name', 'sequence', 'length', 'od', 'oligoForm', 'customization', 'unitPrice', 'surcharge', 'totalPrice', 'oligoType']
            ],
            'genomic' => [
                'headers' => [$hNo, $hName, $hSequence, $hLength, $hOd, $hOligoForm, $hCustomization, $hUnitPrice, $hSurcharge, $hTotal, $hPosition, $hOligoType],
                'columns' => ['id', 'name', 'sequence', 'length', 'od', 'oligoForm', 'customization', 'unitPrice', 'surcharge', 'totalPrice', 'position', 'oligoType']
            ],
            'gspga' => [
                'headers' => [$hNo, $hName, $hSequence, $hLength, $hOd, $hOligoForm, $hCustomization, $hUnitPrice, $hSurcharge, $hTotal, $hPosition, $hOligoType],
                'columns' => ['id', 'name', 'sequence', 'length', 'od', 'oligoForm', 'customization', 'unitPrice', 'surcharge', 'totalPrice', 'position', 'oligoType']
            ],
            'osp' => [
                'headers' => [$hNo, $hName, $hSequence, $hLength, $hOd, $hOligoForm, $hCustomization, $hUnitPrice, $hSurcharge, $hTotal, $hPosition, $hOligoType],
                'columns' => ['id', 'name', 'sequence', 'length', 'od', 'oligoForm', 'customization', 'unitPrice', 'surcharge', 'totalPrice', 'position', 'oligoType']
            ],
            'endo_exo' => [
                'headers' => [$hNo, $hName, $hMod5, $hSequence, $hMod3, $hLength, $hOd, $hSequencePrice, $hModPrice, $hSurcharge, $hTotal, $hOligoType],
                'columns' => ['id', 'name', 'modified5prime', 'sequence', 'modified3prime', 'length', 'od', 'sequencePrice', 'modifiedPrice', 'surcharge', 'totalPrice', 'oligoType']
            ],
            'single_fluor' => [
                'headers' => [$hNo, $hName, $hSequence, $hFluor, $hLength, $hOd, $hOligoForm, $hSequencePrice, $hFluorPrice, $hSurcharge, $hTotal, $hOligoType],
                'columns' => ['id', 'name', 'sequence', 'modified5prime', 'length', 'od', 'oligoForm', 'sequencePrice', 'modifiedPrice', 'surcharge', 'totalPrice', 'oligoType']
            ],
            'probe' => [
                'headers' => [$hNo, $hName, $hSequence, $hProbe, $hLength, $hOd, $hSequencePrice, $hProbePrice, $hSurcharge, $hTotal, $hOligoType],
                'columns' => ['id', 'name', 'sequence', 'probe', 'length', 'od', 'sequencePrice', 'modifiedPrice', 'surcharge', 'totalPrice', 'oligoType']
            ]
        ];

        return $configs[$oligoType] ?? $configs['standard'];
    }

    /**
     * Table config cho xuất Excel SER (G-Block/Dịch vụ) — cùng cấu trúc template như OLI
     */
    private function getTableConfigForSer()
    {
        return [
            'headers' => [
                $this->tJs('export_header_no', 'No.'),
                $this->tJs('export_header_name', 'Name'),
                $this->tJs('export_header_description', 'Description'),
                $this->tJs('export_header_length', 'Length'),
                $this->tJs('export_header_weight', 'Weight'),
                $this->tJs('export_header_uom', 'UoM'),
                $this->tJs('export_header_unit_price', 'Unit price'),
                $this->tJs('export_header_qty', 'Qty'),
                $this->tJs('export_header_total', 'Amount'),
            ],
            'columns' => ['stt', 'ten', 'mo_ta', 'chieu_dai', 'khoi_luong', 'dvt', 'don_gia', 'sl', 'thanh_tien'],
        ];
    }

    /**
     * Lấy giá trị cột cho 1 dòng gblock (SER) để ghi Excel
     */
    private function getColumnValueForSerItem(array $item, $column, $index)
    {
        $numericColumns = ['don_gia', 'sl', 'thanh_tien'];
        switch ($column) {
            case 'stt':
                return isset($item['stt']) && $item['stt'] !== '' ? $item['stt'] : $index;
            case 'ten':
                return $item['ten'] ?? '';
            case 'mo_ta':
                return $item['mo_ta'] ?? '';
            case 'chieu_dai':
                return $item['chieu_dai'] ?? '';
            case 'khoi_luong':
                return $item['khoi_luong'] ?? '';
            case 'dvt':
                return $item['dvt'] ?? '';
            case 'don_gia':
                return (float) ($item['don_gia'] ?? 0);
            case 'sl':
                return (int) ($item['sl'] ?? 1);
            case 'thanh_tien':
                return isset($item['thanh_tien']) ? (float) $item['thanh_tien'] : ((float)($item['don_gia'] ?? 0) * (int)($item['sl'] ?? 1));
            default:
                return $item[$column] ?? '';
        }
    }

    /**
     * Generate column widths based on table config
     */
    private function generateColumnWidths($tableConfig)
    {
        $widths = [
            '№' => 30,
            'TÊN' => 100,
            'CHUỖI TRÌNH TỰ' => 150,
            'VỊ TRÍ' => 80,
            '5\' MODIFICATION' => 100,
            '3\' MODIFICATION' => 100,
            'FLUORESCENCE' => 100,
            'PROBE' => 100,
            'ĐỘ DÀI' => 50,
            'OD' => 40,
            'DẠNG OLIGO' => 70,
            'TÙY CHỈNH' => 60,
            'GIÁ TRÌNH TỰ' => 70,
            'GIÁ MODIFICATION' => 70,
            'GIÁ FLUOR' => 70,
            'GIÁ PROBE' => 70,
            'ĐƠN GIÁ' => 70,
            'PHỤ PHÍ' => 60,
            'THÀNH TIỀN' => 80,
            'LOẠI OLIGO' => 130
        ];

        foreach ($tableConfig['headers'] as $index => $header) {
            $width = $widths[$header] ?? 80;
            echo '<Column ss:Index="' . ($index + 1) . '" ss:AutoFitWidth="0" ss:Width="' . $width . '"/>';
        }
    }

    /**
     * Generate data row based on table config
     */
    private function generateDataRow($sequence, $tableConfig, $index)
    {
        foreach ($tableConfig['columns'] as $column) {
            $value = $this->getColumnValue($sequence, $column, $index);
            $style = $this->getColumnStyle($column);
            $type = $this->getColumnDataType($column, $value);
            
            echo '<Cell ss:StyleID="' . $style . '"><Data ss:Type="' . $type . '">' . htmlspecialchars($value) . '</Data></Cell>';
        }
    }

    /**
     * Get column value for sequence
     */
    private function getColumnValue($sequence, $column, $index, $oligoType = null)
    {
        // Determine oligo type if not provided
        if ($oligoType === null) {
            $sequenceOligoType = strtolower($sequence->oligo_type ?? '');
            if (strpos($sequenceOligoType, 'modi') !== false || strpos($sequenceOligoType, 'thiol') !== false || 
                strpos($sequenceOligoType, 'nh2') !== false || strpos($sequenceOligoType, 'biotin') !== false) {
                $oligoType = 'endo_exo';
            } elseif (strpos($sequenceOligoType, 'probe') !== false || strpos($sequenceOligoType, 'taqman') !== false) {
                $oligoType = 'probe';
            } elseif (strpos($sequenceOligoType, 'single') !== false && strpos($sequenceOligoType, 'premium') === false) {
                $oligoType = 'single_fluor';
            }
        }
        
        switch ($column) {
            case 'id':
                return isset($sequence->stt) && $sequence->stt !== '' ? $sequence->stt : $index;
            case 'name':
                return $sequence->name ?? '';
            case 'sequence':
                // For endo_exo, combine 5' mod + sequence + 3' mod
                if ($oligoType === 'endo_exo') {
                    $fivePrimeMod = $sequence->five_prime_mod ?? '';
                    $threePrimeMod = $sequence->three_prime_mod ?? '';
                    $sequenceText = $sequence->sequence ?? '';
                    
                    // Extract the main part (before underscore) from modifications
                    $fivePrimeMain = $fivePrimeMod;
                    $threePrimeMain = $threePrimeMod;
                    
                    // If modification contains underscore, split it
                    if (strpos($fivePrimeMod, '_') !== false) {
                        $parts = explode('_', $fivePrimeMod, 2);
                        $fivePrimeMain = $parts[0];
                    }
                    if (strpos($threePrimeMod, '_') !== false) {
                        $parts = explode('_', $threePrimeMod, 2);
                        $threePrimeMain = $parts[0];
                    }
                    
                    // Build: [5'-mod]sequence<3'-mod>
                    $result = '';
                    $fivePrimeMain = $this->normalizeFivePrimeModifierForExport((string) $fivePrimeMain);
                    $threePrimeMain = $this->normalizeThreePrimeModifierForExport((string) $threePrimeMain);

                    if (!empty($fivePrimeMain)) {
                        $result .= $fivePrimeMain;
                    }
                    $result .= $sequenceText;
                    if (!empty($threePrimeMain)) {
                        $result .= $threePrimeMain;
                    }
                    return $result;
                }
                // For probe, extract 5' part and 3' part from probe, then combine with sequence
                if ($oligoType === 'probe') {
                    $probe = $sequence->probe ?? '';
                    $sequenceText = $sequence->sequence ?? '';
                    [$fivePrimePart, $threePrimePart] = $this->extractProbePartsForExport((string) $probe);

                    // Build: [5'-mod]sequence<3'-mod> (fallback: dùng raw probe nếu không tách được)
                    if ($fivePrimePart === '' && $threePrimePart === '' && trim((string) $probe) !== '') {
                        return trim((string) $probe) . $sequenceText;
                    }

                    return $fivePrimePart . $sequenceText . $threePrimePart;
                }
                // For single_fluor, extract fluorescence (part before underscore) and combine with sequence
                if ($oligoType === 'single_fluor') {
                    $fluorescence = $sequence->five_prime_mod ?? '';
                    $sequenceText = $sequence->sequence ?? '';
                    
                    // Extract the main part (before underscore) from fluorescence
                    $fluorescenceMain = $fluorescence;
                    if (strpos($fluorescence, '_') !== false) {
                        $parts = explode('_', $fluorescence, 2);
                        $fluorescenceMain = $parts[0];
                    }
                    
                    // Build: fluorescenceMainsequence (e.g., [5'-FAM]sequence)
                    $result = '';
                    $fluorescenceMain = $this->normalizeFivePrimeModifierForExport((string) $fluorescenceMain);
                    if (!empty($fluorescenceMain)) {
                        $result .= $fluorescenceMain;
                    }
                    $result .= $sequenceText;
                    return $result;
                }
                return $sequence->sequence ?? '';
            case 'position':
                return $sequence->position ?? '';
            case 'modified5prime':
                // For endo_exo, return full 5' modification value
                if ($oligoType === 'endo_exo') {
                    return $sequence->five_prime_mod ?? '';
                }
                // For single_fluor, return full fluorescence value
                if ($oligoType === 'single_fluor') {
                    return $sequence->five_prime_mod ?? '';
                }
                return $sequence->five_prime_mod ?? '';
            case 'modified3prime':
                // For endo_exo, return full 3' modification value
                if ($oligoType === 'endo_exo') {
                    return $sequence->three_prime_mod ?? '';
                }
                return $sequence->three_prime_mod ?? '';
            case 'probe':
                // For probe type, return full probe value
                if ($oligoType === 'probe') {
                    return $sequence->probe ?? '';
                }
                return $sequence->probe ?? '';
            case 'length':
                return $sequence->length ?? 0;
            case 'od':
                return $sequence->od ?? '3+';
            case 'oligoForm':
                return OligoDisplayHelper::formatOligoForm($sequence->oligo_form);
            case 'customization':
                return OligoDisplayHelper::formatCustomization(
                    $sequence->customization,
                    $sequence->purity,
                    $sequence->output_amount
                );
            case 'sequencePrice':
                return (int)$sequence->sequence_price;
            case 'modifiedPrice':
                return (int)$sequence->modified_price;
            case 'unitPrice':
                return (int)$sequence->unit_price;
            case 'surcharge':
                return (int)$sequence->surcharge;
            case 'totalPrice':
                return (int)$sequence->total_price;
            case 'oligoType':
                return $sequence->oligo_type ?? '';
            default:
                return '';
        }
    }

    /**
     * Tách 5' và 3' từ probe text để ghép vào cột sequence khi export.
     * Hỗ trợ:
     * - Dạng có marker rõ: [5'-FAM]...<3'-BHQ1>
     * - Dạng phổ biến từ dropdown: FAM-BHQ1 / FAM_BHQ1 / FAM/BHQ1
     */
    private function extractProbePartsForExport(string $probe): array
    {
        $probeMain = trim($probe);
        if ($probeMain === '') {
            return ['', ''];
        }

        // Bỏ metadata sau dấu "_" nếu có (giữ lại logic cũ).
        if (strpos($probeMain, '_') !== false) {
            $parts = explode('_', $probeMain, 2);
            $probeMain = trim((string) ($parts[0] ?? ''));
        }

        // Ưu tiên format rõ marker 5' và 3'.
        $fivePrimePart = '';
        $threePrimePart = '';
        if (preg_match('#(\[5[^\]]+\])#u', $probeMain, $m)) {
            $fivePrimePart = trim((string) $m[1]);
        }
        if (preg_match('#(<3[^>]+>)#u', $probeMain, $m)) {
            $threePrimePart = trim((string) $m[1]);
        }
        if ($fivePrimePart !== '' || $threePrimePart !== '') {
            return [$fivePrimePart, $threePrimePart];
        }

        // Format không có 5'/3' marker nhưng vẫn có cặp [] và <> (vd: [FAM]<BHQ1>)
        if (preg_match('#(\[[^\]]+\])#u', $probeMain, $m)) {
            $fivePrimePart = trim((string) $m[1]);
        }
        if (preg_match('#(<[^>]+>)#u', $probeMain, $m)) {
            $threePrimePart = trim((string) $m[1]);
        }
        if ($fivePrimePart !== '' || $threePrimePart !== '') {
            return [$fivePrimePart, $threePrimePart];
        }

        // Fallback: tách theo dấu nối phổ biến từ dropdown (không phụ thuộc hardcode code cụ thể).
        $normalized = str_replace(['–', '—'], '-', $probeMain);
        $tokens = preg_split('/\s*[-\/]\s*/u', $normalized) ?: [];
        $tokens = array_values(array_filter(array_map('trim', $tokens), fn ($v) => $v !== ''));

        if (count($tokens) >= 2) {
            $left = trim((string) $tokens[0]);
            $right = trim((string) end($tokens));

            // Khử wrapper đã có sẵn để tránh ra [[FAM]] hoặc <<BHQ1>>
            $left = trim($left, "[]<> \t\n\r\0\x0B");
            $right = trim($right, "[]<> \t\n\r\0\x0B");

            return ['[' . $left . ']', '<' . $right . '>'];
        }

        // Chỉ có 1 token: coi như 5' mod.
        if (count($tokens) === 1) {
            $single = trim((string) $tokens[0]);
            $single = trim($single, "[]<> \t\n\r\0\x0B");
            return ['[' . $single . ']', ''];
        }

        return ['', ''];
    }

    /**
     * Chuẩn hóa modifier 5' về dạng [VALUE].
     */
    private function normalizeFivePrimeModifierForExport(string $value): string
    {
        $v = trim($value);
        if ($v === '') {
            return '';
        }
        if (preg_match('#(\[[^\]]+\])#u', $v, $m)) {
            return trim((string) $m[1]);
        }
        $v = trim($v, "[]<> \t\n\r\0\x0B");
        return $v === '' ? '' : '[' . $v . ']';
    }

    /**
     * Chuẩn hóa modifier 3' về dạng <VALUE>.
     */
    private function normalizeThreePrimeModifierForExport(string $value): string
    {
        $v = trim($value);
        if ($v === '') {
            return '';
        }
        if (preg_match('#(<[^>]+>)#u', $v, $m)) {
            return trim((string) $m[1]);
        }
        $v = trim($v, "[]<> \t\n\r\0\x0B");
        return $v === '' ? '' : '<' . $v . '>';
    }

    /**
     * Get column style
     */
    private function getColumnStyle($column)
    {
        $currencyColumns = ['sequencePrice', 'modifiedPrice', 'unitPrice', 'surcharge', 'totalPrice'];
        $numberColumns = ['id', 'length'];
        $textForcedColumns = ['name'];
        
        if (in_array($column, $currencyColumns)) {
            return 'Currency';
        } elseif (in_array($column, $numberColumns)) {
            return 'Number';
        } elseif (in_array($column, $textForcedColumns)) {
            return 'TextForced';
        } else {
            return 'Text';
        }
    }

    /**
     * Get column data type
     */
    private function getColumnDataType($column, $value)
    {
        $currencyColumns = ['sequencePrice', 'modifiedPrice', 'unitPrice', 'surcharge', 'totalPrice'];
        $numberColumns = ['id', 'length'];
        
        if (in_array($column, $currencyColumns) || in_array($column, $numberColumns)) {
            return 'Number';
        } else {
            return 'String';
        }
    }

    /**
     * Convert column number to Excel column letter (0 -> A, 1 -> B, ...)
     */
    /**
     * Build Order Info Sheet (Sheet 2) XML
     */
    private function buildOrderInfoSheet($order, $request)
    {
        $notes = is_string($order->notes) ? json_decode($order->notes, true) : ($order->notes ?? []);
        $differentShippingAddress = isset($notes['different_shipping_address']) ? $notes['different_shipping_address'] : false;
        $paymentInfo = $differentShippingAddress ? ($notes['payment_info'] ?? []) : [];
        $shippingInfo = $differentShippingAddress ? ($notes['shipping_info'] ?? []) : [];

        // Get PO codes
        $poCode = $request->get('po_code') ?? '';
        if (!$poCode) {
            if ($order->po_codes && is_array($order->po_codes) && count($order->po_codes) > 0) {
                $poCodes = collect($order->po_codes)->pluck('po_code')->filter()->toArray();
                $poCode = count($poCodes) > 1 ? implode(', ', $poCodes) : ($poCodes[0] ?? '');
            } elseif ($order->po_code) {
                $poCode = $order->po_code;
            } else {
                $poCode = $order->code ?? $order->id;
            }
        }

        // Get payment method text
        $paymentMethodText = '';
        switch($order->method) {
            case 'online':
                $paymentMethodText = $this->tJs('po_payment_online', 'Online payment');
                break;
            case 'debt':
                $paymentMethodText = $this->tJs('po_payment_debt', 'Debt');
                break;
            case 'accumulated_fund':
                $paymentMethodText = $this->tJs('po_payment_wallet', 'Accumulated fund');
                break;
            case 'promotional_account':
                $paymentMethodText = $this->tJs('po_payment_promo', 'Promotional account');
                break;
            default:
                $paymentMethodText = $this->tJs('po_payment_unknown', 'Unknown');
        }

        // ✅ Lấy thông tin người đặt hàng (billing/payment)
        // Nếu có different_shipping_address, lấy từ payment_info, nếu không thì lấy từ order
        $payerName = $differentShippingAddress && !empty($paymentInfo['fullname']) ? $paymentInfo['fullname'] : ($order->fullname ?? '');
        $payerCompany = $differentShippingAddress && !empty($paymentInfo['company']) ? $paymentInfo['company'] : ($order->company ?? '');
        $payerPhone = $differentShippingAddress && !empty($paymentInfo['phone']) ? $paymentInfo['phone'] : ($order->phone ?? '');
        $payerEmail = $differentShippingAddress && !empty($paymentInfo['email']) ? $paymentInfo['email'] : ($order->email ?? '');
        
        // Build billing address (người đặt hàng)
        $billingAddressBase = $differentShippingAddress && !empty($paymentInfo['address']) ? $paymentInfo['address'] : ($order->address ?? '');
        $billingWard = $differentShippingAddress && !empty($paymentInfo['ward_name']) ? $paymentInfo['ward_name'] : ($order->ward_name ?? ($notes['ward_name'] ?? ''));
        $billingProvince = $differentShippingAddress && !empty($paymentInfo['province_name']) ? $paymentInfo['province_name'] : ($order->province_name ?? ($notes['province_name'] ?? ''));
        $billingAddress = trim(implode(', ', array_filter([$billingAddressBase, $billingWard, $billingProvince])));

        // ✅ Lấy thông tin người nhận hàng (shipping)
        // Nếu có different_shipping_address, lấy từ shipping_info, nếu không thì giống người đặt hàng
        $recipientName = $differentShippingAddress && !empty($shippingInfo['fullname']) ? $shippingInfo['fullname'] : $payerName;
        $recipientCompany = $differentShippingAddress && !empty($shippingInfo['company']) ? $shippingInfo['company'] : $payerCompany;
        $recipientPhone = $differentShippingAddress && !empty($shippingInfo['phone']) ? $shippingInfo['phone'] : $payerPhone;
        $recipientEmail = $differentShippingAddress && !empty($shippingInfo['email']) ? $shippingInfo['email'] : $payerEmail;
        
        // Build shipping address (người nhận hàng)
        $shippingAddressBase = $differentShippingAddress && !empty($shippingInfo['address']) ? $shippingInfo['address'] : $billingAddressBase;
        $shippingWard = $differentShippingAddress && !empty($shippingInfo['ward_name']) ? $shippingInfo['ward_name'] : ($notes['ward_name'] ?? $billingWard);
        $shippingProvince = $differentShippingAddress && !empty($shippingInfo['province_name']) ? $shippingInfo['province_name'] : ($notes['province_name'] ?? $billingProvince);
        $shippingAddress = trim(implode(', ', array_filter([$shippingAddressBase, $shippingWard, $shippingProvince])));

        // Get shipping fee
        $shippingFee = $order->shipping ?? 0;
        if (is_array($shippingFee)) {
            $shippingFee = $shippingFee['fee'] ?? 0;
        }
        
        // ✅ Lấy tất cả các ghi chú có thể có (giống như trong template email)
        $allNotes = [];
        
        // 1. Ghi chú từ description (ghi chú thêm từ admin)
        if (!empty($order->description)) {
            $allNotes[] = $order->description;
        }
        
        // 2. Ghi chú vận chuyển
        if (!empty($order->shipping_note)) {
            $allNotes[] = $order->shipping_note;
        }
        
        // 3. Ghi chú từ notes JSON
        if (!empty($notes['other_notes'])) {
            $allNotes[] = $notes['other_notes'];
        }
        if (!empty($notes['note'])) {
            $allNotes[] = $notes['note'];
        }
        if (!empty($notes['admin_note'])) {
            $allNotes[] = $notes['admin_note'];
        }
        
        // 4. Ghi chú từ shipping_info (nếu có địa chỉ giao hàng khác)
        if ($differentShippingAddress && !empty($shippingInfo['note'])) {
            $allNotes[] = $shippingInfo['note'];
        }
        
        // Gộp tất cả ghi chú thành một chuỗi
        $recipientNote = !empty($allNotes) ? implode('; ', $allNotes) : '';

        $worksheet = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>' . "\n";
        $worksheet .= '<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">';
        
        // Column widths
        $worksheet .= '<cols>';
        $worksheet .= '<col min="1" max="1" width="20" customWidth="1"/>'; // Column A
        $worksheet .= '<col min="2" max="2" width="40" customWidth="1"/>'; // Column B
        $worksheet .= '<col min="3" max="3" width="20" customWidth="1"/>'; // Column C
        $worksheet .= '<col min="4" max="4" width="50" customWidth="1"/>'; // Column D
        $worksheet .= '<col min="5" max="5" width="25" customWidth="1"/>'; // Column E
        $worksheet .= '<col min="6" max="6" width="50" customWidth="1"/>'; // Column F
        $worksheet .= '</cols>';
        
        $worksheet .= '<sheetData>';

        $lOrderCode = $this->tJs('export_order_code', 'Order code:');
        $lPoList = $this->tJs('export_po_list', 'PO list:');
        $lOrderTime = $this->tJs('export_order_time', 'Order time');
        $lOrderInfoTitle = $this->tJs('export_order_info_title', 'ORDER INFORMATION');
        $lOrderer = $this->tJs('export_section_orderer', 'Orderer');
        $lRecipient = $this->tJs('export_section_recipient', 'Recipient');
        $lOther = $this->tJs('export_section_other', 'Other information');
        $lName = $this->tJs('export_label_name', 'Name');
        $lOrg = $this->tJs('export_label_org', 'Organization');
        $lAddress = $this->tJs('export_label_address', 'Address');
        $lPhone = $this->tJs('export_label_phone', 'Phone');
        $lEmail = $this->tJs('export_label_email', 'Email');
        $lPaymentMethod = $this->tJs('export_label_payment_method', 'Payment method');
        $lTaxRegName = $this->tJs('export_label_tax_reg_name', 'Registered tax name');
        $lTaxAddress = $this->tJs('export_label_tax_address', 'Registered tax address');
        $lTaxCode = $this->tJs('export_label_tax_code', 'Tax ID');
        $lShippingFee = $this->tJs('export_label_shipping_fee', 'Shipping fee');
        $lNote = $this->tJs('export_label_note', 'NOTE:');

        // Row 1: order code
        $worksheet .= '<row r="1">';
        $worksheet .= '<c r="A1" s="1" t="inlineStr"><is><t>' . htmlspecialchars($lOrderCode) . '</t></is></c>'; // Bold
        $worksheet .= '<c r="B1" s="0" t="inlineStr"><is><t>' . htmlspecialchars($order->id ?? '') . '</t></is></c>'; // Normal
        $worksheet .= '</row>';

        // Row 2: PO list
        $worksheet .= '<row r="2">';
        $worksheet .= '<c r="A2" s="1" t="inlineStr"><is><t>' . htmlspecialchars($lPoList) . '</t></is></c>'; // Bold
        $worksheet .= '<c r="B2" s="0" t="inlineStr"><is><t>' . htmlspecialchars($poCode) . '</t></is></c>'; // Normal
        $worksheet .= '</row>';

        // Row 3: order time
        $worksheet .= '<row r="3">';
        $worksheet .= '<c r="A3" s="1" t="inlineStr"><is><t>' . htmlspecialchars($lOrderTime) . '</t></is></c>'; // Bold
        $worksheet .= '<c r="B3" s="0" t="inlineStr"><is><t>' . htmlspecialchars(optional($order->created_at)->format('Y-m-d H:i:s') ?? '') . '</t></is></c>'; // Normal
        $worksheet .= '</row>';

        // Row 4: Empty row (merged A4:F4)
        $worksheet .= '<row r="4">';
        $worksheet .= '<c r="A4" s="0"/>';
        $worksheet .= '</row>';

        // Row 5: title (merged A5:F5, center, bold size 18)
        $worksheet .= '<row r="5">';
        $worksheet .= '<c r="A5" s="2" t="inlineStr"><is><t>' . htmlspecialchars($lOrderInfoTitle) . '</t></is></c>'; // Style 2: Title bold size 18, center
        $worksheet .= '</row>';

        // Row 6: Section headers (merged and centered)
        $worksheet .= '<row r="6">';
        $worksheet .= '<c r="A6" s="4" t="inlineStr"><is><t>' . htmlspecialchars($lOrderer) . '</t></is></c>'; // Style 4: Bold, center (merged A6:B6)
        $worksheet .= '<c r="B6"/>'; // Part of merge
        $worksheet .= '<c r="C6" s="4" t="inlineStr"><is><t>' . htmlspecialchars($lRecipient) . '</t></is></c>'; // Style 4: Bold, center (merged C6:D6)
        $worksheet .= '<c r="D6"/>'; // Part of merge
        $worksheet .= '<c r="E6" s="4" t="inlineStr"><is><t>' . htmlspecialchars($lOther) . '</t></is></c>'; // Style 4: Bold, center (merged E6:F6)
        $worksheet .= '<c r="F6"/>'; // Part of merge
        $worksheet .= '</row>';

        // Row 7: Tên / Tên / Hình thức thanh toán
        $worksheet .= '<row r="7">';
        $worksheet .= '<c r="A7" s="1" t="inlineStr"><is><t>' . htmlspecialchars($lName) . '</t></is></c>'; // Bold
        $worksheet .= '<c r="B7" s="0" t="inlineStr"><is><t>' . htmlspecialchars($payerName) . '</t></is></c>'; // Normal - Người đặt hàng
        $worksheet .= '<c r="C7" s="1" t="inlineStr"><is><t>' . htmlspecialchars($lName) . '</t></is></c>'; // Bold
        $worksheet .= '<c r="D7" s="0" t="inlineStr"><is><t>' . htmlspecialchars($recipientName) . '</t></is></c>'; // Normal - Người nhận hàng
        $worksheet .= '<c r="E7" s="1" t="inlineStr"><is><t>' . htmlspecialchars($lPaymentMethod) . '</t></is></c>'; // Bold
        $worksheet .= '<c r="F7" s="0" t="inlineStr"><is><t>' . htmlspecialchars($paymentMethodText) . '</t></is></c>'; // Normal
        $worksheet .= '</row>';

        // Row 8: Cơ quan / Cơ quan / Tên đăng ký thuế
        $worksheet .= '<row r="8">';
        $worksheet .= '<c r="A8" s="1" t="inlineStr"><is><t>' . htmlspecialchars($lOrg) . '</t></is></c>'; // Bold
        $worksheet .= '<c r="B8" s="0" t="inlineStr"><is><t>' . htmlspecialchars($payerCompany) . '</t></is></c>'; // Normal - Người đặt hàng
        $worksheet .= '<c r="C8" s="1" t="inlineStr"><is><t>' . htmlspecialchars($lOrg) . '</t></is></c>'; // Bold
        $worksheet .= '<c r="D8" s="0" t="inlineStr"><is><t>' . htmlspecialchars($recipientCompany) . '</t></is></c>'; // Normal - Người nhận hàng
        $worksheet .= '<c r="E8" s="1" t="inlineStr"><is><t>' . htmlspecialchars($lTaxRegName) . '</t></is></c>'; // Bold
        $worksheet .= '<c r="F8" s="0" t="inlineStr"><is><t>' . htmlspecialchars($order->tax_company_name ?? $payerCompany) . '</t></is></c>'; // Normal
        $worksheet .= '</row>';

        // Row 9: Địa chỉ / Địa chỉ / Địa chỉ đăng ký thuế
        $worksheet .= '<row r="9">';
        $worksheet .= '<c r="A9" s="1" t="inlineStr"><is><t>' . htmlspecialchars($lAddress) . '</t></is></c>'; // Bold
        $worksheet .= '<c r="B9" s="3" t="inlineStr"><is><t>' . htmlspecialchars($billingAddress) . '</t></is></c>'; // Wrapped text - Người đặt hàng
        $worksheet .= '<c r="C9" s="1" t="inlineStr"><is><t>' . htmlspecialchars($lAddress) . '</t></is></c>'; // Bold
        $worksheet .= '<c r="D9" s="3" t="inlineStr"><is><t>' . htmlspecialchars($shippingAddress) . '</t></is></c>'; // Wrapped text - Người nhận hàng
        $worksheet .= '<c r="E9" s="1" t="inlineStr"><is><t>' . htmlspecialchars($lTaxAddress) . '</t></is></c>'; // Bold
        $worksheet .= '<c r="F9" s="3" t="inlineStr"><is><t>' . htmlspecialchars($order->tax_address ?? '') . '</t></is></c>'; // Wrapped text
        $worksheet .= '</row>';

        // Row 10: Điện thoại / Điện thoại / Mã số thuế
        $worksheet .= '<row r="10">';
        $worksheet .= '<c r="A10" s="1" t="inlineStr"><is><t>' . htmlspecialchars($lPhone) . '</t></is></c>'; // Bold
        $worksheet .= '<c r="B10" s="0" t="inlineStr"><is><t>' . htmlspecialchars($payerPhone) . '</t></is></c>'; // Normal - Người đặt hàng
        $worksheet .= '<c r="C10" s="1" t="inlineStr"><is><t>' . htmlspecialchars($lPhone) . '</t></is></c>'; // Bold
        $worksheet .= '<c r="D10" s="0" t="inlineStr"><is><t>' . htmlspecialchars($recipientPhone) . '</t></is></c>'; // Normal - Người nhận hàng
        $worksheet .= '<c r="E10" s="1" t="inlineStr"><is><t>' . htmlspecialchars($lTaxCode) . '</t></is></c>'; // Bold
        $worksheet .= '<c r="F10" s="0" t="inlineStr"><is><t>' . htmlspecialchars($order->tax_code ?? '') . '</t></is></c>'; // Normal
        $worksheet .= '</row>';

        // Row 11: Email / Email / Tổng phí giao hàng
        $worksheet .= '<row r="11">';
        $worksheet .= '<c r="A11" s="1" t="inlineStr"><is><t>' . htmlspecialchars($lEmail) . '</t></is></c>'; // Bold
        $worksheet .= '<c r="B11" s="0" t="inlineStr"><is><t>' . htmlspecialchars($payerEmail) . '</t></is></c>'; // Normal - Người đặt hàng
        $worksheet .= '<c r="C11" s="1" t="inlineStr"><is><t>' . htmlspecialchars($lEmail) . '</t></is></c>'; // Bold
        $worksheet .= '<c r="D11" s="0" t="inlineStr"><is><t>' . htmlspecialchars($recipientEmail) . '</t></is></c>'; // Normal - Người nhận hàng
        $worksheet .= '<c r="E11" s="1" t="inlineStr"><is><t>' . htmlspecialchars($lShippingFee) . '</t></is></c>'; // Bold
        $worksheet .= '<c r="F11" s="0"><v>' . $shippingFee . '</v></c>'; // Normal (number)
        $worksheet .= '</row>';

        // Row 12: GHI CHÚ (only in column C)
        $worksheet .= '<row r="12">';
        $worksheet .= '<c r="C12" s="1" t="inlineStr"><is><t>' . htmlspecialchars($lNote) . '</t></is></c>'; // Bold
        $worksheet .= '<c r="D12" s="0" t="inlineStr"><is><t>' . htmlspecialchars($recipientNote) . '</t></is></c>'; // Normal
        $worksheet .= '</row>';

        $worksheet .= '</sheetData>';
        
        // Merge cells
        $worksheet .= '<mergeCells>';
        $worksheet .= '<mergeCell ref="A4:F4"/>'; // Row 4 empty
        $worksheet .= '<mergeCell ref="A5:F5"/>'; // Row 5 title
        $worksheet .= '<mergeCell ref="A6:B6"/>'; // Người đặt hàng
        $worksheet .= '<mergeCell ref="C6:D6"/>'; // Người nhận hàng
        $worksheet .= '<mergeCell ref="E6:F6"/>'; // Thông tin khác
        $worksheet .= '</mergeCells>';
        
        $worksheet .= '</worksheet>';
        return $worksheet;
    }

    private function numberToColumnLetter($number)
    {
        $letter = '';
        while ($number >= 0) {
            $letter = chr(65 + ($number % 26)) . $letter;
            $number = intval($number / 26) - 1;
            if ($number < 0) break;
        }
        return $letter;
    }

    /**
     * Check if product is Genomic Plate (has position data)
     */
    /**
     * Chuyển index (0-based) thành well position dạng "1 A01" theo fill order (column/row).
     */
    private function indexToWellPositionForExport(int $index, string $fillOrder): string
    {
        $fillOrder = $fillOrder === 'row' ? 'row' : 'column';
        $plateNum  = (int) floor($index / 96) + 1;
        $wellIndex = $index % 96;
        $rows = ['A', 'B', 'C', 'D', 'E', 'F', 'G', 'H'];
        $cols = ['01', '02', '03', '04', '05', '06', '07', '08', '09', '10', '11', '12'];
        if ($fillOrder === 'row') {
            $rowIdx = (int) floor($wellIndex / 12);
            $colIdx = $wellIndex % 12;
        } else {
            $colIdx = (int) floor($wellIndex / 8);
            $rowIdx = $wellIndex % 8;
        }
        return $plateNum . ' ' . $rows[$rowIdx] . $cols[$colIdx];
    }

    /**
     * Gán position cho các sequence chưa có, dựa vào fillOrder (column/row).
     * Chỉnh sửa trực tiếp từng object trong collection.
     */
    private function applyPlatePositionsForExport($oligoSequences, string $fillOrder): void
    {
        $fillOrder = $fillOrder ?: 'column';
        $index = 0;
        foreach ($oligoSequences as $sequence) {
            $pos = $sequence->position ?? null;
            if ($pos === null || $pos === '') {
                $sequence->position = $this->indexToWellPositionForExport($index, $fillOrder);
            }
            $index++;
        }
    }

    private function isGenomicPlateProduct($oligoType, $oligoSequences)
    {
        // Chỉ thêm plate grid cho oligo plate products
        // Kiểm tra qua product relationship để xác định chính xác
        
        if ($oligoSequences->count() > 0) {
            // Lấy product từ sequence đầu tiên (tất cả sequences trong cùng một export đều cùng product)
            $firstSequence = $oligoSequences->first();
            
            if ($firstSequence && isset($firstSequence->product) && $firstSequence->product) {
                $product = $firstSequence->product;
                
                // Kiểm tra product category (canonical) - chỉ oligo-plate mới có plate grid
                if (isset($product->productCatalogue) && $product->productCatalogue) {
                    $catalogueCanonical = $product->productCatalogue->canonical ?? '';
                    if ($catalogueCanonical === 'oligo-plate') {
                        return true;
                    }
                }
                
                // Kiểm tra product name có chứa "plate" (case insensitive)
                $productName = strtolower($product->name ?? '');
                if (strpos($productName, 'plate') !== false) {
                    return true;
                }
            }
            
            // Fallback: Chỉ khi oligoType là plate type VÀ có position data
            if (in_array($oligoType, ['genomic', 'gspga', 'osp'])) {
                $hasPosition = $oligoSequences->whereNotNull('position')->where('position', '!=', '')->count() > 0;
                if ($hasPosition) {
                    return true;
                }
                // osp luôn là plate product dù chưa có position data
                if ($oligoType === 'osp') {
                    return true;
                }
            }
        }

        return false;
    }

    /**
     * Normalize position format: "1 A01" -> ["plate" => 1, "well" => "A01"], "A01" -> ["plate" => 1, "well" => "A01"]
     */
    private function normalizePosition($position)
    {
        if (empty($position)) {
            return null;
        }
        
        $position = trim($position);
        
        // Check if format is "1 A01" or "plateNumber wellId"
        if (preg_match('/^(\d+)\s+([A-H]\d{1,2})$/', $position, $matches)) {
            return [
                'plate' => (int)$matches[1],
                'well' => strtoupper($matches[2])
            ];
        }
        
        // Check if format is just "A01" or "A1"
        if (preg_match('/^([A-H])(\d{1,2})$/', $position, $matches)) {
            $row = strtoupper($matches[1]);
            $col = str_pad($matches[2], 2, '0', STR_PAD_LEFT); // Ensure 2 digits
            return [
                'plate' => 1, // Default to plate 1 if no plate number specified
                'well' => $row . $col
            ];
        }
        
        return null;
    }

    /**
     * Build Plate Grid XML for Excel
     * Returns array with 'rows', 'mergeCells', 'startRow', and 'endRow'
     * Supports multiple plates grouped by position
     */
    private function buildPlateGrid($oligoSequences, $startRowIndex)
    {
        $rows = ['A', 'B', 'C', 'D', 'E', 'F', 'G', 'H'];
        $cols = ['01', '02', '03', '04', '05', '06', '07', '08', '09', '10', '11', '12'];
        
        // Group sequences by position and normalize
        $plates = [];
        foreach ($oligoSequences as $sequence) {
            if (empty($sequence->position)) {
                continue;
            }
            
            $normalized = $this->normalizePosition($sequence->position);
            if (!$normalized) {
                continue;
            }
            
            $plateNum = $normalized['plate'];
            $wellId = $normalized['well'];
            
            if (!isset($plates[$plateNum])) {
                $plates[$plateNum] = [
                    'number' => $plateNum,
                    'positionMap' => []
                ];
            }
            
            $plates[$plateNum]['positionMap'][$wellId] = $sequence;
        }
        
        // Sort plates by plate number
        ksort($plates);
        $plates = array_values($plates);
        
        // If no plates found, return empty
        if (empty($plates)) {
            return [
                'rows' => '',
                'mergeCells' => [],
                'startRow' => $startRowIndex,
                'endRow' => $startRowIndex
            ];
        }

        $xml = '';
        $rowIndex = $startRowIndex;
        $mergeCells = [];
        $firstPlateStartRow = $rowIndex;
        $totalPlates = count($plates);

        // Build each plate
        foreach ($plates as $plate) {
            $plateStartRow = $rowIndex;
            
            // Title row: "Thêm nhãn cho plate" with plate number
            $xml .= '<row r="' . $rowIndex . '">';
            $xml .= '<c r="B' . $rowIndex . '" s="1" t="inlineStr"><is><t>' . htmlspecialchars('Thêm nhãn cho plate') . '</t></is></c>';
            $xml .= '<c r="E' . $rowIndex . '" s="0" t="inlineStr"><is><t>' . $plate['number'] . '</t></is></c>';
            $xml .= '</row>';
            $rowIndex++;

            // Empty row
            $rowIndex++;

            // Header row with column numbers
            $xml .= '<row r="' . $rowIndex . '">';
            $xml .= '<c r="A' . $rowIndex . '" s="1" t="inlineStr"><is><t></t></is></c>'; // Empty corner
            $colIndex = 1;
            foreach ($cols as $col) {
                $colLetter = $this->numberToColumnLetter($colIndex++);
                $xml .= '<c r="' . $colLetter . $rowIndex . '" s="1" t="inlineStr"><is><t>' . htmlspecialchars($col) . '</t></is></c>';
            }
            $xml .= '</row>';
            $rowIndex++;

            // Data rows (A-H)
            foreach ($rows as $row) {
                $xml .= '<row r="' . $rowIndex . '">';
                // Row label
                $xml .= '<c r="A' . $rowIndex . '" s="1" t="inlineStr"><is><t>' . htmlspecialchars($row) . '</t></is></c>';
                
                // Wells (01-12)
                $colIndex = 1;
                foreach ($cols as $col) {
                    $colLetter = $this->numberToColumnLetter($colIndex++);
                    $wellId = $row . $col;
                    $sequence = $plate['positionMap'][$wellId] ?? null;
                    
                    if ($sequence) {
                        // Filled well - show sequence name
                        $xml .= '<c r="' . $colLetter . $rowIndex . '" s="0" t="inlineStr"><is><t>' . htmlspecialchars($sequence->name ?? $wellId) . '</t></is></c>';
                    } else {
                        // Empty well - show well ID
                        $xml .= '<c r="' . $colLetter . $rowIndex . '" s="0" t="inlineStr"><is><t>' . htmlspecialchars($wellId) . '</t></is></c>';
                    }
                }
                $xml .= '</row>';
                $rowIndex++;
            }
            
            // Empty row between plates (except last plate)
            if ($plate['number'] < $totalPlates) {
                $rowIndex++;
            }
        }

        return [
            'rows' => $xml,
            'mergeCells' => $mergeCells,
            'startRow' => $firstPlateStartRow,
            'endRow' => $rowIndex
        ];
    }

    /**
     * Tạo file Excel SER (G-Block/Dịch vụ) cho một PO code (dùng để đính kèm email).
     * Template giống OLI: SER-PO#, "Danh sách chi tiết sản phẩm SER", sheet Details + Order Info.
     * @param \App\Models\Order $order
     * @param string $poCode
     * @param int|null $poIndex
     * @return string|null Đường dẫn file tạm hoặc null
     */
    public static function generateSerExcelXlsxByPOCode($order, $poCode, $poIndex = null)
    {
        try {
            $order->load(['products', 'customer']);
            if ($poIndex === null && $order->po_codes && is_array($order->po_codes)) {
                foreach ($order->po_codes as $idx => $po) {
                    if (isset($po['po_code']) && $po['po_code'] === $poCode) {
                        $poIndex = $idx;
                        break;
                    }
                }
            }
            if ($poIndex === null || !isset($order->products[$poIndex])) {
                return null;
            }
            $product = $order->products[$poIndex];
            $pivot = $product->pivot;
            $option = json_decode($pivot->option ?? '{}', true);
            $items = $option['gblock_items'] ?? null;
            if (empty($items) || !is_array($items)) {
                return null;
            }
            $request = new Request([
                'order_id' => $order->id,
                'order_product_id' => $pivot->id ?? 0,
                'po_code' => $poCode,
                'product_name' => $pivot->name ?? $product->name ?? '',
            ]);
            $controller = new self();
            return $controller->buildSerExportToPath($request, $pivot, $items, $order);
        } catch (\Throwable $e) {
            Log::error('generateSerExcelXlsxByPOCode error', ['message' => $e->getMessage(), 'order_id' => $order->id ?? null]);
            return null;
        }
    }

    /**
     * Tạo file Excel chi tiết oligo cho một PO code cụ thể (dùng để đính kèm email)
     * @param \App\Models\Order $order
     * @param string $poCode PO code cần xuất
     * @param int|null $poIndex Index của PO code trong po_codes array
     * @return string|null Đường dẫn file tạm hoặc null nếu lỗi
     */
    public static function generateOligoExcelXlsxByPOCode($order, $poCode, $poIndex = null)
    {
        try {
            // Load order data
            $order->load(['products', 'customer']);
            
            // Tìm index của PO code nếu chưa có
            if ($poIndex === null) {
                if ($order->po_codes && is_array($order->po_codes)) {
                    foreach ($order->po_codes as $index => $po) {
                        if (isset($po['po_code']) && $po['po_code'] === $poCode) {
                            $poIndex = $index;
                            break;
                        }
                    }
                }
            }
            
            // Nếu không tìm thấy PO code, return null
            if ($poIndex === null) {
                Log::warning('PO code not found in order for oligo export', [
                    'order_id' => $order->id,
                    'po_code' => $poCode
                ]);
                return null;
            }
            
            // Lọc sản phẩm theo index
            $filteredProduct = null;
            if (isset($order->products[$poIndex])) {
                $filteredProduct = $order->products[$poIndex];
            }
            
            // Nếu không có sản phẩm, return null
            if (!$filteredProduct) {
                Log::warning('No product found for PO code in oligo export', [
                    'order_id' => $order->id,
                    'po_code' => $poCode,
                    'po_index' => $poIndex
                ]);
                return null;
            }

            $oligoController = new self();
            $productName = $filteredProduct->pivot->name ?? $filteredProduct->name ?? null;
            $productType = null;
            if ($order->po_codes && is_array($order->po_codes) && isset($order->po_codes[$poIndex])) {
                $productType = $order->po_codes[$poIndex]['product_type'] ?? null;
            }

            // Lấy oligo sequences cho sản phẩm này
            $query = OligoSequence::with(['user', 'product.productCatalogue'])
                ->where('order_id', $order->id);
            
            // Lọc theo product_id hoặc option data
            $pivotOption = json_decode($filteredProduct->pivot->option ?? '{}', true);
            $filteredSequenceIds = [];
            
            // Nếu có oligo_ids trong option, sử dụng chúng
            if (isset($pivotOption['oligo_ids']) && is_array($pivotOption['oligo_ids'])) {
                $filteredSequenceIds = $pivotOption['oligo_ids'];
            }
            // Nếu có oligo_sequence_id trong option, sử dụng nó
            elseif (isset($pivotOption['oligo_sequence_id'])) {
                $filteredSequenceIds = [$pivotOption['oligo_sequence_id']];
            }
            // Nếu có oligo_sequences trong option, lấy IDs từ đó
            elseif (isset($pivotOption['oligo_sequences']) && is_array($pivotOption['oligo_sequences'])) {
                $filteredSequenceIds = array_column($pivotOption['oligo_sequences'], 'id');
            }
            
            // Nếu tìm thấy sequence IDs từ option data, sử dụng chúng
            if (!empty($filteredSequenceIds)) {
                $query->whereIn('id', $filteredSequenceIds);
            } else {
                // Fallback: sử dụng product_id
                $productId = $filteredProduct->pivot->product_id ?? $filteredProduct->id ?? null;
                if ($productId) {
                    $query->where('product_id', $productId);
                } else {
                    Log::warning('No product_id or oligo_ids found for oligo export', [
                        'order_id' => $order->id,
                        'po_code' => $poCode
                    ]);
                    return null;
                }
            }
            
            $oligoSequences = $query->orderBy('id')->get();

            // Đơn tay: không có OligoSequence trong DB → dùng option.oligo_sequences (khớp với xem chi tiết & export)
            if ($oligoSequences->isEmpty() && !empty($pivotOption['oligo_sequences']) && is_array($pivotOption['oligo_sequences'])) {
                $manualOligoItems = $pivotOption['oligo_sequences'];
                $fallbackProductName = (string) ($productName ?? $filteredProduct->pivot->name ?? '');
                if (!$productType) {
                    $productType = $pivotOption['product_type'] ?? null;
                }
                $resolvedProductType = $oligoController->determineProductType($fallbackProductName, collect());
                $oligoSequences = $oligoController->buildManualOligoSequencesFromOption($manualOligoItems, $fallbackProductName, $resolvedProductType);
            }

            // Kiểm tra nếu không có dữ liệu để export
            if ($oligoSequences->isEmpty()) {
                Log::warning('No oligo sequences found for PO code', [
                    'order_id' => $order->id,
                    'po_code' => $poCode
                ]);
                return null;
            }

            // Tạo file tạm với tên theo PO code
            $safePOCode = preg_replace('/[^a-zA-Z0-9_-]/', '_', $poCode);
            $tempFile = tempnam(sys_get_temp_dir(), 'oligo_excel_' . $safePOCode . '_');
            $tempFile .= '.xlsx';

            // productType / productName đã được set ở trên (kể cả khi dùng manual fallback)
            if (!$productType && isset($pivotOption['product_type'])) {
                $productType = $pivotOption['product_type'];
            }
            if (!$productName) {
                $productName = $filteredProduct->pivot->name ?? $filteredProduct->name ?? null;
            }

            // Tạo request giả để gọi logic export
            $request = new Request();
            $request->merge([
                'order_id' => $order->id,
                'po_code' => $poCode,
                'product_id' => $filteredProduct->pivot->product_id ?? $filteredProduct->id,
                'product_identifier' => $filteredProduct->pivot->uuid ?? ('item_' . $poIndex),
                'product_type' => $productType, // Truyền product_type để đảm bảo xác định đúng loại oligo
                'product_name' => $productName, // Truyền product_name để hỗ trợ xác định loại oligo (fallback)
            ]);
            
            // Gọi logic export nhưng thay vì trả về response, lưu file và trả về path
            // Tạo file Excel bằng cách copy logic từ hàm export
            if (!class_exists('ZipArchive')) {
                Log::error('ZipArchive extension not installed');
                return null;
            }
            
            $zip = new \ZipArchive();
            if ($zip->open($tempFile, \ZipArchive::CREATE | \ZipArchive::OVERWRITE) !== TRUE) {
                Log::error('Cannot create Excel file', ['temp_file' => $tempFile]);
                return null;
            }
            
            try {
                // Determine oligo type and get appropriate table structure
                $oligoType = $oligoController->determineOligoTypeFromSequences($oligoSequences, $request);
                $tableConfig = $oligoController->getTableConfigForOligoType($oligoType);
                
                // Tạo [Content_Types].xml
                $contentTypes = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>' . "\n";
                $contentTypes .= '<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">';
                $contentTypes .= '<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>';
                $contentTypes .= '<Default Extension="xml" ContentType="application/xml"/>';
                $contentTypes .= '<Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>';
                $contentTypes .= '<Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>';
                $contentTypes .= '<Override PartName="/xl/worksheets/sheet2.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>';
                $contentTypes .= '<Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/>';
                $contentTypes .= '</Types>';
                $zip->addFromString('[Content_Types].xml', $contentTypes);
                
                // Tạo _rels/.rels
                $rels = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>' . "\n";
                $rels .= '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">';
                $rels .= '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/>';
                $rels .= '</Relationships>';
                $zip->addFromString('_rels/.rels', $rels);
                
                // Tạo xl/_rels/workbook.xml.rels
                $workbookRels = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>' . "\n";
                $workbookRels .= '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">';
                $workbookRels .= '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/>';
                $workbookRels .= '<Relationship Id="rId3" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet2.xml"/>';
                $workbookRels .= '<Relationship Id="rId2" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/>';
                $workbookRels .= '</Relationships>';
                $zip->addFromString('xl/_rels/workbook.xml.rels', $workbookRels);
                
                // Tạo xl/workbook.xml
                $workbook = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>' . "\n";
                $workbook .= '<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">';
                $workbook .= '<sheets>';
                $workbook .= '<sheet name="' . htmlspecialchars($oligoController->tJs('export_sheet_details', 'Details'), ENT_XML1, 'UTF-8') . '" sheetId="1" r:id="rId1"/>';
                $workbook .= '<sheet name="' . htmlspecialchars($oligoController->tJs('export_sheet_order_info', 'Order Info'), ENT_XML1, 'UTF-8') . '" sheetId="2" r:id="rId3"/>';
                $workbook .= '</sheets>';
                $workbook .= '</workbook>';
                $zip->addFromString('xl/workbook.xml', $workbook);
                
                // Tạo xl/styles.xml
                $styles = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>' . "\n";
                $styles .= '<styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">';
                $styles .= '<fonts count="3">';
                $styles .= '<font><sz val="11"/><color theme="1"/><name val="Calibri"/><family val="2"/><scheme val="minor"/></font>';
                $styles .= '<font><b/><sz val="11"/><color theme="1"/><name val="Calibri"/><family val="2"/><scheme val="minor"/></font>';
                $styles .= '<font><b/><sz val="18"/><color theme="1"/><name val="Calibri"/><family val="2"/><scheme val="minor"/></font>';
                $styles .= '</fonts>';
                $styles .= '<fills count="2"><fill><patternFill patternType="none"/></fill><fill><patternFill patternType="gray125"/></fill></fills>';
                $styles .= '<borders count="1"><border><left/><right/><top/><bottom/><diagonal/></border></borders>';
                $styles .= '<cellStyleXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellStyleXfs>';
                $styles .= '<cellXfs count="6">';
                $styles .= '<xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0"/>';
                $styles .= '<xf numFmtId="0" fontId="1" fillId="0" borderId="0" xfId="0" applyFont="1"/>';
                $styles .= '<xf numFmtId="0" fontId="2" fillId="0" borderId="0" xfId="0" applyFont="1"><alignment horizontal="center" vertical="center"/></xf>';
                $styles .= '<xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0"><alignment horizontal="left" vertical="top" wrapText="1"/></xf>';
                $styles .= '<xf numFmtId="0" fontId="1" fillId="0" borderId="0" xfId="0" applyFont="1"><alignment horizontal="center" vertical="center"/></xf>';
                $styles .= '<xf numFmtId="0" fontId="1" fillId="0" borderId="0" xfId="0" applyFont="1"><alignment horizontal="center" vertical="center"/></xf>';
                $styles .= '</cellXfs>';
                $styles .= '</styleSheet>';
                $zip->addFromString('xl/styles.xml', $styles);
                
                // Tạo xl/worksheets/sheet1.xml với dữ liệu
                $worksheet = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>' . "\n";
                $worksheet .= '<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">';
                
                // Column widths
                $headerCount = count($tableConfig['headers']);
                $worksheet .= '<cols>';
                $widths = [
                    0 => 10, 1 => 20, 2 => 35, 3 => 12, 4 => 15, 5 => 18, 6 => 15, 7 => 15, 8 => 18, 9 => 20, 10 => 30,
                ];
                if ($oligoType === 'endo_exo') {
                    $widths = [0 => 10, 1 => 20, 2 => 20, 3 => 50, 4 => 20, 5 => 12, 6 => 15, 7 => 15, 8 => 15, 9 => 15, 10 => 20, 11 => 30];
                }
                for ($i = 0; $i < $headerCount; $i++) {
                    $width = isset($widths[$i]) ? $widths[$i] : 15;
                    $worksheet .= '<col min="' . ($i + 1) . '" max="' . ($i + 1) . '" width="' . $width . '" customWidth="1"/>';
                }
                $worksheet .= '</cols>';
                $worksheet .= '<sheetData>';
                
                $rowIndex = 0;
                
                // Header information
                $rowIndex++;
                $worksheet .= '<row r="' . $rowIndex . '">';
                $worksheet .= '<c r="A' . $rowIndex . '" s="1" t="inlineStr"><is><t>' . htmlspecialchars($oligoController->tJs('export_po_no', 'PO No.'), ENT_XML1, 'UTF-8') . '</t></is></c>';
                $worksheet .= '<c r="B' . $rowIndex . '"/>';
                $worksheet .= '<c r="C' . $rowIndex . '" s="0" t="inlineStr"><is><t>' . htmlspecialchars($poCode, ENT_XML1, 'UTF-8') . '</t></is></c>';
                for ($i = 3; $i < $headerCount; $i++) {
                    $colLetter = $oligoController->numberToColumnLetter($i);
                    $worksheet .= '<c r="' . $colLetter . $rowIndex . '"/>';
                }
                $worksheet .= '</row>';
                $rowIndex++;
                $worksheet .= '<row r="' . $rowIndex . '">';
                $worksheet .= '<c r="A' . $rowIndex . '" s="1" t="inlineStr"><is><t>' . htmlspecialchars($oligoController->tJs('export_order_time', 'Order time'), ENT_XML1, 'UTF-8') . '</t></is></c>';
                $worksheet .= '<c r="B' . $rowIndex . '"/>';
                $worksheet .= '<c r="C' . $rowIndex . '" s="0" t="inlineStr"><is><t>' . htmlspecialchars($order->created_at ? $order->created_at->format('Y-m-d H:i:s') : '', ENT_XML1, 'UTF-8') . '</t></is></c>';
                for ($i = 3; $i < $headerCount; $i++) {
                    $colLetter = $oligoController->numberToColumnLetter($i);
                    $worksheet .= '<c r="' . $colLetter . $rowIndex . '"/>';
                }
                $worksheet .= '</row>';
                $rowIndex++;
                $worksheet .= '<row r="' . $rowIndex . '">';
                $worksheet .= '<c r="A' . $rowIndex . '" s="1" t="inlineStr"><is><t>' . htmlspecialchars($oligoController->tJs('export_detail_id', 'Detail ID'), ENT_XML1, 'UTF-8') . '</t></is></c>';
                $worksheet .= '<c r="B' . $rowIndex . '"/>';
                $worksheet .= '<c r="C' . $rowIndex . '" s="0"><v>' . $order->id . '</v></c>';
                for ($i = 3; $i < $headerCount; $i++) {
                    $colLetter = $oligoController->numberToColumnLetter($i);
                    $worksheet .= '<c r="' . $colLetter . $rowIndex . '"/>';
                }
                $worksheet .= '</row>';
                $rowIndex++;
                
                // Header row
                $headerRowIndex = $rowIndex + 1;
                $lastColLetter = $oligoController->numberToColumnLetter($headerCount - 1);
                $rowIndex++;
                $worksheet .= '<row r="' . $rowIndex . '">';
                $worksheet .= '<c r="A' . $rowIndex . '" s="2" t="inlineStr"><is><t>' . htmlspecialchars($oligoController->tJs('export_oligo_list_title', 'Oligo details list'), ENT_XML1, 'UTF-8') . '</t></is></c>';
                for ($i = 1; $i < $headerCount; $i++) {
                    $colLetter = $oligoController->numberToColumnLetter($i);
                    $worksheet .= '<c r="' . $colLetter . $rowIndex . '"/>';
                }
                $worksheet .= '</row>';
                
                // Column headers
                $rowIndex++;
                $worksheet .= '<row r="' . $rowIndex . '">';
                $colIndex = 0;
                foreach ($tableConfig['headers'] as $header) {
                    $colLetter = $oligoController->numberToColumnLetter($colIndex++);
                    $worksheet .= '<c r="' . $colLetter . $rowIndex . '" s="1" t="inlineStr"><is><t>' . htmlspecialchars($header, ENT_XML1, 'UTF-8') . '</t></is></c>';
                }
                $worksheet .= '</row>';
                
                // Data rows
                $index = 1;
                $total = 0;
                foreach ($oligoSequences as $sequence) {
                    $rowIndex++;
                    $worksheet .= '<row r="' . $rowIndex . '">';
                    $colIndex = 0;
                    foreach ($tableConfig['columns'] as $column) {
                        $colLetter = $oligoController->numberToColumnLetter($colIndex++);
                        $value = $oligoController->getColumnValue($sequence, $column, $index, $oligoType);
                        $isNumber = in_array($column, ['id', 'length', 'sequencePrice', 'modifiedPrice', 'unitPrice', 'surcharge', 'totalPrice']);
                        
                        if ($isNumber && is_numeric($value)) {
                            $worksheet .= '<c r="' . $colLetter . $rowIndex . '"><v>' . $value . '</v></c>';
                        } else {
                            $worksheet .= '<c r="' . $colLetter . $rowIndex . '" t="inlineStr"><is><t>' . htmlspecialchars($value, ENT_XML1, 'UTF-8') . '</t></is></c>';
                        }
                    }
                    $worksheet .= '</row>';
                    $index++;
                    $total += (int)($sequence->total_price ?? 0);
                }
                
                // Total row
                $thanhTienIndex = array_search('totalPrice', $tableConfig['columns']);
                if ($thanhTienIndex !== false) {
                    $rowIndex++;
                    $totalColLetter = $oligoController->numberToColumnLetter($thanhTienIndex);
                    $worksheet .= '<row r="' . $rowIndex . '">';
                    if ($thanhTienIndex > 0) {
                        for ($i = 0; $i < $thanhTienIndex - 1; $i++) {
                            $colLetter = $oligoController->numberToColumnLetter($i);
                            $worksheet .= '<c r="' . $colLetter . $rowIndex . '"/>';
                        }
                        $labelColLetter = $oligoController->numberToColumnLetter($thanhTienIndex - 1);
                        $worksheet .= '<c r="' . $labelColLetter . $rowIndex . '" s="5" t="inlineStr"><is><t>' . htmlspecialchars($oligoController->tJs('export_total_amount_label', 'Total amount:'), ENT_XML1, 'UTF-8') . '</t></is></c>';
                    }
                    $worksheet .= '<c r="' . $totalColLetter . $rowIndex . '" s="5"><v>' . $total . '</v></c>';
                    // Đảm bảo tất cả các cột còn lại được khai báo
                    for ($i = $thanhTienIndex + 1; $i < $headerCount; $i++) {
                        $colLetter = $oligoController->numberToColumnLetter($i);
                        $worksheet .= '<c r="' . $colLetter . $rowIndex . '"/>';
                    }
                    $worksheet .= '</row>';
                }
                
                // Plate Grid for Genomic Plate products
                $isGenomicPlate = $oligoController->isGenomicPlateProduct($oligoType, $oligoSequences);
                $plateGridMergeCells = [];
                if ($isGenomicPlate) {
                    $rowIndex += 2;
                    $plateGridData = $oligoController->buildPlateGrid($oligoSequences, $rowIndex);
                    $worksheet .= $plateGridData['rows'];
                    $plateGridMergeCells = $plateGridData['mergeCells'];
                    $rowIndex = $plateGridData['endRow'];
                }
                
                $worksheet .= '</sheetData>';
                $worksheet .= '<mergeCells>';
                // Merge A:B for PO No., Order time, Detail ID (labels span columns A and B)
                $worksheet .= '<mergeCell ref="A1:B1"/>';
                $worksheet .= '<mergeCell ref="A2:B2"/>';
                $worksheet .= '<mergeCell ref="A3:B3"/>';
                $worksheet .= '<mergeCell ref="A' . $headerRowIndex . ':' . $lastColLetter . $headerRowIndex . '"/>';
                foreach ($plateGridMergeCells as $mergeCell) {
                    $worksheet .= '<mergeCell ref="' . $mergeCell . '"/>';
                }
                $worksheet .= '</mergeCells>';
                $worksheet .= '</worksheet>';
                $zip->addFromString('xl/worksheets/sheet1.xml', $worksheet);
                
                // Tạo sheet2.xml với thông tin đơn hàng
                $sheet2 = $oligoController->buildOrderInfoSheet($order, $request);
                $zip->addFromString('xl/worksheets/sheet2.xml', $sheet2);
                
                $zip->close();
                
                return $tempFile;
                
            } catch (\Exception $e) {
                if (isset($zip) && $zip->numFiles > 0) {
                    $zip->close();
                }
                if (isset($tempFile) && file_exists($tempFile)) {
                    @unlink($tempFile);
                }
                throw $e;
            }
            
        } catch (\Exception $e) {
            Log::error('Failed to generate oligo Excel file by PO code', [
                'order_id' => $order->id ?? null,
                'po_code' => $poCode,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);
            return null;
        }
    }
}