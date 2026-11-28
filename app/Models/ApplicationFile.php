<?php

namespace App\Models;

use Database\Factories\ApplicationFileFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

/**
 * A file attached to an application (a budget sheet, a draft, a portfolio PDF). Stored on the private disk.
 */
#[Fillable(['original_name', 'path', 'mime_type', 'size_bytes'])]
class ApplicationFile extends Model
{
    /** @use HasFactory<ApplicationFileFactory> */
    use HasFactory;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'size_bytes' => 'integer',
        ];
    }

    protected static function booted(): void
    {
        static::deleted(function (ApplicationFile $file): void {
            Storage::disk('local')->delete($file->path);
        });
    }

    /**
     * @return BelongsTo<Application, $this>
     */
    public function application(): BelongsTo
    {
        return $this->belongsTo(Application::class);
    }

    public function readableSize(): string
    {
        return $this->size_bytes >= 1024 * 1024
            ? number_format($this->size_bytes / 1024 / 1024, 1).' MB'
            : max(1, (int) round($this->size_bytes / 1024)).' KB';
    }
}
