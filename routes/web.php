<?php

use Illuminate\Support\Facades\Route;
use Illuminate\Http\Request;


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


    /*
    |--------------------------------------------------------------------------
    | Office Coordinator Dashboard
    |--------------------------------------------------------------------------
    */

    if ($u->role === 'office_coordinator') {

        return redirect()->route('oc.dashboard');
    }


    /*
    |--------------------------------------------------------------------------
    | PTR Officer Financial Summary
    |--------------------------------------------------------------------------
    */

    $financialSummary = null;

    $financialYear = now('Asia/Colombo')->year;

    if (
        $u->role === 'ptr_officer' &&
        app()->environment('local')
    ) {

        $financialSummary =
            getmsDashboardCostSummary(
                $financialYear
            );
    }


    /*
    |--------------------------------------------------------------------------
    | Main Dashboard Response
    |--------------------------------------------------------------------------
    */

    return response()

        ->view('dashboard', [

            'user' => $u,

            'financialSummary' => $financialSummary,

            'financialYear' => $financialYear,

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