-- Cadastro independente de matérias-primas por empresa.
-- Executar após backup. Não altera produtos, vínculos ou estoque existentes.
CREATE TABLE IF NOT EXISTS producao_materias_primas (
 id INT UNSIGNED NOT NULL AUTO_INCREMENT,
 empresa INT NOT NULL,
 nome VARCHAR(150) NOT NULL,
 unidade_compra VARCHAR(30) NOT NULL,
 unidade_base ENUM('g','ml','un') NOT NULL,
 quantidade_base_por_compra DECIMAL(18,6) NOT NULL,
 custo_compra DECIMAL(18,6) NOT NULL DEFAULT 0,
 estoque_base DECIMAL(18,6) NOT NULL DEFAULT 0,
 estoque_minimo_base DECIMAL(18,6) NOT NULL DEFAULT 0,
 ativo ENUM('Sim','Não') NOT NULL DEFAULT 'Sim',
 PRIMARY KEY (id),
 UNIQUE KEY uq_materia_empresa_nome (empresa,nome),
 UNIQUE KEY uq_materia_empresa_id (empresa,id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS producao_fichas_materias (
 id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
 empresa INT NOT NULL,
 origem ENUM('produto','adicional','adicional_cat') NOT NULL,
 referencia INT NOT NULL,
 materia_prima INT UNSIGNED NOT NULL,
 quantidade_base DECIMAL(18,6) NOT NULL,
 PRIMARY KEY (id),
 UNIQUE KEY uq_ficha_materia (empresa,origem,referencia,materia_prima),
 KEY idx_materia (empresa,materia_prima),
 CONSTRAINT fk_ficha_materia FOREIGN KEY (empresa,materia_prima)
 REFERENCES producao_materias_primas (empresa,id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
