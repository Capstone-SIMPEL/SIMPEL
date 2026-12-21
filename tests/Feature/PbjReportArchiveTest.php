<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\Package;
use App\Models\Participation;
use App\Models\User;
use App\Models\VendorEvaluation;
use App\Models\VendorEvaluationAspect;
use App\Models\VendorHistory;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PbjReportArchiveTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_only_admin_pbj_can_access_reports_and_archive_page(): void
    {
        $vendor = User::where('role', User::ROLE_VENDOR)->where('status', User::STATUS_AKTIF)->firstOrFail();
        $superAdmin = User::where('role', User::ROLE_SUPERADMIN)->firstOrFail();
        $adminPbj = User::where('email', 'alya.prameswari@gmail.com')->firstOrFail();

        $this->get(route('pbj.reports.index'))->assertRedirect('/login');
        $this->actingAs($vendor)->get(route('pbj.reports.index'))->assertForbidden();
        $this->actingAs($superAdmin)->get(route('pbj.reports.index'))->assertForbidden();

        $response = $this->actingAs($adminPbj)->get(route('pbj.reports.index'));
        $response->assertOk();
        $response->assertSee('Laporan, arsip &amp; penilaian vendor', false);
        $response->assertSee('Ekspor laporan');
        $response->assertSee('Total paket periode');
        $response->assertSee('Keikutsertaan vendor');
        $response->assertSee('Paket gagal / dibatalkan');
        $response->assertSee('Rata-rata penilaian');
        $response->assertSee('Rekap &amp; riwayat paket', false);
        $response->assertSee('Arsip terpilih');
        $response->assertSee('Unduh ZIP paket');
        $response->assertSee('Ekspor rekap PDF');
        $response->assertSee('Ekspor tabel CSV');
        $response->assertSee('Pencarian dokumen');
        $response->assertSee('Jejak audit detail');
        $response->assertSee('Penilaian vendor terpilih');
        $response->assertSee('Riwayat skor vendor');
    }

    public function test_admin_pbj_can_export_report_zip_pdf_and_csv_for_selected_package(): void
    {
        $adminPbj = User::where('email', 'alya.prameswari@gmail.com')->firstOrFail();
        $pkg14 = Package::where('kode', 'PKT-2026-014')->firstOrFail();

        // 1. Ekspor laporan CSV keseluruhan
        $overall = $this->actingAs($adminPbj)->get(route('pbj.reports.export'));
        $overall->assertOk();
        $overallContent = $overall->streamedContent();
        $this->assertStringContainsString('PKT-2026-014', $overallContent);
        $this->assertStringContainsString('Pengadaan Switch Jaringan', $overallContent);

        // 2. Unduh ZIP paket (valid PKZIP header PK\x03\x04)
        $zip = $this->actingAs($adminPbj)->get(route('pbj.reports.download-zip', $pkg14));
        $zip->assertOk();
        $zip->assertHeader('Content-Type', 'application/zip');
        $zipBytes = $zip->getContent();
        $this->assertStringStartsWith("PK\x03\x04", $zipBytes);
        $this->assertStringContainsString('PKT-2026-014/Internal/Rekap_pengadaan.txt', $zipBytes);
        $this->assertStringContainsString('PKT-2026-014/CTN/Administrasi/', $zipBytes);

        // 3. Ekspor rekap PDF (valid %PDF-1.4 binary)
        $pdf = $this->actingAs($adminPbj)->get(route('pbj.reports.export-pdf', $pkg14));
        $pdf->assertOk();
        $pdf->assertHeader('Content-Type', 'application/pdf');
        $pdfBytes = $pdf->getContent();
        $this->assertStringStartsWith('%PDF-1.4', $pdfBytes);
        $this->assertStringContainsString('PKT-2026-014', $pdfBytes);

        // 4. Ekspor tabel CSV paket
        $csv = $this->actingAs($adminPbj)->get(route('pbj.reports.export-csv', $pkg14));
        $csv->assertOk();
        $csvContent = $csv->streamedContent();
        $this->assertStringContainsString('Peserta & administrasi', $csvContent);
        $this->assertStringContainsString('PT Cakra Teknologi Nusantara', $csvContent);

        $this->assertDatabaseHas('audit_logs', [
            'actor_id' => $adminPbj->id,
            'package_id' => $pkg14->id,
            'action' => AuditLog::ACTION_ARCHIVE_EXPORTED,
            'target_label' => 'Unduh ZIP paket — PKT-2026-014',
        ]);
    }

    public function test_vendor_rating_only_allowed_after_completion_and_persists_average_and_history(): void
    {
        $adminPbj = User::where('email', 'alya.prameswari@gmail.com')->firstOrFail();
        $pkg14 = Package::where('kode', 'PKT-2026-014')->firstOrFail();
        $cakraPart = Participation::where('package_id', $pkg14->id)
            ->whereHas('vendor', fn ($q) => $q->where('nama_perusahaan', 'PT Cakra Teknologi Nusantara'))
            ->firstOrFail();

        $aspects = VendorEvaluationAspect::where('status', VendorEvaluationAspect::STATUS_AKTIF)
            ->orderByDesc('is_required')
            ->orderBy('created_at')
            ->get();

        $scores = [];
        $sampleValues = [5, 4, 5, 4]; // Rata-rata = 4,5
        foreach ($aspects->values() as $idx => $aspect) {
            $scores[$aspect->id] = $sampleValues[$idx] ?? 5;
        }

        // 1. Ditolak saat paket belum berstatus selesai
        $this->actingAs($adminPbj)
            ->post(route('pbj.reports.save-rating', $pkg14), [
                'scores' => $scores,
                'notes' => 'Belum selesai.',
            ])
            ->assertRedirect(route('pbj.reports.index', ['package' => $pkg14->kode]))
            ->assertSessionHas('error');

        // 2. Tandai paket selesai & ditetapkan ke PT Cakra Teknologi Nusantara
        $pkg14->update([
            'tahap' => Package::TAHAP_SELESAI,
            'awarded_participation_id' => $cakraPart->id,
            'awarded_vendor_id' => $cakraPart->vendor_id,
            'awarded_at' => now('Asia/Jakarta')->subDays(2),
            'result_published_at' => now('Asia/Jakarta')->subDay(),
        ]);

        // Catatan kosong ditolak
        $this->actingAs($adminPbj)
            ->post(route('pbj.reports.save-rating', $pkg14), [
                'scores' => $scores,
                'notes' => '',
            ])
            ->assertSessionHasErrors('notes');

        // Simpan penilaian valid
        $noteText = 'Perangkat sesuai spesifikasi dan respons vendor baik. Perlu peningkatan ketepatan pembaruan dokumen.';
        $this->actingAs($adminPbj)
            ->post(route('pbj.reports.save-rating', $pkg14), [
                'scores' => $scores,
                'notes' => $noteText,
            ])
            ->assertRedirect(route('pbj.reports.index', ['package' => $pkg14->kode]))
            ->assertSessionHas('status');

        $evaluation = VendorEvaluation::where('package_id', $pkg14->id)
            ->where('vendor_id', $cakraPart->vendor_id)
            ->firstOrFail();

        $this->assertEquals(4.5, $evaluation->average_score);
        $this->assertSame($noteText, $evaluation->notes);

        $history = VendorHistory::where('vendor_id', $cakraPart->vendor_id)
            ->where('nama_paket', $pkg14->nama)
            ->firstOrFail();
        $this->assertEquals(4.5, $history->nilai);
        $this->assertSame($noteText, $history->catatan);

        $page = $this->actingAs($adminPbj)
            ->get(route('pbj.reports.index', ['package' => $pkg14->kode]));
        $page->assertOk();
        $page->assertSee('Arsip terpilih · Pengadaan Switch Jaringan');
        $page->assertSee('Penilaian tersedia setelah pekerjaan selesai');
        $page->assertSee('Rata-rata 4,5 / 5');
        $page->assertSee($noteText);
        $page->assertSee('Perangkat Wi-Fi');
        $page->assertSee('4,8 / 5');

        $this->assertDatabaseHas('audit_logs', [
            'actor_id' => $adminPbj->id,
            'package_id' => $pkg14->id,
            'target_label' => 'Penilaian vendor — PT Cakra Teknologi Nusantara',
        ]);
    }
}
