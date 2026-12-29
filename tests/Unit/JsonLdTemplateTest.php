<?php

namespace Tests\Unit;

use App\Libraries\SchemaOrg\JsonLdTemplate;
use App\Models\LandingPage;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

class JsonLdTemplateTest extends BaseTestCase
{
    /**
     * Prime the Twill slugs relation so URL generation stays DB-free.
     */
    protected function withSlug(\Illuminate\Database\Eloquent\Model $model, string $slug, string $slugClass): \Illuminate\Database\Eloquent\Model
    {
        $slugModel = new $slugClass();
        $slugModel->slug = $slug;
        $slugModel->active = true;
        $slugModel->locale = app()->getLocale();

        $model->setRelation('slugs', collect([$slugModel]));

        return $model;
    }

    protected function landingPageFixture(array $attributes = []): LandingPage
    {
        $landingPage = LandingPage::factory()->withoutParents()->make(array_merge([
            'id' => 141,
            'type_id' => 4, // Visit
            'title' => 'Visit',
            'listing_description' => '<p>Plan your visit to the museum.</p>',
        ], $attributes));

        return $this->withSlug($landingPage, 'visit', \App\Models\Slugs\LandingPageSlug::class);
    }

    public function test_for_model_returns_valid_pretty_json_ld_for_landing_page(): void
    {
        $landingPage = $this->landingPageFixture();

        $template = JsonLdTemplate::forModel($landingPage);

        $this->assertIsString($template);
        $this->assertStringContainsString("\n", $template);

        $decoded = json_decode($template, true);
        $this->assertIsArray($decoded);
        $this->assertSame('WebPage', $decoded['@type'] ?? null);
        $this->assertSame('Visit', $decoded['name'] ?? null);
        $this->assertSame('en', $decoded['inLanguage'] ?? null);
        $this->assertStringContainsString('http://localhost', (string) ($decoded['url'] ?? ''));
    }

    public function test_for_model_forces_app_url_scheme_and_restores_url_generator(): void
    {
        config(['app.url' => 'https://www.example.test']);
        $landingPage = $this->landingPageFixture();

        $template = JsonLdTemplate::forModel($landingPage);
        $decoded = json_decode($template, true);

        // Route domains are bound at boot; the forced scheme derived from
        // config('app.url') still applies to generated URLs.
        $this->assertStringStartsWith('https://', (string) ($decoded['url'] ?? ''));
        $this->assertStringEndsWith('/visit', (string) ($decoded['url'] ?? ''));

        // URL root/scheme are restored afterwards.
        $this->assertSame('http://localhost/check', url('/check'));
    }

    public function test_for_model_returns_null_for_unmapped_model(): void
    {
        $this->assertNull(JsonLdTemplate::forModel(new \stdClass()));
        $this->assertNull(JsonLdTemplate::forModel(null));
    }

    public function test_repository_prefills_template_and_toggle_from_saved_state(): void
    {
        $repository = $this->jsonLdRepositoryDouble();

        $fresh = $this->landingPageFixture();
        $fields = $repository->getFields($fresh, []);
        $this->assertIsString($fields['meta_json_ld']);
        $this->assertSame('WebPage', json_decode($fields['meta_json_ld'], true)['@type']);
        $this->assertFalse($fields['meta_json_ld_enabled']);

        $saved = $this->landingPageFixture(['meta_json_ld' => '{"@type":"WebPage","name":"Saved"}']);
        $fields = $repository->getFields($saved, []);
        $this->assertSame('{"@type":"WebPage","name":"Saved"}', $fields['meta_json_ld']);
        $this->assertTrue($fields['meta_json_ld_enabled']);
    }

    public function test_repository_clears_meta_json_ld_when_toggle_disabled(): void
    {
        $repository = $this->jsonLdRepositoryDouble();
        $model = $this->landingPageFixture();

        $fields = $repository->prepare($model, [
            'meta_json_ld_enabled' => false,
            'meta_json_ld' => '{"@type":"WebPage"}',
        ]);

        $this->assertNull($fields['meta_json_ld']);
        $this->assertArrayNotHasKey('meta_json_ld_enabled', $fields);

        $fields = $repository->prepare($model, [
            'meta_json_ld_enabled' => true,
            'meta_json_ld' => '{"@type":"WebPage"}',
        ]);
        $this->assertSame('{"@type":"WebPage"}', $fields['meta_json_ld']);

        $fields = $repository->prepare($model, ['title' => 'Unrelated save']);
        $this->assertArrayNotHasKey('meta_json_ld', $fields);
    }

    public function test_repository_ignores_meta_json_ld_for_unauthorized_roles(): void
    {
        $repository = $this->jsonLdRepositoryDouble();
        $model = $this->landingPageFixture();

        $user = new \A17\Twill\Models\User();
        $user->forceFill(['role_id' => \App\Enums\UserRole::Publisher->value]);
        $this->actingAs($user);

        $fields = $repository->getFields($model, []);
        $this->assertArrayNotHasKey('meta_json_ld', $fields);
        $this->assertArrayNotHasKey('meta_json_ld_enabled', $fields);

        $fields = $repository->prepare($model, [
            'meta_json_ld_enabled' => true,
            'meta_json_ld' => '{"@type":"WebPage"}',
            'title' => 'Renamed',
        ]);
        $this->assertArrayNotHasKey('meta_json_ld', $fields);
        $this->assertArrayNotHasKey('meta_json_ld_enabled', $fields);
        $this->assertSame('Renamed', $fields['title']);
    }

    private function jsonLdRepositoryDouble(): object
    {
        return new class {
            use \App\Repositories\Behaviors\HandleMetaJsonLd;

            public function getFields($object, array $fields): array
            {
                return $this->getFormFieldsWithJsonLd($object, $fields);
            }

            public function prepare($object, array $fields): array
            {
                return $this->prepareFieldsBeforeSaveWithJsonLd($object, $fields);
            }
        };
    }

    public function test_can_edit_allows_admin_and_xd_publisher_roles(): void
    {
        $admin = new \A17\Twill\Models\User();
        $admin->forceFill(['role_id' => \App\Enums\UserRole::Admin->value]);
        $this->actingAs($admin);
        $this->assertTrue(JsonLdTemplate::canEdit());

        $publisher = new \A17\Twill\Models\User();
        $publisher->forceFill(['role_id' => \App\Enums\UserRole::Publisher->value]);
        $this->actingAs($publisher);
        $this->assertFalse(JsonLdTemplate::canEdit());

        $xdPublisher = new \A17\Twill\Models\User();
        $xdPublisher->forceFill(['role_id' => \App\Enums\UserRole::XDPublisher->value]);
        $this->actingAs($xdPublisher);
        $this->assertTrue(JsonLdTemplate::canEdit());
    }
}
