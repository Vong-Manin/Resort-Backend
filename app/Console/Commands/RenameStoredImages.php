<?php

namespace App\Console\Commands;

use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

#[Signature('app:rename-stored-images')]
#[Description('Rename UUID image files to clean slug names based on record ID and name')]
class RenameStoredImages extends Command
{
    public function handle(): int
    {
        $targets = [
            'rooms' => ['image', 'image_url'],
            'services' => ['image', 'image_url'],
        ];

        $renamed = 0;

        foreach ($targets as $table => $columns) {
            if (! Schema::hasTable($table)) {
                continue;
            }

            foreach ($columns as $column) {
                if (! Schema::hasColumn($table, $column)) {
                    continue;
                }

                $records = DB::table($table)
                    ->where($column, 'like', '/storage/images/%')
                    ->get();

                foreach ($records as $record) {
                    $oldPath = Str::after($record->{$column}, '/storage/');

                    if (! Storage::disk('public')->exists($oldPath)) {
                        continue;
                    }

                    $ext = pathinfo($oldPath, PATHINFO_EXTENSION) ?: 'jpg';
                    $slug = Str::slug($record->name ?? $record->title ?? 'item');
                    $newPath = "images/{$table}/{$record->id}-{$slug}.{$ext}";

                    if ($oldPath === $newPath) {
                        continue;
                    }

                    Storage::disk('public')->move($oldPath, $newPath);

                    DB::table($table)
                        ->where('id', $record->id)
                        ->update([$column => '/storage/' . $newPath]);

                    $this->info("Renamed: {$oldPath} -> {$newPath}");
                    $renamed++;
                }
            }
        }

        $this->info("Done! Renamed {$renamed} files.");

        return self::SUCCESS;
    }
}
