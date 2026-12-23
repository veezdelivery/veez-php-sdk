<?php

namespace VeezDelivery;

/**
 * Excepción estructurada para respuestas HTTP >= 400 de la API REST de VeezDelivery.
 */
class VeezApiException extends \RuntimeException {
    private int $statusCode;
    private string $errorCode;
    private ?array $details;
    private ?string $requestId;

    public function __construct(
        string $message,
        int $statusCode,
        string $errorCode = 'API_ERROR',
        ?array $details = null,
        ?string $requestId = null,
        ?\Throwable $previous = null
    ) {
        parent::__construct($message, $statusCode, $previous);
        $this->statusCode = $statusCode;
        $this->errorCode = $errorCode;
        $this->details = $details;
        $this->requestId = $requestId;
    }

    public function getStatusCode(): int {
        return $this->statusCode;
    }

    public function getErrorCode(): string {
        return $this->errorCode;
    }

    public function getDetails(): ?array {
        return $this->details;
    }

    public function getRequestId(): ?string {
        return $this->requestId;
    }
}
