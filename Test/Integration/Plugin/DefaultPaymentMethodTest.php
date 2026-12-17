<?php

declare(strict_types=1);

namespace LokiCheckout\PayNl\Test\Integration\Plugin;

use Loki\Components\Component\ComponentRegistry;
use Loki\Components\Util\Controller\LayoutLoader;
use LokiCheckout\Core\Component\Checkout\Billing\PaymentMethods\PaymentMethodsRepository;
use LokiCheckout\Core\Config\Config;
use LokiCheckout\PayNl\Test\Integration\CheckoutTestCase;
use Magento\Catalog\Test\Fixture\Product as ProductFixture;
use Magento\Framework\View\Element\AbstractBlock;
use Magento\Quote\Api\CartRepositoryInterface;
use Magento\Quote\Test\Fixture\AddProductToCart as AddProductToCartFixture;
use Magento\Quote\Test\Fixture\GuestCart as GuestCartFixture;
use Magento\TestFramework\Fixture\AppArea;
use Magento\TestFramework\Fixture\AppIsolation;
use Magento\TestFramework\Fixture\Config as ConfigFixture;
use Magento\TestFramework\Fixture\DataFixture;
use Magento\TestFramework\Fixture\DbIsolation;

#[DbIsolation(true)]
#[DataFixture(ProductFixture::class, as: 'product')]
#[DataFixture(GuestCartFixture::class, as: 'cart')]
#[DataFixture(AddProductToCartFixture::class, ['cart_id' => '$cart.id$', 'product_id' => '$product.id$'])]
#[AppArea('frontend')]
#[AppIsolation(true)]
class DefaultPaymentMethodTest extends CheckoutTestCase
{
    #[ConfigFixture('payment/checkmo/active', 1, 'store', 'default')]
    #[ConfigFixture('payment/banktransfer/active', 1, 'store', 'default')]
    #[ConfigFixture('loki_checkout/billing/select_default_payment_method', 0, 'store', 'default')]
    #[ConfigFixture('payment/paynl/default_payment_option', 'banktransfer', 'store', 'default')]
    public function testDefaultPaymentOptionWinsWhenLokiSwitchIsOff(): void
    {
        $this->assertSame('banktransfer', $this->getRepository()->getDefaultPayment());
    }

    #[ConfigFixture('payment/checkmo/active', 1, 'store', 'default')]
    #[ConfigFixture('payment/banktransfer/active', 1, 'store', 'default')]
    #[ConfigFixture('payment/checkmo/sort_order', 1, 'store', 'default')]
    #[ConfigFixture('payment/banktransfer/sort_order', 2, 'store', 'default')]
    #[ConfigFixture('loki_checkout/billing/select_default_payment_method', 1, 'store', 'default')]
    #[ConfigFixture('payment/paynl/default_payment_option', 'banktransfer', 'store', 'default')]
    public function testDefaultPaymentOptionWinsWhenLokiSwitchIsOn(): void
    {
        $repository = $this->getRepository();
        $codes = array_map(fn ($method) => $method->getCode(), $repository->getPaymentMethods());
        $this->assertNotSame('banktransfer', $codes[0]);

        $this->assertSame('banktransfer', $repository->getDefaultPayment());
    }

    #[ConfigFixture('payment/checkmo/active', 1, 'store', 'default')]
    #[ConfigFixture('payment/banktransfer/active', 0, 'store', 'default')]
    #[ConfigFixture('loki_checkout/billing/select_default_payment_method', 0, 'store', 'default')]
    #[ConfigFixture('payment/paynl/default_payment_option', 'banktransfer', 'store', 'default')]
    public function testDefaultPaymentOptionIsIgnoredWhenNotAvailable(): void
    {
        $this->assertSame('', $this->getRepository()->getDefaultPayment());
    }

    private function getRepository(): PaymentMethodsRepository
    {
        $objectManager = $this->getObjectManager();
        $cart = $this->getCart();
        self::assertFalse($cart->isVirtual());
        $address = $cart->getShippingAddress();
        $address->setCustomerEmail('janedoe@example.org');
        $address->setFirstname('Jane');
        $address->setLastname('Doe');
        $address->setStreet('Testing Street 12');
        $address->setPostcode('78701');
        $address->setCity('Austin');
        $address->setRegion('Texas');
        $address->setCountryId('US');
        self::assertNotEmpty($address->getWeight());
        $objectManager->get(CartRepositoryInterface::class)->save($cart);
        $this->getCart();

        $skin = $objectManager->get(Config::class)->getSkin();
        $layout = $objectManager->get(LayoutLoader::class)->load([
            'default',
            'loki_components',
            'loki_field_components',
            'loki_checkout',
            'loki_checkout_skin_' . $skin,
        ]);
        $blockName = 'loki-checkout.payment.methods';
        self::assertInstanceOf(AbstractBlock::class, $layout->getBlock($blockName));
        $repository = $objectManager->get(ComponentRegistry::class)->getComponentByName($blockName)->getRepository();
        $this->assertInstanceOf(PaymentMethodsRepository::class, $repository);

        return $repository;
    }
}
