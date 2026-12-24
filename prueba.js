const {webkit,chromium,devices}=require('playwright');let mal=0;const ok=(n,b)=>{console.log((b?'ok ':'FALLA ')+n);if(!b)mal++};
(async()=>{const casos=[['iphone',webkit,'iPhone 14','/registro?desde=prueba-iphone',false],['android',chromium,'Pixel 7','/r/LCP-00012',true]];
for(const [n,b,d,url,codigo] of casos){const br=await b.launch();const p=await (await br.newContext({...devices[d]})).newPage();
p.on('pageerror',e=>console.log(n,'pageerror',e.message.slice(0,150)));
await p.goto('http://127.0.0.1:8000'+url);
ok(n+' sin confirmar clave',await p.locator('#password_confirmation').count()===0);
ok(n+' código '+(codigo?'abierto':'recogido'),await p.locator('#codigo_asesor').isVisible()===codigo);
if(codigo) ok(n+' código puesto',await p.inputValue('#codigo_asesor')==='LCP-00012'); else {await p.locator('details.opcionales summary').click();ok(n+' abre al tocar',await p.locator('#codigo_asesor').isVisible());}
ok(n+' cómo nos conoció visible',await p.locator('#conocio').isVisible());
const llenar=async c=>{await p.fill('#name','Prueba '+n);await p.fill('#email',n+'@example.com');await p.fill('#telefono','3001234567');await p.fill('#password',c);
for(const s of ['departamento','ciudad']){await p.waitForTimeout(700);const e=p.locator(`select[name=${s}]:not([disabled])`);if(await e.count())await e.first().evaluate((x,v)=>{const o=[...x.options].find(o=>o.value===v)||[...x.options].find(o=>o.value);x.value=o.value;x.dispatchEvent(new Event('change',{bubbles:true}))},s==='departamento'?'Nariño':'Pasto');else await p.locator(`[name=${s}]:not([disabled])`).first().fill('Pasto');}
await p.locator('input[name=acepto]').evaluate(x=>{x.checked=true});await p.waitForTimeout(2300);await Promise.all([p.waitForNavigation({timeout:20000}).catch(e=>console.log('nav',e.message.slice(0,80))),p.locator('main button[type=submit]').click()]);};
await llenar('corta');ok(n+' clave corta avisa',(await p.locator('.alert').first().innerText().catch(()=>''))+''!=='' && p.url().includes('registro'));console.log(await p.locator('.alert').first().innerText().catch(()=>'-'));
await llenar('clavesegura1');console.log(n,p.url(),(await p.title()));ok(n+' queda registrado',p.url().includes('bienvenida'));if(!p.url().includes('bienvenida'))console.log((await p.locator('body').innerText()).slice(0,700));
await br.close();}
process.exit(mal?1:0)})();
