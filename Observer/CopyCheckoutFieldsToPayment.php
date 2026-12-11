<?php declare(strict_types=1);

namespace LokiCheckout\PayNl\Observer;

use LokiCheckout\PayNl\Component\Checkout\Payment\Method\CustomerFields\CustomerFieldsViewModel;
use LokiCheckout\PayNl\Util\DateOfBirth;
use Magento\Framework\Api\AttributeInterface;
use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\Framework\Event\Observer;
use Magento\Framework\Event\ObserverInterface;
use Magento\Quote\Model\Quote;
use Magento\Quote\Model\Quote\Address;
use Magento\Sales\Model\Order;
use Magento\Store\Model\ScopeInterface;

class CopyCheckoutFieldsToPayment implements ObserverInterface
{
    public const KEY_DOB = 'dob';
    public const KEY_COC_NUMBER = 'cocnumber';
    public const KEY_VAT_NUMBER = 'vatnumber';

    private const CONFIG_KEYS = [
        self::KEY_DOB => 'showdob',
        self::KEY_COC_NUMBER => 'showkvk',
        self::KEY_VAT_NUMBER => 'showvat',
    ];

    public function __construct(
        private readonly DateOfBirth $dateOfBirth,
        private readonly ScopeConfigInterface $scopeConfig,
    ) {
    }

    public function execute(Observer $observer): void
    {
        $quote = $observer->getEvent()->getData('quote');
        if (false === $quote instanceof Quote) {
            return;
        }

        $quotePayment = $quote->getPayment();
        $methodCode = (string)$quotePayment->getMethod();
        if (false === str_starts_with($methodCode, 'paynl_')) {
            return;
        }

        $order = $observer->getEvent()->getData('order');
        $orderPayment = $order instanceof Order ? $order->getPayment() : null;

        foreach ($this->getCheckoutValues($quote) as $key => $value) {
            if ($value === '' || false === $this->isCopyFromCheckout($methodCode, $key, (int)$quote->getStoreId())) {
                continue;
            }

            if ($this->isEmpty($quotePayment->getAdditionalInformation($key))) {
                $quotePayment->setAdditionalInformation($key, $value);
            }

            if ($orderPayment !== null && $this->isEmpty($orderPayment->getAdditionalInformation($key))) {
                $orderPayment->setAdditionalInformation($key, $value);
            }
        }
    }

    /**
     * @return array<string, string>
     */
    public function getCheckoutValues(Quote $quote): array
    {
        $billingAddress = $quote->getBillingAddress();

        $dob = $this->getAddressAttribute($billingAddress, 'paynl_dob');
        if ($dob === '') {
            $dob = (string)$quote->getCustomerDob();
        }

        $vatNumber = $this->getAddressAttribute($billingAddress, 'paynl_vat_number');
        if ($vatNumber === '') {
            $vatNumber = trim((string)$billingAddress->getVatId(), " \f\n\r\t\v\x00");
        }

        return [
            self::KEY_DOB => $this->dateOfBirth->toPayNlFormat($dob),
            self::KEY_COC_NUMBER => $this->getAddressAttribute($billingAddress, 'paynl_coc_number'),
            self::KEY_VAT_NUMBER => $vatNumber,
        ];
    }

    private function isCopyFromCheckout(string $methodCode, string $key, int $storeId): bool
    {
        $mode = (int)$this->scopeConfig->getValue(
            'payment/' . $methodCode . '/' . self::CONFIG_KEYS[$key],
            ScopeInterface::SCOPE_STORE,
            $storeId
        );

        return $mode === CustomerFieldsViewModel::MODE_FROM_CHECKOUT;
    }

    private function getAddressAttribute(Address $address, string $attributeCode): string
    {
        $attribute = $address->getCustomAttribute($attributeCode);
        if ($attribute instanceof AttributeInterface) {
            $value = $this->toString($attribute->getValue());
            if ($value !== '') {
                return $value;
            }
        }

        return $this->toString($address->getData($attributeCode));
    }

    private function toString(mixed $value): string
    {
        return is_scalar($value) ? trim((string)$value, " \f\n\r\t\v\x00") : '';
    }

    private function isEmpty(mixed $value): bool
    {
        return $this->toString($value) === '';
    }
}
