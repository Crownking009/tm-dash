/* TM-Dash Global JavaScript */

// ============================================================
// TOAST NOTIFICATIONS
// ============================================================
function showToast(message, type='info', duration=3500) {
  let c = document.getElementById('toast-container');
  if (!c) { c = document.createElement('div'); c.id='toast-container'; document.body.appendChild(c); }
  const icons={success:'✓',error:'✗',info:'ℹ',warning:'⚠'};
  const t = document.createElement('div');
  t.className = `toast ${type}`;
  t.innerHTML = `<span>${icons[type]||'ℹ'}</span> ${message}`;
  c.appendChild(t);
  setTimeout(()=>{ t.style.opacity='0'; t.style.transform='translateX(100%)'; t.style.transition='all 0.3s'; setTimeout(()=>t.remove(),300); }, duration);
}

// ============================================================
// CART
// ============================================================
function addToCart(menuItemId, btn) {
  const orig = btn ? btn.innerHTML : '';
  if (btn) { btn.disabled=true; btn.innerHTML='<span style="display:inline-block;width:16px;height:16px;border:2px solid #fff;border-top-color:transparent;border-radius:50%;animation:spin 0.7s linear infinite"></span>'; }
  fetch(window.SITE_URL+'/public/ajax/cart.php',{method:'POST',headers:{'Content-Type':'application/x-www-form-urlencoded'},body:`action=add&item_id=${menuItemId}&csrf=${window.CSRF_TOKEN}`})
  .then(r=>r.json()).then(data=>{
    if(btn){btn.disabled=false;btn.innerHTML=orig;}
    if(data.error==='clear_cart'){showClearCartModal(menuItemId,data.vendor_name);}
    else if(data.success){updateCartBadge(data.count);showToast('Added to cart!','success');}
    else{showToast(data.error||'Could not add item','error');}
  }).catch(()=>{if(btn){btn.disabled=false;btn.innerHTML=orig;}showToast('Network error','error');});
}
function updateCartBadge(count) {
  document.querySelectorAll('.cart-badge').forEach(el=>{el.textContent=count;el.style.display=count>0?'flex':'none';});
}
function updateCartQty(itemId,qty) {
  fetch(window.SITE_URL+'/public/ajax/cart.php',{method:'POST',headers:{'Content-Type':'application/x-www-form-urlencoded'},body:`action=update&item_id=${itemId}&qty=${qty}&csrf=${window.CSRF_TOKEN}`})
  .then(r=>r.json()).then(data=>{if(data.success){updateCartBadge(data.count);refreshCartSidebar();}});
}
function removeFromCart(itemId) {
  fetch(window.SITE_URL+'/public/ajax/cart.php',{method:'POST',headers:{'Content-Type':'application/x-www-form-urlencoded'},body:`action=remove&item_id=${itemId}&csrf=${window.CSRF_TOKEN}`})
  .then(r=>r.json()).then(data=>{if(data.success){updateCartBadge(data.count);refreshCartSidebar();}});
}
function refreshCartSidebar() {
  fetch(window.SITE_URL+'/public/ajax/cart.php?action=get').then(r=>r.json()).then(data=>{
    const b=document.getElementById('cart-items-body');
    const f=document.getElementById('cart-footer');
    if(b) b.innerHTML=data.html||'<div class="empty-state"><div class="icon">🛒</div><p>Your cart is empty</p></div>';
    if(f) f.innerHTML=data.footer_html||'';
  });
}
function openCart(){document.getElementById('cart-sidebar')?.classList.add('open');document.getElementById('cart-overlay')?.classList.add('open');refreshCartSidebar();}
function closeCart(){document.getElementById('cart-sidebar')?.classList.remove('open');document.getElementById('cart-overlay')?.classList.remove('open');}
function showClearCartModal(newItemId,vendorName) {
  const m=document.getElementById('clear-cart-modal');
  if(m){const vn=m.querySelector('.vendor-name');if(vn)vn.textContent=vendorName;m.dataset.newItem=newItemId;m.classList.add('open');}
}
function confirmClearCart() {
  const m=document.getElementById('clear-cart-modal');
  const id=m?.dataset.newItem;
  m?.classList.remove('open');
  fetch(window.SITE_URL+'/public/ajax/cart.php',{method:'POST',headers:{'Content-Type':'application/x-www-form-urlencoded'},body:`action=clear&csrf=${window.CSRF_TOKEN}`}).then(()=>addToCart(id,null));
}

// ============================================================
// MODALS
// ============================================================
function openModal(id){document.getElementById(id)?.classList.add('open');}
function closeModal(id){document.getElementById(id)?.classList.remove('open');}
document.addEventListener('click',function(e){
  if(e.target.classList.contains('modal-backdrop'))closeModal(e.target.id);
  if(e.target.classList.contains('modal-close')){const m=e.target.closest('.modal-backdrop');if(m)closeModal(m.id);}
});

// ============================================================
// LOCATION
// ============================================================
function detectLocation(onSuccess,onFail) {
  if(!navigator.geolocation){if(onFail)onFail('GPS not supported');return;}
  navigator.geolocation.getCurrentPosition(pos=>{
    const{latitude:lat,longitude:lng}=pos.coords;
    fetch(`https://nominatim.openstreetmap.org/reverse?lat=${lat}&lon=${lng}&format=json`)
    .then(r=>r.json()).then(d=>{
      const a=d.address||{};
      const town=a.town||a.village||a.suburb||a.city_district||'';
      const lga=a.county||a.state_district||'';
      if(onSuccess)onSuccess({lat,lng,town,lga,display:`${town||'Ogun State'}`});
    }).catch(()=>{if(onSuccess)onSuccess({lat,lng,town:'',lga:'',display:'Ogun State'});});
  },()=>{if(onFail)onFail('Could not get location');});
}

// ============================================================
// ORDER STATUS POLLING
// ============================================================
function pollOrderStatus(orderId,currentStatus,onUpdate) {
  const iv=setInterval(()=>{
    fetch(window.SITE_URL+`/public/ajax/order_status.php?id=${orderId}`).then(r=>r.json()).then(data=>{
      if(data.status&&data.status!==currentStatus){currentStatus=data.status;if(onUpdate)onUpdate(data);}
      if(['delivered','cancelled'].includes(data.status))clearInterval(iv);
    });
  },8000);
  return iv;
}

// ============================================================
// NEW ORDER POLLING (vendor)
// ============================================================
function pollNewOrders(onNew) {
  let last=Date.now();
  setInterval(()=>{
    fetch(window.SITE_URL+`/vendor/ajax/new_orders.php?since=${last}`).then(r=>r.json()).then(data=>{
      if(data.orders&&data.orders.length>0){if(onNew)onNew(data.orders);last=data.timestamp||Date.now();document.getElementById('order-sound')?.play().catch(()=>{});}
    });
  },10000);
}

// ============================================================
// PAYSTACK
// ============================================================
function payWithPaystack(email,amount,reference,onSuccess) {
  const handler=PaystackPop.setup({key:window.PAYSTACK_PUBLIC_KEY,email,amount:Math.round(amount*100),ref:reference,currency:'NGN',callback:res=>{if(onSuccess)onSuccess(res.reference);},onClose:()=>showToast('Payment cancelled','info')});
  handler.openIframe();
}

// ============================================================
// HELPERS
// ============================================================
function showLoading(btn){btn.dataset.orig=btn.innerHTML;btn.disabled=true;btn.innerHTML='<span style="display:inline-block;width:16px;height:16px;border:2px solid currentColor;border-top-color:transparent;border-radius:50%;animation:spin 0.7s linear infinite;vertical-align:middle;margin-right:6px"></span>Please wait...';}
function hideLoading(btn){btn.disabled=false;btn.innerHTML=btn.dataset.orig||btn.innerHTML;}
function confirmDelete(url,msg){if(confirm(msg||'Delete this?'))window.location.href=url;}
function previewImage(input,imgId){if(input.files&&input.files[0]){const r=new FileReader();r.onload=e=>{const i=document.getElementById(imgId);if(i){i.src=e.target.result;i.style.display='block';}};r.readAsDataURL(input.files[0]);}}
function debounce(fn,delay=350){let t;return function(...a){clearTimeout(t);t=setTimeout(()=>fn.apply(this,a),delay);};}
function formatMoney(n){return '₦'+parseFloat(n).toFixed(2).replace(/\d(?=(\d{3})+\.)/g,'$&,');}

// ============================================================
// INIT
// ============================================================
document.addEventListener('DOMContentLoaded',function(){
  document.getElementById('cart-overlay')?.addEventListener('click',closeCart);
  document.querySelectorAll('[data-close]').forEach(b=>b.addEventListener('click',()=>closeModal(b.dataset.close)));
  document.querySelectorAll('[data-preview]').forEach(i=>i.addEventListener('change',()=>previewImage(i,i.dataset.preview)));
  setTimeout(()=>document.querySelectorAll('.flash').forEach(el=>{el.style.transition='opacity 0.5s';el.style.opacity='0';}),4000);
});
