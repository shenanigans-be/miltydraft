<?php

declare(strict_types=1);

namespace App\Http\RequestHandlers;

use App\Http\HtmlDownloadResponse;
use App\Http\HtmlResponse;
use App\Http\HttpResponse;

class HandleDownloadReportRequest extends DraftRequestHandler
{
    public function handle(): HttpResponse
    {
        $draft = $this->loadDraftByUrlId();

        if ($draft == null) {
            return $this->error('Draft not found', 404, true);
        }

        return new HtmlDownloadResponse(
            HtmlResponse::renderTemplate('templates/report.php', ['draft' => $draft]),
            'milty-draft-' . $draft->id . '.html',
        );
    }
}
