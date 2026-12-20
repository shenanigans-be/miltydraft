<?php

declare(strict_types=1);

namespace App\Http;

class HtmlDownloadResponse extends HtmlResponse
{
    public function __construct(
        string $html,
        private readonly string $filename,
    ) {
        parent::__construct($html);
    }

    public function getHeaders(): array
    {
        return [
            'Content-Disposition' => 'attachment; filename="' . $this->filename . '"',
        ];
    }
}
