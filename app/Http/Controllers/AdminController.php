<?php
namespace App\Http\Controllers;

use App\Core\Auth;

final class AdminController
{
    public function dashboard()
    {
        Auth::requireRole(['owner','admin']);
        $stats = [
            'active_villas'=>(int)db()->scalar("SELECT COUNT(*) FROM villas WHERE status='active' AND deleted_at IS NULL"),
            'review_villas'=>(int)db()->scalar("SELECT COUNT(*) FROM villas WHERE status='review' AND deleted_at IS NULL"),
            'upcoming'=>(int)db()->scalar("SELECT COUNT(*) FROM reservations WHERE check_out>=CURDATE() AND status IN ('dp','paid')"),
            'submissions'=>(int)db()->scalar("SELECT COUNT(*) FROM partner_submissions WHERE status='pending'"),
            'wa_30'=>(int)db()->scalar("SELECT COUNT(*) FROM analytics_events WHERE event_name='whatsapp_click' AND created_at>=DATE_SUB(NOW(),INTERVAL 30 DAY)"),
            'ota_30'=>(int)db()->scalar("SELECT COUNT(*) FROM analytics_events WHERE event_name='ota_click' AND created_at>=DATE_SUB(NOW(),INTERVAL 30 DAY)"),
        ];
        $upcoming = db()->all("SELECT r.*,v.name villa_name,u.name admin_name FROM reservations r JOIN villas v ON v.id=r.villa_id JOIN users u ON u.id=r.created_by WHERE r.check_out>=CURDATE() AND r.status IN ('dp','paid') ORDER BY r.check_in LIMIT 8");
        $topVillas = db()->all("SELECT v.name,v.slug,
            SUM(a.event_name='villa_view') views_count,
            SUM(a.event_name='whatsapp_click') wa_count
            FROM villas v LEFT JOIN analytics_events a ON a.villa_id=v.id AND a.created_at>=DATE_SUB(NOW(),INTERVAL 30 DAY)
            WHERE v.deleted_at IS NULL GROUP BY v.id ORDER BY views_count DESC,wa_count DESC LIMIT 6");
        return view('dashboard/admin/home', compact('stats','upcoming','topVillas'));
    }
}
