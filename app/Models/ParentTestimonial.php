<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

class ParentTestimonial extends Model
{
    use HasFactory;

    protected $table = 'parent_testimonials';

    protected $fillable = [
        'student_id',
        'parent_name',
        'parent_image',
        'testimonial',
        'is_active',
    ];

    protected $casts = [
        'student_id' => 'integer',
        'is_active' => 'boolean',
    ];

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    /**
     * Resolve the public URL for the parent's image stored on Cloudflare R2.
     */
    public function parentImageUrl(): string
    {
        $path = trim((string) $this->parent_image);
        if ($path === '') {
            return '';
        }

        if (str_starts_with($path, 'http://') || str_starts_with($path, 'https://') || str_starts_with($path, '/')) {
            return $path;
        }

        return Storage::disk('r2')->url($path);
    }
}
