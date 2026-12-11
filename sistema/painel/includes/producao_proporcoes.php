<?php
/**
 * Calculador puro para simulação de tapiocas da Rainha.
 * Recebe fichas explicitamente classificadas; não consulta nem altera estoque.
 * Base deve ser idêntica em todas as fichas; divergências exigem revisão.
 * Quantidades de extras e proteínas são tratadas separadamente.
 */
function calcularProporcoesTapiocaRainha(array $fichas, float $quantidade): array
{
    $n = count($fichas);
    if ($n < 1 || $n > 3 || !is_finite($quantidade) || $quantidade <= 0) {
        throw new InvalidArgumentException('Quantidade ou número de sabores inválido.');
    }
    $base = null;
    $recheios = [];
    foreach ($fichas as $ficha) {
        $atual = [];
        if (!$ficha) throw new RuntimeException('Sabor sem ficha técnica.');
        foreach ($ficha as $linha) {
            $id = filter_var($linha['materia_prima'] ?? null, FILTER_VALIDATE_INT);
            $q = $linha['quantidade_base'] ?? null;
            $papel = $linha['papel_consumo'] ?? '';
            if (!$id || $id < 1 || !is_numeric($q) || !is_finite((float)$q) || (float)$q <= 0 ||
                !in_array($papel, ['base', 'recheio'], true)) {
                throw new RuntimeException('Insumo sem classificação ou quantidade válida.');
            }
            if ($papel === 'base') {
                $atual[$id] = ($atual[$id] ?? 0.0) + (float)$q;
            } else {
                $recheios[$id] = ($recheios[$id] ?? 0.0) + (float)$q / $n;
            }
        }
        if (!$atual) throw new RuntimeException('Ficha sem base classificada.');
        ksort($atual);
        if ($base === null) $base = $atual;
        elseif ($base !== $atual) throw new RuntimeException('Bases divergentes entre sabores.');
    }
    $totais = $base;
    foreach ($recheios as $id => $q) $totais[$id] = ($totais[$id] ?? 0.0) + $q;
    ksort($totais);
    $resultado = [];
    foreach ($totais as $id => $q) {
        $resultado[] = ['materia_prima' => $id, 'quantidade_base' => round($q * $quantidade, 6)];
    }
    return $resultado;
}
