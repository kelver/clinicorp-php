# Products

Use `products()` for the observed Clinicorp product-order write.

## Method

| SDK method | Upstream operation | Input | Return |
|---|---|---|---|
| `products()->createOrder($data)` | `POST /products/orders` | `CreateProductOrderData` | `mixed` |

```php
use Kelver\Clinicorp\DTO\Product\CreateProductOrderData;
use Kelver\Clinicorp\DTO\Product\ProductOrderItem;

$item = new ProductOrderItem(
    code: 'SKU-1',
    name: 'Produto Sintético',
    quantity: 2,
    unitPrice: 10.50,
    unitOfMeasurement: 'UN',
);

$result = $clinicorp->products()->createOrder(
    new CreateProductOrderData(
        clinic: $clinicId,
        orderCode: 'ORDER-SYNTHETIC-1',
        orderDate: '2026-08-12',
        products: [$item],
    )
);
```

`CreateProductOrderData` requires clinic, order code, order date and at least one typed `ProductOrderItem`. Item code, name and unit of measurement are required.

Confirmed Clinicorp entity IDs represented as canonical decimal strings are normalized to native integers when safe. Order/SKU codes and leading-zero identifiers are **not** blanket-cast.

The response remains `mixed` pending controlled live evidence. Do not invent fulfillment status, stock, unit, currency or supplier semantics beyond what Clinicorp documents/returns.

This is a write and is not automatically retried. An ambiguous retry could create duplicate order effects.

See [`../api-reference.md`](../api-reference.md), [`../api-coverage.md`](../api-coverage.md) and [`../upstream-observations.md`](../upstream-observations.md).
