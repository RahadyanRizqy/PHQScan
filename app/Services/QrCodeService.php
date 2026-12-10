<?php

namespace App\Services;

use App\Models\SchoolClass;
use chillerlan\QRCode\Common\EccLevel;
use chillerlan\QRCode\Output\QRGdImagePNG;
use chillerlan\QRCode\QRCode;
use chillerlan\QRCode\QROptions;

class QrCodeService
{
    /**
     * Menghasilkan data URI PNG QR Code (dengan logo Pelita Hati di tengah)
     * untuk preview di dasbor admin & halaman cetak.
     */
    public function svgDataUri(string $classCode): string
    {
        return 'data:image/png;base64,'.base64_encode($this->qrWithLogoBinary($classCode, 520));
    }

    /**
     * Menghasilkan gambar QR Code murni berbentuk persegi dengan logo pelitahati_logo_v2.png di tengah.
     */
    public function qrWithLogoBinary(string $classCode, int $targetSize = 760): string
    {
        $options = new QROptions([
            'outputInterface' => QRGdImagePNG::class,
            'eccLevel' => EccLevel::H,
            'version' => 4,
            'scale' => 20,
            'quietzoneSize' => 2,
            'addLogoSpace' => true,
            'logoSpaceWidth' => 9,
            'logoSpaceHeight' => 9,
            'outputBase64' => false,
            'imageTransparent' => false,
        ]);

        $rawQrPng = (new QRCode($options))->render($classCode);
        $rawQr = @imagecreatefromstring($rawQrPng);
        if (! $rawQr) {
            return $rawQrPng;
        }

        $qrCanvas = imagecreatetruecolor($targetSize, $targetSize);
        $white = imagecolorallocate($qrCanvas, 255, 255, 255);
        imagefilledrectangle($qrCanvas, 0, 0, $targetSize, $targetSize, $white);

        // Gunakan nearest-neighbor (imagecopyresized) agar modul QR tetap tajam 100%
        imagecopyresized(
            $qrCanvas,
            $rawQr,
            0,
            0,
            0,
            0,
            $targetSize,
            $targetSize,
            imagesx($rawQr),
            imagesy($rawQr)
        );
        imagedestroy($rawQr);

        $this->overlayLogo($qrCanvas, $targetSize);

        ob_start();
        imagepng($qrCanvas, null, 6);
        $binary = ob_get_clean();
        imagedestroy($qrCanvas);

        return $binary !== false ? $binary : $rawQrPng;
    }

    /**
     * Menghasilkan gambar PNG QR Code siap cetak ukuran tepat 1080x1080 px
     * lengkap dengan logo pelitahati_logo_v2.png di tengah, header Pelita Hati School, nama kelas & class_code.
     */
    public function pngBinary(SchoolClass $schoolClass): string
    {
        $size = 1080;
        $qrSize = 740;

        $qrPng = $this->qrWithLogoBinary($schoolClass->class_code, $qrSize);
        $qrImg = @imagecreatefromstring($qrPng);
        if (! $qrImg) {
            return $qrPng;
        }

        $canvas = imagecreatetruecolor($size, $size);
        imageantialias($canvas, true);

        $white = imagecolorallocate($canvas, 255, 255, 255);
        $slate900 = imagecolorallocate($canvas, 15, 23, 42);
        $slate600 = imagecolorallocate($canvas, 71, 85, 105);
        $slate400 = imagecolorallocate($canvas, 148, 163, 184);
        $accentBlue = imagecolorallocate($canvas, 37, 99, 235);
        $border = imagecolorallocate($canvas, 203, 213, 225);

        imagefilledrectangle($canvas, 0, 0, $size, $size, $white);

        // Frame luar tipis & rapi
        $pad = 24;
        imagerectangle($canvas, $pad, $pad, $size - $pad, $size - $pad, $border);
        imagerectangle($canvas, $pad + 1, $pad + 1, $size - $pad - 1, $size - $pad - 1, $border);
        imagefilledrectangle($canvas, $pad + 2, $pad + 2, $size - $pad - 2, $pad + 12, $accentBlue);

        // Letakkan QR Code di tengah (x = 170, y = 185)
        $qrX = (int) round(($size - $qrSize) / 2);
        $qrY = 185;
        imagecopy($canvas, $qrImg, $qrX, $qrY, 0, 0, $qrSize, $qrSize);

        $schoolTitle = 'PELITA HATI SCHOOL';
        $classTitle = 'CLASS '.$schoolClass->class_name;
        $subtitle = 'Scan QR Code ini untuk mengambil nomor antrean konsultasi';
        $codeLabel = $schoolClass->class_code;

        $fontBold = $this->resolveFont(true);
        $fontRegular = $this->resolveFont(false);

        if ($fontBold && $fontRegular) {
            $this->drawCenteredTtf($canvas, 22, $size, 82, $accentBlue, $fontBold, $schoolTitle);
            $this->drawCenteredTtf($canvas, 48, $size, 150, $slate900, $fontBold, $classTitle);
            $this->drawCenteredTtf($canvas, 19, $size, 974, $slate600, $fontRegular, $subtitle);
            $this->drawCenteredTtf($canvas, 22, $size, 1018, $slate400, $fontBold, $codeLabel);
        } else {
            $this->drawCenteredBuiltin($canvas, 5, $size, 58, $accentBlue, $schoolTitle);
            $this->drawCenteredBuiltin($canvas, 5, $size, 108, $slate900, $classTitle);
            $this->drawCenteredBuiltin($canvas, 4, $size, 956, $slate600, $subtitle);
            $this->drawCenteredBuiltin($canvas, 5, $size, 996, $slate400, $codeLabel);
        }

        ob_start();
        imagepng($canvas, null, 6);
        $result = ob_get_clean();

        imagedestroy($qrImg);
        imagedestroy($canvas);

        return $result !== false ? $result : $qrPng;
    }

    protected function overlayLogo($qrCanvas, int $qrSize): void
    {
        $logoPath = $this->resolveLogoPath();
        if (! $logoPath) {
            return;
        }

        $logo = @imagecreatefrompng($logoPath);
        if (! $logo) {
            return;
        }

        imagealphablending($qrCanvas, true);
        imagesavealpha($qrCanvas, true);

        $origW = imagesx($logo);
        $origH = imagesy($logo);

        $boxSize = (int) round($qrSize * 0.235);
        $boxX = (int) round(($qrSize - $boxSize) / 2);
        $boxY = (int) round(($qrSize - $boxSize) / 2);

        $white = imagecolorallocate($qrCanvas, 255, 255, 255);
        imagefilledrectangle($qrCanvas, $boxX, $boxY, $boxX + $boxSize, $boxY + $boxSize, $white);

        $maxLogoSize = (int) round($qrSize * 0.215);
        $ratio = min($maxLogoSize / $origW, $maxLogoSize / $origH);
        $newW = (int) round($origW * $ratio);
        $newH = (int) round($origH * $ratio);

        $dstX = (int) round(($qrSize - $newW) / 2);
        $dstY = (int) round(($qrSize - $newH) / 2);

        imagecopyresampled($qrCanvas, $logo, $dstX, $dstY, 0, 0, $newW, $newH, $origW, $origH);
        imagedestroy($logo);
    }

    protected function resolveLogoPath(): ?string
    {
        $candidates = [
            public_path('images/pelitahati_logo_v2.png'),
            public_path('images/pelitahati_logo_v3.png'),
        ];

        foreach ($candidates as $path) {
            if (is_file($path) && is_readable($path)) {
                return $path;
            }
        }

        return null;
    }

    protected function resolveFont(bool $bold): ?string
    {
        $candidates = $bold
            ? [
                'C:\\Windows\\Fonts\\segoeuib.ttf',
                'C:\\Windows\\Fonts\\arialbd.ttf',
                '/usr/share/fonts/truetype/dejavu/DejaVuSans-Bold.ttf',
            ]
            : [
                'C:\\Windows\\Fonts\\segoeui.ttf',
                'C:\\Windows\\Fonts\\arial.ttf',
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

    protected function drawCenteredBuiltin($image, int $font, int $canvasWidth, int $y, int $color, string $text): void
    {
        $textWidth = strlen($text) * imagefontwidth($font);
        $x = (int) round(($canvasWidth - $textWidth) / 2);
        imagestring($image, $font, $x, $y, $text, $color);
    }
}
