<?php

namespace App\Models;

use App\Models\Concerns\LogsActivity;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LearningMaterial extends Model
{
    use HasFactory, LogsActivity;

    protected $fillable = [
        'subject_id',
        'class_id',
        'teacher_id',
        'title',
        'description',
        'file_path',
        'file_original_name',
        'file_mime',
        'file_size',
        'external_url',
        'is_published',
        'published_at',
    ];

    protected function casts(): array
    {
        return [
            'file_size' => 'integer',
            'is_published' => 'boolean',
            'published_at' => 'datetime',
        ];
    }

    public function subject(): BelongsTo
    {
        return $this->belongsTo(Subject::class);
    }

    public function class(): BelongsTo
    {
        return $this->belongsTo(Classes::class, 'class_id');
    }

    public function teacher(): BelongsTo
    {
        return $this->belongsTo(User::class, 'teacher_id');
    }

    /**
     * Limit materials to the ones that have been published.
     */
    public function scopePublished(Builder $query): Builder
    {
        return $query->where('is_published', true)
            ->where(function (Builder $query) {
                $query->whereNull('published_at')
                    ->orWhere('published_at', '<=', now());
            });
    }

    public function isPublished(): bool
    {
        return $this->is_published
            && ($this->published_at === null || $this->published_at->lte(now()));
    }

    public function hasFile(): bool
    {
        return filled($this->file_path);
    }

    public function hasExternalUrl(): bool
    {
        return filled($this->external_url);
    }

    /**
     * What kind of material this is, for a short badge: the file type ("PDF", "DOCX"),
     * "Tautan" for a link-only material, or "Teks" when it is just the written description.
     */
    public function kindLabel(): string
    {
        if ($this->hasFile()) {
            $extension = pathinfo($this->file_original_name ?: $this->file_path, PATHINFO_EXTENSION);

            return $extension !== '' ? strtoupper($extension) : 'Berkas';
        }

        return $this->hasExternalUrl() ? 'Tautan' : 'Teks';
    }

    public function readableFileSize(): string
    {
        $bytes = (int) $this->file_size;

        if ($bytes <= 0) {
            return '-';
        }

        if ($bytes >= 1024 * 1024) {
            return number_format($bytes / (1024 * 1024), 1, ',', '.').' MB';
        }

        return number_format($bytes / 1024, 0, ',', '.').' KB';
    }

    public function activityLabel(): string
    {
        return 'materi';
    }
}
