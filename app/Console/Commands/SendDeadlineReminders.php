<?php

namespace App\Console\Commands;

use App\Mail\DeadlineReminder;
use App\Models\Call;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;

/**
 * Runs once a day. Queues an email for every call whose deadline is exactly 30, 14 or 3 days away,
 * as long as I can still apply (not closed to individuals, not "not for me", not already submitted).
 */
#[Signature('reminders:send')]
#[Description('Queue reminder emails for calls with a deadline 30, 14 or 3 days from today')]
class SendDeadlineReminders extends Command
{
    /**
     * @var list<int>
     */
    public const REMINDER_DAYS = [30, 14, 3];

    public function handle(): int
    {
        $today = today();
        $queued = 0;

        Call::query()
            ->openForApplying()
            ->where(function (Builder $query) use ($today): void {
                foreach (self::REMINDER_DAYS as $days) {
                    $query->orWhereDate('deadline', $today->copy()->addDays($days));
                }
            })
            ->with(['user', 'application'])
            ->lazyById()
            ->each(function (Call $call) use ($today, &$queued): void {
                $daysLeft = (int) $today->diffInDays($call->deadline);

                $isFirstTime = DB::table('deadline_reminders')->insertOrIgnore([
                    'call_id' => $call->id,
                    'deadline' => $call->deadline->toDateString(),
                    'days_before' => $daysLeft,
                    'queued_at' => now(),
                ]) === 1;

                if (! $isFirstTime) {
                    return;
                }

                Mail::to($call->user)->queue(new DeadlineReminder($call, $daysLeft));
                $queued++;
            });

        $this->info("Queued {$queued} reminder(s).");

        return self::SUCCESS;
    }
}
