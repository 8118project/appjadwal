<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Jadwal extends Admin_Controller
{
    public function __construct()
    {
        parent::__construct();
        $this->load->model('Jadwal_model');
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

    public function index()
    {
        $jenjang        = normalize_jenjang($this->input->get('jenjang'));
        $level          = strtoupper(trim((string)$this->input->get('level')));
        $kategori_jenis = strtoupper(trim((string)$this->input->get('kategori')));
        $gender         = trim((string)$this->input->get('gender'));
        $has_kelas_flt  = ($this->input->get('has_kelas_filter') === '1');
        $raw_kat_ids    = $this->parse_kategori_ids($this->input->get('kategori_ids'), $this->input->get('kategori_id'));
        $gelanggang_id  = $this->input->get('gelanggang_id') ? (int)$this->input->get('gelanggang_id') : null;

        $allKategori = $this->Jadwal_model->get_kategori($this->turnamen_id);
        $gelanggangList = $this->Jadwal_model->get_gelanggang_load($this->turnamen_id);
        $jenjangList = array();
        $kategoriLombaList = array();
        $filteredKelas = array();

        foreach ($allKategori as $k) {
            $kJenjang = normalize_jenjang($k->jenjang);
            if ($kJenjang !== '' && !in_array($kJenjang, $jenjangList, TRUE)) {
                $jenjangList[] = $kJenjang;
            }
            $kLomba = kategori_lomba_label(isset($k->kategori_lomba) ? $k->kategori_lomba : '', $k->jenis);
            if (!in_array($kLomba, $kategoriLombaList, TRUE)) {
                $kategoriLombaList[] = $kLomba;
            }
            $isPrestasi = ($k->jenis === 'TANDING_PRESTASI') || (strtoupper((string)$k->sub_kategori) === 'PRESTASI');
            $isSeni     = ($k->jenis === 'SENI');

            $okJ = ($jenjang === '' || $kJenjang === $jenjang);
            $okL = ($level === '' || ($level === 'PRESTASI' && $isPrestasi) || ($level === 'PEMULA' && !$isPrestasi));
            $okK = ($kategori_jenis === '' || ($kategori_jenis === 'SENI' && $isSeni) || ($kategori_jenis === 'TANDING' && !$isSeni) || ($kLomba === $kategori_jenis));
            $okG = ($gender === '' || $k->gender === $gender);

            if ($okJ && $okL && $okK && $okG) {
                $filteredKelas[] = $k;
            }
        }
        sort($jenjangList);
        sort($kategoriLombaList);

        $filteredKatIds = array();
        foreach ($filteredKelas as $fk) {
            $filteredKatIds[] = (int)$fk->id;
        }
        if ($has_kelas_flt || !empty($raw_kat_ids)) {
            $selected_kat_ids = array_values(array_intersect($filteredKatIds, $raw_kat_ids));
        } else {
            $selected_kat_ids = $filteredKatIds;
        }
        $is_all_kelas_selected = (count($selected_kat_ids) === count($filteredKatIds));
        $kat_id_query = $is_all_kelas_selected ? null : $selected_kat_ids;

        $partaiFiltered = ($is_all_kelas_selected || !empty($selected_kat_ids))
            ? $this->Jadwal_model->get_partai($this->turnamen_id, array(
                'jenjang'        => $jenjang,
                'level'          => $level,
                'kategori_jenis' => $kategori_jenis,
                'gender'         => $gender,
                'kategori_id'    => $kat_id_query,
                'gelanggang_id'  => $gelanggang_id,
            ))
            : array();

        $bye_position = $this->session->userdata('lotting_bye_pos');
        if (!in_array($bye_position, array('top', 'below'), TRUE)) {
            $bye_position = 'top';
        }
        $lotting_mode = $this->session->userdata('lotting_mode');
        if (!in_array($lotting_mode, array('diundi', 'tidak_diundi'), TRUE)) {
            $lotting_mode = 'diundi';
        }
        $valid_schemes = array('babak_terdalam', 'batch_sf_final', 'per_kelas_tuntas', 'babak_awal');
        $schemeMap     = $this->Jadwal_model->get_scheme_config($this->turnamen_id);
        $req_scheme    = strtolower(trim((string)$this->input->get('scheme')));
        if (in_array($req_scheme, $valid_schemes, TRUE)) {
            $default_scheme = $req_scheme;
        } else {
            $default_scheme = $this->Jadwal_model->resolve_scheme($schemeMap, $kategori_jenis, $level, $jenjang);
        }

        // Urutkan semua partai pada halaman Generate Jadwal sesuai skema masing-masing level/jenjang
        if (!empty($partaiFiltered)) {
            if (in_array($req_scheme, $valid_schemes, TRUE)) {
                $partaiFiltered = $this->Jadwal_model->sort_partai_by_scheme($partaiFiltered, $req_scheme);
            } else {
                $partaiFiltered = $this->Jadwal_model->sort_partai_by_scheme_map($partaiFiltered, $schemeMap);
            }
        }

        $data['page_title']          = 'Generate Jadwal Pertandingan';
        $data['jenjang_list']        = $jenjangList;
        $data['kategori_lomba_list'] = $kategoriLombaList;
        $data['kelas_list']          = $filteredKelas;
        $data['gelanggang_list'] = $gelanggangList;
        $data['jenjang']         = $jenjang;
        $data['level']           = $level;
        $data['kategori_jenis']  = $kategori_jenis;
        $data['gender']          = $gender;
        $data['selected_kat_ids'] = $selected_kat_ids;
        $data['has_kelas_filter'] = ($has_kelas_flt && !$is_all_kelas_selected);
        $data['kategori_id']     = (count($selected_kat_ids) === 1 && !$is_all_kelas_selected) ? $selected_kat_ids[0] : null;
        $data['gelanggang_id']   = $gelanggang_id;
        $data['bye_position']         = $bye_position;
        $data['lotting_mode']         = $lotting_mode;
        $data['schedule_scheme']      = $default_scheme;
        $data['partai']               = $partaiFiltered;
        $data['dual_jurus_map']       = $this->Jadwal_model->get_dual_jurus_jenjang($this->turnamen_id);
        $data['has_existing_lotting'] = ($is_all_kelas_selected || !empty($selected_kat_ids))
            ? $this->Jadwal_model->has_existing_lotting($this->turnamen_id, $kat_id_query, array(
                'jenjang'        => $jenjang,
                'level'          => $level,
                'kategori_jenis' => $kategori_jenis,
                'gender'         => $gender,
            ))
            : FALSE;
        $this->render('admin/jadwal', $data);
    }

    public function kelola()
    {
        $gelanggang_id = $this->input->get('gelanggang_id') ? (int)$this->input->get('gelanggang_id') : null;
        $rumpun_cfg    = $this->Jadwal_model->get_rumpun_config($this->turnamen_id);
        $rumpun_list   = $rumpun_cfg['rumpuns'];
        $jenj_to_rmp   = $rumpun_cfg['jenjang_to_rumpun'];

        $validRmpIds = array();
        foreach ($rumpun_list as $rmp) {
            $validRmpIds[] = $rmp['id'];
        }
        $rumpun_filter = trim((string)$this->input->get('rumpun'));
        if (!in_array($rumpun_filter, $validRmpIds, TRUE)) {
            $rumpun_filter = '';
        }
        $kat_filter = strtoupper(trim((string)$this->input->get('kat')));
        if (!in_array($kat_filter, array('SENI', 'TANDING'), TRUE)) {
            $kat_filter = '';
        }

        $allGelanggang = $this->Jadwal_model->get_gelanggang_load($this->turnamen_id);
        usort($allGelanggang, function($a, $b) {
            return strnatcasecmp((string)$a->kode, (string)$b->kode);
        });
        $activeGelanggang = array();
        foreach ($allGelanggang as $g) {
            if (!empty($g->aktif)) {
                $activeGelanggang[] = $g;
            }
        }

        $blocks         = $this->Jadwal_model->get_classification_blocks($this->turnamen_id);
        $recommendation = $this->Jadwal_model->recommend_even_distribution($this->turnamen_id);

        $partaiAll = $this->Jadwal_model->get_partai($this->turnamen_id, array(
            'only_scheduled' => TRUE,
        ));

        // Hitung statistik aktual Jurus vs Tanding & rumpun custom per Gelanggang
        $arenaStats = array();
        foreach ($activeGelanggang as $g) {
            $gid = (int)$g->id;
            $arenaStats[$gid] = array(
                'id'             => $gid,
                'nama'           => $g->nama,
                'kode'           => $g->kode,
                'jurus_partai'   => 0,
                'tanding_partai' => 0,
                'total_partai'   => 0,
                'rumpun_names'   => array(),
                'min_no'         => null,
                'max_no'         => null,
            );
        }

        $katPoolSet = array();
        foreach ($partaiAll as $pt) {
            $katPoolSet[(int)$pt->kategori_id][max(1, (int)$pt->pool_no)] = TRUE;
            $gid = (int)$pt->gelanggang_id;
            $jKey = strtoupper(preg_replace('/\s+/', ' ', trim((string)$pt->kategori_jenjang)));
            $ptRmpId   = isset($jenj_to_rmp[$jKey]) ? $jenj_to_rmp[$jKey]['id'] : '';
            $ptRmpNama = isset($jenj_to_rmp[$jKey]) ? $jenj_to_rmp[$jKey]['nama'] : '';

            if (isset($arenaStats[$gid])) {
                if ($ptRmpNama !== '') {
                    $arenaStats[$gid]['rumpun_names'][$ptRmpNama] = TRUE;
                }
                $okRumpun = ($rumpun_filter === '' || $ptRmpId === $rumpun_filter);
                $okKat    = ($kat_filter === '' || ($kat_filter === 'SENI' && $pt->kategori_jenis === 'SENI') || ($kat_filter === 'TANDING' && $pt->kategori_jenis !== 'SENI'));
                if ($okRumpun && $okKat) {
                    $arenaStats[$gid]['total_partai']++;
                    if ($pt->kategori_jenis === 'SENI') {
                        $arenaStats[$gid]['jurus_partai']++;
                    } else {
                        $arenaStats[$gid]['tanding_partai']++;
                    }
                    $noP = (int)$pt->no_partai;
                    if ($noP > 0) {
                        if ($arenaStats[$gid]['min_no'] === null || $noP < $arenaStats[$gid]['min_no']) $arenaStats[$gid]['min_no'] = $noP;
                        if ($arenaStats[$gid]['max_no'] === null || $noP > $arenaStats[$gid]['max_no']) $arenaStats[$gid]['max_no'] = $noP;
                    }
                }
            }
        }

        if ((!$gelanggang_id || empty($arenaStats[$gelanggang_id]['total_partai'])) && !empty($partaiAll)) {
            foreach ($activeGelanggang as $g) {
                $gid = (int)$g->id;
                if (!empty($arenaStats[$gid]['total_partai'])) {
                    $gelanggang_id = $gid;
                    break;
                }
            }
        }

        $partaiFiltered = array();
        foreach ($partaiAll as $pt) {
            $gid = (int)$pt->gelanggang_id;
            if ($gelanggang_id && $gid !== $gelanggang_id) continue;
            $jKey = strtoupper(preg_replace('/\s+/', ' ', trim((string)$pt->kategori_jenjang)));
            $ptRmpId = isset($jenj_to_rmp[$jKey]) ? $jenj_to_rmp[$jKey]['id'] : '';
            if ($rumpun_filter !== '' && $ptRmpId !== $rumpun_filter) continue;
            if ($kat_filter === 'SENI' && $pt->kategori_jenis !== 'SENI') continue;
            if ($kat_filter === 'TANDING' && $pt->kategori_jenis === 'SENI') continue;
            $partaiFiltered[] = $pt;
        }

        $valid_schemes   = array('babak_terdalam', 'batch_sf_final', 'per_kelas_tuntas', 'babak_awal');
        $saved_scheme    = $this->session->userdata('jadwal_scheme');
        $schedule_scheme = in_array($saved_scheme, $valid_schemes, TRUE) ? $saved_scheme : 'babak_terdalam';

        $saved_kelola      = $this->Jadwal_model->get_kelola_config($this->turnamen_id);
        $kelola_opts       = ($saved_kelola && !empty($saved_kelola['opts'])) ? $saved_kelola['opts'] : array();

        $data['page_title']        = 'Master Kelola Jadwal';
        $data['active_gelanggang'] = $activeGelanggang;
        $data['arena_stats']       = $arenaStats;
        $data['blocks']            = $blocks;
        $data['recommendation']    = $recommendation;
        $data['rumpun_cfg']        = $rumpun_cfg;
        $data['gelanggang_id']     = $gelanggang_id;
        $data['rumpun_filter']     = $rumpun_filter;
        $data['kat_filter']        = $kat_filter;
        $data['kat_pool_set']      = $katPoolSet;
        $data['schedule_scheme']   = $schedule_scheme;
        $data['kelola_opts']       = $kelola_opts;
        $data['partai']            = $partaiFiltered;
        $data['dual_jurus_map']    = $this->Jadwal_model->get_dual_jurus_jenjang($this->turnamen_id);
        $data['total_scheduled']   = count($partaiAll);
        $this->render('admin/jadwal_kelola', $data);
    }

    public function pertandingan()
    {
        $gelanggang_id = $this->input->get('gelanggang_id') ? (int)$this->input->get('gelanggang_id') : null;
        $rumpun_cfg    = $this->Jadwal_model->get_rumpun_config($this->turnamen_id);
        $rumpun_list   = $rumpun_cfg['rumpuns'];
        $jenj_to_rmp   = $rumpun_cfg['jenjang_to_rumpun'];

        $validRmpIds = array();
        foreach ($rumpun_list as $rmp) {
            $validRmpIds[] = $rmp['id'];
        }
        $rumpun_filter = trim((string)$this->input->get('rumpun'));
        if (!in_array($rumpun_filter, $validRmpIds, TRUE)) {
            $rumpun_filter = '';
        }
        $kat_filter = strtoupper(trim((string)$this->input->get('kat')));
        if (!in_array($kat_filter, array('SENI', 'TANDING'), TRUE)) {
            $kat_filter = '';
        }

        $allGelanggang = $this->Jadwal_model->get_gelanggang_load($this->turnamen_id);
        usort($allGelanggang, function($a, $b) {
            return strnatcasecmp((string)$a->kode, (string)$b->kode);
        });
        $activeGelanggang = array();
        foreach ($allGelanggang as $g) {
            if (!empty($g->aktif)) {
                $activeGelanggang[] = $g;
            }
        }

        $partaiAll = $this->Jadwal_model->get_partai($this->turnamen_id, array(
            'only_scheduled' => TRUE,
        ));

        $arenaStats = array();
        foreach ($activeGelanggang as $g) {
            $gid = (int)$g->id;
            $arenaStats[$gid] = array(
                'id'             => $gid,
                'nama'           => $g->nama,
                'kode'           => $g->kode,
                'jurus_partai'   => 0,
                'tanding_partai' => 0,
                'total_partai'   => 0,
                'rumpun_names'   => array(),
                'min_no'         => null,
                'max_no'         => null,
            );
        }

        $katPoolSet = array();
        foreach ($partaiAll as $pt) {
            $katPoolSet[(int)$pt->kategori_id][max(1, (int)$pt->pool_no)] = TRUE;
            $gid = (int)$pt->gelanggang_id;
            $jKey = strtoupper(preg_replace('/\s+/', ' ', trim((string)$pt->kategori_jenjang)));
            $ptRmpId   = isset($jenj_to_rmp[$jKey]) ? $jenj_to_rmp[$jKey]['id'] : '';
            $ptRmpNama = isset($jenj_to_rmp[$jKey]) ? $jenj_to_rmp[$jKey]['nama'] : '';

            if (isset($arenaStats[$gid])) {
                if ($ptRmpNama !== '') {
                    $arenaStats[$gid]['rumpun_names'][$ptRmpNama] = TRUE;
                }
                $okRumpun = ($rumpun_filter === '' || $ptRmpId === $rumpun_filter);
                $okKat    = ($kat_filter === '' || ($kat_filter === 'SENI' && $pt->kategori_jenis === 'SENI') || ($kat_filter === 'TANDING' && $pt->kategori_jenis !== 'SENI'));
                if ($okRumpun && $okKat) {
                    $arenaStats[$gid]['total_partai']++;
                    if ($pt->kategori_jenis === 'SENI') {
                        $arenaStats[$gid]['jurus_partai']++;
                    } else {
                        $arenaStats[$gid]['tanding_partai']++;
                    }
                    $noP = (int)$pt->no_partai;
                    if ($noP > 0) {
                        if ($arenaStats[$gid]['min_no'] === null || $noP < $arenaStats[$gid]['min_no']) $arenaStats[$gid]['min_no'] = $noP;
                        if ($arenaStats[$gid]['max_no'] === null || $noP > $arenaStats[$gid]['max_no']) $arenaStats[$gid]['max_no'] = $noP;
                    }
                }
            }
        }

        if ((!$gelanggang_id || empty($arenaStats[$gelanggang_id]['total_partai'])) && !empty($partaiAll)) {
            foreach ($activeGelanggang as $g) {
                $gid = (int)$g->id;
                if (!empty($arenaStats[$gid]['total_partai'])) {
                    $gelanggang_id = $gid;
                    break;
                }
            }
        }

        $partaiFiltered = array();
        foreach ($partaiAll as $pt) {
            $gid = (int)$pt->gelanggang_id;
            if ($gelanggang_id && $gid !== $gelanggang_id) continue;
            $jKey = strtoupper(preg_replace('/\s+/', ' ', trim((string)$pt->kategori_jenjang)));
            $ptRmpId = isset($jenj_to_rmp[$jKey]) ? $jenj_to_rmp[$jKey]['id'] : '';
            if ($rumpun_filter !== '' && $ptRmpId !== $rumpun_filter) continue;
            if ($kat_filter === 'SENI' && $pt->kategori_jenis !== 'SENI') continue;
            if ($kat_filter === 'TANDING' && $pt->kategori_jenis === 'SENI') continue;
            $partaiFiltered[] = $pt;
        }

        $data['page_title']        = 'Jadwal Pertandingan';
        $data['active_gelanggang'] = $activeGelanggang;
        $data['arena_stats']       = $arenaStats;
        $data['rumpun_cfg']        = $rumpun_cfg;
        $data['gelanggang_id']     = $gelanggang_id;
        $data['rumpun_filter']     = $rumpun_filter;
        $data['kat_filter']        = $kat_filter;
        $data['kat_pool_set']      = $katPoolSet;
        $data['partai']            = $partaiFiltered;
        $data['dual_jurus_map']    = $this->Jadwal_model->get_dual_jurus_jenjang($this->turnamen_id);
        $data['total_scheduled']   = count($partaiAll);
        $this->render('admin/jadwal_pertandingan', $data);
    }

    public function save_rumpun()
    {
        if ($this->input->post('reset_default')) {
            $this->Jadwal_model->save_rumpun_config($this->turnamen_id, null);
            $this->Jadwal_model->apply_scheme_to_scheduled($this->turnamen_id);
            $this->log_aksi('RESET_RUMPUN', 'ps_kelola_config', null, 'Reset klasifikasi rumpun ke default');
            $this->session->set_flashdata('success', 'Klasifikasi rumpun dikembalikan ke default (Usia Dini – Pra Remaja & Remaja – Dewasa).');
            redirect('jadwal/kelola');
        }

        $names    = $this->input->post('rumpun_nama');
        $jenjangs = $this->input->post('rumpun_jenjang');
        $urutans  = $this->input->post('rumpun_urutan');
        $rumpuns  = array();
        if (is_array($names)) {
            $seq = 1;
            foreach ($names as $idx => $nm) {
                $nm = trim((string)$nm);
                if ($nm === '') continue;
                $jList = (is_array($jenjangs) && isset($jenjangs[$idx]) && is_array($jenjangs[$idx])) ? $jenjangs[$idx] : array();
                $cleanJ = array();
                foreach ($jList as $jv) {
                    $jv = normalize_jenjang($jv);
                    if ($jv !== '' && !in_array($jv, $cleanJ, TRUE)) $cleanJ[] = $jv;
                }
                $uMode = (is_array($urutans) && isset($urutans[$idx]) && $urutans[$idx] === 'gabung_babak')
                    ? 'gabung_babak' : 'pisah_jenjang';
                $rumpuns[] = array(
                    'id'             => 'R' . $seq,
                    'nama'           => $nm,
                    'jenjangs'       => $cleanJ,
                    'urutan_jenjang' => $uMode,
                );
                $seq++;
            }
        }

        if (empty($rumpuns)) {
            $this->session->set_flashdata('error', 'Minimal harus ada 1 rumpun dengan nama yang valid.');
            redirect('jadwal/kelola');
        }

        $this->Jadwal_model->save_rumpun_config($this->turnamen_id, $rumpuns);
        $this->Jadwal_model->apply_scheme_to_scheduled($this->turnamen_id);
        $this->log_aksi('SAVE_RUMPUN', 'ps_kelola_config', null, 'Customize ' . count($rumpuns) . ' rumpun klasifikasi');
        $this->session->set_flashdata('success', 'Klasifikasi rumpun berhasil disimpan (' . count($rumpuns) . ' rumpun). Rekomendasi, filter & urutan jadwal rumpun otomatis diperbarui.');
        redirect('jadwal/kelola');
    }

    public function set_rumpun_mode()
    {
        if ($this->input->method() !== 'post') {
            redirect('jadwal/pertandingan');
        }

        $rumpunId = trim((string)$this->input->post('rumpun_id'));
        $mode     = trim((string)$this->input->post('urutan_jenjang'));
        $mode     = ($mode === 'gabung_babak') ? 'gabung_babak' : 'pisah_jenjang';
        $retUrl   = trim((string)$this->input->post('return_url'));
        if ($retUrl === '' || strpos($retUrl, 'jadwal/') !== 0) {
            $retUrl = 'jadwal/pertandingan';
        }

        $cfg     = $this->Jadwal_model->get_rumpun_config($this->turnamen_id);
        $rumpuns = isset($cfg['rumpuns']) ? $cfg['rumpuns'] : array();
        $found   = null;

        foreach ($rumpuns as &$rmp) {
            if ($rmp['id'] === $rumpunId) {
                $rmp['urutan_jenjang'] = $mode;
                $found = $rmp['nama'];
            } elseif (!isset($rmp['urutan_jenjang'])) {
                $rmp['urutan_jenjang'] = 'pisah_jenjang';
            }
        }
        unset($rmp);

        if ($found === null) {
            $this->session->set_flashdata('error', 'Rumpun tidak ditemukan.');
            redirect($retUrl);
        }

        $this->Jadwal_model->save_rumpun_config($this->turnamen_id, $rumpuns);
        $updated = $this->Jadwal_model->apply_scheme_to_scheduled($this->turnamen_id);

        $modeLabel = ($mode === 'gabung_babak')
            ? 'Gabung per Babak (1/4 → Semi Final → Final)'
            : 'Pisah per Jenjang (Skema Sekarang)';
        $this->log_aksi('SET_RUMPUN_MODE', 'ps_kelola_config', null, 'Ubah urutan rumpun ' . $found . ' menjadi ' . $modeLabel);
        $this->session->set_flashdata('success', 'Urutan jadwal rumpun "' . $found . '" diubah ke ' . $modeLabel . ($updated > 0 ? ' (' . $updated . ' partai ditata ulang).' : '.'));
        redirect($retUrl);
    }

    public function set_gelanggang_count()
    {
        $jumlah = max(1, min(20, (int)$this->input->post('jumlah_gelanggang')));
        $active = $this->Jadwal_model->sync_gelanggang_count($this->turnamen_id, $jumlah);
        $this->log_aksi('SET_GELANGGANG_COUNT', 'ps_gelanggang', null, 'Atur jumlah gelanggang aktif menjadi ' . $active);
        $this->session->set_flashdata('success', 'Jumlah gelanggang aktif berhasil diatur menjadi ' . $active . ' gelanggang (G1 - G' . $active . ').');
        redirect('jadwal/kelola');
    }

    public function save_distribution()
    {
        if ($this->input->method() !== 'post') {
            $this->session->set_flashdata('error', 'Akses tidak valid. Masukkan password akun Anda untuk menyimpan pembagian & penomoran.');
            redirect('jadwal/kelola');
        }

        $resetCode = (string)$this->input->post('reset_code');
        if (!$this->verify_reset_code($resetCode)) {
            $this->log_aksi('SAVE_DISTRIBUTION_DENIED', 'ps_partai', null, 'Gagal simpan pembagian & penomoran: password akun tidak sesuai');
            $this->session->set_flashdata('error', 'Password akun salah! Perubahan pembagian & penomoran dibatalkan.');
            redirect('jadwal/kelola');
        }

        $assignments = $this->input->post('assign');
        if (!is_array($assignments)) $assignments = array();

        $scheme = strtolower(trim((string)$this->input->post('schedule_scheme')));
        if (!in_array($scheme, array('babak_terdalam', 'batch_sf_final', 'per_kelas_tuntas', 'babak_awal'), TRUE)) {
            $scheme = 'babak_terdalam';
        }
        $this->session->set_userdata('jadwal_scheme', $scheme);

        $opts = array(
            'hari'           => $this->input->post('hari') ?: 1,
            'sesi'           => $this->input->post('sesi') ?: 'Pagi',
            'numbering'      => $this->input->post('numbering'),
            'kat_numbering'  => $this->input->post('kat_numbering'),
            'start_no'       => $this->input->post('start_no'),
            'arena_start_no' => $this->input->post('arena_start_no'),
            'assign_quota'   => $this->input->post('assign_quota'),
            'scheme'         => $scheme,
        );
        $res = $this->Jadwal_model->apply_kelola_distribution($this->turnamen_id, $assignments, $opts);
        if (!$res['ok']) {
            $this->session->set_flashdata('error', $res['msg']);
            redirect('jadwal/kelola');
        }
        $this->log_aksi('SAVE_DISTRIBUTION', 'ps_partai', null, 'Kelola jadwal: ' . $res['scheduled'] . ' partai diterapkan ke ' . $res['arenas'] . ' gelanggang');
        $this->session->set_flashdata('success', 'Pembagian gelanggang & penomoran berhasil disimpan! ' . $res['scheduled'] . ' partai langsung terplot ke gelanggang.');
        redirect('jadwal/kelola#hasilPlotGelanggang');
    }

    public function apply_recommendation()
    {
        if ($this->input->method() !== 'post') {
            $this->session->set_flashdata('error', 'Akses tidak valid. Masukkan password akun Anda untuk menerapkan rekomendasi pembagian.');
            redirect('jadwal/kelola');
        }

        $resetCode = (string)$this->input->post('reset_code');
        if (!$this->verify_reset_code($resetCode)) {
            $this->log_aksi('APPLY_RECOMMENDATION_DENIED', 'ps_partai', null, 'Gagal terapkan rekomendasi pembagian: password akun tidak sesuai');
            $this->session->set_flashdata('error', 'Password akun salah! Penerapan rekomendasi pembagian dibatalkan.');
            redirect('jadwal/kelola');
        }

        $rec = $this->Jadwal_model->recommend_even_distribution($this->turnamen_id);
        if (empty($rec['map'])) {
            $this->session->set_flashdata('error', 'Belum ada partai hasil undian atau belum ada gelanggang aktif untuk dibuatkan rekomendasi.');
            redirect('jadwal/kelola');
        }
        $scheme = strtolower(trim((string)$this->input->post('schedule_scheme')));
        if (!in_array($scheme, array('babak_terdalam', 'batch_sf_final', 'per_kelas_tuntas', 'babak_awal'), TRUE)) {
            $scheme = $this->session->userdata('jadwal_scheme') ?: 'babak_terdalam';
        }
        $savedKelola = $this->Jadwal_model->get_kelola_config($this->turnamen_id);
        $savedOpts   = ($savedKelola && !empty($savedKelola['opts'])) ? $savedKelola['opts'] : array();
        $opts = array(
            'hari'          => $this->input->post('hari') ?: 1,
            'sesi'          => $this->input->post('sesi') ?: 'Pagi',
            'numbering'     => $this->input->post('numbering') ?: (!empty($savedOpts['numbering']) ? $savedOpts['numbering'] : 'per_gelanggang'),
            'kat_numbering' => $this->input->post('kat_numbering') ?: (!empty($savedOpts['kat_numbering']) ? $savedOpts['kat_numbering'] : 'lanjut'),
            'start_no'      => $this->input->post('start_no') ?: (!empty($savedOpts['start_no']) ? $savedOpts['start_no'] : 1),
            'scheme'        => $scheme,
        );
        $res = $this->Jadwal_model->apply_kelola_distribution($this->turnamen_id, $rec['map'], $opts);
        $this->log_aksi('APPLY_RECOMMENDATION', 'ps_partai', null, 'Terapkan rekomendasi merata: ' . $res['scheduled'] . ' partai ke ' . $res['arenas'] . ' gelanggang');
        $this->session->set_flashdata('success', 'Rekomendasi pembagian merata berhasil diterapkan! ' . $res['scheduled'] . ' partai dibagi ke ' . $res['arenas'] . ' gelanggang (selisih max-min: ' . $rec['diff_partai'] . ' partai).');
        redirect('jadwal/kelola');
    }

    public function lotting()
    {
        $jenjang        = trim((string)$this->input->post('jenjang'));
        $level          = strtoupper(trim((string)$this->input->post('level')));
        $kategori_jenis = strtoupper(trim((string)$this->input->post('kategori')));
        $gender         = trim((string)$this->input->post('gender'));
        $has_kelas_flt  = ($this->input->post('has_kelas_filter') === '1');
        $kat_ids        = $this->parse_kategori_ids($this->input->post('kategori_ids'), $this->input->post('kategori_id'));
        $kategori_id    = empty($kat_ids) ? null : ((count($kat_ids) === 1) ? $kat_ids[0] : $kat_ids);
        $log_kat_id     = (count($kat_ids) === 1) ? $kat_ids[0] : null;
        $bye_position   = strtolower(trim((string)$this->input->post('bye_position')));
        if (!in_array($bye_position, array('top', 'below'), TRUE)) {
            $bye_position = 'top';
        }
        $this->session->set_userdata('lotting_bye_pos', $bye_position);

        $lotting_mode   = strtolower(trim((string)$this->input->post('lotting_mode')));
        if (!in_array($lotting_mode, array('diundi', 'tidak_diundi'), TRUE)) {
            $lotting_mode = $this->session->userdata('lotting_mode') ?: 'diundi';
        }
        $this->session->set_userdata('lotting_mode', $lotting_mode);

        $qsParams = array_filter(array(
            'jenjang'     => $jenjang,
            'level'       => $level,
            'kategori'    => $kategori_jenis,
            'gender'      => $gender,
        ));
        if ($has_kelas_flt && !empty($kat_ids)) {
            $qsParams['has_kelas_filter'] = '1';
            $qsParams['kategori_ids']     = $kat_ids;
        } elseif (!empty($kat_ids)) {
            $qsParams['kategori_ids']     = $kat_ids;
        }
        $qs = http_build_query($qsParams);
        $redirectTarget = 'jadwal' . ($qs !== '' ? '?' . $qs : '');
        if ($has_kelas_flt && empty($kat_ids)) {
            $this->session->set_flashdata('error', 'Pilih minimal 1 kelas pada filter terlebih dahulu.');
            redirect('jadwal?' . http_build_query(array_filter(array('jenjang' => $jenjang, 'level' => $level, 'kategori' => $kategori_jenis, 'gender' => $gender, 'has_kelas_filter' => '1'))));
        }

        $filter = array(
            'jenjang'        => $jenjang,
            'level'          => $level,
            'kategori_jenis' => $kategori_jenis,
            'gender'         => $gender,
            'bye_position'   => $bye_position,
            'lotting_mode'   => $lotting_mode,
        );

        // Jika sudah ada hasil undian pada klasifikasi ini, wajib verifikasi kode reset (password login)
        if ($this->Jadwal_model->has_existing_lotting($this->turnamen_id, $kategori_id, $filter)) {
            $resetCode = (string)$this->input->post('reset_code');
            if (!$this->verify_reset_code($resetCode)) {
                $this->log_aksi('GENERATE_LOTTING_DENIED', 'ps_partai', $log_kat_id, 'Gagal undian ulang dari halaman Jadwal: kode reset tidak sesuai password login');
                $this->session->set_flashdata('error', 'Kode reset salah! Karena hasil undian sudah ada, masukkan password login Anda untuk memproses ulang.');
                redirect($redirectTarget);
            }
        }

        $res = $this->Jadwal_model->generate_lotting($this->turnamen_id, $kategori_id, $filter);
        $this->Jadwal_model->reapply_saved_kelola_config($this->turnamen_id);
        $modeLabel = ($lotting_mode === 'tidak_diundi') ? 'Tidak Diundi / Urutan Upload' : 'Diundi / Acak';
        $this->log_aksi('GENERATE_LOTTING', 'ps_partai', $log_kat_id, 'Undian dari halaman Jadwal (' . $modeLabel . ', BYE: ' . strtoupper($bye_position) . '): ' . $res['kategori'] . ' kelas, ' . $res['partai'] . ' partai');
        $this->session->set_flashdata('success', 'Proses selesai (' . $modeLabel . ')! ' . $res['kategori'] . ' kelas berhasil diproses menjadi ' . $res['partai'] . ' partai (BYE: ' . strtoupper($bye_position) . ').');

        redirect($redirectTarget);
    }

    public function reset_lotting()
    {
        if ($this->input->method() !== 'post') {
            $this->session->set_flashdata('error', 'Akses tidak valid. Masukkan kode reset (password login) untuk mereset undian.');
            redirect('jadwal');
        }

        $jenjang        = trim((string)$this->input->post('jenjang'));
        $level          = strtoupper(trim((string)$this->input->post('level')));
        $kategori_jenis = strtoupper(trim((string)$this->input->post('kategori')));
        $gender         = trim((string)$this->input->post('gender'));
        $has_kelas_flt  = ($this->input->post('has_kelas_filter') === '1');
        $kat_ids        = $this->parse_kategori_ids($this->input->post('kategori_ids'), $this->input->post('kategori_id'));
        $kategori_id    = empty($kat_ids) ? null : ((count($kat_ids) === 1) ? $kat_ids[0] : $kat_ids);
        $log_kat_id     = (count($kat_ids) === 1) ? $kat_ids[0] : null;

        $qsParams = array_filter(array(
            'jenjang'     => $jenjang,
            'level'       => $level,
            'kategori'    => $kategori_jenis,
            'gender'      => $gender,
        ));
        if ($has_kelas_flt && !empty($kat_ids)) {
            $qsParams['has_kelas_filter'] = '1';
            $qsParams['kategori_ids']     = $kat_ids;
        } elseif (!empty($kat_ids)) {
            $qsParams['kategori_ids']     = $kat_ids;
        }
        $qs = http_build_query($qsParams);
        $redirectTarget = 'jadwal' . ($qs !== '' ? '?' . $qs : '');
        if ($has_kelas_flt && empty($kat_ids)) {
            $this->session->set_flashdata('error', 'Pilih minimal 1 kelas pada filter terlebih dahulu.');
            redirect('jadwal?' . http_build_query(array_filter(array('jenjang' => $jenjang, 'level' => $level, 'kategori' => $kategori_jenis, 'gender' => $gender, 'has_kelas_filter' => '1'))));
        }

        $resetCode = (string)$this->input->post('reset_code');
        if (!$this->verify_reset_code($resetCode)) {
            $this->log_aksi('RESET_LOTTING_DENIED', 'ps_partai', $log_kat_id, 'Gagal reset undian dari halaman Jadwal: kode reset tidak sesuai password login');
            $this->session->set_flashdata('error', 'Kode reset salah! Masukkan password login Anda untuk mereset undian.');
            redirect($redirectTarget);
        }

        $filter = array(
            'jenjang'        => $jenjang,
            'level'          => $level,
            'kategori_jenis' => $kategori_jenis,
            'gender'         => $gender,
        );
        $this->Jadwal_model->reset_lotting($this->turnamen_id, $kategori_id, $filter);
        $hasScope = ($jenjang !== '' || $level !== '' || $kategori_jenis !== '' || $gender !== '' || !empty($kategori_id));
        $this->log_aksi('RESET_LOTTING', 'ps_partai', $log_kat_id, 'Reset undian dari halaman Jadwal (' . ($hasScope ? 'sesuai klasifikasi' : 'semua kategori') . ')');
        $this->session->set_flashdata('success', $hasScope ? 'Hasil undian untuk klasifikasi ini berhasil direset.' : 'Semua hasil undian berhasil direset.');

        redirect($redirectTarget);
    }

    public function apply_scheme()
    {
        $valid_schemes = array('babak_terdalam', 'batch_sf_final', 'per_kelas_tuntas', 'babak_awal');
        $scheme = strtolower(trim((string)$this->input->post('schedule_scheme')));
        if (!in_array($scheme, $valid_schemes, TRUE)) {
            $scheme = 'babak_terdalam';
        }
        $this->session->set_userdata('jadwal_scheme', $scheme);

        $jenjang        = trim((string)$this->input->post('jenjang'));
        $level          = strtoupper(trim((string)$this->input->post('level')));
        $kategori_jenis = strtoupper(trim((string)$this->input->post('kategori')));
        $gender         = trim((string)$this->input->post('gender'));
        $has_kelas_flt  = ($this->input->post('has_kelas_filter') === '1');
        $kat_ids        = $this->parse_kategori_ids($this->input->post('kategori_ids'), $this->input->post('kategori_id'));
        $kategori_id    = empty($kat_ids) ? null : ((count($kat_ids) === 1) ? $kat_ids[0] : $kat_ids);
        $log_kat_id     = (count($kat_ids) === 1) ? $kat_ids[0] : null;
        $numbering      = ($this->input->post('numbering') === 'global') ? 'global' : 'per_gelanggang';

        // Simpan skema sesuai scope:
        // - Jika di sub-menu level (misal Tanding Pemasalan) -> berlaku untuk semua jenjang di bawahnya
        // - Jika di sub-menu jenjang -> berlaku hanya untuk jenjang tersebut
        $this->Jadwal_model->save_scheme_config($this->turnamen_id, $scheme, $kategori_jenis, $level, $jenjang);

        $filter = array(
            'jenjang'        => $jenjang,
            'level'          => $level,
            'kategori_jenis' => $kategori_jenis,
            'gender'         => $gender,
            'kategori_id'    => $kategori_id,
        );
        $updated = $this->Jadwal_model->apply_scheme_to_scheduled($this->turnamen_id, $scheme, $filter, $numbering);

        $schemeLabels = array(
            'babak_terdalam'   => 'Babak Terdalam & Per Jenjang (1/32 → 1/16 → 1/8 → 1/4 → SF → Final)',
            'batch_sf_final'   => 'Batch Semi Final → Final (3 Pool SF lalu Final)',
            'per_kelas_tuntas' => 'Selesaikan per Kelas / Pool',
            'babak_awal'       => 'Standar Babak Awal',
        );
        $label = isset($schemeLabels[$scheme]) ? $schemeLabels[$scheme] : $scheme;

        $scopeDesc = 'semua jadwal';
        if ($jenjang !== '') {
            $scopeDesc = 'jenjang ' . $jenjang;
        } elseif ($level !== '' && $kategori_jenis !== '') {
            $scopeDesc = 'seluruh ' . ($kategori_jenis === 'SENI' ? 'Jurus' : 'Tanding') . ' ' . ($level === 'PEMULA' ? 'Pemasalan' : 'Prestasi');
        } elseif ($kategori_jenis !== '') {
            $scopeDesc = 'seluruh ' . ($kategori_jenis === 'SENI' ? 'Jurus' : 'Tanding');
        }
        $this->session->set_flashdata('success', 'Skema "' . $label . '" berhasil diterapkan untuk ' . $scopeDesc . '.');

        $qsParams = array_filter(array(
            'jenjang'     => $jenjang,
            'level'       => $level,
            'kategori'    => $kategori_jenis,
            'gender'      => $gender,
        ));
        if ($has_kelas_flt && !empty($kat_ids)) {
            $qsParams['has_kelas_filter'] = '1';
            $qsParams['kategori_ids']     = $kat_ids;
        } elseif (!empty($kat_ids)) {
            $qsParams['kategori_ids']     = $kat_ids;
        }
        $qs = http_build_query($qsParams);
        redirect('jadwal' . ($qs !== '' ? '?' . $qs : ''));
    }

    public function generate()
    {
        $scheme = strtolower(trim((string)$this->input->post('schedule_scheme')));
        if (!in_array($scheme, array('babak_terdalam', 'batch_sf_final', 'per_kelas_tuntas', 'babak_awal'), TRUE)) {
            $scheme = 'babak_terdalam';
        }
        $this->session->set_userdata('jadwal_scheme', $scheme);

        $has_kelas_flt = ($this->input->post('has_kelas_filter') === '1');
        $kat_ids       = $this->parse_kategori_ids($this->input->post('kategori_ids'), $this->input->post('kategori_id'));
        $kat_id_param  = empty($kat_ids) ? null : ((count($kat_ids) === 1) ? $kat_ids[0] : $kat_ids);
        $opts = array(
            'hari'            => $this->input->post('hari'),
            'sesi'            => $this->input->post('sesi'),
            'numbering'       => $this->input->post('numbering'),
            'min_gap_menit'   => $this->input->post('min_gap_menit'),
            'schedule_scheme' => $scheme,
            'jenjang'         => trim((string)$this->input->post('jenjang')),
            'level'           => strtoupper(trim((string)$this->input->post('level'))),
            'kategori_jenis'  => strtoupper(trim((string)$this->input->post('kategori'))),
            'gender'          => trim((string)$this->input->post('gender')),
            'kategori_id'     => $kat_id_param,
        );
        $res = $this->Jadwal_model->generate_jadwal($this->turnamen_id, $opts);
        $redirectBase = ($this->input->post('redirect_to') === 'kelola') ? 'jadwal/kelola' : 'jadwal';
        $qsParams = array_filter(array(
            'jenjang'     => $opts['jenjang'],
            'level'       => $opts['level'],
            'kategori'    => $opts['kategori_jenis'],
            'gender'      => $opts['gender'],
        ));
        if ($has_kelas_flt && !empty($kat_ids)) {
            $qsParams['has_kelas_filter'] = '1';
            $qsParams['kategori_ids']     = $kat_ids;
        } elseif (!empty($kat_ids)) {
            $qsParams['kategori_ids']     = $kat_ids;
        }
        $qs = http_build_query($qsParams);
        $target = $redirectBase . ($qs !== '' ? '?' . $qs : '');

        if (!$res['ok']) {
            $this->session->set_flashdata('error', $res['msg']);
            redirect($target);
        }
        $this->log_aksi('GENERATE_JADWAL', 'ps_partai', null, 'Generate ' . $res['scheduled'] . ' partai ke ' . $res['arenas'] . ' gelanggang (skema: ' . $scheme . ')');
        $this->session->set_flashdata('success', 'Jadwal berhasil digenerate! ' . $res['scheduled'] . ' partai didistribusikan ke ' . $res['arenas'] . ' gelanggang.');
        redirect($target);
    }

    public function reset()
    {
        $ref = (string)$this->input->server('HTTP_REFERER');
        $target = (strpos($ref, 'jadwal/kelola') !== FALSE) ? 'jadwal/kelola' : 'jadwal';

        if ($this->input->method() !== 'post') {
            $this->session->set_flashdata('error', 'Akses tidak valid. Masukkan password akun Anda untuk mereset pembagian jadwal.');
            redirect($target);
        }

        $resetCode = (string)$this->input->post('reset_code');
        if (!$this->verify_reset_code($resetCode)) {
            $this->log_aksi('RESET_JADWAL_DENIED', 'ps_partai', null, 'Gagal reset pembagian jadwal: password akun tidak sesuai');
            $this->session->set_flashdata('error', 'Password akun salah! Reset pembagian jadwal dibatalkan.');
            redirect($target);
        }

        $this->Jadwal_model->reset_jadwal($this->turnamen_id);
        $this->log_aksi('RESET_JADWAL', 'ps_partai', null, 'Reset jadwal partai yang tidak dikunci');
        $this->session->set_flashdata('success', 'Jadwal partai yang tidak dikunci berhasil direset.');
        redirect($target);
    }

    public function toggle_lock($id)
    {
        $state = $this->Jadwal_model->toggle_lock($this->turnamen_id, (int)$id);
        $this->session->set_flashdata('success', $state ? 'Partai dikunci (tidak berubah saat auto-generate).' : 'Kunci partai dibuka.');
        $ref = (string)$this->input->server('HTTP_REFERER');
        redirect((strpos($ref, 'jadwal/kelola') !== FALSE) ? 'jadwal/kelola' : 'jadwal');
    }

    public function reorder()
    {
        $gid = (int)$this->input->post('gelanggang_id');
        $ids = $this->input->post('order');
        if ($gid && is_array($ids)) {
            $this->Jadwal_model->reorder_partai_in_gelanggang($this->turnamen_id, $gid, $ids);
            echo json_encode(array('ok' => TRUE));
            return;
        }
        echo json_encode(array('ok' => FALSE));
    }

    public function export_csv()
    {
        $rows = $this->Jadwal_model->get_partai($this->turnamen_id, array('only_scheduled' => TRUE));
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="jadwal_pertandingan_' . date('Ymd_His') . '.csv"');
        $out = fopen('php://output', 'w');
        fprintf($out, chr(0xEF) . chr(0xBB) . chr(0xBF));
        fputcsv($out, array('Gelanggang', 'No Partai', 'Estimasi Jam', 'Hari', 'Sesi', 'Kategori', 'Jenjang', 'Gender', 'Babak', 'Sudut Biru', 'Sudut Merah'));
        foreach ($rows as $r) {
            fputcsv($out, array(
                $r->gelanggang_nama,
                $r->no_partai,
                $r->estimasi_jam,
                'Hari ' . $r->hari,
                $r->sesi,
                $r->kategori_nama,
                $r->kategori_jenjang,
                $r->kategori_gender,
                $r->babak,
                $r->sudut_biru_label,
                $r->sudut_merah_label,
            ));
        }
        fclose($out);
        exit;
    }

    private function prepare_export_data()
    {
        $source = strtolower(trim((string)$this->input->get('source')));
        $arenaLabel = '';
        $fileSlug   = 'jadwal';
        $useRealNo  = FALSE;
        $katPoolSet = array();

        if ($source === 'kelola') {
            $useRealNo     = TRUE;
            $allArenasFlag = ($this->input->get('all_arenas') === '1');
            $gelanggang_id = (!$allArenasFlag && $this->input->get('gelanggang_id')) ? (int)$this->input->get('gelanggang_id') : null;
            $rumpun_filter = trim((string)$this->input->get('rumpun'));
            $kat_filter    = strtoupper(trim((string)$this->input->get('kat')));

            $rumpun_cfg = $this->Jadwal_model->get_rumpun_config($this->turnamen_id);
            $jenj_to_rmp = $rumpun_cfg['jenjang_to_rumpun'];

            $allScheduled = $this->Jadwal_model->get_partai($this->turnamen_id, array('only_scheduled' => TRUE));
            $rows = array();
            foreach ($allScheduled as $pt) {
                $katPoolSet[(int)$pt->kategori_id][max(1, (int)$pt->pool_no)] = TRUE;
                if ($gelanggang_id && (int)$pt->gelanggang_id !== $gelanggang_id) continue;
                $jKey = strtoupper(preg_replace('/\s+/', ' ', trim((string)$pt->kategori_jenjang)));
                $ptRmpId = isset($jenj_to_rmp[$jKey]) ? $jenj_to_rmp[$jKey]['id'] : '';
                if ($rumpun_filter !== '' && $ptRmpId !== $rumpun_filter) continue;
                if ($kat_filter === 'SENI' && $pt->kategori_jenis !== 'SENI') continue;
                if ($kat_filter === 'TANDING' && $pt->kategori_jenis === 'SENI') continue;
                $rows[] = $pt;
            }
            if ($gelanggang_id) {
                $gRow = $this->db->get_where('ps_gelanggang', array('id' => $gelanggang_id, 'turnamen_id' => $this->turnamen_id))->row();
                if ($gRow) {
                    $arenaLabel = strtoupper($gRow->nama);
                    $fileSlug .= '_' . trim(preg_replace('/[^a-z0-9]+/i', '_', strtolower($gRow->kode ?: $gRow->nama)), '_');
                }
            } else {
                $fileSlug .= '_semua_gelanggang';
            }
            if ($rumpun_filter !== '' && !empty($rumpun_cfg['rumpuns'])) {
                foreach ($rumpun_cfg['rumpuns'] as $rmp) {
                    if ($rmp['id'] === $rumpun_filter) {
                        $rmpSlug = trim(preg_replace('/[^a-z0-9]+/i', '_', strtolower((string)$rmp['nama'])), '_');
                        if ($rmpSlug !== '') {
                            $fileSlug .= '_' . $rmpSlug;
                        }
                        break;
                    }
                }
            }
            if ($kat_filter !== '') $fileSlug .= '_' . strtolower($kat_filter);
        } else {
            $jenjang        = normalize_jenjang($this->input->get('jenjang'));
            $level          = strtoupper(trim((string)$this->input->get('level')));
            $kategori_jenis = strtoupper(trim((string)$this->input->get('kategori')));
            $gender         = trim((string)$this->input->get('gender'));
            $has_kelas_flt  = ($this->input->get('has_kelas_filter') === '1');
            $kat_ids        = $this->parse_kategori_ids($this->input->get('kategori_ids'), $this->input->get('kategori_id'));
            $kategori_id    = empty($kat_ids) ? null : ((count($kat_ids) === 1) ? $kat_ids[0] : $kat_ids);

            $valid_schemes = array('babak_terdalam', 'batch_sf_final', 'per_kelas_tuntas', 'babak_awal');
            $req_scheme = strtolower(trim((string)$this->input->get('scheme')));
            $saved_scheme = $this->session->userdata('jadwal_scheme');
            if (in_array($req_scheme, $valid_schemes, TRUE)) {
                $scheme = $req_scheme;
            } elseif (in_array($saved_scheme, $valid_schemes, TRUE)) {
                $scheme = $saved_scheme;
            } else {
                $scheme = ($level === 'PEMULA') ? 'per_kelas_tuntas' : 'babak_terdalam';
            }

            $rows = ($has_kelas_flt && empty($kat_ids))
                ? array()
                : $this->Jadwal_model->get_partai($this->turnamen_id, array(
                    'jenjang'        => $jenjang,
                    'level'          => $level,
                    'kategori_jenis' => $kategori_jenis,
                    'gender'         => $gender,
                    'kategori_id'    => $kategori_id,
                ));
            foreach ($rows as $pt) {
                $katPoolSet[(int)$pt->kategori_id][max(1, (int)$pt->pool_no)] = TRUE;
            }
            if (!empty($rows)) {
                $schemeMap = $this->Jadwal_model->get_scheme_config($this->turnamen_id);
                if (in_array($req_scheme, $valid_schemes, TRUE)) {
                    $rows = $this->Jadwal_model->sort_partai_by_scheme($rows, $req_scheme);
                } else {
                    $rows = $this->Jadwal_model->sort_partai_by_scheme_map($rows, $schemeMap);
                }
            }

            $slugParts = array('jadwal');
            if ($kategori_jenis !== '') $slugParts[] = strtolower($kategori_jenis === 'SENI' ? 'jurus' : 'tanding');
            if ($level !== '') $slugParts[] = strtolower($level === 'PEMULA' ? 'pemasalan' : 'prestasi');
            if ($jenjang !== '') $slugParts[] = trim(preg_replace('/[^a-z0-9]+/i', '_', strtolower($jenjang)), '_');
            if ($gender !== '') $slugParts[] = strtolower($gender);
            $fileSlug = implode('_', array_filter($slugParts));
        }

        // Susun Jurus Model Pool vs Tanding / Jurus Battle
        $dualJurusMap   = $this->Jadwal_model->get_dual_jurus_jenjang($this->turnamen_id);
        $seniPoolBlocks = array();
        $battleRows     = array();
        $feederNoMap    = array();
        $seqPool        = 1;
        $seqBattle      = 1;

        foreach ($rows as $pt) {
            $isSeniPool = ($pt->kategori_jenis === 'SENI' && strtoupper((string)$pt->kategori_model_bagan) !== 'BATTLE');
            if ($isSeniPool) {
                $pt->_exp_no = $useRealNo ? (int)$pt->no_partai : $seqPool++;
                $bKey = (int)$pt->kategori_id . '_' . max(1, (int)$pt->pool_no);
                if (!isset($seniPoolBlocks[$bKey])) {
                    $totalPoolsKat = isset($katPoolSet[(int)$pt->kategori_id]) ? count($katPoolSet[(int)$pt->kategori_id]) : 1;
                    $seniPoolBlocks[$bKey] = array(
                        'title' => format_jurus_pool_title($pt, $totalPoolsKat, $dualJurusMap),
                        'items' => array(),
                    );
                }
                $seniPoolBlocks[$bKey]['items'][] = $pt;
            } else {
                $pt->_exp_no = $useRealNo ? (int)$pt->no_partai : $seqBattle++;
                $battleRows[] = $pt;
                if ((int)$pt->bracket_pos > 0) {
                    $fKey = (int)$pt->kategori_id . '_' . max(1, (int)$pt->pool_no) . '_' . max(1, (int)$pt->babak_order) . '_' . (int)$pt->bracket_pos;
                    $feederNoMap[$fKey] = $pt->_exp_no;
                }
            }
        }

        // Susun multi-sheet untuk Excel: pisah berdasarkan Gelanggang -> Jurus & Tanding
        $arenaBuckets = array();
        foreach ($rows as $pt) {
            if ($source === 'kelola') {
                $agKey  = (int)$pt->gelanggang_id;
                $agKode = !empty($pt->gelanggang_kode) ? strtoupper(trim((string)$pt->gelanggang_kode)) : ('G' . $agKey);
                $agNama = !empty($pt->gelanggang_nama) ? strtoupper(trim((string)$pt->gelanggang_nama)) : $agKode;
            } else {
                $agKey  = 0;
                $agKode = '';
                $agNama = '';
            }
            if (!isset($arenaBuckets[$agKey])) {
                $arenaBuckets[$agKey] = array(
                    'kode'  => $agKode,
                    'nama'  => $agNama,
                    'items' => array(),
                );
            }
            $arenaBuckets[$agKey]['items'][] = $pt;
        }
        if ($source === 'kelola') {
            uasort($arenaBuckets, function($a, $b) {
                return strnatcasecmp($a['kode'], $b['kode']);
            });
        }

        $excelSheets = array();
        $usedSheetNames = array();
        $makeSheetName = function($base) use (&$usedSheetNames) {
            $clean = preg_replace('/[\\\\\\/\\?\\*\\[\\]:]/', ' ', trim((string)$base));
            $clean = preg_replace('/\s+/', ' ', $clean);
            if ($clean === '') $clean = 'SHEET';
            $clean = substr($clean, 0, 31);
            $cand = $clean;
            $n = 2;
            while (isset($usedSheetNames[strtoupper($cand)])) {
                $suf = ' ' . $n++;
                $cand = substr($clean, 0, 31 - strlen($suf)) . $suf;
            }
            $usedSheetNames[strtoupper($cand)] = TRUE;
            return $cand;
        };

        foreach ($arenaBuckets as $ab) {
            $aSeniBlocks  = array();
            $aBattleRows  = array();
            $aFeederMap   = array();
            $aSeqPool     = 1;
            $aSeqBattle   = 1;
            $suffix       = ($ab['kode'] !== '') ? (' ' . $ab['kode']) : '';

            foreach ($ab['items'] as $pt) {
                $isSeniPool = ($pt->kategori_jenis === 'SENI' && strtoupper((string)$pt->kategori_model_bagan) !== 'BATTLE');
                if ($isSeniPool) {
                    $expNo = $useRealNo ? (int)$pt->no_partai : $aSeqPool++;
                    $ptClone = clone $pt;
                    $ptClone->_exp_no = $expNo;
                    $bKey = (int)$pt->kategori_id . '_' . max(1, (int)$pt->pool_no);
                    if (!isset($aSeniBlocks[$bKey])) {
                        $totalPoolsKat = isset($katPoolSet[(int)$pt->kategori_id]) ? count($katPoolSet[(int)$pt->kategori_id]) : 1;
                        $aSeniBlocks[$bKey] = array(
                            'title' => format_jurus_pool_title($pt, $totalPoolsKat, $dualJurusMap),
                            'items' => array(),
                        );
                    }
                    $aSeniBlocks[$bKey]['items'][] = $ptClone;
                } else {
                    $expNo = $useRealNo ? (int)$pt->no_partai : $aSeqBattle++;
                    $ptClone = clone $pt;
                    $ptClone->_exp_no = $expNo;
                    $aBattleRows[] = $ptClone;
                    if ((int)$pt->bracket_pos > 0) {
                        $fKey = (int)$pt->kategori_id . '_' . max(1, (int)$pt->pool_no) . '_' . max(1, (int)$pt->babak_order) . '_' . (int)$pt->bracket_pos;
                        $aFeederMap[$fKey] = $expNo;
                    }
                }
            }

            if (!empty($aSeniBlocks)) {
                $excelSheets[] = array(
                    'name'          => $makeSheetName('JURUS' . $suffix),
                    'type'          => 'jurus',
                    'arena_label'   => $ab['nama'],
                    'blocks'        => $aSeniBlocks,
                    'rows'          => array(),
                    'feeder_no_map' => array(),
                );
            }
            if (!empty($aBattleRows)) {
                $excelSheets[] = array(
                    'name'          => $makeSheetName('TANDING' . $suffix),
                    'type'          => 'tanding',
                    'arena_label'   => $ab['nama'],
                    'blocks'        => array(),
                    'rows'          => $aBattleRows,
                    'feeder_no_map' => $aFeederMap,
                );
            }
        }

        return array(
            'active_turnamen'  => $this->active_turnamen,
            'arena_label'      => $arenaLabel,
            'file_slug'        => $fileSlug . '_' . date('Ymd_His'),
            'seni_pool_blocks' => $seniPoolBlocks,
            'battle_rows'      => $battleRows,
            'feeder_no_map'    => $feederNoMap,
            'kat_pool_set'     => $katPoolSet,
            'excel_sheets'     => $excelSheets,
            'total_rows'       => count($rows),
        );
    }

    public function export_excel()
    {
        $data = $this->prepare_export_data();
        $this->load->library('jadwal_xlsx');
        $binary = $this->jadwal_xlsx->build($data);
        $filename = $data['file_slug'] . '.xlsx';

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
        $this->load->view('admin/jadwal_export_pdf', $data);
    }

    private function collect_keabsahan_filters()
    {
        return array(
            'kontingen_id'   => $this->input->get('kontingen_id') ? (int)$this->input->get('kontingen_id') : 0,
            'jenjang'        => trim((string)$this->input->get('jenjang')),
            'kategori_jenis' => strtoupper(trim((string)$this->input->get('kategori'))),
            'level'          => strtoupper(trim((string)$this->input->get('level'))),
            'gender'         => trim((string)$this->input->get('gender')),
        );
    }

    public function keabsahan()
    {
        $filters = $this->collect_keabsahan_filters();
        $grouped = $this->Jadwal_model->get_keabsahan_grouped($this->turnamen_id, $filters);

        $allKategori = $this->Jadwal_model->get_kategori($this->turnamen_id);
        $jenjangSet = array();
        foreach ($allKategori as $k) {
            $jn = trim((string)$k->jenjang);
            if ($jn !== '') $jenjangSet[$jn] = $this->Jadwal_model->get_jenjang_rank($jn);
        }
        asort($jenjangSet);

        $totalAtlet = 0;
        foreach ($grouped as $g) {
            $totalAtlet += count($g['peserta']);
        }

        $data['page_title']     = 'Blanko Keabsahan Peserta';
        $data['filters']        = $filters;
        $data['grouped']        = $grouped;
        $data['total_atlet']    = $totalAtlet;
        $data['kontingen_list'] = $this->Jadwal_model->get_kontingen($this->turnamen_id);
        $data['jenjang_list']   = array_keys($jenjangSet);
        $this->render('admin/jadwal_keabsahan', $data);
    }

    public function keabsahan_print()
    {
        $filters = $this->collect_keabsahan_filters();
        $grouped = $this->Jadwal_model->get_keabsahan_grouped($this->turnamen_id, $filters);

        $data['active_turnamen'] = $this->active_turnamen;
        $data['filters']         = $filters;
        $data['grouped']         = $grouped;
        $this->load->view('admin/jadwal_keabsahan_print', $data);
    }

    private function collect_timbang_filters()
    {
        $rawIds = trim((string)$this->input->get('ids'));
        $ids = array();
        if ($rawIds !== '') {
            foreach (explode(',', $rawIds) as $tok) {
                $v = (int)trim($tok);
                if ($v > 0) $ids[$v] = $v;
            }
        }
        return array(
            'gelanggang_id' => $this->input->get('gelanggang_id') ? (int)$this->input->get('gelanggang_id') : 0,
            'jenjang'       => trim((string)$this->input->get('jenjang')),
            'level'         => strtoupper(trim((string)$this->input->get('level'))),
            'gender'        => trim((string)$this->input->get('gender')),
            'no_from'       => $this->input->get('no_from') ? (int)$this->input->get('no_from') : 0,
            'no_to'         => $this->input->get('no_to') ? (int)$this->input->get('no_to') : 0,
            'partai_id'     => $this->input->get('partai_id') ? (int)$this->input->get('partai_id') : 0,
            'ids'           => array_values($ids),
            'mode'          => strtolower(trim((string)$this->input->get('mode'))),
            'per_page'      => ((int)$this->input->get('per_page') === 1) ? 1 : 2,
        );
    }

    private function fetch_timbang_partai($filters)
    {
        $rows = $this->Jadwal_model->get_partai($this->turnamen_id, array(
            'kategori_jenis' => 'TANDING',
            'gelanggang_id'  => $filters['gelanggang_id'] ?: null,
            'jenjang'        => $filters['jenjang'],
            'level'          => $filters['level'],
            'gender'         => $filters['gender'],
        ));

        if (empty($rows)) return array();

        usort($rows, function($a, $b) {
            $ga = strnatcasecmp((string)$a->gelanggang_kode, (string)$b->gelanggang_kode);
            if ($ga !== 0) return $ga;
            $na = (int)$a->no_partai;
            $nb = (int)$b->no_partai;
            if ($na !== $nb) {
                if ($na === 0) return 1;
                if ($nb === 0) return -1;
                return ($na < $nb) ? -1 : 1;
            }
            return ((int)$a->id < (int)$b->id) ? -1 : 1;
        });

        $idMap = !empty($filters['ids']) ? array_flip($filters['ids']) : array();
        $out = array();
        foreach ($rows as $r) {
            if ($filters['partai_id'] > 0 && (int)$r->id !== $filters['partai_id']) continue;
            if (!empty($idMap) && !isset($idMap[(int)$r->id])) continue;
            $no = (int)$r->no_partai;
            if ($filters['no_from'] > 0 && ($no === 0 || $no < $filters['no_from'])) continue;
            if ($filters['no_to'] > 0 && ($no === 0 || $no > $filters['no_to'])) continue;
            $out[] = $r;
        }
        return $out;
    }

    private function collect_timbang_single_filters()
    {
        $rawIds = trim((string)$this->input->get('ids'));
        $ids = array();
        if ($rawIds !== '') {
            foreach (explode(',', $rawIds) as $tok) {
                $v = (int)trim($tok);
                if ($v > 0) $ids[$v] = $v;
            }
        }
        $pp = (int)$this->input->get('per_page');
        if (!in_array($pp, array(1, 2, 4), TRUE)) $pp = 4;

        return array(
            'kontingen_id' => $this->input->get('kontingen_id') ? (int)$this->input->get('kontingen_id') : 0,
            'jenjang'      => trim((string)$this->input->get('jenjang')),
            'level'        => strtoupper(trim((string)$this->input->get('level'))),
            'gender'       => trim((string)$this->input->get('gender')),
            'peserta_id'   => $this->input->get('peserta_id') ? (int)$this->input->get('peserta_id') : 0,
            'ids'          => array_values($ids),
            'mode'         => strtolower(trim((string)$this->input->get('mode'))),
            'per_page'     => $pp,
        );
    }

    private function fetch_timbang_single_peserta($filters)
    {
        $tid = (int)$this->turnamen_id;
        $this->db
            ->select('p.id, p.nama, p.gender, p.berat_badan, kt.id AS kontingen_id, kt.nama AS kontingen_nama, k.nama AS kelas_nama, k.jenis AS kelas_jenis, k.jenjang AS kelas_jenjang, k.sub_kategori AS kelas_sub')
            ->from('ps_peserta p')
            ->join('ps_kontingen kt', 'kt.id = p.kontingen_id', 'inner')
            ->join('ps_kategori k', 'k.id = p.kategori_id', 'inner')
            ->where('p.turnamen_id', $tid)
            ->where_in('k.jenis', array('TANDING_PRESTASI', 'TANDING_PEMASALAN'));

        if (!empty($filters['kontingen_id'])) {
            $this->db->where('p.kontingen_id', (int)$filters['kontingen_id']);
        }
        if (!empty($filters['jenjang'])) {
            $this->db->where('k.jenjang', $filters['jenjang']);
        }
        if (!empty($filters['gender'])) {
            $this->db->where('p.gender', $filters['gender']);
        }
        if (!empty($filters['level'])) {
            if ($filters['level'] === 'PRESTASI') {
                $this->db->where('k.jenis', 'TANDING_PRESTASI');
            } elseif ($filters['level'] === 'PEMULA') {
                $this->db->where('k.jenis', 'TANDING_PEMASALAN');
            }
        }
        if (!empty($filters['peserta_id'])) {
            $this->db->where('p.id', (int)$filters['peserta_id']);
        }
        if (!empty($filters['ids'])) {
            $this->db->where_in('p.id', $filters['ids']);
        }

        $rows = $this->db->get()->result();
        foreach ($rows as $r) {
            $r->_jenjang_rank = $this->Jadwal_model->get_jenjang_rank($r->kelas_jenjang);
        }
        usort($rows, function($a, $b) {
            $c = strcasecmp((string)$a->kontingen_nama, (string)$b->kontingen_nama);
            if ($c !== 0) return $c;
            if ($a->_jenjang_rank !== $b->_jenjang_rank) {
                return ($a->_jenjang_rank < $b->_jenjang_rank) ? -1 : 1;
            }
            $c = strcasecmp((string)$a->kelas_nama, (string)$b->kelas_nama);
            if ($c !== 0) return $c;
            return strcasecmp((string)$a->nama, (string)$b->nama);
        });
        return $rows;
    }

    public function keabsahan_timbang()
    {
        $tab = strtolower(trim((string)$this->input->get('tab')));
        if ($tab !== 'single') $tab = 'partai';

        $filters       = $this->collect_timbang_filters();
        $singleFilters = $this->collect_timbang_single_filters();

        $rows        = ($tab === 'partai') ? $this->fetch_timbang_partai($filters) : array();
        $singleRows  = ($tab === 'single') ? $this->fetch_timbang_single_peserta($singleFilters) : array();

        $allKategori = $this->Jadwal_model->get_kategori($this->turnamen_id);
        $jenjangSet = array();
        foreach ($allKategori as $k) {
            if ($k->jenis === 'SENI') continue;
            $jn = trim((string)$k->jenjang);
            if ($jn !== '') $jenjangSet[$jn] = $this->Jadwal_model->get_jenjang_rank($jn);
        }
        asort($jenjangSet);

        $data['page_title']      = 'Keabsahan Timbang Badan';
        $data['active_tab']      = $tab;
        $data['filters']         = $filters;
        $data['single_filters']  = $singleFilters;
        $data['partai_list']     = $rows;
        $data['peserta_list']    = $singleRows;
        $data['kontingen_list']  = $this->Jadwal_model->get_kontingen($this->turnamen_id);
        $data['gelanggang_list'] = $this->Jadwal_model->get_gelanggang_load($this->turnamen_id);
        $data['jenjang_list']    = array_keys($jenjangSet);
        $this->render('admin/jadwal_keabsahan_timbang', $data);
    }

    public function keabsahan_timbang_print()
    {
        $filters = $this->collect_timbang_filters();
        $rows    = ($filters['mode'] === 'blank') ? array() : $this->fetch_timbang_partai($filters);

        $data['active_turnamen'] = $this->active_turnamen;
        $data['filters']         = $filters;
        $data['partai_list']     = $rows;
        $this->load->view('admin/jadwal_keabsahan_timbang_print', $data);
    }

    public function keabsahan_timbang_single_print()
    {
        $filters = $this->collect_timbang_single_filters();
        $rows    = ($filters['mode'] === 'blank') ? array() : $this->fetch_timbang_single_peserta($filters);

        $data['active_turnamen'] = $this->active_turnamen;
        $data['filters']         = $filters;
        $data['peserta_list']    = $rows;
        $this->load->view('admin/jadwal_keabsahan_timbang_single_print', $data);
    }

    private function collect_jurus_keab_filters($defaultPerPage = 2)
    {
        $rawIds = trim((string)$this->input->get('ids'));
        $ids = array();
        if ($rawIds !== '') {
            foreach (explode(',', $rawIds) as $tok) {
                $t = trim($tok);
                if ($t !== '') $ids[$t] = $t;
            }
        }
        $pp = (int)$this->input->get('per_page');
        if ($pp !== 1 && $pp !== 2) $pp = $defaultPerPage;

        return array(
            'kontingen_id'  => $this->input->get('kontingen_id') ? (int)$this->input->get('kontingen_id') : 0,
            'gelanggang_id' => $this->input->get('gelanggang_id') ? (int)$this->input->get('gelanggang_id') : 0,
            'jenjang'       => trim((string)$this->input->get('jenjang')),
            'level'         => strtoupper(trim((string)$this->input->get('level'))),
            'gender'        => trim((string)$this->input->get('gender')),
            'jenis_jurus'   => strtoupper(trim((string)$this->input->get('jenis_jurus'))),
            'entry_id'      => trim((string)$this->input->get('entry_id')),
            'ids'           => array_values($ids),
            'mode'          => strtolower(trim((string)$this->input->get('mode'))),
            'per_page'      => $pp,
        );
    }

    private function fetch_jurus_keabsahan_entries($kind, $filters)
    {
        $tid = (int)$this->turnamen_id;

        // Ambil info jadwal (gelanggang & no_partai pertama) per peserta / kategori jika sudah dijadwalkan
        $partaiRows = $this->db
            ->select('pt.kategori_id, pt.sudut_biru_id, pt.sudut_merah_id, pt.no_partai, pt.gelanggang_id, g.kode AS gelanggang_kode')
            ->from('ps_partai pt')
            ->join('ps_kategori k', 'k.id = pt.kategori_id', 'inner')
            ->join('ps_gelanggang g', 'g.id = pt.gelanggang_id', 'left')
            ->where(array('pt.turnamen_id' => $tid, 'k.jenis' => 'SENI'))
            ->order_by('pt.no_partai', 'ASC')
            ->get()
            ->result();

        $pesertaSched = array();
        $katSched = array();
        foreach ($partaiRows as $pr) {
            $info = array(
                'gelanggang_id'   => (int)$pr->gelanggang_id,
                'gelanggang_kode' => trim((string)$pr->gelanggang_kode),
                'no_partai'       => (int)$pr->no_partai,
            );
            if ((int)$pr->sudut_biru_id > 0 && !isset($pesertaSched[(int)$pr->sudut_biru_id])) {
                $pesertaSched[(int)$pr->sudut_biru_id] = $info;
            }
            if ((int)$pr->sudut_merah_id > 0 && !isset($pesertaSched[(int)$pr->sudut_merah_id])) {
                $pesertaSched[(int)$pr->sudut_merah_id] = $info;
            }
            if (!isset($katSched[(int)$pr->kategori_id])) {
                $katSched[(int)$pr->kategori_id] = $info;
            }
        }

        $this->db
            ->select('p.id, p.nama, p.gender, p.kontingen_id, kt.nama AS kontingen_nama, kt.pelatih AS kontingen_pelatih, k.id AS kategori_id, k.nama AS kelas_nama, k.jenjang AS kelas_jenjang, k.sub_kategori AS kelas_sub')
            ->from('ps_peserta p')
            ->join('ps_kontingen kt', 'kt.id = p.kontingen_id', 'inner')
            ->join('ps_kategori k', 'k.id = p.kategori_id', 'inner')
            ->where(array('p.turnamen_id' => $tid, 'k.jenis' => 'SENI'));

        if (!empty($filters['kontingen_id'])) {
            $this->db->where('p.kontingen_id', (int)$filters['kontingen_id']);
        }
        if (!empty($filters['jenjang'])) {
            $this->db->where('k.jenjang', $filters['jenjang']);
        }
        if (!empty($filters['gender'])) {
            $this->db->where('p.gender', $filters['gender']);
        }
        if (!empty($filters['level'])) {
            if ($filters['level'] === 'PRESTASI') {
                $this->db->where('UPPER(k.sub_kategori) =', 'PRESTASI');
            } elseif ($filters['level'] === 'PEMULA') {
                $this->db->where("(k.sub_kategori IS NULL OR UPPER(k.sub_kategori) <> 'PRESTASI')", NULL, FALSE);
            }
        }

        $rows = $this->db
            ->order_by('kt.nama', 'ASC')
            ->order_by('p.id', 'ASC')
            ->get()
            ->result();

        // Kelompokkan per kategori + kontingen agar Ganda (2 atlet) menjadi 1 pasangan
        $buckets = array();
        foreach ($rows as $r) {
            $uName = strtoupper(trim((string)$r->kelas_nama));
            $isGanda = (strpos($uName, 'GANDA') !== FALSE);
            $isRegu  = (strpos($uName, 'REGU') !== FALSE);
            $isTanganKosong = (strpos($uName, 'TANGAN KOSONG') !== FALSE && strpos($uName, 'SENJATA') === FALSE && strpos($uName, 'FULL') === FALSE);
            $isTunggalBebas = (strpos($uName, 'BEBAS') !== FALSE || strpos($uName, 'SOLO') !== FALSE || strpos($uName, 'KREATIF') !== FALSE);
            $isTunggal      = (strpos($uName, 'TUNGGAL') !== FALSE && !$isTunggalBebas);

            if ($kind === 'deskripsi') {
                if (!$isGanda) continue;
            } else {
                // Keabsahan senjata: Tunggal, Tunggal Bebas/Solo Kreatif, Ganda (kecuali Regu & Tangan Kosong)
                if ($isRegu || $isTanganKosong) continue;
                if (!$isGanda && !$isTunggal && !$isTunggalBebas) continue;
                if ($filters['jenis_jurus'] === 'TUNGGAL' && !$isTunggal) continue;
                if ($filters['jenis_jurus'] === 'TUNGGAL_BEBAS' && !$isTunggalBebas) continue;
                if ($filters['jenis_jurus'] === 'GANDA' && !$isGanda) continue;
            }

            $jurusType = $isGanda ? 'GANDA' : ($isTunggalBebas ? 'TUNGGAL BEBAS' : 'TUNGGAL');
            $bKey = (int)$r->kategori_id . '_' . (int)$r->kontingen_id;
            if (!isset($buckets[$bKey])) {
                $buckets[$bKey] = array(
                    'is_ganda'   => $isGanda,
                    'jurus_type' => $jurusType,
                    'members'    => array(),
                );
            }
            $buckets[$bKey]['members'][] = $r;
        }

        $entries = array();
        foreach ($buckets as $bk) {
            $chunkSize = $bk['is_ganda'] ? 2 : 1;
            $chunks = array_chunk($bk['members'], $chunkSize);
            foreach ($chunks as $cIdx => $ch) {
                $first = $ch[0];
                $names = array();
                $sched = null;
                foreach ($ch as $m) {
                    $names[] = trim((string)$m->nama);
                    if ($sched === null && isset($pesertaSched[(int)$m->id])) {
                        $sched = $pesertaSched[(int)$m->id];
                    }
                }
                if ($sched === null && isset($katSched[(int)$first->kategori_id])) {
                    $sched = $katSched[(int)$first->kategori_id];
                }
                $gid   = $sched ? (int)$sched['gelanggang_id'] : 0;
                $gkode = $sched ? $sched['gelanggang_kode'] : '';
                $npart = $sched ? (int)$sched['no_partai'] : 0;

                $entryKey = (int)$first->id;
                $isPrestasi = (strtoupper((string)$first->kelas_sub) === 'PRESTASI');

                $entries[] = array(
                    'entry_id'        => (string)$entryKey,
                    'names'           => $names,
                    'nama_display'    => implode(' / ', $names),
                    'kontingen_id'    => (int)$first->kontingen_id,
                    'kontingen_nama'  => $first->kontingen_nama,
                    'pelatih'         => $first->kontingen_pelatih,
                    'jenjang'         => $first->kelas_jenjang,
                    'jenjang_rank'    => $this->Jadwal_model->get_jenjang_rank($first->kelas_jenjang),
                    'kelas_nama'      => $first->kelas_nama,
                    'jurus_type'      => $bk['jurus_type'],
                    'klasifikasi'     => $isPrestasi ? 'PRESTASI' : 'PEMASALAN',
                    'gender'          => $first->gender,
                    'gelanggang_id'   => $gid,
                    'gelanggang_kode' => $gkode,
                    'no_partai'       => $npart,
                );
            }
        }

        // Filter gelanggang / entry_id / ids
        $idMap = !empty($filters['ids']) ? array_flip($filters['ids']) : array();
        $filtered = array();
        foreach ($entries as $e) {
            if (!empty($filters['gelanggang_id']) && (int)$e['gelanggang_id'] !== (int)$filters['gelanggang_id']) continue;
            if ($filters['entry_id'] !== '' && $e['entry_id'] !== $filters['entry_id']) continue;
            if (!empty($idMap) && !isset($idMap[$e['entry_id']])) continue;
            $filtered[] = $e;
        }

        usort($filtered, function($a, $b) {
            $ga = strnatcasecmp((string)$a['gelanggang_kode'], (string)$b['gelanggang_kode']);
            if ($ga !== 0) return $ga;
            if ($a['no_partai'] !== $b['no_partai']) {
                if ($a['no_partai'] === 0) return 1;
                if ($b['no_partai'] === 0) return -1;
                return ($a['no_partai'] < $b['no_partai']) ? -1 : 1;
            }
            if ($a['jenjang_rank'] !== $b['jenjang_rank']) {
                return ($a['jenjang_rank'] < $b['jenjang_rank']) ? -1 : 1;
            }
            return strcasecmp($a['kontingen_nama'], $b['kontingen_nama']);
        });

        return $filtered;
    }

    private function get_seni_jenjang_list()
    {
        $allKategori = $this->Jadwal_model->get_kategori($this->turnamen_id);
        $jenjangSet = array();
        foreach ($allKategori as $k) {
            if ($k->jenis !== 'SENI') continue;
            $jn = trim((string)$k->jenjang);
            if ($jn !== '') $jenjangSet[$jn] = $this->Jadwal_model->get_jenjang_rank($jn);
        }
        asort($jenjangSet);
        return array_keys($jenjangSet);
    }

    public function keabsahan_senjata()
    {
        $filters = $this->collect_jurus_keab_filters(2);
        $entries = $this->fetch_jurus_keabsahan_entries('senjata', $filters);

        $data['page_title']      = 'Blanko Keabsahan Senjata (Jurus)';
        $data['filters']         = $filters;
        $data['entries']         = $entries;
        $data['kontingen_list']  = $this->Jadwal_model->get_kontingen($this->turnamen_id);
        $data['gelanggang_list'] = $this->Jadwal_model->get_gelanggang_load($this->turnamen_id);
        $data['jenjang_list']    = $this->get_seni_jenjang_list();
        $this->render('admin/jadwal_keabsahan_senjata', $data);
    }

    public function keabsahan_senjata_print()
    {
        $filters = $this->collect_jurus_keab_filters(2);
        $entries = ($filters['mode'] === 'blank') ? array() : $this->fetch_jurus_keabsahan_entries('senjata', $filters);

        $data['active_turnamen'] = $this->active_turnamen;
        $data['filters']         = $filters;
        $data['entries']         = $entries;
        $this->load->view('admin/jadwal_keabsahan_senjata_print', $data);
    }

    public function keabsahan_deskripsi()
    {
        $filters = $this->collect_jurus_keab_filters(2);
        $entries = $this->fetch_jurus_keabsahan_entries('deskripsi', $filters);

        $data['page_title']      = 'Blanko Deskripsi Senjata (Ganda)';
        $data['filters']         = $filters;
        $data['entries']         = $entries;
        $data['kontingen_list']  = $this->Jadwal_model->get_kontingen($this->turnamen_id);
        $data['gelanggang_list'] = $this->Jadwal_model->get_gelanggang_load($this->turnamen_id);
        $data['jenjang_list']    = $this->get_seni_jenjang_list();
        $this->render('admin/jadwal_keabsahan_deskripsi', $data);
    }

    public function keabsahan_deskripsi_print()
    {
        $filters = $this->collect_jurus_keab_filters(2);
        $entries = ($filters['mode'] === 'blank') ? array() : $this->fetch_jurus_keabsahan_entries('deskripsi', $filters);

        $data['active_turnamen'] = $this->active_turnamen;
        $data['filters']         = $filters;
        $data['entries']         = $entries;
        $this->load->view('admin/jadwal_keabsahan_deskripsi_print', $data);
    }

    /* =====================================================================
     * JADWAL EXTERNAL (UPLOAD EXCEL JADWAL JURUS & TANDING PER GELANGGANG)
     * ===================================================================== */
    public function external()
    {
        $this->load->model('Jadwal_external_model');

        $jenis         = strtoupper(trim((string)$this->input->get('jenis')));
        if (!in_array($jenis, array('JURUS', 'TANDING'), TRUE)) {
            $jenis = '';
        }
        $gelanggang_no = (int)$this->input->get('gelanggang');
        $q             = trim((string)$this->input->get('q'));

        $arenaSummary = $this->Jadwal_external_model->get_arena_summary($this->turnamen_id);
        $rows         = $this->Jadwal_external_model->get_list($this->turnamen_id, array(
            'jenis'         => $jenis,
            'gelanggang_no' => $gelanggang_no,
            'q'             => $q,
        ));

        // Kelompokkan baris per nomor gelanggang -> jenis (JURUS / TANDING)
        $grouped = array();
        foreach ($rows as $r) {
            $gNo = (int)$r->gelanggang_no;
            if (!isset($grouped[$gNo])) {
                $grouped[$gNo] = array(
                    'gelanggang_no'    => $gNo,
                    'gelanggang_label' => $r->gelanggang_label ?: ('Gelanggang ' . $gNo),
                    'jurus'            => array(),
                    'tanding'          => array(),
                );
            }
            if ($r->jenis === 'JURUS') {
                $grouped[$gNo]['jurus'][] = $r;
            } else {
                $grouped[$gNo]['tanding'][] = $r;
            }
        }
        ksort($grouped);

        $data['page_title']     = 'Jadwal External';
        $data['arena_summary']  = $arenaSummary;
        $data['grouped']        = $grouped;
        $data['total_rows']     = count($rows);
        $data['filter_jenis']   = $jenis;
        $data['filter_gel']     = $gelanggang_no;
        $data['filter_q']       = $q;
        $this->render('admin/jadwal_external', $data);
    }

    public function external_upload()
    {
        if ($this->input->method() !== 'post') {
            redirect('jadwal/external');
        }

        $this->load->model('Jadwal_external_model');

        $jenis = strtoupper(trim((string)$this->input->post('jenis')));
        if (!in_array($jenis, array('JURUS', 'TANDING'), TRUE)) {
            $this->session->set_flashdata('error', 'Jenis jadwal tidak valid (harus JURUS atau TANDING).');
            redirect('jadwal/external');
        }

        $mode          = strtolower(trim((string)$this->input->post('import_mode')));
        $overrideGel   = (int)$this->input->post('override_gelanggang');
        $defaultKatSub = strtoupper(trim((string)$this->input->post('default_kat_sub')));

        // Kumpulkan file (mendukung single & multiple upload)
        $fileList = array();
        if (!empty($_FILES['excel_files']['name'])) {
            if (is_array($_FILES['excel_files']['name'])) {
                $cnt = count($_FILES['excel_files']['name']);
                for ($i = 0; $i < $cnt; $i++) {
                    if (!empty($_FILES['excel_files']['name'][$i])) {
                        $fileList[] = array(
                            'name'     => $_FILES['excel_files']['name'][$i],
                            'tmp_name' => $_FILES['excel_files']['tmp_name'][$i],
                            'error'    => $_FILES['excel_files']['error'][$i],
                        );
                    }
                }
            } else {
                $fileList[] = $_FILES['excel_files'];
            }
        }

        if (empty($fileList)) {
            $this->session->set_flashdata('error', 'Pilih minimal 1 file Excel (.xlsx / .xls) terlebih dahulu.');
            redirect('jadwal/external');
        }

        $importDir = FCPATH . 'import/';
        if (!is_dir($importDir)) {
            @mkdir($importDir, 0777, TRUE);
        }

        // Jika mode replace, hapus dulu data lama jenis ini (atau khusus gelanggang override jika dipilih)
        if ($mode === 'replace') {
            $this->Jadwal_external_model->clear_data($this->turnamen_id, $jenis, $overrideGel > 0 ? $overrideGel : 0);
        }

        $processedFiles = 0;
        $totalInserted  = 0;
        $totalSheets    = 0;
        $allArenas      = array();
        $errors         = array();

        foreach ($fileList as $idx => $f) {
            if ((int)$f['error'] !== UPLOAD_ERR_OK || empty($f['tmp_name'])) {
                $errors[] = htmlspecialchars($f['name']) . ': gagal diunggah (kode error ' . (int)$f['error'] . ')';
                continue;
            }
            $ext = strtolower(pathinfo($f['name'], PATHINFO_EXTENSION));
            if (!in_array($ext, array('xlsx', 'xls'), TRUE)) {
                $errors[] = htmlspecialchars($f['name']) . ': format harus .xlsx atau .xls';
                continue;
            }
            $tmpTarget = $importDir . 'ext_' . strtolower($jenis) . '_' . time() . '_' . $idx . '.' . $ext;
            if (@move_uploaded_file($f['tmp_name'], $tmpTarget)) {
                $res = $this->Jadwal_external_model->import_excel($tmpTarget, $f['name'], $this->turnamen_id, $jenis, $overrideGel, $defaultKatSub);
                @unlink($tmpTarget);
                if (!empty($res['ok'])) {
                    $processedFiles++;
                    $totalInserted += (int)$res['inserted'];
                    $totalSheets   += (int)$res['sheets_processed'];
                    if (!empty($res['arenas'])) {
                        foreach ($res['arenas'] as $ar) {
                            $allArenas[$ar] = $ar;
                        }
                    }
                } else {
                    $errors[] = isset($res['msg']) ? $res['msg'] : ('Gagal memproses ' . htmlspecialchars($f['name']));
                }
            } else {
                $errors[] = 'Gagal memindahkan file sementara: ' . htmlspecialchars($f['name']);
            }
        }

        if ($processedFiles > 0) {
            $arenaText = !empty($allArenas) ? implode(', ', array_values($allArenas)) : 'Gelanggang 1';
            $this->log_aksi('UPLOAD_JADWAL_EXTERNAL', 'ps_jadwal_external', null, 'Upload ' . $processedFiles . ' file Excel ' . $jenis . ' (' . $totalInserted . ' baris, ' . $arenaText . ')');
            $msg = 'Berhasil mengidentifikasi ' . $totalInserted . ' baris jadwal ' . $jenis . ' dari ' . $processedFiles . ' file (' . $totalSheets . ' sheet) pada: ' . $arenaText . '.';
            if (!empty($errors)) {
                $msg .= ' Catatan: ' . implode('; ', $errors);
            }
            $this->session->set_flashdata('success', $msg);
        } else {
            $this->session->set_flashdata('error', 'Gagal mengimpor file Excel: ' . (implode('; ', $errors) ?: 'Tidak ada data yang terbaca.'));
        }

        redirect('jadwal/external');
    }

    public function external_reset()
    {
        if ($this->input->method() !== 'post') {
            redirect('jadwal/external');
        }
        $this->load->model('Jadwal_external_model');

        $jenis = strtoupper(trim((string)$this->input->post('jenis')));
        if (!in_array($jenis, array('JURUS', 'TANDING'), TRUE)) {
            $jenis = '';
        }
        $gelNo = (int)$this->input->post('gelanggang_no');

        $deleted = $this->Jadwal_external_model->clear_data($this->turnamen_id, $jenis, $gelNo);
        $scopeParts = array();
        if ($jenis !== '') $scopeParts[] = $jenis;
        if ($gelNo > 0)    $scopeParts[] = 'Gelanggang ' . $gelNo;
        $scopeTxt = !empty($scopeParts) ? implode(' - ', $scopeParts) : 'semua data';

        $this->log_aksi('RESET_JADWAL_EXTERNAL', 'ps_jadwal_external', null, 'Hapus jadwal external (' . $scopeTxt . ', ' . $deleted . ' baris)');
        $this->session->set_flashdata('success', 'Berhasil menghapus ' . $deleted . ' baris Jadwal External (' . $scopeTxt . ').');
        redirect('jadwal/external');
    }

    /**
     * Ekstrak grup tanda kurung terluar pertama secara seimbang (mendukung kurung bersarang).
     * Contoh: "(USIA DII 1/TK (5-6 TAHUN)) A PUTRA"
     *   -> before: "", inside: "USIA DII 1/TK (5-6 TAHUN)", after: "A PUTRA", has_paren: true
     */
    private function split_external_paren($raw)
    {
        $s = trim((string)$raw);
        $openPos = strpos($s, '(');
        if ($openPos === FALSE) {
            return array(
                'has_paren' => FALSE,
                'before'    => $s,
                'inside'    => '',
                'after'     => '',
            );
        }

        $len = strlen($s);
        $depth = 0;
        $closePos = -1;
        for ($i = $openPos; $i < $len; $i++) {
            $ch = $s[$i];
            if ($ch === '(') {
                $depth++;
            } elseif ($ch === ')') {
                $depth--;
                if ($depth === 0) {
                    $closePos = $i;
                    break;
                }
            }
        }

        // Fallback jika tanda kurung tidak seimbang: ambil tanda kurung tutup terakhir
        if ($closePos === -1) {
            $lastClose = strrpos($s, ')');
            if ($lastClose !== FALSE && $lastClose > $openPos) {
                $closePos = $lastClose;
            } else {
                return array(
                    'has_paren' => FALSE,
                    'before'    => $s,
                    'inside'    => '',
                    'after'     => '',
                );
            }
        }

        return array(
            'has_paren' => TRUE,
            'before'    => trim(substr($s, 0, $openPos)),
            'inside'    => trim(substr($s, $openPos + 1, $closePos - $openPos - 1)),
            'after'     => trim(substr($s, $closePos + 1)),
        );
    }

    /**
     * Format label jenjang/kategori secara dinamis (Title Case + pertahankan akronim & kode angka+huruf).
     */
    private function format_external_jenjang($txt)
    {
        $t = trim(preg_replace('/\s+/', ' ', (string)$txt));
        if ($t === '') return '';
        $t = ucwords(strtolower($t), " \t\r\n\f\v/(-");
        // Pastikan huruf setelah angka tetap kapital (mis. 1a -> 1A, 2a -> 2A, 2b -> 2B)
        $t = preg_replace_callback('/(\d+)([a-z]+)/i', function($m) {
            return $m[1] . strtoupper($m[2]);
        }, $t);
        // Pertahankan akronim jenjang sekolah / singkatan umum dalam huruf kapital
        $t = preg_replace_callback('/\b(Tk|Paud|Sd|Mi|Smp|Mts|Sma|Smk|Ma|U\d+|Ipsi)\b/i', function($m) {
            $u = strtoupper($m[1]);
            return ($u === 'MTS') ? 'MTs' : $u;
        }, $t);
        return $t;
    }

    /**
     * Export Jadwal External kategori JURUS/SENI ke Excel (.xlsx)
     * Format 15 kolom (A..O): NO, MATCH NUMBER, KELAS, KATEGORI, POOL, GENDER (M/F),
     * BLUE PLAYER NAME (ATLET 1..3), BLUE CONTINGEN, RED PLAYER NAME (ATLET 1..3), RED CONTINGEN, MATCH TYPE
     */
    public function external_export_jurus()
    {
        $this->load->model('Jadwal_external_model');

        $gelanggang_no = (int)$this->input->get('gelanggang');
        $q             = trim((string)$this->input->get('q'));

        $rows = $this->Jadwal_external_model->get_list($this->turnamen_id, array(
            'jenis'         => 'JURUS',
            'gelanggang_no' => $gelanggang_no,
            'q'             => $q,
        ));

        if (empty($rows)) {
            $this->session->set_flashdata('error', 'Belum ada data Jadwal External kategori Jurus/Seni untuk diexport.');
            redirect('jadwal/external');
        }

        // Kelompokkan per gelanggang (1 sheet = 1 gelanggang)
        $byGel = array();
        foreach ($rows as $r) {
            $gNo = max(1, (int)$r->gelanggang_no);
            if (!isset($byGel[$gNo])) {
                $byGel[$gNo] = array();
            }
            $byGel[$gNo][] = $r;
        }
        ksort($byGel);

        include_once APPPATH . 'third_party/PHPExcel/PHPExcel.php';
        $excel = new PHPExcel();
        $excel->getProperties()
            ->setCreator('Silat Schedule')
            ->setTitle('Jadwal External Jurus / Seni');

        // Helper ekstrak KELAS, KATEGORI (jenjang dinamis), POOL, GENDER (M/F) dari kategori_kelas
        $self = $this;
        $parseMeta = function($katText) use ($self) {
            $raw   = trim((string)$katText);
            $upper = strtoupper($raw);
            $paren = $self->split_external_paren($raw);

            // Tentukan bagian jenjang (dalam kurung) dan bagian kelas (setelah tanda kurung)
            $jenjangRaw  = '';
            $kelasSource = $raw;
            if ($paren['has_paren']) {
                if ($paren['after'] !== '') {
                    $beforeClean = trim(preg_replace('/\b(JURUS|SENI|TANDING|PRESTASI|PREST|PEMASALAN|PEMULA)\b/i', '', $paren['before']));
                    $beforeClean = trim(preg_replace('/\s+/', ' ', $beforeClean));
                    $jenjangRaw  = ($beforeClean === '') ? $paren['inside'] : ($beforeClean . ' (' . $paren['inside'] . ')');
                    $kelasSource = $paren['after'];
                } elseif ($paren['before'] !== '') {
                    $jenjangRaw  = $paren['inside'];
                    $kelasSource = $paren['before'];
                } else {
                    $jenjangRaw  = $paren['inside'];
                    $kelasSource = '';
                }
            }

            $kelasSourceUpper = strtoupper($kelasSource);

            // 1. GENDER -> M (Putra) / F (Putri) — utamakan dari bagian setelah kurung lalu fallback ke seluruh teks
            $gender = '';
            $genderSearch = ($kelasSourceUpper !== '') ? $kelasSourceUpper : $upper;
            if (preg_match('/\b(PUTRI|PI|FEMALE|WANITA)\b/i', $genderSearch)) {
                $gender = 'F';
            } elseif (preg_match('/\b(PUTRA|PA|MALE|PRIA)\b/i', $genderSearch)) {
                $gender = 'M';
            } elseif ($genderSearch !== $upper) {
                if (preg_match('/\b(PUTRI|PI|FEMALE|WANITA)\b/i', $upper)) {
                    $gender = 'F';
                } elseif (preg_match('/\b(PUTRA|PA|MALE|PRIA)\b/i', $upper)) {
                    $gender = 'M';
                }
            }

            // 2. POOL -> misal POOL 1, POOL 2, POOL 1 S, POOL 3 A
            $pool = 'POOL 1';
            if (preg_match('/\bPOOL\s*([0-9]+(?:\s*[A-Z])?)\b/i', $upper, $mp)) {
                $pool = 'POOL ' . trim(preg_replace('/\s+/', ' ', strtoupper($mp[1])));
            }

            // 3. KELAS (Tunggal Bebas, Tunggal, Ganda, Regu, Solo Kreatif, dll)
            $kelas = '';
            $matchedKelasPat = '';
            $kelasPatterns = array(
                '/\bTUNGGAL\s+BEBAS\b/i'           => 'Tunggal Bebas',
                '/\bTUNGGAL\s+BAKU\b/i'            => 'Tunggal Baku',
                '/\bTUNGGAL\s+TANGAN\s+KOSONG\b/i' => 'Tunggal Tangan Kosong',
                '/\bTUNGGAL\s+BERSENJATA\b/i'      => 'Tunggal Bersenjata',
                '/\bTUNGGAL\s+SENJATA\b/i'         => 'Tunggal Senjata',
                '/\bTUNGGAL\s+FULL\b/i'            => 'Tunggal Full',
                '/\bTUNGGAL\b/i'                   => 'Tunggal',
                '/\bGANDA\s+TANGAN\s+KOSONG\b/i'   => 'Ganda Tangan Kosong',
                '/\bGANDA\s+BERSENJATA\b/i'        => 'Ganda Bersenjata',
                '/\bGANDA\s+SENJATA\b/i'           => 'Ganda Senjata',
                '/\bGANDA\b/i'                     => 'Ganda',
                '/\bBEREGU\b|\bREGU\b/i'           => 'Regu',
                '/\bSOLO\s+KREATIF\b/i'            => 'Solo Kreatif',
                '/\bJURUS\s+WAJIB\b/i'             => 'Jurus Wajib',
            );
            foreach ($kelasPatterns as $pat => $lbl) {
                if (preg_match($pat, $kelasSourceUpper)) {
                    $kelas = $lbl;
                    $matchedKelasPat = $pat;
                    break;
                }
            }
            if ($kelas === '') {
                $cleaned = preg_replace('/\b(PUTRA|PUTRI|PA|PI|MALE|FEMALE|PRIA|WANITA|POOL\s*\d+(?:\s*[A-Z])?|PRESTASI|PREST|PEMASALAN|PEMULA|KELAS)\b/i', '', $kelasSource);
                $cleaned = trim(preg_replace('/\s+/', ' ', $cleaned));
                $kelas = $cleaned !== '' ? ucwords(strtolower($cleaned)) : 'Tunggal';
            }

            // 4. KATEGORI (Jenjang dinamis — dari dalam kurung atau sisa teks setelah kelas/gender/pool dibuang)
            $kategori = '';
            if ($jenjangRaw !== '') {
                $cleanK = trim(preg_replace('/\b(PRESTASI|PREST|PEMASALAN|PEMULA)\b/i', '', $jenjangRaw));
                $kategori = $self->format_external_jenjang($cleanK);
            } else {
                $rem = $raw;
                if ($matchedKelasPat !== '') {
                    $rem = preg_replace($matchedKelasPat, '', $rem);
                }
                $rem = preg_replace('/\b(PUTRA|PUTRI|PA|PI|MALE|FEMALE|PRIA|WANITA|POOL\s*\d+(?:\s*[A-Z])?|PRESTASI|PREST|PEMASALAN|PEMULA|JURUS|SENI|KELAS)\b/i', '', $rem);
                $rem = trim(preg_replace('/\s+/', ' ', $rem));
                if ($rem !== '') {
                    $kategori = $self->format_external_jenjang($rem);
                }
            }

            return array(
                'kelas'    => $kelas,
                'kategori' => $kategori,
                'pool'     => $pool,
                'gender'   => $gender,
            );
        };

        $detectMaxAtlets = function($kelasLbl, $rawKat) {
            $chk = strtoupper((string)$kelasLbl . ' ' . (string)$rawKat);
            if (strpos($chk, 'REGU') !== FALSE) return 3;
            if (strpos($chk, 'GANDA') !== FALSE) return 2;
            return 1;
        };

        $splitAtlets = function($nameStr, $maxAtlets = 3) {
            $raw = trim((string)$nameStr);
            if ($raw === '') return array('', '', '');

            // Normalisasi penomoran di awal/tengah (mis. "1. Budi 2. Andi 3. Citra" atau "1) Budi\n2) Andi")
            if ($maxAtlets > 1 && preg_match('/(?:^|\s)[1-3][\.\)]\s+/', $raw)) {
                $raw = preg_replace('/\s+(?=[1-3][\.\)]\s+)/', "\n", $raw);
            }

            if ($maxAtlets > 1) {
                // Untuk Ganda/Regu: dukung pemisah baris baru, /, ;, |, &, +, koma, " - ", dan " DAN "
                $parts = preg_split('/\r?\n|\s*[\/;|&+,]\s*|\s+[\-–—]\s+|\s+DAN\s+/i', $raw);
            } else {
                // Untuk Tunggal/Solo: hanya pisahkan jika memang ada pemisah eksplisit (/ atau newline)
                $parts = preg_split('/\s*\/\s*|\r?\n/', $raw);
            }

            $clean = array();
            foreach ($parts as $p) {
                // Bersihkan awalan nomor/bullet seperti "1. ", "2) ", "- ", "• "
                $p = preg_replace('/^\s*(?:[1-3][\.\)]\s*|[\-•\*]\s+)/u', '', $p);
                $p = trim($p);
                if ($p !== '') {
                    $clean[] = $p;
                }
            }

            return array(
                isset($clean[0]) ? $clean[0] : '',
                isset($clean[1]) ? $clean[1] : '',
                isset($clean[2]) ? $clean[2] : '',
            );
        };

        $sheetIdx = 0;
        foreach ($byGel as $gNo => $gRows) {
            $sheet = ($sheetIdx === 0) ? $excel->getActiveSheet() : $excel->createSheet($sheetIdx);
            $sheet->setTitle('Gelanggang ' . $gNo);
            $sheetIdx++;

            // Baris 1: Grup Header BLUE PLAYER NAME & RED PLAYER NAME
            $sheet->setCellValue('G1', 'BLUE PLAYER NAME');
            $sheet->setCellValue('K1', 'RED PLAYER NAME');

            // Baris 2: Header Kolom A..O
            $headers = array(
                'A2' => 'NO',
                'B2' => 'MATCH NUMBER',
                'C2' => 'KELAS',
                'D2' => 'KATEGORI',
                'E2' => 'POOL',
                'F2' => 'GENDER (L/P, Putra/Putri, M/F)',
                'G2' => 'ATLET 1',
                'H2' => 'ATLET 2 (Ganda/Regu)',
                'I2' => 'ATLET 3 (Regu)',
                'J2' => 'BLUE CONTINGEN',
                'K2' => 'ATLET 1',
                'L2' => 'ATLET 2 (Ganda/Regu)',
                'M2' => 'ATLET 3 (Regu)',
                'N2' => 'RED CONTINGEN',
                'O2' => 'MATCH TYPE',
            );
            foreach ($headers as $cell => $txt) {
                $sheet->setCellValue($cell, $txt);
            }

            // Styling Header (Baris 1 & 2)
            $sheet->getStyle('A1:O2')->applyFromArray(array(
                'font' => array('name' => 'Calibri', 'size' => 10, 'bold' => TRUE),
                'alignment' => array('vertical' => PHPExcel_Style_Alignment::VERTICAL_CENTER),
            ));
            $sheet->getStyle('A2:O2')->applyFromArray(array(
                'borders' => array(
                    'bottom' => array('style' => PHPExcel_Style_Border::BORDER_THIN, 'color' => array('rgb' => 'CBD5E1')),
                ),
            ));

            // Gabungkan baris terpisah yang masih satu tim/partai pada Ganda (2 atlet) / Regu (3 atlet)
            $mergedRows = array();
            foreach ($gRows as $row) {
                $meta = $parseMeta($row->kategori_kelas);
                $maxAtlets = $detectMaxAtlets($meta['kelas'], $row->kategori_kelas);
                $merged = FALSE;

                if ($maxAtlets > 1 && !empty($mergedRows)) {
                    $lastIdx = count($mergedRows) - 1;
                    $prev = $mergedRows[$lastIdx];
                    $sameKat = (strcasecmp(trim((string)$prev->kategori_kelas), trim((string)$row->kategori_kelas)) === 0);
                    $sameNo  = ((int)$row->no_partai > 0 && (int)$row->no_partai === (int)$prev->no_partai);
                    $curBK   = trim((string)$row->biru_kontingen);
                    $prevBK  = trim((string)$prev->biru_kontingen);
                    $curMK   = trim((string)$row->merah_kontingen);
                    $prevMK  = trim((string)$prev->merah_kontingen);
                    $sameBK  = ($curBK === '' || $prevBK === '' || strcasecmp($curBK, $prevBK) === 0);
                    $sameMK  = ($curMK === '' || $prevMK === '' || strcasecmp($curMK, $prevMK) === 0);

                    if ($sameKat && $sameNo && $sameBK && $sameMK) {
                        $prevBlueParts = array_filter($splitAtlets($prev->biru_nama, $maxAtlets), function($v) { return $v !== ''; });
                        $prevRedParts  = array_filter($splitAtlets($prev->merah_nama, $maxAtlets), function($v) { return $v !== ''; });
                        $canMergeBlue  = (trim((string)$row->biru_nama) !== '' && count($prevBlueParts) < $maxAtlets);
                        $canMergeRed   = (trim((string)$row->merah_nama) !== '' && count($prevRedParts) < $maxAtlets);

                        if ($canMergeBlue || $canMergeRed) {
                            if ($canMergeBlue) {
                                $prev->biru_nama = trim((string)$prev->biru_nama) !== ''
                                    ? (trim((string)$prev->biru_nama) . ' / ' . trim((string)$row->biru_nama))
                                    : trim((string)$row->biru_nama);
                            }
                            if ($prevBK === '' && $curBK !== '') {
                                $prev->biru_kontingen = $curBK;
                            }
                            if ($canMergeRed) {
                                $prev->merah_nama = trim((string)$prev->merah_nama) !== ''
                                    ? (trim((string)$prev->merah_nama) . ' / ' . trim((string)$row->merah_nama))
                                    : trim((string)$row->merah_nama);
                            }
                            if ($prevMK === '' && $curMK !== '') {
                                $prev->merah_kontingen = $curMK;
                            }
                            $merged = TRUE;
                        }
                    }
                }

                if (!$merged) {
                    $mergedRows[] = clone $row;
                }
            }

            // Isi Data mulai Baris 3
            $rNum = 3;
            $seqNo = 0;
            foreach ($mergedRows as $row) {
                $seqNo++;
                $meta = $parseMeta($row->kategori_kelas);
                $maxAtlets = $detectMaxAtlets($meta['kelas'], $row->kategori_kelas);
                $blue = $splitAtlets($row->biru_nama, $maxAtlets);
                $red  = $splitAtlets($row->merah_nama, $maxAtlets);
                $matchNo = ((int)$row->no_partai > 0) ? (int)$row->no_partai : $seqNo;
                $matchType = trim((string)$row->babak) !== '' ? trim((string)$row->babak) : 'Final';

                $sheet->setCellValue('A' . $rNum, $seqNo);
                $sheet->setCellValue('B' . $rNum, $matchNo);
                $sheet->setCellValue('C' . $rNum, $meta['kelas']);
                $sheet->setCellValue('D' . $rNum, $meta['kategori']);
                $sheet->setCellValue('E' . $rNum, $meta['pool']);
                $sheet->setCellValue('F' . $rNum, $meta['gender']);
                $sheet->setCellValue('G' . $rNum, $blue[0]);
                $sheet->setCellValue('H' . $rNum, $blue[1]);
                $sheet->setCellValue('I' . $rNum, $blue[2]);
                $sheet->setCellValue('J' . $rNum, trim((string)$row->biru_kontingen));
                $sheet->setCellValue('K' . $rNum, $red[0]);
                $sheet->setCellValue('L' . $rNum, $red[1]);
                $sheet->setCellValue('M' . $rNum, $red[2]);
                $sheet->setCellValue('N' . $rNum, trim((string)$row->merah_kontingen));
                $sheet->setCellValue('O' . $rNum, $matchType);
                $rNum++;
            }

            // Styling Data & Lebar Kolom
            if ($rNum > 3) {
                $sheet->getStyle('A3:O' . ($rNum - 1))->applyFromArray(array(
                    'font' => array('name' => 'Calibri', 'size' => 10),
                    'alignment' => array('vertical' => PHPExcel_Style_Alignment::VERTICAL_CENTER),
                ));
            }

            $colWidths = array(
                'A' => 6,
                'B' => 14,
                'C' => 16,
                'D' => 15,
                'E' => 12,
                'F' => 28,
                'G' => 30,
                'H' => 22,
                'I' => 18,
                'J' => 32,
                'K' => 22,
                'L' => 22,
                'M' => 18,
                'N' => 24,
                'O' => 14,
            );
            foreach ($colWidths as $col => $w) {
                $sheet->getColumnDimension($col)->setWidth($w);
            }
        }

        $excel->setActiveSheetIndex(0);
        $slugGel = ($gelanggang_no > 0) ? ('_G' . $gelanggang_no) : '_Semua_Gelanggang';
        $filename = 'Jadwal_External_Jurus' . $slugGel . '_' . date('Ymd_His') . '.xlsx';

        while (ob_get_level() > 0) {
            ob_end_clean();
        }
        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        header('Cache-Control: max-age=0');

        $writer = PHPExcel_IOFactory::createWriter($excel, 'Excel2007');
        $writer->save('php://output');
        exit;
    }

    /**
     * Export Jadwal External kategori TANDING ke Excel (.xlsx)
     * Format 10 kolom (A..J) dengan header 2 baris:
     * NO | COMPETITION NUMBER | CLASS | GENDER (M/F) | MATCH TYPE | KATEGORI |
     * BLUE PLAYER (NAME, CONTINGEN) | RED PLAYER (NAME, CONTINGEN)
     */
    public function external_export_tanding()
    {
        $this->load->model('Jadwal_external_model');

        $gelanggang_no = (int)$this->input->get('gelanggang');
        $q             = trim((string)$this->input->get('q'));

        $rows = $this->Jadwal_external_model->get_list($this->turnamen_id, array(
            'jenis'         => 'TANDING',
            'gelanggang_no' => $gelanggang_no,
            'q'             => $q,
        ));

        if (empty($rows)) {
            $this->session->set_flashdata('error', 'Belum ada data Jadwal External kategori Tanding untuk diexport.');
            redirect('jadwal/external');
        }

        // Kelompokkan per gelanggang (1 sheet = 1 gelanggang)
        $byGel = array();
        foreach ($rows as $r) {
            $gNo = max(1, (int)$r->gelanggang_no);
            if (!isset($byGel[$gNo])) {
                $byGel[$gNo] = array();
            }
            $byGel[$gNo][] = $r;
        }
        ksort($byGel);

        include_once APPPATH . 'third_party/PHPExcel/PHPExcel.php';
        $excel = new PHPExcel();
        $excel->getProperties()
            ->setCreator('Silat Schedule')
            ->setTitle('Jadwal External Tanding');

        // Helper ekstrak CLASS (setelah tanda kurung), GENDER (PUTRA/PUTRI), KATEGORI (dinamis), dan MATCH TYPE
        $self = $this;
        $parseTandingMeta = function($katText, $katSub, $babakText) use ($self) {
            $raw   = trim((string)$katText);
            $upper = strtoupper($raw);
            $subU  = strtoupper(trim((string)$katSub));
            $paren = $self->split_external_paren($raw);

            $isPrestasi = (preg_match('/\b(PRESTASI|PREST)\b/i', $upper) || preg_match('/\b(PRESTASI|PREST)\b/i', $subU));

            $jenjangRaw = '';
            $classRaw   = '';

            if ($paren['has_paren']) {
                // Kasus dengan tanda kurung (termasuk kurung bersarang seperti "(USIA DII 1/TK (5-6 TAHUN)) A PUTRA")
                if ($paren['after'] !== '') {
                    $beforeClean = trim(preg_replace('/\b(TANDING|JURUS|SENI|PRESTASI|PREST|PEMASALAN|PEMULA)\b/i', '', $paren['before']));
                    $beforeClean = trim(preg_replace('/\s+/', ' ', $beforeClean));
                    $jenjangRaw  = ($beforeClean === '') ? $paren['inside'] : ($beforeClean . ' (' . $paren['inside'] . ')');
                    // CLASS mengambil bagian setelah tanda kurung tutup saja
                    $classRaw    = $paren['after'];
                } elseif ($paren['before'] !== '') {
                    $jenjangRaw = $paren['inside'];
                    $classRaw   = $paren['before'];
                } else {
                    $jenjangRaw = $paren['inside'];
                    $classRaw   = '';
                }
            } else {
                // Kasus tanpa tanda kurung: pisahkan jenjang & kelas secara dinamis
                $poolSuffix = '';
                $work = $raw;
                if (preg_match('/\b(POOL\s*[0-9]+(?:\s*[A-Z])?)\b/i', $work, $mp)) {
                    $poolSuffix = trim(preg_replace('/\s+/', ' ', strtoupper($mp[1])));
                    $work = preg_replace('/\bPOOL\s*[0-9]+(?:\s*[A-Z])?\b/i', '', $work);
                }
                $work = preg_replace('/\b(PUTRA|PUTRI|PA|PI|MALE|FEMALE|PRIA|WANITA|PRESTASI|PREST|PEMASALAN|PEMULA)\b/i', '', $work);
                $work = trim(preg_replace('/\s+/', ' ', $work));

                if (preg_match('/^(.*?)\bKELAS\s+(.+)$/i', $work, $mc) && trim($mc[1]) !== '') {
                    $jenjangRaw = trim($mc[1]);
                    $classRaw   = trim($mc[2]);
                } elseif (preg_match('/^KELAS\s+(\S+)\s+(.+)$/i', $work, $mc)) {
                    $classRaw   = trim($mc[1]);
                    $jenjangRaw = trim($mc[2]);
                } elseif (preg_match('/^(.+?)\s+(UNDER(?:\s+[A-Z0-9]+)?|BEBAS(?:\s+[A-Z0-9]+)?|OPEN(?:\s+[A-Z0-9]+)?|\d+\s*-\s*\d+\s*KG|[A-Z](?:\d+)?)$/i', $work, $mc)) {
                    $jenjangRaw = trim($mc[1]);
                    $classRaw   = trim($mc[2]);
                } else {
                    if ($work !== '' && (strlen($work) <= 3 || preg_match('/^(UNDER|BEBAS|OPEN)\b/i', $work))) {
                        $classRaw = $work;
                    } else {
                        $jenjangRaw = $work;
                    }
                }

                if ($poolSuffix !== '') {
                    $classRaw = trim($classRaw . ' ' . $poolSuffix);
                }
            }

            // 1. GENDER -> PUTRA / PUTRI (utamakan dari teks setelah kurung, fallback ke seluruh teks)
            $gender = '';
            $genderSearch = ($classRaw !== '') ? strtoupper($classRaw) : $upper;
            if (preg_match('/\b(PUTRI|PI|FEMALE|WANITA)\b/i', $genderSearch)) {
                $gender = 'PUTRI';
            } elseif (preg_match('/\b(PUTRA|PA|MALE|PRIA)\b/i', $genderSearch)) {
                $gender = 'PUTRA';
            } elseif ($genderSearch !== $upper) {
                if (preg_match('/\b(PUTRI|PI|FEMALE|WANITA)\b/i', $upper)) {
                    $gender = 'PUTRI';
                } elseif (preg_match('/\b(PUTRA|PA|MALE|PRIA)\b/i', $upper)) {
                    $gender = 'PUTRA';
                }
            }

            // 2. KATEGORI (Jenjang dinamis + " Prest" jika Prestasi)
            $cleanJ   = trim(preg_replace('/\b(PRESTASI|PREST|PEMASALAN|PEMULA)\b/i', '', $jenjangRaw));
            $kategori = $self->format_external_jenjang($cleanJ);
            if ($kategori !== '' && $isPrestasi) {
                $kategori .= ' Prest';
            }

            // 3. CLASS (misal A, B, C, D, B POOL 2, UNDER, BEBAS) — bersih dari gender & label sub-kategori
            $classStr = preg_replace('/\b(PUTRA|PUTRI|PA|PI|MALE|FEMALE|PRIA|WANITA|PRESTASI|PREST|PEMASALAN|PEMULA|KELAS)\b/i', '', $classRaw);
            $classStr = trim(preg_replace('/\s+/', ' ', $classStr));
            $classStr = strtoupper($classStr);

            // 4. MATCH TYPE — pertahankan persis sesuai data babak yang diupload (tidak diubah)
            $matchType = trim((string)$babakText);

            return array(
                'class'      => $classStr,
                'gender'     => $gender,
                'match_type' => $matchType,
                'kategori'   => $kategori,
            );
        };

        $sheetIdx = 0;
        foreach ($byGel as $gNo => $gRows) {
            $sheet = ($sheetIdx === 0) ? $excel->getActiveSheet() : $excel->createSheet($sheetIdx);
            $sheet->setTitle('Gelanggang ' . $gNo);
            $sheetIdx++;

            // Header 2 baris (A1:J2)
            $sheet->setCellValue('A1', 'NO');
            $sheet->setCellValue('B1', 'COMPETITION NUMBER');
            $sheet->setCellValue('C1', 'CLASS');
            $sheet->setCellValue('D1', 'GENDER (M/F)');
            $sheet->setCellValue('E1', 'MATCH TYPE');
            $sheet->setCellValue('F1', 'KATEGORI');
            $sheet->setCellValue('G1', 'BLUE PLAYER');
            $sheet->setCellValue('G2', 'NAME');
            $sheet->setCellValue('H2', 'CONTINGEN');
            $sheet->setCellValue('I1', 'RED PLAYER');
            $sheet->setCellValue('I2', 'NAME');
            $sheet->setCellValue('J2', 'CONTINGEN');

            // Merge Header sesuai contoh
            $sheet->mergeCells('A1:A2');
            $sheet->mergeCells('B1:B2');
            $sheet->mergeCells('C1:C2');
            $sheet->mergeCells('D1:D2');
            $sheet->mergeCells('E1:E2');
            $sheet->mergeCells('F1:F2');
            $sheet->mergeCells('G1:H1');
            $sheet->mergeCells('I1:J1');

            // Styling Header Umum
            $sheet->getStyle('A1:J2')->applyFromArray(array(
                'font' => array('name' => 'Calibri', 'size' => 10, 'bold' => TRUE),
                'alignment' => array(
                    'horizontal' => PHPExcel_Style_Alignment::HORIZONTAL_CENTER,
                    'vertical'   => PHPExcel_Style_Alignment::VERTICAL_CENTER,
                ),
                'borders' => array(
                    'allborders' => array('style' => PHPExcel_Style_Border::BORDER_THIN, 'color' => array('rgb' => 'CBD5E1')),
                ),
            ));

            // Warna Biru untuk BLUE PLAYER (G1:H2)
            $sheet->getStyle('G1:H2')->applyFromArray(array(
                'fill' => array(
                    'type'  => PHPExcel_Style_Fill::FILL_SOLID,
                    'color' => array('rgb' => '0000FF'),
                ),
                'font' => array('name' => 'Calibri', 'size' => 10, 'bold' => TRUE, 'color' => array('rgb' => '000000')),
            ));

            // Warna Merah untuk RED PLAYER (I1:J2)
            $sheet->getStyle('I1:J2')->applyFromArray(array(
                'fill' => array(
                    'type'  => PHPExcel_Style_Fill::FILL_SOLID,
                    'color' => array('rgb' => 'FF0000'),
                ),
                'font' => array('name' => 'Calibri', 'size' => 10, 'bold' => TRUE, 'color' => array('rgb' => '000000')),
            ));

            // Isi Data mulai Baris 3
            $rNum = 3;
            $seqNo = 0;
            foreach ($gRows as $row) {
                $seqNo++;
                $meta   = $parseTandingMeta($row->kategori_kelas, $row->kategori_sub, $row->babak);
                $compNo = ((int)$row->no_partai > 0) ? (int)$row->no_partai : $seqNo;

                $sheet->setCellValue('A' . $rNum, $seqNo);
                $sheet->setCellValue('B' . $rNum, $compNo);
                $sheet->setCellValue('C' . $rNum, $meta['class']);
                $sheet->setCellValue('D' . $rNum, $meta['gender']);
                $sheet->setCellValue('E' . $rNum, $meta['match_type']);
                $sheet->setCellValue('F' . $rNum, $meta['kategori']);
                $sheet->setCellValue('G' . $rNum, trim((string)$row->biru_nama));
                $sheet->setCellValue('H' . $rNum, trim((string)$row->biru_kontingen));
                $sheet->setCellValue('I' . $rNum, trim((string)$row->merah_nama));
                $sheet->setCellValue('J' . $rNum, trim((string)$row->merah_kontingen));
                $rNum++;
            }

            if ($rNum > 3) {
                $sheet->getStyle('A3:J' . ($rNum - 1))->applyFromArray(array(
                    'font' => array('name' => 'Calibri', 'size' => 10),
                    'alignment' => array('vertical' => PHPExcel_Style_Alignment::VERTICAL_CENTER),
                ));
            }

            $colWidths = array(
                'A' => 6,
                'B' => 18,
                'C' => 12,
                'D' => 14,
                'E' => 14,
                'F' => 18,
                'G' => 28,
                'H' => 28,
                'I' => 28,
                'J' => 28,
            );
            foreach ($colWidths as $col => $w) {
                $sheet->getColumnDimension($col)->setWidth($w);
            }
        }

        $excel->setActiveSheetIndex(0);
        $slugGel  = ($gelanggang_no > 0) ? ('_G' . $gelanggang_no) : '_Semua_Gelanggang';
        $filename = 'Jadwal_External_Tanding' . $slugGel . '_' . date('Ymd_His') . '.xlsx';

        while (ob_get_level() > 0) {
            ob_end_clean();
        }
        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        header('Cache-Control: max-age=0');

        $writer = PHPExcel_IOFactory::createWriter($excel, 'Excel2007');
        $writer->save('php://output');
        exit;
    }

    /**
     * FUNGSI 2: Export Jadwal External ke Format Jadwal IPSI / Cetak (Gambar 3) (.xlsx)
     * Menggunakan generator Jadwal_xlsx sehingga menghasilkan Kop Turnamen, Logo,
     * dan tabel 2-baris per partai (PARTAI | BABAK | BIRU | KATEGORI / KELAS | MERAH | NILAI | NILAI)
     * serta tabel Pool untuk Jurus / Seni.
     */
    public function external_export_jadwal()
    {
        $this->load->model('Jadwal_external_model');

        $jenis = strtoupper(trim((string)$this->input->get('jenis')));
        if (!in_array($jenis, array('JURUS', 'TANDING'), TRUE)) {
            $jenis = '';
        }
        $gelanggang_no = (int)$this->input->get('gelanggang');
        $q             = trim((string)$this->input->get('q'));

        $rows = $this->Jadwal_external_model->get_list($this->turnamen_id, array(
            'jenis'         => $jenis,
            'gelanggang_no' => $gelanggang_no,
            'q'             => $q,
        ));

        if (empty($rows)) {
            $this->session->set_flashdata('error', 'Belum ada data Jadwal External untuk diexport ke Format Jadwal.');
            redirect('jadwal/external');
        }

        // Kelompokkan per gelanggang
        $byGel = array();
        foreach ($rows as $r) {
            $gNo = max(1, (int)$r->gelanggang_no);
            if (!isset($byGel[$gNo])) {
                $byGel[$gNo] = array(
                    'label'         => !empty($r->gelanggang_label) ? strtoupper(trim((string)$r->gelanggang_label)) : ('GELANGGANG ' . $gNo),
                    'jurus_pool'    => array(),
                    'jurus_battle'  => array(),
                    'tanding'       => array(),
                );
            }
            if ($r->jenis === 'JURUS') {
                if (trim((string)$r->merah_nama) !== '') {
                    $byGel[$gNo]['jurus_battle'][] = $r;
                } else {
                    $byGel[$gNo]['jurus_pool'][] = $r;
                }
            } else {
                $byGel[$gNo]['tanding'][] = $r;
            }
        }
        ksort($byGel);

        $excelSheets = array();
        $usedSheetNames = array();
        $makeSheetName = function($base) use (&$usedSheetNames) {
            $clean = preg_replace('/[\\\\\\/\\?\\*\\[\\]:]/', ' ', trim((string)$base));
            $clean = preg_replace('/\s+/', ' ', $clean);
            if ($clean === '') $clean = 'SHEET';
            $clean = substr($clean, 0, 31);
            $cand = $clean;
            $n = 2;
            while (isset($usedSheetNames[strtoupper($cand)])) {
                $suf = ' ' . $n++;
                $cand = substr($clean, 0, 31 - strlen($suf)) . $suf;
            }
            $usedSheetNames[strtoupper($cand)] = TRUE;
            return $cand;
        };

        $mapBattleRow = function($r, $seqNo, $defaultSub) {
            $obj = new stdClass();
            $obj->_exp_no               = ((int)$r->no_partai > 0) ? (int)$r->no_partai : $seqNo;
            $obj->babak                 = trim((string)$r->babak);
            $obj->_raw_babak            = trim((string)$r->babak);
            $obj->sudut_biru_id         = null;
            $obj->sudut_biru_label      = trim((string)$r->biru_nama);
            $obj->biru_kontingen_nama   = trim((string)$r->biru_kontingen);
            $obj->sudut_merah_id        = null;
            $obj->sudut_merah_label     = trim((string)$r->merah_nama);
            $obj->merah_kontingen_nama  = trim((string)$r->merah_kontingen);
            $obj->kategori_id           = 0;
            $obj->pool_no               = 1;
            $obj->babak_order           = 0;
            $obj->bracket_pos           = 0;
            $obj->kategori_jenjang      = '';
            $obj->kategori_nama         = trim((string)$r->kategori_kelas);
            $obj->kategori_gender       = '';
            $obj->kategori_jenis        = ($r->jenis === 'JURUS') ? 'SENI' : 'TANDING_PEMASALAN';
            $obj->kategori_sub          = (trim((string)$r->kategori_sub) !== '') ? strtoupper(trim((string)$r->kategori_sub)) : $defaultSub;
            $obj->_raw_kat_top          = strtoupper(trim((string)$r->kategori_kelas));
            $obj->_raw_kat_bot          = $obj->kategori_sub;
            return $obj;
        };

        foreach ($byGel as $gNo => $gData) {
            $suffix = ' G' . $gNo;

            // 1. Sheet Jurus Pool
            if (!empty($gData['jurus_pool'])) {
                $blocks = array();
                $seq = 0;
                foreach ($gData['jurus_pool'] as $jr) {
                    $seq++;
                    $title = (trim((string)$jr->kategori_kelas) !== '') ? strtoupper(trim((string)$jr->kategori_kelas)) : 'JADWAL JURUS';
                    if (!isset($blocks[$title])) {
                        $blocks[$title] = array(
                            'title' => $title,
                            'items' => array(),
                        );
                    }
                    $obj = new stdClass();
                    $obj->_exp_no                   = ((int)$jr->no_partai > 0) ? (int)$jr->no_partai : $seq;
                    $obj->sudut_biru_label          = trim((string)$jr->biru_nama);
                    $obj->biru_kontingen_nama       = trim((string)$jr->biru_kontingen);
                    $obj->biru_kontingen_singkatan  = '';
                    $blocks[$title]['items'][] = $obj;
                }
                $excelSheets[] = array(
                    'name'          => $makeSheetName('JURUS' . $suffix),
                    'type'          => 'jurus',
                    'arena_label'   => $gData['label'],
                    'blocks'        => array_values($blocks),
                    'rows'          => array(),
                    'feeder_no_map' => array(),
                );
            }

            // 2. Sheet Jurus Battle
            if (!empty($gData['jurus_battle'])) {
                $battleRows = array();
                $seq = 0;
                foreach ($gData['jurus_battle'] as $jr) {
                    $seq++;
                    $battleRows[] = $mapBattleRow($jr, $seq, 'JURUS BATTLE');
                }
                $excelSheets[] = array(
                    'name'          => $makeSheetName('JURUS BATTLE' . $suffix),
                    'type'          => 'tanding',
                    'arena_label'   => $gData['label'],
                    'blocks'        => array(),
                    'rows'          => $battleRows,
                    'feeder_no_map' => array(),
                );
            }

            // 3. Sheet Tanding (Format Gambar 3)
            if (!empty($gData['tanding'])) {
                $tandingRows = array();
                $seq = 0;
                foreach ($gData['tanding'] as $tr) {
                    $seq++;
                    $tandingRows[] = $mapBattleRow($tr, $seq, 'PEMASALAN');
                }
                $excelSheets[] = array(
                    'name'          => $makeSheetName('TANDING' . $suffix),
                    'type'          => 'tanding',
                    'arena_label'   => $gData['label'],
                    'blocks'        => array(),
                    'rows'          => $tandingRows,
                    'feeder_no_map' => array(),
                );
            }
        }

        $data = array(
            'active_turnamen' => $this->active_turnamen,
            'kat_pool_set'    => array(),
            'excel_sheets'    => $excelSheets,
        );

        $this->load->library('jadwal_xlsx');
        $binary = $this->jadwal_xlsx->build($data);

        $slugJenis = ($jenis !== '') ? ('_' . ucfirst(strtolower($jenis))) : '';
        $slugGel   = ($gelanggang_no > 0) ? ('_G' . $gelanggang_no) : '_Semua_Gelanggang';
        $filename  = 'Jadwal_IPSI' . $slugJenis . $slugGel . '_' . date('Ymd_His') . '.xlsx';

        while (ob_get_level() > 0) {
            ob_end_clean();
        }
        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        header('Content-Length: ' . strlen($binary));
        header('Cache-Control: max-age=0');
        echo $binary;
        exit;
    }
}
