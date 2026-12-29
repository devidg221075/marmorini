<?php
// Da pianificare in cPanel ogni 10 minuti: php /home/UTENTE/public_html/nuovo/marmorini-private/cron.php
if(PHP_SAPI!=='cli')exit;
require __DIR__.'/base.php';
dbStart();
upgradeCms();
require __DIR__.'/jobs.php';
purgeExpired();
processQueue(null,20);
