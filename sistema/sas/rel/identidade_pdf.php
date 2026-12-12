<?php
/**
 * Identidade visual compartilhada dos relatorios PDF do SaaS.
 * A logo e enviada pelo painel para sistema/img/logo.jpg.
 * Retorna data URI local, sem dependencia de acesso HTTP do Dompdf.
 */
if (!function_exists('sasRelatorioLogo')) {
    function sasRelatorioLogo()
    {
        $arquivo = __DIR__ . '/../../img/logo.jpg';
        if (!is_file($arquivo) || !is_readable($arquivo)) {
            return '';
        }
        $dados = @file_get_contents($arquivo);
        if ($dados === false || $dados === '') {
            return '';
        }
        $info = @getimagesize($arquivo);
        $mime = isset($info['mime']) ? $info['mime'] : '';
        if (!in_array($mime, array('image/jpeg', 'image/png', 'image/gif'), true)) {
            return '';
        }
        return 'data:' . $mime . ';base64,' . base64_encode($dados);
    }
}
if (!function_exists('sasRelatorioCss')) {
    function sasRelatorioCss()
    {
        return 'body{font-family:DejaVu Sans,sans-serif;color:#202124}' .
            '#header .report-head,#header>div{border:1px solid #ddd;border-left:5px solid #ea580c;border-bottom:1px solid #ddd;background:#fff}' .
            '#header .report-title{color:#202124;font-weight:bold}' .
            '#header .report-logo{width:155px}#header .report-logo img,#header #imag{width:145px;max-width:145px;max-height:48px;height:auto}' .
            '.report-table thead{display:table-header-group}' .
            '.report-table th,.report-table thead th,#content th,#cabecalhotabela tr:first-child td{background:#202124!important;color:#fff!important;border-bottom:2px solid #ea580c!important;padding:8px 4px}' .
            '.report-table td,#content td{border-bottom:1px solid #e5e7eb}' .
            '.report-table tbody tr:nth-child(even),#content tbody tr:nth-child(even){background:#f5f5f5}' .
            '.report-table tbody tr{page-break-inside:avoid}' .
            '.summary-table,.total-table td,.report-table tfoot td{border-top:2px solid #ea580c;background:#f5f5f5}' .
            '#footer{color:#666;border-top:1px solid #ddd}#footer .page:after{content:counter(page)}' .
            '.marca{opacity:.07}hr{border:0;border-top:1px solid #ddd}' .
            '.receipt-main{border:1px solid #ddd!important;border-left:5px solid #ea580c!important;font-family:DejaVu Sans,sans-serif}.receipt-title{color:#202124}.receipt-footer{background:#f5f5f5!important}';
    }
}
