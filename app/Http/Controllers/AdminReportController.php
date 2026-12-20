<?php
namespace App\Http\Controllers;

use App\Core\Auth;
use App\Services\AnalyticsService;

final class AdminReportController
{
    public function analytics()
    {
        Auth::requireRole(['owner','admin']);
        $days=(int)request('period',30); if(!in_array($days,[7,30,365],true)) $days=30;
        $report=(new AnalyticsService())->overview($days);
        $range=[$report['from'],$report['to']];
        $villas=db()->all("SELECT v.id,v.name,
            SUM(a.event_name='villa_view') views_count,
            COUNT(DISTINCT CASE WHEN a.event_name='villa_view' THEN a.visitor_token END) unique_visitors,
            SUM(a.event_name='favorite_add') favorite_count,SUM(a.event_name='compare_add') compare_count,SUM(a.event_name='plan_add') plan_count,SUM(a.event_name='whatsapp_click') whatsapp_count,SUM(a.event_name='ota_click') ota_count
            FROM villas v LEFT JOIN analytics_events a ON a.villa_id=v.id AND a.created_at BETWEEN ? AND ? WHERE v.deleted_at IS NULL GROUP BY v.id ORDER BY whatsapp_count DESC,views_count DESC",$range);
        $platforms=db()->all("SELECT JSON_UNQUOTE(JSON_EXTRACT(metadata_json,'$.platform')) platform,COUNT(*) clicks FROM analytics_events WHERE event_name='ota_click' AND created_at BETWEEN ? AND ? GROUP BY platform ORDER BY clicks DESC",$range);
        $facilitySearches=db()->all("SELECT f.name,COUNT(*) searches FROM analytics_events ae JOIN facilities f ON f.id=CAST(JSON_UNQUOTE(JSON_EXTRACT(ae.metadata_json,'$.facility')) AS UNSIGNED) WHERE ae.event_name='search' AND ae.created_at BETWEEN ? AND ? GROUP BY f.id ORDER BY searches DESC LIMIT 10",$range);
        $destinationSearches=db()->all("SELECT d.name,COUNT(*) searches FROM analytics_events ae JOIN destinations d ON d.id=CAST(JSON_UNQUOTE(JSON_EXTRACT(ae.metadata_json,'$.destination')) AS UNSIGNED) WHERE ae.event_name='search' AND ae.created_at BETWEEN ? AND ? GROUP BY d.id ORDER BY searches DESC LIMIT 10",$range);
        return view('dashboard/admin/analytics',compact('villas','platforms','facilitySearches','destinationSearches','days','report'));
    }
}
