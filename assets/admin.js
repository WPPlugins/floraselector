function tbpaAdminText(value){
 const map=(window.FSIR_ADMIN&&FSIR_ADMIN.i18n)||{};
 const text=String(value),key=text.trim();
 return Object.prototype.hasOwnProperty.call(map,key)?text.replace(key,map[key]):text;
}
function tbpaAdminEscape(value){return jQuery('<div>').text(value).html();}
/* FloraSelector admin behavior */
jQuery(function($){
      var normalizePlantSearch = function(value) {
        value = String(value || '').toLowerCase();
        if (value.normalize) value = value.normalize('NFD').replace(/[\u0300-\u036f]/g, '');
        return $.trim(value);
      };

      $('#tbpa-image-search-input').on('input', function(){
        var query = normalizePlantSearch($(this).val());
        var visible = 0;
        $('.tbpa-image-card').each(function(){
          var haystack = normalizePlantSearch($(this).attr('data-plant-search'));
          var match = !query || haystack.indexOf(query) !== -1;
          $(this).toggle(match);
          if (match) visible++;
        });
        $('#tbpa-image-no-results').toggle(visible === 0);
      });

      $(document).on('click', '.tbpa-media-library-button', function(e){
        e.preventDefault();
        var button = $(this);
        var form = button.closest('form');

        if (typeof wp === 'undefined' || typeof wp.media === 'undefined') {
          window.alert(tbpaAdminText("De WordPress mediabibliotheek kon niet worden geladen. Laad de pagina opnieuw."));
          return;
        }

        var frame = wp.media({
          title: tbpaAdminText("Kies een afbeelding voor FloraSelector"),
          button: { text: tbpaAdminText("Gebruik deze afbeelding") },
          library: { type: 'image' },
          multiple: false
        });

        frame.on('select', function(){
          var attachment = frame.state().get('selection').first().toJSON();
          var url = attachment.url || '';

          form.find('.tbpa-media-attachment-id').val(attachment.id || '');
          form.find('input[type=file]').val('');

          var safeName = $('<div>').text(attachment.filename || attachment.title || url).html();
          var preview = url
            ? '<br><img src="' + $('<div>').text(url).html() + '" style="max-width:120px;max-height:80px;margin-top:6px;object-fit:contain">'
            : '';

          form.find('.tbpa-selected-media')
            .html('<strong>'+tbpaAdminEscape(tbpaAdminText('Geselecteerd uit mediabibliotheek:'))+'</strong><br>' + safeName + preview)
            .show();
        });

        frame.open();
      });
    });

jQuery(function($){
      $('.tbpa-custom-plant-media').on('click',function(e){
        e.preventDefault();
        if(typeof wp==='undefined'||!wp.media){alert(tbpaAdminText("De WordPress mediabibliotheek kon niet worden geladen."));return;}
        var form=$(this).closest('form');
        var frame=wp.media({title:tbpaAdminText("Kies een afbeelding voor FloraSelector"),button:{text:tbpaAdminText("Gebruik deze afbeelding")},library:{type:'image'},multiple:false});
        frame.on('select',function(){
          var a=frame.state().get('selection').first().toJSON();
          form.find('.tbpa-custom-media-id').val(a.id||'');
          form.find('input[type=file]').val('');
          var url=a.url||'';
          form.find('.tbpa-custom-media-preview').html(url?'<img src="'+$('<div>').text(url).html()+'" style="max-width:180px;max-height:120px;display:block">' + '<strong>'+tbpaAdminEscape(tbpaAdminText('Geselecteerd:'))+'</strong> '+$('<div>').text(a.filename||a.title||'').html():'');
        });
        frame.open();
      });
    });

(function(){
  function runImport(buttonId,statusId,action,confirmText){
    const btn=document.getElementById(buttonId), status=document.getElementById(statusId);
    if(!btn || !window.FSIR_ADMIN) return;
    btn.addEventListener('click',function(){
      if(btn.dataset.running==='1') return;
      if(confirmText && !window.confirm(confirmText)) return;
      btn.dataset.running='1'; btn.disabled=true; let done=0;
      status.textContent=tbpaAdminText("Import gestart...");
      function next(){
        const body=new URLSearchParams(); body.set('action',action); body.set('nonce',FSIR_ADMIN.nonce);
        fetch(FSIR_ADMIN.ajaxUrl,{method:'POST',credentials:'same-origin',headers:{'Content-Type':'application/x-www-form-urlencoded; charset=UTF-8'},body:body.toString()})
          .then(r=>r.json()).then(data=>{
            if(!data.success) throw new Error(data.data&&data.data.message?data.data.message:tbpaAdminText("Onbekende importfout."));
            const d=data.data||{};
            if(d.done){ status.textContent=tbpaAdminText("Klaar. ")+done+' '+tbpaAdminText('afbeeldingen geïmporteerd.'); btn.dataset.running='0'; btn.disabled=false; window.location.reload(); return; }
            done++; status.textContent=done+tbpaAdminText(" geïmporteerd")+(typeof d.remaining!=='undefined'?' · '+tbpaAdminText('Nog te importeren:')+' '+d.remaining:'')+'...';
            window.setTimeout(next, action==='fsir_import_next_one'?1500:0);
          }).catch(err=>{status.textContent='Gestopt: '+err.message;btn.dataset.running='0';btn.disabled=false;});
      } next();
    });
  }
  document.addEventListener('DOMContentLoaded',function(){
    runImport('fsir-import-all-safe','fsir-import-all-safe-status','fsir_import_next_one',tbpaAdminText("Importeer de huidige nieuwe afbeeldingen één voor één?"));
    runImport('fsir-import-missing','fsir-import-missing-status','fsir_import_missing_one','');
  });
})();
