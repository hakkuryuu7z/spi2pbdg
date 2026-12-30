<?php
declare(strict_types=1);

/**
 * STORAGE LAYER OPERASIONAL TELEMARKETING (ACID SQLite PDO)
 * Menyimpan data operasional yang belum ada di spibdg2h:
 * - tm_settings, tm_member_profiles, tm_activities, tm_promo_logs, tm_complaints, tm_ai_logs
 * Tidak menduplikasi tabel master existing. Relasi penuh via cus_kodemember.
 */

require_once __DIR__ . '/tm_config.php';

class TelemarketingStorage {
    private static ?PDO $db = null;

    public static function db(): PDO {
        if (self::$db !== null) {
            return self::$db;
        }
        $pdo = new PDO('sqlite:' . TM_SQLITE_FILE, null, null, [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ]);
        $pdo->exec('PRAGMA journal_mode = WAL');
        $pdo->exec('PRAGMA foreign_keys = ON');
        $pdo->exec('PRAGMA busy_timeout = 5000');

        self::$db = $pdo;
        self::migrate($pdo);
        return self::$db;
    }

    private static function migrate(PDO $pdo): void {
        $pdo->exec("
            CREATE TABLE IF NOT EXISTS tm_settings (
                setting_key TEXT PRIMARY KEY,
                setting_value TEXT NOT NULL,
                description TEXT,
                updated_by TEXT,
                updated_at TEXT NOT NULL DEFAULT (datetime('now','localtime'))
            );

            CREATE TABLE IF NOT EXISTS tm_member_profiles (
                cus_kodemember TEXT PRIMARY KEY,
                alt_phone TEXT,
                alt_contact_name TEXT,
                store_needs TEXT,
                preferred_call_day TEXT,
                preferred_call_time TEXT,
                tele_status TEXT DEFAULT 'normal',
                is_target_priority INTEGER NOT NULL DEFAULT 0,
                custom_min_target REAL,
                notes TEXT,
                updated_by TEXT,
                updated_at TEXT NOT NULL DEFAULT (datetime('now','localtime'))
            );

            CREATE TABLE IF NOT EXISTS tm_activities (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                idempotency_key TEXT UNIQUE,
                cus_kodemember TEXT NOT NULL,
                contact_at TEXT NOT NULL DEFAULT (datetime('now','localtime')),
                agent_name TEXT NOT NULL,
                channel TEXT NOT NULL DEFAULT 'telepon',
                contact_status TEXT NOT NULL,
                summary TEXT NOT NULL,
                promo_offered TEXT,
                promo_code TEXT,
                product_offered TEXT,
                member_response TEXT,
                obstacle TEXT,
                order_potential REAL NOT NULL DEFAULT 0,
                linked_nopb TEXT,
                followup_date TEXT,
                followup_done INTEGER NOT NULL DEFAULT 0,
                notes TEXT,
                created_at TEXT NOT NULL DEFAULT (datetime('now','localtime'))
            );
            CREATE INDEX IF NOT EXISTS idx_tm_act_member ON tm_activities (cus_kodemember, contact_at DESC);
            CREATE INDEX IF NOT EXISTS idx_tm_act_date ON tm_activities (contact_at DESC);
            CREATE INDEX IF NOT EXISTS idx_tm_act_status ON tm_activities (contact_status);
            CREATE INDEX IF NOT EXISTS idx_tm_act_followup ON tm_activities (followup_date, followup_done);
            CREATE INDEX IF NOT EXISTS idx_tm_act_agent ON tm_activities (agent_name, contact_at DESC);

            CREATE TABLE IF NOT EXISTS tm_promo_logs (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                idempotency_key TEXT UNIQUE,
                activity_id INTEGER,
                cus_kodemember TEXT NOT NULL,
                promo_source TEXT NOT NULL DEFAULT 'manual',
                promo_code TEXT,
                promo_name TEXT NOT NULL,
                promo_period_start TEXT,
                promo_period_end TEXT,
                plu TEXT,
                product_name TEXT,
                promo_info TEXT,
                target_segment TEXT,
                delivered_at TEXT NOT NULL DEFAULT (datetime('now','localtime')),
                agent_name TEXT NOT NULL,
                member_response TEXT NOT NULL DEFAULT 'disampaikan',
                interest_level TEXT NOT NULL DEFAULT 'sedang',
                followup_date TEXT,
                linked_nopb TEXT,
                notes TEXT,
                created_at TEXT NOT NULL DEFAULT (datetime('now','localtime')),
                FOREIGN KEY(activity_id) REFERENCES tm_activities(id) ON DELETE SET NULL
            );
            CREATE INDEX IF NOT EXISTS idx_tm_promo_member ON tm_promo_logs (cus_kodemember, delivered_at DESC);
            CREATE INDEX IF NOT EXISTS idx_tm_promo_date ON tm_promo_logs (delivered_at DESC);
            CREATE INDEX IF NOT EXISTS idx_tm_promo_code ON tm_promo_logs (promo_code);

            CREATE TABLE IF NOT EXISTS tm_complaints (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                idempotency_key TEXT UNIQUE,
                ticket_no TEXT UNIQUE NOT NULL,
                cus_kodemember TEXT NOT NULL,
                reported_at TEXT NOT NULL DEFAULT (datetime('now','localtime')),
                complaint_text TEXT NOT NULL,
                category TEXT NOT NULL,
                agent_name TEXT NOT NULL,
                related_dept TEXT NOT NULL,
                priority TEXT NOT NULL DEFAULT 'sedang',
                status TEXT NOT NULL DEFAULT 'baru',
                followup_action TEXT,
                target_due_date TEXT,
                resolved_at TEXT,
                resolution_notes TEXT,
                created_at TEXT NOT NULL DEFAULT (datetime('now','localtime')),
                updated_at TEXT NOT NULL DEFAULT (datetime('now','localtime'))
            );
            CREATE INDEX IF NOT EXISTS idx_tm_comp_member ON tm_complaints (cus_kodemember, reported_at DESC);
            CREATE INDEX IF NOT EXISTS idx_tm_comp_status ON tm_complaints (status, target_due_date);
            CREATE INDEX IF NOT EXISTS idx_tm_comp_date ON tm_complaints (reported_at DESC);

            CREATE TABLE IF NOT EXISTS tm_ai_logs (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                requested_by TEXT,
                period_start TEXT,
                period_end TEXT,
                question TEXT NOT NULL,
                data_snapshot_json TEXT NOT NULL,
                ai_response TEXT NOT NULL,
                mode TEXT NOT NULL DEFAULT 'deterministic',
                model_name TEXT,
                created_at TEXT NOT NULL DEFAULT (datetime('now','localtime'))
            );
        ");

        $defaults = [
            'member_scope'            => ['all_2h', 'Cakupan target member: all_2h (semua Member Merah 2H) atau spi_only (cus_flag_spi = Y)'],
            'daily_contact_target'    => ['30', 'Target kontak harian per petugas / operasional'],
            'daily_order_target'      => ['10', 'Target order terkonfirmasi harian'],
            'min_monthly_spend'       => ['0', 'Ketentuan minimal belanja bulanan (Rp). 0 = belum ditetapkan perusahaan.'],
            'active_max_days'         => ['14', 'Batas hari transaksi terakhir untuk status Aktif'],
            'attention_max_days'      => ['30', 'Batas hari transaksi terakhir untuk status Perlu Perhatian'],
            'inactive_min_days'       => ['31', 'Minimal hari tidak belanja untuk status Tidak Aktif'],
            'drop_threshold_pct'      => ['25', 'Minimal % penurunan belanja vs periode sebelumnya untuk status Belanja Menurun'],
            'attribution_window_days' => ['3', 'Jendela hari atribusi transaksi pasca kontak berhasil/berminat'],
        ];

        $stmt = $pdo->prepare("INSERT OR IGNORE INTO tm_settings (setting_key, setting_value, description) VALUES (:k, :v, :d)");
        foreach ($defaults as $k => [$v, $d]) {
            $stmt->execute([':k' => $k, ':v' => $v, ':d' => $d]);
        }
    }

    public static function getSettings(): array {
        $rows = self::db()->query("SELECT setting_key, setting_value, description, updated_by, updated_at FROM tm_settings")->fetchAll();
        $out = [];
        foreach ($rows as $r) {
            $out[$r['setting_key']] = $r['setting_value'];
        }
        return [
            'member_scope'            => (string)($out['member_scope'] ?? 'all_2h'),
            'daily_contact_target'    => max(0, (int)($out['daily_contact_target'] ?? 30)),
            'daily_order_target'      => max(0, (int)($out['daily_order_target'] ?? 10)),
            'min_monthly_spend'       => max(0.0, (float)($out['min_monthly_spend'] ?? 0)),
            'active_max_days'         => max(1, (int)($out['active_max_days'] ?? 14)),
            'attention_max_days'      => max(2, (int)($out['attention_max_days'] ?? 30)),
            'inactive_min_days'       => max(3, (int)($out['inactive_min_days'] ?? 31)),
            'drop_threshold_pct'      => max(5, min(95, (int)($out['drop_threshold_pct'] ?? 25))),
            'attribution_window_days' => max(1, min(30, (int)($out['attribution_window_days'] ?? 3))),
        ];
    }

    public static function saveSettings(array $input, string $updatedBy): array {
        $allowed = [
            'member_scope', 'daily_contact_target', 'daily_order_target',
            'min_monthly_spend', 'active_max_days', 'attention_max_days',
            'inactive_min_days', 'drop_threshold_pct', 'attribution_window_days'
        ];
        $db = self::db();
        $db->beginTransaction();
        try {
            $stmt = $db->prepare("
                UPDATE tm_settings
                SET setting_value = :v, updated_by = :u, updated_at = datetime('now','localtime')
                WHERE setting_key = :k
            ");
            foreach ($allowed as $key) {
                if (!array_key_exists($key, $input)) continue;
                $val = $input[$key];
                if ($key === 'member_scope') {
                    $val = in_array($val, ['all_2h', 'spi_only'], true) ? $val : 'all_2h';
                } elseif ($key === 'min_monthly_spend') {
                    $val = (string)max(0, (float)$val);
                } else {
                    $val = (string)max(0, (int)$val);
                }
                $stmt->execute([':k' => $key, ':v' => $val, ':u' => $updatedBy]);
            }
            $db->commit();
        } catch (Throwable $e) {
            if ($db->inTransaction()) $db->rollBack();
            throw $e;
        }
        return self::getSettings();
    }

    /**
     * Simpan aktivitas telemarketing dengan proteksi idempotency & transaction
     */
    public static function createActivity(array $data): array {
        $db = self::db();
        $idem = trim((string)($data['idempotency_key'] ?? ''));

        if ($idem !== '') {
            $chk = $db->prepare("SELECT * FROM tm_activities WHERE idempotency_key = :ik LIMIT 1");
            $chk->execute([':ik' => $idem]);
            $existing = $chk->fetch();
            if ($existing) {
                return ['duplicate' => true, 'activity' => $existing];
            }
        }

        // Proteksi duplikat dalam 20 detik terakhir untuk member + status + summary identik
        $dupChk = $db->prepare("
            SELECT * FROM tm_activities
            WHERE cus_kodemember = :m
              AND contact_status = :s
              AND summary = :sum
              AND created_at >= datetime('now','localtime','-20 seconds')
            LIMIT 1
        ");
        $dupChk->execute([
            ':m'   => $data['cus_kodemember'],
            ':s'   => $data['contact_status'],
            ':sum' => $data['summary'],
        ]);
        if ($dup = $dupChk->fetch()) {
            return ['duplicate' => true, 'activity' => $dup];
        }

        $db->beginTransaction();
        try {
            // Tandai follow-up sebelumnya untuk member ini sebagai selesai jika diminta
            if (!empty($data['close_prev_followups'])) {
                $upd = $db->prepare("UPDATE tm_activities SET followup_done = 1 WHERE cus_kodemember = :m AND followup_done = 0");
                $upd->execute([':m' => $data['cus_kodemember']]);
            }

            $stmt = $db->prepare("
                INSERT INTO tm_activities (
                    idempotency_key, cus_kodemember, contact_at, agent_name, channel,
                    contact_status, summary, promo_offered, promo_code, product_offered,
                    member_response, obstacle, order_potential, linked_nopb,
                    followup_date, followup_done, notes
                ) VALUES (
                    :ik, :m, :ca, :ag, :ch,
                    :st, :sum, :po, :pc, :pr,
                    :mr, :ob, :op, :pb,
                    :fd, 0, :nt
                )
            ");
            $stmt->execute([
                ':ik'  => $idem !== '' ? $idem : null,
                ':m'   => $data['cus_kodemember'],
                ':ca'  => $data['contact_at'] ?: date('Y-m-d H:i:s'),
                ':ag'  => $data['agent_name'],
                ':ch'  => $data['channel'],
                ':st'  => $data['contact_status'],
                ':sum' => $data['summary'],
                ':po'  => $data['promo_offered'] ?? null,
                ':pc'  => $data['promo_code'] ?? null,
                ':pr'  => $data['product_offered'] ?? null,
                ':mr'  => $data['member_response'] ?? null,
                ':ob'  => $data['obstacle'] ?? null,
                ':op'  => (float)($data['order_potential'] ?? 0),
                ':pb'  => !empty($data['linked_nopb']) ? strtoupper(trim((string)$data['linked_nopb'])) : null,
                ':fd'  => !empty($data['followup_date']) ? $data['followup_date'] : null,
                ':nt'  => $data['notes'] ?? null,
            ]);
            $actId = (int)$db->lastInsertId();

            // Jika petugas juga menawarkan promo pada aktivitas ini, catat otomatis ke tm_promo_logs
            if (!empty($data['promo_offered'])) {
                $pStmt = $db->prepare("
                    INSERT INTO tm_promo_logs (
                        activity_id, cus_kodemember, promo_source, promo_code, promo_name,
                        plu, product_name, delivered_at, agent_name,
                        member_response, interest_level, followup_date, linked_nopb, notes
                    ) VALUES (
                        :aid, :m, :src, :pc, :pn,
                        :plu, :prd, :dt, :ag,
                        :resp, :int, :fd, :pb, :nt
                    )
                ");
                $respMap = 'disampaikan';
                $interest = 'sedang';
                if ($data['contact_status'] === 'berminat_belanja' || $data['contact_status'] === 'sudah_order') {
                    $respMap = 'tertarik';
                    $interest = 'tinggi';
                } elseif ($data['contact_status'] === 'tidak_berminat') {
                    $respMap = 'tidak_tertarik';
                    $interest = 'rendah';
                } elseif (!empty($data['member_response'])) {
                    $respMap = 'merespons';
                }

                $pStmt->execute([
                    ':aid'  => $actId,
                    ':m'    => $data['cus_kodemember'],
                    ':src'  => !empty($data['promo_code']) ? 'master_promo' : 'aktivitas_tele',
                    ':pc'   => $data['promo_code'] ?? null,
                    ':pn'   => $data['promo_offered'],
                    ':plu'  => $data['plu'] ?? null,
                    ':prd'  => $data['product_offered'] ?? null,
                    ':dt'   => $data['contact_at'] ?: date('Y-m-d H:i:s'),
                    ':ag'   => $data['agent_name'],
                    ':resp' => $respMap,
                    ':int'  => $interest,
                    ':fd'   => !empty($data['followup_date']) ? $data['followup_date'] : null,
                    ':pb'   => !empty($data['linked_nopb']) ? strtoupper(trim((string)$data['linked_nopb'])) : null,
                    ':nt'   => $data['notes'] ?? null,
                ]);
            }

            // Jika status = keluhan dan ada teks keluhan / ringkasan, buat tiket keluhan otomatis jika diminta
            if ($data['contact_status'] === 'keluhan' && !empty($data['auto_create_complaint'])) {
                $ticket = 'KLH-' . date('Ymd') . '-' . strtoupper(substr(bin2hex(random_bytes(3)), 0, 5));
                $cStmt = $db->prepare("
                    INSERT INTO tm_complaints (
                        ticket_no, cus_kodemember, reported_at, complaint_text, category,
                        agent_name, related_dept, priority, status, target_due_date
                    ) VALUES (
                        :tk, :m, :dt, :txt, :cat,
                        :ag, :dept, :pri, 'baru', :due
                    )
                ");
                $cStmt->execute([
                    ':tk'   => $ticket,
                    ':m'    => $data['cus_kodemember'],
                    ':dt'   => $data['contact_at'] ?: date('Y-m-d H:i:s'),
                    ':txt'  => $data['summary'],
                    ':cat'  => $data['complaint_category'] ?? 'Lainnya',
                    ':ag'   => $data['agent_name'],
                    ':dept' => $data['complaint_dept'] ?? 'Member Relation (MR)',
                    ':pri'  => $data['complaint_priority'] ?? 'tinggi',
                    ':due'  => date('Y-m-d', strtotime('+2 days')),
                ]);
            }

            $db->commit();
            $row = $db->query("SELECT * FROM tm_activities WHERE id = " . $actId)->fetch();
            return ['duplicate' => false, 'activity' => $row];
        } catch (Throwable $e) {
            if ($db->inTransaction()) $db->rollBack();
            throw $e;
        }
    }

    public static function saveProfile(string $memberCode, array $data, string $updatedBy): array {
        $db = self::db();
        $stmt = $db->prepare("
            INSERT INTO tm_member_profiles (
                cus_kodemember, alt_phone, alt_contact_name, store_needs,
                preferred_call_day, preferred_call_time, tele_status,
                is_target_priority, custom_min_target, notes, updated_by, updated_at
            ) VALUES (
                :m, :ap, :acn, :sn, :pcd, :pct, :ts, :ip, :cmt, :nt, :ub, datetime('now','localtime')
            )
            ON CONFLICT(cus_kodemember) DO UPDATE SET
                alt_phone = excluded.alt_phone,
                alt_contact_name = excluded.alt_contact_name,
                store_needs = excluded.store_needs,
                preferred_call_day = excluded.preferred_call_day,
                preferred_call_time = excluded.preferred_call_time,
                tele_status = excluded.tele_status,
                is_target_priority = excluded.is_target_priority,
                custom_min_target = excluded.custom_min_target,
                notes = excluded.notes,
                updated_by = excluded.updated_by,
                updated_at = datetime('now','localtime')
        ");
        $customTarget = isset($data['custom_min_target']) && $data['custom_min_target'] !== ''
            ? max(0.0, (float)$data['custom_min_target'])
            : null;
        $stmt->execute([
            ':m'   => $memberCode,
            ':ap'  => trim((string)($data['alt_phone'] ?? '')),
            ':acn' => trim((string)($data['alt_contact_name'] ?? '')),
            ':sn'  => trim((string)($data['store_needs'] ?? '')),
            ':pcd' => trim((string)($data['preferred_call_day'] ?? '')),
            ':pct' => trim((string)($data['preferred_call_time'] ?? '')),
            ':ts'  => trim((string)($data['tele_status'] ?? 'normal')),
            ':ip'  => !empty($data['is_target_priority']) ? 1 : 0,
            ':cmt' => $customTarget,
            ':nt'  => trim((string)($data['notes'] ?? '')),
            ':ub'  => $updatedBy,
        ]);

        $sel = $db->prepare("SELECT * FROM tm_member_profiles WHERE cus_kodemember = :m");
        $sel->execute([':m' => $memberCode]);
        return $sel->fetch() ?: [];
    }

    public static function createPromoLog(array $data): array {
        $db = self::db();
        $idem = trim((string)($data['idempotency_key'] ?? ''));
        if ($idem !== '') {
            $chk = $db->prepare("SELECT * FROM tm_promo_logs WHERE idempotency_key = :ik LIMIT 1");
            $chk->execute([':ik' => $idem]);
            if ($ex = $chk->fetch()) return ['duplicate' => true, 'promo_log' => $ex];
        }

        $stmt = $db->prepare("
            INSERT INTO tm_promo_logs (
                idempotency_key, cus_kodemember, promo_source, promo_code, promo_name,
                promo_period_start, promo_period_end, plu, product_name, promo_info,
                target_segment, delivered_at, agent_name, member_response,
                interest_level, followup_date, linked_nopb, notes
            ) VALUES (
                :ik, :m, :src, :pc, :pn,
                :ps, :pe, :plu, :prd, :inf,
                :seg, :dt, :ag, :resp,
                :int, :fd, :pb, :nt
            )
        ");
        $stmt->execute([
            ':ik'   => $idem !== '' ? $idem : null,
            ':m'    => $data['cus_kodemember'],
            ':src'  => $data['promo_source'] ?? 'master_promo',
            ':pc'   => $data['promo_code'] ?? null,
            ':pn'   => $data['promo_name'],
            ':ps'   => !empty($data['promo_period_start']) ? $data['promo_period_start'] : null,
            ':pe'   => !empty($data['promo_period_end']) ? $data['promo_period_end'] : null,
            ':plu'  => $data['plu'] ?? null,
            ':prd'  => $data['product_name'] ?? null,
            ':inf'  => $data['promo_info'] ?? null,
            ':seg'  => $data['target_segment'] ?? 'Member Merah SPI',
            ':dt'   => $data['delivered_at'] ?: date('Y-m-d H:i:s'),
            ':ag'   => $data['agent_name'],
            ':resp' => $data['member_response'] ?? 'disampaikan',
            ':int'  => $data['interest_level'] ?? 'sedang',
            ':fd'   => !empty($data['followup_date']) ? $data['followup_date'] : null,
            ':pb'   => !empty($data['linked_nopb']) ? strtoupper(trim((string)$data['linked_nopb'])) : null,
            ':nt'   => $data['notes'] ?? null,
        ]);
        $id = (int)$db->lastInsertId();
        return ['duplicate' => false, 'promo_log' => $db->query("SELECT * FROM tm_promo_logs WHERE id = $id")->fetch()];
    }

    public static function updatePromoLog(int $id, array $data): ?array {
        $db = self::db();
        $stmt = $db->prepare("
            UPDATE tm_promo_logs
            SET member_response = :resp,
                interest_level = :int,
                followup_date = :fd,
                linked_nopb = :pb,
                notes = :nt
            WHERE id = :id
        ");
        $stmt->execute([
            ':resp' => $data['member_response'] ?? 'disampaikan',
            ':int'  => $data['interest_level'] ?? 'sedang',
            ':fd'   => !empty($data['followup_date']) ? $data['followup_date'] : null,
            ':pb'   => !empty($data['linked_nopb']) ? strtoupper(trim((string)$data['linked_nopb'])) : null,
            ':nt'   => $data['notes'] ?? null,
            ':id'   => $id,
        ]);
        $sel = $db->prepare("SELECT * FROM tm_promo_logs WHERE id = :id");
        $sel->execute([':id' => $id]);
        return $sel->fetch() ?: null;
    }

    public static function createComplaint(array $data): array {
        $db = self::db();
        $idem = trim((string)($data['idempotency_key'] ?? ''));
        if ($idem !== '') {
            $chk = $db->prepare("SELECT * FROM tm_complaints WHERE idempotency_key = :ik LIMIT 1");
            $chk->execute([':ik' => $idem]);
            if ($ex = $chk->fetch()) return ['duplicate' => true, 'complaint' => $ex];
        }

        $ticket = 'KLH-' . date('Ymd') . '-' . strtoupper(substr(bin2hex(random_bytes(3)), 0, 5));
        $status = $data['status'] ?? 'baru';
        $resolvedAt = in_array($status, ['selesai', 'ditutup'], true) ? date('Y-m-d H:i:s') : null;

        $stmt = $db->prepare("
            INSERT INTO tm_complaints (
                idempotency_key, ticket_no, cus_kodemember, reported_at,
                complaint_text, category, agent_name, related_dept,
                priority, status, followup_action, target_due_date,
                resolved_at, resolution_notes
            ) VALUES (
                :ik, :tk, :m, :dt,
                :txt, :cat, :ag, :dept,
                :pri, :st, :fa, :due,
                :res, :rn
            )
        ");
        $stmt->execute([
            ':ik'   => $idem !== '' ? $idem : null,
            ':tk'   => $ticket,
            ':m'    => $data['cus_kodemember'],
            ':dt'   => $data['reported_at'] ?: date('Y-m-d H:i:s'),
            ':txt'  => $data['complaint_text'],
            ':cat'  => $data['category'] ?? 'Lainnya',
            ':ag'   => $data['agent_name'],
            ':dept' => $data['related_dept'] ?? 'Member Relation (MR)',
            ':pri'  => $data['priority'] ?? 'sedang',
            ':st'   => $status,
            ':fa'   => $data['followup_action'] ?? null,
            ':due'  => !empty($data['target_due_date']) ? $data['target_due_date'] : date('Y-m-d', strtotime('+2 days')),
            ':res'  => $resolvedAt,
            ':rn'   => $data['resolution_notes'] ?? null,
        ]);
        $id = (int)$db->lastInsertId();
        return ['duplicate' => false, 'complaint' => $db->query("SELECT * FROM tm_complaints WHERE id = $id")->fetch()];
    }

    public static function updateComplaint(int $id, array $data): ?array {
        $db = self::db();
        $status = $data['status'] ?? 'dalam_proses';
        $isClosed = in_array($status, ['selesai', 'ditutup'], true);
        $now = date('Y-m-d H:i:s');
        $stmt = $db->prepare("
            UPDATE tm_complaints
            SET status = :st,
                priority = :pri,
                related_dept = :dept,
                followup_action = :fa,
                target_due_date = :due,
                resolution_notes = :rn,
                resolved_at = CASE WHEN :closed = '1' THEN COALESCE(resolved_at, :now_ts) ELSE NULL END,
                updated_at = :now_ts
            WHERE id = :id
        ");
        $stmt->execute([
            ':st'     => $status,
            ':pri'    => $data['priority'] ?? 'sedang',
            ':dept'   => $data['related_dept'] ?? 'Member Relation (MR)',
            ':fa'     => $data['followup_action'] ?? null,
            ':due'    => !empty($data['target_due_date']) ? $data['target_due_date'] : null,
            ':rn'     => $data['resolution_notes'] ?? null,
            ':closed' => $isClosed ? '1' : '0',
            ':now_ts' => $now,
            ':id'     => $id,
        ]);
        $sel = $db->prepare("SELECT * FROM tm_complaints WHERE id = :id");
        $sel->execute([':id' => $id]);
        return $sel->fetch() ?: null;
    }

    public static function saveAiLog(array $data): void {
        $stmt = self::db()->prepare("
            INSERT INTO tm_ai_logs (requested_by, period_start, period_end, question, data_snapshot_json, ai_response, mode, model_name)
            VALUES (:rb, :ps, :pe, :q, :snap, :res, :mode, :mdl)
        ");
        $stmt->execute([
            ':rb'   => $data['requested_by'] ?? 'User',
            ':ps'   => $data['period_start'] ?? null,
            ':pe'   => $data['period_end'] ?? null,
            ':q'    => $data['question'] ?? '',
            ':snap' => $data['data_snapshot_json'] ?? '{}',
            ':res'  => $data['ai_response'] ?? '',
            ':mode' => $data['mode'] ?? 'deterministic',
            ':mdl'  => $data['model_name'] ?? 'none',
        ]);
    }
}
