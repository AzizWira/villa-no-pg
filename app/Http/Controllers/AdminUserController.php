<?php
namespace App\Http\Controllers;

use App\Core\Audit;
use App\Core\Auth;
use App\Core\Csrf;

final class AdminUserController
{
    public function users()
    {
        Auth::requireRole('owner');
        $users = db()->all("SELECT * FROM users WHERE deleted_at IS NULL ORDER BY FIELD(role,'owner','admin','partner'),name");
        $ownerCount = (int) db()->scalar("SELECT COUNT(*) FROM users WHERE role='owner' AND deleted_at IS NULL");
        $activeOwnerCount = (int) db()->scalar("SELECT COUNT(*) FROM users WHERE role='owner' AND is_active=1 AND deleted_at IS NULL");

        foreach ($users as &$row) {
            $row['can_toggle_active'] = !($row['role'] === 'owner' && (int) $row['is_active'] === 1 && $activeOwnerCount <= 1);
        }
        unset($row);

        return view('dashboard/admin/users', compact('users', 'ownerCount', 'activeOwnerCount'));
    }

    public function userSave()
    {
        Auth::requireRole('owner');
        Csrf::validate();

        return db()->transaction(function () {
        db()->all("SELECT id FROM users WHERE role='owner' AND deleted_at IS NULL FOR UPDATE");
        $id = (int) ($_POST['id'] ?? 0);
        $before = $id ? db()->first('SELECT * FROM users WHERE id=? AND deleted_at IS NULL', [$id]) : null;
        $email = strtolower(trim($_POST['email'] ?? ''));
        $name = trim($_POST['name'] ?? '');
        $role = $_POST['role'] ?? 'admin';
        $whatsapp = preg_replace('/\D+/', '', $_POST['whatsapp'] ?? '');
        $requestedActive = isset($_POST['is_active']) ? 1 : 0;

        if (!$name || !filter_var($email, FILTER_VALIDATE_EMAIL) || !in_array($role, ['owner','admin','partner'], true)) {
            flash('error', 'Data pengguna tidak valid.');
            return redirect('/admin/pengguna');
        }

        $duplicate = db()->first('SELECT id FROM users WHERE email=? AND id<>?', [$email, $id]);
        if ($duplicate) {
            flash('error', 'Email sudah digunakan akun lain.');
            return redirect('/admin/pengguna');
        }

        $activeOwnerCount = (int) db()->scalar("SELECT COUNT(*) FROM users WHERE role='owner' AND is_active=1 AND deleted_at IS NULL");
        $isProtectedLastOwner = $before
            && $before['role'] === 'owner'
            && (int) $before['is_active'] === 1
            && $activeOwnerCount <= 1;

        if ($isProtectedLastOwner && ($role !== 'owner' || $requestedActive === 0)) {
            flash('error', 'Owner aktif terakhir tidak dapat dinonaktifkan atau diubah ke role lain. Tambahkan dan aktifkan owner lain terlebih dahulu.');
            return redirect('/admin/pengguna');
        }

        // Owner baru selalu dibuat aktif. Checkbox status baru boleh dipakai setelah
        // setidaknya ada owner aktif lain yang menjaga akses sistem.
        $active = $role === 'owner' && !$before ? 1 : $requestedActive;
        if ($isProtectedLastOwner) $active = 1;

        if ($id) {
            if (!$before) {
                flash('error', 'Pengguna tidak ditemukan.');
                return redirect('/admin/pengguna');
            }

            $params = [$name, $email, $role, $whatsapp, $active];
            $sql = 'UPDATE users SET name=?,email=?,role=?,whatsapp=?,is_active=?,updated_at=NOW()';
            if (!empty($_POST['password'])) {
                $sql .= ',password=?';
                $params[] = password_hash($_POST['password'], PASSWORD_DEFAULT);
            }
            $sql .= ' WHERE id=?';
            $params[] = $id;
            db()->execute($sql, $params);
        } else {
            if (empty($_POST['password'])) {
                flash('error', 'Kata sandi pengguna baru wajib diisi.');
                return redirect('/admin/pengguna');
            }

            $id = db()->insert(
                'INSERT INTO users (name,email,password,role,whatsapp,is_active,created_at,updated_at) VALUES (?,?,?,?,?,?,NOW(),NOW())',
                [$name, $email, password_hash($_POST['password'], PASSWORD_DEFAULT), $role, $whatsapp, $active]
            );
        }

        if ($before) unset($before['password']);
        Audit::log('user', $before ? 'update' : 'create', 'user', $id, $before, db()->first('SELECT id,name,email,role,whatsapp,is_active FROM users WHERE id=?', [$id]));
        flash('success', 'Pengguna berhasil disimpan.');
        return redirect('/admin/pengguna');
        });
    }

    public function userDelete(string $id)
    {
        Auth::requireRole('owner');
        Csrf::validate();
        $id = (int) $id;
        try {
            db()->transaction(function () use ($id) {
                db()->all("SELECT id FROM users WHERE role='owner' AND deleted_at IS NULL FOR UPDATE");
                $user = db()->first('SELECT * FROM users WHERE id=? AND deleted_at IS NULL FOR UPDATE', [$id]);
                if (!$user) throw new \DomainException('Pengguna tidak ditemukan.');
                if ($id === Auth::id()) throw new \DomainException('Akun yang sedang digunakan tidak dapat dihapus.');
                if ($user['role']==='owner' && $user['is_active'] && (int)db()->scalar("SELECT COUNT(*) FROM users WHERE role='owner' AND is_active=1 AND deleted_at IS NULL") <= 1) {
                    throw new \DomainException('Owner aktif terakhir tidak dapat dihapus.');
                }
                if (db()->first("SELECT id FROM villas WHERE partner_id=? AND deleted_at IS NULL LIMIT 1",[$id])) {
                    throw new \DomainException('Pindahkan kepemilikan unit mitra sebelum menghapus akun.');
                }
                if (db()->first("SELECT v.id FROM villas v JOIN villa_admins va ON va.villa_id=v.id AND va.user_id=? WHERE v.status='active' AND v.deleted_at IS NULL AND NOT EXISTS (SELECT 1 FROM villa_admins other JOIN users u ON u.id=other.user_id WHERE other.villa_id=v.id AND u.id<>? AND u.role IN ('owner','admin') AND u.is_active=1 AND u.deleted_at IS NULL) LIMIT 1",[$id,$id])) {
                    throw new \DomainException('Tambahkan admin penanggung jawab pengganti untuk unit aktif terlebih dahulu.');
                }
                db()->execute('UPDATE users SET is_active=0, deleted_at=NOW(), updated_at=NOW() WHERE id=?', [$id]);
                db()->execute("UPDATE partner_submissions SET status='rejected', decision_notes='Akun mitra telah dihapus.', reviewed_by=?, reviewed_at=NOW(), updated_at=NOW() WHERE partner_id=? AND status IN ('pending','revision')", [Auth::id(),$id]);
                unset($user['password']);
                Audit::log('user','delete','user',$id,$user,['deleted_at'=>now()->toDateTimeString()]);
            });
            flash('success','Pengguna berhasil dihapus.');
        } catch (\DomainException $e) {
            flash('error',$e->getMessage());
        }
        return redirect('/admin/pengguna');
    }

    public function audit()
    {
        Auth::requireRole('owner');$logs=db()->all("SELECT al.*,u.name user_name FROM audit_logs al LEFT JOIN users u ON u.id=al.user_id ORDER BY al.created_at DESC LIMIT 300");return view('dashboard/admin/audit',compact('logs'));
    }
}
