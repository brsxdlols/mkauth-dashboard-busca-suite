#!/usr/bin/env python3
import importlib.util,tempfile,subprocess
from pathlib import Path
from unittest.mock import patch
spec=importlib.util.spec_from_file_location('guard',str(Path(__file__).with_name('install-session-reason-guard.py')))
m=importlib.util.module_from_spec(spec);spec.loader.exec_module(m)
for valid in (True,False):
 with tempfile.TemporaryDirectory() as tmp:
  root=Path(tmp);admin=root/'admin';(admin/'addons/shared').mkdir(parents=True)
  (admin/'addons/shared/web_session_native_guard.php').write_text('<?php')
  target=admin/'executar_sessao.hhvm';raw=b'<?php /* vendor codec unchanged */ echo "native";';target.write_bytes(raw)
  with patch.object(m.subprocess,'run',side_effect=None if valid else subprocess.CalledProcessError(1,'php')):
   try:
    m.install(admin,root/'backup');assert valid
    first=target.read_bytes();assert m.MARKER in first and first.endswith(raw[5:])
    assert (root/'backup'/target.name).read_bytes()==raw
    m.install(admin,root/'backup');assert target.read_bytes()==first
   except subprocess.CalledProcessError:assert not valid and target.read_bytes()==raw
  assert not target.with_name(target.name+'.reason-next').exists()
print('PASS native guard preserves vendor bytes, backup, idempotence and lint-failure rollback')
