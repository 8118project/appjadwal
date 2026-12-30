<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Jadwal_external_model extends CI_Model
{
    public function __construct()
    {
        parent::__construct();
        $this->ensure_table();
    }

    public function ensure_table()
    {
        if (!$this->db->table_exists('ps_jadwal_external')) {
            $this->db->query("
                CREATE TABLE IF NOT EXISTS `ps_jadwal_external` (
                    `id` INT AUTO_INCREMENT PRIMARY KEY,
                    `turnamen_id` INT NOT NULL,
                    `jenis` ENUM('JURUS','TANDING') NOT NULL DEFAULT 'TANDING',
                    `gelanggang_no` INT NOT NULL DEFAULT 1,
                    `gelanggang_label` VARCHAR(60) NOT NULL DEFAULT 'Gelanggang 1',
                    `sheet_name` VARCHAR(120) DEFAULT NULL,
                    `source_file` VARCHAR(255) DEFAULT NULL,
                    `no_partai` INT NOT NULL DEFAULT 0,
                    `babak` VARCHAR(100) DEFAULT NULL,
                    `kategori_kelas` VARCHAR(200) DEFAULT NULL,
                    `kategori_sub` VARCHAR(100) DEFAULT NULL,
                    `biru_nama` VARCHAR(255) DEFAULT NULL,
                    `biru_kontingen` VARCHAR(255) DEFAULT NULL,
                    `merah_nama` VARCHAR(255) DEFAULT NULL,
                    `merah_kontingen` VARCHAR(255) DEFAULT NULL,
                    `waktu` VARCHAR(50) DEFAULT NULL,
                    `nilai` VARCHAR(50) DEFAULT NULL,
                    `keterangan` VARCHAR(255) DEFAULT NULL,
                    `row_order` INT NOT NULL DEFAULT 0,
                    `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
                    INDEX `idx_ext_turnamen_jenis_gel` (`turnamen_id`, `jenis`, `gelanggang_no`)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
            ");
        }
    }

    public function get_arena_summary($turnamen_id)
    {
        $rows = $this->db
            ->select("gelanggang_no, MAX(gelanggang_label) AS gelanggang_label,
                SUM(CASE WHEN jenis = 'JURUS' THEN 1 ELSE 0 END) AS total_jurus,
                SUM(CASE WHEN jenis = 'TANDING' THEN 1 ELSE 0 END) AS total_tanding,
                COUNT(*) AS total_partai", FALSE)
            ->from('ps_jadwal_external')
            ->where('turnamen_id', (int)$turnamen_id)
            ->group_by('gelanggang_no')
            ->order_by('gelanggang_no', 'ASC')
            ->get()
            ->result();
        return $rows;
    }

    public function get_list($turnamen_id, $filters = array())
    {
        $this->db->from('ps_jadwal_external');
        $this->db->where('turnamen_id', (int)$turnamen_id);

        if (!empty($filters['jenis']) && in_array(strtoupper($filters['jenis']), array('JURUS', 'TANDING'), TRUE)) {
            $this->db->where('jenis', strtoupper($filters['jenis']));
        }
        if (!empty($filters['gelanggang_no']) && (int)$filters['gelanggang_no'] > 0) {
            $this->db->where('gelanggang_no', (int)$filters['gelanggang_no']);
        }
        if (!empty($filters['q'])) {
            $q = trim((string)$filters['q']);
            if ($q !== '') {
                $this->db->group_start()
                    ->like('biru_nama', $q)
                    ->or_like('biru_kontingen', $q)
                    ->or_like('merah_nama', $q)
                    ->or_like('merah_kontingen', $q)
                    ->or_like('kategori_kelas', $q)
                    ->or_like('babak', $q)
                    ->or_like('sheet_name', $q)
                    ->group_end();
            }
        }

        $this->db->order_by('gelanggang_no', 'ASC');
        $this->db->order_by("FIELD(jenis, 'JURUS', 'TANDING')", '', FALSE);
        $this->db->order_by('row_order', 'ASC');
        $this->db->order_by('id', 'ASC');
        return $this->db->get()->result();
    }

    public function clear_data($turnamen_id, $jenis = '', $gelanggang_no = 0)
    {
        $this->db->where('turnamen_id', (int)$turnamen_id);
        if ($jenis !== '' && in_array(strtoupper($jenis), array('JURUS', 'TANDING'), TRUE)) {
            $this->db->where('jenis', strtoupper($jenis));
        }
        if ((int)$gelanggang_no > 0) {
            $this->db->where('gelanggang_no', (int)$gelanggang_no);
        }
        $this->db->delete('ps_jadwal_external');
        return $this->db->affected_rows();
    }

    /**
     * Ekstrak nomor gelanggang dari teks (nama sheet, judul kop, nama file, atau kolom).
     * Mengembalikan int >= 1 jika ditemukan, atau 0 jika tidak ditemukan.
     */
    private function extract_gelanggang_no($text)
    {
        $t = strtoupper(trim((string)$text));
        if ($t === '') return 0;

        // Pola eksplisit: GELANGGANG 1, GEL. 2, GEL 3, ARENA 2, LAPANGAN 4, MATRAS 1
        if (preg_match('/(?:GELANGGANG|GEL\.?|ARENA|LAPANGAN|LAP\.?|MATRAS|RING)\s*[-:_#]?\s*(\d{1,2})\b/i', $t, $m)) {
            return max(1, (int)$m[1]);
        }
        // Pola huruf: GELANGGANG A / ARENA B -> A=1, B=2, ...
        if (preg_match('/(?:GELANGGANG|GEL\.?|ARENA|LAPANGAN|MATRAS)\s*[-:_#]?\s*([A-J])\b/i', $t, $m)) {
            return ord(strtoupper($m[1])) - ord('A') + 1;
        }
        // Pola singkat: G1, G2, G-3, G_4
        if (preg_match('/(?:^|[\s_\-\(\[])G\s*[-_]?(\d{1,2})(?:$|[\s_\-\)\]])/i', $t, $m)) {
            return max(1, (int)$m[1]);
        }
        // Jika murni angka kecil (1..20)
        if (preg_match('/^\d{1,2}$/', $t)) {
            $n = (int)$t;
            if ($n >= 1 && $n <= 20) return $n;
        }
        // Jika murni 1 huruf A..J
        if (preg_match('/^[A-J]$/', $t)) {
            return ord($t) - ord('A') + 1;
        }
        return 0;
    }

    private function format_gelanggang_label($no)
    {
        $n = max(1, (int)$no);
        return 'Gelanggang ' . $n;
    }

    private function clean_cell($val)
    {
        if ($val === null || $val === false) return '';
        $s = str_replace(array("\xc2\xa0", "\r\n", "\r"), array(' ', "\n", "\n"), (string)$val);
        return trim($s);
    }

    private function split_name_kontingen($text)
    {
        $raw = $this->clean_cell($text);
        if ($raw === '') return array('nama' => '', 'kontingen' => '');
        // Jika format "NAMA (KONTINGEN)"
        if (preg_match('/^(.*?)\s+\(([^()]+)\)$/', $raw, $m)) {
            return array('nama' => trim($m[1]), 'kontingen' => trim($m[2]));
        }
        return array('nama' => $raw, 'kontingen' => '');
    }

    /**
     * Baca seluruh baris worksheet secara aman terhadap rumus Excel di PHP 7.4+/8.x.
     * Memprioritaskan nilai cache (getOldCalculatedValue) untuk sel rumus agar tidak error pada PHPExcel Calculation.
     */
    private function read_worksheet_rows($ws)
    {
        $rows = array();
        $highestRow = (int)$ws->getHighestRow();
        $highestColStr = $ws->getHighestColumn();
        if ($highestRow < 1 || $highestColStr === '') {
            return $rows;
        }
        $highestColIdx = PHPExcel_Cell::columnIndexFromString($highestColStr);
        // Batasi kolom maksimum agar file dengan kolom kosong panjang tetap cepat
        if ($highestColIdx > 40) {
            $highestColIdx = 40;
        }

        for ($r = 1; $r <= $highestRow; $r++) {
            $rowData = array();
            for ($c = 0; $c < $highestColIdx; $c++) {
                $colLet = PHPExcel_Cell::stringFromColumnIndex($c);
                $cell = $ws->getCellByColumnAndRow($c, $r, FALSE);
                if ($cell === null) {
                    $rowData[$colLet] = null;
                    continue;
                }
                $rawVal = $cell->getValue();
                if ($rawVal instanceof PHPExcel_RichText) {
                    $rowData[$colLet] = $rawVal->getPlainText();
                } elseif (is_string($rawVal) && strlen($rawVal) > 1 && $rawVal[0] === '=') {
                    $oldVal = $cell->getOldCalculatedValue();
                    if ($oldVal !== null && $oldVal !== '') {
                        $rowData[$colLet] = $oldVal;
                    } else {
                        try {
                            $rowData[$colLet] = @$cell->getCalculatedValue();
                        } catch (Exception $e) {
                            $rowData[$colLet] = $rawVal;
                        }
                    }
                } else {
                    $rowData[$colLet] = $rawVal;
                }
            }
            $rows[$r] = $rowData;
        }
        return $rows;
    }

    /**
     * Impor file Excel (.xlsx / .xls) jadwal JURUS atau TANDING.
     * Mendukung format Jadwal IPSI (2-baris / Gambar 3) maupun format Scoring (1-baris / Gambar 2).
     */
    public function import_excel($file_path, $orig_name, $turnamen_id, $jenis, $override_gelanggang = 0, $default_kat_sub = '')
    {
        include_once APPPATH . 'third_party/PHPExcel/PHPExcel.php';

        $jenis = (strtoupper(trim((string)$jenis)) === 'JURUS') ? 'JURUS' : 'TANDING';
        $tid   = (int)$turnamen_id;
        $overrideGel = (int)$override_gelanggang;
        $defaultKatSub = strtoupper(trim((string)$default_kat_sub));
        if (!in_array($defaultKatSub, array('PEMASALAN', 'PRESTASI'), TRUE)) {
            $defaultKatSub = '';
        }

        try {
            $reader = PHPExcel_IOFactory::createReaderForFile($file_path);
            $reader->setReadDataOnly(true);
            $excel = $reader->load($file_path);
            $worksheets = $excel->getAllSheets();
        } catch (Exception $e) {
            return array('ok' => FALSE, 'msg' => 'Gagal membaca file Excel: ' . $e->getMessage());
        }

        if (empty($worksheets)) {
            return array('ok' => FALSE, 'msg' => 'File Excel tidak memiliki worksheet.');
        }

        $fileGelNo = $this->extract_gelanggang_no(pathinfo($orig_name, PATHINFO_FILENAME));
        $isMultiSheet = (count($worksheets) > 1);
        $usedSheetGels = array();
        $inserted = 0;
        $sheetsProcessed = 0;
        $detectedArenas = array();
        $batch = array();
        $rowOrderBase = (int)$this->db
            ->select_max('row_order')
            ->where('turnamen_id', $tid)
            ->get('ps_jadwal_external')
            ->row()->row_order;
        $seq = $rowOrderBase;

        foreach ($worksheets as $ws) {
            $sheetName = trim((string)$ws->getTitle());
            $rows = $this->read_worksheet_rows($ws);
            if (empty($rows) || count($rows) < 2) continue;

            // 1. Deteksi Gelanggang tingkat Sheet
            // Jika file memiliki > 1 sheet dan mode otomatis, tiap sheet dijaga agar tetap terpisah (tidak digabung jadi 1)
            $sheetGelNo = 0;
            $explicitSheetGel = FALSE;
            if ($overrideGel > 0) {
                $sheetGelNo = $overrideGel;
            } else {
                $sheetGelNo = $this->extract_gelanggang_no($sheetName);
                if ($sheetGelNo > 0) {
                    $explicitSheetGel = TRUE;
                }
                if ($sheetGelNo === 0) {
                    $maxScan = min(10, count($rows));
                    for ($r = 1; $r <= $maxScan; $r++) {
                        if (!isset($rows[$r])) continue;
                        $lineText = implode(' ', array_filter(array_map(array($this, 'clean_cell'), $rows[$r])));
                        $uLine = strtoupper($lineText);
                        // Hentikan scan kop jika sudah masuk baris header tabel data
                        if (strpos($uLine, 'COMPETITION') !== FALSE || strpos($uLine, 'BLUE PLAYER') !== FALSE || (strpos($uLine, 'PARTAI') !== FALSE && strpos($uLine, 'BIRU') !== FALSE)) {
                            break;
                        }
                        $gFound = $this->extract_gelanggang_no($lineText);
                        if ($gFound > 0) {
                            $sheetGelNo = $gFound;
                            $explicitSheetGel = TRUE;
                            break;
                        }
                    }
                }
                // Jika multi-sheet dan belum terdeteksi, cek angka di akhir nama sheet (mis. Sheet2, Tanding 2, Hari 2)
                if ($sheetGelNo === 0 && $isMultiSheet) {
                    if (preg_match('/(\d{1,2})\s*$/', $sheetName, $ms)) {
                        $nCand = (int)$ms[1];
                        if ($nCand >= 1 && $nCand <= 20) {
                            $sheetGelNo = $nCand;
                        }
                    }
                }
                // Nama file hanya dipakai sebagai fallback jika file hanya berisi 1 sheet
                if ($sheetGelNo === 0 && !$isMultiSheet && $fileGelNo > 0) {
                    $sheetGelNo = $fileGelNo;
                }
                if ($sheetGelNo === 0) {
                    $sheetGelNo = 1;
                }
                // Pastikan pada file multi-sheet, 2 sheet berbeda tidak tergabung ke nomor gelanggang yang sama
                if ($isMultiSheet && isset($usedSheetGels[$sheetGelNo])) {
                    $nextGel = 1;
                    while (isset($usedSheetGels[$nextGel])) {
                        $nextGel++;
                    }
                    $sheetGelNo = $nextGel;
                }
            }

            // 2. Parse isi sheet berdasarkan jenis (TANDING / JURUS)
            $parsed = ($jenis === 'JURUS')
                ? $this->parse_jurus_sheet($rows, $sheetGelNo, $sheetName, $orig_name, $tid)
                : $this->parse_tanding_sheet($rows, $sheetGelNo, $sheetName, $orig_name, $tid, $defaultKatSub);

            if (!empty($parsed)) {
                $sheetsProcessed++;
                $usedSheetGels[$sheetGelNo] = TRUE;

                // Sertakan nama sheet pada label jika nama sheet informatif (bukan generik Sheet1 / Gelanggang 1)
                $customLabel = '';
                if ($sheetName !== '' && !$explicitSheetGel && !preg_match('/^(?:sheet|worksheet|gelanggang|gel\.?|arena|matras|g)\s*[-_#]?\s*\d+$/i', $sheetName)) {
                    $customLabel = 'Gelanggang ' . $sheetGelNo . ' (' . mb_substr($sheetName, 0, 40) . ')';
                }

                foreach ($parsed as $item) {
                    $seq++;
                    $item['row_order'] = $seq;
                    if ($customLabel !== '' && (int)$item['gelanggang_no'] === $sheetGelNo) {
                        $item['gelanggang_label'] = mb_substr($customLabel, 0, 60);
                    }
                    $batch[] = $item;
                    $detectedArenas[$item['gelanggang_no']] = $item['gelanggang_label'];
                }
            }
        }

        if (empty($batch)) {
            return array(
                'ok'  => FALSE,
                'msg' => 'Tidak ditemukan baris jadwal ' . $jenis . ' yang dapat diidentifikasi di file "' . $orig_name . '". Pastikan ada header kolom seperti PARTAI/NO, NAMA/BIRU/MERAH, KONTINGEN/KELAS.'
            );
        }

        // Simpan dalam chunk 200 baris
        foreach (array_chunk($batch, 200) as $chunk) {
            $this->db->insert_batch('ps_jadwal_external', $chunk);
            $inserted += count($chunk);
        }

        ksort($detectedArenas);

        return array(
            'ok'               => TRUE,
            'inserted'         => $inserted,
            'sheets_processed' => $sheetsProcessed,
            'arenas'           => array_values($detectedArenas),
        );
    }

    private function normalize_gender_label($text)
    {
        $u = strtoupper(trim((string)$text));
        if ($u === '') return '';
        if (in_array($u, array('M', 'L', 'PA', 'MALE', 'PRIA', 'PUTRA', 'LAKI-LAKI', 'LAKI'), TRUE)) {
            return 'PUTRA';
        }
        if (in_array($u, array('F', 'P', 'PI', 'FEMALE', 'WANITA', 'PUTRI', 'PEREMPUAN'), TRUE)) {
            return 'PUTRI';
        }
        if (strpos($u, 'PUTRI') !== FALSE || strpos($u, 'FEMALE') !== FALSE || strpos($u, 'WANITA') !== FALSE) {
            return 'PUTRI';
        }
        if (strpos($u, 'PUTRA') !== FALSE || strpos($u, 'MALE') !== FALSE || strpos($u, 'PRIA') !== FALSE) {
            return 'PUTRA';
        }
        return $u;
    }

    private function normalize_babak_label($text)
    {
        $raw = trim((string)$text);
        if ($raw === '') return '';
        $u = strtoupper($raw);
        if ($u === 'ELIMINATION' || strpos($u, 'ELIMIN') !== FALSE || strpos($u, 'PENYISIH') !== FALSE) {
            return 'Penyisihan';
        }
        if (strpos($u, 'SEMI') !== FALSE || $u === 'SF') {
            return 'Semi Final';
        }
        if ($u === 'FINAL') {
            return 'Final';
        }
        if (strpos($u, '1/4') !== FALSE || strpos($u, 'PEREMPAT') !== FALSE || strpos($u, 'QUARTER') !== FALSE) {
            return '1/4 Final';
        }
        if (strpos($u, '1/8') !== FALSE || strpos($u, 'PERDELAPAN') !== FALSE) {
            return '1/8 Final';
        }
        if (strpos($u, '1/16') !== FALSE || strpos($u, 'PERENAMBELAS') !== FALSE) {
            return '1/16 Final';
        }
        if (strpos($u, '1/32') !== FALSE || strpos($u, 'PERTIGAPULUHDUA') !== FALSE) {
            return '1/32 Final';
        }
        return ucwords(strtolower($raw));
    }

    private function compose_kategori_kelas($rawKategori, $rawKelas, $rawGender, $rawPool, $defaultKatSub = '')
    {
        $katRaw   = trim((string)$rawKategori);
        $kelasRaw = trim((string)$rawKelas);
        $gender   = $this->normalize_gender_label($rawGender);
        $poolRaw  = trim((string)$rawPool);

        $combinedUpper = strtoupper($katRaw . ' ' . $kelasRaw);
        $katSub = '';
        if (preg_match('/\b(PRESTASI|PREST)\b/i', $combinedUpper)) {
            $katSub = 'PRESTASI';
        } elseif (preg_match('/\b(PEMASALAN|PEMULA)\b/i', $combinedUpper)) {
            $katSub = 'PEMASALAN';
        } elseif ($defaultKatSub !== '') {
            $katSub = $defaultKatSub;
        } else {
            $katSub = 'PEMASALAN';
        }

        // Bersihkan kata PRESTASI/PREST/PEMASALAN dari jenjang
        $jenjang = trim(preg_replace('/\b(PRESTASI|PREST|PEMASALAN|PEMULA)\b/i', '', $katRaw));
        $jenjang = trim(preg_replace('/\s+/', ' ', $jenjang));

        // Bersihkan kelas
        $kelasClean = trim(preg_replace('/\s+/', ' ', $kelasRaw));

        $parts = array();
        if ($jenjang !== '') {
            $jUp = strtoupper($jenjang);
            if ($jUp[0] === '(' && substr($jUp, -1) === ')') {
                $parts[] = $jUp;
            } else {
                $parts[] = '(' . $jUp . ')';
            }
        }

        $kelasUp = strtoupper($kelasClean);
        $hasGenderInKelas = ($gender !== '' && (stripos($kelasUp, $gender) !== FALSE));

        // Jika kelas diakhiri "POOL N", sisipkan gender sebelum "POOL N" agar formatnya "(JENJANG) KELAS PUTRA POOL 1"
        if ($kelasUp !== '' && $gender !== '' && !$hasGenderInKelas && preg_match('/^(.*?)\s+(POOL\s+\S.*)$/i', $kelasUp, $mp)) {
            $parts[] = trim($mp[1]);
            $parts[] = $gender;
            $parts[] = trim($mp[2]);
            $hasGenderInKelas = TRUE;
        } elseif ($kelasUp !== '') {
            $parts[] = $kelasUp;
        }

        if ($gender !== '' && !$hasGenderInKelas) {
            $parts[] = $gender;
        }

        if ($poolRaw !== '') {
            $poolUp = strtoupper($poolRaw);
            if (strpos($poolUp, 'POOL') !== 0) {
                $poolUp = 'POOL ' . $poolUp;
            }
            $joinedSoFar = implode(' ', $parts);
            if (stripos($joinedSoFar, 'POOL') === FALSE) {
                $parts[] = $poolUp;
            }
        }

        return array(
            'kategori_kelas' => trim(implode(' ', $parts)),
            'kategori_sub'   => $katSub,
        );
    }

    /**
     * Parser fleksibel untuk sheet Jadwal Tanding (mendukung format 2-baris IPSI maupun 1-baris Scoring / Gambar 2).
     */
    private function parse_tanding_sheet($rows, $defaultGelNo, $sheetName, $sourceFile, $tid, $defaultKatSub = '')
    {
        $maxRow = count($rows);
        $headerRowIdx = 0;
        $colMap = array();

        // Cari baris header (baris 1..20)
        for ($r = 1; $r <= min(20, $maxRow); $r++) {
            if (!isset($rows[$r])) continue;
            $score = 0;
            $tmpMap = array();
            foreach ($rows[$r] as $col => $rawVal) {
                $v = strtoupper($this->clean_cell($rawVal));
                if ($v === '') continue;

                if (!isset($tmpMap['comp_no']) && (strpos($v, 'COMPETITION') !== FALSE || strpos($v, 'COMP') !== FALSE || strpos($v, 'MATCH NUMBER') !== FALSE || strpos($v, 'PARTAI') !== FALSE)) {
                    $tmpMap['comp_no'] = $col; $score += 2;
                } elseif (!isset($tmpMap['partai']) && ($v === 'NO' || $v === 'NO.')) {
                    $tmpMap['partai'] = $col; $score += 1;
                } elseif (!isset($tmpMap['babak']) && (strpos($v, 'BABAK') !== FALSE || strpos($v, 'ROUND') !== FALSE || strpos($v, 'MATCH TYPE') !== FALSE || strpos($v, 'MATCH_TYPE') !== FALSE)) {
                    $tmpMap['babak'] = $col; $score += 2;
                } elseif (!isset($tmpMap['gender']) && (strpos($v, 'GENDER') !== FALSE || $v === 'JK' || strpos($v, 'KELAMIN') !== FALSE)) {
                    $tmpMap['gender'] = $col; $score += 2;
                } elseif (!isset($tmpMap['pool']) && $v === 'POOL') {
                    $tmpMap['pool'] = $col; $score += 1;
                } elseif (!isset($tmpMap['gelanggang']) && (strpos($v, 'GELANGGANG') !== FALSE || $v === 'GEL' || $v === 'GEL.' || strpos($v, 'ARENA') !== FALSE || strpos($v, 'LAPANGAN') !== FALSE)) {
                    $tmpMap['gelanggang'] = $col; $score += 1;
                } elseif (!isset($tmpMap['biru_kontingen']) && (strpos($v, 'KONTINGEN') !== FALSE && strpos($v, 'BIRU') !== FALSE)) {
                    $tmpMap['biru_kontingen'] = $col; $score += 2;
                } elseif (!isset($tmpMap['merah_kontingen']) && (strpos($v, 'KONTINGEN') !== FALSE && strpos($v, 'MERAH') !== FALSE)) {
                    $tmpMap['merah_kontingen'] = $col; $score += 2;
                } elseif (!isset($tmpMap['biru']) && (strpos($v, 'BIRU') !== FALSE || strpos($v, 'BLUE') !== FALSE)) {
                    $tmpMap['biru'] = $col; $score += 3;
                } elseif (!isset($tmpMap['merah']) && (strpos($v, 'MERAH') !== FALSE || strpos($v, 'RED') !== FALSE)) {
                    $tmpMap['merah'] = $col; $score += 3;
                } elseif (strpos($v, 'KATEGORI') !== FALSE && strpos($v, 'KELAS') !== FALSE) {
                    if (!isset($tmpMap['kelas'])) {
                        $tmpMap['kelas'] = $col; $score += 2;
                    }
                } elseif (!isset($tmpMap['kategori']) && (strpos($v, 'KATEGORI') !== FALSE || strpos($v, 'CATEGORY') !== FALSE)) {
                    $tmpMap['kategori'] = $col; $score += 2;
                } elseif (!isset($tmpMap['kelas']) && (strpos($v, 'KELAS') !== FALSE || strpos($v, 'CLASS') !== FALSE)) {
                    $tmpMap['kelas'] = $col; $score += 2;
                } elseif (!isset($tmpMap['ket']) && (strpos($v, 'KET') !== FALSE || strpos($v, 'CATATAN') !== FALSE)) {
                    $tmpMap['ket'] = $col; $score += 1;
                }
            }

            if ($score >= 5 && (isset($tmpMap['biru']) || isset($tmpMap['merah']))) {
                // Prioritaskan comp_no (PARTAI / COMPETITION NUMBER) sebagai partai utama
                if (isset($tmpMap['comp_no'])) {
                    $tmpMap['partai_fallback'] = isset($tmpMap['partai']) ? $tmpMap['partai'] : null;
                    $tmpMap['partai'] = $tmpMap['comp_no'];
                }
                $headerRowIdx = $r;
                $colMap = $tmpMap;
                break;
            }
        }

        // Cek apakah baris tepat di bawah header adalah sub-header (misal NAMA | KONTINGEN di bawah SUDUT BIRU / SUDUT MERAH)
        $startDataRow = $headerRowIdx + 1;
        if ($headerRowIdx > 0 && isset($rows[$headerRowIdx + 1])) {
            $subHit = 0;
            foreach ($rows[$headerRowIdx + 1] as $col => $rawVal) {
                $v = strtoupper($this->clean_cell($rawVal));
                if (in_array($v, array('NAMA', 'NAME', 'ATLET', 'PESERTA', 'KONTINGEN', 'CONTINGEN', 'ASAL', 'TEAM', 'BIRU', 'MERAH'), TRUE)) {
                    $subHit++;
                }
            }
            if ($subHit >= 2) {
                // Petakan kolom kontingen di sub-header jika ada
                $biruColIdx  = isset($colMap['biru']) ? PHPExcel_Cell::columnIndexFromString($colMap['biru']) : 0;
                $merahColIdx = isset($colMap['merah']) ? PHPExcel_Cell::columnIndexFromString($colMap['merah']) : 0;
                foreach ($rows[$headerRowIdx + 1] as $col => $rawVal) {
                    $v = strtoupper($this->clean_cell($rawVal));
                    $cIdx = PHPExcel_Cell::columnIndexFromString($col);
                    if (strpos($v, 'KONTINGEN') !== FALSE || strpos($v, 'CONTINGEN') !== FALSE || $v === 'ASAL' || $v === 'TEAM') {
                        if ($merahColIdx > 0 && $cIdx >= $merahColIdx && !isset($colMap['merah_kontingen'])) {
                            $colMap['merah_kontingen'] = $col;
                        } elseif ($biruColIdx > 0 && $cIdx >= $biruColIdx && !isset($colMap['biru_kontingen'])) {
                            $colMap['biru_kontingen'] = $col;
                        }
                    }
                }
                $startDataRow = $headerRowIdx + 2;
            }
        }

        if ($headerRowIdx === 0) {
            return array();
        }

        $isFlatScoringFormat = (isset($colMap['kategori']) || isset($colMap['gender']) || (isset($colMap['biru_kontingen']) && isset($colMap['merah_kontingen'])));

        $items = array();
        $r = $startDataRow;
        $autoNo = 0;

        while ($r <= $maxRow) {
            $row = isset($rows[$r]) ? $rows[$r] : array();

            $rawPartai = isset($colMap['partai']) ? $this->clean_cell(isset($row[$colMap['partai']]) ? $row[$colMap['partai']] : '') : '';
            if ($rawPartai === '' && !empty($colMap['partai_fallback'])) {
                $rawPartai = $this->clean_cell(isset($row[$colMap['partai_fallback']]) ? $row[$colMap['partai_fallback']] : '');
            }
            $rawBabak  = isset($colMap['babak']) ? $this->clean_cell(isset($row[$colMap['babak']]) ? $row[$colMap['babak']] : '') : '';
            $rawBiru   = isset($colMap['biru']) ? $this->clean_cell(isset($row[$colMap['biru']]) ? $row[$colMap['biru']] : '') : '';
            $rawMerah  = isset($colMap['merah']) ? $this->clean_cell(isset($row[$colMap['merah']]) ? $row[$colMap['merah']] : '') : '';
            $rawKelas  = isset($colMap['kelas']) ? $this->clean_cell(isset($row[$colMap['kelas']]) ? $row[$colMap['kelas']] : '') : '';
            $rawKat    = isset($colMap['kategori']) ? $this->clean_cell(isset($row[$colMap['kategori']]) ? $row[$colMap['kategori']] : '') : '';
            $rawGender = isset($colMap['gender']) ? $this->clean_cell(isset($row[$colMap['gender']]) ? $row[$colMap['gender']] : '') : '';
            $rawPool   = isset($colMap['pool']) ? $this->clean_cell(isset($row[$colMap['pool']]) ? $row[$colMap['pool']] : '') : '';
            $rawBiruK  = isset($colMap['biru_kontingen']) ? $this->clean_cell(isset($row[$colMap['biru_kontingen']]) ? $row[$colMap['biru_kontingen']] : '') : '';
            $rawMerahK = isset($colMap['merah_kontingen']) ? $this->clean_cell(isset($row[$colMap['merah_kontingen']]) ? $row[$colMap['merah_kontingen']] : '') : '';
            $rawKet    = isset($colMap['ket']) ? $this->clean_cell(isset($row[$colMap['ket']]) ? $row[$colMap['ket']] : '') : '';
            $rawGel    = isset($colMap['gelanggang']) ? $this->clean_cell(isset($row[$colMap['gelanggang']]) ? $row[$colMap['gelanggang']] : '') : '';

            // Lewati baris kosong atau baris pengulangan header
            $uBiru = strtoupper($rawBiru);
            $uMerah = strtoupper($rawMerah);
            $uPartai = strtoupper($rawPartai);
            if ($rawPartai === '' && $rawBiru === '' && $rawMerah === '' && $rawKelas === '' && $rawKat === '') {
                $r++; continue;
            }
            if ($uPartai === 'PARTAI' || $uPartai === 'COMPETITION NUMBER' || $uBiru === 'BIRU' || $uBiru === 'SUDUT BIRU' || $uBiru === 'NAME' || $uMerah === 'MERAH' || $uMerah === 'SUDUT MERAH' || $uMerah === 'NAME') {
                $r++; continue;
            }

            // Cek jika baris ini adalah banner gelanggang di tengah sheet (misal "GELANGGANG 2")
            if ($rawBiru === '' && $rawMerah === '' && $rawPartai !== '' && !is_numeric($rawPartai)) {
                $midGel = $this->extract_gelanggang_no($rawPartai . ' ' . $rawKelas . ' ' . $rawKat);
                if ($midGel > 0) {
                    $defaultGelNo = $midGel;
                }
                $r++; continue;
            }

            // Harus punya minimal salah satu sudut atau nomor partai numerik
            $isNumericPartai = (is_numeric($rawPartai) && (int)$rawPartai > 0);
            if (!$isNumericPartai && $rawBiru === '' && $rawMerah === '') {
                $r++; continue;
            }

            $biruSplit  = $this->split_name_kontingen($rawBiru);
            $merahSplit = $this->split_name_kontingen($rawMerah);
            $biruNama   = $biruSplit['nama'];
            $biruKont   = ($rawBiruK !== '') ? $rawBiruK : $biruSplit['kontingen'];
            $merahNama  = $merahSplit['nama'];
            $merahKont  = ($rawMerahK !== '') ? $rawMerahK : $merahSplit['kontingen'];

            // Normalisasi format "PEMENANG PARTAI 1" (seperti di Gambar 2) -> nama: "PEMENANG PARTAI", kontingen: "1"
            if (preg_match('/^PEMENANG\s+PARTAI\s+(\d+)$/i', $biruNama, $mpb)) {
                $biruNama = 'PEMENANG PARTAI';
                $biruKont = $mpb[1];
            }
            if (preg_match('/^PEMENANG\s+PARTAI\s+(\d+)$/i', $merahNama, $mpm)) {
                $merahNama = 'PEMENANG PARTAI';
                $merahKont = $mpm[1];
            }

            $katFinal = $rawKelas;
            $katSub   = '';

            if ($isFlatScoringFormat && ($rawKat !== '' || $rawGender !== '' || $rawPool !== '')) {
                $composed = $this->compose_kategori_kelas($rawKat, $rawKelas, $rawGender, $rawPool, $defaultKatSub);
                $katFinal = $composed['kategori_kelas'];
                $katSub   = $composed['kategori_sub'];
            } elseif ($rawKat !== '' && $katFinal === '') {
                $katFinal = $rawKat;
            }

            // Deteksi baris lanjutan (format 2-baris IPSI untuk Tanding/Tunggal, atau 3-4 baris untuk Battle Ganda/Regu)
            if (!isset($colMap['biru_kontingen']) && !isset($colMap['merah_kontingen']) && ($r + 1) <= $maxRow) {
                $contRows = array();
                $scanR = $r + 1;
                while ($scanR <= $maxRow && count($contRows) < 4) {
                    $nextRow = isset($rows[$scanR]) ? $rows[$scanR] : array();
                    $nextPartai = isset($colMap['partai']) ? $this->clean_cell(isset($nextRow[$colMap['partai']]) ? $nextRow[$colMap['partai']] : '') : '';
                    $nextBabak  = isset($colMap['babak']) ? $this->clean_cell(isset($nextRow[$colMap['babak']]) ? $nextRow[$colMap['babak']] : '') : '';
                    $nextBiru   = isset($colMap['biru']) ? $this->clean_cell(isset($nextRow[$colMap['biru']]) ? $nextRow[$colMap['biru']] : '') : '';
                    $nextMerah  = isset($colMap['merah']) ? $this->clean_cell(isset($nextRow[$colMap['merah']]) ? $nextRow[$colMap['merah']] : '') : '';
                    $nextKelas  = isset($colMap['kelas']) ? $this->clean_cell(isset($nextRow[$colMap['kelas']]) ? $nextRow[$colMap['kelas']] : '') : '';

                    if ($nextPartai !== '' || $nextBabak !== '') {
                        break;
                    }
                    if ($nextBiru === '' && $nextMerah === '' && $nextKelas === '') {
                        break;
                    }
                    $uNB = strtoupper($nextBiru);
                    $uNM = strtoupper($nextMerah);
                    if ($uNB === 'BIRU' || $uNB === 'SUDUT BIRU' || $uNM === 'MERAH' || $uNM === 'SUDUT MERAH') {
                        break;
                    }
                    $contRows[] = array(
                        'biru'  => $nextBiru,
                        'merah' => $nextMerah,
                        'kelas' => $nextKelas,
                    );
                    $scanR++;
                }

                $cCount = count($contRows);
                if ($cCount === 1) {
                    // Format standar 2-baris: baris ke-2 berisi kontingen & sub-kategori
                    if ($biruKont === '' && $contRows[0]['biru'] !== '') $biruKont = $contRows[0]['biru'];
                    if ($merahKont === '' && $contRows[0]['merah'] !== '') $merahKont = $contRows[0]['merah'];
                    if ($contRows[0]['kelas'] !== '') $katSub = $contRows[0]['kelas'];
                    $r += 1;
                } elseif ($cCount >= 2) {
                    // Format multi-baris (mis. Battle Ganda/Regu): baris tengah = atlet ke-2/ke-3, baris terakhir = kontingen
                    $isSpecialBlue = (stripos($biruNama, 'PEMENANG') !== FALSE || strtoupper($biruNama) === 'BYE');
                    $isSpecialRed  = (stripos($merahNama, 'PEMENANG') !== FALSE || strtoupper($merahNama) === 'BYE');
                    for ($ci = 0; $ci < $cCount - 1; $ci++) {
                        if (!$isSpecialBlue && $contRows[$ci]['biru'] !== '') {
                            $biruNama = ($biruNama !== '') ? ($biruNama . ' / ' . $contRows[$ci]['biru']) : $contRows[$ci]['biru'];
                        }
                        if (!$isSpecialRed && $contRows[$ci]['merah'] !== '') {
                            $merahNama = ($merahNama !== '') ? ($merahNama . ' / ' . $contRows[$ci]['merah']) : $contRows[$ci]['merah'];
                        }
                        if ($katSub === '' && $contRows[$ci]['kelas'] !== '') {
                            $katSub = $contRows[$ci]['kelas'];
                        }
                    }
                    $lastCont = $contRows[$cCount - 1];
                    if ($biruKont === '' && $lastCont['biru'] !== '') $biruKont = $lastCont['biru'];
                    if ($merahKont === '' && $lastCont['merah'] !== '') $merahKont = $lastCont['merah'];
                    if ($lastCont['kelas'] !== '') $katSub = $lastCont['kelas'];
                    $r += $cCount;
                }
            }

            if ($katSub === '' && $defaultKatSub !== '') {
                $katSub = $defaultKatSub;
            }

            $rowGelNo = ($rawGel !== '') ? $this->extract_gelanggang_no($rawGel) : 0;
            if ($rowGelNo === 0) $rowGelNo = $defaultGelNo;

            $autoNo++;
            $noPartai = $isNumericPartai ? (int)$rawPartai : $autoNo;

            $items[] = array(
                'turnamen_id'      => $tid,
                'jenis'            => 'TANDING',
                'gelanggang_no'    => $rowGelNo,
                'gelanggang_label' => $this->format_gelanggang_label($rowGelNo),
                'sheet_name'       => mb_substr($sheetName, 0, 120),
                'source_file'      => mb_substr($sourceFile, 0, 255),
                'no_partai'        => $noPartai,
                'babak'            => mb_substr($rawBabak, 0, 100),
                'kategori_kelas'   => mb_substr($katFinal, 0, 200),
                'kategori_sub'     => mb_substr($katSub, 0, 100),
                'biru_nama'        => mb_substr($biruNama, 0, 255),
                'biru_kontingen'   => mb_substr($biruKont, 0, 255),
                'merah_nama'       => mb_substr($merahNama, 0, 255),
                'merah_kontingen'  => mb_substr($merahKont, 0, 255),
                'waktu'            => null,
                'nilai'            => null,
                'keterangan'       => mb_substr($rawKet, 0, 255),
            );
            $r++;
        }

        return $items;
    }

    /**
     * Parser fleksibel untuk sheet Jadwal Jurus / Seni (mendukung format Pool/Blok, Tabel Datar, Scoring 15-kolom, maupun Battle Jurus).
     */
    private function parse_jurus_sheet($rows, $defaultGelNo, $sheetName, $sourceFile, $tid)
    {
        $maxRow = count($rows);

        // 0. Cek format Scoring Jurus 15-kolom (ATLET 1..3 + BLUE CONTINGEN / RED CONTINGEN)
        for ($r = 1; $r <= min(10, $maxRow); $r++) {
            if (!isset($rows[$r])) continue;
            $hasBlueCont = FALSE;
            $atlet1Cols  = array();
            $jMap = array();
            foreach ($rows[$r] as $col => $rawVal) {
                $v = strtoupper($this->clean_cell($rawVal));
                if ($v === '') continue;
                if (strpos($v, 'BLUE CONTINGEN') !== FALSE || strpos($v, 'BLUE KONTINGEN') !== FALSE) {
                    $jMap['biru_kontingen'] = $col; $hasBlueCont = TRUE;
                } elseif (strpos($v, 'RED CONTINGEN') !== FALSE || strpos($v, 'RED KONTINGEN') !== FALSE) {
                    $jMap['merah_kontingen'] = $col;
                } elseif (strpos($v, 'MATCH NUMBER') !== FALSE || strpos($v, 'COMPETITION') !== FALSE) {
                    $jMap['match_no'] = $col;
                } elseif ($v === 'NO' || $v === 'NO.') {
                    $jMap['no'] = $col;
                } elseif ($v === 'KELAS' || $v === 'CLASS') {
                    $jMap['kelas'] = $col;
                } elseif ($v === 'KATEGORI' || $v === 'CATEGORY') {
                    $jMap['kategori'] = $col;
                } elseif ($v === 'POOL') {
                    $jMap['pool'] = $col;
                } elseif (strpos($v, 'GENDER') !== FALSE) {
                    $jMap['gender'] = $col;
                } elseif (strpos($v, 'MATCH TYPE') !== FALSE || strpos($v, 'BABAK') !== FALSE) {
                    $jMap['babak'] = $col;
                } elseif (strpos($v, 'ATLET 1') !== FALSE) {
                    $atlet1Cols[] = $col;
                }
            }
            if ($hasBlueCont && !empty($atlet1Cols)) {
                $blueStartIdx = PHPExcel_Cell::columnIndexFromString($atlet1Cols[0]);
                $blueContIdx  = PHPExcel_Cell::columnIndexFromString($jMap['biru_kontingen']);
                $redStartIdx  = isset($atlet1Cols[1]) ? PHPExcel_Cell::columnIndexFromString($atlet1Cols[1]) : 0;
                $redContIdx   = isset($jMap['merah_kontingen']) ? PHPExcel_Cell::columnIndexFromString($jMap['merah_kontingen']) : 0;

                $items = array();
                $autoNo = 0;
                for ($dr = $r + 1; $dr <= $maxRow; $dr++) {
                    if (!isset($rows[$dr])) continue;
                    $dRow = $rows[$dr];

                    $blueNames = array();
                    for ($ci = $blueStartIdx; $ci < $blueContIdx; $ci++) {
                        $cLet = PHPExcel_Cell::stringFromColumnIndex($ci - 1);
                        $nm = $this->clean_cell(isset($dRow[$cLet]) ? $dRow[$cLet] : '');
                        if ($nm !== '') $blueNames[] = $nm;
                    }
                    $redNames = array();
                    if ($redStartIdx > 0 && $redContIdx > $redStartIdx) {
                        for ($ci = $redStartIdx; $ci < $redContIdx; $ci++) {
                            $cLet = PHPExcel_Cell::stringFromColumnIndex($ci - 1);
                            $nm = $this->clean_cell(isset($dRow[$cLet]) ? $dRow[$cLet] : '');
                            if ($nm !== '') $redNames[] = $nm;
                        }
                    }

                    $bNama = implode(' / ', $blueNames);
                    $mNama = implode(' / ', $redNames);
                    $bKont = $this->clean_cell(isset($dRow[$jMap['biru_kontingen']]) ? $dRow[$jMap['biru_kontingen']] : '');
                    $mKont = isset($jMap['merah_kontingen']) ? $this->clean_cell(isset($dRow[$jMap['merah_kontingen']]) ? $dRow[$jMap['merah_kontingen']] : '') : '';
                    if ($bNama === '' && $mNama === '') continue;

                    $rawMatchNo = isset($jMap['match_no']) ? $this->clean_cell(isset($dRow[$jMap['match_no']]) ? $dRow[$jMap['match_no']] : '') : '';
                    if ($rawMatchNo === '' && isset($jMap['no'])) {
                        $rawMatchNo = $this->clean_cell(isset($dRow[$jMap['no']]) ? $dRow[$jMap['no']] : '');
                    }
                    $autoNo++;
                    $noPartai = (is_numeric($rawMatchNo) && (int)$rawMatchNo > 0) ? (int)$rawMatchNo : $autoNo;

                    $rawKat    = isset($jMap['kategori']) ? $this->clean_cell(isset($dRow[$jMap['kategori']]) ? $dRow[$jMap['kategori']] : '') : '';
                    $rawKelas  = isset($jMap['kelas']) ? $this->clean_cell(isset($dRow[$jMap['kelas']]) ? $dRow[$jMap['kelas']] : '') : '';
                    $rawGender = isset($jMap['gender']) ? $this->clean_cell(isset($dRow[$jMap['gender']]) ? $dRow[$jMap['gender']] : '') : '';
                    $rawPool   = isset($jMap['pool']) ? $this->clean_cell(isset($dRow[$jMap['pool']]) ? $dRow[$jMap['pool']] : '') : '';
                    $rawBabak  = isset($jMap['babak']) ? $this->clean_cell(isset($dRow[$jMap['babak']]) ? $dRow[$jMap['babak']] : '') : '';

                    $composed = $this->compose_kategori_kelas($rawKat, $rawKelas, $rawGender, $rawPool, 'JURUS');
                    $items[] = array(
                        'turnamen_id'      => $tid,
                        'jenis'            => 'JURUS',
                        'gelanggang_no'    => $defaultGelNo,
                        'gelanggang_label' => $this->format_gelanggang_label($defaultGelNo),
                        'sheet_name'       => mb_substr($sheetName, 0, 120),
                        'source_file'      => mb_substr($sourceFile, 0, 255),
                        'no_partai'        => $noPartai,
                        'babak'            => mb_substr(trim((string)$rawBabak), 0, 100),
                        'kategori_kelas'   => mb_substr($composed['kategori_kelas'], 0, 200),
                        'kategori_sub'     => 'JURUS',
                        'biru_nama'        => mb_substr($bNama, 0, 255),
                        'biru_kontingen'   => mb_substr($bKont, 0, 255),
                        'merah_nama'       => ($mNama !== '') ? mb_substr($mNama, 0, 255) : null,
                        'merah_kontingen'  => ($mKont !== '') ? mb_substr($mKont, 0, 255) : null,
                        'waktu'            => null,
                        'nilai'            => null,
                        'keterangan'       => null,
                    );
                }
                return $items;
            }
        }

        // Cek dulu apakah sheet Jurus ini memakai format Battle (ada baris header kolom BIRU dan MERAH)
        for ($r = 1; $r <= min(20, $maxRow); $r++) {
            if (!isset($rows[$r])) continue;
            $hasBiru = FALSE; $hasMerah = FALSE; $hasOtherHdr = FALSE;
            foreach ($rows[$r] as $rawVal) {
                $v = strtoupper($this->clean_cell($rawVal));
                if ($v === '' || strlen($v) > 25) continue;
                if (in_array($v, array('BIRU', 'SUDUT BIRU', 'BLUE', 'BLUE CORNER'), TRUE)) $hasBiru = TRUE;
                if (in_array($v, array('MERAH', 'SUDUT MERAH', 'RED', 'RED CORNER'), TRUE)) $hasMerah = TRUE;
                if (strpos($v, 'PARTAI') !== FALSE || $v === 'NO' || strpos($v, 'BABAK') !== FALSE || strpos($v, 'KELAS') !== FALSE || strpos($v, 'KATEGORI') !== FALSE) $hasOtherHdr = TRUE;
            }
            if ($hasBiru && $hasMerah && $hasOtherHdr) {
                $battleItems = $this->parse_tanding_sheet($rows, $defaultGelNo, $sheetName, $sourceFile, $tid);
                foreach ($battleItems as &$bi) {
                    $bi['jenis'] = 'JURUS';
                }
                unset($bi);
                return $battleItems;
            }
        }

        // Format Jurus Pool / TGR (bisa berisi 1 tabel besar atau banyak blok Pool per sheet)
        $items = array();
        $colMap = array();
        $currentPoolTitle = '';
        $autoNo = 0;

        for ($r = 1; $r <= $maxRow; $r++) {
            $row = isset($rows[$r]) ? $rows[$r] : array();
            $nonEmpty = array();
            foreach ($row as $col => $rawVal) {
                $cv = $this->clean_cell($rawVal);
                if ($cv !== '') $nonEmpty[$col] = $cv;
            }
            if (empty($nonEmpty)) continue;

            // Cek apakah baris ini adalah header tabel Jurus
            $tmpMap = array();
            $hScore = 0;
            foreach ($nonEmpty as $col => $cv) {
                $v = strtoupper($cv);
                if (!isset($tmpMap['partai']) && (strpos($v, 'PARTAI') !== FALSE || $v === 'NO' || $v === 'NO.' || strpos($v, 'MATCH') !== FALSE || strpos($v, 'COMP') !== FALSE || strpos($v, 'UNDIAN') !== FALSE)) {
                    $tmpMap['partai'] = $col; $hScore += 2;
                } elseif (!isset($tmpMap['nama']) && (strpos($v, 'NAMA') !== FALSE || strpos($v, 'NAME') !== FALSE || strpos($v, 'ATLET') !== FALSE || strpos($v, 'PESERTA') !== FALSE)) {
                    $tmpMap['nama'] = $col; $hScore += 3;
                } elseif (!isset($tmpMap['kontingen']) && (strpos($v, 'KONTINGEN') !== FALSE || strpos($v, 'CONTINGEN') !== FALSE || $v === 'ASAL' || $v === 'TEAM' || strpos($v, 'DAERAH') !== FALSE)) {
                    $tmpMap['kontingen'] = $col; $hScore += 3;
                } elseif (!isset($tmpMap['kelas']) && (strpos($v, 'KATEGORI') !== FALSE || strpos($v, 'KELAS') !== FALSE || strpos($v, 'CATEGORY') !== FALSE || strpos($v, 'CLASS') !== FALSE || strpos($v, 'JURUS') !== FALSE)) {
                    $tmpMap['kelas'] = $col; $hScore += 2;
                } elseif (!isset($tmpMap['pool']) && strpos($v, 'POOL') !== FALSE) {
                    $tmpMap['pool'] = $col; $hScore += 1;
                } elseif (!isset($tmpMap['gender']) && ($v === 'GENDER' || $v === 'JK' || strpos($v, 'KELAMIN') !== FALSE)) {
                    $tmpMap['gender'] = $col; $hScore += 1;
                } elseif (!isset($tmpMap['babak']) && (strpos($v, 'BABAK') !== FALSE || strpos($v, 'ROUND') !== FALSE || strpos($v, 'MATCH TYPE') !== FALSE)) {
                    $tmpMap['babak'] = $col; $hScore += 1;
                } elseif (!isset($tmpMap['waktu']) && (strpos($v, 'WAKTU') !== FALSE || strpos($v, 'TIME') !== FALSE)) {
                    $tmpMap['waktu'] = $col; $hScore += 1;
                } elseif (!isset($tmpMap['nilai']) && (strpos($v, 'NILAI') !== FALSE || strpos($v, 'SKOR') !== FALSE || strpos($v, 'SCORE') !== FALSE)) {
                    $tmpMap['nilai'] = $col; $hScore += 1;
                } elseif (!isset($tmpMap['ket']) && (strpos($v, 'KET') !== FALSE || strpos($v, 'CATATAN') !== FALSE)) {
                    $tmpMap['ket'] = $col; $hScore += 1;
                } elseif (!isset($tmpMap['gelanggang']) && (strpos($v, 'GELANGGANG') !== FALSE || $v === 'GEL' || $v === 'GEL.' || strpos($v, 'ARENA') !== FALSE)) {
                    $tmpMap['gelanggang'] = $col; $hScore += 1;
                }
            }

            if ($hScore >= 5 && isset($tmpMap['nama'])) {
                $colMap = $tmpMap;
                continue;
            }

            // Jika baris hanya berisi 1 sel teks (banner judul Pool / Kategori / Gelanggang)
            // PENTING: Pada Ganda (2 baris) & Regu (3 baris), baris anggota ke-2/ke-3 hanya berisi 1 sel di kolom NAMA
            // karena kolom PARTAI & KONTINGEN di-merge dengan baris atlet ke-1. Jangan anggap itu sebagai banner Pool!
            if (count($nonEmpty) === 1) {
                $onlyCol    = key($nonEmpty);
                $bannerText = reset($nonEmpty);
                $uBanner    = strtoupper($bannerText);
                // Deteksi apakah ini banner gelanggang
                if (preg_match('/^(?:GELANGGANG|ARENA|LAPANGAN|MATRAS)\s+/i', $uBanner)) {
                    $gFound = $this->extract_gelanggang_no($uBanner);
                    if ($gFound > 0) $defaultGelNo = $gFound;
                    continue;
                }
                $looksLikeBanner = (
                    preg_match('/\b(POOL\s*\d+|TUNGGAL|GANDA|BEREGU|REGU|SOLO\s+KREATIF|JURUS\s+WAJIB|USIA\s*DINI|PRA\s*REMAJA|REMAJA|DEWASA|MAHASISWA|PEMULA|PEMASALAN|PRESTASI)\b/i', $uBanner) ||
                    (strlen($bannerText) > 0 && $bannerText[0] === '(')
                );
                // Jika sudah di dalam tabel data dan sel tunggal berada di kolom NAMA serta bukan banner, lanjutkan ke proses penggabungan anggota tim
                $isMemberContinuationRow = (!empty($colMap['nama']) && !empty($items) && $onlyCol === $colMap['nama'] && !$looksLikeBanner);
                if (!$isMemberContinuationRow) {
                    // Abaikan baris kop umum
                    if (strpos($uBanner, 'JADWAL PERTANDINGAN') === FALSE && strpos($uBanner, 'KEJUARAAN') === FALSE && strlen($bannerText) >= 3) {
                        $currentPoolTitle = $bannerText;
                    }
                    continue;
                }
            }

            // Jika belum ketemu header tabel, lewati
            if (empty($colMap) || !isset($colMap['nama'])) {
                continue;
            }

            $rawPartai = isset($colMap['partai']) ? $this->clean_cell(isset($row[$colMap['partai']]) ? $row[$colMap['partai']] : '') : '';
            $rawNama   = $this->clean_cell(isset($row[$colMap['nama']]) ? $row[$colMap['nama']] : '');
            $rawKont   = isset($colMap['kontingen']) ? $this->clean_cell(isset($row[$colMap['kontingen']]) ? $row[$colMap['kontingen']] : '') : '';
            $rawKelas  = isset($colMap['kelas']) ? $this->clean_cell(isset($row[$colMap['kelas']]) ? $row[$colMap['kelas']] : '') : '';
            $rawPool   = isset($colMap['pool']) ? $this->clean_cell(isset($row[$colMap['pool']]) ? $row[$colMap['pool']] : '') : '';
            $rawGender = isset($colMap['gender']) ? $this->clean_cell(isset($row[$colMap['gender']]) ? $row[$colMap['gender']] : '') : '';
            $rawBabak  = isset($colMap['babak']) ? $this->clean_cell(isset($row[$colMap['babak']]) ? $row[$colMap['babak']] : '') : '';
            $rawWaktu  = isset($colMap['waktu']) ? $this->clean_cell(isset($row[$colMap['waktu']]) ? $row[$colMap['waktu']] : '') : '';
            $rawNilai  = isset($colMap['nilai']) ? $this->clean_cell(isset($row[$colMap['nilai']]) ? $row[$colMap['nilai']] : '') : '';
            $rawKet    = isset($colMap['ket']) ? $this->clean_cell(isset($row[$colMap['ket']]) ? $row[$colMap['ket']] : '') : '';
            $rawGel    = isset($colMap['gelanggang']) ? $this->clean_cell(isset($row[$colMap['gelanggang']]) ? $row[$colMap['gelanggang']] : '') : '';

            if ($rawNama === '') continue;

            // Cek jika baris ini lanjutan anggota tim (Ganda/Regu: partai kosong atau sama dengan baris sebelumnya, dan kontingen kosong atau sama)
            if (!empty($items)) {
                $lastIdx = count($items) - 1;
                $lastItem = $items[$lastIdx];
                $lastKatU = strtoupper((string)$lastItem['kategori_kelas']);
                $maxMembers = (strpos($lastKatU, 'REGU') !== FALSE) ? 3 : ((strpos($lastKatU, 'GANDA') !== FALSE) ? 2 : 1);
                $curMembers = count(array_filter(array_map('trim', explode(' / ', (string)$lastItem['biru_nama'])), function($v) { return $v !== ''; }));

                $samePartai = ($rawPartai === '') || (is_numeric($rawPartai) && (int)$rawPartai > 0 && (int)$rawPartai === (int)$lastItem['no_partai']);
                $sameKont   = ($rawKont === '') || (strcasecmp($rawKont, (string)$lastItem['biru_kontingen']) === 0);
                $candKat    = ($rawKelas !== '') ? $rawKelas : $currentPoolTitle;
                $sameKat    = ($rawKelas === '') || (strcasecmp((string)$lastItem['kategori_kelas'], $candKat) === 0);

                $isBlankContinuation = ($rawPartai === '' && $rawKont === '' && $sameKat);
                $isTeamContinuation  = ($maxMembers > 1 && $curMembers < $maxMembers && $samePartai && $sameKont && $sameKat);

                if ($isBlankContinuation || $isTeamContinuation) {
                    $items[$lastIdx]['biru_nama'] = mb_substr($items[$lastIdx]['biru_nama'] . ' / ' . $rawNama, 0, 255);
                    continue;
                }
            }

            $katParts = array();
            if ($rawKelas !== '') {
                $katParts[] = $rawKelas;
                if ($rawGender !== '' && stripos($rawKelas, $rawGender) === FALSE) $katParts[] = $rawGender;
                if ($rawPool !== '' && stripos($rawKelas, 'POOL') === FALSE) $katParts[] = 'POOL ' . $rawPool;
                $katFinal = implode(' ', $katParts);
            } else {
                $katFinal = $currentPoolTitle;
            }

            $rowGelNo = ($rawGel !== '') ? $this->extract_gelanggang_no($rawGel) : 0;
            if ($rowGelNo === 0) $rowGelNo = $defaultGelNo;

            $isNumericPartai = (is_numeric($rawPartai) && (int)$rawPartai > 0);
            $autoNo++;
            $noPartai = $isNumericPartai ? (int)$rawPartai : $autoNo;

            $items[] = array(
                'turnamen_id'      => $tid,
                'jenis'            => 'JURUS',
                'gelanggang_no'    => $rowGelNo,
                'gelanggang_label' => $this->format_gelanggang_label($rowGelNo),
                'sheet_name'       => mb_substr($sheetName, 0, 120),
                'source_file'      => mb_substr($sourceFile, 0, 255),
                'no_partai'        => $noPartai,
                'babak'            => mb_substr($rawBabak, 0, 100),
                'kategori_kelas'   => mb_substr($katFinal, 0, 200),
                'kategori_sub'     => 'JURUS',
                'biru_nama'        => mb_substr($rawNama, 0, 255),
                'biru_kontingen'   => mb_substr($rawKont, 0, 255),
                'merah_nama'       => null,
                'merah_kontingen'  => null,
                'waktu'            => mb_substr($rawWaktu, 0, 50),
                'nilai'            => mb_substr($rawNilai, 0, 50),
                'keterangan'       => mb_substr($rawKet, 0, 255),
            );
        }

        return $items;
    }
}
