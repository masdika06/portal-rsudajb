const cari=document.querySelector('#cari'),cards=[...document.querySelectorAll('.katalog a')]
cari.oninput=()=>{
 cards.forEach(a=>a.hidden=!a.textContent.toLowerCase().includes(cari.value.trim().toLowerCase()))
 document.querySelector('#nihil').hidden=cards.some(a=>!a.hidden)
}
const form=document.querySelector('#unggah'),hapus=document.querySelector('#hapus')
if(hapus)hapus.onsubmit=()=>confirm('Hapus foto dari seluruh jadwal dokter ini?')
if(form){
 const field=form.elements.foto,img=document.querySelector('#baru'),old=document.querySelector('#potretLama'),msg=document.querySelector('#hasil'),save=document.querySelector('#simpan')
 let result,url
 form.addEventListener('formdata',e=>{if(result)e.formData.set('foto',result,'dokter.jpg')})
 field.onchange=async()=>{
  const file=field.files[0]
  result=null;img.hidden=true;old.hidden=false;save.disabled=true
  if(!file)return
  if(file.size>5242880){msg.textContent='Berkas melebihi 5 MB.';return}
  field.disabled=true
  try{
   const image=new Image()
   const src=URL.createObjectURL(file)
   try{image.src=src;await image.decode()}finally{URL.revokeObjectURL(src)}
   const w=image.naturalWidth,h=image.naturalHeight
   if(w*h>20000000)throw Error()
   const c=document.createElement('canvas'),k=Math.min(1,720/Math.max(w,h))
   c.width=Math.max(1,Math.round(w*k));c.height=Math.max(1,Math.round(h*k))
   const ctx=c.getContext('2d');ctx.fillStyle='white';ctx.fillRect(0,0,c.width,c.height);ctx.drawImage(image,0,0,c.width,c.height)
   result=await new Promise(resolve=>c.toBlob(resolve,'image/jpeg',0.9))
   if(!result)throw Error()
   if(url)URL.revokeObjectURL(url)
   url=URL.createObjectURL(result);img.src=url;img.hidden=false;old.hidden=true
   msg.textContent='Periksa nama dan pratinjau sebelum menyimpan.';save.disabled=false
  }catch{msg.textContent='Foto tidak dapat dibaca. Gunakan JPG, PNG atau WebP hingga 20 megapiksel.'}
  finally{field.disabled=false}
 }
}
