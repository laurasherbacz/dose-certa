# 📁 api/source/

## O Código-Fonte — Organização MVC

---

### 🎯 Para que serve esta pasta?

A pasta `source/` contém **todo o código-fonte** escrito por nós, organizado seguindo o padrão **MVC**.
Cada subpasta tem uma responsabilidade clara e específica.

---

### 📂 Estrutura desta pasta

```
source/
├── Config/         ← Configurações do sistema (banco, constantes)
├── Controller/     ← Controllers — recebem requisições e retornam respostas
├── Core/           ← Núcleo — classes fundamentais do framework (Router, Connect)
├── Models/         ← Models — representam as tabelas do banco de dados
└── Support/        ← Helpers — funções utilitárias auxiliares
```

---

### 🧩 Como as pastas se relacionam?

```
Requisição HTTP
      ↓
[Core/Router.php]       → Analisa a URL e encontra o Controller certo
      ↓
[Controller/Api.php]    → Executa a lógica de negócio
      ↓
[Models/User.php]       → Consulta/salva dados no banco
      ↓
[Core/Connect.php]      → Fornece a conexão PDO com o banco
      ↓
[Config/Config.php]     → Fornece as credenciais e configurações
      ↓
[Support/Helpers.php]   → Funções auxiliares usadas em qualquer lugar
```

---

### 📖 Conceito: Namespaces em PHP

Cada pasta corresponde a um **namespace** (espaço de nomes) no PHP.
Namespaces organizam as classes e evitam conflitos de nomes.

```php
// A classe User está no namespace source\Models
namespace source\Models;

class User
{
    // ...
}
```

Para usar essa classe em outro arquivo:
```php
use source\Models\User;

$usuario = new User();
```

> 💡 O **Composer** faz o carregamento automático (autoload) das classes baseado nos namespaces.

---

> 📚 Acesse cada subpasta para entender sua responsabilidade em detalhes.

## Rotas de usuário

- `GET /users/list` retorna somente contagens agregadas de usuários comuns e administradores ativos, sem dados das contas.
- `POST /register` cadastra um usuário comum; `POST /login` autentica usuário comum.
- `POST /login-admin` autentica um administrador.
- `PUT /update` atualiza o perfil do usuário autenticado; `PUT /update-admin` atualiza o perfil do administrador autenticado.
- `POST /register-admin` exige Bearer Token do proprietário definido em `admin_setup_state.owner_user_id`.

O banco precisa ter um administrador proprietário ativo definido em `admin_setup_state.owner_user_id`. No script de criação, o administrador de exemplo é associado como proprietário; substitua-o por uma conta com senha válida antes de autenticar. Para bancos existentes, adicione a coluna e associe o proprietário:

```sql
ALTER TABLE admin_setup_state
  ADD COLUMN owner_user_id INT UNSIGNED NULL,
  ADD CONSTRAINT fk_admin_setup_owner
    FOREIGN KEY (owner_user_id) REFERENCES usuario (id_usuario)
    ON UPDATE CASCADE ON DELETE RESTRICT;

UPDATE admin_setup_state
   SET owner_user_id = (
     SELECT id_usuario FROM usuario
      WHERE email = 'email-do-proprietario@exemplo.com'
        AND perfil = 'ADMIN' AND ativo = 1
      LIMIT 1
   )
 WHERE id = 1;
```

Se ainda não houver uma conta de administrador com senha conhecida, crie uma conta pela rota `POST /register` e, usando um cliente SQL com acesso ao banco, promova essa conta e defina-a como proprietária:

```sql
START TRANSACTION;

UPDATE usuario
   SET perfil = 'ADMIN'
 WHERE email = 'email-do-proprietario@exemplo.com'
   AND ativo = 1;

UPDATE admin_setup_state
   SET owner_user_id = (
     SELECT id_usuario FROM usuario
      WHERE email = 'email-do-proprietario@exemplo.com'
        AND perfil = 'ADMIN' AND ativo = 1
      LIMIT 1
   )
 WHERE id = 1;

COMMIT;
```

Confirme que `owner_user_id` não ficou `NULL`; não execute novamente o `ALTER TABLE` se a coluna já existir.

Para testar, autentique o proprietário em `POST /login-admin` e envie o token retornado como `Authorization: Bearer <token>` ao chamar `POST /register-admin`.

## Upload de fotos e imagens

Os endpoints abaixo recebem `multipart/form-data`; o cliente não deve definir manualmente o cabeçalho `Content-Type`.

- `POST /users/photo` exige Bearer Token de usuário comum ou administrador e o campo `photo`. O arquivo substitui a foto da própria conta identificada pelo token; resposta: `data.photo` com a URL pública.
- `GET /catalogo-medicamentos/{catalogo_id}/imagens` exige Bearer Token de administrador e retorna `data[]` com `id_imagem`, `id_catalogo`, `caminho` relativo e `url`.
- `POST /catalogo-medicamentos/{catalogo_id}/imagens` exige Bearer Token de administrador e recebe um ou mais arquivos no campo `images[]`. Retorna os metadados e URLs criados.
- `DELETE /catalogo-medicamentos/{catalogo_id}/imagens/{image_id}` exige Bearer Token de administrador; a imagem precisa pertencer ao item de catálogo informado.

Imagens aceitas: JPEG, PNG e WEBP, até 5 MB por arquivo e no máximo 10 arquivos por envio. O backend valida o conteúdo da imagem, gera nomes aleatórios e armazena os arquivos fora do banco em `uploads/`. `api/.user.ini` configura limites compatíveis; após alterá-lo, aguarde o PHP-FPM/FastCGI recarregar a configuração.

Para bancos existentes, aplique uma vez `data-base/migrations/etapa07_catalogo_medicamento_imagem.sql`. A criação completa do banco (`data-base/dose_certa.sql`) já cria a tabela filha `catalogo_medicamento_imagem`, relacionada a `catalogo_medicamento` por chave estrangeira.
