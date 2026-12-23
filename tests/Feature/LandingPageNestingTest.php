<?php

namespace Tests\Feature;

use Aic\Hub\Foundation\Testing\FeatureTestCase as BaseTestCase;
use App\Models\GenericPage;
use App\Models\LandingPage;
use App\Repositories\LandingPageRepository;
use Illuminate\Support\Facades\DB;

class LandingPageNestingTest extends BaseTestCase
{
    private function createLandingPage(string $title, array $attributes = []): LandingPage
    {
        return LandingPage::factory()->published()->create(array_merge([
            'type_id' => 99,
            'title' => $title,
            'position' => 1,
        ], $attributes));
    }

    /**
     * @return array{0: LandingPage, 1: LandingPage}
     */
    private function createNestedLandingPages(): array
    {
        $parent = $this->createLandingPage('Nesting Parent Page', ['position' => 1]);
        $child = $this->createLandingPage('Nesting Child Page', ['position' => 2]);

        $child->appendToNode($parent)->save();
        $child->refresh();

        return [$parent, $child];
    }

    public function test_child_landing_page_url_includes_ancestor_slug(): void
    {
        [$parent, $child] = $this->createNestedLandingPages();

        $this->assertSame($parent->id, $child->parent_id);
        $this->assertSame('/' . $parent->slug . '/' . $child->slug, $child->url);
    }

    public function test_nested_landing_path_renders_landing_page_view(): void
    {
        [$parent, $child] = $this->createNestedLandingPages();

        $response = $this->get('/' . $parent->slug . '/' . $child->slug);

        $response->assertOk();
        $response->assertViewIs('site.landingPageDetail');
    }

    public function test_nested_landing_page_redirects_from_id_route_to_canonical_path(): void
    {
        [$parent, $child] = $this->createNestedLandingPages();

        $response = $this->get(route('landingPages.show', ['id' => $child->id]));

        $response->assertStatus(301);
        $response->assertRedirect(route('pages.slug', ['slug' => $parent->slug . '/' . $child->slug]));
    }

    public function test_generic_page_wins_for_nested_path_that_shares_root_landing_slug(): void
    {
        $landingPage = $this->createLandingPage('Visit');
        $this->assertSame('visit', $landingPage->slug);

        $genericPage = GenericPage::factory()->published()->create([
            'title' => 'Visit',
            'position' => 1,
        ]);
        $this->assertSame('visit', $genericPage->slug);

        $this->get('/visit')->assertOk()->assertViewIs('site.landingPageDetail');

        $response = $this->get('/about/visit');

        $response->assertOk();
        $response->assertViewIs('site.genericPage.show');
    }

    public function test_save_tree_from_ids_moves_landing_page_under_parent(): void
    {
        $parent = $this->createLandingPage('Nesting Tree Parent', ['position' => 1]);
        $child = $this->createLandingPage('Nesting Tree Child', ['position' => 2]);

        LandingPage::saveTreeFromIds([
            [
                'id' => $parent->id,
                'children' => [
                    [
                        'id' => $child->id,
                        'children' => [],
                    ],
                ],
            ],
        ]);

        $child->refresh();

        $this->assertSame($parent->id, $child->parent_id);
        $this->assertSame('/' . $parent->slug . '/' . $child->slug, $child->url);
    }

    public function test_creating_landing_page_with_parent_id_attaches_to_tree_and_url(): void
    {
        $parent = $this->createLandingPage('Nesting Create Parent', ['position' => 1]);

        $child = LandingPage::factory()->published()->create([
            'type_id' => 99,
            'title' => 'Nesting Create Child',
            'position' => 2,
            'parent_id' => $parent->id,
        ]);

        $child->refresh();
        $parent->refresh();

        $this->assertSame($parent->id, $child->parent_id);
        $this->assertLessThan($parent->_rgt, $child->_lft);
        $this->assertGreaterThan($parent->_lft, $child->_rgt);
        $this->assertSame('/' . $parent->slug . '/' . $child->slug, $child->url);
        $this->assertSame([$parent->slug], $child->ancestors()->defaultOrder()->get()->pluck('slug')->all());
    }

    public function test_repository_create_with_parent_id_attaches_to_tree_and_url(): void
    {
        $parent = $this->createLandingPage('Nesting Repo Parent', ['position' => 1]);

        $repository = new LandingPageRepository(new LandingPage());
        $child = $repository->create([
            'type_id' => 99,
            'title' => 'Nesting Repo Child',
            'position' => 2,
            'parent_id' => $parent->id,
            'published' => true,
        ]);

        $child->refresh();

        $this->assertSame($parent->id, $child->parent_id);
        $this->assertSame('/' . $parent->slug . '/' . $child->slug, $child->url);
    }

    public function test_moving_landing_page_with_child_updates_descendant_urls(): void
    {
        $newParent = $this->createLandingPage('Nesting Move New Parent', ['position' => 1]);
        $oldParent = $this->createLandingPage('Nesting Move Old Parent', ['position' => 2]);
        $child = $this->createLandingPage('Nesting Move Child', [
            'position' => 3,
            'parent_id' => $oldParent->id,
        ]);
        $grandchild = $this->createLandingPage('Nesting Move Grandchild', [
            'position' => 4,
            'parent_id' => $child->id,
        ]);

        $this->assertSame('/' . $oldParent->slug . '/' . $child->slug, $child->fresh()->url);

        LandingPage::saveTreeFromIds([
            [
                'id' => $newParent->id,
                'children' => [
                    [
                        'id' => $child->id,
                        'children' => [
                            ['id' => $grandchild->id, 'children' => []],
                        ],
                    ],
                ],
            ],
            ['id' => $oldParent->id, 'children' => []],
        ]);

        $child->refresh();
        $grandchild->refresh();

        $this->assertSame($newParent->id, $child->parent_id);
        $this->assertSame($child->id, $grandchild->parent_id);
        $this->assertSame(
            '/' . $newParent->slug . '/' . $child->slug,
            $child->url
        );
        $this->assertSame(
            '/' . $newParent->slug . '/' . $child->slug . '/' . $grandchild->slug,
            $grandchild->url
        );

        $this->get($grandchild->url)->assertOk()->assertViewIs('site.landingPageDetail');
    }

    public function test_child_url_follows_parent_slug_change(): void
    {
        $parent = $this->createLandingPage('Nesting Rename Parent', ['position' => 1]);
        $child = $this->createLandingPage('Nesting Rename Child', [
            'position' => 2,
            'parent_id' => $parent->id,
        ]);

        $oldParentSlug = $parent->slug;
        $oldChildSlug = $child->slug;

        $parent->title = 'Nesting Renamed Parent';
        $parent->save();
        $parent->refresh();
        $child->refresh();

        $this->assertNotSame($oldParentSlug, $parent->slug);
        $this->assertSame('/' . $parent->slug . '/' . $oldChildSlug, $child->url);
        $this->get('/' . $oldParentSlug . '/' . $oldChildSlug)->assertNotFound();
        $this->get($child->url)->assertOk()->assertViewIs('site.landingPageDetail');
    }

    public function test_backfill_migration_repairs_missing_landing_page_bounds(): void
    {
        $page = $this->createLandingPage('Nesting Broken Bounds', ['position' => 1]);

        DB::table('landing_pages')->where('id', $page->id)->update([
            '_lft' => 0,
            '_rgt' => 0,
            'parent_id' => 1,
        ]);

        $migration = require base_path('database/migrations/2026_12_18_000000_backfill_nested_set_on_landing_pages.php');
        $migration->up();

        $row = DB::table('landing_pages')->where('id', $page->id)->first();

        $this->assertGreaterThan(0, (int) $row->_lft);
        $this->assertGreaterThan((int) $row->_lft, (int) $row->_rgt);
        $this->assertNull($row->parent_id);
    }

    public function test_landing_page_type_falls_back_to_default_when_type_id_is_missing_or_unknown(): void
    {
        $landingPage = new LandingPage();
        $this->assertSame(LandingPage::DEFAULT_TYPE, $landingPage->type);

        $landingPage->setRawAttributes(['type_id' => 12345]);
        $this->assertSame(LandingPage::DEFAULT_TYPE, $landingPage->type);
    }
}
