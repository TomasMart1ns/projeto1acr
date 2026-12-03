# Dados de acesso para entrega

## Administrador

- Email: `admin@cassino.local`
- Senha inicial: `EntregaAdmin#2026-Cassino`
- Permissões: listar, abrir, editar e excluir partidas de todos os usuários.

## Cliente

- Email: `cliente@cassino.local`
- Senha inicial: `EntregaCliente#2026-Cassino`
- Permissões: criar e gerenciar somente as próprias partidas.

## Preparação do banco

Na raiz do projeto, execute as migrações e depois crie ou atualize as contas de entrega:

```powershell
php artisan migrate --force
php artisan db:seed --class="Database\Seeders\DeliveryAccountsSeeder"
```

O seeder pode ser executado novamente sem duplicar os usuários; ele atualiza as contas pelos emails definidos.

**Segurança:** estas credenciais são para demonstração e entrega inicial. Troque ambas as senhas antes de disponibilizar o sistema em produção e não reutilize estas senhas em outros serviços.
