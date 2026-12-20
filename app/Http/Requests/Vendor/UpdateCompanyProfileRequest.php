<?php

namespace App\Http\Requests\Vendor;

use App\Models\Vendor;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateCompanyProfileRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->isVendor() && (bool) $this->user()?->vendor;
    }

    protected function prepareForValidation(): void
    {
        $rawTags = $this->input('kategori_usaha_tags', []);

        if (is_string($rawTags)) {
            $rawTags = array_map('trim', explode(',', $rawTags));
        }

        if (is_array($rawTags)) {
            $cleanTags = array_values(array_unique(array_filter(array_map(
                static fn (mixed $item): string => trim((string) $item),
                $rawTags
            ), static fn (string $tag): bool => $tag !== '')));
        } else {
            $cleanTags = [];
        }

        $tahun = trim((string) $this->input('tahun_berdiri', ''));
        $kodePos = trim((string) $this->input('kode_pos', ''));
        $nib = trim((string) $this->input('nib', ''));
        $npwp = trim((string) $this->input('npwp', ''));

        $this->merge([
            'nama_perusahaan' => trim((string) $this->input('nama_perusahaan', '')),
            'bentuk_badan_usaha' => trim((string) $this->input('bentuk_badan_usaha', '')),
            'tahun_berdiri' => $tahun === '' ? null : $tahun,
            'nib' => $nib === '' ? null : $nib,
            'npwp' => $npwp === '' ? null : $npwp,
            'kategori_usaha_tags' => $cleanTags,
            'alamat' => trim((string) $this->input('alamat', '')),
            'kota_kabupaten' => trim((string) $this->input('kota_kabupaten', '')),
            'provinsi' => trim((string) $this->input('provinsi', '')),
            'kode_pos' => $kodePos === '' ? null : $kodePos,
            'nama_penanggung_jawab' => trim((string) $this->input('nama_penanggung_jawab', '')),
            'nomor_telepon' => trim((string) $this->input('nomor_telepon', '')),
            'email_perusahaan' => strtolower(trim((string) $this->input('email_perusahaan', ''))),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $currentYear = (int) now('Asia/Jakarta')->year;
        $allowedEntityTypes = array_values(array_unique(array_filter(array_merge(
            Vendor::availableBusinessEntityTypes(),
            [$this->user()?->vendor?->bentuk_badan_usaha]
        ))));
        $allowedCategories = array_values(array_unique(array_merge(
            Vendor::availableBusinessCategories(),
            $this->user()?->vendor?->effective_categories ?? []
        )));

        return [
            'nama_perusahaan' => ['required', 'string', 'max:255'],
            'bentuk_badan_usaha' => ['required', 'string', Rule::in($allowedEntityTypes)],
            'tahun_berdiri' => ['required', 'integer', 'min:1900', "max:{$currentYear}"],
            'nib' => ['required', 'string', 'max:40'],
            'npwp' => ['required', 'string', 'max:40'],
            'kategori_usaha_tags' => ['required', 'array', 'min:1', 'max:8'],
            'kategori_usaha_tags.*' => ['required', 'string', 'max:100', Rule::in($allowedCategories)],
            'alamat' => ['required', 'string', 'max:1000'],
            'kota_kabupaten' => ['required', 'string', 'max:100'],
            'provinsi' => ['required', 'string', 'max:100'],
            'kode_pos' => ['required', 'regex:/^[0-9]{5}$/'],
            'nama_penanggung_jawab' => ['required', 'string', 'max:255'],
            'nomor_telepon' => ['required', 'regex:/^[0-9]{8,15}$/'],
            'email_perusahaan' => [
                'required',
                'email:rfc',
                'max:255',
                Rule::unique('users', 'email')->ignore($this->user()?->id),
            ],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        $currentYear = (int) now('Asia/Jakarta')->year;

        return [
            'nama_perusahaan.required' => 'Nama perusahaan wajib diisi.',
            'bentuk_badan_usaha.required' => 'Bentuk badan usaha wajib dipilih.',
            'bentuk_badan_usaha.in' => 'Bentuk badan usaha yang dipilih tidak valid.',
            'tahun_berdiri.required' => 'Tahun berdiri wajib diisi.',
            'tahun_berdiri.integer' => 'Tahun berdiri harus berupa angka 4 digit.',
            'tahun_berdiri.min' => 'Tahun berdiri minimal tahun 1900.',
            'tahun_berdiri.max' => "Tahun berdiri tidak boleh melebihi tahun {$currentYear}.",
            'nib.required' => 'NIB wajib diisi.',
            'nib.max' => 'NIB maksimal 40 karakter.',
            'npwp.required' => 'NPWP wajib diisi.',
            'npwp.max' => 'NPWP maksimal 40 karakter.',
            'kategori_usaha_tags.required' => 'Pilih minimal satu kategori usaha.',
            'kategori_usaha_tags.min' => 'Pilih minimal satu kategori usaha.',
            'kategori_usaha_tags.max' => 'Maksimal 8 kategori usaha dapat dipilih.',
            'kategori_usaha_tags.*.in' => 'Kategori usaha harus dipilih dari daftar Master Data yang aktif.',
            'alamat.required' => 'Alamat perusahaan wajib diisi.',
            'kota_kabupaten.required' => 'Kota / kabupaten wajib dipilih.',
            'provinsi.required' => 'Provinsi wajib dipilih.',
            'kode_pos.required' => 'Kode pos wajib diisi.',
            'kode_pos.regex' => 'Kode pos harus terdiri dari 5 digit angka.',
            'nama_penanggung_jawab.required' => 'Nama penanggung jawab wajib diisi.',
            'nomor_telepon.required' => 'Telepon perusahaan wajib diisi.',
            'nomor_telepon.regex' => 'Telepon perusahaan harus berupa 8–15 digit angka tanpa tanda hubung.',
            'email_perusahaan.required' => 'Email perusahaan wajib diisi.',
            'email_perusahaan.email' => 'Format email perusahaan tidak valid.',
            'email_perusahaan.unique' => 'Email perusahaan tersebut sudah digunakan oleh akun lain.',
        ];
    }
}
