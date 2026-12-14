// Cupons em destaque (página inicial e calendário). Cada visita mostra os próximos 4 da lista.
window.CUPONS=[
  ["Hidratação","Liquidz","ELTON"],
  ["Tênis de corrida","Corra Barato","ELTON"],
  ["Provas de trail","Indomit","ELTON10"],
  ["Roupa de tecnologia","Insider","ELTONRIBEIRO"],
  ["Energia na prova","Bananinha Paraibuna","BPELTON15"],
  ["Equipamento de trail","Azteq","ELTON"],
  ["Relógio GPS","Coros","ELTON"],
  ["Tênis de trail","NNormal · Wildrun","ELTON"],
  ["Loja de esportes","Centauro","ERBM"],
  ["Óculos esportivo","Baixa Pace","ELTON10"],
  ["Suas fotos de prova","Foto PBR","ELTON10"],
  ["Tênis de corrida","361° Brasil","ELTON10"],
  ["Acessórios de treino","Fiber","ELTON"],
  ["Calçados outdoor","Macboot","BARIATRICO"]];
(function(){
  var L=window.CUPONS,i;
  try{i=parseInt(localStorage.getItem("cupom-vez"),10)}catch(e){}
  if(!(i>=0))i=Math.floor(Math.random()*L.length);
  try{localStorage.setItem("cupom-vez",String((i+4)%L.length))}catch(e){}
  window.CUPOM_INICIO=i;
  function copiar(b){
    var t=b.querySelector("i"),ok=function(){t.textContent="Copiado!";setTimeout(function(){t.textContent="toque pra copiar"},1500)};
    if(navigator.clipboard)navigator.clipboard.writeText(b.dataset.c).then(ok,function(){t.textContent="Copie o código acima"});
  }
  document.querySelectorAll("[data-destaques]").forEach(function(el){
    for(var k=0;k<4;k++){
      var c=L[(i+k)%L.length],b=document.createElement("button");
      b.type="button";b.className="code";b.dataset.c=c[2];
      b.innerHTML="<span></span><b></b><i>toque pra copiar</i>";
      b.querySelector("span").textContent=c[1]+" · "+c[0];
      b.querySelector("b").textContent=c[2];
      b.onclick=function(){copiar(this)};
      el.appendChild(b);
    }
  });
})();
