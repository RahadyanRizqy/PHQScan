<?php

namespace Tests\Feature;

use App\Enums\QueueStatus;
use App\Models\Admin;
use App\Models\AppSetting;
use App\Models\Queue;
use App\Models\SchoolClass;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\TestCase;

class AdminPanelAndServiceTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');
    }

    public function test_admin_login_status_transitions_qr_download_and_queue_reset(): void
    {
        $this->seed(DatabaseSeeder::class);

        $this->get(route('admin.dashboard'))
            ->assertRedirect(route('admin.login'));

        // Login memakai akun admin default dari seeder
        $this->post(route('admin.login.attempt'), [
            'email' => 'admin@pelitahati.sch.id',
            'password' => 'password123',
        ])->assertRedirect(route('admin.dashboard'));

        $class2A = SchoolClass::where('class_name', '2A')->firstOrFail();
        $class1A = SchoolClass::where('class_name', '1A')->firstOrFail();
        $deviceA = (string) Str::uuid();
        $deviceB = (string) Str::uuid();

        $this->postJson(route('queue.scan'), [
            'class_code' => $class2A->class_code,
            'device_token' => $deviceA,
        ])->assertOk();

        $this->postJson(route('queue.scan'), [
            'class_code' => $class1A->class_code,
            'device_token' => $deviceB,
        ])->assertOk();

        $queue2A = Queue::where('class_id', $class2A->id)->firstOrFail();

        // Dashboard & halaman daftar antrean tampil tanpa nama orang tua/siswa, menampilkan device_token disingkat
        $this->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee($queue2A->shortDeviceToken());

        $this->get(route('admin.queues.index', ['class_id' => $class2A->id]))
            ->assertOk()
            ->assertSee($queue2A->shortDeviceToken())
            ->assertSee('waiting');

        // Panggil antrean -> called
        $this->patch(route('admin.queues.status', $queue2A), ['status' => 'called'])
            ->assertRedirect();
        $queue2A->refresh();
        $this->assertSame(QueueStatus::Called, $queue2A->status);
        $this->assertNotNull($queue2A->called_at);

        // Selesaikan antrean -> completed
        $this->patch(route('admin.queues.status', $queue2A), ['status' => 'completed'])
            ->assertRedirect();
        $queue2A->refresh();
        $this->assertSame(QueueStatus::Completed, $queue2A->status);
        $this->assertNotNull($queue2A->completed_at);

        // Download QR Code PNG 1080x1080 dan cetak poster QR
        $qrDownload = $this->get(route('admin.classes.qr-download', $class2A));
        $qrDownload->assertOk()->assertHeader('Content-Type', 'image/png');
        $dims = getimagesizefromstring($qrDownload->getContent());
        $this->assertSame(1080, $dims[0]);
        $this->assertSame(1080, $dims[1]);

        $this->get(route('admin.classes.qr-print', $class2A))
            ->assertOk()
            ->assertSee('CLASS 2A')
            ->assertSee($class2A->class_code);

        // Reset antrean khusus kelas 2A: antrean 1A tetap aman, kelas 2A kembali mulai dari 01
        $oldImagePath = $queue2A->ticket_image_path;
        $this->delete(route('admin.queues.reset'), ['class_id' => $class2A->id])
            ->assertRedirect();

        $this->assertSame(0, Queue::where('class_id', $class2A->id)->count());
        $this->assertSame(1, Queue::where('class_id', $class1A->id)->count());
        if ($oldImagePath) {
            Storage::disk('public')->assertMissing($oldImagePath);
        }

        // Scan baru di kelas 2A setelah reset kembali mulai dari 01
        $this->postJson(route('queue.scan'), [
            'class_code' => $class2A->class_code,
            'device_token' => (string) Str::uuid(),
        ])
            ->assertOk()
            ->assertJsonPath('queue.formatted_number', '01');

        // Reset seluruh kelas
        $this->delete(route('admin.queues.reset'))
            ->assertRedirect();
        $this->assertSame(0, Queue::count());
    }

    public function test_admin_can_reset_all_system_data_without_deleting_admin_account(): void
    {
        $this->seed(DatabaseSeeder::class);
        $admin = Admin::where('email', 'admin@pelitahati.sch.id')->firstOrFail();
        $schoolClass = SchoolClass::where('class_name', '2A')->firstOrFail();
        $originalClassCode = $schoolClass->class_code;

        $this->actingAs($admin, 'admin');
        $this->postJson(route('queue.scan'), [
            'class_code' => $originalClassCode,
            'device_token' => (string) Str::uuid(),
        ])->assertOk();
        AppSetting::updateOrCreate(['key' => 'service_enabled'], ['value' => '0']);

        $this->delete(route('admin.system.reset'))
            ->assertRedirect(route('admin.dashboard'));

        $this->assertSame(0, Queue::count());
        $this->assertSame(14, SchoolClass::count());
        $this->assertSame($originalClassCode, SchoolClass::where('class_name', '2A')->value('class_code'));
        $this->assertSame(0, AppSetting::count());
        $this->assertDatabaseHas('admins', ['id' => $admin->id, 'email' => $admin->email]);
        $this->assertSame(1, Admin::count());
    }

    public function test_admin_can_toggle_service_off_and_on(): void
    {
        $this->seed(DatabaseSeeder::class);
        $admin = Admin::where('email', 'admin@pelitahati.sch.id')->firstOrFail();

        // Matikan layanan via AJAX JSON
        $this->actingAs($admin, 'admin')
            ->patchJson(route('admin.service.toggle'), ['enabled' => 0])
            ->assertOk()
            ->assertJson([
                'ok' => true,
                'enabled' => false,
            ]);

        // Portal publik diarahkan ke /off, JSON scan merespons 503
        $this->get(route('home'))->assertRedirect(route('service.off'));
        $this->get(route('service.off'))
            ->assertOk()
            ->assertSee('Layanan PHQScan sedang tidak tersedia silahkan tunggu lain waktu');

        $this->postJson(route('queue.scan'), [
            'class_code' => 'PHQ-1A-7429K1',
            'device_token' => (string) Str::uuid(),
        ])->assertStatus(503);

        // Panel admin tetap aktif saat layanan publik OFF
        $this->actingAs($admin, 'admin')
            ->get(route('admin.dashboard'))
            ->assertOk();

        // Nyalakan kembali
        $this->actingAs($admin, 'admin')
            ->patchJson(route('admin.service.toggle'), ['enabled' => 1])
            ->assertOk()
            ->assertJson([
                'ok' => true,
                'enabled' => true,
            ]);

        $this->get(route('service.off'))->assertRedirect(route('home'));
        $this->get(route('home'))->assertOk();
    }
}
