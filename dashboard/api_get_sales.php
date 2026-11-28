<?php
header('Content-Type: application/json');
require_once __DIR__ . '/cache_helper.php';

$cacheKey = 'api_get_sales_' . date('Y-m-d');

$response = dashboard_cache_remember($cacheKey, 15, function () {
    include "../connection/index.php";

    $sql = "select
        MEMBERS,
        STD,
        PRODUK_BELI,
        ROUND(PRODUK_BELI::numeric / nullif(MEMBERS,
        0),
        0) as PROD_MIX,
        SALES,
        MARGIN
    from
        (
        select
            COUNT(distinct TRJD_CUS_KODEMEMBER) as MEMBERS,
            COUNT(TRJD_PRDCD) as PRODUK_BELI,
            COUNT(distinct TRJD_TRANSACTIONTYPE || TRJD_CREATE_DT || TRJD_CREATE_BY || TRJD_CASHIERSTATION || TRJD_TRANSACTIONNO) as STD,
            SUM(ROUND(
                case
                    when coalesce(TRJD_FLAGTAX1, 'Y') = 'Y' and coalesce(TRJD_FLAGTAX2, 'T') = 'Y' and TRJD_TRANSACTIONTYPE = 'S'
                        then TRJD_NOMINALAMT / 1.11
                    when coalesce(TRJD_FLAGTAX1, 'Y') = 'Y' and coalesce(TRJD_FLAGTAX2, 'T') <> 'Y' and TRJD_TRANSACTIONTYPE = 'S'
                        then TRJD_NOMINALAMT
                    when coalesce(TRJD_FLAGTAX1, 'Y') = 'N' and coalesce(TRJD_FLAGTAX2, 'T') <> 'Y' and TRJD_TRANSACTIONTYPE = 'S'
                        then TRJD_NOMINALAMT
                    when coalesce(TRJD_FLAGTAX1, 'Y') = 'Y' and coalesce(TRJD_FLAGTAX2, 'T') = 'Y' and TRJD_TRANSACTIONTYPE = 'R'
                        then (TRJD_NOMINALAMT / 1.11) * -1
                    when coalesce(TRJD_FLAGTAX1, 'Y') = 'N' and coalesce(TRJD_FLAGTAX2, 'T') <> 'Y' and TRJD_TRANSACTIONTYPE = 'R'
                        then TRJD_NOMINALAMT * -1
                    else TRJD_NOMINALAMT * -1
                end, 0)) as SALES,
            SUM(ROUND(
                case
                    when coalesce(TRJD_FLAGTAX1, 'Y') = 'Y' and coalesce(TRJD_FLAGTAX2, 'T') = 'Y' and TRJD_TRANSACTIONTYPE = 'S' and PRD_UNIT = 'KG'
                        then (TRJD_NOMINALAMT / 1.11) - ((TRJD_BASEPRICE * TRJD_QUANTITY) / 1000)
                    when coalesce(TRJD_FLAGTAX1, 'Y') = 'Y' and coalesce(TRJD_FLAGTAX2, 'T') <> 'Y' and TRJD_TRANSACTIONTYPE = 'S' and PRD_UNIT = 'KG'
                        then TRJD_NOMINALAMT - ((TRJD_BASEPRICE * TRJD_QUANTITY) / 1000)
                    when coalesce(TRJD_FLAGTAX1, 'Y') = 'N' and coalesce(TRJD_FLAGTAX2, 'T') <> 'Y' and TRJD_TRANSACTIONTYPE = 'S' and PRD_UNIT = 'KG'
                        then TRJD_NOMINALAMT - ((TRJD_BASEPRICE * TRJD_QUANTITY) / 1000)
                    when coalesce(TRJD_FLAGTAX1, 'Y') = 'Y' and coalesce(TRJD_FLAGTAX2, 'T') = 'Y' and TRJD_TRANSACTIONTYPE = 'S'
                        then (TRJD_NOMINALAMT / 1.11) - (TRJD_BASEPRICE * TRJD_QUANTITY)
                    when coalesce(TRJD_FLAGTAX1, 'Y') = 'Y' and coalesce(TRJD_FLAGTAX2, 'T') <> 'Y' and TRJD_TRANSACTIONTYPE = 'S'
                        then TRJD_NOMINALAMT - (TRJD_BASEPRICE * TRJD_QUANTITY)
                    when coalesce(TRJD_FLAGTAX1, 'Y') = 'N' and coalesce(TRJD_FLAGTAX2, 'T') <> 'Y' and TRJD_TRANSACTIONTYPE = 'S'
                        then TRJD_NOMINALAMT - (TRJD_BASEPRICE * TRJD_QUANTITY)
                    when coalesce(TRJD_FLAGTAX1, 'Y') = 'Y' and coalesce(TRJD_FLAGTAX2, 'T') = 'Y' and TRJD_TRANSACTIONTYPE = 'R' and PRD_UNIT = 'KG'
                        then (((TRJD_NOMINALAMT / 1.11) - ((TRJD_BASEPRICE * TRJD_QUANTITY) / 1000)) * -1)
                    when coalesce(TRJD_FLAGTAX1, 'Y') = 'Y' and coalesce(TRJD_FLAGTAX2, 'T') <> 'Y' and TRJD_TRANSACTIONTYPE = 'R' and PRD_UNIT = 'KG'
                        then ((TRJD_NOMINALAMT - ((TRJD_BASEPRICE * TRJD_QUANTITY) / 1000)) * -1)
                    when coalesce(TRJD_FLAGTAX1, 'Y') = 'N' and coalesce(TRJD_FLAGTAX2, 'T') <> 'Y' and TRJD_TRANSACTIONTYPE = 'R' and PRD_UNIT = 'KG'
                        then ((TRJD_NOMINALAMT - ((TRJD_BASEPRICE * TRJD_QUANTITY) / 1000)) * -1)
                    when coalesce(TRJD_FLAGTAX1, 'Y') = 'Y' and coalesce(TRJD_FLAGTAX2, 'T') = 'Y' and TRJD_TRANSACTIONTYPE = 'R'
                        then ((TRJD_NOMINALAMT / 1.11) - (TRJD_BASEPRICE * TRJD_QUANTITY)) * -1
                    when coalesce(TRJD_FLAGTAX1, 'Y') = 'Y' and coalesce(TRJD_FLAGTAX2, 'T') <> 'Y' and TRJD_TRANSACTIONTYPE = 'R'
                        then ((TRJD_NOMINALAMT - (TRJD_BASEPRICE * TRJD_QUANTITY)) * -1)
                    else (TRJD_NOMINALAMT - (TRJD_BASEPRICE * TRJD_QUANTITY)) * -1
                end, 0)) as MARGIN
        from
            TBTR_JUALDETAIL
        left join TBMASTER_PRODMAST on
            TRJD_PRDCD = PRD_PRDCD
        where
            TRJD_RECORDID is null
            and TRJD_TRANSACTIONDATE >= CURRENT_DATE
            and TRJD_TRANSACTIONDATE < CURRENT_DATE + INTERVAL '1 day'
    ) A;";

    $query = pg_query($conn, $sql);
    $get_data = $query ? pg_fetch_assoc($query) : null;
    pg_close($conn);

    if ($get_data) {
        return [
            'members' => $get_data['members'],
            'std' => $get_data['std'],
            'produk_beli' => $get_data['produk_beli'],
            'prod_mix' => $get_data['prod_mix'],
            'sales' => number_format((float)$get_data['sales'], 0, ',', '.'),
            'margin' => number_format((float)$get_data['margin'], 0, ',', '.')
        ];
    }

    return [
        'members' => 0,
        'std' => 0,
        'produk_beli' => 0,
        'prod_mix' => 0,
        'sales' => '0',
        'margin' => '0'
    ];
});

echo json_encode($response);
