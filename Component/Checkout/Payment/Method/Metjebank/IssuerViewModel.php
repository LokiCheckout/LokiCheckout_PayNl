<?php declare(strict_types=1);

namespace LokiCheckout\PayNl\Component\Checkout\Payment\Method\Metjebank;

use LokiCheckout\Core\Component\Base\Generic\CheckoutContext;
use LokiCheckout\Core\Component\Base\Payment\AdditionalInformation\AdditionalInformationViewModel;
use LokiCheckout\PayNl\Provider\IssuerProvider;

/**
 * @method CheckoutContext getContext()
 */
class IssuerViewModel extends AdditionalInformationViewModel
{
    public function __construct(
        private readonly IssuerProvider $issuerProvider,
    ) {
    }

    /**
     * @return list<array{id: string, label: string, logo: string}>
     */
    public function getIssuers(): array
    {
        return $this->issuerProvider->getIssuers();
    }

    public function isAllowRendering(): bool
    {
        if (false === $this->issuerProvider->isSelectionEnabled() || $this->getIssuers() === []) {
            return false;
        }

        return parent::isAllowRendering();
    }

    public function isRequired(): bool
    {
        return true;
    }

    public function getFieldName(): string
    {
        return 'paynl_metjebank_issuer';
    }

    public function getFieldLabel(): string
    {
        return (string)__('Select your bank');
    }
}
