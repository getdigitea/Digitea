<?php
declare(strict_types=1);

namespace Digitea\Licensing;

final class DigiteaError extends \RuntimeException
{
    public function __construct(
        public readonly string $errorCode,
        string $message,
        public readonly ?int $status = null,
        public readonly mixed $details = null,
    ) {
        parent::__construct($message);
    }
}
