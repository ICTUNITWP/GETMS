<?php
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Http\Request;
Route::get('/login',fn()=>view('login'))->name('login');
Route::post('/login',function(Request $r){$v=$r->validate(['username'=>'required|string|max:100','password'=>'required|string|max:128']);$key='login:'.hash('sha256',strtolower($v['username']));abort_if(RateLimiter::tooManyAttempts($key,5),429);$u=DB::table('users')->where('username',$v['username'])->first();if(!$u||!$u->active||!Hash::check($v['password'],$u->password)){RateLimiter::hit($key,900);return back()->withErrors(['username'=>'Invalid credentials']);}RateLimiter::clear($key);$r->session()->regenerate();$r->session()->put('uid',$u->id);return redirect('/');});
Route::post('/logout',function(Request $r){$r->session()->invalidate();$r->session()->regenerateToken();return redirect('/login');});

Route::get('/', function (Request $r) {

    $u = DB::table('users')
        ->find($r->session()->get('uid'));

    if (!$u || !$u->active) {

        return redirect('/login');
    }


    if (
        $u->role === 'office_coordinator' &&

        !DB::table('offices')

            ->where('id', $u->office_id)

            ->where('active', true)

            ->exists()
    ) {

        abort(403);
    }


    /*
    |--------------------------------------------------------------------------
    | Office Coordinator Dashboard Redirection
    |--------------------------------------------------------------------------
    */

    if ($u->role === 'office_coordinator') {

        return redirect()->route('oc.dashboard');

    }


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


    return response()

        ->view('dashboard', [

            'user' => $u,

            'financialSummary' =>
                $financialSummary,

            'financialYear' =>
                $financialYear,

        ])

        ->header(
            'Cache-Control',
            'no-store'
        );

});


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