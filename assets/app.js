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

function tbpaTranslateClimateRegion(value) {
  if (typeof value !== 'string' || !window.TBPA_DATA) return value;
  const lang=TBPA_DATA.language || 'en';
  if(lang==='nl') return value;
  const regions={
    'Nederland Noord': {en:'Northern Netherlands', fr:'Pays-Bas du Nord', de:'Nordniederlande'},
    'Nederland Oost': {en:'Eastern Netherlands', fr:'Pays-Bas de l’Est', de:'Ostniederlande'},
    'Nederland Zuid': {en:'Southern Netherlands', fr:'Pays-Bas du Sud', de:'Südniederlande'},
    'Nederland West': {en:'Western Netherlands', fr:'Pays-Bas de l’Ouest', de:'Westniederlande'},
    'België Kust': {en:'Belgian Coast', fr:'Côte belge', de:'Belgische Küste'},
    'België Centraal': {en:'Central Belgium', fr:'Belgique centrale', de:'Zentralbelgien'},
    'België Ardennen': {en:'Belgian Ardennes', fr:'Ardennes belges', de:'Belgische Ardennen'},
    'Duitsland Noord': {en:'Northern Germany', fr:'Allemagne du Nord', de:'Norddeutschland'},
    'Duitsland Noordwest': {en:'Northwestern Germany', fr:'Allemagne du Nord-Ouest', de:'Nordwestdeutschland'},
    'Duitsland Oost': {en:'Eastern Germany', fr:'Allemagne de l’Est', de:'Ostdeutschland'},
    'Duitsland Centraal': {en:'Central Germany', fr:'Allemagne centrale', de:'Mitteldeutschland'},
    'Duitsland West': {en:'Western Germany', fr:'Allemagne de l’Ouest', de:'Westdeutschland'},
    'Duitsland Zuidwest': {en:'Southwestern Germany', fr:'Allemagne du Sud-Ouest', de:'Südwestdeutschland'},
    'Duitsland Zuidoost': {en:'Southeastern Germany', fr:'Allemagne du Sud-Est', de:'Südostdeutschland'},
    'Duitsland Alpenregio': {en:'German Alpine Region', fr:'Région alpine allemande', de:'Deutsche Alpenregion'},
    'Frankrijk Noord': {en:'Northern France', fr:'France du Nord', de:'Nordfrankreich'},
    'Frankrijk Noordoost': {en:'Northeastern France', fr:'France du Nord-Est', de:'Nordostfrankreich'},
    'Frankrijk Noordwest': {en:'Northwestern France', fr:'France du Nord-Ouest', de:'Nordwestfrankreich'},
    'Frankrijk Centraal': {en:'Central France', fr:'France centrale', de:'Zentralfrankreich'},
    'Frankrijk West': {en:'Western France', fr:'France de l’Ouest', de:'Westfrankreich'},
    'Frankrijk Zuidwest': {en:'Southwestern France', fr:'France du Sud-Ouest', de:'Südwestfrankreich'},
    'Frankrijk Zuidoost': {en:'Southeastern France', fr:'France du Sud-Est', de:'Südostfrankreich'},
    'Frankrijk Middellandse Zee': {en:'Mediterranean France', fr:'France méditerranéenne', de:'Mittelmeerregion Frankreich'},
    'Frankrijk Alpen': {en:'French Alps', fr:'Alpes françaises', de:'Französische Alpen'},
    'Corsica': {en:'Corsica', fr:'Corse', de:'Korsika'}
  };
  let s=value;
  Object.keys(regions).forEach(function(source){
    const target=regions[source][lang] || regions[source].en;
    s=s.split(source).join(target);
  });
  return s;
}

function tbpaTranslateClimateText(value) {
  if (typeof value !== 'string' || !window.TBPA_DATA) return value;
  const lang = TBPA_DATA.language || 'en';
  if (lang === 'nl') return value;

  const tables = {
    en: [
      ['Klimaatprofiel bepaald','Climate profile determined'],
      ['Profile:','Profile:'],
      ['Profiel:','Profile:'],
      ['Gematigd klimaat','Temperate climate'],
      ['Gematigd koel klimaat','Temperate cool climate'],
      ['Koel klimaat','Cool climate'],
      ['Gematigd warm klimaat','Temperate warm climate'],
      ['Warm klimaat','Warm climate'],
      ['Duitsland West','Western Germany'],
      ['Bron: Lokale klimaatdatabase','Source: Local climate database'],
      ['Referentieperiode:','Reference period:'],
      ['Volledig ingevulde plant-klimaatgegevens worden voor 20% meegenomen in de plantenscore.','Complete plant-climate data accounts for 20% of the plant score.']
    ],
    fr: [
      ['Klimaatprofiel bepaald','Profil climatique déterminé'],
      ['Profile:','Profil :'],
      ['Profiel:','Profil :'],
      ['Gematigd klimaat','Climat tempéré'],
      ['Gematigd koel klimaat','Climat tempéré frais'],
      ['Koel klimaat','Climat frais'],
      ['Gematigd warm klimaat','Climat tempéré chaud'],
      ['Warm klimaat','Climat chaud'],
      ['Duitsland West','Allemagne de l’Ouest'],
      ['Bron: Lokale klimaatdatabase','Source : base de données climatiques locale'],
      ['Referentieperiode:','Période de référence :'],
      ['Volledig ingevulde plant-klimaatgegevens worden voor 20% meegenomen in de plantenscore.','Les données plante-climat complètes représentent 20 % du score de la plante.']
    ],
    de: [
      ['Klimaatprofiel bepaald','Klimaprofil bestimmt'],
      ['Profile:','Profil:'],
      ['Profiel:','Profil:'],
      ['Gematigd klimaat','Gemäßigtes Klima'],
      ['Gematigd koel klimaat','Gemäßigt kühles Klima'],
      ['Koel klimaat','Kühles Klima'],
      ['Gematigd warm klimaat','Gemäßigt warmes Klima'],
      ['Warm klimaat','Warmes Klima'],
      ['Duitsland West','Westdeutschland'],
      ['Bron: Lokale klimaatdatabase','Quelle: Lokale Klimadatenbank'],
      ['Referentieperiode:','Referenzzeitraum:'],
      ['Volledig ingevulde plant-klimaatgegevens worden voor 20% meegenomen in de plantenscore.','Vollständig ausgefüllte Pflanzen-Klimadaten fließen zu 20 % in die Pflanzenbewertung ein.']
    ]
  };
  let s=tbpaTranslateClimateRegion(value);
  (tables[lang] || tables.en).forEach(function(pair){
    s=s.split(pair[0]).join(pair[1]);
  });
  return s;
}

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
  if (!value || !window.TBPA_DATA || !TBPA_DATA.frontendPhrases) return value;
  const map = TBPA_DATA.frontendPhrases;
  const raw = String(value);
  const safetyTranslated = tbpaTranslateSafetySentence(raw);
  if (safetyTranslated !== raw) return safetyTranslated;
  const climateTranslated = tbpaTranslateClimateText(raw);
  if (climateTranslated !== raw) return climateTranslated;
  const trimmed = raw.trim();

  const climateExact = {
    'Klimaatprofiel bepaald': {
      en:'Climate profile determined', fr:'Profil climatique déterminé', de:'Klimaprofil bestimmt'
    },
    'Duitsland West': {
      en:'Western Germany', fr:'Allemagne de l’Ouest', de:'Westdeutschland'
    },
    'Gematigd koel klimaat': {
      en:'Temperate cool climate', fr:'Climat tempéré frais', de:'Gemäßigt kühles Klima'
    },
    'Bron: Lokale klimaatdatabase · Referentieperiode: 1991–2020.': {
      en:'Source: Local climate database · Reference period: 1991–2020.',
      fr:'Source : base de données climatiques locale · Période de référence : 1991–2020.',
      de:'Quelle: Lokale Klimadatenbank · Referenzzeitraum: 1991–2020.'
    },
    'Volledig ingevulde plant-klimaatgegevens worden voor 20% meegenomen in de plantenscore.': {
      en:'Complete plant-climate data accounts for 20% of the plant score.',
      fr:'Les données plante-climat complètes représentent 20 % du score de la plante.',
      de:'Vollständig ausgefüllte Pflanzen-Klimadaten fließen zu 20 % in die Pflanzenbewertung ein.'
    }
  };
  if (TBPA_DATA.language !== 'nl' && climateExact[trimmed] && climateExact[trimmed][TBPA_DATA.language]) {
    return raw.replace(trimmed, climateExact[trimmed][TBPA_DATA.language]);
  }

  if (Object.prototype.hasOwnProperty.call(map, trimmed)) {
    return raw.replace(trimmed, map[trimmed]);
  }
  const dynamic = tbpaTranslateDynamicSentence(raw);
  if (dynamic !== raw) return dynamic;
  // Common dynamic Dutch fragments used by result cards and climate output.
  let s = raw;
  const pairs = [
    [' planten bij volledige beplanting',' plants for full planting'],
    [' planten in deze combinatie',' plants in this combination'],
    [' geselecteerd',' selected'],
    [' planten totaal',' plants total'],
    [' plantsoorten',' plant species'],
    [' onderhoud ',' maintenance '],
    ['Regio: ','Region: '],['Duitsland West','Western Germany'],['Gematigd koel klimaat','Temperate cool climate'],
    ['Profiel: ','Profile: '],
    ['Gemiddelde temperatuur: ','Mean temperature: '],
    ['Laagste gemeten daggemiddelde: ','Lowest measured daily mean: '],
    ['Hoogste gemeten daggemiddelde: ','Highest measured daily mean: '],
    ['Neerslag: ','Precipitation: '],
    ['Gemiddelde windsnelheid: ','Average wind speed: ']
  ];
  if (TBPA_DATA.language === 'en') pairs.forEach(p=>{ s=s.split(p[0]).join(p[1]); });
  if (TBPA_DATA.language === 'fr') {
    const fr=[[' planten bij volledige beplanting',' plantes pour plantation complète'],[' planten in deze combinatie',' plantes dans cette combinaison'],[' geselecteerd',' sélectionné(s)'],[' planten totaal',' plantes au total'],[' plantsoorten',' espèces végétales'],[' onderhoud ',' entretien '],['Regio: ','Région : '],['Duitsland West','Allemagne de l’Ouest'],['Gematigd koel klimaat','Climat tempéré frais'],['Profiel: ','Profil : '],['Gemiddelde temperatuur: ','Température moyenne : '],['Laagste gemeten daggemiddelde: ','Moyenne journalière minimale mesurée : '],['Hoogste gemeten daggemiddelde: ','Moyenne journalière maximale mesurée : '],['Neerslag: ','Précipitations : '],['Gemiddelde windsnelheid: ','Vitesse moyenne du vent : ']];
    fr.forEach(p=>{s=s.split(p[0]).join(p[1]);});
  }
  if (TBPA_DATA.language === 'de') {
    const de=[[' planten bij volledige beplanting',' Pflanzen bei vollständiger Bepflanzung'],[' planten in deze combinatie',' Pflanzen in dieser Kombination'],[' geselecteerd',' ausgewählt'],[' planten totaal',' Pflanzen insgesamt'],[' plantsoorten',' Pflanzenarten'],[' onderhoud ',' Pflege '],['Regio: ','Region: '],['Duitsland West','Westdeutschland'],['Gematigd koel klimaat','Gemäßigt kühles Klima'],['Profiel: ','Profil: '],['Gemiddelde temperatuur: ','Durchschnittstemperatur: '],['Laagste gemeten daggemiddelde: ','Niedrigstes gemessenes Tagesmittel: '],['Hoogste gemeten daggemiddelde: ','Höchstes gemessenes Tagesmittel: '],['Neerslag: ','Niederschlag: '],['Gemiddelde windsnelheid: ','Durchschnittliche Windgeschwindigkeit: ']];
    de.forEach(p=>{s=s.split(p[0]).join(p[1]);});
  }
  return s;
}

function tbpaTranslateFrontend(root) {
  if (!root || !window.TBPA_DATA || TBPA_DATA.language === 'nl') return;
  const walker=document.createTreeWalker(root, NodeFilter.SHOW_TEXT);
  const nodes=[];
  while(walker.nextNode()) nodes.push(walker.currentNode);
  nodes.forEach(n=>{
    if(!n.parentElement || ['SCRIPT','STYLE','NOSCRIPT'].includes(n.parentElement.tagName)) return;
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
function tbpaNormalizePlant(p){
  if(!p||typeof p!=="object") return p;
  const q=Object.assign({},p);
  if(String(q.source||"").toLowerCase()!=="custom" && !q.is_custom) return q;
  const level=(v,d=2)=>{ if(Number.isFinite(Number(v)) && String(v).trim()!=="") return Number(v); const s=String(v||"").trim().toLowerCase(); if(["laag","schaduw"].includes(s))return 1; if(["gemiddeld","middel","halfschaduw","zon/halfschaduw"].includes(s))return 2; if(["hoog","volle zon","beschut"].includes(s))return 3; return d; };
  q.sun=level(q.sun,2); q.water=level(q.water,2); q.maintenance=level(q.maintenance,2); q.wind=level(q.wind,2);
  if(q.hardiness==null||q.hardiness==="") q.hardiness=q.winter_hardy||"";
  if(q.pot!==tbpaI18n('yes', 'Yes')) q.pot=q.pot?tbpaI18n('yes', 'Yes'):tbpaI18n('no', 'No');
  if(q.pollinators==null||q.pollinators==="") q.pollinators=(q.bee_friendly||q.butterfly_friendly)?tbpaI18n('yes', 'Yes'):tbpaI18n('no', 'No');
  if(q.edible==null||q.edible==="") q.edible=tbpaI18n('no', 'No');
  if(q.privacy==null||q.privacy==="") q.privacy=tbpaI18n('no', 'No');
  if(!Number.isFinite(Number(q.area)) || Number(q.area)<=0){const d=parseFloat(String(q.plant_distance||"").replace(",","."));q.area=d>0?Math.max(.05,(d/100)*(d/100)):1;}
  if(!q.height_category){const h=parseFloat(String(q.height||"").replace(",","."));q.height_category=h>=120?"hoog":(h>=50?"midden":"laag");}
  return q;
}
function tbpaPlantImageUrl(p){const key=String(p&&(p._tbpaSourceName||p.name)||"").trim().toLowerCase();const isCustom=String(p&&p.source||"").toLowerCase()==="custom"||!!(p&&p.is_custom);const custom=(TBPA_DATA.customImages||{})[key];const customBase=String(TBPA_DATA.customImageBaseUrl||"");const file=String(p&&p.image_file||"").trim();if(isCustom){if(custom&&custom.url)return String(custom.url);if(file&&customBase)return customBase+encodeURIComponent(file);if(p&&p.image_url)return String(p.image_url);if(p&&p.image)return String(p.image);}const masters=(TBPA_DATA.approvedImages||{});const master=String(masters[key]||"").trim();if(master)return master;if(p&&p.image_url)return String(p.image_url);if(custom&&custom.url)return String(custom.url);return file?(String(TBPA_DATA.plantImagesBaseUrl||"")+file):String(p&&p.image||"");}
function tbpaPlantImageHtml(p){const url=tbpaPlantImageUrl(p); const name=esc(p&&p.name||"Plant"); const key=String(p&&(p._tbpaSourceName||p.name)||"").trim().toLowerCase(); const c=(TBPA_DATA.customImages||{})[key]; const credit=c&&c.credit?`<div class="tbpa-image-credit">${esc(c.credit)}</div>`:""; return `<div class="tbpa-card-image-wrap"><img class="tbpa-plant-image" src="${esc(url)}" alt="${name}" loading="lazy" decoding="async" onerror="this.style.display='none';">${credit}</div>`;}
const loadPlants = Array.isArray(TBPA_DATA.plantsData) && TBPA_DATA.plantsData.length
  ? Promise.resolve(TBPA_DATA.plantsData)
  : fetch(TBPA_DATA.plantsUrl).then(r=>r.json());
loadPlants.then(data=>{
  plants=data.map((p,i)=>tbpaPlantDisplayTranslation(tbpaNormalizePlant(p),i)).filter(p=>p&&p.name);
  const colors=[...new Set(data.map(p=>p.color).filter(Boolean))].sort();
  const sel=app.querySelector('[name="color"]');
  colors.forEach(c=>{let o=document.createElement("option");o.value=c;o.textContent=c;sel.appendChild(o)});
});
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
app.querySelector(".tbpa-results").onclick=()=>{tbpaInsightStart();render();show(3)};
app.querySelector(".tbpa-reset").onclick=()=>show(0);
app.addEventListener("click",e=>{const a=e.target.closest&&e.target.closest("a.tbpa-link.shop[data-tbpa-plant]");if(a)tbpaInsight("shop_click","plant",a.dataset.tbpaPlant||"");});

// v1.3.84 — PDF exports only the manually selected top-20 plants and includes quantities; flowering period omitted.
function tbpaExportPdf(){
  const screen=app.querySelector(".tbpa-results-screen");
  if(!screen) return;

  const selectedNames=[...screen.querySelectorAll(".tbpa-combination-choice:checked")].map(el=>String(el.dataset.name||el.value||""));
  const topRows=[...screen.querySelectorAll(".tbpa-results-list .tbpa-card")].slice(0,20);
  const selectedRows=selectedNames.length
    ? topRows.filter(card=>selectedNames.includes(card.querySelector("h3")?.textContent.trim()||""))
    : [];
  const combinationRows=selectedNames.length ? [] : [...screen.querySelectorAll(".tbpa-combination-row")].filter(r=>!r.classList.contains("tbpa-combination-header"));

  const combinationHtml=combinationRows.length ? `
    <section class="pdf-section">
      <h2>${esc(tbpaR("pdfCombinationTitle","Planting combination"))}</h2>
      <table><thead><tr><th>${esc(tbpaR("plantHeader","Plant"))}</th><th>${esc(tbpaR("position","Position"))}</th><th>${esc(tbpaR("share","Share"))}</th><th>${esc(tbpaR("quantity","Quantity"))}</th></tr></thead><tbody>
      ${combinationRows.map(r=>{
        const c=[...r.children].map(x=>x.textContent.replace(/\s+/g," ").trim());
        return `<tr><td>${esc(c[0]||"")}</td><td>${esc(c[1]||"")}</td><td>${esc(c[2]||"")}</td><td>${esc(c[3]||"")}</td></tr>`;
      }).join("")}
      </tbody></table>
    </section>` : "";

  const exportRows=selectedNames.length ? selectedRows : topRows;
  const topHtml=exportRows.length ? `
    <section class="pdf-section">
      <h2>${selectedNames.length ? esc(tbpaR("pdfSelectedPlants","Selected plants")) : "Top 20"}</h2>
      <table><thead><tr><th>#</th><th>${esc(tbpaR("plantHeader","Plant"))}</th><th>${esc(tbpaR("pdfScore","Score"))}</th><th>${esc(tbpaR("pdfSite","Position"))}</th><th>${esc(tbpaR("quantity","Quantity"))}</th></tr></thead><tbody>
      ${exportRows.map((card,i)=>{
        const name=card.querySelector("h3")?.textContent.trim()||"";
        const score=card.querySelector(".tbpa-score")?.textContent.trim()||"";
        const pills=[...card.querySelectorAll(".tbpa-meta .tbpa-pill")].map(x=>x.textContent.replace(/\s+/g," ").trim());
        const sun=pills[0]||"";
        const option=[...screen.querySelectorAll(".tbpa-top20-option")].find(el=>String(el.dataset.name||el.querySelector(".tbpa-combination-choice")?.value||"")===name);
        const qty=option?.querySelector(".tbpa-picker-quantity")?.textContent.trim() || (card.querySelector(".tbpa-quantity strong")?.textContent.replace(/[^0-9±]/g,"") || "");
        return `<tr><td>${selectedNames.length ? selectedNames.indexOf(name)+1 : i+1}</td><td><strong>${esc(name)}</strong></td><td><strong>${esc(score)}</strong></td><td>${esc(sun)}</td><td>${esc(qty)}</td></tr>`;
      }).join("")}
      </tbody></table>
    </section>` : "";

  const brand=(TBPA_DATA&&TBPA_DATA.branding)||{};
  const defaultTitle=selectedNames.length ? tbpaR("pdfSelectedTitle","Selected plants by Ollicom") : tbpaR("pdfAutoTitle","Planting combination and Top 20 by Ollicom");
  const brandNameForTitle=String(brand.company_name||"").trim();
  const title=brandNameForTitle ? defaultTitle.replace(/Ollicom(?: Belgium)?/gi,brandNameForTitle) : (String(brand.show_floraselector_branding||"1")==="0" ? defaultTitle.replace(/\s+(?:by|door|par|von)\s+Ollicom(?: Belgium)?/i,"") : defaultTitle);
  const logoUrl=String(TBPA_DATA.pdfLogoUrl||"");
  const brandName=String(brand.company_name||"").trim();
  const brandWebsite=String(brand.website||"").trim();
  const brandEmail=String(brand.email||"").trim();
  const brandPhone=String(brand.phone||"").trim();
  const showVendorBrand=String(brand.show_floraselector_branding||"1")!=="0";
  const pdfFooter=[brandName,brandWebsite,brandEmail,brandPhone].filter(Boolean).join(" · ") || (showVendorBrand ? "Ollicom · ollicom.eu" : "");
  const pdfText=String(brand.text_color||"#111111");
  const pdfMuted=String(brand.muted_text_color||"#666666");
  const pdfSecondary=String(brand.secondary_color||"#2f4f3a");
  const pdfAccent=String(brand.accent_color||"#5b8c5a");
  const pdfBorder=String(brand.border_color||"#dddddd");
  const pdfBodyFont=String(brand.body_font_css||"Arial,sans-serif");
  const pdfHeadingFont=String(brand.heading_font_css||pdfBodyFont);
  const logoHtml=logoUrl ? `<img class="pdf-logo" src="${esc(logoUrl)}" alt="${esc(brandName||"FloraSelector")}">` : "";
  const win=window.open("about:blank","tbpaPdfExport","width=1000,height=800,resizable=yes,scrollbars=yes");
  if(!win){ window.alert(tbpaR("pdfPopupError","The PDF export could not be opened. Allow pop-ups for this page.")); return; }
  win.document.open();
  const pdfLang=String((window.TBPA_DATA&&TBPA_DATA.language)||"en").replace(/[^a-z-]/gi,"")||"en";
  win.document.write(`<!doctype html><html lang="${esc(pdfLang)}"><head><meta charset="utf-8"><title>${esc(title)}</title><style>
    @page{size:A4 portrait;margin:10mm}
    *{box-sizing:border-box}
    html,body{background:#fff!important;margin:0!important;padding:0!important;color:${esc(pdfText)};font-family:${esc(pdfBodyFont)}}
    body{font-size:8.5pt;line-height:1.18}
    main{width:100%;max-width:none}
    h1{font-size:15pt;line-height:1.1;margin:0 0 7px;padding-bottom:5px;border-bottom:1px solid ${esc(pdfBorder)};color:${esc(pdfSecondary)};font-family:${esc(pdfHeadingFont)}}
    h2{font-size:10pt;line-height:1.1;margin:8px 0 4px;color:${esc(pdfSecondary)};font-family:${esc(pdfHeadingFont)}}
    .pdf-header{display:flex;align-items:center;justify-content:space-between;gap:12px;margin:0 0 7px;padding-bottom:5px;border-bottom:1px solid ${esc(pdfAccent)}}
    .pdf-header h1{border:0;margin:0;padding:0;flex:1}
    .pdf-logo{display:block;max-width:45mm;max-height:14mm;width:auto;height:auto;object-fit:contain}
    .pdf-section{margin:0 0 6px}
    table{width:100%;border-collapse:collapse;table-layout:fixed}
    th,td{border-bottom:1px solid ${esc(pdfBorder)};padding:2.5px 4px;text-align:left;vertical-align:middle;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
    th{font-size:7.5pt;font-weight:700;background:#f3f3f3;border-top:1px solid ${esc(pdfBorder)}}
    td{font-size:8pt}
    th:nth-child(1),td:nth-child(1){width:6%}
    th:nth-child(2),td:nth-child(2){width:36%}
    th:nth-child(3),td:nth-child(3){width:12%}
    th:nth-child(4),td:nth-child(4){width:26%}
    th:nth-child(5),td:nth-child(5){width:20%}
    .pdf-section:first-of-type th:nth-child(1),.pdf-section:first-of-type td:nth-child(1){width:40%}
    .pdf-section:first-of-type th:nth-child(2),.pdf-section:first-of-type td:nth-child(2){width:31%}
    .pdf-section:first-of-type th:nth-child(3),.pdf-section:first-of-type td:nth-child(3){width:14%}
    .pdf-section:first-of-type th:nth-child(4),.pdf-section:first-of-type td:nth-child(4){width:15%}
    .footer{margin-top:6px;padding-top:3px;border-top:1px solid ${esc(pdfBorder)};text-align:right;font-size:6.5pt;color:${esc(pdfMuted)}}
    tr{page-break-inside:avoid}
    @media print{body{padding:0!important}h1,h2{break-after:avoid}.pdf-section{break-inside:avoid}}
  </style></head><body><main>
    <div class="pdf-header">${logoHtml}<h1>${esc(title)}</h1></div>
    ${combinationHtml}
    ${topHtml}
    <div class="footer">${esc(pdfFooter)}</div>
  </main></body></html>`);
  win.document.close();
  setTimeout(()=>{win.focus();win.print();},350);
}
const pdfButton=app.querySelector(".tbpa-pdf-export");
if(pdfButton) pdfButton.addEventListener("click",tbpaExportPdf);

function tbpaApplyWhiteLabel(){
  const b=(window.TBPA_DATA&&TBPA_DATA.branding)||{};
  if(!b || !Object.keys(b).length) return;
  const first=app.querySelector('.tbpa-step[data-step="1"]');
  if(first && String(b.selector_title||'').trim()){ const h=first.querySelector('h2'); if(h) h.textContent=String(b.selector_title).trim(); }
  if(first && String(b.intro_text||'').trim()){ const p=first.querySelector('.tbpa-intro'); if(p) p.textContent=String(b.intro_text).trim(); }
}
setTimeout(tbpaApplyWhiteLabel,0);


function exact(a,b,pts){
  const av=Number(a), bv=Number(b);
  return av===bv ? pts : (Math.abs(av-bv)===1 ? Math.round(pts*0.6) : Math.round(pts*0.2));
}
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
  const conjunction=lang==="fr"?" et ":lang==="de"?" und ":lang==="nl"?" en ":" and ";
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
    if(p.pot!==tbpaI18n('yes', 'Yes')) baseScore-=12;
  }else if(p.pot===tbpaI18n('yes', 'Yes')){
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

  // Climate is now part of the final score. 80% existing suitability +
  // 20% climate suitability. If no climate has been determined, behavior
  // remains exactly as before.
  const climate=app._tbpaClimate;
  const climateScore=climate ? tbpaClimateTestScore(p,climate) : null;
  let finalScore=baseScore;
  if(Number.isFinite(climateScore)){
    finalScore=(baseScore*0.80)+(climateScore*0.20);
  }

  const area=Number(f.length)*Number(f.width);
  const density=f.density==="1"?0.75:f.density==="3"?1.25:1;
  const plantArea=Number(String(p.area??"").replace(",","."))||1; const count=Math.max(1,Math.round(area/plantArea*density));

  const safety=tbpaSafetyStatus(p,f);
  return {
    score:Math.max(1,Math.min(100,Math.round(finalScore))),
    baseScore:Math.round(baseScore),
    climateScore:Number.isFinite(climateScore)?Math.round(climateScore):null,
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


/* CLIMATE TEST SCORE START */
function tbpaClimateTestScore(plant, climate) {
  if (!climate || !plant) return null;

  // CLIMATE V3 — production scoring layer.
  // Climate suitability is calculated separately and then blended into the
  // existing plant suitability score at 20% weight. This keeps the existing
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
  const list=app.querySelector(".tbpa-results-list"); list.innerHTML="";
  const safetyRequested=String(f.pets||"")!=="" || String(f.children||"")!=="";
  if(safetyRequested){
    const unknownCount=plants.filter(p=>tbpaSafetyStatus(p,f).status==="unknown").length;
    const cautionCount=plants.filter(p=>tbpaSafetyStatus(p,f).status==="caution").length;
    const notice=document.createElement("div");
    notice.className="tbpa-safety-note";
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
      label.innerHTML=`<input type="checkbox" class="tbpa-combination-choice" value="${esc(x.p.name)}" data-name="${esc(x.p.name)}" aria-label="${esc(tbpaR("choosePlantAria","Choose %s for the planting combination").replace("%s",x.p.name))}">${imageButton}<span><strong>${esc(x.p.name)}</strong><small>${x.score}%</small><small class="tbpa-picker-quantity">± ${x.count} ${tbpaR(x.count===1?"plant":"plants","plants")} ${tbpaR("atFullPlantingDensity","at full planting density")}</small></span>`;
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
          lightbox.innerHTML='<button type="button" class="tbpa-image-lightbox-close" aria-label="Close">×</button><img src="" alt="">';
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
  if(configuredGlobalShopLinks.length){ const note=document.createElement("p"); note.className="tbpa-affiliate-note"; note.textContent=(TBPA_DATA.shopSettings&&TBPA_DATA.shopSettings.disclosure)||"Links to webshops may be affiliate links."; list.parentNode.insertBefore(note,list); }
  rows.forEach(x=>{
    const p=x.p, card=document.createElement("article"); card.className="tbpa-card";
    const configuredShopLinks=Array.isArray(TBPA_DATA.shopLinks)?TBPA_DATA.shopLinks:[]; const shopLinks=[];
    configuredShopLinks.forEach(link=>{const url=shopUrl((link&&link.url)||"",p.name);if(url)shopLinks.push(`<a class="tbpa-link shop" data-tbpa-plant="${esc(p.name)}" target="_blank" rel="noopener" href="${url}">${tbpaR("whereToBuy","Where to buy")}</a>`);});
    card.innerHTML=`${tbpaPlantImageHtml(p)}<div class="tbpa-card-head"><div><h3>${esc(p.name)}</h3><div class="tbpa-meta"><span class="tbpa-pill">${esc(sunLabel(p.sun))}</span><span class="tbpa-pill">📍 ${esc(tbpaTranslateControlledValue(p.best_place||"—"))}</span><span class="tbpa-pill">🌱 ± ${x.count} ${tbpaR(x.count===1?"plant":"plants","plants")}</span><span class="tbpa-pill">✂️ ${tbpaR("maintenance","maintenance")} ${p.maintenance}/3</span><span class="tbpa-pill">🌸 ${esc(tbpaTranslateControlledValue(p.flowering||tbpaR("unknown","Unknown")))}</span></div></div><div class="tbpa-score">${x.score}%</div></div><p class="tbpa-quantity"><strong>🌱 ± ${x.count} ${tbpaR(x.count===1?"plant":"plants","plants")}</strong><br><span>${esc(tbpaR("mainPlantingHelp","When you use this plant as the main planting."))}</span></p><p>${esc(p.note||"")}</p>${shopLinks.length?`<div class="tbpa-card-actions">${shopLinks.join('')}</div>`:''}`;
    
    if(safetyRequested && x.safetyStatus!=="safe"){
      const safetyEl=document.createElement("div");
      safetyEl.className="tbpa-safety-card-note";
      safetyEl.textContent=x.safetyStatus==="caution"
        ? tbpaSafetyCautionText(f)
        : tbpaSafetyUnknownText(f);
      card.appendChild(safetyEl);
    }
    const climate = app._tbpaClimate;
    const climateScore = climate ? tbpaClimateTestScore(p, climate) : null;
    if (climate) {
      const climateEl=document.createElement("div");
      climateEl.className="tbpa-climate-test-score";
      climateEl.textContent = climateScore !== null
        ? tbpaR('climateTest','Klimaat-test') + ": " + climateScore + "% · " + tbpaR('climateWeighted20','weegt 20% mee')
        : tbpaTranslateTextValue("Klimaat-test: gegevens onvolledig · nog niet meegerekend");
      card.appendChild(climateEl);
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
    .filter(x=>x.p && x.p.name && (Number(String(x.p.area??"").replace(",","."))||1)>0 && !x.safetyExcluded)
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
  const lang=(window.TBPA_DATA && TBPA_DATA.language) ? TBPA_DATA.language : 'nl';
  if(lang==='nl') return fallback;
  const labels={
    en:{
      NL_WEST:'Western Netherlands',NL_NORTH:'Northern Netherlands',NL_EAST:'Eastern Netherlands',NL_SOUTH:'Southern Netherlands',
      BE_COAST:'Belgian Coast',BE_CENTER:'Central Belgium',BE_ARDENNES:'Belgian Ardennes',
      DE_NORTHWEST:'Northwestern Germany',DE_NORTH:'Northern Germany',DE_EAST:'Eastern Germany',DE_WEST:'Western Germany',DE_CENTER:'Central Germany',DE_SOUTHWEST:'Southwestern Germany',DE_SOUTHEAST:'Southeastern Germany',DE_ALPINE:'German Alpine region',
      FR_NORTHWEST:'Northwestern France',FR_NORTH:'Northern France',FR_NORTHEAST:'Northeastern France',FR_WEST:'Western France',FR_CENTER:'Central France',FR_SOUTHWEST:'Southwestern France',FR_SOUTHEAST:'Southeastern France',FR_MEDITERRANEAN:'Mediterranean France',FR_ALPINE:'French Alps',FR_CORSICA:'Corsica',
      LU_CENTER:'Luxembourg',AT_EAST:'Eastern Austria',AT_NORTH:'Northern Austria',AT_ALPINE:'Austrian Alps',AT_SOUTH:'Southern Austria',
      CH_WEST:'Western Switzerland',CH_CENTRAL:'Central Switzerland',CH_ALPINE:'Swiss Alps',CH_EAST:'Eastern Switzerland',
      ES_ATLANTIC:'Atlantic Spain',ES_INTERIOR:'Inland Spain',ES_MEDITERRANEAN:'Mediterranean Spain',ES_SOUTH:'Southern Spain',ES_ISLANDS:'Spanish Islands',
      PT_NORTH:'Northern Portugal',PT_CENTER:'Central Portugal',PT_SOUTH:'Southern Portugal',PT_ISLANDS:'Portuguese Islands',
      IT_NORTH:'Northern Italy',IT_CENTER:'Central Italy',IT_SOUTH:'Southern Italy',IT_ISLANDS:'Italian Islands',IT_ALPINE:'Italian Alps',
      GB_GENERIC:'United Kingdom',IE_GENERIC:'Ireland',DK_EAST:'Eastern Denmark',DK_WEST:'Western Denmark',
      NO_SOUTH:'Southern/Eastern Norway',NO_WEST:'Western Norway',NO_CENTRAL:'Central Norway',NO_NORTH:'Northern Norway',
      SE_SOUTH:'Southern Sweden',SE_CENTRAL:'Central Sweden',SE_NORTH:'Northern Sweden',FI_SOUTH:'Southern Finland',FI_CENTRAL:'Central Finland',FI_NORTH:'Northern Finland'
    },
    fr:{
      NL_WEST:'Ouest des Pays-Bas',NL_NORTH:'Nord des Pays-Bas',NL_EAST:'Est des Pays-Bas',NL_SOUTH:'Sud des Pays-Bas',
      BE_COAST:'Côte belge',BE_CENTER:'Belgique centrale',BE_ARDENNES:'Ardennes belges',
      DE_NORTHWEST:'Nord-ouest de l’Allemagne',DE_NORTH:'Nord de l’Allemagne',DE_EAST:'Est de l’Allemagne',DE_WEST:'Ouest de l’Allemagne',DE_CENTER:'Allemagne centrale',DE_SOUTHWEST:'Sud-ouest de l’Allemagne',DE_SOUTHEAST:'Sud-est de l’Allemagne',DE_ALPINE:'Région alpine allemande',
      FR_NORTHWEST:'Nord-ouest de la France',FR_NORTH:'Nord de la France',FR_NORTHEAST:'Nord-est de la France',FR_WEST:'Ouest de la France',FR_CENTER:'Centre de la France',FR_SOUTHWEST:'Sud-ouest de la France',FR_SOUTHEAST:'Sud-est de la France',FR_MEDITERRANEAN:'France méditerranéenne',FR_ALPINE:'Alpes françaises',FR_CORSICA:'Corse',
      LU_CENTER:'Luxembourg',AT_EAST:'Est de l’Autriche',AT_NORTH:'Nord de l’Autriche',AT_ALPINE:'Alpes autrichiennes',AT_SOUTH:'Sud de l’Autriche',
      CH_WEST:'Ouest de la Suisse',CH_CENTRAL:'Suisse centrale',CH_ALPINE:'Alpes suisses',CH_EAST:'Est de la Suisse',
      ES_ATLANTIC:'Espagne atlantique',ES_INTERIOR:'Intérieur de l’Espagne',ES_MEDITERRANEAN:'Espagne méditerranéenne',ES_SOUTH:'Sud de l’Espagne',ES_ISLANDS:'Îles espagnoles',
      PT_NORTH:'Nord du Portugal',PT_CENTER:'Centre du Portugal',PT_SOUTH:'Sud du Portugal',PT_ISLANDS:'Îles portugaises',
      IT_NORTH:'Nord de l’Italie',IT_CENTER:'Centre de l’Italie',IT_SOUTH:'Sud de l’Italie',IT_ISLANDS:'Îles italiennes',IT_ALPINE:'Alpes italiennes',
      GB_GENERIC:'Royaume-Uni',IE_GENERIC:'Irlande',DK_EAST:'Est du Danemark',DK_WEST:'Ouest du Danemark',
      NO_SOUTH:'Sud/est de la Norvège',NO_WEST:'Ouest de la Norvège',NO_CENTRAL:'Norvège centrale',NO_NORTH:'Nord de la Norvège',
      SE_SOUTH:'Sud de la Suède',SE_CENTRAL:'Suède centrale',SE_NORTH:'Nord de la Suède',FI_SOUTH:'Sud de la Finlande',FI_CENTRAL:'Finlande centrale',FI_NORTH:'Nord de la Finlande'
    },
    de:{
      NL_WEST:'Westniederlande',NL_NORTH:'Nordniederlande',NL_EAST:'Ostniederlande',NL_SOUTH:'Südniederlande',
      BE_COAST:'Belgische Küste',BE_CENTER:'Zentralbelgien',BE_ARDENNES:'Belgische Ardennen',
      DE_NORTHWEST:'Nordwestdeutschland',DE_NORTH:'Norddeutschland',DE_EAST:'Ostdeutschland',DE_WEST:'Westdeutschland',DE_CENTER:'Mitteldeutschland',DE_SOUTHWEST:'Südwestdeutschland',DE_SOUTHEAST:'Südostdeutschland',DE_ALPINE:'Deutsche Alpenregion',
      FR_NORTHWEST:'Nordwestfrankreich',FR_NORTH:'Nordfrankreich',FR_NORTHEAST:'Nordostfrankreich',FR_WEST:'Westfrankreich',FR_CENTER:'Zentralfrankreich',FR_SOUTHWEST:'Südwestfrankreich',FR_SOUTHEAST:'Südostfrankreich',FR_MEDITERRANEAN:'Mediterranes Frankreich',FR_ALPINE:'Französische Alpen',FR_CORSICA:'Korsika',
      LU_CENTER:'Luxemburg',AT_EAST:'Ostösterreich',AT_NORTH:'Nordösterreich',AT_ALPINE:'Österreichische Alpen',AT_SOUTH:'Südösterreich',
      CH_WEST:'Westschweiz',CH_CENTRAL:'Zentralschweiz',CH_ALPINE:'Schweizer Alpen',CH_EAST:'Ostschweiz',
      ES_ATLANTIC:'Atlantisches Spanien',ES_INTERIOR:'Spanisches Binnenland',ES_MEDITERRANEAN:'Mediterranes Spanien',ES_SOUTH:'Südspanien',ES_ISLANDS:'Spanische Inseln',
      PT_NORTH:'Nordportugal',PT_CENTER:'Zentralportugal',PT_SOUTH:'Südportugal',PT_ISLANDS:'Portugiesische Inseln',
      IT_NORTH:'Norditalien',IT_CENTER:'Mittelitalien',IT_SOUTH:'Süditalien',IT_ISLANDS:'Italienische Inseln',IT_ALPINE:'Italienische Alpen',
      GB_GENERIC:'Vereinigtes Königreich',IE_GENERIC:'Irland',DK_EAST:'Ostdänemark',DK_WEST:'Westdänemark',
      NO_SOUTH:'Süd-/Ostnorwegen',NO_WEST:'Westnorwegen',NO_CENTRAL:'Mittelnorwegen',NO_NORTH:'Nordnorwegen',
      SE_SOUTH:'Südschweden',SE_CENTRAL:'Mittelschweden',SE_NORTH:'Nordschweden',FI_SOUTH:'Südfinnland',FI_CENTRAL:'Mittelfinnland',FI_NORTH:'Nordfinnland'
    }
  };
  return (labels[lang] && labels[lang][profileId]) ? labels[lang][profileId] : fallback;
}

function tbpaClimateProfileLabel(label){
  const lang=(window.TBPA_DATA && TBPA_DATA.language) ? TBPA_DATA.language : 'nl';
  if(lang==='nl') return label;
  const labels={
    en:{'Koel klimaat':'Cool climate','Gematigd koel klimaat':'Temperate cool climate','Gematigd en droger klimaat':'Temperate and drier climate','Gematigd klimaat':'Temperate climate','Warm en droog klimaat':'Warm and dry climate','Warm klimaat':'Warm climate','Warm en vochtig klimaat':'Warm and humid climate'},
    fr:{'Koel klimaat':'Climat frais','Gematigd koel klimaat':'Climat tempéré frais','Gematigd en droger klimaat':'Climat tempéré et plus sec','Gematigd klimaat':'Climat tempéré','Warm en droog klimaat':'Climat chaud et sec','Warm klimaat':'Climat chaud','Warm en vochtig klimaat':'Climat chaud et humide'},
    de:{'Koel klimaat':'Kühles Klima','Gematigd koel klimaat':'Gemäßigt kühles Klima','Gematigd en droger klimaat':'Gemäßigtes und trockeneres Klima','Gematigd klimaat':'Gemäßigtes Klima','Warm en droog klimaat':'Warmes und trockenes Klima','Warm klimaat':'Warmes Klima','Warm en vochtig klimaat':'Warmes und feuchtes Klima'}
  };
  return (labels[lang] && labels[lang][label]) ? labels[lang][label] : label;
}

function tbpaClimateUnit(kind){
  const lang=(window.TBPA_DATA && TBPA_DATA.language) ? TBPA_DATA.language : 'nl';
  if(kind==='precip') return lang==='en'?'mm/year':(lang==='fr'?'mm/an':(lang==='de'?'mm/Jahr':'mm/jaar'));
  if(kind==='wind') return lang==='en'?'km/h':(lang==='fr'?'km/h':(lang==='de'?'km/h':'km/u'));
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
      var lines='<strong>Klimaatprofiel bepaald</strong><br>'+
        'Regio: '+escapeHtml(regionLabel)+elev+'<br>'+
        'Profiel: '+escapeHtml(profileLabel);
      if(c.temperature_mean !== null) lines+='<br>Gemiddelde temperatuur: '+escapeHtml(c.temperature_mean)+' °C';
      if(c.temperature_min !== null) lines+='<br>Laagste gemeten daggemiddelde: '+escapeHtml(c.temperature_min)+' °C';
      if(c.temperature_max !== null) lines+='<br>Hoogste gemeten daggemiddelde: '+escapeHtml(c.temperature_max)+' °C';
      if(c.precipitation !== null) lines+='<br>Neerslag: '+escapeHtml(c.precipitation)+' '+tbpaClimateUnit('precip');
      if(c.wind !== null) lines+='<br>Gemiddelde windsnelheid: '+escapeHtml(c.wind)+' '+tbpaClimateUnit('wind');
      if(c.weather_error){
        lines+='<br><small>Klimaatwaarden konden tijdelijk niet worden opgehaald. De locatie is wel bepaald.</small>';
      } else { 
        if(c.weather_error || (c.temperature_mean===null && c.precipitation===null && c.wind===null)){
          lines+='<br><small>De klimaatwaarden zijn momenteel niet beschikbaar. De locatie is wel bepaald.</small>';
        } else {
          lines+='<br><small>Bron: '+escapeHtml(c.data_source||'klimaatdata')+' · Referentieperiode: 1991–2020. Volledig ingevulde plant-klimaatgegevens worden voor 20% meegenomen in de plantenscore.</small>';
        }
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
        else if(node.nodeType===3 && node.parentElement) {
          const t=tbpaTranslateTextValue(node.nodeValue);
          if(t!==node.nodeValue) node.nodeValue=t;
        }
      });
    });
  });
  observer.observe(app,{childList:true,subtree:true});
});


function tbpaPlantDisplayTranslation(plant, index) {
  if (!plant || !window.TBPA_DATA || !TBPA_DATA.plantI18n) return plant;
  const id=String((plant.id!==undefined && plant.id!==null) ? plant.id : index);
  let tr=TBPA_DATA.plantI18n[id];
  if(!tr && plant.name) {
    Object.keys(TBPA_DATA.plantI18n).some(function(k){
      const c=TBPA_DATA.plantI18n[k];
      if(c && c.sourceName===plant.name){ tr=c; return true; }
      return false;
    });
  }
  if(!tr) return plant;
  const copy=Object.assign({},plant);
  copy._tbpaSourceName = tr.sourceName || plant.name || '';
  if(tr.name && Object.prototype.hasOwnProperty.call(copy,'name')) copy.name=tr.name;
  if(tr.values) Object.keys(tr.values).forEach(function(k){ if(Object.prototype.hasOwnProperty.call(copy,k)) copy[k]=tr.values[k]; });
  return copy;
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
  select.value = /^(nl|en|fr|de)$/.test(saved) ? saved : '';
  select.addEventListener('change', function(){
    if (/^(nl|en|fr|de)$/.test(this.value)) {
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



/* FloraSelector Pro Projects - DEV16 native WordPress customer accounts, no PIN, in-page modal UI + logout */
document.addEventListener('DOMContentLoaded',function(){
 const app=document.querySelector('[data-tbpa]'); if(!app||!window.TBPA_DATA||!TBPA_DATA.projects||!TBPA_DATA.projects.enabled)return;
 const cfg=TBPA_DATA.projects, t=cfg.i18n||{}, saveBtn=app.querySelector('.tbpa-project-save'), openBtns=Array.from(app.querySelectorAll('.tbpa-project-open')), registerBtns=Array.from(app.querySelectorAll('.tbpa-project-register')), loginBtns=Array.from(app.querySelectorAll('.tbpa-project-login')), status=app.querySelector('.tbpa-project-status'), accountState=app.querySelector('.tbpa-project-account-state');
 function post(action,data){const body=new URLSearchParams(Object.assign({action:action,nonce:cfg.nonce},data||{}));return fetch(TBPA_DATA.ajaxUrl,{method:'POST',credentials:'same-origin',headers:{'Content-Type':'application/x-www-form-urlencoded;charset=UTF-8','Accept':'application/json'},body:body.toString(),redirect:'follow'}).then(async r=>{const text=await r.text();let x;try{x=JSON.parse(text);}catch(e){throw new Error('FloraSelector received an invalid server response. Please reload the page and try again.');}if(x===-1)throw new Error(t.sessionExpired||'Your FloraSelector session could not be verified. Please log in again.');if(!x||typeof x.success==='undefined')throw new Error('FloraSelector received an invalid project response.');if(!x.success)throw new Error((x.data&&x.data.message)||'Project action failed.');return x.data;});}
 function snapshot(){const fields={};app.querySelectorAll('input[name],select[name],textarea[name]').forEach(el=>{if(el.closest('.tbpa-project-modal'))return;if(el.type==='checkbox'||el.type==='radio'){if(!fields[el.name])fields[el.name]=[];if(el.checked)fields[el.name].push(el.value);}else fields[el.name]=el.value;});return{version:4,fields:fields,summary:(app.querySelector('.tbpa-summary')||{}).textContent||'',results_html:(app.querySelector('.tbpa-results-list')||{}).innerHTML||'',combination_html:(app.querySelector('.tbpa-combination-result')||{}).innerHTML||'',saved_at:new Date().toISOString()};}
 function restore(d){if(!d||!d.fields)return;Object.keys(d.fields).forEach(n=>{app.querySelectorAll('[name="'+CSS.escape(n)+'"]').forEach(el=>{const v=d.fields[n];if(el.type==='checkbox'||el.type==='radio')el.checked=Array.isArray(v)&&v.indexOf(el.value)>=0;else el.value=v;el.dispatchEvent(new Event('change',{bubbles:true}));});});const s=app.querySelector('.tbpa-summary'),r=app.querySelector('.tbpa-results-list'),c=app.querySelector('.tbpa-combination-result');if(s)s.textContent=d.summary||'';if(r)r.innerHTML=d.results_html||'';if(c)c.innerHTML=d.combination_html||'';app.querySelectorAll('.tbpa-step').forEach(x=>x.classList.remove('is-active'));const step=app.querySelector('[data-step="4"]');if(step)step.classList.add('is-active');window.scrollTo({top:app.getBoundingClientRect().top+window.scrollY-20,behavior:'smooth'});}
 function setAccount(d){cfg.loggedIn=true;cfg.customerName=d.name||'';cfg.customerEmail=d.email||'';if(d.nonce)cfg.nonce=d.nonce;if(accountState)accountState.textContent=(cfg.customerName||cfg.customerEmail)?('✓ '+(cfg.customerName||cfg.customerEmail)):'';}
 function esc(s){return String(s==null?'':s).replace(/[&<>"]/g,c=>({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;'}[c]));}
 let modal=app.querySelector('.tbpa-project-modal');
 if(!modal){modal=document.createElement('div');modal.className='tbpa-project-modal';modal.hidden=true;modal.innerHTML='<div class="tbpa-project-modal-backdrop" data-close="1"></div><div class="tbpa-project-dialog" role="dialog" aria-modal="true" aria-labelledby="tbpa-project-dialog-title"><button type="button" class="tbpa-project-dialog-x" data-close="1" aria-label="'+esc(t.close||'Close')+'">×</button><h2 id="tbpa-project-dialog-title"></h2><div class="tbpa-project-dialog-body"></div></div>';app.appendChild(modal);modal.addEventListener('click',e=>{if(e.target&&e.target.getAttribute('data-close')==='1')closeModal();});document.addEventListener('keydown',e=>{if(e.key==='Escape'&&!modal.hidden)closeModal();});}
 const title=modal.querySelector('#tbpa-project-dialog-title'), body=modal.querySelector('.tbpa-project-dialog-body');
 function closeModal(){modal.hidden=true;body.innerHTML='';document.body.classList.remove('tbpa-project-modal-open');}
 function showModal(head,html){title.textContent=head||'';body.innerHTML=html;modal.hidden=false;document.body.classList.add('tbpa-project-modal-open');const f=body.querySelector('input,button,select,textarea');if(f)setTimeout(()=>f.focus(),20);}
 function errorBox(msg){const e=body.querySelector('.tbpa-project-form-error');if(e){e.textContent=msg||'';e.hidden=!msg;}}
 function accountChoice(after){showModal(t.accountNeeded||'FloraSelector account','<p>'+esc(t.accountNeeded||'Create an account or log in to save your projects.')+'</p><div class="tbpa-project-choice"><button type="button" class="tbpa-project-register-choice">'+esc(t.register||'Create account')+'</button><button type="button" class="tbpa-project-login-choice">'+esc(t.login||'Log in')+'</button></div>');body.querySelector('.tbpa-project-register-choice').onclick=()=>showRegister(after);body.querySelector('.tbpa-project-login-choice').onclick=()=>showLogin(after);}
 function showRegister(after){showModal(t.registerTitle||t.register||'Create account','<p>'+esc(t.registerHelp||'Registration is required to save and reopen your projects.')+'</p><form class="tbpa-project-form"><label>'+esc(t.name||'Name')+'<input name="name" type="text" autocomplete="name" required></label><label>'+esc(t.email||'Email address')+'<input name="email" type="email" autocomplete="email" required></label><label>'+esc(t.password||'Password')+'<input name="password" type="password" autocomplete="new-password" minlength="8" required><small>Minimum 8 characters</small></label><div class="tbpa-project-form-error" hidden></div><div class="tbpa-project-form-actions"><button type="submit">'+esc(t.register||'Create account')+'</button><button type="button" class="tbpa-project-secondary" data-close="1">'+esc(t.cancel||'Cancel')+'</button></div></form>');const f=body.querySelector('form');f.onsubmit=e=>{e.preventDefault();errorBox('');const fd=new FormData(f);post('tbpa_project_register',{name:fd.get('name'),email:fd.get('email'),password:fd.get('password')}).then(d=>{setAccount(d);closeModal();if(status)status.textContent=t.registerSuccess||'';if(after)after();}).catch(err=>errorBox(err.message));};}
 function showForgotPassword(prefill){showModal(t.forgotTitle||'Reset password','<p>'+esc(t.forgotHelp||'Enter your email address to receive a password reset link.')+'</p><form class="tbpa-project-form"><label>'+esc(t.email||'Email address')+'<input name="email" type="email" autocomplete="email" required value="'+esc(prefill||'')+'"></label><div class="tbpa-project-form-error" hidden></div><div class="tbpa-project-form-success" hidden></div><div class="tbpa-project-form-actions"><button type="submit">'+esc(t.forgotSend||'Send reset link')+'</button><button type="button" class="tbpa-project-secondary tbpa-project-back-login">'+esc(t.login||'Log in')+'</button></div></form>');const f=body.querySelector('form');body.querySelector('.tbpa-project-back-login').onclick=()=>showLogin();f.onsubmit=e=>{e.preventDefault();errorBox('');const fd=new FormData(f),submit=f.querySelector('button[type="submit"]');submit.disabled=true;post('tbpa_project_forgot_password',{email:fd.get('email')}).then(d=>{const ok=body.querySelector('.tbpa-project-form-success');if(ok){ok.textContent=d.message||t.forgotSent||'If the account exists, a reset link has been sent.';ok.hidden=false;}submit.disabled=false;}).catch(err=>{submit.disabled=false;errorBox(err.message);});};}
 function showLogin(after){showModal(t.loginTitle||t.login||'Log in','<form class="tbpa-project-form"><label>'+esc(t.email||'Email address')+'<input name="email" type="email" autocomplete="email" required></label><label>'+esc(t.password||'Password')+'<input name="password" type="password" autocomplete="current-password" required></label><button type="button" class="tbpa-project-forgot-link">'+esc(t.forgotPassword||'Forgot password?')+'</button><div class="tbpa-project-form-error" hidden></div><div class="tbpa-project-form-actions"><button type="submit">'+esc(t.login||'Log in')+'</button><button type="button" class="tbpa-project-secondary" data-close="1">'+esc(t.cancel||'Cancel')+'</button></div></form>');const f=body.querySelector('form');body.querySelector('.tbpa-project-forgot-link').onclick=()=>showForgotPassword((f.querySelector('[name="email"]')||{}).value||'');f.onsubmit=e=>{e.preventDefault();errorBox('');const fd=new FormData(f);post('tbpa_project_login',{email:fd.get('email'),password:fd.get('password')}).then(d=>{setAccount(d);closeModal();if(status)status.textContent=t.loginSuccess||'';if(after)after();}).catch(err=>errorBox(err.message));};}
 function requireAccount(after){if(cfg.loggedIn){after();return;}accountChoice(after);}
 function showSave(){showModal(t.saveTitle||t.save||'Save project','<form class="tbpa-project-form"><label>'+esc(t.projectName||'Project name')+'<input name="project_name" type="text" required></label><div class="tbpa-project-form-error" hidden></div><div class="tbpa-project-form-actions"><button type="submit">'+esc(t.save||'Save project')+'</button><button type="button" class="tbpa-project-secondary" data-close="1">'+esc(t.cancel||'Cancel')+'</button></div></form>');const f=body.querySelector('form');f.onsubmit=e=>{e.preventDefault();errorBox('');const name=new FormData(f).get('project_name');const loc=[(app.querySelector('[name="country"]')||{}).value||'',(app.querySelector('[name="postcode"]')||{}).value||''].filter(Boolean).join(' ');post('tbpa_project_save',{project_name:name,project_location:loc,language:TBPA_DATA.language||'',project_data:JSON.stringify(snapshot())}).then(d=>{closeModal();if(status)status.textContent=d.message||t.saved||'Project saved.';}).catch(err=>errorBox(err.message));};}
 function bindLogout(){const b=body.querySelector('[data-project-logout]');if(!b)return;b.onclick=()=>{b.disabled=true;post('tbpa_project_logout').then(()=>{cfg.loggedIn=false;cfg.customerName='';cfg.customerEmail='';if(accountState)accountState.textContent='';closeModal();window.location.reload();}).catch(err=>{b.disabled=false;errorBox(err.message);});};}
 function projectFooter(){return '<div class="tbpa-project-form-actions tbpa-project-list-footer"><button type="button" class="tbpa-project-secondary" data-close="1">'+esc(t.close||'Close')+'</button><button type="button" class="tbpa-project-logout-button" data-project-logout="1">'+esc(t.logout||'Log out')+'</button></div>';}
 function showProjects(){showModal(t.openTitle||t.open||'My projects','<div class="tbpa-project-loading">…</div>');post('tbpa_project_list').then(d=>{const ps=d.projects||[];if(!ps.length){body.innerHTML='<p>'+esc(t.noProjects||'You do not have any saved projects yet.')+'</p>'+projectFooter();bindLogout();return;}body.innerHTML='<div class="tbpa-project-list">'+ps.map(p=>'<div class="tbpa-project-list-item" data-project-row="'+Number(p.id)+'"><div><strong>'+esc(p.project_name)+'</strong>'+(p.project_location?'<small>'+esc(p.project_location)+'</small>':'')+(p.updated_at?'<small>'+esc(p.updated_at)+'</small>':'')+'</div><div class="tbpa-project-list-actions"><button type="button" data-project-open="'+Number(p.id)+'">'+esc(t.openButton||'Open')+'</button><button type="button" class="tbpa-project-delete-button" data-project-delete="'+Number(p.id)+'">'+esc(t.deleteButton||'Delete')+'</button></div></div>').join('')+'</div>'+projectFooter();bindLogout();body.querySelectorAll('[data-project-open]').forEach(b=>b.onclick=()=>{b.disabled=true;post('tbpa_project_get',{id:b.getAttribute('data-project-open')}).then(d2=>{if(d2&&d2.project){restore(d2.project.project_data);closeModal();if(status)status.textContent=(t.open||'Opened')+': '+d2.project.project_name;}}).catch(err=>{b.disabled=false;errorBox(err.message);});});body.querySelectorAll('[data-project-delete]').forEach(b=>b.onclick=()=>{const id=b.getAttribute('data-project-delete');if(!window.confirm(t.deleteConfirm||'Are you sure you want to delete this project?'))return;b.disabled=true;post('tbpa_project_delete',{id:id}).then(d2=>{const row=body.querySelector('[data-project-row="'+CSS.escape(String(id))+'"]');if(row)row.remove();if(status)status.textContent=d2.message||t.deleted||'Project deleted.';if(!body.querySelector('[data-project-row]')){body.innerHTML='<p>'+esc(t.noProjects||'You do not have any saved projects yet.')+'</p>'+projectFooter();bindLogout();}}).catch(err=>{b.disabled=false;window.alert(err.message);});});}).catch(err=>{body.innerHTML='<div class="tbpa-project-form-error">'+esc(err.message)+'</div>';});}
 app.querySelectorAll('.tbpa-project-account-home,.tbpa-project-actions').forEach(el=>{el.hidden=false;el.style.display='';});
 registerBtns.forEach(b=>b.addEventListener('click',()=>showRegister()));
 loginBtns.forEach(b=>b.addEventListener('click',()=>showLogin()));
 if(cfg.loggedIn)setAccount({name:cfg.customerName,email:cfg.customerEmail,nonce:cfg.nonce});
 if(saveBtn)saveBtn.addEventListener('click',()=>requireAccount(showSave));
 openBtns.forEach(openBtn=>openBtn.addEventListener('click',()=>requireAccount(showProjects)));
});
