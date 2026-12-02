<?php
function cause_check($condition,$name){if(!$condition)throw new RuntimeException($name);echo 'PASS '.$name.PHP_EOL;}
function cause_fixture($db){
 $db->query('CREATE TABLE sis_acesso(login VARCHAR(100),cli_grupos VARCHAR(255))');
 $db->query('CREATE TABLE sis_cliente(uuid_cliente VARCHAR(40),login VARCHAR(100),grupo VARCHAR(100))');
 $db->query('CREATE TABLE sis_adicional(username VARCHAR(100),login VARCHAR(100))');
 $db->query('CREATE TABLE radacct(radacctid INT,username VARCHAR(100),acctstarttime DATETIME,acctstoptime DATETIME NULL,framedipaddress VARCHAR(40),acctterminatecause VARCHAR(60))');
 $db->query("INSERT INTO sis_acesso VALUES('op','g1'),('admin','full_clientes')");
 $db->query("INSERT INTO sis_cliente VALUES('a','alpha','g1'),('b','beta','g2')");
 $db->query("INSERT INTO sis_adicional VALUES('extra','alpha')");
 $db->query("INSERT INTO radacct VALUES(1,'alpha','2026-12-01 10:00:00','2026-12-01 11:00:00','10.0.0.1','User-Request'),(2,'alpha','2026-12-02 10:00:00','2026-12-02 11:00:00','10.0.0.2','Admin-Reset'),(3,'extra','2026-12-02 10:00:00','2026-12-02 11:00:00','10.0.0.3','Lost-Carrier')");
 $items=mka_session_termination_payload(mka_session_termination_rows($db,'op','alpha'));
 cause_check(count($items)===2&&strpos($items[0]['label'],'não identifica')!==false,'administrative reason without invented operator');
 cause_check(strpos($items[1]['label'],'não comprova')!==false,'client reason without invented human action');
 cause_check(count(mka_session_termination_rows($db,'op','extra'))===1,'additional scoped through parent');
 try{mka_session_termination_rows($db,'op','beta');throw new LogicException('Out of scope accepted');}catch(DomainException $expected){}
 try{mka_session_termination_rows($db,'missing','alpha');throw new LogicException('Unknown operator accepted');}catch(DomainException $expected){}
 cause_check(true,'group restrictions and missing operator denied');
 $db->query("INSERT INTO sis_cliente VALUES('c','alpha','g2')");
 try{mka_session_termination_rows($db,'op','alpha');throw new LogicException('Ambiguous login accepted');}catch(DomainException $expected){}
 cause_check(true,'ambiguous login across groups denied');
}
