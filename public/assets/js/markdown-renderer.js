(function (global) {
'use strict';
function esc(v){return String(v==null?'':v).replace(/[&<>"']/g,function(c){return {'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c];});}
function inline(v){
 var tokens=[],s=esc(v);
 function hold(x){var k='@@TOKEN'+tokens.length+'@@';tokens.push(x);return k;}
 s=s.replace(/\x60([^\x60]+)\x60/g,function(_,x){return hold('<code>'+x+'</code>');});
 s=s.replace(/\[([^\]]+)\]\((https?:\/\/[^\s)]+|\/(?!\/)[^\s)]*)\)/g,function(_,label,url){return hold('<a href="'+url+'"'+(/^https?:/i.test(url)?' target="_blank" rel="noopener noreferrer"':'')+'>'+label+'</a>');});
 s=s.replace(/\*\*([^*]+)\*\*|__([^_]+)__/g,'<strong>$1$2</strong>');
 s=s.replace(/~~(.+?)~~/g,'<del>$1</del>');
 s=s.replace(/\*([^*\n]+)\*|_([^_\n]+)_/g,'<em>$1$2</em>');
 return s.replace(/@@TOKEN(\d+)@@/g,function(_,i){return tokens[+i];});
}
function splitCells(line){return line.trim().replace(/^\|/,'').replace(/\|$/,'').split('|').map(function(x){return x.trim().replace(/\\\|/g,'|');});}
function divider(line){return /^\s*\|?\s*:?-{3,}:?\s*(\|\s*:?-{3,}:?\s*)+\|?\s*$/.test(line);}
function render(value){
 var lines=String(value==null?'':value).replace(/\r\n?/g,'\n').split('\n'),out=[],p=[],list='',quote=[],code=[],fenced=false,lang='';
 function para(){if(p.length){out.push('<p>'+p.map(inline).join('<br>')+'</p>');p=[];}}
 function closeList(){if(list){out.push('</'+list+'>');list='';}}
 function closeQuote(){if(quote.length){out.push('<blockquote>'+quote.map(function(x){return '<p>'+inline(x)+'</p>';}).join('')+'</blockquote>');quote=[];}}
 function closeCode(){if(fenced){out.push('<pre><code'+(lang?' class="language-'+esc(lang)+'"':'')+'>'+esc(code.join('\n'))+'</code></pre>');code=[];fenced=false;lang='';}}
 for(var i=0;i<lines.length;i++){
  var line=lines[i],t=line.trim();
  if(/^\s*\x60\x60\x60/.test(line)){para();closeList();closeQuote();if(fenced)closeCode();else{fenced=true;lang=t.slice(3).trim().split(/\s+/)[0]||'';}continue;}
  if(fenced){code.push(line);continue;}
  if(!t){para();closeList();closeQuote();continue;}
  if(i+1<lines.length&&t.indexOf('|')>=0&&divider(lines[i+1])){
   para();closeList();closeQuote();var heads=splitCells(line),align=splitCells(lines[i+1]).map(function(x){return x.charAt(0)===':'?(x.charAt(x.length-1)===':'?'center':'left'):(x.charAt(x.length-1)===':'?'right':'left');});
   var table='<div class="ssp-ai-table-wrap"><table class="ssp-ai-table"><thead><tr>';
   heads.forEach(function(x,j){table+='<th scope="col" style="text-align:'+align[j]+'">'+inline(x)+'</th>';});
   table+='</tr></thead><tbody>';i+=2;
   while(i<lines.length&&lines[i].trim()&&lines[i].indexOf('|')>=0){var row=splitCells(lines[i]);table+='<tr>';for(var j=0;j<heads.length;j++)table+='<td style="text-align:'+align[j]+'">'+inline(row[j]||'')+'</td>';table+='</tr>';i++;}
   i--;out.push(table+'</tbody></table></div>');continue;
  }
  var h=/^(#{1,6})\s+(.+)$/.exec(t);
  if(h){para();closeList();closeQuote();var n=Math.min(6,h[1].length+1);out.push('<h'+n+'>'+inline(h[2])+'</h'+n+'>');continue;}
  if(/^(-{3,}|\*\s*\*\s*\*|_{3,})$/.test(t)){para();closeList();closeQuote();out.push('<hr>');continue;}
  var q=/^>\s?(.*)$/.exec(t);
  if(q){para();closeList();quote.push(q[1]);continue;}else closeQuote();
  var u=/^[-*+]\s+(.+)$/.exec(t),o=/^\d+[.)]\s+(.+)$/.exec(t);
  if(u||o){para();var type=o?'ol':'ul';if(list!==type){closeList();list=type;out.push('<'+type+'>');}out.push('<li>'+inline((u||o)[1])+'</li>');continue;}
  closeList();p.push(t);
 }
 para();closeList();closeQuote();closeCode();return out.join('');
}
global.SSPMarkdown={render:render};
})(window);
