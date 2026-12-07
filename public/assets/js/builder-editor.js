const root=document.querySelector('[data-builder-editor]');
if(root){
const pageId=Number(root.dataset.pageId),url=root.dataset.documentUrl,frame=root.querySelector('[data-canvas]'),frameWrap=root.querySelector('[data-frame-wrap]'),tree=root.querySelector('[data-layer-tree]'),status=root.querySelector('[data-builder-save-state]'),selectionLabel=root.querySelector('[data-selection-label]'),inspector=root.querySelector('[data-editor-inspector]'),inspectorEmpty=root.querySelector('[data-inspector-empty]'),csrf=root.querySelector('[data-builder-csrf] input[name="_csrf"]')?.value||'',initial=JSON.parse(document.querySelector('#builder-state')?.textContent||'{}');
const copy=v=>JSON.parse(JSON.stringify(v)),labels={section:'Section',container:'Container',grid:'Grid',stack:'Stack',heading:'Heading',text:'Text',button:'Button',image:'Image',gallery:'Gallery',video:'Video',nav:'Navigation',form:'Form','product-grid':'Product grid',repeater:'Repeater','legacy-block':'Imported section'},containers=['section','container','grid','stack','repeater'];
let doc=initial.document||{schema_version:1,page_id:pageId,revision:0,theme:{tokens:{}},nodes:[]},revision=Number(initial.revision||0),selected=null,commands=[],cursor=0,dirty=false,saving=false,blocked=false,timer=null,breakpoint='desktop';
const setStatus=(s,error=false)=>{status.textContent=s;status.classList.toggle('error',error)},makeId=()=> 'node_'+Math.random().toString(36).slice(2,10);
const find=(nodes,key)=>{for(const n of nodes){if(n.id===key)return n;const f=find(n.children||[],key);if(f)return f}return null};
const locate=(nodes,key)=>{for(let i=0;i<nodes.length;i++){const n=nodes[i];if(n.id===key)return {list:nodes,index:i,node:n};const f=locate(n.children||[],key);if(f)return f}return null};
const isDescendant=(node,key)=>{for(const c of node.children||[]){if(c.id===key||isDescendant(c,key))return true}return false};
const canContain=n=>n&&containers.includes(n.type),title=n=>String(n.props?.text||n.props?.label||n.props?.title||labels[n.type]||n.type).slice(0,40);
const cssName=k=>k.replace(/[A-Z]/g,c=>'-'+c.toLowerCase()),cssValue=(k,v)=>typeof v==='number'&&!['opacity','zIndex','fontWeight','lineHeight','flex','order'].includes(k)?v+'px':String(v),cssRules=o=>Object.entries(o||{}).map(([k,v])=>cssName(k)+':'+cssValue(k,v)).join(';');
const responsive=point=>{let out='';const walk=nodes=>nodes.forEach(n=>{const r=cssRules(n.style?.[point]);if(r)out+='[data-node-id="'+n.id+'"]{'+r+'!important}';walk(n.children||[])});walk(doc.nodes);return out};
const styleRules=()=>{let out='';const walk=nodes=>nodes.forEach(n=>{const r=cssRules(n.style?.desktop);if(r)out+='[data-node-id="'+n.id+'"]{'+r+'}';walk(n.children||[])});walk(doc.nodes);return out+'@media(max-width:900px){'+responsive('tablet')+'}@media(max-width:600px){'+responsive('mobile')+'}'};
const tagFor=n=>n.type==='heading'?'h'+Math.min(6,Math.max(1,Number(n.props.level||2))):({section:'section',container:'div',grid:'div',stack:'div',text:n.props.tag||'p',button:'a',image:'div',gallery:'div',video:'div',nav:'nav',form:'section','product-grid':'section',repeater:'div','legacy-block':'article'}[n.type]||'div');
const makeElement=(n,d)=>{
 const el=d.createElement(tagFor(n)),p=n.props||{};el.dataset.nodeId=n.id;el.dataset.nodeType=n.type;
 if(['heading','text'].includes(n.type))el.textContent=p.text||'';
 if(n.type==='section')el.setAttribute('aria-label',p.ariaLabel||p.label||'Page section');
 if(n.type==='button'){el.textContent=p.text||'Button';el.href=p.url||'#'}
 if(n.type==='image'){if(p.src){const media=d.createElement('img');media.src=p.src;media.alt=p.alt||'';media.style.display='block';media.style.width='100%';media.style.height='100%';media.style.maxWidth='100%';media.style.objectFit=['cover','contain','fill','none','scale-down'].includes(p.fit)?p.fit:'cover';el.append(media)}else{el.dataset.empty='true';el.textContent='Choose an image'}}
 if(n.type==='video'){const media=d.createElement('video');media.controls=true;media.preload='metadata';if(p.src)media.src=p.src;if(p.poster)media.poster=p.poster;media.style.display='block';media.style.width='100%';media.style.maxWidth='100%';el.append(media)}
 if(n.type==='nav')el.textContent=p.label||'Site navigation';
 if(n.type==='form')el.textContent=p.title||'Connected form';
 if(n.type==='product-grid')el.textContent=p.title||'Product catalogue';
 if(n.type==='repeater')el.textContent=p.emptyText||'Repeating content';
 if(n.type==='legacy-block')el.textContent='Imported CMS section · '+(p.blockType||'content');
 if(n.type==='gallery')(p.items||[]).forEach(item=>{if(item&&item.src){const img=d.createElement('img');img.src=item.src;img.alt=item.alt||'';el.append(img)}});
 Object.entries(n.style?.desktop||{}).forEach(([k,v])=>el.style.setProperty(cssName(k),cssValue(k,v)));
 if(n.type==='grid'&&!n.style?.desktop?.display){el.style.display='grid';el.style.gridTemplateColumns='repeat('+Math.max(1,Math.min(6,Number(p.columns||2)))+',minmax(0,1fr))';el.style.gap=cssValue('gap',p.gap||16)}
 if(n.type==='stack'&&!n.style?.desktop?.display){el.style.display='flex';el.style.flexDirection=p.direction==='horizontal'?'row':'column';el.style.gap=cssValue('gap',p.gap||16)}
 if(n.type==='container'){el.style.maxWidth=p.maxWidth||'1120px';el.style.marginInline='auto'}
 (n.children||[]).forEach(c=>el.append(makeElement(c,d)));return el;
};
let renderedKey=null,renderVersion=0;
const syncSelection=()=>{
 const d=frame.contentDocument;if(!d)return;
 d.querySelectorAll('[data-node-id].selected').forEach(el=>el.classList.remove('selected'));
 d.querySelectorAll('[data-editor-ui="handles"]').forEach(el=>el.remove());
 const selectedEl=selected?d.querySelector('[data-node-id="'+CSS.escape(selected)+'"]'):null;
 if(selectedEl){selectedEl.classList.add('selected');const handles=d.createElement('span');handles.dataset.editorUi='handles';handles.className='builder-resize-overlay';['n','ne','e','se','s','sw','w','nw'].forEach(dir=>{const h=d.createElement('span');h.dataset.resize=dir;h.className='builder-resize-handle handle-'+dir;h.setAttribute('role','button');h.setAttribute('aria-label','Resize '+dir);handles.append(h)});selectedEl.append(handles)}
};
const render=()=>{
 const d=frame.contentDocument;if(!d)return;
 const key=JSON.stringify(doc);
 if(key===renderedKey){syncSelection();return}
 const version=++renderVersion;
 fetch('/admin/builder/pages/'+pageId+'/canvas',{method:'POST',credentials:'same-origin',headers:{'Content-Type':'application/json','Accept':'application/json','X-CSRF-Token':csrf},body:JSON.stringify({document:doc})})
 .then(async r=>{const data=await r.json();if(!r.ok)throw new Error(data.message||'Canvas rendering failed');return data})
 .then(data=>{
  if(version!==renderVersion)return;
  d.body.innerHTML=data.html||'';
  let style=d.head.querySelector('[data-editor-style]');
  if(!style){style=d.createElement('style');style.dataset.editorStyle='1';d.head.append(style)}
  style.textContent='html,body{margin:0;min-height:100%;font:16px Arial,sans-serif;color:#20212a}body{padding:24px;box-sizing:border-box}[data-node-id]{box-sizing:border-box;cursor:pointer;min-height:1px;position:relative}[data-node-id].selected{outline:2px solid #e66a00;outline-offset:2px}[data-node-id].dragging{opacity:.35}.builder-drop-marker{position:absolute;z-index:99999;height:3px;background:#e66a00;pointer-events:none;box-shadow:0 0 0 1px #fff}.builder-drop-marker.inside{height:auto;border:2px solid #e66a00;background:#e66a0018}.builder-snap-guide{position:absolute;z-index:100000;pointer-events:none;background:#0c78d1}.builder-snap-guide.vertical{width:1px;top:0;bottom:0}.builder-snap-guide.horizontal{height:1px;left:0;right:0}.builder-resize-overlay{position:absolute;inset:0;pointer-events:none;z-index:100001}.builder-resize-handle{position:absolute;width:9px;height:9px;border:1px solid #fff;background:#e66a00;box-shadow:0 0 0 1px #a84d00;border-radius:50%;pointer-events:auto}.handle-n{top:-5px;left:50%;cursor:n-resize}.handle-ne{top:-5px;right:-5px;cursor:ne-resize}.handle-e{top:50%;right:-5px;cursor:e-resize}.handle-se{bottom:-5px;right:-5px;cursor:se-resize}.handle-s{bottom:-5px;left:50%;cursor:s-resize}.handle-sw{bottom:-5px;left:-5px;cursor:sw-resize}.handle-w{top:50%;left:-5px;cursor:w-resize}.handle-nw{top:-5px;left:-5px;cursor:nw-resize}img{max-width:100%}'+(data.css||'');
  renderedKey=key;syncSelection();
 }).catch(error=>setStatus(error.message,true));
};
const renderTree=()=>{tree.replaceChildren();const walk=(nodes,depth=0)=>nodes.forEach(n=>{const b=document.createElement('button');b.type='button';b.textContent=title(n)+' · '+(labels[n.type]||n.type);b.style.paddingLeft=(8+depth*14)+'px';b.classList.toggle('active',n.id===selected);b.setAttribute('aria-pressed',n.id===selected?'true':'false');b.addEventListener('click',()=>select(n.id));tree.append(b);walk(n.children||[],depth+1)});if(!doc.nodes.length){const p=document.createElement('p');p.textContent='No elements yet.';tree.append(p)}else walk(doc.nodes)};
const prop=(label,key,type='text',options=[])=>({label,key,type,options});
const fieldsFor=n=>{const t=n.type;
 if(t==='heading')return [prop('Text','text','textarea'),prop('Heading level','level','select',[1,2,3,4,5,6].map(x=>[String(x),'H'+x]))];
 if(t==='text')return [prop('Text','text','textarea')];
 if(t==='button')return [prop('Label','text'),prop('Destination URL','url'),prop('Open in','target','select',[['','Same tab'],['_blank','New tab']]),prop('Style variant','variant','select',[['primary','Primary'],['secondary','Secondary'],['text','Text']])];
 if(t==='section')return [prop('Section label','label'),prop('Accessible label','ariaLabel')];
 if(t==='container')return [prop('Maximum width','maxWidth')];
 if(t==='grid')return [prop('Columns','columns','number'),prop('Gap','gap','number')];
 if(t==='stack')return [prop('Direction','direction','select',[['vertical','Vertical'],['horizontal','Horizontal']]),prop('Gap','gap','number')];
 if(t==='image')return [prop('Image URL','src'),prop('Alternative text','alt'),prop('Caption','caption'),prop('Fit','fit','select',[['cover','Cover'],['contain','Contain'],['fill','Fill'],['none','Original'],['scale-down','Scale down']])];
 if(t==='gallery')return [prop('Columns','columns','number'),prop('Gap','gap','number')];
 if(t==='video')return [prop('Video URL','src'),prop('Poster URL','poster'),prop('Title','title')];
 if(t==='form')return [prop('Title','title'),prop('Submit label','submitLabel')];
 if(t==='nav')return [prop('Accessible label','label'),prop('Orientation','orientation','select',[['horizontal','Horizontal'],['vertical','Vertical']])];
 if(t==='product-grid')return [prop('Title','title'),prop('Items to show','limit','number'),prop('Columns','columns','number')];
 if(t==='repeater')return [prop('Data source','source'),prop('Item limit','limit','number'),prop('Empty state','emptyText')];
 return [];
};
const styleFields=[['Width','width'],['Height','height'],['Maximum width','maxWidth'],['Padding','padding'],['Margin','margin'],['Gap','gap'],['Font size','fontSize'],['Font weight','fontWeight'],['Line height','lineHeight'],['Text color','color'],['Background','backgroundColor'],['Border radius','borderRadius'],['Text alignment','textAlign']];
const makeField=(field,value,handler)=>{const wrap=document.createElement('label');wrap.className='inspector-field';const caption=document.createElement('span');caption.textContent=field.label;wrap.append(caption);let input;
 if(field.type==='textarea'){input=document.createElement('textarea');input.rows=3}else if(field.type==='select'){input=document.createElement('select');field.options.forEach(([key,label])=>{const o=document.createElement('option');o.value=key;o.textContent=label;input.append(o)})}else{input=document.createElement('input');input.type=field.type==='number'?'number':'text';if(field.type==='number')input.step='1'}
 input.value=value??'';input.addEventListener(field.type==='select'?'change':'input',()=>handler(input.value));wrap.append(input);return wrap;
};
const renderInspector=()=>{
 inspector.replaceChildren();const node=find(doc.nodes,selected);inspectorEmpty.hidden=!!node;if(!node)return;
 const content=document.createElement('div');content.className='inspector-group';const h=document.createElement('h3');h.textContent=(labels[node.type]||node.type)+' content';content.append(h);
 fieldsFor(node).forEach(field=>content.append(makeField(field,node.props?.[field.key],value=>change('Edit '+field.label,state=>{const target=find(state.nodes,selected);if(!target)return;if(value==='')delete target.props[field.key];else target.props[field.key]=field.type==='number'?Number(value):value},'prop:'+selected+':'+field.key))));
 inspector.append(content);
 const appearance=document.createElement('div');appearance.className='inspector-group';const ah=document.createElement('h3');ah.textContent='Appearance · '+breakpoint;appearance.append(ah);
 styleFields.forEach(([label,key])=>appearance.append(makeField({label,key,type:'text'},node.style?.[breakpoint]?.[key],value=>change('Adjust '+label,state=>{const target=find(state.nodes,selected);if(!target)return;target.style=target.style||{};target.style[breakpoint]=target.style[breakpoint]||{};if(value==='')delete target.style[breakpoint][key];else target.style[breakpoint][key]=value},'style:'+selected+':'+breakpoint+':'+key))));
 inspector.append(appearance);
 const actions=document.createElement('div');actions.className='inspector-actions';const remove=document.createElement('button');remove.type='button';remove.className='danger';remove.textContent='Delete element';remove.addEventListener('click',()=>{change('Delete element',state=>{const at=locate(state.nodes,selected);if(at)at.list.splice(at.index,1)});selected=null;selectionLabel.textContent='Nothing selected';renderInspector()});actions.append(remove);inspector.append(actions);
};
const select=key=>{selected=key;render();renderTree();const n=find(doc.nodes,key);selectionLabel.textContent=n?title(n):'Nothing selected';renderInspector();if(n)activatePanel('inspector')};
const historyButtons=()=>{root.querySelector('[data-builder-undo]').disabled=cursor===0;root.querySelector('[data-builder-redo]').disabled=cursor===commands.length};
const schedule=()=>{clearTimeout(timer);timer=setTimeout(save,850)};
const change=(label,mutate,merge='')=>{const before=copy(doc),next=copy(doc);mutate(next);if(JSON.stringify(before)===JSON.stringify(next))return;doc=next;const after=copy(doc),last=commands[cursor-1],now=Date.now();if(merge&&last?.merge===merge&&now-last.time<600){last.after=after;last.time=now}else{commands=commands.slice(0,cursor);commands.push({label,before,after,merge,time:now});cursor=commands.length;if(commands.length>100){commands.shift();cursor--}}dirty=true;historyButtons();render();renderTree();setStatus('Unsaved changes');schedule()};
const undo=()=>{if(!cursor)return;doc=copy(commands[--cursor].before);dirty=true;historyButtons();render();renderTree();renderInspector();setStatus('Undo · saving');schedule()};
const redo=()=>{if(cursor>=commands.length)return;doc=copy(commands[cursor++].after);dirty=true;historyButtons();render();renderTree();renderInspector();setStatus('Redo · saving');schedule()};
const defaults=type=>{const n={id:makeId(),type,props:{},style:{desktop:{},tablet:{},mobile:{}},children:[]};
 if(type==='section'){n.props={label:'New section',tag:'section'};n.style.desktop={paddingTop:64,paddingBottom:64,paddingLeft:24,paddingRight:24,backgroundColor:'#F7F7FA'}}
 if(type==='container'){n.props={maxWidth:'1120px',tag:'div'};n.style.desktop={width:'100%',maxWidth:'1120px',marginLeft:'auto',marginRight:'auto'}}
 if(type==='grid'){n.props={columns:2,gap:24};n.style.desktop={display:'grid',gridTemplateColumns:'repeat(2,minmax(0,1fr))',gap:24}}
 if(type==='stack'){n.props={direction:'vertical',gap:16};n.style.desktop={display:'flex',flexDirection:'column',gap:16}}
 if(type==='heading'){n.props={text:'Your heading',level:2};n.style.desktop={fontSize:36,fontWeight:700,lineHeight:1.15,color:'#20212A'}}
 if(type==='text'){n.props={text:'Write something meaningful for your visitors.',tag:'p'};n.style.desktop={fontSize:16,lineHeight:1.7,color:'#454652'}}
 if(type==='button'){n.props={text:'Explore more',url:'/',variant:'primary'};n.style.desktop={display:'inline-block',padding:'12px 20px',backgroundColor:'#0C086B',color:'#FFFFFF',borderRadius:3}}
 if(type==='image')n.props={alt:'Describe this image',fit:'cover'};
 if(type==='gallery')n.props={items:[],columns:3,gap:12};
 if(type==='video')n.props={title:'Video'};
 if(type==='nav')n.props={menuId:0,orientation:'horizontal',label:'Main navigation'};
 if(type==='form')n.props={formId:0,title:'Contact us',submitLabel:'Send message'};
 if(type==='product-grid')n.props={collectionId:0,limit:8,columns:3,title:'Featured resources'};
 if(type==='repeater')n.props={source:'',limit:4,emptyText:'No items to show'};
 return n;
};
const add=type=>{const n=defaults(type);change('Add '+type,state=>{const target=find(state.nodes,selected);if(canContain(target))target.children.push(n);else state.nodes.push(n)});select(n.id)};
const moveNode=(sourceId,targetId,position)=>{if(sourceId===targetId)return;const source=find(doc.nodes,sourceId),target=targetId?find(doc.nodes,targetId):null;if(!source||target&&isDescendant(source,targetId))return;
 change('Move element',state=>{const from=locate(state.nodes,sourceId);if(!from)return;const moving=from.node;from.list.splice(from.index,1);const to=targetId?find(state.nodes,targetId):null;if(position==='inside'&&canContain(to))to.children.push(moving);else if(to){const at=locate(state.nodes,targetId);if(at)at.list.splice(at.index+(position==='after'?1:0),0,moving);else state.nodes.push(moving)}else state.nodes.push(moving)});
};
const save=async()=>{if(!dirty||saving||blocked)return;saving=true;const submitted=copy(doc);setStatus('Saving draft…');try{const r=await fetch(url,{method:'POST',credentials:'same-origin',headers:{'Content-Type':'application/json','Accept':'application/json','X-CSRF-Token':csrf},body:JSON.stringify({base_revision:revision,document:submitted})});const data=await r.json();if(!r.ok){if(r.status===409)blocked=true;throw new Error(r.status===409?'This page changed elsewhere. Reload before saving to avoid overwriting it.':data.message||'Save failed')}revision=Number(data.revision);if(JSON.stringify(doc)===JSON.stringify(submitted)){doc=data.document;dirty=false}else dirty=true;setStatus('Saved · revision '+revision)}catch(e){setStatus(e.message,true)}finally{saving=false;if(dirty&&!blocked)schedule()}};
const activatePanel=name=>{root.querySelectorAll('[data-panel]').forEach(b=>{const active=b.dataset.panel===name;b.classList.toggle('active',active);b.setAttribute('aria-pressed',active?'true':'false')});root.querySelectorAll('[data-panel-view]').forEach(p=>p.hidden=p.dataset.panelView!==name)};
root.querySelectorAll('[data-panel]').forEach(b=>b.addEventListener('click',()=>activatePanel(b.dataset.panel)));
root.querySelectorAll('[data-add]').forEach(b=>b.addEventListener('click',()=>add(b.dataset.add)));
root.querySelector('[data-builder-undo]').addEventListener('click',undo);root.querySelector('[data-builder-redo]').addEventListener('click',redo);
root.querySelectorAll('[data-viewport]').forEach(b=>b.addEventListener('click',()=>{breakpoint=b.dataset.viewport;root.querySelectorAll('[data-viewport]').forEach(x=>x.classList.toggle('active',x===b));frameWrap.classList.toggle('tablet',breakpoint==='tablet');frameWrap.classList.toggle('mobile',breakpoint==='mobile');renderInspector()}));
document.addEventListener('keydown',e=>{if(e.target.matches('input,textarea,select,[contenteditable=true]')||!(e.ctrlKey||e.metaKey))return;if(e.key.toLowerCase()==='z'){e.preventDefault();e.shiftKey?redo():undo()}else if(e.key.toLowerCase()==='y'){e.preventDefault();redo()}});
const initFrame=()=>{
 const d=frame.contentDocument;d.open();d.write('<!doctype html><html><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"></head><body></body></html>');d.close();
  let previewStyles=[];try{previewStyles=JSON.parse(root.dataset.previewStyles||'[]')}catch(e){}previewStyles.forEach(href=>{const link=d.createElement('link');link.rel='stylesheet';link.href=href;d.head.append(link)});
 const clearGuides=()=>d.querySelectorAll('[data-editor-ui="guide"],[data-editor-ui="drop-marker"]').forEach(x=>x.remove());
 const marker=(target,position)=>{clearGuides();if(!target)return;const m=d.createElement('div');m.dataset.editorUi='drop-marker';m.className='builder-drop-marker';const r=target.getBoundingClientRect(),sy=d.defaultView.scrollY,sx=d.defaultView.scrollX;if(position==='inside'){m.classList.add('inside');m.style.left=(r.left+sx)+'px';m.style.top=(r.top+sy)+'px';m.style.width=r.width+'px';m.style.height=r.height+'px'}else{m.style.left=(r.left+sx)+'px';m.style.top=(r.top+sy+(position==='after'?r.height:0))+'px';m.style.width=r.width+'px'}d.body.append(m)};
 const dropPosition=(target,e)=>{if(!target)return {targetId:null,position:'inside'};const r=target.getBoundingClientRect(),ratio=(e.clientY-r.top)/Math.max(1,r.height);if(canContain(find(doc.nodes,target.dataset.nodeId))&&ratio>.25&&ratio<.75)return {targetId:target.dataset.nodeId,position:'inside'};return {targetId:target.dataset.nodeId,position:ratio>.5?'after':'before'}};
 const guides=(el,w,h)=>{d.querySelectorAll('[data-editor-ui="guide"]').forEach(x=>x.remove());const r=el.getBoundingClientRect();if(w!==null){const x=d.createElement('div');x.dataset.editorUi='guide';x.className='builder-snap-guide vertical';x.style.left=(r.left+w+d.defaultView.scrollX)+'px';d.body.append(x)}if(h!==null){const y=d.createElement('div');y.dataset.editorUi='guide';y.className='builder-snap-guide horizontal';y.style.top=(r.top+h+d.defaultView.scrollY)+'px';d.body.append(y)}};
 let dragging=null,dropInfo=null,resizing=null;
 d.body.addEventListener('click',e=>{const el=e.target.closest('[data-node-id]');if(el&&!e.target.closest('[data-editor-ui]')){e.preventDefault();select(el.dataset.nodeId)}});
 d.body.addEventListener('pointerdown',e=>{
  const handle=e.target.closest('[data-resize]');
  if(handle){e.preventDefault();e.stopPropagation();const el=handle.closest('[data-node-id]'),r=el.getBoundingClientRect();resizing={el,id:el.dataset.nodeId,dir:handle.dataset.resize,x:e.clientX,y:e.clientY,w:r.width,h:r.height,width:null,height:null};return}
  const el=e.target.closest('[data-node-id]');if(!el||e.target.closest('[data-editor-ui]')||e.button!==0)return;dragging={id:el.dataset.nodeId,x:e.clientX,y:e.clientY,active:false,el};
 });
 d.addEventListener('pointermove',e=>{
  if(resizing){const s=resizing,dx=e.clientX-s.x,dy=e.clientY-s.y;let w=null,h=null;if(s.dir.includes('e'))w=Math.max(24,Math.round((s.w+dx)/8)*8);if(s.dir.includes('w'))w=Math.max(24,Math.round((s.w-dx)/8)*8);if(s.dir.includes('s'))h=Math.max(24,Math.round((s.h+dy)/8)*8);if(s.dir.includes('n'))h=Math.max(24,Math.round((s.h-dy)/8)*8);s.width=w;s.height=h;if(w!==null)s.el.style.width=w+'px';if(h!==null)s.el.style.height=h+'px';guides(s.el,w,h);return}
  if(!dragging)return;if(!dragging.active&&Math.hypot(e.clientX-dragging.x,e.clientY-dragging.y)>6){dragging.active=true;dragging.el.classList.add('dragging')}if(!dragging.active)return;
  const hit=d.elementFromPoint(e.clientX,e.clientY)?.closest('[data-node-id]'),source=find(doc.nodes,dragging.id),target=hit&&hit.dataset.nodeId!==dragging.id&&!isDescendant(source,hit.dataset.nodeId)?hit:null;dropInfo=dropPosition(target,e);marker(target,dropInfo.position);
 });
 d.addEventListener('pointerup',()=>{
  if(resizing){const s=resizing;resizing=null;clearGuides();if(s.width!==null||s.height!==null)change('Resize element',state=>{const n=find(state.nodes,s.id);if(!n)return;n.style=n.style||{};n.style[breakpoint]=n.style[breakpoint]||{};if(s.width!==null)n.style[breakpoint].width=s.width;if(s.height!==null)n.style[breakpoint].height=s.height},'resize:'+s.id+':'+breakpoint);return}
  if(!dragging)return;const s=dragging;dragging=null;s.el.classList.remove('dragging');if(s.active&&dropInfo){moveNode(s.id,dropInfo.targetId,dropInfo.position);select(s.id)}dropInfo=null;clearGuides();
 });
 d.addEventListener('pointercancel',()=>{if(dragging)dragging.el.classList.remove('dragging');dragging=null;resizing=null;dropInfo=null;clearGuides();render()});
 d.addEventListener('dragover',e=>{if([...e.dataTransfer.types].includes('text/plain'))e.preventDefault()});
 d.addEventListener('drop',e=>{const payload=e.dataTransfer.getData('text/plain');if(!payload.startsWith('builder-node:'))return;e.preventDefault();const type=payload.slice(13);if(!labels[type])return;const target=e.target.closest('[data-node-id]'),info=dropPosition(target,e),node=defaults(type);change('Add '+type,state=>{const t=info.targetId?find(state.nodes,info.targetId):null;if(info.position==='inside'&&canContain(t))t.children.push(node);else if(t){const at=locate(state.nodes,info.targetId);if(at)at.list.splice(at.index+(info.position==='after'?1:0),0,node);else state.nodes.push(node)}else state.nodes.push(node)});select(node.id)});
 render();
};
root.querySelectorAll('[data-add]').forEach(b=>b.addEventListener('dragstart',e=>{e.dataTransfer.setData('text/plain','builder-node:'+b.dataset.add);e.dataTransfer.effectAllowed='copy'}));
frame.addEventListener('load',initFrame,{once:true});frame.srcdoc='<!doctype html><html><head></head><body></body></html>';
historyButtons();renderTree();renderInspector();
const importer=root.querySelector('[data-import-legacy]');
if(importer)importer.addEventListener('click',async()=>{const message=root.querySelector('[data-import-status]');importer.disabled=true;message.textContent='Importing sections…';try{const body=new URLSearchParams({_csrf:csrf}),r=await fetch('/admin/builder/pages/'+pageId+'/import-legacy',{method:'POST',credentials:'same-origin',headers:{Accept:'application/json'},body}),data=await r.json();if(!r.ok)throw new Error(data.message||'Import failed');location.reload()}catch(e){message.textContent=e.message;importer.disabled=false}});
}
