<?php

namespace Tests\Feature;

use App\Enums\ApplicationStatus;
use App\Models\Application;
use App\Models\Call;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ApplicationTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_call_page_shows_the_call_and_an_empty_application_form(): void
    {
        $user = User::factory()->create();
        $call = Call::factory()->for($user)->create(['title' => 'Album support']);

        $this->actingAs($user)
            ->get(route('calls.show', $call))
            ->assertOk()
            ->assertSee('Album support')
            ->assertSee('My application')
            ->assertSee('Save the application first');
    }

    public function test_saving_creates_the_application_once_and_then_updates_it(): void
    {
        $user = User::factory()->create();
        $call = Call::factory()->for($user)->create();

        $this->actingAs($user)
            ->put(route('calls.application.update', $call), ['status' => 'preparing', 'budget_eur' => 4500, 'notes' => 'Draft in Docs'])
            ->assertRedirect(route('calls.show', $call))
            ->assertSessionHasNoErrors();

        $this->actingAs($user)
            ->put(route('calls.application.update', $call), ['status' => 'submitted', 'budget_eur' => 4800, 'notes' => null]);

        $application = Application::query()->sole();
        $this->assertTrue($application->call->is($call));
        $this->assertSame(ApplicationStatus::Submitted, $application->status);
        $this->assertSame(4800, $application->budget_eur);
    }

    public function test_an_unknown_status_is_rejected(): void
    {
        $user = User::factory()->create();
        $call = Call::factory()->for($user)->create();

        $this->actingAs($user)
            ->put(route('calls.application.update', $call), ['status' => 'maybe'])
            ->assertSessionHasErrors('status');

        $this->assertDatabaseCount('applications', 0);
    }

    public function test_the_calls_list_shows_each_status(): void
    {
        $user = User::factory()->create();
        Application::factory()->for(Call::factory()->for($user))->status(ApplicationStatus::Won)->create();

        $this->actingAs($user)->get(route('calls.index'))->assertSee('Won');
    }

    public function test_a_user_cannot_see_or_change_someone_elses_application(): void
    {
        $user = User::factory()->create();
        $call = Call::factory()->create();

        $this->actingAs($user)->get(route('calls.show', $call))->assertForbidden();
        $this->actingAs($user)
            ->put(route('calls.application.update', $call), ['status' => 'preparing'])
            ->assertForbidden();

        $this->assertDatabaseCount('applications', 0);
    }
}
