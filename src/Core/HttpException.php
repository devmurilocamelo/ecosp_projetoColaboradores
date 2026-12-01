<?php

declare(strict_types=1);

namespace App\Core;

use RuntimeException;

final class HttpException extends RuntimeException
{
    public function __construct(
        private int $status,
        string $message,
        private array $details = []
    ) {
        parent::__construct($message);
    }

    public static function unprocessable(array $details, string $message = 'Dados inválidos.'): self
    {
        return new self(422, $message, $details);
    }

    public function status(): int
    {
        return $this->status;
    }

    public function details(): array
    {
        return $this->details;
    }
}
