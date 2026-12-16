<?php
$summary         = $report['summary'];
$byJenjang       = $report['by_jenjang'];
$klasifikasi     = $report['klasifikasi'];
$gelanggang      = $report['gelanggang'];
$medaliByJenjang = isset($report['medali_by_jenjang']) ? $report['medali_by_jenjang'] : array();
$allKontingen    = isset($report['all_kontingen']) ? $report['all_kontingen'] : array();
$totalPeserta = max(0, (int)$summary->peserta);
$totalPartai  = max(0, (int)$summary->partai_total);
$pctPutra     = $totalPeserta > 0 ? round(((int)$summary->pes_putra / $totalPeserta) * 100, 1) : 0;
$pctPutri     = $totalPeserta > 0 ? round(((int)$summary->pes_putri / $totalPeserta) * 100, 1) : 0;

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
$tdNama      = !empty($active_turnamen->technical_delegate) ? $active_turnamen->technical_delegate : '-';
$ketuaNama   = !empty($active_turnamen->ketua_panitia) ? $active_turnamen->ketua_panitia : '-';
$logoLeft    = !empty($active_turnamen->logo_1) ? base_url($active_turnamen->logo_1) : '';
$logoRight   = !empty($active_turnamen->logo_2) ? base_url($active_turnamen->logo_2) : (!empty($active_turnamen->logo_3) ? base_url($active_turnamen->logo_3) : '');

$renderKop = function() use ($logoLeft, $logoRight, $eventNamaHtml, $eventSub) {
?>
  <div class="rpt-kop">
    <div class="rpt-kop-accent"></div>
    <div class="rpt-kop-body">
      <div class="rpt-kop-logo">
        <?php if ($logoLeft !== ''): ?><img src="<?= $logoLeft ?>" alt="Logo Kiri"><?php endif; ?>
      </div>
      <div class="rpt-kop-center">
        <div class="rpt-kop-eyebrow">REPORT DATA &amp; REKAPITULASI KEJUARAAN</div>
        <div class="rpt-kop-title"><?= $eventNamaHtml ?></div>
        <div class="rpt-kop-divider"><span class="rpt-kop-diamond"></span></div>
        <div class="rpt-kop-meta"><?= htmlspecialchars($eventSub, ENT_QUOTES, 'UTF-8') ?></div>
      </div>
      <div class="rpt-kop-logo">
        <?php if ($logoRight !== ''): ?><img src="<?= $logoRight ?>" alt="Logo Kanan"><?php endif; ?>
      </div>
    </div>
  </div>
<?php
};
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<title>Report Turnamen — <?= htmlspecialchars($eventNama, ENT_QUOTES, 'UTF-8') ?></title>
<style>
  @page { size: A4 portrait; margin: 10mm; }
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
  .rpt-toolbar {
    position: relative;
    z-index: 20;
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
  .rpt-btn {
    border: none;
    border-radius: 6px;
    padding: 7px 14px;
    font-size: 12.5px;
    font-weight: 700;
    cursor: pointer;
  }
  .rpt-btn-primary { background: #dc2626; color: #ffffff; }
  .rpt-btn-light { background: #334155; color: #ffffff; }
  .rpt-page {
    position: relative;
    max-width: 210mm;
    margin: 0 auto;
    background: #ffffff;
    padding: 12mm;
    border-radius: 8px;
    box-shadow: 0 4px 18px rgba(15, 23, 42, 0.12);
    overflow: hidden;
  }
  .rpt-wm-panel {
    position: relative;
    z-index: 20;
    max-width: 210mm;
    margin: 0 auto 12px;
    background: #ffffff;
    border: 1px solid #cbd5e1;
    border-radius: 10px;
    box-shadow: 0 2px 8px rgba(15, 23, 42, 0.06);
    overflow: hidden;
    font-size: 12px;
  }
  .rpt-tabs-bar {
    display: flex;
    align-items: center;
    justify-content: space-between;
    background: #f8fafc;
    border-bottom: 1px solid #e2e8f0;
    padding: 0 12px;
    gap: 8px;
  }
  .rpt-tabs-nav {
    display: flex;
    align-items: center;
    gap: 4px;
    flex-wrap: wrap;
  }
  .rpt-tab-btn {
    border: none;
    background: transparent;
    padding: 10px 14px;
    font-size: 12px;
    font-weight: 700;
    color: #64748b;
    cursor: pointer;
    border-bottom: 2.5px solid transparent;
    display: inline-flex;
    align-items: center;
    gap: 6px;
    transition: color 0.15s, border-color 0.15s;
  }
  .rpt-tab-btn:hover { color: #0f172a; }
  .rpt-tab-btn.is-active {
    color: #b91c1c;
    border-bottom-color: #b91c1c;
    background: #ffffff;
  }
  .rpt-tab-pill {
    font-size: 9.5px;
    font-weight: 800;
    padding: 1px 6px;
    border-radius: 999px;
    text-transform: uppercase;
  }
  .rpt-tab-pill.is-on { background: #dcfce7; color: #166534; }
  .rpt-tab-pill.is-off { background: #e2e8f0; color: #64748b; }
  .rpt-collapse-btn {
    border: 1px solid #cbd5e1;
    background: #ffffff;
    color: #334155;
    border-radius: 6px;
    padding: 4px 10px;
    font-size: 11px;
    font-weight: 600;
    cursor: pointer;
  }
  .rpt-collapse-btn:hover { background: #f1f5f9; }
  .rpt-tab-body { padding: 12px 14px; }
  .rpt-tab-pane { display: none; }
  .rpt-tab-pane.is-active { display: block; }
  .rpt-form-grid {
    display: grid;
    grid-template-columns: repeat(4, minmax(0, 1fr));
    gap: 10px 12px;
    align-items: end;
  }
  .rpt-field {
    display: flex;
    flex-direction: column;
    gap: 4px;
    min-width: 0;
  }
  .rpt-field.is-span2 { grid-column: span 2; }
  .rpt-field-label {
    font-size: 11px;
    font-weight: 700;
    color: #475569;
  }
  .rpt-field input[type="text"],
  .rpt-field input[type="number"],
  .rpt-field select {
    width: 100%;
    height: 32px;
    border: 1px solid #cbd5e1;
    border-radius: 6px;
    padding: 4px 8px;
    font-size: 12px;
    background: #ffffff;
    color: #0f172a;
  }
  .rpt-field input[type="color"] {
    width: 100%;
    height: 32px;
    border: 1px solid #cbd5e1;
    border-radius: 6px;
    padding: 2px 4px;
    background: #ffffff;
    cursor: pointer;
  }
  .rpt-style-group {
    display: flex;
    gap: 4px;
    height: 32px;
  }
  .rpt-style-btn {
    flex: 1;
    border: 1px solid #cbd5e1;
    border-radius: 6px;
    background: #f8fafc;
    color: #334155;
    font-size: 12px;
    cursor: pointer;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    transition: all 0.12s;
  }
  .rpt-style-btn:hover { background: #e2e8f0; }
  .rpt-style-btn.is-active {
    background: #0f172a;
    border-color: #0f172a;
    color: #ffffff;
  }
  .rpt-field input[type="file"] {
    width: 100%;
    font-size: 11px;
    padding: 4px 0;
  }
  .rpt-switch-box {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    height: 32px;
    padding: 0 10px;
    border: 1px solid #cbd5e1;
    border-radius: 6px;
    background: #f8fafc;
    font-weight: 700;
    color: #0f172a;
    cursor: pointer;
  }
  .rpt-range-wrap {
    display: flex;
    align-items: center;
    gap: 8px;
    height: 32px;
  }
  .rpt-range-wrap input[type="range"] { flex: 1; }
  .rpt-range-val { font-weight: 700; color: #0f172a; min-width: 34px; text-align: right; }
  .rpt-custom-header {
    display: none;
    align-items: center;
    gap: 10px;
    padding: 6px 10px;
    margin-bottom: 8px;
    border-bottom: 1.5px solid #cbd5e1;
    background: #f8fafc;
    border-radius: 5px;
    font-size: 11px;
    font-weight: 700;
    color: #1e293b;
  }
  .rpt-custom-header img, .rpt-custom-footer img {
    object-fit: contain;
    max-width: 100%;
    display: block;
  }
  .rpt-custom-footer {
    display: none;
    align-items: center;
    gap: 10px;
    padding: 6px 10px;
    margin-top: 10px;
    border-top: 1.5px solid #cbd5e1;
    background: #f8fafc;
    border-radius: 5px;
    font-size: 10px;
    font-weight: 600;
    color: #475569;
  }
  .rpt-hf-align-left { justify-content: flex-start; text-align: left; }
  .rpt-hf-align-center { justify-content: center; text-align: center; }
  .rpt-hf-align-right { justify-content: flex-end; text-align: right; }
  .rpt-watermark-layer {
    position: fixed;
    top: 50%;
    left: 50%;
    transform: translate(-50%, -50%) rotate(-28deg);
    pointer-events: none;
    z-index: 5;
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: center;
    text-align: center;
    opacity: 0.10;
    user-select: none;
  }
  .rpt-watermark-layer img {
    max-width: 240px;
    max-height: 240px;
    object-fit: contain;
    margin-bottom: 8px;
  }
  .rpt-watermark-text {
    font-size: 34px;
    font-weight: 900;
    letter-spacing: 3px;
    text-transform: uppercase;
    color: #0f172a;
    line-height: 1.15;
    max-width: 520px;
  }
  .print-doc-table { position: relative; z-index: 2; width: 100%; border-collapse: collapse; border: none; }
  .print-doc-table > thead > tr > td,
  .print-doc-table > tbody > tr > td,
  .print-doc-table > tfoot > tr > td { border: none; padding: 0; }
  .print-doc-table > thead { display: table-header-group; }
  .print-doc-table > tfoot { display: table-footer-group; }
  .print-footer-space { display: none; height: 0; }

  .rpt-kop {
    border: 2px solid #0f172a;
    border-radius: 8px;
    overflow: hidden;
    margin-bottom: 14px;
    background: #ffffff;
  }
  .rpt-kop-accent {
    height: 6px;
    background: linear-gradient(90deg, #991b1b 0%, #dc2626 35%, #d97706 50%, #0f172a 65%, #1e3a8a 100%);
  }
  .rpt-kop-body {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 14px;
    padding: 12px 18px 10px;
  }
  .rpt-kop-logo { width: 76px; min-width: 76px; height: 70px; display: flex; align-items: center; justify-content: center; }
  .rpt-kop-logo img { max-height: 66px; max-width: 72px; object-fit: contain; }
  .rpt-kop-center { flex: 1; text-align: center; line-height: 1.25; }
  .rpt-kop-eyebrow { font-size: 9.5px; font-weight: 800; letter-spacing: 1.8px; text-transform: uppercase; color: #b91c1c; margin-bottom: 2px; }
  .rpt-kop-title { font-size: 16px; font-weight: 900; letter-spacing: 0.4px; text-transform: uppercase; color: #0f172a; }
  .rpt-kop-divider { display: flex; align-items: center; justify-content: center; gap: 8px; margin: 5px auto 4px; max-width: 340px; }
  .rpt-kop-divider::before, .rpt-kop-divider::after { content: ""; flex: 1; height: 1.5px; background: #0f172a; }
  .rpt-kop-diamond { width: 7px; height: 7px; background: #d97706; transform: rotate(45deg); }
  .rpt-kop-meta { font-size: 11px; font-weight: 700; color: #334155; text-transform: uppercase; }
  .rpt-kop-submeta { font-size: 10px; color: #475569; margin-top: 3px; }

  .kpi-grid {
    display: grid;
    grid-template-columns: repeat(6, 1fr);
    gap: 8px;
    margin-bottom: 14px;
  }
  .kpi-box {
    border: 1.5px solid #334155;
    border-radius: 6px;
    padding: 8px 6px;
    text-align: center;
    background: #f8fafc;
  }
  .kpi-lbl { font-size: 9px; font-weight: 700; text-transform: uppercase; color: #475569; }
  .kpi-val { font-size: 18px; font-weight: 900; color: #0f172a; margin: 2px 0; }
  .kpi-sub { font-size: 9px; color: #334155; line-height: 1.35; }
  .kpi-box.is-red { border-color: #dc2626; background: #fef2f2; }
  .kpi-box.is-red .kpi-val { color: #b91c1c; }
  .kpi-box.is-blue { border-color: #2563eb; background: #eff6ff; }
  .kpi-box.is-blue .kpi-val { color: #1d4ed8; }

  .sec-title {
    font-size: 11.5px;
    font-weight: 800;
    text-transform: uppercase;
    letter-spacing: 0.4px;
    color: #0f172a;
    border-left: 4px solid #b91c1c;
    padding-left: 8px;
    margin: 14px 0 7px;
  }
  table.rpt-tbl {
    width: 100%;
    border-collapse: collapse;
    font-size: 10.5px;
    margin-bottom: 10px;
    border: 1.5px solid #334155;
  }
  table.rpt-tbl th, table.rpt-tbl td {
    border: 1px solid #475569;
    padding: 4.5px 6px;
    vertical-align: middle;
  }
  table.rpt-tbl thead th {
    background: #0f172a;
    color: #ffffff;
    font-weight: 700;
    text-align: center;
    font-size: 9.5px;
    text-transform: uppercase;
  }
  table.rpt-tbl tfoot td {
    background: #e2e8f0;
    font-weight: 800;
  }
  .text-c { text-align: center; }
  .text-r { text-align: right; }
  .fw-b { font-weight: 700; }
  .pct-bar-wrap {
    display: inline-block;
    width: 48px;
    height: 7px;
    background: #e2e8f0;
    border-radius: 4px;
    overflow: hidden;
    vertical-align: middle;
    margin-right: 4px;
  }
  .pct-bar-fill {
    height: 100%;
    background: #b91c1c;
  }
  .medal-gold { background: #fef9c3; color: #854d0e; font-weight: 800; }
  .medal-silver { background: #f1f5f9; color: #334155; font-weight: 800; }
  .medal-bronze { background: #ffedd5; color: #9a3412; font-weight: 800; }
  .medal-note { font-size: 9px; color: #475569; margin: -4px 0 12px; font-style: italic; }
  .two-col {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 12px;
    break-inside: avoid;
  }
  .sign-row {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 24px;
    margin-top: 22px;
    text-align: center;
    font-size: 11px;
    break-inside: avoid;
  }
  .sign-space { height: 54px; }
  .sign-name { font-weight: 800; text-decoration: underline; }
  .rpt-foot-note { font-size: 9px; color: #64748b; text-align: right; margin-top: 10px; }

  @media print {
    body { background: #ffffff; padding: 0; }
    .rpt-toolbar, .rpt-wm-panel { display: none !important; }
    .rpt-page { position: static; box-shadow: none; padding: 0; max-width: 100%; border-radius: 0; overflow: visible; }
    .print-footer-space { display: block; }
    .rpt-custom-footer {
      position: fixed;
      bottom: 0;
      left: 0;
      right: 0;
      width: 100%;
      margin-top: 0;
      z-index: 10;
      border-radius: 0;
    }
  }
</style>
<?= function_exists('kop_template_style_tag') ? kop_template_style_tag(isset($active_turnamen) ? $active_turnamen : null) : '' ?>
</head>
<body>

<div class="rpt-toolbar">
  <div><strong>Export Report Turnamen</strong> &mdash; Pilih <em>Save as PDF</em> pada dialog cetak untuk menyimpan PDF.</div>
  <div style="display:flex;gap:8px;">
    <button type="button" class="rpt-btn rpt-btn-primary" onclick="window.print()">Simpan PDF / Cetak</button>
    <button type="button" class="rpt-btn rpt-btn-light" onclick="window.close()">Tutup</button>
  </div>
</div>

<?php
$renderFontFields = function($prefix, $defSize, $defColor, $defBold, $defUpper, $cb) {
?>
        <div class="rpt-field">
          <span class="rpt-field-label">Jenis Font</span>
          <select id="<?= $prefix ?>FontFamily" onchange="<?= $cb ?>()">
            <option value="'Segoe UI', Arial, sans-serif" selected>Segoe UI (Default)</option>
            <option value="Arial, Helvetica, sans-serif">Arial</option>
            <option value="'Times New Roman', Times, serif">Times New Roman</option>
            <option value="Georgia, serif">Georgia</option>
            <option value="Verdana, Geneva, sans-serif">Verdana</option>
            <option value="'Courier New', Courier, monospace">Courier New</option>
            <option value="Impact, 'Arial Black', sans-serif">Impact</option>
          </select>
        </div>
        <div class="rpt-field">
          <span class="rpt-field-label">Ukuran Font (px)</span>
          <input type="number" id="<?= $prefix ?>FontSize" min="8" max="90" value="<?= (int)$defSize ?>" oninput="<?= $cb ?>()">
        </div>
        <div class="rpt-field">
          <span class="rpt-field-label">Warna Teks</span>
          <input type="color" id="<?= $prefix ?>FontColor" value="<?= $defColor ?>" oninput="<?= $cb ?>()">
        </div>
        <div class="rpt-field">
          <span class="rpt-field-label">Gaya Teks</span>
          <div class="rpt-style-group">
            <button type="button" class="rpt-style-btn <?= $defBold ? 'is-active' : '' ?>" id="<?= $prefix ?>StyleBold" title="Tebal (Bold)" onclick="toggleFontStyle('<?= $prefix ?>', 'bold', '<?= $cb ?>')"><strong>B</strong></button>
            <button type="button" class="rpt-style-btn" id="<?= $prefix ?>StyleItalic" title="Miring (Italic)" onclick="toggleFontStyle('<?= $prefix ?>', 'italic', '<?= $cb ?>')"><em>I</em></button>
            <button type="button" class="rpt-style-btn" id="<?= $prefix ?>StyleUnderline" title="Garis Bawah (Underline)" onclick="toggleFontStyle('<?= $prefix ?>', 'underline', '<?= $cb ?>')"><u>U</u></button>
            <button type="button" class="rpt-style-btn <?= $defUpper ? 'is-active' : '' ?>" id="<?= $prefix ?>StyleUpper" title="Huruf Kapital (UPPERCASE)" onclick="toggleFontStyle('<?= $prefix ?>', 'upper', '<?= $cb ?>')">AA</button>
          </div>
        </div>
<?php
};
?>
<!-- Pengaturan Stamp/Watermark, Header & Footer (Navigasi Tab) -->
<div class="rpt-wm-panel">
  <div class="rpt-tabs-bar">
    <div class="rpt-tabs-nav" role="tablist">
      <button type="button" class="rpt-tab-btn is-active" id="tabBtnWm" onclick="switchSettingTab('wm')">
        Stamp / Watermark <span class="rpt-tab-pill is-on" id="pillWm">ON</span>
      </button>
      <button type="button" class="rpt-tab-btn" id="tabBtnHdr" onclick="switchSettingTab('hdr')">
        Custom Header <span class="rpt-tab-pill is-off" id="pillHdr">OFF</span>
      </button>
      <button type="button" class="rpt-tab-btn" id="tabBtnFtr" onclick="switchSettingTab('ftr')">
        Custom Footer <span class="rpt-tab-pill is-on" id="pillFtr">ON</span>
      </button>
    </div>
    <div style="display:flex;align-items:center;gap:6px;">
      <button type="button" class="rpt-collapse-btn" id="btnResetSettings" onclick="resetReportSettings()" title="Kembalikan pengaturan Header, Footer &amp; Watermark ke bawaan">Reset Default</button>
      <button type="button" class="rpt-collapse-btn" id="btnToggleSettings" onclick="toggleSettingsBody()">Tampilkan</button>
    </div>
  </div>

  <div class="rpt-tab-body" id="rptSettingsBody" style="display:none;">
    <!-- Tab 1: Stamp / Watermark -->
    <div class="rpt-tab-pane is-active" id="tabPaneWm">
      <div class="rpt-form-grid">
        <div class="rpt-field">
          <span class="rpt-field-label">Status</span>
          <label class="rpt-switch-box">
            <input type="checkbox" id="wmEnable" checked onchange="updateWatermark()">
            Aktifkan Watermark
          </label>
        </div>
        <div class="rpt-field">
          <span class="rpt-field-label">Sumber Gambar</span>
          <select id="wmImgSource" onchange="updateWatermark()">
            <?php if ($logoRight !== ''): ?><option value="<?= $logoRight ?>" selected>Logo Event (Kanan)</option><?php endif; ?>
            <?php if ($logoLeft !== ''): ?><option value="<?= $logoLeft ?>" <?= ($logoRight === '') ? 'selected' : '' ?>>Logo Utama (Kiri)</option><?php endif; ?>
            <option value="">Tanpa Gambar</option>
            <option value="CUSTOM">Upload Gambar...</option>
          </select>
        </div>
        <div class="rpt-field is-span2">
          <span class="rpt-field-label">Tulisan Watermark</span>
          <input type="text" id="wmTextInput" value="<?= htmlspecialchars($eventNama, ENT_QUOTES, 'UTF-8') ?>" oninput="updateWatermark()" placeholder="Kosongkan jika tanpa teks">
        </div>
        <div class="rpt-field is-span2" id="wmUploadWrap" style="display:none;">
          <span class="rpt-field-label">Upload Gambar Watermark <small id="wmSavedFileInfo" style="color:#16a34a;font-weight:600;"></small></span>
          <input type="file" id="wmCustomFile" accept="image/*" onchange="loadCustomImage(this, 'wm')">
        </div>
        <div class="rpt-field is-span2">
          <span class="rpt-field-label">Transparansi (Opasitas)</span>
          <div class="rpt-range-wrap">
            <input type="range" id="wmOpacity" min="3" max="35" value="10" oninput="updateWatermark()">
            <span class="rpt-range-val" id="wmOpacityLbl">10%</span>
          </div>
        </div>
        <div class="rpt-field is-span2">
          <span class="rpt-field-label">Sudut Kemiringan</span>
          <select id="wmAngle" onchange="updateWatermark()">
            <option value="-28" selected>Miring (-28°)</option>
            <option value="0">Lurus (0°)</option>
            <option value="-45">Diagonal (-45°)</option>
          </select>
        </div>
        <?php $renderFontFields('wm', 34, '#0f172a', true, true, 'updateWatermark'); ?>
      </div>
    </div>

    <!-- Tab 2: Custom Header -->
    <div class="rpt-tab-pane" id="tabPaneHdr">
      <div class="rpt-form-grid">
        <div class="rpt-field">
          <span class="rpt-field-label">Status</span>
          <label class="rpt-switch-box">
            <input type="checkbox" id="hdrEnable" onchange="updateHeaderFooter()">
            Aktifkan Header
          </label>
        </div>
        <div class="rpt-field">
          <span class="rpt-field-label">Sumber Gambar</span>
          <select id="hdrImgSource" onchange="updateHeaderFooter()">
            <option value="" selected>Tanpa Gambar</option>
            <?php if ($logoLeft !== ''): ?><option value="<?= $logoLeft ?>">Logo Utama (Kiri)</option><?php endif; ?>
            <?php if ($logoRight !== ''): ?><option value="<?= $logoRight ?>">Logo Event (Kanan)</option><?php endif; ?>
            <option value="CUSTOM">Upload Gambar...</option>
          </select>
        </div>
        <div class="rpt-field is-span2">
          <span class="rpt-field-label">Tulisan Header</span>
          <input type="text" id="hdrTextInput" value="" oninput="updateHeaderFooter()" placeholder="Teks header di atas setiap halaman">
        </div>
        <div class="rpt-field is-span2" id="hdrUploadWrap" style="display:none;">
          <span class="rpt-field-label">Upload Gambar Header <small id="hdrSavedFileInfo" style="color:#16a34a;font-weight:600;"></small></span>
          <input type="file" id="hdrCustomFile" accept="image/*" onchange="loadCustomImage(this, 'hdr')">
        </div>
        <div class="rpt-field is-span2">
          <span class="rpt-field-label">Posisi / Perataan</span>
          <select id="hdrAlign" onchange="updateHeaderFooter()">
            <option value="left">Rata Kiri</option>
            <option value="center" selected>Rata Tengah</option>
            <option value="right">Rata Kanan</option>
          </select>
        </div>
        <div class="rpt-field is-span2">
          <span class="rpt-field-label">Tinggi Gambar</span>
          <select id="hdrImgHeight" onchange="updateHeaderFooter()">
            <option value="24">Kecil (24px)</option>
            <option value="36" selected>Sedang (36px)</option>
            <option value="54">Besar (54px)</option>
          </select>
        </div>
        <?php $renderFontFields('hdr', 11, '#1e293b', true, false, 'updateHeaderFooter'); ?>
      </div>
    </div>

    <!-- Tab 3: Custom Footer -->
    <div class="rpt-tab-pane" id="tabPaneFtr">
      <div class="rpt-form-grid">
        <div class="rpt-field">
          <span class="rpt-field-label">Status</span>
          <label class="rpt-switch-box">
            <input type="checkbox" id="ftrEnable" checked onchange="updateHeaderFooter()">
            Aktifkan Footer
          </label>
        </div>
        <div class="rpt-field">
          <span class="rpt-field-label">Sumber Gambar</span>
          <select id="ftrImgSource" onchange="updateHeaderFooter()">
            <option value="" selected>Tanpa Gambar</option>
            <?php if ($logoLeft !== ''): ?><option value="<?= $logoLeft ?>">Logo Utama (Kiri)</option><?php endif; ?>
            <?php if ($logoRight !== ''): ?><option value="<?= $logoRight ?>">Logo Event (Kanan)</option><?php endif; ?>
            <option value="CUSTOM">Upload Gambar...</option>
          </select>
        </div>
        <div class="rpt-field is-span2">
          <span class="rpt-field-label">Tulisan Footer</span>
          <input type="text" id="ftrTextInput" value="<?= htmlspecialchars($eventNama . ($eventSub !== '' ? ' · ' . $eventSub : ''), ENT_QUOTES, 'UTF-8') ?>" oninput="updateHeaderFooter()" placeholder="Teks footer di bawah setiap halaman">
        </div>
        <div class="rpt-field is-span2" id="ftrUploadWrap" style="display:none;">
          <span class="rpt-field-label">Upload Gambar Footer <small id="ftrSavedFileInfo" style="color:#16a34a;font-weight:600;"></small></span>
          <input type="file" id="ftrCustomFile" accept="image/*" onchange="loadCustomImage(this, 'ftr')">
        </div>
        <div class="rpt-field is-span2">
          <span class="rpt-field-label">Posisi / Perataan</span>
          <select id="ftrAlign" onchange="updateHeaderFooter()">
            <option value="left">Rata Kiri</option>
            <option value="center" selected>Rata Tengah</option>
            <option value="right">Rata Kanan</option>
          </select>
        </div>
        <div class="rpt-field is-span2">
          <span class="rpt-field-label">Tinggi Gambar</span>
          <select id="ftrImgHeight" onchange="updateHeaderFooter()">
            <option value="20">Kecil (20px)</option>
            <option value="30" selected>Sedang (30px)</option>
            <option value="46">Besar (46px)</option>
          </select>
        </div>
        <?php $renderFontFields('ftr', 10, '#475569', false, false, 'updateHeaderFooter'); ?>
      </div>
    </div>
  </div>
</div>

<!-- Overlay Watermark (muncul di layar & di setiap lembar halaman cetak/PDF) -->
<div class="rpt-watermark-layer" id="rptWatermarkLayer">
  <img id="wmPreviewImg" src="<?= $logoRight !== '' ? $logoRight : $logoLeft ?>" alt="" style="<?= ($logoRight === '' && $logoLeft === '') ? 'display:none;' : '' ?>">
  <div class="rpt-watermark-text" id="wmPreviewText"><?= htmlspecialchars($eventNama, ENT_QUOTES, 'UTF-8') ?></div>
</div>

<div class="rpt-page">
  <table class="print-doc-table">
    <thead>
      <tr>
        <td>
          <div class="rpt-custom-header rpt-hf-align-center" id="rptCustomHeader">
            <img id="hdrPreviewImg" src="" alt="" style="display:none;max-height:36px;">
            <span id="hdrPreviewText"></span>
          </div>
          <?php $renderKop(); ?>
        </td>
      </tr>
    </thead>
    <tbody>
      <tr>
        <td>
          <!-- RINGKASAN KPI UTAMA -->
          <div class="kpi-grid">
            <div class="kpi-box">
              <div class="kpi-lbl">Kontingen</div>
              <div class="kpi-val"><?= (int)$summary->kontingen ?></div>
              <div class="kpi-sub">Terdaftar</div>
            </div>
            <div class="kpi-box is-red">
              <div class="kpi-lbl">Total Peserta</div>
              <div class="kpi-val"><?= $totalPeserta ?></div>
              <div class="kpi-sub">Putra <?= $pctPutra ?>%<br>Putri <?= $pctPutri ?>%</div>
            </div>
            <div class="kpi-box">
              <div class="kpi-lbl">Kategori/Kelas</div>
              <div class="kpi-val"><?= (int)$summary->kategori ?></div>
              <div class="kpi-sub"><?= (int)$summary->kat_prestasi ?> Prestasi<br><?= (int)$summary->kat_pemasalan ?> Pemasalan<br><?= (int)$summary->kat_seni ?> Jurus</div>
            </div>
            <div class="kpi-box is-blue">
              <div class="kpi-lbl">Partai Jurus</div>
              <div class="kpi-val"><?= (int)$report['total_partai_jurus'] ?></div>
              <div class="kpi-sub"><?= $totalPartai > 0 ? round(($report['total_partai_jurus'] / $totalPartai) * 100, 1) : 0 ?>% partai</div>
            </div>
            <div class="kpi-box is-red">
              <div class="kpi-lbl">Partai Tanding</div>
              <div class="kpi-val"><?= (int)$report['total_partai_tanding'] ?></div>
              <div class="kpi-sub"><?= $totalPartai > 0 ? round(($report['total_partai_tanding'] / $totalPartai) * 100, 1) : 0 ?>% partai</div>
            </div>
            <div class="kpi-box">
              <div class="kpi-lbl">Total Partai</div>
              <div class="kpi-val"><?= $totalPartai ?></div>
              <div class="kpi-sub"><?= (int)$summary->gelanggang_aktif ?> Gelanggang</div>
            </div>
          </div>

          <!-- 1. REKAP PER JENJANG -->
          <div class="sec-title">1. Rekapitulasi Peserta &amp; Partai per Jenjang</div>
          <table class="rpt-tbl">
            <thead>
              <tr>
                <th style="width:26px;">No</th>
                <th>Jenjang</th>
                <th style="width:58px;">Tanding<br>Prestasi</th>
                <th style="width:64px;">Tanding<br>Pemasalan</th>
                <th style="width:54px;">Jurus<br>Prestasi</th>
                <th style="width:60px;">Jurus<br>Pemasalan</th>
                <th style="width:42px;">Putra</th>
                <th style="width:42px;">Putri</th>
                <th style="width:50px;">Total<br>Org</th>
                <th style="width:88px;">% Peserta</th>
                <th style="width:46px;">Partai</th>
              </tr>
            </thead>
            <tbody>
              <?php
                $sumTP = 0; $sumTM = 0; $sumJP = 0; $sumJM = 0; $sumPa = 0; $sumPi = 0; $sumOrg = 0; $sumPt = 0;
                foreach ($byJenjang as $idx => $j):
                  $pct = $totalPeserta > 0 ? round(($j['total_peserta'] / $totalPeserta) * 100, 1) : 0;
                  $jp  = isset($j['jurus_prestasi']) ? (int)$j['jurus_prestasi'] : 0;
                  $jm  = isset($j['jurus_pemasalan']) ? (int)$j['jurus_pemasalan'] : 0;
                  $sumTP  += $j['tanding_prestasi'];
                  $sumTM  += $j['tanding_pemasalan'];
                  $sumJP  += $jp;
                  $sumJM  += $jm;
                  $sumPa  += $j['putra'];
                  $sumPi  += $j['putri'];
                  $sumOrg += $j['total_peserta'];
                  $sumPt  += $j['total_partai'];
              ?>
                <tr>
                  <td class="text-c"><?= $idx + 1 ?></td>
                  <td class="fw-b"><?= htmlspecialchars($j['jenjang'], ENT_QUOTES, 'UTF-8') ?></td>
                  <td class="text-c"><?= (int)$j['tanding_prestasi'] ?></td>
                  <td class="text-c"><?= (int)$j['tanding_pemasalan'] ?></td>
                  <td class="text-c"><?= $jp ?></td>
                  <td class="text-c"><?= $jm ?></td>
                  <td class="text-c"><?= (int)$j['putra'] ?></td>
                  <td class="text-c"><?= (int)$j['putri'] ?></td>
                  <td class="text-c fw-b"><?= (int)$j['total_peserta'] ?></td>
                  <td class="text-c">
                    <span class="pct-bar-wrap" style="width:38px;"><span class="pct-bar-fill" style="width:<?= min(100, $pct) ?>%;"></span></span>
                    <strong><?= number_format($pct, 1) ?>%</strong>
                  </td>
                  <td class="text-c fw-b"><?= (int)$j['total_partai'] ?></td>
                </tr>
              <?php endforeach; ?>
            </tbody>
            <tfoot>
              <tr>
                <td colspan="2" class="text-c">GRAND TOTAL</td>
                <td class="text-c"><?= $sumTP ?></td>
                <td class="text-c"><?= $sumTM ?></td>
                <td class="text-c"><?= $sumJP ?></td>
                <td class="text-c"><?= $sumJM ?></td>
                <td class="text-c"><?= $sumPa ?></td>
                <td class="text-c"><?= $sumPi ?></td>
                <td class="text-c"><?= $sumOrg ?></td>
                <td class="text-c"><?= $totalPeserta > 0 ? '100.0%' : '0.0%' ?></td>
                <td class="text-c"><?= $sumPt ?></td>
              </tr>
            </tfoot>
          </table>

          <!-- 2 & 3. KLASIFIKASI & GELANGGANG (2 KOLOM) -->
          <div class="two-col">
            <div>
              <div class="sec-title">2. Rekap per Klasifikasi</div>
              <table class="rpt-tbl">
                <thead>
                  <tr>
                    <th>Klasifikasi</th>
                    <th style="width:46px;">Kelas</th>
                    <th style="width:54px;">Peserta</th>
                    <th style="width:52px;">%</th>
                    <th style="width:50px;">Partai</th>
                  </tr>
                </thead>
                <tbody>
                  <?php
                    $kSumK = 0; $kSumO = 0; $kSumP = 0;
                    foreach ($klasifikasi as $kl):
                      $kPct = $totalPeserta > 0 ? round(($kl['peserta'] / $totalPeserta) * 100, 1) : 0;
                      $kSumK += $kl['kelas']; $kSumO += $kl['peserta']; $kSumP += $kl['partai'];
                  ?>
                    <tr>
                      <td class="fw-b"><?= htmlspecialchars($kl['label'], ENT_QUOTES, 'UTF-8') ?></td>
                      <td class="text-c"><?= (int)$kl['kelas'] ?></td>
                      <td class="text-c fw-b"><?= (int)$kl['peserta'] ?></td>
                      <td class="text-c"><?= number_format($kPct, 1) ?>%</td>
                      <td class="text-c fw-b"><?= (int)$kl['partai'] ?></td>
                    </tr>
                  <?php endforeach; ?>
                </tbody>
                <tfoot>
                  <tr>
                    <td>TOTAL</td>
                    <td class="text-c"><?= $kSumK ?></td>
                    <td class="text-c"><?= $kSumO ?></td>
                    <td class="text-c"><?= $totalPeserta > 0 ? '100.0%' : '0.0%' ?></td>
                    <td class="text-c"><?= $kSumP ?></td>
                  </tr>
                </tfoot>
              </table>
            </div>

            <div>
              <div class="sec-title">3. Rekap Beban Gelanggang</div>
              <table class="rpt-tbl">
                <thead>
                  <tr>
                    <th>Gelanggang</th>
                    <th style="width:48px;">Jurus</th>
                    <th style="width:54px;">Tanding</th>
                    <th style="width:50px;">Total</th>
                    <th style="width:54px;">Durasi</th>
                  </tr>
                </thead>
                <tbody>
                  <?php
                    $gSumJ = 0; $gSumT = 0; $gSumAll = 0; $gSumMin = 0;
                    foreach ($gelanggang as $gl):
                      $gSumJ   += (int)$gl->jurus_partai;
                      $gSumT   += (int)$gl->tanding_partai;
                      $gSumAll += (int)$gl->total_partai;
                      $gSumMin += (int)$gl->total_menit;
                  ?>
                    <tr>
                      <td class="fw-b"><?= htmlspecialchars($gl->kode . ' — ' . $gl->nama, ENT_QUOTES, 'UTF-8') ?></td>
                      <td class="text-c"><?= (int)$gl->jurus_partai ?></td>
                      <td class="text-c"><?= (int)$gl->tanding_partai ?></td>
                      <td class="text-c fw-b"><?= (int)$gl->total_partai ?></td>
                      <td class="text-c"><?= (int)$gl->total_menit ?> mnt</td>
                    </tr>
                  <?php endforeach; ?>
                </tbody>
                <tfoot>
                  <tr>
                    <td>TOTAL</td>
                    <td class="text-c"><?= $gSumJ ?></td>
                    <td class="text-c"><?= $gSumT ?></td>
                    <td class="text-c"><?= $gSumAll ?></td>
                    <td class="text-c"><?= $gSumMin ?> mnt</td>
                  </tr>
                </tfoot>
              </table>
            </div>
          </div>

          <!-- 4. REKAPITULASI MEDALI YANG DIPEREBUTKAN PER JENJANG -->
          <?php if (!empty($medaliByJenjang)): ?>
            <div class="sec-title">4. Rekapitulasi Medali yang Diperebutkan per Jenjang</div>
            <table class="rpt-tbl">
              <thead>
                <tr>
                  <th style="width:34px;">No</th>
                  <th>Jenjang</th>
                  <th style="width:66px;">Kelas</th>
                  <th style="width:66px;">Pool</th>
                  <th style="width:74px;background:#a16207;">Emas</th>
                  <th style="width:74px;background:#475569;">Perak</th>
                  <th style="width:78px;background:#c2410c;">Perunggu</th>
                  <th style="width:86px;">Total Medali</th>
                </tr>
              </thead>
              <tbody>
                <?php
                  $mSumKelas = 0; $mSumPool = 0; $mSumE = 0; $mSumP = 0; $mSumB = 0; $mSumTot = 0;
                  foreach ($medaliByJenjang as $idx => $m):
                    $mSumKelas += (int)$m['kelas'];
                    $mSumPool  += (int)$m['pool'];
                    $mSumE     += (int)$m['emas'];
                    $mSumP     += (int)$m['perak'];
                    $mSumB     += (int)$m['perunggu'];
                    $mSumTot   += (int)$m['total'];
                ?>
                  <tr>
                    <td class="text-c"><?= $idx + 1 ?></td>
                    <td class="fw-b"><?= htmlspecialchars($m['jenjang'], ENT_QUOTES, 'UTF-8') ?></td>
                    <td class="text-c"><?= (int)$m['kelas'] ?></td>
                    <td class="text-c"><?= (int)$m['pool'] ?></td>
                    <td class="text-c medal-gold"><?= (int)$m['emas'] ?></td>
                    <td class="text-c medal-silver"><?= (int)$m['perak'] ?></td>
                    <td class="text-c medal-bronze"><?= (int)$m['perunggu'] ?></td>
                    <td class="text-c fw-b"><?= (int)$m['total'] ?></td>
                  </tr>
                <?php endforeach; ?>
              </tbody>
              <tfoot>
                <tr>
                  <td colspan="2" class="text-c">GRAND TOTAL MEDALI</td>
                  <td class="text-c"><?= $mSumKelas ?></td>
                  <td class="text-c"><?= $mSumPool ?></td>
                  <td class="text-c"><?= $mSumE ?></td>
                  <td class="text-c"><?= $mSumP ?></td>
                  <td class="text-c"><?= $mSumB ?></td>
                  <td class="text-c"><?= $mSumTot ?></td>
                </tr>
              </tfoot>
            </table>
            <div class="medal-note"><?= !empty($report['medali_is_estimated']) ? '*sebagian masih estimasi (untuk kelas yang belum diundi); kelas yang sudah diundi dihitung dari pool aktual' : '*dihitung berdasarkan data pool &amp; peserta aktual hasil undian' ?></div>
          <?php endif; ?>

          <!-- 5. DAFTAR SELURUH KONTINGEN -->
          <?php if (!empty($allKontingen)): ?>
            <div class="sec-title">5. Daftar Seluruh Kontingen (<?= count($allKontingen) ?> Kontingen)</div>
            <table class="rpt-tbl">
              <thead>
                <tr>
                  <th style="width:34px;">No</th>
                  <th>Nama Kontingen</th>
                  <th style="width:62px;">Kategori</th>
                  <th style="width:66px;">Putra (L)</th>
                  <th style="width:66px;">Putri (P)</th>
                  <th style="width:66px;">Peserta</th>
                  <th style="width:110px;">% dari Total</th>
                </tr>
              </thead>
              <tbody>
                <?php
                  $sumKtPa = 0; $sumKtPi = 0; $sumKtPes = 0;
                  foreach ($allKontingen as $idx => $kt):
                    $ktPct = $totalPeserta > 0 ? round(((int)$kt->total_peserta / $totalPeserta) * 100, 1) : 0;
                    $ktKat = isset($kt->total_kategori) ? (int)$kt->total_kategori : 0;
                    $ktPa  = isset($kt->total_putra) ? (int)$kt->total_putra : 0;
                    $ktPi  = isset($kt->total_putri) ? (int)$kt->total_putri : 0;
                    $sumKtPa  += $ktPa;
                    $sumKtPi  += $ktPi;
                    $sumKtPes += (int)$kt->total_peserta;
                ?>
                  <tr>
                    <td class="text-c"><?= $idx + 1 ?></td>
                    <td class="fw-b"><?= htmlspecialchars($kt->nama, ENT_QUOTES, 'UTF-8') ?></td>
                    <td class="text-c"><?= $ktKat ?></td>
                    <td class="text-c"><?= $ktPa ?></td>
                    <td class="text-c"><?= $ktPi ?></td>
                    <td class="text-c fw-b"><?= (int)$kt->total_peserta ?></td>
                    <td class="text-c">
                      <span class="pct-bar-wrap"><span class="pct-bar-fill" style="width:<?= min(100, $ktPct) ?>%;"></span></span>
                      <strong><?= number_format($ktPct, 1) ?>%</strong>
                    </td>
                  </tr>
                <?php endforeach; ?>
              </tbody>
              <tfoot>
                <tr>
                  <td colspan="2" class="text-c">GRAND TOTAL</td>
                  <td class="text-c"><?= (int)$summary->kategori ?></td>
                  <td class="text-c"><?= $sumKtPa ?></td>
                  <td class="text-c"><?= $sumKtPi ?></td>
                  <td class="text-c"><?= $sumKtPes ?></td>
                  <td class="text-c"><?= $totalPeserta > 0 ? '100.0%' : '0.0%' ?></td>
                </tr>
              </tfoot>
            </table>
          <?php endif; ?>

          <!-- BLOK PENGESAHAN -->
          <div class="sign-row">
            <div>
              <div>Mengetahui,</div>
              <div class="fw-b">Ketua Panitia Pelaksana</div>
              <div class="sign-space"></div>
              <div class="sign-name"><?= htmlspecialchars($ketuaNama, ENT_QUOTES, 'UTF-8') ?></div>
            </div>
            <div>
              <div><?= htmlspecialchars($eventTempat !== '-' ? $eventTempat . ', ' : '', ENT_QUOTES, 'UTF-8') ?><?= date('d/m/Y') ?></div>
              <div class="fw-b">Technical Delegate (TD)</div>
              <div class="sign-space"></div>
              <div class="sign-name"><?= htmlspecialchars($tdNama, ENT_QUOTES, 'UTF-8') ?></div>
            </div>
          </div>
        </td>
      </tr>
    </tbody>
    <tfoot>
      <tr>
        <td>
          <div class="print-footer-space" id="printFooterSpace"></div>
        </td>
      </tr>
    </tfoot>
  </table>
  <div class="rpt-custom-footer rpt-hf-align-center" id="rptCustomFooter">
    <img id="ftrPreviewImg" src="" alt="" style="display:none;max-height:30px;">
    <span id="ftrPreviewText"></span>
  </div>
</div>

<script>
var RPT_STORAGE_KEY = 'ps_dashboard_report_cfg_v1_t<?= !empty($active_turnamen->id) ? (int)$active_turnamen->id : 0 ?>';
var isRestoringSettings = false;
var customImages = { wm: '', hdr: '', ftr: '' };
var customImageNames = { wm: '', hdr: '', ftr: '' };
var fontStyles = {
  wm:  { bold: true,  italic: false, underline: false, upper: true  },
  hdr: { bold: true,  italic: false, underline: false, upper: false },
  ftr: { bold: false, italic: false, underline: false, upper: false }
};

function updateSavedFileLabel(prefix) {
  var info = document.getElementById(prefix + 'SavedFileInfo');
  if (!info) return;
  if (customImages[prefix]) {
    info.textContent = '(Tersimpan: ' + (customImageNames[prefix] || 'gambar custom') + ')';
  } else {
    info.textContent = '';
  }
}

function setSelectIfValid(el, val) {
  if (!el || typeof val === 'undefined' || val === null) return;
  for (var i = 0; i < el.options.length; i++) {
    if (el.options[i].value === String(val)) {
      el.value = String(val);
      return;
    }
  }
}

function collectSectionConfig(prefix) {
  var cfg = {
    enable:     !!document.getElementById(prefix + 'Enable').checked,
    imgSource:  document.getElementById(prefix + 'ImgSource').value,
    text:       document.getElementById(prefix + 'TextInput').value,
    fontFamily: document.getElementById(prefix + 'FontFamily').value,
    fontSize:   document.getElementById(prefix + 'FontSize').value,
    fontColor:  document.getElementById(prefix + 'FontColor').value,
    styles:     Object.assign({}, fontStyles[prefix] || {}),
    customImg:  customImages[prefix] || '',
    customName: customImageNames[prefix] || ''
  };
  if (prefix === 'wm') {
    cfg.opacity = document.getElementById('wmOpacity').value;
    cfg.angle   = document.getElementById('wmAngle').value;
  } else {
    cfg.align     = document.getElementById(prefix + 'Align').value;
    cfg.imgHeight = document.getElementById(prefix + 'ImgHeight').value;
  }
  return cfg;
}

function saveReportSettings() {
  if (isRestoringSettings) return;
  try {
    var payload = {
      wm:  collectSectionConfig('wm'),
      hdr: collectSectionConfig('hdr'),
      ftr: collectSectionConfig('ftr')
    };
    localStorage.setItem(RPT_STORAGE_KEY, JSON.stringify(payload));
  } catch (err) {
    // Fallback jika ukuran gambar melebihi kuota localStorage: simpan pengaturan tanpa gambar base64
    try {
      var lite = {
        wm:  collectSectionConfig('wm'),
        hdr: collectSectionConfig('hdr'),
        ftr: collectSectionConfig('ftr')
      };
      lite.wm.customImg = '';
      lite.hdr.customImg = '';
      lite.ftr.customImg = '';
      localStorage.setItem(RPT_STORAGE_KEY, JSON.stringify(lite));
    } catch (e2) {}
  }
}

function restoreSectionConfig(prefix, cfg) {
  if (!cfg || typeof cfg !== 'object') return;
  if (typeof cfg.enable === 'boolean') document.getElementById(prefix + 'Enable').checked = cfg.enable;
  setSelectIfValid(document.getElementById(prefix + 'ImgSource'), cfg.imgSource);
  if (typeof cfg.text === 'string') document.getElementById(prefix + 'TextInput').value = cfg.text;
  setSelectIfValid(document.getElementById(prefix + 'FontFamily'), cfg.fontFamily);
  if (cfg.fontSize) document.getElementById(prefix + 'FontSize').value = cfg.fontSize;
  if (cfg.fontColor) document.getElementById(prefix + 'FontColor').value = cfg.fontColor;

  if (cfg.styles && typeof cfg.styles === 'object') {
    fontStyles[prefix] = Object.assign({}, fontStyles[prefix], cfg.styles);
    var idMap = { bold: 'StyleBold', italic: 'StyleItalic', underline: 'StyleUnderline', upper: 'StyleUpper' };
    Object.keys(idMap).forEach(function(prop) {
      var btn = document.getElementById(prefix + idMap[prop]);
      if (btn) btn.classList.toggle('is-active', !!fontStyles[prefix][prop]);
    });
  }

  if (typeof cfg.customImg === 'string' && cfg.customImg) {
    customImages[prefix] = cfg.customImg;
    customImageNames[prefix] = cfg.customName || 'gambar tersimpan';
  }
  updateSavedFileLabel(prefix);

  if (prefix === 'wm') {
    if (cfg.opacity) document.getElementById('wmOpacity').value = cfg.opacity;
    setSelectIfValid(document.getElementById('wmAngle'), cfg.angle);
  } else {
    setSelectIfValid(document.getElementById(prefix + 'Align'), cfg.align);
    setSelectIfValid(document.getElementById(prefix + 'ImgHeight'), cfg.imgHeight);
  }
}

function loadReportSettings() {
  try {
    var raw = localStorage.getItem(RPT_STORAGE_KEY);
    if (!raw) return;
    var parsed = JSON.parse(raw);
    if (!parsed || typeof parsed !== 'object') return;
    isRestoringSettings = true;
    restoreSectionConfig('wm', parsed.wm);
    restoreSectionConfig('hdr', parsed.hdr);
    restoreSectionConfig('ftr', parsed.ftr);
    isRestoringSettings = false;
  } catch (err) {
    isRestoringSettings = false;
  }
}

function resetReportSettings() {
  if (!confirm('Reset semua pengaturan Watermark, Custom Header, dan Custom Footer ke bawaan?')) return;
  try { localStorage.removeItem(RPT_STORAGE_KEY); } catch (err) {}
  window.location.reload();
}

function toggleFontStyle(prefix, prop, cbName) {
  if (!fontStyles[prefix]) return;
  fontStyles[prefix][prop] = !fontStyles[prefix][prop];
  var idMap = { bold: 'StyleBold', italic: 'StyleItalic', underline: 'StyleUnderline', upper: 'StyleUpper' };
  var btn = document.getElementById(prefix + idMap[prop]);
  if (btn) btn.classList.toggle('is-active', !!fontStyles[prefix][prop]);
  if (typeof window[cbName] === 'function') window[cbName]();
}

function applyFontStyles(prefix, el) {
  if (!el) return;
  var fam = document.getElementById(prefix + 'FontFamily');
  var sz  = document.getElementById(prefix + 'FontSize');
  var col = document.getElementById(prefix + 'FontColor');
  var st  = fontStyles[prefix] || {};

  if (fam) el.style.fontFamily = fam.value;
  if (sz && sz.value) el.style.fontSize = Math.max(8, Math.min(90, parseInt(sz.value, 10) || 12)) + 'px';
  if (col) el.style.color = col.value;
  el.style.fontWeight     = st.bold ? '800' : '400';
  el.style.fontStyle      = st.italic ? 'italic' : 'normal';
  el.style.textDecoration = st.underline ? 'underline' : 'none';
  el.style.textTransform  = st.upper ? 'uppercase' : 'none';
}

function switchSettingTab(key) {
  var map = {
    wm:  { btn: 'tabBtnWm',  pane: 'tabPaneWm'  },
    hdr: { btn: 'tabBtnHdr', pane: 'tabPaneHdr' },
    ftr: { btn: 'tabBtnFtr', pane: 'tabPaneFtr' }
  };
  Object.keys(map).forEach(function(k) {
    document.getElementById(map[k].btn).classList.toggle('is-active', k === key);
    document.getElementById(map[k].pane).classList.toggle('is-active', k === key);
  });
  var body = document.getElementById('rptSettingsBody');
  if (body.style.display === 'none') {
    body.style.display = 'block';
    document.getElementById('btnToggleSettings').textContent = 'Sembunyikan';
  }
}

function toggleSettingsBody() {
  var body = document.getElementById('rptSettingsBody');
  var btn  = document.getElementById('btnToggleSettings');
  var hidden = (body.style.display === 'none');
  body.style.display = hidden ? 'block' : 'none';
  btn.textContent = hidden ? 'Sembunyikan' : 'Tampilkan';
}

function updatePill(pillId, isOn) {
  var el = document.getElementById(pillId);
  if (!el) return;
  el.textContent = isOn ? 'ON' : 'OFF';
  el.className = 'rpt-tab-pill ' + (isOn ? 'is-on' : 'is-off');
}

function loadCustomImage(input, target) {
  if (input.files && input.files[0]) {
    var fileObj = input.files[0];
    var reader = new FileReader();
    reader.onload = function(e) {
      customImages[target] = e.target.result;
      customImageNames[target] = fileObj.name || 'gambar custom';
      updateSavedFileLabel(target);
      if (target === 'wm') {
        updateWatermark();
      } else {
        updateHeaderFooter();
      }
    };
    reader.readAsDataURL(fileObj);
  }
}

function updateWatermark() {
  var enabled  = document.getElementById('wmEnable').checked;
  var layer    = document.getElementById('rptWatermarkLayer');
  var srcSel   = document.getElementById('wmImgSource');
  var fileWrap = document.getElementById('wmUploadWrap');
  var imgEl    = document.getElementById('wmPreviewImg');
  var txtEl    = document.getElementById('wmPreviewText');
  var txtVal   = document.getElementById('wmTextInput').value.trim();
  var opVal    = parseInt(document.getElementById('wmOpacity').value || '10', 10);
  var angle    = document.getElementById('wmAngle').value;

  updatePill('pillWm', enabled);
  document.getElementById('wmOpacityLbl').textContent = opVal + '%';
  fileWrap.style.display = (srcSel.value === 'CUSTOM') ? 'flex' : 'none';

  if (!enabled) {
    layer.style.display = 'none';
    saveReportSettings();
    return;
  }
  layer.style.display = 'flex';
  layer.style.opacity = (opVal / 100).toFixed(2);
  layer.style.transform = 'translate(-50%, -50%) rotate(' + angle + 'deg)';

  var imgSrc = (srcSel.value === 'CUSTOM') ? customImages.wm : srcSel.value;
  if (imgSrc) {
    imgEl.src = imgSrc;
    imgEl.style.display = 'block';
  } else {
    imgEl.style.display = 'none';
  }

  txtEl.textContent = txtVal;
  txtEl.style.display = txtVal ? 'block' : 'none';
  applyFontStyles('wm', txtEl);
  saveReportSettings();
}

function applyHFPart(prefix, containerId, imgId, textId, pillId) {
  var enabled  = document.getElementById(prefix + 'Enable').checked;
  var box      = document.getElementById(containerId);
  var srcSel   = document.getElementById(prefix + 'ImgSource');
  var fileWrap = document.getElementById(prefix + 'UploadWrap');
  var imgEl    = document.getElementById(imgId);
  var txtEl    = document.getElementById(textId);
  var txtVal   = document.getElementById(prefix + 'TextInput').value.trim();
  var align    = document.getElementById(prefix + 'Align').value;
  var imgH     = document.getElementById(prefix + 'ImgHeight').value;

  updatePill(pillId, enabled);
  fileWrap.style.display = (srcSel.value === 'CUSTOM') ? 'flex' : 'none';

  var imgSrc = (srcSel.value === 'CUSTOM') ? customImages[prefix] : srcSel.value;
  if (!enabled || (!imgSrc && !txtVal)) {
    box.style.display = 'none';
    return;
  }

  box.className = (prefix === 'hdr' ? 'rpt-custom-header' : 'rpt-custom-footer') + ' rpt-hf-align-' + align;
  box.style.display = 'flex';

  if (imgSrc) {
    imgEl.src = imgSrc;
    imgEl.style.maxHeight = imgH + 'px';
    imgEl.style.display = 'block';
  } else {
    imgEl.style.display = 'none';
  }

  txtEl.textContent = txtVal;
  txtEl.style.display = txtVal ? 'inline' : 'none';
  applyFontStyles(prefix, txtEl);
}

function syncFooterSpace() {
  var ftr = document.getElementById('rptCustomFooter');
  var sp  = document.getElementById('printFooterSpace');
  if (!ftr || !sp) return;
  if (ftr.style.display === 'none') {
    sp.style.height = '0px';
  } else {
    var h = Math.ceil(ftr.getBoundingClientRect().height || ftr.offsetHeight || 0);
    sp.style.height = (h > 0 ? (h + 10) : 0) + 'px';
  }
}

function updateHeaderFooter() {
  applyHFPart('hdr', 'rptCustomHeader', 'hdrPreviewImg', 'hdrPreviewText', 'pillHdr');
  applyHFPart('ftr', 'rptCustomFooter', 'ftrPreviewImg', 'ftrPreviewText', 'pillFtr');
  syncFooterSpace();
  if (typeof requestAnimationFrame === 'function') {
    requestAnimationFrame(syncFooterSpace);
  }
  saveReportSettings();
}

document.addEventListener('DOMContentLoaded', function() {
  var ftrImg = document.getElementById('ftrPreviewImg');
  if (ftrImg) {
    ftrImg.addEventListener('load', syncFooterSpace);
  }
  loadReportSettings();
  updateWatermark();
  updateHeaderFooter();
});

window.addEventListener('beforeprint', syncFooterSpace);
</script>
</body>
</html>
