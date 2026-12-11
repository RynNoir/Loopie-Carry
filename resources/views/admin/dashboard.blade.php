{{-- Halaman sementara; diganti di F14. --}}
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Admin · {{ config('app.name') }}</title>
</head>
<body>
    <h1>Panel Admin Loopie Carry</h1>
    <p>Halo, {{ auth()->user()->name }}.</p>
    <form method="POST" action="{{ route('logout') }}">@csrf <button type="submit">Keluar</button></form>
</body>
</html>
