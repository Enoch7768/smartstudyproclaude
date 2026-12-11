'use strict';
const DB='ssp-upload-queue',STORE='uploads',TAG='ssp-upload-queue',API='/admin/uploads/resumable';
function openDb(){return new Promise((resolve,reject)=>{const r=indexedDB.open(DB,1);r.onupgradeneeded=()=>{if(!r.result.objectStoreNames.contains(STORE))r.result.createObjectStore(STORE,{keyPath:'id'})};r.onsuccess=()=>resolve(r.result);r.onerror=()=>reject(r.error)})}
function request(mode,fn){return openDb().then(db=>new Promise((resolve,reject)=>{const tx=db.transaction(STORE,mode),req=fn(tx.objectStore(STORE));tx.oncomplete=()=>resolve(req&&req.result);tx.onerror=()=>reject(tx.error);tx.onabort=()=>reject(tx.error)}))}
const getAll=()=>request('readonly',s=>s.getAll()),get=id=>request('readonly',s=>s.get(id)),put=v=>request('readwrite',s=>s.put(v)),del=id=>request('readwrite',s=>s.delete(id));
const sleep=ms=>new Promise(resolve=>setTimeout(resolve,ms));
async function notify(data){const payload={type:'ssp-upload-update',...data};try{const channel=new BroadcastChannel('ssp-upload-events');channel.postMessage(payload);channel.close()}catch(e){}const clients=await self.clients.matchAll({type:'window',includeUncontrolled:true});clients.forEach(client=>client.postMessage(payload))}
async function requestJson(url,options){const response=await fetch(url,Object.assign({credentials:'include',headers:{Accept:'application/json','X-Requested-With':'XMLHttpRequest'}},options||{}));let body={};try{body=await response.json()}catch(e){}if(!response.ok||body.ok===false){const error=new Error(body.message||'Upload request failed (HTTP '+response.status+').');error.status=response.status;throw error}return body}
async function digest(blob){const bytes=await crypto.subtle.digest('SHA-256',blob);return Array.from(new Uint8Array(bytes)).map(b=>b.toString(16).padStart(2,'0')).join('')}
async function processOne(record){
 if(!record||!record.id)return;
 const deadline=Date.now()+22000;
 while(record.leaseUntil>Date.now()&&Date.now()<deadline){await sleep(Math.min(1200,record.leaseUntil-Date.now()));record=await get(record.id);if(!record)return}
 if(record.leaseUntil>Date.now()){await self.registration.sync.register(TAG);return}
 if(record.state==='auth'||record.state==='failed')return;
 const destination=new URL(record.url||'/admin/media',self.location.origin);
 if(destination.origin!==self.location.origin||!/^\/admin\/(media|builder\/media)$/.test(destination.pathname)){record.state='failed';record.lastError='Upload destination is not allowed.';await put(record);await notify({id:record.id,state:'failed',message:record.lastError});return}
 if(!record.uploadId){
  const data=new FormData();data.append('_csrf',record.csrf||'');data.append('filename',record.name);data.append('size',String(record.size));data.append('visibility',record.visibility||'public');data.append('target',record.target|| (destination.pathname==='/admin/builder/media'?'builder':'media'));if(record.category)data.append('category',record.category);
  const init=await requestJson(API+'/init',{method:'POST',body:data});record.uploadId=init.upload_id;record.chunkSize=init.chunk_size;record.totalChunks=init.total_chunks;record.completedChunks=[];await put(record);
 }
 const state=await requestJson(API+'/'+encodeURIComponent(record.uploadId));
 const received=new Set(state.received||[]);record.chunkSize=state.chunk_size;record.totalChunks=state.total_chunks;record.completedChunks=Array.from(received);record.state='background';await put(record);
 await notify({id:record.id,state:'queued',message:'Resuming '+received.size+' of '+record.totalChunks+' chunks in background…'});
 for(let index=0;index<record.totalChunks;index++){
  if(received.has(index))continue;
  record.leaseUntil=Date.now()+20000;await put(record);
  const start=index*record.chunkSize,blob=record.blob.slice(start,Math.min(record.size,start+record.chunkSize)),sha=await digest(blob);
  const data=new FormData();data.append('_csrf',record.csrf||'');data.append('upload_id',record.uploadId);data.append('index',String(index));data.append('sha256',sha);data.append('chunk',blob,record.name+'.part');
  await requestJson(API+'/chunk',{method:'POST',body:data});
  received.add(index);record.completedChunks=Array.from(received);record.leaseUntil=Date.now()+20000;await put(record);
  await notify({id:record.id,state:'queued',message:received.size+' of '+record.totalChunks+' chunks uploaded'});
 }
 record.leaseUntil=Date.now()+20000;await put(record);
 const complete=new FormData();complete.append('_csrf',record.csrf||'');
 const result=await requestJson(API+'/'+encodeURIComponent(record.uploadId)+'/complete',{method:'POST',body:complete});
 await del(record.id);await notify({id:record.id,state:'complete',item:result.item||result});
}
async function runQueue(){
 const records=await getAll();
 for(const item of records){
  if(item.state==='auth'||item.state==='failed')continue;
  if((item.retryAt||0)>Date.now()){await self.registration.sync.register(TAG);continue}
  try{await processOne(item)}
  catch(error){
   const record=await get(item.id);if(!record)continue;
   if(error.status===401||error.status===403||error.status===419){record.state='auth';record.lastError=error.message;record.leaseUntil=0;await put(record);await notify({id:record.id,state:'auth',message:'Sign in again to resume this upload.'});continue}
   if(error.status>=400&&error.status<500&&error.status!==408&&error.status!==429){record.state='failed';record.lastError=error.message;record.leaseUntil=0;await put(record);await notify({id:record.id,state:'failed',message:error.message});continue}
   record.state='queued';record.leaseUntil=0;record.attempts=(record.attempts||0)+1;record.retryAt=Date.now()+Math.min(3600000,Math.pow(2,record.attempts)*15000);record.lastError=error.message;await put(record);await notify({id:record.id,state:'queued',message:'Chunk '+(record.completedChunks||[]).length+' saved · waiting to retry'});await self.registration.sync.register(TAG);
  }
 }
}
self.addEventListener('install',event=>event.waitUntil(self.skipWaiting()));
self.addEventListener('activate',event=>event.waitUntil(self.clients.claim()));
self.addEventListener('sync',event=>{if(event.tag===TAG)event.waitUntil(runQueue())});
