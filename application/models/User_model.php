<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class User_model extends CI_Model
{
    private static $role_enum_checked = FALSE;

    public function __construct()
    {
        parent::__construct();
        $this->ensure_role_enum();
    }

    public function ensure_role_enum()
    {
        if (self::$role_enum_checked) {
            return;
        }
        self::$role_enum_checked = TRUE;
        $col = $this->db->query("SHOW COLUMNS FROM `users` LIKE 'role'")->row();
        if ($col && isset($col->Type) && strpos($col->Type, "'admin'") === FALSE) {
            @$this->db->query("ALTER TABLE `users` MODIFY COLUMN `role` ENUM('superadmin','admin','operator','operator_skor','viewer') NOT NULL DEFAULT 'operator'");
        }
    }

    public function get_by_username($username)
    {
        return $this->db->get_where('users', array('username' => $username))->row();
    }

    public function get_all($turnamen_id = null)
    {
        $this->db->select('u.*, t.nama AS turnamen_nama');
        $this->db->from('users u');
        $this->db->join('turnamen t', 't.id = u.turnamen_id', 'left');
        if ($turnamen_id !== null) {
            $this->db->where('u.turnamen_id', (int)$turnamen_id);
        }
        $this->db->order_by('u.id', 'ASC');
        return $this->db->get()->result();
    }

    public function get_by_id($id)
    {
        return $this->db->get_where('users', array('id' => (int)$id))->row();
    }

    public function create($data)
    {
        $this->db->insert('users', $data);
        return $this->db->insert_id();
    }

    public function update($id, $data)
    {
        return $this->db->where('id', (int)$id)->update('users', $data);
    }

    public function delete($id)
    {
        return $this->db->where('id', (int)$id)->delete('users');
    }

    public function touch_login($id, $ip)
    {
        $this->db->where('id', (int)$id)->update('users', array(
            'last_login' => date('Y-m-d H:i:s'),
            'last_ip'    => $ip,
        ));
    }
}
