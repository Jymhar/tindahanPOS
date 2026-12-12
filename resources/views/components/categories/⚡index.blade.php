<?php

use App\Models\Category;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Computed;
use Livewire\Component;

new class extends Component
{
    public bool $showForm = false;

    public ?int $editingId = null;

    public string $name = '';

    public string $description = '';

    #[Computed]
    public function categories()
    {
        return Category::withCount('products')->orderBy('name')->get();
    }

    protected function rules(): array
    {
        return [
            'name' => [
                'required',
                'string',
                'max:100',
                Rule::unique('categories', 'name')->ignore($this->editingId),
            ],
            'description' => ['nullable', 'string', 'max:500'],
        ];
    }

    protected function messages(): array
    {
        return [
            'name.required' => 'Please type a category name.',
            'name.unique' => 'You already have a category with this name.',
        ];
    }

    protected function authorizeOwner(): void
    {
        abort_unless(auth()->user()?->isOwner(), 403);
    }

    public function create(): void
    {
        $this->authorizeOwner();
        $this->closeForm();
        $this->showForm = true;
    }

    public function edit(int $id): void
    {
        $this->authorizeOwner();

        $category = Category::findOrFail($id);

        $this->resetValidation();
        $this->editingId = $category->id;
        $this->name = $category->name;
        $this->description = $category->description ?? '';
        $this->showForm = true;
    }

    public function save(): void
    {
        $this->authorizeOwner();

        $this->name = trim($this->name);
        $this->description = trim($this->description);

        $this->validate();

        $data = [
            'name' => $this->name,
            'description' => $this->description !== '' ? $this->description : null,
        ];

        if ($this->editingId) {
            Category::findOrFail($this->editingId)->update($data);
            $message = "Category \"{$this->name}\" was updated.";
        } else {
            Category::create($data);
            $message = "Category \"{$this->name}\" was added.";
        }

        $this->closeForm();
        session()->flash('status', $message);
    }

    public function delete(int $id): void
    {
        $this->authorizeOwner();

        $category = Category::findOrFail($id);
        $name = $category->name;

        // Products stay in the store; they just become "No category".
        $category->delete();

        session()->flash('status', "Category \"{$name}\" was removed.");
    }

    public function closeForm(): void
    {
        $this->reset(['showForm', 'editingId', 'name', 'description']);
        $this->resetValidation();
    }
};
?>

<div>
    <x-page-header title="Categories" subtitle="Groups that keep your products organized.">
        <x-slot:actions>
            <button type="button" wire:click="create" class="btn btn-primary">
                <x-icon name="plus" class="size-6" /> Add Category
            </button>
        </x-slot:actions>
    </x-page-header>

    <x-flash />

    <div class="card overflow-hidden">
        <table class="data-table">
            <thead>
                <tr>
                    <th>Category</th>
                    <th>Products</th>
                    <th class="text-right"><span class="sr-only">What to do</span></th>
                </tr>
            </thead>
            <tbody>
                @forelse ($this->categories as $category)
                    <tr wire:key="category-{{ $category->id }}">
                        <td data-label="Category">
                            <div class="flex items-center gap-3">
                                <span class="grid size-11 shrink-0 place-items-center rounded-xl bg-forest-100 text-forest-800">
                                    <x-icon name="tags" class="size-6" />
                                </span>
                                <div class="min-w-0">
                                    <div class="text-lg font-semibold leading-tight">{{ $category->name }}</div>
                                    @if ($category->description)
                                        <div class="text-base text-ink/65">{{ $category->description }}</div>
                                    @endif
                                </div>
                            </div>
                        </td>
                        <td data-label="Products">
                            <span class="badge badge-ok tabular-nums">{{ $category->products_count }}</span>
                        </td>
                        <td>
                            <div class="cell-actions">
                                <button type="button" wire:click="edit({{ $category->id }})" class="btn btn-secondary btn-sm">
                                    <x-icon name="pencil" /> Edit
                                </button>
                                <button type="button" wire:click="delete({{ $category->id }})"
                                    wire:confirm="Remove the category {{ $category->name }}? Its {{ $category->products_count }} product(s) will stay in your store but will have no category."
                                    class="btn btn-danger btn-sm">
                                    <x-icon name="trash-2" /> Remove
                                </button>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="3" class="py-12 text-center">
                            <span class="mx-auto grid size-14 place-items-center rounded-xl bg-gold-100 text-gold-700"><x-icon name="tags" class="size-7" /></span>
                            <p class="mt-3 font-display text-xl font-bold text-forest-900">No categories yet</p>
                            <p class="text-lg text-ink/70">Press "Add Category" to create your first one.</p>
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    {{-- Add / edit window --}}
    @if ($showForm)
        <div wire:key="category-form" class="fixed inset-0 z-50 flex items-start justify-center overflow-y-auto bg-forest-950/70 p-3 backdrop-blur-[2px] sm:p-8"
            @keydown.escape.window="$wire.closeForm()">
            <form wire:submit="save" x-data x-init="$nextTick(() => $refs.name.focus())" role="dialog" aria-modal="true"
                aria-labelledby="category-form-title"
                class="w-full max-w-lg overflow-hidden rounded-2xl bg-white shadow-pop sm:mt-10">

                <div class="flex items-center justify-between gap-4 bg-forest-800 px-6 py-4 text-cream-50">
                    <h2 id="category-form-title" class="font-display text-2xl font-bold">
                        {{ $editingId ? 'Edit Category' : 'Add Category' }}
                    </h2>
                    <button type="button" wire:click="closeForm" class="btn btn-secondary btn-sm" aria-label="Close this window">
                        <x-icon name="x" /> Close
                    </button>
                </div>

                <div class="space-y-5 p-6">
                    <x-field label="Category name" for="name" :error="$errors->first('name')">
                        <input id="name" x-ref="name" type="text" wire:model="name" maxlength="100" class="input"
                            placeholder="Example: Beverages">
                    </x-field>

                    <x-field label="Notes (optional)" for="description" :error="$errors->first('description')">
                        <input id="description" type="text" wire:model="description" maxlength="500" class="input">
                    </x-field>
                </div>

                <div class="flex flex-wrap justify-end gap-3 border-t border-mist-200 bg-mist-50 px-6 py-4">
                    <button type="button" wire:click="closeForm" class="btn btn-secondary">Cancel</button>
                    <button type="submit" class="btn btn-primary">
                        <x-icon name="check" class="size-6" /> Save Category
                    </button>
                </div>
            </form>
        </div>
    @endif
</div>
