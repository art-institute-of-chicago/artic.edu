<?php

namespace Tests\Feature;

use Aic\Hub\Foundation\Testing\FeatureTestCase as BaseTestCase;
use App\Models\VanityRedirect;

class RedirectVanityPathsTest extends BaseTestCase
{
    private function createRedirect(string $path, string $destination): VanityRedirect
    {
        return VanityRedirect::create([
            'path' => $path,
            'destination' => $destination,
            'published' => true,
        ]);
    }

    public function test_redirects_without_query_parameters(): void
    {
        $this->createRedirect('vanity-plain', 'https://www.example.com/landing');

        $this->get('/vanity-plain')->assertRedirect('https://www.example.com/landing');
    }

    public function test_preserves_query_parameters(): void
    {
        $this->createRedirect('vanity-query', 'https://www.example.com/landing');

        $this->get('/vanity-query?utm_source=print&utm_campaign=fall')
            ->assertRedirect('https://www.example.com/landing?utm_campaign=fall&utm_source=print');
    }

    public function test_merges_with_destination_query_parameters(): void
    {
        $this->createRedirect('vanity-merge', 'https://www.example.com/landing?utm_source=billboard#section');

        $this->get('/vanity-merge?utm_source=print&gclid=abc')
            ->assertRedirect('https://www.example.com/landing?gclid=abc&utm_source=billboard#section');
    }
}
