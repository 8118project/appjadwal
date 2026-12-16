<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Log_aksi extends Admin_Controller
{
    public function index()
    {
        $filters = array(
            'username' => trim((string)$this->input->get('username', TRUE)),
            'aksi'     => trim((string)$this->input->get('aksi', TRUE)),
            'dari'     => trim((string)$this->input->get('dari', TRUE)),
            'hingga'   => trim((string)$this->input->get('hingga', TRUE)),
        );
        $data['page_title'] = 'Log Aksi Event';
        $data['filters']    = $filters;
        // Log Aksi terisolasi per event aktif
        $data['rows']       = $this->Log_model->get_recent($this->turnamen_id, 200, $filters);
        $this->render('admin/log_aksi', $data);
    }
}
