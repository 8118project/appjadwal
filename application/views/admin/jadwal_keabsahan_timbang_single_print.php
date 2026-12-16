<?php
$bulanShort = array(1=>'JAN',2=>'FEB',3=>'MAR',4=>'APR',5=>'MEI',6=>'JUN',7=>'JUL',8=>'AGU',9=>'SEP',10=>'OKT',11=>'NOV',12=>'DES');
$tglRange = '';
if (!empty($active_turnamen->tanggal_mulai)) {
    $ts1 = strtotime($active_turnamen->tanggal_mulai);
    $ts2 = !empty($active_turnamen->tanggal_selesai) ? strtotime($active_turnamen->tanggal_selesai) : $ts1;
    if ($ts1 && $ts2) {
        if (date('Y-m', $ts1) === date('Y-m', $ts2)) {
            $d1 = (int)date('j', $ts1); $d2 = (int)date('j', $ts2);
            $tglRange = ($d1 === $d2) ? ($d1 . ' ' . $bulanShort[(int)date('n', $ts2)] . ' ' . date('Y', $ts2)) : ($d1 . ' - ' . $d2 . ' ' . $bulanShort[(int)date('n', $ts2)] . ' ' . date('Y', $ts2));
        } else {
            $tglRange = date('j', $ts1) . ' ' . $bulanShort[(int)date('n', $ts1)] . ' - ' . date('j', $ts2) . ' ' . $bulanShort[(int)date('n', $ts2)] . ' ' . date('Y', $ts2);
        }
    }
}
$eventNama     = event_nama_text($active_turnamen);
$eventNamaHtml = event_nama_html($active_turnamen);
$eventTempat = !empty($active_turnamen->tempat) ? trim((string)$active_turnamen->tempat) : '';
$eventSub    = trim(strtoupper($eventTempat) . ($eventTempat !== '' && $tglRange ? ' · ' : '') . $tglRange);
$logoLeft    = !empty($active_turnamen->logo_1) ? base_url($active_turnamen->logo_1) : '';
$logoRight   = !empty($active_turnamen->logo_2) ? base_url($active_turnamen->logo_2) : (!empty($active_turnamen->logo_3) ? base_url($active_turnamen->logo_3) : '');

$perPage = in_array((int)$filters['per_page'], array(1, 2, 4), TRUE) ? (int)$filters['per_page'] : 4;
$isBlank = ($filters['mode'] === 'blank');

$items = array();
if ($isBlank) {
    for ($i = 0; $i < $perPage; $i++) {
        $items[] = array(
            'is_blank'    => true,
            'nama'        => '',
            'kontingen'   => '',
            'jenjang'     => '',
            'kelas'       => '',
            'klasifikasi' => '',
            'gender'      => '',
        );
    }
} else {
    foreach ($peserta_list as $p) {
        $items[] = array(
            'is_blank'    => false,
            'nama'        => strtoupper(trim((string)$p->nama)),
            'kontingen'   => strtoupper(trim((string)$p->kontingen_nama)),
            'jenjang'     => strtoupper(trim((string)$p->kelas_jenjang)),
            'kelas'       => strtoupper(trim((string)$p->kelas_nama)),
            'klasifikasi' => ($p->kelas_jenis === 'TANDING_PRESTASI') ? 'PRESTASI' : 'PEMASALAN',
            'gender'      => strtoupper(trim((string)$p->gender)),
        );
    }
}

$pages = array_chunk($items, $perPage);
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<title>Keabsahan Berat Badan (Single) — <?= htmlspecialchars($eventNama, ENT_QUOTES, 'UTF-8') ?></title>
<style>
  @page { size: A4 portrait; margin: 7mm 8mm; }
  * { box-sizing: border-box; }
  body {
    font-family: 'Segoe UI', Arial, Helvetica, sans-serif;
    margin: 0;
    padding: 12px;
    background: #eef2f7;
    color: #0f172a;
    -webkit-print-color-adjust: exact;
    print-color-adjust: exact;
  }
  .ts-toolbar {
    max-width: 210mm;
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
  .ts-btn { border: none; border-radius: 6px; padding: 7px 14px; font-size: 12.5px; font-weight: 700; cursor: pointer; }
  .ts-btn-primary { background: #dc2626; color: #ffffff; }
  .ts-btn-light { background: #334155; color: #ffffff; }

  .ts-page {
    max-width: 210mm;
    margin: 0 auto 14px;
    background: #ffffff;
    padding: 7mm 8mm;
    border-radius: 8px;
    box-shadow: 0 4px 16px rgba(15, 23, 42, 0.10);
  }
  .ts-page + .ts-page { page-break-before: always; break-before: page; }

  .ts-grid-4 {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 8mm 6mm;
  }
  .ts-grid-2 {
    display: flex;
    flex-direction: column;
    gap: 8mm;
  }

  .ts-card {
    border: 1.6px solid #0f172a;
    border-radius: 7px;
    overflow: hidden;
    background: #ffffff;
    break-inside: avoid;
  }
  .ts-kop-accent {
    height: 4px;
    background: linear-gradient(90deg, #991b1b 0%, #dc2626 35%, #d97706 50%, #0f172a 65%, #1d4ed8 100%);
  }
  .ts-kop {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 6px;
    padding: 5px 8px;
    background: linear-gradient(180deg, #f8fafc 0%, #ffffff 100%);
    border-bottom: 1.3px solid #cbd5e1;
  }
  .ts-kop-logo { width: 34px; min-width: 34px; height: 32px; display: flex; align-items: center; justify-content: center; }
  .ts-kop-logo img { max-height: 30px; max-width: 32px; object-fit: contain; }
  .ts-kop-center { flex: 1; text-align: center; line-height: 1.15; }
  .ts-kop-event { font-size: 8.5px; font-weight: 900; color: #0f172a; text-transform: uppercase; }
  .ts-kop-sub { font-size: 7px; font-weight: 700; color: #475569; text-transform: uppercase; margin-top: 1px; }
  .ts-kop-badge {
    display: inline-block; margin-top: 2px; padding: 1.5px 9px; border-radius: 999px;
    background: #0f172a; color: #ffffff; font-size: 8px; font-weight: 800; letter-spacing: 0.5px; text-transform: uppercase;
  }

  .ts-body { padding: 7px 9px 8px; }
  .ts-top-row {
    display: flex; align-items: center; justify-content: space-between; gap: 6px;
    margin-bottom: 6px; font-size: 8.5px;
  }
  .ts-box-group { display: inline-flex; border: 1.2px solid #0f172a; border-radius: 4px; overflow: hidden; }
  .ts-box-cell {
    padding: 2px 6px; font-size: 8px; font-weight: 800; min-height: 19px;
    display: inline-flex; align-items: center; justify-content: center; background: #ffffff;
  }
  .ts-box-cell + .ts-box-cell { border-left: 1px solid #0f172a; }
  .ts-box-active { background: #0f172a; color: #ffffff; }
  .ts-box-crossed { text-decoration: line-through; color: #94a3b8; font-weight: 500; background: #f8fafc; }

  table.ts-tbl {
    width: 100%;
    border-collapse: collapse;
    font-size: 9px;
    border: 1.3px solid #334155;
    margin-bottom: 7px;
  }
  table.ts-tbl td {
    border: 1px solid #475569;
    padding: 4.5px 6px;
    vertical-align: middle;
  }
  table.ts-tbl td.lbl {
    width: 34%;
    background: #f1f5f9;
    font-weight: 800;
    color: #0f172a;
    font-size: 8.5px;
  }
  table.ts-tbl td.val {
    font-weight: 700;
    color: #0f172a;
  }
  table.ts-tbl td.bb-val {
    background: #fffbeb;
    font-weight: 800;
    color: #78350f;
    text-align: right;
    height: 28px;
  }

  .ts-verdict {
    border: 1.4px solid #dc2626;
    border-radius: 4px;
    overflow: hidden;
    margin-bottom: 8px;
  }
  .ts-verdict-hdr {
    background: #fee2e2;
    color: #991b1b;
    text-align: center;
    padding: 2px 6px;
    font-size: 8px;
    font-weight: 800;
    letter-spacing: 0.6px;
    border-bottom: 1px solid #fca5a5;
  }
  .ts-verdict-body {
    text-align: center;
    padding: 4px 6px;
    font-size: 10px;
    font-weight: 900;
    color: #0f172a;
  }

  .ts-sign {
    text-align: center;
    font-size: 8.5px;
    margin-top: 6px;
  }
  .ts-sign-space { height: 24px; }

  /* Ukuran lebih lega untuk mode 1 atau 2 form per lembar */
  .is-large .ts-kop-logo { width: 48px; min-width: 48px; height: 44px; }
  .is-large .ts-kop-logo img { max-height: 42px; max-width: 46px; }
  .is-large .ts-kop-event { font-size: 11.5px; }
  .is-large .ts-kop-sub { font-size: 8.5px; }
  .is-large .ts-kop-badge { font-size: 10px; padding: 2px 14px; }
  .is-large .ts-body { padding: 10px 14px 12px; }
  .is-large .ts-top-row { font-size: 10.5px; margin-bottom: 8px; }
  .is-large .ts-box-cell { font-size: 10px; padding: 3px 9px; min-height: 24px; }
  .is-large table.ts-tbl { font-size: 11px; }
  .is-large table.ts-tbl td { padding: 6px 9px; }
  .is-large table.ts-tbl td.lbl { font-size: 10px; }
  .is-large table.ts-tbl td.bb-val { height: 34px; }
  .is-large .ts-verdict-hdr { font-size: 9.5px; padding: 3px 6px; }
  .is-large .ts-verdict-body { font-size: 12px; padding: 6px; }
  .is-large .ts-sign { font-size: 10.5px; margin-top: 10px; }
  .is-large .ts-sign-space { height: 34px; }

  @media print {
    body { background: #ffffff; padding: 0; }
    .ts-toolbar { display: none !important; }
    .ts-page { box-shadow: none; padding: 0; margin: 0; max-width: 100%; border-radius: 0; }
  }
</style>
<?= function_exists('kop_template_style_tag') ? kop_template_style_tag(isset($active_turnamen) ? $active_turnamen : null) : '' ?>
</head>
<body>

<div class="ts-toolbar">
  <div><strong>Blanko Keabsahan Berat Badan (Versi Single)</strong> &mdash; <?= $isBlank ? 'Mode Blanko Kosong' : (count($items) . ' Pesilat') ?> (<?= $perPage ?> form / halaman A4).</div>
  <div style="display:flex;gap:8px;">
    <button type="button" class="ts-btn ts-btn-primary" onclick="window.print()">Simpan PDF / Cetak</button>
    <button type="button" class="ts-btn ts-btn-light" onclick="window.close()">Tutup</button>
  </div>
</div>

<?php if (empty($pages)): ?>
  <div class="ts-page" style="text-align:center;padding:30px;">Tidak ada data pesilat untuk dicetak.</div>
<?php else: ?>
  <?php foreach ($pages as $pgItems): ?>
    <div class="ts-page <?= ($perPage < 4) ? 'is-large' : '' ?>">
      <div class="<?= ($perPage === 4) ? 'ts-grid-4' : 'ts-grid-2' ?>">
        <?php foreach ($pgItems as $it):
          $isPa = ($it['gender'] === 'PUTRA');
          $isPi = ($it['gender'] === 'PUTRI');
        ?>
          <div class="ts-card">
            <div class="ts-kop-accent"></div>
            <div class="ts-kop">
              <div class="ts-kop-logo"><?php if ($logoLeft !== ''): ?><img src="<?= $logoLeft ?>" alt="Logo Kiri"><?php endif; ?></div>
              <div class="ts-kop-center">
                <div class="ts-kop-event"><?= $eventNamaHtml ?></div>
                <?php if ($eventSub !== ''): ?><div class="ts-kop-sub"><?= htmlspecialchars($eventSub, ENT_QUOTES, 'UTF-8') ?></div><?php endif; ?>
                <div class="ts-kop-badge">KEABSAHAN BERAT BADAN</div>
              </div>
              <div class="ts-kop-logo"><?php if ($logoRight !== ''): ?><img src="<?= $logoRight ?>" alt="Logo Kanan"><?php endif; ?></div>
            </div>

            <div class="ts-body">
              <div class="ts-top-row">
                <span>Tgl : ......................</span>
                <span class="ts-box-group">
                  <span class="ts-box-cell <?= $isPa ? 'ts-box-active' : ($isPi ? 'ts-box-crossed' : '') ?>">PUTRA</span>
                  <span class="ts-box-cell <?= $isPi ? 'ts-box-active' : ($isPa ? 'ts-box-crossed' : '') ?>">PUTRI</span>
                </span>
              </div>

              <table class="ts-tbl">
                <tr>
                  <td class="lbl">NAMA PESILAT</td>
                  <td class="val"><?= htmlspecialchars($it['nama'], ENT_QUOTES, 'UTF-8') ?></td>
                </tr>
                <tr>
                  <td class="lbl">KONTINGEN</td>
                  <td class="val"><?= htmlspecialchars($it['kontingen'], ENT_QUOTES, 'UTF-8') ?></td>
                </tr>
                <tr>
                  <td class="lbl">JENJANG</td>
                  <td class="val"><?= htmlspecialchars(trim($it['jenjang'] . ($it['klasifikasi'] !== '' ? ' · ' . $it['klasifikasi'] : '')), ENT_QUOTES, 'UTF-8') ?></td>
                </tr>
                <tr>
                  <td class="lbl">KELAS TANDING</td>
                  <td class="val"><?= htmlspecialchars($it['kelas'], ENT_QUOTES, 'UTF-8') ?></td>
                </tr>
                <tr>
                  <td class="lbl">BERAT BADAN</td>
                  <td class="bb-val">...................... kg</td>
                </tr>
              </table>

              <div class="ts-verdict">
                <div class="ts-verdict-hdr">DINYATAKAN</div>
                <div class="ts-verdict-body">SAH &nbsp;/&nbsp; TIDAK SAH</div>
              </div>

              <div class="ts-sign">
                <div><?= htmlspecialchars($eventTempat !== '' ? $eventTempat : '..................', ENT_QUOTES, 'UTF-8') ?>, ____ / ____ / <?= date('Y') ?></div>
                <div style="font-weight:800;margin-top:2px;">Petugas Timbang Badan</div>
                <div class="ts-sign-space"></div>
                <div style="font-weight:700;">( .................................... )</div>
              </div>
            </div>
          </div>
        <?php endforeach; ?>
      </div>
    </div>
  <?php endforeach; ?>
<?php endif; ?>

</body>
</html>
