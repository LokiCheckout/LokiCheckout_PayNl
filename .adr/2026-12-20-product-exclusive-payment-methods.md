# Honour PAY. product-exclusive payment methods

- Date: 2026-12-20
- Status: Accepted

## Context
PAY. lets a merchant mark payment methods (for example gift cards) as product-exclusive in `payment/paynl/product_exclusive`. Such a method may only be offered when the products in the cart allow it via the product attribute `paynl_product_allowed_payment_methods`. The Luma checkout of PAY. does this in JavaScript; the Loki Checkout ignored it, so exclusive methods were shown for every cart.

## Decision
- A new class `LokiCheckout\PayNl\Util\ProductExclusiveMethods` reads the exclusive method codes and the attribute values of the visible cart items (raw attribute lookup, no product loading).
- `PaymentMethodsRepositoryPlugin::isAllowed()` hides an exclusive method unless every cart product allows it. Empty carts and unreadable attributes hide it too, as in PAY..
- Nothing changes when no exclusive methods are configured, which includes PAY. versions without the setting.

## Consequences
- Backward compatibility: `PaymentMethodsRepositoryPlugin::__construct()` gets an extra `ProductExclusiveMethods` dependency.
- Behavior: merchants that already configured product-exclusive methods in PAY. will see those methods disappear from carts that do not allow them.
