<?php

namespace App\Http\Controllers\Vendor;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Package;
use App\Models\Participation;
use App\Models\ParticipationOffer;
use App\Models\SystemSetting;
use App\Models\VendorNotification;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;

class PriceOfferController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();
        $vendor = $user->vendor;

        abort_unless($vendor !== null, 404, 'Profil perusahaan untuk akun ini belum tersedia.');

        Package::syncPublishedStages();

        $participations = Participation::query()
            ->with(['package', 'offer'])
            ->where('vendor_id', $vendor->id)
            ->whereHas('package')
            ->latest('registered_at')
            ->get();

        $selectedParticipation = null;
        $requestedCode = trim($request->string('paket')->toString());

        if ($requestedCode !== '') {
            $selectedParticipation = $participations->first(
                fn (Participation $p): bool => $p->package?->kode === $requestedCode
            );
        }

        if (! $selectedParticipation && $participations->isNotEmpty()) {
            $selectedParticipation = $participations->first(
                fn (Participation $p): bool => $p->canSubmitOffer() && ! $p->isOfferDeadlinePassed()
            ) ?? $participations->first(
                fn (Participation $p): bool => $p->canSubmitOffer()
            ) ?? $participations->first();
        }

        $settings = SystemSetting::allAsMap();
        $defaultPpn = max(0, min(100, (int) ($settings['tarif_ppn'] ?? Package::PPN_RATE)));
        $uploadPolicy = $this->resolveUploadPolicy($settings);

        $dkhRows = [];
        $offer = $selectedParticipation?->offer;
        $canSubmitOffer = false;
        $isDeadlinePassed = true;
        $isOfferNotStarted = false;
        $isEditable = false;
        $offerStart = null;
        $deadline = null;
        $ppnRate = $defaultPpn;

        if ($selectedParticipation && $selectedParticipation->package) {
            $package = $selectedParticipation->package;
            $packagePpn = $package->ppn_persen !== null
                ? max(0, min(100, (int) $package->ppn_persen))
                : $defaultPpn;
            $ppnRate = ($offer && $offer->isSubmitted() && $offer->ppn_persen !== null)
                ? (int) $offer->ppn_persen
                : $packagePpn;
            $canSubmitOffer = $selectedParticipation->canSubmitOffer();
            $isDeadlinePassed = $selectedParticipation->isOfferDeadlinePassed();
            $isOfferNotStarted = $selectedParticipation->isOfferWindowNotStarted();
            $isEditable = $canSubmitOffer && ! $isDeadlinePassed && ! $isOfferNotStarted;
            $offerStart = $package->offer_start;
            $deadline = $package->offer_deadline;

            $savedItemsByName = collect($offer?->items ?? [])->keyBy(
                static fn (array $item): string => mb_strtolower(trim((string) ($item['nama'] ?? '')))
            );

            foreach ($package->resolved_dkh_items as $item) {
                $saved = $savedItemsByName->get(mb_strtolower($item['nama']));
                $unitPrice = isset($saved['harga_satuan']) ? (int) $saved['harga_satuan'] : null;

                $dkhRows[] = [
                    'index' => $item['index'],
                    'nama' => $item['nama'],
                    'spesifikasi' => $item['spesifikasi'],
                    'jumlah' => $item['jumlah'],
                    'satuan' => $item['satuan'],
                    'volume_label' => $item['volume_label'],
                    'harga_satuan' => $unitPrice,
                    'total_harga' => $unitPrice !== null ? (int) round($item['jumlah'] * $unitPrice) : 0,
                ];
            }
        }

        return view('vendor.submissions.offers', [
            'vendor' => $vendor,
            'participations' => $participations,
            'selectedParticipation' => $selectedParticipation,
            'offer' => $offer,
            'dkhRows' => $dkhRows,
            'ppnRate' => $ppnRate,
            'canSubmitOffer' => $canSubmitOffer,
            'isDeadlinePassed' => $isDeadlinePassed,
            'isOfferNotStarted' => $isOfferNotStarted,
            'isEditable' => $isEditable,
            'offerStart' => $offerStart,
            'deadline' => $deadline,
            'allowedFormatsLabel' => $uploadPolicy['label'],
            'allowedAcceptAttr' => $uploadPolicy['accept'],
            'maxFileSizeMb' => $uploadPolicy['max_mb'],
        ]);
    }

    /**
     * Simpan draf atau kirim final harga penawaran sebelum tenggat waktu server WIB.
     */
    public function save(Request $request, Participation $participation): RedirectResponse
    {
        $user = $request->user();
        $vendor = $user->vendor;
        $participation->load(['package', 'offer']);

        abort_unless($vendor !== null && $participation->vendor_id === $vendor->id, 403);

        $package = $participation->package;
        abort_unless($package !== null, 404);

        $package->syncStageFromSchedule();

        // Aturan tetap SIMPEL: Administrasi harus lulus sebelum harga
        if (! $participation->canSubmitOffer()) {
            return redirect()
                ->route('vendor.offers.index', ['paket' => $package->kode])
                ->with('error', 'Penawaran harga belum dapat dikirim karena status administrasi Anda belum lulus.');
        }

        // Cek apakah jadwal penawaran harga sudah dibuka (waktu server WIB)
        if ($participation->isOfferWindowNotStarted()) {
            $openAt = $package->offer_start?->copy()->locale('id')->translatedFormat('j F Y, H.i');

            return redirect()
                ->route('vendor.offers.index', ['paket' => $package->kode])
                ->with(
                    'error',
                    $openAt
                        ? "Tahap penawaran harga belum dibuka. Pemasukan harga dimulai pada {$openAt} WIB."
                        : 'Tahap penawaran harga belum dibuka sesuai jadwal paket.'
                );
        }

        // Aturan tetap SIMPEL: Dokumen dan harga terkunci setelah tenggat server WIB
        if ($participation->isOfferDeadlinePassed()) {
            return redirect()
                ->route('vendor.offers.index', ['paket' => $package->kode])
                ->with('error', 'Tenggat waktu pengiriman penawaran harga telah berakhir (waktu server WIB). Data penawaran terkunci.');
        }

        $dkhItems = $package->resolved_dkh_items;
        if (empty($dkhItems)) {
            return redirect()
                ->route('vendor.offers.index', ['paket' => $package->kode])
                ->with('error', 'Daftar item kebutuhan paket belum tersedia sehingga penawaran tidak dapat disusun.');
        }

        $action = $request->string('action', 'submit')->toString() === 'draft' ? 'draft' : 'submit';
        $isFinalSubmit = $action === 'submit';

        // Normalisasi angka rupiah (hapus titik/koma/simbol non-digit)
        $rawPrices = $request->input('harga_satuan', []);
        $cleanPrices = [];
        foreach ($dkhItems as $item) {
            $idx = $item['index'];
            $val = trim((string) ($rawPrices[$idx] ?? ''));
            $digits = preg_replace('/\D+/', '', $val);
            $cleanPrices[$idx] = $digits === '' ? null : (int) $digits;
        }
        $request->merge(['harga_satuan' => $cleanPrices]);

        $settings = SystemSetting::allAsMap();
        $defaultPpn = max(0, min(100, (int) ($settings['tarif_ppn'] ?? Package::PPN_RATE)));
        $ppnRate = $package->ppn_persen !== null
            ? max(0, min(100, (int) $package->ppn_persen))
            : $defaultPpn;
        $uploadPolicy = $this->resolveUploadPolicy($settings);

        $rules = [
            'harga_satuan' => ['required', 'array'],
            'catatan' => ['nullable', 'string', 'max:1000'],
            'file' => [
                'nullable',
                'file',
                'mimes:'.implode(',', $uploadPolicy['mimes']),
                'max:'.($uploadPolicy['max_mb'] * 1024),
            ],
        ];

        $messages = [
            'file.mimes' => "Format dokumen penawaran harus berupa {$uploadPolicy['label']}.",
            'file.max' => "Ukuran dokumen penawaran maksimal {$uploadPolicy['max_mb']} MB.",
        ];

        foreach ($dkhItems as $item) {
            $idx = $item['index'];
            $rules["harga_satuan.{$idx}"] = $isFinalSubmit
                ? ['required', 'integer', 'min:1']
                : ['nullable', 'integer', 'min:0'];
            $messages["harga_satuan.{$idx}.required"] = "Harga satuan untuk \"{$item['nama']}\" wajib diisi.";
            $messages["harga_satuan.{$idx}.min"] = "Harga satuan untuk \"{$item['nama']}\" harus lebih dari Rp0.";
        }

        $validated = $request->validate($rules, $messages);

        // Hitung ulang total secara penuh di sisi server
        $builtItems = [];
        $subtotal = 0;

        foreach ($dkhItems as $item) {
            $idx = $item['index'];
            $unitPrice = (int) ($validated['harga_satuan'][$idx] ?? 0);
            $lineTotal = (int) round($item['jumlah'] * $unitPrice);
            $subtotal += $lineTotal;

            $builtItems[] = [
                'nama' => $item['nama'],
                'spesifikasi' => $item['spesifikasi'],
                'jumlah' => $item['jumlah'],
                'satuan' => $item['satuan'],
                'harga_satuan' => $unitPrice,
                'total_harga' => $lineTotal,
            ];
        }

        $ppnNominal = (int) round($subtotal * ($ppnRate / 100));
        $totalPenawaran = $subtotal + $ppnNominal;

        $existingOffer = $participation->offer;

        /** @var UploadedFile|null $file */
        $file = $request->file('file');
        $fileName = $file ? $file->getClientOriginalName() : $existingOffer?->file_name;
        $mimeType = $file ? ($file->getClientMimeType() ?: $file->getMimeType()) : $existingOffer?->mime_type;
        $fileSize = $file ? $file->getSize() : $existingOffer?->file_size;
        $filePath = $existingOffer?->file_path;

        if ($file) {
            $ext = strtolower($file->getClientOriginalExtension() ?: $file->extension() ?: 'bin');
            $filePath = $file->storeAs("participation-offers/{$participation->id}", Str::uuid7().'.'.$ext, 'local');
        }

        $now = now('Asia/Jakarta');
        $previousTotal = $existingOffer?->total_penawaran;

        DB::transaction(function () use (
            $participation,
            $package,
            $vendor,
            $user,
            $existingOffer,
            $builtItems,
            $subtotal,
            $ppnRate,
            $ppnNominal,
            $totalPenawaran,
            $validated,
            $fileName,
            $filePath,
            $mimeType,
            $fileSize,
            $isFinalSubmit,
            $now,
            $previousTotal,
            $request
        ): void {
            $offerStatus = $isFinalSubmit
                ? ParticipationOffer::STATUS_TERKIRIM
                : ($existingOffer?->isSubmitted() ? ParticipationOffer::STATUS_TERKIRIM : ParticipationOffer::STATUS_DRAF);

            ParticipationOffer::updateOrCreate(
                ['participation_id' => $participation->id],
                [
                    'items' => $builtItems,
                    'subtotal' => $subtotal,
                    'ppn_persen' => $ppnRate,
                    'ppn_nominal' => $ppnNominal,
                    'total_penawaran' => $totalPenawaran,
                    'catatan' => trim((string) ($validated['catatan'] ?? '')) ?: null,
                    'file_name' => $fileName,
                    'file_path' => $filePath,
                    'mime_type' => $mimeType,
                    'file_size' => $fileSize,
                    'status' => $offerStatus,
                    'submitted_at' => $isFinalSubmit ? $now : $existingOffer?->submitted_at,
                ]
            );

            if ($isFinalSubmit) {
                $nextStatus = $participation->status === 'lulus_administrasi'
                    ? 'penawaran'
                    : $participation->status;

                $participation->update([
                    'status' => $nextStatus,
                    'offer_submitted_at' => $now,
                ]);

                $formattedTotal = 'Rp'.number_format($totalPenawaran, 0, ',', '.');
                $formattedSub = 'Rp'.number_format($subtotal, 0, ',', '.');

                VendorNotification::create([
                    'vendor_id' => $vendor->id,
                    'package_id' => $package->id,
                    'title' => 'Penawaran harga terkirim',
                    'message' => "Penawaran harga sebesar {$formattedTotal} (termasuk PPN {$ppnRate}%) untuk paket {$package->nama} ({$package->kode}) telah dikirim sebelum tenggat.",
                    'type' => VendorNotification::TYPE_SUCCESS,
                ]);

                AuditLog::create([
                    'actor_id' => $user->id,
                    'package_id' => $package->id,
                    'package_code' => $package->kode,
                    'action' => AuditLog::ACTION_OFFER_SUBMITTED,
                    'target_label' => "Penawaran harga terkirim ({$package->kode})",
                    'reason' => "Vendor {$vendor->nama_perusahaan} mengirimkan penawaran harga sebelum batas waktu server.",
                    'source_ref' => "pengiriman penawaran harga vendor · {$package->kode}",
                    'changes' => [
                        ['field' => 'Subtotal sebelum PPN', 'before' => '-', 'after' => $formattedSub],
                        ['field' => "Total setelah PPN {$ppnRate}%", 'before' => $previousTotal ? 'Rp'.number_format($previousTotal, 0, ',', '.') : '-', 'after' => $formattedTotal],
                        ['field' => 'Jumlah item DKH', 'before' => '-', 'after' => count($builtItems).' item'],
                    ],
                    'ip_address' => $request->ip(),
                ]);
            }
        });

        if (! $isFinalSubmit) {
            return redirect()
                ->route('vendor.offers.index', ['paket' => $package->kode])
                ->with('info', 'Draf penawaran harga berhasil disimpan. Jangan lupa kirim sebelum batas waktu berakhir.');
        }

        return redirect()
            ->route('vendor.offers.index', ['paket' => $package->kode])
            ->with('status', "Penawaran harga untuk paket {$package->nama} berhasil dikirim pada ".$now->translatedFormat('j F Y, H:i').' WIB.');
    }

    /**
     * Unduh dokumen penawaran milik vendor sendiri.
     */
    public function download(Request $request, Participation $participation): Response
    {
        $vendor = $request->user()->vendor;
        $participation->load(['package', 'offer']);

        abort_unless($vendor !== null && $participation->vendor_id === $vendor->id, 403);
        abort_unless($participation->offer !== null, 404);

        $offer = $participation->offer;

        if ($offer->hasRealFile()) {
            return Storage::disk('local')->download(
                (string) $offer->file_path,
                $offer->file_name ?: basename((string) $offer->file_path)
            );
        }

        $package = $participation->package;
        $lines = [
            'SIMPEL — FAKULTAS PSIKOLOGI UNIVERSITAS INDONESIA',
            'RINGKASAN PENAWARAN HARGA VENDOR',
            str_repeat('=', 56),
            "Perusahaan      : {$vendor->nama_perusahaan}",
            'Paket           : '.($package ? "{$package->kode} — {$package->nama}" : '-'),
            "Status          : {$offer->status_label}",
            'Waktu Kirim     : '.($offer->submitted_at?->translatedFormat('j F Y, H:i').' WIB' ?? 'Belum dikirim'),
            str_repeat('-', 56),
        ];

        foreach ($offer->items ?? [] as $idx => $item) {
            $num = $idx + 1;
            $harga = 'Rp'.number_format((int) ($item['harga_satuan'] ?? 0), 0, ',', '.');
            $total = 'Rp'.number_format((int) ($item['total_harga'] ?? 0), 0, ',', '.');
            $lines[] = "{$num}. {$item['nama']} ({$item['jumlah']} {$item['satuan']}) x {$harga} = {$total}";
        }

        $lines[] = str_repeat('-', 56);
        $lines[] = 'Subtotal        : Rp'.number_format($offer->subtotal, 0, ',', '.');
        $lines[] = "PPN ({$offer->ppn_persen}%)       : Rp".number_format($offer->ppn_nominal, 0, ',', '.');
        $lines[] = 'Total Penawaran : Rp'.number_format($offer->total_penawaran, 0, ',', '.');

        if ($offer->catatan) {
            $lines[] = "Catatan         : {$offer->catatan}";
        }

        $content = implode("\n", $lines)."\n";
        $filename = Str::slug('penawaran-'.($package?->kode ?? 'paket').'-'.$vendor->nama_perusahaan).'.txt';

        return response()->streamDownload(static function () use ($content): void {
            echo $content;
        }, $filename, [
            'Content-Type' => 'text/plain; charset=UTF-8',
        ]);
    }

    /**
     * @param  array<string, string>  $settings
     * @return array{mimes: list<string>, label: string, accept: string, max_mb: int}
     */
    protected function resolveUploadPolicy(array $settings): array
    {
        $rawFormats = array_values(array_filter(array_map(
            static fn (string $ext): string => strtoupper(trim($ext)),
            explode(',', (string) ($settings['format_unggah'] ?? 'PDF,JPG,PNG'))
        )));

        if (empty($rawFormats)) {
            $rawFormats = ['PDF', 'JPG', 'PNG'];
        }

        $mimes = [];
        $accept = [];
        foreach ($rawFormats as $format) {
            $lower = strtolower($format);
            $mimes[] = $lower;
            $accept[] = ".{$lower}";
            if ($lower === 'jpg') {
                $mimes[] = 'jpeg';
                $accept[] = '.jpeg';
            }
        }

        return [
            'mimes' => array_values(array_unique($mimes)),
            'label' => implode(', ', $rawFormats),
            'accept' => implode(',', array_unique($accept)),
            'max_mb' => max(1, min(50, (int) ($settings['ukuran_maks_berkas_mb'] ?? 10))),
        ];
    }
}
