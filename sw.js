// Faz o site abrir sem sinal. Com internet, páginas e dados vêm sempre da rede primeiro,
// então publicar provas ou cupons novos não exige mexer aqui.
// Se este arquivo mudar, aumente o ?v= em /app/app.js (a CDN guarda .js por 7 dias).
const CACHE="bm-v1";
const BASE=["/","/calendario/","/cupons/"];
const EXTRA=["/calendario/provas.json","/calendario/br-uf.json","/calendario/world-50m.json",
  "/destaques.js","/app/app.js?v=1","/marca/marca.css","/marca/logo.webp","/marca/icone.svg","/parcerias/paraty.webp","/app/icone-192.png",
  "https://cdnjs.cloudflare.com/ajax/libs/d3/7.9.0/d3.min.js",
  "https://cdnjs.cloudflare.com/ajax/libs/topojson/3.0.2/topojson.min.js"];
const FONTES="https://fonts.googleapis.com/css2?family=Archivo:wdth,wght@62..125,400..900&family=IBM+Plex+Mono:wght@400;500;600&display=swap";
const CDN=["cdnjs.cloudflare.com","fonts.googleapis.com","fonts.gstatic.com"];

async function guardaFontes(c){
  const r=await fetch(FONTES,{mode:"cors"});if(!r.ok)return;
  const css=await r.clone().text();await c.put(FONTES,r);
  const urls=new Set([...css.matchAll(/\/\* latin \*\/[^}]*?url\(([^)]+)\)/g)].map(m=>m[1]));
  await Promise.allSettled([...urls].map(u=>c.add(new Request(u,{mode:"cors"}))));
}
self.addEventListener("install",e=>{
  self.skipWaiting();
  e.waitUntil(caches.open(CACHE).then(async c=>{
    await c.addAll(BASE.map(u=>new Request(u,{cache:"reload"})));
    await Promise.allSettled([...EXTRA.map(u=>c.add(new Request(u,{mode:"cors",cache:"no-cache"}))),guardaFontes(c)]);
  }));
});
self.addEventListener("activate",e=>e.waitUntil((async()=>{
  for(const k of await caches.keys())if(k.startsWith("bm-")&&k!==CACHE)await caches.delete(k);
  await self.clients.claim();
})()));

const guarda=async(req,r)=>{if(r.ok&&!r.redirected)await (await caches.open(CACHE)).put(req,r)};
const SEM_SINAL=`<!DOCTYPE html><html lang="pt-BR"><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Sem sinal</title><body style="margin:0;padding:48px 24px;background:#171513;color:#f3eee6;font:18px/1.5 Arial,sans-serif"><h1 style="color:#e2691e">Sem sinal</h1><p>Esta página precisa de internet. O calendário e os cupons abrem mesmo assim.</p><p><a style="color:#f3eee6" href="/calendario/">Calendário</a> &nbsp; <a style="color:#f3eee6" href="/cupons/">Cupons</a></p>`;

// Rede primeiro. Se ela falhar ou passar de 4 s, usa a última versão salva.
async function redePrimeiro(e){
  const req=e.request,nav=req.mode==="navigate";
  const rede=fetch(nav?req:new Request(req,{cache:"no-cache"}));
  e.waitUntil(rede.then(r=>guarda(req,r.clone())).catch(()=>{}));
  const salvo=await caches.match(req,{ignoreSearch:nav});
  try{
    if(!salvo)return await rede;
    const r=await Promise.race([rede,new Promise((_,x)=>setTimeout(()=>x(new Error("lento")),4000))]);
    return r.status>=500?salvo:r;
  }catch(_){
    if(salvo)return salvo;
    if(nav)return new Response(SEM_SINAL,{status:503,headers:{"Content-Type":"text/html;charset=utf-8"}});
    return Response.error();
  }
}
// Fontes, imagens e bibliotecas: usa o salvo e atualiza por trás.
async function salvoPrimeiro(e){
  const salvo=await caches.match(e.request);
  const rede=fetch(e.request).then(r=>{const c=r.clone();e.waitUntil(guarda(e.request,c).catch(()=>{}));return r});
  if(salvo){e.waitUntil(rede.catch(()=>{}));return salvo}
  return rede;
}
self.addEventListener("fetch",e=>{
  const req=e.request;if(req.method!=="GET")return;
  const u=new URL(req.url);
  if(u.origin!==location.origin){if(CDN.includes(u.hostname))e.respondWith(salvoPrimeiro(e));return}
  if(u.pathname.startsWith("/numeros")||/\.(php|pdf)$/.test(u.pathname))return;
  e.respondWith(req.destination==="image"||req.destination==="font"?salvoPrimeiro(e):redePrimeiro(e));
});
