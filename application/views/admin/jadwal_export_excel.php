<?php
$xmlEsc = function($str) {
    $s = str_replace(array("\r\n", "\r"), "\n", (string)$str);
    return htmlspecialchars($s, ENT_XML1 | ENT_QUOTES, 'UTF-8');
};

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
$eventNama   = event_nama_text($active_turnamen);
$eventTempat = !empty($active_turnamen->tempat) ? strtoupper($active_turnamen->tempat) : '';
$eventSub    = trim($eventTempat . ($eventTempat && $tglRange ? ' ' : '') . $tglRange);
$kopEyebrow  = 'JADWAL PERTANDINGAN';
$sheets      = !empty($excel_sheets) ? $excel_sheets : array(array('name' => 'JADWAL', 'type' => 'empty', 'arena_label' => '', 'blocks' => array(), 'rows' => array(), 'feeder_no_map' => array()));

echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
echo '<?mso-application progid="Excel.Sheet"?>' . "\n";
?>
<Workbook xmlns="urn:schemas-microsoft-com:office:spreadsheet"
 xmlns:o="urn:schemas-microsoft-com:office:office"
 xmlns:x="urn:schemas-microsoft-com:office:excel"
 xmlns:ss="urn:schemas-microsoft-com:office:spreadsheet"
 xmlns:html="http://www.w3.org/TR/REC-html40">
 <Styles>
  <Style ss:ID="Default" ss:Name="Normal">
   <Alignment ss:Vertical="Center"/>
   <Font ss:FontName="Arial Narrow" ss:Size="10"/>
  </Style>
  <Style ss:ID="sKopEye">
   <Alignment ss:Horizontal="Center" ss:Vertical="Center"/>
   <Font ss:FontName="Arial Narrow" ss:Size="10" ss:Bold="1" ss:Color="#B91C1C"/>
  </Style>
  <Style ss:ID="sKopTitle">
   <Alignment ss:Horizontal="Center" ss:Vertical="Center"/>
   <Font ss:FontName="Arial Narrow" ss:Size="14" ss:Bold="1" ss:Color="#0F172A"/>
  </Style>
  <Style ss:ID="sKopMeta">
   <Alignment ss:Horizontal="Center" ss:Vertical="Center"/>
   <Font ss:FontName="Arial Narrow" ss:Size="10" ss:Bold="1" ss:Color="#334155"/>
  </Style>
  <Style ss:ID="sKopArena">
   <Alignment ss:Horizontal="Center" ss:Vertical="Center"/>
   <Font ss:FontName="Arial Narrow" ss:Size="11" ss:Bold="1" ss:Color="#FFFFFF"/>
   <Interior ss:Color="#0F172A" ss:Pattern="Solid"/>
  </Style>
  <Style ss:ID="sPoolTitle">
   <Alignment ss:Horizontal="Center" ss:Vertical="Center"/>
   <Font ss:FontName="Arial Narrow" ss:Size="10.5" ss:Bold="1" ss:Color="#000000"/>
  </Style>
  <Style ss:ID="sThPool">
   <Alignment ss:Horizontal="Center" ss:Vertical="Center" ss:WrapText="1"/>
   <Borders>
    <Border ss:Position="Bottom" ss:LineStyle="Continuous" ss:Weight="1"/>
    <Border ss:Position="Left" ss:LineStyle="Continuous" ss:Weight="1"/>
    <Border ss:Position="Right" ss:LineStyle="Continuous" ss:Weight="1"/>
    <Border ss:Position="Top" ss:LineStyle="Continuous" ss:Weight="1"/>
   </Borders>
   <Font ss:FontName="Arial Narrow" ss:Size="10" ss:Bold="1" ss:Color="#000000"/>
   <Interior ss:Color="#B4C6E7" ss:Pattern="Solid"/>
  </Style>
  <Style ss:ID="sTdPool">
   <Alignment ss:Horizontal="Center" ss:Vertical="Center" ss:WrapText="1"/>
   <Borders>
    <Border ss:Position="Bottom" ss:LineStyle="Continuous" ss:Weight="1"/>
    <Border ss:Position="Left" ss:LineStyle="Continuous" ss:Weight="1"/>
    <Border ss:Position="Right" ss:LineStyle="Continuous" ss:Weight="1"/>
    <Border ss:Position="Top" ss:LineStyle="Continuous" ss:Weight="1"/>
   </Borders>
   <Font ss:FontName="Arial Narrow" ss:Size="10" ss:Bold="1" ss:Color="#000000"/>
  </Style>
  <Style ss:ID="sThStd">
   <Alignment ss:Horizontal="Center" ss:Vertical="Center" ss:WrapText="1"/>
   <Borders>
    <Border ss:Position="Bottom" ss:LineStyle="Continuous" ss:Weight="1"/>
    <Border ss:Position="Left" ss:LineStyle="Continuous" ss:Weight="1"/>
    <Border ss:Position="Right" ss:LineStyle="Continuous" ss:Weight="1"/>
    <Border ss:Position="Top" ss:LineStyle="Continuous" ss:Weight="1"/>
   </Borders>
   <Font ss:FontName="Arial Narrow" ss:Size="10" ss:Bold="1" ss:Color="#000000"/>
   <Interior ss:Color="#FFFFFF" ss:Pattern="Solid"/>
  </Style>
  <Style ss:ID="sThBiru">
   <Alignment ss:Horizontal="Center" ss:Vertical="Center" ss:WrapText="1"/>
   <Borders>
    <Border ss:Position="Bottom" ss:LineStyle="Continuous" ss:Weight="1"/>
    <Border ss:Position="Left" ss:LineStyle="Continuous" ss:Weight="1"/>
    <Border ss:Position="Right" ss:LineStyle="Continuous" ss:Weight="1"/>
    <Border ss:Position="Top" ss:LineStyle="Continuous" ss:Weight="1"/>
   </Borders>
   <Font ss:FontName="Arial Narrow" ss:Size="10" ss:Bold="1" ss:Color="#000000"/>
   <Interior ss:Color="#0070C0" ss:Pattern="Solid"/>
  </Style>
  <Style ss:ID="sThMerah">
   <Alignment ss:Horizontal="Center" ss:Vertical="Center" ss:WrapText="1"/>
   <Borders>
    <Border ss:Position="Bottom" ss:LineStyle="Continuous" ss:Weight="1"/>
    <Border ss:Position="Left" ss:LineStyle="Continuous" ss:Weight="1"/>
    <Border ss:Position="Right" ss:LineStyle="Continuous" ss:Weight="1"/>
    <Border ss:Position="Top" ss:LineStyle="Continuous" ss:Weight="1"/>
   </Borders>
   <Font ss:FontName="Arial Narrow" ss:Size="10" ss:Bold="1" ss:Color="#000000"/>
   <Interior ss:Color="#FF0000" ss:Pattern="Solid"/>
  </Style>
  <Style ss:ID="sThNilaiBiru">
   <Alignment ss:Horizontal="Center" ss:Vertical="Center" ss:WrapText="1"/>
   <Borders>
    <Border ss:Position="Bottom" ss:LineStyle="Continuous" ss:Weight="1"/>
    <Border ss:Position="Left" ss:LineStyle="Continuous" ss:Weight="1"/>
    <Border ss:Position="Right" ss:LineStyle="Continuous" ss:Weight="1"/>
    <Border ss:Position="Top" ss:LineStyle="Continuous" ss:Weight="1"/>
   </Borders>
   <Font ss:FontName="Arial Narrow" ss:Size="10" ss:Bold="1" ss:Color="#000000"/>
   <Interior ss:Color="#6FA8DC" ss:Pattern="Solid"/>
  </Style>
  <Style ss:ID="sThNilaiMerah">
   <Alignment ss:Horizontal="Center" ss:Vertical="Center" ss:WrapText="1"/>
   <Borders>
    <Border ss:Position="Bottom" ss:LineStyle="Continuous" ss:Weight="1"/>
    <Border ss:Position="Left" ss:LineStyle="Continuous" ss:Weight="1"/>
    <Border ss:Position="Right" ss:LineStyle="Continuous" ss:Weight="1"/>
    <Border ss:Position="Top" ss:LineStyle="Continuous" ss:Weight="1"/>
   </Borders>
   <Font ss:FontName="Arial Narrow" ss:Size="10" ss:Bold="1" ss:Color="#000000"/>
   <Interior ss:Color="#E06666" ss:Pattern="Solid"/>
  </Style>
  <Style ss:ID="sTdTop">
   <Alignment ss:Horizontal="Center" ss:Vertical="Center" ss:WrapText="1"/>
   <Borders>
    <Border ss:Position="Left" ss:LineStyle="Continuous" ss:Weight="1"/>
    <Border ss:Position="Right" ss:LineStyle="Continuous" ss:Weight="1"/>
    <Border ss:Position="Top" ss:LineStyle="Continuous" ss:Weight="1"/>
    <Border ss:Position="Bottom" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#D0D7DE"/>
   </Borders>
   <Font ss:FontName="Arial Narrow" ss:Size="10" ss:Color="#000000"/>
  </Style>
  <Style ss:ID="sTdTopBold">
   <Alignment ss:Horizontal="Center" ss:Vertical="Center" ss:WrapText="1"/>
   <Borders>
    <Border ss:Position="Left" ss:LineStyle="Continuous" ss:Weight="1"/>
    <Border ss:Position="Right" ss:LineStyle="Continuous" ss:Weight="1"/>
    <Border ss:Position="Top" ss:LineStyle="Continuous" ss:Weight="1"/>
    <Border ss:Position="Bottom" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#D0D7DE"/>
   </Borders>
   <Font ss:FontName="Arial Narrow" ss:Size="10" ss:Bold="1" ss:Color="#000000"/>
  </Style>
  <Style ss:ID="sTdTopKat">
   <Alignment ss:Horizontal="Center" ss:Vertical="Center" ss:WrapText="1"/>
   <Borders>
    <Border ss:Position="Left" ss:LineStyle="Continuous" ss:Weight="1"/>
    <Border ss:Position="Right" ss:LineStyle="Continuous" ss:Weight="1"/>
    <Border ss:Position="Top" ss:LineStyle="Continuous" ss:Weight="1"/>
    <Border ss:Position="Bottom" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#D0D7DE"/>
   </Borders>
   <Font ss:FontName="Arial Narrow" ss:Size="10" ss:Color="#000000"/>
  </Style>
  <Style ss:ID="sTdBot">
   <Alignment ss:Horizontal="Center" ss:Vertical="Center" ss:WrapText="1"/>
   <Borders>
    <Border ss:Position="Left" ss:LineStyle="Continuous" ss:Weight="1"/>
    <Border ss:Position="Right" ss:LineStyle="Continuous" ss:Weight="1"/>
    <Border ss:Position="Top" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#D0D7DE"/>
    <Border ss:Position="Bottom" ss:LineStyle="Continuous" ss:Weight="1"/>
   </Borders>
   <Font ss:FontName="Arial Narrow" ss:Size="9.5" ss:Bold="1" ss:Color="#000000"/>
  </Style>
  <Style ss:ID="sTdBotKat">
   <Alignment ss:Horizontal="Center" ss:Vertical="Center" ss:WrapText="1"/>
   <Borders>
    <Border ss:Position="Left" ss:LineStyle="Continuous" ss:Weight="1"/>
    <Border ss:Position="Right" ss:LineStyle="Continuous" ss:Weight="1"/>
    <Border ss:Position="Top" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#D0D7DE"/>
    <Border ss:Position="Bottom" ss:LineStyle="Continuous" ss:Weight="1"/>
   </Borders>
   <Font ss:FontName="Arial Narrow" ss:Size="10" ss:Bold="1" ss:Color="#000000"/>
  </Style>
 </Styles>
<?php foreach ($sheets as $sh):
  $isTanding = ($sh['type'] === 'tanding');
  $mergeKop  = $isTanding ? 6 : 5;
?>
 <Worksheet ss:Name="<?= $xmlEsc($sh['name']) ?>">
  <Table>
   <?php if ($isTanding): ?>
    <Column ss:Width="48"/>
    <Column ss:Width="76"/>
    <Column ss:Width="195"/>
    <Column ss:Width="165"/>
    <Column ss:Width="195"/>
    <Column ss:Width="48"/>
    <Column ss:Width="48"/>
   <?php else: ?>
    <Column ss:Width="52"/>
    <Column ss:Width="230"/>
    <Column ss:Width="215"/>
    <Column ss:Width="68"/>
    <Column ss:Width="68"/>
    <Column ss:Width="62"/>
   <?php endif; ?>

   <Row ss:Height="18">
    <Cell ss:MergeAcross="<?= $mergeKop ?>" ss:StyleID="sKopEye"><Data ss:Type="String"><?= $xmlEsc($kopEyebrow) ?></Data></Cell>
   </Row>
   <Row ss:Height="24">
    <Cell ss:MergeAcross="<?= $mergeKop ?>" ss:StyleID="sKopTitle"><Data ss:Type="String"><?= $xmlEsc($eventNama) ?></Data></Cell>
   </Row>
   <?php if ($eventSub !== ''): ?>
    <Row ss:Height="18">
     <Cell ss:MergeAcross="<?= $mergeKop ?>" ss:StyleID="sKopMeta"><Data ss:Type="String"><?= $xmlEsc($eventSub) ?></Data></Cell>
    </Row>
   <?php endif; ?>
   <?php if (!empty($sh['arena_label'])): ?>
    <Row ss:Height="20">
     <Cell ss:MergeAcross="<?= $mergeKop ?>" ss:StyleID="sKopArena"><Data ss:Type="String"><?= $xmlEsc($sh['arena_label']) ?></Data></Cell>
    </Row>
   <?php endif; ?>
   <Row ss:Height="10"/>

   <?php if ($sh['type'] === 'jurus'): ?>
    <?php foreach ($sh['blocks'] as $blk): ?>
     <Row ss:Height="23">
      <Cell ss:MergeAcross="5" ss:StyleID="sPoolTitle"><Data ss:Type="String"><?= $xmlEsc($blk['title']) ?></Data></Cell>
     </Row>
     <Row ss:Height="23">
      <Cell ss:StyleID="sThPool"><Data ss:Type="String">PARTAI</Data></Cell>
      <Cell ss:StyleID="sThPool"><Data ss:Type="String">NAMA</Data></Cell>
      <Cell ss:StyleID="sThPool"><Data ss:Type="String">KONTINGEN</Data></Cell>
      <Cell ss:StyleID="sThPool"><Data ss:Type="String">WAKTU</Data></Cell>
      <Cell ss:StyleID="sThPool"><Data ss:Type="String">NILAI</Data></Cell>
      <Cell ss:StyleID="sThPool"><Data ss:Type="String">KET</Data></Cell>
     </Row>
     <?php foreach ($blk['items'] as $row):
       $rawLabel = trim((string)$row->sudut_biru_label);
       $namaAtlet = $rawLabel;
       $kontingen = !empty($row->biru_kontingen_nama) ? trim((string)$row->biru_kontingen_nama) : '';
       $stripped = FALSE;
       foreach (array($row->biru_kontingen_singkatan, $row->biru_kontingen_nama) as $kCand) {
           $kCand = trim((string)$kCand);
           if ($kCand !== '' && substr($rawLabel, -strlen(' (' . $kCand . ')')) === ' (' . $kCand . ')') {
               $namaAtlet = trim(substr($rawLabel, 0, -strlen(' (' . $kCand . ')')));
               $stripped = TRUE;
               break;
           }
       }
       if (!$stripped && preg_match('/^(.*)\s+\(([^()]+)\)$/', $rawLabel, $m)) {
           $namaAtlet = trim($m[1]);
           if ($kontingen === '') $kontingen = trim($m[2]);
       }
       $members = array_values(array_filter(array_map('trim', explode(' / ', $namaAtlet)), function($v){ return $v !== ''; }));
       if (empty($members)) $members = array($namaAtlet);
       $mCount = count($members);
       $mergeDown = ($mCount > 1) ? (' ss:MergeDown="' . ($mCount - 1) . '"') : '';
     ?>
      <?php foreach ($members as $mIdx => $mName): ?>
       <Row ss:Height="23">
        <?php if ($mIdx === 0): ?>
         <Cell<?= $mergeDown ?> ss:StyleID="sTdPool"><Data ss:Type="Number"><?= (int)$row->_exp_no ?></Data></Cell>
         <Cell ss:StyleID="sTdPool"><Data ss:Type="String"><?= $xmlEsc(strtoupper($mName)) ?></Data></Cell>
         <Cell<?= $mergeDown ?> ss:StyleID="sTdPool"><Data ss:Type="String"><?= $xmlEsc(strtoupper($kontingen)) ?></Data></Cell>
         <Cell<?= $mergeDown ?> ss:StyleID="sTdPool"><Data ss:Type="String"></Data></Cell>
         <Cell<?= $mergeDown ?> ss:StyleID="sTdPool"><Data ss:Type="String"></Data></Cell>
         <Cell<?= $mergeDown ?> ss:StyleID="sTdPool"><Data ss:Type="String"></Data></Cell>
        <?php else: ?>
         <Cell ss:Index="2" ss:StyleID="sTdPool"><Data ss:Type="String"><?= $xmlEsc(strtoupper($mName)) ?></Data></Cell>
        <?php endif; ?>
       </Row>
      <?php endforeach; ?>
     <?php endforeach; ?>
     <Row ss:Height="12"/>
    <?php endforeach; ?>

   <?php elseif ($sh['type'] === 'tanding'): ?>
    <Row ss:Height="23">
     <Cell ss:StyleID="sThStd"><Data ss:Type="String">PARTAI</Data></Cell>
     <Cell ss:StyleID="sThStd"><Data ss:Type="String">BABAK</Data></Cell>
     <Cell ss:StyleID="sThBiru"><Data ss:Type="String">BIRU</Data></Cell>
     <Cell ss:StyleID="sThStd"><Data ss:Type="String">KATEGORI / KELAS</Data></Cell>
     <Cell ss:StyleID="sThMerah"><Data ss:Type="String">MERAH</Data></Cell>
     <Cell ss:StyleID="sThNilaiBiru"><Data ss:Type="String">NILAI</Data></Cell>
     <Cell ss:StyleID="sThNilaiMerah"><Data ss:Type="String">NILAI</Data></Cell>
    </Row>
    <?php
      $shFeederMap = isset($sh['feeder_no_map']) ? $sh['feeder_no_map'] : array();
      foreach ($sh['rows'] as $row):
        $babakClean = preg_replace('/\s+Pool\s+\d+$/i', '', trim((string)$row->babak));
        $babakUpper = strtoupper($babakClean);
        if (strpos($babakUpper, 'PERTIGAPULUHDUA') !== FALSE) $babakDisplay = '1/32 Final';
        elseif (strpos($babakUpper, 'PERENAMBELAS') !== FALSE) $babakDisplay = '1/16 Final';
        elseif (strpos($babakUpper, 'PERDELAPAN') !== FALSE) $babakDisplay = '1/8 Final';
        elseif (strpos($babakUpper, 'PEREMPAT') !== FALSE) $babakDisplay = '1/4 Final';
        elseif (strpos($babakUpper, 'SEMI FINAL') !== FALSE) $babakDisplay = 'Semi Final';
        elseif ($babakUpper === 'FINAL') $babakDisplay = 'Final';
        else $babakDisplay = ucwords(strtolower($babakClean));

        $parseCorner = function($side, $pid, $rawLabel, $kontDb) use ($row, $shFeederMap) {
            $raw = trim((string)$rawLabel);
            if (empty($pid) && stripos($raw, 'Pemenang') !== FALSE) {
                $prevOrder = max(1, (int)$row->babak_order) - 1;
                $bpos = (int)$row->bracket_pos;
                $fPos = ($side === 'biru') ? ($bpos * 2 - 1) : ($bpos * 2);
                $fKey = (int)$row->kategori_id . '_' . max(1, (int)$row->pool_no) . '_' . $prevOrder . '_' . $fPos;
                if ($prevOrder >= 1 && $bpos > 0 && isset($shFeederMap[$fKey])) {
                    return array('top' => 'PEMENANG PARTAI', 'bot' => (string)$shFeederMap[$fKey]);
                }
                return array('top' => 'PEMENANG PARTAI', 'bot' => '-');
            }
            if (empty($pid) && stripos($raw, 'BYE') !== FALSE) return array('top' => 'BYE', 'bot' => 'BYE');
            $clean = preg_replace('/^\d+\.\s*/', '', $raw);
            $nama = $clean; $kont = !empty($kontDb) ? trim((string)$kontDb) : '';
            if (preg_match('/^(.*)\s+\(([^()]+)\)$/', $clean, $m)) {
                $nama = trim($m[1]);
                if ($kont === '') $kont = trim($m[2]);
            }
            $nama = str_replace(' / ', "\n", strtoupper($nama));
            return array('top' => $nama, 'bot' => strtoupper($kont));
        };
        $biru  = $parseCorner('biru', $row->sudut_biru_id, $row->sudut_biru_label, $row->biru_kontingen_nama);
        $merah = $parseCorner('merah', $row->sudut_merah_id, $row->sudut_merah_label, $row->merah_kontingen_nama);

        $totalPoolsKat = isset($kat_pool_set[(int)$row->kategori_id]) ? count($kat_pool_set[(int)$row->kategori_id]) : 1;
        $kParts = array();
        if (!empty($row->kategori_jenjang)) $kParts[] = '(' . strtoupper(trim((string)$row->kategori_jenjang)) . ')';
        $kNamaTxt = trim((string)$row->kategori_nama);
        $kParts[] = strtoupper($kNamaTxt);
        if (!empty($row->kategori_gender) && stripos($kNamaTxt, $row->kategori_gender) === FALSE) $kParts[] = strtoupper(trim((string)$row->kategori_gender));
        if ($totalPoolsKat > 1) $kParts[] = 'POOL ' . max(1, (int)$row->pool_no);
        $katTop = implode(' ', $kParts);

        $isPrestasiRow = ($row->kategori_jenis === 'TANDING_PRESTASI') || (strtoupper((string)$row->kategori_sub) === 'PRESTASI');
        $katBot = ($row->kategori_jenis === 'SENI') ? (!empty($row->kategori_sub) ? strtoupper(trim((string)$row->kategori_sub)) : 'JURUS BATTLE') : ($isPrestasiRow ? 'PRESTASI' : 'PEMASALAN');
    ?>
     <Row ss:Height="23">
      <Cell ss:StyleID="sTdTopBold"><Data ss:Type="Number"><?= (int)$row->_exp_no ?></Data></Cell>
      <Cell ss:StyleID="sTdTop"><Data ss:Type="String"><?= $xmlEsc($babakDisplay) ?></Data></Cell>
      <Cell ss:StyleID="sTdTop"><Data ss:Type="String"><?= $xmlEsc($biru['top']) ?></Data></Cell>
      <Cell ss:StyleID="sTdTopKat"><Data ss:Type="String"><?= $xmlEsc($katTop) ?></Data></Cell>
      <Cell ss:StyleID="sTdTop"><Data ss:Type="String"><?= $xmlEsc($merah['top']) ?></Data></Cell>
      <Cell ss:StyleID="sTdTop"><Data ss:Type="String"></Data></Cell>
      <Cell ss:StyleID="sTdTop"><Data ss:Type="String"></Data></Cell>
     </Row>
     <Row ss:Height="23">
      <Cell ss:StyleID="sTdBot"><Data ss:Type="String"></Data></Cell>
      <Cell ss:StyleID="sTdBot"><Data ss:Type="String"></Data></Cell>
      <Cell ss:StyleID="sTdBot"><Data ss:Type="String"><?= $xmlEsc($biru['bot']) ?></Data></Cell>
      <Cell ss:StyleID="sTdBotKat"><Data ss:Type="String"><?= $xmlEsc($katBot) ?></Data></Cell>
      <Cell ss:StyleID="sTdBot"><Data ss:Type="String"><?= $xmlEsc($merah['bot']) ?></Data></Cell>
      <Cell ss:StyleID="sTdBot"><Data ss:Type="String"></Data></Cell>
      <Cell ss:StyleID="sTdBot"><Data ss:Type="String"></Data></Cell>
     </Row>
    <?php endforeach; ?>
   <?php endif; ?>
  </Table>
 </Worksheet>
<?php endforeach; ?>
</Workbook>
