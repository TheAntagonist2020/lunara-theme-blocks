'use strict';
/*
 * Browser contract for the edition shell (edition-2027/header.php and
 * footer.php with assets/css/lunara-edition-base.css), and for the script
 * that keeps an administrator inside the edition preview (inc/edition.php).
 *
 * - At 320, 390, 768 and 1440 px the header shows one search control. A
 *   visitor can see it and touch it, and its box is 44 by 44 px or more.
 * - Every link of the header and the footer is 44 by 44 px or more.
 * - No text of the shell is smaller than 13 px. The page has no sideways scroll.
 * - The first Tab stop is the skip link, and it comes into view.
 * - The preview script adds the parameter to links of the same site only.
 *
 * The fixture renders the real PHP files. Run: node tests/edition-shell-browser-runtime.js
 */
const assert=require('node:assert/strict'),fs=require('node:fs'),path=require('node:path'),{execFileSync}=require('node:child_process'),{chromium}=require('playwright-core');
const root=path.resolve(__dirname,'..');
const fixture=JSON.parse(execFileSync('php',[path.join(__dirname,'edition-shell-browser-fixture.php')],{encoding:'utf8',maxBuffer:1<<26}));
const executablePath=process.env.LUNARA_BROWSER_EXECUTABLE||['C:/Program Files/Google/Chrome/Application/chrome.exe','C:/Program Files (x86)/Microsoft/Edge/Application/msedge.exe','/usr/bin/chromium','/usr/bin/chromium-browser','/usr/bin/google-chrome'].find(fs.existsSync);
const home=new URL(fixture.home),themePath=new URL(fixture.theme_uri).pathname+'/';
let checks=0;
function check(value,message){++checks;assert.ok(value,message);}

// The page, the theme files from this repository, and nothing else.
async function install(page,documents){
 await page.route('**/*',route=>{
  const url=new URL(route.request().url());
  if(url.origin!==home.origin)return route.abort();
  if(Object.hasOwn(documents,url.pathname))return route.fulfill({contentType:'text/html',body:documents[url.pathname]});
  if(url.pathname.startsWith(themePath)){
   const file=path.join(root,url.pathname.slice(themePath.length));
   if(file.startsWith(root+path.sep)&&fs.existsSync(file))return route.fulfill({contentType:file.endsWith('.css')?'text/css':'text/javascript',body:fs.readFileSync(file)});
  }
  return route.abort();
 });
}

(async()=>{
 check(fs.existsSync(path.join(root,'assets/css/lunara-edition-base.css')),'The base stylesheet of the edition exists');
 const browser=await chromium.launch({headless:true,executablePath});
 try{
  for(const width of [320,390,768,1440]){
   const context=await browser.newContext({viewport:{width,height:900}});
   const page=await context.newPage();page.setDefaultTimeout(6000);
   const errors=[];page.on('pageerror',error=>errors.push(String(error)));
   await install(page,{'/contact/':fixture.html});
   await page.goto(fixture.home+'contact/');
   const at=' at '+width+' px';
   const shell=await page.evaluate(()=>{
    const seen=element=>{const box=element.getBoundingClientRect(),style=getComputedStyle(element);return box.width>0&&box.height>0&&style.visibility==='visible'&&style.display!=='none';};
    const measure=element=>{const box=element.getBoundingClientRect();const hit=document.elementFromPoint(box.left+box.width/2,box.top+box.height/2);return {name:(element.textContent||'').trim()||element.getAttribute('aria-label')||'',width:box.width,height:box.height,left:box.left,right:box.right,touch:!!hit&&(hit===element||element.contains(hit))};};
    const links=selector=>[...document.querySelectorAll(selector)].filter(seen).map(measure);
    const text=[...document.querySelectorAll('body > header *, body > footer *')].filter(element=>seen(element)&&[...element.childNodes].some(node=>node.nodeType===3&&node.textContent.trim()));
    return {
     openers:links('body > header [data-lunara-search-open]'),
     hidden:[...document.querySelectorAll('body > header a')].filter(element=>!seen(element)).length,
     header:links('body > header a'),
     footer:links('body > footer a'),
     smallest:Math.min(...text.map(element=>parseFloat(getComputedStyle(element).fontSize))),
     pageWidth:document.documentElement.scrollWidth,
     viewWidth:document.documentElement.clientWidth,
    };
   });
   check(shell.openers.length===1,'The header shows one search control'+at);
   check(shell.openers[0].width>=44&&shell.openers[0].height>=44,'The search control is 44 by 44 px or more'+at);
   check(shell.openers[0].touch,'A visitor can touch the search control'+at);
   check(shell.openers[0].name!=='','The search control has a name'+at);
   check(shell.hidden===0,'The header hides no link'+at);
   check(shell.header.length>=3&&shell.footer.length>=3,'The header and the footer print their links'+at);
   for(const link of [...shell.header,...shell.footer]){
    check(link.width>=44&&link.height>=44,'The link "'+link.name+'" is 44 by 44 px or more'+at);
    check(link.left>=0&&link.right<=shell.viewWidth+0.5,'The link "'+link.name+'" is inside the page'+at);
   }
   check(shell.smallest>=13,'No text of the shell is smaller than 13 px'+at);
   check(shell.pageWidth<=shell.viewWidth,'The page has no sideways scroll'+at);
   await page.keyboard.press('Tab');
   check(await page.evaluate(()=>document.activeElement.getAttribute('href'))==='#main','The first Tab stop is the skip link'+at);
   // The skip link slides in. Wait until it is in view.
   const inView=await page.waitForFunction(()=>{const box=document.activeElement.getBoundingClientRect();return box.top>=0&&box.left>=0&&box.height>=44&&box.width>=44;}).then(()=>true,()=>false);
   check(inView,'The skip link comes into view with focus, 44 by 44 px or more'+at);
   check(errors.length===0,'The edition page runs without a script error'+at+': '+errors.join(' | '));
   await context.close();
  }

  // The administrator preview: the script keeps same-site links inside the preview.
  const key=fixture.preview_key,value=fixture.preview_value,other='https://other.test';
  const links={
   site:'/reviews/',
   query:'/journal/?page=2',
   kept:'/about/?'+key+'=classic',
   admin:'/wp-admin/index.php',
   login:'/wp-login.php',
   rest:'/wp-json/wp/v2/posts',
   studio:'/?lunara_site_studio_instance=abc',
   outside:other+'/reviews/',
   hash:'#main',
  };
  const anchors=Object.entries(links).map(([id,href])=>'<a id="'+id+'" href="'+href+'">'+id+'</a>').join('');
  const preview='<!doctype html><html><head><meta charset="utf-8"></head><body><div id="wpadminbar"><a id="bar" href="/contact/">bar</a></div><main id="main">'+anchors+'</main>'+fixture.preview_script+'</body></html>';
  check(fixture.preview_script.includes('<script'),'An administrator preview prints the preview script');
  const context=await browser.newContext({viewport:{width:1024,height:768}});
  const page=await context.newPage();page.setDefaultTimeout(6000);
  const errors=[];page.on('pageerror',error=>errors.push(String(error)));
  await install(page,{'/contact/':preview});
  await page.goto(fixture.home+'contact/?'+key+'='+value);
  const read=()=>page.evaluate(()=>Object.fromEntries([...document.querySelectorAll('a[id]')].map(a=>[a.id,a.getAttribute('href')])));
  const param=href=>new URL(href,fixture.home).searchParams.get(key);
  let hrefs=await read();
  check(param(hrefs.site)===value,'A link to the same site gets the preview parameter');
  check(param(hrefs.query)===value&&new URL(hrefs.query,fixture.home).searchParams.get('page')==='2','A link with a query string keeps it and gets the parameter');
  check(param(hrefs.kept)==='classic','A link that already has the parameter keeps its value');
  for(const id of ['admin','login','rest','studio','outside','hash','bar'])check(hrefs[id]===(id==='bar'?'/contact/':links[id]),'The script leaves this link as it is: '+id);
  // A link that arrives later gets the parameter when the visitor uses it.
  await page.evaluate(()=>{const a=document.createElement('a');a.id='late';a.href='/debrief/';a.textContent='late';a.addEventListener('click',event=>event.preventDefault());document.querySelector('main').append(a);const b=document.createElement('a');b.id='late-outside';b.href='https://other.test/x';b.textContent='late outside';b.addEventListener('click',event=>event.preventDefault());document.querySelector('main').append(b);});
  await page.locator('#late').click();await page.locator('#late-outside').click();
  hrefs=await read();
  check(param(hrefs.late)===value,'A link that is added later gets the parameter on a click');
  check(hrefs['late-outside']==='https://other.test/x','A later link to another site stays as it is');
  check(errors.length===0,'The preview script runs without an error: '+errors.join(' | '));
  await context.close();
 }finally{await browser.close();}
 console.log('Edition shell browser: '+checks+' checks passed.');
})().catch(error=>{console.error(error);process.exit(1);});
