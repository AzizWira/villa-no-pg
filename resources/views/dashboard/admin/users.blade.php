@extends('layouts.dashboard')
@section('content')
<?php $pageTitle='Admin dan Mitra'; ?>
<div class="dashboard-columns">
  <form class="form-card" method="post" action="<?= url('/admin/pengguna') ?>" data-user-form data-active-owner-count="<?= (int)$activeOwnerCount ?>">
    <?= csrf_field() ?>
    <input type="hidden" name="id">
    <h3>Tambah / Edit Akun</h3>
    <div class="form-stack">
      <div class="form-group"><label>Nama</label><input class="form-control" name="name" required></div>
      <div class="form-group"><label>Email</label><input class="form-control" type="email" name="email" required></div>
      <div class="form-grid">
        <div class="form-group">
          <label>Role</label>
          <select class="form-control" name="role" data-user-role required>
            <option value="admin">Admin</option>
            <option value="partner">Mitra</option>
            <option value="owner">Owner</option>
          </select>
        </div>
        <div class="form-group"><label>WhatsApp</label><input class="form-control" name="whatsapp" placeholder="62812..."></div>
      </div>
      <div class="form-group">
        <label>Kata sandi</label>
        <div class="password-field">
          <input class="form-control" type="password" name="password" data-required-new-account autocomplete="new-password">
          <button class="password-toggle" type="button" data-password-toggle aria-label="Tampilkan kata sandi" title="Tampilkan kata sandi"><span data-password-icon></span></button>
        </div>
        <small class="muted">Wajib untuk akun baru; kosongkan saat edit jika tidak diganti.</small>
      </div>
      <label class="check" data-active-control><input type="checkbox" name="is_active" value="1" checked> Akun aktif</label>
      <div class="status-note hidden" data-owner-protected-note>Owner aktif terakhir wajib tetap aktif. Tambahkan dan aktifkan owner lain terlebih dahulu jika ingin menonaktifkan akun ini.</div>
      <button class="btn btn-primary">Simpan Pengguna</button>
    </div>
  </form>
  <div class="form-card">
    <h3>Aturan Akses</h3>
    <p class="muted">Owner dapat mengelola akun. Mitra hanya dapat mengajukan unit/perubahan/penghapusan dan melihat performa unit miliknya.</p>
    <div class="status-note" style="margin-top:14px">
      Total owner: <strong><?= (int)$ownerCount ?></strong> · Owner aktif: <strong><?= (int)$activeOwnerCount ?></strong>.
      Owner aktif terakhir tidak dapat dinonaktifkan.
    </div>
  </div>
</div>
<div class="table-card">
  <div class="table-wrap">
    <table class="data-table">
      <thead><tr><th>Pengguna</th><th>Role</th><th>WhatsApp</th><th>Status</th><th>Aksi</th></tr></thead>
      <tbody>
      <?php foreach($users as $u): ?>
        <tr>
          <td><strong><?= e($u['name']) ?></strong><small class="muted" style="display:block"><?= e($u['email']) ?></small></td>
          <td><?= e(human_status($u['role'])) ?></td>
          <td><?= e($u['whatsapp']) ?></td>
          <td><span class="badge <?= $u['is_active']?'active':'inactive' ?>"><?= $u['is_active']?'Aktif':'Nonaktif' ?></span></td>
          <td><div class="action-group">
            <button class="btn btn-outline btn-sm" type="button" data-edit-row='<?= e(json_encode([
              'id'=>$u['id'],
              'name'=>$u['name'],
              'email'=>$u['email'],
              'role'=>$u['role'],
              'whatsapp'=>$u['whatsapp'],
              'is_active'=>$u['is_active'],
              '_can_toggle_active'=>$u['can_toggle_active'] ? 1 : 0,
            ],JSON_UNESCAPED_UNICODE)) ?>'>Edit</button>
            <?php if ((int)$u['id'] !== \App\Core\Auth::id() && $u['can_toggle_active']): ?>
              <form method="post" action="<?= url('/admin/pengguna/'.$u['id'].'/hapus') ?>"><?= csrf_field() ?><button type="submit" class="btn btn-danger btn-sm" data-confirm="Hapus akun ini? Akses pengguna akan dicabut.">Hapus</button></form>
            <?php endif; ?>
          </div></td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>
@endsection
