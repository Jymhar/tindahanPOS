@props(['product'])

@if (! $product->is_active)
    <span class="badge badge-off"><x-icon name="ban" class="size-4" /> Turned off</span>
@elseif ($product->stock_status === 'out')
    <span class="badge badge-out"><x-icon name="circle-x" class="size-4" /> Out of stock</span>
@elseif ($product->stock_status === 'low')
    <span class="badge badge-low"><x-icon name="triangle-alert" class="size-4" /> Running low</span>
@else
    <span class="badge badge-ok"><x-icon name="check" class="size-4" /> In stock</span>
@endif
