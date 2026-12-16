<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Users extends Admin_Controller
{
    public function __construct()
    {
        parent::__construct();
        if (!$this->is_superadmin) {
            $this->session->set_flashdata('error', 'Akses ditolak: Hanya Superadmin yang dapat mengelola user.');
            redirect('dashboard');
        }
        $this->load->model('User_model');
    }

    public function index()
    {
        $data['page_title'] = 'Kelola User';
        // User global melihat semua user; user khusus 1 event hanya melihat user milik eventnya
        $data['rows'] = $this->User_model->get_all($this->is_global_user ? null : $this->turnamen_id);
        $this->render('admin/users', $data);
    }

    public function save()
    {
        $id       = (int)$this->input->post('id');
        $username = trim((string)$this->input->post('username', TRUE));
        $nama     = trim((string)$this->input->post('nama_lengkap', TRUE));
        $role     = $this->input->post('role', TRUE) ?: 'operator';
        $pass     = (string)$this->input->post('password');
        $active   = $this->input->post('is_active') ? 1 : 0;

        // Batasan event: jika bukan user global, paksa selalu terikat ke event aktifnya
        if ($this->is_global_user) {
            $tid_in = $this->input->post('turnamen_id');
            $user_tid = ($tid_in !== '' && (int)$tid_in > 0) ? (int)$tid_in : null;
        } else {
            $user_tid = $this->turnamen_id;
        }

        if ($username === '' || $nama === '') {
            $this->session->set_flashdata('error', 'Username dan Nama Lengkap wajib diisi.');
            redirect('users');
        }

        $existing = $this->User_model->get_by_username($username);
        if ($existing && (int)$existing->id !== $id) {
            $this->session->set_flashdata('error', "Username '{$username}' sudah digunakan.");
            redirect('users');
        }

        $payload = array(
            'username'     => $username,
            'nama_lengkap' => $nama,
            'role'         => $role,
            'turnamen_id'  => $user_tid,
            'is_active'    => $active,
        );
        if ($pass !== '') {
            $payload['password'] = password_hash($pass, PASSWORD_BCRYPT);
        }

        if ($id > 0) {
            $this->User_model->update($id, $payload);
            $this->log_aksi('UPDATE', 'users', $id, "Edit user {$username} (role: {$role})");
            $this->session->set_flashdata('success', 'Data user berhasil diperbarui.');
        } else {
            if ($pass === '') {
                $this->session->set_flashdata('error', 'Password wajib diisi untuk user baru.');
                redirect('users');
            }
            $new_id = $this->User_model->create($payload);
            $this->log_aksi('CREATE', 'users', $new_id, "Tambah user baru {$username} (role: {$role})");
            $this->session->set_flashdata('success', 'User baru berhasil ditambahkan.');
        }
        redirect('users');
    }

    public function delete($id)
    {
        if ((int)$id === (int)$this->current_user->id) {
            $this->session->set_flashdata('error', 'Tidak dapat menghapus akun yang sedang login.');
            redirect('users');
        }
        $row = $this->User_model->get_by_id($id);
        if ($row) {
            if (!$this->is_global_user && (int)$row->turnamen_id !== $this->turnamen_id) {
                $this->session->set_flashdata('error', 'Anda tidak berhak menghapus user event lain.');
                redirect('users');
            }
            $this->User_model->delete($id);
            $this->log_aksi('DELETE', 'users', $id, 'Hapus user: ' . $row->username);
            $this->session->set_flashdata('success', 'User berhasil dihapus.');
        }
        redirect('users');
    }
}
