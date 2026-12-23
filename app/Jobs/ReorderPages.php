<?php

namespace App\Jobs;

use App\Models\GenericPage;

class ReorderPages extends BaseJob
{
    protected $nodesArray;

    protected $modelClass;

    public function __construct($nodesArray, string $modelClass = GenericPage::class)
    {
        $this->nodesArray = $nodesArray;
        $this->modelClass = $modelClass;
    }

    public function handle()
    {
        $this->modelClass::saveTreeFromIds($this->nodesArray);
    }
}
