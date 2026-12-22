@extends('layouts.vendor')

@section('title', 'Pengadaan saya')

@section('content')
    @php
        $companyName = $vendor?->nama_perusahaan ?? auth()->user()->name;
        $verified = $vendor?->status_verifikasi === \App\Models\Vendor::STATUS_TERVERIFIKASI;
        $incompleteItems = $companyChecklist->filter(fn (bool $complete): bool => ! $complete);
        $currentYear = now('Asia/Jakarta')->year;
        $hasPendingWork = $pendingActions->isNotEmpty() || $incompleteItems->isNotEmpty();
    @endphp

    <div class="admin-breadcrumb">Vendor / Pengadaan saya</div>

    <div class="vendor-page-head">
        <div>
            <h1>Pengadaan saya</h1>
            <p>Selamat datang, {{ $companyName }}. Pantau keikutsertaan dan tindakan Anda.</p>
        </div>

        <a href="{{ route('procurement.index') }}" class="btn btn-yellow vendor-primary-action">
            Jelajahi pengadaan
        </a>
    </div>

    {{-- Banner Status Verifikasi Vendor --}}
    <div @class(['vendor-alert', 'vendor-alert-success' => $verified]) role="status">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
            @if ($verified)
                <path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/>
                <polyline points="22 4 12 14.01 9 11.01"/>
            @else
                <circle cx="12" cy="12" r="9"/>
                <path d="M12 11v5M12 8h.01"/>
            @endif
        </svg>

        <div>
            @if ($verified)
                <strong>Akun vendor telah terverifikasi</strong>
                <p>Perhatikan jadwal dan persyaratan setiap paket pengadaan yang sedang Anda ikuti.</p>
            @else
                <strong>Lengkapi data perusahaan Anda</strong>
                <p>Periksa kelengkapan profil dan dokumen legalitas perusahaan sebelum mengikuti pengadaan.</p>
            @endif
        </div>
    </div>

    {{-- 4 Kartu Statistik Vendor --}}
    <section class="vendor-stats-grid" aria-label="Ringkasan aktivitas vendor">
        <article class="vendor-stat-card">
            <span class="vendor-stat-accent" aria-hidden="true"></span>
            <p>Pengadaan aktif</p>
            <strong>{{ str_pad((string) $activeParticipationCount, 2, '0', STR_PAD_LEFT) }}</strong>
            <small>Pengadaan yang sedang diikuti</small>
        </article>

        <article class="vendor-stat-card">
            <span class="vendor-stat-accent" aria-hidden="true"></span>
            <p>Dokumen legalitas</p>
            <strong>{{ str_pad((string) $legalDocCount, 2, '0', STR_PAD_LEFT) }}</strong>
            <small>
                @if ($verifiedLegalCount > 0)
                    {{ $verifiedLegalCount }} dari {{ $legalDocCount }} dokumen terverifikasi
                @elseif ($legalDocCount > 0)
                    {{ $legalDocCount }} dokumen tersimpan di profil
                @else
                    Belum ada dokumen legalitas tersimpan
                @endif
            </small>
        </article>

        <article class="vendor-stat-card">
            <span class="vendor-stat-accent" aria-hidden="true"></span>
            <p>Pengadaan selesai</p>
            <strong>{{ str_pad((string) $completedProcurements, 2, '0', STR_PAD_LEFT) }}</strong>
            <small>Tahun berjalan · {{ $currentYear }}</small>
        </article>

        <article class="vendor-stat-card">
            <span class="vendor-stat-accent" aria-hidden="true"></span>
            <p>Notifikasi belum dibaca</p>
            <strong>{{ str_pad((string) $unreadNotificationCount, 2, '0', STR_PAD_LEFT) }}</strong>
            <small>Notifikasi dalam aplikasi</small>
        </article>
    </section>

    {{-- Tabel Keikutsertaan Aktif --}}
    <section class="vendor-card vendor-participation-card" id="active-participations">
        <div class="vendor-card-heading">
            <div>
                <h2>Keikutsertaan aktif</h2>
                <p>Hanya data dan harga perusahaan Anda yang dapat diakses.</p>
            </div>

            @if ($activeParticipationCount > 3 || $showAll)
                <a
                    href="{{ $showAll
                        ? route('vendor.dashboard').'#active-participations'
                        : route('vendor.dashboard', ['view' => 'participations']).'#active-participations' }}"
                    class="vendor-small-link"
                >
                    {{ $showAll ? 'Tampilkan ringkas' : 'Lihat semua' }}
                </a>
            @endif
        </div>

        <div class="vendor-table-wrap">
            <table class="vendor-table">
                <thead>
                    <tr>
                        <th>Paket</th>
                        <th>Tahap &amp; status</th>
                        <th>Batas waktu WIB</th>
                        <th>Tindakan</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($activeParticipations as $participation)
                        @php
                            $package = $participation->package;
                            $deadline = $package?->current_stage_deadline ?? $package?->batas_administrasi;
                        @endphp
                        @if ($package)
                            <tr>
                                <td data-label="Paket">
                                    <strong>{{ $package->nama }}</strong>
                                    <span>{{ $package->kode }}</span>
                                </td>

                                <td data-label="Tahap & status" class="vendor-stage-cell">
                                    <div class="vendor-stage-status">
                                        <strong class="vendor-stage-name">{{ $package->current_stage_label }}</strong>
                                        <span @class([
                                            'vendor-status-pill',
                                            'vendor-status-green' => in_array($participation->status, ['lulus_administrasi', 'selesai'], true),
                                            'vendor-status-yellow' => $participation->status === 'dokumen_belum_lengkap',
                                            'vendor-status-red' => in_array($participation->status, ['tidak_lulus_administrasi', 'dibatalkan'], true),
                                            'vendor-status-blue' => in_array($participation->status, ['terdaftar', 'sedang_diperiksa', 'penawaran', 'negosiasi'], true),
                                        ])>
                                            {{ $participation->status_label }}
                                        </span>
                                    </div>
                                </td>

                                <td data-label="Batas waktu WIB">
                                    @if ($deadline)
                                        <strong>{{ $deadline->translatedFormat('j F Y') }}</strong>
                                        <span>{{ $deadline->format('H.i') }} WIB</span>
                                    @else
                                        <span>Belum ditentukan</span>
                                    @endif
                                </td>

                                <td data-label="Tindakan">
                                    @if (in_array($participation->status, ['terdaftar', 'dokumen_belum_lengkap'], true) && ! $participation->isAdminDeadlinePassed())
                                        <a
                                            href="{{ route('vendor.admin-docs.index', ['paket' => $package->kode]) }}"
                                            class="vendor-row-action"
                                        >
                                            Unggah berkas
                                        </a>
                                    @elseif ($participation->status === 'lulus_administrasi' && ! $participation->is_offer_submitted && ! $participation->isOfferDeadlinePassed())
                                        <a
                                            href="{{ route('vendor.offers.index', ['paket' => $package->kode]) }}"
                                            class="vendor-row-action"
                                        >
                                            Kirim harga
                                        </a>
                                    @elseif ($participation->status === 'negosiasi')
                                        <a
                                            href="{{ route('vendor.negotiations.index', ['paket' => $package->kode]) }}"
                                            class="vendor-row-action"
                                        >
                                            Lihat negosiasi
                                        </a>
                                    @else
                                        <a
                                            href="{{ route('procurement.show', ['package' => $package->kode]) }}"
                                            class="vendor-row-action"
                                        >
                                            Lihat detail
                                        </a>
                                    @endif
                                </td>
                            </tr>
                        @endif
                    @empty
                        <tr>
                            <td colspan="4" class="vendor-empty-state">
                                Anda belum mengikuti paket pengadaan aktif.
                                <a href="{{ route('procurement.index') }}" class="vendor-inline-link">Jelajahi katalog pengadaan &rarr;</a>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>

    {{-- Grid Bawah: Perlu Diselesaikan + Informasi Penting (Kiri) & Kotak Masuk (Kanan) --}}
    <div class="vendor-bottom-grid">
        <div class="vendor-bottom-left">
            <section class="vendor-card vendor-checklist-card" id="company-checklist">
                <div class="vendor-card-heading">
                    <div>
                        <h2>Perlu diselesaikan</h2>
                    </div>
                </div>

                @if ($pendingActions->isNotEmpty())
                    <p class="vendor-task-title">
                        {{ $pendingActions->count() }} paket memerlukan kelengkapan dokumen
                    </p>
                    <p class="vendor-task-description">
                        Segera lengkapi dokumen persyaratan sebelum batas waktu server berakhir.
                    </p>

                    <ul class="vendor-pending-list">
                        @foreach ($pendingActions as $pending)
                            @if ($pending->package)
                                <li>
                                    <div class="vendor-pending-meta">
                                        <strong>{{ $pending->package->nama }}</strong>
                                        <span>
                                            {{ $pending->package->kode }}
                                            @if ($pending->package->batas_administrasi)
                                                · Batas {{ $pending->package->batas_administrasi->translatedFormat('j M Y, H.i') }} WIB
                                            @endif
                                        </span>
                                    </div>
                                    <a
                                        href="{{ route('vendor.admin-docs.index', ['paket' => $pending->package->kode]) }}"
                                        class="vendor-small-link"
                                    >
                                        Lengkapi berkas
                                    </a>
                                </li>
                            @endif
                        @endforeach
                    </ul>
                @endif

                @if ($incompleteItems->isNotEmpty())
                    <p class="vendor-task-title">
                        {{ $incompleteItems->count() }} kelengkapan perusahaan tersisa
                    </p>
                    <p class="vendor-task-description">
                        Lengkapi informasi perusahaan berikut agar profil siap mengikuti pengadaan.
                    </p>

                    <ul class="vendor-checklist">
                        @foreach ($incompleteItems as $label => $complete)
                            <li>
                                <span class="vendor-check-icon" aria-hidden="true"><span></span></span>
                                <span>{{ $label }}</span>
                                <strong>Belum lengkap</strong>
                            </li>
                        @endforeach
                    </ul>

                    <a href="{{ route('vendor.company.edit') }}" class="vendor-outline-action">
                        Lengkapi data perusahaan
                    </a>
                @elseif (! $hasPendingWork)
                    <p class="vendor-task-title">Data dasar perusahaan telah lengkap</p>
                    <p class="vendor-task-description">
                        Seluruh kelengkapan profil perusahaan dan dokumen paket aktif Anda telah terpenuhi.
                        Pastikan informasi legalitas selalu diperbarui.
                    </p>
                @endif

                @if ($vendor?->updated_at)
                    <p class="vendor-updated-note">
                        Profil terakhir diperbarui {{ $vendor->updated_at->translatedFormat('j F Y · H.i') }} WIB.
                    </p>
                @endif
            </section>

            <div class="vendor-info-note">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                    <circle cx="12" cy="12" r="9"/>
                    <path d="M12 11v5M12 8h.01"/>
                </svg>
                <div>
                    <strong>Periksa informasi sebelum mengirim</strong>
                    <p>
                        Pastikan dokumen dan penawaran telah sesuai dengan persyaratan.
                        Simpan bukti pengiriman Anda.
                    </p>
                </div>
            </div>
        </div>

        <section class="vendor-card vendor-inbox-card" id="vendor-inbox">
            <div class="vendor-card-heading">
                <div>
                    <h2>Kotak masuk</h2>
                </div>

                <div class="vendor-inbox-head-actions">
                    @if ($unreadNotificationCount > 0)
                        <form method="POST" action="{{ route('vendor.notifications.read-all') }}">
                            @csrf
                            <button type="submit" class="vendor-text-action">Tandai semua dibaca</button>
                        </form>
                    @endif

                    @if ($totalNotificationCount > 3 || $showAllNotifications)
                        <a
                            href="{{ $showAllNotifications
                                ? route('vendor.dashboard').'#vendor-inbox'
                                : route('vendor.dashboard', ['view' => 'notifications']).'#vendor-inbox' }}"
                            class="vendor-small-link"
                        >
                            {{ $showAllNotifications ? 'Ringkas' : 'Lihat semua' }}
                        </a>
                    @endif
                </div>
            </div>

            <div class="vendor-inbox-list">
                @forelse ($vendorNotifications as $notification)
                    @php
                        $notifType = in_array($notification->type, ['success', 'warning', 'info', 'error'], true)
                            ? $notification->type
                            : 'info';
                    @endphp
                    <div @class(['vendor-inbox-item', 'is-unread' => $notification->isUnread()])>
                        <span class="vendor-inbox-icon is-{{ $notifType }}" aria-hidden="true">
                            @if ($notifType === 'success')
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round">
                                    <polyline points="20 6 9 17 4 12"/>
                                </svg>
                            @elseif ($notifType === 'warning')
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                    <path d="M10.29 3.86 1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0Z"/>
                                    <line x1="12" y1="9" x2="12" y2="13"/>
                                    <line x1="12" y1="17" x2="12.01" y2="17"/>
                                </svg>
                            @elseif ($notifType === 'error')
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                    <circle cx="12" cy="12" r="9"/>
                                    <line x1="15" y1="9" x2="9" y2="15"/>
                                    <line x1="9" y1="9" x2="15" y2="15"/>
                                </svg>
                            @else
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                    <circle cx="12" cy="12" r="9"/>
                                    <line x1="12" y1="11" x2="12" y2="16"/>
                                    <line x1="12" y1="8" x2="12.01" y2="8"/>
                                </svg>
                            @endif
                        </span>

                        <div class="vendor-inbox-content">
                            <strong class="vendor-inbox-title">{{ $notification->title }}</strong>
                            @if ($notification->message)
                                <p class="vendor-inbox-body">{{ $notification->message }}</p>
                            @endif
                            <p class="vendor-inbox-meta">
                                @if ($notification->package)
                                    {{ $notification->package->nama }} ·
                                @endif
                                {{ $notification->created_at->translatedFormat('j F Y, H.i') }} WIB
                            </p>
                            <div class="vendor-inbox-labels">
                                <span class="vendor-inbox-label is-app">Dalam aplikasi</span>
                                @if ($notification->isUnread())
                                    <form method="POST" action="{{ route('vendor.notifications.read', $notification) }}">
                                        @csrf
                                        <button type="submit" class="vendor-mark-read-btn">Tandai dibaca</button>
                                    </form>
                                @endif
                            </div>
                        </div>

                        @if ($notification->isUnread())
                            <span class="vendor-inbox-unread" title="Belum dibaca"></span>
                        @endif
                    </div>
                @empty
                    <div class="vendor-inbox-empty">
                        <p>Belum ada notifikasi untuk akun Anda.</p>
                    </div>
                @endforelse
            </div>
        </section>
    </div>
@endsection
