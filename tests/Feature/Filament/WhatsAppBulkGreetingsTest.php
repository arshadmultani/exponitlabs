<?php

use App\Filament\Pages\WhatsAppBulkGreetings;
use App\Models\Area;
use App\Models\Doctor;
use App\Models\FestivalCardTemplate;
use App\Models\User;
use App\Services\FestivalCardService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->user = User::factory()->create();
    $this->actingAs($this->user);
});

it('correctly normalizes doctor names with Dr. prefix and no duplicates', function () {
    expect(FestivalCardService::formatDoctorName('Amit Deshmukh'))->toBe('Dr. Amit Deshmukh')
        ->and(FestivalCardService::formatDoctorName('Dr. Amit Deshmukh'))->toBe('Dr. Amit Deshmukh')
        ->and(FestivalCardService::formatDoctorName('dr. Priya Sharma'))->toBe('Dr. Priya Sharma')
        ->and(FestivalCardService::formatDoctorName('DR Rajesh Patel'))->toBe('Dr. Rajesh Patel')
        ->and(FestivalCardService::formatDoctorName('Dr.Dr. Sunita'))->toBe('Dr. Sunita')
        ->and(FestivalCardService::formatDoctorName(null))->toBe('Dr. Doctor')
        ->and(FestivalCardService::formatDoctorName(''))->toBe('Dr. Doctor');
});

it('generates a personalized Dhanteras card PNG binary for a doctor', function () {
    $service = app(FestivalCardService::class);
    $bytes = $service->generateCardPngString(['name' => 'Dr. Amit Deshmukh']);

    expect(strlen($bytes))->toBeGreaterThan(10000);

    $finfo = new finfo(FILEINFO_MIME_TYPE);
    expect($finfo->buffer($bytes))->toBe('image/png');
});

it('bundles multiple personalized cards into a valid zip archive', function () {
    $area = Area::create(['name' => 'Kalyan']);
    $doctor1 = Doctor::factory()->create(['name' => 'Amit Deshmukh', 'area_id' => $area->id]);
    $doctor2 = Doctor::factory()->create(['name' => 'Dr. Priya Sharma', 'area_id' => $area->id]);

    $service = app(FestivalCardService::class);
    $zipPath = $service->createBulkCardsZip(collect([$doctor1, $doctor2]));

    expect(file_exists($zipPath))->toBeTrue();

    $zip = new ZipArchive;
    expect($zip->open($zipPath))->toBeTrue();
    expect($zip->numFiles)->toBe(2);

    $fileNames = [];
    for ($i = 0; $i < $zip->numFiles; $i++) {
        $fileNames[] = $zip->getNameIndex($i);
    }
    $zip->close();
    @unlink($zipPath);

    expect($fileNames)->toContain('dr-amit-deshmukh.png')
        ->and($fileNames)->toContain('dr-priya-sharma.png');
});

it('renders the WhatsApp bulk greetings page in console', function () {
    $this->get('/console/whatsapp-bulk-greetings')
        ->assertSuccessful()
        ->assertSee('WhatsApp Bulk Festival Greetings')
        ->assertSee('Happy Dhanteras')
        ->assertSee('Doctor Queue');
});

it('initializes queue with requested doctor ids from query string', function () {
    $area = Area::create(['name' => 'Dombivli']);
    $d1 = Doctor::factory()->create(['name' => 'Amit Deshmukh', 'phone' => '9820011223', 'area_id' => $area->id]);
    $d2 = Doctor::factory()->create(['name' => 'Priya Sharma', 'phone' => '9820099887', 'area_id' => $area->id]);

    Livewire::withQueryParams(['doctors' => "{$d1->id},{$d2->id}"])
        ->test(WhatsAppBulkGreetings::class)
        ->assertSet('selectedDoctorIds', [$d1->id, $d2->id]);
});

it('formats queue items with clean phone numbers and formatted names', function () {
    $area = Area::create(['name' => 'Thane']);
    $doctor = Doctor::factory()->create([
        'name' => 'Amit Deshmukh',
        'phone' => '9820011223',
        'area_id' => $area->id,
    ]);

    $component = Livewire::withQueryParams(['doctors' => (string) $doctor->id])
        ->test(WhatsAppBulkGreetings::class);

    $queue = $component->get('queueItems');
    expect($queue)->toHaveCount(1)
        ->and($queue[0]['id'])->toBe($doctor->id)
        ->and($queue[0]['formatted_name'])->toBe('Dr. Amit Deshmukh')
        ->and($queue[0]['clean_phone'])->toBe('919820011223')
        ->and($queue[0]['is_valid_phone'])->toBeTrue()
        ->and($queue[0]['is_sent'])->toBeFalse();
});

it('records sent and skipped statuses on doctors', function () {
    $doctor = Doctor::factory()->create(['name' => 'Amit Deshmukh']);

    Livewire::withQueryParams(['doctors' => (string) $doctor->id])
        ->test(WhatsAppBulkGreetings::class)
        ->call('recordSent', $doctor->id)
        ->assertSet('sentDoctorIds', [$doctor->id])
        ->call('recordSkipped', $doctor->id)
        ->assertSet('skippedDoctorIds', [$doctor->id]);
});

it('downloads bulk cards zip from page action', function () {
    $doctor = Doctor::factory()->create(['name' => 'Amit Deshmukh']);

    Livewire::withQueryParams(['doctors' => (string) $doctor->id])
        ->test(WhatsAppBulkGreetings::class)
        ->callAction('downloadAllZip')
        ->assertFileDownloaded();
});

it('switches festival template cleanly without exception', function () {
    $diwali = FestivalCardTemplate::create([
        'name' => 'Diwali 2026',
        'image_path' => 'images/festival-templates/dhanteras_clean.png',
        'default_message' => 'Happy Diwali {doctor_name}!',
        'is_active' => true,
    ]);

    Livewire::test(WhatsAppBulkGreetings::class)
        ->set('selectedTemplateId', $diwali->id)
        ->assertSet('selectedTemplateId', $diwali->id)
        ->assertSet('messageTemplate', 'Happy Diwali {doctor_name}!');
});
