<?php

namespace App\Http\Controllers\Twill;

use A17\Twill\Models\Contracts\TwillModelContract;
use A17\Twill\Services\Listings\Columns\Text;
use A17\Twill\Services\Listings\TableColumns;
use App\Http\Controllers\LandingPagesController;
use App\Models\LandingPage;
use App\Repositories\LandingPageRepository;

class LandingPageController extends BaseController
{
    protected function setUpController(): void
    {
        $this->enableReorder();
        $this->setModuleName('landingPages') ;
        $this->setPreviewView('site.landingPageDetail');
    }

    protected function additionalIndexTableColumns(): TableColumns
    {
        $columns = TableColumns::make();
        $columns->add(
            Text::make()
                ->field('type')
        );

        return $columns;
    }

    /**
     * Dynamically set the view prefix to include the landing page type.
     */
    public function edit(TwillModelContract|int $id, $submoduleId = null): mixed
    {
        $landingPage = $this->repository->getById($id);
        $prefix = str($landingPage->type)->camel();
        if (str($landingPage->type)->upper() == $landingPage->type) { // Account for landing page types that are acronyms, e.g., RLC should live in a folder `rlc`
            $prefix = str($landingPage->type)->lower();
        }
        $this->viewPrefix = "twill.$this->moduleName.$prefix";
        return parent::edit($id, $submoduleId);
    }

    protected function indexData($request)
    {
        $types = collect(LandingPage::TYPES);

        $pagesList = $this->repository->withDepth()->defaultOrder()->get()->filter(function ($page) {
            return $page->depth < 3;
        })->pluck('title', 'id');

        $pagesList = $pagesList->prepend('None', '');

        return [
            'defaultType' => $types->search(LandingPage::DEFAULT_TYPE),
            'types' => $types->sort(),
            'nested' => true,
            'nestedDepth' => 10,
            'pages' => $pagesList,
        ];
    }

    private function getParents($exceptPage = null)
    {
        return $this->repository->whereNotIn('id', is_null($exceptPage) ? [] : [$exceptPage])->withDepth()->defaultOrder()->orderBy('position')->get()->filter(function ($page) {
            return $page->depth < 3;
        })->values();
    }

    protected function transformIndexItems($items): \Illuminate\Support\Collection|\Illuminate\Pagination\LengthAwarePaginator
    {
        // If we're in the browser, don't transform the items
        if (property_exists($items, 'path')) {
            return $items;
        }

        return $items->toTree();
    }

    protected function indexItemData($item)
    {
        return $item->children ? [
            'children' => $this->getIndexTableData($item->children),
        ] : [];
    }

    protected function formData($request)
    {
        $types = collect(LandingPage::TYPES);
        $itemId = request('landingPage') ?? request('id');
        $item = $itemId ? $this->repository->getById($itemId) : null;
        $ancestors = $item ? $item->ancestors()->defaultOrder()->get() : collect();

        $baseUrl = config('app.url') . '/';

        foreach ($ancestors as $ancestor) {
            $baseUrl = $baseUrl . $ancestor->slug . '/';
        }

        return [
            'defaultType' => $types->search(LandingPage::DEFAULT_TYPE),
            'types' => $types->sort(),
            'parents' => $this->getParents($item?->id)->map(function ($parent) {
                return [
                    'id' => $parent->id,
                    'name' => $parent->title,
                    'edit' => $this->getModuleRoute($parent->id, 'edit'),
                ];
            }),
            'baseUrl' => $baseUrl,
        ];
    }

    protected function previewData($item)
    {
        $repository = app(LandingPageRepository::class);
        $controller = new LandingPagesController($repository);
        return $controller->viewData($item);
    }
}
