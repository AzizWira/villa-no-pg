<?php

namespace App\Services;

use App\Core\Audit;
use App\Core\Auth;
use DomainException;

final class VillaDeletionService
{
    public function delete(int $id, ?int $approvedSubmissionId = null): void
    {
        db()->transaction(function () use ($id,$approvedSubmissionId) {
            $villa = db()->first('SELECT * FROM villas WHERE id=? AND deleted_at IS NULL FOR UPDATE', [$id]);
            if (!$villa) throw new DomainException('Unit tidak ditemukan.');
            if (db()->first("SELECT id FROM reservations WHERE villa_id=? AND status IN ('dp','paid') AND check_out>=CURDATE() LIMIT 1", [$id])) {
                throw new DomainException('Unit masih memiliki reservasi aktif. Selesaikan atau pindahkan reservasi terlebih dahulu.');
            }
            db()->execute("UPDATE villas SET status='archived', previous_status_before_review=NULL, deleted_at=NOW(), updated_at=NOW() WHERE id=?", [$id]);
            db()->execute("UPDATE partner_submissions SET status='rejected', decision_notes='Unit telah dihapus oleh admin.', reviewed_by=?, reviewed_at=NOW(), updated_at=NOW() WHERE villa_id=? AND id<>? AND status IN ('pending','revision')", [Auth::id(),$id,$approvedSubmissionId ?? 0]);
            Audit::log('villa','delete','villa',$id,$villa,['deleted_at'=>now()->toDateTimeString()]);
        });
    }
}
