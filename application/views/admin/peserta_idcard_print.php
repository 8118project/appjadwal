<?php
  $tplImage = !empty($idcard_config['template_image']) ? $idcard_config['template_image'] : '';
  $layout   = $idcard_config['layout'];
  $wMm      = (float)$layout['card_width_mm'];
  $hMm      = (float)$layout['card_height_mm'];
  // 380px preview width; scale font px -> mm so print matches preview 1:1
  $mmPerPreviewPx = $wMm / 380.0;

  $opts = isset($print_opts) && is_array($print_opts) ? $print_opts : array();
  $paperOpt = isset($opts['paper']) ? $opts['paper'] : 'a4_portrait';
  $gapMm    = isset($opts['gap_mm']) ? (float)$opts['gap_mm'] : 4;
  $groupKon = !empty($opts['group_kontingen']);
  $breakKon = !empty($opts['page_break_kontingen']);

  $pageCssSize = 'A4 portrait';
  if ($paperOpt === 'a4_landscape') $pageCssSize = 'A4 landscape';
  elseif ($paperOpt === 'f4_portrait') $pageCssSize = '215mm 330mm';

  $photoMap  = isset($photo_map) && is_array($photo_map) ? $photo_map : array();
  $findPhoto = function($nama) use ($photoMap) {
      $key = strtolower(preg_replace('/[^a-zA-Z0-9]+/', '', (string)$nama));
      return ($key !== '' && isset($photoMap[$key])) ? $photoMap[$key] : '';
  };
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="utf-8">
  <title>Cetak ID Card Peserta<?= !empty($turnamen->nama) ? ' - ' . e($turnamen->nama) : '' ?></title>
  <style>
    * { box-sizing: border-box; }
    body {
      margin: 0;
      padding: 0;
      font-family: 'Segoe UI', Arial, Helvetica, sans-serif;
      background: #e2e8f0;
      color: #0f172a;
      -webkit-print-color-adjust: exact;
      print-color-adjust: exact;
    }
    .print-toolbar {
      position: sticky;
      top: 0;
      z-index: 100;
      background: #0f172a;
      color: #ffffff;
      padding: 10px 20px;
      display: flex;
      align-items: center;
      justify-content: space-between;
      gap: 12px;
      box-shadow: 0 2px 8px rgba(0,0,0,0.2);
    }
    .print-toolbar .btn-print {
      background: #dc2626;
      color: #ffffff;
      border: none;
      padding: 8px 18px;
      border-radius: 6px;
      font-weight: 600;
      cursor: pointer;
      font-size: 14px;
    }
    .print-toolbar .btn-print:hover { background: #b91c1c; }
    .print-toolbar .btn-close {
      background: #334155;
      color: #ffffff;
      border: none;
      padding: 8px 14px;
      border-radius: 6px;
      cursor: pointer;
      font-size: 13px;
      text-decoration: none;
    }
    .cards-sheet {
      display: flex;
      flex-wrap: wrap;
      justify-content: center;
      gap: <?= $gapMm ?>mm;
      padding: 8mm;
    }
    .kontingen-group {
      padding: 0 8mm 8mm 8mm;
    }
    .kontingen-group-header {
      background: #ffffff;
      border-left: 4px solid #dc2626;
      padding: 6px 12px;
      margin: 12px auto 8px auto;
      font-weight: 700;
      font-size: 13px;
      border-radius: 4px;
      display: flex;
      justify-content: space-between;
      align-items: center;
      box-shadow: 0 1px 3px rgba(0,0,0,0.08);
    }
    .kontingen-group .cards-sheet {
      padding: 0;
    }
    .idcard-item {
      position: relative;
      width: <?= $wMm ?>mm;
      height: <?= $hMm ?>mm;
      background: #ffffff;
      overflow: hidden;
      border: 0.3mm solid #cbd5e1;
      break-inside: avoid;
      page-break-inside: avoid;
    }
    .idcard-item img.idcard-bg {
      position: absolute;
      inset: 0;
      width: 100%;
      height: 100%;
      object-fit: cover;
    }
    .idcard-text {
      position: absolute;
      line-height: 1.25;
      word-wrap: break-word;
      z-index: 2;
    }
    .empty-msg {
      background: #ffffff;
      padding: 30px 40px;
      border-radius: 8px;
      margin: 40px auto;
      text-align: center;
      max-width: 420px;
    }
    @page {
      size: <?= $pageCssSize ?>;
      margin: 8mm;
    }
    @media print {
      body { background: #ffffff; }
      .print-toolbar { display: none !important; }
      .cards-sheet {
        padding: 0;
        gap: <?= $gapMm ?>mm;
        justify-content: flex-start;
      }
      .kontingen-group {
        padding: 0;
      }
      .kontingen-group.has-page-break {
        page-break-before: always;
        break-before: page;
      }
      .kontingen-group-header {
        box-shadow: none;
        border: 0.3mm solid #cbd5e1;
        border-left: 1.5mm solid #dc2626;
        margin: 0 0 3mm 0;
      }
      .idcard-item {
        border: 0.2mm solid #e2e8f0;
      }
    }
  </style>
</head>
<body>
  <div class="print-toolbar">
    <div>
      <strong>Cetak ID Card Peserta</strong>
      <span style="opacity:0.8;font-size:13px;margin-left:10px;">Total: <?= count($rows) ?> kartu (<?= $wMm ?> &times; <?= $hMm ?> mm)</span>
    </div>
    <div style="display:flex;gap:8px;align-items:center;">
      <a href="<?= site_url('peserta/id_card') ?>" class="btn-close">Kembali</a>
      <?php if (!empty($rows)): ?>
        <select id="pdfDpiSelect" style="padding:7px 10px;border-radius:6px;border:1px solid #475569;background:#1e293b;color:#fff;font-size:13px;">
          <option value="300" selected>Tajam 300 DPI (Cetak)</option>
          <option value="220">Cepat 220 DPI</option>
        </select>
        <button type="button" id="btnFastPdf" class="btn-print" style="background:#16a34a;">Download PDF Cepat</button>
      <?php endif; ?>
      <button type="button" class="btn-print" onclick="window.print()">Cetak / Simpan PDF</button>
    </div>
  </div>

  <?php if (empty($rows)): ?>
    <div class="empty-msg">
      <p style="margin:0 0 12px 0;">Tidak ada data peserta untuk dicetak.</p>
      <a href="<?= site_url('peserta/id_card') ?>">Kembali ke halaman ID Card</a>
    </div>
  <?php else: ?>
    <?php
      $renderCard = function($r) use ($tplImage, $layout, $mmPerPreviewPx, $findPhoto) {
        $lombaRow = kategori_lomba_label(isset($r->kategori_lomba) ? $r->kategori_lomba : '', $r->kategori_jenis);
        $detailParts = array_filter(array(
            $lombaRow,
            trim((string)$r->kategori_jenjang),
            trim((string)$r->kategori_nama),
            trim((string)$r->gender),
        ), function($v) { return $v !== ''; });
        $values = array(
            'nama'      => $r->nama ?: '-',
            'kontingen' => $r->kontingen_nama ?: '-',
            'detail'    => !empty($detailParts) ? implode(' • ', $detailParts) : '-',
        );
    ?>
        <div class="idcard-item">
          <?php if ($tplImage !== ''): ?>
            <img src="<?= base_url($tplImage) ?>" alt="ID Card" class="idcard-bg">
          <?php endif; ?>

          <?php
            $photoCfg = isset($layout['photo']) ? $layout['photo'] : null;
            $matchedPhoto = $findPhoto($r->nama);
            if ($photoCfg && !empty($photoCfg['visible']) && $matchedPhoto !== ''):
              $pRadiusMm = round((float)$photoCfg['radius'] * $mmPerPreviewPx, 2);
          ?>
            <div style="
              position: absolute;
              left: <?= (float)$photoCfg['x'] ?>%;
              top: <?= (float)$photoCfg['y'] ?>%;
              width: <?= (float)$photoCfg['width'] ?>%;
              height: <?= (float)$photoCfg['height'] ?>%;
              transform: translate(-50%, -50%);
              border-radius: <?= $pRadiusMm ?>mm;
              overflow: hidden;
              z-index: 3;
            ">
              <img src="<?= base_url($matchedPhoto) ?>" alt="" style="width:100%;height:100%;object-fit:cover;display:block;">
            </div>
          <?php endif; ?>

          <?php foreach ($layout['fields'] as $fKey => $cfg):
            if (empty($cfg['visible'])) continue;
            $align = $cfg['align'];
            $tx = ($align === 'center') ? 'translate(-50%, -50%)' : (($align === 'right') ? 'translate(-100%, -50%)' : 'translate(0, -50%)');
            $fontMm = round((float)$cfg['size'] * $mmPerPreviewPx, 2);
            $isSingle = !isset($cfg['single_line']) || !empty($cfg['single_line']);
          ?>
            <div class="idcard-text" data-autofit="<?= $isSingle ? '1' : '0' ?>" style="
              left: <?= (float)$cfg['x'] ?>%;
              top: <?= (float)$cfg['y'] ?>%;
              width: <?= (float)$cfg['max_width'] ?>%;
              max-width: <?= (float)$cfg['max_width'] ?>%;
              white-space: <?= $isSingle ? 'nowrap' : 'normal' ?>;
              overflow: <?= $isSingle ? 'hidden' : 'visible' ?>;
              font-size: <?= $fontMm ?>mm;
              color: <?= e($cfg['color']) ?>;
              font-weight: <?= !empty($cfg['bold']) ? '700' : '400' ?>;
              text-transform: <?= !empty($cfg['uppercase']) ? 'uppercase' : 'none' ?>;
              text-align: <?= e($align) ?>;
              transform: <?= $tx ?>;
              z-index: 4;
            "><?= e($values[$fKey]) ?></div>
          <?php endforeach; ?>

          <?php if (!empty($layout['custom_texts'])): foreach ($layout['custom_texts'] as $ct):
            if (empty($ct['visible']) || trim((string)$ct['text']) === '') continue;
            $cAlign = $ct['align'];
            $cTx = ($cAlign === 'center') ? 'translate(-50%, -50%)' : (($cAlign === 'right') ? 'translate(-100%, -50%)' : 'translate(0, -50%)');
            $cFontMm = round((float)$ct['size'] * $mmPerPreviewPx, 2);
            $cSingle = !isset($ct['single_line']) || !empty($ct['single_line']);
          ?>
            <div class="idcard-text" data-autofit="<?= $cSingle ? '1' : '0' ?>" style="
              left: <?= (float)$ct['x'] ?>%;
              top: <?= (float)$ct['y'] ?>%;
              width: <?= (float)$ct['max_width'] ?>%;
              max-width: <?= (float)$ct['max_width'] ?>%;
              white-space: <?= $cSingle ? 'nowrap' : 'normal' ?>;
              overflow: <?= $cSingle ? 'hidden' : 'visible' ?>;
              font-size: <?= $cFontMm ?>mm;
              color: <?= e($ct['color']) ?>;
              font-weight: <?= !empty($ct['bold']) ? '700' : '400' ?>;
              text-transform: <?= !empty($ct['uppercase']) ? 'uppercase' : 'none' ?>;
              text-align: <?= e($cAlign) ?>;
              transform: <?= $cTx ?>;
            "><?= e($ct['text']) ?></div>
          <?php endforeach; endif; ?>
        </div>
    <?php
      };
    ?>

    <?php if ($groupKon): ?>
      <?php
        $groups = array();
        foreach ($rows as $r) {
            $kName = trim((string)$r->kontingen_nama) !== '' ? trim((string)$r->kontingen_nama) : 'Tanpa Kontingen';
            if (!isset($groups[$kName])) $groups[$kName] = array();
            $groups[$kName][] = $r;
        }
        $gIdx = 0;
        foreach ($groups as $kName => $gRows):
          $gIdx++;
      ?>
        <div class="kontingen-group <?= ($breakKon && $gIdx > 1) ? 'has-page-break' : '' ?>">
          <div class="kontingen-group-header">
            <span>KONTINGEN: <?= e(strtoupper($kName)) ?></span>
            <span><?= count($gRows) ?> ID Card</span>
          </div>
          <div class="cards-sheet">
            <?php foreach ($gRows as $r) { $renderCard($r); } ?>
          </div>
        </div>
      <?php endforeach; ?>
    <?php else: ?>
      <div class="cards-sheet">
        <?php foreach ($rows as $r) { $renderCard($r); } ?>
      </div>
    <?php endif; ?>
  <?php endif; ?>

  <script>
    function fitAllIdCardTexts() {
      document.querySelectorAll('.idcard-text[data-autofit="1"]').forEach(function(el) {
        var cs = window.getComputedStyle(el);
        var px = parseFloat(cs.fontSize) || 12;
        while (el.scrollWidth > el.clientWidth && px > 5) {
          px -= 0.5;
          el.style.fontSize = px + 'px';
        }
      });
    }
    window.addEventListener('DOMContentLoaded', fitAllIdCardTexts);
    window.addEventListener('beforeprint', fitAllIdCardTexts);

    <?php if (!empty($rows)):
      $pdfCards = array();
      foreach ($rows as $r) {
          $lombaRow = kategori_lomba_label(isset($r->kategori_lomba) ? $r->kategori_lomba : '', $r->kategori_jenis);
          $detailParts = array_filter(array(
              $lombaRow,
              trim((string)$r->kategori_jenjang),
              trim((string)$r->kategori_nama),
              trim((string)$r->gender),
          ), function($v) { return $v !== ''; });
          $matchedPhoto = $findPhoto($r->nama);
          $pdfCards[] = array(
              'nama'      => $r->nama ?: '-',
              'kontingen' => $r->kontingen_nama ?: '-',
              'detail'    => !empty($detailParts) ? implode(' • ', $detailParts) : '-',
              'photo_url' => $matchedPhoto !== '' ? base_url($matchedPhoto) : '',
          );
      }
    ?>
    (function() {
      var btn = document.getElementById('btnFastPdf');
      if (!btn) return;

      var cardsData = <?= json_encode($pdfCards) ?>;
      var layoutCfg = <?= json_encode($layout) ?>;
      var tplUrl = <?= json_encode($tplImage !== '' ? base_url($tplImage) : '') ?>;
      var paperOpt = <?= json_encode($paperOpt) ?>;
      var gapMm = <?= json_encode($gapMm) ?>;
      var groupKon = <?= json_encode($groupKon) ?>;
      var breakKon = <?= json_encode($breakKon) ?>;

      function loadImg(url) {
        return new Promise(function(resolve) {
          if (!url) { resolve(null); return; }
          var img = new Image();
          img.onload = function() { resolve(img); };
          img.onerror = function() { resolve(null); };
          img.src = url;
        });
      }

      function drawCover(ctx, img, x, y, w, h) {
        var ir = img.width / img.height;
        var br = w / h;
        var sx, sy, sw, sh;
        if (ir > br) {
          sh = img.height;
          sw = sh * br;
          sx = (img.width - sw) / 2;
          sy = 0;
        } else {
          sw = img.width;
          sh = sw / br;
          sx = 0;
          sy = (img.height - sh) / 2;
        }
        ctx.drawImage(img, sx, sy, sw, sh, x, y, w, h);
      }

      function drawRoundRect(ctx, x, y, w, h, r) {
        var rad = Math.min(r, w / 2, h / 2);
        ctx.beginPath();
        ctx.moveTo(x + rad, y);
        ctx.arcTo(x + w, y, x + w, y + h, rad);
        ctx.arcTo(x + w, y + h, x, y + h, rad);
        ctx.arcTo(x, y + h, x, y, rad);
        ctx.arcTo(x, y, x + w, y, rad);
        ctx.closePath();
      }

      function drawTextCfg(ctx, text, cfg, cardX, cardY, cardW, cardH, pxPerMm, mmPerPreviewPx) {
        if (!cfg || !cfg.visible) return;
        var str = (text || '') + '';
        if (cfg.uppercase) str = str.toUpperCase();
        var fontPx = (parseFloat(cfg.size) || 12) * mmPerPreviewPx * pxPerMm;
        var weight = cfg.bold ? '700 ' : '400 ';
        var maxW = ((parseFloat(cfg.max_width) || 85) / 100) * cardW;
        var isSingle = (cfg.single_line !== false);

        ctx.save();
        ctx.fillStyle = cfg.color || '#111827';
        ctx.textAlign = cfg.align || 'center';
        ctx.textBaseline = 'middle';

        if (isSingle) {
          var minPx = 5 * mmPerPreviewPx * pxPerMm;
          ctx.font = weight + fontPx + 'px "Segoe UI", Arial, sans-serif';
          while (ctx.measureText(str).width > maxW && fontPx > minPx) {
            fontPx -= 0.5;
            ctx.font = weight + fontPx + 'px "Segoe UI", Arial, sans-serif';
          }
        } else {
          ctx.font = weight + fontPx + 'px "Segoe UI", Arial, sans-serif';
        }

        var tx = cardX + ((parseFloat(cfg.x) || 50) / 100) * cardW;
        var ty = cardY + ((parseFloat(cfg.y) || 50) / 100) * cardH;
        ctx.fillText(str, tx, ty, maxW);
        ctx.restore();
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
        // 1: Catalog, 2: Pages, then per page: 3 objs (Page, Contents, Image)
        var kids = [];
        for (var i = 0; i < totalPages; i++) {
          kids.push((3 + i * 3) + ' 0 R');
        }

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
          var offStr = String(offsets[o]).padStart(10, '0');
          pushStr(offStr + ' 00000 n \n');
        }
        pushStr('trailer\n<< /Size ' + objCount + ' /Root 1 0 R >>\nstartxref\n' + xrefPos + '\n%%EOF');

        return new Blob(chunks, { type: 'application/pdf' });
      }

      function dataUrlToUint8(dataUrl) {
        var bin = atob(dataUrl.split(',')[1]);
        var arr = new Uint8Array(bin.length);
        for (var i = 0; i < bin.length; i++) arr[i] = bin.charCodeAt(i);
        return arr;
      }

      btn.addEventListener('click', async function() {
        btn.disabled = true;
        var origText = btn.textContent;
        btn.textContent = 'Menyiapkan gambar...';

        try {
          var pageWmm = 210, pageHmm = 297;
          if (paperOpt === 'a4_landscape') { pageWmm = 297; pageHmm = 210; }
          else if (paperOpt === 'f4_portrait') { pageWmm = 215; pageHmm = 330; }

          var dpiEl = document.getElementById('pdfDpiSelect');
          var dpi = dpiEl ? (parseInt(dpiEl.value, 10) || 300) : 300;
          var pxPerMm = dpi / 25.4;
          var ptPerMm = 72 / 25.4;
          var marginMm = 8;
          var cardWmm = parseFloat(layoutCfg.card_width_mm) || 85;
          var cardHmm = parseFloat(layoutCfg.card_height_mm) || 110;
          var mmPerPreviewPx = cardWmm / 380.0;

          var pagePxW = Math.round(pageWmm * pxPerMm);
          var pagePxH = Math.round(pageHmm * pxPerMm);
          var cardPxW = cardWmm * pxPerMm;
          var cardPxH = cardHmm * pxPerMm;
          var gapPx = gapMm * pxPerMm;
          var marginPx = marginMm * pxPerMm;

          // Preload master template & unique photos
          var tplImg = await loadImg(tplUrl);
          var uniqueUrls = [];
          cardsData.forEach(function(c) {
            if (c.photo_url && uniqueUrls.indexOf(c.photo_url) === -1) uniqueUrls.push(c.photo_url);
          });
          var photoCache = {};
          for (var u = 0; u < uniqueUrls.length; u++) {
            if (u % 10 === 0) btn.textContent = 'Memuat foto (' + u + '/' + uniqueUrls.length + ')...';
            photoCache[uniqueUrls[u]] = await loadImg(uniqueUrls[u]);
          }

          var canvas = document.createElement('canvas');
          canvas.width = pagePxW;
          canvas.height = pagePxH;
          var ctx = canvas.getContext('2d');
          ctx.imageSmoothingEnabled = true;
          ctx.imageSmoothingQuality = 'high';

          var pages = [];
          function startNewPage() {
            ctx.fillStyle = '#ffffff';
            ctx.fillRect(0, 0, pagePxW, pagePxH);
          }
          function commitPage() {
            var dataUrl = canvas.toDataURL('image/jpeg', 0.95);
            pages.push({
              wPt: pageWmm * ptPerMm,
              hPt: pageHmm * ptPerMm,
              pxW: pagePxW,
              pxH: pagePxH,
              jpegBytes: dataUrlToUint8(dataUrl)
            });
          }

          // Group if needed
          var batches = [];
          if (groupKon) {
            var map = {};
            cardsData.forEach(function(c) {
              var k = (c.kontingen || 'Tanpa Kontingen').toUpperCase();
              if (!map[k]) { map[k] = []; batches.push({ title: k, items: map[k] }); }
              map[k].push(c);
            });
          } else {
            batches.push({ title: '', items: cardsData });
          }

          startNewPage();
          var curX = marginPx;
          var curY = marginPx;
          var hasContentOnPage = false;

          for (var b = 0; b < batches.length; b++) {
            var batch = batches[b];
            if (groupKon && breakKon && b > 0 && hasContentOnPage) {
              commitPage();
              startNewPage();
              curX = marginPx;
              curY = marginPx;
              hasContentOnPage = false;
            }
            if (groupKon && batch.title) {
              var hdrH = 8 * pxPerMm;
              if (curY + hdrH + cardPxH > pagePxH - marginPx && hasContentOnPage) {
                commitPage();
                startNewPage();
                curX = marginPx;
                curY = marginPx;
              }
              ctx.fillStyle = '#f8fafc';
              ctx.fillRect(marginPx, curY, pagePxW - marginPx * 2, hdrH);
              ctx.fillStyle = '#dc2626';
              ctx.fillRect(marginPx, curY, 1.5 * pxPerMm, hdrH);
              ctx.fillStyle = '#0f172a';
              ctx.font = '700 ' + (3.6 * pxPerMm) + 'px "Segoe UI", Arial, sans-serif';
              ctx.textAlign = 'left';
              ctx.textBaseline = 'middle';
              ctx.fillText('KONTINGEN: ' + batch.title + ' (' + batch.items.length + ' ID Card)', marginPx + 4 * pxPerMm, curY + hdrH / 2);
              curY += hdrH + 3 * pxPerMm;
              curX = marginPx;
              hasContentOnPage = true;
            }

            for (var i = 0; i < batch.items.length; i++) {
              if (i % 5 === 0) {
                btn.textContent = 'Membuat PDF (' + (i + 1) + '/' + batch.items.length + ')...';
                await new Promise(function(r) { setTimeout(r, 0); });
              }
              if (curX + cardPxW > pagePxW - marginPx + 1) {
                curX = marginPx;
                curY += cardPxH + gapPx;
              }
              if (curY + cardPxH > pagePxH - marginPx + 1) {
                commitPage();
                startNewPage();
                curX = marginPx;
                curY = marginPx;
              }

              var item = batch.items[i];
              hasContentOnPage = true;

              ctx.save();
              ctx.beginPath();
              ctx.rect(curX, curY, cardPxW, cardPxH);
              ctx.clip();

              ctx.fillStyle = '#ffffff';
              ctx.fillRect(curX, curY, cardPxW, cardPxH);

              if (tplImg) {
                drawCover(ctx, tplImg, curX, curY, cardPxW, cardPxH);
              }

              // Tulisan custom digambar di belakang foto
              if (Array.isArray(layoutCfg.custom_texts)) {
                layoutCfg.custom_texts.forEach(function(ct) {
                  drawTextCfg(ctx, ct.text, ct, curX, curY, cardPxW, cardPxH, pxPerMm, mmPerPreviewPx);
                });
              }

              var pCfg = layoutCfg.photo;
              var pImg = item.photo_url ? photoCache[item.photo_url] : null;
              if (pCfg && pCfg.visible && pImg) {
                var pw = (parseFloat(pCfg.width) / 100) * cardPxW;
                var ph = (parseFloat(pCfg.height) / 100) * cardPxH;
                var px = curX + (parseFloat(pCfg.x) / 100) * cardPxW - pw / 2;
                var py = curY + (parseFloat(pCfg.y) / 100) * cardPxH - ph / 2;
                var pr = (parseFloat(pCfg.radius) || 0) * mmPerPreviewPx * pxPerMm;
                ctx.save();
                drawRoundRect(ctx, px, py, pw, ph, pr);
                ctx.clip();
                drawCover(ctx, pImg, px, py, pw, ph);
                ctx.restore();
              }

              if (layoutCfg.fields) {
                drawTextCfg(ctx, item.nama, layoutCfg.fields.nama, curX, curY, cardPxW, cardPxH, pxPerMm, mmPerPreviewPx);
                drawTextCfg(ctx, item.kontingen, layoutCfg.fields.kontingen, curX, curY, cardPxW, cardPxH, pxPerMm, mmPerPreviewPx);
                drawTextCfg(ctx, item.detail, layoutCfg.fields.detail, curX, curY, cardPxW, cardPxH, pxPerMm, mmPerPreviewPx);
              }

              ctx.strokeStyle = '#cbd5e1';
              ctx.lineWidth = 0.25 * pxPerMm;
              ctx.strokeRect(curX, curY, cardPxW, cardPxH);
              ctx.restore();

              curX += cardPxW + gapPx;
            }
            if (batch.items.length > 0) {
              curX = marginPx;
              curY += cardPxH + gapPx;
            }
          }

          if (hasContentOnPage) {
            commitPage();
          }

          btn.textContent = 'Mengunduh PDF...';
          var blob = buildPdfBlob(pages);
          var url = URL.createObjectURL(blob);
          var a = document.createElement('a');
          a.href = url;
          a.download = 'ID_Card_Peserta.pdf';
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
    <?php endif; ?>
  </script>
</body>
</html>
