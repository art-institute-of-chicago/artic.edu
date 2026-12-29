<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class () extends Migration {
    public function up(): void
    {
        Schema::table('events', function (Blueprint $table) {
            $table->string('language')->nullable()->default('en');
        });

        // Backfill from the programs events are already tagged with, so
        // existing Spanish and ASL tours get structured-data language values
        // immediately instead of waiting for editors to update them.
        $this->backfillForProgramName('visitas guiadas', 'es');
        $this->backfillForProgramName('american sign language tours', 'ase');
    }

    public function down(): void
    {
        Schema::table('events', function (Blueprint $table) {
            $table->dropColumn('language');
        });
    }

    /**
     * Set the language of every event linked to a program with the given name
     * (case-insensitive). Runs after the Spanish backfill so ASL wins when an
     * event happens to be tagged with both programs.
     */
    private function backfillForProgramName(string $programName, string $language): void
    {
        DB::table('events')
            ->whereExists(function ($query) use ($programName) {
                $query->select(DB::raw(1))
                    ->from('event_event_program')
                    ->join('event_programs', 'event_programs.id', '=', 'event_event_program.event_program_id')
                    ->whereColumn('event_event_program.event_id', 'events.id')
                    ->whereNull('event_programs.deleted_at')
                    ->whereRaw('lower(event_programs.name) = ?', [$programName]);
            })
            ->update(['language' => $language]);
    }
};
