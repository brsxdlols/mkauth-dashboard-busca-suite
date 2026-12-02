#!/usr/bin/env python3
"""Local protocol fixtures; never connects to a router."""
import json
from pathlib import Path
import socket
import subprocess
import threading

source = Path(__file__).resolve().parent.parent/'addons/shared/routeros_mini_api.php'
php = "require $argv[1];$a=new MkaRouterosMiniApi(1);$ok=$a->connect('127.0.0.1','fixture','fixture',(int)$argv[2]);echo json_encode(array($ok,$a->failureCategory()));"

def check(response, expected):
    listener=socket.socket()
    listener.bind(('127.0.0.1',0))
    listener.listen(1)
    port=listener.getsockname()[1]
    def serve():
        connection,_=listener.accept()
        with connection:
            connection.recv(4096)
            if response:
                data=b''
                for sentence in response:
                    for word in sentence:
                        encoded=word.encode()
                        data+=bytes([len(encoded)])+encoded
                    data+=b'\x00'
                connection.sendall(data)
        listener.close()
    thread=threading.Thread(target=serve,daemon=True)
    thread.start()
    result=subprocess.run(['php','-r',php,str(source),str(port)],check=True,stdout=subprocess.PIPE,stderr=subprocess.PIPE,universal_newlines=True,timeout=5)
    thread.join(2)
    assert json.loads(result.stdout)==expected,(result.stdout,result.stderr)

check([['!done']], [True,None])
check([['!trap','=message=invalid user name or password'],['!done']], [False,'access_rejected'])
check([], [False,'handshake_incomplete'])
print('PASS API success, explicit access rejection and interrupted handshake remain distinct')
