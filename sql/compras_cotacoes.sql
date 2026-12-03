CREATE TABLE IF NOT EXISTS compras_cotacoes (
 id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
 empresa INT NOT NULL,
 solicitacao BIGINT UNSIGNED NOT NULL,
 criado_por INT NOT NULL,
 criado_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 prazo_resposta DATE NULL,
 status ENUM('Aberta','Encerrada','Cancelada') NOT NULL DEFAULT 'Aberta',
 observacao TEXT NULL,
 PRIMARY KEY (id),
 UNIQUE KEY uk_cotacao_solicitacao (solicitacao),
 KEY idx_cotacao_empresa (empresa,status,criado_em),
 CONSTRAINT fk_cotacao_solicitacao FOREIGN KEY (solicitacao) REFERENCES compras_solicitacoes(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS compras_cotacoes_propostas (
 id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
 cotacao BIGINT UNSIGNED NOT NULL,
 fornecedor INT NOT NULL,
 status ENUM('Pendente','Recebida','Selecionada','Descartada') NOT NULL DEFAULT 'Pendente',
 frete DECIMAL(15,2) NOT NULL DEFAULT 0,
 desconto DECIMAL(15,2) NOT NULL DEFAULT 0,
 prazo_entrega_dias INT UNSIGNED NULL,
 condicao_pagamento VARCHAR(255) NULL,
 validade DATE NULL,
 observacao TEXT NULL,
 recebido_em DATETIME NULL,
 PRIMARY KEY (id),
 UNIQUE KEY uk_cotacao_fornecedor (cotacao,fornecedor),
 CONSTRAINT fk_proposta_cotacao FOREIGN KEY (cotacao) REFERENCES compras_cotacoes(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS compras_cotacoes_itens (
 id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
 proposta BIGINT UNSIGNED NOT NULL,
 solicitacao_item BIGINT UNSIGNED NOT NULL,
 valor_unitario DECIMAL(15,4) NOT NULL,
 PRIMARY KEY (id),
 UNIQUE KEY uk_proposta_item (proposta,solicitacao_item),
 KEY idx_cotacao_item (solicitacao_item),
 CONSTRAINT fk_item_proposta FOREIGN KEY (proposta) REFERENCES compras_cotacoes_propostas(id),
 CONSTRAINT fk_item_solicitado FOREIGN KEY (solicitacao_item) REFERENCES compras_solicitacoes_itens(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
