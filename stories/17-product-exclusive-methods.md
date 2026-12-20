---
status: complete
---

# Product-exclusive PAY. methods

As a store owner, I want PAY. methods that I marked as product-exclusive (for example gift cards) to be offered only for products that allow them, so that the Loki Checkout follows the PAY. product settings.

## Acceptance criteria
- The PAY. setting `payment/paynl/product_exclusive` lists the exclusive method codes (comma separated). Other methods are not affected.
- An exclusive method is only shown when every visible cart item has that method in its product attribute `paynl_product_allowed_payment_methods`.
- An exclusive method is hidden when a product has no value for the attribute, when the cart is empty, or when the attribute cannot be read.
- Nothing changes when no exclusive methods are configured (also with PAY. versions that lack the setting).
- The integration tests `ProductExclusiveMethodsTest` and `PaymentMethodsRepositoryPluginTest` cover this.
