<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class FestivalCardTemplate extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'slug',
        'image_path',
        'text_y_percent',
        'text_x_percent',
        'text_align',
        'text_color',
        'font_family',
        'font_size_percent',
        'max_width_percent',
        'default_message',
        'is_active',
        'is_default',
    ];

    protected $casts = [
        'text_y_percent' => 'float',
        'text_x_percent' => 'float',
        'font_size_percent' => 'float',
        'max_width_percent' => 'float',
        'is_active' => 'boolean',
        'is_default' => 'boolean',
    ];

    protected $appends = [
        'image_url',
    ];

    protected static function booted(): void
    {
        static::creating(function (FestivalCardTemplate $template): void {
            if (empty($template->slug)) {
                $baseSlug = Str::slug($template->name);
                $slug = $baseSlug;
                $counter = 1;
                while (static::where('slug', $slug)->exists()) {
                    $slug = "{$baseSlug}-".(++$counter);
                }
                $template->slug = $slug;
            }

            if ($template->is_default) {
                static::where('is_default', true)->update(['is_default' => false]);
            }
        });

        static::updating(function (FestivalCardTemplate $template): void {
            if ($template->is_default && $template->isDirty('is_default')) {
                static::where('id', '!=', $template->id)->where('is_default', true)->update(['is_default' => false]);
            }
        });
    }

    /**
     * Get absolute accessible URL for the template image.
     */
    public function getImageUrlAttribute(): string
    {
        if (empty($this->image_path)) {
            return asset('images/festival-templates/dhanteras_clean.png');
        }

        if (str_starts_with($this->image_path, 'http://') || str_starts_with($this->image_path, 'https://')) {
            return $this->image_path;
        }

        // If stored directly in public/ (e.g. seeded templates)
        if (str_starts_with($this->image_path, 'images/') || str_starts_with($this->image_path, 'build/')) {
            return asset($this->image_path);
        }

        // Standard Filament / Storage disk path
        return asset('storage/'.$this->image_path);
    }

    /**
     * Get local server filesystem path for GD/Imagick generation.
     */
    public function getLocalPath(): string
    {
        if (empty($this->image_path)) {
            return public_path('images/festival-templates/dhanteras_clean.png');
        }

        if (str_starts_with($this->image_path, 'images/') || str_starts_with($this->image_path, 'build/')) {
            return public_path($this->image_path);
        }

        $storagePath = storage_path('app/public/'.$this->image_path);
        if (file_exists($storagePath)) {
            return $storagePath;
        }

        return public_path($this->image_path);
    }

    /**
     * Scope active templates.
     */
    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }
}
