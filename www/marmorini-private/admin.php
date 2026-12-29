<?php
require __DIR__.'/base.php';
header('X-Robots-Tag: noindex, nofollow');
if(!is_file(CONFIG))redirect('../installazione/');
sessionOpen();dbStart();upgradeCms();[$ar,$account]=readState('account');
$op=post('op');$err='';
if($op==='logout'){$_SESSION=[];session_destroy();answer(["ok"=>true]);}
if($op==='login'){
 limitRate('login',10);
 if(password_verify($_POST['password']??'',$account['hash'])&&strcasecmp(post('email'),$account['email'])===0){
 session_regenerate_id(true);$_SESSION=['rev'=>$ar,'seen'=>time()];redirect();
 }
 $err='Credenziali non valide.';
}
if($op==='forgot'){
 limitRate('forgot',3);
 $smtp=readState('smtp')[1];$place=readOr('place',null);
 if($place&&$smtp['enabled']&&strcasecmp(post('email'),$account['email'])===0&&(readOr('reset',[])['made']??0)<time()-120){
 $token=bin2hex(random_bytes(32));putState('reset',['hash'=>hash('sha256',$token),'made'=>time()]);
 later(function()use($smtp,$account,$place,$token){require_once __DIR__.'/mail.php';sendReset(readState('cms')[1]['settings'],$smtp,$account['email'],$place['url'].'?reset='.$token);});
 }
 shellPage('Controlla la posta','<p>Se l’indirizzo è quello di accesso e la posta SMTP è attiva, tra poco arriva un link valido 30 minuti.</p><p><a href="./">Torna all’accesso</a></p>');
}
$token=$op==='newpass'?post('token'):(is_string($_GET['reset']??null)?$_GET['reset']:'');
if($token!==''){
 limitRate('newpass',20);
 $reset=readOr('reset',[]);
 if(!hash_equals($reset['hash']??'',hash('sha256',$token))||$reset['made']<time()-1800)shellPage('Link scaduto','<p>Il link è già stato usato oppure sono passati più di 30 minuti.</p><p><a href="./?recupero">Chiedi un nuovo link</a></p>');
 if($op==='newpass')try{
 check(($_POST['password']??'')===($_POST['repeat']??null),'Le due password non coincidono.');
 $account['hash']=passwordHash($_POST['password']);
 $db->beginTransaction();writeState('account',$account,$ar);sql('DELETE FROM @#state WHERE kind=?',['reset']);$db->commit();
 $_SESSION=[];session_destroy();shellPage('Password aggiornata','<p>Le altre sessioni sono state chiuse.</p><p><a class="btn" href="./">Accedi →</a></p>');
 }catch(DomainException $e){$err=$e->getMessage();}
 shellPage('Scegli una nuova password',gateForm('Salva','<input type="hidden" name="op" value="newpass"><input type="hidden" name="token" value="'.h($token).'">'.field('password','Password · minimo 14 caratteri','password','','required minlength="14" autocomplete="new-password"').field('repeat','Ripeti la password','password','','required autocomplete="new-password"')),$err);
}
if(($_SESSION['rev']??0)!==$ar||time()-($_SESSION['seen']??0)>3600){
 if($op&&$op!=='login')fail('Sessione scaduta',403);
 if(isset($_GET['recupero']))shellPage('Password dimenticata','<p>Scrivi l’email di accesso. Ti mandiamo un link per scegliere una nuova password.</p>'.gateForm('Invia il link','<input type="hidden" name="op" value="forgot">'.field('email','Email','email')).'<p><a href="./">Torna all’accesso</a></p>');
 shellPage('Area riservata',gateForm('Accedi','<input type="hidden" name="op" value="login">'.field('email','Email','email').field('password','Password','password')).'<p><a href="./?recupero">Password dimenticata?</a></p>',$err);
}
$_SESSION['seen']=time();
require __DIR__.'/jobs.php';
if($op)try{
 $v=json_decode(post('data'),true,512,JSON_THROW_ON_ERROR);
 $rev=(int)post('rev');
 if($op==='password'){
 check(password_verify($v['old'],$account['hash'])&&$v['password']===$v['repeat'],'Controlla password attuale e conferma.');
 $account['hash']=passwordHash($v['password']);writeState('account',$account,$ar);sql('DELETE FROM @#state WHERE kind=?',['reset']);$_SESSION=[];session_destroy();answer(['ok'=>true]);
 }
 if($op==='smtp'){
 [$sr,$old]=readState('smtp');$port=(int)$v['port'];$host=trim($v['host']);$user=trim($v['user']);$enabled=!empty($v['enabled']);
 $pass=($v['pass']!==''?sealSMTP($v['pass']):'')?:($host===$old['host']&&$user===$old['user']?$old['pass']:'');
 check(in_array($port,[465,587])&&(!$enabled||($user&&$pass&&filter_var($host,FILTER_VALIDATE_DOMAIN,FILTER_FLAG_HOSTNAME))),'Verifica host, porta 465 o 587, utente e password.');
 writeState('smtp',compact('port','host','user','enabled','pass'),$rev);answer(['ok'=>true]);
 }
 if($op==='cms'){
 [$cr,$old]=readState('cms');check($cr===$rev,'Pannello non aggiornato. Ricarica la pagina.');
 foreach(['pages','mods','templates'] as $k)check(count($old[$k])===count($v[$k]));
 foreach($v['pages'] as $i=>$a){
 foreach(['name','slug','key'] as $k)check($a[$k]===$old['pages'][$i][$k]);
 foreach(['photo','card'] as $k)if(isset($a[$k]))check(is_int($a[$k])&&($a[$k]===-1||isset($v['gallery'][$a[$k]])));
 }
 foreach([$v['settings']['email'],$v['privacySettings']['mail'],$v['routing']['address'],$v['mods'][0]['recipient'],$v['mods'][1]['recipient']] as $addr)check(emailOk($addr),'Indirizzo email non valido.');
 check(is_bool($v['routing']['test'])&&is_bool($v['settings']['live']));
 $uploads=[];foreach($v['gallery'] as $i=>$g)if(($old['gallery'][$i]['src']??null)!==$g['src']){
 $uploads[$i]=$v['gallery'][$i]['src']=newImage($g['src']);
 }
 $days=(int)$v['privacySettings']['days'];check($days>=1&&$days<=3650);
 $months=$v['privacySettings']['months']=(int)$v['privacySettings']['months'];check($months>=1&&$months<=120,'Conservazione da 1 a 120 mesi.');
 check(is_bool($v['notice']['on'])&&trim($v['notice']['text'])!==''&&mb_strlen($v['notice']['text'])<=400,'Scrivi il testo dell’avviso, massimo 400 caratteri.');
 $db->beginTransaction();writeState('cms',$v,$rev);
 if(!$v['privacySettings']['analytics'])sql('DELETE FROM @#stats');$db->commit();answer(['ok'=>true,'uploads'=>(object)$uploads]);
 }
 if($op==='crm'){
 foreach($v['people'] as $p)check(emailOk($p['email'])&&trim($p['name'])!=='','Verifica nome e indirizzo email.');
 foreach($v['reqs'] as $r)check(isset($v['people'][$r['p']])&&$r['type']>=0&&$r['type']<3&&$r['svc']>=0&&$r['svc']<10);
 // La data di chiusura la decide il server: da qui parte la cancellazione automatica.
 $before=array_column(readState('crm')[1]['reqs'],null,'id');
 foreach($v['reqs'] as &$r){
 if($r['status']!==3)unset($r['closed'],$r['job']);
 else $r['closed']=$before[$r['id']]['closed']??date('Y-m-d');
 }
 unset($r);
 writeState('crm',$v,$rev);answer(['ok'=>true]);
 }
 if($op==='mailtest'){require_once __DIR__.'/mail.php';answer(['ok'=>true]+mailCheck(readState('cms')[1]));}
 if($op==='retry'){
 $db->beginTransaction();[$rr,$crm]=readState('crm',true);
 foreach($crm['reqs'] as &$r)if($r['id']===$v['id']){
 $r['queue']=array_map(fn($q)=>['next'=>0]+$q,array_merge($r['queue']??[],array_map(fn($q)=>['tries'=>0]+$q,$r['failed']??[])));
 unset($r['failed']);
 }
 unset($r);
 writeState('crm',$crm,$rr);$db->commit();
 check(readState('smtp')[1]['enabled'],'Attiva prima la posta SMTP.');
 processQueue(null,3);answer(['ok'=>true]);
 }
 if($op==='reply'){
 require __DIR__.'/mail.php';
 [$cr,$c]=readState('cms');check((int)$v['cmsRev']===$cr&&(int)$v['smtpRev']===readState('smtp')[0],'Impostazioni cambiate. Ricarica il pannello.');
 $db->beginTransaction();[$rr,$crm]=readState('crm',true);
 check($rr===$rev,'Richieste aggiornate. Ricarica il pannello.');
 foreach($crm['reqs'] as &$r)if($r['id']===$v['id']){
 check(trim($v['message'])!==''&&trim($v['subject'])!=='','Completa la risposta.');
 $result=sendLetter($c,2,$crm['people'][$r['p']],$r,$v);
 if($result==='Produzione · accettato da SMTP')$r['status']=2;
 $at=date('d/m/Y H:i');
 $r['replies'][]=$at.' · '.$result."\n".$v['subject']."\n".$v['message'];
 if(str_ends_with($result,'errore SMTP')){
 $job=mailJob(2,$c['routing']['test'],['reply'=>['subject'=>$v['subject'],'message'=>$v['message'],'style'=>$v['style']??null],'i'=>count($r['replies'])-1,'at'=>$at]);
 $job['tries']=1;$r['queue'][]=$job;$result.=', riprovo tra 10 minuti';noteResult($r,$job,$result);
 }
 writeState('crm',$crm,$rr);$db->commit();answer(['ok'=>true,'result'=>$result,'row'=>$r]);
 }
 }
 throw new DomainException('Operazione non valida.');
}catch(Throwable $e){if($db->inTransaction())$db->rollBack();answer(['error'=>errorMsg($e)]);}
$place=['url'=>(isHttps()?'https://':'http://').$_SERVER['HTTP_HOST'].rtrim(dirname($_SERVER['SCRIPT_NAME']),'/').'/'];
if(readOr('place',null)!==$place)putState('place',$place);
purgeExpired();
later(fn()=>processQueue(null,3),true);
[$cmsRev,$cms]=readState('cms');[$crmRev,$crm]=readState('crm');[$smtpRev,$smtp]=readState('smtp');unset($smtp['pass']);
$stats=sql('SELECT daydate,kind,bucket,n FROM @#stats WHERE daydate>=?', [date('Y-m-d',strtotime('-89 days'))])->fetchAll();
$csrf=$_SESSION['csrf'];$login=$account['email'];$engine=$db->getAttribute(PDO::ATTR_SERVER_VERSION);$statsText=STATS_TEXT;
$initial=compact('cmsRev','cms','crmRev','crm','smtpRev','smtp','stats','csrf','prefix','login','engine','statsText');
require __DIR__.'/views/admin.php';
