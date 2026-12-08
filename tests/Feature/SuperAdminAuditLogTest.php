<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SuperAdminAuditLogTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_guest_is_redirected_to_login_for_audit_logs_and_export(): void
    {
        $this->get('/superadmin/log-audit')->assertRedirect('/login');
        $this->get('/superadmin/log-audit/ekspor')->assertRedirect('/login');
    }

    public function test_non_superadmin_roles_receive_403_for_audit_logs_and_export(): void
    {
        $vendor = User::where('role', User::ROLE_VENDOR)->firstOrFail();
        $adminPbj = User::where('role', User::ROLE_ADMIN_PBJ)->firstOrFail();

        $this->actingAs($vendor)->get('/superadmin/log-audit')->assertForbidden();
        $this->actingAs($vendor)->get('/superadmin/log-audit/ekspor')->assertForbidden();

        $this->actingAs($adminPbj)->get('/superadmin/log-audit')->assertForbidden();
        $this->actingAs($adminPbj)->get('/superadmin/log-audit/ekspor')->assertForbidden();
    }

    public function test_superadmin_can_view_audit_logs_and_select_event_detail(): void
    {
        $superAdmin = User::where('role', User::ROLE_SUPERADMIN)->firstOrFail();
        $priceEvent = AuditLog::where('event_code', 'AUD-2026-014-083')->firstOrFail();

        $response = $this->actingAs($superAdmin)->get('/superadmin/log-audit?paket=PKT-2026-014&event='.$priceEvent->id);

        $response->assertOk();
        $response->assertSee('Log audit');
        $response->assertSee('Peristiwa tercatat');
        $response->assertSee('Paket PKT-2026-014');
        $response->assertSee('AUD-2026-014-083');
        $response->assertSee('Detail peristiwa');
        $response->assertSee('Rp125.000.000');
        $response->assertSee('Rp123.000.000');
        $response->assertSee('Integritas jejak audit');
    }

    public function test_superadmin_can_filter_audit_logs_by_query_period_action_actor_and_role(): void
    {
        $superAdmin = User::where('role', User::ROLE_SUPERADMIN)->firstOrFail();
        $vendorActor = User::where('email', 'vendor@gmail.com')->firstOrFail();

        $this->actingAs($superAdmin)
            ->get('/superadmin/log-audit?periode=2026-06&aksi=price.changed&peran=vendor&aktor='.$vendorActor->id.'&q=PKT-2026-014')
            ->assertOk()
            ->assertSee('Respons negosiasi putaran 2')
            ->assertDontSee('ZIP paket berdasarkan folder vendor');
    }

    public function test_superadmin_can_export_csv_and_creates_audit_event(): void
    {
        $superAdmin = User::where('role', User::ROLE_SUPERADMIN)->firstOrFail();
        $countBefore = AuditLog::count();

        $response = $this->actingAs($superAdmin)->get('/superadmin/log-audit/ekspor?paket=PKT-2026-014');

        $response->assertOk();
        $response->assertHeader('content-type', 'text/csv; charset=UTF-8');

        $csv = $response->streamedContent();
        $this->assertStringContainsString('AUD-2026-014-083', $csv);
        $this->assertStringContainsString('Respons negosiasi putaran 2', $csv);

        $this->assertSame($countBefore + 1, AuditLog::count());

        $latest = AuditLog::orderByDesc('occurred_at')->orderByDesc('created_at')->first();
        $this->assertNotNull($latest);
        $this->assertSame(AuditLog::ACTION_AUDIT_EXPORTED, $latest->action);
        $this->assertSame($superAdmin->id, $latest->actor_id);
        $this->assertSame('PKT-2026-014', $latest->package_code);
    }
}
