#!/usr/bin/env python3
import importlib.util
from pathlib import Path
import tempfile
spec=importlib.util.spec_from_file_location('retention',str(Path(__file__).with_name('install-php-log-retention.py')))
module=importlib.util.module_from_spec(spec)
spec.loader.exec_module(module)
with tempfile.TemporaryDirectory() as tmp:
    root=Path(tmp);directory=root/'etc/logrotate.d';directory.mkdir(parents=True)
    old=b'/opt/mk-auth/log/*.log {\n daily\n rotate 20\n size 2M\n nocompress\n copytruncate\n}\n'
    (directory/'mk-auth').write_bytes(old)
    (directory/'mk-auth.old-active').write_bytes(old)
    unrelated=b'/var/log/auth.log {\n weekly\n rotate 99\n}\n'
    (directory/'security').write_bytes(unrelated)
    module.install(root,root/'backup1')
    assert (directory/'mk-auth').read_bytes()==module.POLICY
    assert not (directory/'mk-auth.old-active').exists()
    assert (directory/'security').read_bytes()==unrelated
    module.install(root,root/'backup2')
    assert (directory/'mk-auth').read_bytes()==module.POLICY
    (directory/'mk-auth').write_text('/opt/mk-auth/log/*.log {\n postrotate\n echo custom\n endscript\n}\n')
    before=(directory/'mk-auth').read_bytes()
    try:module.install(root,root/'backup3');raise AssertionError('Unknown policy accepted')
    except RuntimeError:pass
    assert (directory/'mk-auth').read_bytes()==before
print('PASS duplicate migration, idempotency, unrelated security policy and customized policy preservation')
for failing_phase in ('preflight','validation'):
    with tempfile.TemporaryDirectory() as tmp:
        root=Path(tmp);directory=root/'etc/logrotate.d';directory.mkdir(parents=True)
        (directory/'mk-auth').write_bytes(old)
        (directory/'mk-auth.old-active').write_bytes(old)
        def validator(phase):return (1,'duplicate unrelated policy') if phase==failing_phase else (0,'ok')
        try:module.install(root,root/'backup',validator);raise AssertionError('Invalid configuration accepted')
        except module.PolicyPreserved:pass
        assert (directory/'mk-auth').read_bytes()==old
        assert (directory/'mk-auth.old-active').read_bytes()==old
        assert not (root/'etc/cron.d/mkauth-php-logrotate').exists()
        assert not (root/'usr/local/sbin/mkauth-php-logrotate').exists()
        assert (root/'backup'/(failing_phase+'.log')).exists()
print('PASS pre-existing conflicts preserve files; failed post-validation restores all targets')

with tempfile.TemporaryDirectory() as tmp:
    root=Path(tmp);directory=root/'etc/logrotate.d';directory.mkdir(parents=True)
    (directory/'mk-auth').write_bytes(old)
    (root/'etc/mkauth-suite-storage.json').write_text('{"php_log_limit_mib":30,"php_log_rotations":14}')
    module.install(root,root/'backup')
    assert b'maxsize 30M' in (directory/'mk-auth').read_bytes()
    assert b'rotate 14' in (directory/'mk-auth').read_bytes()
print('PASS configured PHP log size and compressed retention')
