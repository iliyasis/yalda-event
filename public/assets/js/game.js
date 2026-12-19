(() => {
  const root = document.getElementById('game-root');
  const csrf = document.querySelector('meta[name="csrf"]')?.content || '';
  const cinematic = document.getElementById('cinematic');
  if (cinematic && document.documentElement.classList.contains('story-pending')) {
    const key=cinematic.dataset.storyKey;
    let captions=[];
    try{captions=JSON.parse(document.getElementById('scene-captions')?.textContent||'[]')}catch(e){}
    if(!Array.isArray(captions)||!captions.length)captions=['زمان از حرکت ایستاده است؛ با دنبال‌کردن این روایت، راه بازگشت سپیده را پیدا کن.'];
    const caption=document.getElementById('scene-caption');
    let progress=document.getElementById('scene-progress');
    let next=document.getElementById('scene-next');
    if(!next){
      const actions=cinematic.querySelector('.scene-actions');
      if(actions){next=document.createElement('button');next.type='button';next.id='scene-next';actions.append(next);}
    }
    let index=0;
    const finish=()=>{
      try{localStorage.setItem(key,'complete')}catch(e){}
      cinematic.hidden=true;
      document.documentElement.classList.remove('story-pending');
    };
    const draw=()=>{
      caption.classList.remove('caption-enter');
      void caption.offsetWidth;
      caption.textContent=captions[index]||'';
      caption.classList.add('caption-enter');
      if(progress){
        progress.replaceChildren();
        captions.forEach((_,i)=>{
          const dot=document.createElement('span');
          dot.className='scene-progress-dot'+(i===index?' current':(i<index?' passed':''));
          progress.append(dot);
        });
      }
      next.innerHTML=index===captions.length-1?'ورود به مأموریت <span aria-hidden="true">←</span>':'ادامهٔ روایت <span aria-hidden="true">←</span>';
    };
    if(caption&&next){
      next.addEventListener('click',()=>{if(index<captions.length-1){index++;draw();}else finish();});
      draw();
    }else if(caption){
      caption.textContent=captions[0];
    }
  }
  const logout = document.getElementById('logout');
  if (logout) logout.addEventListener('click', async () => {
    await fetch('/api/logout.php', {method:'POST', headers:{'X-CSRF-Token':csrf}});
    location.href='/';
  });
  if (!root) return;
  const api = async (url, body) => {
    const response = await fetch(url, {
      method: body ? 'POST' : 'GET',
      headers: {'Content-Type':'application/json','X-CSRF-Token':csrf},
      body: body ? JSON.stringify(body) : undefined
    });
    const result = await response.json();
    if (!result.ok) throw new Error(result.error || 'ارتباط با سامانه برقرار نشد.');
    return result;
  };
  const text = (tag, className, value) => {
    const el = document.createElement(tag);
    if (className) el.className = className;
    el.textContent = value || '';
    return el;
  };
  const showError = (error) => {
    root.replaceChildren(text('div','notice error',error.message));
  };
  api(`/api/get-mission.php?id=${encodeURIComponent(root.dataset.missionId)}`)
    .then(data => {
      root.className='';
      root.replaceChildren();
      if (!data.challenges?.length) {
        root.append(text('div','notice success','همهٔ قفل‌های این مرحله باز شده‌اند؛ مرحلهٔ بعد در راه است.'));
        setTimeout(() => location.reload(), 1200);
        return;
      }
      const challenge = data.challenges[0];
      const card = document.createElement('article');
      card.className='card challenge-card';
      const head=document.createElement('div');head.className='challenge-head';
      head.append(text('h2','',challenge.challenge_title));
      head.append(text('span','points',`⭐ ${new Intl.NumberFormat('fa-IR').format(challenge.points)} امتیاز`));
      card.append(head);
      const payload=challenge.payload||{};
      if(payload.kind==='organizer')nightCase(payload,card,challenge.prompt,text);
      else card.append(text('p','question-intro',payload.intro||challenge.prompt));
      if(payload.display){
        const display=document.createElement(payload.display_mode==='code'?'pre':'div');
        display.className='question-data'+(payload.display_mode==='rtl'?' question-data-rtl':'');
        display.dir=payload.display_mode==='rtl'?'rtl':'ltr';
        display.textContent=payload.display;
        card.append(display);
      }
      const form=document.createElement('form');
      form.dataset.challengeId=challenge.id;
      const options=Array.isArray(challenge.options)?challenge.options:[];
      let input=null;
      if(options.length){
        const choices=document.createElement('fieldset');choices.className='choice-list';
        choices.append(text('legend','answer-label','یکی از گزینه‌ها را انتخاب کن'));
        options.forEach((option,index)=>{
          const key=typeof option==='object'&&option.key?String(option.key):String.fromCharCode(65+index);
          const value=typeof option==='object'?(option.text||option.label||key):option;
          const label=document.createElement('label');label.className='choice-option';
          const radio=document.createElement('input');radio.type='radio';radio.name='answer';radio.value=key;
          const badge=text('span','choice-key',new Intl.NumberFormat('fa-IR').format(index+1));
          const caption=text('span','choice-text',value);
          label.append(radio,badge,caption);choices.append(label);
        });
        form.append(choices);
      }else{
        const label=text('label','answer-label',challenge.answer_type==='numeric'?'پاسخ عددی':'پاسخ را اینجا بنویس');
        input=document.createElement('input');
        input.className='field answer-field';input.name='answer';input.required=true;input.maxLength=500;
        input.autocomplete='off';input.spellcheck=false;input.dir='auto';
        input.placeholder=challenge.answer_type==='numeric'?'مثلاً ۴۲':'پاسخ کوتاه را وارد کن';
        input.id='lock-answer';label.htmlFor=input.id;
        if(challenge.answer_type==='numeric')input.inputMode='numeric';
        if(payload.length)input.placeholder=`کد ${new Intl.NumberFormat('fa-IR').format(payload.length)} رقمی`;
        if(payload.kind==='organizer'){
          const formats=[[],['1234-5678-9012'],['0123456789'],['index-h'],['sum','sum'],['cost-count','sum'],['ABCDEFGHIJKL','ASCII'],['ABC','length-count-ABC','ABC']];
          const descriptions=[[],['سه شناسهٔ صعودی'],['رشتهٔ جوهر با حفظ صفرهای اول'],['شمارهٔ دستور و مقدار نهایی'],['مجموع وزنی','مجموع فاصله‌های وزنی'],['هزینه و تعداد مسیرها','مجموع خانه‌های قرمز'],['ترتیب ۱۲ برچسب','عبارت ۱۲ حرفی'],['رشتهٔ فرمان','طول، تعداد و اولین رشته','رشتهٔ رتبهٔ خواسته‌شده']];
          label.textContent='پاسخ · '+descriptions[payload.stage][payload.part-1];
          input.placeholder=formats[payload.stage][payload.part-1];
          input.dir='ltr';input.autocapitalize='characters';
          if([2,4].includes(payload.stage)||(payload.stage===5&&payload.part===2))input.inputMode='numeric';
        }
        form.append(label,input);
      }
      const actions=document.createElement('div');actions.className='answer-actions';
      const submit=document.createElement('button');submit.type='submit';submit.textContent='بررسی پاسخ';
      actions.append(submit);
      form.append(actions,text('div','result',''));
      form.querySelector('.result').setAttribute('role','status');
      const fa=n=>new Intl.NumberFormat('fa-IR').format(n);
      const updateScore=value=>{document.getElementById('score').textContent=fa(value);};
      form.addEventListener('submit',async event=>{
        event.preventDefault();submit.disabled=true;
        const result=form.querySelector('.result');
        const selected=form.querySelector('input[name="answer"]:checked');
        const answerValue=options.length?(selected?.value||''):input?.value||'';
        if(!answerValue){result.className='result error';result.textContent=options.length?'اول یکی از گزینه‌ها را انتخاب کن.':'پاسخت را وارد کن.';submit.disabled=false;return;}
        try{
          const answer=await api('/api/submit-answer.php',{challenge_id:Number(challenge.id),answer:answerValue});
          updateScore(answer.score);
          result.className='result '+(answer.correct?'success':'error');
          result.textContent=answer.correct
            ? `درست است! ${answer.awarded?`⭐ ${new Intl.NumberFormat('fa-IR').format(answer.points)} امتیاز گرفتی.`:'این معما قبلاً برایت امتیاز گرفته است.'} دارم مسیر بعدی را باز می‌کنم…`
            : answer.penalty?`گزینه درست نبود. ${fa(answer.penalty)} امتیاز کم شد.`:'هنوز نه؛ دوباره سرنخ را بررسی کن.';
          if(answer.correct){
            form.dataset.solved='1';
            hintButton.disabled=true;
            card.classList.add('unlocked');
            setTimeout(()=>location.reload(),1100);
          }
        }catch(error){result.className='result error';result.textContent=error.message;}
        finally{submit.disabled=!!form.dataset.solved;}
      });
      card.append(form,text('p','question-foot',options.length?`هر انتخاب اشتباه ${fa(data.choice_cost)} امتیاز کم می‌کند.`:'صفرهای اول را نگه دار. بین بخش‌های پاسخ خط تیره بگذار. تلاش دوباره جریمه ندارد.'));
      if(['fal','press','photos','diary','lights','mask','radio','dial'].includes(payload.kind)){
        renderTrail(payload,card,form,submit,text,api);
        card.querySelector('.question-foot').textContent='تلاش دوباره آزاد است. فاصله‌ها و بزرگی حروف در پاسخ اثری ندارند.';
      }else {
        puzzleDesk(payload,card,form,submit,text);
        if(payload.kind==='organizer'&&payload.stage!==1)card.querySelector('.question-foot').textContent='تلاش دوباره جریمه ندارد.';
      }
      root.append(card);
      const hintArea=document.createElement('div');hintArea.className='hint-box';
      const hintButton=document.createElement('button');hintButton.className='btn secondary';
      hintButton.textContent=data.hint_used?'مشاهدهٔ دوبارهٔ راهنما · رایگان':`💡 راهنمای مأموریت · کسر ${fa(data.hint_cost)} امتیاز`;
      const hintText=text('div','hint-text',challenge.hint);hintText.hidden=!challenge.hint;
      hintText.setAttribute('role','status');
      hintButton.addEventListener('click',async()=>{
        hintButton.disabled=true;
        try{
          const hint=await api('/api/use-hint.php',{mission_id:Number(root.dataset.missionId),challenge_id:Number(challenge.id)});
          updateScore(hint.score);
          hintText.textContent=hint.hint;hintText.hidden=false;
          hintButton.textContent=`راهنما دریافت شد · امتیاز فعلی: ${fa(hint.score)}`;
        }
        catch(error){hintButton.disabled=false;hintText.textContent=error.message;hintText.hidden=false;}
      });
      hintArea.append(hintButton,hintText);root.append(hintArea);
    })
    .catch(showError);
})();
