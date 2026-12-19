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
        // All incomplete listings remain draft and location_verified remains false.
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
        foreach ($villas as [$name,$slug,$address,$district,$village,$latitude,$longitude,$ota]) {
            [$capacity,$bedrooms,$facilities] = $details[$slug] ?? [0,0,[]];
            $approximate = $latitude === null || $longitude === null;
            if ($approximate) {
                [$latitude,$longitude] = $specificArea[$slug] ?? $areas[$village] ?? [null,null];
            }
            $existing = DB::table('villas')->where('slug',$slug)->orWhere('name',$name)->first();
            if ($existing) {
                if ($existing->status === 'draft' && $ota && !DB::table('ota_links')->where('villa_id',$existing->id)->where('platform_name','Traveloka')->exists()) {
                    DB::table('ota_links')->insert(['villa_id'=>$existing->id,'platform_name'=>'Traveloka','url'=>$ota,'sort_order'=>0,'is_active'=>1,'created_at'=>now(),'updated_at'=>now()]);
                }
                if ($existing->status === 'draft' && $existing->short_description === 'Data katalog awal. Kelengkapan unit menunggu verifikasi admin.') {
                    $id = $existing->id;
                    if (!$existing->location_verified && $existing->latitude === null && $existing->longitude === null && $latitude !== null) {
                        DB::table('villas')->where('id',$id)->update(['latitude'=>$latitude,'longitude'=>$longitude,'updated_at'=>now()]);
                    }
                    if ((int)$existing->capacity === 1 && (int)$existing->bedrooms === 0) {
                        DB::table('villas')->where('id',$id)->update(['capacity'=>$capacity,'bedrooms'=>$bedrooms,'updated_at'=>now()]);
                    }
                    $this->seedFacilities($id,$facilities);
                }
                continue;
            }
            $id = DB::table('villas')->insertGetId([
                'name'=>$name,'slug'=>$slug,'address'=>$address,'province'=>'Jawa Timur','city'=>'Kota Batu','district'=>$district,'capacity'=>$capacity,'bedrooms'=>$bedrooms,
                'village'=>$village,'latitude'=>$latitude,'longitude'=>$longitude,'ownership_type'=>'n2k','status'=>'draft',
                'short_description'=>'Data katalog awal. Kelengkapan unit menunggu verifikasi admin.',
                'created_at'=>now(),'updated_at'=>now(),
            ]);
            DB::table('villa_media')->insert(['villa_id'=>$id,'media_type'=>'primary','path'=>'villas/placeholder-1.svg','alt_text'=>$name,'sort_order'=>0,'is_active'=>1,'created_at'=>now()]);
            DB::table('pricing_rules')->insert(['villa_id'=>$id,'weekday_price'=>null,'weekend_price'=>null,'weekend_days_json'=>'[6]','updated_at'=>now()]);
            $this->seedFacilities($id,$facilities);
            if ($ota) DB::table('ota_links')->insert(['villa_id'=>$id,'platform_name'=>'Traveloka','url'=>$ota,'sort_order'=>0,'is_active'=>1,'created_at'=>now(),'updated_at'=>now()]);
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
