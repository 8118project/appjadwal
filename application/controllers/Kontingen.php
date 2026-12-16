<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Kontingen extends Admin_Controller
{
    public function __construct()
    {
        parent::__construct();
        $this->load->model('Jadwal_model');
    }

    public function index()
    {
        $data['page_title']          = 'Data Kontingen';
        $data['rows']                = $this->Jadwal_model->get_kontingen($this->turnamen_id);
        $data['jenjang_map']         = $this->Jadwal_model->get_kontingen_jenjang_counts($this->turnamen_id);
        $data['kategori']            = $this->Jadwal_model->get_kategori($this->turnamen_id);
        $data['kategori_lomba_list'] = $this->Jadwal_model->get_kategori_lomba_list($this->turnamen_id);
        $this->render('admin/kontingen', $data);
    }

    public function save()
    {
        $id   = $this->input->post('id') ? (int)$this->input->post('id') : null;
        $nama = trim((string)$this->input->post('nama'));
        if ($nama === '') {
            $this->session->set_flashdata('error', 'Nama kontingen wajib diisi.');
            redirect('kontingen');
        }
        $this->Jadwal_model->save_kontingen($this->turnamen_id, $this->input->post(), $id);
        $this->log_aksi($id ? 'UPDATE_KONTINGEN' : 'CREATE_KONTINGEN', 'ps_kontingen', $id, $nama);
        $this->session->set_flashdata('success', 'Data kontingen "' . $nama . '" berhasil disimpan.');
        redirect('kontingen');
    }

    public function delete($id)
    {
        $this->Jadwal_model->delete_kontingen($this->turnamen_id, (int)$id);
        $this->log_aksi('DELETE_KONTINGEN', 'ps_kontingen', (int)$id, 'Hapus kontingen');
        $this->session->set_flashdata('success', 'Kontingen berhasil dihapus.');
        redirect('kontingen');
    }

    public function daftar_atlet($id)
    {
        $kid = (int)$id;
        $kontingen = $this->db->get_where('ps_kontingen', array(
            'id'          => $kid,
            'turnamen_id' => (int)$this->turnamen_id,
        ))->row();
        $rows = $this->Jadwal_model->get_peserta($this->turnamen_id, array('kontingen_id' => $kid));
        foreach ($rows as $r) {
            $r->kategori_lomba_label = kategori_lomba_label(isset($r->kategori_lomba) ? $r->kategori_lomba : '', isset($r->kategori_jenis) ? $r->kategori_jenis : '');
        }
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(array(
            'ok'        => TRUE,
            'kontingen' => $kontingen ? $kontingen->nama : '',
            'rows'      => $rows,
        ));
    }

    public function save_atlet()
    {
        if ($this->input->method() !== 'post') {
            $this->session->set_flashdata('error', 'Akses tidak valid.');
            redirect('kontingen');
        }

        $resetCode = (string)$this->input->post('reset_code');
        if (!$this->verify_reset_code($resetCode)) {
            $this->log_aksi('UPDATE_PESERTA_DENIED', 'ps_peserta', (int)$this->input->post('id'), 'Gagal ubah atlet dari modal kontingen: password akun salah');
            $this->session->set_flashdata('error', 'Password akun salah! Perubahan data atlet dibatalkan.');
            redirect('kontingen');
        }

        $id   = $this->input->post('id') ? (int)$this->input->post('id') : null;
        $nama = trim((string)$this->input->post('nama'));
        $kid  = (int)$this->input->post('kontingen_id');
        $kat  = (int)$this->input->post('kategori_id');
        if (!$id || $nama === '' || !$kid || !$kat) {
            $this->session->set_flashdata('error', 'Nama atlet, kontingen, dan kategori wajib diisi.');
            redirect('kontingen');
        }

        $this->Jadwal_model->save_peserta($this->turnamen_id, $this->input->post(), $id);
        $this->log_aksi('UPDATE_PESERTA', 'ps_peserta', $id, $nama);
        $this->session->set_flashdata('success', 'Data atlet "' . $nama . '" berhasil diperbarui.');
        redirect('kontingen');
    }
}
