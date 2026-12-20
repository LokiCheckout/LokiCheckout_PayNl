<?php

declare(strict_types=1);

namespace LokiCheckout\PayNl\Test\Integration\Provider;

use ArrayIterator;
use LokiCheckout\PayNl\Provider\IssuerProvider;
use LokiCheckout\PayNl\Test\Integration\Traits\PayNlTestTrait;
use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\Framework\Exception\LocalizedException;
use Magento\Payment\Helper\Data as PaymentHelper;
use PHPUnit\Framework\TestCase;
use Paynl\Payment\Model\Paymentmethod\Metjebank;
use stdClass;

class IssuerProviderTest extends TestCase
{
    use PayNlTestTrait;

    protected function tearDown(): void
    {
        $this->restoreConfig();
    }

    public function testIssuersAreNormalised(): void
    {
        $issuer = new stdClass();
        $issuer->id = 'ING';
        $issuer->name = 'Internal';
        $issuer->visibleName = 'ING Bank';
        $issuer->logo = 'https://example.com/ing.svg';

        $provider = $this->getProvider([
            ['id' => 'RABO', 'name' => ' Rabobank ', 'visibleName' => ''],
            $issuer,
            ['id' => 42],
            ['name' => 'No id'],
            'invalid',
        ]);

        $this->assertSame([
            ['id' => 'RABO', 'label' => 'Rabobank', 'logo' => ''],
            ['id' => 'ING', 'label' => 'ING Bank', 'logo' => 'https://example.com/ing.svg'],
            ['id' => '42', 'label' => '42', 'logo' => ''],
        ], $provider->getIssuers());
        $this->assertSame('ING Bank', $provider->getIssuerById('ING')['label']);
        $this->assertNull($provider->getIssuerById('ABN'));
        $this->assertNull($provider->getIssuerById(''));
    }

    public function testIterableOptionsAreSupported(): void
    {
        $provider = $this->getProvider(new ArrayIterator([['id' => 'ING', 'name' => 'ING']]));

        $this->assertCount(1, $provider->getIssuers());
    }

    public function testNoIssuersWithInvalidOptions(): void
    {
        $this->assertSame([], $this->getProvider(false)->getIssuers());
        $this->assertSame([], $this->getProvider(null)->getIssuers());
    }

    public function testNoIssuersWhenMethodFails(): void
    {
        $paymentHelper = $this->createMock(PaymentHelper::class);
        $paymentHelper->method('getMethodInstance')->willThrowException(new LocalizedException(__('Failure')));
        $provider = new IssuerProvider($paymentHelper, $this->getTestObjectManager()->get(ScopeConfigInterface::class));

        $this->assertSame([], $provider->getIssuers());
    }

    public function testSelectionIsEnabledByConfig(): void
    {
        $provider = $this->getProvider([]);

        foreach (['1' => true, '0' => false, '' => false] as $value => $expected) {
            $this->setStoreConfigValue('payment/paynl_payment_metjebank/bank_selection', (string)$value);
            $this->assertSame($expected, $provider->isSelectionEnabled(), 'value ' . $value);
        }
    }

    private function getProvider(mixed $paymentOptions): IssuerProvider
    {
        $method = $this->createMock(Metjebank::class);
        $method->method('getPaymentOptions')->willReturn($paymentOptions);
        $paymentHelper = $this->createMock(PaymentHelper::class);
        $paymentHelper->method('getMethodInstance')->willReturn($method);

        return new IssuerProvider($paymentHelper, $this->getTestObjectManager()->get(ScopeConfigInterface::class));
    }
}
