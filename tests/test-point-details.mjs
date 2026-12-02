import fs from 'node:fs';import vm from 'node:vm';import assert from 'node:assert/strict';
const sample=JSON.parse(fs.readFileSync(process.argv[2]));const checks=[];
const check=(v,s)=>{assert.ok(v,s);checks.push(s);};
class Element {
 constructor(tag='div'){this.tag=tag;this.children=[];this.listeners={};this.textContent='';}
 append(...nodes){this.children.push(...nodes);} replaceChildren(...nodes){this.children=[...nodes];this.textContent='';}
 addEventListener(name,fn){this.listeners[name]=fn;}
}
const text=n=>[n.textContent,...n.children.map(text)].join('\n');
const all=(n,tag)=>[...(n.tag===tag?[n]:[]),...n.children.flatMap(n=>all(n,tag))];
const box=new Element(),panels=[];let calls=0,resolve;
const catalog={ok:true,thumbnails_available:true,photos:{items:[
 {id:'b'.repeat(64),filename:'associata.jpg',viewable:true,relations:[{point_id:1,status:'active_point'}]},
 {id:'c'.repeat(64),filename:'altro.jpg',viewable:true,relations:[{point_id:2,status:'active_point'}]},
 {id:'d'.repeat(64),filename:'eliminata.jpg',viewable:true,relations:[{point_id:1,status:'deleted_point'}]},
 {id:'e'.repeat(64),filename:'libera.jpg',viewable:true,relations:[]}
],unresolved_references:[]}};
const context={URLSearchParams,document:{getElementById:()=>box,createElement:t=>new Element(t)},
 fetch:()=>{calls++;return new Promise(r=>resolve=()=>r({ok:true,json:async()=>catalog}));},geocadNavigation:{showPanel:n=>panels.push(n)}};
vm.runInNewContext(fs.readFileSync(new URL('../assets/geocad-point-details.js',import.meta.url),'utf8'),context);
const details=context.GeoCADPointDetails,point=sample.features[0],project={...sample.toknavImport,archive_id:'a'.repeat(32)};
const ctx={position:point.path[0],utm:[421000,4900000],zone:32,index:1,project};
details.show(point,ctx);
check(panels[0]==='point'&&text(box).includes('Fixed'),'clic: apre la scheda con dati GNSS');
check(text(box).includes('Non assegnato')&&text(box).includes('421.365,931'),'coordinate originali conservate e CRS senza EPSG inventato');
check(text(box).includes('2026-09-26 16:22:17.000'),'data locale originale senza conversione di fuso');
resolve();await new Promise(r=>setImmediate(r));
check(all(box,'img').length===1&&all(box,'figcaption')[0].textContent==='associata.jpg','foto: solo collegamento attivo al punto selezionato');
check(all(box,'img')[0].src.includes('size=thumb')&&all(box,'a')[0].target==='_blank','miniatura privata e originale apribile separatamente');
const projectPoint=sample.features.find(f=>f.tipo==='punto_progetto');
details.show(projectPoint,{...ctx,position:projectPoint.path[0]});await new Promise(r=>setImmediate(r));
check(text(box).includes('Punto progetto')&&!text(box).includes('Dati GNSS')&&text(box).includes('0,000'),'punto progetto: nessun GNSS inventato e quota zero visibile');
check(all(box,'img').length===0&&text(box).includes('Nessuna fotografia'),'cambio selezione: le foto del punto precedente scompaiono');
details.show(point,{...ctx,position:{lat:44,lng:8}},false);await new Promise(r=>setImmediate(r));
check(text(box).includes('è stato spostato')&&point.toknav.lat===sample.features[0].toknav.lat,'spostamento: posizione attuale distinta dal rilievo originale');
check(calls===1&&panels.length===2,'catalogo riusato nel progetto, aggiornamento dati senza riaprire pannello');
const before=JSON.stringify(point);details.clear();
check(details.selected===null&&all(box,'img').length===0&&JSON.stringify(point)===before,'pulizia progetto: nessun attributo o foto residuo, dati non modificati');
details.show({type:'point',name:'<img onerror=alert(1)>',h:0},{...ctx,project:null});
check(all(box,'img').length===0&&text(box).includes('<img onerror=alert(1)>'),'nomi trattati come testo; punti GeoCAD senza richieste fotografiche');
// Risposta lenta di un altro archivio non deve comparire sul punto successivo.
details.show(point,{...ctx,project:{...project,archive_id:'f'.repeat(32)}});
details.show(projectPoint,{...ctx,project:null});resolve();await new Promise(r=>setImmediate(r));
check(all(box,'img').length===0&&!text(box).includes('associata.jpg'),'risposta asincrona obsoleta ignorata dopo cambio punto');
console.log(JSON.stringify({passed:checks.length,checks},null,2));
