<?php
require __DIR__.'/base.php';
dbStart();[$revision,$c]=readState('cms');$pages=$c['pages'];$p=$pages[$id];$s=$c['settings'];
$tel=preg_replace('/\D/','',$s['tel']);$tel=str_starts_with($s['tel'],'+')?'+'.$tel:'+39'.$tel;
$txt=explode("\n\n",str_replace('{telefono}',$s['tel'],$p['txt']??''));
$robots=$s['live']?'index,follow,max-image-preview:large':'noindex,nofollow';
header('X-Robots-Tag: '.$robots);
function schemaPage(){
 global $id,$p,$s,$tel;
 $data=json_decode(file_get_contents(__DIR__."/views/$id.json"),true);
 foreach($data['@graph'] as &$node){
 if(isset($node['telephone'])){$node['telephone']=$tel;$node['email']=$s['email'];$node['address']['streetAddress']=explode(', 52100',$s['addr'])[0];}
 if(isset($node['isPartOf'])){$node['name']=$p['seo'];$node['description']=$p['description'];}
 }
 return js($data);
}
function questions(){
 global $c,$p;
 $ids=['sanitari'=>[0,1,2],'riscaldamento'=>[3,4,5],'clima'=>[4],'riparazioni'=>[0,6]][$p['key']]??array_keys($c['faq']);$out='';
 foreach($ids as $i){[$q,$a]=$c['faq'][$i];$out.='<details><summary>'.h($q).'</summary><p>'.h($a).'</p></details>';}
 return $out;
}
function picture($i,$field,$class=''){
 global $pages,$c,$base;
 $g=$c['gallery'][$pages[$i][$field]]??null;
 return $g?'<img class="'.h($class).'" src="'.h($base.imageUrl($g['src'])).'" alt="'.h($g['alt']).'" '.($class?'fetchpriority="high"':'loading="lazy"').' width="'.($class==='man'?550:500).'" height="'.($class==='man'?770:500).'">':'';
}
function monthsText($n){return (int)$n===1?'1 mese':(int)$n.' mesi';}
function policyText(){
 global $c;$a=$c['privacySettings'];$out='';
 foreach(explode("\n\n",strtr($c['privacy'],['{email_privacy}'=>$a['mail'],'{conservazione}'=>monthsText($a['months']??12)])) as $v){
 $tag=mb_strlen($v)<75?'h2':'p';$cookie=stripos($v,'Cookie e servizi')===0;
 $out.='<'.$tag.($cookie?' id="cookie"':'').'>'.preg_replace('~\[([^\]\[]+)\]\((https://[^\s()]+)\)~','<a href="$2" target="_blank" rel="noopener">$1</a>',nl2br(h($v))).'</'.$tag.'>';
 }
 if($a['analytics'])$out.='<h2>Statistiche aggregate</h2><p>'.h(STATS_TEXT).'</p>';
 return $out;
}
// Avviso cookie: resta nascosto senza JavaScript e ricompare se cambia l'informativa.
function cookieNotice(){
 global $c,$base;
 if(empty($c['notice']['on']))return '';
 return '<section id="avviso" class="avviso" aria-label="Avviso cookie" data-v="'.count($c['versions']).'" hidden><p>'.nl2br(h($c['notice']['text'])).($c['privacySettings']['analytics']?' Contiamo le visite in forma aggregata, senza cookie.':'').'</p><div><a href="'.$base.'contatti/privacy-policy/#cookie">Leggi l’informativa</a><button type="button" class="pill">Ho capito</button></div></section>';
}
if($id===3||$id===4){
 sessionOpen('FMmodulo',false);$which=$id-3;$mod=$c['mods'][$which];$msg=$_SESSION['success'.$id]??'';unset($_SESSION['success'.$id]);
 $typed=[];$wrong='';
 if($_SERVER['REQUEST_METHOD']==='POST'){
 $nonce=post('nonce');
 // Doppio clic: la richiesta è già registrata.
 if($nonce!==''&&hash_equals($_SESSION['done'.$id]??'',$nonce)){$_SESSION['success'.$id]=$mod['confirm'];redirect('./#richiesta');}
 foreach(['name','email','tel','town','service','message','read'] as $k)$typed[$k]=str_replace("\r\n","\n",post($k));
 $person=['name'=>$typed['name'],'email'=>$typed['email'],'tel'=>$mod['phone']?$typed['tel']:'','town'=>$mod['town']?$typed['town']:''];
 $body=$typed['message'];$policy=(int)post('policy');
 $wrong=match(true){
 !$mod['enabled']=>'Il modulo è sospeso.',
 !hash_equals($_SESSION['csrf'],post('csrf'))||$nonce===''||!hash_equals($_SESSION['form'.$id]??'',$nonce)=>'La pagina era aperta da troppo tempo. Abbiamo tenuto i tuoi dati: controllali e premi di nuovo Invia.',
 post('website')!==''=>'Invio non riuscito. Riprova o chiamaci.',
 $person['name']===''||mb_strlen($person['name'])>120=>'Scrivi nome e cognome.',
 !emailOk($person['email'])=>'Controlla l’indirizzo email.',
 mb_strlen($person['tel'])>40||mb_strlen($person['town'])>100=>'Controlla telefono e comune.',
 $body===''||mb_strlen($body)>3000=>'Scrivi un messaggio, massimo 3000 caratteri.',
 $typed['read']!=='1'=>'Conferma di aver letto l’informativa.',
 $policy!==count($c['versions'])=>'Abbiamo appena aggiornato l’informativa privacy. Dalle un’occhiata e premi di nuovo Invia: i tuoi dati sono ancora qui.',
 limitOver('form',8)=>'Troppi invii ravvicinati. Riprova tra 15 minuti o chiamaci.',
 default=>''
 };
 if($wrong===''){
 $svc=$mod['service']&&$typed['service']!==''?(int)$typed['service']:9;if($svc<0||$svc>9)$svc=9;
 require_once __DIR__.'/jobs.php';
 $on=readState('smtp')[1]['enabled'];$test=$c['routing']['test'];
 $db->beginTransaction();[$rev,$crm]=readState('crm',true);
 $r=['id'=>random_int(100000000,999999999999),'p'=>count($crm['people']),'form'=>$which,'type'=>$which?0:($svc===8?1:2),'svc'=>$svc,'body'=>$body,'status'=>0,'when'=>date('d/m/Y H:i'),'date'=>date('Y-m-d'),'policy'=>$policy,'replies'=>[],'delivery'=>$on?'Invio in corso':'Invii sospesi','queue'=>$on?[mailJob(0,$test),mailJob(1,$test)]:[]];
 $crm['people'][]=$person;array_unshift($crm['reqs'],$r);writeState('crm',$crm,$rev);$db->commit();
 $_SESSION['done'.$id]=$nonce;unset($_SESSION['form'.$id]);$_SESSION['success'.$id]=$mod['confirm'];
 if($on)later(fn()=>processQueue($r['id'],2));
 redirect('./#richiesta');
 }
 http_response_code(422);
 }
}
require_once __DIR__.'/jobs.php';
try{dailyPurge();}catch(Throwable $e){if($db->inTransaction())$db->rollBack();}
if($c['privacySettings']['analytics']&&($_SERVER['HTTP_DNT']??'')!=='1'&&($_SERVER['HTTP_SEC_GPC']??'')!=='1'&&$_SERVER['REQUEST_METHOD']==='GET')try{
 $ua=strtolower($_SERVER['HTTP_USER_AGENT']??'');$ref=parse_url($_SERVER['HTTP_REFERER']??'');$domain=strtolower($ref['host']??'');
 $family=function($ar)use($ua){foreach($ar as $k=>$label)if(str_contains($ua,$k))return $label;return 'Altro';};
 $values=['pages'=>$id,'devices'=>preg_match('/tablet|ipad/',$ua)?'Tablet':(str_contains($ua,'mobile')?'Smartphone':'Computer o altro'),'browsers'=>$family(['edg'=>'Edge','firefox'=>'Firefox','fxios'=>'Firefox','chrome'=>'Chrome','crios'=>'Chrome','safari'=>'Safari']),'systems'=>$family(['android'=>'Android','iphone'=>'iOS','ipad'=>'iOS','windows'=>'Windows','macintosh'=>'macOS','linux'=>'Linux']),'time'=>floor(date('G')/4)*4 . '–' . (floor(date('G')/4)*4+4).' h'];
 $width=(int)($_SERVER['HTTP_SEC_CH_VIEWPORT_WIDTH']??0);
 if($width>0)$values['width']=match(true){$width<400=>'Fino a 399 px',$width<768=>'400–767 px',$width<1024=>'768–1023 px',$width<1440=>'1024–1439 px',default=>'Da 1440 px'};
 $country=strtoupper($_SERVER['GEOIP_COUNTRY_CODE']??'');
 if(preg_match('/^[A-Z]{2}$/D',$country))$values['area']=$country==='IT'?'Italia':'Estero';
 if($domain===strtolower(explode(':',$_SERVER['HTTP_HOST'])[0])){
 $dir=dirname($_SERVER['SCRIPT_NAME'],1+substr_count($p['slug'],'/'));
 foreach($pages as $i=>$a)if(($ref['path']??'')===rtrim($dir,'/').'/'.$a['slug']&&$i!==$id)$values['paths']="$i-$id";
 }else $values['sources']=!$domain?'Diretto o ignoto':(preg_match('/google|bing|duckduckgo|yahoo/',$domain)?'Ricerca':(preg_match('/facebook|instagram|linkedin/',$domain)?'Social':'Altri siti'));
 sql('DELETE FROM @#stats WHERE daydate<?',[date('Y-m-d',strtotime('-89 days'))]);
 foreach($values as $k=>$v)sql('INSERT INTO @#stats VALUES (?,?,?,1) ON DUPLICATE KEY UPDATE n=n+1',[date('Y-m-d'),$k,$v]);
}catch(Throwable $e){}
require __DIR__."/views/$id.php";
