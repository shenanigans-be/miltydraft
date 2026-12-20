<?php

declare(strict_types=1);

namespace App\Http\RequestHandlers;

use App\Draft\Draft;
use App\Draft\Player;
use App\Http\HttpResponse;
use App\Testing\RequestHandlerTestCase;
use App\Testing\TestDrafts;
use App\Testing\UsesTestDraft;
use PHPUnit\Framework\Attributes\DataProviderExternal;
use PHPUnit\Framework\Attributes\Test;

class HandleDownloadReportRequestTest extends RequestHandlerTestCase
{
    use UsesTestDraft;

    protected string $requestHandlerClass = HandleDownloadReportRequest::class;

    private function downloadReport(Draft $draft): HttpResponse
    {
        // use the id of the test draft, so it's cleaned up afterwards
        $draft->id = $this->testDraft->id;
        app()->repository->save($draft);

        return $this->handleRequest(['id' => $draft->id]);
    }

    #[Test]
    public function itIsConfiguredAsRouteHandler(): void
    {
        $this->assertIsConfiguredAsHandlerForRoute('/d/123/report');
    }

    #[Test]
    public function itShowsAnErrorPageWhenDraftIsNotFound(): void
    {
        $this->assertResponseNotFound($this->handleRequest(['id' => '123']));
    }

    #[Test]
    public function itIsADownload(): void
    {
        $response = $this->handleRequest(['id' => $this->testDraft->id]);

        $this->assertResponseOk($response);
        $this->assertResponseHtml($response);
        $this->assertSame(
            ['Content-Disposition' => 'attachment; filename="milty-draft-' . $this->testDraft->id . '.html"'],
            $response->getHeaders(),
        );
    }

    #[Test]
    #[DataProviderExternal(TestDrafts::class, 'provideTestDrafts')]
    public function itContainsEverythingThatHappened($data): void
    {
        $draft = Draft::fromJson($data);

        $html = $this->downloadReport($draft)->getBody();

        $this->assertStringContainsString((string) $draft->settings->name, $html);
        $this->assertStringContainsString((string) $draft->settings->seed->getValue(), $html);
        foreach ($draft->factionPool as $faction) {
            $this->assertStringContainsString('>' . esc($faction->name) . '</li>', $html);
        }
        foreach ($draft->log as $pick) {
            $this->assertStringContainsString(
                '<strong>' . $draft->playerById($pick->playerId)->name . '</strong> picked <strong>' . esc($pick->description()) . '</strong>',
                $html,
            );
        }
    }

    #[Test]
    public function itDoesntContainSecrets(): void
    {
        $html = $this->handleRequest(['id' => $this->testDraft->id])->getBody();

        $this->assertStringNotContainsString($this->testDraft->secrets->adminSecret, $html);
    }

    #[Test]
    public function itEscapesPlayerNames(): void
    {
        $player = array_values($this->testDraft->players)[0];
        $this->testDraft->updatePlayerData(new Player($player->id, '<script>alert(1)</script>'));

        $html = $this->downloadReport($this->testDraft)->getBody();

        $this->assertStringNotContainsString('<script>alert(1)', $html);
        $this->assertStringContainsString('&lt;script&gt;alert(1)', $html);
    }
}
