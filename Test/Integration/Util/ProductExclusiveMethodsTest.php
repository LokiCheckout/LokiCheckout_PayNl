<?php

declare(strict_types=1);

namespace LokiCheckout\PayNl\Test\Integration\Util;

use LokiCheckout\PayNl\Test\Integration\Traits\PayNlTestTrait;
use LokiCheckout\PayNl\Util\ProductExclusiveMethods;
use Magento\Catalog\Model\ResourceModel\Product as ProductResource;
use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\Quote\Model\Quote;
use Magento\Quote\Model\Quote\Item;
use PHPUnit\Framework\TestCase;

class ProductExclusiveMethodsTest extends TestCase
{
    use PayNlTestTrait;

    protected function tearDown(): void
    {
        $this->restoreConfig();
    }

    public function testEverythingIsAllowedWithoutExclusiveMethods(): void
    {
        $this->setStoreConfigValue(ProductExclusiveMethods::CONFIG_PATH, '');

        $this->assertTrue($this->getUtil([])->isAllowed('paynl_payment_ideal', $this->getQuote([1])));
        $this->assertTrue($this->getUtil([])->isAllowed('paynl_payment_boekenbon', $this->getQuote([])));
    }

    public function testNonExclusiveMethodsAreAlwaysAllowed(): void
    {
        $this->setStoreConfigValue(ProductExclusiveMethods::CONFIG_PATH, 'paynl_payment_boekenbon');

        $this->assertTrue($this->getUtil([1 => ''])->isAllowed('paynl_payment_ideal', $this->getQuote([1])));
        $this->assertTrue($this->getUtil([1 => ''])->isAllowed('checkmo', $this->getQuote([1])));
    }

    public function testExclusiveMethodIsHiddenWhenProductDoesNotAllowIt(): void
    {
        $this->setStoreConfigValue(ProductExclusiveMethods::CONFIG_PATH, 'paynl_payment_boekenbon,paynl_payment_podiumcadeaukaart');

        $this->assertFalse($this->getUtil([1 => ''])->isAllowed('paynl_payment_boekenbon', $this->getQuote([1])));
        $this->assertFalse($this->getUtil([1 => false])->isAllowed('paynl_payment_boekenbon', $this->getQuote([1])));
        $this->assertFalse($this->getUtil([1 => 'paynl_payment_podiumcadeaukaart'])->isAllowed('paynl_payment_boekenbon', $this->getQuote([1])));
    }

    public function testExclusiveMethodIsHiddenForEmptyCart(): void
    {
        $this->setStoreConfigValue(ProductExclusiveMethods::CONFIG_PATH, 'paynl_payment_boekenbon');

        $this->assertFalse($this->getUtil([])->isAllowed('paynl_payment_boekenbon', $this->getQuote([])));
    }

    public function testExclusiveMethodIsShownWhenProductAllowsIt(): void
    {
        $this->setStoreConfigValue(ProductExclusiveMethods::CONFIG_PATH, 'paynl_payment_boekenbon');

        $util = $this->getUtil([1 => 'paynl_payment_boekenbon, paynl_payment_podiumcadeaukaart']);
        $this->assertTrue($util->isAllowed('paynl_payment_boekenbon', $this->getQuote([1])));
    }

    public function testExclusiveMethodNeedsAllProductsToAllowIt(): void
    {
        $this->setStoreConfigValue(ProductExclusiveMethods::CONFIG_PATH, 'paynl_payment_boekenbon');

        $util = $this->getUtil([
            1 => 'paynl_payment_boekenbon',
            2 => 'paynl_payment_boekenbon',
            3 => 'paynl_payment_podiumcadeaukaart',
        ]);

        $this->assertTrue($util->isAllowed('paynl_payment_boekenbon', $this->getQuote([1, 2])));
        $this->assertFalse($util->isAllowed('paynl_payment_boekenbon', $this->getQuote([1, 3])));
    }

    public function testArrayAttributeValueIsSupported(): void
    {
        $this->setStoreConfigValue(ProductExclusiveMethods::CONFIG_PATH, 'paynl_payment_boekenbon');

        $util = $this->getUtil([1 => ['paynl_payment_boekenbon']]);
        $this->assertTrue($util->isAllowed('paynl_payment_boekenbon', $this->getQuote([1])));
    }

    public function testFailingAttributeLookupHidesExclusiveMethod(): void
    {
        $this->setStoreConfigValue(ProductExclusiveMethods::CONFIG_PATH, 'paynl_payment_boekenbon');

        $productResource = $this->createMock(ProductResource::class);
        $productResource->method('getAttributeRawValue')->willThrowException(new \RuntimeException('Failure'));
        $util = new ProductExclusiveMethods(
            $this->getTestObjectManager()->get(ScopeConfigInterface::class),
            $productResource
        );

        $this->assertFalse($util->isAllowed('paynl_payment_boekenbon', $this->getQuote([1])));
    }

    private function getUtil(array $attributeValues): ProductExclusiveMethods
    {
        $productResource = $this->createMock(ProductResource::class);
        $productResource->method('getAttributeRawValue')->willReturnCallback(
            static fn (int $productId): mixed => $attributeValues[$productId] ?? false
        );

        return new ProductExclusiveMethods(
            $this->getTestObjectManager()->get(ScopeConfigInterface::class),
            $productResource
        );
    }

    private function getQuote(array $productIds): Quote
    {
        $items = array_map(function (int $productId): Item {
            $item = $this->getTestObjectManager()->create(Item::class);
            $item->setData('product_id', $productId);

            return $item;
        }, $productIds);

        $quote = $this->createMock(Quote::class);
        $quote->method('getAllVisibleItems')->willReturn($items);
        $quote->method('getStoreId')->willReturn(1);

        return $quote;
    }
}
