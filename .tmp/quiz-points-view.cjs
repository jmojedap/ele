const assert = require('node:assert/strict');
const fs = require('node:fs');
const vm = require('node:vm');
const source = fs.readFileSync('application/views/quices/resolver_v1b/resolver_1_v.php','utf8');
const quiz = {id:123,preguntas:[{id:101,opciones:[{valor:0,texto:'A'}]}]};
const script = source.match(/<script>([\s\S]*?)<\/script>/)[1].replace(/<\?=[\s\S]*?\?>/,JSON.stringify(quiz));
const base={status:1,saved_id:55,resultado:1,total:1,correctas:1};
const fresh={status:1,created:true,puntos_agregados:10};
function fixture(replies, evaluation={}){
    let options; const calls=[],modals=[],audios=[];
    vm.runInNewContext(script,{createApp(config){options=config;return{mount(){}};},QuizAudio:{},FormData,clearTimeout,URL_API:'/api/',
        axios:{post(url,data){calls.push(url);return Promise.resolve({data:{...base,...evaluation,recompensa:replies.shift()}});}},
        Swal:{fire(config){modals.push(config);}}});
    const app=options.data();
    for(const[k,fn]of Object.entries(options.methods))app[k]=fn.bind(app);
    for(const[k,fn]of Object.entries(options.computed))Object.defineProperty(app,k,{get:fn.bind(app)});
    app.respuestas=[0];app.fase='final';app.$refs={audioQuiz:{preparar(){},detener(){},reproducir(e){audios.push(e)}}};app.$nextTick=async fn=>{if(fn)fn()};return{app,calls,modals,audios};
}
(async()=>{
    let {app,calls,modals}=fixture([fresh]);await app.verificarRespuestas();
    assert.match(modals[0].text,/¡Ganaste 10 puntos!/);assert.equal(app.recompensaPendiente,false);
    await app.verificarRespuestas();assert.equal(calls.length,1);
    for(const recompensa of [{status:1,created:false,activo:1,puntos_agregados:0},{status:1,created:false,activo:0,puntos_agregados:0},undefined]){
        ({app,modals}=fixture([recompensa]));await app.verificarRespuestas();assert.doesNotMatch(modals[0].text,/Ganaste/);
    }
    ({app,calls,modals}=fixture([{status:0,created:false,puntos_agregados:0},fresh]));
    await app.verificarRespuestas();assert.equal(app.guardado,true);assert.equal(app.resultado,1);assert.equal(app.recompensaPendiente,true);
    assert.match(modals[0].text,/Reintentar puntos/);assert.doesNotMatch(modals[0].text,/Ganaste/);
    const sonidoAntes=app.audioFinalReproducido;await app.verificarRespuestas();assert.equal(sonidoAntes,true);assert.equal(calls.length,2);assert.equal(app.recompensaPendiente,false);assert.match(modals[1].text,/Ganaste 10/);
    for (const points of [3,1,0]) {
        ({app,modals}=fixture([{status:1,created:false,updated:true,activo:1,puntos_registrados:points,puntos_agregados:0}],{resultado:0,total:5,correctas:points}));
        await app.verificarRespuestas();
        assert.match(modals[0].text,new RegExp('Puntaje actualizado de este quiz: '+points+' puntos'));
        assert.doesNotMatch(modals[0].text,/Ganaste/);
    }
    ({app,modals}=fixture([{status:1,created:true,puntos_agregados:2}],{resultado:0,total:3,correctas:2}));
    await app.verificarRespuestas();assert.match(modals[0].text,/Ganaste 2 puntos/);
    ({app,calls,modals}=fixture([{status:0},{status:1,created:false,updated:true,activo:1,puntos_registrados:0,puntos_agregados:0}],{resultado:0,total:3,correctas:0}));
    await app.verificarRespuestas();assert.equal(app.recompensaPendiente,true);
    await app.verificarRespuestas();assert.equal(calls.length,2);assert.equal(app.recompensaPendiente,false);
    app.reiniciar();assert.equal(app.recompensaPendiente,false);assert.equal(app.guardado,false);
    console.log('OK: modal de recompensa nueva, duplicado, inactivo, compatibilidad y reintento de puntos.');
})().catch(error=>{console.error(error);process.exitCode=1;});
