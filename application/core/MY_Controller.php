<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class MY_Controller extends CI_Controller
{
    public function __construct()
    {
        parent::__construct();
        date_default_timezone_set('Asia/Jakarta');
    }
}

class Admin_Controller extends MY_Controller
{
    protected $current_user;
    protected $active_turnamen;
    protected $turnamen_id;
    protected $all_turnamen = array();
    protected $accessible_turnamen_ids = array();
    protected $is_global_user = TRUE;
    protected $is_superadmin = FALSE;
    protected $is_admin = FALSE;
    protected $is_turnamen_locked = FALSE;

    public function __construct()
    {
        parent::__construct();

        if (!$this->session->userdata('logged_in')) {
            redirect('login');
        }

        // Cek batas waktu sesi (idle timeout & batas maksimal sesi login -> wajib relogin)
        $now          = time();
        $idle_timeout = (int)$this->config->item('auth_idle_timeout');
        if ($idle_timeout <= 0) {
            $idle_timeout = 1800; // default 30 menit
        }
        $max_lifetime = (int)$this->config->item('auth_max_session_lifetime');
        if ($max_lifetime <= 0) {
            $max_lifetime = 28800; // default 8 jam
        }

        $last_activity = (int)$this->session->userdata('last_activity');
        $login_at      = (int)$this->session->userdata('login_at');
        $expired_reason = '';
        if ($last_activity > 0 && ($now - $last_activity) > $idle_timeout) {
            $expired_reason = 'idle';
        } elseif ($login_at > 0 && ($now - $login_at) > $max_lifetime) {
            $expired_reason = 'max';
        }

        if ($expired_reason !== '') {
            $this->load->model('Log_model');
            $exp_tid = $this->session->userdata('active_turnamen_id') ?: $this->session->userdata('user_turnamen_id');
            $exp_detail = ($expired_reason === 'idle')
                ? 'Sesi berakhir otomatis (tidak ada aktivitas melebihi ' . round($idle_timeout / 60) . ' menit)'
                : 'Sesi berakhir otomatis (batas waktu login maksimal ' . round($max_lifetime / 3600, 1) . ' jam tercapai)';
            $this->Log_model->add(array(
                'turnamen_id' => $exp_tid ? (int)$exp_tid : null,
                'user_id'     => (int)$this->session->userdata('user_id') ?: null,
                'username'    => (string)$this->session->userdata('username'),
                'aksi'        => 'SESSION_EXPIRED',
                'tabel'       => 'users',
                'record_id'   => (int)$this->session->userdata('user_id') ?: null,
                'detail'      => $exp_detail,
                'ip_address'  => $this->input->ip_address(),
            ));
            $this->session->sess_destroy();

            if ($this->input->is_ajax_request()) {
                header('HTTP/1.1 401 Unauthorized');
                header('Content-Type: application/json; charset=utf-8');
                echo json_encode(array(
                    'ok'              => FALSE,
                    'session_expired' => TRUE,
                    'msg'             => 'Sesi login Anda telah berakhir. Silakan login ulang.',
                    'redirect'        => site_url('login?expired=' . $expired_reason),
                ));
                exit;
            }
            redirect('login?expired=' . $expired_reason);
        }

        // Perbarui waktu aktivitas terakhir
        $this->session->set_userdata('last_activity', $now);
        if ($login_at <= 0) {
            $this->session->set_userdata('login_at', $now);
        }

        $scoped_tid = $this->session->userdata('user_turnamen_id');
        $role = strtolower((string)$this->session->userdata('role'));
        $this->is_superadmin  = ($role === 'superadmin');
        $this->is_admin       = ($role === 'admin');
        $this->is_global_user = $this->is_superadmin || (!$this->is_admin && empty($scoped_tid));

        $this->current_user = (object) array(
            'id'           => (int)$this->session->userdata('user_id'),
            'username'     => $this->session->userdata('username'),
            'nama_lengkap' => $this->session->userdata('nama_lengkap'),
            'role'         => $role,
            'turnamen_id'  => $scoped_tid ? (int)$scoped_tid : null,
        );

        $this->load->model('Turnamen_model');
        $this->load->model('Log_model');

        if ($this->is_superadmin) {
            // Super Admin: akses penuh ke semua turnamen & seluruh fitur
            $this->all_turnamen = $this->Turnamen_model->get_all();
            foreach ($this->all_turnamen as $t) {
                $this->accessible_turnamen_ids[] = (int)$t->id;
            }
            $session_tid = (int)$this->session->userdata('active_turnamen_id');
            if ($session_tid > 0) {
                $this->active_turnamen = $this->Turnamen_model->get_by_id($session_tid);
            }
            if (!$this->active_turnamen) {
                $this->active_turnamen = $this->Turnamen_model->get_default();
                if ($this->active_turnamen) {
                    $this->session->set_userdata('active_turnamen_id', (int)$this->active_turnamen->id);
                }
            }
        } elseif ($this->is_admin) {
            // Admin: bisa melihat SEMUA daftar turnamen, tapi hanya boleh membuka turnamen yang dia buat sendiri
            $this->all_turnamen = $this->Turnamen_model->get_all();
            $firstOwned = null;
            foreach ($this->all_turnamen as $t) {
                if ($this->can_access_turnamen($t)) {
                    $this->accessible_turnamen_ids[] = (int)$t->id;
                    if ($firstOwned === null) {
                        $firstOwned = $t;
                    }
                }
            }
            $session_tid = (int)$this->session->userdata('active_turnamen_id');
            if ($session_tid > 0 && in_array($session_tid, $this->accessible_turnamen_ids, TRUE)) {
                $this->active_turnamen = $this->Turnamen_model->get_by_id($session_tid);
            }
            if (!$this->active_turnamen && $firstOwned) {
                $this->active_turnamen = $firstOwned;
                $this->session->set_userdata('active_turnamen_id', (int)$firstOwned->id);
            } elseif (!$this->active_turnamen) {
                $this->session->unset_userdata('active_turnamen_id');
            }
        } elseif ($this->is_global_user) {
            $this->all_turnamen = $this->Turnamen_model->get_all();
            foreach ($this->all_turnamen as $t) {
                $this->accessible_turnamen_ids[] = (int)$t->id;
            }
            $session_tid = (int)$this->session->userdata('active_turnamen_id');
            if ($session_tid > 0) {
                $this->active_turnamen = $this->Turnamen_model->get_by_id($session_tid);
            }
            if (!$this->active_turnamen) {
                $this->active_turnamen = $this->Turnamen_model->get_default();
                if ($this->active_turnamen) {
                    $this->session->set_userdata('active_turnamen_id', (int)$this->active_turnamen->id);
                }
            }
        } else {
            // User khusus 1 event: dikunci hanya ke event miliknya
            $this->active_turnamen = $this->Turnamen_model->get_by_id($scoped_tid);
            $this->all_turnamen    = $this->active_turnamen ? array($this->active_turnamen) : array();
            if ($this->active_turnamen) {
                $this->accessible_turnamen_ids[] = (int)$this->active_turnamen->id;
            }
            $this->session->set_userdata('active_turnamen_id', (int)$scoped_tid);
        }

        $this->turnamen_id = $this->active_turnamen ? (int)$this->active_turnamen->id : 0;
        $this->is_turnamen_locked = ($this->active_turnamen && !empty($this->active_turnamen->is_locked));

        // Jika Admin belum punya turnamen sendiri, arahkan ke halaman Turnamen untuk membuat turnamen baru
        $currentCtrl = strtolower((string)$this->router->fetch_class());
        if ($this->is_admin && $this->turnamen_id === 0 && !in_array($currentCtrl, array('turnamen', 'auth'), TRUE)) {
            $this->session->set_flashdata('error', 'Anda belum memiliki turnamen. Buat turnamen baru terlebih dahulu untuk mulai mengelola jadwal & peserta.');
            redirect('turnamen');
        }

        if ($this->is_turnamen_locked) {
            $this->enforce_turnamen_lock_guard();
        }
    }

    protected function can_access_turnamen($turnamen)
    {
        if (!$turnamen) {
            return FALSE;
        }
        if ($this->is_superadmin) {
            return TRUE;
        }
        if ($this->is_admin) {
            if (!empty($turnamen->created_by) && (int)$turnamen->created_by === (int)$this->current_user->id) {
                return TRUE;
            }
            if (!empty($this->current_user->turnamen_id) && (int)$turnamen->id === (int)$this->current_user->turnamen_id) {
                return TRUE;
            }
            return FALSE;
        }
        if ($this->is_global_user) {
            return TRUE;
        }
        return !empty($this->current_user->turnamen_id) && (int)$turnamen->id === (int)$this->current_user->turnamen_id;
    }

    protected function enforce_turnamen_lock_guard()
    {
        $ctrl   = strtolower((string)$this->router->fetch_class());
        $method = strtolower((string)$this->router->fetch_method());

        $blocked = array(
            'pool'       => array('save'),
            'lotting'    => array('generate', 'reset'),
            'jadwal'     => array(
                'lotting', 'reset_lotting', 'apply_scheme', 'generate', 'reset',
                'save_distribution', 'apply_recommendation', 'set_gelanggang_count',
                'save_rumpun', 'reorder', 'toggle_lock',
            ),
            'peserta'    => array('save', 'delete', 'clear_all', 'import_csv'),
            'kategori'   => array('save', 'delete'),
            'kontingen'  => array('save', 'delete', 'save_atlet'),
            'gelanggang' => array('save', 'quick_create', 'delete'),
        );

        if (!isset($blocked[$ctrl]) || !in_array($method, $blocked[$ctrl], TRUE)) {
            return;
        }

        $this->log_aksi('LOCKED_ACTION_BLOCKED', 'turnamen', $this->turnamen_id, 'Aksi diblokir karena turnamen terkunci: ' . $ctrl . '/' . $method);
        $msg = 'Turnamen ini sedang TERKUNCI! Buka kunci terlebih dahulu menggunakan password login (klik tombol Terkunci di pojok kanan atas) sebelum melakukan perubahan.';

        if ($this->input->is_ajax_request() || ($ctrl === 'jadwal' && $method === 'reorder')) {
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode(array('ok' => FALSE, 'msg' => $msg));
            exit;
        }

        $this->session->set_flashdata('error', $msg);
        $ref = (string)$this->input->server('HTTP_REFERER');
        if ($ref !== '' && strpos($ref, base_url()) === 0) {
            redirect($ref);
        }
        redirect($ctrl);
    }

    protected function render($view, $data = array())
    {
        $data['current_user']            = $this->current_user;
        $data['active_turnamen']         = $this->active_turnamen;
        $data['turnamen_id']             = $this->turnamen_id;
        $data['all_turnamen']            = $this->all_turnamen;
        $data['accessible_turnamen_ids'] = $this->accessible_turnamen_ids;
        $data['is_global_user']          = $this->is_global_user;
        $data['is_superadmin']           = $this->is_superadmin;
        $data['is_admin']                = $this->is_admin;
        $data['is_turnamen_locked']      = $this->is_turnamen_locked;
        $data['sidebar_jadwal_nav'] = $this->build_sidebar_jadwal_nav();
        if (!isset($data['page_title'])) {
            $data['page_title'] = 'Dashboard';
        }

        $this->load->view('layouts/admin_header', $data);
        $this->load->view('layouts/admin_sidebar', $data);
        $this->load->view('layouts/admin_topbar', $data);
        $this->load->view($view, $data);
        $this->load->view('layouts/admin_footer', $data);
    }

    protected function build_sidebar_jadwal_nav()
    {
        $nav = array(
            'TANDING' => array('PRESTASI' => array(), 'PEMULA' => array()),
            'SENI'    => array('PRESTASI' => array(), 'PEMULA' => array()),
        );
        if (!$this->turnamen_id || !$this->db->table_exists('ps_kategori')) {
            return $nav;
        }
        $hasPartaiTbl = $this->db->table_exists('ps_partai');
        if ($hasPartaiTbl) {
            $rows = $this->db
                ->select('k.jenis, k.sub_kategori, k.jenjang, COUNT(pt.id) AS total_partai')
                ->from('ps_kategori k')
                ->join('ps_partai pt', 'pt.kategori_id = k.id AND pt.turnamen_id = k.turnamen_id', 'left')
                ->where('k.turnamen_id', (int)$this->turnamen_id)
                ->group_by(array('k.jenis', 'k.sub_kategori', 'k.jenjang'))
                ->order_by('k.jenjang', 'ASC')
                ->get()
                ->result();
        } else {
            $rows = $this->db
                ->select('jenis, sub_kategori, jenjang, 0 AS total_partai', FALSE)
                ->from('ps_kategori')
                ->where('turnamen_id', (int)$this->turnamen_id)
                ->group_by(array('jenis', 'sub_kategori', 'jenjang'))
                ->order_by('jenjang', 'ASC')
                ->get()
                ->result();
        }

        foreach ($rows as $r) {
            $jenj = trim((string)$r->jenjang);
            if ($jenj === '') continue;
            $katKey = ($r->jenis === 'SENI') ? 'SENI' : 'TANDING';
            $isPrestasi = ($r->jenis === 'TANDING_PRESTASI') || (strtoupper((string)$r->sub_kategori) === 'PRESTASI');
            $lvlKey = $isPrestasi ? 'PRESTASI' : 'PEMULA';

            if (!isset($nav[$katKey][$lvlKey][$jenj])) {
                $nav[$katKey][$lvlKey][$jenj] = 0;
            }
            $nav[$katKey][$lvlKey][$jenj] += (int)$r->total_partai;
        }
        foreach ($nav as $k => $lvls) {
            foreach ($lvls as $l => $jMap) {
                ksort($nav[$k][$l]);
            }
        }
        return $nav;
    }

    protected function verify_reset_code($code)
    {
        $code = (string)$code;
        if ($code === '' || empty($this->current_user->id)) {
            return FALSE;
        }
        $this->load->model('User_model');
        $user = $this->User_model->get_by_id($this->current_user->id);
        if (!$user || (int)$user->is_active !== 1) {
            return FALSE;
        }
        return password_verify($code, $user->password);
    }

    protected function log_aksi($aksi, $tabel = '', $record_id = null, $detail = '')
    {
        $this->Log_model->add(array(
            'turnamen_id' => $this->turnamen_id ?: null,
            'user_id'     => $this->current_user->id,
            'username'    => $this->current_user->username,
            'aksi'        => $aksi,
            'tabel'       => $tabel,
            'record_id'   => $record_id,
            'detail'      => $detail,
            'ip_address'  => $this->input->ip_address(),
        ));
    }
}
