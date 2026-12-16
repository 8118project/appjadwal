<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Jadwal_model extends CI_Model
{
    private static $tables_checked = FALSE;

    public function __construct()
    {
        parent::__construct();
        $this->ensure_tables();
    }

    public function ensure_tables()
    {
        if (self::$tables_checked) {
            return;
        }
        self::$tables_checked = TRUE;

        $queries = array(
            "CREATE TABLE IF NOT EXISTS `ps_kontingen` (
                `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
                `turnamen_id` INT UNSIGNED NOT NULL,
                `nama` VARCHAR(150) NOT NULL,
                `singkatan` VARCHAR(40) DEFAULT NULL,
                `pelatih` VARCHAR(120) DEFAULT NULL,
                `kota` VARCHAR(100) DEFAULT NULL,
                `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
                PRIMARY KEY (`id`),
                KEY `idx_turnamen` (`turnamen_id`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

            "CREATE TABLE IF NOT EXISTS `ps_kategori` (
                `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
                `turnamen_id` INT UNSIGNED NOT NULL,
                `nama` VARCHAR(150) NOT NULL,
                `kategori_lomba` VARCHAR(100) NOT NULL DEFAULT 'TANDING',
                `jenis` ENUM('TANDING_PRESTASI','TANDING_PEMASALAN','SENI') NOT NULL DEFAULT 'TANDING_PRESTASI',
                `jenjang` VARCHAR(100) NOT NULL DEFAULT 'Remaja',
                `gender` ENUM('Putra','Putri') NOT NULL DEFAULT 'Putra',
                `sub_kategori` VARCHAR(80) DEFAULT NULL,
                `model_bagan` VARCHAR(20) NOT NULL DEFAULT 'POOL',
                `pool_size` TINYINT UNSIGNED NOT NULL DEFAULT 0,
                `durasi_menit` TINYINT UNSIGNED NOT NULL DEFAULT 5,
                `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
                PRIMARY KEY (`id`),
                KEY `idx_turnamen` (`turnamen_id`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

            "CREATE TABLE IF NOT EXISTS `ps_peserta` (
                `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
                `turnamen_id` INT UNSIGNED NOT NULL,
                `kontingen_id` INT UNSIGNED NOT NULL,
                `kategori_id` INT UNSIGNED NOT NULL,
                `nama` VARCHAR(150) NOT NULL,
                `gender` ENUM('Putra','Putri') NOT NULL DEFAULT 'Putra',
                `berat_badan` VARCHAR(20) DEFAULT NULL,
                `catatan` VARCHAR(150) DEFAULT NULL,
                `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
                PRIMARY KEY (`id`),
                KEY `idx_turnamen` (`turnamen_id`),
                KEY `idx_kontingen` (`kontingen_id`),
                KEY `idx_kategori` (`kategori_id`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

            "CREATE TABLE IF NOT EXISTS `ps_gelanggang` (
                `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
                `turnamen_id` INT UNSIGNED NOT NULL,
                `nama` VARCHAR(100) NOT NULL,
                `kode` VARCHAR(20) NOT NULL,
                `jenis_izinkan` VARCHAR(100) NOT NULL DEFAULT 'ALL',
                `jenjang_izinkan` VARCHAR(100) NOT NULL DEFAULT 'ALL',
                `jam_mulai` TIME NOT NULL DEFAULT '08:00:00',
                `aktif` TINYINT(1) NOT NULL DEFAULT 1,
                `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
                PRIMARY KEY (`id`),
                KEY `idx_turnamen` (`turnamen_id`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

            "CREATE TABLE IF NOT EXISTS `ps_partai` (
                `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
                `turnamen_id` INT UNSIGNED NOT NULL,
                `kategori_id` INT UNSIGNED NOT NULL,
                `pool_no` TINYINT UNSIGNED NOT NULL DEFAULT 1,
                `babak` VARCHAR(60) NOT NULL DEFAULT 'Penyisihan',
                `babak_order` TINYINT UNSIGNED NOT NULL DEFAULT 1,
                `sudut_biru_id` INT UNSIGNED DEFAULT NULL,
                `sudut_merah_id` INT UNSIGNED DEFAULT NULL,
                `sudut_biru_label` VARCHAR(160) DEFAULT NULL,
                `sudut_merah_label` VARCHAR(160) DEFAULT NULL,
                `gelanggang_id` INT UNSIGNED DEFAULT NULL,
                `hari` TINYINT UNSIGNED NOT NULL DEFAULT 1,
                `sesi` VARCHAR(30) NOT NULL DEFAULT 'Pagi',
                `no_partai` INT UNSIGNED DEFAULT NULL,
                `urutan` INT UNSIGNED NOT NULL DEFAULT 0,
                `estimasi_jam` VARCHAR(20) DEFAULT NULL,
                `is_locked` TINYINT(1) NOT NULL DEFAULT 0,
                `status` VARCHAR(30) NOT NULL DEFAULT 'terundi',
                `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
                PRIMARY KEY (`id`),
                KEY `idx_turnamen` (`turnamen_id`),
                KEY `idx_kategori` (`kategori_id`),
                KEY `idx_gelanggang` (`gelanggang_id`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

            "CREATE TABLE IF NOT EXISTS `ps_kelola_config` (
                `turnamen_id` INT UNSIGNED NOT NULL,
                `assignments_json` LONGTEXT DEFAULT NULL,
                `opts_json` TEXT DEFAULT NULL,
                `rumpun_json` LONGTEXT DEFAULT NULL,
                `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                PRIMARY KEY (`turnamen_id`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
        );

        foreach ($queries as $sql) {
            $this->db->query($sql);
        }
        // Pastikan kolom rumpun_json & scheme_json ada di tabel ps_kelola_config lama
        $colRmp = $this->db->query("SHOW COLUMNS FROM `ps_kelola_config` LIKE 'rumpun_json'")->row();
        if (!$colRmp) {
            @$this->db->query("ALTER TABLE `ps_kelola_config` ADD COLUMN `rumpun_json` LONGTEXT DEFAULT NULL AFTER `opts_json`");
        }
        $colSch = $this->db->query("SHOW COLUMNS FROM `ps_kelola_config` LIKE 'scheme_json'")->row();
        if (!$colSch) {
            @$this->db->query("ALTER TABLE `ps_kelola_config` ADD COLUMN `scheme_json` LONGTEXT DEFAULT NULL AFTER `rumpun_json`");
        }
        // Pastikan kolom jenjang cukup panjang untuk teks tingkat pendidikan lengkap
        @$this->db->query("ALTER TABLE `ps_kategori` MODIFY `jenjang` VARCHAR(100) NOT NULL DEFAULT 'Remaja'");
        // Pastikan kolom model_bagan (POOL / BATTLE) ada pada tabel lama
        $colCheck = $this->db->query("SHOW COLUMNS FROM `ps_kategori` LIKE 'model_bagan'")->row();
        if (!$colCheck) {
            @$this->db->query("ALTER TABLE `ps_kategori` ADD COLUMN `model_bagan` VARCHAR(20) NOT NULL DEFAULT 'POOL' AFTER `sub_kategori`");
            @$this->db->query("UPDATE `ps_kategori` SET `model_bagan` = 'BATTLE' WHERE `jenis` <> 'SENI'");
        }
        // Pastikan kolom kategori_lomba (dinamis: TANDING, JURUS, SOLO KREATIF, dll.) ada pada ps_kategori
        $colKatLomba = $this->db->query("SHOW COLUMNS FROM `ps_kategori` LIKE 'kategori_lomba'")->row();
        if (!$colKatLomba) {
            @$this->db->query("ALTER TABLE `ps_kategori` ADD COLUMN `kategori_lomba` VARCHAR(100) NOT NULL DEFAULT 'TANDING' AFTER `nama`");
            @$this->db->query("UPDATE `ps_kategori` SET `kategori_lomba` = 'JURUS' WHERE `jenis` = 'SENI'");
            @$this->db->query("UPDATE `ps_kategori` SET `kategori_lomba` = 'TANDING' WHERE `jenis` <> 'SENI'");
        }
        // Pastikan kolom bracket_pos (posisi slot binary-tree IPSI per babak) ada di ps_partai
        $colPos = $this->db->query("SHOW COLUMNS FROM `ps_partai` LIKE 'bracket_pos'")->row();
        if (!$colPos) {
            @$this->db->query("ALTER TABLE `ps_partai` ADD COLUMN `bracket_pos` INT UNSIGNED NOT NULL DEFAULT 0 AFTER `babak_order`");
        }
        // Perbarui label BYE lama menjadi "BYE (tidak ada lawan)"
        @$this->db->query("UPDATE `ps_partai` SET `sudut_merah_label` = 'BYE (tidak ada lawan)' WHERE `sudut_merah_label` = 'BYE (Menunggu Lawan)'");
    }

    /* ============================================================
       DASHBOARD SUMMARY
       ============================================================ */
    public function get_dashboard_summary($turnamen_id)
    {
        $tid = (int)$turnamen_id;
        $s = new stdClass();
        $s->kontingen         = (int)$this->db->where('turnamen_id', $tid)->count_all_results('ps_kontingen');
        $s->kategori          = (int)$this->db->where('turnamen_id', $tid)->count_all_results('ps_kategori');
        $s->peserta           = (int)$this->db->where('turnamen_id', $tid)->count_all_results('ps_peserta');
        $s->gelanggang_aktif  = (int)$this->db->where(array('turnamen_id' => $tid, 'aktif' => 1))->count_all_results('ps_gelanggang');
        $s->partai_total      = (int)$this->db->where('turnamen_id', $tid)->count_all_results('ps_partai');
        $s->partai_terjadwal  = (int)$this->db->where('turnamen_id', $tid)->where('gelanggang_id IS NOT NULL', null, FALSE)->count_all_results('ps_partai');

        $s->kat_prestasi  = (int)$this->db->where(array('turnamen_id' => $tid, 'jenis' => 'TANDING_PRESTASI'))->count_all_results('ps_kategori');
        $s->kat_pemasalan = (int)$this->db->where(array('turnamen_id' => $tid, 'jenis' => 'TANDING_PEMASALAN'))->count_all_results('ps_kategori');
        $s->kat_seni      = (int)$this->db->where(array('turnamen_id' => $tid, 'jenis' => 'SENI'))->count_all_results('ps_kategori');

        $s->pes_putra = (int)$this->db->where(array('turnamen_id' => $tid, 'gender' => 'Putra'))->count_all_results('ps_peserta');
        $s->pes_putri = (int)$this->db->where(array('turnamen_id' => $tid, 'gender' => 'Putri'))->count_all_results('ps_peserta');

        return $s;
    }

    public function get_top_kontingen($turnamen_id, $limit = 8)
    {
        return $this->db
            ->select("k.id, k.nama, k.singkatan, k.kota, COUNT(p.id) AS total_peserta, COUNT(DISTINCT p.kategori_id) AS total_kategori, SUM(CASE WHEN UPPER(p.gender) = 'PUTRA' THEN 1 ELSE 0 END) AS total_putra, SUM(CASE WHEN UPPER(p.gender) = 'PUTRI' THEN 1 ELSE 0 END) AS total_putri", FALSE)
            ->from('ps_kontingen k')
            ->join('ps_peserta p', 'p.kontingen_id = k.id', 'left')
            ->where('k.turnamen_id', (int)$turnamen_id)
            ->group_by('k.id')
            ->order_by('total_peserta', 'DESC')
            ->order_by('k.nama', 'ASC')
            ->limit((int)$limit)
            ->get()
            ->result();
    }

    public function get_gelanggang_load($turnamen_id)
    {
        return $this->db
            ->select('g.id, g.nama, g.kode, g.jam_mulai, g.aktif, COUNT(pt.id) AS total_partai, COALESCE(SUM(k.durasi_menit), 0) AS total_menit')
            ->from('ps_gelanggang g')
            ->join('ps_partai pt', 'pt.gelanggang_id = g.id AND pt.turnamen_id = g.turnamen_id', 'left')
            ->join('ps_kategori k', 'k.id = pt.kategori_id', 'left')
            ->where('g.turnamen_id', (int)$turnamen_id)
            ->group_by('g.id')
            ->order_by('g.kode', 'ASC')
            ->get()
            ->result();
    }

    /* ============================================================
       CRUD KONTINGEN
       ============================================================ */
    public function get_kontingen($turnamen_id)
    {
        return $this->db
            ->select('k.*, COUNT(p.id) AS total_peserta')
            ->from('ps_kontingen k')
            ->join('ps_peserta p', 'p.kontingen_id = k.id', 'left')
            ->where('k.turnamen_id', (int)$turnamen_id)
            ->group_by('k.id')
            ->order_by('k.nama', 'ASC')
            ->get()
            ->result();
    }

    public function get_kontingen_jenjang_counts($turnamen_id)
    {
        $rows = $this->db
            ->select('p.kontingen_id, UPPER(TRIM(kat.jenjang)) AS jenjang, COUNT(p.id) AS total', FALSE)
            ->from('ps_peserta p')
            ->join('ps_kategori kat', 'kat.id = p.kategori_id', 'inner')
            ->where('p.turnamen_id', (int)$turnamen_id)
            ->group_by(array('p.kontingen_id', 'UPPER(TRIM(kat.jenjang))'), FALSE)
            ->order_by('jenjang', 'ASC')
            ->get()
            ->result();

        $map = array();
        foreach ($rows as $r) {
            $kid = (int)$r->kontingen_id;
            $jenj = normalize_jenjang($r->jenjang);
            if (!isset($map[$kid])) $map[$kid] = array();
            $map[$kid][] = array(
                'jenjang' => $jenj,
                'total'   => (int)$r->total,
            );
        }
        return $map;
    }

    public function save_kontingen($turnamen_id, $data, $id = null)
    {
        $row = array(
            'turnamen_id' => (int)$turnamen_id,
            'nama'        => trim($data['nama']),
            'singkatan'   => trim(isset($data['singkatan']) ? $data['singkatan'] : ''),
            'pelatih'     => trim(isset($data['pelatih']) ? $data['pelatih'] : ''),
            'kota'        => trim(isset($data['kota']) ? $data['kota'] : ''),
        );
        if ($id) {
            $this->db->where(array('id' => (int)$id, 'turnamen_id' => (int)$turnamen_id))->update('ps_kontingen', $row);
            return (int)$id;
        }
        $this->db->insert('ps_kontingen', $row);
        return (int)$this->db->insert_id();
    }

    public function delete_kontingen($turnamen_id, $id)
    {
        $this->db->where(array('turnamen_id' => (int)$turnamen_id, 'kontingen_id' => (int)$id))->delete('ps_peserta');
        return $this->db->where(array('turnamen_id' => (int)$turnamen_id, 'id' => (int)$id))->delete('ps_kontingen');
    }

    public function find_or_create_kontingen($turnamen_id, $nama)
    {
        $nama = trim($nama);
        if ($nama === '') $nama = 'Tanpa Kontingen';
        $exist = $this->db->get_where('ps_kontingen', array('turnamen_id' => (int)$turnamen_id, 'nama' => $nama))->row();
        if ($exist) return (int)$exist->id;
        return $this->save_kontingen($turnamen_id, array('nama' => $nama));
    }

    /* ============================================================
       CRUD KATEGORI
       ============================================================ */
    public function get_kategori($turnamen_id)
    {
        return $this->db
            ->select('k.*, COUNT(DISTINCT p.id) AS total_peserta, COUNT(DISTINCT pt.id) AS total_partai')
            ->from('ps_kategori k')
            ->join('ps_peserta p', 'p.kategori_id = k.id', 'left')
            ->join('ps_partai pt', 'pt.kategori_id = k.id', 'left')
            ->where('k.turnamen_id', (int)$turnamen_id)
            ->group_by('k.id')
            ->order_by('k.kategori_lomba', 'ASC')
            ->order_by('k.jenis', 'ASC')
            ->order_by('k.jenjang', 'ASC')
            ->order_by('k.gender', 'ASC')
            ->order_by('k.nama', 'ASC')
            ->get()
            ->result();
    }

    public function get_kategori_lomba_list($turnamen_id)
    {
        $rows = $this->db
            ->select("DISTINCT UPPER(TRIM(COALESCE(NULLIF(TRIM(kategori_lomba), ''), CASE WHEN jenis = 'SENI' THEN 'JURUS' ELSE 'TANDING' END))) AS kategori_lomba", FALSE)
            ->from('ps_kategori')
            ->where('turnamen_id', (int)$turnamen_id)
            ->order_by('kategori_lomba', 'ASC')
            ->get()
            ->result();
        $list = array();
        foreach ($rows as $r) {
            $val = strtoupper(trim((string)$r->kategori_lomba));
            if ($val !== '' && !in_array($val, $list, TRUE)) {
                $list[] = $val;
            }
        }
        return $list;
    }

    public function get_jenjang_list($turnamen_id)
    {
        $rows = $this->db
            ->select('DISTINCT TRIM(k.jenjang) AS jenjang', FALSE)
            ->from('ps_kategori k')
            ->join('ps_peserta p', 'p.kategori_id = k.id AND p.turnamen_id = k.turnamen_id', 'inner')
            ->where('k.turnamen_id', (int)$turnamen_id)
            ->where("TRIM(k.jenjang) != ''", NULL, FALSE)
            ->get()
            ->result();
        $list = array();
        foreach ($rows as $r) {
            $val = normalize_jenjang($r->jenjang);
            if ($val !== '' && !in_array($val, $list, TRUE)) {
                $list[] = $val;
            }
        }
        $self = $this;
        usort($list, function($a, $b) use ($self) {
            $ra = $self->get_jenjang_rank($a);
            $rb = $self->get_jenjang_rank($b);
            if ($ra !== $rb) return ($ra < $rb) ? -1 : 1;
            return strcmp($a, $b);
        });
        return $list;
    }

    public function save_kategori($turnamen_id, $data, $id = null)
    {
        $jenis = in_array($data['jenis'], array('TANDING_PRESTASI', 'TANDING_PEMASALAN', 'SENI'), TRUE)
            ? $data['jenis'] : 'TANDING_PRESTASI';
        $kategoriLomba = strtoupper(trim((string)(isset($data['kategori_lomba']) ? $data['kategori_lomba'] : '')));
        if ($kategoriLomba === '') {
            $kategoriLomba = ($jenis === 'SENI') ? 'JURUS' : 'TANDING';
        }
        $gender = ($data['gender'] === 'Putri') ? 'Putri' : 'Putra';
        $defaultModel = ($jenis === 'SENI') ? 'POOL' : 'BATTLE';
        $modelBagan = (isset($data['model_bagan']) && in_array(strtoupper($data['model_bagan']), array('POOL', 'BATTLE'), TRUE))
            ? strtoupper($data['model_bagan']) : $defaultModel;
        $row = array(
            'turnamen_id'    => (int)$turnamen_id,
            'nama'           => trim($data['nama']),
            'kategori_lomba' => $kategoriLomba,
            'jenis'          => $jenis,
            'jenjang'        => normalize_jenjang(isset($data['jenjang']) ? $data['jenjang'] : '', 'REMAJA'),
            'gender'         => $gender,
            'sub_kategori'   => trim(isset($data['sub_kategori']) ? $data['sub_kategori'] : ''),
            'model_bagan'    => $modelBagan,
            'pool_size'      => max(0, min(64, (int)(isset($data['pool_size']) ? $data['pool_size'] : 0))),
            'durasi_menit'   => max(1, min(30, (int)(isset($data['durasi_menit']) ? $data['durasi_menit'] : 5))),
        );
        if ($id) {
            $this->db->where(array('id' => (int)$id, 'turnamen_id' => (int)$turnamen_id))->update('ps_kategori', $row);
            return (int)$id;
        }
        $this->db->insert('ps_kategori', $row);
        return (int)$this->db->insert_id();
    }

    public function delete_kategori($turnamen_id, $id)
    {
        $this->db->where(array('turnamen_id' => (int)$turnamen_id, 'kategori_id' => (int)$id))->delete('ps_partai');
        $this->db->where(array('turnamen_id' => (int)$turnamen_id, 'kategori_id' => (int)$id))->delete('ps_peserta');
        return $this->db->where(array('turnamen_id' => (int)$turnamen_id, 'id' => (int)$id))->delete('ps_kategori');
    }

    public function find_or_create_kategori($turnamen_id, $nama, $jenis = 'TANDING_PRESTASI', $jenjang = 'Remaja', $gender = 'Putra', $sub_kategori = '', $kategori_lomba = '')
    {
        $nama = trim($nama);
        if ($nama === '') $nama = 'Kelas Umum';
        $jenjang = normalize_jenjang($jenjang, 'REMAJA');
        $gender = ($gender === 'Putri' ? 'Putri' : 'Putra');
        $sub_kategori = trim((string)$sub_kategori);
        $kategori_lomba = strtoupper(trim((string)$kategori_lomba));
        if ($kategori_lomba === '') {
            $kategori_lomba = ($jenis === 'SENI') ? 'JURUS' : 'TANDING';
        }

        $where = array(
            'turnamen_id'    => (int)$turnamen_id,
            'nama'           => $nama,
            'kategori_lomba' => $kategori_lomba,
            'jenis'          => $jenis,
            'jenjang'        => $jenjang,
            'gender'         => $gender,
            'sub_kategori'   => $sub_kategori,
        );
        $exist = $this->db->get_where('ps_kategori', $where)->row();
        if ($exist) return (int)$exist->id;
        return $this->save_kategori($turnamen_id, array(
            'nama'           => $nama,
            'kategori_lomba' => $kategori_lomba,
            'jenis'          => $jenis,
            'jenjang'        => $jenjang,
            'gender'         => $gender,
            'sub_kategori'   => $sub_kategori,
        ));
    }

    public function clear_all_peserta($turnamen_id)
    {
        $tid = (int)$turnamen_id;
        $this->db->where('turnamen_id', $tid)->delete('ps_partai');
        $this->db->where('turnamen_id', $tid)->delete('ps_peserta');
        $this->db->where('turnamen_id', $tid)->delete('ps_kategori');
        $this->db->where('turnamen_id', $tid)->delete('ps_kontingen');
        return TRUE;
    }

    /**
     * Terapkan filter peserta ke query builder aktif.
     * Mengembalikan FALSE jika kondisi filter mustahil terpenuhi (mis. checklist jenjang kosong).
     */
    private function apply_peserta_filter($turnamen_id, $filter = array())
    {
        $this->db
            ->from('ps_peserta p')
            ->join('ps_kontingen k', 'k.id = p.kontingen_id', 'left')
            ->join('ps_kategori kat', 'kat.id = p.kategori_id', 'left')
            ->where('p.turnamen_id', (int)$turnamen_id);

        if (isset($filter['jenjang']) && is_array($filter['jenjang'])) {
            $jenjangList = array_values(array_filter(array_map('trim', $filter['jenjang']), function($v) {
                return $v !== '';
            }));
            if (empty($jenjangList)) {
                $this->db->reset_query();
                return FALSE;
            }
            $this->db->where_in('kat.jenjang', $jenjangList);
        } elseif (!empty($filter['jenjang'])) {
            $this->db->where('kat.jenjang', trim((string)$filter['jenjang']));
        }

        if (!empty($filter['kategori_lomba'])) {
            $kl = strtoupper(trim((string)$filter['kategori_lomba']));
            $this->db->where("UPPER(TRIM(COALESCE(NULLIF(TRIM(kat.kategori_lomba), ''), CASE WHEN kat.jenis = 'SENI' THEN 'JURUS' ELSE 'TANDING' END))) = " . $this->db->escape($kl), NULL, FALSE);
        }
        if (!empty($filter['kategori_id'])) {
            $this->db->where('p.kategori_id', (int)$filter['kategori_id']);
        }
        if (!empty($filter['kontingen_id'])) {
            $this->db->where('p.kontingen_id', (int)$filter['kontingen_id']);
        }
        if (!empty($filter['q'])) {
            $q = trim($filter['q']);
            $this->db->group_start()
                ->like('p.nama', $q)
                ->or_like('k.nama', $q)
                ->or_like('kat.nama', $q)
                ->group_end();
        }
        return TRUE;
    }

    public function clear_filtered_peserta($turnamen_id, $filter = array())
    {
        $tid = (int)$turnamen_id;
        $this->db->select('p.id, p.kategori_id, p.kontingen_id');
        if (!$this->apply_peserta_filter($tid, $filter)) {
            return 0;
        }
        $rows = $this->db->get()->result();
        if (empty($rows)) {
            return 0;
        }
        $ids = array();
        $katIds = array();
        $konIds = array();
        foreach ($rows as $r) {
            $ids[] = (int)$r->id;
            if (!empty($r->kategori_id)) $katIds[(int)$r->kategori_id] = (int)$r->kategori_id;
            if (!empty($r->kontingen_id)) $konIds[(int)$r->kontingen_id] = (int)$r->kontingen_id;
        }
        foreach (array_chunk($ids, 500) as $chunk) {
            $this->db->where('turnamen_id', $tid)
                ->group_start()
                    ->where_in('sudut_biru_id', $chunk)
                    ->or_where_in('sudut_merah_id', $chunk)
                ->group_end()
                ->delete('ps_partai');

            $this->db->where('turnamen_id', $tid)
                ->where_in('id', $chunk)
                ->delete('ps_peserta');
        }

        // Hapus kategori yang sudah tidak memiliki peserta lagi
        if (!empty($katIds)) {
            $katList = array_values($katIds);
            $remainKatRows = $this->db->select('DISTINCT kategori_id', FALSE)
                ->from('ps_peserta')
                ->where('turnamen_id', $tid)
                ->where_in('kategori_id', $katList)
                ->get()
                ->result();
            $remainKat = array();
            foreach ($remainKatRows as $rk) {
                $remainKat[(int)$rk->kategori_id] = TRUE;
            }
            $emptyKat = array();
            foreach ($katList as $kid) {
                if (empty($remainKat[$kid])) {
                    $emptyKat[] = $kid;
                }
            }
            if (!empty($emptyKat)) {
                foreach (array_chunk($emptyKat, 500) as $chunk) {
                    $this->db->where('turnamen_id', $tid)->where_in('kategori_id', $chunk)->delete('ps_partai');
                    $this->db->where('turnamen_id', $tid)->where_in('id', $chunk)->delete('ps_kategori');
                }
            }
        }

        // Hapus kontingen yang sudah tidak memiliki peserta lagi
        if (!empty($konIds)) {
            $konList = array_values($konIds);
            $remainKonRows = $this->db->select('DISTINCT kontingen_id', FALSE)
                ->from('ps_peserta')
                ->where('turnamen_id', $tid)
                ->where_in('kontingen_id', $konList)
                ->get()
                ->result();
            $remainKon = array();
            foreach ($remainKonRows as $rk) {
                $remainKon[(int)$rk->kontingen_id] = TRUE;
            }
            $emptyKon = array();
            foreach ($konList as $kid) {
                if (empty($remainKon[$kid])) {
                    $emptyKon[] = $kid;
                }
            }
            if (!empty($emptyKon)) {
                foreach (array_chunk($emptyKon, 500) as $chunk) {
                    $this->db->where('turnamen_id', $tid)->where_in('id', $chunk)->delete('ps_kontingen');
                }
            }
        }

        return count($ids);
    }

    /* ============================================================
       CRUD PESERTA
       ============================================================ */
    public function get_peserta($turnamen_id, $filter = array())
    {
        $this->db->select('p.*, k.nama AS kontingen_nama, k.singkatan AS kontingen_singkatan, kat.nama AS kategori_nama, kat.kategori_lomba AS kategori_lomba, kat.jenis AS kategori_jenis, kat.jenjang AS kategori_jenjang, kat.sub_kategori AS kategori_sub_kategori');
        if (!$this->apply_peserta_filter($turnamen_id, $filter)) {
            return array();
        }
        return $this->db->order_by('kat.nama', 'ASC')->order_by('p.nama', 'ASC')->get()->result();
    }

    public function save_peserta($turnamen_id, $data, $id = null)
    {
        $row = array(
            'turnamen_id'  => (int)$turnamen_id,
            'kontingen_id' => (int)$data['kontingen_id'],
            'kategori_id'  => (int)$data['kategori_id'],
            'nama'         => trim($data['nama']),
            'gender'       => ($data['gender'] === 'Putri') ? 'Putri' : 'Putra',
            'berat_badan'  => trim(isset($data['berat_badan']) ? $data['berat_badan'] : ''),
            'catatan'      => trim(isset($data['catatan']) ? $data['catatan'] : ''),
        );
        if ($id) {
            $this->db->where(array('id' => (int)$id, 'turnamen_id' => (int)$turnamen_id))->update('ps_peserta', $row);
            return (int)$id;
        }
        $this->db->insert('ps_peserta', $row);
        return (int)$this->db->insert_id();
    }

    public function delete_peserta($turnamen_id, $id)
    {
        return $this->db->where(array('turnamen_id' => (int)$turnamen_id, 'id' => (int)$id))->delete('ps_peserta');
    }

    /* ============================================================
       CRUD GELANGGANG
       ============================================================ */
    public function get_gelanggang($turnamen_id)
    {
        return $this->db
            ->where('turnamen_id', (int)$turnamen_id)
            ->order_by('kode', 'ASC')
            ->get('ps_gelanggang')
            ->result();
    }

    public function save_gelanggang($turnamen_id, $data, $id = null)
    {
        $row = array(
            'turnamen_id'     => (int)$turnamen_id,
            'nama'            => trim($data['nama']),
            'kode'            => strtoupper(trim($data['kode'])),
            'jenis_izinkan'   => trim(isset($data['jenis_izinkan']) && $data['jenis_izinkan'] !== '' ? $data['jenis_izinkan'] : 'ALL'),
            'jenjang_izinkan' => trim(isset($data['jenjang_izinkan']) && $data['jenjang_izinkan'] !== '' ? $data['jenjang_izinkan'] : 'ALL'),
            'jam_mulai'       => !empty($data['jam_mulai']) ? $data['jam_mulai'] : '08:00:00',
            'aktif'           => !empty($data['aktif']) ? 1 : 0,
        );
        if ($id) {
            $this->db->where(array('id' => (int)$id, 'turnamen_id' => (int)$turnamen_id))->update('ps_gelanggang', $row);
            return (int)$id;
        }
        $this->db->insert('ps_gelanggang', $row);
        return (int)$this->db->insert_id();
    }

    public function delete_gelanggang($turnamen_id, $id)
    {
        $this->db->where(array('turnamen_id' => (int)$turnamen_id, 'gelanggang_id' => (int)$id))
            ->update('ps_partai', array('gelanggang_id' => null, 'no_partai' => null, 'estimasi_jam' => null, 'status' => 'terundi'));
        return $this->db->where(array('turnamen_id' => (int)$turnamen_id, 'id' => (int)$id))->delete('ps_gelanggang');
    }

    /* ============================================================
       TAHAP 1: ENGINE LOTTING (BAGAN & POOL + SEPARASI KONTINGEN)
       ============================================================ */
    private function spread_by_kontingen($peserta_list)
    {
        // Pisahkan atlet dari kontingen yang sama sejauh mungkin dalam urutan bagan
        // (menggunakan penempatan posisi berjarak maksimal / bit-reversal agar tidak bertemu di Babak 1 kecuali terpaksa)
        $n = count($peserta_list);
        if ($n <= 2) {
            return array_values($peserta_list);
        }

        $groups = array();
        foreach ($peserta_list as $p) {
            $kid = (int)$p->kontingen_id;
            if (!isset($groups[$kid])) $groups[$kid] = array();
            $groups[$kid][] = $p;
        }
        foreach ($groups as &$g) {
            shuffle($g);
        }
        unset($g);

        // Urutkan kontingen terbanyak lebih dulu (acak untuk yang jumlahnya sama)
        $gList = array_values($groups);
        shuffle($gList);
        usort($gList, function($a, $b) {
            return count($b) - count($a);
        });

        // Bangun urutan slot yang memaksimalkan jarak antar elemen berurutan (0, n/2, n/4, 3n/4, ...)
        $slotOrder = array();
        $queue = array(array(0, $n - 1));
        while (!empty($queue)) {
            $range = array_shift($queue);
            $lo = $range[0];
            $hi = $range[1];
            if ($lo > $hi) continue;
            if ($lo === $hi) {
                $slotOrder[] = $lo;
                continue;
            }
            $slotOrder[] = $lo;
            if ($hi > $lo) {
                $mid = (int)floor(($lo + $hi) / 2);
                if ($mid + 1 <= $hi) {
                    $queue[] = array($mid + 1, $hi);
                }
                if ($lo + 1 <= $mid) {
                    $queue[] = array($lo + 1, $mid);
                }
            }
        }
        // Pastikan semua indeks 0..n-1 tercakup tepat 1 kali
        $used = array();
        $cleanOrder = array();
        foreach ($slotOrder as $idx) {
            if (!isset($used[$idx])) {
                $used[$idx] = TRUE;
                $cleanOrder[] = $idx;
            }
        }
        for ($i = 0; $i < $n; $i++) {
            if (!isset($used[$i])) $cleanOrder[] = $i;
        }

        // Tempatkan tiap kontingen (terbanyak dulu) ke posisi berjarak maksimal
        $placed = array_fill(0, $n, null);
        $cursor = 0;
        foreach ($gList as $g) {
            foreach ($g as $member) {
                $placed[$cleanOrder[$cursor++]] = $member;
            }
        }

        // Perbaikan akhir: jika masih ada pasangan bersebelahan (2i vs 2i+1) yang sekontingen, tukar dengan pasangan lain yang aman
        for ($i = 0; $i + 1 < $n; $i += 2) {
            if ((int)$placed[$i]->kontingen_id === (int)$placed[$i + 1]->kontingen_id) {
                $kidBad = (int)$placed[$i]->kontingen_id;
                for ($j = 0; $j < $n; $j++) {
                    if ($j === $i || $j === $i + 1) continue;
                    $partnerJ = ($j % 2 === 0) ? ($j + 1) : ($j - 1);
                    if ((int)$placed[$j]->kontingen_id === $kidBad) continue;
                    if ($partnerJ < $n && (int)$placed[$partnerJ]->kontingen_id === $kidBad) continue;
                    $tmp = $placed[$i + 1];
                    $placed[$i + 1] = $placed[$j];
                    $placed[$j] = $tmp;
                    break;
                }
            }
        }

        return $placed;
    }

    private function round_name($slots_in_round)
    {
        if ($slots_in_round <= 2) return 'FINAL';
        if ($slots_in_round <= 4) return 'SEMI FINAL';
        if ($slots_in_round <= 8) return 'PEREMPAT FINAL';
        if ($slots_in_round <= 16) return 'PERDELAPAN FINAL';
        if ($slots_in_round <= 32) return 'PERENAMBELAS FINAL';
        if ($slots_in_round <= 64) return 'PERTIGAPULUHDUA FINAL';
        return 'PENYISIHAN (' . $slots_in_round . ')';
    }

    /**
     * Rekursif penyusunan slot Babak 1 standar IPSI (mengikuti pola drowing818)
     * Mendukung posisi BYE: 'top' (atas) dan 'below' (bawah) untuk segala jumlah peserta >= 2.
     */
    private function build_ipsi_r1_slots($members, $bracket_size, $bye_position = 'top')
    {
        $n = count($members);
        if ($bracket_size <= 2) {
            if ($n === 2) {
                return array(array($members[0], $members[1]));
            } elseif ($n === 1) {
                return array(array($members[0], null));
            }
            return array(array(null, null));
        }

        // Kasus khusus 3 peserta dalam subtree ukuran 4 (menentukan BYE atas vs bawah)
        if ($bracket_size === 4 && $n === 3) {
            if ($bye_position === 'below') {
                return array(
                    array($members[0], $members[1]),
                    array($members[2], null),
                );
            }
            return array(
                array($members[0], null),
                array($members[1], $members[2]),
            );
        }

        $halfSize = $bracket_size / 2;
        $topCount = ($bye_position === 'below') ? (int)ceil($n / 2) : (int)floor($n / 2);
        $topMembers = array_slice($members, 0, $topCount);
        $botMembers = array_slice($members, $topCount);

        return array_merge(
            $this->build_ipsi_r1_slots($topMembers, $halfSize, $bye_position),
            $this->build_ipsi_r1_slots($botMembers, $halfSize, $bye_position)
        );
    }

    private function detect_team_size($jenis, $nama_kelas)
    {
        if (strtoupper((string)$jenis) !== 'SENI') {
            return 1;
        }
        $n = strtoupper((string)$nama_kelas);
        if (strpos($n, 'REGU') !== FALSE) {
            return 3;
        }
        if (strpos($n, 'GANDA') !== FALSE) {
            return 2;
        }
        return 1;
    }

    private function group_into_teams($peserta_list, $team_size)
    {
        if ($team_size <= 1) {
            return $peserta_list;
        }
        // Kelompokkan anggota tim berdasarkan kontingen yang sama
        $byKontingen = array();
        foreach ($peserta_list as $p) {
            $kid = (int)$p->kontingen_id;
            if (!isset($byKontingen[$kid])) $byKontingen[$kid] = array();
            $byKontingen[$kid][] = $p;
        }

        $teams = array();
        foreach ($byKontingen as $kid => $members) {
            $chunks = array_chunk($members, $team_size);
            foreach ($chunks as $chunk) {
                $first = $chunk[0];
                $names = array();
                foreach ($chunk as $m) {
                    $names[] = $m->nama;
                }
                $teamObj = clone $first;
                $teamObj->nama = implode(' / ', $names);
                $teams[] = $teamObj;
            }
        }
        return $teams;
    }

    public function get_pool_rule_groups($turnamen_id)
    {
        $tid = (int)$turnamen_id;
        $klExpr = "UPPER(TRIM(COALESCE(NULLIF(TRIM(k.kategori_lomba), ''), CASE WHEN k.jenis = 'SENI' THEN 'JURUS' ELSE 'TANDING' END)))";
        $groups = $this->db
            ->select("UPPER(TRIM(k.jenjang)) AS jenjang, {$klExpr} AS kategori_lomba, k.jenis, COALESCE(k.sub_kategori, '') AS sub_kategori, COUNT(DISTINCT k.id) AS total_kelas, COUNT(DISTINCT p.id) AS total_peserta, MAX(k.pool_size) AS pool_size, MAX(k.durasi_menit) AS durasi_menit, MAX(k.model_bagan) AS model_bagan", FALSE)
            ->from('ps_kategori k')
            ->join('ps_peserta p', 'p.kategori_id = k.id', 'inner')
            ->where('k.turnamen_id', $tid)
            ->group_by(array('UPPER(TRIM(k.jenjang))', $klExpr, 'k.jenis', 'k.sub_kategori'), FALSE)
            ->order_by('jenjang', 'ASC')
            ->order_by('kategori_lomba', 'ASC')
            ->order_by('k.jenis', 'ASC')
            ->order_by('k.sub_kategori', 'ASC')
            ->get()
            ->result();

        // Ambil jumlah peserta per kelas + ukuran tim (1=Tunggal/Tanding, 2=Ganda, 3=Beregu)
        $classRows = $this->db
            ->select("UPPER(TRIM(k.jenjang)) AS jenjang, {$klExpr} AS kategori_lomba, k.jenis, COALESCE(k.sub_kategori, '') AS sub_kategori, k.nama, COUNT(p.id) AS cnt", FALSE)
            ->from('ps_kategori k')
            ->join('ps_peserta p', 'p.kategori_id = k.id', 'inner')
            ->where('k.turnamen_id', $tid)
            ->group_by('k.id')
            ->having('COUNT(p.id) >', 0)
            ->get()
            ->result();

        $map = array();
        foreach ($classRows as $cr) {
            $key = normalize_jenjang($cr->jenjang) . '|' . $cr->kategori_lomba . '|' . $cr->jenis . '|' . $cr->sub_kategori;
            if (!isset($map[$key])) $map[$key] = array();
            $map[$key][] = array(
                'cnt'       => (int)$cr->cnt,
                'team_size' => $this->detect_team_size($cr->jenis, $cr->nama),
            );
        }

        foreach ($groups as $g) {
            $g->jenjang = normalize_jenjang($g->jenjang);
            $key = $g->jenjang . '|' . $g->kategori_lomba . '|' . $g->jenis . '|' . $g->sub_kategori;
            $g->class_counts = isset($map[$key]) ? $map[$key] : array();
        }

        return $groups;
    }

    public function get_pool_group_classes($turnamen_id, $jenjang, $jenis, $sub_kategori = '', $kategori_lomba = '')
    {
        $this->db
            ->select('k.id, k.nama, k.kategori_lomba, k.gender, k.pool_size, k.durasi_menit, COUNT(p.id) AS total_peserta')
            ->from('ps_kategori k')
            ->join('ps_peserta p', 'p.kategori_id = k.id', 'left')
            ->where(array(
                'k.turnamen_id' => (int)$turnamen_id,
                'k.jenjang'     => normalize_jenjang($jenjang),
                'k.jenis'       => trim((string)$jenis),
            ));

        $katLomba = strtoupper(trim((string)$kategori_lomba));
        if ($katLomba !== '') {
            $this->db->where("UPPER(TRIM(COALESCE(NULLIF(TRIM(k.kategori_lomba), ''), CASE WHEN k.jenis = 'SENI' THEN 'JURUS' ELSE 'TANDING' END))) = " . $this->db->escape($katLomba), NULL, FALSE);
        }

        $subKat = trim((string)$sub_kategori);
        if ($subKat === '') {
            $this->db->group_start()->where('k.sub_kategori', '')->or_where('k.sub_kategori IS NULL', null, FALSE)->group_end();
        } else {
            $this->db->where('k.sub_kategori', $subKat);
        }

        $rows = $this->db
            ->group_by('k.id')
            ->having('COUNT(p.id) >', 0)
            ->order_by('k.gender', 'ASC')
            ->order_by('k.nama', 'ASC')
            ->get()
            ->result();

        foreach ($rows as $r) {
            $r->team_size = $this->detect_team_size($jenis, $r->nama);
        }
        return $rows;
    }

    public function apply_pool_rules($turnamen_id, $rules)
    {
        $tid = (int)$turnamen_id;
        $updated = 0;
        foreach ($rules as $r) {
            $jenjang  = isset($r['jenjang']) ? normalize_jenjang($r['jenjang']) : '';
            $jenis    = isset($r['jenis']) ? trim((string)$r['jenis']) : '';
            $katLomba = isset($r['kategori_lomba']) ? strtoupper(trim((string)$r['kategori_lomba'])) : '';
            $subKat   = isset($r['sub_kategori']) ? trim((string)$r['sub_kategori']) : '';
            $pool     = max(0, min(64, (int)(isset($r['pool_size']) ? $r['pool_size'] : 0)));
            $durasi   = max(1, min(30, (int)(isset($r['durasi_menit']) ? $r['durasi_menit'] : 5)));
            $defaultModel = ($jenis === 'SENI') ? 'POOL' : 'BATTLE';
            $modelBagan = (isset($r['model_bagan']) && in_array(strtoupper($r['model_bagan']), array('POOL', 'BATTLE'), TRUE))
                ? strtoupper($r['model_bagan']) : $defaultModel;

            if ($jenjang === '' || $jenis === '') continue;

            $this->db->where(array(
                'turnamen_id' => $tid,
                'jenjang'     => $jenjang,
                'jenis'       => $jenis,
            ));
            if ($katLomba !== '') {
                $this->db->where("UPPER(TRIM(COALESCE(NULLIF(TRIM(kategori_lomba), ''), CASE WHEN jenis = 'SENI' THEN 'JURUS' ELSE 'TANDING' END))) = " . $this->db->escape($katLomba), NULL, FALSE);
            }
            if ($subKat === '') {
                $this->db->group_start()->where('sub_kategori', '')->or_where('sub_kategori IS NULL', null, FALSE)->group_end();
            } else {
                $this->db->where('sub_kategori', $subKat);
            }
            $this->db->update('ps_kategori', array(
                'pool_size'    => $pool,
                'durasi_menit' => $durasi,
                'model_bagan'  => $modelBagan,
            ));
            $updated += $this->db->affected_rows();
        }
        return $updated;
    }

    private function split_balanced_pools($items, $max_per_pool)
    {
        $total = count($items);
        if ($total === 0) return array();
        if ($max_per_pool <= 0 || $total <= $max_per_pool) {
            return array($this->spread_by_kontingen($items));
        }

        $numPools = (int)ceil($total / $max_per_pool);
        $baseSize = (int)floor($total / $numPools);
        $extra    = $total % $numPools;

        $poolCaps = array();
        $pools    = array();
        $poolKont = array();
        for ($i = 0; $i < $numPools; $i++) {
            $poolCaps[$i] = $baseSize + ($i < $extra ? 1 : 0);
            $pools[$i]    = array();
            $poolKont[$i] = array();
        }

        // Kelompokkan per kontingen, acak internal, urutkan dari kontingen dengan atlet terbanyak dulu
        $groups = array();
        foreach ($items as $p) {
            $kid = (int)$p->kontingen_id;
            if (!isset($groups[$kid])) $groups[$kid] = array();
            $groups[$kid][] = $p;
        }
        foreach ($groups as &$g) {
            shuffle($g);
        }
        unset($g);

        $gList = array_values($groups);
        shuffle($gList);
        usort($gList, function($a, $b) {
            return count($b) - count($a);
        });

        // Tempatkan tiap atlet ke pool yang masih punya slot dengan jumlah kontingen sama PALING SEDIKIT (0 jika mungkin!)
        foreach ($gList as $g) {
            foreach ($g as $member) {
                $kid = (int)$member->kontingen_id;
                $bestPool  = -1;
                $bestSame  = PHP_INT_MAX;
                $bestFill  = PHP_INT_MAX;

                // Acak urutan pengecekan pool agar distribusi tidak selalu menumpuk di pool awal
                $indices = range(0, $numPools - 1);
                shuffle($indices);

                foreach ($indices as $pi) {
                    $curLen = count($pools[$pi]);
                    if ($curLen >= $poolCaps[$pi]) continue;
                    $sameCnt = isset($poolKont[$pi][$kid]) ? $poolKont[$pi][$kid] : 0;
                    if ($sameCnt < $bestSame || ($sameCnt === $bestSame && $curLen < $bestFill)) {
                        $bestSame = $sameCnt;
                        $bestFill = $curLen;
                        $bestPool = $pi;
                    }
                }
                if ($bestPool >= 0) {
                    $pools[$bestPool][] = $member;
                    if (!isset($poolKont[$bestPool][$kid])) $poolKont[$bestPool][$kid] = 0;
                    $poolKont[$bestPool][$kid]++;
                }
            }
        }

        // Di dalam tiap pool, pisahkan kontingen sama sejauh mungkin pada slot bagannya
        foreach ($pools as $pi => $pMembers) {
            $pools[$pi] = $this->spread_by_kontingen($pMembers);
        }

        return $pools;
    }

    private function split_sequential_pools($items, $max_per_pool)
    {
        $items = array_values($items);
        $total = count($items);
        if ($total === 0) return array();
        if ($max_per_pool <= 0 || $total <= $max_per_pool) {
            return array($items);
        }

        $numPools = (int)ceil($total / $max_per_pool);
        $baseSize = (int)floor($total / $numPools);
        $extra    = $total % $numPools;

        $pools  = array();
        $offset = 0;
        for ($i = 0; $i < $numPools; $i++) {
            $cap     = $baseSize + ($i < $extra ? 1 : 0);
            $pools[] = array_slice($items, $offset, $cap);
            $offset += $cap;
        }

        return $pools;
    }

    private function generate_elimination_pool($tid, $kat_id, $pool_no, $members, $total_pools, $bye_position = 'top')
    {
        $count = count($members);
        $poolSuffix = ($total_pools > 1) ? ' Pool ' . $pool_no : '';
        $created = 0;

        if ($count === 1) {
            $m0 = $members[0];
            $this->db->insert('ps_partai', array(
                'turnamen_id'       => $tid,
                'kategori_id'       => (int)$kat_id,
                'pool_no'           => (int)$pool_no,
                'babak'             => 'FINAL' . $poolSuffix,
                'babak_order'       => 1,
                'bracket_pos'       => 1,
                'sudut_biru_id'     => (int)$m0->id,
                'sudut_merah_id'    => null,
                'sudut_biru_label'  => '1. ' . $m0->nama . ' (' . ($m0->kontingen_singkatan ?: $m0->kontingen_nama) . ')',
                'sudut_merah_label' => 'BYE (tidak ada lawan)',
                'status'            => 'terundi',
            ));
            return 1;
        }

        $bracket_size = 2;
        while ($bracket_size < $count) {
            $bracket_size *= 2;
        }

        // Beri nomor undian (1..N) pada setiap peserta agar urutan bagan & BYE persis drowing818
        $numberedMembers = array();
        foreach ($members as $idx => $mem) {
            $mClone = clone $mem;
            $mClone->draw_no = $idx + 1;
            $numberedMembers[] = $mClone;
        }

        // Susun slot Babak 1 standar IPSI (100% identik dengan 98 template drowing818: Top & Below)
        $pairs = $this->build_ipsi_r1_slots($numberedMembers, $bracket_size, $bye_position);
        $matchCountR1 = count($pairs);

        $roundOrder = 1;
        $r1Name = $this->round_name($bracket_size) . $poolSuffix;
        $advancers = array();
        $r1MatchSeq = 0;

        for ($m = 0; $m < $matchCountR1; $m++) {
            $blue = $pairs[$m][0];
            $red  = $pairs[$m][1];
            $slotPos = $m + 1;
            if ($blue && $red) {
                $r1MatchSeq++;
                $this->insert_match($tid, $kat_id, $pool_no, $r1Name, $roundOrder, $blue, $red, $slotPos);
                $created++;
                $advancers[] = array('id' => null, 'label' => 'Pemenang ' . $r1Name . ' #' . $r1MatchSeq);
            } elseif ($blue || $red) {
                $solo = $blue ? $blue : $red;
                $noPrefix = isset($solo->draw_no) ? $solo->draw_no . '. ' : '';
                $advancers[] = array(
                    'id'    => (int)$solo->id,
                    'label' => $noPrefix . $solo->nama . ' (' . ($solo->kontingen_singkatan ?: $solo->kontingen_nama) . ')'
                );
            } else {
                $advancers[] = array('id' => null, 'label' => 'BYE');
            }
        }

        $curSlots = $bracket_size / 2;
        while ($curSlots >= 2) {
            $roundOrder++;
            $rName = $this->round_name($curSlots) . $poolSuffix;
            $nextAdvancers = array();
            $mCount = $curSlots / 2;
            for ($m = 0; $m < $mCount; $m++) {
                $slotPos = $m + 1;
                $a1 = isset($advancers[$m * 2]) ? $advancers[$m * 2] : array('id' => null, 'label' => 'Menunggu pemenang..');
                $a2 = isset($advancers[$m * 2 + 1]) ? $advancers[$m * 2 + 1] : array('id' => null, 'label' => 'Menunggu pemenang..');
                $this->insert_placeholder_match($tid, $kat_id, $pool_no, $rName, $roundOrder, $a1['label'], $a2['label'], $a1['id'], $a2['id'], $slotPos);
                $created++;
                $nextAdvancers[] = array('id' => null, 'label' => 'Pemenang ' . $rName . ' #' . $slotPos);
            }
            $advancers = $nextAdvancers;
            $curSlots = $curSlots / 2;
        }

        return $created;
    }

    public function has_existing_lotting($turnamen_id, $kategori_id = null, $filter = array())
    {
        $tid = (int)$turnamen_id;
        $this->db->select('id')->from('ps_kategori')->where('turnamen_id', $tid);
        if ($kategori_id) {
            if (is_array($kategori_id)) {
                $ids = array_values(array_filter(array_map('intval', $kategori_id)));
                if (!empty($ids)) {
                    $this->db->where_in('id', $ids);
                } else {
                    return FALSE;
                }
            } else {
                $this->db->where('id', (int)$kategori_id);
            }
        }
        if (!empty($filter['jenjang'])) {
            if (is_array($filter['jenjang'])) {
                $this->db->where_in('jenjang', $filter['jenjang']);
            } else {
                $this->db->where('jenjang', trim((string)$filter['jenjang']));
            }
        }
        if (!empty($filter['gender'])) {
            $this->db->where('gender', trim((string)$filter['gender']));
        }
        if (!empty($filter['kategori_lomba'])) {
            $kl = strtoupper(trim((string)$filter['kategori_lomba']));
            $this->db->where("UPPER(TRIM(COALESCE(NULLIF(TRIM(kategori_lomba), ''), CASE WHEN jenis = 'SENI' THEN 'JURUS' ELSE 'TANDING' END))) = " . $this->db->escape($kl), NULL, FALSE);
        }
        if (!empty($filter['kategori_jenis'])) {
            $kj = strtoupper(trim((string)$filter['kategori_jenis']));
            if ($kj === 'SENI') {
                $this->db->where('jenis', 'SENI');
            } elseif ($kj === 'TANDING') {
                $this->db->where('jenis !=', 'SENI');
            } else {
                $this->db->where("UPPER(TRIM(COALESCE(NULLIF(TRIM(kategori_lomba), ''), CASE WHEN jenis = 'SENI' THEN 'JURUS' ELSE 'TANDING' END))) = " . $this->db->escape($kj), NULL, FALSE);
            }
        }
        if (!empty($filter['level'])) {
            $lvl = strtoupper(trim((string)$filter['level']));
            if ($lvl === 'PRESTASI') {
                $this->db->group_start()
                    ->where('jenis', 'TANDING_PRESTASI')
                    ->or_where("UPPER(sub_kategori) = 'PRESTASI'", null, FALSE)
                    ->group_end();
            } elseif ($lvl === 'PEMULA') {
                $this->db->where('jenis !=', 'TANDING_PRESTASI');
                $this->db->group_start()
                    ->where('sub_kategori IS NULL', null, FALSE)
                    ->or_where("UPPER(sub_kategori) != 'PRESTASI'", null, FALSE)
                    ->group_end();
            }
        }
        $kats = $this->db->get()->result();
        if (empty($kats)) {
            return FALSE;
        }
        $katIds = array();
        foreach ($kats as $k) {
            $katIds[] = (int)$k->id;
        }
        $cnt = (int)$this->db
            ->where('turnamen_id', $tid)
            ->where('is_locked', 0)
            ->where_in('kategori_id', $katIds)
            ->count_all_results('ps_partai');
        return $cnt > 0;
    }

    public function generate_lotting($turnamen_id, $kategori_id = null, $filter = array())
    {
        $tid = (int)$turnamen_id;
        $this->db->where('turnamen_id', $tid);
        if ($kategori_id) {
            if (is_array($kategori_id)) {
                $ids = array_values(array_filter(array_map('intval', $kategori_id)));
                if (!empty($ids)) {
                    $this->db->where_in('id', $ids);
                } else {
                    return array('kategori' => 0, 'partai' => 0);
                }
            } else {
                $this->db->where('id', (int)$kategori_id);
            }
        }
        if (!empty($filter['jenjang'])) {
            if (is_array($filter['jenjang'])) {
                $this->db->where_in('jenjang', $filter['jenjang']);
            } else {
                $this->db->where('jenjang', trim((string)$filter['jenjang']));
            }
        }
        if (!empty($filter['gender'])) {
            $this->db->where('gender', trim((string)$filter['gender']));
        }
        if (!empty($filter['kategori_lomba'])) {
            $kl = strtoupper(trim((string)$filter['kategori_lomba']));
            $this->db->where("UPPER(TRIM(COALESCE(NULLIF(TRIM(kategori_lomba), ''), CASE WHEN jenis = 'SENI' THEN 'JURUS' ELSE 'TANDING' END))) = " . $this->db->escape($kl), NULL, FALSE);
        }
        if (!empty($filter['kategori_jenis'])) {
            $kj = strtoupper(trim((string)$filter['kategori_jenis']));
            if ($kj === 'SENI') {
                $this->db->where('jenis', 'SENI');
            } elseif ($kj === 'TANDING') {
                $this->db->where('jenis !=', 'SENI');
            } else {
                $this->db->where("UPPER(TRIM(COALESCE(NULLIF(TRIM(kategori_lomba), ''), CASE WHEN jenis = 'SENI' THEN 'JURUS' ELSE 'TANDING' END))) = " . $this->db->escape($kj), NULL, FALSE);
            }
        }
        if (!empty($filter['level'])) {
            $lvl = strtoupper(trim((string)$filter['level']));
            if ($lvl === 'PRESTASI') {
                $this->db->group_start()
                    ->where('jenis', 'TANDING_PRESTASI')
                    ->or_where("UPPER(sub_kategori) = 'PRESTASI'", null, FALSE)
                    ->group_end();
            } elseif ($lvl === 'PEMULA') {
                $this->db->where('jenis !=', 'TANDING_PRESTASI');
                $this->db->group_start()
                    ->where('sub_kategori IS NULL', null, FALSE)
                    ->or_where("UPPER(sub_kategori) != 'PRESTASI'", null, FALSE)
                    ->group_end();
            }
        }
        $kategories = $this->db->get('ps_kategori')->result();

        $total_partai = 0;
        $total_kat_done = 0;

        $lotting_mode = (!empty($filter['lotting_mode']) && strtolower(trim((string)$filter['lotting_mode'])) === 'tidak_diundi')
            ? 'tidak_diundi'
            : 'diundi';

        foreach ($kategories as $kat) {
            $peserta = $this->db
                ->select('p.*, k.nama AS kontingen_nama, k.singkatan AS kontingen_singkatan')
                ->from('ps_peserta p')
                ->join('ps_kontingen k', 'k.id = p.kontingen_id', 'left')
                ->where(array('p.turnamen_id' => $tid, 'p.kategori_id' => (int)$kat->id))
                ->order_by('p.id', 'ASC')
                ->get()
                ->result();

            // Hapus partai lama untuk kategori ini (kecuali yang dikunci jika ada)
            $this->db->where(array('turnamen_id' => $tid, 'kategori_id' => (int)$kat->id, 'is_locked' => 0))->delete('ps_partai');

            $count = count($peserta);
            if ($count === 0) continue;

            // Gabungkan menjadi Tim jika kategori Beregu (3 org) atau Ganda (2 org)
            $teamSize = $this->detect_team_size($kat->jenis, $kat->nama);
            $entries  = $this->group_into_teams($peserta, $teamSize);

            $pool_size = (int)$kat->pool_size; // 0 = 1 bagan/pool penuh tanpa dipecah
            if ($lotting_mode === 'tidak_diundi') {
                // Tidak diundi: pertahankan urutan asli sesuai data yang di-upload (ps_peserta.id ASC)
                $pools = $this->split_sequential_pools($entries, $pool_size);
            } else {
                // Diundi: acak & separasi kontingen sesuai logic sistem
                $spread = $this->spread_by_kontingen($entries);
                $pools = $this->split_balanced_pools($spread, $pool_size);
            }
            $total_pools = count($pools);
            $total_kat_done++;

            $isSeniPool = ($kat->jenis === 'SENI' && strtoupper((string)$kat->model_bagan) !== 'BATTLE');

            if ($isSeniPool) {
                // SENI MODEL BAGAN POOL: penampilan urut 1, 2, 3, 4, 5 dst.
                foreach ($pools as $pIdx => $poolMembers) {
                    foreach ($poolMembers as $mIdx => $member) {
                        $label = $member->nama . ' (' . ($member->kontingen_singkatan ?: $member->kontingen_nama) . ')';
                        $this->db->insert('ps_partai', array(
                            'turnamen_id'       => $tid,
                            'kategori_id'       => (int)$kat->id,
                            'pool_no'           => $pIdx + 1,
                            'babak'             => $total_pools > 1 ? 'Pool ' . ($pIdx + 1) . ' - Urutan #' . ($mIdx + 1) : 'Urutan #' . ($mIdx + 1),
                            'babak_order'       => 1,
                            'sudut_biru_id'     => (int)$member->id,
                            'sudut_merah_id'    => null,
                            'sudut_biru_label'  => $label,
                            'sudut_merah_label' => 'Penampilan Seni',
                            'status'            => 'terundi',
                        ));
                        $total_partai++;
                    }
                }
            } else {
                // TANDING (Prestasi / Pemasalan) & SENI MODEL BAGAN BATTLE: sistem A vs B (Sudut Biru vs Sudut Merah)
                $byePos = (!empty($filter['bye_position']) && strtolower($filter['bye_position']) === 'below') ? 'below' : 'top';
                foreach ($pools as $pIdx => $poolMembers) {
                    $total_partai += $this->generate_elimination_pool($tid, $kat->id, $pIdx + 1, $poolMembers, $total_pools, $byePos);
                }
            }
        }

        return array('kategori' => $total_kat_done, 'partai' => $total_partai);
    }

    private function insert_match($tid, $kat_id, $pool_no, $babak, $babak_order, $blue, $red, $bracket_pos = 0)
    {
        $bNo = isset($blue->draw_no) ? $blue->draw_no . '. ' : '';
        $rNo = isset($red->draw_no) ? $red->draw_no . '. ' : '';
        $bLabel = $bNo . $blue->nama . ' (' . ($blue->kontingen_singkatan ?: $blue->kontingen_nama) . ')';
        $rLabel = $rNo . $red->nama . ' (' . ($red->kontingen_singkatan ?: $red->kontingen_nama) . ')';
        $this->db->insert('ps_partai', array(
            'turnamen_id'       => (int)$tid,
            'kategori_id'       => (int)$kat_id,
            'pool_no'           => (int)$pool_no,
            'babak'             => $babak,
            'babak_order'       => (int)$babak_order,
            'bracket_pos'       => (int)$bracket_pos,
            'sudut_biru_id'     => (int)$blue->id,
            'sudut_merah_id'    => (int)$red->id,
            'sudut_biru_label'  => $bLabel,
            'sudut_merah_label' => $rLabel,
            'status'            => 'terundi',
        ));
    }

    private function insert_placeholder_match($tid, $kat_id, $pool_no, $babak, $babak_order, $bLabel, $rLabel, $bId = null, $rId = null, $bracket_pos = 0)
    {
        $this->db->insert('ps_partai', array(
            'turnamen_id'       => (int)$tid,
            'kategori_id'       => (int)$kat_id,
            'pool_no'           => (int)$pool_no,
            'babak'             => $babak,
            'babak_order'       => (int)$babak_order,
            'bracket_pos'       => (int)$bracket_pos,
            'sudut_biru_id'     => $bId ? (int)$bId : null,
            'sudut_merah_id'    => $rId ? (int)$rId : null,
            'sudut_biru_label'  => $bLabel,
            'sudut_merah_label' => $rLabel,
            'status'            => 'terundi',
        ));
    }

    public function get_jurus_rank($nama_kelas)
    {
        $s = strtoupper(trim((string)$nama_kelas));
        $isTK = (strpos($s, 'TANGAN KOSONG') !== FALSE || preg_match('/\bTK\b/', $s));
        $isSenjata = (strpos($s, 'SENJATA') !== FALSE);
        $isBebas = (strpos($s, 'BEBAS') !== FALSE);

        if (strpos($s, 'TUNGGAL') !== FALSE) {
            if ($isBebas && $isTK) return 10;
            if ($isBebas && $isSenjata) return 20;
            if ($isBebas) return 25;
            if ($isTK) return 30;
            if ($isSenjata) return 40;
            return 45;
        }
        if (strpos($s, 'GANDA') !== FALSE) {
            if ($isTK) return 50;
            if ($isSenjata) return 60;
            return 65;
        }
        if (strpos($s, 'REGU') !== FALSE) {
            return 70;
        }
        return 90;
    }

    private function sort_seni_pool_items($items)
    {
        if (empty($items)) return array();
        $self = $this;
        usort($items, function($a, $b) use ($self) {
            $jA = isset($a->kat_jenjang) ? $a->kat_jenjang : (isset($a->kategori_jenjang) ? $a->kategori_jenjang : '');
            $jB = isset($b->kat_jenjang) ? $b->kat_jenjang : (isset($b->kategori_jenjang) ? $b->kategori_jenjang : '');
            $rA = $self->get_jenjang_rank($jA);
            $rB = $self->get_jenjang_rank($jB);
            if ($rA !== $rB) return ($rA < $rB) ? -1 : 1;
            $cmpJenj = strcmp((string)$jA, (string)$jB);
            if ($cmpJenj !== 0) return $cmpJenj;

            $nA = isset($a->kat_nama) ? $a->kat_nama : (isset($a->kategori_nama) ? $a->kategori_nama : '');
            $nB = isset($b->kat_nama) ? $b->kat_nama : (isset($b->kategori_nama) ? $b->kategori_nama : '');
            $jrA = $self->get_jurus_rank($nA);
            $jrB = $self->get_jurus_rank($nB);
            if ($jrA !== $jrB) return ($jrA < $jrB) ? -1 : 1;

            $gA = strtoupper(trim((string)(isset($a->kat_gender) ? $a->kat_gender : (isset($a->kategori_gender) ? $a->kategori_gender : ''))));
            $gB = strtoupper(trim((string)(isset($b->kat_gender) ? $b->kat_gender : (isset($b->kategori_gender) ? $b->kategori_gender : ''))));
            $grA = ($gA === 'PUTRI') ? 1 : 0;
            $grB = ($gB === 'PUTRI') ? 1 : 0;
            if ($grA !== $grB) return ($grA < $grB) ? -1 : 1;

            if ((int)$a->kategori_id !== (int)$b->kategori_id) return ((int)$a->kategori_id < (int)$b->kategori_id) ? -1 : 1;
            if ((int)$a->pool_no !== (int)$b->pool_no) return ((int)$a->pool_no < (int)$b->pool_no) ? -1 : 1;
            return ((int)$a->id < (int)$b->id) ? -1 : 1;
        });
        return $items;
    }

    public function get_kelas_rank($nama_kelas)
    {
        $s = strtoupper(trim((string)$nama_kelas));
        if ($s === '') return 999;

        // Kelas JURUS (SENI Battle): urutkan sesuai urutan resmi jurus
        if (strpos($s, 'TUNGGAL') !== FALSE || strpos($s, 'GANDA') !== FALSE || strpos($s, 'REGU') !== FALSE) {
            return $this->get_jurus_rank($s);
        }
        // Kelas UNDER (misal: UNDER A, UNDER 45 KG, BEBAS (UNDER 45 KG)) selalu paling awal
        if (strpos($s, 'UNDER') !== FALSE) {
            return 10;
        }
        // Kelas MINI (misal: A MINI, B MINI) ditaruh sebelum kelas huruf reguler (A, B, ...)
        // agar A MINI Putra langsung diikuti A MINI Putri sebelum masuk kelas A Putra!
        if (preg_match('/\bMINI\b/', $s)) {
            $noParenMini = preg_replace('/\([^)]*\)/', ' ', $s);
            $noParenMini = preg_replace('/\b(PUTRA|PUTRI|PA|PI|POOL\s*\d+|MINI)\b/', ' ', $noParenMini);
            if (preg_match_all('/\b([A-Z])\b/', $noParenMini, $mMini) && !empty($mMini[1])) {
                $letterMini = end($mMini[1]);
                return 50 + (ord($letterMini) - ord('A') + 1);
            }
            return 50;
        }
        // Kelas OPEN (misal: OPEN, OPEN 1, OPEN 2) selalu paling bawah
        if (preg_match('/\bOPEN\s*(\d*)\b/', $s, $m)) {
            return 300 + (int)(!empty($m[1]) ? $m[1] : 0);
        }
        // Cek pola eksplisit "KELAS A", "KELAS B", dst.
        if (preg_match('/\bKELAS\s+([A-Z])\b/', $s, $m)) {
            return 100 + (ord($m[1]) - ord('A') + 1);
        }
        // Hapus teks dalam kurung seperti (18 - 30 TAHUN) atau (45 KG - 50 KG) lalu ambil huruf kelas tunggal (A..Z)
        $noParen = preg_replace('/\([^)]*\)/', ' ', $s);
        $noParen = preg_replace('/\b(PUTRA|PUTRI|PA|PI|POOL\s*\d+)\b/', ' ', $noParen);
        if (preg_match_all('/\b([A-Z])\b/', $noParen, $matches) && !empty($matches[1])) {
            $letter = end($matches[1]);
            return 100 + (ord($letter) - ord('A') + 1);
        }
        // Kelas BEBAS (bukan UNDER) ditaruh di bawah kelas huruf A-Z, sebelum OPEN
        if (strpos($s, 'BEBAS') !== FALSE) {
            return 290;
        }
        return 250;
    }

    public function get_jenjang_rank($jenjang_name)
    {
        $j = strtoupper(trim((string)$jenjang_name));
        if (strpos($j, 'USIA DINI 1') !== FALSE || strpos($j, 'UD 1') !== FALSE) return 11;
        if (strpos($j, 'USIA DINI 2') !== FALSE || strpos($j, 'UD 2') !== FALSE) return 12;
        if (strpos($j, 'USIA DINI') !== FALSE || strpos($j, 'SD') !== FALSE || strpos($j, 'MI') !== FALSE) return 10;
        if (strpos($j, 'PRA REMAJA') !== FALSE || strpos($j, 'PRAREMAJA') !== FALSE || strpos($j, 'SMP') !== FALSE || strpos($j, 'MTS') !== FALSE) return 20;
        if (strpos($j, 'REMAJA') !== FALSE || strpos($j, 'SMA') !== FALSE || strpos($j, 'SMK') !== FALSE) return 30;
        if (strpos($j, 'DEWASA') !== FALSE || strpos($j, 'MAHASISWA') !== FALSE || strpos($j, 'UMUM') !== FALSE) return 40;
        if (strpos($j, 'MASTER') !== FALSE || strpos($j, 'VETERAN') !== FALSE) return 50;
        return 99;
    }

    public function get_babak_depth($babak_name)
    {
        $b = strtoupper(trim((string)$babak_name));
        if (strpos($b, 'PERTIGAPULUHDUA') !== FALSE || strpos($b, '1/32') !== FALSE) return 5;
        if (strpos($b, 'PERENAMBELAS') !== FALSE || strpos($b, '1/16') !== FALSE) return 4;
        if (strpos($b, 'PERDELAPAN') !== FALSE || strpos($b, '1/8') !== FALSE) return 3;
        if (strpos($b, 'PEREMPAT') !== FALSE || strpos($b, '1/4') !== FALSE) return 2;
        if (strpos($b, 'SEMI FINAL') !== FALSE || strpos($b, 'SEMIFINAL') !== FALSE) return 1;
        if (strpos($b, 'FINAL') !== FALSE) return 0;
        if (preg_match('/PENYISIHAN\s*\((\d+)\)/', $b, $m)) {
            $slots = (int)$m[1];
            $d = 0;
            while ($slots > 2) {
                $slots = (int)($slots / 2);
                $d++;
            }
            return $d;
        }
        return 1;
    }

    public function sort_partai_by_scheme($partais, $scheme = 'babak_terdalam')
    {
        if (empty($partais)) return array();

        $poolMaxRound   = array();
        $poolMatchCount = array();
        $katMatchCount  = array();
        foreach ($partais as $pt) {
            $kid = (int)$pt->kategori_id;
            $pk  = $kid . '_' . max(1, (int)$pt->pool_no);
            $bo  = max(1, (int)$pt->babak_order);
            if (!isset($poolMaxRound[$pk]) || $bo > $poolMaxRound[$pk]) {
                $poolMaxRound[$pk] = $bo;
            }
            if (!isset($poolMatchCount[$pk])) $poolMatchCount[$pk] = 0;
            $poolMatchCount[$pk]++;
            if (!isset($katMatchCount[$kid])) $katMatchCount[$kid] = 0;
            $katMatchCount[$kid]++;
        }

        if ($scheme === 'batch_sf_final') {
            // Skema Pemasalan Batch: per Jenjang, ambil 3 pool -> mainkan semua Semi Final (dan babak awal jika ada),
            // sisipkan Final langsung (2 peserta) jika batch < 3 pool sebagai jeda istirahat, lalu mainkan Final 3 pool tersebut berurutan!
            $seniPoolItems = array();
            $byJenjang = array();
            foreach ($partais as $pt) {
                $jenis = isset($pt->kat_jenis) ? $pt->kat_jenis : (isset($pt->kategori_jenis) ? $pt->kategori_jenis : '');
                $mb    = isset($pt->kat_model_bagan) ? $pt->kat_model_bagan : (isset($pt->kategori_model_bagan) ? $pt->kategori_model_bagan : 'BATTLE');
                if ($jenis === 'SENI' && strtoupper((string)$mb) !== 'BATTLE') {
                    $seniPoolItems[] = $pt;
                    continue;
                }
                $jName = normalize_jenjang(isset($pt->kat_jenjang) ? $pt->kat_jenjang : (isset($pt->kategori_jenjang) ? $pt->kategori_jenjang : ''));
                $pk = (int)$pt->kategori_id . '_' . max(1, (int)$pt->pool_no);
                if (!isset($byJenjang[$jName])) {
                    $byJenjang[$jName] = array(
                        'jenjang' => $jName,
                        'rank'    => $this->get_jenjang_rank($jName),
                        'pools'   => array(),
                    );
                }
                if (!isset($byJenjang[$jName]['pools'][$pk])) {
                    $kNama = isset($pt->kat_nama) ? $pt->kat_nama : (isset($pt->kategori_nama) ? $pt->kategori_nama : '');
                    $kGen  = strtoupper(trim((string)(isset($pt->kat_gender) ? $pt->kat_gender : (isset($pt->kategori_gender) ? $pt->kategori_gender : ''))));
                    $byJenjang[$jName]['pools'][$pk] = array(
                        'kategori_id' => (int)$pt->kategori_id,
                        'pool_no'     => max(1, (int)$pt->pool_no),
                        'kelas_rank'  => $this->get_kelas_rank($kNama),
                        'gender_rank' => ($kGen === 'PUTRI') ? 1 : 0,
                        'early'       => array(),
                        'sf'          => array(),
                        'final'       => array(),
                        'is_bye_only' => TRUE,
                    );
                }
                $isRowBye = (stripos((string)$pt->sudut_merah_label, 'BYE') !== FALSE || stripos((string)$pt->sudut_biru_label, 'BYE') !== FALSE);
                if (!$isRowBye) {
                    $byJenjang[$jName]['pools'][$pk]['is_bye_only'] = FALSE;
                }
                $depth = $this->get_babak_depth($pt->babak);
                if ($depth === 0) {
                    $byJenjang[$jName]['pools'][$pk]['final'][] = $pt;
                } elseif ($depth === 1) {
                    $byJenjang[$jName]['pools'][$pk]['sf'][] = $pt;
                } else {
                    $byJenjang[$jName]['pools'][$pk]['early'][] = $pt;
                }
            }

            $jenjList = array_values($byJenjang);
            usort($jenjList, function($a, $b) {
                if ($a['rank'] !== $b['rank']) return ($a['rank'] < $b['rank']) ? -1 : 1;
                return strcmp($a['jenjang'], $b['jenjang']);
            });

            $sorted = $this->sort_seni_pool_items($seniPoolItems);
            $batchCounter = 0;

            foreach ($jenjList as $jGrp) {
                $poolList = array_values($jGrp['pools']);
                // Urutkan kelas pemasalan: Under A -> A Putra -> A Putri -> B Putra -> B Putri -> ... -> Open
                usort($poolList, function($a, $b) {
                    if ($a['kelas_rank'] !== $b['kelas_rank']) return ($a['kelas_rank'] < $b['kelas_rank']) ? -1 : 1;
                    if ($a['gender_rank'] !== $b['gender_rank']) return ($a['gender_rank'] < $b['gender_rank']) ? -1 : 1;
                    if ($a['kategori_id'] !== $b['kategori_id']) return ($a['kategori_id'] < $b['kategori_id']) ? -1 : 1;
                    return ($a['pool_no'] < $b['pool_no']) ? -1 : 1;
                });

                // Urutkan dalam tiap babak berdasarkan bracket_pos ASC
                foreach ($poolList as &$pRef) {
                    foreach (array('early', 'sf', 'final') as $bKey) {
                        usort($pRef[$bKey], function($a, $b) {
                            if ((int)$a->babak_order !== (int)$b->babak_order) return ((int)$a->babak_order < (int)$b->babak_order) ? -1 : 1;
                            if ((int)$a->bracket_pos !== (int)$b->bracket_pos) return ((int)$a->bracket_pos < (int)$b->bracket_pos) ? -1 : 1;
                            return ((int)$a->id < (int)$b->id) ? -1 : 1;
                        });
                    }
                }
                unset($pRef);

                // Jalan berurutan mengikuti $poolList (Under A -> A Mini Putra -> A Mini Putri -> A -> B -> ... -> Open)
                // sehingga Final langsung (2 peserta / BYE) SELALU tetap di posisi kelas & pool aslinya,
                // tidak lagi terlempar ke bagian paling akhir jenjang!
                $batch          = array();
                $batchSfCount   = 0;
                $pendingFillers = array(); // Final langsung non-BYE di tengah batch (jadi jeda sebelum Final batch)
                $pendingByes    = array(); // Final BYE di tengah batch (langsung setelah Final batch)

                $flushBatch = function() use (&$sorted, &$batch, &$batchSfCount, &$pendingFillers, &$pendingByes, &$batchCounter) {
                    if (empty($batch) && empty($pendingFillers) && empty($pendingByes)) {
                        return;
                    }
                    $batchCounter++;
                    // 1. Babak lebih awal (jika ada, misal 1/4 Final)
                    foreach ($batch as $bp) {
                        foreach ($bp['early'] as $row) {
                            $row->_batch_id = $batchCounter;
                            $sorted[] = $row;
                        }
                    }
                    // 2. Semua Semi Final dalam batch ini
                    foreach ($batch as $bp) {
                        foreach ($bp['sf'] as $row) {
                            $row->_batch_id = $batchCounter;
                            $sorted[] = $row;
                        }
                    }
                    // 3. Sisipkan Final langsung non-BYE yang muncul di dalam rentang kelas batch ini (sekaligus menambah jeda)
                    foreach ($pendingFillers as $fp) {
                        foreach ($fp['final'] as $fRow) {
                            $fRow->_batch_id = $batchCounter;
                            $sorted[] = $fRow;
                        }
                    }
                    // 4. Final dari pool SF dalam batch ini
                    foreach ($batch as $bp) {
                        foreach ($bp['final'] as $row) {
                            $row->_batch_id = $batchCounter;
                            $sorted[] = $row;
                        }
                    }
                    // 5. Final BYE yang muncul di dalam rentang kelas batch ini
                    foreach ($pendingByes as $bp) {
                        foreach ($bp['final'] as $row) {
                            $row->_batch_id = $batchCounter;
                            $sorted[] = $row;
                        }
                    }
                    $batch          = array();
                    $batchSfCount   = 0;
                    $pendingFillers = array();
                    $pendingByes    = array();
                };

                foreach ($poolList as $p) {
                    $hasSf = (!empty($p['sf']) || !empty($p['early']));
                    if ($hasSf) {
                        $batch[] = $p;
                        $batchSfCount += count($p['sf']) + count($p['early']);

                        // Cukup jeda jika sudah >= 4 partai SF, atau sudah 3 pool dengan minimal 3 partai SF
                        if ($batchSfCount >= 4 || (count($batch) >= 3 && $batchSfCount >= 3)) {
                            $flushBatch();
                        }
                    } else {
                        // Final langsung (2 peserta atau BYE)
                        if (empty($batch)) {
                            // Tidak sedang di tengah batch SF -> langsung tampilkan tepat di urutan kelas & pool aslinya!
                            $batchCounter++;
                            foreach ($p['final'] as $row) {
                                $row->_batch_id = $batchCounter;
                                $sorted[] = $row;
                            }
                        } else {
                            // Sedang di tengah batch SF -> simpan tepat bersama batch ini (tetap di urutan kelasnya)
                            if (!empty($p['is_bye_only'])) {
                                $pendingByes[] = $p;
                            } else {
                                $pendingFillers[] = $p;
                            }
                            // Jika total partai SF + filler non-BYE sudah memberi jeda cukup (>= 3), segera tutup batch
                            if (($batchSfCount + count($pendingFillers)) >= 4 || (count($batch) >= 2 && ($batchSfCount + count($pendingFillers)) >= 3)) {
                                $flushBatch();
                            }
                        }
                    }
                }
                // Tutup sisa batch terakhir di jenjang ini
                $flushBatch();
            }

            return $sorted;
        }

        if ($scheme === 'per_kelas_tuntas') {
            $self = $this;
            usort($partais, function($a, $b) use ($self) {
                $jA = isset($a->kat_jenjang) ? $a->kat_jenjang : (isset($a->kategori_jenjang) ? $a->kategori_jenjang : '');
                $jB = isset($b->kat_jenjang) ? $b->kat_jenjang : (isset($b->kategori_jenjang) ? $b->kategori_jenjang : '');
                $rA = $self->get_jenjang_rank($jA);
                $rB = $self->get_jenjang_rank($jB);
                if ($rA !== $rB) return ($rA < $rB) ? -1 : 1;
                $cmpJenj = strcmp((string)$jA, (string)$jB);
                if ($cmpJenj !== 0) return $cmpJenj;

                $nA = isset($a->kat_nama) ? $a->kat_nama : (isset($a->kategori_nama) ? $a->kategori_nama : '');
                $nB = isset($b->kat_nama) ? $b->kat_nama : (isset($b->kategori_nama) ? $b->kategori_nama : '');
                $krA = $self->get_kelas_rank($nA);
                $krB = $self->get_kelas_rank($nB);
                if ($krA !== $krB) return ($krA < $krB) ? -1 : 1;

                $gA = strtoupper(trim((string)(isset($a->kat_gender) ? $a->kat_gender : (isset($a->kategori_gender) ? $a->kategori_gender : ''))));
                $gB = strtoupper(trim((string)(isset($b->kat_gender) ? $b->kat_gender : (isset($b->kategori_gender) ? $b->kategori_gender : ''))));
                $grA = ($gA === 'PUTRI') ? 1 : 0;
                $grB = ($gB === 'PUTRI') ? 1 : 0;
                if ($grA !== $grB) return ($grA < $grB) ? -1 : 1;

                if ((int)$a->kategori_id !== (int)$b->kategori_id) return ((int)$a->kategori_id < (int)$b->kategori_id) ? -1 : 1;
                if ((int)$a->babak_order !== (int)$b->babak_order) return ((int)$a->babak_order < (int)$b->babak_order) ? -1 : 1;
                if ((int)$a->pool_no !== (int)$b->pool_no) return ((int)$a->pool_no < (int)$b->pool_no) ? -1 : 1;
                if ((int)$a->bracket_pos !== (int)$b->bracket_pos) return ((int)$a->bracket_pos < (int)$b->bracket_pos) ? -1 : 1;
                return ((int)$a->id < (int)$b->id) ? -1 : 1;
            });
            return $partais;
        }

        if ($scheme === 'babak_awal') {
            $seniPoolItems = array();
            $otherItems = array();
            foreach ($partais as $pt) {
                $jenis = isset($pt->kat_jenis) ? $pt->kat_jenis : (isset($pt->kategori_jenis) ? $pt->kategori_jenis : '');
                $mb    = isset($pt->kat_model_bagan) ? $pt->kat_model_bagan : (isset($pt->kategori_model_bagan) ? $pt->kategori_model_bagan : 'BATTLE');
                if ($jenis === 'SENI' && strtoupper((string)$mb) !== 'BATTLE') {
                    $seniPoolItems[] = $pt;
                } else {
                    $otherItems[] = $pt;
                }
            }
            usort($otherItems, function($a, $b) {
                if ((int)$a->babak_order !== (int)$b->babak_order) return ((int)$a->babak_order < (int)$b->babak_order) ? -1 : 1;
                if ((int)$a->kategori_id !== (int)$b->kategori_id) return ((int)$a->kategori_id < (int)$b->kategori_id) ? -1 : 1;
                if ((int)$a->pool_no !== (int)$b->pool_no) return ((int)$a->pool_no < (int)$b->pool_no) ? -1 : 1;
                if ((int)$a->bracket_pos !== (int)$b->bracket_pos) return ((int)$a->bracket_pos < (int)$b->bracket_pos) ? -1 : 1;
                return ((int)$a->id < (int)$b->id) ? -1 : 1;
            });
            return array_merge($this->sort_seni_pool_items($seniPoolItems), $otherItems);
        }

        // Default: 'babak_terdalam' (Prestasi)
        // Urut per tahapan babak dari terdalam -> Final (1/32 -> 1/16 -> 1/8 -> 1/4 -> Semi Final -> Final)
        // Di setiap tahapan, seluruh partai dari 1 (kategori_id, pool_no) dijaga tetap berurutan (bracket_pos ASC)
        // sehingga pasangan PEMENANG PARTAI di babak berikutnya selalu urut berpasangan (misal 23-24, 25-26, 44-45, 46-47 dst).
        $seniPoolItems = array();
        $byDepth = array();
        foreach ($partais as $pt) {
            $jenis = isset($pt->kat_jenis) ? $pt->kat_jenis : (isset($pt->kategori_jenis) ? $pt->kategori_jenis : '');
            $mb    = isset($pt->kat_model_bagan) ? $pt->kat_model_bagan : (isset($pt->kategori_model_bagan) ? $pt->kategori_model_bagan : 'BATTLE');
            $isSeniPool = ($jenis === 'SENI' && strtoupper((string)$mb) !== 'BATTLE');
            if ($isSeniPool) {
                $seniPoolItems[] = $pt;
                continue;
            }
            $depth = $this->get_babak_depth($pt->babak);
            if (!isset($byDepth[$depth])) $byDepth[$depth] = array();
            $byDepth[$depth][] = $pt;
        }

        krsort($byDepth, SORT_NUMERIC); // Terdalam (5, 4, 3, 2, 1, 0)

        $sorted = $this->sort_seni_pool_items($seniPoolItems);
        $poolPrevSeq = array(); // Nomor urut pertama tiap (kategori_id, pool_no) pada babak sebelumnya
        $seqCounter = 0;

        foreach ($byDepth as $depth => $bucket) {
            // Kelompokkan partai di tahapan ini berdasarkan (kategori_id, pool_no)
            $groups = array();
            foreach ($bucket as $row) {
                $pk = (int)$row->kategori_id . '_' . max(1, (int)$row->pool_no);
                if (!isset($groups[$pk])) {
                    $jName = isset($row->kat_jenjang) ? $row->kat_jenjang : (isset($row->kategori_jenjang) ? $row->kategori_jenjang : '');
                    $groups[$pk] = array(
                        'pk'           => $pk,
                        'kategori_id'  => (int)$row->kategori_id,
                        'pool_no'      => max(1, (int)$row->pool_no),
                        'jenjang'      => trim((string)$jName),
                        'jenjang_rank' => $this->get_jenjang_rank($jName),
                        'prev_seq'     => isset($poolPrevSeq[$pk]) ? $poolPrevSeq[$pk] : 0,
                        'is_bye_only'  => TRUE,
                        'items'        => array(),
                    );
                }
                $isRowBye = (stripos((string)$row->sudut_merah_label, 'BYE') !== FALSE || stripos((string)$row->sudut_biru_label, 'BYE') !== FALSE);
                if (!$isRowBye) {
                    $groups[$pk]['is_bye_only'] = FALSE;
                }
                $groups[$pk]['items'][] = $row;
            }

            // Di dalam tiap grup (kelas/pool), urutkan berdasarkan posisi bagan (bracket_pos ASC)
            foreach ($groups as &$grp) {
                usort($grp['items'], function($a, $b) {
                    if ((int)$a->bracket_pos !== (int)$b->bracket_pos) {
                        return ((int)$a->bracket_pos < (int)$b->bracket_pos) ? -1 : 1;
                    }
                    return ((int)$a->id < (int)$b->id) ? -1 : 1;
                });
            }
            unset($grp);

            $groupList = array_values($groups);
            usort($groupList, function($a, $b) use ($poolMatchCount, $katMatchCount) {
                // Urut berdasar jenjang terlebih dahulu (termasuk BYE tetap berada di jenjangnya masing-masing)
                if ($a['jenjang_rank'] !== $b['jenjang_rank']) {
                    return ($a['jenjang_rank'] < $b['jenjang_rank']) ? -1 : 1;
                }
                $cmpJenj = strcmp($a['jenjang'], $b['jenjang']);
                if ($cmpJenj !== 0) return $cmpJenj;

                // Tetap jaga urutan pool asli meskipun BYE (tidak dipindah ke akhir jenjang)

                // Di dalam jenjang yang sama: kelas baru di babak ini duluan, lalu lanjutan dari babak sebelumnya urut naik
                $hasPrevA = ($a['prev_seq'] > 0) ? 1 : 0;
                $hasPrevB = ($b['prev_seq'] > 0) ? 1 : 0;
                if ($hasPrevA !== $hasPrevB) return ($hasPrevA < $hasPrevB) ? -1 : 1;
                if ($hasPrevA === 1 && $a['prev_seq'] !== $b['prev_seq']) {
                    return ($a['prev_seq'] < $b['prev_seq']) ? -1 : 1;
                }

                // Untuk kelas baru di babak ini: jumlah partai di babak ini terbanyak dulu, lalu total peserta terbanyak
                $stageCntA = count($a['items']);
                $stageCntB = count($b['items']);
                if ($stageCntA !== $stageCntB) return ($stageCntB > $stageCntA) ? 1 : -1;

                $cntA = isset($poolMatchCount[$a['pk']]) ? $poolMatchCount[$a['pk']] : 0;
                $cntB = isset($poolMatchCount[$b['pk']]) ? $poolMatchCount[$b['pk']] : 0;
                if ($cntA !== $cntB) return ($cntB > $cntA) ? 1 : -1;

                $kCntA = isset($katMatchCount[$a['kategori_id']]) ? $katMatchCount[$a['kategori_id']] : 0;
                $kCntB = isset($katMatchCount[$b['kategori_id']]) ? $katMatchCount[$b['kategori_id']] : 0;
                if ($kCntA !== $kCntB) return ($kCntB > $kCntA) ? 1 : -1;

                if ($a['kategori_id'] !== $b['kategori_id']) return ($a['kategori_id'] < $b['kategori_id']) ? -1 : 1;
                return ($a['pool_no'] < $b['pool_no']) ? -1 : 1;
            });

            foreach ($groupList as $grp) {
                $firstSeqInStage = 0;
                foreach ($grp['items'] as $row) {
                    $seqCounter++;
                    if ($firstSeqInStage === 0) $firstSeqInStage = $seqCounter;
                    $sorted[] = $row;
                }
                // Catat nomor urut pertama grup ini di tahapan ini untuk mengurutkan tahapan berikutnya
                $poolPrevSeq[$grp['pk']] = $firstSeqInStage;
            }
        }

        return $sorted;
    }

    /* ============================================================
       TAHAP 2: ENGINE GENERATE JADWAL (GREEDY + LOAD BALANCE + ANTI-BENTROK)
       ============================================================ */
    public function generate_jadwal($turnamen_id, $opts = array())
    {
        $tid = (int)$turnamen_id;
        $hari = max(1, (int)(isset($opts['hari']) ? $opts['hari'] : 1));
        $sesi = !empty($opts['sesi']) ? trim($opts['sesi']) : 'Pagi';
        $numbering = (!empty($opts['numbering']) && $opts['numbering'] === 'global') ? 'global' : 'per_gelanggang';
        $min_gap_menit = max(0, (int)(isset($opts['min_gap_menit']) ? $opts['min_gap_menit'] : 15));
        $scheme = !empty($opts['schedule_scheme']) ? strtolower(trim((string)$opts['schedule_scheme'])) : 'babak_terdalam';
        if (!in_array($scheme, array('babak_terdalam', 'batch_sf_final', 'per_kelas_tuntas', 'babak_awal'), TRUE)) {
            $scheme = 'babak_terdalam';
        }

        $gelanggangs = $this->db->where(array('turnamen_id' => $tid, 'aktif' => 1))->order_by('kode', 'ASC')->get('ps_gelanggang')->result();
        if (empty($gelanggangs)) {
            return array('ok' => FALSE, 'msg' => 'Belum ada gelanggang aktif. Tambahkan gelanggang terlebih dahulu.');
        }

        // Ambil semua partai unlocked urut Topological (babak_order ASC)
        $this->db
            ->select('pt.*, k.nama AS kat_nama, k.gender AS kat_gender, k.jenis AS kat_jenis, k.jenjang AS kat_jenjang, k.durasi_menit AS kat_durasi, k.model_bagan AS kat_model_bagan')
            ->from('ps_partai pt')
            ->join('ps_kategori k', 'k.id = pt.kategori_id', 'left')
            ->where('pt.turnamen_id', $tid)
            ->where('pt.is_locked', 0);

        if (!empty($opts['kategori_id'])) {
            if (is_array($opts['kategori_id'])) {
                $ids = array_values(array_filter(array_map('intval', $opts['kategori_id'])));
                if (!empty($ids)) {
                    $this->db->where_in('pt.kategori_id', $ids);
                }
            } else {
                $this->db->where('pt.kategori_id', (int)$opts['kategori_id']);
            }
        }
        if (!empty($opts['jenjang'])) {
            $this->db->where('k.jenjang', trim((string)$opts['jenjang']));
        }
        if (!empty($opts['gender'])) {
            $this->db->where('k.gender', trim((string)$opts['gender']));
        }
        if (!empty($opts['kategori_lomba'])) {
            $kl = strtoupper(trim((string)$opts['kategori_lomba']));
            $this->db->where("UPPER(TRIM(COALESCE(NULLIF(TRIM(k.kategori_lomba), ''), CASE WHEN k.jenis = 'SENI' THEN 'JURUS' ELSE 'TANDING' END))) = " . $this->db->escape($kl), NULL, FALSE);
        }
        if (!empty($opts['kategori_jenis'])) {
            $kj = strtoupper(trim((string)$opts['kategori_jenis']));
            if ($kj === 'SENI') {
                $this->db->where('k.jenis', 'SENI');
            } elseif ($kj === 'TANDING') {
                $this->db->where('k.jenis !=', 'SENI');
            } else {
                $this->db->where("UPPER(TRIM(COALESCE(NULLIF(TRIM(k.kategori_lomba), ''), CASE WHEN k.jenis = 'SENI' THEN 'JURUS' ELSE 'TANDING' END))) = " . $this->db->escape($kj), NULL, FALSE);
            }
        }
        if (!empty($opts['level'])) {
            $lvl = strtoupper(trim((string)$opts['level']));
            if ($lvl === 'PRESTASI') {
                $this->db->group_start()
                    ->where('k.jenis', 'TANDING_PRESTASI')
                    ->or_where("UPPER(k.sub_kategori) = 'PRESTASI'", null, FALSE)
                    ->group_end();
            } elseif ($lvl === 'PEMULA') {
                $this->db->where('k.jenis !=', 'TANDING_PRESTASI');
                $this->db->group_start()
                    ->where('k.sub_kategori IS NULL', null, FALSE)
                    ->or_where("UPPER(k.sub_kategori) != 'PRESTASI'", null, FALSE)
                    ->group_end();
            }
        }

        $partais = $this->db
            ->order_by('pt.babak_order', 'ASC')
            ->order_by('k.jenis', 'ASC')
            ->order_by('k.jenjang', 'ASC')
            ->order_by('pt.kategori_id', 'ASC')
            ->order_by('pt.pool_no', 'ASC')
            ->order_by('pt.id', 'ASC')
            ->get()
            ->result();

        if (empty($partais)) {
            return array('ok' => FALSE, 'msg' => 'Tidak ada partai yang bisa dijadwalkan. Jalankan Lotting terlebih dahulu.');
        }

        // Urutkan partai sesuai skema penjadwalan (babak_terdalam / per_kelas_tuntas / babak_awal)
        $partais = $this->sort_partai_by_scheme($partais, $scheme);

        // Bangun unit penjadwalan:
        // - Jurus model POOL selalu 1 unit utuh per (kategori_id, pool_no)
        // - Skema per_kelas_tuntas mengelompokkan 1 kelas (Tanding/Battle) sebagai 1 unit agar Semi Final & Final di gelanggang sama
        $units = array();
        $groupUnitIdx = array();
        foreach ($partais as $pt) {
            $isSeniPool = ($pt->kat_jenis === 'SENI' && strtoupper((string)$pt->kat_model_bagan) !== 'BATTLE');
            if ($isSeniPool) {
                $ukey = 'pool_' . $pt->kategori_id . '_' . $pt->pool_no;
                if (!isset($groupUnitIdx[$ukey])) {
                    $groupUnitIdx[$ukey] = count($units);
                    $units[] = array(
                        'kat_jenis'   => $pt->kat_jenis,
                        'kat_jenjang' => $pt->kat_jenjang,
                        'items'       => array(),
                    );
                }
                $units[$groupUnitIdx[$ukey]]['items'][] = $pt;
            } elseif ($scheme === 'batch_sf_final' && !empty($pt->_batch_id)) {
                $ukey = 'batch_' . $pt->_batch_id;
                if (!isset($groupUnitIdx[$ukey])) {
                    $groupUnitIdx[$ukey] = count($units);
                    $units[] = array(
                        'kat_jenis'   => $pt->kat_jenis,
                        'kat_jenjang' => $pt->kat_jenjang,
                        'items'       => array(),
                    );
                }
                $units[$groupUnitIdx[$ukey]]['items'][] = $pt;
            } elseif ($scheme === 'per_kelas_tuntas') {
                $ukey = 'kat_' . $pt->kategori_id;
                if (!isset($groupUnitIdx[$ukey])) {
                    $groupUnitIdx[$ukey] = count($units);
                    $units[] = array(
                        'kat_jenis'   => $pt->kat_jenis,
                        'kat_jenjang' => $pt->kat_jenjang,
                        'items'       => array(),
                    );
                }
                $units[$groupUnitIdx[$ukey]]['items'][] = $pt;
            } else {
                $units[] = array(
                    'kat_jenis'   => $pt->kat_jenis,
                    'kat_jenjang' => $pt->kat_jenjang,
                    'items'       => array($pt),
                );
            }
        }

        // Hitung beban awal dari partai yang dikunci (locked)
        $arena_load = array();
        $arena_count = array();
        $arena_start_ts = array();
        foreach ($gelanggangs as $g) {
            $gid = (int)$g->id;
            $arena_load[$gid] = 0;
            $arena_count[$gid] = 0;
            $arena_start_ts[$gid] = strtotime('1970-01-01 ' . ($g->jam_mulai ?: '08:00:00'));
        }

        $locked = $this->db
            ->select('pt.gelanggang_id, k.durasi_menit')
            ->from('ps_partai pt')
            ->join('ps_kategori k', 'k.id = pt.kategori_id', 'left')
            ->where(array('pt.turnamen_id' => $tid, 'pt.is_locked' => 1))
            ->get()
            ->result();
        foreach ($locked as $lk) {
            $gid = (int)$lk->gelanggang_id;
            if (isset($arena_load[$gid])) {
                $arena_load[$gid] += max(1, (int)$lk->durasi_menit);
                $arena_count[$gid]++;
            }
        }

        // Lacak waktu main terakhir tiap atlet (nama lower) untuk anti-bentrok
        $athlete_last_end = array();
        $assigned_by_arena = array();
        foreach ($gelanggangs as $g) {
            $assigned_by_arena[(int)$g->id] = array();
        }

        foreach ($units as $unit) {
            $eligible = array();
            foreach ($gelanggangs as $g) {
                $okJenis = ($g->jenis_izinkan === 'ALL' || stripos($g->jenis_izinkan, (string)$unit['kat_jenis']) !== FALSE);
                $okJenj  = ($g->jenjang_izinkan === 'ALL' || stripos($g->jenjang_izinkan, (string)$unit['kat_jenjang']) !== FALSE);
                if ($okJenis && $okJenj) {
                    $eligible[] = $g;
                }
            }
            if (empty($eligible)) {
                $eligible = $gelanggangs;
            }

            // Kumpulkan daftar atlet dalam unit ini untuk cek anti-bentrok
            $unitAthletes = array();
            $unitDurasi = 0;
            foreach ($unit['items'] as $pt) {
                $unitDurasi += max(1, (int)($pt->kat_durasi ?: 5));
                if (!empty($pt->sudut_biru_label) && stripos($pt->sudut_biru_label, 'Pemenang') === FALSE && stripos($pt->sudut_biru_label, 'BYE') === FALSE) {
                    $unitAthletes[] = strtolower(trim($pt->sudut_biru_label));
                }
                if (!empty($pt->sudut_merah_label) && stripos($pt->sudut_merah_label, 'Pemenang') === FALSE && stripos($pt->sudut_merah_label, 'BYE') === FALSE && stripos($pt->sudut_merah_label, 'Penampilan') === FALSE) {
                    $unitAthletes[] = strtolower(trim($pt->sudut_merah_label));
                }
            }

            // Pilih gelanggang dengan skor penalti terendah (Load Balancing + Anti-Bentrok Atlet lintas Tanding & Jurus)
            $bestGid = (int)$eligible[0]->id;
            $bestScore = PHP_INT_MAX;

            foreach ($eligible as $g) {
                $gid = (int)$g->id;
                $startMin = $arena_load[$gid];
                $penalty = $startMin; // Load balancing base

                foreach ($unitAthletes as $ath) {
                    if (isset($athlete_last_end[$ath])) {
                        $gap = $startMin - $athlete_last_end[$ath];
                        if ($gap < $min_gap_menit) {
                            $penalty += ($min_gap_menit - $gap) * 10 + 100;
                        }
                    }
                }

                if ($penalty < $bestScore) {
                    $bestScore = $penalty;
                    $bestGid = $gid;
                }
            }

            foreach ($unit['items'] as $pt) {
                $durasi = max(1, (int)($pt->kat_durasi ?: 5));
                $startMin = $arena_load[$bestGid];
                $arena_load[$bestGid] += $durasi;
                $arena_count[$bestGid]++;

                $a1 = (!empty($pt->sudut_biru_label) && stripos($pt->sudut_biru_label, 'Pemenang') === FALSE && stripos($pt->sudut_biru_label, 'BYE') === FALSE)
                    ? strtolower(trim($pt->sudut_biru_label)) : '';
                $a2 = (!empty($pt->sudut_merah_label) && stripos($pt->sudut_merah_label, 'Pemenang') === FALSE && stripos($pt->sudut_merah_label, 'BYE') === FALSE && stripos($pt->sudut_merah_label, 'Penampilan') === FALSE)
                    ? strtolower(trim($pt->sudut_merah_label)) : '';

                if ($a1) $athlete_last_end[$a1] = $startMin + $durasi;
                if ($a2) $athlete_last_end[$a2] = $startMin + $durasi;

                $assigned_by_arena[$bestGid][] = array(
                    'id'        => (int)$pt->id,
                    'durasi'    => $durasi,
                    'start_min' => $startMin,
                );
            }
        }

        // Simpan ke database dengan nomor partai & estimasi jam
        $globalNo = 1;
        $scheduledCount = 0;
        foreach ($gelanggangs as $g) {
            $gid = (int)$g->id;
            $localNo = 1;
            $cumMin = 0;
            $baseTs = $arena_start_ts[$gid];

            foreach ($assigned_by_arena[$gid] as $idx => $item) {
                $noPartai = ($numbering === 'global') ? $globalNo++ : $localNo++;
                $jamStr = date('H:i', $baseTs + ($cumMin * 60));
                $cumMin += $item['durasi'];

                $this->db->where('id', $item['id'])->update('ps_partai', array(
                    'gelanggang_id' => $gid,
                    'hari'          => $hari,
                    'sesi'          => $sesi,
                    'no_partai'     => $noPartai,
                    'urutan'        => $idx + 1,
                    'estimasi_jam'  => $jamStr,
                    'status'        => 'terjadwal',
                ));
                $scheduledCount++;
            }
        }

        return array('ok' => TRUE, 'scheduled' => $scheduledCount, 'arenas' => count($gelanggangs));
    }

    public function get_partai($turnamen_id, $filter = array())
    {
        $this->db
            ->select('pt.*, k.nama AS kategori_nama, k.kategori_lomba AS kategori_lomba, k.jenis AS kategori_jenis, k.jenjang AS kategori_jenjang, k.gender AS kategori_gender, k.sub_kategori AS kategori_sub, k.model_bagan AS kategori_model_bagan, k.durasi_menit, g.nama AS gelanggang_nama, g.kode AS gelanggang_kode, p_b.nama AS biru_nama_asli, kt_b.nama AS biru_kontingen_nama, kt_b.singkatan AS biru_kontingen_singkatan, p_m.nama AS merah_nama_asli, kt_m.nama AS merah_kontingen_nama, kt_m.singkatan AS merah_kontingen_singkatan')
            ->from('ps_partai pt')
            ->join('ps_kategori k', 'k.id = pt.kategori_id', 'left')
            ->join('ps_gelanggang g', 'g.id = pt.gelanggang_id', 'left')
            ->join('ps_peserta p_b', 'p_b.id = pt.sudut_biru_id', 'left')
            ->join('ps_kontingen kt_b', 'kt_b.id = p_b.kontingen_id', 'left')
            ->join('ps_peserta p_m', 'p_m.id = pt.sudut_merah_id', 'left')
            ->join('ps_kontingen kt_m', 'kt_m.id = p_m.kontingen_id', 'left')
            ->where('pt.turnamen_id', (int)$turnamen_id);

        if (!empty($filter['kategori_lomba'])) {
            $kl = strtoupper(trim((string)$filter['kategori_lomba']));
            $this->db->where("UPPER(TRIM(COALESCE(NULLIF(TRIM(k.kategori_lomba), ''), CASE WHEN k.jenis = 'SENI' THEN 'JURUS' ELSE 'TANDING' END))) = " . $this->db->escape($kl), NULL, FALSE);
        }
        if (!empty($filter['kategori_id'])) {
            if (is_array($filter['kategori_id'])) {
                $ids = array_values(array_filter(array_map('intval', $filter['kategori_id'])));
                if (!empty($ids)) {
                    $this->db->where_in('pt.kategori_id', $ids);
                } else {
                    return array();
                }
            } else {
                $this->db->where('pt.kategori_id', (int)$filter['kategori_id']);
            }
        }
        if (!empty($filter['jenjang'])) {
            if (is_array($filter['jenjang'])) {
                $this->db->where_in('k.jenjang', $filter['jenjang']);
            } else {
                $this->db->where('k.jenjang', trim((string)$filter['jenjang']));
            }
        }
        if (!empty($filter['gender'])) {
            $this->db->where('k.gender', trim((string)$filter['gender']));
        }
        if (!empty($filter['kategori_jenis'])) {
            $kj = strtoupper(trim((string)$filter['kategori_jenis']));
            if ($kj === 'SENI') {
                $this->db->where('k.jenis', 'SENI');
            } elseif ($kj === 'TANDING') {
                $this->db->where('k.jenis !=', 'SENI');
            } else {
                $this->db->where("UPPER(TRIM(COALESCE(NULLIF(TRIM(k.kategori_lomba), ''), CASE WHEN k.jenis = 'SENI' THEN 'JURUS' ELSE 'TANDING' END))) = " . $this->db->escape($kj), NULL, FALSE);
            }
        }
        if (!empty($filter['level'])) {
            $lvl = strtoupper(trim((string)$filter['level']));
            if ($lvl === 'PRESTASI') {
                $this->db->group_start()
                    ->where('k.jenis', 'TANDING_PRESTASI')
                    ->or_where("UPPER(k.sub_kategori) = 'PRESTASI'", null, FALSE)
                    ->group_end();
            } elseif ($lvl === 'PEMULA') {
                $this->db->where('k.jenis !=', 'TANDING_PRESTASI');
                $this->db->group_start()
                    ->where('k.sub_kategori IS NULL', null, FALSE)
                    ->or_where("UPPER(k.sub_kategori) != 'PRESTASI'", null, FALSE)
                    ->group_end();
            }
        }
        if (!empty($filter['gelanggang_id'])) {
            $this->db->where('pt.gelanggang_id', (int)$filter['gelanggang_id']);
        }
        if (!empty($filter['only_scheduled'])) {
            $this->db->where('pt.gelanggang_id IS NOT NULL', null, FALSE);
        }

        return $this->db
            ->order_by('g.kode', 'ASC')
            ->order_by('pt.urutan', 'ASC')
            ->order_by('pt.no_partai', 'ASC')
            ->order_by('pt.babak_order', 'ASC')
            ->order_by('pt.bracket_pos', 'ASC')
            ->order_by('pt.id', 'ASC')
            ->get()
            ->result();
    }

    public function get_dual_jurus_jenjang($turnamen_id)
    {
        $rows = $this->db
            ->select('k.jenjang, k.sub_kategori')
            ->distinct()
            ->from('ps_partai pt')
            ->join('ps_kategori k', 'k.id = pt.kategori_id', 'inner')
            ->where('pt.turnamen_id', (int)$turnamen_id)
            ->where('k.jenis', 'SENI')
            ->get()
            ->result();
        $flags = array();
        foreach ($rows as $r) {
            $jenj = strtoupper(preg_replace('/\s+/', ' ', trim((string)$r->jenjang)));
            $sub  = strtoupper(trim((string)$r->sub_kategori));
            $lvl  = ($sub === 'PRESTASI') ? 'PRESTASI' : 'PEMASALAN';
            if (!isset($flags[$jenj])) $flags[$jenj] = array();
            $flags[$jenj][$lvl] = TRUE;
        }
        $dual = array();
        foreach ($flags as $jenj => $lvls) {
            if (!empty($lvls['PRESTASI']) && !empty($lvls['PEMASALAN'])) {
                $dual[$jenj] = TRUE;
            }
        }
        return $dual;
    }

    public function reorder_partai_in_gelanggang($turnamen_id, $gelanggang_id, $ordered_ids)
    {
        $tid = (int)$turnamen_id;
        $gid = (int)$gelanggang_id;
        $g = $this->db->get_where('ps_gelanggang', array('id' => $gid, 'turnamen_id' => $tid))->row();
        $baseTs = $g ? strtotime('1970-01-01 ' . ($g->jam_mulai ?: '08:00:00')) : strtotime('1970-01-01 08:00:00');

        $cumMin = 0;
        $no = 1;
        foreach ($ordered_ids as $pid) {
            $pid = (int)$pid;
            $row = $this->db
                ->select('pt.id, k.durasi_menit')
                ->from('ps_partai pt')
                ->join('ps_kategori k', 'k.id = pt.kategori_id', 'left')
                ->where(array('pt.id' => $pid, 'pt.turnamen_id' => $tid))
                ->get()
                ->row();
            if (!$row) continue;

            $jamStr = date('H:i', $baseTs + ($cumMin * 60));
            $cumMin += max(1, (int)($row->durasi_menit ?: 5));

            $this->db->where('id', $pid)->update('ps_partai', array(
                'gelanggang_id' => $gid,
                'urutan'        => $no,
                'no_partai'     => $no,
                'estimasi_jam'  => $jamStr,
                'status'        => 'terjadwal',
            ));
            $no++;
        }
        return TRUE;
    }

    public function toggle_lock($turnamen_id, $partai_id)
    {
        $row = $this->db->get_where('ps_partai', array('id' => (int)$partai_id, 'turnamen_id' => (int)$turnamen_id))->row();
        if (!$row) return FALSE;
        $next = $row->is_locked ? 0 : 1;
        $this->db->where('id', (int)$partai_id)->update('ps_partai', array('is_locked' => $next));
        return $next;
    }

    public function reset_lotting($turnamen_id, $kategori_id = null, $filter = array())
    {
        $tid = (int)$turnamen_id;
        $hasFilter = !empty($kategori_id) || !empty($filter['jenjang']) || !empty($filter['level']) || !empty($filter['kategori_jenis']) || !empty($filter['kategori_lomba']) || !empty($filter['gender']);
        if (!$hasFilter) {
            return $this->db->where('turnamen_id', $tid)->delete('ps_partai');
        }

        $this->db->select('id')->from('ps_kategori')->where('turnamen_id', $tid);
        if ($kategori_id) {
            if (is_array($kategori_id)) {
                $ids = array_values(array_filter(array_map('intval', $kategori_id)));
                if (!empty($ids)) {
                    $this->db->where_in('id', $ids);
                } else {
                    return 0;
                }
            } else {
                $this->db->where('id', (int)$kategori_id);
            }
        }
        if (!empty($filter['jenjang'])) {
            if (is_array($filter['jenjang'])) {
                $this->db->where_in('jenjang', $filter['jenjang']);
            } else {
                $this->db->where('jenjang', trim((string)$filter['jenjang']));
            }
        }
        if (!empty($filter['gender'])) {
            $this->db->where('gender', trim((string)$filter['gender']));
        }
        if (!empty($filter['kategori_lomba'])) {
            $kl = strtoupper(trim((string)$filter['kategori_lomba']));
            $this->db->where("UPPER(TRIM(COALESCE(NULLIF(TRIM(kategori_lomba), ''), CASE WHEN jenis = 'SENI' THEN 'JURUS' ELSE 'TANDING' END))) = " . $this->db->escape($kl), NULL, FALSE);
        }
        if (!empty($filter['kategori_jenis'])) {
            $kj = strtoupper(trim((string)$filter['kategori_jenis']));
            if ($kj === 'SENI') {
                $this->db->where('jenis', 'SENI');
            } elseif ($kj === 'TANDING') {
                $this->db->where('jenis !=', 'SENI');
            } else {
                $this->db->where("UPPER(TRIM(COALESCE(NULLIF(TRIM(kategori_lomba), ''), CASE WHEN jenis = 'SENI' THEN 'JURUS' ELSE 'TANDING' END))) = " . $this->db->escape($kj), NULL, FALSE);
            }
        }
        if (!empty($filter['level'])) {
            $lvl = strtoupper(trim((string)$filter['level']));
            if ($lvl === 'PRESTASI') {
                $this->db->group_start()
                    ->where('jenis', 'TANDING_PRESTASI')
                    ->or_where("UPPER(sub_kategori) = 'PRESTASI'", null, FALSE)
                    ->group_end();
            } elseif ($lvl === 'PEMULA') {
                $this->db->where('jenis !=', 'TANDING_PRESTASI');
                $this->db->group_start()
                    ->where('sub_kategori IS NULL', null, FALSE)
                    ->or_where("UPPER(sub_kategori) != 'PRESTASI'", null, FALSE)
                    ->group_end();
            }
        }
        $rows = $this->db->get()->result();
        if (empty($rows)) return 0;

        $ids = array();
        foreach ($rows as $r) $ids[] = (int)$r->id;

        $this->db->where('turnamen_id', $tid)->where_in('kategori_id', $ids)->delete('ps_partai');
        return count($ids);
    }

    public function reset_jadwal($turnamen_id)
    {
        $tid = (int)$turnamen_id;
        // Hapus konfigurasi pembagian saja, pertahankan custom rumpun_json
        $this->db->where('turnamen_id', $tid)->update('ps_kelola_config', array(
            'assignments_json' => null,
            'opts_json'        => null,
        ));
        return $this->db->where(array('turnamen_id' => $tid, 'is_locked' => 0))
            ->update('ps_partai', array(
                'gelanggang_id' => null,
                'no_partai'     => null,
                'urutan'        => 0,
                'estimasi_jam'  => null,
                'status'        => 'terundi',
            ));
    }

    public function apply_scheme_to_scheduled($turnamen_id, $scheme = 'babak_terdalam', $filter = array(), $numbering = 'per_gelanggang')
    {
        $tid = (int)$turnamen_id;

        // Jika sudah ada konfigurasi Master Kelola Jadwal, terapkan ulang agar pembagian gelanggang,
        // konfigurasi penomoran Jurus/Tanding, dan skema per level/jenjang tetap sinkron 100%.
        $savedCfg = $this->get_kelola_config($tid);
        if ($savedCfg && !empty($savedCfg['assignments'])) {
            $res = $this->reapply_saved_kelola_config($tid);
            return ($res && !empty($res['scheduled'])) ? (int)$res['scheduled'] : 0;
        }

        $filter['only_scheduled'] = TRUE;
        $rows = $this->get_partai($tid, $filter);
        if (empty($rows)) {
            return 0;
        }

        $schemeMap = $this->get_scheme_config($tid);

        // Kelompokkan partai terjadwal per gelanggang
        $byArena = array();
        foreach ($rows as $r) {
            $gid = (int)$r->gelanggang_id;
            if ($gid <= 0) continue;
            if (!isset($byArena[$gid])) $byArena[$gid] = array();
            $byArena[$gid][] = $r;
        }

        $gelanggangs = $this->db->where('turnamen_id', $tid)->order_by('kode', 'ASC')->get('ps_gelanggang')->result();
        $arenaStart = array();
        foreach ($gelanggangs as $g) {
            $arenaStart[(int)$g->id] = strtotime('1970-01-01 ' . ($g->jam_mulai ?: '08:00:00'));
        }

        $rumpunCfg   = $this->get_rumpun_config($tid);
        $rumpunList  = $rumpunCfg['rumpuns'];
        $jenjToRmp   = $rumpunCfg['jenjang_to_rumpun'];
        $rumpunOrder = array();
        $rumpunModeMap = array();
        foreach ($rumpunList as $rmp) {
            $rumpunOrder[] = $rmp['id'];
            $rumpunModeMap[$rmp['id']] = isset($rmp['urutan_jenjang']) ? $rmp['urutan_jenjang'] : 'pisah_jenjang';
        }
        $rumpunOrder[] = 'OTHER';

        $globalNo = 1;
        $updated = 0;
        foreach ($gelanggangs as $g) {
            $gid = (int)$g->id;
            if (empty($byArena[$gid])) continue;

            $byRumpun = array();
            foreach ($byArena[$gid] as $rItem) {
                $jKey = strtoupper(preg_replace('/\s+/', ' ', trim((string)$rItem->kategori_jenjang)));
                $rmpId = isset($jenjToRmp[$jKey]) ? $jenjToRmp[$jKey]['id'] : 'OTHER';
                if (!isset($byRumpun[$rmpId])) $byRumpun[$rmpId] = array();
                $byRumpun[$rmpId][] = $rItem;
            }

            $sortedArena = array();
            foreach ($rumpunOrder as $rmpId) {
                if (empty($byRumpun[$rmpId])) continue;
                $rmpMode = isset($rumpunModeMap[$rmpId]) ? $rumpunModeMap[$rmpId] : 'pisah_jenjang';
                if ($rmpMode === 'gabung_babak') {
                    $jurusRows = array();
                    $tandingRows = array();
                    foreach ($byRumpun[$rmpId] as $rItem) {
                        if ($rItem->kategori_jenis === 'SENI') $jurusRows[] = $rItem;
                        else $tandingRows[] = $rItem;
                    }
                    $partSorted = array_merge(
                        $this->sort_partai_by_scheme($jurusRows, 'babak_terdalam'),
                        $this->sort_partai_by_scheme($tandingRows, 'babak_terdalam')
                    );
                } else {
                    $partSorted = $this->sort_partai_by_scheme_map($byRumpun[$rmpId], $schemeMap);
                }
                foreach ($partSorted as $ps) {
                    $sortedArena[] = $ps;
                }
            }

            $localNo = 1;
            $cumMin = 0;
            $baseTs = isset($arenaStart[$gid]) ? $arenaStart[$gid] : strtotime('1970-01-01 08:00:00');

            foreach ($sortedArena as $idx => $item) {
                $noPartai = ($numbering === 'global') ? $globalNo++ : $localNo++;
                $jamStr = date('H:i', $baseTs + ($cumMin * 60));
                $cumMin += max(1, (int)($item->durasi_menit ?: 5));

                $this->db->where('id', (int)$item->id)->update('ps_partai', array(
                    'urutan'       => $idx + 1,
                    'no_partai'    => $noPartai,
                    'estimasi_jam' => $jamStr,
                ));
                $updated++;
            }
        }
        return $updated;
    }

    /* ============================================================
       MASTER KELOLA JADWAL: JUMLAH GELANGGANG, BLOK, REKOMENDASI & PENOMORAN
       ============================================================ */
    public function sync_gelanggang_count($turnamen_id, $target_count)
    {
        $tid = (int)$turnamen_id;
        $target = max(1, min(20, (int)$target_count));

        $existing = $this->db->where('turnamen_id', $tid)->order_by('id', 'ASC')->get('ps_gelanggang')->result();
        // Urutkan natural berdasarkan angka kode (G1, G2, ..., G10)
        usort($existing, function($a, $b) {
            return strnatcasecmp((string)$a->kode, (string)$b->kode);
        });

        $deactivatedIds = array();
        $activeCount = 0;

        foreach ($existing as $idx => $g) {
            $num = $idx + 1;
            if ($num <= $target) {
                $this->db->where('id', (int)$g->id)->update('ps_gelanggang', array('aktif' => 1));
                $activeCount++;
            } else {
                $this->db->where('id', (int)$g->id)->update('ps_gelanggang', array('aktif' => 0));
                $deactivatedIds[] = (int)$g->id;
            }
        }

        // Tambahkan gelanggang baru jika masih kurang dari target
        for ($i = count($existing) + 1; $i <= $target; $i++) {
            $kode = 'G' . $i;
            $this->db->insert('ps_gelanggang', array(
                'turnamen_id'     => $tid,
                'nama'            => 'Gelanggang ' . $i,
                'kode'            => $kode,
                'jenis_izinkan'   => 'ALL',
                'jenjang_izinkan' => 'ALL',
                'jam_mulai'       => '08:00:00',
                'aktif'           => 1,
            ));
            $activeCount++;
        }

        // Kosongkan jadwal partai unlocked dari gelanggang yang dinonaktifkan
        if (!empty($deactivatedIds)) {
            $this->db->where('turnamen_id', $tid)
                ->where('is_locked', 0)
                ->where_in('gelanggang_id', $deactivatedIds)
                ->update('ps_partai', array(
                    'gelanggang_id' => null,
                    'no_partai'     => null,
                    'urutan'        => 0,
                    'estimasi_jam'  => null,
                    'status'        => 'terundi',
                ));
        }

        return $activeCount;
    }

    public function get_classification_blocks($turnamen_id)
    {
        $tid = (int)$turnamen_id;
        $rows = $this->db
            ->select('pt.id, pt.gelanggang_id, k.jenis, k.sub_kategori, k.jenjang, k.durasi_menit')
            ->from('ps_partai pt')
            ->join('ps_kategori k', 'k.id = pt.kategori_id', 'inner')
            ->where('pt.turnamen_id', $tid)
            ->get()
            ->result();

        $blocks = array();
        foreach ($rows as $r) {
            $katGroup   = ($r->jenis === 'SENI') ? 'SENI' : 'TANDING';
            $isPrestasi = ($r->jenis === 'TANDING_PRESTASI') || (strtoupper((string)$r->sub_kategori) === 'PRESTASI');
            $level      = $isPrestasi ? 'PRESTASI' : 'PEMULA';
            $jenjang    = trim((string)$r->jenjang);
            $key        = $katGroup . '|' . $level . '|' . $jenjang;

            if (!isset($blocks[$key])) {
                $blocks[$key] = array(
                    'key'            => $key,
                    'kat_group'      => $katGroup,
                    'level'          => $level,
                    'jenjang'        => $jenjang,
                    'jenjang_rank'   => $this->get_jenjang_rank($jenjang),
                    'label'          => ($katGroup === 'SENI' ? 'Jurus' : 'Tanding') . ' ' . ($level === 'PRESTASI' ? 'Prestasi' : 'Pemasalan') . ' — ' . $jenjang,
                    'total_partai'   => 0,
                    'total_menit'    => 0,
                    'arena_counts'   => array(),
                );
            }
            $blocks[$key]['total_partai']++;
            $blocks[$key]['total_menit'] += max(1, (int)($r->durasi_menit ?: 5));
            $gid = !empty($r->gelanggang_id) ? (int)$r->gelanggang_id : 0;
            if (!isset($blocks[$key]['arena_counts'][$gid])) $blocks[$key]['arena_counts'][$gid] = 0;
            $blocks[$key]['arena_counts'][$gid]++;
        }

        foreach ($blocks as &$blk) {
            $assignedGids = array();
            $topGid = 0;
            $topCnt = 0;
            foreach ($blk['arena_counts'] as $gid => $cnt) {
                if ($gid > 0) {
                    $assignedGids[] = $gid;
                    if ($cnt > $topCnt) {
                        $topCnt = $cnt;
                        $topGid = $gid;
                    }
                }
            }
            $blk['current_gelanggang_id']  = (count($assignedGids) === 1 && empty($blk['arena_counts'][0])) ? $assignedGids[0] : $topGid;
            $blk['current_gelanggang_ids'] = $assignedGids;
            $blk['is_mixed'] = (count($assignedGids) > 1);
        }
        unset($blk);

        $list = array_values($blocks);
        usort($list, function($a, $b) {
            if ($a['kat_group'] !== $b['kat_group']) return ($a['kat_group'] === 'SENI') ? -1 : 1;
            if ($a['jenjang_rank'] !== $b['jenjang_rank']) return ($a['jenjang_rank'] < $b['jenjang_rank']) ? -1 : 1;
            $cmpJ = strcmp($a['jenjang'], $b['jenjang']);
            if ($cmpJ !== 0) return $cmpJ;
            return strcmp($a['level'], $b['level']);
        });

        return $list;
    }

    public function recommend_even_distribution($turnamen_id)
    {
        $tid = (int)$turnamen_id;
        $arenasRaw = $this->db->where(array('turnamen_id' => $tid, 'aktif' => 1))->order_by('id', 'ASC')->get('ps_gelanggang')->result();
        usort($arenasRaw, function($a, $b) {
            return strnatcasecmp((string)$a->kode, (string)$b->kode);
        });

        $blocks = $this->get_classification_blocks($tid);
        if (empty($arenasRaw) || empty($blocks)) {
            return array(
                'arenas'        => array(),
                'map'           => array(),
                'total_partai'  => 0,
                'total_jurus'   => 0,
                'total_tanding' => 0,
                'avg_partai'    => 0,
                'min_partai'    => 0,
                'max_partai'    => 0,
                'diff_partai'   => 0,
            );
        }

        $arenas = array();
        $arenaIds = array();
        foreach ($arenasRaw as $g) {
            $gid = (int)$g->id;
            $arenaIds[] = $gid;
            $arenas[$gid] = array(
                'id'             => $gid,
                'nama'           => $g->nama,
                'kode'           => $g->kode,
                'kelompok_usia'  => '',
                'jurus_partai'   => 0,
                'tanding_partai' => 0,
                'total_partai'   => 0,
                'total_menit'    => 0,
                'blocks'         => array(),
            );
        }

        // Kelompokkan blok berdasarkan konfigurasi Rumpun (custom atau default)
        $rumpunCfg   = $this->get_rumpun_config($tid);
        $rumpunList  = $rumpunCfg['rumpuns'];
        $jenjToRmp   = $rumpunCfg['jenjang_to_rumpun'];

        $blocksByRumpun = array();
        $rumpunTotals   = array();
        $rumpunNames    = array();
        foreach ($rumpunList as $rmp) {
            $rid = $rmp['id'];
            $blocksByRumpun[$rid] = array();
            $rumpunTotals[$rid]   = 0;
            $rumpunNames[$rid]    = $rmp['nama'];
        }
        $unclassified = array();

        foreach ($blocks as $blk) {
            $jKey = strtoupper(trim((string)$blk['jenjang']));
            if (isset($jenjToRmp[$jKey])) {
                $rid = $jenjToRmp[$jKey]['id'];
                $blocksByRumpun[$rid][] = $blk;
                $rumpunTotals[$rid] += $blk['total_partai'];
            } else {
                $unclassified[] = $blk;
            }
        }
        if (!empty($unclassified)) {
            $blocksByRumpun['OTHER'] = $unclassified;
            $rumpunNames['OTHER']    = 'Lainnya';
            $rumpunTotals['OTHER']   = 0;
            foreach ($unclassified as $ub) $rumpunTotals['OTHER'] += $ub['total_partai'];
        }

        // Ambil rumpun yang memiliki partai > 0
        $activeRumpunIds = array();
        $grandTotal = 0;
        foreach ($blocksByRumpun as $rid => $bList) {
            if (!empty($bList)) {
                $activeRumpunIds[] = $rid;
                $grandTotal += $rumpunTotals[$rid];
            }
        }

        $totalArenas = count($arenaIds);
        $rumpunArenaMap = array();

        if (count($activeRumpunIds) >= 2 && $totalArenas >= count($activeRumpunIds)) {
            // Alokasikan jumlah gelanggang proporsional (minimal 1 gelanggang per rumpun aktif)
            $allocCounts = array();
            $assignedCnt = 0;
            foreach ($activeRumpunIds as $rid) {
                $allocCounts[$rid] = 1;
                $assignedCnt++;
            }
            $remainingArenas = $totalArenas - $assignedCnt;
            while ($remainingArenas > 0) {
                // Tambah 1 gelanggang ke rumpun dengan beban rata-rata per gelanggang tertinggi
                $bestRid = $activeRumpunIds[0];
                $bestAvg = -1;
                foreach ($activeRumpunIds as $rid) {
                    $avg = $rumpunTotals[$rid] / $allocCounts[$rid];
                    if ($avg > $bestAvg) {
                        $bestAvg = $avg;
                        $bestRid = $rid;
                    }
                }
                $allocCounts[$bestRid]++;
                $remainingArenas--;
            }
            $offset = 0;
            foreach ($activeRumpunIds as $rid) {
                $cnt = $allocCounts[$rid];
                $slice = array_slice($arenaIds, $offset, $cnt);
                $offset += $cnt;
                $rumpunArenaMap[$rid] = $slice;
                foreach ($slice as $gid) {
                    $arenas[$gid]['kelompok_usia'] = $rumpunNames[$rid];
                }
            }
        } else {
            // Jumlah gelanggang lebih sedikit dari jumlah rumpun atau hanya 1 rumpun aktif -> bagi merata ke semua gelanggang
            $lbl = (count($activeRumpunIds) === 1) ? $rumpunNames[$activeRumpunIds[0]] : 'Semua Rumpun';
            foreach ($activeRumpunIds as $rid) {
                $rumpunArenaMap[$rid] = $arenaIds;
            }
            foreach ($arenaIds as $gid) {
                $arenas[$gid]['kelompok_usia'] = $lbl;
            }
        }

        $map = array();
        $totalPartai  = 0;
        $totalJurus   = 0;
        $totalTanding = 0;

        // Helper LPT: distribusikan blok dalam 1 rumpun secara merata ke gelanggang rumpunnya
        $assignGroup = function($groupBlocks, $targetArenaIds) use (&$arenas, &$map, &$totalPartai, &$totalJurus, &$totalTanding) {
            usort($groupBlocks, function($a, $b) {
                if ($a['total_partai'] !== $b['total_partai']) return ($b['total_partai'] > $a['total_partai']) ? 1 : -1;
                return strcmp($a['key'], $b['key']);
            });
            foreach ($groupBlocks as $blk) {
                $bestGid = $targetArenaIds[0];
                $bestLoad = PHP_INT_MAX;
                foreach ($targetArenaIds as $gid) {
                    if ($arenas[$gid]['total_partai'] < $bestLoad) {
                        $bestLoad = $arenas[$gid]['total_partai'];
                        $bestGid  = $gid;
                    }
                }
                $map[$blk['key']] = $bestGid;
                $arenas[$bestGid]['total_partai'] += $blk['total_partai'];
                $arenas[$bestGid]['total_menit']  += $blk['total_menit'];
                if ($blk['kat_group'] === 'SENI') {
                    $arenas[$bestGid]['jurus_partai'] += $blk['total_partai'];
                    $totalJurus += $blk['total_partai'];
                } else {
                    $arenas[$bestGid]['tanding_partai'] += $blk['total_partai'];
                    $totalTanding += $blk['total_partai'];
                }
                $arenas[$bestGid]['blocks'][] = $blk;
                $totalPartai += $blk['total_partai'];
            }
        };

        foreach ($activeRumpunIds as $rid) {
            $assignGroup($blocksByRumpun[$rid], $rumpunArenaMap[$rid]);
        }

        // Urutkan tampilan blok di tiap gelanggang: Jurus dulu, dilanjutkan Tanding (urut jenjang)
        foreach ($arenas as &$aInfo) {
            usort($aInfo['blocks'], function($a, $b) {
                if ($a['kat_group'] !== $b['kat_group']) return ($a['kat_group'] === 'SENI') ? -1 : 1;
                if ($a['jenjang_rank'] !== $b['jenjang_rank']) return ($a['jenjang_rank'] < $b['jenjang_rank']) ? -1 : 1;
                return strcmp($a['jenjang'], $b['jenjang']);
            });
        }
        unset($aInfo);

        $loads = array();
        foreach ($arenas as $aInfo) {
            $loads[] = $aInfo['total_partai'];
        }
        $minP = !empty($loads) ? min($loads) : 0;
        $maxP = !empty($loads) ? max($loads) : 0;
        $avgP = count($arenas) > 0 ? round($totalPartai / count($arenas), 1) : 0;

        return array(
            'arenas'        => array_values($arenas),
            'map'           => $map,
            'total_partai'  => $totalPartai,
            'total_jurus'   => $totalJurus,
            'total_tanding' => $totalTanding,
            'avg_partai'    => $avgP,
            'min_partai'    => $minP,
            'max_partai'    => $maxP,
            'diff_partai'   => $maxP - $minP,
        );
    }

    public function apply_kelola_distribution($turnamen_id, $assignments = array(), $opts = array())
    {
        $tid        = (int)$turnamen_id;
        $hari       = max(1, (int)(isset($opts['hari']) ? $opts['hari'] : 1));
        $sesi       = !empty($opts['sesi']) ? trim((string)$opts['sesi']) : 'Pagi';
        $numbering    = (!empty($opts['numbering']) && $opts['numbering'] === 'global') ? 'global' : 'per_gelanggang';
        $katNumbering = (!empty($opts['kat_numbering']) && $opts['kat_numbering'] === 'reset_awal') ? 'reset_awal' : 'lanjut';
        $startNo      = max(1, (int)(isset($opts['start_no']) ? $opts['start_no'] : 1));
        $arenaStart   = (isset($opts['arena_start_no']) && is_array($opts['arena_start_no'])) ? $opts['arena_start_no'] : array();
        $assignQuotas = (isset($opts['assign_quota']) && is_array($opts['assign_quota'])) ? $opts['assign_quota'] : array();
        $scheme     = !empty($opts['scheme']) ? strtolower(trim((string)$opts['scheme'])) : 'babak_terdalam';
        if (!in_array($scheme, array('babak_terdalam', 'batch_sf_final', 'per_kelas_tuntas', 'babak_awal'), TRUE)) {
            $scheme = 'babak_terdalam';
        }

        $gelanggangs = $this->db->where(array('turnamen_id' => $tid, 'aktif' => 1))->order_by('id', 'ASC')->get('ps_gelanggang')->result();
        usort($gelanggangs, function($a, $b) {
            return strnatcasecmp((string)$a->kode, (string)$b->kode);
        });
        if (empty($gelanggangs)) {
            return array('ok' => FALSE, 'msg' => 'Belum ada gelanggang aktif.');
        }

        $validArenaIds = array();
        $arenaStartTs  = array();
        $byArena       = array();
        foreach ($gelanggangs as $g) {
            $gid = (int)$g->id;
            $validArenaIds[$gid] = TRUE;
            $arenaStartTs[$gid]  = strtotime('1970-01-01 ' . ($g->jam_mulai ?: '08:00:00'));
            $byArena[$gid]       = array();
        }

        $allPartai = $this->get_partai($tid);
        $unassignedIds = array();
        $blockPartaiMap = array();
        $normalizedAssignments = array();

        foreach ($allPartai as $pt) {
            if (!empty($pt->is_locked)) {
                continue;
            }
            $katGroup   = ($pt->kategori_jenis === 'SENI') ? 'SENI' : 'TANDING';
            $isPrestasi = ($pt->kategori_jenis === 'TANDING_PRESTASI') || (strtoupper((string)$pt->kategori_sub) === 'PRESTASI');
            $level      = $isPrestasi ? 'PRESTASI' : 'PEMULA';
            $jenjang    = trim((string)$pt->kategori_jenjang);
            $bKey       = $katGroup . '|' . $level . '|' . $jenjang;
            $bHash      = md5($bKey);

            if (isset($assignments[$bKey])) {
                $rawTarget = $assignments[$bKey];
            } elseif (isset($assignments[$bHash])) {
                $rawTarget = $assignments[$bHash];
            } else {
                $rawTarget = array();
            }
            $targetGids = array();
            if (is_array($rawTarget)) {
                foreach ($rawTarget as $rg) {
                    $rgInt = (int)$rg;
                    if ($rgInt > 0 && isset($validArenaIds[$rgInt]) && !in_array($rgInt, $targetGids, TRUE)) {
                        $targetGids[] = $rgInt;
                    }
                }
            } else {
                $rgInt = (int)$rawTarget;
                if ($rgInt > 0 && isset($validArenaIds[$rgInt])) {
                    $targetGids[] = $rgInt;
                }
            }

            if (!empty($targetGids)) {
                $normalizedAssignments[$bKey] = $targetGids;
            }

            if (empty($targetGids)) {
                $unassignedIds[] = (int)$pt->id;
            } elseif (count($targetGids) === 1) {
                $byArena[$targetGids[0]][] = $pt;
            } else {
                if (!isset($blockPartaiMap[$bKey])) {
                    $blockPartaiMap[$bKey] = array('targets' => $targetGids, 'items' => array());
                }
                $blockPartaiMap[$bKey]['items'][] = $pt;
            }
        }

        // Untuk blok yang dibagi ke lebih dari 1 gelanggang (misal G1 & G2):
        // Bagi secara BERURUTAN (sequential/contiguous) sesuai urutan kelas & pool asli (Pool 1, 2, 3, ...),
        // dengan tetap menjaga 1 unit (kategori_id, pool_no) utuh agar Semi Final & Final selalu di gelanggang yang sama!
        $normalizedQuotas = array();
        foreach ($blockPartaiMap as $bKey => $bData) {
            $targets = $bData['targets'];
            $poolUnits = array();
            foreach ($bData['items'] as $pt) {
                $uKey = (int)$pt->kategori_id . '_' . max(1, (int)$pt->pool_no);
                if (!isset($poolUnits[$uKey])) {
                    $kNama = isset($pt->kat_nama) ? $pt->kat_nama : (isset($pt->kategori_nama) ? $pt->kategori_nama : '');
                    $kGen  = strtoupper(trim((string)(isset($pt->kat_gender) ? $pt->kat_gender : (isset($pt->kategori_gender) ? $pt->kategori_gender : ''))));
                    $poolUnits[$uKey] = array(
                        'kelas_rank'  => $this->get_kelas_rank($kNama),
                        'gender_rank' => ($kGen === 'PUTRI') ? 1 : 0,
                        'kategori_id' => (int)$pt->kategori_id,
                        'pool_no'     => max(1, (int)$pt->pool_no),
                        'items'       => array(),
                    );
                }
                $poolUnits[$uKey]['items'][] = $pt;
            }

            // Urutkan unit secara berurutan: Kelas ASC -> Putra/Putri -> Kategori -> Pool 1, 2, 3...
            $unitList = array_values($poolUnits);
            usort($unitList, function($a, $b) {
                if ($a['kelas_rank'] !== $b['kelas_rank'])   return ($a['kelas_rank'] < $b['kelas_rank']) ? -1 : 1;
                if ($a['gender_rank'] !== $b['gender_rank']) return ($a['gender_rank'] < $b['gender_rank']) ? -1 : 1;
                if ($a['kategori_id'] !== $b['kategori_id']) return ($a['kategori_id'] < $b['kategori_id']) ? -1 : 1;
                return ($a['pool_no'] < $b['pool_no']) ? -1 : 1;
            });

            $totalBlockPartai = count($bData['items']);

            // Cek apakah ada kuota custom per gelanggang (misal G1: 40, G2: 10)
            $rawQuota = null;
            if (isset($assignQuotas[$bKey]) && is_array($assignQuotas[$bKey])) {
                $rawQuota = $assignQuotas[$bKey];
            } elseif (isset($assignQuotas[md5($bKey)]) && is_array($assignQuotas[md5($bKey)])) {
                $rawQuota = $assignQuotas[md5($bKey)];
            }

            $targetQuotas = array();
            $hasCustomQuota = FALSE;
            if ($rawQuota !== null) {
                $qSum = 0;
                foreach ($targets as $tg) {
                    $qv = isset($rawQuota[$tg]) ? max(0, (int)$rawQuota[$tg]) : 0;
                    $targetQuotas[$tg] = $qv;
                    $qSum += $qv;
                }
                if ($qSum > 0) {
                    $hasCustomQuota = TRUE;
                    $normalizedQuotas[$bKey] = $targetQuotas;
                }
            }

            if (!$hasCustomQuota) {
                // Default: hitung kuota berimbang berdasarkan beban awal tiap gelanggang target
                $simLoads = array();
                foreach ($targets as $tg) {
                    $targetQuotas[$tg] = 0;
                    $simLoads[$tg] = count($byArena[$tg]);
                }
                for ($qi = 0; $qi < $totalBlockPartai; $qi++) {
                    $bestTg = $targets[0];
                    $bestLd = $simLoads[$bestTg];
                    foreach ($targets as $tg) {
                        if ($simLoads[$tg] < $bestLd) {
                            $bestLd = $simLoads[$tg];
                            $bestTg = $tg;
                        }
                    }
                    $targetQuotas[$bestTg]++;
                    $simLoads[$bestTg]++;
                }
            }

            // Bagi berurutan dari gelanggang pertama ke gelanggang berikutnya sesuai kuota
            // (1 pool/bagan tetap utuh di gelanggang yang sama sehingga SF & Final tidak pernah terpisah)
            $tCount = count($targets);
            $tIdx = 0;
            while ($tIdx < $tCount - 1 && $targetQuotas[$targets[$tIdx]] <= 0) {
                $tIdx++;
            }
            $assignedCur = 0;

            foreach ($unitList as $uData) {
                $uItems = $uData['items'];
                $uLen   = count($uItems);

                if ($tIdx < $tCount - 1) {
                    $curQuota = $targetQuotas[$targets[$tIdx]];
                    if ($assignedCur >= $curQuota || ($assignedCur > 0 && ($assignedCur + $uLen - $curQuota) > ($curQuota - $assignedCur))) {
                        $tIdx++;
                        while ($tIdx < $tCount - 1 && $targetQuotas[$targets[$tIdx]] <= 0) {
                            $tIdx++;
                        }
                        $assignedCur = 0;
                    }
                }

                $destTg = $targets[$tIdx];
                foreach ($uItems as $uPt) {
                    $byArena[$destTg][] = $uPt;
                }
                $assignedCur += $uLen;
            }
        }

        if (!empty($unassignedIds)) {
            $this->db->where('turnamen_id', $tid)
                ->where_in('id', $unassignedIds)
                ->update('ps_partai', array(
                    'gelanggang_id' => null,
                    'no_partai'     => null,
                    'urutan'        => 0,
                    'estimasi_jam'  => null,
                    'status'        => 'terundi',
                ));
        }

        $scheduled  = 0;
        $schemeMap  = $this->get_scheme_config($tid);
        $rumpunCfg  = $this->get_rumpun_config($tid);
        $rumpunList = $rumpunCfg['rumpuns'];
        $jenjToRmp  = $rumpunCfg['jenjang_to_rumpun'];
        $rumpunOrder = array();
        $rumpunModeMap = array();
        foreach ($rumpunList as $rmp) {
            $rumpunOrder[] = $rmp['id'];
            $rumpunModeMap[$rmp['id']] = isset($rmp['urutan_jenjang']) ? $rmp['urutan_jenjang'] : 'pisah_jenjang';
        }
        $rumpunOrder[] = 'OTHER';

        $globalRumpunNo        = array();
        $globalRumpunJurusNo   = array();
        $globalRumpunTandingNo = array();

        foreach ($gelanggangs as $g) {
            $gid = (int)$g->id;
            if (empty($byArena[$gid])) continue;

            // Kelompokkan partai berdasarkan Rumpun (misal: Usia Dini - Pra Remaja vs Remaja - Dewasa)
            // agar masing-masing Rumpun berdiri sendiri dan penomoran PARTAI dimulai dari 1 - AKHIR
            $byRumpun = array();
            foreach ($byArena[$gid] as $rItem) {
                $jKey = strtoupper(preg_replace('/\s+/', ' ', trim((string)$rItem->kategori_jenjang)));
                $rmpId = isset($jenjToRmp[$jKey]) ? $jenjToRmp[$jKey]['id'] : 'OTHER';
                if (!isset($byRumpun[$rmpId])) $byRumpun[$rmpId] = array();
                $byRumpun[$rmpId][] = $rItem;
            }

            $arenaStartVal = (isset($arenaStart[$gid]) && (int)$arenaStart[$gid] > 0) ? (int)$arenaStart[$gid] : $startNo;
            $arenaUrutan   = 1;
            $baseTs        = $arenaStartTs[$gid];

            foreach ($rumpunOrder as $rmpId) {
                if (empty($byRumpun[$rmpId])) continue;

                if (!isset($globalRumpunNo[$rmpId])) {
                    $globalRumpunNo[$rmpId]        = $startNo;
                    $globalRumpunJurusNo[$rmpId]   = $startNo;
                    $globalRumpunTandingNo[$rmpId] = $startNo;
                }

                // Di dalam 1 rumpun & 1 gelanggang: Jurus dimainkan terlebih dahulu, dilanjutkan Tanding
                $jurusRows   = array();
                $tandingRows = array();
                foreach ($byRumpun[$rmpId] as $rItem) {
                    if ($rItem->kategori_jenis === 'SENI') {
                        $jurusRows[] = $rItem;
                    } else {
                        $tandingRows[] = $rItem;
                    }
                }
                $rmpMode = isset($rumpunModeMap[$rmpId]) ? $rumpunModeMap[$rmpId] : 'pisah_jenjang';
                if ($rmpMode === 'gabung_babak') {
                    $sortedJurus   = $this->sort_partai_by_scheme($jurusRows, 'babak_terdalam');
                    $sortedTanding = $this->sort_partai_by_scheme($tandingRows, 'babak_terdalam');
                } else {
                    $sortedJurus   = $this->sort_partai_by_scheme_map($jurusRows, $schemeMap);
                    $sortedTanding = $this->sort_partai_by_scheme_map($tandingRows, $schemeMap);
                }
                $sortedRows    = array_merge($sortedJurus, $sortedTanding);

                $localNo        = $arenaStartVal;
                $localJurusNo   = $arenaStartVal;
                $localTandingNo = $arenaStartVal;
                $cumMin         = 0;

                foreach ($sortedRows as $item) {
                    $isSeniItem = ($item->kategori_jenis === 'SENI');
                    if ($katNumbering === 'reset_awal') {
                        if ($numbering === 'global') {
                            $noPartai = $isSeniItem ? $globalRumpunJurusNo[$rmpId]++ : $globalRumpunTandingNo[$rmpId]++;
                        } else {
                            $noPartai = $isSeniItem ? $localJurusNo++ : $localTandingNo++;
                        }
                    } else {
                        $noPartai = ($numbering === 'global') ? $globalRumpunNo[$rmpId]++ : $localNo++;
                    }
                    $jamStr   = date('H:i', $baseTs + ($cumMin * 60));
                    $cumMin  += max(1, (int)($item->durasi_menit ?: 5));

                    $this->db->where('id', (int)$item->id)->update('ps_partai', array(
                        'gelanggang_id' => $gid,
                        'hari'          => $hari,
                        'sesi'          => $sesi,
                        'no_partai'     => $noPartai,
                        'urutan'        => $arenaUrutan++,
                        'estimasi_jam'  => $jamStr,
                        'status'        => 'terjadwal',
                    ));
                    $scheduled++;
                }
            }
        }

        // Simpan konfigurasi pembagian agar tidak ter-reset saat Aturan Pool diubah
        if (empty($opts['skip_save_config']) && !empty($normalizedAssignments)) {
            $saveOpts = array(
                'hari'           => $hari,
                'sesi'           => $sesi,
                'numbering'      => $numbering,
                'kat_numbering'  => $katNumbering,
                'start_no'       => $startNo,
                'arena_start_no' => $arenaStart,
                'assign_quota'   => $normalizedQuotas,
                'scheme'         => $scheme,
            );
            $this->save_kelola_config($tid, $normalizedAssignments, $saveOpts);
        }

        return array('ok' => TRUE, 'scheduled' => $scheduled, 'arenas' => count($gelanggangs));
    }

    public function save_kelola_config($turnamen_id, $assignments, $opts = array())
    {
        $tid = (int)$turnamen_id;
        $data = array(
            'turnamen_id'      => $tid,
            'assignments_json' => json_encode($assignments),
            'opts_json'        => json_encode($opts),
        );
        $exists = $this->db->where('turnamen_id', $tid)->count_all_results('ps_kelola_config') > 0;
        if ($exists) {
            return $this->db->where('turnamen_id', $tid)->update('ps_kelola_config', $data);
        }
        return $this->db->insert('ps_kelola_config', $data);
    }

    public function get_kelola_config($turnamen_id)
    {
        $row = $this->db->get_where('ps_kelola_config', array('turnamen_id' => (int)$turnamen_id))->row();
        if (!$row || empty($row->assignments_json)) {
            return null;
        }
        $assignments = json_decode($row->assignments_json, TRUE);
        $opts        = !empty($row->opts_json) ? json_decode($row->opts_json, TRUE) : array();
        if (!is_array($assignments) || empty($assignments)) {
            return null;
        }
        return array(
            'assignments' => $assignments,
            'opts'        => is_array($opts) ? $opts : array(),
        );
    }

    public function reapply_saved_kelola_config($turnamen_id)
    {
        $cfg = $this->get_kelola_config($turnamen_id);
        if (!$cfg) {
            return null;
        }
        $opts = $cfg['opts'];
        $opts['skip_save_config'] = TRUE;
        return $this->apply_kelola_distribution($turnamen_id, $cfg['assignments'], $opts);
    }

    /* ============================================================
       KONFIGURASI SKEMA URUTAN PER LEVEL & PER JENJANG
       ============================================================ */
    public function get_scheme_config($turnamen_id)
    {
        $row = $this->db->select('scheme_json')->get_where('ps_kelola_config', array('turnamen_id' => (int)$turnamen_id))->row();
        if (!$row || empty($row->scheme_json)) {
            return array();
        }
        $decoded = json_decode($row->scheme_json, TRUE);
        return is_array($decoded) ? $decoded : array();
    }

    public function save_scheme_config($turnamen_id, $scheme, $kategori_jenis = '', $level = '', $jenjang = '')
    {
        $valid = array('babak_terdalam', 'batch_sf_final', 'per_kelas_tuntas', 'babak_awal');
        $scheme = strtolower(trim((string)$scheme));
        if (!in_array($scheme, $valid, TRUE)) {
            $scheme = 'babak_terdalam';
        }

        $tid  = (int)$turnamen_id;
        $kat  = strtoupper(trim((string)$kategori_jenis));
        if (!in_array($kat, array('TANDING', 'SENI'), TRUE)) $kat = '';
        $lvl  = strtoupper(trim((string)$level));
        if (!in_array($lvl, array('PRESTASI', 'PEMULA'), TRUE)) $lvl = '';
        $jenj = strtoupper(trim((string)$jenjang));

        $map = $this->get_scheme_config($tid);

        if ($jenj !== '') {
            // Pengaturan spesifik per jenjang: hanya berlaku untuk jenjang ini saja
            $kKey = ($kat !== '' ? $kat : '*') . '|' . ($lvl !== '' ? $lvl : '*') . '|' . $jenj;
            $map[$kKey] = $scheme;
        } elseif ($lvl !== '') {
            // Pengaturan pada sub-menu level (misal Tanding Pemasalan / Tanding Prestasi):
            // berlaku untuk SEMUA jenjang di bawahnya (bersihkan override per-jenjang lama di bawah scope ini)
            if ($kat !== '') {
                $prefix = $kat . '|' . $lvl . '|';
                foreach (array_keys($map) as $mk) {
                    if (strpos($mk, $prefix) === 0) {
                        unset($map[$mk]);
                    }
                }
                $map[$kat . '|' . $lvl] = $scheme;
            } else {
                foreach (array('TANDING', 'SENI') as $gk) {
                    $prefix = $gk . '|' . $lvl . '|';
                    foreach (array_keys($map) as $mk) {
                        if (strpos($mk, $prefix) === 0) {
                            unset($map[$mk]);
                        }
                    }
                    $map[$gk . '|' . $lvl] = $scheme;
                }
            }
        } elseif ($kat !== '') {
            // Pengaturan pada sub-menu kategori (Jadwal Tanding / Jadwal Jurus): berlaku all di kategori tersebut
            $prefix = $kat . '|';
            foreach (array_keys($map) as $mk) {
                if (strpos($mk, $prefix) === 0) {
                    unset($map[$mk]);
                }
            }
            $map[$kat] = $scheme;
        } else {
            // Pengaturan pada Semua Jadwal: berlaku untuk semua
            $map = array('ALL' => $scheme);
        }

        $json   = json_encode($map);
        $exists = $this->db->where('turnamen_id', $tid)->count_all_results('ps_kelola_config') > 0;
        if ($exists) {
            return $this->db->where('turnamen_id', $tid)->update('ps_kelola_config', array('scheme_json' => $json));
        }
        return $this->db->insert('ps_kelola_config', array('turnamen_id' => $tid, 'scheme_json' => $json));
    }

    public function resolve_scheme($map, $kategori_jenis = '', $level = '', $jenjang = '')
    {
        $valid = array('babak_terdalam', 'batch_sf_final', 'per_kelas_tuntas', 'babak_awal');
        $kat   = strtoupper(trim((string)$kategori_jenis));
        $lvl   = strtoupper(trim((string)$level));
        $jenj  = strtoupper(trim((string)$jenjang));

        $candidates = array();
        if ($jenj !== '') {
            if ($kat !== '' && $lvl !== '') $candidates[] = $kat . '|' . $lvl . '|' . $jenj;
            if ($kat !== '')                $candidates[] = $kat . '|*|' . $jenj;
            if ($lvl !== '')                $candidates[] = '*|' . $lvl . '|' . $jenj;
            $candidates[] = '*|*|' . $jenj;
        }
        if ($kat !== '' && $lvl !== '') $candidates[] = $kat . '|' . $lvl;
        if ($kat !== '')                $candidates[] = $kat;
        $candidates[] = 'ALL';

        if (is_array($map)) {
            foreach ($candidates as $ck) {
                if (isset($map[$ck]) && in_array($map[$ck], $valid, TRUE)) {
                    return $map[$ck];
                }
            }
        }
        return ($lvl === 'PEMULA') ? 'batch_sf_final' : 'babak_terdalam';
    }

    public function get_effective_scheme($turnamen_id, $kategori_jenis = '', $level = '', $jenjang = '')
    {
        $map = $this->get_scheme_config($turnamen_id);
        return $this->resolve_scheme($map, $kategori_jenis, $level, $jenjang);
    }

    public function sort_partai_by_scheme_map($partais, $schemeMap = array())
    {
        if (empty($partais)) return array();

        $groups = array();
        foreach ($partais as $pt) {
            $jenis = isset($pt->kat_jenis) ? $pt->kat_jenis : (isset($pt->kategori_jenis) ? $pt->kategori_jenis : '');
            $sub   = isset($pt->kat_sub) ? $pt->kat_sub : (isset($pt->kategori_sub) ? $pt->kategori_sub : '');
            $jenj  = trim((string)(isset($pt->kat_jenjang) ? $pt->kat_jenjang : (isset($pt->kategori_jenjang) ? $pt->kategori_jenjang : '')));

            $katGroup   = ($jenis === 'SENI') ? 'SENI' : 'TANDING';
            $isPrestasi = ($jenis === 'TANDING_PRESTASI') || (strtoupper((string)$sub) === 'PRESTASI');
            $lvl        = $isPrestasi ? 'PRESTASI' : 'PEMULA';
            $jenjUp     = strtoupper($jenj);

            $gKey = $katGroup . '|' . $lvl . '|' . $jenjUp;
            if (!isset($groups[$gKey])) {
                $groups[$gKey] = array(
                    'kat'      => $katGroup,
                    'kat_rank' => ($katGroup === 'SENI') ? 0 : 1,
                    'lvl'      => $lvl,
                    'lvl_rank' => ($lvl === 'PEMULA') ? 0 : 1,
                    'jenj'     => $jenjUp,
                    'j_rank'   => $this->get_jenjang_rank($jenj),
                    'items'    => array(),
                );
            }
            $groups[$gKey]['items'][] = $pt;
        }

        usort($groups, function($a, $b) {
            if ($a['kat_rank'] !== $b['kat_rank']) return $a['kat_rank'] - $b['kat_rank'];
            if ($a['j_rank'] !== $b['j_rank'])     return $a['j_rank'] - $b['j_rank'];
            if ($a['lvl_rank'] !== $b['lvl_rank']) return $a['lvl_rank'] - $b['lvl_rank'];
            return strnatcasecmp($a['jenj'], $b['jenj']);
        });

        $result = array();
        foreach ($groups as $grp) {
            $sc = $this->resolve_scheme($schemeMap, $grp['kat'], $grp['lvl'], $grp['jenj']);
            $sorted = $this->sort_partai_by_scheme($grp['items'], $sc);
            foreach ($sorted as $it) {
                $result[] = $it;
            }
        }
        return $result;
    }

    public function get_rumpun_config($turnamen_id)
    {
        $tid = (int)$turnamen_id;
        // Ambil semua jenjang yang ada di turnamen ini
        $jenjRows = $this->db->select('DISTINCT jenjang', FALSE)
            ->from('ps_kategori')
            ->where('turnamen_id', $tid)
            ->get()
            ->result();
        $allJenjangs = array();
        foreach ($jenjRows as $jr) {
            $jn = trim((string)$jr->jenjang);
            if ($jn !== '') $allJenjangs[] = $jn;
        }
        $self = $this;
        usort($allJenjangs, function($a, $b) use ($self) {
            $ra = $self->get_jenjang_rank($a);
            $rb = $self->get_jenjang_rank($b);
            if ($ra !== $rb) return ($ra < $rb) ? -1 : 1;
            return strcmp($a, $b);
        });

        $row = $this->db->get_where('ps_kelola_config', array('turnamen_id' => $tid))->row();
        $rumpuns = array();
        $isCustom = FALSE;

        if ($row && !empty($row->rumpun_json)) {
            $decoded = json_decode($row->rumpun_json, TRUE);
            if (is_array($decoded) && !empty($decoded)) {
                $isCustom = TRUE;
                foreach ($decoded as $idx => $item) {
                    $nm = trim((string)(isset($item['nama']) ? $item['nama'] : ''));
                    if ($nm === '') continue;
                    $jList = (isset($item['jenjangs']) && is_array($item['jenjangs'])) ? $item['jenjangs'] : array();
                    $cleanJ = array();
                    foreach ($jList as $jv) {
                        $jv = trim((string)$jv);
                        if ($jv !== '' && !in_array($jv, $cleanJ, TRUE)) $cleanJ[] = $jv;
                    }
                    $urutanJenj = (isset($item['urutan_jenjang']) && $item['urutan_jenjang'] === 'gabung_babak')
                        ? 'gabung_babak' : 'pisah_jenjang';
                    $rumpuns[] = array(
                        'id'             => !empty($item['id']) ? preg_replace('/[^A-Za-z0-9_]/', '', (string)$item['id']) : ('R' . ($idx + 1)),
                        'nama'           => $nm,
                        'jenjangs'       => $cleanJ,
                        'urutan_jenjang' => $urutanJenj,
                    );
                }
            }
        }

        if (empty($rumpuns)) {
            // Default otomatis: 2 rumpun (Usia Dini - Pra Remaja & Remaja - Dewasa)
            $jun = array();
            $sen = array();
            foreach ($allJenjangs as $jn) {
                if ($this->get_jenjang_rank($jn) < 30) $jun[] = $jn;
                else $sen[] = $jn;
            }
            $rumpuns = array(
                array('id' => 'R1', 'nama' => 'Usia Dini – Pra Remaja', 'jenjangs' => $jun, 'urutan_jenjang' => 'pisah_jenjang'),
                array('id' => 'R2', 'nama' => 'Remaja – Dewasa', 'jenjangs' => $sen, 'urutan_jenjang' => 'pisah_jenjang'),
            );
        }

        $jenjangToRumpun = array();
        foreach ($rumpuns as $rmp) {
            foreach ($rmp['jenjangs'] as $jn) {
                $normKey = strtoupper(preg_replace('/\s+/', ' ', trim((string)$jn)));
                if ($normKey !== '') {
                    $jenjangToRumpun[$normKey] = array(
                        'id'   => $rmp['id'],
                        'nama' => $rmp['nama'],
                    );
                }
            }
        }

        // Jika custom rumpun tersimpan tapi belum ada satupun jenjang yang cocok/terpetakan,
        // petakan otomatis berdasarkan jenjang yang tersedia agar filter rumpun tidak kosong total.
        if (empty($jenjangToRumpun) && !empty($allJenjangs) && !empty($rumpuns)) {
            $rCount = count($rumpuns);
            foreach ($allJenjangs as $jn) {
                $targetIdx = 0;
                if ($rCount >= 2 && $this->get_jenjang_rank($jn) >= 30) {
                    $targetIdx = 1;
                }
                $rumpuns[$targetIdx]['jenjangs'][] = $jn;
                $normKey = strtoupper(preg_replace('/\s+/', ' ', trim((string)$jn)));
                $jenjangToRumpun[$normKey] = array(
                    'id'   => $rumpuns[$targetIdx]['id'],
                    'nama' => $rumpuns[$targetIdx]['nama'],
                );
            }
        }

        return array(
            'rumpuns'           => $rumpuns,
            'jenjang_to_rumpun' => $jenjangToRumpun,
            'all_jenjangs'      => $allJenjangs,
            'is_custom'         => $isCustom,
        );
    }

    public function save_rumpun_config($turnamen_id, $rumpuns)
    {
        $tid = (int)$turnamen_id;
        $json = empty($rumpuns) ? null : json_encode(array_values($rumpuns));
        $exists = $this->db->where('turnamen_id', $tid)->count_all_results('ps_kelola_config') > 0;
        if ($exists) {
            return $this->db->where('turnamen_id', $tid)->update('ps_kelola_config', array('rumpun_json' => $json));
        }
        return $this->db->insert('ps_kelola_config', array(
            'turnamen_id' => $tid,
            'rumpun_json' => $json,
        ));
    }

    public function get_tournament_report_data($turnamen_id)
    {
        $tid = (int)$turnamen_id;
        $summary = $this->get_dashboard_summary($tid);

        // 1. Rekap Peserta per Jenjang & Klasifikasi
        $pesRows = $this->db
            ->select('k.jenjang, k.jenis, k.sub_kategori, p.gender, COUNT(p.id) AS total')
            ->from('ps_peserta p')
            ->join('ps_kategori k', 'k.id = p.kategori_id', 'inner')
            ->where('p.turnamen_id', $tid)
            ->group_by(array('k.jenjang', 'k.jenis', 'k.sub_kategori', 'p.gender'))
            ->get()
            ->result();

        // 2. Rekap Partai per Jenjang & Klasifikasi
        $partaiRows = $this->db
            ->select('k.jenjang, k.jenis, k.sub_kategori, COUNT(pt.id) AS total')
            ->from('ps_partai pt')
            ->join('ps_kategori k', 'k.id = pt.kategori_id', 'inner')
            ->where('pt.turnamen_id', $tid)
            ->group_by(array('k.jenjang', 'k.jenis', 'k.sub_kategori'))
            ->get()
            ->result();

        // 3. Rekap Kelas per Klasifikasi
        $kelasRows = $this->db
            ->select('jenis, sub_kategori, COUNT(id) AS total')
            ->from('ps_kategori')
            ->where('turnamen_id', $tid)
            ->group_by(array('jenis', 'sub_kategori'))
            ->get()
            ->result();

        $byJenjang = array();
        $klasifikasi = array(
            'TANDING_PRESTASI'  => array('label' => 'Tanding Prestasi', 'kelas' => 0, 'peserta' => 0, 'partai' => 0),
            'TANDING_PEMASALAN' => array('label' => 'Tanding Pemasalan', 'kelas' => 0, 'peserta' => 0, 'partai' => 0),
            'JURUS_PRESTASI'    => array('label' => 'Jurus Prestasi', 'kelas' => 0, 'peserta' => 0, 'partai' => 0),
            'JURUS_PEMASALAN'   => array('label' => 'Jurus Pemasalan', 'kelas' => 0, 'peserta' => 0, 'partai' => 0),
        );

        $getKlasKey = function($jenis, $subKat) {
            $isPrestasi = ($jenis === 'TANDING_PRESTASI') || (strtoupper((string)$subKat) === 'PRESTASI');
            if ($jenis === 'SENI') {
                return $isPrestasi ? 'JURUS_PRESTASI' : 'JURUS_PEMASALAN';
            }
            return $isPrestasi ? 'TANDING_PRESTASI' : 'TANDING_PEMASALAN';
        };

        $ensureJenjang = function($jName) use (&$byJenjang) {
            if (!isset($byJenjang[$jName])) {
                $byJenjang[$jName] = array(
                    'jenjang'           => $jName,
                    'rank'              => $this->get_jenjang_rank($jName),
                    'tanding_prestasi'  => 0,
                    'tanding_pemasalan' => 0,
                    'jurus_prestasi'    => 0,
                    'jurus_pemasalan'   => 0,
                    'jurus'             => 0,
                    'putra'             => 0,
                    'putri'             => 0,
                    'total_peserta'     => 0,
                    'total_partai'      => 0,
                    'partai_jurus'      => 0,
                    'partai_tanding'    => 0,
                );
            }
        };

        foreach ($kelasRows as $kr) {
            $kk = $getKlasKey($kr->jenis, $kr->sub_kategori);
            $klasifikasi[$kk]['kelas'] += (int)$kr->total;
        }

        foreach ($pesRows as $pr) {
            $jn = normalize_jenjang($pr->jenjang, 'LAINNYA');
            $ensureJenjang($jn);
            $cnt = (int)$pr->total;
            $kk  = $getKlasKey($pr->jenis, $pr->sub_kategori);

            $byJenjang[$jn]['total_peserta'] += $cnt;
            if (strtoupper((string)$pr->gender) === 'PUTRI') $byJenjang[$jn]['putri'] += $cnt;
            else $byJenjang[$jn]['putra'] += $cnt;

            if ($pr->jenis === 'SENI') {
                $byJenjang[$jn]['jurus'] += $cnt;
                if ($kk === 'JURUS_PRESTASI') $byJenjang[$jn]['jurus_prestasi'] += $cnt;
                else $byJenjang[$jn]['jurus_pemasalan'] += $cnt;
            } elseif ($kk === 'TANDING_PRESTASI') {
                $byJenjang[$jn]['tanding_prestasi'] += $cnt;
            } else {
                $byJenjang[$jn]['tanding_pemasalan'] += $cnt;
            }

            $klasifikasi[$kk]['peserta'] += $cnt;
        }

        $totalPartaiJurus   = 0;
        $totalPartaiTanding = 0;
        foreach ($partaiRows as $pt) {
            $jn = normalize_jenjang($pt->jenjang, 'LAINNYA');
            $ensureJenjang($jn);
            $cnt = (int)$pt->total;
            $kk  = $getKlasKey($pt->jenis, $pt->sub_kategori);

            $byJenjang[$jn]['total_partai'] += $cnt;
            if ($pt->jenis === 'SENI') {
                $byJenjang[$jn]['partai_jurus'] += $cnt;
                $totalPartaiJurus += $cnt;
            } else {
                $byJenjang[$jn]['partai_tanding'] += $cnt;
                $totalPartaiTanding += $cnt;
            }
            $klasifikasi[$kk]['partai'] += $cnt;
        }

        $jenjangList = array_values($byJenjang);
        usort($jenjangList, function($a, $b) {
            if ($a['rank'] !== $b['rank']) return ($a['rank'] < $b['rank']) ? -1 : 1;
            return strcmp($a['jenjang'], $b['jenjang']);
        });

        // 4. Rekap Beban per Gelanggang (Jurus vs Tanding)
        $gelRows = $this->db
            ->select("g.id, g.kode, g.nama, g.aktif, COUNT(pt.id) AS total_partai, SUM(CASE WHEN k.jenis = 'SENI' THEN 1 ELSE 0 END) AS jurus_partai, SUM(CASE WHEN k.jenis IS NOT NULL AND k.jenis <> 'SENI' THEN 1 ELSE 0 END) AS tanding_partai, COALESCE(SUM(k.durasi_menit), 0) AS total_menit", FALSE)
            ->from('ps_gelanggang g')
            ->join('ps_partai pt', 'pt.gelanggang_id = g.id AND pt.turnamen_id = g.turnamen_id', 'left')
            ->join('ps_kategori k', 'k.id = pt.kategori_id', 'left')
            ->where(array('g.turnamen_id' => $tid, 'g.aktif' => 1))
            ->group_by('g.id')
            ->get()
            ->result();
        usort($gelRows, function($a, $b) {
            return strnatcasecmp((string)$a->kode, (string)$b->kode);
        });

        // 5. Rekapitulasi Medali yang Diperebutkan per Jenjang
        // Prioritaskan data pool & peserta aktual dari ps_partai jika sudah diundi;
        // fallback ke simulasi per-kontingen + pool_size hanya untuk kategori yang belum memiliki ps_partai.
        $katPesRows = $this->db
            ->select('k.id, k.nama, k.jenis, k.jenjang, k.sub_kategori, k.model_bagan, k.pool_size, COUNT(p.id) AS total_peserta')
            ->from('ps_kategori k')
            ->join('ps_peserta p', 'p.kategori_id = k.id AND p.turnamen_id = k.turnamen_id', 'inner')
            ->where('k.turnamen_id', $tid)
            ->group_by('k.id')
            ->get()
            ->result();

        // Ambil data aktual ps_partai per (kategori_id, pool_no)
        $partaiPoolRows = $this->db
            ->select('kategori_id, pool_no, sudut_biru_id, sudut_merah_id')
            ->from('ps_partai')
            ->where('turnamen_id', $tid)
            ->get()
            ->result();

        $actualPoolsByKat = array();
        foreach ($partaiPoolRows as $prRow) {
            $kid = (int)$prRow->kategori_id;
            $pNo = max(1, (int)$prRow->pool_no);
            if (!isset($actualPoolsByKat[$kid][$pNo])) {
                $actualPoolsByKat[$kid][$pNo] = array(
                    'match_count' => 0,
                    'entry_ids'   => array(),
                );
            }
            $actualPoolsByKat[$kid][$pNo]['match_count']++;
            if (!empty($prRow->sudut_biru_id)) {
                $actualPoolsByKat[$kid][$pNo]['entry_ids'][(int)$prRow->sudut_biru_id] = TRUE;
            }
            if (!empty($prRow->sudut_merah_id)) {
                $actualPoolsByKat[$kid][$pNo]['entry_ids'][(int)$prRow->sudut_merah_id] = TRUE;
            }
        }

        // Ambil jumlah peserta per (kategori_id, kontingen_id) untuk fallback hitung tim Ganda/Beregu yang akurat
        $pesKontingenRows = $this->db
            ->select('kategori_id, kontingen_id, COUNT(id) AS cnt')
            ->from('ps_peserta')
            ->where('turnamen_id', $tid)
            ->group_by(array('kategori_id', 'kontingen_id'))
            ->get()
            ->result();

        $kontCountsByKat = array();
        foreach ($pesKontingenRows as $pkRow) {
            $kontCountsByKat[(int)$pkRow->kategori_id][] = (int)$pkRow->cnt;
        }

        $medaliByJenjang = array();
        $hasEstimatedMedali = FALSE;
        foreach ($katPesRows as $kp) {
            $jn = normalize_jenjang($kp->jenjang, 'LAINNYA');
            if (!isset($medaliByJenjang[$jn])) {
                $medaliByJenjang[$jn] = array(
                    'jenjang'  => $jn,
                    'rank'     => $this->get_jenjang_rank($jn),
                    'kelas'    => 0,
                    'pool'     => 0,
                    'emas'     => 0,
                    'perak'    => 0,
                    'perunggu' => 0,
                    'total'    => 0,
                );
            }

            $cnt = (int)$kp->total_peserta;
            if ($cnt <= 0) continue;

            $kid        = (int)$kp->id;
            $teamSize   = $this->detect_team_size($kp->jenis, $kp->nama);

            $poolCounts = array();
            if (!empty($actualPoolsByKat[$kid])) {
                foreach ($actualPoolsByKat[$kid] as $pInfo) {
                    $pn = !empty($pInfo['entry_ids']) ? count($pInfo['entry_ids']) : (int)$pInfo['match_count'];
                    if ($pn > 0) {
                        $poolCounts[] = $pn;
                    }
                }
            } else {
                $hasEstimatedMedali = TRUE;
                if ($teamSize > 1 && !empty($kontCountsByKat[$kid])) {
                    $entries = 0;
                    foreach ($kontCountsByKat[$kid] as $kCnt) {
                        $entries += (int)ceil($kCnt / $teamSize);
                    }
                } else {
                    $entries = ($teamSize > 1) ? (int)ceil($cnt / $teamSize) : $cnt;
                }
                if ($entries <= 0) continue;

                $poolSize = (int)$kp->pool_size;
                if ($poolSize <= 0 || $entries <= $poolSize) {
                    $poolCounts = array($entries);
                } else {
                    $numPools = (int)ceil($entries / $poolSize);
                    $base = (int)floor($entries / $numPools);
                    $rem  = $entries % $numPools;
                    for ($pi = 0; $pi < $numPools; $pi++) {
                        $poolCounts[] = $base + ($pi < $rem ? 1 : 0);
                    }
                }
            }

            if (empty($poolCounts)) continue;
            $medaliByJenjang[$jn]['kelas']++;

            foreach ($poolCounts as $pn) {
                if ($pn <= 0) continue;
                $eSet = 1;
                $pSet = ($pn >= 2) ? 1 : 0;
                $bSet = ($pn >= 4) ? 2 : (($pn === 3) ? 1 : 0);

                $eKeping = $eSet * $teamSize;
                $pKeping = $pSet * $teamSize;
                $bKeping = $bSet * $teamSize;

                $medaliByJenjang[$jn]['pool']++;
                $medaliByJenjang[$jn]['emas']     += $eKeping;
                $medaliByJenjang[$jn]['perak']    += $pKeping;
                $medaliByJenjang[$jn]['perunggu'] += $bKeping;
                $medaliByJenjang[$jn]['total']    += ($eKeping + $pKeping + $bKeping);
            }
        }

        $medaliList = array_values($medaliByJenjang);
        usort($medaliList, function($a, $b) {
            if ($a['rank'] !== $b['rank']) return ($a['rank'] < $b['rank']) ? -1 : 1;
            return strcmp($a['jenjang'], $b['jenjang']);
        });

        return array(
            'summary'              => $summary,
            'total_partai_jurus'   => $totalPartaiJurus,
            'total_partai_tanding' => $totalPartaiTanding,
            'by_jenjang'           => $jenjangList,
            'klasifikasi'          => array_values($klasifikasi),
            'gelanggang'           => $gelRows,
            'medali_by_jenjang'    => $medaliList,
            'medali_is_estimated'  => $hasEstimatedMedali,
            'all_kontingen'        => $this->get_top_kontingen($tid, 5000),
        );
    }

    public function get_keabsahan_grouped($turnamen_id, $filters = array())
    {
        $tid = (int)$turnamen_id;
        $this->db
            ->select('p.id, p.nama, p.gender, p.berat_badan, p.catatan, kt.id AS kontingen_id, kt.nama AS kontingen_nama, kt.pelatih AS kontingen_pelatih, kt.kota AS kontingen_kota, k.nama AS kelas_nama, k.jenis AS kelas_jenis, k.jenjang AS kelas_jenjang, k.sub_kategori AS kelas_sub')
            ->from('ps_peserta p')
            ->join('ps_kontingen kt', 'kt.id = p.kontingen_id', 'inner')
            ->join('ps_kategori k', 'k.id = p.kategori_id', 'inner')
            ->where('p.turnamen_id', $tid);

        if (!empty($filters['kontingen_id'])) {
            $this->db->where('p.kontingen_id', (int)$filters['kontingen_id']);
        }
        if (!empty($filters['jenjang'])) {
            $this->db->where('k.jenjang', trim((string)$filters['jenjang']));
        }
        if (!empty($filters['gender'])) {
            $this->db->where('p.gender', trim((string)$filters['gender']));
        }
        if (!empty($filters['kategori_jenis'])) {
            $kj = strtoupper(trim((string)$filters['kategori_jenis']));
            if ($kj === 'SENI') {
                $this->db->where('k.jenis', 'SENI');
            } elseif ($kj === 'TANDING') {
                $this->db->where_in('k.jenis', array('TANDING_PRESTASI', 'TANDING_PEMASALAN'));
            }
        }
        if (!empty($filters['level'])) {
            $lv = strtoupper(trim((string)$filters['level']));
            if ($lv === 'PRESTASI') {
                $this->db->group_start()
                    ->where('k.jenis', 'TANDING_PRESTASI')
                    ->or_where('UPPER(k.sub_kategori) =', 'PRESTASI')
                    ->group_end();
            } elseif ($lv === 'PEMULA') {
                $this->db->group_start()
                    ->where('k.jenis <>', 'TANDING_PRESTASI')
                    ->where("(k.sub_kategori IS NULL OR UPPER(k.sub_kategori) <> 'PRESTASI')", NULL, FALSE)
                    ->group_end();
            }
        }

        $rows = $this->db
            ->order_by('kt.nama', 'ASC')
            ->order_by('p.nama', 'ASC')
            ->get()
            ->result();

        $grouped = array();
        foreach ($rows as $r) {
            $kid = (int)$r->kontingen_id;
            if (!isset($grouped[$kid])) {
                $grouped[$kid] = array(
                    'id'          => $kid,
                    'nama'        => $r->kontingen_nama,
                    'pelatih'     => $r->kontingen_pelatih,
                    'kota'        => $r->kontingen_kota,
                    'total_putra' => 0,
                    'total_putri' => 0,
                    'peserta'     => array(),
                );
            }
            if (strtoupper((string)$r->gender) === 'PUTRI') $grouped[$kid]['total_putri']++;
            else $grouped[$kid]['total_putra']++;

            $r->_jenjang_rank = $this->get_jenjang_rank($r->kelas_jenjang);
            $r->_is_prestasi  = ($r->kelas_jenis === 'TANDING_PRESTASI') || (strtoupper((string)$r->kelas_sub) === 'PRESTASI');
            $grouped[$kid]['peserta'][] = $r;
        }

        foreach ($grouped as &$g) {
            usort($g['peserta'], function($a, $b) {
                if ($a->_jenjang_rank !== $b->_jenjang_rank) {
                    return ($a->_jenjang_rank < $b->_jenjang_rank) ? -1 : 1;
                }
                $c = strcasecmp((string)$a->kelas_jenis, (string)$b->kelas_jenis);
                if ($c !== 0) return $c;
                $c = strcasecmp((string)$a->kelas_nama, (string)$b->kelas_nama);
                if ($c !== 0) return $c;
                return strcasecmp((string)$a->nama, (string)$b->nama);
            });
        }
        unset($g);

        return array_values($grouped);
    }
}
