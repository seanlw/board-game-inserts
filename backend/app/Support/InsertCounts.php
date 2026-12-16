<?php

namespace App\Support;

use Illuminate\Support\Facades\DB;

/** How many GeekList entries (designs) and which file sites each game has. */
final class InsertCounts
{
    /**
     * @param  array<int>  $bggIds
     * @return array<int, array{entries: int, links: int, sources: list<string>}>
     */
    public static function for(array $bggIds): array
    {
        if ($bggIds === []) {
            return [];
        }

        $counts = [];

        foreach (array_chunk(array_values(array_unique($bggIds)), 5000) as $chunk) {
            $rows = DB::table('insert_links')
                ->whereIn('bgg_id', $chunk)
                ->groupBy('bgg_id')
                ->select('bgg_id')
                ->selectRaw('count(distinct geeklist_entry_id) as entries')
                ->selectRaw('count(*) as links')
                ->selectRaw('json_agg(distinct source) as sources')
                ->get();

            foreach ($rows as $row) {
                $counts[(int) $row->bgg_id] = [
                    'entries' => (int) $row->entries,
                    'links' => (int) $row->links,
                    'sources' => Sources::sort(json_decode($row->sources, true) ?? []),
                ];
            }
        }

        return $counts;
    }
}
