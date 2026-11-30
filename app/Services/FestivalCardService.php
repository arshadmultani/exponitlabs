<?php

namespace App\Services;

use App\Models\Doctor;
use App\Models\FestivalCardTemplate;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;
use ZipArchive;

class FestivalCardService
{
    public const DHANTERAS_TEMPLATE_PATH = 'images/festival-templates/dhanteras_clean.png';

    public const FONT_PATH = 'fonts/PlayfairDisplay.ttf';

    /**
     * Clean and normalize doctor name with 'Dr.' prefix and no duplicate prefixes.
     */
    public static function formatDoctorName(?string $rawName): string
    {
        $name = trim($rawName ?? 'Doctor');
        while (preg_match('/^dr\.?\s*/i', $name)) {
            $name = preg_replace('/^dr\.?\s*/i', '', $name);
        }

        $cleaned = trim($name);
        if ($cleaned === '') {
            $cleaned = 'Doctor';
        }

        return 'Dr. '.$cleaned;
    }

    /**
     * Generate a personalized card GD image resource using a database template.
     * Displays ONLY the doctor's name with prefix 'Dr.' and NO specialty.
     *
     * @param  Doctor|array{name?: string}  $doctor
     */
    public function generateCard(Doctor|array $doctor, ?FestivalCardTemplate $template = null): \GdImage
    {
        if (! $template) {
            $template = FestivalCardTemplate::where('is_active', true)->where('is_default', true)->first()
                ?? FestivalCardTemplate::first();
        }

        $templatePath = $template ? $template->getLocalPath() : public_path(self::DHANTERAS_TEMPLATE_PATH);

        if (! file_exists($templatePath)) {
            throw new \RuntimeException("Template image file not found at: {$templatePath}");
        }

        $imageData = file_get_contents($templatePath);
        if ($imageData === false) {
            throw new \RuntimeException("Unable to read template image from: {$templatePath}");
        }

        $im = imagecreatefromstring($imageData);
        if (! $im) {
            throw new \RuntimeException("Failed to load image resource from: {$templatePath}");
        }

        imagealphablending($im, true);
        imagesavealpha($im, true);

        $w = imagesx($im);
        $h = imagesy($im);
        $fontPath = public_path(self::FONT_PATH);

        $docName = $doctor instanceof Doctor
            ? ($doctor->name ?? 'Doctor')
            : ($doctor['name'] ?? 'Doctor');

        $formattedName = self::formatDoctorName($docName);

        // Parse hex text color (e.g. #3a1042 or #ffffff)
        $hex = $template ? ($template->text_color ?? '#3a1042') : '#3a1042';
        $hex = ltrim($hex, '#');
        if (strlen($hex) === 3) {
            $hex = $hex[0].$hex[0].$hex[1].$hex[1].$hex[2].$hex[2];
        }
        $r = 58;
        $g = 16;
        $b = 66;
        if (strlen($hex) === 6) {
            sscanf($hex, '%02x%02x%02x', $r, $g, $b);
        }
        $textColor = imagecolorallocate($im, (int) $r, (int) $g, (int) $b);

        // Proportional percentages
        $yPercent = $template ? (float) $template->text_y_percent : 56.84;
        $xPercent = $template ? (float) $template->text_x_percent : 50.00;
        $fontSizePercent = $template ? (float) $template->font_size_percent : 3.60;
        $maxWidthPercent = $template ? (float) $template->max_width_percent : 53.00;
        $textAlign = $template ? ($template->text_align ?? 'center') : 'center';

        $maxWidth = (int) round($w * ($maxWidthPercent / 100));
        $baseFontSize = max(18, (int) round($w * ($fontSizePercent / 100)));
        $minFontSize = 16;

        $targetY = (int) round($h * ($yPercent / 100));

        if (file_exists($fontPath)) {
            $fontSize = $baseFontSize;
            do {
                $bbox = imagettfbbox($fontSize, 0, $fontPath, $formattedName);
                $textWidth = $bbox[2] - $bbox[0];
                if ($textWidth <= $maxWidth || $fontSize <= $minFontSize) {
                    break;
                }
                $fontSize -= 1;
            } while ($fontSize > $minFontSize);

            // Compute X position based on alignment
            if ($textAlign === 'left') {
                $targetX = (int) round($w * ($xPercent / 100));
            } elseif ($textAlign === 'right') {
                $targetX = (int) round($w * ($xPercent / 100) - $textWidth);
            } else {
                // center
                $targetX = (int) round(($w * ($xPercent / 100)) - ($textWidth / 2));
            }

            imagettftext($im, $fontSize, 0, $targetX, $targetY, $textColor, $fontPath, $formattedName);
        } else {
            // Built-in GD font fallback
            $fontWidth = imagefontwidth(5);
            $textWidth = strlen($formattedName) * $fontWidth;
            $targetX = (int) round(($w - $textWidth) / 2);
            imagestring($im, 5, $targetX, $targetY - 15, $formattedName, $textColor);
        }

        return $im;
    }

    /**
     * Backward-compatible helper for Dhanteras.
     *
     * @param  Doctor|array{name?: string}  $doctor
     */
    public function generateDhanterasCard(Doctor|array $doctor): \GdImage
    {
        return $this->generateCard($doctor);
    }

    /**
     * Generate PNG binary bytes for a doctor's card.
     *
     * @param  Doctor|array{name?: string}  $doctor
     */
    public function generateCardPngString(Doctor|array $doctor, ?FestivalCardTemplate $template = null): string
    {
        $im = $this->generateCard($doctor, $template);

        ob_start();
        imagepng($im);
        $data = ob_get_clean();
        imagedestroy($im);

        return $data;
    }

    /**
     * Bundle multiple doctors' personalized cards into a downloadable ZIP archive.
     *
     * @param  Collection<int, Doctor>|array<int, Doctor|array{id?: int, name: string}>  $doctors
     */
    public function createBulkCardsZip(Collection|array $doctors, ?FestivalCardTemplate $template = null): string
    {
        $tempDir = storage_path('app/temp-zips');
        if (! file_exists($tempDir)) {
            @mkdir($tempDir, 0755, true);
        }

        $templateSlug = $template ? Str::slug($template->name) : 'greetings';
        $zipPath = $tempDir.'/'.$templateSlug.'_cards_'.now()->format('Ymd_His').'_'.Str::random(6).'.zip';
        $zip = new ZipArchive;

        if ($zip->open($zipPath, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            throw new \RuntimeException("Unable to open ZIP archive at: {$zipPath}");
        }

        $usedFilenames = [];

        foreach ($doctors as $doctor) {
            $docName = $doctor instanceof Doctor ? $doctor->name : ($doctor['name'] ?? 'Doctor');
            $formattedName = self::formatDoctorName($docName);
            $safeSlug = Str::slug($formattedName);

            $filename = "{$safeSlug}.png";
            $count = 1;
            while (isset($usedFilenames[$filename])) {
                $filename = "{$safeSlug}_{$count}.png";
                $count++;
            }
            $usedFilenames[$filename] = true;

            $pngData = $this->generateCardPngString($doctor, $template);
            $zip->addFromString($filename, $pngData);
        }

        $zip->close();

        return $zipPath;
    }
}
