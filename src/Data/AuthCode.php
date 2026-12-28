<?php

declare(strict_types=1);

namespace Sensson\Enom\Data;

use SensitiveParameter;
use Spatie\LaravelData\Data;

class AuthCode extends Data
{
    public function __construct(
        public string $sld,
        public string $tld,
        #[SensitiveParameter] public string $code,
    ) {
        //
    }

    public function name(): string
    {
        return "{$this->sld}.{$this->tld}";
    }
}
