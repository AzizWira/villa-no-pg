<?php

namespace Database\Seeders;

use App\Services\MapService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        DB::transaction(function () {
            // The legacy fixture is installed once on an entirely fresh database.
            // Existing records are preserved, including credentials and operational data.
            foreach (['users','villas','facilities','categories','destinations'] as $table) {
                if (DB::table($table)->exists()) {
                    $this->seedExpandedCatalog();
                    $this->call([ListingVillaGallerySeeder::class, DemoVillaGallerySeeder::class]);
                    return;
                }
            }
            $sql = file_get_contents(database_path('sql/seed.mysql.sql'));
            foreach (preg_split('/;\s*(?:\r?\n|$)/', $sql) ?: [] as $statement) {
                if (trim($statement) !== '') DB::unprepared(trim($statement));
            }
            foreach (['owner@n2k.test'=>'N2KOwner123!','rina@n2k.test'=>'N2KAdmin123!','budi@n2k.test'=>'N2KAdmin123!','mitra@n2k.test'=>'N2KMitra123!'] as $email=>$password) {
                DB::table('users')->where('email',$email)->update(['password'=>Hash::make($password)]);
            }
            $this->seedExpandedCatalog();
            $this->call([ListingVillaGallerySeeder::class, DemoVillaGallerySeeder::class]);
        });
    }

    private function seedExpandedCatalog(): void
    {
        // Correct the legacy Panorama fixture's neighborhood. This is a complex-level
        // approximation from two nearby published locations, pending operator confirmation.
        foreach (['villa-panorama-d34'=>[-7.8757,112.5235],'villa-panorama-d35'=>[-7.8759,112.5238]] as $slug=>[$oldLat,$oldLng]) {
            DB::table('villas')->where('slug',$slug)->where('address','Kawasan Villa Panorama, Kota Batu')
                ->where('latitude',$oldLat)->where('longitude',$oldLng)->where('location_verified',0)
                ->update(['address'=>'Perumahan Batu Panorama, Jl. Panglima Sudirman No. 112, Pesanggrahan, Kota Batu',
                    'village'=>'Pesanggrahan','latitude'=>-7.8656,'longitude'=>112.5157,'updated_at'=>now()]);
        }

        // Coordinates from published geographic records, not live geocoding.
        $destinations = [
            ['Eco Green Park','Wisata','Jl. Oro-Oro Ombo No. 9A, Batu',-7.887733,112.526632],
            ['RS Baptis Batu','Kesehatan','Tlekung, Junrejo, Kota Batu',-7.90594,112.53843],
            ['Lippo Plaza Batu','Pusat Perbelanjaan','Jl. Diponegoro No. 1, Sisir, Kota Batu',-7.878699,112.534753],
            ['Museum Satwa','Wisata','Jl. Oro-Oro Ombo No. 9, Kota Batu',-7.8886389,112.5300833],
            ['Jatim Park 3','Wisata','Jl. Ir. Soekarno No. 144, Beji, Junrejo',-7.8963375,112.5530469],
            ['Taman Rekreasi Selecta','Wisata','Tulungrejo, Bumiaji, Kota Batu',-7.81858,112.52589],
            ['Coban Rondo','Wisata','Pandesari, Pujon, Kabupaten Malang',-7.88473,112.47697],
            ['Florawisata Santerra','Wisata','Pandesari, Pujon, Kabupaten Malang',-7.85414,112.48577],
            ['Obgin RSHB Batu','Kesehatan','Area RS Bhayangkara Hasta Brata, Kota Batu',-7.87178,112.52384],
            ['Taman Makam Pahlawan Batu','Lokasi Penting','Ngaglik, Kota Batu',-7.87429,112.52106],

        ];
        DB::table('destinations')->where('name','Jatim Park 3')->where('latitude',-7.89625)->where('longitude',112.55306)
            ->update(['latitude'=>-7.8963375,'longitude'=>112.5530469,'updated_at'=>now()]);
        DB::table('villas')->where('slug','villa-j-two-by-n2k')->where('status','draft')->where('latitude',-7.89188)->where('longitude',112.55231)
            ->update(['latitude'=>-7.8917875,'longitude'=>112.5522656,'updated_at'=>now()]);
        foreach ($destinations as $index => [$name,$category,$address,$latitude,$longitude]) {
            DB::table('destinations')->insertOrIgnore([
                'name'=>$name,'category'=>$category,'address'=>$address,'latitude'=>$latitude,'longitude'=>$longitude,
                'sort_order'=>10+$index,'is_active'=>1,'created_at'=>now(),'updated_at'=>now(),
            ]);
        }

        // Known N2K listings. Published building pins take precedence. Other units
        // use a documented neighborhood pin as a starting point for the admin.
        // Demo listings are active with sample pricing and illustrated media.
        // Location accuracy remains unverified until the actual pin is checked.
        $villas = [
            ['Villa Valley A1 by N2K','villa-valley-a1-by-n2k','Perumahan Imam Bonjol Valley, Batu','Batu',null,-7.879333,112.529938,'https://www.traveloka.com/en-en/hotel/indonesia/villa-valley-a1-with-private-pool-by-n2k-3000020013873'],
            ['Villa J Two by N2K','villa-j-two-by-n2k','4H52+7WJ, Beji, Junrejo, Kota Batu','Junrejo','Beji',-7.8917875,112.5522656,'https://www.traveloka.com/id-id/hotel/indonesia/villa-j---two-with-private-pool-by-n2k-9000007715168'],
            ['Villa Bromo A4 by N2K','villa-bromo-a4-by-n2k','Perum Kusuma Pesanggrahan Blok Bromo A4, Jl. Suropati, Batu','Batu','Pesanggrahan',null,null,'https://www.traveloka.com/id-id/hotel/indonesia/villa-bromo-a4-with-private-pool-by-n2k-9000000967022'],
            ['Villa Batu Indah C8 by N2K','villa-batu-indah-c8-by-n2k','Perum Batu Citra Indah Blok C8, Jl. Alternatif Batu Malang','Junrejo',null,null,null,'https://www.traveloka.com/id-id/hotel/indonesia/villa-batu-indah-c-8-with-private-mini-pool-by-n2k-9000003251539'],
            ['Villa Harmony by N2K','villa-harmony-by-n2k','Jl. Kapten Ibnu No. 14, Sisir, Batu','Batu','Sisir',null,null,'https://www.traveloka.com/id-id/hotel/indonesia/villa-harmony-with-private-pool-by-n2k-9000005590489'],
            ['Villa Tiara Batu by N2K','villa-tiara-batu-by-n2k','Jl. Simpang Imam Bonjol Atas No. 53, Batu','Batu',null,null,null,'https://www.traveloka.com/id-id/hotel/indonesia/villa-tiara-batu-by-n2k-9000000745107'],
            ['Villa Ratimaya B4 by N2K','villa-ratimaya-b4-by-n2k','Jl. Sultan Hasan Halim, Batu','Batu',null,null,null,'https://www.traveloka.com/id-id/hotel/indonesia/villa-ratimaya-b4-by-n2k-9000000122477'],
            ['Villa Alma by N2K','villa-alma-by-n2k','Songgokerto, Batu','Batu','Songgokerto',null,null,'https://www.traveloka.com/id-id/hotel/indonesia/villa-alma-with-private-mini-pool-by-n2k-9000002456178'],
            ['N2K One','n2k-one','Jl. Sabariman RT 01 RW 08, Binangun, Bumiaji','Bumiaji','Pandanrejo',null,null,'https://www.traveloka.com/en-id/hotel/indonesia/n2k-one-with-private-pool-9000001136913'],
            ['Villa Kayana C3 by N2K','villa-kayana-c3-by-n2k','Perumahan Kayana Blok C3, Mojorejo','Junrejo','Mojorejo',null,null,'https://www.traveloka.com/id-id/hotel/indonesia/villa-kayana-c3-by-n2k-9000000309705'],
            ['Villa Emerald B11 by N2K','villa-emerald-b11-by-n2k','Emerald Blok B11, Mojorejo','Junrejo','Mojorejo',null,null,'https://www.traveloka.com/id-id/hotel/indonesia/villa-emerald-b11-by-n2k-9000000928059'],
            ['Villa Emerald G7 by N2K','villa-emerald-g7-by-n2k','Emerald Blok G7, Mojorejo','Junrejo','Mojorejo',null,null,'https://www.traveloka.com/id-id/hotel/indonesia/villa-emerald-g7-by-n2k-3000020013082'],
            ['Puri Bidadari 6 by N2K','puri-bidadari-6-by-n2k','Puri Bidadari No. 6, Jl. Songgoriti','Batu','Songgokerto',null,null,'https://www.traveloka.com/id-id/hotel/indonesia/puri-bidadari-6-with-private-mini-pool-by-n2k-9000000974695'],
            ['Villa Tio by N2K','villa-tio-by-n2k','Jl. Sarimun No. 30, RW 01, Beji','Junrejo','Beji',null,null,'https://www.traveloka.com/id-id/hotel/indonesia/villa-tio-with-private-pool-by-n2k-9000000984266'],
            ['Villa Tio 3 by N2K','villa-tio-3-by-n2k','Jl. Sarimun No. 30, RT 02 RW 01, Beji','Junrejo','Beji',null,null,'https://www.traveloka.com/id-id/hotel/indonesia/villa-tio-3-with-private-pool-by-n2k-9000002763046'],
            ['Villa Emerald F3 by N2K','villa-emerald-f3-by-n2k','Jl. Mojorejo, Blok F3','Junrejo','Mojorejo',null,null,'https://www.traveloka.com/id-id/hotel/indonesia/villa-emerald-f3-by-n2k-9000000925708'],
            ['Villa Emerald A9 by N2K','villa-emerald-a9-by-n2k','4H36+JHP, Mojorejo, Blok A9','Junrejo','Mojorejo',-7.8959125,112.5614531,'https://www.traveloka.com/en-ph/hotel/indonesia/villa-emerald-a9-with-private-pool-by-n2k--9000007763777'],

        ];
        $areas = [
            'Pesanggrahan'=>[-7.87286,112.51405],
            'Songgokerto'=>[-7.8663,112.5074],
            'Beji'=>[-7.89228,112.54821],
            'Mojorejo'=>[-7.90036,112.55847],
            'Pandanrejo'=>[-7.8641,112.53897],
            'Sisir'=>[-7.8783,112.5264],
        ];
        $specificArea = [
            'villa-batu-indah-c8-by-n2k'=>$areas['Beji'],
            'villa-tiara-batu-by-n2k'=>[-7.88132,112.53043],
            'villa-ratimaya-b4-by-n2k'=>$areas['Songgokerto'],
        ];
        $details = [
            'villa-valley-a1-by-n2k'=>[5,2,['Private Pool','Karaoke']],
            'villa-j-two-by-n2k'=>[0,0,['Private Pool','Wi-Fi','Parkir Luas']],
            'villa-bromo-a4-by-n2k'=>[0,0,['Private Pool']],
            'villa-batu-indah-c8-by-n2k'=>[0,0,['Private Pool','Wi-Fi']],
            'villa-harmony-by-n2k'=>[0,0,['Private Pool','Wi-Fi']],
            'villa-tiara-batu-by-n2k'=>[0,0,['Wi-Fi']],
            'villa-ratimaya-b4-by-n2k'=>[8,4,['Wi-Fi','Karaoke','Dapur Lengkap']],
            'villa-alma-by-n2k'=>[0,2,['Private Pool','Karaoke','Wi-Fi']],
            'n2k-one'=>[8,0,['Private Pool','Karaoke']],
            'villa-kayana-c3-by-n2k'=>[0,2,[]],
            'villa-emerald-b11-by-n2k'=>[0,0,['Wi-Fi']],
            'puri-bidadari-6-by-n2k'=>[0,0,['Private Pool','Wi-Fi','Karaoke']],
            'villa-tio-by-n2k'=>[0,0,['Private Pool','Wi-Fi','Karaoke']],
            'villa-tio-3-by-n2k'=>[0,0,['Private Pool']],
            'villa-emerald-f3-by-n2k'=>[0,0,['Wi-Fi']],
            'villa-emerald-a9-by-n2k'=>[0,0,['Private Pool']],
        ];
        $demoAdmins = DB::table('users')->whereIn('email',['owner@n2k.test','rina@n2k.test','budi@n2k.test'])
            ->whereIn('role',['owner','admin'])->where('is_active',1)->whereNull('deleted_at')->orderBy('id')->pluck('id')->all();
        foreach ($villas as $index => [$name,$slug,$address,$district,$village,$latitude,$longitude,$ota]) {
            [$capacity,$bedrooms,$facilities] = $details[$slug] ?? [0,0,[]];
            if ($latitude === null || $longitude === null) {
                [$latitude,$longitude] = $specificArea[$slug] ?? $areas[$village] ?? [null,null];
            }
            $existing = DB::table('villas')->where('slug',$slug)->orWhere('name',$name)->first();
            if ($existing && ($existing->status !== 'draft' || $existing->deleted_at !== null ||
                $existing->short_description !== 'Data katalog awal. Kelengkapan unit menunggu verifikasi admin.')) {
                continue;
            }

            // Stable example values ensure filters, quotes and availability can be exercised.
            $capacity = max($capacity,(int)($existing->capacity ?? 0));
            if ($capacity < 2) $capacity = [6,8,10,12,15,20][$index % 6];
            $bedrooms = max($bedrooms,(int)($existing->bedrooms ?? 0),1);
            if ($bedrooms === 1) $bedrooms = max(2,(int)ceil($capacity/4));
            $bathrooms = max((int)($existing->bathrooms ?? 0),(int)ceil($bedrooms/2));
            $weekdayPrice = 350000 + $capacity * 75000 + (in_array('Private Pool',$facilities,true) ? 200000 : 0);
            $weekendPrice = (int)(ceil($weekdayPrice * 1.25 / 50000) * 50000);
            $data = [
                'capacity'=>$capacity,'bedrooms'=>$bedrooms,'bathrooms'=>$bathrooms,
                'latitude'=>$existing->latitude ?? $latitude,'longitude'=>$existing->longitude ?? $longitude,
                'status'=>'active',
                'short_description'=>'Villa di '.$address.'. Foto dan harga simulasi.',
                'description'=>'Data villa untuk demonstrasi portal N2K. Foto ilustrasi, harga, dan rincian menginap menggunakan data simulasi.',
                'updated_at'=>now(),
            ];

            if ($existing) {
                $id = $existing->id;
                DB::table('villas')->where('id',$id)->update($data);
            } else {
                $id = DB::table('villas')->insertGetId(array_merge($data,[
                    'name'=>$name,'slug'=>$slug,'address'=>$address,'province'=>'Jawa Timur','city'=>'Kota Batu',
                    'district'=>$district,'village'=>$village,'ownership_type'=>'n2k','created_at'=>now(),
                ]));
            }

            $imageNumber = $index % 6 + 1;
            $primaryPath = 'villas/villa-'.$imageNumber.'.svg';
            DB::table('villa_media')->where('villa_id',$id)->where('media_type','primary')
                ->where('path','villas/placeholder-1.svg')->where('is_active',1)->update(['path'=>$primaryPath,'alt_text'=>'Ilustrasi '.$name]);
            foreach (['primary'=>$primaryPath,'banner'=>'villas/villa-'.$imageNumber.'-wide.svg'] as $type=>$path) {
                if (!DB::table('villa_media')->where('villa_id',$id)->where('media_type',$type)->where('is_active',1)->exists()) {
                    DB::table('villa_media')->insert(['villa_id'=>$id,'media_type'=>$type,'path'=>$path,'alt_text'=>'Ilustrasi '.$name,'sort_order'=>0,'is_active'=>1,'created_at'=>now()]);
                }
            }
            DB::table('pricing_rules')->insertOrIgnore(['villa_id'=>$id,'weekday_price'=>$weekdayPrice,'weekend_price'=>$weekendPrice,'weekend_days_json'=>'[6]','updated_at'=>now()]);
            DB::table('pricing_rules')->where('villa_id',$id)->whereNull('weekday_price')->update(['weekday_price'=>$weekdayPrice,'updated_at'=>now()]);
            DB::table('pricing_rules')->where('villa_id',$id)->whereNull('weekend_price')->update(['weekend_price'=>$weekendPrice,'updated_at'=>now()]);

            $this->seedFacilities($id,array_unique(array_merge($facilities,['Wi-Fi','Dapur Lengkap','Water Heater'])));
            $categories = [$capacity >= 10 ? 'vila-rombongan' : 'vila-keluarga'];
            if (in_array('Private Pool',$facilities,true)) $categories[] = 'private-pool';
            foreach (DB::table('categories')->whereIn('slug',$categories)->pluck('id') as $category) {
                DB::table('villa_categories')->insertOrIgnore(['villa_id'=>$id,'category_id'=>$category]);
            }
            if ($demoAdmins && !DB::table('villa_admins')->where('villa_id',$id)->exists()) {
                DB::table('villa_admins')->insertOrIgnore(['villa_id'=>$id,'user_id'=>$demoAdmins[$index % count($demoAdmins)],'sort_order'=>0,'created_at'=>now()]);
            }
            if ($ota && !DB::table('ota_links')->where('villa_id',$id)->where('platform_name','Traveloka')->exists()) {
                DB::table('ota_links')->insert(['villa_id'=>$id,'platform_name'=>'Traveloka','url'=>$ota,'sort_order'=>0,'is_active'=>1,'created_at'=>now(),'updated_at'=>now()]);
            }
        }
        foreach (DB::table('villas')->whereNull('deleted_at')->whereNotNull('latitude')->whereNotNull('longitude')->pluck('id') as $id) {
            MapService::syncDistances((int)$id);
        }
    }
    private function seedFacilities(int $id, array $names): void
    {
        foreach (DB::table('facilities')->whereIn('name',$names)->pluck('id') as $facility) {
            DB::table('villa_facilities')->insertOrIgnore(['villa_id'=>$id,'facility_id'=>$facility]);
        }
    }
}
