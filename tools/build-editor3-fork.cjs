const fs=require('fs'),path=require('path'),crypto=require('crypto');
const root=path.resolve(__dirname,'..'),dir=path.join(root,'local-site/assets/components/localizator3/js/mgr/vue-dist');
const original=fs.readFileSync(path.join(dir,'content.min.js'),'utf8');let code=original;
function replaceBetween(start,end,replacement){const a=code.indexOf(start),b=code.indexOf(end,a+start.length);if(a<0||b<0||code.indexOf(start,a+start.length)!==-1)throw new Error('Unexpected upstream bundle anchor '+start);code=code.slice(0,a)+replacement+code.slice(b);}
replaceBetween('nl={__name:"RichtextField"',',st=ne(nl','nl='+fs.readFileSync(path.join(__dirname,'editor3/RichtextField.js'),'utf8').trim());
replaceBetween('ol={__name:"TvRenderedInput"',',il=ne(ol','ol='+fs.readFileSync(path.join(__dirname,'editor3/TvRenderedInput.js'),'utf8').trim());
replaceBetween('function Zt(){','function de(',`function Zt(){const manager=window.tinymce;if(!manager?.get)return;for(const editor of manager.get()){if(editor.initialized&&editor.getElement?.()?.isConnected)editor.save();}}`);
replaceBetween('function Pe(e,i){','function tl(',`function Pe(e,i){const value=i==null?'':String(i);const editor=window.tinymce?.get?.(e);if(editor?.initialized&&editor.getElement?.()?.isConnected){editor.setContent(value);return;}const node=document.getElementById(e);if(node)node.value=value;}`);
replaceBetween('function tl(e){','function rt(',`function tl(e){const editor=window.tinymce?.get?.(e);if(editor?.initialized&&editor.getElement?.()?.isConnected)return editor.getContent();const node=document.getElementById(e);return node?node.value:'';}`);
// Hidden/unmounted TVs must not start a second editor or initialize detached textareas.
code=code.replace('const i=rt(e);if(!i.length)return;',"const i=rt(e).filter(node=>node.isConnected);if(!i.length)return;");
// Confirmation windows can be replaced during a language change. They need no drag handler.
code=code.replace('I(Ce,{group:"localizator3",','I(Ce,{draggable:!1,group:"localizator3",');
code+='\n//# sourceURL=localizator3-content.flazer3.r2.js\n';
fs.writeFileSync(path.join(dir,'content.flazer3.r2.js'),code);
fs.writeFileSync(path.join(root,'audit/editor3-fork.json'),JSON.stringify({upstreamSha256:crypto.createHash('sha256').update(original).digest('hex'),forkSha256:crypto.createHash('sha256').update(code).digest('hex'),sources:['tools/editor3/RichtextField.js','tools/editor3/TvRenderedInput.js']},null,2));
console.log('Localizator3 editor lifecycle fork built; upstream file unchanged.');
