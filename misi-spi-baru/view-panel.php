<!-- Panel: ★ Misi SPI (misi-spi-baru/script.js). Data: misi-spi-baru/get_misi_spi.php -->
<div id="monPanel-misispi" class="mon-panel mon-dash-card rounded-xl p-4" data-base="misi-spi-baru/">
    <div class="mb-3">
        <h2 class="text-sm font-black mon-dash-ink mb-1" style="font-size:1.1rem">★ Monitoring Misi SPI</h2>
        <p class="text-xs mon-dash-sub mb-0">Member yang mengikuti misi promo SPI. Daftar misi diambil dari promosi bernama "MISI" pada bulan terpilih, pesertanya dari catatan promo KlikIGR.</p>
    </div>

    <div class="flex flex-wrap items-end gap-2 mb-3">
        <div>
            <label for="msBulan" class="block text-[10px] font-bold mon-dash-sub uppercase mb-1">Bulan</label>
            <select id="msBulan" class="mon-input" style="min-width:150px"></select>
        </div>
        <div>
            <label for="msFMisi" class="block text-[10px] font-bold mon-dash-sub uppercase mb-1">Misi</label>
            <select id="msFMisi" class="mon-input" style="min-width:210px;max-width:320px"><option value="">Semua misi</option></select>
        </div>
        <div>
            <label for="msFMr" class="block text-[10px] font-bold mon-dash-sub uppercase mb-1">MR</label>
            <select id="msFMr" class="mon-input" style="min-width:125px"><option value="">Semua MR</option></select>
        </div>
        <div class="flex-1" style="min-width:200px">
            <label for="msCari" class="block text-[10px] font-bold mon-dash-sub uppercase mb-1">Cari</label>
            <input type="text" id="msCari" placeholder="Nama / kode member / kelurahan / no PB..." class="mon-input w-full" autocomplete="off">
        </div>
        <button type="button" id="msUploadRefresh" class="mon-btn" title="Muat ulang status upload dari CMS">
            <i class="fas fa-sync-alt"></i> Status upload
        </button>
    </div>

    <div id="msLoading" class="hidden text-center text-xs mon-dash-sub py-10">Memuat Misi SPI...</div>
    <p id="msError" class="hidden text-center text-xs text-rose-500 font-semibold py-10"></p>
    <div id="msKosong" class="hidden text-center text-xs mon-dash-sub py-10">Tidak ada misi pada bulan ini.</div>

    <div id="msIsi" class="hidden space-y-4">
        <div id="msChips" class="flex flex-wrap gap-2"></div>

        <article class="mon-dash-card rounded-xl p-4 min-w-0">
            <div class="flex flex-wrap items-center justify-between gap-2 mb-2">
                <p class="text-xs font-bold mb-0">Per misi <span class="mon-dash-sub font-normal">(klik baris untuk menyaring daftar member)</span></p>
            </div>
            <div class="mon-tb-wrap">
                <table class="mon-tb">
                    <thead>
                        <tr>
                            <th style="width:90px">Kode</th>
                            <th>Misi</th>
                            <th style="width:190px">Periode</th>
                            <th class="text-right" style="width:90px">Member</th>
                            <th class="text-right" style="width:130px">Stok Barang</th>
                        </tr>
                    </thead>
                    <tbody id="msMisiBody"></tbody>
                </table>
            </div>
        </article>

        <article class="mon-dash-card rounded-xl p-4 min-w-0">
            <div class="mon-toolbar">
                <div class="flex flex-wrap items-center gap-2">
                    <span class="text-xs font-bold mon-dash-ink">Daftar Member</span>
                    <span id="msJumlah" class="mon-count-pill">0 member</span>
                </div>
                <div id="msUpFilter" class="flex flex-wrap items-center gap-1">
                    <button type="button" data-up="" class="mon-badge mon-badge-net" style="cursor:pointer" title="Tampilkan semua status upload">Semua</button>
                    <button type="button" data-up="belum" class="mon-badge mon-badge-ng" style="cursor:pointer" title="Filter: belum upload">Belum upload</button>
                    <button type="button" data-up="menunggu" class="mon-badge mon-badge-warn" style="cursor:pointer" title="Filter: sudah upload, belum di-ACC">Belum ACC</button>
                    <button type="button" data-up="diterima" class="mon-badge mon-badge-ok" style="cursor:pointer" title="Filter: sudah upload dan sudah di-ACC">Sudah ACC</button>
                </div>
                <div class="flex flex-wrap items-center gap-2">
                    <button type="button" id="msSalin" class="mon-btn" title="Salin seluruh tabel (sesuai filter) ke clipboard, tinggal paste di Excel">
                        <i class="fas fa-copy"></i> Salin tabel
                    </button>
                    <button type="button" id="msExportExcel" class="mon-btn mon-btn-excel" title="Unduh seluruh data sesuai filter ke file Excel (.xlsx)">
                        <i class="fas fa-file-excel"></i> Export Excel
                    </button>
                </div>
            </div>

            <div class="mon-tb-wrap" style="max-height:70vh">
                <table class="mon-tb mon-tb-member" style="min-width:980px">
                    <thead id="msHead">
                        <tr>
                            <th class="text-center" style="width:48px">No</th>
                            <th style="min-width:220px">Member</th>
                            <th style="width:85px">MR</th>
                            <th>Status Upload Misi</th>
                            <th style="min-width:150px">No PB</th>
                            <th style="width:105px">Tanggal</th>
                        </tr>
                    </thead>
                    <tbody id="msBody"></tbody>
                </table>
            </div>
        </article>

        <div id="msCatatan" class="text-[11px] text-amber-600 space-y-1"></div>
    </div>
</div>
