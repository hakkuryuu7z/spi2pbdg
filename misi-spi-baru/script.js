/* Misi SPI (Kasir > Monitoring Misi SPI). Endpoint: get_misi_spi.php (tabel) + get_misi_upload.php (status upload/ACC dari CMS) */
(function () {
    var panelEl = document.getElementById('monPanel-misispi');
    var BASE = (panelEl && panelEl.getAttribute('data-base')) || 'misi-spi-baru/';
    var data = null, sudahMuat = false, tiket = 0, BATAS = 500;
    // Status upload bukti dari CMS (get_misi_upload.php): 'belum-dimuat' | 'memuat' | 'siap' | 'gagal'
    var fUp = '';   // filter status upload: '' | 'belum' | 'menunggu' | 'diterima'
    var up = { status: 'belum-dimuat', idx: {}, peta: {}, pesan: '', cms: null, tiket: 0 };
    function el(id) { return document.getElementById(id); }
    function num(n) { return Number(n || 0).toLocaleString('id-ID'); }
    function esc(s) { return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]; }); }
    function tglIndo(s) { var m = /^(\d{4})-(\d{2})-(\d{2})/.exec(s || ''); return m ? m[3] + '/' + m[2] + '/' + m[1] : (s || ''); }
    function chip(label, nilai, sub) { return '<div class="mon-dash-chip rounded-lg px-3 py-2"><div class="mon-dash-sub text-[10px]">' + esc(label) + '</div><div class="text-sm font-black mon-dash-ink">' + nilai + '</div>' + (sub ? '<div class="mon-dash-sub text-[10px]">' + sub + '</div>' : '') + '</div>'; }
    var NAMA_BULAN = ['Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];

    function tampil(id) { ['msLoading', 'msError', 'msKosong', 'msIsi'].forEach(function (k) { el(k).classList.toggle('hidden', k !== id); }); }

    function isiBulan() {
        var s = el('msBulan'), t = new Date(), h = '';
        for (var i = 0; i < 7; i++) {
            var d = new Date(t.getFullYear(), t.getMonth() - i, 1);
            var v = d.getFullYear() + '-' + String(d.getMonth() + 1).padStart(2, '0');
            h += '<option value="' + v + '">' + NAMA_BULAN[d.getMonth()] + ' ' + d.getFullYear() + '</option>';
        }
        s.innerHTML = h;
    }

    function muat() {
        var t = ++tiket;
        tampil('msLoading');
        fetch(BASE + 'get_misi_spi.php?bulan=' + encodeURIComponent(el('msBulan').value), { credentials: 'same-origin', cache: 'no-store' })
            .then(function (x) { return x.json(); })
            .then(function (d) {
                if (t !== tiket) return;
                if (!d.success) { el('msError').textContent = d.message || 'Gagal memuat.'; tampil('msError'); return; }
                data = d; sudahMuat = true;
                if (!d.misi.length) { tampil('msKosong'); return; }
                isiFilter();
                segarkanTombolUp();
                up = { status: 'belum-dimuat', idx: {}, peta: {}, pesan: '', cms: null, tiket: up.tiket };
                render();
                tampil('msIsi');
                muatUpload(false);
            })
            .catch(function () { if (t === tiket) { el('msError').textContent = 'Gagal terhubung ke server.'; tampil('msError'); } });
    }

    // ===== Status upload bukti misi (CMS) =====
    var LABEL_UP = {
        belum: 'Belum upload',
        menunggu: 'Sudah upload, belum ACC',
        diterima: 'Sudah upload, sudah ACC',
        ditolak: 'Ditolak',
        lainnya: 'Lainnya'
    };
    var KELAS_UP = { belum: 'mon-badge-ng', menunggu: 'mon-badge-warn', diterima: 'mon-badge-ok', ditolak: 'mon-badge-ng', lainnya: 'mon-badge-net' };

    function kata(s) { return String(s || '').toUpperCase().replace(/[^A-Z0-9]+/g, ' ').split(' ').filter(function (w) { return w && w !== 'MISI'; }); }
    // Satu himpunan kata harus termuat penuh di himpunan lain ("SARIMI GELAS" <-> "SARIMI INSTANT GELAS"); skor = ukuran himpunan yang lebih kecil.
    function skorNama(a, b) {
        var A = kata(a), B = kata(b);
        if (!A.length || !B.length) return 0;
        var kecil = A.length <= B.length ? A : B, besar = A.length <= B.length ? B : A;
        var ok = kecil.every(function (w) { return besar.indexOf(w) >= 0; });
        return ok ? kecil.length * 100 - (besar.length - kecil.length) : 0;
    }
    function petaMisi(misiCms) {
        var peta = {};
        data.misi.forEach(function (m) {
            var terbaik = null, skor = 0;
            (misiCms || []).forEach(function (c) { var k = skorNama(m.nama, c.judul); if (k > skor) { skor = k; terbaik = c.id_misi; } });
            peta[m.kode] = terbaik;
        });
        return peta;
    }

    function muatUpload(segar) {
        if (!data) return;
        var t = ++up.tiket, bulan = el('msBulan').value;
        up.status = 'memuat'; up.pesan = '';
        el('msUploadRefresh').disabled = true;
        render();
        fetch(BASE + 'get_misi_upload.php?bulan=' + encodeURIComponent(bulan) + (segar ? '&segar=1' : ''), { credentials: 'same-origin', cache: 'no-store' })
            .then(function (x) { return x.json(); })
            .then(function (d) {
                if (t !== up.tiket) return;
                if (!d.success) { up.status = 'gagal'; up.pesan = d.message || 'Gagal memuat status upload.'; return; }
                up.idx = {};
                d.rows.forEach(function (r) { up.idx[r.kode_member + '|' + r.id_misi] = r; });
                up.cms = d; up.peta = petaMisi(d.misi_cms); up.status = 'siap';
            })
            .catch(function () { if (t === up.tiket) { up.status = 'gagal'; up.pesan = 'Gagal terhubung ke server.'; } })
            .then(function () { if (t === up.tiket) { el('msUploadRefresh').disabled = false; if (data) render(); } });
    }

    /** Status upload satu member untuk satu misi yang dia ikuti (null kalau status CMS belum siap). */
    function statusUp(r, x) {
        if (up.status !== 'siap') return null;
        var id = up.peta[x.kode], row = id ? up.idx[r.kode + '|' + id] : null;
        if (!row) return { k: 'belum', row: null };
        return { k: row.status, row: row };
    }

    function isiFilter() {
        var sm = el('msFMisi'), curM = sm.value;
        sm.innerHTML = '<option value="">Semua misi</option>' + data.misi.map(function (m) {
            return '<option value="' + esc(m.kode) + '">' + esc(m.nama) + ' (' + esc(m.kode) + ')</option>';
        }).join('');
        sm.value = curM; if (sm.value !== curM) sm.value = '';
        var mrs = {};
        data.rows.forEach(function (r) { if (r.mr) mrs[r.mr] = 1; });
        var sr = el('msFMr'), curR = sr.value;
        sr.innerHTML = '<option value="">Semua MR</option>' + Object.keys(mrs).sort().map(function (m) { return '<option value="' + esc(m) + '">' + esc(m) + '</option>'; }).join('');
        sr.value = curR; if (sr.value !== curR) sr.value = '';
    }

    // 3 filter status + Semua: '' | 'belum' | 'menunggu' | 'diterima'
    function cocokUp(k, f) { return !f ? true : f === 'belum' ? k === 'belum' : f === 'diterima' ? k === 'diterima' : (k !== 'belum' && k !== 'diterima'); }
    function segarkanTombolUp() {
        var w = el('msUpFilter'); if (!w) return;
        Array.prototype.forEach.call(w.querySelectorAll('button[data-up]'), function (b) {
            var v = b.getAttribute('data-up') || '';
            var aktif = v === fUp;
            b.style.opacity = (!fUp || aktif) ? '1' : '.42';
            b.style.boxShadow = aktif ? '0 0 0 2px currentColor' : 'none';
        });
    }
    function tersaring(abaikanUpload) {
        var mi = el('msFMisi').value, mr = el('msFMr').value, q = el('msCari').value.trim().toLowerCase(), fu = abaikanUpload ? '' : fUp;
        return data.rows.filter(function (r) {
            if (mr && r.mr !== mr) return false;
            if (mi && !r.misi.some(function (x) { return x.kode === mi; })) return false;
            if (fu && up.status === 'siap' && !r.misi.some(function (x) { return (!mi || x.kode === mi) && cocokUp(statusUp(r, x).k, fu); })) return false;
            if (!q) return true;
            return (r.kode + ' ' + r.nama + ' ' + r.mr + ' ' + r.kelurahan + ' ' + r.misi.map(function (x) { return x.no_pb + ' ' + x.nama; }).join(' ')).toLowerCase().indexOf(q) >= 0;
        });
    }

    function chipUpload(mi) {
        if (up.status === 'memuat') return chip('Status upload', '…', 'memuat dari CMS');
        if (up.status !== 'siap') return '';
        var c = { belum: 0, menunggu: 0, diterima: 0, ditolak: 0, lainnya: 0 }, total = 0;
        tersaring(true).forEach(function (r) {
            r.misi.forEach(function (x) { if (mi && x.kode !== mi) return; c[statusUp(r, x).k]++; total++; });
        });
        return chip('Sudah upload', num(total - c.belum), 'dari ' + num(total) + ' keikutsertaan') +
            chip('Menunggu ACC', num(c.menunggu)) + chip('Diterima', num(c.diterima)) +
            (c.ditolak ? chip('Ditolak', num(c.ditolak)) : '') + chip('Belum upload', num(c.belum));
    }

    function namaMisiSingkat(nama) {
        return String(nama || '').replace(/^MISI\s+/i, '').trim();
    }

    function misiAktifList() {
        if (!data || !data.misi) return [];
        var mi = el('msFMisi').value;
        return mi ? data.misi.filter(function (m) { return m.kode === mi; }) : data.misi;
    }

    function cariMisiMember(r, kodeMisi) {
        for (var i = 0; i < r.misi.length; i++) {
            if (r.misi[i].kode === kodeMisi) return r.misi[i];
        }
        return null;
    }

    function daftarPbUnik(r) {
        var seen = {}, list = [];
        (r.misi || []).forEach(function (x) {
            String(x.no_pb || '').split(',').forEach(function (part) {
                var p = part.trim();
                if (p && !seen[p]) { seen[p] = 1; list.push(p); }
            });
        });
        return list.join(', ');
    }

    function renderHeaderMember(misiCols) {
        var h = el('msHead'); if (!h) return;
        if (!misiCols.length) {
            h.innerHTML = '<tr><th class="text-center" style="width:48px">No</th><th style="min-width:220px">Member</th><th style="width:85px">MR</th><th>Status Upload Misi</th><th style="min-width:150px">No PB</th><th style="width:105px">Tanggal</th></tr>';
            return;
        }
        h.innerHTML =
            '<tr class="mon-head-top">' +
                '<th rowspan="2" class="text-center" style="width:48px">No</th>' +
                '<th rowspan="2" style="min-width:220px">Member</th>' +
                '<th rowspan="2" style="width:85px">MR</th>' +
                '<th colspan="' + misiCols.length + '" class="mon-head-group">Status Upload Misi</th>' +
                '<th rowspan="2" style="min-width:150px">No PB</th>' +
                '<th rowspan="2" style="width:105px">Tanggal</th>' +
            '</tr>' +
            '<tr class="mon-head-sub">' +
                misiCols.map(function (m) {
                    return '<th title="' + esc(m.nama + ' (' + m.kode + ')') + '">' + esc(namaMisiSingkat(m.nama)) + '</th>';
                }).join('') +
            '</tr>';
    }

    function selUploadKolom(r, m) {
        var x = cariMisiMember(r, m.kode);
        if (!x) {
            return '<td class="mon-cell-misi"><span class="mon-badge mon-badge-skip">Tidak ikut misi</span></td>';
        }
        if (up.status === 'memuat') {
            return '<td class="mon-cell-misi"><span class="mon-dash-sub text-[10px]">memuat…</span></td>';
        }
        var st = statusUp(r, x);
        if (!st) {
            return '<td class="mon-cell-misi"><span class="mon-badge mon-badge-net" title="' + esc(x.nama) + '">Ikut misi · –</span></td>';
        }
        var label = (st.k === 'lainnya' && st.row && st.row.status_teks) ? st.row.status_teks : LABEL_UP[st.k];
        var tip = x.nama + (st.row ? ' — ' + (st.row.tgl_approve ? 'ACC ' + tglIndo(st.row.tgl_approve) : 'belum di-ACC') + (st.row.jumlah_upload > 1 ? ' · upload ' + st.row.jumlah_upload + '×' : '') : ' — belum ada bukti di CMS');
        var bisaFoto = st.row && st.row.foto;
        return '<td class="mon-cell-misi"><span class="mon-badge ' + KELAS_UP[st.k] + '" title="' + esc(tip + (bisaFoto ? ' · klik untuk lihat foto' : '')) + '"' +
            (bisaFoto ? ' data-foto-km="' + esc(r.kode) + '" data-foto-mi="' + esc(x.kode) + '" style="cursor:pointer"' : '') + '>' +
            (bisaFoto ? '📷 ' : '') + esc(label) + '</span></td>';
    }

    /** Stok barang satu misi (total saldo akhir semua PLU misi, pcs). Rincian per PLU ada di tooltip. */
    function selStok(m) {
        if (m.stok == null) return '<span class="mon-dash-sub" title="Misi ini belum punya barang di detail promosi (tbtr_gift_dtl).">–</span>';
        var tip = (m.stok_plu || []).map(function (p) { return (p.nama || p.plu) + ' (' + p.plu + '): ' + num(p.stok) + ' pcs'; }).join('\n');
        var rendah = m.stok <= 0 ? ' style="color:#fb7185"' : '';
        return '<b' + rendah + ' title="' + esc(tip) + '">' + num(m.stok) + '</b> <span class="mon-dash-sub text-[10px]">pcs</span>';
    }

    function render() {
        var s = data.ringkasan, mi = el('msFMisi').value, rows = tersaring();
        el('msChips').innerHTML =
            chip('Misi bulan ini', num(s.misi)) +
            chip('Member ikut misi', num(s.member_unik), 'member unik') +
            chip('Total keikutsertaan', num(s.partisipasi), 'member x misi') + chipUpload(mi);

        el('msMisiBody').innerHTML = data.misi.map(function (m) {
            var aktif = mi === m.kode;
            return '<tr data-misi="' + esc(m.kode) + '" class="' + (aktif ? 'is-active' : '') + '" style="cursor:pointer">' +
                '<td><span class="mon-code">' + esc(m.kode) + '</span></td>' +
                '<td class="font-semibold">' + esc(m.nama) + '</td>' +
                '<td class="whitespace-nowrap mon-dash-sub">' + tglIndo(m.tgl_awal) + ' – ' + tglIndo(m.tgl_akhir) + '</td>' +
                '<td class="text-right"><span class="mon-num-pill">' + num(m.jumlah_member) + '</span></td>' +
                '<td class="text-right">' + selStok(m) + '</td></tr>';
        }).join('');

        var misiCols = misiAktifList();
        renderHeaderMember(misiCols);
        var totalKolom = 5 + Math.max(1, misiCols.length);

        var tampilRows = rows.slice(0, BATAS);
        el('msBody').innerHTML = tampilRows.map(function (r, idx) {
            var pb = daftarPbUnik(r);
            var tgl = r.misi.map(function (x) { return x.tgl_terakhir; }).filter(Boolean).sort().pop();
            var selMisiHtml = misiCols.length
                ? misiCols.map(function (m) { return selUploadKolom(r, m); }).join('')
                : '<td>–</td>';
            return '<tr>' +
                '<td class="text-center mon-dash-sub">' + (idx + 1) + '</td>' +
                '<td><div class="font-bold mon-dash-ink">' + esc(r.nama || '(tanpa nama)') + '</div>' +
                '<div class="mt-1"><span class="mon-code">' + esc(r.kode) + '</span>' + (r.kelurahan ? ' <span class="mon-dash-sub text-[11px]">· ' + esc(r.kelurahan) + '</span>' : '') + '</div></td>' +
                '<td>' + (r.mr ? '<span class="mon-mr-pill">' + esc(r.mr) + '</span>' : '<span class="mon-dash-sub">–</span>') + '</td>' +
                selMisiHtml +
                '<td class="mon-pb-list">' + (pb ? esc(pb) : '<span class="mon-dash-sub">–</span>') + '</td>' +
                '<td class="whitespace-nowrap mon-dash-sub">' + (tgl ? tglIndo(tgl) : '–') + '</td></tr>';
        }).join('') || '<tr><td colspan="' + totalKolom + '" class="mon-dash-sub text-center" style="padding:24px">Tidak ada member yang cocok dengan filter.</td></tr>';

        el('msJumlah').textContent = num(rows.length) + ' member' + (rows.length !== data.rows.length ? ' dari ' + num(data.rows.length) : '') +
            (rows.length > BATAS ? ' · menampilkan ' + num(BATAS) + ' pertama' : '');
        var cat = [];
        if (data.stok_error) cat.push('Stok barang gagal dimuat: ' + data.stok_error);
        if (!data.kolom_tanggal) cat.push('Kolom tanggal pada promo_klikigr tidak ditemukan, jadi kolom Tanggal kosong.');
        if (up.status === 'gagal') cat.push('Status upload dari CMS gagal dimuat: ' + up.pesan);
        if (up.status === 'siap') {
            data.misi.forEach(function (m) { if (!up.peta[m.kode]) cat.push('Misi "' + m.nama + '" belum punya bukti satu pun di CMS (atau namanya tidak cocok), jadi semua pesertanya tampil Belum upload.'); });
            var dipakai = {}; Object.keys(up.peta).forEach(function (k) { if (up.peta[k]) dipakai[up.peta[k]] = 1; });
            (up.cms.misi_cms || []).forEach(function (c) { if (!dipakai[c.id_misi]) cat.push('Misi di CMS "' + c.judul + '" (' + c.jumlah + ' bukti) tidak cocok dengan misi mana pun di daftar atas.'); });
        }
        el('msCatatan').innerHTML = cat.map(function (c) { return '<p>⚠ ' + esc(c) + '</p>'; }).join('');
    }

    // ===== Salin tabel ke clipboard (format tab-separated, langsung paste ke Excel) =====
    function selTsv(v) {
        v = String(v == null ? '' : v).replace(/[\t\r\n]+/g, ' ').trim();
        return /"/.test(v) ? '"' + v.replace(/"/g, '""') + '"' : v;
    }
    function teksUploadKolom(r, m) {
        var x = cariMisiMember(r, m.kode);
        if (!x) return 'Tidak ikut misi';
        var st = statusUp(r, x);
        if (!st) return up.status === 'memuat' ? 'Memuat...' : 'Ikut misi (status CMS belum siap)';
        return (st.k === 'lainnya' && st.row && st.row.status_teks) ? st.row.status_teks : LABEL_UP[st.k];
    }
    function bangunBarisEkspor() {
        var misiCols = misiAktifList();
        var nMisi = misiCols.length;
        var row1 = ['No', 'Kode Member', 'Nama Member', 'Kelurahan', 'MR', 'Status Upload Misi'];
        for (var i = 1; i < nMisi; i++) row1.push('');
        row1.push('No PB', 'Tanggal');

        var row2 = ['', '', '', '', ''];
        misiCols.forEach(function (m) { row2.push(namaMisiSingkat(m.nama)); });
        if (!nMisi) row2.push('');
        row2.push('', '');

        var merges = [
            { s: { r: 0, c: 0 }, e: { r: 1, c: 0 } },
            { s: { r: 0, c: 1 }, e: { r: 1, c: 1 } },
            { s: { r: 0, c: 2 }, e: { r: 1, c: 2 } },
            { s: { r: 0, c: 3 }, e: { r: 1, c: 3 } },
            { s: { r: 0, c: 4 }, e: { r: 1, c: 4 } }
        ];
        var colAfterMisi = 5 + Math.max(1, nMisi);
        if (nMisi > 1) {
            merges.push({ s: { r: 0, c: 5 }, e: { r: 0, c: 5 + nMisi - 1 } });
        }
        merges.push({ s: { r: 0, c: colAfterMisi }, e: { r: 1, c: colAfterMisi } });
        merges.push({ s: { r: 0, c: colAfterMisi + 1 }, e: { r: 1, c: colAfterMisi + 1 } });

        var rows = tersaring().map(function (r, idx) {
            var pb = daftarPbUnik(r);
            var tgl = r.misi.map(function (x) { return x.tgl_terakhir; }).filter(Boolean).sort().pop();
            var line = [idx + 1, r.kode, r.nama || '', r.kelurahan || '', r.mr || ''];
            if (nMisi) {
                misiCols.forEach(function (m) { line.push(teksUploadKolom(r, m)); });
            } else {
                line.push('');
            }
            line.push(pb, tgl ? tglIndo(tgl) : '');
            return line;
        });
        return { aoa: [row1, row2].concat(rows), merges: merges };
    }
    function bangunTsv() {
        var dataEkspor = bangunBarisEkspor();
        return dataEkspor.aoa.map(function (b) { return b.map(selTsv).join('\t'); }).join('\r\n');
    }
    function salinTeks(teks) {
        if (navigator.clipboard && window.isSecureContext) return navigator.clipboard.writeText(teks);
        return new Promise(function (ok, gagal) {   // cadangan untuk http biasa
            var ta = document.createElement('textarea');
            ta.value = teks; ta.style.cssText = 'position:fixed;left:-9999px;top:0';
            document.body.appendChild(ta); ta.select();
            try { document.execCommand('copy') ? ok() : gagal(); } catch (e) { gagal(e); }
            document.body.removeChild(ta);
        });
    }
    function salinTabel() {
        var b = el('msSalin'); if (!data || !b) return;
        var jml = tersaring().length, awal = b.innerHTML;
        salinTeks(bangunTsv()).then(function () { b.textContent = '✓ ' + num(jml) + ' baris tersalin'; })
            .catch(function () { b.textContent = '✕ Gagal menyalin'; })
            .then(function () { setTimeout(function () { b.innerHTML = awal; }, 2000); });
    }

    // ===== Export ke file Excel (.xlsx) via SheetJS =====
    function lebarKolom(aoa) {
        if (!aoa || !aoa.length) return [];
        var maxLens = [];
        aoa.forEach(function (row) {
            row.forEach(function (cell, colIdx) {
                var len = String(cell == null ? '' : cell).length;
                if (!maxLens[colIdx] || len > maxLens[colIdx]) maxLens[colIdx] = len;
            });
        });
        return maxLens.map(function (l) { return { wch: Math.min(Math.max(l + 3, 10), 55) }; });
    }
    function exportExcel() {
        var b = el('msExportExcel'); if (!data || !b) return;
        var awal = b.innerHTML;
        if (typeof window.XLSX === 'undefined') {
            b.textContent = '✕ Library XLSX belum siap';
            setTimeout(function () { b.innerHTML = awal; }, 2200);
            return;
        }
        var rowsFiltered = tersaring();
        if (!rowsFiltered.length) {
            b.textContent = 'Tidak ada data untuk diexport';
            setTimeout(function () { b.innerHTML = awal; }, 2000);
            return;
        }
        var ekspor = bangunBarisEkspor();
        var wsMember = window.XLSX.utils.aoa_to_sheet(ekspor.aoa);
        wsMember['!merges'] = ekspor.merges;
        wsMember['!cols'] = lebarKolom(ekspor.aoa);

        var aoaMisi = [['Kode Misi', 'Nama Misi', 'Tgl Awal', 'Tgl Akhir', 'Jumlah Member', 'Stok Barang (pcs)']];
        (data.misi || []).forEach(function (m) {
            aoaMisi.push([
                m.kode,
                m.nama,
                tglIndo(m.tgl_awal),
                tglIndo(m.tgl_akhir),
                Number(m.jumlah_member || 0),
                m.stok == null ? '' : Number(m.stok)
            ]);
        });
        var wsMisi = window.XLSX.utils.aoa_to_sheet(aoaMisi);
        wsMisi['!cols'] = lebarKolom(aoaMisi);

        var wb = window.XLSX.utils.book_new();
        window.XLSX.utils.book_append_sheet(wb, wsMember, 'Member Misi');
        window.XLSX.utils.book_append_sheet(wb, wsMisi, 'Rekap Misi');

        var bulan = el('msBulan').value || 'data';
        var suffix = el('msFMisi').value ? '_' + el('msFMisi').value : '';
        window.XLSX.writeFile(wb, 'Monitoring_Misi_SPI_' + bulan + suffix + '.xlsx');

        b.textContent = '✓ ' + num(rowsFiltered.length) + ' baris diexport';
        setTimeout(function () { b.innerHTML = awal; }, 2200);
    }

    // ===== Popup foto bukti =====
    var foto = { daftar: [], i: 0, member: null };
    function modalFoto() {
        var m = el('msFotoModal');
        if (m) return m;
        m = document.createElement('div');
        m.id = 'msFotoModal';
        m.style.cssText = 'position:fixed;inset:0;z-index:9999;display:none;align-items:center;justify-content:center;background:rgba(0,0,0,.65);padding:12px';
        m.innerHTML = '<div class="mon-dash-card rounded-xl p-4" style="max-width:780px;width:100%;max-height:94vh;overflow:auto">' +
            '<div class="flex items-start justify-between gap-3 mb-2" style="display:flex"><div class="min-w-0"><div id="msFotoJudul" class="text-sm font-black mon-dash-ink"></div><div id="msFotoSub" class="mon-dash-sub text-[11px]"></div></div>' +
            '<button type="button" id="msFotoTutup" class="mon-input" style="min-width:0;cursor:pointer">✕</button></div>' +
            '<div id="msFotoTab" class="flex flex-wrap gap-1 mb-2" style="display:flex"></div>' +
            '<div id="msFotoMeta" class="mon-dash-sub text-[11px] mb-2"></div>' +
            '<div id="msFotoBox" style="text-align:center;min-height:120px"></div></div>';
        (document.getElementById('view-monitoring') || document.body).appendChild(m);
        m.addEventListener('click', function (e) { if (e.target === m) tutupFoto(); });
        el('msFotoTutup').addEventListener('click', tutupFoto);
        document.addEventListener('keydown', function (e) { if (e.key === 'Escape' && m.style.display !== 'none') tutupFoto(); });
        return m;
    }
    function tutupFoto() { var m = el('msFotoModal'); if (m) { m.style.display = 'none'; el('msFotoBox').innerHTML = ''; } }
    function tampilFoto() {
        var it = foto.daftar[foto.i], r = foto.member, row = it.row;
        el('msFotoJudul').textContent = (r.nama || r.kode);
        el('msFotoSub').textContent = r.kode + (r.mr ? ' · MR ' + r.mr : '');
        el('msFotoTab').innerHTML = foto.daftar.map(function (d, n) {
            return '<button type="button" data-foto-i="' + n + '" class="mon-badge ' + (n === foto.i ? 'mon-badge-ok' : 'mon-badge-net') + '" style="cursor:pointer;border:0">' + esc(String(d.x.nama).replace(/^MISI\s+/i, '')) + '</button>';
        }).join('');
        el('msFotoMeta').innerHTML = '<b>' + esc(row.judul) + '</b> · ' + esc(LABEL_UP[row.status] || row.status) +
            (row.tgl_approve ? ' · ACC ' + tglIndo(row.tgl_approve) + (row.approve_oleh ? ' oleh ' + esc(row.approve_oleh) : '') : '') +
            (row.jumlah_upload > 1 ? ' · upload ' + row.jumlah_upload + '× (ditampilkan yang terbaru)' : '');
        var proxy = BASE + 'foto_bukti.php?u=' + encodeURIComponent(row.foto);
        el('msFotoBox').innerHTML = '<a href="' + esc(proxy) + '" target="_blank" rel="noopener" title="Buka ukuran penuh di tab baru"><img id="msFotoImg" alt="Foto bukti misi" src="' + esc(proxy) + '" style="max-width:100%;max-height:68vh;object-fit:contain;display:inline-block;border-radius:8px"></a>';
        var img = el('msFotoImg'), sudahCoba = false;
        img.onerror = function () {
            if (!sudahCoba) { sudahCoba = true; img.src = row.foto; return; }   // cadangan: langsung dari img.stokpoin.com
            el('msFotoBox').innerHTML = '<p class="text-xs text-rose-500 font-semibold py-6">Foto tidak bisa dimuat. <a href="' + esc(row.foto) + '" target="_blank" rel="noopener" style="text-decoration:underline">Buka langsung</a></p>';
        };
    }
    function bukaFoto(kodeMember, kodeMisi) {
        var r = data && data.rows.filter(function (x) { return x.kode === kodeMember; })[0];
        if (!r) return;
        var daftar = [];
        r.misi.forEach(function (x) { var st = statusUp(r, x); if (st && st.row && st.row.foto) daftar.push({ x: x, row: st.row }); });
        if (!daftar.length) return;
        foto.daftar = daftar; foto.member = r;
        foto.i = Math.max(0, daftar.findIndex(function (d) { return d.x.kode === kodeMisi; }));
        modalFoto().style.display = 'flex';
        tampilFoto();
    }

    function pasang() {
        if (!el('monPanel-misispi')) return;
        isiBulan();
        el('msBulan').addEventListener('change', function () { el('msFMisi').value = ''; el('msFMr').value = ''; fUp = ''; segarkanTombolUp(); muat(); });
        el('msBody').addEventListener('click', function (e) {
            var b = e.target.closest('[data-foto-km]'); if (!b) return;
            bukaFoto(b.getAttribute('data-foto-km'), b.getAttribute('data-foto-mi'));
        });
        document.addEventListener('click', function (e) {
            var t = e.target.closest && e.target.closest('[data-foto-i]'); if (!t || !el('msFotoModal') || el('msFotoModal').style.display === 'none') return;
            foto.i = parseInt(t.getAttribute('data-foto-i'), 10) || 0; tampilFoto();
        });
        el('msUpFilter').addEventListener('click', function (e) {
            var b = e.target.closest('button[data-up]'); if (!b || !data) return;
            var v = b.getAttribute('data-up') || '';
            fUp = (v && fUp === v) ? '' : v;   // klik lagi = kembali ke Semua
            segarkanTombolUp(); render();
        });
        el('msSalin').addEventListener('click', salinTabel);
        el('msExportExcel').addEventListener('click', exportExcel);
        el('msUploadRefresh').addEventListener('click', function () { if (data) muatUpload(true); });
        ['msFMisi', 'msFMr'].forEach(function (i) { el(i).addEventListener('change', function () { if (data) render(); }); });
        el('msCari').addEventListener('input', function () { if (data) render(); });
        el('msMisiBody').addEventListener('click', function (e) {
            var tr = e.target.closest('tr[data-misi]'); if (!tr || !data) return;
            var k = tr.getAttribute('data-misi');
            el('msFMisi').value = (el('msFMisi').value === k) ? '' : k;   // klik lagi = lepas filter
            render();
        });
        document.addEventListener('mon-sidetab', function (e) { if (e.detail && e.detail.tab === 'misispi' && !sudahMuat) muat(); });
        var p = el('monPanel-misispi'); if (p && !p.classList.contains('hidden') && !sudahMuat) muat();
    }
    if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', pasang); else pasang();
})();
