@if (session('status'))
    <div role="status"
        class="mb-5 flex items-center gap-3 rounded-xl border border-forest-200 border-l-8 border-l-forest-600 bg-forest-50 px-4 py-3 text-lg font-semibold text-forest-900">
        <x-icon name="circle-check" class="size-6 text-forest-600" />
        <span>{{ session('status') }}</span>
    </div>
@endif
