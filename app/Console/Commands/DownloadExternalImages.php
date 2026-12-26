<?php

namespace App\Console\Commands;

use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

#[Signature('app:download-external-images')]
#[Description('Download external image URLs from database tables to local public storage')]
class DownloadExternalImages extends Command
{
    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        // Update with the tables and columns that store external image URLs
        $targets = [
            'rooms' => ['image_url', 'image'],
            'activities' => ['image_url', 'image'],
            'services' => ['image_url', 'image'],
            'menu_items' => ['image_url', 'image'],
        ];

        $downloaded = 0;
        $failed = 0;

        foreach ($targets as $table => $columns) {
            if (! Schema::hasTable($table)) {
                continue;
            }

            foreach ($columns as $column) {
                if (! Schema::hasColumn($table, $column)) {
                    continue;
                }

                $records = DB::table($table)
                    ->where($column, 'like', 'http%')
                    ->get(['id', $column]);

                foreach ($records as $record) {
                    $url = $record->{$column};

                    try {
                        $response = Http::timeout(15)->get($url);

                        if (! $response->successful()) {
                            $this->error("Failed ({$response->status()}): {$url}");
                            $failed++;
                            continue;
                        }

                        $ext = $this->resolveExtension($url, $response->header('Content-Type'));
                        $filename = "images/{$table}/" . Str::uuid() . ".{$ext}";

                        Storage::disk('public')->put($filename, $response->body());

                        DB::table($table)
                            ->where('id', $record->id)
                            ->update([$column => '/storage/' . $filename]);

                        $this->info("Saved: {$table}.{$column} #{$record->id} -> /storage/{$filename}");
                        $downloaded++;
                    } catch (\Throwable $e) {
                        $this->error("Error on {$url}: {$e->getMessage()}");
                        $failed++;
                    }
                }
            }
        }

        $this->newLine();
        $this->info("Done! Downloaded: {$downloaded}, Failed: {$failed}");

        return self::SUCCESS;
    }

    private function resolveExtension(string $url, ?string $contentType): string
    {
        $pathExt = strtolower(pathinfo(parse_url($url, PHP_URL_PATH) ?? '', PATHINFO_EXTENSION));

        if (in_array($pathExt, ['jpg', 'jpeg', 'png', 'webp', 'gif'], true)) {
            return $pathExt;
        }

        return match (true) {
            str_contains((string) $contentType, 'png') => 'png',
            str_contains((string) $contentType, 'webp') => 'webp',
            str_contains((string) $contentType, 'gif') => 'gif',
            default => 'jpg',
        };
    }
}
