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

$parseSide = function($label, $kontingenDb = '') {
    $raw = trim((string)$label);
    if ($raw === '' || stripos($raw, 'BYE') === 0 || stripos($raw, 'PEMENANG') !== FALSE) {
        return array('nama' => '', 'kontingen' => '');
    }
    $raw = preg_replace('/^\d+\.\s*/', '', $raw);
    $kt = trim((string)$kontingenDb);
    if ($kt !== '') {
        $suffix = ' (' . $kt . ')';
        if (strlen($raw) > strlen($suffix) && strcasecmp(substr($raw, -strlen($suffix)), $suffix) === 0) {
            return array('nama' => trim(substr($raw, 0, -strlen($suffix))), 'kontingen' => $kt);
        }
        return array('nama' => $raw, 'kontingen' => $kt);
    }
    if (preg_match('/^(.*?)\s*\(([^()]+)\)\s*$/', $raw, $m)) {
        return array('nama' => trim($m[1]), 'kontingen' => trim($m[2]));
    }
    return array('nama' => $raw, 'kontingen' => '');
};

$items = array();
if ($isBlank) {
    $cntBlank = ($perPage === 2) ? 2 : 1;
    for ($i = 0; $i < $cntBlank; $i++) {
        $items[] = array(
            'is_blank'   => true,
            'babak'      => '',
            'kelas'      => '',
            'jenjang'    => '',
            'gender'     => '',
            'no_partai'  => '',
            'gelanggang' => '',
            'merah_nama' => '',
            'merah_kt'   => '',
            'biru_nama'  => '',
            'biru_kt'    => '',
        );
    }
} else {
    foreach ($partai_list as $pt) {
        $mSide = $parseSide($pt->sudut_merah_label, isset($pt->merah_kontingen) ? $pt->merah_kontingen : '');
        $bSide = $parseSide($pt->sudut_biru_label, isset($pt->biru_kontingen) ? $pt->biru_kontingen : '');
        $items[] = array(
            'is_blank'   => false,
            'babak'      => strtoupper(trim((string)$pt->babak)),
            'kelas'      => strtoupper(trim((string)$pt->kategori_nama)),
            'jenjang'    => strtoupper(trim((string)$pt->kategori_jenjang)),
            'gender'     => strtoupper(trim((string)$pt->kategori_gender)),
            'no_partai'  => ((int)$pt->no_partai > 0) ? (string)(int)$pt->no_partai : '',
            'gelanggang' => strtoupper(trim((string)$pt->gelanggang_kode)),
            'merah_nama' => strtoupper($mSide['nama']),
            'merah_kt'   => strtoupper($mSide['kontingen']),
            'biru_nama'  => strtoupper($bSide['nama']),
            'biru_kt'    => strtoupper($bSide['kontingen']),
        );
    }
}

$pages = array_chunk($items, $perPage);
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<title>Keabsahan Berat Badan — <?= htmlspecialchars($eventNama, ENT_QUOTES, 'UTF-8') ?></title>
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
  .tb-toolbar {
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
  .tb-btn {
    border: none;
    border-radius: 6px;
    padding: 7px 14px;
    font-size: 12.5px;
    font-weight: 700;
    cursor: pointer;
  }
  .tb-btn-primary { background: #dc2626; color: #ffffff; }
  .tb-btn-success { background: #16a34a; color: #ffffff; }
  .tb-btn-success:disabled { opacity: 0.7; cursor: wait; }
  .tb-btn-light { background: #334155; color: #ffffff; }
  .tb-select {
    border: 1px solid #475569;
    border-radius: 6px;
    padding: 6px 10px;
    font-size: 12px;
    font-weight: 600;
    background: #1e293b;
    color: #ffffff;
    cursor: pointer;
  }

  .tb-page {
    max-width: 210mm;
    margin: 0 auto 14px;
    background: #ffffff;
    padding: 8mm 10mm;
    border-radius: 8px;
    box-shadow: 0 4px 16px rgba(15, 23, 42, 0.10);
  }
  .tb-page + .tb-page {
    page-break-before: always;
    break-before: page;
  }

  .tb-cut-line {
    border-top: 1.5px dashed #94a3b8;
    margin: 10px 0;
    position: relative;
    text-align: center;
  }
  .tb-cut-line span {
    position: relative;
    top: -8px;
    background: #ffffff;
    padding: 0 8px;
    font-size: 9.5px;
    color: #64748b;
  }

  /* Kartu Form Resmi */
  .tb-card {
    border: 1.8px solid #0f172a;
    border-radius: 8px;
    overflow: hidden;
    background: #ffffff;
  }
  .tb-kop-accent {
    height: 5px;
    background: linear-gradient(90deg, #991b1b 0%, #dc2626 35%, #d97706 50%, #0f172a 65%, #1d4ed8 100%);
  }
  .tb-kop {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 10px;
    padding: 7px 12px 6px;
    background: linear-gradient(180deg, #f8fafc 0%, #ffffff 100%);
    border-bottom: 1.5px solid #cbd5e1;
  }
  .tb-kop-logo {
    width: 50px;
    min-width: 50px;
    height: 46px;
    display: flex;
    align-items: center;
    justify-content: center;
  }
  .tb-kop-logo img {
    max-height: 44px;
    max-width: 48px;
    object-fit: contain;
  }
  .tb-kop-center {
    flex: 1;
    text-align: center;
    line-height: 1.2;
  }
  .tb-kop-event {
    font-size: 11px;
    font-weight: 900;
    color: #0f172a;
    text-transform: uppercase;
    letter-spacing: 0.3px;
  }
  .tb-kop-sub {
    font-size: 8.5px;
    font-weight: 700;
    color: #475569;
    text-transform: uppercase;
    margin-top: 1px;
  }
  .tb-kop-badge {
    display: inline-block;
    margin-top: 4px;
    padding: 2px 12px;
    border-radius: 999px;
    background: #0f172a;
    color: #ffffff;
    font-size: 10px;
    font-weight: 800;
    letter-spacing: 0.8px;
    text-transform: uppercase;
  }
  .tb-kop-hint {
    font-size: 8.5px;
    color: #b91c1c;
    font-weight: 700;
    margin-top: 2px;
  }

  .tb-body {
    padding: 8px 12px 9px;
  }

  .tb-meta-row {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 10px;
    margin-bottom: 6px;
    font-size: 10.5px;
  }
  .tb-meta-left, .tb-meta-right {
    display: flex;
    align-items: center;
    gap: 6px;
  }
  .tb-dots {
    display: inline-block;
    min-width: 115px;
    border-bottom: 1.2px dotted #334155;
    font-weight: 800;
    color: #0f172a;
    padding: 0 4px;
    text-align: center;
  }
  .tb-box-group {
    display: inline-flex;
    border: 1.4px solid #0f172a;
    border-radius: 4px;
    overflow: hidden;
  }
  .tb-box-cell {
    padding: 3px 8px;
    font-size: 10px;
    font-weight: 800;
    min-height: 24px;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    background: #ffffff;
  }
  .tb-box-cell + .tb-box-cell {
    border-left: 1.2px solid #0f172a;
  }
  .tb-box-kelas {
    min-width: 100px;
    background: #f8fafc;
    color: #0f172a;
  }
  .tb-box-gender-active {
    background: #0f172a;
    color: #ffffff;
  }
  .is-crossed {
    text-decoration: line-through;
    color: #94a3b8;
    font-weight: 500;
    background: #f8fafc;
  }
  .tb-box-partai {
    border: 1.5px solid #b45309;
    background: #fef3c7;
    color: #78350f;
    border-radius: 4px;
    min-width: 104px;
    min-height: 24px;
    padding: 3px 10px;
    font-size: 12px;
    font-weight: 900;
    display: inline-flex;
    align-items: center;
    justify-content: center;
  }

  .tb-antara {
    text-align: center;
    font-size: 10px;
    font-weight: 800;
    text-transform: uppercase;
    letter-spacing: 0.6px;
    color: #334155;
    margin: 5px 0 4px;
  }

  table.tb-main {
    width: 100%;
    border-collapse: collapse;
    table-layout: fixed;
    font-size: 10px;
  }
  table.tb-main td, table.tb-main th {
    border: 1.3px solid #334155;
    padding: 4px 6px;
    text-align: center;
    vertical-align: middle;
    height: 23px;
  }
  table.tb-main th.hdr-merah {
    background: #dc2626;
    color: #ffffff;
    border-color: #991b1b;
    font-size: 11.5px;
    font-weight: 900;
    letter-spacing: 0.5px;
    height: 25px;
  }
  table.tb-main th.hdr-biru {
    background: #1d4ed8;
    color: #ffffff;
    border-color: #1e3a8a;
    font-size: 11.5px;
    font-weight: 900;
    letter-spacing: 0.5px;
    height: 25px;
  }
  table.tb-main th.hdr-mid-empty {
    border: none;
    background: transparent;
  }
  table.tb-main td.lbl-mid {
    background: #f1f5f9;
    color: #0f172a;
    font-size: 9.5px;
    font-weight: 800;
    letter-spacing: 0.3px;
  }
  table.tb-main td.val-merah {
    background: #fff5f5;
    color: #0f172a;
    font-weight: 700;
  }
  table.tb-main td.val-biru {
    background: #eff6ff;
    color: #0f172a;
    font-weight: 700;
  }
  table.tb-main td.bb-cell {
    background: #ffffff;
    height: 25px;
  }

  .tb-verdict-row {
    display: grid;
    grid-template-columns: 40% 20% 40%;
    margin-top: 6px;
  }
  .tb-verdict-card {
    border-radius: 4px;
    overflow: hidden;
  }
  .tb-verdict-card.is-merah { border: 1.4px solid #dc2626; }
  .tb-verdict-card.is-biru  { border: 1.4px solid #1d4ed8; }
  .tb-verdict-hdr {
    text-align: center;
    padding: 2.5px 6px;
    font-size: 9px;
    font-weight: 800;
    letter-spacing: 0.6px;
  }
  .tb-verdict-card.is-merah .tb-verdict-hdr { background: #fee2e2; color: #991b1b; border-bottom: 1px solid #fca5a5; }
  .tb-verdict-card.is-biru  .tb-verdict-hdr { background: #dbeafe; color: #1e40af; border-bottom: 1px solid #93c5fd; }
  .tb-verdict-body {
    text-align: center;
    padding: 4px 6px;
    font-size: 10.5px;
    font-weight: 900;
    color: #0f172a;
    background: #ffffff;
  }

  .tb-bottom-kelas {
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 8px;
    margin-top: 7px;
    font-size: 10px;
    font-weight: 600;
  }

  .tb-sign {
    text-align: center;
    margin-top: 8px;
    font-size: 10px;
  }
  .tb-sign-space { height: 28px; }

  @media print {
    body { background: #ffffff; padding: 0; }
    .tb-toolbar { display: none !important; }
    .tb-page { box-shadow: none; padding: 0; margin: 0; max-width: 100%; border-radius: 0; }
  }
</style>
<?= function_exists('kop_template_style_tag') ? kop_template_style_tag(isset($active_turnamen) ? $active_turnamen : null) : '' ?>
</head>
<body>

<div class="tb-toolbar">
  <div><strong>Blanko Keabsahan Berat Badan</strong> &mdash; <?= $isBlank ? 'Mode Blanko Kosong' : (count($items) . ' Partai Tanding') ?> (<?= $perPage ?> form / halaman A4).</div>
  <div style="display:flex;align-items:center;gap:8px;flex-wrap:wrap;">
    <?php if (!empty($pages)): ?>
      <select id="pdfDpiSelect" class="tb-select" title="Kualitas PDF">
        <option value="220" selected>Tajam 220 DPI</option>
        <option value="150">Super Cepat 150 DPI</option>
      </select>
      <button type="button" id="btnFastPdf" class="tb-btn tb-btn-success">Download PDF Cepat</button>
    <?php endif; ?>
    <button type="button" class="tb-btn tb-btn-primary" onclick="window.print()">Simpan PDF / Cetak</button>
    <button type="button" class="tb-btn tb-btn-light" onclick="window.close()">Tutup</button>
  </div>
</div>

<?php if (empty($pages)): ?>
  <div class="tb-page" style="text-align:center;padding:30px;">Tidak ada data partai tanding untuk dicetak.</div>
<?php else: ?>
  <?php foreach ($pages as $pgItems): ?>
    <div class="tb-page">
      <?php foreach ($pgItems as $idx => $it):
        $isPa = ($it['gender'] === 'PUTRA');
        $isPi = ($it['gender'] === 'PUTRI');
        $kelasLabel = trim($it['kelas'] . ($it['jenjang'] !== '' ? ' (' . $it['jenjang'] . ')' : ''));
        $partaiDisp = $it['no_partai'] !== '' ? ($it['no_partai'] . ($it['gelanggang'] !== '' ? ' (' . $it['gelanggang'] . ')' : '')) : '';
      ?>
        <?php if ($idx > 0): ?>
          <div class="tb-cut-line"><span>&#9986; potong di sini</span></div>
        <?php endif; ?>

        <div class="tb-card">
          <div class="tb-kop-accent"></div>
          <div class="tb-kop">
            <div class="tb-kop-logo">
              <?php if ($logoLeft !== ''): ?><img src="<?= $logoLeft ?>" alt="Logo Kiri"><?php endif; ?>
            </div>
            <div class="tb-kop-center">
              <div class="tb-kop-event"><?= $eventNamaHtml ?></div>
              <?php if ($eventSub !== ''): ?>
                <div class="tb-kop-sub"><?= htmlspecialchars($eventSub, ENT_QUOTES, 'UTF-8') ?></div>
              <?php endif; ?>
              <div class="tb-kop-badge">KEABSAHAN BERAT BADAN</div>
              <div class="tb-kop-hint">( Setiap kali akan bertanding )</div>
            </div>
            <div class="tb-kop-logo">
              <?php if ($logoRight !== ''): ?><img src="<?= $logoRight ?>" alt="Logo Kanan"><?php endif; ?>
            </div>
          </div>

          <div class="tb-body">
            <div class="tb-meta-row">
              <div class="tb-meta-left">
                <span>Pertandingan tanggal</span> : <span class="tb-dots">&nbsp;</span>
              </div>
              <div class="tb-meta-right">
                <span>Babak</span> : <span class="tb-dots"><?= htmlspecialchars($it['babak'], ENT_QUOTES, 'UTF-8') ?: '&nbsp;' ?></span>
              </div>
            </div>

            <div class="tb-meta-row">
              <div class="tb-meta-left">
                <strong style="margin-right:2px;">KELAS :</strong>
                <span class="tb-box-group">
                  <span class="tb-box-cell tb-box-kelas"><?= htmlspecialchars($kelasLabel, ENT_QUOTES, 'UTF-8') ?></span>
                  <span class="tb-box-cell <?= $isPa ? 'tb-box-gender-active' : ($isPi ? 'is-crossed' : '') ?>">PUTRA</span>
                  <span class="tb-box-cell <?= $isPi ? 'tb-box-gender-active' : ($isPa ? 'is-crossed' : '') ?>">PUTRI</span>
                </span>
              </div>
              <div class="tb-meta-right">
                <strong>Partai ke :</strong>
                <span class="tb-box-partai"><?= htmlspecialchars($partaiDisp, ENT_QUOTES, 'UTF-8') ?></span>
              </div>
            </div>

            <div class="tb-antara">Antara Pesilat :</div>

            <table class="tb-main">
              <colgroup>
                <col style="width:40%;">
                <col style="width:20%;">
                <col style="width:40%;">
              </colgroup>
              <thead>
                <tr>
                  <th class="hdr-biru">SUDUT BIRU</th>
                  <th class="hdr-mid-empty"></th>
                  <th class="hdr-merah">SUDUT MERAH</th>
                </tr>
              </thead>
              <tbody>
                <tr>
                  <td class="val-biru"><?= htmlspecialchars($it['biru_nama'], ENT_QUOTES, 'UTF-8') ?></td>
                  <td class="lbl-mid">NAMA</td>
                  <td class="val-merah"><?= htmlspecialchars($it['merah_nama'], ENT_QUOTES, 'UTF-8') ?></td>
                </tr>
                <tr>
                  <td class="val-biru"><?= htmlspecialchars($it['biru_kt'], ENT_QUOTES, 'UTF-8') ?></td>
                  <td class="lbl-mid">KONTINGEN</td>
                  <td class="val-merah"><?= htmlspecialchars($it['merah_kt'], ENT_QUOTES, 'UTF-8') ?></td>
                </tr>
                <tr>
                  <td class="bb-cell"></td>
                  <td class="lbl-mid">BERAT BADAN</td>
                  <td class="bb-cell"></td>
                </tr>
              </tbody>
            </table>

            <div class="tb-verdict-row">
              <div class="tb-verdict-card is-biru">
                <div class="tb-verdict-hdr">DINYATAKAN</div>
                <div class="tb-verdict-body">SAH &nbsp;/&nbsp; TIDAK SAH</div>
              </div>
              <div></div>
              <div class="tb-verdict-card is-merah">
                <div class="tb-verdict-hdr">DINYATAKAN</div>
                <div class="tb-verdict-body">SAH &nbsp;/&nbsp; TIDAK SAH</div>
              </div>
            </div>

            <div class="tb-bottom-kelas">
              <span>Bertanding dalam Kelas &nbsp;:</span>
              <span class="tb-box-group">
                <span class="tb-box-cell tb-box-kelas"><?= htmlspecialchars($kelasLabel, ENT_QUOTES, 'UTF-8') ?></span>
                <span class="tb-box-cell <?= $isPa ? 'tb-box-gender-active' : ($isPi ? 'is-crossed' : '') ?>">PUTRA</span>
                <span class="tb-box-cell <?= $isPi ? 'tb-box-gender-active' : ($isPa ? 'is-crossed' : '') ?>">PUTRI</span>
              </span>
            </div>

            <div class="tb-sign">
              <div><?= htmlspecialchars($eventTempat !== '' ? $eventTempat : '........................', ENT_QUOTES, 'UTF-8') ?> , ..........................................</div>
              <div style="margin-top:3px;font-weight:800;">Petugas Timbang Badan</div>
              <div class="tb-sign-space"></div>
              <div style="font-weight:700;">( ............................................ )</div>
            </div>
          </div>
        </div>
      <?php endforeach; ?>
    </div>
  <?php endforeach; ?>
<?php endif; ?>

<?php if (!empty($pages)):
  $eventLines = array();
  $b1 = (!empty($active_turnamen) && !empty($active_turnamen->nama)) ? strtoupper(trim((string)$active_turnamen->nama)) : 'KEJUARAAN PENCAK SILAT';
  $b2 = (!empty($active_turnamen) && !empty($active_turnamen->nama_baris_2)) ? strtoupper(trim((string)$active_turnamen->nama_baris_2)) : '';
  $eventLines[] = $b1;
  if ($b2 !== '') $eventLines[] = $b2;

  $pdfPayload = array(
    'pages'      => $pages,
    'perPage'    => $perPage,
    'isBlank'    => $isBlank,
    'eventLines' => $eventLines,
    'eventSub'   => $eventSub,
    'tempat'     => $eventTempat !== '' ? $eventTempat : '........................',
    'logoLeft'   => $logoLeft,
    'logoRight'  => $logoRight,
    'filename'   => $isBlank ? 'Keabsahan_Berat_Badan_Blanko.pdf' : 'Keabsahan_Berat_Badan.pdf',
  );
?>
<script>
(function() {
  var btn = document.getElementById('btnFastPdf');
  if (!btn) return;

  var DATA = <?= json_encode($pdfPayload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?>;

  function loadImg(url) {
    return new Promise(function(resolve) {
      if (!url) return resolve(null);
      var img = new Image();
      img.crossOrigin = 'anonymous';
      img.onload = function() { resolve(img); };
      img.onerror = function() { resolve(null); };
      img.src = url;
    });
  }

  function dataUrlToUint8(dataUrl) {
    var bin = atob(dataUrl.split(',')[1]);
    var arr = new Uint8Array(bin.length);
    for (var i = 0; i < bin.length; i++) arr[i] = bin.charCodeAt(i);
    return arr;
  }

  function buildPdfBlob(pages) {
    var enc = new TextEncoder();
    var chunks = [];
    var offset = 0;
    var offsets = [0];

    function pushStr(s) {
      var b = enc.encode(s);
      chunks.push(b);
      offset += b.length;
    }
    function pushBytes(b) {
      chunks.push(b);
      offset += b.length;
    }

    pushStr('%PDF-1.4\n%\xFF\xFF\xFF\xFF\n');

    var totalPages = pages.length;
    var kids = [];
    for (var i = 0; i < totalPages; i++) kids.push((3 + i * 3) + ' 0 R');

    offsets[1] = offset;
    pushStr('1 0 obj\n<< /Type /Catalog /Pages 2 0 R >>\nendobj\n');

    offsets[2] = offset;
    pushStr('2 0 obj\n<< /Type /Pages /Kids [' + kids.join(' ') + '] /Count ' + totalPages + ' >>\nendobj\n');

    for (var p = 0; p < totalPages; p++) {
      var pg = pages[p];
      var pageObj = 3 + p * 3;
      var contObj = pageObj + 1;
      var imgObj  = pageObj + 2;
      var stream  = 'q\n' + pg.wPt.toFixed(2) + ' 0 0 ' + pg.hPt.toFixed(2) + ' 0 0 cm\n/Im0 Do\nQ\n';

      offsets[pageObj] = offset;
      pushStr(pageObj + ' 0 obj\n<< /Type /Page /Parent 2 0 R /MediaBox [0 0 ' + pg.wPt.toFixed(2) + ' ' + pg.hPt.toFixed(2) + '] /Resources << /XObject << /Im0 ' + imgObj + ' 0 R >> >> /Contents ' + contObj + ' 0 R >>\nendobj\n');

      offsets[contObj] = offset;
      pushStr(contObj + ' 0 obj\n<< /Length ' + stream.length + ' >>\nstream\n' + stream + 'endstream\nendobj\n');

      offsets[imgObj] = offset;
      pushStr(imgObj + ' 0 obj\n<< /Type /XObject /Subtype /Image /Width ' + pg.pxW + ' /Height ' + pg.pxH + ' /ColorSpace /DeviceRGB /BitsPerComponent 8 /Filter /DCTDecode /Length ' + pg.jpegBytes.length + ' >>\nstream\n');
      pushBytes(pg.jpegBytes);
      pushStr('\nendstream\nendobj\n');
    }

    var xrefPos = offset;
    var objCount = 3 + totalPages * 3;
    pushStr('xref\n0 ' + objCount + '\n0000000000 65535 f \n');
    for (var o = 1; o < objCount; o++) {
      pushStr(String(offsets[o]).padStart(10, '0') + ' 00000 n \n');
    }
    pushStr('trailer\n<< /Size ' + objCount + ' /Root 1 0 R >>\nstartxref\n' + xrefPos + '\n%%EOF');

    return new Blob(chunks, { type: 'application/pdf' });
  }

  function roundRectPath(ctx, x, y, w, h, r) {
    var rad = Math.min(r, w / 2, h / 2);
    ctx.beginPath();
    ctx.moveTo(x + rad, y);
    ctx.lineTo(x + w - rad, y);
    ctx.quadraticCurveTo(x + w, y, x + w, y + rad);
    ctx.lineTo(x + w, y + h - rad);
    ctx.quadraticCurveTo(x + w, y + h, x + w - rad, y + h);
    ctx.lineTo(x + rad, y + h);
    ctx.quadraticCurveTo(x, y + h, x, y + h - rad);
    ctx.lineTo(x, y + rad);
    ctx.quadraticCurveTo(x, y, x + rad, y);
    ctx.closePath();
  }

  function fitText(ctx, text, maxW, fontTpl, startPx, minPx) {
    var sz = startPx;
    while (sz > minPx) {
      ctx.font = fontTpl.replace('{SZ}', sz.toFixed(1));
      if (ctx.measureText(text).width <= maxW) break;
      sz -= 0.5;
    }
    return sz;
  }

  function drawContain(ctx, img, x, y, w, h) {
    if (!img || !img.naturalWidth || !img.naturalHeight) return;
    var s = Math.min(w / img.naturalWidth, h / img.naturalHeight);
    var dw = img.naturalWidth * s;
    var dh = img.naturalHeight * s;
    ctx.drawImage(img, x + (w - dw) / 2, y + (h - dh) / 2, dw, dh);
  }

  function drawGenderGroup(ctx, x, y, h, kelasText, isPa, isPi, u, maxKelasW) {
    ctx.save();
    ctx.font = '800 ' + (10 * u).toFixed(1) + 'px "Segoe UI", Arial, sans-serif';
    var padX = 8 * u;
    var kelasW = Math.max(100 * u, ctx.measureText(kelasText).width + padX * 2);
    if (maxKelasW && kelasW > maxKelasW) kelasW = maxKelasW;

    var paW = ctx.measureText('PUTRA').width + padX * 2;
    var piW = ctx.measureText('PUTRI').width + padX * 2;
    var totalW = kelasW + paW + piW;

    roundRectPath(ctx, x, y, totalW, h, 4 * u);
    ctx.save();
    ctx.clip();

    // Kelas cell
    ctx.fillStyle = '#f8fafc';
    ctx.fillRect(x, y, kelasW, h);
    ctx.fillStyle = '#0f172a';
    var kSz = fitText(ctx, kelasText, kelasW - 8 * u, '800 {SZ}px "Segoe UI", Arial, sans-serif', 10 * u, 6.5 * u);
    ctx.font = '800 ' + kSz.toFixed(1) + 'px "Segoe UI", Arial, sans-serif';
    ctx.textAlign = 'center';
    ctx.textBaseline = 'middle';
    ctx.fillText(kelasText, x + kelasW / 2, y + h / 2, kelasW - 6 * u);

    // PUTRA cell
    var xPa = x + kelasW;
    ctx.fillStyle = isPa ? '#0f172a' : (isPi ? '#f8fafc' : '#ffffff');
    ctx.fillRect(xPa, y, paW, h);
    ctx.fillStyle = isPa ? '#ffffff' : (isPi ? '#94a3b8' : '#0f172a');
    ctx.font = (isPi ? '500 ' : '800 ') + (10 * u).toFixed(1) + 'px "Segoe UI", Arial, sans-serif';
    ctx.fillText('PUTRA', xPa + paW / 2, y + h / 2);
    if (isPi) {
      var tw = ctx.measureText('PUTRA').width;
      ctx.strokeStyle = '#94a3b8';
      ctx.lineWidth = 1.1 * u;
      ctx.beginPath();
      ctx.moveTo(xPa + paW / 2 - tw / 2, y + h / 2);
      ctx.lineTo(xPa + paW / 2 + tw / 2, y + h / 2);
      ctx.stroke();
    }

    // PUTRI cell
    var xPi = xPa + paW;
    ctx.fillStyle = isPi ? '#0f172a' : (isPa ? '#f8fafc' : '#ffffff');
    ctx.fillRect(xPi, y, piW, h);
    ctx.fillStyle = isPi ? '#ffffff' : (isPa ? '#94a3b8' : '#0f172a');
    ctx.font = (isPa ? '500 ' : '800 ') + (10 * u).toFixed(1) + 'px "Segoe UI", Arial, sans-serif';
    ctx.fillText('PUTRI', xPi + piW / 2, y + h / 2);
    if (isPa) {
      var tw2 = ctx.measureText('PUTRI').width;
      ctx.strokeStyle = '#94a3b8';
      ctx.lineWidth = 1.1 * u;
      ctx.beginPath();
      ctx.moveTo(xPi + piW / 2 - tw2 / 2, y + h / 2);
      ctx.lineTo(xPi + piW / 2 + tw2 / 2, y + h / 2);
      ctx.stroke();
    }

    // Dividers
    ctx.strokeStyle = '#0f172a';
    ctx.lineWidth = 1.2 * u;
    ctx.beginPath();
    ctx.moveTo(xPa, y); ctx.lineTo(xPa, y + h);
    ctx.moveTo(xPi, y); ctx.lineTo(xPi, y + h);
    ctx.stroke();

    ctx.restore();
    roundRectPath(ctx, x, y, totalW, h, 4 * u);
    ctx.strokeStyle = '#0f172a';
    ctx.lineWidth = 1.4 * u;
    ctx.stroke();
    ctx.restore();
    return totalW;
  }

  function drawCard(ctx, it, x, y, w, u, logoL, logoR) {
    var padX = 12 * u;
    var innerW = w - padX * 2;
    var accentH = 5 * u;

    // Kop height calculation
    var kopPadTop = 7 * u;
    var kopPadBot = 6 * u;
    var kopCenterH = (DATA.eventLines.length * 13 + (DATA.eventSub ? 11 : 0) + 22 + 12) * u;
    var kopH = Math.max(59 * u, kopPadTop + kopCenterH + kopPadBot);

    // Body heights
    var bodyPadTop = 8 * u;
    var rowMetaH = 22 * u;
    var rowKelasH = 24 * u;
    var antaraH = 18 * u;
    var tblHdrH = 25 * u;
    var tblRowH = 23 * u;
    var tblRowBbH = 25 * u;
    var verdictH = 42 * u;
    var botKelasH = 24 * u;
    var signH = 68 * u;
    var bodyH = bodyPadTop + rowMetaH + 6 * u + rowKelasH + 6 * u + antaraH + tblHdrH + tblRowH * 2 + tblRowBbH + 6 * u + verdictH + 7 * u + botKelasH + 8 * u + signH + 9 * u;
    var cardH = accentH + kopH + bodyH;

    // Card background & clip
    ctx.save();
    roundRectPath(ctx, x, y, w, cardH, 8 * u);
    ctx.fillStyle = '#ffffff';
    ctx.fill();
    ctx.save();
    ctx.clip();

    // Accent bar
    var gradAcc = ctx.createLinearGradient(x, y, x + w, y);
    gradAcc.addColorStop(0, '#991b1b');
    gradAcc.addColorStop(0.35, '#dc2626');
    gradAcc.addColorStop(0.5, '#d97706');
    gradAcc.addColorStop(0.65, '#0f172a');
    gradAcc.addColorStop(1, '#1d4ed8');
    ctx.fillStyle = gradAcc;
    ctx.fillRect(x, y, w, accentH);

    // Kop background
    var kopY = y + accentH;
    var gradKop = ctx.createLinearGradient(x, kopY, x, kopY + kopH);
    gradKop.addColorStop(0, '#f8fafc');
    gradKop.addColorStop(1, '#ffffff');
    ctx.fillStyle = gradKop;
    ctx.fillRect(x, kopY, w, kopH);

    // Logos
    var logoW = 48 * u;
    var logoH = 44 * u;
    var logoY = kopY + (kopH - logoH) / 2;
    if (logoL) drawContain(ctx, logoL, x + padX, logoY, logoW, logoH);
    if (logoR) drawContain(ctx, logoR, x + w - padX - logoW, logoY, logoW, logoH);

    // Kop Center Text
    var cx = x + w / 2;
    var ty = kopY + kopPadTop + 5 * u;
    ctx.textAlign = 'center';
    ctx.textBaseline = 'middle';
    ctx.fillStyle = '#0f172a';
    ctx.font = '900 ' + (11 * u).toFixed(1) + 'px "Segoe UI", Arial, sans-serif';
    var maxCenterW = innerW - 120 * u;
    for (var li = 0; li < DATA.eventLines.length; li++) {
      ctx.fillText(DATA.eventLines[li], cx, ty, maxCenterW);
      ty += 13 * u;
    }
    if (DATA.eventSub) {
      ctx.fillStyle = '#475569';
      ctx.font = '700 ' + (8.5 * u).toFixed(1) + 'px "Segoe UI", Arial, sans-serif';
      ctx.fillText(DATA.eventSub, cx, ty, maxCenterW);
      ty += 12 * u;
    }

    // Badge
    var badgeTxt = 'KEABSAHAN BERAT BADAN';
    ctx.font = '800 ' + (10 * u).toFixed(1) + 'px "Segoe UI", Arial, sans-serif';
    var badgeW = ctx.measureText(badgeTxt).width + 24 * u;
    var badgeH = 18 * u;
    roundRectPath(ctx, cx - badgeW / 2, ty - 2 * u, badgeW, badgeH, 9 * u);
    ctx.fillStyle = '#0f172a';
    ctx.fill();
    ctx.fillStyle = '#ffffff';
    ctx.fillText(badgeTxt, cx, ty - 2 * u + badgeH / 2);
    ty += badgeH + 7 * u;

    // Hint
    ctx.fillStyle = '#b91c1c';
    ctx.font = '700 ' + (8.5 * u).toFixed(1) + 'px "Segoe UI", Arial, sans-serif';
    ctx.fillText('( Setiap kali akan bertanding )', cx, ty);

    // Kop bottom border
    ctx.strokeStyle = '#cbd5e1';
    ctx.lineWidth = 1.5 * u;
    ctx.beginPath();
    ctx.moveTo(x, kopY + kopH);
    ctx.lineTo(x + w, kopY + kopH);
    ctx.stroke();

    // Body
    var curY = kopY + kopH + bodyPadTop;
    var bx = x + padX;

    // Row 1: Pertandingan tanggal | Babak
    ctx.textBaseline = 'middle';
    ctx.textAlign = 'left';
    ctx.fillStyle = '#0f172a';
    ctx.font = '500 ' + (10.5 * u).toFixed(1) + 'px "Segoe UI", Arial, sans-serif';
    var tglLbl = 'Pertandingan tanggal : ';
    ctx.fillText(tglLbl, bx, curY + rowMetaH / 2);
    var tglLblW = ctx.measureText(tglLbl).width;
    ctx.save();
    ctx.setLineDash([1.5 * u, 2.2 * u]);
    ctx.strokeStyle = '#334155';
    ctx.lineWidth = 1.2 * u;
    ctx.beginPath();
    ctx.moveTo(bx + tglLblW, curY + rowMetaH - 4 * u);
    ctx.lineTo(bx + tglLblW + 115 * u, curY + rowMetaH - 4 * u);
    ctx.stroke();

    var babakVal = it.babak || '';
    var babakDotsW = Math.max(115 * u, ctx.measureText(babakVal).width + 16 * u);
    var babakLbl = 'Babak : ';
    var babakLblW = ctx.measureText(babakLbl).width;
    var babakX = x + w - padX - babakDotsW - babakLblW;
    ctx.fillText(babakLbl, babakX, curY + rowMetaH / 2);
    ctx.beginPath();
    ctx.moveTo(babakX + babakLblW, curY + rowMetaH - 4 * u);
    ctx.lineTo(x + w - padX, curY + rowMetaH - 4 * u);
    ctx.stroke();
    ctx.restore();
    if (babakVal) {
      ctx.font = '800 ' + (10.5 * u).toFixed(1) + 'px "Segoe UI", Arial, sans-serif';
      ctx.textAlign = 'center';
      ctx.fillText(babakVal, babakX + babakLblW + babakDotsW / 2, curY + rowMetaH / 2);
    }

    curY += rowMetaH + 6 * u;

    // Row 2: KELAS | Partai ke
    var isPa = (it.gender === 'PUTRA');
    var isPi = (it.gender === 'PUTRI');
    var kelasLabel = (it.kelas + (it.jenjang ? ' (' + it.jenjang + ')' : '')).trim();
    var partaiDisp = it.no_partai ? (it.no_partai + (it.gelanggang ? ' (' + it.gelanggang + ')' : '')) : '';

    ctx.textAlign = 'left';
    ctx.fillStyle = '#0f172a';
    ctx.font = '800 ' + (10.5 * u).toFixed(1) + 'px "Segoe UI", Arial, sans-serif';
    var kLbl = 'KELAS : ';
    ctx.fillText(kLbl, bx, curY + rowKelasH / 2);
    var kLblW = ctx.measureText(kLbl).width;

    // Partai box on right
    var partaiW = Math.max(104 * u, ctx.measureText(partaiDisp).width + 22 * u);
    var pLbl = 'Partai ke : ';
    ctx.font = '800 ' + (10.5 * u).toFixed(1) + 'px "Segoe UI", Arial, sans-serif';
    var pLblW = ctx.measureText(pLbl).width;
    var pBoxX = x + w - padX - partaiW;
    ctx.fillText(pLbl, pBoxX - pLblW, curY + rowKelasH / 2);

    roundRectPath(ctx, pBoxX, curY, partaiW, rowKelasH, 4 * u);
    ctx.fillStyle = '#fef3c7';
    ctx.fill();
    ctx.strokeStyle = '#b45309';
    ctx.lineWidth = 1.5 * u;
    ctx.stroke();
    if (partaiDisp) {
      ctx.fillStyle = '#78350f';
      ctx.font = '900 ' + (12 * u).toFixed(1) + 'px "Segoe UI", Arial, sans-serif';
      ctx.textAlign = 'center';
      ctx.fillText(partaiDisp, pBoxX + partaiW / 2, curY + rowKelasH / 2);
    }

    var maxKelasW = (pBoxX - pLblW - 10 * u) - (bx + kLblW) - 105 * u;
    drawGenderGroup(ctx, bx + kLblW, curY, rowKelasH, kelasLabel, isPa, isPi, u, maxKelasW);

    curY += rowKelasH + 6 * u;

    // Antara Pesilat
    ctx.textAlign = 'center';
    ctx.fillStyle = '#334155';
    ctx.font = '800 ' + (10 * u).toFixed(1) + 'px "Segoe UI", Arial, sans-serif';
    ctx.fillText('ANTARA PESILAT :', cx, curY + antaraH / 2);
    curY += antaraH;

    // Main Table (40% | 20% | 40%)
    var c1W = innerW * 0.40;
    var c2W = innerW * 0.20;
    var c3W = innerW * 0.40;
    var c1X = bx;
    var c2X = bx + c1W;
    var c3X = c2X + c2W;

    // Header: SUDUT BIRU | empty | SUDUT MERAH
    ctx.fillStyle = '#1d4ed8';
    ctx.fillRect(c1X, curY, c1W, tblHdrH);
    ctx.strokeStyle = '#1e3a8a';
    ctx.lineWidth = 1.3 * u;
    ctx.strokeRect(c1X, curY, c1W, tblHdrH);

    ctx.fillStyle = '#dc2626';
    ctx.fillRect(c3X, curY, c3W, tblHdrH);
    ctx.strokeStyle = '#991b1b';
    ctx.strokeRect(c3X, curY, c3W, tblHdrH);

    ctx.fillStyle = '#ffffff';
    ctx.font = '900 ' + (11.5 * u).toFixed(1) + 'px "Segoe UI", Arial, sans-serif';
    ctx.fillText('SUDUT BIRU', c1X + c1W / 2, curY + tblHdrH / 2);
    ctx.fillText('SUDUT MERAH', c3X + c3W / 2, curY + tblHdrH / 2);
    curY += tblHdrH;

    var tblRows = [
      { l: it.biru_nama || '', m: 'NAMA',        r: it.merah_nama || '', h: tblRowH,   bb: false },
      { l: it.biru_kt   || '', m: 'KONTINGEN',   r: it.merah_kt   || '', h: tblRowH,   bb: false },
      { l: '',                 m: 'BERAT BADAN', r: '',                  h: tblRowBbH, bb: true  }
    ];

    for (var ri = 0; ri < tblRows.length; ri++) {
      var tr = tblRows[ri];
      ctx.fillStyle = tr.bb ? '#ffffff' : '#eff6ff';
      ctx.fillRect(c1X, curY, c1W, tr.h);
      ctx.fillStyle = '#f1f5f9';
      ctx.fillRect(c2X, curY, c2W, tr.h);
      ctx.fillStyle = tr.bb ? '#ffffff' : '#fff5f5';
      ctx.fillRect(c3X, curY, c3W, tr.h);

      ctx.strokeStyle = '#334155';
      ctx.lineWidth = 1.3 * u;
      ctx.strokeRect(c1X, curY, c1W, tr.h);
      ctx.strokeRect(c2X, curY, c2W, tr.h);
      ctx.strokeRect(c3X, curY, c3W, tr.h);

      ctx.fillStyle = '#0f172a';
      ctx.font = '800 ' + (9.5 * u).toFixed(1) + 'px "Segoe UI", Arial, sans-serif';
      ctx.fillText(tr.m, c2X + c2W / 2, curY + tr.h / 2);

      if (tr.l) {
        var lSz = fitText(ctx, tr.l, c1W - 12 * u, '700 {SZ}px "Segoe UI", Arial, sans-serif', 10 * u, 7 * u);
        ctx.font = '700 ' + lSz.toFixed(1) + 'px "Segoe UI", Arial, sans-serif';
        ctx.fillText(tr.l, c1X + c1W / 2, curY + tr.h / 2, c1W - 10 * u);
      }
      if (tr.r) {
        var rSz = fitText(ctx, tr.r, c3W - 12 * u, '700 {SZ}px "Segoe UI", Arial, sans-serif', 10 * u, 7 * u);
        ctx.font = '700 ' + rSz.toFixed(1) + 'px "Segoe UI", Arial, sans-serif';
        ctx.fillText(tr.r, c3X + c3W / 2, curY + tr.h / 2, c3W - 10 * u);
      }
      curY += tr.h;
    }

    curY += 6 * u;

    // Verdict Row
    function drawVerdict(vx, vw, isBiru) {
      var vHdrH = 17 * u;
      var vBodyH = verdictH - vHdrH;
      ctx.save();
      roundRectPath(ctx, vx, curY, vw, verdictH, 4 * u);
      ctx.save();
      ctx.clip();
      ctx.fillStyle = isBiru ? '#dbeafe' : '#fee2e2';
      ctx.fillRect(vx, curY, vw, vHdrH);
      ctx.fillStyle = '#ffffff';
      ctx.fillRect(vx, curY + vHdrH, vw, vBodyH);
      ctx.strokeStyle = isBiru ? '#93c5fd' : '#fca5a5';
      ctx.lineWidth = 1 * u;
      ctx.beginPath();
      ctx.moveTo(vx, curY + vHdrH);
      ctx.lineTo(vx + vw, curY + vHdrH);
      ctx.stroke();

      ctx.fillStyle = isBiru ? '#1e40af' : '#991b1b';
      ctx.font = '800 ' + (9 * u).toFixed(1) + 'px "Segoe UI", Arial, sans-serif';
      ctx.fillText('DINYATAKAN', vx + vw / 2, curY + vHdrH / 2);

      ctx.fillStyle = '#0f172a';
      ctx.font = '900 ' + (10.5 * u).toFixed(1) + 'px "Segoe UI", Arial, sans-serif';
      ctx.fillText('SAH  /  TIDAK SAH', vx + vw / 2, curY + vHdrH + vBodyH / 2);
      ctx.restore();

      roundRectPath(ctx, vx, curY, vw, verdictH, 4 * u);
      ctx.strokeStyle = isBiru ? '#1d4ed8' : '#dc2626';
      ctx.lineWidth = 1.4 * u;
      ctx.stroke();
      ctx.restore();
    }
    drawVerdict(c1X, c1W, true);
    drawVerdict(c3X, c3W, false);

    curY += verdictH + 7 * u;

    // Bottom Kelas
    ctx.font = '600 ' + (10 * u).toFixed(1) + 'px "Segoe UI", Arial, sans-serif';
    var botLbl = 'Bertanding dalam Kelas  :';
    var botLblW = ctx.measureText(botLbl).width;
    ctx.font = '800 ' + (10 * u).toFixed(1) + 'px "Segoe UI", Arial, sans-serif';
    var estGrpW = Math.max(100 * u, ctx.measureText(kelasLabel).width + 16 * u) + ctx.measureText('PUTRA').width + ctx.measureText('PUTRI').width + 32 * u;
    var maxBotKelasW = innerW - botLblW - 120 * u;
    if (estGrpW > innerW - botLblW - 10 * u) estGrpW = innerW - botLblW - 10 * u;
    var totalBotW = botLblW + 8 * u + estGrpW;
    var botStartX = cx - totalBotW / 2;
    ctx.textAlign = 'left';
    ctx.fillStyle = '#0f172a';
    ctx.font = '600 ' + (10 * u).toFixed(1) + 'px "Segoe UI", Arial, sans-serif';
    ctx.fillText(botLbl, botStartX, curY + botKelasH / 2);
    drawGenderGroup(ctx, botStartX + botLblW + 8 * u, curY, botKelasH, kelasLabel, isPa, isPi, u, maxBotKelasW);

    curY += botKelasH + 8 * u;

    // Signature
    ctx.textAlign = 'center';
    ctx.fillStyle = '#0f172a';
    ctx.font = '500 ' + (10 * u).toFixed(1) + 'px "Segoe UI", Arial, sans-serif';
    ctx.fillText(DATA.tempat + ' , ..........................................', cx, curY + 7 * u);
    ctx.font = '800 ' + (10 * u).toFixed(1) + 'px "Segoe UI", Arial, sans-serif';
    ctx.fillText('Petugas Timbang Badan', cx, curY + 22 * u);
    ctx.font = '700 ' + (10 * u).toFixed(1) + 'px "Segoe UI", Arial, sans-serif';
    ctx.fillText('( ............................................ )', cx, curY + 60 * u);

    ctx.restore();
    roundRectPath(ctx, x, y, w, cardH, 8 * u);
    ctx.strokeStyle = '#0f172a';
    ctx.lineWidth = 1.8 * u;
    ctx.stroke();
    ctx.restore();

    return cardH;
  }

  btn.addEventListener('click', async function() {
    var origText = btn.textContent;
    btn.disabled = true;
    btn.textContent = 'Menyiapkan...';

    try {
      var dpiEl = document.getElementById('pdfDpiSelect');
      var dpi = dpiEl ? (parseInt(dpiEl.value, 10) || 220) : 220;
      var pxPerMm = dpi / 25.4;
      var pageWmm = 210, pageHmm = 297;
      var pxW = Math.round(pageWmm * pxPerMm);
      var pxH = Math.round(pageHmm * pxPerMm);
      var wPt = (pageWmm / 25.4) * 72;
      var hPt = (pageHmm / 25.4) * 72;

      // 1 CSS px (at 96dpi) in canvas pixels
      var u = (pxPerMm * 25.4) / 96;
      var marginX = 10 * pxPerMm;
      var marginY = 7 * pxPerMm;
      var cardW = pxW - marginX * 2;

      var imgs = await Promise.all([loadImg(DATA.logoLeft), loadImg(DATA.logoRight)]);
      var logoL = imgs[0], logoR = imgs[1];

      var canvas = document.createElement('canvas');
      canvas.width = pxW;
      canvas.height = pxH;
      var ctx = canvas.getContext('2d');

      var pdfPages = [];
      var total = DATA.pages.length;

      for (var p = 0; p < total; p++) {
        btn.textContent = 'Merender ' + (p + 1) + '/' + total + '...';
        ctx.fillStyle = '#ffffff';
        ctx.fillRect(0, 0, pxW, pxH);

        var pgItems = DATA.pages[p];
        var curY = marginY;
        for (var i = 0; i < pgItems.length; i++) {
          if (i > 0) {
            curY += 10 * u;
            ctx.save();
            ctx.setLineDash([4 * u, 3 * u]);
            ctx.strokeStyle = '#94a3b8';
            ctx.lineWidth = 1.5 * u;
            ctx.beginPath();
            ctx.moveTo(marginX, curY);
            ctx.lineTo(marginX + cardW, curY);
            ctx.stroke();
            ctx.setLineDash([]);

            var cutTxt = '✂ potong di sini';
            ctx.font = '500 ' + (9.5 * u).toFixed(1) + 'px "Segoe UI", Arial, sans-serif';
            var cutW = ctx.measureText(cutTxt).width + 16 * u;
            ctx.fillStyle = '#ffffff';
            ctx.fillRect(pxW / 2 - cutW / 2, curY - 7 * u, cutW, 14 * u);
            ctx.fillStyle = '#64748b';
            ctx.textAlign = 'center';
            ctx.textBaseline = 'middle';
            ctx.fillText(cutTxt, pxW / 2, curY);
            ctx.restore();
            curY += 10 * u;
          }
          var ch = drawCard(ctx, pgItems[i], marginX, curY, cardW, u, logoL, logoR);
          curY += ch;
        }

        var jpegUrl = canvas.toDataURL('image/jpeg', 0.90);
        pdfPages.push({
          pxW: pxW,
          pxH: pxH,
          wPt: wPt,
          hPt: hPt,
          jpegBytes: dataUrlToUint8(jpegUrl)
        });

        if (p % 4 === 3) {
          await new Promise(function(r) { setTimeout(r, 0); });
        }
      }

      btn.textContent = 'Mengunduh PDF...';
      var blob = buildPdfBlob(pdfPages);
      var url = URL.createObjectURL(blob);
      var a = document.createElement('a');
      a.href = url;
      a.download = DATA.filename;
      document.body.appendChild(a);
      a.click();
      a.remove();
      setTimeout(function() { URL.revokeObjectURL(url); }, 3000);
    } catch (err) {
      alert('Gagal membuat PDF: ' + (err && err.message ? err.message : err));
    } finally {
      btn.disabled = false;
      btn.textContent = origText;
    }
  });
})();
</script>
<?php endif; ?>

</body>
</html>
