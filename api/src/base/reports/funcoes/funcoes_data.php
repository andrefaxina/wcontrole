<?php

function f_now(){
	return date('Y-m-d G:i:s', time());
}

function f_curdate(){
	return date('Y-m-d', time());
}

function f_phpdata($valor) {
	$ano = substr($valor,0,4);
	$mes = substr($valor,5,2);
	$dia = substr($valor,8,2);

	if ($ano == '0000') $valor = '';
	else if ($valor == '') $valor = '';
	else $valor = $dia.'/'.$mes.'/'.$ano;
	return $valor;
}
function f_sqldata($data) {
	if ($data == '') return '0000-00-00';
	
	$dia = substr($data,0,2);
	$mes = substr($data,3,2);
	$ano = substr($data,6,4);
	
	return $ano."-".$mes."-".$dia;
}
function f_phpdatahora($valor) {
	$ano = substr($valor,0,4);
	$mes = substr($valor,5,2);
	$dia = substr($valor,8,2);
	$hora = substr($valor,11,strlen($valor));

	if ($ano == '0000') $valor = '';
	else if ($valor == '') $valor = '';
	else $valor = $dia.'/'.$mes.'/'.$ano.' '.$hora;
	return $valor;
}

function f_volta_mes($ano,$mes,$quantidade) {
	for($i=1;$i<=$quantidade;$i++) {
		$mes--;
		if ($mes==0) {
			$ano--;
			$mes=12;
		}
	}
	
	return array($ano,$mes);
}
function f_ini_mes($ano,$mes) {
	return '01/'.lpad($mes,2,'0').'/'.$ano;
}
function f_fim_mes($ano,$mes) {
	$mes++;
	if ($mes==13) {
		$mes=1;
		$ano++;
	}
	$data = $ano.'-'.lpad($mes,2,'0').'-'.'01';
	$datats = strtotime($data);
	$datadt = strtotime('-1 day', $datats);
	
	return date('d/m/Y', $datadt);
}
?>