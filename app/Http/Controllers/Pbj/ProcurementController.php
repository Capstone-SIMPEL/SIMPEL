<?php

namespace App\Http\Controllers;

use App\Models\Announcement;
use App\Models\Package;
use Illuminate\Http\Request;

class ProcurementController extends Controller
{
    public function index(Request $request)
    {
        $query = Package::published()
            ->search($request->string('q')->toString())
            ->when($request->filled('kategori'), fn ($q) => $q->where('kategori', $request->kategori))
            ->when($request->filled('status'), fn ($q) => $q->where('tahap', $request->status))
            ->latest('published_at');

        return view('procurement.index', [
            'packages'     => $query->paginate(4)->withQueryString(),
            'totalCount'   => Package::published()->count(),
            'updatedAt'    => Package::published()->max('updated_at'),
            'categories'   => Package::published()->distinct()->orderBy('kategori')->pluck('kategori'),
            'statuses'     => Package::TAHAP,
            'announcement' => Announcement::latest('published_at')->first(),
        ]);
    }

    public function show(Package $package)
    {
        abort_unless($package->published_at, 404);

        return view('procurement.show', compact('package'));
    }
}
