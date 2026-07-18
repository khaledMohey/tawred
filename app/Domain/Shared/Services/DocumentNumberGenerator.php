<?php

namespace App\Domain\Shared\Services;

use Illuminate\Support\Facades\DB;

class DocumentNumberGenerator
{
    public function next(string $prefix, string $table, string $column = 'number'): string
    {
        return DB::transaction(function () use ($prefix, $table, $column) {
            $latest = DB::table($table)
                ->where($column, 'like', $prefix.'-%')
                ->orderByDesc('id')
                ->lockForUpdate()
                ->value($column);

            $sequence = 1;
            if ($latest && preg_match('/(\d+)$/', $latest, $matches)) {
                $sequence = ((int) $matches[1]) + 1;
            }

            return sprintf('%s-%06d', $prefix, $sequence);
        });
    }
}
