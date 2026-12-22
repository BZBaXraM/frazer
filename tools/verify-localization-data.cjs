const fs=require('fs'),assert=require('assert/strict');
const before=JSON.parse(fs.readFileSync('audit/pre-localization.json','utf8'));
const after=JSON.parse(fs.readFileSync('audit/after-localization.json','utf8'));
const payload=JSON.parse(fs.readFileSync('migrations/localizations.json','utf8'));
const enPages=before.localizator_content.filter(r=>r.key==='en');
const enTvs=before.localizator_tmplvar_contentvalues.filter(r=>r.key==='en');
const enLex=before.lexicon_entries.filter(r=>r.language==='en');
assert.deepEqual(after.localizator_content.filter(r=>r.key==='en'),enPages,'English pages changed');
assert.deepEqual(after.localizator_tmplvar_contentvalues.filter(r=>r.key==='en'),enTvs,'English TVs changed');
assert.deepEqual(after.lexicon_entries.filter(r=>r.language==='en'&&r.name!=='loc_close'),enLex,'Existing English lexicon changed');
assert.equal(after.lexicon_entries.find(r=>r.language==='en'&&r.name==='loc_close')?.value,'Close');
let checks=0;
for(const [lang,data] of Object.entries(payload.languages)){
 const pages=after.localizator_content.filter(r=>r.key===lang);assert.equal(pages.length,25,lang+' page count');
 for(const en of enPages){const row=pages.find(r=>r.resource_id===en.resource_id);assert.ok(row,lang+' page '+en.resource_id);for(const [field,value]of Object.entries(data.pages[en.resource_id]))assert.equal(row[field],value,lang+' '+en.resource_id+' '+field);assert.equal(!!row.content,!!en.content,'Body presence must match English');checks++;}
 for(const en of enTvs){const row=after.localizator_tmplvar_contentvalues.find(r=>r.contentid===en.contentid&&r.tmplvarid===en.tmplvarid&&r.key===lang);assert.ok(row,lang+' TV '+en.contentid+'/'+en.tmplvarid);assert.equal(row.value,data.tvs.find(v=>v.contentid===en.contentid&&v.tmplvarid===en.tmplvarid).value);const meta=after.site_tmplvars.find(t=>t.id===en.tmplvarid);if(meta.type==='migx'){const a=JSON.parse(row.value),b=JSON.parse(en.value);assert.deepEqual(a.map(r=>r.MIGX_id),b.map(r=>r.MIGX_id));for(let i=0;i<a.length;i++)for(const k of ['ico','link'])if(k in b[i])assert.equal(a[i][k],b[i][k]);}else if(['formOn','productPrewiev','postPrewiev'].includes(meta.name))assert.equal(row.value,en.value);checks++;}
 for(const [name,value]of Object.entries(data.lexicon)){const row=after.lexicon_entries.find(r=>r.name===name&&r.language===lang&&r.namespace==='localizator'&&r.topic==='site');assert.equal(row?.value,value,lang+' lexicon '+name);checks++;}
}
console.log(`${checks} localized page/TV/lexicon records verified; English content unchanged (+ Close support label); MIGX IDs, images and targets match.`);
