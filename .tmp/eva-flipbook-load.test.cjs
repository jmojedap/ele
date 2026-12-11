const assert = require('node:assert/strict');
const fs = require('node:fs');
const vm = require('node:vm');
const source = fs.readFileSync('.tmp/eva-flipbook-check.js', 'utf8');
const book = JSON.parse(fs.readFileSync('content/flipbooks_json/03998.json', 'utf8'));
let options;
function instance(get) {
    vm.runInNewContext(source, {createApp(config) { options = config; return {mount() {}}; }, axios: {get}, URL_API:'/api/', console, clearInterval, setInterval});
    const app = options.data();
    Object.entries(options.methods).forEach(([name, method]) => app[name] = method.bind(app));
    Object.entries(options.computed).forEach(([name, getter]) => Object.defineProperty(app, name, {get: getter.bind(app)}));
    // Simulate already visited article HTML so these tests isolate request ordering.
    book.articulos.forEach(article => app.articleHtml[article.articulo_id] = '<p>Saved article</p>');
    return app;
}
function deferred() { let resolve; const promise = new Promise(done => resolve = done); return {promise, resolve}; }
async function run() {
    const calls = [];
    const app = instance(url => {
        calls.push(url);
        if (url.includes('/data/')) return Promise.resolve({data:book});
        if (url.includes('/get_anotaciones/')) return Promise.resolve({data:{anotaciones:[]}});
        return Promise.resolve({data:{html:'Unit HTML'}});
    });
    app.currentUnidad.numero = 2;
    await app.getFlipbookData();
    assert.equal(String(app.currentUnidad.numero), '2', 'Honor the initial unit from the controller');
    assert.equal(app.unidades.length,4);
    assert.equal(app.articulosUnidad.length,21);
    assert.equal(String(app.currentArticulo.articulo_id),String(book.articulos.find(a => a.unidad === '2').articulo_id));
    assert(calls.includes('/api/flipbooks/data/3998'));
    assert(calls.includes('/api/flipbooks/get_html_unidad/3998/2'));
    assert(calls.includes('/api/flipbooks/get_anotaciones/3998'));
    app.moveArticulo(1); assert.equal(app.articleIndex,1);
    app.moveArticulo(-1); assert.equal(app.articleIndex,0);
    app.moveArticulo(-1); assert.equal(app.articleIndex,0);

    const first = deferred(), second = deferred();
    const racing = instance(url => url.endsWith('/1') ? first.promise : second.promise);
    racing.bookData = book;
    const oldRequest = racing.setUnidad(book.unidades[0]);
    const newestRequest = racing.setUnidad(book.unidades[1]);
    second.resolve({data:{html:'Latest unit'}}); await newestRequest;
    first.resolve({data:{html:'Old unit'}}); await oldRequest;
    assert.equal(racing.currentUnidad.html,'Latest unit','An older request must not overwrite the selected unit');
    assert.equal(racing.unitHtml[1],'Old unit','Keep the response cached for a later visit');
    assert.equal(racing.unitLoading,false);

    const missing = instance(() => Promise.resolve({data:{articulo:null}}));
    missing.bookData = book; missing.currentUnidad = {...book.unidades[0],html:''};
    missing.articuloId = book.articulos[1].articulo_id;
    delete missing.articleHtml[missing.articuloId];
    await missing.getArticuloIfMissing();
    assert(missing.articleError.includes('no tiene contenido disponible'));
    assert.equal(missing.articleLoading,false);

    const failed = instance(() => Promise.reject(new Error('Offline')));
    await failed.getFlipbookData();
    assert(failed.bookError); assert.equal(failed.bookLoading,false);
    console.log('PASS: initial selection, book API flow, navigation bounds, stale response protection, missing article and network error.');
}
run().catch(error => { console.error(error); process.exitCode = 1; });
