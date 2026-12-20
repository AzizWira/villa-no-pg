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
                    $roles = $image['roles'] ?? [];
                    $sort = in_array('primary', $roles, true) ? 0 : (in_array('banner', $roles, true) ? 1 : 100 + $index);
                    $gallery = DB::table('villa_media')->where('villa_id', $villa->id)->where('media_type', 'gallery')->where('path', $image['path'])->first();

                    if (!$gallery) {
                        DB::table('villa_media')->insert($this->mediaData($villa->id, 'gallery', $image, $sort));
                    } elseif ($gallery->source_url && $gallery->is_active) {
                        DB::table('villa_media')->where('id', $gallery->id)->update(['sort_order' => $sort]);
                    }

                    foreach ($roles as $role) {
                        if (in_array($role, ['primary', 'banner'], true)) {
                            $this->replaceSeedPhoto($villa->id, $role, $image);
                        }
                    }
                }

                if (DB::table('villa_media')->where('villa_id', $villa->id)->where('media_type', 'gallery')->whereNotNull('source_url')->where('is_active', 1)->exists()) {
                    DB::table('villa_media')->where('villa_id', $villa->id)->where('media_type', 'gallery')
                        ->whereIn('path', ['villas/gallery-bedroom.svg', 'villas/gallery-living.svg', 'villas/gallery-kitchen.svg'])
                        ->update(['is_active' => 0]);
                }

                if ($images->contains(fn ($image) => str_starts_with($image['path'], 'villas/listing/'))) {
                    $this->updateDemoDescription($villa->id, $villa->short_description, $villa->description);
                }
            }
        });
    }

    private function replaceSeedPhoto(int $villaId, string $type, array $image): void
    {
        $media = DB::table('villa_media')->where('villa_id', $villaId)->where('media_type', $type);
        $current = (clone $media)->where('is_active', 1)->get();

        // A manually uploaded image takes precedence over the catalog fixtures.
        if ($current->contains(fn ($row) => !$row->source_url && !preg_match('~^villas/(?:villa-[1-6](?:-wide)?|placeholder-1)\\.svg$~', $row->path))) {
            return;
        }

        if ($current->contains(fn ($row) => $row->path === $image['path'])) return;

        // Respect photos that the operator has removed.
        if ((clone $media)->where('path', $image['path'])->exists() || ($current->isEmpty() && (clone $media)->exists())) return;

        (clone $media)->where('is_active', 1)->update(['is_active' => 0]);
        DB::table('villa_media')->insert($this->mediaData($villaId, $type, $image, 0));
    }

    private function mediaData(int $villaId, string $type, array $image, int $sort): array
    {
        return [
            'villa_id' => $villaId,
            'media_type' => $type,
            'path' => $image['path'],
            'alt_text' => $image['alt_text'],
            'source_url' => $image['source_url'],
            'sort_order' => $sort,
            'is_active' => 1,
            'created_at' => now(),
        ];
    }

    private function updateDemoDescription(int $villaId, ?string $short, ?string $description): void
    {
        $changes = [];
        if ($short && str_starts_with($short, 'Villa di ') && str_ends_with($short, 'Foto dan harga simulasi.')) {
            $changes['short_description'] = str_replace('Foto dan harga simulasi.', 'Harga simulasi.', $short);
        }
        if ($description === 'Data villa untuk demonstrasi portal N2K. Foto ilustrasi, harga, dan rincian menginap menggunakan data simulasi.') {
            $changes['description'] = 'Data villa untuk demonstrasi portal N2K. Harga dan rincian menginap menggunakan data simulasi.';
        }
        if ($changes) DB::table('villas')->where('id', $villaId)->update($changes);
    }
}
