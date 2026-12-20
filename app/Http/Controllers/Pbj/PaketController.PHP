<?php

namespace App\Http\Controllers\Pbj;

use App\Http\Controllers\Controller;
use App\Http\Requests\SimpanPaketRequest;
use App\Models\PaketDokumen;
use App\Models\PaketPengadaan;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PaketController extends Controller
{
    public function index(Request $request)
    {
        $tahun = (int) $request->input('tahun', now()->year);

        $hitung = PaketPengadaan::where('tahun', $tahun)
            ->selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status');

        $pakets = PaketPengadaan::where('tahun', $tahun)
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->status))
            ->when($request->filled('q'), fn ($q) => $q->where(function ($w) use ($request) {
                $w->where('nama', 'like', "%{$request->q}%")->orWhere('kode', 'like', "%{$request->q}%");
            }))
            ->latest('updated_at')->paginate(15)->withQueryString();

        return view('pbj.paket.index', compact('pakets', 'hitung', 'tahun'));
    }

    public function create()
    {
        return view('pbj.paket.create');
    }

    public function store(SimpanPaketRequest $request): RedirectResponse
    {
        $data = $request->safe()->except('dokumen');

        $paket = DB::transaction(function () use ($data, $request) {
            $paket = PaketPengadaan::create($data + [
                'kode'        => PaketPengadaan::buatKode((int) $data['tahun']),
                'status'      => 'draf',
                'dibuat_oleh' => $request->user()?->id,
            ]);
            $this->simpanDokumen($paket, $request);

            return $paket;
        });

        return $this->kembali($request, $paket);
    }

    public function edit(PaketPengadaan $paket)
    {
        $paket->load('dokumens');

        return view('pbj.paket.edit', compact('paket'));
    }

    public function update(SimpanPaketRequest $request, PaketPengadaan $paket): RedirectResponse
    {
        abort_unless($paket->status === 'draf', 403, 'Hanya paket berstatus draf yang dapat diubah di halaman ini.');

        DB::transaction(function () use ($request, $paket) {
            $paket->update($request->safe()->except('dokumen'));
            $paket->touch();
            $this->simpanDokumen($paket, $request);
        });

        return $this->kembali($request, $paket);
    }

    public function unduhDokumen(PaketDokumen $dokumen): StreamedResponse
    {
        return Storage::disk('local')->download($dokumen->path, $dokumen->nama_asli);
    }

    public function hapusDokumen(PaketDokumen $dokumen): RedirectResponse
    {
        $paket = $dokumen->paket;
        abort_unless($paket->status === 'draf', 403);

        Storage::disk('local')->delete($dokumen->path);
        $dokumen->delete();

        return redirect()->route('pbj.paket.edit', $paket)->with('sukses', 'Dokumen dihapus.');
    }

    private function simpanDokumen(PaketPengadaan $paket, Request $request): void
    {
        foreach ($request->file('dokumen', []) as $file) {
            $paket->dokumens()->create([
                'nama_asli' => $file->getClientOriginalName(),
                'path'      => $file->store("paket-dokumen/{$paket->id}", 'local'),
                'ukuran'    => $file->getSize(),
            ]);
        }
    }

    private function kembali(Request $request, PaketPengadaan $paket): RedirectResponse
    {
        // "Simpan & lanjut" membuka bagian Jadwal; "Simpan draf" tetap di halaman edit.
        $anchor = $request->input('aksi') === 'lanjut' ? '#s3' : '';

        return redirect()->to(route('pbj.paket.edit', $paket) . $anchor)
            ->with('sukses', 'Draf berhasil disimpan.');
    }
}
