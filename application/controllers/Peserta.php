<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Peserta extends Admin_Controller
{
    public function __construct()
    {
        parent::__construct();
        $this->load->model('Jadwal_model');
    }

    private function build_filter_from_input($source = 'get', $jenjangList = null)
    {
        if ($jenjangList === null) {
            $jenjangList = $this->Jadwal_model->get_jenjang_list($this->turnamen_id);
        }
        $read = function($key) use ($source) {
            return ($source === 'post') ? $this->input->post($key) : $this->input->get($key);
        };

        $jenjangApplied = !empty($read('jenjang_applied'));
        $rawJenjang     = $read('jenjang');

        if (!$jenjangApplied) {
            // Default: semua jenjang terchecklist
            $selectedJenjang = $jenjangList;
            $jenjangFilter   = null;
        } else {
            $selectedJenjang = is_array($rawJenjang)
                ? array_values(array_unique(array_filter(array_map('normalize_jenjang', $rawJenjang), function($v) { return $v !== ''; })))
                : array();
            $allSelected = !empty($jenjangList) && count($selectedJenjang) === count($jenjangList) && empty(array_diff($jenjangList, $selectedJenjang));
            $jenjangFilter = $allSelected ? null : $selectedJenjang;
        }

        return array(
            'kategori_lomba'   => $read('kategori_lomba'),
            'kategori_id'      => $read('kategori_id'),
            'kontingen_id'     => $read('kontingen_id'),
            'q'                => $read('q'),
            'jenjang'          => $jenjangFilter,
            'selected_jenjang' => $selectedJenjang,
            'jenjang_applied'  => $jenjangApplied,
        );
    }

    private function is_filter_active($filter)
    {
        if (trim((string)$filter['kategori_lomba']) !== '') return TRUE;
        if (!empty($filter['kategori_id'])) return TRUE;
        if (!empty($filter['kontingen_id'])) return TRUE;
        if (trim((string)$filter['q']) !== '') return TRUE;
        if (is_array($filter['jenjang'])) return TRUE;
        return FALSE;
    }

    private function build_filter_summary($filter, $jenjangList)
    {
        $parts = array();
        if (is_array($filter['jenjang'])) {
            if (empty($filter['jenjang'])) {
                $parts[] = 'Jenjang: (Tidak ada dipilih)';
            } else {
                $parts[] = 'Jenjang: ' . implode(', ', $filter['jenjang']);
            }
        }
        if (!empty($filter['kategori_lomba'])) {
            $parts[] = 'Lomba: ' . strtoupper(trim((string)$filter['kategori_lomba']));
        }
        if (!empty($filter['kategori_id'])) {
            $katRow = $this->db->get_where('ps_kategori', array('id' => (int)$filter['kategori_id'], 'turnamen_id' => (int)$this->turnamen_id))->row();
            if ($katRow) {
                $parts[] = 'Kelas: ' . $katRow->nama . ' (' . $katRow->jenjang . ' - ' . $katRow->gender . ')';
            }
        }
        if (!empty($filter['kontingen_id'])) {
            $konRow = $this->db->get_where('ps_kontingen', array('id' => (int)$filter['kontingen_id'], 'turnamen_id' => (int)$this->turnamen_id))->row();
            if ($konRow) {
                $parts[] = 'Kontingen: ' . $konRow->nama;
            }
        }
        if (!empty($filter['q'])) {
            $parts[] = 'Cari: "' . trim((string)$filter['q']) . '"';
        }
        return !empty($parts) ? implode(' | ', $parts) : 'Semua Data Peserta';
    }

    public function index()
    {
        $jenjangList = $this->Jadwal_model->get_jenjang_list($this->turnamen_id);
        $filter      = $this->build_filter_from_input('get', $jenjangList);

        $data['page_title']          = 'Data Peserta';
        $data['rows']                = $this->Jadwal_model->get_peserta($this->turnamen_id, $filter);
        $data['kontingen']           = $this->Jadwal_model->get_kontingen($this->turnamen_id);
        $data['kategori']            = $this->Jadwal_model->get_kategori($this->turnamen_id);
        $data['kategori_lomba_list'] = $this->Jadwal_model->get_kategori_lomba_list($this->turnamen_id);
        $data['jenjang_list']        = $jenjangList;
        $data['selected_jenjang']    = $filter['selected_jenjang'];
        $data['jenjang_applied']     = $filter['jenjang_applied'];
        $data['is_filtered']         = $this->is_filter_active($filter);
        $data['filter_summary']      = $this->build_filter_summary($filter, $jenjangList);
        $data['total_all_peserta']   = (int)$this->db->where('turnamen_id', (int)$this->turnamen_id)->count_all_results('ps_peserta');
        $data['filter']              = $filter;
        $this->render('admin/peserta', $data);
    }

    private function prepare_export_data()
    {
        $jenjangList   = $this->Jadwal_model->get_jenjang_list($this->turnamen_id);
        $filter        = $this->build_filter_from_input('get', $jenjangList);
        $rows          = $this->Jadwal_model->get_peserta($this->turnamen_id, $filter);
        $filterSummary = $this->build_filter_summary($filter, $jenjangList);

        $eventSlug = !empty($this->active_turnamen->nama)
            ? strtolower(preg_replace('/[^a-zA-Z0-9]+/', '_', trim($this->active_turnamen->nama)))
            : 'turnamen';
        $eventSlug = trim($eventSlug, '_');
        if ($eventSlug === '') $eventSlug = 'turnamen';

        return array(
            'rows'            => $rows,
            'filter'          => $filter,
            'filter_summary'  => $filterSummary,
            'active_turnamen' => $this->active_turnamen,
            'file_slug'       => 'data_peserta_' . $eventSlug . '_' . date('Ymd_His'),
        );
    }

    public function export_excel()
    {
        $data = $this->prepare_export_data();
        $this->load->library('peserta_xlsx');
        $binary   = $this->peserta_xlsx->build($data);
        $filename = $data['file_slug'] . '.xlsx';

        $this->log_aksi('EXPORT_PESERTA_EXCEL', 'ps_peserta', null, 'Export Excel (' . count($data['rows']) . ' peserta) — ' . $data['filter_summary']);

        if (ob_get_level()) {
            ob_end_clean();
        }
        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        header('Content-Length: ' . strlen($binary));
        header('Cache-Control: max-age=0');
        echo $binary;
        exit;
    }

    public function export_pdf()
    {
        $data = $this->prepare_export_data();
        $this->log_aksi('EXPORT_PESERTA_PDF', 'ps_peserta', null, 'Export PDF (' . count($data['rows']) . ' peserta) — ' . $data['filter_summary']);
        $this->load->view('admin/peserta_export_pdf', $data);
    }

    public function save()
    {
        $id   = $this->input->post('id') ? (int)$this->input->post('id') : null;
        $nama = trim((string)$this->input->post('nama'));
        $kid  = (int)$this->input->post('kontingen_id');
        $kat  = (int)$this->input->post('kategori_id');
        if ($nama === '' || !$kid || !$kat) {
            $this->session->set_flashdata('error', 'Nama peserta, kontingen, dan kategori wajib diisi.');
            redirect('peserta');
        }
        $this->Jadwal_model->save_peserta($this->turnamen_id, $this->input->post(), $id);
        $this->log_aksi($id ? 'UPDATE_PESERTA' : 'CREATE_PESERTA', 'ps_peserta', $id, $nama);
        $this->session->set_flashdata('success', 'Peserta "' . $nama . '" berhasil disimpan.');
        redirect('peserta');
    }

    public function delete($id)
    {
        $this->Jadwal_model->delete_peserta($this->turnamen_id, (int)$id);
        $this->log_aksi('DELETE_PESERTA', 'ps_peserta', (int)$id, 'Hapus peserta');
        $this->session->set_flashdata('success', 'Peserta berhasil dihapus.');
        redirect('peserta');
    }

    private function build_filter_query_string($filter)
    {
        $params = array();
        if (trim((string)$filter['q']) !== '') $params['q'] = $filter['q'];
        if (trim((string)$filter['kategori_lomba']) !== '') $params['kategori_lomba'] = $filter['kategori_lomba'];
        if (!empty($filter['kategori_id'])) $params['kategori_id'] = $filter['kategori_id'];
        if (!empty($filter['kontingen_id'])) $params['kontingen_id'] = $filter['kontingen_id'];
        if (!empty($filter['jenjang_applied']) && is_array($filter['jenjang'])) {
            $params['jenjang_applied'] = '1';
            if (!empty($filter['jenjang'])) {
                $params['jenjang'] = $filter['jenjang'];
            }
        }
        return !empty($params) ? ('?' . http_build_query($params)) : '';
    }

    public function clear_all()
    {
        if ($this->input->method() !== 'post') {
            $this->session->set_flashdata('error', 'Akses tidak valid. Masukkan password akun Anda untuk mengosongkan data peserta.');
            redirect('peserta');
        }

        $jenjangList = $this->Jadwal_model->get_jenjang_list($this->turnamen_id);
        $filter      = $this->build_filter_from_input('post', $jenjangList);
        $isFiltered  = $this->is_filter_active($filter);
        $qs          = $this->build_filter_query_string($filter);

        $resetCode = (string)$this->input->post('reset_code');
        if (!$this->verify_reset_code($resetCode)) {
            $this->log_aksi('CLEAR_PESERTA_DENIED', 'ps_peserta', null, 'Gagal kosongkan data peserta: password akun tidak sesuai');
            $this->session->set_flashdata('error', 'Password akun salah! Penghapusan data peserta dibatalkan.');
            redirect('peserta' . $qs);
        }

        if ($isFiltered) {
            $filterSummary = $this->build_filter_summary($filter, $jenjangList);
            $deleted = $this->Jadwal_model->clear_filtered_peserta($this->turnamen_id, $filter);
            $this->log_aksi('CLEAR_PESERTA_FILTERED', 'ps_peserta', null, 'Hapus ' . $deleted . ' peserta sesuai filter (' . $filterSummary . ')');
            $this->session->set_flashdata('success', $deleted . ' data peserta sesuai filter (' . $filterSummary . ') berhasil dihapus.');
            redirect('peserta');
        }

        $this->Jadwal_model->clear_all_peserta($this->turnamen_id);
        $this->log_aksi('CLEAR_PESERTA', 'ps_peserta', null, 'Kosongkan semua data peserta, kontingen, kategori & partai');
        $this->session->set_flashdata('success', 'Semua data peserta, kontingen, kategori, dan hasil undian telah dikosongkan.');
        redirect('peserta');
    }

    public function template_csv()
    {
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="template_peserta_silat.csv"');
        $out = fopen('php://output', 'w');
        fprintf($out, chr(0xEF) . chr(0xBB) . chr(0xBF));
        fputcsv($out, array('NO', 'Nama Kontingen', 'Nama Peserta', 'Jenis Kelamin', 'Tingkat Pendidikan', 'Kategori Lomba', 'Kategori Kelas', 'Pemula/ Prestasi'));
        fputcsv($out, array('1', 'AL-MUDDASTIR', 'FARHAN RIFQI ARDHANI', 'LAKI - LAKI', 'USIA DINI 2 B (10 - 12 TAHUN)', 'TANDING', 'B (28 KG - 30 KG)', 'PEMULA'));
        fputcsv($out, array('2', 'ALPHA STRIKE TEAM', 'RISA DWI NUR MUFIDAH', 'PEREMPUAN', 'MAHASISWA/UMUM/DEWASA (18 - 30 TAHUN)', 'JURUS', 'TUNGGAL BAKU IPSI', 'PRESTASI'));
        fputcsv($out, array('3', 'GARUDA SAKTI', 'BUDI SANTOSO', 'LAKI - LAKI', 'REMAJA (14 - 17 TAHUN)', 'SOLO KREATIF', 'SOLO KREATIF PUTRA', 'PRESTASI'));
        fclose($out);
        exit;
    }

    private function clean_text($str)
    {
        $str = (string)$str;
        $str = preg_replace('/^\xEF\xBB\xBF/', '', $str);
        $str = str_replace("\xC2\xA0", ' ', $str);
        $str = preg_replace('/\s+/u', ' ', trim($str));
        return $str;
    }

    private function clean_kelas($str)
    {
        $s = $this->clean_text($str);
        $s = str_replace('}', ')', $s);
        $s = preg_replace('/\(\s+/', '(', $s);
        $s = preg_replace('/\s+\)/', ')', $s);
        if (substr_count($s, '(') > substr_count($s, ')')) {
            $s .= ')';
        }
        return $s;
    }

    private function parse_xlsx($filepath)
    {
        if (!class_exists('ZipArchive')) {
            return array();
        }
        $zip = new ZipArchive();
        if ($zip->open($filepath) !== TRUE) {
            return array();
        }

        $sharedStrings = array();
        $ssXml = $zip->getFromName('xl/sharedStrings.xml');
        if ($ssXml !== FALSE) {
            $sx = @simplexml_load_string($ssXml);
            if ($sx && isset($sx->si)) {
                foreach ($sx->si as $si) {
                    if (isset($si->t)) {
                        $sharedStrings[] = (string)$si->t;
                    } elseif (isset($si->r)) {
                        $txt = '';
                        foreach ($si->r as $r) {
                            $txt .= (string)$r->t;
                        }
                        $sharedStrings[] = $txt;
                    } else {
                        $sharedStrings[] = '';
                    }
                }
            }
        }

        $sheetXml = $zip->getFromName('xl/worksheets/sheet1.xml');
        $zip->close();
        if ($sheetXml === FALSE) {
            return array();
        }

        $xml = @simplexml_load_string($sheetXml);
        if (!$xml || !isset($xml->sheetData->row)) {
            return array();
        }

        $rows = array();
        foreach ($xml->sheetData->row as $row) {
            $cells = array();
            foreach ($row->c as $c) {
                $ref = (string)$c['r'];
                $colLetters = preg_replace('/[0-9]+/', '', $ref);
                $colIdx = 0;
                $len = strlen($colLetters);
                for ($i = 0; $i < $len; $i++) {
                    $colIdx = $colIdx * 26 + (ord(strtoupper($colLetters[$i])) - 64);
                }
                $colIdx = max(0, $colIdx - 1);

                $type = (string)$c['t'];
                $val = '';
                if ($type === 's') {
                    $idx = (int)$c->v;
                    $val = isset($sharedStrings[$idx]) ? $sharedStrings[$idx] : '';
                } elseif ($type === 'inlineStr') {
                    $val = isset($c->is->t) ? (string)$c->is->t : '';
                } else {
                    $val = isset($c->v) ? (string)$c->v : '';
                }
                $cells[$colIdx] = $val;
            }
            if (!empty($cells)) {
                $maxCol = max(array_keys($cells));
                $line = array();
                for ($i = 0; $i <= $maxCol; $i++) {
                    $line[] = isset($cells[$i]) ? $cells[$i] : '';
                }
                $rows[] = $line;
            }
        }
        return $rows;
    }

    private function parse_csv($filepath)
    {
        $handle = fopen($filepath, 'r');
        if (!$handle) return array();

        $firstLine = (string)fgets($handle);
        $delim = (substr_count($firstLine, ';') > substr_count($firstLine, ',')) ? ';' : ',';
        rewind($handle);

        $rows = array();
        while (($cols = fgetcsv($handle, 0, $delim)) !== FALSE) {
            $rows[] = $cols;
        }
        fclose($handle);
        return $rows;
    }

    public function import_csv()
    {
        if (empty($_FILES['csv_file']['tmp_name'])) {
            $this->session->set_flashdata('error', 'Pilih file CSV atau Excel (.xlsx) terlebih dahulu.');
            redirect('peserta');
        }

        $origName = isset($_FILES['csv_file']['name']) ? strtolower($_FILES['csv_file']['name']) : '';
        $tmpPath  = $_FILES['csv_file']['tmp_name'];

        if (substr($origName, -5) === '.xlsx') {
            $rawRows = $this->parse_xlsx($tmpPath);
        } else {
            $rawRows = $this->parse_csv($tmpPath);
        }

        if (count($rawRows) < 2) {
            $this->session->set_flashdata('error', 'File kosong atau format tidak terbaca. Pastikan file berformat CSV atau XLSX.');
            redirect('peserta');
        }

        if ($this->input->post('replace_all')) {
            $this->Jadwal_model->clear_all_peserta($this->turnamen_id);
        }

        // Deteksi format kolom dari header
        $header = array_map(function($h) { return strtoupper($this->clean_text($h)); }, $rawRows[0]);
        $is8Col = (isset($header[0]) && ($header[0] === 'NO' || strpos($header[0], 'NO') === 0))
               || (isset($header[1]) && strpos($header[1], 'KONTINGEN') !== FALSE);

        $kontingenCache = array();
        $kategoriCache  = array();
        $batchPeserta   = array();

        // Pre-load kontingen & kategori yang sudah ada agar super cepat untuk ribuan baris
        foreach ($this->Jadwal_model->get_kontingen($this->turnamen_id) as $k) {
            $kontingenCache[strtoupper($this->clean_text($k->nama))] = (int)$k->id;
        }
        foreach ($this->Jadwal_model->get_kategori($this->turnamen_id) as $kat) {
            $katLomba = kategori_lomba_label(isset($kat->kategori_lomba) ? $kat->kategori_lomba : '', $kat->jenis);
            $kKey = strtoupper($katLomba . '|' . $kat->jenis . '|' . normalize_jenjang($kat->jenjang) . '|' . $kat->gender . '|' . $this->clean_text($kat->nama) . '|' . $this->clean_text($kat->sub_kategori));
            $kategoriCache[$kKey] = (int)$kat->id;
        }

        $this->db->trans_start();
        $totalRows     = count($rawRows);
        $importedCount = 0;
        $skippedCount  = 0;
        for ($i = 1; $i < $totalRows; $i++) {
            $cols = $rawRows[$i];
            if ($is8Col) {
                // Format 8 kolom:
                // 0:NO, 1:Nama Kontingen, 2:Nama Peserta, 3:Jenis Kelamin, 4:Tingkat Pendidikan, 5:Kategori Lomba, 6:Kategori Kelas, 7:Pemula/Prestasi
                $kontingen = $this->clean_text(isset($cols[1]) ? $cols[1] : '');
                $nama      = $this->clean_text(isset($cols[2]) ? $cols[2] : '');
                $jkRaw     = strtoupper($this->clean_text(isset($cols[3]) ? $cols[3] : ''));
                $jenjang   = normalize_jenjang(isset($cols[4]) ? $cols[4] : '', 'UMUM');
                $lombaRaw  = strtoupper($this->clean_text(isset($cols[5]) ? $cols[5] : 'TANDING'));
                $kelas     = $this->clean_kelas(isset($cols[6]) ? $cols[6] : 'Kelas Umum');
                $levelRaw  = strtoupper($this->clean_text(isset($cols[7]) ? $cols[7] : 'PEMULA'));
            } else {
                // Fallback format lama (7 kolom)
                $nama      = $this->clean_text(isset($cols[0]) ? $cols[0] : '');
                $kontingen = $this->clean_text(isset($cols[1]) ? $cols[1] : '');
                $kelas     = $this->clean_kelas(isset($cols[2]) ? $cols[2] : 'Kelas Umum');
                $lombaRaw  = strtoupper($this->clean_text(isset($cols[3]) ? $cols[3] : 'TANDING'));
                $jenjang   = normalize_jenjang(isset($cols[4]) ? $cols[4] : '', 'REMAJA');
                $jkRaw     = strtoupper($this->clean_text(isset($cols[5]) ? $cols[5] : ''));
                $levelRaw  = (strpos($lombaRaw, 'PRESTASI') !== FALSE) ? 'PRESTASI' : 'PEMULA';
            }

            if ($nama === '') {
                $skippedCount++;
                continue;
            }
            if ($kontingen === '') $kontingen = 'PERORANGAN';

            $gender = (strpos($jkRaw, 'PEREMPUAN') !== FALSE || strpos($jkRaw, 'PUTRI') !== FALSE || $jkRaw === 'P') ? 'Putri' : 'Putra';
            $isPrestasi = (strpos($levelRaw, 'PRESTASI') !== FALSE);

            $kategoriLomba = ($lombaRaw !== '') ? $lombaRaw : 'TANDING';
            $isTanding = (strpos($kategoriLomba, 'TANDING') !== FALSE || strpos($kategoriLomba, 'FIGHT') !== FALSE || strpos($kategoriLomba, 'TARUNG') !== FALSE);
            if ($isTanding) {
                $jenis = $isPrestasi ? 'TANDING_PRESTASI' : 'TANDING_PEMASALAN';
                $subKat = $isPrestasi ? 'PRESTASI' : 'PEMULA';
            } else {
                $jenis = 'SENI';
                $subKat = $isPrestasi ? 'PRESTASI' : 'PEMULA';
            }

            // Lookup / create Kontingen
            $kNorm = strtoupper($kontingen);
            if (!isset($kontingenCache[$kNorm])) {
                $kontingenCache[$kNorm] = $this->Jadwal_model->save_kontingen($this->turnamen_id, array('nama' => $kontingen));
            }
            $kid = $kontingenCache[$kNorm];

            // Lookup / create Kategori
            $katKey = strtoupper($kategoriLomba . '|' . $jenis . '|' . $jenjang . '|' . $gender . '|' . $kelas . '|' . $subKat);
            if (!isset($kategoriCache[$katKey])) {
                $kategoriCache[$katKey] = $this->Jadwal_model->save_kategori($this->turnamen_id, array(
                    'nama'           => $kelas,
                    'kategori_lomba' => $kategoriLomba,
                    'jenis'          => $jenis,
                    'jenjang'        => $jenjang,
                    'gender'         => $gender,
                    'sub_kategori'   => $subKat,
                    'pool_size'      => 0,
                    'durasi_menit'   => ($jenis === 'SENI') ? 4 : 5,
                ));
            }
            $katId = $kategoriCache[$katKey];

            $batchPeserta[] = array(
                'turnamen_id'  => (int)$this->turnamen_id,
                'kontingen_id' => $kid,
                'kategori_id'  => $katId,
                'nama'         => $nama,
                'gender'       => $gender,
                'berat_badan'  => '',
                'catatan'      => $subKat,
            );
            $importedCount++;

            if (count($batchPeserta) >= 250) {
                $this->db->insert_batch('ps_peserta', $batchPeserta);
                $batchPeserta = array();
            }
        }
        if (!empty($batchPeserta)) {
            $this->db->insert_batch('ps_peserta', $batchPeserta);
        }
        $this->db->trans_complete();

        if ($this->db->trans_status() === FALSE) {
            $this->session->set_flashdata('error', 'Gagal menyimpan data peserta ke database.');
            redirect('peserta');
        }

        if ($importedCount === 0) {
            $this->session->set_flashdata('error', 'Tidak ada data peserta yang berhasil diupload (semua baris memiliki nama peserta kosong).');
            redirect('peserta');
        }

        $this->log_aksi('IMPORT_PESERTA', 'ps_peserta', null, 'Import ' . $importedCount . ' peserta dari ' . $origName);
        $msg = 'Berhasil mengupload ' . number_format($importedCount, 0, ',', '.') . ' data peserta (' . count($kontingenCache) . ' kontingen, ' . count($kategoriCache) . ' kategori).';
        if ($skippedCount > 0) {
            $msg .= ' ' . number_format($skippedCount, 0, ',', '.') . ' baris kosong dilewati.';
        }
        $this->session->set_flashdata('success', $msg);
        $this->session->set_flashdata('import_report', array(
            'file_name'       => isset($_FILES['csv_file']['name']) ? (string)$_FILES['csv_file']['name'] : $origName,
            'imported_count'  => (int)$importedCount,
            'skipped_count'   => (int)$skippedCount,
            'kontingen_count' => count($kontingenCache),
            'kategori_count'  => count($kategoriCache),
            'replace_all'     => (bool)$this->input->post('replace_all'),
        ));
        redirect('peserta');
    }

    /* ============================================================
       ID CARD PESERTA (MASTER TEMPLATE & CETAK OTOMATIS)
       ============================================================ */

    private function ensure_idcard_table()
    {
        if (!$this->db->table_exists('ps_idcard_config')) {
            $this->db->query("CREATE TABLE IF NOT EXISTS `ps_idcard_config` (
                `id` int(11) NOT NULL AUTO_INCREMENT,
                `turnamen_id` int(11) NOT NULL,
                `template_image` varchar(255) DEFAULT NULL,
                `layout_json` text DEFAULT NULL,
                `updated_at` datetime DEFAULT NULL,
                PRIMARY KEY (`id`),
                UNIQUE KEY `uniq_turnamen_idcard` (`turnamen_id`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
        }
    }

    private function default_idcard_layout()
    {
        return array(
            'card_width_mm'  => 90,
            'card_height_mm' => 125,
            'fields' => array(
                'nama' => array(
                    'label'       => 'Nama Peserta',
                    'visible'     => TRUE,
                    'x'           => 50,
                    'y'           => 61.5,
                    'size'        => 13,
                    'color'       => '#111827',
                    'bold'        => TRUE,
                    'uppercase'   => TRUE,
                    'align'       => 'center',
                    'max_width'   => 80,
                    'single_line' => TRUE,
                ),
                'kontingen' => array(
                    'label'       => 'Kontingen',
                    'visible'     => TRUE,
                    'x'           => 50,
                    'y'           => 68,
                    'size'        => 11,
                    'color'       => '#1f2937',
                    'bold'        => TRUE,
                    'uppercase'   => TRUE,
                    'align'       => 'center',
                    'max_width'   => 80,
                    'single_line' => TRUE,
                ),
                'detail' => array(
                    'label'       => 'Kategori, Jenjang, Kelas, Gender',
                    'visible'     => TRUE,
                    'x'           => 50,
                    'y'           => 74.5,
                    'size'        => 10,
                    'color'       => '#b91c1c',
                    'bold'        => TRUE,
                    'uppercase'   => TRUE,
                    'align'       => 'center',
                    'max_width'   => 80,
                    'single_line' => TRUE,
                ),
            ),
            'photo' => array(
                'visible' => TRUE,
                'x'       => 50,
                'y'       => 44,
                'width'   => 28,
                'height'  => 24,
                'radius'  => 4,
            ),
            'custom_texts' => array(),
        );
    }

    private function normalize_idcard_layout($raw)
    {
        $defaults = $this->default_idcard_layout();
        if (!is_array($raw)) {
            return $defaults;
        }
        $w = isset($raw['card_width_mm']) ? (float)$raw['card_width_mm'] : $defaults['card_width_mm'];
        $h = isset($raw['card_height_mm']) ? (float)$raw['card_height_mm'] : $defaults['card_height_mm'];
        $out = array(
            'card_width_mm'  => max(40, min(210, $w)),
            'card_height_mm' => max(40, min(297, $h)),
            'fields'         => array(),
            'photo'          => $defaults['photo'],
            'custom_texts'   => array(),
        );
        if (isset($raw['photo']) && is_array($raw['photo'])) {
            $rp = $raw['photo'];
            $out['photo'] = array(
                'visible' => isset($rp['visible']) ? (bool)$rp['visible'] : $defaults['photo']['visible'],
                'x'       => max(0, min(100, isset($rp['x']) ? (float)$rp['x'] : $defaults['photo']['x'])),
                'y'       => max(0, min(100, isset($rp['y']) ? (float)$rp['y'] : $defaults['photo']['y'])),
                'width'   => max(5, min(90, isset($rp['width']) ? (float)$rp['width'] : $defaults['photo']['width'])),
                'height'  => max(5, min(90, isset($rp['height']) ? (float)$rp['height'] : $defaults['photo']['height'])),
                'radius'  => max(0, min(50, isset($rp['radius']) ? (float)$rp['radius'] : $defaults['photo']['radius'])),
            );
        }
        $rawFields = isset($raw['fields']) && is_array($raw['fields']) ? $raw['fields'] : array();
        foreach ($defaults['fields'] as $key => $def) {
            $rf = isset($rawFields[$key]) && is_array($rawFields[$key]) ? $rawFields[$key] : array();
            $align = isset($rf['align']) && in_array($rf['align'], array('left', 'center', 'right'), TRUE)
                ? $rf['align']
                : $def['align'];
            $color = isset($rf['color']) && preg_match('/^#[0-9a-fA-F]{6}$/', trim((string)$rf['color']))
                ? trim((string)$rf['color'])
                : $def['color'];
            $out['fields'][$key] = array(
                'label'     => $def['label'],
                'visible'   => isset($rf['visible']) ? (bool)$rf['visible'] : $def['visible'],
                'x'         => max(0, min(100, isset($rf['x']) ? (float)$rf['x'] : $def['x'])),
                'y'         => max(0, min(100, isset($rf['y']) ? (float)$rf['y'] : $def['y'])),
                'size'      => max(6, min(48, isset($rf['size']) ? (float)$rf['size'] : $def['size'])),
                'color'     => $color,
                'bold'      => isset($rf['bold']) ? (bool)$rf['bold'] : $def['bold'],
                'uppercase' => isset($rf['uppercase']) ? (bool)$rf['uppercase'] : $def['uppercase'],
                'align'       => $align,
                'max_width'   => max(20, min(100, isset($rf['max_width']) ? (float)$rf['max_width'] : $def['max_width'])),
                'single_line' => isset($rf['single_line']) ? (bool)$rf['single_line'] : $def['single_line'],
            );
        }

        $rawCustom = isset($raw['custom_texts']) && is_array($raw['custom_texts']) ? $raw['custom_texts'] : array();
        $cIdx = 0;
        foreach ($rawCustom as $ct) {
            if (!is_array($ct)) continue;
            $cIdx++;
            if ($cIdx > 15) break;
            $cid = isset($ct['id']) && preg_match('/^[a-zA-Z0-9_-]{1,32}$/', (string)$ct['id'])
                ? (string)$ct['id']
                : ('custom_' . $cIdx);
            $cAlign = isset($ct['align']) && in_array($ct['align'], array('left', 'center', 'right'), TRUE)
                ? $ct['align']
                : 'center';
            $cColor = isset($ct['color']) && preg_match('/^#[0-9a-fA-F]{6}$/', trim((string)$ct['color']))
                ? trim((string)$ct['color'])
                : '#111827';
            $out['custom_texts'][] = array(
                'id'          => $cid,
                'text'        => trim((string)(isset($ct['text']) ? $ct['text'] : 'TULISAN CUSTOM')),
                'visible'     => isset($ct['visible']) ? (bool)$ct['visible'] : TRUE,
                'x'           => max(0, min(100, isset($ct['x']) ? (float)$ct['x'] : 50)),
                'y'           => max(0, min(100, isset($ct['y']) ? (float)$ct['y'] : 85)),
                'size'        => max(6, min(48, isset($ct['size']) ? (float)$ct['size'] : 12)),
                'color'       => $cColor,
                'bold'        => isset($ct['bold']) ? (bool)$ct['bold'] : TRUE,
                'uppercase'   => isset($ct['uppercase']) ? (bool)$ct['uppercase'] : FALSE,
                'align'       => $cAlign,
                'max_width'   => max(20, min(100, isset($ct['max_width']) ? (float)$ct['max_width'] : 80)),
                'single_line' => isset($ct['single_line']) ? (bool)$ct['single_line'] : TRUE,
            );
        }
        return $out;
    }

    private function get_idcard_config()
    {
        $this->ensure_idcard_table();
        $row = $this->db->get_where('ps_idcard_config', array('turnamen_id' => (int)$this->turnamen_id))->row();
        $templateImage = '';
        $rawLayout = null;
        if ($row) {
            if (!empty($row->template_image) && is_file(FCPATH . ltrim($row->template_image, '/'))) {
                $templateImage = $row->template_image;
            }
            if (!empty($row->layout_json)) {
                $decoded = json_decode($row->layout_json, TRUE);
                if (is_array($decoded)) {
                    $rawLayout = $decoded;
                }
            }
        }
        return array(
            'template_image' => $templateImage,
            'layout'         => $this->normalize_idcard_layout($rawLayout),
        );
    }

    public function id_card()
    {
        $jenjangList = $this->Jadwal_model->get_jenjang_list($this->turnamen_id);
        $filter      = $this->build_filter_from_input('get', $jenjangList);

        $data['page_title']          = 'ID Card Peserta';
        $data['rows']                = $this->Jadwal_model->get_peserta($this->turnamen_id, $filter);
        $data['kontingen']           = $this->Jadwal_model->get_kontingen($this->turnamen_id);
        $data['kategori']            = $this->Jadwal_model->get_kategori($this->turnamen_id);
        $data['kategori_lomba_list'] = $this->Jadwal_model->get_kategori_lomba_list($this->turnamen_id);
        $data['jenjang_list']        = $jenjangList;
        $data['selected_jenjang']    = $filter['selected_jenjang'];
        $data['jenjang_applied']     = $filter['jenjang_applied'];
        $data['is_filtered']         = $this->is_filter_active($filter);
        $data['filter_summary']      = $this->build_filter_summary($filter, $jenjangList);
        $data['filter']              = $filter;
        $data['idcard_config']       = $this->get_idcard_config();

        $kCounts = array();
        $cntRows = $this->db->select('kontingen_id, COUNT(*) AS jml')
            ->where('turnamen_id', (int)$this->turnamen_id)
            ->group_by('kontingen_id')
            ->get('ps_peserta')
            ->result();
        foreach ($cntRows as $cr) {
            $kCounts[(int)$cr->kontingen_id] = (int)$cr->jml;
        }
        $data['kontingen_counts'] = $kCounts;

        $photoInfo = $this->get_peserta_photo_map();
        $data['photo_map']   = $photoInfo['map'];
        $data['photo_count'] = $photoInfo['count'];

        $this->render('admin/peserta_idcard', $data);
    }

    private function normalize_photo_key($str)
    {
        return strtolower(preg_replace('/[^a-zA-Z0-9]+/', '', (string)$str));
    }

    private function get_peserta_photo_map()
    {
        $dirRel = 'assets/uploads/peserta_foto/t_' . (int)$this->turnamen_id . '/';
        $dirAbs = FCPATH . $dirRel;
        $map = array();
        $count = 0;
        if (is_dir($dirAbs)) {
            $files = @scandir($dirAbs);
            if (is_array($files)) {
                $allowed = array('jpg', 'jpeg', 'png', 'webp');
                foreach ($files as $f) {
                    if ($f === '.' || $f === '..') continue;
                    $full = $dirAbs . $f;
                    if (!is_file($full)) continue;
                    $ext = strtolower(pathinfo($f, PATHINFO_EXTENSION));
                    if (!in_array($ext, $allowed, TRUE)) continue;
                    $base = pathinfo($f, PATHINFO_FILENAME);
                    $key  = $this->normalize_photo_key($base);
                    if ($key !== '') {
                        $map[$key] = $dirRel . $f;
                    }
                    // Fallback: jika nama file diawali nomor urut seperti 001_Ahmad_Fauzi.jpg
                    $noPrefix = preg_replace('/^\d+[_\-\s]+/', '', $base);
                    $keyNoPrefix = $this->normalize_photo_key($noPrefix);
                    if ($keyNoPrefix !== '' && !isset($map[$keyNoPrefix])) {
                        $map[$keyNoPrefix] = $dirRel . $f;
                    }
                    $count++;
                }
            }
        }
        return array('map' => $map, 'count' => $count);
    }

    public function id_card_upload_photos()
    {
        $dirRel = 'assets/uploads/peserta_foto/t_' . (int)$this->turnamen_id . '/';
        $dirAbs = FCPATH . $dirRel;
        if (!is_dir($dirAbs)) {
            @mkdir($dirAbs, 0777, TRUE);
        }

        $saved = 0;
        $skipped = 0;
        $allowed = array('jpg', 'jpeg', 'png', 'webp');

        if (!empty($_FILES['photos']['name']) && is_array($_FILES['photos']['name'])) {
            $total = count($_FILES['photos']['name']);
            for ($i = 0; $i < $total; $i++) {
                $err  = isset($_FILES['photos']['error'][$i]) ? (int)$_FILES['photos']['error'][$i] : UPLOAD_ERR_NO_FILE;
                $name = isset($_FILES['photos']['name'][$i]) ? basename((string)$_FILES['photos']['name'][$i]) : '';
                $tmp  = isset($_FILES['photos']['tmp_name'][$i]) ? $_FILES['photos']['tmp_name'][$i] : '';
                $size = isset($_FILES['photos']['size'][$i]) ? (int)$_FILES['photos']['size'][$i] : 0;

                if ($err !== UPLOAD_ERR_OK || $name === '' || $tmp === '' || $size > 5 * 1024 * 1024) {
                    $skipped++;
                    continue;
                }
                $ext = strtolower(pathinfo($name, PATHINFO_EXTENSION));
                if (!in_array($ext, $allowed, TRUE)) {
                    $skipped++;
                    continue;
                }
                $base = pathinfo($name, PATHINFO_FILENAME);
                $safeBase = preg_replace('/[^a-zA-Z0-9_\-\s\.\']+/', '', $base);
                $safeBase = trim($safeBase);
                if ($safeBase === '') {
                    $skipped++;
                    continue;
                }
                $dest = $dirAbs . $safeBase . '.' . $ext;
                if (@move_uploaded_file($tmp, $dest)) {
                    $this->optimize_idcard_image($dest, 500, 82);
                    $saved++;
                } else {
                    $skipped++;
                }
            }
        }

        $photoInfo = $this->get_peserta_photo_map();
        $this->output
            ->set_content_type('application/json')
            ->set_output(json_encode(array(
                'ok'      => TRUE,
                'saved'   => $saved,
                'skipped' => $skipped,
                'total'   => $photoInfo['count'],
            )));
    }

    public function id_card_clear_photos()
    {
        $dirAbs = FCPATH . 'assets/uploads/peserta_foto/t_' . (int)$this->turnamen_id . '/';
        if (is_dir($dirAbs)) {
            $files = @scandir($dirAbs);
            if (is_array($files)) {
                foreach ($files as $f) {
                    if ($f === '.' || $f === '..') continue;
                    $full = $dirAbs . $f;
                    if (is_file($full)) @unlink($full);
                }
            }
        }
        $this->session->set_flashdata('success', 'Semua foto peserta di folder telah dihapus.');
        redirect('peserta/id_card');
    }

    private function optimize_idcard_image($absPath, $maxDim = 1200, $quality = 85)
    {
        if (!function_exists('imagecreatefromstring') || !is_file($absPath)) {
            return;
        }
        $info = @getimagesize($absPath);
        if (!$info || empty($info[0]) || empty($info[1])) {
            return;
        }
        $w = (int)$info[0];
        $h = (int)$info[1];
        $mime = isset($info['mime']) ? $info['mime'] : '';
        if ($w <= $maxDim && $h <= $maxDim) {
            return;
        }
        $raw = @file_get_contents($absPath);
        if ($raw === FALSE) return;
        $src = @imagecreatefromstring($raw);
        if (!$src) return;

        $ratio = min($maxDim / $w, $maxDim / $h);
        $nw = max(1, (int)round($w * $ratio));
        $nh = max(1, (int)round($h * $ratio));
        $dst = imagecreatetruecolor($nw, $nh);

        if ($mime === 'image/png' || $mime === 'image/webp') {
            imagealphablending($dst, FALSE);
            imagesavealpha($dst, TRUE);
            $trans = imagecolorallocatealpha($dst, 255, 255, 255, 127);
            imagefilledrectangle($dst, 0, 0, $nw, $nh, $trans);
        }
        imagecopyresampled($dst, $src, 0, 0, 0, 0, $nw, $nh, $w, $h);

        if ($mime === 'image/png') {
            @imagepng($dst, $absPath, 6);
        } elseif ($mime === 'image/webp' && function_exists('imagewebp')) {
            @imagewebp($dst, $absPath, $quality);
        } else {
            @imagejpeg($dst, $absPath, $quality);
        }
        imagedestroy($src);
        imagedestroy($dst);
    }

    public function id_card_upload()
    {
        $this->ensure_idcard_table();
        if (empty($_FILES['master_image']['name']) || (int)$_FILES['master_image']['error'] !== UPLOAD_ERR_OK) {
            $this->session->set_flashdata('error', 'Pilih file gambar master ID Card terlebih dahulu.');
            redirect('peserta/id_card');
            return;
        }

        $ext = strtolower(pathinfo($_FILES['master_image']['name'], PATHINFO_EXTENSION));
        $allowedExt = array('png', 'jpg', 'jpeg', 'webp');
        if (!in_array($ext, $allowedExt, TRUE)) {
            $this->session->set_flashdata('error', 'Format gambar harus PNG, JPG, JPEG, atau WEBP.');
            redirect('peserta/id_card');
            return;
        }
        if ((int)$_FILES['master_image']['size'] > 5 * 1024 * 1024) {
            $this->session->set_flashdata('error', 'Ukuran gambar master ID Card maksimal 5 MB.');
            redirect('peserta/id_card');
            return;
        }

        $uploadDir = FCPATH . 'assets/uploads/idcard/';
        if (!is_dir($uploadDir)) {
            @mkdir($uploadDir, 0777, TRUE);
        }

        $newName  = 'idcard_t' . (int)$this->turnamen_id . '_' . time() . '.' . $ext;
        $destPath = $uploadDir . $newName;
        if (!@move_uploaded_file($_FILES['master_image']['tmp_name'], $destPath)) {
            $this->session->set_flashdata('error', 'Gagal menyimpan file master ID Card ke server.');
            redirect('peserta/id_card');
            return;
        }
        $this->optimize_idcard_image($destPath, 1800, 94);

        $relPath  = 'assets/uploads/idcard/' . $newName;
        $existing = $this->db->get_where('ps_idcard_config', array('turnamen_id' => (int)$this->turnamen_id))->row();
        if ($existing) {
            if (!empty($existing->template_image)) {
                $oldFile = FCPATH . ltrim($existing->template_image, '/');
                if (is_file($oldFile)) {
                    @unlink($oldFile);
                }
            }
            $this->db->where('turnamen_id', (int)$this->turnamen_id)->update('ps_idcard_config', array(
                'template_image' => $relPath,
                'updated_at'     => date('Y-m-d H:i:s'),
            ));
        } else {
            $this->db->insert('ps_idcard_config', array(
                'turnamen_id'    => (int)$this->turnamen_id,
                'template_image' => $relPath,
                'layout_json'    => json_encode($this->default_idcard_layout()),
                'updated_at'     => date('Y-m-d H:i:s'),
            ));
        }

        $this->log_aksi('UPLOAD_IDCARD', 'ps_idcard_config', (int)$this->turnamen_id, 'Upload master gambar ID Card: ' . $newName);
        $this->session->set_flashdata('success', 'Master gambar ID Card berhasil diupload. Data peserta otomatis terpasang di atas template.');
        redirect('peserta/id_card');
    }

    public function id_card_delete_image()
    {
        $this->ensure_idcard_table();
        $existing = $this->db->get_where('ps_idcard_config', array('turnamen_id' => (int)$this->turnamen_id))->row();
        if ($existing && !empty($existing->template_image)) {
            $oldFile = FCPATH . ltrim($existing->template_image, '/');
            if (is_file($oldFile)) {
                @unlink($oldFile);
            }
            $this->db->where('turnamen_id', (int)$this->turnamen_id)->update('ps_idcard_config', array(
                'template_image' => NULL,
                'updated_at'     => date('Y-m-d H:i:s'),
            ));
            $this->log_aksi('DELETE_IDCARD', 'ps_idcard_config', (int)$this->turnamen_id, 'Hapus master gambar ID Card');
            $this->session->set_flashdata('success', 'Master gambar ID Card dihapus.');
        }
        redirect('peserta/id_card');
    }

    public function id_card_save_layout()
    {
        $this->ensure_idcard_table();
        $rawJson = $this->input->post('layout_json');
        $decoded = json_decode((string)$rawJson, TRUE);
        $layout  = $this->normalize_idcard_layout($decoded);
        $encoded = json_encode($layout);

        $existing = $this->db->get_where('ps_idcard_config', array('turnamen_id' => (int)$this->turnamen_id))->row();
        if ($existing) {
            $this->db->where('turnamen_id', (int)$this->turnamen_id)->update('ps_idcard_config', array(
                'layout_json' => $encoded,
                'updated_at'  => date('Y-m-d H:i:s'),
            ));
        } else {
            $this->db->insert('ps_idcard_config', array(
                'turnamen_id'    => (int)$this->turnamen_id,
                'template_image' => NULL,
                'layout_json'    => $encoded,
                'updated_at'     => date('Y-m-d H:i:s'),
            ));
        }

        if ($this->input->is_ajax_request()) {
            $this->output
                ->set_content_type('application/json')
                ->set_output(json_encode(array('ok' => TRUE, 'layout' => $layout)));
            return;
        }

        $this->session->set_flashdata('success', 'Posisi & tampilan teks ID Card berhasil disimpan.');
        redirect('peserta/id_card');
    }

    public function id_card_print()
    {
        $jenjangList = $this->Jadwal_model->get_jenjang_list($this->turnamen_id);
        $filter      = $this->build_filter_from_input('get', $jenjangList);
        $rows        = $this->Jadwal_model->get_peserta($this->turnamen_id, $filter);

        $idsRaw = trim((string)$this->input->get('ids'));
        if ($idsRaw !== '') {
            $selectedIds = array_map('intval', array_filter(explode(',', $idsRaw)));
            if (!empty($selectedIds)) {
                $idMap = array_flip($selectedIds);
                $rows = array_values(array_filter($rows, function($r) use ($idMap) {
                    return isset($idMap[(int)$r->id]);
                }));
            }
        }

        $kIdsRaw = trim((string)$this->input->get('kontingen_ids'));
        if ($kIdsRaw !== '') {
            $selectedKIds = array_map('intval', array_filter(explode(',', $kIdsRaw)));
            if (!empty($selectedKIds)) {
                $kIdMap = array_flip($selectedKIds);
                $rows = array_values(array_filter($rows, function($r) use ($kIdMap) {
                    return isset($kIdMap[(int)$r->kontingen_id]);
                }));
            }
        }

        $sort = trim((string)$this->input->get('sort'));
        if (!in_array($sort, array('kontingen_nama', 'kontingen_kelas', 'kelas_nama', 'nama', 'jenjang_kelas'), TRUE)) {
            $sort = ($kIdsRaw !== '') ? 'kontingen_nama' : 'kelas_nama';
        }

        usort($rows, function($a, $b) use ($sort) {
            $kA = strtoupper((string)$a->kontingen_nama);
            $kB = strtoupper((string)$b->kontingen_nama);
            $nA = strtoupper((string)$a->nama);
            $nB = strtoupper((string)$b->nama);
            $cA = strtoupper((string)$a->kategori_nama);
            $cB = strtoupper((string)$b->kategori_nama);
            $jA = strtoupper((string)$a->kategori_jenjang);
            $jB = strtoupper((string)$b->kategori_jenjang);

            if ($sort === 'kontingen_nama') {
                return strcmp($kA, $kB) ?: strcmp($nA, $nB);
            }
            if ($sort === 'kontingen_kelas') {
                return strcmp($kA, $kB) ?: strcmp($cA, $cB) ?: strcmp($nA, $nB);
            }
            if ($sort === 'nama') {
                return strcmp($nA, $nB);
            }
            if ($sort === 'jenjang_kelas') {
                return strcmp($jA, $jB) ?: strcmp($cA, $cB) ?: strcmp($nA, $nB);
            }
            // kelas_nama (default)
            return strcmp($cA, $cB) ?: strcmp($nA, $nB);
        });

        $paper = trim((string)$this->input->get('paper'));
        if (!in_array($paper, array('a4_portrait', 'a4_landscape', 'f4_portrait'), TRUE)) {
            $paper = 'a4_portrait';
        }
        $gapMm = $this->input->get('gap_mm');
        $gapMm = ($gapMm !== null && $gapMm !== '') ? max(0, min(20, (float)$gapMm)) : 4;

        $groupKontingen = ($this->input->get('group_kontingen') === '1');
        $pageBreakKontingen = ($this->input->get('page_break_kontingen') === '1');
        if ($pageBreakKontingen) {
            $groupKontingen = TRUE;
        }

        $photoInfo = $this->get_peserta_photo_map();
        $data['rows']          = $rows;
        $data['idcard_config'] = $this->get_idcard_config();
        $data['turnamen']      = $this->active_turnamen;
        $data['photo_map']     = $photoInfo['map'];
        $data['print_opts']    = array(
            'sort'                 => $sort,
            'group_kontingen'      => $groupKontingen,
            'page_break_kontingen' => $pageBreakKontingen,
            'paper'                => $paper,
            'gap_mm'               => $gapMm,
        );
        $this->load->view('admin/peserta_idcard_print', $data);
    }
}
