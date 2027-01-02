// Versão instalável: registro do modo sem sinal, botão "Instalar" e contagem anônima (/c.php, só totais por dia).
(function(){
  var ua=navigator.userAgent;
  var ios=/iPhone|iPad|iPod/.test(ua)||(/Macintosh/.test(ua)&&navigator.maxTouchPoints>1);
  var android=/Android/.test(ua);
  var dentroDeApp=/Instagram|FBAN|FBAV|FB_IAB|TikTok|musical_ly|BytedanceWebview/i.test(ua);
  var noApp=matchMedia("(display-mode: standalone)").matches||navigator.standalone===true;
  function ler(s,k){try{return s.getItem(k)}catch(e){return null}}
  function por(s,k,v){try{s.setItem(k,v)}catch(e){}}

  if("serviceWorker" in navigator)addEventListener("load",function(){navigator.serviceWorker.register("/sw.js?v=2").catch(function(){})});

  /* ---------- contagem ---------- */
  function conta(e,k){
    try{var d=new URLSearchParams();d.set("e",e);d.set("k",String(k||"").replace(/\s+/g," ").trim().slice(0,90));
      if(!navigator.sendBeacon||!navigator.sendBeacon("/c.php",d))fetch("/c.php",{method:"POST",body:d,keepalive:true}).catch(function(){})}catch(x){}
  }
  if(!ler(sessionStorage,"bm-visita")){por(sessionStorage,"bm-visita","1");conta("abertura",noApp?"app":"navegador")}
  if(noApp&&ios&&!ler(localStorage,"bm-instalado")){por(localStorage,"bm-instalado","1");conta("instalacao","iphone")}

  function txt(el){return el?el.textContent.trim():""}
  document.addEventListener("click",function(ev){
    var t=ev.target.closest&&ev.target.closest("button,a");if(!t)return;
    var nome;
    if(t.matches("button.code"))nome=txt(t.querySelector("span")).replace(/ · [^·]*$/,"")+" ("+t.dataset.c+")";
    else if(t.matches("button.copy"))nome=txt(t.closest(".tk").querySelector(".name"))+" ("+t.dataset.code+")";
    else if(t.matches(".cupom button")){
      var r=t.closest(".race"),p=t.closest(".promo");
      nome=(r?txt(r.querySelector("h3")):p?txt(p.querySelector("strong")).replace(/^.*?: /,""):"")+" ("+t.dataset.c+")";
    }
    if(nome)return conta("cupom",nome);
    if(t.matches("a.insc"))conta("prova",txt(t.closest(".race").querySelector("h3")));
  });

  // No app, as páginas do próprio site abrem na mesma janela.
  if(noApp)document.querySelectorAll('a[href^="/"][target]').forEach(function(a){a.removeAttribute("target")});

  /* ---------- instalar ---------- */
  var pedido=null,botoes=[];
  function css(){
    var s=document.createElement("style");
    s.textContent=".bm-inst{font:inherit;color:inherit;background:none;text-align:left;cursor:pointer;width:100%}"+
    ".btn.bm-inst{width:auto;font:700 14px Archivo,Arial,sans-serif}"+
    ".bm-dlg{border:0;padding:24px;width:min(420px,calc(100vw - 32px));margin:auto;background:#171513;color:#f3eee6;font:400 17px/1.5 Archivo,Arial,sans-serif}"+
    ".bm-dlg::backdrop{background:rgba(0,0,0,.6)}.bm-dlg h2{margin:0 0 12px;font:850 28px/1 Archivo,Arial,sans-serif;font-stretch:68%;text-transform:uppercase;color:#e2691e}"+
    ".bm-dlg ol{margin:0 0 18px;padding-left:22px}.bm-dlg li{margin:8px 0}.bm-dlg p{margin:0 0 14px}"+
    ".bm-dlg a,.bm-dlg button{display:block;width:100%;box-sizing:border-box;margin-top:10px;padding:12px;border:2px solid #f3eee6;background:none;color:#f3eee6;font:700 16px Archivo,Arial,sans-serif;text-align:center;text-decoration:none;cursor:pointer}"+
    ".bm-dlg a{background:#e2691e;border-color:#e2691e;color:#171513}"+
    ".bm-off{position:fixed;left:0;right:0;bottom:0;z-index:30;padding:10px 16px calc(10px + env(safe-area-inset-bottom,0px));background:#e2691e;color:#171513;font:600 14px/1.4 Archivo,Arial,sans-serif;text-align:center}";
    document.head.appendChild(s);
  }
  css();
  function ajuda(){
    var h,extra="";
    if(dentroDeApp){
      h="<p>Você está no navegador de dentro de outro app, e ele não deixa instalar.</p><ol><li>Toque nos três pontinhos, no canto da tela.</li><li>Escolha <b>Abrir no navegador</b>"+(ios?" ou <b>Abrir no Safari</b>":"")+".</li><li>Na página que abrir, toque de novo em <b>Instalar</b>.</li></ol>";
      if(android)extra='<a href="intent://'+location.host+'/#Intent;scheme=https;package=com.android.chrome;end">Abrir no Chrome</a>';
    }else if(ios)h="<ol><li>Toque em <b>Compartilhar</b>, o quadrado com a seta para cima. Se não aparecer, ele está nos três pontinhos.</li><li>Role e escolha <b>Adicionar à Tela de Início</b>.</li><li>Confirme em <b>Adicionar</b>.</li></ol>";
    else h="<ol><li>Abra o menu do navegador, nos três pontinhos.</li><li>Escolha <b>Instalar app</b> ou <b>Adicionar à tela inicial</b>.</li></ol>";
    var d=document.createElement("dialog");d.className="bm-dlg";
    d.innerHTML="<h2>Instale no celular</h2>"+h+extra+'<button type="button">Fechar</button>';
    d.querySelector("button").onclick=function(){d.close()};
    d.addEventListener("click",function(e){if(e.target===d)d.close()});
    d.addEventListener("close",function(){d.remove()});
    document.body.appendChild(d);if(d.showModal)d.showModal();else d.setAttribute("open","");
  }
  function instalar(){
    if(!pedido)return ajuda();
    var p=pedido;pedido=null;p.prompt();
    p.userChoice.then(function(r){if(r.outcome==="accepted")esconde()}).catch(function(){});
  }
  function esconde(){botoes.forEach(function(b){b.remove()});botoes=[]}
  function mostra(){
    if(noApp||botoes.length)return;
    document.querySelectorAll("[data-instalar]").forEach(function(el){
      var b=document.createElement("button");b.type="button";
      var ic='<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><rect x="6" y="2" width="12" height="20" rx="2"/><path d="M12 7v8M9 12l3 3 3-3"/></svg>';
      if(el.dataset.instalar==="inicio"){b.className="lk bm-inst";b.innerHTML=ic+'<div><strong class="t">Instale o Calendário</strong><span>Calendário e cupons no celular, até sem sinal</span></div><span class="arr" aria-hidden="true">+</span>'}
      else if(el.dataset.instalar==="cupons"){b.className="cal bm-inst";b.innerHTML=ic+'<div><strong>Instale o app</strong><span>Cupons e calendário no celular, até sem sinal</span></div><span class="arr" aria-hidden="true">+</span>'}
      else{b.className="btn ghost bm-inst";b.innerHTML=ic+"Instalar no celular"}
      b.onclick=instalar;el.replaceWith(b);botoes.push(b);
    });
  }
  addEventListener("beforeinstallprompt",function(e){e.preventDefault();pedido=e;mostra()});
  addEventListener("appinstalled",function(){
    if(!ler(localStorage,"bm-instalado"))conta("instalacao",android?"android":"computador");
    por(localStorage,"bm-instalado","1");esconde();
  });
  // No celular o botão aparece sempre (com o passo a passo). No computador, só se o navegador permitir instalar.
  if((ios||android)&&!ler(localStorage,"bm-instalado"))mostra();

  /* ---------- aviso sem sinal ---------- */
  var av;
  function sinal(){
    if(navigator.onLine){if(av){av.remove();av=null}return}
    if(!av){av=document.createElement("div");av.className="bm-off";av.setAttribute("role","status");av.textContent="Sem sinal: você está vendo a última versão salva.";document.body.appendChild(av)}
  }
  addEventListener("online",sinal);addEventListener("offline",sinal);sinal();
})();
