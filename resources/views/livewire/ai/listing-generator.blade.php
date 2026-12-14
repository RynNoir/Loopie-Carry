<div
    class="rounded-card border border-line bg-mist p-5 lg:p-6"
    x-data="{
        trigger() {
            const parent = $wire.$parent;
            if (! parent) {
                $wire.generate('', 'preorder', []);
                return;
            }

            $wire.generate(
                String(parent.category_id ?? ''),
                String(parent.type ?? 'preorder'),
                Array.isArray(parent.options) ? parent.options : []
            );
        },
        applyResult(detail) {
            const parent = $wire.$parent;
            if (! parent) {
                return;
            }

            parent.name = detail.name ?? '';
            parent.description = detail.description ?? '';
            parent.care_info = detail.care_info ?? '';
            parent.caption_medsos = detail.caption_medsos ?? '';

            $dispatch('toast', {
                message: 'Hasil AI diisikan ke form. Periksa dan edit sebelum disimpan.',
                type: 'success',
            });
        }
    }"
    x-on:ai-listing-generated="applyResult($event.detail)"
    @if ($isGenerating) wire:poll.1500ms="checkStatus" @endif
>
    <div class="flex items-center gap-2.5">
        <x-icon name="auto_awesome" class="text-burgundy" />
        <h2 class="heading h3">Buat dengan AI</h2>
    </div>

    <p class="mt-2 text-sm text-muted">
        @if ($photoCount > 0)
            Memakai {{ $photoCount }} foto pertama bersama kategori, tipe, dan opsi untuk mengisi Nama produk, Deskripsi, Info perawatan, dan Caption.
        @else
            Unggah minimal 1 foto produk, lalu klik tombol di bawah untuk membuat draf listing otomatis.
        @endif
    </p>

    <div class="mt-4">
        <x-button
            variant="primary"
            icon="auto_awesome"
            class="w-full"
            x-on:click="trigger()"
            wire:loading.attr="disabled"
            wire:target="generate"
            :disabled="$isGenerating"
        >
            @if ($isGenerating)
                Sedang membuat…
            @else
                <span wire:loading.remove wire:target="generate">Generate Deskripsi</span>
                <span wire:loading wire:target="generate">Sedang membuat…</span>
            @endif
        </x-button>
    </div>

    @if ($isGenerating)
        <div role="status" class="mt-3 flex items-center gap-2 rounded-input border border-line bg-surface px-4 py-3 text-sm font-bold text-burgundy">
            <x-icon name="autorenew" :size="18" class="animate-spin" />
            <span>Sedang membuat… Mohon tunggu sebentar.</span>
        </div>
    @endif

    @if ($errorMessage)
        <div role="alert" class="mt-3 flex items-start gap-2 rounded-input bg-danger-bg px-4 py-3 text-sm font-bold text-danger-fg">
            <x-icon name="warning" :size="18" class="mt-0.5 shrink-0" />
            <span>{{ $errorMessage }}</span>
        </div>
    @endif

    @if ($statusMessage)
        <div role="status" class="mt-3 flex items-start gap-2 rounded-input bg-ready-bg px-4 py-3 text-sm font-bold text-ready-fg">
            <x-icon name="check_circle" :size="18" class="mt-0.5 shrink-0" />
            <span>{{ $statusMessage }}</span>
        </div>
    @endif

    <p class="mt-3 text-[13px] text-muted">
        Periksa dan edit hasil AI sebelum disimpan.
    </p>
</div>
