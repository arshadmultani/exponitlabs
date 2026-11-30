<?php

namespace App\Filament\Resources\FestivalCardTemplates\Schemas;

use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\View;
use Filament\Schemas\Schema;

class FestivalCardTemplateForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Template Details')
                    ->description('Set template name and upload background artwork. Leave the doctor name space blank on the poster.')
                    ->columns(2)
                    ->components([
                        TextInput::make('name')
                            ->label('Template Name')
                            ->placeholder('e.g. Diwali 2026 - Golden Diya')
                            ->required()
                            ->maxLength(255),

                        FileUpload::make('image_path')
                            ->label('Poster Artwork Image')
                            ->helperText('Upload clean high-res PNG or JPG artwork. The doctor name will be stamped dynamically.')
                            ->image()
                            ->disk('public')
                            ->directory('festival-templates')
                            ->visibility('public')
                            ->maxSize(15 * 1024)
                            ->required(fn (string $operation): bool => $operation === 'create')
                            ->dehydrated(fn ($state) => filled($state))
                            ->live(),

                        Textarea::make('default_message')
                            ->label('Default WhatsApp Greeting Copy')
                            ->placeholder('Wishing you a very Happy Diwali, {doctor_name}! May this auspicious occasion bring good health and prosperity. - Exponit Labs')
                            ->helperText('Use {doctor_name} or {name} as dynamic placeholder.')
                            ->rows(3)
                            ->columnSpanFull(),

                        Toggle::make('is_default')
                            ->label('Set as Default Template')
                            ->helperText('Auto-selected for new festival greetings'),

                        Toggle::make('is_active')
                            ->label('Active for Dispatches')
                            ->default(true),

                        // Form state tracked and saved by Filament
                        Hidden::make('text_y_percent')->default(56.84),
                        Hidden::make('text_x_percent')->default(50.00),
                        Hidden::make('text_align')->default('center'),
                        Hidden::make('text_color')->default('#3a1042'),
                        Hidden::make('font_family')->default('PlayfairDisplay'),
                        Hidden::make('font_size_percent')->default(3.60),
                        Hidden::make('max_width_percent')->default(53.00),
                    ]),

                Section::make('Visual Placement & Live Studio')
                    ->description('Fine-tune text coordinates, size, and styling side-by-side with 0ms real-time preview.')
                    ->components([
                        View::make('filament.forms.festival-template-studio')
                            ->columnSpanFull(),
                    ]),
            ]);
    }
}
