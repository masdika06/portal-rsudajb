<?php
require __DIR__.'/core.php';
require __DIR__.'/sesi.php';
$local=in_array($_SERVER['REMOTE_ADDR'],['127.0.0.1','::1'])&&in_array(parse_url('http://'.$_SERVER['HTTP_HOST'],PHP_URL_HOST),['localhost','127.0.0.1','[::1]']);
if($_SERVER['REQUEST_METHOD']==='POST'){
 if(!hash_equals($token,$_POST['csrf']??''))stop('Sesi tidak valid. Muat ulang halaman.',403);
 $act=$_POST['act']??'';
 if($act==='login'){
 $pass=$_POST['pass']??'';
 if(strlen($pass)>72)back('Maksimal 72 byte.');
 if(!$hash){
 if(!$local)stop('Buat akun dari localhost di server.',403);
 if(strlen($pass)<12||$pass!==($_POST['ulang']??''))back('Gunakan minimal 12 karakter dan ulangi dengan benar.');
 $s=$db->prepare('INSERT OR IGNORE INTO akun VALUES(1,?)');$s->execute([password_hash($pass,PASSWORD_DEFAULT)]);
 if(!$s->rowCount())back('Akun sudah dibuat. Silakan masuk.');
 }else{
 $ip=$_SERVER['REMOTE_ADDR'];
 $db->exec('DELETE FROM gagal WHERE waktu < '.(time()-600));
 $s=$db->prepare('SELECT COUNT(*) FROM gagal WHERE ip=?');$s->execute([$ip]);
 if($s->fetchColumn()>=6)back('Terlalu banyak percobaan. Tunggu 10 menit.');
 if(!password_verify($pass,$hash)){
 $db->prepare('INSERT INTO gagal VALUES(?,?)')->execute([$ip,time()]);back('Kata sandi salah.');
 }
 }
 session_regenerate_id(true);$_SESSION=['last'=>time()];back('Berhasil masuk sebagai admin.');
 }
 if(!$admin)stop('Silakan masuk sebagai admin.',403);
 if($act==='logout'){$_SESSION=[];session_destroy();header('Location: ./');exit;}
 $id=(int)($_POST['id']??0);
 if($act==='upload'){
 $f=$_FILES['gambar']??[];
 if(($f['error']??1)!==0||$f['size']>5242880||!is_uploaded_file($f['tmp_name']))back('Pilih gambar maksimal 5 MB. Periksa batas unggah PHP.');
 $a=@getimagesize($f['tmp_name']);
 if(!$a||!in_array($a[2],[IMAGETYPE_JPEG,IMAGETYPE_PNG,IMAGETYPE_WEBP])||$a[0]*$a[1]>20000000)back('Gunakan JPG, PNG atau WebP hingga 20 megapiksel.');
 $name=trim(str_replace(['_','-'],' ',pathinfo(basename($f['name']),PATHINFO_FILENAME)));
 $db->beginTransaction();
 unggah($name?:'Informasi pelayanan',file_get_contents($f['tmp_name']),$a['mime']);
 $db->commit();back('Gambar sudah tampil di halaman publik.');
 }
 if($act==='hide')$db->prepare('UPDATE poster SET aktif=0 WHERE id=?')->execute([$id]);
 elseif($act==='show'){ $db->beginTransaction();tampil($id);$db->commit(); }
 elseif($act==='delete')$db->prepare('DELETE FROM poster WHERE id=?')->execute([$id]);
 else stop('Pilihan tidak tersedia.');
 back(match($act){'hide'=>'Gambar disembunyikan.','show'=>'Gambar ditampilkan.','delete'=>'Gambar dihapus.'});
}
function hidden($act,$id=0){global $token;echo '<input type="hidden" name="csrf" value="'.$token.'"><input type="hidden" name="act" value="'.$act.'"><input type="hidden" name="id" value="'.$id.'">';}
$msg=$_SESSION['msg']??'';unset($_SESSION['msg']);
?>
<!doctype html><html lang="id"><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Admin • RSUD Ajibarang</title><link rel="stylesheet" href="style.css?v=43">
<body class="admin"><header><div class="wrap bar"><a href="./" class="brand"><img src="logo.webp" alt="">RSUD Ajibarang</a><a href="./">Halaman publik</a><?php if($admin):?><form method="post"><?php hidden('logout')?><button>Keluar</button></form><?php endif?></div></header>
<main class="wrap">
<?php if($msg):?><p class="notice"><?=h($msg)?></p><?php endif?>
<?php if(!$admin):?>
<form class="box login" method="post"><?php hidden('login')?><h1><?=$hash?'Masuk Admin':'Buat Akun Admin'?></h1>
<?php if(!$hash&&!$local):?>Akunn pertama hanya dapat dibuat melalui localhost pada komputer server.
<?php else:?><label>Kata sandi<input name="pass" type="password" required minlength="12" maxlength="72"></label>
<?php if(!$hash):?><label>Ulangi kata sandi (minimal 12 karakter)<input type="password" name="ulang" required></label><?php endif?>
<button><?=$hash?'Masuk':'Buat akun'?></button><?php endif?></form>
<?php else:?>
<h1>Kelola layanan</h1><div class="box"><h2>Jadwal dokter</h2>
<?php $rekap=$db->query("SELECT COUNT(DISTINCT dokter) AS n, COUNT(DISTINCT poli) AS p,COUNT(*) AS j FROM praktik WHERE jenis='jadwal'")->fetch();?>
<p><?=$rekap['n']?> tenaga layanan · <?=$rekap['p']?> unit · <?=$rekap['j']?> entri jadwal</p>
<div class="actions"><a class="outline" href="jadwal.php#jadwalForm">Tambah Dokter</a><a class="outline" href="foto-dokter.php">Unggah Foto Dokter</a><a class="outline" href="impor.php">Unggah Jadwal Dokter</a><a class="outline" href="jadwal.php#daftar">Daftar &amp; status jadwal</a></div></div><h2>Kelola poster</h2>
<form method="post" class="box" enctype="multipart/form-data"><?php hidden('upload')?>
<label>Pilih gambar untuk halaman publik<input type="file" name="gambar" accept="image/jpeg,image/png,image/webp" required></label>
<p>JPG, PNG atau WebP hingga 5 MB. Nama file menjadi judul poster. Pastikan gambar dan nama file boleh dibaca masyarakat.</p>
<img id="preview" hidden alt="Pratinjau"><button>Unggah &amp; Tampilkan</button></form>
<h2>Daftar poster</h2>
<?php foreach(galeri(true) as $r):?>
<section class="box manage"><a target="_blank" href="poster.php?lihat=<?=$r['id']?>"><img src="poster.php?lihat=<?=$r['id']?>" loading="lazy" alt="Perbesar"></a><div><h3><?=h($r['judul'])?></h3><p><?=$r['aktif']?'Tampil di halaman publik':'Tersembunyi'?></p>
<form method="post"><?php hidden($r['aktif']?'hide':'show',$r['id'])?><button><?=$r['aktif']?'Sembunyikan':'Tampilkan'?></button></form>
<form class="del" method="post"><?php hidden('delete',$r['id'])?><button>Hapus</button></form></div></section>
<?php endforeach;endif?></main><script src="admin.js"></script></body></html>
