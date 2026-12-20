<?php
use App\Support\LegacyDatabase; use Illuminate\Support\Facades\Cookie; use Illuminate\Support\Facades\DB;
if(!function_exists('db')){ function db(): LegacyDatabase { static $db; return $db ??= new LegacyDatabase(); } }
if(!function_exists('flash')){ function flash(string $key, ?string $value=null): ?string { if($value!==null){ session()->flash($key,$value); return null; } return session()->pull($key); } }
if(!function_exists('upload_url')){ function upload_url(?string $path,string $fallback='villas/placeholder-1.svg'): string { return url('uploads/'.ltrim($path ?: $fallback,'/')); } }
if(!function_exists('date_id')){ function date_id(?string $date,bool $withTime=false): string { if(!$date)return '-'; $months=[1=>'Januari','Februari','Maret','April','Mei','Juni','Juli','Agustus','September','Oktober','November','Desember']; $ts=strtotime($date); $text=(int)date('j',$ts).' '.$months[(int)date('n',$ts)].' '.date('Y',$ts); return $withTime?$text.' pukul '.date('H.i',$ts).' WIB':$text; } }
if(!function_exists('date_range_id')){ function date_range_id(string $a,string $b): string { return date_id($a).' – '.date_id($b); } }
if(!function_exists('money')){ function money(mixed $v): string { return 'Rp'.number_format((float)$v,0,',','.'); } }
if(!function_exists('normalize_external_url')){ function normalize_external_url(?string $v): string { $v=trim((string)$v); if($v===''||!filter_var($v,FILTER_VALIDATE_URL))return ''; $s=strtolower((string)parse_url($v,PHP_URL_SCHEME)); return in_array($s,['http','https'],true)?$v:''; } }
if(!function_exists('slugify')){ function slugify(string $t): string { return \Illuminate\Support\Str::slug($t) ?: bin2hex(random_bytes(4)); } }
if(!function_exists('checked')){ function checked(bool $c): string { return $c?'checked':''; } }
if(!function_exists('selected')){ function selected(mixed $a,mixed $b): string { return (string)$a===(string)$b?'selected':''; } }
if(!function_exists('human_status')){ function human_status(string $s): string { return ['owner'=>'Owner','admin'=>'Admin','partner'=>'Mitra','active'=>'Aktif','inactive'=>'Nonaktif','review'=>'Sementara Tidak Tersedia','archived'=>'Arsip','draft'=>'Draft','dp'=>'DP Masuk','paid'=>'Lunas','cancelled'=>'Dibatalkan','blocked'=>'Diblokir Admin','maintenance'=>'Perawatan','pending'=>'Menunggu Persetujuan','approved'=>'Disetujui','rejected'=>'Ditolak','revision'=>'Perlu Revisi','new'=>'Unit Baru','update'=>'Perubahan','delete'=>'Penghapusan'][$s]??ucfirst(str_replace('_',' ',$s)); } }
if(!function_exists('upload_file')){ function upload_file(string $field,string $folder,array $allowed=['image/jpeg','image/png','image/webp']): ?string { if(empty($_FILES[$field])||$_FILES[$field]['error']===UPLOAD_ERR_NO_FILE)return null; $file=$_FILES[$field]; if($file['error']!==UPLOAD_ERR_OK)throw new RuntimeException('Upload gagal.'); if($file['size']>5*1024*1024)throw new RuntimeException('Ukuran file terlalu besar.'); $finfo=new finfo(FILEINFO_MIME_TYPE); $mime=$finfo->file($file['tmp_name']); if(!in_array($mime,$allowed,true))throw new RuntimeException('Tipe file tidak didukung.'); $ext=['image/jpeg'=>'jpg','image/png'=>'png','image/webp'=>'webp'][$mime]??'bin'; $name=bin2hex(random_bytes(16)).'.'.$ext; $dir=public_path('uploads/'.trim($folder,'/')); if(!is_dir($dir))mkdir($dir,0775,true); if(!move_uploaded_file($file['tmp_name'],$dir.'/'.$name))throw new RuntimeException('File gagal disimpan.'); return trim($folder,'/').'/'.$name; } }
if(!function_exists('client_token')){ function client_token(): string { $token=request()->cookie('n2k_visitor'); if(!$token){ $token=bin2hex(random_bytes(16)); Cookie::queue(cookie('n2k_visitor',$token,525600,'/',null,false,true,false,'Lax')); } return $token; } }
if(!function_exists('analytics')){ function analytics(string $event,?int $villaId=null,array $meta=[]): void { try{ DB::table('analytics_events')->insert(['event_name'=>$event,'villa_id'=>$villaId,'visitor_token'=>client_token(),'metadata_json'=>json_encode($meta,JSON_UNESCAPED_UNICODE),'created_at'=>now()]); }catch(Throwable $e){ report($e); } } }

if(!function_exists('strict_date')){ function strict_date(string $value): DateTimeImmutable { $date=DateTimeImmutable::createFromFormat('!Y-m-d',$value); if(!$date || $date->format('Y-m-d')!==$value) throw new InvalidArgumentException('Format tanggal tidak valid.'); return $date; } }


if (!function_exists('versioned_asset')) {
    function versioned_asset(string $path): string
    {
        $file = public_path($path);
        $version = is_file($file) ? hash_file('sha256', $file) : false;

        return asset($path).($version ? '?v='.substr($version, 0, 16) : '');
    }
}
