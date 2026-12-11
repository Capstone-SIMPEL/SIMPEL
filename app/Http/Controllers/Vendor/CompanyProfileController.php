<?php

namespace App\Http\Controllers\Vendor;

use App\Http\Controllers\Controller;
use App\Http\Requests\Vendor\UpdateCompanyProfileRequest;
use App\Models\AuditLog;
use App\Models\Vendor;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class CompanyProfileController extends Controller
{
    /**
     * Tampilkan halaman Data perusahaan milik akun vendor yang sedang login.
     */
    public function edit(Request $request): View
    {
        $user = $request->user();
        $vendor = $user->vendor;

        abort_unless($vendor !== null, 404, 'Profil perusahaan untuk akun ini belum tersedia.');

        $availableCategories = Vendor::availableBusinessCategories();

        $provinceCitiesMap = Vendor::PROVINSI_KOTA;
        if (filled($vendor->provinsi) && ! array_key_exists($vendor->provinsi, $provinceCitiesMap)) {
            $provinceCitiesMap[$vendor->provinsi] = filled($vendor->kota_kabupaten)
                ? [$vendor->kota_kabupaten]
                : [];
        } elseif (
            filled($vendor->provinsi)
            && filled($vendor->kota_kabupaten)
            && ! in_array($vendor->kota_kabupaten, $provinceCitiesMap[$vendor->provinsi], true)
        ) {
            array_unshift($provinceCitiesMap[$vendor->provinsi], $vendor->kota_kabupaten);
        }

        return view('vendor.company.edit', [
            'user' => $user,
            'vendor' => $vendor,
            'businessTypes' => Vendor::BENTUK_BADAN_USAHA,
            'availableCategories' => $availableCategories,
            'provinceCitiesMap' => $provinceCitiesMap,
            'profileChecks' => $vendor->company_profile_checks,
            'completionPercent' => $vendor->profile_completion_percent,
        ]);
    }

    /**
     * Simpan perubahan Data perusahaan milik akun vendor yang sedang login.
     */
    public function update(UpdateCompanyProfileRequest $request): RedirectResponse
    {
        $user = $request->user();
        $vendor = $user->vendor;

        abort_unless($vendor !== null, 404, 'Profil perusahaan untuk akun ini belum tersedia.');

        $validated = $request->validated();
        $tags = $validated['kategori_usaha_tags'];
        $primaryCategory = $tags[0];

        $before = [
            'nama_perusahaan' => $vendor->nama_perusahaan,
            'bentuk_badan_usaha' => $vendor->bentuk_badan_usaha,
            'tahun_berdiri' => $vendor->tahun_berdiri,
            'nib' => $vendor->nib,
            'npwp' => $vendor->npwp,
            'kategori_usaha_tags' => $vendor->effective_categories,
            'alamat' => $vendor->alamat,
            'kota_kabupaten' => $vendor->kota_kabupaten,
            'provinsi' => $vendor->provinsi,
            'kode_pos' => $vendor->kode_pos,
            'nama_penanggung_jawab' => $vendor->nama_penanggung_jawab,
            'nomor_telepon' => $vendor->nomor_telepon,
            'email_perusahaan' => $vendor->company_email,
        ];

        $after = [
            'nama_perusahaan' => $validated['nama_perusahaan'],
            'bentuk_badan_usaha' => $validated['bentuk_badan_usaha'],
            'tahun_berdiri' => $validated['tahun_berdiri'] !== null ? (int) $validated['tahun_berdiri'] : null,
            'nib' => $validated['nib'],
            'npwp' => $validated['npwp'],
            'kategori_usaha_tags' => $tags,
            'alamat' => $validated['alamat'],
            'kota_kabupaten' => $validated['kota_kabupaten'],
            'provinsi' => $validated['provinsi'],
            'kode_pos' => $validated['kode_pos'],
            'nama_penanggung_jawab' => $validated['nama_penanggung_jawab'],
            'nomor_telepon' => $validated['nomor_telepon'],
            'email_perusahaan' => $validated['email_perusahaan'],
        ];

        if ($before == $after) {
            return redirect()
                ->route('vendor.company.edit')
                ->with('info', 'Tidak ada perubahan pada data perusahaan.');
        }

        DB::transaction(function () use ($vendor, $user, $after, $primaryCategory, $before, $request): void {
            $vendor->update([
                'nama_perusahaan' => $after['nama_perusahaan'],
                'bentuk_badan_usaha' => $after['bentuk_badan_usaha'],
                'tahun_berdiri' => $after['tahun_berdiri'],
                'nib' => $after['nib'],
                'npwp' => $after['npwp'],
                'kategori_usaha' => $primaryCategory,
                'kategori_usaha_tags' => $after['kategori_usaha_tags'],
                'alamat' => $after['alamat'],
                'kota_kabupaten' => $after['kota_kabupaten'],
                'provinsi' => $after['provinsi'],
                'kode_pos' => $after['kode_pos'],
                'nama_penanggung_jawab' => $after['nama_penanggung_jawab'],
                'nomor_telepon' => $after['nomor_telepon'],
                'email_perusahaan' => $after['email_perusahaan'],
            ]);

            if ($user->name !== $after['nama_penanggung_jawab']) {
                $user->update(['name' => $after['nama_penanggung_jawab']]);
            }

            AuditLog::create([
                'actor_id' => $user->id,
                'target_user_id' => $user->id,
                'action' => AuditLog::ACTION_VENDOR_UPDATED,
                'target_label' => "Pembaruan profil {$after['nama_perusahaan']}",
                'reason' => 'Vendor memperbarui identitas, alamat, dan kontak perusahaan.',
                'source_ref' => 'halaman Data perusahaan vendor',
                'changes' => [
                    'before' => $before,
                    'after' => $after,
                ],
                'ip_address' => $request->ip(),
            ]);
        });

        return redirect()
            ->route('vendor.company.edit')
            ->with('status', 'Data perusahaan berhasil diperbarui.');
    }
}
