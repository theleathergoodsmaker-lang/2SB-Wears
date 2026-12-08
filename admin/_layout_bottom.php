    </main>
  </div>
</div>

<div id="mediaPickerModal" style="display:none;position:fixed;inset:0;background:rgba(17,19,17,.55);z-index:9999;padding:24px;">
  <div style="background:#fff;max-width:1100px;margin:0 auto;border-radius:14px;max-height:calc(100vh - 48px);display:flex;flex-direction:column;overflow:hidden;box-shadow:0 20px 60px rgba(0,0,0,.25);">
    <div style="padding:16px 20px;border-bottom:1px solid #e3e7de;display:flex;align-items:center;justify-content:space-between;gap:12px;">
      <div><strong style="font-size:18px;">Select from Media Library</strong><div style="color:#6b7266;font-size:12px;margin-top:4px;">Click an image to select it.</div></div>
      <button type="button" class="btn btn-outline" id="mediaPickerClose">Close</button>
    </div>
    <div id="mediaPickerBody" style="padding:18px;overflow:auto;display:grid;grid-template-columns:repeat(auto-fill,minmax(160px,1fr));gap:14px;"></div>
  </div>
</div>
<script>
(function(){
  var modal=document.getElementById('mediaPickerModal');
  var body=document.getElementById('mediaPickerBody');
  var close=document.getElementById('mediaPickerClose');
  var current=null;
  function openPicker(btn){
    current={
      target:btn.getAttribute('data-target'),
      preview:btn.getAttribute('data-preview'),
      mode:btn.getAttribute('data-mode')||'single',
      gallery:btn.getAttribute('data-gallery')
    };
    modal.style.display='block';
    body.innerHTML='<div class="muted">Loading media...</div>';
    fetch('<?= e(ADMIN_URL) ?>/media-picker/',{credentials:'same-origin'})
      .then(r=>r.json())
      .then(function(data){
        var items=(data&&data.items)||[];
        if(!items.length){ body.innerHTML='<div class="muted">No media found. Upload from Media page first.</div>'; return; }
        body.innerHTML='';
        items.forEach(function(it){
          var el=document.createElement('button');
          el.type='button';
          el.style.cssText='border:1px solid #dfe5d8;background:#fff;border-radius:10px;padding:8px;cursor:pointer;text-align:left;';
          el.innerHTML='<img src="'+it.url+'" alt="" style="width:100%;height:120px;object-fit:cover;border-radius:6px;display:block;background:#f3f5f1;margin-bottom:8px;"><div style="font-size:11px;font-weight:700;line-height:1.3;word-break:break-word;">'+(it.name||'Image')+'</div><div style="font-size:10px;color:#6b7266;word-break:break-word;margin-top:4px;">'+it.path+'</div>';
          el.addEventListener('click', function(){ selectItem(it); });
          body.appendChild(el);
        });
      }).catch(function(){ body.innerHTML='<div class="muted">Could not load media.</div>'; });
  }
  function closePicker(){ modal.style.display='none'; current=null; }
  function selectItem(it){
    if(!current) return;
    if(current.mode==='multi' && current.gallery){
      var wrap=document.getElementById(current.gallery);
      if(wrap){
        var row=document.createElement('div');
        row.style.cssText='display:flex;align-items:center;gap:10px;margin-top:8px;padding:8px;border:1px solid #e3e7de;border-radius:8px;background:#fafbf8;';
        row.innerHTML='<img src="'+it.url+'" style="width:56px;height:56px;object-fit:cover;border-radius:6px;border:1px solid #ddd;"><div style="flex:1;font-size:12px;word-break:break-word;">'+it.path+'<input type="hidden" name="media_gallery_paths[]" value="'+it.path+'"></div><button type="button" class="btn btn-outline btn-sm" onclick="this.parentNode.remove()">Remove</button>';
        wrap.appendChild(row);
      }
    } else {
      var inp=document.getElementById(current.target);
      if(inp) inp.value=it.path;
      var prev=document.getElementById(current.preview);
      if(prev){ prev.src=it.url; prev.style.display='block'; }
      var label=document.getElementById(current.target + '_label');
      if(label) label.textContent=it.path;
    }
    closePicker();
  }
  document.addEventListener('click', function(e){
    var btn=e.target.closest('.btn-media-pick');
    if(btn){ e.preventDefault(); openPicker(btn); }
    if(e.target===modal) closePicker();
  });
  if(close) close.addEventListener('click', closePicker);
})();
</script>
</body>
</html>
