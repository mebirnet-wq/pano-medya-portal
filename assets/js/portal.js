(function(){
'use strict';
if('serviceWorker' in navigator){window.addEventListener('load',function(){navigator.serviceWorker.register('/wp-content/plugins/pano-medya-portal/pwa/service-worker.js').catch(function(){});});}
var cfg=window.PMP_PORTAL;if(!cfg)return;
var current=new Date(cfg.month+'-01T12:00:00'),events=[],grid=document.getElementById('pmp-calendar-grid'),list=document.getElementById('pmp-event-list'),label=document.getElementById('pmp-month-label'),modal=document.getElementById('pmp-event-modal'),form=document.getElementById('pmp-event-form'),message=document.getElementById('pmp-calendar-message');
var names=['Ocak','Şubat','Mart','Nisan','Mayıs','Haziran','Temmuz','Ağustos','Eylül','Ekim','Kasım','Aralık'],days=['Pzt','Sal','Çar','Per','Cum','Cmt','Paz'];
function pad(n){return String(n).padStart(2,'0');}
function monthKey(){return current.getFullYear()+'-'+pad(current.getMonth()+1);}
function post(action,data){var fd=new FormData();fd.append('action',action);fd.append('nonce',cfg.nonce);Object.keys(data||{}).forEach(function(k){fd.append(k,data[k]);});return fetch(cfg.ajaxUrl,{method:'POST',credentials:'same-origin',body:fd}).then(function(r){return r.json();});}
function say(t,error){message.textContent=t||'';message.className='pmp-message'+(error?' is-error':'');}
function dayKey(d){return d.getFullYear()+'-'+pad(d.getMonth()+1)+'-'+pad(d.getDate());}
function dateText(s){var d=new Date(s.replace(' ','T'));return isNaN(d)?s:pad(d.getDate())+'.'+pad(d.getMonth()+1)+'.'+d.getFullYear()+' '+pad(d.getHours())+':'+pad(d.getMinutes());}
function typeName(t){return ({wedding:'Düğün',outdoor:'Dış çekim',salon:'Salon çekimi',clip:'Klip',delivery:'Teslimat',meeting:'Görüşme',payment:'Ödeme',other:'Diğer'})[t]||'Etkinlik';}
function render(){
 label.textContent=names[current.getMonth()]+' '+current.getFullYear();
 grid.textContent='';
 days.forEach(function(d){var h=document.createElement('div');h.className='pmp-weekday';h.textContent=d;grid.appendChild(h);});
 var first=new Date(current.getFullYear(),current.getMonth(),1),offset=(first.getDay()+6)%7,start=new Date(first);start.setDate(first.getDate()-offset);
 for(var i=0;i<42;i++){var d=new Date(start);d.setDate(start.getDate()+i);var cell=document.createElement('button');cell.type='button';cell.className='pmp-day'+(d.getMonth()!==current.getMonth()?' is-outside':'')+(dayKey(d)===dayKey(new Date())?' is-today':'');var num=document.createElement('span');num.textContent=d.getDate();cell.appendChild(num);var count=events.filter(function(e){return e.starts_at.slice(0,10)===dayKey(d);}).length;if(count){var dot=document.createElement('i');dot.textContent=count+' etkinlik';cell.appendChild(dot);}cell.addEventListener('click',(function(date){return function(){openModal(date);};})(d));grid.appendChild(cell);}
 renderList();
}
function renderList(){list.textContent='';var sorted=events.slice().sort(function(a,b){return a.starts_at.localeCompare(b.starts_at);});if(!sorted.length){var empty=document.createElement('p');empty.className='pmp-muted';empty.textContent='Bu ay için kayıtlı etkinlik yok.';list.appendChild(empty);return;}sorted.forEach(function(e){var row=document.createElement('div');row.className='pmp-event-row';var info=document.createElement('div'),title=document.createElement('strong'),meta=document.createElement('small'),tag=document.createElement('span'),del=document.createElement('button');title.textContent=e.title;meta.textContent=dateText(e.starts_at)+(e.venue?' · '+e.venue:'');tag.className='pmp-event-tag';tag.textContent=typeName(e.event_type);del.type='button';del.className='pmp-delete-event';del.textContent='Sil';del.addEventListener('click',function(){if(!window.confirm('Bu etkinlik silinsin mi?'))return;post('pmp_event_delete',{id:e.id}).then(function(r){if(!r.success)throw new Error(r.data&&r.data.message||'Silinemedi');say(r.data.message);load();}).catch(function(err){say(err.message,true);});});info.appendChild(title);info.appendChild(meta);row.appendChild(info);row.appendChild(tag);row.appendChild(del);list.appendChild(row);});}
function load(){label.textContent='Yükleniyor…';post('pmp_events_list',{month:monthKey()}).then(function(r){if(!r.success)throw new Error(r.data&&r.data.message||'Takvim alınamadı');events=r.data.events||[];render();var upcoming=events.filter(function(e){return e.starts_at.slice(0,10)>=dayKey(new Date());}).length;var c=document.getElementById('pmp-upcoming-count');if(c)c.textContent=upcoming;}).catch(function(err){label.textContent='Takvim açılamadı';say(err.message,true);});}
function openModal(date){form.reset();var d=date||new Date();d=new Date(d.getFullYear(),d.getMonth(),d.getDate(),10,0);form.elements.starts_at.value=d.getFullYear()+'-'+pad(d.getMonth()+1)+'-'+pad(d.getDate())+'T10:00';modal.classList.add('is-open');modal.setAttribute('aria-hidden','false');form.elements.title.focus();}
function closeModal(){modal.classList.remove('is-open');modal.setAttribute('aria-hidden','true');}
document.getElementById('pmp-prev-month').addEventListener('click',function(){current.setMonth(current.getMonth()-1);load();});
document.getElementById('pmp-next-month').addEventListener('click',function(){current.setMonth(current.getMonth()+1);load();});
document.getElementById('pmp-today').addEventListener('click',function(){current=new Date();current.setDate(1);load();});
document.getElementById('pmp-add-event').addEventListener('click',function(){openModal(new Date(current.getFullYear(),current.getMonth(),1));});
document.getElementById('pmp-close-modal').addEventListener('click',closeModal);
modal.addEventListener('click',function(e){if(e.target===modal)closeModal();});
document.addEventListener('keydown',function(e){if(e.key==='Escape')closeModal();});
form.addEventListener('submit',function(e){e.preventDefault();var btn=form.querySelector('[type=submit]');btn.disabled=true;var data={};new FormData(form).forEach(function(v,k){data[k]=v;});post('pmp_event_save',data).then(function(r){if(!r.success)throw new Error(r.data&&r.data.message||'Kayıt yapılamadı');closeModal();say(r.data.message);load();}).catch(function(err){say(err.message,true);}).finally(function(){btn.disabled=false;});});
load();
}());