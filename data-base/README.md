# Banco de dados

## Criar do zero

Importe `dose_certa.sql` pelo MySQL ou phpMyAdmin. **O script começa com `DROP DATABASE IF EXISTS dose_certa` e apaga o banco existente com esse nome.** Faça backup antes de usá-lo em um ambiente com dados.

O esquema usa InnoDB, `utf8mb4` e chaves estrangeiras. As principais tabelas são:

| Tabela | Finalidade |
| --- | --- |
| `usuario`, `admin_setup_state` | Contas, perfis e proprietário administrativo |
| `categoria_medicamento`, `catalogo_medicamento` | Categorias e catálogo mantidos pela administração |
| `catalogo_medicamento_imagem` | Uma linha por imagem do catálogo; FK 1:N para `catalogo_medicamento` |
| `medicamento`, `horario_medicamento`, `registro_dose` | Tratamentos pessoais, horários e histórico de doses |
| `receita`, `receita_medicamento` | Receitas e medicamentos relacionados |
| `gasto` | Compras e valores associados a medicamentos |
| `compartilhamento_acesso` | Acesso compartilhado com cuidadores |
| `categoria_faq`, `faq` | Categorias e conteúdo de FAQ |
| `mensagem_contato` | Mensagens recebidas pelo formulário de contato |

O script também insere dados de demonstração e cria views para consultas usadas pelos painéis. Os hashes de senha dos usuários de exemplo são marcadores fictícios; não use essas contas como credenciais.

## Atualizar um banco existente

Aplique a migração da galeria uma vez:

```text
migrations/etapa07_catalogo_medicamento_imagem.sql
```

Ela cria `catalogo_medicamento_imagem` com uma chave estrangeira para `catalogo_medicamento`. A migração é idempotente (`IF NOT EXISTS`).

## Arquivos de imagem

O banco guarda apenas o caminho relativo, texto alternativo, ordem e data de cadastro. O conteúdo é gravado em `uploads/catalogo-medicamentos/`; fotos de perfil ficam em `uploads/users/`. O diretório `uploads/` deve ser gravável pelo PHP e não deve conter arquivos enviados com seus nomes originais.

Consulte [API e uploads](../api/source/README.md) para os endpoints e limites aceitos.
