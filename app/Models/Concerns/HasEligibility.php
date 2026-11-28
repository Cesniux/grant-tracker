<?php

namespace App\Models\Concerns;

use App\Enums\Eligibility;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;

/**
 * For models with an "open to private individuals" field.
 */
trait HasEligibility
{
    /**
     * Leave out rows that are closed to private individuals.
     *
     * @param  Builder<static>  $query
     */
    #[Scope]
    protected function excludingIneligible(Builder $query): void
    {
        $query->where('individuals_eligible', '!=', Eligibility::No->value);
    }
}
