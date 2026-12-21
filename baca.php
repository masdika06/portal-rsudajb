<?php
if(!isset($db))exit;
function lembar($file){
 if(!class_exists('ZipArchive')||!class_exists('DOMDocument'))throw new DomainException('Aktifkan ekstensi ZIP dan DOM PHP atau gunakan CSV.');
 $z=new ZipArchive();
 if($z->open($file,ZipArchive::RDONLY)!==true)throw new DomainException('Berkas XLSX tidak dapat dibuka.');
 try{
 $xml=function($path)use($z){
 $st=$z->statName($path);
 if(!$st||$st['size']>4000000)throw new DomainException('Lembar kerja tidak tersedia atau terlalu besar.');
 $bytes=$z->getFromName($path,4000001);
 $d=new DOMDocument();
 if(!$bytes||str_contains($bytes,"\0")||stripos($bytes,'<!DOCTYPE')!==false||!@$d->loadXML($bytes,LIBXML_NONET|(defined('LIBXML_NO_XXE')?LIBXML_NO_XXE:0))||$d->doctype)throw new DomainException('XML Excel tidak valid.');
 return $d;
 };
 $strings=[];
 if($z->locateName('xl/sharedStrings.xml')!==false){
 foreach($xml('xl/sharedStrings.xml')->getElementsByTagNameNS('*','si') as $si)$strings[]=$si->textContent;
 }
 $sheet=$xml('xl/worksheets/sheet1.xml');
 $out=[];
 foreach($sheet->getElementsByTagNameNS('*','row') as $row){
 $n=(int)$row->getAttribute('r');
 if($n>2100)throw new DomainException('Maksimal 2.000 baris jadwal.');
 $data=[];
 foreach($row->getElementsByTagNameNS('*','c') as $cell){
 if(!preg_match('/^([A-Z])\d+$/',$cell->getAttribute('r'),$m))continue;
 $col=ord($m[1])-65;
 $t=$cell->getAttribute('t');
 if($cell->getElementsByTagNameNS('*','f')->length)throw new DomainException("Baris $n berisi rumus. Tempel sebagai nilai terlebih dahulu.");
 $val=$cell->getElementsByTagNameNS('*','v')->item(0)?->textContent??'';
 if($t==='s')$val=$strings[(int)$val]??'';
 if($t==='inlineStr')$val=$cell->getElementsByTagNameNS('*','is')->item(0)?->textContent??'';
 $data[$col]=$val;
 }
 $out[$n]=$data;
 }
 return $out;
 }finally{$z->close();}
}
function csvRows($file){
 $f=fopen($file,'rb');$line=fgets($f)?:'';rewind($f);
 $sep=substr_count($line,';')>substr_count($line,',')?';':',';
 if(fread($f,3)!=="\xef\xbb\xbf")rewind($f);
 $rows=[];$n=0;
 while(($r=fgetcsv($f,0,$sep,'"',''))!==false){
 if(++$n>2100)throw new DomainException('Maksimal 2.000 baris jadwal.');
 $rows[$n]=$r;
 }
 fclose($f);return $rows;
}
function waktuFile($s,$n,$excel){
 if($s===''||strtolower($s)==='selesai')return '';
 if($excel&&is_numeric($s)&&(float)$s>=0&&(float)$s<1){
 $minutes=(int)round(1440*(float)$s);
 if($minutes<1440)return sprintf('%02d:%02d',intdiv($minutes,60),$minutes%60);
 }
 if(!preg_match('/^([01]?\d|2[0-3])[:.]([0-5]\d)(?::00)?$/D',$s,$m))throw new DomainException("Format jam pada baris $n tidak valid. Gunakan HH:MM.");
 return sprintf('%02d:%s',$m[1],$m[2]);
}
function bacaJadwal($file,$excel=false){
 global $hari;
 $raw=$excel?lembar($file):csvRows($file);
 $result=[];$map=[];$keys=['layanan','namadangelar','hari','jammulai','jamakhir','keterangan'];
 foreach($raw as $n=>$r){
 if(!$map){
 $keysFound=array_flip(array_map(fn($v)=>namaKey((string)$v),$r));
 if(!array_diff(array_slice($keys,0,5),array_keys($keysFound)))$map=$keysFound;
 continue;
 }
 $values=[];
 foreach($keys as $k){
 $v=trim((string)($r[$map[$k]??-1]??''));
 if(!preg_match('//u',$v)||strlen($v)>800)throw new DomainException("Periksa teks baris $n. Gunakan UTF-8.");
 $values[]=$v;
 }
 if(!implode('',$values))continue;
 [$p,$d,$w,$x,$y,$note]=$values;
 $day=array_search(namaKey($w),array_map('strtolower',$hari),true);
 if(!$p||!$d||!$day||strtolower($x)==='selesai')throw new DomainException("Periksa layanan, nama, hari dan jam pada baris $n.");
 $from=waktuFile($x,$n,$excel);$to=waktuFile($y,$n,$excel);
 if(($to&&$from>=$to)||(!$from&&$y!==''))throw new DomainException("Urutan jam baris $n tidak sesuai.");
 if(!$from&&!str_contains(strtolower($note),'jam praktik tidak tercantum'))$note=trim('Jam praktik tidak tercantum. '.$note);
 if($from&&$y===''&&!str_contains(strtolower($note),'jam akhir tidak tercantum'))$note=trim('Jam akhir tidak tercantum. '.$note);
 $result[]=[$p,$d,(string)$day,$from,$to,$note];
 if(count($result)>2000)throw new DomainException('Maksimal 2.000 baris.');
 }
 if(!$result)throw new DomainException('Jadwal kosong atau header tidak sesuai contoh.');
 return $result;
}
function poliKey($s){return preg_replace('/^(klinik|poliklinik|poli)/','',namaKey($s));}
function rencana($rows,$mulai){
 global $db;
 $found=[];$new=[];$skip=0;$diff=[];
 $s=$db->prepare("SELECT * FROM praktik WHERE jenis='jadwal' AND (akhir='' OR akhir>=?)");$s->execute([$mulai]);
 foreach($s as $r){
 foreach(str_split($r['hari']?:'1234567') as $day)
 $found[poliKey($r['poli']).'|'.namaKey($r['dokter']).'|'.$day]=[$r['dari'],$r['sampai'],$r['catatan']];
 }
 foreach($rows as $row){
 [$p,$d,$w,$x,$y,$c]=$row;$key=poliKey($p).'|'.namaKey($d).'|'.$w;
 if(isset($found[$key])){
 if($found[$key]!==[$x,$y,$c])$diff[]=$row;else $skip++;
 continue;
 }
 $found[$key]=[$x,$y,$c];$new[]=$row;
 }
 return [$new,$skip,$diff];
}
function tambahkan($new,$mulai){
 global $db;
 $s=$db->prepare("INSERT INTO praktik(jenis,poli,dokter,hari,mulai,akhir,dari,sampai,catatan,buka) VALUES('jadwal',?,?,?,?,'',?,?,?,1)");
 foreach($new as [$p,$d,$w,$x,$y,$c])$s->execute([$p,$d,$w,$mulai,$x,$y,$c]);
}
