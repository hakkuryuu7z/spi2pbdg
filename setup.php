<?php
if (session_status() === PHP_SESSION_NONE && !headers_sent()) {
    @session_start();
}
require_once __DIR__ . '/includes/app_config.php';
require_once __DIR__ . '/includes/whitelist_helper.php';

$isSetupComplete = app_is_setup_complete();

// Setelah setup awal selesai, halaman ini terkunci di balik login Admin EDP
if ($isSetupComplete && !whitelist_is_admin_authenticated()) {
    header('Location: ' . app_root_url('pengaturan_whitelist.php?next=setup.php'), true, 302);
    exit();
}

$prodCfg = app_get_db_config('prod');
$simCfg  = app_get_db_config('simulasi');
$waNum   = app_env_get('EDP_WA_NUMBER', '');
$adminUser = app_env_get('WHITELIST_ADMIN_USER', 'EDP');
$cmsUrl  = app_env_get('ADMINPANEL_LOGIN_URL', '');
$cmsUser = app_env_get('ADMINPANEL_USER', '');
$currentIp = whitelist_get_client_ip();

$branchTitle = 'Cabang Baru';
if ($isSetupComplete) {
    require_once __DIR__ . '/includes/branch_info.php';
    $branchTitle = $ORB_BRANCH_NAME;
}
?>
<!DOCTYPE html>
<html lang="id">

<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= $isSetupComplete ? 'Pengaturan Sistem & DB | ' . htmlspecialchars($branchTitle) : 'First-Time Setup Wizard | Operations Center' ?></title>
  <link rel="icon" type="image/png" href="img/favicon.png">
  <script>
    (function () {
      try {
        var saved = localStorage.getItem('orb_theme');
        if (saved === 'light' || saved === 'dark') {
          document.documentElement.setAttribute('data-orb-theme', saved);
        }
      } catch (e) {}
    })();
  </script>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=JetBrains+Mono:wght@400;500;600&display=swap">
  <link rel="stylesheet" href="plugins/fontawesome-free/css/all.min.css">
  <link rel="stylesheet" href="setup/style.css?v=<?= @filemtime(__DIR__ . '/setup/style.css') ?: time() ?>">
</head>

<body class="st-body">
  <main class="st-shell" data-mode="<?= $isSetupComplete ? 'edit' : 'fresh' ?>">
    <header class="st-topbar">
      <div class="st-brand">
        <div class="st-brand-icon">
          <i class="fas fa-rocket"></i>
        </div>
        <div>
          <div class="st-eyebrow">
            <?= $isSetupComplete ? 'OPR EDP &middot; ' . htmlspecialchars($branchTitle) : 'DEPLOYMENT BARU &middot; AUTO-CONFIG' ?>
          </div>
          <h1 class="st-title">
            <?= $isSetupComplete ? 'Pengaturan Sistem &amp; Koneksi DB' : 'First-Time Setup Wizard' ?>
          </h1>
        </div>
      </div>

      <div class="st-top-actions">
        <button type="button" class="st-btn st-btn-ghost" id="st-theme-toggle" title="Ganti tema Light / Dark">
          <i class="fas fa-adjust"></i>
          <span>Tema</span>
        </button>
        <?php if ($isSetupComplete) : ?>
          <a href="pengaturan_whitelist.php" class="st-btn st-btn-ghost">
            <i class="fas fa-user-shield"></i>
            <span>Whitelist IP</span>
          </a>
          <a href="index.php" class="st-btn st-btn-ghost">
            <i class="fas fa-arrow-left"></i>
            <span>Dashboard</span>
          </a>
        <?php endif; ?>
      </div>
    </header>

    <?php if (!$isSetupComplete) : ?>
      <div class="st-notice">
        <i class="fas fa-magic"></i>
        <div>
          <strong>Selamat datang di instalasi cabang baru!</strong>
          File <code>connection/index.php</code> dan <code>.env</code> belum ditemukan. Selesaikan 3 langkah di bawah ini langsung dari browser tanpa perlu membuka VS Code.
        </div>
      </div>
    <?php endif; ?>

    <!-- Stepper -->
    <nav class="st-stepper" aria-label="Tahapan Setup">
      <button type="button" class="st-step is-active" data-step="1">
        <span class="st-step-num">1</span>
        <span class="st-step-text">
          <strong>Database PROD</strong>
          <small>Koneksi PostgreSQL utama</small>
        </span>
      </button>
      <button type="button" class="st-step" data-step="2">
        <span class="st-step-num">2</span>
        <span class="st-step-text">
          <strong>Simulasi &amp; Kontak</strong>
          <small>DB Simulasi, WA EDP &amp; CMS</small>
        </span>
      </button>
      <button type="button" class="st-step" data-step="3">
        <span class="st-step-num">3</span>
        <span class="st-step-text">
          <strong>Admin &amp; Whitelist</strong>
          <small>Login EDP &amp; IP awal</small>
        </span>
      </button>
    </nav>

    <form id="st-form" class="st-card" novalidate>
      <div id="st-alert" class="st-alert d-none" role="alert"></div>

      <!-- STEP 1: DB PROD -->
      <section class="st-pane is-active" data-pane="1">
        <div class="st-pane-head">
          <h2><i class="fas fa-database"></i> Koneksi Database Utama (PROD PostgreSQL)</h2>
          <p>Konfigurasi ini akan otomatis men-generate <code>connection/index.php</code> dan menyimpannya ke <code>.env</code> lokal.</p>
        </div>

        <div class="st-grid-2">
          <div class="st-field">
            <label for="prod_host">Host / IP Server PostgreSQL <span class="req">*</span></label>
            <input type="text" id="prod_host" class="st-mono" value="<?= htmlspecialchars($prodCfg['host']) ?>" placeholder="Contoh: 172.x.x.x" required>
          </div>
          <div class="st-field">
            <label for="prod_port">Port <span class="req">*</span></label>
            <input type="text" id="prod_port" class="st-mono" value="<?= htmlspecialchars($prodCfg['port'] ?: '5432') ?>" placeholder="5432" required>
          </div>
        </div>

        <div class="st-grid-3">
          <div class="st-field">
            <label for="prod_name">Nama Database <span class="req">*</span></label>
            <input type="text" id="prod_name" class="st-mono" value="<?= htmlspecialchars($prodCfg['dbname']) ?>" placeholder="Contoh: spi_cabang" required>
          </div>
          <div class="st-field">
            <label for="prod_user">Username DB <span class="req">*</span></label>
            <input type="text" id="prod_user" class="st-mono" value="<?= htmlspecialchars($prodCfg['user']) ?>" placeholder="Contoh: edp" required>
          </div>
          <div class="st-field">
            <label for="prod_pass">Password DB <?= $isSetupComplete ? '<span class="opt">(kosongkan jika tidak ganti)</span>' : '<span class="req">*</span>' ?></label>
            <input type="password" id="prod_pass" placeholder="<?= $isSetupComplete ? '•••••••• (tersimpan)' : 'Password PostgreSQL' ?>" autocomplete="new-password">
          </div>
        </div>

        <div class="st-test-row">
          <button type="button" class="st-btn st-btn-outline" id="st-btn-test-prod">
            <i class="fas fa-plug"></i>
            <span>Test Koneksi &amp; Deteksi Cabang</span>
          </button>
          <div id="st-prod-status" class="st-test-badge d-none"></div>
        </div>
      </section>

      <!-- STEP 2: DB SIMULASI, WA & CMS -->
      <section class="st-pane" data-pane="2">
        <div class="st-pane-head">
          <h2><i class="fas fa-server"></i> Database Simulasi, Kontak WA EDP &amp; CMS</h2>
          <p>Semua isian di tahap ini bersifat <strong>opsional</strong> dan dapat diubah lagi kapan saja.</p>
        </div>

        <div class="st-subhead"><i class="fas fa-flask"></i> Database Simulasi OPR EDP (Opsional)</div>
        <div class="st-grid-2">
          <div class="st-field">
            <label for="sim_host">Host / IP DB Simulasi</label>
            <input type="text" id="sim_host" class="st-mono" value="<?= htmlspecialchars($simCfg['host']) ?>" placeholder="Contoh: 172.x.x.x (boleh kosong)">
          </div>
          <div class="st-field">
            <label for="sim_port">Port Simulasi</label>
            <input type="text" id="sim_port" class="st-mono" value="<?= htmlspecialchars($simCfg['port'] ?: '5432') ?>" placeholder="5432">
          </div>
        </div>
        <div class="st-grid-3">
          <div class="st-field">
            <label for="sim_name">Nama DB Simulasi</label>
            <input type="text" id="sim_name" class="st-mono" value="<?= htmlspecialchars($simCfg['dbname']) ?>" placeholder="Contoh: sim_cabang">
          </div>
          <div class="st-field">
            <label for="sim_user">Username Simulasi</label>
            <input type="text" id="sim_user" class="st-mono" value="<?= htmlspecialchars($simCfg['user']) ?>" placeholder="Username DB Simulasi">
          </div>
          <div class="st-field">
            <label for="sim_pass">Password Simulasi <?= $isSetupComplete && $simCfg['host'] !== '' ? '<span class="opt">(kosong = tetap)</span>' : '' ?></label>
            <input type="password" id="sim_pass" placeholder="<?= $isSetupComplete && $simCfg['host'] !== '' ? '•••••••• (tersimpan)' : 'Password DB Simulasi' ?>" autocomplete="new-password">
          </div>
        </div>

        <div class="st-test-row" style="margin-bottom: 20px;">
          <button type="button" class="st-btn st-btn-outline" id="st-btn-test-sim">
            <i class="fas fa-plug"></i>
            <span>Test Koneksi Simulasi</span>
          </button>
          <div id="st-sim-status" class="st-test-badge d-none"></div>
        </div>

        <div class="st-divider"></div>

        <div class="st-subhead"><i class="fab fa-whatsapp"></i> Kontak WhatsApp Admin EDP</div>
        <div class="st-field">
          <label for="edp_wa_number">Nomor WhatsApp Permintaan Whitelist</label>
          <input type="text" id="edp_wa_number" class="st-mono" value="<?= htmlspecialchars($waNum) ?>" placeholder="Contoh: 6281234567890 atau 081234567890">
          <small>Dipakai untuk tombol "Kirim IP via WhatsApp" saat perangkat belum terdaftar di whitelist.</small>
        </div>

        <details class="st-details">
          <summary><i class="fas fa-cog"></i> Integrasi CMS Misi SPI (Opsional)</summary>
          <div class="st-details-body">
            <div class="st-field">
              <label for="cms_login_url">ADMINPANEL_LOGIN_URL</label>
              <input type="url" id="cms_login_url" class="st-mono" value="<?= htmlspecialchars($cmsUrl) ?>" placeholder="https://...">
            </div>
            <div class="st-grid-2">
              <div class="st-field">
                <label for="cms_user">ADMINPANEL_USER</label>
                <input type="text" id="cms_user" value="<?= htmlspecialchars($cmsUser) ?>" placeholder="Username CMS">
              </div>
              <div class="st-field">
                <label for="cms_pass">ADMINPANEL_PASS</label>
                <input type="password" id="cms_pass" placeholder="<?= $isSetupComplete && $cmsUser !== '' ? '•••••••• (kosong = tetap)' : 'Password CMS' ?>" autocomplete="new-password">
              </div>
            </div>
          </div>
        </details>
      </section>

      <!-- STEP 3: ADMIN EDP & WHITELIST AWAL -->
      <section class="st-pane" data-pane="3">
        <div class="st-pane-head">
          <h2><i class="fas fa-user-shield"></i> Akun Admin EDP &amp; Whitelist IP Awal</h2>
          <p>Akun ini dipakai untuk membuka <strong>Pengaturan Whitelist</strong> dan <strong>Pengaturan Sistem</strong>. Tersimpan aman di <code>.env</code> (tidak ter-push ke Git).</p>
        </div>

        <div class="st-grid-2">
          <div class="st-field">
            <label for="admin_user">Username Admin EDP <span class="req">*</span></label>
            <input type="text" id="admin_user" value="<?= htmlspecialchars($adminUser) ?>" placeholder="Contoh: EDP" required>
          </div>
          <div class="st-field">
            <label for="admin_pass">Password Admin EDP <?= $isSetupComplete ? '<span class="opt">(kosongkan jika tidak ganti)</span>' : '<span class="req">*</span>' ?></label>
            <input type="password" id="admin_pass" placeholder="<?= $isSetupComplete ? '•••••••• (tersimpan aman)' : 'Minimal 4 karakter' ?>" autocomplete="new-password" <?= $isSetupComplete ? '' : 'required' ?>>
          </div>
        </div>

        <?php if (!$isSetupComplete) : ?>
          <div class="st-divider"></div>
          <div class="st-subhead"><i class="fas fa-network-wired"></i> Inisialisasi Whitelist IP Cabang Baru</div>

          <label class="st-check-card" for="include_my_ip">
            <input type="checkbox" id="include_my_ip" checked>
            <div>
              <div class="st-check-title">
                Daftarkan otomatis IP perangkat saya saat ini:
                <code id="st-my-ip"><?= htmlspecialchars($currentIp) ?></code>
              </div>
              <div class="st-check-desc">
                Ditambahkan sebagai IP <strong>Aktif + OPR EDP</strong> (bersama <code>127.0.0.1</code> dan <code>::1</code>) agar langsung bisa masuk dashboard setelah setup selesai.
              </div>
            </div>
          </label>

          <div class="st-field" style="margin-top: 14px;">
            <label for="extra_ips">IP Tambahan Cabang (Opsional — 1 IP per baris)</label>
            <textarea id="extra_ips" rows="3" class="st-mono" placeholder="172.26.15.10|PC Kasir 1&#10;172.26.15.11|PC Gudang"></textarea>
            <small>Format: <code>IP</code> atau <code>IP|Keterangan</code>. Bisa ditambah atau diubah kapan saja dari menu Pengaturan Whitelist.</small>
          </div>
        <?php else : ?>
          <div class="st-info-box">
            <i class="fas fa-info-circle"></i>
            <span>Daftar IP whitelist yang sudah ada di <code>config/whitelist.json</code> tidak akan diubah. Untuk mengelola IP, buka halaman <a href="pengaturan_whitelist.php">Pengaturan Whitelist</a>.</span>
          </div>
        <?php endif; ?>
      </section>

      <!-- Footer Navigation -->
      <div class="st-card-foot">
        <button type="button" class="st-btn st-btn-ghost d-none" id="st-btn-prev">
          <i class="fas fa-arrow-left"></i>
          <span>Sebelumnya</span>
        </button>
        <div class="st-foot-right">
          <button type="button" class="st-btn st-btn-primary" id="st-btn-next">
            <span>Lanjut</span>
            <i class="fas fa-arrow-right"></i>
          </button>
          <button type="submit" class="st-btn st-btn-success d-none" id="st-btn-submit">
            <i class="fas fa-check-circle"></i>
            <span><?= $isSetupComplete ? 'Simpan Pengaturan Sistem' : 'Selesaikan Setup &amp; Masuk Dashboard' ?></span>
          </button>
        </div>
      </div>
    </form>

    <footer style="text-align:center;font-size:12px;color:var(--st-muted);margin-top:4px;">
      <?php require_once __DIR__ . '/includes/branch_info.php'; echo orb_render_copyright($isSetupComplete ? $branchTitle : ''); ?>
    </footer>
  </main>

  <script src="setup/script.js?v=<?= @filemtime(__DIR__ . '/setup/script.js') ?: time() ?>"></script>
</body>

</html>
