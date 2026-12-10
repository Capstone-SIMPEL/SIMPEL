<?php

namespace App\Http\Controllers\Vendor;

use App\Http\Controllers\Controller;
use App\Models\Package;
use App\Models\Participation;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class ParticipationController extends Controller
{
    public function store(
        Request $request,
        Package $package
    ): RedirectResponse {

        // Memastikan vendor memiliki profil perusahaan
        $vendor = $request->user()->vendor;

        if (! $vendor) {
            return redirect()
                ->route('vendor.dashboard')
                ->with('error', 'Profil perusahaan belum tersedia.');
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
        if (
            $package->batas_administrasi &&
            $package->batas_administrasi->isPast()
        ) {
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

        return redirect()
            ->route('vendor.dashboard')
            ->with(
                'success',
                'Pendaftaran pengadaan berhasil dilakukan.'
            );
    }
}
