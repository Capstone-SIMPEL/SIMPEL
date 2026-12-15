<?php

namespace App\Http\Controllers\Pbj;

use App\Http\Controllers\Controller;
use App\Models\Package;
use App\Models\Participation;
use App\Models\ParticipationDocument;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;

class ParticipantController extends Controller
{
    // ==========================================
    // HALAMAN PESERTA DAN RESPONS VENDOR
    // ==========================================

    public function index(Request $request): View
    {
        // DAFTAR PAKET PENGADAAN

        $packages = Package::published()
            ->latest('published_at')
            ->get();

        $selectedPackage = $request->filled('package')
            ? $packages->firstWhere(
                'kode',
                $request->query('package')
            )
            : $packages->first();

        // PENCARIAN DAN FILTER

        $search = trim(
            (string) $request->query('q', '')
        );

        $status = (string) $request->query('status', '');

        // DATA PESERTA PENGADAAN

        $allParticipants = $selectedPackage
            ? Participation::query()
                ->with(['vendor.user', 'package'])
                ->where('package_id', $selectedPackage->id)
                ->latest('registered_at')
                ->get()
            : collect();

        // RINGKASAN RESPONS VENDOR

        $invitedCount = $allParticipants
            ->whereNotNull('invited_at')
            ->count();

        $registeredCount = $allParticipants
            ->whereNotNull('registered_at')
            ->count();

        $documentCount = $allParticipants
            ->whereNotNull('document_submitted_at')
            ->count();

        $offerCount = $allParticipants
            ->whereNotNull('offer_submitted_at')
            ->count();

        // FILTER DAFTAR PESERTA

        $participants = $allParticipants
            ->filter(function ($participant) use ($search, $status) {

                $company = $participant->vendor
                    ?->nama_perusahaan ?? '';

                $matchesSearch = $search === ''
                    || str_contains(
                        mb_strtolower($company),
                        mb_strtolower($search)
                    );

                $matchesStatus = match ($status) {

                    'invited' =>
                        $participant->is_invited,

                    'registered' =>
                        $participant->is_registered,

                    'document_sent' =>
                        $participant->is_document_submitted,

                    'offer_sent' =>
                        $participant->is_offer_submitted,

                    'not_sent' =>
                        !$participant->is_document_submitted,

                    'passed' =>
                        $participant->administration_status === 'Lulus',

                    'failed' =>
                        $participant->administration_status === 'Gugur',

                    default => true,
                };

                return $matchesSearch && $matchesStatus;

            })
            ->values();

        // DETAIL RESPONS PESERTA TERPILIH

        $selectedParticipant = $request->filled('participant')
            ? $participants->firstWhere(
                'id',
                $request->query('participant')
            )
            : $participants->first();

        // DATA KE HALAMAN ADMIN PBJ

        return view('pbj.participants.index', [

            'packages' => $packages,

            'selectedPackage' => $selectedPackage,

            'participants' => $participants,

            'selectedParticipant' => $selectedParticipant,

            'invitedCount' => $invitedCount,

            'registeredCount' => $registeredCount,

            'documentCount' => $documentCount,

            'offerCount' => $offerCount,

            'search' => $search,

            'status' => $status,

        ]);
    }


    // ==========================================
    // HALAMAN DOKUMEN PESERTA
    // ==========================================

    public function documents(Participation $participation): View
    {
        $participation->load([
            'vendor.user',
            'package',
            'documents.legalDocument',
        ]);

        abort_if(
            ! $participation->vendor || ! $participation->package,
            404,
            'Data peserta tidak ditemukan.'
        );

        return view('pbj.participants.documents', [
            'participation' => $participation,
            'vendor' => $participation->vendor,
            'package' => $participation->package,
            'documents' => $participation->documents,
            'documentSubmitted' => $participation->is_document_submitted,
            'submittedAt' => $participation->document_submitted_at,
        ]);
    }

    public function offer(Participation $participation): View
    {
        $participation->load([
            'vendor.user',
            'package',
            'offer',
        ]);

        abort_if(
            ! $participation->vendor || ! $participation->package,
            404,
            'Data peserta tidak ditemukan.'
        );

        return view('pbj.participants.offer', [
            'participation' => $participation,
            'vendor' => $participation->vendor,
            'package' => $participation->package,
            'offer' => $participation->offer,
            'offerSubmitted' => $participation->is_offer_submitted,
            'submittedAt' => $participation->offer_submitted_at,
        ]);
    }

    public function downloadDocument(ParticipationDocument $document): Response
    {
        $document->load(['participation.vendor', 'participation.package', 'legalDocument']);

        if ($document->hasRealFile()) {
            return Storage::disk('local')->download(
                (string) $document->file_path,
                $document->file_name ?: basename((string) $document->file_path)
            );
        }

        if ($document->legalDocument && $document->legalDocument->hasRealFile()) {
            return Storage::disk('local')->download(
                (string) $document->legalDocument->file_path,
                $document->legalDocument->file_name ?: basename((string) $document->legalDocument->file_path)
            );
        }

        $vendorName = $document->participation?->vendor?->nama_perusahaan ?? '-';
        $package = $document->participation?->package;
        $summary = implode("\n", [
            'SIMPEL — DOKUMEN ADMINISTRASI PESERTA (INTERNAL ADMIN PBJ)',
            str_repeat('=', 56),
            "Perusahaan   : {$vendorName}",
            'Paket        : '.($package ? "{$package->kode} — {$package->nama}" : '-'),
            "Dokumen      : {$document->document_name}",
            'Berkas       : '.($document->file_name ?: '-'),
            "Status       : {$document->status_label}",
            'Waktu Kirim  : '.($document->submitted_at?->translatedFormat('j F Y, H:i').' WIB' ?? '-'),
        ])."\n";

        return response()->streamDownload(static function () use ($summary): void {
            echo $summary;
        }, Str::slug($document->document_name).'.txt', [
            'Content-Type' => 'text/plain; charset=UTF-8',
        ]);
    }

    public function downloadOffer(Participation $participation): Response
    {
        $participation->load(['vendor', 'package', 'offer']);
        $offer = $participation->offer;

        abort_unless($offer !== null, 404, 'Penawaran peserta belum tersedia.');

        if ($offer->hasRealFile()) {
            return Storage::disk('local')->download(
                (string) $offer->file_path,
                $offer->file_name ?: basename((string) $offer->file_path)
            );
        }

        $vendorName = $participation->vendor?->nama_perusahaan ?? '-';
        $package = $participation->package;
        $lines = [
            'SIMPEL — RINGKASAN PENAWARAN HARGA PESERTA (INTERNAL ADMIN PBJ)',
            str_repeat('=', 60),
            "Perusahaan      : {$vendorName}",
            'Paket           : '.($package ? "{$package->kode} — {$package->nama}" : '-'),
            "Status          : {$offer->status_label}",
            'Waktu Kirim     : '.($offer->submitted_at?->translatedFormat('j F Y, H:i').' WIB' ?? '-'),
            str_repeat('-', 60),
        ];

        foreach ($offer->items ?? [] as $idx => $item) {
            $num = $idx + 1;
            $harga = 'Rp'.number_format((int) ($item['harga_satuan'] ?? 0), 0, ',', '.');
            $total = 'Rp'.number_format((int) ($item['total_harga'] ?? 0), 0, ',', '.');
            $lines[] = "{$num}. {$item['nama']} ({$item['jumlah']} {$item['satuan']}) x {$harga} = {$total}";
        }

        $lines[] = str_repeat('-', 60);
        $lines[] = 'Subtotal        : Rp'.number_format($offer->subtotal, 0, ',', '.');
        $lines[] = "PPN ({$offer->ppn_persen}%)       : Rp".number_format($offer->ppn_nominal, 0, ',', '.');
        $lines[] = 'Total Penawaran : Rp'.number_format($offer->total_penawaran, 0, ',', '.');

        $content = implode("\n", $lines)."\n";
        $filename = Str::slug('penawaran-'.($package?->kode ?? 'paket').'-'.$vendorName).'.txt';

        return response()->streamDownload(static function () use ($content): void {
            echo $content;
        }, $filename, [
            'Content-Type' => 'text/plain; charset=UTF-8',
        ]);
    }
}
