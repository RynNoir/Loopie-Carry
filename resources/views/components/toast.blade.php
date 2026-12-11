{{--
    Sudah terpasang di layout. Cara memakai:
    Livewire  : $this->dispatch('toast', message: 'Yay, masuk keranjang!');   (type: 'error' untuk gagal)
    Controller: return back()->with('toast', 'Tersimpan.');
--}}
<div x-data="{ show: false, message: '', type: 'success', timer: null,
        open(detail) { this.message = detail.message; this.type = detail.type ?? 'success'; this.show = true; clearTimeout(this.timer); this.timer = setTimeout(() => this.show = false, 3000) } }"
    @if (session('toast')) x-init="open({ message: @js(session('toast')) })" @endif
    x-on:toast.window="open($event.detail)" role="status" aria-live="polite"
    class="pointer-events-none fixed inset-x-4 top-4 z-70 flex justify-center">
    <p x-cloak x-show="show" x-transition.duration.200ms x-text="message"
        :class="type === 'error' ? 'bg-danger-bg text-danger-fg' : 'bg-ready-bg text-ready-fg'"
        class="rounded-full px-6 py-3 text-sm font-bold shadow-float"></p>
</div>
