<!doctype html><html><head><meta charset="utf-8"><title>GETMS</title><style>body{font:16px Arial;background:#f6f9fb;color:#1e293b}main{max-width:360px;margin:10vh auto;background:white;padding:32px;border-radius:12px}input,button{box-sizing:border-box;width:100%;padding:12px;margin:8px 0}button{background:#087e8b;color:white;border:0}</style>
<link rel="stylesheet" href="{{ asset('css/getms-modern.css') }}">
<meta name="viewport"
      content="width=device-width, initial-scale=1.0">
</head><body><main><h1>GETMS</h1><p>MDTU • Development preview</p><form method="post">@csrf<label>Username<input name="username" required></label><label>Password<input type="password" name="password" required></label>@foreach($errors->all() as $error)<p>{{ $error }}</p>@endforeach<button>Sign in</button></form></main></body></html>
