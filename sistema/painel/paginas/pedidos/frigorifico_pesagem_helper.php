<?php
// Pure calculation only. No order, payment or stock mutation.
function bc_frigo_pesagem(string $unidade, string $quantidade, int $precoCentavos): array {
    if (!in_array($unidade, ['KG','UN'], true) || $precoCentavos <= 0 || $precoCentavos > 99999999) {
        throw new InvalidArgumentException('Unidade ou preço inválido.');
    }
    $quantidade = str_replace(',', '.', trim($quantidade));
    if (!preg_match('/^([0-9]{1,3})(?:\.([0-9]{1,3}))?$/D', $quantidade, $m)) {
        throw new InvalidArgumentException('Informe uma quantidade válida.');
    }
    $mil = (int)$m[1] * 1000 + (int)str_pad($m[2] ?? '', 3, '0');
    if ($mil <= 0 || ($unidade === 'UN' && $mil % 1000 !== 0)) {
        throw new InvalidArgumentException('Quantidade incompatível com a unidade.');
    }
    $total = intdiv($mil * $precoCentavos + 500, 1000);
    return ['quantidade_mil'=>$mil, 'total_centavos'=>$total];
}
