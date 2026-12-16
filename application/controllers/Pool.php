<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Pool extends Admin_Controller
{
    public function __construct()
    {
        parent::__construct();
        $this->load->model('Jadwal_model');
    }

    public function index()
    {
        $data['page_title']  = 'Aturan Maks. Pool';
        $data['pool_groups'] = $this->Jadwal_model->get_pool_rule_groups($this->turnamen_id);
        $this->render('admin/pool', $data);
    }

    public function save()
    {
        if ($this->input->method() !== 'post') {
            $this->session->set_flashdata('error', 'Akses tidak valid. Masukkan password akun Anda untuk menyimpan aturan pool.');
            redirect('pool');
        }

        $resetCode = (string)$this->input->post('reset_code');
        if (!$this->verify_reset_code($resetCode)) {
            $this->log_aksi('UPDATE_POOL_RULES_DENIED', 'ps_kategori', null, 'Gagal simpan aturan maks. pool: password akun tidak sesuai');
            $this->session->set_flashdata('error', 'Password akun salah! Perubahan aturan pool dibatalkan.');
            redirect('pool');
        }

        $rules = $this->input->post('rules');
        if (!is_array($rules) || empty($rules)) {
            $this->session->set_flashdata('error', 'Tidak ada aturan pool yang dikirim.');
            redirect('pool');
        }

        $updated = $this->Jadwal_model->apply_pool_rules($this->turnamen_id, $rules);
        $this->log_aksi('UPDATE_POOL_RULES', 'ps_kategori', null, 'Update aturan maks. pool untuk ' . count($rules) . ' kelompok jenjang/kategori');

        // Jika sudah pernah lotting sebelumnya, otomatis perbarui bagan agar langsung sesuai aturan pool baru
        // serta hitung ulang pembagian gelanggang jika sudah pernah di-setting di Master Kelola Jadwal
        $existingPartai = (int)$this->db->where('turnamen_id', $this->turnamen_id)->count_all_results('ps_partai');
        if ($existingPartai > 0) {
            $byePos = $this->session->userdata('lotting_bye_position') ?: ($this->session->userdata('lotting_bye_pos') ?: 'top');
            $lottingMode = $this->session->userdata('lotting_mode') ?: 'diundi';
            $res = $this->Jadwal_model->generate_lotting($this->turnamen_id, null, array(
                'bye_position' => $byePos,
                'lotting_mode' => $lottingMode,
            ));
            $reapplied = $this->Jadwal_model->reapply_saved_kelola_config($this->turnamen_id);
            if (!empty($reapplied['ok']) && !empty($reapplied['scheduled'])) {
                $this->session->set_flashdata('success', 'Aturan pool disimpan, bagan diperbarui (' . $res['partai'] . ' partai), dan pembagian gelanggang otomatis dihitung ulang (' . $reapplied['scheduled'] . ' partai) tanpa mereset settingan.');
            } else {
                $this->session->set_flashdata('success', 'Aturan pool disimpan & bagan undian otomatis diperbarui (' . $res['partai'] . ' partai).');
            }
        } else {
            $this->session->set_flashdata('success', 'Aturan maksimal peserta per pool berhasil disimpan (' . $updated . ' kelas diperbarui).');
        }
        redirect('pool');
    }

    public function detail_kelas()
    {
        $jenjang  = (string)$this->input->get('jenjang');
        $jenis    = (string)$this->input->get('jenis');
        $subKat   = (string)$this->input->get('sub_kategori');
        $katLomba = (string)$this->input->get('kategori_lomba');

        $rows = $this->Jadwal_model->get_pool_group_classes($this->turnamen_id, $jenjang, $jenis, $subKat, $katLomba);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(array('ok' => TRUE, 'rows' => $rows));
    }
}
