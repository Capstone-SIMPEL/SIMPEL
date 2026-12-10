<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Package;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AuditLogController extends Controller
{
    public function index(Request $request): View
    {
        $filters = $this->extractFilters($request);

        $logs = $this->buildFilteredQuery($filters)
            ->with(['actor.vendor', 'package'])
            ->orderByDesc('occurred_at')
            ->orderByDesc('created_at')
            ->paginate(7)
            ->withQueryString();

        $selectedLog = null;
        $selectedEventId = trim($request->string('event')->toString());

        if ($selectedEventId !== '') {
            $selectedLog = AuditLog::with(['actor.vendor', 'package'])->find($selectedEventId);
        }

        if (! $selectedLog && $logs->isNotEmpty()) {
            $selectedLog = $logs->first();
        }

        $actors = User::query()
            ->orderBy('name')
            ->get(['id', 'name', 'role']);

        $packages = Package::query()
            ->orderByDesc('published_at')
            ->get(['id', 'kode', 'nama']);

        $selectedPackage = $filters['paket'] !== ''
            ? $packages->firstWhere('kode', $filters['paket'])
            : null;

        return view('superadmin.audit-logs.index', [
            'logs' => $logs,
            'totalEvents' => AuditLog::count(),
            'selectedLog' => $selectedLog,
            'selectedPackage' => $selectedPackage,
            'actors' => $actors,
            'packages' => $packages,
            'roles' => User::ROLES,
            'actions' => AuditLog::ACTION_LABELS,
            'periods' => AuditLog::PERIOD_OPTIONS,
            'filters' => $filters,
        ]);
    }

    /**
     * Ekspor log audit terfilter ke CSV (UTF-8) sekaligus mencatat peristiwa audit baru.
     */
    public function export(Request $request): StreamedResponse
    {
        $filters = $this->extractFilters($request);
        $records = $this->buildFilteredQuery($filters)
            ->with(['actor.vendor', 'package'])
            ->orderByDesc('occurred_at')
            ->orderByDesc('created_at')
            ->get();

        $filename = 'log-audit-simpel-'.now()->format('Ymd-His').'.csv';

        $activeFilterNotes = [];
        if ($filters['paket'] !== '') {
            $activeFilterNotes[] = "Paket {$filters['paket']}";
        }
        if ($filters['aksi'] !== '') {
            $activeFilterNotes[] = 'Aksi '.(AuditLog::ACTION_LABELS[$filters['aksi']] ?? $filters['aksi']);
        }
        if ($filters['peran'] !== '') {
            $activeFilterNotes[] = 'Peran '.(User::ROLES[$filters['peran']] ?? $filters['peran']);
        }
        if ($filters['periode'] !== '') {
            $activeFilterNotes[] = 'Periode '.(AuditLog::PERIOD_OPTIONS[$filters['periode']] ?? $filters['periode']);
        }
        $scopeLabel = ! empty($activeFilterNotes) ? implode(', ', $activeFilterNotes) : 'Seluruh peristiwa';

        // Ekspor log otomatis menghasilkan peristiwa audit baru
        AuditLog::create([
            'actor_id' => $request->user()->id,
            'package_code' => $filters['paket'] !== '' ? $filters['paket'] : null,
            'action' => AuditLog::ACTION_AUDIT_EXPORTED,
            'target_label' => "Ekspor CSV ({$records->count()} peristiwa)",
            'reason' => "Super Admin mengekspor log audit ({$scopeLabel}) ke berkas {$filename}.",
            'result_status' => 'berhasil',
            'source_ref' => "ekspor log Super Admin · Berkas {$filename}",
            'changes' => [
                ['field' => 'Berkas ekspor', 'before' => '-', 'after' => $filename],
                ['field' => 'Cakupan filter', 'before' => '-', 'after' => $scopeLabel],
                ['field' => 'Jumlah peristiwa', 'before' => '-', 'after' => "{$records->count()} baris"],
            ],
            'ip_address' => $request->ip(),
        ]);

        return response()->streamDownload(function () use ($records): void {
            $handle = fopen('php://output', 'w');
            if ($handle === false) {
                return;
            }

            // UTF-8 BOM agar terbuka rapi di Microsoft Excel
            fwrite($handle, "\xEF\xBB\xBF");

            fputcsv($handle, [
                'Kode Peristiwa',
                'Waktu (WIB)',
                'Aktor',
                'Peran',
                'Instansi / Perusahaan',
                'Kode Paket',
                'Aksi',
                'Objek / Ringkasan',
                'Status',
                'Keterangan',
                'Sumber',
            ]);

            foreach ($records as $log) {
                fputcsv($handle, [
                    $log->event_code,
                    $log->occurred_at ? $log->occurred_at->format('Y-m-d H:i:s').' WIB' : '-',
                    $log->display_actor_name,
                    $log->actor_role_label,
                    $log->display_actor_org,
                    $log->package_code ?: '-',
                    $log->action_label,
                    $log->target_label,
                    $log->result_label,
                    $log->reason,
                    $log->source_ref ?: '-',
                ]);
            }

            fclose($handle);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    /**
     * @return array{q: string, periode: string, aksi: string, aktor: string, paket: string, peran: string}
     */
    protected function extractFilters(Request $request): array
    {
        $periode = trim($request->string('periode')->toString());
        $aksi = trim($request->string('aksi')->toString());
        $peran = trim($request->string('peran')->toString());

        return [
            'q' => trim($request->string('q')->toString()),
            'periode' => array_key_exists($periode, AuditLog::PERIOD_OPTIONS) ? $periode : '',
            'aksi' => array_key_exists($aksi, AuditLog::ACTION_LABELS) ? $aksi : '',
            'aktor' => trim($request->string('aktor')->toString()),
            'paket' => trim($request->string('paket')->toString()),
            'peran' => array_key_exists($peran, User::ROLES) ? $peran : '',
        ];
    }

    /**
     * @param  array{q: string, periode: string, aksi: string, aktor: string, paket: string, peran: string}  $filters
     * @return Builder<AuditLog>
     */
    protected function buildFilteredQuery(array $filters): Builder
    {
        return AuditLog::query()
            ->search($filters['q'])
            ->byPeriod($filters['periode'])
            ->when($filters['aksi'] !== '', fn (Builder $q) => $q->where('action', $filters['aksi']))
            ->when($filters['aktor'] !== '', fn (Builder $q) => $q->where('actor_id', $filters['aktor']))
            ->when($filters['paket'] !== '', fn (Builder $q) => $q->where('package_code', $filters['paket']))
            ->when($filters['peran'] !== '', fn (Builder $q) => $q->where('actor_role', $filters['peran']));
    }
}
