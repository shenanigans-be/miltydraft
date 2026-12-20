<?php

declare(strict_types=1);

namespace App\Http;

abstract class HttpResponse
{
    public function __construct(
        public int $code,
    ) {

    }

    abstract public function getBody(): string;
    abstract public function getContentType(): string;

    /**
     * @return array<string, string>
     */
    public function getHeaders(): array
    {
        return [];
    }
}