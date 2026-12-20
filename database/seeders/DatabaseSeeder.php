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
                    $this->call([ListingVillaGallerySeeder::class, DemoScenarioSeeder::class]);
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
            $this->call([ListingVillaGallerySeeder::class, DemoScenarioSeeder::class]);
        });
    }

    private function seedExpandedCatalog(): void
    {
        // Coordinates from published geographic records, not live geocoding.
        $destinations = [
            // GeoNames Pujon: https://www.geonames.org/1630566/pujon.html
            ['Pujon (titik referensi)','Lokasi Penting','Pujon Lor, Kecamatan Pujon, Kabupaten Malang',-7.84350,112.46900],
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
        // Published listings use original listing photography and approximate area pins where documented.
        // Location accuracy remains unverified until the actual pin is checked.
        $villas = [
            ['Villa Batu Panorama D34 by N2K','villa-panorama-d34','Jl. Panglima Sudirman No. 112, Batu Panorama Real Estate D34, Kota Batu','Batu','Pesanggrahan',-7.8656,112.5157,'https://www.traveloka.com/en-sg/hotel/indonesia/villa-batu-panorama-d34-by-n2k-3000020016088'],
            ['Villa Valley A1 by N2K','villa-valley-a1-by-n2k','Perumahan Imam Bonjol Valley B4, Batu','Batu',null,-7.879333,112.529938,'https://www.traveloka.com/en-en/hotel/indonesia/villa-valley-a1-with-private-pool-by-n2k-3000020013873'],
            ['Villa J Two by N2K','villa-j-two-by-n2k','4H52+7WJ, Beji, Junrejo, Kota Batu','Junrejo','Beji',-7.8917875,112.5522656,'https://www.traveloka.com/id-id/hotel/indonesia/villa-j---two-with-private-pool-by-n2k-9000007715168'],
            ['Villa Bromo A4 by N2K','villa-bromo-a4-by-n2k','Perum Kusuma Pesanggrahan Blok Bromo A4, Jl. Suropati, Batu','Batu','Pesanggrahan',null,null,'https://www.traveloka.com/id-id/hotel/indonesia/villa-bromo-a4-with-private-pool-by-n2k-9000000967022'],
            ['Villa Batu Indah C8 by N2K','villa-batu-indah-c8-by-n2k','Perum Batu Citra Indah Blok C8, Jl. Alternatif Batu Malang, Temas','Junrejo',null,null,null,'https://www.traveloka.com/id-id/hotel/indonesia/villa-batu-indah-c-8-with-private-mini-pool-by-n2k-9000003251539'],
            ['Villa Harmony by N2K','villa-harmony-by-n2k','Jl. Kapten Ibnu No. 14, Sisir, Batu','Batu','Sisir',null,null,'https://www.traveloka.com/id-id/hotel/indonesia/villa-harmony-with-private-pool-by-n2k-9000005590489'],
            ['Villa Tiara Batu by N2K','villa-tiara-batu-by-n2k','Jl. Simpang Imam Bonjol Atas No. 53, Batu','Batu',null,null,null,'https://www.traveloka.com/id-id/hotel/indonesia/villa-tiara-batu-by-n2k-9000000745107'],
            ['Villa Ratimaya B4 by N2K','villa-ratimaya-b4-by-n2k','Jl. Sultan Hasan Halim, Batu','Batu',null,null,null,'https://www.traveloka.com/id-id/hotel/indonesia/villa-ratimaya-b4-by-n2k-9000000122477'],
            ['Villa Alma by N2K','villa-alma-by-n2k','Jl. Perumahan Bukit, Jl. Raya Songgoriti RT 04 RW 02, Songgokerto, Batu','Batu','Songgokerto',null,null,'https://www.traveloka.com/id-id/hotel/indonesia/villa-alma-with-private-mini-pool-by-n2k-9000002456178'],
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
        // D34: Ruang Nyaman listing 3000020016088 lists six guests and three bedrooms.
        // Bromo A4: Traveloka Malang villa guide lists six guests and three bedrooms.
        // Emerald G7: Penginapan.net lists six guests and two bedrooms.
        // Remaining capacities use published room/review information or conservative demo estimates.
        $estimatedCapacities = ['villa-j-two-by-n2k','villa-batu-indah-c8-by-n2k','villa-harmony-by-n2k','villa-tiara-batu-by-n2k','villa-alma-by-n2k','villa-kayana-c3-by-n2k','villa-emerald-b11-by-n2k','puri-bidadari-6-by-n2k','villa-tio-by-n2k','villa-tio-3-by-n2k','villa-emerald-f3-by-n2k','villa-emerald-a9-by-n2k'];
        $details = [
            'villa-panorama-d34'=>[6,3,[]],
            'villa-valley-a1-by-n2k'=>[5,2,['Private Pool','Karaoke']],
            'villa-j-two-by-n2k'=>[4,2,['Private Pool','Wi-Fi','Parkir Luas']],
            'villa-bromo-a4-by-n2k'=>[6,3,['Private Pool']],
            'villa-batu-indah-c8-by-n2k'=>[4,2,['Private Pool','Wi-Fi']],
            'villa-harmony-by-n2k'=>[8,4,['Private Pool','Wi-Fi']],
            'villa-tiara-batu-by-n2k'=>[10,0,['Wi-Fi']],
            'villa-ratimaya-b4-by-n2k'=>[8,4,['Wi-Fi','Karaoke','Dapur Lengkap']],
            'villa-alma-by-n2k'=>[4,2,['Private Pool','Karaoke','Wi-Fi']],
            'n2k-one'=>[8,0,['Private Pool','Karaoke']],
            'villa-kayana-c3-by-n2k'=>[4,2,[]],
            'villa-emerald-b11-by-n2k'=>[4,0,['Wi-Fi']],
            'villa-emerald-g7-by-n2k'=>[6,2,[]],
            'puri-bidadari-6-by-n2k'=>[4,0,['Private Pool','Wi-Fi','Karaoke']],
            'villa-tio-by-n2k'=>[20,0,['Private Pool','Wi-Fi','Karaoke']],
            'villa-tio-3-by-n2k'=>[6,0,['Private Pool']],
            'villa-emerald-f3-by-n2k'=>[6,2,['Wi-Fi']],
            'villa-emerald-a9-by-n2k'=>[8,4,['Private Pool']],
        ];
        $demoAdmins = DB::table('users')->whereIn('email',['owner@n2k.test','rina@n2k.test','budi@n2k.test'])
            ->whereIn('role',['owner','admin'])->where('is_active',1)->whereNull('deleted_at')->orderBy('id')->pluck('id')->all();
        foreach ($villas as $index => [$name,$slug,$address,$district,$village,$latitude,$longitude,$ota]) {
            [$capacity,$bedrooms,$facilities] = $details[$slug];
            $capacityIsEstimate = in_array($slug,$estimatedCapacities,true);
            $capacityNote = $capacityIsEstimate ? ' Kapasitas awal merupakan estimasi demo; konfirmasikan kepada admin N2K.' : '';
            if ($latitude === null || $longitude === null) {
                [$latitude,$longitude] = $specificArea[$slug] ?? $areas[$village] ?? [null,null];
            }
            $existing = DB::table('villas')->where('slug',$slug)->orWhere('name',$name)->first();
            if ($existing && ($existing->status !== 'draft' || $existing->deleted_at !== null ||
                $existing->short_description !== 'Data katalog awal. Kelengkapan unit menunggu verifikasi admin.')) {
                if ($existing->status === 'active' && $existing->deleted_at === null) {
                    $repair = [];
                    if ((int)$existing->capacity < 1) {
                        $repair['capacity'] = $capacity;
                        if ($capacityIsEstimate) {
                            $repair['description'] = trim(($existing->description ?? '').$capacityNote);
                            $repair['short_description'] = mb_substr('Kapasitas estimasi. '.($existing->short_description ?: 'Villa di '.$address.'.'),0,300);
                        }
                    }
                    if ((int)$existing->bedrooms < 1 && $bedrooms > 0) $repair['bedrooms'] = $bedrooms;
                    if ($existing->latitude === null || $existing->longitude === null) {
                        $repair['latitude'] = $latitude; $repair['longitude'] = $longitude;
                        $repair['location_verified'] = 0;
                    }
                    if ($repair) DB::table('villas')->where('id',$existing->id)->update($repair+['updated_at'=>now()]);
                    if ($demoAdmins && !DB::table('villa_admins')->join('users','users.id','=','villa_admins.user_id')->where('villa_id',$existing->id)->where('users.is_active',1)->whereNull('users.deleted_at')->whereIn('users.role',['owner','admin'])->exists()) {
                        DB::table('villa_admins')->insertOrIgnore(['villa_id'=>$existing->id,'user_id'=>$demoAdmins[$index % count($demoAdmins)],'sort_order'=>0,'created_at'=>now()]);
                    }
                }
                continue;
            }

            // Demo rates remain estimates pending confirmation by N2K.
            $weekdayPrice = 750000 + $index % 6 * 150000;
            $weekendPrice = (int)(ceil($weekdayPrice * 1.25 / 50000) * 50000);
            $bathrooms = 0;
            $data = [
                'capacity'=>$capacity,'bedrooms'=>$bedrooms,'bathrooms'=>$bathrooms,
                'latitude'=>$existing->latitude ?? $latitude,'longitude'=>$existing->longitude ?? $longitude,
                'status'=>'active',
                'short_description'=>($capacityIsEstimate ? 'Kapasitas estimasi. ' : '').'Villa di '.$address.'.',
                'description'=>'Foto dan alamat bersumber dari listing reservasi N2K. Tarif merupakan estimasi demo; konfirmasikan harga dan rincian menginap kepada admin.'.$capacityNote,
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

            DB::table('pricing_rules')->insertOrIgnore(['villa_id'=>$id,'weekday_price'=>$weekdayPrice,'weekend_price'=>$weekendPrice,'weekend_days_json'=>'[6]','updated_at'=>now()]);
            DB::table('pricing_rules')->where('villa_id',$id)->whereNull('weekday_price')->update(['weekday_price'=>$weekdayPrice,'updated_at'=>now()]);
            DB::table('pricing_rules')->where('villa_id',$id)->whereNull('weekend_price')->update(['weekend_price'=>$weekendPrice,'updated_at'=>now()]);

            $this->seedFacilities($id,$facilities);
            $categories = $capacity > 0 ? [$capacity >= 10 ? 'vila-rombongan' : 'vila-keluarga'] : [];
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
