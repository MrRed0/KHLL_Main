<?php

use Carbon\Carbon;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Bestaande agenda-datums zijn ingevoerd als Nederlandse lokale tijd maar
 * zonder tijdzone opgeslagen. Deze migratie zet ze om naar UTC, zodat ze
 * kloppen met de nieuwe DisplayTimezoneDateTime cast.
 */
return new class extends Migration
{
    private const COLUMNS = ['start_date', 'end_date', 'published_at'];

    public function up(): void
    {
        $this->convert(config('app.display_timezone', 'Europe/Amsterdam'), 'UTC');
    }

    public function down(): void
    {
        $this->convert('UTC', config('app.display_timezone', 'Europe/Amsterdam'));
    }

    private function convert(string $from, string $to): void
    {
        DB::table('agenda_items')->orderBy('id')->chunkById(200, function ($items) use ($from, $to) {
            foreach ($items as $item) {
                $updates = [];

                foreach (self::COLUMNS as $column) {
                    if ($item->{$column} !== null) {
                        $updates[$column] = Carbon::parse($item->{$column}, $from)
                            ->setTimezone($to)
                            ->format('Y-m-d H:i:s');
                    }
                }

                if ($updates) {
                    DB::table('agenda_items')->where('id', $item->id)->update($updates);
                }
            }
        });
    }
};
