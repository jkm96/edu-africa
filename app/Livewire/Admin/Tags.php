<?php

namespace App\Livewire\Admin;

use App\Livewire\Concerns\ConfirmsActions;
use App\Models\Tag;
use App\Services\Tag\TagServiceInterface;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Locked;

class Tags extends AdminComponent
{
    use ConfirmsActions;

    protected string $ability = 'write';

    #[Locked]
    public ?int $editing = null;

    public string $name = '';

    public string $slug = '';

    public function edit(int $id): void
    {
        $tag = Tag::findOrFail($id);
        $this->editing = $tag->id;
        $this->name = $tag->name;
        $this->slug = $tag->slug;
        $this->resetErrorBag();
    }

    public function cancel(): void
    {
        $this->reset('editing', 'name', 'slug');
        $this->resetErrorBag();
    }

    public function save(TagServiceInterface $tags): void
    {
        $this->slug = $this->slug ?: Str::slug($this->name);
        $data = $this->validate([
            'name' => ['required', 'string', 'max:100'],
            'slug' => ['required', 'string', 'max:100', 'regex:/^[a-z0-9]+(-[a-z0-9]+)*$/', Rule::unique('tags', 'slug')->ignore($this->editing)],
        ]);

        if ($this->toastResponse($this->editing === null ? $tags->store($data) : $tags->update($data, Tag::findOrFail($this->editing)))) {
            $this->cancel();
        }
    }

    public function delete(int $id, TagServiceInterface $tags): void
    {
        $this->authorize('delete');
        $this->toastResponse($tags->destroy(Tag::findOrFail($id)));
        $this->cancel();
    }

    /**
     * @return array<string, array{title: string, message: string}>
     */
    protected function confirmations(): array
    {
        return [
            'delete' => ['title' => __('Delete tag'), 'message' => __('Delete this tag from every institution?')],
        ];
    }

    public function render()
    {
        return view('livewire.admin.tags', ['tags' => Tag::withCount('institutions')->orderBy('name')->get()])->title(__('Tags'));
    }
}
