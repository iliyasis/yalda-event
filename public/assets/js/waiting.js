(()=>{
  const body=document.body, $=s=>document.querySelector(s);
  const phase=body.dataset.phase;
  const digits=n=>String(n).padStart(2,'0').replace(/\d/g,d=>'۰۱۲۳۴۵۶۷۸۹'[d]);
  const cells=[...document.querySelectorAll('.unit b')];
  const date=new Intl.DateTimeFormat('fa-IR-u-ca-persian',{
    timeZone:'Asia/Tehran',weekday:'long',day:'numeric',month:'long',year:'numeric',
    hour:'2-digit',minute:'2-digit',hourCycle:'h23'
  });
  let start=Number(body.dataset.start),server=Number(body.dataset.now),anchor=performance.now();
  let nextSync=0,busy=false,leaving=false;
  function schedule(){
    if(start)$('#schedule').textContent=date.format(start)+' · به وقت تهران';
  }
  // The participant's system clock never determines when gameplay opens.
  function tick(){
    if(leaving)return;
    const now=performance.now();
    if(start){
      const secs=Math.max(0,Math.ceil((start-server-(now-anchor))/1000));
      const values=[Math.floor(secs/86400),Math.floor(secs/3600)%24,Math.floor(secs/60)%60,secs%60];
      cells.forEach((cell,i)=>{
        const n=digits(values[i]);
        if(cell.textContent===n)return;
        cell.textContent=n;
        if(!body.classList.contains('still'))cell.animate?.([{opacity:.65,transform:'translateY(-2px)'},{opacity:1,transform:'none'}],210);
      });
    }
    if(!busy&&now>=nextSync)sync();
  }
  async function sync(){
    if(busy||leaving)return;
    busy=true;
    const before=performance.now(),abort=new AbortController();
    const timeout=setTimeout(()=>abort.abort(),6000);
    try{
      const r=await fetch('/api/clock.php',{cache:'no-store',signal:abort.signal,credentials:'omit'});
      if(!r.ok)throw Error();
      const data=await r.json();
      if(!Number.isFinite(data.now)||!data.phase)throw Error();
      $('#connection').hidden=true;
      if(data.phase!==phase){
        leaving=true;
        if(data.phase==='active'){
          $('#launch').hidden=false;
          setTimeout(()=>location.replace('/'),body.classList.contains('still')?400:1550);
        }else location.replace('/');
        return;
      }
      anchor=performance.now();
      server=data.now+(anchor-before)/2;
      if(start!==Number(data.start)){start=Number(data.start);schedule()}
      // Recheck at the deadline, otherwise spread refreshes across waiting clients.
      nextSync=anchor+Math.max(300,Math.min(15000+Math.random()*3000,start?start-server:Infinity));
    }catch{
      $('#connection').hidden=false;
      $('#connection').textContent='ارتباط با سرور برقرار نشد. چند ثانیهٔ دیگر دوباره بررسی می‌کنیم.';
      nextSync=performance.now()+4000;
    }finally{clearTimeout(timeout);busy=false}
  }
  const pages=[...document.querySelectorAll('.excerpts p')],dots=[...document.querySelectorAll('.paging button')];
  let index=0,slideTimer;
  function slide(i){
    index=i;
    pages.forEach((page,n)=>{page.hidden=n!==index;dots[n].setAttribute('aria-pressed',String(n===index))});
    clearTimeout(slideTimer);
    if(!body.classList.contains('still'))slideTimer=setTimeout(()=>slide((index+1)%pages.length),8000);
  }
  dots.forEach((el,i)=>el.onclick=()=>slide(i));
  function pause(still){
    body.classList.toggle('still',still);
    const button=$('#motion');
    button.setAttribute('aria-pressed',String(still));
    button.setAttribute('aria-label',button.title=still?'ادامهٔ حرکت و پخش خودکار':'توقف حرکت و پخش خودکار');
    button.firstElementChild.textContent=still?'▶':'Ⅱ';
    slide(index);
  }
  pause(matchMedia('(prefers-reduced-motion: reduce)').matches);
  $('#motion').onclick=()=>pause(!body.classList.contains('still'));
  const items=document.querySelectorAll('.relic');
  function reveal(target){
    items.forEach(item=>item.setAttribute('aria-expanded',String(item===target&&item.getAttribute('aria-expanded')!=='true')));
  }
  document.addEventListener('click',e=>reveal(e.target.closest('.relic')));
  document.addEventListener('keydown',e=>{if(e.key==='Escape')reveal(null)});
  for(let i=0;i<42;i++){
    const flake=document.createElement('i'),size=1+Math.random()*2.5;
    flake.style.cssText=`width:${size}px;height:${size}px;left:${Math.random()*100}%;opacity:${Math.random()*.55+.12};animation-duration:${12+Math.random()*18}s;animation-delay:-${Math.random()*30}s`;
    $('.snow').append(flake);
  }
  schedule();tick();setInterval(tick,250);
  window.addEventListener('online',sync);
  window.addEventListener('pageshow',e=>{if(e.persisted)sync()});
  document.addEventListener('visibilitychange',()=>{if(!document.hidden)sync()});
})();
