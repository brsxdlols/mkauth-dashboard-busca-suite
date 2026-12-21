const fs=require('fs'),vm=require('vm'),assert=require('assert');
const c={window:{},document:{createElement:()=>({}),head:{append(){}},addEventListener(){}}};
vm.runInNewContext(fs.readFileSync(require('path').join(__dirname,'../addons/shared/ramal_sync_help.js'),'utf8'),c);
const h=c.window.mkaRamalSyncHelp;
for(const text of ['Sem ping até o IP','Porta indisponível','Usuário ou senha da API inválidos']){
 const broken=Buffer.from(text,'utf8').toString('latin1');
 assert.equal(h.reasonText(broken),text);assert.equal(h.reasonText(text),text);
 assert(h.reasonHtml({reason:broken}).includes(text));
}
assert(!h.reasonHtml({reason:'<script>alert(1)</script>'}).includes('<script>'));
console.log('Ramal diagnostics: historical encoding, UTF-8 preservation and HTML escaping passed');
