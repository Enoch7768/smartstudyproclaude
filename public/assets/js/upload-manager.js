(function(){
'use strict';
if(window.SSPUploadFile)return;
var active=0,queue=[],panel=null,list=null;
function mount(){
 if(panel)return;
 panel=document.createElement('section');panel.className='ssp-upload-center';panel.setAttribute('aria-label','Upload manager');
 panel.innerHTML='<button type="button" class="ssp-upload-toggle" aria-expanded="false"><span class="ssp-upload-dot"></span><span>Uploads</span><strong data-upload-count>0</strong></button><div class="ssp-upload-panel" hidden><header><strong>Upload manager</strong><button type="button" data-upload-close aria-label="Close upload manager">×</button></header><div data-upload-list aria-live="polite"><p class="ssp-upload-empty">Your uploads will appear here.</p></div></div>';
 document.body.appendChild(panel);list=panel.querySelector('[data-upload-list]');
 panel.querySelector('.ssp-upload-toggle').addEventListener('click',function(){var p=panel.querySelector('.ssp-upload-panel'),open=p.hidden;p.hidden=!open;this.setAttribute('aria-expanded',String(open));});
 panel.querySelector('[data-upload-close]').addEventListener('click',function(){panel.querySelector('.ssp-upload-panel').hidden=true;panel.querySelector('.ssp-upload-toggle').setAttribute('aria-expanded','false')});
}
function row(file){
 mount();var p=panel.querySelector('.ssp-upload-panel');p.hidden=false;panel.querySelector('.ssp-upload-toggle').setAttribute('aria-expanded','true');var el=document.createElement('article');el.className='ssp-upload-item';
 var name=document.createElement('strong');name.textContent=file.name;
 var meta=document.createElement('span');meta.className='ssp-upload-meta';meta.textContent='Preparing upload · '+format(file.size);
 var track=document.createElement('div');track.className='ssp-upload-track';var bar=document.createElement('i');track.appendChild(bar);
 var pct=document.createElement('span');pct.className='ssp-upload-percent';pct.textContent='0%';
 el.append(name,meta,track,pct);var empty=list.querySelector('.ssp-upload-empty');if(empty)empty.remove();list.prepend(el);
 return {el:el,meta:meta,bar:bar,pct:pct};
}
function format(n){if(n<1024)return n.toFixed(0)+' B';if(n<1048576)return (n/1024).toFixed(1)+' KB';return (n/1048576).toFixed(1)+' MB'}
function speed(n){return format(n)+'/s'}
function csrf(form){var f=form&&form.querySelector('input[name="_csrf"]');return f?f.value:(document.querySelector('input[name="_csrf"]')||{}).value||''}
function upload(file,opts){
 opts=opts||{};var ui=opts.ui||row(file),data=new FormData();data.append('_csrf',opts.csrf||csrf(opts.form));data.append('file',file,file.name);data.append('visibility',opts.visibility||'public');if(opts.category)data.append('category',opts.category);
 return new Promise(function(resolve,reject){
  var xhr=new XMLHttpRequest();xhr.open('POST',opts.url||'/admin/media',true);xhr.withCredentials=true;xhr.setRequestHeader('Accept','application/json');xhr.setRequestHeader('X-Requested-With','XMLHttpRequest');
  var started=Date.now(),lastAt=started,lastLoaded=0; xhr.upload.addEventListener('progress',function(e){if(!e.lengthComputable)return;var now=Date.now(),elapsed=Math.max(1,now-lastAt),rate=Math.max(0,(e.loaded-lastLoaded)*1000/elapsed),p=Math.min(99,Math.round(e.loaded/e.total*100));ui.bar.style.width=p+'%';ui.pct.textContent=p+'%';ui.meta.textContent=format(e.loaded)+' of '+format(e.total)+' · '+speed(rate);lastAt=now;lastLoaded=e.loaded;if(opts.onProgress)opts.onProgress(p,e.loaded,e.total,rate)});
  active++;xhr.onload=function(){active--;var body={};try{body=JSON.parse(xhr.responseText)}catch(e){}if(xhr.status>=200&&xhr.status<300&&body.ok!==false){ui.bar.style.width='100%';ui.pct.textContent='100%';ui.meta.textContent='Uploaded successfully';ui.el.classList.add('is-complete');resolve(body.item||body)}else{var message=body.message||'Upload failed (HTTP '+xhr.status+').';ui.meta.textContent=message;ui.el.classList.add('is-error');reject(new Error(message))}};
  xhr.onerror=function(){active--;ui.meta.textContent='Network error. Please retry.';ui.el.classList.add('is-error');reject(new Error('Network error. Please retry.'))};
  xhr.onabort=function(){active--;ui.meta.textContent='Upload cancelled.';ui.el.classList.add('is-error');reject(new Error('Upload cancelled.'))};
  xhr.send(data);if(opts.onStart)opts.onStart(xhr);
 });
}
window.SSPUploadFile=function(file,opts){return upload(file,opts)};
document.addEventListener('submit',function(e){
 var form=e.target.closest('[data-media-upload-form]');if(!form)return;
 e.preventDefault();if(form.dataset.uploading==='1')return;
 var input=form.querySelector('[data-media-upload-input]'),files=Array.from(input&&input.files||[]);if(!files.length)return;
 if(files.length>20){if(input)input.setCustomValidity('Upload up to 20 files at a time.');input.reportValidity();return}
 form.dataset.uploading='1';var button=form.querySelector('button[type="submit"]');if(button){button.disabled=true;button.textContent='Uploading…'}
 var visibility=(form.querySelector('[name="visibility"]')||{}).value||'public',token=csrf(form),done=0,failed=0;
 var run=async function(){for(var i=0;i<files.length;i++){try{await upload(files[i],{form:form,csrf:token,visibility:visibility})}catch(err){failed++}done++;if(input){var status=form.querySelector('[data-media-upload-selection]');if(status)status.textContent=done+' of '+files.length+' files processed'}}};
 run().then(function(){form.dataset.uploading='0';if(button){button.disabled=false;button.textContent='Upload selected files'}if(input)input.value='';var status=form.querySelector('[data-media-upload-selection]');if(status)status.textContent=failed?done+' processed · '+failed+' failed':'All '+done+' files uploaded';if(!failed)window.setTimeout(function(){window.location.reload()},900)});
});
document.addEventListener('change',function(e){var input=e.target.closest('[data-media-upload-input]');if(!input)return;var status=input.closest('form').querySelector('[data-media-upload-selection]');if(status)status.textContent=input.files.length+' file(s) selected · '+format(Array.from(input.files).reduce(function(n,f){return n+f.size},0))});
window.addEventListener('beforeunload',function(e){if(active>0||document.querySelector('[data-media-upload-form][data-uploading="1"]')){e.preventDefault();e.returnValue='Uploads are still in progress.'}});
})();