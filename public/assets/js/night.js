// All markup in an input file is inert, including the print shop's HTML.
function nightCase(p, card, prompt, text) {
  const fa=n=>new Intl.NumberFormat('fa-IR').format(n);
  const chapter=text('div','chapter',`${p.chapter}  ·  بخش ${fa(p.part)} از ${fa(p.parts)}`);
  card.prepend(chapter);
  const lines=prompt.split('\n');
  const example=lines.pop();
  function paragraph(parent,body){
    const line=text('p','brief','');
    const pattern=/\[\[[\d,\[\]]+\]\]|\[[\w,]+\]|\([rc],[rc]\)|\([0-9],[0-9]\)|(?:[0-9]+ → )+[0-9]+|(?:\([a-z0-9+*]+\)\*)?\([a-z0-9+*]+\)|[A-Za-z0-9]+(?:[=+*%()-][A-Za-z0-9()+*%=-]+)*/g;
    let start=0;
    for(const match of body.matchAll(pattern)){
      const code=text('bdi','token',match[0]);code.dir='ltr';
      line.append(body.slice(start,match.index),code);
      start=match.index+match[0].length;
    }
    line.append(body.slice(start));parent.append(line);
  }
  lines.forEach(line=>paragraph(card,line));
  const sample=text('details','sample','');
  sample.append(text('summary','','مثال مستقل از فایل مسابقه'));
  paragraph(sample,example);card.append(sample);

  const caseBox=text('section','case-box','');
  const head=text('div','file-head','');
  const name=text('strong','file-name',p.file);name.dir='ltr';
  const blob=new Blob([p.raw],{type:'text/plain;charset=utf-8'});
  const download=text('a','btn download','↓ دریافت فایل');
  download.href=URL.createObjectURL(blob);download.download=p.file;
  const copy=text('button','btn ghost','کپی متن خام');copy.type='button';
  head.append(name,text('small','muted',`${fa(blob.size)} بایت`),download,copy);
  const views=text('div','views','');
  const screen=text('div','screen','');screen.dir='ltr';
  const controls=text('div','pager','');
  const status=text('span','','');status.setAttribute('aria-live','polite');
  caseBox.append(head,views,screen,controls);card.append(caseBox);
  const button=(parent,title,fn)=>{
    const b=text('button','btn ghost',title);b.type='button';b.onclick=fn;parent.append(b);return b;
  };
  let page=0,mode=0;
  const data=p.stage===2?null:JSON.parse(p.raw);
  const tabs=[];
  const add=(name,rows,render,size=12)=>tabs.push({name,rows,render,size});
  const node=(type,cls,value)=>text(type,cls,String(value));
  const strip=(label,items,cls='')=>{
    const r=node('div','strip '+cls,'');
    r.append(node('small','serial',label),...items);screen.append(r);
  };
  const pair=(v,i)=>strip(i+1,[node('b','',`[${v[0]}, ${v[1]}]`)]);
  switch(p.stage){
    case 1:
      add('دفتر تپش‌ها',data,([id,event],i)=>{
        strip(i+1,[node('strong','',id),node('span','event '+event,event==='IN'?'↘ IN':'↗ OUT')],'receipt');
      });break;
    case 2:{
      const words=[...p.raw.matchAll(/<span\b[^>]*>([^<]*)<\/span>/gi)].map(m=>m[1]);
      add('نسخهٔ چاپی',[words.join(' ')],line=>{
        const poem=node('p','poem',line);poem.dir='rtl';screen.append(poem);
      });break;
    }
    case 3:
      add('نوار دستورها',data,(v,i)=>{
        const slot=node('span','command'+(v===0?' print':''),v);
        slot.prepend(node('small','serial',i+1));screen.append(slot);
      },30);break;
    case 4:
      add('نسخه‌ها · ops',data.ops,pair,20);
      add('جفت‌ها · pairs',data.pairs,pair,20);break;
    case 5:
      add('نقشهٔ هزینه‌ها',data,(values,i)=>{
        const line=node('div','ridge','');
        line.append(node('small','serial',i));
        values.forEach((v,j)=>{
          const stone=node('span','stone',v);stone.title=`(${i},${j})`;
          stone.style.setProperty('--level',v);line.append(stone);
        });
        screen.append(line);
      },10);break;
    case 6:
      add(`تکه‌ها · seal = ${data.seal}`,Object.entries(data.cards),([label,[left,right,depths]])=>{
        const tile=node('div','relic','');
        tile.append(node('b','',label),node('span','',`${left} ┃ ${right}`));
        tile.append(node('small','',depths.join('  ')));screen.append(tile);
      });break;
    case 7:
      add('جدول ساعت‌ها',data.table,(values,i)=>{
        if(!i)strip('S',['A','B','C'].map(v=>node('b','',v)),'clock header');
        strip(i,values.map(v=>node('span','',v)),'clock');
      });break;
  }
  add('متن خام',[p.raw],raw=>screen.append(node('pre','raw-file',raw)));
  const back=button(controls,'قبلی',()=>{page--;draw();});
  controls.append(status);
  const next=button(controls,'بعدی',()=>{page++;draw();});
  const jump=document.createElement('input');jump.type='number';jump.min='1';
  jump.setAttribute('aria-label','شمارهٔ صفحه');jump.dir='ltr';
  jump.onchange=()=>{page=Math.max(0,Math.min(+jump.max-1,Math.floor(+jump.value||1)-1));draw();};
  controls.append(jump);
  function draw(){
    const {rows,render,size}=tabs[mode];
    const pages=Math.ceil(rows.length/size),start=page*size;
    screen.replaceChildren();screen.className='screen '+(mode===tabs.length-1?'source':`view-${p.stage}`);
    rows.slice(start,start+size).forEach((v,j)=>render(v,start+j));
    screen.scrollTop=screen.scrollLeft=0;
    [...views.children].forEach((b,j)=>b.setAttribute('aria-pressed',String(j===mode)));
    controls.hidden=pages<=1;
    status.textContent=`صفحهٔ ${fa(page+1)} از ${fa(pages)}`;
    jump.max=pages;jump.value=page+1;back.disabled=!page;next.disabled=page+1>=pages;
  }
  tabs.forEach(({name},i)=>button(views,name,()=>{mode=i;page=0;draw();}));
  draw();
  copy.onclick=async()=>{
    try{await navigator.clipboard.writeText(p.raw);copy.textContent='کپی شد ✓';}
    catch{
      views.lastElementChild.click();
      const range=document.createRange();range.selectNodeContents(screen.firstChild);
      const sel=window.getSelection();sel.removeAllRanges();sel.addRange(range);
      copy.textContent='متن انتخاب شد؛ کپی کن';
    }
    setTimeout(()=>copy.textContent='کپی متن خام',3000);
  };
}
