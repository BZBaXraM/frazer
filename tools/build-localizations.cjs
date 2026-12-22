const fs=require('fs');
const d=JSON.parse(fs.readFileSync('audit/pre-localization.json','utf8'));
const t=require('./locale-texts.cjs');
const tvNames=Object.fromEntries(d.site_tmplvars.map(x=>[x.id,x.name]));
const enPages=d.localizator_content.filter(x=>x.key==='en');
const enTvs=d.localizator_tmplvar_contentvalues.filter(x=>x.key.toLowerCase()==='en');
const englishLexicon=d.lexicon_entries.filter(x=>x.language==='en'&&x.namespace==='localizator'&&x.topic==='site');
const out={source:'audit/pre-localization.json',languages:{}};
function html(s){return s.startsWith('<')?s:`<p>${s}</p>`;}
function replaceRows(value,titles,bodies){return JSON.stringify(JSON.parse(value).map((row,i)=>({...row,title:titles[i],...('desc' in row?{desc:html(bodies[i])}:{})})));}
for(const [i,lang] of t.languages.entries()){
 const pages={},tvs=[],lexicon={};
 for(const en of enPages){
  const id=en.resource_id,title=t.titles[id]?.[i];if(!title)throw Error('Missing title '+id);
  const sourcePage=d.site_content.find(x=>x.id===id);
  const content=t.content[id]?.[i];
  if(en.content&&!content)throw Error('Missing body '+lang+' '+id);
  const description=[`FLAZER: ${title}. Познакомьтесь с нашим производством гофрокартона и упаковки.`,`FLAZER: ${title}. Büzməli karton və qablaşdırma istehsalımızla tanış olun.`,`FLAZER: ${title}. Oluklu mukavva ve ambalaj üretimimizi keşfedin.`][i];
  pages[id]={pagetitle:title,longtitle:title,menutitle:title,seotitle:title,keywords:en.keywords||'',description,content:content?html(content):(en.content||''),introtext:id==='11'?t.text.news[i]:(en.introtext||''),active:'1'};
  if(id==='1')pages[id].description=[
   'Гофрокартон и упаковка FLAZER. Ознакомьтесь с нашей продукцией, производственными возможностями и услугами в Азербайджане.',
   'FLAZER-dən büzməli karton və qablaşdırma. Azərbaycanda məhsullarımız, istehsal imkanlarımız və xidmətlərimizlə tanış olun.',
   'FLAZER’den oluklu mukavva ve ambalaj. Azerbaycan’daki ürünlerimizi, üretim olanaklarımızı ve hizmetlerimizi keşfedin.'
  ][i];
  // Keep the same gallery and links; translate the image descriptions.
  if(id==='15')pages[id].content+=en.content.substring(en.content.indexOf('<p><a href="assets/uploads/')).replaceAll('Construction of the FLAZER production site',t.text.photoAlt[i]);
 }
 for(const en of enTvs){let value=en.value;const name=tvNames[en.tmplvarid];
  switch(name){
   case 'baseSliderTitle':value=t.text.hero[i];break;
   case 'baseSliderDesc':value='<ul>'+t.text.heroSteps[i].map(x=>`<li>${x}</li>`).join('')+'</ul>';break;
   case 'baseSliderBtn':value=t.text.heroBtn[i];break;
   case 'baseSlider':value=replaceRows(value,t.text.slider[i]);break;
   case 'formTitle':value=t.text.formTitle[i];break;
   case 'formDesc':value=t.text.formDesc[i];break;
   case 'serviceList':value=replaceRows(value,[t.text.serviceTitle[i]],[t.text.serviceDesc[i]]);break;
   case 'clientsStepTitle':value=t.text.stepsTitle[i];break;
   case 'clientsStep':value=replaceRows(value,t.text.steps[i].map(x=>x[0]),t.text.steps[i].map(x=>x[1]));break;
   case 'clientsList':value=replaceRows(value,t.text.clients[i].map(x=>x[0]),t.text.clients[i].map(x=>x[1]));break;
   case 'companyList':value=replaceRows(value,t.companyTitles[i],t.companyBodies[i]);break;
   case 'companyTab':value=replaceRows(value,t.equipmentTitles[i],t.equipmentBodies[i]);break;
   case 'companyTabTile':value=t.text.equipment[i];break;
   case 'contactList':{
    const rows=JSON.parse(value);rows.forEach((r,j)=>r.title=t.text.contactTitles[i][j]);
    const phones=[['+994503343387','+994 50 334 33 87'],['+79822391339','+7 982 239 13 39'],['+994504374550','+994 50 437 45 50']];
    rows[0].desc=`<h3 class="mb30">${t.text.contactHeading[i]}</h3><div class="contacts__row">`+phones.map(([tel,label],j)=>`<div class="contacts__item"><p><strong>${t.text.names[i][j]}</strong> — ${t.text.roles[i][j]}</p><p><a href="tel:${tel}">${label}</a></p></div>`).join('')+'</div>';
    rows[1].desc=`<p><a href="tel:+994502091187">+994 50 209 11 87</a><br><a href="mailto:info@flazer.az">info@flazer.az</a></p><p>${t.text.address[i]}</p><p>${t.text.hours[i]}</p>`;
    // The same map, with its displayed UI language matching the page.
    rows[2].desc=rows[2].desc.replace(/!1sru!2sru/g,`!1s${lang}!2s${lang}`);
    value=JSON.stringify(rows);break;
   }
   case 'formOn':case 'postPrewiev':case 'productPrewiev':break;
   default:throw Error('Untranslated TV '+name);
  }
  tvs.push({contentid:en.contentid,tmplvarid:en.tmplvarid,value});
 }
 for(const en of englishLexicon){if(!t.lexicon[en.name])throw Error('Missing lexicon '+en.name);lexicon[en.name]=t.lexicon[en.name][i];}
 lexicon.loc_close=t.lexicon.loc_close[i];
 out.languages[lang]={pages,tvs,lexicon};
}
// Reject incomplete payloads before touching the database.
for(const [lang,data] of Object.entries(out.languages)){
 for(const v of data.tvs){const tv=d.site_tmplvars.find(x=>x.id===v.tmplvarid);if(tv.type==='migx'){const a=JSON.parse(v.value),b=JSON.parse(enTvs.find(x=>x.contentid===v.contentid&&x.tmplvarid===v.tmplvarid).value);if(a.length!==b.length||a.some((x,i)=>!x.title||x.MIGX_id!==b[i].MIGX_id))throw Error('Invalid MIGX '+lang);}}
 if(Object.keys(data.pages).length!==25||Object.keys(data.lexicon).length!==englishLexicon.length+1)throw Error('Incomplete '+lang);
}
fs.writeFileSync('migrations/localizations.json',JSON.stringify(out,null,2));
console.log(Object.fromEntries(Object.entries(out.languages).map(([k,v])=>[k,{pages:Object.keys(v.pages).length,tvs:v.tvs.length,lexicon:Object.keys(v.lexicon).length}])));
