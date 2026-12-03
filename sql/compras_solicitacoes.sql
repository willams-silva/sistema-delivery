CREATE TABLE IF NOT EXISTS compras_solicitacoes (
 id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
 empresa INT NOT NULL,
 solicitante INT NOT NULL,
 prioridade ENUM('Baixa','Normal','Alta','Urgente') NOT NULL DEFAULT 'Normal',
 status ENUM('Pendente','Aprovada','Rejeitada','Cancelada') NOT NULL DEFAULT 'Pendente',
 observacao TEXT NULL,
 criado_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 decidido_por INT NULL,
 decidido_em DATETIME NULL,
 motivo_decisao TEXT NULL,
 PRIMARY KEY (id),
 KEY idx_empresa_status (empresa,status,criado_em)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS compras_solicitacoes_itens (
 id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
 solicitacao BIGINT UNSIGNED NOT NULL,
 produto INT NOT NULL,
 quantidade DECIMAL(15,3) NOT NULL,
 unidade VARCHAR(30) NOT NULL,
 PRIMARY KEY (id),
 UNIQUE KEY uk_solicitacao_produto (solicitacao,produto),
 CONSTRAINT fk_compras_solicitacao FOREIGN KEY (solicitacao) REFERENCES compras_solicitacoes(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
