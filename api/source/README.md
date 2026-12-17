# API do Dose Certa

O backend é uma API PHP que atende a interface em `../..`. A entrada HTTP fica em `api/index.php`; `api/.htaccess` encaminha as rotas para esse arquivo e preserva o cabeçalho `Authorization`. O roteador ativo é o CoffeeCode Router carregado pelo Composer.

## Organização do código

| Pasta | Responsabilidade |
| --- | --- |
| `Controller/` | Recebe parâmetros, autentica e autoriza operações, e produz respostas HTTP |
| `Models/` | Consultas e gravações no MySQL usando PDO |
| `Core/` | Conexão PDO, classe base de Model e operações JWT |
| `Support/` | Helpers globais e validação/armazenamento de uploads |
| `Config/` | URL base, conexão com o banco e chave de assinatura local |

O Composer mapeia o namespace `Source\` para `source/` e carrega `Support/Helpers.php` e `Config/Config.php`. As consultas normalmente passam pelos Controllers e Models, mas alguns controllers legados mantêm seu próprio formato de resposta.

## Instalação e configuração

1. Inicie Apache e MySQL e crie o banco conforme [`data-base/README.md`](../../data-base/README.md).
2. Configure URL e conexão do banco em `source/Config/Config.php`.
3. Se a pasta `vendor/` ou `vendor/autoload.php` não estiver disponível, execute `composer install` dentro de `api/`.
4. A URL base configurada deve corresponder ao endereço pelo qual a aplicação é servida. Em ambiente local, a função `url()` usa a configuração de teste quando o host é `localhost`.

Não registre credenciais nem a chave JWT de produção no controle de versão. A API exige PHP 8.1 conforme `composer.json`, PDO e o driver PDO MySQL.

## Autenticação e perfis

Tokens JWT são enviados no cabeçalho:

```http
Authorization: Bearer <token>
```

| Rota | Acesso e finalidade |
| --- | --- |
| `POST /register` | Cria uma conta comum |
| `POST /login` | Autentica uma conta comum |
| `POST /login-admin` | Autentica uma conta administradora |
| `POST /register-admin` | Cadastra administradores; exige token do proprietário |
| `GET /users/me` | Lê o perfil do usuário comum autenticado |
| `PUT /update` | Atualiza dados do usuário autenticado |
| `PUT /update-admin` | Atualiza dados do administrador autenticado |
| `GET /users/list` | Retorna contagens por perfil, não a lista de dados pessoais |
| `GET /users/administrators` | Lista administradores; exige token de administrador |

Para alterar a senha pelo perfil, envie `current_password` e `new_password`; a nova senha deve ter pelo menos 8 caracteres. O perfil comum também aceita `address`.

### Preparar o primeiro proprietário

Não há senha padrão válida para o administrador de demonstração: o hash no SQL é fictício. Para criar um proprietário local:

1. Cadastre uma conta real pela tela de cadastro ou por `POST /register`.
2. Em um cliente MySQL, promova a conta ativa e associe-a como proprietária:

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

Confirme que `owner_user_id` aponta para a conta correta. Se o banco for de uma versão anterior e não tiver essa coluna, compare sua estrutura com `data-base/dose_certa.sql` e adicione a coluna e a FK antes de executar a associação. Não repita um `ALTER TABLE` já aplicado.

## Recursos da API

As rotas completas são declaradas em `api/index.php`. Os recursos centrais incluem:

- Medicamentos e horários: `/medicamentos`, `/horarios-medicamentos`.
- Doses: `/registros-doses`.
- Receitas e vínculos: `/receitas`, `/receitas-medicamentos`.
- Gastos: `/gastos`.
- Catálogo: `/catalogo-medicamentos`.
- FAQs e categorias: `/faqs`, `/faqs-categories`.

As listas e operações de escrita variam por recurso. Consulte as declarações de rota e validações do Controller correspondente antes de integrar outro cliente. A maioria das respostas inclui `code`, `status`, `message` e `data`; controllers legados podem diferir.

## Upload de fotos e galeria

Envie arquivos com `multipart/form-data`. O cliente deve passar `FormData` e deixar o navegador definir o cabeçalho `Content-Type` e seu boundary.

| Método e rota | Campo/Formato | Permissão |
| --- | --- | --- |
| `POST /users/photo` | `photo` (um arquivo) | Usuário ou administrador; atualiza a conta identificada pelo token |
| `GET /catalogo-medicamentos/{catalogo_id}/imagens` | Sem arquivo | Administrador |
| `POST /catalogo-medicamentos/{catalogo_id}/imagens` | `images[]` (um ou mais arquivos) | Administrador |
| `DELETE /catalogo-medicamentos/{catalogo_id}/imagens/{image_id}` | IDs na rota | Administrador; a imagem precisa pertencer ao item indicado |

Imagens aceitas: JPEG, PNG e WEBP; até 5 MB cada e no máximo 10 arquivos por envio. `Source\Support\Upload` verifica o conteúdo, gera o nome no servidor e grava os arquivos em `uploads/`. Os Controllers persistem apenas o caminho relativo e metadados; a resposta de listagem inclui a URL pública. Falhas de inserção removem os arquivos recém-enviados; ao substituir uma foto, o arquivo antigo só é removido após atualizar o banco.

`api/.user.ini` configura `upload_max_filesize`, `post_max_size` e `max_file_uploads`. Se alterar esses limites, aguarde o PHP/FastCGI recarregar a configuração. O diretório de uploads deve ser gravável pelo processo do servidor web.

## Testes

Não há configuração de PHPUnit nem suíte automatizada no repositório. Use a verificação manual descrita no README principal e teste especialmente autorização, formatos rejeitados, persistência da galeria após recarregar e remoção de uma imagem sem afetar as demais.
