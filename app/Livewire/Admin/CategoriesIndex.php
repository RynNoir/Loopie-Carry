<?php

namespace App\Livewire\Admin;

use App\Livewire\Admin\Concerns\Sortable;
use App\Models\Category;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Component;

#[Layout('layouts::admin', ['title' => 'Kategori'])]
class CategoriesIndex extends Component
{
    use Sortable;

    #[Locked]
    public ?int $editingId = null;

    public string $name = '';

    public string $icon = '';

    public function edit(int $id): void
    {
        $category = Category::findOrFail($id);
        $this->editingId = $category->id;
        $this->name = $category->name;
        $this->icon = (string) $category->icon;
        $this->resetValidation();
    }

    public function cancel(): void
    {
        $this->reset('editingId', 'name', 'icon');
        $this->resetValidation();
    }

    public function save(): void
    {
        $this->name = trim($this->name);
        $data = $this->validate([
            'name' => ['required', 'string', 'max:60', Rule::unique('categories', 'name')->ignore($this->editingId)],
            'icon' => ['required', Rule::in($this->icons())],
        ], ['name.unique' => 'Nama kategori sudah dipakai.', 'icon.required' => 'Pilih satu ikon.'], ['name' => 'nama kategori', 'icon' => 'ikon']);

        if ($this->editingId) {
            // Slug sengaja tetap agar tautan lama tidak rusak.
            Category::findOrFail($this->editingId)->update($data);
        } else {
            Category::create($data + [
                'slug' => $this->uniqueSlug($this->name),
                'sort' => (int) Category::max('sort') + 1,
            ]);
        }

        $this->cancel();
        $this->dispatch('toast', message: 'Kategori disimpan.');
    }

    public function delete(int $id): void
    {
        $category = Category::findOrFail($id);

        if ($category->products()->exists() || $category->customRequests()->exists()) {
            $this->dispatch('toast', message: 'Kategori masih dipakai, jadi belum bisa dihapus.', type: 'error');

            return;
        }

        $category->delete();

        if ($this->editingId === $id) {
            $this->cancel();
        }

        $this->dispatch('toast', message: 'Kategori dihapus.');
    }

    public function move(int $id, int $step): void
    {
        $this->moveModel(Category::class, $id, $step);
    }

    public function render()
    {
        return view('admin.categories.index', [
            'categories' => Category::withCount('products')->orderBy('sort')->orderBy('id')->get(),
            'icons' => $this->icons(),
        ]);
    }

    /** Ikon kategori di resources/svg/icons. */
    private function icons(): array
    {
        return array_map(fn ($file) => basename($file, '.svg'), glob(resource_path('svg/icons/kategori-*.svg')));
    }

    private function uniqueSlug(string $name): string
    {
        $base = Str::slug(str_replace('&', '', $name)) ?: 'kategori';
        $slug = $base;

        for ($i = 2; Category::where('slug', $slug)->exists(); $i++) {
            $slug = "{$base}-{$i}";
        }

        return $slug;
    }
}
