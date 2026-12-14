<?php

namespace App\Services\AI;

use RuntimeException;

/** Exception untuk kegagalan konfigurasi, komunikasi, atau format respons AI. */
class AiException extends RuntimeException
{
    public static function friendly(string $message, ?\Throwable $previous = null): self
    {
        return new self($message, 0, $previous);
    }
}
