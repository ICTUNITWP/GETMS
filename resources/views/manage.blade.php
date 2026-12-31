<!doctype html>
    <html>
        <head>
            <meta charset="utf-8">
            <title>{{ $title }} | GETMS</title>
            <style>body{font:16px Arial;margin:0;background:#F6F9FB;color:#1E293B}aside{position:fixed;width:230px;height:100%;background:#0F4C5C;color:white;padding:20px;box-sizing:border-box}aside a{display:block;color:white;padding:12px 0;text-decoration:none}main{margin-left:230px;padding:32px}section{background:white;padding:24px;margin-bottom:20px;border-radius:8px}input,select{padding:10px;border:1px solid #cbd5e1;border-radius:4px;width:95%}label{display:block;margin:10px 0}button{background:#087E8B;color:white;border:0;padding:10px 16px;border-radius:4px}table{width:100%;border-collapse:collapse}td,th{text-align:left;padding:10px;border-bottom:1px solid #ddd}</style>
        <link rel="stylesheet" href="{{ asset('css/getms-modern.css') }}">
        <meta name="viewport"
            content="width=device-width, initial-scale=1.0">
        </head>
        <body class="getms-shell">

            @include('partials.header', ['headerUser' => $u])

            @include('partials.sidebar', ['sidebarUser' => $u])

            <main>
                <h1>{{ $title }}</h1>
                @foreach($errors->all() as $error)
                <p>{{ $error }}</p>
                @endforeach
                <p>{{ session('message') }}</p>
                <section>
                    <h2>Create</h2>
                    <form method="POST">
                        @csrf @foreach($fields as $f)
                        <label>{{ ucfirst(str_replace('_',' ',$f)) }} @if($f==='registration_open')
                            <select name="{{ $f }}">
                                <option value="0">Closed</option>
                                <option value="1">Open</option>
                            </select>
                            @else
                            <input required name="{{ $f }}" type="{{ $f==='password'?'password':($f==='email'?'email':'text') }}" value="{{ $f==='password'?'':old($f) }}">@endif</label>
                            @endforeach
                            <button>Save</button>
                        </form>
                    </section>
                    <section>
                        <h2>Records</h2>
                        <table>

                            @foreach($rows as $row)

                                @if($loop->first)

                                    <tr>

                                        @foreach((array) $row as $f => $v)

                                            @continue(
                                                $key === 'coordinators' &&
                                                in_array($f, ['office_id', 'active'], true)
                                            )

                                            <th>
                                                {{ ucwords(str_replace('_', ' ', $f)) }}
                                            </th>

                                        @endforeach

                                        <th>Action</th>

                                    </tr>

                                @endif

                                <tr>

                                    @foreach((array) $row as $f => $v)

                                        @continue(
                                            $key === 'coordinators' &&
                                            in_array($f, ['office_id', 'active'], true)
                                        )

                                        <td>{{ $v ?? '—' }}</td>

                                    @endforeach

                                    <td>

                                        @if(isset($row->active))

                                            <form method="POST"
                                                action="/manage/{{ $key }}/{{ $row->id }}/toggle">

                                                @csrf

                                                <button type="submit">
                                                    {{ $row->active ? 'Deactivate' : 'Activate' }}
                                                </button>

                                            </form>

                                        @endif

                                    </td>

                                </tr>

                            @endforeach

                        </table>
                        {{ $rows->links() }}
                    </section>
                </main>
            </body>
            </html>