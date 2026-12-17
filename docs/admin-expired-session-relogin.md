# Expired administrative sessions: native reauthentication

On 2026-12-16 a controlled demonstration reproduced Dashboard -> native login -> native home -> Dashboard indefinitely. The native flag remained nonempty while MKA_LLogout had expired. Native login redirected that flagged browser home; the suite rejected the expired deadline and returned it to login.

For the currently selected native session only, an expired deadline plus a remaining native authentication flag now directs navigation through the installed native logout route. Native logout owns session termination and audit. No TTL is extended, no foreign cookie is selected, and no other employee session is touched. APIs retain HTTP 401 JSON without a Location redirect and advertise the appropriate native recovery URL. Missing cookies still go directly to login.

Validated on installed PHP 7.1.1: the regression fails against the former implementation and passes against the correction. Disposable HTTP fixtures reach native login in three steps and preserve a second valid browser session byte-for-byte. Existing multiple-cookie/domain, pre-update-session, API, permission and expiry fixtures also pass. The demonstration was backed up before replacing only shared/admin_session.php; no native files or services changed. A subsequent valid session returned HTTP 200 and the operator confirmed normal access.

Rollback: restore the backed-up shared/admin_session.php with its original owner and mode. This reinstates the expired-flag loop; native logout remains the manual recovery route. Never remove authentication checks or extend expired deadlines to work around this condition.
