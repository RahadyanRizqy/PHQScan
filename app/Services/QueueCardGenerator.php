<?php

namespace App\Services;

use App\Enums\QueueStatus;
use App\Models\Queue;
use Illuminate\Support\Facades\Storage;
use RuntimeException;

class QueueCardGenerator
{
    public function generate(Queue $queue, ?string $oldPath = null): string
    {
        $queue->loadMissing('schoolClass');

        $width = 960;
        $height = 640;

        $image = imagecreatetruecolor($width, $height);
        if (! $image) {
            throw new RuntimeException('Gagal menginisialisasi kanvas GD untuk Queue Card.');
        }

        imageantialias($image, true);

        // Colors (mempertahankan palet visual PHQrueue)
        $bgOuter = imagecolorallocate($image, 248, 250, 252);     // #F8FAFC
        $white = imagecolorallocate($image, 255, 255, 255);       // #FFFFFF
        $borderDark = imagecolorallocate($image, 30, 41, 59);     // #1E293B
        $borderLight = imagecolorallocate($image, 203, 213, 225); // #CBD5E1
        $slate900 = imagecolorallocate($image, 15, 23, 42);       // #0F172A
        $slate700 = imagecolorallocate($image, 51, 65, 85);       // #334155
        $slate500 = imagecolorallocate($image, 100, 116, 139);    // #64748B
        $accentBlue = imagecolorallocate($image, 37, 99, 235);    // #2563EB
        $amber700 = imagecolorallocate($image, 180, 83, 9);       // #B45309
        $emerald700 = imagecolorallocate($image, 4, 120, 87);     // #047857
        $rose700 = imagecolorallocate($image, 190, 18, 60);        // #BE123C

        $statusEnum = $queue->status instanceof QueueStatus
            ? $queue->status
            : QueueStatus::from((string) $queue->status);

        $statusColor = match ($statusEnum) {
            QueueStatus::Waiting => $amber700,
            QueueStatus::Called => $accentBlue,
            QueueStatus::Completed => $emerald700,
            QueueStatus::Forfeited => $rose700,
        };

        // Outer background
        imagefilledrectangle($image, 0, 0, $width, $height, $bgOuter);

        // Inner white card box with clean border
        $pad = 28;
        imagefilledrectangle($image, $pad, $pad, $width - $pad, $height - $pad, $white);

        // 3px outer card frame
        imagerectangle($image, $pad, $pad, $width - $pad, $height - $pad, $borderDark);
        imagerectangle($image, $pad + 1, $pad + 1, $width - $pad - 1, $height - $pad - 1, $borderDark);
        imagerectangle($image, $pad + 2, $pad + 2, $width - $pad - 2, $height - $pad - 2, $borderDark);

        // Top subtle accent strip inside card
        imagefilledrectangle($image, $pad + 3, $pad + 3, $width - $pad - 3, $pad + 14, $accentBlue);

        $fontRegular = $this->resolveFont(false);
        $fontBold = $this->resolveFont(true);

        $schoolText = 'Pelita Hati School';
        $headerText = 'Queue Card';
        $numberText = $queue->formatted_number;
        $classText = 'CLASS – '.($queue->schoolClass->class_name ?? '-');
        $statusText = 'Status: '.$statusEnum->label();
        $timeText = ($queue->scanned_at?->timezone('Asia/Jakarta')->format('d M Y, H:i') ?? now('Asia/Jakarta')->format('d M Y, H:i')).' WIB';

        if ($fontBold && $fontRegular) {
            // 0. School label: Pelita Hati School
            $this->drawCenteredTtf($image, 20, $width, 92, $accentBlue, $fontBold, $schoolText);

            // 1. Small header: Queue Card
            $this->drawCenteredTtf($image, 26, $width, 134, $slate500, $fontBold, $headerText);

            // 2. Large centered 2-digit number (e.g. 01)
            $numberFontSize = strlen($numberText) > 2 ? 132 : 160;
            $this->drawCenteredTtf($image, $numberFontSize, $width, 350, $slate900, $fontBold, $numberText);

            // 3. Smaller sub-header: CLASS – 2A
            $this->drawCenteredTtf($image, 34, $width, 434, $slate700, $fontBold, $classText);

            // Divider line before footer
            imageline($image, $pad + 44, 494, $width - $pad - 44, 494, $borderLight);
            imageline($image, $pad + 44, 495, $width - $pad - 44, 495, $borderLight);

            // 4. Bottom row: Status (left) & Timestamp (right)
            $maxHalfWidth = (int) (($width - ($pad + 44) * 2 - 36) / 2);
            $footerFontSize = $this->fitFontSize($fontBold, 22, 13, $statusText, $timeText, $maxHalfWidth);

            $leftX = $pad + 44;
            $footerY = 560;
            imagettftext($image, $footerFontSize, 0, $leftX, $footerY, $statusColor, $fontBold, $statusText);

            $timeBox = imagettfbbox($footerFontSize, 0, $fontRegular, $timeText);
            $timeWidth = abs($timeBox[2] - $timeBox[0]);
            $rightX = $width - $pad - 44 - $timeWidth;
            imagettftext($image, $footerFontSize, 0, max($leftX + $maxHalfWidth + 16, $rightX), $footerY, $slate900, $fontRegular, $timeText);
        } else {
            // Fallback using GD built-in fonts if system TTF is unavailable
            $this->drawCenteredBuiltin($image, 4, $width, 64, $accentBlue, $schoolText);
            $this->drawCenteredBuiltin($image, 5, $width, 96, $slate500, $headerText);
            $this->drawCenteredBuiltin($image, 5, $width, 260, $slate900, $numberText);
            $this->drawCenteredBuiltin($image, 5, $width, 350, $slate700, 'CLASS - '.($queue->schoolClass->class_name ?? '-'));
            imageline($image, $pad + 44, 488, $width - $pad - 44, 488, $borderLight);
            imagestring($image, 5, $pad + 44, 535, $statusText, $statusColor);
            $timeWidth = strlen($timeText) * imagefontwidth(5);
            imagestring($image, 5, $width - $pad - 44 - $timeWidth, 535, $timeText, $slate900);
        }

        ob_start();
        imagepng($image, null, 6);
        $pngBinary = ob_get_clean();
        imagedestroy($image);

        if ($pngBinary === false) {
            throw new RuntimeException('Gagal merender gambar PNG Queue Card.');
        }

        $classSlug = (string) preg_replace('/[^A-Za-z0-9]/', '', (string) ($queue->schoolClass->class_name ?? 'cls'));
        $tokenSlug = substr((string) preg_replace('/[^A-Za-z0-9]/', '', (string) $queue->device_token), 0, 8);
        $fileName = sprintf(
            'tickets/queue-%s-%s-%s-%s.png',
            strtolower($classSlug),
            $queue->formatted_number,
            strtolower($tokenSlug ?: 'dev'),
            now()->format('YmdHis').substr((string) microtime(true), -3)
        );

        Storage::disk('public')->put($fileName, $pngBinary);

        if ($oldPath && $oldPath !== $fileName && Storage::disk('public')->exists($oldPath)) {
            Storage::disk('public')->delete($oldPath);
        }

        return $fileName;
    }

    public function delete(?string $path): void
    {
        if ($path && Storage::disk('public')->exists($path)) {
            Storage::disk('public')->delete($path);
        }
    }

    protected function resolveFont(bool $bold): ?string
    {
        $candidates = $bold
            ? [
                'C:\\Windows\\Fonts\\segoeuib.ttf',
                'C:\\Windows\\Fonts\\arialbd.ttf',
                'C:\\Windows\\Fonts\\calibrib.ttf',
                'C:\\Windows\\Fonts\\verdanab.ttf',
                '/usr/share/fonts/truetype/dejavu/DejaVuSans-Bold.ttf',
            ]
            : [
                'C:\\Windows\\Fonts\\segoeui.ttf',
                'C:\\Windows\\Fonts\\arial.ttf',
                'C:\\Windows\\Fonts\\calibri.ttf',
                'C:\\Windows\\Fonts\\verdana.ttf',
                '/usr/share/fonts/truetype/dejavu/DejaVuSans.ttf',
            ];

        foreach ($candidates as $path) {
            if (is_file($path) && is_readable($path)) {
                return $path;
            }
        }

        return null;
    }

    protected function drawCenteredTtf($image, float $size, int $canvasWidth, int $baselineY, int $color, string $font, string $text): void
    {
        $bbox = imagettfbbox($size, 0, $font, $text);
        $textWidth = abs($bbox[2] - $bbox[0]);
        $x = (int) round(($canvasWidth - $textWidth) / 2);

        imagettftext($image, $size, 0, $x, $baselineY, $color, $font, $text);
    }

    protected function fitFontSize(string $font, int $maxSize, int $minSize, string $leftText, string $rightText, int $maxWidth): int
    {
        for ($size = $maxSize; $size >= $minSize; $size--) {
            $leftBox = imagettfbbox($size, 0, $font, $leftText);
            $rightBox = imagettfbbox($size, 0, $font, $rightText);

            $leftW = abs($leftBox[2] - $leftBox[0]);
            $rightW = abs($rightBox[2] - $rightBox[0]);

            if ($leftW <= $maxWidth && $rightW <= $maxWidth) {
                return $size;
            }
        }

        return $minSize;
    }

    protected function drawCenteredBuiltin($image, int $font, int $canvasWidth, int $y, int $color, string $text): void
    {
        $textWidth = strlen($text) * imagefontwidth($font);
        $x = (int) round(($canvasWidth - $textWidth) / 2);
        imagestring($image, $font, $x, $y, $text, $color);
    }
}
