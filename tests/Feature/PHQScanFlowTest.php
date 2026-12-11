<?php

namespace Tests\Feature;

use App\Enums\QueueStatus;
use App\Models\Admin;
use App\Models\Queue;
use App\Models\SchoolClass;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\TestCase;

class PHQScanFlowTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');
    }

    public function test_seeder_creates_14_classes_and_default_admin_with_zero_queues(): void
    {
        $this->seed(DatabaseSeeder::class);

        $this->assertSame(14, SchoolClass::count());
        $this->assertSame(14, SchoolClass::distinct('class_code')->count('class_code'));
        $this->assertSame(1, Admin::count());
        $this->assertTrue(Admin::where('email', 'admin@pelitahati.sch.id')->exists());
        $this->assertSame(0, Queue::count());
    }

    public function test_public_portal_is_accessible_without_login_and_hides_queue_recovery_notice(): void
    {
        $this->seed(DatabaseSeeder::class);

        $response = $this->get(route('home'));

        $response->assertOk();
        $response->assertDontSee('Scan ulang dengan browser yang sama akan mempertahankan nomor antrean');
        $response->assertDontSee('Parent:');
        $response->assertDontSee('Student:');
    }

    public function test_scan_rejects_invalid_class_code_and_invalid_device_token(): void
    {
        $this->seed(DatabaseSeeder::class);
        $deviceToken = (string) Str::uuid();

        $this->postJson(route('queue.scan'), [
            'class_code' => 'KODE-SALAH-999',
            'device_token' => $deviceToken,
        ])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['class_code']);

        $this->postJson(route('queue.scan'), [
            'class_code' => 'PHQ-2A-5287R4',
            'device_token' => 'not-a-valid-uuid',
        ])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['device_token']);

        $this->assertSame(0, Queue::count());
    }

    public function test_first_scan_issues_two_digit_queue_card_and_persists_by_device_token(): void
    {
        $this->seed(DatabaseSeeder::class);

        $class2A = SchoolClass::where('class_name', '2A')->firstOrFail();
        $class1A = SchoolClass::where('class_name', '1A')->firstOrFail();
        $deviceA = (string) Str::uuid();
        $deviceB = (string) Str::uuid();
        $deviceC = (string) Str::uuid();

        // Device A scan 2A -> 01
        $resA = $this->postJson(route('queue.scan'), [
            'class_code' => $class2A->class_code,
            'device_token' => $deviceA,
        ]);

        $resA->assertOk()
            ->assertJson([
                'ok' => true,
                'forfeited_previous' => false,
                'queue' => [
                    'formatted_number' => '01',
                    'class_name' => '2A',
                ],
            ])
            ->assertJsonMissingPath('queue.status')
            ->assertJsonMissingPath('queue.status_label')
            ->assertJsonMissingPath('queue.status_badge_classes')
            ->assertDontSee('Status:');

        $queueA = Queue::where('device_token', $deviceA)->firstOrFail();
        $this->assertNotNull($queueA->ticket_image_path);
        Storage::disk('public')->assertExists($queueA->ticket_image_path);

        // Device B scan 2A -> 02
        $this->postJson(route('queue.scan'), [
            'class_code' => $class2A->class_code,
            'device_token' => $deviceB,
        ])
            ->assertOk()
            ->assertJsonPath('queue.formatted_number', '02')
            ->assertJsonPath('queue.class_name', '2A');

        // Device C scan 1A -> 01 (nomor per kelas independen)
        $this->postJson(route('queue.scan'), [
            'class_code' => $class1A->class_code,
            'device_token' => $deviceC,
        ])
            ->assertOk()
            ->assertJsonPath('queue.formatted_number', '01')
            ->assertJsonPath('queue.class_name', '1A');

        // Cek ulang kartu aktif menggunakan device_token yang sama (simulasi reopen/refresh browser)
        $this->getJson(route('queue.current', ['device_token' => $deviceA]))
            ->assertOk()
            ->assertJsonPath('ok', true)
            ->assertJsonPath('queue.formatted_number', '01')
            ->assertJsonPath('queue.class_name', '2A')
            ->assertJsonMissingPath('queue.status')
            ->assertJsonMissingPath('queue.status_label')
            ->assertJsonMissingPath('queue.status_badge_classes');

        // Cek stream & download PNG Queue Card valid
        $this->get(route('queue.image', ['device_token' => $deviceA]))
            ->assertOk()
            ->assertHeader('Content-Type', 'image/png');

        $this->get(route('queue.download', ['device_token' => $deviceA]))
            ->assertOk()
            ->assertHeader('Content-Type', 'image/png');

        // Device tanpa antrean mendapat 404 saat akses PNG
        $this->get(route('queue.image', ['device_token' => (string) Str::uuid()]))
            ->assertNotFound();
    }

    public function test_rescan_reuses_same_class_queue_and_keeps_other_class_queues_independent(): void
    {
        $this->seed(DatabaseSeeder::class);

        $class2A = SchoolClass::where('class_name', '2A')->firstOrFail();
        $class3B = SchoolClass::where('class_name', '3B')->firstOrFail();
        $deviceA = (string) Str::uuid();
        $deviceB = (string) Str::uuid();
        $deviceClearedBrowser = (string) Str::uuid();

        $this->postJson(route('queue.scan'), [
            'class_code' => $class2A->class_code,
            'device_token' => $deviceA,
        ])->assertOk()->assertJsonPath('queue.formatted_number', '01');

        $this->postJson(route('queue.scan'), [
            'class_code' => $class2A->class_code,
            'device_token' => $deviceB,
        ])->assertOk()->assertJsonPath('queue.formatted_number', '02');

        $firstQueueA = Queue::where('device_token', $deviceA)->firstOrFail();

        $this->postJson(route('queue.scan'), [
            'class_code' => $class2A->class_code,
            'device_token' => $deviceA,
        ])
            ->assertOk()
            ->assertJsonPath('forfeited_previous', false)
            ->assertJsonPath('reused_existing', true)
            ->assertJsonPath('queue.formatted_number', '01');

        $this->assertSame(2, Queue::where('class_id', $class2A->id)->count());
        $this->assertSame(QueueStatus::Waiting, $firstQueueA->fresh()->status);

        $this->postJson(route('queue.scan'), [
            'class_code' => $class3B->class_code,
            'device_token' => $deviceA,
        ])
            ->assertOk()
            ->assertJsonPath('forfeited_previous', false)
            ->assertJsonPath('queue.formatted_number', '01')
            ->assertJsonPath('queue.class_name', '3B');

        $this->assertSame(QueueStatus::Waiting, $firstQueueA->fresh()->status);

        $this->postJson(route('queue.scan'), [
            'class_code' => $class2A->class_code,
            'device_token' => $deviceClearedBrowser,
        ])
            ->assertOk()
            ->assertJsonPath('forfeited_previous', false)
            ->assertJsonPath('queue.formatted_number', '03')
            ->assertJsonPath('queue.class_name', '2A');
    }

    public function test_scan_recovers_device_token_from_browser_cookie(): void
    {
        $this->seed(DatabaseSeeder::class);

        $schoolClass = SchoolClass::where('class_name', '1A')->firstOrFail();
        $deviceToken = (string) Str::uuid();

        $this->withUnencryptedCookie('phqscan_device_token', $deviceToken)
            ->post(route('queue.scan'), [
                'class_code' => $schoolClass->class_code,
            ])
            ->assertRedirect(route('home'));

        $this->assertDatabaseHas('queues', [
            'class_id' => $schoolClass->id,
            'device_token' => $deviceToken,
            'formatted_number' => '01',
        ]);
    }
}
