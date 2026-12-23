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
        $this->db->select('l.*, t.nama AS turnamen_nama');
        $this->db->from('log_aksi l');
        $this->db->join('turnamen t', 't.id = l.turnamen_id', 'left');

        if (!empty($filters['user_id'])) {
            $this->db->where('l.user_id', (int)$filters['user_id']);
        }

        if (isset($filters['event']) && $filters['event'] === 'global') {
            $this->db->where('l.turnamen_id IS NULL', null, FALSE);
        } elseif ($turnamen_id !== null && $turnamen_id !== '' && $turnamen_id !== 'all') {
            if (!empty($filters['strict_turnamen'])) {
                $this->db->where('l.turnamen_id', (int)$turnamen_id);
            } else {
                $this->db->group_start();
                $this->db->where('l.turnamen_id', (int)$turnamen_id);
                $this->db->or_where('l.turnamen_id IS NULL', null, FALSE);
                $this->db->group_end();
            }
        }

        if (!empty($filters['username'])) {
            $this->db->like('l.username', $filters['username']);
        }
        if (!empty($filters['aksi'])) {
            $this->db->like('l.aksi', $filters['aksi']);
        }
        if (!empty($filters['dari'])) {
            $this->db->where('DATE(l.created_at) >=', $filters['dari']);
        }
        if (!empty($filters['hingga'])) {
            $this->db->where('DATE(l.created_at) <=', $filters['hingga']);
        }

        $this->db->order_by('l.id', 'DESC');
        $this->db->limit((int)$limit);
        return $this->db->get()->result();
    }
}
