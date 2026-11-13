<div class="row">
    <div class="col-12">
        <div class="card">
            <div class="card-header">
                <h3 class="card-title">Data Transaksi Struk HJK</h3>
            </div>
            <div class="card-body">

                <!-- Filter Tanggal -->
                <div class="row mb-4">
                    <div class="col-md-3">
                        <label>Dari Tanggal:</label>
                        <input type="date" id="start_date" class="form-control" value="<?php echo date('Y-m-d'); ?>">
                    </div>
                    <div class="col-md-3">
                        <label>Sampai Tanggal:</label>
                        <input type="date" id="end_date" class="form-control" value="<?php echo date('Y-m-d'); ?>">
                    </div>
                    <div class="col-md-3 align-self-end">
                        <button type="button" id="btnFilter" class="btn btn-primary">
                            <i class="fas fa-search"></i> Filter
                        </button>
                    </div>
                </div>
                <hr>

                <!-- Tabel -->
                <div class="table-responsive">
                    <table id="tableStrukHJK" class="table table-bordered table-striped table-hover w-100">
                        <thead>
                            <tr>
                                <th>No</th>
                                <th>Referensi Struk</th>
                                <th>Qty</th>
                                <th>Harga Satuan</th>
                                <th>Nominal</th>
                                <th>SKP</th>
                                <th>Instansi</th>
                                <th>Nama Produk</th>
                            </tr>
                        </thead>
                        <tbody>
                            <!-- Data akan dimuat oleh DataTables -->
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>