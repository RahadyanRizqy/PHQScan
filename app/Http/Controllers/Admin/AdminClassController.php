<?php

namespace App\Http\Controllers\Admin;

use App\Enums\QueueStatus;
use App\Http\Controllers\Controller;
use App\Models\SchoolClass;
use App\Services\QrCodeService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class AdminClassController extends Controller
{
    public function __construct(
        protected QrCodeService $qrCodeService,
    ) {}

    public function index(): View
    {
        $classes = SchoolClass::withCount([
            'queues',
            'queues as active_queues_count' => fn ($q) => $q->whereIn('status', QueueStatus::activeValues()),
        ])
            ->orderBy('class_name')
            ->get()
            ->map(function (SchoolClass $schoolClass): SchoolClass {
                $schoolClass->qr_svg_uri = $this->qrCodeService->svgDataUri($schoolClass->class_code);

                return $schoolClass;
            });

        return view('admin.classes.index', compact('classes'));
    }

    public function store(Request $request): RedirectResponse|JsonResponse
    {
        $validated = $request->validate([
            'class_name' => ['required', 'string', 'max:50', 'unique:classes,class_name'],
            'class_code' => ['nullable', 'string', 'max:100', 'unique:classes,class_code'],
        ], [
            'class_name.required' => 'Nama kelas wajib diisi.',
            'class_name.unique' => 'Nama kelas sudah ada.',
            'class_code.unique' => 'Kode kelas sudah dipakai kelas lain.',
        ]);

        $className = strtoupper(trim($validated['class_name']));
        $classCode = trim((string) ($validated['class_code'] ?? ''));

        if ($classCode === '') {
            $classCode = SchoolClass::generateUniqueCode($className);
        }

        SchoolClass::create([
            'class_name' => $className,
            'class_code' => $classCode,
        ]);

        $message = "Kelas {$className} berhasil ditambahkan dengan kode QR {$classCode}.";

        return $request->expectsJson()
            ? response()->json(['message' => $message])
            : back()->with('status', $message);
    }

    public function update(Request $request, SchoolClass $schoolClass): RedirectResponse|JsonResponse
    {
        $validated = $request->validate([
            'class_name' => ['required', 'string', 'max:50', Rule::unique('classes', 'class_name')->ignore($schoolClass->id)],
            'class_code' => ['required', 'string', 'max:100', Rule::unique('classes', 'class_code')->ignore($schoolClass->id)],
        ], [
            'class_name.unique' => 'Nama kelas sudah digunakan.',
            'class_code.unique' => 'Kode QR kelas sudah digunakan.',
        ]);

        $schoolClass->update([
            'class_name' => strtoupper(trim($validated['class_name'])),
            'class_code' => trim($validated['class_code']),
        ]);

        $message = "Kelas {$schoolClass->class_name} berhasil diperbarui.";

        return $request->expectsJson()
            ? response()->json(['message' => $message])
            : back()->with('status', $message);
    }

    public function regenerateCode(Request $request, SchoolClass $schoolClass): RedirectResponse|JsonResponse
    {
        $schoolClass->class_code = SchoolClass::generateUniqueCode($schoolClass->class_name);
        $schoolClass->save();

        $message = "Kode QR kelas {$schoolClass->class_name} berhasil digenerate ulang: {$schoolClass->class_code}";

        return $request->expectsJson()
            ? response()->json(['message' => $message])
            : back()->with('status', $message);
    }

    public function destroy(Request $request, SchoolClass $schoolClass): RedirectResponse|JsonResponse
    {
        if ($schoolClass->queues()->exists()) {
            $message = "Kelas {$schoolClass->class_name} tidak dapat dihapus karena masih memiliki data antrean. Reset antrean kelas ini terlebih dahulu.";

            return $request->expectsJson()
                ? response()->json(['message' => $message], 422)
                : back()->withErrors(['class' => $message]);
        }

        $name = $schoolClass->class_name;
        $schoolClass->delete();

        $message = "Kelas {$name} berhasil dihapus.";

        return $request->expectsJson()
            ? response()->json(['message' => $message])
            : back()->with('status', $message);
    }

    public function qrDownload(SchoolClass $schoolClass): Response
    {
        $png = $this->qrCodeService->pngBinary($schoolClass);
        $fileName = sprintf('QR-CLASS-%s.png', preg_replace('/[^A-Za-z0-9]/', '', $schoolClass->class_name));

        return response($png, 200, [
            'Content-Type' => 'image/png',
            'Content-Disposition' => "attachment; filename=\"{$fileName}\"",
            'Cache-Control' => 'no-cache, no-store, must-revalidate',
        ]);
    }

    public function qrPrint(SchoolClass $schoolClass): View
    {
        $qrSvgUri = $this->qrCodeService->svgDataUri($schoolClass->class_code);

        return view('admin.classes.print-qr', compact('schoolClass', 'qrSvgUri'));
    }
}
