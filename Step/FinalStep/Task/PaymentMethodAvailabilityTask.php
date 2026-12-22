<?php declare(strict_types=1);

namespace LokiCheckout\PayNl\Step\FinalStep\Task;

use Loki\Components\Exception\RedirectException;
use LokiCheckout\Core\Step\FinalStep\Task\TaskInterface;
use LokiCheckout\PayNl\Plugin\PaymentMethodsRepositoryPlugin;
use Magento\Framework\Message\ManagerInterface;
use Magento\Framework\UrlFactory;
use Magento\Quote\Model\Quote;

class PaymentMethodAvailabilityTask implements TaskInterface
{
    public function __construct(
        private readonly PaymentMethodsRepositoryPlugin $paymentMethodsRepositoryPlugin,
        private readonly ManagerInterface $messageManager,
        private readonly UrlFactory $urlFactory,
    ) {
    }

    /**
     * @throws RedirectException
     */
    public function beforePlaceOrder(Quote $quote): void
    {
        $payment = $quote->getPayment();
        if (false === str_starts_with((string)$payment->getMethod(), 'paynl_')) {
            return;
        }

        if ($this->paymentMethodsRepositoryPlugin->isAllowed($payment->getMethodInstance(), $quote)) {
            return;
        }

        $this->messageManager->addErrorMessage(
            __('The selected payment method is not available. Please choose another payment method.')
        );

        throw (new RedirectException())->setUrl($this->urlFactory->create()->getUrl('checkout'));
    }

    // phpcs:ignore Magento2.CodeAnalysis.EmptyBlock.DetectedFunction -- no-op required by TaskInterface
    public function afterPlaceOrder(int $orderId): void
    {
    }
}
