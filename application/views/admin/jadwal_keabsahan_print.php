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
$eventTempat = !empty($active_turnamen->tempat) ? strtoupper($active_turnamen->tempat) : '-';
$eventSub    = trim($eventTempat . ($eventTempat !== '-' && $tglRange ? ' · ' : '') . $tglRange);
$logoLeft    = !empty($active_turnamen->logo_1) ? base_url($active_turnamen->logo_1) : '';
$logoRight   = !empty($active_turnamen->logo_2) ? base_url($active_turnamen->logo_2) : (!empty($active_turnamen->logo_3) ? base_url($active_turnamen->logo_3) : '');
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<title>Blanko Keabsahan — <?= htmlspecialchars($eventNama, ENT_QUOTES, 'UTF-8') ?></title>
<style>
  @page { size: A4 landscape; margin: 9mm; }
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
  .kb-toolbar {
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
  .kb-btn {
    border: none;
    border-radius: 6px;
    padding: 7px 14px;
    font-size: 12.5px;
    font-weight: 700;
    cursor: pointer;
  }
  .kb-btn-primary { background: #dc2626; color: #ffffff; }
  .kb-btn-light { background: #334155; color: #ffffff; }

  .kb-sheet {
    max-width: 297mm;
    margin: 0 auto 16px;
    background: #ffffff;
    padding: 10mm;
    border-radius: 8px;
    box-shadow: 0 4px 16px rgba(15, 23, 42, 0.10);
  }
  .kb-sheet + .kb-sheet {
    page-break-before: always;
    break-before: page;
  }

  .kb-doc-table { width: 100%; border-collapse: collapse; border: none; }
  .kb-doc-table > thead { display: table-header-group; }
  .kb-doc-table > thead > tr > td,
  .kb-doc-table > tbody > tr > td { border: none; padding: 0; }

  .kb-kop {
    border: 2px solid #0f172a;
    border-radius: 7px;
    overflow: hidden;
    margin-bottom: 10px;
  }
  .kb-kop-accent {
    height: 5px;
    background: linear-gradient(90deg, #991b1b 0%, #dc2626 35%, #d97706 50%, #0f172a 65%, #1e3a8a 100%);
  }
  .kb-kop-body {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 12px;
    padding: 8px 16px;
  }
  .kb-kop-logo { width: 64px; min-width: 64px; height: 58px; display: flex; align-items: center; justify-content: center; }
  .kb-kop-logo img { max-height: 54px; max-width: 60px; object-fit: contain; }
  .kb-kop-center { flex: 1; text-align: center; line-height: 1.25; }
  .kb-kop-eyebrow { font-size: 9.5px; font-weight: 800; letter-spacing: 1.6px; text-transform: uppercase; color: #b91c1c; }
  .kb-kop-title { font-size: 15px; font-weight: 900; text-transform: uppercase; color: #0f172a; margin: 2px 0; }
  .kb-kop-meta { font-size: 10px; font-weight: 700; color: #334155; text-transform: uppercase; }

  .kb-meta-bar {
    display: flex;
    flex-wrap: wrap;
    justify-content: space-between;
    gap: 8px 16px;
    padding: 6px 10px;
    margin-bottom: 8px;
    background: #f8fafc;
    border: 1.5px solid #334155;
    border-radius: 5px;
    font-size: 10.5px;
  }
  .kb-meta-bar strong { color: #0f172a; }

  table.kb-tbl {
    width: 100%;
    border-collapse: collapse;
    font-size: 10px;
    border: 1.5px solid #334155;
  }
  table.kb-tbl th, table.kb-tbl td {
    border: 1px solid #475569;
    padding: 4.5px 5px;
    vertical-align: middle;
  }
  table.kb-tbl thead th {
    background: #0f172a;
    color: #ffffff;
    font-weight: 700;
    text-align: center;
    font-size: 9px;
    text-transform: uppercase;
  }
  table.kb-tbl thead tr.sub-hdr th {
    background: #1e293b;
    font-size: 8.5px;
  }
  .text-c { text-align: center; }
  .fw-b { font-weight: 700; }
  .chk-box {
    display: inline-block;
    width: 13px;
    height: 13px;
    border: 1.5px solid #334155;
    border-radius: 2px;
    vertical-align: middle;
  }
  .sah-wrap {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    font-size: 8.5px;
    font-weight: 700;
  }

  .kb-sign {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 32px;
    margin-top: 16px;
    text-align: center;
    font-size: 10.5px;
    break-inside: avoid;
  }
  .kb-sign-space { height: 48px; }
  .kb-sign-line { display: inline-block; min-width: 180px; border-top: 1px solid #0f172a; padding-top: 3px; font-weight: 700; }

  @media print {
    body { background: #ffffff; padding: 0; }
    .kb-toolbar { display: none !important; }
    .kb-sheet { box-shadow: none; padding: 0; margin: 0; max-width: 100%; border-radius: 0; }
  }
</style>
<?= function_exists('kop_template_style_tag') ? kop_template_style_tag(isset($active_turnamen) ? $active_turnamen : null) : '' ?>
</head>
<body>

<div class="kb-toolbar">
  <div><strong>Blanko Pemeriksaan Keabsahan Peserta</strong> &mdash; <?= count($grouped) ?> Kontingen (1 Kontingen per lembar cetak/PDF).</div>
  <div style="display:flex;gap:8px;">
    <button type="button" class="kb-btn kb-btn-primary" onclick="window.print()">Simpan PDF / Cetak</button>
    <button type="button" class="kb-btn kb-btn-light" onclick="window.close()">Tutup</button>
  </div>
</div>

<?php if (empty($grouped)): ?>
  <div class="kb-sheet" style="text-align:center;padding:30px;">Tidak ada data peserta untuk dicetak.</div>
<?php else: ?>
  <?php foreach ($grouped as $g): ?>
    <div class="kb-sheet">
      <table class="kb-doc-table">
        <thead>
          <tr>
            <td>
              <div class="kb-kop">
                <div class="kb-kop-accent"></div>
                <div class="kb-kop-body">
                  <div class="kb-kop-logo">
                    <?php if ($logoLeft !== ''): ?><img src="<?= $logoLeft ?>" alt="Logo Kiri"><?php endif; ?>
                  </div>
                  <div class="kb-kop-center">
                    <div class="kb-kop-eyebrow">BLANKO PEMERIKSAAN KEABSAHAN PESERTA</div>
                    <div class="kb-kop-title"><?= $eventNamaHtml ?></div>
                    <div class="kb-kop-meta"><?= htmlspecialchars($eventSub, ENT_QUOTES, 'UTF-8') ?></div>
                  </div>
                  <div class="kb-kop-logo">
                    <?php if ($logoRight !== ''): ?><img src="<?= $logoRight ?>" alt="Logo Kanan"><?php endif; ?>
                  </div>
                </div>
              </div>

              <div class="kb-meta-bar">
                <div>KONTINGEN: <strong><?= htmlspecialchars(strtoupper($g['nama']), ENT_QUOTES, 'UTF-8') ?></strong></div>
                <div>PELATIH / OFFICIAL: <strong><?= htmlspecialchars($g['pelatih'] ?: '....................................', ENT_QUOTES, 'UTF-8') ?></strong></div>
                <div>JUMLAH ATLET: <strong><?= count($g['peserta']) ?></strong> (Putra: <strong><?= (int)$g['total_putra'] ?></strong> · Putri: <strong><?= (int)$g['total_putri'] ?></strong>)</div>
              </div>
            </td>
          </tr>
        </thead>
        <tbody>
          <tr>
            <td>
              <table class="kb-tbl">
                <thead>
                  <tr>
                    <th rowspan="2" style="width:26px;">No</th>
                    <th rowspan="2" style="width:185px;">Nama Atlet</th>
                    <th rowspan="2" style="width:30px;">L/P</th>
                    <th rowspan="2" style="width:92px;">Jenjang</th>
                    <th rowspan="2" style="width:160px;">Kategori / Kelas</th>
                    <th rowspan="2" style="width:42px;">BB</th>
                    <th colspan="5">Kelengkapan Berkas</th>
                    <th rowspan="2" style="width:96px;">Status</th>
                    <th rowspan="2">Keterangan / Catatan</th>
                  </tr>
                  <tr class="sub-hdr">
                    <th style="width:38px;">KK</th>
                    <th style="width:38px;">Akte</th>
                    <th style="width:42px;">Ijazah</th>
                    <th style="width:46px;">S.Sehat</th>
                    <th style="width:38px;">Foto</th>
                  </tr>
                </thead>
                <tbody>
                  <?php foreach ($g['peserta'] as $idx => $p):
                    $klasTag = ($p->kelas_jenis === 'SENI')
                      ? ($p->_is_prestasi ? 'Jurus Prestasi' : 'Jurus Pemasalan')
                      : ($p->_is_prestasi ? 'Tanding Prestasi' : 'Tanding Pemasalan');
                  ?>
                    <tr>
                      <td class="text-c"><?= $idx + 1 ?></td>
                      <td class="fw-b"><?= htmlspecialchars($p->nama, ENT_QUOTES, 'UTF-8') ?></td>
                      <td class="text-c"><?= (strtoupper((string)$p->gender) === 'PUTRI') ? 'P' : 'L' ?></td>
                      <td class="text-c"><?= htmlspecialchars($p->kelas_jenjang, ENT_QUOTES, 'UTF-8') ?></td>
                      <td>
                        <div class="fw-b"><?= htmlspecialchars($p->kelas_nama, ENT_QUOTES, 'UTF-8') ?></div>
                        <div style="font-size:8.5px;color:#475569;"><?= htmlspecialchars($klasTag, ENT_QUOTES, 'UTF-8') ?></div>
                      </td>
                      <td class="text-c"><?= htmlspecialchars($p->berat_badan ?: '', ENT_QUOTES, 'UTF-8') ?></td>
                      <td class="text-c"><span class="chk-box"></span></td>
                      <td class="text-c"><span class="chk-box"></span></td>
                      <td class="text-c"><span class="chk-box"></span></td>
                      <td class="text-c"><span class="chk-box"></span></td>
                      <td class="text-c"><span class="chk-box"></span></td>
                      <td class="text-c">
                        <span class="sah-wrap">
                          <span><span class="chk-box"></span> Sah</span>
                          <span><span class="chk-box"></span> Tdk</span>
                        </span>
                      </td>
                      <td></td>
                    </tr>
                  <?php endforeach; ?>
                </tbody>
              </table>

              <div class="kb-sign">
                <div>
                  <div>Menyerahkan / Mengkonfirmasi,</div>
                  <div class="fw-b">Manager / Pelatih Kontingen</div>
                  <div class="kb-sign-space"></div>
                  <div class="kb-sign-line"><?= htmlspecialchars($g['pelatih'] ?: '( ............................................ )', ENT_QUOTES, 'UTF-8') ?></div>
                </div>
                <div>
                  <div><?= htmlspecialchars($eventTempat !== '-' ? $eventTempat . ', ' : '', ENT_QUOTES, 'UTF-8') ?>____ / ____ / <?= date('Y') ?></div>
                  <div class="fw-b">Petugas Keabsahan Panitia</div>
                  <div class="kb-sign-space"></div>
                  <div class="kb-sign-line">( ............................................ )</div>
                </div>
              </div>
            </td>
          </tr>
        </tbody>
      </table>
    </div>
  <?php endforeach; ?>
<?php endif; ?>

</body>
</html>
