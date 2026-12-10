@extends('layouts.app')

@section('title', 'Pengumuman pengadaan')

@section('content')
    <section class="page-header">
        <div class="hero-eyebrow">Portal Pengadaan · Fakultas Psikologi UI</div>
        <h1>Pengumuman pengadaan</h1>
        <p>Informasi resmi terkait perubahan jadwal, pembukaan pendaftaran vendor, dan ketentuan pengadaan.</p>
    </section>

    <div class="announcement-list">
        @forelse ($announcements as $item)
            <article class="card announcement-item">
                @if ($item->published_at)
                    <span class="announcement-date">
                        {{ $item->published_at->translatedFormat('j F Y · H.i') }} WIB
                    </span>
                @endif
                <h3>{{ $item->judul }}</h3>
                <p class="card-body-text">{{ $item->isi }}</p>
            </article>
        @empty
            <div class="card">
                <p class="muted-sm">Belum ada pengumuman yang dipublikasikan.</p>
            </div>
        @endforelse
    </div>

    @if ($announcements->hasPages())
        <div class="table-foot">
            <span class="muted-sm">
                Menampilkan {{ $announcements->count() }} dari {{ $announcements->total() }} pengumuman
            </span>

            <nav class="pager" aria-label="Navigasi halaman pengumuman">
                @if ($announcements->onFirstPage())
                    <span class="disabled" aria-disabled="true">&larr; Sebelumnya</span>
                @else
                    <a href="{{ $announcements->previousPageUrl() }}" rel="prev">&larr; Sebelumnya</a>
                @endif

                @foreach (range(1, $announcements->lastPage()) as $page)
                    @if ($page === $announcements->currentPage())
                        <span class="current" aria-current="page">{{ $page }}</span>
                    @else
                        <a href="{{ $announcements->url($page) }}">{{ $page }}</a>
                    @endif
                @endforeach

                @if ($announcements->hasMorePages())
                    <a href="{{ $announcements->nextPageUrl() }}" rel="next">Berikutnya &rarr;</a>
                @else
                    <span class="disabled" aria-disabled="true">Berikutnya &rarr;</span>
                @endif
            </nav>
        </div>
    @endif
@endsection
