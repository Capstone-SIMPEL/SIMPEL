<?php

namespace App\Http\Controllers\Pbj;

use App\Http\Controllers\Controller;
use App\Models\Package;
use App\Models\Participation;
use Illuminate\Http\Request;
use Illuminate\View\View;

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
        // MENGAMBIL INFORMASI PESERTA PENGADAAN

        $participation->load([
            'vendor.user',
            'package',
        ]);

        // MEMASTIKAN DATA PESERTA TERSEDIA

        abort_if(
            !$participation->vendor || !$participation->package,
            404,
            'Data peserta tidak ditemukan.'
        );

        // INFORMASI VENDOR DAN PAKET PENGADAAN

        $vendor = $participation->vendor;

        $package = $participation->package;

        // STATUS PENGIRIMAN DOKUMEN

        $documentSubmitted = $participation->is_document_submitted;

        $submittedAt = $participation->document_submitted_at;

        // DATA KE HALAMAN DOKUMEN PESERTA

        return view('pbj.participants.documents', [

            'participation' => $participation,

            'vendor' => $vendor,

            'package' => $package,

            'documentSubmitted' => $documentSubmitted,

            'submittedAt' => $submittedAt,

        ]);
    }


    // ==========================================
    // HALAMAN DETAIL PENAWARAN VENDOR
    // ==========================================

    public function offer(Participation $participation): View
    {
        // MENGAMBIL INFORMASI PESERTA PENGADAAN

        $participation->load([
            'vendor.user',
            'package',
        ]);

        // MEMASTIKAN DATA PESERTA TERSEDIA

        abort_if(
            !$participation->vendor || !$participation->package,
            404,
            'Data peserta tidak ditemukan.'
        );

        // INFORMASI VENDOR DAN PAKET PENGADAAN

        $vendor = $participation->vendor;

        $package = $participation->package;

        // STATUS PENGIRIMAN PENAWARAN HARGA

        $offerSubmitted = $participation->is_offer_submitted;

        $submittedAt = $participation->offer_submitted_at;

        // DATA KE HALAMAN DETAIL PENAWARAN

        return view('pbj.participants.offer', [

            'participation' => $participation,

            'vendor' => $vendor,

            'package' => $package,

            'offerSubmitted' => $offerSubmitted,

            'submittedAt' => $submittedAt,

        ]);
    }
}
