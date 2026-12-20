# Add bank selection for PAY. Met je bank

- Date: 2026-12-20
- Status: Accepted

## Context
PAY. Met je bank (`paynl_payment_metjebank`) needs the shopper's bank (issuer) in `additional_information['payment_option']`, which PAY. sends as `issuerId`. The Loki Checkout had no field for it.

## Decision
- `Provider\IssuerProvider` reads the banks from `Metjebank::getPaymentOptions()` and normalises them.
- A new component `loki-checkout.payment.methods.paynl_payment_metjebank.form.payment_option` (`IssuerViewModel`, `IssuerRepository`) renders a required radio list when `bank_selection` is above 0 and banks exist.
- The repository only stores banks that are in the PAY. list and stores nothing when bank selection is off.

## Consequences
- Templates and layout: new template `checkout/payment/method/metjebank/issuers.phtml` and a new block in `loki_checkout_block_payment_methods.xml`.
- Translations: two new strings in `en_US` and `nl_NL`.
- Config/schema: none.
