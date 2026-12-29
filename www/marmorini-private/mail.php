<?php
use PHPMailer\PHPMailer\PHPMailer;
require_once __DIR__.'/vendor/Exception.php';
require_once __DIR__.'/vendor/PHPMailer.php';
require_once __DIR__.'/vendor/SMTP.php';
// Il mittente è la casella con cui si accede alla posta. Se l'utente non è un'email, vale quella pubblica.
function sender($s,$smtp){return emailOk($smtp['user'])?$smtp['user']:$s['email'];}
function newMailer($s,$smtp){
 $mail=new PHPMailer(true);$mail->isSMTP();$mail->Host=$smtp['host'];$mail->Port=$smtp['port'];
 $mail->SMTPAuth=true;$mail->Timeout=8;$mail->Timelimit=12;
 $mail->Username=$smtp['user'];$mail->Password=openSMTP($smtp['pass']);$mail->CharSet='UTF-8';
 $mail->SMTPSecure=$mail->Port===465?PHPMailer::ENCRYPTION_SMTPS:PHPMailer::ENCRYPTION_STARTTLS;
 $mail->setFrom(sender($s,$smtp),$s['name']);
 return $mail;
}
// $html è già sicuro, $body è testo semplice.
function fillMailer($mail,$s,$title,$body,$html,$simple){
 $mail->addEmbeddedImage(SITE.'/assets/'.($simple?'nero':'bianco').'.png','logo','logo.png');
 $foot=$s['name'].' · '.$s['tel'].' · '.$s['email'].' · '.$s['addr'];
 $mail->isHTML(true);$mail->AltBody="$title\n\n$body\n\n$foot";
 $mail->Body='<div style="background:#eff4fb;padding:18px;font:16px/1.6 Arial;color:#112950"><div style="max-width:560px;margin:auto;background:white;border-radius:20px;overflow:hidden"><div style="padding:24px;background:'.($simple?'#f0f5ff':'#103eda').'"><img src="cid:logo" width="165" alt="'.h($s['name']).'"></div><div style="padding:28px">'.$html.'</div><div style="border-top:1px solid #e4ecfc;padding:22px;font-size:13px">'.h($foot).'</div></div></div>';
}
function sendLetter($c,$n,$person,$r,$reply=null){
 $m=$c['templates'][$n];$s=$c['settings'];$test=$c['routing']['test'];$smtp=readState('smtp')[1];
 if(!$smtp['enabled']||($n!==2&&!$m['auto']))return 'Disattivato';
 $to=$test?$c['routing']['address']:($n===1?$c['mods'][$r['form']]['recipient']:$person['email']);
 $mode=$test?'Test':'Produzione';
 try{
 $mail=newMailer($s,$smtp);$mail->addAddress($to);
 if(!$test&&$n===1)$mail->addReplyTo($person['email']);
 elseif(!$test&&strcasecmp(sender($s,$smtp),$s['email'])!==0)$mail->addReplyTo($s['email'],$s['name']);
 $svc=$r['svc']<9?$c['pages'][$r['svc']+5]['name']:'Da definire';
 $fill=fn($v)=>strtr($v,['{nome}'=>explode(' ',$person['name'])[0],'{email}'=>$person['email'],'{servizio}'=>$svc,'{messaggio}'=>$reply['message']??$r['body']]);
 $title=$fill($m['title']);$body=$fill($m['body']);
 if($n===1)$body.="\n\n".implode(' · ',array_filter([$person['name'],$person['email'],$person['tel'],$person['town']]));
 $mail->Subject=($test?'[TEST] ':'').mb_substr(preg_replace('/[\r\n]+/',' ',$reply['subject']??$fill($m['subject'])),0,180);
 $style=$reply['style']??$m['style'];$image='';$pic=$r['svc']<9?($c['pages'][5+$r['svc']]['photo']??-1):-1;
 if($style==='Fotografia'&&$pic>=0){
 $path=imagePath($c['gallery'][$pic]['src']);
 if(is_file($path)){$mail->addEmbeddedImage($path,'foto','servizio.'.pathinfo($path,PATHINFO_EXTENSION));$image='<img src="cid:foto" width="160" alt="">';}
 }
 fillMailer($mail,$s,$title,$body,$image.'<h1 style="font-size:27px">'.h($title).'</h1>'.nl2br(h($body)),$style==='Essenziale');
 $mail->send();return $mode.' · accettato da SMTP';
 }catch(Throwable $e){return $mode.' · errore SMTP';}
}
// Va sempre all'email di accesso, mai a un cliente, quindi non segue la modalità test.
function sendReset($s,$smtp,$to,$link){
 $mail=newMailer($s,$smtp);$mail->addAddress($to);$mail->Subject='Nuova password per il pannello';
 $body="Apri questo link entro 30 minuti per scegliere una nuova password. Funziona una sola volta.\n\n$link\n\nSe non l’hai chiesto tu, ignora il messaggio. La password attuale resta valida.";
 fillMailer($mail,$s,'Nuova password',$body,'<h1 style="font-size:27px">Nuova password</h1><p>Il link vale 30 minuti e funziona una sola volta.</p><p><a href="'.h($link).'" style="display:inline-block;background:#103eda;color:white;padding:14px 26px;border-radius:40px;text-decoration:none;font-weight:bold">Scegli la password</a></p><p>Se non l’hai chiesto tu, ignora il messaggio. La password attuale resta valida.</p>',false);
 $mail->send();
}
// Spedisce una prova alla casella di test e spiega che cosa è andato storto, senza mostrare credenziali.
function mailCheck($c){
 $s=$c['settings'];$smtp=readState('smtp')[1];$to=$c['routing']['address'];$log=[];
 check($smtp['host']!==''&&$smtp['user']!==''&&$smtp['pass']!=='','Compila server, utente e password, poi salva.');
 check(emailOk($to),'Manca la casella di prova. Inseriscila in Email e notifiche, Destinatari.');
 $about=['server'=>$smtp['host'].' · porta '.$smtp['port'],'from'=>sender($s,$smtp),'to'=>$to];
 try{
  $mail=newMailer($s,$smtp);$mail->SMTPDebug=2;
  $mail->Debugoutput=function($line)use(&$log){if(!str_starts_with($line,'CLIENT'))$log[]=trim($line);};
  $mail->addAddress($to);$mail->Subject='[TEST] Prova di spedizione dal sito';
  fillMailer($mail,$s,'La posta funziona.','Questa prova è partita dal pannello del sito.','<h1 style="font-size:27px">La posta funziona.</h1><p>Questa prova è partita dal pannello del sito.</p>',false);
  $mail->send();
  return $about+['sent'=>true];
 }catch(DomainException $e){$why=$e->getMessage();
 }catch(Throwable $e){
  $all=implode("\n",$log)."\n".$e->getMessage();
  $why=match(true){
   (bool)preg_match("/CN=`([^']+)' did not match/",$all,$m)=>'Il certificato del server vale per un altro nome. Come server SMTP scrivi: '.$m[1],
   (bool)preg_match('/certificate|SSL operation|crypto/i',$all)=>'Il collegamento protetto non riesce. Prova l’altra porta, oppure usa il nome del server indicato dal provider: il certificato potrebbe non coprire questo.',
   (bool)preg_match('/getaddrinfo|name or service|no address/i',$all)=>'Questo server non esiste. Controlla come è scritto.',
   (bool)preg_match('/refused/i',$all)=>'Il server rifiuta il collegamento su questa porta. Prova l’altra.',
   (bool)preg_match('/timed out|timeout|unreachable/i',$all)=>'Il server non risponde. Prova l’altra porta. Se non basta, il provider blocca la posta in uscita dal sito.',
   (bool)preg_match('/\b53[0-9]\b|authenticate/i',$all)=>'Utente o password non accettati. Usa l’indirizzo completo e la password della casella, non quella di cPanel.',
   str_contains($all,'MAIL FROM')=>'Il server non accetta questo mittente. Come utente SMTP scrivi l’indirizzo completo della casella che spedisce.',
   str_contains($all,'recipients failed')=>'Il server rifiuta la casella di prova. Controlla come è scritta.',
   default=>'Il server ha interrotto la spedizione.'
  };
 }
 return $about+['sent'=>false,'why'=>$why,'log'=>mb_substr(implode("\n",array_slice($log,-6)),0,900)];
}
