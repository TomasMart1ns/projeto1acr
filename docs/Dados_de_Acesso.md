# Dados de acesso para entrega

## Administrador

- Endereço de e-mail: `admin@cassino.local`
- Palavra-passe inicial: `EntregaAdmin#2026-Cassino`
- Permissões: listar, abrir, editar e eliminar partidas de todos os utilizadores.

## Cliente

- Endereço de e-mail: `cliente@cassino.local`
- Palavra-passe inicial: `EntregaCliente#2026-Cassino`
- Permissões: criar e gerir apenas as próprias partidas.

## Preparação do banco

Na raiz do projeto, execute as migrações e depois crie ou atualize as contas de entrega:

```powershell
php artisan migrate --force
php artisan db:seed --class="Database\Seeders\DeliveryAccountsSeeder"
```

O seeder pode ser executado novamente sem duplicar os utilizadores; atualiza as contas pelos endereços de e-mail definidos.

**Segurança:** estas credenciais destinam-se a demonstração e entrega inicial. Altera ambas as palavras-passe antes de disponibilizares o sistema em produção e não as reutilizes noutros serviços.
