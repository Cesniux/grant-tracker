<?php

namespace App\Models;

use App\Enums\ApplicationStatus;
use App\Enums\Eligibility;
use App\Enums\Project;
use App\Enums\Region;
use App\Models\Concerns\HasEligibility;
use Database\Factories\CallFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\AsEnumCollection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Facades\Storage;

/**
 * A funding call: a funder's announcement that money is available for something, with a deadline.
 */
#[Fillable([
    'funder',
    'title',
    'url',
    'deadline',
    'max_amount_eur',
    'region',
    'individuals_eligible',
    'projects',
    'notes',
])]
class Call extends Model
{
    /** @use HasFactory<CallFactory> */
    use HasEligibility, HasFactory;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'deadline' => 'date',
            'max_amount_eur' => 'integer',
            'region' => Region::class,
            'individuals_eligible' => Eligibility::class,
            'projects' => AsEnumCollection::of(Project::class),
        ];
    }

    /**
     * Deleting a call removes its application rows through the database; remove the stored files too.
     */
    protected static function booted(): void
    {
        static::deleting(function (Call $call): void {
            if ($call->application !== null) {
                Storage::disk('local')->deleteDirectory($call->application->storageDirectory());
            }
        });
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return HasOne<Application, $this>
     */
    public function application(): HasOne
    {
        return $this->hasOne(Application::class);
    }

    /**
     * Calls I can still apply for: deadline not passed, not closed to private individuals,
     * and either untouched or still being prepared.
     *
     * @param  Builder<Call>  $query
     */
    #[Scope]
    protected function openForApplying(Builder $query): void
    {
        $query->excludingIneligible()
            ->whereDate('deadline', '>=', today())
            ->where(function (Builder $query): void {
                $query->whereDoesntHave('application')
                    ->orWhereHas('application', fn (Builder $query) => $query->where('status', ApplicationStatus::Preparing));
            });
    }

    public function isPastDeadline(): bool
    {
        return $this->deadline->isBefore(today());
    }
}
