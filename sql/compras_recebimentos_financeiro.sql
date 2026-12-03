CREATE TABLE IF NOT EXISTS compras_recebimentos_financeiro (
 recebimento BIGINT UNSIGNED NOT NULL,
 empresa INT NOT NULL,
 pagar_id BIGINT UNSIGNED NULL,
 valor DECIMAL(18,2) NOT NULL,
 criado_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 PRIMARY KEY(recebimento),
 UNIQUE KEY uk_receb_pagar(pagar_id),
 KEY idx_receb_fin_empresa(empresa),
 FOREIGN KEY(recebimento) REFERENCES compras_recebimentos(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
