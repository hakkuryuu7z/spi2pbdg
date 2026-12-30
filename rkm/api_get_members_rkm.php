<?php
include __DIR__ . '/../connection/index.php';

header('Content-Type: application/json; charset=utf-8');

try {
    $sql = <<<SQL
WITH RiwayatTransaksi AS (
    SELECT
        c.cus_kodemember,
        c.cus_tglregistrasi,
        h.obi_tglstruk,
        COALESCE(
            LAG(h.obi_tglstruk) OVER (PARTITION BY c.cus_kodemember ORDER BY h.obi_tglstruk),
            c.cus_tglregistrasi
        ) AS tgl_sebelumnya
    FROM tbmaster_customer c
    LEFT JOIN tbtr_obi_h h ON c.cus_kodemember = h.obi_kdmember
    WHERE c.cus_kodeigr = '2P'
      AND c.cus_recordid IS NULL
),
CekHistorySleeper AS (
    SELECT
        cus_kodemember,
        cus_tglregistrasi,
        obi_tglstruk,
        CASE
            WHEN obi_tglstruk IS NOT NULL AND
                 (EXTRACT(YEAR FROM obi_tglstruk) - EXTRACT(YEAR FROM tgl_sebelumnya)) * 12 +
                 (EXTRACT(MONTH FROM obi_tglstruk) - EXTRACT(MONTH FROM tgl_sebelumnya)) >= 3
            THEN 1 ELSE 0
        END AS is_sleeper_event
    FROM RiwayatTransaksi
),
ProfilSleeper AS (
    SELECT
        cus_kodemember,
        MAX(cus_tglregistrasi) AS cus_tglregistrasi,
        MAX(obi_tglstruk) AS tglstruk_terakhir,
        MAX(is_sleeper_event) AS pernah_sleeper
    FROM CekHistorySleeper
    GROUP BY cus_kodemember
),
StatusSleeper AS (
    SELECT
        cus_kodemember,
        tglstruk_terakhir,
        COALESCE(pernah_sleeper, 0) AS pernah_sleeper,
        (EXTRACT(YEAR FROM CURRENT_DATE) - EXTRACT(YEAR FROM COALESCE(tglstruk_terakhir, cus_tglregistrasi))) * 12 +
        (EXTRACT(MONTH FROM CURRENT_DATE) - EXTRACT(MONTH FROM COALESCE(tglstruk_terakhir, cus_tglregistrasi))) AS bulan_tidur_sekarang
    FROM ProfilSleeper
)
SELECT
    TRIM(COALESCE(c.cus_pic_member, '')) AS pic,
    c.cus_kodemember AS kode_member,
    TRIM(COALESCE(c.cus_namamember, '')) AS nama_toko,
    c.cus_kodeigr AS cabang,
    UPPER(TRIM(COALESCE(c.cus_alamatmember4, ''))) AS kelurahan_ktp,
    UPPER(TRIM(COALESCE(c.cus_alamatmember8, ''))) AS kecamatan_cus8,
    COALESCE(
        NULLIF(UPPER(TRIM(crm.crm_alamatusaha4)), ''),
        NULLIF(UPPER(TRIM(c.cus_alamatmember8)), ''),
        NULLIF(UPPER(TRIM(c.cus_alamatmember4)), ''),
        'TANPA KELURAHAN'
    ) AS kelurahan,
    COALESCE(
        NULLIF(UPPER(TRIM(crm.crm_kecamatan_usaha)), ''),
        NULLIF(UPPER(TRIM(c.cus_alamatmember8)), ''),
        NULLIF(UPPER(TRIM(c.cus_kecamatan_ktp)), ''),
        'TANPA KECAMATAN'
    ) AS kecamatan,
    COALESCE(
        NULLIF(TRIM(crm.crm_alamatusaha1), ''),
        NULLIF(TRIM(c.cus_alamatmember5), ''),
        NULLIF(TRIM(c.cus_alamatmember1), ''),
        '-'
    ) AS alamat_toko,
    TRIM(COALESCE(crm.crm_koordinat, '')) AS crm_koordinat,
    to_char(c.cus_tglregistrasi, 'YYYY-MM-DD') AS tgl_registrasi,
    to_char(s.tglstruk_terakhir, 'YYYY-MM-DD') AS tgl_belanja_terakhir,
    COALESCE(s.bulan_tidur_sekarang, 0)::int AS bulan_tidur,
    CASE
        WHEN c.cus_tglmulai IS NULL AND s.tglstruk_terakhir IS NULL THEN 'Belum Aktivasi'
        WHEN (s.pernah_sleeper = 1 AND s.bulan_tidur_sekarang >= 1)
          OR (s.pernah_sleeper = 0 AND s.bulan_tidur_sekarang >= 3) THEN 'Sleeper'
        ELSE 'Aktif'
    END AS tipe_member,
    CASE
        WHEN c.cus_tglmulai IS NULL AND s.tglstruk_terakhir IS NULL THEN 'Belum Aktivasi'
        WHEN s.pernah_sleeper = 1 AND s.bulan_tidur_sekarang >= 1 THEN 'Sleeper Kembali'
        WHEN s.pernah_sleeper = 0 AND s.bulan_tidur_sekarang >= 3 THEN 'Sleeper'
        ELSE 'Aktif'
    END AS sub_status
FROM tbmaster_customer c
LEFT JOIN tbmaster_customercrm crm
    ON c.cus_kodemember = crm.crm_kodemember
LEFT JOIN StatusSleeper s
    ON c.cus_kodemember = s.cus_kodemember
WHERE c.cus_kodeigr = '2P'
  AND c.cus_recordid IS NULL
  AND COALESCE(c.cus_namamember, '') <> 'NEW'
  AND COALESCE(c.cus_namaktp, '') <> 'NEW'
  AND c.cus_kodemember <> 'KLZVMJ'
ORDER BY
    TRIM(COALESCE(c.cus_pic_member, '')),
    kecamatan,
    kelurahan,
    c.cus_kodemember;
SQL;

    $result = pg_query($conn, $sql);
    if (!$result) {
        throw new Exception('Database Error: ' . pg_last_error($conn));
    }

    $members = [];
    $picMap = [];

    while ($row = pg_fetch_assoc($result)) {
        $pic = $row['pic'] !== '' ? $row['pic'] : 'TANPA_PIC';

        $lat = null;
        $lng = null;
        if (!empty($row['crm_koordinat']) && strpos($row['crm_koordinat'], ',') !== false) {
            $parts = explode(',', $row['crm_koordinat']);
            if (count($parts) >= 2) {
                $candLat = trim($parts[0]);
                $candLng = trim($parts[1]);
                if (is_numeric($candLat) && is_numeric($candLng)) {
                    $fLat = (float)$candLat;
                    $fLng = (float)$candLng;
                    if ($fLat >= -90 && $fLat <= 90 && $fLng >= -180 && $fLng <= 180 && ($fLat != 0.0 || $fLng != 0.0)) {
                        $lat = round($fLat, 7);
                        $lng = round($fLng, 7);
                    }
                }
            }
        }

        $tipe = $row['tipe_member'];
        $item = [
            'pic'                  => $pic,
            'kode_member'          => $row['kode_member'],
            'nama_toko'            => $row['nama_toko'],
            'cabang'               => $row['cabang'] ?: '2P',
            'kelurahan'            => $row['kelurahan'],
            'kecamatan'            => $row['kecamatan'],
            'kelurahan_ktp'        => $row['kelurahan_ktp'],
            'alamat_toko'          => $row['alamat_toko'],
            'lat'                  => $lat,
            'lng'                  => $lng,
            'tipe_member'          => $tipe,
            'sub_status'           => $row['sub_status'],
            'bulan_tidur'          => (int)$row['bulan_tidur'],
            'tgl_registrasi'       => $row['tgl_registrasi'],
            'tgl_belanja_terakhir' => $row['tgl_belanja_terakhir'],
        ];
        $members[] = $item;

        if (!isset($picMap[$pic])) {
            $picMap[$pic] = [
                'pic'            => $pic,
                'total'          => 0,
                'aktif'          => 0,
                'sleeper'        => 0,
                'belum_aktivasi' => 0,
                'has_coord'      => 0,
                'kecamatan_set'  => [],
                'kelurahan_set'  => [],
            ];
        }
        $picMap[$pic]['total']++;
        if ($tipe === 'Aktif') {
            $picMap[$pic]['aktif']++;
        } elseif ($tipe === 'Sleeper') {
            $picMap[$pic]['sleeper']++;
        } else {
            $picMap[$pic]['belum_aktivasi']++;
        }
        if ($lat !== null && $lng !== null) {
            $picMap[$pic]['has_coord']++;
        }
        $picMap[$pic]['kecamatan_set'][$row['kecamatan']] = true;
        $picMap[$pic]['kelurahan_set'][$row['kecamatan'] . '|' . $row['kelurahan']] = true;
    }

    $pics = [];
    foreach ($picMap as $p) {
        $pics[] = [
            'pic'             => $p['pic'],
            'total'           => $p['total'],
            'aktif'           => $p['aktif'],
            'sleeper'         => $p['sleeper'],
            'belum_aktivasi'  => $p['belum_aktivasi'],
            'has_coord'       => $p['has_coord'],
            'jml_kecamatan'   => count($p['kecamatan_set']),
            'jml_kelurahan'   => count($p['kelurahan_set']),
        ];
    }

    usort($pics, function ($a, $b) {
        if ($a['pic'] === 'TANPA_PIC') return 1;
        if ($b['pic'] === 'TANPA_PIC') return -1;
        return $b['total'] <=> $a['total'];
    });

    echo json_encode([
        'status'  => 'success',
        'total'   => count($members),
        'pics'    => $pics,
        'members' => $members,
    ], JSON_UNESCAPED_UNICODE);
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'status'  => 'error',
        'message' => $e->getMessage(),
    ]);
}
