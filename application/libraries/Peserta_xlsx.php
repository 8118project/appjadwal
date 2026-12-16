<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Native Office Open XML (.xlsx) generator untuk Export Data Peserta
 */
class Peserta_xlsx
{
    private function xmlEsc($str)
    {
        $s = str_replace(array("\r\n", "\r"), "\n", (string)$str);
        // Strip invalid XML control chars
        $s = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/', '', $s);
        return htmlspecialchars($s, ENT_XML1 | ENT_QUOTES, 'UTF-8');
    }

    private function colLetter($idx)
    {
        $letter = '';
        while ($idx > 0) {
            $rem = ($idx - 1) % 26;
            $letter = chr(65 + $rem) . $letter;
            $idx = (int)(($idx - 1) / 26);
        }
        return $letter;
    }

    public function build($data)
    {
        $rows          = !empty($data['rows']) ? $data['rows'] : array();
        $turnamen      = !empty($data['active_turnamen']) ? $data['active_turnamen'] : null;
        $filterSummary = !empty($data['filter_summary']) ? $data['filter_summary'] : 'Semua Data Peserta';

        $eventNama   = event_nama_text($turnamen);
        $eventTempat = ($turnamen && !empty($turnamen->tempat)) ? strtoupper($turnamen->tempat) : '';

        $bulanShort = array(1=>'JAN',2=>'FEB',3=>'MAR',4=>'APR',5=>'MEI',6=>'JUN',7=>'JUL',8=>'AGU',9=>'SEP',10=>'OKT',11=>'NOV',12=>'DES');
        $tglRange = '';
        if ($turnamen && !empty($turnamen->tanggal_mulai)) {
            $ts1 = strtotime($turnamen->tanggal_mulai);
            $ts2 = !empty($turnamen->tanggal_selesai) ? strtotime($turnamen->tanggal_selesai) : $ts1;
            if ($ts1 && $ts2) {
                if (date('Y-m', $ts1) === date('Y-m', $ts2)) {
                    $d1 = (int)date('j', $ts1);
                    $d2 = (int)date('j', $ts2);
                    $tglRange = ($d1 === $d2)
                        ? ($d1 . ' ' . $bulanShort[(int)date('n', $ts2)] . ' ' . date('Y', $ts2))
                        : ($d1 . ' - ' . $d2 . ' ' . $bulanShort[(int)date('n', $ts2)] . ' ' . date('Y', $ts2));
                } else {
                    $tglRange = date('j', $ts1) . ' ' . $bulanShort[(int)date('n', $ts1)] . ' - ' . date('j', $ts2) . ' ' . $bulanShort[(int)date('n', $ts2)] . ' ' . date('Y', $ts2);
                }
            }
        }
        $eventSub = trim($eventTempat . ($eventTempat && $tglRange ? ' • ' : '') . $tglRange);

        // Build worksheet rows
        $sheetRows = array();
        $merges    = array();
        $rowIdx    = 1;

        // Row 1: Title
        $sheetRows[] = $this->makeRow($rowIdx, array(
            1 => array('v' => 'DATA PESERTA — ' . $eventNama, 's' => 1, 't' => 's'),
        ), 24);
        $merges[] = 'A' . $rowIdx . ':I' . $rowIdx;
        $rowIdx++;

        // Row 2: Event subtitle
        if ($eventSub !== '') {
            $sheetRows[] = $this->makeRow($rowIdx, array(
                1 => array('v' => $eventSub, 's' => 2, 't' => 's'),
            ), 18);
            $merges[] = 'A' . $rowIdx . ':I' . $rowIdx;
            $rowIdx++;
        }

        // Row 3: Filter & Export Info
        $metaInfo = 'Filter: ' . $filterSummary . '   |   Total: ' . count($rows) . ' Peserta   |   Dicetak: ' . date('d/m/Y H:i');
        $sheetRows[] = $this->makeRow($rowIdx, array(
            1 => array('v' => $metaInfo, 's' => 3, 't' => 's'),
        ), 18);
        $merges[] = 'A' . $rowIdx . ':I' . $rowIdx;
        $rowIdx++;

        // Blank spacer row
        $rowIdx++;

        // Header Row
        $headerRowIdx = $rowIdx;
        $headers = array(
            1 => 'NO',
            2 => 'NAMA PESERTA / TIM',
            3 => 'KONTINGEN',
            4 => 'JENIS KELAMIN',
            5 => 'TINGKAT / JENJANG',
            6 => 'KATEGORI LOMBA',
            7 => 'KATEGORI / KELAS',
            8 => 'LEVEL / CATATAN',
            9 => 'BERAT BADAN',
        );
        $hCells = array();
        foreach ($headers as $c => $lbl) {
            $hCells[$c] = array('v' => $lbl, 's' => 4, 't' => 's');
        }
        $sheetRows[] = $this->makeRow($rowIdx, $hCells, 24);
        $rowIdx++;

        // Data Rows
        $no = 1;
        foreach ($rows as $r) {
            $lomba = kategori_lomba_label(isset($r->kategori_lomba) ? $r->kategori_lomba : '', isset($r->kategori_jenis) ? $r->kategori_jenis : '');
            $level = !empty($r->catatan) ? $r->catatan : str_replace('_', ' ', (string)(isset($r->kategori_jenis) ? $r->kategori_jenis : ''));
            $isAlt = ($no % 2 === 0);
            $sCenter = $isAlt ? 6 : 5;
            $sLeft   = $isAlt ? 8 : 7;

            $cells = array(
                1 => array('v' => $no, 's' => $sCenter, 't' => 'n'),
                2 => array('v' => (string)$r->nama, 's' => $sLeft, 't' => 's'),
                3 => array('v' => (string)($r->kontingen_nama ?: '-'), 's' => $sLeft, 't' => 's'),
                4 => array('v' => (string)$r->gender, 's' => $sCenter, 't' => 's'),
                5 => array('v' => (string)($r->kategori_jenjang ?: '-'), 's' => $sLeft, 't' => 's'),
                6 => array('v' => (string)$lomba, 's' => $sCenter, 't' => 's'),
                7 => array('v' => (string)($r->kategori_nama ?: '-'), 's' => $sLeft, 't' => 's'),
                8 => array('v' => (string)($level ?: '-'), 's' => $sCenter, 't' => 's'),
                9 => array('v' => (string)($r->berat_badan ?: '-'), 's' => $sCenter, 't' => 's'),
            );
            $sheetRows[] = $this->makeRow($rowIdx, $cells, 20);
            $no++;
            $rowIdx++;
        }

        if (empty($rows)) {
            $sheetRows[] = $this->makeRow($rowIdx, array(
                1 => array('v' => 'Tidak ada data peserta.', 's' => 5, 't' => 's'),
                2 => array('v' => '', 's' => 5, 't' => 's'),
                3 => array('v' => '', 's' => 5, 't' => 's'),
                4 => array('v' => '', 's' => 5, 't' => 's'),
                5 => array('v' => '', 's' => 5, 't' => 's'),
                6 => array('v' => '', 's' => 5, 't' => 's'),
                7 => array('v' => '', 's' => 5, 't' => 's'),
                8 => array('v' => '', 's' => 5, 't' => 's'),
                9 => array('v' => '', 's' => 5, 't' => 's'),
            ), 22);
            $merges[] = 'A' . $rowIdx . ':I' . $rowIdx;
            $rowIdx++;
        }

        $lastRow = max($headerRowIdx, $rowIdx - 1);

        $colsXml = '<cols>'
            . '<col min="1" max="1" width="6" customWidth="1"/>'
            . '<col min="2" max="2" width="30" customWidth="1"/>'
            . '<col min="3" max="3" width="26" customWidth="1"/>'
            . '<col min="4" max="4" width="14" customWidth="1"/>'
            . '<col min="5" max="5" width="26" customWidth="1"/>'
            . '<col min="6" max="6" width="18" customWidth="1"/>'
            . '<col min="7" max="7" width="28" customWidth="1"/>'
            . '<col min="8" max="8" width="18" customWidth="1"/>'
            . '<col min="9" max="9" width="14" customWidth="1"/>'
            . '</cols>';

        $mergeXml = '';
        if (!empty($merges)) {
            $mergeXml = '<mergeCells count="' . count($merges) . '">';
            foreach ($merges as $m) {
                $mergeXml .= '<mergeCell ref="' . $m . '"/>';
            }
            $mergeXml .= '</mergeCells>';
        }

        $sheetXml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">'
            . '<sheetViews><sheetView workbookViewId="0"><pane ySplit="' . $headerRowIdx . '" topLeftCell="A' . ($headerRowIdx + 1) . '" activePane="bottomLeft" state="frozen"/></sheetView></sheetViews>'
            . '<sheetFormatPr defaultRowHeight="19"/>'
            . $colsXml
            . '<sheetData>' . implode('', $sheetRows) . '</sheetData>'
            . '<autoFilter ref="A' . $headerRowIdx . ':I' . $lastRow . '"/>'
            . $mergeXml
            . '<pageMargins left="0.4" right="0.4" top="0.5" bottom="0.5" header="0.2" footer="0.2"/>'
            . '<pageSetup orientation="landscape" paperSize="9" fitToWidth="1" fitToHeight="0"/>'
            . '</worksheet>';

        $stylesXml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
            . '<fonts count="5">'
            .   '<font><sz val="10"/><name val="Calibri"/></font>'
            .   '<font><b/><sz val="14"/><color rgb="FF0F172A"/><name val="Calibri"/></font>'
            .   '<font><b/><sz val="10"/><color rgb="FF475569"/><name val="Calibri"/></font>'
            .   '<font><i/><sz val="9"/><color rgb="FF64748B"/><name val="Calibri"/></font>'
            .   '<font><b/><sz val="10"/><color rgb="FFFFFFFF"/><name val="Calibri"/></font>'
            . '</fonts>'
            . '<fills count="4">'
            .   '<fill><patternFill patternType="none"/></fill>'
            .   '<fill><patternFill patternType="gray125"/></fill>'
            .   '<fill><patternFill patternType="solid"><fgColor rgb="FFB91C1C"/><bgColor indexed="64"/></patternFill></fill>'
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
            . '<cellXfs count="9">'
            // 0: Default
            .   '<xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0"/>'
            // 1: Title
            .   '<xf numFmtId="0" fontId="1" fillId="0" borderId="0" xfId="0" applyFont="1" applyAlignment="1"><alignment horizontal="center" vertical="center"/></xf>'
            // 2: Subtitle
            .   '<xf numFmtId="0" fontId="2" fillId="0" borderId="0" xfId="0" applyFont="1" applyAlignment="1"><alignment horizontal="center" vertical="center"/></xf>'
            // 3: Meta info
            .   '<xf numFmtId="0" fontId="3" fillId="0" borderId="0" xfId="0" applyFont="1" applyAlignment="1"><alignment horizontal="center" vertical="center"/></xf>'
            // 4: Table Header
            .   '<xf numFmtId="0" fontId="4" fillId="2" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center" wrapText="1"/></xf>'
            // 5: Cell Center (white)
            .   '<xf numFmtId="0" fontId="0" fillId="0" borderId="1" xfId="0" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center" wrapText="1"/></xf>'
            // 6: Cell Center (alt)
            .   '<xf numFmtId="0" fontId="0" fillId="3" borderId="1" xfId="0" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center" wrapText="1"/></xf>'
            // 7: Cell Left (white)
            .   '<xf numFmtId="0" fontId="0" fillId="0" borderId="1" xfId="0" applyBorder="1" applyAlignment="1"><alignment horizontal="left" vertical="center" wrapText="1"/></xf>'
            // 8: Cell Left (alt)
            .   '<xf numFmtId="0" fontId="0" fillId="3" borderId="1" xfId="0" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="left" vertical="center" wrapText="1"/></xf>'
            . '</cellXfs>'
            . '</styleSheet>';

        $workbookXml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">'
            . '<sheets><sheet name="Data Peserta" sheetId="1" r:id="rId1"/></sheets>'
            . '<definedNames><definedName name="_xlnm.Print_Titles" localSheetId="0">\'Data Peserta\'!$1:$' . $headerRowIdx . '</definedName></definedNames>'
            . '</workbook>';

        $workbookRels = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            . '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/>'
            . '<Relationship Id="rId2" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/>'
            . '</Relationships>';

        $rootRels = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            . '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/>'
            . '</Relationships>';

        $contentTypes = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">'
            . '<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>'
            . '<Default Extension="xml" ContentType="application/xml"/>'
            . '<Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>'
            . '<Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>'
            . '<Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/>'
            . '</Types>';

        $tmpFile = tempnam(sys_get_temp_dir(), 'ps_peserta_xlsx_');
        $zip = new ZipArchive();
        $zip->open($tmpFile, ZipArchive::OVERWRITE);
        $zip->addFromString('[Content_Types].xml', $contentTypes);
        $zip->addFromString('_rels/.rels', $rootRels);
        $zip->addFromString('xl/workbook.xml', $workbookXml);
        $zip->addFromString('xl/_rels/workbook.xml.rels', $workbookRels);
        $zip->addFromString('xl/styles.xml', $stylesXml);
        $zip->addFromString('xl/worksheets/sheet1.xml', $sheetXml);
        $zip->close();

        $binary = file_get_contents($tmpFile);
        @unlink($tmpFile);
        return $binary;
    }

    private function makeRow($rowIdx, $cells, $height = 20)
    {
        $xml = '<row r="' . $rowIdx . '" ht="' . $height . '" customHeight="1">';
        foreach ($cells as $colIdx => $cell) {
            $ref = $this->colLetter($colIdx) . $rowIdx;
            $s   = isset($cell['s']) ? (int)$cell['s'] : 0;
            $t   = isset($cell['t']) ? $cell['t'] : 's';
            if ($t === 'n') {
                $xml .= '<c r="' . $ref . '" s="' . $s . '"><v>' . $cell['v'] . '</v></c>';
            } else {
                $xml .= '<c r="' . $ref . '" s="' . $s . '" t="inlineStr"><is><t xml:space="preserve">' . $this->xmlEsc($cell['v']) . '</t></is></c>';
            }
        }
        $xml .= '</row>';
        return $xml;
    }
}
