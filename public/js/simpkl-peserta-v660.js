(()=>{
  const clock=document.querySelector('[data-sp66-clock]');
  if(!clock)return;
  const formatter=new Intl.DateTimeFormat('en-GB',{timeZone:'Asia/Jakarta',hour:'2-digit',minute:'2-digit',second:'2-digit',hourCycle:'h23'});
  const tick=()=>{clock.textContent=formatter.format(new Date());};
  tick();
  window.setInterval(tick,1000);
})();
