<?php

namespace App\Http\Requests\SuperAdmin;

use App\Models\SystemSetting;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateSystemParametersRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->isSuperadmin();
    }

    protected function prepareForValidation(): void
    {
        $rawAmbang = trim((string) $this->input('ambang_nilai_pengadaan', ''));
        $cleanAmbang = $rawAmbang === '' ? null : preg_replace('/[^\d]/', '', $rawAmbang);

        $formats = $this->input('format_unggah', []);
        if (is_string($formats)) {
            $formats = array_values(array_filter(array_map('trim', explode(',', strtoupper($formats)))));
        } elseif (is_array($formats)) {
            $formats = array_values(array_unique(array_filter(array_map(
                static fn ($f): string => strtoupper(trim((string) $f)),
                $formats
            ))));
        }

        $this->merge([
            'ambang_nilai_pengadaan' => $cleanAmbang === '' ? null : $cleanAmbang,
            'peringatan_bawah_hps' => trim((string) $this->input('peringatan_bawah_hps', '20')),
            'format_unggah' => $formats,
            'ukuran_maks_berkas_mb' => trim((string) $this->input('ukuran_maks_berkas_mb', '10')),
            'tarif_ppn' => str_replace(',', '.', trim((string) $this->input('tarif_ppn', '11'))),
            'notifikasi_in_app' => $this->boolean('notifikasi_in_app'),
            'notifikasi_email' => $this->boolean('notifikasi_email'),
            'kolom_catatan_evaluator' => trim((string) $this->input('kolom_catatan_evaluator', 'wajib')),
            'alasan_perubahan' => trim((string) $this->input('alasan_perubahan', '')),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'ambang_nilai_pengadaan' => ['nullable', 'integer', 'min:0'],
            'peringatan_bawah_hps' => ['required', 'integer', 'min:1', 'max:100'],
            'format_unggah' => ['required', 'array', 'min:1'],
            'format_unggah.*' => ['string', Rule::in(SystemSetting::AVAILABLE_FORMATS)],
            'ukuran_maks_berkas_mb' => ['required', 'integer', 'min:1', 'max:100'],
            'tarif_ppn' => ['required', 'numeric', 'min:0', 'max:100'],
            'notifikasi_in_app' => ['boolean'],
            'notifikasi_email' => ['boolean'],
            'kolom_catatan_evaluator' => ['required', 'string', Rule::in(array_keys(SystemSetting::EVALUATOR_NOTE_MODES))],
            'alasan_perubahan' => ['nullable', 'string', 'max:500'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'ambang_nilai_pengadaan.integer' => 'Ambang nilai pengadaan harus berupa angka rupiah.',
            'peringatan_bawah_hps.required' => 'Batas peringatan harga di bawah HPS wajib diisi.',
            'peringatan_bawah_hps.integer' => 'Batas peringatan HPS harus berupa angka persen (1–100).',
            'format_unggah.required' => 'Minimal satu format unggah harus dipilih.',
            'format_unggah.min' => 'Minimal satu format unggah harus dipilih.',
            'ukuran_maks_berkas_mb.required' => 'Ukuran maksimum per berkas wajib diisi.',
            'ukuran_maks_berkas_mb.integer' => 'Ukuran maksimum per berkas harus berupa angka (1–100 MB).',
            'tarif_ppn.required' => 'Tarif PPN wajib diisi.',
            'tarif_ppn.numeric' => 'Tarif PPN harus berupa angka.',
            'kolom_catatan_evaluator.in' => 'Pilihan kolom catatan evaluator tidak valid.',
        ];
    }
}
