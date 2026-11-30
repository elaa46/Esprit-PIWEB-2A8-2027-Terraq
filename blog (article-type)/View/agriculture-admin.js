/* CRUD Back Office, deux entités liées : exploitations / parcelles. */
'use strict';
(() => {
  const root=document.getElementById('agriculture-admin');
  const content=document.getElementById('agriculture-admin-content');
  const status=document.getElementById('agriculture-admin-status');
  let catalog=null;
  const node=(tag,text='')=>{const x=document.createElement(tag);x.textContent=text;return x;};
  function msg(text,bad=false){status.hidden=!text;status.textContent=text;status.classList.toggle('error',bad);}
  function field(form,label,name,value='',type='text',options=null){
    const wrap=node('label',label);const input=node(options?'select':'input');
    input.name=name;input.required=true;
    if(options){for(const [id,title] of options){const opt=node('option',title);opt.value=id;input.append(opt);}}
    else {input.type=type;input.value=value;input.maxLength=name==='localisation'?120:100;
      if(type==='number'){input.min='0.000001';input.max='100000000';input.step='any';}}
    if(options)input.value=String(value);wrap.append(input);form.append(wrap);return input;
  }
  async function reload(){catalog=await api('/api/admin/agriculture');draw();}
  function editor(entity,row=null){
    content.querySelector('form[data-editor]')?.remove();
    const form=node('form');form.dataset.editor=entity;form.className='module-form';
    form.append(node('h3',(row?'Modifier ':'Ajouter ')+(entity==='farms'?'une exploitation':'une parcelle')));
    field(form,'Nom','nom',row?.nom||'');
    if(entity==='farms'){
      field(form,'Propriétaire','utilisateur_id',row?.utilisateur_id||catalog.owners[0]?.id||'', 'text',catalog.owners.map(o=>[o.id,o.nom+' ('+o.email+')']));
      field(form,'Localisation','localisation',row?.localisation||'');
    }else{
      field(form,'Exploitation','exploitation_id',row?.exploitation_id||catalog.farms[0]?.id||'', 'text',catalog.farms.map(o=>[o.id,o.nom+' — '+o.proprietaire]));
    }
    field(form,'Superficie (ha)','superficie',row?.superficie||'', 'number');
    if(entity==='plots'){
      field(form,'Type de sol','sol',row?.sol||'');
      const crop=field(form,'Culture (optionnelle)','culture',row?.culture||'');crop.required=false;crop.maxLength=80;
    }
    const save=node('button','Enregistrer');save.className='primary';const cancel=node('button','Annuler');cancel.type='button';cancel.onclick=()=>form.remove();cancel.className='outline';form.append(save,cancel);
    form.onsubmit=async event=>{
      event.preventDefault();if(!form.reportValidity())return;
      const obj={entity,operation:row?'update':'create'};if(row)obj.id=Number(row.id);
      for(const [k,v] of new FormData(form))obj[k]=['utilisateur_id','exploitation_id','superficie'].includes(k)?Number(v):String(v).trim();
      if(!(obj.superficie>0)){msg('La superficie doit être positive.',true);return;}
      save.disabled=true;
      try{await api('/api/admin/agriculture',obj);await reload();msg('Enregistrement réussi.');}
      catch(error){msg(error.message,true);}finally{save.disabled=false;}
    };
    content.prepend(form);form.querySelector('input,select')?.focus();
  }
  async function remove(entity,row){
    if(!confirm('Supprimer « '+row.nom+' » ?'))return;
    try{await api('/api/admin/agriculture',{entity,operation:'delete',id:Number(row.id)});await reload();msg('Suppression réussie.');}
    catch(error){msg(error.message,true);}
  }
  function draw(){
    content.replaceChildren();
    for(const [entity,title] of [['farms','Exploitations'],['plots','Parcelles']]){
      const box=node('section');box.append(node('h3',title));
      const add=node('button','Ajouter '+(entity==='farms'?'une exploitation':'une parcelle'));add.className='primary';
      add.disabled=entity==='farms'?!catalog.owners.length:!catalog.farms.length;
      add.onclick=()=>editor(entity);box.append(add);
      const table=node('table');const head=node('thead');const tr=node('tr');
      for(const label of ['Nom','Relation','Superficie (ha)','Informations','Actions'])tr.append(node('th',label));head.append(tr);table.append(head);
      const body=node('tbody');
      for(const row of catalog[entity]){
        const line=node('tr');
        for(const val of [row.nom,entity==='farms'?row.proprietaire:row.exploitation+' — '+row.proprietaire,String(row.superficie),entity==='farms'?row.localisation:(row.sol+' / '+(row.culture||'Aucune culture'))])line.append(node('td',val));
        const controls=node('td');const edit=node('button','Modifier');edit.className='outline';edit.onclick=()=>editor(entity,row);
        const del=node('button','Supprimer');del.className='outline';del.onclick=()=>remove(entity,row);controls.append(edit,del);line.append(controls);body.append(line);
      }
      table.append(body);const scroll=node('div');scroll.className='table-scroll';scroll.append(table);box.append(scroll);content.append(box);
    }
  }
  document.addEventListener('terraq:account',async event=>{
    const admin=event.detail?.permissions?.includes('users.manage') && !event.detail?.must_change_password;
    root.hidden=!admin;if(!admin){catalog=null;content.replaceChildren();return;}
    try{await reload();}catch(error){msg(error.message,true);}
  });
})();
