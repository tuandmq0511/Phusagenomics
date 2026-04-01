<?php

namespace App\Services;

use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Worksheet\Drawing;

/**
 * Xuất báo giá theo mẫu template-baogia.xlsx.
 * Load file mẫu, phân sản phẩm vào đúng section (Oligo/G-Block/Sinh phẩm/Thiết bị),
 * tự động insert rows khi cần, tính subtotal từng section, và điền tổng kết.
 */
class BaoGiaTemplateExportService
{
    /** @var \PhpOffice\PhpSpreadsheet\Spreadsheet */
    protected $spreadsheet;

    /** @var \PhpOffice\PhpSpreadsheet\Worksheet\Worksheet */
    protected $sheet;

    protected int $lastRow = 0;
    protected int $lastCol = 12;

    /** Sections được parse từ template, dùng bởi fillDiscountAndSummary */
    protected array $sections = [];

    /** Danh sách temp files tạo trong quá trình export (dọn dẹp sau khi save) */
    protected array $tempFilesCreated = [];

    protected const ROW_END_HEADER = 35;
    protected const ROW_END_SHEET  = 500;

    /** Keyword nhận dạng từng section */
    protected const SECTION_KEYWORDS = [
        'oli'       => ['oligo', 'primer'],
        'ser'       => ['dịch vụ', 'dich vu'],
        'bio'       => ['sinh phẩm', 'sinh pham'],
        'equipment' => ['thiết bị', 'thiet bi'],
    ];

    // ──────────────────────────────────────────────────────────────
    // Core helpers
    // ──────────────────────────────────────────────────────────────

    public function loadTemplate(string $templatePath): self
    {
        $this->spreadsheet = IOFactory::load($templatePath);
        $this->sheet       = $this->spreadsheet->getActiveSheet();
        $this->lastRow     = $this->sheet->getHighestRow();
        return $this;
    }

    protected function getCellValue(int $col, int $row): string
    {
        $letter = Coordinate::stringFromColumnIndex($col);
        $val    = $this->sheet->getCell($letter . $row)->getCalculatedValue();
        return $val !== null ? trim((string) $val) : '';
    }

    protected function getRowText(int $row): string
    {
        $s = '';
        for ($c = 1; $c <= $this->lastCol; $c++) {
            $s .= ' ' . mb_strtolower($this->getCellValue($c, $row), 'UTF-8');
        }
        return $s;
    }

    /**
     * Tìm ô giá trị bên cạnh nhãn. $excludePatterns: bỏ qua ô chứa tất cả chuỗi này.
     */
    protected function findValueCell(
        array $labelPatterns,
        int $valueColOffset = 1,
        int $rowStart = 1,
        int $rowEnd = self::ROW_END_HEADER,
        int $colStart = 1,
        int $colEnd = 12,
        array $excludePatterns = []
    ): ?array {
        for ($r = $rowStart; $r <= $rowEnd; $r++) {
            for ($c = $colStart; $c <= $colEnd; $c++) {
                $val = $this->getCellValue($c, $r);
                if ($val === '') continue;
                $lower = mb_strtolower($val, 'UTF-8');
                if (!empty($excludePatterns)) {
                    $exclude = true;
                    foreach ($excludePatterns as $ex) {
                        if (!str_contains($lower, $ex)) { $exclude = false; break; }
                    }
                    if ($exclude) continue;
                }
                foreach ($labelPatterns as $p) {
                    if (str_contains($lower, $p) || $lower === $p) {
                        $valueCol = $c + $valueColOffset;
                        return [Coordinate::stringFromColumnIndex($valueCol) . $r, $r];
                    }
                }
            }
        }
        return null;
    }

    protected function setField(
        array $labelPatterns,
        string $value,
        int $valueColOffset = 1,
        int $rowStart = 1,
        int $rowEnd = self::ROW_END_HEADER,
        int $colStart = 1,
        int $colEnd = 12,
        array $excludePatterns = []
    ): void {
        $cell = $this->findValueCell($labelPatterns, $valueColOffset, $rowStart, $rowEnd, $colStart, $colEnd, $excludePatterns);
        if ($cell !== null) {
            $this->sheet->setCellValue($cell[0], $value);
        }
    }

    /**
     * Điền field dạng plain text và bỏ hyperlink style (nếu template có sẵn).
     */
    protected function setPlainTextField(
        array $labelPatterns,
        string $value,
        int $valueColOffset = 1,
        int $rowStart = 1,
        int $rowEnd = self::ROW_END_HEADER,
        int $colStart = 1,
        int $colEnd = 12,
        array $excludePatterns = []
    ): void {
        $cell = $this->findValueCell($labelPatterns, $valueColOffset, $rowStart, $rowEnd, $colStart, $colEnd, $excludePatterns);
        if ($cell === null) {
            return;
        }
        $addr = $cell[0];
        $this->sheet->setCellValueExplicit($addr, $value, \PhpOffice\PhpSpreadsheet\Cell\DataType::TYPE_STRING);
        // Xóa hẳn hyperlink của ô để tránh tạo relationship rỗng gây lỗi save XLSX.
        $this->sheet->setHyperlink($addr, null);
        $font = $this->sheet->getStyle($addr)->getFont();
        $font->setName('Times New Roman');
        $font->setSize(12);
        $font->setBold(false);
        $font->setItalic(false);
        $font->setUnderline(\PhpOffice\PhpSpreadsheet\Style\Font::UNDERLINE_NONE);
        $font->getColor()->setARGB('FF000000');
    }

    /**
     * Tìm ô VALUE cho summary rows, xử lý merged cells.
     * Nếu label cell nằm trong merge A:F thì value cell là col ngay sau merge.
     */
    protected function findSummaryValueAddr(int $labelCol, int $row): string
    {
        $valueCol = $labelCol + 1;
        foreach ($this->sheet->getMergeCells() as $range) {
            $bounds = Coordinate::getRangeBoundaries($range);
            $rMin   = (int) $bounds[0][1];
            $rMax   = (int) $bounds[1][1];
            if ($rMin > $row || $rMax < $row) continue;
            $cMin = Coordinate::columnIndexFromString($bounds[0][0]);
            $cMax = Coordinate::columnIndexFromString($bounds[1][0]);
            if ($labelCol >= $cMin && $labelCol <= $cMax) {
                $valueCol = $cMax + 1;
                break;
            }
        }
        return Coordinate::stringFromColumnIndex($valueCol) . $row;
    }

    // ──────────────────────────────────────────────────────────────
    // Section detection & routing
    // ──────────────────────────────────────────────────────────────

    /**
     * Parse cấu trúc các section từ template.
     * Mỗi section: type, sub_name, title_row, header_row, data_start, tienhang_row, vat_row, total_col, cols.
     * Oligo có thể có nhiều sub-section (oli_0, oli_1, ...) mỗi cái tương ứng 1 loại (Premium, Taqman, ...).
     */
    protected function parseTemplateSections(): array
    {
        $sections   = [];
        $limit      = min($this->lastRow, 80);
        $oligoIndex = 0;

        for ($r = 1; $r <= $limit; $r++) {
            $rowText = mb_strtolower($this->getRowText($r), 'UTF-8');

            foreach (self::SECTION_KEYWORDS as $type => $keywords) {
                // Non-oli: chỉ 1 section; Oli: cho phép nhiều sub-section
                if ($type !== 'oli' && isset($sections[$type])) continue;

                $found = false;
                foreach ($keywords as $kw) {
                    if (str_contains($rowText, $kw)) { $found = true; break; }
                }
                if (!$found) continue;

                // Tìm header row (có "stt" và "tên") trong 5 dòng tiếp theo
                $headerRow = null;
                for ($rr = $r; $rr <= min($r + 5, $this->lastRow); $rr++) {
                    $rt = mb_strtolower($this->getRowText($rr), 'UTF-8');
                    if (str_contains($rt, 'stt') && str_contains($rt, 'tên')) {
                        $headerRow = $rr;
                        break;
                    }
                }
                if ($headerRow === null) continue;

                // Tìm các dòng tổng kết trong section (col A không phải số STT):
                // ưu tiên "Tiền hàng"/"Tổng cộng", sau đó "VAT", và dùng "Thành tiền" như fallback.
                $tienhangRow = null;
                $vatRow      = null;
                for ($rr = $headerRow + 1; $rr <= min($headerRow + 60, $this->lastRow); $rr++) {
                    $a = mb_strtolower($this->getCellValue(1, $rr), 'UTF-8');
                    // Bỏ qua dòng data (col A là số thứ tự)
                    if (trim($a) !== '' && is_numeric(trim($a)) && (int) trim($a) >= 1) continue;
                    if ($tienhangRow === null && (str_contains($a, 'tiền hàng') || str_contains($a, 'tổng cộng') || str_contains($a, 'tong cong'))) {
                        $tienhangRow = $rr;
                        continue;
                    }
                    // Fallback cho template cũ/chỉnh tay: nếu chưa thấy Tiền hàng/Tổng cộng thì tạm lấy dòng "Thành tiền".
                    if ($tienhangRow === null && str_contains($a, 'thành tiền')) {
                        $tienhangRow = $rr;
                        continue;
                    }
                    if ($tienhangRow !== null && $vatRow === null && str_contains($a, 'vat')) {
                        $vatRow = $rr;
                        continue;
                    }
                    if ($vatRow !== null && $rr > $vatRow + 3) break;
                }

                $cols = $this->detectProductColumns($headerRow);

                // Extract sub-name từ title row (dùng để match product → section cho Oligo)
                $subName = '';
                if ($type === 'oli') {
                    for ($c = 1; $c <= 5; $c++) {
                        $titleVal = trim((string) $this->getCellValue($c, $r));
                        if ($titleVal !== '') {
                            // "1. Oligo/Primer: Premium Oligo" → sub_name = "Premium Oligo"
                            if (preg_match('/:\s*(.+)$/u', $titleVal, $mm)) {
                                $subName = trim($mm[1]);
                            } elseif (preg_match('/^\d+\.\s*\S+[\/\s]\S+\s+(.+)$/u', $titleVal, $mm)) {
                                $subName = trim($mm[1]);
                            }
                            break;
                        }
                    }
                    $sectionKey = 'oli_' . $oligoIndex;
                    $oligoIndex++;
                } else {
                    $sectionKey = $type;
                }

                $sections[$sectionKey] = [
                    'type'         => $type,
                    'sub_name'     => $subName,
                    'title_row'    => $r,
                    'header_row'   => $headerRow,
                    'data_start'   => $headerRow + 1,
                    'tienhang_row' => $tienhangRow,
                    'vat_row'      => $vatRow,
                    'total_col'    => $cols['total'] ?? 7,
                    'cols'         => $cols,
                ];
            }
        }

        return $sections;
    }

    /**
     * Nếu đơn có đủ Premium/Long/HiOD nhưng template chỉ có 1-2 bảng Oligo dạng chuẩn (có Normalization),
     * tự nhân bản thêm block Oligo chuẩn để có đủ chỗ tách 3 bảng.
     */
    protected function ensureBaseOligoSectionsCapacity(array &$sections, array $products): void
    {
        $needBase = [];
        $hasThreeBase = false;
        $hasGspga = false;
        foreach ($products as $p) {
            if (($p['product_type'] ?? '') !== 'oli') {
                continue;
            }
            $st = mb_strtolower(trim((string) ($p['oligo_subtype'] ?? '')), 'UTF-8');
            if (in_array($st, ['premium', 'long', 'hiod'], true)) {
                $needBase[$st] = true;
            }
            if ($st === 'gspga' || $st === 'osp') {
                $hasGspga = true;
            }
        }
        $hasThreeBase = isset($needBase['premium'], $needBase['long'], $needBase['hiod']);
        if ($hasThreeBase && $hasGspga) {
            // Giữ OSP riêng khi đã cần tách 3 bảng Premium/Long/HiOD.
            $needBase['gspga'] = true;
        }
        if (count($needBase) <= 1) {
            return;
        }

        $baseKeys = [];
        foreach ($sections as $k => $s) {
            if (($s['type'] ?? '') !== 'oli') {
                continue;
            }
            $cols = $s['cols'] ?? [];
            if (isset($cols['normalization']) && !isset($cols['modifier'])) {
                $baseKeys[] = $k;
            }
        }

        while (count($baseKeys) < count($needBase)) {
            $sourceKey = end($baseKeys);
            if ($sourceKey === false || !isset($sections[$sourceKey])) {
                break;
            }
            $src = $sections[$sourceKey];
            $srcStart = (int) ($src['title_row'] ?? 0);
            $srcEnd = (int) ($src['vat_row'] ?? $src['tienhang_row'] ?? 0);
            if ($srcStart <= 0 || $srcEnd < $srcStart) {
                break;
            }
            $rowCount = $srcEnd - $srcStart + 1;
            $insertAt = $srcEnd + 1;

            $mergeOffsets = [];
            foreach ($this->sheet->getMergeCells() as $range) {
                $bounds = Coordinate::getRangeBoundaries((string) $range);
                $rMin = (int) $bounds[0][1];
                $rMax = (int) $bounds[1][1];
                if ($rMin >= $srcStart && $rMax <= $srcEnd) {
                    $mergeOffsets[] = [
                        'c1' => Coordinate::columnIndexFromString($bounds[0][0]),
                        'r1' => $rMin - $srcStart,
                        'c2' => Coordinate::columnIndexFromString($bounds[1][0]),
                        'r2' => $rMax - $srcStart,
                    ];
                }
            }
            $rowHeights = [];
            for ($r = $srcStart; $r <= $srcEnd; $r++) {
                $rowHeights[$r - $srcStart] = $this->sheet->getRowDimension($r)->getRowHeight();
            }

            $this->sheet->insertNewRowBefore($insertAt, $rowCount);
            $this->lastRow += $rowCount;

            foreach ($sections as &$s) {
                foreach (['title_row', 'header_row', 'data_start', 'tienhang_row', 'vat_row'] as $rk) {
                    if (isset($s[$rk]) && $s[$rk] !== null && (int) $s[$rk] >= $insertAt) {
                        $s[$rk] += $rowCount;
                    }
                }
            }
            unset($s);

            for ($i = 0; $i < $rowCount; $i++) {
                $from = $srcStart + $i;
                $to = $insertAt + $i;
                $fromA = 'A' . $from;
                $toA = 'A' . $to;
                $fromZ = Coordinate::stringFromColumnIndex($this->lastCol) . $from;
                $toZ = Coordinate::stringFromColumnIndex($this->lastCol) . $to;

                $this->sheet->fromArray($this->sheet->rangeToArray($fromA . ':' . $fromZ, null, true, true, false)[0], null, $toA);
                $this->sheet->duplicateStyle($this->sheet->getStyle($fromA . ':' . $fromZ), $toA . ':' . $toZ);
                $this->sheet->getRowDimension($to)->setRowHeight($rowHeights[$i] ?? -1);
            }

            foreach ($mergeOffsets as $m) {
                $newRange = Coordinate::stringFromColumnIndex($m['c1']) . ($insertAt + $m['r1'])
                    . ':' . Coordinate::stringFromColumnIndex($m['c2']) . ($insertAt + $m['r2']);
                try {
                    $this->sheet->mergeCells($newRange);
                } catch (\Throwable $e) {
                }
            }

            $newKey = 'oli_extra_' . count($baseKeys);
            $newSection = $src;
            $delta = $insertAt - $srcStart;
            foreach (['title_row', 'header_row', 'data_start', 'tienhang_row', 'vat_row'] as $rk) {
                if (isset($newSection[$rk]) && $newSection[$rk] !== null) {
                    $newSection[$rk] += $delta;
                }
            }
            $newSection['sub_name'] = '';
            $sections[$newKey] = $newSection;
            $baseKeys[] = $newKey;
        }
    }

    /**
     * Chỉ Taqman probe: tiêu đề cột là "Lượng giao hàng"; các bảng Oligo khác (có cột modifier): "OD".
     */
    protected function isTaqmanProbeSubSection(string $subName): bool
    {
        $n = mb_strtolower($subName, 'UTF-8');

        return str_contains($n, 'taqman');
    }

    /**
     * Ghi đè nhãn cột OD / Lượng giao hàng ở dòng header từng sub-section Oligo theo tên section trong template.
     */
    protected function applyOligoOdColumnHeaderLabels(array $sections): void
    {
        foreach ($sections as $section) {
            if (($section['type'] ?? '') !== 'oli') {
                continue;
            }
            $headerRow = (int) ($section['header_row'] ?? 0);
            $cols = $section['cols'] ?? [];
            if ($headerRow < 1 || ! isset($cols['od'])) {
                continue;
            }
            $subName = (string) ($section['sub_name'] ?? '');
            $label = $this->isTaqmanProbeSubSection($subName) ? 'Lượng giao hàng' : 'OD';
            $addr = Coordinate::stringFromColumnIndex((int) $cols['od']) . $headerRow;
            $this->sheet->setCellValue($addr, $label);
        }
    }

    /**
     * Nhóm products theo section type.
     * - Oligo (type='oli'): match từng product vào oli_N sub-section theo tên gần nhất.
     * - Các loại khác: gán trực tiếp theo type key, fallback sang equipment/bio.
     */
    protected function groupProductsBySection(array $products, array $sections): array
    {
        $grouped = [];

        // Thu thập tất cả oli sub-section: key → sub_name_lower
        $oliSectionKeys = [];
        foreach ($sections as $key => $section) {
            if (($section['type'] ?? '') === 'oli') {
                $oliSectionKeys[$key] = mb_strtolower(trim($section['sub_name'] ?? ''), 'UTF-8');
            }
        }
        $firstOliKey = array_key_first($oliSectionKeys) ?: null;

        // Phân loại section Oligo theo sub_name để route chính xác theo subtype.
        $oliSubtypeSections = [];
        $oliKeyByRow = [];
        foreach ($sections as $k => $section) {
            if (($section['type'] ?? '') !== 'oli') {
                continue;
            }
            $oliKeyByRow[(int) ($section['header_row'] ?? 0)] = $k;
            $sub = mb_strtolower(trim((string) ($section['sub_name'] ?? '')), 'UTF-8');
            if ($sub === '') {
                continue;
            }
            if (!isset($oliSubtypeSections['premium']) && str_contains($sub, 'premium')) {
                $oliSubtypeSections['premium'] = $k;
            }
            if (!isset($oliSubtypeSections['probe']) && (str_contains($sub, 'taqman') || str_contains($sub, 'probe'))) {
                $oliSubtypeSections['probe'] = $k;
            }
            if (!isset($oliSubtypeSections['endo_exo']) && str_contains($sub, 'endo')) {
                $oliSubtypeSections['endo_exo'] = $k;
            }
            if (!isset($oliSubtypeSections['single_fluor']) && (str_contains($sub, 'single') || str_contains($sub, 'flourescene') || str_contains($sub, 'fluorescence'))) {
                $oliSubtypeSections['single_fluor'] = $k;
            }
            if (!isset($oliSubtypeSections['gspga']) && (str_contains($sub, 'screening') || str_contains($sub, 'plate'))) {
                $oliSubtypeSections['gspga'] = $k;
            }
        }
        ksort($oliKeyByRow);
        $oliKeysTopDown = array_values($oliKeyByRow);

        $baseSubtypeNeeded = [];
        foreach ($products as $p) {
            if (($p['product_type'] ?? '') !== 'oli') {
                continue;
            }
            $st = mb_strtolower(trim((string) ($p['oligo_subtype'] ?? '')), 'UTF-8');
            if (in_array($st, ['premium', 'long', 'hiod'], true)) {
                $baseSubtypeNeeded[$st] = true;
            }
        }
        $reserveThreeBaseTables = count($baseSubtypeNeeded) >= 3;

        // Premium/Long/HiOD cần tách thành 3 bảng.
        $explicitNonBase = [];
        $explicitTypes = ['probe', 'endo_exo', 'single_fluor'];
        if (!$reserveThreeBaseTables) {
            $explicitTypes[] = 'gspga';
        }
        foreach ($explicitTypes as $sx) {
            if (isset($oliSubtypeSections[$sx])) {
                $explicitNonBase[] = $oliSubtypeSections[$sx];
            }
        }
        $baseAssignableKeys = array_values(array_filter($oliKeysTopDown, fn ($k) => !in_array($k, $explicitNonBase, true)));
        if ($baseAssignableKeys === []) {
            $baseAssignableKeys = $oliKeysTopDown;
        }
        $baseSubtypeToSection = [];
        if (isset($oliSubtypeSections['premium'])) {
            $baseSubtypeToSection['premium'] = $oliSubtypeSections['premium'];
        }
        $baseSubtypeAssignOrder = ['long', 'hiod'];
        if ($reserveThreeBaseTables) {
            $baseSubtypeAssignOrder[] = 'gspga';
        }
        $nextBaseIdx = 0;
        foreach ($baseSubtypeAssignOrder as $st) {
            if (isset($baseSubtypeToSection[$st])) {
                continue;
            }
            while ($nextBaseIdx < count($baseAssignableKeys) && in_array($baseAssignableKeys[$nextBaseIdx], $baseSubtypeToSection, true)) {
                $nextBaseIdx++;
            }
            if ($nextBaseIdx < count($baseAssignableKeys)) {
                $baseSubtypeToSection[$st] = $baseAssignableKeys[$nextBaseIdx];
                $nextBaseIdx++;
            }
        }
        $oliSectionKeyList = array_keys($oliSectionKeys);
        $customOliNameToSection = [];
        $nextCustomOliIdx = 0;

        foreach ($products as $p) {
            $type = $p['product_type'] ?? 'equipment';

            if ($type === 'oli') {
                if (empty($oliSectionKeys)) {
                    continue; // Template không có Oligo section
                }
                $productName = mb_strtolower(trim($p['name'] ?? ''), 'UTF-8');
                $subtype = mb_strtolower(trim((string) ($p['oligo_subtype'] ?? '')), 'UTF-8');
                $subtype = match ($subtype) {
                    'single_fluor', 'single fluor', 'single-fluor' => 'single_fluor',
                    'endo-exo', 'endo exo' => 'endo_exo',
                    'osp' => 'gspga',
                    default => $subtype,
                };

                if ($subtype !== '') {
                    if (isset($oliSubtypeSections[$subtype]) && !($reserveThreeBaseTables && $subtype === 'gspga')) {
                        $grouped[$oliSubtypeSections[$subtype]][] = $p;
                        continue;
                    }
                    if (isset($baseSubtypeToSection[$subtype])) {
                        $grouped[$baseSubtypeToSection[$subtype]][] = $p;
                        continue;
                    }
                }

                $bestKey   = $firstOliKey;
                $bestScore = -1;

                foreach ($oliSectionKeys as $key => $subName) {
                    if ($subName === '') continue;
                    $score = 0;
                    if ($productName === $subName) {
                        $score = 100;
                    } elseif (str_contains($subName, $productName) || str_contains($productName, $subName)) {
                        $score = 50;
                    } else {
                        foreach (preg_split('/[\s\W]+/u', $productName, -1, PREG_SPLIT_NO_EMPTY) as $w) {
                            if (mb_strlen($w, 'UTF-8') > 2 && str_contains($subName, mb_strtolower($w, 'UTF-8'))) {
                                $score += 10;
                            }
                        }
                    }
                    if ($score > $bestScore) {
                        $bestScore = $score;
                        $bestKey   = $key;
                    }
                }
                // Không match được sub-section theo tên template (vd: Long/Hiod không có sẵn trong template)
                // -> phân bổ ổn định vào các section Oligo còn lại theo tên sản phẩm, tránh dồn tất cả vào Premium.
                if ($bestScore <= 0 && $productName !== '' && !empty($oliSectionKeyList)) {
                    if (isset($customOliNameToSection[$productName])) {
                        $bestKey = $customOliNameToSection[$productName];
                    } else {
                        $bestKey = $oliSectionKeyList[$nextCustomOliIdx % count($oliSectionKeyList)];
                        $customOliNameToSection[$productName] = $bestKey;
                        $nextCustomOliIdx++;
                    }
                }
                $grouped[$bestKey][] = $p;

            } elseif (!isset($sections[$type])) {
                $fallback = isset($sections['equipment']) ? 'equipment'
                    : (isset($sections['bio']) ? 'bio' : array_key_first($sections));
                if ($fallback !== null) {
                    $grouped[$fallback][] = $p;
                }
            } else {
                $grouped[$type][] = $p;
            }
        }
        return $grouped;
    }

    /**
     * Xóa data rows trong một section (giữ nguyên header, tienhang, vat).
     * Unmerge các ô trong vùng data trước khi xóa để khi ghi lại có thể merge đúng (tên, hãng, ...).
     */
    protected function clearSectionData(array $section): void
    {
        $dataStart = $section['data_start'];
        $dataEnd   = $section['tienhang_row'] !== null
            ? $section['tienhang_row'] - 1
            : $dataStart + 30;

        // Unmerge mọi vùng merge trùng với vùng data (để khi ghi lại merge ô tên/hãng đúng)
        $toUnmerge = [];
        foreach ($this->sheet->getMergeCells() as $mergeRange) {
            $bounds = Coordinate::getRangeBoundaries($mergeRange);
            $rMin = (int) $bounds[0][1];
            $rMax = (int) $bounds[1][1];
            if (!($rMax < $dataStart || $rMin > $dataEnd)) {
                $toUnmerge[] = $mergeRange;
            }
        }
        foreach ($toUnmerge as $mergeRange) {
            try {
                $this->sheet->unmergeCells($mergeRange);
            } catch (\Throwable $e) {
            }
        }

        for ($r = $dataStart; $r <= $dataEnd; $r++) {
            for ($c = 1; $c <= $this->lastCol; $c++) {
                $this->sheet->setCellValue(Coordinate::stringFromColumnIndex($c) . $r, null);
            }
        }
    }

    /**
     * Xóa nhiều dòng an toàn: unmerge các vùng giao cắt trước khi removeRow để tránh file Excel bị lỗi cấu trúc.
     */
    protected function removeRowsSafely(int $startRow, int $rowCount): void
    {
        if ($rowCount <= 0) {
            return;
        }

        $endRow = $startRow + $rowCount - 1;
        $toUnmerge = [];
        foreach ($this->sheet->getMergeCells() as $mergeRange) {
            $bounds = Coordinate::getRangeBoundaries($mergeRange);
            $rMin = (int) $bounds[0][1];
            $rMax = (int) $bounds[1][1];
            if (!($rMax < $startRow || $rMin > $endRow)) {
                $toUnmerge[] = (string) $mergeRange;
            }
        }
        foreach ($toUnmerge as $range) {
            try {
                $this->sheet->unmergeCells($range);
            } catch (\Throwable $e) {
            }
        }

        $this->sheet->removeRow($startRow, $rowCount);
    }

    /**
     * Lấy dòng kết thúc thực tế của section, tính cả dòng "Thành tiền" ngay sau VAT (nếu có).
     */
    protected function getSectionEndRow(array $section): int
    {
        $endRow = (int) ($section['vat_row'] ?? $section['tienhang_row'] ?? $section['header_row'] ?? 0);
        if ($endRow <= 0) {
            return 0;
        }
        for ($rr = $endRow + 1; $rr <= min($endRow + 2, $this->lastRow); $rr++) {
            $label = mb_strtolower(trim((string) $this->getCellValue(1, $rr)), 'UTF-8');
            if ($label !== '' && str_contains($label, 'thành tiền')) {
                $endRow = $rr;
                break;
            }
        }
        return $endRow;
    }

    /**
     * Khi không có dữ liệu Dịch vụ, xóa dòng ghi chú "Thời gian giao hàng...".
     */
    protected function removeServiceDeliveryTimeNoteIfNeeded(array &$sections, array $grouped): void
    {
        $serviceNeeded = $this->countNeededRowsForSection('ser', $grouped['ser'] ?? []);
        if ($serviceNeeded > 0) {
            return;
        }

        $limit = min($this->lastRow, 150);
        for ($r = 1; $r <= $limit; $r++) {
            $rowText = mb_strtolower($this->getRowText($r), 'UTF-8');
            if (!str_contains($rowText, 'thời gian giao hàng') && !str_contains($rowText, 'thoi gian giao hang')) {
                continue;
            }

            $this->removeRowsSafely($r, 1);
            $this->lastRow = max(0, $this->lastRow - 1);

            foreach ($sections as &$section) {
                if (($section['title_row'] ?? 0) > $r) {
                    $section['title_row']--;
                }
                if (($section['header_row'] ?? 0) > $r) {
                    $section['header_row']--;
                }
                if (($section['data_start'] ?? 0) > $r) {
                    $section['data_start']--;
                }
                if (($section['tienhang_row'] ?? 0) > $r) {
                    $section['tienhang_row']--;
                }
                if (($section['vat_row'] ?? 0) > $r) {
                    $section['vat_row']--;
                }
            }
            unset($section);
            break;
        }
    }

    /**
     * Dọn các dòng trống ngay trước section đầu tiên sau khi đã xóa các section rỗng.
     */
    protected function compactBlankRowsBeforeFirstSection(array &$sections): void
    {
        if (empty($sections)) {
            return;
        }

        $firstTitleRow = null;
        foreach ($sections as $section) {
            $titleRow = (int) ($section['title_row'] ?? 0);
            if ($titleRow <= 0) {
                continue;
            }
            if ($firstTitleRow === null || $titleRow < $firstTitleRow) {
                $firstTitleRow = $titleRow;
            }
        }
        if ($firstTitleRow === null) {
            return;
        }

        while ($firstTitleRow > 1) {
            $rowAbove = $firstTitleRow - 1;
            $rowText = trim($this->getRowText($rowAbove));
            if ($rowText !== '') {
                break;
            }

            $this->removeRowsSafely($rowAbove, 1);
            $this->lastRow = max(0, $this->lastRow - 1);
            $firstTitleRow--;

            foreach ($sections as &$section) {
                if (($section['title_row'] ?? 0) > $rowAbove) {
                    $section['title_row']--;
                }
                if (($section['header_row'] ?? 0) > $rowAbove) {
                    $section['header_row']--;
                }
                if (($section['data_start'] ?? 0) > $rowAbove) {
                    $section['data_start']--;
                }
                if (($section['tienhang_row'] ?? 0) > $rowAbove) {
                    $section['tienhang_row']--;
                }
                if (($section['vat_row'] ?? 0) > $rowAbove) {
                    $section['vat_row']--;
                }
            }
            unset($section);
        }
    }

    /**
     * Dọn các dòng trống giữa các section còn dữ liệu để các bảng không bị cách quá xa.
     */
    protected function compactBlankRowsBetweenSections(array &$sections): void
    {
        if (count($sections) < 2) {
            return;
        }

        $keysTopDown = array_keys($sections);
        usort($keysTopDown, fn ($a, $b) => ($sections[$a]['title_row'] ?? 0) <=> ($sections[$b]['title_row'] ?? 0));

        for ($i = 0; $i < count($keysTopDown) - 1; $i++) {
            $currKey = $keysTopDown[$i];
            $nextKey = $keysTopDown[$i + 1];
            if (!isset($sections[$currKey], $sections[$nextKey])) {
                continue;
            }

            $currEnd = $this->getSectionEndRow($sections[$currKey]);
            $nextTitle = (int) ($sections[$nextKey]['title_row'] ?? 0);
            if ($currEnd <= 0 || $nextTitle <= 0) {
                continue;
            }

            // Giữ đúng 1 dòng trắng ngăn cách giữa 2 section.
            while (($nextTitle - $currEnd) > 2) {
                $rowToCheck = $currEnd + 1;
                $rowText = trim($this->getRowText($rowToCheck));
                if ($rowText !== '') {
                    break;
                }

                $this->removeRowsSafely($rowToCheck, 1);
                $this->lastRow = max(0, $this->lastRow - 1);
                $nextTitle--;

                foreach ($sections as &$section) {
                    if (($section['title_row'] ?? 0) > $rowToCheck) {
                        $section['title_row']--;
                    }
                    if (($section['header_row'] ?? 0) > $rowToCheck) {
                        $section['header_row']--;
                    }
                    if (($section['data_start'] ?? 0) > $rowToCheck) {
                        $section['data_start']--;
                    }
                    if (($section['tienhang_row'] ?? 0) > $rowToCheck) {
                        $section['tienhang_row']--;
                    }
                    if (($section['vat_row'] ?? 0) > $rowToCheck) {
                        $section['vat_row']--;
                    }
                }
                unset($section);

                $currEnd = $this->getSectionEndRow($sections[$currKey]);
            }
        }
    }

    /**
     * Đánh lại số thứ tự tiêu đề section theo vị trí thực tế còn lại trên sheet (1, 2, 3...).
     */
    protected function renumberSectionTitles(array $sections): void
    {
        if (empty($sections)) {
            return;
        }

        $typesTopDown = array_keys($sections);
        usort($typesTopDown, fn ($a, $b) => $sections[$a]['title_row'] <=> $sections[$b]['title_row']);

        $order = 1;
        foreach ($typesTopDown as $type) {
            $titleRow = (int) ($sections[$type]['title_row'] ?? 0);
            if ($titleRow <= 0) {
                continue;
            }

            $keywords = self::SECTION_KEYWORDS[$sections[$type]['type'] ?? $type] ?? [];
            if (empty($keywords)) {
                continue;
            }

            for ($c = 1; $c <= 5; $c++) {
                $cellAddr = Coordinate::stringFromColumnIndex($c) . $titleRow;
                $val = trim((string) $this->sheet->getCell($cellAddr)->getCalculatedValue());
                if ($val === '') {
                    continue;
                }

                $valLower = mb_strtolower($val, 'UTF-8');
                $matched = false;
                foreach ($keywords as $kw) {
                    if (str_contains($valLower, $kw)) {
                        $matched = true;
                        break;
                    }
                }
                if (!$matched) {
                    continue;
                }

                // Xóa số thứ tự cũ (nếu có) rồi thêm số mới để tránh "1. 1. Oligo/..."
                $stripped = preg_replace('/^\s*\d+\s*[.)\-]?\s*/u', '', $val, 1);
                $newVal = $order . '. ' . ltrim($stripped ?? $val);
                $this->sheet->setCellValue($cellAddr, $newVal);
                break;
            }

            $order++;
        }
    }

    /**
     * Đặt dòng tiêu đề section thành "X. Nhóm: Tên sản phẩm" (vd: 2. Dịch vụ: Chứng dương G-Block).
     */
    protected function setSectionTitleWithProductName(int $titleRow, string $productName, string $sectionType): void
    {
        $keywords = self::SECTION_KEYWORDS[$sectionType] ?? [];
        if ($keywords === []) {
            return;
        }
        for ($c = 1; $c <= 5; $c++) {
            $val = trim((string) $this->getCellValue($c, $titleRow));
            if ($val === '') {
                continue;
            }
            $valLower = mb_strtolower($val, 'UTF-8');
            $matched  = false;
            foreach ($keywords as $kw) {
                if (str_contains($valLower, $kw)) {
                    $matched = true;
                    break;
                }
            }
            if (!$matched) {
                continue;
            }
            $base = $val;
            $colonSpace = ': ';
            if (mb_strpos($val, $colonSpace) !== false) {
                $pos = mb_strrpos($val, $colonSpace);
                $base = trim(mb_substr($val, 0, $pos));
            }
            $base = rtrim($base, " \t:");
            $newVal = $base . ': ' . $productName;
            $this->sheet->setCellValue(Coordinate::stringFromColumnIndex($c) . $titleRow, $newVal);
            return;
        }
    }

    /**
     * Bỏ merge các range trùng với $range rồi merge $range (tránh lỗi khi ô đã merge).
     */
    protected function unmergeRangeIfExists(string $range): void
    {
        $merges = $this->sheet->getMergeCells();
        $toUnmerge = [];
        $bounds = Coordinate::getRangeBoundaries($range);
        $r1 = (int) $bounds[0][1];
        $r2 = (int) $bounds[1][1];
        $c1 = Coordinate::columnIndexFromString($bounds[0][0]);
        $c2 = Coordinate::columnIndexFromString($bounds[1][0]);
        foreach ($merges as $m) {
            $b = Coordinate::getRangeBoundaries($m);
            $mr1 = (int) $b[0][1];
            $mr2 = (int) $b[1][1];
            $mc1 = Coordinate::columnIndexFromString($b[0][0]);
            $mc2 = Coordinate::columnIndexFromString($b[1][0]);
            if (!($r2 < $mr1 || $r1 > $mr2 || $c2 < $mc1 || $c1 > $mc2)) {
                $toUnmerge[] = $m;
            }
        }
        foreach ($toUnmerge as $m) {
            try {
                $this->sheet->unmergeCells($m);
            } catch (\Throwable $e) {
            }
        }
    }

    /**
     * Đặt chiều cao hàng tối thiểu (points) nếu hiện tại nhỏ hơn.
     */
    protected function ensureRowHeight(int $row, float $minHeight): void
    {
        $current = $this->sheet->getRowDimension($row)->getRowHeight();
        if ($current === -1 || $current < $minHeight) {
            $this->sheet->getRowDimension($row)->setRowHeight($minHeight);
        }
    }

    /**
     * Chuẩn hóa sequence Oligo: phần modifier (HEX - BHQ1, FAM - BHQ1, ROX - BHQ2, Cy5BHQ2, ...) xuống dòng.
     * Trình tự chính nằm dòng 1, modifier nằm dòng 2 trong cùng ô.
     */
    protected function formatOligoSequenceWithModifierNewline(string $value): string
    {
        if ($value === '') {
            return $value;
        }
        if (str_contains($value, "\n")) {
            return $value;
        }
        // Modifier: HEX/FAM/ROX/Cy5 rồi (tùy chọn dấu -) BHQ1/BHQ2...; có thể dính vào cuối sequence (vd: ...AGAHEX - BHQ1 hoặc ...CATCY5BHQ2)
        $pattern = '/\s*((?:HEX|FAM|ROX|Cy5)\s*[-]?\s*BHQ\d*)\s*$/ui';
        if (preg_match($pattern, $value, $m)) {
            $modifier = trim($m[1]);
            $sequence = trim(preg_replace($pattern, '', $value));
            if (preg_match('/^(HEX|FAM|ROX|Cy5)(BHQ\d*)$/ui', $modifier, $mm)) {
                $modifier = $mm[1] . ' - ' . $mm[2];
            }
            return $sequence . "\n" . $modifier;
        }
        return $value;
    }

    /**
     * Kiểm tra sequence oligo có chứa modifier (HEX - BHQ1, FAM, ROX, Cy5BHQ2, ...) không.
     */
    protected function oligoSequenceHasModifier(string $value): bool
    {
        if (str_contains($value, "\n")) {
            return true;
        }
        return (bool) preg_match('/\s*((?:HEX|FAM|ROX|Cy5)\s*[-]?\s*BHQ\d*)\s*$/ui', $value);
    }

    /**
     * Ghi danh sách sản phẩm vào section.
     * Trả về [subtotal, globalStt sau khi ghi].
     */
    protected function writeSectionProducts(array $section, array $products, int $startStt = 0): array
    {
        $cols     = $section['cols'];
        $subtotal = 0.0;
        $stt      = $startStt;

        if (empty($products) || $cols === null) {
            return [0.0, $stt];
        }

        // Ảnh nằm trong cột "Tên sản phẩm"
        $imageCol = $cols['name'];

        $dataStart = $section['data_start'];
        $rowOffset = 0;
        $brandRows = [];

        foreach ($products as $p) {
            $nameRaw = trim((string) ($p['name'] ?? $p['ten'] ?? ''));
            if ($nameRaw === '') continue;

            // Dòng chi tiết (bảng "Danh sách đã nhập"): có chieu_dai; không merge ô tên. Dòng có chỉ mo_ta (mô tả SP) vẫn merge.
            $isGblockRow = array_key_exists('chieu_dai', $p);
            $isOligoRow = array_key_exists('sequence', $p);
            $quyCach = trim((string) ($p['quy_cach'] ?? $p['spec'] ?? ''));
            $brand  = trim((string) ($p['brand'] ?? $p['hang'] ?? ''));
            $sectionType = $section['type'] ?? null;
            if ($isGblockRow || $isOligoRow || $sectionType === 'equipment') {
                $name = $nameRaw;
            } else {
                if ($quyCach !== '') {
                    $name = $nameRaw;
                } else {
                    [$name, $quyCach] = $this->parseNameAndQuyCach($nameRaw);
                    if ($quyCach === '' && $name === '') $name = $nameRaw;
                }
            }

            $stt++;
            $qty   = (int)   ($p['qty']   ?? 1);
            $price = (float) ($p['price'] ?? 0);
            $total = isset($p['total']) ? (float) $p['total'] : ($qty * $price);
            $subtotal += $total;

            $row = $dataStart + $rowOffset;
            $rowOffset++;

            // Reset bold cho toàn bộ dòng data để tránh kế thừa style template
            $rowRange = 'A' . $row . ':' . Coordinate::stringFromColumnIndex($this->lastCol) . $row;
            $this->sheet->getStyle($rowRange)->getFont()->setBold(false);
            // STT luôn in đậm
            $this->sheet->getStyle(Coordinate::stringFromColumnIndex($cols['stt']) . $row)->getFont()->setBold(true);

            $sequenceFormatted = isset($cols['sequence']) && $isOligoRow
                ? $this->formatOligoSequenceWithModifierNewline(trim((string)($p['sequence'] ?? '')))
                : '';
            $oligoRowHasModifier = $isOligoRow && str_contains($sequenceFormatted, "\n");

            $sttValue = (isset($p['stt']) && $p['stt'] !== '') ? $p['stt'] : $stt;
            $this->sheet->setCellValue(Coordinate::stringFromColumnIndex($cols['stt'])   . $row, $sttValue);
            $nameCol = $cols['name'];
            $nameForCell = $name;
            // Equipment: chỉ dùng tên thuần, tên nằm trên, hình nằm dưới
            // Bio: giữ cột Mô tả riêng (C+D merge)
            $isEquipmentRow = ($sectionType === 'equipment') && !$isGblockRow && !$isOligoRow;
            if ($sectionType === 'bio' && !$isGblockRow && !$isOligoRow && !isset($cols['mo_ta'])) {
                $moTaVal = trim((string)($p['mo_ta'] ?? ''));
                if ($moTaVal !== '') {
                    $nameForCell = $name . "\n" . $moTaVal;
                }
            }
            $this->sheet->setCellValue(Coordinate::stringFromColumnIndex($nameCol) . $row, $nameForCell);
            if (($sectionType === 'bio' || $sectionType === 'equipment') && !$isGblockRow && !$isOligoRow) {
                $nameCell = Coordinate::stringFromColumnIndex($nameCol) . $row;
                if (!isset($cols['mo_ta']) && $nameCol < $this->lastCol) {
                    $mergeRange = $nameCell . ':' . Coordinate::stringFromColumnIndex($nameCol + 1) . $row;
                    $this->unmergeRangeIfExists($mergeRange);
                    $this->sheet->mergeCells($mergeRange);
                }
                $this->sheet->getStyle($nameCell)->getAlignment()
                    ->setWrapText(true)
                    ->setVertical(Alignment::VERTICAL_TOP);
            }
            if (isset($cols['spec']) && $quyCach !== '') {
                $this->sheet->setCellValue(Coordinate::stringFromColumnIndex($cols['spec']) . $row, $quyCach);
            }
            if (isset($cols['mo_ta'])) {
                $moTaCol = $cols['mo_ta'];
                $moTaCell = Coordinate::stringFromColumnIndex($moTaCol) . $row;
                $this->sheet->setCellValue($moTaCell, trim((string)($p['mo_ta'] ?? '')));
                // Merge cột Mô tả (C) với cột bên cạnh (D): G-Block, Dịch vụ, Sinh phẩm, Thiết bị
                if (($isGblockRow || $sectionType === 'ser' || $sectionType === 'bio' || $sectionType === 'equipment') && $moTaCol < $this->lastCol) {
                    $mergeRange = Coordinate::stringFromColumnIndex($moTaCol) . $row . ':' . Coordinate::stringFromColumnIndex($moTaCol + 1) . $row;
                    $this->unmergeRangeIfExists($mergeRange);
                    $this->sheet->mergeCells($mergeRange);
                    $this->sheet->getStyle($moTaCell)->getAlignment()->setWrapText(true);
                }
            }
            if (isset($cols['chieu_dai'])) {
                $this->sheet->setCellValue(Coordinate::stringFromColumnIndex($cols['chieu_dai']) . $row, trim((string)($p['chieu_dai'] ?? '')));
            }
            if (isset($cols['khoi_luong'])) {
                $this->sheet->setCellValue(Coordinate::stringFromColumnIndex($cols['khoi_luong']) . $row, trim((string)($p['khoi_luong'] ?? '')));
            }
            if (isset($cols['dvt'])) {
                $this->sheet->setCellValue(Coordinate::stringFromColumnIndex($cols['dvt']) . $row, trim((string)($p['dvt'] ?? '')));
            }
            if (isset($cols['sequence'])) {
                $sequenceValue = $sequenceFormatted !== '' ? $sequenceFormatted : $this->formatOligoSequenceWithModifierNewline(trim((string)($p['sequence'] ?? '')));
                if ($oligoRowHasModifier && str_contains($sequenceValue, "\n")) {
                    $parts = explode("\n", $sequenceValue, 2);
                    $this->sheet->setCellValue(Coordinate::stringFromColumnIndex($cols['sequence']) . $row, trim($parts[0]));
                    $this->sheet->setCellValue(Coordinate::stringFromColumnIndex($cols['sequence']) . ($row + 1), trim($parts[1] ?? ''));
                } else {
                    $cellAddr = Coordinate::stringFromColumnIndex($cols['sequence']) . $row;
                    $this->sheet->setCellValue($cellAddr, $sequenceValue);
                    $this->sheet->getStyle($cellAddr)->getAlignment()->setWrapText(true);
                }
            }
            if (isset($cols['modifier']) && $isOligoRow) {
                $this->sheet->setCellValue(Coordinate::stringFromColumnIndex($cols['modifier']) . $row, trim((string)($p['modifier'] ?? '')));
            }
            if (isset($cols['od'])) {
                $odVal = trim((string)($p['od'] ?? ''));
                $odCellAddr = Coordinate::stringFromColumnIndex($cols['od']) . $row;
                $this->sheet->setCellValue($odCellAddr, $odVal);
                if (str_contains($odVal, "\n")) {
                    $this->sheet->getStyle($odCellAddr)->getAlignment()->setWrapText(true);
                }
            }
            if (isset($cols['wet_dry'])) {
                $this->sheet->setCellValue(Coordinate::stringFromColumnIndex($cols['wet_dry']) . $row, trim((string)($p['wet_dry'] ?? '')));
            }
            if (isset($cols['normalization'])) {
                $normValue = trim((string)($p['normalization'] ?? ''));
                if (preg_match('/^(Lượng giao hàng:\s*)(.+)$/u', $normValue, $m)) {
                    $normValue = trim($m[1]) . "\n" . trim($m[2]);
                }
                $normCellAddr = Coordinate::stringFromColumnIndex($cols['normalization']) . $row;
                $this->sheet->setCellValue($normCellAddr, $normValue);
                if ($normValue !== '') {
                    $this->sheet->getStyle($normCellAddr)->getAlignment()->setWrapText(true);
                }
            }
            $this->sheet->setCellValue(Coordinate::stringFromColumnIndex($cols['price']) . $row, round($price));
            $this->sheet->setCellValue(Coordinate::stringFromColumnIndex($cols['qty'])   . $row, $qty);
            $this->sheet->setCellValue(Coordinate::stringFromColumnIndex($cols['total']) . $row, round($total));
            if (isset($cols['brand']) && $brand !== '') {
                $this->sheet->setCellValue(Coordinate::stringFromColumnIndex($cols['brand']) . $row, $brand);
                $brandRows[] = ['row' => $row, 'brand' => $brand];
                if ($oligoRowHasModifier) {
                    $brandRows[] = ['row' => $row + 1, 'brand' => $brand];
                }
            }

            // Nhúng ảnh chỉ cho dòng sản phẩm thường (không phải dòng chi tiết gblock/oligo)
            $hasImages = false;
            if (!$isGblockRow && !$isOligoRow) {
                $images = $p['images'] ?? [];
                if (!empty($images)) {
                    $hasImages = true;
                    $this->embedProductImages($images, $imageCol, $row);
                }
            }

            // Chiều cao hàng: có hình → 200; ô tên có xuống dòng hoặc nội dung dài → 49.50; còn lại → 22
            if (!$oligoRowHasModifier) {
                if ($hasImages) {
                    $this->ensureRowHeight($row, self::ROW_HEIGHT_WITH_IMAGE);
                } else {
                    $nameCellContent = (string) $nameForCell;
                    $moTaStr = trim((string)($p['mo_ta'] ?? ''));
                    $seqStr = trim((string)($p['sequence'] ?? ''));
                    $odStr = trim((string)($p['od'] ?? ''));
                    $hasNewline = str_contains($nameCellContent, "\n") || str_contains($moTaStr, "\n") || ($isOligoRow && str_contains($seqStr, "\n"));
                    $isLong = mb_strlen($nameCellContent) > self::WRAP_LENGTH_THRESHOLD
                        || mb_strlen($moTaStr) > self::WRAP_LENGTH_THRESHOLD
                        || ($isOligoRow && mb_strlen($seqStr) > self::WRAP_LENGTH_THRESHOLD);
                    $hasWrap = $hasNewline || $isLong;
                    $this->ensureRowHeight($row, $hasWrap ? self::ROW_HEIGHT_WRAP : self::ROW_HEIGHT_SINGLE);
                    if ($isOligoRow && str_contains($odStr, "\n")) {
                        $this->ensureRowHeight($row, 49.50);
                    }
                }
            }

            // Oligo có modifier: cột Chiều 5'->3' KHÔNG merge (dòng trên = trình tự, dòng dưới = modifier); các cột khác merge 2 hàng
            if ($oligoRowHasModifier) {
                $this->sheet->setCellValue(Coordinate::stringFromColumnIndex($cols['stt']) . ($row + 1), '.');
                $this->sheet->setCellValue(Coordinate::stringFromColumnIndex($cols['name']) . ($row + 1), '.');
                $colsToMerge = ['stt', 'name', 'spec', 'mo_ta', 'chieu_dai', 'khoi_luong', 'dvt', 'od', 'wet_dry', 'normalization', 'price', 'qty', 'total', 'brand'];
                foreach ($colsToMerge as $k) {
                    if (!isset($cols[$k])) {
                        continue;
                    }
                    $colLetter = Coordinate::stringFromColumnIndex($cols[$k]);
                    $mergeRange = $colLetter . $row . ':' . $colLetter . ($row + 1);
                    $this->unmergeRangeIfExists($mergeRange);
                    $this->sheet->mergeCells($mergeRange);
                }
                $this->ensureRowHeight($row, self::ROW_HEIGHT_SINGLE);
                $this->ensureRowHeight($row + 1, self::ROW_HEIGHT_SINGLE);
                $rowOffset++;
            }
        }

        $this->mergeConsecutiveBrandCells($cols, $brandRows);

        return [$subtotal, $stt];
    }

    /**
     * Merge các ô cột Hãng liên tiếp có cùng giá trị (hàng trên và hàng dưới cùng hãng thì merge).
     */
    protected function mergeConsecutiveBrandCells(array $cols, array $brandRows): void
    {
        if (!isset($cols['brand']) || empty($brandRows)) {
            return;
        }
        $colLetter = Coordinate::stringFromColumnIndex($cols['brand']);
        $runStart = null;
        $runEnd = null;
        $runBrand = null;
        foreach ($brandRows as $item) {
            $row = (int) $item['row'];
            $brand = (string) $item['brand'];
            if ($brand === '') {
                if ($runStart !== null && $runEnd !== null && $runEnd >= $runStart + 1) {
                    $mergeRange = $colLetter . $runStart . ':' . $colLetter . $runEnd;
                    $this->unmergeRangeIfExists($mergeRange);
                    $this->sheet->mergeCells($mergeRange);
                }
                $runStart = $runEnd = $runBrand = null;
                continue;
            }
            if ($runBrand === $brand && $runEnd !== null && $row === $runEnd + 1) {
                $runEnd = $row;
            } else {
                if ($runStart !== null && $runEnd !== null && $runEnd >= $runStart + 1) {
                    $mergeRange = $colLetter . $runStart . ':' . $colLetter . $runEnd;
                    $this->unmergeRangeIfExists($mergeRange);
                    $this->sheet->mergeCells($mergeRange);
                }
                $runStart = $row;
                $runEnd = $row;
                $runBrand = $brand;
            }
        }
        if ($runStart !== null && $runEnd !== null && $runEnd >= $runStart + 1) {
            $mergeRange = $colLetter . $runStart . ':' . $colLetter . $runEnd;
            $this->unmergeRangeIfExists($mergeRange);
            $this->sheet->mergeCells($mergeRange);
        }
    }

    /** Chiều cao hàng (points): không xuống dòng */
    private const ROW_HEIGHT_SINGLE = 22;
    /** Chiều cao hàng (points): có nội dung xuống dòng (Chiều 5'->3', Mô tả, Tên sản phẩm) */
    private const ROW_HEIGHT_WRAP = 49.50;
    /** Chiều cao hàng (points): có kèm hình */
    private const ROW_HEIGHT_WITH_IMAGE = 225;
    /** Độ dài tối đa (ký tự) để coi nội dung không xuống dòng; vượt quá thì dùng ROW_HEIGHT_WRAP */
    private const WRAP_LENGTH_THRESHOLD = 50;

    /** Kích thước ảnh (px), khoảng cách giữa các ảnh (px) */
    private const IMAGE_WIDTH_PX = 270;
    private const IMAGE_HEIGHT_PX = 240;
    private const IMAGE_GAP_PX = -40;
    /** Ước lượng chiều rộng ô Tên sản phẩm (px) để canh giữa ảnh ngang — khớp cột B ~411px */
    private const ESTIMATED_NAME_CELL_WIDTH_PX = 410;

    /**
     * Nhúng nhiều ảnh vào ô Excel tại (col, row), xếp hàng ngang, canh giữa ô.
     */
    protected function embedProductImages(array $imagePaths, int $col, int $row): void
    {
        $imagePaths = array_values(array_filter($imagePaths, 'is_string'));
        if (empty($imagePaths)) {
            return;
        }

        $count = count($imagePaths);
        $current = $this->sheet->getRowDimension($row)->getRowHeight();
        if ($current === -1 || $current < self::ROW_HEIGHT_WITH_IMAGE) {
            $this->sheet->getRowDimension($row)->setRowHeight(self::ROW_HEIGHT_WITH_IMAGE);
        }

        $totalWidth = $count * self::IMAGE_WIDTH_PX + ($count - 1) * self::IMAGE_GAP_PX;
        $offsetXFirst = (int) max(0, (self::ESTIMATED_NAME_CELL_WIDTH_PX - $totalWidth) / 2);
        // Chiều dọc: canh trên, đẩy xuống một chút (px từ mép trên ô)
        $offsetY = 50;

        foreach ($imagePaths as $index => $imagePath) {
            if (!file_exists($imagePath)) {
                continue;
            }
            $offsetX = $offsetXFirst + $index * (self::IMAGE_WIDTH_PX + self::IMAGE_GAP_PX);
            $this->embedProductImage($imagePath, $col, $row, $offsetX, $offsetY, 'img_r' . $row . '_' . $index);
        }
    }

    /**
     * Nhúng một ảnh vào ô Excel tại (col, row) với offsetX, offsetY.
     */
    protected function embedProductImage(string $imagePath, int $col, int $row, int $offsetX = 4, int $offsetY = 16, string $name = ''): void
    {
        if (!file_exists($imagePath)) return;

        try {
            $drawing = new Drawing();
            $drawing->setName($name ?: ('img_r' . $row));
            $drawing->setDescription('');
            $drawing->setPath($imagePath);
            $drawing->setCoordinates(Coordinate::stringFromColumnIndex($col) . $row);
            $drawing->setOffsetX($offsetX);
            $drawing->setOffsetY($offsetY);
            $drawing->setWidth(self::IMAGE_WIDTH_PX);
            $drawing->setHeight(self::IMAGE_HEIGHT_PX);
            $drawing->setWorksheet($this->sheet);
        } catch (\Throwable $e) {
            // Bỏ qua lỗi ảnh không hợp lệ
        }
    }

    // ──────────────────────────────────────────────────────────────
    // Public: điền sản phẩm
    // ──────────────────────────────────────────────────────────────

    /**
     * Điền sản phẩm vào các section đúng (dựa theo product_type).
     * Tự động insert rows nếu số lượng vượt quá template.
     */
    public function fillProducts(array $products): self
    {
        // 1. Parse sections TRƯỚC khi thay đổi sheet
        $sections = $this->parseTemplateSections();
        if (empty($sections)) {
            return $this;
        }
        $this->ensureBaseOligoSectionsCapacity($sections, $products);
        $this->applyOligoOdColumnHeaderLabels($sections);

        // 2. Nhóm sản phẩm theo section
        $grouped = $this->groupProductsBySection($products, $sections);
        $this->removeServiceDeliveryTimeNoteIfNeeded($sections, $grouped);

        // 3. Insert rows từ dưới lên (bottom-up) để tránh lệch row
        $typesBottomUp = array_keys($sections);
        usort($typesBottomUp, fn ($a, $b) => $sections[$b]['header_row'] - $sections[$a]['header_row']);

        foreach ($typesBottomUp as $type) {
            if (!isset($sections[$type])) {
                continue;
            }
            $section = &$sections[$type];
            $rawList  = $grouped[$type] ?? [];
            $needed = $this->countNeededRowsForSection($section['type'] ?? $type, $rawList);

            // Section không có dữ liệu: xóa luôn block (title/header/data/tiền hàng/vat) để tránh hiện bảng rỗng.
            if ($needed <= 0) {
                $startRow = (int) ($section['title_row'] ?? $section['header_row']);
                $endRow = $this->getSectionEndRow($section);
                if ($endRow >= $startRow) {
                    $removeCount = $endRow - $startRow + 1;
                    $this->removeRowsSafely($startRow, $removeCount);
                    $this->lastRow = max(0, $this->lastRow - $removeCount);

                    foreach ($sections as $otherType => &$other) {
                        if ($otherType === $type) {
                            continue;
                        }
                        if (($other['title_row'] ?? 0) > $endRow) {
                            $other['title_row'] -= $removeCount;
                        }
                        if (($other['header_row'] ?? 0) > $endRow) {
                            $other['header_row'] -= $removeCount;
                        }
                        if (($other['data_start'] ?? 0) > $endRow) {
                            $other['data_start'] -= $removeCount;
                        }
                        if (($other['tienhang_row'] ?? 0) > $endRow) {
                            $other['tienhang_row'] -= $removeCount;
                        }
                        if (($other['vat_row'] ?? 0) > $endRow) {
                            $other['vat_row'] -= $removeCount;
                        }
                    }
                    unset($other);
                }
                unset($sections[$type]);
                continue;
            }

            if ($section['tienhang_row'] === null) continue;
            $capacity = $section['tienhang_row'] - $section['header_row'] - 1;

            if ($needed > $capacity) {
                $extra    = $needed - $capacity;
                $insertAt = $section['tienhang_row'];

                $this->sheet->insertNewRowBefore($insertAt, $extra);

                // Cập nhật section hiện tại
                $section['tienhang_row'] += $extra;
                if ($section['vat_row'] !== null) $section['vat_row'] += $extra;

                // Cập nhật tất cả sections có rows >= insertAt
                foreach ($sections as $ot => &$other) {
                    if ($ot === $type) continue;
                    if ($other['header_row'] >= $insertAt) {
                        $other['header_row'] += $extra;
                        $other['data_start'] += $extra;
                        if ($other['title_row'] >= $insertAt) $other['title_row'] += $extra;
                        if ($other['tienhang_row'] !== null) $other['tienhang_row'] += $extra;
                        if ($other['vat_row'] !== null)      $other['vat_row']      += $extra;
                    }
                }
                unset($other);

                $this->lastRow += $extra;
            }
        }
        unset($section);
        $this->compactBlankRowsBeforeFirstSection($sections);
        $this->compactBlankRowsBetweenSections($sections);
        $this->renumberSectionTitles($sections);

        // 4. Xóa data cũ từng section
        foreach ($sections as $section) {
            $this->clearSectionData($section);
        }

        // 5. Ghi sản phẩm từ trên xuống (top-down); mỗi section reset STT về 0
        $typesTopDown = array_keys($sections);
        usort($typesTopDown, fn ($a, $b) => $sections[$a]['header_row'] - $sections[$b]['header_row']);

        foreach ($typesTopDown as $type) {
            $section         = $sections[$type];
            $sectionProducts = $grouped[$type] ?? [];

            // Oligo: "Danh sách trình tự đã nhập"; Dịch vụ, Sinh phẩm, Thiết bị: "Danh sách đã nhập" → xuất từng dòng chi tiết
            $actualType = $section['type'] ?? $type;
            $typesWithDetailList = ['oli', 'ser', 'bio', 'equipment'];
            if (in_array($actualType, $typesWithDetailList, true)) {
                $expanded = [];
                if ($actualType === 'oli') {
                    foreach ($sectionProducts as $p) {
                        $items = $p['oligo_sequences'] ?? null;
                        if (is_array($items) && count($items) > 0) {
                            $first = true;
                            foreach ($items as $item) {
                                $row = [
                                    'stt'      => array_key_exists('stt', $item) ? (string)$item['stt'] : null,
                                    'name'     => trim((string)($item['ten'] ?? '')),
                                    'sequence' => trim((string)($item['sequence'] ?? '')),
                                    'od'       => trim((string)($item['od'] ?? '')),
                                    'wet_dry'  => trim((string)($item['wet_dry'] ?? '')),
                                    'normalization' => trim((string)($item['normalization'] ?? '')),
                                    'modifier' => trim((string)($item['modifier'] ?? '')),
                                    'dvt'      => trim((string)($item['dvt'] ?? '')),
                                    'price'    => (float)($item['don_gia'] ?? 0),
                                    'qty'      => (int)($item['sl'] ?? 1),
                                    'total'    => (float)($item['thanh_tien'] ?? 0),
                                ];
                                $row['quy_cach'] = trim((string)($p['quy_cach'] ?? $p['spec'] ?? ''));
                                $row['brand']    = trim((string)($p['brand'] ?? $p['hang'] ?? ''));
                                if ($first) { $row['images'] = $p['images'] ?? []; $first = false; }
                                $expanded[] = $row;
                            }
                        } else {
                            $expanded[] = $p;
                        }
                    }
                } else {
                    foreach ($sectionProducts as $p) {
                        $items = $p['gblock_items'] ?? null;
                        if (is_array($items) && count($items) > 0) {
                            $first = true;
                            foreach ($items as $item) {
                                $price = (float)($item['don_gia'] ?? 0);
                                $qty = (int)($item['sl'] ?? 1);
                                $total = isset($item['thanh_tien']) ? (float)$item['thanh_tien'] : ($price * $qty);
                                $row = [
                                    'name'       => trim((string)($item['ten'] ?? '')),
                                    'mo_ta'      => trim((string)($item['mo_ta'] ?? '')),
                                    'chieu_dai'  => trim((string)($item['chieu_dai'] ?? '')),
                                    'khoi_luong' => trim((string)($item['khoi_luong'] ?? '')),
                                    'dvt'        => trim((string)($item['dvt'] ?? '')),
                                    'price'      => $price,
                                    'qty'        => $qty,
                                    'total'      => $total,
                                ];
                                $row['quy_cach'] = trim((string)($p['quy_cach'] ?? $p['spec'] ?? ''));
                                $row['brand']    = trim((string)($p['brand'] ?? $p['hang'] ?? ''));
                                if ($first) { $row['images'] = $p['images'] ?? []; $first = false; }
                                $expanded[] = $row;
                            }
                        } else {
                            $expanded[] = $p;
                        }
                    }
                }
                $sectionProducts = $expanded;
                // Cập nhật dòng tiêu đề section: "X. Nhóm: Tên sản phẩm" (vd: 1. Oligo/Primer: Oligo - Probe)
                $firstWithDetail = null;
                foreach ($grouped[$type] ?? [] as $p) {
                    $hasDetail = ($actualType === 'oli' && !empty($p['oligo_sequences']) && is_array($p['oligo_sequences']))
                        || (!empty($p['gblock_items']) && is_array($p['gblock_items']));
                    if ($hasDetail) {
                        $firstWithDetail = $p;
                        break;
                    }
                }
                if ($firstWithDetail !== null) {
                    $productName = trim((string)($firstWithDetail['name'] ?? ''));
                    if ($productName !== '') {
                        $this->setSectionTitleWithProductName($section['title_row'], $productName, $actualType);
                    }
                }
            }

            [$subtotal] = $this->writeSectionProducts($section, $sectionProducts, 0);

            // Ghi Tiền hàng + VAT của section (dùng vat_rate thực của sản phẩm)
            if ($section['tienhang_row'] !== null) {
                $col = Coordinate::stringFromColumnIndex($section['total_col']);
                $this->sheet->setCellValue(
                    $col . $section['tienhang_row'],
                    $subtotal > 0 ? round($subtotal) : null
                );
                if ($section['vat_row'] !== null) {
                    // Ưu tiên VAT thực từ dữ liệu sản phẩm của section.
                    // Ví dụ dữ liệu 0% thì phải hiển thị VAT(0%) và tiền VAT = 0.
                    $vatRatePct = null;
                    foreach ($grouped[$type] ?? [] as $sp) {
                        $r = $sp['vat_rate'] ?? null;
                        if ($r !== null && $r >= 0) {
                            $vatRatePct = (float) $r;
                            break;
                        }
                    }
                    // Fallback khi dữ liệu không có vat_rate.
                    if ($vatRatePct === null) {
                        if ($actualType === 'oli') {
                            $vatRatePct = 0.0;
                        } else {
                            $vatRatePct = 8.0;
                        }
                    }
                    $vatDecimal = $vatRatePct / 100;
                    $pricesIncludeVat = false;
                    foreach ($grouped[$type] ?? [] as $sp) {
                        if (!empty($sp['price_includes_vat'])) {
                            $pricesIncludeVat = true;
                            break;
                        }
                    }
                    $sectionVatAmount = $pricesIncludeVat
                        ? 0
                        : ($subtotal > 0 ? round($subtotal * $vatDecimal) : null);

                    $this->sheet->setCellValue(
                        $col . $section['vat_row'],
                        $sectionVatAmount
                    );

                    // Nếu template có dòng "Thành tiền" ngay sau VAT trong section,
                    // luôn cập nhật = Tiền hàng/Tổng cộng + VAT để tránh bị 0.
                    for ($tr = $section['vat_row'] + 1; $tr <= $section['vat_row'] + 3; $tr++) {
                        if ($tr > $this->lastRow) {
                            break;
                        }
                        $label = mb_strtolower(trim((string) $this->getCellValue(1, $tr)), 'UTF-8');
                        if ($label !== '' && str_contains($label, 'thành tiền')) {
                            $sectionTotal = $subtotal + (is_numeric($sectionVatAmount) ? (float)$sectionVatAmount : 0.0);
                            $this->sheet->setCellValue($col . $tr, $sectionTotal > 0 ? round($sectionTotal) : null);
                            break;
                        }
                    }

                    // Cập nhật label VAT theo vat_rate thực (kể cả template ghi "VAT (%)", "VAT( %)", ...)
                    for ($lc = 1; $lc <= 3; $lc++) {
                        $labelCell = Coordinate::stringFromColumnIndex($lc) . $section['vat_row'];
                        $labelVal  = trim((string) $this->sheet->getCell($labelCell)->getValue());
                        if ($labelVal !== '' && preg_match('/\bvat\b/ui', $labelVal)) {
                            $percentLabel = rtrim(rtrim(number_format($vatRatePct, 1, '.', ''), '0'), '.');
                            $this->sheet->setCellValue($labelCell, 'VAT (' . $percentLabel . '%)');
                            break;
                        }
                    }
                }
            }
        }

        // Lưu sections để fillDiscountAndSummary biết vị trí bắt đầu summary
        $this->sections = $sections;

        return $this;
    }

    /**
     * Đếm số dòng thực tế sẽ ghi vào section theo từng loại sản phẩm.
     */
    protected function countNeededRowsForSection(string $type, array $rawList): int
    {
        // Oligo + các bảng chi tiết đều ghi theo danh sách con.
        $typesWithDetailList = ['oli', 'ser', 'bio', 'equipment'];
        if (!in_array($type, $typesWithDetailList, true)) {
            return count($rawList);
        }

        $needed = 0;
        foreach ($rawList as $p) {
            if ($type === 'oli') {
                $items = $p['oligo_sequences'] ?? null;
                if (is_array($items) && count($items) > 0) {
                    foreach ($items as $it) {
                        $seq = trim((string)($it['sequence'] ?? ''));
                        $needed += $this->oligoSequenceHasModifier($seq) ? 2 : 1;
                    }
                } else {
                    $needed += 1;
                }
            } else {
                $items = $p['gblock_items'] ?? null;
                if (is_array($items) && count($items) > 0) {
                    $needed += count($items);
                } else {
                    $needed += 1;
                }
            }
        }

        return $needed;
    }

    // ──────────────────────────────────────────────────────────────
    // Column detection
    // ──────────────────────────────────────────────────────────────

    /**
     * Xác định cột STT, Tên, SL, Đơn giá, Thành tiền từ dòng header.
     * Hỗ trợ merged cells.
     */
    protected function detectProductColumns(int $headerRow): ?array
    {
        $stt   = 1;
        $name  = 2;
        $qty   = 3;
        $price = 4;
        $total = 5;
        $spec  = null;
        $brand = null;
        $moTa  = null;
        $chieuDai = null;
        $khoiLuong = null;
        $dvt   = null;
        $sequence = null;
        $od    = null;
        $wetDry = null;
        $normalization = null;
        $modifier = null;

        // Xây dựng map col → label, copy label master sang slave cells
        $colLabels = [];
        for ($c = 1; $c <= $this->lastCol; $c++) {
            $colLabels[$c] = $this->getCellValue($c, $headerRow);
        }
        foreach ($this->sheet->getMergeCells() as $mergeRange) {
            $mr = is_string($mergeRange) ? $mergeRange : (string) $mergeRange;
            $cells = Coordinate::getRangeBoundaries($mr);
            $rMin  = (int) $cells[0][1];
            $rMax  = (int) $cells[1][1];
            if ($rMin > $headerRow || $rMax < $headerRow) continue;
            $cMin        = Coordinate::columnIndexFromString($cells[0][0]);
            $cMax        = Coordinate::columnIndexFromString($cells[1][0]);
            $masterLabel = $colLabels[$cMin] ?? '';
            for ($c = $cMin + 1; $c <= $cMax; $c++) {
                if (($colLabels[$c] ?? '') === '') $colLabels[$c] = $masterLabel;
            }
        }

        // Dùng cờ "đã tìm thấy" → lấy cột đầu tiên (leftmost) khi merged
        $sttFound = $nameFound = $qtyFound = $priceFound = $totalFound = $specFound = $brandFound = false;
        $moTaFound = $chieuDaiFound = $khoiLuongFound = $dvtFound = false;
        $sequenceFound = $odFound = $wetDryFound = $normFound = $modifierFound = false;
        foreach ($colLabels as $c => $raw) {
            $h = mb_strtolower((string) $raw, 'UTF-8');
            if ($h === '') continue;
            if (!$sttFound   && str_contains($h, 'stt'))                                                  { $stt   = $c; $sttFound   = true; }
            if (!$nameFound  && str_contains($h, 'tên') && !str_contains($h, 'thành'))                    { $name  = $c; $nameFound  = true; }
            if (!$qtyFound   && (str_contains($h, 'số lượng') || $h === 'sl' || preg_match('/^sl\b/u', $h))) { $qty   = $c; $qtyFound   = true; }
            if (!$priceFound && str_contains($h, 'đơn giá'))                                              { $price = $c; $priceFound = true; }
            if (!$totalFound && str_contains($h, 'thành tiền'))                                           { $total = $c; $totalFound = true; }
            if (!$specFound  && (str_contains($h, 'quy cách') || str_contains($h, 'quy cach')))            { $spec  = $c; $specFound  = true; }
            if (!$brandFound && str_contains($h, 'hãng'))                                                  { $brand = $c; $brandFound = true; }
            if (!$moTaFound  && (str_contains($h, 'mô tả') || str_contains($h, 'mo ta')))                 { $moTa  = $c; $moTaFound  = true; }
            if (!$chieuDaiFound && (str_contains($h, 'chiều dài') || str_contains($h, 'chieu dai')))       { $chieuDai = $c; $chieuDaiFound = true; }
            if (!$khoiLuongFound && str_contains($h, 'khối lượng'))                                       { $khoiLuong = $c; $khoiLuongFound = true; }
            if (!$dvtFound   && (str_contains($h, 'đvt') || $h === 'đvt'))                                { $dvt   = $c; $dvtFound   = true; }
            if (!$sequenceFound && (str_contains($h, 'chiều 5') || str_contains($h, 'chuỗi trình tự') || str_contains($h, '5\'') || str_contains($h, '3\'') || str_contains($h, 'chieu 5'))) { $sequence = $c; $sequenceFound = true; }
            if (!$modifierFound && (str_contains($h, 'probe') || str_contains($h, "5'-3'") || (str_contains($h, 'modification') && !str_contains($h, 'normalization')) || str_contains($h, 'fluorescence') || str_contains($h, 'flourescene'))) { $modifier = $c; $modifierFound = true; }
            if (!$odFound    && (
                (preg_match('/\bod\b/u', $h) && !str_contains($h, 'method'))
                || str_contains($h, 'lượng giao hàng')
                || str_contains($h, 'luong giao hang')
            )) { $od = $c; $odFound = true; }
            if (!$wetDryFound && (str_contains($h, 'wet') || str_contains($h, 'dry')))                    { $wetDry = $c; $wetDryFound = true; }
            if (!$normFound  && (str_contains($h, 'normalization') || str_contains($h, 'pmol')))           { $normalization = $c; $normFound = true; }
        }

        $result = ['stt' => $stt, 'name' => $name, 'qty' => $qty, 'price' => $price, 'total' => $total];
        if ($spec !== null) $result['spec'] = $spec;
        if ($brand !== null) $result['brand'] = $brand;
        if ($moTa !== null) $result['mo_ta'] = $moTa;
        if ($chieuDai !== null) $result['chieu_dai'] = $chieuDai;
        if ($khoiLuong !== null) $result['khoi_luong'] = $khoiLuong;
        if ($dvt !== null) $result['dvt'] = $dvt;
        if ($sequence !== null) $result['sequence'] = $sequence;
        if ($modifier !== null) $result['modifier'] = $modifier;
        if ($od !== null) $result['od'] = $od;
        if ($wetDry !== null) $result['wet_dry'] = $wetDry;
        if ($normalization !== null) $result['normalization'] = $normalization;
        return $result;
    }

    /**
     * Tách phần " - Quy cách" ở cuối tên (ví dụ "SP A - Bộ" → ["SP A", "Bộ"]).
     */
    protected function parseNameAndQuyCach(string $name): array
    {
        $name = trim($name);
        if ($name === '') return ['', ''];
        // Ưu tiên từ đơn ở cuối: " - Bộ", " - Chai", " - Hộp", " - Máy"
        if (preg_match('/\s+-\s+(Bộ|Chai|Hộp|Máy|Tube|Ống|Túi)$/ui', $name, $m)) {
            $nameOnly = trim(preg_replace('/\s+-\s+(Bộ|Chai|Hộp|Máy|Tube|Ống|Túi)$/ui', '', $name));
            return [$nameOnly, $m[1]];
        }
        // Cụm dài hơn: " - 100ml/chai", " - 1000cái/ túi", " - 750 µL/ ống.", ...
        if (preg_match('/\s+-\s+(.+)$/u', $name, $m)) {
            $suffix = trim($m[1]);
            if (mb_strlen($suffix) <= 60) {
                $nameOnly = trim(mb_substr($name, 0, -mb_strlen($m[0])));
                return [$nameOnly, $suffix];
            }
        }
        return [$name, ''];
    }

    // ──────────────────────────────────────────────────────────────
    // Public: điền khách hàng
    // ──────────────────────────────────────────────────────────────

    public function fillCustomer(array $customer): self
    {
        $rowEnd = self::ROW_END_HEADER;

        // Thông tin khách hàng (col A–C)
        $this->setField(['họ tên', 'họ và tên'],              (string) ($customer['fullname']   ?? ''), 1, 1, $rowEnd, 1, 3);
        $this->setField(['sđt', 'điện thoại', 'số điện thoại', 'phone'], (string) ($customer['phone'] ?? ''), 1, 1, $rowEnd, 1, 3);
        $this->setPlainTextField(['email'],                    (string) ($customer['email']      ?? ''), 1, 1, $rowEnd, 1, 3);
        $this->setField(['cơ quan', 'tổ chức', 'đơn vị', 'công ty', 'tên công ty'], (string) ($customer['company'] ?? ''), 1, 1, $rowEnd, 1, 3);
        $this->setField(['địa chỉ'],                           (string) ($customer['address']    ?? ''), 1, 1, $rowEnd, 1, 3);
        $this->setField(['phường/xã', 'phường', 'xã', 'quận', 'huyện'], (string) ($customer['ward_name'] ?? ''), 1, 1, $rowEnd, 1, 3);
        $this->setField(['tỉnh/tp', 'tỉnh/thành phố', 'tỉnh', 'thành phố'], (string) ($customer['province_name'] ?? ''), 1, 1, $rowEnd, 1, 3);

        // Người nhận (col D–F): đủ Họ tên, SĐT, Email, Cơ quan, Địa chỉ, Phường/Xã, Tỉnh/Thành phố
        $this->setField(['họ và tên người nhận', 'họ tên người nhận', 'họ tên', 'người nhận'], (string) ($customer['shipping_fullname'] ?? ''), 1, 1, $rowEnd, 4, 6);
        $this->setField(['sđt', 'điện thoại'],     (string) ($customer['shipping_phone']    ?? ''), 1, 1, $rowEnd, 4, 6);
        $this->setPlainTextField(['email'],       (string) ($customer['shipping_email']    ?? ''), 1, 1, $rowEnd, 4, 6);
        $this->setField(['cơ quan', 'tổ chức', 'đơn vị', 'công ty'], (string) ($customer['shipping_company'] ?? ''), 1, 1, $rowEnd, 4, 6);
        $this->setField(['địa chỉ'],               (string) ($customer['shipping_address']  ?? ''), 1, 1, $rowEnd, 4, 6);
        $this->setField(['phường/xã', 'phường', 'xã', 'quận', 'huyện'], (string) ($customer['shipping_ward_name'] ?? ''), 1, 1, $rowEnd, 4, 6);
        $this->setField(['tỉnh/tp', 'tỉnh/thành phố', 'tỉnh', 'thành phố'], (string) ($customer['shipping_province_name'] ?? ''), 1, 1, $rowEnd, 4, 6);

        // Xuất hóa đơn VAT (col G–J) – bỏ qua tiêu đề "2. Xuất hóa đơn VAT"
        $excludeSectionVat = ['2.', 'xuất hóa đơn vat'];
        $this->setField(['tên công ty', 'công ty xuất hđ'],      (string) ($customer['tax_company_name'] ?? ''), 1, 1, $rowEnd, 7, 10, $excludeSectionVat);
        $this->setField(['mã số thuế', 'mst'],                   (string) ($customer['tax_code']         ?? ''), 1, 1, $rowEnd, 7, 10, $excludeSectionVat);
        $this->setField(['địa chỉ xuất hóa đơn', 'địa chỉ xuất hđ'], (string) ($customer['tax_address'] ?? ''), 1, 1, $rowEnd, 7, 10, $excludeSectionVat);

        return $this;
    }

    // ──────────────────────────────────────────────────────────────
    // Public: điền tổng kết
    // ──────────────────────────────────────────────────────────────

    /**
     * Điền các dòng tổng kết: Tổng cộng, Chiết khấu, Còn lại, VAT, Thành tiền.
     * Chỉ scan PHẦN SUMMARY (sau tất cả product sections).
     *
     * @param float $totalNoVat  Tổng giá trị sản phẩm (KHÔNG bao gồm VAT) = sum(qty * price)
     */
    public function fillDiscountAndSummary(
        float $discountPercent,
        float $discountAmount,
        float $totalNoVat,
        float $shippingFee,
        float $totalPayable
    ): self {
        // Xác định dòng bắt đầu summary (ngay sau section cuối, bao gồm cả dòng "Thành tiền" của section nếu có)
        $summaryStartRow = 1;
        foreach ($this->sections as $section) {
            $endRow = $section['vat_row'] ?? $section['tienhang_row'] ?? $section['header_row'];
            // Một số template có thêm dòng "Thành tiền" ngay dưới VAT trong từng section.
            // Nếu có, coi đó là phần của section để tránh bị ghi đè bởi summary tổng cuối.
            for ($rr = $endRow + 1; $rr <= min($endRow + 2, $this->lastRow); $rr++) {
                $label = mb_strtolower(trim((string) $this->getCellValue(1, $rr)), 'UTF-8');
                if ($label !== '' && str_contains($label, 'thành tiền')) {
                    $endRow = $rr;
                    break;
                }
            }
            if ($endRow > $summaryStartRow) $summaryStartRow = $endRow;
        }
        $summaryStartRow++; // dòng ngay sau section cuối

        $remaining   = max($totalNoVat - $discountAmount, 0);
        // Dùng totalPayable từ controller (đã tính theo VAT từng dòng) để tránh lệch do VAT cứng 8%.
        $finalTotal  = max($totalPayable, 0);
        $vatOnRemain = max(round($finalTotal - $remaining - $shippingFee), 0);

        $scanEnd = min($this->lastRow, $summaryStartRow + 30);
        $sectionCount = max(count($this->sections), 1);
        $sectionNums = implode(' + ', range(1, $sectionCount));

        for ($r = $summaryStartRow; $r <= $scanEnd; $r++) {
            for ($c = 1; $c <= 10; $c++) {
                $raw = $this->getCellValue($c, $r);
                if ($raw === '') continue;
                $val = mb_strtolower($raw, 'UTF-8');

                // "Tổng cộng 1 + 2 + ...": tổng trước VAT (phần summary trung gian)
                if (
                    (str_contains($val, 'tổng cộng') || str_contains($val, 'tong cong'))
                    && !str_contains($val, 'tổng thanh toán')
                    && !str_contains($val, 'tong thanh toan')
                ) {
                    // Ghi lại label sạch theo số section thực tế còn dữ liệu.
                    $labelCell = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($c) . $r;
                    $this->sheet->setCellValue($labelCell, 'Tổng cộng ' . $sectionNums);
                    $addr = $this->findSummaryValueAddr($c, $r);
                    $this->sheet->setCellValue($addr, round($totalNoVat));
                }

                // "Tổng thanh toán ...": luôn là tổng cuối sau VAT (và sau giảm giá/ship)
                if (str_contains($val, 'tổng thanh toán') || str_contains($val, 'tong thanh toan')) {
                    $labelCell = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($c) . $r;
                    $this->sheet->setCellValue($labelCell, 'Tổng thanh toán sau VAT ' . $sectionNums);
                    $addr = $this->findSummaryValueAddr($c, $r);
                    $this->sheet->setCellValue($addr, round($finalTotal));
                }

                // "Chiết khấu" (không phải VAT)
                if (str_contains($val, 'chiết khấu') && !preg_match('/\bvat\b/u', $val)) {
                    $addr = $this->findSummaryValueAddr($c, $r);
                    $this->sheet->setCellValue($addr, $discountAmount > 0 ? round($discountAmount) : null);
                }

                // "Còn lại"
                if (str_contains($val, 'còn lại') || str_contains($val, 'con lai')) {
                    $addr = $this->findSummaryValueAddr($c, $r);
                    $this->sheet->setCellValue($addr, round($remaining));
                }

                // "VAT" trong summary — bỏ qua tiêu đề section và dòng ghi chú (*)
                if (preg_match('/\bvat\b/u', $val)) {
                    if (str_contains($val, '2.') && str_contains($val, 'xuất hóa đơn')) continue;
                    if (str_contains($raw, '*') || str_contains($val, 'báo giá')) continue;
                    if (str_contains($val, 'tổng thanh toán') || str_contains($val, 'tong thanh toan')) continue;
                    $addr = $this->findSummaryValueAddr($c, $r);
                    $this->sheet->setCellValue($addr, $vatOnRemain > 0 ? $vatOnRemain : null);
                }

                // "Thành tiền" (tổng cuối)
                if (str_contains($val, 'thành tiền') || str_contains($val, 'thanh tien')) {
                    $addr = $this->findSummaryValueAddr($c, $r);
                    $this->sheet->setCellValue($addr, round($finalTotal));
                }
            }
        }

        return $this;
    }

    // ──────────────────────────────────────────────────────────────
    // Save
    // ──────────────────────────────────────────────────────────────

    public function save(string $path): string
    {
        $writer = IOFactory::createWriter($this->spreadsheet, 'Xlsx');
        $writer->save($path);

        // Dọn dẹp temp image files do controller tạo ra (được truyền qua products['images'])
        // Controller tự dọn; ở đây dọn thêm nếu có
        foreach ($this->tempFilesCreated as $tmp) {
            if (file_exists($tmp)) @unlink($tmp);
        }

        return $path;
    }

    public function getSpreadsheet(): \PhpOffice\PhpSpreadsheet\Spreadsheet
    {
        return $this->spreadsheet;
    }
}
