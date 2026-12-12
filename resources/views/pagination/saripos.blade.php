@if ($paginator->hasPages())
    <nav class="flex flex-wrap items-center justify-between gap-3 px-1 pt-5" aria-label="Pages">
        <button type="button" wire:click="previousPage" @disabled($paginator->onFirstPage()) class="btn btn-secondary">
            Previous
        </button>

        <span class="rounded-full bg-white px-4 py-1.5 text-lg font-semibold shadow-card">
            Page {{ $paginator->currentPage() }} of {{ $paginator->lastPage() }}
        </span>

        <button type="button" wire:click="nextPage" @disabled(! $paginator->hasMorePages()) class="btn btn-secondary">
            Next
        </button>
    </nav>
@endif
