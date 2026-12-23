<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Log_aksi extends Admin_Controller
{
    public function index()
    {
        $event_filter = trim((string)$this->input->get('event', TRUE));
        $filters = array(
            'username' => $this->is_superadmin ? trim((string)$this->input->get('username', TRUE)) : '',
            'aksi'     => trim((string)$this->input->get('aksi', TRUE)),
            'dari'     => trim((string)$this->input->get('dari', TRUE)),
            'hingga'   => trim((string)$this->input->get('hingga', TRUE)),
            'event'    => $event_filter,
        );

        $query_filters = $filters;
        $query_tid     = null;

        if ($this->is_superadmin) {
            // Super Admin: melihat seluruh log dari semua user & semua event
            if ($event_filter === 'global') {
                $query_filters['event'] = 'global';
            } elseif (ctype_digit($event_filter) && (int)$event_filter > 0) {
                $query_tid = (int)$event_filter;
                $query_filters['strict_turnamen'] = TRUE;
            }
        } else {
            // Selain Super Admin: hanya boleh melihat log miliknya sendiri
            $query_filters['user_id'] = (int)$this->current_user->id;
            if ($event_filter === 'global') {
                $query_filters['event'] = 'global';
            } elseif (ctype_digit($event_filter) && (int)$event_filter > 0) {
                $tid = (int)$event_filter;
                if (in_array($tid, $this->accessible_turnamen_ids, TRUE)) {
                    $query_tid = $tid;
                    $query_filters['strict_turnamen'] = TRUE;
                }
            }
        }

        // Daftar event untuk dropdown filter
        $filter_events = array();
        foreach ($this->all_turnamen as $t) {
            if ($this->is_superadmin || in_array((int)$t->id, $this->accessible_turnamen_ids, TRUE)) {
                $filter_events[] = $t;
            }
        }

        $data['page_title']    = $this->is_superadmin ? 'Log Aksi (Semua User & Event)' : 'Log Aksi Saya';
        $data['filters']       = $filters;
        $data['filter_events'] = $filter_events;
        $data['rows']          = $this->Log_model->get_recent($query_tid, 200, $query_filters);
        $this->render('admin/log_aksi', $data);
    }
}
