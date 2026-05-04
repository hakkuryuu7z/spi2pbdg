<div class="row">
    <div class="col-12">
        <div class="card bg-dark">
            <div class="card-header">
                <h3 class="card-title text-light font-weight-bold">
                    <i class="fas fa-database me-2"></i> MONITORING LPP VS PLANO
                </h3>
            </div>
            <div class="card-body table-responsive">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <div class="btn-group" role="group">
                        <button type="button" id="btnModeDetail" class="btn btn-primary active">
                            <i class="fas fa-list me-1"></i> Mode Detail
                        </button>
                        <button type="button" id="btnModeRekap" class="btn btn-outline-primary">
                            <i class="fas fa-table me-1"></i> Mode Rekap
                        </button>
                    </div>

                    <div class="d-flex gap-2" id="filterDetailContainer">
                        <button id="btnFilterSemua" class="btn btn-primary btn-sm">
                            <i class="fas fa-list"></i> Tampilkan Semua
                        </button>
                        <button id="btnFilterSelisih" class="btn btn-outline-danger btn-sm">
                            <i class="fas fa-filter"></i> Hanya Selisih (!=)
                        </button>
                    </div>
                </div>

                <div id="containerDetail" class="w-100">
                    <table id="tableLppPlano" class="table table-dark table-bordered table-hover text-nowrap w-100" style="font-size: 13px;">
                        <thead class="text-light">
                            <tr>
                                <th>PLU</th>
                                <th>DESKRIPSI</th>
                                <th>DISPLAY TOKO</th>
                                <th>DISPLAY SPI</th>
                                <th class="text-center">LPP QTY</th>
                                <th class="text-center">PLANO QTY</th>
                                <th class="text-center">TOTAL PLANO</th>
                                <th class="text-center">SELISIH QTY</th>
                                <th class="text-right">SELISIH RP</th>
                                <th class="text-center">KATEGORI</th>
                            </tr>
                        </thead>
                        <tbody>
                        </tbody>
                    </table>
                </div>

                <div id="containerRekap" class="w-100" style="display: none;">
                    <table class="table table-dark table-bordered table-hover w-100" style="font-size: 14px;">
                        <thead class="text-light text-center">
                            <tr>
                                <th width="5%">DIV</th>
                                <th width="20%" class="text-left">NAMA DIVISI</th>
                                <th width="10%">ITEM</th>
                                <th width="15%" class="text-right">LPP</th>
                                <th width="15%" class="text-right">PLANO</th>
                                <th width="12%" class="text-right">MINUS</th>
                                <th width="10%" class="text-right">PLUS</th>
                                <th width="13%" class="text-right">SELISIH</th>
                            </tr>
                        </thead>
                        <tbody id="tbodyRekap">
                        </tbody>
                        <tfoot class="font-weight-bold bg-secondary text-light">
                            <tr>
                                <td colspan="2" class="text-center">TOTAL KESELURUHAN</td>
                                <td id="totItem" class="text-center">0</td>
                                <td id="totLpp" class="text-right">0</td>
                                <td id="totPlano" class="text-right">0</td>
                                <td id="totMinus" class="text-right text-danger">0</td>
                                <td id="totPlus" class="text-right text-warning">0</td>
                                <td id="totSelisih" class="text-right">0</td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>