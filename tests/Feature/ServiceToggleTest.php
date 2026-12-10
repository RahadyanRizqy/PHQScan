<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\SchoolClass;
use App\Services\ServiceStatusService;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class ServiceToggleTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_admin_can_toggle_service_off_and_on_via_json_and_blocks_public_routes(): void
    {
        $admin = Admin::where('email', 'admin@pelitahati.sch.id')->firstOrFail();
        $class1A = SchoolClass::where('class_name', '1A')->firstOrFail();

        // Matikan layanan via AJAX JSON
        $offResponse = $this->actingAs($admin, 'admin')
            ->patchJson(route('admin.service.toggle'), ['enabled' => 0]);

        $offResponse->assertOk()
            ->assertJsonPath('ok', true)
            ->assertJsonPath('enabled', false);

        // Halaman utama redirect ke /off
        $this->get(route('home'))->assertRedirect(route('service.off'));

        // Halaman /off menampilkan pesan resmi
        $this->get(route('service.off'))
            ->assertOk()
            ->assertSee(ServiceStatusService::OFF_MESSAGE);

        // AJAX scan saat OFF ditolak dengan HTTP 503
        $this->postJson(route('queue.scan'), [
            'class_code' => $class1A->class_code,
            'device_token' => (string) Str::uuid(),
        ])->assertStatus(503)
            ->assertJsonPath('ok', false)
            ->assertJsonPath('redirect', route('service.off'));

        // Portal admin tetap bisa diakses
        $this->actingAs($admin, 'admin')
            ->get(route('admin.dashboard'))
            ->assertOk();

        // Nyalakan kembali layanan
        $onResponse = $this->actingAs($admin, 'admin')
            ->patchJson(route('admin.service.toggle'), ['enabled' => 1]);

        $onResponse->assertOk()
            ->assertJsonPath('enabled', true);

        // /off otomatis redirect ke home, dan home kembali OK
        $this->get(route('service.off'))->assertRedirect(route('home'));
        $this->get(route('home'))->assertOk();
    }
}
