# Docker

Este projeto agora pode rodar com todos os servicos principais em containers:

- `web`: Nginx
- `app`: PHP-FPM / Laravel
- `queue`: worker da fila
- `scheduler`: scheduler do Laravel
- `vite`: Vite com HMR
- `db`: PostgreSQL
- `redis`: cache, fila e sessoes
- `chrome`: navegador headless remoto para screenshots futuras

## Subindo o ambiente

```bash
docker compose up --build
```

O `init` roda automaticamente antes dos servicos Laravel para sincronizar `vendor` e `node_modules` quando `composer.lock` ou `package-lock.json` mudarem.

Se quiser customizar portas ou credenciais sem mexer no `.env` principal da aplicacao, copie `.env.docker.example` para `.env.docker` e rode:

```bash
docker compose --env-file .env.docker up --build
```

## Enderecos

- Aplicacao: `http://localhost:8080`
- Vite: `http://localhost:5173`
- PostgreSQL: `localhost:54321`
- Redis: `localhost:63790`
- Browser remoto: `localhost:9222`

## Comandos uteis

```bash
docker compose exec app php artisan migrate --seed
docker compose exec app php artisan test
docker compose exec app php artisan queue:monitor redis:default
docker compose run --rm init
```

## Variaveis importantes

O ambiente Docker sobrescreve apenas a infraestrutura principal da aplicacao:

- `DB_CONNECTION=pgsql`
- `DB_HOST=db`
- `QUEUE_CONNECTION=redis`
- `CACHE_STORE=redis`
- `SESSION_DRIVER=redis`
- `REDIS_HOST=redis`

Seu `.env` atual pode continuar sendo usado fora do Docker.

As portas expostas podem ser alteradas com:

- `FORWARD_WEB_PORT`
- `FORWARD_VITE_PORT`
- `FORWARD_DB_PORT`
- `FORWARD_REDIS_PORT`
- `FORWARD_CHROME_PORT`

Se `8080` ou `5173` ja estiverem em uso no host, ajuste esses valores no `.env.docker`.

## Integracao futura com screenshots

Para os jobs de screenshot, a stack ja deixa um browser remoto disponivel em:

- Host interno: `chrome`
- Porta interna: `3000`

Quando a implementacao de screenshots entrar no projeto, a configuracao do Browsershot pode usar `setRemoteInstance('chrome', 3000)`.

## Monitoramento local a partir do container

Quando um monitor precisar acessar um servico rodando na sua maquina host, evite `127.0.0.1`. Dentro do Docker, prefira:

```text
http://host.docker.internal:8000
```

O `docker-compose.yml` ja adiciona esse hostname para `app`, `queue` e `scheduler`.
