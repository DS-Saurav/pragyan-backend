<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ParentTestimonial;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

class ParentTestimonialController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $tab = $request->get('tab', 'all');
        $query = ParentTestimonial::query()->with('student');

        if ($tab === 'active') {
            $query->where('is_active', true);
        } elseif ($tab === 'inactive') {
            $query->where('is_active', false);
        }

        if ($request->filled('search')) {
            $search = $request->string('search')->toString();
            $query->where(function ($q) use ($search): void {
                $q->where('parent_name', 'like', "%{$search}%")
                    ->orWhere('testimonial', 'like', "%{$search}%")
                    ->orWhereHas('student', function ($sq) use ($search): void {
                        $sq->where('first_name', 'like', "%{$search}%")
                            ->orWhere('last_name', 'like', "%{$search}%");
                    });
            });
        }

        $items = $query->latest()->get()->map(fn (ParentTestimonial $item) => $this->formatItem($item));
        $all = ParentTestimonial::all();

        return response()->json([
            'testimonials' => $items,
            'counts' => [
                'all' => $all->count(),
                'active' => $all->where('is_active', true)->count(),
                'inactive' => $all->where('is_active', false)->count(),
            ],
        ]);
    }

    public function show(ParentTestimonial $parentTestimonial): JsonResponse
    {
        return response()->json(['testimonial' => $this->formatItem($parentTestimonial)]);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $this->validatePayload($request);
        $validated['is_active'] = array_key_exists('is_active', $validated)
            ? (bool) $validated['is_active']
            : true;

        unset($validated['remove_parent_image']);

        if ($request->hasFile('parent_image')) {
            $validated['parent_image'] = $this->storeParentImage($request->file('parent_image'));
        } else {
            unset($validated['parent_image']);
        }

        $item = ParentTestimonial::create($validated)->load('student');

        return response()->json(['testimonial' => $this->formatItem($item)], 201);
    }

    public function update(Request $request, ParentTestimonial $parentTestimonial): JsonResponse
    {
        $validated = $this->validatePayload($request);

        $removeImage = (bool) ($validated['remove_parent_image'] ?? false);
        unset($validated['remove_parent_image']);

        if ($request->hasFile('parent_image')) {
            $newPath = $this->storeParentImage($request->file('parent_image'));
            $this->deleteStoredImage($parentTestimonial->parent_image);
            $validated['parent_image'] = $newPath;
        } elseif ($removeImage) {
            $this->deleteStoredImage($parentTestimonial->parent_image);
            $validated['parent_image'] = null;
        } else {
            unset($validated['parent_image']);
        }

        $parentTestimonial->update($validated);

        return response()->json(['testimonial' => $this->formatItem($parentTestimonial->fresh()->load('student'))]);
    }

    public function toggle(ParentTestimonial $parentTestimonial): JsonResponse
    {
        $parentTestimonial->update(['is_active' => ! $parentTestimonial->is_active]);

        return response()->json(['testimonial' => $this->formatItem($parentTestimonial->fresh()->load('student'))]);
    }

    public function destroy(ParentTestimonial $parentTestimonial): JsonResponse
    {
        $this->deleteStoredImage($parentTestimonial->parent_image);
        $parentTestimonial->delete();

        return response()->json(['deleted' => true]);
    }

    private function validatePayload(Request $request): array
    {
        $this->guardPhpUploadError($request);

        return $request->validate([
            'student_id' => 'nullable|integer|exists:students,id',
            'parent_name' => 'required|string|max:150',
            'testimonial' => 'required|string',
            'parent_image' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:5120',
            'remove_parent_image' => 'sometimes|boolean',
            'is_active' => 'sometimes|boolean',
        ], [
            'parent_image.image' => 'Parent image must be a valid image file.',
            'parent_image.mimes' => 'Parent image must be a JPG, JPEG, PNG, or WEBP file.',
            'parent_image.max' => 'Parent image must not be larger than 5 MB.',
        ]);
    }

    private function guardPhpUploadError(Request $request): void
    {
        $file = $request->file('parent_image');
        if ($file && ! $file->isValid()) {
            $message = match ($file->getError()) {
                UPLOAD_ERR_INI_SIZE => sprintf(
                    'Parent image exceeds the server upload limit (%s).',
                    ini_get('upload_max_filesize') ?: '2M'
                ),
                UPLOAD_ERR_FORM_SIZE => 'Parent image exceeds the maximum allowed form size.',
                UPLOAD_ERR_PARTIAL => 'Parent image was only partially uploaded. Please try again.',
                default => 'Parent image failed to upload: '.$file->getErrorMessage(),
            };

            throw ValidationException::withMessages(['parent_image' => [$message]]);
        }
    }

    private function storeParentImage(UploadedFile $file): string
    {
        try {
            $path = $file->store('testimonials/parents', 'r2');
        } catch (\Throwable $e) {
            throw ValidationException::withMessages([
                'parent_image' => ['Cloudflare R2 upload failed: '.$e->getMessage()],
            ]);
        }

        if (! $path) {
            throw ValidationException::withMessages([
                'parent_image' => ['Cloudflare R2 upload failed: storage returned an empty path.'],
            ]);
        }

        return $path;
    }

    private function deleteStoredImage(?string $path): void
    {
        $trimmed = trim((string) $path);
        if ($trimmed === '' || str_starts_with($trimmed, 'http://') || str_starts_with($trimmed, 'https://') || str_starts_with($trimmed, '/')) {
            return;
        }

        if (Storage::disk('r2')->exists($trimmed)) {
            Storage::disk('r2')->delete($trimmed);
        }
    }

    /** @return array<string, mixed> */
    private function formatItem(ParentTestimonial $item): array
    {
        return [
            'id' => $item->id,
            'studentId' => $item->student_id,
            'studentName' => $item->student?->full_name ?? '',
            'studentClass' => $item->student?->class_applied ?? '',
            'parentName' => $item->parent_name,
            'parentImage' => $item->parentImageUrl(),
            'testimonial' => $item->testimonial,
            'isActive' => (bool) $item->is_active,
            'createdAt' => $item->created_at?->toIso8601String(),
            'updatedAt' => $item->updated_at?->toIso8601String(),
        ];
    }
}
