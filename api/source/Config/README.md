# Configuração da API

A configuração carregada pelo Composer fica em `source/Config/Config.php`. Ela define:

- `CONF_URL_BASE`: URL base da aplicação e emissor usado nos tokens JWT.
- `CONF_URL_TEST`: URL usada pela função `url()` em desenvolvimento local.
- `CONF_DB_HOST`, `CONF_DB_PORT`, `CONF_DB_NAME`, `CONF_DB_USER` e `CONF_DB_PASS`: conexão MySQL usada por `Core/Connect.php`.
- `JWT_SECRET_KEY`: chave usada por `Core/JWTToken.php` para assinar e validar tokens.

Use valores compatíveis com o endereço local do Apache e com o banco criado a partir de `data-base/dose_certa.sql`. A função `url()` em `Support/Helpers.php` seleciona a URL de teste quando `HTTP_HOST` é `localhost`.

Não copie valores de produção para documentação, não compartilhe credenciais e não use uma chave JWT de desenvolvimento em produção. A configuração atual é carregada como arquivo PHP pelo autoload do Composer; não há leitura automática de arquivo `.env`.

Dependências PHP e o autoload estão definidos em `api/composer.json`. Se `api/vendor/autoload.php` estiver ausente, execute `composer install` no diretório `api/`.
