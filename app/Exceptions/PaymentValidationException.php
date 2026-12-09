<?php

namespace App\Exceptions;

use RuntimeException;

class PaymentValidationException extends RuntimeException
{
    public string $errorCode;
    public string $title;
    public ?string $suggestion;
    public int $httpStatus;
    public array $meta;

    public function __construct(
        string $errorCode,
        string $title,
        string $message,
        ?string $suggestion = null,
        array $meta = [],
        int $httpStatus = 422
    ) {
        parent::__construct($message);
        $this->errorCode = $errorCode;
        $this->title = $title;
        $this->suggestion = $suggestion;
        $this->meta = $meta;
        $this->httpStatus = $httpStatus;
    }

    public function toResponseArray(): array
    {
        return [
            'success' => false,
            'error_category' => 'payment_rule',
            'error_code' => $this->errorCode,
            'title' => $this->title,
            'error' => $this->getMessage(),
            'message' => $this->getMessage(),
            'suggestion' => $this->suggestion,
            'recommended_option' => $this->meta['recommended_option'] ?? null,
            'meta' => $this->meta,
        ];
    }
}
