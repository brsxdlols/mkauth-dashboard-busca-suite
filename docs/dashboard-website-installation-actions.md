# Website installation requests on the Dashboard

The main Dashboard alert keeps scrolling to `#solicitacoes-instalacao`.
Pending website requests expose their native actions directly in that table:

- Include client: native `cliente_ins` with the request UUID in `new_install`; requires `perm_inscliente`.
- Edit request: native `instalar_alt` with `uuid`; requires `perm_instAlterar`.
- Information: native `instalacao_info` with `uuid`; requires access to installations.
- Delete request: native POST to `executar_instalacao?acao=del.instalar`, using the numeric request ID in `idinst[]` and the corresponding UUID in `post_uuid[ID]`; requires `perm_instDeletar` and asks for confirmation.

Rendering this table does not create clients or modify requests. The native handlers retain their own authorization and processing. Request names, login and technician labels are HTML escaped.

Verified against the MK-AUTH 26.03 native handlers and with temporary-table fixtures covering all four controls, denied action permissions, request identity and HTML escaping. No production customer or installation records were changed during verification.


The alert follows bounded late layout changes and stops when the user scrolls manually.
The mobile action grid wraps all four controls without forcing a 760px table width.
New site requests receive an immutable Dashboard-owned creation timestamp. Unknown
legacy dates stay unknown; the alert no longer substitutes today's date. The same
formatter supplies date/time in the alert and the pending-request list.
