<?php

namespace App\Models;

use App\Traits\HasUuidV7;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

class AuditLog extends Model
{
    use HasUuidV7;

    public const ACTION_ARCHIVE_EXPORTED = 'archive.exported';

    public const ACTION_AUDIT_EXPORTED = 'audit.exported';

    public const ACTION_PACKAGE_COMPLETED = 'package.completed';

    public const ACTION_RESULT_PUBLISHED = 'result.published';

    public const ACTION_WINNER_AWARDED = 'winner.awarded';

    public const ACTION_PRICE_CHANGED = 'price.changed';

    public const ACTION_VERIFICATION_DONE = 'verification.done';

    public const ACTION_DOCUMENT_UPLOADED = 'document.uploaded';

    public const ACTION_OFFER_SUBMITTED = 'offer.submitted';

    public const ACTION_PARTICIPATION_JOINED = 'participation.joined';

    public const ACTION_USER_CREATED = 'user.created';

    public const ACTION_USER_UPDATED = 'user.updated';

    public const ACTION_USER_DEACTIVATED = 'user.deactivated';

    public const ACTION_USER_ACTIVATED = 'user.activated';

    public const ACTION_VENDOR_UPDATED = 'vendor.updated';

    public const ACTION_MASTER_CATEGORY = 'master.category';

    public const ACTION_MASTER_BUSINESS_ENTITY = 'master.business_entity';

    public const ACTION_MASTER_BUSINESS_CATEGORY = 'master.business_category';

    public const ACTION_MASTER_DOCUMENT = 'master.document';

    public const ACTION_MASTER_ASPECT = 'master.aspect';

    public const ACTION_SETTINGS_UPDATED = 'settings.updated';

    public const ACTION_LABELS = [
        self::ACTION_ARCHIVE_EXPORTED => 'Ekspor arsip',
        self::ACTION_AUDIT_EXPORTED => 'Ekspor log',
        self::ACTION_PACKAGE_COMPLETED => 'Status selesai',
        self::ACTION_RESULT_PUBLISHED => 'Publikasi hasil',
        self::ACTION_WINNER_AWARDED => 'Penetapan',
        self::ACTION_PRICE_CHANGED => 'Perubahan harga',
        self::ACTION_VERIFICATION_DONE => 'Verifikasi',
        self::ACTION_DOCUMENT_UPLOADED => 'Unggah dokumen',
        self::ACTION_OFFER_SUBMITTED => 'Kirim penawaran harga',
        self::ACTION_PARTICIPATION_JOINED => 'Daftar paket',
        self::ACTION_USER_CREATED => 'Tambah pengguna',
        self::ACTION_USER_UPDATED => 'Ubah hak akses',
        self::ACTION_USER_DEACTIVATED => 'Nonaktifkan akun',
        self::ACTION_USER_ACTIVATED => 'Aktifkan akun',
        self::ACTION_VENDOR_UPDATED => 'Ubah data vendor',
        self::ACTION_MASTER_CATEGORY => 'Kelola kategori pengadaan',
        self::ACTION_MASTER_BUSINESS_ENTITY => 'Kelola bentuk badan usaha',
        self::ACTION_MASTER_BUSINESS_CATEGORY => 'Kelola kategori usaha',
        self::ACTION_MASTER_DOCUMENT => 'Kelola dokumen legalitas',
        self::ACTION_MASTER_ASPECT => 'Kelola aspek penilaian',
        self::ACTION_SETTINGS_UPDATED => 'Ubah pengaturan',
    ];

    public const PERIOD_OPTIONS = [
        '' => 'Semua waktu',
        'today' => 'Hari ini',
        '7d' => '7 hari terakhir',
        '30d' => '30 hari terakhir',
        '2026-06' => '10–30 Juni 2026',
    ];

    /**
     * @var list<string>
     */
    protected $fillable = [
        'event_code',
        'actor_id',
        'actor_name',
        'actor_role',
        'actor_org',
        'target_user_id',
        'package_id',
        'package_code',
        'action',
        'target_label',
        'reason',
        'result_status',
        'source_ref',
        'changes',
        'ip_address',
        'occurred_at',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'changes' => 'array',
            'occurred_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (self $log): void {
            if (empty($log->occurred_at)) {
                $log->occurred_at = now();
            }

            if (empty($log->result_status)) {
                $log->result_status = 'berhasil';
            }

            if (empty($log->event_code)) {
                $year = ($log->occurred_at instanceof Carbon ? $log->occurred_at : Carbon::parse($log->occurred_at))->format('Y');
                $suffix = strtoupper(Str::random(6));
                $log->event_code = "AUD-{$year}-{$suffix}";
            }

            if ($log->actor_id && (empty($log->actor_name) || empty($log->actor_role))) {
                $actor = User::with('vendor')->find($log->actor_id);
                if ($actor) {
                    $log->actor_name = $log->actor_name ?: $actor->name;
                    $log->actor_role = $log->actor_role ?: $actor->role;
                    $log->actor_org = $log->actor_org ?: ($actor->vendor?->nama_perusahaan ?? 'Fakultas Psikologi Universitas Indonesia');
                }
            }
        });
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'actor_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function targetUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'target_user_id');
    }

    /**
     * @return BelongsTo<Package, $this>
     */
    public function package(): BelongsTo
    {
        return $this->belongsTo(Package::class, 'package_id');
    }

    /**
     * @param  Builder<self>  $query
     * @return Builder<self>
     */
    public function scopeSearch(Builder $query, ?string $term): Builder
    {
        $keyword = trim((string) $term);

        if ($keyword === '') {
            return $query;
        }

        $matchingActions = [];
        foreach (self::ACTION_LABELS as $code => $label) {
            if (stripos($label, $keyword) !== false) {
                $matchingActions[] = $code;
            }
        }

        return $query->where(function (Builder $sub) use ($keyword, $matchingActions): void {
            $sub->where('event_code', 'like', "%{$keyword}%")
                ->orWhere('actor_name', 'like', "%{$keyword}%")
                ->orWhere('actor_org', 'like', "%{$keyword}%")
                ->orWhere('package_code', 'like', "%{$keyword}%")
                ->orWhere('target_label', 'like', "%{$keyword}%")
                ->orWhere('reason', 'like', "%{$keyword}%")
                ->orWhere('action', 'like', "%{$keyword}%");

            if (! empty($matchingActions)) {
                $sub->orWhereIn('action', $matchingActions);
            }
        });
    }

    /**
     * @param  Builder<self>  $query
     * @return Builder<self>
     */
    public function scopeByPeriod(Builder $query, ?string $period): Builder
    {
        return match (trim((string) $period)) {
            'today' => $query->whereDate('occurred_at', now()->toDateString()),
            '7d' => $query->where('occurred_at', '>=', now()->subDays(7)),
            '30d' => $query->where('occurred_at', '>=', now()->subDays(30)),
            '2026-06' => $query->whereBetween('occurred_at', ['2026-06-10 00:00:00', '2026-06-30 23:59:59']),
            default => $query,
        };
    }

    public function getActionLabelAttribute(): string
    {
        return self::ACTION_LABELS[$this->action] ?? $this->action;
    }

    public function getActorRoleLabelAttribute(): string
    {
        $role = $this->actor_role ?? $this->actor?->role;

        return $role ? (User::ROLES[$role] ?? ucfirst($role)) : 'Sistem';
    }

    public function getDisplayActorNameAttribute(): string
    {
        return $this->actor_name ?: ($this->actor?->name ?? 'Sistem');
    }

    public function getDisplayActorOrgAttribute(): string
    {
        return $this->actor_org ?: ($this->actor?->vendor?->nama_perusahaan ?? 'Fakultas Psikologi Universitas Indonesia');
    }

    public function getResultLabelAttribute(): string
    {
        return $this->result_status === 'gagal' ? 'Gagal' : 'Berhasil';
    }

    /**
     * Normalisasi kolom `changes` menjadi array baris [field, before, after]
     * untuk ditampilkan rapi pada panel Detail peristiwa.
     *
     * @return list<array{field: string, before: string, after: string}>
     */
    public function getDetailRowsAttribute(): array
    {
        $changes = $this->getAttribute('changes');

        if (! is_array($changes) || empty($changes)) {
            return [
                [
                    'field' => 'Objek sasaran',
                    'before' => '-',
                    'after' => $this->target_label,
                ],
                [
                    'field' => 'Ringkasan aktivitas',
                    'before' => '-',
                    'after' => $this->reason,
                ],
            ];
        }

        // Format 1: daftar baris eksplisit [['field' => ..., 'before' => ..., 'after' => ...]]
        if (isset($changes[0]) && is_array($changes[0]) && array_key_exists('field', $changes[0])) {
            return array_values(array_map(static fn (array $row): array => [
                'field' => (string) ($row['field'] ?? '-'),
                'before' => (string) ($row['before'] ?? '-'),
                'after' => (string) ($row['after'] ?? '-'),
            ], $changes));
        }

        // Format 2: ['before' => [...], 'after' => [...]]
        if (isset($changes['before'], $changes['after']) && is_array($changes['before']) && is_array($changes['after'])) {
            $rows = [];
            $keys = array_unique(array_merge(array_keys($changes['before']), array_keys($changes['after'])));
            foreach ($keys as $key) {
                $beforeVal = $this->formatDiffValue($changes['before'][$key] ?? null);
                $afterVal = $this->formatDiffValue($changes['after'][$key] ?? null);

                if ($beforeVal !== $afterVal) {
                    $rows[] = [
                        'field' => $this->humanizeFieldName((string) $key),
                        'before' => $beforeVal,
                        'after' => $afterVal,
                    ];
                }
            }

            if (! empty($rows)) {
                return $rows;
            }
        }

        // Format 3: flat key-value map (mis. saat penambahan akun / kategori baru)
        $rows = [];
        foreach ($changes as $key => $val) {
            if (in_array($key, ['before', 'after'], true)) {
                continue;
            }
            $rows[] = [
                'field' => $this->humanizeFieldName((string) $key),
                'before' => '-',
                'after' => $this->formatDiffValue($val),
            ];
        }

        return ! empty($rows) ? $rows : [[
            'field' => 'Ringkasan',
            'before' => '-',
            'after' => $this->reason,
        ]];
    }

    protected function humanizeFieldName(string $key): string
    {
        return match ($key) {
            'name' => 'Nama lengkap',
            'email' => 'Email akun',
            'role' => 'Peran',
            'status' => 'Status akun',
            'nama_perusahaan' => 'Nama perusahaan',
            'bentuk_badan_usaha' => 'Bentuk badan usaha',
            'tahun_berdiri' => 'Tahun berdiri',
            'nib' => 'NIB',
            'npwp' => 'NPWP',
            'kategori_usaha' => 'Kategori usaha utama',
            'kategori_usaha_tags' => 'Kategori usaha',
            'alamat' => 'Alamat perusahaan',
            'kota_kabupaten' => 'Kota / kabupaten',
            'provinsi' => 'Provinsi',
            'kode_pos' => 'Kode pos',
            'nama_penanggung_jawab' => 'Penanggung jawab',
            'nomor_telepon' => 'Nomor telepon',
            'email_perusahaan' => 'Email perusahaan',
            'ambang_nilai_pengadaan' => 'Ambang nilai pengadaan',
            'peringatan_bawah_hps' => 'Peringatan bawah HPS (%)',
            'format_unggah' => 'Format unggah',
            'ukuran_maks_berkas_mb' => 'Ukuran maks. berkas (MB)',
            'tarif_ppn' => 'Tarif PPN (%)',
            'kolom_catatan_evaluator' => 'Kolom catatan evaluator',
            'is_required' => 'Wajib diisi',
            default => ucfirst(str_replace('_', ' ', $key)),
        };
    }

    protected function formatDiffValue(mixed $value): string
    {
        if ($value === null || $value === '') {
            return '-';
        }
        if (is_bool($value)) {
            return $value ? 'Ya' : 'Tidak';
        }
        if (is_array($value)) {
            return implode(', ', array_map('strval', $value));
        }

        return (string) $value;
    }
}
