<?php
use PHPMailer\PHPMailer\PHPMailer;
require_once __DIR__.'/vendor/Exception.php';
require_once __DIR__.'/vendor/PHPMailer.php';
require_once __DIR__.'/vendor/SMTP.php';
function sendLetter($c,$n,$person,$r,$reply=null){
 $m=$c['templates'][$n];$s=$c['settings'];$test=$c['routing']['test'];$smtp=readState('smtp')[1];
 if(!$smtp['enabled']||($n!==2&&!$m['auto']))return 'Disattivato';
 $to=$test?$c['routing']['address']:($n===1?$c['mods'][$r['form']]['recipient']:$person['email']);
 $mode=$test?'Test':'Produzione';
 try{
 $mail=new PHPMailer(true);$mail->isSMTP();$mail->Host=$smtp['host'];$mail->Port=$smtp['port'];
 $mail->SMTPAuth=true;$mail->Timeout=8;$mail->Timelimit=12;
 $mail->Username=$smtp['user'];$mail->Password=openSMTP($smtp['pass']);$mail->CharSet='UTF-8';
 $mail->SMTPSecure=$mail->Port===465?PHPMailer::ENCRYPTION_SMTPS:PHPMailer::ENCRYPTION_STARTTLS;
 $mail->setFrom($s['email'],$s['name']);$mail->addAddress($to);
 if(!$test&&$n===1)$mail->addReplyTo($person['email']);
 $svc=$r['svc']<9?$c['pages'][$r['svc']+5]['name']:'Da definire';
 $fill=fn($v)=>strtr($v,['{nome}'=>explode(' ',$person['name'])[0],'{email}'=>$person['email'],'{servizio}'=>$svc,'{messaggio}'=>$reply['message']??$r['body']]);
 $title=$fill($m['title']);$body=$fill($m['body']);
 if($n===1)$body.="\n\n".implode(' · ',array_filter([$person['name'],$person['email'],$person['tel'],$person['town']]));
 $mail->Subject=($test?'[TEST] ':'').mb_substr(preg_replace('/[\r\n]+/',' ',$reply['subject']??$fill($m['subject'])),0,180);
 $style=$reply['style']??$m['style'];$simple=$style==='Essenziale';$color=$simple?'#f0f5ff':'#103eda';
 $image='';$pic=$c['pages'][5+$r['svc']]['photo']??-1;
 if($style==='Fotografia'&&$pic>=0){
 $path=imagePath($c['gallery'][$pic]['src']);
 if(is_file($path)){$mail->addEmbeddedImage($path,'foto','servizio.'.pathinfo($path,PATHINFO_EXTENSION));$image='<img src="cid:foto" width="160" alt="">';}
 }
 $mail->addEmbeddedImage(rtrim($_SERVER['DOCUMENT_ROOT'],'/').'/assets/'.($simple?'nero':'bianco').'.png','logo','logo.png');
 $foot=$s['name'].' · '.$s['tel'].' · '.$s['email'].' · '.$s['addr'];
 $mail->isHTML(true);$mail->AltBody="$title\n\n$body\n\n$foot";
 $mail->Body='<div style="background:#eff4fb;padding:18px;font:16px/1.6 Arial;color:#112950"><div style="max-width:560px;margin:auto;background:white;border-radius:20px;overflow:hidden"><div style="padding:24px;background:'.$color.'"><img src="cid:logo" width="165" alt="'.h($s['name']).'"></div><div style="padding:28px">'.$image.'<h1 style="font-size:27px">'.h($title).'</h1>'.nl2br(h($body)).'</div><div style="border-top:1px solid #e4ecfc;padding:22px;font-size:13px">'.h($foot).'</div></div></div>';
 $mail->send();return $mode.' · accettato da SMTP';
 }catch(Throwable $e){return $mode.' · errore SMTP';}
}
