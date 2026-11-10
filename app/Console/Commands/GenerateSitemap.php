<?php

namespace App\Console\Commands;

use Aic\Hub\Foundation\Library\Api\Models\BaseApiModel;
use App\Helpers\StringHelpers;
use App\Models\Api\Gallery;
use App\Models\Article;
use App\Models\Event;
use App\Models\Exhibition;
use App\Models\PrintedPublication;
use App\Models\Department;
use App\Models\DigitalPublication;
use App\Models\EducatorResource;
use App\Models\Experience;
use App\Models\GenericPage;
use App\Models\Highlight;
use App\Models\LandingPage;
use App\Models\Playlist;
use App\Models\Video;
use App\Models\Behaviors\HasUnlisted;
use App\Repositories\GenericPageRepository;
use App\Repositories\LandingPageRepository;
use App\Repositories\PlaylistRepository;
use Spatie\Sitemap\Sitemap;
use Spatie\Sitemap\Tags\Url;
use Symfony\Component\DomCrawler\Link;
use Symfony\Component\DomCrawler\Crawler as DomCrawler;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Symfony\Component\Console\Output\OutputInterface;

class GenerateSitemap extends Command
{
    protected $signature = 'sitemap:generate';

    protected $description = 'Command to generate a sitemap file';

    private $prefix;

    private $crawlPrefix;

    private $path;

    public function handle()
    {
        $this->prefix = config('sitemap.base_url') ?? config('app.url');
        $this->prefix = rtrim($this->prefix, '/');

        $this->crawlPrefix = config('sitemap.crawl_url') ?? $this->prefix;
        $this->crawlPrefix = rtrim($this->crawlPrefix, '/');

        $this->path = storage_path('app/sitemap.xml');

        $this->warn('Generating new sitemap! Domain is ' . $this->prefix, OutputInterface::VERBOSITY_VERBOSE);
        $sitemap = Sitemap::create();

        $this->info('Gathering hardcoded pages...', OutputInterface::VERBOSITY_VERBOSE);
        $this->addHardcodedPages($sitemap);

        $this->info('Gathering native models...', OutputInterface::VERBOSITY_VERBOSE);
        $this->addNativeModels($sitemap);

        $this->info('Gathering playlists pages...', OutputInterface::VERBOSITY_VERBOSE);
        $this->addPlaylists($sitemap);

        $this->info('Gathering landing pages...', OutputInterface::VERBOSITY_VERBOSE);
        $this->addLandingPages($sitemap);

        $this->info('Gathering generic pages...', OutputInterface::VERBOSITY_VERBOSE);
        $this->addGenericPages($sitemap);

        $this->info('Gathering exhibitions...', OutputInterface::VERBOSITY_VERBOSE);
        $this->addExhibitions($sitemap);

        $this->info('Gathering galleries...', OutputInterface::VERBOSITY_VERBOSE);
        $this->addGalleries($sitemap);

        $this->info('Crawling links on collection landing...', OutputInterface::VERBOSITY_VERBOSE);
        $this->addCollection($sitemap);

        $sitemap->writeToFile($this->path);
        $this->warn('Sitemap saved! See ' . $this->path, OutputInterface::VERBOSITY_VERBOSE);
    }

    /**
     * Add routes for all non-module pages
     * @see `routes/web.php` and the `pages` table for the full list
     */
    private function addHardcodedPages(&$sitemap)
    {
        $this->addRoute($sitemap, 'events', 0.9);
        $this->addRoute($sitemap, 'collection', 0.9);
        $this->addRoute($sitemap, 'articles');
        $this->addRoute($sitemap, 'exhibitions.history', 0.6);
        $this->addRoute($sitemap, 'exhibitions', 1.0);
        $this->addRoute($sitemap, 'exhibitions.upcoming', 0.9);
        $this->addRoute($sitemap, 'about.press');
        $this->addRoute($sitemap, 'about.press.archive', 0.6);
        $this->addRoute($sitemap, 'collection.resources.educator-resources');
    }

    /**
     * Add all playlists
     * @see App\Http\Controllers\Admin\PlaylistController
     */
    private function addPlaylists(&$sitemap)
    {
        $repository = new PlaylistRepository(new Playlist());

        // Depth is included automatically alongside id
        $pages = $repository->published();

        foreach ($pages->cursor() as $page) {
            $firstVideo = $page->videos->first();

            $url = $this->crawlPrefix . route('playlists.videos.show', ['playlist' => $page->id, 'video' => $firstVideo->id, 'slug' => $firstVideo->getSlug()], false);

            // Don't go through the routes on this one
            $this->addUrl($sitemap, $url, 0.8, Url::CHANGE_FREQUENCY_WEEKLY, $page->updated_at);
        }
    }

    /**
     * Add all landing pages
     * @see App\Http\Controllers\Admin\LandingPageController
     */
    private function addLandingPages(&$sitemap)
    {
        $repository = new LandingPageRepository(new LandingPage());

        // Depth is included automatically alongside id
        $pages = $repository->defaultOrder()->published();

        foreach ($pages->cursor() as $page) {
            $url = $page->url;

            if (Str::startsWith($url, 'http')) {
                continue;
            }

            if (!Str::startsWith($url, '/')) {
                $url = '/' . $url;
            }

            // Don't go through the routes on this one
            $this->addUrl($sitemap, $url, 0.8, Url::CHANGE_FREQUENCY_WEEKLY, $page->updated_at);
        }
    }

    /**
     * Add all generic pages
     * @see App\Http\Controllers\Admin\GenericPageController
     */
    private function addGenericPages(&$sitemap)
    {
        $repository = new GenericPageRepository(new GenericPage());

        // Depth is included automatically alongside id
        $pages = $repository->withDepth()->defaultOrder()->published();

        foreach ($pages->cursor() as $page) {
            if ($page->depth > 2) {
                continue;
            }

            $url = $page->url;

            if (Str::startsWith($url, 'http')) {
                continue;
            }

            if (!Str::startsWith($url, '/')) {
                $url = '/' . $url;
            }

            // Don't go through the routes on this one
            $this->addUrl($sitemap, $url, 0.8, Url::CHANGE_FREQUENCY_WEEKLY, $page->updated_at);
        }
    }

    private function addNativeModels(&$sitemap)
    {
        $this->addNativeModel($sitemap, Event::class, 'events.show', 0.8, Url::CHANGE_FREQUENCY_WEEKLY);
        $this->addNativeModel($sitemap, Article::class, 'articles.show', 0.7, Url::CHANGE_FREQUENCY_MONTHLY);
        $this->addNativeModel($sitemap, Highlight::class, 'highlights.show', 0.7, Url::CHANGE_FREQUENCY_MONTHLY);
        $this->addNativeModel($sitemap, Video::class, 'videos.show', 0.7, Url::CHANGE_FREQUENCY_MONTHLY);
        $this->addNativeModel($sitemap, EducatorResource::class, 'collection.resources.educator-resources.show', 0.8, Url::CHANGE_FREQUENCY_WEEKLY);
        $this->addNativeModel($sitemap, Experience::class, 'interactiveFeatures.show', 0.7, Url::CHANGE_FREQUENCY_MONTHLY, function ($entity) {
            return ['slug' => $entity->getSlug()];
        });
        $this->addNativeModel($sitemap, PrintedPublication::class, 'collection.publications.printed-publications.show', 0.7, Url::CHANGE_FREQUENCY_MONTHLY, function ($entity) {
            return ['id' => $entity->id, 'slug' => $entity->getSlug()];
        });
        $this->addNativeModel($sitemap, DigitalPublication::class, 'collection.publications.digital-publications.show', 0.7, Url::CHANGE_FREQUENCY_MONTHLY, function ($entity) {
            return ['id' => $entity->id, 'slug' => $entity->getSlug()];
        });
        $this->addNativeModel($sitemap, Department::class, 'departments.show', 0.8, Url::CHANGE_FREQUENCY_WEEKLY, function ($entity) {
            $apiModel = $entity->getApiModelFilledCached();

            // On a 404 the API client returns the error body (a stdClass), not a model
            if (!$apiModel instanceof BaseApiModel) {
                return null;
            }

            return ['id' => $entity->datahub_id, 'slug' => StringHelpers::getUtf8Slug($apiModel->title)];
        }, ['datahub_id']);
    }

    /**
     * Get links to filters, artworks, and category-terms from /collection
     */
    private function addCollection(&$sitemap)
    {
        $file = $this->crawlPrefix . route('collection', [], false);

        // Cloudflare rejects requests without a user agent
        $response = Http::withHeaders([
            'AIC-User-Agent' => config('app.name') . ' Sitemap Generator/ ' . config('aic.version'),
        ])->get($file);

        if (!$response->successful() || !$html = $response->body()) {
            throw new \Exception('Fetch failed: ' . $file . ' (' . $response->status() . ')');
        }

        $domCrawler = new DomCrawler($html, $file);

        $links = collect($domCrawler->filterXpath('//a')->links())->map(function (Link $link) {
            return $link->getUri();
        })->filter(function (string $url) {
            $path = parse_url($url, PHP_URL_PATH);

            return (
                // Eliminate buggy paths that lead nowhere
                empty(parse_url($url, PHP_URL_FRAGMENT)) && !Str::endsWith($url, '#')
            ) && (
                // Keep links to filters and top artworks
                Str::endsWith($path, 'collection') || strpos($path, 'artworks') !== false
            ) && (
                // ...but don't link to the collection itself
                !Str::endsWith($url, 'collection')
            );
        })->unique()->values()->map(function (string $url) use (&$sitemap) {
            // WEB-2246: Collect last updated times for these pages?
            $this->addUrl($sitemap, $url, 0.8, Url::CHANGE_FREQUENCY_WEEKLY);
        });
    }

    /**
     * TODO: Make the datahub provide this information. For now, we only list augmented exhibitions.
     */
    private function addExhibitions(&$sitemap)
    {
        $this->addNativeModel($sitemap, Exhibition::class, 'exhibitions.show', 0.9, Url::CHANGE_FREQUENCY_WEEKLY, function ($entity) {
            return [
                'id' => $entity->datahub_id,
                'slug' => $entity->slug,
            ];
        }, ['datahub_id']);
    }

    /**
     * Add all galleries from the API
     * @see App\Http\Controllers\GalleryController
     */
    private function addGalleries(&$sitemap)
    {
        $page = 1;

        do {
            // The API caps `limit` at 100
            $galleries = Gallery::query()->paginate(100, ['id', 'title', 'updated_at'], 'page', $page);

            foreach ($galleries as $gallery) {
                $this->addUrl(
                    $sitemap,
                    route('galleries.show', ['id' => $gallery->id, 'slug' => $gallery->titleSlug], false),
                    0.7,
                    Url::CHANGE_FREQUENCY_WEEKLY,
                    $gallery->updated_at ? new \DateTime($gallery->updated_at) : null
                );
            }

            $page++;
        } while ($page <= $galleries->lastPage());
    }

    /**
     * Add a URL by module
     * Anything paginated and CMS-native of format `/resources/{id}/{slug}`
     */
    private function addNativeModel(&$sitemap, string $class, string $route, float $priority = 0.8, string $changeFrequency = Url::CHANGE_FREQUENCY_DAILY, $paramCallback = null, array $additionalFields = [])
    {
        // `id` is always needed for retrieving slugs
        $fields = array_values(array_unique(array_merge($additionalFields, ['id', 'updated_at'])));

        $query = $class::select($fields)
            ->published()
            ->when(
                in_array(HasUnlisted::class, class_uses_recursive($class)),
                fn ($query) => $query->notUnlisted()
            );

        foreach ($query->cursor() as $entity) {
            $params = $paramCallback ? $paramCallback($entity) : [
                'id' => $entity->id,
                'slug' => $entity->slug
            ];

            // Callbacks return null to skip an entity (e.g. its API record is missing)
            if ($params === null) {
                continue;
            }

            $this->addUrl($sitemap, route($route, $params, false), $priority, $changeFrequency, $entity->updated_at);
        }
    }

    /**
     * Add a URL by route
     * Used by addHardcodedPages
     */
    private function addRoute(&$sitemap, string $route, float $priority = 0.8, $changeFrequency = Url::CHANGE_FREQUENCY_DAILY)
    {
        $this->addUrl($sitemap, route($route, [], false), $priority, $changeFrequency);
    }

    /**
     * Add a URL to the sitemap
     * Set everything in one call
     */
    private function addUrl(&$sitemap, string $url, float $priority = 0.8, $changeFrequency = Url::CHANGE_FREQUENCY_DAILY, $lastModified = null)
    {
        $url = URL::create(trim($url, '/'));
        $url->setPriority($priority);
        $url->setChangeFrequency($changeFrequency);

        if ($lastModified) {
            $url->setLastModificationDate($lastModified);
        }

        $this->add($sitemap, $url);
    }

    /**
     * Add to the sitemap
     * Ensures everything is prefixed w/ SITEMAP_BASE_URL
     */
    private function add(&$sitemap, \Spatie\Sitemap\Tags\Url $url)
    {
        $tmpUrl = $url->url ?? $url;

        foreach ([$this->prefix, $this->crawlPrefix] as $prefix) {
            if (substr($tmpUrl, 0, strlen($prefix)) == $prefix) {
                $tmpUrl = substr($tmpUrl, strlen($prefix));
            }
        }

        $tmpUrl = Str::startsWith($tmpUrl, '/') ? $tmpUrl : '/' . $tmpUrl;
        $tmpUrl = $this->prefix . $tmpUrl;

        if (is_string($url)) {
            $url = $tmpUrl;
        } elseif ($url instanceof Url) {
            $url->setUrl($tmpUrl);
        }

        $sitemap->add($url);
    }
}
