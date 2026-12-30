<?php
if (session_status() === PHP_SESSION_NONE) {
    @session_start();
}
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Generator Template RKM | SPI BDG 2P</title>
    <link rel="icon" type="image/png" href="img/favicon.png">
    <!-- Font Awesome Icons -->
    <link rel="stylesheet" href="plugins/fontawesome-free/css/all.min.css">
    <!-- overlayScrollbars -->
    <link rel="stylesheet" href="plugins/overlayScrollbars/css/OverlayScrollbars.min.css">
    <!-- Bootstrap & AdminLTE -->
    <link rel="stylesheet" href="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/css/bootstrap.min.css">
    <link rel="stylesheet" href="dist/css/adminlte.min.css">
    <link rel="stylesheet" href="rkm/style.css?v=<?= @filemtime(__DIR__ . '/rkm/style.css') ?: time() ?>">
    <script src="https://cdn.sheetjs.com/xlsx-0.19.3/package/dist/xlsx.full.min.js"></script>
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />
    <?php include("includes/orbital_head.php"); ?>
</head>

<body class="hold-transition dark-mode sidebar-mini layout-fixed layout-navbar-fixed layout-footer-fixed">
    <div class="wrapper">

        <!-- navbar -->
        <?php include("navbar/index.php") ?>
        <!-- /.navbar -->

        <!-- sidebar -->
        <?php include("sidebar/index.php") ?>
        <!-- endsidebar -->

        <!-- Content Wrapper -->
        <div class="content-wrapper">
            <div class="content-header rkm-page-header">
                <div class="container-fluid">
                    <div class="row align-items-center">
                        <div class="col-sm-7">
                            <h1 class="m-0 rkm-main-heading">Generator Template Jadwal RKM</h1>
                            <p class="rkm-heading-sub mb-0">Susun jadwal kunjungan harian MR otomatis berdasarkan kedekatan wilayah &amp; koordinat toko, tinjau rute, lalu unduh template siap unggah.</p>
                        </div>
                        <div class="col-sm-5 mt-2 mt-sm-0">
                            <ol class="breadcrumb float-sm-right mb-0">
                                <li class="breadcrumb-item"><a href="targetmr.php">MR</a></li>
                                <li class="breadcrumb-item active">Generator RKM</li>
                            </ol>
                        </div>
                    </div>
                </div>
            </div>

            <section class="content">
                <div class="container-fluid">
                    <?php include "rkm/index.php"; ?>
                </div>
            </section>
        </div>

        <aside class="control-sidebar control-sidebar-dark"></aside>

        <?php include "footer/index.php" ?>
    </div>

    <script src="plugins/jquery/jquery.min.js"></script>
    <script src="plugins/bootstrap/js/bootstrap.bundle.min.js"></script>
    <script src="plugins/overlayScrollbars/js/jquery.overlayScrollbars.min.js"></script>
    <script src="dist/js/adminlte.js"></script>
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
    <script src="rkm/script.js?v=<?= @filemtime(__DIR__ . '/rkm/script.js') ?: time() ?>"></script>
</body>

</html>
