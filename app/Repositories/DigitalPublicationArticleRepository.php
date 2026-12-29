<?php

namespace App\Repositories;

use A17\Twill\Models\Contracts\TwillModelContract;
use A17\Twill\Repositories\Behaviors\HandleBlocks;
use A17\Twill\Repositories\Behaviors\HandleSlugs;
use A17\Twill\Repositories\Behaviors\HandleMedias;
use A17\Twill\Repositories\Behaviors\HandleRevisions;
use A17\Twill\Repositories\Behaviors\HandleNesting;
use A17\Twill\Repositories\ModuleRepository;
use Illuminate\Support\Collection;
use App\Enums\DigitalPublicationArticleType;
use App\Jobs\GeneratePdf;
use App\Models\DigitalPublicationArticle;
use App\Models\Api\Search;
use App\Repositories\Behaviors\HandleApiBlocks;
use App\Repositories\Behaviors\HandleAuthors;
use App\Repositories\Behaviors\HandleMetaJsonLd;

class DigitalPublicationArticleRepository extends ModuleRepository
{
    use HandleNesting, HandleSlugs, HandleMedias, HandleRevisions, HandleBlocks, HandleApiBlocks, HandleAuthors, HandleMetaJsonLd {
        HandleApiBlocks::getBlockBrowsers insteadof HandleBlocks;
    }

    public function getFormFields(TwillModelContract $object): array
    {
        $fields = parent::getFormFields($object);

        return $this->getFormFieldsWithJsonLd($object, $fields);
    }

    public function prepareFieldsBeforeSave(TwillModelContract $object, array $fields): array
    {
        $fields = $this->prepareFieldsBeforeSaveWithJsonLd($object, $fields);

        return parent::prepareFieldsBeforeSave($object, $fields);
    }

    public function __construct(DigitalPublicationArticle $model)
    {
        $this->model = $model;
    }

    public function getTypes(): Collection
    {
        return collect(DigitalPublicationArticleType::cases())
            ->mapWithKeys(fn ($type) => [$type->value => $type->name]);
    }

    public function afterSave(TwillModelContract $object, array $fields): void
    {
        parent::afterSave($object, $fields);
        GeneratePdf::dispatch($object);
    }

    public function searchApi($string, $perPage = null)
    {
        $search = Search::query()->search($string)->published()->resources(['digital-publication-articles']);
        $results = $search->getSearch($perPage);

        return $results;
    }

    public function getShowData($item, $slug = null, $previewPage = null)
    {
        return [
            'contrastHeader' => $item->present()->contrastHeader,
            'item' => $item,
        ];
    }
}
