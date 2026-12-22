<?php
require __DIR__.'/core.php';
$private=isset($_GET['lihat']);
if($private){
 require __DIR__.'/sesi.php';
 if(!$admin)stop('Akses terbatas.',403);
}
$s=$db->prepare('SELECT mime,gambar FROM poster WHERE id=?'.($private?'':' AND aktif=1'));
$s->execute([(int)($_GET[$private?'lihat':'gambar']??0)]);
$r=$s->fetch()?:stop('Gambar tidak tersedia.',404);
header('Content-Type: '.$r['mime']);echo $r['gambar'];
