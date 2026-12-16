<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Gelanggang extends Admin_Controller
{
    public function __construct()
    {
        parent::__construct();
        $this->load->model('Jadwal_model');
    }

    public function index()
    {
        $data['page_title'] = 'Pengaturan Gelanggang';
        $data['rows']       = $this->Jadwal_model->get_gelanggang($this->turnamen_id);
        $this->render('admin/gelanggang', $data);
    }

    public function save()
    {
        $id   = $this->input->post('id') ? (int)$this->input->post('id') : null;
        $nama = trim((string)$this->input->post('nama'));
        $kode = trim((string)$this->input->post('kode'));
        if ($nama === '' || $kode === '') {
            $this->session->set_flashdata('error', 'Nama dan kode gelanggang wajib diisi.');
            redirect('gelanggang');
        }
        $this->Jadwal_model->save_gelanggang($this->turnamen_id, $this->input->post(), $id);
        $this->log_aksi($id ? 'UPDATE_GELANGGANG' : 'CREATE_GELANGGANG', 'ps_gelanggang', $id, $nama);
        $this->session->set_flashdata('success', 'Gelanggang "' . $nama . '" berhasil disimpan.');
        redirect('gelanggang');
    }

    public function quick_create()
    {
        $jumlah = max(1, min(8, (int)$this->input->post('jumlah')));
        $existing = count($this->Jadwal_model->get_gelanggang($this->turnamen_id));
        $letters = array('A', 'B', 'C', 'D', 'E', 'F', 'G', 'H');
        for ($i = 0; $i < $jumlah; $i++) {
            $idx = $existing + $i;
            $kode = isset($letters[$idx]) ? 'G' . $letters[$idx] : 'G' . ($idx + 1);
            $this->Jadwal_model->save_gelanggang($this->turnamen_id, array(
                'nama'            => 'Gelanggang ' . ($idx + 1),
                'kode'            => $kode,
                'jenis_izinkan'   => 'ALL',
                'jenjang_izinkan' => 'ALL',
                'jam_mulai'       => '08:00:00',
                'aktif'           => 1,
            ));
        }
        $this->log_aksi('QUICK_GELANGGANG', 'ps_gelanggang', null, 'Buat ' . $jumlah . ' gelanggang cepat');
        $this->session->set_flashdata('success', $jumlah . ' gelanggang baru berhasil dibuat.');
        redirect('gelanggang');
    }

    public function delete($id)
    {
        $this->Jadwal_model->delete_gelanggang($this->turnamen_id, (int)$id);
        $this->log_aksi('DELETE_GELANGGANG', 'ps_gelanggang', (int)$id, 'Hapus gelanggang');
        $this->session->set_flashdata('success', 'Gelanggang berhasil dihapus.');
        redirect('gelanggang');
    }
}
