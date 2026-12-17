# Dose Certa

Aplicação web para organizar o uso de medicamentos. Pessoas usuárias podem manter seus medicamentos, horários, doses, receitas, gastos e perfil; administradores mantêm o catálogo e o conteúdo de FAQ.

## Funcionalidades implementadas

- Cadastro e autenticação separados para usuários e administradores.
- Área do usuário: medicamentos e horários, registro diário de doses, receitas, gastos e perfil.
- Foto de perfil para usuário e administrador.
- Área administrativa: painel, catálogo de medicamentos, galeria de imagens do catálogo, FAQs, categorias de FAQ e perfil.
- Cadastro de outros administradores pelo proprietário da conta.
- A API e o banco incluem compartilhamento de acesso com cuidadores.

As páginas públicas (`index.html`, `sobre.html`, `contato.html`, `faq.html`, `cadastro.html` e `login.html`) apresentam o serviço e os formulários de entrada. O backend fica em `api/`; a interface usa JavaScript sem framework de aplicação.

## Estrutura

```text
.
├── index.html, cadastro.html, login.html, sobre.html, contato.html, faq.html
├── app/                  Telas autenticadas de usuário
├── admin/                Telas autenticadas de administração
├── css/                  Estilos
├── js/                   Cliente HTTP e lógica das telas
├── api/
│   ├── index.php         Rotas HTTP
│   ├── source/           Controllers, Models, Core, Config e Support
│   └── vendor/           Dependências Composer
└── data-base/            Esquema, dados de exemplo e migrações
```

## Tecnologias

- HTML, CSS e JavaScript.
- Bootstrap 5.3 carregado por CDN.
- PHP 8.1 (versão declarada em `api/composer.json`), PDO e MySQL.
- CoffeeCode Router e Firebase JWT, instalados pelo Composer.

## Executar localmente

1. Coloque o projeto dentro da raiz pública do Apache (por exemplo, `www` do WAMP) e inicie Apache e MySQL.
2. Crie o banco importando [`data-base/dose_certa.sql`](data-base/dose_certa.sql). **Esse script apaga e recria o banco `dose_certa`; não o execute sobre um banco com dados que deseja preservar.**
3. Configure URL e conexão MySQL em `api/source/Config/Config.php`. Não publique credenciais ou uma chave JWT de produção.
4. Se `api/vendor/autoload.php` não existir, execute `composer install` dentro de `api/`.
5. Acesse `http://localhost/dose-certa/` pelo Apache. Não abra a aplicação usando `file://`.

Para um banco já existente, aplique apenas as migrações necessárias; não importe o script completo de criação. Consulte [`data-base/README.md`](data-base/README.md).

### Primeira conta administrativa

O banco inclui dados de exemplo, mas os hashes de senha do administrador de exemplo são fictícios e não representam uma senha de login. Crie uma conta pela tela de cadastro, promova-a a administradora e defina-a como proprietária conforme o procedimento em [`api/source/README.md`](api/source/README.md). O proprietário é necessário para cadastrar outros administradores.

## API

As rotas são publicadas sob `/api`. As operações protegidas recebem `Authorization: Bearer <token>`. O cliente HTTP compartilhado e o fluxo de sessão estão em `js/main.js`.

| Grupo | Exemplos de operações |
| --- | --- |
| Contas e perfis | `POST /register`, `POST /login`, `POST /login-admin`, `GET /users/me`, `PUT /update`, `PUT /update-admin` |
| Medicamentos e rotina | `/medicamentos`, `/horarios-medicamentos`, `/registros-doses` |
| Receitas e gastos | `/receitas`, `/receitas-medicamentos`, `/gastos` |
| Administração | `/catalogo-medicamentos`, `/faqs`, `/faqs-categories`, `/users/administrators` |
| Imagens | `POST /users/photo` e `/catalogo-medicamentos/{id}/imagens` |

O contrato, os métodos e as permissões das rotas de perfil e imagem estão detalhados em [`api/source/README.md`](api/source/README.md). Algumas rotas de exercícios também existem em `api/index.php`; a tabela acima resume os recursos centrais do Dose Certa.

## Banco e arquivos enviados

`data-base/dose_certa.sql` cria as tabelas de usuários, medicamentos, horários, doses, receitas, gastos, compartilhamentos, FAQs e mensagens de contato, além das views e dados de exemplo. A galeria usa a tabela filha `catalogo_medicamento_imagem`, com relação 1:N com `catalogo_medicamento`.

As imagens ficam no sistema de arquivos em `uploads/`; o banco guarda seus caminhos relativos e metadados. O backend aceita JPEG, PNG e WEBP, até 5 MB por imagem. Os limites do PHP estão em `api/.user.ini`.

## Verificação

Não há suíte de testes automatizados configurada no repositório. Para uma verificação manual, use uma conta local:

1. Cadastre uma conta comum, entre e confirme o carregamento e a atualização do perfil.
2. Envie uma foto de perfil e confirme que ela permanece visível após recarregar.
3. Crie/edite medicamentos, horários, receitas e gastos; confirme que os dados permanecem após recarregar.
4. Entre como administradora proprietária; teste catálogo, imagens, FAQs e perfil.
5. Envie duas imagens a um item do catálogo, recarregue a galeria, remova uma e confirme que a outra permanece.
6. Confirme que uma sessão ausente ou de perfil diferente não acessa operações protegidas.

## Documentação por área

- [API e autenticação](api/source/README.md)
- [Núcleo PHP](api/source/Core/README.MD)
- [Configuração](api/source/Config/README.md)
- [Banco de dados e migrações](data-base/README.md)
