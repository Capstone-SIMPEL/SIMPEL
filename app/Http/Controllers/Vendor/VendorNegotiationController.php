<?php

namespace App\Http\Controllers\Vendor;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Package;
use App\Models\Participation;
use App\Models\PriceNegotiation;
use App\Models\SystemSetting;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class VendorNegotiationController extends Controller
{
    public function index(Request $request): View
    {
        $vendor = $request->user()->vendor;
        abort_unless($vendor !== null, 404, 'Profil perusahaan untuk akun ini belum tersedia.');

        Package::syncPublishedStages();

        $participations = Participation::query()
            ->with(['package', 'offer', 'negotiations.recorder'])
            ->where('vendor_id', $vendor->id)
            ->whereHas('negotiations')
            ->latest('registered_at')
            ->get();

        $selectedParticipation = null;
        $requestedCode = trim((string) $request->query('paket', ''));

        if ($requestedCode !== '') {
            $selectedParticipation = $participations->first(
                fn (Participation $p): bool => $p->package?->kode === $requestedCode
            );
        }

        if (! $selectedParticipation) {
            $selectedParticipation = $participations->first();
        }

        $settings = SystemSetting::allAsMap();
        $defaultPpn = max(0, min(30, (int) ($settings['tarif_ppn'] ?? Package::PPN_RATE)));

        $package = $selectedParticipation?->package;
        $ppnRate = $package?->ppn_persen ?? $defaultPpn;
        $negotiations = $selectedParticipation?->negotiations->sortBy('round')->values() ?? collect();
        $activeRound = $negotiations->last();
        $previousRound = $negotiations->count() > 1 ? $negotiations->slice(-2, 1)->first() : null;

        return view('vendor.negotiations.index', [
            'vendor' => $vendor,
            'participations' => $participations,
            'selectedParticipation' => $selectedParticipation,
            'package' => $package,
            'ppnRate' => $ppnRate,
            'negotiations' => $negotiations,
            'activeRound' => $activeRound,
            'previousRound' => $previousRound,
            'maxRounds' => PriceNegotiation::MAX_ROUNDS,
        ]);
    }

    public function respond(Request $request, PriceNegotiation $negotiation): RedirectResponse
    {
        $user = $request->user();
        $vendor = $user->vendor;
        $negotiation->load(['participation', 'package']);

        abort_unless($vendor !== null && $negotiation->vendor_id === $vendor->id, 403);

        $negotiation->package?->syncStageFromSchedule();

        if ($negotiation->participation?->negotiation_closed_at !== null) {
            return redirect()
                ->route('vendor.negotiations.index', ['paket' => $negotiation->package?->kode])
                ->with('error', 'Negosiasi untuk paket ini telah ditutup oleh Admin PBJ.');
        }

        if ($negotiation->status !== PriceNegotiation::STATUS_MENUNGGU) {
            return redirect()
                ->route('vendor.negotiations.index', ['paket' => $negotiation->package?->kode])
                ->with('error', "Respons putaran {$negotiation->round} sudah dikirim. Menunggu permintaan putaran berikutnya atau penutupan negosiasi dari Admin PBJ.");
        }

        $rawPrice = trim((string) $request->input('harga_akhir_sebelum_ppn', ''));
        $digits = preg_replace('/\D+/', '', $rawPrice);
        $request->merge([
            'harga_akhir_sebelum_ppn' => $digits === '' ? null : (int) $digits,
        ]);

        $validated = $request->validate([
            'harga_akhir_sebelum_ppn' => ['required', 'integer', 'min:1'],
            'tanggapan_vendor' => ['required', 'string', 'max:2000'],
        ], [
            'harga_akhir_sebelum_ppn.required' => 'Harga akhir sebelum PPN wajib diisi.',
            'harga_akhir_sebelum_ppn.min' => 'Harga akhir harus lebih dari Rp0.',
            'tanggapan_vendor.required' => 'Pesan kepada Admin PBJ wajib diisi.',
        ]);

        $prevPrice = (int) $negotiation->harga_negosiasi_sebelum_ppn;
        $newPrice = (int) $validated['harga_akhir_sebelum_ppn'];
        $ppnRate = (int) $negotiation->ppn_persen;
        $ppnNominal = (int) round($newPrice * ($ppnRate / 100));
        $totalSetelahPpn = $newPrice + $ppnNominal;

        $negotiation->update([
            'harga_negosiasi_sebelum_ppn' => $newPrice,
            'ppn_nominal' => $ppnNominal,
            'total_setelah_ppn' => $totalSetelahPpn,
            'tanggapan_vendor' => trim($validated['tanggapan_vendor']),
            'status' => PriceNegotiation::STATUS_DISEPAKATI,
        ]);

        AuditLog::create([
            'actor_id' => $user->id,
            'package_id' => $negotiation->package_id,
            'package_code' => $negotiation->package?->kode,
            'action' => AuditLog::ACTION_PRICE_CHANGED,
            'target_label' => "Respons negosiasi putaran {$negotiation->round} — {$vendor->nama_perusahaan}",
            'reason' => trim($validated['tanggapan_vendor']),
            'source_ref' => 'negosiasi vendor · '.($negotiation->package?->kode ?? ''),
            'changes' => [
                ['field' => 'Putaran', 'before' => '-', 'after' => "Putaran {$negotiation->round}"],
                [
                    'field' => 'Harga sebelum PPN',
                    'before' => 'Rp'.number_format($prevPrice, 0, ',', '.'),
                    'after' => 'Rp'.number_format($newPrice, 0, ',', '.'),
                ],
                [
                    'field' => 'Total setelah PPN',
                    'before' => '-',
                    'after' => 'Rp'.number_format($totalSetelahPpn, 0, ',', '.'),
                ],
            ],
            'ip_address' => $request->ip(),
        ]);

        return redirect()
            ->route('vendor.negotiations.index', ['paket' => $negotiation->package?->kode])
            ->with('status', "Respons negosiasi putaran {$negotiation->round} berhasil dikirim kepada Admin PBJ.");
    }
}
