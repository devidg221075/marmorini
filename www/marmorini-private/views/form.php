<section class="request <?=h($mod['style'])?>">
<h2><?=h($mod['title'])?></h2>
<?php if($msg):?><p id="richiesta" role="status"><?=h($msg)?></p><?php if($ship):?><img src="<?=$base?>posta.php?<?=time()?>" alt="" width="1" height="1" style="position:absolute;opacity:0"><?php endif;?>
<?php elseif(!$mod['enabled']):?><p>Il modulo è temporaneamente sospeso. Chiamaci al <?=h($s['tel'])?>.</p>
<?php else:?>
<?php if($wrong):?><p class="form-error" role="alert"><?=h($wrong)?></p><?php endif;?>
<form id="richiesta" method="post" action="./#richiesta">
<?=csrf()?><?php $_SESSION['form'.$id]??=bin2hex(random_bytes(20));?><input type="hidden" name="nonce" value="<?=h($_SESSION['form'.$id])?>"><input type="hidden" name="policy" value="<?=count($c['versions'])?>">
<input type="text" style="position:absolute;left:-10000px;width:1px" aria-hidden="true" name="website" tabindex="-1" autocomplete="off">
<div class="pair">
<label>Nome e cognome *<input name="name" autocomplete="name" required maxlength="120" value="<?=h($typed['name']??'')?>"></label>
<label>Email *<input type="email" name="email" autocomplete="email" required maxlength="254" value="<?=h($typed['email']??'')?>"></label>
<?php if($mod['phone']):?><label>Telefono<input type="tel" name="tel" autocomplete="tel" maxlength="40" value="<?=h($typed['tel']??'')?>"></label><?php endif;?>
<?php if($mod['town']):?><label>Comune<input name="town" autocomplete="address-level2" maxlength="100" value="<?=h($typed['town']??'')?>"></label><?php endif;?>
</div>
<?php if($mod['service']):?><label>Tipo di impianto<select name="service"><option value="9">Da definire</option>
<?php foreach(array_slice($pages,5,9) as $j=>$service):?><option value="<?=$j?>" <?=($typed?$typed['service']===(string)$j:($_GET['impianto']??'')===$service['key'])?'selected':''?>><?=h($service['name'])?></option><?php endforeach;?>
</select></label><?php endif;?>
<label>Messaggio *<textarea rows="5" name="message" maxlength="3000" required><?=h($typed['message']??'')?></textarea></label>
<p><?=h($mod['notice'])?></p>
<div class="check"><input id="letto" name="read" type="checkbox" value="1" required <?=($typed['read']??'')==='1'?'checked':''?>><label for="letto">Ho letto l’<a href="<?=$base?>contatti/privacy-policy/" target="_blank" rel="noopener">informativa privacy e cookie</a>. *</label></div>
<div class="send"><button class="pill" type="submit">Invia richiesta</button></div>
</form><?php endif;?></section>
