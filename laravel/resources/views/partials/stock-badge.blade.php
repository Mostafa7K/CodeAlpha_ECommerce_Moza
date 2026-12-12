@if ($stock <= 0)
<span class="badge badge-destructive">Out of Stock</span>
@elseif ($stock <= 5)
<span class="badge badge-warning">Only {{ $stock }} {{ $suffix ?? 'left' }}</span>
@else
<span class="badge badge-success">In Stock</span>
@endif
