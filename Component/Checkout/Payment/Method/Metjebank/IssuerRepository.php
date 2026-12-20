<?php declare(strict_types=1);

namespace LokiCheckout\PayNl\Component\Checkout\Payment\Method\Metjebank;

use LokiCheckout\Core\Component\Base\Generic\CheckoutContext;
use LokiCheckout\Core\Component\Base\Payment\AdditionalInformation\AdditionalInformationRepository;
use LokiCheckout\PayNl\Provider\IssuerProvider;

/**
 * @method CheckoutContext getContext()
 */
class IssuerRepository extends AdditionalInformationRepository
{
    public const KEY_PAYMENT_OPTION = 'payment_option';

    public function __construct(
        private readonly IssuerProvider $issuerProvider,
    ) {
    }

    public function getPropertyName(): string
    {
        return self::KEY_PAYMENT_OPTION;
    }

    public function getValue(): mixed
    {
        $value = $this->getPropertyValue('');
        $issuerId = is_scalar($value) ? trim((string)$value, " \f\n\r\t\v\x00") : '';
        if ($issuerId !== '' && $this->issuerProvider->getIssuerById($issuerId) !== null) {
            return $issuerId;
        }

        return '';
    }

    public function getDefaultValue(): mixed
    {
        return '';
    }

    public function saveValue(mixed $value): void
    {
        if (false === $this->issuerProvider->isSelectionEnabled()) {
            return;
        }

        $issuerId = is_scalar($value) ? trim((string)$value, " \f\n\r\t\v\x00") : '';
        if ($this->issuerProvider->getIssuerById($issuerId) === null) {
            if ($issuerId !== '') {
                $this->getLocalMessageRegistry()->addError((string)__('Please select a valid bank'));
            }

            return;
        }

        $this->saveProperty($issuerId);
    }
}
