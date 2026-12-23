// Use a disposable test app on 18084. Requires playwright-core and Chrome.
const {chromium}=require('playwright-core');
const {execFileSync}=require('node:child_process');
const assert=require('node:assert/strict');
const crypto=require('node:crypto');
const base='http://127.0.0.1:18084';
const php=code=>execFileSync('docker',['exec','-i','mina-test','php'],{
  input:`<?php require 'includes/bootstrap.php'; if(db()->query('SELECT DATABASE()')->fetchColumn()!=='mina_ui_check')exit(1); ${code}`,
  encoding:'utf8'
});
const student='99'+crypto.randomInt(10000000,99999999),password=crypto.randomBytes(10).toString('hex');
const {pid,gate,stories}=JSON.parse(php(`
  write_db("INSERT INTO participants(event_id,student_number,full_name,nickname,recovery_hash) VALUES(1,?,'',?,?)",['${student}','#${student}',password_hash('${password}',PASSWORD_DEFAULT)]);
  $id=(int)db()->lastInsertId();
  write_db("INSERT INTO mission_progress(participant_id,mission_id,status) SELECT ?,id,IF(sort_order=1,'available','locked') FROM missions",[$id]);
  $s=file_get_contents('database/game-data.enc');
  $v=json_decode(sodium_crypto_secretbox_open(substr($s,24),substr($s,0,24),hex2bin(trim(file_get_contents('config/game.key')))),true);
  echo json_encode(['pid'=>$id,'gate'=>json_decode($v['tables']['challenge_variants'][0]['payload_json'],true)['gate'],'stories'=>array_map(fn($m)=>captions($m['story']),$v['tables']['missions'])]);
`));
async function run(){
  const browser=await chromium.launch({channel:'chrome',headless:true});
  try{
    const context=await browser.newContext({viewport:{width:1366,height:768}});
    const page=await context.newPage();
    page.setDefaultTimeout(5000);
    const errors=[],timings={};
    page.on('pageerror',err=>errors.push(err.message));
    page.on('request',req=>{if(!req.url().startsWith(base))errors.push(req.url())});
    async function measure(name,selector,ready){
      const start=performance.now();
      await page.locator(selector).click();
      await page.locator(ready).waitFor();
      (timings[name]??=[]).push(Math.round(performance.now()-start));
    }
    async function login(ready){
      await page.fill('[name=student_number]',student);
      await page.fill('[name=recovery_code]',password);
      await measure('login','#login button',ready);
    }
    await page.goto(base+'/login.php');
    await login('[name=group][value=f]');
    await measure('name','[name=group][value=f]','[name=start]');
    await measure('start','[name=start]','#scene-next');
    for(let m=1;m<=stories.length;m++){
      if(m>2){
        php(`write_db("UPDATE mission_progress SET status=CASE WHEN mission_id<? THEN 'completed' WHEN mission_id=? THEN 'available' ELSE 'locked' END WHERE participant_id=?", [${m},${m},${pid}]);`);
        await page.goto(base+'/game.php');
      }
      const lines=stories[m-1];
      for(let i=0;i<lines.length;i++){
        await page.locator('#scene-next:enabled').waitFor();
        assert.equal(await page.textContent('.scene-subtitle'),lines[i]);
        for(const [width,height] of [[320,480],[667,320],[1366,768]]){
          await page.setViewportSize({width,height});
          const ok=await page.evaluate(async()=>{
            await document.fonts.ready;
            const el=document.querySelector('.scene-subtitle'),r=el.getBoundingClientRect();
            return r.top+scrollY>=0&&r.left>=0&&r.right<=innerWidth+1&&el.scrollHeight<=el.clientHeight+1&&
              document.querySelector('#scene-break').getBoundingClientRect().bottom+scrollY<=document.documentElement.scrollHeight+1;
          });
          assert.ok(ok,`clipped: ${m}/${i}/${width}`);
        }
        if(i+1<lines.length)await measure('caption','#scene-next',`.scene-progress[data-step="${i+1}"]`);
      }
      await measure('mission','#scene-next',m<=2?'#gate-key':'.challenge-card');
      assert.equal(await page.locator('.question-intro').evaluate(el=>getComputedStyle(el).userSelect),'none');
      if(m===4){
        assert.ok(await page.locator('#lock-answer').isEditable());
        assert.equal(await page.locator('.report').evaluate(el=>getComputedStyle(el).userSelect),'text');
        const [download]=await Promise.all([page.waitForEvent('download'),page.click('a[download]')]);
        assert.equal(download.suggestedFilename(),'yalda-report.txt');
        const review=await page.context().newPage();
        await review.goto(base+'/story.php');
        assert.equal(await review.locator('.chapters a').count(),4);
        await review.locator('.chapters a').first().click();
        assert.equal(await review.locator('.chapter-text p').first().textContent(),stories[0][0]);
        await review.goto(base+'/leaderboard.php');
        await review.locator('tbody tr').first().waitFor();
        assert.ok((await review.textContent('tbody')).includes('انار گمشده'));
        await review.close();
      }
      if(m===1){
        await page.fill('#gate-key',gate);
        await measure('unlock','.gate button','.stamps');
        const answer=await page.evaluate(()=>document.querySelector('.tape').textContent.match(/\d/g).map(n=>document.querySelectorAll('.stamp')[n-1].dataset.type).join(''));
        await page.fill('#lock-answer','WRONG');
        await measure('wrong','form button','.result.error');
        await page.fill('#lock-answer',answer);
        await measure('correct','form button','#scene-next');
        await measure('logout','#scene-break','#login');
        await login('#scene-next');
      }
    }
    assert.deepEqual(errors,[]);
    console.log('Verified all captions in 3 viewport sizes; no external requests. Click to visible result (ms):',timings);
  }finally{await browser.close()}
}
run().catch(e=>{console.error(e);process.exitCode=1}).finally(()=>php(`write_db('DELETE FROM participants WHERE id=? AND student_number=?',[${pid},'${student}']);`));
