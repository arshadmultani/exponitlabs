<?php

use App\Filament\Resources\FestivalCardTemplates\FestivalCardTemplateResource;
use App\Filament\Resources\FestivalCardTemplates\Pages\EditFestivalCardTemplate;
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

it('renders the festival card templates list in console', function () {
    $this->get(FestivalCardTemplateResource::getUrl('index'))
        ->assertSuccessful()
        ->assertSee('Festival Card Studio')
        ->assertSee('Dhanteras Festive Gold');
});

it('has initial seeded Dhanteras template with verified coordinates', function () {
    $template = FestivalCardTemplate::where('slug', 'dhanteras-festive-gold')->first();

    expect($template)->not->toBeNull()
        ->and($template->name)->toBe('Dhanteras Festive Gold')
        ->and($template->text_y_percent)->toBe(56.84)
        ->and($template->text_x_percent)->toBe(50.00)
        ->and($template->text_color)->toBe('#3a1042')
        ->and($template->is_default)->toBeTrue()
        ->and($template->is_active)->toBeTrue();
});

it('creates a new festival template in studio and manages default flag', function () {
    $template = FestivalCardTemplate::create([
        'name' => 'Diwali 2026 - Golden Lights',
        'image_path' => 'images/festival-templates/dhanteras_clean.png',
        'text_y_percent' => 60.50,
        'text_x_percent' => 50.00,
        'text_align' => 'center',
        'text_color' => '#ffffff',
        'font_family' => 'PlayfairDisplay',
        'font_size_percent' => 3.80,
        'max_width_percent' => 55.00,
        'default_message' => 'Happy Diwali {doctor_name}!',
        'is_active' => true,
        'is_default' => true,
    ]);

    expect($template->slug)->toBe('diwali-2026-golden-lights')
        ->and($template->is_default)->toBeTrue();

    // The previously default template should now have is_default = false
    $dhanteras = FestivalCardTemplate::where('slug', 'dhanteras-festive-gold')->first();
    expect($dhanteras->is_default)->toBeFalse();
});

it('generates a card using a custom template with custom color and positioning', function () {
    $customTemplate = FestivalCardTemplate::create([
        'name' => 'New Year White Greeting',
        'image_path' => 'images/festival-templates/dhanteras_clean.png',
        'text_y_percent' => 45.00,
        'text_x_percent' => 50.00,
        'text_align' => 'center',
        'text_color' => '#ffffff',
        'font_family' => 'PlayfairDisplay',
        'font_size_percent' => 4.00,
        'max_width_percent' => 60.00,
        'is_active' => true,
    ]);

    $service = app(FestivalCardService::class);
    $bytes = $service->generateCardPngString(['name' => 'Amit Deshmukh'], $customTemplate);

    expect(strlen($bytes))->toBeGreaterThan(10000);

    $finfo = new finfo(FILEINFO_MIME_TYPE);
    expect($finfo->buffer($bytes))->toBe('image/png');
});

it('creates a bulk zip using a chosen festival template', function () {
    $customTemplate = FestivalCardTemplate::create([
        'name' => 'Eid Mubarak Special',
        'image_path' => 'images/festival-templates/dhanteras_clean.png',
        'text_y_percent' => 55.00,
        'text_x_percent' => 50.00,
        'text_color' => '#064e3b',
        'is_active' => true,
    ]);

    $doc = Doctor::factory()->create(['name' => 'Dr. Farhan Shaikh']);

    $service = app(FestivalCardService::class);
    $zipPath = $service->createBulkCardsZip(collect([$doc]), $customTemplate);

    expect(file_exists($zipPath))->toBeTrue();

    $zip = new ZipArchive;
    expect($zip->open($zipPath))->toBeTrue();
    expect($zip->numFiles)->toBe(1);
    expect($zip->getNameIndex(0))->toBe('dr-farhan-shaikh.png');
    $zip->close();
    @unlink($zipPath);
});

it('edits a festival template coordinates without re-uploading image', function () {
    $template = FestivalCardTemplate::first();

    Livewire::test(EditFestivalCardTemplate::class, [
        'record' => $template->id,
    ])
        ->fillForm([
            'text_y_percent' => 58.20,
            'text_color' => '#f59e0b',
        ])
        ->call('save')
        ->assertHasNoFormErrors();

    $template->refresh();
    expect($template->text_y_percent)->toBe(58.20)
        ->and($template->text_color)->toBe('#f59e0b')
        ->and($template->image_path)->not->toBeNull();
});
