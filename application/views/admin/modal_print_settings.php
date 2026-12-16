<script>if(typeof window.jQuery==='undefined'){document.write('<scr'+'ipt src="https://code.jquery.com/jquery-3.7.1.min.js"></scr'+'ipt>');}</script>
<?php
// application/views/admin/modal_print_settings.php
$stamp_text = !empty($event['stamp_text']) ? $event['stamp_text'] : 'generate by system : pencak silat scoring dan var 818_project IPSI JATENG  @2026';
$stamp_pos = !empty($event['stamp_position']) ? $event['stamp_position'] : 'center';
$stamp_size = !empty($event['stamp_size']) ? $event['stamp_size'] : '8pt';
$stamp_show = !isset($event['stamp_show']) || $event['stamp_show'] == 1;

$ttd_show = !isset($event['ttd_show']) || $event['ttd_show'] == 1;
$ttd_left_show = !isset($event['ttd_left_show']) || $event['ttd_left_show'] == 1;
$ttd_right_show = !isset($event['ttd_right_show']) || $event['ttd_right_show'] == 1;
$ttd_left_header = !empty($event['ttd_left_header']) ? $event['ttd_left_header'] : 'Mengetahui,';
$ttd_left_title = !empty($event['ttd_left_title']) ? $event['ttd_left_title'] : 'Ketua Panitia Pelaksana';
$ttd_left_name = !empty($event['ttd_left_name']) ? $event['ttd_left_name'] : '( .................................................... )';

$ttd_right_date_prefix = !empty($event['ttd_right_date_prefix']) ? $event['ttd_right_date_prefix'] : 'Ditetapkan pada: ';
$ttd_right_title = !empty($event['ttd_right_title']) ? $event['ttd_right_title'] : 'Technical Delegate (TD)';
$ttd_right_name = !empty($event['ttd_right_name']) ? $event['ttd_right_name'] : '( .................................................... )';

// Latar / Watermark PDF
$bg_image    = !empty($event['bg_image']) ? $event['bg_image'] : null;
$bg_opacity  = isset($event['bg_opacity']) && $event['bg_opacity'] !== '' ? $event['bg_opacity'] : '0.12';
$bg_size     = !empty($event['bg_size']) ? $event['bg_size'] : 'contain';
$bg_position = !empty($event['bg_position']) ? $event['bg_position'] : 'center';
$bg_show     = !isset($event['bg_show']) || $event['bg_show'] == 1;

$bg_img_url = null;
if (!empty($bg_image)) {
    if (file_exists(FCPATH . ltrim($bg_image, '/'))) {
        $bg_img_url = base_url(ltrim($bg_image, '/'));
    } elseif (file_exists(FCPATH . 'assets/img/logos/' . $bg_image)) {
        $bg_img_url = base_url('assets/img/logos/' . $bg_image);
    } elseif (file_exists(FCPATH . 'assets/img/' . $bg_image)) {
        $bg_img_url = base_url('assets/img/' . $bg_image);
    } elseif (file_exists(FCPATH . 'uploads/' . $bg_image)) {
        $bg_img_url = base_url('uploads/' . $bg_image);
    }
}
?>

<!-- MODAL QUICK EDIT TTD, STAMP & LATAR WATERMARK RESMI (TIDAK IKUT TERCETAK) -->
<div id="modalPrintSettings" class="no-print" style="display: none; position: fixed; top: 0; left: 0; width: 100vw; height: 100vh; background: rgba(15, 23, 42, 0.75); z-index: 99999; overflow-y: auto; padding: 20px 10px;">
    <div style="max-width: 760px; margin: 25px auto; background: #ffffff; border-radius: 14px; box-shadow: 0 10px 40px rgba(0,0,0,0.3); overflow: hidden; animation: popIn 0.2s ease;">
        
        <!-- Header Modal -->
        <div style="background: #1e293b; color: #ffffff; padding: 16px 22px; display: flex; align-items: center; justify-content: space-between;">
            <div style="display: flex; align-items: center; gap: 10px;">
                <i class="fa fa-sliders text-warning" style="font-size: 1.25rem;"></i>
                <div>
                    <h4 style="margin: 0; font-size: 1.1rem; font-weight: 800; color: #ffffff;">Pengaturan Latar PDF, Tanda Tangan &amp; Stamp</h4>
                    <small style="color: #94a3b8; font-size: 0.8rem;">Sesuaikan watermark latar belakang, tingkat transparansi, teks stamp, dan kolom pengesahan</small>
                </div>
            </div>
            <button type="button" onclick="closePrintSettingsModal()" style="background: transparent; border: none; color: #94a3b8; font-size: 1.5rem; cursor: pointer; padding: 0 6px; line-height: 1;" title="Tutup">
                &times;
            </button>
        </div>

        <!-- Body Modal -->
        <div style="padding: 22px; max-height: calc(88vh - 120px); overflow-y: auto; background: #f8fafc;">
            <form id="form_quick_print_settings" enctype="multipart/form-data">
                <input type="hidden" name="event_id" value="<?= htmlspecialchars($event['id'] ?? '') ?>">
                <input type="hidden" name="delete_bg_image" id="modal_delete_bg_image" value="0">

                <!-- Section 1: Gambar Latar / Watermark PDF -->
                <div style="background: #ffffff; border: 1.5px solid #e2e8f0; border-radius: 10px; padding: 16px; margin-bottom: 18px;">
                    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 12px; flex-wrap: wrap; gap: 8px;">
                        <span style="font-weight: 800; color: #0f172a; font-size: 0.95rem;">
                            <i class="fa fa-picture-o text-info mr-1"></i> Gambar Latar Belakang (Watermark PDF)
                        </span>
                        <label style="display: inline-flex; align-items: center; gap: 6px; font-weight: 700; font-size: 0.82rem; color: #334155; cursor: pointer; margin: 0; background: #f1f5f9; padding: 4px 10px; border-radius: 6px;">
                            <input type="checkbox" name="bg_show" id="modal_bg_show" value="1" <?= $bg_show ? 'checked' : '' ?> onchange="updateModalPreview()">
                            <span>Aktifkan Latar Watermark</span>
                        </label>
                    </div>

                    <div style="display: flex; gap: 14px; flex-wrap: wrap; align-items: flex-start; margin-bottom: 14px;">
                        <!-- Upload Field & Current Preview -->
                        <div style="flex: 1; min-width: 250px;">
                            <label style="display: block; font-size: 0.78rem; font-weight: 700; color: #475569; text-transform: uppercase; margin-bottom: 4px;">Pilih Gambar Latar (PNG/JPG/SVG)</label>
                            <input type="file" name="bg_image" id="modal_bg_image" accept="image/png,image/jpeg,image/webp,image/svg+xml" style="width: 100%; padding: 6px; border-radius: 6px; border: 1px dashed #cbd5e1; font-size: 0.82rem; background: #fff;" onchange="previewUploadedBg(this)">
                            <small style="color: #64748b; font-size: 0.75rem; display: block; margin-top: 4px;">Format didukung: PNG transparan, JPG, SVG, WebP (Maks 5MB).</small>

                            <!-- Current image badge -->
                            <div id="modal_current_bg_wrap" style="<?= empty($bg_img_url) ? 'display: none;' : '' ?> margin-top: 8px; display: flex; align-items: center; gap: 8px; background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 6px; padding: 6px 10px;">
                                <img id="modal_current_bg_thumb" src="<?= $bg_img_url ?? '' ?>" alt="Thumb" style="width: 38px; height: 38px; object-fit: contain; background: #fff; border: 1px solid #cbd5e1; border-radius: 4px; padding: 2px;">
                                <div style="flex: 1; min-width: 0;">
                                    <div style="font-size: 0.78rem; font-weight: 700; color: #1e293b; overflow: hidden; text-overflow: ellipsis; white-space: nowrap;" id="modal_current_bg_name"><?= htmlspecialchars($bg_image ?? '') ?></div>
                                    <small style="color: #10b981; font-weight: 600;">Latar aktif saat ini</small>
                                </div>
                                <button type="button" onclick="deleteModalBg()" style="background: #fee2e2; color: #b91c1c; border: 1px solid #fca5a5; border-radius: 4px; padding: 3px 8px; font-size: 0.75rem; font-weight: 700; cursor: pointer;">
                                    <i class="fa fa-trash"></i> Hapus
                                </button>
                            </div>
                        </div>

                        <!-- Opacity Slider & Settings -->
                        <div style="flex: 1; min-width: 250px; background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 8px; padding: 12px;">
                            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 4px;">
                                <label style="font-size: 0.78rem; font-weight: 700; color: #475569; text-transform: uppercase; margin: 0;">
                                    Tingkat Transparansi (Opacity):
                                </label>
                                <span id="val_bg_opacity" style="font-size: 0.9rem; font-weight: 800; color: #0284c7; background: #e0f2fe; padding: 1px 8px; border-radius: 4px;">
                                    <?= round((float)$bg_opacity * 100) ?>%
                                </span>
                            </div>
                            <input type="range" name="bg_opacity" id="modal_bg_opacity" min="0.03" max="0.50" step="0.01" value="<?= htmlspecialchars($bg_opacity) ?>" style="width: 100%; cursor: pointer;" oninput="updateModalPreview()">
                            <div style="display: flex; justify-content: space-between; font-size: 0.7rem; color: #94a3b8; margin-top: 2px;">
                                <span>3% (Sangat Samar)</span>
                                <span>12% (Rekomendasi)</span>
                                <span>50% (Paling Terang)</span>
                            </div>

                            <div style="display: flex; gap: 8px; margin-top: 10px;">
                                <div style="flex: 1;">
                                    <label style="display: block; font-size: 0.72rem; font-weight: 700; color: #64748b; margin-bottom: 2px;">Ukuran Latar</label>
                                    <select name="bg_size" id="modal_bg_size" style="width: 100%; padding: 5px 8px; border-radius: 5px; border: 1px solid #cbd5e1; font-size: 0.8rem;" onchange="updateModalPreview()">
                                        <option value="contain" <?= $bg_size === 'contain' ? 'selected' : '' ?>>Proporsional Lembar (Contain - Standar)</option>
                                        <option value="450px" <?= $bg_size === '450px' ? 'selected' : '' ?>>Sedang (450px)</option>
                                        <option value="600px" <?= $bg_size === '600px' ? 'selected' : '' ?>>Besar (600px)</option>
                                        <option value="300px" <?= $bg_size === '300px' ? 'selected' : '' ?>>Kecil (300px)</option>
                                        <option value="cover" <?= $bg_size === 'cover' ? 'selected' : '' ?>>Penuh (Cover)</option>
                                    </select>
                                </div>
                                <div style="flex: 1;">
                                    <label style="display: block; font-size: 0.72rem; font-weight: 700; color: #64748b; margin-bottom: 2px;">Posisi Watermark</label>
                                    <select name="bg_position" id="modal_bg_position" style="width: 100%; padding: 5px 8px; border-radius: 5px; border: 1px solid #cbd5e1; font-size: 0.8rem;" onchange="updateModalPreview()">
                                        <option value="center" <?= $bg_position === 'center' ? 'selected' : '' ?>>Tengah Halaman (Center)</option>
                                        <option value="top" <?= $bg_position === 'top' ? 'selected' : '' ?>>Atas Tengah (Top)</option>
                                        <option value="bottom" <?= $bg_position === 'bottom' ? 'selected' : '' ?>>Bawah Tengah (Bottom)</option>
                                    </select>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Section 2: Stamp Bawah Dokumen -->
                <div style="background: #ffffff; border: 1.5px solid #e2e8f0; border-radius: 10px; padding: 16px; margin-bottom: 18px;">
                    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 12px;">
                        <span style="font-weight: 800; color: #0f172a; font-size: 0.95rem;">
                            <i class="fa fa-tag text-warning mr-1"></i> Stamp / Teks Bawah Dokumen
                        </span>
                        <label style="display: inline-flex; align-items: center; gap: 6px; font-weight: 700; font-size: 0.82rem; color: #334155; cursor: pointer; margin: 0; background: #f1f5f9; padding: 4px 10px; border-radius: 6px;">
                            <input type="checkbox" name="stamp_show" id="modal_stamp_show" value="1" <?= $stamp_show ? 'checked' : '' ?> onchange="updateModalPreview()">
                            <span>Aktifkan Stamp</span>
                        </label>
                    </div>

                    <div style="margin-bottom: 12px;">
                        <label style="display: block; font-size: 0.78rem; font-weight: 700; color: #475569; text-transform: uppercase; margin-bottom: 4px;">Isi Teks Stamp</label>
                        <input type="text" class="form-control" name="stamp_text" id="modal_stamp_text" value="<?= htmlspecialchars($stamp_text) ?>" style="width: 100%; padding: 8px 12px; border-radius: 6px; border: 1px solid #cbd5e1; font-size: 0.88rem;" oninput="updateModalPreview()">
                    </div>

                    <div style="display: flex; gap: 12px; flex-wrap: wrap;">
                        <div style="flex: 1; min-width: 180px;">
                            <label style="display: block; font-size: 0.78rem; font-weight: 700; color: #475569; text-transform: uppercase; margin-bottom: 4px;">Posisi Stamp</label>
                            <select name="stamp_position" id="modal_stamp_position" class="form-control" style="width: 100%; padding: 8px 10px; border-radius: 6px; border: 1px solid #cbd5e1; font-size: 0.88rem;" onchange="updateModalPreview()">
                                <option value="center" <?= $stamp_pos === 'center' ? 'selected' : '' ?>>Tengah (Center - Standar)</option>
                                <option value="right" <?= $stamp_pos === 'right' ? 'selected' : '' ?>>Kanan (Right)</option>
                                <option value="left" <?= $stamp_pos === 'left' ? 'selected' : '' ?>>Kiri (Left)</option>
                            </select>
                        </div>
                        <div style="flex: 1; min-width: 180px;">
                            <label style="display: block; font-size: 0.78rem; font-weight: 700; color: #475569; text-transform: uppercase; margin-bottom: 4px;">Ukuran Font</label>
                            <select name="stamp_size" id="modal_stamp_size" class="form-control" style="width: 100%; padding: 8px 10px; border-radius: 6px; border: 1px solid #cbd5e1; font-size: 0.88rem;" onchange="updateModalPreview()">
                                <option value="7pt" <?= $stamp_size === '7pt' ? 'selected' : '' ?>>7 pt (Sangat Kecil)</option>
                                <option value="8pt" <?= $stamp_size === '8pt' ? 'selected' : '' ?>>8 pt (Standar)</option>
                                <option value="9pt" <?= $stamp_size === '9pt' ? 'selected' : '' ?>>9 pt (Sedang)</option>
                                <option value="10pt" <?= $stamp_size === '10pt' ? 'selected' : '' ?>>10 pt (Besar)</option>
                            </select>
                        </div>
                    </div>
                </div>

                <!-- Section 3: Lembar Pengesahan (TTD) -->
                <div style="background: #ffffff; border: 1.5px solid #e2e8f0; border-radius: 10px; padding: 16px; margin-bottom: 18px;">
                    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 12px;">
                        <span style="font-weight: 800; color: #0f172a; font-size: 0.95rem;">
                            <i class="fa fa-id-badge text-primary mr-1"></i> Kolom Pengesahan (Tanda Tangan)
                        </span>
                        <label style="display: inline-flex; align-items: center; gap: 6px; font-weight: 700; font-size: 0.82rem; color: #334155; cursor: pointer; margin: 0; background: #f1f5f9; padding: 4px 10px; border-radius: 6px;">
                            <input type="checkbox" name="ttd_show" id="modal_ttd_show" value="1" <?= $ttd_show ? 'checked' : '' ?> onchange="updateModalPreview()">
                            <span>Aktifkan Tanda Tangan</span>
                        </label>
                    </div>

                    <div style="display: flex; gap: 14px; flex-wrap: wrap;">
                        <!-- Kolom Kiri -->
                        <div style="flex: 1; min-width: 250px; background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 8px; padding: 12px;">
                            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 8px;">
                                <span style="font-weight: 700; color: #1e40af; font-size: 0.82rem;">Pihak Kiri (Pihak 1)</span>
                                <label style="display: inline-flex; align-items: center; gap: 4px; font-weight: 700; font-size: 0.75rem; color: #1e40af; cursor: pointer; margin: 0; background: #e0f2fe; padding: 2px 6px; border-radius: 4px;">
                                    <input type="checkbox" name="ttd_left_show" id="modal_ttd_left_show" value="1" <?= $ttd_left_show ? 'checked' : '' ?> onchange="updateModalPreview()">
                                    <span>Tampilkan Kiri</span>
                                </label>
                            </div>
                            <div style="margin-bottom: 8px;">
                                <label style="display: block; font-size: 0.72rem; font-weight: 700; color: #64748b; margin-bottom: 2px;">Salam Pembuka</label>
                                <input type="text" name="ttd_left_header" id="modal_ttd_left_header" value="<?= htmlspecialchars($ttd_left_header) ?>" style="width: 100%; padding: 6px 10px; border-radius: 5px; border: 1px solid #cbd5e1; font-size: 0.82rem;" oninput="updateModalPreview()">
                            </div>
                            <div style="margin-bottom: 8px;">
                                <label style="display: block; font-size: 0.72rem; font-weight: 700; color: #64748b; margin-bottom: 2px;">Jabatan / Keterangan</label>
                                <input type="text" name="ttd_left_title" id="modal_ttd_left_title" value="<?= htmlspecialchars($ttd_left_title) ?>" style="width: 100%; padding: 6px 10px; border-radius: 5px; border: 1px solid #cbd5e1; font-size: 0.82rem;" oninput="updateModalPreview()">
                            </div>
                            <div>
                                <label style="display: block; font-size: 0.72rem; font-weight: 700; color: #64748b; margin-bottom: 2px;">Nama Terang / Titik-titik</label>
                                <input type="text" name="ttd_left_name" id="modal_ttd_left_name" value="<?= htmlspecialchars($ttd_left_name) ?>" style="width: 100%; padding: 6px 10px; border-radius: 5px; border: 1px solid #cbd5e1; font-size: 0.82rem;" oninput="updateModalPreview()">
                            </div>
                        </div>

                        <!-- Kolom Kanan -->
                        <div style="flex: 1; min-width: 250px; background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 8px; padding: 12px;">
                            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 8px;">
                                <span style="font-weight: 700; color: #1e40af; font-size: 0.82rem;">Pihak Kanan (Pihak 2)</span>
                                <label style="display: inline-flex; align-items: center; gap: 4px; font-weight: 700; font-size: 0.75rem; color: #1e40af; cursor: pointer; margin: 0; background: #e0f2fe; padding: 2px 6px; border-radius: 4px;">
                                    <input type="checkbox" name="ttd_right_show" id="modal_ttd_right_show" value="1" <?= $ttd_right_show ? 'checked' : '' ?> onchange="updateModalPreview()">
                                    <span>Tampilkan Kanan</span>
                                </label>
                            </div>
                            <div style="margin-bottom: 8px;">
                                <label style="display: block; font-size: 0.72rem; font-weight: 700; color: #64748b; margin-bottom: 2px;">Prefix Tanggal / Kota</label>
                                <input type="text" name="ttd_right_date_prefix" id="modal_ttd_right_date_prefix" value="<?= htmlspecialchars($ttd_right_date_prefix) ?>" style="width: 100%; padding: 6px 10px; border-radius: 5px; border: 1px solid #cbd5e1; font-size: 0.82rem;" oninput="updateModalPreview()">
                            </div>
                            <div style="margin-bottom: 8px;">
                                <label style="display: block; font-size: 0.72rem; font-weight: 700; color: #64748b; margin-bottom: 2px;">Jabatan / Keterangan</label>
                                <input type="text" name="ttd_right_title" id="modal_ttd_right_title" value="<?= htmlspecialchars($ttd_right_title) ?>" style="width: 100%; padding: 6px 10px; border-radius: 5px; border: 1px solid #cbd5e1; font-size: 0.82rem;" oninput="updateModalPreview()">
                            </div>
                            <div>
                                <label style="display: block; font-size: 0.72rem; font-weight: 700; color: #64748b; margin-bottom: 2px;">Nama Terang / Titik-titik</label>
                                <input type="text" name="ttd_right_name" id="modal_ttd_right_name" value="<?= htmlspecialchars($ttd_right_name) ?>" style="width: 100%; padding: 6px 10px; border-radius: 5px; border: 1px solid #cbd5e1; font-size: 0.82rem;" oninput="updateModalPreview()">
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Preview Mini dengan Watermark Layer -->
                <div style="background: #ffffff; border: 1.5px dashed #cbd5e1; border-radius: 8px; padding: 16px; text-align: center; position: relative; overflow: hidden; min-height: 160px;">
                    <!-- Watermark Layer Preview -->
                    <div id="modal_pv_watermark_box" style="position: absolute; top: 0; left: 0; width: 100%; height: 100%; pointer-events: none; z-index: 0; display: flex; align-items: center; justify-content: center; overflow: hidden;">
                        <img id="modal_pv_watermark_img" src="<?= $bg_img_url ?? '' ?>" alt="Watermark" style="<?= empty($bg_img_url) ? 'display: none;' : '' ?> max-height: 85%; max-width: 85%; object-fit: contain; opacity: <?= htmlspecialchars($bg_opacity) ?>;">
                    </div>

                    <!-- Content Layer (above watermark) -->
                    <div style="position: relative; z-index: 1;">
                        <div style="font-size: 0.72rem; font-weight: 700; color: #94a3b8; text-transform: uppercase; margin-bottom: 8px;">
                            <i class="fa fa-eye"></i> Live Preview Footer &amp; Watermark
                        </div>
                        <div id="modal_pv_ttd_box" style="display: flex; justify-content: space-between; font-size: 8.5pt; margin-bottom: 12px;">
                            <div style="width: 48%;">
                                <div id="modal_pv_left_hdr">Mengetahui,</div>
                                <div id="modal_pv_left_ttl" style="font-weight: 700;">Ketua Panitia Pelaksana</div>
                                <div style="height: 25px;"></div>
                                <div id="modal_pv_left_nm" style="font-weight: 700;">( .................................................... )</div>
                            </div>
                            <div style="width: 48%;">
                                <div id="modal_pv_right_hdr">Ditetapkan pada: <?= date('d/m/Y') ?></div>
                                <div id="modal_pv_right_ttl" style="font-weight: 700;">Technical Delegate (TD)</div>
                                <div style="height: 25px;"></div>
                                <div id="modal_pv_right_nm" style="font-weight: 700;">( .................................................... )</div>
                            </div>
                        </div>
                        <div id="modal_pv_stamp_box" style="border-top: 1px solid #cbd5e1; padding-top: 6px; font-family: 'Consolas', monospace; font-style: italic; color: #64748b; font-size: 8pt;">
                            <span id="modal_pv_stamp_txt">generate by system : pencak silat scoring dan var 818_project IPSI JATENG  @2026</span>
                        </div>
                    </div>
                </div>
            </form>
        </div>

        <!-- Footer Modal -->
        <div style="background: #f1f5f9; padding: 14px 22px; display: flex; align-items: center; justify-content: space-between; border-top: 1px solid #e2e8f0; flex-wrap: wrap; gap: 10px;">
            <a href="<?= site_url('turnamen') ?>" target="_blank" style="font-size: 0.82rem; font-weight: 600; color: #2563eb; text-decoration: none;">
                <i class="fa fa-external-link"></i> Buka Menu Configurasi Event Lengkap
            </a>
            <div style="display: flex; gap: 8px;">
                <button type="button" onclick="closePrintSettingsModal()" style="background: #e2e8f0; color: #334155; border: none; border-radius: 6px; padding: 8px 16px; font-weight: 700; cursor: pointer; font-size: 0.88rem;">
                    Batal
                </button>
                <button type="button" id="btn_save_quick_print" onclick="saveQuickPrintSettings()" style="background: #16a34a; color: #ffffff; border: none; border-radius: 6px; padding: 8px 18px; font-weight: 700; cursor: pointer; font-size: 0.88rem; display: inline-flex; align-items: center; gap: 6px;">
                    <i class="fa fa-check"></i> Simpan &amp; Terapkan
                </button>
            </div>
        </div>

    </div>
</div>

<style>
@keyframes popIn {
    0% { transform: scale(0.95); opacity: 0; }
    100% { transform: scale(1); opacity: 1; }
}
</style>

<script>
var activeBgPreviewUrl = '<?= $bg_img_url ?? '' ?>';

function openPrintSettingsModal() {
    var modal = document.getElementById('modalPrintSettings');
    if (modal) {
        modal.style.display = 'block';
    }
    if (window.jQuery) {
        $('#modalPrintSettings').fadeIn(150);
    }
    updateModalPreview();
}

function closePrintSettingsModal() {
    var modal = document.getElementById('modalPrintSettings');
    if (window.jQuery) {
        $('#modalPrintSettings').fadeOut(150);
    } else if (modal) {
        modal.style.display = 'none';
    }
}

function previewUploadedBg(input) {
    if (input.files && input.files[0]) {
        var reader = new FileReader();
        reader.onload = function(e) {
            activeBgPreviewUrl = e.target.result;
            $('#modal_pv_watermark_img').attr('src', activeBgPreviewUrl).show();
            $('#modal_current_bg_thumb').attr('src', activeBgPreviewUrl);
            $('#modal_current_bg_name').text(input.files[0].name);
            $('#modal_current_bg_wrap').show();
            $('#modal_delete_bg_image').val('0');
            updateModalPreview();
        };
        reader.readAsDataURL(input.files[0]);
    }
}

function deleteModalBg() {
    activeBgPreviewUrl = '';
    $('#modal_bg_image').val('');
    $('#modal_pv_watermark_img').attr('src', '').hide();
    $('#modal_current_bg_wrap').hide();
    $('#modal_delete_bg_image').val('1');
    updateModalPreview();
}

function updateModalPreview() {
    // Stamp preview
    var stampShow = $('#modal_stamp_show').is(':checked');
    var stampTxt  = $.trim($('#modal_stamp_text').val()) || 'generate by system : pencak silat scoring dan var 818_project IPSI JATENG  @2026';
    var stampPos  = $('#modal_stamp_position').val() || 'center';
    var stampSz   = $('#modal_stamp_size').val() || '8pt';

    // TTD preview
    var ttdShow      = $('#modal_ttd_show').is(':checked');
    var ttdLeftShow  = $('#modal_ttd_left_show').is(':checked');
    var ttdRightShow = $('#modal_ttd_right_show').is(':checked');

    var leftHdr   = $.trim($('#modal_ttd_left_header').val()) || 'Mengetahui,';
    var leftTtl   = $.trim($('#modal_ttd_left_title').val()) || 'Ketua Panitia Pelaksana';
    var leftNm    = $.trim($('#modal_ttd_left_name').val()) || '( .................................................... )';

    var rightPfx  = $.trim($('#modal_ttd_right_date_prefix').val()) || 'Ditetapkan pada: ';
    var rightTtl  = $.trim($('#modal_ttd_right_title').val()) || 'Technical Delegate (TD)';
    var rightNm   = $.trim($('#modal_ttd_right_name').val()) || '( .................................................... )';

    // Watermark preview
    var bgShow    = $('#modal_bg_show').is(':checked');
    var bgOpacity = parseFloat($('#modal_bg_opacity').val()) || 0.12;
    var bgSize    = $('#modal_bg_size').val() || 'contain';
    var bgPos     = $('#modal_bg_position').val() || 'center';

    $('#val_bg_opacity').text(Math.round(bgOpacity * 100) + '%');

    if (ttdShow && (ttdLeftShow || ttdRightShow)) {
        $('#modal_pv_ttd_box').show();
        if (ttdLeftShow && ttdRightShow) {
            $('#modal_pv_left_hdr').parent().show().css('width', '48%');
            $('#modal_pv_right_hdr').parent().show().css('width', '48%');
        } else if (ttdLeftShow) {
            $('#modal_pv_left_hdr').parent().show().css('width', '100%');
            $('#modal_pv_right_hdr').parent().hide();
        } else if (ttdRightShow) {
            $('#modal_pv_left_hdr').parent().hide();
            $('#modal_pv_right_hdr').parent().show().css('width', '100%');
        }

        $('#modal_pv_left_hdr').text(leftHdr);
        $('#modal_pv_left_ttl').text(leftTtl);
        $('#modal_pv_left_nm').text(leftNm);

        $('#modal_pv_right_hdr').text(rightPfx + ' <?= date("d/m/Y") ?>');
        $('#modal_pv_right_ttl').text(rightTtl);
        $('#modal_pv_right_nm').text(rightNm);
    } else {
        $('#modal_pv_ttd_box').hide();
    }

    if (stampShow) {
        $('#modal_pv_stamp_box').show().css({
            'text-align': stampPos,
            'font-size': stampSz
        });
        $('#modal_pv_stamp_txt').text(stampTxt);
    } else {
        $('#modal_pv_stamp_box').hide();
    }

    // Watermark layer
    var imgEl = $('#modal_pv_watermark_img');
    if (bgShow && activeBgPreviewUrl) {
        imgEl.show().css({
            'opacity': bgOpacity
        });
        if (bgSize === 'cover') {
            imgEl.css({ 'width': '100%', 'height': '100%', 'object-fit': 'cover' });
        } else if (bgSize === '300px') {
            imgEl.css({ 'width': '120px', 'height': 'auto', 'object-fit': 'contain' });
        } else if (bgSize === '450px') {
            imgEl.css({ 'width': '160px', 'height': 'auto', 'object-fit': 'contain' });
        } else if (bgSize === '600px') {
            imgEl.css({ 'width': '200px', 'height': 'auto', 'object-fit': 'contain' });
        } else {
            imgEl.css({ 'width': 'auto', 'height': '85%', 'object-fit': 'contain' });
        }

        var boxEl = $('#modal_pv_watermark_box');
        if (bgPos === 'top') {
            boxEl.css('align-items', 'flex-start');
        } else if (bgPos === 'bottom') {
            boxEl.css('align-items', 'flex-end');
        } else {
            boxEl.css('align-items', 'center');
        }
    } else {
        imgEl.hide();
    }
}

function saveQuickPrintSettings() {
    var formEl = document.getElementById('form_quick_print_settings');
    var btn = $('#btn_save_quick_print');
    var origHtml = btn.html();

    var formData = new FormData(formEl);
    formData.set('stamp_show', $('#modal_stamp_show').is(':checked') ? '1' : '0');
    formData.set('ttd_show', $('#modal_ttd_show').is(':checked') ? '1' : '0');
    formData.set('ttd_left_show', $('#modal_ttd_left_show').is(':checked') ? '1' : '0');
    formData.set('ttd_right_show', $('#modal_ttd_right_show').is(':checked') ? '1' : '0');
    formData.set('bg_show', $('#modal_bg_show').is(':checked') ? '1' : '0');
    formData.set('bg_opacity', $('#modal_bg_opacity').val());
    formData.set('bg_size', $('#modal_bg_size').val());
    formData.set('bg_position', $('#modal_bg_position').val());

    btn.prop('disabled', true).html('<i class="fa fa-spinner fa-spin"></i> Menyimpan...');

    $.ajax({
        url: '<?= site_url("rekap/save_print_settings") ?>',
        type: 'POST',
        data: formData,
        processData: false,
        contentType: false,
        dataType: 'json',
        success: function(res) {
            btn.prop('disabled', false).html(origHtml);
            if (res.st == 1) {
                alert('Pengaturan Latar PDF, Lembar Pengesahan & Stamp berhasil disimpan!');
                window.location.reload();
            } else {
                alert(res.msg || 'Gagal menyimpan pengaturan.');
            }
        },
        error: function(xhr, status, error) {
            btn.prop('disabled', false).html(origHtml);
            console.error('Error:', error, xhr.responseText);
            alert('Terjadi kesalahan saat menyimpan pengaturan.');
        }
    });
}

// Close on ESC
document.addEventListener('keydown', function(e) {
    if (e.key === "Escape") {
        closePrintSettingsModal();
    }
});
</script>