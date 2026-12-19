@php
    $status = $customReq->status;
    $step1Done = true;
    $step2Done = in_array($status, [
        \App\Enums\CustomRequestStatus::Ditinjau,
        \App\Enums\CustomRequestStatus::PenawaranDikirim,
        \App\Enums\CustomRequestStatus::Disetujui,
    ], true);
    $step3Done = in_array($status, [
        \App\Enums\CustomRequestStatus::PenawaranDikirim,
        \App\Enums\CustomRequestStatus::Disetujui,
    ], true);
@endphp

<div class="grid grid-cols-3 items-start gap-2 pt-2">
    <div class="relative flex flex-col items-center text-center">
        <div class="relative z-10 inline-flex size-8 items-center justify-center rounded-full bg-burgundy text-white">
            <x-icon name="check" :size="16" />
        </div>
        <span class="mt-1.5 text-xs font-bold text-ink">Dikirim</span>
    </div>

    <div class="relative flex flex-col items-center text-center">
        <div aria-hidden="true" @class([
            'absolute -left-1/2 right-1/2 top-4 h-0.5',
            'bg-burgundy' => $step2Done,
            'bg-line' => ! $step2Done,
        ])></div>
        <div @class([
            'relative z-10 inline-flex size-8 items-center justify-center rounded-full border',
            'border-burgundy bg-burgundy text-white' => $step2Done,
            'border-line bg-canvas text-muted' => ! $step2Done,
        ])>
            <x-icon :name="$step2Done ? 'check' : 'schedule'" :size="16" />
        </div>
        <span @class(['mt-1.5 text-xs font-bold', 'text-ink' => $step2Done, 'text-muted' => ! $step2Done])>
            Ditinjau Admin
        </span>
    </div>

    <div class="relative flex flex-col items-center text-center">
        <div aria-hidden="true" @class([
            'absolute -left-1/2 right-1/2 top-4 h-0.5',
            'bg-burgundy' => $step3Done,
            'bg-line' => ! $step3Done,
        ])></div>
        <div @class([
            'relative z-10 inline-flex size-8 items-center justify-center rounded-full border',
            'border-burgundy bg-burgundy text-white' => $step3Done,
            'border-line bg-canvas text-muted' => ! $step3Done,
        ])>
            <x-icon :name="$status === \App\Enums\CustomRequestStatus::Disetujui ? 'check' : 'payments'" :size="16" />
        </div>
        <span @class(['mt-1.5 text-xs font-bold', 'text-ink' => $step3Done, 'text-muted' => ! $step3Done])>
            Penawaran Harga
        </span>
    </div>
</div>
