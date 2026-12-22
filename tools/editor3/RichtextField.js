(() => {
    let serial = 0;
    return {
        __name: 'RichtextField',
        props: {id:{type:String,required:true},name:{type:String,default:''},modelValue:{type:[String,Number,null],default:''},rows:{type:Number,default:12},required:{type:Boolean,default:false}},
        emits: ['update:modelValue'],
        setup(props,{emit}) {
            const area=E(null), id=props.id+'-flazer-'+(++serial);
            const text=O(()=>props.modelValue==null?'':String(props.modelValue));
            let disposed=false, initializing=false, ready=false, editor=null, observer=null, poll=null;
            const timers=new Set();
            function later(fn,ms) {const timer=window.setTimeout(()=>{timers.delete(timer);if(!disposed)fn();},ms);timers.add(timer);}
            function ownEditor() {const found=window.tinymce?.get?.(id);return found&&found.getElement?.()===area.value?found:null;}
            function visible(node) {
                if(!node?.isConnected)return false;
                for(let el=node;el&&el!==document.body;el=el.parentElement){const s=window.getComputedStyle(el);if(s.display==='none'||s.visibility==='hidden')return false;}
                const box=node.getBoundingClientRect();return box.width>0&&box.height>0;
            }
            function stopWatching() {if(observer){observer.disconnect();observer=null;}if(poll!==null){window.clearInterval(poll);poll=null;}}
            function bind() {
                const found=ownEditor();
                if(disposed||!area.value?.isConnected||!found?.initialized)return false;
                editor=found;
                if(!ready){
                    ready=true;
                    found.on('change input undo redo SetContent',()=>{if(!disposed&&editor===found&&found.initialized&&area.value?.isConnected)emit('update:modelValue',found.getContent());});
                    if(found.getContent()!==text.value)found.setContent(text.value);
                }
                stopWatching();return true;
            }
            function initialize() {
                if(disposed||!area.value?.isConnected||ready)return;
                if(bind())return;
                if(initializing||!visible(area.value)||typeof window.MODx?.loadRTE!=='function')return;
                area.value.value=text.value;
                initializing=true;
                // A single pending load owns this unique DOM id. Never initialize it again on a timer.
                window.MODx.loadRTE(id);
                const wait=()=>{if(!bind()&&!disposed&&area.value?.isConnected)later(wait,80);};
                later(wait,0);
            }
            Me(()=>{je(()=>{
                if(disposed||!area.value?.isConnected)return;
                area.value.value=text.value;
                if(typeof IntersectionObserver!=='undefined'){observer=new IntersectionObserver(initialize);observer.observe(area.value);}
                poll=window.setInterval(initialize,250);initialize();
            });});
            pe(()=>props.modelValue,()=>{
                if(disposed)return;
                const found=ownEditor();
                if(found?.initialized){if(found.getContent()!==text.value)found.setContent(text.value);}
                else if(area.value)area.value.value=text.value;
            });
            We(()=>{
                disposed=true;stopWatching();for(const timer of timers)window.clearTimeout(timer);timers.clear();
                const found=ownEditor();if(found)found.remove();editor=null;ready=false;
            });
            return ()=>(p(),M('textarea',{id,ref:area,'data-flazer-editor-base':props.id,class:'modx-richtext loc-richtext-field',name:props.name||props.id,rows:props.rows,required:props.required,value:text.value,onInput:event=>emit('update:modelValue',event.target.value)},null,40,al));
        }
    };
})()
