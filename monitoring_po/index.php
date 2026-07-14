<style>
    /* Styling buat icon expand/collapse DataTables */
    td.details-control {
        background: url('https://datatables.net/examples/resources/details_open.png') no-repeat center center;
        cursor: pointer;
        width: 40px;
    }

    tr.shown td.details-control {
        background: url('https://datatables.net/examples/resources/details_close.png') no-repeat center center;
    }
</style>

<div class="row">
    <div class="col-12">
        <div class="card">
            <div class="card-header">
                <h3 class="card-title">Data PO Aktif per Supplier</h3>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table id="tablePoAktif" class="table table-bordered table-hover table-striped w-100">
                        <thead>
                            <tr>
                                <th></th>
                                <th>KODE SUPPLIER</th>
                                <th>NAMA SUPPLIER</th>
                                <th class="text-center">JML PO AKTIF</th>
                            </tr>
                        </thead>
                        <tbody>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="modal fade" id="modalDetailPO" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-xl" style="max-width: 95%;" role="document">
        <div class="modal-content">
            <div class="modal-header bg-dark">
                <h5 class="modal-title">Detail PO: <span id="modalTitlePO" class="text-info font-weight-bold"></span></h5>
                <button type="button" class="close text-white" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body">
                <div class="table-responsive">
                    <table class="table table-bordered table-striped text-sm text-nowrap">
                        <thead class="text-center bg-secondary">
                            <tr>
                                <th rowspan="2" class="align-middle">PRDCD</th>
                                <th rowspan="2" class="align-middle">Deskripsi</th>
                                <th colspan="4">Data PB</th>
                                <th colspan="3">Data PO</th>
                                <th colspan="3">Data BPB (MSTRAN)</th>
                                <th rowspan="2" class="align-middle">Status (Ket)</th>
                            </tr>
                            <tr>
                                <th>No PB</th>
                                <th>Tanggal</th>
                                <th>Qty</th>
                                <th>Keterangan</th>
                                <th>No PO</th>
                                <th>Tanggal</th>
                                <th>Qty</th>
                                <th>No Doc</th>
                                <th>Tanggal</th>
                                <th>Qty</th>
                            </tr>
                        </thead>
                        <tbody id="bodyDetailPO">
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>