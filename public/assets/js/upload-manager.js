(function(){
'use strict';
if(window.SSPUploadFile)return;
var active=0,panel=null,list=null,rows=new Map(),dbPromise=null,registration=null,backgroundCapable=false,recovering=false;
var DB='ssp-upload-queue',STORE='uploads',TAG='ssp-upload-queue';
function mount(){
 if(panel)return;
 panel=document.createElement('section');panel.className='ssp-upload-center';panel.setAttribute('aria-label','Upload manager');
 panel.innerHTML='<button type="button" class="ssp-upload-toggle" aria-expanded="false"><span class="ssp-upload-dot"></span><span>Uploads</span><strong data-upload-count>0</strong></button><div class="ssp-upload-panel" hidden><header><strong>Upload manager</strong><button type="button" data-upload-close aria-label="Close upload manager">×</button></header><div data-upload-list aria-live="polite"><p class="ssp-upload-empty">Your uploads will appear here.</p></div></div>';
 document.body.appendChild(panel);list=panel.querySelector('[data-upload-list]');
 panel.querySelector('.ssp-upload-toggle').addEventListener('click',function(){var p=panel.querySelector('.ssp-upload-panel'),open=p.hidden;p.hidden=!open;this.setAttribute('aria-expanded',String(open));});
 panel.querySelector('[data-upload-close]').addEventListener('click',function(){panel.querySelector('.ssp-upload-panel').hidden=true;panel.querySelector('.ssp-upload-toggle').setAttribute('aria-expanded','false')});
}
function format(n){if(n<1024)return n.toFixed(0)+' B';if(n<1048576)return (n/1024).toFixed(1)+' KB';return (n/1048576).toFixed(1)+' MB'}
function speed(n){return format(n)+'/s'}
function csrf(form){var f=form&&form.querySelector('input[name="_csrf"]');return f?f.value:(document.querySelector('input[name="_csrf"]')||{}).value||''}
function id(){return window.crypto&&crypto.randomUUID?crypto.randomUUID():'up-'+Date.now()+'-'+Math.random().toString(36).slice(2)}
function openDb(){
 if(!('indexedDB'in window))return Promise.reject(new Error('Browser storage is unavailable.'));
 if(dbPromise)return dbPromise;
 dbPromise=new Promise(function(resolve,reject){var request=indexedDB.open(DB,1);request.onupgradeneeded=function(){var db=request.result;if(!db.objectStoreNames.contains(STORE))db.createObjectStore(STORE,{keyPath:'id'})};request.onsuccess=function(){resolve(request.result)};request.onerror=function(){reject(request.error||new Error('Could not open upload storage.'))}});
 return dbPromise;
}
function store(mode,work){return openDb().then(function(db){return new Promise(function(resolve,reject){var tx=db.transaction(STORE,mode),result;try{result=work(tx.objectStore(STORE))}catch(e){reject(e);return}tx.oncomplete=function(){resolve(result&&result.result!==undefined?result.result:result)};tx.onerror=function(){reject(tx.error||new Error('Upload storage failed.'))};tx.onabort=function(){reject(tx.error||new Error('Upload storage was interrupted.'))}})})}
function put(record){return store('readwrite',s=>s.put(record))}
function remove(id){return store('readwrite',s=>s.delete(id))}
function all(){return store('readonly',s=>s.getAll())}
function update(record){return put(record)}
function registerWorker(){
 if(!('serviceWorker'in navigator))return Promise.resolve(null);
 return navigator.serviceWorker.register('/upload-worker.js',{scope:'/admin/'}).then(function(reg){registration=reg;backgroundCapable=!!(reg.sync&&reg.sync.register);return reg}).catch(function(){return null});
}
function schedule(){if(!registration||!registration.sync||!registration.sync.register)return Promise.resolve(false);return registration.sync.register(TAG).then(()=>true).catch(()=>false)}
function countPending(){all().then(function(items){if(!panel)return;panel.querySelector('[data-upload-count]').textContent=String(items.filter(x=>x.state!=='complete').length)}).catch(function(){});}
function row(file,recordId){
 mount();var p=panel.querySelector('.ssp-upload-panel');p.hidden=false;panel.querySelector('.ssp-upload-toggle').setAttribute('aria-expanded','true');
 var el=document.createElement('article');el.className='ssp-upload-item';el.dataset.uploadId=recordId;
 var name=document.createElement('strong');name.textContent=file.name;
 var meta=document.createElement('span');meta.className='ssp-upload-meta';meta.textContent='Preparing upload · '+format(file.size);
 var track=document.createElement('div');track.className='ssp-upload-track';var bar=document.createElement('i');track.appendChild(bar);
 var pct=document.createElement('span');pct.className='ssp-upload-percent';pct.textContent='0%';
 el.append(name,meta,track,pct);var empty=list.querySelector('.ssp-upload-empty');if(empty)empty.remove();list.prepend(el);
 var ui={el:el,meta:meta,bar:bar,pct:pct};rows.set(recordId,ui);return ui;
}
function setState(recordId,state,message){
 var ui=rows.get(recordId);if(!ui)return;
 ui.meta.textContent=message;
 ui.el.classList.toggle('is-complete',state==='complete');
 ui.el.classList.toggle('is-error',state==='failed'||state==='auth');
 if(state==='background'||state==='queued')ui.pct.textContent='Queued';
 if(state==='complete'){ui.bar.style.width='100%';ui.pct.textContent='100%'}
 countPending();
}
function broadcast(recordId,state,message){setState(recordId,state,message)}
function send(record,ui,allowQueue){
 return new Promise(function(resolve,reject){
  var data=new FormData();data.append('_csrf',record.csrf);data.append('file',record.blob,record.name);data.append('visibility',record.visibility||'public');if(record.category)data.append('category',record.category);
  var xhr=new XMLHttpRequest();xhr.open('POST',record.url,true);xhr.withCredentials=true;xhr.setRequestHeader('Accept','application/json');xhr.setRequestHeader('X-Requested-With','XMLHttpRequest');
  var started=Date.now(),lastAt=started,lastLoaded=0,leaseTimer=null,settled=false;
  function finish(){if(leaseTimer)clearInterval(leaseTimer);active=Math.max(0,active-1)}
  function heartbeat(){record.leaseUntil=Date.now()+15000;record.state='foreground';update(record).catch(function(){});}
  heartbeat();leaseTimer=setInterval(heartbeat,4000);active++;
  xhr.upload.addEventListener('progress',function(e){if(!e.lengthComputable)return;var now=Date.now(),elapsed=Math.max(1,now-lastAt),rate=Math.max(0,(e.loaded-lastLoaded)*1000/elapsed),p=Math.min(99,Math.round(e.loaded/e.total*100));ui.bar.style.width=p+'%';ui.pct.textContent=p+'%';ui.meta.textContent=format(e.loaded)+' of '+format(e.total)+' · '+speed(rate);lastAt=now;lastLoaded=e.loaded});
  xhr.onload=function(){if(settled)return;settled=true;finish();var body={};try{body=JSON.parse(xhr.responseText)}catch(e){}
   if(xhr.status>=200&&xhr.status<300&&body.ok!==false){remove(record.id).catch(function(){});ui.bar.style.width='100%';ui.pct.textContent='100%';ui.meta.textContent='Uploaded successfully';ui.el.classList.add('is-complete');countPending();resolve(body.item||body);return}
   var message=body.message||'Upload failed (HTTP '+xhr.status+').';
   if(allowQueue&&xhr.status>=500){record.state='queued';record.leaseUntil=0;update(record).then(schedule).catch(function(){});setState(record.id,'queued','Server temporarily unavailable · saved to retry');var err=new Error(message);err.queued=true;reject(err);return}
   remove(record.id).catch(function(){});setState(record.id,'failed',message);var error=new Error(message);reject(error)
  };
  xhr.onerror=function(){if(settled)return;settled=true;finish();if(allowQueue){record.state='queued';record.leaseUntil=0;update(record).then(schedule).catch(function(){});setState(record.id,'queued','Connection interrupted · saved to retry');var err=new Error('Connection interrupted. Your file is saved and will retry.');err.queued=true;reject(err)}else{setState(record.id,'failed','Network error. Please retry.');reject(new Error('Network error. Please retry.'))}};
  xhr.onabort=function(){if(settled)return;settled=true;finish();if(allowQueue){record.state='queued';record.leaseUntil=0;update(record).then(schedule).catch(function(){});setState(record.id,'queued','Upload paused · saved to resume');var err=new Error('Upload paused and saved for retry.');err.queued=true;reject(err)}else reject(new Error('Upload cancelled.'))};
  xhr.send(data);
 });
}
async function upload(file,opts){
 opts=opts||{};var recordId=id(),ui=opts.ui||row(file,recordId),record={id:recordId,name:file.name,size:file.size,blob:file,url:opts.url||'/admin/media',csrf:opts.csrf||csrf(opts.form),visibility:opts.visibility||'public',category:opts.category||'',state:'queued',createdAt:Date.now(),leaseUntil:0,attempts:0};
 var persisted=false;
 try{await put(record);persisted=true;await registerWorker();if(backgroundCapable)schedule()}catch(e){ui.meta.textContent='This browser could not save a recovery copy. Keep this page open.'}
 return send(record,ui,persisted);
}
window.SSPUploadFile=function(file,opts){return upload(file,opts)};
function restore(){
 registerWorker().then(function(){return all()}).then(async function(items){
  if(!items.length)return;
  var token=csrf(),pending=[];
  items.forEach(function(record){
   row({name:record.name,size:record.size},record.id);
   if(record.state==='failed'){setState(record.id,'failed',record.lastError||'Upload needs attention.');return}
   if(token){record.csrf=token;record.state='queued';record.leaseUntil=0;record.retryAt=0}
   pending.push(update(record).then(function(){setState(record.id,'queued','Saved upload · waiting to resume')}));
  });
  await Promise.all(pending);
  if(backgroundCapable){schedule();return}
  var queued=items.filter(function(record){return record.state!=='failed'});
  for(var i=0;i<queued.length;i++){var record=queued[i];record.csrf=token||record.csrf;record.leaseUntil=0;try{await send(record,rows.get(record.id),true)}catch(e){}}
 }).catch(function(){});
}
function resumeForeground(){if(backgroundCapable||recovering||document.visibilityState==='hidden')return;recovering=true;all().then(async function(items){var token=csrf();for(var i=0;i<items.length;i++){var record=items[i];if(record.state==='failed'||record.state==='auth')continue;record.csrf=token||record.csrf;record.leaseUntil=0;try{await send(record,rows.get(record.id)||row({name:record.name,size:record.size},record.id),true)}catch(e){if(e.queued)break}}}).catch(function(){}).finally(function(){recovering=false})}
function handleWorkerMessage(event){
 var data=event.data||{};if(data.type!=='ssp-upload-update')return;
 if(data.state==='complete'){setState(data.id,'complete','Uploaded in background');if(data.item&&data.item.url)window.dispatchEvent(new CustomEvent('ssp-upload-complete',{detail:data.item}))}
 else if(data.state==='auth')setState(data.id,'auth','Sign in again to resume this upload.');
 else if(data.state==='failed')setState(data.id,'failed',data.message||'Upload needs attention.');
 else setState(data.id,'queued',data.message||'Waiting for a connection · saved locally');
}
if('serviceWorker'in navigator)navigator.serviceWorker.addEventListener('message',handleWorkerMessage);
if('BroadcastChannel'in window){var channel=new BroadcastChannel('ssp-upload-events');channel.onmessage=function(e){handleWorkerMessage({data:e.data})}}
document.addEventListener('submit',function(e){
 var form=e.target.closest('[data-media-upload-form]');if(!form)return;e.preventDefault();if(form.dataset.uploading==='1')return;
 var input=form.querySelector('[data-media-upload-input]'),files=Array.from(input&&input.files||[]);if(!files.length)return;
 if(files.length>20){if(input)input.setCustomValidity('Upload up to 20 files at a time.');input.reportValidity();return}
 form.dataset.uploading='1';var button=form.querySelector('button[type="submit"]');if(button){button.disabled=true;button.textContent='Uploading…'}
 var visibility=(form.querySelector('[name="visibility"]')||{}).value||'public',token=csrf(form),done=0,failed=0,queued=0;
 var run=async function(){for(var i=0;i<files.length;i++){try{await upload(files[i],{form:form,csrf:token,visibility:visibility})}catch(err){if(err.queued)queued++;else failed++}done++;var status=form.querySelector('[data-media-upload-selection]');if(status)status.textContent=done+' of '+files.length+' files processed'}};
 run().then(function(){form.dataset.uploading='0';if(button){button.disabled=false;button.textContent='Start uploads'}if(input)input.value='';var status=form.querySelector('[data-media-upload-selection]');if(status)status.textContent=failed?done+' processed · '+failed+' failed':queued?queued+' upload(s) saved and will resume automatically':'All '+done+' files uploaded';if(!failed&&!queued)window.setTimeout(function(){window.location.reload()},900)});
});
document.addEventListener('change',function(e){var input=e.target.closest('[data-media-upload-input]');if(!input)return;var status=input.closest('form').querySelector('[data-media-upload-selection]');if(status)status.textContent=input.files.length+' file(s) selected · '+format(Array.from(input.files).reduce(function(n,f){return n+f.size},0))});
window.addEventListener('online',function(){if(backgroundCapable)schedule();else resumeForeground()});
document.addEventListener('visibilitychange',function(){if(document.visibilityState==='visible'){if(backgroundCapable)schedule();else resumeForeground()}});
window.addEventListener('beforeunload',function(e){if(active>0&&!backgroundCapable){e.preventDefault();e.returnValue='Uploads are still in progress.'}});
restore();
})();
