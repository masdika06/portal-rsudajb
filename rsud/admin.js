const file=document.querySelector('[type=file]'),preview=document.querySelector('#preview')
if(file)file.onchange=()=>{
 URL.revokeObjectURL(preview.src)
 preview.hidden=!file.files.length
 if(!preview.hidden)preview.src=URL.createObjectURL(file.files[0])
}
document.querySelectorAll('.del').forEach(f=>f.onsubmit=()=>confirm('Hapus poster ini secara permanen?'))
