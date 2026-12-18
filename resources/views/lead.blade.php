<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1,viewport-fit=cover">
<meta name="csrf-token" content="{{ csrf_token() }}">
<meta name="theme-color" content="#ffffff">
<title>{{ $brand }}</title>
<style>
:root{--ink:#1d1d1f;--muted:#8e8e93;--line:#e5e5ea;--blue:#0095f6;--blue-dark:#0877c9}
*{box-sizing:border-box}
html,body{min-height:100%}
body{margin:0;font-family:-apple-system,BlinkMacSystemFont,"Segoe UI",Roboto,Arial,sans-serif;background:#f7f8fa;color:var(--ink)}
.page{min-height:100dvh;display:flex;flex-direction:column;align-items:center;padding:12px}
.brand{display:none}
.card{width:min(100%,430px);background:#fff;border:1px solid #eee;border-radius:22px;margin:auto 0;padding:18px 16px 16px;box-shadow:0 14px 38px rgba(0,0,0,.08)}
.top{display:flex;align-items:center;justify-content:space-between;margin-bottom:16px}
.title{min-width:0}
.title h1{font-size:21px;line-height:1.1;margin:0;letter-spacing:-.35px;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
.title p{display:none}
.icon-link{width:42px;height:42px;display:grid;place-items:center;flex:none;border:1px solid var(--line);border-radius:50%;color:var(--ink);text-decoration:none;font-size:20px;font-weight:500}
.icon-link svg{width:20px;height:20px;fill:none;stroke:currentColor;stroke-width:1.8}
.scan{border:1px solid #ececf0;border-radius:16px;background:#fafafa;margin-bottom:14px;padding:10px}
.camera{width:100%;min-height:56px;border:0;border-radius:12px;background:#fff;color:var(--ink);display:flex;align-items:center;justify-content:center;gap:9px;font:700 14px inherit;box-shadow:0 2px 10px rgba(0,0,0,.06);cursor:pointer}
.camera svg{width:21px;height:21px;fill:none;stroke:#111;stroke-width:1.8}
.camera:active{transform:scale(.985)}
.camera:disabled{opacity:.55}
#scanMsg{min-height:15px;margin:7px 2px 0;color:var(--muted);font-size:11px;text-align:center}
.form-grid{display:grid;gap:10px}
label{display:block;margin:0 0 6px;font-size:12px;font-weight:700}
label i{color:#ed4956;font-style:normal}label small{color:#a5a5aa;font-weight:500}
.field input,.field textarea{width:100%;border:1px solid var(--line);border-radius:11px;background:#fbfbfc;color:var(--ink);font:400 16px inherit;outline:none}
.field input{height:48px;padding:0 13px}
.field textarea{height:72px;resize:none;padding:12px 13px}
.field input::placeholder,.field textarea::placeholder{color:#b6b6ba}
.field input:focus,.field textarea:focus{border-color:#aeb0b5;background:#fff;box-shadow:0 0 0 3px rgba(0,0,0,.025)}
.bad{border-color:#ed4956!important}.err{min-height:13px;margin:4px 2px 0;color:#ed4956;font-size:11px}
.actions{margin-top:12px}
.submit{width:100%;height:50px;border:0;border-radius:12px;background:var(--blue);color:#fff;font:800 15px inherit;cursor:pointer}
.submit:active{background:var(--blue-dark)}
.submit:disabled{opacity:.65}
.required-note{display:block;margin-top:8px;text-align:center;color:#aaa;font-size:10px}
.result{display:none;margin-top:10px;border-radius:11px;padding:10px 12px;font-size:12px;line-height:1.45}
.ok{display:block;background:#edf9f0;color:#147d38;border:1px solid #d7efdc}
.accepted{display:block;background:#eef4ff;color:#3538cd;border:1px solid #dbe4ff}
.warn{display:block;background:#fff7ed;color:#a15c07;border:1px solid #fde4bd}
@media(min-width:700px){
  body{background:linear-gradient(135deg,#fafafa 0%,#f2f5f9 100%)}
  .page{justify-content:center;padding:32px 16px}
  .brand{display:block;width:min(430px,100%);margin:0 auto 14px;text-align:center;color:#777;font-size:12px;font-weight:700;letter-spacing:.12em;text-transform:uppercase}
  .card{margin:0;padding:20px 22px 18px;border-radius:20px;box-shadow:0 18px 50px rgba(0,0,0,.10)}
  .title h1{font-size:24px}.title p{display:block;margin:5px 0 0;color:var(--muted);font-size:12px}
  .form-grid{grid-template-columns:1fr 1fr;gap:10px 12px}.field.full{grid-column:1/-1}
  .field textarea{height:68px}
}
@media(max-width:380px){.page{padding:8px}.card{padding:14px 12px 12px;border-radius:18px}.top{margin-bottom:12px}.scan{margin-bottom:10px}.form-grid{gap:8px}.field input{height:46px}.actions{margin-top:8px}.submit{height:48px}}
@media(prefers-reduced-motion:no-preference){.card{animation:rise .35s ease-out}@keyframes rise{from{opacity:0;transform:translateY(8px)}to{opacity:1;transform:none}}}
</style>
</head>
<body>
<main class="page">
  <div class="brand">Visitor details</div>
  <section class="card" aria-label="{{ $brand }} lead form">
    <header class="top">
      <div class="title"><h1>{{ $brand }}</h1><p>Add visitor information</p></div>
      <a class="icon-link" href="/leads" aria-label="View leads">
        <svg viewBox="0 0 24 24"><path d="M4 20v-7M10 20V4M16 20v-10M22 20H2"/></svg>
      </a>
    </header>

    @if($canScan)
    <div class="scan">
      <button type="button" class="camera" id="scanBtn">
        <svg viewBox="0 0 24 24"><path d="M8.5 5l1.2-2h4.6l1.2 2H19a2 2 0 012 2v9a2 2 0 01-2 2H5a2 2 0 01-2-2V7a2 2 0 012-2h3.5z"/><circle cx="12" cy="12" r="4"/></svg>
        Scan with camera
      </button>
      <input type="file" id="file" accept="image/*" capture="environment" hidden>
      <div id="scanMsg">Point the camera at the business card</div>
    </div>
    @endif

    <form id="f" novalidate autocomplete="off">
      <div class="form-grid">
        <div class="field"><label for="name">Full name <i>*</i></label><input id="name" maxlength="100" placeholder="Enter name"><div class="err" id="e-name"></div></div>
        <div class="field"><label for="mobile">Mobile number <i>*</i></label><input id="mobile" type="tel" inputmode="tel" maxlength="20" placeholder="+91 98765 43210"><div class="err" id="e-mobile"></div></div>
        <div class="field"><label for="company">Company <small>(optional)</small></label><input id="company" maxlength="150" placeholder="Company name"></div>
        <div class="field full"><label for="comments">Notes <small>(optional)</small></label><textarea id="comments" maxlength="1000" placeholder="Add any useful details"></textarea></div>
      </div>
      <div class="actions"><button class="submit" id="go" type="submit">Submit lead</button><span class="required-note">All fields marked * are required</span></div>
    </form>
    <div class="result" id="result"></div>
  </section>
</main>
<script>
const $=s=>document.querySelector(s.startsWith('#')||s.startsWith('.')?s:'#'+s),csrf=document.querySelector('meta[name=csrf-token]').content;
const F={name:$('name'),mobile:$('mobile'),company:$('company'),comments:$('comments')};
if(!F.name){location.reload()}
const esc=s=>String(s).replace(/[&<>"']/g,c=>({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
function clearErrs(){['name','mobile'].forEach(k=>{F[k].classList.remove('bad');$('#e-'+k).textContent='';});}
function setErr(k,m){F[k].classList.add('bad');const e=$('#e-'+k);if(e)e.textContent=m;}
async function shrink(file,max=1600){try{const b=await createImageBitmap(file),r=Math.min(1,max/Math.max(b.width,b.height)),c=document.createElement('canvas');c.width=Math.round(b.width*r);c.height=Math.round(b.height*r);c.getContext('2d').drawImage(b,0,0,c.width,c.height);return await new Promise(res=>c.toBlob(x=>res(x||file),'image/jpeg',.85));}catch(e){return file}}
if($('#scanBtn')){
  $('#scanBtn').onclick=()=>$('#file').click();
  $('#file').onchange=async e=>{
    const file=e.target.files[0];if(!file)return;const msg=$('#scanMsg'),btn=$('#scanBtn');msg.textContent='Reading the card…';btn.disabled=true;
    try{const fd=new FormData();fd.append('card',await shrink(file),'card.jpg');const r=await fetch('/scan',{method:'POST',headers:{'X-CSRF-TOKEN':csrf,'Accept':'application/json'},body:fd});const j=await r.json().catch(()=>({}));
      if(!r.ok)throw new Error(j.message||'The card could not be scanned.');
      clearErrs();if(j.name)F.name.value=j.name;if(j.mobile)F.mobile.value=j.mobile;if(j.company)F.company.value=j.company;
      msg.textContent=(j.name||j.mobile||j.company)?'Details added — please review before submitting':'No details detected — enter them manually';
    }catch(err){msg.textContent=err.message}finally{btn.disabled=false;e.target.value='';}
  };
}
F.mobile.addEventListener('input',()=>{F.mobile.value=F.mobile.value.replace(/[^\d+\s-]/g,'')});
$('#f').addEventListener('submit',async e=>{
  e.preventDefault();clearErrs();$('#result').className='result';let bad=false;
  if(F.name.value.trim().length<2){setErr('name','Please enter a valid name');bad=true}
  if(F.mobile.value.replace(/\D/g,'').length<10){setErr('mobile','Please enter a valid 10-digit number');bad=true}
  if(bad)return;
  const btn=$('#go'),box=$('#result');btn.disabled=true;btn.textContent='Submitting…';
  try{const r=await fetch('/submit',{method:'POST',headers:{'Content-Type':'application/json','Accept':'application/json','X-CSRF-TOKEN':csrf},body:JSON.stringify({name:F.name.value,mobile:F.mobile.value,company:F.company.value,comments:F.comments.value})});const j=await r.json().catch(()=>({}));
    if(r.status===422){Object.entries(j.errors||{}).forEach(([k,v])=>setErr(k,v[0]));return}
    if(r.status===419){box.className='result warn';box.textContent='Session expired. Please reload the page.';return}
    if(!r.ok)throw new Error('A server error occurred.');
    const who=esc(F.name.value.trim());
    if(j.status==='accepted'){box.className='result accepted';box.innerHTML='<b>'+who+'</b>\'s details were saved. Mart2Meta accepted the WhatsApp request, but this does not confirm delivery.'+(j.provider_message?' Provider: '+esc(j.provider_message):' Check the Mart2Meta delivery report and verify the recipient number and approved template.')}
    else if(j.status==='test'){box.className='result warn';box.textContent='Lead saved in test mode; no WhatsApp message was sent.'}
    else if(j.status==='sent'){box.className='result ok';box.innerHTML='<b>'+who+'</b>\'s details were saved successfully.'}
    else{box.className='result warn';box.innerHTML='<b>'+who+'</b>\'s details were saved, but WhatsApp failed: '+esc(j.error||'Unknown error')}
    $('#f').reset();if($('#scanMsg'))$('#scanMsg').textContent='Ready for the next card';F.name.focus();
  }catch(err){box.className='result warn';box.textContent=err.message+' Please try again.'}finally{btn.disabled=false;btn.textContent='Submit lead'}
});
</script>
</body>
</html>
