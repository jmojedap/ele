<?php
    $flipbooks = array();
    foreach ($arr_flipbooks as $flipbook)
    {
        $flipbook['area_name'] = $this->Item_model->nombre_id($flipbook['area_id']);
        $flipbook['nivel'] = $this->Item_model->nombre(3,$flipbook['nivel'],'abreviatura');
        
        //Agregar cuestionarios
            $cuestionarios = array();
            foreach ($arr_cuestionarios as $cuestionario)
            {
                if ( $cuestionario['area_id'] == $flipbook['area_id'] )
                {
                    $cuestionarios[] = $cuestionario;
                }
            }
            $flipbook['cuestionarios'] = $cuestionarios;

        //Agregar elemento
        $flipbooks[] = $flipbook;
    }
?>

<script>
// Filters
//-----------------------------------------------------------------------------
Vue.filter('ago', function (date) {
    if (!date) return ''
    return moment(date, "YYYY-MM-DD HH:mm:ss").fromNow();
});

// VueApp
//-----------------------------------------------------------------------------
new Vue({
    el: '#inicio_app',
    data: {
        flipbooks: <?= json_encode($flipbooks) ?>,
        areas: <?= json_encode($areas); ?>,
        contenidos_panel_lector: <?= json_encode($contenidos_panel_lector->result(), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>
    },
    methods: {}
});
</script>
