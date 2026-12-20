<?php

namespace App\Http\Controllers\Vendor;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Package;
use App\Models\Participation;
use App\Models\VendorNotification;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class ParticipationController extends Controller
{
    public function store(Request $request, Package $package): RedirectResponse
    {
        // Memastikan vendor memiliki profil perusahaan
        $vendor = $request->user()->vendor;

        if (! $vendor) {
            return redirect()
                ->route('vendor.dashboard')
                ->with('error', 'Profil perusahaan belum tersedia.');
        }

        $vendor->setRelation('user', $request->user());

        // Memastikan kelengkapan profil perusahaan sudah 100% sebelum mengikuti pengadaan
        if (! $vendor->hasCompleteCompanyProfile()) {
            $percent = $vendor->profile_completion_percent;

            return redirect()
                ->route('vendor.company.edit')
                ->with(
                    'error',
                    "Profil perusahaan Anda baru terisi {$percent}%. Lengkapi Data perusahaan hingga 100% terlebih dahulu agar dapat mengikuti pengadaan."
                );
        }

        // Memastikan paket sudah dipublikasikan
        if (is_null($package->published_at)) {
            abort(404);
        }

        // Memastikan pendaftaran masih dibuka
        if ($package->tahap !== Package::TAHAP_PENDAFTARAN) {
            return back()->with(
                'error',
                'Paket ini tidak sedang membuka pendaftaran.'
            );
        }

        // Memeriksa batas waktu pendaftaran
        if ($package->batas_administrasi && $package->batas_administrasi->isPast()) {
            return back()->with(
                'error',
                'Batas waktu pendaftaran paket telah berakhir.'
            );
        }

        // Memeriksa apakah vendor sudah pernah mendaftar
        $participation = Participation::firstOrCreate(
            [
                'vendor_id' => $vendor->id,
                'package_id' => $package->id,
            ],
            [
                'status' => 'terdaftar',
                'registered_at' => now(),
            ]
        );

        // Mencegah pendaftaran ganda
        if (! $participation->wasRecentlyCreated) {
            return back()->with(
                'info',
                'Perusahaan Anda sudah terdaftar pada paket ini.'
            );
        }

        // Catat notifikasi untuk vendor & log audit sistem
        VendorNotification::create([
            'vendor_id' => $vendor->id,
            'package_id' => $package->id,
            'title' => 'Pendaftaran paket tercatat',
            'message' => "Keikutsertaan {$vendor->nama_perusahaan} pada paket {$package->nama} ({$package->kode}) telah tersimpan.",
            'type' => VendorNotification::TYPE_SUCCESS,
        ]);

        AuditLog::create([
            'actor_id' => $request->user()->id,
            'package_id' => $package->id,
            'package_code' => $package->kode,
            'action' => AuditLog::ACTION_PARTICIPATION_JOINED,
            'target_label' => "{$vendor->nama_perusahaan} mendaftar paket {$package->kode}",
            'reason' => "Vendor mendaftarkan keikutsertaan pada paket {$package->nama}.",
            'source_ref' => "pendaftaran paket vendor · {$package->kode}",
            'changes' => [
                ['field' => 'Paket pengadaan', 'before' => '-', 'after' => "{$package->kode} — {$package->nama}"],
                ['field' => 'Status keikutsertaan', 'before' => '-', 'after' => 'Terdaftar'],
            ],
            'ip_address' => $request->ip(),
        ]);

        return redirect()
            ->route('vendor.dashboard')
            ->with('status', "Pendaftaran pada paket {$package->nama} berhasil dicatat.");
    }
}
