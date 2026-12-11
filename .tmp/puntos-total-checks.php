<?php
define('BASEPATH', dirname(__DIR__).'/system/');
class CI_Model {}
require dirname(__DIR__).'/application/models/Usuario_punto_model.php';
class TotalQueryFixture {
    public $total;
    function row() { return $this->total === NULL ? NULL : (object)array('total'=>$this->total); }
}
class TotalDbFixture {
    public $total='0', $fail=FALSE, $params;
    function query($sql,$params) {
        $this->params=$params;
        if ($this->fail) return FALSE;
        $query=new TotalQueryFixture(); $query->total=$this->total; return $query;
    }
}
function check($ok,$message) { if (!$ok) throw new RuntimeException($message); }
$model=new Usuario_punto_model(); $model->db=new TotalDbFixture();
check($model->total_puntos(42,TRUE)===0,'Cero legitimo en modo estricto');
check($model->db->params===array(42),'Usuario de consulta');
$model->db->total='125'; check($model->total_puntos(42,TRUE)===125,'Total entero');
foreach(array('sql','row','invalid') as $case) {
    $model->db->fail=$case==='sql'; $model->db->total=$case==='row'?NULL:'125'; $user=$case==='invalid'?0:42;
    check($model->total_puntos($user)===0,'Compatibilidad de errores con llamadas antiguas');
    $thrown=FALSE;
    try { $model->total_puntos($user,TRUE); } catch (RuntimeException $e) { $thrown=TRUE; } catch (InvalidArgumentException $e) { $thrown=TRUE; }
    check($thrown,'Modo estricto distingue el error del cero: '.$case);
}
echo "OK: total estricto, cero real y compatibilidad de consultas anteriores.\n";
