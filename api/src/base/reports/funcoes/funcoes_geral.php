<?php

header('charset: utf-8');

class class_retorno_sucesso
{
	public $sucesso;
	public $paging = array();
	public $dados = array();
}

class class_retorno_falha
{
	public $sucesso;
	public $mensagem = "";
	public $detalhes = "";
}

function f_retorno_falha($mensagem, $detalhes = "")
{
	$retorno = new class_retorno_falha();
	$retorno->sucesso = false;
	$retorno->mensagem = $mensagem;
	$retorno->detalhes = $detalhes;
	echo json_encode($retorno);
	exit;
}

function f_retorno_sucesso($dados, $paging = array())
{
	$retorno = new class_retorno_sucesso();
	$retorno->sucesso = true;
	$retorno->paging = $paging;
	$retorno->dados = $dados;
	echo json_encode($retorno);
	exit;
}

function f_obter_config($tipo, $sigla, $recnum = 0)
{
	global $conexao;

	$sql = $conexao->db->prepare('SELECT SF_OBTER_CONFIG(?,?,?)');
	$sql->bindParam(1, $tipo);
	$sql->bindParam(2, $sigla);
	$sql->bindParam(3, $recnum);
	$sql->execute();
	$row = $sql->fetch(PDO::FETCH_NUM);
	if ($row == NULL)
		return NULL;
	return $row[0];
}

function f_obter_situacao( $tabela="", $campo="",$codigo="")
{
	global $conexao;
	$params=array();
	$sql = $conexao->db->prepare("select descricao from situacao where tabela=:tabela and campo=:campo and codigo=:codigo");
	$params["tabela"] =$tabela;
	$params["campo"] =$campo;
	$params["codigo"] =$codigo;

	$sql->execute($params);
	$row = $sql->fetch(PDO::FETCH_NUM);
	if ($row == NULL)
		return NULL;
	return $row[0];
}

function f_nome_usuario()
{
	global $conexao;
	$sql = $conexao->db->prepare("select ifnull(contato.nome,usuario.Login) from usuario left join contato on contato.recnum = usuario.fkcontato where usuario.recnum = ?");
	$sql->bindParam(1, $conexao->token["usrId"]);
	$sql->execute();
	$row = $sql->fetch(PDO::FETCH_NUM);
	if ($row == NULL)
		return NULL;
	return $row[0];
}

function f_url($url)
{
	$lista = explode('/', $url);
	$url = "";
	foreach ($lista as $item) {
		if ($url != "")
			$url .= "/";
		$url .= urlencode($item);
	}
	return $url;
}

function f_listaParametros($parametros)
{
	$parametros = base64_decode($parametros);
	return json_decode($parametros, true);
}

function f_validaParametro($parametros, $key)
{
	if (!array_key_exists($key, $parametros))
		return false;
	$value = $parametros[$key];
	if (($value === 0) || ($value === ''))
		return false;
	return true;
}

function f_mask($val, $mask1, $mask2 = '')
{

	// # - Numérico
	// X/x - Somente Letras
	// A/a - Alfanumérico

    $maskared = '';
    $k = 0;

    $val = preg_replace('/[^a-zA-Z0-9]/', '', $val);

    $valLength = strlen($val);

    $mask = ($valLength == strlen(preg_replace('/[^#AaXx]/', '', $mask1))) ? $mask1 : $mask2;

    for ($i = 0; $i < strlen($mask); ++$i) {
        if ($mask[$i] == '#') {
            if (isset($val[$k]) && is_numeric($val[$k])) {
                $maskared .= $val[$k++];
            }
        } elseif ($mask[$i] == 'A' || $mask[$i] == 'a') {
            if (isset($val[$k]) && ctype_alnum($val[$k])) {
                $maskared .= $val[$k++];
            }
        } elseif ($mask[$i] == 'X' || $mask[$i] == 'x') {
            if (isset($val[$k]) && ctype_alpha($val[$k])) {
                $maskared .= $val[$k++];
            }
        } else {
            $maskared .= $mask[$i];
        }
    }
    return $maskared;
}

function imageExists($url)
{
	$headers = @get_headers($url);

	if ($headers && strpos($headers[0], '200 OK')) {
		return true;
	} else {
		return false;
	}
}

?>