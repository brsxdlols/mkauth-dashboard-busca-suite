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
