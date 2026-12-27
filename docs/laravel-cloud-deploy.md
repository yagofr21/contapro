# Deploy no Laravel Cloud — Conta Pro

Guia operacional para publicar o projeto. Conferido com a documentação do Laravel Cloud
em 27/12/2026; preços, regiões e nomes de telas podem mudar.

## 1. Antes de começar

- Conta no Laravel Cloud com cobrança ativa e o repositório no GitHub.
- Workflow `CI` aprovado na `master`, que é a branch de produção.
- Se já existem lançamentos reais em outro banco, faça um backup e planeje a importação
  antes de usar o ambiente novo: a publicação começa com o banco vazio.

## 2. Ambiente

| Item | Escolha |
|---|---|
| Branch | `master` |
| Região | `us-east-1`. São Paulo não aparece na lista de regiões do Cloud |
| PHP | 8.5, a versão usada no CI. O padrão de novos ambientes é 8.6 |
| Octane | Ligar "Use Octane as runtime". Não é preciso definir `OCTANE_SERVER` |
| Banco | Serverless Postgres |
| Scheduler | Ligar. Gera recorrências, parcelas e rendimentos das caixinhas |
| Push to deploy | Desligar, porque a publicação automática não espera o CI |

Não é necessário worker de fila: só a atualização de cotações usa a fila, e ela está
desativada em `config/investment.php`. Valkey também é opcional, pois sessão e cache
podem usar as tabelas já criadas no Postgres.

O disco do ambiente é temporário. Qualquer recurso que grave arquivos precisa de um
bucket de Object Storage e do pacote `league/flysystem-aws-s3-v3`, ainda não instalado.

## 3. Variáveis

Ao anexar o Postgres, o Cloud injeta `DB_CONNECTION`, `DB_HOST`, `DB_PORT`,
`DB_DATABASE`, `DB_USERNAME` e `DB_PASSWORD`. Não as defina manualmente, porque
variáveis próprias substituem as injetadas.

```dotenv
APP_NAME="Conta Pro"
APP_ENV=production
APP_KEY=<gerada com php artisan key:generate --show>
APP_DEBUG=false
APP_URL=https://<endereço do ambiente>
APP_LOCALE=pt_BR
APP_FALLBACK_LOCALE=pt_BR
APP_TIMEZONE=America/Sao_Paulo
APP_MAINTENANCE_DRIVER=cache
APP_MAINTENANCE_STORE=database

SESSION_DRIVER=database
SESSION_SECURE_COOKIE=true
CACHE_STORE=database
QUEUE_CONNECTION=sync
OCTANE_HTTPS=true
LOG_LEVEL=warning

REGISTRATION_ENABLED=false
```

Guarde a `APP_KEY` em local seguro. Trocá-la encerra as sessões e desconecta os widgets
do iPhone, que precisarão ser ativados de novo.

### E-mail

A recuperação de senha depende de e-mail. O pacote `resend/resend-php` já está instalado.
Anexe a integração do Resend no Cloud, que injeta `MAIL_MAILER`, `RESEND_API_KEY`,
`MAIL_FROM_ADDRESS` e `MAIL_FROM_NAME`, ou defina essas variáveis manualmente. O domínio
do remetente precisa estar verificado no Resend.

## 4. Build e deploy

Comandos de build:

```bash
composer install --no-dev --prefer-dist --optimize-autoloader --no-interaction
npm ci
npm run build
php artisan optimize
```

Comando de deploy:

```bash
php artisan migrate --force
```

Não inclua `market-data:sync`: com as cotações desativadas, ele termina com erro.

## 5. Primeira publicação

1. Publique e confira `/up` (aplicação) e `/ready` (banco e cache).
2. Cadastre o catálogo de bancos:

   ```bash
   php artisan db:seed --class=BankSeeder --force
   ```

   Nunca rode `db:seed` sem `--class` em produção: ele cria uma conta de demonstração
   com senha conhecida.
3. Defina `REGISTRATION_ENABLED=true`, publique, crie sua conta em `/register`, volte para
   `false` e publique de novo. Confirme que `/register` responde 404.
4. Teste a recuperação de senha com um e-mail real.
5. No Safari do iPhone, entre no endereço publicado e ative o widget em
   **Perfil > Widgets do iPhone**.

## 6. Validação

```bash
php artisan about
php artisan migrate:status
php artisan schedule:list
php artisan config:show auth.registration_enabled
```

Confira também cookies com `Secure`, `HttpOnly` e `SameSite=Lax`, os headers de segurança
e o período de recuperação (PITR) escolhido para o Postgres.

## 7. Custos

O plano Starter custa US$ 5 por mês e inclui US$ 5 em créditos de uso. Computação e banco
são cobrados pelo consumo. O ambiente pode hibernar sem acessos, mas o widget, o
Scheduler e as consultas ao cache no banco o acordam ao longo do dia. Acompanhe o uso nas
primeiras semanas.

## 8. Rollback

Volte para uma publicação anterior pelo console. Isso não desfaz migrations: revise as
destrutivas e confirme o ponto de recuperação do banco antes de publicar.

## 9. Se as cotações forem reativadas

Anexe Valkey, use `QUEUE_CONNECTION=redis`, configure `BRAPI_TOKEN` e
`BRAPI_REQUESTS_PER_MINUTE` e crie um worker que não hiberne:

```bash
php artisan queue:work redis --queue=default --sleep=3 --tries=25 --timeout=60
```

## Referências

- [Guia para Laravel](https://laravel.com/cloud/docs/deploy-guides/laravel)
- [Ambientes](https://laravel.com/cloud/docs/environments)
- [Scheduler](https://laravel.com/cloud/docs/scheduled-tasks)
- [Preços](https://laravel.com/cloud/docs/pricing)
- [E-mail](https://laravel.com/cloud/docs/resources/email)
