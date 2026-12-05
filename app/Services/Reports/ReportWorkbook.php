<?php

namespace App\Services\Reports;

use DateTimeInterface;
use RuntimeException;
use ZipArchive;

class ReportWorkbook
{
    public static function create(string $title, string $period, array $headers, iterable $rows, mixed $total): string
    {
        if (!class_exists(ZipArchive::class)) {
            throw new RuntimeException('PHP ZipArchive is required to create XLSX reports.');
        }

        $temporaryDirectory = storage_path('app');
        if (!is_dir($temporaryDirectory)) {
            $temporaryDirectory = sys_get_temp_dir();
        }
        $path = tempnam($temporaryDirectory, 'report-');
        if ($path === false) {
            throw new RuntimeException('Unable to create a temporary report file.');
        }
        @unlink($path);

        $zip = new ZipArchive();
        if ($zip->open($path, ZipArchive::CREATE) !== true) {
            @unlink($path);
            throw new RuntimeException('Unable to create the XLSX archive.');
        }

        $worksheetPath = tempnam($temporaryDirectory, 'report-sheet-');
        if ($worksheetPath === false) {
            $zip->close();
            @unlink($path);
            throw new RuntimeException('Unable to create a temporary worksheet file.');
        }

        $worksheetHandle = null;
        try {
            $worksheetHandle = fopen($worksheetPath, 'wb');
            if ($worksheetHandle === false) {
                throw new RuntimeException('Unable to open the temporary worksheet file.');
            }

            $writeWorksheet = static function (string $contents) use (&$worksheetHandle): void {
                $length = strlen($contents);
                $offset = 0;
                while ($offset < $length) {
                    $written = fwrite($worksheetHandle, substr($contents, $offset));
                    if ($written === false || $written === 0) {
                        throw new RuntimeException('Unable to write the temporary worksheet file.');
                    }
                    $offset += $written;
                }
            };

            $writeWorksheet('<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
                .'<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">'
                .'<sheetViews><sheetView workbookViewId="0" rightToLeft="1" showGridLines="0"/></sheetViews>'
                .'<cols><col min="1" max="1" width="22" customWidth="1"/><col min="2" max="'.count($headers).'" width="26" customWidth="1"/></cols>'
                .'<sheetData>');
            $writeWorksheet(self::row([self::inlineCell(1, 1, $title, 1)], 1));
            $writeWorksheet(self::row([self::inlineCell(1, 2, $period, 2)], 2));
            $writeWorksheet(self::row([], 3));

            $headerCells = [];
            foreach ($headers as $index => $header) {
                $headerCells[] = self::inlineCell($index + 1, 4, (string) $header, 3);
            }
            $writeWorksheet(self::row($headerCells, 4));

            $rowNumber = 5;
            foreach ($rows as $values) {
                $cells = [];
                foreach (array_values($values) as $index => $value) {
                    $column = $index + 1;
                    if ($index === 0 && isset($headers[0]) && $headers[0] === 'التاريخ' && $value !== null && $value !== '') {
                        $date = $value instanceof DateTimeInterface ? $value : new \DateTimeImmutable((string) $value);
                        $cells[] = self::numberCell($column, $rowNumber, self::excelDate($date), 5);
                    } elseif ($index === count($headers) - 1 && is_numeric($value)) {
                        $cells[] = self::numberCell($column, $rowNumber, (string) $value, 4);
                    } else {
                        $cells[] = self::inlineCell($column, $rowNumber, (string) ($value ?? ''), 0);
                    }
                }
                $writeWorksheet(self::row($cells, $rowNumber));
                $rowNumber++;
            }

            if ($total !== null) {
                $totalRow = [];
                $totalRow[] = self::inlineCell(1, $rowNumber, 'الإجمالي', 3);
                $totalRow[] = self::numberCell(count($headers), $rowNumber, (string) $total, 4);
                $writeWorksheet(self::row($totalRow, $rowNumber));
            }

            $lastColumn = self::columnName(count($headers));
            $lastRow = max(4, $rowNumber);
            $writeWorksheet('</sheetData>'
                .'<autoFilter ref="A4:'.$lastColumn.max(4, $rowNumber - ($total !== null ? 1 : 0)).'"/>'
                .'<mergeCells count="2"><mergeCell ref="A1:'.$lastColumn.'1"/><mergeCell ref="A2:'.$lastColumn.'2"/></mergeCells>'
                .'<pageMargins left="0.25" right="0.25" top="0.5" bottom="0.5" header="0.2" footer="0.2"/>'
                .'</worksheet>');

            fclose($worksheetHandle);
            $worksheetHandle = null;

            $files = [
            '[Content_Types].xml' => '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
                .'<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">'
                .'<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>'
                .'<Default Extension="xml" ContentType="application/xml"/>'
                .'<Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>'
                .'<Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>'
                .'<Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/>'
                .'</Types>',
            '_rels/.rels' => '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
                .'<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
                .'<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/>'
                .'</Relationships>',
            'xl/workbook.xml' => '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
                .'<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">'
                .'<sheets><sheet name="التقرير" sheetId="1" r:id="rId1"/></sheets></workbook>',
            'xl/_rels/workbook.xml.rels' => '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
                .'<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
                .'<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/>'
                .'<Relationship Id="rId2" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/>'
                .'</Relationships>',
            'xl/styles.xml' => self::styles(),
            ];

            foreach ($files as $name => $contents) {
                $zip->addFromString($name, $contents);
            }
            if (! $zip->addFile($worksheetPath, 'xl/worksheets/sheet1.xml')) {
                throw new RuntimeException('Unable to add the worksheet to the XLSX archive.');
            }
            if (! $zip->close()) {
                throw new RuntimeException('Unable to finish the XLSX archive.');
            }
        } catch (\Throwable $exception) {
            if (is_resource($worksheetHandle)) {
                fclose($worksheetHandle);
            }
            try {
                $zip->close();
            } catch (\Throwable) {
                // Keep the original worksheet or archive error.
            }
            @unlink($worksheetPath);
            @unlink($path);
            throw $exception;
        }

        @unlink($worksheetPath);
        return $path;
    }

    private static function styles(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
            .'<numFmts count="2"><numFmt numFmtId="164" formatCode="#,##0.00"/><numFmt numFmtId="165" formatCode="yyyy-mm-dd"/></numFmts>'
            .'<fonts count="3"><font><sz val="11"/><name val="Arial"/></font><font><b/><sz val="16"/><name val="Arial"/><color rgb="FF17365D"/></font><font><b/><sz val="11"/><name val="Arial"/></font></fonts>'
            .'<fills count="3"><fill><patternFill patternType="none"/></fill><fill><patternFill patternType="gray125"/></fill><fill><patternFill patternType="solid"><fgColor rgb="FFD9EAF7"/><bgColor indexed="64"/></patternFill></fill></fills>'
            .'<borders count="2"><border><left/><right/><top/><bottom/><diagonal/></border><border><left style="thin"><color rgb="FFB7C9D6"/></left><right style="thin"><color rgb="FFB7C9D6"/></right><top style="thin"><color rgb="FFB7C9D6"/></top><bottom style="thin"><color rgb="FFB7C9D6"/></bottom><diagonal/></border></borders>'
            .'<cellStyleXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellStyleXfs>'
            .'<cellXfs count="6"><xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0"/><xf numFmtId="0" fontId="1" fillId="0" borderId="0" xfId="0"/><xf numFmtId="0" fontId="2" fillId="0" borderId="0" xfId="0"/><xf numFmtId="0" fontId="2" fillId="2" borderId="1" xfId="0" applyFill="1"/><xf numFmtId="164" fontId="0" fillId="0" borderId="1" xfId="0" applyNumberFormat="1"/><xf numFmtId="165" fontId="0" fillId="0" borderId="1" xfId="0" applyNumberFormat="1"/></cellXfs>'
            .'<cellStyles count="1"><cellStyle name="Normal" xfId="0" builtinId="0"/></cellStyles></styleSheet>';
    }

    private static function row(array $cells, int $rowNumber): string
    {
        return '<row r="'.$rowNumber.'">'.implode('', $cells).'</row>';
    }

    private static function inlineCell(int $column, int $row, string $value, int $style): string
    {
        return '<c r="'.self::columnName($column).$row.'" s="'.$style.'" t="inlineStr"><is><t xml:space="preserve">'
            .htmlspecialchars($value, ENT_XML1 | ENT_QUOTES, 'UTF-8').'</t></is></c>';
    }

    private static function numberCell(int $column, int $row, string $value, int $style): string
    {
        return '<c r="'.self::columnName($column).$row.'" s="'.$style.'"><v>'.$value.'</v></c>';
    }

    private static function excelDate(DateTimeInterface $date): string
    {
        $epoch = new \DateTimeImmutable('1899-12-30 00:00:00', $date->getTimezone());
        return (string) (($date->getTimestamp() - $epoch->getTimestamp()) / 86400);
    }

    private static function columnName(int $number): string
    {
        $name = '';
        while ($number > 0) {
            $number--;
            $name = chr(65 + ($number % 26)).$name;
            $number = intdiv($number, 26);
        }

        return $name;
    }
}
