<?php

require_once ('../base/BasicoReport.php');

class Documento extends Relatorio
{
        // nome do arquivo e titulo do Relatorio
        public $report;
        public $titulo;
        public $empresa;
        //--

        function Header()
        {
                drawHeader($this, $this->titulo, $this->empresa);
        }

        function Footer()
        {
                drawFooter($this);
        }
}

// instancia a classe FPDF
$pdf = new Documento('P', 'pt', 'A4');
$pdf->titulo = $parametros["title"];
$pdf->report = $parametros["report"];

// define cor de preenchimento, 
// cor de texto e espessura da linha
$pdf->SetFillColor(200, 200, 200);
$pdf->SetTextColor(0);
$pdf->SetLineWidth(0.5);

$pdf->AddPage();

$table = new TableFPDF();
$table->SetBorderActive(false);
$table->AddColumn("Vendedor", 200, 'L');
$table->AddColumn("Grupo", 100, 'L');
$table->AddColumn("Tipo", 80, 'L');
$table->AddColumn("Situação", 65, 'L');
$table->AddColumn("Comissão", 65, 'R');
$table->AddColumn("Id", 50, 'R');
$table->StartPrinting($pdf);

$sql = "select vendedor.recnum
        , contato.nome contatonome
        , situacao.descricao situacaodescricao
        , vendedor.tipo 'tipovendedor'
        , tipoVendedor.descricao 'tipovendedordescricao'
        , vendedor.fkgrupo
        , grupovendedor.nome 'grupodescricao'
        , situacao.codigo 'situacaocodigo'
        , vendedor.comissao
        , vendedor.tipo_comissao 'tipoComissaoCodigo'
        , tipoComissao.descricao 'tipoComissaoDescricao'
        , vendedor.fkcontato
        , vendedor.situacao
        , vendedor.tipo
        , vendedor.tipo_comissao
        , vendedor.ult_alteracao 
        from vendedor 
        inner join contato on contato.recnum=vendedor.fkcontato 
        left join grupovendedor on grupovendedor.recnum=vendedor.fkgrupo 
        left join situacao on situacao.tabela='vendedor' and situacao.campo='situacao' and situacao.codigo=vendedor.situacao 
        left join situacao tipoVendedor on tipoVendedor.tabela='vendedor' and tipoVendedor.campo='tipo' and tipoVendedor.codigo=vendedor.tipo 
        left join situacao tipoComissao on tipoComissao.tabela='vendedor' and tipoComissao.campo='tipo_comissao' and tipoComissao.codigo=vendedor.tipo_comissao  
        where 1=1 
        order by vendedor.ult_alteracao desc";

$stmt = $basico->conexao->cursor->prepare($sql);
$stmt->execute();
$res = $stmt->fetchAll(PDO::FETCH_OBJ);

foreach ($res as $row) {
        $table->StartRow();
        $table->AddValue($row->contatonome);
        $table->AddValue($row->grupodescricao);
        $table->AddValue($row->tipovendedordescricao);
        $table->AddValue($row->situacaodescricao);
        $table->AddValue(number_format($row->comissao, 2, ',', '.'));
        $table->AddValue($row->recnum);
        $table->PrintRow($pdf);
        $table->EndRow($pdf);
}
unset($table);

$output = $pdf->Output('', 'S');
$base64 = base64_encode($output);
$resposta->setRespostaPositiva($base64 );
$basico->resposta($resposta);

?>