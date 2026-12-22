<?php
if(!isset($db))exit;
$date=tanggalValid($_GET['tanggal']??'')?$_GET['tanggal']:date('Y-m-d');
$q=trim((string)($_GET['q']??''));
$s=$db->prepare("SELECT * FROM praktik WHERE mulai<=? AND (akhir='' OR akhir>=?) AND (hari='' OR instr(hari,?)>0) ORDER BY poli,dari,dokter");
$s->execute([$date,$date,date('N',strtotime($date))]);
$rows=$s->fetchAll(PDO::FETCH_ASSOC);
$off=[];$closed=[];$holiday=[];$shown=[];
foreach($rows as $r){
 if($r['jenis']==='tutup')$holiday[]=$r;
 if($r['jenis']==='cuti')$off[namaKey($r['dokter'])]=$r;
 if($r['jenis']==='poli'&&!$r['buka'])$closed[poliKey($r['poli'])]=true;
}
foreach($rows as $r){
 if($r['jenis']==='tutup'||($q!==''&&stripos($r['poli'].' '.$r['dokter'],$q)===false))continue;
 $d=namaKey($r['dokter']);
 if($r['jenis']==='cuti')continue;
 $r['status']=($holiday||isset($closed[poliKey($r['poli'])])||!$r['buka'])?'Tutup':(isset($off[$d])?'Cuti':'Buka');
 if(isset($off[$d])){$r['catatan']=trim($r['catatan'].' '.$off[$d]['catatan']);$seen[$d]=true;}
 $shown[]=$r;
}
foreach($off as $d=>$r)if(!isset($seen[$d])&&($q===''||stripos($r['poli'].' '.$r['dokter'],$q)!==false))$shown[]=$r+['status'=>'Cuti'];
?>
<section id="jadwal"><h2>Jadwal dokter &amp; poliklinik</h2>
<p><?=$hari[date('N',strtotime($date))]?>, <?=tgl($date)?> · WIB</p>
<form class="filters" action="#jadwal"><input name="q" aria-label="Cari dokter atau poli" placeholder="Cari dokter atau poli" value="<?=h($q)?>"><input name="tanggal" aria-label="Tanggal kunjungan" type="date" value="<?=$date?>" required><button>Tampilkan</button><a href="./#jadwal">Hari ini</a></form>
<?php foreach($holiday as $note):?><div class="box"><b class="pill closed">Pelayanan Tutup</b> Seluruh poli rawat jalan <p><?=h($note['catatan'])?></p></div><?php endforeach?>
<?php if(!$shown&&!$holiday):?><div class="box"><?=$q!==''?'Tidak ada hasil untuk pencarian ini.':'Belum ada jadwal yang diinput untuk tanggal ini. Silakan periksa poster atau hubungi rumah sakit.'?></div><?php endif?>
<?php $foto=daftarFoto();foreach($shown as $r):?><article class="box"><div class="profil"><?=potret($r['dokter'],$foto)?><div><h3><?=h($r['dokter']?:$r['poli'])?></h3><p><?=h(($r['dokter']?$r['poli'].' · ':'').jam($r))?></p>
<?php if($r['catatan']):?><p><?=h($r['catatan'])?></p><?php endif?></div></div><b class="pill <?=$r['status']==='Buka'?'':'closed'?>"><?=match($r['status']){'Buka'=>'Pelayanan BUKA','Tutup'=>'Pelayanan Tutup','Cuti'=>'Cuti'}?></b></article><?php endforeach?>
<p>Status “Pelayanan BUKA” mengikuti jadwal pada tanggal pilihan. Periksa jam praktik sebelum datang.</p></section>
