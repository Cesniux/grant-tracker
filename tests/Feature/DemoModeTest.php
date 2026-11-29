<?php

namespace Tests\Feature;

use App\Models\Application;
use App\Models\Call;
use App\Models\User;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class DemoModeTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_login_page_shows_the_demo_login_only_in_demo_mode(): void
    {
        config(['app.demo_mode' => false]);
        $this->get(route('login'))->assertDontSee('demo@example.com');

        config(['app.demo_mode' => true, 'app.demo_password' => 'try-me-123']);
        $this->get(route('login'))->assertSee('demo@example.com')->assertSee('try-me-123');
    }

    public function test_file_uploads_are_refused_in_demo_mode(): void
    {
        config(['app.demo_mode' => true]);
        Storage::fake('local');
        $user = User::factory()->create();
        $application = Application::factory()->for(Call::factory()->for($user))->create();

        $this->actingAs($user)
            ->post(route('calls.application.files.store', $application->call), [
                'file' => UploadedFile::fake()->create('budget.pdf', 10),
            ])
            ->assertSessionHasErrors('file');

        $this->assertDatabaseCount('application_files', 0);
        $this->assertSame([], Storage::disk('local')->allFiles());
    }

    public function test_the_reset_restores_the_made_up_data(): void
    {
        config(['app.demo_mode' => true]);
        $this->artisan('demo:reset')->assertSuccessful();
        $demo = User::query()->where('email', 'demo@example.com')->sole();
        $demo->calls()->first()->update(['title' => 'Changed by a visitor']);
        $demo->calls()->create(Call::factory()->make()->getAttributes());
        $originalCount = $demo->calls()->count() - 1;

        $this->artisan('demo:reset')->assertSuccessful();

        $this->assertSame($originalCount, $demo->calls()->count());
        $this->assertFalse($demo->calls()->where('title', 'Changed by a visitor')->exists());
    }

    public function test_the_reset_refuses_to_run_outside_demo_mode(): void
    {
        config(['app.demo_mode' => false]);
        $user = User::factory()->create();
        Call::factory()->for($user)->create();

        $this->artisan('demo:reset')->assertFailed();

        $this->assertDatabaseCount('calls', 1);
        $this->assertDatabaseMissing('users', ['email' => 'demo@example.com']);
    }

    public function test_reminders_run_only_outside_demo_mode_and_the_reset_only_inside(): void
    {
        $dueCommands = function (): array {
            $schedule = $this->app->make(Schedule::class);

            return collect($schedule->events())
                ->filter(fn ($event) => $event->filtersPass($this->app))
                ->map(fn ($event) => $event->command)
                ->map(fn (string $command) => trim(substr($command, strrpos($command, "'") + 1)))
                ->values()
                ->all();
        };

        config(['app.demo_mode' => false]);
        $this->assertSame(['reminders:send'], $dueCommands());

        config(['app.demo_mode' => true]);
        $this->assertSame(['demo:reset'], $dueCommands());
    }
}
