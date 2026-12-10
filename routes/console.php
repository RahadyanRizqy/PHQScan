<?php

use App\Models\SchoolClass;
use App\Services\QrCodeService;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('phqscan:export-qr', function (QrCodeService $qrCodeService) {
    $outputDir = base_path('qr-codes-1080');
    if (! is_dir($outputDir)) {
        mkdir($outputDir, 0775, true);
    }

    $classes = SchoolClass::orderBy('class_name')->get();
    if ($classes->isEmpty()) {
        $this->error('Belum ada data kelas di database.');

        return 1;
    }

    foreach ($classes as $schoolClass) {
        $png = $qrCodeService->pngBinary($schoolClass);
        $fileName = sprintf('QR-CLASS-%s.png', preg_replace('/[^A-Za-z0-9]/', '', $schoolClass->class_name));
        $fullPath = $outputDir.DIRECTORY_SEPARATOR.$fileName;
        file_put_contents($fullPath, $png);

        $info = getimagesizefromstring($png);
        $dims = $info ? "{$info[0]}x{$info[1]}" : 'unknown';
        $this->line("Exported: {$fileName} ({$dims}) -> {$schoolClass->class_code}");
    }

    $this->info("Selesai! {$classes->count()} file QR Code 1080x1080 tersimpan di: {$outputDir}");

    return 0;
})->purpose('Export semua QR Code kelas dengan logo Pelita Hati ke PNG 1080x1080');
