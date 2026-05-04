<div class="card">
    <div class="card-header bg-primary d-flex justify-content-between align-items-center">
        <h3 class="card-title m-0"><i class="fas fa-sliders-h mr-2"></i> Desain Slide Presentasi</h3>
    </div>
    <div class="card-body">
        <form action="report_spi/save_desain.php" method="POST" id="formDesain">

            <!-- Wadah untuk slide-slide yang ditambahkan -->
            <div id="slide-container"></div>

            <button type="button" class="btn btn-info mt-2 font-weight-bold" onclick="tambahSlide()">
                <i class="fas fa-plus mr-1"></i> Tambah Slide Baru
            </button>
            <hr style="border-color: #4f5962;">

            <textarea name="data_json" id="data_json" style="display:none;"></textarea>

            <button type="submit" class="btn btn-success font-weight-bold btn-block" style="font-size: 1.1rem;" onclick="siapkanData()">
                <i class="fas fa-save mr-1"></i> Simpan Desain Presentasi
            </button>
        </form>
    </div>
</div>

<script>
    let slideCount = 0;

    // 🔹 Daftar Semua Laporan di Dashboard (Bisa dipanggil berulang)
    const opsiLaporan = `
        <option value="cover">Halaman Judul (Cover)</option>
        
        <optgroup label="Laporan Dasar & Peta">
            <option value="grafik_pie">Grafik Pie (Penyebaran Member)</option>
            <option value="map_member">Peta Penyebaran Member (Per Salesman)</option>
            <option value="member_kecamatan">Tabel Member Per Kecamatan</option>
            <option value="sales_kecamatan">Tabel Sales Member Kecamatan</option>
            <option value="variabel_transaksi">Tabel Variabel Transaksi</option>
        </optgroup>

        <optgroup label="Laporan Growth & Chart">
            <option value="chart_kumulatif">Grafik Member Kumulatif</option>
            <option value="chart_aktif_belanja">Grafik Member Aktif vs Belanja</option>
            <option value="chart_sales_growth">Grafik Sales Netto & Growth</option>
            <option value="chart_margin_growth">Grafik Margin & Growth</option>
            <option value="chart_apm_growth">Grafik APM & Growth</option>
            <option value="chart_spd_growth">Grafik SPD & Growth</option>
            <option value="chart_rekap_pb">Grafik Total PB Masuk</option>
        </optgroup>

        <optgroup label="Laporan Ekspedisi & Produk">
            <option value="rekap_pb">Tabel Rekap Total PB Masuk</option>
            <option value="komparasi_cod_adt">Tabel Komparasi COD vs ADT</option>
            <option value="sales_dept">Tabel Komparasi Sales Per Departemen</option>
            <option value="produk_naik_turun">Tabel Top Item Naik & Turun Per Kategori</option>
        </optgroup>
    `;

    // 🔹 Fungsi Tambah Slide ke Layar
    function tambahSlide() {
        slideCount++;
        const div = document.createElement('div');
        div.className = 'border p-3 mb-3 slide-item rounded shadow-sm';
        div.style.backgroundColor = '#2b2d3c'; // Warna background card dark
        div.style.borderColor = '#3b3f4f !important';

        div.innerHTML = `
            <div class="d-flex justify-content-between align-items-center mb-3 border-bottom pb-2" style="border-color: #3b3f4f !important;">
                <h5 class="text-info font-weight-bold m-0"><i class="fas fa-desktop mr-2"></i> Slide ke-${slideCount}</h5>
                <button type="button" class="btn btn-sm btn-outline-danger" onclick="hapusSlide(this)">
                    <i class="fas fa-trash"></i> Hapus
                </button>
            </div>
            
            <div class="row">
                <div class="col-md-8">
                    <div class="form-group">
                        <label class="text-white">Judul Slide (Opsional)</label>
                        <input type="text" class="form-control judul-slide bg-dark text-white border-secondary" placeholder="Contoh: RAKOR SPI MAJALENGKA">
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="form-group">
                        <label class="text-warning">Layout Slide</label>
                        <select class="form-control layout-slide bg-dark text-white border-secondary font-weight-bold" onchange="aturLayout(this)">
                            <option value="1_kolom">1 Kolom (Penuh)</option>
                            <option value="2_kolom">2 Kolom (Kiri - Kanan)</option>
                        </select>
                    </div>
                </div>
            </div>

            <div class="row">
                <!-- Pilihan Laporan 1 (Kiri / Penuh) -->
                <div class="col-md-12 kolom-1">
                    <div class="form-group mb-0">
                        <label class="text-info label-k1">Isi Laporan Utama</label>
                        <select class="form-control tipe-slide bg-dark text-white border-secondary">
                            ${opsiLaporan}
                        </select>
                    </div>
                </div>

                <!-- Pilihan Laporan 2 (Kanan) - Default Hidden -->
                <div class="col-md-6 kolom-2" style="display: none;">
                    <div class="form-group mb-0">
                        <label class="text-info">Isi Laporan Kolom Kanan</label>
                        <select class="form-control tipe-slide-2 bg-dark text-white border-secondary">
                            ${opsiLaporan}
                        </select>
                    </div>
                </div>
            </div>
        `;
        document.getElementById('slide-container').appendChild(div);
    }

    // 🔹 Fungsi Atur Tampilan Grid (1 Kolom vs 2 Kolom)
    function aturLayout(selectElement) {
        let parentRow = selectElement.closest('.slide-item');
        let kol1 = parentRow.querySelector('.kolom-1');
        let kol2 = parentRow.querySelector('.kolom-2');
        let labelK1 = parentRow.querySelector('.label-k1');

        if (selectElement.value === '2_kolom') {
            kol1.classList.remove('col-md-12');
            kol1.classList.add('col-md-6');
            labelK1.innerText = "Isi Laporan Kolom Kiri";
            kol2.style.display = 'block';
        } else {
            kol1.classList.remove('col-md-6');
            kol1.classList.add('col-md-12');
            labelK1.innerText = "Isi Laporan Utama";
            kol2.style.display = 'none';
        }
    }

    // 🔹 Fungsi Hapus Slide
    function hapusSlide(btn) {
        btn.closest('.slide-item').remove();
    }

    // 🔹 Fungsi Kemas Data jadi JSON sebelum dikirim ke PHP
    function siapkanData() {
        let slidesData = [];
        let items = document.querySelectorAll('.slide-item');

        items.forEach(item => {
            let judul = item.querySelector('.judul-slide').value;
            let layout = item.querySelector('.layout-slide').value;
            let tipe1 = item.querySelector('.tipe-slide').value;

            // Format dasar
            let slideObj = {
                judul: judul,
                layout: layout,
                tipe: tipe1
            };

            // Tambahkan data kolom kedua jika mode 2 kolom aktif
            if (layout === '2_kolom') {
                slideObj.tipe2 = item.querySelector('.tipe-slide-2').value;
            }

            slidesData.push(slideObj);
        });

        // Masukkan string JSON ke textarea yang tersembunyi
        document.getElementById('data_json').value = JSON.stringify(slidesData);
    }

    // Generate 1 slide pertama saat web dibuka
    tambahSlide();
</script>