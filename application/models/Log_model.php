<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Log_model extends CI_Model
{
    public function add($data)
    {
        return $this->db->insert('log_aksi', $data);
    }

    public function get_recent($turnamen_id = null, $limit = 200, $filters = array())
    {
        if ($turnamen_id !== null) {
            $this->db->group_start();
            $this->db->where('turnamen_id', (int)$turnamen_id);
            $this->db->or_where('turnamen_id IS NULL', null, FALSE);
            $this->db->group_end();
        }
        if (!empty($filters['username'])) {
            $this->db->like('username', $filters['username']);
        }
        if (!empty($filters['aksi'])) {
            $this->db->like('aksi', $filters['aksi']);
        }
        if (!empty($filters['dari'])) {
            $this->db->where('DATE(created_at) >=', $filters['dari']);
        }
        if (!empty($filters['hingga'])) {
            $this->db->where('DATE(created_at) <=', $filters['hingga']);
        }
        $this->db->order_by('id', 'DESC');
        return $this->db->get('log_aksi', (int)$limit)->result();
    }
}
