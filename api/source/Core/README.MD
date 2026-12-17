# Núcleo PHP

`source/Core/` contém utilitários compartilhados pelo backend. Não é o ponto de entrada das rotas HTTP.

| Arquivo | Uso atual |
| --- | --- |
| `Connect.php` | Fornece a conexão PDO reutilizável com o MySQL, usando as constantes carregadas da configuração |
| `Model.php` | Classe base com operações PDO genéricas; Models de domínio também implementam consultas específicas |
| `JWTToken.php` | Assina e valida tokens JWT usados para autenticação |
| `Router.php` | Arquivo legado vazio; não é usado para despachar as rotas atuais |

O fluxo HTTP ativo é `api/.htaccess` → `api/index.php` → CoffeeCode Router (`api/vendor/`) → Controller. O autoload `Source\` do Composer permite que Controllers e Models usem as classes do Core.

`Connect::getInstance()` cria a conexão a partir das opções em `source/Config/Config.php`. `JWTToken` usa a chave configurada e tokens com validade de 90 minutos. Controllers devem validar o perfil e o token antes de operações protegidas.
