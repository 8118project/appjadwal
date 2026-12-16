<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Lotting extends Admin_Controller
{
    public function __construct()
    {
        parent::__construct();
        $this->load->model('Jadwal_model');
    }

    private function parse_jenjang_input($raw)
    {
        $out = array();
        if (is_array($raw)) {
            foreach ($raw as $v) {
                $v = normalize_jenjang($v);
                if ($v !== '' && !in_array($v, $out, TRUE)) {
                    $out[] = $v;
                }
            }
        } else {
            $v = normalize_jenjang($raw);
            if ($v !== '') {
                $out[] = $v;
            }
        }
        return $out;
    }

    private function parse_kategori_ids($rawIds, $legacyId = null)
    {
        $out = array();
        if (is_array($rawIds)) {
            foreach ($rawIds as $v) {
                $id = (int)$v;
                if ($id > 0 && !in_array($id, $out, TRUE)) {
                    $out[] = $id;
                }
            }
        } elseif ($rawIds !== null && $rawIds !== '') {
            $id = (int)$rawIds;
            if ($id > 0) $out[] = $id;
        }
        if (empty($out) && $legacyId) {
            $id = (int)$legacyId;
            if ($id > 0) $out[] = $id;
        }
        return $out;
    }

    private function sort_partai_by_kategori_order($partai, $filteredKategori)
    {
        if (empty($partai) || empty($filteredKategori)) {
            return $partai;
        }
        $orderMap = array();
        $idx = 0;
        foreach ($filteredKategori as $fk) {
            $orderMap[(int)$fk->id] = $idx++;
        }
        usort($partai, function($a, $b) use ($orderMap) {
            $oa = isset($orderMap[(int)$a->kategori_id]) ? $orderMap[(int)$a->kategori_id] : 999999;
            $ob = isset($orderMap[(int)$b->kategori_id]) ? $orderMap[(int)$b->kategori_id] : 999999;
            if ($oa !== $ob) return ($oa < $ob) ? -1 : 1;
            $pa = max(1, (int)$a->pool_no);
            $pb = max(1, (int)$b->pool_no);
            if ($pa !== $pb) return ($pa < $pb) ? -1 : 1;
            $ba = (int)$a->babak_order;
            $bb = (int)$b->babak_order;
            if ($ba !== $bb) return ($ba < $bb) ? -1 : 1;
            $bpa = isset($a->bracket_pos) ? (int)$a->bracket_pos : 0;
            $bpb = isset($b->bracket_pos) ? (int)$b->bracket_pos : 0;
            if ($bpa !== $bpb) return ($bpa < $bpb) ? -1 : 1;
            return ((int)$a->id < (int)$b->id) ? -1 : (((int)$a->id > (int)$b->id) ? 1 : 0);
        });
        return $partai;
    }

    public function index()
    {
        $jenjangs        = $this->parse_jenjang_input($this->input->get('jenjang'));
        $level           = strtoupper(trim((string)$this->input->get('level')));
        $kategori_jenis  = strtoupper(trim((string)$this->input->get('kategori')));
        $gender          = trim((string)$this->input->get('gender'));
        $has_kelas_flt   = ($this->input->get('has_kelas_filter') === '1');
        $raw_kat_ids     = $this->parse_kategori_ids($this->input->get('kategori_ids'), $this->input->get('kategori_id'));

        $allKategori = $this->Jadwal_model->get_kategori($this->turnamen_id);

        // Hitung kategori yang sudah memiliki hasil lotting di ps_partai
        $lottedRows = $this->db
            ->select('DISTINCT kategori_id', FALSE)
            ->from('ps_partai')
            ->where('turnamen_id', (int)$this->turnamen_id)
            ->get()
            ->result();
        $lottedKatIds = array();
        foreach ($lottedRows as $lr) {
            $lottedKatIds[(int)$lr->kategori_id] = TRUE;
        }

        // Daftar jenjang unik + progres checklist lotting per jenjang & filter kelas
        $jenjangList = array();
        $kategoriLombaList = array();
        $jenjangStatus = array();
        $filteredKategori = array();
        foreach ($allKategori as $k) {
            $kJenjang = normalize_jenjang($k->jenjang);
            if ($kJenjang !== '' && !in_array($kJenjang, $jenjangList, TRUE)) {
                $jenjangList[] = $kJenjang;
            }
            $kLomba = kategori_lomba_label(isset($k->kategori_lomba) ? $k->kategori_lomba : '', $k->jenis);
            if (!in_array($kLomba, $kategoriLombaList, TRUE)) {
                $kategoriLombaList[] = $kLomba;
            }
            if (!isset($jenjangStatus[$kJenjang])) {
                $jenjangStatus[$kJenjang] = array('done' => 0, 'total' => 0);
            }
            $k->is_lotted = isset($lottedKatIds[(int)$k->id]);
            if ((int)$k->total_peserta > 0) {
                $jenjangStatus[$kJenjang]['total']++;
                if ($k->is_lotted) {
                    $jenjangStatus[$kJenjang]['done']++;
                }
            }
            $isPrestasi = ($k->jenis === 'TANDING_PRESTASI') || (strtoupper((string)$k->sub_kategori) === 'PRESTASI');
            $isSeni     = ($k->jenis === 'SENI');

            $okJ = (empty($jenjangs) || in_array($kJenjang, $jenjangs, TRUE));
            $okL = ($level === '' || ($level === 'PRESTASI' && $isPrestasi) || ($level === 'PEMULA' && !$isPrestasi));
            $okK = ($kategori_jenis === '' || ($kategori_jenis === 'SENI' && $isSeni) || ($kategori_jenis === 'TANDING' && !$isSeni) || ($kLomba === $kategori_jenis));
            $okG = ($gender === '' || $k->gender === $gender);

            if ($okJ && $okL && $okK && $okG) {
                $filteredKategori[] = $k;
            }
        }
        sort($jenjangList);
        sort($kategoriLombaList);

        $filteredKatIds = array();
        foreach ($filteredKategori as $fk) {
            $filteredKatIds[] = (int)$fk->id;
        }
        if ($has_kelas_flt || !empty($raw_kat_ids)) {
            $selected_kat_ids = array_values(array_intersect($filteredKatIds, $raw_kat_ids));
        } else {
            $selected_kat_ids = $filteredKatIds;
        }
        $is_all_kelas_selected = (count($selected_kat_ids) === count($filteredKatIds));
        $kat_id_query = $is_all_kelas_selected ? null : $selected_kat_ids;

        $bye_position = $this->session->userdata('lotting_bye_position');
        if (!in_array($bye_position, array('top', 'below'), TRUE)) {
            $bye_position = 'top';
        }
        $lotting_mode = $this->session->userdata('lotting_mode');
        if (!in_array($lotting_mode, array('diundi', 'tidak_diundi'), TRUE)) {
            $lotting_mode = 'diundi';
        }

        $partaiList = ($is_all_kelas_selected || !empty($selected_kat_ids))
            ? $this->Jadwal_model->get_partai($this->turnamen_id, array(
                'jenjang'        => $jenjangs,
                'level'          => $level,
                'kategori_jenis' => $kategori_jenis,
                'gender'         => $gender,
                'kategori_id'    => $kat_id_query,
            ))
            : array();
        $partaiList = $this->sort_partai_by_kategori_order($partaiList, $filteredKategori);

        $data['page_title']          = 'Undian (Bagan & Pool)';
        $data['jenjang_list']        = $jenjangList;
        $data['kategori_lomba_list'] = $kategoriLombaList;
        $data['jenjang_status']      = $jenjangStatus;
        $data['kategori']            = $filteredKategori;
        $data['partai']              = $partaiList;
        $data['jenjangs']            = $jenjangs;
        $data['level']               = $level;
        $data['kategori_jenis']      = $kategori_jenis;
        $data['gender']              = $gender;
        $data['selected_kat_ids']    = $selected_kat_ids;
        $data['has_kelas_filter']    = ($has_kelas_flt && !$is_all_kelas_selected);
        $data['kategori_id']         = (count($selected_kat_ids) === 1 && !$is_all_kelas_selected) ? $selected_kat_ids[0] : null;
        $data['bye_position']        = $bye_position;
        $data['lotting_mode']        = $lotting_mode;
        $data['has_any_lotting']     = $this->Jadwal_model->has_existing_lotting($this->turnamen_id);
        $data['has_filtered_lotting'] = ($is_all_kelas_selected || !empty($selected_kat_ids))
            ? $this->Jadwal_model->has_existing_lotting($this->turnamen_id, $kat_id_query, array(
                'jenjang'        => $jenjangs,
                'level'          => $level,
                'kategori_jenis' => $kategori_jenis,
                'gender'         => $gender,
            ))
            : FALSE;
        $this->render('admin/lotting', $data);
    }

    public function export_pdf()
    {
        $jenjangs       = $this->parse_jenjang_input($this->input->get('jenjang'));
        $level          = strtoupper(trim((string)$this->input->get('level')));
        $kategori_jenis = strtoupper(trim((string)$this->input->get('kategori')));
        $gender         = trim((string)$this->input->get('gender'));
        $has_kelas_flt  = ($this->input->get('has_kelas_filter') === '1');
        $raw_kat_ids    = $this->parse_kategori_ids($this->input->get('kategori_ids'), $this->input->get('kategori_id'));
        $view_mode      = strtolower(trim((string)$this->input->get('mode')));
        if (!in_array($view_mode, array('bagan', 'tabel'), TRUE)) {
            $view_mode = 'bagan';
        }
        $orient = strtolower(trim((string)$this->input->get('orient')));
        if (!in_array($orient, array('landscape', 'portrait'), TRUE)) {
            $orient = 'landscape';
        }

        $allKategori = $this->Jadwal_model->get_kategori($this->turnamen_id);
        $filteredKategori = array();
        $filteredKatIds = array();
        foreach ($allKategori as $k) {
            $kJenjang   = normalize_jenjang($k->jenjang);
            $kLomba     = kategori_lomba_label(isset($k->kategori_lomba) ? $k->kategori_lomba : '', $k->jenis);
            $isPrestasi = ($k->jenis === 'TANDING_PRESTASI') || (strtoupper((string)$k->sub_kategori) === 'PRESTASI');
            $isSeni     = ($k->jenis === 'SENI');

            $okJ = (empty($jenjangs) || in_array($kJenjang, $jenjangs, TRUE));
            $okL = ($level === '' || ($level === 'PRESTASI' && $isPrestasi) || ($level === 'PEMULA' && !$isPrestasi));
            $okK = ($kategori_jenis === '' || ($kategori_jenis === 'SENI' && $isSeni) || ($kategori_jenis === 'TANDING' && !$isSeni) || ($kLomba === $kategori_jenis));
            $okG = ($gender === '' || $k->gender === $gender);

            if ($okJ && $okL && $okK && $okG) {
                $filteredKategori[] = $k;
                $filteredKatIds[] = (int)$k->id;
            }
        }

        if ($has_kelas_flt || !empty($raw_kat_ids)) {
            $selected_kat_ids = array_values(array_intersect($filteredKatIds, $raw_kat_ids));
        } else {
            $selected_kat_ids = $filteredKatIds;
        }
        $is_all_kelas_selected = (count($selected_kat_ids) === count($filteredKatIds));
        $kat_id_query = $is_all_kelas_selected ? null : $selected_kat_ids;

        $bye_position = $this->session->userdata('lotting_bye_position');
        if (!in_array($bye_position, array('top', 'below'), TRUE)) {
            $bye_position = 'top';
        }

        $partai = ($is_all_kelas_selected || !empty($selected_kat_ids))
            ? $this->Jadwal_model->get_partai($this->turnamen_id, array(
                'jenjang'        => $jenjangs,
                'level'          => $level,
                'kategori_jenis' => $kategori_jenis,
                'gender'         => $gender,
                'kategori_id'    => $kat_id_query,
            ))
            : array();
        $partai = $this->sort_partai_by_kategori_order($partai, $filteredKategori);

        $eventSlug = (!empty($this->active_turnamen) && !empty($this->active_turnamen->nama))
            ? strtolower(preg_replace('/[^a-zA-Z0-9]+/', '_', trim($this->active_turnamen->nama)))
            : 'turnamen';
        $eventSlug = trim($eventSlug, '_');
        if ($eventSlug === '') $eventSlug = 'turnamen';

        $data = array(
            'active_turnamen' => $this->active_turnamen,
            'kategori'        => $filteredKategori,
            'partai'          => $partai,
            'bye_position'    => $bye_position,
            'view_mode'       => $view_mode,
            'orient'          => $orient,
            'file_slug'       => 'bagan_undian_' . $eventSlug . '_' . date('Ymd_His'),
        );

        $this->log_aksi('EXPORT_LOTTING_PDF', 'ps_partai', null, 'Export PDF Bagan Undian (' . count($partai) . ' partai)');
        $this->load->view('admin/lotting_export_pdf', $data);
    }

    public function generate()
    {
        $jenjangs       = $this->parse_jenjang_input($this->input->post('jenjang'));
        $level          = strtoupper(trim((string)$this->input->post('level')));
        $kategori_jenis = strtoupper(trim((string)$this->input->post('kategori')));
        $gender         = trim((string)$this->input->post('gender'));
        $has_kelas_flt  = ($this->input->post('has_kelas_filter') === '1');
        $kat_ids        = $this->parse_kategori_ids($this->input->post('kategori_ids'), $this->input->post('kategori_id'));
        $kat_id_param   = ($has_kelas_flt || !empty($kat_ids)) ? $kat_ids : null;
        $bye_position   = strtolower(trim((string)$this->input->post('bye_position')));
        if (!in_array($bye_position, array('top', 'below'), TRUE)) {
            $bye_position = $this->session->userdata('lotting_bye_position') ?: 'top';
        }
        $this->session->set_userdata('lotting_bye_position', $bye_position);

        $lotting_mode   = strtolower(trim((string)$this->input->post('lotting_mode')));
        if (!in_array($lotting_mode, array('diundi', 'tidak_diundi'), TRUE)) {
            $lotting_mode = $this->session->userdata('lotting_mode') ?: 'diundi';
        }
        $this->session->set_userdata('lotting_mode', $lotting_mode);

        $qs = array();
        if (!empty($jenjangs))      $qs['jenjang']          = $jenjangs;
        if ($level !== '')          $qs['level']            = $level;
        if ($kategori_jenis !== '') $qs['kategori']         = $kategori_jenis;
        if ($gender !== '')         $qs['gender']           = $gender;
        if ($kat_id_param !== null) {
            $qs['has_kelas_filter'] = '1';
            $qs['kategori_ids']     = $kat_id_param;
        }
        $redirectTarget = 'lotting' . (!empty($qs) ? '?' . http_build_query($qs) : '');

        $filter = array(
            'jenjang'        => $jenjangs,
            'level'          => $level,
            'kategori_jenis' => $kategori_jenis,
            'gender'         => $gender,
            'bye_position'   => $bye_position,
            'lotting_mode'   => $lotting_mode,
        );

        // Jika sudah ada hasil undian pada scope ini, wajib verifikasi kode reset (password login)
        if ($this->Jadwal_model->has_existing_lotting($this->turnamen_id, $kat_id_param, $filter)) {
            $resetCode = (string)$this->input->post('reset_code');
            if (!$this->verify_reset_code($resetCode)) {
                $this->log_aksi('GENERATE_LOTTING_DENIED', 'ps_partai', null, 'Gagal undian ulang: kode reset tidak sesuai password login');
                $this->session->set_flashdata('error', 'Kode reset salah! Karena hasil undian sudah ada, masukkan password login Anda untuk memproses ulang.');
                redirect($redirectTarget);
            }
        }

        $res = $this->Jadwal_model->generate_lotting($this->turnamen_id, $kat_id_param, $filter);
        $this->Jadwal_model->reapply_saved_kelola_config($this->turnamen_id);
        $modeLabel = ($lotting_mode === 'tidak_diundi') ? 'Tidak Diundi / Urutan Upload' : 'Diundi / Acak';
        $this->log_aksi('GENERATE_LOTTING', 'ps_partai', null, 'Lotting (' . $modeLabel . ') ' . $res['kategori'] . ' kategori, ' . $res['partai'] . ' partai (BYE: ' . strtoupper($bye_position) . ')');
        $this->session->set_flashdata('success', 'Proses selesai (' . $modeLabel . ', Struktur IPSI, BYE ' . strtoupper($bye_position) . ')! ' . $res['kategori'] . ' kategori diproses, terbentuk ' . $res['partai'] . ' partai.');

        redirect($redirectTarget);
    }

    public function reset()
    {
        if ($this->input->method() !== 'post') {
            $this->session->set_flashdata('error', 'Akses tidak valid. Masukkan kode reset (password login) untuk mereset acakan.');
            redirect('lotting');
        }

        $jenjangs       = $this->parse_jenjang_input($this->input->post('jenjang'));
        $level          = strtoupper(trim((string)$this->input->post('level')));
        $kategori_jenis = strtoupper(trim((string)$this->input->post('kategori')));
        $gender         = trim((string)$this->input->post('gender'));
        $has_kelas_flt  = ($this->input->post('has_kelas_filter') === '1');
        $kat_ids        = $this->parse_kategori_ids($this->input->post('kategori_ids'), $this->input->post('kategori_id'));
        $kat_id_param   = ($has_kelas_flt || !empty($kat_ids)) ? $kat_ids : null;

        $qs = array();
        if (!empty($jenjangs))      $qs['jenjang']          = $jenjangs;
        if ($level !== '')          $qs['level']            = $level;
        if ($kategori_jenis !== '') $qs['kategori']         = $kategori_jenis;
        if ($gender !== '')         $qs['gender']           = $gender;
        if ($kat_id_param !== null) {
            $qs['has_kelas_filter'] = '1';
            $qs['kategori_ids']     = $kat_id_param;
        }
        $redirectTarget = 'lotting' . (!empty($qs) ? '?' . http_build_query($qs) : '');

        $resetCode = (string)$this->input->post('reset_code');
        if (!$this->verify_reset_code($resetCode)) {
            $this->log_aksi('RESET_LOTTING_DENIED', 'ps_partai', null, 'Gagal reset acakan: kode reset tidak sesuai password login');
            $this->session->set_flashdata('error', 'Kode reset salah! Masukkan password login Anda untuk mereset acakan / undian.');
            redirect($redirectTarget);
        }

        $hasFilter = (!empty($jenjangs) || $level !== '' || $kategori_jenis !== '' || $gender !== '' || $kat_id_param !== null);
        if ($hasFilter) {
            $countKat = $this->Jadwal_model->reset_lotting($this->turnamen_id, $kat_id_param, array(
                'jenjang'        => $jenjangs,
                'level'          => $level,
                'kategori_jenis' => $kategori_jenis,
                'gender'         => $gender,
            ));
            $this->log_aksi('RESET_LOTTING_FILTER', 'ps_partai', null, 'Reset acakan sesuai filter (' . $countKat . ' kelas)');
            $this->session->set_flashdata('success', 'Hasil acakan sesuai filter (' . $countKat . ' kelas) berhasil direset.');
            redirect($redirectTarget);
        }

        $this->Jadwal_model->reset_lotting($this->turnamen_id);
        $this->log_aksi('RESET_LOTTING', 'ps_partai', null, 'Reset semua hasil lotting / acakan');
        $this->session->set_flashdata('success', 'Semua hasil acakan / undian berhasil direset. Data peserta & aturan pool tetap aman.');
        redirect('lotting');
    }
}
