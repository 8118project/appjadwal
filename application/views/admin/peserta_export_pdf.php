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

$totalPeserta = count($rows);
$totalPutra   = 0;
$totalPutri   = 0;
$kontingenSet = array();
foreach ($rows as $r) {
    if ($r->gender === 'Putri') {
        $totalPutri++;
    } else {
        $totalPutra++;
    }
    if (!empty($r->kontingen_id)) {
        $kontingenSet[(int)$r->kontingen_id] = TRUE;
    }
}
$totalKontingen = count($kontingenSet);
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<title><?= e($file_slug) ?></title>
<style>
  @page { size: A4 landscape; margin: 10mm; }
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
    align-items: center;
    justify-content: space-between;
    gap: 12px;
    font-size: 13px;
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
  .pdf-page {
    max-width: 297mm;
    margin: 0 auto;
    background: #ffffff;
    padding: 12mm;
    box-shadow: 0 4px 18px rgba(15, 23, 42, 0.12);
    border-radius: 6px;
  }
  .kop {
    border: 2px solid #0f172a;
    border-radius: 6px;
    overflow: hidden;
    margin-bottom: 12px;
  }
  .kop-accent {
    height: 5px;
    background: linear-gradient(90deg, #991b1b 0%, #dc2626 35%, #d97706 50%, #0f172a 65%, #1e3a8a 100%);
  }
  .kop-body {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 16px;
    padding: 10px 18px;
  }
  .kop-logo {
    width: 68px;
    min-width: 68px;
    height: 62px;
    display: flex;
    align-items: center;
    justify-content: center;
  }
  .kop-logo img {
    max-width: 100%;
    max-height: 100%;
    object-fit: contain;
  }
  .kop-center {
    flex: 1;
    text-align: center;
  }
  .kop-eyebrow {
    font-size: 10px;
    font-weight: 800;
    letter-spacing: 1.5px;
    color: #b91c1c;
    text-transform: uppercase;
  }
  .kop-title {
    font-size: 17px;
    font-weight: 800;
    color: #0f172a;
    margin: 2px 0;
  }
  .kop-sub {
    font-size: 11px;
    font-weight: 600;
    color: #475569;
  }
  .meta-bar {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    justify-content: space-between;
    gap: 8px;
    background: #f8fafc;
    border: 1px solid #cbd5e1;
    border-radius: 6px;
    padding: 7px 12px;
    margin-bottom: 12px;
    font-size: 11px;
  }
  .meta-pills {
    display: flex;
    flex-wrap: wrap;
    gap: 6px;
  }
  .pill {
    display: inline-block;
    padding: 2px 8px;
    border-radius: 999px;
    font-weight: 700;
    font-size: 10.5px;
    background: #e2e8f0;
    color: #1e293b;
  }
  .pill-red { background: #fee2e2; color: #991b1b; }
  .pill-blue { background: #dbeafe; color: #1e40af; }
  table {
    width: 100%;
    border-collapse: collapse;
    font-size: 10.5px;
  }
  thead { display: table-header-group; }
  tr { page-break-inside: avoid; }
  th {
    background: #b91c1c;
    color: #ffffff;
    font-weight: 700;
    text-align: left;
    padding: 6px 7px;
    border: 1px solid #991b1b;
    font-size: 10px;
    text-transform: uppercase;
  }
  td {
    padding: 5px 7px;
    border: 1px solid #cbd5e1;
    vertical-align: middle;
  }
  tbody tr:nth-child(even) { background: #f8fafc; }
  .text-center { text-align: center; }
  .fw-bold { font-weight: 700; }
  .text-muted { color: #64748b; font-size: 9.5px; }
  .badge-lomba {
    display: inline-block;
    padding: 2px 6px;
    border-radius: 4px;
    font-size: 9.5px;
    font-weight: 700;
    background: #f1f5f9;
    color: #0f172a;
    border: 1px solid #cbd5e1;
  }
  .footer-note {
    margin-top: 10px;
    font-size: 10px;
    color: #64748b;
    display: flex;
    justify-content: space-between;
  }
  @media print {
    body { background: #ffffff; padding: 0; }
    .no-print { display: none !important; }
    .pdf-page {
      max-width: none;
      margin: 0;
      padding: 0;
      box-shadow: none;
      border-radius: 0;
    }
  }
</style>
<?= function_exists('kop_template_style_tag') ? kop_template_style_tag(isset($active_turnamen) ? $active_turnamen : null) : '' ?>
</head>
<body>
  <div class="pdf-toolbar no-print">
    <div>
      <strong>Export PDF — Data Peserta</strong>
      <span style="opacity:0.8; margin-left:8px;">(<?= $totalPeserta ?> peserta)</span>
    </div>
    <div style="display:flex; gap:8px;">
      <button type="button" class="pdf-btn pdf-btn-primary" onclick="window.print()">Cetak / Simpan PDF</button>
      <button type="button" class="pdf-btn pdf-btn-light" onclick="window.close()">Tutup</button>
    </div>
  </div>

  <div class="pdf-page">
    <div class="kop">
      <div class="kop-accent"></div>
      <div class="kop-body">
        <div class="kop-logo">
          <?php if ($logoLeft !== ''): ?><img src="<?= $logoLeft ?>" alt="Logo Kiri"><?php endif; ?>
        </div>
        <div class="kop-center">
          <div class="kop-eyebrow">DAFTAR DATA PESERTA</div>
          <div class="kop-title"><?= $eventNamaHtml ?></div>
          <?php if ($eventSub !== ''): ?><div class="kop-sub"><?= e($eventSub) ?></div><?php endif; ?>
        </div>
        <div class="kop-logo">
          <?php if ($logoRight !== ''): ?><img src="<?= $logoRight ?>" alt="Logo Kanan"><?php endif; ?>
        </div>
      </div>
    </div>

    <div class="meta-bar">
      <div><strong>Filter:</strong> <?= e($filter_summary) ?></div>
      <div class="meta-pills">
        <span class="pill">Total: <?= $totalPeserta ?> Peserta</span>
        <span class="pill pill-blue">Putra: <?= $totalPutra ?></span>
        <span class="pill pill-red">Putri: <?= $totalPutri ?></span>
        <span class="pill">Kontingen: <?= $totalKontingen ?></span>
      </div>
    </div>

    <table>
      <thead>
        <tr>
          <th class="text-center" style="width:36px;">No</th>
          <th>Nama Peserta / Tim</th>
          <th>Kontingen</th>
          <th class="text-center" style="width:105px;">Kategori Lomba</th>
          <th>Kategori / Kelas</th>
          <th>Jenjang</th>
          <th class="text-center" style="width:65px;">Gender</th>
          <th class="text-center" style="width:65px;">Berat</th>
        </tr>
      </thead>
      <tbody>
        <?php if (empty($rows)): ?>
          <tr>
            <td colspan="8" class="text-center" style="padding:20px; color:#64748b;">Tidak ada data peserta yang sesuai filter.</td>
          </tr>
        <?php else: $no = 1; foreach ($rows as $r):
          $lombaRow = kategori_lomba_label(isset($r->kategori_lomba) ? $r->kategori_lomba : '', isset($r->kategori_jenis) ? $r->kategori_jenis : '');
        ?>
          <tr>
            <td class="text-center"><?= $no++ ?></td>
            <td>
              <div class="fw-bold"><?= e($r->nama) ?></div>
              <?php if (!empty($r->catatan)): ?><div class="text-muted"><?= e($r->catatan) ?></div><?php endif; ?>
            </td>
            <td><?= e($r->kontingen_nama ?: '-') ?></td>
            <td class="text-center"><span class="badge-lomba"><?= e($lombaRow) ?></span></td>
            <td>
              <div class="fw-bold"><?= e($r->kategori_nama ?: '-') ?></div>
              <div class="text-muted"><?= str_replace('_', ' ', e($r->kategori_jenis)) ?></div>
            </td>
            <td><?= e($r->kategori_jenjang ?: '-') ?></td>
            <td class="text-center"><?= e($r->gender) ?></td>
            <td class="text-center"><?= e($r->berat_badan ?: '-') ?></td>
          </tr>
        <?php endforeach; endif; ?>
      </tbody>
    </table>

    <div class="footer-note">
      <span><?= e($eventNama) ?></span>
      <span>Dicetak pada <?= date('d/m/Y H:i') ?> WIB</span>
    </div>
  </div>
</body>
</html>
