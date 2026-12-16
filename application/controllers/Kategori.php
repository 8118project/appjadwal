<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Kategori extends Admin_Controller
{
    public function __construct()
    {
        parent::__construct();
        $this->load->model('Jadwal_model');
    }

    public function index()
    {
        $data['page_title']          = 'Kategori & Kelas';
        $data['rows']                = $this->Jadwal_model->get_kategori($this->turnamen_id);
        $data['kategori_lomba_list'] = $this->Jadwal_model->get_kategori_lomba_list($this->turnamen_id);
        $this->render('admin/kategori', $data);
    }

    public function save()
    {
        $id   = $this->input->post('id') ? (int)$this->input->post('id') : null;
        $nama = trim((string)$this->input->post('nama'));
        if ($nama === '') {
            $this->session->set_flashdata('error', 'Nama kategori / kelas wajib diisi.');
            redirect('kategori');
        }
        $this->Jadwal_model->save_kategori($this->turnamen_id, $this->input->post(), $id);
        $this->log_aksi($id ? 'UPDATE_KATEGORI' : 'CREATE_KATEGORI', 'ps_kategori', $id, $nama);
        $this->session->set_flashdata('success', 'Kategori "' . $nama . '" berhasil disimpan.');
        redirect('kategori');
    }

    public function delete($id)
    {
        $this->Jadwal_model->delete_kategori($this->turnamen_id, (int)$id);
        $this->log_aksi('DELETE_KATEGORI', 'ps_kategori', (int)$id, 'Hapus kategori');
        $this->session->set_flashdata('success', 'Kategori beserta data terkait berhasil dihapus.');
        redirect('kategori');
    }
}
