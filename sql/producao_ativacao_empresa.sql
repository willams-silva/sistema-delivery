-- Configuração por estabelecimento. Nenhuma empresa é ativada por esta migração.
CREATE TABLE IF NOT EXISTS producao_ativacao_empresa (
 empresa INT NOT NULL,
 consumo_delivery TINYINT(1) NOT NULL DEFAULT 0,
 consumo_pdv TINYINT(1) NOT NULL DEFAULT 0,
 resolucao_manual TINYINT(1) NOT NULL DEFAULT 0,
 atualizado_por INT DEFAULT NULL,
 atualizado_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
 PRIMARY KEY (empresa)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
