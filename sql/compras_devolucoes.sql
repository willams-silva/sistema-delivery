CREATE TABLE IF NOT EXISTS compras_devolucoes (
 id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
 empresa INT NOT NULL,
 recebimento BIGINT UNSIGNED NOT NULL,
 solicitado_por INT NOT NULL,
 solicitado_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 motivo TEXT NOT NULL,
 documento VARCHAR(100) NULL,
 status ENUM('Pendente','Efetivada','Cancelada') NOT NULL DEFAULT 'Pendente',
 decidido_por INT NULL,
 decidido_em DATETIME NULL,
 PRIMARY KEY(id),
 KEY idx_dev_empresa(empresa,status),
 KEY idx_dev_recebimento(recebimento),
 FOREIGN KEY(recebimento) REFERENCES compras_recebimentos(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS compras_devolucoes_itens (
 id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
 devolucao BIGINT UNSIGNED NOT NULL,
 recebimento_item BIGINT UNSIGNED NOT NULL,
 quantidade DECIMAL(15,3) NOT NULL,
 PRIMARY KEY(id),
 UNIQUE KEY uk_dev_item(devolucao,recebimento_item),
 KEY idx_dev_receb_item(recebimento_item),
 FOREIGN KEY(devolucao) REFERENCES compras_devolucoes(id),
 FOREIGN KEY(recebimento_item) REFERENCES compras_recebimentos_itens(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
