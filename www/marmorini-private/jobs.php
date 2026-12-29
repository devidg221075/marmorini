<?php
// Lavori automatici: cancellazione delle pratiche scadute e reinvio delle email.
// Attese tra un tentativo e il successivo, in secondi. Dopo il quinto l'email resta segnalata nel pannello.
const RETRY=[1=>600,2=>3600,3=>21600,4=>86400];

function mailJob($n,$test,$extra=[]){return ['uid'=>bin2hex(random_bytes(8)),'n'=>$n,'test'=>$test,'tries'=>0,'next'=>time()+600]+$extra;}

function deliveryText($r){
 $out=[];
 foreach(['Cliente','Gestore'] as $n=>$who)if(isset($r['mail'][$n]))$out[]=$who.' · '.$r['mail'][$n];
 return implode(' / ',$out);
}

// Annota l'esito nella pratica: conferma e notifica nel riepilogo, risposta manuale nella prima riga della nota.
function noteResult(&$r,$job,$result){
 if($job['n']===2){
  if(isset($r['replies'][$job['i']]))$r['replies'][$job['i']]=$job['at'].' · '.$result."\n".explode("\n",$r['replies'][$job['i']],2)[1];
  return;
 }
 $r['mail']??=[];$r['mail'][$job['n']]=$result;$r['delivery']=deliveryText($r);
}

// $only: invia subito le email appena create per una pratica. Altrimenti elabora quelle scadute.
function processQueue($only=null,$max=10){
 global $db;
 require_once __DIR__.'/mail.php';
 $count=0;
 while($count<$max&&readState('smtp')[1]['enabled']){
  $c=readState('cms')[1];$test=$c['routing']['test'];$job=null;$drop=false;
  $db->beginTransaction();[$rev,$crm]=readState('crm',true);
  foreach($crm['reqs'] as &$r){
   if($only!==null&&$r['id']!==$only)continue;
   foreach($r['queue']??[] as $k=>$q){
    if($only!==null?$q['tries']>0:$q['next']>time())continue;
    // Un'email reale non va dirottata sulla casella test: aspetta il ritorno in produzione.
    if($test&&!$q['test'])continue;
    $drop=$q['test']&&!$test;$job=$q;
    if($drop){array_splice($r['queue'],$k,1);noteResult($r,$q,'Prova annullata');}
    // Prenota il tentativo, così due processi non inviano la stessa email.
    else{$job['tries']++;$r['queue'][$k]=['tries'=>$job['tries'],'next'=>time()+900]+$q;}
    break 2;
   }
  }
  unset($r);
  if(!$job){$db->rollBack();break;}
  writeState('crm',$crm,$rev);$db->commit();$count++;
  if($drop)continue;
  $r=array_values(array_filter($crm['reqs'],fn($x)=>in_array($job['uid'],array_column($x['queue']??[],'uid'),true)))[0];
  $result=sendLetter($c,$job['n'],$crm['people'][$r['p']],$r,$job['reply']??null);
  $db->beginTransaction();[$rev,$crm]=readState('crm',true);
  foreach($crm['reqs'] as &$r){
   $k=array_search($job['uid'],array_column($r['queue']??[],'uid'),true);
   if($k===false)continue;
   $error=str_ends_with($result,'errore SMTP');
   if($error&&isset(RETRY[$job['tries']])){
    $next=time()+RETRY[$job['tries']];$r['queue'][$k]['next']=$next;
    $result.=', riprovo dalle '.date('H:i \d\e\l d/m',$next);
   }else{
    array_splice($r['queue'],$k,1);
    if($error){$r['failed'][]=$job;$result='Non consegnata dopo '.$job['tries'].' tentativi';}
   }
   noteResult($r,$job,$result);
   if($job['n']===2&&$result==='Produzione · accettato da SMTP'&&$r['status']<2)$r['status']=2;
   break;
  }
  unset($r);
  writeState('crm',$crm,$rev);$db->commit();
 }
 return $count;
}

// Elimina le pratiche chiuse senza lavoro oltre il termine e i contatti rimasti senza richieste.
function purgeExpired(){
 global $db;
 $months=(int)(readState('cms')[1]['privacySettings']['months']??0);
 if($months<1)return 0;
 $limit=date('Y-m-d',strtotime("-$months months"));
 $db->beginTransaction();[$rev,$crm]=readState('crm',true);
 $keep=[];$gone=[];
 foreach($crm['reqs'] as $r){
  if($r['status']===3&&empty($r['job'])&&!empty($r['closed'])&&$r['closed']<=$limit)$gone[$r['p']]=true;
  else $keep[]=$r;
 }
 $n=count($crm['reqs'])-count($keep);
 if(!$n){$db->rollBack();return 0;}
 foreach($keep as $r)unset($gone[$r['p']]);
 $map=[];$people=[];
 foreach($crm['people'] as $i=>$p)if(!isset($gone[$i])){$map[$i]=count($people);$people[]=$p;}
 foreach($keep as &$r)$r['p']=$map[$r['p']];
 unset($r);
 $crm['reqs']=$keep;$crm['people']=$people;
 writeState('crm',$crm,$rev);$db->commit();
 return $n;
}

// Una volta al giorno, alla prima visita utile, anche senza cron.
function dailyPurge(){
 $mark=__DIR__.'/storage/pulizia';
 if(is_file($mark)&&file_get_contents($mark)===date('Y-m-d'))return;
 file_put_contents($mark,date('Y-m-d'),LOCK_EX);
 purgeExpired();
}
