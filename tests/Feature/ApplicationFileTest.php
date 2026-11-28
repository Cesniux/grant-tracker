<?php

namespace Tests\Feature;

use App\Models\Application;
use App\Models\ApplicationFile;
use App\Models\Call;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ApplicationFileTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');
    }

    public function test_a_file_can_be_attached_downloaded_and_removed(): void
    {
        $user = User::factory()->create();
        $application = Application::factory()->for(Call::factory()->for($user))->create();

        $this->actingAs($user)
            ->post(route('calls.application.files.store', $application->call), [
                'file' => UploadedFile::fake()->create('budget.pdf', 120, 'application/pdf'),
            ])
            ->assertRedirect(route('calls.show', $application->call))
            ->assertSessionHasNoErrors();

        $file = $application->files()->sole();
        $this->assertSame('budget.pdf', $file->original_name);
        Storage::disk('local')->assertExists($file->path);

        $this->actingAs($user)
            ->get(route('application-files.show', $file))
            ->assertOk()
            ->assertDownload('budget.pdf');

        $this->actingAs($user)->delete(route('application-files.destroy', $file));

        $this->assertModelMissing($file);
        Storage::disk('local')->assertMissing($file->path);
    }

    public function test_files_cannot_be_attached_before_the_application_is_saved(): void
    {
        $user = User::factory()->create();
        $call = Call::factory()->for($user)->create();

        $this->actingAs($user)
            ->post(route('calls.application.files.store', $call), ['file' => UploadedFile::fake()->create('budget.pdf', 10)])
            ->assertSessionHasErrors('file');

        $this->assertDatabaseCount('application_files', 0);
    }

    public function test_unsupported_or_oversized_files_are_rejected(): void
    {
        $user = User::factory()->create();
        $application = Application::factory()->for(Call::factory()->for($user))->create();

        $this->actingAs($user)
            ->post(route('calls.application.files.store', $application->call), ['file' => UploadedFile::fake()->create('script.php', 1)])
            ->assertSessionHasErrors('file');

        $this->actingAs($user)
            ->post(route('calls.application.files.store', $application->call), ['file' => UploadedFile::fake()->create('huge.pdf', 21 * 1024)])
            ->assertSessionHasErrors('file');

        $this->assertDatabaseCount('application_files', 0);
    }

    public function test_deleting_a_call_removes_its_stored_files(): void
    {
        $user = User::factory()->create();
        $application = Application::factory()->for(Call::factory()->for($user))->create();
        $this->actingAs($user)->post(route('calls.application.files.store', $application->call), [
            'file' => UploadedFile::fake()->create('draft.docx', 30),
        ]);
        $path = $application->files()->sole()->path;

        $this->actingAs($user)->delete(route('calls.destroy', $application->call));

        Storage::disk('local')->assertMissing($path);
        $this->assertDatabaseCount('application_files', 0);
    }

    public function test_a_user_cannot_reach_someone_elses_files(): void
    {
        $user = User::factory()->create();
        $file = ApplicationFile::factory()->create();

        $this->actingAs($user)->get(route('application-files.show', $file))->assertForbidden();
        $this->actingAs($user)->delete(route('application-files.destroy', $file))->assertForbidden();
        $this->actingAs($user)
            ->post(route('calls.application.files.store', $file->application->call), ['file' => UploadedFile::fake()->create('x.pdf', 1)])
            ->assertForbidden();

        $this->assertModelExists($file);
    }
}
