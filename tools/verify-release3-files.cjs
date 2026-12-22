const fs=require('fs'),path=require('path'),crypto=require('crypto');
const root=path.resolve(__dirname,'../upgrade-lab/releases/modx3-rc2');
const manifest=JSON.parse(fs.readFileSync(path.join(root,'manifest.json'),'utf8').replace(/^\uFEFF/,''));
const checks=[];
function check(ok,name){checks.push({case:name,passed:!!ok});if(!ok)throw new Error(name);}
for(const file of manifest.files){const target=path.resolve(root,file.path);check(target.startsWith(root+path.sep),'Manifest path stays in candidate: '+file.path);const bytes=fs.readFileSync(target);check(bytes.length===file.bytes&&crypto.createHash('sha256').update(bytes).digest('hex').toUpperCase()===file.sha256,'SHA-256 '+file.path);}
for(const entry of ['setup','_qa','core/packages','info.php'])check(!fs.existsSync(path.join(root,'public_html',entry)),'Excluded '+entry);
check(fs.readdirSync(path.join(root,'public_html/core/cache')).includes('.htaccess'),'Core cache access rule present');
check(fs.readFileSync(path.join(root,'public_html/core/config/config.inc.php'),'utf8').includes("$table_prefix='gnvzduzv5ost_'"),'Lowercase physical table prefix');
check(fs.readFileSync(path.join(root,'docker/compose.yaml'),'utf8').includes('127.0.0.1:8084:80'),'Docker listener restricted to loopback');
check(fs.readFileSync(path.join(root,'public_html/assets/components/ajaxform/action.php'),'utf8').includes('http_response_code(410)'),'Legacy endpoint remains retired');
const summary={name:manifest.name,files:manifest.files.length,bytes:manifest.files.reduce((n,f)=>n+f.bytes,0),checks:checks.length,passed:checks.every(c=>c.passed),linuxDockerExecuted:false};
fs.writeFileSync(path.resolve(__dirname,'../upgrade-lab/modx3/audit/release3-files-tests.json'),JSON.stringify(summary,null,2));console.log(JSON.stringify(summary,null,2));
