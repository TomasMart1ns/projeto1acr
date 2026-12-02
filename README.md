# Cassino — Cartas de Família

Jogo de cartas desenvolvido em Laravel com suporte a partidas contra o computador e modo local para duas pessoas.

## Recursos

- Mesa e mãos com cartas visuais responsivas
- Captura por igualdade de valor ou soma de cartas da mesa
- Ás vale 1, figuras valem 10 e 2 de ouros vale ponto extra
- Paus valem um ponto durante a pontuação final
- Maior quantidade de cartas capturadas dá um ponto
- Histórico das jogadas
- Persistência da partida em SQLite

## Requisitos

- PHP 8.2 ou superior
- Composer
- Node.js e npm
- Extensão SQLite habilitada no PHP

## Executar localmente

```powershell
composer install
npm.cmd install
copy .env.example .env
php artisan key:generate
New-Item database/database.sqlite -ItemType File -Force
php artisan migrate --force
npm.cmd run build
php artisan serve
```

Acesse `http://127.0.0.1:8000`.

## Testes

```powershell
php artisan test
npm.cmd run build
```
