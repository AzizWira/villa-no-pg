<?php

namespace Database\Seeders;

use App\Services\AvailabilityService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class DemoScenarioSeeder extends Seeder
{
    private const MARKER = 'demo_scenario_v1';
    private const VISITOR_PREFIX = 'n2k-demo-visitor:';
    private const NOTE_PREFIX = '[Demo N2K] ';

    public function run(): void
    {
        $owner = DB::table('users')->where('email','owner@n2k.test')->where('role','owner')->where('is_active',1)->whereNull('deleted_at')->first();
        $partner = DB::table('users')->where('email','mitra@n2k.test')->where('role','partner')->where('is_active',1)->whereNull('deleted_at')->first();
        if (!$owner || !$partner) return;

        $today = now()->startOfDay();
        DB::transaction(function () use ($owner,$partner,$today) {
            $marker = DB::table('site_content')->where('content_key',self::MARKER)->first();
            $generation = $today->toDateString().':v2';

            // Keep the actual listing catalog, and use only these known seed units for demo scenarios.
            $slugs = [
                'villa-panorama-d34','villa-valley-a1-by-n2k','villa-j-two-by-n2k','villa-bromo-a4-by-n2k',
                'villa-batu-indah-c8-by-n2k','villa-harmony-by-n2k','villa-tiara-batu-by-n2k','villa-ratimaya-b4-by-n2k',
                'villa-alma-by-n2k','n2k-one','villa-kayana-c3-by-n2k','villa-emerald-b11-by-n2k',
                'villa-emerald-g7-by-n2k','puri-bidadari-6-by-n2k','villa-tio-by-n2k','villa-tio-3-by-n2k',
                'villa-emerald-f3-by-n2k','villa-emerald-a9-by-n2k',
            ];
            $catalog = DB::table('villas')->whereIn('slug',$slugs)->whereNull('deleted_at')->get()->keyBy('slug');
            if ($catalog->isEmpty()) return;

            if (!$marker) {
                $this->seedPartnerScenario($catalog,$owner->id,$partner->id,$today);
                $this->seedReviews($catalog,$owner->id,$today);
                $this->seedCatalogExamples($catalog,$owner->id);
            }
            $this->seedPastReservations($catalog,$owner->id,$today);
            $active = DB::table('villas')->whereIn('slug',$slugs)->where('status','active')->whereNull('deleted_at')->orderBy('id')->get();
            $calendarUnits=$active->take(10)->merge($active->where('partner_id',$partner->id))->unique('id')->values();
            $this->seedCalendar($calendarUnits,$owner->id,$today);
            if (!$marker || $marker->content_value !== $generation) {
                $analyticsUnits=DB::table('villas')->whereIn('slug',$slugs)->whereIn('status',['active','review'])->whereNull('deleted_at')->orderBy('id')->get();
                $this->seedAnalytics($analyticsUnits,$today);
            }
            DB::table('site_content')->updateOrInsert(['content_key'=>self::MARKER],['content_value'=>$generation,'updated_by'=>$owner->id,'updated_at'=>now()]);
        });
    }

    private function seedPartnerScenario($catalog, int $ownerId, int $partnerId, $today): void
    {
        $owned = [];
        foreach (['villa-kayana-c3-by-n2k','villa-emerald-g7-by-n2k','villa-emerald-f3-by-n2k'] as $slug) {
            $unit = $catalog->get($slug);
            if (!$unit || $unit->status !== 'active' || ($unit->partner_id !== null && (int)$unit->partner_id !== $partnerId)) continue;
            DB::table('villas')->where('id',$unit->id)->update(['ownership_type'=>'partner','partner_id'=>$partnerId,'updated_at'=>now()]);
            $owned[] = $unit;
        }
        $cases = [
            ['new','pending',null,['name'=>'Pengajuan Unit Baru (Demo)','capacity'=>6,'bedrooms'=>3,'address'=>'Contoh alamat pengajuan mitra di Kota Batu','description'=>'Contoh pengajuan unit baru untuk demonstrasi proses persetujuan.'],''],
            ['new','rejected',null,['name'=>'Pengajuan Unit Revisi (Demo)','capacity'=>4,'description'=>'Contoh pengajuan yang ditolak.'],'[Demo N2K] Kelengkapan data belum memenuhi ketentuan.'],
        ];
        if (isset($owned[0])) {
            $unit = $owned[0];
            $cases[] = ['update','pending',$unit->id,['name'=>$unit->name,'description'=>$unit->description.' Contoh usulan penambahan informasi fasilitas.'],''];
            $cases[] = ['update','approved',$unit->id,['name'=>$unit->name,'capacity'=>$unit->capacity,'short_description'=>$unit->short_description],'[Demo N2K] Data pengajuan sesuai.'];
        }
        if (isset($owned[1])) $cases[] = ['update','revision',$owned[1]->id,['name'=>$owned[1]->name,'address'=>$owned[1]->address],'[Demo N2K] Mohon lengkapi foto terbaru.'];
        if (isset($owned[2])) {
            // The pending deletion state is public but unavailable; review unit remains in the catalog.
            $unit = $owned[2];
            $hasBooking = DB::table('reservations')->where('villa_id',$unit->id)->whereIn('status',['dp','paid'])->where('check_out','>',$today->toDateString())->exists();
            $hasPending = DB::table('partner_submissions')->where('villa_id',$unit->id)->whereIn('status',['pending','revision'])->exists();
            if (!$hasBooking && !$hasPending) {
                DB::table('villas')->where('id',$unit->id)->update(['status'=>'review','previous_status_before_review'=>'active','updated_at'=>now()]);
                $cases[] = ['delete','pending',$unit->id,['reason'=>'[Demo N2K] Contoh pengajuan penghentian unit.'],''];
            }
        }
        foreach ($cases as $index=>[$type,$status,$villaId,$payload,$notes]) {
            $payload['demo_scenario'] = true;
            $created = $today->copy()->subDays(2+$index)->addHours(9);
            $reviewed = $status !== 'pending' ? $created->copy()->addHours(3) : null;
            $id = DB::table('partner_submissions')->insertGetId([
                'partner_id'=>$partnerId,'villa_id'=>$villaId,'submission_type'=>$type,'status'=>$status,'payload_json'=>json_encode($payload,JSON_UNESCAPED_UNICODE),
                'decision_notes'=>$notes ?: null,'reviewed_by'=>$reviewed ? $ownerId : null,'reviewed_at'=>$reviewed,'created_at'=>$created,'updated_at'=>$reviewed ?? $created,
            ]);
            $this->audit($partnerId,'partner_submission','create','partner_submission',$id,$created,['type'=>$type,'villa_id'=>$villaId]);
            if ($reviewed) $this->audit($ownerId,'partner_submission',$status==='approved'?'approve':($status==='rejected'?'reject':'revision'),'partner_submission',$id,$reviewed,['status'=>$status]);
        }
    }

    private function seedReviews($catalog, int $ownerId, $today): void
    {
        $messages = [
            'Proses tanya ketersediaan melalui admin mudah. Informasi pada katalog membantu memilih unit.',
            'Contoh pengalaman menginap bersama keluarga. Foto galeri membantu melihat kondisi unit sebelum memesan.',
            'Proses konfirmasi tanggal berjalan lancar. Lokasi unit dapat ditemukan dari informasi peta.',
            'Contoh masukan tamu: informasi fasilitas dan waktu check-in perlu dikonfirmasi sebelum keberangkatan.',
        ];
        foreach ($catalog->values() as $index=>$unit) {
            // All synthetic reviews are visibly identified in the public review text.
            $count = $index % 3 + 2;
            for ($i=0;$i<$count;$i++) {
                $created = $today->copy()->subDays(2+($index*2+$i*5)%75)->addHours(14);
                $anonymous = ($index+$i)%5===0;
                $rating = [5,4,5,4,3][($index+$i)%5];
                $id = DB::table('reviews')->insertGetId([
                    'villa_id'=>$unit->id,'rating'=>$rating,'review_text'=>'[Ulasan demo] '.$messages[($index+$i)%count($messages)],
                    'reviewer_name'=>$anonymous?null:'Tamu Demo '.str_pad((string)($index*4+$i+1),2,'0',STR_PAD_LEFT),
                    'is_anonymous'=>$anonymous?1:0,'is_visible'=>($index===3&&$i===0)?0:1,'created_at'=>$created,'updated_at'=>$created,
                ]);
                DB::table('review_tokens')->insert(['villa_id'=>$unit->id,'token'=>'demo-'.bin2hex(random_bytes(24)),'created_by'=>$ownerId,'created_at'=>$created->copy()->subDay(),'used_at'=>$created,'used_ip'=>null]);
                if ($index===3&&$i===0) $this->audit($ownerId,'review','hide','review',$id,$created,['is_visible'=>0]);
            }
            if ($index<3) DB::table('review_tokens')->insert(['villa_id'=>$unit->id,'token'=>'demo-'.bin2hex(random_bytes(24)),'created_by'=>$ownerId,'created_at'=>$today->copy()->subDay(),'used_at'=>null,'used_ip'=>null]);
        }
    }

    private function seedCatalogExamples($catalog, int $ownerId): void
    {
        if (!DB::table('villas')->whereNull('deleted_at')->where('is_featured',1)->exists()) {
            $featured = $catalog->only(['villa-panorama-d34','villa-harmony-by-n2k','n2k-one'])->pluck('id');
            DB::table('villas')->whereIn('id',$featured)->where('status','active')->update(['is_featured'=>1,'updated_at'=>now()]);
        }
        $example=$catalog->get('villa-bromo-a4-by-n2k');
        if ($example && DB::table('villa_admins')->where('villa_id',$example->id)->count()===1) {
            $extra=DB::table('users')->whereIn('email',['rina@n2k.test','budi@n2k.test','owner@n2k.test'])->where('is_active',1)->whereNull('deleted_at')->whereIn('role',['admin','owner'])->whereNotIn('id',DB::table('villa_admins')->where('villa_id',$example->id)->pluck('user_id'))->orderBy('id')->value('id');
            if ($extra) DB::table('villa_admins')->insertOrIgnore(['villa_id'=>$example->id,'user_id'=>$extra,'sort_order'=>1,'created_at'=>now()]);
        }
        $first=$catalog->get('villa-tio-by-n2k');$second=$catalog->get('villa-tio-3-by-n2k');
        if ($first && $second && !$first->is_connection && !$second->is_connection && !DB::table('unit_connections')->whereIn('villa_id',[$first->id,$second->id])->orWhereIn('connected_villa_id',[$first->id,$second->id])->exists()) {
            $note=self::NOTE_PREFIX.'Contoh relasi dua unit untuk demonstrasi. Konfirmasikan akses antarbangunan kepada admin.';
            DB::table('unit_connections')->insert(['villa_id'=>min($first->id,$second->id),'connected_villa_id'=>max($first->id,$second->id),'notes'=>$note,'is_active'=>1,'created_at'=>now()]);
            DB::table('villas')->whereIn('id',[$first->id,$second->id])->update(['is_connection'=>1,'connection_notes'=>$note,'updated_at'=>now()]);
            $this->audit($ownerId,'villa','update','villa',$first->id,now(),['is_connection'=>1]);
        }
    }

    private function seedPastReservations($catalog, int $ownerId, $today): void
    {
        foreach ($catalog->values() as $index=>$unit) {
            $note=self::NOTE_PREFIX.'Riwayat menginap contoh';
            if (DB::table('reservations')->where('villa_id',$unit->id)->where('notes',$note)->exists()) continue;
            $from=$today->copy()->subDays(90+$index*2)->toDateString();
            $to=$today->copy()->subDays(88+$index*2)->toDateString();
            if (DB::table('reservations')->where('villa_id',$unit->id)->whereIn('status',['dp','paid'])->where('check_in','<',$to)->where('check_out','>',$from)->exists() || DB::table('availability_blocks')->where('villa_id',$unit->id)->where('status','active')->where('start_date','<',$to)->where('end_date','>',$from)->exists()) continue;
            $created=$today->copy()->subDays(95+$index*2)->addHours(10);
            $id=DB::table('reservations')->insertGetId(['villa_id'=>$unit->id,'check_in'=>$from,'check_out'=>$to,'source'=>$index%2?'Traveloka':'WhatsApp','status'=>'paid','guest_name'=>'Tamu Demo Riwayat '.($index+1),'guest_phone'=>null,'notes'=>$note,'created_by'=>$ownerId,'created_at'=>$created,'updated_at'=>$created]);
            $this->audit($ownerId,'reservation','create','reservation',$id,$created,['status'=>'paid']);
        }
    }

    private function seedCalendar($units, int $ownerId, $today): void
    {
        $service = new AvailabilityService();
        foreach ($units->values() as $index=>$unit) {
            $adminId = DB::table('villa_admins')->where('villa_id',$unit->id)->orderBy('sort_order')->value('user_id') ?? $ownerId;
            $offset = $index % 4;
            $scenarios = [[$offset+1,$offset+3,'paid','Traveloka'],[$offset+7,$offset+9,'dp','WhatsApp'],[$offset+13,$offset+15,'cancelled','Tiket.com']];
            foreach ($scenarios as $slot=>[$start,$end,$status,$source]) {
                $note = self::NOTE_PREFIX.'Reservasi contoh '.$slot;
                if (DB::table('reservations')->where('villa_id',$unit->id)->where('notes',$note)->where('check_out','>',$today->toDateString())->exists()) continue;
                $checkIn = $today->copy()->addDays($start)->toDateString();
                $checkOut = $today->copy()->addDays($end)->toDateString();
                DB::table('villas')->where('id',$unit->id)->lockForUpdate()->first();
                if ($status!=='cancelled') {
                    try { $service->assertRangeFree((int)$unit->id,$checkIn,$checkOut); } catch (\RuntimeException) { continue; }
                }
                $created = $today->copy()->subDays(1+$index%5)->addHours(10);
                $id = DB::table('reservations')->insertGetId([
                    'villa_id'=>$unit->id,'check_in'=>$checkIn,'check_out'=>$checkOut,'source'=>$source,'status'=>$status,
                    'guest_name'=>'Tamu Demo '.str_pad((string)($index*3+$slot+1),2,'0',STR_PAD_LEFT),'guest_phone'=>null,'notes'=>$note,
                    'created_by'=>$adminId,'created_at'=>$created,'updated_at'=>$created,
                ]);
                $this->audit($adminId,'reservation','create','reservation',$id,$created,['status'=>$status]);
                if ($status==='cancelled') $this->audit($adminId,'reservation','cancel','reservation',$id,$created->copy()->addHour(),['status'=>'cancelled']);
            }
            if ($index<5) {
                foreach ([[$offset+4,$offset+6,'blocked'],[$offset+10,$offset+12,'maintenance']] as [$start,$end,$type]) {
                    $note = self::NOTE_PREFIX.'Contoh '.($type==='blocked'?'blokir operasional':'perawatan unit');
                    if (DB::table('availability_blocks')->where('villa_id',$unit->id)->where('notes',$note)->where('end_date','>',$today->toDateString())->exists()) continue;
                    $from=$today->copy()->addDays($start)->toDateString();$to=$today->copy()->addDays($end)->toDateString();
                    try { $service->assertRangeFree((int)$unit->id,$from,$to); } catch (\RuntimeException) { continue; }
                    $id=DB::table('availability_blocks')->insertGetId(['villa_id'=>$unit->id,'start_date'=>$from,'end_date'=>$to,'block_type'=>$type,'notes'=>$note,'status'=>'active','created_by'=>$adminId,'created_at'=>now(),'updated_at'=>now()]);
                    $this->audit($adminId,'availability','create','availability_block',$id,now(),['block_type'=>$type]);
                }
                $note = self::NOTE_PREFIX.'Harga khusus akhir pekan / liburan';
                $from=$today->copy()->addDays(15+$offset)->toDateString();$to=$today->copy()->addDays(16+$offset)->toDateString();
                $price=DB::table('pricing_rules')->where('villa_id',$unit->id)->value('weekday_price');
                if ($price && !DB::table('special_prices')->where('villa_id',$unit->id)->where(function($query)use($note,$today,$from,$to){$query->where(function($q)use($note,$today){$q->where('notes',$note)->where('end_date','>=',$today->toDateString());})->orWhere(function($q)use($from,$to){$q->where('start_date','<=',$to)->where('end_date','>=',$from);});})->exists()) {
                    DB::table('special_prices')->insert(['villa_id'=>$unit->id,'start_date'=>$from,'end_date'=>$to,'price'=>round((float)$price*1.3,-4),'priority'=>100,'notes'=>$note,'created_by'=>$adminId,'created_at'=>now(),'updated_at'=>now()]);
                }
            }
        }
    }

    private function seedAnalytics($units, $today): void
    {
        if ($units->isEmpty()) return;
        // Replace only synthetic data, never actual visitor events.
        DB::table('analytics_events')->where('visitor_token','like',self::VISITOR_PREFIX.'%')->delete();
        $facilities=DB::table('facilities')->orderBy('id')->pluck('id')->all();
        $destinations=DB::table('destinations')->where('is_active',1)->orderBy('id')->pluck('id')->all();
        $adminByVilla=DB::table('villa_admins')->orderBy('sort_order')->get()->groupBy('villa_id');
        $platformByVilla=DB::table('ota_links')->where('is_active',1)->orderBy('sort_order')->get()->groupBy('villa_id');
        $rows=[];
        for ($day=364;$day>=0;$day--) {
            $date=$today->copy()->subDays($day);$sessions=$day<30?7+($day*13%12):2+($day*7%5);
            for ($session=0;$session<$sessions;$session++) {
                $unit=$units[($day*7+$session*3)%$units->count()];
                $visitor=self::VISITOR_PREFIX.$date->format('Ymd').'-'.$session;
                $time=$date->copy()->addMinutes(8*60+($session*29)%720);if($time>now())$time=now()->copy()->subSeconds($session);
                $add=function($name,$villaId,$metadata=[])use(&$rows,$visitor,$time){$rows[]=['event_name'=>$name,'villa_id'=>$villaId,'visitor_token'=>$visitor,'metadata_json'=>json_encode(['demo'=>true]+$metadata,JSON_UNESCAPED_UNICODE),'created_at'=>$time];};
                $add('villa_impression',$unit->id);$add('villa_view',$unit->id);
                if (($day+$session)%4===0) $add('villa_view',$unit->id);
                if (($day+$session)%3===0) $add('favorite_add',$unit->id);
                if (($day+$session)%5===0) $add('compare_add',$unit->id);
                if (($day+$session)%4===1) $add('plan_add',$unit->id);
                if (($day+$session)%4===2) $add('whatsapp_click',$unit->id,['source'=>'villa_detail','admin_id'=>$adminByVilla->get($unit->id)?->first()?->user_id]);
                if (($day+$session)%6===0 && $platformByVilla->has($unit->id)) $add('ota_click',$unit->id,['platform'=>$platformByVilla->get($unit->id)->first()->platform_name]);
                if ($session%3===0 && $facilities && $destinations) $add('search',null,['facility'=>$facilities[($day+$session)%count($facilities)],'destination'=>$destinations[($day*3+$session)%count($destinations)]]);
                if ($session%7===0) $add('maps_click',$unit->id);
                if ($session%9===0) $add('chatbot_query',null);
            }
            if (count($rows)>=400) {DB::table('analytics_events')->insert($rows);$rows=[];}
        }
        // Cover every unit and interaction in the seven-day demo, including the partner's units.
        foreach ($units->values() as $index=>$unit) {
            $date=$today->copy()->subDays(1+$index%6)->addHours(11);
            foreach (['favorite_add','compare_add','plan_add','whatsapp_click','ota_click'] as $eventIndex=>$event) {
                if ($event==='ota_click' && !$platformByVilla->has($unit->id)) continue;
                $visitor=self::VISITOR_PREFIX.'recent-'.$date->format('Ymd').'-'.$index.'-'.$eventIndex;
                $metadata=['demo'=>true];
                if ($event==='ota_click') $metadata['platform']=$platformByVilla->get($unit->id)->first()->platform_name;
                if ($event==='whatsapp_click') $metadata+=['source'=>'villa_detail','admin_id'=>$adminByVilla->get($unit->id)?->first()?->user_id];
                $rows[]=['event_name'=>'villa_view','villa_id'=>$unit->id,'visitor_token'=>$visitor,'metadata_json'=>json_encode(['demo'=>true]),'created_at'=>$date];
                $rows[]=['event_name'=>$event,'villa_id'=>$unit->id,'visitor_token'=>$visitor,'metadata_json'=>json_encode($metadata),'created_at'=>$date->copy()->addMinutes(2)];
            }
        }
        if ($rows) DB::table('analytics_events')->insert($rows);
    }

    private function audit(int $userId,string $module,string $action,string $type,int $objectId,$date,array $data): void
    {
        DB::table('audit_logs')->insert(['user_id'=>$userId,'module'=>$module,'action'=>$action,'object_type'=>$type,'object_id'=>$objectId,'before_json'=>null,'after_json'=>json_encode(['demo'=>true]+$data,JSON_UNESCAPED_UNICODE),'ip_address'=>null,'created_at'=>$date]);
    }
}
