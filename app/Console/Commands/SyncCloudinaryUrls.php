<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Cloudinary\Cloudinary;

class SyncCloudinaryUrls extends Command
{
    protected $signature = 'cloudinary:sync-urls';
    protected $description = 'Update services and rooms image URLs from existing Cloudinary folders';

    public function handle()
    {
        $cloudinary = new Cloudinary(env('CLOUDINARY_URL'));
        $adminApi   = $cloudinary->adminApi();

        // Build a map of [filename => ['url' => ..., 'public_id' => ...]] from a Cloudinary folder
        $loadFolderMap = function (string $folderPath) use ($adminApi): array {
            $map = [];
            $nextCursor = null;

            do {
                $params = ['max_results' => 500];
                if ($nextCursor) {
                    $params['next_cursor'] = $nextCursor;
                }

                $response = $adminApi->assetsByAssetFolder($folderPath, $params);
                foreach ($response['resources'] ?? [] as $asset) {
                    $displayName = $asset['display_name'] ?? pathinfo($asset['public_id'], PATHINFO_BASENAME);
                    $key = strtolower(pathinfo($displayName, PATHINFO_FILENAME));

                    $map[$key] = [
                        'url'       => $asset['secure_url'],
                        'public_id' => $asset['public_id'],
                    ];
                }

                $nextCursor = $response['next_cursor'] ?? null;
            } while ($nextCursor);

            return $map;
        };

        $this->info('Loading Cloudinary folders...');
        $restaurantMap = $loadFolderMap('sea-breeze/restaurant');
        $activitiesMap = $loadFolderMap('sea-breeze/activities');
        $suitesMap     = $loadFolderMap('sea-breeze/suites');

        $this->info(sprintf(
            'Found: %d restaurant, %d activities, %d suites',
            count($restaurantMap),
            count($activitiesMap),
            count($suitesMap)
        ));

        // 1. Update services table (restaurant & activities)
        $restaurantIds = [1, 2, 3, 8, 9, 10, 11, 12, 13, 14, 15, 16, 17, 18, 19];
        $services = DB::table('services')->get();

        foreach ($services as $service) {
            $isRestaurant = in_array((int) $service->id, $restaurantIds, true);
            $folder       = $isRestaurant ? 'restaurant' : 'activities';
            $map          = $isRestaurant ? $restaurantMap : $activitiesMap;
            $key          = "{$folder}_{$service->id}";

            if (isset($map[$key])) {
                DB::table('services')
                    ->where('id', $service->id)
                    ->update(['image' => $map[$key]['url']]);
                $this->info("Service #{$service->id} --> OK ({$key})");
            } else {
                $this->warn("Service #{$service->id} ({$key}) not found in sea-breeze/{$folder}");
            }
        }

        // 2. Update rooms table (suites gallery)
        $rooms = DB::table('rooms')->get();

        foreach ($rooms as $room) {
            $gallery = json_decode($room->gallery, true);
            if (!is_array($gallery)) {
                continue;
            }

            $updatedGallery = [];

            foreach ($gallery as $index => $item) {
                $key = "suite_{$room->id}_" . ($index + 1);

                if (isset($suitesMap[$key])) {
                    if (is_array($item)) {
                        $item['url']       = $suitesMap[$key]['url'];
                        $item['public_id'] = $suitesMap[$key]['public_id'];
                        $updatedGallery[]  = $item;
                    } else {
                        $updatedGallery[] = $suitesMap[$key]['url'];
                    }
                    $this->info("Room #{$room->id} img " . ($index + 1) . " --> OK ({$key})");
                } else {
                    $this->warn("Room #{$room->id} ({$key}) not found in sea-breeze/suites");
                    $updatedGallery[] = $item;
                }
            }

            DB::table('rooms')
                ->where('id', $room->id)
                ->update(['gallery' => json_encode($updatedGallery)]);
        }

        $this->info("\nDone! All matching image records have been synced with Cloudinary.");
    }
}
