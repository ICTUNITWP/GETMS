<?php
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Http\Request;
function getmsActor(Request $r)
{
    $u = getmsSessionActor($r);

    if (!$u) {

        throw new \Illuminate\Http\Exceptions\HttpResponseException(

            redirect()

                ->route('login')

                ->withErrors([

                    'login' => 'Your session is invalid or has expired. Please sign in again.',

                ])
        );
    }

    return $u;
}


function getmsModules($u) {
 $all=[
 'ptr'=>['users','PTR Officer Management',['name','username','password']],
 'coordinators'=>['users','Office Coordinator Management',['name','username','password','office_id']],
 'offices'=>['offices','Office Management',['code','name','address','email']],
 'courses'=>['courses','Course Management',['code','name']],
 'resources'=>['resource_persons','Resource Person Management',['name','designation','organization']],
 'years'=>['training_years','Training Years',['year','registration_open']],
 ];
 return array_intersect_key($all,array_flip(match($u->role){'system_admin'=>['ptr'],'ptr_officer'=>['coordinators','offices','courses','resources','years'],default=>[]}));
}
function getmsQuery($key,$table){$q=DB::table($table);if($key==='ptr')$q->where('role','ptr_officer');if($key==='coordinators')$q->where('role','office_coordinator');return $q;}
Route::get('/manage/{key}', function (Request $r, $key) {

    $u = getmsActor($r);

    $modules = getmsModules($u);

    abort_unless(isset($modules[$key]), 403);

    [$table, $title, $fields] = $modules[$key];

    $q = getmsQuery($key, $table);

    if ($key === 'coordinators') {

        $rows = $q
            ->leftJoin('offices', 'users.office_id', '=', 'offices.id')
            ->select([
                'users.id',
                'users.name',
                'users.username',
                'offices.name as office_name',
                'users.active'
            ])
            ->orderByDesc('users.id')
            ->paginate(25);

    } else {

        $rows = $q
            ->select(
                $table === 'users'
                    ? ['id', 'name', 'username', 'office_id', 'active']
                    : ['*']
            )
            ->orderByDesc('id')
            ->paginate(25);

    }

    return view('manage', compact(
        'u',
        'modules',
        'key',
        'title',
        'fields',
        'rows'
    ));

});
Route::post('/manage/{key}',function(Request $r,$key){$u=getmsActor($r);$modules=getmsModules($u);abort_unless(isset($modules[$key]),403);[$table,$title,$fields]=$modules[$key];$rules=[];foreach($fields as $f)$rules[$f]=match($f){'password'=>app()->environment('local')
    ? 'required|string|min:4|max:128'
    : 'required|string|min:15|max:128','email'=>'required|email|max:255','office_id'=>'required|integer|exists:offices,id','year'=>'required|integer|min:2000|max:2100|unique:training_years,year','registration_open'=>'required|boolean','username'=>'required|alpha_dash|max:100|unique:users,username','code'=>'required|string|max:100|unique:'.$table.',code',default=>'required|string|max:255'};$v=$r->validate($rules);DB::transaction(function()use($v,$u,$key,$table){if($table==='users'){if($key==='coordinators')abort_unless(DB::table('offices')->where('id',$v['office_id'])->where('active',true)->lockForUpdate()->first(),422);$v['role']=$key==='ptr'?'ptr_officer':'office_coordinator';$v['password']=Hash::make($v['password']);}$id=DB::table($table)->insertGetId($v+['created_at'=>now(),'updated_at'=>now()]);DB::table('management_audits')->insert(['actor_id'=>$u->id,'action'=>'create','entity'=>$key,'entity_id'=>$id,'created_at'=>now(),'updated_at'=>now()]);});return back()->with('message','Created successfully');});
Route::post('/manage/{key}/{id}/toggle', function (
    Request $r,
    $key,
    $id
) {

    $u = getmsActor($r);

    $modules = getmsModules($u);

    abort_unless(

        isset($modules[$key]) &&
        $key !== 'years',

        403
    );

    [$table] = $modules[$key];


    DB::transaction(function () use (
        $u,
        $key,
        $id,
        $table
    ) {

        $row = getmsQuery($key, $table)

            ->where('id', $id)

            ->lockForUpdate()

            ->first();

        abort_unless($row, 404);


        /*
        |--------------------------------------------------------------
        | Office Coordinator Reactivation Validation
        |--------------------------------------------------------------
        */

        if (
            $key === 'coordinators' &&
            !$row->active
        ) {

            abort_unless(

                DB::table('offices')

                    ->where('id', $row->office_id)

                    ->where('active', true)

                    ->exists(),

                422,

                'The assigned office is inactive.'
            );
        }


        /*
        |--------------------------------------------------------------
        | Change Record Status
        |--------------------------------------------------------------
        */

        $newStatus = !$row->active;

        $updates = [

            'active' => $newStatus,

            'updated_at' => now(),

        ];


        /*
        |--------------------------------------------------------------
        | Revoke User Login Sessions
        |--------------------------------------------------------------
        */

        if ($table === 'users') {

            $updates['session_token_hash'] = null;

            $updates['session_last_activity'] = null;
        }


        getmsQuery($key, $table)

            ->where('id', $id)

            ->update($updates);


        /*
        |--------------------------------------------------------------
        | Office Deactivation
        |--------------------------------------------------------------
        */

        if (
            $key === 'offices' &&
            !$newStatus
        ) {

            DB::table('users')

                ->where('office_id', $id)

                ->where('role', 'office_coordinator')

                ->update([

                    'active' => false,

                    'session_token_hash' => null,

                    'session_last_activity' => null,

                    'updated_at' => now(),

                ]);
        }


        /*
        |--------------------------------------------------------------
        | Management Audit Log
        |--------------------------------------------------------------
        */

        DB::table('management_audits')->insert([

            'actor_id' => $u->id,

            'action' => 'toggle',

            'entity' => $key,

            'entity_id' => $id,

            'created_at' => now(),

            'updated_at' => now(),

        ]);

    }, 3);


    return back()->with(

        'message',

        'Status updated successfully.'

    );

})->whereNumber('id');

