<?php

function drawHeader($relatObj, $titulo, $nomeEmpresa){
    $relatObj->Image('img/poper-logo.png', 30, 15, 80);

    $relatObj->SetY(15);
    $relatObj->SetFont('Arial', 'B', 14);
    $relatObj->Cell(0, 15, $titulo, 0, 0, 'R');
    $relatObj->SetTitle('Poper - '. utf8_decode($titulo));
    $relatObj->Ln();
    $relatObj->Cell(0, 15, $nomeEmpresa, 0, 0, 'R');
    $relatObj->Line(0, 50, $relatObj->GetPageWidth(), 50);
    $relatObj->SetY(55);
}

function drawFooter($relatObj, $metric = false){
    $y = $relatObj->GetPageHeight() - ($metric ? 1.23472 : 35);
    $relatObj->Line(0, $y, $relatObj->GetPageWidth(), $y);
    $relatObj->SetY($metric ? -1.1 : -25);

    $relatObj->SetFont('Arial', 'B', 8);
    $relatObj->MultiAlignCell(0, $metric ? 1 : 10, ($relatObj->report != '' ? date('d/m/Y H:i') : '') . ($relatObj->report != '' ? ' - ' : '') . $relatObj->report, 0, 0, 'L');
    $relatObj->MultiAlignCell(0, $metric ? 1 : 10, 'www.poper.com.br', 0, 0, 'C');
    $relatObj->MultiAlignCell(0, $metric ? 1 : 10, ('Página ' . $relatObj->PageNo()), 0, 0, 'R');
}

?>