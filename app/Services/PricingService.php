<?php
namespace App\Services;

use DateInterval;
use DatePeriod;
use DateTimeImmutable;

final class PricingService
{
    public function nightPrice(int $villaId, string $date): ?float
    {
        $special = db()->first(
            'SELECT price FROM special_prices WHERE villa_id = ? AND ? BETWEEN start_date AND end_date ORDER BY priority DESC, id DESC LIMIT 1',
            [$villaId, $date]
        );
        if ($special) return (float) $special['price'];

        $rule = db()->first('SELECT * FROM pricing_rules WHERE villa_id = ?', [$villaId]);
        if (!$rule) return null;

        $day = (int) (new DateTimeImmutable($date))->format('N');
        $decodedWeekendDays = json_decode($rule['weekend_days_json'] ?: '[6]', true);
        $weekendDays = is_array($decodedWeekendDays) ? $decodedWeekendDays : [6];
        $price = in_array($day, array_map('intval', $weekendDays), true) ? $rule['weekend_price'] : $rule['weekday_price'];
        return $price === null ? null : (float) $price;
    }

    public function quote(int $villaId, string $checkIn, string $checkOut, ?int $ignoreReservationId = null, ?array $preloaded = null): array
    {
        try {
            $start = strict_date($checkIn);
            $end = strict_date($checkOut);
        } catch (\Throwable) {
            return ['valid'=>false,'message'=>'Format tanggal tidak valid.','nights'=>[],'total'=>null];
        }
        if ($end <= $start) {
            return ['valid'=>false,'message'=>'Tanggal check-out harus setelah tanggal check-in.','nights'=>[],'total'=>null];
        }
        if ($end > $start->modify('+730 days')) return ['valid'=>false,'message'=>'Periode maksimal 730 malam.','nights'=>[],'total'=>null];
        if ($start < new DateTimeImmutable('today')) {
            return ['valid'=>false,'message'=>'Tanggal menginap tidak boleh berada di masa lalu.','nights'=>[],'total'=>null];
        }

        $calendar = $this->range($villaId, $start, $end, $ignoreReservationId, $preloaded);
        $period = new DatePeriod($start, new DateInterval('P1D'), $end);
        $nights = [];
        $total = 0.0;
        foreach ($period as $night) {
            $date = $night->format('Y-m-d');
            $price = $calendar[$date]['price'];
            $available = $calendar[$date]['availability'];
            $reason = null;
            if ($price === null) $reason = 'Harga belum ditentukan';
            if (!$available['available']) $reason = $available['reason'];
            $nights[] = ['date'=>$date,'price'=>$price,'available'=>$available['available'] && $price !== null,'reason'=>$reason];
            if ($price !== null) $total += $price;
        }

        $invalid = array_values(array_filter($nights, fn($n) => !$n['available']));
        if ($invalid) {
            $first = $invalid[0];
            return [
                'valid'=>false,
                'message'=>date_id($first['date']) . ': ' . ($first['reason'] ?: 'Tidak tersedia') . '.',
                'nights'=>$nights,
                'total'=>null,
                'duration'=>count($nights),
            ];
        }

        return ['valid'=>true,'message'=>'Tanggal dan harga tersedia.','nights'=>$nights,'total'=>$total,'duration'=>count($nights)];
    }

    public function quotesForVillas(array $villaIds, string $checkIn, string $checkOut): array
    {
        if (!$villaIds) return [];
        try {
            $start = strict_date($checkIn);
            $end = strict_date($checkOut);
        } catch (\Throwable) {
            return array_fill_keys($villaIds, $this->quote((int)$villaIds[0], $checkIn, $checkOut));
        }
        if ($end <= $start || $end > $start->modify('+730 days') || $start < new DateTimeImmutable('today')) {
            return array_fill_keys($villaIds, $this->quote((int)$villaIds[0], $checkIn, $checkOut));
        }
        $placeholders = implode(',', array_fill(0, count($villaIds), '?'));
        $dates = [...$villaIds, $checkOut, $checkIn];
        $queries = [
            'villa'=>["SELECT id AS villa_id,status FROM villas WHERE id IN ($placeholders) AND deleted_at IS NULL", $villaIds],
            'rule'=>["SELECT * FROM pricing_rules WHERE villa_id IN ($placeholders)", $villaIds],
            'specials'=>["SELECT * FROM special_prices WHERE villa_id IN ($placeholders) AND start_date < ? AND end_date >= ? ORDER BY priority DESC,id DESC", $dates],
            'reservations'=>["SELECT villa_id,id,check_in,check_out FROM reservations WHERE villa_id IN ($placeholders) AND status IN ('dp','paid') AND check_in < ? AND check_out > ?", $dates],
            'blocks'=>["SELECT villa_id,start_date,end_date,block_type FROM availability_blocks WHERE villa_id IN ($placeholders) AND status='active' AND start_date < ? AND end_date > ?", $dates],
        ];
        $context = [];
        foreach ($queries as $key => [$sql, $params]) {
            foreach (db()->all($sql, $params) as $row) {
                $context[$row['villa_id']][$key][] = $row;
            }
        }
        $quotes = [];
        foreach ($villaIds as $id) {
            $quotes[$id] = $this->quote((int)$id, $checkIn, $checkOut, null, $context[$id] ?? []);
        }
        return $quotes;
    }

    public function calendar(int $villaId, string $from, string $to): array
    {
        try {
            $start = strict_date($from);
            $end = strict_date($to);
        } catch (\Throwable) {
            return [];
        }
        if ($end < $start) return [];
        if ($end > $start->modify('+730 days')) $end = $start->modify('+730 days');
        $calendar = $this->range($villaId, $start, $end->modify('+1 day'));
        $period = new DatePeriod($start, new DateInterval('P1D'), $end->modify('+1 day'));
        $rows = [];
        foreach ($period as $dateObj) {
            $date = $dateObj->format('Y-m-d');
            $price = $calendar[$date]['price'];
            $available = $calendar[$date]['availability'];
            $rows[$date] = [
                'date'=>$date,
                'price'=>$price,
                'can_check_in'=>$price !== null && $available['available'],
                'status'=>!$available['available'] ? 'unavailable' : ($price === null ? 'price_missing' : 'available'),
                'kind'=>match ($available['reason']) {
                    'Sudah terpesan'=>'booked','Diblokir admin'=>'blocked','Perawatan'=>'maintenance',
                    null=>$price === null ? 'price_missing' : 'available', default=>'unavailable',
                },
                'reason'=>!$available['available'] ? $available['reason'] : ($price === null ? 'Harga belum ditentukan' : null),
            ];
        }
        return $rows;
    }
    private function range(int $villaId, DateTimeImmutable $start, DateTimeImmutable $end, ?int $ignoreReservationId = null, ?array $preloaded = null): array
    {
        $from = $start->format('Y-m-d');
        $to = $end->format('Y-m-d');
        if ($preloaded !== null) {
            $villa = $preloaded['villa'][0] ?? null;
            $rule = $preloaded['rule'][0] ?? null;
            $specials = $preloaded['specials'] ?? [];
            $reservations = $preloaded['reservations'] ?? [];
            $blocks = $preloaded['blocks'] ?? [];
        } else {
            $villa = db()->first('SELECT status FROM villas WHERE id=? AND deleted_at IS NULL', [$villaId]);
            $rule = db()->first('SELECT * FROM pricing_rules WHERE villa_id=?', [$villaId]);
            $specials = db()->all('SELECT * FROM special_prices WHERE villa_id=? AND start_date < ? AND end_date >= ? ORDER BY priority DESC,id DESC', [$villaId,$to,$from]);
            $reservations = db()->all("SELECT id,check_in,check_out FROM reservations WHERE villa_id=? AND status IN ('dp','paid') AND check_in < ? AND check_out > ?", [$villaId,$to,$from]);
            $blocks = db()->all("SELECT start_date,end_date,block_type FROM availability_blocks WHERE villa_id=? AND status='active' AND start_date < ? AND end_date > ?", [$villaId,$to,$from]);
        }
        $days = json_decode($rule['weekend_days_json'] ?? '[6]', true);
        $weekends = is_array($days) ? array_map('intval',$days) : [6];
        $rows = [];
        foreach (new DatePeriod($start,new DateInterval('P1D'),$end) as $night) {
            $date = $night->format('Y-m-d');
            $price = $rule[in_array((int)$night->format('N'),$weekends,true) ? 'weekend_price' : 'weekday_price'] ?? null;
            foreach ($specials as $special) {
                if ($special['start_date'] <= $date && $special['end_date'] >= $date) { $price = $special['price']; break; }
            }
            $reason = match ($villa['status'] ?? null) {
                'active' => null, 'review' => 'Sementara tidak tersedia', null => 'Unit tidak ditemukan', default => 'Unit tidak aktif',
            };
            if ($reason === null) {
                foreach ($reservations as $reservation) {
                    if ((int)$reservation['id'] !== $ignoreReservationId && $reservation['check_in'] <= $date && $reservation['check_out'] > $date) {
                        $reason = 'Sudah terpesan'; break;
                    }
                }
            }
            if ($reason === null) {
                foreach ($blocks as $block) {
                    if ($block['start_date'] <= $date && $block['end_date'] > $date) {
                        $reason = $block['block_type'] === 'maintenance' ? 'Perawatan' : 'Diblokir admin'; break;
                    }
                }
            }
            $rows[$date] = ['price'=>$price === null ? null : (float)$price,'availability'=>['available'=>$reason === null,'reason'=>$reason]];
        }
        return $rows;
    }
}
