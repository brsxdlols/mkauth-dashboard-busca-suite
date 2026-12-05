"""Resolve only the class confirmed by the native autoloader; no methods run."""
import importlib.util,json,tempfile
from pathlib import Path
path=Path(__file__).with_name('install-native-disconnect-clock.py')
spec=importlib.util.spec_from_file_location('disconnect_installer',path)
m=importlib.util.module_from_spec(spec);spec.loader.exec_module(m)
with tempfile.TemporaryDirectory(prefix='disconnect-selection-') as tmp:
 root=Path(tmp);admin=root/'admin';admin.mkdir()
 for name in ('libs','classes','include'): (root/name).mkdir()
 used=root/'libs/freeradius.class';unused=root/'classes/freeradius.class'
 used.write_text('<?php class MKAC_FREERADIUS {}')
 unused.write_text('<?php throw new Exception("unused class executed");')
 configure=root/'include/configure.php'
 configure.write_text('<?php spl_autoload_register(function($class){require '+m.quoted(used)+';});')
 before=m.digest(unused)
 assert m.resolve_native_entry(admin,[unused,used])==used
 assert m.digest(unused)==before
 configure.write_text('<?php class MKAC_FREERADIUS {}')
 try:m.resolve_native_entry(admin,[unused,used]);raise AssertionError('unconfirmed class accepted')
 except RuntimeError:pass
 storage=root/'dados/suite-native-disconnect';storage.mkdir(parents=True)
 used.write_bytes(b'<?php /* '+m.MARKER+b' */')
 (storage/'manifest.json').write_text(json.dumps({'entry':str(used),'installed_sha256':m.digest(used)}))
 configure.write_text('<?php throw new Exception("autoload must not run on verified repeat");')
 assert m.resolve_native_entry(admin,[unused,used])==used
 used.write_bytes(used.read_bytes()+b' changed')
 try:m.resolve_native_entry(admin,[unused,used]);raise AssertionError('altered wrapper accepted')
 except RuntimeError:pass
 print('PASS duplicate class selection, unconfirmed class refusal, verified repeat and altered wrapper protection')
