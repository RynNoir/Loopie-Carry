{{-- Layout sementara halaman login/register; dirapikan di 0.5. --}}
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title') · {{ config('app.name') }}</title>
    <link rel="icon" href="{{ asset('brand/favicon.svg') }}" type="image/svg+xml">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen flex items-center justify-center p-4">
    <main class="w-full max-w-sm">
        <a href="{{ route('home') }}"><img src="{{ asset('brand/loopie-logo-stacked.svg') }}" alt="Loopie Carry" class="h-24 mx-auto mb-6"></a>
        <h1 class="text-2xl font-bold mb-4">@yield('title')</h1>

        @if (session('status'))
            <p role="status" class="mb-4">{{ session('status') }}</p>
        @endif

        @if ($errors->any())
            <ul role="alert" class="mb-4 text-red-700">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        @endif

        @yield('content')
    </main>
</body>
</html>
