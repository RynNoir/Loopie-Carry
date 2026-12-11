<?php

namespace App\Livewire\Admin;

use App\Livewire\Admin\Concerns\Sortable;
use App\Models\GalleryItem;
use App\Models\Product;
use App\Services\ImageUploader;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Livewire\WithFileUploads;

#[Layout('layouts::admin', ['title' => 'Galeri'])]
class GalleryIndex extends Component
{
    use Sortable, WithFileUploads;

    #[Locked]
    public ?int $editingId = null;

    public string $title = '';

    public string $productId = '';

    public $photo = null;

    public function updatedPhoto(): void
    {
        $this->checkPhoto();
    }

    public function edit(int $id): void
    {
        $item = GalleryItem::findOrFail($id);
        $this->editingId = $item->id;
        $this->title = $item->title;
        $this->productId = (string) $item->product_id;
        $this->photo = null;
        $this->resetValidation();
    }

    public function cancel(): void
    {
        $this->reset('editingId', 'title', 'productId', 'photo');
        $this->resetValidation();
    }

    public function save(ImageUploader $uploader): void
    {
        $this->title = trim($this->title);
        $this->validate([
            'title' => ['required', 'string', 'max:100'],
            'productId' => ['nullable', 'exists:products,id'],
        ], [], ['title' => 'judul', 'productId' => 'produk']);

        $item = $this->editingId
            ? GalleryItem::findOrFail($this->editingId)
            : new GalleryItem(['sort' => (int) GalleryItem::max('sort') + 1]);
        $oldPath = null;

        if ($this->photo || ! $item->exists) {
            $this->checkPhoto();
            $oldPath = $item->path;
            $item->path = $uploader->store($this->photo, 'gallery');
        }

        $item->fill(['title' => $this->title, 'product_id' => $this->productId ?: null])->save();
        $uploader->delete($oldPath);

        $this->cancel();
        $this->dispatch('toast', message: 'Foto galeri disimpan.');
    }

    public function delete(int $id, ImageUploader $uploader): void
    {
        $item = GalleryItem::findOrFail($id);
        $item->delete();
        $uploader->delete($item->path);

        if ($this->editingId === $id) {
            $this->cancel();
        }

        $this->dispatch('toast', message: 'Foto galeri dihapus.');
    }

    public function move(int $id, int $step): void
    {
        $this->moveModel(GalleryItem::class, $id, $step);
    }

    public function render()
    {
        return view('admin.gallery.index', [
            'items' => GalleryItem::with('product')->orderBy('sort')->orderBy('id')->get(),
            'products' => Product::orderBy('name')->get(['id', 'name']),
        ]);
    }

    private function checkPhoto(): void
    {
        try {
            $this->validate(['photo' => ImageUploader::RULES], ImageUploader::MESSAGES);
        } catch (ValidationException $e) {
            $this->photo = null; // file yang ditolak tidak boleh ikut ditampilkan

            throw $e;
        }
    }
}
