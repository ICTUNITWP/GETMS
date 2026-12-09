<?php

use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\DB;
use Illuminate\Http\Request;

/*
|--------------------------------------------------------------------------
| Office Coordinator Dashboard
|--------------------------------------------------------------------------
*/

Route::get(
    '/office-coordinator/dashboard',
    function (Request $request) {

        $user = getmsCandidateActor($request);

        $office = DB::table('offices')
            ->where('id', $user->office_id)
            ->where('active', true)
            ->select(
                'id',
                'code',
                'name',
                'address',
                'email'
            )
            ->first();

        abort_unless($office, 403);

        $currentYear = now('Asia/Colombo')->year;


        /*
        |--------------------------------------------------------------------------
        | Office Candidate Registration Summary
        |--------------------------------------------------------------------------
        */

        $registrationQuery = DB::table(
            'candidate_registrations as cr'
        )
            ->join(
                'training_years as ty',
                'ty.id',
                '=',
                'cr.training_year_id'
            )
            ->where('cr.office_id', $office->id)
            ->where('cr.status', 'registered')
            ->where('ty.year', $currentYear);


        $totalCandidates = (clone $registrationQuery)
            ->count('cr.id');


        $totalRequestedCourses = (clone $registrationQuery)
            ->join(
                'candidate_course_requests as ccr',
                'ccr.registration_id',
                '=',
                'cr.id'
            )
            ->count('ccr.id');


        /*
        |--------------------------------------------------------------------------
        | Open Training Years
        |--------------------------------------------------------------------------
        */

        $openYears = DB::table('training_years')
            ->where('registration_open', true)
            ->where('year', '>=', $currentYear)
            ->orderBy('year')
            ->pluck('year');


        /*
        |--------------------------------------------------------------------------
        | Available Courses
        |--------------------------------------------------------------------------
        */

        $availableCourses = DB::table(
            'course_offerings as co'
        )
            ->join(
                'courses as c',
                'c.id',
                '=',
                'co.course_id'
            )
            ->join(
                'training_years as ty',
                'ty.id',
                '=',
                'co.training_year_id'
            )
            ->where('c.active', true)
            ->where('ty.registration_open', true)
            ->where('ty.year', $currentYear)
            ->count('co.id');


        /*
        |--------------------------------------------------------------------------
        | Recent Candidate Registrations
        |--------------------------------------------------------------------------
        */

        $recentCandidates = (clone $registrationQuery)
            ->select(
                'cr.id',
                'cr.name',
                'cr.designation',
                'cr.department',
                'cr.created_at',
                'ty.year'
            )
            ->orderByDesc('cr.created_at')
            ->orderByDesc('cr.id')
            ->limit(10)
            ->get();


        return response()
            ->view(
                'candidates.dashboard',
                compact(
                    'user',
                    'office',
                    'currentYear',
                    'totalCandidates',
                    'totalRequestedCourses',
                    'openYears',
                    'availableCourses',
                    'recentCandidates'
                )
            )
            ->header(
                'Cache-Control',
                'private, no-store, max-age=0'
            )
            ->header(
                'Referrer-Policy',
                'no-referrer'
            );

    }

)->name('oc.dashboard');


/*
|--------------------------------------------------------------------------
| Office Coordinator My Profile
|--------------------------------------------------------------------------
*/

Route::get(
    '/office-coordinator/profile',
    function (Request $request) {

        /*
        |--------------------------------------------------------------------------
        | Verify Office Coordinator Authorization
        |--------------------------------------------------------------------------
        */

        $actor = getmsCandidateActor($request);

        /*
        |--------------------------------------------------------------------------
        | Retrieve Own Account and Office Information
        |--------------------------------------------------------------------------
        */

        $user = DB::table('users as u')

            ->join(
                'offices as o',
                'o.id',
                '=',
                'u.office_id'
            )

            ->where('u.id', $actor->id)

            ->where('u.role', 'office_coordinator')

            ->where('u.active', true)

            ->where('o.id', $actor->office_id)

            ->where('o.active', true)

            ->select(

                'u.id',
                'u.name',
                'u.username',
                'u.role',
                'u.active',
                'u.created_at',

                'o.id as office_id',
                'o.code as office_code',
                'o.name as office_name',
                'o.address as office_address',
                'o.email as office_email'

            )

            ->first();

        abort_unless($user, 403);

        /*
        |--------------------------------------------------------------------------
        | Display Read-Only Profile
        |--------------------------------------------------------------------------
        */

        return response()

            ->view(
                'candidates.profile',
                compact('user')
            )

            ->header(
                'Cache-Control',
                'private, no-store, max-age=0'
            )

            ->header(
                'Pragma',
                'no-cache'
            )

            ->header(
                'Referrer-Policy',
                'no-referrer'
            )

            ->header(
                'X-Content-Type-Options',
                'nosniff'
            );

    }

)->name('oc.profile');