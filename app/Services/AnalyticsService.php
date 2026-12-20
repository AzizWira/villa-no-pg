<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;

final class AnalyticsService
{
    public function overview(int $days, ?int $partnerId = null): array
    {
        $end = now();
        $start = $end->copy()->startOfDay()->subDays($days - 1);
        $query = DB::table('analytics_events as a')->whereBetween('a.created_at', [$start, $end]);
        if ($partnerId !== null) {
            $query->join('villas as v', 'a.villa_id', '=', 'v.id')
                ->where('v.partner_id', $partnerId)->whereNull('v.deleted_at');
        }

        $totals = (array) (clone $query)->selectRaw("
            SUM(a.event_name='villa_view') AS views,
            COUNT(DISTINCT CASE WHEN a.event_name='villa_view' THEN a.visitor_token END) AS unique_visitors,
            SUM(a.event_name='favorite_add') AS favorites,
            SUM(a.event_name='compare_add') AS comparisons,
            SUM(a.event_name='plan_add') AS plans,
            SUM(a.event_name='whatsapp_click') AS whatsapp,
            SUM(a.event_name='ota_click') AS ota
        ")->first();
        $totals = array_map('intval', $totals);

        $monthly = $days === 365;
        $bucket = $monthly ? "DATE_FORMAT(a.created_at,'%Y-%m-01')" : 'DATE(a.created_at)';
        $activity = (clone $query)
            ->selectRaw("$bucket AS bucket, SUM(a.event_name='villa_view') AS views,
                COUNT(DISTINCT CASE WHEN a.event_name='villa_view' THEN a.visitor_token END) AS unique_visitors,
                SUM(a.event_name='whatsapp_click') AS whatsapp")
            ->groupByRaw($bucket)->get()->keyBy('bucket');
        $trend = [];
        $cursor = $monthly ? $start->copy()->startOfMonth() : $start->copy();
        while ($cursor <= $end) {
            $row = $activity->get($cursor->toDateString());
            $trend[] = [
                'label' => $monthly ? $cursor->locale('id')->translatedFormat('M Y') : $cursor->format('d/m'),
                'views' => (int) ($row->views ?? 0),
                'unique_visitors' => (int) ($row->unique_visitors ?? 0),
                'whatsapp' => (int) ($row->whatsapp ?? 0),
            ];
            $monthly ? $cursor->addMonth() : $cursor->addDay();
        }

        return ['totals'=>$totals,'trend'=>$trend,'from'=>$start,'to'=>$end,'monthly'=>$monthly];
    }
}
