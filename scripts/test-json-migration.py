import importlib.util,pathlib,tempfile,unittest
from unittest import mock
p=pathlib.Path(__file__).with_name('install-json-compat.py');s=importlib.util.spec_from_file_location('jsonmigration',p);m=importlib.util.module_from_spec(s);s.loader.exec_module(m)
class Tests(unittest.TestCase):
 def test_preserves_standalone_auth_and_bytes(self):
  raw=b"<?php\nrequire_once __DIR__.'/access.php';\necho json_encode($data,JSON_UNESCAPED_SLASHES|JSON_INVALID_UTF8_SUBSTITUTE); // latin: \xe3"
  new=m.migrate(raw);self.assertIn(b"require_once __DIR__.'/access.php';",new);self.assertIn(b'JSON_UNESCAPED_SLASHES',new);self.assertIn(b'latin: \xe3',new);self.assertIn(b'mka_json_response(',new);self.assertEqual(m.migrate(new),new)
 def test_snapshot_and_whitespace(self):
  raw=b"<?php function snapshot($v){return hash('sha256',json_encode ($v,JSON_INVALID_UTF8_SUBSTITUTE));}"
  self.assertIn(b'mka_json_required($v,',m.migrate(raw))
  self.assertIn('addons/radius/connection_settings_model.php',m.PATHS)
  self.assertTrue(all(x.startswith('addons/') and '\\' not in x for x in m.PATHS))
 def test_emergency_patch(self):
  raw=b"<?php /* BF-JSON-COMPAT-FIX-v1 */ $flags=JSON_UNESCAPED_UNICODE; if(defined('JSON_INVALID_UTF8_SUBSTITUTE'))$flags|=constant('JSON_INVALID_UTF8_SUBSTITUTE'); $json=json_encode($data, $flags); echo $json;"
  new=m.migrate(raw);self.assertIn(b'mka_json_encode($data, $flags)',new);self.assertEqual(m.migrate(new),new)
 def test_no_change_to_unrelated_json(self):self.assertEqual(m.migrate(b'<?php echo json_encode($data);'),b'<?php echo json_encode($data);')
 def test_lint_failure_leaves_original(self):
  with tempfile.TemporaryDirectory() as tmp:
   root=pathlib.Path(tmp);p=root/m.PATHS[0];p.parent.mkdir(parents=True);raw=b'<?php echo json_encode($data,JSON_INVALID_UTF8_SUBSTITUTE);';p.write_bytes(raw)
   with mock.patch.object(m.subprocess,'run',side_effect=RuntimeError('lint failed')):self.assertRaises(RuntimeError,m.install,root,root/'backup')
   self.assertEqual(p.read_bytes(),raw);self.assertEqual(list(p.parent.glob('*.json-*')),[])
if __name__=='__main__':unittest.main()
