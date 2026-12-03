#!/usr/bin/env python3
import importlib.util
from pathlib import Path
import tempfile
spec=importlib.util.spec_from_file_location('repair',str(Path(__file__).with_name('repair-owned-logrotate-overlap.py')))
module=importlib.util.module_from_spec(spec);spec.loader.exec_module(module)
body='\n daily\n rotate 7\n missingok\n notifempty\n compress\n delaycompress\n copytruncate\n'
legacy=''.join(path+' { '+body+'}\n' for path in ['/var/log/syslog /var/log/messages /var/log/kern.log','/var/log/apache2/*.log','/var/log/freeradius/radius.log','/var/log/retained-diagnostic.log'])
for valid in (True,False):
    with tempfile.TemporaryDirectory() as tmp:
        root=Path(tmp);directory=root/'etc/logrotate.d';directory.mkdir(parents=True)
        native={'rsyslog':'/var/log/syslog /var/log/messages /var/log/kern.log {\n weekly\n}\n','apache2':'/var/log/apache2/*.log {\n daily\n postrotate\n echo preserved\n endscript\n}\n','freeradius':'/var/log/freeradius/radius.log {\n daily\n}\n'}
        for name,text in native.items():(directory/name).write_text(text)
        target=directory/'mkauth-controle';target.write_text(legacy);original=target.read_bytes()
        try:
            result=module.repair(root,root/'backup',lambda:(0,'ok') if valid else (1,'unrelated conflict'))
            assert valid
            assert result['status']=='repaired' and len(result['removed_paths'])==5
            assert '/var/log/retained-diagnostic.log' in target.read_text()
            assert '/var/log/freeradius/radius.log' not in target.read_text()
            assert module.repair(root,root/'again')['status']=='unchanged'
        except module.Preserved:
            assert not valid and target.read_bytes()==original
        for name,text in native.items():assert (directory/name).read_text()==text
        target.write_text('/var/log/custom.log {\n postrotate\n echo custom\n endscript\n}\n')
        original=target.read_bytes()
        try:module.repair(root,root/'custom');raise AssertionError('Custom policy accepted')
        except module.Preserved:pass
        assert target.read_bytes()==original
print('PASS recognized overlaps, native scripts preserved, idempotence, exact rollback and custom policy refusal')
