// Build an isolated acceptance package from the checked-in MODX 3 site and SQL.
const fs=require('fs'),path=require('path');
const root=path.resolve(__dirname,'..'),target=path.join(root,'dist','modx3');
if(fs.existsSync(target))throw Error('dist/modx3 already exists; retain it and use a fresh checkout for a new package.');
if(!fs.existsSync(path.join(root,'database.sql')))throw Error('database.sql required');
fs.mkdirSync(target,{recursive:true});
fs.cpSync(path.join(root,'local-site'),path.join(target,'public_html'),{recursive:true,filter:p=>!/(?:^|[\\/])(?:cache|cache_image|packages|setup|_qa)(?:[\\/]|$)/.test(p)&&!/(?:config\.inc\.php|forms\.local\.php|assistant\.local\.php|config\.core\.php|\.log)$/.test(p)});
fs.cpSync(path.join(root,'deploy/docker'),path.join(target,'docker'),{recursive:true});
fs.copyFileSync(path.join(root,'database.sql'),path.join(target,'database.sql'));
for(const name of ['info.php','cd46448_devberry.sql']){const file=path.join(target,'public_html',name);if(fs.existsSync(file))fs.unlinkSync(file);}
fs.copyFileSync(path.join(root,'deploy/docker/config.inc.php'),path.join(target,'public_html/core/config/config.inc.php'));
fs.copyFileSync(path.join(root,'deploy/docker/.dockerignore'),path.join(target,'.dockerignore'));
for(const sub of ['', 'manager/','connectors/'])fs.writeFileSync(path.join(target,'public_html',sub,'config.core.php'),`<?php\ndefine('MODX_CORE_PATH', ${sub?"dirname(__DIR__)":"__DIR__"}.'/core/');\ndefine('MODX_CONFIG_KEY','config');\n`);
fs.mkdirSync(path.join(target,'public_html/core/cache'),{recursive:true});
fs.writeFileSync(path.join(target,'public_html/core/config/forms.local.php'),"<?php\nreturn ['capture'=>true,'host'=>'127.0.0.1','port'=>1025];\n");
console.log('Acceptance package prepared at '+target+'; follow docker/README.md inside it.');
