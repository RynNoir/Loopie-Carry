<?php

namespace App\Exceptions;

use DomainException;

class InvalidStatusTransition extends DomainException
{
    public static function between(string $from, string $to): self
    {
        return new self("Status tidak bisa diubah dari \"{$from}\" ke \"{$to}\".");
    }
}
