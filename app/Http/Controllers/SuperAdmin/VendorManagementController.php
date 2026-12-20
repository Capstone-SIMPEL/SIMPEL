<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Http\Requests\SuperAdmin\UpdateVendorRequest;
use App\Models\AuditLog;
use App\Models\User;
use App\Models\Vendor;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class VendorManagementController extends Controller
{
    public function index(Request $request): View
    {
        $search = trim($request->string('q')->toString());
        $category = trim($request->string('kategori')->toString());
        $status = trim($request->string('status')->toString());

        $vendors = Vendor::query()
            ->with('user')
            ->withCount('histories')
            ->search($search)
            ->byCategory($category)
            ->byDirectoryStatus($status)
            ->orderBy('nama_perusahaan')
            ->paginate(5)
            ->withQueryString();

        $selectedVendor = null;
        $selectedId = trim($request->string('vendor')->toString()) ?: trim((string) old('edit_vendor_id', ''));

        if ($selectedId !== '') {
            $selectedVendor = Vendor::with(['user', 'histories'])->withCount('histories')->find($selectedId);
        }

        if (! $selectedVendor && $vendors->isNotEmpty()) {
            $firstId = $vendors->first()->id;
            $selectedVendor = Vendor::with(['user', 'histories'])->withCount('histories')->find($firstId);
        }

        // KPI metrics
        $totalVendors = Vendor::count();
        $totalCategories = Vendor::distinct()->count('kategori_usaha');
        $activeAccounts = Vendor::whereHas('user', fn ($q) => $q->where('status', User::STATUS_AKTIF))->count();
        $inactiveAccounts = max(0, $totalVendors - $activeAccounts);
        $completeProfiles = Vendor::profileComplete()->count();
        $incompleteProfiles = max(0, $totalVendors - $completeProfiles);
        $withHistoryCount = Vendor::has('histories')->count();

        $businessEntityTypes = Vendor::availableBusinessEntityTypes();
        $businessCategories = Vendor::availableBusinessCategories();
        $categories = collect($businessCategories)
            ->merge(Vendor::query()->distinct()->pluck('kategori_usaha'))
            ->filter()
            ->unique()
            ->sort()
            ->values();

        return view('superadmin.vendors.index', [
            'vendors' => $vendors,
            'selectedVendor' => $selectedVendor,
            'stats' => [
                'totalVendors' => $totalVendors,
                'totalCategories' => $totalCategories,
                'activeAccounts' => $activeAccounts,
                'inactiveAccounts' => $inactiveAccounts,
                'completeProfiles' => $completeProfiles,
                'incompleteProfiles' => $incompleteProfiles,
                'withHistoryCount' => $withHistoryCount,
            ],
            'categories' => $categories,
            'businessEntityTypes' => $businessEntityTypes,
            'businessCategories' => $businessCategories,
            'statuses' => Vendor::DIRECTORY_STATUSES,
            'filters' => [
                'q' => $search,
                'kategori' => $category,
                'status' => array_key_exists($status, Vendor::DIRECTORY_STATUSES) ? $status : '',
            ],
        ]);
    }

    public function update(UpdateVendorRequest $request, Vendor $vendor): RedirectResponse
    {
        $validated = $request->validated();
        $actor = $request->user();
        $vendor->load('user');

        $before = [
            'nama_perusahaan' => $vendor->nama_perusahaan,
            'bentuk_badan_usaha' => $vendor->bentuk_badan_usaha,
            'nib' => $vendor->nib,
            'npwp' => $vendor->npwp,
            'kategori_usaha' => $vendor->kategori_usaha,
            'alamat' => $vendor->alamat,
            'nama_penanggung_jawab' => $vendor->nama_penanggung_jawab,
            'nomor_telepon' => $vendor->nomor_telepon,
            'email' => $vendor->user?->email,
        ];

        DB::transaction(function () use ($vendor, $validated, $before, $actor, $request): void {
            $isComplete = filled($validated['nib']) && filled($validated['npwp']) && filled($validated['alamat']);

            $existingTags = $vendor->effective_categories;
            $syncedTags = array_values(array_unique(array_merge(
                [$validated['kategori_usaha']],
                array_filter($existingTags, static fn (string $tag): bool => $tag !== $before['kategori_usaha'])
            )));

            $vendor->update([
                'nama_perusahaan' => $validated['nama_perusahaan'],
                'bentuk_badan_usaha' => $validated['bentuk_badan_usaha'],
                'nib' => $validated['nib'] !== '' ? $validated['nib'] : null,
                'npwp' => $validated['npwp'] !== '' ? $validated['npwp'] : null,
                'kategori_usaha' => $validated['kategori_usaha'],
                'kategori_usaha_tags' => $syncedTags,
                'alamat' => $validated['alamat'] !== '' ? $validated['alamat'] : null,
                'nama_penanggung_jawab' => $validated['nama_penanggung_jawab'],
                'nomor_telepon' => $validated['nomor_telepon'],
                'email_perusahaan' => $validated['email'],
                'status_verifikasi' => $isComplete
                    ? Vendor::STATUS_TERVERIFIKASI
                    : Vendor::STATUS_BELUM_LENGKAP,
            ]);

            if ($vendor->user) {
                $vendor->user->update([
                    'name' => $validated['nama_penanggung_jawab'],
                    'email' => $validated['email'],
                ]);
            }

            $changedFields = [];
            if ($before['nama_perusahaan'] !== $vendor->nama_perusahaan || $before['bentuk_badan_usaha'] !== $vendor->bentuk_badan_usaha) {
                $changedFields[] = 'identitas perusahaan';
            }
            if ($before['nib'] !== $vendor->nib || $before['npwp'] !== $vendor->npwp) {
                $changedFields[] = 'legalitas (NIB/NPWP)';
            }
            if ($before['kategori_usaha'] !== $vendor->kategori_usaha || $before['alamat'] !== $vendor->alamat) {
                $changedFields[] = 'kategori/alamat';
            }
            if (
                $before['nama_penanggung_jawab'] !== $vendor->nama_penanggung_jawab
                || $before['nomor_telepon'] !== $vendor->nomor_telepon
                || $before['email'] !== $validated['email']
            ) {
                $changedFields[] = 'kontak/email PIC';
            }

            $summary = ! empty($changedFields)
                ? 'Memperbarui '.implode(', ', $changedFields).' vendor.'
                : 'Data profil vendor disimpan ulang oleh Super Admin.';

            AuditLog::create([
                'actor_id' => $actor->id,
                'target_user_id' => $vendor->user_id,
                'action' => AuditLog::ACTION_VENDOR_UPDATED,
                'target_label' => "{$vendor->nama_perusahaan} ({$validated['email']})",
                'reason' => $summary,
                'changes' => [
                    'before' => $before,
                    'after' => [
                        'nama_perusahaan' => $vendor->nama_perusahaan,
                        'bentuk_badan_usaha' => $vendor->bentuk_badan_usaha,
                        'nib' => $vendor->nib,
                        'npwp' => $vendor->npwp,
                        'kategori_usaha' => $vendor->kategori_usaha,
                        'alamat' => $vendor->alamat,
                        'nama_penanggung_jawab' => $vendor->nama_penanggung_jawab,
                        'nomor_telepon' => $vendor->nomor_telepon,
                        'email' => $validated['email'],
                    ],
                ],
                'ip_address' => $request->ip(),
            ]);
        });

        return redirect()
            ->route('superadmin.vendors.index', array_filter([
                'q' => $request->input('filter_q'),
                'kategori' => $request->input('filter_kategori'),
                'status' => $request->input('filter_status'),
                'page' => $request->input('filter_page'),
                'vendor' => $vendor->id,
            ]))
            ->with('status', "Perubahan data vendor {$vendor->nama_perusahaan} berhasil disimpan dan dicatat ke log audit.");
    }
}
