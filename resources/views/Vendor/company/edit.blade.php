@extends('layouts.vendor')

@section('title', 'Data perusahaan')

@section('content')
    @php
        $selectedTags = old('kategori_usaha_tags');
        if (! is_array($selectedTags)) {
            $selectedTags = $vendor->effective_categories;
        }
        $selectedTags = array_values(array_unique(array_filter(array_map(
            static fn (mixed $item): string => trim((string) $item),
            $selectedTags
        ))));

        $selectedProvince = old('provinsi', $vendor->provinsi ?? '');
        $selectedCity = old('kota_kabupaten', $vendor->kota_kabupaten ?? '');

        $citiesForSelectedProvince = $selectedProvince !== '' && isset($provinceCitiesMap[$selectedProvince])
            ? $provinceCitiesMap[$selectedProvince]
            : [];

        if ($selectedCity !== '' && ! in_array($selectedCity, $citiesForSelectedProvince, true)) {
            array_unshift($citiesForSelectedProvince, $selectedCity);
        }

        $isProfileComplete = $completionPercent === 100;
    @endphp

    <div class="admin-breadcrumb">Vendor / Data perusahaan</div>

    <div class="vendor-page-head">
        <div>
            <h1>Data perusahaan</h1>
            <p>Kelola identitas dan kontak resmi perusahaan untuk seluruh keikutsertaan.</p>
        </div>
    </div>

    <div class="vendor-company-grid">
        <form
            method="POST"
            action="{{ route('vendor.company.update') }}"
            class="vendor-company-form"
            novalidate
        >
            @csrf
            @method('PUT')

            {{-- Kartu 1: Identitas perusahaan --}}
            <section class="vendor-card">
                <div class="vendor-card-heading">
                    <div>
                        <h2>Identitas perusahaan</h2>
                        <p>Perubahan penting akan dicatat dalam log.</p>
                    </div>
                </div>

                <div class="admin-form-field">
                    <label for="company-name" class="admin-form-label">
                        Nama perusahaan <span class="req">*</span>
                    </label>
                    <input
                        id="company-name"
                        type="text"
                        name="nama_perusahaan"
                        value="{{ old('nama_perusahaan', $vendor->nama_perusahaan) }}"
                        class="admin-input @error('nama_perusahaan') is-invalid @enderror"
                        placeholder="Contoh: PT Cakra Teknologi Nusantara"
                        required
                    >
                    @error('nama_perusahaan')
                        <p class="admin-field-error">{{ $message }}</p>
                    @enderror
                </div>

                <div class="vendor-company-row-2">
                    <div class="admin-form-field">
                        <label for="company-type" class="admin-form-label">
                            Bentuk badan usaha <span class="req">*</span>
                        </label>
                        <div class="custom-select @error('bentuk_badan_usaha') is-invalid @enderror" data-custom-select>
                            <select
                                id="company-type"
                                name="bentuk_badan_usaha"
                                aria-label="Bentuk badan usaha"
                                required
                            >
                                <option value="">Pilih bentuk badan usaha</option>
                                @foreach ($businessTypes as $type)
                                    <option value="{{ $type }}" @selected(old('bentuk_badan_usaha', $vendor->bentuk_badan_usaha) === $type)>
                                        {{ $type }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        @error('bentuk_badan_usaha')
                            <p class="admin-field-error">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="admin-form-field">
                        <label for="company-year" class="admin-form-label">
                            Tahun berdiri <span class="req">*</span>
                        </label>
                        <input
                            id="company-year"
                            type="text"
                            name="tahun_berdiri"
                            value="{{ old('tahun_berdiri', $vendor->tahun_berdiri) }}"
                            class="admin-input @error('tahun_berdiri') is-invalid @enderror"
                            inputmode="numeric"
                            maxlength="4"
                            placeholder="Contoh: 2018"
                            required
                        >
                        @error('tahun_berdiri')
                            <p class="admin-field-error">{{ $message }}</p>
                        @enderror
                    </div>
                </div>

                <div class="vendor-company-row-2">
                    <div class="admin-form-field">
                        <label for="company-nib" class="admin-form-label">
                            NIB <span class="req">*</span>
                        </label>
                        <input
                            id="company-nib"
                            type="text"
                            name="nib"
                            value="{{ old('nib', $vendor->nib) }}"
                            class="admin-input @error('nib') is-invalid @enderror"
                            maxlength="40"
                            placeholder="Contoh: NIB-2026-00140"
                            required
                        >
                        @error('nib')
                            <p class="admin-field-error">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="admin-form-field">
                        <label for="company-npwp" class="admin-form-label">
                            NPWP <span class="req">*</span>
                        </label>
                        <input
                            id="company-npwp"
                            type="text"
                            name="npwp"
                            value="{{ old('npwp', $vendor->npwp) }}"
                            class="admin-input @error('npwp') is-invalid @enderror"
                            maxlength="40"
                            placeholder="Contoh: 01.234.567.8-901.000"
                            required
                        >
                        @error('npwp')
                            <p class="admin-field-error">{{ $message }}</p>
                        @enderror
                    </div>
                </div>

                <div class="admin-form-field" data-category-picker>
                    <label class="admin-form-label">
                        Kategori usaha <span class="req">*</span>
                    </label>

                    <div class="company-tags-box @error('kategori_usaha_tags') is-invalid @enderror">
                        <div class="company-tags-active" data-tags-active>
                            @foreach ($selectedTags as $tag)
                                <span class="company-tag-chip" data-tag-value="{{ $tag }}">
                                    <span>{{ $tag }}</span>
                                    <button type="button" data-tag-remove aria-label="Hapus kategori {{ $tag }}">&times;</button>
                                    <input type="hidden" name="kategori_usaha_tags[]" value="{{ $tag }}">
                                </span>
                            @endforeach
                        </div>

                        <div class="company-tags-pool" data-tags-pool>
                            @foreach ($availableCategories as $cat)
                                <button
                                    type="button"
                                    class="company-tag-add-btn"
                                    data-tag-add="{{ $cat }}"
                                    @if (in_array($cat, $selectedTags, true)) hidden @endif
                                >
                                    + {{ $cat }}
                                </button>
                            @endforeach
                        </div>
                    </div>

                    <p class="vendor-field-hint">
                        Pilih satu atau lebih kategori yang sesuai dengan bidang usaha.
                    </p>
                    @error('kategori_usaha_tags')
                        <p class="admin-field-error">{{ $message }}</p>
                    @enderror
                    @error('kategori_usaha_tags.*')
                        <p class="admin-field-error">{{ $message }}</p>
                    @enderror
                </div>
            </section>

            {{-- Kartu 2: Alamat & kontak --}}
            <section class="vendor-card">
                <div class="vendor-card-heading">
                    <div>
                        <h2>Alamat &amp; kontak</h2>
                    </div>
                </div>

                <div class="admin-form-field">
                    <label for="company-address" class="admin-form-label">
                        Alamat perusahaan <span class="req">*</span>
                    </label>
                    <textarea
                        id="company-address"
                        name="alamat"
                        rows="3"
                        class="admin-textarea @error('alamat') is-invalid @enderror"
                        placeholder="Masukkan alamat lengkap kantor atau tempat usaha..."
                        required
                    >{{ old('alamat', $vendor->alamat) }}</textarea>
                    @error('alamat')
                        <p class="admin-field-error">{{ $message }}</p>
                    @enderror
                </div>

                <div class="vendor-company-row-3">
                    <div class="admin-form-field">
                        <label for="company-city" class="admin-form-label">
                            Kota / kabupaten <span class="req">*</span>
                        </label>
                        <div class="custom-select @error('kota_kabupaten') is-invalid @enderror" data-custom-select>
                            <select
                                id="company-city"
                                name="kota_kabupaten"
                                aria-label="Kota atau kabupaten"
                                data-city-select
                                required
                            >
                                <option value="">Pilih kota / kabupaten</option>
                                @foreach ($citiesForSelectedProvince as $city)
                                    <option value="{{ $city }}" @selected($selectedCity === $city)>
                                        {{ $city }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        @error('kota_kabupaten')
                            <p class="admin-field-error">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="admin-form-field">
                        <label for="company-province" class="admin-form-label">
                            Provinsi <span class="req">*</span>
                        </label>
                        <div class="custom-select @error('provinsi') is-invalid @enderror" data-custom-select>
                            <select
                                id="company-province"
                                name="provinsi"
                                aria-label="Provinsi"
                                data-province-select
                                required
                            >
                                <option value="">Pilih provinsi</option>
                                @foreach (array_keys($provinceCitiesMap) as $province)
                                    <option value="{{ $province }}" @selected($selectedProvince === $province)>
                                        {{ $province }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        @error('provinsi')
                            <p class="admin-field-error">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="admin-form-field">
                        <label for="company-postal" class="admin-form-label">
                            Kode pos <span class="req">*</span>
                        </label>
                        <input
                            id="company-postal"
                            type="text"
                            name="kode_pos"
                            value="{{ old('kode_pos', $vendor->kode_pos) }}"
                            class="admin-input @error('kode_pos') is-invalid @enderror"
                            inputmode="numeric"
                            maxlength="5"
                            placeholder="16415"
                            required
                        >
                        @error('kode_pos')
                            <p class="admin-field-error">{{ $message }}</p>
                        @enderror
                    </div>
                </div>

                <div class="vendor-company-row-2">
                    <div class="admin-form-field">
                        <label for="company-pic" class="admin-form-label">
                            Penanggung jawab <span class="req">*</span>
                        </label>
                        <input
                            id="company-pic"
                            type="text"
                            name="nama_penanggung_jawab"
                            value="{{ old('nama_penanggung_jawab', $vendor->nama_penanggung_jawab) }}"
                            class="admin-input @error('nama_penanggung_jawab') is-invalid @enderror"
                            placeholder="Nama lengkap penanggung jawab"
                            required
                        >
                        @error('nama_penanggung_jawab')
                            <p class="admin-field-error">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="admin-form-field">
                        <label for="company-phone" class="admin-form-label">
                            Telepon perusahaan <span class="req">*</span>
                        </label>
                        <input
                            id="company-phone"
                            type="tel"
                            name="nomor_telepon"
                            value="{{ old('nomor_telepon', $vendor->nomor_telepon) }}"
                            class="admin-input @error('nomor_telepon') is-invalid @enderror"
                            inputmode="numeric"
                            placeholder="02100000140"
                            required
                        >
                        @error('nomor_telepon')
                            <p class="admin-field-error">{{ $message }}</p>
                        @enderror
                    </div>
                </div>

                <div class="admin-form-field">
                    <label for="company-email" class="admin-form-label">
                        Email perusahaan <span class="req">*</span>
                    </label>
                    <input
                        id="company-email"
                        type="email"
                        name="email_perusahaan"
                        value="{{ old('email_perusahaan', $vendor->company_email) }}"
                        class="admin-input @error('email_perusahaan') is-invalid @enderror"
                        placeholder="pengadaan@perusahaan.co.id"
                        required
                    >
                    @error('email_perusahaan')
                        <p class="admin-field-error">{{ $message }}</p>
                    @enderror
                </div>
            </section>

            <div class="vendor-company-actions">
                <a href="{{ route('vendor.company.edit') }}" class="btn btn-outline">Batal</a>
                <button type="submit" class="btn btn-yellow">Simpan perubahan</button>
            </div>
        </form>

        {{-- Kolom Kanan: Kelengkapan profil & Informasi akun --}}
        <aside class="vendor-company-side">
            <section class="vendor-card vendor-completion-card">
                <div class="vendor-card-heading">
                    <div>
                        <h2>Kelengkapan profil</h2>
                    </div>
                </div>

                <strong class="vendor-completion-value">{{ $completionPercent }}%</strong>

                <div class="vendor-completion-badge-row">
                    <span @class([
                        'vendor-completion-pill',
                        'is-complete' => $isProfileComplete,
                        'is-incomplete' => ! $isProfileComplete,
                    ])>
                        {{ $isProfileComplete ? 'Profil lengkap' : 'Belum lengkap' }}
                    </span>
                </div>

                <ul class="vendor-profile-checklist">
                    @foreach ($profileChecks as $label => $done)
                        <li @class(['is-done' => $done])>
                            @if ($done)
                                <span class="profile-check-mark" aria-hidden="true">&#10003;</span>
                            @else
                                <span class="profile-check-dot" aria-hidden="true"></span>
                            @endif
                            <span>{{ $label }}</span>
                        </li>
                    @endforeach
                </ul>
            </section>

            <section class="vendor-card vendor-account-card">
                <div class="vendor-card-heading">
                    <div>
                        <h2>Informasi akun</h2>
                    </div>
                </div>

                <dl class="vendor-account-info-list">
                    <div>
                        <dt>Email akun</dt>
                        <dd>{{ $user->email }}</dd>
                    </div>
                    <div>
                        <dt>Terakhir diperbarui</dt>
                        <dd>
                            {{ $vendor->updated_at
                                ? $vendor->updated_at->translatedFormat('j F Y, H:i').' WIB'
                                : 'Belum pernah diperbarui' }}
                        </dd>
                    </div>
                </dl>

                <p class="vendor-account-footnote">
                    Kelengkapan profil tidak menggantikan pemeriksaan administrasi setiap paket.
                </p>
            </section>
        </aside>
    </div>
@endsection

@push('scripts')
    <script>
        document.addEventListener('DOMContentLoaded', () => {
            // 1. Interactive Category Tag Chip Picker
            const picker = document.querySelector('[data-category-picker]');
            if (picker) {
                const activeWrap = picker.querySelector('[data-tags-active]');
                const poolWrap = picker.querySelector('[data-tags-pool]');

                const syncPool = () => {
                    const activeValues = new Set(
                        Array.from(activeWrap.querySelectorAll('[data-tag-value]')).map((el) => el.dataset.tagValue)
                    );
                    poolWrap.querySelectorAll('[data-tag-add]').forEach((btn) => {
                        btn.hidden = activeValues.has(btn.dataset.tagAdd);
                    });
                };

                activeWrap.addEventListener('click', (event) => {
                    const removeBtn = event.target.closest('[data-tag-remove]');
                    if (!removeBtn) {
                        return;
                    }
                    const chip = removeBtn.closest('[data-tag-value]');
                    if (chip) {
                        chip.remove();
                        syncPool();
                    }
                });

                poolWrap.addEventListener('click', (event) => {
                    const addBtn = event.target.closest('[data-tag-add]');
                    if (!addBtn) {
                        return;
                    }
                    const value = addBtn.dataset.tagAdd;
                    if (!value) {
                        return;
                    }

                    const chip = document.createElement('span');
                    chip.className = 'company-tag-chip';
                    chip.dataset.tagValue = value;

                    const textSpan = document.createElement('span');
                    textSpan.textContent = value;

                    const removeBtn = document.createElement('button');
                    removeBtn.type = 'button';
                    removeBtn.setAttribute('data-tag-remove', '');
                    removeBtn.setAttribute('aria-label', `Hapus kategori ${value}`);
                    removeBtn.innerHTML = '&times;';

                    const hiddenInput = document.createElement('input');
                    hiddenInput.type = 'hidden';
                    hiddenInput.name = 'kategori_usaha_tags[]';
                    hiddenInput.value = value;

                    chip.append(textSpan, removeBtn, hiddenInput);
                    activeWrap.appendChild(chip);
                    syncPool();
                });

                syncPool();
            }

            // 2. Dependent Provinsi -> Kota/Kabupaten Dropdown
            const provinceCitiesMap = @json($provinceCitiesMap);
            const provinceSelect = document.querySelector('[data-province-select]');
            const citySelect = document.querySelector('[data-city-select]');

            if (provinceSelect && citySelect) {
                provinceSelect.addEventListener('change', () => {
                    const province = provinceSelect.value;
                    const cities = provinceCitiesMap[province] || [];
                    const previousCity = citySelect.value;

                    citySelect.innerHTML = '';
                    const placeholder = document.createElement('option');
                    placeholder.value = '';
                    placeholder.textContent = 'Pilih kota / kabupaten';
                    citySelect.appendChild(placeholder);

                    cities.forEach((city) => {
                        const opt = document.createElement('option');
                        opt.value = city;
                        opt.textContent = city;
                        if (city === previousCity) {
                            opt.selected = true;
                        }
                        citySelect.appendChild(opt);
                    });

                    citySelect.dispatchEvent(new CustomEvent('customselect:refresh'));
                });
            }

            // 3. Digits-only helper for phone, year, and postal code
            ['company-phone', 'company-year', 'company-postal'].forEach((id) => {
                const input = document.getElementById(id);
                if (!input) {
                    return;
                }
                input.addEventListener('input', () => {
                    const digitsOnly = input.value.replace(/\D+/g, '');
                    if (input.value !== digitsOnly) {
                        input.value = digitsOnly;
                    }
                });
            });
        });
    </script>
@endpush
