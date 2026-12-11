<?php

declare(strict_types=1);

namespace LokiCheckout\PayNl\Test\Integration\Observer;

use LokiCheckout\PayNl\Observer\EnforceInstorePinMoment;
use LokiCheckout\PayNl\Test\Integration\Traits\PayNlTestTrait;
use Magento\Framework\Event;
use Magento\Framework\Event\ConfigInterface as EventConfig;
use Magento\Framework\Event\Observer;
use Magento\Quote\Model\Quote;
use Magento\Sales\Model\Order;
use Magento\Sales\Model\Order\Payment as OrderPayment;
use PHPUnit\Framework\TestCase;

class EnforceInstorePinMomentTest extends TestCase
{
    use PayNlTestTrait;

    protected function setUp(): void
    {
        $this->resetPayNlServices();
        $this->setStoreConfigValue('payment/paynl_payment_instore/pinmoment', '2');
        $this->setStoreConfigValue('payment/paynl_payment_instore/pinmoment_terminal', 'TH-9');
        $this->setStoreConfigValue('payment/paynl_payment_instore/default_terminal', '0');
    }

    protected function tearDown(): void
    {
        $this->restoreConfig();
        $this->resetPayNlServices();
    }

    public function testObserverIsRegistered(): void
    {
        $observers = $this->getTestObjectManager()->get(EventConfig::class)
            ->getObservers('sales_model_service_quote_submit_before');

        $this->assertArrayHasKey('LokiCheckout_PayNl::enforceInstorePinMoment', $observers);
        $this->assertSame(
            EnforceInstorePinMoment::class,
            ltrim($observers['LokiCheckout_PayNl::enforceInstorePinMoment']['instance'], '\\')
        );
    }

    public function testPickupIsKeptWithPickupShipping(): void
    {
        $quote = $this->createQuote('instore_pickup');
        $order = $this->createOrder();

        $this->execute($quote, $order);

        foreach ([$quote->getPayment(), $order->getPayment()] as $payment) {
            $this->assertSame('1', $payment->getAdditionalInformation('pinmoment'));
            $this->assertSame('TH-9', $payment->getAdditionalInformation('payment_option'));
        }
    }

    public function testPickupIsResetWithoutPickupShipping(): void
    {
        $quote = $this->createQuote('flatrate_flatrate');
        $order = $this->createOrder();

        $this->execute($quote, $order);

        foreach ([$quote->getPayment(), $order->getPayment()] as $payment) {
            $this->assertSame('0', $payment->getAdditionalInformation('pinmoment'));
            $this->assertSame('', $payment->getAdditionalInformation('payment_option'));
        }
    }

    public function testPickupTerminalIsReplacedByDefaultTerminal(): void
    {
        $this->setStoreConfigValue('payment/paynl_payment_instore/default_terminal', 'TH-1');
        $quote = $this->createQuote('flatrate_flatrate');
        $order = $this->createOrder();

        $this->execute($quote, $order);

        $this->assertSame('TH-1', $order->getPayment()->getAdditionalInformation('payment_option'));
    }

    public function testPickupIsResetWithoutChoiceConfig(): void
    {
        $this->setStoreConfigValue('payment/paynl_payment_instore/pinmoment', '0');
        $quote = $this->createQuote('instore_pickup');
        $order = $this->createOrder();

        $this->execute($quote, $order);

        $this->assertSame('0', $order->getPayment()->getAdditionalInformation('pinmoment'));
    }

    public function testOtherTerminalIsKept(): void
    {
        $quote = $this->createQuote('flatrate_flatrate');
        $quote->getPayment()->setAdditionalInformation('payment_option', 'TH-2');
        $order = $this->createOrder();
        $order->getPayment()->setAdditionalInformation('payment_option', 'TH-2');

        $this->execute($quote, $order);

        $this->assertSame('0', $order->getPayment()->getAdditionalInformation('pinmoment'));
        $this->assertSame('TH-2', $order->getPayment()->getAdditionalInformation('payment_option'));
    }

    public function testOtherMethodsAreIgnored(): void
    {
        $quote = $this->createQuote('flatrate_flatrate', 'checkmo');

        $this->execute($quote, null);

        $this->assertSame('1', $quote->getPayment()->getAdditionalInformation('pinmoment'));
    }

    private function execute(Quote $quote, ?Order $order): void
    {
        $event = new Event(['quote' => $quote, 'order' => $order]);
        $this->getTestObjectManager()->create(EnforceInstorePinMoment::class)
            ->execute(new Observer(['event' => $event]));
    }

    private function createQuote(string $shippingMethod, string $paymentMethod = 'paynl_payment_instore'): Quote
    {
        $quote = $this->getTestObjectManager()->create(Quote::class);
        $quote->getShippingAddress()->setShippingMethod($shippingMethod);
        $quote->getPayment()->setMethod($paymentMethod);
        $quote->getPayment()->setAdditionalInformation('pinmoment', '1');
        $quote->getPayment()->setAdditionalInformation('payment_option', 'TH-9');

        return $quote;
    }

    private function createOrder(): Order
    {
        $order = $this->getTestObjectManager()->create(Order::class);
        $payment = $this->getTestObjectManager()->create(OrderPayment::class);
        $payment->setAdditionalInformation('pinmoment', '1');
        $payment->setAdditionalInformation('payment_option', 'TH-9');
        $order->setPayment($payment);

        return $order;
    }
}
