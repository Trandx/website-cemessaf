<?php

namespace App\Services;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Où un média est-il utilisé ? Recherche dans les colonnes de chemins (égalité)
 * et dans les textes Markdown (le chemin apparaît dans l'URL insérée).
 * Sert à empêcher la suppression d'un fichier encore référencé.
 */
class MediaUsage
{
    /**
     * @return list<array{table: string, id: int|string|null, column: string, label: string}>
     */
    public function references(string $path, ?Model $except = null): array
    {
        $refs = [];
        $exceptTable = $except?->getTable();
        $exceptId = $except?->getKey();

        foreach (config('media.path_columns') as [$table, $column]) {
            if (! Schema::hasTable($table)) {
                continue;
            }
            $rows = DB::table($table)->where($column, $path)
                ->when($exceptTable === $table && $exceptId !== null, fn ($q) => $q->where('id', '!=', $exceptId))
                ->limit(20)->pluck('id');
            foreach ($rows as $id) {
                $refs[] = ['table' => $table, 'id' => $id, 'column' => $column, 'label' => config("media.labels.$table", $table)];
            }
        }

        $needle = '%'.str_replace(['%', '_'], ['\%', '\_'], $path).'%';
        foreach (config('media.text_columns') as [$table, $column]) {
            if (! Schema::hasTable($table) || ! Schema::hasColumn($table, $column)) {
                continue;
            }
            $key = $table === 'settings' ? 'key' : 'id';
            $rows = DB::table($table)->where($column, 'like', $needle)
                ->when($exceptTable === $table && $exceptId !== null, fn ($q) => $q->where($key, '!=', $exceptId))
                ->limit(20)->pluck($key);
            foreach ($rows as $id) {
                $refs[] = ['table' => $table, 'id' => $id, 'column' => $column, 'label' => config("media.labels.$table", $table)];
            }
        }

        return $refs;
    }

    public function count(string $path): int
    {
        return count($this->references($path));
    }
}
