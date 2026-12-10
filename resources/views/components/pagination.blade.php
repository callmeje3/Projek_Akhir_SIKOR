@props(['paginator'])

@if ($paginator->hasPages())
    <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <p class="text-sm text-slate-500">
            Menampilkan {{ $paginator->firstItem() }}–{{ $paginator->lastItem() }} dari {{ $paginator->total() }} data
        </p>

        <div>{{ $paginator->onEachSide(1)->links() }}</div>
    </div>
@else
    <p class="text-sm text-slate-500">Menampilkan {{ $paginator->total() }} data</p>
@endif
