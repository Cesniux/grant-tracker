<?php

namespace App\Models;

use App\Enums\ApplicationStatus;
use Database\Factories\ApplicationFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * My application to one call: its status, budget, notes and files. One per call.
 */
#[Fillable(['status', 'budget_eur', 'notes'])]
class Application extends Model
{
    /** @use HasFactory<ApplicationFactory> */
    use HasFactory;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => ApplicationStatus::class,
            'budget_eur' => 'integer',
        ];
    }

    /**
     * @return BelongsTo<Call, $this>
     */
    public function call(): BelongsTo
    {
        return $this->belongsTo(Call::class);
    }

    /**
     * @return HasMany<ApplicationFile, $this>
     */
    public function files(): HasMany
    {
        return $this->hasMany(ApplicationFile::class);
    }

    /**
     * The folder on the private disk that holds this application's files.
     */
    public function storageDirectory(): string
    {
        return 'application-files/'.$this->id;
    }
}
