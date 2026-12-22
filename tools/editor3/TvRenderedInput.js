(() => ({
    __name:'TvRenderedInput',
    props:{html:{type:String,default:''},renderId:{type:[Number,String],default:null},targetName:{type:String,default:''}},
    setup(props) {
        const host=E(null);let disposed=false, epoch=0, owned=[], observer=null;
        function components() {const all=[];window.Ext?.ComponentMgr?.all?.each(c=>{if(c)all.push(c);});return all;}
        function disconnect() {if(observer){observer.disconnect();observer=null;}}
        function belongs(component,node) {
            const el=component.getEl?.()?.dom;
            if(el&&node?.contains(el))return true;
            const key=String(props.renderId??'');
            return key!==''&&new RegExp('(^|[^0-9])'+key+'([^0-9]|$)').test(component.id||'');
        }
        function clear() {
            disconnect();const node=host.value;
            // Only this widget's instances/windows may be destroyed. Never diff the entire
            // registry against an old snapshot: other TVs can mount after that snapshot.
            const list=new Set([...owned,...components().filter(c=>belongs(c,node))]);
            if(node)el(node);
            const form=window.Ext?.getCmp?.('modx-panel-resource')?.getForm?.();
            // Ext.Toolbar.destroy calls ownerCt.remove(this). MODx grids override
            // remove as the DELETE-ROW action, not Container.remove. Detach these
            // toolbar ownership links before destroying a grid or its toolbar.
            for(const component of list){
                for(const bar of [component.getTopToolbar?.(),component.getBottomToolbar?.()]){
                    if(bar?.ownerCt===component)delete bar.ownerCt;
                }
                if(component.ownerCt&&typeof component.ownerCt.getColumnModel==='function')delete component.ownerCt;
            }
            for(const component of Array.from(list).reverse()){
                if(!component||component.isDestroyed)continue;
                const current=window.Ext?.getCmp?.(component.id);
                if(current&&current!==component)continue;
                if(form?.items?.get?.(component.id)===component)form.remove(component,false);
                component.destroy?.();
            }
            owned=[];if(node)node.innerHTML='';
        }
        function renameFields() {
            const node=host.value;if(disposed||!node?.isConnected||props.renderId==null||!props.targetName)return;
            const original='tv'+String(props.renderId);
            for(const input of node.querySelectorAll('input[name],textarea[name],select[name]')){
                const name=input.getAttribute('name');
                if(name===original||name===original+'[]')input.setAttribute('name',props.targetName+(name.endsWith('[]')?'[]':''));
            }
        }
        function render(ticket) {
            const node=host.value;if(disposed||ticket!==epoch||!node?.isConnected)return;
            clear();node.innerHTML=props.html||'';
            const before=new Set(components());
            try{
                for(const old of Array.from(node.querySelectorAll('script'))){
                    if(disposed||ticket!==epoch||host.value!==node||!node.isConnected)return;
                    const script=document.createElement('script');for(const attr of Array.from(old.attributes))script.setAttribute(attr.name,attr.value);
                    if(old.src)script.src=old.src;else script.text=old.textContent||'';
                    old.parentNode.replaceChild(script,old);
                }
                renameFields();it(node);
            }finally{owned=components().filter(c=>!before.has(c)&&belongs(c,node));}
            // Inline Ext scripts can synchronously cause Vue to replace/unmount the host.
            if(disposed||ticket!==epoch||host.value!==node||!node.isConnected)return;
            if(typeof MutationObserver!=='undefined'){observer=new MutationObserver(renameFields);observer.observe(node,{childList:true,subtree:true,attributes:true,attributeFilter:['name']});}
        }
        function queue(){const ticket=++epoch;je(()=>render(ticket));}
        Me(queue);pe(()=>props.html,queue);We(()=>{disposed=true;++epoch;clear();});
        return ()=>(p(),M('div',{ref:host,class:'loc-tv-rendered'},null,512));
    }
}))()
