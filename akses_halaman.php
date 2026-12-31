<?php
require_once __DIR__ . '/includes/branch_info.php';

// Salin fungsi Anda ke sini
function get_user_ip()
{
    $ip_address = '';
    if (isset($_SERVER['HTTP_CLIENT_IP'])) {
        $ip_address = $_SERVER['HTTP_CLIENT_IP'];
    } elseif (isset($_SERVER['HTTP_X_FORWARDED_FOR'])) {
        $ip_list = explode(',', $_SERVER['HTTP_X_FORWARDED_FOR']);
        $ip_address = trim($ip_list[0]);
    } elseif (isset($_SERVER['HTTP_X_FORWARDED'])) {
        $ip_address = $_SERVER['HTTP_X_FORWARDED'];
    } elseif (isset($_SERVER['HTTP_X_CLUSTER_CLIENT_IP'])) {
        $ip_address = $_SERVER['HTTP_X_CLUSTER_CLIENT_IP'];
    } elseif (isset($_SERVER['HTTP_FORWARDED_FOR'])) {
        $ip_address = $_SERVER['HTTP_FORWARDED_FOR'];
    } elseif (isset($_SERVER['HTTP_FORWARDED'])) {
        $ip_address = $_SERVER['HTTP_FORWARDED'];
    } elseif (isset($_SERVER['REMOTE_ADDR'])) {
        $ip_address = $_SERVER['REMOTE_ADDR'];
    } else {
        $ip_address = 'UNKNOWN';
    }

    return $ip_address;
}

// --- INI BAGIAN LOGIKA UNTUK BLOKIR IP ---

$allowed_ips = [
    '172.26.15.1',
    '172.26.15.2',
    '172.26.15.3',
    '172.26.15.4',
    '172.26.15.5',
    '172.26.15.6',
    '192.168.250.8',
    '172.26.11.6',
    '100.95.22.11',
    '100.79.110.74',
    '172.26.24.21',
    '192.168.164.12',
    '192.168.152.2',
    // '100.111.77.91',
    '172.26.15.19',
    '192.168.173.30',
    '100.90.67.47',
    '192.168.164.12',
    '100.106.176.100',
    '192.168.195.70',
    '172.26.19.20',
    '100.79.188.34',
    '172.26.6.21',
    '172.26.11.11',
    '172.26.11.12',
    '100.91.197.89',
    '172.26.34.7',
    '172.26.15.21',
    // '100.80.192.56',
    // '127.0.0.1', 
    '172.26.15.18',
];

$visitor_ip = get_user_ip();

if (in_array($visitor_ip, $allowed_ips)) {
    http_response_code(403);
    header("Location:index.php");
    die();
}

// ... sisa kode halaman Anda ...

session_start(); // <<< WAJIB ADA DI PALING ATAS

// --- BLOK LOGIKA PENTING ---
// 1. Cek jika Checker
if (isset($_SESSION['role']) && $_SESSION['role'] == 'checker') {
    header("Location: realisasislp.php");
    die();
}
// 2. Cek jika MR (TAMBAHAN BARU)
if (isset($_SESSION['role']) && $_SESSION['role'] == 'mr') {
    // Ganti 'dashboard_mr.php' dengan halaman tujuan MR yang sebenarnya
    header("Location: targetmr.php");
    die();
}
// --------------------------

// (Fungsi get_client_ip duplicate Anda saya biarkan, tapi sebaiknya pakai satu saja)
function get_client_ip()
{
    // ... logika sama dengan get_user_ip ...
    // Untuk mempersingkat jawaban, saya gunakan logika yang sama
    return get_user_ip();
}

$visitor_ip = get_client_ip();
$wa_message = urlencode("Halo, saya pengunjung. Mohon whitelist alamat IP saya: " . $visitor_ip);
$wa_link = "https://wa.me/081214764122?text=" . $wa_message;

?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Akses Operasional | <?= htmlspecialchars($ORB_BRANCH_NAME) ?></title>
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
    <style>
        :root {
            --orb-bg: #171717;
            --orb-bg-deep: #121212;
            --orb-surface: #1A1A1A;
            --orb-surface-raised: #222222;
            --orb-primary: #FF7A59;
            --orb-accent: #FF896B;
            --orb-sage: #CBE1CC;
            --orb-border: rgba(203, 225, 204, 0.14);
            --orb-border-strong: rgba(203, 225, 204, 0.3);
            --orb-text: #FFFFFF;
            --orb-text-body: #E4E4E7;
            --orb-text-muted: #A1A1AA;
            --orb-text-dim: #71717A;
            --orb-ok: #6EE7B7;
            --orb-ease: cubic-bezier(0.16, 1, 0.3, 1);
        }

        html[data-orb-theme="light"] {
            --orb-bg: #F5F6F4;
            --orb-bg-deep: #ECEEEB;
            --orb-surface: #FFFFFF;
            --orb-surface-raised: #F2F4F1;
            --orb-primary: #E05330;
            --orb-accent: #C94322;
            --orb-sage: #2E5B3A;
            --orb-border: rgba(23, 23, 23, 0.12);
            --orb-border-strong: rgba(23, 23, 23, 0.24);
            --orb-text: #141414;
            --orb-text-body: #27272A;
            --orb-text-muted: #52525B;
            --orb-text-dim: #71717A;
            --orb-ok: #15803D;
        }

        html[data-orb-theme="light"] body {
            background-image:
                radial-gradient(680px 320px at 85% 0%, rgba(224, 83, 48, 0.06), transparent 72%),
                radial-gradient(rgba(23, 23, 23, 0.07) 1px, transparent 1px);
        }

        html[data-orb-theme="light"] .btn-gate-primary {
            color: #FFFFFF;
        }

        html[data-orb-theme="light"] .btn-gate-wa {
            background-color: rgba(21, 128, 61, 0.10);
            border-color: rgba(21, 128, 61, 0.32);
            color: #15803D;
        }
        html[data-orb-theme="light"] .btn-gate-wa:hover {
            background-color: #15803D;
            color: #FFFFFF;
        }

        html[data-orb-theme="light"] .modal-overlay {
            background-color: rgba(20, 20, 20, 0.42);
        }

        .gate-top-actions {
            display: flex;
            align-items: center;
            gap: 8px;
            flex-wrap: wrap;
        }

        .gate-theme-btn {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            height: 32px;
            padding: 0 11px;
            border-radius: 9999px;
            background: var(--orb-surface);
            border: 1px solid var(--orb-border);
            color: var(--orb-text-muted);
            font-family: 'JetBrains Mono', monospace;
            font-size: 11px;
            font-weight: 500;
            cursor: pointer;
            transition: border-color 140ms var(--orb-ease), color 140ms var(--orb-ease);
        }
        .gate-theme-btn:hover {
            border-color: var(--orb-primary);
            color: var(--orb-primary);
        }
        .gate-theme-btn .icon-moon { display: none; }
        html[data-orb-theme="light"] .gate-theme-btn .icon-sun { display: none; }
        html[data-orb-theme="light"] .gate-theme-btn .icon-moon { display: inline-block; }

        * { box-sizing: border-box; }

        html {
            min-height: 100%;
            margin: 0;
            background-color: var(--orb-bg);
        }

        body {
            min-height: 100vh;
            margin: 0;
            background-color: transparent;
            color: var(--orb-text-body);
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif;
            -webkit-font-smoothing: antialiased;
            display: flex;
            flex-direction: column;
            padding: 24px;
        }

        .orb-cosmic-layer {
            position: fixed;
            inset: 0;
            z-index: -1;
            pointer-events: none;
            overflow: hidden;
            background-color: var(--orb-bg);
        }
        .orb-cosmic-bg {
            position: absolute;
            inset: -4%;
            background-position: center center;
            background-size: cover;
            background-repeat: no-repeat;
            transform: scale(1.045);
            transition: opacity 420ms var(--orb-ease);
        }
        .orb-cosmic-bg--dark {
            background-image: url('assets/orbital/cosmic-dark.jpg');
            opacity: 1;
        }
        .orb-cosmic-bg--light {
            background-image: url('assets/orbital/cosmic-light.jpg');
            opacity: 0;
        }
        html[data-orb-theme="light"] .orb-cosmic-bg--dark { opacity: 0; }
        html[data-orb-theme="light"] .orb-cosmic-bg--light { opacity: 1; }
        .orb-cosmic-scrim {
            position: absolute;
            inset: 0;
            background: radial-gradient(ellipse at center, rgba(10, 12, 24, 0.14) 0%, rgba(7, 9, 18, 0.42) 100%);
        }
        html[data-orb-theme="light"] .orb-cosmic-scrim {
            background: radial-gradient(ellipse at center, rgba(255, 255, 255, 0.12) 0%, rgba(242, 246, 255, 0.28) 100%);
        }
        .orb-cosmic-canvas {
            position: absolute;
            inset: 0;
            width: 100%;
            height: 100%;
            display: block;
        }

        .gate-shell {
            width: 100%;
            max-width: 960px;
            margin: auto;
            animation: gateReveal 320ms var(--orb-ease) both;
        }

        @keyframes gateReveal {
            from { opacity: 0; transform: translateY(10px); }
            to { opacity: 1; transform: translateY(0); }
        }

        .gate-topbar {
            display: flex;
            align-items: center;
            justify-content: space-between;
            flex-wrap: wrap;
            gap: 12px;
            padding-bottom: 18px;
            margin-bottom: 28px;
            border-bottom: 1px solid var(--orb-border);
        }

        .gate-brand {
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .gate-brand img {
            width: 36px;
            height: 36px;
            border-radius: 8px;
            object-fit: cover;
            border: 1px solid var(--orb-border-strong);
        }

        .gate-brand-title {
            font-size: 15px;
            font-weight: 600;
            color: var(--orb-text);
            letter-spacing: -0.02em;
        }

        .gate-brand-sub {
            font-family: 'JetBrains Mono', monospace;
            font-size: 11px;
            color: var(--orb-primary);
        }

        .gate-ip-pill {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 6px 12px;
            border-radius: 9999px;
            background: var(--orb-surface);
            border: 1px solid var(--orb-border);
            font-family: 'JetBrains Mono', monospace;
            font-size: 11.5px;
            color: var(--orb-text-muted);
        }

        .gate-ip-pill strong {
            color: var(--orb-sage);
            font-weight: 600;
        }

        .gate-dot {
            width: 7px;
            height: 7px;
            border-radius: 50%;
            background: var(--orb-primary);
        }

        .gate-header {
            margin-bottom: 28px;
            max-width: 600px;
        }

        .gate-header h1 {
            margin: 0 0 10px 0;
            font-size: clamp(1.75rem, 3.2vw, 2.5rem);
            font-weight: 500;
            line-height: 1.08;
            letter-spacing: -0.03em;
            color: var(--orb-text);
        }

        .gate-header p {
            margin: 0;
            font-size: 15px;
            line-height: 1.6;
            color: var(--orb-text-muted);
        }

        .role-options {
            display: grid;
            grid-template-columns: repeat(3, minmax(0, 1fr));
            gap: 16px;
        }

        @media (max-width: 767px) {
            .role-options {
                grid-template-columns: 1fr;
            }
        }

        .role-box {
            background: rgba(15, 17, 30, 0.50);
            backdrop-filter: blur(18px) saturate(160%);
            -webkit-backdrop-filter: blur(18px) saturate(160%);
            border: 1px solid rgba(255, 255, 255, 0.15);
            border-radius: 8px;
            padding: 24px;
            text-decoration: none;
            color: var(--orb-text-body);
            display: flex;
            flex-direction: column;
            gap: 14px;
            cursor: pointer;
            box-shadow: 0 10px 32px -10px rgba(0, 0, 0, 0.5), inset 0 1px 0 rgba(255, 255, 255, 0.10);
            transition: border-color 150ms var(--orb-ease),
                        background-color 150ms var(--orb-ease),
                        transform 150ms var(--orb-ease);
        }

        html[data-orb-theme="light"] .role-box {
            background: rgba(255, 255, 255, 0.54);
            border-color: rgba(255, 255, 255, 0.78);
            box-shadow: 0 8px 30px -10px rgba(24, 34, 72, 0.14), 0 0 0 1px rgba(23, 28, 52, 0.06), inset 0 1px 0 rgba(255, 255, 255, 0.9);
        }

        .role-box:hover,
        .role-box:focus-visible {
            background: var(--orb-surface-raised);
            border-color: var(--orb-primary);
            outline: none;
        }

        .role-box:active {
            transform: translateY(1px);
        }

        .role-icon {
            width: 42px;
            height: 42px;
            border-radius: 8px;
            background: var(--orb-bg-deep);
            border: 1px solid var(--orb-border);
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: 16px;
            color: var(--orb-sage);
            transition: border-color 150ms var(--orb-ease), color 150ms var(--orb-ease);
        }

        .role-box:hover .role-icon {
            border-color: rgba(255, 122, 89, 0.45);
            color: var(--orb-primary);
        }

        .role-name {
            font-size: 1.05rem;
            font-weight: 600;
            color: var(--orb-text);
            letter-spacing: -0.015em;
        }

        .role-description {
            font-size: 13.5px;
            line-height: 1.55;
            color: var(--orb-text-muted);
            flex: 1;
        }

        .role-action {
            font-family: 'JetBrains Mono', monospace;
            font-size: 11.5px;
            font-weight: 600;
            color: var(--orb-primary);
            padding-top: 12px;
            border-top: 1px solid rgba(203, 225, 204, 0.08);
            display: flex;
            align-items: center;
            justify-content: space-between;
        }

        .modal-overlay {
            display: none;
            position: fixed;
            z-index: 1000;
            inset: 0;
            background-color: rgba(10, 10, 10, 0.76);
            backdrop-filter: blur(6px);
            justify-content: center;
            align-items: center;
            padding: 16px;
        }

        .modal-content {
            background-color: var(--orb-surface);
            border: 1px solid var(--orb-border-strong);
            padding: 28px;
            border-radius: 8px;
            box-shadow: 0 20px 50px rgba(0, 0, 0, 0.75);
            max-width: 430px;
            width: 100%;
            position: relative;
        }

        .modal-content h2 {
            margin: 0 0 8px 0;
            font-size: 1.18rem;
            font-weight: 600;
            color: var(--orb-text);
            letter-spacing: -0.015em;
        }

        .modal-content p {
            margin: 0 0 16px 0;
            font-size: 13.5px;
            line-height: 1.6;
            color: var(--orb-text-muted);
        }

        .modal-close-btn {
            position: absolute;
            top: 14px;
            right: 16px;
            width: 30px;
            height: 30px;
            border-radius: 6px;
            border: 1px solid transparent;
            background: transparent;
            color: var(--orb-text-muted);
            font-size: 20px;
            line-height: 1;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            justify-content: center;
        }

        .modal-close-btn:hover {
            color: var(--orb-primary);
            border-color: var(--orb-border);
        }

        #ip-display {
            font-family: 'JetBrains Mono', monospace;
            font-size: 1.25rem;
            font-weight: 600;
            color: var(--orb-sage);
            background-color: var(--orb-bg-deep);
            border: 1px solid var(--orb-border);
            padding: 12px 16px;
            border-radius: 8px;
            margin: 14px 0 18px;
            text-align: center;
            user-select: all;
        }

        .modal-actions {
            display: flex;
            gap: 10px;
            justify-content: flex-end;
            margin-top: 20px;
        }

        .btn-gate {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            padding: 10px 18px;
            border-radius: 8px;
            text-decoration: none;
            font-weight: 600;
            font-size: 13.5px;
            border: 1px solid transparent;
            cursor: pointer;
            transition: background-color 140ms var(--orb-ease), border-color 140ms var(--orb-ease);
        }

        .btn-gate-primary {
            background-color: var(--orb-primary);
            color: #141414;
        }
        .btn-gate-primary:hover {
            background-color: var(--orb-accent);
        }

        .btn-gate-wa {
            background-color: rgba(110, 231, 183, 0.16);
            border-color: rgba(110, 231, 183, 0.4);
            color: var(--orb-ok);
            width: 100%;
        }
        .btn-gate-wa:hover {
            background-color: rgba(110, 231, 183, 0.26);
            color: #FFFFFF;
        }

        .btn-gate-ghost {
            background-color: var(--orb-bg-deep);
            border-color: var(--orb-border);
            color: var(--orb-text-muted);
        }
        .btn-gate-ghost:hover {
            border-color: var(--orb-border-strong);
            color: var(--orb-text);
        }

        @media (prefers-reduced-motion: reduce) {
            *, *::before, *::after { animation-duration: 0.01ms !important; transition-duration: 0.01ms !important; }
        }
    </style>
</head>

<body>

    <main class="gate-shell">
        <header class="gate-topbar">
            <div class="gate-brand">
                <img src="dist/img/logo.jpeg" alt="<?= htmlspecialchars($ORB_BRANCH_NAME) ?>">
                <div>
                    <div class="gate-brand-title"><?= htmlspecialchars($ORB_BRANCH_NAME) ?></div>
                    <div class="gate-brand-sub">Operations Center · Access Gate</div>
                </div>
            </div>
            <div class="gate-top-actions">
                <button type="button" class="gate-theme-btn" id="gateThemeToggle" aria-label="Ganti tema Light atau Dark">
                    <i class="fas fa-sun icon-sun" aria-hidden="true"></i>
                    <i class="fas fa-moon icon-moon" aria-hidden="true"></i>
                    <span id="gateThemeLabel">Light</span>
                </button>
                <div class="gate-ip-pill">
                    <span class="gate-dot" aria-hidden="true"></span>
                    <span>IP Terdeteksi:</span>
                    <strong><?php echo htmlspecialchars($visitor_ip); ?></strong>
                </div>
            </div>
        </header>

        <section class="gate-header">
            <h1>Pilih peran operasional Anda</h1>
            <p>IP perangkat Anda belum terdaftar di daftar akses otomatis Admin <?= htmlspecialchars($ORB_BRANCH_CODE) ?>. Pilih peran di bawah untuk masuk ke modul terkait atau ajukan whitelist ke tim EDP.</p>
        </section>

        <section class="role-options" aria-label="Pilihan peran akses">
            <a href="#" onclick="showCheckerModal(event)" class="role-box">
                <span class="role-icon"><i class="fas fa-barcode"></i></span>
                <div class="role-name">Ceker Gudang</div>
                <div class="role-description">Akses langsung ke Monitoring SLP dan rincian Rekap KLIK untuk validasi barang keluar.</div>
                <div class="role-action">
                    <span>Masuk sebagai Ceker</span>
                    <i class="fas fa-chevron-right" style="font-size: 11px;"></i>
                </div>
            </a>

            <a href="#" onclick="showMrModal(event)" class="role-box">
                <span class="role-icon"><i class="fas fa-headset"></i></span>
                <div class="role-name">Member Relations (MR)</div>
                <div class="role-description">Pantau capaian target MR, performa kunjungan, dan riwayat belanja detail member.</div>
                <div class="role-action">
                    <span>Masuk sebagai MR</span>
                    <i class="fas fa-chevron-right" style="font-size: 11px;"></i>
                </div>
            </a>

            <a href="#" onclick="showVisitorModal(event)" class="role-box">
                <span class="role-icon"><i class="fas fa-shield-alt"></i></span>
                <div class="role-name">Permintaan Whitelist IP</div>
                <div class="role-description">Daftarkan IP perangkat ini ke Admin EDP agar mendapatkan akses penuh konsol operasional.</div>
                <div class="role-action">
                    <span>Ajukan Whitelist</span>
                    <i class="fas fa-chevron-right" style="font-size: 11px;"></i>
                </div>
            </a>
        </section>
    </main>

    <div id="visitorModal" class="modal-overlay" role="dialog" aria-modal="true" aria-labelledby="titleVisitor">
        <div class="modal-content">
            <button type="button" class="modal-close-btn" onclick="hideVisitorModal()" aria-label="Tutup">&times;</button>
            <h2 id="titleVisitor">Permintaan Whitelist IP</h2>
            <p>Sistem mendeteksi alamat IP perangkat Anda saat ini:</p>
            <div id="ip-display"><?php echo htmlspecialchars($visitor_ip); ?></div>
            <p>Kirim alamat IP di atas ke Admin EDP via WhatsApp untuk diaktifkan pada daftar akses internal.</p>
            <a href="<?php echo htmlspecialchars($wa_link); ?>" target="_blank" rel="noopener" class="btn-gate btn-gate-wa">
                <i class="fab fa-whatsapp"></i> Kirim IP via WhatsApp
            </a>
        </div>
    </div>

    <div id="checkerModal" class="modal-overlay" role="dialog" aria-modal="true" aria-labelledby="titleChecker">
        <div class="modal-content">
            <button type="button" class="modal-close-btn" onclick="hideCheckerModal()" aria-label="Tutup">&times;</button>
            <h2 id="titleChecker">Konfirmasi Masuk (Ceker)</h2>
            <p>Sesi Anda akan diarahkan ke modul Monitoring SLP dan Sales Detail khusus peran Ceker.</p>
            <div class="modal-actions">
                <button type="button" class="btn-gate btn-gate-ghost" onclick="hideCheckerModal()">Batal</button>
                <a href="konfirmasi_ceker.php" class="btn-gate btn-gate-primary">Lanjutkan Masuk</a>
            </div>
        </div>
    </div>

    <div id="mrModal" class="modal-overlay" role="dialog" aria-modal="true" aria-labelledby="titleMr">
        <div class="modal-content">
            <button type="button" class="modal-close-btn" onclick="hideMrModal()" aria-label="Tutup">&times;</button>
            <h2 id="titleMr">Konfirmasi Masuk (MR)</h2>
            <p>Sesi Anda akan diarahkan ke modul Monitoring MR dan Detail Member khusus peran MR.</p>
            <div class="modal-actions">
                <button type="button" class="btn-gate btn-gate-ghost" onclick="hideMrModal()">Batal</button>
                <a href="konfirmasi_mr.php" class="btn-gate btn-gate-primary">Lanjutkan Masuk</a>
            </div>
        </div>
    </div>

    <script>
        var visitorModal = document.getElementById('visitorModal');
        var checkerModal = document.getElementById('checkerModal');
        var mrModal = document.getElementById('mrModal');

        function showVisitorModal(e) { if (e) e.preventDefault(); visitorModal.style.display = 'flex'; }
        function hideVisitorModal() { visitorModal.style.display = 'none'; }
        function showCheckerModal(e) { if (e) e.preventDefault(); checkerModal.style.display = 'flex'; }
        function hideCheckerModal() { checkerModal.style.display = 'none'; }
        function showMrModal(e) { if (e) e.preventDefault(); mrModal.style.display = 'flex'; }
        function hideMrModal() { mrModal.style.display = 'none'; }

        window.onclick = function(event) {
            if (event.target === visitorModal) hideVisitorModal();
            if (event.target === checkerModal) hideCheckerModal();
            if (event.target === mrModal) hideMrModal();
        };

        document.addEventListener('keydown', function(e) {
            if (e.key === 'Escape') {
                hideVisitorModal();
                hideCheckerModal();
                hideMrModal();
            }
        });

        (function () {
            var btn = document.getElementById('gateThemeToggle');
            var lbl = document.getElementById('gateThemeLabel');
            function syncLabel() {
                var isLight = document.documentElement.getAttribute('data-orb-theme') === 'light';
                if (lbl) lbl.textContent = isLight ? 'Dark' : 'Light';
            }
            syncLabel();
            if (btn) {
                btn.addEventListener('click', function () {
                    var next = document.documentElement.getAttribute('data-orb-theme') === 'light' ? 'dark' : 'light';
                    document.documentElement.setAttribute('data-orb-theme', next);
                    try { localStorage.setItem('orb_theme', next); } catch (e) {}
                    syncLabel();
                });
            }
        })();
    </script>
    <script src="assets/orbital/orbital-cosmic.js?v=<?= @filemtime(__DIR__ . '/assets/orbital/orbital-cosmic.js') ?: time() ?>"></script>

</body>

</html>