const f=document.querySelector('#jadwalForm').elements,hint=document.querySelector('#hint'),orig=hint.textContent
function update(){
 const j=f.jenis.value, timed=['poli','jadwal'].includes(j)
 for(const k of ['poli','dokter','dari','sampai']){
 const hide=k==='poli'?j==='tutup':k==='dokter'?['tutup','poli'].includes(j):!timed
 f[k].disabled=f[k].parentElement.hidden=hide
 f[k].required=!hide&&k!=='sampai'&&!(k==='dari'&&f.catatan.value.toLowerCase().includes('jam praktik tidak tercantum'))
 }
 f.buka.parentElement.hidden=f.buka.disabled=!timed
 f.akhir.required=!timed||!document.querySelector('#week :checked')
 document.querySelector('#week').hidden=!timed
 hint.textContent=timed?orig:j==='cuti'?'Pilih nama dokter yang sama dengan jadwal. Cuti berlaku sepanjang hari di semua poli pada rentang tanggal ini.':'Semua jadwal rawat jalan ditandai Tutup selama periode ini. Poster tetap tampil.'
}
document.querySelector('#jadwalForm').onchange=update
update()
document.querySelectorAll('.del').forEach(f=>f.onsubmit=()=>confirm('Hapus entri jadwal ini?'))
const filter=document.querySelector('#filter')
filter.oninput=()=>document.querySelectorAll('.entry').forEach(el=>el.hidden=!el.textContent.toLowerCase().includes(filter.value.trim().toLowerCase()))
f.dari.required=f.dari.required&&!f.catatan.value.toLowerCase().includes('jam praktik tidak tercantum')
