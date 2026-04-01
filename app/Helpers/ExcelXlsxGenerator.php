<?php

namespace App\Helpers;

/**
 * Helper class để tạo file Excel XLSX thực sự (không phải XML SpreadsheetML)
 */
class ExcelXlsxGenerator
{
    private $zip;
    private $tempFile;
    private $sheetIndex = 0;
    private $sheets = [];
    private $styles = [];
    private $currentSheet = null;

    public function __construct()
    {
        if (!class_exists('ZipArchive')) {
            throw new \Exception('ZipArchive extension is not installed');
        }

        $this->tempFile = tempnam(sys_get_temp_dir(), 'excel_');
        if ($this->tempFile === false) {
            throw new \Exception('Cannot create temporary file');
        }

        $this->zip = new \ZipArchive();
        if ($this->zip->open($this->tempFile, \ZipArchive::CREATE | \ZipArchive::OVERWRITE) !== TRUE) {
            @unlink($this->tempFile);
            throw new \Exception('Cannot create Excel file');
        }

        $this->initStyles();
    }

    /**
     * Khởi tạo các style mặc định
     */
    private function initStyles()
    {
        // Style IDs:
        // 0: Normal
        // 1: Bold
        // 2: Title (Bold, Size 16, Center)
        // 3: Header (Bold, Center, Gray background)
        // 4: Currency (#,##0)
        // 5: Summary (Bold, Right align)
        // 6: Total (Bold, Right align, Yellow background)
    }

    /**
     * Tạo sheet mới
     */
    public function createSheet($name)
    {
        $this->sheetIndex++;
        $this->currentSheet = [
            'name' => $name,
            'index' => $this->sheetIndex,
            'rows' => [],
            'columns' => [],
            'mergeCells' => []
        ];
        $this->sheets[] = &$this->currentSheet;
        return $this;
    }

    /**
     * Thêm cột với độ rộng
     */
    public function addColumn($width = 15)
    {
        if ($this->currentSheet) {
            $this->currentSheet['columns'][] = $width;
        }
        return $this;
    }

    /**
     * Thêm hàng dữ liệu
     */
    public function addRow($cells, $styleId = 0)
    {
        if ($this->currentSheet) {
            $this->currentSheet['rows'][] = [
                'cells' => $cells,
                'styleId' => $styleId
            ];
        }
        return $this;
    }

    /**
     * Merge cells
     */
    public function mergeCells($range)
    {
        if ($this->currentSheet) {
            $this->currentSheet['mergeCells'][] = $range;
        }
        return $this;
    }

    /**
     * Tạo và trả về file path
     */
    public function generate($filename)
    {
        // Tạo [Content_Types].xml
        $contentTypes = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>' . "\n";
        $contentTypes .= '<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">';
        $contentTypes .= '<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>';
        $contentTypes .= '<Default Extension="xml" ContentType="application/xml"/>';
        $contentTypes .= '<Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>';
        
        foreach ($this->sheets as $sheet) {
            $contentTypes .= '<Override PartName="/xl/worksheets/sheet' . $sheet['index'] . '.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>';
        }
        
        $contentTypes .= '<Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/>';
        $contentTypes .= '</Types>';
        $this->zip->addFromString('[Content_Types].xml', $contentTypes);

        // Tạo _rels/.rels
        $rels = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>' . "\n";
        $rels .= '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">';
        $rels .= '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/>';
        $rels .= '</Relationships>';
        $this->zip->addFromString('_rels/.rels', $rels);

        // Tạo xl/_rels/workbook.xml.rels
        $workbookRels = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>' . "\n";
        $workbookRels .= '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">';
        foreach ($this->sheets as $sheet) {
            $workbookRels .= '<Relationship Id="rId' . $sheet['index'] . '" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet' . $sheet['index'] . '.xml"/>';
        }
        $workbookRels .= '<Relationship Id="rId' . (count($this->sheets) + 1) . '" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/>';
        $workbookRels .= '</Relationships>';
        $this->zip->addFromString('xl/_rels/workbook.xml.rels', $workbookRels);

        // Tạo xl/workbook.xml
        $workbook = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>' . "\n";
        $workbook .= '<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">';
        $workbook .= '<sheets>';
        foreach ($this->sheets as $sheet) {
            $workbook .= '<sheet name="' . htmlspecialchars($sheet['name']) . '" sheetId="' . $sheet['index'] . '" r:id="rId' . $sheet['index'] . '"/>';
        }
        $workbook .= '</sheets>';
        $workbook .= '</workbook>';
        $this->zip->addFromString('xl/workbook.xml', $workbook);

        // Tạo xl/styles.xml
        $styles = $this->buildStylesXml();
        $this->zip->addFromString('xl/styles.xml', $styles);

        // Tạo các worksheet
        foreach ($this->sheets as $sheet) {
            $worksheet = $this->buildWorksheetXml($sheet);
            $this->zip->addFromString('xl/worksheets/sheet' . $sheet['index'] . '.xml', $worksheet);
        }

        $this->zip->close();

        return $this->tempFile;
    }

    /**
     * Tạo styles.xml
     */
    private function buildStylesXml()
    {
        $styles = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>' . "\n";
        $styles .= '<styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">';
        
        // Fonts: 0=Normal, 1=Bold, 2=Title (Bold 16), 3=Header (Bold 11)
        $styles .= '<fonts count="4">';
        $styles .= '<font><sz val="11"/><color theme="1"/><name val="Calibri"/><family val="2"/><scheme val="minor"/></font>'; // 0: Normal
        $styles .= '<font><b/><sz val="11"/><color theme="1"/><name val="Calibri"/><family val="2"/><scheme val="minor"/></font>'; // 1: Bold
        $styles .= '<font><b/><sz val="16"/><color theme="1"/><name val="Calibri"/><family val="2"/><scheme val="minor"/></font>'; // 2: Title
        $styles .= '<font><b/><sz val="11"/><color rgb="FFFFFF"/><name val="Calibri"/><family val="2"/><scheme val="minor"/></font>'; // 3: Header (white text)
        $styles .= '</fonts>';
        
        // Fills: 0=None, 1=Gray, 2=Blue, 3=Yellow
        $styles .= '<fills count="4">';
        $styles .= '<fill><patternFill patternType="none"/></fill>'; // 0: None
        $styles .= '<fill><patternFill patternType="gray125"/></fill>'; // 1: Gray
        $styles .= '<fill><patternFill patternType="solid"><fgColor rgb="CCCCCC"/></fill>'; // 2: Light gray
        $styles .= '<fill><patternFill patternType="solid"><fgColor rgb="FFF2CC"/></fill>'; // 3: Yellow
        $styles .= '</fills>';
        
        // Borders
        $styles .= '<borders count="2">';
        $styles .= '<border><left/><right/><top/><bottom/><diagonal/></border>'; // 0: No border
        $styles .= '<border><left style="thin"/><right style="thin"/><top style="thin"/><bottom style="thin"/><diagonal/></border>'; // 1: Thin border
        $styles .= '</borders>';
        
        // Cell style XFs
        $styles .= '<cellStyleXfs count="1">';
        $styles .= '<xf numFmtId="0" fontId="0" fillId="0" borderId="0"/>';
        $styles .= '</cellStyleXfs>';
        
        // Cell XFs: 0=Normal, 1=Bold, 2=Title, 3=Header, 4=Currency, 5=Summary, 6=Total
        $styles .= '<cellXfs count="7">';
        $styles .= '<xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0"/>'; // 0: Normal
        $styles .= '<xf numFmtId="0" fontId="1" fillId="0" borderId="0" xfId="0" applyFont="1"/>'; // 1: Bold
        $styles .= '<xf numFmtId="0" fontId="2" fillId="0" borderId="0" xfId="0" applyFont="1"><alignment horizontal="center" vertical="center"/></xf>'; // 2: Title
        $styles .= '<xf numFmtId="0" fontId="3" fillId="2" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1"><alignment horizontal="center" vertical="center"/></xf>'; // 3: Header
        $styles .= '<xf numFmtId="3" fontId="0" fillId="0" borderId="0" xfId="0" applyNumberFormat="1"><alignment horizontal="right"/></xf>'; // 4: Currency (#,##0)
        $styles .= '<xf numFmtId="0" fontId="1" fillId="0" borderId="0" xfId="0" applyFont="1"><alignment horizontal="right"/></xf>'; // 5: Summary (Bold, Right)
        $styles .= '<xf numFmtId="3" fontId="1" fillId="3" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1"><alignment horizontal="right" vertical="center"/></xf>'; // 6: Total
        $styles .= '</cellXfs>';
        
        $styles .= '</styleSheet>';
        return $styles;
    }

    /**
     * Tạo worksheet XML
     */
    private function buildWorksheetXml($sheet)
    {
        $worksheet = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>' . "\n";
        $worksheet .= '<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">';
        
        // Column widths
        if (!empty($sheet['columns'])) {
            $worksheet .= '<cols>';
            foreach ($sheet['columns'] as $index => $width) {
                $colNum = $index + 1;
                $worksheet .= '<col min="' . $colNum . '" max="' . $colNum . '" width="' . $width . '" customWidth="1"/>';
            }
            $worksheet .= '</cols>';
        }
        
        $worksheet .= '<sheetData>';
        
        $rowIndex = 0;
        foreach ($sheet['rows'] as $row) {
            $rowIndex++;
            $worksheet .= '<row r="' . $rowIndex . '">';
            
            $colIndex = 0;
            foreach ($row['cells'] as $cell) {
                $colLetter = $this->numberToColumnLetter($colIndex);
                $cellRef = $colLetter . $rowIndex;
                
                $styleId = isset($cell['style']) ? $cell['style'] : $row['styleId'];
                $value = $cell['value'] ?? '';
                $type = $cell['type'] ?? 'string';
                
                if ($type === 'number' && is_numeric($value)) {
                    $worksheet .= '<c r="' . $cellRef . '" s="' . $styleId . '"><v>' . $value . '</v></c>';
                } else {
                    $worksheet .= '<c r="' . $cellRef . '" s="' . $styleId . '" t="inlineStr"><is><t>' . htmlspecialchars($value) . '</t></is></c>';
                }
                
                $colIndex++;
            }
            
            $worksheet .= '</row>';
        }
        
        $worksheet .= '</sheetData>';
        
        // Merge cells
        if (!empty($sheet['mergeCells'])) {
            $worksheet .= '<mergeCells>';
            foreach ($sheet['mergeCells'] as $mergeCell) {
                $worksheet .= '<mergeCell ref="' . $mergeCell . '"/>';
            }
            $worksheet .= '</mergeCells>';
        }
        
        $worksheet .= '</worksheet>';
        return $worksheet;
    }

    /**
     * Chuyển số thành chữ cái cột (1->A, 2->B, ...)
     */
    private function numberToColumnLetter($number)
    {
        $letter = '';
        while ($number >= 0) {
            $letter = chr(65 + ($number % 26)) . $letter;
            $number = intval($number / 26) - 1;
        }
        return $letter;
    }

    /**
     * Cleanup
     */
    public function __destruct()
    {
        if ($this->zip && $this->zip->numFiles > 0) {
            @$this->zip->close();
        }
    }
}

