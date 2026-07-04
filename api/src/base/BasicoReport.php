<?php
header('Content-type: application/json; charset: utf-8');
header('Cache-Control: no-cache, no-store, must-revalidate'); 
header('Access-Control-Allow-Origin: *'); 
header('Access-Control-Allow-Methods: *');
header('Access-Control-Allow-Headers: Content-Type, Authorization, RouteName');

date_default_timezone_set('America/Bahia');   // --> Este não usa horário de verão
error_reporting(E_ERROR | E_WARNING | E_PARSE);

include_once("../service/constantes/Global.php");
include_once("../service/classes/Retorno.php");
include_once("../service/classes/Jwt.php");
include_once("../service/db/Conexao.php");
include_once("classes/Basico.php");
require_once ('reports/funcoes/funcoes_data.php');
require_once ('reports/funcoes/funcoes_numericas.php');
require_once ('reports/funcoes/funcoes_string.php');
require_once ('reports/funcoes/funcoes_geral.php');
require_once ('reports/funcoes/funcoes_relatorio.php');
require_once ('reports/fpdf/relatorio.php');

$resposta= new Retorno();
$basico = new Basico();
$basico->noValidateService = true;
$resposta = $basico->iniciar();
if (!$resposta->success) {
	if ($basico->autenticado) $basico->resposta($resposta);
	else $basico->resposta($resposta,401);
}


?>