<?php
namespace App\Services;

final class VillaService
{
    public function active(array $filters = []): array
    {
        $includeReview = !empty($filters['include_review']);
        $where = [$includeReview ? "v.status IN ('active','review')" : "v.status = 'active'", 'v.deleted_at IS NULL'];
        $params = [];

        if (!empty($filters['q'])) {
            $where[] = '(v.name LIKE ? OR v.description LIKE ? OR v.address LIKE ?)';
            $term = '%' . trim($filters['q']) . '%';
            array_push($params, $term, $term, $term);
        }
        if (!empty($filters['guests'])) {
            $where[] = 'v.capacity >= ?';
            $params[] = (int)$filters['guests'];
        }
        if (!empty($filters['bedrooms'])) {
            $where[] = 'v.bedrooms >= ?';
            $params[] = (int)$filters['bedrooms'];
        }
        if (!empty($filters['category'])) {
            $where[] = 'EXISTS (SELECT 1 FROM villa_categories vc WHERE vc.villa_id = v.id AND vc.category_id = ?)';
            $params[] = (int)$filters['category'];
        }
        if (!empty($filters['facility'])) {
            $where[] = 'EXISTS (SELECT 1 FROM villa_facilities vf WHERE vf.villa_id = v.id AND vf.facility_id = ?)';
            $params[] = (int)$filters['facility'];
        }
        if (!empty($filters['connection'])) {
            $where[] = 'v.is_connection = 1';
        }
        $destinationId = !empty($filters['destination']) ? (int)$filters['destination'] : 0;
        if ($destinationId) {
            $where[] = 'EXISTS (SELECT 1 FROM villa_destination_distances vdist JOIN destinations d ON d.id=vdist.destination_id WHERE d.is_active=1 AND vdist.villa_id=v.id AND vdist.destination_id=?)';
            $params[] = $destinationId;
        }
        if (!empty($filters['area'])) {
            $where[] = '(v.city LIKE ? OR v.district LIKE ? OR v.village LIKE ? OR v.address LIKE ?)';
            $area='%'.trim($filters['area']).'%';
            array_push($params,$area,$area,$area,$area);
        }

        $order = match ($filters['sort'] ?? 'relevance') {
            'rating' => 'rating_avg DESC, rating_count DESC',
            'price_asc' => 'starting_price IS NULL, starting_price ASC',
            'price_desc' => 'starting_price DESC',
            'views' => 'views_count DESC',
            'whatsapp' => 'whatsapp_count DESC',
            default => $destinationId
                ? "(SELECT distance_km FROM villa_destination_distances WHERE villa_id=v.id AND destination_id={$destinationId} LIMIT 1) ASC, v.is_featured DESC, rating_avg DESC"
                : 'v.is_featured DESC, rating_avg DESC, v.name ASC',
        };

        $sql = "SELECT v.*, pm.path AS primary_image,
            COALESCE((SELECT AVG(r.rating) FROM reviews r WHERE r.villa_id=v.id AND r.is_visible=1 AND r.deleted_at IS NULL),0) rating_avg,
            (SELECT COUNT(*) FROM reviews r WHERE r.villa_id=v.id AND r.is_visible=1 AND r.deleted_at IS NULL) rating_count,
            (SELECT COUNT(*) FROM analytics_events ae WHERE ae.villa_id=v.id AND ae.event_name='villa_view') views_count,
            (SELECT COUNT(*) FROM analytics_events ae WHERE ae.villa_id=v.id AND ae.event_name='whatsapp_click') whatsapp_count,
            LEAST(IFNULL(pr.weekday_price,999999999), IFNULL(pr.weekend_price,999999999)) starting_price
            FROM villas v
            LEFT JOIN villa_media pm ON pm.villa_id=v.id AND pm.media_type='primary' AND pm.is_active=1
            LEFT JOIN pricing_rules pr ON pr.villa_id=v.id
            WHERE " . implode(' AND ', $where) . " GROUP BY v.id ORDER BY " . ($includeReview ? "(v.status='active') DESC, " : '') . $order;

        $villas = db()->all($sql, $params);
        if (!empty($filters['rating'])) {
            $minRating=(float)$filters['rating'];
            $villas=array_values(array_filter($villas,fn($v)=>(float)$v['rating_avg'] >= $minRating));
        }
        if (!empty($filters['check_in']) && !empty($filters['check_out'])) {
            $pricing = new PricingService();
            $quotes = $pricing->quotesForVillas(array_map('intval', array_column($villas, 'id')), $filters['check_in'], $filters['check_out']);
            $matches = [];
            foreach ($villas as $villa) {
                $quote = $quotes[(int)$villa['id']];
                if (!$quote['valid']) continue;
                if (!empty($filters['budget'])) {
                    $budget = (float)$filters['budget'];
                    $mode = $filters['budget_mode'] ?? 'night';
                    $actual = $mode === 'total' ? $quote['total'] : ($quote['total'] / max(1, $quote['duration']));
                    if ($actual > $budget) continue;
                }
                $villa['quote_total'] = $quote['total'];
                $villa['quote_nights'] = $quote['duration'];
                $matches[] = $villa;
            }
            $villas = $matches;
        } elseif (!empty($filters['budget'])) {
            $budget=(float)$filters['budget'];
            $villas=array_values(array_filter($villas,fn($villa)=>(float)$villa['starting_price']<999999999 && (float)$villa['starting_price']<=$budget));
        }
        $criteria = array_intersect_key(array_filter($filters),array_flip(['guests','bedrooms','budget','facility','destination','connection','rating','check_in','check_out']));
        if (($filters['sort'] ?? 'relevance') === 'relevance' && $criteria) {
            foreach ($villas as &$villa) {
                $reasons = [];
                $score = 15 * (float)$villa['rating_avg'] / 5 + min(5,(int)$villa['views_count']) + min(5,(int)$villa['whatsapp_count']);
                if (!empty($filters['guests'])) {
                    $score += 15 * (int)$filters['guests'] / max(1,(int)$villa['capacity']);
                    $reasons[] = 'Kapasitas mencukupi';
                }
                if (!empty($filters['bedrooms'])) {
                    $score += 10 * (int)$filters['bedrooms'] / max(1,(int)$villa['bedrooms']);
                    $reasons[] = 'Jumlah kamar sesuai';
                }
                if (!empty($filters['budget'])) {
                    $cost = isset($villa['quote_total']) ? (($filters['budget_mode'] ?? 'night') === 'total' ? $villa['quote_total'] : $villa['quote_total']/max(1,$villa['quote_nights'])) : (float)$villa['starting_price'];
                    $score += 20 * min(1,$cost/max(1,(float)$filters['budget']));
                    $reasons[] = 'Dalam budget';
                }
                if (!empty($filters['facility'])) { $score += 20; $reasons[] = 'Fasilitas sesuai'; }
                if (!empty($filters['connection'])) { $score += 10; $reasons[] = 'Connection tersedia'; }
                if ($destinationId) {
                    $distance = db()->scalar('SELECT distance_km FROM villa_destination_distances WHERE villa_id=? AND destination_id=?',[$villa['id'],$destinationId]);
                    if ($distance !== null) {
                        $score += 15/(1+(float)$distance);
                        $reasons[] = number_format((float)$distance,1,',','.').' km ke destinasi';
                    }
                }
                if (isset($villa['quote_total'])) $reasons[] = 'Tanggal tersedia';
                if (!empty($filters['rating'])) $reasons[] = 'Rating sesuai';
                $villa['match_score'] = $score;
                $villa['match_reasons'] = $reasons;
            }
            unset($villa);
            usort($villas,fn($a,$b)=>($b['status']==='active')<=>($a['status']==='active') ?: $b['match_score']<=>$a['match_score']);
        }
        return $villas;
    }

    public function detailBySlug(string $slug): ?array
    {
        $villa = db()->first("SELECT v.*, u.name partner_name, pr.weekday_price, pr.weekend_price, pr.weekend_days_json,
            COALESCE((SELECT AVG(r.rating) FROM reviews r WHERE r.villa_id=v.id AND r.is_visible=1 AND r.deleted_at IS NULL),0) rating_avg,
            (SELECT COUNT(*) FROM reviews r WHERE r.villa_id=v.id AND r.is_visible=1 AND r.deleted_at IS NULL) rating_count
            FROM villas v LEFT JOIN users u ON u.id=v.partner_id LEFT JOIN pricing_rules pr ON pr.villa_id=v.id
            WHERE v.slug=? AND v.deleted_at IS NULL AND v.status IN ('active','review')", [$slug]);
        if (!$villa) return null;
        $id = (int)$villa['id'];
        $villa['media'] = db()->all('SELECT * FROM villa_media WHERE villa_id=? AND is_active=1 ORDER BY sort_order, id', [$id]);
        $villa['facilities'] = db()->all('SELECT f.* FROM facilities f JOIN villa_facilities vf ON vf.facility_id=f.id WHERE vf.villa_id=? ORDER BY f.name', [$id]);
        $villa['categories'] = db()->all('SELECT c.* FROM categories c JOIN villa_categories vc ON vc.category_id=c.id WHERE vc.villa_id=? ORDER BY c.name', [$id]);
        $villa['admins'] = db()->all("SELECT u.id,u.name,u.whatsapp,u.avatar FROM users u JOIN villa_admins va ON va.user_id=u.id WHERE va.villa_id=? AND u.is_active=1 AND u.deleted_at IS NULL AND u.role IN ('owner','admin') ORDER BY va.sort_order,u.name", [$id]);
        $villa['otas'] = db()->all('SELECT * FROM ota_links WHERE villa_id=? AND is_active=1 ORDER BY sort_order,id', [$id]);
        $villa['destinations'] = db()->all('SELECT d.*, vdd.distance_km FROM destinations d JOIN villa_destination_distances vdd ON vdd.destination_id=d.id WHERE vdd.villa_id=? AND d.is_active=1 ORDER BY vdd.distance_km LIMIT 6', [$id]);
        $villa['reviews'] = db()->all('SELECT r.*, (SELECT path FROM review_photos rp WHERE rp.review_id=r.id ORDER BY rp.id LIMIT 1) photo FROM reviews r WHERE r.villa_id=? AND r.is_visible=1 AND r.deleted_at IS NULL ORDER BY r.created_at DESC LIMIT 12', [$id]);
        $villa['connections'] = db()->all("SELECT v2.id,v2.name,v2.slug FROM unit_connections uc JOIN villas v2 ON v2.id=IF(uc.villa_id=?,uc.connected_villa_id,uc.villa_id) WHERE (uc.villa_id=? OR uc.connected_villa_id=?) AND uc.is_active=1 AND v2.deleted_at IS NULL AND v2.status IN ('active','review')", [$id,$id,$id]);
        return $villa;
    }

    public function cardsByIds(array $ids): array
    {
        $ids = array_slice(array_values(array_unique(array_filter(array_map('intval', $ids)))),0,100);
        if (!$ids) return [];
        $placeholders = implode(',', array_fill(0, count($ids), '?'));
        return db()->all("SELECT v.id,v.name,v.slug,v.capacity,v.bedrooms,v.bathrooms,v.is_connection,v.status,pm.path primary_image,
          COALESCE((SELECT AVG(r.rating) FROM reviews r WHERE r.villa_id=v.id AND r.is_visible=1 AND r.deleted_at IS NULL),0) rating_avg,
          LEAST(IFNULL(pr.weekday_price,999999999),IFNULL(pr.weekend_price,999999999)) starting_price
          FROM villas v LEFT JOIN villa_media pm ON pm.villa_id=v.id AND pm.media_type='primary' AND pm.is_active=1 LEFT JOIN pricing_rules pr ON pr.villa_id=v.id
          WHERE v.id IN ($placeholders) AND v.status='active' AND v.deleted_at IS NULL GROUP BY v.id", $ids);
    }
}
