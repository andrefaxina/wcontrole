<?php

function lpad($valor,$casas,$char) {
	return str_pad($valor, $casas, $char, STR_PAD_LEFT);
}
function rpad($valor,$casas,$char) {
	return str_pad($valor, $casas, $char, STR_PAD_RIGHT);
}

?>