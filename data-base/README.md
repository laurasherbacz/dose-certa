# Banco de dados

Para criar o banco do zero, execute `dose_certa.sql`.

Para aplicar a galeria de imagens a um banco já existente, execute uma vez:

```text
migrations/etapa07_catalogo_medicamento_imagem.sql
```

Cada imagem do catálogo é armazenada como uma linha em `catalogo_medicamento_imagem`, relacionada a `catalogo_medicamento` por `id_catalogo`. O arquivo fica no sistema de arquivos em `uploads/catalogo-medicamentos/`; a tabela guarda apenas o caminho relativo e os metadados.
