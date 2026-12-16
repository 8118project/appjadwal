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
            'kelas_nama'      => '',
            'jurus_type'      => '',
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
<title>Blanko Keabsahan Senjata — <?= htmlspecialchars($eventNama, ENT_QUOTES, 'UTF-8') ?></title>
<style>
  @page { size: A4 portrait; margin: 7mm 10mm; }
  * { box-sizing: border-box; }
  body {
    font-family: 'Segoe UI', Arial, Helvetica, sans-serif;
    margin: 0;
    padding: 14px;
    background: #eef2f7;
    color: #0f172a;
    -webkit-print-color-adjust: exact;
    print-color-adjust: exact;
  }
  .sn-toolbar {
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
  .sn-btn { border: none; border-radius: 6px; padding: 7px 14px; font-size: 12.5px; font-weight: 700; cursor: pointer; }
  .sn-btn-primary { background: #dc2626; color: #ffffff; }
  .sn-btn-light { background: #334155; color: #ffffff; }

  .sn-page {
    max-width: 210mm;
    margin: 0 auto 14px;
    background: #ffffff;
    padding: 8mm 10mm;
    border-radius: 8px;
    box-shadow: 0 4px 16px rgba(15, 23, 42, 0.10);
  }
  .sn-page + .sn-page { page-break-before: always; break-before: page; }

  .sn-cut-line { border-top: 1.5px dashed #94a3b8; margin: 10px 0; text-align: center; }
  .sn-cut-line span { position: relative; top: -8px; background: #ffffff; padding: 0 8px; font-size: 9.5px; color: #64748b; }

  .sn-card { border: 1.8px solid #0f172a; border-radius: 8px; overflow: hidden; background: #ffffff; }
  .sn-kop-accent { height: 5px; background: linear-gradient(90deg, #991b1b 0%, #dc2626 35%, #d97706 50%, #0f172a 65%, #1d4ed8 100%); }
  .sn-kop {
    display: flex; align-items: center; justify-content: space-between; gap: 10px;
    padding: 6px 12px; background: linear-gradient(180deg, #f8fafc 0%, #ffffff 100%);
    border-bottom: 1.5px solid #cbd5e1;
  }
  .sn-kop-logo { width: 48px; min-width: 48px; height: 44px; display: flex; align-items: center; justify-content: center; }
  .sn-kop-logo img { max-height: 42px; max-width: 46px; object-fit: contain; }
  .sn-kop-center { flex: 1; text-align: center; line-height: 1.2; }
  .sn-kop-event { font-size: 10.5px; font-weight: 900; color: #0f172a; text-transform: uppercase; }
  .sn-kop-sub { font-size: 8px; font-weight: 700; color: #475569; text-transform: uppercase; margin-top: 1px; }
  .sn-kop-badge {
    display: inline-block; margin-top: 3px; padding: 2px 12px; border-radius: 999px;
    background: #b91c1c; color: #ffffff; font-size: 9.5px; font-weight: 800; letter-spacing: 0.7px; text-transform: uppercase;
  }
  .sn-kop-hint { font-size: 8px; color: #334155; font-weight: 700; margin-top: 2px; }

  .sn-body { padding: 7px 11px 8px; }
  .sn-meta-strip {
    display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 6px;
    margin-bottom: 6px; font-size: 9.5px;
  }
  .sn-box-group { display: inline-flex; border: 1.3px solid #0f172a; border-radius: 4px; overflow: hidden; }
  .sn-box-cell {
    padding: 2.5px 7px; font-size: 9px; font-weight: 800; min-height: 22px;
    display: inline-flex; align-items: center; justify-content: center; background: #ffffff;
  }
  .sn-box-cell + .sn-box-cell { border-left: 1.1px solid #0f172a; }
  .sn-box-active { background: #0f172a; color: #ffffff; }
  .sn-box-crossed { text-decoration: line-through; color: #94a3b8; font-weight: 500; background: #f8fafc; }
  .sn-partai-pill {
    border: 1.4px solid #b45309; background: #fef3c7; color: #78350f;
    border-radius: 4px; padding: 2px 9px; font-size: 10.5px; font-weight: 900;
  }

  table.sn-info { width: 100%; border-collapse: collapse; font-size: 9.5px; margin-bottom: 6px; border: 1.2px solid #334155; }
  table.sn-info td { border: 1px solid #64748b; padding: 3.5px 6px; }
  table.sn-info td.lbl { width: 16%; background: #f1f5f9; font-weight: 800; color: #0f172a; }
  table.sn-info td.val { width: 34%; font-weight: 700; }

  table.sn-tbl { width: 100%; border-collapse: collapse; font-size: 9px; border: 1.4px solid #0f172a; }
  table.sn-tbl th, table.sn-tbl td { border: 1px solid #475569; padding: 3.5px 5px; vertical-align: middle; }
  table.sn-tbl thead th { background: #0f172a; color: #ffffff; text-align: center; font-size: 8.5px; text-transform: uppercase; }
  .text-c { text-align: center; }
  .fw-b { font-weight: 700; }
  .chk-box { display: inline-block; width: 11px; height: 11px; border: 1.3px solid #0f172a; border-radius: 2px; vertical-align: middle; margin-right: 2px; }

  .sn-verdict {
    display: flex; align-items: center; justify-content: space-between; gap: 10px;
    margin-top: 6px; padding: 4px 10px;
    border: 1.4px solid #0f172a; border-radius: 4px; background: #f8fafc; font-size: 10px; font-weight: 800;
  }
  .sn-ganda-desc {
    margin-top: 6px;
    padding: 6px 10px;
    border: 1.4px solid #1d4ed8;
    border-radius: 5px;
    background: #eff6ff;
  }
  .sn-ganda-desc-title {
    font-size: 9px;
    font-weight: 900;
    color: #1e3a8a;
    text-transform: uppercase;
    letter-spacing: 0.6px;
    text-align: center;
    margin-bottom: 4px;
  }
  table.sn-jatuh-tbl {
    width: 78%;
    margin: 0 auto;
    border-collapse: collapse;
    font-size: 9.5px;
    background: #ffffff;
    border: 1.6px double #0f172a;
  }
  table.sn-jatuh-tbl th, table.sn-jatuh-tbl td {
    border: 1px solid #0f172a;
    padding: 3px 8px;
    text-align: center;
  }
  table.sn-jatuh-tbl thead th {
    background: #0f172a;
    color: #ffffff;
    font-size: 9px;
    font-weight: 800;
    letter-spacing: 2px;
  }
  .sn-tambahan-line {
    text-align: center;
    margin-top: 5px;
    font-size: 9.5px;
    font-weight: 800;
    color: #0f172a;
  }
  .sn-sign {
    display: grid; grid-template-columns: 1fr 1fr; gap: 24px;
    margin-top: 7px; text-align: center; font-size: 9.5px;
  }
  .sn-sign-space { height: 24px; }

  @media print {
    body { background: #ffffff; padding: 0; }
    .sn-toolbar { display: none !important; }
    .sn-page { box-shadow: none; padding: 0; margin: 0; max-width: 100%; border-radius: 0; }
  }
</style>
<?= function_exists('kop_template_style_tag') ? kop_template_style_tag(isset($active_turnamen) ? $active_turnamen : null) : '' ?>
</head>
<body>

<div class="sn-toolbar">
  <div><strong>Blanko Keabsahan Senjata (Jurus)</strong> &mdash; <?= $isBlank ? 'Mode Blanko Kosong' : (count($items) . ' Peserta / Pasangan') ?> (<?= $perPage ?> form / halaman A4).</div>
  <div style="display:flex;gap:8px;">
    <button type="button" class="sn-btn sn-btn-primary" onclick="window.print()">Simpan PDF / Cetak</button>
    <button type="button" class="sn-btn sn-btn-light" onclick="window.close()">Tutup</button>
  </div>
</div>

<?php if (empty($pages)): ?>
  <div class="sn-page" style="text-align:center;padding:30px;">Tidak ada data peserta jurus untuk dicetak.</div>
<?php else: ?>
  <?php foreach ($pages as $pgItems): ?>
    <div class="sn-page">
      <?php foreach ($pgItems as $idx => $it):
        $jt   = strtoupper((string)$it['jurus_type']);
        $gd   = strtoupper((string)$it['gender']);
        $isT  = ($jt === 'TUNGGAL');
        $isTB = ($jt === 'TUNGGAL BEBAS');
        $isG  = ($jt === 'GANDA');
        $isPa = ($gd === 'PUTRA');
        $isPi = ($gd === 'PUTRI');
        $namaStr = !empty($it['names']) ? strtoupper(implode(' / ', $it['names'])) : '';
        $partaiDisp = ((int)$it['no_partai'] > 0) ? ('PARTAI ' . (int)$it['no_partai'] . ($it['gelanggang_kode'] !== '' ? ' (' . strtoupper($it['gelanggang_kode']) . ')' : '')) : 'PARTAI: .........';
      ?>
        <?php if ($idx > 0): ?>
          <div class="sn-cut-line"><span>&#9986; potong di sini</span></div>
        <?php endif; ?>

        <div class="sn-card">
          <div class="sn-kop-accent"></div>
          <div class="sn-kop">
            <div class="sn-kop-logo"><?php if ($logoLeft !== ''): ?><img src="<?= $logoLeft ?>" alt="Logo Kiri"><?php endif; ?></div>
            <div class="sn-kop-center">
              <div class="sn-kop-event"><?= $eventNamaHtml ?></div>
              <?php if ($eventSub !== ''): ?><div class="sn-kop-sub"><?= htmlspecialchars($eventSub, ENT_QUOTES, 'UTF-8') ?></div><?php endif; ?>
              <div class="sn-kop-badge">BLANKO KEABSAHAN SENJATA</div>
              <div class="sn-kop-hint">( Kategori Tunggal &middot; Tunggal Bebas / Solo &middot; Ganda )</div>
            </div>
            <div class="sn-kop-logo"><?php if ($logoRight !== ''): ?><img src="<?= $logoRight ?>" alt="Logo Kanan"><?php endif; ?></div>
          </div>

          <div class="sn-body">
            <div class="sn-meta-strip">
              <span class="sn-box-group">
                <span class="sn-box-cell <?= $isT ? 'sn-box-active' : ($jt !== '' ? 'sn-box-crossed' : '') ?>">TUNGGAL</span>
                <span class="sn-box-cell <?= $isTB ? 'sn-box-active' : ($jt !== '' ? 'sn-box-crossed' : '') ?>">TUNGGAL BEBAS</span>
                <span class="sn-box-cell <?= $isG ? 'sn-box-active' : ($jt !== '' ? 'sn-box-crossed' : '') ?>">GANDA</span>
              </span>
              <span class="sn-box-group">
                <span class="sn-box-cell <?= $isPa ? 'sn-box-active' : ($isPi ? 'sn-box-crossed' : '') ?>">PUTRA</span>
                <span class="sn-box-cell <?= $isPi ? 'sn-box-active' : ($isPa ? 'sn-box-crossed' : '') ?>">PUTRI</span>
              </span>
              <span class="sn-partai-pill"><?= htmlspecialchars($partaiDisp, ENT_QUOTES, 'UTF-8') ?></span>
            </div>

            <table class="sn-info">
              <tr>
                <td class="lbl">NAMA PESILAT</td>
                <td class="val"><?= htmlspecialchars($namaStr, ENT_QUOTES, 'UTF-8') ?></td>
                <td class="lbl">JENJANG</td>
                <td class="val"><?= htmlspecialchars(strtoupper((string)$it['jenjang']), ENT_QUOTES, 'UTF-8') ?></td>
              </tr>
              <tr>
                <td class="lbl">KONTINGEN</td>
                <td class="val"><?= htmlspecialchars(strtoupper((string)$it['kontingen_nama']), ENT_QUOTES, 'UTF-8') ?></td>
                <td class="lbl">KELAS / TINGKAT</td>
                <td class="val"><?= htmlspecialchars(strtoupper(trim($it['kelas_nama'] . ($it['klasifikasi'] !== '' ? ' · ' . $it['klasifikasi'] : ''))), ENT_QUOTES, 'UTF-8') ?></td>
              </tr>
            </table>

            <table class="sn-tbl">
              <thead>
                <tr>
                  <th style="width:24px;">No</th>
                  <th style="width:110px;">Jenis Senjata</th>
                  <th>Kriteria Pemeriksaan (Standar IPSI)</th>
                  <th style="width:68px;">Ukuran</th>
                  <th style="width:94px;">Hasil Cek</th>
                  <th style="width:95px;">Keterangan</th>
                </tr>
              </thead>
              <tbody>
                <tr>
                  <td class="text-c fw-b">1</td>
                  <td class="fw-b">Golok / Parang</td>
                  <td>Logam/kayu tumpul, tidak tajam/runcing, gagang kokoh (UD/PR: 20–30 cm; RM/DW: 30–40 cm)</td>
                  <td class="text-c">...... cm</td>
                  <td class="text-c"><span class="chk-box"></span>Sah &nbsp;<span class="chk-box"></span>Tdk</td>
                  <td></td>
                </tr>
                <tr>
                  <td class="text-c fw-b">2</td>
                  <td class="fw-b">Toya / Tongkat</td>
                  <td>Rotan alami, lurus, tidak retak/pecah (UD/PR: 100–150 cm; RM/DW: 150–180 cm, &Oslash; 1,5–3 cm)</td>
                  <td class="text-c">...... cm</td>
                  <td class="text-c"><span class="chk-box"></span>Sah &nbsp;<span class="chk-box"></span>Tdk</td>
                  <td></td>
                </tr>
                <tr>
                  <td class="text-c fw-b">3</td>
                  <td class="fw-b">Senjata Nusantara / Tambahan*</td>
                  <td>Khusus Ganda / Tunggal Bebas (Celurit, Trisula, Kipas, Keris, Pisau, dll) &mdash; Tumpul &amp; aman</td>
                  <td class="text-c">...... cm</td>
                  <td class="text-c"><span class="chk-box"></span>Sah &nbsp;<span class="chk-box"></span>Tdk</td>
                  <td></td>
                </tr>
              </tbody>
            </table>

            <?php if ($isG || $it['is_blank']): ?>
              <div class="sn-ganda-desc">
                <div class="sn-ganda-desc-title">Deskripsi Senjata (Khusus Kategori Ganda)</div>
                <table class="sn-jatuh-tbl">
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
                      <td>.................. &nbsp; kali</td>
                    </tr>
                  </tbody>
                </table>
                <div class="sn-tambahan-line">
                  Senjata Tambahan : ................................. &nbsp; jatuh / tidak jatuh
                </div>
                <div class="sn-tambahan-line">
                  Diakhiri dengan : .................................................................
                </div>
              </div>
            <?php endif; ?>

            <div class="sn-verdict">
              <span>KEPUTUSAN PEMERIKSAAN SENJATA :</span>
              <span><span class="chk-box"></span> DINYATAKAN SAH &nbsp;&nbsp;&nbsp; <span class="chk-box"></span> TIDAK SAH (WAJIB GANTI)</span>
            </div>

            <div class="sn-sign">
              <div>
                <div>Menyerahkan / Mengkonfirmasi,</div>
                <div class="fw-b">Manager / Pelatih Kontingen</div>
                <div class="sn-sign-space"></div>
                <div class="fw-b">( ............................................ )</div>
              </div>
              <div>
                <div><?= htmlspecialchars($eventTempat !== '' ? $eventTempat : '........................', ENT_QUOTES, 'UTF-8') ?>, ____ / ____ / <?= date('Y') ?></div>
                <div class="fw-b">Petugas Pemeriksa Senjata</div>
                <div class="sn-sign-space"></div>
                <div class="fw-b">( ............................................ )</div>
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
