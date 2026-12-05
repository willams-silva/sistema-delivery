-- Executar após backup. Nenhuma regra existente é alterada.
CREATE TABLE IF NOT EXISTS categorias_grupos_regras (
  empresa INT NOT NULL,
  categoria INT NOT NULL,
  tipo ENUM('adicional','opcional','proteina') NOT NULL,
  quantidade_minima SMALLINT UNSIGNED NOT NULL DEFAULT 0,
  quantidade_maxima SMALLINT UNSIGNED DEFAULT NULL,
  PRIMARY KEY (empresa, categoria, tipo),
  CONSTRAINT chk_categorias_grupos_limites CHECK (quantidade_maxima IS NULL OR quantidade_maxima >= quantidade_minima)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
-- Ausência de registro: mínimo 0, máximo NULL (sem limite adicional).
-- A aplicação deve preservar limites específicos dos produtos e validar empresa/categoria.
