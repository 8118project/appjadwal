<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Turnamen_model extends CI_Model
{
    private static $logo_cols_checked = FALSE;

    public function __construct()
    {
        parent::__construct();
        $this->ensure_logo_columns();
    }

    public function ensure_logo_columns()
    {
        if (self::$logo_cols_checked) {
            return;
        }
        self::$logo_cols_checked = TRUE;
        foreach (array('logo_1', 'logo_2', 'logo_3') as $col) {
            $exists = $this->db->query("SHOW COLUMNS FROM `turnamen` LIKE '" . $col . "'")->row();
            if (!$exists) {
                @$this->db->query("ALTER TABLE `turnamen` ADD COLUMN `" . $col . "` VARCHAR(255) DEFAULT NULL");
            }
        }
        $lockExists = $this->db->query("SHOW COLUMNS FROM `turnamen` LIKE 'is_locked'")->row();
        if (!$lockExists) {
            @$this->db->query("ALTER TABLE `turnamen` ADD COLUMN `is_locked` TINYINT(1) NOT NULL DEFAULT 0");
        }
        $baris2Exists = $this->db->query("SHOW COLUMNS FROM `turnamen` LIKE 'nama_baris_2'")->row();
        if (!$baris2Exists) {
            @$this->db->query("ALTER TABLE `turnamen` ADD COLUMN `nama_baris_2` VARCHAR(180) DEFAULT NULL AFTER `nama`");
        }
        $kopTplExists = $this->db->query("SHOW COLUMNS FROM `turnamen` LIKE 'kop_template'")->row();
        if (!$kopTplExists) {
            @$this->db->query("ALTER TABLE `turnamen` ADD COLUMN `kop_template` VARCHAR(40) NOT NULL DEFAULT 'classic_ipsi'");
        }
        $createdByExists = $this->db->query("SHOW COLUMNS FROM `turnamen` LIKE 'created_by'")->row();
        if (!$createdByExists) {
            @$this->db->query("ALTER TABLE `turnamen` ADD COLUMN `created_by` INT(10) UNSIGNED DEFAULT NULL");
        }
    }

    public function get_all()
    {
        return $this->db->select('turnamen.*, u.nama_lengkap AS creator_name, u.username AS creator_username')
            ->from('turnamen')
            ->join('users u', 'u.id = turnamen.created_by', 'left')
            ->order_by('turnamen.is_active', 'DESC')
            ->order_by('turnamen.tahun', 'DESC')
            ->order_by('turnamen.id', 'DESC')
            ->get()->result();
    }

    public function get_by_id($id)
    {
        return $this->db->get_where('turnamen', array('id' => (int)$id))->row();
    }

    public function get_default()
    {
        $row = $this->db->get_where('turnamen', array('is_active' => 1))->row();
        if (!$row) {
            $row = $this->db->order_by('id', 'ASC')->get('turnamen', 1)->row();
        }
        return $row;
    }

    public function create($data)
    {
        $this->db->insert('turnamen', $data);
        return $this->db->insert_id();
    }

    public function update($id, $data)
    {
        return $this->db->where('id', (int)$id)->update('turnamen', $data);
    }

    public function set_default($id)
    {
        $this->db->update('turnamen', array('is_active' => 0));
        return $this->db->where('id', (int)$id)->update('turnamen', array('is_active' => 1));
    }

    public function set_locked($id, $locked)
    {
        return $this->db->where('id', (int)$id)->update('turnamen', array('is_locked' => $locked ? 1 : 0));
    }

    public function delete($id)
    {
        return $this->db->where('id', (int)$id)->delete('turnamen');
    }
}
