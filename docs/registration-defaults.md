# Acessos simultâneos nos novos cadastros

Em **Dashboard → Configurações → Padrões de novos cadastros**, um operador com
permissão de configuração e acesso a todos os grupos pode habilitar a opção.

- Instalações novas começam **desativadas**. Atualizações preservam a escolha.
- Quando habilitada, marca `simultaneo=sim` no formulário de inclusão e garante
  esse valor no servidor por um trigger próprio `BEFORE INSERT` de `sis_cliente`.
- Não há trigger de atualização nem aplicação em lote. Clientes existentes e
  edições posteriores preservam os valores enviados pelo operador.
- A opção não depende do MySQL Guardian nem da política PGCORTE/PGAVISO.
- O instalador não altera defaults da tabela nativa, políticas de IP, ramais ou
  limites no RADIUS. Não há conexão com MikroTik nem desconexão de sessões.

A preferência fica em `suite_dashboard_registration_settings`, com operador,
revisão e data da alteração. O salvamento exige sessão administrativa, CSRF e
revisão atual. Um trigger homônimo personalizado é preservado e impede ativação.

A mesma tela reúne PGCORTE/PGAVISO, sua aplicação aos clientes existentes e o
histórico de rollback. Acessos simultâneos permanece uma opção independente,
somente para novas inclusões e desativada por padrão na instalação. O endereço
antigo `pg_flags_settings.php` redireciona para essa tela, preservando formulários
abertos e suas proteções de sessão/CSRF.
