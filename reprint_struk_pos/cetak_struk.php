<?php
require_once '../connection/index.php';

function formatStrukText(?string $struk): string
{
    if ($struk === null) {
        return '';
    }
    $decoded = htmlspecialchars_decode($struk, ENT_QUOTES);
    $normalized = str_replace(["\\r\\n", "\\n", "\r\n", "\r"], "\n", $decoded);
    return trim($normalized, "\r\n");
}

$trxNo = trim($_REQUEST['trxno'] ?? '');
$trxDate = trim($_REQUEST['date'] ?? '');
$action = strtolower(trim($_REQUEST['action'] ?? 'print'));

if ($trxNo === '') {
    http_response_code(400);
    echo 'Parameter nomor transaksi (trxno) wajib diisi.';
    pg_close($conn);
    exit;
}

$params = [$trxNo];
$sql = "
SELECT
    to_char(sig_transactiondate, 'dd-mm-yyyy') AS tanggal_display,
    to_char(sig_transactiondate, 'yyyy-mm-dd') AS tanggal_iso,
    sig_cashierid,
    sig_cashierstation,
    sig_transactionno,
    sig_invoice,
    sig_kodemember,
    sig_struk::TEXT AS sig_struk
FROM tbmaster_struk_igr
WHERE sig_transactionno = $1
";

if ($trxDate !== '') {
    $params[] = $trxDate;
    $sql .= ' AND sig_transactiondate = $2';
}
$sql .= ' LIMIT 1';

$res = pg_query_params($conn, $sql, $params);
$row = $res ? pg_fetch_assoc($res) : false;

if (!$row) {
    http_response_code(404);
    echo 'Data struk tidak ditemukan.';
    pg_close($conn);
    exit;
}

pg_close($conn);

$strukText = formatStrukText($row['sig_struk']);
$safeFileName = preg_replace('/[^A-Za-z0-9_-]/', '_', $row['sig_transactionno']);

if ($action === 'txt') {
    header('Content-Type: text/plain; charset=UTF-8');
    header('Content-Disposition: attachment; filename="struk_' . $safeFileName . '.txt"');

    echo $strukText . "\n";
    exit;
}
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Struk <?php echo htmlspecialchars($row['sig_transactionno']); ?></title>
    <style>
        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            padding: 20px;
            background: #eef1f5;
            font-family: "Courier New", Courier, monospace;
            color: #000;
            display: flex;
            flex-direction: column;
            align-items: center;
        }

        .toolbar {
            margin-bottom: 16px;
            display: flex;
            gap: 8px;
            flex-wrap: wrap;
            justify-content: center;
            align-items: center;
        }

        .paper-select {
            padding: 7px 10px;
            border: 1px solid #ced4da;
            border-radius: 4px;
            font-family: Arial, sans-serif;
            font-size: 13px;
            background: #fff;
            color: #212529;
        }

        .paper-check {
            display: inline-flex;
            align-items: center;
            gap: 5px;
            font-family: Arial, sans-serif;
            font-size: 13px;
            background: #fff;
            color: #212529;
            padding: 6px 10px;
            border: 1px solid #ced4da;
            border-radius: 4px;
            cursor: pointer;
            user-select: none;
        }

        .btn {
            border: none;
            border-radius: 4px;
            padding: 8px 14px;
            font-family: Arial, sans-serif;
            font-size: 13px;
            font-weight: 600;
            cursor: pointer;
            text-decoration: none;
            color: #fff;
        }

        .btn-print {
            background: #007bff;
        }

        .btn-txt {
            background: #28a745;
        }

        .btn-close {
            background: #6c757d;
        }

        .receipt-paper {
            width: 80mm;
            max-width: 100%;
            background: #fff;
            padding: 10px 6px;
            box-shadow: 0 2px 12px rgba(0, 0, 0, 0.15);
            color: #000000;
            --receipt-scale: 1;
        }

        .receipt-paper.paper-58 {
            width: 58mm;
            padding: 6px 4px;
        }

        .receipt-paper.weight-extra,
        .receipt-paper.weight-extra pre.receipt-body {
            -webkit-text-stroke: 0.25px #000000;
        }

        .receipt-header {
            text-align: center;
            margin-bottom: 6px;
        }

        .receipt-header img {
            max-width: calc(150px * var(--receipt-scale));
            height: auto;
            margin-bottom: 6px;
        }

        .receipt-paper.paper-58 .receipt-header img {
            max-width: calc(110px * var(--receipt-scale));
        }

        .store-name {
            font-family: 'Consolas', 'Lucida Console', 'Courier New', monospace;
            font-weight: 700;
            font-size: calc(15px * var(--receipt-scale));
            color: #000000;
        }

        .store-meta {
            font-family: 'Consolas', 'Lucida Console', 'Courier New', monospace;
            font-weight: 700;
            font-size: calc(12px * var(--receipt-scale));
            line-height: 1.35;
            color: #000000;
        }

        .receipt-paper.paper-58 .store-name {
            font-size: calc(12px * var(--receipt-scale));
        }

        .receipt-paper.paper-58 .store-meta,
        .receipt-paper.paper-58 .reprint-badge {
            font-size: calc(9.5px * var(--receipt-scale));
        }

        .reprint-badge {
            margin-top: 6px;
            font-family: 'Consolas', 'Lucida Console', 'Courier New', monospace;
            font-size: calc(12px * var(--receipt-scale));
            font-weight: 700;
            color: #000000;
            border-top: 1px dashed #000000;
            border-bottom: 1px dashed #000000;
            padding: 2px 0;
        }

        pre.receipt-body {
            margin: 6px 0 0 0;
            font-family: 'Consolas', 'Lucida Console', 'Courier New', monospace;
            font-weight: 700;
            font-size: calc(11.5px * var(--receipt-scale));
            line-height: 1.35;
            color: #000000;
            white-space: pre-wrap;
            word-break: break-word;
            -webkit-font-smoothing: none;
            text-rendering: optimizeSpeed;
        }

        .receipt-paper.paper-58 pre.receipt-body {
            font-size: calc(8.2px * var(--receipt-scale));
            line-height: 1.3;
        }

        @media print {
            * {
                color: #000000 !important;
                -webkit-print-color-adjust: exact !important;
                print-color-adjust: exact !important;
            }

            html,
            body {
                display: block !important;
                background: #ffffff !important;
                margin: 0 !important;
                padding: 0 !important;
                width: 100% !important;
                height: auto !important;
            }

            .no-print {
                display: none !important;
            }

            .receipt-paper,
            .receipt-paper.paper-58 {
                box-shadow: none !important;
                width: 100% !important;
                max-width: 100% !important;
                margin: 0 !important;
                padding: 0 !important;
            }

            .receipt-header img {
                filter: grayscale(100%) contrast(250%);
            }
        }
    </style>
    <style id="dynamicPrintPageStyle"></style>
</head>

<body>
    <div class="toolbar no-print">
        <select id="paperWidthSelect" class="paper-select" title="Lebar Kertas Thermal">
            <option value="80">Kertas 80mm</option>
            <option value="58">Kertas 58mm</option>
        </select>
        <select id="fontScaleSelect" class="paper-select" title="Ukuran Teks Cetak">
            <option value="0.9">Ukuran Kecil</option>
            <option value="1" selected>Ukuran Pas (Default)</option>
            <option value="1.05">Ukuran Agak Besar</option>
            <option value="1.1">Ukuran Maksimal</option>
        </select>
        <select id="textWeightSelect" class="paper-select" title="Ketebalan Teks Cetak">
            <option value="bold">Teks Tebal (Default)</option>
            <option value="extra">Extra Tebal (Anti Pudar)</option>
        </select>
        <label class="paper-check" title="Centang hanya saat Save as PDF agar 1 halaman utuh tanpa terpotong">
            <input type="checkbox" id="fitOnePageCheck"> Fit 1 Halaman (PDF)
        </label>
        <button type="button" class="btn btn-print" onclick="printReceipt()">Print / Save PDF</button>
        <a class="btn btn-txt" href="cetak_struk.php?trxno=<?php echo urlencode($row['sig_transactionno']); ?>&date=<?php echo urlencode($row['tanggal_iso']); ?>&action=txt">Download TXT</a>
        <button type="button" class="btn btn-close" onclick="window.close()">Tutup</button>
    </div>

    <div id="receiptPaper" class="receipt-paper">
        <div class="receipt-header">
            <div class="reprint-badge">** REPRINT STRUK POS **</div>
        </div>

        <pre class="receipt-body"><?php echo htmlspecialchars($strukText); ?></pre>
    </div>

    <script>
        function applyDynamicPageSize() {
            const selectEl = document.getElementById('paperWidthSelect');
            const scaleEl = document.getElementById('fontScaleSelect');
            const weightEl = document.getElementById('textWeightSelect');
            const fitEl = document.getElementById('fitOnePageCheck');
            const paperEl = document.getElementById('receiptPaper');
            const styleEl = document.getElementById('dynamicPrintPageStyle');
            if (!selectEl || !paperEl || !styleEl) return;

            const widthMm = selectEl.value === '58' ? 58 : 80;
            const scale = scaleEl ? (parseFloat(scaleEl.value) || 1) : 1;
            const fitOnePage = fitEl ? fitEl.checked : false;

            paperEl.classList.toggle('paper-58', widthMm === 58);
            paperEl.style.setProperty('--receipt-scale', scale);
            if (weightEl) {
                paperEl.classList.toggle('weight-extra', weightEl.value === 'extra');
            }

            if (fitOnePage) {
                // Mode Save as PDF 1 halaman utuh: sesuaikan tinggi @page ke isi konten
                const pxHeight = paperEl.scrollHeight;
                const heightMm = Math.max(60, Math.ceil(pxHeight / 3.7795275591) + 12);
                styleEl.textContent = `@media print {
                    @page {
                        size: ${widthMm}mm ${heightMm}mm;
                        margin: 2mm 4mm;
                    }
                }`;
            } else {
                // Mode Printer Thermal: margin kiri-kanan 4mm agar aman dari tepi mati head thermal
                styleEl.textContent = `@media print {
                    @page {
                        margin: 2mm 4mm;
                    }
                }`;
            }
        }

        function printReceipt() {
            applyDynamicPageSize();
            window.print();
        }

        document.addEventListener('DOMContentLoaded', function() {
            const selectEl = document.getElementById('paperWidthSelect');
            const scaleEl = document.getElementById('fontScaleSelect');
            const weightEl = document.getElementById('textWeightSelect');
            const fitEl = document.getElementById('fitOnePageCheck');
            const savedWidth = localStorage.getItem('reprint_struk_paper_width');
            const savedScale = localStorage.getItem('reprint_struk_font_scale');
            const savedWeight = localStorage.getItem('reprint_struk_text_weight');
            const savedFit = localStorage.getItem('reprint_struk_fit_one_page');

            if (savedWidth === '58' || savedWidth === '80') {
                selectEl.value = savedWidth;
            }
            if (scaleEl && savedScale && Array.from(scaleEl.options).some(o => o.value === savedScale)) {
                scaleEl.value = savedScale;
            }
            if (weightEl && (savedWeight === 'bold' || savedWeight === 'extra')) {
                weightEl.value = savedWeight;
            }
            if (fitEl && savedFit === '1') {
                fitEl.checked = true;
            }

            selectEl.addEventListener('change', function() {
                localStorage.setItem('reprint_struk_paper_width', selectEl.value);
                applyDynamicPageSize();
            });

            if (scaleEl) {
                scaleEl.addEventListener('change', function() {
                    localStorage.setItem('reprint_struk_font_scale', scaleEl.value);
                    applyDynamicPageSize();
                });
            }

            if (weightEl) {
                weightEl.addEventListener('change', function() {
                    localStorage.setItem('reprint_struk_text_weight', weightEl.value);
                    applyDynamicPageSize();
                });
            }

            if (fitEl) {
                fitEl.addEventListener('change', function() {
                    localStorage.setItem('reprint_struk_fit_one_page', fitEl.checked ? '1' : '0');
                    applyDynamicPageSize();
                });
            }

            applyDynamicPageSize();
        });

        window.addEventListener('load', function() {
            applyDynamicPageSize();
            <?php if (isset($_GET['auto']) && $_GET['auto'] === '1') : ?>
            setTimeout(function() {
                printReceipt();
            }, 250);
            <?php endif; ?>
        });

        window.addEventListener('beforeprint', applyDynamicPageSize);
    </script>
</body>

</html>
