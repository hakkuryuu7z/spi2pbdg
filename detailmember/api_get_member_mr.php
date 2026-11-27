<?php
header('Content-Type: application/json');
include "../connection/index.php";

$sql = "
    SELECT 
        COUNT(CUS_KODEMEMBER) AS total_get, 
        CUS_PIC_MEMBER 
    FROM 
        TBMASTER_CUSTOMER 
    WHERE CUS_KODEIGR = '2P'
    -- AND CUS_KODEMEMBER <> 'KLZVMJ'
    AND CUS_PIC_MEMBER IS NOT NULL
    AND CUS_PIC_MEMBER <> ''
    GROUP BY 
        CUS_PIC_MEMBER
    ORDER BY 
        total_get DESC;
";

$queryResult = pg_query($conn, $sql);
$data = pg_fetch_all($queryResult);

echo json_encode(['data' => $data ?: []]);
