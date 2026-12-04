import importlib.util,io,json,pathlib,tarfile,tempfile,unittest
from unittest import mock
root=pathlib.Path(__file__).resolve().parents[1]
spec=importlib.util.spec_from_file_location('installer',root/'scripts/install-map-monitor.py');m=importlib.util.module_from_spec(spec);spec.loader.exec_module(m)
class MonitorInstallTests(unittest.TestCase):
 def setUp(self):self.tmp=tempfile.TemporaryDirectory();self.path=pathlib.Path(self.tmp.name)
 def tearDown(self):self.tmp.cleanup()
 def test_release_pair(self):
  base='https://github.com/brsxdlols/mkauth-toolkit/releases/download/v2.14.29/';name='mkauth-geocodificacao-2.14.29.tar.gz'
  release={'tag_name':'v2.14.29','assets':[{'name':n,'browser_download_url':base+n} for n in [name,name+'.sha256']]}
  self.assertEqual(m.release_assets(release)[0],'v2.14.29');release['assets'][0]['browser_download_url']='https://other.test/x'
  with self.assertRaises(ValueError):m.release_assets(release)
 def test_latest_release_avoids_api_quota(self):
  response=mock.MagicMock();response.__enter__.return_value=response;response.geturl.return_value='https://github.com/'+m.REPOSITORY+'/releases/tag/v2.14.59'
  def open_public(request,timeout):
   self.assertFalse(request.full_url.startswith('https://api.github.com/'))
   self.assertEqual(request.full_url,'https://github.com/'+m.REPOSITORY+'/releases/latest')
   return response
  with mock.patch.object(m.urllib.request,'urlopen',side_effect=open_public):
   tag,archive,digest=m.latest_release(self.path/'release.json')
  self.assertEqual(tag,'v2.14.59');self.assertTrue(archive.endswith('/v2.14.59/mkauth-geocodificacao-2.14.59.tar.gz'));self.assertEqual(digest,archive+'.sha256')
 def test_latest_release_rejects_untrusted_redirect(self):
  for url in ['https://other.test/releases/tag/v1.2.3','https://github.com/other/repo/releases/tag/v1.2.3','https://github.com/'+m.REPOSITORY+'/releases/tag/main','https://github.com/'+m.REPOSITORY+'/releases/tag/v1.2.3?x=1']:
   response=mock.MagicMock();response.__enter__.return_value=response;response.geturl.return_value=url
   with mock.patch.object(m.urllib.request,'urlopen',return_value=response):
    with self.assertRaises(ValueError):m.latest_release(self.path/'bad.json')
 def test_reject_archive_escape(self):
  archive=self.path/'bad.tgz'
  with tarfile.open(archive,'w:gz') as t:
   info=tarfile.TarInfo('../outside.php');info.size=1;t.addfile(info,io.BytesIO(b'x'))
  with self.assertRaises(ValueError):m.extract_package(archive,self.path/'extract')
 def test_reject_archive_link(self):
  archive=self.path/'link.tgz'
  with tarfile.open(archive,'w:gz') as t:
   info=tarfile.TarInfo('package/link');info.type=tarfile.SYMTYPE;info.linkname='/etc';t.addfile(info)
  with self.assertRaises(ValueError):m.extract_package(archive,self.path/'extract')
 def test_geocode_loader_absolute_and_idempotent(self):
  admin=self.path/'admin';(admin/'scripts').mkdir(parents=True);target=admin/'scripts/mk-auth.js';target.write_text('s.src="addons/geocodificacao/geocodificacao.js?v=2.10.3"; other="unchanged";')
  geo=admin/'addons/geocodificacao';geo.mkdir(parents=True);(geo/'geocodificacao.js').write_text("fetch('addons/geocodificacao/geocode.php?action=batch_jobs');fetch('conf_mapas.hhvm');")
  backup=self.path/'backup';backup.mkdir();m.repair_geocode_loader(admin,backup)
  self.assertIn("fetch('/admin/addons/geocodificacao/geocode.php",(geo/'geocodificacao.js').read_text())
  self.assertIn("fetch('/admin/conf_mapas.hhvm",(geo/'geocodificacao.js').read_text())
  self.assertIn('s.src="/admin/addons/geocodificacao/',target.read_text());before=target.read_bytes();m.repair_geocode_loader(admin,backup);self.assertEqual(target.read_bytes(),before)
 def test_monitor_only_preserves_existing_map_and_config(self):
  source=self.path/'source';source.mkdir()
  for name in ['maps.hhvm','auth.php','access_policy.php','config.hhvm','maps_clientes_api.hhvm','traffic_api.hhvm','nas_health.hhvm','lib/routeros_api.class.php','index.hhvm','menu.js']:
   file=source/name;file.parent.mkdir(exist_ok=True);file.write_text('<?php\n// base')
  admin=self.path/'admin';addon=admin/'addons/mapa-clientes';addon.mkdir(parents=True);(addon/'maps.hhvm').write_text('existing full map');(addon/'config.hhvm').write_text('local database config')
  backup=self.path/'backup';backup.mkdir()
  patcher=mock.Mock();patcher.patch.side_effect=lambda s:s;patcher.patch_monitor_selected.side_effect=lambda s:s;patcher.patch_monitor_api.side_effect=lambda s:s
  with mock.patch.object(m.subprocess,'run'):m.install_runtime(source,admin,backup,patcher)
  self.assertFalse((addon/'index.hhvm').exists());self.assertFalse((addon/'index.php').exists());self.assertEqual((addon/'maps.hhvm').read_text(),'existing full map')
  self.assertEqual((addon/'monitor/runtime/config.hhvm').read_text(),'local database config')
  self.assertIn('MKA_SUITE_MONITOR_RUNTIME',(addon/'monitor/runtime/maps.hhvm').read_text());self.assertIn('suite-map-monitor-entry-v2',(addon/'monitor/index.php').read_text())
  self.assertFalse((addon/'monitor/runtime/index.hhvm').exists())
  with mock.patch.object(m.subprocess,'run'):m.install_runtime(source,admin,self.path/'second-backup',patcher)
 def test_absolute_assets_and_api_stay_in_isolated_runtime(self):
  runtime=self.path/'runtime';assets=runtime/'assets';assets.mkdir(parents=True)
  original='<script src="/admin/addons/mapa-clientes/assets/region-selection.js?v=1"></script><a href="/admin/addons/mapa-clientes/monitor/?login=x">Monitor</a>'
  (runtime/'maps.hhvm').write_text(original,encoding='utf-8')
  (assets/'region-selection.js').write_text('window.mkaMapRegionSelection=function(){};',encoding='utf-8')
  (assets/'telegram.js').write_text("fetch('/admin/addons/mapa-clientes/telegram_api.hhvm')",encoding='utf-8')
  auth="setcookie('token','value',['path'=>'/admin/addons/mapa-clientes/']);"
  (runtime/'auth.php').write_text(auth,encoding='utf-8')
  m.repair_runtime_paths(runtime)
  result=(runtime/'maps.hhvm').read_text(encoding='utf-8')
  self.assertIn('/monitor/runtime/assets/region-selection.js?v=1',result)
  self.assertIn('/mapa-clientes/monitor/?login=x',result)
  self.assertIn('/monitor/runtime/telegram_api.hhvm',(assets/'telegram.js').read_text(encoding='utf-8'))
  self.assertEqual((runtime/'auth.php').read_text(encoding='utf-8'),auth)
  m.repair_runtime_paths(runtime);self.assertEqual(result,(runtime/'maps.hhvm').read_text(encoding='utf-8'))
 def test_missing_local_asset_rejected(self):
  runtime=self.path/'runtime';runtime.mkdir()
  (runtime/'maps.hhvm').write_text('<script src="/admin/addons/mapa-clientes/assets/missing.js"></script>',encoding='utf-8')
  with self.assertRaises(ValueError):m.repair_runtime_paths(runtime)
if __name__=='__main__':unittest.main()
