<?php

declare(strict_types=1);

namespace LokiCheckout\PayNl\Test\Integration;

use LokiCheckout\Core\ViewModel\CheckoutState;
use Magento\Checkout\Model\Session as CheckoutSession;
use Magento\Quote\Api\CartRepositoryInterface;
use Magento\Quote\Model\Quote;
use Magento\TestFramework\Fixture\DataFixtureStorageManager;
use Magento\TestFramework\Helper\Bootstrap;
use Magento\TestFramework\ObjectManager;
use PHPUnit\Framework\TestCase;

abstract class CheckoutTestCase extends TestCase
{
    protected function getObjectManager(): ObjectManager
    {
        return Bootstrap::getObjectManager();
    }

    protected function getCart(): Quote
    {
        $objectManager = $this->getObjectManager();
        $fixture = $objectManager->get(DataFixtureStorageManager::class)->getStorage()->get('cart');
        self::assertInstanceOf(Quote::class, $fixture);

        $cart = $objectManager->get(CartRepositoryInterface::class)->get((int)$fixture->getId());
        self::assertInstanceOf(Quote::class, $cart);
        self::assertNotEmpty($cart->getId());

        $checkoutState = $objectManager->get(CheckoutState::class);
        $checkoutState->setQuote($cart);
        $checkoutState->setQuoteId((int)$cart->getId());
        $objectManager->get(CheckoutSession::class)->replaceQuote($cart);

        return $cart;
    }
}
