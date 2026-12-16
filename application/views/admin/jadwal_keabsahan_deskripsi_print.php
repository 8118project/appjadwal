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

$perPage = ((int)$filters['per_page'] === 1) ? 1 : 2;
$isBlank = ($filters['mode'] === 'blank');

$items = array();
if ($isBlank) {
    $cntBlank = ($perPage === 2) ? 2 : 1;
    for ($i = 0; $i < $cntBlank; $i++) {
        $items[] = array(
            'is_blank'        => true,
            'names'           => array(),
            'kontingen_nama'  => '',
            'pelatih'         => '',
            'jenjang'         => '',
            'kelas_nama'      => 'GANDA',
            'klasifikasi'     => '',
            'gender'          => '',
            'gelanggang_kode' => '',
            'no_partai'       => 0,
        );
    }
} else {
    foreach ($entries as $e) {
        $e['is_blank'] = false;
        $items[] = $e;
    }
}

$pages = array_chunk($items, $perPage);
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<title>Blanko Keabsahan &amp; Deskripsi Senjata (Ganda) — <?= htmlspecialchars($eventNama, ENT_QUOTES, 'UTF-8') ?></title>
<style>
  @page { size: A4 portrait; margin: 6mm 9mm; }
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
  .dk-toolbar {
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
  .dk-btn { border: none; border-radius: 6px; padding: 7px 14px; font-size: 12.5px; font-weight: 700; cursor: pointer; }
  .dk-btn-primary { background: #dc2626; color: #ffffff; }
  .dk-btn-light { background: #334155; color: #ffffff; }

  .dk-page {
    max-width: 210mm;
    margin: 0 auto 14px;
    background: #ffffff;
    padding: 7mm 9mm;
    border-radius: 8px;
    box-shadow: 0 4px 16px rgba(15, 23, 42, 0.10);
  }
  .dk-page + .dk-page { page-break-before: always; break-before: page; }

  .dk-cut-line { border-top: 1.4px dashed #94a3b8; margin: 7px 0; text-align: center; }
  .dk-cut-line span { position: relative; top: -8px; background: #ffffff; padding: 0 8px; font-size: 9px; color: #64748b; }

  .dk-card { border: 1.6px solid #0f172a; border-radius: 7px; overflow: hidden; background: #ffffff; }
  .dk-kop-accent { height: 4px; background: linear-gradient(90deg, #991b1b 0%, #dc2626 35%, #d97706 50%, #0f172a 65%, #1d4ed8 100%); }
  .dk-kop {
    display: flex; align-items: center; justify-content: space-between; gap: 10px;
    padding: 5px 10px; background: linear-gradient(180deg, #f8fafc 0%, #ffffff 100%);
    border-bottom: 1.3px solid #cbd5e1;
  }
  .dk-kop-logo { width: 42px; min-width: 42px; height: 38px; display: flex; align-items: center; justify-content: center; }
  .dk-kop-logo img { max-height: 36px; max-width: 40px; object-fit: contain; }
  .dk-kop-center { flex: 1; text-align: center; line-height: 1.15; }
  .dk-kop-event { font-size: 10px; font-weight: 900; color: #0f172a; text-transform: uppercase; }
  .dk-kop-sub { font-size: 7.5px; font-weight: 700; color: #475569; text-transform: uppercase; margin-top: 1px; }
  .dk-kop-badge {
    display: inline-block; margin-top: 2px; padding: 1.5px 12px; border-radius: 999px;
    background: #1d4ed8; color: #ffffff; font-size: 9px; font-weight: 800; letter-spacing: 0.6px; text-transform: uppercase;
  }

  .dk-body { padding: 6px 10px 7px; }

  .dk-meta-strip {
    display: flex; align-items: center; justify-content: space-between; gap: 6px;
    margin-bottom: 5px; font-size: 9px;
  }
  .dk-box-group { display: inline-flex; border: 1.3px solid #0f172a; border-radius: 4px; overflow: hidden; }
  .dk-box-cell {
    padding: 2px 8px; font-size: 8.5px; font-weight: 800; min-height: 20px;
    display: inline-flex; align-items: center; justify-content: center; background: #ffffff;
  }
  .dk-box-cell + .dk-box-cell { border-left: 1.1px solid #0f172a; }
  .dk-box-active { background: #0f172a; color: #ffffff; }
  .dk-box-crossed { text-decoration: line-through; color: #94a3b8; font-weight: 500; background: #f8fafc; }
  .dk-partai-pill {
    border: 1.3px solid #b45309; background: #fef3c7; color: #78350f;
    border-radius: 4px; padding: 2px 8px; font-size: 9.5px; font-weight: 900;
  }

  table.dk-info { width: 100%; border-collapse: collapse; font-size: 9px; margin-bottom: 5px; border: 1.2px solid #334155; }
  table.dk-info td { border: 1px solid #64748b; padding: 2.5px 6px; }
  table.dk-info td.lbl { width: 15%; background: #f1f5f9; font-weight: 800; color: #0f172a; }
  table.dk-info td.val { width: 35%; font-weight: 700; }

  /* Tabel Pemeriksaan Senjata (sama seperti Tunggal) */
  table.dk-tbl { width: 100%; border-collapse: collapse; font-size: 8.5px; border: 1.3px solid #0f172a; }
  table.dk-tbl th, table.dk-tbl td { border: 1px solid #475569; padding: 2.5px 5px; vertical-align: middle; }
  table.dk-tbl thead th { background: #0f172a; color: #ffffff; text-align: center; font-size: 8px; text-transform: uppercase; }
  .text-c { text-align: center; }
  .fw-b { font-weight: 700; }
  .chk-box { display: inline-block; width: 10px; height: 10px; border: 1.2px solid #0f172a; border-radius: 2px; vertical-align: middle; margin-right: 2px; }

  /* Blok Tambahan Deskripsi Senjata Jatuh */
  .dk-jatuh-wrap {
    margin-top: 5px;
    padding: 4px 8px;
    border: 1.3px solid #1d4ed8;
    border-radius: 4px;
    background: #eff6ff;
  }
  .dk-jatuh-title {
    text-align: center;
    font-size: 8.5px;
    font-weight: 900;
    color: #1e3a8a;
    text-transform: uppercase;
    letter-spacing: 0.5px;
    margin-bottom: 3px;
  }
  table.dk-jatuh-tbl {
    width: 76%;
    margin: 0 auto;
    border-collapse: collapse;
    font-size: 9px;
    background: #ffffff;
    border: 1.6px double #0f172a;
  }
  table.dk-jatuh-tbl th, table.dk-jatuh-tbl td {
    border: 1px solid #0f172a;
    padding: 2.5px 8px;
    text-align: center;
  }
  table.dk-jatuh-tbl thead th {
    background: #0f172a;
    color: #ffffff;
    font-size: 8.5px;
    font-weight: 800;
    letter-spacing: 2px;
  }
  .dk-tambahan {
    text-align: center;
    margin-top: 4px;
    font-size: 9px;
    font-weight: 800;
    color: #0f172a;
  }

  .dk-verdict {
    display: flex; align-items: center; justify-content: space-between; gap: 8px;
    margin-top: 5px; padding: 3px 9px;
    border: 1.3px solid #0f172a; border-radius: 4px; background: #f8fafc; font-size: 9px; font-weight: 800;
  }

  .dk-sign {
    display: grid; grid-template-columns: 1fr 1fr; gap: 20px;
    margin-top: 5px; text-align: center; font-size: 9px;
  }
  .dk-sign-space { height: 20px; }

  @media print {
    body { background: #ffffff; padding: 0; }
    .dk-toolbar { display: none !important; }
    .dk-page { box-shadow: none; padding: 0; margin: 0; max-width: 100%; border-radius: 0; }
  }
</style>
<?= function_exists('kop_template_style_tag') ? kop_template_style_tag(isset($active_turnamen) ? $active_turnamen : null) : '' ?>
</head>
<body>

<div class="dk-toolbar">
  <div><strong>Blanko Keabsahan &amp; Deskripsi Senjata (Ganda)</strong> &mdash; <?= $isBlank ? 'Mode Blanko Kosong' : (count($items) . ' Pasangan Ganda') ?> (<?= $perPage ?> form / halaman A4).</div>
  <div style="display:flex;gap:8px;">
    <button type="button" class="dk-btn dk-btn-primary" onclick="window.print()">Simpan PDF / Cetak</button>
    <button type="button" class="dk-btn dk-btn-light" onclick="window.close()">Tutup</button>
  </div>
</div>

<?php if (empty($pages)): ?>
  <div class="dk-page" style="text-align:center;padding:30px;">Tidak ada data pasangan Jurus Ganda untuk dicetak.</div>
<?php else: ?>
  <?php foreach ($pages as $pgItems): ?>
    <div class="dk-page">
      <?php foreach ($pgItems as $idx => $it):
        $p1 = isset($it['names'][0]) ? strtoupper($it['names'][0]) : '';
        $p2 = isset($it['names'][1]) ? strtoupper($it['names'][1]) : '';
        $gd = strtoupper((string)$it['gender']);
        $isPa = ($gd === 'PUTRA');
        $isPi = ($gd === 'PUTRI');
        $partaiDisp = ((int)$it['no_partai'] > 0) ? ('PARTAI ' . (int)$it['no_partai'] . ($it['gelanggang_kode'] !== '' ? ' (' . strtoupper($it['gelanggang_kode']) . ')' : '')) : 'PARTAI: .........';
      ?>
        <?php if ($idx > 0): ?>
          <div class="dk-cut-line"><span>&#9986; potong di sini</span></div>
        <?php endif; ?>

        <div class="dk-card">
          <div class="dk-kop-accent"></div>
          <div class="dk-kop">
            <div class="dk-kop-logo"><?php if ($logoLeft !== ''): ?><img src="<?= $logoLeft ?>" alt="Logo Kiri"><?php endif; ?></div>
            <div class="dk-kop-center">
              <div class="dk-kop-event"><?= $eventNamaHtml ?></div>
              <?php if ($eventSub !== ''): ?><div class="dk-kop-sub"><?= htmlspecialchars($eventSub, ENT_QUOTES, 'UTF-8') ?></div><?php endif; ?>
              <div class="dk-kop-badge">BLANKO KEABSAHAN &amp; DESKRIPSI SENJATA (GANDA)</div>
            </div>
            <div class="dk-kop-logo"><?php if ($logoRight !== ''): ?><img src="<?= $logoRight ?>" alt="Logo Kanan"><?php endif; ?></div>
          </div>

          <div class="dk-body">
            <div class="dk-meta-strip">
              <span class="dk-box-group">
                <span class="dk-box-cell dk-box-active">GANDA</span>
                <span class="dk-box-cell <?= $isPa ? 'dk-box-active' : ($isPi ? 'dk-box-crossed' : '') ?>">PUTRA</span>
                <span class="dk-box-cell <?= $isPi ? 'dk-box-active' : ($isPa ? 'dk-box-crossed' : '') ?>">PUTRI</span>
              </span>
              <span class="dk-partai-pill"><?= htmlspecialchars($partaiDisp, ENT_QUOTES, 'UTF-8') ?></span>
            </div>

            <table class="dk-info">
              <tr>
                <td class="lbl">PESILAT 1</td>
                <td class="val"><?= htmlspecialchars($p1, ENT_QUOTES, 'UTF-8') ?></td>
                <td class="lbl">KONTINGEN</td>
                <td class="val"><?= htmlspecialchars(strtoupper((string)$it['kontingen_nama']), ENT_QUOTES, 'UTF-8') ?></td>
              </tr>
              <tr>
                <td class="lbl">PESILAT 2</td>
                <td class="val"><?= htmlspecialchars($p2, ENT_QUOTES, 'UTF-8') ?></td>
                <td class="lbl">JENJANG / TINGKAT</td>
                <td class="val"><?= htmlspecialchars(strtoupper(trim($it['jenjang'] . ($it['klasifikasi'] !== '' ? ' · ' . $it['klasifikasi'] : ''))), ENT_QUOTES, 'UTF-8') ?></td>
              </tr>
            </table>

            <!-- Tabel Pemeriksaan Senjata (sama seperti Tunggal) -->
            <table class="dk-tbl">
              <thead>
                <tr>
                  <th style="width:22px;">No</th>
                  <th style="width:105px;">Jenis Senjata</th>
                  <th>Kriteria Pemeriksaan (Standar IPSI)</th>
                  <th style="width:62px;">Ukuran</th>
                  <th style="width:88px;">Hasil Cek</th>
                  <th style="width:85px;">Keterangan</th>
                </tr>
              </thead>
              <tbody>
                <tr>
                  <td class="text-c fw-b">1</td>
                  <td class="fw-b">Golok / Parang</td>
                  <td>Logam/kayu tumpul, tidak tajam/runcing, gagang kokoh (UD/PR: 20–30 cm; RM/DW: 30–40 cm)</td>
                  <td class="text-c">..... cm</td>
                  <td class="text-c"><span class="chk-box"></span>Sah &nbsp;<span class="chk-box"></span>Tdk</td>
                  <td></td>
                </tr>
                <tr>
                  <td class="text-c fw-b">2</td>
                  <td class="fw-b">Toya / Tongkat</td>
                  <td>Rotan alami, lurus, tidak retak/pecah (UD/PR: 100–150 cm; RM/DW: 150–180 cm, &Oslash; 1,5–3 cm)</td>
                  <td class="text-c">..... cm</td>
                  <td class="text-c"><span class="chk-box"></span>Sah &nbsp;<span class="chk-box"></span>Tdk</td>
                  <td></td>
                </tr>
                <tr>
                  <td class="text-c fw-b">3</td>
                  <td class="fw-b">Senjata Nusantara / Tambahan</td>
                  <td>Celurit, Trisula, Kipas, Keris, Pisau, dll &mdash; Tumpul, tidak membahayakan &amp; aman</td>
                  <td class="text-c">..... cm</td>
                  <td class="text-c"><span class="chk-box"></span>Sah &nbsp;<span class="chk-box"></span>Tdk</td>
                  <td></td>
                </tr>
              </tbody>
            </table>

            <!-- Tambahan Deskripsi Senjata Jatuh (Khusus Ganda) -->
            <div class="dk-jatuh-wrap">
              <div class="dk-jatuh-title">Deskripsi Senjata Jatuh (Kategori Ganda)</div>
              <table class="dk-jatuh-tbl">
                <thead>
                  <tr>
                    <th style="width:45%;">S E N J A T A</th>
                    <th style="width:55%;">J A T U H</th>
                  </tr>
                </thead>
                <tbody>
                  <tr>
                    <td class="fw-b">Golok</td>
                    <td>.................. &nbsp; kali</td>
                  </tr>
                  <tr>
                    <td class="fw-b">Toya</td>
                    <td>.................. &nbsp; Kali</td>
                  </tr>
                </tbody>
              </table>
              <div class="dk-tambahan">
                Senjata Tambahan : ................................. &nbsp; jatuh / tidak jatuh
              </div>
              <div class="dk-tambahan">
                Diakhiri dengan : .................................................................
              </div>
            </div>

            <div class="dk-verdict">
              <span>KEPUTUSAN PEMERIKSAAN SENJATA :</span>
              <span><span class="chk-box"></span> DINYATAKAN SAH &nbsp;&nbsp;&nbsp; <span class="chk-box"></span> TIDAK SAH (WAJIB GANTI)</span>
            </div>

            <div class="dk-sign">
              <div>
                <div>Official Kontingen &nbsp; <?= htmlspecialchars($it['kontingen_nama'] ?: '....................', ENT_QUOTES, 'UTF-8') ?></div>
                <div class="dk-sign-space"></div>
                <div class="fw-b">( <?= htmlspecialchars($it['pelatih'] ?: '....................................', ENT_QUOTES, 'UTF-8') ?> )</div>
              </div>
              <div>
                <div><?= htmlspecialchars($eventTempat !== '' ? $eventTempat : '....................', ENT_QUOTES, 'UTF-8') ?>, ____ / ____ / <?= date('Y') ?></div>
                <div class="fw-b">Petugas Pemeriksa Senjata</div>
                <div class="dk-sign-space"></div>
                <div class="fw-b">( .................................... )</div>
              </div>
            </div>
          </div>
        </div>
      <?php endforeach; ?>
    </div>
  <?php endforeach; ?>
<?php endif; ?>

</body>
</html>
