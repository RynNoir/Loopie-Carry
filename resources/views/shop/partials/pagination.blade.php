{{-- Pagination Livewire untuk halaman toko --}}
<div>
    @if ($paginator->hasPages())
        <nav aria-label="Navigasi halaman katalog" class="flex items-center justify-between gap-3">
            <x-button variant="secondary" size="sm" class="max-sm:px-3" icon="chevron_left"
                wire:click="previousPage('{{ $paginator->getPageName() }}')" :disabled="$paginator->onFirstPage()">
                Sebelumnya
            </x-button>

            <p class="whitespace-nowrap text-sm font-medium text-muted">
                Halaman {{ $paginator->currentPage() }} dari {{ $paginator->lastPage() }}
            </p>

            <x-button variant="secondary" size="sm" class="max-sm:px-3"
                wire:click="nextPage('{{ $paginator->getPageName() }}')" :disabled="! $paginator->hasMorePages()">
                Berikutnya
                <x-icon name="chevron_right" :size="20" />
            </x-button>
        </nav>
    @endif
</div>
