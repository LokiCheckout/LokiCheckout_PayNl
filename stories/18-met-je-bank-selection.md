---
status: complete
---

# Select a bank for PAY. Met je bank

As a shopper paying with PAY. Met je bank, I want to choose my bank in the checkout, so that PAY. can send me to the right bank.

## Acceptance criteria
- `LokiCheckout\PayNl\Provider\IssuerProvider` reads the banks from `Paynl\Payment\Model\Paymentmethod\Metjebank::getPaymentOptions()` and normalises them to `id`, `label` and `logo`. No banks gives an empty list.
- The form `loki-checkout.payment.methods.paynl_payment_metjebank.form` has a bank radio list (`payment_option`), shown only when `payment/paynl_payment_metjebank/bank_selection` is above `0` and banks are available.
- The bank is required. The chosen bank is stored in the quote payment additional information as `payment_option`, which PAY. sends as `issuerId`.
- An unknown bank is rejected with "Please select a valid bank" and is not stored. Nothing is stored when bank selection is off.
- The integration test `MetjebankComponentsTest` and `IssuerProviderTest` cover this, with stubbed banks.
