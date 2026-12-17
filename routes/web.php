<?php

use Illuminate\Support\Facades\Route;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use App\Support\TrainingOverview;

/*
|--------------------------------------------------------------------------
| Authentication and Security
|--------------------------------------------------------------------------
*/

require __DIR__.'/security.php';


/*
|--------------------------------------------------------------------------
| Main Dashboard
|--------------------------------------------------------------------------
*/

Route::get('/', function (Request $r) {

    $u = getmsActor($r);

    if ($u->role === 'office_coordinator') {

        return redirect()->route('oc.dashboard');
    }

    $trainingSummary = null;

    $trainingYear = now('Asia/Colombo')->year;

    $trainingYearId = null;

    if (
        $u->role === 'ptr_officer' &&
        app()->environment('local')
    ) {

        $trainingYearId = DB::table('training_years')
            ->where('year', $trainingYear)
            ->value('id');

        $trainingSummary = TrainingOverview::summary(
            $trainingYearId
        );
    }

    return response()
        ->view('dashboard', [
            'user' => $u,
            'trainingSummary' => $trainingSummary,
            'trainingYear' => $trainingYear,
            'trainingYearId' => $trainingYearId,
        ])
        ->header('Cache-Control', 'no-store');

});


/*
|--------------------------------------------------------------------------
| GETMS Modules
|--------------------------------------------------------------------------
*/

require __DIR__.'/management.php';

require __DIR__.'/candidates.php';

require __DIR__.'/scheduling.php';

require __DIR__.'/applications.php';

require __DIR__.'/enrollment.php';

require __DIR__.'/attendance.php';

require __DIR__.'/costs.php';

require __DIR__.'/reports.php';

require __DIR__.'/office-coordinator.php';

require __DIR__.'/oc-reports.php';

require __DIR__.'/training.php';