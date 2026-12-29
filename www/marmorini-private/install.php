<?php
require __DIR__.'/base.php';
if(is_file(CONFIG))shellPage('Installazione bloccata','<a href="../pannello/">Accedi al pannello →</a>');
sessionOpen();
$issues=[];
if(PHP_VERSION_ID<80300)$issues[]='PHP 8.3 o successivo';
foreach(['pdo_mysql','mbstring','gd','openssl','fileinfo','session'] as $x)if(!extension_loaded($x))$issues[]=$x;
if(!function_exists('imagewebp'))$issues[]='WebP per GD';
if(!is_writable(__DIR__.'/storage'))$issues[]='Accesso in scrittura a storage';
if(!is_readable(__DIR__.'/CODICE.php'))$issues[]='File CODICE.php privato';
if($issues)shellPage('Requisiti mancanti',h(implode(' · ',$issues)));
function available($d){
 $db=connectDb($d);
 foreach($db->query('SHOW TABLES')->fetchAll(PDO::FETCH_COLUMN) as $t)check(!str_starts_with(strtolower($t),strtolower($d['prefix'])),'Prefisso già utilizzato. Scegline uno libero.');
 return $db;
}
if(isset($_SESSION['setupTime'])&&time()-$_SESSION['setupTime']>1200){unset($_SESSION['step'],$_SESSION['db'],$_SESSION['account']);}
$_SESSION['setupTime']=time();
$s=$_SESSION['step']??1;$msg='';
if($_SERVER['REQUEST_METHOD']==='POST')try{
 check((int)post('step')===$s,'Ricarica la pagina per riprendere.');
 if(post('back')){$_SESSION['step']=2;unset($_SESSION['db'],$_SESSION['account']);redirect();}
 if($s===1){
  $secret=require __DIR__.'/CODICE.php';
  check(strlen($secret)>=32&&hash_equals($secret,post('code')),'Codice di installazione errato.');
  session_regenerate_id(true);
 }elseif($s===2){
  $d=['host'=>post('host'),'base'=>post('base'),'user'=>post('user'),'pass'=>$_POST['pass']??'','port'=>(int)post('port'),'prefix'=>post('prefix')];
  check(preg_match('/^[a-zA-Z0-9._-]+$/D',$d['host'])&&preg_match('/^[\w-]{1,64}$/D',$d['base'])&&$d['port']>0&&$d['port']<65536&&preg_match('/^[a-z][a-z0-9_]{0,20}_$/D',$d['prefix'])&&$d['user']&&$d['pass']!=='','Controlla host, porta, credenziali e prefisso minuscolo con _ finale.');
  available($d);$_SESSION['db']=$d;
 }elseif($s===3){
  check(emailOk(post('email'))&&emailOk(post('test'))&&post('name')!==''&&$_POST['password']===$_POST['repeat'],'Controlla le email e la conferma password.');
  $_SESSION['account']=[post('name'),post('email'),passwordHash($_POST['password']),post('test')];
 }elseif($s===4){
  $fp=fopen(__DIR__.'/storage/install.lock','c');check(flock($fp,LOCK_EX),'Installazione in corso.');
  clearstatcache();check(!is_file(CONFIG),'Installazione già completata.');
  $d=$_SESSION['db'];$db=available($d);$prefix=$d['prefix'];$d['secret']=bin2hex(random_bytes(32));
  [$name,$email,$hash,$test]=$_SESSION['account'];
  $cms=json_decode(file_get_contents(__DIR__.'/seed.json'),true,512,JSON_THROW_ON_ERROR);
  $cms['settings']['admin']=$name;$cms['routing']=['test'=>true,'address'=>$test];
  $tmp=__DIR__.'/storage/setup-'.bin2hex(random_bytes(8)).'.php';
  $config='<?php return '.var_export($d,true).';';
  check(file_put_contents($tmp,$config)===strlen($config),'Impossibile salvare la configurazione.');
  sql('CREATE TABLE @#state (kind varchar(20) PRIMARY KEY, rev bigint NOT NULL, payload LONGTEXT NOT NULL) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4');
  sql('CREATE TABLE @#limits (token char(64) PRIMARY KEY, slot bigint NOT NULL, n int NOT NULL) ENGINE=InnoDB');
  sql('CREATE TABLE @#stats (daydate date, kind varchar(20), bucket varchar(100), n bigint NOT NULL, PRIMARY KEY(daydate,kind,bucket)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4');
  $db->beginTransaction();
  foreach(['cms'=>$cms,'crm'=>['reqs'=>[],'people'=>[]],'account'=>compact('email','hash'),'smtp'=>['enabled'=>false,'user'=>'','pass'=>'','host'=>'','port'=>587]] as $k=>$v)sql('INSERT INTO @#state VALUES (?,1,?)',[$k,js($v)]);
  $db->commit();
  check(rename($tmp,CONFIG),'Errore scrittura. Verifica storage.');$_SESSION=[];session_destroy();redirect('../pannello/');
 }
 $_SESSION['step']=$s+1;redirect();
}catch(Throwable $e){$msg=errorMsg($e);}
$a=$_SESSION['db']??[];$u=$_SESSION['account']??[];
$body=match($s){
 1=>'<p>PHP '.h(PHP_VERSION).' · Requisiti verificati. Trovi il codice nel file CODICE.php dentro marmorini-private, tra gli apici.</p>'.field('code','Codice di installazione','password'),
 2=>'<p>Usa un database esistente e un prefisso libero. Non verranno eliminate tabelle.</p>'.field('host','Host','text',post('host')?:'localhost').field('port','Porta','number',post('port')?:3306).field('base','Nome database','text',post('base')).field('user','Utente SQL','text',post('user')).field('pass','Password SQL','password').field('prefix','Prefisso tabelle','text',post('prefix')?:'fm_'),
 3=>field('name','Nome amministratore').field('email','Email di accesso','email').field('password','Password · minimo 14 caratteri','password').field('repeat','Ripeti la password','password').field('test','Unica casella per le prove future','email'),
 4=>'<p>Database verificato · '.h($a['base']).'<br>Nuove tabelle · '.h($a['prefix']).'state, '.h($a['prefix']).'limits, '.h($a['prefix']).'stats</p><p>Accesso · '.h($u[1]).'<br>Casella test · '.h($u[3]).'</p><p>Email bloccate e indicizzazione sospesa: potrai attivarle dal pannello. Statistiche aggregate senza cookie già attive.</p>'
};
shellPage(['','Verifica ambiente','Database','Amministratore','Conferma i dati'][$s],'<small>PASSAGGIO '.$s.' DI 4</small>'.gateForm(['','Continua','Verifica database','Riepilogo','Installa e accedi'][$s],'<input type="hidden" name="step" value="'.$s.'">'.$body).($s>2?gateForm('Modifica i dati','<input type="hidden" name="step" value="'.$s.'"><input type="hidden" name="back" value="1">'):''),$msg);
