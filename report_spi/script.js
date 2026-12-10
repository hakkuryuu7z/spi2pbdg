    document.addEventListener("DOMContentLoaded", function() {
        // Jalankan fungsi fetch saat halaman dimuat
        fetchMemberPerJarak();
        initMapMember();
        initTabelSales();
        initTabelMember();
        initTabelVariabel();
        fetchMemberKumulatif();
        fetchMemberAktifBelanja();
        fetchSalesGrowth();
        fetchMarginGrowth();
        fetchApmGrowth();
        fetchSpdGrowth();
        fetchRekapPb();
        fetchSalesDept();
        fetchSalesProduk();
        fetchServiceLevelSupplier();
    });
 // --- FUNGSI EXPORT EXCEL SERVICE LEVEL SUPPLIER (UPDATED FULL DATA) ---
function exportExcelSL() {
    // 1. Ambil instance DataTables dan simpan limit pagination saat ini (15)
    let tableAPI = $('#tabelServiceLevel').DataTable();
    let currentPageLength = tableAPI.page.len(); 

    // 2. Tampilkan SEMUA data di tabel sementara (-1 artinya tampilkan semua)
    tableAPI.page.len(-1).draw('page');

    // 3. Proses Export (Sekarang semua baris udah ngerender di HTML)
    let tabel = document.getElementById("tabelServiceLevel");
    let sheet = XLSX.utils.table_to_sheet(tabel, { raw: true });
    
    // Setting lebar kolom biar gak mepet
    sheet['!cols'] = [
        { wch: 5 },   // NO
        { wch: 10 },  // KODE
        { wch: 45 },  // NAMA SUPPLIER
        { wch: 15 }, { wch: 15 }, { wch: 10 },
        { wch: 15 }, { wch: 15 }, { wch: 10 },
        { wch: 15 }, { wch: 15 }, { wch: 10 },
        { wch: 15 }, { wch: 15 }, { wch: 10 },
        { wch: 15 }, { wch: 15 }, { wch: 10 },
        { wch: 15 }, { wch: 15 }, { wch: 10 }
    ];

    let workbook = XLSX.utils.book_new();
    XLSX.utils.book_append_sheet(workbook, sheet, "Data SL Supplier");
    
    let startDate = document.getElementById('sl_start_date').value;
    let endDate = document.getElementById('sl_end_date').value;
    let namaFile = `SL_Supplier_${startDate}_sd_${endDate}.xlsx`;
    
    // 4. Download file
    XLSX.writeFile(workbook, namaFile);

    // 5. Balikin lagi tampilan tabel ke 15 baris per halaman
    tableAPI.page.len(currentPageLength).draw('page');
}
    // --- FUNGSI UNTUK TABEL SERVICE LEVEL SUPPLIER DINAMIS ---
function fetchServiceLevelSupplier() {
    let startDate = document.getElementById('sl_start_date').value;
    let endDate = document.getElementById('sl_end_date').value;

    fetch(`report_spi/api_sl_perbulan.php?start_date=${startDate}&end_date=${endDate}`)
        .then(response => response.json())
        .then(res => {
            if (res.status === 'error') {
                console.error("Error API SL:", res.message);
                return;
            }

            // Hapus instansi DataTable lama berserta isinya dari memori
            if ($.fn.DataTable.isDataTable('#tabelServiceLevel')) {
                $('#tabelServiceLevel').DataTable().clear().destroy();
            }

            let months = res.meta.months;
            
            // 1. GENERATE HEADER TABEL (THEAD) DINAMIS
            let tr1 = `<tr>
                        <th rowspan="2" class="align-middle" style="background-color: #a9d08e; color: #000; width: 3%;">NO</th>
                        <th rowspan="2" class="align-middle" style="background-color: #a9d08e; color: #000; width: 7%;">KODE</th>
                        <th rowspan="2" class="align-middle text-left" style="background-color: #a9d08e; color: #000;">NAMA SUPPLIER</th>`;
            let tr2 = `<tr>`;

            // Palet warna biar antar bulan warnanya beda-beda
            let bgColors = ['#5b9bd5', '#9bc2e6', '#ffc000', '#f4b084', '#c6e0b4', '#8ea9db'];
            let subColors = ['#c6e0b4', '#c6e0b4', '#fff2cc', '#fce4d6', '#e2efda', '#d9e1f2'];

            months.forEach((m, index) => {
                let c1 = bgColors[index % bgColors.length];
                let c2 = subColors[index % subColors.length];
                
                // Header Judul Bulan (Cth: APR 2026)
                tr1 += `<th colspan="3" style="background-color: ${c1}; color: ${c1 === '#5b9bd5' ? '#fff' : '#000'};">${m.label}</th>`;
                
                // Sub-header
                tr2 += `<th style="background-color: ${c2}; color: #000;">RPH PO</th>
                        <th style="background-color: ${c2}; color: #000;">RPH BPB</th>
                        <th style="background-color: ${c2}; color: #000;">% SL</th>`;
            });

            tr1 += `</tr>`;
            tr2 += `</tr>`;

            document.getElementById('theadServiceLevel').innerHTML = tr1 + tr2;
            document.querySelector('#tabelServiceLevel tbody').innerHTML = ''; // Kosongkan isi tbody

            // 2. GENERATE KONFIGURASI KOLOM DATATABLES DINAMIS
            let dtColumns = [
                { data: null, className: "text-center font-weight-bold", render: function (data, type, row, meta) { return meta.row + 1; } },
                { data: "kode_supplier", className: "text-center font-weight-bold text-primary" },
                { data: "nama_supplier", className: "text-left font-weight-bold" }
            ];

            // Fungsi kecil buat ngewarnain persentase (Hanya 0% yang merah)
            function formatSl(val) {
                if (val == 0) return `<span class="text-danger font-weight-bold">${val}%</span>`;
                if (val >= 100) return `<span class="text-success font-weight-bold">${val}%</span>`;
                return `<span class="font-weight-bold">${val}%</span>`;
            }

            // Mendaftarkan kolom data per bulan (Cth: m_202604.rph_po)
            months.forEach(m => {
                let key = m.key;
                dtColumns.push({ data: `${key}.rph_po`, className: "text-right", render: $.fn.dataTable.render.number(',', '.', 0) });
                dtColumns.push({ data: `${key}.rph_bpb`, className: "text-right", render: $.fn.dataTable.render.number(',', '.', 0) });
                dtColumns.push({ data: `${key}.persen`, className: "text-center", render: function(d) { return formatSl(d); } });
            });

            // 3. RENDER DATATABLES
            $('#tabelServiceLevel').DataTable({
                data: res.data,
                pageLength: 15,
                autoWidth: false,
                columns: dtColumns // Panggil konfigurasi dinamis yang udah dibikin
            });
        })
        .catch(error => console.error('Gagal mengambil data SL Supplier:', error));
}
    // Variabel global penyimpan data produk
let globalDataProduk = [];
let namaBulanP1 = "BULAN 1";
let namaBulanP2 = "BULAN 2";

// --- 1. FUNGSI FETCH DATA API PRODUK ---
function fetchSalesProduk() {
    const urlParams = new URLSearchParams(window.location.search);
    let paramStart = urlParams.get('bulan_mulai');
    let paramEnd = urlParams.get('bulan_selesai');

    let d = new Date();
    let currentMonth = `${d.getFullYear()}-${String(d.getMonth() + 1).padStart(2, '0')}`;
    let dLast = new Date();
    dLast.setMonth(dLast.getMonth() - 1);
    let lastMonth = `${dLast.getFullYear()}-${String(dLast.getMonth() + 1).padStart(2, '0')}`;

    const startDate = (paramStart && paramStart.trim() !== '') ? paramStart : lastMonth;
    const endDate = (paramEnd && paramEnd.trim() !== '') ? paramEnd : currentMonth;

    function getFullMonth(yyyy_mm) {
        if(!yyyy_mm) return "";
        const date = new Date(yyyy_mm + "-01T00:00:00"); 
        return date.toLocaleString('id-ID', { month: 'long' }).toUpperCase();
    }
    
    namaBulanP1 = getFullMonth(startDate);
    namaBulanP2 = getFullMonth(endDate);

    fetch(`report_spi/api_sales_produk.php?start_date=${startDate}&end_date=${endDate}`)
        .then(response => response.json())
        .then(data => {
            if (data.status === 'error') {
                console.error("Error API Sales Produk:", data.message);
                return;
            }
            globalDataProduk = data;
            renderTabelProduk(); // Generate semua tabelnya
        })
        .catch(error => console.error('Gagal mengambil data Sales Produk:', error));
}

// --- 2. FUNGSI RENDER BANYAK TABEL (DASHBOARD) ---
function renderTabelProduk() {
    let limitFilter = document.getElementById("filterLimitProduk").value;
    let container = document.getElementById("containerProdukNaikTurun");
    container.innerHTML = ""; // Bersihkan container

    // Daftar Kategori yang mau ditampilkan
    const categories = [
        { id: 'food', title: 'DIVISI 1 : FOOD (Excl. TOBACCO)', bgClass: 'bg-primary' },
        { id: 'nonfood', title: 'DIVISI 2 : NON FOOD', bgClass: 'bg-info' },
        { id: 'gms', title: 'DIVISI 3 : GENERAL MERCHANDISING', bgClass: 'bg-warning text-dark' },
        { id: 'perishable', title: 'DIVISI 4 : PERISHABLE', bgClass: 'bg-danger' },
        { id: 'tobacco', title: 'KHUSUS : TOBACCO', bgClass: 'bg-secondary' }
    ];

    // Fungsi kecil untuk generate isi row (Tr)
    function generateTableRows(data) {
        if(data.length === 0) return `<tr><td colspan="11" class="text-center text-muted">Tidak ada data.</td></tr>`;
        
        let html = '';
        data.forEach(item => {
            let colorGrowSales = item.grow_sales < 0 ? 'text-danger font-weight-bold' : 'text-success font-weight-bold';
            let colorGrowMargin = item.grow_margin < 0 ? 'text-danger font-weight-bold' : 'text-success font-weight-bold';

            // 🔹 KALKULASI PERSENTASE GROWTH
            let pctSales = item.sales_p1 != 0 ? (item.grow_sales / item.sales_p1) * 100 : (item.grow_sales > 0 ? 100 : 0);
            let pctMargin = item.margin_p1 != 0 ? (item.grow_margin / item.margin_p1) * 100 : (item.grow_margin > 0 ? 100 : 0);

            html += `
                <tr>
                    <td class="font-weight-bold text-left">${item.dept_nama}</td>
                    <td class="text-center">${item.plu}</td>
                    <td class="text-left">${item.nama_barang}</td>
                    <td class="text-right">${Math.round(item.sales_p1).toLocaleString('id-ID')}</td>
                    <td class="text-right">${Math.round(item.margin_p1).toLocaleString('id-ID')}</td>
                    <td class="text-right">${Math.round(item.sales_p2).toLocaleString('id-ID')}</td>
                    <td class="text-right">${Math.round(item.margin_p2).toLocaleString('id-ID')}</td>
                    
                    <td class="text-right ${colorGrowSales}">${Math.round(item.grow_sales).toLocaleString('id-ID')}</td>
                    <td class="text-right ${colorGrowSales}">${Math.abs(pctSales).toFixed(2)}%</td>
                    
                    <td class="text-right ${colorGrowMargin}">${Math.round(item.grow_margin).toLocaleString('id-ID')}</td>
                    <td class="text-right ${colorGrowMargin}">${Math.abs(pctMargin).toFixed(2)}%</td>
                </tr>
            `;
        });
        return html;
    }

    // Looping bikin blok HTML per kategori
    categories.forEach(cat => {
        let catData = globalDataProduk.filter(item => {
            let div = String(item.divisi).trim();
            let dept = item.dept_nama ? item.dept_nama.toUpperCase() : '';
            let isTobacco = dept.includes('TOBACCO');

            if (cat.id === 'food') return div === '1' && !isTobacco;
            if (cat.id === 'nonfood') return div === '2';
            if (cat.id === 'gms') return div === '3';
            if (cat.id === 'perishable') return div === '4';
            if (cat.id === 'tobacco') return div === '1' && isTobacco;
            return false;
        });

        let dataTurun = catData.filter(item => item.grow_sales < 0).sort((a, b) => a.grow_sales - b.grow_sales);
        let dataNaik = catData.filter(item => item.grow_sales > 0).sort((a, b) => b.grow_sales - a.grow_sales);

        if (limitFilter !== 'all') {
            let limit = parseInt(limitFilter);
            dataTurun = dataTurun.slice(0, limit);
            dataNaik = dataNaik.slice(0, limit);
        }

        let sectionHTML = `
            <div class="mb-5 border rounded p-3" style="background-color: #2b2d3c; border-color: #3b3f4f !important;">
                <h4 class="font-weight-bold text-white mb-3 p-2 rounded ${cat.bgClass}">
                    <i class="fas fa-layer-group mr-2"></i> ${cat.title}
                </h4>
                
                <h5 class="font-weight-bold text-danger mb-2"><i class="fas fa-arrow-down mr-1"></i> ITEM TURUN (Worst Growth)</h5>
                <div class="table-responsive mb-4" style="max-height: 400px; overflow-y: auto;">
                    <table class="table table-bordered table-striped table-hover text-sm m-0">
                        <thead class="text-center" style="position: sticky; top: 0; z-index: 1;">
                            <tr>
                                <th rowspan="2" class="align-middle" style="background-color: #f2f2f2; color: #000;">NAMA DEPT</th>
                                <th rowspan="2" class="align-middle" style="background-color: #f2f2f2; color: #000;">PLU</th>
                                <th rowspan="2" class="align-middle" style="background-color: #f2f2f2; color: #000;">NAMA BARANG</th>
                                <th colspan="2" style="background-color: #ffff00; color: #000;">${namaBulanP1}</th>
                                <th colspan="2" style="background-color: #00b050; color: #fff;">${namaBulanP2}</th>
                                <th colspan="4" style="background-color: #2f75b5; color: #fff;">GROWTH</th>
                            </tr>
                            <tr>
                                <th style="background-color: #fff2cc; color: #000;">SALES</th>
                                <th style="background-color: #fff2cc; color: #000;">MARGIN</th>
                                <th style="background-color: #e2efda; color: #000;">SALES</th>
                                <th style="background-color: #e2efda; color: #000;">MARGIN</th>
                                <th style="background-color: #d9e1f2; color: #000;">Rp SALES</th>
                                <th style="background-color: #d9e1f2; color: #000;">% SALES</th>
                                <th style="background-color: #d9e1f2; color: #000;">Rp MARGIN</th>
                                <th style="background-color: #d9e1f2; color: #000;">% MARGIN</th>
                            </tr>
                        </thead>
                        <tbody>
                            ${generateTableRows(dataTurun)}
                        </tbody>
                    </table>
                </div>

                <h5 class="font-weight-bold text-success mb-2"><i class="fas fa-arrow-up mr-1"></i> ITEM NAIK (Best Growth)</h5>
                <div class="table-responsive" style="max-height: 400px; overflow-y: auto;">
                    <table class="table table-bordered table-striped table-hover text-sm m-0">
                        <thead class="text-center" style="position: sticky; top: 0; z-index: 1;">
                            <tr>
                                <th rowspan="2" class="align-middle" style="background-color: #f2f2f2; color: #000;">NAMA DEPT</th>
                                <th rowspan="2" class="align-middle" style="background-color: #f2f2f2; color: #000;">PLU</th>
                                <th rowspan="2" class="align-middle" style="background-color: #f2f2f2; color: #000;">NAMA BARANG</th>
                                <th colspan="2" style="background-color: #ffff00; color: #000;">${namaBulanP1}</th>
                                <th colspan="2" style="background-color: #00b050; color: #fff;">${namaBulanP2}</th>
                                <th colspan="4" style="background-color: #2f75b5; color: #fff;">GROWTH</th>
                            </tr>
                            <tr>
                                <th style="background-color: #fff2cc; color: #000;">SALES</th>
                                <th style="background-color: #fff2cc; color: #000;">MARGIN</th>
                                <th style="background-color: #e2efda; color: #000;">SALES</th>
                                <th style="background-color: #e2efda; color: #000;">MARGIN</th>
                                <th style="background-color: #d9e1f2; color: #000;">Rp SALES</th>
                                <th style="background-color: #d9e1f2; color: #000;">% SALES</th>
                                <th style="background-color: #d9e1f2; color: #000;">Rp MARGIN</th>
                                <th style="background-color: #d9e1f2; color: #000;">% MARGIN</th>
                            </tr>
                        </thead>
                        <tbody>
                            ${generateTableRows(dataNaik)}
                        </tbody>
                    </table>
                </div>
            </div>
        `;
        
        // Tempelkan HTML ke Container Utama
        container.innerHTML += sectionHTML;
    });
}
 // --- FUNGSI UNTUK TABEL KOMPARASI SALES DEPT ---
function fetchSalesDept() {
    const urlParams = new URLSearchParams(window.location.search);
    let paramStart = urlParams.get('bulan_mulai');
    let paramEnd = urlParams.get('bulan_selesai');

    // Bikin default date di JS (Bulan Kemarin & Bulan Ini)
    let d = new Date();
    let currentMonth = `${d.getFullYear()}-${String(d.getMonth() + 1).padStart(2, '0')}`;
    
    let dLast = new Date();
    dLast.setMonth(dLast.getMonth() - 1);
    let lastMonth = `${dLast.getFullYear()}-${String(dLast.getMonth() + 1).padStart(2, '0')}`;

    // Kalau parameter kosong, otomatis pake default
    const startDate = (paramStart && paramStart.trim() !== '') ? paramStart : lastMonth;
    const endDate = (paramEnd && paramEnd.trim() !== '') ? paramEnd : currentMonth;

    fetch(`report_spi/api_sales_dept.php?start_date=${startDate}&end_date=${endDate}`)
        .then(response => response.json())
        .then(data => {
            if (data.status === 'error') {
                console.error("Error API Sales Dept:", data.message);
                return;
            }

            let tbody = document.querySelector("#tabelSalesDept tbody");
            let tfoot = document.querySelector("#tabelSalesDept tfoot");
            if(tbody) tbody.innerHTML = "";

            // Fungsi untuk convert '2026-04' jadi 'APR'
            function getShortMonth(yyyy_mm) {
                if(!yyyy_mm) return "";
                const date = new Date(yyyy_mm + "-01T00:00:00"); // Ditambah T00:00:00 biar aman di semua browser
                return date.toLocaleString('id-ID', { month: 'short' }).toUpperCase();
            }

            // Update Label Header Tabel dengan Nama Bulan
            if (document.getElementById("thBulanP1")) {
                document.getElementById("thBulanP1").innerText = getShortMonth(startDate);
            }
            if (document.getElementById("thBulanP2")) {
                document.getElementById("thBulanP2").innerText = getShortMonth(endDate);
            }

            // Variabel penampung Grand Total
            let totalMemP1 = 0, totalSalesP1 = 0, totalMarginP1 = 0;
            let totalMemP2 = 0, totalSalesP2 = 0, totalMarginP2 = 0;

            let no = 1;
            data.forEach(item => {
                let colorGrowMem = item.grow_member < 0 ? 'text-danger' : '';
                let colorGrowSales = item.grow_sales < 0 ? 'text-danger' : '';
                let colorGrowMargin = item.grow_margin < 0 ? 'text-danger' : '';

                let tr = `
                    <tr>
                        <td class="text-center font-weight-bold">${no++}</td>
                        <td class="text-center font-weight-bold">${item.divisi}</td>
                        <td class="font-weight-bold text-left">${item.dept_kode} ${item.dept_nama}</td>
                        
                        <td class="text-right">${item.member_p1.toLocaleString('id-ID')}</td>
                        <td class="text-right">${Math.round(item.sales_p1).toLocaleString('id-ID')}</td>
                        <td class="text-right">${Math.round(item.margin_p1).toLocaleString('id-ID')}</td>
                        
                        <td class="text-right">${item.member_p2.toLocaleString('id-ID')}</td>
                        <td class="text-right">${Math.round(item.sales_p2).toLocaleString('id-ID')}</td>
                        <td class="text-right">${Math.round(item.margin_p2).toLocaleString('id-ID')}</td>
                        
                        <td class="text-center ${colorGrowMem}">${item.grow_member}%</td>
                        <td class="text-center ${colorGrowSales}">${item.grow_sales}%</td>
                        <td class="text-center ${colorGrowMargin}">${item.grow_margin}%</td>
                    </tr>
                `;
                tbody.innerHTML += tr;

                totalMemP1 += item.member_p1;
                totalSalesP1 += item.sales_p1;
                totalMarginP1 += item.margin_p1;
                totalMemP2 += item.member_p2;
                totalSalesP2 += item.sales_p2;
                totalMarginP2 += item.margin_p2;
            });

            let totalGrowMem = totalMemP1 > 0 ? Math.round(((totalMemP2 - totalMemP1) / totalMemP1) * 100) : 0;
            let totalGrowSales = totalSalesP1 > 0 ? Math.round(((totalSalesP2 - totalSalesP1) / totalSalesP1) * 100) : 0;
            let totalGrowMargin = totalMarginP1 > 0 ? Math.round(((totalMarginP2 - totalMarginP1) / totalMarginP1) * 100) : 0;

            if(tfoot) {
                tfoot.innerHTML = `
                    <tr>
                        <td colspan="3" class="text-right">GRAND TOTAL</td>
                        <td class="text-right">${totalMemP1.toLocaleString('id-ID')}</td>
                        <td class="text-right">${Math.round(totalSalesP1).toLocaleString('id-ID')}</td>
                        <td class="text-right">${Math.round(totalMarginP1).toLocaleString('id-ID')}</td>
                        
                        <td class="text-right">${totalMemP2.toLocaleString('id-ID')}</td>
                        <td class="text-right">${Math.round(totalSalesP2).toLocaleString('id-ID')}</td>
                        <td class="text-right">${Math.round(totalMarginP2).toLocaleString('id-ID')}</td>
                        
                        <td class="text-center ${totalGrowMem < 0 ? 'text-danger' : ''}">${totalGrowMem}%</td>
                        <td class="text-center ${totalGrowSales < 0 ? 'text-danger' : ''}">${totalGrowSales}%</td>
                        <td class="text-center ${totalGrowMargin < 0 ? 'text-danger' : ''}">${totalGrowMargin}%</td>
                    </tr>
                `;
            }
        })
        .catch(error => console.error('Gagal mengambil data Sales Dept:', error));
}
 // Variabel global untuk nyimpen data murni dari API
let globalDataRekapPb = [];

// --- 1. FUNGSI FETCH DATA DARI API ---
function fetchRekapPb() {
    const urlParams = new URLSearchParams(window.location.search);
    const bulanSelesai = urlParams.get('bulan_selesai') || '';

    fetch(`report_spi/api_rekap_pb.php?bulan_selesai=${bulanSelesai}`)
        .then(response => response.json())
        .then(data => {
            if (data.status === 'error') {
                console.error("Error API Rekap PB:", data.message);
                return;
            }

            let groupedData = {};
            data.forEach(row => {
                let tahunSingkat = row.tahun.toString().substring(2, 4);
                let labelBulan = `${row.bulan.toUpperCase()} \`${tahunSingkat}`; 
                
                if (!groupedData[labelBulan]) {
                    groupedData[labelBulan] = {
                        label: labelBulan,
                        tahun: row.tahun,
                        bln_angka: row.bln_angka,
                        jml_hk: row.jml_hk,
                        total_pb: 0,
                        total_sales: 0,
                        total_margin: 0,
                        // 🔹 INI YANG BIKIN NaN KEMARIN KARENA LUPA DIKASIH NILAI AWAL 0
                        cod_mm: 0,  
                        cod_trx: 0,
                        cod_sales: 0,
                        cod_margin: 0,
                        cod_ongkir: 0,
                        adt_mm: 0,  
                        adt_trx: 0,
                        adt_sales: 0,
                        adt_margin: 0
                    };
                }

                if (row.jenis_armada === 'COD') {
                    groupedData[labelBulan].cod_mm += row.jmlh_mm;
                    groupedData[labelBulan].cod_trx += row.jmlh_trx;
                    groupedData[labelBulan].cod_sales += row.rp_sales;
                    groupedData[labelBulan].cod_margin += row.margin;
                    groupedData[labelBulan].cod_ongkir += row.total_ongkir;
                } else if (row.jenis_armada === 'ADT') {
                    groupedData[labelBulan].adt_mm += row.jmlh_mm;
                    groupedData[labelBulan].adt_trx += row.jmlh_trx;
                    groupedData[labelBulan].adt_sales += row.rp_sales;
                    groupedData[labelBulan].adt_margin += row.margin;
                }
                
                groupedData[labelBulan].total_pb += row.jmlh_trx;
                groupedData[labelBulan].total_sales += row.rp_sales;
                groupedData[labelBulan].total_margin += row.margin;
            });

            // Urutkan data kronologis (lama ke baru) dan simpan ke global variabel
            globalDataRekapPb = Object.values(groupedData).sort((a, b) => {
                if (a.tahun === b.tahun) return a.bln_angka - b.bln_angka;
                return a.tahun - b.tahun;
            });

            // Panggil fungsi render setelah data ditarik
            renderTabelDanGrafikPb();
        })
        .catch(error => console.error('Gagal mengambil data Rekap PB:', error));
}

// --- 2. FUNGSI RENDER KE TABEL & GRAFIK ---
function renderTabelDanGrafikPb() {
    let limitValue = document.getElementById("limitDataPb") ? document.getElementById("limitDataPb").value : 'all';
    let dataToRender = [...globalDataRekapPb];

    if (limitValue !== 'all') {
        let limit = parseInt(limitValue);
        if (dataToRender.length > limit) {
            dataToRender = dataToRender.slice(-limit); 
        }
    }

    let tbodyRekap = document.querySelector("#tabelRekapPb tbody");
    let tbodyCodAdt = document.querySelector("#tabelCodAdt tbody");
    
    if(tbodyRekap) tbodyRekap.innerHTML = "";
    if(tbodyCodAdt) tbodyCodAdt.innerHTML = "";

    let chartLabels = [];
    let chartDataPb = [];

    dataToRender.forEach(item => {
        let rasioCod = item.total_pb > 0 ? Math.round((item.cod_trx / item.total_pb) * 100) : 0;
        let rasioAdt = item.total_pb > 0 ? Math.round((item.adt_trx / item.total_pb) * 100) : 0;
        let avgPb = item.jml_hk > 0 ? Math.round(item.total_pb / item.jml_hk) : 0;

        // TABEL 1: REKAP PB MASUK
        if(tbodyRekap) {
            let trRekap = `
                <tr>
                    <td class="font-weight-bold text-left">${item.label}</td>
                    <td class="text-right">${item.total_pb.toLocaleString('id-ID')}</td>
                    <td class="text-right">${item.cod_trx.toLocaleString('id-ID')}</td>
                    <td class="text-right">${item.adt_trx.toLocaleString('id-ID')}</td>
                    <td class="text-center">${rasioCod}%</td>
                    <td class="text-center">${rasioAdt}%</td>
                    <td class="text-center">${item.jml_hk}</td>
                    <td class="text-right font-weight-bold">${avgPb.toLocaleString('id-ID')}</td>
                </tr>
            `;
            tbodyRekap.innerHTML += trRekap;
        }

        // TABEL 2: COD vs ADT (Sekarang JML MM Ikut Tampil)
        if(tbodyCodAdt) {
            let trCodAdt = `
                <tr>
                    <td class="font-weight-bold text-left">${item.label}</td> 
                    <td class="font-weight-bold text-right">${item.total_pb.toLocaleString('id-ID')}</td>
                    
                    <td class="text-right text-info font-weight-bold">${item.cod_mm.toLocaleString('id-ID')}</td>
                    <td class="text-right">${item.cod_trx.toLocaleString('id-ID')}</td>
                    <td class="text-right">${Math.round(item.cod_sales).toLocaleString('id-ID')}</td>
                    <td class="text-right">${Math.round(item.cod_margin).toLocaleString('id-ID')}</td>
                    <td class="text-right">${Math.round(item.cod_ongkir).toLocaleString('id-ID')}</td>
                    
                    <td class="text-right text-warning font-weight-bold">${item.adt_mm.toLocaleString('id-ID')}</td>
                    <td class="text-right">${item.adt_trx.toLocaleString('id-ID')}</td>
                    <td class="text-right">${Math.round(item.adt_sales).toLocaleString('id-ID')}</td>
                    <td class="text-right">${Math.round(item.adt_margin).toLocaleString('id-ID')}</td>
                    
                    <td class="font-weight-bold text-right">${Math.round(item.total_sales).toLocaleString('id-ID')}</td>
                    <td class="font-weight-bold text-right">${Math.round(item.total_margin).toLocaleString('id-ID')}</td>
                </tr>
            `;
            tbodyCodAdt.innerHTML += trCodAdt;
        }

        chartLabels.push(item.label);
        chartDataPb.push(item.total_pb);
    });

    if (typeof renderChartTotalPb === 'function') {
        renderChartTotalPb(chartLabels, chartDataPb);
    }
}
// --- FUNGSI RENDER GRAFIK TOTAL PB MASUK ---
function renderChartTotalPb(labels, dataPb) {
    if (window.totalPbChart) {
        window.totalPbChart.destroy();
    }

    var options = {
        series: [{
            name: 'Total PB Masuk',
            data: dataPb
        }],
        chart: {
            height: 400,
            type: 'line',
            toolbar: { show: true },
            foreColor: '#A0A8B4', // Support Dark Mode
            background: 'transparent'
        },
        colors: ['#3498db'], // Warna biru kalem menyesuaikan gambar excel
        stroke: {
            width: 3,
            curve: 'straight' // Menggunakan garis lurus seperti di Excel
        },
        dataLabels: {
            enabled: true,
            formatter: function (val) {
                return val.toLocaleString('id-ID'); // Format angka ribuan
            },
            offsetY: -10,
            style: {
                fontSize: '12px',
                colors: ['#A0A8B4'] // Warna label text di atas titik
            },
            background: {
                enabled: false, // Hilangkan kotak background label
            }
        },
        markers: {
            size: 6,
            colors: ['#2b2d3c'], // Warna tengah marker
            strokeColors: '#3498db', // Outline marker
            strokeWidth: 3,
            hover: {
                size: 9
            }
        },
        xaxis: {
            categories: labels,
            axisBorder: { show: false }
        },
        yaxis: {
            title: { 
                text: 'Jumlah Transaksi',
                style: { color: '#3498db' }
            },
            labels: {
                formatter: function (val) {
                    return val.toLocaleString('id-ID');
                }
            },
            min: 0 // Agar grafik selalu mulai dari 0
        },
        grid: {
            borderColor: '#3b3f4f',
            strokeDashArray: 4
        },
        tooltip: {
            theme: 'dark',
            y: {
                formatter: function (val) {
                    return val.toLocaleString('id-ID') + " PB";
                }
            }
        }
    };

    window.totalPbChart = new ApexCharts(document.querySelector("#chartTotalPb"), options);
    window.totalPbChart.render();
}

// --- HELPER TABEL PERBANDINGAN TAHUNAN (YoY) DI SEBELAH GRAFIK ---
function parseTahunBulan(raw) {
    if (!raw) return null;
    const s = String(raw).trim();
    const dashMatch = s.match(/^(\d{4})-(\d{1,2})$/);
    if (dashMatch) {
        const monthIdx = parseInt(dashMatch[2], 10) - 1;
        if (monthIdx >= 0 && monthIdx < 12) {
            return { year: dashMatch[1], monthIdx: monthIdx };
        }
    }
    const monthMap = {
        JAN: 0, FEB: 1, MAR: 2, APR: 3, MEI: 4, MAY: 4,
        JUN: 5, JUL: 6, AGT: 7, AUG: 7, SEP: 8, SEPT: 8,
        OKT: 9, OCT: 9, NOV: 10, DES: 11, DEC: 11
    };
    const textMatch = s.toUpperCase().match(/^([A-Z]+)\s*['’]?\s*(\d{2,4})$/);
    if (textMatch && monthMap.hasOwnProperty(textMatch[1])) {
        const yr = textMatch[2].length === 2 ? '20' + textMatch[2] : textMatch[2];
        return { year: yr, monthIdx: monthMap[textMatch[1]] };
    }
    return null;
}

function renderChartYoYTable(tableId, records, getRawLabel, columns) {
    const table = document.getElementById(tableId);
    if (!table) return;

    const namaBulan = ['JAN', 'FEB', 'MAR', 'APR', 'MEI', 'JUN', 'JUL', 'AGT', 'SEP', 'OKT', 'NOV', 'DES'];
    const byYearMonth = {};
    const yearSet = new Set();

    records.forEach(rec => {
        const parsed = parseTahunBulan(getRawLabel(rec));
        if (!parsed) return;
        yearSet.add(parsed.year);
        if (!byYearMonth[parsed.year]) byYearMonth[parsed.year] = {};
        byYearMonth[parsed.year][parsed.monthIdx] = rec;
    });

    const years = Array.from(yearSet).sort();
    if (years.length === 0) return;

    const thead = table.querySelector('thead');
    const tbody = table.querySelector('tbody');

    let headRow1 = `<tr><th rowspan="2" class="text-center align-middle">BULAN</th>`;
    let headRow2 = `<tr>`;
    years.forEach(yr => {
        headRow1 += `<th colspan="${columns.length}" class="text-center">${yr}</th>`;
        columns.forEach(col => {
            headRow2 += `<th class="text-center">${col.label}</th>`;
        });
    });
    headRow1 += `</tr>`;
    headRow2 += `</tr>`;
    thead.innerHTML = headRow1 + headRow2;

    let bodyHtml = '';
    for (let m = 0; m < 12; m++) {
        bodyHtml += `<tr><td class="text-center font-weight-bold">${namaBulan[m]}</td>`;
        years.forEach(yr => {
            const rec = byYearMonth[yr] ? byYearMonth[yr][m] : null;
            columns.forEach(col => {
                if (!rec) {
                    bodyHtml += `<td class="text-center text-muted">-</td>`;
                } else {
                    const val = col.format(rec);
                    const cls = col.className ? col.className(rec) : 'text-right';
                    bodyHtml += `<td class="${cls}">${val}</td>`;
                }
            });
        });
        bodyHtml += `</tr>`;
    }
    tbody.innerHTML = bodyHtml;
}

function fmtIdInt(val) {
    if (val === null || val === undefined || isNaN(val)) return '-';
    return Math.round(Number(val)).toLocaleString('id-ID');
}

function fmtIdPct(val) {
    if (val === null || val === undefined || isNaN(val)) return '-';
    return Number(val).toFixed(1) + '%';
}

function pctColorClass(val) {
    if (val === null || val === undefined || isNaN(val) || Number(val) === 0) return 'text-right';
    return Number(val) > 0 ? 'text-right text-success font-weight-bold' : 'text-right text-danger font-weight-bold';
}

    // --- FUNGSI UNTUK GRAFIK SPD (SALES PER DAY) GROWTH ---
function fetchSpdGrowth() {
    fetch('report_spi/api_spd_growth.php')
        .then(response => response.json())
        .then(data => {
            if (data.status === 'error') {
                console.error("Error API SPD Growth:", data.message);
                return;
            }

            // Reverse dari DESC ke ASC biar dari kiri ke kanan
            let reversedData = data.reverse();

            let labels = [];
            let seriesSpd = [];
            let seriesGrowth = [];

            reversedData.forEach(item => {
                labels.push(item.periode);
                seriesSpd.push(item.spd_value);
                seriesGrowth.push(item.growth_spd_pct);
            });

            renderChartSpdGrowth(labels, seriesSpd, seriesGrowth);
            renderChartYoYTable('tableChartSpdGrowth', reversedData, r => r.periode, [
                { label: 'SPD (Rp)', format: r => fmtIdInt(r.spd_value) },
                { label: 'Grw %', format: r => fmtIdPct(r.growth_spd_pct), className: r => pctColorClass(r.growth_spd_pct) }
            ]);
        })
        .catch(error => console.error('Gagal mengambil data SPD growth:', error));
}

function renderChartSpdGrowth(labels, dataSpd, dataGrowth) {
    if (window.spdGrowthChart) window.spdGrowthChart.destroy();

    var options = {
        series: [{ name: 'SPD (Rp)', type: 'column', data: dataSpd }, 
                 { name: 'Growth (%)', type: 'line', data: dataGrowth }],
        chart: { height: 420, type: 'line', stacked: false, toolbar: { show: true }, foreColor: '#A0A8B4', background: 'transparent' },
        dataLabels: {
            enabled: true, enabledOnSeries: [0, 1], offsetY: -20,
            formatter: function (val, opts) {
                if (opts.seriesIndex === 0) return val >= 1000000000 ? (val / 1000000000).toFixed(2) + " M" : (val / 1000000).toFixed(1) + " Jt";
                return val.toFixed(1) + "%";
            },
            style: { fontSize: '11px', fontWeight: 'bold', colors: ['#fff'] },
            background: { enabled: true, foreColor: '#000', borderRadius: 4, padding: 4, opacity: 0.9, borderWidth: 0 }
        },
        colors: ['#9C27B0', '#FFEB3B'],
        stroke: { width: [0, 4], curve: 'smooth' },
        plotOptions: { bar: { columnWidth: '50%', borderRadius: 4, dataLabels: { position: 'top' } } },
        fill: { opacity: [0.85, 1], gradient: { inverseColors: false, shade: 'dark', type: "vertical", opacityFrom: 0.85, opacityTo: 0.55, stops: [0, 100, 100, 100] } },
        markers: { size: 5, colors: ['#2b2d3c'], strokeColors: ['#FFEB3B'], strokeWidth: 2, hover: { size: 8 } },
        xaxis: { categories: labels, axisBorder: { show: false },
            labels: {
                formatter: function (value) {
                    if (!value) return '';
                    let parts = String(value).split('-');
                    return parts.length === 2 ? ["Jan", "Feb", "Mar", "Apr", "Mei", "Jun", "Jul", "Agt", "Sep", "Okt", "Nov", "Des"][parseInt(parts[1]) - 1] + " " + parts[0].substring(2) : value;
                }
            }
        },
        yaxis: [
            { title: { text: 'SPD (Rp)', style: { color: '#9C27B0' } }, labels: { formatter: function (val) { return val >= 1000000000 ? (val / 1000000000).toFixed(1) + " M" : (val / 1000000).toFixed(0) + " Jt"; } } },
            { opposite: true, title: { text: 'Growth (%)', style: { color: '#FFEB3B' } }, labels: { formatter: function (val) { return val + "%"; } } }
        ],
        legend: { position: 'top', horizontalAlign: 'center', fontSize: '14px', markers: { radius: 12 } },
        grid: { borderColor: '#3b3f4f', strokeDashArray: 4 },
        tooltip: {
            theme: 'dark', shared: true, intersect: false,
            x: {
                formatter: function (val, { dataPointIndex }) {
                    let orig = labels[dataPointIndex];
                    if (!orig) return val;
                    let p = String(orig).split('-');
                    return p.length === 2 ? ["Jan", "Feb", "Mar", "Apr", "Mei", "Jun", "Jul", "Agt", "Sep", "Okt", "Nov", "Des"][parseInt(p[1]) - 1] + " '" + p[0].substring(2) : orig;
                }
            },
            y: {
                formatter: function (y, opts) {
                    if (typeof y !== "undefined") {
                        if (opts.seriesIndex === 0) return "Rp " + y.toLocaleString('id-ID'); 
                        
                        let currentRp = opts.w.globals.series[0][opts.dataPointIndex];
                        let prevRp = opts.dataPointIndex > 0 ? opts.w.globals.series[0][opts.dataPointIndex - 1] : null;
                        let textPersen = y.toFixed(2) + "%";
                        
                        if (prevRp !== null) {
                            let selisih = currentRp - prevRp;
                            // 🔹 UBAH JADI SIMBOL DI SINI 🔹
                            let tanda = selisih > 0 ? " 🔼 Rp " : " 🔻 Rp ";
                            return textPersen + tanda + Math.abs(selisih).toLocaleString('id-ID');
                        }
                        return textPersen; 
                    }
                    return y;
                }
            }
        }
    };
    window.spdGrowthChart = new ApexCharts(document.querySelector("#chartSpdGrowth"), options);
    window.spdGrowthChart.render();
}
    // --- FUNGSI UNTUK GRAFIK APM GROWTH ---
function fetchApmGrowth() {
    fetch('report_spi/api_apm_growth.php')
        .then(response => response.json())
        .then(data => {
            if (data.status === 'error') {
                console.error("Error API APM Growth:", data.message);
                return;
            }

            // Reverse data biar dari kiri ke kanan (lama ke baru)
            let reversedData = data.reverse();

            let labels = [];
            let seriesApm = [];
            let seriesGrowth = [];

            reversedData.forEach(item => {
                labels.push(item.periode);
                seriesApm.push(item.apm_value);
                seriesGrowth.push(item.growth_apm_pct);
            });

            renderChartApmGrowth(labels, seriesApm, seriesGrowth);
            renderChartYoYTable('tableChartApmGrowth', reversedData, r => r.periode, [
                { label: 'APM (Rp)', format: r => fmtIdInt(r.apm_value) },
                { label: 'Grw %', format: r => fmtIdPct(r.growth_apm_pct), className: r => pctColorClass(r.growth_apm_pct) }
            ]);
        })
        .catch(error => console.error('Gagal mengambil data APM growth:', error));
}

function renderChartApmGrowth(labels, dataApm, dataGrowth) {
    if (window.apmGrowthChart) window.apmGrowthChart.destroy();

    var options = {
        series: [{ name: 'APM (Rp)', type: 'column', data: dataApm }, 
                 { name: 'Growth (%)', type: 'line', data: dataGrowth }],
        chart: { height: 420, type: 'line', stacked: false, toolbar: { show: true }, foreColor: '#A0A8B4', background: 'transparent' },
        dataLabels: {
            enabled: true, enabledOnSeries: [0, 1], offsetY: -20,
            formatter: function (val, opts) {
                if (opts.seriesIndex === 0) return val >= 1000000000 ? (val / 1000000000).toFixed(2) + " M" : (val / 1000000).toFixed(1) + " Jt";
                return val.toFixed(1) + "%";
            },
            style: { fontSize: '11px', fontWeight: 'bold', colors: ['#fff'] },
            background: { enabled: true, foreColor: '#000', borderRadius: 4, padding: 4, opacity: 0.9, borderWidth: 0 }
        },
        colors: ['#00BCD4', '#E91E63'],
        stroke: { width: [0, 4], curve: 'smooth' },
        plotOptions: { bar: { columnWidth: '50%', borderRadius: 4, dataLabels: { position: 'top' } } },
        fill: { opacity: [0.85, 1], gradient: { inverseColors: false, shade: 'dark', type: "vertical", opacityFrom: 0.85, opacityTo: 0.55, stops: [0, 100, 100, 100] } },
        markers: { size: 5, colors: ['#2b2d3c'], strokeColors: ['#E91E63'], strokeWidth: 2, hover: { size: 8 } },
        xaxis: { categories: labels, axisBorder: { show: false },
            labels: {
                formatter: function (value) {
                    if (!value) return '';
                    let parts = String(value).split('-');
                    return parts.length === 2 ? ["Jan", "Feb", "Mar", "Apr", "Mei", "Jun", "Jul", "Agt", "Sep", "Okt", "Nov", "Des"][parseInt(parts[1]) - 1] + " " + parts[0].substring(2) : value;
                }
            }
        },
        yaxis: [
            { title: { text: 'APM (Rp)', style: { color: '#00BCD4' } }, labels: { formatter: function (val) { return val >= 1000000000 ? (val / 1000000000).toFixed(1) + " M" : (val / 1000000).toFixed(0) + " Jt"; } } },
            { opposite: true, title: { text: 'Growth (%)', style: { color: '#E91E63' } }, labels: { formatter: function (val) { return val + "%"; } } }
        ],
        legend: { position: 'top', horizontalAlign: 'center', fontSize: '14px', markers: { radius: 12 } },
        grid: { borderColor: '#3b3f4f', strokeDashArray: 4 },
        tooltip: {
            theme: 'dark', shared: true, intersect: false,
            x: {
                formatter: function (val, { dataPointIndex }) {
                    let orig = labels[dataPointIndex];
                    if (!orig) return val;
                    let p = String(orig).split('-');
                    return p.length === 2 ? ["Jan", "Feb", "Mar", "Apr", "Mei", "Jun", "Jul", "Agt", "Sep", "Okt", "Nov", "Des"][parseInt(p[1]) - 1] + " '" + p[0].substring(2) : orig;
                }
            },
            y: {
                formatter: function (y, opts) {
                    if (typeof y !== "undefined") {
                        if (opts.seriesIndex === 0) return "Rp " + y.toLocaleString('id-ID'); 
                        
                        let currentRp = opts.w.globals.series[0][opts.dataPointIndex];
                        let prevRp = opts.dataPointIndex > 0 ? opts.w.globals.series[0][opts.dataPointIndex - 1] : null;
                        let textPersen = y.toFixed(2) + "%";
                        
                        if (prevRp !== null) {
                            let selisih = currentRp - prevRp;
                            // 🔹 UBAH JADI SIMBOL DI SINI 🔹
                            let tanda = selisih > 0 ? " 🔼 Rp " : " 🔻 Rp ";
                            return textPersen + tanda + Math.abs(selisih).toLocaleString('id-ID');
                        }
                        return textPersen; 
                    }
                    return y;
                }
            }
        }
    };
    window.apmGrowthChart = new ApexCharts(document.querySelector("#chartApmGrowth"), options);
    window.apmGrowthChart.render();
}
    // --- FUNGSI UNTUK GRAFIK MARGIN GROWTH ---
function fetchMarginGrowth() {
    fetch('report_spi/api_margin_growth.php')
        .then(response => response.json())
        .then(data => {
            if (data.status === 'error') {
                console.error("Error API Margin Growth:", data.message);
                return;
            }

            // Reverse data karena dari API diurutkan DESC (terbaru di atas)
            let reversedData = data.reverse();

            let labels = [];
            let seriesMargin = [];
            let seriesGrowth = [];

            reversedData.forEach(item => {
                labels.push(item.periode);
                seriesMargin.push(item.margin_rp);
                seriesGrowth.push(item.growth_margin_pct);
            });

            renderChartMarginGrowth(labels, seriesMargin, seriesGrowth);
            renderChartYoYTable('tableChartMarginGrowth', reversedData, r => r.periode, [
                { label: 'Margin (Rp)', format: r => fmtIdInt(r.margin_rp) },
                { label: 'Grw %', format: r => fmtIdPct(r.growth_margin_pct), className: r => pctColorClass(r.growth_margin_pct) }
            ]);
        })
        .catch(error => console.error('Gagal mengambil data margin growth:', error));
}

function renderChartMarginGrowth(labels, dataMargin, dataGrowth) {
    if (window.marginGrowthChart) window.marginGrowthChart.destroy();

    var options = {
        series: [{ name: 'Margin (Rp)', type: 'column', data: dataMargin }, 
                 { name: 'Growth (%)', type: 'line', data: dataGrowth }],
        chart: { height: 420, type: 'line', stacked: false, toolbar: { show: true }, foreColor: '#A0A8B4', background: 'transparent' },
        dataLabels: {
            enabled: true, enabledOnSeries: [0, 1], offsetY: -20,
            formatter: function (val, opts) {
                if (opts.seriesIndex === 0) return val >= 1000000000 ? (val / 1000000000).toFixed(2) + " M" : (val / 1000000).toFixed(1) + " Jt";
                return val.toFixed(1) + "%";
            },
            style: { fontSize: '11px', fontWeight: 'bold', colors: ['#fff'] },
            background: { enabled: true, foreColor: '#000', borderRadius: 4, padding: 4, opacity: 0.9, borderWidth: 0 }
        },
        colors: ['#F39C12', '#00E396'],
        stroke: { width: [0, 4], curve: 'smooth' },
        plotOptions: { bar: { columnWidth: '50%', borderRadius: 4, dataLabels: { position: 'top' } } },
        fill: { opacity: [0.85, 1], gradient: { inverseColors: false, shade: 'dark', type: "vertical", opacityFrom: 0.85, opacityTo: 0.55, stops: [0, 100, 100, 100] } },
        markers: { size: 5, colors: ['#2b2d3c'], strokeColors: ['#00E396'], strokeWidth: 2, hover: { size: 8 } },
        xaxis: { categories: labels, axisBorder: { show: false },
            labels: {
                formatter: function (value) {
                    if (!value) return '';
                    let parts = String(value).split('-');
                    return parts.length === 2 ? ["Jan", "Feb", "Mar", "Apr", "Mei", "Jun", "Jul", "Agt", "Sep", "Okt", "Nov", "Des"][parseInt(parts[1]) - 1] + " " + parts[0].substring(2) : value;
                }
            }
        },
        yaxis: [
            { title: { text: 'Margin (Rp)', style: { color: '#F39C12' } }, labels: { formatter: function (val) { return val >= 1000000000 ? (val / 1000000000).toFixed(1) + " M" : (val / 1000000).toFixed(0) + " Jt"; } } },
            { opposite: true, title: { text: 'Growth (%)', style: { color: '#00E396' } }, labels: { formatter: function (val) { return val + "%"; } } }
        ],
        legend: { position: 'top', horizontalAlign: 'center', fontSize: '14px', markers: { radius: 12 } },
        grid: { borderColor: '#3b3f4f', strokeDashArray: 4 },
        tooltip: {
            theme: 'dark', shared: true, intersect: false,
            x: {
                formatter: function (val, { dataPointIndex }) {
                    let orig = labels[dataPointIndex];
                    if (!orig) return val;
                    let p = String(orig).split('-');
                    return p.length === 2 ? ["Jan", "Feb", "Mar", "Apr", "Mei", "Jun", "Jul", "Agt", "Sep", "Okt", "Nov", "Des"][parseInt(p[1]) - 1] + " '" + p[0].substring(2) : orig;
                }
            },
            y: {
                formatter: function (y, opts) {
                    if (typeof y !== "undefined") {
                        if (opts.seriesIndex === 0) return "Rp " + y.toLocaleString('id-ID'); 
                        
                        let currentRp = opts.w.globals.series[0][opts.dataPointIndex];
                        let prevRp = opts.dataPointIndex > 0 ? opts.w.globals.series[0][opts.dataPointIndex - 1] : null;
                        let textPersen = y.toFixed(2) + "%";
                        
                        if (prevRp !== null) {
                            let selisih = currentRp - prevRp;
                            // 🔹 UBAH JADI SIMBOL DI SINI 🔹
                            let tanda = selisih > 0 ? " 🔼 Rp " : " 🔻 Rp ";
                            return textPersen + tanda + Math.abs(selisih).toLocaleString('id-ID');
                        }
                        return textPersen; 
                    }
                    return y;
                }
            }
        }
    };
    window.marginGrowthChart = new ApexCharts(document.querySelector("#chartMarginGrowth"), options);
    window.marginGrowthChart.render();
}
    function fetchSalesGrowth() {
    fetch('report_spi/api_sales_growth.php')
        .then(response => response.json())
        .then(data => {
            if (data.status === 'error') {
                console.error("Error API Sales Growth:", data.message);
                return;
            }

            // Karena data dari API biasanya DESC (terbaru di atas), 
            // kita balik (REVERSE) biar grafiknya jalan dari kiri (lama) ke kanan (baru)
            let reversedData = data.reverse();

            let labels = [];
            let seriesNetto = [];
            let seriesGrowth = [];

            reversedData.forEach(item => {
                labels.push(item.periode);
                seriesNetto.push(item.sales_netto);
                seriesGrowth.push(item.growth_pct);
            });

            renderChartSalesGrowth(labels, seriesNetto, seriesGrowth);
            renderChartYoYTable('tableChartSalesGrowth', reversedData, r => r.periode, [
                { label: 'Sales (Rp)', format: r => fmtIdInt(r.sales_netto) },
                { label: 'Grw %', format: r => fmtIdPct(r.growth_pct), className: r => pctColorClass(r.growth_pct) }
            ]);
        })
        .catch(error => console.error('Gagal mengambil data sales growth:', error));
}
function renderChartSalesGrowth(labels, dataNetto, dataGrowth) {
    if (window.salesGrowthChart) window.salesGrowthChart.destroy();

    var options = {
        series: [{ name: 'Sales Netto', type: 'column', data: dataNetto }, 
                 { name: 'Growth (%)', type: 'line', data: dataGrowth }],
        chart: { height: 420, type: 'line', stacked: false, toolbar: { show: true }, foreColor: '#A0A8B4', background: 'transparent' },
        dataLabels: {
            enabled: true, enabledOnSeries: [0, 1], offsetY: -20,
            formatter: function (val, opts) {
                if (opts.seriesIndex === 0) return val >= 1000000000 ? (val / 1000000000).toFixed(2) + " M" : (val / 1000000).toFixed(1) + " Jt";
                return val.toFixed(1) + "%";
            },
            style: { fontSize: '11px', fontWeight: 'bold', colors: ['#fff'] },
            background: { enabled: true, foreColor: '#000', borderRadius: 4, padding: 4, opacity: 0.9, borderWidth: 0 }
        },
        colors: ['#008FFB', '#FF4560'],
        stroke: { width: [0, 4], curve: 'smooth' },
        plotOptions: { bar: { columnWidth: '50%', borderRadius: 4, dataLabels: { position: 'top' } } },
        fill: { opacity: [0.85, 1], gradient: { inverseColors: false, shade: 'dark', type: "vertical", opacityFrom: 0.85, opacityTo: 0.55, stops: [0, 100, 100, 100] } },
        markers: { size: 5, hover: { size: 8 } },
        xaxis: { categories: labels, axisBorder: { show: false },
            labels: {
                formatter: function (value) {
                    if (!value) return '';
                    let parts = String(value).split('-');
                    return parts.length === 2 ? ["Jan", "Feb", "Mar", "Apr", "Mei", "Jun", "Jul", "Agt", "Sep", "Okt", "Nov", "Des"][parseInt(parts[1]) - 1] + " " + parts[0].substring(2) : value;
                }
            }
        },
        yaxis: [
            { title: { text: 'Sales Netto (Rp)', style: { color: '#008FFB' } }, labels: { formatter: function (val) { return val >= 1000000000 ? (val / 1000000000).toFixed(1) + " M" : (val / 1000000).toFixed(0) + " Jt"; } } },
            { opposite: true, title: { text: 'Growth (%)', style: { color: '#FF4560' } }, labels: { formatter: function (val) { return val + "%"; } } }
        ],
        legend: { position: 'top', horizontalAlign: 'center', fontSize: '14px', markers: { radius: 12 } },
        grid: { borderColor: '#3b3f4f', strokeDashArray: 4 },
        tooltip: {
            theme: 'dark', shared: true, intersect: false,
            x: {
                formatter: function (val, { dataPointIndex }) {
                    let orig = labels[dataPointIndex];
                    if (!orig) return val;
                    let p = String(orig).split('-');
                    return p.length === 2 ? ["Jan", "Feb", "Mar", "Apr", "Mei", "Jun", "Jul", "Agt", "Sep", "Okt", "Nov", "Des"][parseInt(p[1]) - 1] + " '" + p[0].substring(2) : orig;
                }
            },
            y: {
                formatter: function (y, opts) {
                    if (typeof y !== "undefined") {
                        if (opts.seriesIndex === 0) return "Rp " + y.toLocaleString('id-ID'); 
                        
                        let currentRp = opts.w.globals.series[0][opts.dataPointIndex];
                        let prevRp = opts.dataPointIndex > 0 ? opts.w.globals.series[0][opts.dataPointIndex - 1] : null;
                        let textPersen = y.toFixed(2) + "%";
                        
                        if (prevRp !== null) {
                            let selisih = currentRp - prevRp;
                            // 🔹 UBAH JADI SIMBOL DI SINI 🔹
                            let tanda = selisih > 0 ? " 🔼 Rp " : " 🔻 Rp ";
                            return textPersen + tanda + Math.abs(selisih).toLocaleString('id-ID');
                        }
                        return textPersen; 
                    }
                    return y;
                }
            }
        }
    };
    window.salesGrowthChart = new ApexCharts(document.querySelector("#chartSalesGrowth"), options);
    window.salesGrowthChart.render();
}
    function fetchMemberAktifBelanja() {
        fetch('report_spi/api_member_aktif_belanja.php')
            .then(response => response.json())
            .then(data => {
                if (data.status === 'error') {
                    console.error("Error API Aktif Belanja:", data.message);
                    return;
                }

                let labels = [];
                let seriesAktif = [];
                let seriesBelanja = [];

                data.forEach(item => {
                    labels.push(item.bulan_format); // Pakai bulan yang sudah diformat dari PHP (ex: Jan '26)
                    seriesAktif.push(item.total_member_aktif_kumulatif);
                    seriesBelanja.push(item.total_member_belanja_bulan_ini);
                });

                renderChartAktifBelanja(labels, seriesAktif, seriesBelanja);
                renderChartYoYTable('tableChartAktifBelanja', data, r => r.bulan || r.bulan_format, [
                    { label: 'Aktif', format: r => fmtIdInt(r.total_member_aktif_kumulatif) },
                    { label: 'Belanja', format: r => fmtIdInt(r.total_member_belanja_bulan_ini) }
                ]);
            })
            .catch(error => console.error('Gagal mengambil data aktif belanja:', error));
    }

    function renderChartAktifBelanja(labels, dataAktif, dataBelanja) {
        if (window.aktifBelanjaChart) {
            window.aktifBelanjaChart.destroy();
        }

        var options = {
            series: [{
                name: 'Total Member Aktif',
                type: 'line', // Berupa garis melengkung
                data: dataAktif
            }, {
                name: 'Member Belanja',
                type: 'column', // Berupa balok (bar)
                data: dataBelanja
            }],
            chart: {
                height: 420,
                type: 'line', // Tipe dasar chart
                toolbar: { show: true },
                foreColor: '#A0A8B4', 
                background: 'transparent'
            },
            // Warna cerah untuk Dark Mode
            // Neon Blue untuk garis aktif, Oranye terang untuk balok belanja
            colors: ['#00E396', '#FEB019'],
            
            stroke: {
                curve: 'smooth',
                // Ketebalan: Garis aktif tebal (4), Balok belanja gak dikasih garis tepi (0)
                width: [4, 0] 
            },
            plotOptions: {
                bar: {
                    columnWidth: '40%',
                    borderRadius: 4 // Ujung atas balok dibikin melengkung dikit
                }
            },
            markers: {
                size: [6, 0], // Cuma kasih titik di garis Line, Column nggak perlu
                colors: ['#2b2d3c'],
                strokeColors: ['#00E396'],
                strokeWidth: 3,
                hover: { size: 9 }
            },
            dataLabels: {
                enabled: true,
                enabledOnSeries: [0, 1], // Aktifkan angka di kedua data
                style: {
                    fontSize: '11px',
                    fontWeight: 'bold',
                    colors: ['#fff']
                },
                background: {
                    enabled: true,
                    foreColor: '#fff',
                    borderRadius: 2,
                    padding: 3,
                    opacity: 0.1,
                    borderWidth: 0,
                    dropShadow: { enabled: true, top: 1, left: 1, blur: 1, color: '#000', opacity: 0.8 }
                }
            },
            xaxis: {
                categories: labels,
                axisBorder: { show: false },
                axisTicks: { show: false },
            },
            // DUAL Y-AXIS
            yaxis: [
                { // Sumbu Y Kiri (Untuk Member Aktif - Line)
                    title: { text: 'Member Aktif Kumulatif', style: { color: '#00E396' } },
                    labels: { formatter: function(val) { return val ? val.toLocaleString('id-ID') : '0'; } }
                },
                { // Sumbu Y Kanan (Untuk Member Belanja - Column)
                    opposite: true, 
                    title: { text: 'Member Belanja per Bulan', style: { color: '#FEB019' } },
                    labels: { formatter: function(val) { return val ? val.toLocaleString('id-ID') : '0'; } }
                }
            ],
            legend: {
                position: 'top',
                horizontalAlign: 'center',
                fontSize: '13px',
                fontWeight: 600,
                markers: { radius: 12 }
            },
            grid: {
                borderColor: '#3b3f4f',
                strokeDashArray: 4
            },
            tooltip: {
                theme: 'dark',
                shared: true, // Saat mouse melintas, langsung muncul info keduanya
                intersect: false,
                y: {
                    formatter: function (y) {
                        if(typeof y !== "undefined") {
                            return y.toLocaleString('id-ID') + " Member";
                        }
                        return y;
                    }
                }
            }
        };

        window.aktifBelanjaChart = new ApexCharts(document.querySelector("#chartAktifBelanja"), options);
        window.aktifBelanjaChart.render();
    }
  function fetchMemberKumulatif() {
    fetch('report_spi/api_member_kumulatif.php')
        .then(response => response.json())
        .then(data => {
            if (data.status === 'error') {
                console.error("Error API Kumulatif:", data.message);
                return;
            }

            let labels = [];
            let realisasi = [];
            let targetData = [];

            const namaBulan = ['JAN', 'FEB', 'MAR', 'APR', 'MEI', 'JUN', 'JUL', 'AUG', 'SEPT', 'OKT', 'NOV', 'DES'];

            // Langsung map data dari API, jadi sumbu X cuma nampilin bulan yang emang ada datanya
            data.forEach(item => {
                let parts = item.bulan.split('-'); // Pecah "2025-07"
                let tahun = parts[0]; 
                let bulanIndex = parseInt(parts[1]) - 1; // Jadikan index array (0-11)

                // Bikin label format "JUL '25" lalu push ke array labels
                labels.push(namaBulan[bulanIndex] + " '" + tahun.slice(-2));

                // Null checker biar garis grafik putus kalau datanya nol
                let targetVal = item.target > 0 ? item.target : null;
                let actualVal = item.total_member_kumulatif > 0 ? item.total_member_kumulatif : null; 

                // Masukin valuenya secara berurutan
                realisasi.push(actualVal);
                targetData.push(targetVal);
            });

            // Lempar datanya ke chart
            renderChartKumulatif(realisasi, targetData, labels);
            renderChartYoYTable('tableChartKumulatif', data, r => r.bulan, [
                { label: 'Actual', format: r => r.total_member_kumulatif > 0 ? fmtIdInt(r.total_member_kumulatif) : '-' },
                { label: 'Target', format: r => r.target > 0 ? fmtIdInt(r.target) : '-' }
            ]);
        })
        .catch(error => console.error('Gagal mengambil data kumulatif:', error));
}

function renderChartKumulatif(realisasi, targetData, labels) {
    if (window.kumulatifChart) {
        window.kumulatifChart.destroy();
    }

    var options = {
        // Cukup 2 series sekarang, langsung bablas ke kanan
        series: [
            { name: 'ACTUAL KUMULATIF', data: realisasi },
            { name: 'TARGET KUMULATIF', data: targetData }
        ],
        chart: {
            height: 420,
            type: 'line',
            toolbar: { show: true },
            foreColor: '#A0A8B4', 
            background: 'transparent'
        },
        // Neon Green untuk Actual, Magenta terang untuk Target (Dark mode friendly)
        colors: ['#00E396', '#D05EE6'], 
        
        stroke: {
            curve: 'smooth', 
            width: [4, 2], // Actual tebal, Target tipis
            dashArray: [0, 5] // Target dibuat putus-putus
        },
        markers: {
            size: 6,
            colors: ['#2b2d3c'], 
            strokeColors: ['#00E396', '#D05EE6'], 
            strokeWidth: 3,
            hover: { size: 9 }
        },
        dataLabels: {
            enabled: true,
            offsetY: -8,
            style: {
                fontSize: '11px',
                fontWeight: 'bold',
                colors: ['#fff']
            },
            background: {
                enabled: true,
                foreColor: '#fff',
                borderRadius: 4,
                padding: 4,
                opacity: 0.15,
                borderWidth: 0,
                dropShadow: {
                    enabled: true, top: 1, left: 1, blur: 2, color: '#000', opacity: 0.8
                }
            }
        },
        xaxis: {
            categories: labels, // Pake label 24 bulan yang udah digenerate tadi
            axisBorder: { show: false },
            axisTicks: { show: false },
            labels: {
                style: { fontSize: '11px', fontWeight: 500 }
            }
        },
        yaxis: {
            labels: {
                formatter: function(val) {
                    return val ? val.toLocaleString('id-ID') : ''; 
                }
            }
        },
        legend: {
            position: 'top', 
            horizontalAlign: 'center',
            fontSize: '13px',
            fontWeight: 600,
            markers: { radius: 12 },
            itemMargin: { horizontal: 15, vertical: 5 }
        },
        grid: {
            show: true,
            borderColor: '#3b3f4f', 
            strokeDashArray: 4, 
            xaxis: { lines: { show: true } },   
            yaxis: { lines: { show: true } },
        },
        tooltip: {
            theme: 'dark', 
            y: {
                formatter: function(val) {
                    return val ? val.toLocaleString('id-ID') + " Member" : "-";
                }
            }
        }
    };

    window.kumulatifChart = new ApexCharts(document.querySelector("#chartKumulatif"), options);
    window.kumulatifChart.render();
}

    // Event Listener untuk Form Simpan Target JSON
    document.getElementById('formTarget').addEventListener('submit', function(e) {
        e.preventDefault(); // Mencegah reload halaman
        
        let bulan = document.getElementById('inputTargetBulan').value;
        let target = document.getElementById('inputTargetValue').value;

        let formData = new FormData();
        formData.append('bulan', bulan);
        formData.append('target', target);

        fetch('report_spi/save_target_member.php', {
            method: 'POST',
            body: formData
        })
        .then(response => response.json())
        .then(res => {
            if(res.status === 'success') {
                // Tampilkan alert success dan reload grafiknya (tanpa reload halaman)
                alert(res.message);
                fetchMemberKumulatif(); 
                document.getElementById('inputTargetValue').value = ''; // Kosongkan inputan
            } else {
                alert('Error: ' + res.message);
            }
        })
        .catch(err => console.error(err));
    });
    function initTabelVariabel() {
        let inputMulai = document.querySelector('input[name="bulan_mulai"]');
        let inputSelesai = document.querySelector('input[name="bulan_selesai"]');
        let urlAPI = 'report_spi/api_performance.php';
        
        const namaBulan = ["Januari", "Februari", "Maret", "April", "Mei", "Juni", "Juli", "Agustus", "September", "Oktober", "November", "Desember"];
        let isSama = false;

        if (inputMulai && inputSelesai && inputMulai.value !== '') {
            urlAPI += `?start_date=${inputMulai.value}-01&end_date=${inputSelesai.value}-01`;
            
            let partsMulai = inputMulai.value.split('-');
            let partsSelesai = inputSelesai.value.split('-');
            
            document.getElementById('thVarP1').innerText = namaBulan[parseInt(partsMulai[1]) - 1].toUpperCase() + " '" + partsMulai[0].slice(-2);
            document.getElementById('thVarP2').innerText = namaBulan[parseInt(partsSelesai[1]) - 1].toUpperCase() + " '" + partsSelesai[0].slice(-2);
            
            isSama = (inputMulai.value === inputSelesai.value);
        }

        if ($.fn.DataTable.isDataTable('#tabelVariabel')) {
            $('#tabelVariabel').DataTable().destroy();
        }

        $('#tabelVariabel').DataTable({
            "ajax": { "url": urlAPI, "dataSrc": "" },
            "paging": false, 
            "searching": false, 
            "info": false,
            "ordering": false, 
            "columns": [
                { "data": "no", "className": "text-center font-weight-bold" },
                { "data": "variabel" },
                { 
                    "data": "nilai_p1", 
                    "className": "text-right",
                    "render": function(data, type, row) {
                        return row.is_margin ? data + '%' : new Intl.NumberFormat('en-US').format(data);
                    }
                },
                { 
                    "data": "nilai_p2", 
                    "className": "text-right font-weight-bold",
                    "visible": !isSama, 
                    "render": function(data, type, row) {
                        return row.is_margin ? data + '%' : new Intl.NumberFormat('en-US').format(data);
                    }
                },
                { 
                    "data": "growth_qty", 
                    "className": "text-right",
                    "visible": !isSama,
                    "render": function(data, type, row) {
                        let formatted = row.is_margin ? data + '%' : new Intl.NumberFormat('en-US').format(data);
                        if (data > 0) return `<span class="text-success">${formatted}</span>`;
                        if (data < 0) return `<span class="text-danger">${formatted}</span>`;
                        return `<span class="text-secondary">-</span>`;
                    }
                },
                { 
                    "data": "growth_pct", 
                    "className": "text-center",
                    "visible": !isSama,
                    "render": function(data, type, row) {
                        // TAHAP PERUBAHAN: Jika baris ini adalah margin, kosongkan kolom Growth %
                        if (row.is_margin) {
                            return `<span class="text-secondary">-</span>`;
                        }
                        
                        if (data > 0) return `<span class="text-success font-weight-bold">${data}%</span>`;
                        if (data < 0) return `<span class="text-danger font-weight-bold">${data}%</span>`;
                        return `<span class="text-secondary">-</span>`;
                    }
                }
            ]
        });
    }

    function initTabelMember() {
        // Tangkap value dari kotak filter "Sampai Bulan"
        let inputSelesai = document.querySelector('input[name="bulan_selesai"]');
        let urlAPI = 'report_spi/api_member_kecamatan.php';
        
        // Kalau ada filter yang dipilih, tambahkan ke parameter URL API
        if (inputSelesai && inputSelesai.value !== '') {
            urlAPI += `?end_date=${inputSelesai.value}-01`;
        }

        if ($.fn.DataTable.isDataTable('#tabelMemberKecamatan')) {
            $('#tabelMemberKecamatan').DataTable().destroy();
        }

        $('#tabelMemberKecamatan').DataTable({
            "ajax": { 
                "url": urlAPI, // <--- Sekarang nembak URL yang udah ada filter bulannya
                "dataSrc": "" 
            },
            "pageLength": 15,
            "order": [[2, "desc"]], // Urutkan dari jumlah member paling banyak
            "columns": [
                {
                    "data": null,
                    "className": "text-center",
                    "render": function (data, type, row, meta) {
                        return meta.row + 1; 
                    }
                },
                { "data": "kecamatan" },
                { "data": "jumlah_member", "className": "text-center font-weight-bold" }
            ],
            "footerCallback": function (row, data, start, end, display) {
                var api = this.api();
                var intVal = function (i) { 
                    return typeof i === 'string' ? i.replace(/[\$,]/g, '') * 1 : typeof i === 'number' ? i : 0; 
                };

                var totalMember = api.column(2).data().reduce(function (a, b) {
                    return intVal(a) + intVal(b);
                }, 0);

                $(api.column(2).footer()).html(new Intl.NumberFormat('en-US').format(totalMember));
            }
        });
    }
    function initTabelSales() {
        let inputMulai = document.querySelector('input[name="bulan_mulai"]');
        let inputSelesai = document.querySelector('input[name="bulan_selesai"]');
        let urlAPI = 'report_spi/api_sales_kecamatan.php';
        
        const namaBulan = ["Januari", "Februari", "Maret", "April", "Mei", "Juni", "Juli", "Agustus", "September", "Oktober", "November", "Desember"];
        
        // Variabel penanda apakah bulan dari dan sampai itu sama
        let isSama = false; 

        if (inputMulai && inputSelesai && inputMulai.value !== '') {
            urlAPI += `?start_date=${inputMulai.value}-01&end_date=${inputSelesai.value}-01`;
            
            let partsMulai = inputMulai.value.split('-');
            let partsSelesai = inputSelesai.value.split('-');
            
            let teksMulai = namaBulan[parseInt(partsMulai[1]) - 1] + " " + partsMulai[0];
            let teksSelesai = namaBulan[parseInt(partsSelesai[1]) - 1] + " " + partsSelesai[0];
            
            // Cek apakah bulannya kembar
            isSama = (inputMulai.value === inputSelesai.value);
            
            // Tembak nama bulan ke Header
            document.getElementById('thBulanDari').innerText = teksMulai;
            document.getElementById('thBulanSampai').innerText = teksSelesai;

            // Ubah teks Kontribusi berdasarkan mode tabel
            if (isSama) {
                document.getElementById('thKontribusi').innerHTML = 'KONTRIBUSI';
            } else {
                document.getElementById('thKontribusi').innerHTML = 'KONTRIBUSI<br><small>(Bl. Sampai)</small>';
            }
        }

        function formatGrow(data) {
            if (data > 0) return `<span class="text-success font-weight-bold"><i class="fas fa-arrow-up mr-1"></i>${data}%</span>`;
            if (data < 0) return `<span class="text-danger font-weight-bold"><i class="fas fa-arrow-down mr-1"></i>${Math.abs(data)}%</span>`;
            return `<span class="text-secondary">- 0%</span>`;
        }

        if ($.fn.DataTable.isDataTable('#tabelSalesKecamatan')) {
            $('#tabelSalesKecamatan').DataTable().destroy();
        }

        $('#tabelSalesKecamatan').DataTable({
            "ajax": { "url": urlAPI, "dataSrc": "" },
            "pageLength": 15,
            "autoWidth": false,
            // LOGIC SMART SORTING: Kalau 1 bulan, urutkan berdasar Kolom Sales 1. Kalau komparasi, urutkan berdasar Kolom Sales 2.
            "order": [[ isSama ? 1 : 3, "desc" ]], 
            "columns": [
                { "data": "kecamatan" },
                // Kolom Bulan Pertama (Selalu Tampil)
                { "data": "sales_p1", "className": "text-right", render: $.fn.dataTable.render.number(',', '.', 0) },
                { "data": "margin_p1", "className": "text-right", render: $.fn.dataTable.render.number(',', '.', 0) },
                
                // Kolom Bulan Kedua (HILANG KALAU BULAN SAMA)
                { "data": "sales_p2", "className": "text-right font-weight-bold border-left", "visible": !isSama, render: $.fn.dataTable.render.number(',', '.', 0) },
                { "data": "margin_p2", "className": "text-right", "visible": !isSama, render: $.fn.dataTable.render.number(',', '.', 0) },
                
                // Kolom Growth (HILANG KALAU BULAN SAMA)
                { "data": "grow_sales", "className": "text-right font-weight-bold", "visible": !isSama, render: function(d) { return formatGrow(d); } },
                
                // Kolom Kontribusi (Selalu Tampil)
                { "data": "kontribusi", "className": "text-center bg-info text-white font-weight-bold", render: function(d) { return d + '%'; } }
            ],
            "footerCallback": function (row, data, start, end, display) {
                var api = this.api();
                var intVal = function (i) { return typeof i === 'string' ? i.replace(/[\$,]/g, '') * 1 : typeof i === 'number' ? i : 0; };

                // Total Bulan 1
                var s1 = api.column(1).data().reduce((a, b) => intVal(a) + intVal(b), 0);
                var m1 = api.column(2).data().reduce((a, b) => intVal(a) + intVal(b), 0);
                $(api.column(1).footer()).html(new Intl.NumberFormat('en-US').format(s1));
                $(api.column(2).footer()).html(new Intl.NumberFormat('en-US').format(m1));

                // Total Bulan 2 & Growth (Dihitung & diprint cuma kalau bulannya beda)
                if (!isSama) {
                    var s2 = api.column(3).data().reduce((a, b) => intVal(a) + intVal(b), 0);
                    var m2 = api.column(4).data().reduce((a, b) => intVal(a) + intVal(b), 0);
                    var grow_s = s1 > 0 ? ((s2 - s1) / s1) * 100 : (s2 > 0 ? 100 : 0);

                    $(api.column(3).footer()).html(new Intl.NumberFormat('en-US').format(s2));
                    $(api.column(4).footer()).html(new Intl.NumberFormat('en-US').format(m2));
                    $(api.column(5).footer()).html(formatGrow(grow_s.toFixed(2)));
                }
            }
        });
    }

    function initMapMember() {
        let inputSelesai = document.querySelector('input[name="bulan_selesai"]');
        let urlAPI = 'report_spi/api_get_member_koordinat.php';
        
        if (inputSelesai && inputSelesai.value !== '') {
            urlAPI += `?end_date=${inputSelesai.value}-01`;
        }

        // --- BAGIAN UPDATE: DAFTAR PUSAT ---
        // Cukup tambah baris di sini jika ada cabang baru
        const daftarPusat = [
            { 
                nama: "SPI BDG 2P (MAJALENGKA)", 
                lat: -6.7417075, 
                lng: 108.2265814, 
                info: "Titik Pusat Utama" 
            },
            { 
                nama: "Stock Point Indogrosir Kuningan", 
                lat: -6.9460014, 
                lng: 108.4870569, 
                info: "SPI BDG 7 2K" 
            },
            { 
                nama: "Stock Point Indogrosir Indramayu", 
                lat: -6.4726374,
                lng: 108.2890167, 
                info: "SPI BDG 5 1Y" 
            },
            { 
                nama: "Stock Point Indogrosir Subang", 
                lat: -6.557988,
                lng: 107.809438, 
                info: "SPI BDG 6 2H" 
            },
            { 
                nama: "Stock Point Indogrosir Garut", 
                lat: -7.1967568,
                lng: 107.9111364, 
                info: "SPI BDG 4 1W" 
            }
            ,
            { 
                nama: "Stock Point Indogrosir Rancaekek", 
                lat: -6.9810812,
                lng: 107.7451451, 
                info: "SPI BDG 1 1G" 
            }
            ,
            { 
                nama: "Stock Point Indogrosir Tasikmalaya", 
                lat: -7.3670608,
                lng: 108.2123846, 
                info: "SPI BDG 2 1U" 
            },
            { 
                nama: "Stock Point Indogrosir Katapang", 
                lat: -6.9981504,
                lng: 107.5511577, 
                info: "SPI BDG 9 2T" 
            },
            { 
                nama: "Stock Point Indogrosir Banjar", 
                lat: -7.3374382,
                lng: 108.5132305, 
                info: "SPI BDG 10 3E" 
            },
            { 
                nama: "Stock Point Indogrosir Cirebon", 
                lat: -6.7346867,
                lng: 108.5733279, 
                info: "SPI BDG 3 1V" 
            },
            {
                nama: "Stock Point Indogrosir Sumedang", 
                lat: -6.8357814,
                lng: 107.9144058, 
                info: "SPI BDG 11 4T" 
            }
            // { nama: "Cabang Lain", lat: -6.xxx, lng: 108.xxx, info: "Info tambahan" }
        ];

        // Gunakan koordinat pertama sebagai default view peta
        var map = L.map('mapMember').setView([daftarPusat[0].lat, daftarPusat[0].lng], 10);

        L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
            attribution: '© OpenStreetMap contributors'
        }).addTo(map);

        var iconPusat = L.icon({
            iconUrl: 'https://raw.githubusercontent.com/pointhi/leaflet-color-markers/master/img/marker-icon-2x-black.png',
            shadowUrl: 'https://cdnjs.cloudflare.com/ajax/libs/leaflet/0.7.7/images/marker-shadow.png',
            iconSize: [25, 41], iconAnchor: [12, 41], popupAnchor: [1, -34], shadowSize: [41, 41]
        });

        // --- LOOPING OTOMATIS UNTUK MARKER PUSAT & RADIUS ---
        daftarPusat.forEach(function(pusat) {
            // Gambar Marker
            L.marker([pusat.lat, pusat.lng], {icon: iconPusat}).addTo(map)
                .bindPopup(`<b>${pusat.nama}</b><br>${pusat.info}`);

            // Gambar Radius 20KM
            L.circle([pusat.lat, pusat.lng], {
                color: 'red', fillColor: '#f03', fillOpacity: 0.05, radius: 20000 
            }).addTo(map);
        });

        // Ambil Data Member dari API
        fetch(urlAPI)
            .then(response => response.json())
            .then(data => {
                if (data.status === 'error') {
                    console.error("Error Map API:", data.message);
                    return;
                }

                const colors = ['#2196F3', '#FFEB3B', '#4CAF50', '#F44336', '#8BC34A', '#9C27B0', '#FF9800', '#00BCD4'];
                let salesmanColors = {};
                let salesmanCounts = {}; 
                let colorIndex = 0;

                data.forEach(item => {
                    let salesmanID = item.cus_pic_member || 'Unknown';

                    if (!salesmanColors[salesmanID]) {
                        salesmanColors[salesmanID] = colors[colorIndex % colors.length];
                        salesmanCounts[salesmanID] = 0;
                        colorIndex++;
                    }
                    
                    salesmanCounts[salesmanID]++;
                    let markerColor = salesmanColors[salesmanID];

                    let marker = L.circleMarker([item.lat, item.lng], {
                        radius: 6, fillColor: markerColor, color: '#fff', weight: 1, fillOpacity: 0.9
                    }).addTo(map);

                    marker.bindPopup(`
                        <b>${item.cus_kodemember} - ${item.cus_namamember}</b><br>
                        Kecamatan: ${item.cus_kecamatan || '-'}<br>
                        Salesman: <b>${salesmanID}</b>
                    `);
                });

                var legend = L.control({position: 'bottomleft'});
                legend.onAdd = function (map) {
                    var div = L.DomUtil.create('div', 'info legend');
                    div.style.backgroundColor = 'white'; div.style.padding = '10px'; div.style.borderRadius = '5px';
                    div.style.boxShadow = '0 0 15px rgba(0,0,0,0.2)'; div.style.lineHeight = '24px'; div.style.color = '#333'; div.style.fontSize = '14px';
                    div.innerHTML += '<strong>Ditata oleh Salesman</strong><br><hr style="margin:5px 0;">';

                    for (var key in salesmanColors) {
                        div.innerHTML +=
                            '<i style="background:' + salesmanColors[key] + '; width: 14px; height: 14px; display: inline-block; border-radius: 50%; margin-right: 8px; border: 1px solid #777; vertical-align: middle;"></i> ' +
                            '<b>' + key + '</b> (' + salesmanCounts[key] + ')<br>';
                    }
                    return div;
                };
                legend.addTo(map);
            })
            .catch(error => console.error('Gagal mengambil koordinat:', error));
    }
    // 1. UPDATE FUNGSI FETCH PIE CHART (JARAK)
    function fetchMemberPerJarak() {
        // Tangkap value filter "Sampai Bulan"
        let inputSelesai = document.querySelector('input[name="bulan_selesai"]');
        let urlAPI = 'report_spi/api_member_perjarak.php';
        
        // Jika filter ada, tambahkan ke URL
        if (inputSelesai && inputSelesai.value !== '') {
            urlAPI += `?end_date=${inputSelesai.value}-01`;
        }

        fetch(urlAPI) // <-- Nembak API yang sudah berfilter
            .then(response => response.json())
            .then(data => {
                if (data.status === 'error') {
                    console.error("Error API Jarak:", data.message);
                    return;
                }

                // KITA PAKSA URUTANNYA DI SINI
                const urutanBenar = ['< 5 KM', '5 - 10 KM', '10 - 15 KM', '15 - 20 KM', '> 20 KM'];
                
                data.sort((a, b) => {
                    return urutanBenar.indexOf(a.kategori_jarak) - urutanBenar.indexOf(b.kategori_jarak);
                });

                let chartLabels = [];
                let chartSeries = [];

                data.forEach(item => {
                    chartLabels.push('JARAK ' + item.kategori_jarak);
                    chartSeries.push(item.jumlah_member);
                });

                renderPieChart(chartLabels, chartSeries);
            })
            .catch(error => console.error('Gagal mengambil data jarak:', error));
    }

    function renderPieChart(labels, series) {
        if (window.pieChart) {
            window.pieChart.destroy();
        }

        var options = {
            series: series,
            labels: labels,
            chart: {
                type: 'pie',
                height: 380,
                dropShadow: {
                    enabled: true,
                    color: '#111',
                    top: 5,
                    left: 5,
                    blur: 5,
                    opacity: 0.2
                }
            },
            colors: ['#4472c4', '#ed7d31', '#a5a5a5', '#ffc000', '#70ad47'], // Urutan warna sesuai jarak
            
            // --- INI PERBAIKAN UTAMANYA: AGAR TEKS LABEL DATA KELIHATAN ---
            dataLabels: {
                enabled: true,
                formatter: function (val, opts) {
                    return opts.w.globals.seriesTotals[opts.seriesIndex];
                },
                style: {
                    fontSize: '18px',
                    fontFamily: 'Arial, sans-serif',
                    fontWeight: 'bold',
                    colors: ['#fff'] // Warna TEKS angka dipaksa PUTIH
                },
                background: {
                    enabled: true,
                    foreColor: '#000', // Warna LATAR BELAKANG kotak dipaksa HITAM PEKAT biar kontras sama teks putih
                    borderRadius: 0, // Ujung kotak kaku (gak melengkung)
                    borderWidth: 0,
                    opacity: 0.9, // Sedikit transparan tapi tetep gelap
                    dropShadow: {
                        enabled: true, // Kasih bayangan item biar makin menonjol
                        top: 2,
                        left: 2,
                        blur: 3,
                        color: '#000',
                        opacity: 0.8
                    }
                },
                dropShadow: {
                    enabled: false // Matiin shadow teksnya karena udah ada shadow di kotaknya
                }
            },
            // ------------------------------------------------------------------
            
            // --- INI PERBAIKAN UNTUK WARNA LEGENDA AGAR KELIHATAN ---
            legend: {
                position: 'right',
                offsetY: 60,
                offsetX: -10,
                fontSize: '15px',
                fontFamily: 'Arial, sans-serif',
                fontWeight: 600,
                labels: {
                    colors: '#fff' // Warna teks legenda dipaksa PUTIH agar kelihatan di dark mode
                },
                markers: {
                    shape: 'square',
                    width: 16,
                    height: 16,
                    radius: 0
                },
                itemMargin: {
                    vertical: 8
                }
            },
            // --------------------------------------------------------
            
            stroke: {
                show: true,
                colors: ['#fff'], // Garis putih antar potongan pie
                width: 1
            },
            
            // --- INI PERBAIKAN UNTUK WARNA JUDUL AGAR KELIHATAN ---
            title: {
                text: 'JUMLAH MEMBER',
                align: 'center',
                style: {
                    fontSize: '22px',
                    fontWeight: 'bold',
                    fontFamily: 'Arial, sans-serif',
                    color: '#fff' // Warna teks judul dipaksa PUTIH agar kelihatan di dark mode
                }
            }
            // ------------------------------------------------------
        };

        window.pieChart = new ApexCharts(document.querySelector("#pieChartMember"), options);
        window.pieChart.render();
    }