<?php
declare(strict_types=1);

/**
 * REST / AJAX API ENDPOINT — MODUL TELEMARKETING MEMBER SPI (GUDANGMR 2H)
 * Seluruh operasi query, simpan aktivitas, keluhan, promo, pengaturan, export CSV, dan AI Analyst.
 */

require_once __DIR__ . '/includes/tm_config.php';
require_once __DIR__ . '/includes/tm_storage.php';
require_once __DIR__ . '/includes/tm_pg_repo.php';
require_once __DIR__ . '/includes/tm_service.php';

$action = trim((string)($_GET['action'] ?? $_POST['action'] ?? ''));

// Lepas lock file session PHP agar request AJAX paralel tidak saling antri/blocking
if ($action !== 'save_activity' && session_status() === PHP_SESSION_ACTIVE) {
    session_write_close();
}

function readJsonBody(): array {
    $raw = file_get_contents('php://input');
    if ($raw !== false && trim($raw) !== '') {
        $dec = json_decode($raw, true);
        if (is_array($dec)) return $dec;
    }
    return $_POST;
}

try {
    switch ($action) {
        // ------------------------------------------------------------------
        // D. DASHBOARD UTAMA
        // ------------------------------------------------------------------
        case 'dashboard':
            $data = TelemarketingService::getDashboard(
                (string)($_GET['preset'] ?? 'month'),
                $_GET['start'] ?? null,
                $_GET['end'] ?? null,
                !empty($_GET['refresh'])
            );
            tmJsonResponse(['ok' => true, 'data' => $data]);

        // ------------------------------------------------------------------
        // E. AGENDA KONTAK
        // ------------------------------------------------------------------
        case 'agenda':
            $data = TelemarketingService::getAgenda($_GET);
            tmJsonResponse(['ok' => true, 'data' => $data]);

        // ------------------------------------------------------------------
        // F. AKTIVITAS TELEMARKETING (LIST & CREATE)
        // ------------------------------------------------------------------
        case 'activities':
            $period = tmResolvePeriod((string)($_GET['preset'] ?? 'month'), $_GET['start'] ?? null, $_GET['end'] ?? null);
            $q      = trim((string)($_GET['q'] ?? ''));
            $stFilt = trim((string)($_GET['status'] ?? ''));
            $agFilt = trim((string)($_GET['agent'] ?? ''));
            $page   = max(1, (int)($_GET['page'] ?? 1));
            $limit  = max(10, min(100, (int)($_GET['limit'] ?? 25)));
            $offset = ($page - 1) * $limit;

            $db = TelemarketingStorage::db();
            $where = ["substr(contact_at,1,10) BETWEEN :s AND :e"];
            $bind  = [':s' => $period['start'], ':e' => $period['end']];
            if ($stFilt !== '') { $where[] = "contact_status = :st"; $bind[':st'] = $stFilt; }
            if ($agFilt !== '') { $where[] = "agent_name = :ag"; $bind[':ag'] = $agFilt; }
            if ($q !== '') {
                $where[] = "(cus_kodemember LIKE :q OR summary LIKE :q OR promo_offered LIKE :q OR product_offered LIKE :q OR linked_nopb LIKE :q)";
                $bind[':q'] = '%' . $q . '%';
            }
            $wSql = implode(' AND ', $where);

            $stCnt = $db->prepare("SELECT COUNT(*) FROM tm_activities WHERE {$wSql}");
            $stCnt->execute($bind);
            $total = (int)$stCnt->fetchColumn();

            $stList = $db->prepare("SELECT * FROM tm_activities WHERE {$wSql} ORDER BY contact_at DESC, id DESC LIMIT :lim OFFSET :off");
            foreach ($bind as $k => $v) $stList->bindValue($k, $v);
            $stList->bindValue(':lim', $limit, PDO::PARAM_INT);
            $stList->bindValue(':off', $offset, PDO::PARAM_INT);
            $stList->execute();
            $items = $stList->fetchAll();

            $settings = TelemarketingStorage::getSettings();
            $ds = TelemarketingPgRepo::getMemberMetricsDataset($settings['member_scope'], $period['start'], $period['end'], $period['prev_start'], $period['prev_end']);
            $statusMap = tmContactStatuses();
            foreach ($items as &$it) {
                $it['nama_member']  = $ds['members'][$it['cus_kodemember']]['nama_member'] ?? $it['cus_kodemember'];
                $it['no_hp']        = $ds['members'][$it['cus_kodemember']]['no_hp'] ?? '';
                $it['status_label'] = $statusMap[$it['contact_status']]['label'] ?? $it['contact_status'];
                $it['status_badge'] = $statusMap[$it['contact_status']]['badge'] ?? 'secondary';
            }
            unset($it);

            tmJsonResponse([
                'ok'   => true,
                'data' => [
                    'period'      => $period,
                    'total'       => $total,
                    'page'        => $page,
                    'limit'       => $limit,
                    'total_pages' => max(1, (int)ceil($total / $limit)),
                    'items'       => $items,
                ]
            ]);

        case 'save_activity':
            if ($_SERVER['REQUEST_METHOD'] !== 'POST') tmJsonResponse(['ok' => false, 'error' => 'Method not allowed'], 405);
            $body = readJsonBody();
            $memberCode = strtoupper(trim((string)($body['cus_kodemember'] ?? '')));
            $status     = trim((string)($body['contact_status'] ?? ''));
            $summary    = trim((string)($body['summary'] ?? ''));
            $agentName  = trim((string)($body['agent_name'] ?? tmCurrentAgent()));
            $channel    = trim((string)($body['channel'] ?? 'telepon'));

            if ($memberCode === '' || $summary === '' || !isset(tmContactStatuses()[$status])) {
                tmJsonResponse(['ok' => false, 'error' => 'Member, status kontak valid, dan ringkasan pembicaraan wajib diisi.'], 422);
            }
            if (!in_array($channel, ['telepon', 'whatsapp', 'kunjungan', 'lainnya'], true)) {
                $channel = 'telepon';
            }
            if ($agentName !== '') {
                $_SESSION['tm_agent_name'] = $agentName;
            }

            $contactAt = trim((string)($body['contact_at'] ?? ''));
            if ($contactAt !== '') {
                $contactAt = str_replace('T', ' ', $contactAt);
                if (strlen($contactAt) === 16) $contactAt .= ':00';
            } else {
                $contactAt = date('Y-m-d H:i:s');
            }

            $res = TelemarketingStorage::createActivity([
                'idempotency_key'       => $body['idempotency_key'] ?? '',
                'cus_kodemember'        => $memberCode,
                'contact_at'            => $contactAt,
                'agent_name'            => $agentName ?: 'Telemarketing SPI',
                'channel'               => $channel,
                'contact_status'        => $status,
                'summary'               => $summary,
                'promo_offered'         => trim((string)($body['promo_offered'] ?? '')),
                'promo_code'            => trim((string)($body['promo_code'] ?? '')),
                'product_offered'       => trim((string)($body['product_offered'] ?? '')),
                'plu'                   => trim((string)($body['plu'] ?? '')),
                'member_response'       => trim((string)($body['member_response'] ?? '')),
                'obstacle'              => trim((string)($body['obstacle'] ?? '')),
                'order_potential'       => (float)($body['order_potential'] ?? 0),
                'linked_nopb'           => trim((string)($body['linked_nopb'] ?? '')),
                'followup_date'         => trim((string)($body['followup_date'] ?? '')),
                'notes'                 => trim((string)($body['notes'] ?? '')),
                'close_prev_followups'  => !empty($body['close_prev_followups']),
                'auto_create_complaint' => !empty($body['auto_create_complaint']),
                'complaint_category'    => $body['complaint_category'] ?? 'Lainnya',
                'complaint_dept'        => $body['complaint_dept'] ?? 'Member Relation (MR)',
                'complaint_priority'    => $body['complaint_priority'] ?? 'tinggi',
            ]);
            tmJsonResponse(['ok' => true, 'data' => $res]);

        case 'mark_followup_done':
            if ($_SERVER['REQUEST_METHOD'] !== 'POST') tmJsonResponse(['ok' => false, 'error' => 'Method not allowed'], 405);
            $body = readJsonBody();
            $id = (int)($body['id'] ?? 0);
            if ($id <= 0) tmJsonResponse(['ok' => false, 'error' => 'ID aktivitas tidak valid'], 422);
            $st = TelemarketingStorage::db()->prepare("UPDATE tm_activities SET followup_done = 1 WHERE id = :id");
            $st->execute([':id' => $id]);
            tmJsonResponse(['ok' => true]);

        // ------------------------------------------------------------------
        // G. MEMBER TIDAK AKTIF / BELANJA MENURUN
        // ------------------------------------------------------------------
        case 'inactive_analysis':
            $data = TelemarketingService::getInactiveAnalysis($_GET);
            tmJsonResponse(['ok' => true, 'data' => $data]);

        // ------------------------------------------------------------------
        // H. PROMO & EDUKASI PRODUK
        // ------------------------------------------------------------------
        case 'promos_master':
            $type = trim((string)($_GET['type'] ?? 'all'));
            $q    = trim((string)($_GET['q'] ?? ''));
            $lim  = max(10, min(150, (int)($_GET['limit'] ?? 50)));
            $items = TelemarketingPgRepo::getActiveMasterPromos($type, $q, $lim);
            tmJsonResponse(['ok' => true, 'data' => $items]);

        case 'promo_logs':
            $data = TelemarketingService::getPromoMonitoring($_GET);
            tmJsonResponse(['ok' => true, 'data' => $data]);

        case 'save_promo_log':
            if ($_SERVER['REQUEST_METHOD'] !== 'POST') tmJsonResponse(['ok' => false, 'error' => 'Method not allowed'], 405);
            $body = readJsonBody();
            $m = strtoupper(trim((string)($body['cus_kodemember'] ?? '')));
            $pn = trim((string)($body['promo_name'] ?? ''));
            if ($m === '' || $pn === '') {
                tmJsonResponse(['ok' => false, 'error' => 'Member dan Nama Promo wajib diisi.'], 422);
            }
            $agent = trim((string)($body['agent_name'] ?? tmCurrentAgent()));
            $res = TelemarketingStorage::createPromoLog([
                'idempotency_key'    => $body['idempotency_key'] ?? '',
                'cus_kodemember'     => $m,
                'promo_source'       => $body['promo_source'] ?? 'master_promo',
                'promo_code'         => trim((string)($body['promo_code'] ?? '')),
                'promo_name'         => $pn,
                'promo_period_start' => trim((string)($body['promo_period_start'] ?? '')),
                'promo_period_end'   => trim((string)($body['promo_period_end'] ?? '')),
                'plu'                => trim((string)($body['plu'] ?? '')),
                'product_name'       => trim((string)($body['product_name'] ?? '')),
                'promo_info'         => trim((string)($body['promo_info'] ?? '')),
                'target_segment'     => trim((string)($body['target_segment'] ?? 'Member Merah SPI')),
                'delivered_at'       => date('Y-m-d H:i:s'),
                'agent_name'         => $agent ?: 'Telemarketing SPI',
                'member_response'    => trim((string)($body['member_response'] ?? 'disampaikan')),
                'interest_level'     => trim((string)($body['interest_level'] ?? 'sedang')),
                'followup_date'      => trim((string)($body['followup_date'] ?? '')),
                'linked_nopb'        => trim((string)($body['linked_nopb'] ?? '')),
                'notes'              => trim((string)($body['notes'] ?? '')),
            ]);
            tmJsonResponse(['ok' => true, 'data' => $res]);

        case 'update_promo_log':
            if ($_SERVER['REQUEST_METHOD'] !== 'POST') tmJsonResponse(['ok' => false, 'error' => 'Method not allowed'], 405);
            $body = readJsonBody();
            $id = (int)($body['id'] ?? 0);
            if ($id <= 0) tmJsonResponse(['ok' => false, 'error' => 'ID log promo tidak valid'], 422);
            $upd = TelemarketingStorage::updatePromoLog($id, $body);
            tmJsonResponse(['ok' => true, 'data' => $upd]);

        // ------------------------------------------------------------------
        // I. TARGET BELANJA MEMBER
        // ------------------------------------------------------------------
        case 'target_belanja':
            $data = TelemarketingService::getTargetBelanja($_GET);
            tmJsonResponse(['ok' => true, 'data' => $data]);

        // ------------------------------------------------------------------
        // J. ORDER & PENJUALAN + DETAIL ITEM PB
        // ------------------------------------------------------------------
        case 'orders':
            $data = TelemarketingService::getOrdersWithAttribution($_GET);
            tmJsonResponse(['ok' => true, 'data' => $data]);

        case 'order_items':
            $noPb = trim((string)($_GET['no_pb'] ?? ''));
            if ($noPb === '') tmJsonResponse(['ok' => false, 'error' => 'Nomor PB wajib diisi'], 422);
            $detail = TelemarketingPgRepo::getOrderItems($noPb);
            if (empty($detail)) tmJsonResponse(['ok' => false, 'error' => 'Detail PB tidak ditemukan'], 404);
            tmJsonResponse(['ok' => true, 'data' => $detail]);

        // ------------------------------------------------------------------
        // STOK GUDANG PER ALAMAT RAK + GAMBAR PRODUK + DETAIL PROMO/POTONGAN
        // ------------------------------------------------------------------
        case 'warehouse_stock':
            $data = TelemarketingPgRepo::getWarehouseStockByAddress($_GET);
            tmJsonResponse(['ok' => true, 'data' => $data]);

        case 'product_stock_promo_detail':
            $plu = trim((string)($_GET['plu'] ?? ''));
            if ($plu === '') tmJsonResponse(['ok' => false, 'error' => 'PLU wajib diisi'], 422);
            $detail = TelemarketingPgRepo::getProductStockAndPromoDetail($plu);
            if (empty($detail)) tmJsonResponse(['ok' => false, 'error' => 'Produk tidak ditemukan'], 404);
            tmJsonResponse(['ok' => true, 'data' => $detail]);

        // ------------------------------------------------------------------
        // K. KELUHAN & TINDAK LANJUT
        // ------------------------------------------------------------------
        case 'complaints':
            $data = TelemarketingService::getComplaints($_GET);
            tmJsonResponse(['ok' => true, 'data' => $data]);

        case 'save_complaint':
            if ($_SERVER['REQUEST_METHOD'] !== 'POST') tmJsonResponse(['ok' => false, 'error' => 'Method not allowed'], 405);
            $body = readJsonBody();
            $m   = strtoupper(trim((string)($body['cus_kodemember'] ?? '')));
            $txt = trim((string)($body['complaint_text'] ?? ''));
            if ($m === '' || $txt === '') {
                tmJsonResponse(['ok' => false, 'error' => 'Member dan isi keluhan wajib diisi.'], 422);
            }
            $res = TelemarketingStorage::createComplaint([
                'idempotency_key'  => $body['idempotency_key'] ?? '',
                'cus_kodemember'   => $m,
                'reported_at'      => date('Y-m-d H:i:s'),
                'complaint_text'   => $txt,
                'category'         => trim((string)($body['category'] ?? 'Lainnya')),
                'agent_name'       => trim((string)($body['agent_name'] ?? tmCurrentAgent())),
                'related_dept'     => trim((string)($body['related_dept'] ?? 'Member Relation (MR)')),
                'priority'         => trim((string)($body['priority'] ?? 'sedang')),
                'status'           => trim((string)($body['status'] ?? 'baru')),
                'followup_action'  => trim((string)($body['followup_action'] ?? '')),
                'target_due_date'  => trim((string)($body['target_due_date'] ?? '')),
                'resolution_notes' => trim((string)($body['resolution_notes'] ?? '')),
            ]);
            tmJsonResponse(['ok' => true, 'data' => $res]);

        case 'update_complaint':
            if ($_SERVER['REQUEST_METHOD'] !== 'POST') tmJsonResponse(['ok' => false, 'error' => 'Method not allowed'], 405);
            $body = readJsonBody();
            $id = (int)($body['id'] ?? 0);
            if ($id <= 0) tmJsonResponse(['ok' => false, 'error' => 'ID keluhan tidak valid'], 422);
            $upd = TelemarketingStorage::updateComplaint($id, $body);
            tmJsonResponse(['ok' => true, 'data' => $upd]);

        // ------------------------------------------------------------------
        // L. DATABASE MEMBER & PROFIL TAMBAHAN
        // ------------------------------------------------------------------
        case 'member_detail':
            $code = trim((string)($_GET['code'] ?? ''));
            $detail = TelemarketingService::getMemberDetail($code);
            if (!$detail) tmJsonResponse(['ok' => false, 'error' => 'Member tidak ditemukan pada master Member Merah 2H.'], 404);
            tmJsonResponse(['ok' => true, 'data' => $detail]);

        case 'save_profile':
            if ($_SERVER['REQUEST_METHOD'] !== 'POST') tmJsonResponse(['ok' => false, 'error' => 'Method not allowed'], 405);
            $body = readJsonBody();
            $code = strtoupper(trim((string)($body['cus_kodemember'] ?? '')));
            if ($code === '') tmJsonResponse(['ok' => false, 'error' => 'Kode member wajib diisi'], 422);
            $prof = TelemarketingStorage::saveProfile($code, $body, tmCurrentAgent());
            tmJsonResponse(['ok' => true, 'data' => $prof]);

        case 'search_members':
            $q = strtolower(trim((string)($_GET['q'] ?? '')));
            $settings = TelemarketingStorage::getSettings();
            $period = tmResolvePeriod('month');
            $ds = TelemarketingPgRepo::getMemberMetricsDataset($settings['member_scope'], $period['start'], $period['end'], $period['prev_start'], $period['prev_end']);
            $matches = [];
            foreach ($ds['members'] as $m) {
                if ($q === '' || strpos(strtolower($m['kode_member'] . ' ' . $m['nama_member'] . ' ' . $m['no_hp'] . ' ' . $m['mr']), $q) !== false) {
                    $matches[] = [
                        'kode_member' => $m['kode_member'],
                        'nama_member' => $m['nama_member'],
                        'no_hp'       => $m['no_hp'],
                        'mr'          => $m['mr'],
                        'kecamatan'   => $m['kecamatan'],
                    ];
                    if (count($matches) >= 20) break;
                }
            }
            tmJsonResponse(['ok' => true, 'data' => $matches]);

        case 'search_products':
            $q = trim((string)($_GET['q'] ?? ''));
            $items = TelemarketingPgRepo::searchProducts($q, 15);
            tmJsonResponse(['ok' => true, 'data' => $items]);

        // ------------------------------------------------------------------
        // M. LAPORAN & EXPORT CSV
        // ------------------------------------------------------------------
        case 'reports':
            $data = TelemarketingService::getReports($_GET);
            tmJsonResponse(['ok' => true, 'data' => $data]);

        case 'export_csv':
            $type = trim((string)($_GET['type'] ?? 'agenda'));
            $filename = "telemarketing_{$type}_" . date('Ymd_His') . '.csv';
            header('Content-Type: text/csv; charset=UTF-8');
            header('Content-Disposition: attachment; filename="' . $filename . '"');
            $out = fopen('php://output', 'w');
            fprintf($out, chr(0xEF) . chr(0xBB) . chr(0xBF));

            if ($type === 'agenda') {
                $res = TelemarketingService::getAgenda(array_merge($_GET, ['page' => 1, 'limit' => 2500]));
                fputcsv($out, ['Kode Member', 'Nama Member/Toko', 'No HP', 'Alamat', 'Kecamatan', 'MR', 'Terakhir Belanja', 'Hari Tidak Belanja', 'Nilai Terakhir', 'Status', 'Prioritas', 'Alasan', 'Kontak Terakhir']);
                foreach ($res['items'] as $r) {
                    fputcsv($out, [
                        $r['kode_member'], $r['nama_member'], $r['no_hp'], $r['alamat'], $r['kecamatan'], $r['mr'],
                        $r['last_trx_date'] ?: '-', $r['days_since_trx'] ?? '-', $r['last_trx_value'],
                        $r['status_label'], $r['priority_label'], implode('; ', $r['reasons']), $r['last_contact_at'] ?: '-'
                    ]);
                }
            } elseif ($type === 'inactive') {
                $res = TelemarketingService::getInactiveAnalysis(array_merge($_GET, ['page' => 1, 'limit' => 2500]));
                fputcsv($out, ['Kode Member', 'Nama Member', 'No HP', 'MR', 'Terakhir Belanja', 'Hari Vakum', 'Interval Normal', 'Rata2 Trx', 'Belanja Prev', 'Belanja Skrg', 'Perubahan %', 'Klasifikasi']);
                foreach ($res['items'] as $r) {
                    fputcsv($out, [
                        $r['kode_member'], $r['nama_member'], $r['no_hp'], $r['mr'], $r['last_trx_date'] ?: '-',
                        $r['days_since_trx'] ?? '-', $r['normal_interval'] ?? '-', $r['avg_trx_value'],
                        $r['val_prev'], $r['val_curr'], $r['val_change_pct'] ?? '-', $r['status_label']
                    ]);
                }
            } elseif ($type === 'activities') {
                $period = tmResolvePeriod((string)($_GET['preset'] ?? 'month'), $_GET['start'] ?? null, $_GET['end'] ?? null);
                $st = TelemarketingStorage::db()->prepare("SELECT * FROM tm_activities WHERE substr(contact_at,1,10) BETWEEN :s AND :e ORDER BY contact_at DESC");
                $st->execute([':s' => $period['start'], ':e' => $period['end']]);
                fputcsv($out, ['Waktu Kontak', 'Kode Member', 'Petugas', 'Media', 'Status', 'Ringkasan', 'Promo', 'Produk', 'Kendala', 'Potensi Order', 'No PB Terhubung', 'Follow-up']);
                foreach ($st->fetchAll() as $r) {
                    fputcsv($out, [$r['contact_at'], $r['cus_kodemember'], $r['agent_name'], $r['channel'], $r['contact_status'], $r['summary'], $r['promo_offered'], $r['product_offered'], $r['obstacle'], $r['order_potential'], $r['linked_nopb'], $r['followup_date']]);
                }
            } elseif ($type === 'complaints') {
                $res = TelemarketingService::getComplaints($_GET);
                fputcsv($out, ['No Tiket', 'Tanggal', 'Kode Member', 'Nama Member', 'Kategori', 'Bagian Terkait', 'Prioritas', 'Status', 'Target Selesai', 'Keluhan', 'Tindak Lanjut', 'Catatan Selesai']);
                foreach ($res['items'] as $r) {
                    fputcsv($out, [$r['ticket_no'], $r['reported_at'], $r['cus_kodemember'], $r['nama_member'], $r['category'], $r['related_dept'], $r['priority'], $r['status_label'], $r['target_due_date'], $r['complaint_text'], $r['followup_action'], $r['resolution_notes']]);
                }
            } elseif ($type === 'target_belanja') {
                $res = TelemarketingService::getTargetBelanja(array_merge($_GET, ['page' => 1, 'limit' => 2500]));
                fputcsv($out, ['Kode Member', 'Nama Member', 'MR', 'Target Bulanan', 'Realisasi MTD', 'Kekurangan', 'Pencapaian %', 'Status']);
                foreach ($res['items'] as $r) {
                    fputcsv($out, [$r['kode_member'], $r['nama_member'], $r['mr'], $r['target'], $r['realisasi'], $r['kekurangan'] ?? '-', $r['pencapaian'] ?? '-', $r['status_label']]);
                }
            } elseif ($type === 'promo_logs') {
                $res = TelemarketingService::getPromoMonitoring($_GET);
                fputcsv($out, ['Tanggal', 'Kode Member', 'Nama Member', 'Kode Promo', 'Nama Promo', 'PLU', 'Produk', 'Petugas', 'Respons', 'Minat', 'Follow-up', 'No PB']);
                foreach ($res['logs'] as $r) {
                    fputcsv($out, [$r['delivered_at'], $r['cus_kodemember'], $r['nama_member'], $r['promo_code'], $r['promo_name'], $r['plu'], $r['product_name'], $r['agent_name'], $r['member_response'], $r['interest_level'], $r['followup_date'], $r['linked_nopb']]);
                }
            } elseif ($type === 'orders') {
                $res = TelemarketingService::getOrdersWithAttribution(array_merge($_GET, ['page' => 1, 'limit' => 2500]));
                fputcsv($out, ['Tanggal PB', 'No PB', 'No Trans', 'Kode Member', 'Nama Member', 'MR', 'Nilai Transaksi', 'Item', 'Status PB', 'Pengiriman', 'Est Kirim', 'Atribusi TM', 'Petugas TM']);
                foreach ($res['items'] as $r) {
                    $est = trim(($r['est_kirim_mulai'] ?? '') . ' - ' . ($r['est_kirim_maks'] ?? ''));
                    fputcsv($out, [$r['tgl_pb'], $r['no_pb'], $r['no_trans'], $r['kode_member'], $r['nama_member'], $r['mr'], $r['nilai_transaksi'], $r['jumlah_item'], $r['status_pb'], $r['status_pengiriman'], $est, $r['attribution_label'], $r['attribution_agent']]);
                }
            } elseif ($type === 'warehouse_stock') {
                $res = TelemarketingPgRepo::getWarehouseStockByAddress(array_merge($_GET, ['page' => 1, 'limit' => 2500]));
                fputcsv($out, ['Alamat Rak', 'Kode Rak', 'Tipe Rak', 'PLU', 'Nama Produk', 'Unit', 'Frac', 'Stok Alamat (Pcs)', 'Stok Alamat (Ctn)', 'Stok LPP (Pcs)', 'Harga Normal', 'Harga Promo', 'Hemat Rp', 'Limit Member Merah', 'Limit Reguler Biru', 'Limit Platinum', 'Satuan Limit', 'Exp Date']);
                foreach ($res['items'] as $r) {
                    fputcsv($out, [$r['alamat_rak'], $r['kode_rak'], $r['tipe_label'], $r['plu'], $r['nama_produk'], $r['unit'], $r['frac'], $r['qty_alamat'], $r['qty_ctn'], $r['stok_lpp'], $r['harga_normal'], $r['harga_promo'], $r['hemat_rp'], $r['limit_merah'], $r['limit_biru'], $r['limit_platinum'], $r['limit_unit_label'], $r['exp_date'] ?: '-']);
                }
            }
            fclose($out);
            exit;

        // ------------------------------------------------------------------
        // PENGATURAN KRITERIA & TARGET
        // ------------------------------------------------------------------
        case 'settings':
            tmJsonResponse(['ok' => true, 'data' => TelemarketingStorage::getSettings()]);

        case 'save_settings':
            if ($_SERVER['REQUEST_METHOD'] !== 'POST') tmJsonResponse(['ok' => false, 'error' => 'Method not allowed'], 405);
            $body = readJsonBody();
            $saved = TelemarketingStorage::saveSettings($body, tmCurrentAgent());
            // Bersihkan cache dataset agar cakupan member langsung fresh
            foreach (@glob(TM_CACHE_DIR . '/*.json') ?: [] as $f) {
                @unlink($f);
            }
            tmJsonResponse(['ok' => true, 'data' => $saved]);

        // ------------------------------------------------------------------
        // N. AI ANALYST TERKONTROL
        // ------------------------------------------------------------------
        case 'ai_analyze':
            if ($_SERVER['REQUEST_METHOD'] !== 'POST') tmJsonResponse(['ok' => false, 'error' => 'Method not allowed'], 405);
            $body = readJsonBody();
            $res = TelemarketingService::runAiAnalyst(
                (string)($body['question'] ?? ''),
                (string)($body['preset'] ?? 'month'),
                $body['start'] ?? null,
                $body['end'] ?? null
            );
            tmJsonResponse(['ok' => true, 'data' => $res]);

        // ------------------------------------------------------------------
        // O. VOUCHER / I-KUPON & POIN MEMBER + STATUS SERVER MYPOIN
        // ------------------------------------------------------------------
        case 'vp_server_health':
            tmJsonResponse(['ok' => true, 'data' => TelemarketingPgRepo::getPointServerHealth()]);

        case 'vp_vouchers':
            $status = trim((string)($_GET['status'] ?? 'active')) === 'inactive' ? 'inactive' : 'active';
            $q      = trim((string)($_GET['q'] ?? ''));
            $page   = max(1, (int)($_GET['page'] ?? 1));
            $limit  = max(10, min(100, (int)($_GET['limit'] ?? 30)));
            tmJsonResponse(['ok' => true, 'data' => TelemarketingPgRepo::getVouchers($status, $q, $page, $limit)]);

        case 'vp_member_vouchers':
            $settings = TelemarketingStorage::getSettings();
            $period   = tmResolvePeriod((string)($_GET['preset'] ?? 'month'), $_GET['start'] ?? null, $_GET['end'] ?? null);
            $q        = trim((string)($_GET['q'] ?? ''));
            $page     = max(1, (int)($_GET['page'] ?? 1));
            $limit    = max(10, min(100, (int)($_GET['limit'] ?? 30)));
            $res      = TelemarketingPgRepo::getMemberVouchers($settings['member_scope'], $period['start'], $period['end'], $q, $page, $limit);
            $res['period'] = $period;
            tmJsonResponse(['ok' => true, 'data' => $res]);

        case 'vp_point_history':
            $settings = TelemarketingStorage::getSettings();
            $period   = tmResolvePeriod((string)($_GET['preset'] ?? 'month'), $_GET['start'] ?? null, $_GET['end'] ?? null);
            $type     = trim((string)($_GET['type'] ?? 'all'));
            $q        = trim((string)($_GET['q'] ?? ''));
            $page     = max(1, (int)($_GET['page'] ?? 1));
            $limit    = max(10, min(100, (int)($_GET['limit'] ?? 30)));
            $res      = TelemarketingPgRepo::getPointHistory($settings['member_scope'], $period['start'], $period['end'], $type, $q, $page, $limit);
            $res['period'] = $period;
            tmJsonResponse(['ok' => true, 'data' => $res]);

        case 'vp_member_points':
            $settings = TelemarketingStorage::getSettings();
            $q        = trim((string)($_GET['q'] ?? ''));
            $sort     = trim((string)($_GET['sort'] ?? 'saldo_desc'));
            $page     = max(1, (int)($_GET['page'] ?? 1));
            $limit    = max(10, min(100, (int)($_GET['limit'] ?? 30)));
            tmJsonResponse(['ok' => true, 'data' => TelemarketingPgRepo::getMemberPointsSummary($settings['member_scope'], $q, $sort, $page, $limit)]);

        case 'vp_member_point_detail':
            $code = trim((string)($_GET['kode_member'] ?? ''));
            if ($code === '') tmJsonResponse(['ok' => false, 'error' => 'Kode member wajib diisi'], 422);
            tmJsonResponse(['ok' => true, 'data' => TelemarketingPgRepo::getMemberPointDetail($code)]);

        case 'vp_export_server_errors':
            $format = strtolower(trim((string)($_GET['format'] ?? 'excel')));
            $daysRaw = trim((string)($_GET['days'] ?? '14'));
            $days = ($daysRaw === 'all' || $daysRaw === '0') ? 0 : max(1, min(365, (int)$daysRaw));
            $rows = TelemarketingPgRepo::getPointServerErrorExport($days);
            $tag = $days > 0 ? "{$days}hari" : "semua";
            $fnameBase = "log_error_server_poin_{$tag}_" . date('Ymd_His');

            $enriched = [];
            foreach ($rows as $r) {
                $respJson = json_decode((string)$r['respon_server'], true);
                $errCode = is_array($respJson) ? (string)($respJson['detail_error']['error_code'] ?? $respJson['error_code'] ?? '') : '';
                $errMsg  = is_array($respJson) ? (string)($respJson['detail_error']['message'] ?? $respJson['message'] ?? $r['respon_server']) : (string)$r['respon_server'];
                $reqJson = json_decode((string)$r['request_payload'], true);
                $trxAmt  = is_array($reqJson) ? ($reqJson['trx_amt'] ?? '') : '';
                $ptAmt   = ((int)$r['poin'] > 0) ? (int)$r['poin'] : (is_array($reqJson) ? (int)($reqJson['point_amt'] ?? 0) : 0);

                $enriched[] = [
                    'waktu_error'    => $r['waktu_error'],
                    'id_trx_log'     => $r['id_transaksi_log'],
                    'kode_transaksi' => $r['kode_transaksi'],
                    'kode_promo'     => $r['kode_promo'],
                    'kode_member'    => $r['kode_member'],
                    'nama_member'    => $r['nama_member'],
                    'mr'             => $r['mr'],
                    'no_hp_mypoin'   => $r['no_hp_mypoin'],
                    'tgl_pb'         => $r['tgl_pb'] ?: '-',
                    'poin'           => $ptAmt,
                    'nilai_belanja'  => $trxAmt,
                    'flag_update'    => $r['flag_update'],
                    'error_code'     => $errCode ?: '-',
                    'pesan_error'    => $errMsg,
                    'respon_raw'     => $r['respon_server'],
                ];
            }

            if ($format === 'csv') {
                header('Content-Type: text/csv; charset=UTF-8');
                header('Content-Disposition: attachment; filename="' . $fnameBase . '.csv"');
                $out = fopen('php://output', 'w');
                fprintf($out, chr(0xEF) . chr(0xBB) . chr(0xBF));
                fputcsv($out, ['Waktu Error', 'ID Transaksi Log', 'Kode Transaksi', 'Kode Promo', 'Kode Member', 'Nama Member', 'MR', 'No HP MyPoin', 'Tgl PB', 'Poin', 'Nilai Belanja', 'Flag Update', 'Error Code', 'Pesan Error', 'Respon Server Raw']);
                foreach ($enriched as $er) {
                    fputcsv($out, array_values($er));
                }
                fclose($out);
                exit;
            }

            header('Content-Type: application/vnd.ms-excel; charset=UTF-8');
            header('Content-Disposition: attachment; filename="' . $fnameBase . '.xls"');
            echo "\xEF\xBB\xBF";
            echo '<html xmlns:x="urn:schemas-microsoft-com:office:excel"><head><meta charset="UTF-8"><style>';
            echo 'table{border-collapse:collapse;font-family:Calibri,Arial,sans-serif;font-size:11pt;}';
            echo 'th{background:#dc3545;color:#fff;font-weight:bold;border:1px solid #999;padding:6px 8px;text-align:left;}';
            echo 'td{border:1px solid #ccc;padding:5px 8px;vertical-align:top;}';
            echo '.txt{mso-number-format:"\@";} .num{mso-number-format:"#,##0";text-align:right;}';
            echo '</style></head><body>';
            echo '<h3>Laporan Error Sinkronisasi Server Poin (MyPoin) — Cabang 2H</h3>';
            echo '<p>Cakupan: ' . ($days > 0 ? "{$days} Hari Terakhir" : "Semua Data") . ' &bull; Total Error: ' . count($enriched) . ' &bull; Dicetak: ' . date('Y-m-d H:i:s') . '</p>';
            echo '<table><thead><tr>';
            foreach (['Waktu Error', 'ID Transaksi Log', 'Kode Transaksi', 'Kode Promo', 'Kode Member', 'Nama Member', 'MR', 'No HP MyPoin', 'Tgl PB', 'Poin', 'Nilai Belanja', 'Flag Update', 'Error Code', 'Pesan Error', 'Respon Server Raw'] as $h) {
                echo '<th>' . htmlspecialchars($h) . '</th>';
            }
            echo '</tr></thead><tbody>';
            foreach ($enriched as $er) {
                echo '<tr>';
                echo '<td class="txt">' . htmlspecialchars((string)$er['waktu_error']) . '</td>';
                echo '<td class="txt">' . htmlspecialchars((string)$er['id_trx_log']) . '</td>';
                echo '<td class="txt">' . htmlspecialchars((string)$er['kode_transaksi']) . '</td>';
                echo '<td class="txt">' . htmlspecialchars((string)$er['kode_promo']) . '</td>';
                echo '<td class="txt">' . htmlspecialchars((string)$er['kode_member']) . '</td>';
                echo '<td>' . htmlspecialchars((string)$er['nama_member']) . '</td>';
                echo '<td class="txt">' . htmlspecialchars((string)$er['mr']) . '</td>';
                echo '<td class="txt">' . htmlspecialchars((string)$er['no_hp_mypoin']) . '</td>';
                echo '<td class="txt">' . htmlspecialchars((string)$er['tgl_pb']) . '</td>';
                echo '<td class="num">' . (int)$er['poin'] . '</td>';
                echo '<td class="num">' . ($er['nilai_belanja'] !== '' ? (float)$er['nilai_belanja'] : 0) . '</td>';
                echo '<td class="txt">' . htmlspecialchars((string)$er['flag_update']) . '</td>';
                echo '<td class="txt">' . htmlspecialchars((string)$er['error_code']) . '</td>';
                echo '<td>' . htmlspecialchars((string)$er['pesan_error']) . '</td>';
                echo '<td class="txt">' . htmlspecialchars((string)$er['respon_raw']) . '</td>';
                echo '</tr>';
            }
            echo '</tbody></table></body></html>';
            exit;

        default:
            tmJsonResponse(['ok' => false, 'error' => 'Action tidak dikenali: ' . $action], 400);
    }
} catch (Throwable $e) {
    tmJsonResponse(['ok' => false, 'error' => $e->getMessage()], 500);
}
