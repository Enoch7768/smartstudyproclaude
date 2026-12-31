(function(){
'use strict';
if(window.SSPUploadFile)return;
var active=0,panel=null,list=null,rows=new Map(),dbPromise=null,registration=null,backgroundCapable=false,recovering=false,handingOff=false,activeRequests=new Map(),cancelledUploads=new Set();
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
 return navigator.serviceWorker.register('/upload-worker.js?v=8',{scope:'/admin/'}).then(function(reg){registration=reg;backgroundCapable=!!(reg.sync&&reg.sync.register);return reg}).catch(function(){return null});
}
function schedule(){if(!registration||!registration.sync||!registration.sync.register)return Promise.resolve(false);return registration.sync.register(TAG).then(()=>true).catch(()=>false)}
async function handoffUploads(){
 if(!registration||handingOff)return;
 handingOff=true;
 var worker=registration.active||registration.waiting||registration.installing;
 if(worker)try{worker.postMessage({type:'ssp-upload-handoff'})}catch(e){}
 var requests=Array.from(activeRequests.values());
 requests.forEach(function(xhr){try{xhr.abort()}catch(e){}});
 try{
  var items=await all();
  for(var i=0;i<items.length;i++){
   var record=items[i];
   if(record.state==='complete'||record.state==='cancelled'||record.state==='failed'||record.state==='auth')continue;
   record.state='queued';record.leaseUntil=0;record.retryAt=0;
   await update(record);
   setState(record.id,'queued','Continuing upload in the background…');
  }
 }catch(e){}
 if(backgroundCapable)await schedule();
}
function countPending(){all().then(function(items){if(!panel)return;panel.querySelector('[data-upload-count]').textContent=String(items.filter(x=>x.state!=='complete').length)}).catch(function(){});}
function row(file,recordId){
 mount();var p=panel.querySelector('.ssp-upload-panel');p.hidden=false;panel.querySelector('.ssp-upload-toggle').setAttribute('aria-expanded','true');
 var el=document.createElement('article');el.className='ssp-upload-item';el.dataset.uploadId=recordId;
 var name=document.createElement('strong');name.textContent=file.name;
 var meta=document.createElement('span');meta.className='ssp-upload-meta';meta.textContent='Preparing upload · '+format(file.size);
 var track=document.createElement('div');track.className='ssp-upload-track';var bar=document.createElement('i');track.appendChild(bar);
 var pct=document.createElement('span');pct.className='ssp-upload-percent';pct.textContent='0%';
 var cancel=document.createElement('button');cancel.type='button';cancel.className='ssp-upload-cancel';cancel.textContent='Cancel upload';cancel.addEventListener('click',function(){cancelUpload(recordId)});el.append(name,meta,track,pct,cancel);var empty=list.querySelector('.ssp-upload-empty');if(empty)empty.remove();list.prepend(el);
 var log=document.createElement('details');log.className='ssp-upload-log';var summary=document.createElement('summary');summary.textContent='Activity log';var entries=document.createElement('ol');entries.className='ssp-upload-log-entries';log.append(summary,entries);el.append(log);var ui={el:el,meta:meta,bar:bar,pct:pct,log:entries,cancel:cancel};rows.set(recordId,ui);return ui;
}
function addLog(record,level,message){var entry={at:Date.now(),level:level,message:String(message||'Upload event')};record.errorLog=record.errorLog||[];record.errorLog.push(entry);if(record.errorLog.length>50)record.errorLog=record.errorLog.slice(-50);update(record).catch(function(){});var ui=rows.get(record.id);if(ui&&ui.log){var line=document.createElement('li');line.className='is-'+level;line.textContent=new Date(entry.at).toLocaleTimeString()+' · '+entry.message;ui.log.prepend(line)}}
function renderLog(record){(record.errorLog||[]).forEach(function(entry){var ui=rows.get(record.id);if(!ui||!ui.log)return;var line=document.createElement('li');line.className='is-'+entry.level;line.textContent=new Date(entry.at).toLocaleTimeString()+' · '+entry.message;ui.log.append(line)})}
function setState(recordId,state,message){
 var ui=rows.get(recordId);if(!ui)return;
 ui.meta.textContent=message;
 ui.el.classList.toggle('is-complete',state==='complete');
 ui.el.classList.toggle('is-error',state==='failed'||state==='auth');ui.el.classList.toggle('is-cancelled',state==='cancelled');if(ui.cancel){ui.cancel.hidden=state==='complete'||state==='cancelled';ui.cancel.disabled=state==='cancelling';}
 if(state==='background'||state==='queued')ui.pct.textContent='Queued';
 if(state==='complete'){ui.bar.style.width='100%';ui.pct.textContent='100%'}
 countPending();
}
function broadcast(recordId,state,message){setState(recordId,state,message)}
function removeCompletedRow(recordId){var ui=rows.get(recordId);if(ui&&ui.el.parentNode)ui.el.parentNode.removeChild(ui.el);rows.delete(recordId);if(list&&!rows.size){var empty=document.createElement('p');empty.className='ssp-upload-empty';empty.textContent='Your uploads will appear here.';list.appendChild(empty);if(panel){panel.querySelector('.ssp-upload-panel').hidden=true;panel.querySelector('.ssp-upload-toggle').setAttribute('aria-expanded','false')}}countPending()}
function apiUrl(path){return '/admin/uploads/resumable'+path}
function isCancelled(record){return cancelledUploads.has(record.id)||record.state==='cancelled'}
async function cancelUpload(recordId){var record;try{record=(await all()).find(function(item){return item.id===recordId})}catch(e){}if(!record)return;cancelledUploads.add(recordId);record.state='cancelled';record.leaseUntil=0;record.retryAt=0;record.lastError='Cancelled by user.';await update(record).catch(function(){});var xhr=activeRequests.get(recordId);if(xhr){try{xhr.abort()}catch(e){}}setState(recordId,'cancelling','Cancelling upload…');if(record.uploadId){var data=new FormData();data.append('_csrf',csrf());try{await jsonRequest(apiUrl('/'+encodeURIComponent(record.uploadId)+'/cancel'),{method:'POST',body:data})}catch(e){addLog(record,'error','Server cleanup could not be confirmed: '+e.message)}}addLog(record,'info','Upload cancelled by user; queued data removed.');await remove(recordId).catch(function(){});setState(recordId,'cancelled','Upload cancelled');}
function parseRetryAfter(value){if(!value)return 0;var seconds=Number(value);if(Number.isFinite(seconds))return Math.max(0,seconds*1000);var date=Date.parse(value);return Number.isFinite(date)?Math.max(0,date-Date.now()):0}
function jsonRequest(url,options){return fetch(url,Object.assign({credentials:'same-origin',headers:{Accept:'application/json','X-Requested-With':'XMLHttpRequest'}},options||{})).then(async function(response){var body={};try{body=await response.json()}catch(e){}if(!response.ok||body.ok===false){var error=new Error(body.message||'Upload request failed (HTTP '+response.status+').');error.status=response.status;error.retryAfterMs=parseRetryAfter(response.headers.get('Retry-After'));throw error}return body})}
function hashBlob(blob){return blob.arrayBuffer().then(function(data){return crypto.subtle.digest('SHA-256',data)}).then(function(hash){return Array.from(new Uint8Array(hash)).map(function(b){return b.toString(16).padStart(2,'0')}).join('')})}
function recordIdForUi(ui){return ui.el.dataset.uploadId}
function retryableChunkError(error){return !error.status||[408,409,425].indexOf(error.status)!==-1||error.status>=500}
async function uploadChunkWithRetry(record,index,chunk,hash,ui){var lastError;for(var attempt=1;attempt<=8;attempt++){if(isCancelled(record))throw new Error('Upload cancelled by user.');try{return await uploadChunk(record,index,chunk,hash,ui)}catch(error){lastError=error;if(error.status===429||!retryableChunkError(error))throw error;try{var state=await jsonRequest(apiUrl('/'+encodeURIComponent(record.uploadId)));if((state.received||[]).indexOf(index)!==-1)return {ok:true,recovered:true}}catch(statusError){if(statusError.status===401||statusError.status===403||statusError.status===419)throw statusError}if(attempt===8)break;var wait=Math.min(3000,500*Math.pow(2,attempt-1));addLog(record,'warning','Chunk '+(index+1)+' retry '+attempt+'/8 after '+error.message+'; retrying in '+wait+' ms.');await new Promise(function(resolve){window.setTimeout(resolve,wait)})}}throw lastError||new Error('Chunk could not be uploaded after retries.')}
function uploadChunk(record,index,chunk,hash,ui){
 return new Promise(function(resolve,reject){
  var data=new FormData();data.append('_csrf',record.csrf);data.append('upload_id',record.uploadId);data.append('index',String(index));data.append('sha256',hash);data.append('chunk',chunk,record.name+'.part');
  var xhr=new XMLHttpRequest();activeRequests.set(recordIdForUi(ui),xhr);xhr.open('POST',apiUrl('/chunk'),true);xhr.withCredentials=true;xhr.setRequestHeader('Accept','application/json');xhr.setRequestHeader('X-Requested-With','XMLHttpRequest');
  var started=Date.now(),lastAt=started,lastLoaded=0,baseBytes=(record.completedChunks||[]).reduce(function(n,i){return n+Math.min(record.chunkSize,record.size-i*record.chunkSize)},0);
  xhr.upload.addEventListener('progress',function(e){if(!e.lengthComputable)return;var now=Date.now(),rate=Math.max(0,(e.loaded-lastLoaded)*1000/Math.max(1,now-lastAt)),sent=Math.min(record.size,baseBytes+e.loaded),p=Math.min(99,Math.round(sent/record.size*100));ui.bar.style.width=p+'%';ui.pct.textContent=p+'%';ui.meta.textContent=format(sent)+' of '+format(record.size)+' · '+speed(rate)+' · sending chunk '+(index+1)+'/'+record.totalChunks;lastAt=now;lastLoaded=e.loaded});
  xhr.onload=function(){activeRequests.delete(record.id);var body={};try{body=JSON.parse(xhr.responseText)}catch(e){}if(xhr.status>=200&&xhr.status<300&&body.ok!==false){resolve(body);return}var error=new Error(body.message||'Chunk upload failed (HTTP '+xhr.status+').');error.status=xhr.status;error.retryAfterMs=parseRetryAfter(xhr.getResponseHeader('Retry-After'));reject(error)};
  xhr.onerror=function(){activeRequests.delete(record.id);reject(new Error('Connection interrupted while sending a chunk.'))};
  xhr.onabort=function(){activeRequests.delete(record.id);reject(new Error('Chunk upload was cancelled.'))};
  xhr.send(data);
 });
}
async function runResumable(record,ui,allowQueue){
 active++;record.leaseUntil=Date.now()+15000;update(record).catch(function(){});var leaseTimer=setInterval(function(){record.leaseUntil=Date.now()+15000;update(record).catch(function(){})},4000);
 try{
  if(isCancelled(record))throw new Error('Upload cancelled by user.');
  if(!record.uploadId){
   var initData=new FormData();initData.append('_csrf',record.csrf);initData.append('filename',record.name);initData.append('size',String(record.size));initData.append('visibility',record.visibility||'public');initData.append('target',record.target||'media');if(record.category)initData.append('category',record.category);
   var initialized=await jsonRequest(apiUrl('/init'),{method:'POST',body:initData});record.uploadId=initialized.upload_id;record.chunkSize=initialized.chunk_size;record.totalChunks=initialized.total_chunks;record.completedChunks=[];if(isCancelled(record)){var cancelData=new FormData();cancelData.append('_csrf',record.csrf);await jsonRequest(apiUrl('/'+encodeURIComponent(record.uploadId)+'/cancel'),{method:'POST',body:cancelData}).catch(function(){});throw new Error('Upload cancelled by user.')}await update(record);
  }
  if(isCancelled(record))throw new Error('Upload cancelled by user.');
  var state=await jsonRequest(apiUrl('/'+encodeURIComponent(record.uploadId)));
  if(isCancelled(record)){var cancelData=new FormData();cancelData.append('_csrf',record.csrf);await jsonRequest(apiUrl('/'+encodeURIComponent(record.uploadId)+'/cancel'),{method:'POST',body:cancelData}).catch(function(){});throw new Error('Upload cancelled by user.')}
  var received=new Set(state.received||[]);
  record.completedChunks=Array.from(received);record.chunkSize=state.chunk_size;record.totalChunks=state.total_chunks;await update(record);
  for(var index=0;index<record.totalChunks;index++){
   if(isCancelled(record))throw new Error('Upload cancelled by user.');
   if(handingOff)throw Object.assign(new Error('Upload handed to background worker.'),{handoff:true});
   if(received.has(index))continue;
   var begin=index*record.chunkSize,chunk=record.blob.slice(begin,Math.min(record.size,begin+record.chunkSize)),chunkStart=Date.now(),hash=await hashBlob(chunk);
   if(isCancelled(record))throw new Error('Upload cancelled by user.');
   if(handingOff)throw Object.assign(new Error('Upload handed to background worker.'),{handoff:true});
   await uploadChunkWithRetry(record,index,chunk,hash,ui);
   if(isCancelled(record))throw new Error('Upload cancelled by user.');
   if(handingOff)throw Object.assign(new Error('Upload handed to background worker.'),{handoff:true});
   addLog(record,'success','Chunk '+(index+1)+'/'+record.totalChunks+' uploaded and checksum verified ('+format(chunk.size)+').');
   received.add(index);record.completedChunks=Array.from(received);record.state='foreground';record.retryAt=0;record.lastError='';record.attempts=0;await update(record);
   var bytes=Math.min(record.size,received.size*record.chunkSize),percent=Math.min(99,Math.round(bytes/record.size*100));ui.bar.style.width=percent+'%';ui.pct.textContent=percent+'%';ui.meta.textContent=received.size+' of '+record.totalChunks+' chunks uploaded · '+format(bytes)+' of '+format(record.size)+' · '+speed(chunk.size/Math.max(0.001,(Date.now()-chunkStart)/1000));
  }
  if(isCancelled(record))throw new Error('Upload cancelled by user.');
  var result=await jsonRequest(apiUrl('/'+encodeURIComponent(record.uploadId)+'/complete'),{method:'POST',body:(function(){var d=new FormData();d.append('_csrf',record.csrf);return d})()});
  addLog(record,'success','Upload finalized and saved to the media library.');await remove(record.id);ui.bar.style.width='100%';ui.pct.textContent='100%';ui.meta.textContent='Uploaded successfully';ui.el.classList.add('is-complete');var uploadedItem=result.item||result;window.dispatchEvent(new CustomEvent('ssp-upload-complete',{detail:uploadedItem}));removeCompletedRow(record.id);return uploadedItem;
 }catch(error){
  if(error.handoff||handingOff){record.state='queued';record.leaseUntil=0;record.retryAt=0;record.lastError='';await update(record).catch(function(){});setState(record.id,'queued','Continuing upload in the background…');schedule();error.queued=true;}
  else if(isCancelled(record)){record.state='cancelled';setState(record.id,'cancelled','Upload cancelled');}
  else if(error.status===401||error.status===403||error.status===419){record.state='auth';record.lastError=error.message;record.leaseUntil=0;addLog(record,'error','Authentication error (HTTP '+error.status+'): '+error.message);await update(record).catch(function(){});setState(record.id,'auth','Authentication error · '+error.message+' · Sign in to resume.');error.auth=true;
  }else if(allowQueue&&(error.status===undefined||error.status===408||error.status===429||error.status>=500)){
   record.state='queued';record.leaseUntil=0;record.attempts=(record.attempts||0)+1;var retryDelay=error.status===429?Math.max(error.retryAfterMs||30000,1000):3000;record.retryAt=Date.now()+retryDelay;record.lastError=error.message;record.lastErrorAt=Date.now();var retryMs=Math.max(0,record.retryAt-Date.now());addLog(record,'error','Upload error (HTTP '+(error.status||'network')+'): '+error.message+'. Retry scheduled in '+Math.ceil(retryMs/1000)+' seconds.');await update(record).catch(function(){});schedule();setState(record.id,'queued','Error: '+error.message+' · retry in '+Math.ceil(retryMs/1000)+'s');error.queued=true;
  }else{record.state='failed';record.lastError=error.message;record.lastErrorAt=Date.now();addLog(record,'error','Upload failed (HTTP '+(error.status||'unknown')+'): '+error.message);await update(record).catch(function(){});setState(record.id,'failed','Upload error: '+error.message)}
  throw error;
 }finally{clearInterval(leaseTimer);active=Math.max(0,active-1);record.leaseUntil=0;if(!isCancelled(record))await update(record).catch(function(){})}
}
async function optimizeImage(file){
 if(!('createImageBitmap'in window)||!document.createElement('canvas').toBlob)throw new Error('This browser cannot optimize images. Use a current version of Chrome, Edge, Firefox or Safari.');
 var bitmap;
 try{bitmap=await createImageBitmap(file,{imageOrientation:'from-image'})}catch(e){throw new Error('This image format could not be decoded by your browser.')}
 try{
  var scale=Math.min(1,2560/Math.max(bitmap.width,bitmap.height)),canvas=document.createElement('canvas');
  canvas.width=Math.max(1,Math.round(bitmap.width*scale));canvas.height=Math.max(1,Math.round(bitmap.height*scale));
  var ctx=canvas.getContext('2d',{alpha:true});if(!ctx)throw new Error('Image processing is unavailable in this browser.');
  ctx.drawImage(bitmap,0,0,canvas.width,canvas.height);
  var qualities=[.82,.74,.66,.58,.50,.42,.34];
  for(var i=0;i<qualities.length;i++){
   var blob=await new Promise(function(resolve){canvas.toBlob(resolve,'image/webp',qualities[i])});
   if(!blob||blob.type!=='image/webp')throw new Error('The browser could not encode this image as WebP.');
   if(blob.size<=1048576||i===qualities.length-1)return new File([blob],file.name.replace(/\.[^.]+$/,'')+'.webp',{type:'image/webp',lastModified:Date.now()});
  }
  throw new Error('Image optimization failed.');
 }finally{bitmap.close();canvas.width=canvas.height=1}
}
async function optimizeVideo(file){
 if(!window.MediaRecorder||!HTMLMediaElement.prototype.captureStream&&!HTMLMediaElement.prototype.mozCaptureStream)throw new Error('This browser cannot re-encode videos locally. Use a current Chrome, Edge or Firefox browser.');
 var url=URL.createObjectURL(file),video=document.createElement('video'),canvas=document.createElement('canvas'),ctx=canvas.getContext('2d'),stream=null,recorder=null,chunks=[];
 video.muted=false;video.volume=0;video.playsInline=true;video.preload='auto';video.src=url;
 try{
  await new Promise(function(resolve,reject){video.onloadedmetadata=resolve;video.onerror=function(){reject(new Error('This video could not be opened by your browser.'))}});
  var scale=Math.min(1,1280/Math.max(video.videoWidth,video.videoHeight));
  canvas.width=Math.max(2,Math.floor(video.videoWidth*scale/2)*2);canvas.height=Math.max(2,Math.floor(video.videoHeight*scale/2)*2);
  stream=canvas.captureStream(24);
  var capture=video.captureStream?video.captureStream():video.mozCaptureStream();
  capture.getAudioTracks().forEach(function(track){stream.addTrack(track)});
  var types=['video/webm;codecs=vp9,opus','video/webm;codecs=vp8,opus','video/webm','video/mp4'];
  var mime=types.find(function(type){return MediaRecorder.isTypeSupported(type)});
  if(!mime)throw new Error('This browser has no supported built-in video encoder. Use a current Chrome, Edge, Firefox or Safari browser.');
  recorder=new MediaRecorder(stream,{mimeType:mime,videoBitsPerSecond:1800000,audioBitsPerSecond:96000});
  var finished=new Promise(function(resolve,reject){
   recorder.ondataavailable=function(e){if(e.data&&e.data.size)chunks.push(e.data)};
   recorder.onerror=function(){reject(new Error('The browser video encoder stopped unexpectedly.'))};
   recorder.onstop=function(){resolve()};
   video.onended=function(){if(recorder.state!=='inactive')recorder.stop()};
  });
  var draw=function(){if(recorder&&recorder.state==='recording'&&!video.paused&&!video.ended){ctx.drawImage(video,0,0,canvas.width,canvas.height);requestAnimationFrame(draw)}};
  recorder.start(1000);
  await video.play();draw();
  await finished;
  var blob=new Blob(chunks,{type:mime.split(';')[0]});
  if(!blob.size)throw new Error('The browser produced an empty optimized video.');
  var ext=blob.type==='video/mp4'?'mp4':'webm';
  return new File([blob],file.name.replace(/\.[^.]+$/,'')+'.'+ext,{type:blob.type,lastModified:Date.now()});
 }finally{
  if(recorder&&recorder.state!=='inactive')try{recorder.stop()}catch(e){}
  if(stream)stream.getTracks().forEach(function(t){t.stop()});
  video.pause();video.removeAttribute('src');video.load();URL.revokeObjectURL(url);canvas.width=canvas.height=1;
 }
}
async function optimizeMedia(file){
 if(file.type.indexOf('image/')===0)return optimizeImage(file);
 if(file.type.indexOf('video/')===0)return optimizeVideo(file);
 return file;
}
async function upload(file,opts){
 file=await optimizeMedia(file);
 opts=opts||{};if(!file||file.size<1)throw new Error('The selected file is empty. Choose a file with content and try again.');var recordId=id(),ui=opts.ui||row(file,recordId),record={id:recordId,name:file.name,size:file.size,blob:file,url:opts.url||'/admin/media',csrf:opts.csrf||csrf(opts.form),visibility:opts.visibility||'public',category:opts.category||'',target:'media',state:'queued',createdAt:Date.now(),leaseUntil:0,attempts:0,completedChunks:[],errorLog:[]};
 record.leaseUntil=Date.now()+15000;
 try{await put(record);await registerWorker();if(backgroundCapable)schedule()}catch(e){ui.meta.textContent='Browser storage unavailable. Keep this page open while uploading.';record.state='foreground'}
 return runResumable(record,ui,true);
}
window.SSPUploadFile=function(file,opts){return upload(file,opts)};
function restore(){
 registerWorker().then(function(){return all()}).then(async function(items){
  if(!items.length)return;
  var token=csrf(),pending=[];
  items.forEach(function(record){
   row({name:record.name,size:record.size},record.id);renderLog(record);
   if(record.state==='cancelled'){remove(record.id);return}if(record.state==='failed'){setState(record.id,'failed',record.lastError||'Upload needs attention.');return}
   var leased=record.leaseUntil>Date.now();if(token)record.csrf=token;if(!leased){record.state='queued';record.leaseUntil=0;if(!record.lastError)record.retryAt=0}
   pending.push(update(record).then(function(){setState(record.id,'queued',record.lastError?'Error: '+record.lastError+' · retry pending':leased?'Upload is continuing in the background':'Saved upload · waiting to resume')}));
  });
  await Promise.all(pending);
  if(registration){var worker=registration.active||registration.waiting||registration.installing;if(worker)try{worker.postMessage({type:'ssp-upload-handoff'})}catch(e){}if(backgroundCapable)schedule();return}
  if(items.some(function(record){return record.leaseUntil>Date.now()}))window.setTimeout(resumeForeground,16000);
  var queued=items.filter(function(record){return record.state!=='failed'}),nextRetry=0;
  for(var i=0;i<queued.length;i++){var record=queued[i];if(record.leaseUntil>Date.now())continue;if((record.retryAt||0)>Date.now()){nextRetry=nextRetry?Math.min(nextRetry,record.retryAt):record.retryAt;continue}record.csrf=token||record.csrf;record.leaseUntil=0;try{await runResumable(record,rows.get(record.id),true)}catch(e){}}
  if(nextRetry)window.setTimeout(resumeForeground,Math.max(1000,nextRetry-Date.now()));
 }).catch(function(){});
}
function resumeForeground(){if(backgroundCapable||recovering||document.visibilityState==='hidden')return;recovering=true;all().then(async function(items){var token=csrf(),nextRetry=0;for(var i=0;i<items.length;i++){var record=items[i];if(record.state==='failed')continue;if(record.leaseUntil>Date.now())continue;if((record.retryAt||0)>Date.now()){nextRetry=nextRetry?Math.min(nextRetry,record.retryAt):record.retryAt;continue}record.csrf=token||record.csrf;record.leaseUntil=0;try{await runResumable(record,rows.get(record.id)||row({name:record.name,size:record.size},record.id),true)}catch(e){if(e.queued)break}}if(nextRetry)window.setTimeout(resumeForeground,Math.max(1000,nextRetry-Date.now()))}).catch(function(){}).finally(function(){recovering=false})}
function handleWorkerMessage(event){
 var data=event.data||{};if(data.type!=='ssp-upload-update')return;
 if(data.state==='complete'){if(data.item)window.dispatchEvent(new CustomEvent('ssp-upload-complete',{detail:data.item}));removeCompletedRow(data.id)}
 else if(data.state==='cancelled')setState(data.id,'cancelled','Upload cancelled');
 else if(data.state==='auth')setState(data.id,'auth',data.message||'Sign in again to resume this upload.');
 else if(data.state==='failed')setState(data.id,'failed',data.message||'Upload needs attention.');
 else if(data.state==='queued')setState(data.id,'queued',data.message||'Upload queued');else if(data.state==='progress'){var ui=rows.get(data.id);if(ui){ui.bar.style.width=(data.percent||0)+'%';ui.pct.textContent=(data.percent||0)+'%';ui.meta.textContent=data.message||'Background upload progress'}}
 if(data.log){var recId=data.id,ui=rows.get(recId);if(ui&&ui.log){var line=document.createElement('li');line.className='is-'+(data.level||'info');line.textContent=new Date().toLocaleTimeString()+' · '+data.log;ui.log.prepend(line)}}
}
if('serviceWorker'in navigator)navigator.serviceWorker.addEventListener('message',handleWorkerMessage);
if('BroadcastChannel'in window){var channel=new BroadcastChannel('ssp-upload-events');channel.onmessage=function(e){handleWorkerMessage({data:e.data})}}
document.addEventListener('submit',function(e){
 var replaceForm=e.target.closest('form[action*="/admin/media/"][action$="/replace"]');
 if(replaceForm&&replaceForm.dataset.mediaOptimized!=='1'){
  var replaceInput=replaceForm.querySelector('input[type="file"]'),replaceFile=replaceInput&&replaceInput.files&&replaceInput.files[0];
  if(!replaceFile)return;
  e.preventDefault();var replaceButton=replaceForm.querySelector('button[type="submit"]');if(replaceButton){replaceButton.disabled=true;replaceButton.textContent='Optimizing…'}
  optimizeMedia(replaceFile).then(function(optimized){var transfer=new DataTransfer();transfer.items.add(optimized);replaceInput.files=transfer.files;replaceForm.dataset.mediaOptimized='1';replaceForm.submit()}).catch(function(error){if(replaceButton){replaceButton.disabled=false;replaceButton.textContent='Replace'}var note=document.createElement('p');note.className='small';note.setAttribute('role','alert');note.textContent=error.message||'Media optimization failed.';replaceForm.appendChild(note)});
  return;
 }
 var form=e.target.closest('[data-media-upload-form]');if(!form)return;e.preventDefault();if(form.dataset.uploading==='1')return;
 var input=form.querySelector('[data-media-upload-input]'),files=Array.from(input&&input.files||[]);if(!files.length)return;
 if(files.length>20){if(input)input.setCustomValidity('Upload up to 20 files at a time.');input.reportValidity();return}
 form.dataset.uploading='1';var button=form.querySelector('button[type="submit"]');if(button){button.disabled=true;button.textContent='Uploading…'}
 var visibility=(form.querySelector('[name="visibility"]')||{}).value||'public',token=csrf(form),done=0,failed=0,queued=0;
 var run=async function(){for(var i=0;i<files.length;i++){try{await upload(files[i],{form:form,csrf:token,visibility:visibility})}catch(err){if(err.queued)queued++;else failed++}done++;var status=form.querySelector('[data-media-upload-selection]');if(status)status.textContent=done+' of '+files.length+' files processed'}};
 run().then(function(){form.dataset.uploading='0';if(button){button.disabled=false;button.textContent='Start uploads'}if(input)input.value='';var status=form.querySelector('[data-media-upload-selection]');if(status)status.textContent=failed?done+' processed · '+failed+' failed':queued?queued+' upload(s) saved and will resume automatically':'All '+done+' files uploaded';});
});
document.addEventListener('change',function(e){var input=e.target.closest('[data-media-upload-input]');if(!input)return;var status=input.closest('form').querySelector('[data-media-upload-selection]');if(status)status.textContent=input.files.length+' file(s) selected · '+format(Array.from(input.files).reduce(function(n,f){return n+f.size},0))});
window.addEventListener('online',function(){if(registration){var worker=registration.active||registration.waiting||registration.installing;if(worker)try{worker.postMessage({type:'ssp-upload-handoff'})}catch(e){}if(backgroundCapable)schedule()}else resumeForeground()});
document.addEventListener('visibilitychange',function(){if(document.visibilityState==='hidden'){handoffUploads();return}handingOff=false;if(registration){var worker=registration.active||registration.waiting||registration.installing;if(worker)try{worker.postMessage({type:'ssp-upload-handoff'})}catch(e){}if(backgroundCapable)schedule()}else resumeForeground()});
window.addEventListener('pagehide',function(){handoffUploads()});
window.addEventListener('beforeunload',function(e){if(active>0&&!registration){e.preventDefault();e.returnValue='Uploads are still in progress.'}});
restore();
})();
