<?php

namespace App\Services;

final readonly class ScanResult
{
    public const SUCCESS = 'success';

    public const DUPLICATE = 'duplicate';

    public const ERROR = 'error';

    public function __construct(
        public string $status,
        public string $message,
        public ?string $name = null,
    ) {}

    public static function success(string $message, ?string $name = null): self
    {
        return new self(self::SUCCESS, $message, $name);
    }

    public static function duplicate(string $message, ?string $name = null): self
    {
        return new self(self::DUPLICATE, $message, $name);
    }

    public static function error(string $message): self
    {
        return new self(self::ERROR, $message);
    }

    public function ok(): bool
    {
        return $this->status === self::SUCCESS;
    }
}
