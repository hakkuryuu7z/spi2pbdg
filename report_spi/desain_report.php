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

<div class="card" style="background-color: #2b2d3c; color: white; border: 1px solid #3b3f4f;">
    <div class="card-header bg-info d-flex justify-content-between align-items-center">
        <h3 class="card-title m-0 font-weight-bold text-white"><i class="fas fa-paint-brush mr-2"></i> Canva Style - Editor Slide</h3>
    </div>
    <div class="card-body">
        <form action="report_spi/save_desain.php" method="POST" id="formDesain">
            <div id="slide-container"></div>
            <button type="button" class="btn btn-outline-info mt-2 font-weight-bold" onclick="tambahSlide()">
                <i class="fas fa-plus mr-1"></i> Tambah Slide Baru
            </button>
            <hr style="border-color: #4f5962;">
            <textarea name="data_json" id="data_json" style="display:none;"></textarea>
            <button type="submit" class="btn btn-success font-weight-bold btn-block" style="font-size: 1.1rem; box-shadow: 0 4px 10px rgba(40, 167, 69, 0.4);" onclick="siapkanData()">
                <i class="fas fa-save mr-1"></i> Simpan Desain Presentasi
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

    // 🔹 FUNGSI TAMBAH SLIDE (Bisa menerima data tersimpan)
    function tambahSlide(data = null) {
        slideCount++;

        // Cek apakah ada data tersimpan
        let judulVal = data && data.judul ? data.judul : '';
        let layoutVal = data && data.layout ? data.layout : '1_kolom';
        let tipe1Val = data && data.tipe ? data.tipe : 'cover';
        let tipe2Val = data && data.tipe2 ? data.tipe2 : 'cover';

        const div = document.createElement('div');
        div.className = 'border p-3 mb-3 slide-item rounded shadow-sm';
        div.style.backgroundColor = '#242633';
        div.style.borderColor = '#3b3f4f !important';

        div.innerHTML = `
            <div class="d-flex justify-content-between align-items-center mb-3 border-bottom pb-2" style="border-color: #3b3f4f !important;">
                <h5 class="text-info font-weight-bold m-0"><i class="fas fa-desktop mr-2"></i> Slide ke-${slideCount}</h5>
                <button type="button" class="btn btn-sm btn-outline-danger" onclick="hapusSlide(this)"><i class="fas fa-trash"></i> Hapus</button>
            </div>
            <div class="row">
                <div class="col-md-8">
                    <div class="form-group">
                        <label class="text-white">Judul Header Slide (Opsional)</label>
                        <input type="text" class="form-control judul-slide bg-dark text-white border-secondary" placeholder="Ketik Judul Slide..." value="${judulVal}">
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="form-group">
                        <label class="text-warning">Layout Slide</label>
                        <select class="form-control layout-slide bg-dark text-white border-secondary font-weight-bold" onchange="aturLayout(this)">
                            <option value="1_kolom" ${layoutVal === '1_kolom' ? 'selected' : ''}>1 Kolom (Penuh)</option>
                            <option value="2_kolom" ${layoutVal === '2_kolom' ? 'selected' : ''}>2 Kolom (Kiri - Kanan)</option>
                        </select>
                    </div>
                </div>
            </div>
            <div class="row">
                <div class="col-md-12 kolom-1">
                    <div class="form-group mb-0">
                        <label class="text-info label-k1">Isi Laporan Utama</label>
                        <select class="form-control tipe-slide bg-dark text-white border-secondary" onchange="cekCustom(this)">
                            ${opsiLaporan}
                        </select>
                        ${customUI}
                    </div>
                </div>
                <div class="col-md-6 kolom-2" style="display: none;">
                    <div class="form-group mb-0">
                        <label class="text-info">Isi Laporan Kolom Kanan</label>
                        <select class="form-control tipe-slide-2 bg-dark text-white border-secondary" onchange="cekCustom(this)">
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
        // Kalau custom, bangun ulang kanvasnya!
        if (tipe1Val === 'custom_content' && data && data.custom1) {
            rebuildCanvas(div.querySelector('.kolom-1 .canvas-area'), data.custom1);
        }

        if (layoutVal === '2_kolom') {
            let selectTipe2 = div.querySelector('.tipe-slide-2');
            selectTipe2.value = tipe2Val;
            cekCustom(selectTipe2);
            // Kalau custom, bangun ulang kanvasnya!
            if (tipe2Val === 'custom_content' && data && data.custom2) {
                rebuildCanvas(div.querySelector('.kolom-2 .canvas-area'), data.custom2);
            }
        }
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
        let settingsDiv = selectElem.parentElement.querySelector('.custom-settings');
        settingsDiv.style.display = (selectElem.value === 'custom_content') ? 'block' : 'none';
    }

    // 🔹 FUNGSI HAPUS SLIDE DENGAN SWEETALERT2
    function hapusSlide(btn) {
        Swal.fire({
            title: 'Yakin mau hapus slide ini?',
            text: "Slide yang dihapus nggak bisa dikembalikan lho!",
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#dc3545', // Warna merah ala danger
            cancelButtonColor: '#6c757d', // Warna abu-abu ala secondary
            confirmButtonText: '<i class="fas fa-trash"></i> Ya, Hapus!',
            cancelButtonText: 'Batal',
            background: '#2b2d3c', // Biar nyambung sama tema dark lu
            color: '#fff'
        }).then((result) => {
            if (result.isConfirmed) {
                // Eksekusi hapus elemen HTML-nya
                btn.closest('.slide-item').remove();

                // Munculin notif kecil kalau sukses
                Swal.fire({
                    title: 'Dihapus!',
                    text: 'Slide berhasil dibuang.',
                    icon: 'success',
                    background: '#2b2d3c',
                    color: '#fff',
                    timer: 1500,
                    showConfirmButton: false
                });
            }
        });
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

    function siapkanData() {
        let slidesData = [];
        document.querySelectorAll('.slide-item').forEach(item => {
            let layout = item.querySelector('.layout-slide').value;
            let tipe1 = item.querySelector('.tipe-slide').value;

            let slideObj = {
                judul: item.querySelector('.judul-slide').value,
                layout: layout,
                tipe: tipe1
            };

            if (tipe1 === 'custom_content') {
                let els = [];
                item.querySelector('.kolom-1 .canvas-area').querySelectorAll('.canvas-element').forEach(el => {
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
                slideObj.custom1 = els;
            }

            if (layout === '2_kolom') {
                let tipe2 = item.querySelector('.tipe-slide-2').value;
                slideObj.tipe2 = tipe2;
                if (tipe2 === 'custom_content') {
                    let els = [];
                    item.querySelector('.kolom-2 .canvas-area').querySelectorAll('.canvas-element').forEach(el => {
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
                    slideObj.custom2 = els;
                }
            }
            slidesData.push(slideObj);
        });
        document.getElementById('data_json').value = JSON.stringify(slidesData);
    }

    // 🔹 INIT: LOAD DATA LAMA JIKA ADA, ATAU BIKIN SLIDE KOSONG
    if (savedSlides && savedSlides.length > 0) {
        savedSlides.forEach(slide => {
            tambahSlide(slide);
        });
    } else {
        tambahSlide();
    }
</script>