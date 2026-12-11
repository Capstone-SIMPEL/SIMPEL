<?php

namespace App\Models;

use App\Traits\HasUuidV7;
use Database\Factories\VendorLegalDocumentFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

class VendorLegalDocument extends Model
{
    /** @use HasFactory<VendorLegalDocumentFactory> */
    use HasFactory, HasUuidV7;

    public const STATUS_TERSIMPAN = 'tersimpan';

    public const STATUS_TERVERIFIKASI = 'terverifikasi';

    public const STATUS_PERLU_PEMBARUAN = 'perlu_pembaruan';

    public const STATUS_ARSIP = 'arsip';

    public const STATUS_LABELS = [
        self::STATUS_TERSIMPAN => 'Tersimpan',
        self::STATUS_TERVERIFIKASI => 'Terverifikasi',
        self::STATUS_PERLU_PEMBARUAN => 'Perlu pembaruan',
        self::STATUS_ARSIP => 'Arsip',
    ];

    public const DEFAULT_TYPES = [
        'NPWP perusahaan',
        'NIB perusahaan',
        'Akta pendirian',
        'Surat pengukuhan PKP',
        'SIUP / Izin usaha',
    ];

    /**
     * @var list<string>
     */
    protected $fillable = [
        'vendor_id',
        'document_type',
        'document_number',
        'document_date',
        'file_name',
        'file_path',
        'mime_type',
        'file_size',
        'status',
        'version',
        'is_current',
        'notes',
        'uploaded_at',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'document_date' => 'date',
            'file_size' => 'integer',
            'version' => 'integer',
            'is_current' => 'boolean',
            'uploaded_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<Vendor, $this>
     */
    public function vendor(): BelongsTo
    {
        return $this->belongsTo(Vendor::class);
    }

    /**
     * @param  Builder<self>  $query
     * @return Builder<self>
     */
    public function scopeForVendor(Builder $query, string $vendorId): Builder
    {
        return $query->where('vendor_id', $vendorId);
    }

    /**
     * @param  Builder<self>  $query
     * @return Builder<self>
     */
    public function scopeCurrent(Builder $query): Builder
    {
        return $query->where('is_current', true);
    }

    /**
     * Ambil seluruh jenis dokumen persyaratan aktif dari Master Data (diurutkan Wajib dulu, lalu abjad).
     *
     * @return \Illuminate\Database\Eloquent\Collection<int, RequirementDocumentType>
     */
    public static function activeMasterTypes(): \Illuminate\Database\Eloquent\Collection
    {
        return RequirementDocumentType::query()
            ->where('status', RequirementDocumentType::STATUS_AKTIF)
            ->orderByDesc('is_required')
            ->orderBy('nama')
            ->get();
    }

    /**
     * Daftar nama jenis dokumen legalitas aktif yang bersumber langsung dari Master Data
     * (`requirement_document_types`), dengan fallback ke konstanta bawaan hanya jika tabel master kosong.
     *
     * @return list<string>
     */
    public static function availableTypes(): array
    {
        $masterTypes = self::activeMasterTypes()
            ->pluck('nama')
            ->all();

        return ! empty($masterTypes) ? $masterTypes : self::DEFAULT_TYPES;
    }

    /**
     * Sinkronkan ringkasan dokumen legalitas aktif ke kolom JSON `vendors.legalitas`
     * agar Dashboard Vendor dan halaman Data vendor Super Admin selalu ter-update.
     */
    public static function syncVendorSummary(Vendor $vendor): void
    {
        $currentDocs = self::query()
            ->forVendor($vendor->id)
            ->current()
            ->orderBy('created_at')
            ->get();

        $summary = $currentDocs->map(static fn (self $doc): array => [
            'dokumen' => $doc->document_type,
            'nomor' => $doc->document_number ?: '-',
            'pembaruan' => ($doc->uploaded_at ?? $doc->updated_at)?->toDateString(),
            'status' => $doc->status_label,
            'catatan' => $doc->notes ?: ($doc->file_name ? "Berkas tersimpan: {$doc->file_name} (v{$doc->version})." : 'Dokumen tersimpan pada profil perusahaan.'),
        ])->values()->all();

        $vendor->update(['legalitas' => $summary]);
    }

    public function getStatusLabelAttribute(): string
    {
        return self::STATUS_LABELS[$this->status] ?? ucfirst((string) $this->status);
    }

    public function getFormattedSizeAttribute(): string
    {
        $bytes = (int) ($this->file_size ?? 0);

        if ($bytes <= 0) {
            return '-';
        }

        if ($bytes >= 1048576) {
            return str_replace('.', ',', number_format($bytes / 1048576, 1)).' MB';
        }

        return max(1, (int) round($bytes / 1024)).' KB';
    }

    public function getNumberFieldLabelAttribute(): string
    {
        $lower = strtolower((string) $this->document_type);

        if (str_contains($lower, 'nib')) {
            return 'Nomor NIB';
        }
        if (str_contains($lower, 'npwp')) {
            return 'Nomor NPWP';
        }
        if (str_contains($lower, 'akta')) {
            return 'Nomor akta';
        }
        if (str_contains($lower, 'pkp')) {
            return 'Nomor surat PKP';
        }

        return 'Nomor dokumen';
    }

    public function getPreviewHeadingAttribute(): string
    {
        $lower = strtolower((string) $this->document_type);

        if (str_contains($lower, 'nib')) {
            return 'NOMOR INDUK BERUSAHA';
        }
        if (str_contains($lower, 'npwp')) {
            return 'NOMOR POKOK WAJIB PAJAK';
        }
        if (str_contains($lower, 'akta')) {
            return 'AKTA PENDIRIAN PERUSAHAAN';
        }
        if (str_contains($lower, 'pkp')) {
            return 'SURAT PENGUKUHAN PENGUSAHA KENA PAJAK';
        }

        return strtoupper((string) $this->document_type);
    }

    public function hasRealFile(): bool
    {
        return filled($this->file_path) && Storage::disk('local')->exists((string) $this->file_path);
    }

    public function isImage(): bool
    {
        return str_starts_with(strtolower((string) $this->mime_type), 'image/');
    }

    public function isPdf(): bool
    {
        return strtolower((string) $this->mime_type) === 'application/pdf'
            || str_ends_with(strtolower((string) $this->file_name), '.pdf');
    }
}
