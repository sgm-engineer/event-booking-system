<?php

declare(strict_types=1);

namespace App\Application\Service;

interface PaymentServiceInterface
{
    public function charge(string $userId, int $amount, string $currency): PaymentResult;

    public function refund(string $transactionId): PaymentResult;
}
