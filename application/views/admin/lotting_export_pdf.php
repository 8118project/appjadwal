<?php
$bulanShort = array(1=>'JAN',2=>'FEB',3=>'MAR',4=>'APR',5=>'MEI',6=>'JUN',7=>'JUL',8=>'AGU',9=>'SEP',10=>'OKT',11=>'NOV',12=>'DES');
$tglRange = '';
if (!empty($active_turnamen->tanggal_mulai)) {
    $ts1 = strtotime($active_turnamen->tanggal_mulai);
    $ts2 = !empty($active_turnamen->tanggal_selesai) ? strtotime($active_turnamen->tanggal_selesai) : $ts1;
    if ($ts1 && $ts2) {
        if (date('Y-m', $ts1) === date('Y-m', $ts2)) {
            $d1 = (int)date('j', $ts1);
            $d2 = (int)date('j', $ts2);
            $tglRange = ($d1 === $d2)
                ? ($d1 . ' ' . $bulanShort[(int)date('n', $ts2)] . ' ' . date('Y', $ts2))
                : ($d1 . ' - ' . $d2 . ' ' . $bulanShort[(int)date('n', $ts2)] . ' ' . date('Y', $ts2));
        } else {
            $tglRange = date('j', $ts1) . ' ' . $bulanShort[(int)date('n', $ts1)] . ' - ' . date('j', $ts2) . ' ' . $bulanShort[(int)date('n', $ts2)] . ' ' . date('Y', $ts2);
        }
    }
}
$eventNama     = event_nama_text($active_turnamen);
$eventNamaHtml = event_nama_html($active_turnamen);
$eventTempat = !empty($active_turnamen->tempat) ? strtoupper($active_turnamen->tempat) : '';
$eventSub    = trim($eventTempat . ($eventTempat && $tglRange ? ' • ' : '') . $tglRange);
$logoLeft    = !empty($active_turnamen->logo_1) ? base_url($active_turnamen->logo_1) : '';
$logoRight   = !empty($active_turnamen->logo_2) ? base_url($active_turnamen->logo_2) : (!empty($active_turnamen->logo_3) ? base_url($active_turnamen->logo_3) : '');

$splitSlotLabel = function($label) {
    $raw = trim((string)$label);
    if ($raw === '' || stripos($raw, 'BYE') === 0 || stripos($raw, 'Pemenang ') === 0 || stripos($raw, 'Menunggu') === 0) {
        return array($raw, '');
    }
    if (substr($raw, -1) === ')') {
        $depth = 0;
        $openPos = -1;
        for ($i = strlen($raw) - 1; $i >= 0; $i--) {
            $ch = $raw[$i];
            if ($ch === ')') $depth++;
            elseif ($ch === '(') {
                $depth--;
                if ($depth === 0) {
                    $openPos = $i;
                    break;
                }
            }
        }
        if ($openPos > 0) {
            $nama = trim(substr($raw, 0, $openPos));
            $kont = trim(substr($raw, $openPos + 1, -1));
            if ($nama !== '' && $kont !== '') {
                return array($nama, $kont);
            }
        }
    }
    return array($raw, '');
};

$katPesertaMap = array();
foreach ($kategori as $kItem) {
    $katPesertaMap[(int)$kItem->id] = (int)$kItem->total_peserta;
}

$byKat = array();
foreach ($partai as $p) {
    $kid = (int)$p->kategori_id;
    if (!isset($byKat[$kid])) {
        $byKat[$kid] = array(
            'nama'           => $p->kategori_nama,
            'jenjang'        => $p->kategori_jenjang,
            'gender'         => $p->kategori_gender,
            'jenis'          => $p->kategori_jenis,
            'kategori_lomba' => isset($p->kategori_lomba) ? $p->kategori_lomba : '',
            'is_pool_seni'   => ($p->sudut_merah_label === 'Penampilan Seni'),
            'pools'          => array(),
            'total_partai'   => 0,
            'total_peserta'  => isset($katPesertaMap[$kid]) ? $katPesertaMap[$kid] : 0,
            'peserta_ids'    => array(),
            'round_counts'   => array(),
        );
    }
    $pno = max(1, (int)$p->pool_no);
    if (!isset($byKat[$kid]['pools'][$pno])) {
        $byKat[$kid]['pools'][$pno] = array();
    }
    $byKat[$kid]['pools'][$pno][] = $p;
    $byKat[$kid]['total_partai']++;

    if (!empty($p->sudut_biru_id))  $byKat[$kid]['peserta_ids'][(int)$p->sudut_biru_id] = TRUE;
    if (!empty($p->sudut_merah_id)) $byKat[$kid]['peserta_ids'][(int)$p->sudut_merah_id] = TRUE;

    if (!$byKat[$kid]['is_pool_seni']) {
        $baseBabak = trim(preg_replace('/\s+Pool\s+\d+$/i', '', (string)$p->babak));
        $rKey = (int)$p->babak_order . '|' . strtoupper($baseBabak);
        if (!isset($byKat[$kid]['round_counts'][$rKey])) {
            $byKat[$kid]['round_counts'][$rKey] = array(
                'order' => (int)$p->babak_order,
                'label' => strtoupper($baseBabak),
                'count' => 0,
            );
        }
        $byKat[$kid]['round_counts'][$rKey]['count']++;
    }
}
foreach ($byKat as $kid => &$kData) {
    if ($kData['total_peserta'] <= 0) {
        $kData['total_peserta'] = count($kData['peserta_ids']);
    }
    if (!empty($kData['round_counts'])) {
        uasort($kData['round_counts'], function($a, $b) {
            return $a['order'] <=> $b['order'];
        });
    }
}
unset($kData);
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<title><?= e($file_slug) ?></title>
<?php $initOrient = (isset($orient) && $orient === 'portrait') ? 'portrait' : 'landscape'; ?>
<style id="pageOrientStyle">
  @page { size: A4 <?= $initOrient ?>; margin: 8mm; }
</style>
<style>
  * { box-sizing: border-box; }
  body {
    font-family: 'Segoe UI', Arial, Helvetica, sans-serif;
    margin: 0;
    padding: 16px;
    background: #eef2f7;
    color: #0f172a;
    -webkit-print-color-adjust: exact;
    print-color-adjust: exact;
  }
  .pdf-toolbar {
    max-width: 297mm;
    margin: 0 auto 12px;
    padding: 10px 14px;
    background: #0f172a;
    color: #ffffff;
    border-radius: 8px;
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    justify-content: space-between;
    gap: 12px;
    font-size: 13px;
  }
  body.orient-portrait .pdf-toolbar,
  body.orient-portrait .bagan-sheet {
    max-width: 210mm;
  }
  .orient-switch {
    display: inline-flex;
    background: #1e293b;
    border: 1px solid #334155;
    border-radius: 6px;
    padding: 2px;
    gap: 2px;
  }
  .orient-btn {
    border: none;
    background: transparent;
    color: #cbd5e1;
    padding: 5px 11px;
    border-radius: 4px;
    font-size: 12px;
    font-weight: 600;
    cursor: pointer;
  }
  .orient-btn.is-active {
    background: #2563eb;
    color: #ffffff;
  }
  .pdf-btn {
    border: none;
    border-radius: 6px;
    padding: 7px 14px;
    font-size: 12.5px;
    font-weight: 700;
    cursor: pointer;
    text-decoration: none;
    display: inline-flex;
    align-items: center;
    gap: 6px;
  }
  .pdf-btn-primary { background: #dc2626; color: #ffffff; }
  .pdf-btn-light { background: #334155; color: #ffffff; }

  .bagan-sheet {
    max-width: 297mm;
    margin: 0 auto 18px;
    background: #ffffff;
    padding: 10mm;
    box-shadow: 0 4px 18px rgba(15, 23, 42, 0.12);
    border-radius: 6px;
  }
  .kop {
    border: 2px solid #0f172a;
    border-radius: 6px;
    overflow: hidden;
    margin-bottom: 10px;
  }
  .kop-accent {
    height: 5px;
    background: linear-gradient(90deg, #991b1b 0%, #dc2626 35%, #d97706 50%, #0f172a 65%, #1e3a8a 100%);
  }
  .kop-body {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 14px;
    padding: 8px 16px;
  }
  .kop-logo {
    width: 60px;
    min-width: 60px;
    height: 56px;
    display: flex;
    align-items: center;
    justify-content: center;
  }
  .kop-logo img {
    max-width: 100%;
    max-height: 100%;
    object-fit: contain;
  }
  .kop-center { flex: 1; text-align: center; }
  .kop-eyebrow {
    font-size: 10px;
    font-weight: 800;
    letter-spacing: 1.4px;
    color: #b91c1c;
    text-transform: uppercase;
  }
  .kop-title {
    font-size: 15.5px;
    font-weight: 800;
    color: #0f172a;
    margin: 2px 0;
  }
  .kop-sub {
    font-size: 10.5px;
    font-weight: 600;
    color: #475569;
  }
  .kat-head {
    background: linear-gradient(135deg, #f8fafc 0%, #eff6ff 100%);
    border: 1px solid #cbd5e1;
    border-top: 3px solid #1d4ed8;
    border-radius: 6px;
    padding: 8px 12px;
    margin-bottom: 12px;
    display: flex;
    flex-wrap: wrap;
    justify-content: space-between;
    align-items: center;
    gap: 8px;
  }
  .kat-head-title {
    font-size: 13.5px;
    font-weight: 800;
    color: #0f172a;
  }
  .kat-badges {
    display: flex;
    flex-wrap: wrap;
    gap: 5px;
    margin-top: 4px;
  }
  .kbadge {
    display: inline-block;
    font-size: 10px;
    font-weight: 700;
    padding: 2px 8px;
    border-radius: 999px;
    background: #ffffff;
    border: 1px solid #cbd5e1;
    color: #334155;
  }
  .kbadge-putra { background: #eff6ff; border-color: #93c5fd; color: #1d4ed8; }
  .kbadge-putri { background: #fff1f2; border-color: #fda4af; color: #be123c; }
  .kbadge-count { background: #ecfdf5; border-color: #6ee7b7; color: #047857; }

  /* Bracket Tree */
  .bracket-scale-wrap {
    width: 100%;
    overflow-x: auto;
    padding: 6px 4px 10px;
  }
  .ipsi-bracket-tree {
    display: flex;
    align-items: stretch;
    gap: 36px;
    min-width: max-content;
  }
  .ipsi-round {
    display: flex;
    flex-direction: column;
    width: 235px;
    flex-shrink: 0;
  }
  .ipsi-round-title {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 6px;
    font-size: 10.5px;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: 0.5px;
    color: #ffffff;
    background: #475569;
    padding: 5px 10px;
    border-radius: 6px;
    margin-bottom: 12px;
  }
  .ipsi-round-title.round-final { background: #1d4ed8; }
  .ipsi-round-title.round-semi  { background: #6d28d9; }
  .ipsi-round-title.round-qf    { background: #b91c1c; }
  .ipsi-round-count {
    font-size: 9.5px;
    padding: 1px 6px;
    border-radius: 999px;
    background: rgba(255,255,255,0.22);
  }
  .ipsi-round-body {
    flex: 1;
    display: flex;
    flex-direction: column;
  }
  .ipsi-slot-wrap {
    flex: 1;
    display: flex;
    align-items: center;
    position: relative;
    padding: 6px 0;
    min-height: 82px;
  }
  .ipsi-slot-wrap.is-bye-spacer .bracket-match-card { visibility: hidden; }
  .ipsi-slot-wrap.has-out-top::after {
    content: '';
    position: absolute;
    right: -18px;
    top: 50%;
    width: 18px;
    height: 50%;
    border-top: 2px solid #94a3b8;
    border-right: 2px solid #94a3b8;
    border-top-right-radius: 4px;
  }
  .ipsi-slot-wrap.has-out-bot::after {
    content: '';
    position: absolute;
    right: -18px;
    bottom: 50%;
    width: 18px;
    height: 50%;
    border-bottom: 2px solid #94a3b8;
    border-right: 2px solid #94a3b8;
    border-bottom-right-radius: 4px;
  }
  .ipsi-slot-wrap.has-in::before {
    content: '';
    position: absolute;
    left: -18px;
    top: 50%;
    width: 18px;
    height: 0;
    border-top: 2px solid #94a3b8;
  }
  .bracket-match-card {
    width: 100%;
    background: #ffffff;
    border: 1.5px solid #cbd5e1;
    border-radius: 7px;
    overflow: hidden;
  }
  .bracket-match-meta {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: 3px 8px;
    font-size: 9.5px;
    font-weight: 700;
    color: #475569;
    background: #f1f5f9;
    border-bottom: 1px solid #e2e8f0;
  }
  .bracket-slot {
    display: flex;
    align-items: center;
    gap: 6px;
    padding: 5px 8px;
    line-height: 1.2;
  }
  .bracket-slot-text { min-width: 0; flex: 1; }
  .bracket-slot-name { font-size: 10.5px; font-weight: 700; }
  .bracket-slot-kontingen { font-size: 9px; color: #64748b; margin-top: 1px; }
  .bracket-slot.slot-blue {
    border-left: 4px solid #2563eb;
    background: #f0f9ff;
    border-bottom: 1px solid #e2e8f0;
    color: #1e3a8a;
  }
  .bracket-slot.slot-red {
    border-left: 4px solid #dc2626;
    background: #fff1f2;
    color: #881337;
  }
  .bracket-slot.slot-tbd { color: #64748b; font-style: italic; font-weight: 500; }
  .bracket-slot.slot-bye {
    color: #92400e;
    background: #fffbeb;
    border-left: 4px solid #d97706;
    font-style: italic;
  }

  /* Seni Pool Grid */
  .seni-grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(260px, 1fr));
    gap: 12px;
  }
  .seni-pool-card {
    border: 1px solid #cbd5e1;
    border-radius: 8px;
    overflow: hidden;
    break-inside: avoid;
  }
  .seni-pool-header {
    background: #0f172a;
    color: #ffffff;
    padding: 7px 11px;
    font-size: 11.5px;
    font-weight: 700;
    display: flex;
    justify-content: space-between;
  }
  .seni-pool-item {
    display: flex;
    align-items: center;
    gap: 8px;
    padding: 6px 10px;
    border-bottom: 1px solid #f1f5f9;
    font-size: 11px;
  }
  .seni-pool-item:last-child { border-bottom: none; }
  .seni-order-no {
    width: 22px;
    height: 22px;
    border-radius: 5px;
    background: #eff6ff;
    color: #1d4ed8;
    font-weight: 700;
    font-size: 11px;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    flex-shrink: 0;
  }

  /* Tabel Mode */
  table.tbl-partai {
    width: 100%;
    border-collapse: collapse;
    font-size: 10.5px;
  }
  table.tbl-partai thead { display: table-header-group; }
  table.tbl-partai th {
    background: #b91c1c;
    color: #ffffff;
    padding: 6px 7px;
    border: 1px solid #991b1b;
    text-align: left;
    font-size: 10px;
    text-transform: uppercase;
  }
  table.tbl-partai td {
    padding: 5px 7px;
    border: 1px solid #cbd5e1;
    vertical-align: middle;
  }
  table.tbl-partai tbody tr:nth-child(even) { background: #f8fafc; }

  @media print {
    body { background: #ffffff; padding: 0; }
    .no-print { display: none !important; }
    .bagan-sheet {
      max-width: none;
      margin: 0;
      padding: 0;
      box-shadow: none;
      border-radius: 0;
      page-break-after: always;
    }
    .bagan-sheet:last-child { page-break-after: auto; }
    .bracket-scale-wrap { overflow: visible !important; }
    body.pack-gabung .print-layout-shell {
      max-width: none !important;
      margin: 0 !important;
      padding: 0 !important;
      box-shadow: none !important;
      border-radius: 0 !important;
    }
    body.pack-gabung .bagan-sheet {
      page-break-after: auto !important;
      break-inside: avoid;
      page-break-inside: avoid;
      margin-bottom: 14px !important;
    }
  }
  .print-layout-table {
    width: 100%;
    border-collapse: collapse;
  }
  .print-layout-table > thead > tr > td,
  .print-layout-table > tbody > tr > td {
    padding: 0;
    border: none;
  }
  body.pack-gabung .print-layout-shell {
    max-width: 297mm;
    margin: 0 auto 18px;
    background: #ffffff;
    padding: 10mm;
    box-shadow: 0 4px 18px rgba(15, 23, 42, 0.12);
    border-radius: 6px;
  }
  body.pack-gabung.orient-portrait .print-layout-shell {
    max-width: 210mm;
  }
  body.pack-gabung .bagan-sheet {
    max-width: none;
    margin: 0 0 16px 0;
    padding: 0;
    box-shadow: none;
    border-radius: 0;
    break-inside: avoid;
    page-break-inside: avoid;
  }
  body.pack-gabung .bagan-sheet .kop {
    display: none;
  }
  body.pack-pisah .shared-print-thead {
    display: none;
  }
</style>
<?= function_exists('kop_template_style_tag') ? kop_template_style_tag(isset($active_turnamen) ? $active_turnamen : null) : '' ?>
</head>
<body class="orient-<?= $initOrient ?> pack-gabung">
  <div class="pdf-toolbar no-print">
    <div>
      <strong>Cetak / Export PDF Bagan Undian</strong>
      <span style="opacity:0.8; margin-left:8px;">(<?= count($byKat) ?> Kelas &middot; <?= count($partai) ?> Partai)</span>
    </div>
    <div style="display:flex; flex-wrap:wrap; align-items:center; gap:8px;">
      <div class="orient-switch" role="group" aria-label="Mode Halaman">
        <button type="button" id="btnPackGabung" class="orient-btn is-active" onclick="setPdfPackMode('gabung')" title="Gabungkan beberapa kelas ke 1 lembar jika masih muat">Hemat Kertas (Gabung)</button>
        <button type="button" id="btnPackPisah" class="orient-btn" onclick="setPdfPackMode('pisah')" title="1 kelas/pool per halaman">1 Kelas / Halaman</button>
      </div>
      <div class="orient-switch" role="group" aria-label="Orientasi Kertas">
        <button type="button" id="btnOrientLandscape" class="orient-btn <?= $initOrient === 'landscape' ? 'is-active' : '' ?>" onclick="setPdfOrientation('landscape')">Landscape</button>
        <button type="button" id="btnOrientPortrait" class="orient-btn <?= $initOrient === 'portrait' ? 'is-active' : '' ?>" onclick="setPdfOrientation('portrait')">Portrait</button>
      </div>
      <button type="button" class="pdf-btn pdf-btn-primary" onclick="window.print()">Cetak / Simpan PDF</button>
      <button type="button" class="pdf-btn pdf-btn-light" onclick="window.close()">Tutup</button>
    </div>
  </div>

  <?php if (empty($partai)): ?>
    <div class="bagan-sheet" style="text-align:center; padding:40px; color:#64748b;">
      Belum ada hasil undian untuk dicetak.
    </div>
  <?php elseif ($view_mode === 'tabel'): ?>
    <div class="bagan-sheet">
      <div class="kop">
        <div class="kop-accent"></div>
        <div class="kop-body">
          <div class="kop-logo"><?php if ($logoLeft !== ''): ?><img src="<?= $logoLeft ?>" alt="Logo"><?php endif; ?></div>
          <div class="kop-center">
            <div class="kop-eyebrow">DAFTAR HASIL UNDIAN PARTAI</div>
            <div class="kop-title"><?= $eventNamaHtml ?></div>
            <?php if ($eventSub !== ''): ?><div class="kop-sub"><?= e($eventSub) ?></div><?php endif; ?>
          </div>
          <div class="kop-logo"><?php if ($logoRight !== ''): ?><img src="<?= $logoRight ?>" alt="Logo"><?php endif; ?></div>
        </div>
      </div>
      <table class="tbl-partai">
        <thead>
          <tr>
            <th style="width:36px; text-align:center;">No</th>
            <th>Kategori / Kelas</th>
            <th>Babak / Pool</th>
            <th>Sudut Biru</th>
            <th style="width:36px; text-align:center;">VS</th>
            <th>Sudut Merah</th>
            <th style="text-align:center;">Status</th>
          </tr>
        </thead>
        <tbody>
          <?php $no = 1; foreach ($partai as $p):
            list($tbNama, $tbKont) = $splitSlotLabel($p->sudut_biru_label ?: '-');
            list($trNama, $trKont) = $splitSlotLabel($p->sudut_merah_label ?: '-');
          ?>
            <tr>
              <td style="text-align:center;"><?= $no++ ?></td>
              <td>
                <strong><?= e($p->kategori_nama) ?></strong>
                <div style="font-size:9px; color:#64748b;"><?= e($p->kategori_jenjang) ?> &middot; <?= e($p->kategori_gender) ?></div>
              </td>
              <td><?= e($p->babak) ?></td>
              <td style="color:#1e3a8a;">
                <div style="font-weight:700;"><?= e($tbNama) ?></div>
                <?php if ($tbKont !== ''): ?><div style="font-size:9.5px; color:#475569;"><?= e($tbKont) ?></div><?php endif; ?>
              </td>
              <td style="text-align:center; font-weight:700;"><?= ($p->sudut_merah_label === 'Penampilan Seni') ? '&bull;' : 'VS' ?></td>
              <td style="color:#881337;">
                <?php if ($p->sudut_merah_label === 'Penampilan Seni'): ?>
                  <span style="font-weight:600;">Penampilan Pool</span>
                <?php else: ?>
                  <div style="font-weight:700;"><?= e($trNama) ?></div>
                  <?php if ($trKont !== ''): ?><div style="font-size:9.5px; color:#475569;"><?= e($trKont) ?></div><?php endif; ?>
                <?php endif; ?>
              </td>
              <td style="text-align:center;"><?= $p->gelanggang_id ? e($p->gelanggang_kode) . ' #' . (int)$p->no_partai : 'Siap Dijadwalkan' ?></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  <?php else: ?>
    <div class="print-layout-shell">
      <table class="print-layout-table">
        <thead class="shared-print-thead">
          <tr>
            <td>
              <div class="kop">
                <div class="kop-accent"></div>
                <div class="kop-body">
                  <div class="kop-logo"><?php if ($logoLeft !== ''): ?><img src="<?= $logoLeft ?>" alt="Logo"><?php endif; ?></div>
                  <div class="kop-center">
                    <div class="kop-eyebrow">BAGAN PERTANDINGAN &amp; POOL</div>
                    <div class="kop-title"><?= $eventNamaHtml ?></div>
                    <?php if ($eventSub !== ''): ?><div class="kop-sub"><?= e($eventSub) ?></div><?php endif; ?>
                  </div>
                  <div class="kop-logo"><?php if ($logoRight !== ''): ?><img src="<?= $logoRight ?>" alt="Logo"><?php endif; ?></div>
                </div>
              </div>
            </td>
          </tr>
        </thead>
        <tbody>
          <tr>
            <td>
    <?php foreach ($byKat as $kid => $kat):
      $isPutri = (strtoupper((string)$kat['gender']) === 'PUTRI');
      $lombaLbl = kategori_lomba_label(isset($kat['kategori_lomba']) ? $kat['kategori_lomba'] : '', $kat['jenis']);
    ?>
      <?php if ($kat['is_pool_seni']): ?>
        <div class="bagan-sheet">
          <div class="kop">
            <div class="kop-accent"></div>
            <div class="kop-body">
              <div class="kop-logo"><?php if ($logoLeft !== ''): ?><img src="<?= $logoLeft ?>" alt="Logo"><?php endif; ?></div>
              <div class="kop-center">
                <div class="kop-eyebrow">BAGAN POOL PERTANDINGAN</div>
                <div class="kop-title"><?= $eventNamaHtml ?></div>
                <?php if ($eventSub !== ''): ?><div class="kop-sub"><?= e($eventSub) ?></div><?php endif; ?>
              </div>
              <div class="kop-logo"><?php if ($logoRight !== ''): ?><img src="<?= $logoRight ?>" alt="Logo"><?php endif; ?></div>
            </div>
          </div>

          <div class="kat-head">
            <div>
              <div class="kat-head-title"><?= e(strtoupper($kat['nama'])) ?> (<?= e(strtoupper($kat['gender'])) ?>)</div>
              <div class="kat-badges">
                <span class="kbadge"><?= e($kat['jenjang']) ?></span>
                <span class="kbadge <?= $isPutri ? 'kbadge-putri' : 'kbadge-putra' ?>"><?= e(strtoupper($kat['gender'])) ?></span>
                <span class="kbadge"><?= e($lombaLbl) ?></span>
                <span class="kbadge"><?= (int)$kat['total_peserta'] ?> Peserta</span>
                <span class="kbadge kbadge-count"><?= count($kat['pools']) ?> Pool &middot; <?= (int)$kat['total_partai'] ?> Penampilan</span>
              </div>
            </div>
          </div>

          <div class="seni-grid">
            <?php foreach ($kat['pools'] as $pno => $items): ?>
              <div class="seni-pool-card">
                <div class="seni-pool-header">
                  <span>Pool <?= $pno ?></span>
                  <span><?= count($items) ?> Penampilan</span>
                </div>
                <?php foreach ($items as $idx => $item):
                  list($sNama, $sKont) = $splitSlotLabel($item->sudut_biru_label ?: '');
                  if ($sKont === '' && !empty($item->biru_kontingen_nama)) {
                      $sKont = trim((string)$item->biru_kontingen_nama);
                  }
                ?>
                  <div class="seni-pool-item">
                    <span class="seni-order-no"><?= $idx + 1 ?></span>
                    <div style="min-width:0; flex:1;">
                      <div style="font-weight:700; line-height:1.25;"><?= e($sNama) ?></div>
                      <?php if ($sKont !== ''): ?>
                        <div style="font-size:9.5px; color:#475569; margin-top:1px; line-height:1.2;"><?= e($sKont) ?></div>
                      <?php endif; ?>
                      <?php if ($item->gelanggang_id): ?>
                        <div style="font-size:9px; color:#64748b; margin-top:2px;"><?= e($item->gelanggang_kode) ?> &middot; Partai #<?= (int)$item->no_partai ?></div>
                      <?php endif; ?>
                    </div>
                  </div>
                <?php endforeach; ?>
              </div>
            <?php endforeach; ?>
          </div>
        </div>
      <?php else: ?>
        <?php foreach ($kat['pools'] as $pno => $items):
          $roundsRaw = array();
          foreach ($items as $m) {
              $ro = max(1, (int)$m->babak_order);
              if (!isset($roundsRaw[$ro])) {
                  $roundsRaw[$ro] = array('title' => $m->babak, 'byPos' => array(), 'list' => array());
              }
              $roundsRaw[$ro]['list'][] = $m;
              $bpos = isset($m->bracket_pos) ? (int)$m->bracket_pos : 0;
              if ($bpos > 0) $roundsRaw[$ro]['byPos'][$bpos] = $m;
          }
          $roundKeys = array_keys($roundsRaw);
          sort($roundKeys);
          $totalRounds = count($roundKeys);

          $treeRounds = array();
          for ($ri = 0; $ri < $totalRounds; $ri++) {
              $origKey = $roundKeys[$ri];
              $rInfo = $roundsRaw[$origKey];
              $expectedSlots = (int)pow(2, $totalRounds - 1 - $ri);
              $slots = array();
              if (!empty($rInfo['byPos'])) {
                  for ($s = 1; $s <= $expectedSlots; $s++) {
                      $slots[$s] = isset($rInfo['byPos'][$s]) ? $rInfo['byPos'][$s] : null;
                  }
              } else {
                  for ($s = 1; $s <= $expectedSlots; $s++) {
                      $slots[$s] = isset($rInfo['list'][$s - 1]) ? $rInfo['list'][$s - 1] : null;
                  }
              }
              $diffFromFinal = $totalRounds - 1 - $ri;
              $titleCls = '';
              if ($diffFromFinal === 0) $titleCls = 'round-final';
              elseif ($diffFromFinal === 1) $titleCls = 'round-semi';
              elseif ($diffFromFinal === 2) $titleCls = 'round-qf';
              $treeRounds[$ri] = array(
                  'title'       => $rInfo['title'],
                  'titleCls'    => $titleCls,
                  'slots'       => $slots,
                  'match_count' => count($rInfo['list']),
              );
          }
        ?>
          <div class="bagan-sheet">
            <div class="kop">
              <div class="kop-accent"></div>
              <div class="kop-body">
                <div class="kop-logo"><?php if ($logoLeft !== ''): ?><img src="<?= $logoLeft ?>" alt="Logo"><?php endif; ?></div>
                <div class="kop-center">
                  <div class="kop-eyebrow">BAGAN PERTANDINGAN</div>
                  <div class="kop-title"><?= $eventNamaHtml ?></div>
                  <?php if ($eventSub !== ''): ?><div class="kop-sub"><?= e($eventSub) ?></div><?php endif; ?>
                </div>
                <div class="kop-logo"><?php if ($logoRight !== ''): ?><img src="<?= $logoRight ?>" alt="Logo"><?php endif; ?></div>
              </div>
            </div>

            <div class="kat-head">
              <div>
                <div class="kat-head-title">
                  <?= e(strtoupper($kat['nama'])) ?> (<?= e(strtoupper($kat['gender'])) ?>)
                  <?php if (count($kat['pools']) > 1): ?> &mdash; POOL <?= $pno ?><?php endif; ?>
                </div>
                <div class="kat-badges">
                  <span class="kbadge"><?= e($kat['jenjang']) ?></span>
                  <span class="kbadge <?= $isPutri ? 'kbadge-putri' : 'kbadge-putra' ?>"><?= e(strtoupper($kat['gender'])) ?></span>
                  <span class="kbadge"><?= e($lombaLbl) ?></span>
                  <span class="kbadge"><?= (int)$kat['total_peserta'] ?> Peserta</span>
                  <span class="kbadge kbadge-count"><?= count($items) ?> Partai</span>
                  <span class="kbadge">BYE: <?= strtoupper(e($bye_position)) ?></span>
                </div>
              </div>
            </div>

            <div class="bracket-scale-wrap">
              <div class="ipsi-bracket-tree">
                <?php for ($ri = 0; $ri < $totalRounds; $ri++):
                  $tr = $treeRounds[$ri];
                  $isLastRound = ($ri === $totalRounds - 1);
                  $matchSeq = 0;
                ?>
                  <div class="ipsi-round">
                    <div class="ipsi-round-title <?= $tr['titleCls'] ?>">
                      <span><?= e($tr['title']) ?></span>
                      <span class="ipsi-round-count"><?= (int)$tr['match_count'] ?> Partai</span>
                    </div>
                    <div class="ipsi-round-body">
                      <?php foreach ($tr['slots'] as $slotPos => $m):
                        if ($m === null):
                      ?>
                        <div class="ipsi-slot-wrap is-bye-spacer">
                          <div class="bracket-match-card">
                            <div class="bracket-match-meta"><span>BYE</span></div>
                            <div class="bracket-slot slot-blue"><span>&nbsp;</span></div>
                            <div class="bracket-slot slot-red"><span>&nbsp;</span></div>
                          </div>
                        </div>
                      <?php else:
                        $matchSeq++;
                        $isBye = (stripos((string)$m->sudut_merah_label, 'BYE') !== FALSE);
                        $isBlueTbd = (stripos((string)$m->sudut_biru_label, 'Pemenang ') === 0 || stripos((string)$m->sudut_biru_label, 'Menunggu') === 0);
                        $isRedTbd  = (stripos((string)$m->sudut_merah_label, 'Pemenang ') === 0 || stripos((string)$m->sudut_merah_label, 'Menunggu') === 0);
                        $hasIn = FALSE;
                        if ($ri > 0) {
                            $prevSlots = $treeRounds[$ri - 1]['slots'];
                            $c1 = isset($prevSlots[$slotPos * 2 - 1]) ? $prevSlots[$slotPos * 2 - 1] : null;
                            $c2 = isset($prevSlots[$slotPos * 2]) ? $prevSlots[$slotPos * 2] : null;
                            if ($c1 !== null || $c2 !== null) $hasIn = TRUE;
                        }
                        $outCls = !$isLastRound ? (($slotPos % 2 === 1) ? 'has-out-top' : 'has-out-bot') : '';
                        $wrapClasses = trim('ipsi-slot-wrap ' . $outCls . ($hasIn ? ' has-in' : ''));
                        list($bNama, $bKont) = $splitSlotLabel($m->sudut_biru_label ?: 'Menunggu pemenang..');
                        list($rNama, $rKont) = $splitSlotLabel($m->sudut_merah_label ?: 'Menunggu pemenang..');
                      ?>
                        <div class="<?= $wrapClasses ?>">
                          <div class="bracket-match-card">
                            <div class="bracket-match-meta">
                              <span><?= $m->gelanggang_id ? e($m->gelanggang_kode) . ' &middot; Partai #' . (int)$m->no_partai : 'Partai #' . $matchSeq ?></span>
                              <span><?= $m->estimasi_jam ? e($m->estimasi_jam) : e($m->babak) ?></span>
                            </div>
                            <div class="bracket-slot slot-blue <?= $isBlueTbd ? 'slot-tbd' : '' ?>">
                              <div class="bracket-slot-text">
                                <div class="bracket-slot-name"><?= e($bNama) ?></div>
                                <?php if ($bKont !== ''): ?><div class="bracket-slot-kontingen"><?= e($bKont) ?></div><?php endif; ?>
                              </div>
                            </div>
                            <div class="bracket-slot <?= $isBye ? 'slot-bye' : 'slot-red' ?> <?= $isRedTbd ? 'slot-tbd' : '' ?>">
                              <div class="bracket-slot-text">
                                <div class="bracket-slot-name"><?= e($rNama) ?></div>
                                <?php if ($rKont !== ''): ?><div class="bracket-slot-kontingen"><?= e($rKont) ?></div><?php endif; ?>
                              </div>
                            </div>
                          </div>
                        </div>
                      <?php endif; endforeach; ?>
                    </div>
                  </div>
                <?php endfor; ?>
              </div>
            </div>
          </div>
        <?php endforeach; ?>
      <?php endif; ?>
    <?php endforeach; ?>
            </td>
          </tr>
        </tbody>
      </table>
    </div>
  <?php endif; ?>

<script>
function setPdfPackMode(mode) {
  var isPisah = (mode === 'pisah');
  document.body.classList.remove('pack-gabung', 'pack-pisah');
  document.body.classList.add(isPisah ? 'pack-pisah' : 'pack-gabung');
  var bG = document.getElementById('btnPackGabung');
  var bP = document.getElementById('btnPackPisah');
  if (bG) bG.classList.toggle('is-active', !isPisah);
  if (bP) bP.classList.toggle('is-active', isPisah);
  setTimeout(scaleBracketsToFit, 20);
}
function setPdfOrientation(orient) {
  var isPortrait = (orient === 'portrait');
  var styleEl = document.getElementById('pageOrientStyle');
  if (styleEl) {
    styleEl.textContent = '@page { size: A4 ' + (isPortrait ? 'portrait' : 'landscape') + '; margin: 8mm; }';
  }
  document.body.classList.remove('orient-landscape', 'orient-portrait');
  document.body.classList.add(isPortrait ? 'orient-portrait' : 'orient-landscape');
  var bL = document.getElementById('btnOrientLandscape');
  var bP = document.getElementById('btnOrientPortrait');
  if (bL) bL.classList.toggle('is-active', !isPortrait);
  if (bP) bP.classList.toggle('is-active', isPortrait);
  setTimeout(scaleBracketsToFit, 20);
}
function scaleBracketsToFit() {
  document.querySelectorAll('.bracket-scale-wrap').forEach(function(wrap) {
    var tree = wrap.querySelector('.ipsi-bracket-tree');
    if (!tree) return;
    tree.style.zoom = '1';
    var availW = wrap.clientWidth - 8;
    var treeW  = tree.scrollWidth;
    if (availW > 0 && treeW > availW) {
      var ratio = Math.max(0.35, Math.min(1, availW / treeW));
      tree.style.zoom = ratio.toFixed(3);
    }
  });
}
window.addEventListener('load', scaleBracketsToFit);
window.addEventListener('beforeprint', scaleBracketsToFit);
window.addEventListener('afterprint', scaleBracketsToFit);
</script>
</body>
</html>
