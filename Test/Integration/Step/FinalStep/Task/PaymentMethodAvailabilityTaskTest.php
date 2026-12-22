<?php

declare(strict_types=1);

namespace LokiCheckout\PayNl\Test\Integration\Step\FinalStep\Task;

use Loki\Components\Exception\RedirectException;
use LokiCheckout\Core\Step\FinalStep\Task\AgreementsTask;
use LokiCheckout\Core\Step\FinalStep\Task\NewsletterTask;
use LokiCheckout\Core\Step\FinalStep\Task\RecaptchaTask;
use LokiCheckout\Core\Step\FinalStep\Task\SaveInAddressBookTask;
use LokiCheckout\Core\Step\FinalStep\TaskListing;
use LokiCheckout\PayNl\Plugin\PaymentMethodsRepositoryPlugin;
use LokiCheckout\PayNl\Step\FinalStep\Task\PaymentMethodAvailabilityTask;
use LokiCheckout\PayNl\Test\Integration\Traits\PayNlTestTrait;
use LokiCheckout\PayNl\Util\ProductExclusiveMethods;
use Magento\Framework\Event\ConfigInterface as EventConfig;
use Magento\Framework\Message\ManagerInterface;
use Magento\Quote\Model\Quote;
use Magento\TestFramework\Fixture\AppArea;
use PHPUnit\Framework\TestCase;

#[AppArea('frontend')]
class PaymentMethodAvailabilityTaskTest extends TestCase
{
    use PayNlTestTrait;

    protected function setUp(): void
    {
        $this->resetPayNlServices();
        $this->setStoreConfigValue('payment/paynl_payment_instore/pinmoment', '1');
        $this->setStoreConfigValue('payment/paynl_payment_instore/default_terminal', 'TH-1');
    }

    protected function tearDown(): void
    {
        $this->restoreConfig();
        $this->resetPayNlServices();
    }

    public function testTaskIsRegisteredNextToCoreTasks(): void
    {
        $tasks = $this->getTestObjectManager()->create(TaskListing::class)->getTasks();

        $this->assertInstanceOf(AgreementsTask::class, $tasks['agreements']);
        $this->assertInstanceOf(RecaptchaTask::class, $tasks['recaptcha']);
        $this->assertInstanceOf(SaveInAddressBookTask::class, $tasks['saveInAddressBook']);
        $this->assertInstanceOf(NewsletterTask::class, $tasks['newsletter']);
        $this->assertInstanceOf(PaymentMethodAvailabilityTask::class, $tasks['paynlPaymentMethodAvailability']);
    }

    public function testNoOrderSubmitObserverChecksAvailability(): void
    {
        $observers = $this->getTestObjectManager()->get(EventConfig::class)
            ->getObservers('sales_model_service_quote_submit_before');

        $this->assertArrayNotHasKey('LokiCheckout_PayNl::enforcePaymentMethodAvailability', $observers);
    }

    public function testInstorePickupIsRejectedWithoutPickupShipping(): void
    {
        $quote = $this->createQuote('flatrate_flatrate', 'paynl_payment_instore');

        $this->expectException(RedirectException::class);
        $this->getTask()->beforePlaceOrder($quote);
    }

    public function testRejectionAddsErrorMessage(): void
    {
        $messageManager = $this->createMock(ManagerInterface::class);
        $messageManager->expects($this->once())->method('addErrorMessage');
        $task = $this->getTestObjectManager()->create(
            PaymentMethodAvailabilityTask::class,
            ['messageManager' => $messageManager]
        );

        try {
            $task->beforePlaceOrder($this->createQuote('flatrate_flatrate', 'paynl_payment_instore'));
            $this->fail('Expected a RedirectException');
        } catch (RedirectException) {
            $this->addToAssertionCount(1);
        }
    }

    public function testInstorePickupIsAcceptedWithPickupShipping(): void
    {
        $quote = $this->createQuote('instore_pickup', 'paynl_payment_instore');

        $this->getTask()->beforePlaceOrder($quote);

        $this->assertSame('paynl_payment_instore', $quote->getPayment()->getMethod());
    }

    public function testProductExclusiveMethodIsRejectedWithoutAllowance(): void
    {
        $this->setStoreConfigValue(ProductExclusiveMethods::CONFIG_PATH, 'paynl_payment_ideal');
        $quote = $this->createQuote('flatrate_flatrate', 'paynl_payment_ideal');

        $this->expectException(RedirectException::class);
        $this->getTask()->beforePlaceOrder($quote);
    }

    public function testOtherMethodsAreIgnored(): void
    {
        $this->setStoreConfigValue(ProductExclusiveMethods::CONFIG_PATH, 'paynl_payment_ideal');
        $quote = $this->createQuote('flatrate_flatrate', 'checkmo');

        $this->getTask()->beforePlaceOrder($quote);

        $this->assertSame('checkmo', $quote->getPayment()->getMethod());
    }

    public function testTaskUsesPluginDecision(): void
    {
        $plugin = $this->createMock(PaymentMethodsRepositoryPlugin::class);
        $plugin->expects($this->once())->method('isAllowed')->willReturn(true);
        $task = $this->getTestObjectManager()->create(
            PaymentMethodAvailabilityTask::class,
            ['paymentMethodsRepositoryPlugin' => $plugin]
        );

        $task->beforePlaceOrder($this->createQuote('flatrate_flatrate', 'paynl_payment_instore'));
    }

    private function getTask(): PaymentMethodAvailabilityTask
    {
        return $this->getTestObjectManager()->create(PaymentMethodAvailabilityTask::class);
    }

    private function createQuote(string $shippingMethod, string $paymentMethod): Quote
    {
        $quote = $this->getTestObjectManager()->create(Quote::class);
        $quote->setCustomerGroupId(0);
        $quote->getShippingAddress()->setShippingMethod($shippingMethod);
        $quote->getPayment()->setQuote($quote);
        $quote->getPayment()->setMethod($paymentMethod);

        return $quote;
    }
}
