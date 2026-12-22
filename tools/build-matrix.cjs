const fs=require('fs');
const source=process.argv[2]||'audit/source.json';
const out=process.argv[3]||'audit/matrix-before';
const d=JSON.parse(fs.readFileSync(source,'utf8'));
const languages=['en','az','ru','tr'];
const fields={1:['baseSliderTitle','baseSliderDesc','baseSliderBtn','baseSlider'],2:[],3:['serviceList'],4:['productPrewiev'],5:[],6:[],8:['clientsStepTitle','clientsStep','clientsList'],9:['contactList'],10:['companyList','companyTabTile','companyTab'],12:[]};
const tvByName=Object.fromEntries(d.site_tmplvars.map(t=>[t.name,t]));
const strip=s=>String(s||'').replace(/<[^>]*>/g,' ').replace(/&nbsp;/g,' ').trim();
function status(value,lang,type='text'){
 if(!strip(value))return 'НЕТ';
 if(type==='image')return fs.existsSync('local-site/'+value)?'ЕСТЬ · общий ресурс':'НЕТ ФАЙЛА';
 let inspect=value;
 if(type==='json'){try {const rows=JSON.parse(value);if(!Array.isArray(rows)||!rows.length)return 'НЕТ';inspect=rows.map(r=>`${r.title||''} ${r.desc||''}`).join(' ');if(rows.some(r=>!strip(r.title)||('desc' in r&&!strip(r.desc)&&!/<(?:iframe|img|video)\b/i.test(r.desc))))return 'НЕПОЛНО';}catch{return 'ОШИБКА JSON';}}
 if(lang==='en'&&(/[А-Яа-яЁё]/.test(inspect)||/^test$/i.test(strip(inspect))||/\+en/i.test(strip(inspect))||(type!=='flag'&&/^\d+$/.test(strip(inspect)))))return 'ЧЕРНОВИК';
 if(lang==='az'&&/^\+/.test(strip(inspect)))return 'ЧЕРНОВИК';
 return 'ЕСТЬ';
}
const rows=[];
for(const p of d.site_content.filter(p=>p.published==='1'&&!['3','4'].includes(p.id))){
 const translation=lang=>d.localizator_content.find(r=>r.resource_id===p.id&&r.key.toLowerCase()===lang);
 function add(block,getter,type,required=true){const row={id:p.id,page:p.pagetitle,uri:p.uri,block,required};for(const lang of languages){const v=getter(lang);row[lang]=status(v,lang,type);}rows.push(row);}
 add('Название страницы / меню',l=>translation(l)?.pagetitle);
 if(['3','4','5','10'].includes(p.template)||p.id==='16')add('Основной текст',l=>translation(l)?.content);
 if(p.template==='6')add('Вступление (необязательно)',l=>translation(l)?.introtext,'text',false);
 for(const name of fields[p.template]||[]){const tv=tvByName[name];add(name,l=>d.localizator_tmplvar_contentvalues.find(v=>v.contentid===p.id&&v.tmplvarid===tv.id&&v.key.toLowerCase()===l)?.value,tv.type==='migx'?'json':name==='productPrewiev'?'image':'text');}
 if([1,7,8,9,10,12,14].includes(+p.id))for(const name of ['formOn','formTitle','formDesc']){const tv=tvByName[name];add(name,l=>d.localizator_tmplvar_contentvalues.find(v=>v.contentid===p.id&&v.tmplvarid===tv.id&&v.key.toLowerCase()===l)?.value,name==='formOn'?'flag':'text');}
 add('SEO description',l=>translation(l)?.description);
}
const escape=s=>String(s).replaceAll('|','\\|').replaceAll('\n',' ');
let md='# Матрица «страница × язык × блок»\n\nИсточник: локальная база MODX, экспорт '+source+'. Состояние на 15.12.2026.\n\nЕСТЬ означает наличие данных, а не подтверждение точности перевода или актуальности сведений. ЧЕРНОВИК — обнаружен тестовый текст, кириллица в EN или числовая заглушка. НЕТ — нет собственного перевода блока; возможный автоматический fallback не считается локализацией. Общие изображения не требуют перевода. Пустые необязательные вступления не считаются дефектом.\n\n| ID | Страница | Блок | EN | AZ | RU | TR |\n|---|---|---|---|---|---|---|\n';
for(const r of rows)md+=`| ${r.id} | ${escape(r.page)} | ${r.block} | ${languages.map(l=>r[l]).join(' | ')} |\n`;
md+='\n## Неканонические ключи переводов\n\n';
for(const r of d.localizator_content.filter(r=>!languages.includes(r.key)))md+=`- Запись ${r.id}, ресурс ${r.resource_id}: \`${r.key}\`. ${languages.includes(r.key.toLowerCase())?'Отличается регистром.':'Нужна проверка дубля перед объединением.'}\n`;
md+='\n## Детализация составных блоков MIGX\n\nПроверка каждой строки внутри слайдеров, списков, контактов и вкладок. Сопоставление по MIGX_id; одинаковый ID не гарантирует смысловую эквивалентность переводов.\n\n| Страница ID | Блок / строка | Поле | EN | AZ | RU | TR |\n|---|---|---|---|---|---|---|\n';
for(const r of rows){const tv=tvByName[r.block];if(!tv||tv.type!=='migx')continue;
 const localized=Object.fromEntries(languages.map(l=>{const v=d.localizator_tmplvar_contentvalues.find(v=>v.contentid===r.id&&v.tmplvarid===tv.id&&v.key.toLowerCase()===l);try{return [l,JSON.parse(v?.value||'[]')];}catch{return[l,[]];}}));
 const ids=[...new Set(Object.values(localized).flat().map((v,i)=>v.MIGX_id||String(i)))];
 for(const id of ids){const get=l=>localized[l].find((v,i)=>(v.MIGX_id||String(i))===id);const sample=languages.map(get).find(Boolean);for(const field of ['title',...('desc' in sample?['desc']:[])]){md+=`| ${r.id} | ${r.block} #${id} | ${field} | ${languages.map(l=>{const v=get(l)?.[field];return /<(iframe|img|video)\b/i.test(v||'')?'ЕСТЬ · медиа':status(v,l);}).join(' | ')} |\n`;}}
}
fs.writeFileSync(out+'.md',md);fs.writeFileSync(out+'.json',JSON.stringify(rows,null,2));
console.log(JSON.stringify({blocks:rows.length,required:rows.filter(r=>r.required).length,summary:Object.fromEntries(languages.map(l=>[l,rows.filter(r=>r.required).reduce((a,r)=>(a[r[l]]=(a[r[l]]||0)+1,a),{})]))},null,2));
