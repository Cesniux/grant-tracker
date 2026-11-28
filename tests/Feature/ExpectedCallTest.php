<?php

namespace Tests\Feature;

use App\Models\ExpectedCall;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class ExpectedCallTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function validExpectedCall(array $overrides = []): array
    {
        return array_merge([
            'funder' => 'Yearly Fund',
            'title' => 'Spring music grants',
            'url' => '',
            'expected_month' => today()->addMonths(5)->format('Y-m'),
            'max_amount_eur' => 4000,
            'region' => 'nordic_baltic',
            'individuals_eligible' => 'unclear',
            'projects' => ['album'],
            'notes' => 'Opened in March last year.',
        ], $overrides);
    }

    public function test_expected_calls_are_listed_in_their_own_section_by_month(): void
    {
        $user = User::factory()->create();
        ExpectedCall::factory()->for($user)->create(['title' => 'Later expected', 'expected_month' => today()->addMonths(14)->startOfMonth()]);
        ExpectedCall::factory()->for($user)->create(['title' => 'Sooner expected', 'expected_month' => today()->addMonths(2)->startOfMonth()]);

        $this->actingAs($user)
            ->get(route('calls.index'))
            ->assertOk()
            ->assertSeeInOrder(['Expected, not announced yet', 'Sooner expected', 'Later expected']);
    }

    public function test_expected_calls_closed_to_private_individuals_are_hidden_by_default(): void
    {
        $user = User::factory()->create();
        ExpectedCall::factory()->for($user)->ineligible()->create(['title' => 'Companies only next year']);

        $this->actingAs($user)->get(route('calls.index'))->assertDontSee('Companies only next year');
        $this->actingAs($user)->get(route('calls.index', ['show_ineligible' => 1]))->assertSee('Companies only next year');
    }

    public function test_an_expected_month_that_has_passed_is_flagged(): void
    {
        $user = User::factory()->create();
        ExpectedCall::factory()->for($user)->create(['expected_month' => today()->subMonths(2)->startOfMonth()]);

        $this->actingAs($user)->get(route('calls.index'))->assertSee('should be out — check');
    }

    public function test_an_expected_call_can_be_added_without_a_link(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->post(route('expected-calls.store'), $this->validExpectedCall())
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('calls.index').'#expected');

        $expectedCall = $user->expectedCalls()->sole();
        $this->assertNull($expectedCall->url);
        $this->assertSame(today()->addMonths(5)->startOfMonth()->toDateString(), $expectedCall->expected_month->toDateString());
    }

    /**
     * @return array<string, array{array<string, mixed>, string}>
     */
    public static function invalidExpectedCalls(): array
    {
        return [
            'missing month' => [['expected_month' => null], 'expected_month'],
            'full date instead of month' => [['expected_month' => '2027-03-15'], 'expected_month'],
            'bad link' => [['url' => 'not a link'], 'url'],
            'missing funder' => [['funder' => ''], 'funder'],
        ];
    }

    /**
     * @param  array<string, mixed>  $overrides
     */
    #[DataProvider('invalidExpectedCalls')]
    public function test_invalid_expected_calls_are_rejected(array $overrides, string $field): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->post(route('expected-calls.store'), $this->validExpectedCall($overrides))
            ->assertSessionHasErrors($field);

        $this->assertDatabaseCount('expected_calls', 0);
    }

    public function test_an_expected_call_can_be_edited_and_deleted(): void
    {
        $user = User::factory()->create();
        $expectedCall = ExpectedCall::factory()->for($user)->create();

        $this->actingAs($user)->get(route('expected-calls.edit', $expectedCall))->assertOk();
        $this->actingAs($user)
            ->put(route('expected-calls.update', $expectedCall), $this->validExpectedCall(['title' => 'Renamed']))
            ->assertSessionHasNoErrors();
        $this->assertSame('Renamed', $expectedCall->refresh()->title);

        $this->actingAs($user)->delete(route('expected-calls.destroy', $expectedCall));
        $this->assertModelMissing($expectedCall);
    }

    public function test_the_add_call_form_is_filled_in_from_an_expected_call(): void
    {
        $user = User::factory()->create();
        $expectedCall = ExpectedCall::factory()->for($user)->create(['title' => 'Spring music grants', 'funder' => 'Yearly Fund']);

        $this->actingAs($user)
            ->get(route('calls.create', ['expected_call' => $expectedCall]))
            ->assertOk()
            ->assertSee('value="Spring music grants"', false)
            ->assertSee('value="Yearly Fund"', false)
            ->assertSee('name="expected_call_id" value="'.$expectedCall->id.'"', false);
    }

    public function test_saving_an_announced_call_moves_it_out_of_the_expected_list(): void
    {
        $user = User::factory()->create();
        $expectedCall = ExpectedCall::factory()->for($user)->create();

        $this->actingAs($user)->post(route('calls.store'), [
            'funder' => $expectedCall->funder,
            'title' => $expectedCall->title,
            'url' => 'https://example.org/now-open',
            'deadline' => today()->addDays(25)->toDateString(),
            'region' => 'lithuania',
            'individuals_eligible' => 'yes',
            'projects' => ['album'],
            'expected_call_id' => $expectedCall->id,
        ])->assertSessionHasNoErrors();

        $this->assertModelMissing($expectedCall);
        $this->assertSame($expectedCall->title, $user->calls()->sole()->title);
    }

    public function test_a_user_cannot_touch_someone_elses_expected_call(): void
    {
        $user = User::factory()->create();
        $expectedCall = ExpectedCall::factory()->create();

        $this->actingAs($user)->get(route('expected-calls.edit', $expectedCall))->assertForbidden();
        $this->actingAs($user)->put(route('expected-calls.update', $expectedCall), $this->validExpectedCall())->assertForbidden();
        $this->actingAs($user)->delete(route('expected-calls.destroy', $expectedCall))->assertForbidden();
        $this->actingAs($user)->get(route('calls.create', ['expected_call' => $expectedCall]))->assertForbidden();

        $this->actingAs($user)
            ->post(route('calls.store'), [
                'funder' => 'Any Fund',
                'title' => 'Any call',
                'url' => 'https://example.org/any',
                'deadline' => today()->addDays(10)->toDateString(),
                'region' => 'eu',
                'individuals_eligible' => 'yes',
                'projects' => [],
                'expected_call_id' => $expectedCall->id,
            ])
            ->assertSessionHasErrors('expected_call_id');

        $this->assertModelExists($expectedCall);
    }
}
