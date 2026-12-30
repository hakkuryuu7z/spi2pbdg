<div class="row mb-3">
    <div class="col-12">
        <form id="form-filter-ongkir" class="form-inline">
            <div class="form-group mr-2">
                <label for="start_date" class="mr-2">Periode:</label>
                <input type="date" class="form-control form-control-sm" id="start_date" name="start_date" value="<?= date('Y-m-01') ?>">
            </div>
            <div class="form-group mr-2">
                <label for="end_date" class="mr-2">s/d</label>
                <input type="date" class="form-control form-control-sm" id="end_date" name="end_date" value="<?= date('Y-m-d') ?>">
            </div>
            <button type="submit" class="btn btn-sm btn-primary">
                <i class="fas fa-search"></i> Tampilkan
            </button>
        </form>
    </div>
</div>

<div class="row mb-4">
    <div class="col-12">
        <div class="card">
            <div class="card-body">
                <div class="row" id="ongkir-summary-container">
                    <div class="col-12 text-center text-muted py-3">
                        <i class="fas fa-spinner fa-spin mr-1"></i> Memuat ringkasan...
                    </div>
                </div>

                <div id="ongkir-vs-margin-chart" style="min-height: 450px; margin-top: 20px;"></div>
            </div>
        </div>
    </div>
</div>
<div class="row">
    <div class="col-12">
        <div class="card">
            <div class="card-header border-bottom-0">
                <h3 class="card-title font-weight-bold">
                    <i class="fas fa-table mr-2"></i> Perbandingan Jarak, Margin, dan Ongkir
                </h3>
            </div>
            <div class="card-body p-0 table-responsive">
                <table class="table table-dark table-striped table-hover m-0">
                    <thead>
                        <tr>
                            <th class="text-center align-middle">Jarak (KM)</th>
                            <th class="text-center align-middle">Juml MM</th>
                            <th class="text-right align-middle">Belanja (Rp)</th>
                            <th class="text-right align-middle text-success">Margin Kotor (Rp)</th>
                            <th class="text-right align-middle text-warning">Ongkir (Rp)</th>
                            <th class="text-right align-middle text-info">Net Margin (Rp)</th>
                            <th class="text-right align-middle">Avg Sales (Rp)</th>
                            <th class="text-center align-middle">Rasio Kotor</th>
                            <th class="text-center align-middle">Rasio Net</th>
                            <th class="text-center align-middle" style="width: 80px;">Aksi</th>
                        </tr>
                    </thead>
                    <tbody id="tbody-ongkir-margin">
                        <tr>
                            <td colspan="10" class="text-center text-muted py-4">
                                <i class="fas fa-spinner fa-spin mr-1"></i> Memuat data tabel...
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
<div class="row mt-4 mb-5">
    <div class="col-12">
        <div class="card">
            <div class="card-header border-bottom-0 d-flex justify-content-between align-items-center flex-wrap">
                <h3 class="card-title font-weight-bold mb-0">
                    <i class="fas fa-shipping-fast mr-2 text-warning"></i> Simulasi Ongkir Ekspedisi IPP
                </h3>
                <small class="text-muted">Chargeable Weight Per Item: MAX(Fisik, P&times;L&times;T / 4000) &bull; Tier 100 Kg (Maks 2.000 Kg) &bull; Jarak Min. 5 Km</small>
            </div>
            <div class="card-body">

                <!-- Baris Kontrol Load PB, Tambah Barang, Jarak & Layanan -->
                <div class="p-3 rounded mb-3" style="background-color: var(--orb-bg-deep); border: 1px solid var(--orb-border);">
                    <div class="row align-items-end">
                        <div class="col-md-4 mb-2">
                            <label for="sim_no_pb" class="small text-info font-weight-bold mb-1">Load dari No PB (Opsional):</label>
                            <div class="input-group input-group-sm">
                                <input type="text" class="form-control bg-dark text-white border-secondary" id="sim_no_pb" placeholder="Contoh: 4793267/spi/12/2026/app">
                                <div class="input-group-append">
                                    <button type="button" class="btn btn-info" id="btn-load-pb" onclick="loadSimulasiPB()">
                                        <i class="fas fa-download mr-1"></i> Load PB
                                    </button>
                                </div>
                            </div>
                        </div>

                        <div class="col-md-4 mb-2 position-relative">
                            <label for="sim_cari_plu" class="small text-success font-weight-bold mb-1">Tambah Barang Manual (PLU / Nama):</label>
                            <div class="input-group input-group-sm">
                                <input type="text" class="form-control bg-dark text-white border-secondary" id="sim_cari_plu" placeholder="Ketik PLU atau nama barang (min 2 huruf)...">
                                <div class="input-group-append">
                                    <button type="button" class="btn btn-success" id="btn-cari-plu" onclick="cariPluOngkir()">
                                        <i class="fas fa-plus mr-1"></i> Cari
                                    </button>
                                </div>
                            </div>
                            <div id="sim_plu_dropdown" class="list-group position-absolute w-100 shadow" style="z-index: 1050; max-height: 260px; overflow-y: auto; display: none;"></div>
                        </div>

                        <div class="col-md-2 mb-2">
                            <label for="sim_layanan" class="small text-warning font-weight-bold mb-1">Layanan IPP:</label>
                            <select class="form-control form-control-sm bg-dark text-warning border-secondary" id="sim_layanan" onchange="hitungSimulasiOngkir()">
                                <option value="5000">NEXTDAY (Rp 5.000/Km)</option>
                                <option value="6000">SAMEDAY (Rp 6.000/Km)</option>
                            </select>
                        </div>

                        <div class="col-md-2 mb-2">
                            <label for="sim_jarak_km" class="small text-white font-weight-bold mb-1">Jarak Kirim (Km):</label>
                            <div class="input-group input-group-sm">
                                <input type="number" step="0.1" min="0" class="form-control bg-dark text-white border-info font-weight-bold" id="sim_jarak_km" value="5" oninput="hitungSimulasiOngkir()">
                                <div class="input-group-append">
                                    <button type="button" class="btn btn-outline-danger" onclick="resetSimulasiOngkir()" title="Kosongkan daftar barang">
                                        <i class="fas fa-trash-alt"></i>
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div id="sim_pb_info" class="mt-2 small text-light" style="display: none;"></div>
                </div>

                <!-- Summary Output Real-time -->
                <div class="row mb-3 text-center">
                    <div class="col-6 col-md-2 mb-2">
                        <div class="p-2 rounded" style="background-color: var(--orb-bg-deep); border: 1px solid var(--orb-border);">
                            <div class="small text-muted">Berat Fisik</div>
                            <div class="font-weight-bold text-white" id="out_berat_fisik">0.00 Kg</div>
                        </div>
                    </div>
                    <div class="col-6 col-md-2 mb-2">
                        <div class="p-2 rounded" style="background-color: var(--orb-bg-deep); border: 1px solid var(--orb-border);">
                            <div class="small text-muted">Volumetrik (/4000)</div>
                            <div class="font-weight-bold text-white" id="out_berat_vol">0.00 Kg</div>
                        </div>
                    </div>
                    <div class="col-6 col-md-2 mb-2">
                        <div class="p-2 rounded" style="background-color: var(--orb-bg-deep); border: 1px solid var(--orb-border);">
                            <div class="small text-muted">Berat Tagih</div>
                            <div class="font-weight-bold text-info" id="out_berat_tagih">0.00 Kg</div>
                        </div>
                    </div>
                    <div class="col-6 col-md-2 mb-2">
                        <div class="p-2 rounded" style="background-color: var(--orb-bg-deep); border: 1px solid var(--orb-border);">
                            <div class="small text-muted">Tier (100 Kg) &bull; Jarak</div>
                            <div class="font-weight-bold text-warning" id="out_tier_jarak">Tier 1 &bull; 5 Km</div>
                        </div>
                    </div>
                    <div class="col-6 col-md-2 mb-2">
                        <div class="p-2 rounded" style="background-color: var(--orb-bg-deep); border: 1px solid var(--orb-ok-border);">
                            <div class="small text-success font-weight-bold">Estimasi Ongkir</div>
                            <div class="font-weight-bold text-success" style="font-size: 1.05rem;" id="out_ongkir_simulasi">Rp 0</div>
                        </div>
                    </div>
                    <div class="col-6 col-md-2 mb-2">
                        <div class="p-2 rounded" style="background-color: var(--orb-bg-deep); border: 1px solid var(--orb-border-strong);">
                            <div class="small text-muted">Aktual PB / Selisih</div>
                            <div class="font-weight-bold text-light" id="out_ongkir_aktual">-</div>
                        </div>
                    </div>
                </div>

                <!-- Tabel Item Barang -->
                <div class="table-responsive">
                    <table class="table table-dark table-bordered table-hover table-sm m-0" style="font-size: 12.5px; text-align: center; vertical-align: middle;">
                        <thead>
                            <tr>
                                <th>PLU</th>
                                <th class="text-left">Nama Barang</th>
                                <th>Frac</th>
                                <th style="width: 115px;">Qty (CTN/Unit)</th>
                                <th style="width: 105px;">Berat/Unit (g)</th>
                                <th style="width: 75px;">P (cm)</th>
                                <th style="width: 75px;">L (cm)</th>
                                <th style="width: 75px;">T (cm)</th>
                                <th>Fisik (Kg)</th>
                                <th>Vol /4000 (Kg)</th>
                                <th class="text-info">Tagih (Kg)</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody id="tbody-simulasi-ongkir">
                            <tr>
                                <td colspan="12" class="text-center text-muted py-4">
                                    Masukkan <b>No PB</b> lalu klik <b>Load PB</b>, atau cari barang manual lewat kolom <b>Tambah Barang</b>.
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>
<?php include "ongkir_vs_margin/modal.php" ?>