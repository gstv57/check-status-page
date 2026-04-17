# Roadmap de Produto e Governanca

Este documento registra as decisoes atuais de produto, acesso, governanca e execucao tecnica para o sistema.

## Contexto Atual

- O produto sera vendido por instalacao isolada.
- Cada cliente tera sua propria VPS.
- Cada instalacao tera sua propria base de dados e usuarios.
- O sistema nao sera multiempresa no mesmo ambiente neste momento.
- Cada empresa cliente vai gerenciar suas proprias entidades e monitoramentos.

## Premissas de Arquitetura

- O sistema e `single-tenant` por instalacao.
- O `guard` principal sera apenas `web`.
- Nao precisamos de `teams` agora.
- Nao precisamos de `company_id` ou `tenant_id` neste momento.
- O controle de acesso sera feito por `role` e, quando necessario, por escopo de `Entity`.

## Modelo de Acesso Recomendado

### Regra central

- `role` define o que o usuario pode fazer.
- `entity_user` define em quais entidades esse acesso vale, quando o usuario nao for global.

### Escopos

- `System` e `SystemRoute` sao catalogo global da instalacao.
- `Entity`, `Monitor`, `MonitorRun` e `MonitorResult` podem ser globais ou restritos por entidade.

### Perfis iniciais

- `super_admin`
  Acesso total da instalacao. Inclui usuarios, papeis, auditoria, lixeira, restore e force delete.
- `client_admin`
  Administrador principal do cliente. Gerencia a operacao inteira da instalacao.
- `catalog_manager`
  Gerencia sistemas, rotas, importacao/exportacao JSON e entidades.
- `monitor_manager`
  Cria e atualiza monitores, executa verificacoes manuais e acompanha execucoes.
- `operations_viewer`
  Leitura operacional de dashboards, falhas, screenshots e historico.
- `auditor`
  Leitura de auditoria e historico, sem alterar configuracoes.

### Estrutura recomendada

- `users`
- `roles`
- `permissions`
- `entities`
- `entity_user`

### Regras praticas

- Usuarios globais ignoram o vinculo em `entity_user`.
- Usuarios restritos so acessam entidades vinculadas.
- `super_admin` deve usar `Gate::before`.
- `restore` e `force delete` devem ser permissoes separadas.

## Diretrizes de Ciclo de Vida dos Dados

### Soft delete

Aplicar `soft delete` em:

- `System`
- `SystemRoute`
- `Entity`
- `Monitor`

### Sem soft delete por enquanto

Manter sem `soft delete`:

- `MonitorRun`
- `MonitorResult`

Motivo:

- Sao dados operacionais e de historico.
- Tendem a crescer rapido.
- O mais importante neles e retencao e consulta, nao restauracao manual.

## Auditoria

### Pacote escolhido

- `owen-it/laravel-auditing`

### Modelos auditaveis

- `System`
- `SystemRoute`
- `Entity`
- `Monitor`
- `User`
- atribuicoes de papel e permissao

### Eventos importantes para auditar

- criacao
- atualizacao
- archive
- restore
- force delete
- importacao de rotas por JSON
- mudancas de acesso

### Eventos operacionais que nao entram no pacote por padrao

- `MonitorRun`
- `MonitorResult`

Motivo:

- alto volume
- pouco valor para auditoria de cadastro
- maior risco de ruido e custo de armazenamento

## Pacotes Planejados

- `owen-it/laravel-auditing`
- `spatie/laravel-permission`

## Epicos

### Epico 1: Soft Delete e Lixeira

Objetivo:

- substituir exclusoes destrutivas por ciclo de vida seguro

Entregas:

- adicionar `deleted_at` nas tabelas de cadastro
- incluir `SoftDeletes` nos models
- criar acoes de `archive`, `restore` e `force delete`
- criar lixeira por modulo
- revisar comportamentos em cascata

Prioridade:

- Alta

### Epico 2: Auditoria

Objetivo:

- rastrear alteracoes sensiveis de catalogo, usuarios e configuracao

Entregas:

- instalar e configurar `owen-it/laravel-auditing`
- definir modelos auditaveis
- registrar importacoes de JSON
- criar telas de consulta de auditoria

Prioridade:

- Alta

### Epico 3: Controle de Acesso

Objetivo:

- controlar o que cada usuario pode fazer e em qual escopo

Entregas:

- instalar `spatie/laravel-permission`
- criar roles e permissions iniciais
- criar pivot `entity_user`
- aplicar policies nos modulos principais
- criar `Gate::before` para `super_admin`

Prioridade:

- Alta

### Epico 4: Navegacao Centrada em Sistema

Objetivo:

- transformar `System` no eixo de navegacao do catalogo

Entregas:

- pagina de detalhe do sistema
- abas para `Rotas`, `Entidades`, `Monitores`, `Execucoes` e `Auditoria`
- breadcrumbs e contexto visual

Prioridade:

- Media

### Epico 5: Usabilidade de Catalogo

Objetivo:

- melhorar produtividade em operacoes recorrentes

Entregas:

- busca
- filtros
- paginacao
- acoes em lote
- exportacao JSON
- evolucao da importacao JSON

Prioridade:

- Media

### Epico 6: Evolucao do Monitoramento

Objetivo:

- tornar a operacao mais segura e observavel

Entregas:

- modo explicito de selecao de rotas
- notificacoes por falha
- dashboards por sistema e por entidade
- indicadores de lentidao e instabilidade

Prioridade:

- Media

### Epico 7: Sustentacao e Escalabilidade

Objetivo:

- manter o sistema previsivel com crescimento de uso e dados

Entregas:

- cobertura de testes ampliada
- extracao de actions e services
- revisao de performance do dashboard
- estrategia de retencao para historico operacional

Prioridade:

- Media

## Backlog Tecnico

### Fase 1: Soft Delete e Lixeira

- Criar migrations com `softDeletes()` para `systems`, `system_routes`, `entities` e `monitors`.
- Atualizar models para usar `SoftDeletes`.
- Revisar queries de listagem para ignorar trashed por padrao.
- Criar filtros de lixeira por modulo.
- Implementar acoes `archive`, `restore` e `force delete`.
- Revisar exclusao de dependencias entre `System`, `SystemRoute`, `Entity` e `Monitor`.
- Cobrir restore e force delete com testes.

### Fase 2: Auditoria

- Instalar `owen-it/laravel-auditing`.
- Configurar user resolver e eventos auditados.
- Aplicar auditoria nos models escolhidos.
- Auditar importacao de rotas com metadados do arquivo e resumo.
- Criar tela global de auditoria.
- Criar bloco de auditoria no detalhe do registro.

### Fase 3: Roles e Permissoes

- Instalar `spatie/laravel-permission`.
- Criar seeder de roles e permissions.
- Criar pivot `entity_user`.
- Adicionar helpers no `User` para acesso global e acesso por entidade.
- Implementar policies de `System`, `SystemRoute`, `Entity`, `Monitor` e `MonitorRun`.
- Esconder acoes na UI conforme permissao.
- Proteger importacao, restore e force delete no backend.

### Fase 4: Detalhe do Sistema

- Criar pagina de detalhe de `System`.
- Mover navegacao secundaria para abas.
- Exibir resumo de rotas, entidades, monitores e execucoes.
- Conectar auditoria ao contexto do sistema.

### Fase 5: Operacao de Catalogo

- Adicionar busca e filtros.
- Paginar listagens.
- Implementar exportacao JSON.
- Adicionar acoes em lote para archive e restore.
- Evoluir importacao para modos adicionais no futuro.

### Fase 6: Monitoramento

- Tornar o escopo do monitor explicito.
- Criar notificacoes de falha.
- Melhorar dashboard por sistema e entidade.
- Exibir rotas mais lentas e mais instaveis.

### Fase 7: Sustentacao

- Revisar indexes e consultas agregadas.
- Expandir testes de permissao, auditoria e soft delete.
- Planejar retencao de `MonitorRun` e `MonitorResult`.

## Ordem Recomendada de Execucao

1. Soft delete e lixeira
2. Auditoria
3. Roles e permissoes
4. Policies e travas no backend
5. Pagina de detalhe de sistema
6. Busca, filtros e exportacoes
7. Evolucao do monitoramento

## Riscos e Pontos de Revisao

- Definir se arquivar `System` deve arquivar dependencias automaticamente ou apenas bloquear a acao.
- Definir se `Entity` representa o cliente final ou uma unidade operacional do cliente.
- Revisar no futuro se sera necessario criar um conceito separado de `Company`.
- Reavaliar `teams` apenas se o produto passar a operar varias empresas no mesmo ambiente.
- Revisar politicas de retencao para historico operacional antes de alto volume de dados.

## Decisao Atual Consolidada

- Produto vendido por instalacao isolada.
- Autorizacao simples com `role` + escopo opcional por `Entity`.
- `soft delete` para catalogo e configuracao.
- Auditoria para cadastros e governanca.
- Sem multi-tenant no banco neste momento.
