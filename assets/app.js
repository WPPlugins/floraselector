// Centralized visitor-language climate terminology. Keep numerical climate data untouched.
const tbpaClimateI18n = {
 sv:['Klimatprofil fastställd','Region','Profil','Medeltemperatur','Lägsta uppmätta dygnsmedeltemperatur','Högsta uppmätta dygnsmedeltemperatur','Nederbörd','Medelvindhastighet','Klimatvärdena kunde tillfälligt inte hämtas. Platsen har identifierats.','Klimatvärdena är för närvarande inte tillgängliga. Platsen har identifierats.','Källa','Referensperiod','Fullständiga växtklimatdata utgör 35 % av växtpoängen.','klimatdata','av slutpoängen'],
 nb:['Klimaprofil fastsatt','Region','Profil','Gjennomsnittstemperatur','Laveste målte døgnmiddeltemperatur','Høyeste målte døgnmiddeltemperatur','Nedbør','Gjennomsnittlig vindhastighet','Klimaverdiene kunne ikke hentes midlertidig. Stedet er identifisert.','Klimaverdiene er ikke tilgjengelige for øyeblikket. Stedet er identifisert.','Kilde','Referanseperiode','Fullstendige planteklimadata utgjør 35 % av planteskåren.','klimadata','av sluttskåren'],
 da:['Klimaprofil fastlagt','Region','Profil','Gennemsnitstemperatur','Laveste målte døgnmiddeltemperatur','Højeste målte døgnmiddeltemperatur','Nedbør','Gennemsnitlig vindhastighed','Klimaværdierne kunne midlertidigt ikke hentes. Placeringen er fundet.','Klimaværdierne er i øjeblikket ikke tilgængelige. Placeringen er fundet.','Kilde','Referenceperiode','Fuldstændige planteklimadata udgør 35 % af plantescoren.','klimadata','af den endelige score'],
 es:['Perfil climático determinado','Región','Perfil','Temperatura media','Media diaria mínima registrada','Media diaria máxima registrada','Precipitación','Velocidad media del viento','No se han podido obtener temporalmente los datos climáticos. Se ha identificado la ubicación.','Los datos climáticos no están disponibles actualmente. Se ha identificado la ubicación.','Fuente','Período de referencia','Los datos climáticos completos de la planta representan el 35 % de su puntuación.','datos climáticos','de la puntuación final']
};
function tbpaClimateTerm(index, fallback){
 const lang=(window.TBPA_DATA && TBPA_DATA.language)||'nl';
 return (tbpaClimateI18n[lang] && tbpaClimateI18n[lang][index]) || tbpaTranslateTextValue(fallback);
}

function tbpaI18n(key, fallback) {
  try {
    if (window.TBPA_DATA && TBPA_DATA.i18n && TBPA_DATA.i18n[key]) return TBPA_DATA.i18n[key];
  } catch (e) {}
  return fallback || key;
}



function tbpaR(key, fallback) {
  try { if (window.TBPA_DATA && TBPA_DATA.rendererI18n && TBPA_DATA.rendererI18n[key]) return TBPA_DATA.rendererI18n[key]; } catch(e) {}
  return fallback || key;
}
function tbpaPlantCountLabel(count) {
  const n=parseInt(count,10)||0;
  return n+" "+tbpaR(n===1?"plant":"plants", n===1?"plant":"plants");
}
function tbpaTranslateDirection(value) {
  const m={'noord':'north','north':'north','noordoost':'northeast','northeast':'northeast','oost':'east','east':'east','zuidoost':'southeast','southeast':'southeast','zuid':'south','south':'south','zuidwest':'southwest','southwest':'southwest','west':'west','noordwest':'northwest','northwest':'northwest'};
  const k=m[String(value||'').trim().toLowerCase()]; return k?tbpaR(k,value):value;
}


function tbpaSafetyScalarStatus(value) {
  const v=String(value==null?"":value).trim().toLowerCase();
  if (v==="toxic" || v==="giftig") return "toxic";
  if (v==="caution" || v==="voorzichtig") return "caution";
  if (v==="safe" || v==="veilig") return "safe";
  return "unknown";
}

function tbpaPlantSafetyMessage(plant) {
  if (!plant) return tbpaR("safetyInfoUnknown","Safety information for this plant is not yet fully known.");

  let dog="unknown", cat="unknown", child=tbpaSafetyScalarStatus(plant.child_safety);
  const ps=plant.pet_safety;

  if (ps && typeof ps==="object" && !Array.isArray(ps)) {
    dog=tbpaSafetyScalarStatus(ps.dog);
    cat=tbpaSafetyScalarStatus(ps.cat);
  } else {
    dog=cat=tbpaSafetyScalarStatus(ps);
  }

  // The bundled registry uses the same status for dogs and cats. If they ever
  // differ, use the strongest status for the combined pet warning.
  const rank={unknown:0,safe:1,caution:2,toxic:3};
  const pet=rank[dog]>=rank[cat]?dog:cat;

  if (pet==="toxic" && child==="toxic") return tbpaR("safetyDogsCatsToxicChildrenToxic","Toxic to dogs, cats and young children if ingested.");
  if (pet==="toxic" && child==="caution") return tbpaR("safetyDogsCatsToxicChildrenCaution","Toxic to dogs and cats. Use caution around young children.");
  if (pet==="toxic" && child==="unknown") return tbpaR("safetyDogsCatsToxicChildrenUnknown","Toxic to dogs and cats. Safety information for young children is not yet fully known.");
  if (pet==="unknown" && child==="toxic") return tbpaR("safetyDogsCatsUnknownChildrenToxic","Safety information for dogs and cats is not yet fully known. Toxic to young children if ingested.");
  if (pet==="unknown" && child==="caution") return tbpaR("safetyDogsCatsUnknownChildrenCaution","Safety information for dogs and cats is not yet fully known. Use caution around young children.");
  if (pet==="unknown" && child==="unknown") return tbpaR("safetyDogsCatsUnknownChildrenUnknown","Safety information for dogs, cats and young children is not yet fully known.");

  if (pet==="toxic") return tbpaR("safetyDogsCatsToxic","Toxic to dogs and cats.");
  if (pet==="caution") return tbpaR("safetyDogsCatsCaution","Use caution around dogs and cats.");
  if (child==="toxic") return tbpaR("safetyChildrenToxic","Toxic to young children if ingested.");
  if (child==="caution") return tbpaR("safetyChildrenCaution","Use caution around young children.");
  if (pet==="unknown") return tbpaR("safetyDogsCatsUnknown","Safety information for dogs and cats is not yet fully known.");
  if (child==="unknown") return tbpaR("safetyChildrenUnknown","Safety information for young children is not yet fully known.");

  return "";
}

function tbpaTranslateSafetySentence(value) {
  if (typeof value !== "string") return value;
  const raw=value.trim();
  const exact={
    "Veiligheidsinformatie voor deze plant is nog niet volledig bekend.":"safetyInfoUnknown",
    "Veiligheidsinformatie voor honden en katten is nog niet volledig bekend.":"safetyDogsCatsUnknown",
    "Veiligheidsinformatie voor kleine kinderen is nog niet volledig bekend.":"safetyChildrenUnknown",
    "Veiligheidsinformatie voor honden, katten en kleine kinderen is nog niet volledig bekend.":"safetyDogsCatsChildrenUnknown",
    "Veiligheidsinformatie voor honden en katten en kleine kinderen is nog niet volledig bekend.":"safetyDogsCatsChildrenUnknown",
    "Veiligheidsinformatie voor huisdieren en kleine kinderen is nog niet volledig bekend.":"safetyPetsChildrenUnknown",
    "Giftig voor honden en katten.":"safetyDogsCatsToxic",
    "Voorzichtig bij honden en katten.":"safetyDogsCatsCaution",
    "Giftig voor kleine kinderen bij inname.":"safetyChildrenToxic",
    "Voorzichtig bij kleine kinderen.":"safetyChildrenCaution",
    "Giftig voor honden en katten. Veiligheidsinformatie voor kleine kinderen is nog niet volledig bekend.":"safetyDogsCatsToxicChildrenUnknown",
    "Veiligheidsinformatie voor honden en katten is nog niet volledig bekend. Giftig voor kleine kinderen bij inname.":"safetyDogsCatsUnknownChildrenToxic",
    "Veiligheidsinformatie voor honden en katten is nog niet volledig bekend. Voorzichtig bij kleine kinderen.":"safetyDogsCatsUnknownChildrenCaution",
    "Giftig voor honden en katten. Voorzichtig bij kleine kinderen.":"safetyDogsCatsToxicChildrenCaution",
    "Giftig voor honden en katten en kleine kinderen bij inname.":"safetyDogsCatsToxicChildrenToxic"
  };
  return exact[raw] ? tbpaR(exact[raw],raw) : value;
}

function tbpaTranslateSafetyValue(value) {
  if (value === null || typeof value === "undefined") return tbpaR("unknownSafety","Unknown");
  const raw=String(value).trim();
  if (!raw) return tbpaR("unknownSafety","Unknown");
  const key=raw.toLowerCase();
  const map={
    "veilig": "safe", "safe": "safe", "geen bekend risico": "safetyNoKnownRisk", "no known risk": "safetyNoKnownRisk",
    "voorzichtig": "caution", "caution": "caution", "voorzichtig gebruiken": "safetyCaution",
    "giftig": "toxic", "toxic": "toxic", "giftig bij inname": "safetyToxicIfIngested", "toxic if ingested": "safetyToxicIfIngested",
    "onbekend": "unknownSafety", "unknown": "unknownSafety"
  };
  if (map[key]) return tbpaR(map[key],raw);
  return tbpaTranslateControlledValue(raw);
}

function tbpaTranslateControlledValue(value) {
  if(Array.isArray(value)) return value.map(tbpaTranslateControlledValue);
  if(typeof value!=='string') return value;
  const m={'groen':'green','green':'green','wit':'white','white':'white','geel':'yellow','yellow':'yellow','roze':'pink','pink':'pink','rood':'red','red':'red','paars':'purple','purple':'purple','blauw':'blue','blue':'blue','oranje':'orange','orange':'orange','zon':'sun','sun':'sun','halfschaduw':'partialShade','partial shade':'partialShade','schaduw':'shade','shade':'shade','droog':'dry','dry':'dry','gemiddeld':'average','average':'average','vochtig':'moist','moist':'moist','voorjaar':'spring','spring':'spring','zomer':'summer','summer':'summer','najaar':'autumn','autumn':'autumn','winter':'winter','laag':'low','low':'low','middel':'medium','medium':'medium','hoog':'high','high':'high','ja':'yes','yes':'yes','nee':'no','no':'no','onbekend':'unknown','unknown':'unknown'};
  const k=m[value.trim().toLowerCase()]; return k?tbpaR(k,value):tbpaTranslateDirection(value);
}

let tbpaDisplayPattern=null;
function tbpaTranslateDisplayFragments(value){
  if(typeof value!=='string'||!window.TBPA_DATA)return value;
  const map=TBPA_DATA.frontendPhrases||{};
  const trimmed=value.trim();
  if(Object.prototype.hasOwnProperty.call(map,trimmed))return value.replace(trimmed,map[trimmed]);
  if(!tbpaDisplayPattern){
    const escape=s=>s.replace(/[.*+?^${}()|[\]\\]/g,'\\$&');
    const sources=Object.keys(map).filter(Boolean).sort((a,b)=>b.length-a.length);
    const parts=sources.map(src=>(/^[\p{L}\p{N}_]/u.test(src)?'(?<![\\p{L}\\p{N}_])':'')+escape(src)+(/[\p{L}\p{N}_]$/u.test(src)?'(?![\\p{L}\\p{N}_])':''));
    tbpaDisplayPattern=new RegExp(parts.join('|'),'gu');
  }
  return value.replace(tbpaDisplayPattern,source=>map[source]||source);
}
function tbpaTranslateClimateRegion(value){return tbpaTranslateDisplayFragments(value);}
function tbpaTranslateClimateText(value){return tbpaTranslateDisplayFragments(value);}

function tbpaTranslateDynamicSentence(value) {
  if (typeof value !== 'string') return value;
  let s=value;
  s=s.replace(/([·•]\s*)(Noord|Noordoost|Oost|Zuidoost|Zuid|Zuidwest|West|Noordwest)(\s*[·•])/gi,function(_,a,d,b){
    return a+tbpaTranslateDirection(d)+b;
  });
  s=s.replace(/\b(\d+)\s+geschikte\s+planten\b/gi,function(_,n){
    return n+' '+tbpaR(Number(n)===1?'suitablePlant':'suitablePlants','suitable plants');
  });
  return tbpaTranslateControlledValue(s);
}

function tbpaTranslateTextValue(value) {
  if(!value || !window.TBPA_DATA)return value;
  const raw=String(value),map=TBPA_DATA.frontendPhrases||{},trimmed=raw.trim();
  if(Object.prototype.hasOwnProperty.call(map,trimmed))return raw.replace(trimmed,map[trimmed]);
  const safety=tbpaTranslateSafetySentence(raw);
  if(safety!==raw)return safety;
  const dynamic=tbpaTranslateDynamicSentence(raw);
  if(dynamic!==raw)return dynamic;
  return tbpaTranslateDisplayFragments(raw);
}

function tbpaTranslateFrontend(root) {
  if (!root || !window.TBPA_DATA || TBPA_DATA.language === 'nl') return;
  const walker=document.createTreeWalker(root, NodeFilter.SHOW_TEXT);
  const nodes=[];
  while(walker.nextNode()) nodes.push(walker.currentNode);
  nodes.forEach(n=>{
    if(!n.parentElement || ['SCRIPT','STYLE','NOSCRIPT','TEXTAREA'].includes(n.parentElement.tagName)) return;
    if(n.parentElement.closest('[data-tbpa-localized],.tbpa-card h3,.tbpa-card > p,.tbpa-top20-option,.tbpa-combination-row')) return;
    const translated=tbpaTranslateTextValue(n.nodeValue);
    if(translated!==n.nodeValue) n.nodeValue=translated;
  });
  root.querySelectorAll && root.querySelectorAll('[placeholder],[title],[aria-label]').forEach(el=>{
    ['placeholder','title','aria-label'].forEach(attr=>{
      if(el.hasAttribute(attr)){
        const v=el.getAttribute(attr), t=tbpaTranslateTextValue(v);
        if(t!==v) el.setAttribute(attr,t);
      }
    });
  });
}

/* TBPA Engine Build: 1.3.86 — PDF includes selectable logo */
/* TBPA Engine Build: 1.3.67 — climate layer enabled, climate not yet used for scoring */
(function(){
"use strict";
const app=document.querySelector("[data-tbpa]"); if(!app)return;
const steps=[...app.querySelectorAll(".tbpa-step")], bar=app.querySelector(".tbpa-progress-bar");
let current=0, plants=[];
const form=()=>Object.fromEntries([...app.querySelectorAll("input,select")].map(x=>[x.name,x.value]));
function tbpaImageSlug(value){return String(value||"").normalize("NFKD").replace(/[\u0300-\u036f]/g,"").toLowerCase().replace(/&/g,"and").replace(/[^a-z0-9]+/g,"-").replace(/^-+|-+$/g,"");}
function tbpaCanonicalYesNo(value){
  if(typeof value==='boolean') return value?'Ja':'Nee';
  const v=String(value==null?'':value).trim().toLowerCase();
  return ['ja','yes','oui','sí','si','true','1'].includes(v)?'Ja':'Nee';
}
function tbpaFloweringLabel(plant){
  const labels=(window.TBPA_DATA && TBPA_DATA.monthNames)||[];
  let months=plant.flowering_months||[];
  if(!Array.isArray(months))months=String(months).split(/[,;\s]+/);
  months=[...new Set(months.map(Number).filter(n=>n>=1&&n<=12))].sort((a,b)=>a-b);
  if(months.length && labels.length===12){
    const runs=[];let first=months[0],last=first;
    months.slice(1).forEach(n=>{if(n===last+1){last=n;return;}runs.push(labels[first-1]+(last!==first?'–'+labels[last-1]:''));first=last=n;});
    runs.push(labels[first-1]+(last!==first?'–'+labels[last-1]:''));return runs.join(', ');
  }
  return tbpaTranslateTextValue(plant.flowering||tbpaR('unknown','Unknown'));
}
function tbpaNormalizePlant(p){
  if(!p||typeof p!=="object") return p;
  const q=Object.assign({},p);
  if(String(q.source||"").toLowerCase()!=="custom" && !q.is_custom) return q;
  const level=(v,d=2)=>{ if(Number.isFinite(Number(v)) && String(v).trim()!=="") return Number(v); const s=String(v||"").trim().toLowerCase(); if(["laag","schaduw"].includes(s))return 1; if(["gemiddeld","middel","halfschaduw","zon/halfschaduw"].includes(s))return 2; if(["hoog","volle zon","beschut"].includes(s))return 3; return d; };
  q.sun=level(q.sun,2); q.water=level(q.water,2); q.maintenance=level(q.maintenance,2); q.wind=level(q.wind,2);
  if(q.hardiness==null||q.hardiness==="") q.hardiness=q.winter_hardy||"";
  q.pot=tbpaCanonicalYesNo(q.pot);
  if(q.pollinators==null||q.pollinators==="") q.pollinators=(q.bee_friendly||q.butterfly_friendly)?'Ja':'Nee';
  if(q.edible==null||q.edible==="") q.edible='Nee';
  if(q.privacy==null||q.privacy==="") q.privacy='Nee';
  if(!Number.isFinite(Number(q.area)) || Number(q.area)<=0){const d=parseFloat(String(q.plant_distance||"").replace(",","."));q.area=d>0?Math.max(.05,(d/100)*(d/100)):1;}
  if(!q.height_category){const h=parseFloat(String(q.height||"").replace(",","."));q.height_category=h>=120?"hoog":(h>=50?"midden":"laag");}
  return q;
}
function tbpaPlantImageUrl(p){const key=String(p&&(p._tbpaSourceName||p.name)||"").trim().toLowerCase();const isCustom=String(p&&p.source||"").toLowerCase()==="custom"||!!(p&&p.is_custom);const custom=(TBPA_DATA.customImages||{})[key];const customBase=String(TBPA_DATA.customImageBaseUrl||"");const file=String(p&&p.image_file||"").trim();if(isCustom){if(custom&&custom.url)return String(custom.url);if(file&&customBase)return customBase+encodeURIComponent(file);if(p&&p.image_url)return String(p.image_url);if(p&&p.image)return String(p.image);}const masters=(TBPA_DATA.approvedImages||{});const master=String(masters[key]||"").trim();if(master)return master;if(p&&p.image_url)return String(p.image_url);if(custom&&custom.url)return String(custom.url);return file?(String(TBPA_DATA.plantImagesBaseUrl||"")+file):String(p&&p.image||"");}
function tbpaPlantImageHtml(p){const url=tbpaPlantImageUrl(p); const name=esc(p&&p.name||"Plant"); const key=String(p&&(p._tbpaSourceName||p.name)||"").trim().toLowerCase(); const c=(TBPA_DATA.customImages||{})[key]; const credit=c&&c.credit?`<div class="tbpa-image-credit">${esc(c.credit)}</div>`:""; return `<div class="tbpa-card-image-wrap"><img class="tbpa-plant-image" src="${esc(url)}" alt="${name}" loading="lazy" decoding="async" onerror="this.style.display='none';">${credit}</div>`;}
// Prefer the server-provided catalogue; fall back to the bundled catalogue if
// the localized payload is absent or invalid (e.g. a stale optimization cache).
const loadPlants = (async function(){
  const inline=TBPA_DATA && TBPA_DATA.plantsData;
  if(Array.isArray(inline) && inline.some(p=>p && typeof p==='object' && p.name)) return inline;
  const url=TBPA_DATA && TBPA_DATA.plantsUrl;
  if(!url) throw new Error('Missing FloraSelector plant catalogue URL');
  const response=await fetch(url,{credentials:'same-origin',cache:'no-store'});
  if(!response.ok) throw new Error('Plant data HTTP '+response.status);
  const data=await response.json();
  if(!Array.isArray(data) || !data.some(p=>p && typeof p==='object' && p.name)) throw new Error('Empty or invalid plant catalogue');
  return data;
})();
let tbpaPlantsReady=false, tbpaPlantsError=null;
const tbpaColors={
  en:{blue:"Blue",yellow:"Yellow",mixed:"Mixed",green:"Green",orange:"Orange",purple:"Purple",red:"Red",pink:"Pink",white:"White",silver:"Silver"},
  nl:{blue:"Blauw",yellow:"Geel",mixed:"Gemengd",green:"Groen",orange:"Oranje",purple:"Paars",red:"Rood",pink:"Roze",white:"Wit",silver:"Zilver"},
  de:{blue:"Blau",yellow:"Gelb",mixed:"Gemischt",green:"Grün",orange:"Orange",purple:"Violett",red:"Rot",pink:"Rosa",white:"Weiß",silver:"Silber"},
  fr:{blue:"Bleu",yellow:"Jaune",mixed:"Mélangé",green:"Vert",orange:"Orange",purple:"Violet",red:"Rouge",pink:"Rose",white:"Blanc",silver:"Argenté"},
  sv:{blue:"Blå",yellow:"Gul",mixed:"Blandade färger",green:"Grön",orange:"Orange",purple:"Lila",red:"Röd",pink:"Rosa",white:"Vit",silver:"Silver"},
  nb:{blue:"Blå",yellow:"Gul",mixed:"Blandede farger",green:"Grønn",orange:"Oransje",purple:"Lilla",red:"Rød",pink:"Rosa",white:"Hvit",silver:"Sølv"},
  da:{blue:"Blå",yellow:"Gul",mixed:"Blandede farver",green:"Grøn",orange:"Orange",purple:"Lilla",red:"Rød",pink:"Lyserød",white:"Hvid",silver:"Sølv"},
  es:{blue:"Azul",yellow:"Amarillo",mixed:"Mezcla de colores",green:"Verde",orange:"Naranja",purple:"Morado",red:"Rojo",pink:"Rosa",white:"Blanco",silver:"Plateado"}
};
function tbpaColorLabel(color){
 const aliases={blauw:"blue",geel:"yellow",gemengd:"mixed",groen:"green",oranje:"orange",paars:"purple",rood:"red",roze:"pink",wit:"white",zilver:"silver"};
 const key=String(color||"").trim().toLowerCase();
 const normalized=aliases[key]||key;
 const lang=String(TBPA_DATA.language||"en").toLowerCase().replace("-","_").split("_")[0];
 return (tbpaColors[lang]||tbpaColors.en)[normalized]||String(color||"");
}
const tbpaPlantsPromise=loadPlants.then(data=>{
  if(!Array.isArray(data))throw new Error("Invalid plant data");
  // A malformed individual translation must not disable all recommendations.
  plants=data.map((p,i)=>{
    if(!p || typeof p!=='object' || !p.name) return null;
    try {return tbpaPlantDisplayTranslation(tbpaNormalizePlant(p),i);}
    catch(error){console.warn('FloraSelector: plant translation skipped',p.name,error);return p;}
  }).filter(p=>p&&p.name);
  if(!plants.length) throw new Error('No usable plants in catalogue');
  const colors=[...new Set(data.map(p=>p.color).filter(Boolean))].sort();
  const sel=app.querySelector('[name="color"]');
  if(sel)colors.forEach(c=>{let o=document.createElement("option");o.value=c;o.textContent=tbpaColorLabel(c);sel.appendChild(o)});
  tbpaPlantsReady=true;
}).catch(e=>{tbpaPlantsError=e;console.error("FloraSelector: plant loading failed",e);});
function tbpaInsight(event,dimension,value){
  const cfg=TBPA_DATA.insights||{}; if(!cfg.enabled||!cfg.nonce) return;
  const body=new URLSearchParams({action:"tbpa_insights_track",nonce:cfg.nonce,event:String(event||"")});
  if(dimension) body.append("dimension",String(dimension)); if(value!==undefined&&value!==null) body.append("value",String(value));
  fetch(TBPA_DATA.ajaxUrl,{method:"POST",credentials:"same-origin",headers:{"Content-Type":"application/x-www-form-urlencoded;charset=UTF-8"},body:body.toString(),keepalive:true}).catch(()=>{});
}
let tbpaInsightsStarted=false;
function tbpaInsightStart(){if(tbpaInsightsStarted)return;tbpaInsightsStarted=true;tbpaInsight("selector_started");}
function show(i){current=i;steps.forEach((s,n)=>s.classList.toggle("is-active",n===i));bar.style.width=((i+1)/steps.length*100)+"%";window.scrollTo({top:app.offsetTop-20,behavior:"smooth"})}
app.querySelectorAll(".tbpa-next").forEach(b=>b.onclick=()=>{tbpaInsightStart();show(current+1)});
app.querySelectorAll(".tbpa-back").forEach(b=>b.onclick=()=>show(current-1));
const tbpaResultsButton=app.querySelector(".tbpa-results");
if(tbpaResultsButton){
 tbpaResultsButton.setAttribute("type","button");
 tbpaResultsButton.addEventListener("click",async function(e){
  e.preventDefault();
  if(tbpaResultsButton.disabled)return;
  tbpaResultsButton.disabled=true;
  let message=app.querySelector(".tbpa-results-error");
  if(!message){message=document.createElement("p");message.className="tbpa-results-error";message.setAttribute("role","alert");tbpaResultsButton.parentNode.appendChild(message);}
  message.textContent="";
  try{
   await tbpaPlantsPromise;
   if(tbpaPlantsError)throw tbpaPlantsError;
   if(!tbpaPlantsReady)throw new Error("Plant data not ready");
   tbpaInsightStart();
   // Keep rendering failures separate from catalogue-loading failures.
   render();
   show(3);
  }catch(error){
   console.error("FloraSelector: unable to show recommendations",error);
   // A previous load error should be visible in the browser console for diagnosis.
   const lang=String(TBPA_DATA.language||"en").toLowerCase().split(/[-_]/)[0];
   const messages={nl:"De aanbevelingen konden niet worden geladen. Vernieuw de pagina en probeer het opnieuw.",en:"Recommendations could not be loaded. Refresh the page and try again.",de:"Die Empfehlungen konnten nicht geladen werden. Laden Sie die Seite neu und versuchen Sie es erneut.",fr:"Impossible de charger les recommandations. Actualisez la page et réessayez.",sv:"Rekommendationerna kunde inte laddas. Uppdatera sidan och försök igen.",nb:"Anbefalingene kunne ikke lastes. Oppdater siden og prøv igjen.",da:"Anbefalingerne kunne ikke indlæses. Opdater siden, og prøv igen.",es:"No se pudieron cargar las recomendaciones. Actualiza la página e inténtalo de nuevo."};
   message.textContent=messages[lang]||messages.en;
  }finally{tbpaResultsButton.disabled=false;}
 });
}
app.querySelector(".tbpa-reset").onclick=()=>show(0);
app.addEventListener("click",e=>{const a=e.target.closest&&e.target.closest("a.tbpa-link.shop[data-tbpa-plant]");if(a)tbpaInsight("shop_click","plant",a.dataset.tbpaPlant||"");});

// v1.3.84 — PDF exports only the manually selected top-20 plants and includes quantities; flowering period omitted.
function directionSunValue(direction){
  const values={north:1.0,northeast:1.3,east:1.7,southeast:2.35,south:3.0,southwest:2.7,west:2.3,northwest:1.45};
  return values[direction]||2;
}
function suitability(a,b){
  const d=Math.abs(Number(a)-Number(b));
  if(d===0) return 1;
  if(d<=0.5) return 0.85;
  if(d<=1) return 0.55;
  return 0.15;
}

function tbpaSafetyAudienceLabels(formData){
  const labels=[];
  const pets=String(formData.pets||"").trim();
  const children=String(formData.children||"").trim();
  if(pets==="dog") labels.push(tbpaR("petsDogs","dogs"));
  else if(pets==="cat") labels.push(tbpaR("petsCats","cats"));
  else if(pets==="dog_cat") labels.push(tbpaR("petsDogsCats","dogs and cats"));
  else if(pets==="other") labels.push(tbpaR("petsOther","pets"));
  if(children==="yes") labels.push(tbpaR("youngChildren","young children"));
  return labels;
}

function tbpaSafetyJoinAudience(labels){
  if(!labels.length) return "";
  if(labels.length===1) return labels[0];
  const lang=(window.TBPA_DATA&&TBPA_DATA.language)||"en";
  const conjunction=({nl:" en ",en:" and ",fr:" et ",de:" und ",sv:" och ",nb:" og ",da:" og ",es:" y "})[lang]||" and ";
  return labels.slice(0,-1).join(", ")+conjunction+labels[labels.length-1];
}

function tbpaSafetyUnknownText(formData){
  const labels=tbpaSafetyAudienceLabels(formData);
  if(!labels.length) return "ℹ️ "+tbpaR("safetyInfoUnknown","Safety information for this plant is not yet fully known.");
  return "ℹ️ "+tbpaR("safetyUnknownFor","Safety information for %s is not yet fully known.").replace("%s",tbpaSafetyJoinAudience(labels));
}

function tbpaSafetyCautionText(formData){
  const labels=tbpaSafetyAudienceLabels(formData);
  if(!labels.length) return "⚠️ "+tbpaR("safetyCautionGeneric","Caution is recommended.");
  return "⚠️ "+tbpaR("safetyCautionFor","Caution is recommended for %s.").replace("%s",tbpaSafetyJoinAudience(labels));
}

function tbpaSafetyStatus(plant, formData){
  const pets=String(formData.pets||"").trim();
  const children=String(formData.children||"").trim();
  const ps=plant.pet_safety||{};
  const cs=String(plant.child_safety||"unknown").toLowerCase();

  const petValues=[];
  if(pets==="dog" || pets==="dog_cat") petValues.push(String(ps.dog||"unknown").toLowerCase());
  if(pets==="cat" || pets==="dog_cat") petValues.push(String(ps.cat||"unknown").toLowerCase());
  if(pets==="other") petValues.push(String(ps.other||"unknown").toLowerCase());

  const petToxic=petValues.includes("toxic");
  const petCaution=petValues.includes("caution");
  const petUnknown=petValues.includes("unknown");
  const childToxic=children==="yes" && cs==="toxic";
  const childCaution=children==="yes" && cs==="caution";
  const childUnknown=children==="yes" && cs==="unknown";

  if(petToxic || childToxic) return {status:"toxic",exclude:true};
  if(petCaution || childCaution) return {status:"caution",exclude:false};
  if(petUnknown || childUnknown) return {status:"unknown",exclude:false};
  return {status:"safe",exclude:false};
}

function floweringPreferenceScore(plant, preference){
  if(!preference || preference==="any") return 0;
  const months=Array.isArray(plant.flowering_months)
    ? plant.flowering_months.map(Number).filter(m=>m>=1 && m<=12)
    : [];
  if(!months.length) return 0;

  const groups={
    winter_spring:[1,2,3,4],
    spring:[3,4,5],
    summer:[6,7,8],
    autumn:[9,10,11],
    multiple:[1,2,3,4,5,6,7,8,9,10,11,12]
  };
  const wanted=groups[preference]||[];
  if(!wanted.length) return 0;

  const hits=months.filter(m=>wanted.includes(m)).length;
  if(preference==="multiple"){
    const seasons=new Set();
    months.forEach(m=>{
      if([1,2].includes(m)) seasons.add("winter");
      if([3,4,5].includes(m)) seasons.add("spring");
      if([6,7,8].includes(m)) seasons.add("summer");
      if([9,10,11].includes(m)) seasons.add("autumn");
      if(m===12) seasons.add("winter");
    });
    return seasons.size>=2 ? 8 : 0;
  }
  if(hits>=2) return 8;
  if(hits===1) return 4;
  return 0;
}

function score(p,f){
  // Existing suitability model remains the dominant component.
  let baseScore=100;
  const orientationSun=directionSunValue(f.direction);
  const requestedSun=Number(f.sun_pref)||2;
  const plantSun=Number(p.sun)||2;

  baseScore -= (1-suitability(plantSun,orientationSun))*28;
  baseScore -= (1-suitability(plantSun,requestedSun))*16;

  baseScore -= (1-suitability(p.water,f.water_pref))*16;
  const windTarget=f.wind_pref==="3"?3:f.wind_pref==="1"?1:2;
  baseScore -= (1-suitability(p.wind,windTarget))*9;
  if(f.ground==="pot"){
    if(tbpaCanonicalYesNo(p.pot)!=='Ja') baseScore-=12;
  }else if(tbpaCanonicalYesNo(p.pot)==='Ja'){
    baseScore-=4;
  }

  if(f.hardiness!=="any" && p.hardiness!==f.hardiness) baseScore-=8;
  baseScore -= (1-suitability(p.maintenance,f.maintenance_pref))*8;

  // Flowering preference is a light ranking signal, so it can improve
  // matching without overpowering standplaats, climate or safety.
  baseScore += floweringPreferenceScore(p,f.flowering_pref);

  if(f.pollinators && p.pollinators!==f.pollinators) baseScore-=8;
  if(f.pollinators && p.pollinators===f.pollinators){
    baseScore+=Math.min(2,p.pollinator_value||0);
  }
  if(f.edible && p.edible!==f.edible) baseScore-=7;
  if(f.privacy && p.privacy!==f.privacy) baseScore-=6;
  if(f.color && p.color!==f.color) baseScore-=5;

  if(f.wind_pref==="3" && Number(p.wind_sensitivity)===3) baseScore-=5;
  if(f.wind_pref==="3" && Number(p.wind_sensitivity)===1) baseScore+=2;

  baseScore=Math.max(1,Math.min(100,baseScore));

  // Climate is now part of the final score. 65% existing suitability +
  // 35% climate suitability, after a non-compensable winter-hardiness gate. If no climate has been determined, behavior
  // remains exactly as before.
  const climate=app._tbpaClimate;
  const climateScore=climate ? tbpaClimateTestScore(p,climate) : null;
  const climateGate=climate ? tbpaClimateHardinessGate(p,climate) : {status:"ok",exclude:false,cap:null};
  let finalScore=baseScore;
  if(Number.isFinite(climateScore)){
    finalScore=(baseScore*0.65)+(climateScore*0.35);
  }
  // Winter survival is not compensable by sun, soil or other preferences.
  if(Number.isFinite(climateGate.cap)) finalScore=Math.min(finalScore,climateGate.cap);

  const area=Number(f.length)*Number(f.width);
  const density=f.density==="1"?0.75:f.density==="3"?1.25:1;
  const plantArea=Number(String(p.area??"").replace(",","."))||1; const count=Math.max(1,Math.round(area/plantArea*density));

  const safety=tbpaSafetyStatus(p,f);
  return {
    score:Math.max(1,Math.min(100,Math.round(finalScore))),
    baseScore:Math.round(baseScore),
    climateScore:Number.isFinite(climateScore)?Math.round(climateScore):null,
    climateStatus:climateGate.status,
    climateExcluded:!!climateGate.exclude,
    climateCap:Number.isFinite(climateGate.cap)?climateGate.cap:null,
    count,
    safetyStatus:safety.status,
    safetyExcluded:safety.exclude
  };
}

function sunLabel(v){return v==1?tbpaI18n('shade', 'Shade'):v==2?tbpaI18n('partialShade', 'Partial shade'):tbpaI18n('sun', 'Sun')}
function shopUrl(template,name){
  return String(template||"").replace("{plant}",encodeURIComponent(name));
}
// Plant records are stored in the bundled database.
// plant information links but must never appear as selectable plant advice.


/* CLIMATE HARDINESS GATE START */
function tbpaClimateHardinessGate(plant, climate){
  if(!plant || !climate || (!Number.isFinite(Number(climate.hardiness_min_c)) && !Number.isFinite(Number(climate.temperature_min)))){
    return {status:"unknown",exclude:false,cap:null};
  }
  const minT=Number.isFinite(Number(climate.hardiness_min_c)) ? Number(climate.hardiness_min_c) : Number(climate.temperature_min);
  const wp=String(plant.winter_profile||"").trim().toLowerCase();
  const hardiness=String(plant.hardiness||"").trim().toLowerCase();
  const type=String(plant.type||plant.plant_category||"").trim().toLowerCase();
  if(!wp) return {status:"unknown",exclude:false,cap:null};

  // Conservative tolerance thresholds based on FloraSelector's existing
  // botanical winter-profile classes. These are screening limits, not a
  // claim that every cultivar has the same absolute minimum temperature.
  let limit=-15;
  if(wp.includes("zeer hoog")) limit=-37;
  else if(wp==="hoog" || wp.includes("hoog")) limit=-32;
  else if(wp.includes("streng")) limit=-29;
  else if(wp.includes("gematigd")) limit=-20;
  else if(wp.includes("laag")) limit=-15;
  else if(wp.includes("warm")) limit=-7;

  // Plants explicitly marked as requiring extra shelter are treated more
  // conservatively, irrespective of other positive climate factors.
  if(hardiness.includes("extra beschut")) limit=Math.max(limit,-7);

  const seasonal = type.includes("eenjarig") || type.includes("een-/tweejarig") ||
    type.includes("groente") ||
    ((type.includes("bol") || type.includes("kruid")) && wp.includes("warm") && hardiness.includes("extra beschut"));

  const deficit=limit-minT; // positive = local winter is colder than tolerance
  if(deficit<=0) return {status:"ok",exclude:false,cap:null,limit,minT};

  // Tender annual/seasonal plants can still be useful during the growing
  // season, but must never be presented as fully climate-hardy.
  if(seasonal){
    return {status:"seasonal",exclude:false,cap:deficit>6?68:74,limit,minT};
  }
  if(deficit<=3) return {status:"borderline",exclude:false,cap:72,limit,minT};
  if(deficit<=6) return {status:"winter_protection",exclude:false,cap:58,limit,minT};
  return {status:"unsuitable",exclude:true,cap:35,limit,minT};
}

function tbpaClimateStatusText(status){
  const keys={seasonal:'climateSeasonal',borderline:'climateBorderline',winter_protection:'climateWinterProtection',unsuitable:'climateUnsuitable'};
  return keys[status]?tbpaR(keys[status],''):'';
}
/* CLIMATE HARDINESS GATE END */

/* CLIMATE TEST SCORE START */
function tbpaClimateTestScore(plant, climate) {
  if (!climate || !plant) return null;

  // CLIMATE V3 — production scoring layer.
  // Climate suitability is calculated separately and then blended into the
  // existing plant suitability score at 35% weight after the hardiness gate. This keeps the existing
  // standplaats/preferences model dominant while allowing local climate to
  // change ranking between regions.
  const level = v => {
    const s=String(v||"").trim().toLowerCase();
    if(!s) return null;
    if(s==="laag") return 1;
    if(s==="middel" || s==="gemiddeld") return 2;
    if(s==="hoog") return 3;
    if(s==="zeer hoog") return 4;
    // Accept conservative compound values used in the plant CSV,
    // e.g. "laag/middel" and "middel/hoog". They represent a range,
    // not missing data; use the midpoint rounded to the nearest level.
    const parts=s.split('/').map(x=>x.trim());
    if(parts.length===2){
      const vals=parts.map(x=>{
        if(x==="laag") return 1;
        if(x==="middel" || x==="gemiddeld") return 2;
        if(x==="hoog") return 3;
        if(x==="zeer hoog") return 4;
        return null;
      });
      if(vals[0]!==null && vals[1]!==null) return Math.round((vals[0]+vals[1])/2);
    }
    return null;
  };
  const mean=Number(climate.temperature_mean);
  const minT=Number(climate.temperature_min);
  const maxT=Number(climate.temperature_max);
  const rain=Number(climate.precipitation);
  const wind=Number(climate.wind);

  const tp=String(plant.temp_profile||"").toLowerCase();
  const wp=String(plant.winter_profile||"").toLowerCase();
  const rp=String(plant.rain_profile||"").toLowerCase();
  const wn=String(plant.water_need||"").toLowerCase();
  const drought=level(plant.drought_tolerance);
  const waterlog=level(plant.waterlogging_tolerance);
  const heatTol=level(plant.heat_tolerance);
  const windTol=level(plant.wind_tolerance);

  // Missing plant climate fields must never be treated as an ideal match.
  const climateFields = {
    temp_profile: String(plant.temp_profile||"").trim(),
    winter_profile: String(plant.winter_profile||"").trim(),
    rain_profile: String(plant.rain_profile||"").trim(),
    drought_tolerance: drought,
    waterlogging_tolerance: waterlog,
    heat_tolerance: heatTol,
    wind_tolerance: windTol
  };
  const missingClimateFields = Object.keys(climateFields).filter(k =>
    climateFields[k] === "" || climateFields[k] === null
  );
  if(missingClimateFields.length) return null;

  const factors=[];
  const add=(name,score,weight,reason)=>{
    if(Number.isFinite(score)){
      factors.push({name,score:Math.max(0,Math.min(100,score)),weight,reason:reason||""});
    }
  };
  const clamp=(x,a=0,b=100)=>Math.max(a,Math.min(b,x));

  // V3 uses plant tolerance as the center of each stress curve.
  // 1 = low tolerance, 4 = very high tolerance.
  function heatScore(maxTemp){
    if(!Number.isFinite(maxTemp) || heatTol===null) return null;
    const threshold={1:26,2:30,3:34,4:38}[heatTol];
    const severe=threshold+8;
    if(maxTemp<=threshold) return 100;
    if(maxTemp>=severe) return 20;
    return 100-(maxTemp-threshold)*10;
  }

  function coldScore(minTemp){
    if(!Number.isFinite(minTemp) || !wp) return null;
    let limit=0;
    if(wp.includes("warm")) limit=2;
    else if(wp.includes("laag") || wp.includes("streng") || wp.includes("hoog")) limit=-8;
    else limit=-2;
    if(minTemp>=limit+6) return 100;
    if(minTemp<=limit-8) return 20;
    return 100-(limit+6-minTemp)*10;
  }

  function meanTempScore(avg){
    if(!Number.isFinite(avg)) return null;
    if(tp.includes("warm")){
      if(avg>=15 && avg<=20) return 100;
      if(avg>=12 && avg<15) return 80;
      if(avg>20 && avg<=24) return 80;
      return avg<12 ? 45 : 55;
    }
    if(tp.includes("koel")){
      if(avg>=7 && avg<=14) return 100;
      if(avg>14 && avg<=18) return 80;
      return avg<7 ? 75 : 45;
    }
    if(avg>=9 && avg<=18) return 100;
    if(avg>=5 && avg<=22) return 75;
    return 45;
  }

  // V3 water model separates water demand from drought tolerance.
  function rainScore(mm){
    if(!Number.isFinite(mm)) return null;
    let lo=450, hi=1100;
    if(rp.includes("laag")) { lo=250; hi=750; }
    else if(rp.includes("hoog")) { lo=700; hi=1500; }
    else if(rp.includes("middel") || rp.includes("gemiddeld")) { lo=500; hi=1200; }

    let s;
    if(mm>=lo && mm<=hi) s=100;
    else if(mm<lo) s=clamp(100-(lo-mm)*0.20,20,100);
    else s=clamp(100-(mm-hi)*0.16,20,100);

    // Low drought tolerance: dry conditions hurt more.
    if(mm<500 && drought!==null){
      const dryDeficit=(500-mm)/10;
      if(drought===1) s-=dryDeficit*0.7;
      if(drought===2) s-=dryDeficit*0.35;
      if(drought>=3) s+=Math.min(15,dryDeficit*0.15);
    }
    // High water need: low annual rainfall hurts.
    if(mm<600 && wn.includes("hoog")) s-=15;
    if(mm<600 && wn.includes("laag")) s+=8;
    return clamp(s,15,100);
  }

  function droughtStressScore(){
    if(!Number.isFinite(mean) || !Number.isFinite(rain) || drought===null) return null;
    // Approximate annual drought pressure from warmth + low precipitation.
    // Deliberately conservative: this is NOT a formal aridity index.
    const heatPressure=clamp((mean-12)*6,0,48);
    const rainPressure=clamp((700-rain)*0.10,0,50);
    const pressure=clamp(heatPressure+rainPressure,0,90);
    const tolerance={1:0.35,2:0.65,3:0.90,4:1.10}[drought];
    return clamp(100-pressure*(1-tolerance/1.10),15,100);
  }

  function waterloggingScore(){
    if(!Number.isFinite(rain) || waterlog===null) return null;
    // We do not infer actual soil drainage from postcode; only flag climates
    // with unusually high annual rainfall as a weak waterlogging risk.
    if(rain<=1000) return 100;
    const pressure=clamp((rain-1000)*0.10,0,70);
    const sensitivity={1:1.0,2:0.65,3:0.35,4:0.15}[waterlog];
    return clamp(100-pressure*sensitivity,20,100);
  }

  function windScore(){
    if(!Number.isFinite(wind) || windTol===null) return null;
    const threshold={1:10,2:16,3:22,4:30}[windTol];
    if(wind<=threshold) return 100;
    return clamp(100-(wind-threshold)*7,20,100);
  }

  // Critical stress factors have higher weights than broad climate resemblance.
  add("winterkou",coldScore(minT),25,"winterhardheid");
  add("hitte",heatScore(maxT),25,"hittetolerantie");
  add("droogte",droughtStressScore(),20,"droogtetolerantie");
  add("waterbeschikbaarheid",rainScore(rain),15,"waterbehoefte/neerslag");
  add("wateroverlast",waterloggingScore(),10,"tolerantie wateroverlast");
  add("wind",windScore(),3,"windtolerantie");
  add("gemiddelde temperatuur",meanTempScore(mean),2,"temperatuurprofiel");

  if(!factors.length) return null;
  const total=factors.reduce((sum,f)=>sum+f.score*f.weight,0);
  const weights=factors.reduce((sum,f)=>sum+f.weight,0);
  // A perfect climate match is not a guarantee. Keep the displayed
  // climate suitability below 100% so the score remains an indication.
  const raw=Math.round(total/weights);
  return Math.min(raw,97);
}
/* CLIMATE TEST SCORE END */

function render(){
  const f=form(), area=(Number(f.length)||0)*(Number(f.width)||0);
  let rows=plants.map(p=>{
    try {
      const scored=score(p,f);
      return Object.assign({p}, scored || {score:1,count:1,safetyStatus:"unknown",safetyExcluded:false});
    } catch(e) {
      console.error("FloraSelector: score error", p, e);
      return {p,score:1,count:1,safetyStatus:"unknown",safetyExcluded:false};
    }
  })
    // Hard safety gate: toxic plants are excluded; unknown/caution remain visible.
    .filter(x=>x.p && x.p.name)
    .filter(x=>!x.safetyExcluded)
    .filter(x=>!x.climateExcluded)
    .filter(x=>{
      const safety=tbpaSafetyStatus(x.p,f);
      return !safety.exclude;
    })
    .sort((a,b)=>b.score-a.score).slice(0,20);
  tbpaInsight("advice_completed");
  const insightPrefs=["country","space_type","direction","sun_pref","water_pref","wind_pref","ground","hardiness","flowering_pref","maintenance_pref","pollinators","edible","privacy","pets","children","color","density"];
  insightPrefs.forEach(k=>{if(f[k]!==undefined&&String(f[k])!=="")tbpaInsight("preference",k,f[k]);});
  tbpaInsight("preference","language",TBPA_DATA.language||"");
  rows.forEach(x=>{if(x&&x.p&&x.p.name)tbpaInsight("recommended_plant","plant",x.p.name);});
  const summaryText=`${area.toFixed(1)} m² · ${tbpaR(f.direction,"—")} · ${rows.length} ${tbpaR(rows.length===1?"suitablePlant":"suitablePlants","suitable plants")}`;
  let summaryEl=app.querySelector(".tbpa-summary");
  // Some themes remove empty <p> elements before FloraSelector renders.
  // Recreate the summary element when it is missing instead of aborting render().
  if(!summaryEl){
    const resultHead=app.querySelector(".tbpa-result-head > div");
    if(resultHead){
      summaryEl=document.createElement("p");
      summaryEl.className="tbpa-summary";
      resultHead.appendChild(summaryEl);
    }
  }
  if(summaryEl) summaryEl.textContent=summaryText;
  let list=app.querySelector(".tbpa-results-list");
  if(!list){
    const screen=app.querySelector(".tbpa-results-screen");
    if(!screen) throw new Error('FloraSelector results screen is missing');
    list=document.createElement('div');list.className='tbpa-results-list';screen.appendChild(list);
  }
  list.innerHTML="";
  app.querySelectorAll('.tbpa-safety-note').forEach(note=>note.remove());
  const safetyRequested=String(f.pets||"")!=="" || String(f.children||"")!=="";
  if(safetyRequested){
    const unknownCount=plants.filter(p=>tbpaSafetyStatus(p,f).status==="unknown").length;
    const cautionCount=plants.filter(p=>tbpaSafetyStatus(p,f).status==="caution").length;
    const notice=document.createElement("div");
    notice.className="tbpa-safety-note";
    notice.setAttribute("data-tbpa-localized","1");
    notice.textContent = (unknownCount>0)
      ? "⚠️ "+tbpaR("safetyNoticeIncomplete","Safety information for pets/children is not yet available for all plants. Plants with unknown safety data are therefore not automatically considered safe.")
      : (cautionCount>0 ? "⚠️ "+tbpaR("safetyNoticeCaution","Some plants require extra caution around pets or young children.") : "✓ "+tbpaR("safetyNoticeApplied","The safety preferences have been taken into account."));
    list.parentNode.insertBefore(notice,list);
  }
  const picker=app.querySelector(".tbpa-top20-picker");
  const pickerCount=app.querySelector(".tbpa-combination-selected-count");
  if(picker){
    picker.innerHTML="";
    const density=f.density==="1"?0.75:f.density==="3"?1.25:1;
    const updatePickerQuantities=()=>{
      const selected=picker.querySelectorAll(".tbpa-combination-choice:checked").length;
      const shareCount=Math.max(1,selected);
      picker.querySelectorAll(".tbpa-top20-option").forEach(option=>{
        const areaPerPlant=Number(option.dataset.area)||1;
        const m2=area/shareCount;
        const count=Math.max(1,Math.round((m2/areaPerPlant)*density));
        const qty=option.querySelector(".tbpa-picker-quantity");
        if(qty) qty.textContent=`± ${count} ${tbpaR(count===1?"plant":"plants","plants")} ${selected>0?tbpaR("inThisCombination","in this combination"):tbpaR("atFullPlantingDensity","at full planting density")}`;
      });
    };
    rows.forEach((x,i)=>{
      const label=document.createElement("label");
      label.className="tbpa-top20-option";
      label.dataset.area=String(x.p.area||1);
      const imageUrl=tbpaPlantImageUrl(x.p);
      const imageButton=imageUrl?`<button type="button" class="tbpa-top20-thumb" data-image-url="${esc(imageUrl)}" data-image-alt="${esc(x.p.name)}" aria-label="${esc(x.p.name)}"><img src="${esc(imageUrl)}" alt="" loading="lazy" decoding="async" onerror="this.closest('.tbpa-top20-thumb').style.display='none';"></button>`:"";
      label.innerHTML=`<input type="checkbox" class="tbpa-combination-choice" value="${esc(x.p.name)}" data-name="${esc(x.p.name)}" data-source-name="${esc(x.p._tbpaSourceName||x.p.name)}" aria-label="${esc(tbpaR("choosePlantAria","Choose %s for the planting combination").replace("%s",x.p.name))}">${imageButton}<span><strong>${esc(x.p.name)}</strong><small>${x.score}%</small><small class="tbpa-picker-quantity">± ${x.count} ${tbpaR(x.count===1?"plant":"plants","plants")} ${tbpaR("atFullPlantingDensity","at full planting density")}</small></span>`;
      picker.appendChild(label);
    });
    picker.querySelectorAll(".tbpa-top20-thumb").forEach(button=>{
      button.addEventListener("click",event=>{
        event.preventDefault();
        event.stopPropagation();
        const url=button.dataset.imageUrl||"";
        if(!url)return;
        let lightbox=document.querySelector(".tbpa-image-lightbox");
        if(!lightbox){
          lightbox=document.createElement("div");
          lightbox.className="tbpa-image-lightbox";
          lightbox.hidden=true;
          lightbox.innerHTML='<button type="button" class="tbpa-image-lightbox-close" aria-label="'+esc(tbpaR('close','Close'))+'">×</button><img src="" alt="">';
          document.body.appendChild(lightbox);
          const close=()=>{lightbox.hidden=true;document.body.classList.remove("tbpa-image-lightbox-open");};
          lightbox.addEventListener("click",e=>{if(e.target===lightbox||e.target.closest(".tbpa-image-lightbox-close"))close();});
          document.addEventListener("keydown",e=>{if(e.key==="Escape"&&!lightbox.hidden)close();});
        }
        const img=lightbox.querySelector("img");
        img.src=url;
        img.alt=button.dataset.imageAlt||"";
        lightbox.hidden=false;
        document.body.classList.add("tbpa-image-lightbox-open");
      });
    });
    const countControl=app.querySelector('.tbpa-combination-controls label');
    const updateManualMode=()=>{
      const selected=picker.querySelectorAll('.tbpa-combination-choice:checked').length;
      if(countControl){
        countControl.style.display=selected ? 'none' : '';
      }
    };
    picker.querySelectorAll(".tbpa-combination-choice").forEach(cb=>{
      cb.addEventListener("change",()=>{
        const selected=picker.querySelectorAll(".tbpa-combination-choice:checked").length;
        const wanted=Math.max(1,Math.min(20,Number(app.querySelector('[name="combination_count"]').value)||4));
        if(selected>20){
          cb.checked=false;
          window.alert(tbpaR("max20","You can select a maximum of 20 plants for this combination."));
        }
        const now=picker.querySelectorAll(".tbpa-combination-choice:checked").length;
        if(pickerCount) pickerCount.textContent=`${now} ${tbpaR("selected","selected")}`;
        updatePickerQuantities();
        updateManualMode();
      });
    });
    updatePickerQuantities();
    updateManualMode();
  }

  if(!rows.length){
    const empty=document.createElement("div");
    empty.className="tbpa-results-empty";
    empty.textContent=tbpaR("noPlantsSelected","No plants could be selected. Check the entered preferences and the plant data.");
    list.appendChild(empty);
  }
  const oldAffiliateNote=app.querySelector(".tbpa-affiliate-note"); if(oldAffiliateNote) oldAffiliateNote.remove();
  const configuredGlobalShopLinks=Array.isArray(TBPA_DATA.shopLinks)?TBPA_DATA.shopLinks:[];
  if(configuredGlobalShopLinks.length){ const note=document.createElement("p"); note.className="tbpa-affiliate-note"; note.setAttribute("data-tbpa-localized","1"); note.textContent=(TBPA_DATA.shopSettings&&TBPA_DATA.shopSettings.disclosure)||tbpaR("affiliateDisclosureShort","Links to webshops may be affiliate links."); list.parentNode.insertBefore(note,list); }
  rows.forEach(x=>{
    const p=x.p, card=document.createElement("article"); card.className="tbpa-card";
    const configuredShopLinks=Array.isArray(TBPA_DATA.shopLinks)?TBPA_DATA.shopLinks:[]; const shopLinks=[];
    configuredShopLinks.forEach(link=>{const url=shopUrl((link&&link.url)||"",p.name);if(url)shopLinks.push(`<a class="tbpa-link shop" data-tbpa-plant="${esc(p.name)}" target="_blank" rel="noopener" href="${url}">${tbpaR("whereToBuy","Where to buy")}</a>`);});
    card.innerHTML=`${tbpaPlantImageHtml(p)}<div class="tbpa-card-head"><div><h3>${esc(p.name)}</h3><div class="tbpa-meta"><span class="tbpa-pill">${esc(sunLabel(p.sun))}</span><span class="tbpa-pill">📍 ${esc(tbpaTranslateControlledValue(p.best_place||"—"))}</span><span class="tbpa-pill">🌱 ± ${x.count} ${tbpaR(x.count===1?"plant":"plants","plants")}</span><span class="tbpa-pill">✂️ ${tbpaR("maintenance","maintenance")} ${p.maintenance}/3</span><span class="tbpa-pill">🌸 ${esc(tbpaFloweringLabel(p))}</span></div></div><div class="tbpa-score">${x.score}%</div></div><p class="tbpa-quantity"><strong>🌱 ± ${x.count} ${tbpaR(x.count===1?"plant":"plants","plants")}</strong><br><span>${esc(tbpaR("mainPlantingHelp","When you use this plant as the main planting."))}</span></p><p>${esc(p.note||"")}</p>${shopLinks.length?`<div class="tbpa-card-actions">${shopLinks.join('')}</div>`:''}`;
    
    if(safetyRequested && x.safetyStatus!=="safe"){
      const safetyEl=document.createElement("div");
      safetyEl.className="tbpa-safety-card-note";
      safetyEl.setAttribute("data-tbpa-localized","1");
      safetyEl.textContent=x.safetyStatus==="caution"
        ? tbpaSafetyCautionText(f)
        : tbpaSafetyUnknownText(f);
      card.appendChild(safetyEl);
    }
    const climate = app._tbpaClimate;
    const climateScore = x.climateScore;
    if (climate) {
      const climateEl=document.createElement("div");
      climateEl.className="tbpa-climate-test-score";
      climateEl.setAttribute("data-tbpa-localized","1");
      climateEl.textContent = climateScore !== null
        ? tbpaR('climateTest','Klimaat-test') + ": " + climateScore + "% · 35% " + tbpaClimateTerm(14,'van eindscore')
        : tbpaTranslateTextValue("Klimaat-test: gegevens onvolledig · nog niet meegerekend");
      card.appendChild(climateEl);
      const statusText=tbpaClimateStatusText(x.climateStatus);
      if(statusText){
        const statusEl=document.createElement("div");
        statusEl.className="tbpa-climate-status tbpa-climate-status-"+x.climateStatus;
        statusEl.setAttribute("data-tbpa-localized","1");
        statusEl.textContent=statusText;
        card.appendChild(statusEl);
      }
    }

list.appendChild(card);
  });
}

const combinationButton=app.querySelector(".tbpa-combination-button"); if(combinationButton) combinationButton.onclick=()=>renderCombination();

function renderCombination(){
  const f=form(), area=(Number(f.length)||0)*(Number(f.width)||0);
  const wanted=Math.max(1,Math.min(20,Number(app.querySelector('[name="combination_count"]').value)||4));
  let candidates=plants.map(p=>{
    try {
      const scored=score(p,f);
      return Object.assign({p}, scored || {score:1,count:1,safetyStatus:"unknown",safetyExcluded:false});
    } catch(e) {
      console.error("FloraSelector: combination score error",p,e);
      return {p,score:1,count:1,safetyStatus:"unknown",safetyExcluded:false};
    }
  })
    .filter(x=>x.p && x.p.name && (Number(String(x.p.area??"").replace(",","."))||1)>0 && !x.safetyExcluded && !x.climateExcluded)
    .filter(x=>!tbpaSafetyStatus(x.p,f).exclude)
    .sort((a,b)=>b.score-a.score);

  if(!candidates.length){
    const empty=app.querySelector(".tbpa-combination-result");
    if(empty) empty.innerHTML='<p class="tbpa-results-empty">'+esc(tbpaR("noCombinationPlants","No plants could be found for the combination."))+'</p>';
    return;
  }

  const wantedNames=[...app.querySelectorAll(".tbpa-combination-choice:checked")]
    .map(el=>String(el.dataset.name||el.value||""));
  if(wantedNames.length){
    // A manual Top 20 selection defines the number of plant species itself.
    // The automatic "Aantal verschillende planten" setting has no influence here.
    const manualWanted=wantedNames.length;
    const chosen=candidates.filter(x=>wantedNames.includes(x.p.name));
    if(chosen.length!==wantedNames.length){
      window.alert("Een of meer gekozen planten zijn niet meer beschikbaar in de actuele top 20.");
      return;
    }
    candidates=chosen;
  }

  // Build a more varied combination. We first prefer the best scores, then
  // reward differences in height, colour and flowering period.
  const selected=[];
  const usedColors=new Set();
  const usedHeights=new Set();
  const usedFlowers=new Set();

  const targetCount=wantedNames.length ? wantedNames.length : wanted;
  while(selected.length<targetCount && candidates.length){
    if(wantedNames.length && selected.length>=candidates.length) break;
    let best=null, bestValue=-Infinity;
    candidates.forEach(item=>{
      if(selected.includes(item)) return;
      let value=item.score;
      if(item.p.height_category && !usedHeights.has(item.p.height_category)) value+=7;
      if(item.p.color && !usedColors.has(item.p.color)) value+=4;
      if(item.p.flowering_norm && !usedFlowers.has(item.p.flowering_norm)) value+=5;
      if(item.p.mature_height_cm && !selected.some(x=>x.p.mature_height_cm && Math.abs(x.p.mature_height_cm-item.p.mature_height_cm)<30)) value+=3;
      if(item.p.mature_width_cm && !selected.some(x=>x.p.mature_width_cm && Math.abs(x.p.mature_width_cm-item.p.mature_width_cm)<25)) value+=2;
      if(selected.length>0 && item.p.type && selected.some(x=>x.p.type===item.p.type)) value-=3;
      if(value>bestValue){bestValue=value;best=item;}
    });
    if(!best) break;
    selected.push(best);
    if(best.p.color) usedColors.add(best.p.color);
    if(best.p.height_category) usedHeights.add(best.p.height_category);
    if(best.p.flowering_norm) usedFlowers.add(best.p.flowering_norm);
    if(best.p.flowering_months && Array.isArray(best.p.flowering_months)){
      best.p.flowering_months.forEach(m=>usedFlowers.add("m"+m));
    }
  }

  // For a manual selection of 1–20 plants, distribute the available area
  // evenly. This keeps the selection faithful and avoids inventing a 3–5 plant limit.
  const weights = selected.length ? Array(selected.length).fill(1/selected.length) : [];

  // Put taller plants toward the back, medium plants in the middle,
  // and lower plants toward the front.
  const heightRank={laag:1,midden:2,hoog:3};
  selected.sort((a,b)=>(heightRank[a.p.height_category]||2)-(heightRank[b.p.height_category]||2));

  let total=0;
  const rows=selected.map((x,i)=>{
    const share=weights[i]||weights[weights.length-1];
    const m2=area*share;
    const count=Math.max(1,Math.round(m2/(x.p.area||1)));
    total+=count;
    return {x,share,m2,count};
  });

  const placement={
    laag:tbpaR("foregroundEdge","Foreground / edge"),
    midden:tbpaR("middle","Middle"),
    hoog:tbpaR("backgroundRear","Background / rear")
  };
  const box=app.querySelector(".tbpa-combination-result");
  const selectionNote=wantedNames.length ? tbpaR("manualSelectionNote","Your own selection from the top 20 was used.") : tbpaR("automaticSelectionNote","The automatic top selection was used.");
  box.innerHTML=`<div class="tbpa-combination-title">${esc(tbpaR("smartCombination","Your smart planting combination"))}</div>
    <p class="tbpa-combination-summary">${area.toFixed(1)} m² · ${rows.length} ${esc(tbpaR("plantSpecies","plant species"))} · ${esc(tbpaR("approximately","approximately"))} ${total} ${esc(tbpaR("plantsTotal","plants total"))}</p>
    <p class="tbpa-combination-smartnote">${esc(selectionNote)} ${esc(tbpaR("combinationCalculation","For each selected plant, the combination calculates the recommended quantity and placement zone based on the available space, planting density and plant characteristics."))}</p>
    <div class="tbpa-combination-table">
      <div class="tbpa-combination-row tbpa-combination-header"><span>${esc(tbpaR("plantHeader","Plant"))}</span><span>${esc(tbpaR("position","Position"))}</span><span>${esc(tbpaR("share","Share"))}</span><span>${esc(tbpaR("quantity","Quantity"))}</span></div>
      ${rows.map(r=>`<div class="tbpa-combination-row">
        <span data-label="${esc(tbpaR("plantHeader","Plant"))}"><strong>${esc(r.x.p.name)}</strong><small>${esc(tbpaTranslateControlledValue(r.x.p.color||tbpaR("unknown","Unknown")))}</small></span>
        <span data-label="${esc(tbpaR("position","Position"))}">${esc(placement[r.x.p.height_category]||tbpaR("middle","Middle"))}</span>
        <span data-label="${esc(tbpaR("share","Share"))}">${Math.round(r.share*100)}%</span>
        <span data-label="${esc(tbpaR("quantity","Quantity"))}"><strong>± ${r.count}</strong></span>
      </div>`).join("")}
    </div>
    <p class="tbpa-combination-note">${esc(tbpaR("combinationPracticalNote","This is a practical starting proposal."))}</p>`;
  box.scrollIntoView({behavior:"smooth",block:"nearest"});
}
function esc(v){return String(v??"").replace(/[&<>"']/g,m=>({"&":"&amp;","<":"&lt;",">":"&gt;",'"':"&quot;","'":"&#039;"}[m]))}
})();

(function(){
  
function tbpaClimateRegionLabel(profileId, fallback){
  const labels=(window.TBPA_DATA&&TBPA_DATA.regionLabels)||{};
  return labels[profileId]||tbpaTranslateTextValue(fallback);
}

function tbpaClimateProfileLabel(label){
  const lang=(window.TBPA_DATA && TBPA_DATA.language) ? TBPA_DATA.language : 'nl';
  if(lang==='nl') return label;
  const labels={
    en:{'Koel klimaat':'Cool climate','Gematigd koel klimaat':'Temperate cool climate','Gematigd en droger klimaat':'Temperate and drier climate','Gematigd klimaat':'Temperate climate','Warm en droog klimaat':'Warm and dry climate','Warm klimaat':'Warm climate','Warm en vochtig klimaat':'Warm and humid climate'},
    fr:{'Koel klimaat':'Climat frais','Gematigd koel klimaat':'Climat tempéré frais','Gematigd en droger klimaat':'Climat tempéré et plus sec','Gematigd klimaat':'Climat tempéré','Warm en droog klimaat':'Climat chaud et sec','Warm klimaat':'Climat chaud','Warm en vochtig klimaat':'Climat chaud et humide'},
    de:{'Koel klimaat':'Kühles Klima','Gematigd koel klimaat':'Gemäßigt kühles Klima','Gematigd en droger klimaat':'Gemäßigtes und trockeneres Klima','Gematigd klimaat':'Gemäßigtes Klima','Warm en droog klimaat':'Warmes und trockenes Klima','Warm klimaat':'Warmes Klima','Warm en vochtig klimaat':'Warmes und feuchtes Klima'}
  };
  const extra={
    sv:['Svalt klimat','Svalt tempererat klimat','Tempererat och torrare klimat','Tempererat klimat','Varmt och torrt klimat','Varmt klimat','Varmt och fuktigt klimat'],
    nb:['Kjølig klima','Kjølig temperert klima','Temperert og tørrere klima','Temperert klima','Varmt og tørt klima','Varmt klima','Varmt og fuktig klima'],
    da:['Køligt klima','Køligt tempereret klima','Tempereret og tørrere klima','Tempereret klima','Varmt og tørt klima','Varmt klima','Varmt og fugtigt klima'],
    es:['Clima fresco','Clima templado fresco','Clima templado y más seco','Clima templado','Clima cálido y seco','Clima cálido','Clima cálido y húmedo']
  };
  const keys=['Koel klimaat','Gematigd koel klimaat','Gematigd en droger klimaat','Gematigd klimaat','Warm en droog klimaat','Warm klimaat','Warm en vochtig klimaat'];
  if(extra[lang] && keys.includes(label)) return extra[lang][keys.indexOf(label)];
  return (labels[lang] && labels[lang][label]) ? labels[lang][label] : label;
}

function tbpaClimateUnit(kind){
  const lang=(window.TBPA_DATA && TBPA_DATA.language) ? TBPA_DATA.language : 'nl';
  if(kind==='precip') return ({nl:'mm/jaar',en:'mm/year',fr:'mm/an',de:'mm/Jahr',sv:'mm/år',nb:'mm/år',da:'mm/år',es:'mm/año'}[lang]||'mm/year');
  if(kind==='wind') return lang==='nl'?'km/u':'km/h';
  return '';
}

function tbpaClimateLookup(){
    var app=document.querySelector('[data-tbpa]');
    if(!app || typeof TBPA_DATA==='undefined') return;
    var country=app.querySelector('[name="country"]');
    var postcode=app.querySelector('[name="postcode"]');
    var status=app.querySelector('#tbpa-climate-status');
    if(!country || !postcode || !status) return;

    var value=postcode.value.trim();
    if(!country.value){ status.innerHTML=''; status.className='tbpa-climate-status'; return; }
    if(value.length < 2){ status.innerHTML=''; status.className='tbpa-climate-status'; return; }

    status.className='tbpa-climate-status is-loading';
    status.textContent=tbpaTranslateTextValue('Klimaatprofiel wordt bepaald…');

    var data=new URLSearchParams();
    data.append('action','tbpa_climate_lookup');
    data.append('nonce',TBPA_DATA.climateNonce);
    data.append('country',country.value);
    data.append('postcode',value);

    fetch(TBPA_DATA.ajaxUrl,{
      method:'POST',
      headers:{'Content-Type':'application/x-www-form-urlencoded; charset=UTF-8'},
      body:data.toString(),
      credentials:'same-origin'
    }).then(function(r){return r.json();}).then(function(res){
      if(!res.success){
        status.className='tbpa-climate-status is-error';
        status.textContent=(res.data && res.data.message) ? res.data.message : tbpaTranslateTextValue('Klimaatprofiel kon niet worden bepaald.');
        return;
      }
      var x=res.data, l=x.location, c=x.climate;
      var elev=l.elevation !== null ? ' · '+l.elevation+' m' : '';
      status.className='tbpa-climate-status';
      var regionLabel=tbpaClimateRegionLabel(c.profile_id, l.region || l.name || 'onbekend');
      var profileLabel=tbpaClimateProfileLabel(c.profile);
      var lines='<strong>'+escapeHtml(tbpaClimateTerm(0,'Klimaatprofiel bepaald'))+'</strong><br>'+
        escapeHtml(tbpaClimateTerm(1,'Regio'))+': '+escapeHtml(regionLabel)+elev+'<br>'+
        escapeHtml(tbpaClimateTerm(2,'Profiel'))+': '+escapeHtml(profileLabel);
      if(c.temperature_mean !== null) lines+='<br>'+escapeHtml(tbpaClimateTerm(3,'Gemiddelde temperatuur'))+': '+escapeHtml(c.temperature_mean)+' °C';
      if(c.temperature_min !== null) lines+='<br>'+escapeHtml(tbpaClimateTerm(4,'Laagste gemeten daggemiddelde'))+': '+escapeHtml(c.temperature_min)+' °C';
      if(c.temperature_max !== null) lines+='<br>'+escapeHtml(tbpaClimateTerm(5,'Hoogste gemeten daggemiddelde'))+': '+escapeHtml(c.temperature_max)+' °C';
      if(c.precipitation !== null) lines+='<br>'+escapeHtml(tbpaClimateTerm(6,'Neerslag'))+': '+escapeHtml(c.precipitation)+' '+tbpaClimateUnit('precip');
      if(c.wind !== null) lines+='<br>'+escapeHtml(tbpaClimateTerm(7,'Gemiddelde windsnelheid'))+': '+escapeHtml(c.wind)+' '+tbpaClimateUnit('wind');
      if(c.weather_error){
        lines+='<br><small>'+escapeHtml(tbpaClimateTerm(8,'Klimaatwaarden konden tijdelijk niet worden opgehaald. De locatie is wel bepaald.'))+'</small>';
      } else if(c.temperature_mean===null && c.precipitation===null && c.wind===null){
        lines+='<br><small>'+escapeHtml(tbpaClimateTerm(9,'De klimaatwaarden zijn momenteel niet beschikbaar. De locatie is wel bepaald.'))+'</small>';
      } else {
        lines+='<br><small>'+escapeHtml(tbpaClimateTerm(10,'Bron'))+': '+escapeHtml(c.data_source||tbpaClimateTerm(13,'klimaatdata'))+' · '+escapeHtml(tbpaClimateTerm(11,'Referentieperiode'))+': '+escapeHtml(c.data_period||tbpaI18n('regionalClimateProfile','Regional climate profile'))+'. '+escapeHtml(tbpaClimateTerm(12,'Volledig ingevulde plant-klimaatgegevens worden voor 35% meegenomen in de plantenscore.'))+'</small>';
      }
      status.innerHTML=lines; app._tbpaClimate = res.data.climate; app._tbpaClimate=res.data.climate;
    }).catch(function(){
      status.className='tbpa-climate-status is-error';
      status.textContent=tbpaTranslateTextValue('De klimaatbepaling is tijdelijk niet beschikbaar. Je kunt de vragen verder invullen.');
    });
  }
  function escapeHtml(s){
    return String(s||'').replace(/[&<>"']/g,function(c){return {'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#039;'}[c];});
  }
  document.addEventListener('DOMContentLoaded',function(){
    var app=document.querySelector('[data-tbpa]');
    if(!app) return;
    var country=app.querySelector('[name="country"]');
    var postcode=app.querySelector('[name="postcode"]');
    if(!country || !postcode) return;
    var timer;
    postcode.addEventListener('input',function(){
      clearTimeout(timer); timer=setTimeout(tbpaClimateLookup,500);
    });
    country.addEventListener('change',function(){
      if(country.value && postcode.value.trim()) tbpaClimateLookup();
    });
  });
})();


document.addEventListener('DOMContentLoaded', function(){
  const app=document.querySelector('[data-tbpa]');
  if(!app) return;
  tbpaTranslateFrontend(app);
  const observer=new MutationObserver(function(mutations){
    mutations.forEach(function(m){
      m.addedNodes.forEach(function(node){
        if(node.nodeType===1) tbpaTranslateFrontend(node);
        else if(node.nodeType===3 && node.parentElement && !node.parentElement.closest('[data-tbpa-localized],.tbpa-card h3,.tbpa-card > p,.tbpa-top20-option,.tbpa-combination-row,textarea,script,style')) {
          const t=tbpaTranslateTextValue(node.nodeValue);
          if(t!==node.nodeValue) node.nodeValue=t;
        }
      });
    });
  });
  observer.observe(app,{childList:true,subtree:true});
});


function tbpaPlantDisplayTranslation(plant, index) {
  // Server output is localized by core/add-on identity, never by matching names.
  return plant;
}


document.addEventListener('DOMContentLoaded', function(){
  const climateSelectors=['.tbpa-climate','.tbpa-climate-profile','.tbpa-climate-result','[data-climate]'];
  climateSelectors.forEach(function(sel){
    document.querySelectorAll(sel).forEach(function(el){ tbpaTranslateFrontend(el); });
  });
});



function tbpaApplyStructuredResultLabels(){
  const app=document.querySelector("[data-tbpa]");
  if(!app) return;
  const title=app.querySelector(".tbpa-combination-intro-title");
  if(title) title.textContent="🌿 "+tbpaR("combinationTitle","Create a planting combination");
  const intro=app.querySelector(".tbpa-combination-intro-text");
  if(intro) intro.textContent=tbpaR("combinationIntro","Create your own planting combination from the top 20, or let the tool automatically choose a suitable combination for you.");
  const pickerTitle=app.querySelector(".tbpa-combination-picker-title-text");
  if(pickerTitle) pickerTitle.textContent=tbpaR("top20Title","Choose from the top 20");
  const pickerHelp=app.querySelector(".tbpa-combination-picker-help");
  if(pickerHelp) pickerHelp.textContent=tbpaR("top20Help","Choose 1 to 20 plants from the top 20.");
  const countLabel=app.querySelector(".tbpa-combination-count-label-text");
  if(countLabel) countLabel.textContent=tbpaR("combinationCount","Number of different plants (automatic selection)");
  const countSelect=app.querySelector('select[name="combination_count"]');
  if(countSelect) Array.from(countSelect.options).forEach(function(opt){ opt.textContent=tbpaPlantCountLabel(opt.value); });
  const button=app.querySelector(".tbpa-combination-button");
  if(button) button.textContent="🌿 "+tbpaR("createCombination","Create combination");
  const pdfButton=app.querySelector(".tbpa-pdf-export");
  if(pdfButton) pdfButton.textContent="📄 "+tbpaR("pdfExportButton","Export as PDF");
  const pdfHelp=app.querySelector(".tbpa-pdf-export-help");
  if(pdfHelp) pdfHelp.textContent=tbpaR("pdfExportHelp","Your browser must allow pop-ups for this website. The same output can also be printed directly.");
  const count=app.querySelector(".tbpa-combination-selected-count");
  if(count && /^\s*0\b/.test(count.textContent||"")) count.textContent="0 "+tbpaR("selected","selected");
}
document.addEventListener("DOMContentLoaded",tbpaApplyStructuredResultLabels);

document.addEventListener('DOMContentLoaded', function(){
  var select = document.getElementById('tbpa-language-select');
  if (!select) return;
  var match = document.cookie.match(/(?:^|;\s*)tbpa_frontend_lang=([^;]+)/);
  var saved = match ? decodeURIComponent(match[1]) : '';
  select.value = /^(nl|en|fr|de|sv|nb|da|es)$/.test(saved) ? saved : '';
  select.addEventListener('change', function(){
    if (/^(nl|en|fr|de|sv|nb|da|es)$/.test(this.value)) {
      document.cookie = 'tbpa_frontend_lang=' + encodeURIComponent(this.value) + '; Max-Age=31536000; Path=/; SameSite=Lax';
    } else {
      document.cookie = 'tbpa_frontend_lang=; Max-Age=0; Path=/; SameSite=Lax';
    }
    window.location.reload();
  });
});

// Persistent frontend country choice. No country is assumed for new visitors.
document.addEventListener('DOMContentLoaded', function(){
  var app = document.querySelector('[data-tbpa]');
  if (!app) return;
  var select = app.querySelector('[name="country"]');
  if (!select) return;

  // Translate the neutral placeholder explicitly and keep it first.
  var placeholder = select.querySelector('option[value=""]');
  if (placeholder) {
    placeholder.textContent = (window.TBPA_DATA && TBPA_DATA.i18n && TBPA_DATA.i18n.selectCountry)
      ? TBPA_DATA.i18n.selectCountry
      : tbpaTranslateTextValue('Selecteer land');
  }

  // Sort actual countries alphabetically in the active frontend language.
  // Use country codes, never the displayed name, as the translation identity.
  Array.from(select.options).forEach(function(option){
    const labels=(window.TBPA_DATA&&TBPA_DATA.countryLabels)||{};
    if(labels[option.value]){option.textContent=labels[option.value];option.setAttribute('data-tbpa-localized','1');}
  });
  var countryOptions = Array.prototype.slice.call(select.querySelectorAll('option')).filter(function(option){
    return option.value !== '';
  });
  var locale = (window.TBPA_DATA && TBPA_DATA.language) ? TBPA_DATA.language : (document.documentElement.lang || undefined);
  var collator;
  try { collator = new Intl.Collator(locale, {sensitivity:'base'}); } catch(e) { collator = new Intl.Collator(undefined, {sensitivity:'base'}); }
  countryOptions.sort(function(a,b){ return collator.compare(a.textContent.trim(), b.textContent.trim()); });
  countryOptions.forEach(function(option){ select.appendChild(option); });

  // Restore only a valid visitor choice. Otherwise keep "Select country" selected.
  var match = document.cookie.match(/(?:^|;\s*)tbpa_frontend_country=([^;]+)/);
  var saved = match ? decodeURIComponent(match[1]).toUpperCase() : '';
  // A stored country remains valid only while the administrator still exposes it.
  if (saved && select.querySelector('option[value="' + saved + '"]')) {
    select.value = saved;
  } else {
    select.value = '';
    if (saved) document.cookie = 'tbpa_frontend_country=; Max-Age=0; Path=/; SameSite=Lax';
  }

  select.addEventListener('change', function(){
    var value = String(this.value || '').toUpperCase();
    if (value && select.querySelector('option[value="' + value + '"]')) {
      document.cookie = 'tbpa_frontend_country=' + encodeURIComponent(value) + '; Max-Age=31536000; Path=/; SameSite=Lax';
    }
  });
});



