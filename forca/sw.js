// Faz o app abrir sem sinal. Página sempre da rede primeiro: publicar um index.html novo já atualiza.
const C="forca-v1",BASE=["./","logo.webp","icone.svg","icone-192.png","manifest.json"];
const FONTE="https://fonts.googleapis.com/css2?family=Archivo:wdth,wght@62..125,400..900&family=IBM+Plex+Mono:wght@400;500;600&display=swap";
self.addEventListener("install",e=>{self.skipWaiting();e.waitUntil(caches.open(C).then(async c=>{
  await c.addAll(BASE.map(u=>new Request(u,{cache:"reload"})));
  try{const r=await fetch(FONTE,{mode:"cors"}),t=await r.clone().text();await c.put(FONTE,r);
    await Promise.allSettled([...t.matchAll(/\/\* latin \*\/[^}]*?url\(([^)]+)\)/g)].map(m=>c.add(new Request(m[1],{mode:"cors"}))))}catch(_){}
}))});
self.addEventListener("activate",e=>e.waitUntil((async()=>{for(const k of await caches.keys())if(k.startsWith("forca-")&&k!==C)await caches.delete(k);await self.clients.claim()})()));
const guarda=async(q,r)=>{if(r.ok&&!r.redirected)await(await caches.open(C)).put(q,r)};
async function rede(e){
  const nav=e.request.mode==="navigate",f=fetch(e.request);e.waitUntil(f.then(r=>guarda(nav?"./":e.request,r.clone())).catch(()=>{}));
  const s=await(await caches.open(C)).match(nav?"./":e.request);if(!s)return f;
  try{const r=await Promise.race([f,new Promise((_,x)=>setTimeout(()=>x(Error("lento")),4000))]);return r.status>=500?s:r}catch(_){return s}
}
async function salvo(e){const c=await caches.open(C),s=await c.match(e.request);if(s)return s;const r=await fetch(e.request);e.waitUntil(guarda(e.request,r.clone()).catch(()=>{}));return r}
self.addEventListener("fetch",e=>{
  if(e.request.method!=="GET")return;const u=new URL(e.request.url);
  if(u.origin===location.origin)e.respondWith(rede(e));
  else if(/^fonts\.g(oogleapis|static)\.com$/.test(u.hostname))e.respondWith(salvo(e));
});
