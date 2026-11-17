<?php
// 🔹 BACA ISI FOLDER SERVER OTOMATIS (UNTUK GAMBAR)
$dir_path = 'dist/img/';
$server_images = [];
if (is_dir($dir_path)) {
    $files = scandir($dir_path);
    foreach ($files as $file) {
        $ext = strtolower(pathinfo($file, PATHINFO_EXTENSION));
        if (in_array($ext, ['jpg', 'jpeg', 'png', 'gif', 'webp', 'svg'])) {
            $server_images[] = $file;
        }
    }
}

// 🔹 BACA DESAIN YANG SUDAH PERNAH DISIMPAN SEBELUMNYA
$file_json = 'report_spi/template_presentasi.json';
$saved_slides_json = '[]';
if (file_exists($file_json)) {
    $saved_slides_json = file_get_contents($file_json);
}
?>

<div class="card" style="background-color: #242633; color: white; border: 1px solid #3b3f4f;">
    <div class="card-header bg-info d-flex justify-content-between align-items-center flex-wrap" style="gap: 10px;">
        <h3 class="card-title m-0 font-weight-bold text-white"><i class="fas fa-paint-brush mr-2"></i> Canva Style - Editor Desain Slide</h3>
        <div class="d-flex align-items-center flex-wrap" style="gap: 8px;">
            <button type="button" class="btn btn-outline-light btn-sm font-weight-bold" onclick="bukaModalUrutanSlide()" title="Lihat dan ubah urutan semua slide sekaligus dalam daftar ringkas">
                <i class="fas fa-list-ol mr-1"></i> Kelola Urutan
            </button>
            <button type="button" class="btn btn-warning btn-sm font-weight-bold" onclick="tambahSlide()">
                <i class="fas fa-plus mr-1"></i> Tambah Slide Baru
            </button>
            <button type="button" class="btn btn-success btn-sm font-weight-bold" onclick="simpanDesainViaAjax()">
                <i class="fas fa-save mr-1"></i> Simpan Desain
            </button>
        </div>
    </div>

    <div class="card-body">
        <!-- 🔹 BAR TEMA WARNA GLOBAL (DEFAULT PRESETS) -->
        <div class="card mb-4" style="background: #1a1c24; border: 1px solid #3b3f4f;">
            <div class="card-body p-3">
                <div class="row align-items-center">
                    <div class="col-lg-6 mb-2 mb-lg-0">
                        <h6 class="font-weight-bold text-info m-0">
                            <i class="fas fa-palette mr-2"></i> Palet Tema Warna Default Presentasi
                        </h6>
                        <small class="text-muted">
                            Warna default standar otomatis aktif. Anda bisa menerapkan tema warna ke seluruh slide sekaligus atau mengatur warna custom di tiap slide.
                        </small>
                    </div>
                    <div class="col-lg-6 text-lg-right">
                        <div class="btn-group btn-group-sm flex-wrap" role="group">
                            <button type="button" class="btn btn-outline-info font-weight-bold mb-1" onclick="terapkanTemaGlobal('#00d2ff', '#94a3b8', '')" title="Cyan Neon (Warna Default Bawaan)">
                                <span style="color:#00d2ff">●</span> Cyan (Default)
                            </button>
                            <button type="button" class="btn btn-outline-success font-weight-bold mb-1" onclick="terapkanTemaGlobal('#00e396', '#a7f3d0', '')" title="Emerald Green">
                                <span style="color:#00e396">●</span> Emerald
                            </button>
                            <button type="button" class="btn btn-outline-warning font-weight-bold mb-1" onclick="terapkanTemaGlobal('#ffc107', '#fef08a', '')" title="Executive Gold">
                                <span style="color:#ffc107">●</span> Gold
                            </button>
                            <button type="button" class="btn btn-outline-danger font-weight-bold mb-1" onclick="terapkanTemaGlobal('#ff4560', '#fecdd3', '')" title="Coral Red">
                                <span style="color:#ff4560">●</span> Coral
                            </button>
                            <button type="button" class="btn btn-outline-primary font-weight-bold mb-1" onclick="terapkanTemaGlobal('#818cf8', '#c7d2fe', '')" title="Royal Purple">
                                <span style="color:#818cf8">●</span> Purple
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <form action="report_spi/save_desain.php" method="POST" id="formDesain">
            <div id="slide-container"></div>
            
            <div class="d-flex justify-content-between align-items-center mt-3 flex-wrap" style="gap: 10px;">
                <button type="button" class="btn btn-outline-info font-weight-bold" onclick="tambahSlide()">
                    <i class="fas fa-plus mr-1"></i> Tambah Slide Baru
                </button>
                <button type="button" onclick="bukaPresentasi()" class="btn btn-outline-success font-weight-bold">
                    <i class="fas fa-play mr-1"></i> Preview Presentasi
                </button>
            </div>

            <hr style="border-color: #4f5962;">
            <textarea name="data_json" id="data_json" style="display:none;"></textarea>
            
            <button type="button" class="btn btn-success font-weight-bold btn-block py-2" style="font-size: 1.15rem; box-shadow: 0 4px 15px rgba(40, 167, 69, 0.4);" onclick="simpanDesainViaAjax()">
                <i class="fas fa-save mr-2"></i> Simpan Desain Presentasi
            </button>
        </form>
    </div>
</div>

<script>
    let slideCount = 0;

    // 🔹 AMBIL DATA DARI PHP KE JAVASCRIPT
    const listGambarServer = <?php echo json_encode($server_images); ?>;
    const savedSlides = <?php echo $saved_slides_json; ?>; // Data desain sebelumnya

    let optionGambar = '<option value="">-- Pilih Gambar dari Server --</option>';
    listGambarServer.forEach(gambar => {
        optionGambar += `<option value="dist/img/${gambar}">${gambar}</option>`;
    });

    const opsiLaporan = `
        <option value="cover">Halaman Judul (Cover)</option>
        <option value="closing">Halaman Penutup (Terima Kasih)</option>
        
        <optgroup label="Desain Kustom (Ala Canva)">
            <option value="custom_content">🎨 Buat Desain Bebas (Gambar & Teks)</option>
        </optgroup>
        
        <optgroup label="Laporan Dasar & Peta">
            <option value="grafik_pie">Grafik Pie (Penyebaran Member)</option>
            <option value="map_member">Peta Penyebaran Member</option>
            <option value="member_kecamatan">Tabel Member Per Kecamatan</option>
            <option value="sales_kecamatan">Tabel Sales Member Kecamatan</option>
            <option value="variabel_transaksi">Komparasi Variabel Transaksi</option>
        </optgroup>
        
        <optgroup label="Laporan Growth & Chart">
            <option value="chart_kumulatif">Grafik Member Kumulatif</option>
            <option value="chart_aktif_belanja">Grafik Member Aktif vs Belanja</option>
            <option value="chart_sales_growth">Grafik Sales Netto & Growth (%)</option>
            <option value="chart_margin_growth">Grafik Margin & Growth (%)</option>
            <option value="chart_apm_growth">Grafik APM & Growth (%)</option>
            <option value="chart_spd_growth">Grafik SPD & Growth (%)</option>
            <option value="chart_rekap_pb">Grafik Total PB Masuk</option>
        </optgroup>
        
        <optgroup label="Laporan Ekspedisi & Produk">
            <option value="sl_supplier">Tabel Service Level (SL) Supplier</option>
            <option value="rekap_pb">Tabel Rekap Total PB Masuk</option>
            <option value="komparasi_cod_adt">Komparasi COD vs ADT</option>
            <option value="sales_dept">Komparasi Sales Per Departemen</option>
            <option value="produk_naik_turun">Top Item Naik & Turun Per Kategori</option>
        </optgroup>
    `;

    const customUI = `
        <div class="custom-settings mt-3 p-3 rounded" style="display:none; background-color: #1a1c24; border: 1px dashed #00d2ff;">
            <h6 class="text-info mb-3"><i class="fas fa-tools"></i> Mini Canva Editor</h6>
            <div class="row mb-3">
                <div class="col-md-6 mb-3">
                    <label class="text-warning font-weight-bold" style="font-size:13px;">Tambah Teks (Bisa di-Enter / List)</label>
                    <textarea class="form-control dt-text bg-dark text-white border-secondary mb-2" placeholder="Ketik baris 1...&#10;Ketik baris 2..." rows="3"></textarea>
                    <div class="input-group input-group-sm">
                        <input type="color" class="form-control dt-color" value="#ffffff" style="max-width: 40px; padding: 0; cursor:pointer;" title="Warna Teks">
                        <input type="number" class="form-control dt-size bg-dark text-white border-secondary" value="32" style="max-width: 70px;" title="Ukuran Awal" placeholder="Size">
                        <div class="input-group-append">
                            <button class="btn btn-primary font-weight-bold" type="button" onclick="addCanvasElement(this, 'text')"><i class="fas fa-plus"></i> Masukkan Teks</button>
                        </div>
                    </div>
                </div>
                
                <div class="col-md-6 mb-3">
                    <label class="text-warning font-weight-bold" style="font-size:13px;">Pilih dari Server ATAU Upload Baru</label>
                    <select class="form-control form-control-sm dt-select-img bg-dark text-white border-secondary mb-2">
                        ${optionGambar}
                    </select>
                    <input type="file" class="form-control dt-file bg-dark text-white border-secondary mb-2" accept="image/*" style="padding: 3px;" title="Upload File Baru">
                    <div class="input-group input-group-sm">
                        <input type="number" class="form-control dt-width bg-dark text-white border-secondary" value="200" style="max-width: 90px;" title="Lebar Gambar" placeholder="Lebar px">
                        <div class="input-group-append">
                            <button class="btn btn-success font-weight-bold" type="button" onclick="addCanvasElement(this, 'image')"><i class="fas fa-plus"></i> Masukkan Gambar</button>
                        </div>
                    </div>
                </div>
            </div>
            
            <div class="canvas-area" style="position: relative; width: 100%; height: 400px; background-color: #0b0e14; border: 1px solid #3b3f4f; overflow: hidden; border-radius: 8px; background-image: radial-gradient(rgba(255,255,255,0.1) 1px, transparent 1px); background-size: 20px 20px;">
                <div style="position:absolute; top:10px; left:10px; color:rgba(255,255,255,0.3); font-size:14px; pointer-events:none; font-weight:bold;">Area Kertas Slide</div>
            </div>
        </div>
    `;

    // 🔹 FUNGSI TAMBAH SLIDE (Menerima data tersimpan dan warna kustom)
    function tambahSlide(data = null) {
        slideCount++;

        // Ambil data teks & layout
        let judulVal = data && data.judul ? data.judul : '';
        let layoutVal = data && data.layout ? data.layout : '1_kolom';
        let tipe1Val = data && data.tipe ? data.tipe : 'cover';
        let tipe2Val = data && data.tipe2 ? data.tipe2 : 'cover';

        // Ambil nilai warna dengan DEFAULT jika kosong
        let warnaJudulVal = (data && data.warna_judul) ? data.warna_judul : '#00d2ff';
        let subjudulVal = (data && data.subjudul) ? data.subjudul : '';
        let warnaSubVal = (data && data.warna_subjudul) ? data.warna_subjudul : '#94a3b8';
        let warnaBgVal = (data && data.warna_bg) ? data.warna_bg : '';
        let warnaTeksVal = (data && data.warna_teks) ? data.warna_teks : '#ffffff';

        // Cek apakah background adalah salah satu preset atau custom
        let isPresetBg = ['#0b131e', '#0f172a', '#1e1b4b', '#000000', ''].includes(warnaBgVal);
        let bgSelectVal = isPresetBg ? warnaBgVal : 'custom';

        const div = document.createElement('div');
        div.className = 'border p-3 mb-4 slide-item rounded shadow-sm';
        div.style.backgroundColor = '#1f222e';
        div.style.borderColor = '#3b3f4f !important';

        div.innerHTML = `
            <!-- HEADER SLIDE & NAVIGASI GESER / PINDAH / HAPUS -->
            <div class="d-flex justify-content-between align-items-center mb-3 border-bottom pb-2 flex-wrap" style="border-color: #3b3f4f !important; gap: 8px;">
                <div class="d-flex align-items-center flex-wrap" style="gap: 6px;">
                    <span class="badge badge-info p-2 font-weight-bold slide-badge-number" style="font-size: 13px;">
                        <i class="fas fa-desktop mr-1"></i> Slide ke-${slideCount}
                    </span>
                    <span class="text-muted small ml-1 d-none d-md-inline">Tipe: <b class="text-white label-tipe-ringkas">${tipe1Val}</b></span>
                </div>
                <div class="d-flex align-items-center flex-wrap" style="gap: 6px;">
                    <!-- Dropdown Pindah Langsung ke Urutan Tertentu -->
                    <div class="d-flex align-items-center px-2 py-1 rounded" style="background: rgba(0,0,0,0.35); border: 1px solid #4a4e69;">
                        <span class="text-warning small font-weight-bold mr-1" style="font-size: 11px;">
                            <i class="fas fa-exchange-alt mr-1"></i>Pindah ke:
                        </span>
                        <select class="custom-select custom-select-sm bg-dark text-warning border-0 font-weight-bold select-pindah-urutan" style="width: auto; min-width: 82px; height: 26px; padding: 0 6px; cursor: pointer;" onchange="pindahKeUrutan(this, this.value)" title="Pilih nomor slide untuk langsung pindah posisi">
                        </select>
                    </div>

                    <div class="btn-group btn-group-sm">
                        <button type="button" class="btn btn-outline-secondary" onclick="pindahSlide(this, -1)" title="Geser Slide Naik 1 Posisi">
                            <i class="fas fa-arrow-up"></i> Naik
                        </button>
                        <button type="button" class="btn btn-outline-secondary" onclick="pindahSlide(this, 1)" title="Geser Slide Turun 1 Posisi">
                            <i class="fas fa-arrow-down"></i> Turun
                        </button>
                        <button type="button" class="btn btn-outline-danger" onclick="hapusSlide(this)" title="Hapus Slide">
                            <i class="fas fa-trash"></i> Hapus
                        </button>
                    </div>
                </div>
            </div>

            <!-- LIVE PREVIEW JUDUL -->
            <div class="live-title-preview p-2 mb-3 rounded text-center" style="background: rgba(0,0,0,0.3); border: 1px dashed ${warnaJudulVal};">
                <div class="preview-judul font-weight-bold text-uppercase" style="color: ${warnaJudulVal}; font-size: 1.15rem; letter-spacing: 1.5px;">
                    ${judulVal || '(Judul Slide Belum Diisi)'}
                </div>
                <div class="preview-subjudul small mt-1 font-weight-bold" style="color: ${warnaSubVal}; letter-spacing: 1px; ${subjudulVal ? '' : 'display:none;'}">
                    ${subjudulVal || ''}
                </div>
            </div>

            <!-- INPUT JUDUL & LAYOUT -->
            <div class="row">
                <div class="col-md-8">
                    <div class="form-group">
                        <label class="text-white font-weight-bold">Judul Header Slide</label>
                        <input type="text" class="form-control judul-slide bg-dark text-white border-secondary" placeholder="Ketik Judul Slide..." value="${judulVal}" oninput="updateLiveJudul(this)">
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="form-group">
                        <label class="text-warning font-weight-bold">Layout Slide</label>
                        <select class="form-control layout-slide bg-dark text-white border-secondary font-weight-bold" onchange="aturLayout(this)">
                            <option value="1_kolom" ${layoutVal === '1_kolom' ? 'selected' : ''}>1 Kolom (Penuh)</option>
                            <option value="2_kolom" ${layoutVal === '2_kolom' ? 'selected' : ''}>2 Kolom (Kiri - Kanan)</option>
                        </select>
                    </div>
                </div>
            </div>

            <!-- 🔹 BOX KUSTOMISASI DESAIN & WARNA SLIDE -->
            <div class="p-3 mb-3 rounded" style="background-color: #171922; border: 1px solid #323647;">
                <div class="d-flex justify-content-between align-items-center mb-2 flex-wrap" style="gap: 5px;">
                    <span class="text-warning font-weight-bold" style="font-size: 13px;">
                        <i class="fas fa-palette mr-1"></i> Desain &amp; Warna Slide (Default &amp; Custom)
                    </span>
                    <button type="button" class="btn btn-xs btn-outline-secondary" onclick="resetWarnaSlide(this)">
                        <i class="fas fa-undo mr-1"></i> Reset Default Slide Ini
                    </button>
                </div>

                <div class="row align-items-end">
                    <!-- Warna Judul -->
                    <div class="col-md-3 col-6 mb-2">
                        <label class="text-muted small mb-1 d-block font-weight-bold">Warna Judul:</label>
                        <div class="d-flex align-items-center" style="gap: 5px;">
                            <input type="color" class="warna-judul-input" value="${warnaJudulVal}" style="width: 36px; height: 31px; border: 1px solid #555; border-radius: 4px; cursor: pointer; padding: 1px;" onchange="updateLiveWarna(this, 'judul')" title="Pilih Warna Judul Bebas">
                            <div class="btn-group btn-group-sm">
                                <button type="button" class="btn btn-xs btn-dark" style="color: #00d2ff;" onclick="pilihWarna(this, 'judul', '#00d2ff')" title="Cyan (Default)">●</button>
                                <button type="button" class="btn btn-xs btn-dark" style="color: #ffffff;" onclick="pilihWarna(this, 'judul', '#ffffff')" title="Putih">●</button>
                                <button type="button" class="btn btn-xs btn-dark" style="color: #ffc107;" onclick="pilihWarna(this, 'judul', '#ffc107')" title="Gold">●</button>
                                <button type="button" class="btn btn-xs btn-dark" style="color: #00e396;" onclick="pilihWarna(this, 'judul', '#00e396')" title="Hijau">●</button>
                                <button type="button" class="btn btn-xs btn-dark" style="color: #ff4560;" onclick="pilihWarna(this, 'judul', '#ff4560')" title="Merah">●</button>
                            </div>
                        </div>
                    </div>

                    <!-- Warna Subjudul -->
                    <div class="col-md-3 col-6 mb-2">
                        <label class="text-muted small mb-1 d-block font-weight-bold">Warna Subjudul/Catatan:</label>
                        <div class="d-flex align-items-center" style="gap: 5px;">
                            <input type="color" class="warna-subjudul-input" value="${warnaSubVal}" style="width: 36px; height: 31px; border: 1px solid #555; border-radius: 4px; cursor: pointer; padding: 1px;" onchange="updateLiveWarna(this, 'subjudul')" title="Pilih Warna Subjudul Bebas">
                            <div class="btn-group btn-group-sm">
                                <button type="button" class="btn btn-xs btn-dark" style="color: #94a3b8;" onclick="pilihWarna(this, 'subjudul', '#94a3b8')" title="Abu (Default)">●</button>
                                <button type="button" class="btn btn-xs btn-dark" style="color: #00d2ff;" onclick="pilihWarna(this, 'subjudul', '#00d2ff')" title="Cyan">●</button>
                                <button type="button" class="btn btn-xs btn-dark" style="color: #00e396;" onclick="pilihWarna(this, 'subjudul', '#00e396')" title="Hijau">●</button>
                                <button type="button" class="btn btn-xs btn-dark" style="color: #ffc107;" onclick="pilihWarna(this, 'subjudul', '#ffc107')" title="Kuning">●</button>
                            </div>
                        </div>
                    </div>

                    <!-- Background Slide -->
                    <div class="col-md-3 col-6 mb-2">
                        <label class="text-muted small mb-1 d-block font-weight-bold">Background Slide:</label>
                        <div class="d-flex align-items-center" style="gap: 5px;">
                            <select class="form-control form-control-sm bg-dark text-white border-secondary bg-slide-select" onchange="gantiBgSelect(this)">
                                <option value="" ${bgSelectVal === '' ? 'selected' : ''}>Default (Bawaan Tema)</option>
                                <option value="#0b131e" ${bgSelectVal === '#0b131e' ? 'selected' : ''}>Dark Charcoal</option>
                                <option value="#0f172a" ${bgSelectVal === '#0f172a' ? 'selected' : ''}>Midnight Navy</option>
                                <option value="#1e1b4b" ${bgSelectVal === '#1e1b4b' ? 'selected' : ''}>Deep Indigo</option>
                                <option value="#000000" ${bgSelectVal === '#000000' ? 'selected' : ''}>Pure Black</option>
                                <option value="custom" ${bgSelectVal === 'custom' ? 'selected' : ''}>Custom Color...</option>
                            </select>
                            <input type="color" class="warna-bg-input" value="${warnaBgVal || '#0b131e'}" style="width: 36px; height: 31px; border: 1px solid #555; border-radius: 4px; cursor: pointer; padding: 1px; ${bgSelectVal === 'custom' ? '' : 'display:none;'}" title="Pilih Warna Background Bebas">
                        </div>
                    </div>

                    <!-- Warna Teks Data/Tabel -->
                    <div class="col-md-3 col-6 mb-2">
                        <label class="text-muted small mb-1 d-block font-weight-bold">Warna Teks Tabel/Data:</label>
                        <div class="d-flex align-items-center" style="gap: 5px;">
                            <input type="color" class="warna-teks-input" value="${warnaTeksVal}" style="width: 36px; height: 31px; border: 1px solid #555; border-radius: 4px; cursor: pointer; padding: 1px;" title="Warna Teks Konten">
                            <span class="small text-muted ml-1 font-italic">Default: Putih</span>
                        </div>
                    </div>
                </div>

                <!-- Input Subjudul/Catatan -->
                <div class="mt-2">
                    <label class="text-muted small mb-1 d-block font-weight-bold">Subjudul / Catatan Keterangan Slide (Opsional):</label>
                    <input type="text" class="form-control form-control-sm subjudul-slide bg-dark text-white border-secondary" placeholder="Contoh: Periode Evaluasi, Target Tercapai, dll." value="${subjudulVal}" oninput="updateLiveSubjudul(this)">
                </div>
            </div>

            <!-- PILIHAN ISI KONTEN LAPORAN -->
            <div class="row">
                <div class="col-md-12 kolom-1">
                    <div class="form-group mb-0">
                        <label class="text-info label-k1 font-weight-bold">Isi Laporan Utama</label>
                        <select class="form-control tipe-slide bg-dark text-white border-secondary font-weight-bold" onchange="cekCustom(this)">
                            ${opsiLaporan}
                        </select>
                        ${customUI}
                    </div>
                </div>
                <div class="col-md-6 kolom-2" style="display: none;">
                    <div class="form-group mb-0">
                        <label class="text-info font-weight-bold">Isi Laporan Kolom Kanan</label>
                        <select class="form-control tipe-slide-2 bg-dark text-white border-secondary font-weight-bold" onchange="cekCustom(this)">
                            ${opsiLaporan}
                        </select>
                        ${customUI}
                    </div>
                </div>
            </div>
        `;

        document.getElementById('slide-container').appendChild(div);

        // 🔹 APLIKASIKAN DATA TERSIMPAN KE UI
        let selectLayout = div.querySelector('.layout-slide');
        aturLayout(selectLayout);

        let selectTipe1 = div.querySelector('.tipe-slide');
        selectTipe1.value = tipe1Val;
        cekCustom(selectTipe1);
        if (tipe1Val === 'custom_content' && data && data.custom1) {
            rebuildCanvas(div.querySelector('.kolom-1 .canvas-area'), data.custom1);
        }

        if (layoutVal === '2_kolom') {
            let selectTipe2 = div.querySelector('.tipe-slide-2');
            selectTipe2.value = tipe2Val;
            cekCustom(selectTipe2);
            if (tipe2Val === 'custom_content' && data && data.custom2) {
                rebuildCanvas(div.querySelector('.kolom-2 .canvas-area'), data.custom2);
            }
        }

        // Perbarui nomor urut dan opsi dropdown pindah slide
        updateNomorSemuaSlide();
    }

    // 🔹 INTERAKSI LIVE PREVIEW & WARNA
    function updateLiveJudul(input) {
        let slideItem = input.closest('.slide-item');
        let previewJudul = slideItem.querySelector('.preview-judul');
        previewJudul.innerText = input.value.trim() ? input.value : '(Judul Slide Belum Diisi)';
    }

    function updateLiveSubjudul(input) {
        let slideItem = input.closest('.slide-item');
        let previewSub = slideItem.querySelector('.preview-subjudul');
        if (input.value.trim()) {
            previewSub.innerText = input.value;
            previewSub.style.display = 'block';
        } else {
            previewSub.style.display = 'none';
        }
    }

    function updateLiveWarna(input, target) {
        let slideItem = input.closest('.slide-item');
        if (target === 'judul') {
            let previewBox = slideItem.querySelector('.live-title-preview');
            let previewJudul = slideItem.querySelector('.preview-judul');
            previewJudul.style.color = input.value;
            previewBox.style.borderColor = input.value;
        } else if (target === 'subjudul') {
            let previewSub = slideItem.querySelector('.preview-subjudul');
            previewSub.style.color = input.value;
        }
    }

    function pilihWarna(btn, target, hex) {
        let slideItem = btn.closest('.slide-item');
        if (target === 'judul') {
            let colorInput = slideItem.querySelector('.warna-judul-input');
            colorInput.value = hex;
            updateLiveWarna(colorInput, 'judul');
        } else if (target === 'subjudul') {
            let colorInput = slideItem.querySelector('.warna-subjudul-input');
            colorInput.value = hex;
            updateLiveWarna(colorInput, 'subjudul');
        }
    }

    function gantiBgSelect(select) {
        let parent = select.parentElement;
        let colorInput = parent.querySelector('.warna-bg-input');
        if (select.value === 'custom') {
            colorInput.style.display = 'inline-block';
        } else {
            colorInput.style.display = 'none';
            if (select.value !== '') {
                colorInput.value = select.value;
            }
        }
    }

    function resetWarnaSlide(btn) {
        let slideItem = btn.closest('.slide-item');
        slideItem.querySelector('.warna-judul-input').value = '#00d2ff';
        updateLiveWarna(slideItem.querySelector('.warna-judul-input'), 'judul');

        slideItem.querySelector('.warna-subjudul-input').value = '#94a3b8';
        updateLiveWarna(slideItem.querySelector('.warna-subjudul-input'), 'subjudul');

        let bgSelect = slideItem.querySelector('.bg-slide-select');
        bgSelect.value = '';
        gantiBgSelect(bgSelect);

        slideItem.querySelector('.warna-teks-input').value = '#ffffff';
    }

    // 🔹 TERAPKAN TEMA GLOBAL KE SEMUA SLIDE
    function terapkanTemaGlobal(warnaJudul, warnaSub, warnaBg) {
        if (typeof Swal !== 'undefined') {
            Swal.fire({
                title: 'Terapkan Tema Warna?',
                text: 'Tema warna ini akan diterapkan sebagai warna default ke semua slide saat ini.',
                icon: 'question',
                showCancelButton: true,
                confirmButtonColor: '#00d2ff',
                cancelButtonColor: '#6c757d',
                confirmButtonText: 'Ya, Terapkan!',
                cancelButtonText: 'Batal',
                background: '#242633',
                color: '#fff'
            }).then((res) => {
                if (res.isConfirmed) {
                    eksekusiTemaGlobal(warnaJudul, warnaSub, warnaBg);
                }
            });
        } else {
            if (confirm('Terapkan warna tema ini ke semua slide?')) {
                eksekusiTemaGlobal(warnaJudul, warnaSub, warnaBg);
            }
        }
    }

    function eksekusiTemaGlobal(warnaJudul, warnaSub, warnaBg) {
        document.querySelectorAll('.slide-item').forEach(slideItem => {
            let inputJudul = slideItem.querySelector('.warna-judul-input');
            if (inputJudul) {
                inputJudul.value = warnaJudul;
                updateLiveWarna(inputJudul, 'judul');
            }
            let inputSub = slideItem.querySelector('.warna-subjudul-input');
            if (inputSub) {
                inputSub.value = warnaSub;
                updateLiveWarna(inputSub, 'subjudul');
            }
            let bgSelect = slideItem.querySelector('.bg-slide-select');
            if (bgSelect) {
                bgSelect.value = warnaBg;
                gantiBgSelect(bgSelect);
            }
        });
        if (typeof Swal !== 'undefined') {
            Swal.fire({
                icon: 'success',
                title: 'Tema Diterapkan!',
                timer: 1200,
                showConfirmButton: false,
                background: '#242633',
                color: '#fff'
            });
        }
    }

    // 🔹 PINDAH URUTAN SLIDE (NAIK / TURUN 1 TINGKAT)
    function pindahSlide(btn, dir) {
        let slideItem = btn.closest('.slide-item');
        if (dir === -1 && slideItem.previousElementSibling) {
            slideItem.parentNode.insertBefore(slideItem, slideItem.previousElementSibling);
            updateNomorSemuaSlide();
            slideItem.scrollIntoView({ behavior: 'smooth', block: 'center' });
        } else if (dir === 1 && slideItem.nextElementSibling) {
            slideItem.parentNode.insertBefore(slideItem.nextElementSibling, slideItem);
            updateNomorSemuaSlide();
            slideItem.scrollIntoView({ behavior: 'smooth', block: 'center' });
        }
    }

    // 🔹 PINDAH LANGSUNG KE URUTAN TERTENTU (MISAL DARI 15 KE 7)
    function pindahKeUrutan(select, targetNomor) {
        targetNomor = parseInt(targetNomor);
        let slideItem = select.closest('.slide-item');
        let slides = Array.from(document.querySelectorAll('.slide-item'));
        let currentIndex = slides.indexOf(slideItem) + 1;

        if (isNaN(targetNomor) || targetNomor === currentIndex || targetNomor < 1 || targetNomor > slides.length) {
            return;
        }

        let targetEl = slides[targetNomor - 1];
        if (targetNomor < currentIndex) {
            targetEl.parentNode.insertBefore(slideItem, targetEl);
        } else {
            targetEl.parentNode.insertBefore(slideItem, targetEl.nextSibling);
        }

        updateNomorSemuaSlide();

        // Highlight visual & scroll ke posisi baru
        slideItem.style.transition = 'all 0.4s ease';
        slideItem.style.boxShadow = '0 0 25px #00d2ff, 0 0 45px rgba(0, 210, 255, 0.5)';
        slideItem.style.borderColor = '#00d2ff !important';

        setTimeout(() => {
            slideItem.scrollIntoView({ behavior: 'smooth', block: 'center' });
        }, 50);

        setTimeout(() => {
            slideItem.style.boxShadow = '';
            slideItem.style.borderColor = '#3b3f4f !important';
        }, 2200);

        if (typeof Swal !== 'undefined') {
            const Toast = Swal.mixin({
                toast: true,
                position: 'top-end',
                showConfirmButton: false,
                timer: 2000,
                timerProgressBar: true,
                background: '#242633',
                color: '#fff'
            });
            Toast.fire({
                icon: 'success',
                title: `Slide dipindahkan dari ke-${currentIndex} ke posisi ke-${targetNomor}!`
            });
        }
    }

    // 🔹 UPDATE NOMOR BADGE DAN DROPDOWN DI SEMUA SLIDE
    function updateNomorSemuaSlide() {
        let slides = document.querySelectorAll('.slide-item');
        let total = slides.length;
        slides.forEach((item, index) => {
            let nomor = index + 1;
            let badge = item.querySelector('.slide-badge-number');
            if (badge) {
                badge.innerHTML = `<i class="fas fa-desktop mr-1"></i> Slide ke-${nomor}`;
            }

            let selectPindah = item.querySelector('.select-pindah-urutan');
            if (selectPindah) {
                let optionsHtml = '';
                for (let i = 1; i <= total; i++) {
                    optionsHtml += `<option value="${i}" ${i === nomor ? 'selected' : ''}>Ke-${i}</option>`;
                }
                selectPindah.innerHTML = optionsHtml;
            }
        });
    }

    // 🔹 MODAL RINGKASAN URUTAN SLIDE (BISA UBAH URUTAN DARI TABEL DAFTAR)
    function bukaModalUrutanSlide() {
        let slides = Array.from(document.querySelectorAll('.slide-item'));
        if (slides.length === 0) {
            if (typeof Swal !== 'undefined') {
                Swal.fire({
                    icon: 'info',
                    title: 'Belum Ada Slide',
                    text: 'Silakan tambahkan slide terlebih dahulu.',
                    background: '#242633',
                    color: '#fff'
                });
            } else {
                alert('Belum ada slide.');
            }
            return;
        }

        let html = `
            <div class="text-left" style="max-height: 450px; overflow-y: auto;">
                <p class="text-muted small mb-2"><i class="fas fa-info-circle mr-1 text-info"></i> Pilih nomor tujuan di kolom "Pindah Ke" untuk langsung memindahkan posisi slide.</p>
                <table class="table table-sm table-dark table-striped text-sm mb-0">
                    <thead style="background: #151722; position: sticky; top: 0; z-index: 2;">
                        <tr>
                            <th style="width: 45px;" class="text-center">No</th>
                            <th>Judul Header Slide</th>
                            <th style="width: 140px;">Tipe Laporan</th>
                            <th style="width: 110px;" class="text-center">Pindah Ke</th>
                        </tr>
                    </thead>
                    <tbody>`;

        slides.forEach((item, idx) => {
            let no = idx + 1;
            let judul = item.querySelector('.judul-slide').value.trim() || '<i class="text-muted">(Tanpa Judul)</i>';
            let tipeSelect = item.querySelector('.tipe-slide');
            let tipeText = tipeSelect && tipeSelect.options[tipeSelect.selectedIndex] ? tipeSelect.options[tipeSelect.selectedIndex].text : (tipeSelect ? tipeSelect.value : '-');
            let options = '';
            for (let i = 1; i <= slides.length; i++) {
                options += `<option value="${i}" ${i === no ? 'selected' : ''}>Ke-${i}</option>`;
            }

            html += `<tr>
                <td class="text-center align-middle font-weight-bold text-info" style="font-size: 14px;">#${no}</td>
                <td class="align-middle"><b class="text-white">${judul}</b></td>
                <td class="align-middle"><span class="badge badge-secondary">${tipeText}</span></td>
                <td class="align-middle text-center">
                    <select class="custom-select custom-select-sm bg-dark text-warning border-secondary font-weight-bold" onchange="modalPindahUrutan(${no}, this.value)">
                        ${options}
                    </select>
                </td>
            </tr>`;
        });

        html += `</tbody></table></div>`;

        if (typeof Swal !== 'undefined') {
            Swal.fire({
                title: '<i class="fas fa-list-ol mr-2 text-info"></i> Pengaturan Urutan Slide',
                html: html,
                width: '720px',
                showCloseButton: true,
                showConfirmButton: false,
                background: '#242633',
                color: '#fff'
            });
        }
    }

    function modalPindahUrutan(fromIndex, toIndex) {
        toIndex = parseInt(toIndex);
        if (toIndex === fromIndex) return;

        let slides = Array.from(document.querySelectorAll('.slide-item'));
        let slideItem = slides[fromIndex - 1];
        let targetEl = slides[toIndex - 1];

        if (toIndex < fromIndex) {
            targetEl.parentNode.insertBefore(slideItem, targetEl);
        } else {
            targetEl.parentNode.insertBefore(slideItem, targetEl.nextSibling);
        }

        updateNomorSemuaSlide();
        bukaModalUrutanSlide(); // Re-render modal table with updated numbers
    }

    function aturLayout(selectElement) {
        let parentRow = selectElement.closest('.slide-item');
        let kol1 = parentRow.querySelector('.kolom-1');
        let kol2 = parentRow.querySelector('.kolom-2');
        let labelK1 = parentRow.querySelector('.label-k1');

        if (selectElement.value === '2_kolom') {
            kol1.className = 'col-md-6 kolom-1';
            labelK1.innerText = "Isi Kolom Kiri";
            kol2.style.display = 'block';
        } else {
            kol1.className = 'col-md-12 kolom-1';
            labelK1.innerText = "Isi Laporan Utama";
            kol2.style.display = 'none';
        }
    }

    function cekCustom(selectElem) {
        let parentCol = selectElem.closest('.kolom-1, .kolom-2');
        let settingsDiv = parentCol ? parentCol.querySelector('.custom-settings') : null;
        if (settingsDiv) {
            settingsDiv.style.display = (selectElem.value === 'custom_content') ? 'block' : 'none';
        }
        let slideItem = selectElem.closest('.slide-item');
        let labelRingkas = slideItem.querySelector('.label-tipe-ringkas');
        if (labelRingkas) {
            labelRingkas.innerText = selectElem.value;
        }
    }

    // 🔹 FUNGSI HAPUS SLIDE
    function hapusSlide(btn) {
        const doRemove = () => {
            btn.closest('.slide-item').remove();
            updateNomorSemuaSlide();
        };

        if (typeof Swal !== 'undefined') {
            Swal.fire({
                title: 'Hapus slide ini?',
                text: "Slide yang dihapus tidak dapat dikembalikan.",
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#dc3545',
                cancelButtonColor: '#6c757d',
                confirmButtonText: '<i class="fas fa-trash"></i> Ya, Hapus',
                cancelButtonText: 'Batal',
                background: '#242633',
                color: '#fff'
            }).then((result) => {
                if (result.isConfirmed) {
                    doRemove();
                    Swal.fire({
                        title: 'Dihapus!',
                        text: 'Slide berhasil dihapus.',
                        icon: 'success',
                        background: '#242633',
                        color: '#fff',
                        timer: 1200,
                        showConfirmButton: false
                    });
                }
            });
        } else {
            if (confirm('Yakin ingin menghapus slide ini?')) {
                doRemove();
            }
        }
    }

    // 🔹 ENGINE PEMBANGUN ULANG KANVAS (DARI DATABASE)
    function rebuildCanvas(canvasArea, elementsData) {
        if (!elementsData) return;

        let controls = `
            <div class="el-controls" style="position:absolute; top:-15px; right:-15px; display:flex; gap:3px; z-index:99;">
                <span title="Perbesar" style="background:#28a745; color:white; border-radius:50%; width:22px; height:22px; text-align:center; line-height:22px; cursor:pointer; font-size:14px; font-weight:bold; box-shadow:0 2px 4px rgba(0,0,0,0.5);" onclick="resizeEl(this, 1)">+</span>
                <span title="Perkecil" style="background:#ffc107; color:black; border-radius:50%; width:22px; height:22px; text-align:center; line-height:22px; cursor:pointer; font-size:14px; font-weight:bold; box-shadow:0 2px 4px rgba(0,0,0,0.5);" onclick="resizeEl(this, -1)">-</span>
                <span title="Hapus" style="background:#dc3545; color:white; border-radius:50%; width:22px; height:22px; text-align:center; line-height:22px; cursor:pointer; font-size:12px; font-weight:bold; box-shadow:0 2px 4px rgba(0,0,0,0.5);" onclick="this.parentElement.parentElement.remove()">X</span>
            </div>`;

        elementsData.forEach(elData => {
            let el = document.createElement('div');
            el.className = 'canvas-element';
            el.dataset.type = elData.type;
            el.dataset.top = elData.top;
            el.dataset.left = elData.left;
            el.style.position = 'absolute';
            el.style.top = elData.top + '%';
            el.style.left = elData.left + '%';
            el.style.cursor = 'move';
            el.style.border = '1px dashed rgba(255,255,255,0.4)';
            el.style.padding = '10px';
            el.style.zIndex = '10';

            if (elData.type === 'text') {
                el.dataset.raw = elData.content;
                el.dataset.color = elData.color;
                el.dataset.size = elData.size;
                el.style.color = elData.color;
                el.style.fontSize = (elData.size / 2) + 'px';
                el.style.fontWeight = 'bold';
                let textHtml = elData.content.replace(/\n/g, '<br>');
                el.innerHTML = controls + `<div class="el-content">${textHtml}</div>`;
            } else {
                el.dataset.content = elData.content;
                el.dataset.width = elData.width;
                el.innerHTML = controls + `<img class="el-content" src="${elData.content}" style="width:${elData.width/2}px; pointer-events:none; border-radius:5px;">`;
            }

            canvasArea.appendChild(el);
            makeDraggable(el, canvasArea);
        });
    }

    // 🔹 ENGINE DRAG, DROP, DAN RESIZE
    function addCanvasElement(btn, type) {
        let parent = btn.closest('.custom-settings');
        let canvas = parent.querySelector('.canvas-area');

        let el = document.createElement('div');
        el.className = 'canvas-element';
        el.dataset.type = type;
        el.dataset.top = "10";
        el.dataset.left = "10";
        el.style.position = 'absolute';
        el.style.top = '10%';
        el.style.left = '10%';
        el.style.cursor = 'move';
        el.style.border = '1px dashed rgba(255,255,255,0.4)';
        el.style.padding = '10px';
        el.style.zIndex = '10';

        let controls = `
            <div class="el-controls" style="position:absolute; top:-15px; right:-15px; display:flex; gap:3px; z-index:99;">
                <span title="Perbesar" style="background:#28a745; color:white; border-radius:50%; width:22px; height:22px; text-align:center; line-height:22px; cursor:pointer; font-size:14px; font-weight:bold; box-shadow:0 2px 4px rgba(0,0,0,0.5);" onclick="resizeEl(this, 1)">+</span>
                <span title="Perkecil" style="background:#ffc107; color:black; border-radius:50%; width:22px; height:22px; text-align:center; line-height:22px; cursor:pointer; font-size:14px; font-weight:bold; box-shadow:0 2px 4px rgba(0,0,0,0.5);" onclick="resizeEl(this, -1)">-</span>
                <span title="Hapus" style="background:#dc3545; color:white; border-radius:50%; width:22px; height:22px; text-align:center; line-height:22px; cursor:pointer; font-size:12px; font-weight:bold; box-shadow:0 2px 4px rgba(0,0,0,0.5);" onclick="this.parentElement.parentElement.remove()">X</span>
            </div>`;

        if (type === 'text') {
            let textRaw = parent.querySelector('.dt-text').value;
            if (!textRaw) {
                alert("Isi teksnya dulu bro!");
                return;
            }

            let textHtml = textRaw.replace(/\n/g, '<br>');
            let color = parent.querySelector('.dt-color').value;
            let size = parseInt(parent.querySelector('.dt-size').value) || 32;

            el.dataset.raw = textRaw;
            el.dataset.color = color;
            el.dataset.size = size;

            el.style.color = color;
            el.style.fontSize = (size / 2) + 'px';
            el.style.fontWeight = 'bold';
            el.innerHTML = controls + `<div class="el-content">${textHtml}</div>`;

            canvas.appendChild(el);
            makeDraggable(el, canvas);
            parent.querySelector('.dt-text').value = '';

        } else {
            let fileInput = parent.querySelector('.dt-file');
            let selectImg = parent.querySelector('.dt-select-img').value;
            let width = parseInt(parent.querySelector('.dt-width').value) || 200;

            if (fileInput.files && fileInput.files.length > 0) {
                let file = fileInput.files[0];
                let reader = new FileReader();
                reader.onload = function(e) {
                    let base64Image = e.target.result;
                    el.dataset.content = base64Image;
                    el.dataset.width = width;
                    el.innerHTML = controls + `<img class="el-content" src="${base64Image}" style="width:${width/2}px; pointer-events:none; border-radius:5px;">`;
                    canvas.appendChild(el);
                    makeDraggable(el, canvas);
                    fileInput.value = '';
                    parent.querySelector('.dt-select-img').value = '';
                }
                reader.readAsDataURL(file);
            } else if (selectImg !== '') {
                el.dataset.content = selectImg;
                el.dataset.width = width;
                el.innerHTML = controls + `<img class="el-content" src="${selectImg}" style="width:${width/2}px; pointer-events:none; border-radius:5px;">`;
                canvas.appendChild(el);
                makeDraggable(el, canvas);
                parent.querySelector('.dt-select-img').value = '';
            } else {
                alert("Pilih gambar dari server ATAU upload file dari laptop lu bro!");
                return;
            }
        }
    }

    function resizeEl(btn, dir) {
        let el = btn.closest('.canvas-element');
        if (el.dataset.type === 'text') {
            let currentSize = parseInt(el.dataset.size);
            let newSize = currentSize + (dir * 6);
            if (newSize < 10) newSize = 10;
            el.dataset.size = newSize;
            el.style.fontSize = (newSize / 2) + 'px';
        } else {
            let currentWidth = parseInt(el.dataset.width);
            let newWidth = currentWidth + (dir * 40);
            if (newWidth < 50) newWidth = 50;
            el.dataset.width = newWidth;
            el.querySelector('img').style.width = (newWidth / 2) + 'px';
        }
    }

    function makeDraggable(elmnt, canvasArea) {
        let pos1 = 0,
            pos2 = 0,
            pos3 = 0,
            pos4 = 0;
        elmnt.onmousedown = dragMouseDown;

        function dragMouseDown(e) {
            if (e.target.closest('.el-controls')) return;
            e.preventDefault();
            pos3 = e.clientX;
            pos4 = e.clientY;
            document.onmouseup = closeDragElement;
            document.onmousemove = elementDrag;
        }

        function elementDrag(e) {
            e.preventDefault();
            pos1 = pos3 - e.clientX;
            pos2 = pos4 - e.clientY;
            pos3 = e.clientX;
            pos4 = e.clientY;
            elmnt.style.top = (elmnt.offsetTop - pos2) + "px";
            elmnt.style.left = (elmnt.offsetLeft - pos1) + "px";
        }

        function closeDragElement() {
            document.onmouseup = null;
            document.onmousemove = null;
            let topPct = (elmnt.offsetTop / canvasArea.offsetHeight) * 100;
            let leftPct = (elmnt.offsetLeft / canvasArea.offsetWidth) * 100;
            elmnt.dataset.top = topPct;
            elmnt.dataset.left = leftPct;
        }
    }

    // 🔹 SIAPKAN DATA JSON LENGKAP DENGAN WARNA & SUBJUDUL
    function siapkanData() {
        let slidesData = [];
        document.querySelectorAll('.slide-item').forEach(item => {
            let layout = item.querySelector('.layout-slide').value;
            let tipe1 = item.querySelector('.tipe-slide').value;

            // Ambil data warna & subjudul
            let warnaJudul = item.querySelector('.warna-judul-input') ? item.querySelector('.warna-judul-input').value : '#00d2ff';
            let warnaSub = item.querySelector('.warna-subjudul-input') ? item.querySelector('.warna-subjudul-input').value : '#94a3b8';
            let bgSelect = item.querySelector('.bg-slide-select') ? item.querySelector('.bg-slide-select').value : '';
            let bgInput = item.querySelector('.warna-bg-input') ? item.querySelector('.warna-bg-input').value : '';
            let warnaBg = (bgSelect === 'custom') ? bgInput : bgSelect;
            let warnaTeks = item.querySelector('.warna-teks-input') ? item.querySelector('.warna-teks-input').value : '#ffffff';
            let subjudul = item.querySelector('.subjudul-slide') ? item.querySelector('.subjudul-slide').value.trim() : '';

            let slideObj = {
                judul: item.querySelector('.judul-slide').value.trim(),
                subjudul: subjudul,
                warna_judul: warnaJudul,
                warna_subjudul: warnaSub,
                warna_bg: warnaBg,
                warna_teks: warnaTeks,
                layout: layout,
                tipe: tipe1
            };

            if (tipe1 === 'custom_content') {
                let els = [];
                let cArea = item.querySelector('.kolom-1 .canvas-area');
                if (cArea) {
                    cArea.querySelectorAll('.canvas-element').forEach(el => {
                        els.push({
                            type: el.dataset.type,
                            content: (el.dataset.type === 'text') ? el.dataset.raw : el.dataset.content,
                            color: el.dataset.color,
                            size: el.dataset.size,
                            width: el.dataset.width,
                            top: el.dataset.top,
                            left: el.dataset.left
                        });
                    });
                }
                slideObj.custom1 = els;
            }

            if (layout === '2_kolom') {
                let tipe2 = item.querySelector('.tipe-slide-2').value;
                slideObj.tipe2 = tipe2;
                if (tipe2 === 'custom_content') {
                    let els = [];
                    let cArea2 = item.querySelector('.kolom-2 .canvas-area');
                    if (cArea2) {
                        cArea2.querySelectorAll('.canvas-element').forEach(el => {
                            els.push({
                                type: el.dataset.type,
                                content: (el.dataset.type === 'text') ? el.dataset.raw : el.dataset.content,
                                color: el.dataset.color,
                                size: el.dataset.size,
                                width: el.dataset.width,
                                top: el.dataset.top,
                                left: el.dataset.left
                            });
                        });
                    }
                    slideObj.custom2 = els;
                }
            }
            slidesData.push(slideObj);
        });
        document.getElementById('data_json').value = JSON.stringify(slidesData);
        return slidesData;
    }

    // 🔹 SIMPAN DESAIN VIA AJAX BIAR HALAMAN TIDAK TERLEMPAR KE ATAS
    function simpanDesainViaAjax() {
        siapkanData();
        let jsonData = document.getElementById('data_json').value;

        if (window.jQuery) {
            $.ajax({
                url: 'report_spi/save_desain.php',
                type: 'POST',
                headers: { 'X-Requested-With': 'XMLHttpRequest' },
                data: { data_json: jsonData },
                dataType: 'json',
                beforeSend: function() {
                    if (typeof Swal !== 'undefined') {
                        Swal.fire({
                            title: 'Menyimpan Desain...',
                            text: 'Mohon tunggu sebentar',
                            allowOutsideClick: false,
                            background: '#242633',
                            color: '#fff',
                            didOpen: () => {
                                Swal.showLoading();
                            }
                        });
                    }
                },
                success: function(res) {
                    if (res && res.status === 'success') {
                        if (typeof Swal !== 'undefined') {
                            Swal.fire({
                                icon: 'success',
                                title: 'Berhasil Disimpan!',
                                text: res.message || 'Desain dan konfigurasi warna slide tersimpan.',
                                timer: 1800,
                                showConfirmButton: false,
                                background: '#242633',
                                color: '#fff'
                            });
                        } else {
                            alert(res.message);
                        }
                    } else {
                        if (typeof Swal !== 'undefined') {
                            Swal.fire({
                                icon: 'error',
                                title: 'Gagal Menyimpan!',
                                text: (res && res.message) ? res.message : 'Terjadi kesalahan.',
                                background: '#242633',
                                color: '#fff'
                            });
                        } else {
                            alert(res ? res.message : 'Terjadi kesalahan.');
                        }
                    }
                },
                error: function(err) {
                    // Fallback ke submit form biasa jika AJAX diblokir
                    document.getElementById('formDesain').submit();
                }
            });
        } else {
            document.getElementById('formDesain').submit();
        }
    }

    // 🔹 INIT: LOAD DATA LAMA JIKA ADA, ATAU BIKIN SLIDE KOSONG
    if (savedSlides && savedSlides.length > 0) {
        savedSlides.forEach(slide => {
            tambahSlide(slide);
        });
    } else {
        tambahSlide();
    }
    updateNomorSemuaSlide();
</script>
