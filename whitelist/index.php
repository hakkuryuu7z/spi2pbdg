<?php
$wlCurrentIp = whitelist_get_client_ip();
?>
<div class="wl-wrap">
  <!-- Header Hero Banner -->
  <div class="wl-hero">
    <div class="wl-hero-left">
      <div class="wl-eyebrow">
        <i class="fas fa-user-shield"></i>
        <span>OPR EDP &middot; ACCESS CONTROL</span>
      </div>
      <h1 class="wl-title">Pengaturan Whitelist IP</h1>
      <p class="wl-subtitle">
        Kelola alamat IP yang diizinkan mengakses sistem operasional secara terpusat dari
        <code>config/whitelist.json</code>. Perubahan langsung berlaku di seluruh modul tanpa edit file PHP.
      </p>
    </div>
    <div class="wl-hero-right">
      <div class="wl-myip-card">
        <div class="wl-myip-label">
          <span class="wl-pulse"></span>
          <span>IP Perangkat Anda</span>
        </div>
        <div class="wl-myip-value" id="wl-current-ip"><?= htmlspecialchars($wlCurrentIp) ?></div>
        <div class="wl-myip-actions">
          <span class="wl-myip-badge">
            <i class="fas fa-user-check"></i>
            <span>Login: <?= htmlspecialchars((string) ($_SESSION['whitelist_admin_user'] ?? 'EDP')) ?></span>
          </span>
          <a href="pengaturan_whitelist.php?logout=1" class="wl-logout-link" title="Kunci kembali halaman Pengaturan Whitelist">
            <i class="fas fa-sign-out-alt"></i>
            <span>Keluar</span>
          </a>
        </div>
      </div>
    </div>
  </div>

  <!-- Summary KPI Cards -->
  <div class="wl-kpi-grid">
    <div class="wl-kpi-card" data-filter="all">
      <div class="wl-kpi-icon wl-icon-total"><i class="fas fa-network-wired"></i></div>
      <div class="wl-kpi-body">
        <div class="wl-kpi-label">Total IP Terdaftar</div>
        <div class="wl-kpi-value" id="kpi-total">-</div>
      </div>
    </div>
    <div class="wl-kpi-card" data-filter="active">
      <div class="wl-kpi-icon wl-icon-active"><i class="fas fa-check-circle"></i></div>
      <div class="wl-kpi-body">
        <div class="wl-kpi-label">Aktif (Akses Umum)</div>
        <div class="wl-kpi-value" id="kpi-active">-</div>
      </div>
    </div>
    <div class="wl-kpi-card" data-filter="edp">
      <div class="wl-kpi-icon wl-icon-edp"><i class="fas fa-shield-alt"></i></div>
      <div class="wl-kpi-body">
        <div class="wl-kpi-label">Khusus OPR EDP</div>
        <div class="wl-kpi-value" id="kpi-edp">-</div>
      </div>
    </div>
    <div class="wl-kpi-card" data-filter="inactive">
      <div class="wl-kpi-icon wl-icon-inactive"><i class="fas fa-ban"></i></div>
      <div class="wl-kpi-body">
        <div class="wl-kpi-label">Nonaktif</div>
        <div class="wl-kpi-value" id="kpi-inactive">-</div>
      </div>
    </div>
  </div>

  <!-- Main Card -->
  <div class="wl-panel">
    <div class="wl-toolbar">
      <div class="wl-toolbar-left">
        <div class="wl-search-box">
          <i class="fas fa-search"></i>
          <input type="text" id="wl-search" placeholder="Cari alamat IP atau keterangan perangkat..." autocomplete="off">
        </div>
        <div class="wl-filter-group" id="wl-filter-group" role="tablist">
          <button type="button" class="wl-filter-btn is-active" data-filter="all">Semua</button>
          <button type="button" class="wl-filter-btn" data-filter="active">Aktif</button>
          <button type="button" class="wl-filter-btn" data-filter="edp">Khusus EDP</button>
          <button type="button" class="wl-filter-btn" data-filter="inactive">Nonaktif</button>
        </div>
      </div>
      <div class="wl-toolbar-right">
        <button type="button" class="wl-btn wl-btn-ghost d-none" id="wl-btn-add-self" title="Daftarkan IP perangkat Anda saat ini ke whitelist">
          <i class="fas fa-plus-circle"></i>
          <span>Whitelist IP Saya</span>
        </button>
        <button type="button" class="wl-btn wl-btn-ghost" id="wl-btn-refresh" title="Muat ulang daftar">
          <i class="fas fa-sync-alt"></i>
          <span>Refresh</span>
        </button>
        <button type="button" class="wl-btn wl-btn-primary" id="wl-btn-add">
          <i class="fas fa-plus"></i>
          <span>Tambah IP</span>
        </button>
      </div>
    </div>

    <div class="wl-table-wrap">
      <table class="wl-table" id="wl-table">
        <thead>
          <tr>
            <th style="width: 48px;">#</th>
            <th>Alamat IP</th>
            <th>Keterangan / Perangkat</th>
            <th class="text-center" style="width: 130px;">Status Aktif</th>
            <th class="text-center" style="width: 140px;">Akses OPR EDP</th>
            <th style="width: 165px;">Diperbarui</th>
            <th class="text-right" style="width: 120px;">Aksi</th>
          </tr>
        </thead>
        <tbody id="wl-tbody">
          <tr>
            <td colspan="7" class="wl-empty-cell">
              <i class="fas fa-spinner fa-spin mr-2"></i>Memuat daftar whitelist...
            </td>
          </tr>
        </tbody>
      </table>
    </div>

    <div class="wl-panel-foot">
      <div id="wl-result-count">Menampilkan 0 entri</div>
      <div id="wl-last-updated">Sinkronisasi terakhir: -</div>
    </div>
  </div>
</div>

<!-- Modal Tambah / Edit IP -->
<div class="modal fade" id="wlModal" tabindex="-1" role="dialog" aria-labelledby="wlModalTitle" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered" role="document">
    <div class="modal-content wl-modal-content">
      <div class="modal-header wl-modal-header">
        <h5 class="modal-title" id="wlModalTitle">Tambah IP Whitelist</h5>
        <button type="button" class="close" data-dismiss="modal" aria-label="Tutup">
          <span aria-hidden="true">&times;</span>
        </button>
      </div>
      <form id="wlForm" novalidate>
        <div class="modal-body">
          <input type="hidden" id="wl-form-mode" value="add">
          <input type="hidden" id="wl-form-original-ip" value="">

          <div class="form-group">
            <label for="wl-input-ip">Alamat IP <span class="text-danger">*</span></label>
            <input type="text" class="form-control wl-mono-input" id="wl-input-ip" placeholder="Contoh: 172.26.15.25 atau 100.91.x.x" required>
            <small class="form-text text-muted" id="wl-input-ip-help">
              Mendukung format IPv4 maupun IPv6 standar.
            </small>
          </div>

          <div class="form-group">
            <label for="wl-input-label">Keterangan / Nama Perangkat</label>
            <input type="text" class="form-control" id="wl-input-label" maxlength="100" placeholder="Contoh: PC Kasir 1, Laptop EDP, Tailscale Pak Budi">
          </div>

          <div class="wl-modal-switches">
            <label class="wl-switch-row" for="wl-input-active">
              <div>
                <div class="wl-switch-title">Status Aktif (Akses Umum)</div>
                <div class="wl-switch-desc">Izinkan IP ini mengakses seluruh halaman operasional &amp; dashboard admin.</div>
              </div>
              <span class="wl-switch">
                <input type="checkbox" id="wl-input-active" checked>
                <span class="wl-slider"></span>
              </span>
            </label>

            <label class="wl-switch-row" for="wl-input-edp">
              <div>
                <div class="wl-switch-title">Akses Khusus OPR EDP</div>
                <div class="wl-switch-desc">Izinkan akses ke Cek Seting Pagi, Monitoring DB, dan Pengaturan Whitelist.</div>
              </div>
              <span class="wl-switch">
                <input type="checkbox" id="wl-input-edp">
                <span class="wl-slider wl-slider-edp"></span>
              </span>
            </label>
          </div>

          <div class="wl-self-warning d-none" id="wl-self-warning">
            <i class="fas fa-shield-alt"></i>
            <span>Ini adalah IP perangkat Anda saat ini. Alamat IP, Status Aktif, dan Akses EDP dikunci agar Anda tidak terkunci keluar.</span>
          </div>
        </div>
        <div class="modal-footer wl-modal-footer">
          <button type="button" class="wl-btn wl-btn-ghost" data-dismiss="modal">Batal</button>
          <button type="submit" class="wl-btn wl-btn-primary" id="wl-btn-save">
            <i class="fas fa-save"></i>
            <span>Simpan</span>
          </button>
        </div>
      </form>
    </div>
  </div>
</div>
