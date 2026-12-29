<?php

namespace Tests\Feature;

use Aic\Hub\Foundation\Testing\FeatureTestCase as BaseTestCase;
use Aic\Hub\Foundation\Testing\MockApi;
use App\Models\Page;
use GuzzleHttp\Psr7\Response;

class CollectionThemeFilterTest extends BaseTestCase
{
    use MockApi;

    public function setUp(): void
    {
        parent::setUp();

        Page::firstOrCreate(['type' => 2], [
            'position' => 2,
            'published' => 1,
            'title' => 'Art & Artists',
        ]);
    }

    public function test_theme_filter_matches_category_id(): void
    {
        $this->mockCollectionRequest('PC-831', [$this->mockApiSearchResponse()]);

        $terms = $this->searchTerms();

        $this->assertContains(['category_ids' => 'PC-831'], $terms);
        $this->assertNotContains(['category_titles.keyword' => 'PC-831'], $terms);
    }

    public function test_theme_filter_resolves_category_title(): void
    {
        $term = new class {
            public function toArray(): array
            {
                return ['id' => 'PC-831', 'title' => 'Essentials'];
            }
        };

        $this->mockCollectionRequest('Essentials', [
            $this->mockApiSearchResponse([$term]),
            $this->mockApiSearchResponse(),
        ]);

        $terms = $this->searchTerms();
        $titleTerms = $this->searchTerms(0);

        $this->assertContains(['category_ids' => 'PC-831'], $terms);
        $this->assertContains(['title.keyword' => 'Essentials'], $titleTerms);
        $this->assertContains(['subtype' => 'theme'], $titleTerms);
    }

    private function mockCollectionRequest(string $value, array $searchResponses): void
    {
        $this->addMockApiResponses($searchResponses);
        $this->addMockApiResponses(new Response(404, [], json_encode(['error' => 'Not found'])));

        $this->get(route('collection', ['theme_ids' => $value]))->assertOk();
    }

    private function searchTerms(?int $searchIndex = null): array
    {
        $searchRequests = collect($this->transactions)
            ->pluck('request')
            ->filter(fn ($request) => $request->getUri()->getPath() === '/api/v1/search')
            ->values();

        $request = $searchIndex === null ? $searchRequests->last() : $searchRequests->get($searchIndex);
        $body = json_decode($request->getBody()->getContents(), true);

        $terms = [];
        $this->collectTermClauses($body, $terms);

        return $terms;
    }

    private function collectTermClauses($node, array &$terms): void
    {
        if (!is_array($node)) {
            return;
        }

        if (isset($node['term']) && is_array($node['term'])) {
            $terms[] = $node['term'];
        }

        foreach ($node as $child) {
            $this->collectTermClauses($child, $terms);
        }
    }
}
