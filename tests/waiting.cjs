const {chromium}=require('playwright-core');
const assert=require('node:assert/strict');
const {execFileSync}=require('node:child_process');
const base='http://127.0.0.1:18084';
const database=process.env.MINA_TEST_DB||'mina_ui_check';
assert.ok(['mina_ui_check','mina_archive_check'].includes(database));
function setEvent(status,seconds){
  execFileSync('docker',['exec','yalda-v2-db-1','sh','-c',
    `MYSQL_PWD="$MYSQL_PASSWORD" mysql -uyalda ${database} -e "$1"`,'test',
    `UPDATE events SET status='${status}',starts_at=UTC_TIMESTAMP()+INTERVAL ${seconds} SECOND,ends_at=UTC_TIMESTAMP()+INTERVAL 4 DAY`]);
}
(async()=>{
  const browser=await chromium.launch({channel:'chrome',args:['--disable-gpu']});
  try{
    const page=await browser.newPage();
    const errors=[];
    page.on('pageerror',e=>errors.push(e.message));
    setEvent('draft',0);
    await page.goto(base);
    assert.equal(await page.locator('#countdown').isVisible(),false);
    setEvent('scheduled',190000);
    await page.goto(base+'/login.php');
    assert.equal(page.url(),base+'/');
    assert.equal(await page.locator('.unit b').first().textContent(),'۰۲');
    await page.locator('.excerpts p').nth(1).waitFor({timeout:11000});
    await page.click('#motion');
    await page.locator('.letter').click();
    assert.ok(await page.locator('#hint-letter').isVisible());
    await page.keyboard.press('Escape');
    for(const [width,height] of [[320,568],[375,812],[768,1024],[1280,800]]){
      await page.setViewportSize({width,height});
      assert.ok(await page.evaluate(()=>document.body.scrollWidth<=innerWidth));
      if(width===1280||width===375)await page.screenshot({path:`${process.env.MINA_TEST_OUTPUT||'dist/event-v2'}/preview-${width}.png`,fullPage:true});
    }
    setEvent('paused',0);
    await page.reload();
    assert.equal(await page.getAttribute('body','data-phase'),'paused');
    setEvent('finished',0);
    await page.reload();
    assert.equal(page.url(),base+'/leaderboard.php');
    setEvent('scheduled',5);
    await page.goto(base);
    await page.locator('#launch').waitFor({timeout:9000});
    await page.locator('.hero-actions').waitFor({timeout:5000});
    assert.deepEqual(errors,[]);
    console.log('Waiting room, slides, clues, pause, finish and scheduled launch passed.');
  }finally{await browser.close()}
})().catch(err=>{console.error(err);process.exitCode=1});
