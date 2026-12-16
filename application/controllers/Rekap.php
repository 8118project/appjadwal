<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Rekap extends Admin_Controller
{
    public function __construct()
    {
        parent::__construct();
        $this->load->model('RekapSkorModel', 'rekap_mod');
        $this->ensure_rekap_config_table();
    }

    private function ensure_rekap_config_table()
    {
        $this->db->query("CREATE TABLE IF NOT EXISTS `ps_rekap_config` (
            `label` VARCHAR(80) NOT NULL,
            `val_ref` TEXT DEFAULT NULL,
            PRIMARY KEY (`label`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    }

    private function get_rekap_cfg($label, $default = '')
    {
        $row = $this->db->get_where('ps_rekap_config', array('label' => $label))->row_array();
        return ($row && !empty(trim((string)$row['val_ref']))) ? $row['val_ref'] : $default;
    }

    private function set_rekap_cfg($label, $val)
    {
        $exists = $this->db->get_where('ps_rekap_config', array('label' => $label))->row_array();
        if ($exists) {
            $this->db->where('label', $label)->update('ps_rekap_config', array('val_ref' => $val));
        } else {
            $this->db->insert('ps_rekap_config', array('label' => $label, 'val_ref' => $val));
        }
    }

    private function build_event_array()
    {
        $t = $this->active_turnamen;
        $tid = $t ? (int)$t->id : (int)$this->turnamen_id;
        $nama = $t ? $t->nama : 'Turnamen Pencak Silat';
        $logoLeft  = ($t && !empty($t->logo_1)) ? $t->logo_1 : '';
        $logoRight = ($t && !empty($t->logo_2)) ? $t->logo_2 : (($t && !empty($t->logo_3)) ? $t->logo_3 : '');

        $ev = array(
            'id'                    => $tid,
            'title'                 => $nama,
            'nama'                  => $nama,
            'location'              => $t ? $t->tempat : '',
            'tempat'                => $t ? $t->tempat : '',
            'start_date'            => $t ? $t->tanggal_mulai : '',
            'end_date'              => $t ? $t->tanggal_selesai : '',
            'technical_delegate'    => $t ? $t->technical_delegate : '',
            'ketua_panitia'         => $t ? $t->ketua_panitia : '',
            'ttd_left_header'       => 'Mengetahui,',
            'ttd_left_title'        => 'Ketua Panitia Pelaksana',
            'ttd_left_name'         => ($t && !empty($t->ketua_panitia)) ? $t->ketua_panitia : '( .................................................... )',
            'ttd_right_date_prefix' => ($t && !empty($t->tempat)) ? ($t->tempat . ', ') : 'Ditetapkan pada: ',
            'ttd_right_title'       => 'Technical Delegate (TD)',
            'ttd_right_name'        => ($t && !empty($t->technical_delegate)) ? $t->technical_delegate : '( .................................................... )',
            'ttd_show'              => 1,
            'ttd_left_show'         => 1,
            'ttd_right_show'        => 1,
            'logo_1'                => $logoLeft,
            'logo_2'                => ($t && !empty($t->logo_2)) ? $t->logo_2 : '',
            'logo_3'                => ($t && !empty($t->logo_3)) ? $t->logo_3 : '',
            'logo_left'             => $logoLeft,
            'logo_right'            => $logoRight,
            'stamp_show'            => 1,
            'stamp_position'        => 'center',
            'stamp_size'            => '8pt',
            'stamp_text'            => 'Silat Schedule Pro — ' . $nama,
            'bg_image'              => '',
            'bg_opacity'            => '0.12',
            'bg_size'               => 'contain',
            'bg_position'           => 'center',
            'bg_show'               => 0,
        );

        // Gabungkan dengan pengaturan cetak tersimpan (jika ada)
        $savedJson = $this->get_rekap_cfg('print_settings_' . $tid, '');
        if ($savedJson !== '') {
            $saved = json_decode($savedJson, TRUE);
            if (is_array($saved)) {
                foreach ($saved as $k => $v) {
                    $ev[$k] = $v;
                }
            }
        }
        return $ev;
    }

    public function save_print_settings()
    {
        header('Content-Type: application/json; charset=utf-8');
        $tid = (int)$this->turnamen_id;
        $savedJson = $this->get_rekap_cfg('print_settings_' . $tid, '');
        $cfg = ($savedJson !== '') ? (json_decode($savedJson, TRUE) ?: array()) : array();

        $fields = array(
            'stamp_text', 'stamp_position', 'stamp_size', 'stamp_show',
            'ttd_show', 'ttd_left_show', 'ttd_right_show',
            'ttd_left_header', 'ttd_left_title', 'ttd_left_name',
            'ttd_right_date_prefix', 'ttd_right_title', 'ttd_right_name',
            'bg_show', 'bg_opacity', 'bg_size', 'bg_position'
        );
        foreach ($fields as $f) {
            if ($this->input->post($f) !== NULL) {
                $cfg[$f] = trim((string)$this->input->post($f));
            }
        }

        if ($this->input->post('delete_bg_image') == '1') {
            $cfg['bg_image'] = '';
        }

        if (!empty($_FILES['bg_image']['name']) && isset($_FILES['bg_image']['error']) && (int)$_FILES['bg_image']['error'] === UPLOAD_ERR_OK) {
            $ext = strtolower(pathinfo($_FILES['bg_image']['name'], PATHINFO_EXTENSION));
            if (in_array($ext, array('png', 'jpg', 'jpeg', 'webp', 'svg'), TRUE)) {
                $dir = FCPATH . 'assets/uploads/logos/';
                if (!is_dir($dir)) @mkdir($dir, 0777, TRUE);
                $fname = 'rekap_bg_' . $tid . '_' . time() . '.' . $ext;
                if (@move_uploaded_file($_FILES['bg_image']['tmp_name'], $dir . $fname)) {
                    $cfg['bg_image'] = 'assets/uploads/logos/' . $fname;
                }
            }
        }

        $this->set_rekap_cfg('print_settings_' . $tid, json_encode($cfg));
        echo json_encode(array('st' => 1, 'msg' => 'Pengaturan cetak berhasil disimpan.'));
        exit;
    }

    public function index()
    {
        redirect('rekap/skor');
    }

    private function _parse_rekap_kategori()
    {
        $raw = $this->input->get('kategori');
        if ($raw === null || $raw === '') {
            return [
                'filter'   => 'ALL',
                'list'     => null,
                'label'    => 'ALL',
                'file_tag' => '',
                'query'    => 'kategori=ALL'
            ];
        }
        if (is_array($raw)) {
            $cleaned = array_values(array_unique(array_filter(array_map('trim', $raw), function ($v) {
                return $v !== '' && strtoupper($v) !== 'ALL' && strtoupper($v) !== 'NONE';
            })));
            if (empty($cleaned)) {
                return [
                    'filter'   => 'NONE',
                    'list'     => [],
                    'label'    => 'Tidak Ada Kategori',
                    'file_tag' => 'Kosong',
                    'query'    => 'kategori=NONE'
                ];
            }
            $label = count($cleaned) <= 2
                ? implode(', ', $cleaned)
                : count($cleaned) . ' Kategori Terpilih';
            $file_tag = count($cleaned) === 1
                ? $cleaned[0]
                : count($cleaned) . '_Kategori';
            return [
                'filter'   => $cleaned,
                'list'     => $cleaned,
                'label'    => $label,
                'file_tag' => $file_tag,
                'query'    => http_build_query(['kategori' => $cleaned])
            ];
        }
        $str = trim((string)$raw);
        if (strtoupper($str) === 'ALL') {
            return [
                'filter'   => 'ALL',
                'list'     => null,
                'label'    => 'ALL',
                'file_tag' => '',
                'query'    => 'kategori=ALL'
            ];
        }
        if (strtoupper($str) === 'NONE') {
            return [
                'filter'   => 'NONE',
                'list'     => [],
                'label'    => 'Tidak Ada Kategori',
                'file_tag' => 'Kosong',
                'query'    => 'kategori=NONE'
            ];
        }
        return [
            'filter'   => [$str],
            'list'     => [$str],
            'label'    => $str,
            'file_tag' => $str,
            'query'    => http_build_query(['kategori' => [$str]])
        ];
    }

    public function juara()
    {
        $event_id = (int)$this->turnamen_id;
        $event    = $this->build_event_array();

        if ($event_id) {
            $this->rekap_mod->sync_jurus_brackets_progression($event_id);
            $this->rekap_mod->sync_all_bracket_rounds($event_id);
        }

        $kat_parsed        = $this->_parse_rekap_kategori();
        $selected_kategori = $kat_parsed['label'];
        $selected_gender   = $this->input->get('gender') ?: 'ALL';
        $versi             = strtolower($this->input->get('versi') ?: 'prestasi');
        if (!in_array($versi, array('prestasi', 'pemasalan'), TRUE)) {
            $versi = 'prestasi';
        }

        // Load seluruh kategori untuk gender terpilih agar checklist di view bisa toggle instan tanpa reload
        $rekap_data = $this->rekap_mod->get_rekap_juara($event_id, 'ALL', null, $selected_gender);

        $data = array(
            'page_title'          => ($versi === 'pemasalan') ? 'Rekap Juara (Versi 2: Pemasalan)' : 'Rekap Juara (Versi 1: Prestasi)',
            'event'               => $event,
            'event_id'            => $event_id,
            'versi'               => $versi,
            'selected_kategori'   => $selected_kategori,
            'selected_kategoris'  => $kat_parsed['list'],
            'kategori_query'      => $kat_parsed['query'],
            'selected_gender'     => $selected_gender,
            'categories'          => isset($rekap_data['all_categories']) ? $rekap_data['all_categories'] : $rekap_data['categories'],
            'all_category_counts' => isset($rekap_data['all_category_counts']) ? $rekap_data['all_category_counts'] : array(),
            'total_all_classes'   => isset($rekap_data['total_all_classes']) ? $rekap_data['total_all_classes'] : count($rekap_data['all_classes']),
            'by_category'         => $rekap_data['by_category'],
            'all_classes'         => $rekap_data['all_classes'],
            'pemasalan'           => isset($rekap_data['pemasalan']) ? $rekap_data['pemasalan'] : array(),
            'summary'             => $rekap_data['summary'],
        );

        $this->render('admin/rekap_juara', $data);
    }

    public function export_pdf_rekap_juara()
    {
        $event_id = (int)$this->turnamen_id;
        $event    = $this->build_event_array();

        if ($event_id) {
            $this->rekap_mod->sync_jurus_brackets_progression($event_id);
            $this->rekap_mod->sync_all_bracket_rounds($event_id);
        }

        $kat_parsed        = $this->_parse_rekap_kategori();
        $selected_kategori = $kat_parsed['label'];
        $selected_gender   = $this->input->get('gender') ?: 'ALL';
        $versi             = strtolower($this->input->get('versi') ?: 'prestasi');
        if (!in_array($versi, array('prestasi', 'pemasalan'), TRUE)) {
            $versi = 'prestasi';
        }

        $rekap_data = $this->rekap_mod->get_rekap_juara($event_id, $kat_parsed['filter'], null, $selected_gender);

        $data = array(
            'event'             => $event,
            'event_id'          => $event_id,
            'versi'             => $versi,
            'selected_kategori' => $selected_kategori,
            'selected_gender'   => $selected_gender,
            'categories'        => $rekap_data['categories'],
            'by_category'       => $rekap_data['by_category'],
            'all_classes'       => $rekap_data['all_classes'],
            'pemasalan'         => isset($rekap_data['pemasalan']) ? $rekap_data['pemasalan'] : array(),
            'summary'           => $rekap_data['summary'],
            'is_single'         => false,
            'target_class'      => null,
        );

        $this->load->view('admin/rekap_juara_pdf', $data);
    }

    public function export_pdf_rekap_juara_bracket($bracket_id = null)
    {
        $event_id = (int)$this->turnamen_id;
        $event    = $this->build_event_array();

        if ($event_id) {
            $this->rekap_mod->sync_jurus_brackets_progression($event_id);
            $this->rekap_mod->sync_all_bracket_rounds($event_id);
        }

        $target_class = null;
        if (is_numeric($bracket_id) && (int)$bracket_id > 0) {
            $rekap_data = $this->rekap_mod->get_rekap_juara($event_id, null, (int)$bracket_id);
            if (!empty($rekap_data['all_classes'])) {
                $target_class = $rekap_data['all_classes'][0];
            }
        }

        if (!$target_class) {
            $p_kat = $this->input->get('kategori');
            $p_kls = $this->input->get('kelas');
            $p_gnd = $this->input->get('gender');
            if ($p_kat && $p_kls) {
                $rekap_data = $this->rekap_mod->get_rekap_juara($event_id, $p_kat, null, $p_gnd);
                foreach ($rekap_data['all_classes'] as $cls) {
                    if (strcasecmp($cls['kelas'], $p_kls) === 0) {
                        $target_class = $cls;
                        break;
                    }
                }
            }
        }

        if (!$target_class) {
            show_404();
            return;
        }

        $data = array(
            'event'             => $event,
            'event_id'          => $event_id,
            'selected_kategori' => $target_class['kategori'],
            'selected_gender'   => $target_class['gender'],
            'categories'        => array($target_class['kategori']),
            'by_category'       => array(
                $target_class['kategori'] => array(
                    'category_name' => $target_class['kategori'],
                    'total_classes' => 1,
                    'completed'     => $target_class['status'] === 'completed' ? 1 : 0,
                    'classes'       => array($target_class),
                ),
            ),
            'all_classes'       => array($target_class),
            'summary'           => array(
                'total_categories'  => 1,
                'total_classes'     => 1,
                'completed_classes' => $target_class['status'] === 'completed' ? 1 : 0,
                'in_progress'       => $target_class['status'] === 'in_progress' ? 1 : 0,
                'pending'           => $target_class['status'] === 'pending' ? 1 : 0,
                'total_juara_1'     => !empty($target_class['juara_1']) ? 1 : 0,
                'total_juara_2'     => !empty($target_class['juara_2']) ? 1 : 0,
                'total_juara_3'     => count(isset($target_class['juara_3']) ? $target_class['juara_3'] : array()),
            ),
            'is_single'         => true,
            'target_class'      => $target_class,
        );

        $this->load->view('admin/rekap_juara_pdf', $data);
    }

    public function skor()
    {
        $event_id = (int)$this->turnamen_id;
        $event    = $this->build_event_array();

        $raw_jenjang  = $this->input->get('jenjang');
        $raw_jenis    = $this->input->get('jenis');
        $raw_kategori = $this->input->get('kategori');

        if (!empty($raw_kategori) && empty($raw_jenjang) && empty($raw_jenis)) {
            list($selected_jenjang, $selected_jenis) = $this->rekap_mod->normalize_filter_params($raw_kategori, 'ALL');
        } else {
            list($selected_jenjang, $selected_jenis) = $this->rekap_mod->normalize_filter_params($raw_jenjang, $raw_jenis);
        }

        $is_custom_jenjang      = is_array($selected_jenjang);
        $jenjang_query_str      = $is_custom_jenjang ? implode(',', $selected_jenjang) : $selected_jenjang;
        $selected_jenjang_array = $is_custom_jenjang ? $selected_jenjang : ($selected_jenjang === 'ALL' ? array() : array($selected_jenjang));
        $jenjang_filter_label   = $this->rekap_mod->format_jenjang_filter_label($selected_jenjang);

        $this->rekap_mod->sync_all_bracket_rounds($event_id);
        $this->rekap_mod->cleanup_duplicate_rekap($event_id);
        $this->rekap_mod->recalculate_all_medals($event_id);

        $jenjang_list          = $this->rekap_mod->get_declared_jenjang_list($event_id);
        $jenjang_counts        = $this->rekap_mod->get_jenjang_counts($event_id);
        $jenis_counts          = $this->rekap_mod->get_jenis_counts($event_id, $selected_jenjang);
        $custom_categories     = $this->rekap_mod->get_custom_categories($event_id);
        $custom_categories_map = $this->rekap_mod->get_custom_categories_map($event_id);

        if ($selected_jenis === 'ALL') {
            $selected_jenis_label = 'Semua Pertandingan';
        } elseif ($selected_jenis === 'JURUS') {
            $selected_jenis_label = 'Jurus';
        } elseif ($selected_jenis === 'TANDING') {
            $selected_jenis_label = 'Tanding';
        } else {
            $selected_jenis_label = isset($custom_categories_map[$selected_jenis]['name']) ? $custom_categories_map[$selected_jenis]['name'] : $selected_jenis;
        }

        $saved_live_urls = $this->get_rekap_cfg(
            'live_scoring_urls',
            "http://localhost:8080/tanding_2027_1/LiveRekapSync\nhttp://localhost:8080/seni_2027_1/live_rekap_sync"
        );

        $data = array(
            'page_title'             => 'Rekap Skor & Klasemen Medali',
            'event'                  => $event,
            'event_id'               => $event_id,
            'saved_live_urls'        => $saved_live_urls,
            'selected_jenjang'       => $selected_jenjang,
            'selected_jenis'         => $selected_jenis,
            'is_custom_jenjang'      => $is_custom_jenjang,
            'jenjang_query_str'      => $jenjang_query_str,
            'selected_jenjang_array' => $selected_jenjang_array,
            'jenjang_filter_label'   => $jenjang_filter_label,
            'selected_kategori'      => ($selected_jenjang !== 'ALL' ? $jenjang_filter_label : ($selected_jenis !== 'ALL' ? $selected_jenis : 'ALL')),
            'jenjang_list'           => $jenjang_list,
            'jenjang_counts'         => $jenjang_counts,
            'jenis_counts'           => $jenis_counts,
            'custom_categories'      => $custom_categories,
            'custom_categories_map'  => $custom_categories_map,
            'selected_jenis_label'   => $selected_jenis_label,
            'categories'             => $this->rekap_mod->get_declared_categories($event_id),
            'categories_count'       => $this->rekap_mod->get_categories_with_count($event_id),
            'category_counts'        => $this->rekap_mod->get_declared_category_counts($event_id),
            'medal_tally'            => $this->rekap_mod->get_medal_tally($event_id, $selected_jenjang, $selected_jenis),
            'similar_warnings'       => $this->rekap_mod->detect_similar_contingents($event_id, $selected_jenjang, $selected_jenis),
            'rekap_list'             => $this->rekap_mod->get_rekap_list($event_id, $selected_jenjang, $selected_jenis),
            'stats'                  => $this->rekap_mod->get_stats($event_id, $selected_jenjang, $selected_jenis),
            'stats_all'              => $this->rekap_mod->get_stats($event_id, 'ALL', 'ALL'),
        );

        $this->render('admin/rekap_skor', $data);
    }

    private function handle_excel_upload($mode = 'tanding')
    {
        $event_id       = (int)$this->turnamen_id;
        $update_bracket = $this->input->post('update_bracket') ? true : false;

        if (isset($_POST['upload'])) {
            $file_list = array();
            if (!empty($_FILES['files']['name'])) {
                if (is_array($_FILES['files']['name'])) {
                    $count = count($_FILES['files']['name']);
                    for ($i = 0; $i < $count; $i++) {
                        if (!empty($_FILES['files']['name'][$i])) {
                            $file_list[] = array(
                                'name'     => $_FILES['files']['name'][$i],
                                'type'     => $_FILES['files']['type'][$i],
                                'tmp_name' => $_FILES['files']['tmp_name'][$i],
                                'error'    => $_FILES['files']['error'][$i],
                                'size'     => $_FILES['files']['size'][$i],
                            );
                        }
                    }
                } else {
                    $file_list[] = $_FILES['files'];
                }
            } elseif (!empty($_FILES['file']['name'])) {
                $file_list[] = $_FILES['file'];
            }

            if (empty($file_list)) {
                $this->session->set_flashdata('error', 'Tidak ada file Excel yang dipilih.');
                redirect('rekap/skor');
            }

            $importDir = FCPATH . 'import/';
            if (!is_dir($importDir)) {
                @mkdir($importDir, 0777, true);
            }

            $processed_files = 0;
            $total_imported  = 0;
            $total_sheets    = 0;
            $errors          = array();

            foreach ($file_list as $idx => $f) {
                if ($f['error'] !== UPLOAD_ERR_OK || empty($f['tmp_name'])) continue;
                $ext = strtolower(pathinfo($f['name'], PATHINFO_EXTENSION));
                if (!in_array($ext, array('xlsx', 'xls'), TRUE)) {
                    $errors[] = htmlspecialchars($f['name']) . ' bukan file Excel valid (.xlsx / .xls)';
                    continue;
                }
                $target_path = $importDir . 'rekap_' . $mode . '_' . time() . '_' . $idx . '.' . $ext;
                if (@move_uploaded_file($f['tmp_name'], $target_path)) {
                    $res = ($mode === 'seni')
                        ? $this->rekap_mod->process_import_excel_seni($target_path, $event_id, $update_bracket)
                        : $this->rekap_mod->process_import_excel($target_path, $event_id, $update_bracket);
                    @unlink($target_path);

                    if (!empty($res['success'])) {
                        $processed_files++;
                        $total_imported += isset($res['imported_count']) ? (int)$res['imported_count'] : 0;
                        $total_sheets   += isset($res['sheets_processed']) ? (int)$res['sheets_processed'] : 1;
                    } else {
                        $errors[] = htmlspecialchars($f['name']) . ': ' . (isset($res['message']) ? $res['message'] : 'Gagal memproses data');
                    }
                } else {
                    $errors[] = 'Gagal memindahkan file temporer ' . htmlspecialchars($f['name']);
                }
            }

            if ($processed_files > 0) {
                $label = ($mode === 'seni') ? 'Seni / Jurus' : 'Tanding';
                $msg = "Berhasil memproses {$processed_files} file Excel {$label} ({$total_imported} data dari {$total_sheets} sheet).";
                if (!empty($errors)) $msg .= ' Catatan: ' . implode('; ', $errors);
                $this->session->set_flashdata('success', $msg);
            } else {
                $this->session->set_flashdata('error', 'Gagal memproses file: ' . (implode('; ', $errors) ?: 'File tidak dapat dibaca.'));
            }
        }
        redirect('rekap/skor');
    }

    public function upload_rekap_skor()
    {
        $this->handle_excel_upload('tanding');
    }

    public function upload_rekap_seni()
    {
        $this->handle_excel_upload('seni');
    }

    public function save_custom_category()
    {
        $event_id = (int)$this->turnamen_id;
        $id    = $this->input->post('id');
        $name  = $this->input->post('name');
        $color = $this->input->post('color') ?: '#0d9488';
        $icon  = $this->input->post('icon') ?: 'fa-tag';

        $res = $this->rekap_mod->save_custom_category($event_id, $name, $color, $icon, $id);
        if (!empty($res['success'])) {
            $this->session->set_flashdata('success', $res['message']);
        } else {
            $this->session->set_flashdata('error', isset($res['message']) ? $res['message'] : 'Gagal menyimpan kategori custom.');
        }
        redirect('rekap/skor');
    }

    public function delete_custom_category()
    {
        $event_id     = (int)$this->turnamen_id;
        $id           = $this->input->post('id') ?: $this->input->get('id');
        $delete_rekap = $this->input->post('delete_rekap') ? true : false;

        $res = $this->rekap_mod->delete_custom_category($event_id, $id, $delete_rekap);
        if (!empty($res['success'])) {
            $extra = !empty($res['deleted_rekap']) ? ' (' . $res['deleted_rekap'] . ' data rekap terkait ikut dihapus)' : '';
            $this->session->set_flashdata('success', 'Kategori "' . htmlspecialchars($res['name']) . '" berhasil dihapus' . $extra . '.');
        } else {
            $this->session->set_flashdata('error', isset($res['message']) ? $res['message'] : 'Gagal menghapus kategori.');
        }
        redirect('rekap/skor');
    }

    public function upload_rekap_custom()
    {
        $event_id    = (int)$this->turnamen_id;
        $custom_code = strtoupper(trim((string)$this->input->post('custom_category_code')));
        $custom_cat  = $this->rekap_mod->get_custom_category_by_code($event_id, $custom_code);
        if (!$custom_cat) {
            $this->session->set_flashdata('error', 'Kategori custom tidak ditemukan. Silakan pilih atau buat kategori terlebih dahulu.');
            redirect('rekap/skor');
        }

        $update_bracket = $this->input->post('update_bracket') ? true : false;

        if (isset($_POST['upload'])) {
            $file_list = array();
            if (!empty($_FILES['files']['name'])) {
                if (is_array($_FILES['files']['name'])) {
                    $count = count($_FILES['files']['name']);
                    for ($i = 0; $i < $count; $i++) {
                        if (!empty($_FILES['files']['name'][$i])) {
                            $file_list[] = array(
                                'name'     => $_FILES['files']['name'][$i],
                                'type'     => $_FILES['files']['type'][$i],
                                'tmp_name' => $_FILES['files']['tmp_name'][$i],
                                'error'    => $_FILES['files']['error'][$i],
                                'size'     => $_FILES['files']['size'][$i],
                            );
                        }
                    }
                } else {
                    $file_list[] = $_FILES['files'];
                }
            } elseif (!empty($_FILES['file']['name'])) {
                $file_list[] = $_FILES['file'];
            }

            if (empty($file_list)) {
                $this->session->set_flashdata('error', 'Tidak ada file Excel yang dipilih.');
                redirect('rekap/skor?jenis=' . urlencode($custom_code));
            }

            $importDir = FCPATH . 'import/';
            if (!is_dir($importDir)) {
                @mkdir($importDir, 0777, true);
            }

            $processed_files = 0;
            $total_imported  = 0;
            $total_sheets    = 0;
            $errors          = array();

            foreach ($file_list as $idx => $f) {
                if ($f['error'] !== UPLOAD_ERR_OK || empty($f['tmp_name'])) continue;
                $ext = strtolower(pathinfo($f['name'], PATHINFO_EXTENSION));
                if (!in_array($ext, array('xlsx', 'xls'), TRUE)) {
                    $errors[] = htmlspecialchars($f['name']) . ' bukan file Excel valid (.xlsx / .xls)';
                    continue;
                }
                $target_path = $importDir . 'rekap_custom_' . time() . '_' . $idx . '.' . $ext;
                if (@move_uploaded_file($f['tmp_name'], $target_path)) {
                    $res = $this->rekap_mod->process_import_excel_seni($target_path, $event_id, $update_bracket, $custom_cat);
                    @unlink($target_path);

                    if (!empty($res['success'])) {
                        $processed_files++;
                        $total_imported += isset($res['imported_count']) ? (int)$res['imported_count'] : 0;
                        $total_sheets   += isset($res['sheets_processed']) ? (int)$res['sheets_processed'] : 1;
                    } else {
                        $errors[] = htmlspecialchars($f['name']) . ': ' . (isset($res['message']) ? $res['message'] : 'Gagal memproses data');
                    }
                } else {
                    $errors[] = 'Gagal memindahkan file temporer ' . htmlspecialchars($f['name']);
                }
            }

            if ($processed_files > 0) {
                $sheet_info = ($total_sheets > 1) ? " dari total {$total_sheets} lembar kerja (sheet)" : "";
                $msg = "Berhasil memproses {$processed_files} file Excel kategori " . htmlspecialchars($custom_cat['name']) . " ({$total_imported} partai{$sheet_info} terdata/diperbarui).";
                if (!empty($errors)) $msg .= ' Catatan: ' . implode('; ', $errors);
                $this->session->set_flashdata('success', $msg);
            } else {
                $this->session->set_flashdata('error', 'Gagal memproses file: ' . (implode('; ', $errors) ?: 'File tidak dapat dibaca.'));
            }
        }

        redirect('rekap/skor?jenis=' . urlencode($custom_code));
    }

    public function sync_live_web()
    {
        $event_id       = (int)$this->turnamen_id;
        $target_urls    = $this->input->post('target_urls');
        $update_bracket = $this->input->post('update_bracket') ? true : false;

        if (!empty($target_urls)) {
            $this->set_rekap_cfg('live_scoring_urls', $target_urls);
        }

        $res = $this->rekap_mod->sync_from_web_scoring($event_id, $target_urls, $update_bracket);

        if ($this->input->is_ajax_request() || $this->input->post('is_ajax') == 1) {
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode($res);
            exit;
        }

        if (!empty($res['success'])) {
            $this->session->set_flashdata('success', $res['message']);
        } else {
            $this->session->set_flashdata('error', isset($res['message']) ? $res['message'] : 'Gagal sinkronisasi dari web scoring.');
        }
        redirect('rekap/skor');
    }

    public function get_live_web_config()
    {
        $urls = $this->get_rekap_cfg(
            'live_scoring_urls',
            "http://localhost:8080/tanding_2027_1/LiveRekapSync\nhttp://localhost:8080/seni_2027_1/live_rekap_sync"
        );
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(array('urls' => $urls));
        exit;
    }

    public function merge_kontingen()
    {
        $event_id = (int)$this->turnamen_id;
        $from     = trim((string)$this->input->post('from_kontingen'));
        $to       = trim((string)$this->input->post('to_kontingen'));

        if ($event_id && $from !== '' && $to !== '' && $from !== $to) {
            $this->rekap_mod->merge_contingent($event_id, $from, $to);
            $this->session->set_flashdata('success', 'Kontingen "' . htmlspecialchars($from) . '" berhasil digabungkan ke "' . htmlspecialchars($to) . '".');
        }
        redirect('rekap/skor');
    }

    public function update_rekap_skor_row()
    {
        $event_id = (int)$this->turnamen_id;
        $id       = (int)$this->input->post('id');

        if ($event_id && $id > 0) {
            $payload = array(
                'blue_name'          => $this->input->post('blue_name'),
                'red_name'           => $this->input->post('red_name'),
                'blue_kontingen'     => $this->input->post('blue_kontingen'),
                'red_kontingen'      => $this->input->post('red_kontingen'),
                'winner_side'        => $this->input->post('winner_side'),
                'blue_medal'         => $this->input->post('blue_medal'),
                'red_medal'          => $this->input->post('red_medal'),
                'is_manual_medal'    => $this->input->post('is_manual_medal') ? 1 : 0,
                'sync_kontingen_all' => $this->input->post('sync_kontingen_all') ? 1 : 0,
            );
            $res = $this->rekap_mod->update_rekap_row($event_id, $id, $payload);
            if (!empty($res['success'])) {
                $this->session->set_flashdata('success', $res['message']);
            } else {
                $this->session->set_flashdata('error', isset($res['message']) ? $res['message'] : 'Gagal memperbarui data partai.');
            }
        } else {
            $this->session->set_flashdata('error', 'Data partai atau event aktif tidak valid.');
        }

        $query   = array();
        $jenjang = trim((string)$this->input->post('filter_jenjang'));
        $jenis   = trim((string)$this->input->post('filter_jenis'));
        if ($jenjang !== '' && $jenjang !== 'ALL') {
            $query['jenjang'] = $jenjang;
        }
        if ($jenis !== '' && $jenis !== 'ALL') {
            $query['jenis'] = $jenis;
        }

        redirect('rekap/skor' . (!empty($query) ? '?' . http_build_query($query) : ''));
    }

    public function recalculate_medals()
    {
        $event_id = (int)$this->turnamen_id;
        if ($event_id) {
            $updated = $this->rekap_mod->recalculate_all_medals($event_id);
            $this->session->set_flashdata('success', "Perolehan medali untuk {$updated} partai berhasil dihitung ulang.");
        }
        redirect('rekap/skor');
    }

    public function reset_rekap_skor()
    {
        $event_id = (int)$this->turnamen_id;
        $scope    = $this->input->post('reset_scope');
        $kategori = $this->input->post('kategori') ?: $this->input->get('kategori');
        if ($scope === 'ALL') $kategori = 'ALL';

        if ($event_id) {
            $deleted = $this->rekap_mod->reset_rekap($event_id, $kategori);
            if (!empty($kategori) && $kategori !== 'ALL') {
                $this->session->set_flashdata('success', 'Data rekap kategori "' . htmlspecialchars($kategori) . '" berhasil direset (' . $deleted . ' partai dihapus).');
            } else {
                $this->session->set_flashdata('success', 'Seluruh data rekap scoring berhasil direset (' . $deleted . ' partai dihapus).');
            }
        }
        redirect('rekap/skor');
    }

    public function sync_all_scoring_bracket()
    {
        $event_id = (int)$this->turnamen_id;
        $res = $this->rekap_mod->reconcile_all_scores_and_brackets($event_id);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($res);
        exit;
    }

    public function export_pdf_rekap_medali()
    {
        $event_id = (int)$this->turnamen_id;
        $data['event'] = $this->build_event_array();

        $raw_jenjang  = $this->input->get('jenjang');
        $raw_jenis    = $this->input->get('jenis');
        $raw_kategori = $this->input->get('kategori');

        if (!empty($raw_kategori) && empty($raw_jenjang) && empty($raw_jenis)) {
            list($selected_jenjang, $selected_jenis) = $this->rekap_mod->normalize_filter_params($raw_kategori, 'ALL');
        } else {
            list($selected_jenjang, $selected_jenis) = $this->rekap_mod->normalize_filter_params($raw_jenjang, $raw_jenis);
        }

        $is_custom_jenjang    = is_array($selected_jenjang);
        $jenjang_query_str    = $is_custom_jenjang ? implode(',', $selected_jenjang) : $selected_jenjang;
        $jenjang_filter_label = $this->rekap_mod->format_jenjang_filter_label($selected_jenjang);

        $data['selected_jenjang']     = $selected_jenjang;
        $data['selected_jenis']       = $selected_jenis;
        $data['is_custom_jenjang']    = $is_custom_jenjang;
        $data['jenjang_query_str']    = $jenjang_query_str;
        $data['jenjang_filter_label'] = $jenjang_filter_label;
        $data['selected_kategori']    = ($selected_jenjang !== 'ALL' ? $jenjang_filter_label : ($selected_jenis !== 'ALL' ? $selected_jenis : 'ALL'));
        $data['categories']            = $this->rekap_mod->get_declared_categories($event_id);
        $data['jenjang_list']          = $this->rekap_mod->get_declared_jenjang_list($event_id);
        $data['custom_categories_map'] = $this->rekap_mod->get_custom_categories_map($event_id);
        $data['medal_tally']           = $this->rekap_mod->get_medal_tally($event_id, $selected_jenjang, $selected_jenis);

        $data['jenjang_tallies'] = array();
        if ($selected_jenjang === 'ALL') {
            foreach ($data['jenjang_list'] as $j) {
                $j_tally = $this->rekap_mod->get_medal_tally($event_id, $j, $selected_jenis);
                if (!empty($j_tally)) $data['jenjang_tallies'][$j] = $j_tally;
            }
        } elseif (is_array($selected_jenjang)) {
            foreach ($selected_jenjang as $j) {
                $j_tally = $this->rekap_mod->get_medal_tally($event_id, $j, $selected_jenis);
                if (!empty($j_tally)) $data['jenjang_tallies'][$j] = $j_tally;
            }
        }

        $data['category_tallies'] = array();
        if ($selected_jenjang === 'ALL' && $selected_jenis === 'ALL') {
            foreach ($data['categories'] as $cat) {
                $tally = $this->rekap_mod->get_medal_tally($event_id, 'ALL', $cat);
                if (!empty($tally)) $data['category_tallies'][$cat] = $tally;
            }
            if (!empty($data['custom_categories_map'])) {
                foreach ($data['custom_categories_map'] as $c_code => $c_info) {
                    $tally = $this->rekap_mod->get_medal_tally($event_id, 'ALL', $c_code);
                    if (!empty($tally)) {
                        $c_label = strtoupper(isset($c_info['name']) ? $c_info['name'] : $c_code);
                        $data['category_tallies'][$c_label] = $tally;
                    }
                }
            }
        }

        $this->load->view('admin/rekap_medali_pdf', $data);
    }

    public function export_excel_rekap_juara()
    {
        if (ob_get_level()) ob_end_clean();
        include_once APPPATH . 'third_party/PHPExcel/PHPExcel.php';
        $this->load->model('RekapSkorModel', 'rekap_mod');

        $event_id = (int)$this->turnamen_id;
        $event = $this->build_event_array();

        if ($event_id) {
            $this->rekap_mod->sync_jurus_brackets_progression($event_id);
            $this->rekap_mod->sync_all_bracket_rounds($event_id);
        }

        $kat_parsed        = $this->_parse_rekap_kategori();
        $selected_kategori = $kat_parsed['label'];
        $selected_gender   = $this->input->get('gender') ?: 'ALL';
        $versi             = strtolower($this->input->get('versi') ?: 'prestasi');
        if (!in_array($versi, ['prestasi', 'pemasalan'])) {
            $versi = 'prestasi';
        }

        $rekap_data = $this->rekap_mod->get_rekap_juara($event_id, $kat_parsed['filter'], null, $selected_gender);

        date_default_timezone_set('Asia/Jakarta');
        $bulan_indo = [
            1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
            5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
            9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember'
        ];
        $tanggal_ttd = date('d') . ' ' . $bulan_indo[(int)date('m')] . ' ' . date('Y');
        $stamp_text = !empty($event['stamp_text']) ? $event['stamp_text'] : 'generate by system : pencak silat scoring dan var 818_project IPSI JATENG  @2026';
        $stamp_show = !isset($event['stamp_show']) || $event['stamp_show'] == 1;
        $ttd_show   = !isset($event['ttd_show']) || $event['ttd_show'] == 1;

        $event_name_clean = !empty($event['title']) ? preg_replace('/[^A-Za-z0-9_\-]/', '_', trim($event['title'])) : 'Turnamen';
        $event_name_clean = preg_replace('/_+/', '_', trim($event_name_clean, '_'));
        $kat_label = ($kat_parsed['file_tag'] !== '') ? '_' . preg_replace('/[^A-Za-z0-9_\-]/', '_', trim($kat_parsed['file_tag'])) : '';
        $gnd_label = ($selected_gender !== 'ALL') ? '_' . preg_replace('/[^A-Za-z0-9_\-]/', '_', trim($selected_gender)) : '';

        $excel = new PHPExcel();

        if ($versi === 'pemasalan') {
            // ==========================================
            // EXCEL VERSI 2: PEMASALAN (GLOBAL JUARA 1, 2, 3)
            // ==========================================
            $pemasalan_data = $rekap_data['pemasalan'] ?? [
                'juara_1' => [], 'juara_2' => [], 'juara_3' => [], 'all' => []
            ];

            $sheets_config = [
                [
                    'title'       => 'Juara 1 (Emas)',
                    'badge'       => 'JUARA 1 (MEDALI EMAS)',
                    'header_bg'   => 'D97706',
                    'header_col'  => 'FFFFFF',
                    'data'        => $pemasalan_data['juara_1']
                ],
                [
                    'title'       => 'Juara 2 (Perak)',
                    'badge'       => 'JUARA 2 (MEDALI PERAK)',
                    'header_bg'   => '64748B',
                    'header_col'  => 'FFFFFF',
                    'data'        => $pemasalan_data['juara_2']
                ],
                [
                    'title'       => 'Juara 3 (Perunggu)',
                    'badge'       => 'JUARA 3 BERSAMA (MEDALI PERUNGGU)',
                    'header_bg'   => 'B45309',
                    'header_col'  => 'FFFFFF',
                    'data'        => $pemasalan_data['juara_3']
                ],
                [
                    'title'       => 'Semua Juara (Global)',
                    'badge'       => 'SELURUH JUARA (GLOBAL PEMASALAN)',
                    'header_bg'   => '1E40AF',
                    'header_col'  => 'FFFFFF',
                    'data'        => $pemasalan_data['all'],
                    'include_rank'=> true
                ]
            ];

            foreach ($sheets_config as $s_idx => $sc) {
                if ($s_idx === 0) {
                    $excel->setActiveSheetIndex(0);
                    $sheet = $excel->getActiveSheet();
                } else {
                    $sheet = $excel->createSheet($s_idx);
                }
                $sheet->setTitle($sc['title']);

                $is_all = !empty($sc['include_rank']);

                if ($is_all) {
                    $sheet->getColumnDimension('A')->setWidth(6);
                    $sheet->getColumnDimension('B')->setWidth(26);
                    $sheet->getColumnDimension('C')->setWidth(24);
                    $sheet->getColumnDimension('D')->setWidth(22);
                    $sheet->getColumnDimension('E')->setWidth(12);
                    $sheet->getColumnDimension('F')->setWidth(34);
                    $sheet->getColumnDimension('G')->setWidth(34);
                    $last_col = 'G';
                } else {
                    $sheet->getColumnDimension('A')->setWidth(6);
                    $sheet->getColumnDimension('B')->setWidth(24);
                    $sheet->getColumnDimension('C')->setWidth(22);
                    $sheet->getColumnDimension('D')->setWidth(12);
                    $sheet->getColumnDimension('E')->setWidth(34);
                    $sheet->getColumnDimension('F')->setWidth(34);
                    $last_col = 'F';
                }

                // Header Title
                $sheet->setCellValue('A1', strtoupper($event['title'] ?? 'TURNAMEN PENCAK SILAT'));
                $sub_title = 'REKAPITULASI ' . $sc['badge'];
                if ($selected_kategori !== 'ALL') $sub_title .= ' - KATEGORI: ' . strtoupper($selected_kategori);
                if ($selected_gender !== 'ALL') $sub_title .= ' (' . strtoupper($selected_gender) . ')';
                $sheet->setCellValue('A2', $sub_title);
                $sheet->setCellValue('A3', 'Dicetak: ' . date('d-m-Y H:i:s') . ' WIB &bull; Rekap Juara Pemasalan');

                $sheet->mergeCells("A1:{$last_col}1");
                $sheet->mergeCells("A2:{$last_col}2");
                $sheet->mergeCells("A3:{$last_col}3");

                $sheet->getStyle('A1')->getFont()->setSize(13)->setBold(true);
                $sheet->getStyle('A2')->getFont()->setSize(11)->setBold(true);
                $sheet->getStyle('A3')->getFont()->setSize(9)->setItalic(true);

                // Table Header
                $row = 5;
                if ($is_all) {
                    $headers = ['NO', 'PERINGKAT / JUARA', 'KATEGORI', 'KELAS / NOMOR', 'GENDER', 'NAMA ATLET', 'KONTINGEN'];
                    $cols = ['A', 'B', 'C', 'D', 'E', 'F', 'G'];
                } else {
                    $headers = ['NO', 'KATEGORI', 'KELAS / NOMOR', 'GENDER', 'NAMA ATLET', 'KONTINGEN'];
                    $cols = ['A', 'B', 'C', 'D', 'E', 'F'];
                }

                foreach ($headers as $h_idx => $h) {
                    $sheet->setCellValue($cols[$h_idx] . $row, $h);
                }
                $sheet->getStyle("A{$row}:{$last_col}{$row}")->getFont()->setBold(true);
                $sheet->getStyle("A{$row}:{$last_col}{$row}")->getFill()->setFillType(PHPExcel_Style_Fill::FILL_SOLID)->getStartColor()->setRGB($sc['header_bg']);
                $sheet->getStyle("A{$row}:{$last_col}{$row}")->getFont()->getColor()->setRGB($sc['header_col']);

                $no = 1;
                $row++;
                if (empty($sc['data'])) {
                    $sheet->setCellValue('A' . $row, '-');
                    $sheet->setCellValue('B' . $row, 'Belum ada data pemenang untuk kriteria ini');
                    $row++;
                } else {
                    foreach ($sc['data'] as $item) {
                        if ($is_all) {
                            $sheet->setCellValue('A' . $row, $no++);
                            $sheet->setCellValue('B' . $row, $item['juara_label'] ?? '-');
                            $sheet->setCellValue('C' . $row, $item['kategori']);
                            $sheet->setCellValue('D' . $row, $item['kelas']);
                            $sheet->setCellValue('E' . $row, $item['gender']);
                            $sheet->setCellValue('F' . $row, $item['name']);
                            $sheet->setCellValue('G' . $row, $item['kontingen']);
                        } else {
                            $sheet->setCellValue('A' . $row, $no++);
                            $sheet->setCellValue('B' . $row, $item['kategori']);
                            $sheet->setCellValue('C' . $row, $item['kelas']);
                            $sheet->setCellValue('D' . $row, $item['gender']);
                            $sheet->setCellValue('E' . $row, $item['name']);
                            $sheet->setCellValue('F' . $row, $item['kontingen']);
                        }
                        $row++;
                    }
                }

                $sheet->getStyle("A5:{$last_col}" . ($row - 1))->getBorders()->getAllBorders()->setBorderStyle(PHPExcel_Style_Border::BORDER_THIN);

                // Tanda Tangan
                if ($ttd_show) {
                    $row += 2;
                    $c_left = 'B';
                    $c_right = ($is_all) ? 'F' : 'E';
                    $sheet->setCellValue($c_left . $row, !empty($event['ttd_left_header']) ? $event['ttd_left_header'] : 'Mengetahui,');
                    $sheet->setCellValue($c_right . $row, (!empty($event['ttd_right_date_prefix']) ? $event['ttd_right_date_prefix'] : 'Ditetapkan pada: ') . $tanggal_ttd);
                    $row++;
                    $sheet->setCellValue($c_left . $row, !empty($event['ttd_left_title']) ? $event['ttd_left_title'] : 'Ketua Panitia Pelaksana');
                    $sheet->setCellValue($c_right . $row, !empty($event['ttd_right_title']) ? $event['ttd_right_title'] : 'Technical Delegate (TD)');
                    $sheet->getStyle("{$c_left}" . ($row - 1) . ":{$c_right}{$row}")->getFont()->setBold(true);

                    $row += 4;
                    $sheet->setCellValue($c_left . $row, !empty($event['ttd_left_name']) ? $event['ttd_left_name'] : '( ............................................ )');
                    $sheet->setCellValue($c_right . $row, !empty($event['ttd_right_name']) ? $event['ttd_right_name'] : '( ............................................ )');
                    $sheet->getStyle("{$c_left}{$row}:{$c_right}{$row}")->getFont()->setBold(true);
                }

                if ($stamp_show) {
                    $row += 2;
                    $sheet->mergeCells("A{$row}:{$last_col}{$row}");
                    $sheet->setCellValue('A' . $row, $stamp_text);
                    $sheet->getStyle('A' . $row)->applyFromArray([
                        'font' => ['italic' => true, 'size' => 8, 'color' => ['rgb' => '64748B'], 'name' => 'Consolas'],
                        'alignment' => ['horizontal' => PHPExcel_Style_Alignment::HORIZONTAL_CENTER]
                    ]);
                }
            }

            $excel->setActiveSheetIndex(0);
            $filename = 'Daftar_Juara_Pemasalan' . $kat_label . $gnd_label . '_' . $event_name_clean . '.xls';
        } else {
            // ==========================================
            // EXCEL VERSI 1: PRESTASI (PER KELAS)
            // ==========================================
            $excel->setActiveSheetIndex(0);
            $sheet = $excel->getActiveSheet();
            $sheet->setTitle('Rekap Juara');

            // Set column widths
            $sheet->getColumnDimension('A')->setWidth(6);
            $sheet->getColumnDimension('B')->setWidth(20);
            $sheet->getColumnDimension('C')->setWidth(25);
            $sheet->getColumnDimension('D')->setWidth(35);
            $sheet->getColumnDimension('E')->setWidth(35);
            $sheet->getColumnDimension('F')->setWidth(35);
            $sheet->getColumnDimension('G')->setWidth(35);
            $sheet->getColumnDimension('H')->setWidth(16);

            // Header Title
            $sheet->setCellValue('A1', strtoupper($event['title'] ?? 'TURNAMEN PENCAK SILAT'));
            $sub_header = strtoupper($event['tagline'] ?? 'DAFTAR REKAPITULASI JUARA (1, 2, DAN 3 BERSAMA)');
            if ($selected_kategori !== 'ALL') {
                $sub_header .= ' - KATEGORI: ' . strtoupper($selected_kategori);
            }
            if ($selected_gender !== 'ALL') {
                $sub_header .= ' (' . strtoupper($selected_gender) . ')';
            }
            $sheet->setCellValue('A2', $sub_header);
            $sheet->setCellValue('A3', 'Dicetak: ' . date('d-m-Y H:i:s') . ' WIB &bull; Versi Prestasi');
            $sheet->mergeCells('A1:H1');
            $sheet->mergeCells('A2:H2');
            $sheet->mergeCells('A3:H3');

            $sheet->getStyle('A1')->getFont()->setSize(14)->setBold(true);
            $sheet->getStyle('A2')->getFont()->setSize(11)->setBold(true);
            $sheet->getStyle('A3')->getFont()->setSize(9)->setItalic(true);

            // Table Header
            $row = 5;
            $headers = ['NO', 'KATEGORI', 'KELAS / NOMOR', 'JUARA 1 (EMAS)', 'JUARA 2 (PERAK)', 'JUARA 3 BERSAMA (1)', 'JUARA 3 BERSAMA (2)', 'STATUS'];
            $cols = ['A', 'B', 'C', 'D', 'E', 'F', 'G', 'H'];
            foreach ($headers as $idx => $h) {
                $sheet->setCellValue($cols[$idx] . $row, $h);
            }
            $sheet->getStyle("A$row:H$row")->getFont()->setBold(true);
            $sheet->getStyle("A$row:H$row")->getFill()->setFillType(PHPExcel_Style_Fill::FILL_SOLID)->getStartColor()->setRGB('1E40AF');
            $sheet->getStyle("A$row:H$row")->getFont()->getColor()->setRGB('FFFFFF');

            $no = 1;
            $row++;
            foreach ($rekap_data['all_classes'] as $cls) {
                $j1_text = !empty($cls['juara_1']) ? ($cls['juara_1']['name'] . ' (' . $cls['juara_1']['kontingen'] . ')') : '-';
                $j2_text = !empty($cls['juara_2']) ? ($cls['juara_2']['name'] . ' (' . $cls['juara_2']['kontingen'] . ')') : '-';
                $j3_1_text = !empty($cls['juara_3'][0]) ? ($cls['juara_3'][0]['name'] . ' (' . $cls['juara_3'][0]['kontingen'] . ')') : '-';
                $j3_2_text = !empty($cls['juara_3'][1]) ? ($cls['juara_3'][1]['name'] . ' (' . $cls['juara_3'][1]['kontingen'] . ')') : '-';

                $sheet->setCellValue('A' . $row, $no++);
                $sheet->setCellValue('B' . $row, $cls['kategori']);
                $sheet->setCellValue('C' . $row, $cls['class_label']);
                $sheet->setCellValue('D' . $row, $j1_text);
                $sheet->setCellValue('E' . $row, $j2_text);
                $sheet->setCellValue('F' . $row, $j3_1_text);
                $sheet->setCellValue('G' . $row, $j3_2_text);
                $sheet->setCellValue('H' . $row, $cls['status_note'] ?? $cls['status']);

                $row++;
            }

            // Border styling
            $sheet->getStyle("A5:H" . ($row - 1))->getBorders()->getAllBorders()->setBorderStyle(PHPExcel_Style_Border::BORDER_THIN);

            if ($ttd_show) {
                $row += 2;
                $sheet->setCellValue('B' . $row, !empty($event['ttd_left_header']) ? $event['ttd_left_header'] : 'Mengetahui,');
                $sheet->setCellValue('G' . $row, (!empty($event['ttd_right_date_prefix']) ? $event['ttd_right_date_prefix'] : 'Ditetapkan pada: ') . $tanggal_ttd);
                $row++;
                $sheet->setCellValue('B' . $row, !empty($event['ttd_left_title']) ? $event['ttd_left_title'] : 'Ketua Panitia Pelaksana');
                $sheet->setCellValue('G' . $row, !empty($event['ttd_right_title']) ? $event['ttd_right_title'] : 'Technical Delegate (TD)');
                $sheet->getStyle('B' . ($row - 1) . ':G' . $row)->getFont()->setBold(true);

                $row += 4;
                $sheet->setCellValue('B' . $row, !empty($event['ttd_left_name']) ? $event['ttd_left_name'] : '( ............................................ )');
                $sheet->setCellValue('G' . $row, !empty($event['ttd_right_name']) ? $event['ttd_right_name'] : '( ............................................ )');
                $sheet->getStyle('B' . $row . ':G' . $row)->getFont()->setBold(true);
            }

            if ($stamp_show) {
                $row += 2;
                $sheet->mergeCells('A' . $row . ':H' . $row);
                $sheet->setCellValue('A' . $row, $stamp_text);
                $sheet->getStyle('A' . $row)->applyFromArray([
                    'font' => ['italic' => true, 'size' => 8, 'color' => ['rgb' => '64748B'], 'name' => 'Consolas'],
                    'alignment' => ['horizontal' => PHPExcel_Style_Alignment::HORIZONTAL_CENTER]
                ]);
            }

            $filename = 'Daftar_Juara_Prestasi' . $kat_label . $gnd_label . '_' . $event_name_clean . '.xls';
        }

        header('Content-Type: application/vnd.ms-excel; charset=UTF-8');
        header('Content-Disposition: attachment;filename="' . $filename . '"');
        header('Cache-Control: max-age=0');

        $objWriter = PHPExcel_IOFactory::createWriter($excel, 'Excel5');
        $objWriter->save('php://output');
        exit;
    }

    /**
     * Export Klasemen Medali ke Excel dengan Kop Surat Resmi & Rekap per Kategori
     */
    public function export_rekap_medali()
    {
        if (ob_get_level()) ob_end_clean();

        $this->load->model('RekapSkorModel', 'rekap_mod');
        $event_id = (int)$this->turnamen_id;
        $event = $this->build_event_array();

        $raw_jenjang = $this->input->get('jenjang');
        $raw_jenis   = $this->input->get('jenis');
        $raw_kategori = $this->input->get('kategori');

        if (!empty($raw_kategori) && empty($raw_jenjang) && empty($raw_jenis)) {
            list($selected_jenjang, $selected_jenis) = $this->rekap_mod->normalize_filter_params($raw_kategori, 'ALL');
        } else {
            list($selected_jenjang, $selected_jenis) = $this->rekap_mod->normalize_filter_params($raw_jenjang, $raw_jenis);
        }

        // Teks Judul Klasifikasi
        $custom_map = $this->rekap_mod->get_custom_categories_map($event_id);
        $j_label = $this->rekap_mod->format_jenjang_filter_label($selected_jenjang);
        if ($selected_jenis === 'ALL') {
            $p_label = 'SEMUA PERTANDINGAN';
        } elseif ($selected_jenis === 'JURUS') {
            $p_label = 'JURUS (SENI)';
        } elseif ($selected_jenis === 'TANDING') {
            $p_label = 'TANDING';
        } else {
            $p_label = strtoupper(isset($custom_map[$selected_jenis]['name']) ? $custom_map[$selected_jenis]['name'] : $selected_jenis);
        }
        if ($selected_jenjang === 'ALL' && $selected_jenis === 'ALL') {
            $kat_text = 'KESELURUHAN (OVERALL)';
            $sheet_title = 'Overall';
        } elseif ($selected_jenjang !== 'ALL' && $selected_jenis === 'ALL') {
            $kat_text = 'JENJANG ' . strtoupper($j_label) . ' (SEMUA PERTANDINGAN)';
            $sheet_title = is_array($selected_jenjang) ? 'Rekap Terpilih' : mb_substr($j_label, 0, 30);
        } elseif ($selected_jenjang === 'ALL' && $selected_jenis !== 'ALL') {
            $kat_text = 'SEMUA JENJANG - ' . $p_label;
            $sheet_title = $p_label;
        } else {
            $kat_text = 'JENJANG ' . strtoupper($j_label) . ' - ' . $p_label;
            $sheet_title = is_array($selected_jenjang) ? 'Rekap Terpilih ' . $selected_jenis : mb_substr($j_label . ' ' . $selected_jenis, 0, 30);
        }

        include_once APPPATH . 'third_party/PHPExcel/PHPExcel.php';
        $excel = new PHPExcel();

        // 1. Sheet Utama (Sesuai Jenjang / Jenis yang Difilter)
        $excel->setActiveSheetIndex(0);
        $sheet0 = $excel->getActiveSheet();
        $medal_tally = $this->rekap_mod->get_medal_tally($event_id, $selected_jenjang, $selected_jenis);
        $this->build_excel_medal_sheet($sheet0, $event, $medal_tally, $kat_text, $sheet_title);

        // 2. Hanya jika parameter all_sheets=1 diminta, tambahkan Sheet untuk masing-masing Jenjang
        $include_all_sheets = ($this->input->get('all_sheets') === '1');
        if ($include_all_sheets) {
            $sheet_sub_list = [];
            if ($selected_jenjang === 'ALL') {
                $sheet_sub_list = $this->rekap_mod->get_declared_jenjang_list($event_id);
            } elseif (is_array($selected_jenjang)) {
                $sheet_sub_list = $selected_jenjang;
            }

            if (!empty($sheet_sub_list)) {
                $sheet_idx = 1;
                foreach ($sheet_sub_list as $jenj) {
                    $jenj_tally = $this->rekap_mod->get_medal_tally($event_id, $jenj, $selected_jenis);
                    if (!empty($jenj_tally)) {
                        $sheet_jenj = $excel->createSheet($sheet_idx++);
                        $jenj_name = $this->rekap_mod->get_jenjang_label($jenj);
                        $sub_title = 'Jenjang ' . $jenj_name . ($selected_jenis !== 'ALL' ? ' (' . $selected_jenis . ')' : '');
                        $this->build_excel_medal_sheet($sheet_jenj, $event, $jenj_tally, 'JENJANG ' . strtoupper($jenj_name), mb_substr($sub_title, 0, 30));
                    }
                }

                // Jika Jenis juga ALL, tambahkan Sheet Khusus Tanding, Jurus, dan Kategori Custom
                if ($selected_jenis === 'ALL') {
                    $tanding_tally = $this->rekap_mod->get_medal_tally($event_id, 'ALL', 'TANDING');
                    if (!empty($tanding_tally)) {
                        $sheet_tanding = $excel->createSheet($sheet_idx++);
                        $this->build_excel_medal_sheet($sheet_tanding, $event, $tanding_tally, 'SEMUA JENJANG - KATEGORI TANDING', 'Semua Tanding');
                    }

                    $jurus_tally = $this->rekap_mod->get_medal_tally($event_id, 'ALL', 'JURUS');
                    if (!empty($jurus_tally)) {
                        $sheet_jurus = $excel->createSheet($sheet_idx++);
                        $this->build_excel_medal_sheet($sheet_jurus, $event, $jurus_tally, 'SEMUA JENJANG - KATEGORI JURUS (SENI)', 'Semua Jurus');
                    }

                    foreach ($custom_map as $c_code => $c_info) {
                        $c_tally = $this->rekap_mod->get_medal_tally($event_id, 'ALL', $c_code);
                        if (!empty($c_tally)) {
                            $sheet_c = $excel->createSheet($sheet_idx++);
                            $this->build_excel_medal_sheet($sheet_c, $event, $c_tally, 'SEMUA JENJANG - KATEGORI ' . strtoupper($c_info['name']), mb_substr($c_info['name'], 0, 30));
                        }
                    }
                }

                $excel->setActiveSheetIndex(0);
            }
        }

        $event_name_clean = !empty($event['title']) ? preg_replace('/[^A-Za-z0-9_\-]/', '_', trim($event['title'])) : 'Turnamen';
        $event_name_clean = preg_replace('/_+/', '_', trim($event_name_clean, '_'));
        $kat_label = preg_replace('/[^A-Za-z0-9_\-]/', '_', trim($sheet_title));
        $filename = "Rekap_Medali_" . $kat_label . "_" . $event_name_clean . ".xls";

        header('Content-Type: application/vnd.ms-excel');
        header('Content-Disposition: attachment;filename="' . $filename . '"');
        header('Cache-Control: max-age=0');

        $objWriter = PHPExcel_IOFactory::createWriter($excel, 'Excel5');
        $objWriter->save('php://output');
        exit;
    }

    /**
     * Helper untuk membuat Sheet Excel Rekap Medali dengan Kop Surat Resmi
     */
    private function build_excel_medal_sheet($sheet, $event, $medal_tally, $kat_title, $sheet_title = 'Klasemen')
    {
        $safe_title = preg_replace('/[\\\\\/*?:\\[\\]]/', '', $sheet_title);
        $sheet->setTitle(substr($safe_title ?: 'Klasemen', 0, 31));

        // Format Lebar Kolom
        $sheet->getColumnDimension('A')->setWidth(14);
        $sheet->getColumnDimension('B')->setWidth(38);
        $sheet->getColumnDimension('C')->setWidth(16);
        $sheet->getColumnDimension('D')->setWidth(16);
        $sheet->getColumnDimension('E')->setWidth(18);
        $sheet->getColumnDimension('F')->setWidth(18);

        // Pasang Logo Kiri (jika ada)
        $logo_left_path = '';
        if (!empty($event['logo_left']) && file_exists(FCPATH . ltrim($event['logo_left'], '/'))) {
            $logo_left_path = FCPATH . ltrim($event['logo_left'], '/');
        } elseif (!empty($event['logo_left']) && file_exists(FCPATH . 'assets/img/logos/' . $event['logo_left'])) {
            $logo_left_path = FCPATH . 'assets/img/logos/' . $event['logo_left'];
        } elseif (file_exists(FCPATH . 'assets/img/logo.png')) {
            $logo_left_path = FCPATH . 'assets/img/logo.png';
        }

        if ($logo_left_path && file_exists($logo_left_path)) {
            $draw_l = new PHPExcel_Worksheet_Drawing();
            $draw_l->setName('Logo Kiri');
            $draw_l->setPath($logo_left_path);
            $draw_l->setCoordinates('A1');
            $draw_l->setHeight(65);
            $draw_l->setOffsetX(10);
            $draw_l->setOffsetY(5);
            $draw_l->setWorksheet($sheet);
        }

        // Pasang Logo Kanan (jika ada)
        $logo_right_path = '';
        if (!empty($event['logo_right']) && file_exists(FCPATH . ltrim($event['logo_right'], '/'))) {
            $logo_right_path = FCPATH . ltrim($event['logo_right'], '/');
        } elseif (!empty($event['logo_right']) && file_exists(FCPATH . 'assets/img/logos/' . $event['logo_right'])) {
            $logo_right_path = FCPATH . 'assets/img/logos/' . $event['logo_right'];
        } elseif (file_exists(FCPATH . 'assets/img/logo2.png')) {
            $logo_right_path = FCPATH . 'assets/img/logo2.png';
        }

        if ($logo_right_path && file_exists($logo_right_path)) {
            $draw_r = new PHPExcel_Worksheet_Drawing();
            $draw_r->setName('Logo Kanan');
            $draw_r->setPath($logo_right_path);
            $draw_r->setCoordinates('F1');
            $draw_r->setHeight(65);
            $draw_r->setOffsetX(20);
            $draw_r->setOffsetY(5);
            $draw_r->setWorksheet($sheet);
        }

        // KOP SURAT RESMI DI EXCEL (Tanpa PANITIA PELAKSANA)
        $sheet->getRowDimension(1)->setRowHeight(26);
        $sheet->getRowDimension(2)->setRowHeight(20);
        $sheet->getRowDimension(3)->setRowHeight(6);

        $sheet->setCellValue('A1', strtoupper($event['title'] ?? 'TURNAMEN PENCAK SILAT'));
        $sheet->setCellValue('A2', strtoupper($event['tagline'] ?? ''));

        $sheet->mergeCells('A1:F1');
        $sheet->mergeCells('A2:F2');

        $sheet->getStyle('A1')->getFont()->setSize(14)->setBold(true)->getColor()->setRGB('0F172A');
        $sheet->getStyle('A2')->getFont()->setSize(11)->setBold(true)->getColor()->setRGB('1D4ED8');

        $sheet->getStyle('A1:A2')->getAlignment()->setHorizontal(PHPExcel_Style_Alignment::HORIZONTAL_CENTER);
        $sheet->getStyle('A1:A2')->getAlignment()->setVertical(PHPExcel_Style_Alignment::VERTICAL_CENTER);

        // Garis Pembatas Kop Surat (Double Border)
        $sheet->getStyle('A3:F3')->applyFromArray([
            'borders' => [
                'bottom' => ['style' => PHPExcel_Style_Border::BORDER_DOUBLE, 'color' => ['rgb' => '000000']]
            ]
        ]);

        // JUDUL LAPORAN & REKAP KATEGORI
        date_default_timezone_set('Asia/Jakarta');
        $bulan_indo = [
            1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
            5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
            9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember'
        ];
        $waktu_cetak = date('d') . ' ' . $bulan_indo[(int)date('m')] . ' ' . date('Y, H:i') . ' WIB';
        $tanggal_ttd = date('d') . ' ' . $bulan_indo[(int)date('m')] . ' ' . date('Y');

        $sheet->setCellValue('A5', 'REKAPITULASI PEROLEHAN MEDALI KONTINGEN');
        $sheet->setCellValue('A6', 'KATEGORI: ' . strtoupper($kat_title));
        $sheet->setCellValue('A7', 'Dicetak pada: ' . $waktu_cetak);

        $sheet->mergeCells('A5:F5');
        $sheet->mergeCells('A6:F6');
        $sheet->mergeCells('A7:F7');

        $sheet->getStyle('A5')->getFont()->setSize(12)->setBold(true)->getColor()->setRGB('1E3A8A');
        $sheet->getStyle('A6')->getFont()->setSize(11)->setBold(true)->getColor()->setRGB('0F172A');
        $sheet->getStyle('A7')->getFont()->setSize(9)->setItalic(true)->getColor()->setRGB('64748B');

        $sheet->getStyle('A5:A7')->getAlignment()->setHorizontal(PHPExcel_Style_Alignment::HORIZONTAL_CENTER);

        // HEADER TABEL (Baris 9)
        $r = 9;
        $sheet->getRowDimension($r)->setRowHeight(26);
        $headers = [
            'A' => 'PERINGKAT',
            'B' => 'KONTINGEN / TIM',
            'C' => 'EMAS (GOLD)',
            'D' => 'PERAK (SILVER)',
            'E' => 'PERUNGGU (BRONZE)',
            'F' => 'TOTAL MEDALI'
        ];

        foreach ($headers as $col => $text) {
            $sheet->setCellValue($col . $r, $text);
            $sheet->getStyle($col . $r)->applyFromArray([
                'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF'], 'size' => 10],
                'fill' => ['type' => PHPExcel_Style_Fill::FILL_SOLID, 'color' => ['rgb' => '1E3A8A']],
                'alignment' => [
                    'horizontal' => PHPExcel_Style_Alignment::HORIZONTAL_CENTER,
                    'vertical' => PHPExcel_Style_Alignment::VERTICAL_CENTER
                ],
                'borders' => ['allborders' => ['style' => PHPExcel_Style_Border::BORDER_THIN]]
            ]);
        }

        // DATA BARIS
        $r++;
        if (!empty($medal_tally)) {
            foreach ($medal_tally as $item) {
                $sheet->getRowDimension($r)->setRowHeight(22);
                $sheet->setCellValue('A' . $r, $item['rank']);
                $sheet->setCellValue('B' . $r, $item['kontingen']);
                $sheet->setCellValue('C' . $r, $item['gold']);
                $sheet->setCellValue('D' . $r, $item['silver']);
                $sheet->setCellValue('E' . $r, $item['bronze']);
                $sheet->setCellValue('F' . $r, $item['total']);

                $row_style = [
                    'borders' => ['allborders' => ['style' => PHPExcel_Style_Border::BORDER_THIN]],
                    'alignment' => ['vertical' => PHPExcel_Style_Alignment::VERTICAL_CENTER]
                ];

                if ($item['rank'] == 1) {
                    $row_style['fill'] = ['type' => PHPExcel_Style_Fill::FILL_SOLID, 'color' => ['rgb' => 'FEFCE8']];
                } elseif ($item['rank'] == 2) {
                    $row_style['fill'] = ['type' => PHPExcel_Style_Fill::FILL_SOLID, 'color' => ['rgb' => 'F8FAFC']];
                } elseif ($item['rank'] == 3) {
                    $row_style['fill'] = ['type' => PHPExcel_Style_Fill::FILL_SOLID, 'color' => ['rgb' => 'FFFBEB']];
                }

                $sheet->getStyle('A' . $r . ':F' . $r)->applyFromArray($row_style);
                $sheet->getStyle('A' . $r)->getAlignment()->setHorizontal(PHPExcel_Style_Alignment::HORIZONTAL_CENTER);
                $sheet->getStyle('B' . $r)->getFont()->setBold(true);
                $sheet->getStyle('C' . $r . ':F' . $r)->getAlignment()->setHorizontal(PHPExcel_Style_Alignment::HORIZONTAL_CENTER);
                $sheet->getStyle('F' . $r)->getFont()->setBold(true);
                $r++;
            }

            // TOTAL KESELURUHAN
            $tot_gold = array_sum(array_column($medal_tally, 'gold'));
            $tot_silver = array_sum(array_column($medal_tally, 'silver'));
            $tot_bronze = array_sum(array_column($medal_tally, 'bronze'));
            $tot_all = $tot_gold + $tot_silver + $tot_bronze;

            $sheet->getRowDimension($r)->setRowHeight(26);
            $sheet->setCellValue('A' . $r, '-');
            $sheet->setCellValue('B' . $r, 'TOTAL KESELURUHAN');
            $sheet->setCellValue('C' . $r, $tot_gold);
            $sheet->setCellValue('D' . $r, $tot_silver);
            $sheet->setCellValue('E' . $r, $tot_bronze);
            $sheet->setCellValue('F' . $r, $tot_all);

            $sheet->getStyle('A' . $r . ':F' . $r)->applyFromArray([
                'font' => ['bold' => true, 'size' => 11],
                'fill' => ['type' => PHPExcel_Style_Fill::FILL_SOLID, 'color' => ['rgb' => 'E2E8F0']],
                'borders' => ['allborders' => ['style' => PHPExcel_Style_Border::BORDER_MEDIUM]],
                'alignment' => ['vertical' => PHPExcel_Style_Alignment::VERTICAL_CENTER]
            ]);
            $sheet->getStyle('A' . $r)->getAlignment()->setHorizontal(PHPExcel_Style_Alignment::HORIZONTAL_CENTER);
            $sheet->getStyle('C' . $r . ':F' . $r)->getAlignment()->setHorizontal(PHPExcel_Style_Alignment::HORIZONTAL_CENTER);
            $r++;
        }

        // TANDA TANGAN PENGESAHAN DARI CONFIG
        $stamp_text = !empty($event['stamp_text']) ? $event['stamp_text'] : 'generate by system : pencak silat scoring dan var 818_project IPSI JATENG  @2026';
        $stamp_show = !isset($event['stamp_show']) || $event['stamp_show'] == 1;

        $ttd_show = !isset($event['ttd_show']) || $event['ttd_show'] == 1;
        $ttd_left_header = !empty($event['ttd_left_header']) ? $event['ttd_left_header'] : 'Mengetahui,';
        $ttd_left_title = !empty($event['ttd_left_title']) ? $event['ttd_left_title'] : 'Ketua Panitia Pelaksana';
        $ttd_left_name = !empty($event['ttd_left_name']) ? $event['ttd_left_name'] : '( ............................................ )';

        $ttd_right_date_prefix = !empty($event['ttd_right_date_prefix']) ? $event['ttd_right_date_prefix'] : 'Ditetapkan pada: ';
        $ttd_right_title = !empty($event['ttd_right_title']) ? $event['ttd_right_title'] : 'Technical Delegate (TD)';
        $ttd_right_name = !empty($event['ttd_right_name']) ? $event['ttd_right_name'] : '( ............................................ )';

        if ($ttd_show) {
            $r += 2;
            $sheet->setCellValue('B' . $r, $ttd_left_header);
            $sheet->setCellValue('E' . $r, $ttd_right_date_prefix . $tanggal_ttd);
            $r++;
            $sheet->setCellValue('B' . $r, $ttd_left_title);
            $sheet->setCellValue('E' . $r, $ttd_right_title);
            $sheet->getStyle('B' . ($r - 1) . ':E' . $r)->getFont()->setBold(true);

            $r += 4;
            $sheet->setCellValue('B' . $r, $ttd_left_name);
            $sheet->setCellValue('E' . $r, $ttd_right_name);
            $sheet->getStyle('B' . $r . ':E' . $r)->getFont()->setBold(true);
        }

        if ($stamp_show) {
            // STAMP KECIL RESMI DI BAGIAN BAWAH DOKUMEN
            $r += 2;
            $sheet->mergeCells('A' . $r . ':F' . $r);
            $sheet->setCellValue('A' . $r, $stamp_text);
            $sheet->getStyle('A' . $r)->applyFromArray([
                'font' => ['italic' => true, 'size' => 8, 'color' => ['rgb' => '64748B'], 'name' => 'Consolas'],
                'alignment' => ['horizontal' => PHPExcel_Style_Alignment::HORIZONTAL_CENTER]
            ]);
        }
    }

    /**
     * Helper internal untuk menyiapkan konteks filter & label export Data Partai & Hasil Pertandingan
     */
    private function _resolve_rekap_partai_context()
    {
        $event_id = (int)$this->turnamen_id;
        $event    = $this->build_event_array();

        $raw_jenjang  = $this->input->get('jenjang');
        $raw_jenis    = $this->input->get('jenis');
        $raw_kategori = $this->input->get('kategori');

        if (!empty($raw_kategori) && empty($raw_jenjang) && empty($raw_jenis)) {
            list($selected_jenjang, $selected_jenis) = $this->rekap_mod->normalize_filter_params($raw_kategori, 'ALL');
        } else {
            list($selected_jenjang, $selected_jenis) = $this->rekap_mod->normalize_filter_params($raw_jenjang, $raw_jenis);
        }

        $is_custom_jenjang    = is_array($selected_jenjang);
        $jenjang_query_str    = $is_custom_jenjang ? implode(',', $selected_jenjang) : $selected_jenjang;
        $jenjang_filter_label = $this->rekap_mod->format_jenjang_filter_label($selected_jenjang);
        $custom_map           = $this->rekap_mod->get_custom_categories_map($event_id);

        if ($selected_jenis === 'ALL') {
            $p_label = 'SEMUA PERTANDINGAN';
        } elseif ($selected_jenis === 'JURUS') {
            $p_label = 'JURUS (SENI)';
        } elseif ($selected_jenis === 'TANDING') {
            $p_label = 'TANDING';
        } else {
            $p_label = strtoupper(isset($custom_map[$selected_jenis]['name']) ? $custom_map[$selected_jenis]['name'] : $selected_jenis);
        }

        if ($selected_jenjang === 'ALL' && $selected_jenis === 'ALL') {
            $kat_text    = 'KESELURUHAN (OVERALL)';
            $sheet_title = 'Overall';
        } elseif ($selected_jenjang !== 'ALL' && $selected_jenis === 'ALL') {
            $kat_text    = 'JENJANG ' . strtoupper($jenjang_filter_label) . ' (SEMUA PERTANDINGAN)';
            $sheet_title = $is_custom_jenjang ? 'Rekap Terpilih' : mb_substr($jenjang_filter_label, 0, 30);
        } elseif ($selected_jenjang === 'ALL' && $selected_jenis !== 'ALL') {
            $kat_text    = 'SEMUA JENJANG - ' . $p_label;
            $sheet_title = $p_label;
        } else {
            $kat_text    = 'JENJANG ' . strtoupper($jenjang_filter_label) . ' - ' . $p_label;
            $sheet_title = $is_custom_jenjang ? 'Rekap Terpilih ' . $selected_jenis : mb_substr($jenjang_filter_label . ' ' . $selected_jenis, 0, 30);
        }

        $rekap_list = $this->rekap_mod->get_rekap_list($event_id, $selected_jenjang, $selected_jenis);

        $raw_sort = strtolower(trim((string)$this->input->get('sort')));
        $allowed_sorts = ['partai_asc', 'partai_desc', 'kelas'];
        $selected_sort = in_array($raw_sort, $allowed_sorts, true) ? $raw_sort : 'partai_asc';

        if (!empty($rekap_list) && ($selected_sort === 'partai_asc' || $selected_sort === 'partai_desc')) {
            usort($rekap_list, function($a, $b) use ($selected_sort) {
                $na = (int)preg_replace('/[^0-9]/', '', (string)($a['competition_no'] ?? '0'));
                $nb = (int)preg_replace('/[^0-9]/', '', (string)($b['competition_no'] ?? '0'));
                if ($na !== $nb) {
                    return ($selected_sort === 'partai_desc') ? ($nb - $na) : ($na - $nb);
                }
                $sa = (string)($a['competition_no'] ?? '');
                $sb = (string)($b['competition_no'] ?? '');
                $cmp = strnatcasecmp($sa, $sb);
                if ($cmp !== 0) {
                    return ($selected_sort === 'partai_desc') ? -$cmp : $cmp;
                }
                return ((int)($a['id'] ?? 0)) - ((int)($b['id'] ?? 0));
            });
        }

        return [
            'event_id'              => $event_id,
            'event'                 => $event,
            'selected_jenjang'      => $selected_jenjang,
            'selected_jenis'        => $selected_jenis,
            'selected_sort'         => $selected_sort,
            'is_custom_jenjang'     => $is_custom_jenjang,
            'jenjang_query_str'     => $jenjang_query_str,
            'jenjang_filter_label'  => $jenjang_filter_label,
            'custom_categories_map' => $custom_map,
            'jenjang_list'          => $this->rekap_mod->get_declared_jenjang_list($event_id),
            'kat_text'              => $kat_text,
            'sheet_title'           => $sheet_title,
            'rekap_list'            => $rekap_list,
        ];
    }

    /**
     * Format satu baris data partai untuk kebutuhan export Excel / PDF
     */
    private function _format_partai_export_fields($row)
    {
        $dec = $row['declared_info'] ?? null;
        if (!$dec) {
            $dec = $this->rekap_mod->format_declared_class($row['kategori'] ?? '', $row['kelas'] ?? '', $row['gender'] ?? '');
        }

        $jenis_text = ($dec['jenis'] === 'JURUS') ? 'Jurus' : (($dec['jenis'] === 'TANDING') ? 'Tanding' : ($dec['jenis_label'] ?? $dec['jenis']));
        $kelas_full = trim($dec['kelas_label'] . ' ' . $dec['gender_label']);
        if (!empty($row['pool']) && $row['pool'] !== '-') {
            $kelas_full .= ' (Pool ' . $row['pool'] . ')';
        }

        $m_type_raw = strtoupper(trim((string)($row['match_type'] ?? '')));
        if (strpos($m_type_raw, 'SEMI') !== false) {
            $babak_text = 'Semi Final';
        } elseif (strpos($m_type_raw, 'FINAL') !== false && strpos($m_type_raw, 'PEREMPAT') === false && strpos($m_type_raw, 'PERDELAPAN') === false) {
            $babak_text = 'Final';
        } elseif (strpos($m_type_raw, 'PEREMPAT') !== false || strpos($m_type_raw, 'QUARTER') !== false) {
            $babak_text = 'Perempat Final';
        } elseif (strpos($m_type_raw, 'PERDELAPAN') !== false || strpos($m_type_raw, '16') !== false) {
            $babak_text = 'Perdelapan Final';
        } else {
            $babak_text = (!empty($row['match_type']) && $row['match_type'] !== '-') ? $row['match_type'] : 'Babak Penyisihan';
        }

        $blue_medal = !empty($row['blue_gold']) ? 'EMAS' : (!empty($row['blue_silver']) ? 'PERAK' : (!empty($row['blue_bronze']) ? 'PERUNGGU' : ''));
        $red_medal  = !empty($row['red_gold']) ? 'EMAS' : (!empty($row['red_silver']) ? 'PERAK' : (!empty($row['red_bronze']) ? 'PERUNGGU' : ''));

        $has_scores = ($row['blue_score'] !== null && $row['blue_score'] !== '' && $row['red_score'] !== null && $row['red_score'] !== '');
        $wb = trim((string)($row['win_by'] ?? ''));
        $extracted_score = null;
        if (!$has_scores && preg_match('/(?:Score|Skor)?\s*(-?\d+(?:\.\d+)?)\s*(?:[-–—:]|\s-\s)\s*(-?\d+(?:\.\d+)?)/iu', $wb, $m_sc)) {
            $extracted_score = ['blue' => $m_sc[1], 'red' => $m_sc[2]];
        }
        $display_blue = $has_scores ? $row['blue_score'] : ($extracted_score ? $extracted_score['blue'] : null);
        $display_red  = $has_scores ? $row['red_score']  : ($extracted_score ? $extracted_score['red']  : null);

        $extra_note = '';
        if (!empty($wb) && !preg_match('/^(?:Score|Skor)?\s*-?\d+(?:\.\d+)?\s*(?:[-–—:]|\s-\s)\s*-?\d+(?:\.\d+)?$/iu', $wb) && strcasecmp($wb, 'Skor') !== 0 && strcasecmp($wb, '-') !== 0) {
            $extra_note = $wb;
        }

        if ($display_blue !== null && $display_red !== null) {
            $skor_text = $display_blue . ' - ' . $display_red . ($extra_note !== '' ? ' (' . $extra_note . ')' : '');
        } elseif ($display_blue !== null) {
            $skor_text = (string)$display_blue . ($extra_note !== '' ? ' (' . $extra_note . ')' : '');
        } elseif ($extra_note !== '') {
            $skor_text = $extra_note;
        } else {
            $skor_text = '-';
        }

        return [
            'partai'           => '#' . (string)($row['competition_no'] ?? '-'),
            'partai_raw'       => (string)($row['competition_no'] ?? '-'),
            'jenjang'          => $dec['jenjang_label'],
            'jenis'            => $jenis_text,
            'kelas'            => $kelas_full,
            'babak'            => $babak_text,
            'blue_name'        => (string)($row['blue_name'] ?? '-'),
            'blue_kontingen'   => (string)($row['blue_kontingen'] ?? '-'),
            'blue_medal'       => $blue_medal,
            'blue_struck'      => !empty($row['blue_struck']),
            'blue_score'       => $display_blue,
            'red_name'         => !empty($row['red_name']) ? (string)$row['red_name'] : 'BYE',
            'red_kontingen'    => !empty($row['red_name']) ? (string)($row['red_kontingen'] ?? '-') : '',
            'red_medal'        => $red_medal,
            'red_struck'       => !empty($row['red_struck']),
            'red_score'        => $display_red,
            'extra_note'       => $extra_note,
            'skor'             => $skor_text,
            'winner_name'      => (string)($row['winner_name'] ?? '-'),
            'winner_kontingen' => (string)($row['winner_kontingen'] ?? ''),
            'winner_side'      => strtoupper(trim((string)($row['winner_side'] ?? ''))),
            'status_bagan'     => !empty($row['bracket_updated']) ? 'Bagan Terupdate' : 'Rekap Medali',
        ];
    }

    /**
     * Export Data Partai & Hasil Scoring Pertandingan ke Excel
     */
    public function export_rekap_partai()
    {
        if (ob_get_level()) ob_end_clean();

        $ctx        = $this->_resolve_rekap_partai_context();
        $event      = $ctx['event'];
        $rekap_list = $ctx['rekap_list'];

        include_once APPPATH . 'third_party/PHPExcel/PHPExcel.php';
        $excel = new PHPExcel();
        $excel->setActiveSheetIndex(0);
        $sheet = $excel->getActiveSheet();

        $safe_title = preg_replace('/[\\\\\/*?:\\[\\]]/', '', $ctx['sheet_title']);
        $sheet->setTitle(substr('Partai ' . ($safe_title ?: 'All'), 0, 31));

        $col_widths = [
            'A' => 10,
            'B' => 16,
            'C' => 36,
            'D' => 30,
            'E' => 36,
            'F' => 13,
            'G' => 13,
        ];
        foreach ($col_widths as $col => $w) {
            $sheet->getColumnDimension($col)->setWidth($w);
        }

        // Logo Kiri & Kanan
        $logo_left_path = '';
        if (!empty($event['logo_left']) && file_exists(FCPATH . ltrim($event['logo_left'], '/'))) {
            $logo_left_path = FCPATH . ltrim($event['logo_left'], '/');
        } elseif (!empty($event['logo_left']) && file_exists(FCPATH . 'assets/img/logos/' . $event['logo_left'])) {
            $logo_left_path = FCPATH . 'assets/img/logos/' . $event['logo_left'];
        } elseif (file_exists(FCPATH . 'assets/img/logo.png')) {
            $logo_left_path = FCPATH . 'assets/img/logo.png';
        }
        if ($logo_left_path && file_exists($logo_left_path)) {
            $draw_l = new PHPExcel_Worksheet_Drawing();
            $draw_l->setName('Logo Kiri');
            $draw_l->setPath($logo_left_path);
            $draw_l->setCoordinates('A1');
            $draw_l->setHeight(58);
            $draw_l->setOffsetX(8);
            $draw_l->setOffsetY(4);
            $draw_l->setWorksheet($sheet);
        }

        $logo_right_path = '';
        if (!empty($event['logo_right']) && file_exists(FCPATH . ltrim($event['logo_right'], '/'))) {
            $logo_right_path = FCPATH . ltrim($event['logo_right'], '/');
        } elseif (!empty($event['logo_right']) && file_exists(FCPATH . 'assets/img/logos/' . $event['logo_right'])) {
            $logo_right_path = FCPATH . 'assets/img/logos/' . $event['logo_right'];
        } elseif (file_exists(FCPATH . 'assets/img/logo2.png')) {
            $logo_right_path = FCPATH . 'assets/img/logo2.png';
        }
        if ($logo_right_path && file_exists($logo_right_path)) {
            $draw_r = new PHPExcel_Worksheet_Drawing();
            $draw_r->setName('Logo Kanan');
            $draw_r->setPath($logo_right_path);
            $draw_r->setCoordinates('G1');
            $draw_r->setHeight(58);
            $draw_r->setOffsetX(8);
            $draw_r->setOffsetY(4);
            $draw_r->setWorksheet($sheet);
        }

        // Kop Surat
        $sheet->getRowDimension(1)->setRowHeight(26);
        $sheet->getRowDimension(2)->setRowHeight(20);
        $sheet->getRowDimension(3)->setRowHeight(6);

        $sheet->setCellValue('A1', strtoupper($event['title'] ?? 'TURNAMEN PENCAK SILAT'));
        $sheet->setCellValue('A2', strtoupper($event['tagline'] ?? ''));
        $sheet->mergeCells('A1:G1');
        $sheet->mergeCells('A2:G2');
        $sheet->getStyle('A1')->getFont()->setSize(14)->setBold(true)->getColor()->setRGB('0F172A');
        $sheet->getStyle('A2')->getFont()->setSize(11)->setBold(true)->getColor()->setRGB('1D4ED8');
        $sheet->getStyle('A1:A2')->getAlignment()->setHorizontal(PHPExcel_Style_Alignment::HORIZONTAL_CENTER);
        $sheet->getStyle('A1:A2')->getAlignment()->setVertical(PHPExcel_Style_Alignment::VERTICAL_CENTER);
        $sheet->getStyle('A3:G3')->applyFromArray([
            'borders' => [
                'bottom' => ['style' => PHPExcel_Style_Border::BORDER_DOUBLE, 'color' => ['rgb' => '000000']]
            ]
        ]);

        date_default_timezone_set('Asia/Jakarta');
        $bulan_indo = [
            1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
            5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
            9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember'
        ];
        $waktu_cetak = date('d') . ' ' . $bulan_indo[(int)date('m')] . ' ' . date('Y, H:i') . ' WIB';

        $sheet->setCellValue('A5', 'DATA PARTAI & HASIL PERTANDINGAN');
        $sheet->setCellValue('A6', 'KATEGORI: ' . strtoupper($ctx['kat_text']) . ' (' . count($rekap_list) . ' Partai)');
        $sheet->setCellValue('A7', 'Dicetak pada: ' . $waktu_cetak . '   |   Keterangan: Highlight & Tebal = Menang, Coret & Abu-abu = Kalah');
        $sheet->mergeCells('A5:G5');
        $sheet->mergeCells('A6:G6');
        $sheet->mergeCells('A7:G7');
        $sheet->getStyle('A5')->getFont()->setSize(12)->setBold(true)->getColor()->setRGB('1E3A8A');
        $sheet->getStyle('A6')->getFont()->setSize(10)->setBold(true)->getColor()->setRGB('0F172A');
        $sheet->getStyle('A7')->getFont()->setSize(9)->setItalic(true)->getColor()->setRGB('64748B');
        $sheet->getStyle('A5:A7')->getAlignment()->setHorizontal(PHPExcel_Style_Alignment::HORIZONTAL_CENTER);

        // Header Tabel (Baris 9)
        $r_head = 9;
        $sheet->getRowDimension($r_head)->setRowHeight(26);
        $headers = [
            'A' => ['text' => 'PARTAI',           'bg' => 'FFFFFF', 'color' => '000000'],
            'B' => ['text' => 'BABAK',            'bg' => 'FFFFFF', 'color' => '000000'],
            'C' => ['text' => 'BIRU',             'bg' => '0070C0', 'color' => 'FFFFFF'],
            'D' => ['text' => 'KATEGORI / KELAS', 'bg' => 'FFFFFF', 'color' => '000000'],
            'E' => ['text' => 'MERAH',            'bg' => 'FF0000', 'color' => 'FFFFFF'],
            'F' => ['text' => 'NILAI',            'bg' => '8DB4E2', 'color' => '000000'],
            'G' => ['text' => 'NILAI',            'bg' => 'E67C73', 'color' => '000000'],
        ];
        foreach ($headers as $col => $cfg) {
            $cell = $col . $r_head;
            $sheet->setCellValue($cell, $cfg['text']);
            $sheet->getStyle($cell)->applyFromArray([
                'font' => ['bold' => true, 'color' => ['rgb' => $cfg['color']], 'size' => 11],
                'fill' => ['type' => PHPExcel_Style_Fill::FILL_SOLID, 'color' => ['rgb' => $cfg['bg']]],
                'alignment' => [
                    'horizontal' => PHPExcel_Style_Alignment::HORIZONTAL_CENTER,
                    'vertical' => PHPExcel_Style_Alignment::VERTICAL_CENTER
                ],
                'borders' => [
                    'allborders' => ['style' => PHPExcel_Style_Border::BORDER_MEDIUM, 'color' => ['rgb' => '000000']]
                ]
            ]);
        }

        $medal_styles = [
            'EMAS'     => ['bg' => 'FEF08A', 'color' => '854D0E'],
            'PERAK'    => ['bg' => 'E2E8F0', 'color' => '334155'],
            'PERUNGGU' => ['bg' => 'FED7AA', 'color' => '9A3412'],
        ];

        $r = 10;
        if (!empty($rekap_list)) {
            foreach ($rekap_list as $row) {
                $f = $this->_format_partai_export_fields($row);
                $r1 = $r;
                $r2 = $r + 1;

                $sheet->getRowDimension($r1)->setRowHeight(22);
                $sheet->getRowDimension($r2)->setRowHeight(21);

                $blue_won  = ($f['winner_side'] === 'BLUE');
                $red_won   = ($f['winner_side'] === 'RED');
                $blue_lost = $red_won || $f['blue_struck'];
                $red_lost  = $blue_won || $f['red_struck'];

                $sheet->setCellValue('A' . $r1, $f['partai_raw']);
                $sheet->mergeCells("A{$r1}:A{$r2}");
                $sheet->getStyle("A{$r1}")->getFont()->setSize(10)->setBold(true);

                $sheet->setCellValue('B' . $r1, $f['babak']);
                $sheet->getStyle("B{$r1}")->getFont()->setSize(10);
                if (!empty($f['extra_note'])) {
                    $sheet->setCellValue('B' . $r2, $f['extra_note']);
                    $sheet->getStyle("B{$r2}")->getFont()->setSize(8)->setItalic(true)->getColor()->setRGB('475569');
                } else {
                    $sheet->mergeCells("B{$r1}:B{$r2}");
                }

                $blue_label = strtoupper($f['blue_name']);
                $sheet->setCellValue('C' . $r1, $blue_won ? '★ ' . $blue_label : $blue_label);
                $sheet->setCellValue('C' . $r2, strtoupper($f['blue_kontingen']));

                $kelas_header = '(' . strtoupper($f['jenjang']) . ') ' . strtoupper($f['kelas']);
                $sheet->setCellValue('D' . $r1, $kelas_header);
                $sheet->setCellValue('D' . $r2, strtoupper($f['jenis']));
                $sheet->getStyle("D{$r1}")->getFont()->setSize(9);
                $sheet->getStyle("D{$r2}")->getFont()->setSize(10)->setBold(true);

                $red_label = strtoupper($f['red_name']);
                $sheet->setCellValue('E' . $r1, $red_won ? '★ ' . $red_label : $red_label);
                $sheet->setCellValue('E' . $r2, strtoupper($f['red_kontingen']));

                $blue_score_val = ($f['blue_score'] !== null && $f['blue_score'] !== '') ? $f['blue_score'] : '';
                $sheet->setCellValue('F' . $r1, $blue_score_val);
                if ($f['blue_medal'] !== '') {
                    $sheet->setCellValue('F' . $r2, $f['blue_medal']);
                } else {
                    $sheet->mergeCells("F{$r1}:F{$r2}");
                }

                $red_score_val = ($f['red_score'] !== null && $f['red_score'] !== '') ? $f['red_score'] : '';
                $sheet->setCellValue('G' . $r1, $red_score_val);
                if ($f['red_medal'] !== '') {
                    $sheet->setCellValue('G' . $r2, $f['red_medal']);
                } else {
                    $sheet->mergeCells("G{$r1}:G{$r2}");
                }

                $sheet->getStyle("A{$r1}:G{$r2}")->applyFromArray([
                    'alignment' => [
                        'horizontal' => PHPExcel_Style_Alignment::HORIZONTAL_CENTER,
                        'vertical'   => PHPExcel_Style_Alignment::VERTICAL_CENTER,
                        'wrap'       => true,
                    ],
                    'borders' => [
                        'top'        => ['style' => PHPExcel_Style_Border::BORDER_MEDIUM, 'color' => ['rgb' => '000000']],
                        'bottom'     => ['style' => PHPExcel_Style_Border::BORDER_MEDIUM, 'color' => ['rgb' => '000000']],
                        'left'       => ['style' => PHPExcel_Style_Border::BORDER_THIN,   'color' => ['rgb' => '000000']],
                        'right'      => ['style' => PHPExcel_Style_Border::BORDER_THIN,   'color' => ['rgb' => '000000']],
                        'vertical'   => ['style' => PHPExcel_Style_Border::BORDER_THIN,   'color' => ['rgb' => '000000']],
                        'horizontal' => ['style' => PHPExcel_Style_Border::BORDER_THIN,   'color' => ['rgb' => 'CBD5E1']],
                    ]
                ]);

                if ($blue_won) {
                    $sheet->getStyle("C{$r1}:C{$r2}")->applyFromArray([
                        'fill' => ['type' => PHPExcel_Style_Fill::FILL_SOLID, 'color' => ['rgb' => 'DBEAFE']],
                    ]);
                    $sheet->getStyle("C{$r1}")->getFont()->setSize(10)->setBold(true)->getColor()->setRGB('1E3A8A');
                    $sheet->getStyle("C{$r2}")->getFont()->setSize(9)->setBold(true)->getColor()->setRGB('1D4ED8');
                    $sheet->getStyle("F{$r1}")->applyFromArray([
                        'fill' => ['type' => PHPExcel_Style_Fill::FILL_SOLID, 'color' => ['rgb' => 'DBEAFE']],
                        'font' => ['bold' => true, 'size' => 11, 'color' => ['rgb' => '1E3A8A']],
                    ]);
                } elseif ($blue_lost) {
                    $sheet->getStyle("C{$r1}:C{$r2}")->applyFromArray([
                        'fill' => ['type' => PHPExcel_Style_Fill::FILL_SOLID, 'color' => ['rgb' => 'F1F5F9']],
                    ]);
                    $sheet->getStyle("C{$r1}")->getFont()->setSize(10)->setStrikethrough(true)->getColor()->setRGB('64748B');
                    $sheet->getStyle("C{$r2}")->getFont()->setSize(9)->setBold(false)->getColor()->setRGB('64748B');
                    $sheet->getStyle("F{$r1}")->applyFromArray([
                        'fill' => ['type' => PHPExcel_Style_Fill::FILL_SOLID, 'color' => ['rgb' => 'F1F5F9']],
                        'font' => ['bold' => false, 'size' => 10, 'color' => ['rgb' => '64748B']],
                    ]);
                } else {
                    $sheet->getStyle("C{$r1}")->getFont()->setSize(10);
                    $sheet->getStyle("C{$r2}")->getFont()->setSize(9)->setBold(true);
                    $sheet->getStyle("F{$r1}")->getFont()->setSize(10)->setBold(true);
                }

                if ($red_won) {
                    $sheet->getStyle("E{$r1}:E{$r2}")->applyFromArray([
                        'fill' => ['type' => PHPExcel_Style_Fill::FILL_SOLID, 'color' => ['rgb' => 'FEE2E2']],
                    ]);
                    $sheet->getStyle("E{$r1}")->getFont()->setSize(10)->setBold(true)->getColor()->setRGB('991B1B');
                    $sheet->getStyle("E{$r2}")->getFont()->setSize(9)->setBold(true)->getColor()->setRGB('B91C1C');
                    $sheet->getStyle("G{$r1}")->applyFromArray([
                        'fill' => ['type' => PHPExcel_Style_Fill::FILL_SOLID, 'color' => ['rgb' => 'FEE2E2']],
                        'font' => ['bold' => true, 'size' => 11, 'color' => ['rgb' => '991B1B']],
                    ]);
                } elseif ($red_lost) {
                    $sheet->getStyle("E{$r1}:E{$r2}")->applyFromArray([
                        'fill' => ['type' => PHPExcel_Style_Fill::FILL_SOLID, 'color' => ['rgb' => 'F1F5F9']],
                    ]);
                    $sheet->getStyle("E{$r1}")->getFont()->setSize(10)->setStrikethrough(true)->getColor()->setRGB('64748B');
                    $sheet->getStyle("E{$r2}")->getFont()->setSize(9)->setBold(false)->getColor()->setRGB('64748B');
                    $sheet->getStyle("G{$r1}")->applyFromArray([
                        'fill' => ['type' => PHPExcel_Style_Fill::FILL_SOLID, 'color' => ['rgb' => 'F1F5F9']],
                        'font' => ['bold' => false, 'size' => 10, 'color' => ['rgb' => '64748B']],
                    ]);
                } else {
                    $sheet->getStyle("E{$r1}")->getFont()->setSize(10);
                    $sheet->getStyle("E{$r2}")->getFont()->setSize(9)->setBold(true);
                    $sheet->getStyle("G{$r1}")->getFont()->setSize(10)->setBold(true);
                }

                if ($f['blue_medal'] !== '' && isset($medal_styles[$f['blue_medal']])) {
                    $ms = $medal_styles[$f['blue_medal']];
                    $sheet->getStyle("F{$r2}")->applyFromArray([
                        'fill' => ['type' => PHPExcel_Style_Fill::FILL_SOLID, 'color' => ['rgb' => $ms['bg']]],
                        'font' => ['bold' => true, 'size' => 9, 'color' => ['rgb' => $ms['color']]],
                    ]);
                }
                if ($f['red_medal'] !== '' && isset($medal_styles[$f['red_medal']])) {
                    $ms = $medal_styles[$f['red_medal']];
                    $sheet->getStyle("G{$r2}")->applyFromArray([
                        'fill' => ['type' => PHPExcel_Style_Fill::FILL_SOLID, 'color' => ['rgb' => $ms['bg']]],
                        'font' => ['bold' => true, 'size' => 9, 'color' => ['rgb' => $ms['color']]],
                    ]);
                }

                $r += 2;
            }
        } else {
            $sheet->getRowDimension($r)->setRowHeight(26);
            $sheet->setCellValue('A' . $r, 'Tidak ada data partai pertandingan untuk klasifikasi ini.');
            $sheet->mergeCells("A{$r}:G{$r}");
            $sheet->getStyle("A{$r}:G{$r}")->applyFromArray([
                'alignment' => ['horizontal' => PHPExcel_Style_Alignment::HORIZONTAL_CENTER, 'vertical' => PHPExcel_Style_Alignment::VERTICAL_CENTER],
                'borders' => ['allborders' => ['style' => PHPExcel_Style_Border::BORDER_THIN]],
                'font' => ['italic' => true, 'color' => ['rgb' => '64748B']]
            ]);
        }

        $sheet->getPageSetup()->setOrientation(PHPExcel_Worksheet_PageSetup::ORIENTATION_LANDSCAPE);
        $sheet->getPageSetup()->setPaperSize(PHPExcel_Worksheet_PageSetup::PAPERSIZE_A4);
        $sheet->getPageSetup()->setFitToWidth(1);
        $sheet->getPageSetup()->setFitToHeight(0);

        $event_name_clean = !empty($event['title']) ? preg_replace('/[^A-Za-z0-9_\-]/', '_', trim($event['title'])) : 'Turnamen';
        $event_name_clean = preg_replace('/_+/', '_', trim($event_name_clean, '_'));
        $kat_label = preg_replace('/[^A-Za-z0-9_\-]/', '_', trim($ctx['sheet_title']));
        $filename = 'Data_Partai_Hasil_' . $kat_label . '_' . $event_name_clean . '.xls';

        header('Content-Type: application/vnd.ms-excel');
        header('Content-Disposition: attachment;filename="' . $filename . '"');
        header('Cache-Control: max-age=0');

        $objWriter = PHPExcel_IOFactory::createWriter($excel, 'Excel5');
        $objWriter->save('php://output');
        exit;
    }

    /**
     * Export / Cetak Data Partai & Hasil Scoring Pertandingan ke PDF dengan Kop Surat Resmi
     */
    public function export_pdf_rekap_partai()
    {
        $ctx = $this->_resolve_rekap_partai_context();

        $formatted_rows = [];
        foreach ($ctx['rekap_list'] as $row) {
            $formatted_rows[] = $this->_format_partai_export_fields($row);
        }

        $data = $ctx;
        $data['formatted_rows'] = $formatted_rows;
        $this->load->view('admin/rekap_partai_pdf', $data);
    }
}
