(function(){
'use strict';
var panel=document.querySelector('[data-lesson-ai]');if(!panel)return;
var openers=document.querySelectorAll('[data-lesson-ai-open]'),closeButton=panel.querySelector('[data-lesson-ai-close]'),form=panel.querySelector('[data-lesson-ai-form]'),log=panel.querySelector('[data-lesson-ai-log]'),input=panel.querySelector('[data-lesson-ai-input]'),send=panel.querySelector('[data-lesson-ai-send]'),newChat=panel.querySelector('[data-lesson-ai-new]'),status=panel.querySelector('[data-lesson-ai-status]');
var courseId=+form.getAttribute('data-course-id')||0,lessonId=+form.getAttribute('data-lesson-id')||0,csrf=form.getAttribute('data-csrf')||'',storageKey='ssp.lessonTutor.'+courseId+'.'+lessonId,conversation='',busy=false,activeController=null;
try{conversation=sessionStorage.getItem(storageKey)||'';}catch(e){}
function scrollBottom(){log.scrollTop=log.scrollHeight;}
function open(){panel.hidden=false;panel.classList.add('is-open');input.focus();scrollBottom();}
function close(){panel.classList.remove('is-open');panel.hidden=true;}
openers.forEach(function(b){b.addEventListener('click',open);});closeButton.addEventListener('click',close);
document.addEventListener('keydown',function(e){if(e.key==='Escape'&&!panel.hidden)close();});
function escapeHtml(v){return String(v).replace(/[&<>"']/g,function(c){return({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'})[c];});}
function inlineMarkdown(v){return escapeHtml(v).replace(/\*\*([^*]+)\*\*/g,'<strong>$1</strong>').replace(/__([^_]+)__/g,'<strong>$1</strong>').replace(/\*([^*\n]+)\*/g,'<em>$1</em>').replace(/_([^_\n]+)_/g,'<em>$1</em>');}
function renderMarkdown(value){var lines=String(value||'').replace(/\r\n?/g,'\n').split('\n'),html=[],paragraph=[],list=null;
function flush(){if(paragraph.length){html.push('<p>'+paragraph.map(inlineMarkdown).join('<br>')+'</p>');paragraph=[];}}
function closeList(){if(list){html.push('</'+list+'>');list=null;}}
lines.forEach(function(line){var t=line.trim(),h=t.match(/^(#{1,3})\s+(.+)$/),b=t.match(/^[-*+]\s+(.+)$/),n=t.match(/^\d+[.)]\s+(.+)$/);
if(!t){flush();closeList();}
else if(h){flush();closeList();var level=Math.min(4,h[1].length+1);html.push('<h'+level+'>'+inlineMarkdown(h[2])+'</h'+level+'>');}
else if(/^---+$/.test(t)){flush();closeList();html.push('<hr>');}
else if(b||n){flush();var next=b?'ul':'ol';if(list!==next){closeList();list=next;html.push('<'+list+'>');}html.push('<li>'+inlineMarkdown((b||n)[1])+'</li>');}
else{closeList();paragraph.push(t);}});
flush();closeList();return html.join('');}
function addMessage(value,who,formatted){var item=document.createElement('article');item.className='ssp-lesson-ai-message is-'+who;var meta=document.createElement('div');meta.className='ssp-lesson-ai-message-meta';var label=document.createElement('span');label.className='ssp-lesson-ai-speaker';label.textContent=who==='user'?'YOU':'SMARTSTUDYPRO AI';meta.appendChild(label);var body=document.createElement('div');body.className='ssp-lesson-ai-body';if(formatted)body.innerHTML=renderMarkdown(value);else body.textContent=value;item.appendChild(meta);item.appendChild(body);log.appendChild(item);scrollBottom();return{item:item,body:body};}
function setBusy(v){busy=v;send.disabled=v;send.textContent=v?'Thinking…':'Send';input.disabled=v;if(status)status.textContent=v?'Thinking through your question…':'AI can make mistakes. Check important details against your lesson.';}
function showWelcome(){log.innerHTML='';var w=document.createElement('div');w.className='ssp-lesson-ai-welcome';w.innerHTML='<div class="ssp-lesson-ai-welcome-icon" aria-hidden="true">✦</div><p class="ssp-lesson-ai-kicker">YOUR PERSONAL LESSON TUTOR</p><h3>Let’s make this click.</h3><p>Ask about anything in this lesson. I can explain it simply, walk through an example, or help you practise.</p>';log.appendChild(w);panel.querySelectorAll('[data-lesson-ai-prompt]').forEach(function(b){b.hidden=false;});}
function startNewChat(){if(activeController)activeController.abort();conversation='';try{sessionStorage.removeItem(storageKey);}catch(e){}setBusy(false);showWelcome();input.value='';input.focus();}
if(newChat)newChat.addEventListener('click',startNewChat);
panel.querySelectorAll('[data-lesson-ai-prompt]').forEach(function(b){b.addEventListener('click',function(){input.value=b.getAttribute('data-lesson-ai-prompt')||b.textContent.trim();input.focus();input.dispatchEvent(new Event('input',{bubbles:true}));});});
log.addEventListener('click',function(e){var b=e.target.closest('[data-copy-message]');if(!b)return;var body=b.closest('.ssp-lesson-ai-message').querySelector('.ssp-lesson-ai-body');if(navigator.clipboard&&navigator.clipboard.writeText)navigator.clipboard.writeText(body.innerText).then(function(){b.textContent='Copied';}).catch(function(){b.textContent='Copy unavailable';});});
var header=panel.querySelector('.ssp-lesson-ai-panel-head'),drag=null,offsetX=0,offsetY=0;
function clampPosition(left,top,width,height){
var margin=8,maxLeft=Math.max(margin,window.innerWidth-width-margin),maxTop=Math.max(margin,window.innerHeight-height-margin);
return{left:Math.min(maxLeft,Math.max(margin,left)),top:Math.min(maxTop,Math.max(margin,top))};
}
function applyDragOffset(x,y){offsetX=x;offsetY=y;panel.style.transform='translate3d('+x+'px,'+y+'px,0)';}
if(header&&window.PointerEvent){
header.classList.add('is-draggable');
header.setAttribute('title','Drag this header to move the tutor');
header.addEventListener('pointerdown',function(event){
if(event.button!==0||event.target.closest('button,a,input,textarea,select'))return;
var rect=panel.getBoundingClientRect();
drag={pointerId:event.pointerId,startX:event.clientX,startY:event.clientY,rect:rect,startOffsetX:offsetX,startOffsetY:offsetY,moved:false};
try{header.setPointerCapture(event.pointerId);}catch(error){}
event.preventDefault();
});
header.addEventListener('pointermove',function(event){
if(!drag||drag.pointerId!==event.pointerId)return;
var dx=event.clientX-drag.startX,dy=event.clientY-drag.startY;
if(!drag.moved&&Math.hypot(dx,dy)<3)return;
drag.moved=true;panel.classList.add('is-dragging');
var position=clampPosition(drag.rect.left+dx,drag.rect.top+dy,drag.rect.width,drag.rect.height);
applyDragOffset(drag.startOffsetX+position.left-drag.rect.left,drag.startOffsetY+position.top-drag.rect.top);
});
function finishDrag(event){if(!drag||drag.pointerId!==event.pointerId)return;drag=null;panel.classList.remove('is-dragging');}
header.addEventListener('pointerup',finishDrag);
header.addEventListener('pointercancel',finishDrag);
header.addEventListener('lostpointercapture',function(){drag=null;panel.classList.remove('is-dragging');});
window.addEventListener('resize',function(){
if(panel.hidden)return;
var rect=panel.getBoundingClientRect(),position=clampPosition(rect.left,rect.top,rect.width,rect.height);
applyDragOffset(offsetX+position.left-rect.left,offsetY+position.top-rect.top);
});
}
function sendQuestion(question){if(!question||busy)return;addMessage(question,'user',false);input.value='';input.style.height='auto';setBusy(true);var pending=addMessage('','assistant',false);pending.item.classList.add('is-thinking');var dots=document.createElement('span');dots.className='ssp-lesson-ai-thinking';dots.innerHTML='<i></i><i></i><i></i>';pending.body.appendChild(dots);
activeController=window.AbortController?new AbortController():null;var options={method:'POST',headers:{'Content-Type':'application/json','X-CSRF-Token':csrf,'Accept':'application/json'},body:JSON.stringify({message:question,conversation:conversation||null,course_id:courseId,lesson_id:lessonId})};if(activeController)options.signal=activeController.signal;var timeout=setTimeout(function(){if(activeController)activeController.abort();},70000);
fetch('/dashboard/ai/message',options).then(function(r){return r.json().catch(function(){return null;}).then(function(d){if(!r.ok||!d||!d.success)throw new Error(d&&d.error&&d.error.message?d.error.message:'The tutor could not respond. Please try again.');return d;});}).then(function(d){conversation=d.conversation||conversation;try{if(conversation)sessionStorage.setItem(storageKey,conversation);}catch(e){}pending.item.classList.remove('is-thinking');pending.body.innerHTML=renderMarkdown(d.reply||'I could not form a response. Please try asking another way.');if(d.sources&&d.sources.length){var src=document.createElement('p');src.className='ssp-lesson-ai-sources';src.textContent='Related course material: '+d.sources.map(function(x){return x.title;}).join(' · ');pending.body.appendChild(src);}var actions=document.createElement('div');actions.className='ssp-lesson-ai-actions';var copy=document.createElement('button');copy.type='button';copy.className='ssp-lesson-ai-copy';copy.setAttribute('data-copy-message','');copy.textContent='Copy answer';actions.appendChild(copy);pending.item.appendChild(actions);
}).catch(function(err){pending.item.classList.remove('is-thinking');pending.body.textContent=err&&err.name==='AbortError'?'That request was cancelled or took too long. Your question is ready to resend.':(err&&err.message?err.message:'Connection issue. Please try again.');var retry=document.createElement('button');retry.type='button';retry.className='ssp-lesson-ai-copy';retry.textContent='Try again';retry.addEventListener('click',function(){pending.item.remove();sendQuestion(question);});pending.item.appendChild(retry);input.value=question;
}).finally(function(){clearTimeout(timeout);activeController=null;setBusy(false);input.focus();scrollBottom();});}
form.addEventListener('submit',function(e){e.preventDefault();sendQuestion(input.value.trim());});
input.addEventListener('input',function(){input.style.height='auto';input.style.height=Math.min(input.scrollHeight,132)+'px';});
input.addEventListener('keydown',function(e){if(e.key==='Enter'&&!e.shiftKey){e.preventDefault();form.requestSubmit();}});
if(!conversation)showWelcome();else{var r=document.createElement('p');r.className='ssp-lesson-ai-resume';r.textContent='Your previous lesson conversation is ready. Ask a follow-up to continue where you left off.';log.innerHTML='';log.appendChild(r);}
})();