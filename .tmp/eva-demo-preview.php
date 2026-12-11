<?php
// Local verification harness: render the view without a database or session.
function site_url($path) { return 'http://localhost/editores/' . $path; }
class EvaPreviewLoader {
    public function view($path) { include dirname(__DIR__) . '/application/views/' . $path . '.php'; }
}
class EvaPreview {
    public $load;
    public function __construct() { $this->load = new EvaPreviewLoader(); }
    public function render() { $this->load->view('flipbooks/lectura/demo_contenidos_2027/demo_contenidos_2027_v'); }
}
?><!doctype html><html lang="es"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Demo educativo 2027 · Vista previa</title><style>body{margin:0}button{font-family:inherit}</style><script src="https://unpkg.com/vue@3/dist/vue.global.js"></script><script>const {createApp} = Vue;</script></head><body><?php (new EvaPreview())->render(); ?></body></html>
