<?php
// Da pianificare in cPanel ogni 10 minuti: php /home/UTENTE/marmorini/marmorini-private/cron.php
if(PHP_SAPI!=='cli')exit;
require __DIR__.'/base.php';
dbStart();
upgradeCms();
require __DIR__.'/jobs.php';
$_SERVER['DOCUMENT_ROOT']=readOr('place',['root'=>dirname(__DIR__).'/www'])['root'];
purgeExpired();
processQueue(null,20);
