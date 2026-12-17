(function(){
  document.querySelectorAll('[data-password-toggle]').forEach(function(btn){
    btn.addEventListener('click',function(){
      var el=document.getElementById(btn.dataset.passwordToggle);
      if(el){el.type=el.type==='password'?'text':'password';btn.setAttribute('aria-label',el.type==='text'?'Sembunyikan sandi':'Tampilkan sandi');}
    });
  });
  document.querySelectorAll('[data-confirm]').forEach(function(form){
    form.addEventListener('submit',function(e){if(!window.confirm(form.dataset.confirm)){e.preventDefault();}});
  });
  document.querySelectorAll('[data-copy],[data-copy-target]').forEach(function(btn){
    btn.addEventListener('click',function(){
      var text=btn.dataset.copy||document.getElementById(btn.dataset.copyTarget)?.value||'';
      if(navigator.clipboard && text){navigator.clipboard.writeText(text).then(function(){btn.textContent='Tersalin ✓';}).catch(function(){window.prompt('Salin kode ini:',text);});}
      else if(text){window.prompt('Salin kode ini:',text);}
    });
  });
  var menu=document.querySelector('[data-toggle-menu]');
  if(menu){menu.addEventListener('click',function(){document.getElementById('sidebar')?.classList.toggle('open');});}
})();
