<?php

namespace Database\Seeders;

use App\Enums\ApplicationStatus;
use App\Enums\Eligibility;
use App\Enums\Project;
use App\Enums\Region;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Arr;

/**
 * Seeds a demo user with made-up calls. Real calls are never seeded.
 */
class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $demo = User::query()->updateOrCreate(
            ['email' => 'demo@example.com'],
            ['name' => 'Demo User', 'password' => config('app.demo_password')],
        );

        $demo->calls()->delete();

        foreach ($this->madeUpCalls() as $call) {
            $application = Arr::pull($call, 'application');
            $created = $demo->calls()->create($call);

            if ($application !== null) {
                $created->application()->create($application);
            }
        }

        $demo->expectedCalls()->delete();

        foreach ($this->madeUpExpectedCalls() as $expectedCall) {
            $demo->expectedCalls()->create($expectedCall);
        }
    }

    /**
     * Invented funders and calls, for the public demo only.
     *
     * @return list<array<string, mixed>>
     */
    private function madeUpCalls(): array
    {
        return [
            [
                'funder' => 'Northern Lights Music Fund',
                'title' => 'Debut album recording support',
                'url' => 'https://example.org/northern-lights/album',
                'deadline' => today()->addDays(3)->toDateString(),
                'max_amount_eur' => 8000,
                'region' => Region::NordicBaltic,
                'individuals_eligible' => Eligibility::Yes,
                'projects' => [Project::Album],
                'application' => ['status' => ApplicationStatus::Preparing, 'budget_eur' => 7400, 'notes' => 'Need two quotes from studios.'],
            ],
            [
                'funder' => 'Vilnius Arts Council (demo)',
                'title' => 'Short music video grants',
                'url' => 'https://example.org/vac/music-video',
                'deadline' => today()->addDays(12)->toDateString(),
                'max_amount_eur' => 3000,
                'region' => Region::Lithuania,
                'individuals_eligible' => Eligibility::Unclear,
                'projects' => [Project::MusicVideos],
                'notes' => 'Ask whether a person without artist status can apply.',
            ],
            [
                'funder' => 'European Story Foundation',
                'title' => 'Literary translation and audiobook call',
                'url' => 'https://example.org/esf/audiobook',
                'deadline' => today()->addDays(30)->toDateString(),
                'max_amount_eur' => 15000,
                'region' => Region::Eu,
                'individuals_eligible' => Eligibility::Yes,
                'projects' => [Project::Book, Project::Audiobook],
                'application' => ['status' => ApplicationStatus::Submitted, 'budget_eur' => 12000, 'notes' => 'Submitted early. Results expected in spring.'],
            ],
            [
                'funder' => 'Baltic Mobility Programme',
                'title' => 'Residency and seminar travel',
                'url' => 'https://example.org/bmp/mobility',
                'deadline' => today()->addDays(45)->toDateString(),
                'max_amount_eur' => 1500,
                'region' => Region::NordicBaltic,
                'individuals_eligible' => Eligibility::Yes,
                'projects' => [Project::Learning],
            ],
            [
                'funder' => 'Creative Companies Fund',
                'title' => 'Production grants for registered studios',
                'url' => 'https://example.org/ccf/studios',
                'deadline' => today()->addDays(20)->toDateString(),
                'max_amount_eur' => 50000,
                'region' => Region::Eu,
                'individuals_eligible' => Eligibility::No,
                'projects' => [Project::Album, Project::MusicVideos],
                'application' => ['status' => ApplicationStatus::NotForMe, 'budget_eur' => null, 'notes' => 'Registered companies only.'],
            ],
            [
                'funder' => 'Baltic Mobility Programme',
                'title' => 'Summer seminar travel (last round)',
                'url' => 'https://example.org/bmp/summer',
                'deadline' => today()->subMonths(4)->toDateString(),
                'max_amount_eur' => 900,
                'region' => Region::NordicBaltic,
                'individuals_eligible' => Eligibility::Yes,
                'projects' => [Project::Learning],
                'application' => ['status' => ApplicationStatus::Won, 'budget_eur' => 850, 'notes' => null],
            ],
        ];
    }

    /**
     * Invented calls that are expected to open later, for the public demo only.
     *
     * @return list<array<string, mixed>>
     */
    private function madeUpExpectedCalls(): array
    {
        return [
            [
                'funder' => 'Northern Lights Music Fund',
                'title' => 'Touring and promotion support (yearly)',
                'url' => 'https://example.org/northern-lights/touring',
                'expected_month' => today()->addMonths(3)->startOfMonth()->toDateString(),
                'max_amount_eur' => 5000,
                'region' => Region::NordicBaltic,
                'individuals_eligible' => Eligibility::Yes,
                'projects' => [Project::Album],
                'notes' => 'Opened in early spring the last two years.',
            ],
            [
                'funder' => 'European Story Foundation',
                'title' => 'Audiobook production round',
                'url' => null,
                'expected_month' => today()->addMonths(11)->startOfMonth()->toDateString(),
                'max_amount_eur' => null,
                'region' => Region::Eu,
                'individuals_eligible' => Eligibility::Unclear,
                'projects' => [Project::Audiobook],
                'notes' => 'Mentioned in their newsletter as "coming next year".',
            ],
        ];
    }
}
