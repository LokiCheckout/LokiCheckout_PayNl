# LokiCheckout_PayNl

<!-- badges.specs.start -->
<div class="github-specs-badges">

![Magento version](https://img.shields.io/badge/Magento-2.4.6%20%7C%202.4.9-orange)
![PHP version](https://img.shields.io/badge/PHP-8.2%E2%80%938.5-777BB4)
![License](https://img.shields.io/badge/License-OSL--3.0-blue)
![Latest Version](https://img.shields.io/packagist/v/loki-checkout/magento2-pay-nl)

</div>
<!-- badges.specs.end -->


**This Magento 2 module is an add-on package for adding support for the `Paynl_Payment` module to the LokiCheckout.**

## Installation
Install this package via composer:
```bash
composer require loki-checkout/magento2-pay-nl
```

Next, enable this module:
```bash
bin/magento module:enable LokiCheckout_PayNl Paynl_Payment
```


## Features
- PAY. payment method icons, with the method title as alternative text.
- Redirect to PAY. after placing the order (through the PAY. redirect controller).
- iDEAL Fast Checkout button or modal (toggle in *Stores > Configuration > Loki Checkout > PAY. options*).
- Extra fields for pay later and B2B methods (date of birth, CoC number, VAT number, company, Billink terms), following the PAY. `showdob`, `showkvk`, `showvat` and `showcompanyfield` settings. Values can also be copied from the checkout (setting `3`).
- PAY. availability settings: customer groups, disallowed shipping methods, company or private customers, IP and user agent restrictions, and product-exclusive methods.
- PAY. default payment method and payment instructions.
- PAY. Instore: terminal selection and pin moment (pay now or at pickup).
- PAY. Met je bank: bank selection.

## Known limitations
- iDEAL Fast Checkout is only offered in the checkout, not on the cart, minicart or product page.
- Method-specific PAY. logic outside the checkout (for example PAY. admin features) is handled by `Paynl_Payment` itself.

## Current status

<!-- badges.test.start -->
<div class="github-pipeline-badges">

![Static Tests](https://img.shields.io/github/actions/workflow/status/LokiCheckout/LokiCheckout_PayNl/static-tests.yml?label=static-tests)
![Unit Tests](https://img.shields.io/github/actions/workflow/status/LokiCheckout/LokiCheckout_PayNl/unit-tests.yml?label=unit-tests)
![Integration Tests](https://img.shields.io/github/actions/workflow/status/LokiCheckout/LokiCheckout_PayNl/integration-tests.yml?label=integration-tests)
![Playwright](https://img.shields.io/github/actions/workflow/status/LokiCheckout/LokiCheckout_PayNl/playwright.yml?label=playwright)
![DI Compilation](https://img.shields.io/github/actions/workflow/status/LokiCheckout/LokiCheckout_PayNl/compile.yml?label=compile)

</div>
<!-- badges.test.end -->
