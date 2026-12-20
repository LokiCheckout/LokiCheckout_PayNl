<?php

declare(strict_types=1);

namespace LokiCheckout\PayNl\Test\Integration\Component\Metjebank;

use Loki\Components\Component\ComponentInterface;
use LokiCheckout\PayNl\Component\Checkout\Payment\Method\Metjebank\IssuerRepository;
use LokiCheckout\PayNl\Component\Checkout\Payment\Method\Metjebank\IssuerViewModel;
use LokiCheckout\PayNl\Provider\IssuerProvider;
use LokiCheckout\PayNl\Test\Integration\Traits\PayNlTestTrait;
use Magento\Catalog\Test\Fixture\Product as ProductFixture;
use Magento\Checkout\Test\Fixture\SetBillingAddress as SetBillingAddressFixture;
use Magento\Checkout\Test\Fixture\SetDeliveryMethod as SetDeliveryMethodFixture;
use Magento\Checkout\Test\Fixture\SetGuestEmail as SetGuestEmailFixture;
use Magento\Checkout\Test\Fixture\SetShippingAddress as SetShippingAddressFixture;
use Magento\Quote\Test\Fixture\AddProductToCart as AddProductToCartFixture;
use Magento\Quote\Test\Fixture\GuestCart as GuestCartFixture;
use Magento\TestFramework\Fixture\AppArea;
use Magento\TestFramework\Fixture\DataFixture;
use PHPUnit\Framework\TestCase;

#[
    AppArea('frontend'),
    DataFixture(ProductFixture::class, ['price' => 10], as: 'product'),
    DataFixture(GuestCartFixture::class, as: 'cart'),
    DataFixture(SetGuestEmailFixture::class, ['cart_id' => '$cart.id$']),
    DataFixture(AddProductToCartFixture::class, ['cart_id' => '$cart.id$', 'product_id' => '$product.id$', 'qty' => 1]),
    DataFixture(SetBillingAddressFixture::class, ['cart_id' => '$cart.id$']),
    DataFixture(SetShippingAddressFixture::class, ['cart_id' => '$cart.id$']),
    DataFixture(SetDeliveryMethodFixture::class, ['cart_id' => '$cart.id$']),
]
class MetjebankComponentsTest extends TestCase
{
    use PayNlTestTrait;

    private const ISSUER = 'loki-checkout.payment.methods.paynl_payment_metjebank.form.payment_option';
    private const ISSUERS = '[{"id":"1","issuerId":"ING","name":"ING"},{"id":"2","issuerId":"RABO","name":"Rabobank"}]';

    protected function setUp(): void
    {
        $this->getTestObjectManager()->removeSharedInstance(IssuerProvider::class);
        $this->setStoreConfigValue('payment/paynl_payment_metjebank/active', '1');
        $this->setStoreConfigValue('payment/paynl_payment_metjebank/bank_selection', '1');
        $this->setDefaultConfigValue('payment/paynl/issuers', self::ISSUERS);
    }

    protected function tearDown(): void
    {
        $this->restoreConfig();
        $this->getTestObjectManager()->removeSharedInstance(IssuerProvider::class);
    }

    public function testComponentClasses(): void
    {
        $this->initCart('paynl_payment_metjebank');

        $component = $this->getComponentByName(self::ISSUER);
        $this->assertInstanceOf(IssuerViewModel::class, $component->getViewModel());
        $this->assertInstanceOf(IssuerRepository::class, $component->getRepository());
        $this->assertSame('paynl_metjebank_issuer', $component->getViewModel()->getFieldName());
        $this->assertSame('Select your bank', $component->getViewModel()->getFieldLabel());
        $this->assertTrue($component->getViewModel()->isRequired());
    }

    public function testIssuersAreListed(): void
    {
        $this->initCart('paynl_payment_metjebank');

        $viewModel = $this->getViewModel();
        $this->assertTrue($viewModel->isAllowRendering());
        $this->assertSame(['ING', 'RABO'], array_column($viewModel->getIssuers(), 'id'));
    }

    public function testIssuersAreHiddenWithoutBankSelection(): void
    {
        $this->setStoreConfigValue('payment/paynl_payment_metjebank/bank_selection', '0');
        $this->initCart('paynl_payment_metjebank');

        $this->assertFalse($this->getViewModel()->isAllowRendering());
    }

    public function testIssuersAreHiddenWithoutIssuers(): void
    {
        $this->setDefaultConfigValue('payment/paynl/issuers', '');
        $this->initCart('paynl_payment_metjebank');

        $this->assertFalse($this->getViewModel()->isAllowRendering());
    }

    public function testNoBankIsPreselected(): void
    {
        $this->initCart('paynl_payment_metjebank');
        $repository = $this->getRepository();

        $this->assertSame('payment_option', $repository->getPropertyName());
        $this->assertSame('', $repository->getValue());
    }

    public function testValidBankIsStored(): void
    {
        $quote = $this->initCart('paynl_payment_metjebank');

        $this->getRepository()->saveValue(' RABO ');

        $this->assertSame('RABO', $this->reloadQuote($quote)->getPayment()->getAdditionalInformation('payment_option'));
        $this->assertSame('RABO', $this->getRepository()->getValue());
    }

    public function testUnknownBankIsRejected(): void
    {
        $quote = $this->initCart('paynl_payment_metjebank');
        $this->getRepository()->saveValue('ING');

        $component = $this->getComponentByName(self::ISSUER);
        $component->getRepository()->saveValue('EVIL');

        $this->assertSame('ING', $this->reloadQuote($quote)->getPayment()->getAdditionalInformation('payment_option'));
        $this->assertSame(['Please select a valid bank'], $this->getErrors($component));
    }

    public function testBankIsNotStoredWithoutBankSelection(): void
    {
        $this->setStoreConfigValue('payment/paynl_payment_metjebank/bank_selection', '0');
        $quote = $this->initCart('paynl_payment_metjebank');

        $this->getRepository()->saveValue('ING');

        $this->assertNull($this->reloadQuote($quote)->getPayment()->getAdditionalInformation('payment_option'));
    }

    public function testStoredBankThatIsNoLongerAvailableIsIgnored(): void
    {
        $quote = $this->initCart('paynl_payment_metjebank');
        $this->getRepository()->saveValue('ING');
        $this->setDefaultConfigValue('payment/paynl/issuers', '[{"id":"2","issuerId":"RABO","name":"Rabobank"}]');
        $this->getTestObjectManager()->removeSharedInstance(IssuerProvider::class);

        $this->assertSame('', $this->getRepository()->getValue());
    }

    private function getErrors(ComponentInterface $component): array
    {
        $errors = [];
        foreach ($component->getLocalMessageRegistry()->getMessages() as $message) {
            if ($message->getType() === 'error') {
                $errors[] = $message->getText();
            }
        }

        return $errors;
    }

    private function getViewModel(): IssuerViewModel
    {
        $viewModel = $this->getComponentByName(self::ISSUER)->getViewModel();
        $this->assertInstanceOf(IssuerViewModel::class, $viewModel);

        return $viewModel;
    }

    private function getRepository(): IssuerRepository
    {
        $repository = $this->getComponentByName(self::ISSUER)->getRepository();
        $this->assertInstanceOf(IssuerRepository::class, $repository);

        return $repository;
    }
}
