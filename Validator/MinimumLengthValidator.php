<?php declare(strict_types=1);

namespace LokiCheckout\PayNl\Validator;

use Loki\Components\Component\ComponentInterface;
use Loki\Components\Validator\ValidatorInterface;

class MinimumLengthValidator implements ValidatorInterface
{
    public function __construct(
        private readonly string $errorMessage,
        private readonly int $minimumLength = 8,
        private readonly int $maximumLength = 0,
        private readonly string $pattern = '',
    ) {
    }

    public function validate(mixed $value, ?ComponentInterface $component = null): bool|array
    {
        if (false === is_string($value) && false === is_int($value)) {
            return true;
        }

        $value = trim((string)$value, " \f\n\r\t\v\x00");
        if ($value === '') {
            return true;
        }

        $length = mb_strlen($value);
        if ($length < $this->minimumLength) {
            return [__($this->errorMessage)];
        }

        if ($this->maximumLength > 0 && $length > $this->maximumLength) {
            return [__($this->errorMessage)];
        }

        if ($this->pattern !== '' && preg_match($this->pattern, $value) !== 1) {
            return [__($this->errorMessage)];
        }

        return true;
    }
}
