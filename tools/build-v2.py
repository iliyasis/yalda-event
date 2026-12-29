"""Organizer only: python -m pip install pynacl. Read gates from the previous sealed edition."""
from pathlib import Path
import json
import re
import secrets
import sys
from nacl.secret import SecretBox

root = Path(__file__).resolve().parents[1]
box = SecretBox(bytes.fromhex((root/'config/game.key').read_text().strip()))
dest = root/'database/game-data.enc'
old = json.loads(box.decrypt(dest.read_bytes()))
sources = {}
for row in old['tables']['challenge_variants']:
    p = json.loads(row['payload_json'])
    sources[p['kind']] = p
    if 'raw' in p and '<span' in p['raw']:
        poem = re.findall(r'>([^<>]+)</span>', p['raw'])
assert len(poem)==27
poster, comment = sources['press']['gate'], sources['photos']['gate'].upper()
r = secrets.SystemRandom()
icons = ['❄️','🧣','🕯️','📖']
letters = 'ABCDEFGHJKLMNPQRSTUVWXYZ'
digits = '0123456789'
def pick(values,n):
    return ''.join(r.sample(values,n))

# Each caption is displayed separately. The last field is the artifact saved on completion.
story=[
('اتاق چاپ',15,'پوستر جشن',[
'۳۰ آذر، دانشگاه شهید رجایی. جشن یلدای انجمن برنامه‌نویسی به آخرین دقیقه‌اش رسیده بود. یکی از بچه‌ها گفت: «صبر کنید، عکس دسته‌جمعی را درست سرِ نیمه‌شب بگیریم.»',
'چند دقیقه همان‌طور کنار هم ایستادیم. ساعت روی دیوار هنوز ۲۳:۵۹ بود. ساعت گوشی‌ها، لپ‌تاپ‌ها و حتی ساعت بزرگ محوطه هم همین را نشان می‌دادند.',
'وقتی ساعت را پایین آوردیم تا باتری‌اش را عوض کنیم، پاکت زردی از پشت قاب افتاد. رویش نوشته بود: «اگر شب یلدا ساعت ۲۳:۵۹ ماند، این پاکت را باز کنید.»',
'«سلام. من مینا هستم. سال‌ها پیش در دانشکدهٔ مهندسی کامپیوتر درس می‌خواندم و عضو انجمن بودم. یک شب یلدا، درست مثل امشب، زمان برای ما هم ایستاد.»',
'«نمی‌دانم چقدر طول کشید تا راه برگشت را پیدا کنیم. وقتی هیچ ساعتی کار نمی‌کند، اندازه گرفتن زمان سخت است. هرچه آن شب به ما کمک کرد نگه داشتم، شاید روزی به کارتان بیاید.»',
'«از اتاق چاپ شروع کنید. کلیدش روی پوستر جشن است. آنجا برگهٔ سفارشم را کنار مُهرها گذاشته‌ام. یادتان باشد، تا خورشید طلوع نکرده کارتان تمام نشده. — مینا»']),
('دفتر خاطرات مینا',20,'صفحهٔ دفتر',[
'شش حرف روی مُهرها را در بایگانی انجمن جست‌وجو کردیم. فقط یک نتیجه داشت: آلبومی با عنوان «یلدایی که صبح نمی‌شد». پایین جلد، امضای مینا بود.',
'روی جلد چهار جای خالی برای عکس‌ها مانده بود. از لای صفحه‌های آلبوم، گوشهٔ یک برگ دفتر بیرون زده بود. مینا روی همان گوشه نوشته بود:',
'«آن شب همهٔ عکس‌ها یک ساعت را نشان می‌دادند. خوشبختانه بچه‌ها بعد از هر عکس پیامی فرستاده بودند. کلید و نشان‌های آن چهار پیام را زیر پست مسابقهٔ انجمن پیدا می‌کنی.»']),
('فال حافظ',25,'فال مینا',[
'روی میز جشن چند جلد دیوان حافظ بود. از لای یکی‌شان روبان سرخی بیرون زده بود. روی روبان همان کلمه‌ای را خواندیم که مینا در خاطره‌اش پنهان کرده بود.',
'روبان را که کشیدیم، کتاب روی فال مینا باز شد. پشت نشانک، نشانی صفحه‌ای از سایت قدیمی انجمن بود. شعر روی صفحه با شعر کتاب مو نمی‌زد.',
'پایین نشانک یک خط دیگر نوشته بود: «اگر می‌خواهی بدانی عکس‌ها را کجا گذاشتم، پروندهٔ پذیرایی را پیدا کن. شماره‌اش را در صفحهٔ فال جا داده‌ام. توی کتاب دنبالش نگرد.»']),
('انار گمشده',30,'رسید پذیرایی',[
'شمارهٔ روی فال ما را به پروندهٔ پذیرایی همان شب رساند. مینا برای ثبت ورود و تحویل جعبه‌های انار برنامه‌ای نوشته بود. از آن برنامه فقط یک گزارش بلند باقی مانده بود.',
'آخر گزارش نوشته بود: «سه جعبه را تحویل نگرفتند. بعد از جشن، نگاتیوهایم را توی همان جعبه‌ها گذاشتم و بردم انبار انجمن.»',
'در انبار، قفسه‌ای تا سقف پر از جعبه‌های یک‌شکل بود. روی هر جعبه فقط یک شماره دیده می‌شد. باید از روی گزارش می‌فهمیدیم کدام سه جعبه را باز کنیم.']),
('تاریک‌خانه',35,'نگاتیو',[
'ته هر جعبه یک پاکت سیاه پیدا کردیم. روی هر سه پاکت با مداد سفید نوشته بود: «فقط در تاریک‌خانه باز شود.» چراغ قرمز اتاق انتهای راهرو هنوز روشن بود.',
'داخل پاکت‌ها تکه‌های یک نگاتیو بود. گوشهٔ یکی از قاب‌ها، لبهٔ ساعت سالن را شناختیم. مینا آن را از سمتی گرفته بود که همیشه رو به دیوار بود.',
'کنار دستگاه چاپ یادداشتی چسبانده بود: «ترتیب قاب‌ها را از بایگانی بگیر. وقتی همه را سر جایشان گذاشتی، دستگاه را روشن کن تا ببینی پشت ساعت چه چیزی پیدا کردیم.»']),
('کتیبهٔ باستانی',40,'طرح کتیبه',[
'روی کاغذ خیس، کم‌کم تصویر دیوار سالن پیدا شد. درست زیر میخ ساعت، خط باریکی دور یک مربع کشیده بودند. با عکس به سالن برگشتیم.',
'کمی از گچ کنار میخ را که پاک کردیم، نُه قطعه سنگ نمایان شد. روی هر کدام بخشی از یک راه و یک نشانه حک شده بود. چند نشانه به چشممان آشنا آمد.',
'پشت عکس خواندیم: «این کتیبه درِ یک محفظه است. پنج نشانه‌اش را روی چیزهایی که تا اینجا همراهتان آورده‌اید کشیده‌ام. یادگارهای آن شب را کنار دستتان بگذارید.»']),
('طلوع خورشید',50,'صدای مینا',[
'با لمس آخرین نشانه، سنگ‌ها کمی عقب رفتند. دریچه‌ای باز شد و نُه ساعت کوچک، یک ضبط‌صوت و صفحه‌ای گرد با ده خانه از تاریکی بیرون آمدند.',
'عقربه‌های ساعت‌ها هر کدام به سمتی اشاره می‌کردند. یکی را که تکان دادیم، چند عقربهٔ دیگر هم چرخیدند. از بلندگوی ضبط‌صوت صدای خش‌خش کوتاهی بلند شد.',
'روی نوار، دست‌خط مینا را دیدیم: «وقتی هر نُه ساعت به نیمه‌شب رسیدند، توانستیم صدایی را که از دیوار می‌آمد ضبط کنیم. نوارش را برایتان گذاشته‌ام.»',
'«برای آخرین حرکت به پوستر جشن و کلید آلبوم احتیاج دارید. وقتی دوباره صدای تیک ساعت را شنیدید، تا طلوع آفتاب کنار پنجره بمانید. می‌خواهم چیزی را ببینید که ما آن شب دیدیم.»'])]
report_prompt='خط اول گزارش تعداد سطرهاست. در هر سطر شناسهٔ یک جعبه و یک رویداد آمده است: IN برای ورود و OUT برای تحویل. ترتیب سطرها به هم خورده و بعضی تکراری‌اند. سه جعبه‌ای را پیدا کن که وارد شده‌اند اما تحویل نشده‌اند. شناسه‌هایشان را از کوچک به بزرگ با خط تیره جدا کن.'
frames_prompt=(root/'tools/prompts/frames.txt').read_text(encoding='utf-8').strip()
dial_prompt=(root/'tools/prompts/dial.txt').read_text(encoding='utf-8').strip()
album_hint='ترتیب انتشار پیام‌های انجمن را ببین. روی اموجی ها به ترتیب ارسال کلیک کن، حال 4 کد داری که هر کدام آدرس یک حرف از رمز 4 حرفی مخفی شده توی نامه رو به ما میده'
if sys.argv[1:]:
    if sys.argv[1:] not in (['--story-only'],['--refresh-text']):
        sys.exit('Usage: build-v2.py [--story-only | --refresh-text]')
    assert old['version']==2 and len(old['tables']['missions'])==len(story)
    for row in old['tables']['missions']:
        title,_,_,lines=story[row['sort_order']-1]
        assert row['title']==title
        row['story']='\n'.join(lines)
    if sys.argv[1:] == ['--refresh-text']:
        prompts={'M4C1':report_prompt,'M5C1':frames_prompt,'M7C3':dial_prompt}
        album_id=next(c['id'] for c in old['tables']['challenges'] if c['code']=='M2C1')
        for row in old['tables']['challenges']:
            row.pop('monitor',None)
            if row['code'] in prompts:
                row['prompt']=prompts[row['code']]
        for row in old['tables']['challenge_variants']:
            if row['challenge_id']==album_id:
                row['hint']=album_hint
    tmp=dest.with_suffix('.tmp')
    tmp.write_bytes(box.encrypt(json.dumps(old,ensure_ascii=False).encode()))
    tmp.replace(dest)
    print('Updated text; all challenge variants preserved.')
    sys.exit(0)
tasks=[
 [('press','هشت مُهر',70,'هر مُهر یک حرف انگلیسی دارد که روی سطحش دیده نمی‌شود. شش حرف را به ترتیب برگهٔ سفارش از چپ به راست بنویس.','روی مُهر Inspect بزن. حرف را در ویژگی data-type پیدا کن.')],
 [('photos','چهار لحظه از یک شب',40,'همین چهار نشانه در کامنت‌های پست مسابقه آمده‌اند. عکس‌ها را از قدیمی‌ترین پیام تا جدیدترین انتخاب کن.',album_hint),
  ('diary','حاشیهٔ دفتر',60,'هر عدد جای یک حرف در متن خاطره است. از اولین حرف با ۱ بشمار و فاصله و نشانه‌گذاری را کنار بگذار. به ترتیب عددها از چپ، چهار حرف را کنار هم بنویس.','برای دیدن شمارهٔ حروف روی واژه‌های خاطره بزن.')],
 [('fal','حاشیهٔ فال',100,'مینا شمارهٔ ده‌رقمی پرونده را در صفحهٔ فال پنهان کرده. هر واژه یک رقم و نشانی واژهٔ بعدی را دارد. شماره را با صفرهای اولش بفرست.','در صفحهٔ فال View Page Source را بزن. از start آغاز کن. اول data-digit را بخوان و بعد به data-next برو.')],
 [('code','سه جعبهٔ تحویل‌نشده',150,report_prompt,'شناسه‌های ورود و تحویل را در دو مجموعه بگذار. تفاضل آن‌ها را مرتب کن.')],
 [('frames','قاب‌های گمشده',70,frames_prompt,'در Network مرورگر درخواست بازیابی را باز کن. در Response Headers به X-Frame-Order نگاه کن.'),
  ('beam','چاپ با نور',100,'برای هدایت نور، فرمان‌ها را کنار هم بچین. همهٔ ستاره‌ها باید روشن شوند و مسیر روی خانهٔ ماه تمام شود. به دیوار یا بیرون صفحه نرو.','مسیر را به چند خط راست تقسیم کن. برای چند گام پیاپی از تکرار استفاده کن. روی آینه باید جهت را برگردانی.')],
 [('tiles','تکه‌های سنگ',90,'نُه قطعه را جابه‌جا کن و بچرخان. روی هر درز، دو حرف یکسان باید روبه‌روی هم باشند. لبه‌های خالی رو به بیرون‌اند. ورودی سبز در سمت چپِ خانهٔ بالا و خروجی طلایی در سمت راستِ خانهٔ پایین قرار دارد.','از قطعهٔ ورودی شروع کن. هر حرف روی دو لبه تکرار شده و مشخص می‌کند کدام دو قطعه کنار هم‌اند.'),
  ('relic','ردّ پنج نشانه',100,'از ورودی سبز، راه روی سنگ را تا خروجی دنبال کن. فقط نشانه‌هایی را که روی پنج یادگار داخل کیف دیده‌ای، به ترتیب مسیر انتخاب کن.','کیف را باز کن و پنج نشانه را روی کتیبه پیدا کن. ترتیب حرکت روی سنگ مهم است، نه ترتیب گرفتن یادگارها.')],
 [('clocks','نُه ساعت',70,'همهٔ عقربه‌ها را به ساعت ۱۲ برسان. با هر لمس، عقربهٔ همان ساعت و همسایه‌های افقی و عمودی‌اش یک ربع‌دور ساعت‌گرد می‌چرخند. تعداد حرکت محدود است.','اثر حرکت‌ها به ترتیبشان وابسته نیست. چهار بار زدن یک خانه اثری ندارد. از گوشه‌ها شروع کن و به ساعت‌های مشترک دقت کن.'),
  ('radio','صدای مینا',60,'رمز نهفته در فایل صوتی را به ترتیب وارد کن.','فایل را در یک ویرایشگر صوتی بررسی کن. شمارهٔ کنار # جای ساعت است.'),
  ('dial','آخرین عقربه',90,dial_prompt,'در هر حرکت فقط یک جهت مجاز است. اگر بیشتر از مقدار لازم حرکت کردی، همان حرکت را لغو کن.')]]

def new_photo():
    entry='امشب مادربزرگ برای اولین بار به خوابگاه ما آمد. برف روی شال سرخش نشسته بود و یک انار بزرگ در دست داشت. تا نشست، برق رفت. شمع را توی یک استکان گذاشتیم و دورش جمع شدیم. نوبت فال من که رسید، چراغ‌ها روشن شدند. مادربزرگ گفت ساعتت خوابیده، مینا. روی همهٔ گوشی‌ها هنوز یک دقیقه به نیمه‌شب بود. آن شب روی نشانک دیوان حافظ یک کلمه نوشتم تا یادم بماند کدام فال مال من بود.'
    word=words.pop()
    chars=list(''.join(re.findall('[آ-ی]',entry))[:99])
    # Match the PHP and JS letter-only convention.
    chars=[c for c in entry if c.isalpha()][:99]
    nums=[]
    for ch in word:
        i=r.choice([j for j,c in enumerate(chars) if c==ch])
        nums.append(f'{i+1:02}');chars[i]=''
    photos=[[i,nums[i],icons[i]] for i in range(4)]
    r.shuffle(photos)
    return [({'gate':comment,'photos':photos},''.join(nums)),({'entry':entry,'numbers':nums},word)]

def fal():
    ids=r.sample(range(100,1000),27)
    route=r.sample(ids,len(ids))
    data={n:(route[(j+1)%27],r.choice(digits)) for j,n in enumerate(route)}
    raw=f'<!-- start={route[0]} ; hops=10 -->\n'+''.join(f'<span id="w{i}" data-next="{data[i][0]}" data-digit="{data[i][1]}">{w}</span>\n' for i,w in zip(ids,poem))
    return [({'raw':raw},''.join(data[n][1] for n in route[:10]))]

def code():
    ids=r.sample(range(1000,10000),95)
    rows=[f'{i} IN' for i in ids]+[f'{i} OUT' for i in ids[3:]]
    rows+=r.choices(rows,k=45);r.shuffle(rows)
    return [({'input':str(len(rows))+'\n'+'\n'.join(rows)+'\n'},'-'.join(map(str,sorted(ids[:3]))))]

def dark():
    order=pick('12345678',6)
    # Four alternating segments with a mandatory reflection on the second corner.
    x,y=r.choice([0,5]),r.choice([0,5])
    dx,dy=(1 if x==0 else -1),(1 if y==0 else -1)
    points=[6*y+x];free=set(points)
    for i in range(4):
        length=r.randint(2,3) if i<2 else 5-abs((x if i==2 else y)-(points[0]%6 if i==2 else points[0]//6))
        for _ in range(length):
            if i%2:y+=dy
            else:x+=dx
            free.add(6*y+x)
        points.append(6*y+x)
    p=dict(start=points[0],direction=1 if dx>0 else 3,stars=points[1:4],mirror=points[2],
           goal=points[-1],walls=r.sample(sorted(set(range(36))-free),11),limit=7)
    return [({'order':order,'frames':pick('❄✦☀☂☕♫✿♜',8)},order),(p,'BEAM')]

def stones():
    # Random Hamiltonian route through the 3x3 slab, with five artifact positions.
    routes=[[0,1,2,5,4,3,6,7,8],[0,3,6,7,4,1,2,5,8]]
    path=r.choice(routes)
    edges=[['']*4 for _ in range(9)]
    codes=list(pick(letters,12))
    for i in range(9):
        if i%3!=2:edges[i][1]=edges[i+1][3]=codes.pop()
        if i<6:edges[i][2]=edges[i+3][0]=codes.pop()
    edges[0][3]='▶';edges[8][1]='◆'
    tiles=[];answer=[]
    slots=r.sample(range(9),9)
    land=r.sample(range(9),9)
    for i,edge in enumerate(edges):
        t=r.randrange(4)
        n=path.index(i)
        road=[3 if i==0 else [-3,1,3,-1].index(path[n-1]-i),
              1 if i==8 else [-3,1,3,-1].index(path[n+1]-i)]
        tiles.append(dict(edges=edge[t:]+edge[:t],road=[(a-t)%4 for a in road],mark=land[i]))
        answer.append(str(slots.index(i))+str(t))
    order=''.join(str(land[i]) for i in path if land[i]<5)
    return [({'tiles':[tiles[i] for i in slots]},''.join(answer)),({'order':order},order)]

def sunrise():
    taps=[0]*9
    while sum(taps)<13:
        i=r.randrange(9)
        if taps[i]<3:taps[i]+=1
    grid=[-sum(taps[j] for j in range(9) if abs(i%3-j%3)+abs(i//3-j//3)<=1)%4 for i in range(9)]
    radio=pick(digits,9);order=pick('123456789',6)
    wheel=pick(digits,10)
    legend={c:[r.randrange(10),r.choice([-1,1])] for c in 'ABCDEFGHIJKLMNOPQRSTUVWXYZ'+digits}
    pos=legend[comment[0]][0]
    moves=[pos]
    answer=''
    for c,n in zip(comment[1:],poster):
        step=legend[c][1]*int(n);moves.append(step)
        pos=(pos+step)%10;answer+=wheel[pos]
    return [({'grid':grid,'limit':13},'CLOCKS'),({'digits':radio,'order':list(order)},''.join(radio[int(i)-1] for i in order)),
            ({'digits':wheel,'legend':legend,'moves':moves},answer)]

def press():
    strip=pick('12345678',6);marks=pick(letters,8)
    return [({'letters':marks,'order':list(strip),'gate':poster},''.join(marks[int(i)-1] for i in strip))]

words=(root/'config/diary-words.txt').read_text(encoding='utf-8-sig').split()
assert len(set(words))==len(words)==20
r.shuffle(words)
tables={k:[] for k in ['events','missions','challenges','mission_variant_groups','challenge_variants']}
tables['events']=[dict(id=1,title='YALDA.exe',description='YALDA / Mina v2',starts_at='2026-12-01 00:00:00',
    ends_at='2026-12-02 00:00:00',timezone='Asia/Tehran',status='draft',registration_open=0)]
answers={}
for m,(title,cost,artifact,captions) in enumerate(story,1):
    qs=tasks[m-1]
    tables['missions'].append(dict(id=m,event_id=1,title=title,slug=f'mina-{m}',story='\n'.join(captions),
        sort_order=m,max_points=sum(q[2] for q in qs),hint_cost=cost,artifact=artifact))
    for j,(kind,label,points,prompt,hint) in enumerate(qs,1):
        tables['challenges'].append(dict(id=m*10+j,mission_id=m,code=f'M{m}C{j}',title=label,prompt=prompt,
            challenge_type='trail',answer_type='text',normalization_mode='case_insensitive',
            points=points,sort_order=j))
    for v in range(1,21):
        group=m*100+v
        tables['mission_variant_groups'].append(dict(id=group,mission_id=m,code=f'V{v:02}'))
        pairs=[press,new_photo,fal,code,dark,stones,sunrise][m-1]()
        for j,(p,answer) in enumerate(pairs,1):
            kind,_,_,_,hint=qs[j-1]
            p.update(kind=kind,stage=m,part=j,parts=len(qs))
            vid=group*10+j
            tables['challenge_variants'].append(dict(id=vid,challenge_id=m*10+j,variant_group_id=group,
                code=f'V{v:02}-C{j}',payload_json=json.dumps(p,ensure_ascii=False),options_json=None,hint=hint))
            answers[str(vid)]=answer
assert len(answers)==240
dest.write_bytes(box.encrypt(json.dumps(dict(version=2,tables=tables,answers=answers),ensure_ascii=False).encode()))
print('Created 240 encrypted v2 challenges.')
