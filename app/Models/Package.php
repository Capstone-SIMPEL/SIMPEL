<?php

namespace App\Models;

use App\Traits\HasUuidV7;
use Carbon\Carbon;
use Database\Factories\PackageFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Package extends Model
{
    /** @use HasFactory<PackageFactory> */
    use HasFactory, HasUuidV7;

    public const TAHAP_ADMINISTRASI = 'administrasi';

    public const TAHAP_PENDAFTARAN = 'pendaftaran';

    public const TAHAP_EVALUASI = 'evaluasi';

    public const TAHAP_SELESAI = 'selesai';

    public const TAHAP = [
        self::TAHAP_ADMINISTRASI => 'Administrasi',
        self::TAHAP_PENDAFTARAN => 'Pendaftaran',
        self::TAHAP_EVALUASI => 'Evaluasi',
        self::TAHAP_SELESAI => 'Selesai',
    ];

    public const STATUS_JUDUL = [
        self::TAHAP_ADMINISTRASI => 'Administrasi dibuka',
        self::TAHAP_PENDAFTARAN => 'Pendaftaran dibuka',
        self::TAHAP_EVALUASI => 'Sedang dievaluasi',
        self::TAHAP_SELESAI => 'Selesai',
    ];

    public const PPN_RATE = 11;

    /**
     * Dokumen persyaratan wajib inti pada setiap paket pengadaan.
     *
     * @var list<string>
     */
    public const CORE_REQUIRED_DOCUMENTS = [
        'NIB Perusahaan',
        'Data Rekening Perusahaan',
        'Sertifikat usaha berbasis risiko',
    ];

    /**
     * Dokumen master yang dikecualikan dari daftar default persyaratan administrasi.
     *
     * @var list<string>
     */
    public const EXCLUDED_MASTER_REQUIREMENTS = [
        'pengalaman sejenis',
        'npwp perusahaan',
        'surat pernyataan',
    ];

    /**
     * @var list<string>
     */
    protected $fillable = [
        'kode',
        'nama',
        'jenis',
        'kategori',
        'unit_penyelenggara',
        'tanggal_pengadaan',
        'metode',
        'deskripsi',
        'hps_sebelum_ppn',
        'ppn_persen',
        'hps_setelah_ppn',
        'kebutuhan',
        'dokumen',
        'persyaratan',
        'jadwal',
        'batas_administrasi',
        'low_price_review_note',
        'low_price_reviewed_by',
        'low_price_reviewed_at',
        'additional_eval_method',
        'additional_eval_at',
        'awarded_participation_id',
        'awarded_vendor_id',
        'awarded_reason',
        'awarded_by',
        'awarded_at',
        'result_summary',
        'result_published_at',
        'tahap',
        'published_at',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'tanggal_pengadaan' => 'date',
            'batas_administrasi' => 'datetime',
            'low_price_reviewed_at' => 'datetime',
            'additional_eval_at' => 'datetime',
            'awarded_at' => 'datetime',
            'result_published_at' => 'datetime',
            'published_at' => 'datetime',
            'hps_sebelum_ppn' => 'integer',
            'ppn_persen' => 'integer',
            'hps_setelah_ppn' => 'integer',
            'kebutuhan' => 'array',
            'dokumen' => 'array',
            'persyaratan' => 'array',
            'jadwal' => 'array',
        ];
    }

    public function getRouteKeyName(): string
    {
        return 'kode';
    }

    /**
     * @return \Illuminate\Database\Eloquent\Relations\BelongsTo<Participation, $this>
     */
    public function awardedParticipation(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(Participation::class, 'awarded_participation_id');
    }

    /**
     * @return \Illuminate\Database\Eloquent\Relations\BelongsTo<Vendor, $this>
     */
    public function awardedVendor(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(Vendor::class, 'awarded_vendor_id');
    }

    /**
     * @return \Illuminate\Database\Eloquent\Relations\BelongsTo<User, $this>
     */
    public function awarder(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(User::class, 'awarded_by');
    }

    /**
     * @return \Illuminate\Database\Eloquent\Relations\BelongsTo<User, $this>
     */
    public function lowPriceReviewer(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(User::class, 'low_price_reviewed_by');
    }

    /**
     * @param  Builder<self>  $query
     * @return Builder<self>
     */
    public function scopePublished(Builder $query): Builder
    {
        return $query->whereNotNull('published_at');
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

        return $query->where(function (Builder $subQuery) use ($keyword): void {
            $subQuery->where('nama', 'like', "%{$keyword}%")
                ->orWhere('kode', 'like', "%{$keyword}%");
        });
    }

    /**
     * @param  Builder<self>  $query
     * @return Builder<self>
     */
    public function scopeByCategory(Builder $query, ?string $category): Builder
    {
        $value = trim((string) $category);

        return $value !== '' ? $query->where('kategori', $value) : $query;
    }

    /**
     * @param  Builder<self>  $query
     * @return Builder<self>
     */
    public function scopeByStage(Builder $query, ?string $stage): Builder
    {
        $value = trim((string) $stage);

        return array_key_exists($value, self::TAHAP)
            ? $query->where('tahap', $value)
            : $query;
    }

    public function getTahapLabelAttribute(): string
    {
        return self::TAHAP[$this->tahap] ?? ucfirst((string) $this->tahap);
    }

    public function getStatusJudulAttribute(): string
    {
        return self::STATUS_JUDUL[$this->tahap] ?? $this->tahap_label;
    }

    public function getIsSelesaiAttribute(): bool
    {
        return $this->tahap === self::TAHAP_SELESAI;
    }

    /**
     * Batas waktu pengiriman dokumen administrasi (WIB).
     */
    public function getAdminDeadlineAttribute(): ?Carbon
    {
        if ($this->batas_administrasi) {
            return $this->batas_administrasi->copy()->timezone('Asia/Jakarta');
        }

        return $this->extractScheduleEnd('administrasi');
    }

    /**
     * Batas waktu pengiriman penawaran harga (WIB).
     */
    public function getOfferDeadlineAttribute(): ?Carbon
    {
        $fromSchedule = $this->extractScheduleEnd('penawaran');

        if ($fromSchedule) {
            return $fromSchedule;
        }

        return $this->admin_deadline?->copy()->addDays(2);
    }

    /**
     * Daftar checklist dokumen administrasi terstruktur untuk paket ini.
     *
     * @return list<array{name: string, is_required: bool}>
     */
    public function getResolvedDocumentRequirementsAttribute(): array
    {
        $rawRequirements = is_array($this->persyaratan) ? $this->persyaratan : [];
        $coreItems = [];
        $seen = [];

        foreach (self::CORE_REQUIRED_DOCUMENTS as $coreName) {
            $coreItems[] = [
                'name' => $coreName,
                'is_required' => true,
            ];
            $seen[mb_strtolower(trim($coreName))] = true;
        }

        $structured = [];

        foreach ($rawRequirements as $entry) {
            $text = trim((string) $entry);
            if ($text === '') {
                continue;
            }

            if (preg_match('/^(.+?)\s*[·•-]\s*(Wajib|Opsional)$/iu', $text, $matches)) {
                $name = trim($matches[1]);
                $key = mb_strtolower($name);
                if (isset($seen[$key])) {
                    continue;
                }
                $seen[$key] = true;
                $structured[] = [
                    'name' => $name,
                    'is_required' => mb_strtolower(trim($matches[2])) === 'wajib',
                ];
            }
        }

        if (! empty($structured) || ! empty($rawRequirements)) {
            return array_merge($coreItems, $structured);
        }

        $masterDocs = RequirementDocumentType::query()
            ->where('status', RequirementDocumentType::STATUS_AKTIF)
            ->orderByDesc('is_required')
            ->orderBy('nama')
            ->get();

        $items = $coreItems;
        foreach ($masterDocs as $doc) {
            $key = mb_strtolower(trim($doc->nama));
            if (isset($seen[$key]) || in_array($key, self::EXCLUDED_MASTER_REQUIREMENTS, true)) {
                continue;
            }
            $seen[$key] = true;
            $items[] = [
                'name' => $doc->nama,
                'is_required' => (bool) $doc->is_required,
            ];
        }

        return $items;
    }

    /**
     * Daftar item kebutuhan / DKH yang ternormalisasi untuk tabel penawaran harga.
     *
     * @return list<array{index: int, nama: string, spesifikasi: string, jumlah: float, satuan: string, volume_label: string}>
     */
    public function getResolvedDkhItemsAttribute(): array
    {
        $raw = is_array($this->kebutuhan) ? $this->kebutuhan : [];
        $items = [];
        $idx = 0;

        foreach ($raw as $key => $row) {
            if (! is_array($row) || empty($row['nama'])) {
                continue;
            }

            $volumeLabel = trim((string) ($row['volume'] ?? ''));
            $rawJumlah = trim((string) ($row['jumlah'] ?? ''));
            $satuan = trim((string) ($row['satuan'] ?? ''));

            if ($rawJumlah === '' && $volumeLabel !== '') {
                if (preg_match('/^([0-9]+(?:[.,][0-9]+)?)\s*(.*)$/u', $volumeLabel, $m)) {
                    $rawJumlah = str_replace(',', '.', $m[1]);
                    if ($satuan === '') {
                        $satuan = trim($m[2]) ?: 'unit';
                    }
                }
            }

            $jumlah = is_numeric($rawJumlah) && (float) $rawJumlah > 0 ? (float) $rawJumlah : 1.0;
            if ($satuan === '') {
                $satuan = 'unit';
            }

            $items[] = [
                'index' => $idx++,
                'nama' => trim((string) $row['nama']),
                'spesifikasi' => trim((string) ($row['spesifikasi'] ?? '-')),
                'jumlah' => $jumlah,
                'satuan' => $satuan,
                'volume_label' => $volumeLabel !== '' ? $volumeLabel : trim($jumlah.' '.$satuan),
            ];
        }

        return $items;
    }

    protected function extractScheduleEnd(string $keyword): ?Carbon
    {
        $schedule = is_array($this->jadwal) ? $this->jadwal : [];

        foreach ($schedule as $row) {
            if (! is_array($row)) {
                continue;
            }

            $label = mb_strtolower((string) ($row['tahap'] ?? $row['label'] ?? ''));
            if (! str_contains($label, $keyword)) {
                continue;
            }

            $selesai = trim((string) ($row['selesai'] ?? ''));
            if ($selesai !== '') {
                try {
                    return Carbon::parse($selesai, 'Asia/Jakarta');
                } catch (\Throwable) {
                    // Fallback jika teks jadwal tidak berbentuk ISO datetime
                }
            }
        }

        return null;
    }
}
