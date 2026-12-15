@props(['productId'])

<div
    x-data
    x-init="$nextTick(() => { $wire.mountAction('updateStock', {}, { table: true, recordKey: @js((string) $productId) }); })"
></div>
