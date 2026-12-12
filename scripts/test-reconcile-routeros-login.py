"""Loopback RouterOS protocol fixtures, using the actual embedded PHP API class."""
import hashlib,json,pathlib,re,socket,subprocess,tempfile,threading,unittest
ROOT=pathlib.Path(__file__).resolve().parent
runtime=re.search(r"<<'PHP'\n(.*?)\nPHP\n",(ROOT/'install-radius-reconcile.sh').read_text(),re.S).group(1)
API=runtime[runtime.index('class RouterosMiniApi {'):runtime.index('$db = new mysqli(')]
def read_word(sock):
 def take(n):
  data=b''
  while len(data)<n:
   part=sock.recv(n-len(data))
   if not part:raise EOFError()
   data+=part
  return data
 c=take(1)[0]
 if c&0x80==0:n=c
 elif c&0xc0==0x80:n=((c&0x3f)<<8)|take(1)[0]
 else:raise AssertionError('Unexpected fixture length')
 return take(n).decode()
def sentence(sock):
 words=[]
 while True:
  word=read_word(sock)
  if not word:return words
  words.append(word)
def send(sock,*words):
 for word in words:
  b=word.encode();n=len(b);sock.sendall(bytes([n]) if n<128 else bytes([(n>>8)|0x80,n&255]));sock.sendall(b)
 sock.sendall(b'\0')
class Tests(unittest.TestCase):
 def fixture(self,kind):
  errors=[];commands=[]
  listener=socket.socket();listener.bind(('127.0.0.1',0));listener.listen(1);listener.settimeout(4);port=listener.getsockname()[1]
  def server():
   try:
    with listener.accept()[0] as sock:
     sock.settimeout(3);login=sentence(sock);self.assertEqual(login[0],'/login');commands.append(login[0])
     if kind=='denied':send(sock,'!trap','=message=invalid credentials');send(sock,'!done');return
     if kind=='challenge':
      challenge='0123456789abcdef0123456789abcdef';send(sock,'!done','=ret='+challenge)
      response=sentence(sock);commands.append(response[0]);self.assertEqual(response[0],'/login');expected='=response=00'+hashlib.md5(b'\0fixture-pass'+bytes.fromhex(challenge)).hexdigest();self.assertIn(expected,response)
     if kind=='invalid-challenge':send(sock,'!done','=ret=invalid');return
     send(sock,'!done');command=sentence(sock);commands.append(command[0]);self.assertEqual(command[0],'/ppp/active/print')
     if kind=='incomplete':send(sock,'!re','=name=fixture');return
     send(sock,'!re','=name=fixture','=service=pppoe');send(sock,'!done')
   except Exception as error:errors.append(repr(error))
   finally:listener.close()
  thread=threading.Thread(target=server,daemon=True);thread.start()
  with tempfile.TemporaryDirectory() as tmp:
   p=pathlib.Path(tmp)/'test.php';p.write_text('<?php '+API+'$a=new RouterosMiniApi(1);$ok=$a->connect("127.0.0.1","fixture","fixture-pass",(int)$argv[1]);$r=$ok?$a->comm("/ppp/active/print"):false;$a->disconnect();echo json_encode(array("connected"=>$ok,"rows"=>is_array($r)?count($r):null));')
   result=subprocess.run(['php',str(p),str(port)],stdout=subprocess.PIPE,stderr=subprocess.PIPE,timeout=5)
  thread.join(timeout=4);self.assertFalse(thread.is_alive());self.assertEqual(errors,[]);self.assertEqual(result.returncode,0,result.stderr);return json.loads(result.stdout),commands
 def test_modern_login(self):self.assertEqual(self.fixture('modern')[0],{'connected':True,'rows':1})
 def test_routeros6_challenge(self):
  result,commands=self.fixture('challenge');self.assertEqual(result,{'connected':True,'rows':1});self.assertEqual(commands,['/login','/login','/ppp/active/print'])
 def test_denied_login(self):self.assertEqual(self.fixture('denied')[0],{'connected':False,'rows':None})
 def test_invalid_challenge(self):self.assertEqual(self.fixture('invalid-challenge')[0],{'connected':False,'rows':None})
 def test_incomplete_ppp_reply(self):self.assertEqual(self.fixture('incomplete')[0],{'connected':True,'rows':None})
if __name__=='__main__':unittest.main()
