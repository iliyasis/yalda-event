function renderPuzzle({p,box,form,submit,field,label,add,button,fa,api,endpoint}){
  field.readOnly=true;field.required=false;
  const tools=()=>add('div','trail-tools','');
  const grid=cls=>{const el=add('div',cls,'');el.dir='ltr';return el};
  const undo=(clear,back)=>{
    const bar=tools();button('برگشت یک حرکت',back,bar);button('از نو',clear,bar);
  };
  const moves=form.moves=[];
  if(['radio','frames'].includes(p.kind)){
    const audio=p.kind==='radio';
    if(audio){
      const link=add('a','btn','↓ دانلود فایل صوتی · WAV');link.href=endpoint;link.download='yalda.wav';
    }else{
      const msg=add('p','muted','');
      button('بازیابی عکس',async()=>{try{msg.textContent=(await api(endpoint+'?frame='+Date.now())).message}catch(e){msg.textContent=e.message}});
    }
    const cells=grid('stamps'+(audio?' signals':''));
    const values=[...(audio?p.digits:p.frames)];
    values.forEach((value,i)=>{
      const b=button(value,()=>{if(moves.length<6){moves.push(i+1);draw()}},cells);
      b.className='stamp';add('small','',`#${i+1}`,b);
    });
    label.textContent=audio?'رمز ثبت‌شده':'قاب‌های انتخاب‌شده';
    function draw(){
      field.value=moves.map(i=>values[i-1]).join(audio?'':'   ');
      submit.disabled=moves.length!==6;
      [...cells.children].forEach((el,i)=>el.setAttribute('aria-pressed',String(moves.includes(i+1))));
    }
    undo(()=>{moves.length=0;draw()},()=>{moves.pop();draw()});draw();
  }
  if(p.kind==='clocks'){
    const board=grid('clock-board'),counter=add('p','muted','');
    const neighbors=(i,j)=>Math.abs(i%3-j%3)+Math.abs(Math.floor(i/3)-Math.floor(j/3))<=1;
    const buttons=p.grid.map((_,i)=>{
      const b=button('',()=>{if(moves.length<p.limit){moves.push(i);draw()}},board);
      b.className='watch';
      for(const type of ['mouseenter','focus','mouseleave','blur'])b.addEventListener(type,()=>{
        buttons.forEach((el,j)=>el.classList.toggle('near',neighbors(i,j)&&['mouseenter','focus'].includes(type)));
      });
      return b;
    });
    function draw(){
      const angles=p.grid.map((v,i)=>v+moves.filter(j=>neighbors(i,j)).length);
      angles.forEach((v,i)=>{
        const el=buttons[i];el.style.setProperty('--hour',`${v*90}deg`);el.classList.toggle('solved',!(v%4));
        el.setAttribute('aria-label',`خانه ${i+1}، ساعت ${[12,3,6,9][v%4]}`);
      });
      counter.textContent=`${fa(moves.length)} از ${fa(p.limit)} حرکت · ${fa(angles.filter(v=>v%4===0).length)} ساعت تنظیم شده`;
      submit.disabled=angles.some(v=>v%4);
    }
    field.hidden=label.hidden=true;undo(()=>{moves.length=0;draw()},()=>{moves.pop();draw()});draw();
  }
  if(['tiles','relic'].includes(p.kind)){
    const fixed=p.kind==='relic';
    const layout=fixed?p.layout.map(s=>[+s[0],+s[1]]):moves;
    let selected=-1,history=[];
    if(!fixed){
      add('p','muted','یک سنگ را انتخاب کن، سپس روی سنگ دوم بزن تا جایشان عوض شود. برای چرخاندن، سنگ را انتخاب کن و دکمهٔ چرخش را بزن.');
      field.hidden=label.hidden=true;
    }else label.textContent='مسیر نشانه‌ها';
    const board=grid('slab'),status=add('p','muted','');
    function reset(){
      moves.length=history.length=0;selected=-1;
      if(!fixed)p.tiles.forEach((_,i)=>moves.push([i,0]));
      draw();
    }
    function swap(a,b){
      history.push(JSON.stringify(layout));[layout[a],layout[b]]=[layout[b],layout[a]];selected=-1;draw();
    }
    const cells=p.tiles.map((_,i)=>{
      const el=button('',()=>{
        if(fixed){
          const id=layout[i][0];if(!moves.includes(id)&&moves.length<5)moves.push(id);
        }else if(selected===-1)selected=i;
        else if(selected===i)selected=-1;
        else return swap(selected,i);
        draw();
      },board);
      el.className='tile';el.draggable=!fixed;
      if(!fixed){
        el.ondragstart=e=>e.dataTransfer.setData('text/plain',String(i));
        el.ondragover=e=>e.preventDefault();
        el.ondrop=e=>{e.preventDefault();const n=e.dataTransfer.getData('text/plain');if(/^[0-8]$/.test(n))swap(+n,i)};
      }
      return el;
    });
    function draw(){
      layout.forEach(([id,turn],i)=>{
        const el=cells[i],tile=p.tiles[id];el.replaceChildren();
        el.setAttribute('aria-pressed',String(fixed?moves.includes(id):selected===i));
        for(const side of tile.road)add('i','road s'+(side+turn)%4,'',el);
        tile.edges.forEach((edge,j)=>{if(edge)add('span','edge s'+(j+turn)%4+(edge==='▶'?' entrance':edge==='◆'?' exit':''),edge,el)});
        add('b','',tile.mark,el);
      });
      if(fixed){field.value=moves.map(n=>p.tiles[n].mark).join('   ');submit.disabled=moves.length!==5}
      else status.textContent=selected<0?'سنگی انتخاب نشده':`سنگ ${fa(selected+1)} انتخاب شد`;
    }
    if(!fixed)button('↻ چرخش سنگ انتخابی',()=>{
      if(selected>=0){history.push(JSON.stringify(layout));layout[selected][1]=(layout[selected][1]+1)%4;draw()}
    });
    undo(reset,()=>{
      if(fixed)moves.pop();
      else if(history.length)layout.splice(0,9,...JSON.parse(history.pop()));
      selected=-1;draw();
    });reset();
  }
  if(p.kind==='beam'){
    field.hidden=label.hidden=true;
    add('p','muted','هر دکمه یک فرمان است. جلو را می‌توانی در یک فرمان تا ۵ بار تکرار کنی. روی ◈ فرمان «بازتاب» را اجرا کن تا جهت نور از عمودی به افقی تغییر کند. هر سه ستاره، آینه و ماه را با حداکثر ۷ فرمان پوشش بده.');
    const board=grid('beam-board'),cells=Array.from({length:36},()=>add('span','','',board));
    const program=grid('program'),msg=add('p','muted',''),bar=tools();
    const count=add('select','field','',bar);count.setAttribute('aria-label','تکرار گام جلو');
    for(let i=1;i<=5;i++)add('option','',`${fa(i)} گام`,count).value=i;
    let pc,timer;
    for(const [name,op] of [['جلو','F'],['چپ','L'],['راست','R'],['بازتاب','M']])
      button(name,()=>{if(moves.length<p.limit){moves.push(op==='F'?op+count.value:op);reset()}},bar);
    function reset(){clearInterval(timer);pc=0;draw()}
    function draw(){
      let cell=p.start,dir=p.direction,error='',mirror=false;
      const visited=new Set([cell]);
      for(const op of moves.slice(0,pc)){
        if(op==='L'||op==='R')dir=(dir+(op==='L'?3:1))%4;
        else if(op==='M'){
          if(cell!==p.mirror){error='بازتاب فقط روی آینه کار می‌کند.';break}
          dir=([1,0,3,2][dir]+([0,35].includes(p.start)?2:0))%4;mirror=true;
        }else for(let i=0;i<+op[1];i++){
          const n=cell+[-6,1,6,-1][dir];
          if(n<0||n>35||Math.abs(n%6-cell%6)>1||p.walls.includes(n)){error='مسیر بسته است.';break}
          cell=n;visited.add(n);
        }
        if(error)break;
      }
      cells.forEach((el,i)=>{
        el.className=visited.has(i)?'lit':p.walls.includes(i)?'wall':'';
        el.textContent=i===cell?'↑→↓←'[dir]:i===p.goal?'☾':i===p.mirror?'◈':p.stars.includes(i)?'★':'';
      });
      program.replaceChildren();
      moves.forEach((op,i)=>add('b',i<pc?'done':'',({L:'↶',R:'↷',M:'◈'})[op]||'↑×'+op[1],program));
      const ok=!error&&mirror&&cell===p.goal&&p.stars.every(i=>visited.has(i));
      msg.textContent=error||(ok?'تصویر ظاهر شد!':`فرمان ${fa(pc)} از ${fa(moves.length)} · ظرفیت ${fa(p.limit)}`);
      submit.disabled=!ok||pc!==moves.length;
      if(error||pc===moves.length)clearInterval(timer);
    }
    const run=tools();
    button('▶ اجرا',()=>{reset();if(moves.length)timer=setInterval(()=>{pc++;draw()},500)},run);
    button('یک فرمان',()=>{clearInterval(timer);pc=pc===moves.length?0:pc+1;draw()},run);
    undo(()=>{moves.length=0;reset()},()=>{moves.pop();reset()});reset();
  }
  if(p.kind==='code'){
    field.readOnly=false;field.required=true;field.placeholder='1234-5678-9012';
    label.textContent='سه شناسه به ترتیب صعودی';
    const link=add('a','btn secondary','↓ دانلود گزارش پذیرایی');
    link.download='yalda-report.txt';
    link.href='data:text/plain;charset=utf-8,'+encodeURIComponent(p.input);
    add('pre','report',p.input).dir='ltr';
  }
}
