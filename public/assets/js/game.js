(()=>{
  const $=s=>document.querySelector(s),mid=Number($('main').dataset.mid);
  const headers={'Content-Type':'application/json','X-CSRF-Token':$('meta[name=csrf]').content};
  async function api(url,body){
    const r=await fetch(url,{headers,method:body?'POST':'GET',body:body?JSON.stringify(body):undefined});
    const data=await r.json();if(!data.ok)throw Error(data.error||'ارتباط با بازی برقرار نشد.');
    return data;
  }
  const fa=v=>String(v).replace(/\d/g,d=>'۰۱۲۳۴۵۶۷۸۹'[d]);
  function text(tag,cls,value){
    const el=document.createElement(tag);el.className=cls;el.textContent=value??'';return el;
  }
  const time=$('.chronos').dataset,base=Date.now();
  function clock(n){
    n=Math.max(0,n);
    return fa([Math.floor(n/3600),Math.floor(n/60)%60,n%60].map(x=>String(x).padStart(2,'0')).join(':'));
  }
  function tick(){
    const passed=Math.floor((Date.now()-base)/1000);
    $('#elapsed').textContent=clock(+time.elapsed+(+time.stop?0:Math.min(passed,Math.max(0,+time.remaining))));
    $('#remaining').textContent=clock(+time.remaining-passed);
  }
  tick();setInterval(tick,1000);
  $('#leave').onclick=async()=>{
    await api('/api/logout.php',{});location.href='/login.php';
  };
  if($('#scene-next')){
    $('#scene-break').onclick=$('#leave').onclick;
    const next=$('#scene-next'),progress=$('.scene-progress'),status=$('.scene-actions [role=alert]');
    next.onclick=async()=>{
      if(next.disabled)return;
      next.disabled=true;status.textContent='';
      try{
        const {step,caption,total}=await api('/api/story.php',{mid,action:'story',step:Number(progress.dataset.step)});
        if(caption==null){location.replace('/game.php');return}
        progress.dataset.step=step;
        $('.scene-subtitle').textContent=caption;
        progress.querySelectorAll('.scene-progress-dot').forEach((el,i)=>{
          el.classList.toggle('passed',i<step);el.classList.toggle('current',i===step);
        });
        $('.scene-count').textContent=`${fa(step+1)} از ${fa(total)}`;
        next.textContent=(step+1===total?'ورود به مأموریت':'ادامهٔ روایت')+' ←';
        window.scrollTo({top:0,behavior:'instant'});
      }catch(err){status.textContent=err.message}
      next.disabled=false;
    };return;
  }
  if($('#dawn')){
    $('#dawn').disabled=true;
    setTimeout(()=>{$('#midnight').textContent='۰۰:۰۰:۰۰';$('#dawn').disabled=false},1000);
    $('#dawn').onclick=async()=>{
      $('#dawn').disabled=true;
      try{await api('/api/story.php',{action:'dawn'})}
      catch(e){$('#ending').textContent=e.message;$('#dawn').disabled=false;return}
      $('.sunrise').classList.add('light');$('#dawn').hidden=true;
      ['۰۱:۰۰','۰۲:۰۰','۰۳:۰۰','۰۴:۰۰','۰۵:۰۰','۰۶:۰۰'].forEach((t,i)=>setTimeout(()=>$('#midnight').textContent=t,i*320));
      setTimeout(()=>{
        $('#midnight').textContent='سپیده‌دم · اول دی';$('#ending').textContent='ساعت‌های باقی‌ماندهٔ شب گذشتند. صبح از پشت پنجرهٔ سالن رسید.';
        $('#letter').hidden=false;
      },2000);
    };return;
  }
  const root=$('#game-root');
  if(!root)return;
  $('#extra-solution')?.addEventListener('click',()=>{
    fetch('/api/extra.php',{method:'POST',headers,keepalive:true}).catch(()=>{});
  });
  async function load(data){
    if(!data)data=await api('/api/get-mission.php?id='+mid);
    const c=data.challenges[0],p=c.payload,cid=Number(c.id);
    const card=text('article','card challenge-card','');
    root.className='';root.replaceChildren(card);
    if(p.parts>1)card.append(text('small','muted',`بخش ${fa(p.part)} از ${fa(p.parts)}`));
    const head=text('div','challenge-head','');head.append(text('h2','',c.challenge_title),text('span','points',`⭐ ${fa(c.points)} امتیاز`));
    card.append(head,text('p','question-intro',c.prompt));
    const form=text('form','',''),label=text('label','answer-label','پاسخ'),field=text('input','field answer-field','');
    field.name='answer';field.id=label.htmlFor='lock-answer';field.autocomplete='off';field.required=true;field.maxLength=500;
    const submit=text('button','','بررسی پاسخ'),result=text('div','result','');result.setAttribute('role','status');
    form.append(label,field,submit,result);card.append(form);
    renderTrail(p,card,form,submit,text,api,load);
    if(p.locked)return;
    const hint=text('button','btn secondary',''),note=text('div','hint-text','');
    const showHint=()=>hint.textContent=data.hint_used?'نمایش راهنمای قبلی · رایگان':`راهنمای این معما · کسر ${fa(data.hint_cost)} امتیاز`;
    showHint();note.hidden=true;
    const area=text('div','hint-box','');area.append(hint,note);root.append(area);
    hint.onclick=async()=>{
      if(!data.hint_used&&!confirm(`تنها راهنمای این مرحله را با ${fa(data.hint_cost)} امتیاز می‌گیری؟`))return;
      hint.disabled=true;note.hidden=false;
      try{
        const r=await api('/api/use-hint.php',{mission_id:mid,challenge_id:cid,cost:data.hint_cost});
        $('#score').textContent=fa(r.score);data.hint_used=true;showHint();note.textContent=r.hint;
      }catch(e){note.textContent=e.message}finally{hint.disabled=false}
    };
    form.onsubmit=async e=>{
      e.preventDefault();if(submit.disabled)return;
      submit.disabled=true;result.textContent='در حال بررسی…';
      try{
        const r=await api('/api/submit-answer.php',{challenge_id:cid,answer:field.value,moves:form.moves,next_part:p.part<p.parts});
        $('#score').textContent=fa(r.score);
        if(!r.correct)throw Error('پاسخ هنوز درست نیست. دوباره امتحان کن.');
        result.className='result success';result.textContent=`${fa(r.points)} امتیاز گرفتی!`;
        hint.disabled=true;card.inert=true;
        if(p.part<p.parts){
          try{await load(r.next);root.prepend(result);root.scrollIntoView({block:'start',behavior:'instant'})}
          catch{location.replace('/game.php')}
        }else location.replace('/game.php');
      }catch(err){result.className='result error';result.textContent=err.message;submit.disabled=false}
    };
  }
  load(JSON.parse($('#initial-mission')?.textContent||'null')).catch(err=>root.replaceChildren(text('div','notice error',err.message)));
})();
