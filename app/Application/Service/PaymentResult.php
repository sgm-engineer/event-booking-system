<?php

declare(strict_types=1);

namespace App\Application\Service;

final readonly class PaymentResult
{
    private function __construct(
        private bool $successful,
        private ?string $transactionId,
        private ?string $errorMessage
    ) {
    }

    public static function success(string $transactionId): self
    {
        return new self(true, $transactionId, null);
    }

    public static function failure(string $errorMessage): self
    {
        return new self(false, null, $errorMessage);
    }

    public function isSuccessful(): bool
    {
        return $this->successful;
    }

    public function transactionId(): ?string
    {
        return $this->transactionId;
    }

    public function errorMessage(): ?string
    {
        return $this->errorMessage;
    }
}
