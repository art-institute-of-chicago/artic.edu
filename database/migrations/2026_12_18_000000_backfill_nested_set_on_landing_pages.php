<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class () extends Migration {
    public function up(): void
    {
        if (!Schema::hasTable('landing_pages')) {
            return;
        }

        $invalidIds = DB::table('landing_pages')
            ->where(function ($query) {
                $query->whereNull('_lft')
                    ->orWhere('_lft', '<=', 0)
                    ->orWhereNull('_rgt')
                    ->orWhere('_rgt', '<=', 0);
            })
            ->orderBy('position')
            ->orderBy('id')
            ->pluck('id');

        if ($invalidIds->isEmpty()) {
            return;
        }

        $lft = (int) DB::table('landing_pages')->where('_rgt', '>', 0)->max('_rgt') + 1;

        foreach ($invalidIds as $id) {
            DB::table('landing_pages')->where('id', $id)->update([
                '_lft' => $lft++,
                '_rgt' => $lft++,
                'parent_id' => null,
            ]);
        }
    }

    public function down(): void
    {
    }
};
