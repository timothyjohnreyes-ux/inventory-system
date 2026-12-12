{{ config('app.name') }}
{{ $status === 'out_of_stock' ? 'OUT OF STOCK ALERT' : 'LOW STOCK ALERT' }}

Stock level needs attention.

Product: {{ $productName }}
SKU: {{ $sku }}
Current quantity: {{ number_format($quantity) }}
Reorder level: {{ number_format($reorderLevel) }}

Please review this item in the inventory system.

This is an automatic notification from {{ config('app.name') }}.
