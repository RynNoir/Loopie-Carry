@php
    $tabs = [
        ['label' => 'Profil', 'route' => 'account', 'icon' => 'person'],
        ['label' => 'Buku Alamat', 'route' => 'account.addresses', 'icon' => 'location_on'],
        ['label' => 'Pesanan Saya', 'route' => 'account.orders', 'icon' => 'receipt_long'],
        ['label' => 'Request Custom', 'route' => 'account.custom-requests', 'icon' => 'loopie:pesan-custom'],
    ];
@endphp

<div class="space-y-4">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <p class="overline-text">Akun Pelanggan</p>
            <h1 class="heading h1 mt-1">Halo, {{ auth()->user()->name }}!</h1>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            @if (auth()->user()->isAdmin())
                <x-button variant="secondary" size="sm" :href="route('admin.dashboard')">
                    Buka Panel Admin
                </x-button>
            @endif

            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <x-button type="submit" variant="soft" size="sm" icon="logout">
                    Keluar
                </x-button>
            </form>
        </div>
    </div>

    <nav aria-label="Menu akun pelanggan" class="flex gap-2 overflow-x-auto pb-1">
        @foreach ($tabs as $tab)
            @php
                $isActive = request()->routeIs($tab['route'], $tab['route'].'.*');
            @endphp
            <a href="{{ route($tab['route']) }}"
                @if ($isActive) aria-current="page" @endif
                @class([
                    'chip whitespace-nowrap',
                    'chip-active' => $isActive,
                    'hover:border-burgundy' => ! $isActive,
                ])>
                <x-icon :name="$tab['icon']" :size="18" :fill="$isActive" />
                <span>{{ $tab['label'] }}</span>
            </a>
        @endforeach
    </nav>
</div>
