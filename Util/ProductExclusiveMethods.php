<?php declare(strict_types=1);

namespace LokiCheckout\PayNl\Util;

use Magento\Catalog\Model\ResourceModel\Product as ProductResource;
use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\Quote\Model\Quote;
use Magento\Store\Model\ScopeInterface;
use Throwable;

class ProductExclusiveMethods
{
    public const CONFIG_PATH = 'payment/paynl/product_exclusive';
    public const ATTRIBUTE_CODE = 'paynl_product_allowed_payment_methods';

    /**
     * @var array<string, list<string>>
     */
    private array $allowedCodes = [];

    public function __construct(
        private readonly ScopeConfigInterface $scopeConfig,
        private readonly ProductResource $productResource,
    ) {
    }

    public function isAllowed(string $methodCode, Quote $quote): bool
    {
        if (false === in_array($methodCode, $this->getExclusiveCodes(), true)) {
            return true;
        }

        return in_array($methodCode, $this->getAllowedCodes($quote), true);
    }

    /**
     * @return list<string>
     */
    public function getExclusiveCodes(): array
    {
        return $this->split($this->scopeConfig->getValue(self::CONFIG_PATH, ScopeInterface::SCOPE_STORE));
    }

    /**
     * @return list<string>
     */
    private function getAllowedCodes(Quote $quote): array
    {
        $productIds = [];
        foreach ($quote->getAllVisibleItems() as $item) {
            $productIds[] = (int)$item->getProductId();
        }

        $storeId = (int)$quote->getStoreId();
        $cacheKey = $storeId . ':' . implode(',', $productIds);
        if (array_key_exists($cacheKey, $this->allowedCodes)) {
            return $this->allowedCodes[$cacheKey];
        }

        $allowed = null;
        foreach ($productIds as $productId) {
            $productCodes = $this->getProductCodes($productId, $storeId);
            $allowed = $allowed === null ? $productCodes : array_values(array_intersect($allowed, $productCodes));
            if ($allowed === []) {
                break;
            }
        }

        $this->allowedCodes[$cacheKey] = $allowed ?? [];

        return $this->allowedCodes[$cacheKey];
    }

    /**
     * @return list<string>
     */
    private function getProductCodes(int $productId, int $storeId): array
    {
        try {
            $value = $this->productResource->getAttributeRawValue($productId, self::ATTRIBUTE_CODE, $storeId);
        } catch (Throwable) {
            return [];
        }

        return $this->split($value);
    }

    /**
     * @return list<string>
     */
    private function split(mixed $value): array
    {
        if (is_array($value)) {
            $value = implode(',', array_filter($value, 'is_scalar'));
        }

        if (false === is_scalar($value)) {
            return [];
        }

        $codes = array_map('trim', explode(',', (string)$value));

        return array_values(array_filter($codes, static fn (string $code): bool => $code !== ''));
    }
}
