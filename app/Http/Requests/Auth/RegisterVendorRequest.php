<?php

namespace App\Http\Requests\Auth;

use App\Models\Vendor;
use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class RegisterVendorRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'nama_perusahaan' => trim((string) $this->input('nama_perusahaan')),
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
        return [
            'nama_perusahaan' => ['required', 'string', 'max:255'],
            'bentuk_badan_usaha' => ['required', 'string', Rule::in(Vendor::availableBusinessEntityTypes())],
            'kategori_usaha' => ['required', 'string', Rule::in(Vendor::availableBusinessCategories())],
            'nama_penanggung_jawab' => ['required', 'string', 'max:255'],
            'nomor_telepon' => ['required', 'string', 'min:8', 'max:20', 'regex:/^[0-9]+$/'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users,email'],
            'password' => [
                'required',
                'string',
                'min:8',
                'confirmed',
                function (string $attribute, mixed $value, Closure $fail): void {
                    $password = (string) $value;
                    $hasUpper = preg_match('/[A-Z]/', $password) === 1;
                    $hasLower = preg_match('/[a-z]/', $password) === 1;
                    $hasDigit = preg_match('/[0-9]/', $password) === 1;
                    $hasSpecial = preg_match('/[^A-Za-z0-9]/', $password) === 1;

                    if (! ($hasUpper && $hasLower && $hasDigit && $hasSpecial)) {
                        $fail('Kata sandi minimal 8 karakter dan harus mengandung huruf besar, huruf kecil, angka, serta karakter khusus.');
                    }
                },
            ],
            'agree_privacy' => ['accepted'],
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
            'email.unique' => 'Email perusahaan ini sudah terdaftar. Silakan masuk ke akun Anda.',
            'password.required' => 'Kata sandi wajib diisi.',
            'password.min' => 'Kata sandi minimal 8 karakter.',
            'password.confirmed' => 'Konfirmasi kata sandi tidak cocok dengan kata sandi.',
            'agree_privacy.accepted' => 'Anda harus menyetujui kebijakan penggunaan data untuk membuat akun vendor.',
        ];
    }
}
