<?php
require __DIR__.'/core.php';
require __DIR__.'/sesi.php';
if(!$admin)stop('Silakan masuk sebagai admin.',403);
$daftar=$db->query("SELECT dokter,group_concat(DISTINCT poli) FROM praktik WHERE dokter<>'' AND jenis IN ('jadwal','cuti') GROUP BY dokter ORDER BY dokter COLLATE NOCASE")->fetchAll(PDO::FETCH_KEY_PAIR);
$pilih=(string)($_GET['nama']??'');
$pesan=$_SESSION['fotoMsg']??'';unset($_SESSION['fotoMsg']);
if($_SERVER['REQUEST_METHOD']==='POST'){
 if(!hash_equals($token,$_POST['csrf']??''))stop('Sesi tidak valid atau berkas terlalu besar.',403);
 $pilih=$_POST['nama']??'';
 if(!isset($daftar[$pilih]))stop('Nama dokter tidak ditemukan.',404);
 try{
 if(($_POST['act']??'')==='hapus'){
 $db->beginTransaction();
 $db->prepare('INSERT OR IGNORE INTO foto_tersembunyi(nama) VALUES(?)')->execute([$pilih]);
 $db->prepare('DELETE FROM foto_dokter WHERE nama=?')->execute([$pilih]);
 $db->commit();
 $pesan='Foto telah dihapus. Jadwal tetap tersimpan.';
 }else{
 $f=$_FILES['foto']??[];
 if(($f['error']??1)!==0||$f['size']>5242880||!is_uploaded_file($f['tmp_name']))throw new DomainException('Pilih berkas gambar maksimal 5 MB.');
 $a=@getimagesize($f['tmp_name']);
 if(!$a||!in_array($a[2],[IMAGETYPE_JPEG,IMAGETYPE_PNG,IMAGETYPE_WEBP])||$a[0]*$a[1]>20000000)throw new DomainException('Pilih JPG, PNG atau WebP hingga 20 megapiksel.');
 $bytes=file_get_contents($f['tmp_name']);
 $s=$db->prepare('INSERT OR REPLACE INTO foto_dokter(nama,mime,foto) VALUES(?,?,?)');
 $s->bindValue(1,$pilih);$s->bindValue(2,$a['mime']);$s->bindValue(3,$bytes,PDO::PARAM_LOB);$s->execute();
 $pesan='Foto sudah tampil di semua jadwal atas nama '.$pilih.'.';
 }
 $_SESSION['fotoMsg']=$pesan;
 header('Location: foto-dokter.php?nama='.rawurlencode($pilih),true,303);exit;
 }catch(DomainException $e){$pesan=$e->getMessage();}
}
$foto=daftarFoto();
?>
<!doctype html><html lang="id"><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Foto dokter • RSUD Ajibarang</title><link rel="stylesheet" href="style.css?v=43">
<body class="admin"><header><div class="wrap bar"><a class="brand" href="admin.php"><img src="logo.webp" alt="">Menu Admin</a><a href="jadwal.php#daftar">Daftar jadwal</a><a href="./#jadwal">Jadwal publik</a></div></header>
<main class="wrap"><h1>Unggah Foto Dokter</h1><p>Satu foto untuk semua hari praktik dengan nama dan gelar yang sama. Gunakan foto yang sudah disetujui untuk publikasi.</p>
<?php if($pesan):?><p class="notice" role="status"><?=h($pesan)?></p><?php endif?>
<?php if(isset($daftar[$pilih])):?>
<section class="box profil"><div id="potretLama"><?=potret($pilih,$foto)?></div><img id="baru" class="potret" alt="Pratinjau" hidden>
<div><h2><?=h($pilih)?></h2><p><?=h($daftar[$pilih])?></p>
<form method="post" enctype="multipart/form-data" id="unggah"><input type="hidden" name="csrf" value="<?=$token?>"><input type="hidden" name="nama" value="<?=h($pilih)?>">
<label>Pilih foto JPG, PNG atau WebP · maksimal 5 MB<input type="file" name="foto" accept="image/jpeg,image/png,image/webp" required></label>
<p id="hasil" role="status">Gunakan foto dengan wajah di tengah.</p>
<button id="simpan">Simpan &amp; Tampilkan</button></form>
<?php if(isset($foto[$pilih])):?><form method="post" id="hapus"><input type="hidden" name="csrf" value="<?=$token?>"><input type="hidden" name="nama" value="<?=h($pilih)?>"><input type="hidden" name="act" value="hapus"><button>Hapus foto</button></form><?php endif?></div></section>
<?php endif?>
<label>Cari dokter atau poli<input type="search" id="cari" placeholder="Ketik nama atau layanan"></label>
<div class="katalog"><?php foreach($daftar as $nama=>$unit):?><a href="?nama=<?=rawurlencode($nama)?>" class="box profil"><?=potret($nama,$foto)?><div><?=h($nama)?><small><?=h($unit)?></small><span><?=isset($foto[$nama])?'Ganti foto':'Unggah foto'?></span></div></a><?php endforeach?></div>
<p hidden id="nihil">Nama tidak ditemukan. <a href="jadwal.php">Tambah dokter</a></p></main><script src="dokter.js"></script></body></html>
