<?php

namespace App\Libraries\SchemaOrg;

use App\Enums\UserRole;

class JsonLdTemplate
{
    /**
     * Controllers whose jsonLdDefinition() supplies the schema.org definition
     * for each model class.
     *
     * @var array<class-string, class-string>
     */
    private const DEFINITION_CONTROLLERS = [
        \App\Models\Article::class => \App\Http\Controllers\ArticleController::class,
        \App\Models\Artist::class => \App\Http\Controllers\ArtistController::class,
        \App\Models\Artwork::class => \App\Http\Controllers\ArtworkController::class,
        \App\Models\Department::class => \App\Http\Controllers\DepartmentController::class,
        \App\Models\DigitalExplorer::class => \App\Http\Controllers\DigitalExplorerController::class,
        \App\Models\DigitalPublication::class => \App\Http\Controllers\DigitalPublicationsController::class,
        \App\Models\DigitalPublicationArticle::class => \App\Http\Controllers\DigitalPublicationArticleController::class,
        \App\Models\EducatorResource::class => \App\Http\Controllers\EducatorResourcesController::class,
        \App\Models\Event::class => \App\Http\Controllers\EventsController::class,
        \App\Models\Exhibition::class => \App\Http\Controllers\ExhibitionsController::class,
        \App\Models\Gallery::class => \App\Http\Controllers\GalleryController::class,
        \App\Models\GenericPage::class => \App\Http\Controllers\GenericPagesController::class,
        \App\Models\Highlight::class => \App\Http\Controllers\HighlightsController::class,
        \App\Models\LandingPage::class => \App\Http\Controllers\LandingPagesController::class,
        \App\Models\PressRelease::class => \App\Http\Controllers\PressReleasesController::class,
        \App\Models\PrintedPublication::class => \App\Http\Controllers\PrintedPublicationsController::class,
        \App\Models\Video::class => \App\Http\Controllers\VideoController::class,
    ];

    /**
     * Build the pretty-printed JSON-LD entity that would be generated for the
     * given model, or null when it cannot be mapped.
     */
    public static function forModel(mixed $model): ?string
    {
        if (!is_object($model)) {
            return null;
        }

        $class = get_class($model);
        $controllerClass = self::DEFINITION_CONTROLLERS[$class]
            ?? (get_parent_class($model) ? (self::DEFINITION_CONTROLLERS[get_parent_class($model)] ?? null) : null);

        if ($controllerClass === null) {
            return null;
        }

        $urlGenerator = app('url');
        $rootProperty = new \ReflectionProperty($urlGenerator, 'forcedRoot');
        $schemeProperty = new \ReflectionProperty($urlGenerator, 'forceScheme');
        $previousRoot = $rootProperty->getValue($urlGenerator);
        $previousScheme = $schemeProperty->getValue($urlGenerator);
        $previousSchemeName = is_string($previousScheme) ? rtrim($previousScheme, ':/') : null;

        $appUrl = config('app.url');

        if (is_string($appUrl) && $appUrl !== '') {
            $urlGenerator->forceRootUrl($appUrl);
            $urlGenerator->forceScheme(parse_url($appUrl, PHP_URL_SCHEME) ?: 'http');
        }

        try {
            $controller = (new \ReflectionClass($controllerClass))->newInstanceWithoutConstructor();
            $definition = (new \ReflectionMethod($controllerClass, 'jsonLdDefinition'))
                ->invoke($controller, $model);

            $mapper = (new JsonLdManager())->mapperFor($model, $definition);
            $entity = $mapper?->map();

            if (!is_array($entity) || $entity === []) {
                return null;
            }

            $json = json_encode(
                $entity,
                JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE
            );

            return is_string($json) ? $json : null;
        } catch (\Throwable $e) {
            return null;
        } finally {
            $urlGenerator->forceRootUrl($previousRoot);
            $urlGenerator->forceScheme($previousSchemeName);
        }
    }

    /**
     * Whether the current user may view and edit the custom JSON-LD field.
     */
    public static function canEdit(): bool
    {
        $user = auth()->user();

        // Allow console/tests where no user is authenticated.
        if ($user === null) {
            return true;
        }

        $roleId = $user->role_id ?? null;

        if ($roleId === null && method_exists($user, 'relationLoaded') && $user->relationLoaded('role')) {
            $role = $user->getRelation('role');
            $roleId = is_object($role) ? ($role->id ?? null) : $role;
        }

        return in_array((int) $roleId, [
            UserRole::Admin->value,
            UserRole::XDPublisher->value,
        ], true);
    }
}
