<?php

namespace App\Services;

use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Worksheet\Drawing;
use PhpOffice\PhpSpreadsheet\Worksheet\MemoryDrawing;
use App\Models\Province;
use App\Models\Ward;
use Illuminate\Support\Facades\DB;

/**
 * Service đọc và trích xuất dữ liệu từ file Excel baogia.xlsx
 * Cấu trúc: Bảng báo giá với 8 section (1–5 Oligo/Primer, 6 Dịch vụ G-Block, 7 Sinh phẩm, 8 Thiết bị).
 * Cuối file có dòng "Tổng cộng 1 + 2 + 3 + 4 + 5 + 6 + 7 + 8", Chiết khấu %, Còn lại, VAT.
 */
class BaoGiaTemplateImportService
{
    /** Giới hạn dòng quét section/header (file báo giá có thể rất dài) */
    protected const SECTION_SEARCH_ROW_LIMIT = 350;
    /** Số dòng tối đa đọc data mỗi section (G-Block, Sinh phẩm, Thiết bị) sau header */
    protected const MAX_DATA_ROWS_PER_SECTION = 200;

    protected $sheet;
    protected $lastRow;

    /**
     * Đọc file Excel và trả về dữ liệu đã parse
     *
     * @param string $filePath Đường dẫn file (uploaded file path hoặc public path)
     * @return array ['customer' => [...], 'products' => [...]]
     */
    public function parse(string $filePath): array
    {
        $spreadsheet = IOFactory::load($filePath);
        $this->sheet = $spreadsheet->getActiveSheet();
        $this->lastRow = $this->sheet->getHighestRow();

        $customer = $this->extractCustomer();
        $products = $this->extractProducts();
        $discountPercent = $this->extractDiscountPercent();
        $vatRate = $this->extractVatRate();
        $summary = $this->extractSummaryTotals();
        $images = $this->extractImages($filePath);

        $products = $this->assignImagesToProducts($products, $images);

        // Fallback: nếu sản phẩm thực sự chưa có vat_rate (null/''), dùng global vat_rate.
        // Lưu ý: vat_rate = 0 là giá trị hợp lệ (ví dụ Oligo), không được ghi đè.
        if ($vatRate !== null && $vatRate > 0) {
            foreach ($products as &$p) {
                if (!array_key_exists('vat_rate', $p) || $p['vat_rate'] === null || $p['vat_rate'] === '') {
                    $p['vat_rate'] = $vatRate;
                }
            }
            unset($p);
        }

        return [
            'customer' => $customer,
            'products' => $products,
            'discount_percent' => $discountPercent,
            'vat_rate' => $vatRate,
            'summary' => $summary,
            'images' => $images,
        ];
    }

    /**
     * Đọc số tổng từ file để UI có thể hiển thị đúng như file.
     */
    protected function extractSummaryTotals(): array
    {
        $out = [
            'total_product_value' => null,
            'total_payable' => null,
            'shipping_fee' => null,
        ];

        // 1) Ưu tiên đọc trực tiếp dòng "Tổng thanh toán ..."
        for ($r = 1; $r <= $this->lastRow; $r++) {
            $a = mb_strtolower(trim((string) $this->getCellValue(1, $r)), 'UTF-8');
            if ($a !== '' && (str_contains($a, 'tổng thanh toán') || str_contains($a, 'tong thanh toan'))) {
                $out['total_payable'] = $this->extractRightMostNumericOnRow($r);
                break;
            }
        }

        // 2) Tổng giá trị sản phẩm = tổng các subtotal section (dòng Tổng cộng/Tiền hàng đứng trước VAT).
        $sumSections = 0.0;
        for ($r = 1; $r <= $this->lastRow - 1; $r++) {
            $a = mb_strtolower(trim((string) $this->getCellValue(1, $r)), 'UTF-8');
            if ($a === '' || !(str_contains($a, 'tổng cộng') || str_contains($a, 'tong cong') || str_contains($a, 'tiền hàng'))) {
                continue;
            }
            $next = mb_strtolower(trim((string) $this->getCellValue(1, $r + 1)), 'UTF-8');
            if (!str_contains($next, 'vat')) {
                continue;
            }
            $v = $this->extractRightMostNumericOnRow($r);
            if ($v !== null) {
                $sumSections += $v;
            }
        }
        if ($sumSections > 0) {
            $out['total_product_value'] = $sumSections;
        }

        return $out;
    }

    protected function extractRightMostNumericOnRow(int $row): ?float
    {
        for ($c = 12; $c >= 1; $c--) {
            $raw = trim((string) $this->getCellValue($c, $row));
            if ($raw === '') {
                continue;
            }
            $num = $this->parseNumber($raw);
            if ($num > 0 || preg_match('/\b0+\b/u', $raw)) {
                return (float) $num;
            }
        }
        return null;
    }

    /**
     * Gán ảnh vào đúng sản phẩm theo dòng Excel (coordinates -> row).
     * Product có _row (một dòng) hoặc _rows [start,end]; ảnh có coordinates "D12" -> dòng 12.
     * Ưu tiên: 1) Khớp _row chính xác (ảnh cùng dòng sản phẩm). 2) Ảnh ở dòng ngay dưới (_row + 1).
     * 3) Khớp _rows (section nhiều dòng như Oligo/G-Block) để ảnh hiển thị đúng ngay phía dưới sản phẩm đó.
     */
    protected function assignImagesToProducts(array $products, array $images): array
    {
        foreach ($products as &$product) {
            $product['images'] = [];
        }
        unset($product);

        foreach ($images as $img) {
            $coordinates = $img['coordinates'] ?? '';
            if ($coordinates === '') {
                continue;
            }
            if (!preg_match('/^[A-Z]+(\d+)$/i', $coordinates, $m)) {
                continue;
            }
            $imageRow = (int) $m[1];
            $payload = ['data_url' => $img['data_url'] ?? '', 'name' => $img['name'] ?? ''];

            $assigned = false;
            // 1) Ưu tiên sản phẩm có _row trùng dòng ảnh (ảnh ngay cùng dòng sản phẩm)
            foreach ($products as &$product) {
                if (isset($product['_row']) && (int) $product['_row'] === $imageRow) {
                    $product['images'][] = $payload;
                    $assigned = true;
                    break;
                }
            }
            unset($product);
            if ($assigned) {
                continue;
            }
            // 2) Ảnh ở dòng ngay dưới sản phẩm (_row + 1) → gán cho sản phẩm đó
            foreach ($products as &$product) {
                if (isset($product['_row']) && (int) $product['_row'] === $imageRow - 1) {
                    $product['images'][] = $payload;
                    $assigned = true;
                    break;
                }
            }
            unset($product);
            if ($assigned) {
                continue;
            }
            // 3) Section có _rows (Oligo/G-Block): ảnh nằm trong khoảng dòng của section
            foreach ($products as &$product) {
                if (isset($product['_rows']) && $imageRow >= (int) $product['_rows'][0] && $imageRow <= (int) $product['_rows'][1]) {
                    $product['images'][] = $payload;
                    break;
                }
            }
            unset($product);
        }

        foreach ($products as &$product) {
            unset($product['_row'], $product['_rows']);
        }
        unset($product);

        return $products;
    }

    /**
     * Trích xuất hình ảnh từ sheet (logo, ảnh nhúng trong Excel)
     * Trả về mảng [ ['coordinates' => 'A1', 'data_url' => 'data:image/png;base64,...', 'name' => '...'], ... ]
     */
    protected function extractImages(string $filePath): array
    {
        $result = [];
        try {
            $collection = $this->sheet->getDrawingCollection();
            if ($collection === null || $collection->count() === 0) {
                return $result;
            }
            foreach ($collection as $drawing) {
                $coordinates = $drawing->getCoordinates();
                $name = $drawing->getName() ?: $drawing->getDescription() ?: ('image_' . $coordinates);
                $imageContent = null;
                $mimeType = 'image/png';

                if ($drawing instanceof MemoryDrawing) {
                    $imageResource = $drawing->getImageResource();
                    if ($imageResource) {
                        $mimeType = $drawing->getMimeType();
                        $fn = $drawing->getRenderingFunction();
                        if ($fn && is_callable($fn)) {
                            ob_start();
                            try {
                                $fn($imageResource);
                                $imageContent = ob_get_clean();
                            } catch (\Throwable $e) {
                                ob_end_clean();
                            }
                        }
                    }
                } elseif ($drawing instanceof Drawing) {
                    $path = $drawing->getPath();
                    if ($path !== '' && file_exists($path)) {
                        $imageContent = @file_get_contents($path);
                        $ext = strtolower($drawing->getExtension());
                        $mimeType = $ext === 'jpg' || $ext === 'jpeg' ? 'image/jpeg' : ($ext === 'gif' ? 'image/gif' : 'image/png');
                    } else {
                        // Path dạng zip://file.xlsx#xl/media/image1.png
                        $imageContent = @file_get_contents($path);
                        if ($imageContent !== false && $imageContent !== '') {
                            $ext = strtolower($drawing->getExtension());
                            $mimeType = $ext === 'jpg' || $ext === 'jpeg' ? 'image/jpeg' : ($ext === 'gif' ? 'image/gif' : 'image/png');
                        }
                    }
                }

                if ($imageContent !== null && $imageContent !== '' && strlen($imageContent) < 5 * 1024 * 1024) {
                    $result[] = [
                        'coordinates' => $coordinates,
                        'name' => $name,
                        'data_url' => 'data:' . $mimeType . ';base64,' . base64_encode($imageContent),
                        'mime_type' => $mimeType,
                    ];
                }
            }
        } catch (\Throwable $e) {
            // Không làm hỏng import nếu đọc ảnh lỗi
        }
        return $result;
    }

    /**
     * Kiểm tra file có phải định dạng template-baogia không.
     * Quét vài ô đầu (A1–A12, E2) để tìm "báo giá" hoặc "họ tên" / "thông tin khách hàng".
     */
    public static function isBaoGiaFormat(string $filePath): bool
    {
        try {
            $spreadsheet = IOFactory::load($filePath);
            $sheet = $spreadsheet->getActiveSheet();
            $keywords = ['báo giá', 'bảng báo giá', 'họ tên', 'họ và tên', 'thông tin khách hàng', 'người đặt hàng'];
            for ($r = 1; $r <= 12; $r++) {
                $val = trim((string) $sheet->getCell('A' . $r)->getValue());
                $valLower = mb_strtolower($val, 'UTF-8');
                foreach ($keywords as $k) {
                    if (str_contains($valLower, $k)) {
                        return true;
                    }
                }
            }
            $e2 = mb_strtolower(trim((string) $sheet->getCell('E2')->getValue()), 'UTF-8');
            if (str_contains($e2, 'báo giá') || str_contains($e2, 'bảng báo giá')) {
                return true;
            }
            return false;
        } catch (\Throwable $e) {
            return false;
        }
    }

    /**
     * Nếu ô (col, row) nằm trong vùng merge thì trả về [col, row] của ô góc trên-trái (merge origin).
     * Dùng để đọc giá trị cột Hãng khi nhiều dòng cùng merge một ô.
     */
    protected function getMergeOrigin(int $col, int $row): ?array
    {
        $cellAddress = Coordinate::stringFromColumnIndex($col) . $row;
        foreach ($this->sheet->getMergeCells() as $range) {
            $bounds = Coordinate::getRangeBoundaries($range);
            $rMin = (int) $bounds[0][1];
            $rMax = (int) $bounds[1][1];
            $cMin = Coordinate::columnIndexFromString($bounds[0][0]);
            $cMax = Coordinate::columnIndexFromString($bounds[1][0]);
            if ($row >= $rMin && $row <= $rMax && $col >= $cMin && $col <= $cMax) {
                return [$cMin, $rMin];
            }
        }
        return null;
    }

    protected function getCellValue(int $col, int $row)
    {
        $origin = $this->getMergeOrigin($col, $row);
        if ($origin !== null) {
            [$col, $row] = $origin;
        }
        $colLetter = Coordinate::stringFromColumnIndex($col);
        $cell = $this->sheet->getCell($colLetter . $row);
        $val = $cell->getCalculatedValue();
        return $val !== null ? trim((string) $val) : '';
    }

    /**
     * Tìm giá trị theo nhãn: quét vùng ô tìm nhãn khớp patterns, trả về giá trị ô bên cạnh (cột + valueColOffset)
     *
     * @param array $labelPatterns Các chuỗi có thể match (lowercase)
     * @param int $valueColOffset Cột giá trị so với cột nhãn (1 = bên phải)
     * @param int $rowStart
     * @param int $rowEnd
     * @param int $colStart
     * @param int $colEnd
     * @return string
     */
    protected function findFieldValue(array $labelPatterns, int $valueColOffset = 1, int $rowStart = 1, int $rowEnd = 25, int $colStart = 1, int $colEnd = 10): string
    {
        for ($r = $rowStart; $r <= $rowEnd; $r++) {
            for ($c = $colStart; $c <= $colEnd; $c++) {
                $val = $this->getCellValue($c, $r);
                if ($val === '') {
                    continue;
                }
                $valLower = mb_strtolower($val, 'UTF-8');
                foreach ($labelPatterns as $p) {
                    if (str_contains($valLower, $p) || $valLower === $p) {
                        return $this->getCellValue($c + $valueColOffset, $r);
                    }
                }
            }
        }
        return '';
    }

    /**
     * Trích xuất thông tin khách hàng - tìm theo nhãn (Họ và tên, Họ và tên người nhận, SĐT, Email...) thay vì dòng cố định
     */
    protected function extractCustomer(): array
    {
        $fullname = $this->findFieldValue(['họ và tên', 'họ tên'], 1, 1, 25, 1, 3);
        $phone = $this->findFieldValue(['sđt', 'điện thoại', 'số điện thoại', 'phone'], 1, 1, 25, 1, 3);
        $email = $this->findFieldValue(['email'], 1, 1, 25, 1, 3);
        $company = $this->findFieldValue(['cơ quan', 'tổ chức', 'đơn vị', 'công ty', 'tên công ty'], 1, 1, 25, 1, 3);
        $address = $this->findFieldValue(['địa chỉ'], 1, 1, 25, 1, 3);
        $wardName = $this->findFieldValue(['phường/xã', 'phường', 'xã', 'quận', 'huyện'], 1, 1, 25, 1, 3);
        $provinceName = $this->findFieldValue(['tỉnh/tp', 'tỉnh', 'thành phố', 'tp'], 1, 1, 25, 1, 3);

        $provinceId = $provinceName ? $this->resolveProvinceCode($provinceName) : null;
        $wardId = ($wardName && $provinceId) ? $this->resolveWardCode($wardName, $provinceId) : null;

        $shippingFullname = $this->findFieldValue(['họ và tên người nhận', 'họ tên người nhận', 'người nhận'], 1, 1, 25, 4, 6);
        $shippingPhone = $this->findFieldValue(['sđt', 'điện thoại'], 1, 1, 25, 4, 6);
        $shippingEmail = $this->findFieldValue(['email'], 1, 1, 25, 4, 6);
        $shippingCompany = $this->findFieldValue(['cơ quan', 'tổ chức', 'đơn vị', 'công ty'], 1, 1, 25, 4, 6);
        $shippingAddress = $this->findFieldValue(['địa chỉ'], 1, 1, 25, 4, 6);
        $shippingWardName = $this->findFieldValue(['phường/xã', 'phường', 'xã'], 1, 1, 25, 4, 6);
        $shippingProvinceName = $this->findFieldValue(['tỉnh/tp', 'tỉnh', 'thành phố'], 1, 1, 25, 4, 6);
        $shippingProvinceId = $shippingProvinceName ? $this->resolveProvinceCode($shippingProvinceName) : null;
        $shippingWardId = ($shippingWardName && $shippingProvinceId) ? $this->resolveWardCode($shippingWardName, $shippingProvinceId) : null;

        $taxCompanyName = $this->findFieldValue(['xuất hóa đơn', 'tên công ty', 'công ty xuất hđ'], 1, 1, 25, 7, 10);
        if ($taxCompanyName === '') {
            $taxCompanyName = $this->findFieldValue(['tên công ty'], 1, 1, 25, 8, 10);
        }
        $taxCode = $this->findFieldValue(['mã số thuế', 'mst'], 1, 1, 25, 7, 10);
        $taxAddress = $this->findFieldValue(['địa chỉ xuất hóa đơn', 'địa chỉ xuất hđ'], 1, 1, 25, 7, 10);

        $vatInvoice = !empty(trim($taxCompanyName . $taxCode . $taxAddress));

        return [
            'fullname' => $fullname,
            'company' => $company,
            'phone' => $phone,
            'email' => $email,
            'address' => $address,
            'province_name' => $provinceName,
            'ward_name' => $wardName,
            'province_id' => $provinceId,
            'ward_id' => $wardId,
            'shipping_fullname' => $shippingFullname,
            'shipping_phone' => $shippingPhone,
            'shipping_email' => $shippingEmail,
            'shipping_company' => $shippingCompany,
            'shipping_address' => $shippingAddress,
            'shipping_province_id' => $shippingProvinceId,
            'shipping_ward_id' => $shippingWardId,
            'vat_invoice' => $vatInvoice,
            'tax_company_name' => $taxCompanyName,
            'tax_code' => $taxCode,
            'tax_address' => $taxAddress,
        ];
    }

    protected function resolveProvinceCode(string $name): ?string
    {
        $search = mb_strtolower(trim($name), 'UTF-8');
        $search = preg_replace('/^(tỉnh|thành phố|tp\.?)\s*/u', '', $search);
        $search = trim($search);
        if (empty($search)) {
            return null;
        }
        $provinces = Province::all();
        foreach ($provinces as $p) {
            $pn = mb_strtolower($p->name ?? '', 'UTF-8');
            if ($pn === $search || str_contains($pn, $search) || str_contains($search, $pn)) {
                return $p->code;
            }
        }
        return null;
    }

    protected function resolveWardCode(string $wardName, string $provinceCode): ?string
    {
        $search = mb_strtolower(trim($wardName), 'UTF-8');
        $search = preg_replace('/^(phường|xã|quận|huyện)\s*/u', '', $search);
        $search = trim($search);
        if (empty($search)) {
            return null;
        }
        $wards = Ward::where('province_code', $provinceCode)->get();
        foreach ($wards as $w) {
            $wn = mb_strtolower($w->name ?? '', 'UTF-8');
            $wnNorm = preg_replace('/^(phường|xã|quận|huyện)\s*/u', '', $wn);
            if ($wn === $search || $wnNorm === $search || str_contains($wn, $search) || str_contains($search, $wnNorm)) {
                return $w->code;
            }
        }
        return null;
    }

    /**
     * Resolve product_catalogue_id from tên nhóm sản phẩm (VD: Oligo/Primer, Dịch vụ, Sinh Phẩm)
     * Tìm trong product_catalogue_language (language_id=1) theo tên
     */
    protected function resolveProductCatalogueId(string $name): ?int
    {
        $search = mb_strtolower(trim($name), 'UTF-8');
        if (empty($search)) {
            return null;
        }
        $row = DB::table('product_catalogues')
            ->join('product_catalogue_language', 'product_catalogues.id', '=', 'product_catalogue_language.product_catalogue_id')
            ->where('product_catalogue_language.language_id', 1)
            ->where('product_catalogues.level', 2)
            ->whereNull('product_catalogues.deleted_at')
            ->select('product_catalogues.id', 'product_catalogue_language.name')
            ->get();
        foreach ($row as $r) {
            $dbName = mb_strtolower(trim($r->name ?? ''), 'UTF-8');
            if ($dbName === $search || str_contains($dbName, $search) || str_contains($search, $dbName)) {
                return (int) $r->id;
            }
        }
        return null;
    }

    /**
     * Parse dòng tiêu đề section dạng "1. Oligo/Primer: Oligo - Probe"
     * Trả về ['group' => 'Oligo/Primer', 'name' => 'Oligo - Probe'] hoặc null
     */
    protected function parseSectionTitle(string $cellValue): ?array
    {
        $val = trim((string) $cellValue);
        if (empty($val)) {
            return null;
        }
        // Mẫu: "1. Oligo/Primer: Oligo - Probe" hoặc "1. Oligo/Primer: Oligo-Probe"
        if (preg_match('/^\d+\.\s*(.+?):\s*(.+)$/u', $val, $m)) {
            $group = trim($m[1]);
            $name = trim($m[2]);
            if (!empty($group) && !empty($name)) {
                return ['group' => $group, 'name' => $name];
            }
        }
        // Mẫu chỉ có nhóm: "1. Oligo/Primer" -> group only, name = group
        if (preg_match('/^\d+\.\s*(.+)$/u', $val, $m)) {
            $group = trim($m[1]);
            if (!empty($group)) {
                return ['group' => $group, 'name' => $group];
            }
        }
        return null;
    }

    /**
     * Tìm dòng tiêu đề section trước header (row-1, row-2) chứa format "N. Nhóm: Tên"
     */
    protected function findSectionTitleBeforeHeader(int $headerRow): ?array
    {
        for ($offset = 1; $offset <= 3; $offset++) {
            $r = $headerRow - $offset;
            if ($r < 1) {
                break;
            }
            $a = $this->getCellValue(1, $r);
            $b = $this->getCellValue(2, $r);
            $parsed = $this->parseSectionTitle($a) ?? $this->parseSectionTitle($b);
            if ($parsed !== null) {
                return $parsed;
            }
        }
        return null;
    }

    /**
     * Tìm "Chiết khấu 3%" hoặc "Chiết khấu: 3%" trong file và trích xuất phần trăm
     */
    protected function extractDiscountPercent(): ?float
    {
        $searchLower = 'chiết khấu';
        for ($r = 1; $r <= min($this->lastRow, self::SECTION_SEARCH_ROW_LIMIT); $r++) {
            for ($c = 1; $c <= 10; $c++) {
                $val = $this->getCellValue($c, $r);
                if (empty($val)) {
                    continue;
                }
                $valLower = mb_strtolower($val, 'UTF-8');
                if (!str_contains($valLower, $searchLower)) {
                    continue;
                }
                // Tìm số trong ô hiện tại (vd: "Chiết khấu 3%", "Chiết khấu 5%")
                if (preg_match('/(\d+(?:[.,]\d+)?)\s*%?/u', $val, $m)) {
                    $pct = (float) str_replace(',', '.', $m[1]);
                    if ($pct >= 0 && $pct <= 100) {
                        return $pct;
                    }
                }
                // Hoặc ô bên cạnh (cột kế tiếp) chứa số %
                $nextVal = $this->getCellValue($c + 1, $r);
                if (preg_match('/(\d+(?:[.,]\d+)?)\s*%?/u', $nextVal, $m)) {
                    $pct = (float) str_replace(',', '.', $m[1]);
                    if ($pct >= 0 && $pct <= 100) {
                        return $pct;
                    }
                }
            }
        }
        return null;
    }

    /**
     * Tìm "VAT (8%)" hoặc "VAT 8%" trong file và trích xuất phần trăm.
     * Pattern phải có số NGAY SAU VAT và kèm dấu % để tránh match nhầm "2. Xuất hóa đơn VAT".
     */
    protected function extractVatRate(): ?float
    {
        for ($r = 1; $r <= min($this->lastRow, self::SECTION_SEARCH_ROW_LIMIT); $r++) {
            for ($c = 1; $c <= 10; $c++) {
                $val = $this->getCellValue($c, $r);
                if (empty($val)) {
                    continue;
                }
                $valStr   = (string) $val;
                $valLower = mb_strtolower($valStr, 'UTF-8');

                if (!str_contains($valLower, 'vat')) {
                    continue;
                }
                if (str_contains($valLower, 'chiết khấu') || str_contains($valLower, 'hóa đơn')) {
                    continue;
                }

                // Phải có dấu % đi kèm: "VAT (8%)" / "VAT 8%" / "VAT( 8%)"
                if (preg_match('/\bvat\s*[\s\(\-]?\s*(\d+(?:[.,]\d+)?)\s*%/ui', $valStr, $m)) {
                    $pct = (float) str_replace(',', '.', $m[1]);
                    if ($pct > 0 && $pct <= 100) {
                        return $pct;
                    }
                }
            }
        }
        return null;
    }

    /**
     * Tìm dòng header chứa tất cả các từ khóa (không cần cùng ô)
     */
    protected function findHeaderRow(array $keywords, int $rowStart = 1, int $rowEnd = 350): ?int
    {
        for ($r = $rowStart; $r <= $rowEnd; $r++) {
            $rowText = '';
            for ($c = 1; $c <= 12; $c++) {
                $rowText .= ' ' . mb_strtolower($this->getCellValue($c, $r), 'UTF-8');
            }
            $matched = 0;
            foreach ($keywords as $kw) {
                if (str_contains($rowText, $kw)) {
                    $matched++;
                }
            }
            if ($matched >= count($keywords)) {
                return $r;
            }
        }
        return null;
    }

    /**
     * Tìm dòng header bảng Sinh phẩm: có STT và ít nhất một trong (quy cách, tên, đơn giá, số lượng).
     * Một số file không có cột "Quy cách" nên không bắt buộc phải có từ khóa đó.
     */
    protected function findHeaderRowSinhPham(int $rowStart, int $rowEnd): ?int
    {
        for ($r = $rowStart; $r <= $rowEnd; $r++) {
            $rowText = '';
            for ($c = 1; $c <= 12; $c++) {
                $rowText .= ' ' . mb_strtolower($this->getCellValue($c, $r), 'UTF-8');
            }
            if (!str_contains($rowText, 'stt')) {
                continue;
            }
            $hasProductCol = str_contains($rowText, 'quy cách') || str_contains($rowText, 'quy cach')
                || str_contains($rowText, 'tên') || str_contains($rowText, 'tên sản phẩm')
                || str_contains($rowText, 'đơn giá') || str_contains($rowText, 'don gia')
                || str_contains($rowText, 'số lượng') || str_contains($rowText, 'so luong') || str_contains($rowText, ' sl ');
            if ($hasProductCol) {
                return $r;
            }
        }
        return null;
    }

    /**
     * Tìm dòng header section Oligo: có STT, Tên và (Chiều 5'->3' hoặc Chuỗi trình tự)
     * Để tương thích template baogia.xlsx dùng "Chuỗi trình tự" thay cho "Chiều 5'->3'".
     */
    protected function findHeaderRowOligo(int $rowStart = 1, int $rowEnd = 350): ?int
    {
        for ($r = $rowStart; $r <= $rowEnd; $r++) {
            $rowText = '';
            for ($c = 1; $c <= 12; $c++) {
                $rowText .= ' ' . mb_strtolower($this->getCellValue($c, $r), 'UTF-8');
            }
            if (!str_contains($rowText, 'stt') || !str_contains($rowText, 'tên')) {
                continue;
            }
            // Chuỗi trình tự / Chiều 5'->3' (Premium); 5'-3' MODIFICATION / PROBE / FLUORESCENCE (Taqman, Endo-Exo, Single Fluor). Không dùng "mô tả" để tránh trùng header G-Block.
            if (str_contains($rowText, 'chiều 5') || str_contains($rowText, 'chuỗi trình tự') || str_contains($rowText, 'chuoi trinh tu')
                || str_contains($rowText, "5'-3'") || str_contains($rowText, 'modification') || str_contains($rowText, 'probe')
                || str_contains($rowText, 'fluorescence') || str_contains($rowText, 'od ') || str_contains($rowText, 'wet')) {
                return $r;
            }
        }
        return null;
    }

    /**
     * Tìm dòng kết thúc section Oligo (dòng "Thành tiền" hoặc "Tiền hàng" ở cột A, hoặc giới hạn maxRows).
     */
    protected function findOligoSectionEndRow(int $dataStartRow, int $maxRows = 50): int
    {
        $end = min($dataStartRow + $maxRows - 1, $this->lastRow);
        for ($r = $dataStartRow; $r <= $end; $r++) {
            $a = mb_strtolower(trim((string) $this->getCellValue(1, $r)), 'UTF-8');
            if (
                str_contains($a, 'thành tiền')
                || str_contains($a, 'tiền hàng')
                || str_contains($a, 'tổng cộng')
                || str_contains($a, 'vat')
            ) {
                return $r - 1; // dừng trước dòng tổng
            }
        }
        return $end;
    }

    /**
     * Tìm dòng "Tiền hàng" / "Thành tiền" của một section (bắt đầu tìm từ $fromRow).
     */
    protected function findSectionTienhangRow(int $fromRow, int $maxRows = 50): ?int
    {
        for ($r = $fromRow; $r <= min($this->lastRow, $fromRow + $maxRows); $r++) {
            $a = mb_strtolower(trim((string) $this->getCellValue(1, $r)), 'UTF-8');
            if (
                str_contains($a, 'tiền hàng')
                || str_contains($a, 'thành tiền')
                || str_contains($a, 'tổng cộng')
                || str_contains($a, 'tong cong')
            ) {
                return $r;
            }
        }
        return null;
    }

    /**
     * Trích VAT (%) từ dòng "VAT (8%)" trong $maxSearch dòng kể từ $fromRow.
     */
    protected function extractSectionVatRate(int $fromRow, int $maxSearch = 5): ?float
    {
        for ($r = $fromRow; $r <= min($this->lastRow, $fromRow + $maxSearch - 1); $r++) {
            for ($c = 1; $c <= 3; $c++) {
                $v = (string) $this->getCellValue($c, $r);
                if (preg_match('/\bvat\s*[\s\(\-]?\s*(\d+(?:[.,]\d+)?)\s*%/ui', $v, $m)) {
                    $pct = (float) str_replace(',', '.', $m[1]);
                    if ($pct > 0 && $pct <= 100) {
                        return $pct;
                    }
                }
            }
        }
        return null;
    }

    /**
     * Tìm dòng bắt đầu section (có từ khóa trong cột A hoặc B)
     */
    protected function findSectionStartRow(array $sectionKeywords, int $rowStart = 1): ?int
    {
        for ($r = $rowStart; $r <= min($this->lastRow, self::SECTION_SEARCH_ROW_LIMIT); $r++) {
            $a = mb_strtolower($this->getCellValue(1, $r), 'UTF-8');
            $b = mb_strtolower($this->getCellValue(2, $r), 'UTF-8');
            foreach ($sectionKeywords as $kw) {
                if (str_contains($a, $kw) || str_contains($b, $kw)) {
                    return $r;
                }
            }
        }
        return null;
    }

    protected function extractProducts(): array
    {
        $products = [];
        $lastProcessedRow = 0;

        // Tất cả section Oligo (1. Premium, 2. Taqman, 3. Endo-Exo, 4. Single Fluor, 5. Screening...): mỗi block là 1 sản phẩm
        $searchFrom = 1;
        $rowLimit = min($this->lastRow, self::SECTION_SEARCH_ROW_LIMIT);
        while ($searchFrom <= $rowLimit) {
            $oligoHeader = $this->findHeaderRowOligo($searchFrom, $rowLimit);
            if ($oligoHeader === null) {
                break;
            }
            $dataStart = $oligoHeader + 1;
            $endRow    = $this->findOligoSectionEndRow($dataStart, 50);
            $sectionProducts = $this->extractOligoSection($oligoHeader, $dataStart, $endRow);
            // VAT ngay sau dòng "Thành tiền" (endRow+1 = Thành tiền, endRow+2 = VAT)
            $sectionVat = $this->extractSectionVatRate($endRow + 1, 4);
            if ($sectionVat !== null) {
                foreach ($sectionProducts as &$sp) { $sp['vat_rate'] = $sectionVat; }
                unset($sp);
            }
            $products = array_merge($products, $sectionProducts);
            $lastProcessedRow = $endRow;
            $searchFrom = $endRow + 3; // bỏ qua dòng Thành tiền / VAT, tìm section Oligo tiếp theo
        }

        // Section G-Block
        $gblockHeader = $this->findHeaderRow(['mô tả', 'chiều dài', 'khối lượng'], $lastProcessedRow + 1, self::SECTION_SEARCH_ROW_LIMIT);
        if ($gblockHeader === null) {
            $gblockStart = $this->findSectionStartRow(['g-block', 'gblock'], $lastProcessedRow + 1);
            $gblockHeader = $gblockStart !== null ? $this->findHeaderRow(['stt', 'tên'], $gblockStart, min($gblockStart + 15, self::SECTION_SEARCH_ROW_LIMIT)) : null;
        }
        if ($gblockHeader !== null) {
            $endRow = min($gblockHeader + self::MAX_DATA_ROWS_PER_SECTION, $this->lastRow);
            $sectionProducts = $this->extractGBlockSection($gblockHeader, $gblockHeader + 1, $endRow);
            $tienhangRow = $this->findSectionTienhangRow($gblockHeader + 1, 30);
            $sectionVat  = $tienhangRow ? $this->extractSectionVatRate($tienhangRow, 4) : null;
            if ($sectionVat !== null) {
                foreach ($sectionProducts as &$sp) { $sp['vat_rate'] = $sectionVat; }
                unset($sp);
            }
            $products = array_merge($products, $sectionProducts);
            $lastProcessedRow = $tienhangRow ?? $gblockHeader;
        }

        // Section Sinh phẩm
        $sinhPhamStart = $this->findSectionStartRow(['sinh phẩm', 'sinh pham'], $lastProcessedRow + 1);
        $sinhPhamHeader = $sinhPhamStart !== null
            ? $this->findHeaderRowSinhPham($sinhPhamStart, min($sinhPhamStart + 15, self::SECTION_SEARCH_ROW_LIMIT))
            : null;
        if ($sinhPhamHeader === null) {
            $sinhPhamHeader = $this->findHeaderRowSinhPham($lastProcessedRow + 1, self::SECTION_SEARCH_ROW_LIMIT);
        }
        if ($sinhPhamHeader !== null) {
            $endRow = min($sinhPhamHeader + self::MAX_DATA_ROWS_PER_SECTION, $this->lastRow);
            $sectionProducts = $this->extractSinhPhamSection($sinhPhamHeader, $sinhPhamHeader + 1, $endRow);
            $tienhangRow = $this->findSectionTienhangRow($sinhPhamHeader + 1, 30);
            $sectionVat  = $tienhangRow ? $this->extractSectionVatRate($tienhangRow, 4) : null;
            if ($sectionVat !== null) {
                foreach ($sectionProducts as &$sp) { $sp['vat_rate'] = $sectionVat; }
                unset($sp);
            }
            $products = array_merge($products, $sectionProducts);
            $lastProcessedRow = $tienhangRow ?? $sinhPhamHeader;
        }

        // Section Thiết bị
        $thietBiStart = $this->findSectionStartRow(['thiết bị', 'thiet bi'], $lastProcessedRow + 1);
        $thietBiHeader = $thietBiStart !== null
            ? $this->findHeaderRowSinhPham($thietBiStart, min($thietBiStart + 15, self::SECTION_SEARCH_ROW_LIMIT))
            : null;
        if ($thietBiHeader === null) {
            $thietBiHeader = $this->findHeaderRow(['stt', 'tên'], $lastProcessedRow + 1, self::SECTION_SEARCH_ROW_LIMIT);
        }
        if ($thietBiHeader === null) {
            $thietBiHeader = $this->findHeaderRowSinhPham($lastProcessedRow + 1, self::SECTION_SEARCH_ROW_LIMIT);
        }
        if ($thietBiHeader !== null) {
            $endRow = min($thietBiHeader + self::MAX_DATA_ROWS_PER_SECTION, $this->lastRow);
            $sectionProducts = $this->extractThietBiSection($thietBiHeader, $thietBiHeader + 1, $endRow);
            $tienhangRow = $this->findSectionTienhangRow($thietBiHeader + 1, 30);
            $sectionVat  = $tienhangRow ? $this->extractSectionVatRate($tienhangRow, 4) : null;
            if ($sectionVat !== null) {
                foreach ($sectionProducts as &$sp) { $sp['vat_rate'] = $sectionVat; }
                unset($sp);
            }
            $products = array_merge($products, $sectionProducts);
        }

        return $products;
    }

    /**
     * Nhận diện nội dung "Chiều 5' -> 3'" có phải là modifier (HEX - BHQ1, FAM - BHQ1...) chứ không phải trình tự gốc.
     */
    protected function oligoLooksLikeModifier(string $value): bool
    {
        if ($value === '') {
            return false;
        }
        $v = mb_strtolower($value, 'UTF-8');
        $hasModifier = str_contains($v, 'bhq') || str_contains($v, 'hex') || str_contains($v, 'fam')
            || str_contains($v, 'rox') || str_contains($v, 'cy5');
        $shortEnough = mb_strlen($value) < 60;
        return $hasModifier && $shortEnough;
    }

    /**
     * Xác định layout cột theo loại Oligo (Premium/Screening vs có cột modifier).
     * Premium & Screening Plate: D=OD, E=Wet/Dry, F=Normalization, G=ĐVT, H=Đơn giá, I=SL, J=Thành tiền.
     * Taqman / Endo-Exo / Single Fluor: D=PROBE|5'-3' MODIFICATION|FLUORESCENCE, E=OD hoặc Lượng giao hàng (cùng vị trí), F=Wet/Dry, G=ĐVT, H=Đơn giá, I=SL, J=Thành tiền (không có cột Normalization).
     * Trên báo giá xuất: nhãn cột E chỉ là "Lượng giao hàng" cho Taqman probe; các bảng khác dùng "OD".
     */
    protected function isOligoLayoutWithModifierColumn(string $sectionName): bool
    {
        $name = mb_strtolower($sectionName, 'UTF-8');
        if (str_contains($name, 'taqman') || str_contains($name, 'probe')) {
            return true;
        }
        if (str_contains($name, 'endo-exo') || str_contains($name, 'modification')) {
            return true;
        }
        if (str_contains($name, 'single') || str_contains($name, 'fluorescence') || str_contains($name, 'flourescene')) {
            return true;
        }
        return false;
    }

    /**
     * Section Oligo/Primer - Một sản phẩm với danh sách trình tự.
     * Layout: Premium & Oligo Screening Plate = STT, Tên, Chuỗi trình tự, OD, Wet/Dry, Normalization, ĐVT, Đơn giá, SL, Thành tiền.
     * Taqman probe = STT, Tên, Chuỗi trình tự, PROBE, Lượng giao hàng, Wet/Dry, ĐVT, Đơn giá, SL, Thành tiền.
     * Endo-Exo / Single Fluor (và bảng có modifier khác) = cột sau modifier là OD (cùng ô dữ liệu od).
     */
    protected function extractOligoSection(int $headerRow, int $startRow, int $endRow): array
    {
        $sectionTitle = $this->findSectionTitleBeforeHeader($headerRow);
        $sectionName = $sectionTitle['name'] ?? '';
        $withModifierCol = $this->isOligoLayoutWithModifierColumn($sectionName);

        $sequences = [];
        $totalAmount = 0;

        for ($r = $startRow; $r <= $endRow; $r++) {
            $stt = $this->getCellValue(1, $r);
            $ten = $this->getCellValue(2, $r);
            $chieu53 = $this->getCellValue(3, $r); // Chuỗi trình tự
            $sttLower = mb_strtolower(trim((string) $stt), 'UTF-8');

            if ($withModifierCol) {
                $modifierCol = $this->getCellValue(4, $r); // PROBE / 5'-3' MODIFICATION / FLUORESCENCE
                $od = $this->getCellValue(5, $r);
                $wetDry = $this->getCellValue(6, $r);
                $normalization = '';
                $dvt = $this->getCellValue(7, $r);
                $donGia = $this->parseNumber($this->getCellValue(8, $r));
                $sl = (int) $this->parseNumber($this->getCellValue(9, $r));
                $thanhTien = $this->parseNumber($this->getCellValue(10, $r));
            } else {
                $modifierCol = '';
                $od = $this->getCellValue(4, $r);
                $wetDry = $this->getCellValue(5, $r);
                $normalization = $this->getCellValue(6, $r);
                $dvt = $this->getCellValue(7, $r);
                $donGia = $this->parseNumber($this->getCellValue(8, $r));
                $sl = (int) $this->parseNumber($this->getCellValue(9, $r));
                $thanhTien = $this->parseNumber($this->getCellValue(10, $r));
            }

            // Chặn các dòng tổng kết bị lẫn vào danh sách trình tự khi template thay đổi merge/label.
            if (
                $sttLower === 'thành tiền'
                || str_contains($sttLower, 'tiền hàng')
                || str_contains($sttLower, 'tổng cộng')
                || str_contains($sttLower, 'vat')
            ) {
                break;
            }
            $chieu53Trim = trim((string) $chieu53);
            $isModifierText = $this->oligoLooksLikeModifier($chieu53Trim);
            // Dòng phụ (modifier): STT=-/rỗng, Tên=-/rỗng, hoặc cùng STT+Tên với dòng trước mà nội dung Chuỗi trình tự là modifier (HEX-BHQ1, FAM...) -> gộp vào dòng trước
            if (!empty($chieu53Trim) && $isModifierText && !empty($sequences)) {
                $last = array_key_last($sequences);
                $prev = $sequences[$last];
                $sameSttTen = (string) $stt === (string) ($prev['stt'] ?? '') && (string) $ten === (string) ($prev['ten'] ?? '');
                $isModifierRow = ($stt === '-' || $stt === '' || $stt === null)
                    && ($ten === '-' || $ten === '' || $ten === null);
                if ($isModifierRow || $sameSttTen) {
                    $seq = $prev['sequence'] ?? '';
                    $sequences[$last]['sequence'] = $seq ? $seq . "\n" . $chieu53Trim : $chieu53Trim;
                    continue;
                }
            }
            if (empty($ten) && empty($chieu53Trim)) {
                continue;
            }
            if (empty($ten)) {
                continue;
            }

            if ($sl < 1) {
                $sl = 1;
            }
            if ($thanhTien <= 0 && $donGia > 0) {
                $thanhTien = $donGia * $sl;
            }

            $row = [
                'stt' => $stt,
                'ten' => $ten,
                'sequence' => $chieu53,
                'od' => $od,
                'wet_dry' => $wetDry,
                'normalization' => $normalization,
                'dvt' => $dvt,
                'don_gia' => $donGia,
                'sl' => $sl,
                'thanh_tien' => $thanhTien,
            ];
            if ($withModifierCol && trim((string) $modifierCol) !== '') {
                $row['modifier'] = trim((string) $modifierCol); // PROBE / 5'-3' MODIFICATION / FLUORESCENCE
            }
            $sequences[] = $row;
            $totalAmount += $thanhTien;
        }

        if (empty($sequences)) {
            return [];
        }

        $productName = 'Oligo - Probe';
        $catalogueName = 'Oligo/Primer';
        $catalogueId = null;
        if ($sectionTitle) {
            $productName = $sectionTitle['name'];
            $catalogueName = $sectionTitle['group'];
            $catalogueId = $this->resolveProductCatalogueId($catalogueName);
        }
        if (!$catalogueId) {
            $catalogueId = $this->resolveProductCatalogueId('Oligo/Primer');
        }

        return [[
            'name' => $productName,
            'qty' => 1,
            'price' => $totalAmount,
            'vat_rate' => 0,
            'po_code' => '',
            'product_catalogue_id' => $catalogueId ?? '',
            'product_catalogue_name' => $catalogueName,
            'product_type' => 'oli',
            'oligo_sequences' => $sequences,
            '_rows' => [$startRow, $endRow],
        ]];
    }

    /**
     * Section 2: Dịch vụ - Một sản phẩm với danh sách chi tiết bên trong
     * Dòng tiêu đề section dạng "2. Dịch vụ: Chứng dương G-Block" → Dịch vụ = nhóm, Chứng dương G-Block = tên
     * Header: STT, Tên, Mô tả, Chiều dài, Khối lượng (ng), ĐVT, Đơn giá, SL, Thành tiền (VND)
     */
    protected function extractGBlockSection(int $headerRow, int $startRow, int $endRow): array
    {
        $items = [];
        $totalAmount = 0;

        for ($r = $startRow; $r <= $endRow; $r++) {
            $stt = $this->getCellValue(1, $r);
            $sttLower = mb_strtolower(trim((string) $stt), 'UTF-8');
            if (
                $sttLower === 'tiền hàng'
                || str_contains($sttLower, 'tổng cộng')
                || str_contains($sttLower, 'tong cong')
                || str_contains($sttLower, 'vat')
                || str_contains($sttLower, 'thành tiền')
            ) {
                break;
            }
            $ten = $this->getCellValue(2, $r);
            $moTa = $this->getCellValue(3, $r);
            $chieuDai = $this->getCellValue(5, $r);
            $khoiLuong = $this->getCellValue(6, $r);
            $dvt = $this->getCellValue(7, $r);
            $donGia = $this->parseNumber($this->getCellValue(8, $r));
            $sl = (int) $this->parseNumber($this->getCellValue(9, $r));
            $thanhTien = $this->parseNumber($this->getCellValue(10, $r));

            if (empty($ten)) {
                continue;
            }
            if ($sl < 1) {
                $sl = 1;
            }
            if ($thanhTien <= 0 && $donGia > 0) {
                $thanhTien = $donGia * $sl;
            }

            $items[] = [
                'stt' => $stt,
                'ten' => $ten,
                'mo_ta' => $moTa,
                'chieu_dai' => $chieuDai,
                'khoi_luong' => $khoiLuong,
                'dvt' => $dvt,
                'don_gia' => $donGia,
                'sl' => $sl,
                'thanh_tien' => $thanhTien,
            ];
            $totalAmount += $thanhTien;
        }

        if (empty($items)) {
            return [];
        }

        $sectionTitle = $this->findSectionTitleBeforeHeader($headerRow);
        $productName = 'Chứng dương G-Block';
        $catalogueName = 'Dịch vụ';
        $catalogueId = null;
        if ($sectionTitle) {
            $productName = $sectionTitle['name'];
            $catalogueName = $sectionTitle['group'];
            $catalogueId = $this->resolveProductCatalogueId($catalogueName);
        }
        if (!$catalogueId) {
            $catalogueId = $this->resolveProductCatalogueId('Dịch vụ');
        }

        return [[
            'name' => $productName,
            'qty' => 1,
            'price' => $totalAmount,
            'vat_rate' => null,
            'po_code' => '',
            'product_catalogue_id' => $catalogueId ?? '',
            'product_catalogue_name' => $catalogueName,
            'product_type' => 'ser',
            'gblock_items' => $items,
            '_rows' => [$startRow, $endRow],
        ]];
    }

    /**
     * Sinh phẩm: A=STT, B=Tên, (C/D)=Quy cách, Hãng, Đơn giá, Số lượng (cột phát hiện theo header)
     * Dòng tiêu đề section dạng "3. Sinh Phẩm" → nhóm sản phẩm
     */
    protected function extractSinhPhamSection(int $headerRow, int $startRow, int $endRow): array
    {
        return $this->extractStandardProductSection($headerRow, $startRow, $endRow, 'bio', 'Sinh Phẩm');
    }

    /**
     * Thiết bị: A=STT, B=Tên, Quy cách, Hãng, Đơn giá, Số lượng (cột phát hiện theo header)
     * Dòng tiêu đề section dạng "4. Thiết bị" → nhóm sản phẩm
     */
    protected function extractThietBiSection(int $headerRow, int $startRow, int $endRow): array
    {
        return $this->extractStandardProductSection($headerRow, $startRow, $endRow, 'equipment', 'Thiết bị');
    }

    /**
     * Phát hiện chỉ số cột (1-based) cho bảng sản phẩm chuẩn từ dòng header.
     * Trả về ['name' => 2, 'mo_ta' => null, 'dvt' => null, 'brand' => null, 'price' => 5, 'qty' => 6].
     */
    protected function detectStandardProductColumns(int $headerRow): array
    {
        $cols = [
            'name'  => 2,
            'mo_ta' => null,
            'dvt'   => null,
            'brand' => null,
            'price' => 5,
            'qty'   => 6,
        ];
        for ($c = 1; $c <= 12; $c++) {
            $val = mb_strtolower(trim((string) $this->getCellValue($c, $headerRow)), 'UTF-8');
            if ($val === '') {
                continue;
            }
            if (str_contains($val, 'tên') || str_contains($val, 'ten ') || (str_contains($val, 'sản phẩm') && !isset($cols['_name_set']))) {
                $cols['name'] = $c;
                $cols['_name_set'] = true;
            }
            // Mô tả (cột riêng trong baogia.xlsx, ưu tiên hơn đọc multiline từ tên)
            if (str_contains($val, 'mô tả') || str_contains($val, 'mo ta') || $val === 'mô tả') {
                $cols['mo_ta'] = $c;
            }
            // Detect ĐVT / Đơn vị tính (hoặc Quy cách cũ → map vào dvt)
            if ($val === 'đvt' || str_contains($val, 'đơn vị') || str_contains($val, 'don vi tinh')
                || str_contains($val, 'quy cách') || str_contains($val, 'quy cach')) {
                $cols['dvt'] = $c;
            }
            if (str_contains($val, 'hãng') || str_contains($val, 'hang')) {
                $cols['brand'] = $c;
            }
            if (str_contains($val, 'đơn giá') || str_contains($val, 'don gia')) {
                $cols['price'] = $c;
            }
            if (str_contains($val, 'số lượng') || str_contains($val, 'so luong') || $val === 'sl') {
                $cols['qty'] = $c;
            }
        }
        unset($cols['_name_set']);
        return $cols;
    }

    protected function extractStandardProductSection(int $headerRow, int $startRow, int $endRow, string $type, string $defaultCatalogueName = ''): array
    {
        $sectionTitle = $this->findSectionTitleBeforeHeader($headerRow);
        $catalogueName = $defaultCatalogueName;
        $catalogueId = null;
        if ($sectionTitle) {
            $catalogueName = $sectionTitle['group'];
            $catalogueId = $this->resolveProductCatalogueId($catalogueName);
        }
        if (!$catalogueId && $defaultCatalogueName) {
            $catalogueId = $this->resolveProductCatalogueId($defaultCatalogueName);
        }

        $col = $this->detectStandardProductColumns($headerRow);
        $colName    = $col['name'];
        $colMoTa    = $col['mo_ta'] ?? null;
        $colDvt     = $col['dvt']   ?? null;
        $colBrand   = $col['brand'];
        $colPrice   = $col['price'];
        $colQty     = $col['qty'];

        $products = [];
        for ($r = $startRow; $r <= $endRow; $r++) {
            $stt = $this->getCellValue(1, $r);
            $sttLower = mb_strtolower(trim((string) $stt), 'UTF-8');
            if (
                $sttLower === 'tiền hàng'
                || str_contains($sttLower, 'thành tiền')
                || str_contains($sttLower, 'tổng cộng')
                || str_contains($sttLower, 'tong cong')
                || str_contains($sttLower, 'vat')
            ) {
                break;
            }
            // Bỏ qua dòng header nếu lỡ nằm trong vùng data (cột A = "STT")
            if (trim((string) $stt) === 'STT' || mb_strtolower(trim((string) $stt), 'UTF-8') === 'stt') {
                continue;
            }
            $nameCellRaw = trim((string) $this->getCellValue($colName, $r));
            $name = $nameCellRaw;
            $moTa = '';
            if ($colMoTa) {
                // Cột Mô tả riêng (baogia.xlsx: C4)
                $moTa = trim((string) $this->getCellValue($colMoTa, $r));
            } elseif ($nameCellRaw !== '' && (str_contains($nameCellRaw, "\n") || str_contains($nameCellRaw, "\r"))) {
                // Fallback: mô tả nằm trong dòng 2 của ô tên (template-baogia.xlsx)
                $lines = preg_split('/\r\n|\r|\n/', $nameCellRaw, 2);
                $name  = trim($lines[0] ?? '');
                $moTa  = trim($lines[1] ?? '');
            }
            $dvt   = $colDvt   ? trim((string) $this->getCellValue($colDvt, $r))   : '';
            $brand = $colBrand ? trim((string) $this->getCellValue($colBrand, $r)) : '';
            $price = $this->parseNumber($this->getCellValue($colPrice, $r));
            $qty = (int) $this->parseNumber($this->getCellValue($colQty, $r));

            if (empty($name)) {
                continue;
            }
            if ($qty < 1) {
                $qty = 1;
            }

            $products[] = [
                'name' => $name,
                'mo_ta' => $moTa,
                'qty' => $qty,
                'price' => $price,
                'vat_rate' => null,
                'po_code' => '',
                'product_catalogue_id' => $catalogueId,
                'product_catalogue_name' => $catalogueName,
                'product_type' => $type,
                'dvt'   => $dvt,
                'brand' => $brand,
                '_row' => $r,
            ];
        }
        return $products;
    }

    protected function parseNumber($value): float
    {
        if (is_numeric($value)) {
            return (float) $value;
        }
        $cleaned = preg_replace('/[^\d.]/', '', (string) $value);
        return $cleaned !== '' ? (float) $cleaned : 0;
    }
}
