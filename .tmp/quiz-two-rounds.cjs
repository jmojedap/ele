const assert=require('node:assert/strict'),fs=require('node:fs'),vm=require('node:vm');
const source=fs.readFileSync('application/views/quices/resolver_v1b/resolver_1_v.php','utf8');
const script=source.match(/<script>([\s\S]*?)<\/script>/)[1];
const quiz={id:123,preguntas:[1,2,3].map(id=>({id,opciones:[{valor:0,texto:'A'},{valor:1,texto:'B'}]}))};
function fixture(){
 let options,seq=0; const timers=new Map(),calls=[],modals=[],audios=[];
 const state={failCheck:false,failFinal:false,malformed:false};
 vm.runInNewContext(script.replace(/<\?=[\s\S]*?\?>/,JSON.stringify(quiz)),{
  createApp(config){options=config;return{mount(){}}},QuizAudio:{},URL_API:'/api/',FormData,
  setTimeout(fn,delay){assert.equal(delay,1500);timers.set(++seq,fn);return seq},clearTimeout(id){timers.delete(id)},
  Swal:{fire(data){modals.push(data)}},axios:{async post(url,form){
   const data=Object.fromEntries(form);calls.push({url,data});
   if(url.includes('comprobar_respuesta')){
    if(state.failCheck)throw new Error('Network');
    if(state.malformed)return{data:'<html>Login</html>'};
    const r=JSON.parse(data.respuesta);return{data:{status:1,elemento_id:r.elemento_id,correcta:r.valor===0}};
   }
   if(state.failFinal)throw new Error('Network');
   const respuestas=JSON.parse(data.respuestas),correctas=respuestas.filter(r=>r.valor===0).length;
   return{data:{status:1,saved_id:55,resultado:correctas===3?1:0,total:3,correctas,recompensa:{status:1,created:false,puntos_agregados:0}}};
  }}
 });
 const app=options.data();
 for(const[k,fn]of Object.entries(options.methods))app[k]=fn.bind(app);
 for(const[k,fn]of Object.entries(options.computed))Object.defineProperty(app,k,{get:fn.bind(app)});
 app.$nextTick=async fn=>{if(fn)fn()};app.$refs={audioQuiz:{preparar(){audios.push('preparar')},detener(){audios.push('detener')},reproducir(evento){audios.push(evento)}}};
 async function tick(){assert.equal(timers.size,1);const[id,fn]=timers.entries().next().value;timers.delete(id);fn();await new Promise(setImmediate)}
 async function answer(value){app.respuestas[app.indiceActual]=value;await app.comprobarPregunta()}
 return{app,options,state,timers,calls,modals,tick,answer,audios};
}
(async()=>{
 let f=fixture();await f.app.comprobarPregunta();assert.equal(f.calls.length,0);
 for(let i=0;i<3;i++){assert.equal(f.app.indiceActual,i);await f.answer(0);assert.equal(f.app.feedback,true);assert.equal(f.app.posicion,i);const n=f.calls.length;await f.app.comprobarPregunta();assert.equal(f.calls.length,n);await f.tick()}
 assert.equal(f.app.fase,'final');assert.equal(f.app.guardado,true);assert.equal(f.app.resultado,1);assert.equal(f.modals.length,1);
 assert.equal(f.calls.filter(c=>c.url.includes('validar_resultado')).length,1);
 assert.equal(f.audios.filter(e=>e==='respuestaCorrecta').length,3);assert.equal(f.audios.filter(e=>e==='finalCorrecto').length,1);
 f=fixture();for(const value of[1,0,1]){await f.answer(value);await f.tick()}
 assert.equal(f.app.fase,'segunda');assert.deepEqual(Array.from(f.app.segundaOportunidad),[0,2]);assert.equal(f.app.indiceActual,0);assert.equal(f.app.respuestas[0],null);
 assert.equal(f.calls.some(c=>c.url.includes('validar_resultado')),false);
 await f.answer(0);await f.tick();assert.equal(f.app.indiceActual,2);assert.equal(f.app.respuestas[2],null);
 await f.answer(1);assert.equal(f.app.feedback,false);await f.tick();assert.equal(f.app.fase,'final');assert.equal(f.app.resultado,0);assert.equal(f.app.segundaOportunidad.length,2);
 const payload=JSON.parse(f.calls.at(-1).data.respuestas);assert.deepEqual(payload,[{elemento_id:1,valor:0},{elemento_id:2,valor:0},{elemento_id:3,valor:1}]);assert.equal(f.modals[0].type,'info');assert.equal(f.audios.filter(e=>e==='finalIncorrecto').length,1);
 f=fixture();f.state.failCheck=true;await f.answer(1);assert.equal(f.app.posicion,0);assert.equal(f.app.feedback,null);assert.equal(f.timers.size,0);assert.equal(f.app.segundaOportunidad.length,0);assert.equal(f.app.respuestas[0],1);
 assert.equal(f.audios.some(e=>e==='respuestaCorrecta'||e==='respuestaIncorrecta'),false);
 f.state.failCheck=false;f.state.malformed=true;await f.answer(1);assert.equal(f.timers.size,0);
 f.state.malformed=false;await f.answer(1);assert.equal(f.app.segundaOportunidad.length,1);
 f.app.reiniciar();assert.equal(f.timers.size,0);assert.equal(f.audios.at(-1),'detener');assert.equal(f.app.fase,'primera');assert.equal(f.app.segundaOportunidad.length,0);
 await f.answer(0);f.options.beforeUnmount.call(f.app);assert.equal(f.timers.size,0);
 f=fixture();f.state.failFinal=true;for(let i=0;i<3;i++){await f.answer(0);await f.tick()}
 assert.equal(f.app.fase,'final');assert.equal(f.app.resultado,null);assert.equal(f.app.guardado,false);assert.equal(f.modals.length,0);assert.deepEqual(Array.from(f.app.respuestas),[0,0,0]);
 f.state.failFinal=false;await f.app.verificarRespuestas();assert.equal(f.app.guardado,true);assert.equal(f.modals.length,1);
 assert.equal(f.calls.filter(c=>c.url.includes('comprobar_respuesta')).length,3);
 console.log('OK: rondas, cola unica, espera 1,5 s, opcion cero, fallos de conexion, reintento final y cancelacion de temporizadores.');
})().catch(e=>{console.error(e);process.exitCode=1});
