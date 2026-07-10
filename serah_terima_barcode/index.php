<style>
    /* Custom Styling - Relaxed & Clean Dark Mode */
    .relaxed-card {
        background-color: #343a40 !important;
        /* Warna dark bawaan AdminLTE */
        border-radius: 8px;
        box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
        border-top: 3px solid #17a2b8;
        /* Aksen biru info */
    }

    .koli-badge-relaxed {
        font-size: 1.1rem;
        font-weight: 600;
        color: #fff;
        background: #17a2b8;
        padding: 6px 12px;
        border-radius: 4px;
    }

    .table-relaxed th {
        border-top: none;
        border-bottom: 2px solid #454d55 !important;
        color: #adb5bd;
    }

    .table-relaxed td {
        border-top: 1px solid #454d55 !important;
        color: #f8f9fa;
    }

    /* Background putih khusus barcode biar gampang di-scan */
    .barcode-container {
        background-color: #ffffff;
        padding: 5px 10px;
        border-radius: 4px;
        display: inline-block;
    }
</style>

<div class="row">
    <div class="col-md-12">
        <div class="card relaxed-card">
            <div class="card-header border-0">
                <h3 class="card-title text-info font-weight-bold"><i class="fas fa-barcode"></i> SISTEM SCAN BARCODE KOLI</h3>
            </div>
            <div class="card-body">
                <div class="input-group input-group-lg mb-3">
                    <input type="text" id="inputNopb" class="form-control" placeholder="Masukkan NOPB (contoh: 3488955...)" autocomplete="off" autofocus>
                    <div class="input-group-append">
                        <button class="btn btn-info" type="button" id="btnSearch">
                            <i class="fas fa-search"></i> EXTRACT DATA
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="row" id="loadingData" style="display: none;">
    <div class="col-12 text-center my-3">
        <div class="spinner-border text-info" role="status">
            <span class="sr-only">Loading...</span>
        </div>
        <p class="text-info mt-2">Mengambil data...</p>
    </div>
</div>

<div class="row" id="resultContainer">
</div>