'use strict';

const area = document.getElementById('workspace-content');
const workspaceTitle = document.getElementById('workspace-title');
const workspaceIntro = document.getElementById('workspace-intro');
const workspaceNotice = document.getElementById('workspace-notice');
let member = null;
let data = null;
let revision = 0;
const can = permission => Boolean(member?.permissions?.includes(permission));
const titles = {
  tableau:['Tableau de bord','Retrouvez les indicateurs de vos exploitations et vos prochaines irrigations.'],
  exploitations:['Exploitations et parcelles','Enregistrez vos exploitations, puis les parcelles et leurs cultures.'],
  eau:['Suivi de la consommation d’eau','Consignez les volumes utilisés et planifiez les irrigations par parcelle.'],
  durabilite:['Pratiques durables','Consultez les guides et suivez les actions écologiques sur vos exploitations.'],
  'assistant-ia':['Recommandations agricoles','Utilisez les données d’une parcelle et retrouvez les conseils reçus.'],
  contenus:['Gestion des contenus','Préparez et publiez des guides pour les agriculteurs.']
};
const units = new Intl.NumberFormat('fr-TN',{maximumFractionDigits:2});
const rowsSum = (rows,field) => rows.reduce((total,row)=>total+Number(row[field]),0);
const measure = (value,unit) => units.format(value)+' '+unit;
const fields = {
  farms:[['nom','Nom'],['localisation','Localisation'],['superficie','Superficie (ha)','number']],
  plots:[['nom','Nom'],['exploitation_id','Exploitation','farms'],['superficie','Superficie (ha)','number'],['sol','Type de sol'],['culture','Culture','optional']],
  water:[['parcelle_id','Parcelle','plots'],['date_releve','Date du relevé','date'],['volume','Volume (m³)','number'],['methode','Méthode']],
  plans:[['parcelle_id','Parcelle','plots'],['date_prevue','Date prévue','date'],['objectif','Objectif (m³)','number']],
  actions:[['exploitation_id','Exploitation','farms'],['titre','Action'],['categorie','Catégorie'],['date_action','Date de réalisation','date']],
  contents:[['titre','Titre'],['categorie','Catégorie'],['contenu','Contenu','textarea'],['publie','Publier le guide','checkbox']]
};

function make(tag,content='',className='') {
  const node=document.createElement(tag);
  if(content) node.textContent=content;
  if(className) node.className=className;
  return node;
}
function link(label,href,style='outline') {
  const anchor=make('a',label,style);
  anchor.href=href;
  return anchor;
}
function notify(message='',failed=false) {
  workspaceNotice.textContent=message;
  workspaceNotice.hidden=!message;
  workspaceNotice.classList.toggle('error',failed);
}
function panel(title) {
  const section=make('article','','panel');
  section.append(make('h2',title));
  area.append(section);
  return section;
}
function optionList(type,value) {
  const input=make('select');
  const empty=make('option','Sélectionner');
  empty.value='';
  input.append(empty);
  for(const row of data[type]) {
    const option=make('option',row.nom);
    option.value=row.id;
    input.append(option);
  }
  input.value=value??'';
  return input;
}
function editForm(entity,item,section) {
  section.querySelector('form')?.remove();
  const form=make('form','','module-form');
  for(const [key,label,type] of fields[entity]) {
    const wrapper=make('label',label);
    const input=['farms','plots'].includes(type) ? optionList(type,item?.[key])
      : make(type==='textarea'?'textarea':'input');
    input.name=key;
    input.required=!['optional','checkbox'].includes(type);
    if(input.tagName==='INPUT') input.type=['number','date','checkbox'].includes(type)?type:'text';
    if(type==='number'){ input.step='any';input.min=key==='volume'?0:0.000001; }
    if(type==='checkbox') input.checked=item?Boolean(item[key]):true;
    else if(input.tagName!=='SELECT') input.value=item?.[key]??'';
    if(type==='textarea'){input.rows=5;input.maxLength=4000;}
    if(input.type==='text') {
      input.maxLength=key==='titre'||key==='localisation'?120:100;
      if(input.required) { input.pattern='.*\\S.*'; input.title='Ce champ ne peut pas être vide.'; }
    }
    if(type==='number') input.max=100000000;
    if(type==='date') { input.min='2000-01-01'; input.max='2100-12-31'; }
    wrapper.append(input);
    form.append(wrapper);
  }
  const controls=make('div','','module-controls');
  const submit=make('button',item?'Enregistrer':'Ajouter','primary');
  const cancel=make('button','Annuler','outline');
  cancel.type='button';
  cancel.onclick=()=>form.remove();
  controls.append(submit,cancel);
  form.append(controls);
  form.onsubmit=async event=>{
    event.preventDefault();
    if(!form.reportValidity()) return;
    const payload={entity,operation:item?'update':'create',id:item?.id};
    for(const [key,,type] of fields[entity]) {
      const input=form.elements[key];
      payload[key]=type==='checkbox'?input.checked:['number','farms','plots'].includes(type)?Number(input.value):input.value.trim();
    }
    submit.disabled=true;
    try {
      await api('index.php/api/workspace',payload);
      await loadWorkspace();
      notify('Enregistrement effectué.');
    } catch(error) {notify(error.message,true);}
    finally {submit.disabled=false;}
  };
  section.append(form);
  form.querySelector('input,select,textarea')?.focus();
}
function recordList(section,records,describe,entity) {
  if(!records.length){section.append(make('p','Aucune donnée enregistrée.','muted'));return;}
  const list=make('ul','','module-records');
  for(const item of records) {
    const [name,details]=describe(item);
    const row=make('li');
    const text=make('div');
    text.append(make('strong',name),make('p',details));
    row.append(text);
    if(entity) {
      const buttons=make('div','','module-controls');
      const edit=make('button','Modifier','outline');
      edit.onclick=()=>editForm(entity,item,section);
      const remove=make('button','Supprimer','outline');
      remove.onclick=async()=>{
        if(!window.confirm('Supprimer « '+name+' » ?'))return;
        remove.disabled=true;
        try {
          await api('index.php/api/workspace',{entity,operation:'delete',id:item.id});
          await loadWorkspace();
          notify('Élément supprimé.');
        } catch(error) {notify(error.message,true);}
        finally {remove.disabled=false;}
      };
      buttons.append(edit,remove);
      row.append(buttons);
    }
    list.append(row);
  }
  section.append(list);
}
function editor(entity,title,describe,parent) {
  const section=panel(title);
  recordList(section,data[entity],describe,entity);
  if(parent&&!data[parent].length) {
    section.append(link(parent==='farms'?'Ajouter une exploitation':'Ajouter une parcelle','#exploitations'));
    return;
  }
  const add=make('button','Ajouter','primary');
  add.onclick=()=>editForm(entity,null,section);
  section.append(add);
}
function dashboard() {
  const cards=make('div','','module-cards');
  const month=new Date().toISOString().slice(0,7);
  for(const [label,value,href] of [
    ['Exploitations',data.farms.length,'#exploitations'],
    ['Parcelles',data.plots.length,'#exploitations'],
    ['Eau utilisée ce mois-ci',measure(rowsSum(data.water.filter(row=>row.date_releve.startsWith(month)),'volume'),'m³'),'#eau'],
    ['Actions durables',data.actions.length,'#durabilite']
  ]){
    const card=link('',href,'panel metric');
    card.append(make('strong',String(value)),make('span',label));
    cards.append(card);
  }
  area.append(cards);
  const today=new Date().toISOString().slice(0,10);
  recordList(panel('Prochaines irrigations'),data.plans.filter(row=>row.date_prevue>=today).slice(0,5),
    row=>[row.parcelle,row.date_prevue+' · '+measure(row.objectif,'m³')]);
  if(data.oversight) {
    const section=panel(can('users.manage')?'Administration':'Suivi conseiller');
    const buttons=make('div','','module-controls');
    if(can('users.manage')) buttons.append(link('Gérer les comptes'+(data.oversight.accounts===null?'':' ('+data.oversight.accounts+')'),'#compte'));
    if(can('contents.manage')) buttons.append(link('Gérer les contenus','#contenus'));
    section.append(buttons);
    recordList(panel('Exploitations enregistrées'),data.oversight.farms,row=>[row.nom,row.titulaire+' · '+row.localisation]);
    recordList(panel('Activité des recommandations'),data.oversight.recommendations,
      row=>[row.parcelle||'Sans parcelle',row.cree_le+' · '+(row.source==='ia'?'Service IA':'Règles locales')]);
  }
}
function recommendations() {
  const section=panel('Demander une recommandation');
  if(!data.plots.length) {
    section.append(make('p','Ajoutez une parcelle pour exploiter les données enregistrées.'));
    section.append(link('Ajouter une parcelle','#exploitations'));
  } else {
    const form=make('form');
    const picker=optionList('plots');
    const label=make('label','Parcelle');
    picker.required=true;
    label.append(picker);
    form.append(label,make('button','Ouvrir l’assistant pour cette parcelle','primary'));
    form.onsubmit=event=>{
      event.preventDefault();
      location.href='index.php?page=assistant&plot='+encodeURIComponent(picker.value)+'#assistant';
    };
    section.append(form);
  }
  section.append(link('Ouvrir le chat agricole','index.php?page=assistant#assistant','text-button'));
  recordList(panel('Historique des recommandations'),data.recommendations,
    row=>[row.question,[row.parcelle,row.source==='ia'?'Service IA':'Règles locales',row.conseil].filter(Boolean).join(' · ')]);
}
function render() {
  const selected=location.hash.slice(1);
  if(selected.startsWith('compte'))return;
  const tab=Object.hasOwn(titles,selected)?selected:'tableau';
  [workspaceTitle.textContent,workspaceIntro.textContent]=titles[tab];
  area.replaceChildren();
  if(!member) {
    const section=panel('Accéder à votre espace TERRAQ');
    section.append(make('p','Connectez-vous pour consulter vos données. Vous pouvez créer un compte depuis la même page.'));
    section.append(link('Connexion et inscription','#compte','primary'));
    return;
  }
  if(!data){area.append(make('p','Chargement de vos données…'));return;}
  switch(tab) {
  case 'exploitations':
    editor('farms','Exploitations',row=>[row.nom,row.localisation+' · '+measure(row.superficie,'ha')]);
    editor('plots','Parcelles',row=>[row.nom,[row.exploitation,measure(row.superficie,'ha'),row.sol,row.culture].filter(Boolean).join(' · ')],'farms');
    break;
  case 'eau':
    editor('water','Historique des consommations',row=>[row.parcelle,[row.date_releve,measure(row.volume,'m³'),row.methode].join(' · ')],'plots');
    editor('plans','Plans d’irrigation',row=>[row.parcelle,row.date_prevue+' · '+measure(row.objectif,'m³')],'plots');
    break;
  case 'durabilite':
    recordList(panel('Guides et conseils'),data.guides,row=>[row.titre,row.categorie+' · '+row.contenu]);
    editor('actions','Actions réalisées',row=>[row.titre,[row.categorie,row.exploitation,row.date_action].join(' · ')],'farms');
    break;
  case 'assistant-ia':
    recommendations();
    break;
  case 'contenus':
    if(can('contents.manage'))editor('contents','Guides',row=>[row.titre,[row.publie?'Publié':'Brouillon',row.categorie,row.contenu].join(' · ')]);
    else panel('Accès refusé : droits insuffisants');
    break;
  default:
    dashboard();
  }
}
async function loadWorkspace() {
  const current=++revision;
  try {
    const result=member?await api('index.php/api/workspace'):null;
    if(current===revision){data=result;render();}
  } catch(error) {
    if(current===revision){render();notify(error.message,true);}
  }
}
document.addEventListener('terraq:account',event=>{
  if(member?.id!==event.detail?.id)data=null;
  member=event.detail;
  render();
  loadWorkspace();
});
window.addEventListener('hashchange',()=>{notify();render();});
render();
