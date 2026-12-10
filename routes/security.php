<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Security Event Logging
|--------------------------------------------------------------------------
*/

function getmsSecurityEvent(
    Request $request,
    ?int $userId,
    string $event
): void {

    DB::table('security_events')->insert([

        'user_id' => $userId,

        'event' => $event,

        'ip_address' => $request->ip(),

        'occurred_at' => now(),

    ]);
}


/*
|--------------------------------------------------------------------------
| Account Access Validation
|--------------------------------------------------------------------------
*/

function getmsAccountCanLogin($user): bool
{
    if (!$user || !$user->active) {
        return false;
    }

    if (!in_array($user->role, [

        'system_admin',

        'ptr_officer',

        'office_coordinator',

    ], true)) {

        return false;
    }

    if ($user->role === 'office_coordinator') {

        return DB::table('offices')

            ->where('id', $user->office_id)

            ->where('active', true)

            ->exists();
    }

    return true;
}


/*
|--------------------------------------------------------------------------
| Session Timeout
|--------------------------------------------------------------------------
*/

function getmsSessionTimeout(string $role): int
{
    return match ($role) {

        'system_admin' => 15 * 60,

        'ptr_officer' => 15 * 60,

        'office_coordinator' => 30 * 60,

        default => 0,

    };
}


/*
|--------------------------------------------------------------------------
| Browser Session Token
|--------------------------------------------------------------------------
*/

function getmsBrowserTokenHash(Request $request): ?string
{
    $token = $request->session()
        ->get('getms_session_token');

    if (
        !is_string($token) ||
        !preg_match('/\A[a-f0-9]{64}\z/', $token)
    ) {

        return null;
    }

    return hash('sha256', $token);
}


/*
|--------------------------------------------------------------------------
| Clear Browser Session
|--------------------------------------------------------------------------
*/

function getmsClearBrowserSession(Request $request): void
{
    $request->session()->invalidate();

    $request->session()->regenerateToken();
}


/*
|--------------------------------------------------------------------------
| Revoke Current Browser Session
|--------------------------------------------------------------------------
*/

function getmsRevokeBrowserSession(Request $request): void
{
    $userId = $request->session()->get('uid');

    $tokenHash = getmsBrowserTokenHash($request);

    if (!$userId || !$tokenHash) {
        return;
    }

    DB::transaction(function () use (
        $request,
        $userId,
        $tokenHash
    ) {

        $affected = DB::table('users')

            ->where('id', $userId)

            ->where('session_token_hash', $tokenHash)

            ->update([

                'session_token_hash' => null,

                'session_last_activity' => null,

            ]);

        if ($affected > 0) {

            getmsSecurityEvent(
                $request,
                (int) $userId,
                'logout'
            );
        }

    }, 3);
}


/*
|--------------------------------------------------------------------------
| Central Session Validation
|--------------------------------------------------------------------------
*/

function getmsSessionActor(Request $request)
{
    // Development-only access.
    abort_unless(app()->environment('local'), 403);

    $userId = $request->session()->get('uid');

    $tokenHash = getmsBrowserTokenHash($request);

    if (!$userId || !$tokenHash) {

        if ($userId || $request->session()->has(
            'getms_session_token'
        )) {

            getmsClearBrowserSession($request);
        }

        return null;
    }

    $user = DB::transaction(function () use (
        $request,
        $userId,
        $tokenHash
    ) {

        $user = DB::table('users')

            ->where('id', $userId)

            ->lockForUpdate()

            ->first();

        if (!$user) {
            return null;
        }

        /*
        |--------------------------------------------------------------
        | Prevent Concurrent Login Sessions
        |--------------------------------------------------------------
        */

        if (
            !is_string($user->session_token_hash) ||

            !hash_equals(
                $user->session_token_hash,
                $tokenHash
            )
        ) {

            return null;
        }


        /*
        |--------------------------------------------------------------
        | Account and Office Status
        |--------------------------------------------------------------
        */

        if (!getmsAccountCanLogin($user)) {

            DB::table('users')

                ->where('id', $userId)

                ->update([

                    'session_token_hash' => null,

                    'session_last_activity' => null,

                ]);

            getmsSecurityEvent(
                $request,
                (int) $userId,
                'session_revoked'
            );

            return null;
        }


        /*
        |--------------------------------------------------------------
        | Inactivity Timeout
        |--------------------------------------------------------------
        */

        $currentTime = time();

        $lastActivity = $user->session_last_activity;

        $timeout = getmsSessionTimeout($user->role);

        if (
            $lastActivity === null ||

            $timeout <= 0 ||

            ($currentTime - (int) $lastActivity) >= $timeout
        ) {

            DB::table('users')

                ->where('id', $userId)

                ->update([

                    'session_token_hash' => null,

                    'session_last_activity' => null,

                ]);

            getmsSecurityEvent(
                $request,
                (int) $userId,
                'session_expired'
            );

            return null;
        }


        /*
        |--------------------------------------------------------------
        | Update Session Activity
        |--------------------------------------------------------------
        */

        DB::table('users')

            ->where('id', $userId)

            ->update([

                'session_last_activity' => $currentTime,

            ]);



        /*
        |--------------------------------------------------------------------------
        | Retrieve Office Information for Header
        |--------------------------------------------------------------------------
        */

        $user->office_name = null;

        if ($user->role === 'office_coordinator') {

            $user->office_name = DB::table('offices')
                ->where('id', $user->office_id)
                ->where('active', true)
                ->value('name');

        }


        /*
        |--------------------------------------------------------------
        | Remove Sensitive Account Fields
        |--------------------------------------------------------------
        */

        unset(

            $user->password,

            $user->session_token_hash,

            $user->session_last_activity,

            $user->failed_login_attempts,

            $user->login_locked_until

        );

        return $user;

    }, 3);

    if (!$user) {

        getmsClearBrowserSession($request);
    }

    return $user;
}


/*
|--------------------------------------------------------------------------
| Login Page
|--------------------------------------------------------------------------
*/

Route::get('/login', function () {

    abort_unless(app()->environment('local'), 403);

    return response()

        ->view('login')

        ->header('Cache-Control', 'no-store');

})->name('login');


/*
|--------------------------------------------------------------------------
| Login Processing
|--------------------------------------------------------------------------
*/

Route::post('/login', function (Request $request) {

    abort_unless(app()->environment('local'), 403);

    $validated = $request->validate([

        'username' => 'required|string|max:100',

        'password' => 'required|string|max:128',

    ]);

    $token = bin2hex(random_bytes(32));

    $tokenHash = hash('sha256', $token);

    $userId = DB::transaction(function () use (

        $request,

        $validated,

        $tokenHash

    ) {

        $user = DB::table('users')

            ->where('username', $validated['username'])

            ->lockForUpdate()

            ->first();

        $currentTime = time();


        /*
        |--------------------------------------------------------------
        | Unknown Account
        |--------------------------------------------------------------
        */

        if (!$user) {

            // Reduce the timing difference for unknown accounts.
            Hash::make('getms-dummy-verification');

            getmsSecurityEvent(
                $request,
                null,
                'login_failed'
            );

            return null;
        }


        /*
        |--------------------------------------------------------------
        | Temporary Account Lockout
        |--------------------------------------------------------------
        */

        if (
            $user->login_locked_until !== null &&

            (int) $user->login_locked_until > $currentTime
        ) {

            getmsSecurityEvent(
                $request,
                (int) $user->id,
                'login_blocked_locked'
            );

            return null;
        }

        $attempts = (int) $user->failed_login_attempts;

        if (
            $user->login_locked_until !== null &&

            (int) $user->login_locked_until <= $currentTime
        ) {

            $attempts = 0;
        }


        /*
        |--------------------------------------------------------------
        | Password Verification
        |--------------------------------------------------------------
        */

        if (!Hash::check(
            $validated['password'],
            $user->password
        )) {

            $attempts = min($attempts + 1, 5);

            $lockedUntil = null;

            if ($attempts >= 5) {

                $lockedUntil = $currentTime + (15 * 60);
            }

            DB::table('users')

                ->where('id', $user->id)

                ->update([

                    'failed_login_attempts' => $attempts,

                    'login_locked_until' => $lockedUntil,

                ]);

            getmsSecurityEvent(
                $request,
                (int) $user->id,
                'login_failed'
            );

            if ($lockedUntil !== null) {

                getmsSecurityEvent(
                    $request,
                    (int) $user->id,
                    'account_locked'
                );
            }

            return null;
        }


        /*
        |--------------------------------------------------------------
        | Account Availability
        |--------------------------------------------------------------
        */

        if (!getmsAccountCanLogin($user)) {

            getmsSecurityEvent(
                $request,
                (int) $user->id,
                'login_blocked_inactive'
            );

            return null;
        }


        /*
        |--------------------------------------------------------------
        | Invalidate Previous Login Session
        |--------------------------------------------------------------
        */

        if ($user->session_token_hash !== null) {

            getmsSecurityEvent(
                $request,
                (int) $user->id,
                'session_replaced'
            );
        }


        /*
        |--------------------------------------------------------------
        | Establish New Login Session
        |--------------------------------------------------------------
        */

        DB::table('users')

            ->where('id', $user->id)

            ->update([

                'session_token_hash' => $tokenHash,

                'session_last_activity' => $currentTime,

                'failed_login_attempts' => 0,

                'login_locked_until' => null,

            ]);

        getmsSecurityEvent(
            $request,
            (int) $user->id,
            'login_success'
        );

        return (int) $user->id;

    }, 3);


    /*
    |--------------------------------------------------------------------------
    | Login Failure
    |--------------------------------------------------------------------------
    */

    if ($userId === null) {

        return redirect()

            ->route('login')

            ->withErrors([

                'username' =>
                    'Invalid credentials or account temporarily unavailable.',

            ]);
    }


    /*
    |--------------------------------------------------------------------------
    | Regenerate Browser Session
    |--------------------------------------------------------------------------
    */

    getmsRevokeBrowserSession($request);

    getmsClearBrowserSession($request);

    $request->session()->put([

        'uid' => $userId,

        'getms_session_token' => $token,

    ]);

    return redirect('/');

})->middleware('throttle:30,1')
  ->name('login.submit');


/*
|--------------------------------------------------------------------------
| Logout
|--------------------------------------------------------------------------
*/

Route::post('/logout', function (Request $request) {

    abort_unless(app()->environment('local'), 403);

    getmsRevokeBrowserSession($request);

    getmsClearBrowserSession($request);

    return redirect()->route('login');

})->name('logout');
