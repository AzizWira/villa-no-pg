<?php
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\{PublicController,AuthController,AdminController,PartnerController,ReviewController,ApiController};
Route::get('/',[PublicController::class,'home']);
Route::get('/villa',[PublicController::class,'catalog']);
Route::get('/sitemap.xml', function () {
    $urls = collect(['/','/villa','/peta'])->map(fn($path)=>url($path));
    foreach (db()->all("SELECT slug FROM villas WHERE status='active' AND deleted_at IS NULL") as $villa) $urls->push(url('/villa/'.$villa['slug']));
    $xml = '<?xml version="1.0" encoding="UTF-8"?><urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">';
    foreach ($urls as $url) $xml .= '<url><loc>'.htmlspecialchars($url,ENT_XML1,'UTF-8').'</loc></url>';
    return response($xml.'</urlset>',200,['Content-Type'=>'application/xml; charset=UTF-8']);
});
Route::get('/villa/{slug}',[PublicController::class,'detail']);
Route::get('/bandingkan',[PublicController::class,'compare']);
Route::get('/rencana-menginap',[PublicController::class,'plan']);
Route::get('/favorit',[PublicController::class,'favorites']);
Route::get('/peta',[PublicController::class,'map']);
Route::get('/ulasan/{token}',[ReviewController::class,'show']); Route::post('/ulasan/{token}',[ReviewController::class,'submit'])->middleware('throttle:10,1');
Route::middleware('guest')->group(function(){ Route::get('/login',[AuthController::class,'show'])->name('login'); Route::post('/login',[AuthController::class,'login'])->middleware('throttle:5,1'); });
Route::post('/logout',[AuthController::class,'logout'])->middleware('auth');
Route::get('/dashboard',function(){ $u=auth()->user(); return redirect($u?->role==='partner'?'/mitra':'/admin'); })->middleware('auth');
Route::middleware(['auth','role:owner,admin'])->prefix('admin')->group(function(){
 Route::get('/',[AdminController::class,'dashboard']); Route::get('/villa',[AdminController::class,'villas']); Route::get('/villa/tambah',[AdminController::class,'villaForm']); Route::post('/villa/tambah',[AdminController::class,'villaSave']); Route::get('/villa/{id}/edit',[AdminController::class,'villaForm']); Route::post('/villa/{id}/edit',[AdminController::class,'villaSave']); Route::post('/villa/{id}/arsip',[AdminController::class,'villaArchive']); Route::post('/villa/{id}/media/{mediaId}/hapus',[AdminController::class,'mediaDelete']); Route::get('/villa/{id}/harga',[AdminController::class,'pricing']); Route::post('/villa/{id}/harga',[AdminController::class,'pricingSave']); Route::post('/villa/{id}/harga/{specialId}/hapus',[AdminController::class,'specialDelete']);
 Route::get('/reservasi',[AdminController::class,'reservations']); Route::post('/reservasi',[AdminController::class,'reservationSave']); Route::post('/reservasi/{id}/pindah',[AdminController::class,'reservationMove']); Route::post('/reservasi/{id}/status',[AdminController::class,'reservationStatus']); Route::post('/reservasi/{id}/batal',[AdminController::class,'reservationCancel']); Route::post('/blokir',[AdminController::class,'blockSave']); Route::post('/blokir/{id}/batal',[AdminController::class,'blockDelete']);
 Route::get('/master',[AdminController::class,'masters']); Route::post('/master',[AdminController::class,'masterSave']); Route::post('/konten',[AdminController::class,'contentSave']); Route::get('/destinasi',[AdminController::class,'destinations']); Route::post('/destinasi',[AdminController::class,'destinationSave']); Route::get('/pengajuan',[AdminController::class,'submissions']); Route::post('/pengajuan/{id}',[AdminController::class,'submissionAction']); Route::get('/ulasan',[AdminController::class,'reviews']); Route::post('/ulasan/token',[AdminController::class,'reviewToken']); Route::post('/ulasan/{id}',[AdminController::class,'reviewAction']); Route::get('/analitik',[AdminController::class,'analytics']);
});
Route::middleware(['auth','role:owner'])->prefix('admin')->group(function(){ Route::get('/pengguna',[AdminController::class,'users']); Route::post('/pengguna',[AdminController::class,'userSave']); Route::get('/audit',[AdminController::class,'audit']); });
Route::middleware(['auth','role:partner'])->prefix('mitra')->group(function(){ Route::get('/',[PartnerController::class,'dashboard']); Route::get('/pengajuan',[PartnerController::class,'submissions']); Route::get('/pengajuan/tambah',[PartnerController::class,'form']); Route::post('/pengajuan/tambah',[PartnerController::class,'save']); Route::get('/unit/{villaId}/ajukan-perubahan',[PartnerController::class,'form']); Route::post('/unit/{villaId}/ajukan-perubahan',[PartnerController::class,'save']); Route::post('/unit/{villaId}/ajukan-penghapusan',[PartnerController::class,'deleteRequest']); Route::get('/statistik',[PartnerController::class,'stats']); });
Route::prefix('api')->group(function(){ Route::get('/villas',[ApiController::class,'villas']); Route::get('/villas/{id}/calendar',[ApiController::class,'calendar']); Route::get('/villas/{id}/quote',[ApiController::class,'quote']); Route::get('/admins',[ApiController::class,'admins']); Route::get('/admins/general',[ApiController::class,'generalAdmins']); Route::post('/analytics',[ApiController::class,'analytics'])->middleware('throttle:120,1'); Route::post('/chat',[ApiController::class,'chat'])->middleware('throttle:20,60'); Route::get('/wilayah',[ApiController::class,'binderbyte'])->middleware(['auth','throttle:30,1']); });
