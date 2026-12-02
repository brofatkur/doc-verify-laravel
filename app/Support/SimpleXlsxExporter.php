<?php

namespace App\Support;

class SimpleXlsxExporter
{
    /**
     * Build a genuine OpenXML .xlsx file at a temporary path and return its path.
     * Falls back to null if ZipArchive is unavailable.
     *
     * @param string $sheetTitle
     * @param array<int, string> $metaLines  Title/subtitle lines placed above the table
     * @param array<int, string> $headers    Column header titles
     * @param array<int, array<int, string|int|float|null>> $rows
     * @param array<int, float> $colWidths   Column widths in Excel character units
     * @return string|null Absolute path to generated temporary .xlsx file
     */
    public static function generateXlsx(
        string $sheetTitle,
        array $metaLines,
        array $headers,
        array $rows,
        array $colWidths = []
    ): ?string {
        if (!class_exists(\ZipArchive::class)) {
            return null;
        }

        $tmpPath = tempnam(sys_get_temp_dir(), 'ippti_xlsx_');
        if ($tmpPath === false) {
            return null;
        }

        $zip = new \ZipArchive();
        if ($zip->open($tmpPath, \ZipArchive::CREATE | \ZipArchive::OVERWRITE) !== true) {
            @unlink($tmpPath);
            return null;
        }

        $safeSheetName = self::sanitizeSheetName($sheetTitle);
        $colCount = max(1, count($headers));
        $lastColLetter = self::colIndexToLetter($colCount);

        $zip->addFromString('[Content_Types].xml', self::contentTypesXml());
        $zip->addFromString('_rels/.rels', self::rootRelsXml());
        $zip->addFromString('xl/workbook.xml', self::workbookXml($safeSheetName));
        $zip->addFromString('xl/_rels/workbook.xml.rels', self::workbookRelsXml());
        $zip->addFromString('xl/styles.xml', self::stylesXml());
        $zip->addFromString(
            'xl/worksheets/sheet1.xml',
            self::worksheetXml($metaLines, $headers, $rows, $colWidths, $lastColLetter)
        );

        $zip->close();

        return $tmpPath;
    }

    /**
     * Fallback SpreadsheetML (.xls XML) content if ZipArchive extension is not available.
     *
     * @param string $sheetTitle
     * @param array<int, string> $metaLines
     * @param array<int, string> $headers
     * @param array<int, array<int, string|int|float|null>> $rows
     * @return string
     */
    public static function generateSpreadsheetMl(
        string $sheetTitle,
        array $metaLines,
        array $headers,
        array $rows
    ): string {
        $safeSheetName = self::xmlEscape(self::sanitizeSheetName($sheetTitle));
        $xml = '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
        $xml .= '<?mso-application progid="Excel.Sheet"?>' . "\n";
        $xml .= '<Workbook xmlns="urn:schemas-microsoft-com:office:spreadsheet" xmlns:ss="urn:schemas-microsoft-com:office:spreadsheet">';
        $xml .= '<Styles>';
        $xml .= '<Style ss:ID="Title"><Font ss:Bold="1" ss:Size="13" ss:Color="#065F46"/></Style>';
        $xml .= '<Style ss:ID="Meta"><Font ss:Size="10" ss:Color="#334155"/></Style>';
        $xml .= '<Style ss:ID="Header"><Font ss:Bold="1" ss:Color="#FFFFFF"/><Interior ss:Color="#047857" ss:Pattern="Solid"/></Style>';
        $xml .= '</Styles>';
        $xml .= '<Worksheet ss:Name="' . $safeSheetName . '"><Table>';

        foreach ($metaLines as $idx => $line) {
            $style = $idx === 0 ? 'Title' : 'Meta';
            $xml .= '<Row><Cell ss:StyleID="' . $style . '"><Data ss:Type="String">' . self::xmlEscape($line) . '</Data></Cell></Row>';
        }
        if (!empty($metaLines)) {
            $xml .= '<Row></Row>';
        }

        $xml .= '<Row>';
        foreach ($headers as $h) {
            $xml .= '<Cell ss:StyleID="Header"><Data ss:Type="String">' . self::xmlEscape((string)$h) . '</Data></Cell>';
        }
        $xml .= '</Row>';

        foreach ($rows as $row) {
            $xml .= '<Row>';
            foreach ($row as $val) {
                if (is_int($val) || is_float($val)) {
                    $xml .= '<Cell><Data ss:Type="Number">' . $val . '</Data></Cell>';
                } else {
                    $xml .= '<Cell><Data ss:Type="String">' . self::xmlEscape((string)($val ?? '')) . '</Data></Cell>';
                }
            }
            $xml .= '</Row>';
        }

        $xml .= '</Table></Worksheet></Workbook>';
        return $xml;
    }

    private static function worksheetXml(
        array $metaLines,
        array $headers,
        array $rows,
        array $colWidths,
        string $lastColLetter
    ): string {
        $xml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>';
        $xml .= '<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">';

        // Column widths
        if (!empty($colWidths)) {
            $xml .= '<cols>';
            foreach ($colWidths as $idx => $width) {
                $colNum = $idx + 1;
                $w = number_format((float)$width, 2, '.', '');
                $xml .= '<col min="' . $colNum . '" max="' . $colNum . '" width="' . $w . '" customWidth="1"/>';
            }
            $xml .= '</cols>';
        }

        $xml .= '<sheetData>';
        $rowNum = 1;
        $mergeCells = [];

        // Meta / Title lines above the table
        foreach ($metaLines as $idx => $line) {
            $styleId = $idx === 0 ? 1 : 2;
            $height = $idx === 0 ? 26 : 19;
            $xml .= '<row r="' . $rowNum . '" ht="' . $height . '" customHeight="1">';
            $xml .= self::stringCell('A' . $rowNum, $line, $styleId);
            $xml .= '</row>';
            if ($lastColLetter !== 'A') {
                $mergeCells[] = 'A' . $rowNum . ':' . $lastColLetter . $rowNum;
            }
            $rowNum++;
        }

        // Spacer row after meta lines
        if (!empty($metaLines)) {
            $xml .= '<row r="' . $rowNum . '" ht="10" customHeight="1"/>';
            $rowNum++;
        }

        // Table Header row
        $headerRowNum = $rowNum;
        $xml .= '<row r="' . $rowNum . '" ht="24" customHeight="1">';
        foreach ($headers as $cIdx => $header) {
            $ref = self::colIndexToLetter($cIdx + 1) . $rowNum;
            $xml .= self::stringCell($ref, (string)$header, 3);
        }
        $xml .= '</row>';
        $rowNum++;

        // Table Data rows
        foreach ($rows as $rIdx => $row) {
            $isAlt = ($rIdx % 2 === 1);
            $styleText = $isAlt ? 5 : 4;
            $styleNum = $isAlt ? 7 : 6;
            $xml .= '<row r="' . $rowNum . '" ht="20" customHeight="1">';
            foreach ($row as $cIdx => $val) {
                $ref = self::colIndexToLetter($cIdx + 1) . $rowNum;
                if (is_int($val) || is_float($val)) {
                    $xml .= '<c r="' . $ref . '" s="' . $styleNum . '"><v>' . $val . '</v></c>';
                } else {
                    $xml .= self::stringCell($ref, (string)($val ?? ''), $styleText);
                }
            }
            $xml .= '</row>';
            $rowNum++;
        }

        $xml .= '</sheetData>';

        // AutoFilter on table header
        $lastDataRow = max($headerRowNum, $rowNum - 1);
        $xml .= '<autoFilter ref="A' . $headerRowNum . ':' . $lastColLetter . $lastDataRow . '"/>';

        // Merge cells for title & metadata banner lines
        if (!empty($mergeCells)) {
            $xml .= '<mergeCells count="' . count($mergeCells) . '">';
            foreach ($mergeCells as $ref) {
                $xml .= '<mergeCell ref="' . $ref . '"/>';
            }
            $xml .= '</mergeCells>';
        }

        $xml .= '</worksheet>';
        return $xml;
    }

    private static function stringCell(string $ref, string $value, int $styleId): string
    {
        $escaped = self::xmlEscape($value);
        return '<c r="' . $ref . '" t="inlineStr" s="' . $styleId . '"><is><t xml:space="preserve">' . $escaped . '</t></is></c>';
    }

    private static function xmlEscape(string $value): string
    {
        // Strip control characters illegal in XML 1.0
        $clean = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/u', '', $value);
        if ($clean === null) {
            $clean = $value;
        }
        return htmlspecialchars($clean, ENT_XML1 | ENT_QUOTES, 'UTF-8');
    }

    private static function sanitizeSheetName(string $name): string
    {
        $clean = preg_replace('/[\\\\\/\?\*\[\]\:]/', ' ', $name);
        $clean = trim((string)$clean);
        if ($clean === '') {
            $clean = 'Data Dokumen';
        }
        return mb_substr($clean, 0, 31);
    }

    private static function colIndexToLetter(int $index): string
    {
        $letter = '';
        while ($index > 0) {
            $mod = ($index - 1) % 26;
            $letter = chr(65 + $mod) . $letter;
            $index = (int)(($index - $mod - 1) / 26);
        }
        return $letter;
    }

    private static function contentTypesXml(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">'
            . '<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>'
            . '<Default Extension="xml" ContentType="application/xml"/>'
            . '<Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>'
            . '<Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>'
            . '<Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/>'
            . '</Types>';
    }

    private static function rootRelsXml(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            . '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/>'
            . '</Relationships>';
    }

    private static function workbookXml(string $sheetName): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">'
            . '<sheets>'
            . '<sheet name="' . self::xmlEscape($sheetName) . '" sheetId="1" r:id="rId1"/>'
            . '</sheets>'
            . '</workbook>';
    }

    private static function workbookRelsXml(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            . '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/>'
            . '<Relationship Id="rId2" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/>'
            . '</Relationships>';
    }

    /**
     * Styles index mapping:
     * 0 = Default
     * 1 = Title Banner (Bold 13pt, Dark Emerald text, Soft Emerald fill)
     * 2 = Metadata Line (10pt Slate text)
     * 3 = Table Header (Bold 10pt White text, Emerald-700 fill, centered/left, border)
     * 4 = Data Text (10pt, thin gray border)
     * 5 = Data Text Alt Row (10pt, light slate fill, thin gray border)
     * 6 = Data Number Centered (10pt, thin gray border)
     * 7 = Data Number Alt Row Centered (10pt, light slate fill, thin gray border)
     */
    private static function stylesXml(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
            . '<fonts count="4">'
            .   '<font><sz val="10"/><color rgb="FF0F172A"/><name val="Calibri"/></font>'
            .   '<font><b/><sz val="13"/><color rgb="FF065F46"/><name val="Calibri"/></font>'
            .   '<font><sz val="10"/><color rgb="FF334155"/><name val="Calibri"/></font>'
            .   '<font><b/><sz val="10"/><color rgb="FFFFFFFF"/><name val="Calibri"/></font>'
            . '</fonts>'
            . '<fills count="5">'
            .   '<fill><patternFill patternType="none"/></fill>'
            .   '<fill><patternFill patternType="gray125"/></fill>'
            .   '<fill><patternFill patternType="solid"><fgColor rgb="FFECFDF5"/><bgColor indexed="64"/></patternFill></fill>'
            .   '<fill><patternFill patternType="solid"><fgColor rgb="FF047857"/><bgColor indexed="64"/></patternFill></fill>'
            .   '<fill><patternFill patternType="solid"><fgColor rgb="FFF8FAFC"/><bgColor indexed="64"/></patternFill></fill>'
            . '</fills>'
            . '<borders count="2">'
            .   '<border><left/><right/><top/><bottom/><diagonal/></border>'
            .   '<border>'
            .     '<left style="thin"><color rgb="FFCBD5E1"/></left>'
            .     '<right style="thin"><color rgb="FFCBD5E1"/></right>'
            .     '<top style="thin"><color rgb="FFCBD5E1"/></top>'
            .     '<bottom style="thin"><color rgb="FFCBD5E1"/></bottom>'
            .     '<diagonal/>'
            .   '</border>'
            . '</borders>'
            . '<cellStyleXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellStyleXfs>'
            . '<cellXfs count="8">'
            .   '<xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0"/>'
            .   '<xf numFmtId="0" fontId="1" fillId="2" borderId="0" xfId="0" applyFont="1" applyFill="1" applyAlignment="1"><alignment vertical="center" horizontal="left"/></xf>'
            .   '<xf numFmtId="0" fontId="2" fillId="0" borderId="0" xfId="0" applyFont="1" applyAlignment="1"><alignment vertical="center" horizontal="left"/></xf>'
            .   '<xf numFmtId="0" fontId="3" fillId="3" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment vertical="center" horizontal="left" wrapText="1"/></xf>'
            .   '<xf numFmtId="0" fontId="0" fillId="0" borderId="1" xfId="0" applyFont="1" applyBorder="1" applyAlignment="1"><alignment vertical="center" horizontal="left"/></xf>'
            .   '<xf numFmtId="0" fontId="0" fillId="4" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment vertical="center" horizontal="left"/></xf>'
            .   '<xf numFmtId="0" fontId="0" fillId="0" borderId="1" xfId="0" applyFont="1" applyBorder="1" applyAlignment="1"><alignment vertical="center" horizontal="center"/></xf>'
            .   '<xf numFmtId="0" fontId="0" fillId="4" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment vertical="center" horizontal="center"/></xf>'
            . '</cellXfs>'
            . '</styleSheet>';
    }
}
