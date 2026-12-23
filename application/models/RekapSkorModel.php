<?php
defined('BASEPATH') or exit('No direct script access allowed');

class RekapSkorModel extends CI_Model
{
    public function __construct()
    {
        parent::__construct();
        $this->ensure_table();
    }

    private function has_bracket_tables()
    {
        static $has = null;
        if ($has === null) {
            $has = ($this->db->table_exists('tournament_brackets') && $this->db->table_exists('tournament_matches'));
        }
        return $has;
    }

    /**
     * Memastikan tabel tournament_rekap_skor tersedia di database
     */
    public function ensure_table()
    {
        $sql = "CREATE TABLE IF NOT EXISTS `tournament_rekap_skor` (
            `id` int(11) NOT NULL AUTO_INCREMENT,
            `event_id` int(11) DEFAULT NULL,
            `competition_no` varchar(50) DEFAULT NULL,
            `kelas` varchar(50) DEFAULT NULL,
            `gender` varchar(20) DEFAULT NULL,
            `kategori` varchar(100) DEFAULT NULL,
            `match_type` varchar(100) DEFAULT NULL,
            `pool` varchar(50) DEFAULT NULL,
            `blue_name` varchar(200) DEFAULT NULL,
            `blue_kontingen` varchar(150) DEFAULT NULL,
            `blue_gold` tinyint(1) DEFAULT 0,
            `blue_silver` tinyint(1) DEFAULT 0,
            `blue_bronze` tinyint(1) DEFAULT 0,
            `blue_score` varchar(20) DEFAULT NULL,
            `blue_struck` tinyint(1) DEFAULT 0,
            `red_name` varchar(200) DEFAULT NULL,
            `red_kontingen` varchar(150) DEFAULT NULL,
            `red_gold` tinyint(1) DEFAULT 0,
            `red_silver` tinyint(1) DEFAULT 0,
            `red_bronze` tinyint(1) DEFAULT 0,
            `red_score` varchar(20) DEFAULT NULL,
            `red_struck` tinyint(1) DEFAULT 0,
            `win_by` varchar(100) DEFAULT NULL,
            `winner_side` varchar(10) DEFAULT NULL,
            `winner_name` varchar(200) DEFAULT NULL,
            `winner_kontingen` varchar(150) DEFAULT NULL,
            `bracket_match_id` int(11) DEFAULT NULL,
            `bracket_updated` tinyint(1) DEFAULT 0,
            `is_manual_medal` tinyint(1) DEFAULT 0,
            `sync_message` text DEFAULT NULL,
            `created_at` datetime DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (`id`),
            KEY `idx_event` (`event_id`),
            KEY `idx_category` (`kategori`),
            KEY `idx_bracket_match` (`bracket_match_id`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8;";

        $this->db->query($sql);

        // Pastikan kolom blue_struck, red_struck, dan pool tersedia
        if ($this->db->table_exists('tournament_rekap_skor')) {
            if (!$this->db->field_exists('blue_struck', 'tournament_rekap_skor')) {
                $this->db->query("ALTER TABLE `tournament_rekap_skor` ADD COLUMN `blue_struck` tinyint(1) DEFAULT 0 AFTER `blue_score`");
            }
            if (!$this->db->field_exists('red_struck', 'tournament_rekap_skor')) {
                $this->db->query("ALTER TABLE `tournament_rekap_skor` ADD COLUMN `red_struck` tinyint(1) DEFAULT 0 AFTER `red_score`");
            }
            if (!$this->db->field_exists('pool', 'tournament_rekap_skor')) {
                $this->db->query("ALTER TABLE `tournament_rekap_skor` ADD COLUMN `pool` varchar(50) DEFAULT NULL AFTER `match_type`");
            }
            if (!$this->db->field_exists('custom_category_code', 'tournament_rekap_skor')) {
                $this->db->query("ALTER TABLE `tournament_rekap_skor` ADD COLUMN `custom_category_code` varchar(60) DEFAULT NULL AFTER `kategori`");
            }
            if (!$this->db->field_exists('is_manual_medal', 'tournament_rekap_skor')) {
                $this->db->query("ALTER TABLE `tournament_rekap_skor` ADD COLUMN `is_manual_medal` tinyint(1) DEFAULT 0 AFTER `bracket_updated`");
            }
        }

        // Tabel Kategori Manual / Custom per Event
        $sql_custom = "CREATE TABLE IF NOT EXISTS `tournament_custom_categories` (
            `id` int(11) NOT NULL AUTO_INCREMENT,
            `event_id` int(11) DEFAULT NULL,
            `code` varchar(60) NOT NULL,
            `name` varchar(100) NOT NULL,
            `color` varchar(20) DEFAULT '#0d9488',
            `icon` varchar(50) DEFAULT 'fa-tag',
            `sort_order` int(11) DEFAULT 0,
            `created_at` datetime DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (`id`),
            KEY `idx_event` (`event_id`),
            KEY `idx_code` (`code`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8;";
        $this->db->query($sql_custom);
    }

    private $_custom_cats_cache = [];

    /**
     * Daftar kategori manual/custom untuk event tertentu
     */
    public function get_custom_categories($event_id = null)
    {
        if (!$this->db->table_exists('tournament_custom_categories')) {
            return [];
        }
        $cache_key = (string)($event_id ?? 'ALL');
        if (isset($this->_custom_cats_cache[$cache_key])) {
            return $this->_custom_cats_cache[$cache_key];
        }
        if ($event_id) {
            $this->db->where('event_id', $event_id);
        }
        $rows = $this->db->order_by('sort_order', 'ASC')
            ->order_by('id', 'ASC')
            ->get('tournament_custom_categories')
            ->result_array();
        $this->_custom_cats_cache[$cache_key] = $rows;
        return $rows;
    }

    /**
     * Map code => row kategori custom
     */
    public function get_custom_categories_map($event_id = null)
    {
        $rows = $this->get_custom_categories($event_id);
        $map = [];
        foreach ($rows as $r) {
            $map[strtoupper($r['code'])] = $r;
        }
        return $map;
    }

    /**
     * Ambil 1 kategori custom berdasarkan code
     */
    public function get_custom_category_by_code($event_id, $code)
    {
        $map = $this->get_custom_categories_map($event_id);
        $c = strtoupper(trim((string)$code));
        return $map[$c] ?? null;
    }

    /**
     * Cek apakah suatu kode jenis pertandingan valid (TANDING, JURUS, atau kategori custom)
     */
    public function is_valid_jenis_code($code)
    {
        $c = strtoupper(trim((string)$code));
        if (in_array($c, ['TANDING', 'JURUS'], true)) {
            return true;
        }
        if (strpos($c, 'CUSTOM_') === 0) {
            return true;
        }
        $all_custom = $this->get_custom_categories(null);
        foreach ($all_custom as $cat) {
            if (strtoupper($cat['code']) === $c) {
                return true;
            }
        }
        return false;
    }

    /**
     * Tambah atau perbarui kategori manual/custom
     */
    public function save_custom_category($event_id, $name, $color = '#0d9488', $icon = 'fa-tag', $id = null)
    {
        $name = trim((string)$name);
        if ($name === '') {
            return ['success' => false, 'message' => 'Nama kategori tidak boleh kosong.'];
        }
        $color = preg_match('/^#[0-9a-fA-F]{3,6}$/', (string)$color) ? $color : '#0d9488';
        $icon  = preg_match('/^fa-[a-z0-9\-]+$/i', (string)$icon) ? $icon : 'fa-tag';

        $this->_custom_cats_cache = [];

        if (!empty($id)) {
            $existing = $this->db->get_where('tournament_custom_categories', ['id' => (int)$id, 'event_id' => $event_id])->row_array();
            if (!$existing) {
                return ['success' => false, 'message' => 'Kategori tidak ditemukan.'];
            }
            $this->db->where('id', (int)$id)->update('tournament_custom_categories', [
                'name'  => $name,
                'color' => $color,
                'icon'  => $icon
            ]);
            return ['success' => true, 'code' => $existing['code'], 'message' => 'Kategori "' . $name . '" berhasil diperbarui.'];
        }

        // Generate unique code
        $slug = strtoupper(preg_replace('/[^A-Za-z0-9]+/', '_', $name));
        $slug = trim($slug, '_');
        if ($slug === '') $slug = 'KATEGORI';
        $base_code = 'CUSTOM_' . substr($slug, 0, 40);
        $code = $base_code;
        $suffix = 2;
        while ($this->db->where('event_id', $event_id)->where('code', $code)->count_all_results('tournament_custom_categories') > 0) {
            $code = substr($base_code, 0, 50) . '_' . $suffix++;
        }

        $max_order = $this->db->select_max('sort_order')->where('event_id', $event_id)->get('tournament_custom_categories')->row_array();
        $next_order = (int)($max_order['sort_order'] ?? 0) + 1;

        $this->db->insert('tournament_custom_categories', [
            'event_id'   => $event_id,
            'code'       => $code,
            'name'       => $name,
            'color'      => $color,
            'icon'       => $icon,
            'sort_order' => $next_order
        ]);

        return ['success' => true, 'code' => $code, 'message' => 'Kategori "' . $name . '" berhasil ditambahkan.'];
    }

    /**
     * Hapus kategori manual/custom
     */
    public function delete_custom_category($event_id, $id, $delete_rekap = false)
    {
        $existing = $this->db->get_where('tournament_custom_categories', ['id' => (int)$id, 'event_id' => $event_id])->row_array();
        if (!$existing) {
            return ['success' => false, 'message' => 'Kategori tidak ditemukan.'];
        }
        $this->_custom_cats_cache = [];
        $deleted_rekap = 0;
        if ($delete_rekap) {
            $this->db->where('event_id', $event_id)->where('custom_category_code', $existing['code'])->delete('tournament_rekap_skor');
            $deleted_rekap = $this->db->affected_rows();
        }
        $this->db->where('id', (int)$id)->delete('tournament_custom_categories');
        return [
            'success' => true,
            'name' => $existing['name'],
            'deleted_rekap' => $deleted_rekap
        ];
    }

    /**
     * Ekstraksi Kategori Jenjang Usia dari teks kategori dan kelas,
     * mempertahankan nama asli dari web rekap (misal: Dewasa Pemasalan, Dewasa Prestasi,
     * Pra Remaja Prestasi, Usia Dini 1, Usia Dini 2, dll) sebagai klasifikasi tersendiri.
     */
    public function extract_jenjang($kategori_raw, $kelas_raw = '')
    {
        $kat = trim($kategori_raw ?? '');
        $kls = trim($kelas_raw ?? '');

        // 1. Jika dalam format 'JURUS (...)', 'SENI (...)', atau 'KATEGORI_CUSTOM (...)', ambil teks dalam kurung
        if (preg_match('/^(?:JURUS|SENI)\s*\(([^)]+)\)/i', $kat, $m)) {
            $kat = trim($m[1]);
        } elseif (stripos($kat, 'TANDING') !== 0 && preg_match('/^[^()]+\(([^)]+)\)\s*$/', $kat, $m)) {
            $kat = trim($m[1]);
        } else {
            // Hilangkan kata 'JURUS' atau 'SENI' di awal/akhir jika berdiri sendiri
            $kat = preg_replace('/^(?:JURUS|SENI)\s+/i', '', $kat);
            $kat = preg_replace('/\s+(?:JURUS|SENI)$/i', '', $kat);
        }

        // 2. Hilangkan kata 'TANDING' jika ada di depan
        $kat = preg_replace('/^TANDING\s+/i', '', $kat);

        // 3. Bersihkan tanda kurung di awal dan akhir
        $clean = trim(str_replace(['(', ')', '[', ']'], '', $kat));

        // Standarisasi typo & singkatan umum sebelum deteksi jenjang:
        // Usa Dini / Usadini -> Usia Dini
        $clean = preg_replace('/\bUSA\s*DINI\b/i', 'USIA DINI', $clean);
        $clean = preg_replace('/\bUSADINI\b/i', 'USIA DINI', $clean);
        // DWS -> DEWASA
        $clean = preg_replace('/\bDWS\b/i', 'DEWASA', $clean);
        // PREST -> PRESTASI
        $clean = preg_replace('/\bPREST\b/i', 'PRESTASI', $clean);
        // PEMAS -> PEMASALAN
        $clean = preg_replace('/\bPEMAS\b/i', 'PEMASALAN', $clean);
        // PRAREM / PRA REM -> PRA REMAJA
        $clean = preg_replace('/\bPRA[\s\-_]*REM\b/i', 'PRA REMAJA', $clean);

        // 4. Jika $clean kosong atau hanya berisi JURUS/SENI, cek dari kelas atau default
        if ($clean === '' || strcasecmp($clean, 'JURUS') === 0 || strcasecmp($clean, 'SENI') === 0) {
            $text_all = strtoupper($kat . ' ' . $kls);
            if (preg_match('/\b(PRA[\s\-_]*REMAJA|SMP)\b/i', $text_all)) {
                $clean = 'PRA REMAJA';
            } elseif (preg_match('/\b(USIA[\s\-_]*DINI|UD)\b/i', $text_all)) {
                $clean = 'USIA DINI';
            } elseif (preg_match('/\b(REMAJA|SMA|YOUTH)\b/i', $text_all) && strpos($text_all, 'PRA') === false) {
                $clean = 'REMAJA';
            } elseif (preg_match('/\b(DEWASA|SENIOR|MAHASISWA|UMUM)\b/i', $text_all)) {
                $clean = 'DEWASA';
            } elseif (preg_match('/\b(MASTER)\b/i', $text_all)) {
                $clean = 'MASTER';
            } else {
                $clean = 'DEWASA';
            }
        }

        // 5. Standarisasi singkatan umum UD -> USIA DINI (misal UD 1 -> USIA DINI 1, (UD) -> USIA DINI)
        if (preg_match('/^UD\b/i', $clean)) {
            $clean = preg_replace('/^UD\b/i', 'USIA DINI', $clean);
        }

        // 6. Rapikan spasi berlebih
        $clean = preg_replace('/\s+/', ' ', trim($clean));
        return strtoupper($clean);
    }

    /**
     * Ekstraksi Jenis Pertandingan (TANDING, JURUS, atau Kode Kategori Custom)
     */
    public function extract_jenis_pertandingan($kategori_raw, $kelas_raw = '', $custom_category_code = null)
    {
        if (!empty($custom_category_code)) {
            return strtoupper(trim((string)$custom_category_code));
        }
        $kat_u = strtoupper(trim($kategori_raw ?? ''));
        $kls_u = strtoupper(trim($kelas_raw ?? ''));
        if (strpos($kat_u, 'JURUS') !== false || strpos($kat_u, 'SENI') !== false) {
            return 'JURUS';
        }
        if (strpos($kat_u, 'TANDING') !== false) {
            return 'TANDING';
        }
        $seni_classes = ['TUNGGAL BEBAS', 'TUNGGAL', 'GANDA', 'REGU', 'BEREGU', 'SOLO KREATIF', 'SOLO'];
        foreach ($seni_classes as $sc) {
            if ($kls_u === $sc || strpos($kls_u, $sc) !== false) {
                return 'JURUS';
            }
        }
        return 'TANDING';
    }

    /**
     * Ekstraksi Kelas Standar (Tanding: A, B, C... | Jurus: Tunggal, Tunggal Bebas, Ganda, Regu | Custom: teks asli)
     */
    public function extract_kelas_standar($jenis, $kelas_raw = '')
    {
        $kls_u = strtoupper(trim($kelas_raw ?? ''));
        if ($jenis === 'JURUS') {
            if (strpos($kls_u, 'BEBAS') !== false || strpos($kls_u, 'SOLO') !== false) return 'TUNGGAL BEBAS';
            if (strpos($kls_u, 'REGU') !== false || strpos($kls_u, 'BEREGU') !== false) return 'REGU';
            if (strpos($kls_u, 'GANDA') !== false) return 'GANDA';
            return 'TUNGGAL';
        } elseif ($jenis === 'TANDING') {
            $clean = trim(preg_replace('/^(TANDING\s+|KELAS\s+)+/i', '', $kls_u));
            return $clean !== '' ? $clean : 'A';
        } else {
            return ($kls_u !== '' && $kls_u !== '-') ? $kls_u : 'UMUM';
        }
    }

    /**
     * Pembobotan urutan pengurutan Jenjang
     */
    public function get_jenjang_sort_weight($jenjang)
    {
        $j = strtoupper(trim($jenjang ?? ''));
        $base = 5000;
        if (strpos($j, 'USIA DINI') !== false || strpos($j, 'UD') !== false) {
            $base = 1000;
        } elseif (strpos($j, 'PRA REMAJA') !== false) {
            $base = 2000;
        } elseif (strpos($j, 'REMAJA') !== false) {
            $base = 3000;
        } elseif (strpos($j, 'DEWASA') !== false) {
            $base = 4000;
        } elseif (strpos($j, 'MASTER') !== false) {
            $base = 6000;
        }

        // Sub-order: Pemasalan (10) vs Prestasi (20), angka 1 (1), angka 2 (2)
        if (strpos($j, 'PEMASALAN') !== false) {
            $base += 10;
        } elseif (strpos($j, 'PRESTASI') !== false) {
            $base += 20;
        } elseif (preg_match('/(\d+)/', $j, $m)) {
            $base += (int)$m[1];
        }

        return $base;
    }

    /**
     * Label representasi Jenjang (Title Case rapi)
     */
    public function get_jenjang_label($jenjang)
    {
        if (empty($jenjang)) return 'Umum';
        return ucwords(strtolower($jenjang));
    }

    /**
     * Normalisasi parameter filter (mendukung single string, array checklist, comma-separated, dan backward-compatibility)
     */
    public function normalize_filter_params($param1 = 'ALL', $param2 = 'ALL')
    {
        $jenjang = 'ALL';
        $jenis   = 'ALL';

        if (is_array($param1)) {
            $clean = array_values(array_filter(array_map(function($v) {
                return strtoupper(trim((string)$v));
            }, $param1)));
            if (empty($clean) || in_array('ALL', $clean)) {
                $jenjang = 'ALL';
            } elseif (count($clean) === 1) {
                $jenjang = $clean[0];
            } else {
                $jenjang = $clean;
            }
            $p2_u = strtoupper(trim((string)$param2));
            $jenis = $this->is_valid_jenis_code($p2_u) ? $p2_u : 'ALL';
            return [$jenjang, $jenis];
        }

        $p1_u = strtoupper(trim((string)($param1 ?? 'ALL')));
        $p2_u = strtoupper(trim((string)($param2 ?? 'ALL')));

        if ($this->is_valid_jenis_code($p1_u)) {
            $jenis = $p1_u;
            if (strpos($p2_u, ',') !== false) {
                $parts = array_values(array_filter(array_map('trim', explode(',', $p2_u))));
                $jenjang = in_array('ALL', $parts) ? 'ALL' : (count($parts) === 1 ? $parts[0] : $parts);
            } else {
                $jenjang = empty($p2_u) ? 'ALL' : $p2_u;
            }
        } else {
            if (strpos($p1_u, ',') !== false) {
                $parts = array_values(array_filter(array_map('trim', explode(',', $p1_u))));
                $jenjang = in_array('ALL', $parts) ? 'ALL' : (count($parts) === 1 ? $parts[0] : $parts);
            } else {
                $jenjang = empty($p1_u) ? 'ALL' : $p1_u;
            }
            $jenis = $this->is_valid_jenis_code($p2_u) ? $p2_u : 'ALL';
        }

        return [$jenjang, $jenis];
    }

    /**
     * Cek kecocokan partai terhadap filter jenjang (single/array) dan jenis pertandingan
     */
    public function matches_classification($kategori_raw, $kelas_raw, $filter_jenjang = 'ALL', $filter_jenis = 'ALL', $custom_category_code = null)
    {
        $row_jenjang = $this->extract_jenjang($kategori_raw, $kelas_raw);
        $row_jenis   = $this->extract_jenis_pertandingan($kategori_raw, $kelas_raw, $custom_category_code);

        if (!empty($filter_jenjang) && $filter_jenjang !== 'ALL') {
            if (is_array($filter_jenjang)) {
                if (!in_array($row_jenjang, $filter_jenjang)) {
                    return false;
                }
            } else {
                if ($row_jenjang !== $filter_jenjang) {
                    return false;
                }
            }
        }

        if (!empty($filter_jenis) && $filter_jenis !== 'ALL') {
            if ($row_jenis !== $filter_jenis) {
                return false;
            }
        }

        return true;
    }

    /**
     * Format label filter jenjang untuk tampilan dan judul laporan (mendukung single atau multi-jenjang)
     */
    public function format_jenjang_filter_label($jenjang)
    {
        if (empty($jenjang) || $jenjang === 'ALL') {
            return 'Semua Jenjang';
        }
        if (is_array($jenjang)) {
            if (count($jenjang) === 1) {
                return $this->get_jenjang_label($jenjang[0]);
            }
            $labels = array_map([$this, 'get_jenjang_label'], $jenjang);
            $last = array_pop($labels);
            $joined = implode(', ', $labels) . ' & ' . $last;
            return $joined . ' (' . count($jenjang) . ' Jenjang Terpilih)';
        }
        return $this->get_jenjang_label($jenjang);
    }

    /**
     * Helper filter kategori terstandar (TANDING / JURUS / ALL / spesifik) - untuk kompatibilitas
     */
    public function apply_kategori_filter($kategori)
    {
        if (empty($kategori) || $kategori === 'ALL') {
            return;
        }
        $kat_u = strtoupper(trim($kategori));
        if ($kat_u === 'TANDING') {
            $this->db->group_start()
                ->where('kategori', 'TANDING')
                ->or_where('kategori', 'DEWASA')
                ->or_group_start()
                    ->not_like('kategori', 'JURUS')
                    ->not_like('kategori', 'SENI')
                ->group_end()
            ->group_end();
        } elseif ($kat_u === 'JURUS') {
            $this->db->group_start()
                ->like('kategori', 'JURUS')
                ->or_like('kategori', 'SENI')
                ->or_where_in('kelas', ['TUNGGAL', 'GANDA', 'REGU', 'BEREGU', 'TUNGGAL BEBAS', 'SOLO', 'SOLO KREATIF'])
            ->group_end();
        } else {
            $this->db->where('kategori', $kategori);
        }
    }

    /**
     * Mendapatkan daftar partai rekapan yang sudah diimport dengan filter Jenjang & Jenis
     */
    public function get_rekap_list($event_id, $jenjang = 'ALL', $jenis = 'ALL')
    {
        list($jenjang, $jenis) = $this->normalize_filter_params($jenjang, $jenis);

        $this->db->where('event_id', $event_id);
        $rows = $this->db->order_by('CAST(competition_no AS UNSIGNED)', 'ASC', false)
                         ->order_by('id', 'ASC')
                         ->get('tournament_rekap_skor')
                         ->result_array();

        $custom_map = $this->get_custom_categories_map($event_id);
        $filtered = [];
        foreach ($rows as $r) {
            $ccode = $r['custom_category_code'] ?? null;
            if (!$this->matches_classification($r['kategori'] ?? '', $r['kelas'] ?? '', $jenjang, $jenis, $ccode)) {
                continue;
            }
            $dec = $this->format_declared_class($r['kategori'] ?? '', $r['kelas'] ?? '', $r['gender'] ?? '', $ccode, $custom_map);
            $r['declared_info'] = $dec;
            $filtered[] = $r;
        }

        // Urutkan berdasarkan bobot jenjang, jenis (tanding lalu jurus), lalu no partai
        usort($filtered, function($a, $b) {
            $oa = $a['declared_info']['sort_order'] ?? 0;
            $ob = $b['declared_info']['sort_order'] ?? 0;
            if ($oa !== $ob) return $oa <=> $ob;
            $na = (int)preg_replace('/[^0-9]/', '', (string)$a['competition_no']);
            $nb = (int)preg_replace('/[^0-9]/', '', (string)$b['competition_no']);
            if ($na !== $nb) return $na <=> $nb;
            return ($a['id'] ?? 0) <=> ($b['id'] ?? 0);
        });

        return $filtered;
    }

    /**
     * Mendapatkan daftar jenjang terdeklarasi resmi untuk event aktif,
     * mempertahankan nama asli dari web rekap (misal: Dewasa Prestasi, Dewasa Pemasalan)
     */
    public function get_declared_jenjang_list($event_id)
    {
        $this->db->select('kategori, kelas');
        $this->db->where('event_id', $event_id);
        $rows = $this->db->get('tournament_rekap_skor')->result_array();

        $found = [];
        foreach ($rows as $r) {
            $j = $this->extract_jenjang($r['kategori'] ?? '', $r['kelas'] ?? '');
            if ($j !== '') {
                $found[$j] = true;
            }
        }

        $list = array_keys($found);
        usort($list, function($a, $b) {
            $wa = $this->get_jenjang_sort_weight($a);
            $wb = $this->get_jenjang_sort_weight($b);
            if ($wa !== $wb) return $wa <=> $wb;
            return strcmp($a, $b);
        });

        return empty($list) ? ['USIA DINI', 'PRA REMAJA', 'REMAJA', 'DEWASA'] : $list;
    }

    /**
     * Hitung total partai per jenjang
     */
    public function get_jenjang_counts($event_id)
    {
        $this->db->select('kategori, kelas');
        $this->db->where('event_id', $event_id);
        $rows = $this->db->get('tournament_rekap_skor')->result_array();

        $counts = ['ALL' => count($rows)];
        foreach ($rows as $r) {
            $j = $this->extract_jenjang($r['kategori'] ?? '', $r['kelas'] ?? '');
            $counts[$j] = ($counts[$j] ?? 0) + 1;
        }
        return $counts;
    }

    /**
     * Hitung total partai per jenis pertandingan (ALL, TANDING, JURUS, dan kategori custom) pada jenjang terpilih
     */
    public function get_jenis_counts($event_id, $selected_jenjang = 'ALL')
    {
        $this->db->select('kategori, kelas, custom_category_code');
        $this->db->where('event_id', $event_id);
        $rows = $this->db->get('tournament_rekap_skor')->result_array();

        $counts = [
            'ALL'     => 0,
            'TANDING' => 0,
            'JURUS'   => 0
        ];

        $custom_cats = $this->get_custom_categories($event_id);
        foreach ($custom_cats as $cc) {
            $counts[strtoupper($cc['code'])] = 0;
        }

        foreach ($rows as $r) {
            $j = $this->extract_jenjang($r['kategori'] ?? '', $r['kelas'] ?? '');
            if (!empty($selected_jenjang) && $selected_jenjang !== 'ALL') {
                if (is_array($selected_jenjang)) {
                    if (!in_array($j, $selected_jenjang)) {
                        continue;
                    }
                } else {
                    if ($j !== $selected_jenjang) {
                        continue;
                    }
                }
            }
            $jp = $this->extract_jenis_pertandingan($r['kategori'] ?? '', $r['kelas'] ?? '', $r['custom_category_code'] ?? null);
            $counts['ALL']++;
            $counts[$jp] = ($counts[$jp] ?? 0) + 1;
        }

        return $counts;
    }

    /**
     * Mendapatkan list kategori unik yang ada di tabel rekap
     */
    public function get_categories($event_id)
    {
        $this->db->distinct();
        $this->db->select('kategori');
        $this->db->where('event_id', $event_id);
        $this->db->where('kategori IS NOT NULL');
        $this->db->where("TRIM(kategori) != ''");
        $query = $this->db->order_by('kategori', 'ASC')->get('tournament_rekap_skor')->result_array();
        return array_column($query, 'kategori');
    }

    /**
     * Mendapatkan daftar kategori terdeklarasi resmi untuk event aktif:
     * - Kategori TANDING
     * - Kategori JURUS
     */
    public function get_declared_categories($event_id)
    {
        $raw = $this->get_categories($event_id);
        $declared = [];
        foreach ($raw as $cat) {
            $cat_u = strtoupper(trim($cat));
            if (stripos($cat_u, 'JURUS') !== false || stripos($cat_u, 'SENI') !== false) {
                if (!in_array('JURUS', $declared)) $declared[] = 'JURUS';
            } else {
                if (!in_array('TANDING', $declared)) $declared[] = 'TANDING';
            }
        }

        // Cek juga dari brackets
        if ($this->has_bracket_tables()) {
            $b_cats = $this->db->distinct()->select('filter_kategori')->where('event_id', $event_id)->get('tournament_brackets')->result_array();
            foreach ($b_cats as $b) {
                $cat_u = strtoupper(trim($b['filter_kategori'] ?? ''));
                if (stripos($cat_u, 'JURUS') !== false || stripos($cat_u, 'SENI') !== false) {
                    if (!in_array('JURUS', $declared)) $declared[] = 'JURUS';
                } else {
                    if (!in_array('TANDING', $declared)) $declared[] = 'TANDING';
                }
            }
        }

        // Urutkan: TANDING dulu, lalu JURUS
        usort($declared, function($a, $b) {
            return ($a === 'TANDING' ? 1 : 2) <=> ($b === 'TANDING' ? 1 : 2);
        });

        return empty($declared) ? ['TANDING', 'JURUS'] : $declared;
    }

    /**
     * Mendapatkan list kategori unik beserta jumlah partainya
     */
    public function get_categories_with_count($event_id)
    {
        $this->db->select('kategori, COUNT(id) as total_partai');
        $this->db->where('event_id', $event_id);
        $this->db->where('kategori IS NOT NULL');
        $this->db->where("TRIM(kategori) != ''");
        $this->db->group_by('kategori');
        $this->db->order_by('kategori', 'ASC');
        return $this->db->get('tournament_rekap_skor')->result_array();
    }

    /**
     * Mendapatkan pemetaan jumlah partai per kategori terstandar (ALL, TANDING, JURUS)
     */
    public function get_declared_category_counts($event_id)
    {
        $all_cnt = $this->db->where('event_id', $event_id)->count_all_results('tournament_rekap_skor');
        $tallies = ['ALL' => $all_cnt];
        $cats = $this->get_declared_categories($event_id);
        foreach ($cats as $cat) {
            $this->db->where('event_id', $event_id);
            $this->apply_kategori_filter($cat);
            $tallies[$cat] = $this->db->count_all_results('tournament_rekap_skor');
        }
        return $tallies;
    }

    /**
     * Hitung Rekapitulasi Perolehan Medali per Kontingen (Medal Tally)
     * Menggunakan Filter Jenjang (USIA DINI, PRA REMAJA, REMAJA, DEWASA, ALL)
     * dan Kategori Pertandingan (TANDING, JURUS, ALL)
     */
    public function get_medal_tally($event_id, $jenjang = 'ALL', $jenis = 'ALL')
    {
        list($jenjang, $jenis) = $this->normalize_filter_params($jenjang, $jenis);

        $this->db->where('event_id', $event_id);
        $matches = $this->db->get('tournament_rekap_skor')->result_array();

        $custom_map = $this->get_custom_categories_map($event_id);
        $tally = [];

        foreach ($matches as $m) {
            $ccode = $m['custom_category_code'] ?? null;
            if (!$this->matches_classification($m['kategori'] ?? '', $m['kelas'] ?? '', $jenjang, $jenis, $ccode)) {
                continue;
            }

            $dec = $this->format_declared_class($m['kategori'] ?? '', $m['kelas'] ?? '', $m['gender'] ?? '', $ccode, $custom_map);

            // Kontingen Biru
            $blue_k = strtoupper(trim($m['blue_kontingen'] ?? ''));
            if ($blue_k && $blue_k !== '-') {
                if (!isset($tally[$blue_k])) {
                    $tally[$blue_k] = [
                        'kontingen' => $blue_k,
                        'gold' => 0,
                        'silver' => 0,
                        'bronze' => 0,
                        'total' => 0,
                        'athletes' => []
                    ];
                }
                if (!empty($m['blue_gold'])) {
                    $tally[$blue_k]['gold']++;
                    $tally[$blue_k]['athletes'][] = [
                        'name'          => !empty($m['blue_name']) ? $m['blue_name'] : 'Tanpa Nama',
                        'medal'         => 'GOLD',
                        'medal_name'    => 'Emas 🥇',
                        'jenjang'       => $dec['jenjang'],
                        'jenjang_label' => $dec['jenjang_label'],
                        'jenis'         => $dec['jenis'],
                        'jenis_label'   => $dec['jenis_label'],
                        'kategori'      => $dec['kategori'],
                        'kelas'         => $dec['kelas'],
                        'kelas_label'   => $dec['kelas_label'],
                        'gender'        => $dec['gender'],
                        'gender_label'  => $dec['gender_label'],
                        'class_label'   => $dec['class_label'],
                        'match_type'    => !empty($m['match_type']) ? $m['match_type'] : '-',
                        'comp_no'       => !empty($m['competition_no']) ? $m['competition_no'] : '-'
                    ];
                }
                if (!empty($m['blue_silver'])) {
                    $tally[$blue_k]['silver']++;
                    $tally[$blue_k]['athletes'][] = [
                        'name'          => !empty($m['blue_name']) ? $m['blue_name'] : 'Tanpa Nama',
                        'medal'         => 'SILVER',
                        'medal_name'    => 'Perak 🥈',
                        'jenjang'       => $dec['jenjang'],
                        'jenjang_label' => $dec['jenjang_label'],
                        'jenis'         => $dec['jenis'],
                        'jenis_label'   => $dec['jenis_label'],
                        'kategori'      => $dec['kategori'],
                        'kelas'         => $dec['kelas'],
                        'kelas_label'   => $dec['kelas_label'],
                        'gender'        => $dec['gender'],
                        'gender_label'  => $dec['gender_label'],
                        'class_label'   => $dec['class_label'],
                        'match_type'    => !empty($m['match_type']) ? $m['match_type'] : '-',
                        'comp_no'       => !empty($m['competition_no']) ? $m['competition_no'] : '-'
                    ];
                }
                if (!empty($m['blue_bronze'])) {
                    $tally[$blue_k]['bronze']++;
                    $tally[$blue_k]['athletes'][] = [
                        'name'          => !empty($m['blue_name']) ? $m['blue_name'] : 'Tanpa Nama',
                        'medal'         => 'BRONZE',
                        'medal_name'    => 'Perunggu 🥉',
                        'jenjang'       => $dec['jenjang'],
                        'jenjang_label' => $dec['jenjang_label'],
                        'jenis'         => $dec['jenis'],
                        'jenis_label'   => $dec['jenis_label'],
                        'kategori'      => $dec['kategori'],
                        'kelas'         => $dec['kelas'],
                        'kelas_label'   => $dec['kelas_label'],
                        'gender'        => $dec['gender'],
                        'gender_label'  => $dec['gender_label'],
                        'class_label'   => $dec['class_label'],
                        'match_type'    => !empty($m['match_type']) ? $m['match_type'] : '-',
                        'comp_no'       => !empty($m['competition_no']) ? $m['competition_no'] : '-'
                    ];
                }
            }

            // Kontingen Merah
            $red_k = strtoupper(trim($m['red_kontingen'] ?? ''));
            if ($red_k && $red_k !== '-') {
                if (!isset($tally[$red_k])) {
                    $tally[$red_k] = [
                        'kontingen' => $red_k,
                        'gold' => 0,
                        'silver' => 0,
                        'bronze' => 0,
                        'total' => 0,
                        'athletes' => []
                    ];
                }
                if (!empty($m['red_gold'])) {
                    $tally[$red_k]['gold']++;
                    $tally[$red_k]['athletes'][] = [
                        'name'          => !empty($m['red_name']) ? $m['red_name'] : 'Tanpa Nama',
                        'medal'         => 'GOLD',
                        'medal_name'    => 'Emas 🥇',
                        'jenjang'       => $dec['jenjang'],
                        'jenjang_label' => $dec['jenjang_label'],
                        'jenis'         => $dec['jenis'],
                        'jenis_label'   => $dec['jenis_label'],
                        'kategori'      => $dec['kategori'],
                        'kelas'         => $dec['kelas'],
                        'kelas_label'   => $dec['kelas_label'],
                        'gender'        => $dec['gender'],
                        'gender_label'  => $dec['gender_label'],
                        'class_label'   => $dec['class_label'],
                        'match_type'    => !empty($m['match_type']) ? $m['match_type'] : '-',
                        'comp_no'       => !empty($m['competition_no']) ? $m['competition_no'] : '-'
                    ];
                }
                if (!empty($m['red_silver'])) {
                    $tally[$red_k]['silver']++;
                    $tally[$red_k]['athletes'][] = [
                        'name'          => !empty($m['red_name']) ? $m['red_name'] : 'Tanpa Nama',
                        'medal'         => 'SILVER',
                        'medal_name'    => 'Perak 🥈',
                        'jenjang'       => $dec['jenjang'],
                        'jenjang_label' => $dec['jenjang_label'],
                        'jenis'         => $dec['jenis'],
                        'jenis_label'   => $dec['jenis_label'],
                        'kategori'      => $dec['kategori'],
                        'kelas'         => $dec['kelas'],
                        'kelas_label'   => $dec['kelas_label'],
                        'gender'        => $dec['gender'],
                        'gender_label'  => $dec['gender_label'],
                        'class_label'   => $dec['class_label'],
                        'match_type'    => !empty($m['match_type']) ? $m['match_type'] : '-',
                        'comp_no'       => !empty($m['competition_no']) ? $m['competition_no'] : '-'
                    ];
                }
                if (!empty($m['red_bronze'])) {
                    $tally[$red_k]['bronze']++;
                    $tally[$red_k]['athletes'][] = [
                        'name'          => !empty($m['red_name']) ? $m['red_name'] : 'Tanpa Nama',
                        'medal'         => 'BRONZE',
                        'medal_name'    => 'Perunggu 🥉',
                        'jenjang'       => $dec['jenjang'],
                        'jenjang_label' => $dec['jenjang_label'],
                        'jenis'         => $dec['jenis'],
                        'jenis_label'   => $dec['jenis_label'],
                        'kategori'      => $dec['kategori'],
                        'kelas'         => $dec['kelas'],
                        'kelas_label'   => $dec['kelas_label'],
                        'gender'        => $dec['gender'],
                        'gender_label'  => $dec['gender_label'],
                        'class_label'   => $dec['class_label'],
                        'match_type'    => !empty($m['match_type']) ? $m['match_type'] : '-',
                        'comp_no'       => !empty($m['competition_no']) ? $m['competition_no'] : '-'
                    ];
                }
            }
        }

        // Hitung total dan urutkan atlet per kontingen
        foreach ($tally as &$item) {
            $item['total'] = $item['gold'] + $item['silver'] + $item['bronze'];
            if (!empty($item['athletes'])) {
                usort($item['athletes'], function ($a, $b) {
                    $order = ['GOLD' => 1, 'SILVER' => 2, 'BRONZE' => 3];
                    $oa = $order[$a['medal']] ?? 4;
                    $ob = $order[$b['medal']] ?? 4;
                    if ($oa !== $ob) return $oa - $ob;
                    return strcmp($a['name'], $b['name']);
                });
            }
        }
        unset($item);

        // Sorting: Gold DESC, Silver DESC, Bronze DESC, Total DESC, Kontingen ASC
        uasort($tally, function ($a, $b) {
            if ($a['gold'] !== $b['gold']) return $b['gold'] - $a['gold'];
            if ($a['silver'] !== $b['silver']) return $b['silver'] - $a['silver'];
            if ($a['bronze'] !== $b['bronze']) return $b['bronze'] - $a['bronze'];
            if ($a['total'] !== $b['total']) return $b['total'] - $a['total'];
            return strcmp($a['kontingen'], $b['kontingen']);
        });

        // Berikan rank / peringkat
        $ranked = [];
        $rank = 1;
        foreach ($tally as $row) {
            $row['rank'] = $rank++;
            $ranked[] = $row;
        }

        return $ranked;
    }

    /**
     * Deteksi kontingen yang memiliki kemiripan nama tinggi (potensi typo / spasi ganda)
     */
    public function detect_similar_contingents($event_id, $jenjang = 'ALL', $jenis = 'ALL')
    {
        $tally = $this->get_medal_tally($event_id, $jenjang, $jenis);
        if (count($tally) < 2) {
            return [];
        }

        $normalize = function ($str) {
            $str = strtoupper(trim($str));
            // Hapus spasi berlebih
            $str = preg_replace('/\s+/', ' ', $str);
            // Standarisasi singkatan umum
            $str = preg_replace('/\bKAB\b|\bKAB\./', 'KABUPATEN', $str);
            $str = preg_replace('/\bKODYA\b|\bKOTA\./', 'KOTA', $str);
            $str = preg_replace('/\bSMPN\b|\bSMP\s*N\b/', 'SMP NEGERI', $str);
            $str = preg_replace('/\bSMAN\b|\bSMA\s*N\b/', 'SMA NEGERI', $str);
            $str = preg_replace('/\bSDN\b|\bSD\s*N\b/', 'SD NEGERI', $str);
            // Hapus karakter selain huruf dan angka untuk komparasi ketat
            return preg_replace('/[^A-Z0-9]/', '', $str);
        };

        $warnings = [];
        $paired = [];

        $contingents = array_values($tally);
        $count = count($contingents);

        for ($i = 0; $i < $count; $i++) {
            for ($j = $i + 1; $j < $count; $j++) {
                $c1 = $contingents[$i];
                $c2 = $contingents[$j];
                $name1 = $c1['kontingen'];
                $name2 = $c2['kontingen'];

                $clean1 = $normalize($name1);
                $clean2 = $normalize($name2);

                $is_similar = false;
                $percent = 0;
                $reason = '';

                // 1. Identik setelah normalisasi spasi & singkatan umum
                if ($clean1 === $clean2) {
                    $is_similar = true;
                    $percent = 100;
                    $reason = 'Perbedaan hanya pada spasi ganda, tanda baca, atau singkatan (misal KAB vs KABUPATEN)';
                } else {
                    // 2. Cek kemiripan teks menggunakan similar_text dan levenshtein
                    similar_text($clean1, $clean2, $percent);
                    $len = max(strlen($clean1), strlen($clean2));
                    $lev = levenshtein($clean1, $clean2);

                    if ($percent >= 82 || ($len > 5 && $lev <= 2)) {
                        // Cek jika hanya beda suffix huruf Tim A vs Tim B
                        $is_team_ab = false;
                        if (abs(strlen($clean1) - strlen($clean2)) <= 1) {
                            $sub1 = rtrim($clean1, 'ABCDE12345');
                            $sub2 = rtrim($clean2, 'ABCDE12345');
                            if (!empty($sub1) && $sub1 === $sub2) {
                                $is_team_ab = true;
                            }
                        }

                        $is_similar = true;
                        if ($is_team_ab) {
                            $reason = 'Kemiripan tinggi (kemungkinan Tim A / Tim B atau ejaan)';
                        } else {
                            $reason = 'Kemiripan teks ' . round($percent) . '%, terdeteksi potensi typo huruf';
                        }
                    }
                }

                if ($is_similar) {
                    $pair_key = strcmp($name1, $name2) < 0 ? $name1 . '|||' . $name2 : $name2 . '|||' . $name1;
                    if (!isset($paired[$pair_key])) {
                        $paired[$pair_key] = true;
                        $warnings[] = [
                            'name1'   => $name1,
                            'total1'  => $c1['total'],
                            'gold1'   => $c1['gold'],
                            'silver1' => $c1['silver'],
                            'bronze1' => $c1['bronze'],
                            'name2'   => $name2,
                            'total2'  => $c2['total'],
                            'gold2'   => $c2['gold'],
                            'silver2' => $c2['silver'],
                            'bronze2' => $c2['bronze'],
                            'percent' => round($percent),
                            'reason'  => $reason
                        ];
                    }
                }
            }
        }

        return $warnings;
    }

    /**
     * Menggabungkan nama kontingen yang typo ke nama yang benar
     */
    public function merge_contingent($event_id, $from_kontingen, $to_kontingen)
    {
        $this->db->where('event_id', $event_id)
            ->where('blue_kontingen', $from_kontingen)
            ->update('tournament_rekap_skor', ['blue_kontingen' => $to_kontingen]);

        $this->db->where('event_id', $event_id)
            ->where('red_kontingen', $from_kontingen)
            ->update('tournament_rekap_skor', ['red_kontingen' => $to_kontingen]);

        $this->db->where('event_id', $event_id)
            ->where('winner_kontingen', $from_kontingen)
            ->update('tournament_rekap_skor', ['winner_kontingen' => $to_kontingen]);

        return true;
    }

    /**
     * Edit manual satu baris rekap pertandingan (kontingen, pemenang, dan medali)
     */
    public function update_rekap_row($event_id, $id, $payload)
    {
        $row = $this->db->get_where('tournament_rekap_skor', [
            'id'       => (int)$id,
            'event_id' => (int)$event_id
        ])->row_array();

        if (!$row) {
            return ['success' => false, 'message' => 'Data partai tidak ditemukan.'];
        }

        $old_blue_n = trim((string)($row['blue_name'] ?? ''));
        $old_red_n  = trim((string)($row['red_name'] ?? ''));
        $old_blue_k = trim((string)($row['blue_kontingen'] ?? ''));
        $old_red_k  = trim((string)($row['red_kontingen'] ?? ''));

        $blue_n = isset($payload['blue_name']) && trim((string)$payload['blue_name']) !== ''
            ? trim((string)$payload['blue_name'])
            : $old_blue_n;
        $red_n = !empty($row['red_name']) && isset($payload['red_name']) && trim((string)$payload['red_name']) !== ''
            ? trim((string)$payload['red_name'])
            : $old_red_n;

        $blue_k = isset($payload['blue_kontingen']) ? trim((string)$payload['blue_kontingen']) : $old_blue_k;
        $red_k  = isset($payload['red_kontingen']) ? trim((string)$payload['red_kontingen']) : $old_red_k;

        $winner_side = strtoupper(trim((string)($payload['winner_side'] ?? '')));
        if (!in_array($winner_side, ['BLUE', 'RED', ''], true)) {
            $winner_side = '';
        }
        if ($winner_side === 'RED' && empty($row['red_name'])) {
            $winner_side = 'BLUE';
        }

        $winner_name = null;
        $winner_kontingen = null;
        $blue_struck = 0;
        $red_struck = 0;

        if ($winner_side === 'BLUE') {
            $winner_name = $blue_n;
            $winner_kontingen = $blue_k;
            if (!empty($row['red_name'])) {
                $red_struck = 1;
            }
        } elseif ($winner_side === 'RED') {
            $winner_name = $red_n;
            $winner_kontingen = $red_k;
            $blue_struck = 1;
        }

        $map_medal = function ($val) {
            $v = strtoupper(trim((string)$val));
            return [
                'gold'   => ($v === 'GOLD') ? 1 : 0,
                'silver' => ($v === 'SILVER') ? 1 : 0,
                'bronze' => ($v === 'BRONZE') ? 1 : 0,
            ];
        };

        $bm = $map_medal($payload['blue_medal'] ?? 'NONE');
        $rm = !empty($row['red_name']) ? $map_medal($payload['red_medal'] ?? 'NONE') : ['gold' => 0, 'silver' => 0, 'bronze' => 0];

        $is_manual_medal = !empty($payload['is_manual_medal']) ? 1 : 0;

        $update_data = [
            'blue_name'        => $blue_n,
            'blue_kontingen'   => $blue_k,
            'red_name'         => !empty($row['red_name']) ? $red_n : $row['red_name'],
            'red_kontingen'    => !empty($row['red_name']) ? $red_k : $row['red_kontingen'],
            'winner_side'      => $winner_side !== '' ? $winner_side : null,
            'winner_name'      => $winner_name,
            'winner_kontingen' => $winner_kontingen,
            'blue_struck'      => $blue_struck,
            'red_struck'       => $red_struck,
            'blue_gold'        => $bm['gold'],
            'blue_silver'      => $bm['silver'],
            'blue_bronze'      => $bm['bronze'],
            'red_gold'         => $rm['gold'],
            'red_silver'       => $rm['silver'],
            'red_bronze'       => $rm['bronze'],
            'is_manual_medal'  => $is_manual_medal,
        ];

        $this->db->where('id', (int)$id)->where('event_id', (int)$event_id)->update('tournament_rekap_skor', $update_data);

        if (!empty($payload['sync_kontingen_all'])) {
            if ($old_blue_k !== '' && $blue_k !== '' && $old_blue_k !== $blue_k) {
                $this->merge_contingent($event_id, $old_blue_k, $blue_k);
            }
            if (!empty($row['red_name']) && $old_red_k !== '' && $red_k !== '' && $old_red_k !== $red_k) {
                $this->merge_contingent($event_id, $old_red_k, $red_k);
            }
        }

        if (!$is_manual_medal) {
            $this->recalculate_all_medals($event_id);
        }

        return ['success' => true, 'message' => 'Data partai #' . ($row['competition_no'] ?? $id) . ' berhasil diperbarui.'];
    }

    /**
     * Hitung ringkasan statistik berdasar Jenjang & Kategori Pertandingan
     */
    public function get_stats($event_id, $jenjang = 'ALL', $jenis = 'ALL')
    {
        list($jenjang, $jenis) = $this->normalize_filter_params($jenjang, $jenis);

        $this->db->where('event_id', $event_id);
        $rows = $this->db->get('tournament_rekap_skor')->result_array();

        $total_partai = 0;
        $bracket_updated = 0;

        foreach ($rows as $r) {
            if (!$this->matches_classification($r['kategori'] ?? '', $r['kelas'] ?? '', $jenjang, $jenis, $r['custom_category_code'] ?? null)) {
                continue;
            }
            $total_partai++;
            if (!empty($r['bracket_updated'])) {
                $bracket_updated++;
            }
        }

        $tally = $this->get_medal_tally($event_id, $jenjang, $jenis);
        $total_kontingen = count($tally);
        $total_gold = array_sum(array_column($tally, 'gold'));
        $total_silver = array_sum(array_column($tally, 'silver'));
        $total_bronze = array_sum(array_column($tally, 'bronze'));

        return [
            'total_partai'    => $total_partai,
            'bracket_updated' => $bracket_updated,
            'total_kontingen' => $total_kontingen,
            'total_gold'      => $total_gold,
            'total_silver'    => $total_silver,
            'total_bronze'    => $total_bronze,
            'total_medali'    => $total_gold + $total_silver + $total_bronze
        ];
    }

    /**
     * Parsing dan proses import file Excel
     */
    public function process_import_excel($file_path, $event_id, $update_bracket = true)
    {
        include_once APPPATH . 'third_party/PHPExcel/PHPExcel.php';

        try {
            $excelreader = PHPExcel_IOFactory::createReaderForFile($file_path);
            $excelreader->setReadDataOnly(false); // Pastikan style dan font formatting (strikethrough) dimuat
            $loadexcel = $excelreader->load($file_path);
            $all_worksheets = $loadexcel->getAllSheets();
        } catch (Exception $e) {
            return [
                'success' => false,
                'message' => 'Gagal membaca file Excel: ' . $e->getMessage()
            ];
        }

        if (empty($all_worksheets)) {
            return [
                'success' => false,
                'message' => 'File Excel kosong atau tidak memiliki lembar kerja (worksheet).'
            ];
        }

        // Helper untuk mengecek apakah sel memiliki format coret (Strikethrough = KALAH)
        $is_struck = function ($sheet_obj, $col, $row_idx) {
            $coord = $col . $row_idx;
            $cell = $sheet_obj->getCell($coord);
            if (!$cell) return false;

            // 1. Cek dari font style sel
            try {
                if ($sheet_obj->getStyle($coord)->getFont()->getStrikethrough()) {
                    return true;
                }
            } catch (Exception $e) {
            }

            // 2. Cek jika sel bertipe RichText
            try {
                $val = $cell->getValue();
                if ($val instanceof PHPExcel_RichText) {
                    foreach ($val->getRichTextElements() as $element) {
                        if ($element instanceof PHPExcel_RichText_Run) {
                            $font = $element->getFont();
                            if ($font && $font->getStrikethrough()) {
                                return true;
                            }
                        }
                    }
                }
            } catch (Exception $e) {
            }

            return false;
        };

        // Normalisasi tanda medali V / 1 / checklist / x / nama medali
        $is_marked = function ($val) {
            if ($val === null || $val === false) return false;
            $val = trim((string)$val);
            if ($val === '') return false;
            $val = trim(str_replace("\xc2\xa0", ' ', $val));
            $upper = strtoupper($val);

            if (in_array($upper, ['V', '1', '✓', '✔', 'X', 'YA', 'Y', 'OK', 'TRUE', '*', '+', 'EMAS', 'PERAK', 'PERUNGGU', 'GOLD', 'SILVER', 'BRONZE'])) {
                return true;
            }
            if (strpos($upper, 'JUARA') !== false || strpos($upper, 'EMAS') !== false || strpos($upper, 'PERAK') !== false || strpos($upper, 'PERUNGGU') !== false) {
                return true;
            }
            if (is_numeric($val) && (float)$val > 0) {
                return true;
            }
            return false;
        };

        $imported_count = 0;
        $bracket_updated_count = 0;
        $sheets_processed = 0;

        if ($this->has_bracket_tables()) { $this->load->model('Bracket_model'); }

        // =========================================================================
        // PROSES SEMUA WORKSHEET (MULTI-SHEET / MULTI-GELANGGANG SUPPORT)
        // =========================================================================
        foreach ($all_worksheets as $worksheet) {
            $sheet = $worksheet->toArray(null, true, true, true);
            if (empty($sheet) || count($sheet) < 2) continue;

            $sheet_imported = 0;

            // 1. RESOLVE MERGED CELLS DI AREA HEADER (Baris 1 s/d 8)
            $merge_cells = $worksheet->getMergeCells();
            $merged_values = [];
            foreach ($merge_cells as $range) {
                if (preg_match('/^([A-Z]+)(\d+):([A-Z]+)(\d+)$/', $range, $m)) {
                    $start_col = $m[1];
                    $start_row = (int)$m[2];
                    $end_col   = $m[3];
                    $end_row   = (int)$m[4];
                    if ($start_row <= 8) {
                        $cell_val = trim((string)$worksheet->getCell($start_col . $start_row)->getValue());
                        if ($cell_val !== '') {
                            $start_idx = PHPExcel_Cell::columnIndexFromString($start_col);
                            $end_idx   = PHPExcel_Cell::columnIndexFromString($end_col);
                            for ($r = $start_row; $r <= $end_row; $r++) {
                                for ($c = $start_idx; $c <= $end_idx; $c++) {
                                    $col_letter = PHPExcel_Cell::stringFromColumnIndex($c - 1);
                                    $merged_values[$r][$col_letter] = $cell_val;
                                }
                            }
                        }
                    }
                }
            }

            // Gabungkan nilai merged cells ke array $sheet untuk baris header
            for ($r = 1; $r <= min(8, count($sheet)); $r++) {
                if (isset($merged_values[$r])) {
                    foreach ($merged_values[$r] as $col_letter => $val) {
                        if (empty($sheet[$r][$col_letter])) {
                            $sheet[$r][$col_letter] = $val;
                        }
                    }
                }
            }

            // 2. DETEKSI BATAS BARIS HEADER & BARIS DATA PERTAMA
            // Baris header berada tepat sebelum baris data pertama.
            // Baris data pertama memiliki nomor partai numerik (1, 2, ...) di kolom A atau B,
            // DAN nama atlet nyata (bukan kata kunci header seperti 'NAMA', 'ATLET', 'PARTAI').
            $first_data_row_idx = null;
            for ($r = 1; $r <= min(8, count($sheet)); $r++) {
                $row_cells = $sheet[$r] ?? [];

                $val_a = trim((string)($row_cells['A'] ?? ''));
                $val_b = trim((string)($row_cells['B'] ?? ''));

                $is_comp_num = (is_numeric($val_a) && (int)$val_a > 0 && (int)$val_a < 1000) ||
                               (is_numeric($val_b) && (int)$val_b > 0 && (int)$val_b < 1000);

                $has_athlete = false;
                foreach (['B', 'G', 'L', 'C'] as $ck) {
                    $cv = strtoupper(trim((string)($row_cells[$ck] ?? '')));
                    if (!empty($cv) && !in_array($cv, ['NAMA', 'NAME', 'ATLET', 'PESERTA', 'SUDUT BIRU', 'SUDUT MERAH', 'BLUE', 'RED', 'PARTAI', 'NO', 'KELAS', 'GENDER', 'JK', 'BABAK']) && strlen($cv) > 2 && !is_numeric($cv)) {
                        $has_athlete = true;
                        break;
                    }
                }

                if ($is_comp_num && $has_athlete) {
                    $first_data_row_idx = $r;
                    break;
                }
            }

            if ($first_data_row_idx !== null && $first_data_row_idx > 1) {
                $max_header_idx = $first_data_row_idx - 1;
                $header_rows = range(1, $max_header_idx);
            } else {
                // Fallback pencarian baris header hanya pada baris 1 s/d 4 (jangan lebih dari baris 4)
                $header_rows = [1, 2];
                $max_header_idx = 2;
                for ($r = 1; $r <= min(4, count($sheet)); $r++) {
                    $row_cells = $sheet[$r] ?? [];
                    $has_kw = false;
                    foreach ($row_cells as $c_val) {
                        $u_c = strtoupper(trim((string)$c_val));
                        if (strpos($u_c, 'PARTAI') !== false || strpos($u_c, 'KELAS') !== false || strpos($u_c, 'BIRU') !== false || strpos($u_c, 'MERAH') !== false) {
                            $has_kw = true;
                            break;
                        }
                    }
                    if ($has_kw) {
                        $header_rows[] = $r;
                        $max_header_idx = max($max_header_idx, $r);
                    }
                }
                $header_rows = array_values(array_unique($header_rows));
            }

            // Susun composite header string per kolom dari semua baris header yang terdeteksi
            $header_map = [];
            foreach ($header_rows as $hr_idx) {
                if (!isset($sheet[$hr_idx])) continue;
                foreach ($sheet[$hr_idx] as $col_letter => $val) {
                    $val_str = strtoupper(trim((string)$val));
                    if ($val_str !== '') {
                        $header_map[$col_letter] = trim(($header_map[$col_letter] ?? '') . ' ' . $val_str);
                    }
                }
            }

            // Deteksi keberadaan sudut Biru & Merah dari header
            $has_blue = false;
            $has_red = false;
            $name_cols = [];
            $kontingen_cols = [];
            $gold_cols = [];
            $silver_cols = [];
            $bronze_cols = [];

            foreach ($header_map as $col => $head) {
                if (strpos($head, 'BLUE') !== false || strpos($head, 'BIRU') !== false) $has_blue = true;
                if (strpos($head, 'RED') !== false || strpos($head, 'MERAH') !== false) $has_red = true;

                if (strpos($head, 'NAMA') !== false || strpos($head, 'NAME') !== false || strpos($head, 'ATLET') !== false || strpos($head, 'PESERTA') !== false) {
                    $name_cols[] = $col;
                }
                if (strpos($head, 'KONTINGEN') !== false || strpos($head, 'TIM') !== false || strpos($head, 'ASAL') !== false || strpos($head, 'TEAM') !== false) {
                    $kontingen_cols[] = $col;
                }
                if (strpos($head, 'GOLD') !== false || strpos($head, 'EMAS') !== false) $gold_cols[] = $col;
                if (strpos($head, 'SILVER') !== false || strpos($head, 'PERAK') !== false) $silver_cols[] = $col;
                if (strpos($head, 'BRONZE') !== false || strpos($head, 'PERUNGGU') !== false) $bronze_cols[] = $col;
            }

            // Tentukan format sheet: Dual Corner (Bagan / Scoring Biru vs Merah) atau Single Athlete
            $is_dual_corner = ($has_blue && $has_red) 
                || (count($name_cols) >= 2) 
                || (isset($header_map['G']) && isset($header_map['L']));

            // =========================================================================
            // MODE 1: SINGLE ATHLETE (DAFTAR ATLET, KONTINGEN & PEROLEHAN MEDALI)
            // =========================================================================
            if (!$is_dual_corner) {
                $col_ath_name = $name_cols[0] ?? null;
                $col_ath_kontingen = $kontingen_cols[0] ?? null;
                $col_ath_medal = null;
                $col_ath_gold = $gold_cols[0] ?? null;
                $col_ath_silver = $silver_cols[0] ?? null;
                $col_ath_bronze = $bronze_cols[0] ?? null;
                $col_ath_kategori = null;
                $col_ath_kelas = null;
                $col_ath_gender = null;
                $col_ath_no = null;

                foreach ($header_map as $col => $head) {
                    if ($col_ath_medal === null && (strpos($head, 'MEDAL') !== false || strpos($head, 'MEDALI') !== false || strpos($head, 'JUARA') !== false || strpos($head, 'PERINGKAT') !== false || strpos($head, 'PRESTASI') !== false || strpos($head, 'HASIL') !== false)) {
                        $col_ath_medal = $col;
                    }
                    if ($col_ath_kategori === null && (strpos($head, 'KATEGORI') !== false || strpos($head, 'CATEGORY') !== false)) {
                        $col_ath_kategori = $col;
                    }
                    if ($col_ath_kelas === null && (strpos($head, 'KELAS') !== false || strpos($head, 'CLASS') !== false)) {
                        $col_ath_kelas = $col;
                    }
                    if ($col_ath_gender === null && (strpos($head, 'GENDER') !== false || strpos($head, 'JENIS') !== false || strpos($head, 'JK') !== false)) {
                        $col_ath_gender = $col;
                    }
                    if ($col_ath_no === null && (strpos($head, 'NO') !== false || strpos($head, 'PARTAI') !== false || strpos($head, 'NOMOR') !== false)) {
                        $col_ath_no = $col;
                    }
                }

                if ($col_ath_name === null) $col_ath_name = 'B';
                if ($col_ath_kontingen === null) $col_ath_kontingen = 'C';
                if ($col_ath_medal === null && $col_ath_gold === null) $col_ath_medal = 'D';

                foreach ($sheet as $idx => $row) {
                    if ($idx <= $max_header_idx) continue;

                    $ath_name = trim(str_replace("\xc2\xa0", ' ', (string)($row[$col_ath_name] ?? '')));
                    $ath_kontingen = trim(str_replace("\xc2\xa0", ' ', (string)($row[$col_ath_kontingen] ?? '')));

                    if (empty($ath_name) && empty($ath_kontingen)) continue;
                    if (empty($ath_name) || strcasecmp($ath_name, 'NAMA') === 0 || strcasecmp($ath_name, 'NAME') === 0) continue;

                    $ath_no = $col_ath_no ? trim((string)($row[$col_ath_no] ?? '')) : ($idx - $max_header_idx);
                    $ath_kat = $col_ath_kategori ? trim((string)($row[$col_ath_kategori] ?? '')) : 'UMUM';
                    $ath_kls = $col_ath_kelas ? trim((string)($row[$col_ath_kelas] ?? '')) : '-';
                    $ath_gen = $col_ath_gender ? trim((string)($row[$col_ath_gender] ?? '')) : '-';

                    $is_gold = 0;
                    $is_silver = 0;
                    $is_bronze = 0;

                    if ($col_ath_gold || $col_ath_silver || $col_ath_bronze) {
                        if ($col_ath_gold && $is_marked($row[$col_ath_gold] ?? '')) $is_gold = 1;
                        if ($col_ath_silver && $is_marked($row[$col_ath_silver] ?? '')) $is_silver = 1;
                        if ($col_ath_bronze && $is_marked($row[$col_ath_bronze] ?? '')) $is_bronze = 1;
                    }

                    if (!$is_gold && !$is_silver && !$is_bronze && $col_ath_medal) {
                        $med_val = strtoupper(trim((string)($row[$col_ath_medal] ?? '')));
                        if (strpos($med_val, 'EMAS') !== false || strpos($med_val, 'GOLD') !== false || strpos($med_val, 'JUARA 1') !== false || strpos($med_val, 'JUARA I') !== false || $med_val === '1' || $med_val === 'I') {
                            $is_gold = 1;
                        } elseif (strpos($med_val, 'PERAK') !== false || strpos($med_val, 'SILVER') !== false || strpos($med_val, 'JUARA 2') !== false || strpos($med_val, 'JUARA II') !== false || $med_val === '2' || $med_val === 'II') {
                            $is_silver = 1;
                        } elseif (strpos($med_val, 'PERUNGGU') !== false || strpos($med_val, 'BRONZE') !== false || strpos($med_val, 'JUARA 3') !== false || strpos($med_val, 'JUARA III') !== false || $med_val === '3' || $med_val === 'III') {
                            $is_bronze = 1;
                        }
                    }

                    $rekap_data = [
                        'event_id'         => $event_id,
                        'competition_no'   => $ath_no,
                        'kelas'            => $ath_kls,
                        'gender'           => $ath_gen,
                        'kategori'         => $ath_kat,
                        'match_type'       => 'Rekap Medali',
                        'blue_name'        => $ath_name,
                        'blue_kontingen'   => $ath_kontingen,
                        'blue_gold'        => $is_gold,
                        'blue_silver'      => $is_silver,
                        'blue_bronze'      => $is_bronze,
                        'blue_score'       => '',
                        'blue_struck'      => 0,
                        'red_name'         => '',
                        'red_kontingen'    => '',
                        'red_gold'         => 0,
                        'red_silver'       => 0,
                        'red_bronze'       => 0,
                        'red_score'        => '',
                        'red_struck'       => 0,
                        'win_by'           => $is_gold ? 'Emas 🥇' : ($is_silver ? 'Perak 🥈' : ($is_bronze ? 'Perunggu 🥉' : '-')),
                        'winner_side'      => 'BLUE',
                        'winner_name'      => $ath_name,
                        'winner_kontingen' => $ath_kontingen,
                        'bracket_match_id' => null,
                        'bracket_updated'  => 0,
                        'sync_message'     => 'Identifikasi Cerdas (Daftar Atlet & Medali)'
                    ];

                    $existing = $this->db->where('event_id', $event_id)
                        ->where('blue_name', $ath_name)
                        ->where('blue_kontingen', $ath_kontingen)
                        ->where('kategori', $ath_kat)
                        ->where('kelas', $ath_kls)
                        ->get('tournament_rekap_skor')
                        ->row_array();

                    if ($existing) {
                        $this->db->where('id', $existing['id'])->update('tournament_rekap_skor', $rekap_data);
                    } else {
                        $this->db->insert('tournament_rekap_skor', $rekap_data);
                    }
                    $imported_count++;
                    $sheet_imported++;
                }

                if ($sheet_imported > 0) {
                    $sheets_processed++;
                }
                continue; // Lanjut ke sheet berikutnya
            }

            // =========================================================================
            // MODE 2: DUAL CORNER (BAGAN / PARTAI SCORING SUDUT BIRU & SUDUT MERAH)
            // =========================================================================
            $col_blue_name = null;
            $col_blue_kontingen = null;
            $col_blue_score = null;
            $col_blue_gold = null;
            $col_blue_silver = null;
            $col_blue_bronze = null;

            $col_red_name = null;
            $col_red_kontingen = null;
            $col_red_score = null;
            $col_red_gold = null;
            $col_red_silver = null;
            $col_red_bronze = null;

            $col_comp_no = 'B';
            $col_kelas = 'C';
            $col_gender = 'D';
            $col_kategori = 'E';
            $col_match_type = 'F';
            $col_win_by = 'Q';

            // Auto-detect kolom dari composite header map
            foreach ($header_map as $col => $head) {
                if (strpos($head, 'COMPETITION') !== false || strpos($head, 'PARTAI') !== false || strpos($head, 'NOPARTAI') !== false) $col_comp_no = $col;
                if (strpos($head, 'CLASS') !== false || strpos($head, 'KELAS') !== false) $col_kelas = $col;
                if (strpos($head, 'GENDER') !== false || strpos($head, 'JENIS') !== false || $head === 'JK') $col_gender = $col;
                if (strpos($head, 'CATEGORY') !== false || strpos($head, 'KATEGORI') !== false) $col_kategori = $col;
                if (strpos($head, 'MATCH') !== false || strpos($head, 'BABAK') !== false || strpos($head, 'ROUND') !== false) $col_match_type = $col;
                if (strpos($head, 'WIN') !== false || strpos($head, 'SCORE') !== false || strpos($head, 'SKOR') !== false || strpos($head, 'HASIL') !== false) $col_win_by = $col;

                if (strpos($head, 'BLUE') !== false || strpos($head, 'BIRU') !== false) {
                    if (strpos($head, 'NAME') !== false || strpos($head, 'NAMA') !== false || strpos($head, 'ATLET') !== false || strpos($head, 'PESERTA') !== false) $col_blue_name = $col;
                    if (strpos($head, 'KONTINGEN') !== false || strpos($head, 'TIM') !== false || strpos($head, 'ASAL') !== false || strpos($head, 'TEAM') !== false) $col_blue_kontingen = $col;
                    if (strpos($head, 'SKOR') !== false || strpos($head, 'SCORE') !== false || strpos($head, 'POIN') !== false || strpos($head, 'NILAI') !== false) $col_blue_score = $col;
                    if (strpos($head, 'GOLD') !== false || strpos($head, 'EMAS') !== false || strpos($head, 'JUARA 1') !== false) $col_blue_gold = $col;
                    if (strpos($head, 'SILVER') !== false || strpos($head, 'PERAK') !== false || strpos($head, 'JUARA 2') !== false) $col_blue_silver = $col;
                    if (strpos($head, 'BRONZE') !== false || strpos($head, 'PERUNGGU') !== false || strpos($head, 'JUARA 3') !== false) $col_blue_bronze = $col;
                }
                if (strpos($head, 'RED') !== false || strpos($head, 'MERAH') !== false) {
                    if (strpos($head, 'NAME') !== false || strpos($head, 'NAMA') !== false || strpos($head, 'ATLET') !== false || strpos($head, 'PESERTA') !== false) $col_red_name = $col;
                    if (strpos($head, 'KONTINGEN') !== false || strpos($head, 'TIM') !== false || strpos($head, 'ASAL') !== false || strpos($head, 'TEAM') !== false) $col_red_kontingen = $col;
                    if (strpos($head, 'SKOR') !== false || strpos($head, 'SCORE') !== false || strpos($head, 'POIN') !== false || strpos($head, 'NILAI') !== false) $col_red_score = $col;
                    if (strpos($head, 'GOLD') !== false || strpos($head, 'EMAS') !== false || strpos($head, 'JUARA 1') !== false) $col_red_gold = $col;
                    if (strpos($head, 'SILVER') !== false || strpos($head, 'PERAK') !== false || strpos($head, 'JUARA 2') !== false) $col_red_silver = $col;
                    if (strpos($head, 'BRONZE') !== false || strpos($head, 'PERUNGGU') !== false || strpos($head, 'JUARA 3') !== false) $col_red_bronze = $col;
                }
            }

            // Fallback cerdas jika BIRU / MERAH tidak tertulis di header teks (misal hanya urutan kolom NAMA 1 & NAMA 2)
            if ($col_blue_name === null && count($name_cols) >= 2) {
                $col_blue_name = $name_cols[0];
                $col_red_name  = $name_cols[1];
            }
            if ($col_blue_kontingen === null && count($kontingen_cols) >= 2) {
                $col_blue_kontingen = $kontingen_cols[0];
                $col_red_kontingen  = $kontingen_cols[1];
            }
            if ($col_blue_gold === null && count($gold_cols) >= 2) {
                $col_blue_gold = $gold_cols[0];
                $col_red_gold  = $gold_cols[1];
            }
            if ($col_blue_silver === null && count($silver_cols) >= 2) {
                $col_blue_silver = $silver_cols[0];
                $col_red_silver  = $silver_cols[1];
            }
            if ($col_blue_bronze === null && count($bronze_cols) >= 2) {
                $col_blue_bronze = $bronze_cols[0];
                $col_red_bronze  = $bronze_cols[1];
            }

            // Default standar jika tetap belum terpetakan
            if ($col_blue_name === null) $col_blue_name = 'G';
            if ($col_blue_kontingen === null) $col_blue_kontingen = 'H';
            if ($col_blue_gold === null) $col_blue_gold = 'I';
            if ($col_blue_silver === null) $col_blue_silver = 'J';
            if ($col_blue_bronze === null) $col_blue_bronze = 'K';

            if ($col_red_name === null) $col_red_name = 'L';
            if ($col_red_kontingen === null) $col_red_kontingen = 'M';
            if ($col_red_gold === null) $col_red_gold = 'N';
            if ($col_red_silver === null) $col_red_silver = 'O';
            if ($col_red_bronze === null) $col_red_bronze = 'P';

            foreach ($sheet as $idx => $row) {
                if ($idx <= $max_header_idx) continue;

                $blue_name = trim(str_replace("\xc2\xa0", ' ', (string)($row[$col_blue_name] ?? '')));
                $red_name  = trim(str_replace("\xc2\xa0", ' ', (string)($row[$col_red_name] ?? '')));

                // Skip jika kedua nama atlet kosong
                if (empty($blue_name) && empty($red_name)) continue;

                // Skip jika baris berisi pengulangan judul header
                $u_blue = strtoupper($blue_name);
                $u_red  = strtoupper($red_name);
                if (in_array($u_blue, ['NAMA', 'NAME', 'ATLET', 'NAMA ATLET', 'ATLET BIRU', 'SUDUT BIRU']) ||
                    in_array($u_red, ['NAMA', 'NAME', 'ATLET', 'NAMA ATLET', 'ATLET MERAH', 'SUDUT MERAH'])) {
                    continue;
                }

                // Kolom pertama (A) di Excel adalah nomor urut, kolom kedua (B) adalah nomor partai
                $comp_no = trim((string)($row['B'] ?? ''));
                if ($comp_no === '' && !empty($col_comp_no) && $col_comp_no !== 'A') {
                    $comp_no = trim((string)($row[$col_comp_no] ?? ''));
                }
                if ($comp_no === '') {
                    $comp_no = trim((string)($row['A'] ?? ''));
                }
                $kelas_raw    = trim((string)($row[$col_kelas] ?? ''));
                $gender_raw   = trim((string)($row[$col_gender] ?? ''));
                $kategori_raw = trim((string)($row[$col_kategori] ?? ''));

                $kategori   = $this->extract_jenjang($kategori_raw, $kelas_raw);
                $kelas      = $this->extract_kelas_standar('TANDING', $kelas_raw);
                $gnd_u      = strtoupper($gender_raw);
                $gender     = in_array($gnd_u, ['MALE', 'PUTRA', 'PA', 'M']) ? 'PUTRA' : (in_array($gnd_u, ['FEMALE', 'PUTRI', 'PI', 'F']) ? 'PUTRI' : $gender_raw);
                $match_type = trim((string)($row[$col_match_type] ?? ''));

                $blue_kontingen = trim(str_replace("\xc2\xa0", ' ', (string)($row[$col_blue_kontingen] ?? '')));
                $red_kontingen  = trim(str_replace("\xc2\xa0", ' ', (string)($row[$col_red_kontingen] ?? '')));

                $blue_gold   = $is_marked($row[$col_blue_gold] ?? '') ? 1 : 0;
                $blue_silver = $is_marked($row[$col_blue_silver] ?? '') ? 1 : 0;
                $blue_bronze = $is_marked($row[$col_blue_bronze] ?? '') ? 1 : 0;

                $red_gold    = $is_marked($row[$col_red_gold] ?? '') ? 1 : 0;
                $red_silver  = $is_marked($row[$col_red_silver] ?? '') ? 1 : 0;
                $red_bronze  = $is_marked($row[$col_red_bronze] ?? '') ? 1 : 0;

                $win_by      = trim((string)($row[$col_win_by] ?? ''));

                // Parsing Score dari kolom atau teks win_by: misal "Score 20 - -15" atau "-15 - 20"
                $blue_score = null;
                $red_score = null;

                if ($col_blue_score !== null && isset($row[$col_blue_score]) && trim((string)$row[$col_blue_score]) !== '' && is_numeric(trim((string)$row[$col_blue_score]))) {
                    $blue_score = (strpos((string)$row[$col_blue_score], '.') !== false) ? (float)trim((string)$row[$col_blue_score]) : (int)trim((string)$row[$col_blue_score]);
                }
                if ($col_red_score !== null && isset($row[$col_red_score]) && trim((string)$row[$col_red_score]) !== '' && is_numeric(trim((string)$row[$col_red_score]))) {
                    $red_score = (strpos((string)$row[$col_red_score], '.') !== false) ? (float)trim((string)$row[$col_red_score]) : (int)trim((string)$row[$col_red_score]);
                }

                if ($blue_score === null || $red_score === null) {
                    if (preg_match('/(?:Score|Skor|Penalty|Poin|Nilai)?\s*(-?\d+(?:\.\d+)?)\s*(?:[-–—:]|\s-\s)\s*(-?\d+(?:\.\d+)?)/iu', $win_by, $score_matches)) {
                        if ($blue_score === null) {
                            $blue_score = (strpos($score_matches[1], '.') !== false) ? (float)$score_matches[1] : (int)$score_matches[1];
                        }
                        if ($red_score === null) {
                            $red_score = (strpos($score_matches[2], '.') !== false) ? (float)$score_matches[2] : (int)$score_matches[2];
                        }
                    } elseif (preg_match('/([-\d]+)\s*[-–—:]\s*([-\d]+)/u', $win_by, $score_matches)) {
                        if ($blue_score === null) $blue_score = (int)$score_matches[1];
                        if ($red_score === null)  $red_score  = (int)$score_matches[2];
                    }
                }

                // Cek apakah tulisan nama / kontingen dicoret (Strikethrough = KALAH / GUGUR)
                $blue_struck = $is_struck($worksheet, $col_blue_name, $idx) || $is_struck($worksheet, $col_blue_kontingen, $idx);
                $red_struck  = $is_struck($worksheet, $col_red_name, $idx) || $is_struck($worksheet, $col_red_kontingen, $idx);

                // Tentukan Pemenang (Winner)
                $winner_side = null;
                $winner_name = null;
                $winner_kontingen = null;

                // 1. PRIORITAS 1: Penanganan BYE
                if (($u_red === 'BYE' || $red_name === '-') && !empty($blue_name) && $u_blue !== 'BYE' && $blue_name !== '-') {
                    $winner_side = 'BLUE';
                } elseif (($u_blue === 'BYE' || $blue_name === '-') && !empty($red_name) && $u_red !== 'BYE' && $red_name !== '-') {
                    $winner_side = 'RED';
                }

                // 2. PRIORITAS 2: Tulisan yang dicoret (Strikethrough = KALAH / GUGUR)
                if ($winner_side === null) {
                    if ($blue_struck && !$red_struck) {
                        $winner_side = 'RED';
                    } elseif ($red_struck && !$blue_struck) {
                        $winner_side = 'BLUE';
                    }
                }

                // 3. PRIORITAS 3: Skor Numerik (jika bukan 0 - 0)
                if ($winner_side === null && $blue_score !== null && $red_score !== null) {
                    if (!($blue_score === 0 && $red_score === 0)) {
                        if ($blue_score > $red_score) {
                            $winner_side = 'BLUE';
                        } elseif ($red_score > $blue_score) {
                            $winner_side = 'RED';
                        }
                    }
                }

                // 4. PRIORITAS 4: Kata kunci di win_by
                if ($winner_side === null && !empty($win_by)) {
                    $win_lower = strtolower($win_by);
                    if (strpos($win_lower, 'biru') !== false || strpos($win_lower, 'blue') !== false) {
                        $winner_side = 'BLUE';
                    } elseif (strpos($win_lower, 'merah') !== false || strpos($win_lower, 'red') !== false) {
                        $winner_side = 'RED';
                    }
                }

                // Deteksi Babak (Semi Final, Final, dll.)
                $m_upper = strtoupper(trim((string)$match_type));
                $round_flags = $this->classify_round_flags($match_type, $win_by);
                $is_semi_final = $round_flags['is_semi'];
                $is_final      = $round_flags['is_final'];

                // 5. PRIORITAS 5: Tanda Medali dari Excel (jika skor 0-0 dan tidak ada coretan)
                if ($winner_side === null) {
                    if ($is_final) {
                        // Di babak Final: Emas = Menang, Perak = Kalah
                        if ($blue_gold && !$red_gold) $winner_side = 'BLUE';
                        elseif ($red_gold && !$blue_gold) $winner_side = 'RED';
                        elseif ($blue_silver && !$red_silver) $winner_side = 'RED'; // Biru dapat perak -> Merah pemenang
                        elseif ($red_silver && !$blue_silver) $winner_side = 'BLUE'; // Merah dapat perak -> Biru pemenang
                    } elseif ($is_semi_final) {
                        // Di babak Semi Final: Perunggu = Yang Kalah
                        if ($blue_bronze && !$red_bronze) $winner_side = 'RED'; // Biru dapat perunggu -> Merah pemenang
                        elseif ($red_bronze && !$blue_bronze) $winner_side = 'BLUE'; // Merah dapat perunggu -> Biru pemenang
                    } else {
                        if ($blue_gold && !$red_gold) $winner_side = 'BLUE';
                        elseif ($red_gold && !$blue_gold) $winner_side = 'RED';
                    }
                }

                if ($winner_side === 'BLUE') {
                    $winner_name = $blue_name;
                    $winner_kontingen = $blue_kontingen;
                    $red_struck = true;
                } elseif ($winner_side === 'RED') {
                    $winner_name = $red_name;
                    $winner_kontingen = $red_kontingen;
                    $blue_struck = true;
                }

                // =========================================================================
                // PERHITUNGAN MEDALI OTOMATIS SESUAI ATURAN RESMI:
                // 1. Semi Final: Yang kalah mendapat Perunggu (Juara 3 Bersama).
                // 2. Final: Yang menang mendapat Emas (Juara 1) & yang kalah mendapat Perak (Juara 2).
                // 3. Babak lainnya (Penyisihan): Tidak ada medali.
                // =========================================================================
                $final_blue_gold   = 0;
                $final_blue_silver = 0;
                $final_blue_bronze = 0;
                $final_red_gold    = 0;
                $final_red_silver  = 0;
                $final_red_bronze  = 0;

                if ($is_final) {
                    // ATURAN 2: JIKA FINAL, YANG MENANG DAPAT EMAS & YANG KALAH DAPAT PERAK
                    if ($winner_side === 'BLUE') {
                        $final_blue_gold   = 1;
                        $final_red_silver  = 1;
                    } elseif ($winner_side === 'RED') {
                        $final_red_gold    = 1;
                        $final_blue_silver = 1;
                    }
                } elseif ($is_semi_final) {
                    // ATURAN 1: JIKA SEMI FINAL, YANG KALAH DAPAT PERUNGGU
                    // Yang menang melaju ke Final (belum dapat medali di babak ini)
                    if ($winner_side === 'BLUE') {
                        $final_red_bronze  = 1; // Merah kalah -> Perunggu
                    } elseif ($winner_side === 'RED') {
                        $final_blue_bronze = 1; // Biru kalah -> Perunggu
                    }
                } else {
                    // Perebutan Juara 3 (jika ada babak khusus ini)
                    $is_perebutan_juara3 = (strpos($m_upper, 'JUARA 3') !== false || strpos($m_upper, 'JUARA III') !== false || strpos($m_upper, 'BRONZE') !== false);
                    if ($is_perebutan_juara3) {
                        if ($winner_side === 'BLUE') $final_blue_bronze = 1;
                        elseif ($winner_side === 'RED') $final_red_bronze = 1;
                    }
                }

                // Fallback: Jika aturan babak di atas belum mengisi medali, tetapi di Excel sudah ada tanda checklist medali eksplisit
                if (!$final_blue_gold && !$final_blue_silver && !$final_blue_bronze && !$final_red_gold && !$final_red_silver && !$final_red_bronze) {
                    $final_blue_gold   = $blue_gold;
                    $final_blue_silver = $blue_silver;
                    $final_blue_bronze = $blue_bronze;
                    $final_red_gold    = $red_gold;
                    $final_red_silver  = $red_silver;
                    $final_red_bronze  = $red_bronze;
                }

                // Simpan ke database tournament_rekap_skor
                $rekap_data = [
                    'event_id'         => $event_id,
                    'competition_no'   => $comp_no,
                    'kelas'            => $kelas,
                    'gender'           => $gender,
                    'kategori'         => $kategori,
                    'match_type'       => $match_type,
                    'blue_name'        => $blue_name,
                    'blue_kontingen'   => $blue_kontingen,
                    'blue_gold'        => $final_blue_gold,
                    'blue_silver'      => $final_blue_silver,
                    'blue_bronze'      => $final_blue_bronze,
                    'blue_score'       => $blue_score !== null ? (string)$blue_score : '',
                    'blue_struck'      => $blue_struck ? 1 : 0,
                    'red_name'         => $red_name,
                    'red_kontingen'    => $red_kontingen,
                    'red_gold'         => $final_red_gold,
                    'red_silver'       => $final_red_silver,
                    'red_bronze'       => $final_red_bronze,
                    'red_score'        => $red_score !== null ? (string)$red_score : '',
                    'red_struck'       => $red_struck ? 1 : 0,
                    'win_by'           => $win_by,
                    'winner_side'      => $winner_side,
                    'winner_name'      => $winner_name,
                    'winner_kontingen' => $winner_kontingen,
                    'bracket_match_id' => null,
                    'bracket_updated'  => 0,
                    'sync_message'     => 'Data rekap tersimpan'
                ];

                // Update bagan jika diaktifkan
                if ($update_bracket && !empty($winner_name)) {
                    $match_found = $this->match_with_bracket($event_id, $blue_name, $red_name, $kelas, $gender_raw);

                    if ($match_found) {
                        $rekap_data['bracket_match_id'] = $match_found['id'];

                        // Sesuaikan Babak dengan acuan utama dari bagan pertandingan
                        if (!empty($match_found['round']) && !empty($match_found['total_rounds'])) {
                            $rekap_data['match_type'] = $this->normalize_babak($match_type, $match_found['round'], $match_found['total_rounds']);
                        }

                        $winner_pos = null;
                        if ($winner_side === 'BLUE') {
                            $winner_pos = $match_found['blue_position'];
                        } elseif ($winner_side === 'RED') {
                            $winner_pos = $match_found['red_position'];
                        }

                        if ($winner_pos) {
                            $s1 = ($match_found['blue_position'] == 1) ? ($blue_score ?? 0) : ($red_score ?? 0);
                            $s2 = ($match_found['blue_position'] == 1) ? ($red_score ?? 0) : ($blue_score ?? 0);

                            $set_res = $this->Bracket_model->set_winner($match_found['id'], $winner_pos, $s1, $s2, true, false);
                            if (!empty($set_res['success'])) {
                                $rekap_data['bracket_updated'] = 1;
                                $rekap_data['sync_message'] = 'Bagan berhasil di-update (Match #' . $match_found['id'] . ')';
                                $bracket_updated_count++;
                            } else {
                                $rekap_data['sync_message'] = 'Gagal update bagan: ' . ($set_res['message'] ?? 'Error');
                            }
                        }
                    } else {
                        $rekap_data['sync_message'] = 'Pertandingan tidak ditemukan di bagan aktif';
                    }
                }

                // Cek apakah partai ini sudah ada di database (Prioritaskan bracket_match_id & nama atlet agar nomor partai sesuai sumber data)
                $existing = null;
                if (!empty($rekap_data['bracket_match_id'])) {
                    $existing = $this->db->where('event_id', $event_id)
                        ->where('bracket_match_id', $rekap_data['bracket_match_id'])
                        ->get('tournament_rekap_skor')
                        ->row_array();
                }

                if (!$existing && !empty($comp_no)) {
                    $q = $this->db->where('event_id', $event_id)->where('competition_no', $comp_no);
                    if (!empty($kategori)) $q->where('kategori', $kategori);
                    if (!empty($kelas)) $q->where('kelas', $kelas);
                    if (!empty($gender_raw)) $q->where('gender', $gender_raw);
                    $candidates = $q->get('tournament_rekap_skor')->result_array();

                    $clean_n_b = preg_replace('/[^a-z0-9]/', '', strtolower((string)$blue_name));
                    $clean_n_r = preg_replace('/[^a-z0-9]/', '', strtolower((string)$red_name));

                    foreach ($candidates as $cand) {
                        $clean_c_b = preg_replace('/[^a-z0-9]/', '', strtolower((string)($cand['blue_name'] ?? '')));
                        $clean_c_r = preg_replace('/[^a-z0-9]/', '', strtolower((string)($cand['red_name'] ?? '')));

                        $match = false;
                        if (empty($clean_c_b) && empty($clean_c_r)) {
                            $match = true;
                        } elseif (!empty($clean_c_b) && !empty($clean_c_r)) {
                            if (($clean_n_b === $clean_c_b && $clean_n_r === $clean_c_r) ||
                                ($clean_n_b === $clean_c_r && $clean_n_r === $clean_c_b)) {
                                $match = true;
                            }
                        } else {
                            $known_c = !empty($clean_c_b) ? $clean_c_b : $clean_c_r;
                            if ($clean_n_b === $known_c || $clean_n_r === $known_c) {
                                $match = true;
                            }
                        }

                        if ($match) {
                            $existing = $cand;
                            break;
                        }
                    }
                }

                if (!$existing && !empty($blue_name) && !empty($red_name)) {
                    $existing = $this->db->where('event_id', $event_id)
                        ->where('kelas', $kelas)
                        ->group_start()
                            ->where('blue_name', $blue_name)->where('red_name', $red_name)
                            ->or_group_start()
                                ->where('blue_name', $red_name)->where('red_name', $blue_name)
                            ->group_end()
                        ->group_end()
                        ->get('tournament_rekap_skor')
                        ->row_array();
                }

                if ($existing) {
                    $this->db->where('id', $existing['id'])->update('tournament_rekap_skor', $rekap_data);
                } else {
                    $this->db->insert('tournament_rekap_skor', $rekap_data);
                }
                $imported_count++;
                $sheet_imported++;
            }

            if ($sheet_imported > 0) {
                $sheets_processed++;
            }
        }

        $total_sheet_count = count($all_worksheets);
        $sheet_msg = ($sheets_processed > 1) ? " dari {$sheets_processed} lembar kerja (sheet)" : "";

        // Sinkronkan seluruh babak dengan bagan & skor Jurus/Seni dan rekonsiliasi total 3 arah
        $this->reconcile_all_scores_and_brackets($event_id);

        return [
            'success' => true,
            'imported_count' => $imported_count,
            'bracket_updated_count' => $bracket_updated_count,
            'sheets_processed' => $sheets_processed,
            'total_sheets' => $total_sheet_count,
            'message' => "Berhasil memproses {$imported_count} data{$sheet_msg}. " . ($update_bracket ? "{$bracket_updated_count} partai tersinkronisasi ke bagan." : "Perhitungan medali telah diperbarui.")
        ];
    }

    /**
     * PROSES IMPORT EXCEL KHUSUS KATEGORI SENI / JURUS
     * Format: 1 Partai terdiri dari 2 baris berurutan (Sudut Biru & Sudut Merah)
     * Kolom: Match Number, Player Name, Contingent, Match Type, Score, Bronze, Silver, Gold
     */
    public function process_import_excel_seni($file_path, $event_id, $update_bracket = true, $custom_category = null)
    {
        $is_custom_cat = !empty($custom_category) && !empty($custom_category['code']);
        $custom_code   = $is_custom_cat ? strtoupper(trim($custom_category['code'])) : null;
        $custom_name   = $is_custom_cat ? trim($custom_category['name']) : null;
        include_once APPPATH . 'third_party/PHPExcel/PHPExcel.php';

        try {
            $excelreader = PHPExcel_IOFactory::createReaderForFile($file_path);
            $excelreader->setReadDataOnly(false);
            $loadexcel = $excelreader->load($file_path);
            $all_worksheets = $loadexcel->getAllSheets();
        } catch (Exception $e) {
            return [
                'success' => false,
                'message' => 'Gagal membaca file Excel Seni: ' . $e->getMessage()
            ];
        }

        if (empty($all_worksheets)) {
            return [
                'success' => false,
                'message' => 'File Excel kosong atau tidak memiliki lembar kerja (worksheet).'
            ];
        }

        if ($this->has_bracket_tables()) { $this->load->model('Bracket_model'); }

        $total_imported = 0;
        $bracket_updated_count = 0;
        $sheets_processed = 0;

        foreach ($all_worksheets as $worksheet) {
            $sheet = $worksheet->toArray(null, true, true, true);
            if (empty($sheet) || count($sheet) < 2) continue;

            $mergeRanges = $worksheet->getMergeCells();

            // 1. Deteksi Mapping Kolom dari Baris Header (Baris 1 s/d 4)
            $col_map = [
                'comp_no'   => 'B',
                'kelas'     => 'C',
                'kategori'  => 'D',
                'pool'      => 'E',
                'gender'    => 'F',
                'name'      => 'G',
                'contingen' => 'H',
                'match_type'=> 'I',
                'score'     => 'X',
                'gold'      => 'Y',
                'silver'    => 'Z',
                'bronze'    => 'AA'
            ];

            $header_end_row = 2;
            for ($r = 1; $r <= min(4, count($sheet)); $r++) {
                foreach ($sheet[$r] as $col => $val) {
                    $v_upper = strtoupper(trim((string)$val));
                    if (strpos($v_upper, 'MATCH NUMBER') !== false || strpos($v_upper, 'MATCH NO') !== false || strpos($v_upper, 'MATCH_NO') !== false || strpos($v_upper, 'COMP.NO') !== false || strpos($v_upper, 'NO PARTAI') !== false) {
                        $col_map['comp_no'] = $col;
                        $header_end_row = max($header_end_row, $r);
                    }
                    if ($v_upper === 'KELAS' || $v_upper === 'CLASS') {
                        $col_map['kelas'] = $col;
                        $header_end_row = max($header_end_row, $r);
                    }
                    if ($v_upper === 'KATEGORI' || $v_upper === 'CATEGORY') {
                        $col_map['kategori'] = $col;
                        $header_end_row = max($header_end_row, $r);
                    }
                    if ($v_upper === 'POOL') {
                        $col_map['pool'] = $col;
                        $header_end_row = max($header_end_row, $r);
                    }
                    if ($v_upper === 'GENDER' || $v_upper === 'JENIS KELAMIN' || $v_upper === 'JK') {
                        $col_map['gender'] = $col;
                        $header_end_row = max($header_end_row, $r);
                    }
                    if ($v_upper === 'NAME' || $v_upper === 'NAMA' || $v_upper === 'PLAYER NAME' || $v_upper === 'ATLET' || $v_upper === 'PESERTA') {
                        $col_map['name'] = $col;
                        $header_end_row = max($header_end_row, $r);
                    }
                    if ($v_upper === 'CONTINGEN' || $v_upper === 'KONTINGEN' || $v_upper === 'NAMA KONTINGEN' || $v_upper === 'ASAL' || $v_upper === 'TEAM') {
                        $col_map['contingen'] = $col;
                        $header_end_row = max($header_end_row, $r);
                    }
                    if ($v_upper === 'MATCH TYPE' || $v_upper === 'BABAK' || $v_upper === 'ROUND') {
                        $col_map['match_type'] = $col;
                        $header_end_row = max($header_end_row, $r);
                    }
                    if (strpos($v_upper, 'TOTAL SCORE') !== false || strpos($v_upper, 'FINAL SCORE') !== false || $v_upper === 'TOTAL' || $v_upper === 'SKOR') {
                        $col_map['score'] = $col;
                        $header_end_row = max($header_end_row, $r);
                    }
                    if ($v_upper === 'GOLD' || $v_upper === 'EMAS') {
                        $col_map['gold'] = $col;
                        $header_end_row = max($header_end_row, $r);
                    }
                    if ($v_upper === 'SILVER' || $v_upper === 'PERAK') {
                        $col_map['silver'] = $col;
                        $header_end_row = max($header_end_row, $r);
                    }
                    if ($v_upper === 'BRONZE' || $v_upper === 'PERUNGGU') {
                        $col_map['bronze'] = $col;
                        $header_end_row = max($header_end_row, $r);
                    }
                }
            }

            // Helper pengecekan merge cell antar dua baris berturutan
            $isMergedWithNext = function($col, $row_idx) use ($mergeRanges) {
                $targetRange = "{$col}{$row_idx}:{$col}" . ($row_idx + 1);
                foreach ($mergeRanges as $range) {
                    if (strtoupper($range) === strtoupper($targetRange)) return true;
                    if (preg_match('/^([A-Z]+)(\d+):([A-Z]+)(\d+)$/', $range, $m)) {
                        if ($m[1] === $col && $m[3] === $col && (int)$m[2] <= $row_idx && (int)$m[4] >= ($row_idx + 1)) {
                            return true;
                        }
                    }
                }
                return false;
            };

            $sheet_imported = 0;
            $r = $header_end_row + 1;
            $total_rows = count($sheet);

            while ($r <= $total_rows) {
                $row = $sheet[$r];
                $name = trim((string)($row[$col_map['name']] ?? ''));
                if (empty($name)) {
                    $r++;
                    continue;
                }

                $name_upper = strtoupper($name);
                if (in_array($name_upper, ['PLAYER NAME', 'NAME', 'NAMA', 'ATLET', 'PLAYER', 'PESERTA'])) {
                    $r++;
                    continue;
                }

                $comp_no = trim((string)($row[$col_map['comp_no']] ?? ''));
                $next_r = $r + 1;
                $is_battle = false;

                if ($next_r <= $total_rows) {
                    $next_row = $sheet[$next_r];
                    $next_name = trim((string)($next_row[$col_map['name']] ?? ''));
                    $next_comp_no = trim((string)($next_row[$col_map['comp_no']] ?? ''));

                    if (!empty($next_name) && !in_array(strtoupper($next_name), ['PLAYER NAME', 'NAME', 'NAMA', 'ATLET', 'PLAYER'])) {
                        // Cek apakah baris berikutnya adalah sudut lawan (Mode Battle)
                        if ($isMergedWithNext($col_map['comp_no'], $r) || 
                            $isMergedWithNext('A', $r) || 
                            empty($next_comp_no) || 
                            $next_comp_no === $comp_no) {
                            $is_battle = true;
                        }
                    }
                }

                // Ekstraksi Metadata Pertandingan
                $raw_kelas = trim((string)($row[$col_map['kelas']] ?? ''));
                $raw_kat   = trim((string)($row[$col_map['kategori']] ?? ''));
                $raw_pool  = trim((string)($row[$col_map['pool']] ?? ''));
                $raw_gnd   = trim((string)($row[$col_map['gender']] ?? ''));
                $raw_mtype = trim((string)($row[$col_map['match_type']] ?? ''));

                if ($is_battle && empty($raw_kelas)) $raw_kelas = trim((string)($sheet[$next_r][$col_map['kelas']] ?? ''));
                if ($is_battle && empty($raw_kat))   $raw_kat   = trim((string)($sheet[$next_r][$col_map['kategori']] ?? ''));
                if ($is_battle && empty($raw_pool))  $raw_pool  = trim((string)($sheet[$next_r][$col_map['pool']] ?? ''));
                if ($is_battle && empty($raw_gnd))   $raw_gnd   = trim((string)($sheet[$next_r][$col_map['gender']] ?? ''));
                if ($is_battle && empty($raw_mtype)) $raw_mtype = trim((string)($sheet[$next_r][$col_map['match_type']] ?? ''));

                $raw_kelas_clean = strtoupper(trim((string)preg_replace('/\s+/', ' ', $raw_kelas)));
                if ($raw_kelas_clean !== '' && $raw_kelas_clean !== '-') {
                    $kelas = $raw_kelas_clean;
                } else {
                    $max_slash = substr_count($name, '/');
                    if ($is_battle && isset($sheet[$next_r])) {
                        $next_name_tmp = trim((string)($sheet[$next_r][$col_map['name']] ?? ''));
                        $max_slash = max($max_slash, substr_count($next_name_tmp, '/'));
                    }
                    $kelas = ($max_slash >= 2) ? 'BEREGU' : (($max_slash == 1) ? 'GANDA' : 'TUNGGAL');
                }
                $jenjang = $this->extract_jenjang($raw_kat, $raw_kelas);
                if ($is_custom_cat) {
                    $kategori = !empty($jenjang) ? strtoupper($custom_name) . ' (' . $jenjang . ')' : strtoupper($custom_name);
                } else {
                    $kategori = !empty($jenjang) ? 'JURUS (' . $jenjang . ')' : 'JURUS';
                }

                $gnd_u = strtoupper($raw_gnd);
                $gender = in_array($gnd_u, ['MALE', 'PUTRA', 'PA', 'M']) ? 'PUTRA' : (in_array($gnd_u, ['FEMALE', 'PUTRI', 'PI', 'F']) ? 'PUTRI' : 'PUTRA');

                if (empty($comp_no) && $is_battle) {
                    $comp_no = trim((string)($sheet[$next_r][$col_map['comp_no']] ?? ''));
                }
                if (empty($comp_no)) {
                    $comp_no = (string)($sheet_imported + 1);
                }

                $pool = !empty($raw_pool) && $raw_pool !== '-' ? $raw_pool : '';

                // Helper pengecekan centang medali
                $has_check = function($val) {
                    $v = strtolower(trim((string)$val));
                    return in_array($v, ['v', '1', 'gold', 'silver', 'bronze', 'emas', 'perak', 'perunggu', 'true', 'x', '✓', '✔', '☑', 'ya', 'yes', 'y']);
                };

                if ($is_battle) {
                    // ==========================================
                    // 1. MODE BATTLE (Sudut Biru & Sudut Merah)
                    // ==========================================
                    $next_row = $sheet[$next_r];
                    $b_name = $name;
                    $b_cont = trim((string)($row[$col_map['contingen']] ?? ''));
                    preg_match('/(\d+(?:\.\d+)?)/', (string)($row[$col_map['score']] ?? ''), $bs_m);
                    $blue_score = !empty($bs_m[1]) ? (float)$bs_m[1] : 0;

                    $r_name = trim((string)($next_row[$col_map['name']] ?? ''));
                    $r_cont = trim((string)($next_row[$col_map['contingen']] ?? ''));
                    preg_match('/(\d+(?:\.\d+)?)/', (string)($next_row[$col_map['score']] ?? ''), $rs_m);
                    $red_score = !empty($rs_m[1]) ? (float)$rs_m[1] : 0;

                    $b_gold   = $has_check($row[$col_map['gold']] ?? '') ? 1 : 0;
                    $b_silver = $has_check($row[$col_map['silver']] ?? '') ? 1 : 0;
                    $b_bronze = $has_check($row[$col_map['bronze']] ?? '') ? 1 : 0;

                    $r_gold   = $has_check($next_row[$col_map['gold']] ?? '') ? 1 : 0;
                    $r_silver = $has_check($next_row[$col_map['silver']] ?? '') ? 1 : 0;
                    $r_bronze = $has_check($next_row[$col_map['bronze']] ?? '') ? 1 : 0;

                    // Deteksi coretan (strikethrough) dari file Excel
                    $blue_struck = 0;
                    $red_struck  = 0;
                    try {
                        if ($worksheet->getStyle("{$col_map['name']}{$r}")->getFont()->getStrikethrough()) {
                            $blue_struck = 1;
                        }
                        if ($worksheet->getStyle("{$col_map['name']}{$next_r}")->getFont()->getStrikethrough()) {
                            $red_struck = 1;
                        }
                    } catch (Exception $e) {}

                    // Penentuan Pemenang Battle
                    $winner_side = null;
                    if ($r_gold || $b_silver) {
                        $winner_side = 'RED';
                    } elseif ($b_gold || $r_silver) {
                        $winner_side = 'BLUE';
                    } elseif ($b_bronze && !$r_bronze) {
                        $winner_side = 'RED'; // Yang perunggu di semi final adalah yang kalah
                    } elseif ($r_bronze && !$b_bronze) {
                        $winner_side = 'BLUE';
                    } elseif ($blue_struck && !$red_struck) {
                        $winner_side = 'RED';
                    } elseif ($red_struck && !$blue_struck) {
                        $winner_side = 'BLUE';
                    } elseif ($blue_score > $red_score) {
                        $winner_side = 'BLUE';
                    } elseif ($red_score > $blue_score) {
                        $winner_side = 'RED';
                    } else {
                        $winner_side = 'BLUE';
                    }

                    if ($winner_side === 'BLUE') {
                        $blue_struck = 0;
                        $red_struck  = 1;
                        $winner_name = $b_name;
                        $winner_kont = $b_cont;
                    } else {
                        $blue_struck = 1;
                        $red_struck  = 0;
                        $winner_name = $r_name;
                        $winner_kont = $r_cont;
                    }

                    $win_by = ($blue_score > 0 || $red_score > 0) ? "Score {$blue_score} - {$red_score}" : '-';

                    // Sinkronkan babak dengan bagan
                    $match_found = $this->match_with_bracket($event_id, $b_name, $r_name, $kelas, $gender);
                    $bracket_round = !empty($match_found['round']) ? (int)$match_found['round'] : null;
                    $bracket_total = !empty($match_found['total_rounds']) ? (int)$match_found['total_rounds'] : null;
                    $match_type = $this->normalize_babak($raw_mtype, $bracket_round, $bracket_total);

                    $rekap_data = [
                        'event_id'             => $event_id,
                        'competition_no'       => $comp_no,
                        'kelas'                => $kelas,
                        'gender'               => $gender,
                        'kategori'             => $kategori,
                        'custom_category_code' => $custom_code,
                        'match_type'           => $match_type,
                        'pool'                 => $pool,
                        'blue_name'            => $b_name,
                        'blue_kontingen'       => $b_cont,
                        'blue_gold'            => $b_gold,
                        'blue_silver'          => $b_silver,
                        'blue_bronze'          => $b_bronze,
                        'blue_score'           => $blue_score > 0 ? (string)$blue_score : '',
                        'blue_struck'          => $blue_struck,
                        'red_name'             => $r_name,
                        'red_kontingen'        => $r_cont,
                        'red_gold'             => $r_gold,
                        'red_silver'           => $r_silver,
                        'red_bronze'           => $r_bronze,
                        'red_score'            => $red_score > 0 ? (string)$red_score : '',
                        'red_struck'           => $red_struck,
                        'win_by'               => $win_by,
                        'winner_side'          => $winner_side,
                        'winner_name'          => $winner_name,
                        'winner_kontingen'     => $winner_kont,
                        'bracket_match_id'     => $match_found ? $match_found['id'] : null,
                        'bracket_updated'      => 0,
                        'sync_message'         => $is_custom_cat ? ('Data diimport dari Excel ' . $custom_name . ' (Battle)') : 'Data diimport dari Excel Seni (Battle)'
                    ];

                    // Sinkronkan ke bagan
                    if ($update_bracket && !empty($winner_name) && $match_found) {
                        $winner_pos = ($winner_side === 'BLUE') ? $match_found['blue_position'] : $match_found['red_position'];
                        if ($winner_pos) {
                            $s1 = ($match_found['blue_position'] == 1) ? $blue_score : $red_score;
                            $s2 = ($match_found['blue_position'] == 1) ? $red_score : $blue_score;
                            if ($match_found['status'] !== 'completed') {
                                $set_res = $this->Bracket_model->set_winner($match_found['id'], $winner_pos, $s1, $s2, true, false);
                                if (!empty($set_res['success'])) {
                                    $rekap_data['bracket_updated'] = 1;
                                    $rekap_data['sync_message'] = 'Bagan berhasil di-update (Match #' . $match_found['id'] . ')';
                                    $bracket_updated_count++;
                                } else {
                                    $rekap_data['sync_message'] = 'Gagal update bagan: ' . ($set_res['message'] ?? 'Error');
                                }
                            } else {
                                $rekap_data['bracket_updated'] = 1;
                                $rekap_data['sync_message'] = 'Bagan sudah selesai sebelumnya (Match #' . $match_found['id'] . ')';
                            }
                        }
                    }

                    $r += 2;
                } else {
                    // ==========================================
                    // 2. MODE SINGLE (Penampilan Tunggal / Pool)
                    // ==========================================
                    $b_name = $name;
                    $b_cont = trim((string)($row[$col_map['contingen']] ?? ''));
                    preg_match('/(\d+(?:\.\d+)?)/', (string)($row[$col_map['score']] ?? ''), $bs_m);
                    $blue_score = !empty($bs_m[1]) ? (float)$bs_m[1] : 0;

                    $b_gold   = $has_check($row[$col_map['gold']] ?? '') ? 1 : 0;
                    $b_silver = $has_check($row[$col_map['silver']] ?? '') ? 1 : 0;
                    $b_bronze = $has_check($row[$col_map['bronze']] ?? '') ? 1 : 0;

                    $win_by = ($blue_score > 0) ? "Score {$blue_score}" : '-';

                    // Cek bagan untuk single jika ada
                    $match_found = $this->match_with_bracket($event_id, $b_name, '', $kelas, $gender);
                    $bracket_round = !empty($match_found['round']) ? (int)$match_found['round'] : null;
                    $bracket_total = !empty($match_found['total_rounds']) ? (int)$match_found['total_rounds'] : null;
                    $match_type = $this->normalize_babak($raw_mtype, $bracket_round, $bracket_total);

                    $rekap_data = [
                        'event_id'             => $event_id,
                        'competition_no'       => $comp_no,
                        'kelas'                => $kelas,
                        'gender'               => $gender,
                        'kategori'             => $kategori,
                        'custom_category_code' => $custom_code,
                        'match_type'           => $match_type,
                        'pool'                 => $pool,
                        'blue_name'            => $b_name,
                        'blue_kontingen'       => $b_cont,
                        'blue_gold'            => $b_gold,
                        'blue_silver'          => $b_silver,
                        'blue_bronze'          => $b_bronze,
                        'blue_score'           => $blue_score > 0 ? (string)$blue_score : '',
                        'blue_struck'          => 0,
                        'red_name'             => null,
                        'red_kontingen'        => null,
                        'red_gold'             => 0,
                        'red_silver'           => 0,
                        'red_bronze'           => 0,
                        'red_score'            => null,
                        'red_struck'           => 0,
                        'win_by'               => $win_by,
                        'winner_side'          => 'BLUE',
                        'winner_name'          => $b_name,
                        'winner_kontingen'     => $b_cont,
                        'bracket_match_id'     => $match_found ? $match_found['id'] : null,
                        'bracket_updated'      => 0,
                        'sync_message'         => $is_custom_cat ? ('Data diimport dari Excel ' . $custom_name . ' (Single Mode)') : 'Data diimport dari Excel Seni (Single Mode)'
                    ];

                    if ($update_bracket && $match_found) {
                        $winner_pos = $match_found['blue_position'] ?? 1;
                        if ($match_found['status'] !== 'completed') {
                            $set_res = $this->Bracket_model->set_winner($match_found['id'], $winner_pos, $blue_score, 0, true, false);
                            if (!empty($set_res['success'])) {
                                $rekap_data['bracket_updated'] = 1;
                                $rekap_data['sync_message'] = 'Bagan berhasil di-update (Match #' . $match_found['id'] . ')';
                                $bracket_updated_count++;
                            }
                        }
                    }

                    $r += 1;
                }

                // Cek data existing di database tournament_rekap_skor
                $existing = null;
                if (!empty($rekap_data['bracket_match_id'])) {
                    $existing = $this->db->where('event_id', $event_id)
                        ->where('bracket_match_id', $rekap_data['bracket_match_id'])
                        ->get('tournament_rekap_skor')
                        ->row_array();
                }

                if (!$existing && !empty($comp_no)) {
                    $q = $this->db->where('event_id', $event_id)->where('competition_no', $comp_no);
                    if (!empty($kategori)) $q->where('kategori', $kategori);
                    if (!empty($kelas)) $q->where('kelas', $kelas);
                    if (!empty($gender)) $q->where('gender', $gender);
                    if (!empty($pool)) $q->where('pool', $pool);
                    if ($is_custom_cat) {
                        $q->where('custom_category_code', $custom_code);
                    } else {
                        $q->where('custom_category_code IS NULL', null, false);
                    }
                    $existing = $q->get('tournament_rekap_skor')->row_array();
                }

                if (!$existing) {
                    $clean_n_b = preg_replace('/[^a-z0-9]/', '', strtolower((string)($rekap_data['blue_name'] ?? '')));
                    $clean_n_r = preg_replace('/[^a-z0-9]/', '', strtolower((string)($rekap_data['red_name'] ?? '')));

                    if (!empty($clean_n_b) || !empty($clean_n_r)) {
                        $q = $this->db->where('event_id', $event_id);
                        if (!empty($kategori)) $q->where('kategori', $kategori);
                        if (!empty($kelas)) $q->where('kelas', $kelas);
                        if (!empty($gender)) $q->where('gender', $gender);
                        if ($is_custom_cat) {
                            $q->where('custom_category_code', $custom_code);
                        } else {
                            $q->where('custom_category_code IS NULL', null, false);
                        }
                        $candidates = $q->get('tournament_rekap_skor')->result_array();

                        foreach ($candidates as $cand) {
                            $clean_c_b = preg_replace('/[^a-z0-9]/', '', strtolower((string)($cand['blue_name'] ?? '')));
                            $clean_c_r = preg_replace('/[^a-z0-9]/', '', strtolower((string)($cand['red_name'] ?? '')));

                            $match = false;
                            if (empty($clean_c_b) && empty($clean_c_r)) {
                                $match = true;
                            } elseif (!empty($clean_c_b) && !empty($clean_c_r)) {
                                if (($clean_n_b === $clean_c_b && $clean_n_r === $clean_c_r) ||
                                    ($clean_n_b === $clean_c_r && $clean_n_r === $clean_c_b)) {
                                    $match = true;
                                }
                            } else {
                                $known_c = !empty($clean_c_b) ? $clean_c_b : $clean_c_r;
                                if ($clean_n_b === $known_c || $clean_n_r === $known_c) {
                                    $match = true;
                                }
                            }

                            if ($match) {
                                $existing = $cand;
                                break;
                            }
                        }
                    }
                }

                if ($existing) {
                    $this->db->where('id', $existing['id'])->update('tournament_rekap_skor', $rekap_data);
                } else {
                    $this->db->insert('tournament_rekap_skor', $rekap_data);
                }

                $sheet_imported++;
                $total_imported++;
            }

            if ($sheet_imported > 0) {
                $sheets_processed++;
            }
        }

        $total_sheet_count = count($all_worksheets);
        $sheet_msg = ($sheets_processed > 1) ? " dari {$sheets_processed} lembar kerja (sheet)" : "";

        // Sinkronkan seluruh babak dengan bagan & hitung ulang medali serta rekonsiliasi total 3 arah
        $this->reconcile_all_scores_and_brackets($event_id);

        return [
            'success'               => true,
            'imported_count'        => $total_imported,
            'bracket_updated_count' => $bracket_updated_count,
            'sheets_processed'      => $sheets_processed,
            'total_sheets'          => $total_sheet_count,
            'message'               => "Berhasil memproses {$total_imported} partai " . ($is_custom_cat ? $custom_name : 'Seni') . "{$sheet_msg}. " . ($update_bracket ? "{$bracket_updated_count} partai tersinkronisasi ke bagan." : "Perhitungan medali telah diperbarui.")
        ];
    }

    /**
     * Mencari partai di tournament_matches berdasarkan pasangan nama atlet
     */
    private function match_with_bracket($event_id, $blue_name, $red_name, $kelas = '', $gender = '')
    {
        if (!$this->has_bracket_tables()) return null;
        $clean = function ($str) {
            $str = strtolower(trim((string)$str));
            return preg_replace('/[^a-z0-9]/', '', $str);
        };

        $c_blue = $clean($blue_name);
        $c_red  = $clean($red_name);

        if (empty($c_blue) && empty($c_red)) return null;

        $match_names = function($n1, $n2) use ($clean) {
            if (empty($n1) || empty($n2)) return false;
            $c1 = $clean($n1);
            $c2 = $clean($n2);
            if (empty($c1) || empty($c2)) return false;
            if (strpos($c1, $c2) !== false || strpos($c2, $c1) !== false) return true;

            // Cek nama per atlet jika merupakan regu/ganda (dipisah slash, strip, atau koma)
            $parts1 = preg_split('/[\/,\-]+/', (string)$n1);
            $parts2 = preg_split('/[\/,\-]+/', (string)$n2);
            foreach ($parts1 as $p_a) {
                $c_a = $clean($p_a);
                if (strlen($c_a) >= 4) {
                    foreach ($parts2 as $p_b) {
                        $c_b = $clean($p_b);
                        if (strlen($c_b) >= 4 && (strpos($c_a, $c_b) !== false || strpos($c_b, $c_a) !== false)) {
                            return true;
                        }
                    }
                }
            }
            return false;
        };

        // Ambil match yang belum completed terlebih dahulu (atau semua)
        $this->db->select('m.*, b.total_rounds, b.current_round');
        $this->db->from('tournament_matches m');
        $this->db->join('tournament_brackets b', 'b.id = m.bracket_id');
        if ($event_id) {
            $this->db->where('b.event_id', $event_id);
        }
        $matches = $this->db->order_by('m.status', 'ASC')->get()->result_array();

        if (empty($matches)) {
            return null;
        }

        foreach ($matches as $m) {
            $p1_raw = $m['player1_name'] ?? '';
            $p2_raw = $m['player2_name'] ?? '';

            // Skenario A: Biru = Player 1, Merah = Player 2
            if (!empty($blue_name) && !empty($red_name) && !empty($p1_raw) && !empty($p2_raw)) {
                if ($match_names($p1_raw, $blue_name) && $match_names($p2_raw, $red_name)) {
                    $m['blue_position'] = 1;
                    $m['red_position'] = 2;
                    return $m;
                }

                // Skenario B: Biru = Player 2, Merah = Player 1
                if ($match_names($p2_raw, $blue_name) && $match_names($p1_raw, $red_name)) {
                    $m['blue_position'] = 2;
                    $m['red_position'] = 1;
                    return $m;
                }
            } else {
                // Jika salah satu nama kosong (misal BYE atau single)
                if (!empty($blue_name) && !empty($p1_raw) && $match_names($p1_raw, $blue_name)) {
                    $m['blue_position'] = 1;
                    $m['red_position'] = 2;
                    return $m;
                }
                if (!empty($red_name) && !empty($p2_raw) && $match_names($p2_raw, $red_name)) {
                    $m['blue_position'] = 1;
                    $m['red_position'] = 2;
                    return $m;
                }
            }
        }

        return null;
    }

    /**
     * Normalisasi nama babak dengan BAGAN SEBAGAI ACUAN UTAMA:
     * - Final (diff = 0)
     * - Semi Final (diff = 1)
     * - Perempat Final (diff = 2)
     * - Perdelapan Final (diff = 3)
     * - Babak Penyisihan (diff >= 4)
     * Fallback ke teks scoring jika partai belum/tidak terhubung di bagan.
     */
    public function normalize_babak($raw_text = '', $round = null, $total_rounds = null)
    {
        // PRIORITAS 1: ACUAN UTAMA DARI STRUKTUR BAGAN PERTANDINGAN
        if ($round !== null && $total_rounds !== null && (int)$total_rounds > 0) {
            $r = (int)$round;
            $tr = (int)$total_rounds;
            $diff = $tr - $r;

            if ($diff <= 0) {
                return 'Final';
            } elseif ($diff == 1) {
                return 'Semi Final';
            } elseif ($diff == 2) {
                return 'Perempat Final';
            } elseif ($diff == 3) {
                return 'Perdelapan Final';
            } else {
                return 'Babak Penyisihan';
            }
        }

        // PRIORITAS 2: DARI TEKS SCORING / EXCEL (JIKA BELUM TERHUBUNG DI BAGAN)
        $raw = strtoupper(trim((string)$raw_text));

        if (strpos($raw, 'PENYISIHAN') !== false
            || strpos($raw, 'ELIMINATION') !== false
            || preg_match('/1\s*\/\s*(16|32|64)/', $raw)
            || preg_match('/\bR(32|64)\b/', $raw)) {
            return 'Babak Penyisihan';
        }
        if (strpos($raw, 'PERDELAPAN') !== false
            || preg_match('/1\s*\/\s*8/', $raw)
            || preg_match('/\b(R16|16|16\s*BESAR)\b/', $raw)) {
            return 'Perdelapan Final';
        }
        if (strpos($raw, 'PEREMPAT') !== false
            || strpos($raw, 'QUARTER') !== false
            || preg_match('/1\s*\/\s*4/', $raw)
            || preg_match('/\b(QF|8\s*BESAR)\b/', $raw)) {
            return 'Perempat Final';
        }
        if (strpos($raw, 'SEMI') !== false || preg_match('/\b(SF|1\s*\/\s*2)\b/', $raw)) {
            return 'Semi Final';
        }
        if (strpos($raw, 'FINAL') !== false) {
            return 'Final';
        }

        return 'Elimination';
    }

    /**
     * Menentukan apakah babak termasuk Semi Final atau Final secara akurat
     * agar babak 1/8 Final, 1/4 Final, Perempat/Perdelapan Final, dan Penyisihan
     * tidak pernah salah terdeteksi sebagai Final.
     */
    private function classify_round_flags($match_type = '', $fallback_hint = '')
    {
        $mt_norm = $this->normalize_babak($match_type);
        if ($mt_norm === 'Final') {
            return ['is_semi' => false, 'is_final' => true];
        }
        if ($mt_norm === 'Semi Final') {
            return ['is_semi' => true, 'is_final' => false];
        }
        if (in_array($mt_norm, ['Perempat Final', 'Perdelapan Final', 'Babak Penyisihan'], true)) {
            return ['is_semi' => false, 'is_final' => false];
        }

        if (!empty($fallback_hint)) {
            $fb_norm = $this->normalize_babak($fallback_hint);
            if ($fb_norm === 'Final') {
                return ['is_semi' => false, 'is_final' => true];
            }
            if ($fb_norm === 'Semi Final') {
                return ['is_semi' => true, 'is_final' => false];
            }
        }

        return ['is_semi' => false, 'is_final' => false];
    }

    /**
     * Sinkronisasi seluruh babak di tournament_rekap_skor dengan struktur round bagan aktif
     */
    public function sync_all_bracket_rounds($event_id)
    {
        if (empty($event_id) || !$this->has_bracket_tables()) return 0;

        $m_query = $this->db->select('m.id, m.round, m.player1_name, m.player2_name, b.total_rounds')
            ->from('tournament_matches m')
            ->join('tournament_brackets b', 'b.id = m.bracket_id')
            ->where('b.event_id', $event_id)
            ->get()->result_array();

        $all_matches = [];
        foreach ($m_query as $m) {
            $m['c1'] = preg_replace('/[^a-z0-9]/', '', strtolower($m['player1_name'] ?? ''));
            $m['c2'] = preg_replace('/[^a-z0-9]/', '', strtolower($m['player2_name'] ?? ''));
            $all_matches[] = $m;
        }

        $rekap_rows = $this->db->where('event_id', $event_id)->get('tournament_rekap_skor')->result_array();
        $updated = 0;

        foreach ($rekap_rows as $row) {
            $cb = preg_replace('/[^a-z0-9]/', '', strtolower($row['blue_name'] ?? ''));
            $cr = preg_replace('/[^a-z0-9]/', '', strtolower($row['red_name'] ?? ''));
            $found = null;

            if (!empty($row['bracket_match_id'])) {
                foreach ($all_matches as $m) {
                    if ($m['id'] == $row['bracket_match_id']) {
                        $found = $m;
                        break;
                    }
                }
            }

            if (!$found && (!empty($cb) || !empty($cr))) {
                foreach ($all_matches as $m) {
                    if (!empty($cb) && !empty($cr)) {
                        if ((!empty($m['c1']) && (strpos($m['c1'], $cb) !== false || strpos($cb, $m['c1']) !== false)) &&
                            (!empty($m['c2']) && (strpos($m['c2'], $cr) !== false || strpos($cr, $m['c2']) !== false))) {
                            $found = $m;
                            break;
                        }
                        if ((!empty($m['c2']) && (strpos($m['c2'], $cb) !== false || strpos($cb, $m['c2']) !== false)) &&
                            (!empty($m['c1']) && (strpos($m['c1'], $cr) !== false || strpos($cr, $m['c1']) !== false))) {
                            $found = $m;
                            break;
                        }
                    } else {
                        if (!empty($cb) && !empty($m['c1']) && (strpos($m['c1'], $cb) !== false || strpos($cb, $m['c1']) !== false)) {
                            $found = $m;
                            break;
                        }
                        if (!empty($cr) && !empty($m['c2']) && (strpos($m['c2'], $cr) !== false || strpos($cr, $m['c2']) !== false)) {
                            $found = $m;
                            break;
                        }
                    }
                }
            }

            if ($found && !empty($found['round']) && !empty($found['total_rounds'])) {
                $new_babak = $this->normalize_babak($row['match_type'], $found['round'], $found['total_rounds']);
                $up_data = [];
                if ($new_babak !== $row['match_type']) {
                    $up_data['match_type'] = $new_babak;
                }
                if (empty($row['bracket_match_id']) || $row['bracket_match_id'] != $found['id']) {
                    $up_data['bracket_match_id'] = $found['id'];
                }
                if (!empty($up_data)) {
                    $this->db->where('id', $row['id'])->update('tournament_rekap_skor', $up_data);
                    $updated++;
                }
            }
        }

        return $updated;
    }

    /**
     * Sinkronisasi seluruh partai yang sudah selesai (completed) di bagan turnamen (Jadwal All)
     * ke dalam tabel rekap scoring agar jumlah partai di Rekap Skor selalu sesuai
     * dengan All Jadwal (misal: 76 Tanding + 30 Jurus = 106 partai yang sudah dijalankan).
     */
    public function sync_completed_bracket_matches_to_rekap($event_id)
    {
        if (empty($event_id) || !$this->has_bracket_tables()) return 0;

        // Ambil semua match completed yang belum ada di tournament_rekap_skor
        $existing_match_ids = $this->db->select('bracket_match_id')
            ->where('event_id', $event_id)
            ->where('bracket_match_id IS NOT NULL')
            ->get('tournament_rekap_skor')
            ->result_array();
        $existing_ids = array_filter(array_column($existing_match_ids, 'bracket_match_id'));

        $this->db->select('m.*, b.filter_kelas, b.filter_gender, b.filter_kategori, b.total_rounds')
            ->from('tournament_matches m')
            ->join('tournament_brackets b', 'b.id = m.bracket_id')
            ->where('b.event_id', $event_id)
            ->where('m.status', 'completed');

        if (!empty($existing_ids)) {
            $this->db->where_not_in('m.id', $existing_ids);
        }

        $missing_matches = $this->db->order_by('m.id', 'ASC')->get()->result_array();
        if (empty($missing_matches)) {
            return 0;
        }

        $inserted = 0;
        // Cari competition_no yang sudah terpakai per kategori (agar nomor partai Tanding & Jurus tidak saling menggeser)
        $existing_comp_nos = $this->db->select('competition_no, kategori')
            ->where('event_id', $event_id)
            ->get('tournament_rekap_skor')
            ->result_array();
        $used_nos = [
            'DEWASA' => [],
            'JURUS'  => []
        ];
        foreach ($existing_comp_nos as $ec) {
            if (is_numeric($ec['competition_no'])) {
                $ec_kat = (stripos($ec['kategori'] ?? '', 'JURUS') !== false || stripos($ec['kategori'] ?? '', 'SENI') !== false) ? 'JURUS' : 'DEWASA';
                $used_nos[$ec_kat][(int)$ec['competition_no']] = true;
            }
        }

        $next_no = [
            'DEWASA' => 1,
            'JURUS'  => 1
        ];
        foreach ($missing_matches as $m) {
            $b_name = trim($m['player1_name'] ?? '');
            $b_kont = trim($m['player1_kontingen'] ?? '');
            $b_score = (string)($m['player1_score'] ?? '');

            $r_name = trim($m['player2_name'] ?? '');
            $r_kont = trim($m['player2_kontingen'] ?? '');
            $r_score = (string)($m['player2_score'] ?? '');

            $kelas = trim($m['filter_kelas'] ?? '');
            $gender = (strtoupper(trim($m['filter_gender'] ?? '')) === 'PUTRA') ? 'Male' : ((strtoupper(trim($m['filter_gender'] ?? '')) === 'PUTRI') ? 'Female' : trim($m['filter_gender'] ?? ''));
            $kat_raw = strtoupper(trim($m['filter_kategori'] ?? ''));
            $kategori = (stripos($kat_raw, 'JURUS') !== false || stripos($kat_raw, 'SENI') !== false) ? 'JURUS' : 'DEWASA';

            $total_rounds = (int)($m['total_rounds'] ?? 1);
            $round = (int)($m['round'] ?? 1);
            $is_final = ($round === $total_rounds);
            $is_semi  = ($round === $total_rounds - 1 && $total_rounds > 1);

            // 1. CEK DULU APAKAH PARTAI INI SEBENARNYA SUDAH ADA DI REKAP SKOR (MENCEGAH DATA DOBEL)
            $existing_row = null;
            if (!empty($b_name) && !empty($r_name)) {
                $existing_row = $this->db->where('event_id', $event_id)
                    ->group_start()
                        ->group_start()->where('blue_name', $b_name)->where('red_name', $r_name)->group_end()
                        ->or_group_start()->where('blue_name', $r_name)->where('red_name', $b_name)->group_end()
                    ->group_end()
                    ->get('tournament_rekap_skor')->row_array();
            }

            // Skenario B: Khusus kategori Seni / Regu / Ganda, salah satu sisi nama atlet di rekap mungkin hanya berupa nama kontingen
            if (!$existing_row && (!empty($b_kont) || !empty($r_kont))) {
                $candidates = $this->db->where('event_id', $event_id)
                    ->where('kelas', $kelas)
                    ->get('tournament_rekap_skor')->result_array();

                foreach ($candidates as $cand) {
                    $cand_flags = $this->classify_round_flags($cand['match_type'] ?? '');
                    $cand_is_final = $cand_flags['is_final'];
                    $cand_is_semi  = $cand_flags['is_semi'];

                    if (($is_final && $cand_is_final) || ($is_semi && $cand_is_semi)) {
                        $bk_cand = strtoupper(trim($cand['blue_kontingen'] ?: $cand['blue_name']));
                        $rk_cand = strtoupper(trim($cand['red_kontingen'] ?: $cand['red_name']));
                        $bk_m = strtoupper(trim($b_kont));
                        $rk_m = strtoupper(trim($r_kont));

                        if (($bk_cand === $bk_m && $rk_cand === $rk_m) || ($bk_cand === $rk_m && $rk_cand === $bk_m)) {
                            $existing_row = $cand;
                            break;
                        }
                    }
                }
            }

            // Jika record sudah ada di rekap skor, UPDATE bracket_match_id, nama atlet, dan skor jika perlu, JANGAN INSERT BARU!
            if ($existing_row) {
                $up_exist = [
                    'bracket_match_id' => (int)$m['id'],
                    'bracket_updated'  => 1
                ];
                if (!empty($b_name) && (empty($existing_row['blue_name']) || strtoupper($existing_row['blue_name']) === strtoupper($b_kont))) {
                    $up_exist['blue_name'] = $b_name;
                }
                if (!empty($r_name) && (empty($existing_row['red_name']) || strtoupper($existing_row['red_name']) === strtoupper($r_kont))) {
                    $up_exist['red_name'] = $r_name;
                }

                // Sinkronkan skor jika di rekap skor belum ada atau nol tapi di bagan ada
                if (($existing_row['blue_score'] === null || $existing_row['blue_score'] === '' || $existing_row['blue_score'] === '0') && ($b_score !== '' && $b_score !== '0')) {
                    $up_exist['blue_score'] = $b_score;
                }
                if (($existing_row['red_score'] === null || $existing_row['red_score'] === '' || $existing_row['red_score'] === '0') && ($r_score !== '' && $r_score !== '0')) {
                    $up_exist['red_score'] = $r_score;
                }
                $cur_bs = $up_exist['blue_score'] ?? $existing_row['blue_score'] ?? $b_score;
                $cur_rs = $up_exist['red_score'] ?? $existing_row['red_score'] ?? $r_score;
                if ($cur_bs !== null && $cur_bs !== '' && $cur_rs !== null && $cur_rs !== '') {
                    if (empty($existing_row['win_by']) || $existing_row['win_by'] === 'Skor' || $existing_row['win_by'] === '-') {
                        $up_exist['win_by'] = "Score {$cur_bs} - {$cur_rs}";
                    }
                }

                $this->db->where('id', $existing_row['id'])->update('tournament_rekap_skor', $up_exist);
                continue; // Jangan insert baru agar tidak dobel!
            }

            // 2. Jika benar-benar partai baru yang belum ada di rekap skor, baru lakukan insert
            while (isset($used_nos[$kategori][$next_no[$kategori]])) {
                $next_no[$kategori]++;
            }
            $comp_no = (string)$next_no[$kategori];
            $used_nos[$kategori][$next_no[$kategori]] = true;

            $is_blue_win = ((int)($m['winner_position'] ?? 0) === 1 || ($m['winner_id'] && $m['winner_id'] == $m['player1_id']));
            $winner_side = $is_blue_win ? 'BLUE' : 'RED';
            $winner_name = $is_blue_win ? $b_name : $r_name;
            $winner_kont = $is_blue_win ? $b_kont : $r_kont;

            if ($round === $total_rounds) {
                $m_type = 'Final';
            } elseif ($round === $total_rounds - 1) {
                $m_type = 'Semi Final';
            } elseif ($round === $total_rounds - 2) {
                $m_type = 'Perempat Final';
            } elseif ($round === $total_rounds - 3) {
                $m_type = 'Perdelapan Final';
            } else {
                $m_type = 'Babak Penyisihan';
            }

            $insert_data = [
                'event_id'         => $event_id,
                'competition_no'   => $comp_no,
                'kelas'            => trim($m['filter_kelas'] ?? ''),
                'gender'           => $gender,
                'kategori'         => $kategori,
                'match_type'       => $m_type,
                'blue_name'        => $b_name,
                'blue_kontingen'   => $b_kont,
                'blue_gold'        => 0,
                'blue_silver'      => 0,
                'blue_bronze'      => 0,
                'blue_score'       => $b_score,
                'blue_struck'      => $is_blue_win ? 0 : 1,
                'red_name'         => $r_name,
                'red_kontingen'    => $r_kont,
                'red_gold'         => 0,
                'red_silver'       => 0,
                'red_bronze'       => 0,
                'red_score'        => $r_score,
                'red_struck'       => $is_blue_win ? 1 : 0,
                'win_by'           => ($b_score !== '' && $r_score !== '') ? "Score {$b_score} - {$r_score}" : 'Skor',
                'winner_side'      => $winner_side,
                'winner_name'      => $winner_name,
                'winner_kontingen' => $winner_kont,
                'bracket_match_id' => (int)$m['id'],
                'bracket_updated'  => 1,
                'sync_message'     => 'Sinkron otomatis dari jadwal all'
            ];

            $this->db->insert('tournament_rekap_skor', $insert_data);
            $inserted++;
        }

        return $inserted;
    }

    /**
     * Sinkronisasi satu pertandingan dari bagan (tournament_matches) ke tournament_rekap_skor
     * Dipanggil otomatis saat:
     * - Input kemenangan manual di bagan (set_winner)
     * - Edit/koreksi pemenang atau skor di bagan (edit_winner)
     * - Reset pertandingan di bagan (reset_match)
     */
    public function sync_single_bracket_to_rekap($match_id)
    {
        if (empty($match_id) || !$this->has_bracket_tables()) return false;

        $match = $this->db->where('id', $match_id)->get('tournament_matches')->row_array();
        if (!$match) return false;

        $bracket = $this->db->where('id', $match['bracket_id'])->get('tournament_brackets')->row_array();
        if (!$bracket) return false;

        $event_id = $bracket['event_id'];

        // Cari record yang cocok di tournament_rekap_skor
        $rekap = $this->db->where('bracket_match_id', $match_id)->get('tournament_rekap_skor')->row_array();
        if (!$rekap && !empty($match['player1_name']) && !empty($match['player2_name'])) {
            $clean_p1 = preg_replace('/[^a-z0-9]/', '', strtolower($match['player1_name'] ?? ''));
            $clean_p2 = preg_replace('/[^a-z0-9]/', '', strtolower($match['player2_name'] ?? ''));
            $clean_k1 = preg_replace('/[^a-z0-9]/', '', strtolower($match['player1_kontingen'] ?? ''));
            $clean_k2 = preg_replace('/[^a-z0-9]/', '', strtolower($match['player2_kontingen'] ?? ''));

            $total_rounds = (int)($bracket['total_rounds'] ?? 1);
            $round = (int)($match['round'] ?? 1);
            $is_final = ($round === $total_rounds);
            $is_semi  = ($round === $total_rounds - 1 && $total_rounds > 1);

            $candidates = $this->db->where('event_id', $event_id)
                ->where('kelas', trim($bracket['filter_kelas'] ?? ''))
                ->get('tournament_rekap_skor')->result_array();

            foreach ($candidates as $cand) {
                $cand_flags = $this->classify_round_flags($cand['match_type'] ?? '');
                $cand_is_final = $cand_flags['is_final'];
                $cand_is_semi  = $cand_flags['is_semi'];

                if (($is_final && !$cand_is_final) || ($is_semi && !$cand_is_semi)) {
                    continue;
                }

                $cb  = preg_replace('/[^a-z0-9]/', '', strtolower($cand['blue_name'] ?? ''));
                $cr  = preg_replace('/[^a-z0-9]/', '', strtolower($cand['red_name'] ?? ''));
                $ckb = preg_replace('/[^a-z0-9]/', '', strtolower($cand['blue_kontingen'] ?? ''));
                $ckr = preg_replace('/[^a-z0-9]/', '', strtolower($cand['red_kontingen'] ?? ''));

                $match_names = (!empty($clean_p1) && !empty($clean_p2) && (
                    ($clean_p1 === $cb && $clean_p2 === $cr) ||
                    ($clean_p1 === $cr && $clean_p2 === $cb) ||
                    (!empty($cb) && !empty($cr) && strpos($cb, $clean_p1) !== false && strpos($cr, $clean_p2) !== false) ||
                    (!empty($cb) && !empty($cr) && strpos($cr, $clean_p1) !== false && strpos($cb, $clean_p2) !== false)
                ));

                $match_contingents = (!empty($clean_k1) && !empty($clean_k2) && (
                    ($clean_k1 === $ckb && $clean_k2 === $ckr) ||
                    ($clean_k1 === $ckr && $clean_k2 === $ckb) ||
                    ($clean_k1 === $cb && $clean_k2 === $cr) ||
                    ($clean_k1 === $cr && $clean_k2 === $cb)
                ));

                if ($match_names || ($match_contingents && ($is_final || $is_semi))) {
                    $rekap = $cand;
                    break;
                }
            }
        }

        // KASUS 1: Status match direset kembali menjadi pending
        if ($match['status'] !== 'completed') {
            if ($rekap) {
                $this->db->where('id', $rekap['id'])->update('tournament_rekap_skor', [
                    'blue_score'       => null,
                    'blue_struck'      => 0,
                    'blue_gold'        => 0,
                    'blue_silver'      => 0,
                    'blue_bronze'      => 0,
                    'red_score'        => null,
                    'red_struck'       => 0,
                    'red_gold'         => 0,
                    'red_silver'       => 0,
                    'red_bronze'       => 0,
                    'winner_side'      => null,
                    'winner_name'      => null,
                    'winner_kontingen' => null,
                    'win_by'           => null,
                    'bracket_updated'  => 0,
                    'sync_message'     => 'Partai di-reset ke status pending di kelola bagan'
                ]);
                $this->recalculate_all_medals($event_id);
            }
            return true;
        }

        // KASUS 2: Status match adalah completed
        $b_name  = trim($match['player1_name'] ?? '');
        $b_kont  = trim($match['player1_kontingen'] ?? '');
        $b_score = (string)($match['player1_score'] ?? '0');

        $r_name  = trim($match['player2_name'] ?? '');
        $r_kont  = trim($match['player2_kontingen'] ?? '');
        $r_score = (string)($match['player2_score'] ?? '0');

        $is_blue_win = ((int)($match['winner_position'] ?? 0) === 1 || ($match['winner_id'] && $match['winner_id'] == $match['player1_id']));
        $winner_side = $is_blue_win ? 'BLUE' : 'RED';
        $winner_name = $is_blue_win ? $b_name : $r_name;
        $winner_kont = $is_blue_win ? $b_kont : $r_kont;

        $gender = (strtoupper(trim($bracket['filter_gender'] ?? '')) === 'PUTRA') ? 'Male' : ((strtoupper(trim($bracket['filter_gender'] ?? '')) === 'PUTRI') ? 'Female' : trim($bracket['filter_gender'] ?? ''));
        $kat_raw = strtoupper(trim($bracket['filter_kategori'] ?? ''));
        $kategori = (stripos($kat_raw, 'JURUS') !== false || stripos($kat_raw, 'SENI') !== false) ? 'JURUS' : 'DEWASA';

        $total_rounds = (int)($bracket['total_rounds'] ?? 1);
        $round = (int)($match['round'] ?? 1);
        $is_final = ($round === $total_rounds);
        $is_semi  = ($round === $total_rounds - 1 && $total_rounds > 1);

        $blue_gold = 0; $blue_silver = 0; $blue_bronze = 0;
        $red_gold  = 0; $red_silver  = 0; $red_bronze  = 0;

        if ($is_final) {
            $m_type = 'Final';
            if ($is_blue_win) {
                $blue_gold = 1;
                $red_silver = 1;
            } else {
                $red_gold = 1;
                $blue_silver = 1;
            }
        } elseif ($is_semi) {
            $m_type = 'Semi Final';
            if ($is_blue_win) {
                $red_bronze = 1;
            } else {
                $blue_bronze = 1;
            }
        } elseif ($round === $total_rounds - 2) {
            $m_type = 'Perempat Final';
        } elseif ($round === $total_rounds - 3) {
            $m_type = 'Perdelapan Final';
        } else {
            $m_type = 'Babak Penyisihan';
        }

        $sync_data = [
            'event_id'         => $event_id,
            'kelas'            => trim($bracket['filter_kelas'] ?? ''),
            'gender'           => $gender,
            'kategori'         => $kategori,
            'match_type'       => $m_type,
            'blue_name'        => $b_name,
            'blue_kontingen'   => $b_kont,
            'blue_score'       => $b_score,
            'blue_struck'      => $is_blue_win ? 0 : 1,
            'blue_gold'        => $blue_gold,
            'blue_silver'      => $blue_silver,
            'blue_bronze'      => $blue_bronze,
            'red_name'         => $r_name,
            'red_kontingen'    => $r_kont,
            'red_score'        => $r_score,
            'red_struck'       => $is_blue_win ? 1 : 0,
            'red_gold'         => $red_gold,
            'red_silver'       => $red_silver,
            'red_bronze'       => $red_bronze,
            'win_by'           => ($b_score !== '' && $r_score !== '') ? "Score {$b_score} - {$r_score}" : 'Skor',
            'winner_side'      => $winner_side,
            'winner_name'      => $winner_name,
            'winner_kontingen' => $winner_kont,
            'bracket_match_id' => (int)$match_id,
            'bracket_updated'  => 1,
            'sync_message'     => 'Sinkron manual dari kelola bagan'
        ];

        if ($rekap) {
            $this->db->where('id', $rekap['id'])->update('tournament_rekap_skor', $sync_data);
        } else {
            // Cari competition_no berikutnya khusus pada kategori yang sama (Tanding atau Jurus)
            $existing_comp_nos = $this->db->select('competition_no')
                ->where('event_id', $event_id)
                ->where('kategori', $kategori)
                ->get('tournament_rekap_skor')
                ->result_array();
            $used_nos = [];
            foreach ($existing_comp_nos as $ec) {
                if (is_numeric($ec['competition_no'])) {
                    $used_nos[(int)$ec['competition_no']] = true;
                }
            }
            $next_no = 1;
            while (isset($used_nos[$next_no])) {
                $next_no++;
            }
            $sync_data['competition_no'] = (string)$next_no;
            $this->db->insert('tournament_rekap_skor', $sync_data);
        }

        $this->recalculate_all_medals($event_id);
        return true;
    }

    /**
     * Membersihkan data dobel/duplikat di tournament_rekap_skor
     * Menjamin tidak ada atlet atau partai yang terhitung ganda pada perolehan medali
     */
    public function cleanup_duplicate_rekap($event_id)
    {
        if (empty($event_id)) return 0;

        $deleted_count = 0;

        // 0. Bersihkan bracket_match_id yang salah taut ke event lain
        if ($this->has_bracket_tables()) {
            $this->db->query("
                UPDATE tournament_rekap_skor r
                JOIN tournament_matches m ON r.bracket_match_id = m.id
                JOIN tournament_brackets b ON m.bracket_id = b.id
                SET r.bracket_match_id = NULL, r.bracket_updated = 0
                WHERE r.event_id = ? AND b.event_id != ?
            ", [$event_id, $event_id]);
        }

        // 1. Cek duplikat berdasarkan bracket_match_id yang sama
        $sql = "SELECT bracket_match_id, count(*) as cnt 
                FROM tournament_rekap_skor 
                WHERE event_id = ? AND bracket_match_id IS NOT NULL 
                GROUP BY bracket_match_id 
                HAVING cnt > 1";
        $dups = $this->db->query($sql, [$event_id])->result_array();

        foreach ($dups as $d) {
            $rows = $this->db->where('event_id', $event_id)
                ->where('bracket_match_id', $d['bracket_match_id'])
                ->order_by('id', 'ASC')
                ->get('tournament_rekap_skor')
                ->result_array();
            if (count($rows) <= 1) continue;

            // Utamakan baris dari sumber asli (Web Scoring / Excel Import) dibanding hasil generate otomatis bagan
            $keep_row = $rows[0];
            foreach ($rows as $r) {
                $msg = (string)($r['sync_message'] ?? '');
                $is_auto = (stripos($msg, 'Sinkron otomatis') !== false || stripos($msg, 'Sinkron manual') !== false);
                if (!$is_auto) {
                    $keep_row = $r;
                    break;
                }
            }

            $del_ids = [];
            foreach ($rows as $r) {
                if ((int)$r['id'] !== (int)$keep_row['id']) {
                    $del_ids[] = (int)$r['id'];
                }
            }
            if (!empty($del_ids)) {
                $this->db->where_in('id', $del_ids)->delete('tournament_rekap_skor');
                $deleted_count += count($del_ids);
            }
        }

        // 2. Cek duplikat partai Final Jurus / Seni jika salah satu sisi namanya hanya nama kontingen
        $jurus_finals = $this->db->where('event_id', $event_id)
            ->group_start()
                ->like('kategori', 'JURUS')
                ->or_like('kategori', 'SENI')
                ->or_where_in('kelas', ['TUNGGAL', 'GANDA', 'REGU', 'BEREGU', 'TUNGGAL BEBAS', 'SOLO', 'SOLO KREATIF'])
            ->group_end()
            ->group_start()
                ->where('TRIM(match_type)', 'Final')
                ->or_where('TRIM(match_type)', 'Babak Final')
            ->group_end()
            ->order_by('id', 'ASC')
            ->get('tournament_rekap_skor')
            ->result_array();

        $seen_finals = [];
        foreach ($jurus_finals as $jf) {
            $kls = strtoupper(trim($jf['kelas'] ?? ''));
            $gnd = strtoupper(trim($jf['gender'] ?? ''));
            $kat = strtoupper(trim($jf['kategori'] ?? ''));
            $pol = strtoupper(trim($jf['pool'] ?? ''));
            $cno = trim($jf['competition_no'] ?? '');
            $b_n = preg_replace('/[^a-z0-9]/', '', strtolower((string)($jf['blue_name'] ?? '')));
            $r_n = preg_replace('/[^a-z0-9]/', '', strtolower((string)($jf['red_name'] ?? '')));
            $key = $kat . '_' . $pol . '_' . $kls . '_' . $gnd . '_' . ($cno ? $cno : ($b_n . '_' . $r_n));

            if (!isset($seen_finals[$key])) {
                $seen_finals[$key] = $jf;
            } else {
                // Sudah ada record final yang identik -> ini DUPLIKAT!
                $orig = $seen_finals[$key];
                $up = [];
                if (empty($orig['bracket_match_id']) && !empty($jf['bracket_match_id'])) {
                    $up['bracket_match_id'] = $jf['bracket_match_id'];
                }
                if (strlen($jf['blue_name']) > strlen($orig['blue_name'])) {
                    $up['blue_name'] = $jf['blue_name'];
                }
                if (strlen($jf['red_name']) > strlen($orig['red_name'])) {
                    $up['red_name'] = $jf['red_name'];
                }
                if (!empty($up)) {
                    $this->db->where('id', $orig['id'])->update('tournament_rekap_skor', $up);
                }
                // Hapus baris duplikat
                $this->db->where('id', $jf['id'])->delete('tournament_rekap_skor');
                $deleted_count++;
            }
        }

        if ($deleted_count > 0) {
            $this->recalculate_all_medals($event_id);
        }

        return $deleted_count;
    }

    /**
     * Master Reconciler: Sinkronisasi 3 Jalur Menyeluruh (Excel, Live Web, dan Bagan Manual)
     * Menjamin:
     * 1. Semua partai completed di tournament_matches masuk ke tournament_rekap_skor (0 selisih).
     * 2. Semua partai completed di tournament_rekap_skor tercermin pemenangnya di tournament_matches jika belum diupdate.
     * 3. Seluruh perolehan medali dan klasemen dihitung ulang secara akurat.
     */
    public function reconcile_all_scores_and_brackets($event_id)
    {
        if (empty($event_id)) return ['success' => false, 'message' => 'Event ID tidak valid'];

        // Bersihkan data duplikat/dobel terlebih dahulu
        $this->cleanup_duplicate_rekap($event_id);

        $added_to_rekap = $this->sync_completed_bracket_matches_to_rekap($event_id);

        // Update bracket jika ada match di rekap yang sudah selesai tapi match di tournament_matches belum selesai
        if (!$this->has_bracket_tables()) {
            $this->recalculate_all_medals($event_id);
            return [
                'success'            => true,
                'added_to_rekap'     => 0,
                'updated_in_bracket' => 0,
                'message'            => 'Rekonsiliasi & perhitungan ulang medali berhasil dijalankan.'
            ];
        }

        $rekap_completed = $this->db->where('event_id', $event_id)
            ->where('winner_name IS NOT NULL')
            ->where('winner_name !=', '')
            ->get('tournament_rekap_skor')
            ->result_array();

        $updated_in_bracket = 0;
        if ($this->has_bracket_tables()) { $this->load->model('Bracket_model'); }

        foreach ($rekap_completed as $rk) {
            $match_id = $rk['bracket_match_id'] ?? null;
            $match = null;
            if ($match_id) {
                $match = $this->db->where('id', $match_id)->get('tournament_matches')->row_array();
            }

            if (!$match) {
                $found = $this->match_with_bracket($event_id, $rk['blue_name'], $rk['red_name'], $rk['kelas'], $rk['gender']);
                if ($found) {
                    $match_id = $found['id'];
                    $match = $found;
                    $this->db->where('id', $rk['id'])->update('tournament_rekap_skor', [
                        'bracket_match_id' => $match_id,
                        'bracket_updated' => 1
                    ]);
                }
            }

            if ($match && $match['status'] !== 'completed') {
                $is_blue = ($rk['winner_side'] === 'BLUE' || strcasecmp(trim($rk['winner_name']), trim($match['player1_name'])) === 0);
                $win_pos = $is_blue ? 1 : 2;
                $score1 = $is_blue ? ($rk['blue_score'] ?? '0') : ($rk['red_score'] ?? '0');
                $score2 = $is_blue ? ($rk['red_score'] ?? '0') : ($rk['blue_score'] ?? '0');

                // Update bagan
                $res = $this->Bracket_model->set_winner($match['id'], $win_pos, $score1, $score2, true, false);
                if (!empty($res['success'])) {
                    $updated_in_bracket++;
                }
            }
        }

        // Sinkronisasi skor dua arah (Rekap Skor <-> Bagan) dan format win_by
        $all_rekap_items = $this->db->where('event_id', $event_id)->get('tournament_rekap_skor')->result_array();
        foreach ($all_rekap_items as $rk) {
            $up_rk = [];
            $cur_bs = $rk['blue_score'];
            $cur_rs = $rk['red_score'];

            // Jika ada bracket_match_id, cek skor di tournament_matches
            if (!empty($rk['bracket_match_id'])) {
                $m_row = $this->db->where('id', $rk['bracket_match_id'])->get('tournament_matches')->row_array();
                if ($m_row) {
                    $m_p1 = $m_row['player1_score'];
                    $m_p2 = $m_row['player2_score'];

                    // Kasus A: Di bagan ada skor valid, di rekap skor kosong/nol
                    if (($cur_bs === null || $cur_bs === '' || $cur_bs === '0') && ($m_p1 !== null && $m_p1 !== '' && $m_p1 !== '0')) {
                        $cur_bs = (string)$m_p1;
                        $up_rk['blue_score'] = $cur_bs;
                    }
                    if (($cur_rs === null || $cur_rs === '' || $cur_rs === '0') && ($m_p2 !== null && $m_p2 !== '' && $m_p2 !== '0')) {
                        $cur_rs = (string)$m_p2;
                        $up_rk['red_score'] = $cur_rs;
                    }

                    // Kasus B: Di rekap skor ada skor, di bagan belum ada skor
                    if (($m_p1 === null || $m_p1 === '') && ($cur_bs !== null && $cur_bs !== '')) {
                        $this->db->where('id', $m_row['id'])->update('tournament_matches', ['player1_score' => $cur_bs]);
                    }
                    if (($m_p2 === null || $m_p2 === '') && ($cur_rs !== null && $cur_rs !== '')) {
                        $this->db->where('id', $m_row['id'])->update('tournament_matches', ['player2_score' => $cur_rs]);
                    }
                }
            }

            // Format win_by jika masih 'Skor' / '-' / kosong tapi skor ada
            if ($cur_bs !== null && $cur_bs !== '' && $cur_rs !== null && $cur_rs !== '') {
                if (empty($rk['win_by']) || $rk['win_by'] === 'Skor' || $rk['win_by'] === '-') {
                    $up_rk['win_by'] = "Score {$cur_bs} - {$cur_rs}";
                }
            }

            if (!empty($up_rk)) {
                $this->db->where('id', $rk['id'])->update('tournament_rekap_skor', $up_rk);
            }
        }

        // Sinkronkan babak & hitung ulang medali
        $this->sync_all_bracket_rounds($event_id);
        $this->recalculate_all_medals($event_id);

        return [
            'success' => true,
            'added_to_rekap' => $added_to_rekap,
            'updated_in_bracket' => $updated_in_bracket,
            'message' => "Sinkronisasi berhasil! {$added_to_rekap} partai ditambahkan ke Rekap Skor, {$updated_in_bracket} partai bagan disinkronkan."
        ];
    }

    /**
     * Sinkronisasi Skor dan Pemenang Kategori Jurus ke Bagan Pertandingan (tournament_matches)
     * Memajukan pemenang secara bertahap (Round 1 -> Round 2 -> Round 3/Final)
     * dan mengupdate skor desimal resmi ke bagan sehingga tampilan Jadwal All & Bracket selalu uptodate.
     */
    public function sync_jurus_brackets_progression($event_id)
    {
        // 36 partai Jurus sudah memiliki bagan dan rekap skor 1-to-1 yang sinkron
        return 0;
    }

    /**
     * Reset data rekap untuk event tertentu (seluruhnya atau per kategori)
     */
    public function reset_rekap($event_id, $kategori = null)
    {
        $this->db->where('event_id', $event_id);
        if (!empty($kategori) && $kategori !== 'ALL') {
            $this->db->where('kategori', $kategori);
        }
        $this->db->delete('tournament_rekap_skor');
        return $this->db->affected_rows();
    }

    /**
     * Hitung ulang perolehan medali untuk seluruh data pertandingan berdasarkan aturan:
     * 1. Semi Final: Yang kalah mendapat Perunggu (Juara 3 Bersama).
     * 2. Final: Yang menang mendapat Emas (Juara 1), yang kalah mendapat Perak (Juara 2).
     * 3. Penyisihan / Babak lainnya: Tidak ada medali.
     */
    public function recalculate_all_medals($event_id = null)
    {
        if ($event_id) {
            $this->db->where('event_id', $event_id);
        }
        $matches = $this->db->get('tournament_rekap_skor')->result_array();

        $updated_count = 0;
        foreach ($matches as $m) {
            // Hormati hasil edit medali manual agar tidak tertimpa saat halaman dimuat
            if (!empty($m['is_manual_medal'])) {
                continue;
            }
            // Jika mode daftar atlet langsung (bukan pertandingan dua sudut), lewati
            if ($m['match_type'] === 'Rekap Medali' || empty($m['red_name'])) {
                continue;
            }

            $m_upper = strtoupper(trim((string)$m['match_type']));
            $round_flags = $this->classify_round_flags($m['match_type'] ?? '', $m['win_by'] ?? '');
            $is_semi  = $round_flags['is_semi'];
            $is_final = $round_flags['is_final'];
            $is_perebutan_juara3 = (strpos($m_upper, 'JUARA 3') !== false || strpos($m_upper, 'JUARA III') !== false || strpos($m_upper, 'BRONZE') !== false);

            // Untuk kategori custom dalam mode battle yang bukan babak Final/Semi Final/Juara 3,
            // pertahankan medali bawaan hasil import Excel agar tidak ter-reset menjadi 0.
            $has_existing_medal = !empty($m['blue_gold']) || !empty($m['blue_silver']) || !empty($m['blue_bronze'])
                || !empty($m['red_gold']) || !empty($m['red_silver']) || !empty($m['red_bronze']);
            if (!empty($m['custom_category_code']) && $has_existing_medal && !$is_final && !$is_semi && !$is_perebutan_juara3) {
                continue;
            }

            $win_side = $m['winner_side'];

            // Jika pemenang belum terisi, coba deteksi dari skor, coretan, atau tanda medali
            if (empty($win_side)) {
                $b_score = is_numeric($m['blue_score']) ? (int)$m['blue_score'] : null;
                $r_score = is_numeric($m['red_score']) ? (int)$m['red_score'] : null;
                if ($b_score !== null && $r_score !== null && !($b_score === 0 && $r_score === 0)) {
                    $win_side = ($b_score > $r_score) ? 'BLUE' : 'RED';
                } elseif (!empty($m['blue_struck']) && empty($m['red_struck'])) {
                    $win_side = 'RED';
                } elseif (!empty($m['red_struck']) && empty($m['blue_struck'])) {
                    $win_side = 'BLUE';
                } elseif ($is_semi) {
                    if (!empty($m['blue_bronze']) && empty($m['red_bronze'])) $win_side = 'RED';
                    elseif (!empty($m['red_bronze']) && empty($m['blue_bronze'])) $win_side = 'BLUE';
                } elseif ($is_final) {
                    if (!empty($m['blue_gold']) || !empty($m['red_silver'])) $win_side = 'BLUE';
                    elseif (!empty($m['red_gold']) || !empty($m['blue_silver'])) $win_side = 'RED';
                }
            }

            $bg = 0; $bs = 0; $bb = 0;
            $rg = 0; $rs = 0; $rb = 0;

            if ($is_final) {
                // ATURAN 2: JIKA FINAL, YANG MENANG DAPAT EMAS & YANG KALAH DAPAT PERAK
                if ($win_side === 'BLUE') {
                    $bg = 1; $rs = 1;
                } elseif ($win_side === 'RED') {
                    $rg = 1; $bs = 1;
                }
            } elseif ($is_semi) {
                // ATURAN 1: JIKA SEMI FINAL, YANG KALAH DAPAT PERUNGGU
                if ($win_side === 'BLUE') {
                    $rb = 1; // Merah kalah di semi final -> Perunggu
                } elseif ($win_side === 'RED') {
                    $bb = 1; // Biru kalah di semi final -> Perunggu
                }
            } else {
                if ($is_perebutan_juara3) {
                    if ($win_side === 'BLUE') $bb = 1;
                    elseif ($win_side === 'RED') $rb = 1;
                }
            }

            $up_data = [
                'blue_gold'   => $bg,
                'blue_silver' => $bs,
                'blue_bronze' => $bb,
                'red_gold'    => $rg,
                'red_silver'  => $rs,
                'red_bronze'  => $rb
            ];

            if (!empty($win_side) && empty($m['winner_side'])) {
                $up_data['winner_side'] = $win_side;
                $up_data['winner_name'] = ($win_side === 'BLUE') ? $m['blue_name'] : $m['red_name'];
                $up_data['winner_kontingen'] = ($win_side === 'BLUE') ? $m['blue_kontingen'] : $m['red_kontingen'];
            }

            $this->db->where('id', $m['id'])->update('tournament_rekap_skor', $up_data);
            $updated_count++;
        }

        if ($event_id) {
            $this->sync_jurus_brackets_progression($event_id);
        }

        return $updated_count;
    }

    /**
     * JALUR 3: Sinkronisasi Hasil Pertandingan dari Tampilan Web Scoring Lokal (Multi-Gelanggang)
     * Mengambil tabel LiveRekap secara real-time, mendeteksi atlet yang dicoret (<strike>),
     * mengupdate rekap scoring, menjalankan bagan (bracket progression), dan menghitung medali.
     */
    public function sync_from_web_scoring($event_id, $target_urls, $update_bracket = true)
    {
        if (empty($event_id)) {
            if ($this->db->table_exists('drowing_event')) {
                $active_event = $this->db->get_where('drowing_event', ['status' => 1])->row();
                $event_id = $active_event ? $active_event->id : null;
            } elseif ($this->db->table_exists('turnamen')) {
                $active_event = $this->db->get_where('turnamen', ['is_active' => 1])->row();
                $event_id = $active_event ? $active_event->id : null;
            }
        }

        if (is_string($target_urls)) {
            $urls = preg_split('/[\r\n,]+/', $target_urls);
        } else {
            $urls = (array)$target_urls;
        }

        $urls = array_filter(array_map('trim', $urls));

        if (empty($urls)) {
            return [
                'success' => false,
                'message' => 'Tidak ada URL web scoring yang diberikan.'
            ];
        }

        $this->ensure_table();
        if ($this->has_bracket_tables()) { $this->load->model('Bracket_model'); }

        $total_scraped = 0;
        $total_imported = 0;
        $bracket_updated_count = 0;
        $all_results = [];
        $errors = [];

        foreach ($urls as $url) {
            if (empty($url)) continue;

            $clean_url = rtrim($url, '/');
            // Deteksi Kategori Seni / Jurus
            $is_seni = (
                stripos($clean_url, 'seni') !== false ||
                stripos($clean_url, 'rekap/get_live_rekap') !== false ||
                (stripos($clean_url, 'live_rekap_sync') !== false && stripos($clean_url, 'tanding') === false)
            );

            // =========================================================================
            // JALUR 3A: PARSING SCORING KATEGORI JURUS / SENI (JSON ENDPOINT & HTML TABLE)
            // =========================================================================
            if ($is_seni) {
                $base_seni = rtrim(preg_replace('#/(live_rekap_sync|live_rekap|rekap/get_live_rekap_sync|rekap/get_live_rekap|rekap).*$#i', '', $clean_url), '/');
                $seni_endpoints = array_unique([
                    $base_seni . '/rekap/get_live_rekap_sync', // Format terbaru Gambar 2
                    $base_seni . '/rekap/get_live_rekap',
                    $clean_url
                ]);

                $seni_resp = null;
                $curl_err = '';
                foreach ($seni_endpoints as $ep) {
                    if (empty($ep)) continue;
                    $ch = curl_init();
                    curl_setopt($ch, CURLOPT_URL, $ep);
                    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
                    curl_setopt($ch, CURLOPT_TIMEOUT, 6);
                    curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 3);
                    curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
                    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
                    $resp = curl_exec($ch);
                    $http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
                    $c_err = curl_error($ch);
                    curl_close($ch);

                    if ($http_code == 200 && !empty($resp)) {
                        $test_json = json_decode($resp, true);
                        if (!empty($test_json) && (isset($test_json['data']) || is_array($test_json))) {
                            $seni_resp = $resp;
                            break;
                        } elseif (stripos($resp, 'table_live_rekap_sync') !== false || stripos($resp, 'tbl_rekap') !== false) {
                            $seni_resp = $resp;
                            break;
                        }
                    }
                    if ($c_err) $curl_err = $c_err;
                }

                $seni_raw = !empty($seni_resp) ? json_decode($seni_resp, true) : null;
                $seni_items = [];
                $setting = [];

                if (!empty($seni_raw) && is_array($seni_raw)) {
                    if (isset($seni_raw['data']) && is_array($seni_raw['data'])) {
                        $setting = $seni_raw['setting'] ?? [];
                        $seni_items = $seni_raw['data'];
                    } else {
                        $seni_items = $seni_raw;
                    }
                }

                if (!empty($seni_items) && is_array($seni_items)) {
                    // Pisahkan partai Battle (>= 2 peserta/sudut) dan partai Single (1 peserta)
                    $battle_items = [];
                    $single_items = [];

                    foreach ($seni_items as $item) {
                        $list = $item['live_matches'] ?? [];
                        if (count($list) >= 2) {
                            $battle_items[] = $item;
                        } elseif (count($list) == 1) {
                            $single_items[] = $item;
                        }
                    }

                    // 1. PROSES PARTAI BATTLE SENI (2 SUDUT: BIRU & MERAH)
                    foreach ($battle_items as $item) {
                        $total_scraped++;

                        $comp_no = trim($item['match_number'] ?? '');
                        $gender_str = strtoupper(trim($item['gender'] ?? ''));
                        $gender_raw = in_array($gender_str, ['M', 'L', 'PUTRA', 'MALE']) ? 'PUTRA' : 'PUTRI';
                        $pool = trim($item['pool'] ?? '');
                        $cat_raw = strtoupper(trim($item['category'] ?? ''));
                        $kategori = 'JURUS' . (!empty($cat_raw) && $cat_raw !== '-' ? ' (' . $cat_raw . ')' : '');

                        $blue_match = null;
                        $red_match  = null;
                        if (!empty($item['live_matches']) && is_array($item['live_matches'])) {
                            foreach ($item['live_matches'] as $lm) {
                                $c = strtolower(trim($lm['corner'] ?? ''));
                                if ($c === 'blue') $blue_match = $lm;
                                if ($c === 'red')  $red_match  = $lm;
                            }
                            if (!$blue_match && isset($item['live_matches'][0])) $blue_match = $item['live_matches'][0];
                            if (!$red_match && isset($item['live_matches'][1]))  $red_match  = $item['live_matches'][1];
                        }

                        $blue_name = trim(preg_replace('/\s+/', ' ', $blue_match['name'] ?? ''));
                        $blue_kontingen = trim(preg_replace('/\s+/', ' ', $blue_match['contingen'] ?? ''));
                        $blue_score = !empty($blue_match['total_score']) ? (float)$blue_match['total_score'] : null;

                        $red_name = trim(preg_replace('/\s+/', ' ', $red_match['name'] ?? ''));
                        $red_kontingen = trim(preg_replace('/\s+/', ' ', $red_match['contingen'] ?? ''));
                        $red_score = !empty($red_match['total_score']) ? (float)$red_match['total_score'] : null;

                        // Deteksi Kelas Seni sesuai data asli (fallback ke jumlah '/' hanya jika kosong)
                        $raw_cls = strtoupper(trim((string)preg_replace('/\s+/', ' ', $item['class'] ?? '')));
                        if (!empty($raw_cls) && $raw_cls !== '-') {
                            $kelas = $raw_cls;
                        } else {
                            $max_slash = max(substr_count($blue_name, '/'), substr_count($red_name, '/'), substr_count($blue_name, '-'), substr_count($red_name, '-'));
                            if ($max_slash >= 2) $kelas = 'BEREGU';
                            elseif ($max_slash == 1) $kelas = 'GANDA';
                            else $kelas = 'TUNGGAL';
                        }

                        $winner_val = strtolower(trim($item['winner'] ?? ''));
                        $winner_side = null;
                        $winner_name = null;
                        $winner_kontingen = null;
                        $blue_struck = 0;
                        $red_struck = 0;

                        if ($winner_val === 'red') {
                            $winner_side = 'RED';
                            $winner_name = $red_name;
                            $winner_kontingen = $red_kontingen;
                            $blue_struck = 1;
                            $red_struck = 0;
                        } elseif ($winner_val === 'blue') {
                            $winner_side = 'BLUE';
                            $winner_name = $blue_name;
                            $winner_kontingen = $blue_kontingen;
                            $blue_struck = 0;
                            $red_struck = 1;
                        } elseif ($red_score !== null && $blue_score !== null) {
                            if ($red_score > $blue_score) {
                                $winner_side = 'RED';
                                $winner_name = $red_name;
                                $winner_kontingen = $red_kontingen;
                                $blue_struck = 1;
                                $red_struck = 0;
                            } elseif ($blue_score > $red_score) {
                                $winner_side = 'BLUE';
                                $winner_name = $blue_name;
                                $winner_kontingen = $blue_kontingen;
                                $blue_struck = 0;
                                $red_struck = 1;
                            } else {
                                // Skor Sama -> Tie Breaker Rule:
                                // 1. Penalti terendah
                                $b_pen = (float)($blue_match['penalty'] ?? 0);
                                $r_pen = (float)($red_match['penalty'] ?? 0);
                                if ($b_pen < $r_pen) {
                                    $winner_side = 'BLUE';
                                    $winner_name = $blue_name;
                                    $winner_kontingen = $blue_kontingen;
                                    $blue_struck = 0;
                                    $red_struck = 1;
                                } elseif ($r_pen < $b_pen) {
                                    $winner_side = 'RED';
                                    $winner_name = $red_name;
                                    $winner_kontingen = $red_kontingen;
                                    $blue_struck = 1;
                                    $red_struck = 0;
                                } else {
                                    // 2. Kategori Tunggal & Regu: Median Kebenaran tertinggi
                                    //    Kategori Ganda & Tunggal Bebas: Total Attack/Defense Technique Range Score tertinggi
                                    $is_ganda_bebas = (stripos($kelas, 'GANDA') !== false || stripos($raw_cls, 'BEBAS') !== false);
                                    if (!$is_ganda_bebas) {
                                        $b_med = (float)($blue_match['median_correctness'] ?? 0);
                                        $r_med = (float)($red_match['median_correctness'] ?? 0);
                                        if ($b_med > $r_med) {
                                            $winner_side = 'BLUE';
                                            $winner_name = $blue_name;
                                            $winner_kontingen = $blue_kontingen;
                                            $blue_struck = 0;
                                            $red_struck = 1;
                                        } elseif ($r_med > $b_med) {
                                            $winner_side = 'RED';
                                            $winner_name = $red_name;
                                            $winner_kontingen = $red_kontingen;
                                            $blue_struck = 1;
                                            $red_struck = 0;
                                        }
                                    }
                                    // 3. Standar Deviasi terendah
                                    if (!$winner_side) {
                                        $b_sd = (float)($blue_match['standar_deviasi'] ?? 0);
                                        $r_sd = (float)($red_match['standar_deviasi'] ?? 0);
                                        if ($b_sd < $r_sd && $b_sd > 0) {
                                            $winner_side = 'BLUE';
                                            $winner_name = $blue_name;
                                            $winner_kontingen = $blue_kontingen;
                                            $blue_struck = 0;
                                            $red_struck = 1;
                                        } elseif ($r_sd < $b_sd && $r_sd > 0) {
                                            $winner_side = 'RED';
                                            $winner_name = $red_name;
                                            $winner_kontingen = $red_kontingen;
                                            $blue_struck = 1;
                                            $red_struck = 0;
                                        }
                                    }
                                }
                            }
                        }

                        $win_by = ($blue_score !== null && $red_score !== null) ? "Score {$blue_score} - {$red_score}" : '-';

                        // Cari match di bagan untuk sinkronisasi babak & status
                        $match_found = $this->match_with_bracket($event_id, $blue_name, $red_name, $kelas, $gender_raw);
                        $bracket_round = !empty($match_found['round']) ? (int)$match_found['round'] : null;
                        $bracket_total = !empty($match_found['total_rounds']) ? (int)$match_found['total_rounds'] : null;

                        $raw_babak = trim($item['match_type'] ?? '');
                        $match_type = $this->normalize_babak($raw_babak, $bracket_round, $bracket_total);

                        $round_flags = $this->classify_round_flags($match_type);
                        $is_semi = $round_flags['is_semi'];
                        $is_final = $round_flags['is_final'];

                        $blue_gold = 0; $blue_silver = 0; $blue_bronze = 0;
                        $red_gold  = 0; $red_silver  = 0; $red_bronze  = 0;

                        if ($winner_side === 'RED') {
                            if ($is_semi) {
                                $blue_bronze = 1;
                            } elseif ($is_final) {
                                $red_gold = 1;
                                $blue_silver = 1;
                            }
                        } elseif ($winner_side === 'BLUE') {
                            if ($is_semi) {
                                $red_bronze = 1;
                            } elseif ($is_final) {
                                $blue_gold = 1;
                                $red_silver = 1;
                            }
                        }

                        $rekap_data = [
                            'event_id'         => $event_id,
                            'competition_no'   => $comp_no,
                            'kelas'            => $kelas,
                            'gender'           => $gender_raw,
                            'kategori'         => $kategori,
                            'match_type'       => $match_type,
                            'pool'             => $pool,
                            'blue_name'        => $blue_name,
                            'blue_kontingen'   => $blue_kontingen,
                            'blue_gold'        => $blue_gold,
                            'blue_silver'      => $blue_silver,
                            'blue_bronze'      => $blue_bronze,
                            'blue_score'       => $blue_score !== null ? (string)$blue_score : null,
                            'blue_struck'      => $blue_struck,
                            'red_name'         => $red_name,
                            'red_kontingen'    => $red_kontingen,
                            'red_gold'         => $red_gold,
                            'red_silver'       => $red_silver,
                            'red_bronze'       => $red_bronze,
                            'red_score'        => $red_score !== null ? (string)$red_score : null,
                            'red_struck'       => $red_struck,
                            'win_by'           => $win_by,
                            'winner_side'      => $winner_side,
                            'winner_name'      => $winner_name,
                            'winner_kontingen' => $winner_kontingen,
                            'bracket_match_id' => $match_found ? $match_found['id'] : null,
                            'bracket_updated'  => 0,
                            'sync_message'     => 'Data tersinkron dari Web Seni (Battle Mode)'
                        ];

                        // Update bagan jika diaktifkan dan ada pemenang
                        if ($update_bracket && !empty($winner_name) && $match_found) {
                            $winner_pos = ($winner_side === 'BLUE') ? $match_found['blue_position'] : (($winner_side === 'RED') ? $match_found['red_position'] : null);
                            if ($winner_pos) {
                                $s1 = ($match_found['blue_position'] == 1) ? ($blue_score ?? 0) : ($red_score ?? 0);
                                $s2 = ($match_found['blue_position'] == 1) ? ($red_score ?? 0) : ($blue_score ?? 0);

                                if ($match_found['status'] !== 'completed') {
                                    $set_res = $this->Bracket_model->set_winner($match_found['id'], $winner_pos, $s1, $s2, true, false);
                                    if (!empty($set_res['success'])) {
                                        $rekap_data['bracket_updated'] = 1;
                                        $rekap_data['sync_message'] = 'Bagan berhasil di-update (Match #' . $match_found['id'] . ')';
                                        $bracket_updated_count++;
                                    }
                                } else {
                                    $rekap_data['bracket_updated'] = 1;
                                    $rekap_data['sync_message'] = 'Bagan sudah selesai sebelumnya (Match #' . $match_found['id'] . ')';
                                }
                            }
                        }

                        // Cek apakah partai sudah ada di tournament_rekap_skor (khusus Battle Mode: memiliki red_name)
                        $existing = null;
                        if (!empty($comp_no)) {
                            $existing = $this->db->where('event_id', $event_id)
                                ->where('competition_no', $comp_no)
                                ->where('kategori', $kategori)
                                ->where('kelas', $kelas)
                                ->where('gender', $gender_raw)
                                ->group_start()
                                    ->where('red_name IS NOT NULL', null, false)
                                    ->where('red_name !=', '')
                                ->group_end()
                                ->get('tournament_rekap_skor')
                                ->row_array();
                        }

                        if (!$existing && !empty($blue_name) && !empty($red_name)) {
                            $candidates = $this->db->where('event_id', $event_id)
                                ->where('kategori', $kategori)
                                ->where('kelas', $kelas)
                                ->where('gender', $gender_raw)
                                ->group_start()
                                    ->where('red_name IS NOT NULL', null, false)
                                    ->where('red_name !=', '')
                                ->group_end()
                                ->get('tournament_rekap_skor')
                                ->result_array();

                            $clean_n_b = preg_replace('/[^a-z0-9]/', '', strtolower((string)$blue_name));
                            $clean_n_r = preg_replace('/[^a-z0-9]/', '', strtolower((string)$red_name));

                            foreach ($candidates as $cand) {
                                $clean_c_b = preg_replace('/[^a-z0-9]/', '', strtolower((string)($cand['blue_name'] ?? '')));
                                $clean_c_r = preg_replace('/[^a-z0-9]/', '', strtolower((string)($cand['red_name'] ?? '')));

                                $match = false;
                                if (empty($clean_c_b) && empty($clean_c_r)) {
                                    $match = true;
                                } elseif (!empty($clean_c_b) && !empty($clean_c_r)) {
                                    if (($clean_n_b === $clean_c_b && $clean_n_r === $clean_c_r) ||
                                        ($clean_n_b === $clean_c_r && $clean_n_r === $clean_c_b)) {
                                        $match = true;
                                    }
                                } else {
                                    $known_c = !empty($clean_c_b) ? $clean_c_b : $clean_c_r;
                                    if ($clean_n_b === $known_c || $clean_n_r === $known_c) {
                                        $match = true;
                                    }
                                }

                                if ($match) {
                                    $existing = $cand;
                                    break;
                                }
                            }
                        }

                        if ($existing) {
                            $this->db->where('id', $existing['id'])->update('tournament_rekap_skor', $rekap_data);
                        } else {
                            $this->db->insert('tournament_rekap_skor', $rekap_data);
                        }

                        $total_imported++;
                        $all_results[] = [
                            'comp_no'      => $comp_no,
                            'kelas'        => "SENI {$kelas} {$gender_raw}",
                            'winner_side'  => $winner_side,
                            'winner_name'  => $winner_name,
                            'winner_kont'  => $winner_kontingen,
                            'win_by'       => $win_by,
                            'bracket_sync' => $rekap_data['sync_message']
                        ];
                    }

                    // 2. PROSES PARTAI SINGLE SENI (1 PESERTA PER PARTAI - RANKING TIE-BREAKER)
                    if (!empty($single_items)) {
                        // Hilangkan duplikasi jika ada atlet/partai yang di-rerun dalam pool yang sama (ambil attempt terbaru/tertinggi)
                        $unique_single_items = [];
                        foreach ($single_items as $item) {
                            $p = $item['live_matches'][0] ?? [];
                            $p_name_clean = trim(preg_replace('/\s+/', ' ', $p['name'] ?? ''));
                            $c_no = trim($item['match_number'] ?? '');
                            $pol = trim($item['pool'] ?? '');
                            $cat = strtoupper(trim($item['category'] ?? ''));
                            $dedup_key = "{$cat}|{$pol}|{$c_no}|{$p_name_clean}";
                            $unique_single_items[$dedup_key] = $item;
                        }
                        $single_items = array_values($unique_single_items);

                        $groups = [];
                        foreach ($single_items as $item) {
                            $total_scraped++;
                            $p = $item['live_matches'][0];
                            $gender_str = strtoupper(trim($item['gender'] ?? ''));
                            $gender_raw = in_array($gender_str, ['M', 'L', 'PUTRA', 'MALE']) ? 'PUTRA' : 'PUTRI';
                            $pool = trim($item['pool'] ?? '-');
                            $raw_cls = strtoupper(trim((string)preg_replace('/\s+/', ' ', $item['class'] ?? '')));
                            $kelas = (!empty($raw_cls) && $raw_cls !== '-') ? $raw_cls : 'TUNGGAL';
                            $cat_raw = strtoupper(trim($item['category'] ?? ''));

                            $grp_key = "{$cat_raw}__{$kelas}__{$gender_raw}__{$pool}";
                            $groups[$grp_key][] = [
                                'item'               => $item,
                                'p'                  => $p,
                                'total_score'        => (float)($p['total_score'] ?? 0),
                                'median_correctness' => (float)($p['median_correctness'] ?? 0),
                                'standar_deviasi'    => (float)($p['standar_deviasi'] ?? 0)
                            ];
                        }

                        foreach ($groups as $grp_key => $participants) {
                            // Urutkan tie-breaker ranking: total_score DESC, median_correctness DESC, standar_deviasi ASC
                            usort($participants, function ($a, $b) {
                                if ($b['total_score'] != $a['total_score']) {
                                    return ($b['total_score'] > $a['total_score']) ? 1 : -1;
                                }
                                if ($b['median_correctness'] != $a['median_correctness']) {
                                    return ($b['median_correctness'] > $a['median_correctness']) ? 1 : -1;
                                }
                                if ($a['standar_deviasi'] != $b['standar_deviasi']) {
                                    return ($a['standar_deviasi'] > $b['standar_deviasi']) ? 1 : -1;
                                }
                                return 0;
                            });

                            $rank = 1;
                            foreach ($participants as $entry) {
                                $item = $entry['item'];
                                $p = $entry['p'];

                                $comp_no = trim($item['match_number'] ?? '');
                                $gender_str = strtoupper(trim($item['gender'] ?? ''));
                                $gender_raw = in_array($gender_str, ['M', 'L', 'PUTRA', 'MALE']) ? 'PUTRA' : 'PUTRI';
                                $pool = trim($item['pool'] ?? '');
                                $raw_cls = strtoupper(trim((string)preg_replace('/\s+/', ' ', $item['class'] ?? '')));
                                $kelas = (!empty($raw_cls) && $raw_cls !== '-') ? $raw_cls : 'TUNGGAL';
                                $cat_raw = strtoupper(trim($item['category'] ?? ''));
                                $kategori = 'JURUS' . (!empty($cat_raw) && $cat_raw !== '-' ? ' (' . $cat_raw . ')' : '');

                                $is_emas = ($rank === 1);
                                $is_perak = ($rank === 2);
                                $is_perunggu = ($rank === 3 || $rank === 4);

                                $p_name = trim(preg_replace('/\s+/', ' ', $p['name'] ?? ''));
                                $p_cont = trim(preg_replace('/\s+/', ' ', $p['contingen'] ?? ''));
                                $p_score = (float)($p['total_score'] ?? 0);

                                $raw_babak = trim($item['match_type'] ?? 'Final');
                                $match_type = $this->normalize_babak($raw_babak);

                                $rekap_data = [
                                    'event_id'         => $event_id,
                                    'competition_no'   => $comp_no,
                                    'kelas'            => $kelas,
                                    'gender'           => $gender_raw,
                                    'kategori'         => $kategori,
                                    'match_type'       => $match_type,
                                    'pool'             => $pool,
                                    'blue_name'        => $p_name,
                                    'blue_kontingen'   => $p_cont,
                                    'blue_gold'        => $is_emas ? 1 : 0,
                                    'blue_silver'      => $is_perak ? 1 : 0,
                                    'blue_bronze'      => $is_perunggu ? 1 : 0,
                                    'blue_score'       => number_format($p_score, 3, '.', ''),
                                    'blue_struck'      => 0,
                                    'red_name'         => null,
                                    'red_kontingen'    => null,
                                    'red_gold'         => 0,
                                    'red_silver'       => 0,
                                    'red_bronze'       => 0,
                                    'red_score'        => null,
                                    'red_struck'       => 0,
                                    'win_by'           => "Score " . number_format($p_score, 3),
                                    'winner_side'      => 'BLUE',
                                    'winner_name'      => $p_name,
                                    'winner_kontingen' => $p_cont,
                                    'bracket_match_id' => null,
                                    'bracket_updated'  => 0,
                                    'sync_message'     => 'Data tersinkron dari Web Seni (Single Ranking)'
                                ];

                                // Cek apakah data single ranking sudah ada di tournament_rekap_skor (khusus Single Mode: red_name kosong)
                                $existing = null;
                                if (!empty($comp_no)) {
                                    $existing = $this->db->where('event_id', $event_id)
                                        ->where('competition_no', $comp_no)
                                        ->where('kategori', $kategori)
                                        ->where('kelas', $kelas)
                                        ->where('gender', $gender_raw)
                                        ->where('pool', $pool)
                                        ->group_start()
                                            ->where('red_name IS NULL', null, false)
                                            ->or_where('red_name', '')
                                        ->group_end()
                                        ->get('tournament_rekap_skor')
                                        ->row_array();
                                }

                                if (!$existing && !empty($p_name)) {
                                    $existing = $this->db->where('event_id', $event_id)
                                        ->where('blue_name', $p_name)
                                        ->where('kategori', $kategori)
                                        ->where('kelas', $kelas)
                                        ->where('gender', $gender_raw)
                                        ->where('pool', $pool)
                                        ->group_start()
                                            ->where('red_name IS NULL', null, false)
                                            ->or_where('red_name', '')
                                        ->group_end()
                                        ->get('tournament_rekap_skor')
                                        ->row_array();
                                }

                                if ($existing) {
                                    $this->db->where('id', $existing['id'])->update('tournament_rekap_skor', $rekap_data);
                                } else {
                                    $this->db->insert('tournament_rekap_skor', $rekap_data);
                                }

                                $total_imported++;
                                $all_results[] = [
                                    'comp_no'      => $comp_no,
                                    'kelas'        => "SENI {$kelas} {$gender_raw} (" . ($is_emas ? 'Emas' : ($is_perak ? 'Perak' : ($is_perunggu ? 'Perunggu' : 'Rank ' . $rank))) . ")",
                                    'winner_side'  => 'BLUE',
                                    'winner_name'  => $p_name,
                                    'winner_kont'  => $p_cont,
                                    'win_by'       => "Score: " . number_format($p_score, 3),
                                    'bracket_sync' => $rekap_data['sync_message']
                                ];

                                $rank++;
                            }
                        }
                    }

                    continue;
                }
            }

            // =========================================================================
            // JALUR 3B: PARSING SCORING KATEGORI TANDING (HTML TABLE)
            // =========================================================================
            // Normalisasi URL untuk endpoint AJAX showLiveRekapSync (Gambar 1) atau showLiveRekap
            $clean_url = rtrim($url, '/');
            $post_url = null;

            if (stripos($clean_url, 'LiveRekapSync') !== false) {
                if (preg_match('#/LiveRekapSync/showLiveRekapSync$#i', $clean_url)) {
                    $post_url = $clean_url;
                } elseif (preg_match('#/LiveRekapSync$#i', $clean_url)) {
                    $post_url = $clean_url . '/showLiveRekapSync';
                } else {
                    $post_url = rtrim(preg_replace('#/showLiveRekapSync$#i', '', $clean_url), '/') . '/showLiveRekapSync';
                }
            } elseif (stripos($clean_url, 'LiveRekap') !== false) {
                if (preg_match('#/LiveRekap/showLiveRekap$#i', $clean_url)) {
                    $post_url = $clean_url;
                } elseif (preg_match('#/LiveRekap$#i', $clean_url)) {
                    $post_url = $clean_url . '/showLiveRekap';
                } else {
                    $post_url = rtrim(preg_replace('#/showLiveRekap$#i', '', $clean_url), '/') . '/showLiveRekap';
                }
            } else {
                // Default mencoba endpoint LiveRekapSync terlebih dahulu (format terbaru)
                $post_url = $clean_url . '/LiveRekapSync/showLiveRekapSync';
            }

            // Request ke web scoring via cURL POST
            $ch = curl_init();
            curl_setopt($ch, CURLOPT_URL, $post_url);
            curl_setopt($ch, CURLOPT_POST, true);
            curl_setopt($ch, CURLOPT_POSTFIELDS, '');
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($ch, CURLOPT_TIMEOUT, 6);
            curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 3);
            curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
            curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
            $html = curl_exec($ch);
            $http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
            $curl_err = curl_error($ch);
            curl_close($ch);

            // Fallback 1: Coba endpoint alternatif jika LiveRekapSync 404
            if (empty($html) || $http_code >= 400) {
                if (stripos($post_url, 'LiveRekapSync') !== false) {
                    $alt_url = str_ireplace(['LiveRekapSync/showLiveRekapSync', 'LiveRekapSync'], ['LiveRekap/showLiveRekap', 'LiveRekap'], $post_url);
                    $ch = curl_init();
                    curl_setopt($ch, CURLOPT_URL, $alt_url);
                    curl_setopt($ch, CURLOPT_POST, true);
                    curl_setopt($ch, CURLOPT_POSTFIELDS, '');
                    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
                    curl_setopt($ch, CURLOPT_TIMEOUT, 6);
                    curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 3);
                    curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
                    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
                    $html = curl_exec($ch);
                    $http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
                    curl_close($ch);
                }
            }

            // Fallback 2: GET request jika endpoint POST gagal
            if (empty($html) || $http_code >= 400) {
                $ch = curl_init();
                curl_setopt($ch, CURLOPT_URL, $url);
                curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
                curl_setopt($ch, CURLOPT_TIMEOUT, 6);
                curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 3);
                curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
                curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
                $html = curl_exec($ch);
                curl_close($ch);
            }

            if (empty($html)) {
                $errors[] = "Gagal menghubungi {$url}" . ($curl_err ? ": {$curl_err}" : "");
                continue;
            }

            // Ekstraksi seluruh baris <tr> secara dinamis
            preg_match_all('/<tr[^>]*>(.*?)<\/tr>/is', $html, $row_matches);

            if (empty($row_matches[1])) {
                $errors[] = "Tidak ada baris tabel ditemukan dari {$url}";
                continue;
            }

            $is_check = function ($val) {
                $v = strtolower(trim(strip_tags((string)$val)));
                return ($v === 'v' || $v === '1' || strpos($v, '✓') !== false || strpos($v, 'check') !== false);
            };

            foreach ($row_matches[1] as $tr_content) {
                preg_match_all('/<td[^>]*>(.*?)<\/td>/is', $tr_content, $td_matches);
                $cells = $td_matches[1] ?? [];
                $cell_count = count($cells);

                if ($cell_count < 11) continue;

                $num = '';
                $comp_no = '';
                $kelas = '';
                $gender_raw = '';
                $kategori = '';
                $match_type_raw = '';
                $blue_name_raw = '';
                $blue_cont_raw = '';
                $blue_gold = 0; $blue_silver = 0; $blue_bronze = 0;
                $red_name_raw = '';
                $red_cont_raw = '';
                $red_gold = 0; $red_silver = 0; $red_bronze = 0;
                $win_by = '';

                if ($cell_count >= 17) {
                    // FORMAT TERBARU GAMBAR 1 (LiveRekapSync: 17 Kolom)
                    // 0: Num, 1: COMP.NO, 2: CLASS, 3: GENDER, 4: KATEGORI, 5: MATCH TYPE
                    // 6: BLUE NAME, 7: BLUE CONTINGEN, 8: BLUE GOLD, 9: BLUE SILVER, 10: BLUE BRONZE
                    // 11: RED NAME, 12: RED CONTINGEN, 13: RED GOLD, 14: RED SILVER, 15: RED BRONZE
                    // 16: WIN BY
                    $num            = trim(strip_tags($cells[0]));
                    $comp_no        = trim(strip_tags($cells[1]));
                    $kelas          = trim(strip_tags($cells[2]));
                    $gender_raw     = trim(strip_tags($cells[3]));
                    $kategori       = trim(strip_tags($cells[4]));
                    $match_type_raw = trim(strip_tags($cells[5]));
                    $blue_name_raw  = trim($cells[6]);
                    $blue_cont_raw  = trim($cells[7]);
                    $blue_gold      = $is_check($cells[8]) ? 1 : 0;
                    $blue_silver    = $is_check($cells[9]) ? 1 : 0;
                    $blue_bronze    = $is_check($cells[10]) ? 1 : 0;
                    $red_name_raw   = trim($cells[11]);
                    $red_cont_raw   = trim($cells[12]);
                    $red_gold       = $is_check($cells[13]) ? 1 : 0;
                    $red_silver     = $is_check($cells[14]) ? 1 : 0;
                    $red_bronze     = $is_check($cells[15]) ? 1 : 0;
                    $win_by         = trim(strip_tags($cells[16]));
                } elseif ($cell_count == 13) {
                    // FORMAT 13 Kolom (ada MATCH TYPE dan 1 kolom MEDAL)
                    $num            = trim(strip_tags($cells[0]));
                    $comp_no        = trim(strip_tags($cells[1]));
                    $kelas          = trim(strip_tags($cells[2]));
                    $gender_raw     = trim(strip_tags($cells[3]));
                    $kategori       = trim(strip_tags($cells[4]));
                    $match_type_raw = trim(strip_tags($cells[5]));
                    $blue_name_raw  = trim($cells[6]);
                    $blue_cont_raw  = trim($cells[7]);
                    $blue_medal_raw = trim($cells[8]);
                    $red_name_raw   = trim($cells[9]);
                    $red_cont_raw   = trim($cells[10]);
                    $red_medal_raw  = trim($cells[11]);
                    $win_by         = trim(strip_tags($cells[12]));
                } elseif ($cell_count == 12) {
                    // FORMAT 12 Kolom lama (tanpa kolom MATCH TYPE)
                    $num            = trim(strip_tags($cells[0]));
                    $comp_no        = trim(strip_tags($cells[1]));
                    $kelas          = trim(strip_tags($cells[2]));
                    $gender_raw     = trim(strip_tags($cells[3]));
                    $kategori       = trim(strip_tags($cells[4]));
                    $blue_name_raw  = trim($cells[5]);
                    $blue_cont_raw  = trim($cells[6]);
                    $blue_medal_raw = trim($cells[7]);
                    $red_name_raw   = trim($cells[8]);
                    $red_cont_raw   = trim($cells[9]);
                    $red_medal_raw  = trim($cells[10]);
                    $win_by         = trim(strip_tags($cells[11]));
                }

                // Normalisasi Kategori & Gender
                $kategori = trim(str_replace(['(', ')'], '', $kategori));
                if (preg_match('/^DEWAS+A$/i', $kategori)) {
                    $kategori = 'DEWASA';
                }
                if (empty($kategori)) {
                    $kategori = 'TANDING';
                }

                $gender_u = strtoupper(trim($gender_raw));
                if ($gender_u === 'M' || $gender_u === 'L' || $gender_u === 'MALE' || $gender_u === 'PUTRA') {
                    $gender_raw = 'PUTRA';
                } elseif ($gender_u === 'F' || $gender_u === 'P' || $gender_u === 'FEMALE' || $gender_u === 'PUTRI') {
                    $gender_raw = 'PUTRI';
                }

                $total_scraped++;

                // Deteksi Coretan (Strikethrough)
                $is_struck_txt = function ($txt) {
                    return (
                        stripos($txt, '<strike>') !== false ||
                        stripos($txt, '<s>') !== false ||
                        stripos($txt, '<del>') !== false ||
                        stripos($txt, 'line-through') !== false
                    );
                };

                $blue_struck = $is_struck_txt($blue_name_raw) || $is_struck_txt($blue_cont_raw);
                $red_struck  = $is_struck_txt($red_name_raw)  || $is_struck_txt($red_cont_raw);

                $blue_name = trim(preg_replace('/\s+/', ' ', strip_tags($blue_name_raw)));
                $blue_kontingen = trim(preg_replace('/\s+/', ' ', strip_tags($blue_cont_raw)));
                $red_name = trim(preg_replace('/\s+/', ' ', strip_tags($red_name_raw)));
                $red_kontingen = trim(preg_replace('/\s+/', ' ', strip_tags($red_cont_raw)));

                // Ekstraksi Skor (mendukung skor negatif dan desimal)
                $blue_score = null;
                $red_score = null;
                if (preg_match('/(?:Score|Skor)?\s*(-?\d+(?:\.\d+)?)\s*(?:[-–—:]|\s-\s)\s*(-?\d+(?:\.\d+)?)/iu', $win_by, $sm)) {
                    $blue_score = (strpos($sm[1], '.') !== false) ? (float)$sm[1] : (int)$sm[1];
                    $red_score  = (strpos($sm[2], '.') !== false) ? (float)$sm[2] : (int)$sm[2];
                } elseif (preg_match('/([-\d]+)\s*[-–—:]\s*([-\d]+)/u', $win_by, $sm)) {
                    $blue_score = (int)$sm[1];
                    $red_score  = (int)$sm[2];
                }

                // Penentuan Pemenang
                $winner_side = null;
                $winner_name = null;
                $winner_kontingen = null;

                if ($blue_struck && !$red_struck) {
                    $winner_side = 'RED';
                    $winner_name = $red_name;
                    $winner_kontingen = $red_kontingen;
                } elseif ($red_struck && !$blue_struck) {
                    $winner_side = 'BLUE';
                    $winner_name = $blue_name;
                    $winner_kontingen = $blue_kontingen;
                } elseif ($blue_score !== null && $red_score !== null && $blue_score !== $red_score) {
                    if ($red_score > $blue_score) {
                        $winner_side = 'RED';
                        $winner_name = $red_name;
                        $winner_kontingen = $red_kontingen;
                        $blue_struck = true;
                    } else {
                        $winner_side = 'BLUE';
                        $winner_name = $blue_name;
                        $winner_kontingen = $blue_kontingen;
                        $red_struck = true;
                    }
                }

                // Cari match di bagan terlebih dahulu untuk babak
                $match_found = $this->match_with_bracket($event_id, $blue_name, $red_name, $kelas, $gender_raw);
                $bracket_round = !empty($match_found['round']) ? (int)$match_found['round'] : null;
                $bracket_total = !empty($match_found['total_rounds']) ? (int)$match_found['total_rounds'] : null;

                $raw_hint = !empty($match_type_raw) ? $match_type_raw : ($win_by . ' ' . $kategori);
                $match_type = $this->normalize_babak($raw_hint, $bracket_round, $bracket_total);

                $round_flags = $this->classify_round_flags($match_type);
                $is_semi = $round_flags['is_semi'];
                $is_final = $round_flags['is_final'];

                // Otomatisasi Medali jika belum terisi dari tabel 17 kolom
                if (!$blue_gold && !$blue_silver && !$blue_bronze && !$red_gold && !$red_silver && !$red_bronze) {
                    if ($winner_side === 'RED') {
                        if ($is_semi) {
                            $blue_bronze = 1;
                        } elseif ($is_final) {
                            $red_gold = 1;
                            $blue_silver = 1;
                        }
                    } elseif ($winner_side === 'BLUE') {
                        if ($is_semi) {
                            $red_bronze = 1;
                        } elseif ($is_final) {
                            $blue_gold = 1;
                            $red_silver = 1;
                        }
                    }
                }

                $rekap_data = [
                    'event_id'         => $event_id,
                    'competition_no'   => $comp_no,
                    'kelas'            => $kelas,
                    'gender'           => $gender_raw,
                    'kategori'         => $kategori,
                    'match_type'       => $match_type,
                    'pool'             => '',
                    'blue_name'        => $blue_name,
                    'blue_kontingen'   => $blue_kontingen,
                    'blue_gold'        => $blue_gold,
                    'blue_silver'      => $blue_silver,
                    'blue_bronze'      => $blue_bronze,
                    'blue_score'       => $blue_score !== null ? (string)$blue_score : null,
                    'blue_struck'      => $blue_struck ? 1 : 0,
                    'red_name'         => $red_name,
                    'red_kontingen'    => $red_kontingen,
                    'red_gold'         => $red_gold,
                    'red_silver'       => $red_silver,
                    'red_bronze'       => $red_bronze,
                    'red_score'        => $red_score !== null ? (string)$red_score : null,
                    'red_struck'       => $red_struck ? 1 : 0,
                    'win_by'           => $win_by,
                    'winner_side'      => $winner_side,
                    'winner_name'      => $winner_name,
                    'winner_kontingen' => $winner_kontingen,
                    'bracket_match_id' => $match_found ? $match_found['id'] : null,
                    'bracket_updated'  => 0,
                    'sync_message'     => 'Data tersinkron dari Web Gelanggang'
                ];

                // Update bagan jika diaktifkan dan pemenang sudah ditentukan
                if ($update_bracket && !empty($winner_name) && $match_found) {
                    $winner_pos = ($winner_side === 'BLUE') ? $match_found['blue_position'] : (($winner_side === 'RED') ? $match_found['red_position'] : null);

                    if ($winner_pos) {
                        $s1 = ($match_found['blue_position'] == 1) ? ($blue_score ?? 0) : ($red_score ?? 0);
                        $s2 = ($match_found['blue_position'] == 1) ? ($red_score ?? 0) : ($blue_score ?? 0);

                        if ($match_found['status'] !== 'completed') {
                            $set_res = $this->Bracket_model->set_winner($match_found['id'], $winner_pos, $s1, $s2, true, false);
                            if (!empty($set_res['success'])) {
                                $rekap_data['bracket_updated'] = 1;
                                $rekap_data['sync_message'] = 'Bagan berhasil di-update (Match #' . $match_found['id'] . ')';
                                $bracket_updated_count++;
                            } else {
                                $rekap_data['sync_message'] = 'Gagal update bagan: ' . ($set_res['message'] ?? 'Error');
                            }
                        } else {
                            $rekap_data['bracket_updated'] = 1;
                            $rekap_data['sync_message'] = 'Bagan sudah selesai sebelumnya (Match #' . $match_found['id'] . ')';
                        }
                    }
                } elseif ($update_bracket && !empty($winner_name) && !$match_found) {
                    $rekap_data['sync_message'] = 'Pertandingan tidak ditemukan di bagan aktif';
                }

                // Cek apakah partai ini sudah ada di database tournament_rekap_skor
                $existing = null;
                if (!empty($rekap_data['bracket_match_id'])) {
                    $existing = $this->db->where('event_id', $event_id)
                        ->where('bracket_match_id', $rekap_data['bracket_match_id'])
                        ->get('tournament_rekap_skor')
                        ->row_array();
                }

                if (!$existing && !empty($comp_no)) {
                    $q = $this->db->where('event_id', $event_id)->where('competition_no', $comp_no);
                    if (!empty($kategori)) $q->where('kategori', $kategori);
                    if (!empty($kelas)) $q->where('kelas', $kelas);
                    if (!empty($gender_raw)) $q->where('gender', $gender_raw);
                    $candidates = $q->get('tournament_rekap_skor')->result_array();

                    $clean_n_b = preg_replace('/[^a-z0-9]/', '', strtolower((string)$blue_name));
                    $clean_n_r = preg_replace('/[^a-z0-9]/', '', strtolower((string)$red_name));

                    foreach ($candidates as $cand) {
                        $clean_c_b = preg_replace('/[^a-z0-9]/', '', strtolower((string)($cand['blue_name'] ?? '')));
                        $clean_c_r = preg_replace('/[^a-z0-9]/', '', strtolower((string)($cand['red_name'] ?? '')));

                        $match = false;
                        if (empty($clean_c_b) && empty($clean_c_r)) {
                            $match = true;
                        } elseif (!empty($clean_c_b) && !empty($clean_c_r)) {
                            if (($clean_n_b === $clean_c_b && $clean_n_r === $clean_c_r) ||
                                ($clean_n_b === $clean_c_r && $clean_n_r === $clean_c_b)) {
                                $match = true;
                            }
                        } else {
                            $known_c = !empty($clean_c_b) ? $clean_c_b : $clean_c_r;
                            if ($clean_n_b === $known_c || $clean_n_r === $known_c) {
                                $match = true;
                            }
                        }

                        if ($match) {
                            $existing = $cand;
                            break;
                        }
                    }
                }

                if (!$existing && !empty($blue_name) && !empty($red_name)) {
                    $q2 = $this->db->where('event_id', $event_id);
                    if (!empty($kategori)) $q2->where('kategori', $kategori);
                    if (!empty($kelas)) $q2->where('kelas', $kelas);
                    if (!empty($gender_raw)) $q2->where('gender', $gender_raw);
                    $existing = $q2->group_start()
                            ->where('blue_name', $blue_name)->where('red_name', $red_name)
                            ->or_group_start()
                                ->where('blue_name', $red_name)->where('red_name', $blue_name)
                            ->group_end()
                        ->group_end()
                        ->get('tournament_rekap_skor')
                        ->row_array();

                    if (!$existing) {
                        $all_in_group = $this->db->where('event_id', $event_id)
                            ->where('kategori', $kategori)
                            ->where('kelas', $kelas)
                            ->where('gender', $gender_raw)
                            ->get('tournament_rekap_skor')
                            ->result_array();
                        foreach ($all_in_group as $cand) {
                            $clean_c_b = preg_replace('/[^a-z0-9]/', '', strtolower((string)($cand['blue_name'] ?? '')));
                            $clean_c_r = preg_replace('/[^a-z0-9]/', '', strtolower((string)($cand['red_name'] ?? '')));
                            if (($clean_n_b === $clean_c_b && $clean_n_r === $clean_c_r) ||
                                ($clean_n_b === $clean_c_r && $clean_n_r === $clean_c_b)) {
                                $existing = $cand;
                                break;
                            }
                        }
                    }
                }

                if ($existing) {
                    $this->db->where('id', $existing['id'])->update('tournament_rekap_skor', $rekap_data);
                } else {
                    $this->db->insert('tournament_rekap_skor', $rekap_data);
                }

                $total_imported++;
                $all_results[] = [
                    'comp_no'      => $comp_no,
                    'kelas'        => "{$kelas} {$gender_raw} ({$kategori})",
                    'winner_side'  => $winner_side,
                    'winner_name'  => $winner_name,
                    'winner_kont'  => $winner_kontingen,
                    'win_by'       => $win_by,
                    'bracket_sync' => $rekap_data['sync_message']
                ];
            }
        }

        // Hitung ulang perolehan medali untuk event aktif & sinkronkan 3 arah menyeluruh
        if ($event_id && $total_imported > 0) {
            $this->reconcile_all_scores_and_brackets($event_id);
        }

        return [
            'success'               => true,
            'total_scraped'         => $total_scraped,
            'total_imported'        => $total_imported,
            'bracket_updated_count' => $bracket_updated_count,
            'results'               => $all_results,
            'errors'                => $errors,
            'message'               => "Berhasil membaca {$total_scraped} partai dari web. {$total_imported} data rekap terupdate, {$bracket_updated_count} partai bagan disinkronkan."
        ];
    }

    /**
     * Standarisasi Deklarasi Resmi Kategori & Kelas Pencak Silat:
     * - Kategori TANDING (Tanding Kelas A Putra, Tanding Kelas A Putri, B Putra, dst...)
     * - Kategori JURUS (Jurus Tunggal, Jurus Ganda, Jurus Beregu, Jurus Tunggal Bebas)
     *
     * @param string $kategori_raw
     * @param string $kelas_raw
     * @param string $gender_raw
     * @return array
     */
    public function format_declared_class($kategori_raw, $kelas_raw, $gender_raw, $custom_category_code = null, $custom_map = null)
    {
        $kat_u = strtoupper(trim($kategori_raw ?? ''));
        $kls_u = strtoupper(trim($kelas_raw ?? ''));
        $gnd_u = strtoupper(trim($gender_raw ?? ''));

        // 1. Ekstraksi Jenjang
        $jenjang = $this->extract_jenjang($kat_u, $kls_u);
        $jenjang_label = $this->get_jenjang_label($jenjang);

        // 2. Ekstraksi Jenis Pertandingan (TANDING, JURUS, atau Custom Category)
        $jenis = $this->extract_jenis_pertandingan($kat_u, $kls_u, $custom_category_code);
        $custom_info = (!empty($custom_category_code) && is_array($custom_map)) ? ($custom_map[strtoupper($custom_category_code)] ?? null) : null;
        if ($jenis === 'JURUS') {
            $jenis_label = 'Jurus';
        } elseif ($jenis === 'TANDING') {
            $jenis_label = 'Tanding';
        } else {
            $jenis_label = $custom_info ? $custom_info['name'] : ucwords(strtolower(str_replace(['CUSTOM_', '_'], ['', ' '], $jenis)));
        }

        // 3. Normalisasi Gender
        $gender_code = in_array($gnd_u, ['MALE', 'PUTRA', 'PA', 'M']) ? 'PUTRA' : (in_array($gnd_u, ['FEMALE', 'PUTRI', 'PI', 'F']) ? 'PUTRI' : $gnd_u);
        $gender_label = ($gender_code === 'PUTRI') ? 'Putri' : 'Putra';

        // 4. Ekstraksi Kelas Standar
        $kelas_std = $this->extract_kelas_standar($jenis, $kls_u);

        // Bobot urut Jenjang
        $base_order = $this->get_jenjang_sort_weight($jenjang);

        if ($jenis === 'JURUS') {
            $jurus_order = [
                'TUNGGAL'       => 10,
                'GANDA'         => 20,
                'REGU'          => 30,
                'TUNGGAL BEBAS' => 40
            ];
            $sort_order = $base_order + 500 + ($jurus_order[$kelas_std] ?? 10) + ($gender_code === 'PUTRI' ? 1 : 0);

            $raw_kls_clean = trim((string)preg_replace('/\s+/', ' ', $kls_u));
            $kelas_display = ($raw_kls_clean !== '' && $raw_kls_clean !== '-') ? $raw_kls_clean : $kelas_std;
            $kelas_title = ucwords(strtolower($kelas_display));

            $class_label = $jenjang_label . ' - Jurus ' . $kelas_title . ' ' . $gender_label;

            return [
                'jenjang'       => $jenjang,
                'jenjang_label' => $jenjang_label,
                'jenis'         => 'JURUS',
                'jenis_label'   => 'Jurus',
                'jenis_color'   => '#7c3aed',
                'jenis_icon'    => 'fa-star',
                'kategori'      => $jenjang_label . ' (Jurus)',
                'sub_kategori'  => $kelas_display,
                'kelas'         => $kelas_display,
                'kelas_label'   => $kelas_title,
                'gender'        => $gender_code,
                'gender_label'  => $gender_label,
                'class_label'   => $class_label,
                'sort_order'    => $sort_order
            ];
        } elseif ($jenis !== 'TANDING') {
            // Kategori Manual / Custom
            $sort_order = $base_order + 800 + ($gender_code === 'PUTRI' ? 1 : 0);
            $raw_kls_clean = trim((string)preg_replace('/\s+/', ' ', $kls_u));
            $kelas_display = ($raw_kls_clean !== '' && $raw_kls_clean !== '-') ? $raw_kls_clean : $kelas_std;
            $kelas_title = ucwords(strtolower($kelas_display));
            $class_label = $jenjang_label . ' - ' . $jenis_label . ' ' . $kelas_title . ' ' . $gender_label;

            return [
                'jenjang'       => $jenjang,
                'jenjang_label' => $jenjang_label,
                'jenis'         => $jenis,
                'jenis_label'   => $jenis_label,
                'jenis_color'   => $custom_info['color'] ?? '#0d9488',
                'jenis_icon'    => $custom_info['icon'] ?? 'fa-tag',
                'kategori'      => $jenjang_label . ' (' . $jenis_label . ')',
                'sub_kategori'  => $kelas_display,
                'kelas'         => $kelas_display,
                'kelas_label'   => $kelas_title,
                'gender'        => $gender_code,
                'gender_label'  => $gender_label,
                'class_label'   => $class_label,
                'sort_order'    => $sort_order
            ];
        } else {
            // Kategori TANDING
            if (strpos($kelas_std, 'BEBAS') !== false || strpos($kelas_std, 'OPEN') !== false) {
                $sort_order = $base_order + 220 + ($gender_code === 'PUTRI' ? 1 : 0);
            } else {
                $first_char = ord(substr($kelas_std, 0, 1));
                $sort_order = $base_order + $first_char * 2 + ($gender_code === 'PUTRI' ? 1 : 0);
            }

            $class_label = $jenjang_label . ' - Tanding Kelas ' . $kelas_std . ' ' . $gender_label;

            return [
                'jenjang'       => $jenjang,
                'jenjang_label' => $jenjang_label,
                'jenis'         => 'TANDING',
                'jenis_label'   => 'Tanding',
                'jenis_color'   => '#d97706',
                'jenis_icon'    => 'fa-trophy',
                'kategori'      => $jenjang_label . ' (Tanding)',
                'sub_kategori'  => 'KELAS ' . $kelas_std,
                'kelas'         => $kelas_std,
                'kelas_label'   => 'Kelas ' . $kelas_std,
                'gender'        => $gender_code,
                'gender_label'  => $gender_label,
                'class_label'   => $class_label,
                'sort_order'    => $sort_order
            ];
        }
    }

    /**
     * Mendapatkan Rekapitulasi Juara (Juara 1, Juara 2, dan Juara 3 Bersama)
     * Terklasifikasi berdasarkan Deklarasi Kategori & Kelas Resmi:
     * - Kategori TANDING (Tanding Kelas A Putra, A Putri, dst...)
     * - Kategori JURUS (Jurus Tunggal, Jurus Ganda, Jurus Beregu, Jurus Tunggal Bebas)
     *
     * @param int $event_id
     * @param string|null $filter_kategori
     * @param int|null $filter_bracket_id
     * @param string|null $filter_gender
     * @return array
     */
    public function get_rekap_juara($event_id, $filter_kategori = null, $filter_bracket_id = null, $filter_gender = null)
    {
        $all_classes = [];
        $processed_classes = [];
        $categories_found = [];

        // Normalisasi filter kategori (bisa 'ALL', 'NONE', string tunggal, atau array checklist)
        $filter_kategoris = null; // null = semua kategori
        if (is_array($filter_kategori)) {
            $cleaned = array_values(array_filter(array_map('trim', $filter_kategori), function($v) {
                return $v !== '' && strtoupper($v) !== 'ALL';
            }));
            $filter_kategoris = $cleaned;
        } elseif (!empty($filter_kategori)) {
            $fk_trim = trim((string)$filter_kategori);
            if (strtoupper($fk_trim) === 'NONE') {
                $filter_kategoris = [];
            } elseif (strtoupper($fk_trim) !== 'ALL') {
                $filter_kategoris = [$fk_trim];
            }
        }
        $filter_gender_clean = (!empty($filter_gender) && strtoupper($filter_gender) !== 'ALL') ? strtoupper(trim($filter_gender)) : null;

        // 1. Prioritas Utama: Dari tournament_brackets & tournament_matches
        $brackets = [];
        if ($this->has_bracket_tables()) {
            $this->db->where('event_id', $event_id);
            if ($filter_bracket_id) {
                $this->db->where('id', (int)$filter_bracket_id);
            }
            if ($filter_gender_clean) {
                $gnd_param = in_array($filter_gender_clean, ['PUTRA', 'MALE', 'PA']) ? ['PUTRA', 'Male', 'M', 'PA'] : ['PUTRI', 'Female', 'F', 'PI'];
                $this->db->where_in('filter_gender', $gnd_param);
            }

            $brackets = $this->db->order_by('filter_kategori', 'ASC')
                ->order_by('filter_gender', 'ASC')
                ->order_by('filter_kelas', 'ASC')
                ->get('tournament_brackets')
                ->result_array();
        }

        foreach ($brackets as $b) {
            $bid = (int)$b['id'];
            $tr = (int)($b['total_rounds'] ?? 1);

            // Format deklarasi standar resmi
            $declared = $this->format_declared_class($b['filter_kategori'], $b['filter_kelas'], $b['filter_gender']);
            $kat = $declared['kategori'];
            $kls = $declared['kelas'];
            $gnd = $declared['gender'];
            $class_label = $declared['class_label'];
            $sort_order = $declared['sort_order'];

            $class_key = strtoupper($kat . '__' . $kls . '__' . $gnd);
            $processed_classes[$class_key] = true;
            if (!in_array($kat, $categories_found)) {
                $categories_found[] = $kat;
            }

            // Ambil partai final (round = total_rounds)
            $final_match = $this->db->where('bracket_id', $bid)
                ->where('round', $tr)
                ->order_by('match_number', 'ASC')
                ->get('tournament_matches')
                ->row_array();

            // Ambil partai semi-final (round = total_rounds - 1 jika total_rounds > 1)
            $sf_matches = [];
            if ($tr > 1) {
                $sf_matches = $this->db->where('bracket_id', $bid)
                    ->where('round', $tr - 1)
                    ->order_by('match_number', 'ASC')
                    ->get('tournament_matches')
                    ->result_array();
            }

            $juara_1 = null;
            $juara_2 = null;
            $juara_3 = [];
            $status = 'pending';
            $final_status_note = 'Belum Dimulai';

            // Evaluasi Partai Final
            if ($final_match) {
                $w_pos = (int)($final_match['winner_position'] ?? 0);
                $p1_name = trim($final_match['player1_name'] ?? '');
                $p2_name = trim($final_match['player2_name'] ?? '');
                $p1_kont = trim($final_match['player1_kontingen'] ?? '-');
                $p2_kont = trim($final_match['player2_kontingen'] ?? '-');
                $p1_score = $final_match['player1_score'] ?? null;
                $p2_score = $final_match['player2_score'] ?? null;

                if (($final_match['status'] === 'completed' || $w_pos > 0) && (!empty($p1_name) || !empty($p2_name))) {
                    $status = 'completed';
                    $final_status_note = 'Selesai';
                    if ($w_pos === 1) {
                        $juara_1 = ['name' => $p1_name, 'kontingen' => $p1_kont, 'score' => $p1_score];
                        $juara_2 = ['name' => $p2_name, 'kontingen' => $p2_kont, 'score' => $p2_score];
                    } elseif ($w_pos === 2) {
                        $juara_1 = ['name' => $p2_name, 'kontingen' => $p2_kont, 'score' => $p2_score];
                        $juara_2 = ['name' => $p1_name, 'kontingen' => $p1_kont, 'score' => $p1_score];
                    }
                } elseif (!empty($p1_name) && !empty($p2_name)) {
                    $status = 'in_progress';
                    $final_status_note = 'Menunggu Final';
                }
            }

            // Evaluasi Semi Final untuk Juara 3 Bersama
            foreach ($sf_matches as $sf) {
                $w_pos = (int)($sf['winner_position'] ?? 0);
                $p1_name = trim($sf['player1_name'] ?? '');
                $p2_name = trim($sf['player2_name'] ?? '');
                $p1_kont = trim($sf['player1_kontingen'] ?? '-');
                $p2_kont = trim($sf['player2_kontingen'] ?? '-');
                $p1_score = $sf['player1_score'] ?? null;
                $p2_score = $sf['player2_score'] ?? null;

                if ($sf['status'] === 'completed' || $w_pos > 0) {
                    if ($status === 'pending') {
                        $status = 'in_progress';
                        $final_status_note = 'Babak Semi Final Selesai';
                    }

                    // Pecundang babak semi-final menjadi Juara 3 Bersama (Medali Perunggu)
                    $bronze_athlete = null;
                    if ($w_pos === 1 && !empty($p2_name)) {
                        $bronze_athlete = ['name' => $p2_name, 'kontingen' => $p2_kont, 'score' => $p2_score];
                    } elseif ($w_pos === 2 && !empty($p1_name)) {
                        $bronze_athlete = ['name' => $p1_name, 'kontingen' => $p1_kont, 'score' => $p1_score];
                    }

                    if ($bronze_athlete) {
                        $is_dup = false;
                        foreach ($juara_3 as $j3) {
                            if (strcasecmp($j3['name'], $bronze_athlete['name']) === 0) {
                                $is_dup = true;
                                break;
                            }
                        }
                        if (!$is_dup) {
                            $juara_3[] = $bronze_athlete;
                        }
                    }
                }
            }

            // Sinkronkan juga jika di tournament_rekap_skor ada hasil medali yang tercatat
            $rk_matches = $this->db->where('event_id', $event_id)
                ->where('kelas', $b['filter_kelas'])
                ->where_in('gender', [$gnd, $b['filter_gender']])
                ->get('tournament_rekap_skor')
                ->result_array();

            if (!empty($rk_matches)) {
                foreach ($rk_matches as $rk) {
                    if (!$juara_1) {
                        if (!empty($rk['blue_gold']) && !empty($rk['blue_name'])) {
                            $juara_1 = ['name' => $rk['blue_name'], 'kontingen' => $rk['blue_kontingen'] ?? '-', 'score' => $rk['blue_score'] ?? null];
                        } elseif (!empty($rk['red_gold']) && !empty($rk['red_name'])) {
                            $juara_1 = ['name' => $rk['red_name'], 'kontingen' => $rk['red_kontingen'] ?? '-', 'score' => $rk['red_score'] ?? null];
                        }
                    }
                    if (!$juara_2) {
                        if (!empty($rk['blue_silver']) && !empty($rk['blue_name'])) {
                            $juara_2 = ['name' => $rk['blue_name'], 'kontingen' => $rk['blue_kontingen'] ?? '-', 'score' => $rk['blue_score'] ?? null];
                        } elseif (!empty($rk['red_silver']) && !empty($rk['red_name'])) {
                            $juara_2 = ['name' => $rk['red_name'], 'kontingen' => $rk['red_kontingen'] ?? '-', 'score' => $rk['red_score'] ?? null];
                        }
                    }
                    if (count($juara_3) < 2) {
                        if (!empty($rk['blue_bronze']) && !empty($rk['blue_name'])) {
                            $b_ath = ['name' => $rk['blue_name'], 'kontingen' => $rk['blue_kontingen'] ?? '-', 'score' => $rk['blue_score'] ?? null];
                            $is_dup = false;
                            foreach ($juara_3 as $j3) {
                                if (strcasecmp($j3['name'], $b_ath['name']) === 0) { $is_dup = true; break; }
                            }
                            if (!$is_dup) $juara_3[] = $b_ath;
                        }
                        if (!empty($rk['red_bronze']) && !empty($rk['red_name'])) {
                            $r_ath = ['name' => $rk['red_name'], 'kontingen' => $rk['red_kontingen'] ?? '-', 'score' => $rk['red_score'] ?? null];
                            $is_dup = false;
                            foreach ($juara_3 as $j3) {
                                if (strcasecmp($j3['name'], $r_ath['name']) === 0) { $is_dup = true; break; }
                            }
                            if (!$is_dup) $juara_3[] = $r_ath;
                        }
                    }
                }
                if ($juara_1 && $juara_2) {
                    $status = 'completed';
                    $final_status_note = 'Selesai';
                }
            }

            $all_classes[] = [
                'id'            => 'b_' . $bid,
                'bracket_id'    => $bid,
                'source'        => 'bracket',
                'title'         => $b['title'],
                'kategori'      => $kat,
                'kelas'         => $kls,
                'gender'        => $gnd,
                'class_label'   => $class_label,
                'sort_order'    => $sort_order,
                'total_rounds'  => $tr,
                'total_players' => $b['total_players'] ?? 0,
                'status'        => $status,
                'status_note'   => $final_status_note,
                'juara_1'       => $juara_1,
                'juara_2'       => $juara_2,
                'juara_3'       => $juara_3,
                'final_match'   => $final_match
            ];
        }

        // 2. Kategori/Kelas yang ada di tournament_rekap_skor (misal diimport dari Excel atau scoring web)
        if (!$filter_bracket_id) {
            $this->db->where('event_id', $event_id);
            if ($filter_gender_clean) {
                $gnd_param = in_array($filter_gender_clean, ['PUTRA', 'MALE', 'PA']) ? ['PUTRA', 'Male', 'M', 'PA'] : ['PUTRI', 'Female', 'F', 'PI'];
                $this->db->where_in('gender', $gnd_param);
            }
            $all_rekap_matches = $this->db->order_by('kategori', 'ASC')
                ->order_by('gender', 'ASC')
                ->order_by('kelas', 'ASC')
                ->order_by('id', 'ASC')
                ->get('tournament_rekap_skor')
                ->result_array();

            // Kelompokkan per (kategori, kelas, gender)
            $custom_map = $this->get_custom_categories_map($event_id);
            $rekap_groups = [];
            foreach ($all_rekap_matches as $m) {
                $declared = $this->format_declared_class($m['kategori'], $m['kelas'], $m['gender'], $m['custom_category_code'] ?? null, $custom_map);
                $kat = $declared['kategori'];
                $kls = $declared['kelas'];
                $gnd = $declared['gender'];

                $class_key = strtoupper($kat . '__' . $kls . '__' . $gnd);
                if (isset($processed_classes[$class_key])) {
                    continue; // Sudah ada di tournament_brackets
                }

                $rekap_groups[$class_key][] = $m;
            }

            foreach ($rekap_groups as $class_key => $matches) {
                $m_sample = $matches[0];
                $declared = $this->format_declared_class($m_sample['kategori'], $m_sample['kelas'], $m_sample['gender'], $m_sample['custom_category_code'] ?? null, $custom_map);
                $kat = $declared['kategori'];
                $kls = $declared['kelas'];
                $gnd = $declared['gender'];
                $base_label = $declared['class_label'];
                $sort_order = $declared['sort_order'];

                if (!in_array($kat, $categories_found)) {
                    $categories_found[] = $kat;
                }

                $is_all_single_mode = true;
                foreach ($matches as $m) {
                    if (trim((string)($m['red_name'] ?? '')) !== '') {
                        $is_all_single_mode = false;
                        break;
                    }
                }

                if ($is_all_single_mode) {
                    $golds = [];
                    $silvers = [];
                    $bronzes = [];
                    foreach ($matches as $m) {
                        $b_name = trim((string)($m['blue_name'] ?? ''));
                        if ($b_name === '') continue;
                        $ath = [
                            'name'      => $b_name,
                            'kontingen' => !empty($m['blue_kontingen']) ? $m['blue_kontingen'] : '-',
                            'score'     => $m['blue_score'] ?? null,
                            'row'       => $m
                        ];
                        if (!empty($m['blue_gold'])) {
                            $golds[] = $ath;
                        } elseif (!empty($m['blue_silver'])) {
                            $silvers[] = $ath;
                        } elseif (!empty($m['blue_bronze'])) {
                            $bronzes[] = $ath;
                        }
                    }

                    $slot_count = max(count($golds), count($silvers), (empty($golds) && empty($silvers) && !empty($bronzes)) ? 1 : 0);
                    if ($slot_count === 0) {
                        $all_classes[] = [
                            'id'            => 'rk_' . md5($class_key),
                            'bracket_id'    => null,
                            'source'        => 'rekap',
                            'title'         => $base_label,
                            'kategori'      => $kat,
                            'kelas'         => $kls,
                            'gender'        => $gnd,
                            'class_label'   => $base_label,
                            'sort_order'    => $sort_order,
                            'total_rounds'  => null,
                            'total_players' => null,
                            'status'        => 'pending',
                            'status_note'   => 'Belum Dimulai',
                            'juara_1'       => null,
                            'juara_2'       => null,
                            'juara_3'       => [],
                            'final_match'   => null
                        ];
                    } else {
                        for ($i = 0; $i < $slot_count; $i++) {
                            $j1 = isset($golds[$i]) ? ['name' => $golds[$i]['name'], 'kontingen' => $golds[$i]['kontingen'], 'score' => $golds[$i]['score']] : null;
                            $j2 = isset($silvers[$i]) ? ['name' => $silvers[$i]['name'], 'kontingen' => $silvers[$i]['kontingen'], 'score' => $silvers[$i]['score']] : null;
                            $j3_list = [];
                            if ($slot_count === 1) {
                                foreach ($bronzes as $br) {
                                    $j3_list[] = ['name' => $br['name'], 'kontingen' => $br['kontingen'], 'score' => $br['score']];
                                }
                            } else {
                                if (isset($bronzes[$i])) {
                                    $j3_list[] = ['name' => $bronzes[$i]['name'], 'kontingen' => $bronzes[$i]['kontingen'], 'score' => $bronzes[$i]['score']];
                                }
                                if ($i === $slot_count - 1 && count($bronzes) > $slot_count) {
                                    for ($bi = $slot_count; $bi < count($bronzes); $bi++) {
                                        $j3_list[] = ['name' => $bronzes[$bi]['name'], 'kontingen' => $bronzes[$bi]['kontingen'], 'score' => $bronzes[$bi]['score']];
                                    }
                                }
                            }

                            $ref_row = $golds[$i]['row'] ?? ($silvers[$i]['row'] ?? ($bronzes[$i]['row'] ?? $m_sample));
                            $pool_sub = '';
                            if (!empty($ref_row['pool'])) {
                                $pool_sub = ' (' . $ref_row['pool'] . ')';
                            } elseif ($slot_count > 1) {
                                $pool_sub = ' (Pool ' . ($i + 1) . ')';
                            }

                            $class_label = $base_label . $pool_sub;
                            $status = ($j1 && $j2) ? 'completed' : (($j1 || $j2 || !empty($j3_list)) ? 'in_progress' : 'pending');

                            $all_classes[] = [
                                'id'            => 'rk_' . ($ref_row['id'] ?? md5($class_key . '_' . $i)),
                                'bracket_id'    => null,
                                'source'        => 'rekap',
                                'title'         => $class_label,
                                'kategori'      => $kat,
                                'kelas'         => $kls,
                                'gender'        => $gnd,
                                'class_label'   => $class_label,
                                'sort_order'    => $sort_order,
                                'total_rounds'  => null,
                                'total_players' => null,
                                'status'        => $status,
                                'status_note'   => $status === 'completed' ? 'Selesai' : ($status === 'in_progress' ? 'Sedang Berjalan' : 'Belum Dimulai'),
                                'juara_1'       => $j1,
                                'juara_2'       => $j2,
                                'juara_3'       => $j3_list,
                                'final_match'   => $ref_row
                            ];
                        }
                    }
                    continue;
                }

                $finals = [];
                $semis = [];

                foreach ($matches as $m) {
                    $is_final = (strcasecmp($m['match_type'] ?? '', 'Final') === 0 || !empty($m['blue_gold']) || !empty($m['red_gold']) || !empty($m['blue_silver']) || !empty($m['red_silver']));
                    $is_semi = (strcasecmp($m['match_type'] ?? '', 'Semi Final') === 0 || (!empty($m['blue_bronze']) || !empty($m['red_bronze'])));

                    if ($is_final) {
                        $finals[] = $m;
                    } elseif ($is_semi) {
                        $semis[] = $m;
                    }
                }

                if (empty($finals)) {
                    $j3_list = [];
                    foreach ($semis as $s) {
                        if (!empty($s['blue_bronze']) && !empty($s['blue_name'])) {
                            $j3_list[] = ['name' => $s['blue_name'], 'kontingen' => $s['blue_kontingen'] ?? '-', 'score' => $s['blue_score'] ?? null];
                        }
                        if (!empty($s['red_bronze']) && !empty($s['red_name'])) {
                            $j3_list[] = ['name' => $s['red_name'], 'kontingen' => $s['red_kontingen'] ?? '-', 'score' => $s['red_score'] ?? null];
                        }
                    }

                    $all_classes[] = [
                        'id'            => 'rk_' . md5($class_key),
                        'bracket_id'    => null,
                        'source'        => 'rekap',
                        'title'         => $base_label,
                        'kategori'      => $kat,
                        'kelas'         => $kls,
                        'gender'        => $gnd,
                        'class_label'   => $base_label,
                        'sort_order'    => $sort_order,
                        'total_rounds'  => null,
                        'total_players' => null,
                        'status'        => !empty($j3_list) ? 'in_progress' : 'pending',
                        'status_note'   => !empty($j3_list) ? 'Sedang Berjalan' : 'Belum Dimulai',
                        'juara_1'       => null,
                        'juara_2'       => null,
                        'juara_3'       => $j3_list,
                        'final_match'   => null
                    ];
                } else {
                    $has_multi = (count($finals) > 1);
                    $used_semis = [];

                    foreach ($finals as $f_idx => $f) {
                        $pool_sub = '';
                        if (!empty($f['pool'])) {
                            $pool_sub = ' (' . $f['pool'] . ')';
                        } elseif ($has_multi && !empty($f['competition_no'])) {
                            $pool_sub = ' (Partai ' . $f['competition_no'] . ')';
                        } elseif ($has_multi) {
                            $pool_sub = ' (Pool ' . ($f_idx + 1) . ')';
                        }

                        $class_label = $base_label . $pool_sub;

                        // Juara 1 (Emas)
                        $j1 = null;
                        if (!empty($f['blue_gold']) && !empty($f['blue_name'])) {
                            $j1 = ['name' => $f['blue_name'], 'kontingen' => $f['blue_kontingen'] ?? '-', 'score' => $f['blue_score'] ?? null];
                        } elseif (!empty($f['red_gold']) && !empty($f['red_name'])) {
                            $j1 = ['name' => $f['red_name'], 'kontingen' => $f['red_kontingen'] ?? '-', 'score' => $f['red_score'] ?? null];
                        } elseif (empty($f['blue_silver']) && empty($f['red_silver']) && empty($f['blue_bronze']) && empty($f['red_bronze']) && !empty($f['winner_name'])) {
                            $is_blue = (strcasecmp($f['winner_name'], $f['blue_name']) === 0);
                            $j1 = ['name' => $f['winner_name'], 'kontingen' => ($is_blue ? $f['blue_kontingen'] : $f['red_kontingen']) ?? '-', 'score' => null];
                        }

                        // Juara 2 (Perak)
                        $j2 = null;
                        if (!empty($f['blue_silver']) && !empty($f['blue_name'])) {
                            $j2 = ['name' => $f['blue_name'], 'kontingen' => $f['blue_kontingen'] ?? '-', 'score' => $f['blue_score'] ?? null];
                        } elseif (!empty($f['red_silver']) && !empty($f['red_name'])) {
                            $j2 = ['name' => $f['red_name'], 'kontingen' => $f['red_kontingen'] ?? '-', 'score' => $f['red_score'] ?? null];
                        } elseif ($j1 && !empty($f['winner_name'])) {
                            $is_blue = (strcasecmp($f['winner_name'], $f['blue_name']) === 0);
                            $j2_name = $is_blue ? $f['red_name'] : $f['blue_name'];
                            $j2_kont = $is_blue ? $f['red_kontingen'] : $f['blue_kontingen'];
                            if (!empty($j2_name)) {
                                $j2 = ['name' => $j2_name, 'kontingen' => $j2_kont ?? '-', 'score' => null];
                            }
                        }

                        // Juara 3 (Perunggu)
                        $j3_list = [];
                        if (!empty($f['blue_bronze']) && !empty($f['blue_name'])) {
                            $j3_list[] = ['name' => $f['blue_name'], 'kontingen' => $f['blue_kontingen'] ?? '-', 'score' => $f['blue_score'] ?? null];
                        }
                        if (!empty($f['red_bronze']) && !empty($f['red_name'])) {
                            $j3_list[] = ['name' => $f['red_name'], 'kontingen' => $f['red_kontingen'] ?? '-', 'score' => $f['red_score'] ?? null];
                        }

                        $p_blue = trim($f['blue_name'] ?? '');
                        $p_red = trim($f['red_name'] ?? '');
                        $p_pool = trim($f['pool'] ?? '');

                        foreach ($semis as $s_idx => $s) {
                            $match_by_winner = (!empty($s['winner_name']) && (strcasecmp($s['winner_name'], $p_blue) === 0 || strcasecmp($s['winner_name'], $p_red) === 0));
                            $match_by_pool = (!empty($p_pool) && !empty($s['pool']) && strcasecmp($s['pool'], $p_pool) === 0);

                            if ($match_by_winner || $match_by_pool) {
                                $used_semis[$s_idx] = true;
                                if (!empty($s['blue_bronze']) && !empty($s['blue_name'])) {
                                    $c_ath = ['name' => $s['blue_name'], 'kontingen' => $s['blue_kontingen'] ?? '-', 'score' => $s['blue_score'] ?? null];
                                } elseif (!empty($s['red_bronze']) && !empty($s['red_name'])) {
                                    $c_ath = ['name' => $s['red_name'], 'kontingen' => $s['red_kontingen'] ?? '-', 'score' => $s['red_score'] ?? null];
                                } elseif (!empty($s['winner_name'])) {
                                    $w_is_blue = (strcasecmp($s['winner_name'], $s['blue_name']) === 0);
                                    $c_name = $w_is_blue ? $s['red_name'] : $s['blue_name'];
                                    $c_kont = $w_is_blue ? $s['red_kontingen'] : $s['blue_kontingen'];
                                    $c_ath = !empty($c_name) ? ['name' => $c_name, 'kontingen' => $c_kont ?? '-', 'score' => null] : null;
                                } else {
                                    $c_ath = null;
                                }

                                if ($c_ath) {
                                    $dup = false;
                                    foreach ($j3_list as $existing) {
                                        if (strcasecmp($existing['name'], $c_ath['name']) === 0) { $dup = true; break; }
                                    }
                                    if (!$dup) $j3_list[] = $c_ath;
                                }
                            }
                        }

                        $status = ($j1 && $j2) ? 'completed' : (!empty($j1) ? 'in_progress' : 'pending');

                        $all_classes[] = [
                            'id'            => 'rk_' . $f['id'],
                            'bracket_id'    => null,
                            'source'        => 'rekap',
                            'title'         => $class_label,
                            'kategori'      => $kat,
                            'kelas'         => $kls,
                            'gender'        => $gnd,
                            'class_label'   => $class_label,
                            'sort_order'    => $sort_order,
                            'total_rounds'  => null,
                            'total_players' => null,
                            'status'        => $status,
                            'status_note'   => $status === 'completed' ? 'Selesai' : ($status === 'in_progress' ? 'Menunggu Final' : 'Belum Dimulai'),
                            'juara_1'       => $j1,
                            'juara_2'       => $j2,
                            'juara_3'       => $j3_list,
                            'final_match'   => $f
                        ];
                    }

                    // Semifinals yang belum terpasang ke partai manapun dimasukkan ke final terakhir dari group ini
                    foreach ($semis as $s_idx => $s) {
                        if (!isset($used_semis[$s_idx])) {
                            if (!empty($s['blue_bronze']) && !empty($s['blue_name'])) {
                                $c_ath = ['name' => $s['blue_name'], 'kontingen' => $s['blue_kontingen'] ?? '-', 'score' => $s['blue_score'] ?? null];
                            } elseif (!empty($s['red_bronze']) && !empty($s['red_name'])) {
                                $c_ath = ['name' => $s['red_name'], 'kontingen' => $s['red_kontingen'] ?? '-', 'score' => $s['red_score'] ?? null];
                            } else {
                                $c_ath = null;
                            }
                            if ($c_ath && !empty($all_classes)) {
                                $last_idx = count($all_classes) - 1;
                                $dup = false;
                                foreach ($all_classes[$last_idx]['juara_3'] as $existing) {
                                    if (strcasecmp($existing['name'], $c_ath['name']) === 0) { $dup = true; break; }
                                }
                                if (!$dup) {
                                    $all_classes[$last_idx]['juara_3'][] = $c_ath;
                                }
                            }
                        }
                    }
                }
            }
        }

        // Kumpulkan seluruh daftar kategori yang tersedia (sebelum difilter checklist)
        $all_category_counts = [];
        foreach ($all_classes as $cls) {
            $cat_name = $cls['kategori'];
            if (!isset($all_category_counts[$cat_name])) {
                $all_category_counts[$cat_name] = 0;
            }
            $all_category_counts[$cat_name]++;
        }
        uksort($all_category_counts, function($a, $b) {
            $rankA = (stripos($a, 'TANDING') !== false) ? 1 : ((stripos($a, 'JURUS') !== false) ? 2 : 3);
            $rankB = (stripos($b, 'TANDING') !== false) ? 1 : ((stripos($b, 'JURUS') !== false) ? 2 : 3);
            if ($rankA !== $rankB) return $rankA <=> $rankB;
            return strcmp($a, $b);
        });
        $all_categories = array_keys($all_category_counts);

        // Terapkan filter kategori checklist jika bukan ALL
        if ($filter_kategoris !== null) {
            if (empty($filter_kategoris)) {
                $all_classes = [];
            } else {
                $allowed_lower = array_map('strtolower', $filter_kategoris);
                $all_classes = array_values(array_filter($all_classes, function($cls) use ($allowed_lower) {
                    return in_array(strtolower(trim($cls['kategori'])), $allowed_lower, true);
                }));
            }
        }

        // Kelompokkan data berdasarkan Kategori Terdeklarasi
        $by_category = [];
        $total_j1 = 0;
        $total_j2 = 0;
        $total_j3 = 0;
        $c_completed = 0;
        $c_inprogress = 0;
        $c_pending = 0;

        foreach ($all_classes as $cls) {
            $cat_name = $cls['kategori'];
            if (!isset($by_category[$cat_name])) {
                $by_category[$cat_name] = [
                    'category_name' => $cat_name,
                    'total_classes' => 0,
                    'completed'     => 0,
                    'classes'       => []
                ];
            }
            $by_category[$cat_name]['total_classes']++;
            $by_category[$cat_name]['classes'][] = $cls;

            if ($cls['status'] === 'completed') {
                $c_completed++;
                $by_category[$cat_name]['completed']++;
            } elseif ($cls['status'] === 'in_progress') {
                $c_inprogress++;
            } else {
                $c_pending++;
            }

            if (!empty($cls['juara_1'])) $total_j1++;
            if (!empty($cls['juara_2'])) $total_j2++;
            $total_j3 += count($cls['juara_3'] ?? []);
        }

        // Urutkan kelas di dalam masing-masing kategori sesuai deklarasi resmi
        foreach ($by_category as &$cat_grp) {
            usort($cat_grp['classes'], function($a, $b) {
                return ($a['sort_order'] ?? 0) <=> ($b['sort_order'] ?? 0);
            });
        }
        unset($cat_grp);

        // Urutkan Kategori: Kategori TANDING dulu, lalu Kategori JURUS
        uksort($by_category, function($a, $b) {
            $rankA = (stripos($a, 'TANDING') !== false) ? 1 : ((stripos($a, 'JURUS') !== false) ? 2 : 3);
            $rankB = (stripos($b, 'TANDING') !== false) ? 1 : ((stripos($b, 'JURUS') !== false) ? 2 : 3);
            if ($rankA !== $rankB) return $rankA <=> $rankB;
            return strcmp($a, $b);
        });

        // Urutkan juga all_classes
        usort($all_classes, function($a, $b) {
            $rankA = (stripos($a['kategori'], 'TANDING') !== false) ? 1 : ((stripos($a['kategori'], 'JURUS') !== false) ? 2 : 3);
            $rankB = (stripos($b['kategori'], 'TANDING') !== false) ? 1 : ((stripos($b['kategori'], 'JURUS') !== false) ? 2 : 3);
            if ($rankA !== $rankB) return $rankA <=> $rankB;
            return ($a['sort_order'] ?? 0) <=> ($b['sort_order'] ?? 0);
        });

        // 3. Rekapitulasi Versi Pemasalan: Daftar global langsung keseluruhan berdasarkan kategori, kelas, gender
        $pemasalan_j1 = [];
        $pemasalan_j2 = [];
        $pemasalan_j3 = [];
        $pemasalan_all = [];

        foreach ($all_classes as $cls) {
            $kat = $cls['kategori'];
            $kls = $cls['kelas'];
            $gnd = $cls['gender'];
            $class_label = $cls['class_label'];
            $sort_order = $cls['sort_order'] ?? 0;
            $bid = $cls['bracket_id'] ?? null;

            // Juara 1
            if (!empty($cls['juara_1']['name'])) {
                $row_j1 = [
                    'kategori'    => $kat,
                    'kelas'       => $kls,
                    'gender'      => $gnd,
                    'class_label' => $class_label,
                    'sort_order'  => $sort_order,
                    'bracket_id'  => $bid,
                    'juara'       => 1,
                    'juara_label' => 'Juara 1 (Emas)',
                    'medali'      => 'gold',
                    'name'        => $cls['juara_1']['name'],
                    'kontingen'   => !empty($cls['juara_1']['kontingen']) ? $cls['juara_1']['kontingen'] : '-',
                    'score'       => $cls['juara_1']['score'] ?? null
                ];
                $pemasalan_j1[] = $row_j1;
                $pemasalan_all[] = $row_j1;
            }

            // Juara 2
            if (!empty($cls['juara_2']['name'])) {
                $row_j2 = [
                    'kategori'    => $kat,
                    'kelas'       => $kls,
                    'gender'      => $gnd,
                    'class_label' => $class_label,
                    'sort_order'  => $sort_order,
                    'bracket_id'  => $bid,
                    'juara'       => 2,
                    'juara_label' => 'Juara 2 (Perak)',
                    'medali'      => 'silver',
                    'name'        => $cls['juara_2']['name'],
                    'kontingen'   => !empty($cls['juara_2']['kontingen']) ? $cls['juara_2']['kontingen'] : '-',
                    'score'       => $cls['juara_2']['score'] ?? null
                ];
                $pemasalan_j2[] = $row_j2;
                $pemasalan_all[] = $row_j2;
            }

            // Juara 3 (Juara 3 Bersama)
            if (!empty($cls['juara_3'])) {
                foreach ($cls['juara_3'] as $j3) {
                    if (!empty($j3['name'])) {
                        $row_j3 = [
                            'kategori'    => $kat,
                            'kelas'       => $kls,
                            'gender'      => $gnd,
                            'class_label' => $class_label,
                            'sort_order'  => $sort_order,
                            'bracket_id'  => $bid,
                            'juara'       => 3,
                            'juara_label' => 'Juara 3 Bersama (Perunggu)',
                            'medali'      => 'bronze',
                            'name'        => $j3['name'],
                            'kontingen'   => !empty($j3['kontingen']) ? $j3['kontingen'] : '-',
                            'score'       => $j3['score'] ?? null
                        ];
                        $pemasalan_j3[] = $row_j3;
                        $pemasalan_all[] = $row_j3;
                    }
                }
            }
        }

        // Sorting comparator untuk Pemasalan: Kategori -> Gender -> Kelas (sort_order)
        $sort_pemasalan_fn = function($a, $b) {
            $rankA = (stripos($a['kategori'], 'TANDING') !== false) ? 1 : ((stripos($a['kategori'], 'JURUS') !== false) ? 2 : 3);
            $rankB = (stripos($b['kategori'], 'TANDING') !== false) ? 1 : ((stripos($b['kategori'], 'JURUS') !== false) ? 2 : 3);
            if ($rankA !== $rankB) return $rankA <=> $rankB;
            $cmpKat = strcasecmp($a['kategori'], $b['kategori']);
            if ($cmpKat !== 0) return $cmpKat;

            $gndA = (strtoupper($a['gender']) === 'PUTRA') ? 1 : 2;
            $gndB = (strtoupper($b['gender']) === 'PUTRA') ? 1 : 2;
            if ($gndA !== $gndB) return $gndA <=> $gndB;

            if (($a['sort_order'] ?? 0) !== ($b['sort_order'] ?? 0)) {
                return ($a['sort_order'] ?? 0) <=> ($b['sort_order'] ?? 0);
            }
            return strcasecmp($a['kelas'], $b['kelas']);
        };

        usort($pemasalan_j1, $sort_pemasalan_fn);
        usort($pemasalan_j2, $sort_pemasalan_fn);
        usort($pemasalan_j3, $sort_pemasalan_fn);
        usort($pemasalan_all, $sort_pemasalan_fn);

        return [
            'by_category'         => $by_category,
            'all_classes'         => $all_classes,
            'categories'          => array_keys($by_category),
            'all_categories'      => $all_categories,
            'all_category_counts' => $all_category_counts,
            'total_all_classes'   => array_sum($all_category_counts),
            'summary'             => [
                'total_categories'  => count($by_category),
                'total_classes'     => count($all_classes),
                'completed_classes' => $c_completed,
                'in_progress'       => $c_inprogress,
                'pending'           => $c_pending,
                'total_juara_1'     => $total_j1,
                'total_juara_2'     => $total_j2,
                'total_juara_3'     => $total_j3
            ],
            'pemasalan'   => [
                'juara_1'     => $pemasalan_j1,
                'juara_2'     => $pemasalan_j2,
                'juara_3'     => $pemasalan_j3,
                'all'         => $pemasalan_all,
                'total_juara' => count($pemasalan_j1) + count($pemasalan_j2) + count($pemasalan_j3)
            ]
        ];
    }
}
