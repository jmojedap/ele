<script>
// Book data, unit HTML and existing annotations use the reader's API.
// The supplementary photosynthesis activities remain local demo examples.
var demoContenidos2027App = createApp({
    data() {
        return {
            section: 'contenido', contentTab: 'explora', completed: [],
            flipbook: {id: <?= json_encode((int) $flipbook_id) ?>, nombre_flipbook: ''},
            bookData: {unidades: [], articulos: [], links: [], quices: []},
            currentUnidad: {numero: <?= json_encode((int) ($numeroUnidad ?? 1)) ?>, titulo: '', subtitulo: '', html: ''},
            articuloId: '', articleMenuOpen: false,
            bookLoading: true, bookError: '', unitLoading: false, unitError: '',
            unitHtml: {}, unitRequestId: 0,
            articleHtml: {}, articleLoading: false, articleError: '', articleRequestId: 0,
            anotaciones: [], annotationError: '',
            sections: [
                {id:'contenido', icon:'book', label:'Contenido', caption:'Explora y descubre', number:'01'},
                {id:'talleres', icon:'pencil', label:'Talleres', caption:'Aprende haciendo', number:'02'},
                {id:'cuestionarios', icon:'quiz', label:'Cuestionarios', caption:'Pon a prueba tus ideas', number:'03'},
                {id:'gamificacion', icon:'game', label:'Gamificación', caption:'Juega y supera retos', number:'04'},
                {id:'ia', icon:'spark', label:'Inteligencia artificial', caption:'Pregunta y profundiza', number:'05'},
                {id:'realidad', icon:'cube', label:'Realidad aumentada', caption:'Explora otra perspectiva', number:'06'}
            ],
            contentTabs: [{id:'explora',label:'Lectura'},{id:'video',label:'Video'},{id:'mapa',label:'Mapa mental'},{id:'imagen',label:'Imagen'},{id:'profundiza',label:'Profundiza'}],
            tasks: [{id:'lectura',label:'Explorar el contenido'},{id:'taller',label:'Completar el taller'},{id:'quiz',label:'Superar el cuestionario'}],
            animationPlaying:false, animationTimer:null, scene:0,
            animationScenes: [
                {title:'Todo comienza con la luz',text:'La clorofila de las hojas absorbe energía de la luz del sol.'},
                {title:'El agua llega desde las raíces',text:'Las raíces absorben agua del suelo y esta llega hasta las hojas.'},
                {title:'Un ingrediente que está en el aire',text:'El dióxido de carbono entra por pequeños poros de las hojas: los estomas.'},
                {title:'¡Alimento y oxígeno!',text:'Con energía de la luz, la planta fabrica alimento y libera oxígeno al ambiente.'}
            ],
            mapNode:'Luz solar',
            mapNodes: [
                {title:'Luz solar',symbol:'☀',subtitle:'La fuente de energía',detail:'La luz aporta la energía para la fotosíntesis. La clorofila, un pigmento verde de las hojas, absorbe parte de esa energía.'},
                {title:'Agua',symbol:'💧',subtitle:'Desde las raíces',detail:'Las raíces absorben agua del suelo. El agua viaja por el tallo hasta las hojas y participa en la fabricación del alimento.'},
                {title:'Dióxido de carbono',symbol:'CO₂',subtitle:'Un ingrediente del aire',detail:'El dióxido de carbono del aire entra en las hojas por los estomas. La planta lo usa, junto con el agua, para fabricar azúcares.'},
                {title:'Alimento y oxígeno',symbol:'O₂',subtitle:'El resultado',detail:'La planta fabrica azúcares que usa para obtener energía y crecer. Durante la fotosíntesis también se libera oxígeno al ambiente.'}
            ],
            workshopChoices: [{id:'luz',symbol:'☀',label:'Luz solar'},{id:'agua',symbol:'💧',label:'Agua'},{id:'co2',symbol:'CO₂',label:'Dióxido de carbono'},{id:'azucar',symbol:'🍬',label:'Azúcar del exterior'},{id:'luna',symbol:'☾',label:'Oscuridad total'},{id:'oxigeno',symbol:'O₂',label:'Oxígeno'}],
            workshopSelection:[], workshopFeedback:'', workshopCorrect:false,
            quizAnswers:{}, quizGraded:false,
            quizQuestions: [
                {id:'energia',text:'¿De dónde obtiene la planta la energía para la fotosíntesis?',options:['De la luz solar','Del azúcar del suelo','Del viento'],answer:0,explanation:'La luz aporta la energía que la clorofila absorbe para realizar la fotosíntesis.'},
                {id:'agua',text:'¿Qué parte de la planta absorbe el agua del suelo?',options:['Las flores','Las raíces','Los frutos'],answer:1,explanation:'Las raíces absorben el agua, que luego llega hasta las hojas.'},
                {id:'libera',text:'¿Qué gas se libera durante la fotosíntesis?',options:['Dióxido de carbono','Nitrógeno','Oxígeno'],answer:2,explanation:'Durante la fotosíntesis se libera oxígeno al ambiente.'}
            ],
            gameIndex:0, gameAnswer:null, gamePoints:0,
            gameQuestions: [
                {text:'Las plantas fabrican su propio alimento.',answer:true,explanation:'Usan luz, agua y dióxido de carbono para fabricar azúcares.'},
                {text:'Las plantas solo respiran por la noche.',answer:false,explanation:'Las plantas respiran tanto de día como de noche.'},
                {text:'La fotosíntesis libera oxígeno al ambiente.',answer:true,explanation:'Ese oxígeno es esencial para la respiración de muchos seres vivos.'}
            ],
            chatInput:'', chatMessages:[{role:'guide',text:'¡Hola! Soy Lía. En este demo puedo ayudarte con preguntas sobre la luz, las hojas, el agua y el oxígeno. ¿Qué te da curiosidad?'}],
            suggestedQuestions:['¿Por qué las hojas son verdes?','¿Las plantas respiran?','¿Para qué sirve el agua?'],
            plantRotation:0, plantScale:1
        };
    },
    computed: {
        unidades() {
            const units = this.bookData.unidades.map(unit => ({...unit}));
            this.bookData.articulos.forEach(article => {
                if (!units.some(unit => String(unit.numero) === String(article.unidad))) {
                    units.push({numero: article.unidad, titulo: 'Unidad ' + article.unidad, subtitulo: ''});
                }
            });
            return units.sort((a, b) => Number(a.numero) - Number(b.numero));
        },
        articulosUnidad() {
            return this.bookData.articulos.filter(article => String(article.unidad) === String(this.currentUnidad.numero))
                .slice().sort((a, b) => Number(a.num_pagina) - Number(b.num_pagina));
        },
        articleIndex() { return this.articulosUnidad.findIndex(article => String(article.articulo_id) === String(this.articuloId)); },
        currentArticulo() { return this.articulosUnidad[this.articleIndex] || {articulo_id: '', tema_id: '', titulo: ''}; },
        currentArticuloHtml() {
            if (!this.currentArticulo.articulo_id) return '';
            if (Object.prototype.hasOwnProperty.call(this.articleHtml, this.currentArticulo.articulo_id)) return this.articleHtml[this.currentArticulo.articulo_id];
            if (!this.currentUnidad.html) return '';
            // Each article begins at h1#articulo-ID in flipbooks/render/articulo_v.
            const doc = new DOMParser().parseFromString(this.currentUnidad.html, 'text/html');
            const headings = Array.from(doc.querySelectorAll('h1[id^="articulo-"]'));
            const index = headings.findIndex(heading => heading.id === 'articulo-' + this.currentArticulo.articulo_id);
            if (index < 0) return '';
            const range = doc.createRange();
            range.setStartBefore(headings[index]);
            if (headings[index + 1]) range.setEndBefore(headings[index + 1]);
            else range.setEnd(doc.body, doc.body.childNodes.length);
            const container = doc.createElement('div');
            container.appendChild(range.cloneContents());
            return container.innerHTML;
        },
        currentAnotaciones() { return this.anotaciones.filter(note => String(note.tema_id) === String(this.currentArticulo.tema_id)); },
        isBookReading() { return this.section === 'contenido' && this.contentTab === 'explora'; },
        progress() { return Math.round(this.completed.length / this.tasks.length * 100); },
        selectedMapNode() { return this.mapNodes.find(node => node.title === this.mapNode) || this.mapNodes[0]; },
        quizComplete() { return this.quizQuestions.every(question => Number.isInteger(this.quizAnswers[question.id])); },
        quizScore() { return this.quizQuestions.filter(question => this.quizAnswers[question.id] === question.answer).length; }
    },
    methods: {
        getFlipbookData: function() {
            this.bookLoading = true; this.bookError = '';
            return axios.get(URL_API + 'flipbooks/data/' + this.flipbook.id)
                .then(response => {
                    if (!response.data || !response.data.row || !Array.isArray(response.data.articulos) || !Array.isArray(response.data.unidades)) {
                        throw new Error('Invalid flipbook data');
                    }
                    this.bookData = response.data;
                    this.flipbook = {...response.data.row, id: this.flipbook.id};
                    const unit = this.unidades.find(item => String(item.numero) === String(this.currentUnidad.numero)) || this.unidades[0];
                    if (unit) this.setUnidad(unit);
                    else { this.currentUnidad = {numero: 0, titulo: '', subtitulo: '', html: ''}; this.articuloId = ''; }
                    this.getAnotaciones();
                })
                .catch(error => { this.bookError = 'No se pudo cargar el contenido del libro. Intenta nuevamente.'; console.error(error); })
                .finally(() => { this.bookLoading = false; });
        },
        setUnidad: function(unidad) {
            this.pauseAnimation(); this.section = 'contenido'; this.contentTab = 'explora';
            this.currentUnidad = {...unidad, html: ''};
            this.articuloId = this.articulosUnidad.length ? this.articulosUnidad[0].articulo_id : '';
            this.articleRequestId++; this.articleLoading = false; this.articleError = '';
            this.articleMenuOpen = false;
            return this.getContenidoUnidad(this.currentUnidad.numero);
        },
        setArticulo: function(articuloId) {
            const article = this.bookData.articulos.find(item => String(item.articulo_id) === String(articuloId));
            if (!article) return;
            if (String(article.unidad) !== String(this.currentUnidad.numero)) {
                const unit = this.unidades.find(item => String(item.numero) === String(article.unidad));
                if (!unit) return;
                this.setUnidad(unit);
            }
            this.pauseAnimation(); this.section = 'contenido'; this.contentTab = 'explora';
            this.articuloId = article.articulo_id; this.articleMenuOpen = false;
            this.articleRequestId++; this.articleLoading = false; this.articleError = '';
            if (!this.unitLoading && !this.unitError) this.getArticuloIfMissing();
        },
        moveArticulo: function(direction) {
            const article = this.articulosUnidad[this.articleIndex + direction];
            if (article) this.setArticulo(article.articulo_id);
        },
        getContenidoUnidad: function(numeroUnidad) {
            const requestId = ++this.unitRequestId;
            this.unitError = ''; this.unitLoading = false;
            if (Object.prototype.hasOwnProperty.call(this.unitHtml, numeroUnidad)) {
                this.currentUnidad.html = this.unitHtml[numeroUnidad];
                return this.getArticuloIfMissing();
            }
            this.unitLoading = true;
            return axios.get(URL_API + 'flipbooks/get_html_unidad/' + this.flipbook.id + '/' + numeroUnidad)
                .then(response => {
                    if (!response.data || typeof response.data.html !== 'string') throw new Error('Invalid unit HTML');
                    this.unitHtml[numeroUnidad] = response.data.html;
                    if (requestId === this.unitRequestId) {
                        this.currentUnidad.html = response.data.html;
                        this.unitLoading = false;
                        return this.getArticuloIfMissing();
                    }
                })
                .catch(error => {
                    if (requestId === this.unitRequestId) this.unitError = 'No se pudo cargar la lectura de esta unidad. Intenta nuevamente.';
                    console.error(error);
                })
                .finally(() => { if (requestId === this.unitRequestId) this.unitLoading = false; });
        },
        getArticuloIfMissing: function() {
            if (!this.currentArticulo.articulo_id || this.currentArticuloHtml) return Promise.resolve();
            // Stored unit HTML can predate the article IDs in the book JSON.
            const articleId = this.currentArticulo.articulo_id;
            const requestId = ++this.articleRequestId;
            this.articleLoading = true; this.articleError = '';
            return axios.get(URL_API + 'flipbooks/get_articulo/' + articleId)
                .then(response => {
                    const article = response.data && response.data.articulo;
                    if (!article || typeof article.contenido !== 'string' || !article.contenido.trim()) {
                        if (requestId === this.articleRequestId) this.articleError = 'Este artículo no tiene contenido disponible en la plataforma. Puedes seleccionar otro artículo.';
                        return;
                    }
                    const doc = document.implementation.createHTMLDocument('');
                    const title = doc.createElement('h1');
                    title.className = 'articulo-titulo'; title.id = 'articulo-' + articleId; title.textContent = article.titulo || '';
                    const subtitle = doc.createElement('p'); subtitle.className = 'subtitulo'; subtitle.textContent = article.subtitle || '';
                    const summary = doc.createElement('p'); summary.className = 'epigrafe'; summary.textContent = article.resumen || '';
                    const body = doc.createElement('div'); body.className = 'contenido'; body.innerHTML = article.contenido;
                    doc.body.append(title, subtitle);
                    if (article.resumen) doc.body.appendChild(summary);
                    doc.body.appendChild(body);
                    this.articleHtml[articleId] = doc.body.innerHTML;
                })
                .catch(error => {
                    if (requestId === this.articleRequestId) this.articleError = 'No se pudo cargar este artículo. Puedes reintentarlo o seleccionar otro.';
                    console.error(error);
                })
                .finally(() => { if (requestId === this.articleRequestId) this.articleLoading = false; });
        },
        getAnotaciones: function() {
            this.annotationError = '';
            return axios.get(URL_API + 'flipbooks/get_anotaciones/' + this.flipbook.id)
                .then(response => {
                    if (!response.data || !Array.isArray(response.data.anotaciones)) throw new Error('Invalid annotations');
                    this.anotaciones = response.data.anotaciones;
                })
                .catch(error => { this.annotationError = 'Tus anotaciones no pudieron cargarse. Puedes continuar con la lectura.'; console.error(error); });
        },
        openSection(id) { this.pauseAnimation(); this.section = id; },
        selectTab(id) { this.pauseAnimation(); this.contentTab = id; },
        tabKeydown(event, id) {
            const index = this.contentTabs.findIndex(tab => tab.id === id);
            let next;
            if (event.key === 'ArrowRight') next = (index + 1) % this.contentTabs.length;
            else if (event.key === 'ArrowLeft') next = (index + this.contentTabs.length - 1) % this.contentTabs.length;
            else if (event.key === 'Home') next = 0;
            else if (event.key === 'End') next = this.contentTabs.length - 1;
            else return;
            event.preventDefault(); this.selectTab(this.contentTabs[next].id);
            this.$nextTick(() => document.getElementById('eva-tab-' + this.contentTab).focus());
        },
        completeTask(id) { if (!this.completed.includes(id)) this.completed.push(id); },
        completeReading() { this.completeTask('lectura'); },
        pauseAnimation() { clearInterval(this.animationTimer); this.animationTimer = null; this.animationPlaying = false; },
        goToScene(index) { this.pauseAnimation(); this.scene = index; },
        toggleAnimation() {
            if (this.animationPlaying) { this.pauseAnimation(); return; }
            if (this.scene === this.animationScenes.length - 1) this.scene = 0;
            this.animationPlaying = true;
            this.animationTimer = setInterval(() => {
                if (this.scene < this.animationScenes.length - 1) this.scene++;
                else this.pauseAnimation();
            }, 6000);
        },
        toggleIngredient(id) {
            this.workshopFeedback = ''; this.workshopCorrect = false;
            if (this.workshopSelection.includes(id)) this.workshopSelection = this.workshopSelection.filter(item => item !== id);
            else this.workshopSelection.push(id);
        },
        checkWorkshop() {
            this.workshopCorrect = this.workshopSelection.length === 3 && ['luz','agua','co2'].every(id => this.workshopSelection.includes(id));
            this.workshopFeedback = this.workshopCorrect ? '¡Excelente! Luz, agua y dióxido de carbono: la planta tiene lo necesario para fabricar su alimento. El oxígeno se libera como resultado.' : 'Revisa tu receta: necesitas una fuente de energía y dos ingredientes. El azúcar y el oxígeno son productos de la fotosíntesis; la oscuridad total no aporta luz.';
            if (this.workshopCorrect) this.completeTask('taller');
        },
        gradeQuiz() { if (!this.quizComplete) return; this.quizGraded = true; if (this.quizScore === 3) this.completeTask('quiz'); },
        retryQuiz() { this.quizAnswers = {}; this.quizGraded = false; },
        answerGame(answer) { if (this.gameAnswer !== null) return; this.gameAnswer = answer; if (answer === this.gameQuestions[this.gameIndex].answer) this.gamePoints += 20; },
        nextGame() { if (this.gameAnswer === null || this.gameIndex >= this.gameQuestions.length - 1) return; this.gameIndex++; this.gameAnswer = null; },
        restartGame() { this.gameIndex = 0; this.gameAnswer = null; this.gamePoints = 0; },
        askGuide(question) {
            const text = String(question).trim().slice(0, 300);
            if (!text) return;
            const normalized = text.toLowerCase().normalize('NFD').replace(/[\u0300-\u036f]/g, '');
            let answer;
            if (/respir|noche/.test(normalized)) answer = 'Las plantas respiran de día y de noche: usan oxígeno para obtener energía de su alimento. La fotosíntesis es un proceso diferente y requiere luz.';
            else if (/verde|clorofil|hoja/.test(normalized)) answer = 'La clorofila da el color verde a las hojas. Este pigmento absorbe energía de la luz, que la planta utiliza en la fotosíntesis.';
            else if (/agua|raiz|raices/.test(normalized)) answer = 'El agua es uno de los ingredientes de la fotosíntesis. Las raíces la absorben y viaja hasta las hojas, donde participa en la fabricación de alimento.';
            else if (/oxigen|gas|carbon/.test(normalized)) answer = 'En la fotosíntesis la planta usa dióxido de carbono del aire y libera oxígeno. Recuerda que también respira, un proceso distinto que consume oxígeno.';
            else if (/luz|sol|energia/.test(normalized)) answer = 'La luz aporta la energía necesaria para la fotosíntesis. Las plantas no se comen los rayos del sol: usan su energía para fabricar azúcares con agua y dióxido de carbono.';
            else if (/fotosint|alimento|azucar/.test(normalized)) answer = 'La fotosíntesis permite fabricar alimento usando energía de la luz, agua y dióxido de carbono. Es como una pequeña fábrica dentro de las hojas que también libera oxígeno.';
            else answer = 'Para esa pregunta no tengo una respuesta preparada en este demo. Puedes preguntarme por la luz, las hojas, las raíces, el agua, la respiración o el oxígeno.';
            this.chatMessages.push({role:'user',text:text},{role:'guide',text:answer});
            this.chatInput = '';
            this.$nextTick(() => { if (this.$refs.chatLog) this.$refs.chatLog.scrollTop = this.$refs.chatLog.scrollHeight; });
        },
        resetProgress() {
            this.pauseAnimation(); this.completed = []; this.section = 'contenido'; this.contentTab = 'explora'; this.scene = 0;
            this.mapNode = 'Luz solar'; this.workshopSelection = []; this.workshopFeedback = ''; this.workshopCorrect = false;
            this.retryQuiz(); this.restartGame(); this.plantRotation = 0; this.plantScale = 1; this.chatInput = '';
            this.chatMessages = [{role:'guide',text:'¡Hola! Soy Lía. En este demo puedo ayudarte con preguntas sobre la luz, las hojas, el agua y el oxígeno. ¿Qué te da curiosidad?'}];
        }
    },
    mounted() { this.getFlipbookData(); },
    beforeUnmount() { this.pauseAnimation(); }
}).mount('#demoContenidos2027App');
</script>
