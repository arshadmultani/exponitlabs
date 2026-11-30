<?php

namespace App\Filament\Pages;

use App\Models\Area;
use App\Models\Doctor;
use App\Models\FestivalCardTemplate;
use App\Services\FestivalCardService;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\StreamedResponse;
use UnitEnum;

class WhatsAppBulkGreetings extends Page
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::ChatBubbleLeftRight;

    protected static string|UnitEnum|null $navigationGroup = 'Field Operations';

    protected static ?string $navigationLabel = 'WhatsApp Bulk Greetings';

    protected static ?string $title = 'WhatsApp Bulk Festival Greetings';

    protected static ?string $slug = 'whatsapp-bulk-greetings';

    protected string $view = 'filament.pages.whatsapp-bulk-greetings';

    /**
     * Selected doctor IDs for the dispatch queue.
     *
     * @var array<int>
     */
    public array $selectedDoctorIds = [];

    /**
     * Search query to filter doctors.
     */
    public string $search = '';

    /**
     * Area filter.
     */
    public string $areaFilter = '';

    /**
     * Active festival template ID.
     */
    public ?int $selectedTemplateId = null;

    /**
     * Message copy template (supports {doctor_name} placeholder).
     */
    public string $messageTemplate = "Wishing you a very Happy Dhanteras, {doctor_name}! May this auspicious occasion bring good health, prosperity and happiness to you and your loved ones. ✨\n\nWarm regards,\nExponit Labs";

    /**
     * Currently active index in the dispatch queue.
     */
    public int $currentIndex = 0;

    /**
     * Doctor IDs already sent during this session.
     *
     * @var array<int>
     */
    public array $sentDoctorIds = [];

    /**
     * Doctor IDs skipped during this session.
     *
     * @var array<int>
     */
    public array $skippedDoctorIds = [];

    public function mount(): void
    {
        $defaultTmpl = FestivalCardTemplate::where('is_active', true)->where('is_default', true)->first()
            ?? FestivalCardTemplate::first();

        if ($defaultTmpl) {
            $this->selectedTemplateId = $defaultTmpl->id;
            if ($defaultTmpl->default_message) {
                $this->messageTemplate = $defaultTmpl->default_message;
            }
        }

        $requestedDoctorIds = request()->query('doctors');

        if (! empty($requestedDoctorIds)) {
            $ids = array_filter(array_map('intval', explode(',', (string) $requestedDoctorIds)));
            $this->selectedDoctorIds = Doctor::whereIn('id', $ids)->pluck('id')->all();
        } else {
            // Default to selecting active doctors with valid phone numbers
            $this->selectedDoctorIds = Doctor::query()
                ->where('status', 'active')
                ->whereNotNull('phone')
                ->where('phone', '!=', '')
                ->limit(50)
                ->pluck('id')
                ->all();
        }
    }

    public function updatedSelectedTemplateId(): void
    {
        $tmpl = $this->currentTemplate;
        if ($tmpl && $tmpl->default_message) {
            $this->messageTemplate = $tmpl->default_message;
        }
    }

    /**
     * @return Collection<int, FestivalCardTemplate>
     */
    public function getActiveTemplatesProperty(): Collection
    {
        return FestivalCardTemplate::active()->orderBy('name')->get();
    }

    /**
     * Array map of active templates keyed by ID for instant 0ms client-side switching.
     *
     * @return array<int, array<string, mixed>>
     */
    public function getActiveTemplatesMapProperty(): array
    {
        return $this->activeTemplates->keyBy('id')->map(function (FestivalCardTemplate $tmpl): array {
            return [
                'id' => (int) $tmpl->id,
                'name' => (string) $tmpl->name,
                'image_url' => (string) $tmpl->image_url,
                'text_y_percent' => (float) $tmpl->text_y_percent,
                'text_x_percent' => (float) $tmpl->text_x_percent,
                'text_align' => (string) ($tmpl->text_align ?? 'center'),
                'text_color' => (string) ($tmpl->text_color ?? '#3a1042'),
                'font_family' => (string) ($tmpl->font_family ?? 'PlayfairDisplay'),
                'font_size_percent' => (float) $tmpl->font_size_percent,
                'max_width_percent' => (float) $tmpl->max_width_percent,
                'default_message' => (string) ($tmpl->default_message ?? ''),
            ];
        })->all();
    }

    public function getCurrentTemplateProperty(): ?FestivalCardTemplate
    {
        if ($this->selectedTemplateId) {
            return FestivalCardTemplate::find($this->selectedTemplateId);
        }

        return FestivalCardTemplate::where('is_default', true)->first() ?? FestivalCardTemplate::first();
    }

    /**
     * Public method callable by Livewire component.
     *
     * @return array<string, mixed>
     */
    public function currentTemplateConfig(): array
    {
        return $this->getCurrentTemplateConfigProperty();
    }

    /**
     * @return array{
     *     id: ?int,
     *     name: string,
     *     image_url: string,
     *     text_y_percent: float,
     *     text_x_percent: float,
     *     text_align: string,
     *     text_color: string,
     *     font_family: string,
     *     font_size_percent: float,
     *     max_width_percent: float
     * }
     */
    public function getCurrentTemplateConfigProperty(): array
    {
        $tmpl = $this->currentTemplate;

        return [
            'id' => $tmpl?->id,
            'name' => $tmpl?->name ?? 'Dhanteras',
            'image_url' => $tmpl?->image_url ?? asset('images/festival-templates/dhanteras_clean.png'),
            'text_y_percent' => $tmpl ? (float) $tmpl->text_y_percent : 56.84,
            'text_x_percent' => $tmpl ? (float) $tmpl->text_x_percent : 50.00,
            'text_align' => $tmpl?->text_align ?? 'center',
            'text_color' => $tmpl?->text_color ?? '#3a1042',
            'font_family' => $tmpl?->font_family ?? 'PlayfairDisplay',
            'font_size_percent' => $tmpl ? (float) $tmpl->font_size_percent : 3.60,
            'max_width_percent' => $tmpl ? (float) $tmpl->max_width_percent : 53.00,
        ];
    }

    /**
     * @return Collection<int, Area>
     */
    public function getAreasProperty(): Collection
    {
        return Area::orderBy('name')->get(['id', 'name']);
    }

    /**
     * Filtered list of all candidate doctors.
     *
     * @return Collection<int, Doctor>
     */
    public function getAvailableDoctorsProperty(): Collection
    {
        $query = Doctor::query()
            ->with(['area'])
            ->where('status', 'active');

        if (! empty($this->areaFilter)) {
            $query->where('area_id', $this->areaFilter);
        }

        if (! empty($this->search)) {
            $search = '%'.trim($this->search).'%';
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', $search)
                    ->orWhere('phone', 'like', $search)
                    ->orWhere('clinic_name', 'like', $search);
            });
        }

        return $query->orderBy('name')->get();
    }

    /**
     * Selected doctors for the active dispatch queue.
     *
     * @return Collection<int, Doctor>
     */
    public function getSelectedDoctorsProperty(): Collection
    {
        if (empty($this->selectedDoctorIds)) {
            return collect();
        }

        return Doctor::query()
            ->with(['area'])
            ->whereIn('id', $this->selectedDoctorIds)
            ->orderBy('name')
            ->get();
    }

    /**
     * Formatted queue items prepared for frontend dispatch console.
     *
     * @return array<int, array{
     *     id: int,
     *     name: string,
     *     formatted_name: string,
     *     phone: string,
     *     clean_phone: string,
     *     area: string,
     *     is_valid_phone: bool,
     *     is_sent: bool,
     *     is_skipped: bool
     * }>
     */
    public function getQueueItemsProperty(): array
    {
        return $this->selectedDoctors->map(function (Doctor $doctor): array {
            $formattedName = FestivalCardService::formatDoctorName($doctor->name);
            $cleanPhone = (string) ($doctor->whatsapp_number ?? '');
            $digits = preg_replace('/\D/', '', $cleanPhone);
            $isValidPhone = strlen($digits) >= 10;

            return [
                'id' => (int) $doctor->id,
                'name' => (string) $doctor->name,
                'formatted_name' => $formattedName,
                'phone' => (string) ($doctor->phone ?? ''),
                'clean_phone' => $cleanPhone,
                'area' => (string) ($doctor->area?->name ?? 'General'),
                'is_valid_phone' => $isValidPhone,
                'is_sent' => in_array($doctor->id, $this->sentDoctorIds, true),
                'is_skipped' => in_array($doctor->id, $this->skippedDoctorIds, true),
            ];
        })->values()->all();
    }

    public function selectAll(): void
    {
        $this->selectedDoctorIds = $this->availableDoctors
            ->filter(fn (Doctor $d) => ! empty($d->phone))
            ->pluck('id')
            ->all();

        Notification::make()
            ->title(count($this->selectedDoctorIds).' doctors selected for greetings.')
            ->success()
            ->send();
    }

    public function deselectAll(): void
    {
        $this->selectedDoctorIds = [];
        $this->currentIndex = 0;
    }

    public function toggleDoctor(int $doctorId): void
    {
        if (in_array($doctorId, $this->selectedDoctorIds, true)) {
            $this->selectedDoctorIds = array_values(array_diff($this->selectedDoctorIds, [$doctorId]));
        } else {
            $this->selectedDoctorIds[] = $doctorId;
        }
    }

    public function recordSent(int $doctorId): void
    {
        if (! in_array($doctorId, $this->sentDoctorIds, true)) {
            $this->sentDoctorIds[] = $doctorId;
        }
    }

    public function recordSkipped(int $doctorId): void
    {
        if (! in_array($doctorId, $this->skippedDoctorIds, true)) {
            $this->skippedDoctorIds[] = $doctorId;
        }
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('templateStudio')
                ->label('Festival Card Studio')
                ->icon(Heroicon::PaintBrush)
                ->color('gray')
                ->url(route('filament.console.resources.festival-card-templates.index')),

            Action::make('downloadAllZip')
                ->label('Download All Cards (ZIP)')
                ->icon(Heroicon::ArrowDownTray)
                ->color('primary')
                ->disabled(fn (): bool => empty($this->selectedDoctorIds))
                ->action(function (FestivalCardService $cardService): ?StreamedResponse {
                    $doctors = $this->selectedDoctors;
                    if ($doctors->isEmpty()) {
                        Notification::make()
                            ->title('Please select at least one doctor.')
                            ->warning()
                            ->send();

                        return null;
                    }

                    $template = $this->currentTemplate;
                    $zipPath = $cardService->createBulkCardsZip($doctors, $template);
                    $templateSlug = $template ? Str::slug($template->name) : 'greetings';
                    $zipFilename = $templateSlug.'_'.now()->format('Y-m-d').'.zip';

                    return response()->streamDownload(function () use ($zipPath): void {
                        $stream = fopen($zipPath, 'rb');
                        if ($stream) {
                            fpassthru($stream);
                            fclose($stream);
                        }
                        @unlink($zipPath);
                    }, $zipFilename, [
                        'Content-Type' => 'application/zip',
                    ]);
                }),
        ];
    }
}
