<?php
defined('BASEPATH') OR exit('No direct script access allowed');

if (!function_exists('e')) {
    function e($str)
    {
        return htmlspecialchars((string)$str, ENT_QUOTES, 'UTF-8');
    }
}

if (!function_exists('tgl_indo')) {
    function tgl_indo($date)
    {
        if (empty($date) || $date === '0000-00-00') return '-';
        $bulan = array(
            1 => 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni',
            'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'
        );
        $ts = strtotime($date);
        if (!$ts) return $date;
        return date('j', $ts) . ' ' . $bulan[(int)date('n', $ts)] . ' ' . date('Y', $ts);
    }
}

if (!function_exists('nav_active')) {
    function nav_active($targets)
    {
        $CI =& get_instance();
        $uri = trim($CI->uri->uri_string(), '/');
        if (!is_array($targets)) $targets = array($targets);
        return in_array($uri, $targets, TRUE) ? 'active' : '';
    }
}

if (!function_exists('role_label')) {
    function role_label($role)
    {
        $map = array(
            'superadmin'    => 'Superadmin',
            'admin'         => 'Admin',
            'operator'      => 'Operator',
            'operator_skor' => 'Operator Skor',
            'viewer'        => 'Viewer',
        );
        return isset($map[$role]) ? $map[$role] : ucfirst($role);
    }
}

if (!function_exists('kategori_lomba_label')) {
    function kategori_lomba_label($lomba, $jenis = '')
    {
        $val = strtoupper(trim((string)$lomba));
        if ($val !== '') {
            return $val;
        }
        return (strtoupper(trim((string)$jenis)) === 'SENI') ? 'JURUS' : 'TANDING';
    }
}

if (!function_exists('normalize_jenjang')) {
    function normalize_jenjang($str, $default = '')
    {
        $val = (string)$str;
        $val = preg_replace('/^\xEF\xBB\xBF/', '', $val);
        $val = str_replace("\xC2\xA0", ' ', $val);
        $val = preg_replace('/\s+/u', ' ', trim($val));
        if ($val === '') {
            $val = trim((string)$default);
        }
        if ($val === '') {
            return '';
        }
        return function_exists('mb_strtoupper') ? mb_strtoupper($val, 'UTF-8') : strtoupper($val);
    }
}

if (!function_exists('kategori_lomba_badge_class')) {
    function kategori_lomba_badge_class($lomba)
    {
        $val = strtoupper(trim((string)$lomba));
        if ($val === '' || $val === 'TANDING') {
            return 'bg-primary-soft';
        }
        if ($val === 'JURUS' || $val === 'SENI') {
            return 'bg-blue-soft';
        }
        $palette = array(
            'bg-gold-soft',
            'bg-emerald-soft',
            'bg-purple-soft',
            'bg-teal-soft',
            'bg-indigo-soft',
        );
        $hash = abs(crc32($val));
        return $palette[$hash % count($palette)];
    }
}

if (!function_exists('event_nama_text')) {
    function event_nama_text($turnamen, $fallback = 'KEJUARAAN PENCAK SILAT', $upper = TRUE)
    {
        $b1 = (!empty($turnamen) && !empty($turnamen->nama)) ? trim((string)$turnamen->nama) : $fallback;
        $b2 = (!empty($turnamen) && !empty($turnamen->nama_baris_2)) ? trim((string)$turnamen->nama_baris_2) : '';
        $full = trim($b1 . ($b2 !== '' ? ' ' . $b2 : ''));
        return $upper ? strtoupper($full) : $full;
    }
}

if (!function_exists('event_nama_html')) {
    function event_nama_html($turnamen, $fallback = 'KEJUARAAN PENCAK SILAT', $upper = TRUE)
    {
        $b1 = (!empty($turnamen) && !empty($turnamen->nama)) ? trim((string)$turnamen->nama) : $fallback;
        $b2 = (!empty($turnamen) && !empty($turnamen->nama_baris_2)) ? trim((string)$turnamen->nama_baris_2) : '';
        if ($upper) {
            $b1 = strtoupper($b1);
            $b2 = strtoupper($b2);
        }
        $html = e($b1);
        if ($b2 !== '') {
            $html .= '<br>' . e($b2);
        }
        return $html;
    }
}

if (!function_exists('detect_dual_jurus_jenjang')) {
    function detect_dual_jurus_jenjang($partaiList)
    {
        $flags = array();
        if (!is_array($partaiList)) return array();
        foreach ($partaiList as $pt) {
            if (!isset($pt->kategori_jenis) || $pt->kategori_jenis !== 'SENI') continue;
            $jenj = strtoupper(preg_replace('/\s+/', ' ', trim((string)(isset($pt->kategori_jenjang) ? $pt->kategori_jenjang : ''))));
            $sub  = strtoupper(trim((string)(isset($pt->kategori_sub) ? $pt->kategori_sub : '')));
            $lvl  = ($sub === 'PRESTASI') ? 'PRESTASI' : 'PEMASALAN';
            if (!isset($flags[$jenj])) $flags[$jenj] = array();
            $flags[$jenj][$lvl] = TRUE;
        }
        $dual = array();
        foreach ($flags as $jenj => $lvls) {
            if (!empty($lvls['PRESTASI']) && !empty($lvls['PEMASALAN'])) {
                $dual[$jenj] = TRUE;
            }
        }
        return $dual;
    }
}

if (!function_exists('format_jurus_pool_title')) {
    function format_jurus_pool_title($pt, $totalPoolsKat = 1, $dualJurusJenjangMap = array())
    {
        $tParts = array();
        $jenj   = strtoupper(preg_replace('/\s+/', ' ', trim((string)(isset($pt->kategori_jenjang) ? $pt->kategori_jenjang : ''))));
        if (!empty($dualJurusJenjangMap[$jenj])) {
            $sub = strtoupper(trim((string)(isset($pt->kategori_sub) ? $pt->kategori_sub : '')));
            $tParts[] = ($sub === 'PRESTASI') ? 'PRESTASI' : 'PEMASALAN';
        }
        if ($jenj !== '') {
            $tParts[] = '(' . $jenj . ')';
        }
        $katTxt = trim((string)(isset($pt->kategori_nama) ? $pt->kategori_nama : ''));
        $tParts[] = strtoupper($katTxt);
        $gender = trim((string)(isset($pt->kategori_gender) ? $pt->kategori_gender : ''));
        if ($gender !== '' && stripos($katTxt, $gender) === FALSE) {
            $tParts[] = strtoupper($gender);
        }
        if ((int)$totalPoolsKat > 1) {
            $tParts[] = 'POOL ' . max(1, (int)(isset($pt->pool_no) ? $pt->pool_no : 1));
        }
        return implode(' ', $tParts);
    }
}

if (!function_exists('kop_templates_catalog')) {
    function kop_templates_catalog()
    {
        $base = array(
            'category'        => 'resmi',
            'is_dark'         => FALSE,
            'border'          => '2px solid #0f172a',
            'border_left'     => '',
            'border_right'    => '',
            'radius'          => '8px',
            'accent_height'   => '5px',
            'accent_bg'       => 'linear-gradient(90deg, #991b1b 0%, #dc2626 35%, #d97706 50%, #0f172a 65%, #1d4ed8 100%)',
            'body_bg'         => '#ffffff',
            'eyebrow_color'   => '#b91c1c',
            'eyebrow_bg'      => 'transparent',
            'eyebrow_pad'     => '0',
            'title_color'     => '#0f172a',
            'sub_color'       => '#475569',
            'divider_color'   => '#0f172a',
            'logo_bg'         => 'transparent',
            'logo_pad'        => '0',
            'logo_radius'     => '7px',
            'bottom_bar'      => 'none',
            'box_shadow'      => 'none',
            'text_align'      => 'center',
            'font_family'     => "'Segoe UI', Arial, sans-serif",
            'title_tracking'  => '0.3px',
        );

        $raw = array(
            // ================= 1. KLASIK & RESMI (8) =================
            'classic_ipsi' => array(
                'name'     => 'Klasik IPSI',
                'tag'      => 'Default',
                'category' => 'resmi',
                'desc'     => 'Putih bersih dengan aksen gradien merah-emas-biru.',
            ),
            'minimal_double' => array(
                'name'          => 'Dinas Hitam-Putih',
                'tag'           => 'Hemat Tinta',
                'category'      => 'resmi',
                'desc'          => 'Formal monokrom bergaris bawah ganda, ideal cetak B&W.',
                'border'        => 'none',
                'radius'        => '0px',
                'accent_height' => '0px',
                'accent_bg'     => 'transparent',
                'body_bg'       => '#ffffff',
                'eyebrow_color' => '#334155',
                'title_color'   => '#000000',
                'sub_color'     => '#1e293b',
                'divider_color' => '#000000',
                'bottom_bar'    => '4px double #000000',
                'font_family'   => "Georgia, 'Times New Roman', serif",
            ),
            'serif_federasi' => array(
                'name'          => 'Serif Federasi Klasik',
                'tag'           => 'Formal',
                'category'      => 'resmi',
                'desc'          => 'Tipografi serif klasik berwibawa dengan bingkai ganda.',
                'border'        => '4px double #1e293b',
                'radius'        => '4px',
                'accent_height' => '4px',
                'accent_bg'     => 'linear-gradient(90deg, #1e293b 0%, #b45309 50%, #1e293b 100%)',
                'body_bg'       => 'linear-gradient(180deg, #ffffff 0%, #f8fafc 100%)',
                'eyebrow_color' => '#92400e',
                'title_color'   => '#0f172a',
                'sub_color'     => '#475569',
                'divider_color' => '#b45309',
                'font_family'   => "Georgia, 'Times New Roman', serif",
                'title_tracking'=> '0.8px',
            ),
            'gold_prestige' => array(
                'name'          => 'Emas Prestige Piagam',
                'tag'           => 'Mewah',
                'category'      => 'resmi',
                'desc'          => 'Latar krem-emas hangat dengan bingkai ganda emas tua.',
                'border'        => '3px double #b45309',
                'radius'        => '6px',
                'accent_height' => '6px',
                'accent_bg'     => 'linear-gradient(90deg, #78350f 0%, #d97706 35%, #fbbf24 50%, #d97706 65%, #78350f 100%)',
                'body_bg'       => 'linear-gradient(180deg, #fffbeb 0%, #fef3c7 100%)',
                'eyebrow_color' => '#92400e',
                'eyebrow_bg'    => '#fde68a',
                'eyebrow_pad'   => '2px 10px',
                'title_color'   => '#451a03',
                'sub_color'     => '#78350f',
                'divider_color' => '#b45309',
                'bottom_bar'    => '2px solid #d97706',
                'font_family'   => "Georgia, 'Times New Roman', serif",
            ),
            'dinas_left_accent' => array(
                'name'          => 'Resmi Rata Kiri',
                'tag'           => 'Layout Kiri',
                'category'      => 'resmi',
                'desc'          => 'Teks rata kiri modern dengan garis vertikal merah tebal.',
                'border'        => '1.5px solid #cbd5e1',
                'border_left'   => '8px solid #b91c1c',
                'radius'        => '6px',
                'accent_height' => '0px',
                'accent_bg'     => 'transparent',
                'body_bg'       => '#ffffff',
                'eyebrow_color' => '#b91c1c',
                'title_color'   => '#0f172a',
                'sub_color'     => '#475569',
                'text_align'    => 'left',
            ),
            'navy_left_corp' => array(
                'name'          => 'Korporat Navy Kiri',
                'tag'           => 'Layout Kiri',
                'category'      => 'resmi',
                'desc'          => 'Teks rata kiri rapi dengan aksen biru tua & garis bawah.',
                'border'        => '1.5px solid #cbd5e1',
                'border_left'   => '8px solid #1e3a8a',
                'radius'        => '6px',
                'accent_height' => '0px',
                'accent_bg'     => 'transparent',
                'body_bg'       => 'linear-gradient(90deg, #eff6ff 0%, #ffffff 35%)',
                'eyebrow_color' => '#1d4ed8',
                'title_color'   => '#0f172a',
                'sub_color'     => '#334155',
                'bottom_bar'    => '2px solid #1e3a8a',
                'text_align'    => 'left',
            ),
            'emerald_nusantara' => array(
                'name'          => 'Hijau Nusantara',
                'tag'           => 'Tradisi',
                'category'      => 'resmi',
                'desc'          => 'Nuansa hijau zamrud & emas yang sejuk dan kharismatik.',
                'border'        => '2px solid #065f46',
                'radius'        => '8px',
                'accent_height' => '6px',
                'accent_bg'     => 'linear-gradient(90deg, #064e3b 0%, #059669 50%, #d97706 100%)',
                'body_bg'       => 'linear-gradient(180deg, #ecfdf5 0%, #ffffff 100%)',
                'eyebrow_color' => '#047857',
                'title_color'   => '#064e3b',
                'sub_color'     => '#334155',
                'divider_color' => '#059669',
                'bottom_bar'    => '2px solid #059669',
            ),
            'clean_minimal_pill' => array(
                'name'          => 'Minimalis Pill Badge',
                'tag'           => 'Bersih',
                'category'      => 'resmi',
                'desc'          => 'Putih ultra-bersih dengan label pil hitam elegan di atas judul.',
                'border'        => '1.5px solid #e2e8f0',
                'radius'        => '12px',
                'accent_height' => '0px',
                'accent_bg'     => 'transparent',
                'body_bg'       => '#ffffff',
                'eyebrow_color' => '#ffffff',
                'eyebrow_bg'    => '#0f172a',
                'eyebrow_pad'   => '2px 12px',
                'title_color'   => '#0f172a',
                'sub_color'     => '#64748b',
                'bottom_bar'    => '3px solid #0f172a',
            ),

            // ================= 2. PENCAK SILAT & ARENA (8) =================
            'modern_split' => array(
                'name'          => 'Arena Sudut Biru-Merah',
                'tag'           => 'Silat',
                'category'      => 'silat',
                'desc'          => 'Aksen tegas biru-merah sudut gelanggang pada latar putih.',
                'border'        => '2px solid #1e293b',
                'border_left'   => '6px solid #1d4ed8',
                'border_right'  => '6px solid #dc2626',
                'radius'        => '8px',
                'accent_height' => '6px',
                'accent_bg'     => 'linear-gradient(90deg, #1d4ed8 0%, #1d4ed8 49%, #ffffff 49%, #ffffff 51%, #dc2626 51%, #dc2626 100%)',
                'body_bg'       => 'linear-gradient(90deg, #eff6ff 0%, #ffffff 24%, #ffffff 76%, #fef2f2 100%)',
                'eyebrow_color' => '#1e3a8a',
                'title_color'   => '#0f172a',
                'sub_color'     => '#334155',
                'divider_color' => '#dc2626',
                'bottom_bar'    => '2px solid #1e293b',
            ),
            'diagonal_arena' => array(
                'name'          => 'Diagonal Gelanggang',
                'tag'           => 'Sporty',
                'category'      => 'silat',
                'desc'          => 'Pola garis miring sporty biru-gelap-merah penuh energi.',
                'is_dark'       => TRUE,
                'border'        => '2px solid #0f172a',
                'radius'        => '10px',
                'accent_height' => '5px',
                'accent_bg'     => 'linear-gradient(90deg, #3b82f6 0%, #fbbf24 50%, #ef4444 100%)',
                'body_bg'       => 'linear-gradient(120deg, #1e3a8a 0%, #0f172a 42%, #0f172a 58%, #991b1b 100%)',
                'eyebrow_color' => '#fde047',
                'eyebrow_bg'    => 'rgba(255,255,255,0.12)',
                'eyebrow_pad'   => '2px 10px',
                'title_color'   => '#ffffff',
                'sub_color'     => '#e2e8f0',
                'logo_bg'       => 'rgba(255,255,255,0.96)',
                'logo_pad'      => '4px',
                'bottom_bar'    => '3px solid #fbbf24',
                'box_shadow'    => '0 4px 16px rgba(15,23,42,0.22)',
            ),
            'garuda_tri' => array(
                'name'          => 'Merah Putih Nusantara',
                'tag'           => 'Nasional',
                'category'      => 'silat',
                'desc'          => 'Pita merah tegas di atas & putih bersih untuk kejuaraan nasional.',
                'border'        => '2px solid #991b1b',
                'radius'        => '8px',
                'accent_height' => '9px',
                'accent_bg'     => 'linear-gradient(180deg, #dc2626 0%, #dc2626 65%, #e2e8f0 65%, #ffffff 100%)',
                'body_bg'       => '#ffffff',
                'eyebrow_color' => '#ffffff',
                'eyebrow_bg'    => '#dc2626',
                'eyebrow_pad'   => '2px 10px',
                'title_color'   => '#7f1d1d',
                'sub_color'     => '#334155',
                'divider_color' => '#dc2626',
                'bottom_bar'    => '3px solid #dc2626',
            ),
            'pendekar_emas' => array(
                'name'          => 'Pendekar Hitam Emas',
                'tag'           => 'Jawara',
                'category'      => 'silat',
                'desc'          => 'Hitam pekat khas seragam silat dengan garis & teks emas.',
                'is_dark'       => TRUE,
                'border'        => '2.5px solid #d97706',
                'radius'        => '8px',
                'accent_height' => '5px',
                'accent_bg'     => 'linear-gradient(90deg, #92400e 0%, #fbbf24 50%, #92400e 100%)',
                'body_bg'       => 'repeating-linear-gradient(45deg, #09090b, #09090b 12px, #18181b 12px, #18181b 24px)',
                'eyebrow_color' => '#fbbf24',
                'title_color'   => '#fef08a',
                'sub_color'     => '#d4d4d8',
                'divider_color' => '#f59e0b',
                'logo_bg'       => 'rgba(255,255,255,0.96)',
                'logo_pad'      => '4px',
                'bottom_bar'    => '3px solid #f59e0b',
                'box_shadow'    => '0 4px 16px rgba(0,0,0,0.28)',
            ),
            'ipsi_tri_ribbon' => array(
                'name'          => 'Pita Tri-Warna IPSI',
                'tag'           => 'IPSI',
                'category'      => 'silat',
                'desc'          => 'Garis strip merah-kuning-hitam khas identitas pencak silat.',
                'border'        => '2px solid #18181b',
                'radius'        => '6px',
                'accent_height' => '9px',
                'accent_bg'     => 'linear-gradient(180deg, #dc2626 0%, #dc2626 33%, #facc15 33%, #facc15 66%, #18181b 66%, #18181b 100%)',
                'body_bg'       => '#ffffff',
                'eyebrow_color' => '#b91c1c',
                'title_color'   => '#18181b',
                'sub_color'     => '#52525b',
                'bottom_bar'    => '3px solid #18181b',
            ),
            'nusantara_terracotta' => array(
                'name'          => 'Nusantara Soga Batik',
                'tag'           => 'Budaya',
                'category'      => 'silat',
                'desc'          => 'Nuansa cokelat soga & krem budaya Jawa-Nusantara yang hangat.',
                'border'        => '2px solid #7c2d12',
                'radius'        => '8px',
                'accent_height' => '7px',
                'accent_bg'     => 'repeating-linear-gradient(90deg, #7c2d12 0, #7c2d12 18px, #d97706 18px, #d97706 24px)',
                'body_bg'       => 'linear-gradient(180deg, #fff7ed 0%, #ffedd5 100%)',
                'eyebrow_color' => '#9a3412',
                'title_color'   => '#431407',
                'sub_color'     => '#7c2d12',
                'divider_color' => '#c2410c',
                'bottom_bar'    => '2.5px solid #9a3412',
                'font_family'   => "Georgia, 'Times New Roman', serif",
            ),
            'silat_crimson_stripe' => array(
                'name'          => 'Stripes Arena Merah',
                'tag'           => 'Dinamis',
                'category'      => 'silat',
                'desc'          => 'Tekstur garis diagonal halus merah menyala bersemangat tanding.',
                'is_dark'       => TRUE,
                'border'        => '2px solid #991b1b',
                'radius'        => '10px',
                'accent_height' => '4px',
                'accent_bg'     => '#facc15',
                'body_bg'       => 'repeating-linear-gradient(-45deg, #991b1b, #991b1b 14px, #b91c1c 14px, #b91c1c 28px)',
                'eyebrow_color' => '#fef08a',
                'title_color'   => '#ffffff',
                'sub_color'     => '#fee2e2',
                'logo_bg'       => 'rgba(255,255,255,0.96)',
                'logo_pad'      => '4px',
                'bottom_bar'    => '4px solid #0f172a',
            ),
            'silat_blue_stripe' => array(
                'name'          => 'Stripes Arena Biru',
                'tag'           => 'Dinamis',
                'category'      => 'silat',
                'desc'          => 'Tekstur garis diagonal biru tanding dengan aksen emas.',
                'is_dark'       => TRUE,
                'border'        => '2px solid #1e3a8a',
                'radius'        => '10px',
                'accent_height' => '4px',
                'accent_bg'     => '#fbbf24',
                'body_bg'       => 'repeating-linear-gradient(-45deg, #1e3a8a, #1e3a8a 14px, #1d4ed8 14px, #1d4ed8 28px)',
                'eyebrow_color' => '#fde68a',
                'title_color'   => '#ffffff',
                'sub_color'     => '#dbeafe',
                'logo_bg'       => 'rgba(255,255,255,0.96)',
                'logo_pad'      => '4px',
                'bottom_bar'    => '4px solid #0f172a',
            ),

            // ================= 3. GELAP & ELEGAN (7) =================
            'dark_championship' => array(
                'name'          => 'Dark Championship',
                'tag'           => 'Elegan',
                'category'      => 'gelap',
                'desc'          => 'Latar navy gelap profesional dengan teks putih & emas.',
                'is_dark'       => TRUE,
                'border'        => '2px solid #0f172a',
                'radius'        => '10px',
                'accent_height' => '5px',
                'accent_bg'     => 'linear-gradient(90deg, #dc2626 0%, #f59e0b 50%, #2563eb 100%)',
                'body_bg'       => 'linear-gradient(135deg, #0f172a 0%, #1e293b 60%, #172554 100%)',
                'eyebrow_color' => '#fbbf24',
                'title_color'   => '#ffffff',
                'sub_color'     => '#cbd5e1',
                'divider_color' => '#fbbf24',
                'logo_bg'       => 'rgba(255,255,255,0.95)',
                'logo_pad'      => '4px',
                'bottom_bar'    => '3px solid #f59e0b',
                'box_shadow'    => '0 4px 14px rgba(15,23,42,0.18)',
            ),
            'crimson_royal' => array(
                'name'          => 'Merah Crimson Royal',
                'tag'           => 'Tegas',
                'category'      => 'gelap',
                'desc'          => 'Header marun-merah berwibawa dengan sentuhan emas.',
                'is_dark'       => TRUE,
                'border'        => '2px solid #7f1d1d',
                'radius'        => '8px',
                'accent_height' => '5px',
                'accent_bg'     => 'linear-gradient(90deg, #fbbf24 0%, #f59e0b 50%, #fbbf24 100%)',
                'body_bg'       => 'linear-gradient(135deg, #7f1d1d 0%, #991b1b 55%, #b91c1c 100%)',
                'eyebrow_color' => '#fde68a',
                'title_color'   => '#ffffff',
                'sub_color'     => '#fecaca',
                'divider_color' => '#fbbf24',
                'logo_bg'       => 'rgba(255,255,255,0.96)',
                'logo_pad'      => '4px',
                'bottom_bar'    => '3px solid #d97706',
                'box_shadow'    => '0 4px 14px rgba(127,29,29,0.18)',
            ),
            'navy_gold' => array(
                'name'          => 'Navy & Emas Prestasi',
                'tag'           => 'Prestasi',
                'category'      => 'gelap',
                'desc'          => 'Biru dongker prestisius dengan bingkai dan garis emas.',
                'is_dark'       => TRUE,
                'border'        => '2px solid #d97706',
                'radius'        => '8px',
                'accent_height' => '5px',
                'accent_bg'     => 'linear-gradient(90deg, #b45309 0%, #fbbf24 50%, #b45309 100%)',
                'body_bg'       => 'linear-gradient(135deg, #0c1e3e 0%, #1e3a8a 100%)',
                'eyebrow_color' => '#fcd34d',
                'title_color'   => '#ffffff',
                'sub_color'     => '#dbeafe',
                'divider_color' => '#f59e0b',
                'logo_bg'       => 'rgba(255,255,255,0.96)',
                'logo_pad'      => '4px',
                'bottom_bar'    => '3px solid #f59e0b',
                'box_shadow'    => '0 4px 14px rgba(30,58,138,0.18)',
            ),
            'royal_purple' => array(
                'name'          => 'Royal Ungu VIP',
                'tag'           => 'Eksklusif',
                'category'      => 'gelap',
                'desc'          => 'Latar ungu royal dengan aksen emas untuk kejuaraan bergengsi.',
                'is_dark'       => TRUE,
                'border'        => '2px solid #581c87',
                'radius'        => '10px',
                'accent_height' => '5px',
                'accent_bg'     => 'linear-gradient(90deg, #f59e0b 0%, #fde047 50%, #f59e0b 100%)',
                'body_bg'       => 'linear-gradient(135deg, #3b0764 0%, #581c87 55%, #7e22ce 100%)',
                'eyebrow_color' => '#fde047',
                'title_color'   => '#ffffff',
                'sub_color'     => '#e9d5ff',
                'divider_color' => '#fde047',
                'logo_bg'       => 'rgba(255,255,255,0.95)',
                'logo_pad'      => '4px',
                'bottom_bar'    => '3px solid #f59e0b',
                'box_shadow'    => '0 4px 14px rgba(88,28,135,0.2)',
            ),
            'emerald_dark' => array(
                'name'          => 'Zamrud Gelap VIP',
                'tag'           => 'Elegan',
                'category'      => 'gelap',
                'desc'          => 'Hijau zamrud tua mewah dengan garis emas berkilau.',
                'is_dark'       => TRUE,
                'border'        => '2px solid #064e3b',
                'radius'        => '10px',
                'accent_height' => '5px',
                'accent_bg'     => 'linear-gradient(90deg, #10b981 0%, #fbbf24 50%, #10b981 100%)',
                'body_bg'       => 'linear-gradient(135deg, #022c22 0%, #064e3b 60%, #065f46 100%)',
                'eyebrow_color' => '#6ee7b7',
                'title_color'   => '#ffffff',
                'sub_color'     => '#d1fae5',
                'divider_color' => '#fbbf24',
                'logo_bg'       => 'rgba(255,255,255,0.95)',
                'logo_pad'      => '4px',
                'bottom_bar'    => '3px solid #10b981',
            ),
            'slate_tech' => array(
                'name'          => 'Modern Slate Digital',
                'tag'           => 'Digital',
                'category'      => 'gelap',
                'desc'          => 'Abu gelap metalik dengan garis cyan terang bergaya digital.',
                'is_dark'       => TRUE,
                'border'        => '2px solid #0284c7',
                'radius'        => '10px',
                'accent_height' => '5px',
                'accent_bg'     => 'linear-gradient(90deg, #06b6d4 0%, #3b82f6 50%, #6366f1 100%)',
                'body_bg'       => 'linear-gradient(135deg, #0f172a 0%, #1e293b 50%, #334155 100%)',
                'eyebrow_color' => '#38bdf8',
                'title_color'   => '#f8fafc',
                'sub_color'     => '#cbd5e1',
                'divider_color' => '#38bdf8',
                'logo_bg'       => 'rgba(255,255,255,0.95)',
                'logo_pad'      => '4px',
                'bottom_bar'    => '3px solid #0ea5e9',
                'box_shadow'    => '0 4px 14px rgba(14,165,233,0.18)',
            ),
            'carbon_red_left' => array(
                'name'          => 'Carbon Esport Kiri',
                'tag'           => 'Layout Kiri',
                'category'      => 'gelap',
                'desc'          => 'Gelap karbon rata kiri dengan aksen neon merah menyala.',
                'is_dark'       => TRUE,
                'border'        => '1.5px solid #27272a',
                'border_left'   => '8px solid #ef4444',
                'radius'        => '8px',
                'accent_height' => '0px',
                'accent_bg'     => 'transparent',
                'body_bg'       => 'linear-gradient(125deg, #18181b 0%, #27272a 70%, #3f1d24 100%)',
                'eyebrow_color' => '#f87171',
                'title_color'   => '#ffffff',
                'sub_color'     => '#a1a1aa',
                'logo_bg'       => 'rgba(255,255,255,0.95)',
                'logo_pad'      => '4px',
                'text_align'    => 'left',
            ),

            // ================= 4. MODERN & WARNA CERAH (7) =================
            'ocean_blue' => array(
                'name'          => 'Samudra Biru Cerah',
                'tag'           => 'Segar',
                'category'      => 'modern',
                'desc'          => 'Gradien biru langit lembut dengan bingkai biru kobalt.',
                'border'        => '2px solid #0284c7',
                'radius'        => '12px',
                'accent_height' => '6px',
                'accent_bg'     => 'linear-gradient(90deg, #0369a1 0%, #0ea5e9 50%, #38bdf8 100%)',
                'body_bg'       => 'linear-gradient(180deg, #f0f9ff 0%, #ffffff 100%)',
                'eyebrow_color' => '#0284c7',
                'title_color'   => '#0c4a6e',
                'sub_color'     => '#475569',
                'bottom_bar'    => '2px solid #0ea5e9',
            ),
            'sunset_energy' => array(
                'name'          => 'Sunset Oranye Energi',
                'tag'           => 'Energik',
                'category'      => 'modern',
                'desc'          => 'Pita gradien oranye-merah cerah penuh semangat kejuaraan.',
                'border'        => '2px solid #ea580c',
                'radius'        => '12px',
                'accent_height' => '7px',
                'accent_bg'     => 'linear-gradient(90deg, #dc2626 0%, #f97316 50%, #facc15 100%)',
                'body_bg'       => 'linear-gradient(180deg, #fff7ed 0%, #ffffff 100%)',
                'eyebrow_color' => '#ffffff',
                'eyebrow_bg'    => '#ea580c',
                'eyebrow_pad'   => '2px 10px',
                'title_color'   => '#7c2d12',
                'sub_color'     => '#57534e',
                'bottom_bar'    => '2px solid #f97316',
            ),
            'teal_mint_modern' => array(
                'name'          => 'Teal Modern Bersih',
                'tag'           => 'Modern',
                'category'      => 'modern',
                'desc'          => 'Warna toska modern dengan bingkai lengkung & label pil.',
                'border'        => '2px solid #0d9488',
                'radius'        => '14px',
                'accent_height' => '6px',
                'accent_bg'     => 'linear-gradient(90deg, #0f766e 0%, #14b8a6 50%, #2dd4bf 100%)',
                'body_bg'       => 'linear-gradient(180deg, #f0fdfa 0%, #ffffff 100%)',
                'eyebrow_color' => '#ffffff',
                'eyebrow_bg'    => '#0d9488',
                'eyebrow_pad'   => '2px 10px',
                'title_color'   => '#134e4a',
                'sub_color'     => '#475569',
            ),
            'indigo_gradient' => array(
                'name'          => 'Indigo Gradien Pro',
                'tag'           => 'Gradien',
                'category'      => 'modern',
                'desc'          => 'Gradien indigo-biru modern dengan sudut membulat.',
                'is_dark'       => TRUE,
                'border'        => '2px solid #4338ca',
                'radius'        => '14px',
                'accent_height' => '4px',
                'accent_bg'     => 'linear-gradient(90deg, #38bdf8 0%, #a855f7 100%)',
                'body_bg'       => 'linear-gradient(135deg, #312e81 0%, #4338ca 50%, #2563eb 100%)',
                'eyebrow_color' => '#c7d2fe',
                'title_color'   => '#ffffff',
                'sub_color'     => '#e0e7ff',
                'logo_bg'       => 'rgba(255,255,255,0.96)',
                'logo_pad'      => '4px',
                'logo_radius'   => '10px',
            ),
            'rose_gold_soft' => array(
                'name'          => 'Rose & Emas Lembut',
                'tag'           => 'Estetik',
                'category'      => 'modern',
                'desc'          => 'Sentuhan rose-marun lembut pada latar putih kemerahan.',
                'border'        => '2px solid #be123c',
                'radius'        => '12px',
                'accent_height' => '6px',
                'accent_bg'     => 'linear-gradient(90deg, #9f1239 0%, #e11d48 50%, #f59e0b 100%)',
                'body_bg'       => 'linear-gradient(180deg, #fff1f2 0%, #ffffff 100%)',
                'eyebrow_color' => '#be123c',
                'title_color'   => '#881337',
                'sub_color'     => '#475569',
                'bottom_bar'    => '2px solid #e11d48',
            ),
            'amber_sport_left' => array(
                'name'          => 'Sporty Kuning Emas Kiri',
                'tag'           => 'Layout Kiri',
                'category'      => 'modern',
                'desc'          => 'Rata kiri bergaya turnamen olahraga dengan bar kuning-hitam.',
                'border'        => '2px solid #18181b',
                'border_left'   => '10px solid #f59e0b',
                'radius'        => '6px',
                'accent_height' => '0px',
                'accent_bg'     => 'transparent',
                'body_bg'       => 'linear-gradient(90deg, #fefce8 0%, #ffffff 40%)',
                'eyebrow_color' => '#ffffff',
                'eyebrow_bg'    => '#18181b',
                'eyebrow_pad'   => '2px 9px',
                'title_color'   => '#18181b',
                'sub_color'     => '#52525b',
                'text_align'    => 'left',
            ),
            'cyan_ribbon_topbot' => array(
                'name'          => 'Double Bar Biru-Kuning',
                'tag'           => '2-Bar',
                'category'      => 'modern',
                'desc'          => 'Garis pita tebal biru di atas & kuning emas di bawah.',
                'border'        => '1.5px solid #cbd5e1',
                'radius'        => '8px',
                'accent_height' => '8px',
                'accent_bg'     => '#1d4ed8',
                'body_bg'       => '#ffffff',
                'eyebrow_color' => '#1d4ed8',
                'title_color'   => '#0f172a',
                'sub_color'     => '#475569',
                'bottom_bar'    => '6px solid #f59e0b',
            ),
        );

        $out = array();
        foreach ($raw as $k => $cfg) {
            $out[$k] = array_merge($base, $cfg);
        }
        return $out;
    }
}

if (!function_exists('get_kop_template_key')) {
    function get_kop_template_key($turnamen = null)
    {
        $catalog = kop_templates_catalog();
        $key = '';
        if (is_object($turnamen) && !empty($turnamen->kop_template)) {
            $key = (string)$turnamen->kop_template;
        } elseif (is_array($turnamen) && !empty($turnamen['kop_template'])) {
            $key = (string)$turnamen['kop_template'];
        }
        if ($key === '' && function_exists('get_instance')) {
            $CI =& get_instance();
            if (isset($CI->active_turnamen) && !empty($CI->active_turnamen->kop_template)) {
                $key = (string)$CI->active_turnamen->kop_template;
            }
        }
        return isset($catalog[$key]) ? $key : 'classic_ipsi';
    }
}

if (!function_exists('kop_template_style_tag')) {
    function kop_template_style_tag($turnamen = null)
    {
        $catalog = kop_templates_catalog();
        $key     = get_kop_template_key($turnamen);
        if ($key === 'classic_ipsi' || !isset($catalog[$key])) {
            return '';
        }
        $t = $catalog[$key];
        $logoRule = ($t['logo_bg'] !== 'transparent')
            ? "background: {$t['logo_bg']} !important; border-radius: {$t['logo_radius']} !important; padding: {$t['logo_pad']} !important;"
            : '';
        $eyebrowPill = ($t['eyebrow_bg'] !== 'transparent')
            ? "display: inline-block !important; background: {$t['eyebrow_bg']} !important; padding: {$t['eyebrow_pad']} !important; border-radius: 999px !important; margin-bottom: 3px !important;"
            : '';
        $alignRule = ($t['text_align'] === 'left')
            ? "text-align: left !important; padding-left: 6px !important;"
            : '';

        $css = "\n<style id=\"kop-template-theme\" data-template=\"" . e($key) . "\">\n"
            . "/* Kop Header Template: " . e($t['name']) . " */\n"
            . ".kop, .kb-kop, .rpt-kop, .jadwal-kop {\n"
            . "  border: {$t['border']} !important;\n"
            . ($t['border_left'] !== '' ? "  border-left: {$t['border_left']} !important;\n" : "")
            . ($t['border_right'] !== '' ? "  border-right: {$t['border_right']} !important;\n" : "")
            . "  border-radius: {$t['radius']} !important;\n"
            . "  background: {$t['body_bg']} !important;\n"
            . "  box-shadow: {$t['box_shadow']} !important;\n"
            . "  font-family: {$t['font_family']} !important;\n"
            . "}\n"
            . ".kop-accent, .kb-kop-accent, .rpt-kop-accent, .jadwal-kop-accent, .dk-kop-accent, .sn-kop-accent, .tb-kop-accent, .ts-kop-accent {\n"
            . "  height: {$t['accent_height']} !important;\n"
            . "  background: {$t['accent_bg']} !important;\n"
            . "}\n"
            . ".kop-body, .kb-kop-body, .rpt-kop-body, .jadwal-kop-body, .dk-kop, .sn-kop, .tb-kop, .ts-kop {\n"
            . "  background: {$t['body_bg']} !important;\n"
            . "  font-family: {$t['font_family']} !important;\n"
            . ($t['bottom_bar'] !== 'none' ? "  border-bottom: {$t['bottom_bar']} !important;\n" : "")
            . "}\n"
            . ($alignRule !== '' ? ".kop-center, .kb-kop-center, .rpt-kop-center, .jadwal-kop-center, .dk-kop-center, .sn-kop-center, .tb-kop-center, .ts-kop-center { {$alignRule} }\n" : "")
            . ($t['text_align'] === 'left' ? ".jadwal-kop-divider, .rpt-kop-divider { margin-left: 0 !important; }\n" : "")
            . ".kop-eyebrow, .kb-kop-eyebrow, .rpt-kop-eyebrow, .jadwal-kop-eyebrow {\n"
            . "  color: {$t['eyebrow_color']} !important;\n"
            . ($eyebrowPill !== '' ? "  {$eyebrowPill}\n" : "")
            . "}\n"
            . ".kop-title, .kb-kop-title, .rpt-kop-title, .jadwal-kop-title, .dk-kop-event, .sn-kop-event, .tb-kop-event, .ts-kop-event {\n"
            . "  color: {$t['title_color']} !important;\n"
            . "  letter-spacing: {$t['title_tracking']} !important;\n"
            . "}\n"
            . ".kop-meta, .kb-kop-meta, .rpt-kop-meta, .rpt-kop-submeta, .jadwal-kop-sub, .jadwal-kop-meta, .dk-kop-sub, .sn-kop-sub, .sn-kop-hint, .tb-kop-sub, .ts-kop-sub {\n"
            . "  color: {$t['sub_color']} !important;\n"
            . "}\n"
            . ".rpt-kop-divider::before, .rpt-kop-divider::after, .jadwal-kop-divider::before, .jadwal-kop-divider::after {\n"
            . "  background: {$t['divider_color']} !important;\n"
            . "}\n"
            . ".jadwal-kop-diamond, .rpt-kop-diamond {\n"
            . "  background: {$t['eyebrow_color']} !important;\n"
            . "}\n"
            . ".kop-surat-table {\n"
            . "  background: {$t['body_bg']} !important;\n"
            . "  border: {$t['border']} !important;\n"
            . ($t['border_left'] !== '' ? "  border-left: {$t['border_left']} !important;\n" : "")
            . ($t['border_right'] !== '' ? "  border-right: {$t['border_right']} !important;\n" : "")
            . "  border-radius: {$t['radius']} !important;\n"
            . "  font-family: {$t['font_family']} !important;\n"
            . "  padding: 8px 12px !important;\n"
            . "}\n"
            . ".kop-surat-table .kop-title { color: {$t['title_color']} !important; }\n"
            . ".kop-surat-table .kop-tagline { color: {$t['eyebrow_color']} !important; }\n"
            . ($logoRule !== '' ? ".kop-logo, .kb-kop-logo, .rpt-kop-logo, .jadwal-kop-logo, .dk-kop-logo, .sn-kop-logo, .tb-kop-logo, .ts-kop-logo { {$logoRule} }\n" : "")
            . "</style>\n";

        return $css;
    }
}
