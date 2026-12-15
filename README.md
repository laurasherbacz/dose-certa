# Dose Certa - Sistema para Controle de Medicamentos

Front-end (layout) do sistema **Dose Certa**, desenvolvido no curso de Desenvolvimento Front-end (Bolsa Futuro Digital).

## Visão geral
Ajuda pessoas que usam medicamentos regularmente a organizar seus tratamentos: cadastro de medicamentos, dosagens, horários e duração, lembretes, controle de estoque, gastos e renovação de receitas, com interface simples e acessível e possibilidade de acompanhamento por familiares ou cuidadores.

## Público-alvo
- **Adultos/jovens** com tratamentos contínuos.
- **Idosos**, com interface acessível e acompanhamento por familiares ou cuidadores autorizados.

## Funcionalidades previstas
Cadastrar, editar e excluir medicamentos; visualizar lembretes; registrar doses; controlar estoque, gastos e receitas; compartilhar acesso; consultar histórico.

## Estrutura do projeto
- **Área pública:** `index.html` (Home), `sobre.html`, `contato.html`, `faq.html`, `cadastro.html`, `login.html`
- **Área da aplicação** (`app/`): medicamentos, horários, receitas, gastos e painel integrados; perfil ainda é demonstrativo
- **Área administrativa** (`admin/`): dashboard, catálogo de medicamentos, FAQs/categorias e perfil integrados à API
- `css/style.css` (tema verde) e `js/main.js` (sessão, cliente HTTP e validação de formulários)

## Tecnologias
HTML5, CSS3, JavaScript, Bootstrap 5.3 (via CDN), PHP e MySQL.

## Como executar
1. Inicie Apache e MySQL pelo WAMP.
2. Importe `data-base/dose_certa.sql` somente para criar um banco novo: esse arquivo começa removendo e recriando `dose_certa`.
3. Confira a URL e as credenciais do banco em `api/source/Config/config.php`.
4. Acesse o site pelo Apache, por exemplo `http://localhost/dose-certa/cadastro.html`; não abra as páginas diretamente como `file://`.

## Integração e autenticação

O cadastro comum usa `POST /api/register`; o login de usuário usa `POST /api/login` e o administrativo usa `POST /api/login-admin`. A API também oferece `POST /api/register-admin`, protegido pelo proprietário cadastrado no banco. Um login bem-sucedido retorna o token em `data.token`, armazenado em `localStorage` pela sessão compartilhada. As páginas de `app/` e `admin/` exigem uma sessão do perfil correspondente; sair limpa a sessão. A API continua responsável por validar o token e a autorização.

| Recurso | Listagem | Cadastro | Edição | Exclusão |
| --- | --- | --- | --- | --- |
| Medicamentos | `GET /api/medicamentos/list` | `POST /api/medicamentos/` | `PUT /api/medicamentos/{id}` | `DELETE /api/medicamentos/{id}` |
| Horários | `GET /api/horarios-medicamentos/list` | `POST /api/horarios-medicamentos/` | `PUT /api/horarios-medicamentos/{id}` | `DELETE /api/horarios-medicamentos/{id}` |
| Receitas | `GET /api/receitas/list` | `POST /api/receitas/` | `PUT /api/receitas/{id}` | `DELETE /api/receitas/{id}` |
| Gastos | `GET /api/gastos/list` | `POST /api/gastos/` | `PUT /api/gastos/{id}` | `DELETE /api/gastos/{id}` |
| Catálogo administrativo | `GET /api/catalogo-medicamentos/list` | `POST /api/catalogo-medicamentos/` | `PUT /api/catalogo-medicamentos/{id}` | `DELETE /api/catalogo-medicamentos/{id}` |
| FAQs administrativas | `GET /api/faqs/list` | `POST /api/faqs/insert` | `PUT /api/faqs/update/{faqId}` | `DELETE /api/faqs/{faqId}` |
| Categorias de FAQ | `GET /api/faqs-categories/list` | `POST /api/faqs-categories/create` | `PUT /api/faqs-categories/update/{categoryId}` | `DELETE /api/faqs-categories/{categoryId}` |

As telas de medicamentos, horários, receitas e gastos usam essas rotas e enviam `Authorization: Bearer <token>`. As telas administrativas também enviam o token e carregam indicadores, catálogo, FAQs, categorias e perfil da API. Na listagem de FAQs, usuários públicos recebem somente as perguntas publicadas; a sessão administrativa também recebe os rascunhos para edição. O catálogo usa as categorias retornadas junto aos itens existentes. O perfil é atualizado por `PUT /api/update-admin`; o cadastro de outro administrador usa `POST /api/register-admin` e continua autorizado exclusivamente pelo backend para o proprietário. A contagem do dashboard vem de `GET /api/users/list`; não há listagem de dados pessoais dos usuários ou mensagens de contato nessa API. As operações de escrita do catálogo e das FAQs usam `application/x-www-form-urlencoded`, formato lido pelo roteador PHP; a atualização do perfil e o login usam JSON.

As operações de escrita da área comum também usam `application/x-www-form-urlencoded`; a lista vazia de medicamentos de uma receita é enviada para permitir remover vínculos ao editar. O painel gera os registros de dose do dia por `POST /api/registros-doses/gerar/{id_titular}/{data_prevista}`, lê os registros com `GET /api/registros-doses/{id_titular}/{data_prevista}` e marca uma dose como tomada com `PUT /api/registros-doses/{id_registro}`. Os indicadores do painel comum vêm das listas de medicamentos, receitas e gastos; receitas vencidas ou com validade nos próximos sete dias aparecem para renovação. Respostas de erro da API e falhas de conexão são exibidas; telas ainda não integradas mostram um aviso de dados demonstrativos.

### Roteiro de verificação manual

| Verificação | Ação | Resultado esperado |
| --- | --- | --- |
| Cadastro | Enviar nome, e-mail e senha em `cadastro.html` | API responde `201`; mensagem orienta fazer login |
| Login | Enviar credenciais válidas em `login.html` | Token salvo e navegação ao painel |
| Proteção | Abrir uma página de `app/` sem sessão | Redirecionamento para login |
| Medicamentos/horários/receitas | Criar, listar, editar e excluir em suas telas | Alterações persistem após recarregar; erros não exibem sucesso |
| Gastos | Criar, listar, editar e excluir compras; consultar totais do mês atual e anterior | Gastos e totais correspondem aos registros do usuário |
| Painel | Abrir o painel e marcar uma dose pendente como tomada | Indicadores e doses correspondem à API; status permanece atualizado |
| Área administrativa | Abrir dashboard, catálogo, FAQs e perfil com uma sessão admin | Indicadores carregam da API; catálogo e FAQs permitem cadastrar, editar e inativar/excluir; perfil permite atualizar dados |
| Cadastro de administrador | Enviar o formulário no perfil com a conta proprietária | API cria o administrador; outros perfis recebem erro de autorização sem exibir sucesso |
| Logout | Usar “Sair” em uma página protegida | Sessão removida e retorno ao login |

O roteiro requer o Apache, o MySQL e uma conta de teste. Resultados simulados não são usados pela aplicação.

### Evidências obtidas nesta integração

| Teste | Evidência | Resultado |
| --- | --- | --- |
| Login com credenciais inválidas | Requisição real a `POST /api/login` pelo navegador | API respondeu `401`; a mensagem de credenciais inválidas apareceu no formulário |
| Proteção da tela | Abertura real de `app/medicamentos.html` sem sessão | Redirecionamento para `login.html` |
| Proteção da API | `GET /api/medicamentos/list` sem token | API respondeu `401` com `data: null` |
| Cadastro, login válido e logout | Fluxo visual com respostas de API interceptadas no navegador | Formulário de cadastro mostrou confirmação; login salvou a sessão e logout removeu os dados |
| Operações nas telas integradas | Fluxo visual com respostas de API interceptadas no navegador | Formulários e feedbacks foram exercitados; persistência em gastos e no painel deve ser verificada com a API e o MySQL locais |

As interceptações da tabela foram apenas testes do navegador e não estão no código do produto. O fluxo CRUD persistente deve ser validado com uma conta de teste e o banco local configurado.
