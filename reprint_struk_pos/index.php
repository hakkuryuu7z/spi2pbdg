<div class="row">
    <div class="col-12">
        <div class="card card-primary card-outline">
            <div class="card-header">
                <h3 class="card-title"><i class="fas fa-filter mr-2"></i>Filter Pencarian Struk POS</h3>
                <div class="card-tools">
                    <button type="button" class="btn btn-tool" data-card-widget="collapse">
                        <i class="fas fa-minus"></i>
                    </button>
                </div>
            </div>
            <form id="formFilterStruk">
                <div class="card-body">
                    <div class="alert alert-info alert-dismissible fade show mb-3" role="alert">
                        <i class="fas fa-info-circle mr-1"></i>
                        Gunakan filter tanggal atau nomor transaksi/member agar pencarian struk lebih cepat (maksimal 500 transaksi per pencarian).
                        <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                            <span aria-hidden="true">&times;</span>
                        </button>
                    </div>

                    <div class="row">
                        <div class="col-md-3 col-sm-6 mb-3">
                            <label for="tanggalMulai">Tanggal Mulai</label>
                            <input type="date" id="tanggalMulai" name="tanggalMulai" class="form-control" value="<?php echo date('Y-m-d'); ?>" required>
                        </div>
                        <div class="col-md-3 col-sm-6 mb-3">
                            <label for="tanggalSelesai">Tanggal Selesai</label>
                            <input type="date" id="tanggalSelesai" name="tanggalSelesai" class="form-control" value="<?php echo date('Y-m-d'); ?>" required>
                        </div>
                        <div class="col-md-3 col-sm-6 mb-3">
                            <label for="idkasir">ID Kasir</label>
                            <input type="text" id="idkasir" name="idkasir" class="form-control" placeholder="Contoh: ONL, AMF">
                        </div>
                        <div class="col-md-3 col-sm-6 mb-3">
                            <label for="kasa">Kassa</label>
                            <input type="text" id="kasa" name="kasa" class="form-control" placeholder="Contoh: 03, 15">
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-lg col-md-4 col-sm-6 mb-2">
                            <label for="struk">No Transaksi / No SP</label>
                            <input type="text" id="struk" name="struk" class="form-control" placeholder="Contoh: 00004 atau 202611280000403S">
                        </div>
                        <div class="col-lg col-md-4 col-sm-6 mb-2">
                            <label for="notrans">No PB / Trx Id / Invoice</label>
                            <input type="text" id="notrans" name="notrans" class="form-control" placeholder="Contoh: 4538176">
                        </div>
                        <div class="col-lg col-md-4 col-sm-6 mb-2">
                            <label for="kodemember">Kode Member</label>
                            <input type="text" id="kodemember" name="kodemember" class="form-control" placeholder="Contoh: KL3OWJ">
                        </div>
                        <div class="col-lg col-md-6 col-sm-6 mb-2">
                            <label for="ekspedisi">Ekspedisi</label>
                            <select id="ekspedisi" name="ekspedisi" class="form-control">
                                <option value="">Semua Ekspedisi</option>
                                <option value="Ambil di Stock Point Indogrosir">Ambil di Stock Point Indogrosir</option>
                                <option value="IPP">IPP</option>
                            </select>
                        </div>
                        <div class="col-lg col-md-6 col-sm-6 mb-2">
                            <label for="tipebayar">Tipe Bayar</label>
                            <select id="tipebayar" name="tipebayar" class="form-control">
                                <option value="">Semua Tipe Bayar</option>
                                <option value="VA">VA (Semua VA)</option>
                                <option value="COD">COD</option>
                                <option value="ISAKU">ISAKU</option>
                                <option value="POIN">POIN</option>
                                <option value="VABRI">VABRI</option>
                                <option value="VABCA">VABCA</option>
                            </select>
                        </div>
                    </div>
                </div>
                <div class="card-footer d-flex justify-content-end">
                    <button type="button" id="btnResetFilter" class="btn btn-secondary mr-2">
                        <i class="fas fa-undo mr-1"></i>Reset
                    </button>
                    <button type="submit" id="btnCariStruk" class="btn btn-primary">
                        <i class="fas fa-search mr-1"></i>Cari Struk
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<div class="row">
    <div class="col-12">
        <div class="card">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h3 class="card-title"><i class="fas fa-receipt mr-2"></i>Daftar Struk POS</h3>
                <span id="strukCountBadge" class="badge badge-info ml-auto">0 Struk</span>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table id="tableReprintStruk" class="table table-bordered table-striped table-hover w-100">
                        <thead>
                            <tr>
                                <th width="4%">No</th>
                                <th>Tanggal Struk</th>
                                <th>Tgl PB</th>
                                <th>Kasir</th>
                                <th>Kassa</th>
                                <th>No Transaksi</th>
                                <th>No PB / Invoice</th>
                                <th>Ekspedisi / Bayar</th>
                                <th>Kode Member</th>
                                <th class="text-right">Total (Rp)</th>
                                <th width="20%">Aksi</th>
                            </tr>
                        </thead>
                        <tbody id="tbodyReprintStruk">
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Modal Preview Struk Thermal -->
<div class="modal fade" id="modalPreviewStruk" tabindex="-1" role="dialog" aria-labelledby="modalPreviewStrukLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-scrollable" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="modalPreviewStrukLabel">
                    <i class="fas fa-receipt mr-2"></i>Preview Struk POS
                </h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body d-flex justify-content-center bg-secondary">
                <div class="thermal-preview-paper">
                    <div class="thermal-header">
                        <div class="thermal-reprint-badge">** REPRINT STRUK POS **</div>
                    </div>
                    <pre id="previewStrukContent" class="thermal-body"></pre>
                </div>
            </div>
            <div class="modal-footer justify-content-between">
                <div>
                    <button type="button" id="modalBtnCopy" class="btn btn-warning btn-sm">
                        <i class="fas fa-copy mr-1"></i>Copy
                    </button>
                    <a id="modalBtnTxt" href="#" target="_blank" class="btn btn-success btn-sm">
                        <i class="fas fa-file-alt mr-1"></i>Export TXT
                    </a>
                    <a id="modalBtnPrint" href="#" target="_blank" class="btn btn-primary btn-sm">
                        <i class="fas fa-print mr-1"></i>Print / PDF
                    </a>
                </div>
                <button type="button" class="btn btn-secondary btn-sm" data-dismiss="modal">Tutup</button>
            </div>
        </div>
    </div>
</div>
