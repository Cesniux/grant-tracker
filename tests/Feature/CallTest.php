<?php

namespace Tests\Feature;

use App\Enums\Eligibility;
use App\Enums\Project;
use App\Models\Call;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class CallTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @return array<string, mixed>
     */
    private function validCall(array $overrides = []): array
    {
        return array_merge([
            'funder' => 'Test Fund',
            'title' => 'Album support',
            'url' => 'https://example.org/call',
            'deadline' => today()->addDays(20)->toDateString(),
            'max_amount_eur' => 5000,
            'region' => 'lithuania',
            'individuals_eligible' => 'yes',
            'projects' => ['album', 'learning'],
            'notes' => 'Needs a budget table.',
        ], $overrides);
    }

    public function test_guests_are_sent_to_the_login_page(): void
    {
        $this->get(route('dashboard'))->assertRedirect(route('login'));
        $this->get(route('calls.index'))->assertRedirect(route('login'));
    }

    public function test_calls_closed_to_private_individuals_are_hidden_by_default(): void
    {
        $user = User::factory()->create();
        Call::factory()->for($user)->create(['title' => 'Open to me']);
        Call::factory()->for($user)->unclearEligibility()->create(['title' => 'Maybe open']);
        Call::factory()->for($user)->ineligible()->create(['title' => 'Companies only']);

        $this->actingAs($user)
            ->get(route('calls.index'))
            ->assertOk()
            ->assertSee('Open to me')
            ->assertSee('Maybe open')
            ->assertDontSee('Companies only');
    }

    public function test_hidden_calls_can_be_shown_on_request(): void
    {
        $user = User::factory()->create();
        Call::factory()->for($user)->ineligible()->create(['title' => 'Companies only']);

        $this->actingAs($user)
            ->get(route('calls.index', ['show_ineligible' => 1]))
            ->assertOk()
            ->assertSee('Companies only');
    }

    public function test_calls_are_listed_soonest_deadline_first(): void
    {
        $user = User::factory()->create();
        Call::factory()->for($user)->create(['title' => 'Later call', 'deadline' => today()->addDays(40)]);
        Call::factory()->for($user)->create(['title' => 'Sooner call', 'deadline' => today()->addDays(5)]);

        $this->actingAs($user)
            ->get(route('calls.index'))
            ->assertSeeInOrder(['Sooner call', 'Later call']);
    }

    public function test_a_user_only_sees_their_own_calls(): void
    {
        $user = User::factory()->create();
        Call::factory()->create(['title' => 'Someone else’s call']);

        $this->actingAs($user)
            ->get(route('calls.index'))
            ->assertDontSee('Someone else’s call');
    }

    public function test_a_call_can_be_added(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->post(route('calls.store'), $this->validCall())
            ->assertRedirect(route('calls.index'))
            ->assertSessionHasNoErrors();

        $call = $user->calls()->sole();
        $this->assertSame('Album support', $call->title);
        $this->assertSame(Eligibility::Yes, $call->individuals_eligible);
        $this->assertEquals([Project::Album, Project::Learning], $call->projects->all());
    }

    public function test_a_call_with_no_projects_ticked_is_saved_with_an_empty_list(): void
    {
        $user = User::factory()->create();
        $data = $this->validCall();
        unset($data['projects']);

        $this->actingAs($user)->post(route('calls.store'), $data)->assertSessionHasNoErrors();

        $this->assertCount(0, $user->calls()->sole()->projects);
    }

    /**
     * @return array<string, array{array<string, mixed>, string}>
     */
    public static function invalidCalls(): array
    {
        return [
            'missing deadline' => [['deadline' => null], 'deadline'],
            'deadline not a date' => [['deadline' => 'next friday'], 'deadline'],
            'missing link' => [['url' => null], 'url'],
            'link without a scheme' => [['url' => 'example.org/call'], 'url'],
            'link that is not web' => [['url' => 'javascript:alert(1)'], 'url'],
            'unknown region' => [['region' => 'mars'], 'region'],
            'unknown eligibility' => [['individuals_eligible' => 'maybe'], 'individuals_eligible'],
            'unknown project' => [['projects' => ['opera']], 'projects.0'],
            'negative amount' => [['max_amount_eur' => -5], 'max_amount_eur'],
        ];
    }

    /**
     * @param  array<string, mixed>  $overrides
     */
    #[DataProvider('invalidCalls')]
    public function test_invalid_calls_are_rejected(array $overrides, string $field): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->post(route('calls.store'), $this->validCall($overrides))
            ->assertSessionHasErrors($field);

        $this->assertDatabaseCount('calls', 0);
    }

    public function test_a_call_can_be_edited(): void
    {
        $user = User::factory()->create();
        $call = Call::factory()->for($user)->create();

        $this->actingAs($user)->get(route('calls.edit', $call))->assertOk();

        $this->actingAs($user)
            ->put(route('calls.update', $call), $this->validCall(['title' => 'Renamed call', 'individuals_eligible' => 'no']))
            ->assertRedirect(route('calls.index'));

        $call->refresh();
        $this->assertSame('Renamed call', $call->title);
        $this->assertSame(Eligibility::No, $call->individuals_eligible);
    }

    public function test_a_call_can_be_deleted(): void
    {
        $user = User::factory()->create();
        $call = Call::factory()->for($user)->create();

        $this->actingAs($user)->delete(route('calls.destroy', $call))->assertRedirect(route('calls.index'));

        $this->assertModelMissing($call);
    }

    public function test_a_user_cannot_touch_someone_elses_call(): void
    {
        $user = User::factory()->create();
        $call = Call::factory()->create();

        $this->actingAs($user)->get(route('calls.edit', $call))->assertForbidden();
        $this->actingAs($user)->put(route('calls.update', $call), $this->validCall())->assertForbidden();
        $this->actingAs($user)->delete(route('calls.destroy', $call))->assertForbidden();

        $this->assertModelExists($call);
    }
}
