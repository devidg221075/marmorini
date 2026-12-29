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
function policyText(){
 global $c;$a=$c['privacySettings'];$out='';
 foreach(explode("\n\n",str_replace('{email_privacy}',$a['mail'],$c['privacy'])) as $v){
 $tag=mb_strlen($v)<75?'h2':'p';$cookie=stripos($v,'Cookie e servizi')===0;
 $out.='<'.$tag.($cookie?' id="cookie"':'').'>'.nl2br(h($v)).'</'.$tag.'>';
 }
 if($a['analytics'])$out.='<h2>Statistiche aggregate</h2><p>Per capire quali pagine sono utili, sulla base del legittimo interesse a migliorare il sito, contiamo per 90 giorni pagine, passaggi diretti, canali, fasce orarie e famiglie di browser, sistemi e dispositivi. Se già disponibili, contiamo per fasce la larghezza della finestra e la provenienza Italia o estero. I conteggi non contengono IP, URL di provenienza, cookie o identificativi dei visitatori. Puoi opporti contattandoci o attivando Do Not Track.</p>';
 return $out;
}
if($id===3||$id===4){
 sessionOpen('FMmodulo');$which=$id-3;$mod=$c['mods'][$which];$msg=$_SESSION['success'.$id]??'';unset($_SESSION['success'.$id]);
 if($_SERVER['REQUEST_METHOD']==='POST'){
 check(hash_equals($_SESSION['form'.$id]??'missing',post('nonce'))&&post('nonce')!=='missing'&&$mod['enabled']&&post('website')===''&&post('read')==='1'&&(int)post('revision')===$revision,'Modulo aggiornato o incompleto. Ricarica la pagina e riprova.');
 limitRate('form',8);
 $person=['name'=>post('name'),'email'=>post('email'),'tel'=>$mod['phone']?post('tel'):'','town'=>$mod['town']?post('town'):''];
 $body=post('message');check(emailOk($person['email'])&&$person['name']!==''&&$body!==''&&mb_strlen($body)<=3000&&mb_strlen($person['name'])<=120&&mb_strlen($person['tel'])<=40&&mb_strlen($person['town'])<=100,'Controlla i dati inseriti.');
 $svc=$mod['service']?(int)post('service'):9;if($svc<0||$svc>9)$svc=9;
 $db->beginTransaction();[$rev,$crm]=readState('crm',true);
 $r=['id'=>random_int(100000000,999999999999),'p'=>count($crm['people']),'form'=>$which,'type'=>$which?0:($svc===8?1:2),'svc'=>$svc,'body'=>$body,'status'=>0,'when'=>date('d/m/Y H:i'),'date'=>date('Y-m-d'),'policy'=>count($c['versions']),'replies'=>[],'delivery'=>readState('smtp')[1]['enabled']?'Esito da verificare':'Invii sospesi'];
 $crm['people'][]=$person;array_unshift($crm['reqs'],$r);writeState('crm',$crm,$rev);$db->commit();
 unset($_SESSION['form'.$id]);$_SESSION['success'.$id]=$mod['confirm'];session_write_close();
 if($r['delivery']==='Esito da verificare')try{
 require __DIR__.'/mail.php';
 $delivery='Cliente · '.sendLetter($c,0,$person,$r).' / Gestore · '.sendLetter($c,1,$person,$r);
 $db->beginTransaction();[$rev,$crm]=readState('crm',true);
 foreach($crm['reqs'] as &$row)if($row['id']===$r['id'])$row['delivery']=$delivery;
 writeState('crm',$crm,$rev);$db->commit();
 }catch(Throwable $e){if($db->inTransaction())$db->rollBack();}
 redirect('./#richiesta');
 }
}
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
