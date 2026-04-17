# Check Status Pages 

> Plataforma de monitoramento HTTP para portais públicos e institucionais — verifica rotas em lote, registra histórico detalhado e captura screenshots automáticos em falha.

![PHP](https://img.shields.io/badge/PHP-8.3-777BB4?logo=php&logoColor=white)
![Laravel](https://img.shields.io/badge/Laravel-13-FF2D20?logo=laravel&logoColor=white)
![Livewire](https://img.shields.io/badge/Livewire-4-4E56A6?logo=livewire&logoColor=white)
![Tailwind CSS](https://img.shields.io/badge/TailwindCSS-4-06B6D4?logo=tailwindcss&logoColor=white)
![PostgreSQL](https://img.shields.io/badge/PostgreSQL-17-336791?logo=postgresql&logoColor=white)
![Docker](https://img.shields.io/badge/Docker-Compose-2496ED?logo=docker&logoColor=white)
![Pest](https://img.shields.io/badge/Tested%20with-Pest%204-brightgreen)

---

## Visão geral

O **Check Status Pages ** foi criado para verificar periodicamente se as rotas de portais públicos estão respondendo corretamente. A aplicação organiza os portais por sistema, entidade e rota — e então executa monitoramentos HTTP em lote, de forma assíncrona, manual ou agendada.

**Exemplo de uso:**

| Conceito | Exemplo |
|---|---|
| Sistema | Portal Executivo |
| Entidade | Prefeitura de Sorocaba |
| URL base | `https://www.sorocaba.sp.gov.br` |
| Rota | `/transparencia` |
| URL testada | `https://www.sorocaba.sp.gov.br/transparencia` |

---

## Funcionalidades

### Catálogo
- Cadastro de **Sistemas** (agrupadores de rotas e entidades)
- Cadastro de **Rotas** (`name` + `path`) por sistema
- Cadastro de **Entidades** com URL base de produção
- Importação de rotas via `rotas.json`

### Monitoramento
- Configuração de **Monitores** por entidade
- Modo **produção** (usa URL da entidade) e **local** (URL customizável por monitor)
- Agendamento **manual** ou **recorrente** com intervalo configurável (1 min a 1 dia)
- Seleção parcial de rotas por monitor (many-to-many; vazio = todas)
- **Timeout** configurável por monitor (1–120s)
- Faixa de **status HTTP esperada** configurável (`expected_status_from` / `expected_status_to`)
- **Delay entre requisições** configurável (0–5000 ms)
- **Screenshot automático** em falha via Browserless (Chrome headless)

### Execução assíncrona
- Disparo via `StartMonitorRunJob` → `Bus::batch()` com um `CheckMonitorRouteJob` por rota
- Consolidação automática ao término do lote via `FinalizeMonitorRunJob`
- Tratamento amigável de erros: `timeout`, `dns_error`, `ssl_error`, `connection_failed`, `unexpected_error`
- Status de execução: `pending` → `running` → `completed` / `partial` / `failed`

### Dashboard e histórico
- **5 cards de resumo**: monitores ativos, taxa de sucesso (30d), tempo médio de resposta, rotas cadastradas, verificações do dia
- **Distribuição HTTP (30d)**: barra segmentada 2xx / 3xx / 4xx / 5xx / Erro
- **Status por monitor**: badge do último run, sparkline SVG das últimas 10 execuções
- **Uptime por monitor (30d)** e **erros mais frequentes**
- **Rotas mais lentas** e **atividade recente**
- **Próximas execuções (24h)** para monitores recorrentes
- Histórico detalhado por execução e por rota (URL testada, HTTP code, tempo, URL final, erro)

---

## Stack

| Camada | Tecnologia |
|---|---|
| Backend | PHP 8.3 / Laravel 13 |
| Frontend reativo | Livewire 4 + Flux UI 2 |
| Estilização | Tailwind CSS 4 |
| Autenticação | Laravel Fortify (2FA, email verification) |
| Banco de dados | PostgreSQL 17 |
| Cache / Sessão / Fila | Redis 7 |
| Processamento assíncrono | Laravel Queue + Bus Batch |
| Agendamento | Laravel Scheduler |
| Browser headless | Browserless (Chrome REST API) |
| Containerização | Docker Compose |
| Testes | Pest 4 + RefreshDatabase |

---

## Arquitetura

```
┌─────────────────────────────────────────────┐
│                  Catálogo                   │
│  Sistema → Rota            Entidade         │
└───────────────────┬─────────────────────────┘
                    │
┌───────────────────▼─────────────────────────┐
│           Configuração de monitor           │
│  Monitor (modo, intervalo, timeout, rotas)  │
└───────────────────┬─────────────────────────┘
                    │ manual / scheduler
┌───────────────────▼─────────────────────────┐
│               Execução (Jobs)               │
│  StartMonitorRunJob                         │
│    └─ Bus::batch(CheckMonitorRouteJob × N)  │
│         └─ [falha] CaptureScreenshotJob     │
│    └─ finally: FinalizeMonitorRunJob        │
└───────────────────┬─────────────────────────┘
                    │
┌───────────────────▼─────────────────────────┐
│                 Histórico                   │
│  MonitorRun → MonitorResult (por rota)      │
└─────────────────────────────────────────────┘
```

### Modelo de dados

```
System ──< SystemRoute
System ──< Entity ──< Monitor ──< MonitorRun ──< MonitorResult
                      Monitor >──< SystemRoute   (monitor_system_route)
```

**Cascade delete:** excluir um `System` remove rotas e entidades; excluir uma `Entity` remove seus monitores; excluir um `Monitor` remove todo o histórico associado.

---

## Começando

### Pré-requisitos

- PHP 8.3+, Composer, Node.js
- PostgreSQL **ou** Docker

---

### Opção 1 — Desenvolvimento local (SQLite / PostgreSQL)

```bash
# 1. Instalar dependências
composer install
npm install

# 2. Configurar ambiente
cp .env.example .env
php artisan key:generate

# 3. Migrar e popular banco
php artisan migrate --seed

# 4. Subir a aplicação (Laravel + fila + Vite + logs)
composer dev
```

Em um segundo terminal, suba o scheduler para monitoramentos recorrentes:

```bash
php artisan schedule:work
```

Acesse: **http://127.0.0.1:8000**

> **Credenciais padrão:** `test@example.com` / `password`

---

### Opção 2 — Docker (recomendado para produção)

```bash
# 1. Copiar e ajustar variáveis Docker (portas, credenciais)
cp .env.docker.example .env.docker

# 2. Subir os containers
docker compose --env-file .env.docker up --build -d

# 3. Migrar e popular banco
docker compose exec app php artisan migrate --seed
```

Acesse: **http://localhost:8080** (ou a porta definida em `.env.docker`)

> Consulte [docs/docker.md](docs/docker.md) para configurações avançadas.

---

### Serviços Docker

| Serviço | Descrição |
|---|---|
| `web` | Nginx 1.27 (reverse proxy) |
| `app` | PHP-FPM com Laravel |
| `queue` | Worker da fila (timeout 120s) |
| `scheduler` | Laravel scheduler |
| `vite` | Frontend com HMR |
| `db` | PostgreSQL 17 |
| `redis` | Cache, sessão e fila |
| `chrome` | Browserless — Chrome headless para screenshots |

> **Atenção:** dentro do Docker, use `http://host.docker.internal:<porta>` ao testar serviços locais no modo `local`. O hostname já está configurado nos serviços `app`, `queue` e `scheduler`.

---

## Configuração relevante

### `config/monitoring.php`

| Chave | Descrição |
|---|---|
| `default_timeout_seconds` | Timeout padrão para requisições HTTP |
| `default_expected_status_from/to` | Faixa de status HTTP considerada saudável |
| `interval_options` | Opções de intervalo recorrente (1 min a 1 dia) |
| `request_delay_options` | Delay entre jobs no batch (0–5000 ms) |
| `browsershot.host/port` | Endereço do serviço Browserless |

---

## Comandos úteis

```bash
# Desenvolvimento local
composer dev                          # sobe app + fila + vite + logs
php artisan schedule:work             # scheduler (terminal separado)

# Docker
docker compose --env-file .env.docker up --build -d
docker compose exec app php artisan migrate --seed

# Monitoramento
php artisan monitors:dispatch-due     # despacha monitores recorrentes vencidos
php artisan monitoring:prune-history  # limpeza de histórico (roda diariamente às 03:00)

# Testes
php artisan test --compact
php artisan test --compact --filter=MonitorRunsTest

# Qualidade de código
./vendor/bin/pint --dirty             # formata apenas arquivos alterados

# Rotas
php artisan route:list --except-vendor
```

---

## Testes automatizados

O projeto usa **Pest 4** com `RefreshDatabase` nos testes de feature.

```
tests/
├── Feature/
│   ├── Auth/               # login, registro, 2FA, reset de senha, verificação
│   ├── Settings/           # perfil e segurança
│   ├── DashboardTest.php
│   ├── SystemsManagementTest.php
│   ├── SystemRoutesManagementTest.php
│   ├── EntitiesManagementTest.php
│   ├── MonitorsManagementTest.php
│   ├── MonitorRunsTest.php
│   ├── MonitoringMaintenanceTest.php
│   ├── AccessControlTest.php
│   └── DatabaseSeederTest.php
└── Unit/
    └── ExampleTest.php
```

---

## Estrutura de diretórios relevante

```
app/
├── Actions/Monitors/       # StartMonitorRunAction, FinalizeMonitorRunAction
├── Jobs/                   # StartMonitorRunJob, CheckMonitorRouteJob,
│                           # CaptureScreenshotJob, FinalizeMonitorRunJob
├── Livewire/               # componentes: Dashboard, Systems, Entities,
│                           # Monitors, MonitorRuns, Settings…
├── Models/                 # System, SystemRoute, Entity, Monitor,
│                           # MonitorRun, MonitorResult
└── Enums/                  # MonitorMode, MonitorScheduleType, MonitorRunStatus

config/
└── monitoring.php

database/
├── migrations/
└── seeders/

routes/
├── web.php
└── console.php

rotas.json                  # rotas importadas pelo seeder
docs/
└── docker.md
```

---

## Rotas da aplicação

| Rota | Livewire Component | Descrição |
|---|---|---|
| `/` | — | Página pública |
| `/dashboard` | `Dashboard` | Painel com métricas |
| `/sistemas` | `Systems\Index` | CRUD de sistemas |
| `/rotas` | `SystemRoutes\Index` | CRUD de rotas |
| `/entidades` | `Entities\Index` | CRUD de entidades |
| `/monitoramentos` | `Monitors\Index` | CRUD + disparo de monitores |
| `/monitoramentos/execucoes` | `MonitorRuns\Index` | Histórico de execuções |
| `/monitoramentos/execucoes/{id}` | `MonitorRuns\Show` | Detalhe por rota + screenshots |

Todas protegidas por `auth` + `verified`.

---

## Dependências operacionais

| Funcionalidade | Requer |
|---|---|
| Execução manual | App web + fila |
| Execução recorrente | App web + fila + scheduler |
| Screenshot em falha | Serviço Browserless (`chrome`) ativo |

---

## Licença

Este projeto é de uso interno / educacional. Consulte o responsável pelo repositório para informações sobre licenciamento e distribuição.
