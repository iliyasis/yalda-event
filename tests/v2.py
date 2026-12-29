"""Local fixture only. Run against disposable app on 18084, using v2 Docker DB."""
import concurrent.futures as cf
import json, os, re, secrets, subprocess, time
from pathlib import Path
import requests
from nacl.secret import SecretBox
from bs4 import BeautifulSoup

url='http://127.0.0.1:18084'
database=os.getenv('MINA_TEST_DB','yalda')
assert database in ('yalda','mina_ui_check','mina_archive_check')
def db(sql):
    return subprocess.check_output(['docker','exec','yalda-v2-db-1','sh','-c',
        'MYSQL_PWD="$MYSQL_PASSWORD" mysql --default-character-set=utf8mb4 -N -u"$MYSQL_USER" '+database+' -e "$1"','test',sql],encoding='utf8').strip()

def html(r):
    r.raise_for_status()
    return BeautifulSoup(r.content,'html.parser',from_encoding='utf-8')

def api(s,path,**args):
    r=s.post(url+'/api/'+path+'.php',json=args,timeout=20)
    if not r.ok:raise ValueError(path,r.status_code,r.text[:220])
    return r.json()

def auth(student,code):
    s=requests.Session()
    def token():
        s.headers['X-CSRF-Token']=html(s.get(url+'/login.php')).select_one('meta[name=csrf]')['content']
    token()
    s.headers['X-CSRF-Token']=api(s,'login',student_number=student,recovery_code=code)['csrf']
    for data in [{'group':'m' if int(student)%2==0 else 'f'},{'start':'1'}]:
        r=s.post(url+'/login.php',data=data)
        r.raise_for_status()
    assert 'scene-next' in r.text
    return s

def task(s,m):
    for i,_ in enumerate(stories[m]):
        r=api(s,'story',mid=m,action='story',step=i)
        assert r['step']==i+1 and r['caption']==next(iter(stories[m][i+1:]),None)
        if i==0:assert api(s,'story',mid=m,action='story',step=i)==r
    return get(s,m)
def get(s,m):
    r=s.get(url+'/api/get-mission.php?id='+str(m),timeout=30)
    if not r.ok:raise ValueError(r.text[:220])
    return r.json()['challenges'][0]['payload']

def clocks(g):
    for a in range(64):
        x=[a%4,a//4%4,a//16]
        for i in range(6):
            x.append((-g[i]-sum(x[j] for j in range(len(x)) if abs(j%3-i%3)+abs(j//3-i//3)<=1))%4)
        if sum(x)<=13 and all((v+sum(x[j] for j in range(9) if abs(j%3-i%3)+abs(j//3-i//3)<=1))%4==0 for i,v in enumerate(g)):
            return [j for j,n in enumerate(x) for _ in range(n)]
    raise AssertionError('clocks')

def solve(s,m,group,first):
    for j in range(1,parts[m]+1):
        vid=group*10+j
        p=payload[vid];a=data['answers'][str(vid)]
        kind=p['kind'];cid=m*10+j
        current=first if j==1 else get(s,m)
        assert current['kind']==kind
        if 'gate' in p:
            assert set(current)=={'kind','locked','links'}
            current=api(s,'trail',code=p['gate'],with_mission=True)['mission']['challenges'][0]['payload']
            assert current==get(s,m) and not current.get('locked')
        if cid==11:
            for cost in [15,0]:
                assert api(s,'use-hint',mission_id=m,challenge_id=cid,cost=15)['penalty']==cost
        moves=[]
        if kind=='code':
            assert current['input']==p['input'] and 'drafts' not in current
            assert not api(s,'submit-answer',challenge_id=cid,answer='0000-0000-0000')['correct']
            a=a.replace('-',' – ').translate(str.maketrans('0123456789','۰۱۲۳۴۵۶۷۸۹'))
        if kind=='photos':moves=sorted(range(4),key=lambda i:p['photos'][i][0])
        if kind=='fal':assert s.get(url+'/fal.php').text.count('data-digit')==27
        if kind=='frames':moves=list(map(int,s.get(url+'/api/trail.php').headers['X-Frame-Order'].split('-')))
        if kind=='beam':
            pts=[p['start'],*p['stars'],p['goal']]
            turn='R' if pts[0] in [0,35] else 'L'
            moves=['F'+str(abs(pts[i+1]-pts[i])//(6 if i%2 else 1)) for i in range(4)]
            moves=[moves[0],turn,moves[1],'M',moves[2],turn,moves[3]]
        if kind=='tiles':moves=[list(map(int,a[i:i+2])) for i in range(0,18,2)]
        if kind=='relic':
            ids=[t['mark'] for t in payload[vid-1]['tiles']]
            moves=[ids.index(int(v)) for v in a]
        if kind=='clocks':moves=clocks(p['grid'])
        if kind=='radio':
            assert s.get(url+'/api/trail.php').content[:4]==b'RIFF'
            moves=list(map(int,p['order']))
        if kind=='dial':moves=p['moves']
        r=api(s,'submit-answer',challenge_id=cid,answer=a if not moves else '',moves=moves,next_part=True)
        assert r['correct'],(kind,vid)
        if j<parts[m]:assert r['next']['challenges'][0]['payload']['part']==j+1
        else:assert 'next' not in r
    return r['score']

data=json.loads(SecretBox(bytes.fromhex(Path('config/game.key').read_text().strip())).decrypt(Path('database/game-data.enc').read_bytes()))
payload={v['id']:json.loads(v['payload_json']) for v in data['tables']['challenge_variants']}
stories={m['id']:m['story'].splitlines() for m in data['tables']['missions']}
parts={m:payload[m*1000+11]['parts'] for m in stories}
admin=requests.Session()
token=html(admin.get(url+'/admin/login.php')).select_one('[name=_csrf]')['value']
password=Path(os.getenv('MINA_TEST_ADMIN','database/generated/admin-v2.txt')).read_text().split()[-1]
admin.post(url+'/admin/login.php',data=dict(_csrf=token,username='admin',password=password)).raise_for_status()
def manage(**kw):
    return html(admin.post(url+'/admin/',data=dict(_csrf=token,**kw)))
prefix='990'+secrets.token_hex(4)
prefix=str(int(prefix,16))
accounts=[]
assert db('SELECT COUNT(*) FROM participants')=='0','Use a clean local test DB'
try:
    for i in range(40):
        student=prefix+str(i)
        note=manage(action='create',student=student).select_one('[role=status]').text
        code=re.search('[a-f0-9]{16}$',note)
        assert code,note
        accounts.append((student,code[0]))
    with cf.ThreadPoolExecutor(40) as pool:
        start=time.monotonic()
        sessions=list(pool.map(lambda x:auth(*x),accounts))
        names=json.loads(subprocess.check_output(['docker','exec','mina-test','php','-r',
            '$root=is_dir("/srv/contest/yalda-private")?"/srv/contest/yalda-private":getcwd();echo json_encode(require $root."/includes/names.php");']))
        players=db('SELECT student_number,nickname FROM participants').splitlines()
        assert len(players)==40
        for row in players:
            student,nickname=row.split('\t')
            assert nickname in names['m' if int(student)%2==0 else 'f']
        print('40 logins + names + starts:',round(time.monotonic()-start,2),'sec')
        s=sessions[0]
        t=db("SELECT started_at FROM participants WHERE student_number='"+accounts[0][0]+"'")
        api(s,'logout',logout=True)
        sessions[0]=auth(*accounts[0])
        assert t==db("SELECT started_at FROM participants WHERE student_number='"+accounts[0][0]+"'")
        assert sessions[0].get(url+'/api/get-mission.php?id=1').status_code==403
        assert sessions[0].get(url+'/api/activity.php').status_code==404
        assert sessions[0].get(url+'/api/code.php').status_code==404
        assert not html(sessions[0].get(url+'/story.php')).select('.chapter-text')
        for m in stories:
            start=time.monotonic()
            first=list(pool.map(lambda s:task(s,m),sessions))
            if m==1:
                assert sessions[0].get(url+'/api/extra.php').status_code==405
                assert api(sessions[0],'extra',check=True)=={'ok':True}
            review=html(sessions[0].get(url+'/story.php?chapter=8'))
            assert len(review.select('.chapters a'))==m
            assert [p.text for p in review.select('.chapter-text p')]==stories[m]
            assert all(stories[n][0] not in review.text for n in stories if n>m)
            if m==7:
                assert sessions[0].post(url+'/api/submit-answer.php',json=dict(challenge_id=71,answer='CLOCKS')).status_code==403
            groups=dict(x.split() for x in db(f'SELECT student_number,variant_group_id FROM participants JOIN mission_progress ON participants.id=participant_id WHERE mission_id={m}').splitlines())
            assert len(set(groups.values()))==20 and all(list(groups.values()).count(g)==2 for g in groups.values()),m
            scores=list(pool.map(lambda i:solve(sessions[i],m,int(groups[accounts[i][0]]),first[i]),range(40)))
            print('mission',m,'score',scores[0],'seconds',round(time.monotonic()-start,2))
            rows=admin.get(url+'/api/get-leaderboard.php').json()['rows']
            assert len(rows)==40 and all((r['duration'] is None)==(m<7) for r in rows)
            assert all(r['stage']==(f"{m+1} · "+data['tables']['missions'][m]['title'] if m<7 else None) and int(r['score'])==scores[0] for r in rows)
    assert scores==[985]*40
    assert 'id="dawn"' in sessions[0].get(url+'/game.php').text
    api(sessions[0],'story',action='dawn')
    assert 'id="dawn"' not in sessions[0].get(url+'/game.php').text
    assert len(html(sessions[0].get(url+'/story.php?chapter=1')).select('.chapter-text p'))==len(stories[1])
    print('passed')
finally:
    db(f"DELETE FROM participants WHERE student_number LIKE '{prefix}%'")
