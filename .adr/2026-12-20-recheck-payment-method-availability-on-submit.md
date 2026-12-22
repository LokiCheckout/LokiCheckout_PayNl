# Re-check PAY. payment method availability when the Loki Checkout places the order

- Date: 2026-12-20
- Status: Accepted

## Context
The availability rules for PAY. payment methods (customer group, disallowed shipping methods, company, product-exclusive methods, client IP and user agent, and the Instore pickup-only setting) were only applied when the list of payment methods was built. A method saved on the quote was not checked again when the order was placed, so a later change to the shipping method, billing company or cart could leave a method selected that is no longer available.

A check on the generic `sales_model_service_quote_submit_before` event was rejected: that event also fires when PAY. creates an iDEAL Fast Checkout order from its webhook, after the shopper has paid. Those orders never went through the payment method list, so the rules must not be applied to them.

## Decision
- A new final-step task `LokiCheckout\PayNl\Step\FinalStep\Task\PaymentMethodAvailabilityTask` checks the selected `paynl_*` method with `PaymentMethodsRepositoryPlugin::isAllowed()` before the Loki Checkout places the order.
- When the method is not allowed, the task adds an error message and redirects the shopper back to the checkout, as the core `AgreementsTask` does.
- The task is merged into the `LokiCheckout\Core\Step\FinalStep\TaskListing` `tasks` argument in `etc/frontend/di.xml`, next to the core tasks.

## Consequences
- Backward compatibility: no public API changes.
- Dependencies: `loki-checkout/magento2-core` is now required as `^2.8`. Core declares its own final-step tasks in its frontend `etc/di.xml` from 2.8.0; on older versions the frontend `tasks` argument of this module would replace them and skip the reCAPTCHA and terms checks.
- Configuration, DB schema, DI, events, API: new item `paynlPaymentMethodAvailability` in the frontend `TaskListing`.
- Behavior: placing an order in the Loki Checkout with a PAY. method that is no longer available shows an error and returns the shopper to the checkout. Orders created by the PAY. webhook (iDEAL Fast Checkout), the REST API or GraphQL are not affected.
