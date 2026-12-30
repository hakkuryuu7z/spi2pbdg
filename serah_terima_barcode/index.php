<style>
    /* Orbital Operations Harmonized Barcode Scan Card */
    .relaxed-card {
        background-color: var(--orb-surface, #1A1A1A) !important;
        border: 1px solid var(--orb-border, rgba(203, 225, 204, 0.14)) !important;
        border-radius: 8px;
        border-top: 2px solid var(--orb-primary, #FF7A59) !important;
    }

    .koli-badge-relaxed {
        font-family: 'JetBrains Mono', monospace;
        font-size: 1rem;
        font-weight: 600;
        color: #141414;
        background: #FF7A59;
        padding: 6px 12px;
        border-radius: 6px;
    }

    .table-relaxed th {
        border-top: none;
        border-bottom: 1px solid rgba(203, 225, 204, 0.14) !important;
        color: #A1A1AA;
    }

    .table-relaxed td {
        border-top: 1px solid rgba(203, 225, 204, 0.08) !important;
        color: #E4E4E7;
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