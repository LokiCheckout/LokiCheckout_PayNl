<?php declare(strict_types=1);

namespace LokiCheckout\PayNl\Observer;

use LokiCheckout\PayNl\Provider\TerminalProvider;
use LokiCheckout\PayNl\Util\InstoreState;
use Magento\Framework\Event\Observer;
use Magento\Framework\Event\ObserverInterface;
use Magento\Payment\Model\InfoInterface;
use Magento\Quote\Model\Quote;
use Magento\Sales\Model\Order;

class EnforceInstorePinMoment implements ObserverInterface
{
    public function __construct(
        private readonly InstoreState $instoreState,
        private readonly TerminalProvider $terminalProvider,
    ) {
    }

    public function execute(Observer $observer): void
    {
        $quote = $observer->getEvent()->getData('quote');
        if (false === $quote instanceof Quote) {
            return;
        }

        if ((string)$quote->getPayment()->getMethod() !== TerminalProvider::METHOD_CODE) {
            return;
        }

        if ($this->instoreState->isPinMomentChoiceAvailable($quote)) {
            return;
        }

        $order = $observer->getEvent()->getData('order');
        $payments = [$quote->getPayment()];
        if ($order instanceof Order && $order->getPayment() instanceof InfoInterface) {
            $payments[] = $order->getPayment();
        }

        foreach ($payments as $payment) {
            $this->resetPayment($payment);
        }
    }

    private function resetPayment(InfoInterface $payment): void
    {
        $pinMoment = $payment->getAdditionalInformation(InstoreState::KEY_PINMOMENT);
        if ($pinMoment === null || (string)$pinMoment === InstoreState::PINMOMENT_CHECKOUT) {
            return;
        }

        $payment->setAdditionalInformation(InstoreState::KEY_PINMOMENT, InstoreState::PINMOMENT_CHECKOUT);

        $pinMomentTerminal = $this->terminalProvider->getPinMomentTerminal();
        $defaultTerminal = $this->terminalProvider->getDefaultTerminal();
        if ($pinMomentTerminal === TerminalProvider::NO_TERMINAL
            || $pinMomentTerminal === $defaultTerminal
            || (string)$payment->getAdditionalInformation(InstoreState::KEY_PAYMENT_OPTION) !== $pinMomentTerminal) {
            return;
        }

        $replacement = $defaultTerminal !== TerminalProvider::NO_TERMINAL ? $defaultTerminal : '';
        $payment->setAdditionalInformation(InstoreState::KEY_PAYMENT_OPTION, $replacement);
    }
}
