<div class="row">
    <div class="col-12">
        <div class="card card-primary card-outline card-outline-tabs">
            <div class="card-header p-0 border-bottom-0">
                <ul class="nav nav-tabs" id="gift-tabs" role="tablist">
                    <li class="nav-item">
                        <a class="nav-link active" id="tab-detail" data-toggle="pill" href="#content-detail" role="tab">Detail Struk</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" id="tab-rekap" data-toggle="pill" href="#content-rekap" role="tab">Data Rekapan</a>
                    </li>
                </ul>
            </div>

            <!-- Form Pencarian Global (Berlaku untuk kedua tab) -->
            <div class="row mb-4">
                <div class="col-md-6">
                    <label for="inputKodePromosi">Kode Promosi</label>
                    <div class="input-group">
                        <input type="text" id="inputKodePromosi" class="form-control" placeholder="Ketik Kode Promosi (cth: GLT62) lalu Enter">
                        <div class="input-group-append">
                            <button class="btn btn-success" id="btnAddPromo" type="button">
                                <i class="fas fa-plus"></i> Tambah
                            </button>
                        </div>
                    </div>

                    <!-- Tempat untuk menampilkan badge kode promosi yang udah ditambah -->
                    <div id="promoContainer" class="mt-2 mb-3"></div>

                    <!-- Tombol Aksi -->
                    <div>
                        <button class="btn btn-primary" id="btnSearch" type="button" disabled>
                            <i class="fas fa-search"></i> Cari Data
                        </button>
                        <button class="btn btn-danger" id="btnClearPromo" type="button" style="display: none;">
                            <i class="fas fa-trash"></i> Reset
                        </button>
                    </div>
                </div>
            </div>

            <div class="tab-content" id="gift-tabs-content">
                <!-- ================= TAB DETAIL ================= -->
                <div class="tab-pane fade show active" id="content-detail" role="tabpanel">
                    <div class="table-responsive">
                        <table id="tableGiftStruk" class="table table-bordered table-hover table-striped w-100">
                            <thead class="thead-dark">
                                <tr>
                                    <th>No</th>
                                    <th>No Salesman</th>
                                    <th>Kode Member</th>
                                    <th>Nama Member</th>
                                    <th>Kode Promosi</th>
                                    <th>Nama Promosi</th> <!-- Kolom Baru -->
                                    <th>Keterangan Hadiah</th>
                                    <th>No PB</th>
                                    <th>Tgl PB</th>
                                    <th>No Struk</th>
                                    <th>Tgl Struk</th>
                                    <th>Jml Hadiah</th>
                                </tr>
                            </thead>
                            <tbody></tbody>
                        </table>
                    </div>
                </div>

                <!-- ================= TAB REKAPAN ================= -->
                <div class="tab-pane fade" id="content-rekap" role="tabpanel">
                    <div class="row mb-3">
                        <div class="col-md-3">
                            <label for="selectGroupRekap">Rekap Berdasarkan:</label>
                            <select id="selectGroupRekap" class="form-control">
                                <option value="salesman">No Salesman</option>
                                <option value="member">Kode Member</option>
                                <option value="promosi">Kode Promosi</option>
                            </select>
                        </div>
                    </div>
                    <div class="table-responsive">
                        <table id="tableGiftRekap" class="table table-bordered table-hover table-striped w-100">
                            <thead class="thead-dark">
                                <tr>
                                    <th>No</th>
                                    <th>Kategori <span id="labelKategori">(No Salesman)</span></th>
                                    <th>Total Struk</th>
                                    <th>Total Hadiah</th>
                                </tr>
                            </thead>
                            <tbody></tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
</div>