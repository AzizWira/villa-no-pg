<?php
namespace App\Services;

final class MapService
{
    public static function haversine(float $lat1, float $lon1, float $lat2, float $lon2): float
    {
        $earth = 6371;
        $dLat = deg2rad($lat2 - $lat1);
        $dLon = deg2rad($lon2 - $lon1);
        $a = sin($dLat/2) ** 2 + cos(deg2rad($lat1)) * cos(deg2rad($lat2)) * sin($dLon/2) ** 2;
        return round($earth * 2 * atan2(sqrt($a), sqrt(1-$a)), 2);
    }

    public static function syncDistances(int $villaId): void
    {
        $villa = db()->first('SELECT latitude,longitude FROM villas WHERE id=?', [$villaId]);
        if (!$villa || $villa['latitude'] === null || $villa['longitude'] === null) { db()->execute('DELETE FROM villa_destination_distances WHERE villa_id=?',[$villaId]); return; }
        db()->execute('DELETE FROM villa_destination_distances WHERE villa_id=? AND destination_id IN (SELECT id FROM destinations WHERE is_active=0)',[$villaId]);
        foreach (db()->all('SELECT id,latitude,longitude FROM destinations WHERE is_active=1') as $destination) {
            $distance = self::haversine((float)$villa['latitude'], (float)$villa['longitude'], (float)$destination['latitude'], (float)$destination['longitude']);
            db()->execute(
                'INSERT INTO villa_destination_distances (villa_id,destination_id,distance_km,updated_at) VALUES (?,?,?,NOW()) ON DUPLICATE KEY UPDATE distance_km=VALUES(distance_km),updated_at=NOW()',
                [$villaId,$destination['id'],$distance]
            );
        }
    }
}
