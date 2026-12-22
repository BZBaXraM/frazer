const fs=require('fs'),vm=require('vm'),path=require('path'),assert=require('assert/strict');
const root=path.resolve(__dirname,'..');let checks=0;
function test(name,fn){fn();checks++;console.log('PASS '+name);}
function harness(source){
 const mounts=[],unmounts=[],watches=[],ticks=[],timers=new Map(),intervals=new Map(),editors=new Map(),nodes=new Map(),created=[];let serial=0;
 const window={getComputedStyle:()=>({display:'block',visibility:'visible'}),setTimeout:fn=>{timers.set(++serial,fn);return serial;},clearTimeout:id=>timers.delete(id),setInterval:fn=>{intervals.set(++serial,fn);return serial;},clearInterval:id=>intervals.delete(id)};
 const context={window,document:{body:{},getElementById:id=>nodes.get(id)||null},E:value=>({value}),O:fn=>({get value(){return fn();}}),Me:fn=>mounts.push(fn),We:fn=>unmounts.push(fn),pe:(get,fn)=>watches.push(fn),je:fn=>ticks.push(fn),p(){},M:(tag,props)=>({tag,props}),al:[],el(){},it(){},console,Set,Array,String,Number,RegExp};
 window.tinymce={get:id=>id===undefined?Array.from(editors.values()):editors.get(id)};
 window.MODx={loadRTE:id=>{
  created.push(id);const target=nodes.get(id);const handlers={};
  const editor={id,initialized:false,getElement:()=>target,on:(names,fn)=>{for(const n of names.split(' '))(handlers[n]??=[]).push(fn);},getContent:()=>{assert(editor.initialized,'getContent before init');return editor.content;},setContent:value=>{assert(editor.initialized,'setContent before init');editor.content=value;},save(){assert(editor.initialized);target.value=editor.content;},remove(){editor.removed=true;editors.delete(id);}};
  editors.set(id,editor);editor.content=target.value;editor.handlers=handlers;
 }};
 vm.createContext(context);const component=vm.runInContext(fs.readFileSync(path.join(__dirname,'editor3',source),'utf8'),context);
 function attach(props={id:'field-content',modelValue:'<p>Initial</p>',name:'content',rows:12,required:false}){
  const emits=[];const render=component.setup(props,{emit:(...args)=>emits.push(args)}),vnode=render();
  const node={id:vnode.props.id,isConnected:true,value:props.modelValue,parentElement:null,getBoundingClientRect:()=>({width:500,height:200}),querySelectorAll:()=>[],contains:()=>false,innerHTML:''};vnode.props.ref.value=node;if(node.id)nodes.set(node.id,node);
  return {props,render,node,emits,mount:mounts.at(-1),unmount:unmounts.at(-1)};
 }
 function tick(){while(ticks.length)ticks.shift()();}function runTimers(){const pending=Array.from(timers.entries());timers.clear();for(const [id,fn]of pending)fn();}
 return {component,context,window,editors,nodes,created,timers,intervals,ticks,watches,attach,tick,runTimers};
}
test('Initialization has a unique id and is scheduled once while pending',()=>{const h=harness('RichtextField.js'),a=h.attach();a.mount();h.tick();for(let i=0;i<3;i++)for(const fn of h.intervals.values())fn();assert.equal(h.created.length,1);assert.notEqual(a.node.id,a.props.id);h.runTimers();assert.equal(h.created.length,1);a.unmount();});
test('Content methods are not called before TinyMCE init',()=>{const h=harness('RichtextField.js'),a=h.attach();a.mount();h.tick();h.watches[0]();h.runTimers();assert.equal(h.created.length,1);const e=h.editors.get(a.node.id);e.initialized=true;h.runTimers();assert.equal(e.getContent(),'<p>Initial</p>');a.props.modelValue='<p>Updated</p>';h.watches[0]();assert.equal(e.getContent(),'<p>Updated</p>');a.unmount();});
test('Unmount before nextTick cannot initialize a removed field',()=>{const h=harness('RichtextField.js'),a=h.attach();a.mount();a.unmount();a.node.isConnected=false;h.tick();assert.equal(h.created.length,0);assert.equal(h.timers.size,0);assert.equal(h.intervals.size,0);});
test('Replaced field cannot be touched by an old timer',()=>{const h=harness('RichtextField.js'),a=h.attach();a.mount();h.tick();const old=Array.from(h.timers.values());a.unmount();a.node.isConnected=false;h.nodes.delete(a.node.id);const b=h.attach({id:'field-content',modelValue:'<p>New language</p>',name:'content'});b.mount();h.tick();const e=h.editors.get(b.node.id);e.initialized=true;for(const fn of old)fn();h.runTimers();assert.notEqual(a.node.id,b.node.id);assert.equal(e.getContent(),'<p>New language</p>');assert.equal(h.created.length,2);b.unmount();assert.equal(h.editors.size,0);});
test('TV queued rendering is cancelled after unmount',()=>{const h=harness('TvRenderedInput.js'),a=h.attach({html:'<p>old</p>',renderId:5000011,targetName:'tvlocalizator_serviceList'});a.mount();a.unmount();a.node.isConnected=false;h.tick();assert.equal(a.node.innerHTML,'');});
test('TV cleanup does not destroy a different field created later',()=>{const h=harness('TvRenderedInput.js'),entries=[];h.window.Ext={ComponentMgr:{all:{each:fn=>entries.forEach(fn)}},getCmp:id=>entries.find(c=>c.id===id)};const a=h.attach({html:'',renderId:5000011,targetName:'tvlocalizator_serviceList'});a.mount();h.tick();let destroyed=false;entries.push({id:'mixedimage_input5000010',getEl:()=>({dom:{}}),destroy(){destroyed=true;}});a.unmount();assert.equal(destroyed,false);});
test('Destroying a MIGX toolbar never calls its grid delete-row action',()=>{const h=harness('TvRenderedInput.js'),entries=[];let deletes=0;const grid={id:'grid5000011',getColumnModel(){return {};},remove(){deletes++;},destroy(){bar.destroy();this.isDestroyed=true;},getTopToolbar(){return bar;}};const bar={id:'toolbar5000011',ownerCt:grid,destroy(){this.ownerCt?.remove(this);this.isDestroyed=true;}};entries.push(grid,bar);h.window.Ext={ComponentMgr:{all:{each:fn=>entries.forEach(fn)}},getCmp:id=>entries.find(c=>c.id===id)};const a=h.attach({html:'',renderId:5000011,targetName:'tvlocalizator_serviceList'});a.unmount();assert.equal(deletes,0);});
fs.writeFileSync(path.join(root,'audit/editor3-lifecycle-tests.json'),JSON.stringify({checks,passed:true},null,2));console.log(checks+' editor lifecycle race checks passed.');
