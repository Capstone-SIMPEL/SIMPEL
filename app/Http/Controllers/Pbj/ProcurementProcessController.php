<?php

namespace App\Http\Controllers\Pbj;

use App\Http\Controllers\Controller;
use App\Models\Package;
use App\Models\Participation;
use App\Models\AdministrationDocument;
use App\Models\AdministrationResult;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Carbon;
use Illuminate\View\View;

class ProcurementProcessController extends Controller
{
    private const ACTIVE = ['pendaftaran', 'administrasi', 'evaluasi'];

    public function index(Request $request): View
    {
        return view('pbj.monitoring', ['monitoring' => $this->snapshot($request)]);
    }

    public function data(Request $request): JsonResponse
    {
        return response()->json($this->snapshot($request))
            ->header('Cache-Control', 'private, no-store');
    }

    private function snapshot(Request $request): array
    {
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:150'],
            'stage' => ['nullable', 'in:all,pendaftaran,administrasi,evaluasi'],
            'period' => ['nullable', 'in:all,today,week,month30,month,year,custom'],
            'start' => ['nullable', 'required_if:period,custom', 'date_format:Y-m-d'],
            'end' => ['nullable', 'required_if:period,custom', 'date_format:Y-m-d', 'after_or_equal:start'],
        ]);
        $now = now()->timezone('Asia/Jakarta');
        $period = $filters['period'] ?? 'all';
        $stage = $filters['stage'] ?? 'all';
        $search = trim($filters['q'] ?? '');
        [$start, $end] = match ($period) {
            'today' => [$now->copy()->startOfDay(), $now->copy()->endOfDay()],
            'week' => [$now->copy()->subDays(6)->startOfDay(), $now->copy()->endOfDay()],
            'month30' => [$now->copy()->subDays(29)->startOfDay(), $now->copy()->endOfDay()],
            'month' => [$now->copy()->startOfMonth(), $now->copy()->endOfMonth()],
            'year' => [$now->copy()->startOfYear(), $now->copy()->endOfYear()],
            'custom' => [Carbon::parse($filters['start'], 'Asia/Jakarta')->startOfDay(), Carbon::parse($filters['end'], 'Asia/Jakarta')->endOfDay()],
            default => [null, null],
        };

        // Sinkronkan status tahap paket sesuai jadwal server WIB sebelum menyusun snapshot.
        Package::syncPublishedStages($now);

        // Filter paket menurut tanggal publikasi, bukan tanggal pembuatan record.
        $base = Package::query()->whereNotNull('published_at')->where('published_at', '<=', now());
        if ($start) $base->where('published_at', '>=', $start->copy()->timezone(config('app.timezone')));
        if ($end) $base->where('published_at', '<=', $end->copy()->timezone(config('app.timezone')));
        if ($search !== '') {
            $base->where(fn ($q) => $q->where('nama', 'like', '%'.$search.'%')->orWhere('kode', 'like', '%'.$search.'%'));
        }
        $annualPackages = (clone $base)->whereIn('tahap', [...self::ACTIVE, 'selesai'])->get();
        $packages = $annualPackages->filter(fn ($p) => in_array($p->tahap, self::ACTIVE, true) && ($stage === 'all' || $p->tahap === $stage))->values();
        $participants = Participation::query()->with('vendor')->whereIn('package_id', $packages->pluck('id'))->get();
        $participantGroups = $participants->groupBy('package_id');
        $files = AdministrationDocument::query()->whereIn('participation_id', $participants->pluck('id'))->whereNotNull('submitted_at')->get();
        $results = AdministrationResult::query()->whereIn('participation_id', $participants->pluck('id'))->get();
        $resultIndex = $results->keyBy(fn ($r) => $r->participation_id.':'.$r->document_type_id);
        $fileGroups = $files->groupBy('participation_id');
        $documentStats = ['memenuhi' => 0, 'tidak_memenuhi' => 0, 'dalam_pemeriksaan' => 0, 'belum_diperiksa' => 0];
        foreach ($files as $file) {
            $result = $resultIndex->get($file->participation_id.':'.$file->document_type_id);
            $key = match (true) {
                $result?->reviewed_at !== null && $result->hasil === 'sesuai' => 'memenuhi',
                $result?->reviewed_at !== null && $result->hasil === 'tidak_sesuai' => 'tidak_memenuhi',
                $result?->review_started_at !== null || $result?->read_at !== null => 'dalam_pemeriksaan',
                default => 'belum_diperiksa',
            };
            $documentStats[$key]++;
        }
        $rows = $packages->map(function ($package) use ($participantGroups, $fileGroups, $now) {
            $members = $participantGroups->get($package->id, collect());
            $registered = $members->whereNotNull('registered_at')
                ->sortByDesc('registered_at')->unique('vendor_id')->values();
            $vendorList = $registered->map(fn ($member) => [
                'nama' => $member->vendor?->nama_perusahaan ?: 'Nama perusahaan belum tersedia',
                'status' => $member->status,
            ])->values();
            // Kolom tenggat terstruktur yang diketahui hanya batas_administrasi.
            // Jangan memakai tenggat administrasi sebagai tenggat evaluasi/pendaftaran.
            $deadline = $package->tahap === 'administrasi' && $package->batas_administrasi
                ? Carbon::parse($package->batas_administrasi)->timezone('Asia/Jakarta') : null;
            $seconds = $deadline ? $deadline->getTimestamp() - $now->getTimestamp() : null;
            $priority = match (true) {
                $seconds === null => 'belum_ditentukan',
                $seconds < 0 => 'terlambat',
                $seconds <= 86400 => 'mendesak',
                $seconds <= 259200 => 'perlu_perhatian',
                default => 'normal',
            };
            return [
                'id' => $package->id, 'kode' => $package->kode, 'nama' => $package->nama,
                'tahap' => $package->tahap, 'published_at' => $package->published_at?->toIso8601String(),
                'peserta' => $registered->count(),
                'daftar_peserta' => $vendorList,
                // Sumber penanggung jawab paket belum terverifikasi.
                'penanggung_jawab' => null,
                'dokumen_terkirim' => $members->sum(fn ($p) => $fileGroups->get($p->id, collect())->count()),
                'batas_waktu' => $deadline?->toIso8601String(), 'sisa_detik' => $seconds, 'prioritas' => $priority,
            ];
        })->sortBy(fn ($r) => $r['sisa_detik'] ?? PHP_INT_MAX)->values();

        $summary = ['total' => $rows->count()];
        foreach (self::ACTIVE as $s) $summary[$s] = $rows->where('tahap', $s)->count();
        $deadlines = [];
        foreach (['terlambat', 'mendesak', 'perlu_perhatian', 'normal', 'belum_ditentukan'] as $key) {
            $deadlines[$key] = $rows->where('prioritas', $key)->count();
        }
        // Statistik tahunan: status sekarang, dikelompokkan menurut tahun publikasi.
        // Jika tahap dipilih, pembanding selesai tidak ikut dihitung.
        $annual = $annualPackages->filter(fn ($p) => $stage === 'all' || $p->tahap === $stage)
            ->groupBy(fn ($p) => $p->published_at->copy()->timezone('Asia/Jakarta')->format('Y'))
            ->sortKeys()->map(fn ($group, $year) => [
                'tahun' => (string) $year,
                'selesai' => $group->where('tahap', 'selesai')->count(),
                'berlangsung' => $group->whereIn('tahap', self::ACTIVE)->count(),
            ])->values();

        // Aktivitas berdasarkan timestamp yang benar-benar tercatat, bukan dugaan dari updated_at.
        $packageIndex = $packages->keyBy('id');
        $participantIndex = $participants->keyBy('id');
        $events = collect();
        $add = function ($date, $participant, $kind, $label, $id) use ($events, $packageIndex, $start, $end, $now) {
            if (!$date || !$participant) return;
            $date = Carbon::parse($date)->timezone('Asia/Jakarta');
            if ($date->gt($now) || ($start && $date->lt($start)) || ($end && $date->gt($end))) return;
            $package = $packageIndex->get($participant->package_id);
            if (!$package) return;
            $events->push(['id' => $kind.':'.$id, 'jenis' => $kind, 'judul' => $label, 'paket' => $package->nama, 'kode' => $package->kode, 'waktu' => $date->toIso8601String(), 'tanggal' => $date->format('Y-m-d')]);
        };
        foreach ($participants as $p) {
            $add($p->registered_at, $p, 'pendaftaran', 'Vendor mendaftar', $p->id);
            $add($p->offer_submitted_at, $p, 'penawaran', 'Penawaran diterima', $p->id);
        }
        foreach ($files as $f) $add($f->submitted_at, $participantIndex->get($f->participation_id), 'pengiriman', 'Berkas administrasi dikirim', $f->id);
        foreach ($results as $r) {
            $p = $participantIndex->get($r->participation_id);
            if (in_array($r->hasil, ['sesuai', 'tidak_sesuai'], true)) $add($r->reviewed_at, $p, 'pemeriksaan', 'Pemeriksaan dokumen dicatat', $r->id);
            $add($r->published_at, $p, 'publikasi', 'Hasil dokumen dipublikasikan', $r->id);
        }
        $trend = [];
        for ($i = 6; $i >= 0; $i--) {
            $day = $now->copy()->subDays($i);
            $daily = $events->where('tanggal', $day->format('Y-m-d'));
            $trend[] = ['tanggal' => $day->format('Y-m-d'), 'label' => $day->format('d/m'), 'pengiriman' => $daily->where('jenis', 'pengiriman')->count(), 'pemeriksaan' => $daily->where('jenis', 'pemeriksaan')->count()];
        }
        return [
            'summary' => $summary, 'deadlines' => $deadlines, 'packages' => $rows,
            'charts' => ['vendors' => $rows->map(fn ($r) => ['kode' => $r['kode'], 'nama' => $r['nama'], 'jumlah' => $r['peserta']])->values(), 'documents' => $documentStats, 'activity' => $trend, 'annual' => $annual],
            'activities' => $events->sortByDesc('waktu')->take(15)->values(),
            'synced_at' => $now->toIso8601String(),
        ];
    }
}
