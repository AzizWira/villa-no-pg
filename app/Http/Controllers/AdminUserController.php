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

        $duplicate = db()->first('SELECT id FROM users WHERE email=? AND deleted_at IS NULL AND id<>?', [$email, $id]);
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

    public function audit()
    {
        Auth::requireRole('owner');$logs=db()->all("SELECT al.*,u.name user_name FROM audit_logs al LEFT JOIN users u ON u.id=al.user_id ORDER BY al.created_at DESC LIMIT 300");return view('dashboard/admin/audit',compact('logs'));
    }
}
