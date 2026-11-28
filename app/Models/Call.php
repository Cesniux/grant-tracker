<?php

namespace App\Models;

use App\Enums\Eligibility;
use App\Enums\Project;
use App\Enums\Region;
use Database\Factories\CallFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\AsEnumCollection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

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
    use HasFactory;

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
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Leave out calls that are closed to private individuals.
     *
     * @param  Builder<Call>  $query
     */
    #[Scope]
    protected function excludingIneligible(Builder $query): void
    {
        $query->where('individuals_eligible', '!=', Eligibility::No->value);
    }

    public function isPastDeadline(): bool
    {
        return $this->deadline->isBefore(today());
    }
}
