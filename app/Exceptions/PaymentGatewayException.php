<?php

namespace App\Exceptions;

use RuntimeException;
use Throwable;

class PaymentGatewayException extends RuntimeException
{
    public string $errorCode;
    public string $title;
    public string $userMessage;
    public ?string $suggestion;
    public int $httpStatus;
    public ?string $technicalDetail;
    public array $meta;

    public function __construct(
        string $errorCode,
        string $title,
        string $userMessage,
        ?string $suggestion = null,
        ?string $technicalDetail = null,
        array $meta = [],
        int $httpStatus = 502,
        ?Throwable $previous = null
    ) {
        $exceptionMessage = $technicalDetail
            ? $userMessage . ' (' . $technicalDetail . ')'
            : $userMessage;

        parent::__construct($exceptionMessage, 0, $previous);
        $this->errorCode = $errorCode;
        $this->title = $title;
        $this->userMessage = $userMessage;
        $this->suggestion = $suggestion;
        $this->technicalDetail = $technicalDetail;
        $this->meta = $meta;
        $this->httpStatus = $httpStatus;
    }

    public function toResponseArray(): array
    {
        return [
            'success' => false,
            'error_category' => 'system_gateway',
            'error_code' => $this->errorCode,
            'title' => $this->title,
            'error' => $this->userMessage,
            'message' => $this->userMessage,
            'suggestion' => $this->suggestion,
            'recommended_option' => $this->meta['recommended_option'] ?? null,
            'meta' => $this->meta,
        ];
    }
}
