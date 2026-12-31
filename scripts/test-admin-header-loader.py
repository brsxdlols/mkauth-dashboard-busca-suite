import importlib.util,tempfile,subprocess,sys
from pathlib import Path
spec=importlib.util.spec_from_file_location('header',Path(__file__).with_name('install-admin-header.py'));module=importlib.util.module_from_spec(spec);spec.loader.exec_module(module)
with tempfile.TemporaryDirectory(prefix='header-loader-fixture-')as tmp:
 root=Path(tmp);admin=root/'admin';(admin/'addons').mkdir(parents=True);(admin/'scripts').mkdir();(admin/'addons/dashboard').mkdir();(admin/'addons/dashboard/index.php').write_text('<?php')
 original=b'// custom caf\xe9\n';(admin/'addons/addon.js').write_bytes(original);(admin/'scripts/mk-auth.js').write_bytes(b'// native\n')
 args=[sys.executable,str(Path(__file__).with_name('install-admin-header.py')),str(admin),str(root/'backup')]
 subprocess.run(args,check=True);first=(admin/'addons/addon.js').read_bytes();args[-1]=str(root/'repeat');subprocess.run(args,check=True)
 assert first==(admin/'addons/addon.js').read_bytes()and original in first and first.count(module.START)==1
 external=root/'external';external.write_bytes(b'untouched');(admin/'scripts/mk-auth.js').unlink();(admin/'scripts/mk-auth.js').symlink_to(external)
 args[-1]=str(root/'fail');assert subprocess.run(args,stdout=subprocess.PIPE,stderr=subprocess.PIPE).returncode!=0
 assert external.read_bytes()==b'untouched'and (admin/'addons/addon.js').read_bytes()==first
 print('PASS native loader byte preservation, idempotent installation and symbolic-target rejection')


fixture=b"function eventosBOT(url){setTimeout(\"window.location.href = 'login.hhvm'\",9000); }\nfunction other(){window.location.href = 'login.hhvm';}"
patched=module.patch_native_login(fixture)
assert b"window.location.href = '/admin/login.hhvm'" in patched
assert b"function other(){window.location.href = 'login.hhvm';}" in patched
assert module.patch_native_login(patched)==patched
assert b'addons/(?:dashboard' in module.HOME_BLOCK
print('PASS native logout login URL and scoped cached-client alias')

header=Path(__file__).resolve().parents[1].joinpath('addons/shared/admin_header.js').read_bytes()
assert header.isascii(), 'Shared native header must not depend on document charset'
assert b'Conex'+bytes([92])+b'u00f5es de usu'+bytes([92])+b'u00e1rios:' in header
assert b'Minhas sess'+bytes([92])+b'u00f5es:' in header
print('PASS charset-independent native administrative labels')
