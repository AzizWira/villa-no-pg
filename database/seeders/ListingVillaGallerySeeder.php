<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class ListingVillaGallerySeeder extends Seeder
{
    public function run(): void
    {
        $photos = collect(json_decode(file_get_contents(database_path('seeders/data/villa-gallery-photos.json')), true, flags: JSON_THROW_ON_ERROR));

        DB::transaction(function () use ($photos) {
            foreach ($photos->groupBy('slug') as $slug => $images) {
                $villa = DB::table('villas')->where('slug', $slug)->whereNull('deleted_at')->lockForUpdate()->first();
                if (!$villa) continue;

                foreach ($images->values() as $index => $image) {
                    if (!is_file(public_path('uploads/'.$image['path']))) continue;
                    $exists = DB::table('villa_media')->where('villa_id', $villa->id)->where('media_type', 'gallery')->where('path', $image['path'])->exists();
                    if ($exists) continue;

                    DB::table('villa_media')->insert([
                        'villa_id' => $villa->id,
                        'media_type' => 'gallery',
                        'path' => $image['path'],
                        'alt_text' => $image['alt_text'],
                        'source_url' => $image['source_url'],
                        'sort_order' => 100 + $index,
                        'is_active' => 1,
                        'created_at' => now(),
                    ]);
                }

                if (DB::table('villa_media')->where('villa_id', $villa->id)->where('media_type', 'gallery')->whereNotNull('source_url')->where('is_active', 1)->exists()) {
                    DB::table('villa_media')->where('villa_id', $villa->id)->where('media_type', 'gallery')
                        ->whereIn('path', ['villas/gallery-bedroom.svg', 'villas/gallery-living.svg', 'villas/gallery-kitchen.svg'])
                        ->update(['is_active' => 0]);
                }
            }
        });
    }
}
