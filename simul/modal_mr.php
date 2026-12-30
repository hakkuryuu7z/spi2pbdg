<div class="modal fade" id="modalDetailMember" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-centered modal-dialog-scrollable" role="document">
        <div class="modal-content mr-modal-content">

            <div class="modal-header mr-modal-hdr">
                <div>
                    <h5 class="modal-title mr-modal-title mb-0" id="modalDetailTitle">Detail Member</h5>
                    <div class="mr-modal-sub">Daftar member yang terdaftar pada MR ini</div>
                </div>
                <button type="button" class="close text-light" data-dismiss="modal" aria-label="Tutup">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>

            <div class="modal-body p-0">
                <div class="table-responsive">
                    <table class="table table-dark mr-table mb-0">
                        <thead>
                            <tr>
                                <th class="text-center" style="width:46px">No</th>
                                <th style="width:120px">Kode</th>
                                <th>Nama Member</th>
                                <th>Alamat</th>
                                <th style="width:120px">Tgl Reg</th>
                            </tr>
                        </thead>
                        <tbody id="body_detail_member"></tbody>
                    </table>
                </div>
            </div>

            <div class="modal-footer mr-modal-footer">
                <div class="mr-page-info" id="pageInfo">Menampilkan 0 - 0 dari 0 data</div>
                <div id="paginationControls" class="mr-pagination-wrap"></div>
                <button type="button" class="mr-btn mr-btn-secondary" data-dismiss="modal">Tutup</button>
            </div>
        </div>
    </div>
</div>

<!-- Modal Set Target PB -->
<div class="modal fade" id="modalTargetPB" tabindex="-1" role="dialog" aria-labelledby="modalTargetPBLabel" aria-hidden="true">
    <div class="modal-dialog modal-sm modal-dialog-centered" role="document">
        <div class="modal-content mr-modal-content">
            <div class="modal-header mr-modal-hdr">
                <h5 class="modal-title mr-modal-title mb-0" id="modalTargetPBLabel">Target PB Harian</h5>
                <button type="button" class="close text-light" data-dismiss="modal" aria-label="Tutup">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body">
                <div class="form-group mb-0">
                    <label for="input_target_pb" class="mr-field-label d-block mb-2">Target PB per MR</label>
                    <input type="number" class="mr-input-number w-100" id="input_target_pb" placeholder="Contoh: 15" min="0">
                    <small class="text-muted mt-2 d-block">Dipakai sebagai acuan capaian PB harian setiap MR.</small>
                </div>
            </div>
            <div class="modal-footer mr-modal-footer justify-content-end">
                <button type="button" class="mr-btn mr-btn-secondary" data-dismiss="modal">Batal</button>
                <button type="button" class="mr-btn mr-btn-primary" onclick="saveTargetPB()">Simpan</button>
            </div>
        </div>
    </div>
</div>
