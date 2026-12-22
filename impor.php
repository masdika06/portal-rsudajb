<?php
require __DIR__.'/core.php';
require __DIR__.'/sesi.php';
if(!$admin)stop('Masuk sebagai admin terlebih dahulu.',403);
$err='';
if($_SERVER['REQUEST_METHOD']==='POST'){
 if(!hash_equals($token,$_POST['csrf']??''))stop('Sesi tidak valid atau berkas melebihi batas PHP.',403);
 try{
 if(isset($_POST['simpan'])){
 $batch=$_SESSION['unggah']??[];
 if(!$batch||!hash_equals($batch['kode'],$_POST['kode']??''))throw new DomainException('Pratinjau sudah berubah. Unggah ulang berkas.');
 $db->beginTransaction();
 [$new,$skip,$diff]=rencana($batch['rows'],$batch['mulai']);
 if($new!==$batch['new']){$db->rollBack();unset($_SESSION['unggah']);throw new DomainException('Jadwal telah berubah. Unggah lagi untuk memeriksa hasil terbaru.');}
 tambahkan($new,$batch['mulai']);$db->commit();unset($_SESSION['unggah']);
 $_SESSION['jadwalMsg']=count($new).' jadwal baru ditambahkan. '.($skip+count($diff)).' baris dilewati. Jadwal lama tetap tersimpan.';
 header('Location: jadwal.php',true,303);exit;
 }
 unset($_SESSION['unggah']);
 $f=$_FILES['file']??[];$date=$_POST['mulai']??'';
 if(!tanggalValid($date))throw new DomainException('Isi tanggal berlaku.');
 if(($f['error']??1)!==0||$f['size']>2097152||!is_uploaded_file($f['tmp_name']))throw new DomainException('Pilih file maksimal 2 MB.');
 $ext=strtolower(pathinfo($f['name'],PATHINFO_EXTENSION));
 if(!in_array($ext,['csv','xlsx']))throw new DomainException('Pilih CSV atau Excel .xlsx.');
 $rows=bacaJadwal($f['tmp_name'],$ext==='xlsx');
 [$new,$skip,$diff]=rencana($rows,$date);
 $_SESSION['unggah']=['kode'=>bin2hex(random_bytes(16)),'rows'=>$rows,'new'=>$new,'mulai'=>$date];
 }catch(DomainException $e){$err=$e->getMessage();}
}
?>
<!doctype html><html lang="id"><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Unggah Jadwal Dokter</title><link rel="stylesheet" href="style.css?v=43">
<body class="admin"><header><div class="wrap bar"><a class="brand" href="admin.php"><img src="logo.webp" alt="">Menu Admin</a><a href="jadwal.php">Daftar jadwal</a></div></header>
<main class="wrap"><h1>Unggah Jadwal Dokter</h1>
<p>Untuk menambah satu dokter, gunakan <a href="jadwal.php#jadwalForm">Tambah Dokter</a>. Untuk banyak jadwal, unggah file yang hanya berisi tambahan atau file lengkap.</p>
<?php if($err):?><p class="notice"><?=h($err)?></p><?php endif?>
<form class="box" method="post" enctype="multipart/form-data"><input type="hidden" name="csrf" value="<?=$token?>">
<label>CSV atau Excel (.xlsx) · maksimal 2 MB dan 2.000 baris<input type="file" name="file" accept=".csv,.xlsx" required></label>
<label>Jadwal baru berlaku mulai<input type="date" name="mulai" required value="<?=date('Y-m-d')?>"></label>
<p>Gunakan satu hari per baris. Jadwal baru berulang setiap minggu dengan status Buka. Kombinasi layanan, nama dan hari yang sudah ada akan dilewati meskipun jamnya berubah. Gunakan Edit untuk mengubah jadwal lama.</p>
<button>Periksa file</button></form>
<?php if(!$err&&isset($new)):?>
<section class="box"><h2>Hasil pemeriksaan</h2>
<p><?=count($rows)?> baris · <strong><?=count($new)?> baru</strong> · <?=$skip?> sama · <?=count($diff)?> berbeda dan dilewati</p>
<?php foreach(['Jadwal baru'=>$new,'Sudah ada • data file berbeda'=>$diff] as $title=>$set):if(!$set)continue;?>
<details open><summary><?=h($title)?></summary><div class="tablewrap"><table><thead><tr><th>Layanan</th><th>Nama</th><th>Hari</th><th>Mulai</th><th>Akhir</th><th>Keterangan</th></tr></thead><tbody>
<?php foreach($set as [$p,$d,$w,$x,$y,$c]):?><tr><td><?=h($p)?></td><td><?=h($d)?></td><td><?=$hari[$w]?></td><td><?=h($x?:'—')?></td><td><?=h($y?:($x&&!str_contains(strtolower($c),'jam akhir tidak tercantum')?'Selesai':'—'))?></td><td><?=h($c)?></td></tr><?php endforeach?>
</tbody></table></div></details><?php endforeach?>
<?php if($new):?><form method="post"><input type="hidden" name="csrf" value="<?=$token?>"><input type="hidden" name="kode" value="<?=$_SESSION['unggah']['kode']?>"><button name="simpan" value="1">Simpan <?=count($new)?> jadwal baru</button> <a href="impor.php">Batal</a></form><?php endif?></section>
<?php endif?>
<p>Unduh contoh berisi data awal dalam format <a href="jadwal-awal.xlsx" download>Excel</a> atau <a href="jadwal-awal.csv" download>CSV</a>.</p></main></body></html>
