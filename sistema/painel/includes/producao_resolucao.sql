-- Migração manual. Executar após backup. Não ativa estorno nem baixa.
CREATE TABLE IF NOT EXISTS producao_consumos_resolucoes (
 empresa INT NOT NULL,
 origem_venda VARCHAR(30) NOT NULL,
 referencia_venda VARCHAR(100) NOT NULL,
 tipo ENUM('estorno','perda') NOT NULL,
 motivo VARCHAR(255) NOT NULL,
 usuario_id INT NOT NULL,
 criado_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 PRIMARY KEY (empresa, origem_venda, referencia_venda)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
