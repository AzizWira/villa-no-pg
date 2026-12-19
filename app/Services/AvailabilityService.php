<?php
namespace App\Services;

use DateInterval;
use DatePeriod;
use DateTimeImmutable;
use RuntimeException;

final class AvailabilityService
{
    public function isNightAvailable(int $villaId, string $nightDate, ?int $ignoreReservationId = null): array
    {
        $villa = db()->first('SELECT status FROM villas WHERE id = ? AND deleted_at IS NULL', [$villaId]);
        if (!$villa) return ['available'=>false,'reason'=>'Unit tidak ditemukan'];
        if ($villa['status'] === 'review') return ['available'=>false,'reason'=>'Sementara tidak tersedia'];
        if ($villa['status'] !== 'active') return ['available'=>false,'reason'=>'Unit tidak aktif'];

        $nightStart = $nightDate;
        $nightEnd = (new DateTimeImmutable($nightDate))->modify('+1 day')->format('Y-m-d');
        $sql = "SELECT id, status FROM reservations WHERE villa_id = ? AND status IN ('dp','paid') AND check_in < ? AND check_out > ?";
        $params = [$villaId, $nightEnd, $nightStart];
        if ($ignoreReservationId) {
            $sql .= ' AND id <> ?';
            $params[] = $ignoreReservationId;
        }
        $reservation = db()->first($sql . ' LIMIT 1', $params);
        if ($reservation) return ['available'=>false,'reason'=>'Sudah terpesan'];

        $block = db()->first(
            "SELECT block_type FROM availability_blocks WHERE villa_id = ? AND status = 'active' AND start_date < ? AND end_date > ? LIMIT 1",
            [$villaId, $nightEnd, $nightStart]
        );
        if ($block) return ['available'=>false,'reason'=>$block['block_type'] === 'maintenance' ? 'Perawatan' : 'Diblokir admin'];
        return ['available'=>true,'reason'=>null];
    }

    public function assertRangeAvailable(int $villaId, string $checkIn, string $checkOut, ?int $ignoreReservationId = null): void
    {
        $pricing = new PricingService();
        $quote = $pricing->quote($villaId, $checkIn, $checkOut, $ignoreReservationId);
        if (!$quote['valid']) {
            throw new RuntimeException($quote['message']);
        }
    }

    public function assertRangeFree(int $villaId, string $checkIn, string $checkOut, ?int $ignoreReservationId = null): void
    {
        try {
            $start = strict_date($checkIn);
            $end = strict_date($checkOut);
        } catch (\Throwable) {
            throw new RuntimeException('Format tanggal tidak valid.');
        }
        if ($end <= $start || $end > $start->modify('+730 days')) throw new RuntimeException('Periode menginap tidak valid atau terlalu panjang.');
        foreach (new DatePeriod($start, new DateInterval('P1D'), $end) as $night) {
            $result = $this->isNightAvailable($villaId, $night->format('Y-m-d'), $ignoreReservationId);
            if (!$result['available']) throw new RuntimeException(date_id($night->format('Y-m-d')).': '.$result['reason'].'.');
        }
    }

    public function createReservation(array $data): int
    {
        return db()->transaction(function () use ($data) {
            if (db()->driver() === 'mysql') {
                db()->first('SELECT id FROM villas WHERE id = ? FOR UPDATE', [(int)$data['villa_id']]);
            }
            $this->assertRangeFree((int)$data['villa_id'], $data['check_in'], $data['check_out']);
            return db()->insert(
                'INSERT INTO reservations (villa_id, check_in, check_out, source, status, guest_name, guest_phone, notes, created_by, created_at, updated_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, NOW(), NOW())',
                [
                    $data['villa_id'], $data['check_in'], $data['check_out'], $data['source'], $data['status'],
                    $data['guest_name'] ?: null, $data['guest_phone'] ?: null, $data['notes'] ?: null, $data['created_by'],
                ]
            );
        });
    }
}
