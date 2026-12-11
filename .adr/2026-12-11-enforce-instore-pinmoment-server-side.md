# Enforce the PAY. Instore pin moment on the server

- Date: 2026-12-11
- Status: Accepted

## Context
For the PAY. Instore method, a customer can choose to "pay at the pickup location" when `payment/paynl_payment_instore/pinmoment` is set to "choice" and the shipping method is `instore_pickup`. The choice was only limited in the frontend: `PinMomentViewModel::isAllowRendering()` hid the field, but `PinMomentRepository::saveValue()` stored any posted value. A saved "pay at pickup" choice also stayed in the quote after the customer switched to home delivery. The PAY. module trusts `additional_information['pinmoment']` and skips the online payment, so an order could be shipped without being paid.

## Decision
- `PinMomentRepository` only accepts and returns `PINMOMENT_PICKUP` when `InstoreState::isPinMomentChoiceAvailable()` is true; otherwise it uses `PINMOMENT_CHECKOUT`.
- A new observer `LokiCheckout\PayNl\Observer\EnforceInstorePinMoment` on `sales_model_service_quote_submit_before` checks the choice again when the order is placed. If the choice is not available, it resets `pinmoment` to `0` on the quote and order payment. If `payment_option` still holds the pickup terminal, it is replaced by the default terminal, or cleared when there is none.
- The observer is registered in the global `etc/events.xml`, so orders placed through other areas (like the REST API) are checked as well.

## Consequences
- Backward compatibility: no public API changes. `PinMomentRepository::__construct()` gets an extra `InstoreState` dependency.
- Configuration, DB schema, DI, events, API: new observer `LokiCheckout_PayNl::enforceInstorePinMoment` on `sales_model_service_quote_submit_before`.
- Behavior: "pay at pickup" is only stored when the pin moment config is "choice" and the shipping method is `instore_pickup`. Orders that do not meet these conditions are paid at checkout.

## Upgrade notes
Customisations that set `pinmoment` to `1` for other shipping methods than `instore_pickup` will have this value reset when the order is placed.
