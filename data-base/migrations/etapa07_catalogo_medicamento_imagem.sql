CREATE TABLE IF NOT EXISTS catalogo_medicamento_imagem (
  id_imagem       INT UNSIGNED NOT NULL AUTO_INCREMENT,
  id_catalogo     INT UNSIGNED NOT NULL,
  caminho         VARCHAR(255) NOT NULL,
  texto_alt       VARCHAR(255) NULL,
  ordem           SMALLINT UNSIGNED NOT NULL DEFAULT 0,
  criado_em       DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id_imagem),
  KEY idx_catalogo_imagem_catalogo (id_catalogo),
  CONSTRAINT fk_catalogo_imagem_catalogo FOREIGN KEY (id_catalogo)
    REFERENCES catalogo_medicamento (id_catalogo)
    ON UPDATE CASCADE ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
