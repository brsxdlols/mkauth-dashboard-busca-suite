#!/usr/bin/env python3
"""Linux fixtures only; never accesses a provider or database."""
import datetime, fcntl, gzip, importlib.util, json, os, shutil, tempfile, time, unittest, subprocess, sys
from pathlib import Path
from unittest.mock import patch
spec=importlib.util.spec_from_file_location('storage',Path(__file__).with_name('storage-maintenance.py'))
m=importlib.util.module_from_spec(spec);spec.loader.exec_module(m)
class Storage(unittest.TestCase):
    def setUp(self):
        self.tmp=tempfile.TemporaryDirectory();self.root=Path(self.tmp.name)
        self.directory=self.root/'var/lib/mkauth_radius_ppp_reconcile';self.directory.mkdir(parents=True)
        (self.directory/'run.lock').touch()
        self.base=self.root/'opt/mk-auth/backups/codex-install';self.base.mkdir(parents=True)
        self.config=dict(m.DEFAULTS);self.report={}
    def tearDown(self): self.tmp.cleanup()
    def log(self,days=2,content=None):
        name='reopen-rollback-'+(datetime.date.today()-datetime.timedelta(days=days)).strftime('%Y%m%d')+'.jsonl'
        path=self.directory/name
        path.write_text(content if content is not None else json.dumps({'row':{'radacctid':1,'username':'fixture'}})+'\n')
        os.chmod(path,0o600);os.utime(path,(time.time()-days*86400-90,)*2);return path
    def maintain(self,apply=True,prune=False):
        m.maintain_rollbacks(self.root,self.config,apply,prune,self.report,time.time()+60)
        return self.report['rollbacks']
    def snapshot(self,num,status='complete',database=False):
        p=self.base/('202612%02d_010101'%num);p.mkdir();(p/'file.txt').write_text(str(num))
        if database:(p/'backup.sql').write_text('preserve')
        m.mark_success(self.root,p)
        if status!='complete':
            d=json.loads((p/m.MARKER).read_text());d['status']=status;m.atomic_json(p/m.MARKER,d)
        return p
    def test_dry_run(self):
        p=self.log();r=self.maintain(False);self.assertEqual(r['candidates'],1);self.assertTrue(p.exists())
    def test_compression_exact_and_recovery(self):
        p=self.log();data=p.read_bytes();info=p.stat();r=self.maintain();gz=Path(str(p)+'.gz')
        self.assertEqual(r['compressed'],1);self.assertFalse(p.exists());self.assertEqual(gzip.decompress(gz.read_bytes()),data)
        self.assertEqual(gz.stat().st_mtime_ns,info.st_mtime_ns);self.assertEqual(gz.stat().st_mode&0o777,0o600)
        self.assertEqual(list(m.rollback_records(gz))[0]['row']['radacctid'],1)
    def test_current_day_preserved(self):
        p=self.log(0);self.maintain();self.assertTrue(p.exists())
    def test_interrupted_compression_resumes(self):
        p=self.log();data=p.read_bytes();gz=Path(str(p)+'.gz');gz.write_bytes(gzip.compress(data))
        r=self.maintain();self.assertFalse(p.exists());self.assertEqual(r['resumed_compressions'],1)
        self.assertEqual(gzip.decompress(gz.read_bytes()),data)
    def test_invalid_serialized_row_preserved(self):
        p=self.log(content=json.dumps({'row_php_base64':'not_base64'})+'\n')
        with self.assertRaises(Exception):self.maintain()
        self.assertTrue(p.exists())
    def test_producer_calendar_day_preserved(self):
        p=self.log(1)
        label=(datetime.date.today()-datetime.timedelta(days=1)).isoformat()+' 23:55:00'
        (self.directory/'status.json').write_text(json.dumps({'generated_at':label}))
        self.maintain();self.assertTrue(p.exists());self.assertFalse(Path(str(p)+'.gz').exists())
    def test_minimum_seven_days(self):
        (self.root/'etc').mkdir();(self.root/'etc/mkauth-suite-storage.json').write_text('{"rollback_days":6}')
        with self.assertRaises(RuntimeError):m.settings(self.root)
    def test_expiry_and_recent_preserved(self):
        expired=self.log(9);recent=self.log(6);r=self.maintain(prune=True)
        self.assertEqual(r['removed'],1);self.assertFalse(Path(str(expired)+'.gz').exists());self.assertTrue(Path(str(recent)+'.gz').exists())
    def test_expired_raw_can_be_removed_under_low_disk_without_compression(self):
        p=self.log(9)
        with patch.object(m.shutil,'disk_usage',return_value=shutil._ntuple_diskusage(100,99,1)),patch.object(m,'compress_rollback') as compress:
            result=self.maintain(prune=True)
            compress.assert_not_called()
        self.assertFalse(p.exists());self.assertEqual(result['removed'],1)
    def test_expired_corrupt_raw_is_preserved(self):
        p=self.log(9,content='not JSON\n')
        with self.assertRaises(Exception):self.maintain(prune=True)
        self.assertTrue(p.exists())
    def test_expired_open_file_is_preserved(self):
        p=self.log(9)
        process=subprocess.Popen([sys.executable,'-c','import sys,time;f=open(sys.argv[1]);print("ready",flush=True);time.sleep(10)',str(p)],stdout=subprocess.PIPE)
        try:
            process.stdout.readline();result=self.maintain(prune=True)
            self.assertTrue(p.exists());self.assertGreater(result['deferred'],0)
        finally:process.terminate();process.wait();process.stdout.close()
    def test_busy_producer(self):
        p=self.log()
        with (self.directory/'run.lock').open('r+') as lock:
            fcntl.flock(lock,fcntl.LOCK_EX|fcntl.LOCK_NB);r=self.maintain()
        self.assertTrue(p.exists());self.assertGreater(r['deferred'],0)
    def test_corrupt_preserved(self):
        p=self.log(content='not JSON\n')
        with self.assertRaises(Exception):self.maintain()
        self.assertTrue(p.exists());self.assertFalse(Path(str(p)+'.gz').exists())
    def test_low_space_preserved(self):
        p=self.log()
        with patch.object(m.shutil,'disk_usage',return_value=shutil._ntuple_diskusage(100,99,1)):r=self.maintain()
        self.assertTrue(p.exists());self.assertEqual(r['space_deferred'],1)
    def test_symlink_preserved(self):
        outside=self.root/'outside';outside.write_text('secret');p=self.log();p.unlink();p.symlink_to(outside)
        self.maintain(prune=True);self.assertTrue(p.is_symlink());self.assertEqual(outside.read_text(),'secret')
    def test_three_success_and_protected_failed_db_unknown(self):
        good=[self.snapshot(n) for n in range(1,6)]
        protected=self.snapshot(6);(protected/'.keep').touch()
        failed=self.snapshot(7,'failed');db=self.snapshot(8,database=True)
        unknown=self.base/'20261209_010101';unknown.mkdir();(unknown/'native').write_text('keep')
        m.retain_snapshots(self.root,self.config,True,self.report)
        self.assertEqual(sum(p.exists() for p in good),3)
        for p in (protected,failed,db,unknown):self.assertTrue(p.exists())
    def test_changed_manifest_preserved(self):
        p=self.snapshot(1);(p/'file.txt').write_text('operator changed')
        for n in range(2,7):self.snapshot(n)
        m.retain_snapshots(self.root,self.config,True,self.report);self.assertTrue(p.exists())
    def test_snapshot_copy_never_hardlinks_live(self):
        src=self.root/'live';src.write_text('same');first=self.base/'20261201_000000';first.mkdir(mode=0o700)
        m.snapshot_copy(src,first/'file',first,self.base);m.mark_success(self.root,first)
        second=self.base/'20261202_000000';second.mkdir(mode=0o700);os.utime(src,(time.time()+30,)*2);r=m.snapshot_copy(src,second/'file',second,self.base)
        self.assertEqual(r['reused_files'],1);self.assertNotEqual(src.stat().st_ino,(second/'file').stat().st_ino)
        self.assertEqual((first/'file').stat().st_ino,(second/'file').stat().st_ino)
    def test_snapshot_native_loader_link_never_followed(self):
        outside=self.root/'native';outside.mkdir();(outside/'data').write_text('preserved')
        first=self.snapshot(1);(first/'native-loader').symlink_to(outside,target_is_directory=True);m.mark_success(self.root,first)
        for n in range(2,6):self.snapshot(n)
        m.retain_snapshots(self.root,self.config,True,self.report)
        self.assertFalse(first.exists());self.assertEqual((outside/'data').read_text(),'preserved')
    def test_open_reader_preserved(self):
        p=self.log()
        child=subprocess.Popen([sys.executable,'-c',"import sys; f=open(sys.argv[1]); print('ready',flush=True); input()",str(p)],stdin=subprocess.PIPE,stdout=subprocess.PIPE,universal_newlines=True)
        try:
            self.assertEqual(child.stdout.readline().strip(),'ready');r=self.maintain()
            self.assertTrue(p.exists());self.assertGreater(r['deferred'],0)
        finally:child.communicate('done\n',timeout=5)
    def test_simultaneous_module_run(self):
        with m.exclusive(self.root/'run/mkauth-suite-storage.lock',create=True):
            report=m.run(self.root,True)
        self.assertTrue(report['busy'])
    def test_deleted_file_audit_is_read_only(self):
        path=self.root/'private-session-name';path.write_bytes(b'fixture evidence')
        with path.open('rb') as held:
            path.unlink();report=m.deleted_open_files([os.getpid()])
            self.assertTrue(any(row['bytes']==16 and row['path']=='<other deleted regular file>' for row in report['entries']))
            self.assertEqual(held.read(),b'fixture evidence')
            self.assertNotIn('private-session-name',json.dumps(report))
    def test_install_runs_retention_even_without_disk_pressure(self):
        usage=shutil._ntuple_diskusage(1000,100,900)
        with patch.object(m.shutil,'disk_usage',return_value=usage),patch.object(m,'settings',return_value={'minimum_free_bytes':100}),patch.object(m,'run',return_value={'errors':[]}) as run:
            result=m.prepare_install(self.root,50,self.root)
            run.assert_called_once_with(self.root,apply=True,prune=True)
            self.assertEqual(result['free'],900)
    def test_install_compacts_and_prunes_before_space_check(self):
        after=shutil._ntuple_diskusage(1000,500,500);order=[]
        def maintain(*args,**kwargs):order.append('maintenance');return {'errors':[],'rollbacks':{'compressed':1}}
        def usage(*args):order.append('space');return after
        with patch.object(m.shutil,'disk_usage',side_effect=usage),patch.object(m,'settings',return_value={'minimum_free_bytes':100}),patch.object(m,'run',side_effect=maintain):
            result=m.prepare_install(self.root,50,self.root)
            self.assertEqual(order,['maintenance','space'])
            self.assertEqual(result['free'],500)
            self.assertEqual(result['preparation']['rollbacks']['compressed'],1)
    def test_install_still_refuses_when_maintenance_cannot_free_space(self):
        usage=shutil._ntuple_diskusage(1000,990,10)
        with patch.object(m.shutil,'disk_usage',return_value=usage),patch.object(m,'settings',return_value={'minimum_free_bytes':100}),patch.object(m,'run',return_value={'errors':[]}):
            with self.assertRaisesRegex(RuntimeError,'Insufficient disk space'):m.prepare_install(self.root,50,self.root)
    def test_preflight_failure(self):
        with patch.object(m.shutil,'disk_usage',return_value=shutil._ntuple_diskusage(100,99,1)):
            with self.assertRaises(RuntimeError):m.preflight(self.root,100)
    def test_native_and_docker_untouched(self):
        for name in ('opt/mk-auth/bckp/native.maz','var/lib/mysql/radacct.ibd','var/lib/docker/volumes/active'):
            p=self.root/name;p.parent.mkdir(parents=True,exist_ok=True);p.write_text('protected')
        r=m.run(self.root,True,False);self.assertEqual(r['errors'],[])
        for name in ('opt/mk-auth/bckp/native.maz','var/lib/mysql/radacct.ibd','var/lib/docker/volumes/active'):self.assertEqual((self.root/name).read_text(),'protected')
if __name__=='__main__':unittest.main()
