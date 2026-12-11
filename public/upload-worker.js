'use strict';
const DB='ssp-upload-queue',STORE='uploads',TAG='ssp-upload-queue',API='/admin/uploads/resumable';
function openDb(){return new Promise((resolve,reject)=>{const r=indexedDB.open(DB,1);r.onupgradeneeded=()=>{if(!r.result.objectStoreNames.contains(STORE))r.result.createObjectStore(STORE,{keyPath:'id'})};r.onsuccess=()=>resolve(r.result);r.onerror=()=>reject(r.error)})}
function request(mode,fn){return openDb().then(db=>new Promise((resolve,reject)=>{const tx=db.transaction(STORE,mode),req=fn(tx.objectStore(STORE));tx.oncomplete=()=>resolve(req&&req.result);tx.onerror=()=>reject(tx.error);tx.onabort=()=>reject(tx.error)}))}
const getAll=()=>request('readonly',s=>s.getAll()),get=id=>request('readonly',s=>s.get(id)),put=v=>request('readwrite',s=>s.put(v)),del=id=>request('readwrite',s=>s.delete(id));
const sleep=ms=>new Promise(resolve=>setTimeout(resolve,ms));
async function logEvent(record,level,message){record.errorLog=record.errorLog||[];record.errorLog.push({at:Date.now(),level,message:String(message)});if(record.errorLog.length>50)record.errorLog=record.errorLog.slice(-50);await put(record);await notify({id:record.id,level,log:message})}
async function notify(data){const payload={type:'ssp-upload-update',...data};try{const channel=new BroadcastChannel('ssp-upload-events');channel.postMessage(payload);channel.close()}catch(e){}const clients=await self.clients.matchAll({type:'window',includeUncontrolled:true});clients.forEach(client=>client.postMessage(payload))}
function parseRetryAfter(value){if(!value)return 0;const seconds=Number(value);if(Number.isFinite(seconds))return Math.max(0,seconds*1000);const date=Date.parse(value);return Number.isFinite(date)?Math.max(0,date-Date.now()):0}
async function requestJson(url,options){const response=await fetch(url,Object.assign({credentials:'include',headers:{Accept:'application/json','X-Requested-With':'XMLHttpRequest'}},options||{}));let body={};try{body=await response.json()}catch(e){}if(!response.ok||body.ok===false){const error=new Error(body.message||'Upload request failed (HTTP '+response.status+').');error.status=response.status;error.retryAfterMs=parseRetryAfter(response.headers.get('Retry-After'));throw error}return body}
async function digest(blob){const data=await blob.arrayBuffer();const hash=await crypto.subtle.digest('SHA-256',data);return Array.from(new Uint8Array(hash)).map(b=>b.toString(16).padStart(2,'0')).join('')}
function retryable(error){return !error.status||[408,409,425].includes(error.status)||error.status>=500}
async function sendChunk(record,index,blob,sha){let lastError;for(let attempt=1;attempt<=8;attempt++){record=await get(record.id);if(!record||record.state==='cancelled')throw new Error('Upload cancelled by user.');const data=new FormData();data.append('_csrf',record.csrf||'');data.append('upload_id',record.uploadId);data.append('index',String(index));data.append('sha256',sha);data.append('chunk',blob,record.name+'.part');try{return await requestJson(API+'/chunk',{method:'POST',body:data})}catch(error){lastError=error;if(error.status===429||!retryable(error))throw error;try{const status=await requestJson(API+'/'+encodeURIComponent(record.uploadId));if((status.received||[]).includes(index))return {ok:true,recovered:true}}catch(statusError){if(statusError.status===401||statusError.status===403||statusError.status===419)throw statusError}if(attempt===8)break;const wait=Math.min(3000,500*Math.pow(2,attempt-1));await logEvent(record,'warning','Chunk '+(index+1)+' retry '+attempt+'/8 after '+error.message+'; retrying in '+wait+' ms.');await sleep(wait)}}throw lastError||new Error('Chunk could not be uploaded after retries.')}
async function processOne(record){
 if(!record||!record.id)return;
 record=await get(record.id);if(!record||record.state==='cancelled')return;
 const deadline=Date.now()+22000;
 while(record.leaseUntil>Date.now()&&Date.now()<deadline){await sleep(Math.min(1200,record.leaseUntil-Date.now()));record=await get(record.id);if(!record)return}
 if(record.leaseUntil>Date.now()){await self.registration.sync.register(TAG);return}
 if(record.state==='auth'||record.state==='failed')return;
 const destination=new URL(record.url||'/admin/media',self.location.origin);
 if(destination.origin!==self.location.origin||!/^\/admin\/(media|builder\/media)$/.test(destination.pathname)){record.state='failed';record.lastError='Upload destination is not allowed.';await put(record);await notify({id:record.id,state:'failed',message:record.lastError});return}
 if(!record.uploadId){
  const data=new FormData();data.append('_csrf',record.csrf||'');data.append('filename',record.name);data.append('size',String(record.size));data.append('visibility',record.visibility||'public');data.append('target',record.target|| (destination.pathname==='/admin/builder/media'?'builder':'media'));if(record.category)data.append('category',record.category);
  const init=await requestJson(API+'/init',{method:'POST',body:data});record=await get(record.id);if(!record||record.state==='cancelled'){const cancel=new FormData();cancel.append('_csrf',record.csrf||'');await requestJson(API+'/'+encodeURIComponent(init.upload_id)+'/cancel',{method:'POST',body:cancel}).catch(()=>{});return}record.uploadId=init.upload_id;record.chunkSize=init.chunk_size;record.totalChunks=init.total_chunks;record.completedChunks=[];await put(record);
 }
 const state=await requestJson(API+'/'+encodeURIComponent(record.uploadId));
 record=await get(record.id);if(!record||record.state==='cancelled')return;
 const received=new Set(state.received||[]);record.chunkSize=state.chunk_size;record.totalChunks=state.total_chunks;record.completedChunks=Array.from(received);record.state='background';await put(record);
 await notify({id:record.id,state:'queued',message:'Resuming '+received.size+' of '+record.totalChunks+' chunks in background…'});
 for(let index=0;index<record.totalChunks;index++){
  record=await get(record.id);if(!record||record.state==='cancelled'){await notify({id:record?.id||'',state:'cancelled',message:'Upload cancelled'});return}
  if(received.has(index))continue;
  record.leaseUntil=Date.now()+20000;await put(record);
  const start=index*record.chunkSize,blob=record.blob.slice(start,Math.min(record.size,start+record.chunkSize)),sha=await digest(blob);
  const chunkStarted=Date.now();
  await sendChunk(record,index,blob,sha);
  record=await get(record.id);if(!record||record.state==='cancelled')return;
  const elapsed=Math.max(0.001,(Date.now()-chunkStarted)/1000),rate=blob.size/elapsed;
  received.add(index);record.completedChunks=Array.from(received);record.leaseUntil=Date.now()+20000;record.retryAt=0;record.lastError='';record.attempts=0;await put(record);
  const sentBytes=Array.from(received).reduce((sum,i)=>sum+Math.min(record.chunkSize,record.size-i*record.chunkSize),0),percent=Math.min(99,Math.round(sentBytes/record.size*100));
  await notify({id:record.id,state:'progress',percent,message:received.size+' of '+record.totalChunks+' chunks · '+(sentBytes/1048576).toFixed(1)+' MB of '+(record.size/1048576).toFixed(1)+' MB · '+(rate/1048576).toFixed(2)+' MB/s (last chunk average)'});
  await logEvent(record,'success','Background chunk '+(index+1)+'/'+record.totalChunks+' uploaded and verified; '+(rate/1048576).toFixed(2)+' MB/s average.');
 }
 record=await get(record.id);if(!record||record.state==='cancelled')return;
 record.leaseUntil=Date.now()+20000;await put(record);
 const complete=new FormData();complete.append('_csrf',record.csrf||'');
 const result=await requestJson(API+'/'+encodeURIComponent(record.uploadId)+'/complete',{method:'POST',body:complete});
 await del(record.id);await notify({id:record.id,state:'complete',item:result.item||result});
}
async function runQueue(){
 const records=await getAll();
 for(const item of records){
  if(item.state==='auth'||item.state==='failed'||item.state==='cancelled')continue;
  if((item.retryAt||0)>Date.now()){await self.registration.sync.register(TAG);continue}
  try{await processOne(item)}
  catch(error){
   const record=await get(item.id);if(!record)continue;
   if(error.status===401||error.status===403||error.status===419){record.state='auth';record.lastError=error.message;record.leaseUntil=0;await logEvent(record,'error','Authentication error (HTTP '+error.status+'): '+error.message);await notify({id:record.id,state:'auth',message:'Authentication error: '+error.message+' · Sign in to resume.'});continue}
   if(error.status>=400&&error.status<500&&error.status!==408&&error.status!==429){record.state='failed';record.lastError=error.message;record.leaseUntil=0;await logEvent(record,'error','Upload failed (HTTP '+error.status+'): '+error.message);await notify({id:record.id,state:'failed',message:'Upload error: '+error.message});continue}
   record.state='queued';record.leaseUntil=0;record.attempts=(record.attempts||0)+1;const retryDelay=error.status===429?Math.max(error.retryAfterMs||30000,1000):3000;record.retryAt=Date.now()+retryDelay;record.lastError=error.message;await logEvent(record,'error','Background upload error (HTTP '+(error.status||'network')+'): '+error.message+'. Retry '+record.attempts+' scheduled in '+Math.ceil((record.retryAt-Date.now())/1000)+' seconds.');await notify({id:record.id,state:'queued',message:'Error: '+error.message+' · retry '+record.attempts+' scheduled in '+Math.ceil((record.retryAt-Date.now())/1000)+'s'});await self.registration.sync.register(TAG);
  }
 }
}
self.addEventListener('install',event=>event.waitUntil(self.skipWaiting()));
self.addEventListener('activate',event=>event.waitUntil(self.clients.claim()));
self.addEventListener('sync',event=>{if(event.tag===TAG)event.waitUntil(runQueue())});
self.addEventListener('message',event=>{if(event.data&&event.data.type==='ssp-upload-handoff')event.waitUntil(runQueue())});
