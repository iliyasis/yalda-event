function puzzleDesk(p,card,form,submit,text){
  if(!p.files && !p.cells)return;
  const desk=text('section','desk','');
  const row=text('div','desk-tools','');
  const info=text('div','desk-info','');
  info.setAttribute('aria-live','polite');
  card.insertBefore(desk,form);
  const fa=n=>new Intl.NumberFormat('fa-IR').format(n);
  const action=(title,fn)=>{
    const b=text('button','btn secondary',title);
    b.type='button'; b.onclick=fn; row.append(b); return b;
  };
  if(p.files){
    const sheet=text('pre','desk-sheet','');
    sheet.dir='ltr';
    const files=Object.entries(p.files);
    files.forEach(([title,body],i)=>{
      const b=action(title,()=>{
        for(const other of row.children)other.setAttribute('aria-pressed',String(other===b));
        sheet.textContent=body;
        sheet.scrollLeft=0;
        info.textContent=`برگهٔ ${fa(i+1)} از ${fa(files.length)}`;
      });
    });
    desk.append(row,sheet,info);
    row.firstChild.click();
    return;
  }
  const grid=text('div','desk-grid','');
  grid.dir='ltr';
  const n=Math.sqrt(p.cells.length);
  grid.style.setProperty('--size',n);
  desk.append(grid,info,row);
  const cells=p.cells.map((v,i)=>{
    const el=text(p.kind==='mask'?'span':'button','tile',String(v));
    if(el.tagName==='BUTTON')el.type='button';
    grid.append(el);return el;
  });
  if(p.kind==='lights'){
    const field=form.elements.answer;
    field.type='hidden';
    form.querySelector('label').remove();
    submit.textContent='ثبت چیدمان';
    let state,pressed;
    const draw=()=>{
      cells.forEach((b,i)=>{
        b.classList.toggle('lit',!!state[i]);
        b.setAttribute('aria-label',`فانوس ${fa(i+1)}، ${state[i]?'روشن':'خاموش'}`);
        b.textContent=state[i]?'✦':'○';
      });
      field.value=pressed.join('');
      submit.disabled=!state.every(Boolean);
      info.textContent=submit.disabled?`${fa(state.filter(Boolean).length)} از ۹ فانوس روشن است`:'همه روشن‌اند! چیدمان را ثبت کن.';
    };
    cells.forEach((b,i)=>b.onclick=()=>{
      pressed[i]^=1;
      state.forEach((_,j)=>{
        if(Math.abs(i%n-j%n)+Math.abs(Math.floor(i/n)-Math.floor(j/n))<=1)state[j]^=1;
      });
      draw();
    });
    const reset=()=>{state=p.cells.slice();pressed=Array(9).fill(0);draw();};
    action('چیدن از نو',reset);reset();
  }else if(p.kind==='mask'){
    let holes=p.holes,star=0;
    const rotate=i=>n*(i%n)+n-1-Math.floor(i/n);
    const draw=()=>{
      cells.forEach((b,i)=>{
        b.classList.toggle('lit',holes.includes(i));
        b.textContent=i===star?(i===p.star?'★':'☆'):i===p.star?'★':p.cells[i];
      });
      info.textContent=star===p.star?'★ دو ستاره روی هم افتادند':'☆ شابلون   ·   ★ صفحه';
    };
    action('چرخش ۹۰ درجه ↻',()=>{star=rotate(star);holes=holes.map(rotate);draw();});
    draw();
  }else{
    let path=[0];
    const draw=()=>{
      const last=path.at(-1);
      cells.forEach((b,i)=>{
        b.classList.toggle('lit',path.includes(i));
        b.disabled=p.cells[i]==='×'||(!path.includes(i)&&i!==last+n&&!(i===last+1&&i%n));
        b.setAttribute('aria-label',`سطر ${fa(Math.floor(i/n)+1)}، ستون ${fa(i%n+1)}، ${p.cells[i]}`);
      });
      info.textContent=p.kind==='fuel'?`سوخت مسیر آزمایشی: ${fa(path.reduce((s,i)=>s+p.cells[i],0))}`:'برای برگشت، یک خانه از مسیرت را لمس کن.';
    };
    cells.forEach((b,i)=>b.onclick=()=>{
      if(path.includes(i))path=path.slice(0,path.indexOf(i)+1);
      else path.push(i);
      draw();
    });
    action('پاک کردن مسیر',()=>{path=[0];draw();});draw();
  }
}
