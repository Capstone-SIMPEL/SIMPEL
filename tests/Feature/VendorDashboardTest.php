<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\Package;
use App\Models\Participation;
use App\Models\User;
use App\Models\VendorNotification;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class VendorDashboardTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_vendor_routes_enforce_authentication_and_vendor_role(): void
    {
        $superAdmin = User::where('role', User::ROLE_SUPERADMIN)->firstOrFail();
        $adminPbj = User::where('role', User::ROLE_ADMIN_PBJ)->firstOrFail();
        $inactiveVendor = User::where('email', 'rizal.pilarkomputasi@gmail.com')->firstOrFail();

        $this->get('/vendor/dashboard')->assertRedirect('/login');
        $this->actingAs($superAdmin)->get('/vendor/dashboard')->assertForbidden()->assertSee('peran Vendor');
        $this->actingAs($adminPbj)->get('/vendor/dashboard')->assertForbidden()->assertSee('peran Vendor');

        // Akun vendor nonaktif otomatis keluar dan diarahkan ke login
        $this->actingAs($inactiveVendor)->get('/vendor/dashboard')->assertRedirect('/login');
        $this->assertGuest();
    }

    public function test_each_vendor_only_sees_their_own_data(): void
    {
        $dimas = User::where('email', 'vendor@gmail.com')->firstOrFail();
        $sinta = User::where('email', 'sinta.arunasistem@gmail.com')->firstOrFail();
        $nadia = User::where('email', 'nadia.binasolusi@gmail.com')->firstOrFail();

        // Dimas (PT Cakra) tidak boleh melihat data Sinta (PT Aruna) meski menyisipkan query vendor_id
        $this->actingAs($dimas)
            ->get('/vendor/dashboard?vendor_id='.$sinta->vendor->id)
            ->assertOk()
            ->assertSee('PT Cakra Teknologi Nusantara')
            ->assertSee('Undangan negosiasi harga putaran 2')
            ->assertSee('3 dari 3 dokumen terverifikasi')
            ->assertDontSee('PT Aruna Sistem Digital')
            ->assertDontSee('PKT-2026-012')
            ->assertDontSee('Lulus pemeriksaan administrasi');

        // Sinta (PT Aruna) tidak boleh melihat data Dimas (PT Cakra)
        $this->actingAs($sinta)
            ->get('/vendor/dashboard?vendor_id='.$dimas->vendor->id)
            ->assertOk()
            ->assertSee('PT Aruna Sistem Digital')
            ->assertSee('PKT-2026-012')
            ->assertSee('Lulus pemeriksaan administrasi')
            ->assertDontSee('PT Cakra Teknologi Nusantara')
            ->assertDontSee('Undangan negosiasi harga putaran 2');

        // Nadia (CV Bina Solusi, tanpa keikutsertaan & notifikasi) tidak melihat data vendor lain
        $this->actingAs($nadia)
            ->get('/vendor/dashboard')
            ->assertOk()
            ->assertSee('CV Bina Solusi Teknologi')
            ->assertSee('Anda belum mengikuti paket pengadaan aktif.')
            ->assertSee('Belum ada notifikasi untuk akun Anda.')
            ->assertDontSee('PKT-2026-014')
            ->assertDontSee('PT Cakra Teknologi Nusantara')
            ->assertDontSee('PT Aruna Sistem Digital');
    }

    public function test_vendor_dashboard_displays_real_legal_docs_pending_actions_and_notifications(): void
    {
        $sinta = User::where('email', 'sinta.arunasistem@gmail.com')->firstOrFail();

        $this->actingAs($sinta)
            ->get('/vendor/dashboard')
            ->assertOk()
            ->assertSee('vendor-alert-success')
            ->assertSee('2 dari 2 dokumen terverifikasi')
            ->assertSee('1 paket memerlukan kelengkapan dokumen')
            ->assertSee('PKT-2026-014')
            ->assertSee('Lulus pemeriksaan administrasi')
            ->assertSee('Tandai semua dibaca');
    }

    public function test_vendor_can_mark_own_notifications_read_and_cannot_access_other_vendor_notifications(): void
    {
        $sinta = User::where('email', 'sinta.arunasistem@gmail.com')->firstOrFail();
        $dimas = User::where('email', 'vendor@gmail.com')->firstOrFail();

        $sintaNotif = VendorNotification::forVendor($sinta->vendor->id)->unread()->firstOrFail();
        $dimasNotif = VendorNotification::forVendor($dimas->vendor->id)->unread()->firstOrFail();

        // IDOR check: Sinta cannot mark Dimas's notification
        $this->actingAs($sinta)
            ->post(route('vendor.notifications.read', $dimasNotif))
            ->assertForbidden();

        // Sinta marks her own notification read
        $this->actingAs($sinta)
            ->post(route('vendor.notifications.read', $sintaNotif))
            ->assertRedirect()
            ->assertSessionHas('status');

        $this->assertFalse($sintaNotif->fresh()->isUnread());

        // Mark all read
        $this->actingAs($sinta)
            ->post(route('vendor.notifications.read-all'))
            ->assertRedirect();

        $this->assertSame(0, VendorNotification::forVendor($sinta->vendor->id)->unread()->count());
        $this->assertGreaterThan(0, VendorNotification::forVendor($dimas->vendor->id)->unread()->count());
    }

    public function test_vendor_can_join_open_package_and_cannot_join_twice(): void
    {
        $hendri = User::where('email', 'hendri.lenteradata@gmail.com')->firstOrFail();
        $openPackage = Package::factory()->create([
            'tahap' => Package::TAHAP_PENDAFTARAN,
            'batas_administrasi' => now()->addDays(5),
            'published_at' => now()->subDay(),
        ]);

        // Public detail page shows join button
        $this->actingAs($hendri)
            ->get(route('procurement.show', $openPackage))
            ->assertOk()
            ->assertSee('Ikuti pengadaan ini')
            ->assertSee('Dashboard Vendor');

        // Submit participation
        $this->actingAs($hendri)
            ->post(route('vendor.participations.store', $openPackage))
            ->assertRedirect(route('vendor.dashboard'))
            ->assertSessionHas('status');

        $this->assertDatabaseHas('participations', [
            'vendor_id' => $hendri->vendor->id,
            'package_id' => $openPackage->id,
            'status' => 'terdaftar',
        ]);

        $this->assertDatabaseHas('audit_logs', [
            'actor_id' => $hendri->id,
            'package_id' => $openPackage->id,
            'action' => AuditLog::ACTION_PARTICIPATION_JOINED,
        ]);

        // Duplicate attempt returns info flash
        $this->actingAs($hendri)
            ->post(route('vendor.participations.store', $openPackage))
            ->assertRedirect()
            ->assertSessionHas('info');

        $this->assertSame(1, Participation::where('vendor_id', $hendri->vendor->id)->where('package_id', $openPackage->id)->count());
    }
}
