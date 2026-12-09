<?php

use App\Http\Controllers\ArticleController;
use App\Http\Controllers\ArtistController;
use App\Http\Controllers\ArtworkController;
use App\Http\Controllers\AuthorController;
use App\Http\Controllers\CollectionController;
use App\Http\Controllers\DepartmentController;
use App\Http\Controllers\DigitalExplorerController;
use App\Http\Controllers\DigitalPublicationArticleController;
use App\Http\Controllers\DigitalPublicationsController;
use App\Http\Controllers\EducatorResourcesController;
use App\Http\Controllers\EventsController;
use App\Http\Controllers\ExhibitionHistoryController;
use App\Http\Controllers\ExhibitionPressRoomController;
use App\Http\Controllers\ExhibitionsController;
use App\Http\Controllers\Forms\EducatorAdmissionController;
use App\Http\Controllers\Forms\EmailSubscriptionsController;
use App\Http\Controllers\Forms\FilmingAndPhotoShootProposalController;
use App\Http\Controllers\FrontController;
use App\Http\Controllers\GalleryController;
use App\Http\Controllers\GenericPagesController;
use App\Http\Controllers\HighlightsController;
use App\Http\Controllers\InteractiveFeatureExperiencesController;
use App\Http\Controllers\LandingPagesController;
use App\Http\Controllers\MagazineIssueController;
use App\Http\Controllers\MiradorController;
use App\Http\Controllers\MyMuseumTourController;
use App\Http\Controllers\OAuthController;
use App\Http\Controllers\PlaylistController;
use App\Http\Controllers\PlaylistVideoController;
use App\Http\Controllers\PressReleasesController;
use App\Http\Controllers\PreviewController;
use App\Http\Controllers\PrintedPublicationsController;
use App\Http\Controllers\RobotsController;
use App\Http\Controllers\SearchController;
use App\Http\Controllers\ShortsController;
use App\Http\Controllers\SubscribeController;
use App\Http\Controllers\VideoController;
use App\Http\Middleware\SanitizeQueryParameters;
use Illuminate\Support\Facades\Route;

Route::get('p/{hash}', [PreviewController::class, 'show'])->name('previewLink');

Route::group([
    'middleware' => [SanitizeQueryParameters::class],
    'allowed_query_params' => [
        'iss',
        'code',
        'scope',
    ]
], function () {
    Route::get('/google-oauth', [OAuthController::class, 'google'])->name('google-oauth');
});

Route::get('/exhibitions/waitTime/{id}/{slug?}/{variation?}', [ExhibitionsController::class, 'waitTime'])
    ->whereNumber('id')
    ->name('exhibitions.waitTime');

Route::get('/artworks/recentlyViewed', [ArtworkController::class, 'recentlyViewed'])->name('artworks.recentlyViewed');
Route::get('/artworks/clearRecentlyViewed', [ArtworkController::class, 'clearRecentlyViewed'])->name('artworks.clearRecentlyViewed');
Route::get('/artworks/addRecentlyViewed/{id}/{slug?}', [ArtworkController::class, 'addRecentlyViewed'])
    ->whereNumber('id')
    ->name('artworks.addRecentlyViewed');

Route::post('/educators/visit-on-my-own/educator-admission-request', [EducatorAdmissionController::class, 'store'])->name('forms.educator-admission-request.store');
Route::post('/press/filming-policy/filming-photo-shoot-proposal-form', [FilmingAndPhotoShootProposalController::class, 'store'])->name('forms.filming-proposal.store');

// Email subscriptions request
Route::group([
    'middleware' => [SanitizeQueryParameters::class],
    'allowed_query_params' => [
        'e',
        'unsubscribe',
    ]
], function () {
    Route::get('/email-subscriptions', [EmailSubscriptionsController::class, 'index'])->name('forms.email-subscriptions');
});

Route::post('/email-subscriptions', [EmailSubscriptionsController::class, 'store'])->name('forms.email-subscriptions.store');

// Form pages render a CSRF token and read validation errors from the session
Route::get('/educators/visit-on-my-own/educator-admission-request', [EducatorAdmissionController::class, 'index'])->name('forms.educator-admission-request');
Route::get('/educators/visit-on-my-own/educator-admission-request/thanks', [EducatorAdmissionController::class, 'thanks'])->name('forms.educator-admission-request.thanks');
Route::get('/press/filming-policy/filming-photo-shoot-proposal-form', [FilmingAndPhotoShootProposalController::class, 'index'])->name('forms.filming-proposal');
Route::get('/press/filming-policy/filming-photo-shoot-proposal-form/thanks', [FilmingAndPhotoShootProposalController::class, 'thanks'])->name('forms.filming-proposal.thanks');
Route::get('/email-subscriptions/thanks', [EmailSubscriptionsController::class, 'thanks'])->name('forms.email-subscriptions.thanks');

// Newsletter subscription
Route::post('/subscribe', [SubscribeController::class, 'store'])->name('subscribe');

// Issues the CSRF token for pages served from the edge cache (see refreshCsrfToken.js)
Route::group([
    'middleware' => [SanitizeQueryParameters::class],
    'allowed_query_params' => [
        'id',
        'model',
    ]
], function () {
    Route::get('/ajaxData', [FrontController::class, 'getAjaxData'])->name('ajaxData');
});

// Behind basic authentication, so it must never be cached publicly
Route::get('/press/art-institute-images', [GenericPagesController::class, 'show'])
    ->defaults('slug', 'press/art-institute-images');


// Group: Excludes the 'sessionless' middleware group (see bootstrap/app.php) so no
// Set-Cookie header is sent. The CSRF token embedded in the shared layout is
// refreshed client-side (see refreshCsrfToken.js).
Route::middleware('cache.headers:public;max_age=120')
    ->withoutMiddleware('sessionless')
    ->group(function () {

        Route::get('/robots.txt', [RobotsController::class, 'index'])->name('robots-txt');

        // Landing Page
        Route::get('/', [LandingPagesController::class, 'slugHome'])
            ->name('home');
        Route::group([
            'middleware' => [SanitizeQueryParameters::class],
            'allowed_query_params' => [
                'filter',
                'sort',
            ]
        ], function () {
            Route::get('/landingpages/{id}/{slug?}', [LandingPagesController::class, 'show'])
                ->whereNumber('id')
                ->name('landingPages.show');
        });

        // Collection routes
        Route::group([
            'middleware' => [SanitizeQueryParameters::class],
            'allowed_query_params' => [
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
                'page',
                'place_ids',
                'q',
                'sort_by',
                'style_ids',
                'subject_ids',
                'technique_ids',
                'theme_ids',
                // Checking to see if these are used by marketing
                // 'utm',
                // 'utm_campaign',
                // 'utm_content',
                // 'utm_medium',
                // 'utm_source',
                // 'utm_term',
            ]
        ], function () {
            Route::get('/collection', [CollectionController::class, 'index'])->name('collection');
        });
        /*Route::get('/collection/autocomplete', [CollectionController::class, 'autocomplete'])->name('collection.autocomplete');
        Route::get('/collection/autocomplete', function(){
        return redirect('//api.artic.edu/api/v1/autocomplete?q='.request('q'));
        })->name('collection.autocomplete');
        */
        Route::group([
            'domain' => config('api.public_uri'),
        ], function () {
            Route::get('api/v1/msuggest')->name('collection.autocomplete');
        });

        Route::group([
            'middleware' => [SanitizeQueryParameters::class],
            'allowed_query_params' => [
                'categoryQuery',
            ]
        ], function () {
            Route::get('/collection/categorySearch/{categoryName}', [CollectionController::class, 'categorySearch'])->name('collection.categorySearch');
        });

        // Collection Publications Printed Publications
        Route::get('/print-publications', [PrintedPublicationsController::class, 'index'])->name('collection.publications.printed-publications');
        Route::get('/print-publications/{id}/{slug?}', [PrintedPublicationsController::class, 'show'])
            ->whereNumber('id')
            ->name('collection.publications.printed-publications.show');
        // Collection Publications Digital Publications
        Route::get('/digital-publications', [DigitalPublicationsController::class, 'index'])->name('collection.publications.digital-publications');
        Route::get('/digital-publications/{id}/{slug?}', [DigitalPublicationsController::class, 'show'])
            ->whereNumber('id')
            ->name('collection.publications.digital-publications.show');
        Route::get('/digital-publications/{id}/{slug?}/content', [DigitalPublicationsController::class, 'showListing'])
            ->whereNumber('id')
            ->name('collection.publications.digital-publications.showListing');
        Route::get('/digital-publications/{pubId}/{pubSlug}/{id}/{slug?}', [DigitalPublicationArticleController::class, 'show'])
            ->whereNumber('pubId')
            ->whereNumber('id')
            ->name('collection.publications.digital-publications-articles.show');

        // Collection Resources Educator Resources
        Route::group([
            'middleware' => [SanitizeQueryParameters::class],
            'allowed_query_params' => [
                'content',
                'audience',
                'topic',
                'locale',
                'filter',
            ]
        ], function () {
            Route::get('/educator-resources', [EducatorResourcesController::class, 'index'])->name('collection.resources.educator-resources');
            Route::get('/educator-resources/{id}/{slug?}', [EducatorResourcesController::class, 'show'])
                ->whereNumber('id')
                ->name('collection.resources.educator-resources.show');
        });

        // Search routes
        Route::group([
            'middleware' => [SanitizeQueryParameters::class],
        ], function () {
            Route::get('/search', [SearchController::class, 'index'])->name('search');
            Route::get('/search/autocomplete', [SearchController::class, 'autocomplete'])->name('search.autocomplete');
            Route::get('/search/artists', [SearchController::class, 'artists'])->name('search.artists');
            Route::get('/search/articles', [SearchController::class, 'articles'])->name('search.articles');
            Route::get('/search/events', [SearchController::class, 'events'])->name('search.events');
            Route::get('/search/pages', [SearchController::class, 'pages'])->name('search.pages');
            Route::get('/search/publications', [SearchController::class, 'publications'])->name('search.publications');
            Route::get('/search/artworks', [SearchController::class, 'artworks'])->name('search.artworks');
            Route::get('/search/press-releases', [SearchController::class, 'pressReleases'])->name('search.press-releases');
            Route::get('/search/educator-resources', [SearchController::class, 'educatorResources'])->name('search.educator-resources');
            Route::get('/search/interactive-features', [SearchController::class, 'interactiveFeatures'])->name('search.interactive-features');
            Route::get('/search/highlights', [SearchController::class, 'highlights'])->name('search.highlights');
        });
        Route::group([
            'middleware' => [SanitizeQueryParameters::class],
            'allowed_query_params' => [
                'time',
            ]
        ], function () {
            Route::get('/search/exhibitions', [SearchController::class, 'exhibitions'])->name('search.exhibitions');
        });

        // Events routes
        Route::group([
            'middleware' => [SanitizeQueryParameters::class],
            'allowed_query_params' => [
                'type',
                'audience',
                'program',
                'time',
                'start',
                'end',
            ]
        ], function () {
            Route::get('/events', [EventsController::class, 'index'])->name('events');
            Route::get('/events-more', [EventsController::class, 'indexMore'])->name('events.more');
        });
        Route::get('/events/{id}/ics', [EventsController::class, 'ics'])->name('events.ics');
        Route::group([
            'middleware' => [SanitizeQueryParameters::class],
            'allowed_query_params' => [
                'date',
            ]
        ], function () {
            Route::get('/events/{id}/{slug?}', [EventsController::class, 'show'])->name('events.show');
        });

        // Articles routes
        Route::group([
            'middleware' => [SanitizeQueryParameters::class],
            'allowed_query_params' => [
                'category',
                'type',
                'page',
            ]
        ], function () {
            Route::get('/articles', [ArticleController::class, 'index'])->name('articles');
        });
        Route::get('/articles/{id}/{slug?}', [ArticleController::class, 'show'])
            ->whereNumber('id')
            ->name('articles.show');

        // Magazine issue routes
        Route::get('/magazine/issues/{id}/{slug?}', [MagazineIssueController::class, 'show'])
            ->whereNumber('id')
            ->name('magazine-issues.show');
        Route::get('/magazine', [MagazineIssueController::class, 'latest'])->name('magazine-issues.latest');

        // Author routes
        Route::get('/authors', [AuthorController::class, 'index'])->name('authors.index');
        Route::get('/authors/{id}/{slug?}', [AuthorController::class, 'show'])
            ->whereNumber('id')
            ->name('authors.show');

        // Videos routes
        Route::group([
            'middleware' => [SanitizeQueryParameters::class],
            'allowed_query_params' => [
                'category',
                'duration',
            ]
        ], function () {
            Route::get('/videos/archive', [VideoController::class, 'index'])->name('videos.archive');
            Route::redirect('/videos/archives', '/videos/archive');
        });
        Route::get('/videos/shorts', [ShortsController::class, 'index'])
            ->name('shorts.index');
        Route::get('/videos/shorts/{id}', [ShortsController::class, 'show'])
            ->whereNumber('id')
            ->name('shorts.show');
        Route::get('/videos/shorts/{id}/previous', [ShortsController::class, 'previous'])
            ->whereNumber('id')
            ->name('shorts.previous');
        Route::get('/videos/shorts/{id}/next', [ShortsController::class, 'next'])
            ->whereNumber('id')
            ->name('shorts.next');
        Route::get('/videos/{id}/{slug?}', [VideoController::class, 'show'])
            ->whereNumber('id')
            ->name('videos.show');
        Route::get('/playlists/{id}', [PlaylistController::class, 'show'])
            ->whereNumber('id')
            ->name('playlists.show');
        Route::get('/playlists/{playlist}/videos/{video}/{slug?}', [PlaylistVideoController::class, 'show'])
            ->whereNumber('playlist')
            ->whereNumber('video')
            ->scopeBindings()
            ->name('playlists.videos.show');

        // Mirador kiosk routes
        Route::get('mirador', function () {
            return abort(404);
        })->name('mirador');
        Route::get('/mirador/{id}/{slug?}', [MiradorController::class, 'show'])
            ->whereNumber('id')
            ->name('mirador.show');

        // Exhibition history routes
        // Must remain before exhibition routes
        Route::group([
            'middleware' => [SanitizeQueryParameters::class],
            'allowed_query_params' => [
                'year',
            ]
        ], function () {
            Route::get('exhibitions/history', [ExhibitionHistoryController::class, 'index'])->name('exhibitions.history');
        });
        Route::get('exhibitions/history/{id}', [ExhibitionHistoryController::class, 'show'])
            ->whereNumber('id')
            ->name('exhibitions.history.show');

        // Exhibition routes
        Route::get('/exhibitions', [ExhibitionsController::class, 'index'])->name('exhibitions');
        Route::get('/exhibitions/upcoming', [ExhibitionsController::class, 'upcoming'])->name('exhibitions.upcoming');
        Route::get('/exhibitions/{id}/relatedEvents', [ExhibitionsController::class, 'loadMoreRelatedEvents'])
            ->whereNumber('id')
            ->name('exhibitions.loadMoreRelatedEvents');
        Route::get('/exhibitions/{id}/{slug?}', [ExhibitionsController::class, 'show'])
            ->whereNumber('id')
            ->name('exhibitions.show');

        // Artwork routes
        Route::group([
            'middleware' => [SanitizeQueryParameters::class],
            'allowed_query_params' => array_merge(
                \App\Libraries\ExploreFurther\BaseService::VALID_FILTERS,
                ['ef-all_ids']
            ),
        ], function () {
            Route::get('/artworks/{id}/exploreFurther', [ArtworkController::class, 'exploreFurther'])
                ->whereNumber('id')
                ->name('artworks.exploreFurther');
        });
        Route::get('/artworks/{id}/size.jpg', [ArtworkController::class, 'size'])
            ->whereNumber('id')
            ->name('artworks.size');
        Route::get('/artworks/{id}/{slug?}', [ArtworkController::class, 'show'])
            ->whereNumber('id')
            ->name('artworks.show');

        // Gallery / tag page
        Route::get('/galleries/{id}/{slug?}', [GalleryController::class, 'show'])
            ->whereNumber('id')
            ->name('galleries.show');

        // Artist and highlight pages show Explore Further results
        Route::group([
            'middleware' => [SanitizeQueryParameters::class],
            'allowed_query_params' => array_merge(
                \App\Libraries\ExploreFurther\BaseService::VALID_FILTERS,
                ['ef-all_ids']
            ),
        ], function () {
            // Artist / tag page
            Route::get('/artists/{id}/{slug?}', [ArtistController::class, 'show'])
                ->whereNumber('id')
                ->name('artists.show');

            // Highlights
            Route::get('/highlights/{id}/{slug?}', [HighlightsController::class, 'show'])
                ->whereNumber('id')
                ->name('highlights.show');
        });

        // Department / tag page
        Route::get('/departments/{id}/{slug?}', [DepartmentController::class, 'show'])->name('departments.show');

        Route::get('/highlights', [HighlightsController::class, 'index'])->name('highlights.index');

        // About
        Route::group([
            'middleware' => [SanitizeQueryParameters::class],
            'allowed_query_params' => [
                'year',
                'month',
            ]
        ], function () {
            Route::get('/press/press-releases', [PressReleasesController::class, 'index'])->name('about.press');
            Route::get('/press/archive', [PressReleasesController::class, 'archive'])->name('about.press.archive');
        });
        Route::redirect('/press/archives', '/press/archive');
        Route::get('/press/press-releases/{id}/{slug?}', [PressReleasesController::class, 'show'])
            ->whereNumber('id')
            ->name('about.press.show');

        Route::get('/press/exhibition-press-room', [ExhibitionPressRoomController::class, 'index'])->name('about.exhibitionPressRooms');
        Route::get('/press/exhibition-press-room/{id}/{slug?}', [ExhibitionPressRoomController::class, 'show'])
            ->whereNumber('id')
            ->name('about.exhibitionPressRooms.show');

        // Pass the email subscriptions parameters on to the form
        Route::group([
            'middleware' => [SanitizeQueryParameters::class],
            'allowed_query_params' => [
                'e',
                'unsubscribe',
            ]
        ], function () {
            Route::get('enews', function () {
                return redirect()->route('forms.email-subscriptions', request()->all());
            });
            Route::get('e-news', function () {
                return redirect()->route('forms.email-subscriptions', request()->all());
            });
        });

        // Digital Explorer
        // Route::get('/digital-explorers', [DigitalExplorerController::class, 'index'])->name('digitalExplorer.index'); No index yet...
        Route::get('/digital-explorers/{id}/{slug?}', [DigitalExplorerController::class, 'show'])
            ->whereNumber('id')
            ->name('digitalExplorer.show');

        // Digital labels
        Route::get('/interactive-features', [InteractiveFeatureExperiencesController::class, 'index'])->name('interactiveFeatures');
        Route::get('/interactive-features/{slug}', [InteractiveFeatureExperiencesController::class, 'show'])->name('interactiveFeatures.show');
        Route::get('/interactive-features/kiosk/{slug}', [InteractiveFeatureExperiencesController::class, 'show'])->name('interactiveFeatures.show-kiosk');

        // My Museum Tour routes
        Route::get('/my-museum-tour/builder', [MyMuseumTourController::class, 'showMyMuseumTourBuilder'])->name('my-museum-tour.builder');
        Route::group([
            'middleware' => [SanitizeQueryParameters::class],
            'allowed_query_params' => [
                'tourCreationComplete',
            ]
        ], function () {
            Route::get('/my-museum-tour/{id}', [MyMuseumTourController::class, 'show'])
                ->whereNumber('id')
                ->name('my-museum-tour.show');
        });

        Route::get('/my-museum-tour/{id}/pdf-layout', [MyMuseumTourController::class, 'pdfLayout'])
            ->whereNumber('id')
            ->name('my-museum-tour.pdf-layout');
        Route::get('/my-museum-tour/{id}/qrcode.png', [MyMuseumTourController::class, 'qrcode'])
            ->whereNumber('id')
            ->name('my-museum-tour.qrcode');

        // Feed routes
        Route::feeds();

        // Generic Page
        Route::group([
            'middleware' => [SanitizeQueryParameters::class],
            'allowed_query_params' => [
                'filter',
                'sort',
            ]
        ], function () {
            // Excludes 'api/' and 'up' so they don't get treated as web routes
            Route::get('{slug}', [GenericPagesController::class, 'show'])->where('slug', '^(?!api/|up$).*')->name('pages.slug');
        });
    });
