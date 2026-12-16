<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Turnamen extends Admin_Controller
{
    public function index()
    {
        $stats = array();
        if (!empty($this->all_turnamen)) {
            foreach ($this->all_turnamen as $t) {
                $stats[(int)$t->id] = array('kontingen' => 0, 'peserta' => 0, 'partai' => 0);
            }
            $tables = array(
                'kontingen' => 'ps_kontingen',
                'peserta'   => 'ps_peserta',
                'partai'    => 'ps_partai',
            );
            foreach ($tables as $key => $tbl) {
                if ($this->db->table_exists($tbl)) {
                    $rows = $this->db
                        ->select('turnamen_id, COUNT(id) AS cnt')
                        ->from($tbl)
                        ->group_by('turnamen_id')
                        ->get()
                        ->result();
                    foreach ($rows as $r) {
                        $tid = (int)$r->turnamen_id;
                        if (isset($stats[$tid])) {
                            $stats[$tid][$key] = (int)$r->cnt;
                        }
                    }
                }
            }
        }

        $data['page_title']     = 'Identitas & Pengaturan Event';
        $data['turnamen_stats'] = $stats;
        $this->render('admin/turnamen', $data);
    }

    public function save()
    {
        $id = (int)$this->input->post('id');

        // Validasi izin buat/edit turnamen
        if ($id === 0) {
            if (!$this->is_superadmin && !$this->is_admin && !$this->is_global_user) {
                $this->session->set_flashdata('error', 'Anda tidak memiliki izin membuat turnamen baru.');
                redirect('turnamen');
            }
        } else {
            $targetRow = $this->Turnamen_model->get_by_id($id);
            if (!$targetRow || !$this->can_access_turnamen($targetRow)) {
                $this->session->set_flashdata('error', 'Akses ditolak: Anda hanya dapat mengubah turnamen yang Anda buat sendiri.');
                redirect('turnamen');
            }
        }

        $kopTplRaw = trim((string)$this->input->post('kop_template', TRUE));
        $kopCatalog = function_exists('kop_templates_catalog') ? kop_templates_catalog() : array();
        $kopTpl = ($kopTplRaw !== '' && isset($kopCatalog[$kopTplRaw])) ? $kopTplRaw : 'classic_ipsi';

        $payload = array(
            'nama'                => trim((string)$this->input->post('nama', TRUE)),
            'nama_baris_2'        => trim((string)$this->input->post('nama_baris_2', TRUE)),
            'tahun'               => (int)$this->input->post('tahun') ?: date('Y'),
            'tempat'              => trim((string)$this->input->post('tempat', TRUE)),
            'tanggal_mulai'       => $this->input->post('tanggal_mulai', TRUE) ?: null,
            'tanggal_selesai'     => $this->input->post('tanggal_selesai', TRUE) ?: null,
            'technical_delegate'  => trim((string)$this->input->post('technical_delegate', TRUE)),
            'ketua_panitia'       => trim((string)$this->input->post('ketua_panitia', TRUE)),
            'wa_panitia'          => trim((string)$this->input->post('wa_panitia', TRUE)),
            'pendaftaran_terbuka' => $this->input->post('pendaftaran_terbuka') ? 1 : 0,
            'kop_template'        => $kopTpl,
        );

        if ($payload['nama'] === '') {
            $this->session->set_flashdata('error', 'Nama turnamen wajib diisi.');
            redirect('turnamen');
        }

        // Proses upload custom 1-3 logo turnamen
        $existing = ($id > 0) ? $this->Turnamen_model->get_by_id($id) : null;
        $uploadDir = FCPATH . 'assets/uploads/logos/';
        if (!is_dir($uploadDir)) {
            @mkdir($uploadDir, 0777, TRUE);
        }
        $allowedExt = array('png', 'jpg', 'jpeg', 'webp', 'gif');
        $uploadErrors = array();

        for ($slot = 1; $slot <= 3; $slot++) {
            $field = 'logo_' . $slot;
            if (!empty($_FILES[$field]['name']) && isset($_FILES[$field]['error']) && (int)$_FILES[$field]['error'] === UPLOAD_ERR_OK) {
                $tmpPath = $_FILES[$field]['tmp_name'];
                $ext = strtolower(pathinfo($_FILES[$field]['name'], PATHINFO_EXTENSION));
                $size = (int)$_FILES[$field]['size'];

                if (!in_array($ext, $allowedExt, TRUE)) {
                    $uploadErrors[] = "Logo {$slot}: format harus PNG/JPG/WEBP/GIF.";
                    continue;
                }
                if ($size > 3 * 1024 * 1024) {
                    $uploadErrors[] = "Logo {$slot}: ukuran maksimal 3 MB.";
                    continue;
                }

                $newName = 'event_' . ($id > 0 ? $id : 'new') . '_logo' . $slot . '_' . time() . '.' . $ext;
                $destPath = $uploadDir . $newName;
                if (@move_uploaded_file($tmpPath, $destPath)) {
                    $payload[$field] = 'assets/uploads/logos/' . $newName;
                    // Hapus file lama jika ada
                    if ($existing && !empty($existing->$field)) {
                        $oldFile = FCPATH . ltrim($existing->$field, '/');
                        if (is_file($oldFile)) {
                            @unlink($oldFile);
                        }
                    }
                } else {
                    $uploadErrors[] = "Logo {$slot}: gagal menyimpan file ke server.";
                }
            }
        }

        if ($id > 0) {
            $this->Turnamen_model->update($id, $payload);
            $this->log_aksi('UPDATE', 'turnamen', $id, 'Perbarui identitas event: ' . $payload['nama']);
            if (!empty($uploadErrors)) {
                $this->session->set_flashdata('error', 'Identitas tersimpan, namun ada kendala logo: ' . implode(' ', $uploadErrors));
            } else {
                $this->session->set_flashdata('success', 'Identitas & logo event berhasil diperbarui.');
            }
        } else {
            $payload['created_by'] = (int)$this->current_user->id;
            $new_id = $this->Turnamen_model->create($payload);
            $this->session->set_userdata('active_turnamen_id', $new_id);
            $this->turnamen_id = $new_id;
            $this->log_aksi('CREATE', 'turnamen', $new_id, 'Buat event baru: ' . $payload['nama']);
            $this->session->set_flashdata('success', 'Event baru berhasil dibuat dan langsung diaktifkan.');
        }
        redirect('turnamen');
    }

    public function delete_logo($id, $slot)
    {
        $id = (int)$id;
        $slot = (int)$slot;
        if ($slot < 1 || $slot > 3) {
            redirect('turnamen');
        }
        $row = $this->Turnamen_model->get_by_id($id);
        if (!$row || !$this->can_access_turnamen($row)) {
            $this->session->set_flashdata('error', 'Anda tidak memiliki izin mengubah event lain.');
            redirect('turnamen');
        }
        $field = 'logo_' . $slot;
        if ($row && !empty($row->$field)) {
            $oldFile = FCPATH . ltrim($row->$field, '/');
            if (is_file($oldFile)) {
                @unlink($oldFile);
            }
            $this->Turnamen_model->update($id, array($field => null));
            $this->log_aksi('DELETE_LOGO', 'turnamen', $id, 'Hapus Logo ' . $slot . ' event: ' . $row->nama);
            $this->session->set_flashdata('success', 'Logo ' . $slot . ' berhasil dihapus.');
        }
        redirect('turnamen');
    }

    public function switch_to($id)
    {
        $row = $this->Turnamen_model->get_by_id($id);
        if (!$row) {
            redirect('turnamen');
        }
        if (!$this->can_access_turnamen($row)) {
            $this->session->set_flashdata('error', 'Akses ditolak: Anda hanya dapat membuka turnamen yang Anda buat sendiri.');
            redirect('turnamen');
        }
        $this->session->set_userdata('active_turnamen_id', (int)$id);
        $this->session->set_flashdata('success', 'Beralih ke event: ' . $row->nama);
        redirect('turnamen');
    }

    public function set_default($id)
    {
        if (!$this->is_superadmin) {
            $this->session->set_flashdata('error', 'Hanya Superadmin yang dapat mengubah default sistem.');
            redirect('turnamen');
        }
        $row = $this->Turnamen_model->get_by_id($id);
        if ($row) {
            $this->Turnamen_model->set_default($id);
            $this->session->set_userdata('active_turnamen_id', (int)$id);
            $this->log_aksi('SET_DEFAULT', 'turnamen', $id, 'Set default event: ' . $row->nama);
            $this->session->set_flashdata('success', 'Event default sistem diperbarui.');
        }
        redirect('turnamen');
    }

    public function toggle_lock()
    {
        $ref = (string)$this->input->server('HTTP_REFERER');
        $fallback = ($ref !== '' && strpos($ref, base_url()) === 0) ? $ref : site_url('dashboard');

        if ($this->input->method() !== 'post' || !$this->turnamen_id) {
            $this->session->set_flashdata('error', 'Akses tidak valid. Gunakan tombol Kunci / Buka Kunci di atas.');
            redirect($fallback);
        }

        $resetCode = (string)$this->input->post('reset_code');
        if (!$this->verify_reset_code($resetCode)) {
            $this->log_aksi('TOGGLE_LOCK_DENIED', 'turnamen', $this->turnamen_id, 'Gagal ubah status kunci turnamen: password akun salah');
            $this->session->set_flashdata('error', 'Password akun salah! Status kunci turnamen tidak diubah.');
            redirect($fallback);
        }

        $currentlyLocked = !empty($this->active_turnamen->is_locked);
        $newState = $currentlyLocked ? 0 : 1;
        $this->Turnamen_model->set_locked($this->turnamen_id, $newState);

        if ($newState) {
            $this->log_aksi('LOCK_TURNAMEN', 'turnamen', $this->turnamen_id, 'Mengunci jadwal & data turnamen: ' . $this->active_turnamen->nama);
            $this->session->set_flashdata('success', 'Turnamen "' . $this->active_turnamen->nama . '" berhasil DIKUNCI. Semua aksi ubah/reset undian, pool, jadwal & peserta kini diblokir.');
        } else {
            $this->log_aksi('UNLOCK_TURNAMEN', 'turnamen', $this->turnamen_id, 'Membuka kunci jadwal & data turnamen: ' . $this->active_turnamen->nama);
            $this->session->set_flashdata('success', 'Kunci turnamen "' . $this->active_turnamen->nama . '" berhasil DIBUKA. Anda dapat mengubah data & jadwal kembali.');
        }

        redirect($fallback);
    }

    public function delete($id)
    {
        $row = $this->Turnamen_model->get_by_id($id);
        if (!$row || !$this->can_access_turnamen($row) || (!$this->is_superadmin && !$this->is_admin)) {
            $this->session->set_flashdata('error', 'Akses ditolak: Anda hanya dapat menghapus turnamen yang Anda buat sendiri.');
            redirect('turnamen');
        }
        if ($this->input->method() !== 'post') {
            $this->session->set_flashdata('error', 'Akses tidak valid. Masukkan password akun Anda untuk menghapus event.');
            redirect('turnamen');
        }
        $resetCode = (string)$this->input->post('reset_code');
        if (!$this->verify_reset_code($resetCode)) {
            $this->log_aksi('DELETE_TURNAMEN_DENIED', 'turnamen', (int)$id, 'Gagal hapus event: password akun tidak sesuai');
            $this->session->set_flashdata('error', 'Password akun salah! Penghapusan event dibatalkan.');
            redirect('turnamen');
        }
        if ($this->is_superadmin && count($this->all_turnamen) <= 1) {
            $this->session->set_flashdata('error', 'Minimal harus ada 1 event di sistem.');
            redirect('turnamen');
        }
        if ($row) {
            if (!empty($row->is_locked)) {
                $this->session->set_flashdata('error', 'Event "' . $row->nama . '" sedang TERKUNCI. Buka kunci terlebih dahulu sebelum menghapus event.');
                redirect('turnamen');
            }
            $this->Turnamen_model->delete($id);
            if ((int)$id === $this->turnamen_id) {
                $this->session->unset_userdata('active_turnamen_id');
            }
            $this->log_aksi('DELETE', 'turnamen', $id, 'Hapus event beserta seluruh datanya: ' . $row->nama);
            $this->session->set_flashdata('success', 'Event berhasil dihapus.');
        }
        redirect('turnamen');
    }
}
