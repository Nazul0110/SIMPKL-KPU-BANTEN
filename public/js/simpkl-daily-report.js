document.addEventListener('DOMContentLoaded',()=>{
 const form=document.querySelector('[data-dr-form]'),dialog=document.querySelector('[data-dr-dialog]');
 if(!form||!dialog)return;
 const text=form.querySelector('[name="laporan_kegiatan"]');
 const count=form.querySelector('[data-dr-count]');
 const updateCount=()=>{if(count&&text)count.textContent=`${text.value.length} / 3000`;};
 if(text){text.addEventListener('input',updateCount);updateCount();}
 let confirmed=false;
 const final=form.querySelector('[data-dr-final]');
 form.addEventListener('submit',e=>{
  if(e.submitter!==final||confirmed)return;
  e.preventDefault();
  if(text.value.trim().length<5){text.setCustomValidity('Isi kegiatan minimal 5 karakter.');text.reportValidity();text.setCustomValidity('');return;}
  if(typeof dialog.showModal==='function')dialog.showModal();
  else if(window.confirm('Laporan final tidak dapat diubah. Lanjutkan?')){confirmed=true;form.requestSubmit(final);}
 });
 dialog.querySelector('[data-dr-cancel]').addEventListener('click',()=>dialog.close());
 dialog.querySelector('[data-dr-confirm]').addEventListener('click',()=>{dialog.close();confirmed=true;form.requestSubmit(final);});
});
