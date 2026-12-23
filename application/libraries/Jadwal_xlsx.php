<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Native Office Open XML (.xlsx) generator untuk Jadwal Pencak Silat
 * - Multi-sheet (pisah Jurus, Tanding, Gelanggang)
 * - Kop lengkap dengan Logo Kiri & Logo Kanan tertanam di setiap sheet
 * - Font Times New Roman 11pt, Shrink to Fit, tinggi baris 0.27" (19.5 pt)
 * - Rumus Excel dinamis (=A{baris}) untuk nomor PEMENANG PARTAI
 * - Print_Titles otomatis agar Kop berulang di setiap halaman cetak Excel
 */
class Jadwal_xlsx
{
    private function xmlEsc($str)
    {
        $s = str_replace(array("\r\n", "\r"), "\n", (string)$str);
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

    private function resolveLogoFile($relPath)
    {
        $rel = trim((string)$relPath);
        if ($rel === '') return null;
        $rel = ltrim(str_replace('\\', '/', $rel), '/');
        $full = rtrim(str_replace('\\', '/', FCPATH), '/') . '/' . $rel;
        if (!is_file($full) || !is_readable($full)) {
            return null;
        }
        $info = @getimagesize($full);
        if (!$info || empty($info[0]) || empty($info[1])) {
            return null;
        }
        $mime = isset($info['mime']) ? strtolower($info['mime']) : '';
        $extMap = array(
            'image/png'  => 'png',
            'image/jpeg' => 'jpeg',
            'image/jpg'  => 'jpeg',
            'image/gif'  => 'gif',
        );
        if (isset($extMap[$mime])) {
            return array(
                'path'   => $full,
                'ext'    => $extMap[$mime],
                'mime'   => $mime,
                'width'  => (int)$info[0],
                'height' => (int)$info[1],
                'data'   => file_get_contents($full),
            );
        }
        // Konversi WebP ke PNG via GD jika tersedia agar didukung Excel
        if ($mime === 'image/webp' && function_exists('imagecreatefromwebp') && function_exists('imagepng')) {
            $im = @imagecreatefromwebp($full);
            if ($im) {
                ob_start();
                imagepng($im);
                $pngData = ob_get_clean();
                imagedestroy($im);
                if ($pngData) {
                    return array(
                        'path'   => $full,
                        'ext'    => 'png',
                        'mime'   => 'image/png',
                        'width'  => (int)$info[0],
                        'height' => (int)$info[1],
                        'data'   => $pngData,
                    );
                }
            }
        }
        return null;
    }

    private function extractHexColors($css)
    {
        $colors = array();
        $str = (string)$css;
        if (preg_match_all('/#([0-9a-fA-F]{6}|[0-9a-fA-F]{3})\b/', $str, $m)) {
            foreach ($m[1] as $hex) {
                if (strlen($hex) === 3) {
                    $hex = $hex[0] . $hex[0] . $hex[1] . $hex[1] . $hex[2] . $hex[2];
                }
                $colors[] = 'FF' . strtoupper($hex);
            }
        }
        return $colors;
    }

    private function cssColorToArgb($css, $fallback = 'FF0F172A')
    {
        $hexes = $this->extractHexColors($css);
        if (!empty($hexes)) {
            return $hexes[0];
        }
        $s = strtolower(trim((string)$css));
        if ($s === 'white') return 'FFFFFFFF';
        if ($s === 'black') return 'FF000000';
        return $fallback;
    }

    private function cssBorderStyle($css, $default = 'medium')
    {
        $s = strtolower(trim((string)$css));
        if ($s === '' || $s === 'none') return '';
        if (strpos($s, 'double') !== FALSE) return 'double';
        if (preg_match('/(\d+(?:\.\d+)?)px/', $s, $m)) {
            $px = (float)$m[1];
            if ($px >= 4) return 'thick';
            if ($px >= 1.5) return 'medium';
            return 'thin';
        }
        return $default;
    }

    private function interpolateGradient($colors, $steps = 6)
    {
        if (empty($colors)) {
            return array_fill(0, $steps, 'FF0F172A');
        }
        $n = count($colors);
        if ($n === 1) {
            return array_fill(0, $steps, $colors[0]);
        }
        $out = array();
        for ($i = 0; $i < $steps; $i++) {
            $pos = ($steps > 1) ? ($i * ($n - 1) / ($steps - 1)) : 0;
            $idxA = (int)floor($pos);
            $idxB = min($n - 1, $idxA + 1);
            $frac = $pos - $idxA;
            $cA = substr($colors[$idxA], 2);
            $cB = substr($colors[$idxB], 2);
            $r = (int)round(hexdec(substr($cA, 0, 2)) * (1 - $frac) + hexdec(substr($cB, 0, 2)) * $frac);
            $g = (int)round(hexdec(substr($cA, 2, 2)) * (1 - $frac) + hexdec(substr($cB, 2, 2)) * $frac);
            $b = (int)round(hexdec(substr($cA, 4, 2)) * (1 - $frac) + hexdec(substr($cB, 4, 2)) * $frac);
            $out[] = sprintf('FF%02X%02X%02X', $r, $g, $b);
        }
        return $out;
    }

    private function resolveKopTheme($active_turnamen)
    {
        $catalog = function_exists('kop_templates_catalog') ? kop_templates_catalog() : array();
        $key     = function_exists('get_kop_template_key') ? get_kop_template_key($active_turnamen) : 'classic_ipsi';
        $t       = isset($catalog[$key]) ? $catalog[$key] : array();

        $accentHeight = isset($t['accent_height']) ? strtolower(trim((string)$t['accent_height'])) : '5px';
        $accentBg     = isset($t['accent_bg']) ? trim((string)$t['accent_bg']) : 'linear-gradient(90deg, #991b1b 0%, #dc2626 35%, #d97706 50%, #0f172a 65%, #1d4ed8 100%)';
        $hasAccent    = ($accentHeight !== '0px' && $accentHeight !== '0' && strtolower($accentBg) !== 'transparent' && $accentBg !== '');
        $accentColors = $hasAccent ? $this->extractHexColors($accentBg) : array();
        if ($hasAccent && empty($accentColors)) {
            $hasAccent = FALSE;
        }
        $accentStops = $hasAccent ? $this->interpolateGradient($accentColors, 6) : array_fill(0, 6, 'FFFFFFFF');

        $bodyBg      = $this->cssColorToArgb(isset($t['body_bg']) ? $t['body_bg'] : '#ffffff', 'FFFFFFFF');
        $eyebrowCol  = $this->cssColorToArgb(isset($t['eyebrow_color']) ? $t['eyebrow_color'] : '#b91c1c', 'FFB91C1C');
        $eyebrowBgRaw = isset($t['eyebrow_bg']) ? trim((string)$t['eyebrow_bg']) : 'transparent';
        $eyebrowHexes = $this->extractHexColors($eyebrowBgRaw);
        $hasEyebrowPill = (!empty($eyebrowHexes) && strtolower($eyebrowBgRaw) !== 'transparent');
        $eyebrowBg   = $hasEyebrowPill ? $eyebrowHexes[0] : $bodyBg;

        $titleCol    = $this->cssColorToArgb(isset($t['title_color']) ? $t['title_color'] : '#0f172a', 'FF0F172A');
        $subCol      = $this->cssColorToArgb(isset($t['sub_color']) ? $t['sub_color'] : '#334155', 'FF334155');
        $dividerCol  = $this->cssColorToArgb(isset($t['divider_color']) ? $t['divider_color'] : '#d97706', 'FFD97706');

        $borderCss   = isset($t['border']) ? (string)$t['border'] : '2px solid #0f172a';
        $borderStyle = $this->cssBorderStyle($borderCss, 'medium');
        $borderCol   = ($borderStyle !== '') ? $this->cssColorToArgb($borderCss, 'FF0F172A') : '';

        $borderLeftCss   = isset($t['border_left']) ? trim((string)$t['border_left']) : '';
        $borderLeftStyle = ($borderLeftCss !== '') ? $this->cssBorderStyle($borderLeftCss, 'thick') : $borderStyle;
        $borderLeftCol   = ($borderLeftCss !== '') ? $this->cssColorToArgb($borderLeftCss, $borderCol ?: 'FF0F172A') : $borderCol;

        $borderRightCss   = isset($t['border_right']) ? trim((string)$t['border_right']) : '';
        $borderRightStyle = ($borderRightCss !== '') ? $this->cssBorderStyle($borderRightCss, 'thick') : $borderStyle;
        $borderRightCol   = ($borderRightCss !== '') ? $this->cssColorToArgb($borderRightCss, $borderCol ?: 'FF0F172A') : $borderCol;

        $bottomBarCss   = isset($t['bottom_bar']) ? trim((string)$t['bottom_bar']) : 'none';
        $hasBottomBar   = ($bottomBarCss !== '' && strtolower($bottomBarCss) !== 'none');
        $bottomBarStyle = $hasBottomBar ? $this->cssBorderStyle($bottomBarCss, 'medium') : 'medium';
        $bottomBarCol   = $hasBottomBar ? $this->cssColorToArgb($bottomBarCss, 'FFD97706') : 'FFD97706';

        $textAlign = (isset($t['text_align']) && strtolower((string)$t['text_align']) === 'left') ? 'left' : 'center';
        $fontFamRaw = isset($t['font_family']) ? strtolower((string)$t['font_family']) : '';
        $kopFont   = (strpos($fontFamRaw, 'georgia') !== FALSE || strpos($fontFamRaw, 'times') !== FALSE) ? 'Georgia' : 'Arial Narrow';

        return array(
            'key'                => $key,
            'has_accent'         => $hasAccent,
            'accent_stops'       => $accentStops,
            'body_bg'            => $bodyBg,
            'eyebrow_color'      => $eyebrowCol,
            'has_eyebrow_pill'   => $hasEyebrowPill,
            'eyebrow_bg'         => $eyebrowBg,
            'title_color'        => $titleCol,
            'sub_color'          => $subCol,
            'divider_color'      => $dividerCol,
            'border_style'       => $borderStyle,
            'border_color'       => $borderCol,
            'border_left_style'  => $borderLeftStyle,
            'border_left_color'  => $borderLeftCol,
            'border_right_style' => $borderRightStyle,
            'border_right_color' => $borderRightCol,
            'has_bottom_bar'     => $hasBottomBar,
            'bottom_bar_style'   => $bottomBarStyle,
            'bottom_bar_color'   => $bottomBarCol,
            'text_align'         => $textAlign,
            'kop_font'           => $kopFont,
        );
    }

    public function build($data)
    {
        if (!class_exists('ZipArchive')) {
            show_error('Ekstensi PHP ZipArchive tidak aktif. Aktifkan extension=zip di php.ini.');
            return '';
        }

        $active_turnamen = isset($data['active_turnamen']) ? $data['active_turnamen'] : null;
        $kat_pool_set    = isset($data['kat_pool_set']) ? $data['kat_pool_set'] : array();
        $sheets          = !empty($data['excel_sheets']) ? $data['excel_sheets'] : array(
            array('name' => 'JADWAL', 'type' => 'empty', 'arena_label' => '', 'blocks' => array(), 'rows' => array(), 'feeder_no_map' => array())
        );

        // Siapkan metadata Kop
        $bulanShort = array(1=>'JAN',2=>'FEB',3=>'MAR',4=>'APR',5=>'MEI',6=>'JUN',7=>'JUL',8=>'AGU',9=>'SEP',10=>'OKT',11=>'NOV',12=>'DES');
        $tglRange = '';
        if (!empty($active_turnamen->tanggal_mulai)) {
            $ts1 = strtotime($active_turnamen->tanggal_mulai);
            $ts2 = !empty($active_turnamen->tanggal_selesai) ? strtotime($active_turnamen->tanggal_selesai) : $ts1;
            if ($ts1 && $ts2) {
                if (date('Y-m', $ts1) === date('Y-m', $ts2)) {
                    $d1 = (int)date('j', $ts1); $d2 = (int)date('j', $ts2);
                    $tglRange = ($d1 === $d2) ? ($d1 . ' ' . $bulanShort[(int)date('n', $ts2)] . ' ' . date('Y', $ts2)) : ($d1 . ' - ' . $d2 . ' ' . $bulanShort[(int)date('n', $ts2)] . ' ' . date('Y', $ts2));
                } else {
                    $tglRange = date('j', $ts1) . ' ' . $bulanShort[(int)date('n', $ts1)] . ' - ' . date('j', $ts2) . ' ' . $bulanShort[(int)date('n', $ts2)] . ' ' . date('Y', $ts2);
                }
            }
        }
        $b1 = (!empty($active_turnamen) && !empty($active_turnamen->nama)) ? strtoupper(trim((string)$active_turnamen->nama)) : 'KEJUARAAN PENCAK SILAT';
        $b2 = (!empty($active_turnamen) && !empty($active_turnamen->nama_baris_2)) ? strtoupper(trim((string)$active_turnamen->nama_baris_2)) : '';
        $eventNama   = ($b2 !== '') ? ($b1 . "\n" . $b2) : $b1;
        $hasTwoLineTitle = ($b2 !== '');
        $eventTempat = !empty($active_turnamen->tempat) ? strtoupper($active_turnamen->tempat) : '';
        $eventSub    = trim($eventTempat . ($eventTempat && $tglRange ? ' ' : '') . $tglRange);
        $kopEyebrow  = 'JADWAL PERTANDINGAN';
        $kopTheme    = $this->resolveKopTheme($active_turnamen);

        $logoLeft  = !empty($active_turnamen->logo_1) ? $this->resolveLogoFile($active_turnamen->logo_1) : null;
        $logoRight = !empty($active_turnamen->logo_2) ? $this->resolveLogoFile($active_turnamen->logo_2)
                   : (!empty($active_turnamen->logo_3) ? $this->resolveLogoFile($active_turnamen->logo_3) : null);

        $tmpFile = tempnam(sys_get_temp_dir(), 'ps_xlsx_');
        $zip = new ZipArchive();
        if ($zip->open($tmpFile, ZipArchive::OVERWRITE) !== TRUE) {
            show_error('Gagal membuat file temporary XLSX.');
            return '';
        }

        // Media files
        $mediaExtSet = array();
        $logoLeftMedia  = null;
        $logoRightMedia = null;
        if ($logoLeft) {
            $logoLeftMedia = 'logo_left.' . $logoLeft['ext'];
            $zip->addFromString('xl/media/' . $logoLeftMedia, $logoLeft['data']);
            $mediaExtSet[$logoLeft['ext']] = $logoLeft['mime'];
        }
        if ($logoRight) {
            $logoRightMedia = 'logo_right.' . $logoRight['ext'];
            $zip->addFromString('xl/media/' . $logoRightMedia, $logoRight['data']);
            $mediaExtSet[$logoRight['ext']] = $logoRight['mime'];
        }
        $hasLogos = ($logoLeftMedia !== null || $logoRightMedia !== null);

        $sheetDefs = array();
        $printTitles = array();

        foreach ($sheets as $sIdx => $sh) {
            $sheetNo = $sIdx + 1;
            $built = $this->buildSheetXml($sh, $kopEyebrow, $eventNama, $eventSub, $kat_pool_set, $hasLogos, $kopTheme, $hasTwoLineTitle);
            $zip->addFromString('xl/worksheets/sheet' . $sheetNo . '.xml', $built['xml']);

            if ($hasLogos) {
                $zip->addFromString('xl/worksheets/_rels/sheet' . $sheetNo . '.xml.rels', $this->buildSheetRelsXml($sheetNo));
                $zip->addFromString('xl/drawings/drawing' . $sheetNo . '.xml', $this->buildDrawingXml($built['total_cols'], $logoLeft, $logoRight, $kopTheme, $hasTwoLineTitle));
                $zip->addFromString('xl/drawings/_rels/drawing' . $sheetNo . '.xml.rels', $this->buildDrawingRelsXml($logoLeftMedia, $logoRightMedia));
            }

            $sheetDefs[] = array('id' => $sheetNo, 'name' => $sh['name']);
            $escapedTitleName = str_replace("'", "''", $sh['name']);
            $printTitles[] = array(
                'localSheetId' => $sIdx,
                'ref'          => "'" . $escapedTitleName . "'!\$1:\$" . $built['kop_end_row'],
            );
        }

        $zip->addFromString('[Content_Types].xml', $this->buildContentTypesXml(count($sheetDefs), $hasLogos, $mediaExtSet));
        $zip->addFromString('_rels/.rels', $this->buildRootRelsXml());
        $zip->addFromString('xl/workbook.xml', $this->buildWorkbookXml($sheetDefs, $printTitles));
        $zip->addFromString('xl/_rels/workbook.xml.rels', $this->buildWorkbookRelsXml(count($sheetDefs)));
        $zip->addFromString('xl/styles.xml', $this->buildStylesXml($kopTheme));
        $zip->close();

        $binary = file_get_contents($tmpFile);
        @unlink($tmpFile);
        return $binary;
    }

    private function buildSheetXml($sh, $kopEyebrow, $eventNama, $eventSub, $kat_pool_set, $hasLogos, $kopTheme = array(), $hasTwoLineTitle = FALSE)
    {
        $isTanding = ($sh['type'] === 'tanding');
        $totalCols = $isTanding ? 7 : 6;
        $lastCol   = $this->colLetter($totalCols);
        $rowH      = '23';

        $rowsXml = '';
        $merges  = array();
        $rNum    = 0;

        $addRow = function($cellsXml, $height = '23') use (&$rowsXml, &$rNum) {
            $rNum++;
            $rowsXml .= '<row r="' . $rNum . '" ht="' . $height . '" customHeight="1">' . $cellsXml . '</row>';
            return $rNum;
        };

        $strCell = function($colIdx, $rowIdx, $text, $styleId) {
            $ref = $this->colLetter($colIdx) . $rowIdx;
            $val = $this->xmlEsc($text);
            return '<c r="' . $ref . '" s="' . $styleId . '" t="inlineStr"><is><t xml:space="preserve">' . $val . '</t></is></c>';
        };

        $numCell = function($colIdx, $rowIdx, $num, $styleId) {
            $ref = $this->colLetter($colIdx) . $rowIdx;
            return '<c r="' . $ref . '" s="' . $styleId . '"><v>' . (int)$num . '</v></c>';
        };

        $formulaCell = function($colIdx, $rowIdx, $formula, $cachedVal, $styleId) {
            $ref = $this->colLetter($colIdx) . $rowIdx;
            return '<c r="' . $ref . '" s="' . $styleId . '"><f>' . $this->xmlEsc($formula) . '</f><v>' . $this->xmlEsc($cachedVal) . '</v></c>';
        };

        $blankStyledRow = function($rowIdx, $styleId) use ($totalCols) {
            $out = '';
            for ($c = 1; $c <= $totalCols; $c++) {
                $out .= '<c r="' . $this->colLetter($c) . $rowIdx . '" s="' . $styleId . '"/>';
            }
            return $out;
        };

        // ================= KOP KEJUARAAN (Dinamis mengikuti Template Kop Turnamen) =================
        $hasArenaBar    = !empty($sh['arena_label']);
        $hasAccent      = !isset($kopTheme['has_accent']) || !empty($kopTheme['has_accent']);
        $hasEyebrowPill = !empty($kopTheme['has_eyebrow_pill']);

        // Baris 1 (opsional): Pita aksen gradien / solid sesuai template Kop
        if ($hasAccent) {
            $r1 = $rNum + 1;
            $gradStyles7 = array(21, 22, 23, 24, 25, 26, 26);
            $gradStyles6 = array(21, 22, 23, 24, 25, 26);
            $gMap = $isTanding ? $gradStyles7 : $gradStyles6;
            $c1 = '';
            for ($c = 1; $c <= $totalCols; $c++) {
                $stId = $gMap[$c - 1];
                if ($c === 1) $stId = 27; // kiri + atas border
                elseif ($c === $totalCols) $stId = 28; // kanan + atas border
                $c1 .= '<c r="' . $this->colLetter($c) . $r1 . '" s="' . $stId . '"/>';
            }
            $addRow($c1, '6');
        }

        // Helper baris Kop berbingkai kiri/kanan sesuai template
        $makeKopRow = function($rowIdx, $text, $midStyle, $leftStyle, $rightStyle) use ($totalCols, $strCell) {
            $out = $strCell(1, $rowIdx, $text, $leftStyle);
            for ($c = 2; $c < $totalCols; $c++) {
                $out .= '<c r="' . $this->colLetter($c) . $rowIdx . '" s="' . $midStyle . '"/>';
            }
            $out .= '<c r="' . $this->colLetter($totalCols) . $rowIdx . '" s="' . $rightStyle . '"/>';
            return $out;
        };

        // Baris Eyebrow (JADWAL PERTANDINGAN)
        $r2 = $rNum + 1;
        $eyMid   = $hasAccent ? 29 : 49;
        $eyLeft  = $hasAccent ? 30 : 50;
        $eyRight = $hasAccent ? 31 : 51;
        if ($hasEyebrowPill) {
            $pillStart = $isTanding ? 3 : 2;
            $pillEnd   = $isTanding ? 5 : 5;
            $pillStyle = $hasAccent ? 48 : 52;
            $c2 = '';
            for ($c = 1; $c <= $totalCols; $c++) {
                if ($c < $pillStart) {
                    $stId = ($c === 1) ? $eyLeft : $eyMid;
                    $c2 .= '<c r="' . $this->colLetter($c) . $r2 . '" s="' . $stId . '"/>';
                } elseif ($c === $pillStart) {
                    $c2 .= $strCell($c, $r2, $kopEyebrow, $pillStyle);
                } elseif ($c <= $pillEnd) {
                    $c2 .= '<c r="' . $this->colLetter($c) . $r2 . '" s="' . $pillStyle . '"/>';
                } else {
                    $stId = ($c === $totalCols) ? $eyRight : $eyMid;
                    $c2 .= '<c r="' . $this->colLetter($c) . $r2 . '" s="' . $stId . '"/>';
                }
            }
            $addRow($c2, '19');
            $merges[] = $this->colLetter($pillStart) . $r2 . ':' . $this->colLetter($pillEnd) . $r2;
        } else {
            $addRow($makeKopRow($r2, $kopEyebrow, $eyMid, $eyLeft, $eyRight), '17');
            $merges[] = 'A' . $r2 . ':' . $lastCol . $r2;
        }

        // Baris Judul Utama Kejuaraan (mendukung 1 atau 2 baris judul)
        $r3 = $rNum + 1;
        $addRow($makeKopRow($r3, $eventNama, 32, 33, 34), $hasTwoLineTitle ? '38' : '24');
        $merges[] = 'A' . $r3 . ':' . $lastCol . $r3;

        // Baris Garis pemisah dengan wajik (──────── ◆ ────────)
        $r4 = $rNum + 1;
        $addRow($makeKopRow($r4, '──────────────  ◆  ──────────────', 35, 36, 37), '14');
        $merges[] = 'A' . $r4 . ':' . $lastCol . $r4;

        // Baris Lokasi & Tanggal
        $r5 = $rNum + 1;
        if ($hasArenaBar) {
            $addRow($makeKopRow($r5, $eventSub, 38, 39, 40), '18');
        } else {
            $addRow($makeKopRow($r5, $eventSub, 41, 42, 43), '18');
        }
        $merges[] = 'A' . $r5 . ':' . $lastCol . $r5;

        // Baris 6 (opsional): Bar Gelanggang (Navy gelap + Badge Merah di tengah + garis atas oranye)
        if ($hasArenaBar) {
            $r6 = $rNum + 1;
            $badgeStart = $isTanding ? 3 : 2;
            $badgeEnd   = $isTanding ? 5 : 5;
            $c6 = '';
            for ($c = 1; $c <= $totalCols; $c++) {
                if ($c < $badgeStart) {
                    $stId = ($c === 1) ? 44 : 45; // navy + top amber + bottom navy (+ left navy for col 1)
                    $c6 .= '<c r="' . $this->colLetter($c) . $r6 . '" s="' . $stId . '"/>';
                } elseif ($c === $badgeStart) {
                    $c6 .= $strCell($c, $r6, $sh['arena_label'], 46); // merah + putih bold + top amber + bottom navy
                } elseif ($c <= $badgeEnd) {
                    $c6 .= '<c r="' . $this->colLetter($c) . $r6 . '" s="46"/>';
                } else {
                    $stId = ($c === $totalCols) ? 47 : 45; // navy + top amber + bottom navy (+ right navy for lastCol)
                    $c6 .= '<c r="' . $this->colLetter($c) . $r6 . '" s="' . $stId . '"/>';
                }
            }
            $addRow($c6, '22');
            $merges[] = $this->colLetter($badgeStart) . $r6 . ':' . $this->colLetter($badgeEnd) . $r6;
        }

        // Baris spasi pemisah setelah Kop (ikut masuk Print_Titles agar tidak mepet di halaman cetak ke-2 dst.)
        $addRow('', '14');
        $kopEndRow = $rNum;

        // ================= ISI SHEET =================
        if ($sh['type'] === 'jurus') {
            foreach ($sh['blocks'] as $blk) {
                // Judul Pool
                $rT = $rNum + 1;
                $cT = $strCell(1, $rT, $blk['title'], 6);
                $addRow($cT, $rowH);
                $merges[] = 'A' . $rT . ':F' . $rT;

                // Header 6 kolom
                $rH = $rNum + 1;
                $cH = $strCell(1, $rH, 'PARTAI', 7)
                    . $strCell(2, $rH, 'NAMA', 7)
                    . $strCell(3, $rH, 'KONTINGEN', 7)
                    . $strCell(4, $rH, 'WAKTU', 7)
                    . $strCell(5, $rH, 'NILAI', 7)
                    . $strCell(6, $rH, 'KET', 7);
                $addRow($cH, $rowH);

                foreach ($blk['items'] as $row) {
                    $rawLabel = trim((string)$row->sudut_biru_label);
                    $namaAtlet = $rawLabel;
                    $kontingen = !empty($row->biru_kontingen_nama) ? trim((string)$row->biru_kontingen_nama) : '';
                    $stripped = FALSE;
                    foreach (array($row->biru_kontingen_singkatan, $row->biru_kontingen_nama) as $kCand) {
                        $kCand = trim((string)$kCand);
                        if ($kCand !== '' && substr($rawLabel, -strlen(' (' . $kCand . ')')) === ' (' . $kCand . ')') {
                            $namaAtlet = trim(substr($rawLabel, 0, -strlen(' (' . $kCand . ')')));
                            $stripped = TRUE;
                            break;
                        }
                    }
                    if (!$stripped && preg_match('/^(.*)\s+\(([^()]+)\)$/', $rawLabel, $m)) {
                        $namaAtlet = trim($m[1]);
                        if ($kontingen === '') $kontingen = trim($m[2]);
                    }
                    $members = array_values(array_filter(array_map('trim', explode(' / ', $namaAtlet)), function($v){ return $v !== ''; }));
                    if (empty($members)) $members = array($namaAtlet);
                    $mCount = count($members);
                    $startR = $rNum + 1;

                    foreach ($members as $mIdx => $mName) {
                        $curR = $rNum + 1;
                        if ($mIdx === 0) {
                            $cR = $numCell(1, $curR, (int)$row->_exp_no, 8)
                                . $strCell(2, $curR, strtoupper($mName), 8)
                                . $strCell(3, $curR, strtoupper($kontingen), 8)
                                . $strCell(4, $curR, '', 8)
                                . $strCell(5, $curR, '', 8)
                                . $strCell(6, $curR, '', 8);
                        } else {
                            $cR = '<c r="A' . $curR . '" s="8"/>'
                                . $strCell(2, $curR, strtoupper($mName), 8)
                                . '<c r="C' . $curR . '" s="8"/>'
                                . '<c r="D' . $curR . '" s="8"/>'
                                . '<c r="E' . $curR . '" s="8"/>'
                                . '<c r="F' . $curR . '" s="8"/>';
                        }
                        $addRow($cR, $rowH);
                    }
                    if ($mCount > 1) {
                        $endR = $startR + $mCount - 1;
                        $merges[] = 'A' . $startR . ':A' . $endR;
                        $merges[] = 'C' . $startR . ':C' . $endR;
                        $merges[] = 'D' . $startR . ':D' . $endR;
                        $merges[] = 'E' . $startR . ':E' . $endR;
                        $merges[] = 'F' . $startR . ':F' . $endR;
                    }
                }
                // 1 baris kosong antar pool
                $addRow('', '10');
            }
        } elseif ($sh['type'] === 'tanding') {
            // Header 7 kolom — ikut masuk Print_Titles agar berulang di tiap lembar!
            $rH = $rNum + 1;
            $cH = $strCell(1, $rH, 'PARTAI', 9)
                . $strCell(2, $rH, 'BABAK', 9)
                . $strCell(3, $rH, 'BIRU', 10)
                . $strCell(4, $rH, 'KATEGORI / KELAS', 9)
                . $strCell(5, $rH, 'MERAH', 11)
                . $strCell(6, $rH, 'NILAI', 12)
                . $strCell(7, $rH, 'NILAI', 13);
            $addRow($cH, $rowH);
            $kopEndRow = $rH;

            // Pre-map nomor baris Excel (A{row}) tiap partai untuk rumus =A{row} pada PEMENANG PARTAI!
            $shFeederMap  = isset($sh['feeder_no_map']) ? $sh['feeder_no_map'] : array();
            $feederRowMap = array();
            $partaiRowMap = array();
            $simRow = $rNum;
            foreach ($sh['rows'] as $row) {
                $topRowIdx = $simRow + 1;
                if ((int)$row->_exp_no > 0 && !isset($partaiRowMap[(int)$row->_exp_no])) {
                    $partaiRowMap[(int)$row->_exp_no] = $topRowIdx;
                }
                if ((int)$row->bracket_pos > 0) {
                    $fKey = (int)$row->kategori_id . '_' . max(1, (int)$row->pool_no) . '_' . max(1, (int)$row->babak_order) . '_' . (int)$row->bracket_pos;
                    $feederRowMap[$fKey] = $topRowIdx;
                }
                $simRow += 2;
            }

            foreach ($sh['rows'] as $row) {
                if (isset($row->_raw_babak)) {
                    $babakDisplay = trim((string)$row->_raw_babak);
                } else {
                    $babakClean = preg_replace('/\s+Pool\s+\d+$/i', '', trim((string)$row->babak));
                    $babakUpper = strtoupper($babakClean);
                    if (strpos($babakUpper, 'PERTIGAPULUHDUA') !== FALSE) $babakDisplay = '1/32 Final';
                    elseif (strpos($babakUpper, 'PERENAMBELAS') !== FALSE) $babakDisplay = '1/16 Final';
                    elseif (strpos($babakUpper, 'PERDELAPAN') !== FALSE) $babakDisplay = '1/8 Final';
                    elseif (strpos($babakUpper, 'PEREMPAT') !== FALSE) $babakDisplay = '1/4 Final';
                    elseif (strpos($babakUpper, 'SEMI FINAL') !== FALSE) $babakDisplay = 'Semi Final';
                    elseif ($babakUpper === 'FINAL') $babakDisplay = 'Final';
                    else $babakDisplay = ucwords(strtolower($babakClean));
                }

                $parseCorner = function($side, $pid, $rawLabel, $kontDb) use ($row, $shFeederMap, $feederRowMap, $partaiRowMap) {
                    $raw = trim((string)$rawLabel);
                    if (empty($pid) && stripos($raw, 'Pemenang') !== FALSE) {
                        $prevOrder = max(1, (int)$row->babak_order) - 1;
                        $bpos = (int)$row->bracket_pos;
                        $fPos = ($side === 'biru') ? ($bpos * 2 - 1) : ($bpos * 2);
                        $fKey = (int)$row->kategori_id . '_' . max(1, (int)$row->pool_no) . '_' . $prevOrder . '_' . $fPos;
                        if ($prevOrder >= 1 && $bpos > 0 && isset($feederRowMap[$fKey])) {
                            $cached = isset($shFeederMap[$fKey]) ? (int)$shFeederMap[$fKey] : 0;
                            return array(
                                'top'         => 'PEMENANG PARTAI',
                                'bot'         => (string)$cached,
                                'bot_formula' => 'A' . $feederRowMap[$fKey],
                            );
                        }
                        // Dukungan Jadwal External: "PEMENANG PARTAI 1" atau kontingen berisi angka nomor partai
                        $refPartaiNo = 0;
                        if (preg_match('/(\d+)/', $raw, $mp)) {
                            $refPartaiNo = (int)$mp[1];
                        } elseif (is_numeric(trim((string)$kontDb)) && (int)$kontDb > 0) {
                            $refPartaiNo = (int)$kontDb;
                        }
                        if ($refPartaiNo > 0) {
                            return array(
                                'top'         => 'PEMENANG PARTAI',
                                'bot'         => (string)$refPartaiNo,
                                'bot_formula' => isset($partaiRowMap[$refPartaiNo]) ? ('A' . $partaiRowMap[$refPartaiNo]) : null,
                            );
                        }
                        return array('top' => 'PEMENANG PARTAI', 'bot' => '-', 'bot_formula' => null);
                    }
                    if (empty($pid) && stripos($raw, 'BYE') !== FALSE) {
                        return array('top' => 'BYE', 'bot' => 'BYE', 'bot_formula' => null);
                    }
                    $clean = preg_replace('/^\d+\.\s*/', '', $raw);
                    $nama = $clean; $kont = !empty($kontDb) ? trim((string)$kontDb) : '';
                    if (preg_match('/^(.*)\s+\(([^()]+)\)$/', $clean, $m)) {
                        $nama = trim($m[1]);
                        if ($kont === '') $kont = trim($m[2]);
                    }
                    return array('top' => strtoupper($nama), 'bot' => strtoupper($kont), 'bot_formula' => null);
                };

                $biru  = $parseCorner('biru', $row->sudut_biru_id, $row->sudut_biru_label, $row->biru_kontingen_nama);
                $merah = $parseCorner('merah', $row->sudut_merah_id, $row->sudut_merah_label, $row->merah_kontingen_nama);

                if (isset($row->_raw_kat_top) && trim((string)$row->_raw_kat_top) !== '') {
                    $katTop = strtoupper(trim((string)$row->_raw_kat_top));
                } else {
                    $totalPoolsKat = isset($kat_pool_set[(int)$row->kategori_id]) ? count($kat_pool_set[(int)$row->kategori_id]) : 1;
                    $kParts = array();
                    if (!empty($row->kategori_jenjang)) $kParts[] = '(' . strtoupper(trim((string)$row->kategori_jenjang)) . ')';
                    $kNamaTxt = trim((string)$row->kategori_nama);
                    $kParts[] = strtoupper($kNamaTxt);
                    if (!empty($row->kategori_gender) && stripos($kNamaTxt, $row->kategori_gender) === FALSE) $kParts[] = strtoupper(trim((string)$row->kategori_gender));
                    if ($totalPoolsKat > 1) $kParts[] = 'POOL ' . max(1, (int)$row->pool_no);
                    $katTop = implode(' ', $kParts);
                }

                if (isset($row->_raw_kat_bot) && trim((string)$row->_raw_kat_bot) !== '') {
                    $katBot = strtoupper(trim((string)$row->_raw_kat_bot));
                } else {
                    $isPrestasiRow = ($row->kategori_jenis === 'TANDING_PRESTASI') || (strtoupper((string)$row->kategori_sub) === 'PRESTASI');
                    $katBot = ($row->kategori_jenis === 'SENI') ? (!empty($row->kategori_sub) ? strtoupper(trim((string)$row->kategori_sub)) : 'JURUS BATTLE') : ($isPrestasiRow ? 'PRESTASI' : 'PEMASALAN');
                }

                // Baris atas (Nama Atlet)
                $rTop = $rNum + 1;
                $cTop = $numCell(1, $rTop, (int)$row->_exp_no, 14)
                      . $strCell(2, $rTop, $babakDisplay, 14)
                      . $strCell(3, $rTop, $biru['top'], 14)
                      . $strCell(4, $rTop, $katTop, 15)
                      . $strCell(5, $rTop, $merah['top'], 14)
                      . $strCell(6, $rTop, '', 14)
                      . $strCell(7, $rTop, '', 14);
                $addRow($cTop, $rowH);

                // Baris bawah (Kontingen atau Rumus =A{row} untuk PEMENANG PARTAI)
                $rBot = $rNum + 1;
                $biruBotCell  = !empty($biru['bot_formula'])
                    ? $formulaCell(3, $rBot, $biru['bot_formula'], $biru['bot'], 16)
                    : $strCell(3, $rBot, $biru['bot'], 16);
                $merahBotCell = !empty($merah['bot_formula'])
                    ? $formulaCell(5, $rBot, $merah['bot_formula'], $merah['bot'], 16)
                    : $strCell(5, $rBot, $merah['bot'], 16);

                $cBot = $strCell(1, $rBot, '', 16)
                      . $strCell(2, $rBot, '', 16)
                      . $biruBotCell
                      . $strCell(4, $rBot, $katBot, 20)
                      . $merahBotCell
                      . $strCell(6, $rBot, '', 16)
                      . $strCell(7, $rBot, '', 16);
                $addRow($cBot, $rowH);
            }
        }

        // Lebar kolom
        if ($isTanding) {
            $colsXml = '<cols>'
                . '<col min="1" max="1" width="9" customWidth="1"/>'
                . '<col min="2" max="2" width="13" customWidth="1"/>'
                . '<col min="3" max="3" width="32" customWidth="1"/>'
                . '<col min="4" max="4" width="26" customWidth="1"/>'
                . '<col min="5" max="5" width="32" customWidth="1"/>'
                . '<col min="6" max="6" width="9" customWidth="1"/>'
                . '<col min="7" max="7" width="9" customWidth="1"/>'
                . '</cols>';
        } else {
            $colsXml = '<cols>'
                . '<col min="1" max="1" width="10" customWidth="1"/>'
                . '<col min="2" max="2" width="38" customWidth="1"/>'
                . '<col min="3" max="3" width="35" customWidth="1"/>'
                . '<col min="4" max="4" width="12" customWidth="1"/>'
                . '<col min="5" max="5" width="12" customWidth="1"/>'
                . '<col min="6" max="6" width="11" customWidth="1"/>'
                . '</cols>';
        }

        $mergeXml = '';
        if (!empty($merges)) {
            $mergeXml = '<mergeCells count="' . count($merges) . '">';
            foreach ($merges as $mg) {
                $mergeXml .= '<mergeCell ref="' . $mg . '"/>';
            }
            $mergeXml .= '</mergeCells>';
        }

        $drawingXml = $hasLogos ? '<drawing r:id="rId1"/>' : '';

        $xml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" '
            . 'xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">'
            . '<sheetPr><pageSetUpPr fitToPage="1"/></sheetPr>'
            . '<sheetViews><sheetView workbookViewId="0"/></sheetViews>'
            . '<sheetFormatPr defaultRowHeight="19.5" customHeight="1"/>'
            . $colsXml
            . '<sheetData>' . $rowsXml . '</sheetData>'
            . $mergeXml
            . '<pageMargins left="0.35" right="0.35" top="0.4" bottom="0.4" header="0.2" footer="0.2"/>'
            . '<pageSetup paperSize="9" orientation="portrait" fitToWidth="1" fitToHeight="0"/>'
            . $drawingXml
            . '</worksheet>';

        return array(
            'xml'         => $xml,
            'total_cols'  => $totalCols,
            'kop_end_row' => $kopEndRow,
        );
    }

    private function buildStylesXml($kopTheme = array())
    {
        $kopFont     = !empty($kopTheme['kop_font']) ? $kopTheme['kop_font'] : 'Arial Narrow';
        $eyebrowCol  = !empty($kopTheme['eyebrow_color']) ? $kopTheme['eyebrow_color'] : 'FFB91C1C';
        $titleCol    = !empty($kopTheme['title_color']) ? $kopTheme['title_color'] : 'FF0F172A';
        $subCol      = !empty($kopTheme['sub_color']) ? $kopTheme['sub_color'] : 'FF334155';
        $dividerCol  = !empty($kopTheme['divider_color']) ? $kopTheme['divider_color'] : 'FFD97706';
        $bodyBg      = !empty($kopTheme['body_bg']) ? $kopTheme['body_bg'] : 'FFFFFFFF';
        $eyebrowBg   = !empty($kopTheme['eyebrow_bg']) ? $kopTheme['eyebrow_bg'] : $bodyBg;
        $accentStops = (!empty($kopTheme['accent_stops']) && count($kopTheme['accent_stops']) >= 6)
            ? $kopTheme['accent_stops']
            : array('FF991B1B', 'FFB91C1C', 'FFDC2626', 'FFD97706', 'FF0F172A', 'FF1E3A8A');
        $textAlign   = (!empty($kopTheme['text_align']) && $kopTheme['text_align'] === 'left') ? 'left' : 'center';

        $bSideTag = function($side, $style, $color) {
            if ($style === '' || $color === '') {
                return '<' . $side . '/>';
            }
            return '<' . $side . ' style="' . $style . '"><color rgb="' . $color . '"/></' . $side . '>';
        };

        $bStyle   = isset($kopTheme['border_style']) ? $kopTheme['border_style'] : 'medium';
        $bCol     = isset($kopTheme['border_color']) ? $kopTheme['border_color'] : 'FF0F172A';
        $bLStyle  = isset($kopTheme['border_left_style']) ? $kopTheme['border_left_style'] : $bStyle;
        $bLCol    = isset($kopTheme['border_left_color']) ? $kopTheme['border_left_color'] : $bCol;
        $bRStyle  = isset($kopTheme['border_right_style']) ? $kopTheme['border_right_style'] : $bStyle;
        $bRCol    = isset($kopTheme['border_right_color']) ? $kopTheme['border_right_color'] : $bCol;
        $botAStyle = !empty($kopTheme['bottom_bar_style']) ? $kopTheme['bottom_bar_style'] : 'medium';
        $botACol   = !empty($kopTheme['bottom_bar_color']) ? $kopTheme['bottom_bar_color'] : 'FFD97706';
        $hasBotBar = !empty($kopTheme['has_bottom_bar']);
        $botNStyle = $hasBotBar ? $botAStyle : $bStyle;
        $botNCol   = $hasBotBar ? $botACol : $bCol;
        $arenaBotStyle = ($bStyle !== '') ? $bStyle : 'medium';
        $arenaBotCol   = ($bCol !== '') ? $bCol : 'FF0F172A';

        $kopTop    = $bSideTag('top', $bStyle, $bCol);
        $kopLeft   = $bSideTag('left', $bLStyle, $bLCol);
        $kopRight  = $bSideTag('right', $bRStyle, $bRCol);
        $kopBotA   = $bSideTag('bottom', $botAStyle, $botACol);
        $kopTopA   = $bSideTag('top', $botAStyle, $botACol);
        $kopBotN   = $bSideTag('bottom', $botNStyle, $botNCol);
        $arenaBot  = $bSideTag('bottom', $arenaBotStyle, $arenaBotCol);

        // Semua font tabel memakai Arial Narrow & alignment Shrink to Fit; Kop mengikuti template turnamen
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
            . '<fonts count="9">'
            // 0: Arial Narrow 11 normal
            . '<font><sz val="11"/><color rgb="FF000000"/><name val="Arial Narrow"/></font>'
            // 1: Arial Narrow 11 bold hitam
            . '<font><b/><sz val="11"/><color rgb="FF000000"/><name val="Arial Narrow"/></font>'
            // 2: Eyebrow 10 bold (template)
            . '<font><b/><sz val="10"/><color rgb="' . $eyebrowCol . '"/><name val="' . $this->xmlEsc($kopFont) . '"/></font>'
            // 3: Title Kop 14 bold (template)
            . '<font><b/><sz val="14"/><color rgb="' . $titleCol . '"/><name val="' . $this->xmlEsc($kopFont) . '"/></font>'
            // 4: Meta Kop 11 bold (template)
            . '<font><b/><sz val="11"/><color rgb="' . $subCol . '"/><name val="' . $this->xmlEsc($kopFont) . '"/></font>'
            // 5: Bar Gelanggang 11 bold putih
            . '<font><b/><sz val="11"/><color rgb="FFFFFFFF"/><name val="Arial Narrow"/></font>'
            // 6: Kategori Baris Atas 10 normal hitam
            . '<font><sz val="10"/><color rgb="FF000000"/><name val="Arial Narrow"/></font>'
            // 7: Kategori Baris Bawah (PEMASALAN/PRESTASI) 10 bold hitam
            . '<font><b/><sz val="10"/><color rgb="FF000000"/><name val="Arial Narrow"/></font>'
            // 8: Divider wajik 10 bold (template)
            . '<font><b/><sz val="10"/><color rgb="' . $dividerCol . '"/><name val="' . $this->xmlEsc($kopFont) . '"/></font>'
            . '</fonts>'
            . '<fills count="19">'
            . '<fill><patternFill patternType="none"/></fill>'                                        // 0
            . '<fill><patternFill patternType="gray125"/></fill>'                                     // 1
            . '<fill><patternFill patternType="solid"><fgColor rgb="FFB91C1C"/></patternFill></fill>' // 2: badge merah gelanggang
            . '<fill><patternFill patternType="solid"><fgColor rgb="FF0F172A"/></patternFill></fill>' // 3: bar gelanggang navy
            . '<fill><patternFill patternType="solid"><fgColor rgb="FFB4C6E7"/></patternFill></fill>' // 4: header jurus pool
            . '<fill><patternFill patternType="solid"><fgColor rgb="FFFFFFFF"/></patternFill></fill>' // 5: putih data
            . '<fill><patternFill patternType="solid"><fgColor rgb="FF0070C0"/></patternFill></fill>' // 6: header biru
            . '<fill><patternFill patternType="solid"><fgColor rgb="FFFF0000"/></patternFill></fill>' // 7: header merah
            . '<fill><patternFill patternType="solid"><fgColor rgb="FF6FA8DC"/></patternFill></fill>' // 8: header nilai biru
            . '<fill><patternFill patternType="solid"><fgColor rgb="FFE06666"/></patternFill></fill>' // 9: header nilai merah
            . '<fill><patternFill patternType="solid"><fgColor rgb="FFFEF3C7"/></patternFill></fill>' // 10: highlight kuning sekontingen
            . '<fill><patternFill patternType="solid"><fgColor rgb="' . $accentStops[0] . '"/></patternFill></fill>' // 11: accent stop 1
            . '<fill><patternFill patternType="solid"><fgColor rgb="' . $accentStops[1] . '"/></patternFill></fill>' // 12: accent stop 2
            . '<fill><patternFill patternType="solid"><fgColor rgb="' . $accentStops[2] . '"/></patternFill></fill>' // 13: accent stop 3
            . '<fill><patternFill patternType="solid"><fgColor rgb="' . $accentStops[3] . '"/></patternFill></fill>' // 14: accent stop 4
            . '<fill><patternFill patternType="solid"><fgColor rgb="' . $accentStops[4] . '"/></patternFill></fill>' // 15: accent stop 5
            . '<fill><patternFill patternType="solid"><fgColor rgb="' . $accentStops[5] . '"/></patternFill></fill>' // 16: accent stop 6
            . '<fill><patternFill patternType="solid"><fgColor rgb="' . $bodyBg . '"/></patternFill></fill>'         // 17: kop body bg
            . '<fill><patternFill patternType="solid"><fgColor rgb="' . $eyebrowBg . '"/></patternFill></fill>'      // 18: kop eyebrow pill bg
            . '</fills>'
            . '<borders count="18">'
            // 0: no border
            . '<border><left/><right/><top/><bottom/><diagonal/></border>'
            // 1: kop bottom border (no arena)
            . '<border><left/><right/><top/>' . $kopBotN . '<diagonal/></border>'
            // 2: full thin black border
            . '<border><left style="thin"><color rgb="FF000000"/></left><right style="thin"><color rgb="FF000000"/></right><top style="thin"><color rgb="FF000000"/></top><bottom style="thin"><color rgb="FF000000"/></bottom><diagonal/></border>'
            // 3: battle top row
            . '<border><left style="thin"><color rgb="FF000000"/></left><right style="thin"><color rgb="FF000000"/></right><top style="thin"><color rgb="FF000000"/></top><bottom style="thin"><color rgb="FFD0D7DE"/></bottom><diagonal/></border>'
            // 4: battle bottom row
            . '<border><left style="thin"><color rgb="FF000000"/></left><right style="thin"><color rgb="FF000000"/></right><top style="thin"><color rgb="FFD0D7DE"/></top><bottom style="thin"><color rgb="FF000000"/></bottom><diagonal/></border>'
            // 5: kop top
            . '<border><left/><right/>' . $kopTop . '<bottom/><diagonal/></border>'
            // 6: kop top + left
            . '<border>' . $kopLeft . '<right/>' . $kopTop . '<bottom/><diagonal/></border>'
            // 7: kop top + right
            . '<border><left/>' . $kopRight . $kopTop . '<bottom/><diagonal/></border>'
            // 8: kop left
            . '<border>' . $kopLeft . '<right/><top/><bottom/><diagonal/></border>'
            // 9: kop right
            . '<border><left/>' . $kopRight . '<top/><bottom/><diagonal/></border>'
            // 10: kop bottom above arena
            . '<border><left/><right/><top/>' . $kopBotA . '<diagonal/></border>'
            // 11: kop left + bottom above arena
            . '<border>' . $kopLeft . '<right/><top/>' . $kopBotA . '<diagonal/></border>'
            // 12: kop right + bottom above arena
            . '<border><left/>' . $kopRight . '<top/>' . $kopBotA . '<diagonal/></border>'
            // 13: kop left + bottom (no arena)
            . '<border>' . $kopLeft . '<right/><top/>' . $kopBotN . '<diagonal/></border>'
            // 14: kop right + bottom (no arena)
            . '<border><left/>' . $kopRight . '<top/>' . $kopBotN . '<diagonal/></border>'
            // 15: bar gelanggang top + bottom
            . '<border><left/><right/>' . $kopTopA . $arenaBot . '<diagonal/></border>'
            // 16: bar gelanggang left + top + bottom
            . '<border>' . $kopLeft . '<right/>' . $kopTopA . $arenaBot . '<diagonal/></border>'
            // 17: bar gelanggang right + top + bottom
            . '<border><left/>' . $kopRight . $kopTopA . $arenaBot . '<diagonal/></border>'
            . '</borders>'
            . '<cellStyleXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellStyleXfs>'
            . '<cellXfs count="53">'
            // 0: Default
            . '<xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0"><alignment horizontal="center" vertical="center" shrinkToFit="1"/></xf>'
            // 1: Pita aksen merah kop
            . '<xf numFmtId="0" fontId="0" fillId="2" borderId="0" xfId="0" applyFill="1"/>'
            // 2: Kop eyebrow
            . '<xf numFmtId="0" fontId="2" fillId="17" borderId="0" xfId="0" applyFont="1" applyFill="1" applyAlignment="1"><alignment horizontal="' . $textAlign . '" vertical="center" shrinkToFit="1"/></xf>'
            // 3: Kop title
            . '<xf numFmtId="0" fontId="3" fillId="17" borderId="0" xfId="0" applyFont="1" applyFill="1" applyAlignment="1"><alignment horizontal="' . $textAlign . '" vertical="center" wrapText="1"/></xf>'
            // 4: Kop meta (tanggal & lokasi + garis bawah)
            . '<xf numFmtId="0" fontId="4" fillId="17" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="' . $textAlign . '" vertical="center" shrinkToFit="1"/></xf>'
            // 5: Bar Gelanggang (navy + teks putih)
            . '<xf numFmtId="0" fontId="5" fillId="3" borderId="0" xfId="0" applyFont="1" applyFill="1" applyAlignment="1"><alignment horizontal="center" vertical="center" shrinkToFit="1"/></xf>'
            // 6: Judul Pool Jurus
            . '<xf numFmtId="0" fontId="1" fillId="0" borderId="0" xfId="0" applyFont="1" applyAlignment="1"><alignment horizontal="center" vertical="center" shrinkToFit="1"/></xf>'
            // 7: Header Tabel Jurus Pool (#B4C6E7)
            . '<xf numFmtId="0" fontId="1" fillId="4" borderId="2" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center" shrinkToFit="1"/></xf>'
            // 8: Sel Data Jurus Pool
            . '<xf numFmtId="0" fontId="0" fillId="5" borderId="2" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center" shrinkToFit="1"/></xf>'
            // 9: Header Tanding standar (putih)
            . '<xf numFmtId="0" fontId="1" fillId="5" borderId="2" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center" shrinkToFit="1"/></xf>'
            // 10: Header Tanding BIRU
            . '<xf numFmtId="0" fontId="1" fillId="6" borderId="2" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center" shrinkToFit="1"/></xf>'
            // 11: Header Tanding MERAH
            . '<xf numFmtId="0" fontId="1" fillId="7" borderId="2" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center" shrinkToFit="1"/></xf>'
            // 12: Header Tanding NILAI BIRU
            . '<xf numFmtId="0" fontId="1" fillId="8" borderId="2" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center" shrinkToFit="1"/></xf>'
            // 13: Header Tanding NILAI MERAH
            . '<xf numFmtId="0" fontId="1" fillId="9" borderId="2" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center" shrinkToFit="1"/></xf>'
            // 14: Battle Baris Atas
            . '<xf numFmtId="0" fontId="0" fillId="5" borderId="3" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center" shrinkToFit="1"/></xf>'
            // 15: Battle Baris Atas Kategori
            . '<xf numFmtId="0" fontId="6" fillId="5" borderId="3" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center" shrinkToFit="1"/></xf>'
            // 16: Battle Baris Bawah
            . '<xf numFmtId="0" fontId="1" fillId="5" borderId="4" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center" shrinkToFit="1"/></xf>'
            // 17: Sekontingen Baris Atas
            . '<xf numFmtId="0" fontId="0" fillId="10" borderId="3" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center" shrinkToFit="1"/></xf>'
            // 18: Sekontingen Baris Atas Kategori
            . '<xf numFmtId="0" fontId="6" fillId="10" borderId="3" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center" shrinkToFit="1"/></xf>'
            // 19: Sekontingen Baris Bawah
            . '<xf numFmtId="0" fontId="1" fillId="10" borderId="4" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center" shrinkToFit="1"/></xf>'
            // 20: Battle Baris Bawah Kategori
            . '<xf numFmtId="0" fontId="7" fillId="5" borderId="4" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center" shrinkToFit="1"/></xf>'
            // 21..28: Pita gradien/solid baris 1 Kop (dinamis sesuai template)
            . '<xf numFmtId="0" fontId="0" fillId="11" borderId="5" xfId="0" applyFill="1" applyBorder="1"/>' // 21: stop 1
            . '<xf numFmtId="0" fontId="0" fillId="12" borderId="5" xfId="0" applyFill="1" applyBorder="1"/>' // 22: stop 2
            . '<xf numFmtId="0" fontId="0" fillId="13" borderId="5" xfId="0" applyFill="1" applyBorder="1"/>' // 23: stop 3
            . '<xf numFmtId="0" fontId="0" fillId="14" borderId="5" xfId="0" applyFill="1" applyBorder="1"/>' // 24: stop 4
            . '<xf numFmtId="0" fontId="0" fillId="15" borderId="5" xfId="0" applyFill="1" applyBorder="1"/>' // 25: stop 5
            . '<xf numFmtId="0" fontId="0" fillId="16" borderId="5" xfId="0" applyFill="1" applyBorder="1"/>' // 26: stop 6
            . '<xf numFmtId="0" fontId="0" fillId="11" borderId="6" xfId="0" applyFill="1" applyBorder="1"/>' // 27: col 1 + left/top border
            . '<xf numFmtId="0" fontId="0" fillId="16" borderId="7" xfId="0" applyFill="1" applyBorder="1"/>' // 28: lastCol + right/top border
            // 29..31: Kop Eyebrow berbingkai (body_bg)
            . '<xf numFmtId="0" fontId="2" fillId="17" borderId="0" xfId="0" applyFont="1" applyFill="1" applyAlignment="1"><alignment horizontal="' . $textAlign . '" vertical="center" shrinkToFit="1"/></xf>'
            . '<xf numFmtId="0" fontId="2" fillId="17" borderId="8" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="' . $textAlign . '" vertical="center" shrinkToFit="1"/></xf>'
            . '<xf numFmtId="0" fontId="2" fillId="17" borderId="9" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="' . $textAlign . '" vertical="center" shrinkToFit="1"/></xf>'
            // 32..34: Kop Title berbingkai (body_bg, wrapText untuk 2 baris judul)
            . '<xf numFmtId="0" fontId="3" fillId="17" borderId="0" xfId="0" applyFont="1" applyFill="1" applyAlignment="1"><alignment horizontal="' . $textAlign . '" vertical="center" wrapText="1"/></xf>'
            . '<xf numFmtId="0" fontId="3" fillId="17" borderId="8" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="' . $textAlign . '" vertical="center" wrapText="1"/></xf>'
            . '<xf numFmtId="0" fontId="3" fillId="17" borderId="9" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="' . $textAlign . '" vertical="center" wrapText="1"/></xf>'
            // 35..37: Kop Divider ◆ berbingkai (body_bg)
            . '<xf numFmtId="0" fontId="8" fillId="17" borderId="0" xfId="0" applyFont="1" applyFill="1" applyAlignment="1"><alignment horizontal="' . $textAlign . '" vertical="center" shrinkToFit="1"/></xf>'
            . '<xf numFmtId="0" fontId="8" fillId="17" borderId="8" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="' . $textAlign . '" vertical="center" shrinkToFit="1"/></xf>'
            . '<xf numFmtId="0" fontId="8" fillId="17" borderId="9" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="' . $textAlign . '" vertical="center" shrinkToFit="1"/></xf>'
            // 38..40: Kop Meta berbingkai + garis bawah di atas bar gelanggang
            . '<xf numFmtId="0" fontId="4" fillId="17" borderId="10" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="' . $textAlign . '" vertical="center" shrinkToFit="1"/></xf>'
            . '<xf numFmtId="0" fontId="4" fillId="17" borderId="11" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="' . $textAlign . '" vertical="center" shrinkToFit="1"/></xf>'
            . '<xf numFmtId="0" fontId="4" fillId="17" borderId="12" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="' . $textAlign . '" vertical="center" shrinkToFit="1"/></xf>'
            // 41..43: Kop Meta berbingkai + garis bawah penutup (tanpa bar gelanggang)
            . '<xf numFmtId="0" fontId="4" fillId="17" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="' . $textAlign . '" vertical="center" shrinkToFit="1"/></xf>'
            . '<xf numFmtId="0" fontId="4" fillId="17" borderId="13" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="' . $textAlign . '" vertical="center" shrinkToFit="1"/></xf>'
            . '<xf numFmtId="0" fontId="4" fillId="17" borderId="14" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="' . $textAlign . '" vertical="center" shrinkToFit="1"/></xf>'
            // 44..47: Bar Gelanggang (Navy pinggir + Badge Merah tengah + border template)
            . '<xf numFmtId="0" fontId="5" fillId="3" borderId="16" xfId="0" applyFont="1" applyFill="1" applyBorder="1"/>' // 44: navy kiri
            . '<xf numFmtId="0" fontId="5" fillId="3" borderId="15" xfId="0" applyFont="1" applyFill="1" applyBorder="1"/>' // 45: navy tengah
            . '<xf numFmtId="0" fontId="5" fillId="2" borderId="15" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center" shrinkToFit="1"/></xf>' // 46: badge merah tengah
            . '<xf numFmtId="0" fontId="5" fillId="3" borderId="17" xfId="0" applyFont="1" applyFill="1" applyBorder="1"/>' // 47: navy kanan
            // 48: Kop Eyebrow Pill (tengah, eyebrow_bg)
            . '<xf numFmtId="0" fontId="2" fillId="18" borderId="0" xfId="0" applyFont="1" applyFill="1" applyAlignment="1"><alignment horizontal="center" vertical="center" shrinkToFit="1"/></xf>'
            // 49..51: Kop Eyebrow TOP row saat tanpa pita aksen (borders 5, 6, 7)
            . '<xf numFmtId="0" fontId="2" fillId="17" borderId="5" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="' . $textAlign . '" vertical="center" shrinkToFit="1"/></xf>'
            . '<xf numFmtId="0" fontId="2" fillId="17" borderId="6" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="' . $textAlign . '" vertical="center" shrinkToFit="1"/></xf>'
            . '<xf numFmtId="0" fontId="2" fillId="17" borderId="7" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="' . $textAlign . '" vertical="center" shrinkToFit="1"/></xf>'
            // 52: Kop Eyebrow Pill TOP row saat tanpa pita aksen
            . '<xf numFmtId="0" fontId="2" fillId="18" borderId="5" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center" shrinkToFit="1"/></xf>'
            . '</cellXfs>'
            . '</styleSheet>';
    }

    private function buildDrawingXml($totalCols, $logoLeft, $logoRight, $kopTheme = array(), $hasTwoLineTitle = FALSE)
    {
        // Gunakan oneCellAnchor agar rasio aspek logo 100% terjaga tanpa gepeng!
        // 1 pixel = 9525 EMU; tinggi target logo Kop = 72px (685800 EMU)
        $targetH  = 72 * 9525;
        $startRow = (!isset($kopTheme['has_accent']) || !empty($kopTheme['has_accent'])) ? 1 : 0;
        $rowOffL  = $hasTwoLineTitle ? 95250 : 19050;
        $rowOffR  = $hasTwoLineTitle ? 95250 : 76200;
        $anchors  = '';
        $picId    = 1;
        $rIdx     = 1;

        if ($logoLeft) {
            $cx = (int)round(($logoLeft['width'] / max(1, $logoLeft['height'])) * $targetH);
            if ($cx > 95 * 9525) $cx = 95 * 9525;
            $anchors .= '<xdr:oneCellAnchor>'
                . '<xdr:from><xdr:col>0</xdr:col><xdr:colOff>57150</xdr:colOff><xdr:row>' . $startRow . '</xdr:row><xdr:rowOff>' . $rowOffL . '</xdr:rowOff></xdr:from>'
                . '<xdr:ext cx="' . $cx . '" cy="' . $targetH . '"/>'
                . '<xdr:pic>'
                . '<xdr:nvPicPr><xdr:cNvPr id="' . $picId++ . '" name="Logo Kiri"/><xdr:cNvPicPr><a:picLocks noChangeAspect="1"/></xdr:cNvPicPr></xdr:nvPicPr>'
                . '<xdr:blipFill><a:blip r:embed="rId' . $rIdx++ . '"/><a:stretch><a:fillRect/></a:stretch></xdr:blipFill>'
                . '<xdr:spPr><a:xfrm><a:off x="0" y="0"/><a:ext cx="' . $cx . '" cy="' . $targetH . '"/></a:xfrm><a:prstGeom prst="rect"><a:avLst/></a:prstGeom></xdr:spPr>'
                . '</xdr:pic>'
                . '<xdr:clientData/>'
                . '</xdr:oneCellAnchor>';
        }

        if ($logoRight) {
            $cx = (int)round(($logoRight['width'] / max(1, $logoRight['height'])) * $targetH);
            if ($cx > 95 * 9525) $cx = 95 * 9525;
            // Tempatkan di sisi kanan dalam bingkai Kop tanpa terpotong margin kanan
            $rightCol = ($totalCols >= 7) ? 5 : 4;
            $rightOff = ($totalCols >= 7) ? 381000 : 620000;
            $anchors .= '<xdr:oneCellAnchor>'
                . '<xdr:from><xdr:col>' . $rightCol . '</xdr:col><xdr:colOff>' . $rightOff . '</xdr:colOff><xdr:row>' . $startRow . '</xdr:row><xdr:rowOff>' . $rowOffR . '</xdr:rowOff></xdr:from>'
                . '<xdr:ext cx="' . $cx . '" cy="' . $targetH . '"/>'
                . '<xdr:pic>'
                . '<xdr:nvPicPr><xdr:cNvPr id="' . $picId++ . '" name="Logo Kanan"/><xdr:cNvPicPr><a:picLocks noChangeAspect="1"/></xdr:cNvPicPr></xdr:nvPicPr>'
                . '<xdr:blipFill><a:blip r:embed="rId' . $rIdx++ . '"/><a:stretch><a:fillRect/></a:stretch></xdr:blipFill>'
                . '<xdr:spPr><a:xfrm><a:off x="0" y="0"/><a:ext cx="' . $cx . '" cy="' . $targetH . '"/></a:xfrm><a:prstGeom prst="rect"><a:avLst/></a:prstGeom></xdr:spPr>'
                . '</xdr:pic>'
                . '<xdr:clientData/>'
                . '</xdr:oneCellAnchor>';
        }

        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<xdr:wsDr xmlns:xdr="http://schemas.openxmlformats.org/drawingml/2006/spreadsheetDrawing" '
            . 'xmlns:a="http://schemas.openxmlformats.org/drawingml/2006/main" '
            . 'xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">'
            . $anchors
            . '</xdr:wsDr>';
    }

    private function buildDrawingRelsXml($logoLeftMedia, $logoRightMedia)
    {
        $rels = '';
        $rIdx = 1;
        if ($logoLeftMedia !== null) {
            $rels .= '<Relationship Id="rId' . $rIdx++ . '" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/image" Target="../media/' . $logoLeftMedia . '"/>';
        }
        if ($logoRightMedia !== null) {
            $rels .= '<Relationship Id="rId' . $rIdx++ . '" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/image" Target="../media/' . $logoRightMedia . '"/>';
        }
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            . $rels
            . '</Relationships>';
    }

    private function buildSheetRelsXml($sheetNo)
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            . '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/drawing" Target="../drawings/drawing' . $sheetNo . '.xml"/>'
            . '</Relationships>';
    }

    private function buildWorkbookXml($sheetDefs, $printTitles)
    {
        $sheetsXml = '';
        foreach ($sheetDefs as $sd) {
            $sheetsXml .= '<sheet name="' . $this->xmlEsc($sd['name']) . '" sheetId="' . $sd['id'] . '" r:id="rId' . $sd['id'] . '"/>';
        }
        $definedXml = '';
        if (!empty($printTitles)) {
            $definedXml = '<definedNames>';
            foreach ($printTitles as $pt) {
                $definedXml .= '<definedName name="_xlnm.Print_Titles" localSheetId="' . $pt['localSheetId'] . '">' . $this->xmlEsc($pt['ref']) . '</definedName>';
            }
            $definedXml .= '</definedNames>';
        }
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" '
            . 'xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">'
            . '<sheets>' . $sheetsXml . '</sheets>'
            . $definedXml
            . '</workbook>';
    }

    private function buildWorkbookRelsXml($sheetCount)
    {
        $rels = '';
        for ($i = 1; $i <= $sheetCount; $i++) {
            $rels .= '<Relationship Id="rId' . $i . '" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet' . $i . '.xml"/>';
        }
        $rels .= '<Relationship Id="rId' . ($sheetCount + 1) . '" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/>';
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            . $rels
            . '</Relationships>';
    }

    private function buildRootRelsXml()
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            . '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/>'
            . '</Relationships>';
    }

    private function buildContentTypesXml($sheetCount, $hasLogos, $mediaExtSet)
    {
        $defaults = '<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>'
                  . '<Default Extension="xml" ContentType="application/xml"/>';
        foreach ($mediaExtSet as $ext => $mime) {
            $defaults .= '<Default Extension="' . $ext . '" ContentType="' . $mime . '"/>';
        }
        $overrides = '<Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>'
                   . '<Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/>';
        for ($i = 1; $i <= $sheetCount; $i++) {
            $overrides .= '<Override PartName="/xl/worksheets/sheet' . $i . '.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>';
            if ($hasLogos) {
                $overrides .= '<Override PartName="/xl/drawings/drawing' . $i . '.xml" ContentType="application/vnd.openxmlformats-officedocument.drawing+xml"/>';
            }
        }
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">'
            . $defaults . $overrides
            . '</Types>';
    }
}
