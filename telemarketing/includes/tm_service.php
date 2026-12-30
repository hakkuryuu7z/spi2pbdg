<?php
declare(strict_types=1);

/**
 * SERVICE LAYER — TELEMARKETING MEMBER SPI (GUDANGMR 2H)
 * Menggabungkan data Master & Transaksi real-time PostgreSQL (spibdg2h)
 * dengan data Operasional Telemarketing (SQLite ACID) secara transparan dan akurat.
 */

require_once __DIR__ . '/tm_config.php';
require_once __DIR__ . '/tm_storage.php';
require_once __DIR__ . '/tm_pg_repo.php';

class TelemarketingService {

    /**
     * Ambil ringkasan operasional lokal per member dalam 1 query ringan (tanpa N+1!)
     */
    private static function getLocalMemberIndex(string $periodStart, string $periodEnd): array {
        $db = TelemarketingStorage::db();
        $today = date('Y-m-d');

        // 1. Profil tambahan
        $profiles = [];
        foreach ($db->query("SELECT * FROM tm_member_profiles")->fetchAll() as $r) {
            $profiles[$r['cus_kodemember']] = $r;
        }

        // 2. Ringkasan aktivitas per member (all-time last contact + periode aktif + follow-up terbuka)
        $actStats = [];
        $stAct = $db->prepare("
            SELECT
                cus_kodemember,
                COUNT(*) AS total_act_all,
                MAX(contact_at) AS last_contact_at,
                SUM(CASE WHEN substr(contact_at,1,10) BETWEEN :s AND :e THEN 1 ELSE 0 END) AS act_in_period,
                SUM(CASE WHEN substr(contact_at,1,10) BETWEEN :s AND :e AND contact_status NOT IN ('tidak_diangkat','nomor_tidak_aktif') THEN 1 ELSE 0 END) AS reached_in_period,
                SUM(CASE WHEN substr(contact_at,1,10) BETWEEN :s AND :e AND contact_status IN ('tidak_diangkat','nomor_tidak_aktif') THEN 1 ELSE 0 END) AS unreached_in_period,
                SUM(CASE WHEN substr(contact_at,1,10) BETWEEN :s AND :e AND contact_status IN ('berminat_belanja','minta_hubungi_kembali') THEN 1 ELSE 0 END) AS interested_in_period,
                SUM(CASE WHEN substr(contact_at,1,10) BETWEEN :s AND :e AND contact_status = 'sudah_order' THEN 1 ELSE 0 END) AS confirmed_order_act,
                MIN(CASE WHEN followup_done = 0 AND followup_date IS NOT NULL AND followup_date <> '' THEN followup_date END) AS next_followup_date,
                SUM(CASE WHEN followup_done = 0 AND followup_date IS NOT NULL AND followup_date <> '' AND followup_date <= :td THEN 1 ELSE 0 END) AS due_followups
            FROM tm_activities
            GROUP BY cus_kodemember
        ");
        $stAct->execute([':s' => $periodStart, ':e' => $periodEnd, ':td' => $today]);
        foreach ($stAct->fetchAll() as $r) {
            $actStats[$r['cus_kodemember']] = $r;
        }

        // Status kontak terakhir per member
        $lastActRows = $db->query("
            SELECT a.cus_kodemember, a.contact_status, a.agent_name, a.summary, a.channel, a.contact_at, a.followup_date
            FROM tm_activities a
            INNER JOIN (
                SELECT cus_kodemember, MAX(id) AS max_id
                FROM tm_activities
                GROUP BY cus_kodemember
            ) m ON m.max_id = a.id
        ")->fetchAll();
        foreach ($lastActRows as $lr) {
            $kd = $lr['cus_kodemember'];
            if (!isset($actStats[$kd])) $actStats[$kd] = [];
            $actStats[$kd]['last_status'] = $lr['contact_status'];
            $actStats[$kd]['last_agent']  = $lr['agent_name'];
            $actStats[$kd]['last_summary'] = $lr['summary'];
            $actStats[$kd]['last_channel'] = $lr['channel'];
        }

        // 3. Keluhan terbuka & terlambat per member
        $compStats = [];
        $stComp = $db->prepare("
            SELECT
                cus_kodemember,
                COUNT(*) AS total_comp,
                SUM(CASE WHEN status NOT IN ('selesai','ditutup') THEN 1 ELSE 0 END) AS open_comp,
                SUM(CASE WHEN status NOT IN ('selesai','ditutup') AND target_due_date IS NOT NULL AND target_due_date < :td THEN 1 ELSE 0 END) AS overdue_comp
            FROM tm_complaints
            GROUP BY cus_kodemember
        ");
        $stComp->execute([':td' => $today]);
        foreach ($stComp->fetchAll() as $r) {
            $compStats[$r['cus_kodemember']] = $r;
        }

        // 4. Promo respons positif per member
        $promoStats = [];
        $stPromo = $db->query("
            SELECT
                cus_kodemember,
                COUNT(*) AS total_promo_logs,
                SUM(CASE WHEN member_response IN ('merespons','tertarik','order') THEN 1 ELSE 0 END) AS promo_responded
            FROM tm_promo_logs
            GROUP BY cus_kodemember
        ");
        foreach ($stPromo->fetchAll() as $r) {
            $promoStats[$r['cus_kodemember']] = $r;
        }

        return [
            'profiles'   => $profiles,
            'activities' => $actStats,
            'complaints' => $compStats,
            'promos'     => $promoStats,
        ];
    }

    /**
     * Klasifikasi keaktifan member berdasarkan kriteria configurable di tm_settings
     * Klasifikasi: aktif, perlu_perhatian, belanja_menurun, tidak_aktif, potensi_reaktivasi, kembali_aktif
     */
    public static function classifyMember(array $m, array $settings, ?array $act = null): array {
        $activeMax   = (int)$settings['active_max_days'];
        $attMax      = (int)$settings['attention_max_days'];
        $inactMin    = (int)$settings['inactive_min_days'];
        $dropPctRule = (int)$settings['drop_threshold_pct'];

        $days     = $m['days_since_trx'];
        $valCurr  = (float)$m['val_curr'];
        $valPrev  = (float)$m['val_prev'];
        $freqCurr = (int)$m['freq_curr'];
        $freqPrev = (int)$m['freq_prev'];

        $valChangePct = null;
        if ($valPrev > 0) {
            $valChangePct = round((($valCurr - $valPrev) / $valPrev) * 100, 1);
        } elseif ($valCurr > 0) {
            $valChangePct = 100.0;
        }

        $freqDiff = $freqCurr - $freqPrev;
        $interested = ((int)($act['interested_in_period'] ?? 0) > 0);

        // 1. Kembali Aktif: periode sebelumnya 0 (atau sebelumnya tidak belanja), tetapi di periode sekarang belanja
        if ($valPrev <= 0 && $valCurr > 0 && $m['freq_180d'] >= 1) {
            $code = 'kembali_aktif';
            $label = 'Kembali Aktif';
            $badge = 'teal';
            $trend = 'Reaktivasi (+Rp ' . number_format($valCurr, 0, ',', '.') . ')';
        }
        // 2. Tidak pernah belanja dalam 180 hari atau >= inactive_min_days
        elseif ($days === null || $days >= $inactMin) {
            if ($interested || ($m['total_180d'] > 0 && $days !== null && $days <= 90)) {
                $code = 'potensi_reaktivasi';
                $label = 'Potensi Reaktivasi';
                $badge = 'purple';
                $trend = $days === null ? 'Belum transaksi 180h (Berminat)' : "Vakum {$days} hari (Ada histori/minat)";
            } else {
                $code = 'tidak_aktif';
                $label = 'Tidak Aktif';
                $badge = 'danger';
                $trend = $days === null ? 'Belum belanja (>180h / baru)' : "Tidak belanja {$days} hari";
            }
        }
        // 3. Belanja Menurun signifikan vs periode sebelumnya
        elseif ($valPrev > 0 && $valChangePct !== null && $valChangePct <= -$dropPctRule) {
            $code = 'belanja_menurun';
            $label = 'Belanja Menurun';
            $badge = 'warning';
            $trend = "Turun {$valChangePct}%";
        }
        // 4. Perlu Perhatian (antara active_max_days + 1 s/d attention_max_days, atau melewati interval normal)
        elseif ($days > $activeMax && $days <= $attMax) {
            $code = 'perlu_perhatian';
            $label = 'Perlu Perhatian';
            $badge = 'info';
            $trend = "Terakhir {$days} hari lalu";
        }
        // 5. Aktif (terakhir <= active_max_days dan tidak drop drastis)
        else {
            $code = 'aktif';
            $label = 'Aktif';
            $badge = 'success';
            if ($valChangePct !== null && $valChangePct > 0) {
                $trend = "Naik +{$valChangePct}%";
            } elseif ($valChangePct !== null && $valChangePct < 0) {
                $trend = "Stabil ({$valChangePct}%)";
            } else {
                $trend = "Aktif ({$days} hari lalu)";
            }
        }

        return [
            'status_code'    => $code,
            'status_label'   => $label,
            'status_badge'   => $badge,
            'val_change_pct' => $valChangePct,
            'freq_diff'      => $freqDiff,
            'trend_text'     => $trend,
        ];
    }

    /**
     * Hitung skor prioritas & alasan member masuk daftar Agenda Kontak (8 faktor Jobdesk SPI)
     */
    public static function evaluateContactPriority(array $m, array $cls, array $settings, ?array $act, ?array $comp, ?array $promo, ?array $prof): array {
        $score = 0;
        $reasons = [];
        $today = date('Y-m-d');

        // 1. Follow-up tertunda / jatuh tempo hari ini
        $dueFollowups = (int)($act['due_followups'] ?? 0);
        $nextFu = $act['next_followup_date'] ?? null;
        if ($dueFollowups > 0) {
            $score += 40;
            $reasons[] = 'Follow-up jatuh tempo (' . $nextFu . ')';
        } elseif ($nextFu && $nextFu > $today && $nextFu <= date('Y-m-d', strtotime('+3 days'))) {
            $score += 18;
            $reasons[] = 'Jadwal follow-up dekat (' . $nextFu . ')';
        }

        // 2. Keluhan belum selesai
        $openComp = (int)($comp['open_comp'] ?? 0);
        $overdueComp = (int)($comp['overdue_comp'] ?? 0);
        if ($overdueComp > 0) {
            $score += 38;
            $reasons[] = "Keluhan terlambat ({$overdueComp} tiket)";
        } elseif ($openComp > 0) {
            $score += 28;
            $reasons[] = "Keluhan belum selesai ({$openComp} tiket)";
        }

        // 3. Nilai belanja menurun signifikan
        if ($cls['val_change_pct'] !== null && $cls['val_change_pct'] <= -(int)$settings['drop_threshold_pct'] && $m['val_prev'] > 0) {
            $score += 30;
            $reasons[] = "Nilai belanja turun " . abs($cls['val_change_pct']) . "%";
        }

        // 4. Frekuensi belanja menurun
        if ($m['freq_prev'] >= 2 && $m['freq_curr'] < $m['freq_prev']) {
            $score += 18;
            $reasons[] = "Frekuensi turun ({$m['freq_prev']}x → {$m['freq_curr']}x)";
        }

        // 5. Lama tidak belanja / melewati siklus normal
        $days = $m['days_since_trx'];
        if ($days !== null && $days >= (int)$settings['inactive_min_days'] && $m['total_180d'] > 0) {
            $score += 26;
            $reasons[] = "Tidak belanja {$days} hari (pernah aktif)";
        } elseif ($days === null) {
            $score += 14;
            $reasons[] = "Belum ada transaksi 180 hari terakhir";
        } elseif ($days > (int)$settings['active_max_days']) {
            $score += 16;
            $reasons[] = "Jeda belanja {$days} hari";
        }
        if ($m['normal_interval'] !== null && $days !== null && $days > ($m['normal_interval'] * 1.5)) {
            $score += 10;
            $reasons[] = "Lewati siklus normal (~{$m['normal_interval']} hari)";
        }

        // 6. Belum memenuhi minimal belanja (jika ketentuan > 0)
        $minSpend = isset($prof['custom_min_target']) && $prof['custom_min_target'] !== null
            ? (float)$prof['custom_min_target']
            : (float)$settings['min_monthly_spend'];
        if ($minSpend > 0 && $m['val_mtd'] < $minSpend) {
            $pct = round(($m['val_mtd'] / $minSpend) * 100, 0);
            $score += 15;
            $reasons[] = "Belanja MTD {$pct}% dari minimal target";
        }

        // 7. Pernah merespons promo
        if ((int)($promo['promo_responded'] ?? 0) > 0) {
            $score += 12;
            $reasons[] = "Pernah merespons promo (" . (int)$promo['promo_responded'] . "x)";
        }

        // 8. Baru dihubungi & minta follow-up / berminat
        $lastSt = $act['last_status'] ?? '';
        if (in_array($lastSt, ['minta_hubungi_kembali', 'berminat_belanja'], true)) {
            $score += 15;
            $reasons[] = "Status terakhir: " . (tmContactStatuses()[$lastSt]['label'] ?? $lastSt);
        }

        // Bonus prioritas manual dari profil telemarketing
        if (!empty($prof['is_target_priority'])) {
            $score += 20;
            $reasons[] = "Ditandai Prioritas Telemarketing";
        }

        // Penalti ringan jika baru saja dihubungi hari ini (dan tidak ada due followup)
        $lastContactDate = !empty($act['last_contact_at']) ? substr((string)$act['last_contact_at'], 0, 10) : null;
        if ($lastContactDate === $today && $dueFollowups === 0) {
            $score = max(5, $score - 35);
        }

        if ($score >= 45) {
            $prio = 'tinggi';
            $prioLabel = 'Tinggi';
        } elseif ($score >= 22) {
            $prio = 'sedang';
            $prioLabel = 'Sedang';
        } else {
            $prio = 'rendah';
            $prioLabel = 'Rendah';
        }

        if (empty($reasons)) {
            $reasons[] = 'Pemeliharaan relasi rutin Member Merah SPI';
        }

        return [
            'priority_score' => $score,
            'priority'       => $prio,
            'priority_label' => $prioLabel,
            'reasons'        => $reasons,
            'is_due_today'   => ($dueFollowups > 0 || $overdueComp > 0 || ($score >= 45 && $lastContactDate !== $today)),
        ];
    }

    /**
     * Hitung atribusi transaksi secara JUJUR & TERPISAH:
     * 1) Explicit Linked Order (linked_nopb di tm_activities / tm_promo_logs)
     * 2) Attribution Window Order (order dalam X hari pasca kontak berhasil/berminat/sudah_order)
     */
    private static function computeOrderAttribution(string $periodStart, string $periodEnd, int $windowDays): array {
        $db = TelemarketingStorage::db();
        $orders = TelemarketingPgRepo::getValidOrdersForAttribution($periodStart, $periodEnd);

        // Ambil aktivitas kontak reached/berminat/order dalam rentang (periodStart - windowDays .. periodEnd)
        $lookback = date('Y-m-d', strtotime($periodStart . " -{$windowDays} days"));
        $st = $db->prepare("
            SELECT id, cus_kodemember, substr(contact_at,1,10) AS contact_date, agent_name, contact_status, linked_nopb
            FROM tm_activities
            WHERE substr(contact_at,1,10) BETWEEN :lb AND :pe
        ");
        $st->execute([':lb' => $lookback, ':pe' => $periodEnd]);
        $acts = $st->fetchAll();

        $linkedNoPbMap = [];
        $memberContacts = [];
        foreach ($acts as $a) {
            if (!empty($a['linked_nopb'])) {
                $linkedNoPbMap[strtoupper(trim($a['linked_nopb']))] = $a;
            }
            if (!in_array($a['contact_status'], ['tidak_diangkat', 'nomor_tidak_aktif', 'tidak_berminat'], true)) {
                $memberContacts[$a['cus_kodemember']][] = $a;
            }
        }

        // Cek juga linked_nopb dari tm_promo_logs
        $stP = $db->prepare("
            SELECT cus_kodemember, substr(delivered_at,1,10) AS contact_date, agent_name, linked_nopb
            FROM tm_promo_logs
            WHERE linked_nopb IS NOT NULL AND linked_nopb <> ''
              AND substr(delivered_at,1,10) BETWEEN :lb AND :pe
        ");
        $stP->execute([':lb' => $lookback, ':pe' => $periodEnd]);
        foreach ($stP->fetchAll() as $p) {
            $npb = strtoupper(trim($p['linked_nopb']));
            if (!isset($linkedNoPbMap[$npb])) {
                $linkedNoPbMap[$npb] = $p;
            }
        }

        $linkedCount = 0;
        $linkedValue = 0.0;
        $windowCount = 0;
        $windowValue = 0.0;
        $allOrdersCount = count($orders);
        $allOrdersValue = 0.0;
        $orderAttrByNoPb = [];
        $agentOrderPerf = [];

        foreach ($orders as $o) {
            $val = (float)$o['nilai_order'];
            $allOrdersValue += $val;
            $npb = strtoupper(trim($o['no_pb']));
            $kd  = $o['kode_member'];
            $dt  = $o['tgl_pb'];

            if (isset($linkedNoPbMap[$npb])) {
                $linkedCount++;
                $linkedValue += $val;
                $ag = $linkedNoPbMap[$npb]['agent_name'] ?? 'Telemarketing';
                $orderAttrByNoPb[$npb] = ['type' => 'linked', 'label' => 'Terhubung Aktivitas TM', 'agent' => $ag];
                $agentOrderPerf[$ag]['linked_orders'] = ($agentOrderPerf[$ag]['linked_orders'] ?? 0) + 1;
                $agentOrderPerf[$ag]['linked_value']  = ($agentOrderPerf[$ag]['linked_value'] ?? 0) + $val;
                continue;
            }

            if (!empty($memberContacts[$kd])) {
                $matchedAgent = null;
                foreach ($memberContacts[$kd] as $cAct) {
                    $diff = (int)((strtotime($dt) - strtotime($cAct['contact_date'])) / 86400);
                    if ($diff >= 0 && $diff <= $windowDays) {
                        $matchedAgent = $cAct['agent_name'];
                        break;
                    }
                }
                if ($matchedAgent !== null) {
                    $windowCount++;
                    $windowValue += $val;
                    $orderAttrByNoPb[$npb] = [
                        'type'  => 'window',
                        'label' => "Pasca-Kontak ({$windowDays}h)",
                        'agent' => $matchedAgent
                    ];
                    $agentOrderPerf[$matchedAgent]['window_orders'] = ($agentOrderPerf[$matchedAgent]['window_orders'] ?? 0) + 1;
                    $agentOrderPerf[$matchedAgent]['window_value']  = ($agentOrderPerf[$matchedAgent]['window_value'] ?? 0) + $val;
                }
            }
        }

        return [
            'all_orders_count'   => $allOrdersCount,
            'all_orders_value'   => $allOrdersValue,
            'linked_orders'      => $linkedCount,
            'linked_value'       => $linkedValue,
            'window_orders'      => $windowCount,
            'window_value'       => $windowValue,
            'attributed_orders'  => $linkedCount + $windowCount,
            'attributed_value'   => $linkedValue + $windowValue,
            'by_nopb'            => $orderAttrByNoPb,
            'by_agent'           => $agentOrderPerf,
            'window_days'        => $windowDays,
        ];
    }

    /**
     * D. DASHBOARD UTAMA — 14 KPI + Chart Aktivitas + Breakdown Status & Transparansi Atribusi
     */
    public static function getDashboard(string $preset, ?string $start = null, ?string $end = null, bool $forceRefresh = false): array {
        $settings = TelemarketingStorage::getSettings();
        $period = tmResolvePeriod($preset, $start, $end);
        $ds = TelemarketingPgRepo::getMemberMetricsDataset(
            $settings['member_scope'],
            $period['start'],
            $period['end'],
            $period['prev_start'],
            $period['prev_end'],
            $forceRefresh
        );
        $local = self::getLocalMemberIndex($period['start'], $period['end']);
        $attr  = self::computeOrderAttribution($period['start'], $period['end'], $settings['attribution_window_days']);

        $totalTarget = count($ds['members']);
        $dueToday = 0;
        $contactedMembers = 0;
        $reachedMembers = 0;
        $unreachedOnlyMembers = 0;
        $potentialReactivation = 0;
        $reactivatedTotal = 0;
        $reactivatedAfterContact = 0;
        $totalActInPeriod = 0;
        $confirmedOrderActs = 0;

        $classCounts = [
            'aktif'              => 0,
            'perlu_perhatian'    => 0,
            'belanja_menurun'    => 0,
            'tidak_aktif'        => 0,
            'potensi_reaktivasi' => 0,
            'kembali_aktif'      => 0,
        ];

        foreach ($ds['members'] as $kd => $m) {
            $act  = $local['activities'][$kd] ?? null;
            $comp = $local['complaints'][$kd] ?? null;
            $prm  = $local['promos'][$kd] ?? null;
            $prof = $local['profiles'][$kd] ?? null;

            $cls = self::classifyMember($m, $settings, $act);
            $classCounts[$cls['status_code']]++;

            $prio = self::evaluateContactPriority($m, $cls, $settings, $act, $comp, $prm, $prof);
            if ($prio['is_due_today']) $dueToday++;

            $actCnt = (int)($act['act_in_period'] ?? 0);
            $totalActInPeriod += $actCnt;
            $confirmedOrderActs += (int)($act['confirmed_order_act'] ?? 0);

            if ($actCnt > 0) {
                $contactedMembers++;
                if ((int)($act['reached_in_period'] ?? 0) > 0) {
                    $reachedMembers++;
                } else {
                    $unreachedOnlyMembers++;
                }
            }

            if ($cls['status_code'] === 'potensi_reaktivasi') {
                $potentialReactivation++;
            }
            if ($cls['status_code'] === 'kembali_aktif') {
                $reactivatedTotal++;
                if ((int)($act['total_act_all'] ?? 0) > 0) {
                    $reactivatedAfterContact++;
                }
            }
        }

        // Keluhan KPI
        $db = TelemarketingStorage::db();
        $today = date('Y-m-d');
        $stC = $db->prepare("
            SELECT
                COUNT(*) FILTER (WHERE substr(reported_at,1,10) BETWEEN :s AND :e) AS comp_period,
                COUNT(*) AS comp_all,
                SUM(CASE WHEN status NOT IN ('selesai','ditutup') THEN 1 ELSE 0 END) AS comp_open,
                SUM(CASE WHEN status NOT IN ('selesai','ditutup') AND target_due_date IS NOT NULL AND target_due_date < :td THEN 1 ELSE 0 END) AS comp_overdue,
                SUM(CASE WHEN status IN ('selesai','ditutup') AND substr(reported_at,1,10) BETWEEN :s AND :e THEN 1 ELSE 0 END) AS comp_closed_period
            FROM tm_complaints
        ");
        $stC->execute([':s' => $period['start'], ':e' => $period['end'], ':td' => $today]);
        $compKpi = $stC->fetch() ?: [];

        // Target kontak & order untuk periode
        $targetContacts = $settings['daily_contact_target'] * $period['days'];
        $targetOrders   = $settings['daily_order_target'] * $period['days'];
        $contactAchPct  = $targetContacts > 0 ? round(($totalActInPeriod / $targetContacts) * 100, 1) : null;
        $orderAchCount  = max($attr['linked_orders'], $confirmedOrderActs);
        $orderAchPct    = $targetOrders > 0 ? round(($orderAchCount / $targetOrders) * 100, 1) : null;

        // Grafik aktivitas harian periode
        $stDaily = $db->prepare("
            SELECT
                substr(contact_at,1,10) AS dt,
                COUNT(*) AS total,
                SUM(CASE WHEN contact_status NOT IN ('tidak_diangkat','nomor_tidak_aktif') THEN 1 ELSE 0 END) AS reached,
                SUM(CASE WHEN contact_status IN ('berminat_belanja','sudah_order') THEN 1 ELSE 0 END) AS positive
            FROM tm_activities
            WHERE substr(contact_at,1,10) BETWEEN :s AND :e
            GROUP BY substr(contact_at,1,10)
            ORDER BY dt ASC
        ");
        $stDaily->execute([':s' => $period['start'], ':e' => $period['end']]);
        $dailyActivities = $stDaily->fetchAll();

        // Aktivitas terbaru (8 terakhir)
        $recentActs = $db->query("
            SELECT id, cus_kodemember, contact_at, agent_name, channel, contact_status, summary, followup_date, linked_nopb
            FROM tm_activities
            ORDER BY contact_at DESC, id DESC
            LIMIT 8
        ")->fetchAll();
        foreach ($recentActs as &$ra) {
            $ra['nama_member'] = $ds['members'][$ra['cus_kodemember']]['nama_member'] ?? $ra['cus_kodemember'];
            $ra['status_label'] = tmContactStatuses()[$ra['contact_status']]['label'] ?? $ra['contact_status'];
        }
        unset($ra);

        // Follow-up jatuh tempo hari ini / terlambat
        $stFu = $db->prepare("
            SELECT id, cus_kodemember, contact_at, agent_name, contact_status, summary, followup_date
            FROM tm_activities
            WHERE followup_done = 0 AND followup_date IS NOT NULL AND followup_date <> '' AND followup_date <= :td
            ORDER BY followup_date ASC
            LIMIT 10
        ");
        $stFu->execute([':td' => $today]);
        $dueFollowupList = $stFu->fetchAll();
        foreach ($dueFollowupList as &$fl) {
            $fl['nama_member'] = $ds['members'][$fl['cus_kodemember']]['nama_member'] ?? $fl['cus_kodemember'];
            $fl['no_hp'] = $ds['members'][$fl['cus_kodemember']]['no_hp'] ?? '';
            $fl['wa_number'] = $ds['members'][$fl['cus_kodemember']]['wa_number'] ?? '';
        }
        unset($fl);

        return [
            'period'          => $period,
            'settings'        => $settings,
            'generated_at'    => $ds['generated_at'],
            'mr_list'         => $ds['mr_list'],
            'kec_list'        => $ds['kec_list'],
            'kpis'            => [
                'total_member_target'       => $totalTarget,
                'due_today_count'           => $dueToday,
                'contacted_members'         => $contactedMembers,
                'total_contact_activities'  => $totalActInPeriod,
                'uncontacted_members'       => max(0, $totalTarget - $contactedMembers),
                'reached_members'           => $reachedMembers,
                'unreached_members'         => $unreachedOnlyMembers,
                'potential_reactivation'    => $potentialReactivation,
                'reactivated_members'       => $reactivatedTotal,
                'reactivated_after_contact' => $reactivatedAfterContact,
                // Pemisahan tegas hasil TM vs transaksi aktual
                'tm_linked_orders'          => $attr['linked_orders'],
                'tm_linked_sales'           => $attr['linked_value'],
                'tm_window_orders'          => $attr['window_orders'],
                'tm_window_sales'           => $attr['window_value'],
                'tm_attributed_orders'      => $attr['attributed_orders'],
                'tm_attributed_sales'       => $attr['attributed_value'],
                'tm_confirmed_order_acts'   => $confirmedOrderActs,
                'all_member_orders'         => $attr['all_orders_count'],
                'all_member_sales'          => $attr['all_orders_value'],
                'total_complaints_period'   => (int)($compKpi['comp_period'] ?? 0),
                'open_complaints'           => (int)($compKpi['comp_open'] ?? 0),
                'overdue_complaints'        => (int)($compKpi['comp_overdue'] ?? 0),
                'contact_target'            => $targetContacts,
                'contact_target_pct'        => $contactAchPct,
                'order_target'              => $targetOrders,
                'order_target_pct'          => $orderAchPct,
            ],
            'classification_counts' => $classCounts,
            'daily_activities'      => $dailyActivities,
            'recent_activities'     => $recentActs,
            'due_followups'         => $dueFollowupList,
            'attribution_note'      => "Atribusi dipisah tegas: (1) Transaksi Terhubung Langsung (No PB diinput pada log aktivitas), (2) Transaksi Pasca-Kontak dalam jendela {$settings['attribution_window_days']} hari setelah kontak berhasil/berminat (indikasi korelasi, bukan klaim kausalitas mutlak), dan (3) Total Transaksi Seluruh Member di periode.",
        ];
    }

    /**
     * E. MODUL AGENDA KONTAK (Filter, Search, Sort, Pagination)
     */
    public static function getAgenda(array $params): array {
        $settings = TelemarketingStorage::getSettings();
        $period = tmResolvePeriod($params['preset'] ?? 'month', $params['start'] ?? null, $params['end'] ?? null);
        $ds = TelemarketingPgRepo::getMemberMetricsDataset(
            $settings['member_scope'],
            $period['start'],
            $period['end'],
            $period['prev_start'],
            $period['prev_end']
        );
        $local = self::getLocalMemberIndex($period['start'], $period['end']);

        $q        = strtolower(trim((string)($params['q'] ?? '')));
        $mr       = trim((string)($params['mr'] ?? ''));
        $kec      = trim((string)($params['kec'] ?? ''));
        $prioFilt = trim((string)($params['priority'] ?? ''));
        $stFilt   = trim((string)($params['status'] ?? ''));
        $cState   = trim((string)($params['contact_state'] ?? '')); // all, contacted, uncontacted, due_today
        $sortBy   = trim((string)($params['sort'] ?? 'priority_desc'));
        $page     = max(1, (int)($params['page'] ?? 1));
        $limit    = max(10, min(100, (int)($params['limit'] ?? 20)));

        $rows = [];
        foreach ($ds['members'] as $kd => $m) {
            if ($mr !== '' && $m['mr'] !== $mr) continue;
            if ($kec !== '' && strcasecmp($m['kecamatan'], $kec) !== 0) continue;

            $act  = $local['activities'][$kd] ?? null;
            $comp = $local['complaints'][$kd] ?? null;
            $prm  = $local['promos'][$kd] ?? null;
            $prof = $local['profiles'][$kd] ?? null;

            $cls  = self::classifyMember($m, $settings, $act);
            $prio = self::evaluateContactPriority($m, $cls, $settings, $act, $comp, $prm, $prof);

            if ($prioFilt !== '' && $prio['priority'] !== $prioFilt) continue;
            if ($stFilt !== '' && $cls['status_code'] !== $stFilt) continue;

            $actInP = (int)($act['act_in_period'] ?? 0);
            if ($cState === 'contacted' && $actInP <= 0) continue;
            if ($cState === 'uncontacted' && $actInP > 0) continue;
            if ($cState === 'due_today' && !$prio['is_due_today']) continue;

            if ($q !== '') {
                $hay = strtolower($m['kode_member'] . ' ' . $m['nama_member'] . ' ' . $m['nama_pemilik'] . ' ' . $m['no_hp'] . ' ' . $m['alamat'] . ' ' . $m['kecamatan'] . ' ' . $m['mr']);
                if (strpos($hay, $q) === false) continue;
            }

            $rows[] = [
                'kode_member'        => $m['kode_member'],
                'nama_member'        => $m['nama_member'],
                'nama_pemilik'       => $m['nama_pemilik'],
                'no_hp'              => $m['no_hp'],
                'wa_number'          => $m['wa_number'],
                'alt_phone'          => $prof['alt_phone'] ?? '',
                'alamat'             => $m['alamat'],
                'kecamatan'          => $m['kecamatan'],
                'mr'                 => $m['mr'],
                'flag_spi'           => $m['flag_spi'],
                'last_trx_date'      => $m['last_trx_date'],
                'days_since_trx'     => $m['days_since_trx'],
                'last_trx_value'     => $m['last_trx_value'],
                'val_curr'           => $m['val_curr'],
                'val_prev'           => $m['val_prev'],
                'val_mtd'            => $m['val_mtd'],
                'trend_text'         => $cls['trend_text'],
                'status_code'        => $cls['status_code'],
                'status_label'       => $cls['status_label'],
                'status_badge'       => $cls['status_badge'],
                'priority'           => $prio['priority'],
                'priority_label'     => $prio['priority_label'],
                'priority_score'     => $prio['priority_score'],
                'is_due_today'       => $prio['is_due_today'],
                'reasons'            => $prio['reasons'],
                'total_activities'   => (int)($act['total_act_all'] ?? 0),
                'act_in_period'      => $actInP,
                'last_contact_at'    => $act['last_contact_at'] ?? null,
                'last_contact_status'=> $act['last_status'] ?? null,
                'next_followup_date' => $act['next_followup_date'] ?? null,
                'open_complaints'    => (int)($comp['open_comp'] ?? 0),
            ];
        }

        usort($rows, function (array $a, array $b) use ($sortBy): int {
            return match ($sortBy) {
                'days_desc'   => ($b['days_since_trx'] ?? 99999) <=> ($a['days_since_trx'] ?? 99999),
                'val_desc'    => $b['val_prev'] <=> $a['val_prev'],
                'drop_desc'   => ($b['val_prev'] - $b['val_curr']) <=> ($a['val_prev'] - $a['val_curr']),
                'name_asc'    => strcmp($a['nama_member'], $b['nama_member']),
                default       => ($b['priority_score'] <=> $a['priority_score']) ?: ($b['val_prev'] <=> $a['val_prev']),
            };
        });

        $total = count($rows);
        $offset = ($page - 1) * $limit;
        $paged = array_slice($rows, $offset, $limit);

        return [
            'period'      => $period,
            'total'       => $total,
            'page'        => $page,
            'limit'       => $limit,
            'total_pages' => max(1, (int)ceil($total / $limit)),
            'items'       => $paged,
        ];
    }

    /**
     * G. MODUL MEMBER TIDAK AKTIF / BELANJA MENURUN
     */
    public static function getInactiveAnalysis(array $params): array {
        $settings = TelemarketingStorage::getSettings();
        $period = tmResolvePeriod($params['preset'] ?? 'month', $params['start'] ?? null, $params['end'] ?? null);
        $ds = TelemarketingPgRepo::getMemberMetricsDataset(
            $settings['member_scope'],
            $period['start'],
            $period['end'],
            $period['prev_start'],
            $period['prev_end']
        );
        $local = self::getLocalMemberIndex($period['start'], $period['end']);

        $clsFilt = trim((string)($params['classification'] ?? 'all'));
        $mr      = trim((string)($params['mr'] ?? ''));
        $q       = strtolower(trim((string)($params['q'] ?? '')));
        $page    = max(1, (int)($params['page'] ?? 1));
        $limit   = max(10, min(100, (int)($params['limit'] ?? 20)));

        $summary = [
            'aktif'              => 0,
            'perlu_perhatian'    => 0,
            'belanja_menurun'    => 0,
            'tidak_aktif'        => 0,
            'potensi_reaktivasi' => 0,
            'kembali_aktif'      => 0,
        ];

        $rows = [];
        foreach ($ds['members'] as $kd => $m) {
            if ($mr !== '' && $m['mr'] !== $mr) continue;
            $act = $local['activities'][$kd] ?? null;
            $cls = self::classifyMember($m, $settings, $act);
            $summary[$cls['status_code']]++;

            if ($clsFilt !== 'all' && $clsFilt !== '' && $cls['status_code'] !== $clsFilt) continue;
            if ($q !== '') {
                $hay = strtolower($m['kode_member'] . ' ' . $m['nama_member'] . ' ' . $m['mr'] . ' ' . $m['kecamatan']);
                if (strpos($hay, $q) === false) continue;
            }

            $rows[] = [
                'kode_member'     => $m['kode_member'],
                'nama_member'     => $m['nama_member'],
                'no_hp'           => $m['no_hp'],
                'wa_number'       => $m['wa_number'],
                'mr'              => $m['mr'],
                'kecamatan'       => $m['kecamatan'],
                'last_trx_date'   => $m['last_trx_date'],
                'days_since_trx'  => $m['days_since_trx'],
                'normal_interval' => $m['normal_interval'],
                'avg_trx_value'   => $m['avg_trx_value'],
                'val_prev'        => $m['val_prev'],
                'val_curr'        => $m['val_curr'],
                'freq_prev'       => $m['freq_prev'],
                'freq_curr'       => $m['freq_curr'],
                'freq_diff'       => $cls['freq_diff'],
                'val_diff'        => $m['val_curr'] - $m['val_prev'],
                'val_change_pct'  => $cls['val_change_pct'],
                'status_code'     => $cls['status_code'],
                'status_label'    => $cls['status_label'],
                'status_badge'    => $cls['status_badge'],
                'last_contact_at' => $act['last_contact_at'] ?? null,
            ];
        }

        // Urutkan: penurunan nominal terbesar / vakum paling berharga di atas
        usort($rows, function (array $a, array $b): int {
            $dropA = max(0, $a['val_prev'] - $a['val_curr']);
            $dropB = max(0, $b['val_prev'] - $b['val_curr']);
            return ($dropB <=> $dropA) ?: ($b['avg_trx_value'] <=> $a['avg_trx_value']);
        });

        $total = count($rows);
        $paged = array_slice($rows, ($page - 1) * $limit, $limit);

        return [
            'period'   => $period,
            'criteria' => [
                'aktif'              => "Transaksi terakhir <= {$settings['active_max_days']} hari & tidak turun >= {$settings['drop_threshold_pct']}%",
                'perlu_perhatian'    => "Transaksi terakhir " . ($settings['active_max_days'] + 1) . " - {$settings['attention_max_days']} hari",
                'belanja_menurun'    => "Nilai belanja periode ini turun >= {$settings['drop_threshold_pct']}% dibanding periode sebelumnya",
                'tidak_aktif'        => "Tidak belanja >= {$settings['inactive_min_days']} hari atau belum bertransaksi",
                'potensi_reaktivasi' => "Tidak aktif namun memiliki histori belanja 90h atau merespons berminat saat dihubungi",
                'kembali_aktif'      => "Periode sebelumnya Rp 0, tetapi berhasil kembali bertransaksi di periode ini",
            ],
            'summary'     => $summary,
            'total'       => $total,
            'page'        => $page,
            'limit'       => $limit,
            'total_pages' => max(1, (int)ceil($total / $limit)),
            'items'       => $paged,
        ];
    }

    /**
     * H. MODUL PROMO & EDUKASI PRODUK
     */
    public static function getPromoMonitoring(array $params): array {
        $period = tmResolvePeriod($params['preset'] ?? 'month', $params['start'] ?? null, $params['end'] ?? null);
        $db = TelemarketingStorage::db();
        $q  = trim((string)($params['q'] ?? ''));

        $where = ["substr(delivered_at,1,10) BETWEEN :s AND :e"];
        $bind  = [':s' => $period['start'], ':e' => $period['end']];
        if ($q !== '') {
            $where[] = "(cus_kodemember LIKE :q OR promo_name LIKE :q OR promo_code LIKE :q OR plu LIKE :q OR product_name LIKE :q)";
            $bind[':q'] = '%' . $q . '%';
        }
        $wSql = implode(' AND ', $where);

        $st = $db->prepare("SELECT * FROM tm_promo_logs WHERE {$wSql} ORDER BY delivered_at DESC, id DESC LIMIT 200");
        $st->execute($bind);
        $logs = $st->fetchAll();

        // Enrich nama member dari dataset cache
        $settings = TelemarketingStorage::getSettings();
        $ds = TelemarketingPgRepo::getMemberMetricsDataset($settings['member_scope'], $period['start'], $period['end'], $period['prev_start'], $period['prev_end']);

        $deliveredMembers = [];
        $respondedMembers = [];
        $interestedMembers = [];
        $linkedTrx = 0;
        $promoCodes = [];
        $productCounts = [];
        $promoRespCounts = [];

        foreach ($logs as &$l) {
            $kd = $l['cus_kodemember'];
            $l['nama_member'] = $ds['members'][$kd]['nama_member'] ?? $kd;
            $deliveredMembers[$kd] = true;
            if (in_array($l['member_response'], ['merespons', 'tertarik', 'order'], true)) {
                $respondedMembers[$kd] = true;
                $pn = $l['promo_name'];
                $promoRespCounts[$pn] = ($promoRespCounts[$pn] ?? 0) + 1;
            }
            if (in_array($l['member_response'], ['tertarik', 'order'], true) || $l['interest_level'] === 'tinggi') {
                $interestedMembers[$kd] = true;
            }
            if (!empty($l['linked_nopb'])) {
                $linkedTrx++;
            }
            if (!empty($l['promo_code'])) {
                $promoCodes[$l['promo_code']] = true;
            }
            $prdKey = trim((string)($l['product_name'] ?: $l['plu'] ?: ''));
            if ($prdKey !== '' && $prdKey !== '-') {
                $productCounts[$prdKey] = ($productCounts[$prdKey] ?? 0) + 1;
            }
        }
        unset($l);

        // Cek klaim gift real di PostgreSQL jika ada kode promo gift yang disampaikan
        $giftTrxMap = [];
        if (!empty($promoCodes)) {
            try {
                $giftTrxMap = TelemarketingPgRepo::getGiftTransactionsByPromoCodes(array_keys($promoCodes), $period['start'], $period['end']);
            } catch (Throwable $e) {
                $giftTrxMap = [];
            }
        }
        $giftMatchedTrx = 0;
        foreach ($giftTrxMap as $gm) {
            $giftMatchedTrx += (int)($gm['trx_count'] ?? 0);
        }

        arsort($productCounts);
        arsort($promoRespCounts);
        $topProducts = [];
        foreach (array_slice($productCounts, 0, 8, true) as $k => $v) {
            $topProducts[] = ['produk' => $k, 'jumlah' => $v];
        }
        $topPromos = [];
        foreach (array_slice($promoRespCounts, 0, 8, true) as $k => $v) {
            $topPromos[] = ['promo' => $k, 'respons' => $v];
        }

        return [
            'period'  => $period,
            'summary' => [
                'total_delivered_logs'     => count($logs),
                'members_informed'         => count($deliveredMembers),
                'members_responded'        => count($respondedMembers),
                'members_interested'       => count($interestedMembers),
                'linked_pb_transactions'   => $linkedTrx,
                'gift_system_transactions' => $giftMatchedTrx,
                'disclaimer'               => 'Jumlah promo disampaikan dipisahkan tegas dari transaksi. Transaksi promo hanya dihitung jika No PB ditautkan petugas atau tercatat klaim kode promo pada m_gift_h.',
            ],
            'top_products_asked' => $topProducts,
            'top_promos_responded' => $topPromos,
            'logs' => $logs,
        ];
    }

    /**
     * I. MODUL TARGET BELANJA MEMBER (MTD)
     */
    public static function getTargetBelanja(array $params): array {
        $settings = TelemarketingStorage::getSettings();
        $period = tmResolvePeriod('month');
        $ds = TelemarketingPgRepo::getMemberMetricsDataset(
            $settings['member_scope'],
            $period['start'],
            $period['end'],
            $period['prev_start'],
            $period['prev_end']
        );
        $local = self::getLocalMemberIndex($period['start'], $period['end']);

        $globalMin = (float)$settings['min_monthly_spend'];
        $mr        = trim((string)($params['mr'] ?? ''));
        $stFilt    = trim((string)($params['status'] ?? ''));
        $q         = strtolower(trim((string)($params['q'] ?? '')));
        $page      = max(1, (int)($params['page'] ?? 1));
        $limit     = max(10, min(100, (int)($params['limit'] ?? 20)));

        $configuredCount = 0;
        $achievedCount   = 0;
        $nearCount       = 0;
        $belowCount      = 0;
        $zeroCount       = 0;
        $rows = [];

        foreach ($ds['members'] as $kd => $m) {
            if ($mr !== '' && $m['mr'] !== $mr) continue;
            $prof = $local['profiles'][$kd] ?? null;
            $target = (isset($prof['custom_min_target']) && $prof['custom_min_target'] !== null && (float)$prof['custom_min_target'] > 0)
                ? (float)$prof['custom_min_target']
                : $globalMin;

            $real = (float)$m['val_mtd'];
            $shortfall = $target > 0 ? max(0.0, $target - $real) : null;
            $pct = $target > 0 ? round(($real / $target) * 100, 1) : null;

            if ($target <= 0) {
                $statusCode = 'belum_diatur';
                $statusLabel = 'Target Belum Diatur';
            } else {
                $configuredCount++;
                if ($real >= $target) {
                    $statusCode = 'tercapai';
                    $statusLabel = 'Tercapai';
                    $achievedCount++;
                } elseif ($pct >= 80) {
                    $statusCode = 'hampir';
                    $statusLabel = 'Hampir Tercapai';
                    $nearCount++;
                } elseif ($real > 0) {
                    $statusCode = 'kurang';
                    $statusLabel = 'Belum Memenuhi';
                    $belowCount++;
                } else {
                    $statusCode = 'nol';
                    $statusLabel = 'Belum Belanja';
                    $zeroCount++;
                }
            }

            if ($stFilt !== '' && $statusCode !== $stFilt) continue;
            if ($q !== '') {
                $hay = strtolower($m['kode_member'] . ' ' . $m['nama_member'] . ' ' . $m['mr'] . ' ' . $m['kecamatan']);
                if (strpos($hay, $q) === false) continue;
            }

            $rows[] = [
                'kode_member'  => $m['kode_member'],
                'nama_member'  => $m['nama_member'],
                'no_hp'        => $m['no_hp'],
                'wa_number'    => $m['wa_number'],
                'mr'           => $m['mr'],
                'target'       => $target,
                'is_custom'    => isset($prof['custom_min_target']) && (float)$prof['custom_min_target'] > 0,
                'realisasi'    => $real,
                'kekurangan'   => $shortfall,
                'pencapaian'   => $pct,
                'status_code'  => $statusCode,
                'status_label' => $statusLabel,
            ];
        }

        usort($rows, function (array $a, array $b): int {
            if ($a['target'] > 0 && $b['target'] > 0) {
                // Tampilkan yang hampir tercapai / paling dekat target di atas agar mudah didorong TM
                return ($b['realisasi'] <=> $a['realisasi']);
            }
            return $b['realisasi'] <=> $a['realisasi'];
        });

        $total = count($rows);
        return [
            'period_label'   => 'Evaluasi Bulan Berjalan (' . date('F Y') . ')',
            'global_target'  => $globalMin,
            'is_configured'  => ($globalMin > 0 || $configuredCount > 0),
            'summary'        => [
                'configured' => $configuredCount,
                'tercapai'   => $achievedCount,
                'hampir'     => $nearCount,
                'kurang'     => $belowCount,
                'nol'        => $zeroCount,
            ],
            'total'       => $total,
            'page'        => $page,
            'limit'       => $limit,
            'total_pages' => max(1, (int)ceil($total / $limit)),
            'items'       => array_slice($rows, ($page - 1) * $limit, $limit),
        ];
    }

    /**
     * J. MODUL ORDER & PENJUALAN (Integrasi PB OBI + Atribusi Jujur & Pagination Akurat di PG)
     */
    public static function getOrdersWithAttribution(array $params): array {
        $settings = TelemarketingStorage::getSettings();
        $period = tmResolvePeriod($params['preset'] ?? 'month', $params['start'] ?? null, $params['end'] ?? null);
        $params['start'] = $period['start'];
        $params['end']   = $period['end'];

        $attr = self::computeOrderAttribution($period['start'], $period['end'], $settings['attribution_window_days']);
        $agentFilt = strtolower(trim((string)($params['agent'] ?? '')));
        $attrFilt  = trim((string)($params['attribution'] ?? ''));

        // Jika filter atribusi atau petugas TM aktif, kirim daftar No PB valid langsung ke PostgreSQL agar pagination akurat!
        if ($attrFilt !== '' || $agentFilt !== '') {
            $allowed = [];
            foreach ($attr['by_nopb'] as $npb => $aInfo) {
                if ($attrFilt === 'linked_only' && ($aInfo['type'] ?? '') !== 'linked') continue;
                if ($attrFilt === 'tm_only' && empty($aInfo['type'])) continue;
                if ($agentFilt !== '' && stripos((string)($aInfo['agent'] ?? ''), $agentFilt) === false) continue;
                $allowed[] = $npb;
            }
            $params['allowed_nopbs'] = $allowed;
        }

        $res = TelemarketingPgRepo::getOrders($params);

        $items = [];
        foreach ($res['items'] as $o) {
            $npb = strtoupper(trim((string)$o['no_pb']));
            $aInfo = $attr['by_nopb'][$npb] ?? null;
            $o['attribution_type']  = $aInfo['type'] ?? 'organic';
            $o['attribution_label'] = $aInfo['label'] ?? 'Transaksi Sistem (Tanpa Atribusi TM)';
            $o['attribution_agent'] = $aInfo['agent'] ?? '-';
            $items[] = $o;
        }

        $res['period'] = $period;
        $res['items']  = $items;
        $res['attribution_summary'] = [
            'linked_orders' => $attr['linked_orders'],
            'linked_value'  => $attr['linked_value'],
            'window_orders' => $attr['window_orders'],
            'window_value'  => $attr['window_value'],
            'window_days'   => $attr['window_days'],
        ];
        return $res;
    }

    /**
     * K. MODUL KELUHAN & TINDAK LANJUT
     */
    public static function getComplaints(array $params): array {
        $db = TelemarketingStorage::db();
        $today = date('Y-m-d');
        $status = trim((string)($params['status'] ?? ''));
        $q      = trim((string)($params['q'] ?? ''));
        $onlyLate = !empty($params['overdue']);

        $where = ['1=1'];
        $bind  = [];
        if ($status === 'open') {
            $where[] = "status NOT IN ('selesai','ditutup')";
        } elseif ($status !== '') {
            $where[] = "status = :st";
            $bind[':st'] = $status;
        }
        if ($onlyLate) {
            $where[] = "status NOT IN ('selesai','ditutup') AND target_due_date IS NOT NULL AND target_due_date < :td";
            $bind[':td'] = $today;
        }
        if ($q !== '') {
            $where[] = "(ticket_no LIKE :q OR cus_kodemember LIKE :q OR complaint_text LIKE :q OR category LIKE :q OR related_dept LIKE :q)";
            $bind[':q'] = '%' . $q . '%';
        }
        $wSql = implode(' AND ', $where);

        $st = $db->prepare("SELECT * FROM tm_complaints WHERE {$wSql} ORDER BY CASE WHEN status IN ('selesai','ditutup') THEN 1 ELSE 0 END ASC, target_due_date ASC, id DESC LIMIT 200");
        $st->execute($bind);
        $items = $st->fetchAll();

        $settings = TelemarketingStorage::getSettings();
        $period = tmResolvePeriod('month');
        $ds = TelemarketingPgRepo::getMemberMetricsDataset($settings['member_scope'], $period['start'], $period['end'], $period['prev_start'], $period['prev_end']);

        foreach ($items as &$c) {
            $c['nama_member'] = $ds['members'][$c['cus_kodemember']]['nama_member'] ?? $c['cus_kodemember'];
            $c['no_hp']       = $ds['members'][$c['cus_kodemember']]['no_hp'] ?? '';
            $c['is_closed']   = in_array($c['status'], ['selesai', 'ditutup'], true);
            $c['is_overdue']  = (!$c['is_closed'] && !empty($c['target_due_date']) && $c['target_due_date'] < $today);
            $c['status_label'] = tmComplaintStatuses()[$c['status']]['label'] ?? $c['status'];
        }
        unset($c);

        $stSum = $db->prepare("
            SELECT
                COUNT(*) AS total,
                SUM(CASE WHEN status NOT IN ('selesai','ditutup') THEN 1 ELSE 0 END) AS open_cnt,
                SUM(CASE WHEN status NOT IN ('selesai','ditutup') AND target_due_date IS NOT NULL AND target_due_date < :td THEN 1 ELSE 0 END) AS overdue_cnt,
                SUM(CASE WHEN status IN ('selesai','ditutup') THEN 1 ELSE 0 END) AS closed_cnt
            FROM tm_complaints
        ");
        $stSum->execute([':td' => $today]);
        $sum = $stSum->fetch() ?: [];

        return [
            'summary' => [
                'total'   => (int)($sum['total'] ?? 0),
                'open'    => (int)($sum['open_cnt'] ?? 0),
                'overdue' => (int)($sum['overdue_cnt'] ?? 0),
                'closed'  => (int)($sum['closed_cnt'] ?? 0),
            ],
            'items' => $items,
        ];
    }

    /**
     * L. MODUL DATABASE MEMBER — DETAIL LENGKAP 1 MEMBER (LAZY LOAD AJAX)
     */
    public static function getMemberDetail(string $memberCode): ?array {
        $code = strtoupper(trim($memberCode));
        if ($code === '') return null;

        $settings = TelemarketingStorage::getSettings();
        $period = tmResolvePeriod('month');
        $ds = TelemarketingPgRepo::getMemberMetricsDataset($settings['member_scope'], $period['start'], $period['end'], $period['prev_start'], $period['prev_end']);
        $member = $ds['members'][$code] ?? null;

        if (!$member) {
            return null;
        }

        $pgDetail = TelemarketingPgRepo::getMemberDetailTransactions($code);
        $db = TelemarketingStorage::db();

        $stProf = $db->prepare("SELECT * FROM tm_member_profiles WHERE cus_kodemember = :m");
        $stProf->execute([':m' => $code]);
        $profile = $stProf->fetch() ?: [];

        $stAct = $db->prepare("SELECT * FROM tm_activities WHERE cus_kodemember = :m ORDER BY contact_at DESC, id DESC LIMIT 40");
        $stAct->execute([':m' => $code]);
        $activities = $stAct->fetchAll();
        foreach ($activities as &$a) {
            $a['status_label'] = tmContactStatuses()[$a['contact_status']]['label'] ?? $a['contact_status'];
        }
        unset($a);

        $stPrm = $db->prepare("SELECT * FROM tm_promo_logs WHERE cus_kodemember = :m ORDER BY delivered_at DESC, id DESC LIMIT 30");
        $stPrm->execute([':m' => $code]);
        $promos = $stPrm->fetchAll();

        $stCmp = $db->prepare("SELECT * FROM tm_complaints WHERE cus_kodemember = :m ORDER BY reported_at DESC, id DESC LIMIT 30");
        $stCmp->execute([':m' => $code]);
        $complaints = $stCmp->fetchAll();
        foreach ($complaints as &$c) {
            $c['status_label'] = tmComplaintStatuses()[$c['status']]['label'] ?? $c['status'];
        }
        unset($c);

        $local = self::getLocalMemberIndex($period['start'], $period['end']);
        $cls   = self::classifyMember($member, $settings, $local['activities'][$code] ?? null);

        return [
            'member'            => $member,
            'classification'    => $cls,
            'profile'           => $profile,
            'recent_orders'     => $pgDetail['recent_orders'],
            'monthly_trend'     => $pgDetail['monthly_trend'],
            'top_products'      => $pgDetail['top_products'],
            'last_order_header' => $pgDetail['last_order_header'] ?? null,
            'last_order_items'  => $pgDetail['last_order_items'] ?? [],
            'activities'        => $activities,
            'promo_logs'        => $promos,
            'complaints'        => $complaints,
        ];
    }

    /**
     * M. MODUL LAPORAN & ANALISIS (18 METRIK + PERFORMA PETUGAS + TREN + KENDALA)
     */
    public static function getReports(array $params): array {
        $period = tmResolvePeriod($params['preset'] ?? 'month', $params['start'] ?? null, $params['end'] ?? null);
        $agent  = trim((string)($params['agent'] ?? ''));
        $db     = TelemarketingStorage::db();
        $dash   = self::getDashboard($period['preset'], $period['start'], $period['end']);
        $promo  = self::getPromoMonitoring(['preset' => $period['preset'], 'start' => $period['start'], 'end' => $period['end']]);
        $attr   = self::computeOrderAttribution($period['start'], $period['end'], $dash['settings']['attribution_window_days']);

        $whereAgent = $agent !== '' ? " AND agent_name = :ag " : "";
        $bind = [':s' => $period['start'], ':e' => $period['end']];
        if ($agent !== '') $bind[':ag'] = $agent;

        // 1. Performa per Petugas
        $stAg = $db->prepare("
            SELECT
                agent_name,
                COUNT(*) AS total_kontak,
                COUNT(DISTINCT cus_kodemember) AS member_unik,
                SUM(CASE WHEN contact_status NOT IN ('tidak_diangkat','nomor_tidak_aktif') THEN 1 ELSE 0 END) AS berhasil_dihubungi,
                SUM(CASE WHEN contact_status IN ('tidak_diangkat','nomor_tidak_aktif') THEN 1 ELSE 0 END) AS gagal_dihubungi,
                SUM(CASE WHEN contact_status IN ('berminat_belanja','sudah_order') THEN 1 ELSE 0 END) AS berminat_atau_order,
                SUM(CASE WHEN contact_status = 'sudah_order' THEN 1 ELSE 0 END) AS klaim_order,
                SUM(CASE WHEN contact_status = 'keluhan' THEN 1 ELSE 0 END) AS catat_keluhan,
                SUM(CASE WHEN followup_done = 0 AND followup_date IS NOT NULL AND followup_date <= date('now','localtime') THEN 1 ELSE 0 END) AS followup_tertunda,
                COALESCE(SUM(order_potential), 0) AS potensi_rp
            FROM tm_activities
            WHERE substr(contact_at,1,10) BETWEEN :s AND :e {$whereAgent}
            GROUP BY agent_name
            ORDER BY total_kontak DESC
        ");
        $stAg->execute($bind);
        $agentPerf = $stAg->fetchAll();
        foreach ($agentPerf as &$ap) {
            $nm = $ap['agent_name'];
            $ap['linked_orders'] = (int)($attr['by_agent'][$nm]['linked_orders'] ?? 0);
            $ap['linked_value']  = (float)($attr['by_agent'][$nm]['linked_value'] ?? 0);
            $ap['window_orders'] = (int)($attr['by_agent'][$nm]['window_orders'] ?? 0);
            $ap['window_value']  = (float)($attr['by_agent'][$nm]['window_value'] ?? 0);
            $ap['reach_rate']    = $ap['total_kontak'] > 0 ? round(($ap['berhasil_dihubungi'] / $ap['total_kontak']) * 100, 1) : 0;
        }
        unset($ap);

        // 2. Breakdown Status Kontak
        $stStatus = $db->prepare("
            SELECT contact_status, COUNT(*) AS cnt
            FROM tm_activities
            WHERE substr(contact_at,1,10) BETWEEN :s AND :e {$whereAgent}
            GROUP BY contact_status
            ORDER BY cnt DESC
        ");
        $stStatus->execute($bind);
        $statusBreakdown = [];
        foreach ($stStatus->fetchAll() as $r) {
            $statusBreakdown[] = [
                'code'  => $r['contact_status'],
                'label' => tmContactStatuses()[$r['contact_status']]['label'] ?? $r['contact_status'],
                'count' => (int)$r['cnt'],
            ];
        }

        // 3. Alasan / Kendala Member Tidak Belanja
        $stObs = $db->prepare("
            SELECT COALESCE(NULLIF(TRIM(obstacle),''), 'Tidak dicatat') AS kendala, COUNT(*) AS cnt
            FROM tm_activities
            WHERE substr(contact_at,1,10) BETWEEN :s AND :e
              AND obstacle IS NOT NULL AND TRIM(obstacle) <> '' {$whereAgent}
            GROUP BY kendala
            ORDER BY cnt DESC
            LIMIT 12
        ");
        $stObs->execute($bind);
        $obstacles = $stObs->fetchAll();

        // 4. Follow-up tertunda
        $stPend = $db->prepare("
            SELECT COUNT(*) FROM tm_activities
            WHERE followup_done = 0 AND followup_date IS NOT NULL AND followup_date <> '' AND followup_date <= date('now','localtime')
        ");
        $stPend->execute();
        $pendingFollowups = (int)$stPend->fetchColumn();

        // 5. Rekap Aktivitas Mingguan & Bulanan (untuk Modul M.2 & M.3)
        $stWeekly = $db->prepare("
            SELECT
                strftime('%Y-W%W', substr(contact_at,1,10)) AS bucket,
                COUNT(*) AS total,
                COUNT(DISTINCT cus_kodemember) AS member_unik,
                SUM(CASE WHEN contact_status NOT IN ('tidak_diangkat','nomor_tidak_aktif') THEN 1 ELSE 0 END) AS reached,
                SUM(CASE WHEN contact_status IN ('berminat_belanja','sudah_order') THEN 1 ELSE 0 END) AS positive
            FROM tm_activities
            WHERE substr(contact_at,1,10) >= date('now','localtime','-84 days') {$whereAgent}
            GROUP BY bucket
            ORDER BY bucket ASC
        ");
        $stWeekly->execute($agent !== '' ? [':ag' => $agent] : []);
        $weeklyActivities = $stWeekly->fetchAll();

        $stMonthly = $db->prepare("
            SELECT
                substr(contact_at,1,7) AS bucket,
                COUNT(*) AS total,
                COUNT(DISTINCT cus_kodemember) AS member_unik,
                SUM(CASE WHEN contact_status NOT IN ('tidak_diangkat','nomor_tidak_aktif') THEN 1 ELSE 0 END) AS reached,
                SUM(CASE WHEN contact_status IN ('berminat_belanja','sudah_order') THEN 1 ELSE 0 END) AS positive
            FROM tm_activities
            WHERE substr(contact_at,1,10) >= date('now','localtime','-365 days') {$whereAgent}
            GROUP BY bucket
            ORDER BY bucket ASC
        ");
        $stMonthly->execute($agent !== '' ? [':ag' => $agent] : []);
        $monthlyActivities = $stMonthly->fetchAll();

        // Daftar semua petugas untuk filter dropdown
        $agentsList = array_column($db->query("SELECT DISTINCT agent_name FROM tm_activities ORDER BY agent_name ASC")->fetchAll(), 'agent_name');

        return [
            'period'             => $period,
            'agents_list'        => $agentsList,
            'kpis'               => $dash['kpis'],
            'classifications'    => $dash['classification_counts'],
            'promo_summary'      => $promo['summary'],
            'pending_followups'  => $pendingFollowups,
            'daily_activities'   => $dash['daily_activities'],
            'weekly_activities'  => $weeklyActivities,
            'monthly_activities' => $monthlyActivities,
            'status_breakdown'   => $statusBreakdown,
            'obstacles'          => $obstacles,
            'agent_performance'  => $agentPerf,
        ];
    }

    /**
     * N. AI ANALYST TERKONTROL (Memakai GeminiClient existing + Fallback Deterministic Engine)
     * STRICT: Tidak pernah menjalankan SQL bebas & tidak boleh mengarang angka.
     */
    public static function runAiAnalyst(string $question, string $preset, ?string $start = null, ?string $end = null): array {
        $question = trim($question);
        if ($question === '') {
            $question = 'Berikan ringkasan operasional Telemarketing Member SPI hari ini, daftar prioritas utama, evaluasi penurunan belanja, keluhan prioritas, dan rekomendasi tindak lanjut konkret.';
        }

        $report = self::getReports(['preset' => $preset, 'start' => $start, 'end' => $end]);
        $agenda = self::getAgenda(['preset' => $preset, 'start' => $start, 'end' => $end, 'limit' => 10, 'sort' => 'priority_desc']);
        $comp   = self::getComplaints(['status' => 'open']);
        $promo  = self::getPromoMonitoring(['preset' => $preset, 'start' => $start, 'end' => $end]);

        // Snapshot data terstruktur yang ketat & terverifikasi (hanya data nyata dari sistem!)
        $snapshot = [
            'periode' => $report['period']['label'],
            'kpi_utama' => $report['kpis'],
            'klasifikasi_member' => $report['classifications'],
            'top_10_prioritas_kontak' => array_map(fn($x) => [
                'kode' => $x['kode_member'],
                'nama' => $x['nama_member'],
                'mr'   => $x['mr'],
                'prioritas' => $x['priority_label'],
                'hari_tidak_belanja' => $x['days_since_trx'],
                'belanja_sebelumnya' => $x['val_prev'],
                'belanja_sekarang' => $x['val_curr'],
                'alasan' => implode('; ', $x['reasons']),
            ], $agenda['items']),
            'kendala_tercatat' => $report['obstacles'],
            'promo_ringkasan'  => $promo['summary'],
            'top_promo_direspons' => $promo['top_promos_responded'],
            'keluhan_terbuka' => array_slice(array_map(fn($c) => [
                'ticket' => $c['ticket_no'],
                'member' => $c['nama_member'],
                'kategori' => $c['category'],
                'bagian' => $c['related_dept'],
                'status' => $c['status_label'],
                'terlambat' => $c['is_overdue'],
                'target_selesai' => $c['target_due_date'],
            ], $comp['items']), 0, 10),
            'performa_petugas' => $report['agent_performance'],
        ];

        $snapshotJson = json_encode($snapshot, JSON_UNESCAPED_UNICODE);

        // Cek ketersediaan GeminiClient existing dari GudangMR
        $geminiFile = dirname(__DIR__, 2) . '/rekap_menu/ai_presentation/gemini_client.php';
        $apiKey = '';
        $model  = 'gemini-2.5-flash';
        if (file_exists($geminiFile)) {
            require_once $geminiFile;
            if (class_exists('GeminiClient')) {
                $apiKey = GeminiClient::resolveApiKey();
                $model  = GeminiClient::resolveModel();
            }
        }

        $aiText = '';
        $mode   = 'deterministic';
        $usedModel = 'Deterministic Telemarketing Auditor';

        if ($apiKey !== '' && function_exists('curl_init')) {
            $sysPrompt = "Anda adalah AI Data Analyst khusus modul Telemarketing Member Merah SPI (Indogrosir Subang 2H).\n"
                . "ATURAN WAJIB:\n"
                . "1. HANYA gunakan angka, nama member, keluhan, dan data yang ada di JSON LAPORAN berikut. DILARANG KERAS mengarang angka, membuat data fiktif, atau berasumsi.\n"
                . "2. Jika suatu data masih 0 atau kosong (misal aktivitas kontak belum diisi atau target minimal belanja belum diatur), NYATAKAN DENGAN JUJUR bahwa data tersebut belum tercatat.\n"
                . "3. Bedakan dengan tegas antara total transaksi member di sistem vs transaksi yang benar-benar terhubung/teratribusi ke aktivitas telemarketing.\n"
                . "4. Berikan jawaban terstruktur dalam Bahasa Indonesia profesional, ringkas, dan operasional (prioritas member dihubungi, penyebab penurunan belanja, promo yang perlu follow-up, keluhan prioritas, rekomendasi aksi harian).";

            $userPrompt = "PERTANYAAN USER:\n{$question}\n\nJSON LAPORAN TERVERIFIKASI SISTEM:\n{$snapshotJson}";

            $modelsToTry = array_values(array_unique([$model, 'gemini-2.5-flash', 'gemini-2.0-flash']));
            foreach ($modelsToTry as $tryModel) {
                $url = 'https://generativelanguage.googleapis.com/v1beta/models/' . urlencode($tryModel) . ':generateContent?key=' . urlencode($apiKey);
                $payload = [
                    'systemInstruction' => ['parts' => [['text' => $sysPrompt]]],
                    'contents' => [['role' => 'user', 'parts' => [['text' => $userPrompt]]]],
                    'generationConfig' => ['temperature' => 0.2, 'maxOutputTokens' => 1400],
                ];
                $ch = curl_init($url);
                curl_setopt_array($ch, [
                    CURLOPT_RETURNTRANSFER => true,
                    CURLOPT_POST           => true,
                    CURLOPT_HTTPHEADER     => ['Content-Type: application/json'],
                    CURLOPT_POSTFIELDS     => json_encode($payload),
                    CURLOPT_TIMEOUT        => 22,
                    CURLOPT_SSL_VERIFYPEER => false,
                ]);
                $resp = curl_exec($ch);
                $code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
                curl_close($ch);

                if ($code >= 200 && $code < 300 && is_string($resp)) {
                    $dec = json_decode($resp, true);
                    $txt = $dec['candidates'][0]['content']['parts'][0]['text'] ?? '';
                    if (trim($txt) !== '') {
                        $aiText = trim($txt);
                        $mode = 'gemini_api';
                        $usedModel = $tryModel;
                        break;
                    }
                }
            }
        }

        // Fallback Deterministic Analyst berbasis 100% angka real (zero hallucination!)
        if ($aiText === '') {
            $k = $report['kpis'];
            $c = $report['classifications'];
            $lines = [];
            $lines[] = "### 📊 Analisis Operasional Telemarketing ({$report['period']['label']})";
            $lines[] = "*Mode: Deterministic Auditor (berbasis 100% data sistem terverifikasi)*\n";
            $lines[] = "**1. Ringkasan Cakupan & Aktivitas Kontak**";
            $lines[] = "- Total Member Merah target: **" . number_format($k['total_member_target'], 0, ',', '.') . " member**.";
            $lines[] = "- Member sudah dihubungi periode ini: **{$k['contacted_members']} member** ({$k['total_contact_activities']} total aktivitas; belum dihubungi: " . number_format($k['uncontacted_members'], 0, ',', '.') . ").";
            $lines[] = "- Berhasil dihubungi: **{$k['reached_members']}**, tidak bisa dihubungi: **{$k['unreached_members']}**, prioritas/jatuh tempo hari ini: **{$k['due_today_count']}**.";
            $lines[] = "- Pencapaian target kontak: **" . ($k['contact_target_pct'] !== null ? $k['contact_target_pct'] . '%' : 'Target belum diatur') . "** (Target periode: {$k['contact_target']} kontak).\n";

            $lines[] = "**2. Transaksi Sistem vs Atribusi Telemarketing (Terpisah Tegas)**";
            $lines[] = "- Seluruh transaksi PB member pada periode ini: **" . number_format($k['all_member_orders'], 0, ',', '.') . " PB** senilai **Rp " . number_format($k['all_member_sales'], 0, ',', '.') . "**.";
            $lines[] = "- Transaksi terhubung langsung No PB oleh telemarketing: **{$k['tm_linked_orders']} PB** (Rp " . number_format($k['tm_linked_sales'], 0, ',', '.') . ").";
            $lines[] = "- Transaksi indikasi pasca-kontak ({$report['period']['days']}h jendela): **{$k['tm_window_orders']} PB** (Rp " . number_format($k['tm_window_sales'], 0, ',', '.') . ").\n";

            $lines[] = "**3. Kondisi Keaktifan & Penurunan Belanja**";
            $lines[] = "- Aktif: **{$c['aktif']}** | Perlu Perhatian: **{$c['perlu_perhatian']}** | Belanja Menurun: **{$c['belanja_menurun']}** | Tidak Aktif: **{$c['tidak_aktif']}** | Potensi Reaktivasi: **{$c['potensi_reaktivasi']}** | Kembali Aktif: **{$c['kembali_aktif']}**.\n";

            $lines[] = "**4. Prioritas Member yang Harus Dihubungi Terlebih Dahulu**";
            if (empty($snapshot['top_10_prioritas_kontak'])) {
                $lines[] = "- Tidak ada data member pada cakupan aktif.";
            } else {
                foreach (array_slice($snapshot['top_10_prioritas_kontak'], 0, 5) as $idx => $top) {
                    $lines[] = ($idx + 1) . ". **{$top['nama']}** (`{$top['kode']}`, MR: {$top['mr']}) — Prioritas {$top['prioritas']}. Alasan: {$top['alasan']}.";
                }
            }

            $lines[] = "\n**5. Status Keluhan & Tindak Lanjut**";
            if ($k['open_complaints'] === 0) {
                $lines[] = "- Tidak ada keluhan terbuka saat ini.";
            } else {
                $lines[] = "- Keluhan terbuka: **{$k['open_complaints']} tiket** (Terlambat SLA: **{$k['overdue_complaints']} tiket**). Segera koordinasikan tiket terlambat dengan bagian terkait.";
            }

            $lines[] = "\n**6. Rekomendasi Aksi Operasional**";
            if ($k['contacted_members'] === 0) {
                $lines[] = "- Belum ada aktivitas kontak tercatat di periode ini. Mulai hubungi 5 member prioritas tertinggi di modul **Agenda Kontak** dan catat hasilnya lengkap dengan kendala serta jadwal follow-up.";
            } else {
                $lines[] = "- Fokuskan panggilan hari ini pada **{$c['belanja_menurun']} member belanja menurun** dan **{$c['potensi_reaktivasi']} member potensi reaktivasi** dengan membawa penawaran Promo MD/Cashback aktif.";
                $lines[] = "- Tautkan Nomor PB pada log aktivitas saat member melakukan order agar efektivitas telemarketing terukur akurat.";
            }

            $aiText = implode("\n", $lines);
        }

        TelemarketingStorage::saveAiLog([
            'requested_by'       => tmCurrentAgent(),
            'period_start'       => $report['period']['start'],
            'period_end'         => $report['period']['end'],
            'question'           => $question,
            'data_snapshot_json' => $snapshotJson,
            'ai_response'        => $aiText,
            'mode'               => $mode,
            'model_name'         => $usedModel,
        ]);

        return [
            'mode'     => $mode,
            'model'    => $usedModel,
            'period'   => $report['period']['label'],
            'question' => $question,
            'answer'   => $aiText,
        ];
    }
}
