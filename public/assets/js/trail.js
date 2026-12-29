function renderTrail(p,card,form,submit,text,api,load){
  const field=form.elements.answer;
  const label=form.querySelector('label');
  const box=text('section','trail','');
  card.insertBefore(box,form);
  const add=(tag,cls,value,parent=box)=>{
    const el=text(tag,cls,String(value));parent.append(el);return el;
  };
  const button=(title,fn,parent=box)=>{
    const b=add('button','btn secondary',title,parent);b.type='button';b.onclick=fn;return b;
  };
  const endpoint='/api/trail.php';
  const fa=n=>new Intl.NumberFormat('fa-IR').format(n);
  const reference=(title,url)=>{
    if(!url?.startsWith('https://'))return;
    const link=add('a','btn ghost',title+' ↗');link.href=url;link.target='_blank';link.rel='noopener noreferrer';
  };
  for(const [title,url] of Object.entries(p.links||{}))reference(title,url);
  field.dir='ltr';field.autocapitalize='characters';
  if(p.locked){
    form.hidden=true;
    const gate=add('form','gate','');
    const poster=p.kind==='press';
    add('label','answer-label',poster?'کلید پوستر مسابقه':'کلید کامنت تلگرام یا بله',gate).htmlFor='gate-key';
    const key=add('input','field answer-field','',gate);
    key.id='gate-key';key.required=true;key.dir='ltr';key.autocomplete='off';
    key.placeholder=poster?'۶ رقم':'۷ نویسه';
    if(poster)key.inputMode='numeric';
    const unlock=add('button','','باز کردن قفل',gate);
    const status=add('div','result error','',gate);status.setAttribute('role','status');
    gate.onsubmit=async e=>{
      e.preventDefault();unlock.disabled=true;
      try{
        const r=await api(endpoint,{code:key.value,with_mission:true});
        await load(r.mission);
      }
      catch(err){status.textContent=err.message;unlock.disabled=false;}
    };
    return;
  }
  if(p.kind==='fal'){
    const link=add('a','btn fal-link','❧  خواندن فال حافظ  ↗');
    link.href='/fal.php';link.target='_blank';link.rel='noopener';
    label.textContent='شمارهٔ پرونده · صفرهای اول را نگه دار';
    field.placeholder='۱۰ رقم';field.inputMode='numeric';
  }
  if(p.kind==='press'){
      add('small','muted','نوار سفارش · از چپ به راست');
      add('div','tape',p.order.join('   →   ')).dir='ltr';
    const grid=add('div','stamps','');grid.dir='ltr';
    [...p.letters].forEach((letter,i)=>{
      const stamp=add('div','stamp','✥',grid);
      stamp.dataset.type=letter;
      add('small','',fa(i+1),stamp);
    });
    label.textContent='شش حرف مُهرها';
  }
  if(p.kind==='photos'){
    add('small','muted','۳۰ آذر · برای انتخاب یا برداشتن هر عکس روی آن بزن.');
    const album=add('div','album','');album.dir='ltr';
    const order=form.moves=[];field.readOnly=true;
    p.photos.forEach(([icon,num],i)=>{
      const photo=button('',()=>{
        const index=order.indexOf(i);
        if(index<0)order.push(i);else order.splice(index,1);
        [...album.children].forEach((el,j)=>{
          el.setAttribute('aria-pressed',String(order.includes(j)));
          el.lastChild.textContent=order.includes(j)?fa(order.indexOf(j)+1):'';
        });
        field.value=order.map(j=>p.photos[j][1]).join('');
      },album);
      add('span','',icon,photo);
      add('strong','',num,photo);add('small','','',photo);
    });
    field.placeholder='۸ رقم';field.inputMode='numeric';label.textContent='عددها به ترتیب انتخاب';
  }
  if(p.kind==='diary'){
    add('small','muted','عددهای آلبوم به ترتیب انتخاب');
    add('div','tape',p.numbers.join('   /   ')).dir='ltr';
    const page=add('article','memory','');
    add('header','','۳۰ آذر · خوابگاه دختران',page);
    const content=add('p','','',page);
    const preview=add('div','letter-preview','برای دیدن شمارهٔ حروف روی یک واژه بزن.');
    preview.setAttribute('aria-live','polite');
    let count=0;
    for(const word of p.entry.split(' ')){
      const letters=[...word].filter(ch=>/\p{L}/u.test(ch)).map(ch=>[ch,++count]);
      const token=button(word,()=>{
        content.querySelector('[aria-pressed=true]')?.removeAttribute('aria-pressed');
        token.setAttribute('aria-pressed','true');
        preview.replaceChildren();
        letters.forEach(([ch,num])=>add('span','',`${ch} · ${fa(num)}`,preview));
      },content);
      content.append(' ');
    }
    add('footer','','مینا ❦',page);
    field.dir='rtl';field.placeholder='کلمهٔ چهارحرفی';label.textContent='کلمهٔ پنهان در خاطره';
  }
  if(['frames','beam','tiles','relic','clocks','radio','code'].includes(p.kind))
    renderPuzzle({p,box,form,submit,field,label,add,button,fa,api,endpoint});
  if(p.kind==='dial'){
    const guide=add('ol','dial-guide','');
    add('li','','نویسهٔ اول کلید آلبوم نقطهٔ شروع است. شش نویسهٔ باقی‌مانده را به ترتیب با شش رقم پوستر جفت کن.',guide);
    add('li','','در راهنما، عدد کنار اولین نویسهٔ کامنت را پیدا کن. روی خانه‌ای بزن که شمارهٔ کوچک آن بعد از # همین عدد است. شروع را ثبت نکن.',guide);
    add('li','','برای هر جفت، پیکان کنار نویسه را ببین. هر بار زدن دکمهٔ همان جهت، عقربه را یک خانه جابه‌جا می‌کند. مثلاً برای رقم ۳، سه بار بزن.',guide);
    add('li','','در پایان هر حرکت فقط یک بار «ثبت مقصد» را بزن. رقم بزرگ خانه وارد پاسخ می‌شود. حرکت بعدی از همان خانه شروع می‌شود.',guide);
    const legend=add('details','sample','');
    add('summary','','راهنمای نویسه‌ها · بزرگی حروف مهم نیست',legend);
    const map=add('div','glyph-map','',legend);map.dir='ltr';
    Object.entries(p.legend).forEach(([ch,[start,turn]])=>add('span','',`${ch} : ${start} ${turn===1?'↻':'↺'}`,map));
    add('p','muted','شمارهٔ کوچک با # = جای خانه　 ·　 رقم بزرگ = پاسخ');
    const dial=add('div','sun-dial','');
    let pos=null,start=null,steps=0;const path=[],moves=[];
    const slots=[...p.digits].map((d,i)=>{
      const b=button(d,()=>{if(start===null){start=pos=i;draw();}},dial);
      add('small','',`#${i}`,b);b.style.setProperty('--angle',`${36*i}deg`);return b;
    });
    const center=add('div','dial-center','',dial);
    const tools=add('div','trail-tools','');
    function move(step){if(pos!==null&&Math.abs(steps)<9&&steps*step>=0){pos=(pos+step+10)%10;steps+=step;draw();}}
    const cw=button('↻ ساعت‌گرد',()=>move(1),tools);
    const ccw=button('↺ پادساعت‌گرد',()=>move(-1),tools);
    const record=button('ثبت مقصد',()=>{path.push(pos);moves.push(steps);steps=0;draw();},tools);
    const undo=button('بازگشت',()=>{
      if(!steps){path.pop();moves.pop();}
      steps=0;pos=path.at(-1)??start;draw();
    },tools);
    button('از نو',()=>{pos=start=null;steps=0;path.length=moves.length=0;draw();},tools);
    const log=add('div','tape','');log.dir='ltr';log.setAttribute('aria-live','polite');
    field.readOnly=true;field.placeholder='— — — — — —';label.textContent='شش رقم ثبت‌شده';
    function draw(){
      slots.forEach((b,i)=>{b.setAttribute('aria-pressed',String(i===pos));b.disabled=start!==null;});
      center.textContent=pos===null?'انتخاب شروع':path.length===6?'پایان':`حرکت ${fa(path.length+1)} از ۶\n${fa(Math.abs(steps))} گام ${steps>0?'↻':steps<0?'↺':''}`;
      log.textContent=Array.from({length:6},(_,i)=>path[i]===undefined?'＿':p.digits[path[i]]).join('   ');
      undo.disabled=!steps&&!path.length;
      undo.textContent=steps?'لغو گام‌های این حرکت':'حذف آخرین مقصد';
      field.value=path.map(i=>p.digits[i]).join('');
      record.disabled=cw.disabled=ccw.disabled=pos===null||path.length===6;
      if(!steps)record.disabled=true;
      if(steps>0)ccw.disabled=true;
      if(steps<0)cw.disabled=true;
      if(Math.abs(steps)===9)cw.disabled=ccw.disabled=true;
      form.moves=[start,...moves];
      submit.disabled=path.length!==6;
    }
    draw();
  }
}
