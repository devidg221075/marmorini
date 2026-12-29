<?php
ini_set('display_errors','0');
date_default_timezone_set('Europe/Rome');
umask(0077);
const CONFIG=__DIR__.'/storage/config.php';
// Cartella pubblica del sito, in radice o in una sottocartella.
define('SITE',dirname(__DIR__));
// Alcuni firewall chiudono HTTPS davanti ad Apache e lo dichiarano con un'intestazione.
function isHttps(){return (!empty($_SERVER['HTTPS'])&&$_SERVER['HTTPS']!=='off')||($_SERVER['HTTP_X_FORWARDED_PROTO']??'')==='https';}
function h($x){return htmlspecialchars((string)$x, ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8');}
function js($x){return json_encode($x,JSON_HEX_TAG|JSON_HEX_AMP|JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR|JSON_INVALID_UTF8_SUBSTITUTE);}
function answer($x){header('Content-Type: application/json');echo js($x);exit;}
function fail($s,$code=400){http_response_code($code);header('Content-Type: text/plain; charset=utf-8');exit($s);}
function redirect($path='./'){header('Location: '.$path,true,303);exit;}
function check($b,$msg='Valori non validi'){if(!$b)throw new DomainException($msg);}
function post($key){return is_string($_POST[$key]??null)?trim($_POST[$key]):'';}
function emailOk($s){return is_string($s)&&strlen($s)<=254&&filter_var($s,FILTER_VALIDATE_EMAIL);}
function passwordHash($s){check(is_string($s)&&strlen($s)>=14&&strlen($s)<=72,'Scegli una password da 14 a 72 byte.');return password_hash($s,PASSWORD_DEFAULT);}
function sessionOpen($name='FMarea',$strict=true){
 session_name($name);ini_set('session.use_strict_mode','1');ini_set('session.gc_maxlifetime','3600');
 session_set_cookie_params(['httponly'=>true,'secure'=>PHP_SAPI!=='cli-server','samesite'=>'Lax','path'=>'/']);
 session_start();$_SESSION['csrf']??=bin2hex(random_bytes(32));
 if($strict&&$_SERVER['REQUEST_METHOD']==='POST'&&!hash_equals($_SESSION['csrf'],post('csrf')))fail('Sessione scaduta. Ricarica la pagina.',403);
}
function csrf(){return '<input type="hidden" name="csrf" value="'.h($_SESSION['csrf']).'">';}
function connectDb($d){
 return new PDO('mysql:host='.$d['host'].';port='.$d['port'].';dbname='.$d['base'].';charset=utf8mb4',$d['user'],$d['pass'],[PDO::ATTR_TIMEOUT=>6,PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,PDO::ATTR_EMULATE_PREPARES=>false,PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC]);
}
function dbStart(){
 global $db,$cfg,$prefix;
 if(!is_file(CONFIG))fail('Sito in preparazione. Installazione da completare.',503);
 $cfg=require CONFIG;$prefix=$cfg['prefix'];$db=connectDb($cfg);
}
function sql($q,$args=[]){global $db,$prefix;$st=$db->prepare(str_replace('@#',$prefix,$q));$st->execute($args);return $st;}
function readState($k,$lock=false){
 $row=sql('SELECT rev,payload FROM @#state WHERE kind=?'.($lock?' FOR UPDATE':''),[$k])->fetch();
 return [(int)$row['rev'],json_decode($row['payload'],true,512,JSON_THROW_ON_ERROR)];
}
function writeState($k,$v,$rev){
 check(sql('UPDATE @#state SET rev=rev+1,payload=? WHERE kind=? AND rev=?',[js($v),$k,$rev])->rowCount()===1,'Dati cambiati nel frattempo. Ricarica prima di modificare.');
}
// Righe facoltative di stato, senza controllo di versione.
function readOr($k,$default){$v=sql('SELECT payload FROM @#state WHERE kind=?',[$k])->fetchColumn();return $v===false?$default:json_decode($v,true,512,JSON_THROW_ON_ERROR);}
// Porta alla versione attuale un sito installato con il primo pacchetto, senza toccare testi personalizzati o pratiche.
function upgradeCms(){
 global $db;
 if(isset(readState('cms')[1]['notice']))return;
 $db->beginTransaction();[$rev,$c]=readState('cms',true);
 if(!isset($c['notice'])){
  $c['notice']=json_decode(file_get_contents(__DIR__.'/seed.json'),true,512,JSON_THROW_ON_ERROR)['notice'];
  $c['privacySettings']['months']??=12;$c['privacySettings']['analytics']=true;$c['privacySettings']['approval']=false;
  $c['privacy']=strtr($c['privacy'],[
   'Alla chiusura eliminiamo i dati che non occorrono per gli altri scopi descritti qui.'=>'Dalla chiusura conserviamo la pratica per altri {conservazione}, in base al nostro legittimo interesse a riprendere il lavoro se ci ricontatti. Poi il sistema la elimina automaticamente. Con lo stesso termine eliminiamo le email collegate. Puoi chiederci di farlo prima.',
   'Non salviamo il contenuto dei campi nel cookie.'=>'Non salviamo il contenuto dei campi nel cookie.'."\n\n".'Quando chiudi l’avviso sui cookie, il browser ricorda la scelta nella propria memoria locale (voce fm-avviso), così non te lo mostriamo a ogni pagina. La voce contiene solo il numero di versione dell’informativa, resta sul tuo dispositivo e puoi cancellarla dalle impostazioni del browser. Per questi strumenti tecnici il consenso non è richiesto.'
  ]);
  $c['versions'][]=strtr($c['privacy'],['{email_privacy}'=>$c['privacySettings']['mail'],'{conservazione}'=>$c['privacySettings']['months'].' mesi'])."\n\nStatistiche aggregate\n\n".STATS_TEXT;
  writeState('cms',$c,$rev);
 }
 $db->commit();
}
// Aggiunge la data del file, così browser e server non riusano CSS e script vecchi.
function asset($path){return $path.'?v='.(@filemtime(SITE.'/'.ltrim($path,'./'))?:1);}
function putState($k,$v){sql('INSERT INTO @#state VALUES (?,1,?) ON DUPLICATE KEY UPDATE rev=rev+1,payload=VALUES(payload)',[$k,js($v)]);}
function canDetach(){return function_exists('fastcgi_finish_request')||function_exists('litespeed_finish_request');}
// Esegue il lavoro dopo aver risposto al browser. Con $detached salta se il server non può staccare la risposta.
function later($work,$detached=false){
 register_shutdown_function(function()use($work,$detached){
  if(session_status()===PHP_SESSION_ACTIVE)session_write_close();
  ignore_user_abort(true);set_time_limit(120);
  if(function_exists('fastcgi_finish_request'))fastcgi_finish_request();
  elseif(function_exists('litespeed_finish_request'))litespeed_finish_request();
  elseif($detached)return;
  global $db;
  try{$work();}catch(Throwable $e){if($db->inTransaction())$db->rollBack();error_log('Marmorini: '.$e->getMessage());}
 });
}
const STATS_TEXT='Per capire quali pagine sono utili, sulla base del legittimo interesse a migliorare il sito, contiamo per 90 giorni pagine, passaggi diretti, canali, fasce orarie e famiglie di browser, sistemi e dispositivi. Se già disponibili, contiamo per fasce la larghezza della finestra e la provenienza Italia o estero. I conteggi non contengono IP, URL di provenienza, cookie o identificativi dei visitatori. Puoi opporti contattandoci o attivando nel browser Do Not Track o Global Privacy Control.';
function limitOver($key,$max){
 global $cfg;
 $win=intdiv(time(),900);
 $id=hash_hmac('sha256',$win.$key.$_SERVER['REMOTE_ADDR'],$cfg['secret']);
 sql('DELETE FROM @#limits WHERE slot < ?',[$win]);
 sql('INSERT INTO @#limits (token,slot,n) VALUES (?,?,1) ON DUPLICATE KEY UPDATE n=n+1',[$id,$win]);
 return sql('SELECT n FROM @#limits WHERE token=?',[$id])->fetchColumn()>$max;
}
function limitRate($key,$max){if(limitOver($key,$max))fail('Troppi tentativi. Riprova tra 15 minuti.',429);}
function errorMsg($e){return $e instanceof DomainException?$e->getMessage():'Operazione non riuscita. Controlla configurazione, permessi e connessione al database.';}
set_exception_handler(function($e){fail(errorMsg($e),500);});
header('X-Content-Type-Options: nosniff');header('X-Frame-Options: DENY');header('Referrer-Policy: strict-origin-when-cross-origin');
header("Content-Security-Policy: default-src 'self'; base-uri 'none'; frame-ancestors 'none'; form-action 'self'; img-src 'self' data:; style-src 'self' 'unsafe-inline'; object-src 'none'");
header('Cache-Control: no-store');
if(PHP_SAPI!=='cli'&&!isHttps()){
 if(PHP_SAPI!=='cli-server'||!in_array($_SERVER['REMOTE_ADDR'],['127.0.0.1','::1']))fail('Usa HTTPS per accedere.',403);
}
function shellPage($title,$content,$msg=''){
 header('X-Robots-Tag: noindex, nofollow');
 echo '<!doctype html><html lang="it"><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><link rel="icon" href="../favicon.svg"><title>'.h($title).' · Marmorini</title><link rel="stylesheet" href="'.asset('../pannello/ui.css').'"><style>body{display:grid;place-items:center;min-height:100vh;padding:24px;background:linear-gradient(125deg,#06255d,#104ef4 60%,#76cbf2)}.gate{width:min(100%,520px);padding:clamp(22px,5vw,44px);border-radius:24px;background:white;box-shadow:0 24px 100px #06255d40}.gate img{width:160px;margin-bottom:25px}.gate h1{font-size:32px;margin:6px 0 22px}.gate small{color:#104ef4}.gate p{line-height:1.55}.gate .btn{justify-content:center}.gate label{min-width:0}</style><body style="background:linear-gradient(130deg,#072153,#104ef4 65%,#66d3f0)"><section class="gate"><img src="../assets/nero.png" alt="Marmorini"><h1>'.h($title).'</h1>'.($msg?'<p role="alert" style="color:#ac3030">'.h($msg).'</p>':'').$content.'</section></body></html>';exit;
}
function field($name,$label,$type='text',$value='',$more='required'){return '<label>'.h($label).'<input type="'.$type.'" name="'.$name.'" value="'.h($value).'" '.$more.'></label>';}
function gateForm($label,$content){return '<form method="post" class="stack">'.csrf().$content.'<button class="btn">'.$label.' →</button></form>';}

function imagePath($name){return str_starts_with($name,'up-')?__DIR__.'/storage/'.$name:SITE.'/assets/'.$name;}
function imageUrl($name){return str_starts_with($name,'up-')?'foto.php?f='.$name:'assets/'.$name;}
function newImage($uri){
 check(preg_match('~^data:image/(png|jpeg|webp);base64,~',$uri),'Formato non supportato.');
 $bin=base64_decode(explode(',',$uri,2)[1],true);check($bin&&strlen($bin)<=5242880,'File oltre 5 MB.');
 $sz=@getimagesizefromstring($bin);
 check($sz&&$sz[0]*$sz[1]<=12500000&&in_array($sz[2],[IMAGETYPE_JPEG,IMAGETYPE_PNG,IMAGETYPE_WEBP]),'Usa immagini JPG, PNG o WebP fino a 12 megapixel.');
 $im=@imagecreatefromstring($bin);$name='up-'.bin2hex(random_bytes(16)).'.webp';
 check($im&&imagewebp($im,imagePath($name),86)&&filesize(imagePath($name))>0,'Conversione immagine non riuscita.');
 return $name;
}

function sealSMTP($text){
 global $cfg;
 $iv=random_bytes(12);
 $data=openssl_encrypt($text,'aes-256-gcm',hex2bin($cfg['secret']),OPENSSL_RAW_DATA,$iv,$tag);
 check($data!==false,'Salvataggio SMTP non riuscito.');
 return base64_encode($iv.$tag.$data);
}
function openSMTP($encoded){
 global $cfg;
 $bin=base64_decode($encoded,true);
 $v=openssl_decrypt(substr($bin,28),'aes-256-gcm',hex2bin($cfg['secret']),OPENSSL_RAW_DATA,substr($bin,0,12),substr($bin,12,16));
 check($v!==false,'Reinserisci la password SMTP.');
 return $v;
}
