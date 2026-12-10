import importlib.util,pathlib,tempfile,unittest
from unittest import mock
path=pathlib.Path(__file__).with_name('install-installation-delete-guard.py');spec=importlib.util.spec_from_file_location('guard',path);m=importlib.util.module_from_spec(spec);spec.loader.exec_module(m)
class Tests(unittest.TestCase):
 def test_four_states_and_repeat(self):
  native=b'<?php eval(base64_decode("")); /* vendor fixture */'
  for source in (native,m.V1+native[5:],m.FIX+native[5:],native):
   with self.subTest(source=source[:50]),tempfile.TemporaryDirectory() as tmp:
    b=pathlib.Path(tmp);a=b/'admin';(a/'addons/shared').mkdir(parents=True)
    (a/'addons/shared/installation_delete_guard.php').write_text('<?php')
    target=a/'executar_instalacao.hhvm';target.write_bytes(source)
    with mock.patch.object(m.subprocess,'run'):m.install(a,b/'backup')
    self.assertEqual(target.read_bytes(),native)
    if source!=native:self.assertEqual((b/'backup'/target.name).read_bytes(),source)
    ht=(a/'.htaccess').read_bytes()
    with mock.patch.object(m.subprocess,'run'):m.install(a,b/'second')
    self.assertEqual(target.read_bytes(),native);self.assertEqual((a/'.htaccess').read_bytes(),ht)
 def test_http_failure_restores_config_but_never_bad_prefix(self):
  with tempfile.TemporaryDirectory() as tmp:
   b=pathlib.Path(tmp);a=b/'admin';(a/'addons/shared').mkdir(parents=True)
   (a/'addons/shared/installation_delete_guard.php').write_text('<?php')
   native=b'<?php eval(base64_decode(""));';target=a/'executar_instalacao.hhvm';target.write_bytes(m.V1+native[5:])
   original=b'# existing apache configuration\n';(a/'.htaccess').write_bytes(original)
   with mock.patch.object(m.subprocess,'run'),mock.patch.object(m,'check_existing_prepend'),mock.patch.object(m,'probe',side_effect=RuntimeError('HTTP failed')):
    self.assertRaises(RuntimeError,m.install,a,b/'backup',True)
   self.assertEqual(target.read_bytes(),native);self.assertEqual((a/'.htaccess').read_bytes(),original)
 def test_unknown_prefix(self):
  raw=b'<?php '+m.MARKER+b' unknown';self.assertRaises(RuntimeError,m.recover,raw)
 def test_unknown_native_suffix(self):self.assertRaises(RuntimeError,m.recover,m.V1+b'other vendor code')
 def test_custom_prepend_preserved(self):
  for raw in (b'SetEnv PHP_VALUE \"session.gc_maxlifetime=9999\"',b'php_value auto_prepend_file custom.php',b'<FilesMatch ".*">\nphp_value auto_prepend_file custom.php\n</FilesMatch>'):
   self.assertRaises(RuntimeError,m.external_config,raw,'/guard.php')
 def test_other_scopes_preserved(self):
  raw=b'<Files "ramal_det.hhvm">\nphp_value auto_prepend_file other.php\n</Files>\n'
  self.assertIn(raw,m.external_config(raw,'/guard.php'))
if __name__=='__main__':unittest.main()
