<?php
declare(strict_types=1);
date_default_timezone_set('Asia/Jakarta');
ini_set('display_errors','0');
header("Content-Security-Policy: default-src 'self'; img-src 'self' data: blob:; base-uri 'none'; form-action 'self'; frame-ancestors 'none'; object-src 'none'");
header("Cache-Control: no-store");
header('X-Content-Type-Options: nosniff');
function h($v){return htmlspecialchars((string)$v,ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8');}
function stop($msg,$code=400){http_response_code($code);exit(h($msg));}
set_exception_handler(function(Throwable $e){
 error_log($e->getMessage());
 stop('Penyimpanan tidak tersedia. Periksa PDO SQLite dan izin folder sesuai panduan.',503);
});
if(!in_array('sqlite',PDO::getAvailableDrivers()))stop('Aktifkan extension=pdo_sqlite di php.ini dan mulai ulang Apache.',503);
$dir=dirname(realpath($_SERVER['DOCUMENT_ROOT'])).'/data-ajibarang';
if(!is_dir($dir)&&!mkdir($dir,0700)&&!is_dir($dir))stop('Tidak dapat membuat folder data.',503);
$db=new PDO('sqlite:'.$dir.'/portal.sqlite');
$db->exec("PRAGMA foreign_keys=ON;PRAGMA busy_timeout=5000;
CREATE TABLE IF NOT EXISTS akun(id INTEGER PRIMARY KEY CHECK(id=1),sandi TEXT);
CREATE TABLE IF NOT EXISTS gagal(ip TEXT, waktu INTEGER);
CREATE TABLE IF NOT EXISTS poster(id INTEGER PRIMARY KEY AUTOINCREMENT,judul TEXT,teks TEXT,aktif INTEGER,gambar BLOB,mime TEXT,sidik TEXT UNIQUE,revisi INTEGER DEFAULT 1);
CREATE TABLE IF NOT EXISTS versi_poster(id INTEGER PRIMARY KEY);
CREATE TABLE IF NOT EXISTS urutan(n INTEGER PRIMARY KEY AUTOINCREMENT,pid INTEGER UNIQUE REFERENCES poster(id) ON DELETE CASCADE);");
function tampil($id){
 global $db;
 $db->prepare('UPDATE poster SET aktif=1 WHERE id=?')->execute([$id]);
 $db->prepare('INSERT OR REPLACE INTO urutan(pid) VALUES(?)')->execute([$id]);
}
function unggah($name,$bytes,$mime){
 global $db;
 $key=hash('sha256',$bytes);
 $s=$db->prepare('SELECT id FROM poster WHERE sidik=?');$s->execute([$key]);
 $id=$s->fetchColumn();
 if(!$id){
 $s=$db->prepare("INSERT INTO poster(judul,teks,aktif,gambar,mime,sidik) VALUES(?,'',1,?,?,?)");
 $s->bindValue(1,$name);$s->bindValue(2,$bytes,PDO::PARAM_LOB);$s->bindValue(3,$mime);$s->bindValue(4,$key);$s->execute();
 $id=$db->lastInsertId();
 }
 tampil($id);
}
if(!$db->query('SELECT 1 FROM versi_poster WHERE id=1')->fetchColumn()){
 $db->beginTransaction();
 if($db->exec('INSERT OR IGNORE INTO versi_poster VALUES(1)')&&!$db->query('SELECT count(*) FROM poster')->fetchColumn()){
 foreach(require __DIR__.'/contoh.php' as [$judul,$foto])unggah($judul,base64_decode($foto),'image/webp');
 unset($foto);
 }
 $db->commit();
}
function galeri($semua=false){
 global $db;
 return $db->query('SELECT id,judul,aktif FROM poster LEFT JOIN urutan ON pid=id '.($semua?'':'WHERE aktif=1').' ORDER BY aktif DESC,n DESC,id DESC')->fetchAll(PDO::FETCH_ASSOC);
}
$hari=[1=>'Senin','Selasa','Rabu','Kamis','Jumat','Sabtu','Minggu'];
$db->exec("CREATE TABLE IF NOT EXISTS praktik(id INTEGER PRIMARY KEY AUTOINCREMENT,jenis TEXT,poli TEXT,dokter TEXT,hari TEXT,mulai TEXT,akhir TEXT,dari TEXT,sampai TEXT,catatan TEXT, buka INTEGER NOT NULL DEFAULT 1, UNIQUE(jenis,poli,dokter,hari,mulai,akhir,dari,sampai));
CREATE TABLE IF NOT EXISTS migrasi_manual(id INTEGER PRIMARY KEY);");
if(!$db->query('SELECT 1 FROM migrasi_manual')->fetchColumn()){
 $db->beginTransaction();
 if($db->exec('INSERT OR IGNORE INTO migrasi_manual VALUES(1)')&&$db->query("SELECT 1 FROM sqlite_master WHERE type='table' AND name='info'")->fetchColumn()){
 $db->exec("INSERT OR IGNORE INTO praktik(jenis,poli,dokter,hari,mulai,akhir,dari,sampai,catatan) SELECT jenis,poli,dokter,'',mulai,akhir,dari,sampai,catatan FROM info WHERE jenis IN ('jadwal','cuti','poli')");
 }
 $db->commit();
}
function tanggalValid($x){return is_string($x)&&preg_match('/^\d{4}-\d{2}-\d{2}$/D',$x)&&date('Y-m-d',strtotime($x)?:0)===$x;}
function tgl($x){return date('d/m/Y',strtotime($x));}
function jam($r){return match($r['jenis']){'cuti'=>'Cuti','tutup'=>'Poli tutup',default=>!$r['dari']?'Jam belum tersedia':$r['dari'].' – '.($r['sampai']?$r['sampai'].' WIB':(str_contains(strtolower($r['catatan']),'jam akhir tidak tercantum')?'belum diketahui':'selesai'))};}
function namaKey($s){return preg_replace('/[^a-z0-9]/','',strtolower($s));}
require_once __DIR__.'/baca.php';
$db->exec('CREATE TABLE IF NOT EXISTS awal4(id INTEGER PRIMARY KEY,jumlah INTEGER)');
if(!$db->query('SELECT 1 FROM awal4')->fetchColumn()){
 $db->beginTransaction();
 if($db->exec('INSERT OR IGNORE INTO awal4 VALUES(1,0)')){
 $awal=bacaJadwal(__DIR__.'/jadwal-awal.csv');
 [$baru]=rencana($awal,'2026-12-21');
 tambahkan($baru,'2026-12-21');
 $db->exec('UPDATE awal4 SET jumlah='.count($baru));
 $db->exec("INSERT OR IGNORE INTO praktik(jenis,poli,dokter,hari,mulai,akhir,dari,sampai,catatan,buka) VALUES('tutup','Seluruh poli rawat jalan','','','2026-12-25','2026-12-26','','','Libur Natal dan cuti bersama. Buka kembali Senin, 28 Desember 2026.',0)");
 }
 $db->commit();
}
$db->exec('CREATE TABLE IF NOT EXISTS foto_dokter(id INTEGER PRIMARY KEY AUTOINCREMENT,nama TEXT UNIQUE NOT NULL,mime TEXT NOT NULL,foto BLOB NOT NULL)');
$db->exec('CREATE TABLE IF NOT EXISTS foto_tersembunyi(nama TEXT PRIMARY KEY)');
function daftarFoto(){
 global $db;
 $asli=require __DIR__.'/tim.php';
 foreach($db->query('SELECT nama FROM foto_tersembunyi') as $row)unset($asli[$row['nama']]);
 return $db->query('SELECT nama,id FROM foto_dokter')->fetchAll(PDO::FETCH_KEY_PAIR)+$asli;
}
function potret($nama,$foto){
 if(!$nama)return '';
 if(isset($foto[$nama]) && str_starts_with((string)$foto[$nama],'orang'))return '<span class="potret asli '.$foto[$nama].'" role="img" aria-label="Foto '.h($nama).'"></span>';
 if(isset($foto[$nama]))return '<img loading="lazy" class="potret" src="potret.php?id='.(int)$foto[$nama].'" alt="Foto '.h($nama).'">';
 return '<span class="potret kosong" aria-hidden="true"><svg width="55%" height="55%" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6"><circle cx="12" cy="8" r="4"/><path d="M4 21a8 8 0 0 1 16 0"/></svg></span>';
}
