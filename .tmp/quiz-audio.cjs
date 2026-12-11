const assert=require('node:assert/strict'),fs=require('node:fs'),vm=require('node:vm');
const events=['respuestaCorrecta','respuestaIncorrecta','finalCorrecto','finalIncorrecto'];
const source=fs.readFileSync('application/views/quices/resolver_v1b/resolver_audio_v.php','utf8');
const script=source.match(/<script>([\s\S]*?)<\/script>/)[1].replace(/<\?=[\s\S]*?\?>/,JSON.stringify(Object.fromEntries(events.map(e=>[e,e+'.mp3']))));
function fixture(stored=null,blockedStorage=false){
 let config;const writes=[],listeners={};
 vm.runInNewContext(script+'; config=QuizAudio;',{
  set config(value){config=value},
  localStorage:{getItem(){if(blockedStorage)throw Error();return stored},setItem(...args){if(blockedStorage)throw Error();writes.push(args)}},
  window:{addEventListener(e,fn){listeners[e]=fn},removeEventListener(e){delete listeners[e]}}
 });
 const app=config.data();app.$refs={};
 for(const e of events) app.$refs[e]={paused:true,plays:0,currentTime:5,muted:false,play(){this.plays++;this.paused=false;return Promise.resolve()},pause(){this.paused=true}};
 for(const[k,fn]of Object.entries(config.methods))app[k]=fn.bind(app);
 config.mounted.call(app);return{app,config,writes,listeners};
}
const flush=()=>new Promise(setImmediate);
(async()=>{
 let f=fixture();assert.equal(f.app.activo,true);assert.equal(f.app.$refs.respuestaCorrecta.plays,0);
 f.app.preparar();assert.equal(f.app.$refs.respuestaCorrecta.muted,true);await flush();
 for(const e of events){assert.equal(f.app.$refs[e].paused,true);assert.equal(f.app.$refs[e].muted,false)}
 f.app.reproducir('respuestaCorrecta');assert.equal(f.app.$refs.respuestaCorrecta.paused,false);assert.equal(f.app.$refs.respuestaCorrecta.currentTime,0);
 f.app.reproducir('respuestaIncorrecta');assert.equal(f.app.$refs.respuestaCorrecta.paused,true);assert.equal(f.app.$refs.respuestaIncorrecta.paused,false);
 assert.equal(f.app.$refs.respuestaIncorrecta.volume,0.5);
 f.app.reproducir('respuestaIncorrecta');assert.equal(f.app.$refs.respuestaIncorrecta.currentTime,0);
 f.app.alternar();assert.equal(f.app.activo,false);assert.equal(f.writes[0][1],'0');
 const count=f.app.$refs.finalCorrecto.plays;f.app.reproducir('finalCorrecto');assert.equal(f.app.$refs.finalCorrecto.plays,count);
 f.app.alternar();assert.equal(f.writes[1][1],'1');
 f.app.reproducir('finalCorrecto');f.listeners.pagehide();assert.equal(f.app.$refs.finalCorrecto.paused,true);
 f.config.beforeUnmount.call(f.app);assert.equal(f.listeners.pagehide,undefined);
 f.app.reproducir('finalIncorrecto');assert.equal(f.app.$refs.finalIncorrecto.paused,true);
 f=fixture('0');assert.equal(f.app.activo,false);f.app.preparar();assert.equal(f.app.$refs.respuestaCorrecta.plays,0);
 f=fixture(null,true);f.app.alternar();f.app.alternar();await flush();
 // La preparación pendiente no debe detener el efecto que llegó de una API rápida.
 f=fixture();f.app.preparar();f.app.reproducir('respuestaCorrecta');await flush();assert.equal(f.app.$refs.respuestaCorrecta.paused,false);
 // Reproducciones bloqueadas, archivos ausentes y errores síncronos no se propagan.
 f=fixture();for(const e of events)f.app.$refs[e].play=()=>Promise.reject(Error('blocked'));
 f.app.preparar();await flush();f.app.reproducir('respuestaCorrecta');await flush();
 f.app.$refs.respuestaCorrecta.play=()=>{throw Error('missing')};f.app.reproducir('respuestaCorrecta');
 f.app.reproducir('toString');delete f.app.$refs.finalCorrecto;f.app.reproducir('finalCorrecto');
 console.log('OK: preferencia, silencio, desbloqueo, no superposicion, reinicio, salida, errores y carreras de audio.');
})().catch(e=>{console.error(e);process.exitCode=1});
