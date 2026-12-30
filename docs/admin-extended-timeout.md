# Administrative inactivity duration

The native Resources form keeps its existing timeout choices. Suite adds an
optional 525600-minute choice, labelled **365 dias (prazo estendido)**. This is
not a verified infinite session and must never be advertised as one. Closing a
browser with session cookies, PHP session cleanup, logout and other native
session invalidation can end access earlier. Avoid extended sessions on shared
computers.

No default, database schema, PHP pool setting, authentication, API, subscriber
session or manual logout code is changed. The existing native form performs the
write. A read-only authenticated endpoint, restricted to `perm_config`, restores
the selection from `sis_opcao.nome=timelogout`. Unsupported forms are left alone.
Only the public administrative Resources route loads this addition.

Installations preserve their saved duration. Validate native form persistence on
each supported MK-AUTH version before enabling the longer choice for users.
The rollout on Consultoria initially retained 600 minutes. Revert through the
original 180/600 choices and Gravar. Remove the extra UI via the installer backup
if needed; removing UI files does not itself change the saved database value.
