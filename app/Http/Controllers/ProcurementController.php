<?php

namespace App\Http\Controllers;

use App\Models\Announcement;
use App\Models\Package;
use App\Models\ProcurementCategory;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ProcurementController extends Controller
{
    public function index(Request $request): View
    {
        $search = trim($request->string('q')->toString());
        $category = trim($request->string('kategori')->toString());
        $status = trim($request->string('status')->toString());

        $packages = Package::published()
            ->search($search)
            ->byCategory($category)
            ->byStage($status)
            ->latest('published_at')
            ->paginate(4)
            ->withQueryString();

        $publishedSummary = Package::published();
        $latestUpdate = (clone $publishedSummary)->max('updated_at');

        $masterCategories = ProcurementCategory::activeNames();
        $categories = $masterCategories->isNotEmpty()
            ? $masterCategories
            : (clone $publishedSummary)
                ->distinct()
                ->orderBy('kategori')
                ->pluck('kategori');

        return view('procurement.index', [
            'packages' => $packages,
            'totalCount' => (clone $publishedSummary)->count(),
            'updatedAt' => $latestUpdate ? Carbon::parse($latestUpdate) : null,
            'categories' => $categories,
            'statuses' => Package::TAHAP,
            'announcement' => Announcement::published()
                ->latest('published_at')
                ->first(),
            'filters' => [
                'q' => $search,
                'kategori' => $category,
                'status' => array_key_exists($status, Package::TAHAP) ? $status : '',
            ],
        ]);
    }

    public function show(Package $package): View
    {
        abort_unless($package->published_at !== null, 404);

        return view('procurement.show', [
            'package' => $package,
        ]);
    }

    public function announcements(): View
    {
        $announcements = Announcement::published()
            ->latest('published_at')
            ->paginate(6);

        return view('procurement.announcements', [
            'announcements' => $announcements,
        ]);
    }

    public function guide(): View
    {
        return view('procurement.guide');
    }
}
