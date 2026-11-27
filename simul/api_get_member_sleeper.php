<?php
include __DIR__ . '/../connection/index.php';

header('Content-Type: application/json');

try {
    $sql = <<<SQL
WITH RiwayatTransaksi AS (
    -- Tahap 1: Ambil member dengan filter cus_kodeigr = '2P', lalu LEFT JOIN ke crm dan transaksi
    SELECT 
        c.cus_kodemember,
        c.cus_namamember,
        COALESCE(
            'Desa:' || COALESCE(crm.crm_alamatusaha4, '') || ', Kec:' || COALESCE(crm.crm_kecamatan_usaha, '') || ', Kab:' || COALESCE(crm.crm_alamatusaha2, ''),
            c.cus_alamatmember1,
            '-'
        ) AS alamat,
        c.cus_nosalesman,
        c.cus_tglregistrasi,
        h.obi_tglstruk,
        h.obi_realorder,
        COALESCE(
            LAG(h.obi_tglstruk) OVER (PARTITION BY c.cus_kodemember ORDER BY h.obi_tglstruk),
            c.cus_tglregistrasi
        ) AS tgl_sebelumnya
    FROM tbmaster_customer c
    LEFT JOIN tbmaster_customercrm crm ON c.cus_kodemember = crm.crm_kodemember AND crm.crm_kodeigr = '2P'
    LEFT JOIN tbtr_obi_h h ON c.cus_kodemember = h.obi_kdmember
    WHERE c.cus_kodeigr = '2P'
),
CekHistorySleeper AS (
    -- Tahap 2: Cek apakah di masa lalu dia pernah mengalami jeda >= 3 bulan (Sleeper)
    SELECT 
        cus_kodemember,
        cus_namamember,
        alamat,
        cus_nosalesman,
        cus_tglregistrasi,
        obi_tglstruk,
        obi_realorder,
        CASE 
            WHEN obi_tglstruk IS NOT NULL AND 
                 (EXTRACT(YEAR FROM obi_tglstruk) - EXTRACT(YEAR FROM tgl_sebelumnya)) * 12 + 
                 (EXTRACT(MONTH FROM obi_tglstruk) - EXTRACT(MONTH FROM tgl_sebelumnya)) >= 3 
            THEN 1 ELSE 0 
        END AS is_sleeper_event
    FROM RiwayatTransaksi
),
ProfilMember AS (
    -- Tahap 3: Rangkum profil tiap member
    SELECT 
        cus_kodemember,
        MAX(cus_namamember) AS cus_namamember,
        MAX(alamat) AS alamat,
        MAX(cus_nosalesman) AS cus_nosalesman,
        MAX(cus_tglregistrasi) AS cus_tglregistrasi,
        MAX(obi_tglstruk) AS tglstruk_terakhir,
        COALESCE(SUM(obi_realorder), 0) AS total_sales,
        MAX(is_sleeper_event) AS pernah_sleeper
    FROM CekHistorySleeper
    GROUP BY cus_kodemember
),
KalkulasiTidurSaatIni AS (
    -- Tahap 4: Hitung sudah berapa lama dia tidur sampai hari ini
    SELECT 
        cus_kodemember,
        cus_namamember,
        alamat,
        cus_nosalesman,
        cus_tglregistrasi,
        tglstruk_terakhir,
        total_sales,
        COALESCE(pernah_sleeper, 0) AS pernah_sleeper,
        (EXTRACT(YEAR FROM CURRENT_DATE) - EXTRACT(YEAR FROM COALESCE(tglstruk_terakhir, cus_tglregistrasi))) * 12 + 
        (EXTRACT(MONTH FROM CURRENT_DATE) - EXTRACT(MONTH FROM COALESCE(tglstruk_terakhir, cus_tglregistrasi))) AS bulan_tidur_sekarang
    FROM ProfilMember
)
-- Tahap 5: Filter dan berikan status akhir
SELECT 
    cus_kodemember AS kdmember,
    cus_namamember AS nama_member, 
    alamat,
    cus_nosalesman AS no_salesman, 
    to_char(cus_tglregistrasi, 'DD-Mon-YYYY') AS tgl_registrasi,
    to_char(cus_tglregistrasi, 'YYYY-MM-DD') AS raw_tgl_registrasi,
    to_char(tglstruk_terakhir, 'DD-Mon-YYYY') AS tgl_struk_terakhir,
    tglstruk_terakhir AS raw_tgl_struk,
    bulan_tidur_sekarang,
    total_sales,
    CASE 
        -- Jika PERNAH sleeper, dan sekarang jeda 1 bulan ATAU LEBIH -> 'Sleeper Kembali'
        WHEN pernah_sleeper = 1 AND bulan_tidur_sekarang >= 1 THEN 'Sleeper Kembali'
        
        -- Jika BELUM PERNAH sleeper, dan sekarang jeda 3 bulan ATAU LEBIH -> 'Sleeper'
        WHEN pernah_sleeper = 0 AND bulan_tidur_sekarang >= 3 THEN 'Sleeper'
    END AS status_saat_ini
FROM KalkulasiTidurSaatIni
WHERE 
    (pernah_sleeper = 1 AND bulan_tidur_sekarang >= 1)
    OR 
    (pernah_sleeper = 0 AND bulan_tidur_sekarang >= 3)
ORDER BY 
    status_saat_ini, 
    bulan_tidur_sekarang DESC, 
    cus_kodemember;
SQL;

    $result = pg_query($conn, $sql);

    if (!$result) {
        throw new Exception("Database Error: " . pg_last_error($conn));
    }

    $data = pg_fetch_all($result);
    if (!$data) {
        $data = [];
    }

    echo json_encode([
        'status' => 'success',
        'total' => count($data),
        'data' => $data
    ]);
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'status' => 'error',
        'message' => $e->getMessage()
    ]);
}
