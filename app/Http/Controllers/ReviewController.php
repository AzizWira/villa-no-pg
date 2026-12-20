<?php
namespace App\Http\Controllers;

use App\Core\Csrf;

final class ReviewController
{
    public function show(string $token)
    {
        $record = db()->first("SELECT rt.*,v.name villa_name,v.slug villa_slug FROM review_tokens rt JOIN villas v ON v.id=rt.villa_id WHERE rt.token=? AND v.deleted_at IS NULL", [$token]);
        if (!$record || $record['used_at']) {
            return view('public/review-invalid');
            return;
        }
        return view('public/review-form', compact('record','token'));
    }

    public function submit(string $token)
    {
        Csrf::validate();
        $rating = (int)($_POST['rating'] ?? 0);
        $text = trim($_POST['review_text'] ?? '');
        $anonymous = isset($_POST['anonymous']);
        $name = $anonymous ? null : trim($_POST['name'] ?? '');
        if ($rating < 1 || $rating > 5 || mb_strlen($text) < 5 || (!$anonymous && $name === '')) {
            flash('error', 'Rating, ulasan minimal 5 karakter, serta nama atau pilihan anonim wajib diisi.');
            return redirect('/ulasan/' . rawurlencode($token));
        }
        try {
            db()->transaction(function () use ($token,$rating,$text,$name,$anonymous) {
                $sql = db()->driver()==='mysql'
                    ? 'SELECT * FROM review_tokens WHERE token=? FOR UPDATE'
                    : 'SELECT * FROM review_tokens WHERE token=?';
                $record = db()->first($sql, [$token]);
                if (!$record || $record['used_at'] || !db()->first('SELECT id FROM villas WHERE id=? AND deleted_at IS NULL',[$record['villa_id']])) throw new \RuntimeException('Token ulasan sudah digunakan.');
                $reviewId = db()->insert('INSERT INTO reviews (villa_id,rating,review_text,reviewer_name,is_anonymous,is_visible,created_at,updated_at) VALUES (?,?,?,?,?,1,NOW(),NOW())', [$record['villa_id'],$rating,$text,$name,$anonymous?1:0]);
                if (!empty($_FILES['photo']['name'])) {
                    $path = upload_file('photo','reviews');
                    if ($path) db()->execute('INSERT INTO review_photos (review_id,path,created_at) VALUES (?,?,NOW())', [$reviewId,$path]);
                }
                db()->execute('UPDATE review_tokens SET used_at=NOW(),used_ip=? WHERE id=?', [$_SERVER['REMOTE_ADDR']??null,$record['id']]);
            });
            return view('public/review-success');
        } catch (\Throwable $e) {
            flash('error', $e->getMessage());
            return redirect('/ulasan/' . rawurlencode($token));
        }
    }
}
