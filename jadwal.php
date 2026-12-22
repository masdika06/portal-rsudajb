<?php
require __DIR__.'/core.php';
require __DIR__.'/sesi.php';
if(!$admin)stop('Masuk melalui menu Admin terlebih dahulu.',403);
$jenis=['jadwal'=>'Praktik dokter','cuti'=>'Dokter cuti','poli'=>'Jam buka poli','tutup'=>'Tutup seluruh poli rawat jalan'];
$id=(int)($_GET['id']??0);
$info=$_SESSION['jadwalMsg']??'';unset($_SESSION['jadwalMsg']);
function kembali($m){$_SESSION['jadwalMsg']=$m;header('Location: jadwal.php',true,303);exit;}
$v=['buka'=>1,'jenis'=>'jadwal','poli'=>'','dokter'=>'','hari'=>'','mulai'=>date('Y-m-d'),'akhir'=>'','dari'=>'','sampai'=>'','catatan'=>''];
if(!$id&&isset($_GET['salin'])){
 $pick=$db->prepare("SELECT dokter,poli FROM praktik WHERE id=? AND jenis='jadwal'");
 $pick->execute([(int)$_GET['salin']]);
 if($picked=$pick->fetch(PDO::FETCH_ASSOC))$v=array_replace($v,$picked);
}
if($id){
 $s=$db->prepare('SELECT * FROM praktik WHERE id=?');$s->execute([$id]);$v=$s->fetch(PDO::FETCH_ASSOC)?:stop('Entri tidak ditemukan.',404);
}
if($_SERVER['REQUEST_METHOD']==='POST'){
 if(!hash_equals($token,$_POST['csrf']??''))stop('Sesi tidak valid.',403);
 if(($_POST['act']??'')==='hapus'&&$id){$db->prepare('DELETE FROM praktik WHERE id=?')->execute([$id]);kembali('Entri dihapus.');}
 if(($_POST['act']??'')==='status'&&$id&&in_array($v['jenis'],['jadwal','poli'])){
 $db->prepare('UPDATE praktik SET buka=? WHERE id=?')->execute([(int)(($_POST['buka']??'0')==='1'),$id]);
 kembali('Status jadwal diperbarui.');
 }
 $args=[];
 foreach(['jenis','poli','dokter','hari','mulai','akhir','dari','sampai','catatan'] as $k){
 $arg=$_POST[$k]??'';
 if($k==='hari')$arg=implode('',array_intersect(array_keys($hari),(array)$arg));
 if(!is_string($arg)||strlen($arg)>1000)stop('Data tidak valid.');
 $args[$k]=trim($arg);
 }
 $j=$args['jenis'];$timed=in_array($j,['jadwal','poli']);
 if(!$timed)$args['hari']=$args['dari']=$args['sampai']='';
 if(in_array($j,['poli','tutup']))$args['dokter']='';
 if($j==='tutup')$args['poli']='Seluruh poli rawat jalan';
 $args['buka']=(int)($timed&&($_POST['buka']??'1')==='1');
 $v=$args;
 $m=$v['mulai'];$e=$v['akhir'];$x=$v['dari'];$y=$v['sampai'];
 $validTime=fn($t)=>preg_match('/^(?:[01]\d|2[0-3]):[0-5]\d$/D',$t);
 if(!isset($jenis[$j])||!$v['poli']||(in_array($j,['jadwal','cuti'])&&!$v['dokter']))$info='Lengkapi nama poli dan dokter.';
 elseif(!tanggalValid($m)||($e!==''&&(!tanggalValid($e)||$e<$m))||(!$v['hari']&&!$e))$info='Periksa tanggal. Isi tanggal akhir jika hari mingguan tidak dipilih.';
 elseif($timed&&!(($x===''&&$y==='')&&$j==='jadwal'&&str_contains(strtolower($v['catatan']),'jam praktik tidak tercantum'))&&(!$validTime($x)||($y!==''&&(!$validTime($y)||$y<=$x))))$info='Jam mulai wajib diisi dan harus lebih awal dari jam selesai.';
 else{
 if($x)$args['catatan']=trim(str_ireplace('Jam praktik tidak tercantum','',$args['catatan']),' .');
 if($y)$args['catatan']=trim(str_ireplace('Jam akhir tidak tercantum','',$args['catatan']),' .');
 $sql=$id?'UPDATE praktik SET jenis=?,poli=?,dokter=?,hari=?,mulai=?,akhir=?,dari=?,sampai=?,catatan=?,buka=? WHERE id=?':'INSERT INTO praktik(jenis,poli,dokter,hari,mulai,akhir,dari,sampai,catatan,buka) VALUES(?,?,?,?,?,?,?,?,?,?)';
 if($id)$args[]=$id;
 try{$db->prepare($sql)->execute(array_values($args));kembali('Jadwal tersimpan dan tampil sesuai tanggal berlaku.');}
 catch(PDOException $e){if($e->getCode()!='23000')throw $e;$info='Jadwal yang sama sudah ada.';}
 }
}
$all=$db->query('SELECT * FROM praktik ORDER BY poli,dokter,mulai DESC')->fetchAll(PDO::FETCH_ASSOC);
?>
<!doctype html><html lang="id"><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Input Jadwal Dokter • RSUD Ajibarang</title><link rel="stylesheet" href="style.css?v=43">
<body class="admin"><header><div class="wrap bar"><a class="brand" href="admin.php"><img src="logo.webp" alt="">Menu Admin</a><a href="./#jadwal">Lihat jadwal publik</a></div></header>
<main class="wrap"><h1><?=$id?'Edit Jadwal Dokter':'Tambah Dokter dan Jadwal'?></h1>
<?php if($info):?><p role="status" class="notice"><?=h($info)?></p><?php endif?>
<form class="box" method="post" id="jadwalForm"><input type="hidden" name="csrf" value="<?=$token?>">
<label>Jenis informasi<select name="jenis"><?php foreach($jenis as $key=>$title):?><option value="<?=$key?>" <?=$v['jenis']===$key?'selected':''?>><?=$title?></option><?php endforeach?></select></label>
<div class="grid">
<?php foreach(['dokter'=>'Nama dokter dan gelar','poli'=>'Nama poli','mulai'=>'Berlaku mulai','akhir'=>'Berlaku sampai','dari'=>'Jam mulai (WIB)','sampai'=>'Jam selesai (opsional)'] as $k=>$label):?>
<label><?=$label?><input name="<?=$k?>" type="<?=match($k){'mulai','akhir'=>'date','dari','sampai'=>'time',default=>'text'}?>" value="<?=h($v[$k])?>" <?=in_array($k,['dokter','poli'])?'list="list'.$k.'"':''?> <?=$k==='mulai'?'required':''?>></label>
<?php endforeach?>
</div>
<?php foreach(['dokter','poli'] as $k):?><datalist id="list<?=$k?>"><?php foreach(array_unique(array_column($all,$k)) as $n):if($n):?><option value="<?=h($n)?>"></option><?php endif;endforeach?></datalist><?php endforeach?>
<label>Status jadwal<select name="buka"><option value="1" <?=$v['buka']?'selected':''?>>Buka</option><option value="0" <?=!$v['buka']?'selected':''?>>Tutup</option></select></label>
<fieldset id="week"><legend>Hari praktik berulang</legend><?php foreach($hari as $num=>$name):?><label><input type="checkbox" name="hari[]" value="<?=$num?>" <?=str_contains($v['hari'],(string)$num)?'checked':''?>><?=$name?></label><?php endforeach?></fieldset>
<p id="hint">Pilih hari untuk mengulang jadwal mingguan. Tanpa pilihan hari, jadwal berlaku setiap hari dalam rentang tanggal. Untuk satu kali praktik, samakan tanggal awal dan akhir. Kosongkan jam akhir bila praktik berlangsung sampai selesai.</p>
<label>Keterangan publik (opsional)<textarea name="catatan" maxlength="300"><?=h($v['catatan'])?></textarea></label>
<button>Simpan &amp; Tampilkan</button> <a href="jadwal.php">Batal</a>
</form>
<h2 id="daftar">Daftar jadwal</h2><div class="actions"><a class="outline" href="jadwal.php#jadwalForm">Tambah Dokter</a><a class="outline" href="foto-dokter.php">Unggah Foto Dokter</a><a class="outline" href="impor.php">Unggah CSV / Excel</a></div><label>Cari nama dokter, poli atau hari<input id="filter" type="search" placeholder="Ketik untuk menyaring jadwal"></label><p>Perubahan status berlaku untuk semua hari pada entri tersebut hingga diubah kembali. Untuk satu hari saja, gunakan cuti atau penutupan sesuai tanggal. Status Tutup pada jam poli berlaku untuk seluruh dokter di poli itu pada tanggal terkait.</p>
<?php $foto=daftarFoto();foreach($all as $r):?>
<section class="box entry"><?php if($r['dokter']):?><a class="miniFoto" href="foto-dokter.php?nama=<?=rawurlencode($r['dokter'])?>"><?=potret($r['dokter'],$foto)?><?=isset($foto[$r['dokter']])?'Ganti foto':'Unggah foto'?></a><?php endif?><strong><?=h($jenis[$r['jenis']].' · '.$r['poli'].' '.$r['dokter'])?></strong>
<p><?=h(($r['hari']?implode(', ',array_intersect_key($hari,array_flip(str_split($r['hari'])))).' · ':'').jam($r))?></p>
<p><?=tgl($r['mulai'])?> – <?=$r['akhir']?tgl($r['akhir']):'seterusnya'?> <?=h($r['catatan'])?></p>
<?php if(in_array($r['jenis'],['poli','jadwal'])):?><form method="post" action="?id=<?=$r['id']?>"><input type="hidden" name="csrf" value="<?=$token?>"><input type="hidden" name="act" value="status"><input type="hidden" name="buka" value="<?=$r['buka']?0:1?>"><b class="pill <?=$r['buka']?'':'closed'?>"><?=$r['buka']?'Buka':'Tutup'?></b> <button><?=$r['buka']?'Ubah ke Tutup':'Ubah ke Buka'?></button></form><?php endif?>
<form class="del" action="?id=<?=$r['id']?>" method="post"><input type="hidden" name="csrf" value="<?=$token?>"><input type="hidden" name="act" value="hapus"><a href="?id=<?=$r['id']?>">Edit</a> <?php if($r['jenis']==='jadwal'):?> · <a href="?salin=<?=$r['id']?>#jadwalForm">Tambah jadwal dokter ini</a><?php endif?> <button>Hapus</button></form></section>
<?php endforeach?></main><script src="jadwal.js"></script></body></html>
