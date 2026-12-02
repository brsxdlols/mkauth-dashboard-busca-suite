import ast,re,unittest
from pathlib import Path
from unittest.mock import Mock
source=Path(__file__).with_name('time-monitor.py').read_text();fn=next(x for x in ast.parse(source).body if isinstance(x,ast.FunctionDef) and x.name=='ensure_chrony_sources')
def namespace(outputs):
 fake=Mock();fake.PIPE=-1;fake.STDOUT=-2;fake.run.side_effect=[type('Result',(),dict(returncode=code,stdout=text))() for code,text in outputs]
 env={'re':re,'subprocess':fake,'SERVERS':('a.ntp.br','b.ntp.br','c.ntp.br'),'time':Mock()};exec(compile(ast.Module(body=[fn],type_ignores=[]),'chrony-sources','exec'),env);return env,fake
class SourcesTests(unittest.TestCase):
 def test_existing_sources_untouched(self):
  env,fake=namespace([(0,'^* 192.0.2.1 1 6 377 10 +0ns')]);env['ensure_chrony_sources']();self.assertEqual(fake.run.call_count,1)
 def test_add_to_running_empty_service(self):
  env,fake=namespace([(0,'210 Number of sources = 0'),(0,'200 OK'),(0,'200 OK'),(0,'200 OK'),(0,'^? 192.0.2.1 0 6 0 - +0ns')]);env['ensure_chrony_sources']();self.assertEqual(fake.run.call_args_list[1][0][0],['chronyc','add','server','a.ntp.br','iburst'])
 def test_authorization_error_is_not_a_duplicate(self):
  env,fake=namespace([(0,'210 Number of sources = 0'),(1,'501 Not authorised')]);self.assertRaisesRegex(RuntimeError,'501 Not authorised',env['ensure_chrony_sources'])
 def test_failure_explicit(self):
  env,fake=namespace([(0,'210 Number of sources = 0'),(1,'Could not resolve host')]);self.assertRaisesRegex(RuntimeError,'adicionar fonte',env['ensure_chrony_sources'])
if __name__=='__main__':unittest.main()
