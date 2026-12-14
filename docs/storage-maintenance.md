# Storage maintenance 1.0.0

## Changelog

* 1.0.0: verified gzip migration, configurable bounded technical retention, successful-snapshot manifests and deduplicated backup copies, disk preflights, read-only technical inventory, applied-only journals with pending recovery, no native-backup/temporary/Docker cleanup, bounded diagnostic rotation, and native subscriber ownership isolation on shared NAS equipment.

Release gate: publish centrally only after the controlled deployment, selected-provider fixtures and final GitHub regression workflows pass. See the Portuguese release report for the actual evidence, file list and remaining native-accounting limitations.

## Evidence and limits

The Unix Net pilot on 2026-12-13 found 62 inactive technical rollback files eligible for compression. The compression-only pilot validated 1,609,417 JSONL records and exact decompressed bytes. Inputs: 2,254,131,677 bytes; gzip outputs: 175,749,783 bytes. Filesystem use changed from 75.15% to 65.90% during the 126.958-second run; background writes mean this filesystem difference is not identical to the compression saving. No retention expiry, accounting UPDATE or backup deletion was executed in this pilot.

The previous installer only simulated cleanup; the daily job last ran before the new cleanup worker was installed. Thus installing the worker did not migrate accumulated files immediately. Old defaults also retained 72 hours without compression, while the requested minimum is now seven days.

Journal records were written before conditional UPDATEs, including possible zero-row updates. The new write-ahead journal retains a private pending record before SQL; an installed local Python helper fsyncs the file and parent directories before acknowledging readiness to PHP, including PHP 5.4/7.1/8.0. One bounded stdin/stdout helper is reused per process/root and exits on EOF or 90 seconds idle. It has no database/network access, never reads payloads, and refuses symlinks, hardlinks, foreign paths or insecure permissions. An unresolved pending record or insufficient free-space reserve stops new corrections before mutation; it is reported as a safe guard failure. Then an affected-row count of one commits a history record, zero removes only the unused pending record, and uncertain SQL/append failure preserves recovery material. This corrects no-op journal growth; it does not establish the cause of every repeated reopen.

### Root cause proved on the pilot

The old worker treated every RADIUS PPP session on a configured NAS as belonging to the local provider. It never checked native `sis_cliente.login` or `sis_adicional.username` linked to a local parent. A shared concentrator therefore caused foreign subscriber sessions to be inserted into local `radacct` with the suite's synthetic unique ID and repeatedly reopened.

Read-only correlation on Unix Net found 245 of 300 open rows on the second NAS with the exact suite-generated UID formula; 214 of those usernames were absent from both native local subscriber sources. A private 39-second SQL diagnostic captured 94 Lost-Service closes, 91 for nonlocal usernames and three for local usernames. The native selector used `acctstarttime + acctsessiontime` age; the next reconcile saw those foreign NAS sessions alive and reopened them. This establishes the dominant local close/reopen feedback loop rather than merely inferring it from file size. The diagnostic captured 88,633 bytes; previous global logging settings were restored and independently verified OFF/FILE with the original log path. Raw queries/identifiers are not included in this repository.

The new boundary loads only requested NAS/open-row usernames in indexed prepared batches (maximum 500 parameters), accepts native main subscribers and additional usernames with a valid native parent, caches both positive and negative results for one run, and refuses corrections if ownership cannot be read. It filters both offline closure candidates and active reopen/insert candidates. Unknown NAS sessions are counted as `scope_ignored_active` and never modified by the suite. No provider-name allowlist or provider-specific username convention is used.

The live read-only shadow found 213 owned active sessions on the first NAS and 35 on the second, excluding two and 257 respectively; one measured ownership pass took 9.696 ms and 5.293 ms, six SQL statements total. These are individual diagnostic samples, not load benchmarks. Native IDs, accounting history and registered additional connections are preserved; no native RADIUS configuration or concentrator settings were changed. Old foreign rows are not deleted or mass-rewritten: the suite simply stops recreating/reopening them and native accounting remains authoritative.

Three captured closes concerned locally registered users. Their native accounting delivery still needs separate investigation; the ownership fix does not claim to repair all NAS-to-RADIUS delivery failures. The current protocol-native unique-ID policy also differs from the suite synthetic-ID formula. No heuristic UID migration is attempted, and native received accounting records remain authoritative. Technical rollback retention bounds the remaining legitimate correction history.

## Installed components and policies

* `/usr/local/lib/mkauth-suite/storage_maintenance.py`
* `/usr/local/sbin/mkauth-suite-storage-maintenance`
* `/etc/mkauth-suite-storage.json` (preserved on reinstall)
* Existing daily cleanup cron at 07:30; no additional maintenance timer.
* Private bounded reports: `/var/lib/mkauth-suite-storage/last-report.json` and `history.json` (30 summaries).

Defaults: rollback_days=7 (minimum seven), codex_snapshots=3 (minimum three valid successful snapshots), install_log_days=30, max_seconds=300, max_bytes_per_run=4294967296, minimum_free_bytes=268435456. Larger legacy rollback retention is respected.

Current-day files remain plain; a recent trusted producer status also protects its calendar day if PHP and the operating system use different timezones. The producer lock and current-day status are rechecked before committing compression/deletion. Older technical journals are gzip-compressed with CRC, full byte hash and JSONL-schema verification before the plain original is removed. Active files/producer locks, symlinks and unknown files are preserved. Pending write-ahead records are never expired automatically. The production pilot used `--compress-only`, which never prunes snapshots, logs or expired journals.

Only verified, unchanged successful Codex snapshots are eligible for retention. Unknown, failed, database-containing, modified or protected snapshots are retained. Protection markers: `.keep`, `.protected`, `KEEP`, `PROTECTED`, `storage-protect.json`. Legacy classification requires a matching positively completed installer log. Success finalization occurs only at the end of installation. Changed files are fully copied; identical content with matching mode/UID/GID can share hardlinks with earlier private (0700) successful backup snapshots, never with live files. A content-identical snapshot may retain the earlier file modification time. Treat snapshot files as immutable; use protection markers instead of editing linked data. The new snapshot root is private 0700. Older publicly traversable snapshots are not hardlink sources.

Native backup archives/indexes, native temporary files and Docker are excluded from automatic cleanup. Other projects' Branding, Hotsite, MK-AUTH Cloud, Evolution and Telegram retention must be managed in their respective projects. No generic deletion under `/root/backups` or `/etc/mksys` is implemented.

PHP log settings `php_log_limit_mib` (default 20) and `php_log_rotations` (default seven) are applied from the preserved storage configuration during installation.

PHP application logs retain the existing recognized group, maxsize 20M, seven compressed rotations and copytruncate; checks run every ten minutes and custom/unrelated policies are preserved. The reconcile diagnostic log receives size rotation instead of unconditional installation-time truncation. Copytruncate preserves writer descriptors but has a small copy/truncate race; do not treat diagnostic logs as the authoritative accounting history.

## Commands (after installation)

```sh
mkauth-suite-storage-maintenance                       # dry-run
mkauth-suite-storage-maintenance --apply --compress-only # preserve every age cohort
mkauth-suite-storage-maintenance --apply                # configured technical retention
mkauth-suite-storage-maintenance --read-rollback /var/lib/mkauth_radius_ppp_reconcile/reopen-rollback-YYYYMMDD.jsonl.gz
```

The reader accepts plain JSONL, gzip JSONL and individual pending recovery records. Output includes sensitive accounting data: run locally as an authorized administrator and do not paste raw rows publicly. The reader does not write to the database. Restoring an accounting row requires an operator-reviewed conditional recovery against current state; never replay blindly over newer native accounting.

## Installation, failures and rollback

The bootstrap checks disk reserve before download and uncompressed archive size before extraction. The local installer checks a conservative backup estimate before copying. Existing install flock is preserved. Failed installations never execute success finalization/retention.

The cleanup installer records all overwritten component files, modes and owners in its backup manifest and supports `--restore`; restore that manifest to revert the module/config/wrapper/cron. Reconciler upgrade backs up worker, guard and durable sync helper, validates PHP/Python and replaces them under the producer lock. Restore the compatible set together under that lock, preserving local credentials and cron. Never restore the former unscoped producer on shared NAS equipment. Compressed archives remain independently readable with `gzip -dc`; keep compressed copies until restored files are byte-verified. After retention expiry, deleted technical rollback cohorts require an external backup for recovery.

Do not roll back to an old cleanup worker with native-backup deletion or automatic Docker pruning enabled. If disabling the new module, disable its existing daily wrapper pending review rather than restoring those unsafe automatic actions.

## Tests and remaining gates

Executed on Linux/Python 3.7 and PHP 8.0.30 in disposable Unix Net directories: 21 storage fixtures, eight durable-helper fixtures, seven cleanup fixtures, PHP rotation conflict/idempotency rollback fixtures, two diagnostic rotation fixtures, nine reconciliation performance fixtures, nine ensure/install fixtures, five scope patch fixtures, 15 offline-guard fixtures, snapshot-race and 500–20,000-row in-memory identity fixtures, journal failure/no-op/exact-byte fixtures. A copy of the installed worker was upgraded, PHP-linted and upgraded again idempotently before the controlled production replacement.

Also executed successfully: real TokuDB and InnoDB fixtures using isolated suite-prefixed tables, removed in finally blocks, validating CAS races, committed journal records and repeated no-ops. The first CI revision passed the RADIUS matrix on PHP 7.1/7.3/8.0; final updated CI remains required.

The controlled scope pilot was installed at 20:45:57 on 2026-12-13. At 00:44 on 2026-12-14, a natural run processed 247 local sessions, ignored 255 nonlocal sessions, took 2.359 seconds and attempted 12 SQL statements, with zero errors/reopens/inserts in that run. Audit since deployment found 489 local-only journal records, zero foreign records, zero duplicate operation IDs and 748,425 new bytes (488 reopens, one offline correction). This confirms the ownership boundary; remaining local accounting corrections still occur and are retained.

Also executed on installed PHP 5.4.45, 7.1.1 and 8.0.30 binaries: producer/guard syntax, ownership and journal fixtures, and actual prepared ownership queries using session-local temporary tables.

The final durable-helper producer upgrade and integrated maintenance installer were deployed to Unix Net on 2026-12-14, preserving configuration and cron without executing reconciliation in the installer. A subsequent natural run reported zero errors. The 770-record journal audit contained only native local subscribers, no foreign records or duplicate operation IDs. Effective maintenance compressed two additional inactive files (99,223,479 input bytes to 7,342,326 gzip bytes), validated 71,597 records, expired 50 eligible technical archives (118,454,032 compressed bytes), and preserved four protected and six unclassified snapshots. Disk use during that operation changed from 64.51% to 63.51%, with 209,522,688 additional free bytes; background writes affect this delta. No native database/history, Docker data or foreign-project backup was removed.

Quality also passed all 21 storage fixtures and both diagnostic rotation fixtures in an isolated directory; its installed production components were not changed by that test. An existing global diagnostic log policy in Unix Net was preserved byte-for-byte; the old unconditional-truncation helper was replaced by a check of that global policy. Its custom daily policy is not silently converted to the new-install 20 MiB policy. Final updated CI remains required before central distribution. Native local accounting delivery issues remain separately tracked. In-memory row fixtures are not end-to-end load benchmarks. EXT4 and all provider environments have not been tested. No invented throughput or global stability result is claimed.

An approximately 95.9 MB deleted auth.log remains open by rsyslog. Preserve/recover that security evidence before reopening descriptors; this module does not signal or restart rsyslog automatically.


## Safe diagnostic codes and deployment constraints

Guard refusal reasons are recorded as class/code and counters, without SQL parameters or credentials. Codes 7101–7104 identify native ownership lookup/binding/result errors; 7201–7204 identify durable helper readiness/synchronization; 7301 identifies pending recovery review, 7302 low rollback space, and 7303–7306 storage policy validation. The helper requires Python 3.7+ and `proc_open` in the CLI PHP interpreter. The installer does not enable disabled PHP functions or grant administrative permissions; unavailable prerequisites cause a safe refusal. The updater waits at most 30 seconds for the existing producer lock and validates PHP/Python before replacing worker, guard and sync helper; it preserves native configuration and the existing cron interval.

Other project follow-up (no generic deletion implemented here): Branding needs three valid snapshots per login/Central component; Hotsite three valid snapshots in its own installer; MK-AUTH Cloud three valid snapshots in its own installer; Backup Telegram retains its existing five-installation-snapshot policy. Unknown artifacts under `/root/backups` and root reconcile database backups remain preserved. The central module inventories these namespaces only.
