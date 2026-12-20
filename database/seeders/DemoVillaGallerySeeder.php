<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class DemoVillaGallerySeeder extends Seeder
{
    public function run(): void
    {
        $images = [
            'villas/gallery-bedroom.svg' => 'Ilustrasi kamar tidur',
            'villas/gallery-living.svg' => 'Ilustrasi ruang keluarga',
            'villas/gallery-kitchen.svg' => 'Ilustrasi dapur',
        ];
        $demoPrimaryPaths = array_map(fn ($number) => "villas/villa-$number.svg", range(1, 6));

        DB::transaction(function () use ($images, $demoPrimaryPaths) {
            $ids = DB::table('villas')
                ->where('status', 'active')->whereNull('deleted_at')
                ->whereExists(function ($query) use ($demoPrimaryPaths) {
                    $query->selectRaw('1')->from('villa_media')
                        ->whereColumn('villa_media.villa_id', 'villas.id')
                        ->where('media_type', 'primary')->where('is_active', 1)
                        ->whereIn('path', $demoPrimaryPaths);
                })->pluck('id');

            foreach ($ids as $id) {
                DB::table('villas')->where('id', $id)->lockForUpdate()->first();
                if (DB::table('villa_media')->where('villa_id', $id)->where('media_type', 'gallery')->exists()) {
                    continue;
                }
                foreach ($images as $path => $alt) {
                    DB::table('villa_media')->insert([
                        'villa_id' => $id, 'media_type' => 'gallery', 'path' => $path,
                        'alt_text' => $alt, 'sort_order' => 100, 'is_active' => 1, 'created_at' => now(),
                    ]);
                }
            }
        });
    }
}
