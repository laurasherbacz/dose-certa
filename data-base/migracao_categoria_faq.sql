-- Execute uma vez em uma base dose_certa ja existente.
CREATE TABLE categoria_faq (
  id_categoria_faq INT UNSIGNED NOT NULL AUTO_INCREMENT,
  nome             VARCHAR(80) NOT NULL,
  ativo            TINYINT(1) NOT NULL DEFAULT 1,
  PRIMARY KEY (id_categoria_faq),
  UNIQUE KEY uk_categoria_faq_nome (nome)
) ENGINE=InnoDB;

ALTER TABLE faq
  ADD COLUMN id_categoria_faq INT UNSIGNED NULL AFTER id_admin,
  ADD CONSTRAINT fk_faq_categoria FOREIGN KEY (id_categoria_faq)
    REFERENCES categoria_faq (id_categoria_faq)
    ON UPDATE CASCADE ON DELETE SET NULL;
