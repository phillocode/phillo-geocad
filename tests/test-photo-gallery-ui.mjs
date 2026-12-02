import fs from 'node:fs';import vm from 'node:vm';import assert from 'node:assert/strict';
const catalog=JSON.parse(fs.readFileSync(process.argv[2])).photos; const checks=[];
const check=(v,s)=>{assert.ok(v,s);checks.push(s);};
class Element {
 constructor(tag='div'){this.tag=tag;this.children=[];this.listeners={};this.attributes={};this.hidden=false;this.textContent='';}
 append(...nodes){this.children.push(...nodes);} replaceChildren(...nodes){this.children=[...nodes];}
 addEventListener(name,fn){this.listeners[name]=fn;} setAttribute(k,v){this.attributes[k]=v;}
 querySelector(tag){return this.children.find(x=>x.tag===tag);}
}
async function fixture(thumbnails=true){
 const nodes={};const document={getElementById(id){return nodes[id]??=new Element();},createElement(tag){return new Element(tag);}};
 document.getElementById('photo-unresolved').append(new Element('ul'));
 const context={document,URLSearchParams,location:{search:'?archive='+'a'.repeat(32)},fetch:async()=>({ok:true,json:async()=>({ok:true,project:{name:'CampoSAnna'},photos:catalog,thumbnails_available:thumbnails})})};
 vm.runInNewContext(fs.readFileSync(new URL('../assets/toknav-photos.js',import.meta.url),'utf8'),context);
 await new Promise(resolve=>setImmediate(resolve));return nodes;
}
const n=await fixture();
check(n['photo-grid'].children.length===3,'galleria: tre schede fotografiche');
check(n['photo-status'].textContent.includes('2 a punti eliminati'),'galleria: stato dei collegamenti visibile');
check(n['photo-grid'].children.every(c=>c.children[0].children[0].tag==='img'),'galleria: miniature a caricamento differito');
n['photo-filters'].children[2].listeners.click();check(n['photo-grid'].children.length===2,'filtro: due fotografie su punti eliminati');
n['photo-filters'].children[3].listeners.click();check(n['photo-grid'].children.length===1,'filtro: una fotografia senza collegamento');
n['photo-filters'].children[1].listeners.click();check(n['photo-grid'].children[0].textContent.includes('Nessuna'),'filtro: nessun punto attivo inventato');
const fallback=await fixture(false);check(fallback['photo-grid'].children[0].children[0].children[0].tag==='span'&&fallback['photo-status'].textContent.includes('apri gli originali'),'senza GD: originale apribile senza scaricare tutte le foto in anteprima');
console.log(JSON.stringify({passed:checks.length,checks},null,2));
