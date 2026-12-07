<?php

namespace App\Http\Requests\Auth;

use App\Http\Controllers\Auth\AuthController;
use Illuminate\Foundation\Http\FormRequest;

class VerifyVendorRegistrationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'otp_code' => preg_replace('/\D+/', '', trim((string) $this->input('otp_code'))) ?? '',
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $emailAlreadyVerified = $this->session()->get(AuthController::PENDING_SESSION_KEY.'.email_verified_at') !== null;

        return [
            'otp_code' => $emailAlreadyVerified ? ['nullable', 'digits:6'] : ['required', 'digits:6'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'otp_code.required' => 'Kode OTP verifikasi email wajib diisi.',
            'otp_code.digits' => 'Kode OTP harus terdiri dari 6 digit angka.',
        ];
    }
}
