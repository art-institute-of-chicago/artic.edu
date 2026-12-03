<?php

namespace App\Console\Commands;

use App\Models\DigitalPublicationArticle;
use App\Models\MyMuseumTour;
use Exception;
use Illuminate\Console\Command;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\RequestException;
use Illuminate\Http\File;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Prince\Prince;

class GeneratePdfs extends Command
{
    public const BUCKET_PATH = '/pdf/static/';

    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'pdfs:generate';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Command to go through all pages with a download option and generate downloadable PDFs.';

    /**
     * Array of models to generate PDFs for. Format is `route => model class`
     */
    protected static array $models = [
        'collection.publications.digital-publications-articles.show' => DigitalPublicationArticle::class,
        'my-museum-tour.pdf-layout' => MyMuseumTour::class,
    ];

    private Prince $prince;

    /**
     * Execute the console command.
     */
    public function handle()
    {
        if (!$this->initializePrince()) {
            return 1;
        }
        foreach (self::$models as $route => $modelClass) {
            $models = method_exists($modelClass, 'published') ? $modelClass::published()->get() : $modelClass::get();

            foreach ($models as $model) {
                try {
                    $this->generatePdf($model, $route);
                } catch (\Exception $exception) {
                    $command = class_basename($this);
                    $class = class_basename($modelClass);
                    $message = "$class $model->id: {$exception->getMessage()}";
                    Log::channel('sentry_logs')->error("$command: $message");
                    $this->error($message);
                }
            }

            $urls = $models->pluck('pdf_download_path')->all();

            if (!empty($urls)) {
                $this->call('cache:invalidate-cdn', [
                    'urls' => $urls,
                ]);
            }
        }
    }

    protected function initializePrince(): bool
    {
        try {
            $this->prince = new Prince(config('aic.prince_command'));
            $this->prince->setBaseURL(config('app.url'));
            $this->prince->setMedia('print');
            $this->prince->setFailMissingResources(true);

            if (config('app.debug') || config('aic.pdf_debug')) {
                $this->prince->setVerbose(true);
                $this->prince->setLog(storage_path('logs/prince-' . date('Y-m-d') . '.log'));
            }
            return isset($this->prince);
        } catch (\Exception $exception) {
            $command = class_basename($this);
            $message = "Initializing Prince: {$exception->getMessage()}";
            Log::channel('sentry_logs')->error("$command: $message");
            $this->error($message);
            return false;
        }
    }

    protected function generatePdf($model, $route = null)
    {
        $route = empty($route) ? self::route($model) : $route;
        if (empty($route)) {
            return false;
        }
        $baseUrl = config('app.url');
        $fullUrl = $baseUrl . $this->path($model, $route);

        // Now, produce the PDF
        set_time_limit(0);
        $client = Http::withOptions([
            'connect_timeout' => 30,
            'timeout' => 30,
            'verify' => false,
        ])->withHeaders([
            'AIC-User-Agent' => config('app.name') . ' My Musuem Tour PDFs/ ' . config('aic.version'),
        ])->retry(3, 0, function (Exception $exception) {
            return $exception instanceof ConnectionException;
        });
        if (App::environment('test')) {
            $client = $client->withHeaders([
                'CF-Access-Client-Id' => config('aic.zerotrust_client_id'),
                'CF-Access-Client-Secret' => config('aic.zerotrust_client_secret'),
            ]);
        }
        $html = $client->get($fullUrl, ['print' => true])->body();
        $html = $this->inlineImages($client, $html, $baseUrl);
        $fileName = self::fileName($model);
        $messages = array();
        if ($this->prince->convertStringToFile($html, self::localPath($fileName), $messages)) {
            $this->storePdf($fileName);
        } else {
            // Prince error messages are formatted like so:
            // [
            //   0 => "err"
            //   1 => ""
            //   2 => "not generating PDF due to fail-safe option"
            // ]
            $errors = collect($messages)->where(0, 'err')->pluck(2)->join('|');
            throw new \Exception("Prince was unable to generate a PDF: $errors");
        }

        $model->pdf_download_path = self::downloadPath($fileName);
        if ($model->isDirty('pdf_download_path')) {
            $model->save();
        }

        $class = class_basename($model);
        $command = class_basename($this);
        $message = "Generated PDF: $class $model->id";
        Log::channel('sentry_logs')->info("$command: $message");
        $this->info($message);
    }

    /**
     * Prince fetches images on its own and can't send custom HTTP headers, so
     * fetch same-site `<img>` sources with our client (which carries the
     * AIC-User-Agent and, on test, Cloudflare Access headers) and embed them
     * as data URIs. Images that can't be fetched are left for Prince to report.
     */
    protected function inlineImages(PendingRequest $client, string $html, string $baseUrl): string
    {
        $siteHost = parse_url($baseUrl, PHP_URL_HOST);
        $siteScheme = parse_url($baseUrl, PHP_URL_SCHEME) ?: 'https';
        $dataUris = [];

        return preg_replace_callback(
            '/(<img\b[^>]*?\bsrc=)(["\'])(.*?)\2/is',
            function (array $matches) use ($client, $baseUrl, $siteHost, $siteScheme, &$dataUris) {
                [$original, $prefix, $quote, $src] = $matches;
                $url = html_entity_decode($src, ENT_QUOTES | ENT_HTML5);

                if (str_starts_with($url, '//')) {
                    $url = $siteScheme . ':' . $url;
                } elseif (str_starts_with($url, '/')) {
                    $url = rtrim($baseUrl, '/') . $url;
                }

                if (parse_url($url, PHP_URL_HOST) !== $siteHost) {
                    return $original;
                }

                if (!array_key_exists($url, $dataUris)) {
                    $dataUris[$url] = null;
                    try {
                        $response = $client->get($url);
                        if ($response->successful()) {
                            $contentType = $response->header('Content-Type') ?: 'application/octet-stream';
                            $mimeType = trim(explode(';', $contentType)[0]);
                            $dataUris[$url] = 'data:' . $mimeType . ';base64,' . base64_encode($response->body());
                        }
                    } catch (ConnectionException | RequestException $exception) {
                        // Leave the original src so Prince reports the missing resource
                    }
                }

                return $dataUris[$url] ? $prefix . $quote . $dataUris[$url] . $quote : $original;
            },
            $html
        );
    }

    protected function path($model, $route): string
    {
        return route($route, [
            'pubId' => $model?->digitalPublication?->id,
            'pubSlug' => $model?->digitalPublication ? $model?->digitalPublication?->getSlug() : null,
            'id' => $model->id,
            'slug' => method_exists($model, 'getSlug') ? $model->getSlug() : null,
        ], false);
    }

    /**
     * Stream the file to S3 then remove the local copy. Be sure to set
     * `AWS_BUCKET` in `.env` and otherwise configure credentials.
     */
    protected function storePdf($fileName): void
    {
        if (config('aic.pdf_s3_enabled')) {
            $localPath = self::localPath($fileName);
            Storage::disk('pdf_s3')->putFileAs(
                self::BUCKET_PATH,
                new File($localPath),
                $fileName,
                'public'
            );
            if (!App::environment('local')) {
                unlink($localPath);
            }
        }
    }

    public static function fileName(Model $model): string
    {
        $route = self::route($model);
        return 'download-' . $route . '-' . $model->id . '.pdf';
    }

    public static function localPath($fileName): string
    {
        return storage_path('app/' . $fileName);
    }

    public static function downloadPath($fileName): string
    {
        return self::BUCKET_PATH . $fileName;
    }

    protected static function route($model): string
    {
        return array_search(get_class($model), self::$models);
    }
}
