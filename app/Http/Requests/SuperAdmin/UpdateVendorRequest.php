<?php

namespace App\Http\Requests\SuperAdmin;

use App\Models\Vendor;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class UpdateVendorRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->isSuperadmin();
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'nama_perusahaan' => trim((string) $this->input('nama_perusahaan')),
            'bentuk_badan_usaha' => trim((string) $this->input('bentuk_badan_usaha')),
            'nib' => trim((string) $this->input('nib')),
            'npwp' => trim((string) $this->input('npwp')),
            'kategori_usaha' => trim((string) $this->input('kategori_usaha')),
            'alamat' => trim((string) $this->input('alamat')),
            'nama_penanggung_jawab' => trim((string) $this->input('nama_penanggung_jawab')),
            'nomor_telepon' => trim((string) $this->input('nomor_telepon')),
            'email' => Str::lower(trim((string) $this->input('email'))),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        /** @var Vendor|null $vendor */
        $vendor = $this->route('vendor');
        $allowedEntityTypes = array_values(array_unique(array_filter(array_merge(
            Vendor::availableBusinessEntityTypes(),
            [$vendor?->bentuk_badan_usaha]
        ))));
        $allowedCategories = array_values(array_unique(array_filter(array_merge(
            Vendor::availableBusinessCategories(),
            [$vendor?->kategori_usaha]
        ))));

        return [
            'nama_perusahaan' => ['required', 'string', 'max:255'],
            'bentuk_badan_usaha' => ['required', 'string', Rule::in($allowedEntityTypes)],
            'nib' => ['nullable', 'string', 'max:40'],
            'npwp' => ['nullable', 'string', 'max:40'],
            'kategori_usaha' => ['required', 'string', Rule::in($allowedCategories)],
            'alamat' => ['nullable', 'string', 'max:500'],
            'nama_penanggung_jawab' => ['required', 'string', 'max:255'],
            'nomor_telepon' => ['required', 'string', 'min:8', 'max:20', 'regex:/^[0-9]+$/'],
            'email' => [
                'required',
                'string',
                'email',
                'max:255',
                Rule::unique('users', 'email')->ignore($vendor?->user_id),
            ],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'nama_perusahaan.required' => 'Nama perusahaan wajib diisi.',
            'bentuk_badan_usaha.required' => 'Bentuk badan usaha wajib dipilih.',
            'bentuk_badan_usaha.in' => 'Bentuk badan usaha tidak valid.',
            'kategori_usaha.required' => 'Kategori usaha wajib dipilih.',
            'kategori_usaha.in' => 'Kategori usaha tidak valid.',
            'nama_penanggung_jawab.required' => 'Nama penanggung jawab wajib diisi.',
            'nomor_telepon.required' => 'Nomor telepon wajib diisi.',
            'nomor_telepon.min' => 'Nomor telepon minimal 8 karakter.',
            'nomor_telepon.regex' => 'Nomor telepon hanya boleh berisi angka tanpa spasi atau tanda hubung (-).',
            'email.required' => 'Email perusahaan wajib diisi.',
            'email.email' => 'Format email perusahaan tidak valid.',
            'email.unique' => 'Email ini sudah digunakan oleh akun lain.',
        ];
    }
}
