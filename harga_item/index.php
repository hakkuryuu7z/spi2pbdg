<div class="row">
    <div class="col-12">
        <div class="card card-outline card-primary">
            <div class="card-header">
                <h3 class="card-title"><i class="fas fa-search-dollar"></i> Monitoring Harga & Promo Item</h3>
            </div>

            <div class="card-body">
                <div class="row mb-4 bg-light p-3 rounded">
                    <div class="col-md-2">
                        <label>Divisi</label>
                        <select id="filterDiv" class="form-control form-control-sm">
                            <option value="">Semua Divisi</option>
                        </select>
                    </div>
                    <div class="col-md-2">
                        <label>Departemen</label>
                        <select id="filterDept" class="form-control form-control-sm">
                            <option value="">Semua Dept</option>
                        </select>
                    </div>
                    <div class="col-md-2">
                        <label>Akhiran PLU</label>
                        <select id="filterPLU" class="form-control form-control-sm">
                            <option value="">Semua PLU</option>
                            <option value="0">Ujung 0 </option>
                            <option value="1">Ujung 1 </option>
                            <option value="2">Ujung 2</option>
                            <option value="3">Ujung 3</option>
                        </select>
                    </div>
                    <div class="col-md-3">
                        <label>Filter Cashback</label>
                        <div class="custom-control custom-checkbox mt-1">
                            <input class="custom-control-input" type="checkbox" id="filterCB">
                            <label for="filterCB" class="custom-control-label text-success">Hanya Tampilkan Ada CB</label>
                        </div>
                    </div>
                </div>
                <div class="mb-2">
                    <button id="btnCopyAll" class="btn btn-success btn-sm">
                        <i class="fas fa-copy"></i> Copy Semua MR (Filtered)
                    </button>
                </div>
                <div class="table-responsive">
                    <table id="tabelHargaItem" class="table table-bordered table-striped table-hover w-100 text-sm">
                        <thead class="thead-dark">
                            <tr>
                                <th>DIV</th>
                                <th>DEPT</th>
                                <th>KAT</th>
                                <th>PLU</th>
                                <th>DESKRIPSI</th>
                                <th>UNIT</th>
                                <th>HRG NORMAL</th>
                                <th>CASHBACK</th>
                                <th>NET MM</th>
                                <th>AKSI</th>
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