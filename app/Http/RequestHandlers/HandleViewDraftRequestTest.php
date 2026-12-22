<?php

declare(strict_types=1);

namespace App\Http\RequestHandlers;

use App\Http\HtmlResponse;
use App\Http\HttpRequest;
use App\Testing\RequestHandlerTestCase;
use App\Testing\UsesTestDraft;
use PHPUnit\Framework\Attributes\Test;

class HandleViewDraftRequestTest extends RequestHandlerTestCase
{
    use UsesTestDraft;

    protected string $requestHandlerClass = HandleViewDraftRequest::class;

    #[Test]
    public function itIsConfiguredAsRouteHandler(): void
    {
        $this->assertIsConfiguredAsHandlerForRoute('/d/123');
    }

    #[Test]
    public function itCanFetchDraft(): void
    {
        $handler = new HandleViewDraftRequest(new HttpRequest([], ['id' => $this->testDraft->id], []));

        $response = $handler->handle();

        $this->assertSame(200, $response->code);
        $this->assertNotSame(HtmlResponse::CONTENT_TYPE, $response->code);
    }

    #[Test]
    public function itLinksToTheReport(): void
    {
        $html = $this->handleRequest(['id' => $this->testDraft->id])->getBody();

        $this->assertStringContainsString('d/' . $this->testDraft->id . '/report"', $html);
        $this->assertStringContainsString('Download a report of this draft', $html);
    }

    private function viewDraftCreatedOn(\DateTimeImmutable $createdOn): string
    {
        // the date is part of the id, so replace the regular test draft (and have that one cleaned up instead)
        app()->repository->delete($this->testDraft->id);
        $this->testDraft->id = $createdOn->format('Ymd') . '_' . bin2hex(random_bytes(8));
        app()->repository->save($this->testDraft);

        return $this->handleRequest(['id' => $this->testDraft->id])->getBody();
    }

    #[Test]
    public function itWarnsThatOldDraftsWillBeDeleted(): void
    {
        $createdOn = new \DateTimeImmutable('today -19 months');

        $html = $this->viewDraftCreatedOn($createdOn);

        $this->assertStringContainsString('class="deletion-warning"', $html);
        $this->assertStringContainsString($createdOn->modify('+2 years')->format('F j, Y'), $html);
        $this->assertStringContainsString('d/' . $this->testDraft->id . '/report">Download a report</a>', $html);
    }

    #[Test]
    public function itDoesntWarnAboutRecentDrafts(): void
    {
        $html = $this->viewDraftCreatedOn(new \DateTimeImmutable('today -17 months'));

        $this->assertStringNotContainsString('deletion-warning', $html);
    }

    #[Test]
    public function itShowsAnErrorPageWhenDraftIsNotFound(): void
    {
        $handler = new HandleViewDraftRequest(new HttpRequest([], ['id' => '123'], []));
        $response = $handler->handle();

        $this->assertSame(404, $response->code);
        $this->assertNotSame(HtmlResponse::CONTENT_TYPE, $response->code);
    }

}