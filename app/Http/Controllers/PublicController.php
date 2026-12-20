<?php
namespace App\Http\Controllers;

use App\Services\VillaService;

final class PublicController
{
    public function home()
    {
        $service = new VillaService();
        $active = $service->active();
        $featured = array_slice($active, 0, 6);
        $heroPhotos = [];
        foreach ($active as $villa) {
            if (!empty($villa['primary_image'])) {
                $heroPhotos[$villa['primary_image']] = ['url'=>upload_url($villa['primary_image']), 'alt'=>$villa['name']];
            }
        }
        $heroPhotos = array_values($heroPhotos);
        $categories = db()->all("SELECT c.*, COUNT(v.id) villa_count FROM categories c LEFT JOIN villa_categories vc ON vc.category_id=c.id LEFT JOIN villas v ON v.id=vc.villa_id AND v.status='active' GROUP BY c.id ORDER BY c.sort_order,c.name");
        $reviews = db()->all("SELECT r.*, v.name villa_name, v.slug villa_slug FROM reviews r JOIN villas v ON v.id=r.villa_id WHERE r.is_visible=1 AND r.deleted_at IS NULL AND v.status='active' ORDER BY r.created_at DESC LIMIT 6");
        $destinations = db()->all("SELECT * FROM destinations WHERE is_active=1 ORDER BY sort_order,name LIMIT 8");
        $contentRows=db()->all('SELECT content_key,content_value FROM site_content'); $siteContent=[]; foreach($contentRows as $row)$siteContent[$row['content_key']]=$row['content_value'];
        $stats = [
            'villas'=>(int)db()->scalar("SELECT COUNT(*) FROM villas WHERE status='active' AND deleted_at IS NULL"),
            'reviews'=>(int)db()->scalar("SELECT COUNT(*) FROM reviews WHERE is_visible=1 AND deleted_at IS NULL"),
            'destinations'=>(int)db()->scalar("SELECT COUNT(*) FROM destinations WHERE is_active=1"),
        ];
        return view('public/home', compact('featured','categories','reviews','destinations','stats','siteContent','heroPhotos'));
    }

    public function catalog()
    {
        $filters = [
            'q'=>$_GET['q'] ?? '', 'check_in'=>$_GET['check_in'] ?? '', 'check_out'=>$_GET['check_out'] ?? '',
            'guests'=>$_GET['guests'] ?? '', 'bedrooms'=>$_GET['bedrooms'] ?? '', 'budget'=>$_GET['budget'] ?? '',
            'budget_mode'=>$_GET['budget_mode'] ?? 'night', 'category'=>$_GET['category'] ?? '', 'facility'=>$_GET['facility'] ?? '',
            'connection'=>$_GET['connection'] ?? '', 'destination'=>$_GET['destination']??'', 'rating'=>$_GET['rating']??'', 'area'=>$_GET['area']??'', 'sort'=>$_GET['sort'] ?? 'relevance',
        ];
        $villas = (new VillaService())->active(array_merge($filters, ['include_review'=>true]));
        $categories = db()->all('SELECT * FROM categories ORDER BY sort_order,name');
        $facilities = db()->all('SELECT * FROM facilities ORDER BY sort_order,name');
        $destinations = db()->all("SELECT * FROM destinations WHERE is_active=1 ORDER BY sort_order,name");
        analytics('search', null, array_filter($filters, fn($v)=>$v!==''));
        $total = count($villas);
        $page = max(1, (int) request('page', 1));
        $villas = new \Illuminate\Pagination\LengthAwarePaginator(array_slice($villas, ($page-1)*12, 12), $total, 12, $page, ['path'=>url('/villa'),'query'=>$filters]);
        return view('public/catalog', compact('villas','categories','facilities','destinations','filters'));
    }

    public function detail(string $slug)
    {
        $villa = (new VillaService())->detailBySlug($slug);
        if (!$villa) {
            return response()->view('errors/404', [], 404);
        }
        analytics('villa_view', (int)$villa['id']);
        $similar = array_values(array_filter((new VillaService())->active(['guests'=>$villa['capacity']]), fn($v)=>(int)$v['id']!==(int)$villa['id']));
        $similar = array_slice($similar, 0, 3);
        return view('public/detail', compact('villa','similar'));
    }

    public function compare()
    {
        $ids = array_slice(array_values(array_unique(array_filter(explode(',', $_GET['ids'] ?? '')))),0,4);
        $villas = (new VillaService())->cardsByIds($ids);
        foreach ($villas as &$villa) {
            $villa['facilities'] = db()->all('SELECT f.name FROM facilities f JOIN villa_facilities vf ON vf.facility_id=f.id WHERE vf.villa_id=? ORDER BY f.name', [$villa['id']]);
        }
        unset($villa);
        return view('public/compare', compact('villas'));
    }

    public function plan()
    {
        return view('public/plan');
    }

    public function favorites()
    {
        return view('public/favorites');
    }

    public function map()
    {
        $villas = db()->all("SELECT v.id,v.name,v.slug,v.capacity,v.status,v.latitude,v.longitude,v.location_verified,pm.path primary_image,
            (SELECT d.name FROM destinations d JOIN villa_destination_distances vd ON vd.destination_id=d.id WHERE vd.villa_id=v.id AND d.is_active=1 ORDER BY vd.distance_km LIMIT 1) nearest_destination,
            (SELECT vd.distance_km FROM villa_destination_distances vd JOIN destinations d ON d.id=vd.destination_id WHERE vd.villa_id=v.id AND d.is_active=1 ORDER BY vd.distance_km LIMIT 1) nearest_distance
            FROM villas v LEFT JOIN villa_media pm ON pm.villa_id=v.id AND pm.media_type='primary' AND pm.is_active=1
            WHERE v.status IN ('active','review') AND v.deleted_at IS NULL AND v.latitude IS NOT NULL AND v.longitude IS NOT NULL GROUP BY v.id");
        $destinations = db()->all("SELECT id,name,category,address,latitude,longitude FROM destinations WHERE is_active=1 AND latitude IS NOT NULL AND longitude IS NOT NULL ORDER BY sort_order,name");
        return view('public/map', compact('villas','destinations'));
    }
}
