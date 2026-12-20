@extends('layouts.vendor')

@section('title', 'Harga penawaran')

@section('content')
    @php
        $package = $selectedParticipation?->package;
        $isSubmitted = $offer?->isSubmitted() ?? false;
        $initialSubtotal = 0;

        foreach ($dkhRows as $row) {
            $oldRaw = old("harga_satuan.{$row['index']}");
            $val = $oldRaw !== null ? (int) preg_replace('/\D+/', '', (string) $oldRaw) : (int) ($row['harga_satuan'] ?? 0);
            $initialSubtotal += (int) round($row['jumlah'] * $val);
        }

        $initialPpn = (int) round($initialSubtotal * ($ppnRate / 100));
        $initialTotal = $initialSubtotal + $initialPpn;
    @endphp

    <div class="admin-breadcrumb">Vendor / Harga penawaran</div>

    <div class="vendor-page-head">
        <div>
            <h1>Harga penawaran</h1>
            <p>Susun rincian harga penawaran (DKH) dan kirim sebelum batas waktu server (WIB).</p>
        </div>

        @if ($selectedParticipation && $package)
            <a href="{{ route('vendor.admin-docs.index', ['paket' => $package->kode]) }}" class="btn btn-outline vendor-secondary-action">
                Lihat Dokumen administrasi
            </a>
        @endif
    </div>

    @if ($participations->isEmpty())
        <section class="vendor-card vendor-empty-card">
            <h2>Belum ada paket pengadaan yang diikuti</h2>
            <p>
                Anda belum terdaftar pada paket pengadaan mana pun. Daftarkan keikutsertaan dan lengkapi dokumen
                administrasi terlebih dahulu untuk mengajukan penawaran harga.
            </p>
            <a href="{{ route('procurement.index') }}" class="btn btn-yellow">
                Jelajahi pengadaan
            </a>
        </section>
    @else
        {{-- Pemilih Paket Pengadaan --}}
        <form method="GET" action="{{ route('vendor.offers.index') }}" class="vendor-pkg-selector-bar">
            <span class="vendor-pkg-selector-label">Paket pengadaan aktif</span>
            <div class="custom-select" data-custom-select>
                <select name="paket" data-auto-submit aria-label="Pilih paket pengadaan">
                    @foreach ($participations as $item)
                        @if ($item->package)
                            <option
                                value="{{ $item->package->kode }}"
                                @selected($selectedParticipation && $selectedParticipation->id === $item->id)
                            >
                                {{ $item->package->kode }} &mdash; {{ $item->package->nama }} ({{ $item->status_label }})
                            </option>
                        @endif
                    @endforeach
                </select>
            </div>
        </form>

        {{-- Banner Status Administrasi & Tenggat --}}
        @if (! $canSubmitOffer)
            <div class="vendor-alert vendor-alert-locked" role="status">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <rect x="3" y="11" width="18" height="11" rx="2" ry="2"/>
                    <path d="M7 11V7a5 5 0 0 1 10 0v4"/>
                </svg>
                <div>
                    <strong>Administrasi harus lulus sebelum mengirim harga penawaran</strong>
                    <p>
                        Status keikutsertaan Anda pada paket {{ $package?->kode }} saat ini adalah
                        <strong>{{ $selectedParticipation->status_label }}</strong>.
                        Lengkapi dan kirim dokumen administrasi terlebih dahulu, lalu tunggu verifikasi Admin PBJ.
                        <a href="{{ route('vendor.admin-docs.index', ['paket' => $package?->kode]) }}" class="vendor-inline-link">
                            Buka Dokumen administrasi &rarr;
                        </a>
                    </p>
                </div>
            </div>
        @elseif ($isDeadlinePassed)
            <div class="vendor-alert vendor-alert-locked" role="status">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <rect x="3" y="11" width="18" height="11" rx="2" ry="2"/>
                    <path d="M7 11V7a5 5 0 0 1 10 0v4"/>
                </svg>
                <div>
                    <strong>Tenggat harga penawaran telah berakhir — terkunci oleh server</strong>
                    <p>
                        Batas waktu pengiriman penawaran harga untuk paket {{ $package?->kode }} telah berakhir
                        @if ($deadline)
                            ({{ $deadline->translatedFormat('j F Y, H:i') }} WIB)
                        @endif
                        sehingga rincian harga bersifat hanya baca.
                    </p>
                </div>
            </div>
        @elseif ($isSubmitted)
            <div class="vendor-alert vendor-alert-success" role="status">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/>
                    <polyline points="22 4 12 14.01 9 11.01"/>
                </svg>
                <div>
                    <strong>Penawaran harga telah dikirim</strong>
                    <p>
                        Tercatat pada {{ $offer->submitted_at->translatedFormat('j F Y, H:i') }} WIB.
                        Anda masih dapat memperbarui penawaran sebelum tenggat waktu server WIB berakhir.
                    </p>
                </div>
            </div>
        @else
            <div class="vendor-legal-notice" role="status">
                <span class="legal-notice-icon" aria-hidden="true">i</span>
                <div>
                    <strong>Administrasi lulus — penawaran harga dibuka</strong>
                    <p>
                        Isi harga satuan seluruh item kebutuhan di bawah ini. PPN {{ $ppnRate }}% dihitung otomatis sesuai pengaturan sistem,
                        dan penawaran Anda bersifat rahasia bagi vendor lain.
                    </p>
                </div>
            </div>
        @endif

        {{-- 3 Kartu Ringkasan --}}
        <section class="vendor-sub-stats-grid" aria-label="Ringkasan penawaran harga">
            <article class="vendor-stat-card">
                <span class="vendor-stat-accent" aria-hidden="true"></span>
                <p>Batas penawaran WIB</p>
                <strong class="vendor-stat-date-val">
                    {{ $deadline ? $deadline->translatedFormat('j M Y') : 'Belum diatur' }}
                </strong>
                <small>
                    @if ($deadline)
                        Pukul {{ $deadline->format('H:i') }} WIB · {{ $isDeadlinePassed ? 'Terkunci' : 'Masih dibuka' }}
                    @else
                        Ikuti jadwal pada detail paket
                    @endif
                </small>
            </article>

            <article class="vendor-stat-card">
                <span class="vendor-stat-accent" aria-hidden="true"></span>
                <p>Status penawaran</p>
                <strong class="vendor-stat-date-val">
                    {{ $offer ? $offer->status_label : $selectedParticipation->offer_status }}
                </strong>
                <small>Administrasi: {{ $selectedParticipation->administration_status }}</small>
            </article>

            <article class="vendor-stat-card">
                <span class="vendor-stat-accent" aria-hidden="true"></span>
                <p>Total penawaran</p>
                <strong class="vendor-stat-money-val" data-summary-total-top>
                    Rp{{ number_format($initialTotal, 0, ',', '.') }}
                </strong>
                <small>Termasuk PPN {{ $ppnRate }}%</small>
            </article>
        </section>

        <form
            method="POST"
            action="{{ route('vendor.offers.save', $selectedParticipation) }}"
            enctype="multipart/form-data"
            data-offer-form
            data-ppn-rate="{{ $ppnRate }}"
            novalidate
        >
            @csrf

            {{-- Tabel Rincian DKH --}}
            <section class="vendor-card vendor-legal-list-card">
                <div class="vendor-card-heading">
                    <div>
                        <h2>Rincian penawaran harga (DKH) &middot; {{ $package?->kode }}</h2>
                        <p>Masukkan harga satuan sebelum PPN dalam Rupiah (Rp) untuk setiap item kebutuhan.</p>
                    </div>

                    @if ($offer)
                        <a href="{{ route('vendor.offers.download', $selectedParticipation) }}" class="vendor-small-link">
                            Unduh penawaran
                        </a>
                    @endif
                </div>

                @if ($errors->any())
                    <div class="vendor-inline-error" role="alert">
                        {{ $errors->first() }}
                    </div>
                @endif

                <div class="vendor-table-wrap">
                    <table class="vendor-table offer-dkh-table">
                        <thead>
                            <tr>
                                <th>No.</th>
                                <th>Uraian kebutuhan &amp; spesifikasi</th>
                                <th>Volume</th>
                                <th>Harga satuan (Rp)</th>
                                <th>Total harga (Rp)</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($dkhRows as $row)
                                @php
                                    $idx = $row['index'];
                                    $oldVal = old("harga_satuan.{$idx}");
                                    $unitInt = $oldVal !== null
                                        ? (int) preg_replace('/\D+/', '', (string) $oldVal)
                                        : ($row['harga_satuan'] !== null ? (int) $row['harga_satuan'] : null);
                                    $displayInput = $unitInt !== null && $unitInt > 0
                                        ? number_format($unitInt, 0, ',', '.')
                                        : '';
                                    $lineTotal = $unitInt !== null ? (int) round($row['jumlah'] * $unitInt) : 0;
                                @endphp
                                <tr data-dkh-row data-qty="{{ $row['jumlah'] }}">
                                    <td data-label="No.">{{ $idx + 1 }}</td>
                                    <td data-label="Uraian kebutuhan">
                                        <strong>{{ $row['nama'] }}</strong>
                                        <span>{{ $row['spesifikasi'] }}</span>
                                    </td>
                                    <td data-label="Volume">
                                        <strong>{{ $row['volume_label'] }}</strong>
                                    </td>
                                    <td data-label="Harga satuan (Rp)">
                                        <div class="offer-price-input-wrap">
                                            <span class="offer-currency-prefix" aria-hidden="true">Rp</span>
                                            <input
                                                type="text"
                                                name="harga_satuan[{{ $idx }}]"
                                                value="{{ $displayInput }}"
                                                inputmode="numeric"
                                                placeholder="0"
                                                aria-label="Harga satuan {{ $row['nama'] }}"
                                                data-unit-price
                                                @disabled(! $isEditable)
                                                @class([
                                                    'admin-input offer-price-input',
                                                    'is-invalid' => $errors->has("harga_satuan.{$idx}"),
                                                    'admin-input-readonly' => ! $isEditable,
                                                ])
                                            >
                                        </div>
                                        @error("harga_satuan.{$idx}")
                                            <p class="admin-field-error">{{ $message }}</p>
                                        @enderror
                                    </td>
                                    <td data-label="Total harga (Rp)" class="offer-line-total-cell">
                                        <strong data-line-total>
                                            Rp{{ number_format($lineTotal, 0, ',', '.') }}
                                        </strong>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="5" class="vendor-empty-state">
                                        Rincian kebutuhan paket belum tersedia.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </section>

            {{-- Grid Bawah: Dokumen & Catatan (Kiri) + Ringkasan & Kirim (Kanan) --}}
            <div class="vendor-legal-bottom-grid">
                <section class="vendor-card">
                    <div class="vendor-card-heading">
                        <div>
                            <h2>Dokumen &amp; catatan penawaran</h2>
                            <p>Lampirkan surat penawaran harga resmi jika diperlukan (opsional, {{ $allowedFormatsLabel }}, maks. {{ $maxFileSizeMb }} MB).</p>
                        </div>
                    </div>

                    <div class="admin-form-field">
                        <span class="admin-form-label">Dokumen penawaran harga</span>
                        @if ($isEditable)
                            <div
                                class="legal-dropzone @error('file') is-invalid @enderror"
                                data-dropzone
                                tabindex="0"
                                role="button"
                                aria-label="Pilih atau seret dokumen penawaran harga"
                            >
                                <input
                                    id="offer-file-input"
                                    type="file"
                                    name="file"
                                    accept="{{ $allowedAcceptAttr }}"
                                    class="sr-only"
                                    data-dropzone-input
                                >
                                <div class="legal-dropzone-title">
                                    <span aria-hidden="true">&uarr;</span> Pilih atau seret berkas penawaran
                                </div>
                                <p class="legal-dropzone-file" data-dropzone-filename>
                                    @if ($offer?->file_name)
                                        {{ $offer->file_name }}
                                        @if ($offer->file_size)
                                            &middot; {{ $offer->formatted_size }}
                                        @endif
                                    @else
                                        Format: {{ $allowedFormatsLabel }} &middot; Maksimal {{ $maxFileSizeMb }} MB
                                    @endif
                                </p>
                                <span
                                    class="legal-dropzone-pill {{ $offer?->file_name ? 'is-saved' : 'is-ready' }}"
                                    data-dropzone-status
                                    @if (! $offer?->file_name) hidden @endif
                                >
                                    {{ $offer?->file_name ? 'Berkas tersimpan' : 'Siap disimpan' }}
                                </span>
                            </div>
                            @error('file')
                                <p class="admin-field-error">{{ $message }}</p>
                            @enderror
                        @else
                            <div class="offer-readonly-file">
                                <span>{{ $offer?->file_name ?: 'Tidak ada lampiran dokumen penawaran' }}</span>
                                @if ($offer)
                                    <a href="{{ route('vendor.offers.download', $selectedParticipation) }}" class="legal-action-link">
                                        Unduh
                                    </a>
                                @endif
                            </div>
                        @endif
                    </div>

                    <div class="admin-form-field" style="margin-bottom: 0;">
                        <span class="admin-form-label">Catatan penawaran (garansi, jadwal kirim, masa berlaku harga)</span>
                        <textarea
                            name="catatan"
                            rows="3"
                            aria-label="Catatan penawaran"
                            placeholder="Contoh: Harga termasuk pengiriman, instalasi, dan garansi resmi pabrikan..."
                            @disabled(! $isEditable)
                            @class(['admin-textarea', 'admin-input-readonly' => ! $isEditable])
                        >{{ old('catatan', $offer?->catatan) }}</textarea>
                        @error('catatan')
                            <p class="admin-field-error">{{ $message }}</p>
                        @enderror
                    </div>
                </section>

                <section class="vendor-card offer-summary-card">
                    <div class="vendor-card-heading">
                        <div>
                            <h2>Ringkasan penawaran</h2>
                            <p>Perhitungan otomatis berdasarkan rincian harga satuan DKH.</p>
                        </div>
                    </div>

                    <div class="offer-summary-rows">
                        <div class="offer-summary-row">
                            <span>Subtotal sebelum PPN</span>
                            <strong data-summary-subtotal>Rp{{ number_format($initialSubtotal, 0, ',', '.') }}</strong>
                        </div>
                        <div class="offer-summary-row">
                            <span>PPN ({{ $ppnRate }}%)</span>
                            <strong data-summary-ppn>Rp{{ number_format($initialPpn, 0, ',', '.') }}</strong>
                        </div>
                        <div class="offer-summary-row is-grand-total">
                            <span>Total penawaran</span>
                            <strong data-summary-total>Rp{{ number_format($initialTotal, 0, ',', '.') }}</strong>
                        </div>
                    </div>

                    <p class="vendor-account-footnote">
                        Harga penawaran Anda bersifat rahasia dan tidak dapat dilihat oleh vendor lain.
                        Seluruh nilai dihitung ulang oleh server dan terkunci otomatis setelah tenggat WIB.
                    </p>

                    @if ($isEditable)
                        <div class="offer-submit-actions">
                            <button type="submit" name="action" value="draft" class="btn btn-outline">
                                Simpan draf
                            </button>
                            <button type="submit" name="action" value="submit" class="btn btn-yellow">
                                {{ $isSubmitted ? 'Perbarui & kirim penawaran' : 'Kirim penawaran harga' }}
                            </button>
                        </div>
                    @elseif ($offer)
                        <div class="offer-submit-actions">
                            <a href="{{ route('vendor.offers.download', $selectedParticipation) }}" class="btn btn-outline">
                                Unduh ringkasan penawaran
                            </a>
                        </div>
                    @endif
                </section>
            </div>
        </form>
    @endif
@endsection

@push('scripts')
    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const form = document.querySelector('[data-offer-form]');
            const formatRp = (num) => `Rp${Math.round(num || 0).toLocaleString('id-ID')}`;
            const formatThousands = (digits) => digits ? parseInt(digits, 10).toLocaleString('id-ID') : '';

            if (form) {
                const ppnRate = parseFloat(form.dataset.ppnRate || '11') || 0;
                const rows = Array.from(form.querySelectorAll('[data-dkh-row]'));
                const subtotalEl = form.querySelector('[data-summary-subtotal]');
                const ppnEl = form.querySelector('[data-summary-ppn]');
                const totalEl = form.querySelector('[data-summary-total]');
                const topTotalEl = document.querySelector('[data-summary-total-top]');

                const recalc = () => {
                    let subtotal = 0;
                    rows.forEach((row) => {
                        const qty = parseFloat(row.dataset.qty || '1') || 0;
                        const input = row.querySelector('[data-unit-price]');
                        const lineEl = row.querySelector('[data-line-total]');
                        const digits = (input?.value || '').replace(/\D+/g, '');
                        const unit = digits ? parseInt(digits, 10) : 0;
                        const lineTotal = Math.round(qty * unit);
                        subtotal += lineTotal;
                        if (lineEl) lineEl.textContent = formatRp(lineTotal);
                    });

                    const ppn = Math.round(subtotal * (ppnRate / 100));
                    const grand = subtotal + ppn;

                    if (subtotalEl) subtotalEl.textContent = formatRp(subtotal);
                    if (ppnEl) ppnEl.textContent = formatRp(ppn);
                    if (totalEl) totalEl.textContent = formatRp(grand);
                    if (topTotalEl) topTotalEl.textContent = formatRp(grand);
                };

                rows.forEach((row) => {
                    const input = row.querySelector('[data-unit-price]');
                    if (!input) return;
                    input.addEventListener('input', () => {
                        const digits = input.value.replace(/\D+/g, '');
                        input.value = formatThousands(digits);
                        recalc();
                    });
                });

                recalc();
            }

            // Dropzone interaksi untuk berkas penawaran
            const formatBytes = (bytes) => {
                if (!bytes || bytes <= 0) return '0 KB';
                if (bytes >= 1048576) return `${(bytes / 1048576).toFixed(1).replace('.', ',')} MB`;
                return `${Math.max(1, Math.round(bytes / 1024))} KB`;
            };

            document.querySelectorAll('[data-dropzone]').forEach((zone) => {
                const input = zone.querySelector('[data-dropzone-input]');
                const text = zone.querySelector('[data-dropzone-filename]');
                const pill = zone.querySelector('[data-dropzone-status]');
                if (!input) return;

                const showFile = (file) => {
                    if (!file) return;
                    if (text) text.textContent = `${file.name} · ${formatBytes(file.size)}`;
                    if (pill) {
                        pill.hidden = false;
                        pill.textContent = 'Berkas siap disimpan';
                        pill.classList.remove('is-saved');
                        pill.classList.add('is-ready');
                    }
                };

                zone.addEventListener('click', () => input.click());
                zone.addEventListener('keydown', (e) => {
                    if (e.key === 'Enter' || e.key === ' ') {
                        e.preventDefault();
                        input.click();
                    }
                });
                input.addEventListener('change', () => {
                    if (input.files && input.files[0]) showFile(input.files[0]);
                });
                ['dragenter', 'dragover'].forEach((evt) => {
                    zone.addEventListener(evt, (e) => {
                        e.preventDefault();
                        zone.classList.add('is-dragover');
                    });
                });
                ['dragleave', 'drop'].forEach((evt) => {
                    zone.addEventListener(evt, (e) => {
                        e.preventDefault();
                        zone.classList.remove('is-dragover');
                    });
                });
                zone.addEventListener('drop', (e) => {
                    const files = e.dataTransfer?.files;
                    if (!files || !files.length) return;
                    try {
                        const dt = new DataTransfer();
                        dt.items.add(files[0]);
                        input.files = dt.files;
                    } catch (err) {}
                    showFile(files[0]);
                });
            });
        });
    </script>
@endpush
