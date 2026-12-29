<?php
require __DIR__.'/base.php';
dbStart();upgradeCms();[$revision,$c]=readState('cms');$pages=$c['pages'];$p=$pages[$id];$s=$c['settings'];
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
// Icone dei nove servizi, nell'ordine delle pagine da 5 a 13.
const SERVICE_ICONS=[
 '<path d="M26 3 8 28h13l-2 17 20-26H26z"/>',
 '<path d="M12 12c-5-4 5-6 1-10m11 10c-5-4 5-6 1-10m11 10c-5-4 5-6 1-10M5 22h3M3 19v6m37 12h4M12 43V46M36 43v3M8 20a4 4 0 0 1 8 0v19a4 4 0 0 1-8 0zM16 20a4 4 0 0 1 8 0v19a4 4 0 0 1-8 0zM24 20a4 4 0 0 1 8 0v19a4 4 0 0 1-8 0zM32 20a4 4 0 0 1 8 0v19a4 4 0 0 1-8 0z"/>',
 '<path d="M24 2v44M18 7l6 6 6-6M18 41l6-6 6 6M5 13l38 22M6 21l8-2-2-8M36 37l-2-8 8-2M5 35l38-22M12 37l2-8-8-2M42 21l-8-2 2-8"/>',
 '<path d="M24 4C17 14 10 21 10 30a14 14 0 0 0 28 0C38 21 31 14 24 4ZM17 31a7 7 0 0 0 7 7"/>',
 '<path d="M25 3c2 9 13 14 13 27a14 14 0 0 1-28 0c0-6 3-10 6-13 1 4 3 6 5 6 4-5 1-12 4-20ZM24 44c-4 0-6-3-6-6 0-4 4-6 6-10 2 4 6 6 6 10 0 3-2 6-6 6Z"/>',
 '<path d="M9 19h31l5 18H3zM6 28h36M19 19l-2 18M30 19l2 18M24 37v7m-8 0h16M17 14a7 7 0 0 1 14 0M24 2v2M12 5l3 3m18 0 3-3M9 14h3m24 0h3"/>',
 '<path d="M12 4v4M3 13h4M5.500 6.500l3 3M12 19a6 6 0 1 1 6-6M18 18h26l-6 26H12zM25 18l-5 26M34.500 18l-5 26M15 31h26"/>',
 '<path d="M24 45V25M18 45h12M20 25h8v-6h-8zM16 17C13 12 9 10 4 10M19 13C18 8 15 5 11 3M32 17c3-5 7-7 12-7M29 13c1-5 4-8 8-10M24 12V4"/>',
 '<path d="M43 13a11 11 0 0 1-15 13L12 42a5 5 0 0 1-7-7l16-16A11 11 0 0 1 34 4l-6 7 1 7 7 1z"/>'
];
function icon($body){return '<svg aria-hidden="true" viewBox="0 0 48 48" stroke="currentColor" fill="none" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round">'.$body.'</svg>';}
function serviceStrip(){
 global $pages,$base;$out='';
 foreach(SERVICE_ICONS as $j=>$body)$out.='<a href="'.$base.$pages[$j+5]['slug'].'">'.icon($body).'<span>'.h($pages[$j+5]['name']).'</span></a>';
 return '<div class="strip"><div class="wrap">'.$out.'</div></div>';
}
// Solo su telefono. Nelle pagine con modulo manca, per non coprire i campi con la tastiera aperta.
function callBar(){
 global $id,$base,$tel,$pages;
 if($id===3||$id===4)return '';
 return '<div class="barra"><a href="tel:'.h($tel).'">'.icon('<path d="M7 5q2-2 6-1l6 10q1 2-1 4l-4 4q4 8 12 12l4-4q2-2 4-1l10 6q1 4-1 6-4 6-13 3C17 40 8 31 4 18Q1 9 7 5Z"/>').'Chiama</a><a class="main" href="'.$base.$pages[4]['slug'].'">Preventivo</a></div>';
}
// Menu unico per tutte le pagine: i nomi seguono quelli del pannello.
function siteMenu(){
 global $id,$pages,$base;
 $link=fn($i,$html)=>'<a href="'.($base.$pages[$i]['slug']?:'./').'"'.($i===$id?' aria-current="page"':'').'>'.$html.'</a>';
 $group=fn($key,$label,$on,$body)=>'<div class="nav-group"><button type="button" class="expand'.($on?' current':'').'" aria-controls="voci-'.$key.'" aria-expanded="false">'.$label.'<svg viewBox="0 0 16 16" aria-hidden="true"><path fill="none" stroke="currentColor" stroke-width="2" d="m3 6 5 5 5-5"/></svg></button><div id="voci-'.$key.'" class="voci '.$key.'" hidden>'.$body.'</div></div>';
 $services='';
 foreach(SERVICE_ICONS as $j=>$icon)$services.=$link($j+5,icon($icon).'<span>'.h($pages[$j+5]['name']).'</span>');
 $services='<div class="mega-grid">'.$services.'</div><div class="mega-foot">'.$link(2,'Tutti i servizi e domande frequenti').'</div>';
 $contacts=$link(3,'<span>Recapiti e assistenza</span>').$link(4,'<span>'.h($pages[4]['name']).'</span>').$link(14,'<span>'.h($pages[14]['name']).'</span>');
 return '<nav id="menu" aria-label="Menu principale">'.$link(0,'Home').$link(1,h($pages[1]['name'])).$group('mega','Servizi',$id===2||($id>=5&&$id<=13),$services).$group('piccolo','Contatti',in_array($id,[3,4,14],true),$contacts).'</nav>';
}
// Avviso cookie: resta nascosto senza JavaScript e ricompare se cambia l'informativa.
function cookieNotice(){
 global $c,$base;
 if(empty($c['notice']['on']))return '';
 return '<section id="avviso" class="avviso" aria-label="Avviso cookie" data-v="'.count($c['versions']).'" hidden><p>'.nl2br(h($c['notice']['text'])).($c['privacySettings']['analytics']?' Contiamo le visite in forma aggregata, senza cookie.':'').'</p><div><a href="'.$base.'contatti/privacy-policy/#cookie">Leggi l’informativa</a><button type="button" class="pill">Ho capito</button></div></section>';
}
if($id===3||$id===4){
 sessionOpen('FMmodulo',false);$which=$id-3;$mod=$c['mods'][$which];$msg=$_SESSION['success'.$id]??'';$ship=$msg&&!empty($_SESSION['spedisci']);if($ship)unset($_SESSION['spedisci']);unset($_SESSION['success'.$id]);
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
 $r=['id'=>random_int(100000000,999999999999),'p'=>count($crm['people']),'form'=>$which,'type'=>$which?0:($svc===8?1:2),'svc'=>$svc,'body'=>$body,'status'=>0,'when'=>date('d/m/Y H:i'),'date'=>date('Y-m-d'),'policy'=>$policy,'replies'=>[],'delivery'=>$on?'Invio in corso':'Invii sospesi','queue'=>$on?array_map(fn($n)=>['next'=>canDetach()?time()+600:time()]+mailJob($n,$test),[0,1]):[]];
 $crm['people'][]=$person;array_unshift($crm['reqs'],$r);writeState('crm',$crm,$rev);$db->commit();
 $_SESSION['done'.$id]=$nonce;unset($_SESSION['form'.$id]);$_SESSION['success'.$id]=$mod['confirm'];
 // Se il server non sa rispondere e poi lavorare, le email partono dalla pagina di conferma.
 if($on&&canDetach())later(fn()=>processQueue($r['id'],2));
 elseif($on)$_SESSION['spedisci']=true;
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
