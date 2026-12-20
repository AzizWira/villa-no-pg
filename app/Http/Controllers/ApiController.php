<?php
namespace App\Http\Controllers;

use App\Core\Csrf;
use App\Services\OpenAIService;
use App\Services\GoogleMapsCoordinateService;
use App\Services\PricingService;
use App\Services\VillaService;

final class ApiController
{
    public function mapCoordinates(GoogleMapsCoordinateService $service)
    {
        $validated = request()->validate(['url'=>'required|string|max:4096']);
        try {
            return response()->json(['ok'=>true,'data'=>$service->resolve($validated['url'])]);
        } catch (\InvalidArgumentException|\RuntimeException $e) {
            return response()->json(['ok'=>false,'message'=>$e->getMessage()],422);
        }
    }

    public function villas()
    {
        $ids = array_filter(explode(',', $_GET['ids'] ?? ''));
        $villas = (new VillaService())->cardsByIds($ids);
        foreach ($villas as &$villa) {
            $villa['image_url'] = upload_url($villa['primary_image']);
            $villa['detail_url'] = url('/villa/' . $villa['slug']);
        }
        return response()->json(['ok'=>true,'data'=>$villas]);
    }

    public function calendar(string $id)
    {
        $from = $_GET['from'] ?? date('Y-m-d');
        $to = $_GET['to'] ?? date('Y-m-d', strtotime('+365 days'));
        return response()->json(['ok'=>true,'data'=>(new PricingService())->calendar((int)$id,$from,$to)]);
    }

    public function quote(string $id)
    {
        $checkIn = $_GET['check_in'] ?? '';
        $checkOut = $_GET['check_out'] ?? '';
        if (!$checkIn || !$checkOut) return response()->json(['ok'=>false,'message'=>'Tanggal belum lengkap.'], 422);
        return response()->json(['ok'=>true,'data'=>(new PricingService())->quote((int)$id,$checkIn,$checkOut)]);
    }

    public function admins()
    {
        $ids = array_values(array_unique(array_filter(array_map('intval', explode(',', $_GET['villa_ids'] ?? '')))));
        if (!$ids) return response()->json(['ok'=>true,'data'=>[]]);
        $ph = implode(',', array_fill(0,count($ids),'?'));
        $admins = db()->all("SELECT u.id,u.name,u.whatsapp,u.avatar,GROUP_CONCAT(DISTINCT v.name ORDER BY v.name SEPARATOR ', ') unit_names
            FROM users u JOIN villa_admins va ON va.user_id=u.id JOIN villas v ON v.id=va.villa_id
            WHERE va.villa_id IN ($ph) AND v.status='active' AND v.deleted_at IS NULL AND u.role IN ('owner','admin') AND u.deleted_at IS NULL AND u.is_active=1 AND u.whatsapp IS NOT NULL AND u.whatsapp<>''
            GROUP BY u.id ORDER BY MIN(va.sort_order),u.name", $ids);
        return response()->json(['ok'=>true,'data'=>$admins]);
    }

    public function generalAdmins()
    {
        $admins = db()->all("SELECT id,name,whatsapp,avatar FROM users WHERE role IN ('owner','admin') AND is_active=1 AND whatsapp IS NOT NULL AND whatsapp<>'' AND deleted_at IS NULL ORDER BY name");
        return response()->json(['ok'=>true,'data'=>$admins]);
    }

    public function analytics()
    {
        Csrf::validate();
        $event = trim($_POST['event'] ?? '');
        $allowed = ['villa_impression','favorite_add','favorite_remove','compare_add','compare_remove','plan_add','plan_remove','plan_update','whatsapp_click','ota_click','maps_click','video_unit_click','video_route_click','search','chatbot_query'];
        if (!in_array($event,$allowed,true)) return response()->json(['ok'=>false],422);
        $villaId = !empty($_POST['villa_id']) ? (int)$_POST['villa_id'] : null;
        $rawMeta = (string) ($_POST['metadata'] ?? '{}');
        if (strlen($rawMeta)>2048) return response()->json(['ok'=>false],422);
        $meta = json_decode($rawMeta, true) ?: [];
        if (!is_array($meta)) return response()->json(['ok'=>false],422);
        analytics($event,$villaId,$meta);
        return response()->json(['ok'=>true]);
    }

    public function chat()
    {
        Csrf::validate();
        $now = time();
        $hits = array_values(array_filter(session('chat_hits', []), fn($t) => $t > $now - 3600));
        if (count($hits) >= 20) {
            return response()->json(['ok' => false, 'message' => 'Batas pertanyaan sementara tercapai. Coba kembali nanti.'], 429);
        }

        $question = trim((string) ($_POST['question'] ?? ''));
        if (mb_strlen($question)>1000) return response()->json(['ok'=>false,'message'=>'Pertanyaan maksimal 1000 karakter.'],422);
        if ($question === '') {
            return response()->json(['ok' => false, 'message' => 'Pertanyaan belum diisi.'], 422);
        }

        $hits[] = $now;
        session(['chat_hits' => $hits]);

        $history = json_decode((string) ($_POST['history'] ?? '[]'), true);
        if (! is_array($history)) $history = [];

        analytics('chatbot_query', null, ['length' => mb_strlen($question)]);
        $result = (new OpenAIService())->answer($question, $history);

        $links = [];
        if (! empty($result['villa_ids'])) {
            $cards = array_column((new VillaService())->cardsByIds($result['villa_ids']), null, 'id');
            foreach ($result['villa_ids'] as $id) {
                if (!isset($cards[$id])) continue;
                $villa = $cards[$id];
                $links[] = [
                    'id' => (int) $villa['id'],
                    'name' => $villa['name'],
                    'url' => url('/villa/' . $villa['slug']),
                ];
            }
        }

        return response()->json([
            'ok' => true,
            'answer' => $result['answer'],
            'villas' => $links,
            'mode' => $result['mode'] ?? 'database',
            'model' => $result['model'] ?? null,
        ]);
    }

    public function binderbyte()
    {
        $apiKey = (string) config('services.binderbyte.key', '');
        if (!$apiKey) return response()->json(['ok'=>false,'message'=>'API BinderByte belum dikonfigurasi.'],503);
        $type = $_GET['type'] ?? 'provinsi';
        $allowed = ['provinsi','kabupaten','kecamatan','kelurahan'];
        if (!in_array($type,$allowed,true)) return response()->json(['ok'=>false,'message'=>'Tipe wilayah tidak valid.'],422);
        $parent = (string) ($_GET['parent_id'] ?? '');
        if ($type !== 'provinsi' && !preg_match('/^[0-9.]{1,20}$/',$parent)) return response()->json(['ok'=>false,'message'=>'Pilih wilayah induk.'],422);
        $cacheKey = 'n2k:region:'.$type.':'.$parent;
        $cached = cache($cacheKey);
        if (is_array($cached)) return response()->json(['ok'=>true,'data'=>$cached]);
        $params = ['api_key'=>$apiKey];
        if ($type==='kabupaten') $params['id_provinsi']=$_GET['parent_id']??'';
        if ($type==='kecamatan') $params['id_kabupaten']=$_GET['parent_id']??'';
        if ($type==='kelurahan') $params['id_kecamatan']=$_GET['parent_id']??'';
        $endpoints = $type === 'provinsi' ? ['provinsi','povinsi'] : [$type];
        $json = null;
        foreach ($endpoints as $endpointType) {
            $url = 'https://api.binderbyte.com/wilayah/'.$endpointType.'?'.http_build_query($params);
            if (function_exists('curl_init')) {
                $ch=curl_init($url);curl_setopt_array($ch,[CURLOPT_RETURNTRANSFER=>true,CURLOPT_TIMEOUT=>8,CURLOPT_FOLLOWLOCATION=>true]);
                $raw=curl_exec($ch);$status=(int)curl_getinfo($ch,CURLINFO_HTTP_CODE);curl_close($ch);
                if($status<200||$status>=300)$raw=false;
            } else {
                $context = stream_context_create(['http'=>['timeout'=>8,'ignore_errors'=>true]]);
                $raw = @file_get_contents($url,false,$context);
            }
            $candidate=json_decode((string)$raw,true);
            if($candidate && !empty($candidate['result']) && is_array($candidate['value']??null)){$json=$candidate;break;}
        }
        if (!$json) return response()->json(['ok'=>false,'message'=>'Data wilayah gagal dimuat. Gunakan input manual.'],502);
        cache([$cacheKey=>$json['value']],now()->addDays(7));
        return response()->json(['ok'=>true,'data'=>$json['value']]);
    }
}
