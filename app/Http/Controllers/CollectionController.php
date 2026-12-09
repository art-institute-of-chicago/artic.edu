<?php

namespace App\Http\Controllers;

use App\Models\Page;
use App\Libraries\Search\CollectionService;
use App\Libraries\SchemaOrg\SchemaMapper;
use App\Models\Hour;

class CollectionController extends BaseScopedController
{
    public const PER_PAGE = 50;

    public const TITLE = 'Discover Art & Artists';

    public const DESCRIPTION = "Discover art by Van Gogh, Picasso, Warhol & more in the Art Institute's collection spanning 5,000 years of creativity.";

    /**
     * Query parameters the collection filters read, allowed on /collection and
     * /collection/categorySearch (see routes/web.php).
     */
    public const QUERY_PARAMS = [
        'angle',
        'artist_ids',
        'artwork_type_id',
        'classification_ids',
        'color',
        'date-end',
        'date-start',
        'department_ids',
        'gallery_ids',
        'has_advanced_imaging',
        'has_educational_resources',
        'has_multimedia',
        'is_deaccessioned',
        'is_on_view',
        'is_public_domain',
        'is_recent_acquisition',
        'material_ids',
        'place_ids',
        'sort_by',
        'style_ids',
        'subject_ids',
        'technique_ids',
        'theme_ids',
    ];

    protected $apiRepository;
    protected $searchRepository;

    /**
     * Implementation for BaseScopedController.
     * This is the beginning for the chain of scoped results
     * The remaining scopes are applied following the $scopes
     * array defined at the controller
     *
     */
    protected function beginOfAssociationChain()
    {
        // Define base entity
        $collectionService = new CollectionService();

        // Implement default filters and scopes
        $collectionService->resources(['artworks'])
            ->allAggregations(request()->route('categoryName'), request()->get('categoryQuery'))
            ->forceEndpoint('search');

        if (request('is_deaccessioned')) {
            $collectionService->resources(['deaccessions'])->sortBy('deaccession');
        }

        return $collectionService;
    }

    /**
     * The collection search index is a CollectionPage describing the museum's
     * browsable collection; the global WebSite SearchAction still applies.
     */
    protected function jsonLdDefinition(mixed $model): array
    {
        return array_merge(
            parent::jsonLdDefinition($model),
            [
                '@type' => 'CollectionPage',
                'inLanguage' => SchemaMapper::inLanguage(),
                'name' => self::TITLE,
                'url' => route('collection'),
                'description' => self::DESCRIPTION,
                'isPartOf' => SchemaMapper::siteRef(),
            ]
        );
    }

    public function index()
    {
        // WEB-1287: Redirect some common boolean filters
        if (
            in_array(strtolower(request('q')), [
            'cc0',
            'public domain',
            'creative commons',
            ])
        ) {
            return redirect(route('collection', ['is_public_domain' => 1]));
        }

        $collection = $this->collection()->perPage(static::PER_PAGE)->results();

        // If first artwork accession number matches search query, redirect to artwork page
        if ($collection->count()) {
            $artwork = $collection->first();

            if ($artwork->main_reference_number == request('q')) {
                return redirect(route('artworks.show', $artwork));
            }
        }

        $page = Page::forType('Art and Ideas')->with('apiElements')->first();
        $filters = $this->collection()->generateFilters();
        $activeFilters = $this->collection()->activeFilters();

        if ($activeFilters->count()) {
            $titles = $activeFilters->pluck('label')->all();
            $titles[] = request('page') ? 'Page ' . request('page') : null;
            $titles = array_filter($titles);
            $this->seo->setTitle(implode(', ', $titles));
        } else {
            $titles = array_filter([
                self::TITLE,
                request('page') ? 'Page ' . request('page') : null,
            ]);
            $this->seo->setTitle(implode(', ', $titles));
        }

        if ($collection->count()) {
            // Use first image of results as the social image
            $artwork = $collection->first();
            $this->seo->setImage($artwork->imageFront('hero'));
        } else {
            // Otherwise, fall back to La Grande Jatte as social image
            $this->seo->image = rtrim(config('app.url'), '/') . '/iiif/2/4eddcf49-3efd-d993-fb1a-75d7e7d5b5a1/full/843,/0/default.jpg';
            $this->seo->width = 1200;
            $this->seo->height = 799;
        }

        $description = self::DESCRIPTION;

        if (request('q')) {
            $description = 'You searched for: ' . request('q') . '. ' . $description;
        }

        $this->seo->setDescription($description);
        $this->seo->nofollow = $this->setNofollowMeta();
        $this->seo->noindex = $this->setNofollowMeta();

        $featuredItems = $page->getRelatedWithApiModels(
            'featured_items',
            [],
            [
                'articles' => false,
                'experiences' => false
            ]
        );

        $page = Page::forType('Art and Ideas')->with('apiElements')->first();
        $filters = $this->collection()->generateFilters();
        $activeFilters = $this->collection()->activeFilters();

        if ($featuredItems->count()) {
            $featuredItemsHero = $featuredItems->shift();
        }

        $this->addJsonLd((object) ['title' => self::TITLE]);

        return view('site.collection.index', [
            'primaryNavCurrent' => 'collection',
            'page' => $page,
            'artworks' => $collection,
            'filterCategories' => $filters,
            'activeFilters' => $activeFilters,
            'hasAnyFilter' => $this->hasAnyScope(),
            'featuredItemsHero' => $featuredItemsHero ?? null,
            'featuredItems' => $featuredItems ?? null,
            'hour' => Hour::today()->first(),
        ]);
    }

    /**
     * Endpoint to search within filters.
     * To perform this we hit the same collection endpoint (with no results)
     * and then build filters from the returned aggregations.
     */
    public function categorySearch($category)
    {
        // Search through the facets including current parameters. Get only aggregations.
        $collection = $this->collection()->results(0);
        $filters = $this->collection()->generateFilters();

        // Get the correct aggregation
        $list = $filters->where('aggregation', $category)->first();

        // Print just those links
        $view['html'] = view('site.collection._filtersItems', [
            'links' => ($list && !empty($list['list']) ? $list['list'] : [])
        ])->render();

        return $view;
    }

    public function autocomplete()
    {
        // Collection autocomplete is just text.
        // So we use a raw query directly.
        $results = \App\Models\Api\Search::search(request('q'))
            ->forceEndpoint('autocomplete')
            ->resources(['artworks', 'agents'])
            ->getRaw();

        return response()->json($results, 200);
    }

    /**
     * If you have more than 1 filter, or more than 1 option selected
     * on the same filter add a nofollow flag. (only 1 possible option selected)
     *
     */
    protected function setNofollowMeta()
    {
        if (request('q')) {
            return true;
        }

        $count = count(request()->input());

        if ($count > 1) {
            return true;
        }

        if ($count == 1) {
            // If there's only one selected filter, check if it has more than one active element
            $input = request()->input();

            if (count(explode(';', array_shift($input))) > 1) {
                return true;
            }
        }
    }
}
