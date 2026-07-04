<?php
function masc_dinheiro($valor)
{
	return number_format($valor, 2, ',', '.');
}
function truncar($val, $pre = 0)
{
	$val = (string) $val;
	if (strpos($val, ".") !== false) {
		$tmp = explode(".", $val);
		$val = $tmp[0] . "." . substr($tmp[1], 0, $pre);
	}
	return (float) $val;
}
function f_sqlnumber($valor)
{
	if ($valor == '')
		return '0.00';
	$valor = str_replace('.', '', $valor);
	$valor = str_replace(',', '.', $valor);

	return $valor;
}
function f_phpnumber($valor)
{
	if ($valor == '')
		return '0.00';
	$valor = str_replace('.', ',', $valor);

	return $valor;
}

function isOdd($value)
{
	return $value % 2 !== 0;
}
?>