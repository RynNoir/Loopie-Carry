<?php

namespace App\Livewire\Admin\Concerns;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

/** Mengatur urutan data yang punya kolom "sort". */
trait Sortable
{
    /** @param  class-string<Model>  $model */
    private function moveModel(string $model, int $id, int $step): void
    {
        $ids = $model::orderBy('sort')->orderBy('id')->pluck('id')->all();
        $from = array_search($id, $ids, true);
        $to = $from + ($step < 0 ? -1 : 1);

        if ($from === false || ! isset($ids[$to])) {
            return;
        }

        [$ids[$from], $ids[$to]] = [$ids[$to], $ids[$from]];

        DB::transaction(function () use ($model, $ids) {
            foreach ($ids as $i => $rowId) {
                $model::whereKey($rowId)->update(['sort' => $i + 1]);
            }
        });
    }
}
