<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="description" content="Ruang Kerja Admin PBJ SIMPEL — Fakultas Psikologi Universitas Indonesia.">

    <title>@hasSection('title')@yield('title') · {{ config('app.name') }}@else{{ config('app.name') }}@endif</title>

    <link rel="icon" type="image/jpeg" href="{{ asset('images/logo%20simpel.jpeg') }}">
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=inter:400,500,600,700,800" rel="stylesheet">

    <link rel="stylesheet" href="{{ asset('css/simpel.css') }}">
    <link rel="stylesheet" href="{{ asset('css/admin.css') }}">

    <style>
        .pbj-notice { position: relative; }
        .pbj-notice [hidden] { display: none !important; }
        .pbj-notice .admin-bell-btn { position: relative; cursor: pointer; }
        #pbj-notice-count { position: absolute; top: -5px; right: -5px; min-width: 18px; padding: 2px 4px; border-radius: 20px; background: #b91c1c; color: white; font-size: 11px; text-align: center; }
        #pbj-notice-panel { position: absolute; right: 0; top: calc(100% + 12px); width: min(360px, calc(100vw - 32px)); background: white; color: #092d58; border: 1px solid #dbe3ed; border-radius: 12px; box-shadow: 0 12px 32px #092d5826; z-index: 1000; overflow: hidden; }
        .pbj-notice-head { display: flex; justify-content: space-between; align-items: center; gap: 12px; padding: 16px; border-bottom: 1px solid #e2e8f0; }
        #pbj-notice-read { border: 0; background: none; color: #194b85; cursor: pointer; font-size: 12px; }
        #pbj-notice-status { margin: 0; padding: 10px 16px; color: #64748b; font-size: 12px; }
        #pbj-notice-list { max-height: 55vh; overflow-y: auto; }
        .pbj-notice-item { display: block; width: 100%; border: 0; border-top: 1px solid #e2e8f0; padding: 13px 16px; background: white; text-align: left; color: #092d58; cursor: pointer; font: inherit; }
        .pbj-notice-item.unread { background: #edf3fa; border-left: 3px solid #194b85; }
        .pbj-notice-item small { display: block; margin-top: 5px; color: #64748b; }
        @media (max-width: 600px) { #pbj-notice-panel { position: fixed; top: 70px; right: 12px; } }
    </style>

    @stack('styles')
</head>

<body class="admin-body">

    <div class="admin-shell">

        <div class="admin-backdrop" data-sidebar-backdrop></div>

        <aside id="admin-sidebar" class="admin-sidebar" aria-label="Menu Admin PBJ">

            <div class="admin-brand-corner">

                <img
                    src="{{ asset('images/makara-ui.png') }}"
                    alt="Makara Universitas Indonesia"
                    class="brand-makara"
                >

                <div class="brand-identity">
                    <span class="brand-univ">Universitas<br>Indonesia</span>
                    <span class="brand-divider" aria-hidden="true"></span>
                    <span class="brand-faculty">Fakultas<br>Psikologi</span>
                </div>

            </div>

            <div class="admin-sidebar-brand">

                <a href="{{ route('pbj.monitoring.index') }}"
                   class="admin-sidebar-logo">
                    SIMPEL
                </a>

                <div class="admin-sidebar-sub">
                    Pengadaan elektronik langsung
                </div>

            </div>

            <div class="admin-sidebar-section">
                Ruang Kerja Admin PBJ
            </div>

            <nav class="admin-nav">

                {{-- MONITORING PENGADAAN --}}

                <a href="{{ route('pbj.monitoring.index') }}"
                   @class(['admin-nav-item', 'active' => request()->routeIs('pbj.monitoring.*')])
                   @if(request()->routeIs('pbj.monitoring.*')) aria-current="page" @endif>

                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <rect x="3" y="3" width="7" height="7" rx="1"/>
                        <rect x="14" y="3" width="7" height="7" rx="1"/>
                        <rect x="14" y="14" width="7" height="7" rx="1"/>
                        <rect x="3" y="14" width="7" height="7" rx="1"/>
                    </svg>

                    <span>Monitoring pengadaan</span>

                </a>


                {{-- KELOLA PAKET --}}

                <a
                    href="{{ route('pbj.packages.index') }}"
                    @class([
                        'admin-nav-item',
                        'active' => request()->routeIs('pbj.packages.*')
                    ])
                >

                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <rect x="3" y="4" width="18" height="16" rx="2"/>
                        <line x1="7" y1="9" x2="17" y2="9"/>
                        <line x1="7" y1="13" x2="17" y2="13"/>
                        <line x1="7" y1="17" x2="13" y2="17"/>
                    </svg>

                    <span>Kelola paket</span>

                </a>


                {{-- PESERTA DAN RESPONS VENDOR --}}

                <a
                    href="{{ route('pbj.participants.index') }}"
                    @class([
                        'admin-nav-item',
                        'active' => request()->routeIs('pbj.participants.index', 'pbj.participants.offer*')
                    ])
                    @if(request()->routeIs('pbj.participants.index', 'pbj.participants.offer*')) aria-current="page" @endif
                >

                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/>
                        <polyline points="14 2 14 8 20 8"/>
                        <line x1="8" y1="13" x2="16" y2="13"/>
                        <line x1="8" y1="17" x2="13" y2="17"/>
                    </svg>

                    <span>Peserta &amp; respons</span>

                </a>


                {{-- VERIFIKASI ADMINISTRASI --}}

                <a
                    href="{{ route('pbj.verification.index') }}"
                    @class([
                        'admin-nav-item',
                        'active' => request()->routeIs('pbj.verification.*', 'pbj.participants.documents*')
                    ])
                    @if(request()->routeIs('pbj.verification.*', 'pbj.participants.documents*')) aria-current="page" @endif
                >

                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M22 19a2 2 0 0 1-2 2H4a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h5l2 3h9a2 2 0 0 1 2 2z"/>
                    </svg>

                    <span>Verifikasi administrasi</span>

                </a>


                {{-- EVALUASI HARGA --}}

                <a
                    href="{{ route('pbj.price-evaluation.index') }}"
                    @class([
                        'admin-nav-item',
                        'active' => request()->routeIs('pbj.price-evaluation.*')
                    ])
                    @if(request()->routeIs('pbj.price-evaluation.*')) aria-current="page" @endif
                >

                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M9 11l3 3L22 4"/>
                        <path d="M21 12v7a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11"/>
                    </svg>

                    <span>Evaluasi harga</span>

                </a>


                {{-- NEGOSIASI VENDOR --}}

                <a
                    href="{{ route('pbj.negotiations.index') }}"
                    @class([
                        'admin-nav-item',
                        'active' => request()->routeIs('pbj.negotiations.*')
                    ])
                    @if(request()->routeIs('pbj.negotiations.*')) aria-current="page" @endif
                >

                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <rect x="2" y="6" width="20" height="12" rx="2"/>
                        <circle cx="12" cy="12" r="2"/>
                        <path d="M6 12h.01M18 12h.01"/>
                    </svg>

                    <span>Negosiasi vendor</span>

                </a>


                {{-- EVALUASI DAN PENETAPAN --}}

                <a
                    href="{{ route('pbj.final-evaluation.index') }}"
                    @class([
                        'admin-nav-item',
                        'active' => request()->routeIs('pbj.final-evaluation.*')
                    ])
                    @if(request()->routeIs('pbj.final-evaluation.*')) aria-current="page" @endif
                >

                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/>
                    </svg>

                    <span>Evaluasi &amp; penetapan</span>

                </a>


                {{-- LAPORAN DAN ARSIP --}}

                <a
                    href="{{ route('pbj.reports.index') }}"
                    @class([
                        'admin-nav-item',
                        'active' => request()->routeIs('pbj.reports.*')
                    ])
                    @if(request()->routeIs('pbj.reports.*')) aria-current="page" @endif
                >

                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <circle cx="12" cy="12" r="9"/>
                        <polyline points="12 7 12 12 15 15"/>
                    </svg>

                    <span>Laporan &amp; arsip</span>

                </a>

            </nav>


            {{-- SIDEBAR FOOTER --}}

            <div class="admin-sidebar-footer">
                <a href="{{ route('guide') }}" class="admin-sidebar-link">Panduan penggunaan &#8599;</a>
                <a href="{{ route('procurement.index') }}" class="admin-sidebar-link">Jelajahi pengadaan &#8599;</a>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" class="admin-sidebar-link">Keluar dari akun &rarr;</button>
                </form>

                <p class="admin-sidebar-meta">
                    Fakultas Psikologi UI · Sistem independen · SIMPEL {{ now()->year }}
                </p>
            </div>

        </aside>


        {{-- ADMIN WORKSPACE --}}

        <div class="admin-workspace">

            <header class="admin-topbar">

                <div class="admin-topbar-left">

                    <button
                        type="button"
                        class="admin-menu-btn"
                        data-sidebar-toggle
                        aria-controls="admin-sidebar"
                        aria-expanded="false"
                        aria-label="Buka menu Admin PBJ"
                    >

                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true">
                            <line x1="3" y1="6" x2="21" y2="6"/>
                            <line x1="3" y1="12" x2="21" y2="12"/>
                            <line x1="3" y1="18" x2="21" y2="18"/>
                        </svg>

                    </button>

                    <span class="admin-topbar-org">

                        Fakultas Psikologi / Universitas Indonesia

                    </span>

                </div>


                {{-- TOPBAR KANAN --}}

                <div class="admin-topbar-right">

                    <span class="pbj-topbar-pill">
                    </span>

                    <div class="pbj-notice" id="pbj-notice" data-url="{{ route('pbj.monitoring.data') }}" data-user="{{ auth()->id() }}">
                        <button type="button" class="admin-bell-btn" id="pbj-notice-toggle" aria-label="Notifikasi" aria-expanded="false" aria-controls="pbj-notice-panel">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9"/>
                            <path d="M13.73 21a2 2 0 0 1-3.46 0"/>
                        </svg>
                            <span id="pbj-notice-count" hidden></span>
                        </button>
                        <section id="pbj-notice-panel" aria-label="Daftar notifikasi" hidden>
                            <div class="pbj-notice-head">
                                <strong>Notifikasi</strong>
                                <button type="button" id="pbj-notice-read">Tandai semua dibaca</button>
                            </div>
                            <p id="pbj-notice-status" role="status">Memuat notifikasi…</p>
                            <div id="pbj-notice-list"></div>
                        </section>
                    </div>

                    <div class="admin-profile">

                        <span class="admin-avatar" aria-hidden="true">

                            {{ auth()->user()->initials }}

                        </span>

                        <div class="admin-profile-meta">

                            <strong>
                                {{ auth()->user()->name }}
                            </strong>

                            <span>
                                {{ auth()->user()->role_label }}
                            </span>

                        </div>

                    </div>

                </div>

            </header>


            {{-- KONTEN HALAMAN --}}

            <main class="admin-main">

                @yield('content')

            </main>


            {{-- NOTIFIKASI TOAST --}}

            @include('partials.toast')


            {{-- FOOTER --}}

            <footer class="admin-footer">

                <span>
                    SIMPEL · Fakultas Psikologi Universitas Indonesia
                </span>

                <span>
                    Waktu server: WIB (UTC+7) · Semua tindakan penting dicatat
                </span>

            </footer>

        </div>

    </div>

    <script src="{{ asset('js/simpel.js') }}" defer></script>

    <script>
    (() => {
        const root = document.getElementById('pbj-notice');
        const get = id => document.getElementById('pbj-notice-' + id);
        const toggle = get('toggle'), panel = get('panel'), list = get('list');
        const key = 'simpel.kf23.read.' + root.dataset.user;
        let read = new Set(), notices = [], busy = false, failed = false;
        try { read = new Set(JSON.parse(localStorage.getItem(key) || '[]')); } catch (_) {}
        const labels = {terlambat: 'Terlambat', mendesak: 'Mendesak', perlu_perhatian: 'Perlu perhatian'};
        function render() {
            const count = notices.filter(n => !read.has(n.id)).length;
            get('count').textContent = count;
            get('count').hidden = count === 0;
            toggle.setAttribute('aria-label', `Notifikasi, ${count} belum dibaca`);
            get('status').textContent = failed ? 'Sinkronisasi gagal. Data terakhir tetap ditampilkan.' : notices.length ? `${count} belum dibaca` : 'Belum ada pemberitahuan.';
            list.replaceChildren();
            for (const n of notices) {
                const item = document.createElement('button');
                item.type = 'button';
                item.className = 'pbj-notice-item' + (read.has(n.id) ? '' : ' unread');
                const title = document.createElement('strong');
                title.textContent = n.judul;
                const detail = document.createElement('small');
                detail.textContent = n.paket + (n.waktu ? ' · ' + new Date(n.waktu).toLocaleString('id-ID', {timeZone:'Asia/Jakarta'}) + ' WIB' : n.detail ? ' · ' + n.detail : '');
                item.append(title, detail);
                item.addEventListener('click', () => mark([n.id]));
                list.append(item);
            }
        }
        function mark(ids) {
            ids.forEach(id => read.add(id));
            try { localStorage.setItem(key, JSON.stringify([...read])); } catch (_) {}
            render();
        }
        async function refresh() {
            if (busy) return;
            busy = true;
            try {
                const response = await fetch(root.dataset.url, {headers: {Accept: 'application/json'}, cache: 'no-store'});
                if (!response.ok) throw new Error('HTTP ' + response.status);
                const data = await response.json();
                const deadlines = (data.packages || []).filter(p => Object.hasOwn(labels, p.prioritas)).map(p => ({
                    id: `deadline:${p.id}:${p.batas_waktu}:${p.prioritas}`,
                    judul: labels[p.prioritas] + ' — tenggat pengadaan', paket: p.nama,
                    detail: p.batas_waktu ? new Date(p.batas_waktu).toLocaleString('id-ID', {timeZone:'Asia/Jakarta'}) + ' WIB' : ''
                }));
                notices = [...deadlines, ...(data.activities || [])];
                failed = false;
            } catch (_) { failed = true; }
            finally { busy = false; render(); }
        }
        function open(value) {
            panel.hidden = !value;
            toggle.setAttribute('aria-expanded', String(value));
        }
        toggle.addEventListener('click', () => { open(panel.hidden); if (!panel.hidden) refresh(); });
        get('read').addEventListener('click', () => mark(notices.map(n => n.id)));
        document.addEventListener('click', e => { if (!root.contains(e.target)) open(false); });
        document.addEventListener('keydown', e => { if (e.key === 'Escape' && !panel.hidden) { open(false); toggle.focus(); } });
        window.addEventListener('storage', e => { if (e.key === key) { try { read = new Set(JSON.parse(e.newValue || '[]')); render(); } catch (_) {} } });
        document.addEventListener('visibilitychange', () => { if (!document.hidden) refresh(); });
        refresh();
        setInterval(() => { if (!document.hidden) refresh(); }, 10000);
    })();
    </script>

    @stack('scripts')

</body>
</html>
