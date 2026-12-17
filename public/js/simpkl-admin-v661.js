(()=>{
  const clock=document.querySelector('[data-sa661-clock]');
  if(clock){const format=new Intl.DateTimeFormat('en-GB',{timeZone:'Asia/Jakarta',hour:'2-digit',minute:'2-digit',second:'2-digit',hourCycle:'h23'});const tick=()=>{clock.textContent=format.format(new Date());};tick();window.setInterval(tick,1000);}
  const menu=document.getElementById('sa661-menu');
  if(menu){document.querySelectorAll('[data-sa661-open-menu]').forEach(link=>link.addEventListener('click',event=>{event.preventDefault();menu.open=true;menu.scrollIntoView({block:'start'});menu.querySelector('summary')?.focus({preventScroll:true});}));document.addEventListener('keydown',event=>{if(event.key==='Escape'&&menu.open){menu.open=false;menu.querySelector('summary')?.focus();}});document.addEventListener('click',event=>{if(menu.open&&!menu.contains(event.target)&&!event.target.closest('[data-sa661-open-menu]'))menu.open=false;});}
  const nav=document.querySelector('[data-s18-endpoint]');
  if(nav){const sync=()=>{document.querySelectorAll('[data-sa661-count]').forEach(node=>{const original=nav.querySelector('[data-s18-count="'+node.dataset.sa661Count+'"]');if(!original)return;node.hidden=original.hidden;node.textContent=original.textContent;node.title=original.title;});};sync();new MutationObserver(sync).observe(nav,{subtree:true,childList:true,characterData:true,attributes:true,attributeFilter:['hidden','title']});}
})();
