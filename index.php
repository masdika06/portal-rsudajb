<?php
require __DIR__.'/core.php';
function icon($i){
$paths=[
'lock'=>'M6 10h12v11H6z M8 10V7a4 4 0 0 1 8 0v3 M12 15v2',
'search'=>'M17 10a7 7 0 1 1-14 0 7 7 0 1 1 14 0 M15 15l6 6',
'poli'=>'M5 21V5a2 2 0 0 1 2-2h10a2 2 0 0 1 2 2v16M3 21h18M10 21v-5h4v5M12 6v6M9 9h6',
'jadwal'=>'M3 5h18v16H3zM3 10h18M7 3v4M17 3v4M8 15l3 3 5-5',
'cuti'=>'M15 7a4 4 0 1 1-8 0 4 4 0 1 1 8 0 M3 20v-2a6 6 0 0 1 6-6h3M22 17a5 5 0 1 1-10 0 5 5 0 1 1 10 0M17 14v3l2 1',
'info'=>'M3 10v5h5l12 5V4L8 10z M8 10v5l2 6H6l-2-6',
'pin'=>'M20 10q0 5-8 12Q4 15 4 10a8 8 0 1 1 16 0 M15 10a3 3 0 1 1-6 0 3 3 0 1 1 6 0',
'empty'=>'M4 5h16v16H4zM4 10h16M8 3v4M16 3v4M9 15h6'
];
return '<svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="'.$paths[$i].'"/></svg>';
}
$items=galeri();
?>
<!doctype html><html lang="id"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Informasi Layanan | RSUD Ajibarang</title><link rel="icon" href="logo.webp"><link rel="stylesheet" href="style.css?v=43"></head>
<body><header><div class="wrap bar">
<a href="./" class="brand"><img src="logo.webp" alt="Lambang Banyumas"><span>RSUD Ajibarang<small>Kabupaten Banyumas</small></span></a>
<nav><a href="./">Beranda</a><a href="#layanan">Poster</a><a href="#jadwal">Jadwal Dokter</a><a href="#lokasi">Lokasi</a></nav>
<a class="outline" href="admin.php"><?=icon('lock')?>Admin</a></div></header>
<section class="hero"><div class="wrap">
<div class="over"><i></i> RSUD AJIBARANG</div>
<h1>Informasi Pelayanan</h1>
<p>Jadwal dokter, layanan poliklinik, dan pengumuman rumah sakit.</p>
<a class="jump" href="#jadwal">Lihat Jadwal Dokter</a><div class="dots"><button aria-label="Foto gedung utama" aria-pressed="true"></button><button aria-label="Foto pintu masuk" aria-pressed="false"></button></div>
</div></section>
<main class="wrap" id="layanan">
<div class="heading"><h2>Papan informasi</h2><p>Pilih poster untuk memperbesar gambar.</p></div>
<?php if(!$items):?><div class="box">Belum ada poster yang ditampilkan.</div><?php endif?>
<div class="gallery">
<?php foreach($items as $i=>$r):?>
<a class="card" href="poster.php?gambar=<?=$r['id']?>" target="_blank" rel="noopener">
<div class="caption"><h3><?=h($r['judul'])?></h3><span><?=icon('search')?> Perbesar</span></div>
<img src="poster.php?gambar=<?=$r['id']?>" alt="<?=h($r['judul'])?>" loading="<?=$i<2?'eager':'lazy'?>">
</a>
<?php endforeach?></div>
<?php include __DIR__.'/daftar.php';?>
</main>
<footer id="lokasi"><div class="wrap"><div><strong>RSUD Ajibarang</strong><p>Jl. Raya Pancasan, Ajibarang, Kabupaten Banyumas, Jawa Tengah</p></div><a class="outline" href="https://www.google.com/maps/search/?api=1&amp;query=RSUD+Ajibarang+Banyumas"><?=icon('pin')?>Buka Google Maps</a></div></footer>
<script src="foto.js"></script></body></html>
