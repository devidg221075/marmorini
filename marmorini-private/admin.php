<?php
require __DIR__.'/base.php';
header('X-Robots-Tag: noindex, nofollow');
if(!is_file(CONFIG))redirect('../installazione/');
sessionOpen();dbStart();[$ar,$account]=readState('account');
$op=post('op');$err='';
if($op==='logout'){$_SESSION=[];session_destroy();answer(["ok"=>true]);}
if($op==='login'){
 limitRate('login',10);
 if(password_verify($_POST['password']??'',$account['hash'])&&strcasecmp(post('email'),$account['email'])===0){
 session_regenerate_id(true);$_SESSION=['rev'=>$ar,'seen'=>time()];redirect();
 }
 $err='Credenziali non valide.';
}
if(($_SESSION['rev']??0)!==$ar||time()-($_SESSION['seen']??0)>3600){
 if($op&&$op!=='login')fail('Sessione scaduta',403);
 shellPage('Area riservata',gateForm('Accedi','<input type="hidden" name="op" value="login">'.field('email','Email','email').field('password','Password','password')),$err);
}
$_SESSION['seen']=time();
if($op)try{
 $v=json_decode(post('data'),true,512,JSON_THROW_ON_ERROR);
 $rev=(int)post('rev');
 if($op==='password'){
 check(password_verify($v['old'],$account['hash'])&&$v['password']===$v['repeat'],'Controlla password attuale e conferma.');
 $account['hash']=passwordHash($v['password']);writeState('account',$account,$ar);$_SESSION=[];session_destroy();answer(['ok'=>true]);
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
 $db->beginTransaction();writeState('cms',$v,$rev);
 if(!$v['privacySettings']['analytics'])sql('DELETE FROM @#stats');$db->commit();answer(['ok'=>true,'uploads'=>(object)$uploads]);
 }
 if($op==='crm'){
 foreach($v['people'] as $p)check(emailOk($p['email'])&&trim($p['name'])!=='','Verifica nome e indirizzo email.');
 foreach($v['reqs'] as $r)check(isset($v['people'][$r['p']])&&$r['type']>=0&&$r['type']<3&&$r['svc']>=0&&$r['svc']<10);
 writeState('crm',$v,$rev);answer(['ok'=>true]);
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
 $r['replies'][]=date('d/m/Y H:i').' · '.$result."\n".$v['subject']."\n".$v['message'];
 writeState('crm',$crm,$rr);$db->commit();answer(['ok'=>true,'result'=>$result,'row'=>$r]);
 }
 }
 throw new DomainException('Operazione non valida.');
}catch(Throwable $e){if($db->inTransaction())$db->rollBack();answer(['error'=>errorMsg($e)]);}
[$cmsRev,$cms]=readState('cms');[$crmRev,$crm]=readState('crm');[$smtpRev,$smtp]=readState('smtp');unset($smtp['pass']);
$stats=sql('SELECT daydate,kind,bucket,n FROM @#stats WHERE daydate>=?', [date('Y-m-d',strtotime('-89 days'))])->fetchAll();
$csrf=$_SESSION['csrf'];$login=$account['email'];$engine=$db->getAttribute(PDO::ATTR_SERVER_VERSION);
$initial=compact('cmsRev','cms','crmRev','crm','smtpRev','smtp','stats','csrf','prefix','login','engine');
require __DIR__.'/views/admin.php';
