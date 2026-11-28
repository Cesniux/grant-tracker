<?php

namespace Tests\Feature;

use App\Enums\ApplicationStatus;
use App\Models\Application;
use App\Models\Call;
use App\Models\ExpectedCall;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Collection;
use Tests\TestCase;

class DashboardTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->freezeTime();
    }

    /**
     * @return Collection<int, string>
     */
    private function titles(mixed $calls): Collection
    {
        return collect($calls)->pluck('title')->sort()->values();
    }

    public function test_open_calls_leave_out_closed_ineligible_and_finished_ones(): void
    {
        $user = User::factory()->create();
        Call::factory()->for($user)->create(['title' => 'Untouched', 'deadline' => today()->addDays(30)]);
        Call::factory()->for($user)->unclearEligibility()->create(['title' => 'Unclear eligibility', 'deadline' => today()->addDays(30)]);
        Application::factory()->for(Call::factory()->for($user)->state(['title' => 'Preparing', 'deadline' => today()->addDays(30)]))->create();
        Call::factory()->for($user)->create(['title' => 'Due today', 'deadline' => today()]);

        Call::factory()->for($user)->create(['title' => 'Deadline passed', 'deadline' => today()->subDay()]);
        Call::factory()->for($user)->ineligible()->create(['title' => 'Companies only', 'deadline' => today()->addDays(30)]);
        Application::factory()->for(Call::factory()->for($user)->state(['title' => 'Not for me', 'deadline' => today()->addDays(30)]))
            ->status(ApplicationStatus::NotForMe)->create();
        Application::factory()->for(Call::factory()->for($user)->state(['title' => 'Already submitted', 'deadline' => today()->addDays(30)]))
            ->status(ApplicationStatus::Submitted)->create();
        Call::factory()->create(['title' => 'Someone else’s', 'deadline' => today()->addDays(30)]);

        $response = $this->actingAs($user)->get(route('dashboard'))->assertOk();

        $this->assertEquals(
            collect(['Due today', 'Preparing', 'Unclear eligibility', 'Untouched']),
            $this->titles($response->viewData('openCalls')),
        );
    }

    public function test_deadlines_within_14_days_are_split_from_later_ones(): void
    {
        $user = User::factory()->create();
        Call::factory()->for($user)->create(['title' => 'In 14 days', 'deadline' => today()->addDays(14)]);
        Call::factory()->for($user)->create(['title' => 'In 15 days', 'deadline' => today()->addDays(15)]);

        $response = $this->actingAs($user)->get(route('dashboard'));

        $this->assertEquals(collect(['In 14 days']), $this->titles($response->viewData('dueSoon')));
        $this->assertEquals(collect(['In 15 days']), $this->titles($response->viewData('dueLater')));
    }

    public function test_applications_in_progress_are_preparing_or_submitted(): void
    {
        $user = User::factory()->create();
        foreach (ApplicationStatus::cases() as $status) {
            Application::factory()
                ->for(Call::factory()->for($user)->state(['title' => $status->label()]))
                ->status($status)
                ->create();
        }

        $response = $this->actingAs($user)->get(route('dashboard'));

        $this->assertEquals(collect(['Preparing', 'Submitted']), $this->titles($response->viewData('inProgress')));
    }

    public function test_expected_calls_in_the_next_three_months_are_shown(): void
    {
        $user = User::factory()->create();
        ExpectedCall::factory()->for($user)->create(['title' => 'Coming soon', 'expected_month' => today()->addMonths(2)->startOfMonth()]);
        ExpectedCall::factory()->for($user)->create(['title' => 'Next year', 'expected_month' => today()->addMonths(10)->startOfMonth()]);

        $this->actingAs($user)
            ->get(route('dashboard'))
            ->assertSee('Coming soon')
            ->assertDontSee('Next year');
    }
}
