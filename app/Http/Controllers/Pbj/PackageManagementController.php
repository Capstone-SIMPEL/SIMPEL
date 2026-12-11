<?php

namespace App\Http\Controllers\Pbj;

use App\Http\Controllers\Controller;
use App\Models\Package;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PackageManagementController extends Controller
{
    public function index(Request $request): View
    {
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

    public function editScheduleRequirements(Package $package): View
    {
        return view('pbj.packages.schedule-requirements', [
            'package' => $package,
        ]);
    }

    public function updateScheduleRequirements(Request $request, Package $package): RedirectResponse
    {
        $validated = $request->validate([
            'batas_administrasi' => ['nullable', 'date'],
            'jadwal' => ['nullable', 'array'],
            'jadwal.*.tahap' => ['required_with:jadwal.*', 'string', 'max:120'],
            'jadwal.*.mulai' => ['nullable', 'string', 'max:60'],
            'jadwal.*.selesai' => ['nullable', 'string', 'max:60'],
            'jadwal.*.keterangan' => ['nullable', 'string', 'max:255'],
            'persyaratan' => ['nullable', 'array'],
            'persyaratan.*' => ['nullable', 'string', 'max:500'],
        ]);

        $jadwal = collect($validated['jadwal'] ?? [])
            ->filter(fn (array $item): bool => trim((string) ($item['tahap'] ?? '')) !== '')
            ->values()
            ->all();

        $persyaratan = collect($validated['persyaratan'] ?? [])
            ->map(fn ($item): string => trim((string) $item))
            ->filter(fn (string $item): bool => $item !== '')
            ->values()
            ->all();

        $package->update([
            'batas_administrasi' => $validated['batas_administrasi'] ?? null,
            'jadwal' => $jadwal,
            'persyaratan' => $persyaratan,
        ]);

        return redirect()
            ->route('pbj.packages.schedule-requirements', $package)
            ->with('status', "Jadwal dan persyaratan untuk {$package->nama} berhasil disimpan.");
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
}
