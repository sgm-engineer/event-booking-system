<?php

declare(strict_types=1);

namespace App\Infrastructure\Payment;

use App\Application\Service\PaymentResult;
use App\Application\Service\PaymentServiceInterface;

final class MockPaymentGateway implements PaymentServiceInterface
{
    private bool $shouldFail = false;
    private string $failureMessage = 'Payment failed';

    public function charge(string $userId, int $amount, string $currency): PaymentResult
    {
        if ($this->shouldFail) {
            return PaymentResult::failure($this->failureMessage);
        }

        $transactionId = sprintf('txn_%s_%d', uniqid(), time());

        return PaymentResult::success($transactionId);
    }

    public function refund(string $transactionId): PaymentResult
    {
        if ($this->shouldFail) {
            return PaymentResult::failure($this->failureMessage);
        }

        return PaymentResult::success($transactionId);
    }

    public function setFailure(bool $shouldFail, string $message = 'Payment failed'): void
    {
        $this->shouldFail = $shouldFail;
        $this->failureMessage = $message;
    }
}
