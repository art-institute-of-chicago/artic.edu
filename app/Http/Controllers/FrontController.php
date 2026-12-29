<?php

namespace App\Http\Controllers;

use App\Helpers\GtmHelpers;
use App\Helpers\ImageHelpers;
use App\Http\Controllers\Helpers\Seo;
use A17\Twill\Http\Controllers\Front\Controller as BaseController;
use App\Libraries\SchemaOrg\JsonLdManager;
use App\Libraries\SchemaOrg\SchemaMapper;
use App\Models\Api\Exhibition;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\View;
use Illuminate\Database\Eloquent\Relations\Relation;
use App\Models\Hour;
use Carbon\Carbon;

class FrontController extends BaseController
{
    public function __construct()
    {
        parent::__construct();

        $this->seo = new Seo();
        $this->seo->title = config('twill.seo.site_title');
        $this->seo->description = config('twill.seo.site_desc');
        $this->seo->image = config('twill.seo.image');
        $this->seo->width = config('twill.seo.width');
        $this->seo->height = config('twill.seo.height');

        View::share('seo', $this->seo);

        $this->loadSearchTerms();
        $this->loadBaseSeo();
    }

    protected function loadSearchTerms()
    {
        $terms = \App\Models\SearchTerm::ordered()->limit(10)->get();
        View::share('searchTerms', $terms);
    }

    /**
     * Collect the schema.org entity for the given model into the page @graph.
     *
     * The definition is resolved from the page-specific jsonLdDefinition()
     * override merged over the shared defaults. The entity is emitted in the
     * layout's single JSON-LD script tag via JsonLdManager::renderGraphScript(),
     * so this method returns nothing.
     *
     * @param mixed $model The model to map.
     *
     * @return void
     */
    protected function addJsonLd(mixed $model): void
    {
        $manager = app(JsonLdManager::class);
        $manager->addModelEntity($model, $this->jsonLdDefinition($model));

        $customJsonLd = null;

        if (is_object($model)) {
            if ($model instanceof \Illuminate\Database\Eloquent\Model) {
                $customJsonLd = $model->getAttribute('meta_json_ld');
            } elseif (method_exists($model, 'getAugmentedModel')) {
                $augmented = $model->getAugmentedModel();
                $customJsonLd = is_object($augmented) ? $augmented->getAttribute('meta_json_ld') : null;
            } elseif (isset($model->meta_json_ld)) {
                $customJsonLd = $model->meta_json_ld;
            }
        }

        if (is_string($customJsonLd) && trim($customJsonLd) !== '') {
            $manager->addCustomJsonLd($customJsonLd);
        }
    }

    protected function addBreadcrumbs(array $items): void
    {
        app(JsonLdManager::class)->addBreadcrumbs($items);
    }

    /**
     * Shared WebPage defaults merged under every page-specific definition.
     * Controllers override this to provide their own entity definition; the
     * defaults are merged first so page-specific properties win and only
     * need to declare what differs from a plain page.
     *
     * @param mixed $model The model to map.
     *
     * @return array<string, mixed>
     */
    protected function jsonLdDefinition(mixed $model): array
    {
        // Thing-level defaults only. CreativeWork-only properties such as
        // inLanguage and isPartOf are added by the controllers whose types
        // actually support them (Person, Place, Event, ItemList, and
        // Organization do not).
        return [
            '@type' => 'WebPage',
            'name' => static fn ($m) => $m->title ?? $m->name ?? null,
            'description' => SchemaMapper::text('description', 'list_description'),
            'image' => SchemaMapper::heroImage(),
            'url' => static fn () => url()->current(),
        ];
    }

    protected function loadBaseSeo()
    {
        View::share('globalSuffix', 'The Art Institute of Chicago');
    }

    protected function getCanonicalRedirect($canonicalPath)
    {
        if (config('aic.is_preview_mode')) {
            return;
        }
        if (request()->path() == '/') {
            return;
        }

        if (!Str::endsWith(Str::before($canonicalPath, '?'), request()->path())) {
            return redirect($canonicalPath, 301);
        }
        if ($canonicalQuery = parse_url($canonicalPath, PHP_URL_QUERY)) {
            parse_str($canonicalQuery, $canonicalParams);

            $matches = collect($canonicalParams)->every(function ($value, $key) {
                return (string) request()->query($key) === (string) $value;
            });

            if (!$matches) {
                return redirect($canonicalPath, 301);
            }
        }
    }

    /**
     * WEB-2436: For `page-meta-data` events in GTM/GA4. Per discussion:
     *  - Booleans should be 'yes' or 'no'
     *  - Empty string '' is preferred to `null`
     */
    protected function getPageMetaData($item)
    {
        return json_encode(
            GtmHelpers::getTransformedMetaData(
                $this->setPageMetaData($item)
            )
        );
    }
    public function authorize($request)
    {
        $configuredUsername = config('aic.http_username');
        $configuredPassword = config('aic.http_password');

        if (empty($configuredUsername) || empty($configuredPassword)) {
            return abort(500, 'Basic authentication not configured.');
        }

        $authenticationHasPassed = false;
        $username = $request->header('PHP_AUTH_USER', null);
        $password = $request->header('PHP_AUTH_PW', null);

        if ($username && $password) {
            if ($username === $configuredUsername && $password === $configuredPassword) {
                $authenticationHasPassed = true;
            }
        }

        if (!$authenticationHasPassed) {
            return response()->make('Invalid credentials.', 401, ['WWW-Authenticate' => 'Basic']);
        }
    }

    protected function getAutoRelated($item)
    {
        if (!$item) {
            return collect([]);
        }

        $autoRelated = collect($item->related($item))->unique('id')->filter();

        $featuredRelated = $this->getFeatureRelated($item);
        $featuredRelatedIds = $featuredRelated->pluck('id');

        // Remove featured related items from auto related items
        if ($featuredRelatedIds->isNotEmpty()) {
            $autoRelated = $autoRelated->reject(function ($relatedItem) use ($featuredRelatedIds) {
                return ($relatedItem !== null && ($featuredRelatedIds->contains($relatedItem->id) || $featuredRelatedIds->contains($relatedItem->datahub_id)));
            });
        }

        return $autoRelated;
    }

    protected function getFeatureRelated($item)
    {
        if (!$item || !method_exists($item, 'getFeaturedRelated')) {
            return collect([]);
        }

        return collect($item->getFeaturedRelated())->pluck('item');
    }

    public function getAjaxData()
    {
        $request = request()->query('q');

        switch ($request) {
            case 'editorialHeader':
                return $this->getEditorialHeaderData();
            case 'relatedSidebarItems':
                return $this->getRelatedSidebarItemsData();
            case 'loadExhibitionImages':
                return $this->loadExhibitionImages();
            case 'csrfToken':
                return response()->json(['token' => csrf_token()]);
            default:
                return response()->json(['error' => 'Invalid request'], 400);
        }
    }

    protected function getEditorialHeaderData()
    {
        $hour = Hour::today()->first();

        return response()->json([
            'date' => Carbon::now()->format('M d, Y'),
            'hours' => $hour->present()->getTodayStatusWithHours(),
        ]);
    }

    protected function getRelatedSidebarItemsData()
    {
        $apiModels = ['App\\Models\\Api\\Artist', 'App\\Models\\Api\\Artwork', 'App\\Models\\Api\\Exhibition'];

        $modelAlias = request()->query('model');
        $itemModelClass = in_array($modelAlias, $apiModels) ? $modelAlias : Relation::getMorphedModel($modelAlias);

        try {
            $itemModel = app($itemModelClass);
        } catch (\Exception $e) {
            return response()->json(['error' => 'Unable to retrieve model'], 400);
        }

        $itemId = request()->query('id');
        $itemModel->id = $itemId;

        if ((method_exists($itemModel, 'hasAugmentedModel')) && $itemModel->hasAugmentedModel() && $itemModel->getAugmentedModel()) {
            $itemModel = $itemModel->getAugmentedModelClass();
            $item = $itemModel::where('datahub_id', $itemId)->first();
        } else {
            $item = $itemModel->query()->find((int) $itemId);
        }

        if (!$item) {
            return response()->json(['error' => 'Item not found'], 404);
        }

        $view['html'] = view('site.shared._featuredRelated', [
            'item' => $item,
            'autoRelated' => isset($item->toggle_autorelated) && !$item->toggle_autorelated ? $this->getAutoRelated($item) : [],
            'featuredRelated' => $this->getFeatureRelated($item),
        ])->render();

        return $view;
    }

    protected function loadExhibitionImages()
    {
        $exhibitionId = request()->query('id');
        $page = (int) request()->query('page', 1);
        $amount = 50;
        $start = ($page - 1) * $amount;

        $exhibition = Exhibition::query()->find($exhibitionId);

        if ($exhibition) {
            $allImages = collect($exhibition->present()->getHistoryImages());
            $chunk = $allImages->slice($start, $amount);

            if ($chunk->isNotEmpty()) {
                $items = $exhibition->present()->getHistoryImagesForMediaComponent($chunk);

                $imageSettings = [
                    'srcset' => ImageHelpers::SRCSET_WIDTHS_LARGE,
                    'sizes' => ImageHelpers::aic_imageSizes([
                        'xsmall' => '58',
                        'small'  => '28',
                        'medium' => '28',
                        'large'  => '28',
                        'xlarge' => '21',
                    ]),
                ];

                $html = view('site.shared._mediaitems', [
                    'items' => $items,
                    'imageSettings' => $imageSettings
                ])->render();

                return response()->json([
                    'html' => $html,
                    'page' => ($allImages->count() > ($start + $amount)) ? ($page + 1) : null
                ]);
            }
        }

        return response()->json(['html' => '', 'page' => null]);
    }
}
