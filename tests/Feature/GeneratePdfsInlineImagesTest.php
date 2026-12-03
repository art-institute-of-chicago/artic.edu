<?php

namespace Tests\Feature;

use Aic\Hub\Foundation\Testing\FeatureTestCase as BaseTestCase;
use App\Console\Commands\GeneratePdfs;
use App\Models\DigitalPublication;
use App\Models\DigitalPublicationArticle;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;

class GeneratePdfsInlineImagesTest extends BaseTestCase
{
    // 1x1 transparent PNG
    private const PNG_BASE64 = 'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNkYPhfDwAChwGA60e6kgAAAABJRU5ErkJggg==';

    private string $baseUrl;

    protected function setUp(): void
    {
        parent::setUp();
        $this->baseUrl = rtrim(config('app.url'), '/');
    }

    public function test_image_requests_send_aic_user_agent_header(): void
    {
        $article = DigitalPublicationArticle::factory()
            ->published()
            ->for(DigitalPublication::factory()->published())
            ->create();
        Http::fake([
            '*/test-image.png' => Http::response(base64_decode(self::PNG_BASE64), 200, ['Content-Type' => 'image/png']),
            '*' => Http::response("<html><body><img src=\"{$this->baseUrl}/test-image.png\"></body></html>"),
        ]);

        $this->artisan('pdfs:generate-one', [
            'model' => DigitalPublicationArticle::class,
            'id' => $article->id,
        ])->assertSuccessful();

        Http::assertSent(function (Request $request) {
            return $request->url() === "{$this->baseUrl}/test-image.png"
                && str_contains($request->header('AIC-User-Agent')[0] ?? '', 'PDFs');
        });
    }

    public function test_same_site_images_are_inlined(): void
    {
        Http::fake([
            '*' => Http::response(base64_decode(self::PNG_BASE64), 200, ['Content-Type' => 'image/png; charset=binary']),
        ]);
        $dataUri = 'data:image/png;base64,' . self::PNG_BASE64;

        $html = $this->inlineImages(
            "<img src=\"{$this->baseUrl}/a.png\">"
            . "<img alt='x' src='/b.png'>"
            . '<img src="https://example.com/c.png">'
        );

        $this->assertStringContainsString("<img src=\"$dataUri\">", $html);
        $this->assertStringContainsString("<img alt='x' src='$dataUri'>", $html);
        $this->assertStringContainsString('<img src="https://example.com/c.png">', $html);
        Http::assertSentCount(2);
    }

    public function test_repeated_images_are_fetched_once(): void
    {
        Http::fake([
            '*' => Http::response(base64_decode(self::PNG_BASE64), 200, ['Content-Type' => 'image/png']),
        ]);

        $this->inlineImages(str_repeat("<img src=\"{$this->baseUrl}/a.png\">", 3));

        Http::assertSentCount(1);
    }

    public function test_failed_images_are_left_for_prince(): void
    {
        Http::fake([
            '*' => Http::response('Not found', 404),
        ]);
        $original = "<img src=\"{$this->baseUrl}/missing.png\">";

        $this->assertEquals($original, $this->inlineImages($original));
    }

    private function inlineImages(string $html): string
    {
        $command = new class () extends GeneratePdfs {
            public function callInlineImages(PendingRequest $client, string $html, string $baseUrl): string
            {
                return $this->inlineImages($client, $html, $baseUrl);
            }
        };
        $client = Http::withHeaders(['AIC-User-Agent' => 'Test PDFs/1.0'])->retry(3, 0);

        return $command->callInlineImages($client, $html, $this->baseUrl);
    }
}
