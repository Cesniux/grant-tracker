<?php

namespace App\Models;

use App\Enums\Eligibility;
use App\Enums\Project;
use App\Enums\Region;
use App\Models\Concerns\HasEligibility;
use Database\Factories\ExpectedCallFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Casts\AsEnumCollection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A call I expect a funder to announce later (often a yearly programme), with no deadline known yet.
 */
#[Fillable([
    'funder',
    'title',
    'url',
    'expected_month',
    'max_amount_eur',
    'region',
    'individuals_eligible',
    'projects',
    'notes',
])]
class ExpectedCall extends Model
{
    /** @use HasFactory<ExpectedCallFactory> */
    use HasEligibility, HasFactory;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'expected_month' => 'date',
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
     * True once the expected month is over and the call still hasn't been announced.
     */
    public function isOverdue(): bool
    {
        return $this->expected_month->endOfMonth()->isBefore(today());
    }
}
