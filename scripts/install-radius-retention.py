#!/usr/bin/env python3
from pathlib import Path
import argparse,json,os,shutil,subprocess

def install(backup):
 root=Path(__file__).resolve().parent.parent
 backup.mkdir(mode=0o700,parents=True,exist_ok=False)
 changes={
 '/usr/local/lib/mkauth-suite/radius-retention.py':((root/'scripts/radius-retention-worker.py').read_bytes(),0o755),
 '/usr/local/lib/mkauth-suite/radius-retention-bridge.php':((root/'scripts/radius-retention-bridge.php').read_bytes(),0o600),
 '/etc/cron.d/mka-suite-radius-retention':(b'* * * * * root nice -n 19 ionice -c 3 /usr/bin/python3 /usr/local/lib/mkauth-suite/radius-retention.py --bridge /usr/local/lib/mkauth-suite/radius-retention-bridge.php >/dev/null 2>&1\n',0o644)
 }
 cron='/etc/cron.d/mka-suite-radius-retention';cron_data,cron_mode=changes.pop(cron)
 if Path(cron).exists() and Path(cron).read_bytes()!=cron_data:raise RuntimeError('Customized retention schedule preserved')
 for target,(data,mode) in changes.items():
  p=Path(target)
  if p.is_symlink():raise RuntimeError('Symbolic target preserved')
  if p.exists():shutil.copy2(str(p),str(backup/p.name))
  p.parent.mkdir(parents=True,exist_ok=True)
  temp=p.with_name(p.name+'.suite-next')
  with temp.open('xb') as f:f.write(data)
  os.chmod(str(temp),mode);os.replace(str(temp),str(p))
 p=subprocess.run(['php','/usr/local/lib/mkauth-suite/radius-retention-bridge.php','install'],stdout=subprocess.PIPE,stderr=subprocess.PIPE,timeout=20)
 if p.returncode:raise RuntimeError('Retention schema unavailable; inspect installation')
 p=subprocess.run(['python3','/usr/local/lib/mkauth-suite/radius-retention.py','--bridge','/usr/local/lib/mkauth-suite/radius-retention-bridge.php','--preview-only'],stdout=subprocess.PIPE,stderr=subprocess.PIPE,timeout=45)
 if p.returncode:raise RuntimeError('Initial retention preview unavailable')
 # The global 30-day default is applied only when there is no explicit choice.
 # A root-generated inventory is saved and shown before enabling the policy.
 state=subprocess.run(['php','/usr/local/lib/mkauth-suite/radius-retention-bridge.php','state'],stdout=subprocess.PIPE,stderr=subprocess.PIPE,timeout=15)
 if state.returncode:raise RuntimeError('Retention preview could not be read')
 snapshot=json.loads(state.stdout);report=snapshot.get('report') or {}
 (backup/'initial-preview.json').write_text(json.dumps(snapshot,ensure_ascii=False,indent=2));os.chmod(str(backup/'initial-preview.json'),0o600)
 print('[radius-log] Previa antes da ativacao: '+str(len(report.get('files',[])))+' arquivo(s) proprios elegiveis para exclusao.',flush=True)
 for item in report.get('files',[]):print('[radius-log] '+item['name']+' ('+str(item['bytes'])+' bytes)',flush=True)
 if report.get('error'):
  print('[aviso] Retencao RADIUS nao ativada: '+str(report['error']),flush=True)
 else:
  activated=subprocess.run(['php','/usr/local/lib/mkauth-suite/radius-retention-bridge.php','enable-default'],stdout=subprocess.PIPE,stderr=subprocess.PIPE,timeout=15)
  if activated.returncode:raise RuntimeError('Default retention activation failed; inspect preview')
  result=json.loads(activated.stdout)
  print('[radius-log] '+('Retencao padrao de 30 dias ativada.' if result['default_activated'] else 'Configuracao anterior de retencao preservada.'),flush=True)
 p=Path(cron);temp=p.with_name(p.name+'.suite-next');temp.write_bytes(cron_data);os.chmod(str(temp),cron_mode);os.replace(str(temp),str(p))
 print('[radius-log] Rotacao instalada sem reiniciar servicos e sem excluir historico do banco.')
if __name__=='__main__':
 parser=argparse.ArgumentParser();parser.add_argument('backup',type=Path);args=parser.parse_args()
 if os.geteuid()!=0:raise SystemExit('Root required')
 install(args.backup)
