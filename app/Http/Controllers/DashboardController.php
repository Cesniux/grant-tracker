<?php

namespace App\Http\Controllers;

use App\Enums\ApplicationStatus;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * The start page: what needs attention now.
 */
class DashboardController extends Controller
{
    /**
     * How many days ahead counts as "deadline soon".
     */
    public const SOON_DAYS = 14;

    public function __invoke(Request $request): View
    {
        $user = $request->user();

        $openCalls = $user->calls()
            ->openForApplying()
            ->with('application')
            ->orderBy('deadline')
            ->get();

        $soonCutoff = today()->addDays(self::SOON_DAYS);
        [$dueSoon, $dueLater] = $openCalls->partition(fn ($call): bool => $call->deadline->lte($soonCutoff));

        $inProgress = $user->calls()
            ->whereHas('application', fn ($query) => $query->whereIn('status', ApplicationStatus::inProgress()))
            ->with('application')
            ->orderBy('deadline')
            ->get();

        $expectedSoon = $user->expectedCalls()
            ->excludingIneligible()
            ->whereDate('expected_month', '<=', today()->addMonths(3))
            ->orderBy('expected_month')
            ->get();

        return view('dashboard', [
            'openCalls' => $openCalls,
            'dueSoon' => $dueSoon,
            'dueLater' => $dueLater,
            'inProgress' => $inProgress,
            'expectedSoon' => $expectedSoon,
            'soonDays' => self::SOON_DAYS,
        ]);
    }
}
