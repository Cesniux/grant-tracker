<?php

namespace Tests\Feature;

use App\Enums\ApplicationStatus;
use App\Mail\DeadlineReminder;
use App\Models\Application;
use App\Models\Call;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class DeadlineReminderTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->freezeTime();
        Mail::fake();
    }

    /**
     * @return array<string, array{int}>
     */
    public static function reminderDays(): array
    {
        return ['30 days' => [30], '14 days' => [14], '3 days' => [3]];
    }

    #[DataProvider('reminderDays')]
    public function test_a_call_with_a_deadline_on_a_reminder_day_queues_a_reminder(int $days): void
    {
        $user = User::factory()->create(['email' => 'me@example.com']);
        $call = Call::factory()->for($user)->create(['deadline' => today()->addDays($days)]);

        $this->artisan('reminders:send')->assertSuccessful();

        Mail::assertQueued(DeadlineReminder::class, function (DeadlineReminder $mail) use ($call, $days): bool {
            return $mail->call->is($call) && $mail->daysLeft === $days && $mail->hasTo('me@example.com');
        });
        Mail::assertQueuedCount(1);
        Mail::assertNothingSent();
    }

    /**
     * @return array<string, array{int}>
     */
    public static function otherDays(): array
    {
        return [
            'today' => [0],
            '2 days' => [2],
            '4 days' => [4],
            '13 days' => [13],
            '15 days' => [15],
            '29 days' => [29],
            '31 days' => [31],
            'yesterday' => [-1],
        ];
    }

    #[DataProvider('otherDays')]
    public function test_calls_on_other_days_do_not_queue_a_reminder(int $days): void
    {
        Call::factory()->create(['deadline' => today()->addDays($days)]);

        $this->artisan('reminders:send')->assertSuccessful();

        Mail::assertNothingQueued();
    }

    public function test_running_twice_on_the_same_day_queues_only_one_reminder(): void
    {
        Call::factory()->create(['deadline' => today()->addDays(14)]);

        $this->artisan('reminders:send');
        $this->artisan('reminders:send');

        Mail::assertQueuedCount(1);
    }

    public function test_a_moved_deadline_gets_its_reminder_again(): void
    {
        $call = Call::factory()->create(['deadline' => today()->addDays(14)]);
        $this->artisan('reminders:send');

        $this->travel(7)->days();
        $call->update(['deadline' => today()->addDays(14)]);
        $this->artisan('reminders:send');

        Mail::assertQueuedCount(2);
    }

    public function test_calls_closed_to_private_individuals_get_no_reminder(): void
    {
        Call::factory()->ineligible()->create(['deadline' => today()->addDays(3)]);

        $this->artisan('reminders:send');

        Mail::assertNothingQueued();
    }

    /**
     * @return array<string, array{ApplicationStatus, bool}>
     */
    public static function statuses(): array
    {
        return [
            'preparing' => [ApplicationStatus::Preparing, true],
            'not for me' => [ApplicationStatus::NotForMe, false],
            'submitted' => [ApplicationStatus::Submitted, false],
            'won' => [ApplicationStatus::Won, false],
            'not won' => [ApplicationStatus::NotWon, false],
        ];
    }

    #[DataProvider('statuses')]
    public function test_only_calls_i_can_still_apply_for_get_reminders(ApplicationStatus $status, bool $expectsReminder): void
    {
        Application::factory()
            ->for(Call::factory()->state(['deadline' => today()->addDays(3)]))
            ->status($status)
            ->create();

        $this->artisan('reminders:send');

        $expectsReminder ? Mail::assertQueuedCount(1) : Mail::assertNothingQueued();
    }

    public function test_the_reminder_email_says_what_is_due_and_links_to_the_call(): void
    {
        $call = Call::factory()->create([
            'title' => 'Debut album support',
            'funder' => 'Test Fund',
            'url' => 'https://example.org/debut',
            'deadline' => today()->addDays(3),
            'max_amount_eur' => 8000,
        ]);

        $mail = new DeadlineReminder($call, 3);

        $mail->assertHasSubject('3 days left: Debut album support');
        $mail->assertSeeInText('Test Fund');
        $mail->assertSeeInText($call->deadline->format('Y-m-d'));
        $mail->assertSeeInText('up to €8 000');
        $mail->assertSeeInText('not started');
        $mail->assertSeeInHtml(route('calls.show', $call));
        $mail->assertSeeInText('https://example.org/debut');
    }
}
