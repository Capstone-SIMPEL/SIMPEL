<?php

namespace App\Models;

use App\Traits\HasUuidV7;
use Database\Factories\ParticipationFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Participation extends Model
{
    /** @use HasFactory<ParticipationFactory> */
    use HasFactory, HasUuidV7;

    protected $table = 'participations';

    /**
     * Status keikutsertaan vendor.
     */
    public const STATUS_LABELS = [
        'terdaftar' => 'Terdaftar',
        'dokumen_belum_lengkap' => 'Dokumen belum lengkap',
        'sedang_diperiksa' => 'Sedang diperiksa',
        'lulus_administrasi' => 'Lulus administrasi',
        'tidak_lulus_administrasi' => 'Tidak lulus administrasi',
        'penawaran' => 'Penawaran harga',
        'negosiasi' => 'Negosiasi',
        'selesai' => 'Selesai',
        'dibatalkan' => 'Dibatalkan',
    ];

    /**
     * @var list<string>
     */
    protected $fillable = [
        'vendor_id',
        'package_id',
        'status',
        'registered_at',
        'completed_at',
        'invited_at',
        'document_submitted_at',
        'offer_submitted_at',
        'negotiation_closed_at',
        'negotiation_closing_note',
        'additional_eval_status',
        'additional_eval_note',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'registered_at' => 'datetime',
            'completed_at' => 'datetime',
            'invited_at' => 'datetime',
            'document_submitted_at' => 'datetime',
            'offer_submitted_at' => 'datetime',
            'negotiation_closed_at' => 'datetime',
        ];
    }

    // ==========================================
    // RELATIONSHIP
    // ==========================================

    /**
     * @return BelongsTo<Vendor, $this>
     */
    public function vendor(): BelongsTo
    {
        return $this->belongsTo(Vendor::class);
    }

    /**
     * @return BelongsTo<Package, $this>
     */
    public function package(): BelongsTo
    {
        return $this->belongsTo(Package::class);
    }

    /**
     * @return HasMany<ParticipationDocument, $this>
     */
    public function documents(): HasMany
    {
        return $this->hasMany(ParticipationDocument::class)->orderBy('created_at');
    }

    /**
     * @return HasOne<ParticipationOffer, $this>
     */
    public function offer(): HasOne
    {
        return $this->hasOne(ParticipationOffer::class);
    }

    /**
     * @return HasMany<PriceNegotiation, $this>
     */
    public function negotiations(): HasMany
    {
        return $this->hasMany(PriceNegotiation::class)->orderBy('round');
    }

    // ==========================================
    // BERKAS DOKUMEN ADMINISTRASI VENDOR
    // ==========================================

    /**
     * @return HasMany<AdministrationDocument, $this>
     */
    public function administrationDocuments(): HasMany
    {
        return $this->hasMany(
            AdministrationDocument::class,
            'participation_id'
        );
    }

    // ==========================================
    // HASIL PEMERIKSAAN ADMINISTRASI (KF-08)
    // ==========================================

    /**
     * @return HasMany<AdministrationResult, $this>
     */
    public function administrationResults(): HasMany
    {
        return $this->hasMany(
            AdministrationResult::class,
            'participation_id'
        );
    }

    // ==========================================
    // STATUS KEIKUTSERTAAN
    // ==========================================

    public function getStatusLabelAttribute(): string
    {
        return self::STATUS_LABELS[$this->status]
            ?? $this->status;
    }

    // ==========================================
    // STATUS UNDANGAN VENDOR
    // ==========================================

    public function getIsInvitedAttribute(): bool
    {
        return $this->invited_at !== null;
    }

    // ==========================================
    // STATUS PENDAFTARAN
    // ==========================================

    public function getIsRegisteredAttribute(): bool
    {
        return $this->registered_at !== null;
    }

    // ==========================================
    // STATUS PENGIRIMAN DOKUMEN
    // ==========================================

    public function getIsDocumentSubmittedAttribute(): bool
    {
        return $this->document_submitted_at !== null;
    }

    // ==========================================
    // STATUS PENGIRIMAN PENAWARAN HARGA
    // ==========================================

    public function getIsOfferSubmittedAttribute(): bool
    {
        return $this->offer_submitted_at !== null;
    }

    // ==========================================
    // STATUS ADMINISTRASI
    // ==========================================

    public function getAdministrationStatusAttribute(): string
    {
        return match ($this->status) {
            'lulus_administrasi',
            'penawaran',
            'negosiasi' => 'Lulus',

            'tidak_lulus_administrasi' => 'Gugur',

            'sedang_diperiksa' => 'Sedang diperiksa',

            'dokumen_belum_lengkap' => 'Belum lengkap',

            'selesai' => 'Selesai',

            'dibatalkan' => 'Dibatalkan',

            default => 'Belum diperiksa',
        };
    }

    // ==========================================
    // STATUS PENAWARAN HARGA
    // ==========================================

    public function getOfferStatusAttribute(): string
    {
        if ($this->is_offer_submitted) {
            return 'Terkirim';
        }

        if ($this->status === 'tidak_lulus_administrasi') {
            return 'Tidak berhak';
        }

        return 'Belum terkirim';
    }

    /**
     * Cek apakah waktu unggah dokumen administrasi belum dimulai (waktu server WIB).
     */
    public function isAdminWindowNotStarted(): bool
    {
        $package = $this->package;

        if (! $package || $package->is_selesai || in_array($this->status, ['selesai', 'dibatalkan'], true)) {
            return false;
        }

        return $package->isAdminUploadNotStarted();
    }

    /**
     * Cek apakah tenggat pengiriman dokumen administrasi telah berakhir (waktu server WIB).
     */
    public function isAdminDeadlinePassed(): bool
    {
        $package = $this->package;

        if (! $package || $package->is_selesai || in_array($this->status, ['selesai', 'dibatalkan'], true)) {
            return true;
        }

        $deadline = $package->admin_deadline;

        return $deadline !== null
            && Package::normalizeWibMinute()->greaterThan(Package::normalizeWibMinute($deadline));
    }

    /**
     * Cek apakah waktu pemasukan penawaran harga belum dimulai (waktu server WIB).
     */
    public function isOfferWindowNotStarted(): bool
    {
        $package = $this->package;

        if (! $package || $package->is_selesai || in_array($this->status, ['selesai', 'dibatalkan'], true)) {
            return false;
        }

        return $package->isOfferNotStarted();
    }

    /**
     * Cek apakah tenggat pengiriman penawaran harga telah berakhir (waktu server WIB).
     */
    public function isOfferDeadlinePassed(): bool
    {
        $package = $this->package;

        if (! $package || $package->is_selesai || in_array($this->status, ['selesai', 'dibatalkan'], true)) {
            return true;
        }

        $deadline = $package->offer_deadline;

        return $deadline !== null
            && Package::normalizeWibMinute()->greaterThan(Package::normalizeWibMinute($deadline));
    }

    /**
     * Cek apakah hasil pemeriksaan administrasi sudah keluar (lulus, gugur, atau lanjut tahap berikutnya).
     */
    public function isAdministrationResultFinalized(): bool
    {
        return in_array($this->status, [
            'lulus_administrasi',
            'tidak_lulus_administrasi',
            'penawaran',
            'negosiasi',
            'selesai',
            'dibatalkan',
        ], true);
    }

    /**
     * Aturan tetap SIMPEL: Administrasi harus lulus sebelum mengirim harga penawaran.
     */
    public function canSubmitOffer(): bool
    {
        return in_array($this->status, [
            'lulus_administrasi',
            'penawaran',
            'negosiasi',
        ], true);
    }
}
