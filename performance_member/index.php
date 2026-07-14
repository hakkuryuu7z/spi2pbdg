<!-- Filter Section -->
<div class="row mb-3">
    <div class="col-md-12 d-flex justify-content-end">
        <form id="form-filter-member" class="form-inline">
            <div class="input-group input-group-sm mr-2">
                <div class="input-group-prepend">
                    <span class="input-group-text bg-dark text-white border-secondary"><i class="far fa-calendar-alt"></i></span>
                </div>
                <!-- Input Tanggal Mulai -->
                <input type="date" id="filter-start" class="form-control bg-dark text-white border-secondary" value="2026-06-01">
            </div>
            <div class="input-group input-group-sm mr-2">
                <div class="input-group-prepend">
                    <span class="input-group-text bg-dark text-white border-secondary">s/d</span>
                </div>
                <!-- Input Tanggal Akhir -->
                <input type="date" id="filter-end" class="form-control bg-dark text-white border-secondary" value="2026-06-30">
            </div>
            <div class="input-group input-group-sm mr-2">
                <!-- Input Cari Member (Bisa nama atau kode) -->
                <input type="text" id="filter-search" class="form-control bg-dark text-white border-secondary" placeholder="Cari Kode/Nama Member...">
            </div>
            <button type="submit" class="btn btn-sm btn-info"><i class="fas fa-search"></i> Terapkan</button>
        </form>
    </div>
</div>

<!-- Main Content Row -->
<div class="row">
    <!-- Kolom Tumbuh Tercepat -->
    <div class="col-md-6">
        <div class="card card-outline card-success bg-dark">
            <div class="card-header">
                <h3 class="card-title text-success font-weight-bold">
                    <i class="fas fa-arrow-up mr-1"></i> TUMBUH TERCEPAT
                </h3>
                <div class="card-tools">
                    <span class="text-muted small">10 Teratas</span>
                </div>
            </div>
            <div class="card-body p-0">
                <ul class="list-group list-group-flush" id="container-tumbuh">
                    <!-- Data diload via JS -->
                </ul>
            </div>
        </div>
    </div>

    <!-- Kolom Turun Terdalam -->
    <div class="col-md-6">
        <div class="card card-outline card-danger bg-dark">
            <div class="card-header">
                <h3 class="card-title text-danger font-weight-bold">
                    <i class="fas fa-arrow-down mr-1"></i> TURUN TERDALAM
                </h3>
                <div class="card-tools">
                    <span class="text-muted small">10 Terbawah</span>
                </div>
            </div>
            <div class="card-body p-0">
                <ul class="list-group list-group-flush" id="container-turun">
                    <!-- Data diload via JS -->
                </ul>
            </div>
        </div>
    </div>
</div>

<div class="row mb-3">
</div>

<div class="row mb-4">
</div>

<!-- <div class="row">
    <div class="col-md-12">
        <div class="card card-outline card-info bg-dark">
            <div class="card-header border-secondary">
                <h3 class="card-title text-info font-weight-bold">
                    <i class="fas fa-chart-line mr-1"></i> GRAFIK PERKEMBANGAN SALES KESELURUHAN
                </h3>
            </div>
            <div class="card-body">
                <div class="chart">
                    <canvas id="mainGlobalChart" style="min-height: 250px; height: 250px; max-height: 250px; max-width: 100%;"></canvas>
                </div>
            </div>
        </div>
    </div> -->
</div>

<div class="modal fade" id="modalDetailMember" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-centered" role="document" style="max-width: 80%;">
        <div class="modal-content bg-dark text-white">
            <div class="modal-header border-secondary">
                <h5 class="modal-title font-weight-bold" id="modalMemberName">NAMA MEMBER</h5>
                <button type="button" class="close text-white" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body">
                <div class="row">
                    <div class="col-md-4">
                        <table class="table table-sm table-borderless text-white mb-0">
                            <tr>
                                <td width="45%" class="text-muted">Kode Member</td>
                                <td width="5%">:</td>
                                <td id="m-kdmember" class="font-weight-bold">-</td>
                            </tr>
                            <tr>
                                <td class="text-muted">Total Netto</td>
                                <td>:</td>
                                <td id="m-netto" class="font-weight-bold text-info">-</td>
                            </tr>
                            <tr>
                                <td class="text-muted">Total Margin</td>
                                <td>:</td>
                                <td id="m-margin">-</td>
                            </tr>
                            <tr>
                                <td class="text-muted">Margin Persen</td>
                                <td>:</td>
                                <td id="m-margin-persen">-</td>
                            </tr>
                            <tr>
                                <td class="text-muted">Kunjungan</td>
                                <td>:</td>
                                <td id="m-kunjungan">-</td>
                            </tr>
                            <tr>
                                <td class="text-muted">Blj Pertama</td>
                                <td>:</td>
                                <td id="m-pertama">-</td>
                            </tr>
                            <tr>
                                <td class="text-muted">Blj Terakhir</td>
                                <td>:</td>
                                <td id="m-terakhir">-</td>
                            </tr>
                        </table>
                    </div>

                    <div class="col-md-8">
                        <div class="d-flex justify-content-between align-items-center mb-2">
                            <h6 class="font-weight-bold mb-0">Trend Sales & Margin</h6>
                            <div class="btn-group btn-group-sm">
                                <button type="button" class="btn btn-outline-info btn-filter-chart" data-period="day">Harian</button>
                                <button type="button" class="btn btn-info btn-filter-chart active" data-period="month">Bulanan</button>
                                <button type="button" class="btn btn-outline-info btn-filter-chart" data-period="year">Tahunan</button>
                            </div>
                        </div>
                        <div class="chart-container" style="position: relative; height:250px; width:100%">
                            <canvas id="memberDetailChart"></canvas>
                        </div>
                    </div>
                </div>
            </div>
            <div class="modal-footer border-secondary">
                <button type="button" class="btn btn-secondary btn-sm" data-dismiss="modal">Tutup</button>
            </div>
        </div>
    </div>
</div>

<style>
    /* Biar keliatan bisa diklik pas di-hover */
    .row-member-click {
        cursor: pointer;
        transition: background-color 0.2s;
    }

    .row-member-click:hover {
        background-color: rgba(255, 255, 255, 0.05) !important;
    }
</style>