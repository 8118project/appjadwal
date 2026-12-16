<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Dashboard extends Admin_Controller
{
    public function __construct()
    {
        parent::__construct();
        $this->load->model('Jadwal_model');
    }

    public function index()
    {
        $data['page_title']    = 'Dashboard';
        $data['summary']       = $this->Jadwal_model->get_dashboard_summary($this->turnamen_id);
        $data['top_kontingen'] = $this->Jadwal_model->get_top_kontingen($this->turnamen_id, 8);
        $data['gel_load']      = $this->Jadwal_model->get_gelanggang_load($this->turnamen_id);
        $this->render('admin/dashboard', $data);
    }

    public function export_report()
    {
        $report = $this->Jadwal_model->get_tournament_report_data($this->turnamen_id);
        $data['active_turnamen'] = $this->active_turnamen;
        $data['report']          = $report;
        $this->load->view('admin/dashboard_report', $data);
    }
}
