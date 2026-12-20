<?php declare(strict_types=1);

namespace LokiCheckout\PayNl\Provider;

use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\Payment\Helper\Data as PaymentHelper;
use Magento\Store\Model\ScopeInterface;
use Throwable;

class IssuerProvider
{
    public const METHOD_CODE = 'paynl_payment_metjebank';

    /**
     * @var list<array{id: string, label: string, logo: string}>|null
     */
    private ?array $issuers = null;

    public function __construct(
        private readonly PaymentHelper $paymentHelper,
        private readonly ScopeConfigInterface $scopeConfig,
    ) {
    }

    public function isSelectionEnabled(): bool
    {
        return (int)$this->scopeConfig->getValue(
            'payment/' . self::METHOD_CODE . '/bank_selection',
            ScopeInterface::SCOPE_STORE
        ) > 0;
    }

    /**
     * @return list<array{id: string, label: string, logo: string}>
     */
    public function getIssuers(): array
    {
        if ($this->issuers !== null) {
            return $this->issuers;
        }

        $this->issuers = $this->normalize($this->fetchPaymentOptions());

        return $this->issuers;
    }

    /**
     * @return array{id: string, label: string, logo: string}|null
     */
    public function getIssuerById(string $issuerId): ?array
    {
        if ($issuerId === '') {
            return null;
        }

        foreach ($this->getIssuers() as $issuer) {
            if ($issuer['id'] === $issuerId) {
                return $issuer;
            }
        }

        return null;
    }

    private function fetchPaymentOptions(): mixed
    {
        try {
            $methodInstance = $this->paymentHelper->getMethodInstance(self::METHOD_CODE);
            if (false === method_exists($methodInstance, 'getPaymentOptions')) {
                return [];
            }

            return $methodInstance->getPaymentOptions();
        } catch (Throwable) {
            return [];
        }
    }

    /**
     * @return list<array{id: string, label: string, logo: string}>
     */
    private function normalize(mixed $paymentOptions): array
    {
        if (false === is_iterable($paymentOptions)) {
            return [];
        }

        $issuers = [];
        foreach ($paymentOptions as $paymentOption) {
            if (is_object($paymentOption)) {
                $paymentOption = get_object_vars($paymentOption);
            }

            if (false === is_array($paymentOption)) {
                continue;
            }

            $id = $this->toString($paymentOption['id'] ?? '');
            if ($id === '') {
                continue;
            }

            $label = $this->toString($paymentOption['visibleName'] ?? '');
            if ($label === '') {
                $label = $this->toString($paymentOption['name'] ?? '');
            }

            $issuers[] = [
                'id' => $id,
                'label' => $label !== '' ? $label : $id,
                'logo' => $this->toString($paymentOption['logo'] ?? ''),
            ];
        }

        return $issuers;
    }

    private function toString(mixed $value): string
    {
        if (is_string($value) || is_int($value) || is_float($value)) {
            return trim((string)$value, " \f\n\r\t\v\x00");
        }

        return '';
    }
}
