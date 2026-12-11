<?php
error_reporting(E_ALL);
define('BASEPATH', dirname(__DIR__) . '/system/');
class CI_Model {}
class CI_Controller {}
function log_message($level, $message) {}
require dirname(__DIR__) . '/application/models/Quiz_model.php';
require dirname(__DIR__) . '/application/models/App_model.php';
require dirname(__DIR__) . '/application/controllers/api/Quices.php';
class RowsFixture { public $rows; function result() { return $this->rows; } }
class QuizFixture extends Quiz_Model {
    public $award = NULL;
    public $rows;
    function __construct() { $this->rows = array((object) array('id'=>101,'clave'=>'0','detalle'=>'["A","B"]')); }
    function elementos($id) { $result = new RowsFixture(); $result->rows = $this->rows; return $result; }
    function puntos_por_respuesta_correcta($type) { return $this->award === NULL ? parent::puntos_por_respuesta_correcta($type) : $this->award; }
}
class InputFixture {
    public $values = array('respuestas'=>'[{"elemento_id":101,"valor":0}]','usuario_id'=>999,'puntos'=>999,'resultado'=>1,'tipo_quiz_id'=>9);
    function method($upper) { return 'POST'; }
    function post($key) { return $this->values[$key] ?? NULL; }
}
class SessionFixture {
    public $values=array('logged'=>TRUE,'user_id'=>42,'puntos_actuales'=>20);
    public $writes=array();
    function userdata($key) { return $this->values[$key] ?? NULL; }
    function set_userdata($key,$value) { $this->values[$key]=$value; $this->writes[]=array($key,$value); }
}
class OutputFixture {
    public $status=200, $body;
    function set_status_header($code) { $this->status=$code; return $this; }
    function set_content_type($type) { return $this; }
    function set_output($text) { $this->body=json_decode($text,TRUE); return $this; }
}
class ConnectionFixture {
    public $db_debug=TRUE, $commits=0, $rollbacks=0;
    function trans_begin() { return TRUE; }
    function trans_status() { return TRUE; }
    function trans_commit() { $this->commits++; return TRUE; }
    function trans_rollback() { $this->rollbacks++; }
}
class DbFixture {
    public $saved=array(), $saveId=55;
    function row_id($table,$id) { return (object) array('id'=>$id,'tipo_quiz_id'=>1); }
    function row($table,$condition) { return (object) array('id'=>1); }
    function save($table,$condition,$row) { $this->saved[]=$row; return $this->saveId; }
}
class EventFixture { public $result=88; function guardar_fin_quiz($id) { return $this->result; } }
class LoadFixture { public $loaded=array(); function model($name) { $this->loaded[]=$name; } }
class PointsFixture {
    public $reply=array('status'=>1,'created'=>TRUE,'saved_id'=>8,'activo'=>1,'puntos_agregados'=>1,'intentos'=>1);
    public $calls=array(), $db, $exception;
    public $total=35, $totalException, $totalCalls=array();
    function total_puntos($user,$strict=FALSE) {
        $this->totalCalls[]=array($user,$strict);
        if ($this->db->db_debug !== FALSE) throw new RuntimeException('Depuracion SQL sin desactivar');
        if ($this->db->commits === 0) throw new RuntimeException('Total consultado antes del guardado academico');
        if ($this->totalException) throw $this->totalException;
        return $this->total;
    }
    function registrar($user,$resource,$id,$points,$replace=FALSE,$possible=NULL) {
        check($this->db->commits > 0, 'Puntos despues del commit academico');
        check($this->db->db_debug === FALSE, 'Error SQL controlado durante la recompensa');
        $this->calls[]=func_get_args();
        if ($this->exception) throw $this->exception;
        return $this->reply;
    }
}
$checks=0;
function check($ok,$message) { global $checks; $checks++; if(!$ok) throw new RuntimeException($message); }
function fixture() {
    $c=(new ReflectionClass('Quices'))->newInstanceWithoutConstructor();
    $c->input=new InputFixture(); $c->session=new SessionFixture(); $c->output=new OutputFixture();
    $c->db=new ConnectionFixture(); $c->Db_model=new DbFixture(); $c->load=new LoadFixture();
    $c->Quiz_model=new QuizFixture(); $c->Quiz_model->Db_model=$c->Db_model;
    $c->Evento_model=new EventFixture(); $c->Usuario_punto_model=new PointsFixture();
    $c->Usuario_punto_model->db=$c->db;
    $c->App_model=(new ReflectionClass('App_model'))->newInstanceWithoutConstructor();
    foreach(array('session','db','load','Usuario_punto_model') as $property) $c->App_model->$property=$c->$property;
    return $c;
}
$model=new Quiz_Model();
check($model->puntos_por_tipo(1)===10 && $model->puntos_por_tipo(13)===0, 'Parametro inicial y tipos no configurados');
check($model->puntos_por_respuesta_correcta(1)===1 && $model->puntos_por_respuesta_correcta(13)===0, 'Puntos por acierto y tipos no configurados');
foreach (array(0,1,3,5) as $correctas) {
    $c=fixture(); $respuestas=array(); $c->Quiz_model->rows=array();
    for ($i=0; $i<5; $i++) {
        $c->Quiz_model->rows[]=(object) array('id'=>101+$i,'clave'=>'0','detalle'=>'["A","B"]');
        $respuestas[]=array('elemento_id'=>101+$i,'valor'=>$i<$correctas ? 0 : 1);
    }
    $c->input->values['respuestas']=json_encode($respuestas);
    $c->Usuario_punto_model->reply['puntos_agregados']=$correctas;
    $c->validar_resultado(123); $data=$c->output->body;
    check($data['puntos_posibles']===5, 'Maximo calculado en servidor, independiente de los aciertos');
    check($data['correctas']===$correctas && $data['incorrectas']===5-$correctas && $data['total']===5, 'Conteo final validado');
    check($data['puntos_calculados']===$correctas && $data['resultado']===(int)($correctas===5), 'Puntos independientes del resultado binario');
    check($c->Usuario_punto_model->calls===array(array(42,'quiz',123,$correctas,TRUE,5)), 'Reemplazar con el monto calculado, incluso cero');
    check($c->session->userdata('puntos_actuales')===35 && count($c->Db_model->saved)===1, 'Guardado y refresco de sesion para resultados parciales');
}
foreach (array(-1,1.5,'1',4294967296) as $invalid) {
    $c=fixture(); $c->Quiz_model->award=$invalid; $c->validar_resultado(123);
    check($c->output->status===409 && !$c->Db_model->saved && !$c->Usuario_punto_model->calls, 'Configuracion de puntos invalida rechazada antes de guardar');
}
$c=fixture(); $c->validar_resultado(123);
check($c->output->status===200 && $c->output->body['resultado']===1 && $c->output->body['saved_id']===55, 'Validacion correcta guardada');
check($c->Usuario_punto_model->calls===array(array(42,'quiz',123,1,TRUE,1)), 'Sesion, quiz y puntos del servidor; ignorar parametros forjados');
check($c->output->body['recompensa']['puntos_agregados']===1 && $c->db->db_debug===TRUE, 'Respuesta de recompensa y restauracion de depuracion');
check($c->output->body['recompensa']['intentos']===1, 'La API devuelve el contador del modelo, sin recibirlo desde POST');
foreach(array(1,0) as $active) {
    $c=fixture(); $c->Usuario_punto_model->reply=array('status'=>1,'created'=>FALSE,'saved_id'=>8,'activo'=>$active,'puntos_agregados'=>0);
    $c->validar_resultado(123);
    check($c->output->body['recompensa']===$c->Usuario_punto_model->reply, 'Conservar respuesta de duplicado activo/inactivo');
}
$c=fixture(); $c->input->values['respuestas']='[{"elemento_id":101,"valor":1}]'; $c->validar_resultado(123);
check($c->output->body['resultado']===0 && $c->Usuario_punto_model->calls===array(array(42,'quiz',123,0,TRUE,1)), 'Sin aciertos reemplaza con cero');
check($c->session->userdata('puntos_actuales')===35, 'Tambien refresca el total tras un resultado incorrecto');
$c=fixture(); $c->Quiz_model->award=0; $c->validar_resultado(123);
check($c->Usuario_punto_model->calls===array(array(42,'quiz',123,0,TRUE,0)) && $c->output->body['puntos_calculados']===0, 'Configuracion cero guarda el puntaje cero');
$c=fixture(); $c->Quiz_model->award=25; $c->validar_resultado(123);
check($c->Usuario_punto_model->calls[0][3]===25, 'Monto parametrizado');
foreach(array('status','exception','error') as $failure) {
    $c=fixture();
    if($failure==='status') $c->Usuario_punto_model->reply=array('status'=>0);
    if($failure==='exception') $c->Usuario_punto_model->exception=new RuntimeException('SQL');
    if($failure==='error') $c->Usuario_punto_model->exception=new Error('Driver');
    $c->validar_resultado(123);
    check($c->output->status===200 && $c->output->body['status']===1 && $c->output->body['resultado']===1, 'Fallo de puntos no convierte el resultado en incorrecto');
    check($c->output->body['recompensa']['status']===0 && $c->output->body['recompensa']['puntos_agregados']===0, 'Recompensa pendiente sin anunciar puntos');
    check($c->db->db_debug===TRUE && $c->db->rollbacks===0, 'Restaurar depuracion sin revertir el resultado academico');
}
foreach(array('save','event') as $failure) {
    $c=fixture();
    if($failure==='save') $c->Db_model->saveId=0; else $c->Evento_model->result=0;
    $c->validar_resultado(123);
    check($c->output->status===500 && !$c->Usuario_punto_model->calls, 'Fallo academico no concede puntos');
}
$c=fixture(); $c->input->values['respuestas']='[]'; $c->validar_resultado(123);
check($c->output->status===422 && !$c->Usuario_punto_model->calls, 'Respuestas invalidas no conceden puntos');
foreach(array(0,35,7) as $total) {
    $c=fixture(); $c->Usuario_punto_model->total=$total; $c->validar_resultado(123);
    check($c->session->userdata('puntos_actuales')===$total, 'Sustituir el saldo anterior por el total real, incluido cero');
    check($c->output->body['puntos_actuales']===$total && $c->output->body['puntos_actualizados']===TRUE, 'Total actualizado informado en JSON');
    check($c->Usuario_punto_model->totalCalls===array(array(42,TRUE)), 'Consultar usuario de sesion en modo estricto');
    check($c->db->db_debug===TRUE, 'Restaurar depuracion tras consultar el total');
}
foreach(array(new RuntimeException('SQL'),new Error('Driver')) as $failure) {
    $c=fixture(); $c->Usuario_punto_model->totalException=$failure; $c->validar_resultado(123);
    check($c->session->userdata('puntos_actuales')===20 && !$c->session->writes, 'Conservar la sesion anterior ante fallo del total');
    check($c->output->body['puntos_actuales']===20 && $c->output->body['puntos_actualizados']===FALSE, 'Indicar que el total no pudo refrescarse');
    check($c->output->status===200 && $c->output->body['resultado']===1 && $c->output->body['recompensa']['created']===TRUE, 'Fallo del total no invalida resultado ni recompensa');
    check($c->db->db_debug===TRUE, 'Restaurar depuracion tras error del total');
}
$c=fixture(); unset($c->session->values['puntos_actuales']); $c->Usuario_punto_model->totalException=new RuntimeException('SQL'); $c->validar_resultado(123);
check($c->output->body['puntos_actuales']===NULL && !$c->session->writes, 'No inventar un cero si no existia saldo en sesion');
$c=fixture(); $c->Usuario_punto_model->reply=array('status'=>0); $c->validar_resultado(123);
check($c->session->userdata('puntos_actuales')===35 && $c->output->body['recompensa']['status']===0, 'Refrescar total aunque no se haya podido conceder la recompensa');
check(!method_exists('Quices','actualizar_puntos_sesion'), 'Metodo retirado del controlador');
$method=new ReflectionMethod('App_model','actualizar_puntos_sesion');
check($method->isPublic() && $method->getNumberOfParameters()===0, 'Metodo compartido publico sin usuario externo');
foreach(array('logged','user_id') as $missing) {
    $c=fixture(); unset($c->session->values[$missing]);
    $result=$c->App_model->actualizar_puntos_sesion();
    check($result===array('puntos_actuales'=>20,'puntos_actualizados'=>FALSE) && !$c->session->writes, 'Conservar saldo sin sesion valida');
    check(!$c->Usuario_punto_model->totalCalls, 'No consultar puntos sin usuario de sesion');
}
$c=fixture(); $c->db->commits=1; $c->session->values['user_id']=77;
$result=$c->App_model->actualizar_puntos_sesion();
check($result['puntos_actualizados']===TRUE && $c->Usuario_punto_model->totalCalls===array(array(77,TRUE)), 'Uso compartido con identidad de la sesion actual');
foreach(array(0,1) as $value) {
    $c=fixture(); $c->input->values['respuesta']=json_encode(array('elemento_id'=>101,'valor'=>$value));
    $c->comprobar_respuesta(123);
    check($c->output->body===array('elemento_id'=>101,'correcta'=>$value===0,'status'=>1), 'Comprobacion individual sin revelar clave');
    check(!$c->Db_model->saved && !$c->Usuario_punto_model->calls && !$c->Usuario_punto_model->totalCalls && $c->db->commits===0, 'Comprobar no guarda intento, resultado, puntos ni sesion');
}
foreach(array('{"elemento_id":999,"valor":0}','{"elemento_id":101,"valor":9}','{"elemento_id":101,"valor":false}') as $payload) {
    $c=fixture();$c->input->values['respuesta']=$payload;$c->comprobar_respuesta(123);
    check($c->output->status===422 && !$c->Db_model->saved,'Respuesta individual invalida');
}
$c=fixture();$c->input->values['respuesta']='[]';$c->comprobar_respuesta(123);
check($c->output->status===400,'Rechazar lista en endpoint de pregunta individual');
echo 'OK: '.$checks." comprobaciones de integracion API con dependencias simuladas.\n";
