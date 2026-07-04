<?php
    // Use esta bibliotcha ao invez da qrcode.php
    // Pois reuni aqui as funcoes para facilitar a geração de QRCode
    require_once ('fpdf.php');
    require_once ('qrcode.php');

    // ---------------------
    // Exibe no relatorio FPDF um QRCode
    // $nomeSchema -> É necessário para a funcao buscar o nome da base
    //   de dados para gerar o arquivo temporário com a imagem no HD do servidor. Nenhum acesso ao banco
    //   será feito. É apenas para impedir conflitos entre clientes que usem o recurso ao mesmo tempo
    // Esclas:
    //   As escalas são numeros inteiros e representam o tamanho do QRCode gerado
    // 
    // forcarLargura e forcarAltura só são necessários se voce quiser forçar algum deles.. 
    function showQRCode($nomeSchema, $fpdfObj, $codigo, $escala = 4, $forcarLargura = null, $forcarAltura = null){
        
        if ($nomeSchema == null || $nomeSchema == '') return;
        
        if (!is_dir('tmp_QRCodes'))  mkdir('tmp_QRCodes', 0777, false);

        $qcObj   = QRCode::getMinimumQRCode($codigo, QR_ERROR_CORRECT_LEVEL_L);
        $qrImage = $qcObj->createImage($escala, 0);
        srand((double) microtime() * 1000000);
        $nomeArqTemp = "tmp_QRCodes/".$nomeSchema."_".sha1(getmypid().$codigo.rand())."_".rand().".png";
        imagepng($qrImage, $nomeArqTemp, 9);
        $fpdfObj->Image($nomeArqTemp, null, null, $forcarLargura, $forcarAltura);
        unlink($nomeArqTemp);
    }

?>
