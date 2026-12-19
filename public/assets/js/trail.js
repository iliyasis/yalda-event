function renderTrail(p,card,form,submit,text,api){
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
    reference(p.kind==='press'?'دیدن پوستر':'پست تلگرام انجمن',p.link);
    const gate=add('form','gate','');
    const poster=p.kind==='press';
    add('label','answer-label',poster?'کلید پوستر مسابقه':'کلید کامنت تلگرام',gate).htmlFor='gate-key';
    const key=add('input','field answer-field','',gate);
    key.id='gate-key';key.required=true;key.dir='ltr';key.autocomplete='off';
    key.placeholder=poster?'۶ رقم':'۷ نویسه';
    if(poster)key.inputMode='numeric';
    const unlock=add('button','','باز کردن قفل',gate);
    const status=add('div','result error','',gate);status.setAttribute('role','status');
    gate.onsubmit=async e=>{
      e.preventDefault();unlock.disabled=true;
      try{await api(endpoint,{code:key.value});location.reload();}
      catch(err){status.textContent=err.message;unlock.disabled=false;}
    };
    return;
  }
  if(p.kind==='fal'){
    const link=add('a','btn fal-link','❧  خواندن فال حافظ  ↗');
    link.href='/fal.php';link.target='_blank';link.rel='noopener';
    label.textContent='رشتهٔ جوهر · صفرهای ابتدایی را نگه دار';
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
    const order=[];
    p.photos.forEach(([time,num,icon],i)=>{
      const photo=button('',()=>{
        const index=order.indexOf(i);
        if(index<0)order.push(i);else order.splice(index,1);
        [...album.children].forEach((el,j)=>{
          el.setAttribute('aria-pressed',String(order.includes(j)));
          el.lastChild.textContent=order.includes(j)?fa(order.indexOf(j)+1):'';
        });
        field.value=order.map(j=>p.photos[j][1]).join('');
      },album);
      add('span','',icon,photo);add('time','',time,photo);
      add('strong','',num,photo);add('small','','',photo);
    });
    field.placeholder='۸ رقم';field.inputMode='numeric';label.textContent='عددهای آبی به ترتیب زمان';
  }
  if(p.kind==='diary'){
    add('small','muted','شماره‌های عکس‌ها، به ترتیب زمان');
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
  if(p.kind==='lights'){
    add('small','muted','روی پاکت · از چپ به راست');
    add('div','tape marks',p.strip.map(i=>p.symbols[i]).join('   →   ')).dir='ltr';
    const film=add('div','film','');film.dir='ltr';film.setAttribute('aria-live','polite');
    const tools=add('div','trail-tools','');
    const colors=['#ff8b87','#9ce6b5','#91caff'];
    const on=new Set([0,1,2]);
    function expose(){
      const i=[...on][0];
      film.style.color=on.size===1?colors[i]:'#eee';
      film.textContent=on.size===1?`${p.symbols[i]}  ${p.film[i]}`:on.size?'░▒▓▒░':'—';
      [...tools.children].forEach((el,j)=>{
        el.setAttribute('aria-pressed',String(on.has(j)));
        el.style.borderColor=on.has(j)?colors[j]:'transparent';
        el.textContent=el.dataset.color+(on.has(j)?' · روشن':' · خاموش');
      });
    }
    ['قرمز','سبز','آبی'].forEach((name,i)=>{
      button(name,()=>{if(on.has(i))on.delete(i);else on.add(i);expose();},tools).dataset.color=name;
    });
    expose();field.inputMode='numeric';field.placeholder='۶ رقم';label.textContent='کد نگاتیو';
  }
  if(p.kind==='mask'){
    add('small','muted','☆ نشان ثابت قاب　 ·　 ★ نشان شابلون');
    const board=add('div','negative','');board.dir='ltr';
    const cells=[...p.grid].map(()=>add('span','','',board));
    const marker=add('b','corner','☆',board);marker.dataset.at=p.corner;
    const pointer=add('b','corner moving','★',board);
    let turn=0,holes=p.holes;
    function print(){
      pointer.dataset.at=turn;
      cells.forEach((el,i)=>{el.textContent=holes.includes(i)?p.grid[i]:'';});
    }
    print();
    button('↻ چرخاندن شابلون',()=>{
      turn=(turn+1)%4;
      holes=holes.map(n=>4*(n%4)+3-Math.floor(n/4));print();
    });
    label.textContent='شش حرف چاپ نهایی';
  }
  if(p.kind==='radio'){
    add('div','tape','◉  RADIO  /  23:59  ▂▅▆▃▇▂').dir='ltr';
    const download=add('a','btn','↓ دانلود فایل صوتی · WAV');download.href=endpoint;download.download='yalda.wav';
    const clocks=add('div','stamps signals','');clocks.dir='ltr';
    [...p.digits].forEach((d,i)=>{const s=add('div','stamp',d,clocks);add('small','',`#${i+1}`,s);});
    label.textContent='شش رقم ساعت‌ها';field.inputMode='numeric';
  }
  if(p.kind==='dial'){
    const guide=add('ol','dial-guide','');
    add('li','','در راهنما، عدد کنار اولین نویسهٔ کامنت را پیدا کن. روی خانه‌ای بزن که شمارهٔ کوچک آن بعد از # همین عدد است. شروع را ثبت نکن.',guide);
    add('li','','برای هر جفت، پیکان کنار نویسه را ببین. هر بار زدن دکمهٔ همان جهت، عقربه را یک خانه جابه‌جا می‌کند. مثلاً برای رقم ۳، سه بار بزن.',guide);
    add('li','','در پایان هر حرکت فقط یک بار «ثبت مقصد» را بزن. رقم بزرگ خانه وارد پاسخ می‌شود. حرکت بعدی از همان خانه شروع می‌شود.',guide);
    const legend=add('details','sample','');
    add('summary','','راهنمای نویسه‌ها · بزرگی حروف مهم نیست',legend);
    const map=add('div','glyph-map','',legend);map.dir='ltr';
    Object.entries(p.legend).forEach(([ch,[start,turn]])=>add('span','',`${ch} : ${start} ${turn===1?'↻':'↺'}`,map));
    add('p','muted','شمارهٔ کوچک با # = جای خانه　 ·　 رقم بزرگ = پاسخ');
    const dial=add('div','sun-dial','');
    let pos=null,start=null,steps=0;const path=[];
    const slots=[...p.digits].map((d,i)=>{
      const b=button(d,()=>{if(start===null){start=pos=i;draw();}},dial);
      add('small','',`#${i}`,b);b.style.setProperty('--angle',`${36*i}deg`);return b;
    });
    const center=add('div','dial-center','',dial);
    const tools=add('div','trail-tools','');
    function move(step){if(pos!==null){pos=(pos+step+10)%10;steps+=step;draw();}}
    const cw=button('↻ ساعت‌گرد',()=>move(1),tools);
    const ccw=button('↺ پادساعت‌گرد',()=>move(-1),tools);
    const record=button('ثبت مقصد',()=>{path.push(pos);steps=0;draw();},tools);
    const undo=button('بازگشت',()=>{
      if(!steps)path.pop();
      steps=0;pos=path.at(-1)??start;draw();
    },tools);
    button('از نو',()=>{pos=start=null;steps=0;path.length=0;draw();},tools);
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
      submit.disabled=path.length!==6;
    }
    draw();
  }
}
