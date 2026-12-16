<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Auth extends MY_Controller
{
    public function __construct()
    {
        parent::__construct();
        $this->load->model('User_model');
        $this->load->model('Log_model');
    }

    public function login()
    {
        if ($this->session->userdata('logged_in')) {
            redirect('dashboard');
        }

        $data['error'] = '';
        if ($this->input->method() === 'post') {
            $username = trim((string)$this->input->post('username', TRUE));
            $password = (string)$this->input->post('password');

            $user = $this->User_model->get_by_username($username);
            if ($user && (int)$user->is_active === 1 && password_verify($password, $user->password)) {
                $this->session->set_userdata(array(
                    'logged_in'        => TRUE,
                    'user_id'          => $user->id,
                    'username'         => $user->username,
                    'nama_lengkap'     => $user->nama_lengkap,
                    'role'             => $user->role,
                    'user_turnamen_id' => $user->turnamen_id ? (int)$user->turnamen_id : null,
                ));
                if ($user->turnamen_id) {
                    $this->session->set_userdata('active_turnamen_id', (int)$user->turnamen_id);
                }
                $this->User_model->touch_login($user->id, $this->input->ip_address());
                $this->Log_model->add(array(
                    'turnamen_id' => $user->turnamen_id ? (int)$user->turnamen_id : null,
                    'user_id'     => $user->id,
                    'username'    => $user->username,
                    'aksi'        => 'LOGIN',
                    'tabel'       => 'users',
                    'record_id'   => $user->id,
                    'detail'      => 'Login ke panel admin',
                    'ip_address'  => $this->input->ip_address(),
                ));
                redirect('dashboard');
            } else {
                $data['error'] = 'Username atau password salah, atau akun tidak aktif.';
            }
        }

        $this->load->view('auth/login', $data);
    }

    public function logout()
    {
        if ($this->session->userdata('logged_in')) {
            $this->Log_model->add(array(
                'turnamen_id' => $this->session->userdata('active_turnamen_id') ?: null,
                'user_id'     => $this->session->userdata('user_id'),
                'username'    => $this->session->userdata('username'),
                'aksi'        => 'LOGOUT',
                'tabel'       => 'users',
                'record_id'   => $this->session->userdata('user_id'),
                'detail'      => 'Logout dari panel admin',
                'ip_address'  => $this->input->ip_address(),
            ));
        }
        $this->session->sess_destroy();
        redirect('login');
    }

    public function switch_turnamen()
    {
        if (!$this->session->userdata('logged_in')) {
            redirect('login');
        }
        $tid = (int)$this->input->post('turnamen_id');
        if ($tid > 0) {
            $role       = strtolower((string)$this->session->userdata('role'));
            $user_id    = (int)$this->session->userdata('user_id');
            $scoped_tid = (int)$this->session->userdata('user_turnamen_id');
            $this->load->model('Turnamen_model');
            $row = $this->Turnamen_model->get_by_id($tid);

            if ($row) {
                $allowed = FALSE;
                if ($role === 'superadmin') {
                    $allowed = TRUE;
                } elseif ($role === 'admin') {
                    $allowed = ((!empty($row->created_by) && (int)$row->created_by === $user_id) || ($scoped_tid > 0 && $tid === $scoped_tid));
                } elseif ($scoped_tid === 0 || $scoped_tid === $tid) {
                    $allowed = TRUE;
                }

                if ($allowed) {
                    $this->session->set_userdata('active_turnamen_id', $tid);
                } else {
                    $this->session->set_flashdata('error', 'Akses ditolak: Anda hanya dapat membuka turnamen yang Anda buat sendiri.');
                }
            }
        }
        $ref = $this->input->server('HTTP_REFERER');
        redirect($ref ? $ref : 'dashboard');
    }
}
