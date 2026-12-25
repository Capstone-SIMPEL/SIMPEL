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

    public const STAGE_FILTER_PENDAFTARAN = 'pendaftaran';

    public const STAGE_FILTER_ADMINISTRASI = 'administrasi';

    public const STAGE_FILTER_PEMERIKSAAN_ADMINISTRASI = 'pemeriksaan_administrasi';

    public const STAGE_FILTER_PENAWARAN_HARGA = 'penawaran_harga';

    public const STAGE_FILTER_NEGOSIASI = 'negosiasi';

    public const STAGE_FILTER_PENETAPAN_PENGUMUMAN = 'penetapan_pengumuman';

    public const STAGE_FILTER_SELESAI = 'selesai';

    /**
     * Daftar 6 tahapan pengadaan + status selesai untuk filter katalog publik.
     *
     * @var array<string, string>
     */
    public const PUBLIC_STAGE_FILTERS = [
        self::STAGE_FILTER_PENDAFTARAN => 'Pendaftaran',
        self::STAGE_FILTER_ADMINISTRASI => 'Administrasi',
        self::STAGE_FILTER_PEMERIKSAAN_ADMINISTRASI => 'Pemeriksaan administrasi',
        self::STAGE_FILTER_PENAWARAN_HARGA => 'Penawaran harga',
        self::STAGE_FILTER_NEGOSIASI => 'Negosiasi',
        self::STAGE_FILTER_PENETAPAN_PENGUMUMAN => 'Penetapan & pengumuman',
        self::STAGE_FILTER_SELESAI => 'Selesai',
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
     * Nilai HPS efektif (setelah PPN jika tersedia, dengan fallback perhitungan PPN atau kebutuhan['hps']).
     */
    public function getDisplayHpsAttribute(): ?int
    {
        if ($this->hps_setelah_ppn !== null) {
            return (int) $this->hps_setelah_ppn;
        }

        if ($this->hps_sebelum_ppn !== null) {
            $ppnRate = $this->ppn_persen ?? self::PPN_RATE;

            return (int) round($this->hps_sebelum_ppn * (1 + ($ppnRate / 100)));
        }

        if (is_array($this->kebutuhan) && isset($this->kebutuhan['hps']) && is_numeric($this->kebutuhan['hps'])) {
            return (int) round((float) $this->kebutuhan['hps']);
        }

        return null;
    }

    public function getCurrentStageLabelAttribute(): string
    {
        $state = $this->resolveScheduleState();

        return $state['badge_label'] ?? $this->tahap_label;
    }

    /**
     * Kunci filter tahap publik otomatis berdasarkan jadwal tahapan aktif (WIB) atau status paket.
     */
    public function getCurrentStageFilterKeyAttribute(): string
    {
        if ($this->result_published_at !== null || $this->tahap === self::TAHAP_SELESAI) {
            return self::STAGE_FILTER_SELESAI;
        }

        $state = $this->resolveScheduleState();
        if ($state !== null) {
            if ($state['phase'] === 'selesai') {
                return self::STAGE_FILTER_SELESAI;
            }

            if ($state['phase'] === 'belum_mulai') {
                return 'menunggu_jadwal';
            }

            return self::mapStageLabelToFilterKey((string) ($state['stage_name'] ?? ''));
        }

        return match ($this->tahap) {
            self::TAHAP_PENDAFTARAN => self::STAGE_FILTER_PENDAFTARAN,
            self::TAHAP_ADMINISTRASI => self::STAGE_FILTER_ADMINISTRASI,
            self::TAHAP_SELESAI => self::STAGE_FILTER_SELESAI,
            default => $this->awarded_at !== null
                ? self::STAGE_FILTER_PENETAPAN_PENGUMUMAN
                : self::STAGE_FILTER_PENAWARAN_HARGA,
        };
    }

    public function matchesStageFilter(string $filterKey): bool
    {
        $key = trim($filterKey);
        if ($key === '') {
            return true;
        }

        if ($key === self::TAHAP_EVALUASI) {
            return $this->tahap === self::TAHAP_EVALUASI;
        }

        return $this->current_stage_filter_key === $key;
    }

    /**
     * Pemetaan nama tahapan jadwal ke kunci filter tahap publik (6 tahapan + selesai).
     */
    public static function mapStageLabelToFilterKey(string $label): string
    {
        $lower = mb_strtolower(trim($label));

        return match (true) {
            str_contains($lower, 'selesai') || str_contains($lower, 'kontrak') => self::STAGE_FILTER_SELESAI,
            (str_contains($lower, 'pemeriksaan') || str_contains($lower, 'verifikasi')) && str_contains($lower, 'administrasi') => self::STAGE_FILTER_PEMERIKSAAN_ADMINISTRASI,
            str_contains($lower, 'penawaran') || (str_contains($lower, 'evaluasi') && str_contains($lower, 'harga')) => self::STAGE_FILTER_PENAWARAN_HARGA,
            str_contains($lower, 'negosiasi') => self::STAGE_FILTER_NEGOSIASI,
            str_contains($lower, 'penetapan') || str_contains($lower, 'pemenang') => self::STAGE_FILTER_PENETAPAN_PENGUMUMAN,
            str_contains($lower, 'pengumuman') && ! str_contains($lower, 'pendaftaran') => self::STAGE_FILTER_PENETAPAN_PENGUMUMAN,
            str_contains($lower, 'pendaftaran') || str_contains($lower, 'daftar') => self::STAGE_FILTER_PENDAFTARAN,
            str_contains($lower, 'administrasi') || str_contains($lower, 'unggah') || str_contains($lower, 'dokumen') => self::STAGE_FILTER_ADMINISTRASI,
            default => self::STAGE_FILTER_PENAWARAN_HARGA,
        };
    }

    public function getCurrentStageTitleAttribute(): string
    {
        $state = $this->resolveScheduleState();

        return $state['status_title'] ?? $this->status_judul;
    }

    public function getCurrentStageDeadlineAttribute(): ?Carbon
    {
        $state = $this->resolveScheduleState();

        if ($state !== null) {
            if ($state['phase'] === 'belum_mulai' && $state['active_index'] !== null) {
                $firstStage = collect($this->parseScheduledStages())
                    ->firstWhere('index', $state['active_index']);

                if ($firstStage && $firstStage['selesai'] instanceof Carbon) {
                    return $firstStage['selesai']->copy();
                }
            }

            if ($state['active_deadline'] instanceof Carbon) {
                return $state['active_deadline']->copy();
            }
        }

        if ($this->result_published_at !== null) {
            return $this->result_published_at->copy()->timezone('Asia/Jakarta');
        }

        if ($this->tahap === self::TAHAP_EVALUASI) {
            $evalDeadline = ($this->awarded_at !== null ? $this->extractScheduleEnd('penetapan') : null)
                ?? $this->extractScheduleEnd('negosiasi')
                ?? $this->extractScheduleEnd('penawaran')
                ?? $this->extractScheduleEnd('evaluasi');

            if ($evalDeadline !== null) {
                return $evalDeadline;
            }
        }

        return $this->admin_deadline;
    }

    /**
     * Posisi langkah 1–5 untuk stepper halaman vendor (Administrasi, Penawaran, Negosiasi, Penetapan, Hasil).
     */
    public function getVendorStepperStepAttribute(): int
    {
        if ($this->is_selesai || $this->result_published_at !== null) {
            return 5;
        }

        $state = $this->resolveScheduleState();
        if ($state !== null) {
            if ($state['phase'] === 'selesai') {
                return 5;
            }

            $lower = mb_strtolower((string) ($state['stage_name'] ?? ''));

            return match (true) {
                str_contains($lower, 'penetapan') || str_contains($lower, 'pengumuman') || str_contains($lower, 'pemenang') => 4,
                str_contains($lower, 'negosiasi') => 3,
                str_contains($lower, 'penawaran') || str_contains($lower, 'harga') => 2,
                default => 1,
            };
        }

        return match ($this->tahap) {
            self::TAHAP_EVALUASI => 2,
            self::TAHAP_SELESAI => 5,
            default => 1,
        };
    }

    /**
     * Pemetaan nama tahapan jadwal ke nilai enum tahap paket di database.
     */
    public static function mapScheduleLabelToTahap(string $label): string
    {
        $lower = mb_strtolower(trim($label));

        return match (true) {
            str_contains($lower, 'pendaftaran') || str_contains($lower, 'daftar') => self::TAHAP_PENDAFTARAN,
            str_contains($lower, 'evaluasi')
                || str_contains($lower, 'penawaran')
                || str_contains($lower, 'harga')
                || str_contains($lower, 'negosiasi')
                || str_contains($lower, 'klarifikasi')
                || str_contains($lower, 'penetapan')
                || str_contains($lower, 'pemenang') => self::TAHAP_EVALUASI,
            str_contains($lower, 'administrasi')
                || str_contains($lower, 'unggah')
                || str_contains($lower, 'dokumen') => self::TAHAP_ADMINISTRASI,
            str_contains($lower, 'pengumuman') => self::TAHAP_EVALUASI,
            str_contains($lower, 'selesai') || str_contains($lower, 'kontrak') => self::TAHAP_SELESAI,
            default => self::TAHAP_EVALUASI,
        };
    }

    /**
     * Label ringkas untuk badge tahap agar mudah dibaca di tabel katalog dan ruang vendor.
     */
    public static function formatShortStageLabel(string $label): string
    {
        $clean = trim($label);
        $lower = mb_strtolower($clean);

        return match (true) {
            str_contains($lower, 'publikasi') && str_contains($lower, 'pendaftaran') => 'Pendaftaran',
            str_contains($lower, 'pengumuman') && str_contains($lower, 'pendaftaran') => 'Pendaftaran',
            str_contains($lower, 'administrasi') && (str_contains($lower, 'unggah') || str_contains($lower, 'batas')) => 'Administrasi',
            str_contains($lower, 'pemeriksaan') && str_contains($lower, 'administrasi') => 'Pemeriksaan administrasi',
            str_contains($lower, 'penawaran') => 'Penawaran harga',
            str_contains($lower, 'negosiasi') => 'Negosiasi',
            str_contains($lower, 'penetapan') => 'Penetapan & pengumuman',
            default => $clean !== '' ? $clean : 'Evaluasi',
        };
    }

    /**
     * Parsing jadwal paket menjadi daftar tahapan terstruktur dengan waktu WIB.
     *
     * @param  array<int, mixed>|null  $rawSchedule
     * @return list<array{
     *     index: int,
     *     tahap: string,
     *     label: string,
     *     nilai: string,
     *     keterangan: string,
     *     mulai: ?Carbon,
     *     selesai: ?Carbon,
     *     tahap_key: string,
     *     short_label: string
     * }>
     */
    public static function parseScheduleRows(?array $rawSchedule): array
    {
        $schedule = is_array($rawSchedule) ? $rawSchedule : [];
        $rows = [];

        foreach ($schedule as $index => $row) {
            if (! is_array($row)) {
                continue;
            }

            $label = trim((string) ($row['tahap'] ?? $row['label'] ?? ''));
            $mulai = self::parseWibDateTime($row['mulai'] ?? null);
            $selesai = self::parseWibDateTime($row['selesai'] ?? null);

            $rows[] = [
                'index' => is_int($index) ? $index : count($rows),
                'tahap' => $label,
                'label' => $label !== '' ? $label : '-',
                'nilai' => trim((string) ($row['nilai'] ?? '')) ?: self::formatScheduleWindow($mulai, $selesai),
                'keterangan' => trim((string) ($row['keterangan'] ?? '')),
                'mulai' => $mulai,
                'selesai' => $selesai,
                'tahap_key' => self::mapScheduleLabelToTahap($label),
                'short_label' => self::formatShortStageLabel($label),
            ];
        }

        return $rows;
    }

    /**
     * @return list<array{
     *     index: int,
     *     tahap: string,
     *     label: string,
     *     nilai: string,
     *     keterangan: string,
     *     mulai: ?Carbon,
     *     selesai: ?Carbon,
     *     tahap_key: string,
     *     short_label: string
     * }>
     */
    public function parseScheduledStages(): array
    {
        return self::parseScheduleRows(is_array($this->jadwal) ? $this->jadwal : []);
    }

    /**
     * Menandakan apakah paket memiliki jadwal tahapan terstruktur berbasis waktu mulai WIB.
     */
    public function hasTimedSchedule(): bool
    {
        foreach ($this->parseScheduledStages() as $stage) {
            if ($stage['mulai'] !== null) {
                return true;
            }
        }

        return false;
    }

    /**
     * Tentukan status tahap aktif paket berdasarkan jadwal tahapan dan waktu server WIB.
     * Mengembalikan null jika paket tidak memiliki jadwal terstruktur berbasis waktu mulai.
     *
     * @return array{
     *     tahap: string,
     *     stage_name: string,
     *     badge_label: string,
     *     status_title: string,
     *     active_index: ?int,
     *     active_deadline: ?Carbon,
     *     phase: string
     * }|null
     */
    public function resolveScheduleState(?Carbon $now = null): ?array
    {
        if ($this->result_published_at !== null) {
            return [
                'tahap' => self::TAHAP_SELESAI,
                'stage_name' => 'Selesai',
                'badge_label' => 'Selesai',
                'status_title' => 'Selesai',
                'active_index' => null,
                'active_deadline' => $this->result_published_at->copy()->timezone('Asia/Jakarta'),
                'phase' => 'selesai',
            ];
        }

        $stages = $this->parseScheduledStages();

        return self::resolveStateFromParsedStages($stages, $now);
    }

    /**
     * Hitung enum tahap paket dari array jadwal mentah (mis. saat menyimpan/memperbarui paket).
     *
     * @param  array<int, mixed>  $jadwal
     */
    public static function resolveStageKeyFromSchedule(array $jadwal, ?Carbon $now = null, string $fallback = self::TAHAP_PENDAFTARAN): string
    {
        $state = self::resolveStateFromParsedStages(self::parseScheduleRows($jadwal), $now);

        return $state['tahap'] ?? $fallback;
    }

    /**
     * @param  list<array{
     *     index: int,
     *     tahap: string,
     *     label: string,
     *     nilai: string,
     *     keterangan: string,
     *     mulai: ?Carbon,
     *     selesai: ?Carbon,
     *     tahap_key: string,
     *     short_label: string
     * }>  $stages
     * @return array{
     *     tahap: string,
     *     stage_name: string,
     *     badge_label: string,
     *     status_title: string,
     *     active_index: ?int,
     *     active_deadline: ?Carbon,
     *     phase: string
     * }|null
     */
    protected static function resolveStateFromParsedStages(array $stages, ?Carbon $now = null): ?array
    {
        $hasMulai = false;
        $timed = [];

        foreach ($stages as $stage) {
            if ($stage['mulai'] !== null) {
                $hasMulai = true;
            }
            if ($stage['mulai'] !== null || $stage['selesai'] !== null) {
                $timed[] = $stage;
            }
        }

        if (! $hasMulai || empty($timed)) {
            return null;
        }

        $nowWib = self::normalizeWibMinute($now);

        $windows = [];
        foreach ($timed as $idx => $stage) {
            $start = $stage['mulai'] ?? ($idx > 0 ? $timed[$idx - 1]['selesai'] : $stage['selesai']);
            $end = $stage['selesai'] ?? ($timed[$idx + 1]['mulai'] ?? $stage['mulai']);

            if ($start === null && $end === null) {
                continue;
            }

            $windows[] = [
                'stage' => $stage,
                'start' => $start ?? $end,
                'end' => $end ?? $start,
            ];
        }

        if (empty($windows)) {
            return null;
        }

        // Cari tahapan yang sedang berlangsung saat ini
        $activeWindows = [];
        foreach ($windows as $win) {
            if ($nowWib->greaterThanOrEqualTo($win['start']) && $nowWib->lessThanOrEqualTo($win['end'])) {
                $activeWindows[] = $win;
            }
        }

        // Pada batas waktu persis (stage A selesai == stage B mulai), prioritaskan stage yang baru mulai
        if (count($activeWindows) > 1) {
            $startingNow = array_values(array_filter(
                $activeWindows,
                static fn (array $win): bool => $win['start']->equalTo($nowWib) && $win['end']->greaterThan($nowWib)
            ));

            if (! empty($startingNow)) {
                $onlyEndingRemoved = array_values(array_filter(
                    $activeWindows,
                    static fn (array $win): bool => ! ($win['end']->equalTo($nowWib) && $win['start']->lessThan($nowWib))
                ));

                if (! empty($onlyEndingRemoved)) {
                    $activeWindows = $onlyEndingRemoved;
                }
            }
        }

        if (! empty($activeWindows)) {
            // Jika Pendaftaran dan Administrasi berjalan bersamaan, prioritaskan Pendaftaran agar vendor tetap bisa mendaftar
            $selected = null;
            foreach ($activeWindows as $win) {
                if ($win['stage']['tahap_key'] === self::TAHAP_PENDAFTARAN) {
                    $selected = $win;
                    break;
                }
            }

            if ($selected === null) {
                $selected = $activeWindows[count($activeWindows) - 1];
            }

            $stage = $selected['stage'];

            return [
                'tahap' => $stage['tahap_key'],
                'stage_name' => $stage['label'],
                'badge_label' => $stage['short_label'],
                'status_title' => $stage['tahap_key'] === self::TAHAP_PENDAFTARAN
                    ? 'Pendaftaran dibuka'
                    : $stage['short_label'],
                'active_index' => $stage['index'],
                'active_deadline' => $selected['end']->copy(),
                'phase' => 'berlangsung',
            ];
        }

        // Tentukan awal paling dini & akhir paling akhir
        $earliestWindow = $windows[0];
        $latestEnd = $windows[0]['end'];

        foreach ($windows as $win) {
            if ($win['start']->lessThan($earliestWindow['start'])) {
                $earliestWindow = $win;
            }
            if ($win['end']->greaterThan($latestEnd)) {
                $latestEnd = $win['end'];
            }
        }

        // Belum mencapai tahap pertama
        if ($nowWib->lessThan($earliestWindow['start'])) {
            $firstStage = $earliestWindow['stage'];

            return [
                'tahap' => $firstStage['tahap_key'],
                'stage_name' => $firstStage['label'],
                'badge_label' => 'Menunggu jadwal',
                'status_title' => 'Menunggu jadwal',
                'active_index' => $firstStage['index'],
                'active_deadline' => $earliestWindow['start']->copy(),
                'phase' => 'belum_mulai',
            ];
        }

        // Semua tahapan sudah melewati batas akhir
        if ($nowWib->greaterThan($latestEnd)) {
            return [
                'tahap' => self::TAHAP_SELESAI,
                'stage_name' => 'Selesai',
                'badge_label' => 'Selesai',
                'status_title' => 'Selesai',
                'active_index' => null,
                'active_deadline' => $latestEnd->copy(),
                'phase' => 'selesai',
            ];
        }

        // Berada di jeda antara tahap yang sudah selesai dan tahap berikutnya
        $nextWindow = null;
        foreach ($windows as $win) {
            if ($win['start']->greaterThan($nowWib)) {
                if ($nextWindow === null || $win['start']->lessThan($nextWindow['start'])) {
                    $nextWindow = $win;
                }
            }
        }

        if ($nextWindow !== null) {
            $stage = $nextWindow['stage'];

            return [
                'tahap' => $stage['tahap_key'],
                'stage_name' => $stage['label'],
                'badge_label' => $stage['short_label'],
                'status_title' => $stage['short_label'],
                'active_index' => $stage['index'],
                'active_deadline' => $nextWindow['end']->copy(),
                'phase' => 'menunggu_tahap',
            ];
        }

        return null;
    }

    /**
     * Daftar jadwal lengkap dengan status real-time per tahapan (Selesai / Sedang berlangsung / Akan datang).
     *
     * @return list<array{
     *     index: int,
     *     label: string,
     *     nilai: string,
     *     mulai: ?Carbon,
     *     selesai: ?Carbon,
     *     tahap_key: string,
     *     short_label: string,
     *     status: ?string,
     *     status_label: ?string
     * }>
     */
    public function getScheduleTimeline(?Carbon $now = null): array
    {
        $nowWib = self::normalizeWibMinute($now);
        $stages = $this->parseScheduledStages();
        $hasTimed = $this->hasTimedSchedule();
        $isPublishedDone = $this->result_published_at !== null || $this->is_selesai;
        $timeline = [];

        foreach ($stages as $idx => $stage) {
            $status = null;
            $statusLabel = null;

            if ($hasTimed && ($stage['mulai'] !== null || $stage['selesai'] !== null)) {
                $start = $stage['mulai'] ?? ($idx > 0 ? $stages[$idx - 1]['selesai'] : $stage['selesai']);
                $end = $stage['selesai'] ?? ($stages[$idx + 1]['mulai'] ?? $stage['mulai']);

                if ($isPublishedDone && $end !== null && $nowWib->greaterThan($end)) {
                    $status = 'selesai';
                    $statusLabel = 'Selesai';
                } elseif ($this->result_published_at !== null) {
                    $status = 'selesai';
                    $statusLabel = 'Selesai';
                } elseif ($end !== null && $nowWib->greaterThan($end)) {
                    $status = 'selesai';
                    $statusLabel = 'Selesai';
                } elseif ($start !== null && $nowWib->lessThan($start)) {
                    $status = 'akan_datang';
                    $statusLabel = 'Akan datang';
                } elseif ($start !== null && $end !== null) {
                    $endedAtBoundary = $end->equalTo($nowWib)
                        && $start->lessThan($nowWib)
                        && collect($stages)->contains(
                            static fn (array $other): bool => $other['index'] !== $stage['index']
                                && $other['mulai'] !== null
                                && $other['selesai'] !== null
                                && $other['mulai']->equalTo($nowWib)
                                && $other['selesai']->greaterThan($nowWib)
                        );

                    if ($endedAtBoundary) {
                        $status = 'selesai';
                        $statusLabel = 'Selesai';
                    } else {
                        $status = 'berlangsung';
                        $statusLabel = 'Sedang berlangsung';
                    }
                }
            }

            $timeline[] = [
                'index' => $stage['index'],
                'label' => $stage['label'],
                'nilai' => $stage['nilai'],
                'mulai' => $stage['mulai'],
                'selesai' => $stage['selesai'],
                'tahap_key' => $stage['tahap_key'],
                'short_label' => $stage['short_label'],
                'status' => $status,
                'status_label' => $statusLabel,
            ];
        }

        return $timeline;
    }

    /**
     * Sinkronkan kolom `tahap` di database dengan jadwal tahapan saat ini (WIB).
     */
    public function syncStageFromSchedule(?Carbon $now = null): bool
    {
        $state = $this->resolveScheduleState($now);

        if ($state === null || $state['tahap'] === $this->tahap) {
            return false;
        }

        if (! $this->exists) {
            $this->forceFill(['tahap' => $state['tahap']]);

            return true;
        }

        self::withoutTimestamps(function () use ($state): void {
            $this->forceFill(['tahap' => $state['tahap']])->saveQuietly();
        });

        return true;
    }

    /**
     * Sinkronkan kolom `tahap` seluruh paket dipublikasikan yang memiliki jadwal terstruktur.
     */
    public static function syncPublishedStages(?Carbon $now = null): int
    {
        $nowWib = self::normalizeWibMinute($now);
        $updated = 0;

        $packages = self::query()
            ->whereNotNull('published_at')
            ->whereNotNull('jadwal')
            ->whereNull('result_published_at')
            ->get();

        foreach ($packages as $package) {
            if ($package->syncStageFromSchedule($nowWib)) {
                $updated++;
            }
        }

        return $updated;
    }

    /**
     * Cek apakah vendor masih diperbolehkan mendaftar pada paket ini berdasarkan jadwal & tahap aktif.
     *
     * @return array{allowed: bool, reason: ?string}
     */
    public function canAcceptRegistration(?Carbon $now = null): array
    {
        $nowWib = self::normalizeWibMinute($now);
        $this->syncStageFromSchedule($nowWib);

        if ($this->is_selesai) {
            return [
                'allowed' => false,
                'reason' => 'Pendaftaran untuk paket ini telah ditutup karena pengadaan sudah selesai.',
            ];
        }

        if ($this->hasTimedSchedule()) {
            $regStage = $this->findStageRow(static fn (array $s): bool => $s['tahap_key'] === self::TAHAP_PENDAFTARAN);

            if ($regStage !== null) {
                if ($regStage['mulai'] !== null && $nowWib->lessThan($regStage['mulai'])) {
                    $openAt = $regStage['mulai']->copy()->locale('id')->translatedFormat('j F Y · H.i');

                    return [
                        'allowed' => false,
                        'reason' => "Pendaftaran belum dibuka. Jadwal pendaftaran dimulai pada {$openAt} WIB.",
                    ];
                }

                if ($regStage['selesai'] !== null && $nowWib->greaterThan($regStage['selesai'])) {
                    return [
                        'allowed' => false,
                        'reason' => 'Batas waktu pendaftaran paket ini telah berakhir.',
                    ];
                }
            }

            $state = $this->resolveScheduleState($nowWib);
            if ($state !== null && $state['phase'] === 'belum_mulai') {
                $openAt = $state['active_deadline']?->copy()->locale('id')->translatedFormat('j F Y · H.i');

                return [
                    'allowed' => false,
                    'reason' => $openAt
                        ? "Pendaftaran belum dibuka. Jadwal dimulai pada {$openAt} WIB."
                        : 'Pendaftaran paket ini belum dibuka sesuai jadwal.',
                ];
            }

            if ($this->tahap !== self::TAHAP_PENDAFTARAN) {
                return [
                    'allowed' => false,
                    'reason' => 'Pendaftaran untuk paket ini sedang ditutup karena paket berada pada tahap '.mb_strtolower($this->current_stage_label).'.',
                ];
            }

            return ['allowed' => true, 'reason' => null];
        }

        if ($this->tahap !== self::TAHAP_PENDAFTARAN) {
            return [
                'allowed' => false,
                'reason' => 'Pendaftaran untuk paket ini sedang ditutup karena paket berada pada tahap '.mb_strtolower($this->tahap_label).'.',
            ];
        }

        if ($this->batas_administrasi && $nowWib->greaterThan(self::normalizeWibMinute($this->batas_administrasi))) {
            return [
                'allowed' => false,
                'reason' => 'Batas waktu pendaftaran paket ini telah berakhir.',
            ];
        }

        return ['allowed' => true, 'reason' => null];
    }

    /**
     * Waktu mulai unggah dokumen administrasi (WIB), bila diatur pada jadwal.
     */
    public function getAdminStartAttribute(): ?Carbon
    {
        $row = $this->findAdminUploadStageRow();

        return $row['mulai'] ?? null;
    }

    /**
     * Batas waktu pengiriman dokumen administrasi (WIB).
     */
    public function getAdminDeadlineAttribute(): ?Carbon
    {
        if ($this->batas_administrasi) {
            return $this->batas_administrasi->copy()->timezone('Asia/Jakarta');
        }

        $row = $this->findAdminUploadStageRow();

        if ($row && $row['selesai'] !== null) {
            return $row['selesai']->copy();
        }

        return $this->extractScheduleEnd('administrasi');
    }

    public function isAdminUploadNotStarted(?Carbon $now = null): bool
    {
        $start = $this->admin_start;

        if (! $start) {
            return false;
        }

        $nowWib = self::normalizeWibMinute($now);

        return $nowWib->lessThan(self::normalizeWibMinute($start));
    }

    public function isAdminStageActive(?Carbon $now = null): bool
    {
        $nowWib = self::normalizeWibMinute($now);

        if ($this->is_selesai) {
            return false;
        }

        $row = $this->findAdminUploadStageRow();
        if ($row !== null && $row['mulai'] !== null && $row['selesai'] !== null) {
            return $nowWib->betweenIncluded(
                self::normalizeWibMinute($row['mulai']),
                self::normalizeWibMinute($row['selesai'])
            );
        }

        return $this->tahap === self::TAHAP_ADMINISTRASI;
    }

    /**
     * Waktu mulai penawaran harga (WIB), bila diatur pada jadwal.
     */
    public function getOfferStartAttribute(): ?Carbon
    {
        $row = $this->findStageRow(static fn (array $s): bool => str_contains(mb_strtolower($s['label']), 'penawaran'));

        return $row['mulai'] ?? null;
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

    public function isOfferNotStarted(?Carbon $now = null): bool
    {
        $start = $this->offer_start;

        if (! $start) {
            return false;
        }

        $nowWib = self::normalizeWibMinute($now);

        return $nowWib->lessThan(self::normalizeWibMinute($start));
    }

    /**
     * Daftar checklist dokumen administrasi terstruktur untuk paket ini.
     *
     * @return list<array{name: string, is_required: bool}>
     */
    public function getResolvedDocumentRequirementsAttribute(): array
    {
        $rawRequirements = is_array($this->persyaratan) ? $this->persyaratan : [];
        $seen = [];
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

        if (! empty($structured)) {
            return $structured;
        }

        $masterDocs = RequirementDocumentType::query()
            ->where('status', RequirementDocumentType::STATUS_AKTIF)
            ->orderByDesc('is_required')
            ->orderBy('nama')
            ->get();

        $items = [];
        foreach ($masterDocs as $doc) {
            $key = mb_strtolower(trim($doc->nama));
            if (isset($seen[$key])) {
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

            $parsed = self::parseWibDateTime($row['selesai'] ?? null);
            if ($parsed !== null) {
                return $parsed;
            }
        }

        return null;
    }

    /**
     * Cari baris tahapan unggah/batas dokumen administrasi (bukan tahap pemeriksaan/evaluasi administrasi).
     *
     * @return array{
     *     index: int,
     *     tahap: string,
     *     label: string,
     *     nilai: string,
     *     keterangan: string,
     *     mulai: ?Carbon,
     *     selesai: ?Carbon,
     *     tahap_key: string,
     *     short_label: string
     * }|null
     */
    protected function findAdminUploadStageRow(): ?array
    {
        $stages = $this->parseScheduledStages();

        foreach ($stages as $stage) {
            $lower = mb_strtolower($stage['label']);
            if (
                str_contains($lower, 'administrasi')
                && ! str_contains($lower, 'pemeriksaan')
                && ! str_contains($lower, 'evaluasi')
            ) {
                return $stage;
            }
        }

        foreach ($stages as $stage) {
            $lower = mb_strtolower($stage['label']);
            if (str_contains($lower, 'unggah') || str_contains($lower, 'batas dokumen')) {
                return $stage;
            }
        }

        return null;
    }

    /**
     * @param  callable(array<string, mixed>): bool  $predicate
     * @return array{
     *     index: int,
     *     tahap: string,
     *     label: string,
     *     nilai: string,
     *     keterangan: string,
     *     mulai: ?Carbon,
     *     selesai: ?Carbon,
     *     tahap_key: string,
     *     short_label: string
     * }|null
     */
    protected function findStageRow(callable $predicate): ?array
    {
        foreach ($this->parseScheduledStages() as $stage) {
            if ($predicate($stage)) {
                return $stage;
            }
        }

        return null;
    }

    /**
     * Normalisasi waktu server WIB ke presisi menit (detik 00) agar seluruh menit
     * batas waktu selesai (mis. 10:10:00–10:10:59) bersifat inklusif dan baru berakhir pada 10:11:00.
     */
    public static function normalizeWibMinute(?Carbon $time = null): Carbon
    {
        return ($time ?? now('Asia/Jakarta'))
            ->copy()
            ->timezone('Asia/Jakarta')
            ->startOfMinute();
    }

    public static function parseWibDateTime(mixed $value): ?Carbon
    {
        $text = trim((string) $value);
        if ($text === '') {
            return null;
        }

        // Hanya parsing format tanggal-waktu terstruktur (ISO / Y-m-d) agar teks bebas tidak salah terparsing
        if (! preg_match('/^\d{4}-\d{2}-\d{2}(?:[T\s]\d{2}:\d{2}(?::\d{2})?)?/', $text)) {
            return null;
        }

        try {
            return Carbon::parse($text, 'Asia/Jakarta')->timezone('Asia/Jakarta')->startOfMinute();
        } catch (\Throwable) {
            return null;
        }
    }

    public static function formatScheduleWindow(?Carbon $mulai, ?Carbon $selesai): string
    {
        if (! $mulai && ! $selesai) {
            return '-';
        }

        if ($mulai && $selesai) {
            $startText = $mulai->copy()->locale('id')->translatedFormat('j M Y · H.i');
            $endText = $selesai->copy()->locale('id')->translatedFormat('j M Y · H.i');

            return "{$startText} – {$endText} WIB";
        }

        $single = ($mulai ?? $selesai)?->copy()->locale('id')->translatedFormat('j M Y · H.i');

        return $single ? "{$single} WIB" : '-';
    }
}
