(() => {
    'use strict';

    const root = document.getElementById('kf23');

    if (!root) return;

    const $ = id => document.getElementById('kf23-' + id);

    const form = $('filters');

    const labels = {
        pendaftaran: 'Pendaftaran',
        administrasi: 'Administrasi',
        evaluasi: 'Evaluasi',
        selesai: 'Selesai',
        terlambat: 'Terlambat',
        mendesak: 'Mendesak',
        perlu_perhatian: 'Perlu perhatian',
        normal: 'Normal',
        belum_ditentukan: 'Belum ditentukan',
        memenuhi: 'Memenuhi',
        tidak_memenuhi: 'Tidak memenuhi',
        dalam_pemeriksaan: 'Dalam pemeriksaan',
        belum_diperiksa: 'Belum diperiksa'
    };

    const colors = [
        '#194b85',
        '#eab308',
        '#15803d',
        '#dc2626',
        '#94a3b8'
    ];


    // ==========================================
    // HELPER DAN FORMAT DATA
    // ==========================================

    const esc = v => String(v ?? '').replace(
        /[&<>"']/g,
        c => ({
            '&': '&amp;',
            '<': '&lt;',
            '>': '&gt;',
            '"': '&quot;',
            "'": '&#39;'
        }[c])
    );

    const num = v => Number.isFinite(Number(v))
        ? Math.max(0, Number(v))
        : 0;

    const fmt = v => new Intl.NumberFormat('id-ID')
        .format(num(v));

    const date = v => v
        ? new Intl.DateTimeFormat('id-ID', {
            dateStyle: 'medium',
            timeStyle: 'short',
            timeZone: 'Asia/Jakarta'
        }).format(new Date(v)) + ' WIB'
        : 'Belum ditentukan';

    const empty = (
        text = 'Belum ada data sesuai filter.'
    ) => `
        <div class="kf23-empty">
            ${esc(text)}
        </div>
    `;

    const remaining = s => {

        if (s === null || s === undefined) {
            return 'Belum ditentukan';
        }

        const n = Math.abs(s);

        const t = n >= 86400
            ? Math.floor(n / 86400) + ' hari ' +
              Math.floor(n % 86400 / 3600) + ' jam'
            : n >= 3600
                ? Math.floor(n / 3600) + ' jam'
                : n >= 60
                    ? Math.floor(n / 60) + ' menit'
                    : Math.floor(n) + ' detik';

        return s < 0
            ? 'Lewat ' + t
            : t + ' lagi';
    };


    // ==========================================
    // STATE MONITORING
    // ==========================================

    let state = JSON.parse($('initial').textContent);

    let currentId = null;
    let participantId = null;
    let sequence = 0;
    let controller = null;
    let timer = null;


    // ==========================================
    // RENDER DASHBOARD MONITORING
    // ==========================================

    function render() {

        const rows = state.packages || [];
        const s = state.summary || {};
        const d = state.deadlines || {};


        // ======================================
        // RINGKASAN PAKET
        // ======================================

        $('summary').innerHTML = [

            ['Paket berlangsung', 'total'],
            ['Pendaftaran', 'pendaftaran'],
            ['Administrasi', 'administrasi'],
            ['Evaluasi', 'evaluasi']

        ].map(([label, key]) => `

            <div class="kf23-stat">

                <small>${label}</small>

                <strong>${fmt(s[key])}</strong>

            </div>

        `).join('');


        // ======================================
        // PRIORITAS TINDAK LANJUT
        // ======================================

        $('priorities').innerHTML = rows.map(p => `

            <tr>

                <td>

                    ${esc(p.nama)}

                    <small>
                        ${esc(labels[p.tahap] || p.tahap)}
                    </small>

                </td>

                <td>
                    ${esc(remaining(p.sisa_detik))}
                </td>

                <td>

                    <span class="kf23-pill ${esc(p.prioritas)}">

                        ${esc(labels[p.prioritas] || p.prioritas)}

                    </span>

                </td>

            </tr>

        `).join('') || `

            <tr>
                <td colspan="3">
                    ${empty()}
                </td>
            </tr>

        `;


        // ======================================
        // RINGKASAN TENGGAT PENGADAAN
        // ======================================

        $('deadlines').innerHTML = [

            ['terlambat', 'Melewati batas waktu'],

            ['mendesak', 'Tersisa maksimal 24 jam'],

            [
                'perlu_perhatian',
                'Lebih dari 24 jam hingga 3 hari'
            ],

            ['normal', 'Lebih dari 3 hari'],

            ['belum_ditentukan', 'Belum ditentukan']

        ].map(([key, label]) => `

            <div class="kf23-deadline">

                <span class="kf23-pill ${key}">

                    ${label}

                </span>

                <strong>${fmt(d[key])}</strong>

            </div>

        `).join('');


        // ======================================
        // DAFTAR PAKET PENGADAAN BERLANGSUNG
        // ======================================

        $('packages').innerHTML = rows.map(p => `

            <tr>

                <!-- KODE PAKET -->

                <td>
                    ${esc(p.kode)}
                </td>


                <!-- NAMA PAKET -->

                <td>

                    <button
                        type="button"
                        class="kf23-link"
                        data-package="${esc(p.id)}"
                    >

                        ${esc(p.nama)}

                    </button>

                </td>


                <!-- TAHAP PENGADAAN -->

                <td>

                    ${esc(labels[p.tahap] || p.tahap)}

                </td>


                <!-- JUMLAH PESERTA -->

                <td>

                    <button
                        type="button"
                        class="kf23-link kf23-vendor-count"
                        data-participants="${esc(p.id)}"
                    >

                        ${fmt(p.peserta)} vendor

                    </button>

                </td>


                <!-- DOKUMEN TERKIRIM -->

                <td>

                    ${fmt(p.dokumen_terkirim)}

                </td>


                <!-- TENGGAT WIB -->

                <td>

                    ${esc(date(p.batas_waktu))}

                </td>


                <!-- PENANGGUNG JAWAB -->

                <td>

                    ${esc(
                        p.penanggung_jawab ||
                        'Belum tersedia'
                    )}

                </td>

            </tr>

        `).join('') || `

            <tr>

                <td colspan="7">

                    ${empty()}

                </td>

            </tr>

        `;


        // ======================================
        // AKTIVITAS TERBARU
        // ======================================

        $('activities').innerHTML =
            (state.activities || []).map(a => `

                <div class="kf23-event">

                    <div>

                        <strong>
                            ${esc(a.judul)}
                        </strong>

                        <small>

                            ${esc(a.kode)} · ${esc(a.paket)}

                        </small>

                    </div>

                    <small>

                        ${esc(date(a.waktu))}

                    </small>

                </div>

            `).join('') ||

            empty('Belum ada aktivitas tercatat.');


        // RENDER DIAGRAM

        renderCharts();


        // PEMBARUAN POP-UP DETAIL PAKET

        if (currentId && $('detail').open) {

            renderDetail();

        }


        // PEMBARUAN POP-UP DAFTAR PESERTA

        if (participantId && $('participants').open) {

            renderParticipants();

        }


        // STATUS SINKRONISASI

        $('sync').textContent =
            'Data tersinkronisasi · ' + date(state.synced_at);

        $('sync').style.color = '#187246';

    }


    // ==========================================
    // LEGENDA DIAGRAM
    // ==========================================

    function legend(items) {

        return `

            <div class="kf23-legend">

                ${items.map(([label, color]) => `

                    <span>

                        <i style="background:${color}"></i>

                        ${esc(label)}

                    </span>

                `).join('')}

            </div>

        `;

    }


    // ==========================================
    // RENDER DIAGRAM PENGADAAN
    // ==========================================

    function renderCharts() {

        const c = state.charts || {};

        const vendors = c.vendors || [];
        const annual = c.annual || [];
        const activity = c.activity || [];

        const max = Math.max(
            1,
            ...vendors.map(v => num(v.jumlah))
        );


        // ======================================
        // DIAGRAM JUMLAH VENDOR PER PAKET
        // ======================================

        $('vendors').innerHTML = vendors.map(v => `

            <div class="kf23-bar-row">

                <span>

                    ${esc(v.nama)}

                    <br>

                    <small>${esc(v.kode)}</small>

                </span>

                <div class="kf23-track">

                    <i style="width:${num(v.jumlah) / max * 100}%">
                    </i>

                </div>

                <strong>

                    ${fmt(v.jumlah)}

                </strong>

            </div>

        `).join('') || empty();


        // ======================================
        // DIAGRAM PEMERIKSAAN DOKUMEN
        // ======================================

        const keys = [

            'memenuhi',
            'tidak_memenuhi',
            'dalam_pemeriksaan',
            'belum_diperiksa'

        ];

        const cs = [

            '#15803d',
            '#dc2626',
            '#eab308',
            '#94a3b8'

        ];

        const values = keys.map(
            k => num(c.documents?.[k])
        );

        const sum = values.reduce(
            (a, b) => a + b, 0
        );

        let offset = 0;

        const circumference = 2 * Math.PI * 60;

        $('documents').innerHTML = sum ? `

            <svg
                viewBox="0 0 300 200"
                role="img"
                aria-label="${sum} dokumen terkirim"
            >

                <circle
                    cx="150"
                    cy="100"
                    r="60"
                    fill="none"
                    stroke="#e2e8f0"
                    stroke-width="26"
                />

                ${values.map((v, i) => {

                    const l = v / sum * circumference;
                    const o = offset;

                    offset += l;

                    return v ? `

                        <circle
                            cx="150"
                            cy="100"
                            r="60"
                            fill="none"
                            stroke="${cs[i]}"
                            stroke-width="26"
                            stroke-dasharray="${l} ${circumference}"
                            stroke-dashoffset="${-o}"
                            transform="rotate(-90 150 100)"
                        >

                            <title>

                                ${labels[keys[i]]}: ${v}

                            </title>

                        </circle>

                    ` : '';

                }).join('')}

                <text
                    x="150"
                    y="98"
                    text-anchor="middle"
                    font-size="30"
                    font-weight="700"
                    fill="#092d58"
                >

                    ${sum}

                </text>

                <text
                    x="150"
                    y="117"
                    text-anchor="middle"
                    font-size="11"
                    fill="#64748b"
                >

                    Dokumen

                </text>

            </svg>

        ` + legend(

            keys.map((k, i) => [

                `${labels[k]}: ${values[i]}`,

                cs[i]

            ])

        ) : empty('Belum ada dokumen terkirim.');


        // ======================================
        // DIAGRAM AKTIVITAS PENGADAAN
        // ======================================

        $('trend').innerHTML = activity.length

            ? plot(
                activity,
                'label',
                ['pengiriman', 'pemeriksaan'],
                false
            ) + legend([

                ['Berkas dikirim', colors[0]],

                ['Pemeriksaan dicatat', colors[1]]

            ])

            : empty();


        // ======================================
        // DIAGRAM STATISTIK TAHUNAN
        // ======================================

        $('annual').innerHTML = annual.length

            ? plot(
                annual,
                'tahun',
                ['selesai', 'berlangsung'],
                true
            ) + legend([

                ['Selesai', colors[0]],

                ['Berlangsung', colors[1]]

            ])

            : empty();

    }


    // ==========================================
    // PEMBUATAN DIAGRAM SVG
    // ==========================================

    function plot(rows, label, keys, bars) {

        const w = Math.max(
            360,
            rows.length * (bars ? 65 : 45) + 60
        );

        const h = 220;

        const left = 36;
        const right = 14;
        const top = 20;
        const bottom = 40;

        const base = h - bottom;
        const height = base - top;

        const span =
            (w - left - right) / rows.length;

        const maximum = Math.max(

            1,

            ...rows.flatMap(
                r => keys.map(k => num(r[k]))
            )

        );

        const step = Math.max(
            1,
            Math.ceil(maximum / 4)
        );

        const cap = step * 4;

        const y = v =>
            base - num(v) / cap * height;

        const x = i =>
            left + span * (i + 0.5);

        let out = `

            <svg
                viewBox="0 0 ${w} ${h}"
                role="img"
                aria-label="${bars
                    ? 'Statistik tahunan'
                    : 'Aktivitas harian'}"
            >

        `;


        // ======================================
        // GARIS DAN SKALA VERTIKAL
        // ======================================

        for (let j = 0; j <= 4; j++) {

            const v = j * step;

            out += `

                <line
                    x1="${left}"
                    x2="${w - right}"
                    y1="${y(v)}"
                    y2="${y(v)}"
                    stroke="#e2e8f0"
                />

                <text
                    x="${left - 6}"
                    y="${y(v) + 4}"
                    font-size="10"
                    text-anchor="end"
                    fill="#64748b"
                >

                    ${v}

                </text>

            `;

        }


        // ======================================
        // LABEL SUMBU HORIZONTAL
        // ======================================

        rows.forEach((r, i) => {

            out += `

                <text
                    x="${x(i)}"
                    y="${base + 18}"
                    font-size="10"
                    text-anchor="middle"
                    fill="#64748b"
                >

                    ${esc(r[label])}

                </text>

            `;

        });


        // ======================================
        // DIAGRAM BATANG DAN GARIS
        // ======================================

        keys.forEach((key, j) => {

            if (bars) {

                const bw = Math.min(
                    22,
                    span / 3
                );

                rows.forEach((r, i) => {

                    const v = num(r[key]);

                    const bx = x(i) +
                        (j === 0 ? -bw - 2 : 2);

                    out += `

                        <rect
                            x="${bx}"
                            y="${y(v)}"
                            width="${bw}"
                            height="${base - y(v)}"
                            rx="2"
                            fill="${colors[j]}"
                        >

                            <title>

                                ${esc(r[label])}: ${v}

                            </title>

                        </rect>

                        <text
                            x="${bx + bw / 2}"
                            y="${y(v) - 4}"
                            text-anchor="middle"
                            font-size="10"
                            fill="#092d58"
                        >

                            ${v}

                        </text>

                    `;

                });

            } else {

                out += `

                    <polyline
                        points="${rows.map(
                            (r, i) => `${x(i)},${y(r[key])}`
                        ).join(' ')}"
                        fill="none"
                        stroke="${colors[j]}"
                        stroke-width="2.5"
                    />

                `;

                rows.forEach((r, i) => {

                    out += `

                        <circle
                            cx="${x(i)}"
                            cy="${y(r[key])}"
                            r="3.5"
                            fill="${colors[j]}"
                        >

                            <title>

                                ${esc(r[label])}: ${num(r[key])}

                            </title>

                        </circle>

                    `;

                });

            }

        });

        return out + '</svg>';

    }


    // ==========================================
    // POP-UP DETAIL PAKET PENGADAAN
    // ==========================================

    function renderDetail() {

        const p = (state.packages || []).find(

            p => String(p.id) === currentId

        );

        if (!p) {

            $('detail-body').innerHTML = empty(

                'Paket tidak lagi tersedia dalam filter aktif.'

            );

            return;

        }

        const steps = [

            'pendaftaran',
            'administrasi',
            'evaluasi',
            'selesai'

        ];

        $('detail-body').innerHTML = `

            <h2>

                ${esc(p.nama)}

            </h2>

            <p>

                ${esc(p.kode)}

            </p>

            <div class="kf23-steps">

                ${steps.map(s => `

                    <div class="kf23-step ${
                        s === p.tahap ? 'current' : ''
                    }">

                        ${esc(labels[s])}

                        ${s === p.tahap
                            ? ' · Tahap saat ini'
                            : ''}

                    </div>

                `).join('')}

            </div>

        ` + [

            [
                'Peserta',
                fmt(p.peserta) + ' vendor'
            ],

            [
                'Dokumen terkirim',
                fmt(p.dokumen_terkirim)
            ],

            [
                'Publikasi',
                date(p.published_at)
            ],

            [
                'Batas waktu',
                date(p.batas_waktu)
            ],

            [
                'Penanggung jawab',
                p.penanggung_jawab || 'Belum tersedia'
            ],

            [
                'Sisa waktu',
                remaining(p.sisa_detik)
            ],

            [
                'Prioritas',
                labels[p.prioritas] || p.prioritas
            ]

        ].map(([k, v]) => `

            <div class="kf23-detail-row">

                <span>

                    ${esc(k)}

                </span>

                <strong>

                    ${esc(v)}

                </strong>

            </div>

        `).join('');

    }


    // ==========================================
    // POP-UP DAFTAR PESERTA PENGADAAN
    // ==========================================

    function renderParticipants() {

        const p = (state.packages || []).find(

            p => String(p.id) === participantId

        );

        const body = $('participants-body');

        if (!p) {

            body.innerHTML = empty(

                'Paket tidak lagi tersedia dalam filter aktif.'

            );

            return;

        }

        const members = p.daftar_peserta || [];


        // STATUS KEIKUTSERTAAN VENDOR

        const statusLabels = {

            terdaftar:
                'Terdaftar',

            dokumen_belum_lengkap:
                'Dokumen belum lengkap',

            sedang_diperiksa:
                'Sedang diperiksa',

            lulus_administrasi:
                'Lulus administrasi',

            tidak_lulus_administrasi:
                'Tidak lulus administrasi',

            penawaran:
                'Penawaran',

            negosiasi:
                'Negosiasi',

            selesai:
                'Selesai',

            dibatalkan:
                'Dibatalkan'

        };


        // TAMPILAN DAFTAR VENDOR

        body.innerHTML = `

            <h2>

                ${esc(p.nama)}

            </h2>

            <p>

                ${esc(p.kode)} ·
                ${fmt(p.peserta)} vendor terdaftar

            </p>

            <div class="kf23-table-wrap">

                <table>

                    <thead>

                        <tr>

                            <th>No.</th>

                            <th>Nama perusahaan</th>

                            <th>Status keikutsertaan</th>

                        </tr>

                    </thead>

                    <tbody>

                        ${members.map((member, i) => `

                            <tr>

                                <td>

                                    ${i + 1}

                                </td>

                                <td>

                                    ${esc(member.nama)}

                                </td>

                                <td>

                                    ${esc(
                                        statusLabels[member.status] ||
                                        member.status ||
                                        'Belum tersedia'
                                    )}

                                </td>

                            </tr>

                        `).join('') || `

                            <tr>

                                <td colspan="3">

                                    ${empty(
                                        'Belum ada vendor terdaftar.'
                                    )}

                                </td>

                            </tr>

                        `}

                    </tbody>

                </table>

            </div>

        `;

    }


    // ==========================================
    // FILTER PENCARIAN DAN PERIODE
    // ==========================================

    function params() {

        const p = new URLSearchParams(

            new FormData(form)

        );

        const custom =
            p.get('period') === 'custom';

        $('custom').hidden = !custom;

        form.elements.end.min =
            form.elements.start.value;

        if (

            custom &&

            (

                !p.get('start') ||

                !p.get('end') ||

                p.get('end') < p.get('start')

            )

        ) {

            $('filter-note').textContent =

                'Pilih rentang tanggal yang lengkap dan benar. ' +

                'Data sebelumnya masih ditampilkan.';

            return null;

        }

        if (!custom) {

            p.delete('start');

            p.delete('end');

        }

        $('filter-note').textContent =

            'Filter tanggal paket berdasarkan publikasi; ' +

            'aktivitas berdasarkan waktu kejadian.';

        return p;

    }


    // ==========================================
    // SINKRONISASI DATA DENGAN SERVER
    // ==========================================

    async function refresh() {

        const p = params();

        if (!p) return;

        const id = ++sequence;

        controller?.abort();

        controller = new AbortController();

        try {

            const url = new URL(

                root.dataset.url,

                location.href

            );

            url.search = p.toString();

            const response = await fetch(url, {

                headers: {

                    Accept: 'application/json'

                },

                cache: 'no-store',

                signal: controller.signal

            });

            if (!response.ok) {

                throw new Error(

                    'HTTP ' + response.status

                );

            }

            const data = await response.json();

            if (id !== sequence) return;

            state = data;

            render();

        } catch (e) {

            if (

                e.name !== 'AbortError' &&

                id === sequence

            ) {

                $('sync').textContent =

                    'Sinkronisasi gagal — ' +

                    'data terakhir tetap ditampilkan.';

                $('sync').style.color = '#b91c1c';

            }

        }

    }


    // ==========================================
    // EVENT FILTER PENCARIAN
    // ==========================================

    form.addEventListener('submit', e => {

        e.preventDefault();

        refresh();

    });

    form.addEventListener('input', () => {

        clearTimeout(timer);

        timer = setTimeout(refresh, 250);

    });


    // ==========================================
    // RESET FILTER
    // ==========================================

    $('reset').addEventListener('click', () => {

        form.elements.q.value = '';

        form.elements.stage.value = 'all';

        form.elements.period.value = 'all';

        form.elements.start.value = '';

        form.elements.end.value = '';

        refresh();

    });


    // ==========================================
    // REFRESH MANUAL
    // ==========================================

    $('refresh').addEventListener('click', () => {

        refresh();

    });


    // ==========================================
    // PERGANTIAN TAMPILAN DAFTAR DAN DIAGRAM
    // ==========================================

    $('mode').addEventListener('click', () => {

        const show = $('charts').hidden;

        $('charts').hidden = !show;

        $('list').hidden = show;

        $('mode').textContent = show

            ? '☰ Tampilan daftar'

            : '▥ Tampilan diagram';

        $('mode').setAttribute(

            'aria-pressed',

            String(show)

        );

    });


    // ==========================================
    // EVENT POP-UP DETAIL DAN PESERTA
    // ==========================================

    root.addEventListener('click', e => {

        const b = e.target.closest('button');

        if (!b) return;


        // BUKA DETAIL PAKET

        if (b.dataset.package) {

            currentId = b.dataset.package;

            renderDetail();

            $('detail').showModal();

        }


        // BUKA DAFTAR PESERTA

        if (b.dataset.participants) {

            participantId = b.dataset.participants;

            renderParticipants();

            $('participants').showModal();

        }


        // TUTUP POP-UP

        if (b.dataset.close) {

            $(

                b.dataset.close.replace('kf23-', '')

            ).close();

        }

    });


    // ==========================================
    // RESET STATE POP-UP
    // ==========================================

    $('detail').addEventListener('close', () => {

        currentId = null;

    });

    $('participants').addEventListener('close', () => {

        participantId = null;

    });


    // ==========================================
    // INISIALISASI MONITORING
    // ==========================================

    params();

    render();


    // ==========================================
    // AUTO REFRESH SETIAP 10 DETIK
    // ==========================================

    setInterval(() => {

        if (!document.hidden) {

            refresh();

        }

    }, 10000);


    // ==========================================
    // PEMBARUAN SAAT HALAMAN KEMBALI DIBUKA
    // ==========================================

    document.addEventListener(

        'visibilitychange',

        () => {

            if (!document.hidden) {

                refresh();

            }

        }

    );

})();