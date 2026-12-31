<?php
if (session_status() === PHP_SESSION_NONE && !headers_sent()) {
    @session_start();
}
require_once __DIR__ . '/includes/app_config.php';
app_require_setup_or_redirect(false);
require_once __DIR__ . '/includes/whitelist_helper.php';
require_once __DIR__ . '/includes/branch_info.php';

$allowedNextTargets = ['pengaturan_whitelist.php', 'setup.php'];
$wlNext = trim((string) ($_POST['next'] ?? $_GET['next'] ?? ''));
if (!in_array($wlNext, $allowedNextTargets, true)) {
    $wlNext = 'pengaturan_whitelist.php';
}

// Logout dari sesi Pengaturan Whitelist
if (isset($_GET['logout'])) {
    whitelist_admin_logout();
    header('Location: ' . whitelist_root_url('pengaturan_whitelist.php'), true, 302);
    exit();
}

$wlLoginError = '';
$wlOldUser = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['wl_auth_action'] ?? '') === 'login') {
    $u = trim((string) ($_POST['username'] ?? ''));
    $p = (string) ($_POST['password'] ?? '');
    $wlOldUser = $u;

    if (whitelist_admin_verify($u, $p)) {
        whitelist_admin_login($u);
        header('Location: ' . whitelist_root_url($wlNext), true, 302);
        exit();
    }
    $wlLoginError = 'Username atau password salah. Silakan coba lagi.';
}

$wlIsAuthenticated = whitelist_is_admin_authenticated();
$wlCurrentIp = whitelist_get_client_ip();

if (!$wlIsAuthenticated) :
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Login Pengaturan Whitelist | <?= htmlspecialchars($ORB_BRANCH_NAME) ?></title>
  <link rel="icon" type="image/png" href="img/favicon.png">
  <link rel="stylesheet" href="plugins/fontawesome-free/css/all.min.css">
  <link rel="stylesheet" href="whitelist/style.css?v=<?= @filemtime(__DIR__ . '/whitelist/style.css') ?: time() ?>">
  <?php include __DIR__ . '/includes/orbital_head.php'; ?>
</head>
<body class="wl-login-body">
  <main class="wl-login-shell">
    <section class="wl-login-card" aria-label="Login Admin Whitelist">
      <div class="wl-login-brand">
        <div class="wl-login-icon">
          <i class="fas fa-user-shield"></i>
        </div>
        <div>
          <div class="wl-eyebrow" style="margin-bottom: 2px;">OPR EDP &middot; <?= htmlspecialchars($ORB_BRANCH_NAME) ?></div>
          <h1 class="wl-login-title">Pengaturan Whitelist IP</h1>
        </div>
      </div>

      <p class="wl-login-desc">
        Masukkan kredensial <strong>EDP</strong> untuk mengelola daftar IP whitelist sistem.
      </p>

      <div class="wl-login-ip-pill">
        <span class="wl-pulse"></span>
        <span>IP Perangkat Anda:</span>
        <code><?= htmlspecialchars($wlCurrentIp) ?></code>
      </div>

      <?php if ($wlLoginError !== '') : ?>
        <div class="wl-login-alert" role="alert">
          <i class="fas fa-exclamation-triangle"></i>
          <span><?= htmlspecialchars($wlLoginError) ?></span>
        </div>
      <?php endif; ?>

      <form method="post" action="pengaturan_whitelist.php" class="wl-login-form" autocomplete="off">
        <input type="hidden" name="wl_auth_action" value="login">
        <input type="hidden" name="next" value="<?= htmlspecialchars($wlNext) ?>">

        <div class="wl-login-field">
          <label for="wl-login-user">Username</label>
          <div class="wl-login-input-wrap">
            <i class="fas fa-user"></i>
            <input type="text" id="wl-login-user" name="username" value="<?= htmlspecialchars($wlOldUser) ?>" placeholder="Masukkan username" required autofocus>
          </div>
        </div>

        <div class="wl-login-field">
          <label for="wl-login-pass">Password</label>
          <div class="wl-login-input-wrap">
            <i class="fas fa-lock"></i>
            <input type="password" id="wl-login-pass" name="password" placeholder="Masukkan password" required>
          </div>
        </div>

        <button type="submit" class="wl-btn wl-btn-primary wl-login-submit">
          <i class="fas fa-sign-in-alt"></i>
          <span>Masuk Pengaturan Whitelist</span>
        </button>
      </form>

      <div class="wl-login-foot">
        <a href="index.php"><i class="fas fa-arrow-left"></i> Kembali ke Dashboard</a>
        <div style="margin-top:10px;font-size:11.5px;color:#71717A;"><?= orb_render_copyright($ORB_BRANCH_NAME) ?></div>
      </div>
    </section>
  </main>
</body>
</html>
<?php
exit();
endif;
?>
<!DOCTYPE html>
<html lang="id">

<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Pengaturan Whitelist | <?= htmlspecialchars($ORB_BRANCH_NAME) ?></title>
  <link rel="icon" type="image/png" href="img/favicon.png">
  <link rel="stylesheet" href="https://fonts.googleapis.com/css?family=Source+Sans+Pro:300,400,400i,700&display=fallback">
  <link rel="stylesheet" href="plugins/fontawesome-free/css/all.min.css">
  <link rel="stylesheet" href="plugins/overlayScrollbars/css/OverlayScrollbars.min.css">
  <link rel="stylesheet" href="dist/css/adminlte.min.css">
  <link rel="stylesheet" href="whitelist/style.css?v=<?= @filemtime(__DIR__ . '/whitelist/style.css') ?: time() ?>">
  <?php include __DIR__ . '/includes/orbital_head.php'; ?>
</head>

<body class="hold-transition dark-mode sidebar-mini layout-fixed layout-navbar-fixed layout-footer-fixed">
  <div class="wrapper">
    <?php include __DIR__ . '/navbar/index.php'; ?>
    <?php include __DIR__ . '/sidebar/index.php'; ?>

    <div class="content-wrapper">
      <section class="content pt-3 pb-4">
        <div class="container-fluid">
          <?php include __DIR__ . '/whitelist/index.php'; ?>
        </div>
      </section>
    </div>

    <aside class="control-sidebar control-sidebar-dark"></aside>

    <?php include __DIR__ . '/footer/index.php'; ?>
  </div>

  <script src="plugins/jquery/jquery.min.js"></script>
  <script src="plugins/bootstrap/js/bootstrap.bundle.min.js"></script>
  <script src="plugins/overlayScrollbars/js/jquery.overlayScrollbars.min.js"></script>
  <script src="dist/js/adminlte.min.js"></script>
  <script src="whitelist/script.js?v=<?= @filemtime(__DIR__ . '/whitelist/script.js') ?: time() ?>"></script>
</body>

</html>
