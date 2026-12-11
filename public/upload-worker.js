'use strict';
const DB='ssp-upload-queue',STORE='uploads',TAG='ssp-upload-queue';
function openDb(){return new Promise((resolve,reject)=>{const r=indexedDB.open(DB,1);r.onupgradeneeded=()=>{if(!r.result.objectStoreNames.contains(STORE))r.result.createObjectStore(STORE,{keyPath:'id'})};r.onsuccess=()=>resolve(r.result);r.onerror=()=>reject(r.error)})}
function request(mode,fn){return openDb().then(db=>new Promise((resolve,reject)=>{const tx=db.transaction(STORE,mode),req=fn(tx.objectStore(STORE));tx.oncomplete=()=>resolve(req&&req.result);tx.onerror=()=>reject(tx.error);tx.onabort=()=>reject(tx.error)}))}
const getAll=()=>request('readonly',s=>s.getAll());
const get=id=>request('readonly',s=>s.get(id));
const put=v=>request('readwrite',s=>s.put(v));
const del=id=>request('readwrite',s=>s.delete(id));
const sleep=ms=>new Promise(resolve=>setTimeout(resolve,ms));
async function notify(data){const payload={type:'ssp-upload-update',...data};try{const channel=new BroadcastChannel('ssp-upload-events');channel.postMessage(payload);channel.close()}catch(e){}const clients=await self.clients.matchAll({type:'window',includeUncontrolled:true});clients.forEach(client=>client.postMessage(payload))}
async function processOne(record){
 if(!record||!record.id)return;
 const deadline=Date.now()+22000;
 while(record.leaseUntil>Date.now()&&Date.now()<deadline){await sleep(Math.min(1500,record.leaseUntil-Date.now()));record=await get(record.id);if(!record)return}
 if(record.leaseUntil>Date.now()){await self.registration.sync.register(TAG);return}
 if(record.state==='auth')return;
 const destination=new URL(record.url,self.location.origin);
 if(destination.origin!==self.location.origin||!/^\/admin\/(media|builder\/media)$/.test(destination.pathname)) {record.state='failed';await put(record);await notify({id:record.id,state:'failed',message:'Upload destination is not allowed.'});return}
 record.state='background';record.leaseUntil=0;await put(record);await notify({id:record.id,state:'queued',message:'Uploading in background…'});
 const form=new FormData();form.append('_csrf',record.csrf||'');form.append('file',record.blob,record.name);form.append('visibility',record.visibility||'public');if(record.category)form.append('category',record.category);
 try{
  const response=await fetch(record.url,{method:'POST',credentials:'include',headers:{Accept:'application/json','X-Requested-With':'XMLHttpRequest'},body:form});
  let body={};try{body=await response.json()}catch(e){}
  if(response.ok&&body.ok!==false){await del(record.id);await notify({id:record.id,state:'complete',item:body.item||body});return}
  const message=body.message||'Upload failed (HTTP '+response.status+').';
  if(response.status===401||response.status===403||response.status===419){record.state='auth';record.lastError=message;await put(record);await notify({id:record.id,state:'auth',message});return}
  if(response.status>=400&&response.status<500){record.state='failed';record.lastError=message;await put(record);await notify({id:record.id,state:'failed',message});return}
  throw new Error(message)
 }catch(error){
  record.state='queued';record.attempts=(record.attempts||0)+1;record.lastError=String(error.message||error);record.retryAt=Date.now()+Math.min(3600000,Math.pow(2,record.attempts)*15000);await put(record);await notify({id:record.id,state:'queued',message:'Upload paused · will retry when a connection is available'});throw error
 }
}
self.addEventListener('install',event=>event.waitUntil(self.skipWaiting()));
self.addEventListener('activate',event=>event.waitUntil(self.clients.claim()));
self.addEventListener('sync',event=>{if(event.tag===TAG)event.waitUntil((async()=>{const records=await getAll();for(const record of records){if(record.state==='auth'||record.state==='failed')continue;if((record.retryAt||0)>Date.now()){await self.registration.sync.register(TAG);continue}await processOne(record)}})())});
