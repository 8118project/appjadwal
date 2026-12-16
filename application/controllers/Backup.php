<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Backup extends Admin_Controller
{
    public function __construct()
    {
        parent::__construct();
        if (!$this->is_superadmin) {
            $this->session->set_flashdata('error', 'Akses ditolak: Hanya Superadmin yang dapat mengakses Backup Database.');
            redirect('dashboard');
        }
    }

    private function get_backup_dir()
    {
        $dir = rtrim(str_replace('\\', '/', FCPATH), '/') . '/backups';
        if (!is_dir($dir)) {
            @mkdir($dir, 0755, TRUE);
        }
        $htaccess = $dir . '/.htaccess';
        if (!is_file($htaccess)) {
            @file_put_contents($htaccess, "Order Deny,Allow\nDeny from all\n<IfModule mod_authz_core.c>\nRequire all denied\n</IfModule>\n");
        }
        $idxFile = $dir . '/index.html';
        if (!is_file($idxFile)) {
            @file_put_contents($idxFile, '');
        }
        return $dir;
    }

    private function get_saved_backups()
    {
        $dir = $this->get_backup_dir();
        $files = array();
        if (!is_dir($dir)) return $files;
        foreach (scandir($dir) as $f) {
            if ($f === '.' || $f === '..' || $f === '.htaccess' || $f === 'index.html') continue;
            $ext = strtolower(pathinfo($f, PATHINFO_EXTENSION));
            if (!in_array($ext, array('sql', 'zip'), TRUE)) continue;
            $full = $dir . '/' . $f;
            if (!is_file($full)) continue;
            $files[] = array(
                'name'       => $f,
                'ext'        => strtoupper($ext),
                'size_bytes' => (int)filesize($full),
                'mtime'      => (int)filemtime($full),
            );
        }
        usort($files, function($a, $b) {
            return $b['mtime'] <=> $a['mtime'];
        });
        return $files;
    }

    public function index()
    {
        $tables = $this->get_table_stats();
        $totalRows = 0;
        $totalBytes = 0;
        foreach ($tables as $t) {
            $totalRows  += (int)$t['rows'];
            $totalBytes += (int)$t['size_bytes'];
        }

        $data['page_title']    = 'Backup Database';
        $data['db_name']       = $this->db->database;
        $data['tables']        = $tables;
        $data['total_rows']    = $totalRows;
        $data['total_bytes']   = $totalBytes;
        $data['backup_dir']    = $this->get_backup_dir();
        $data['saved_backups'] = $this->get_saved_backups();
        $this->render('admin/backup', $data);
    }

    private function get_table_stats()
    {
        $statusRows = $this->db->query('SHOW TABLE STATUS')->result_array();
        $tables = array();
        foreach ($statusRows as $row) {
            $name = isset($row['Name']) ? $row['Name'] : '';
            if ($name === '') continue;
            // Exact row count for InnoDB accuracy
            $cnt = (int)$this->db->count_all($name);
            $sizeBytes = (int)(isset($row['Data_length']) ? $row['Data_length'] : 0)
                       + (int)(isset($row['Index_length']) ? $row['Index_length'] : 0);
            $tables[] = array(
                'name'       => $name,
                'engine'     => isset($row['Engine']) ? $row['Engine'] : '-',
                'rows'       => $cnt,
                'size_bytes' => $sizeBytes,
                'updated_at' => isset($row['Update_time']) ? $row['Update_time'] : null,
            );
        }
        return $tables;
    }

    public function download()
    {
        @set_time_limit(300);
        @ini_set('memory_limit', '512M');

        $format = strtolower(trim((string)$this->input->post('format')));
        if (!in_array($format, array('sql', 'zip'), TRUE)) {
            $format = strtolower(trim((string)$this->input->get('format')));
        }
        if (!in_array($format, array('sql', 'zip'), TRUE)) {
            $format = 'sql';
        }

        $allTables = $this->db->list_tables();
        $selected = $this->input->post('tables');
        if (is_array($selected) && !empty($selected)) {
            $targetTables = array();
            foreach ($selected as $tbl) {
                if (in_array($tbl, $allTables, TRUE)) {
                    $targetTables[] = $tbl;
                }
            }
        } else {
            $targetTables = $allTables;
        }

        if (empty($targetTables)) {
            $this->session->set_flashdata('error', 'Pilih minimal 1 tabel untuk di-backup.');
            redirect('backup');
        }

        $sql = $this->build_sql_dump($targetTables);
        $dbSlug = preg_replace('/[^a-zA-Z0-9_-]+/', '_', (string)$this->db->database);
        $baseName = 'backup_' . $dbSlug . '_' . date('Ymd_His');
        $saveOnly = ($this->input->post('save_only') === '1' || $this->input->get('save_only') === '1');
        $backupDir = $this->get_backup_dir();

        if ($format === 'zip' && class_exists('ZipArchive')) {
            $fileName = $baseName . '.zip';
            $destPath = $backupDir . '/' . $fileName;
            $zip = new ZipArchive();
            if ($zip->open($destPath, ZipArchive::CREATE | ZipArchive::OVERWRITE) === TRUE) {
                $zip->addFromString($baseName . '.sql', $sql);
                $zip->close();
                $this->log_aksi('BACKUP_DATABASE', '', null, 'Backup database (' . strtoupper($format) . ', ' . count($targetTables) . ' tabel) tersimpan: ' . $fileName);

                if ($saveOnly) {
                    $this->session->set_flashdata('success', 'Backup database berhasil disimpan otomatis ke folder aplikasi: backups/' . $fileName);
                    redirect('backup');
                }

                if (ob_get_level()) {
                    ob_end_clean();
                }
                $binary = file_get_contents($destPath);
                header('Content-Type: application/zip');
                header('Content-Disposition: attachment; filename="' . $fileName . '"');
                header('Content-Length: ' . strlen($binary));
                header('Cache-Control: max-age=0');
                echo $binary;
                exit;
            }
        }

        $fileName = $baseName . '.sql';
        $destPath = $backupDir . '/' . $fileName;
        @file_put_contents($destPath, $sql);
        $this->log_aksi('BACKUP_DATABASE', '', null, 'Backup database (SQL, ' . count($targetTables) . ' tabel) tersimpan: ' . $fileName);

        if ($saveOnly) {
            $this->session->set_flashdata('success', 'Backup database berhasil disimpan otomatis ke folder aplikasi: backups/' . $fileName);
            redirect('backup');
        }

        if (ob_get_level()) {
            ob_end_clean();
        }
        header('Content-Type: application/sql; charset=utf-8');
        header('Content-Disposition: attachment; filename="' . $fileName . '"');
        header('Content-Length: ' . strlen($sql));
        header('Cache-Control: max-age=0');
        echo $sql;
        exit;
    }

    public function download_file($filename = '')
    {
        $safe = basename((string)$filename);
        $path = $this->get_backup_dir() . '/' . $safe;
        if ($safe === '' || !is_file($path)) {
            $this->session->set_flashdata('error', 'File backup tidak ditemukan.');
            redirect('backup');
        }
        $ext = strtolower(pathinfo($safe, PATHINFO_EXTENSION));
        $mime = ($ext === 'zip') ? 'application/zip' : 'application/sql; charset=utf-8';
        if (ob_get_level()) {
            ob_end_clean();
        }
        header('Content-Type: ' . $mime);
        header('Content-Disposition: attachment; filename="' . $safe . '"');
        header('Content-Length: ' . filesize($path));
        header('Cache-Control: max-age=0');
        readfile($path);
        exit;
    }

    public function delete_file($filename = '')
    {
        $safe = basename((string)$filename);
        $path = $this->get_backup_dir() . '/' . $safe;
        if ($safe !== '' && is_file($path)) {
            @unlink($path);
            $this->log_aksi('DELETE_BACKUP', '', null, 'Hapus file backup lokal: ' . $safe);
            $this->session->set_flashdata('success', 'File backup "' . $safe . '" berhasil dihapus.');
        } else {
            $this->session->set_flashdata('error', 'File backup tidak ditemukan.');
        }
        redirect('backup');
    }

    private function build_sql_dump($tables)
    {
        $lines = array();
        $lines[] = '-- ============================================================';
        $lines[] = '-- Backup Database: ' . $this->db->database;
        $lines[] = '-- Tanggal        : ' . date('Y-m-d H:i:s');
        $lines[] = '-- Oleh           : ' . ($this->current_user ? $this->current_user->username : 'admin');
        $lines[] = '-- ============================================================';
        $lines[] = '';
        $lines[] = 'SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";';
        $lines[] = 'SET FOREIGN_KEY_CHECKS = 0;';
        $lines[] = 'SET NAMES utf8mb4;';
        $lines[] = '';

        foreach ($tables as $table) {
            $qTable = '`' . str_replace('`', '``', $table) . '`';
            $createRow = $this->db->query('SHOW CREATE TABLE ' . $qTable)->row_array();
            $createSql = '';
            if ($createRow) {
                $vals = array_values($createRow);
                $createSql = isset($vals[1]) ? $vals[1] : '';
            }

            $lines[] = '-- ------------------------------------------------------------';
            $lines[] = '-- Struktur tabel ' . $qTable;
            $lines[] = '-- ------------------------------------------------------------';
            $lines[] = 'DROP TABLE IF EXISTS ' . $qTable . ';';
            if ($createSql !== '') {
                $lines[] = $createSql . ';';
            }
            $lines[] = '';

            $total = (int)$this->db->count_all($table);
            if ($total > 0) {
                $lines[] = '-- Data tabel ' . $qTable . ' (' . $total . ' baris)';
                $batchSize = 250;
                for ($offset = 0; $offset < $total; $offset += $batchSize) {
                    $rows = $this->db->limit($batchSize, $offset)->get($table)->result_array();
                    if (empty($rows)) break;

                    $cols = array_keys($rows[0]);
                    $colList = implode(', ', array_map(function($c) {
                        return '`' . str_replace('`', '``', $c) . '`';
                    }, $cols));

                    $valueGroups = array();
                    foreach ($rows as $row) {
                        $escapedVals = array();
                        foreach ($cols as $c) {
                            $val = $row[$c];
                            if ($val === null) {
                                $escapedVals[] = 'NULL';
                            } else {
                                $escapedVals[] = $this->db->escape($val);
                            }
                        }
                        $valueGroups[] = '(' . implode(', ', $escapedVals) . ')';
                    }

                    $lines[] = 'INSERT INTO ' . $qTable . ' (' . $colList . ') VALUES';
                    $lines[] = implode(",\n", $valueGroups) . ';';
                }
                $lines[] = '';
            }
        }

        $lines[] = 'SET FOREIGN_KEY_CHECKS = 1;';
        $lines[] = '';

        return implode("\n", $lines);
    }
}
