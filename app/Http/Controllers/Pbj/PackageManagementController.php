<?php

namespace App\Http\Controllers\Pbj;

use App\Http\Controllers\Controller;
use App\Models\Package;
use App\Models\ProcurementCategory;
use App\Models\RequirementDocumentType;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class PackageManagementController extends Controller
{
    public function index(Request $request): View
    {
        Package::syncPublishedStages();

        $search = trim((string) $request->query('q', ''));
        $year = (string) $request->query('tahun', (string) now()->year);
        $status = (string) $request->query('status', '');

        $query = Package::query()->latest('updated_at');

        if ($search !== '') {
            $query->where(function ($q) use ($search): void {
                $q->where('nama', 'like', "%{$search}%")
                    ->orWhere('kode', 'like', "%{$search}%");
            });
        }

        if ($year !== '' && $year !== 'all') {
            $query->whereYear('created_at', (int) $year);
        }

        if ($status !== '') {
            match ($status) {
                'draf' => $query->whereNull('published_at'),
                'dipublikasikan' => $query->whereNotNull('published_at')->where('tahap', '!=', Package::TAHAP_SELESAI),
                'selesai' => $query->where('tahap', Package::TAHAP_SELESAI),
                default => null,
            };
        }

        $packages = $query->paginate(7)->withQueryString();

        $summary = [
            'draf' => Package::query()->whereNull('published_at')->count(),
            'dipublikasikan' => Package::query()
                ->whereNotNull('published_at')
                ->where('tahap', '!=', Package::TAHAP_SELESAI)
                ->count(),
            'selesai' => Package::query()->where('tahap', Package::TAHAP_SELESAI)->count(),
            'dibatalkan' => 0,
        ];

        $availableYears = Package::query()
            ->selectRaw('YEAR(created_at) as year')
            ->distinct()
            ->orderByDesc('year')
            ->pluck('year')
            ->filter()
            ->values();

        if ($availableYears->isEmpty()) {
            $availableYears = collect([now()->year]);
        }

        return view('pbj.packages.index', [
            'packages' => $packages,
            'summary' => $summary,
            'search' => $search,
            'year' => $year,
            'status' => $status,
            'availableYears' => $availableYears,
        ]);
    }

    public function create(): View
    {
        $nowWib = now('Asia/Jakarta');
        $today = $nowWib->toDateString();
        $todayLabel = $nowWib->copy()->locale('id')->translatedFormat('l, j F Y');

        $categories = collect([
            'Barang',
            'Jasa',
            'Lainnya',
        ]);

        $defaultUnit = 'Fakultas Psikologi Universitas Indonesia';
        $unitOptions = [
            $defaultUnit,
        ];

        $defaultStages = [
            [
                'tahap' => 'Publikasi & pendaftaran',
                'mulai' => $nowWib->copy()->setTime(8, 0)->format('Y-m-d\TH:i'),
                'selesai' => $nowWib->copy()->addDays(2)->setTime(15, 0)->format('Y-m-d\TH:i'),
            ],
            [
                'tahap' => 'Administrasi & batas unggah',
                'mulai' => $nowWib->copy()->setTime(8, 0)->format('Y-m-d\TH:i'),
                'selesai' => $nowWib->copy()->addDays(2)->setTime(15, 0)->format('Y-m-d\TH:i'),
            ],
            [
                'tahap' => 'Pemeriksaan administrasi',
                'mulai' => $nowWib->copy()->addDays(2)->setTime(15, 1)->format('Y-m-d\TH:i'),
                'selesai' => $nowWib->copy()->addDays(3)->setTime(9, 0)->format('Y-m-d\TH:i'),
            ],
            [
                'tahap' => 'Penawaran harga',
                'mulai' => $nowWib->copy()->addDays(3)->setTime(9, 1)->format('Y-m-d\TH:i'),
                'selesai' => $nowWib->copy()->addDays(4)->setTime(15, 0)->format('Y-m-d\TH:i'),
            ],
            [
                'tahap' => 'Negosiasi (maks. 2 putaran)',
                'mulai' => $nowWib->copy()->addDays(5)->setTime(8, 0)->format('Y-m-d\TH:i'),
                'selesai' => $nowWib->copy()->addDays(6)->setTime(15, 0)->format('Y-m-d\TH:i'),
            ],
            [
                'tahap' => 'Penetapan & pengumuman',
                'mulai' => $nowWib->copy()->addDays(7)->setTime(8, 0)->format('Y-m-d\TH:i'),
                'selesai' => $nowWib->copy()->addDays(7)->setTime(17, 0)->format('Y-m-d\TH:i'),
            ],
        ];

        $baseRequirements = collect(Package::CORE_REQUIRED_DOCUMENTS)
            ->map(fn (string $name): array => [
                'nama' => $name,
                'is_required' => true,
                'is_core' => true,
            ]);

        $masterDocuments = RequirementDocumentType::query()
            ->where('status', RequirementDocumentType::STATUS_AKTIF)
            ->orderBy('nama')
            ->get()
            ->filter(fn (RequirementDocumentType $doc): bool => ! in_array(mb_strtolower(trim($doc->nama)), Package::EXCLUDED_MASTER_REQUIREMENTS, true))
            ->map(fn (RequirementDocumentType $doc): array => [
                'nama' => $doc->nama,
                'is_required' => $doc->is_required,
                'is_core' => false,
            ]);

        $requirementOptions = $baseRequirements
            ->merge($masterDocuments)
            ->unique(fn (array $item): string => mb_strtolower(trim($item['nama'])))
            ->map(function (array $item): array {
                $suffix = $item['is_required'] ? 'Wajib' : 'Opsional';

                return [
                    'nama' => $item['nama'],
                    'is_required' => $item['is_required'],
                    'is_core' => (bool) ($item['is_core'] ?? false),
                    'label' => "{$item['nama']} · {$suffix}",
                ];
            })
            ->values();

        $documentTypes = [
            'KAK / TOR',
            'Spesifikasi teknis',
            'Gambar kerja',
            'Template DKH',
        ];

        return view('pbj.packages.create', [
            'today' => $today,
            'todayLabel' => $todayLabel,
            'suggestedCode' => $this->generatePackageCode(),
            'categories' => $categories,
            'defaultUnit' => $defaultUnit,
            'unitOptions' => $unitOptions,
            'defaultStages' => $defaultStages,
            'requirementOptions' => $requirementOptions,
            'documentTypes' => $documentTypes,
            'ppnRate' => Package::PPN_RATE,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $today = now('Asia/Jakarta')->toDateString();
        $minScheduleDateTime = $today . ' 00:00:00';

        $rawInput = $request->all();
        $rawHps = trim((string) ($rawInput['hps_sebelum_ppn'] ?? ''));
        $rawInput['hps_sebelum_ppn'] = $rawHps !== ''
            ? preg_replace('/\D+/', '', $rawHps)
            : null;

        if ($rawInput['hps_sebelum_ppn'] === '') {
            $rawInput['hps_sebelum_ppn'] = null;
        }

        $rawPpnMode = isset($rawInput['ppn_mode']) ? trim((string) $rawInput['ppn_mode']) : null;
        $rawInput['ppn_mode'] = $rawPpnMode === '' ? null : $rawPpnMode;

        if ($rawInput['ppn_mode'] === 'manual') {
            $rawManualPpn = trim((string) ($rawInput['ppn_persen_manual'] ?? ''));
            $rawInput['ppn_persen_manual'] = $rawManualPpn === '' ? null : $rawManualPpn;
        } else {
            $rawInput['ppn_persen_manual'] = null;
        }

        $isPublish = ($rawInput['action'] ?? 'draft') === 'publish';

        $rules = [
            'nama' => ['required', 'string', 'max:255'],
            'kategori' => ['required', 'string', 'max:100'],
            'unit_penyelenggara' => ['required', 'string', 'max:255'],
            'tanggal_pengadaan' => ['required', 'date', Rule::in([$today])],
            'deskripsi' => ['required', 'string'],
            'hps_sebelum_ppn' => ['nullable', 'integer', 'min:0'],
            'ppn_mode' => ['nullable', Rule::in(['11', '0', 'manual'])],
            'ppn_persen_manual' => [
                'exclude_unless:ppn_mode,manual',
                'required',
                'integer',
                'min:0',
                'max:100',
            ],
            'ppn_persen' => ['nullable', 'integer', 'min:0', 'max:100'],
            'jadwal' => ['nullable', 'array'],
            'jadwal.*.tahap' => ['required_with:jadwal.*', 'string', 'max:120'],
            'jadwal.*.mulai' => ['nullable', 'date', 'after_or_equal:' . $minScheduleDateTime],
            'jadwal.*.selesai' => ['nullable', 'date', 'after_or_equal:' . $minScheduleDateTime],
            'persyaratan' => ['nullable', 'array'],
            'persyaratan.*' => ['nullable', 'string', 'max:255'],
            'kebutuhan' => $isPublish ? ['required', 'array', 'min:1'] : ['nullable', 'array'],
            'kebutuhan.*.nama' => $isPublish ? ['required', 'string', 'max:255'] : ['nullable', 'string', 'max:255'],
            'kebutuhan.*.jumlah' => $isPublish ? ['required', 'string', 'max:60'] : ['nullable', 'string', 'max:60'],
            'kebutuhan.*.satuan' => $isPublish ? ['required', 'string', 'max:60'] : ['nullable', 'string', 'max:60'],
            'kebutuhan.*.spesifikasi' => $isPublish ? ['required', 'string', 'max:500'] : ['nullable', 'string', 'max:500'],
            'dokumen' => ['nullable', 'array'],
            'dokumen.*.jenis' => ['required', 'string', 'max:255'],
            'dokumen.*.file' => ['required', 'file', 'max:10240', 'mimes:pdf,jpg,jpeg,png'],
            'action' => ['nullable', 'in:draft,publish'],
        ];

        $validator = Validator::make(
            $rawInput,
            $rules,
            [
                'nama.required' => 'field ini wajib diisi',
                'kategori.required' => 'field ini wajib diisi',
                'unit_penyelenggara.required' => 'field ini wajib diisi',
                'tanggal_pengadaan.required' => 'field ini wajib diisi',
                'tanggal_pengadaan.in' => 'Tanggal pengadaan hanya dapat dipilih pada tanggal hari ini.',
                'deskripsi.required' => 'field ini wajib diisi',
                'hps_sebelum_ppn.integer' => 'HPS sebelum PPN harus berupa angka.',
                'hps_sebelum_ppn.min' => 'HPS sebelum PPN tidak boleh negatif.',
                'ppn_mode.in' => 'Pilihan tarif PPN tidak valid.',
                'ppn_persen_manual.required' => 'Tarif PPN manual wajib diisi.',
                'ppn_persen_manual.integer' => 'Tarif PPN manual harus berupa bilangan bulat.',
                'ppn_persen_manual.min' => 'Tarif PPN manual minimal 0%.',
                'ppn_persen_manual.max' => 'Tarif PPN manual maksimal 100%.',
                'ppn_persen.integer' => 'Tarif PPN harus berupa bilangan bulat.',
                'ppn_persen.min' => 'Tarif PPN minimal 0%.',
                'ppn_persen.max' => 'Tarif PPN maksimal 100%.',
                'jadwal.*.mulai.after_or_equal' => 'Waktu mulai tahapan tidak boleh sebelum hari pembuatan paket.',
                'jadwal.*.selesai.after_or_equal' => 'Waktu selesai tahapan tidak boleh sebelum hari pembuatan paket.',
                'kebutuhan.required' => 'Penyusun item DKH wajib diisi sebelum mempublikasikan paket.',
                'kebutuhan.*.nama.required' => 'field ini wajib diisi',
                'kebutuhan.*.jumlah.required' => 'field ini wajib diisi',
                'kebutuhan.*.satuan.required' => 'field ini wajib diisi',
                'kebutuhan.*.spesifikasi.required' => 'field ini wajib diisi',
                'dokumen.*.jenis.required' => 'Jenis dokumen wajib diisi.',
                'dokumen.*.jenis.max' => 'Nama jenis dokumen maksimal 255 karakter.',
                'dokumen.*.file.required' => 'Berkas wajib diunggah untuk setiap jenis dokumen.',
                'dokumen.*.file.max' => 'Ukuran berkas maksimal 10 MB.',
                'dokumen.*.file.mimes' => 'Format berkas harus PDF, JPG, atau PNG.',
            ]
        );

        $validator->after(function ($validator) use ($rawInput): void {
            foreach (($rawInput['jadwal'] ?? []) as $index => $row) {
                if (! is_array($row)) {
                    continue;
                }
                $mulai = Package::parseWibDateTime($row['mulai'] ?? null);
                $selesai = Package::parseWibDateTime($row['selesai'] ?? null);

                if ($mulai && $selesai && $selesai->lessThan($mulai)) {
                    $validator->errors()->add(
                        "jadwal.{$index}.selesai",
                        'Waktu selesai tahapan tidak boleh sebelum waktu mulai.'
                    );
                }
            }
        });

        $validated = $validator->validate();

        $hpsSebelumPpn = isset($validated['hps_sebelum_ppn'])
            ? (int) $validated['hps_sebelum_ppn']
            : null;
        $ppnMode = $validated['ppn_mode'] ?? null;
        $ppnRate = match ($ppnMode) {
            '0' => 0,
            '11' => 11,
            'manual' => (int) $validated['ppn_persen_manual'],
            default => isset($validated['ppn_persen'])
                ? (int) $validated['ppn_persen']
                : Package::PPN_RATE,
        };
        $hpsSetelahPpn = $hpsSebelumPpn !== null
            ? (int) round(($hpsSebelumPpn * (100 + $ppnRate)) / 100)
            : null;

        $batasAdministrasi = null;
        $fallbackAdminDeadline = null;
        $jadwal = collect($validated['jadwal'] ?? [])
            ->filter(fn (array $item): bool => trim((string) ($item['tahap'] ?? '')) !== '')
            ->map(function (array $item) use (&$batasAdministrasi, &$fallbackAdminDeadline): array {
                $tahap = trim((string) $item['tahap']);
                $mulai = ! empty($item['mulai']) ? Carbon::parse($item['mulai'], 'Asia/Jakarta') : null;
                $selesai = ! empty($item['selesai']) ? Carbon::parse($item['selesai'], 'Asia/Jakarta') : null;

                if ($selesai) {
                    $lower = mb_strtolower($tahap);
                    if (
                        (str_contains($lower, 'administrasi') && ! str_contains($lower, 'pemeriksaan') && ! str_contains($lower, 'evaluasi'))
                        || str_contains($lower, 'batas unggah')
                        || str_contains($lower, 'batas dokumen')
                    ) {
                        $batasAdministrasi = $selesai->copy();
                    } elseif ($fallbackAdminDeadline === null && str_contains($lower, 'administrasi')) {
                        $fallbackAdminDeadline = $selesai->copy();
                    }
                }

                return [
                    'tahap' => $tahap,
                    'mulai' => $mulai?->format('Y-m-d\TH:i') ?? '',
                    'selesai' => $selesai?->format('Y-m-d\TH:i') ?? '',
                    'label' => $tahap,
                    'nilai' => $this->formatScheduleRange($mulai, $selesai),
                ];
            })
            ->values()
            ->all();

        $batasAdministrasi ??= $fallbackAdminDeadline;
        $resolvedTahap = Package::resolveStageKeyFromSchedule($jadwal);

        $coreRequirements = collect(Package::CORE_REQUIRED_DOCUMENTS)
            ->map(fn (string $name): string => "{$name} · Wajib");

        $submittedRequirements = collect($validated['persyaratan'] ?? [])
            ->map(fn ($item): string => trim((string) $item))
            ->filter(fn (string $item): bool => $item !== '');

        $persyaratan = $coreRequirements
            ->merge($submittedRequirements)
            ->unique(function (string $item): string {
                if (preg_match('/^(.+?)\s*[·•-]\s*(Wajib|Opsional)$/iu', $item, $matches)) {
                    return mb_strtolower(trim($matches[1]));
                }

                return mb_strtolower(trim($item));
            })
            ->values()
            ->all();

        $kebutuhan = collect($validated['kebutuhan'] ?? [])
            ->filter(fn (array $item): bool => trim((string) ($item['nama'] ?? '')) !== '')
            ->map(function (array $item): array {
                $jumlah = trim((string) ($item['jumlah'] ?? ''));
                $satuan = trim((string) ($item['satuan'] ?? ''));
                $volume = trim($jumlah . ' ' . $satuan);

                return [
                    'nama' => trim((string) $item['nama']),
                    'volume' => $volume !== '' ? $volume : '-',
                    'jumlah' => $jumlah,
                    'satuan' => $satuan,
                    'spesifikasi' => trim((string) ($item['spesifikasi'] ?? '')),
                ];
            })
            ->values()
            ->all();

        $dokumen = [];
        foreach (($request->input('dokumen') ?? []) as $index => $docMeta) {
            $jenis = trim((string) ($docMeta['jenis'] ?? ''));
            $file = $request->file("dokumen.{$index}.file");

            if ($jenis === '' && ! $file) {
                continue;
            }

            $storedPath = $file ? $file->store('package-documents', 'public') : null;

            $dokumen[] = [
                'jenis' => $jenis !== '' ? $jenis : 'Dokumen pendukung',
                'akses' => 'Vendor terdaftar',
                'file_name' => $file?->getClientOriginalName(),
                'file_path' => $storedPath,
                'file_size' => $file?->getSize(),
            ];
        }

        $isPublish = ($validated['action'] ?? 'draft') === 'publish';
        $kode = $this->generatePackageCode();

        $kategoriLower = mb_strtolower(trim($validated['kategori']));
        $jenis = match (true) {
            str_contains($kategoriLower, 'jasa'), str_contains($kategoriLower, 'pemeliharaan') => 'Jasa',
            $kategoriLower === 'lainnya' => 'Lainnya',
            default => 'Barang',
        };

        $package = Package::create([
            'kode' => $kode,
            'nama' => trim($validated['nama']),
            'jenis' => $jenis,
            'kategori' => trim($validated['kategori']),
            'unit_penyelenggara' => trim($validated['unit_penyelenggara']),
            'tanggal_pengadaan' => $validated['tanggal_pengadaan'],
            'metode' => 'Pengadaan langsung',
            'deskripsi' => trim($validated['deskripsi']),
            'hps_sebelum_ppn' => $hpsSebelumPpn,
            'ppn_persen' => $ppnRate,
            'hps_setelah_ppn' => $hpsSetelahPpn,
            'kebutuhan' => $kebutuhan,
            'dokumen' => $dokumen,
            'persyaratan' => $persyaratan,
            'jadwal' => $jadwal,
            'batas_administrasi' => $batasAdministrasi,
            'tahap' => $resolvedTahap,
            'published_at' => $isPublish ? now('Asia/Jakarta') : null,
        ]);

        $statusMsg = $isPublish
            ? "Paket {$package->nama} ({$package->kode}) berhasil dibuat dan dipublikasikan."
            : "Paket {$package->nama} ({$package->kode}) berhasil disimpan sebagai draf.";

        return redirect()
            ->route('pbj.packages.index')
            ->with('status', $statusMsg);
    }

    public function editScheduleRequirements(Package $package): View
    {
        $package->syncStageFromSchedule();

        return view('pbj.packages.schedule-requirements', [
            'package' => $package,
        ]);
    }

    public function updateScheduleRequirements(Request $request, Package $package): RedirectResponse
    {
        $validator = Validator::make(
            $request->all(),
            [
                'batas_administrasi' => ['nullable', 'date'],
                'jadwal' => ['nullable', 'array'],
                'jadwal.*.tahap' => ['required_with:jadwal.*', 'string', 'max:120'],
                'jadwal.*.mulai' => ['nullable', 'string', 'max:60'],
                'jadwal.*.selesai' => ['nullable', 'string', 'max:60'],
                'jadwal.*.keterangan' => ['nullable', 'string', 'max:255'],
                'persyaratan' => ['nullable', 'array'],
                'persyaratan.*' => ['nullable', 'string', 'max:500'],
            ],
            [
                'jadwal.*.tahap.required_with' => 'Nama tahapan wajib diisi.',
            ]
        );

        $validator->after(function ($validator) use ($request): void {
            foreach (($request->input('jadwal') ?? []) as $index => $row) {
                if (! is_array($row)) {
                    continue;
                }
                $mulai = Package::parseWibDateTime($row['mulai'] ?? null);
                $selesai = Package::parseWibDateTime($row['selesai'] ?? null);

                if ($mulai && $selesai && $selesai->lessThan($mulai)) {
                    $validator->errors()->add(
                        "jadwal.{$index}.selesai",
                        'Waktu selesai tahapan tidak boleh sebelum waktu mulai.'
                    );
                }
            }
        });

        $validated = $validator->validate();

        $derivedAdminDeadline = null;
        $fallbackAdminDeadline = null;
        $jadwal = collect($validated['jadwal'] ?? [])
            ->filter(fn (array $item): bool => trim((string) ($item['tahap'] ?? '')) !== '')
            ->map(function (array $item) use (&$derivedAdminDeadline, &$fallbackAdminDeadline): array {
                $tahap = trim((string) $item['tahap']);
                $rawMulai = trim((string) ($item['mulai'] ?? ''));
                $rawSelesai = trim((string) ($item['selesai'] ?? ''));
                $mulaiDt = Package::parseWibDateTime($rawMulai);
                $selesaiDt = Package::parseWibDateTime($rawSelesai);
                $keterangan = trim((string) ($item['keterangan'] ?? ''));

                if ($selesaiDt) {
                    $lower = mb_strtolower($tahap);
                    if (
                        (str_contains($lower, 'administrasi') && ! str_contains($lower, 'pemeriksaan') && ! str_contains($lower, 'evaluasi'))
                        || str_contains($lower, 'batas unggah')
                        || str_contains($lower, 'batas dokumen')
                    ) {
                        $derivedAdminDeadline = $selesaiDt->copy();
                    } elseif ($fallbackAdminDeadline === null && str_contains($lower, 'administrasi')) {
                        $fallbackAdminDeadline = $selesaiDt->copy();
                    }
                }

                $fallbackRange = trim(collect([$rawMulai, $rawSelesai])->filter()->implode(' – '));
                $nilai = ($mulaiDt || $selesaiDt)
                    ? $this->formatScheduleRange($mulaiDt, $selesaiDt)
                    : ($fallbackRange !== '' ? $fallbackRange : '-');

                return [
                    'tahap' => $tahap,
                    'label' => $tahap,
                    'mulai' => $mulaiDt ? $mulaiDt->format('Y-m-d\TH:i') : $rawMulai,
                    'selesai' => $selesaiDt ? $selesaiDt->format('Y-m-d\TH:i') : $rawSelesai,
                    'nilai' => $nilai,
                    'keterangan' => $keterangan,
                ];
            })
            ->values()
            ->all();

        $batasAdministrasi = ! empty($validated['batas_administrasi'])
            ? Carbon::parse($validated['batas_administrasi'], 'Asia/Jakarta')
            : ($derivedAdminDeadline ?? $fallbackAdminDeadline);

        $coreRequirements = collect(Package::CORE_REQUIRED_DOCUMENTS)
            ->map(fn (string $name): string => "{$name} · Wajib");

        $submittedRequirements = collect($validated['persyaratan'] ?? [])
            ->map(fn ($item): string => trim((string) $item))
            ->filter(fn (string $item): bool => $item !== '');

        $persyaratan = $coreRequirements
            ->merge($submittedRequirements)
            ->unique(function (string $item): string {
                if (preg_match('/^(.+?)\s*[·•-]\s*(Wajib|Opsional)$/iu', $item, $matches)) {
                    return mb_strtolower(trim($matches[1]));
                }

                return mb_strtolower(trim($item));
            })
            ->values()
            ->all();

        $resolvedTahap = $package->result_published_at !== null
            ? Package::TAHAP_SELESAI
            : Package::resolveStageKeyFromSchedule($jadwal, null, $package->tahap);

        $package->update([
            'batas_administrasi' => $batasAdministrasi,
            'jadwal' => $jadwal,
            'persyaratan' => $persyaratan,
            'tahap' => $resolvedTahap,
        ]);

        return redirect()
            ->route('pbj.packages.schedule-requirements', $package)
            ->with('status', "Jadwal dan persyaratan untuk {$package->nama} berhasil disimpan. Status tahap saat ini: {$package->current_stage_label}.");
    }

    public function editHps(Package $package): View
    {
        return view('pbj.packages.hps', [
            'package' => $package,
        ]);
    }

    public function updateHps(Request $request, Package $package): RedirectResponse
    {
        $validated = $request->validate([
            'hps' => ['required', 'numeric', 'min:0'],
            'hps_catatan' => ['nullable', 'string', 'max:500'],
        ]);

        $kebutuhan = $package->kebutuhan ?? [];
        $kebutuhan['hps'] = (int) round((float) $validated['hps']);
        $kebutuhan['hps_catatan'] = trim((string) ($validated['hps_catatan'] ?? ''));

        $package->update([
            'kebutuhan' => $kebutuhan,
        ]);

        return redirect()
            ->route('pbj.packages.hps', $package)
            ->with('status', "Nilai HPS untuk {$package->nama} berhasil disimpan.");
    }

    private function generatePackageCode(): string
    {
        $year = now('Asia/Jakarta')->year;
        $prefix = "PKT-{$year}-";

        $latestNumber = Package::query()
            ->where('kode', 'like', "{$prefix}%")
            ->pluck('kode')
            ->map(function (string $kode) use ($prefix): int {
                $suffix = substr($kode, strlen($prefix));

                return is_numeric($suffix) ? (int) $suffix : 0;
            })
            ->max() ?? 0;

        do {
            $latestNumber++;
            $candidate = $prefix . str_pad((string) $latestNumber, 3, '0', STR_PAD_LEFT);
        } while (Package::query()->where('kode', $candidate)->exists());

        return $candidate;
    }

    private function formatScheduleRange(?Carbon $mulai, ?Carbon $selesai): string
    {
        if (! $mulai && ! $selesai) {
            return '-';
        }

        if ($mulai && $selesai) {
            $startText = $mulai->locale('id')->translatedFormat('j M Y · H.i');
            $endText = $selesai->locale('id')->translatedFormat('j M Y · H.i');

            return "{$startText} – {$endText} WIB";
        }

        $single = ($mulai ?? $selesai)?->locale('id')->translatedFormat('j M Y · H.i');

        return $single ? "{$single} WIB" : '-';
    }
}
