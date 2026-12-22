<?php
require __DIR__.'/core.php';
$s=$db->prepare("SELECT mime,foto FROM foto_dokter WHERE id=? AND EXISTS(SELECT 1 FROM praktik WHERE dokter=nama AND jenis IN ('jadwal','cuti'))");
$s->execute([(int)($_GET['id']??0)]);
$r=$s->fetch()?:stop('Foto tidak tersedia.',404);
header('Content-Type: '.$r['mime']);
header('Content-Length: '.strlen($r['foto']));
echo $r['foto'];
