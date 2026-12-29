<?php
// Chiamata dalla pagina di conferma: spedisce le email in attesa senza far aspettare chi ha scritto.
require __DIR__.'/marmorini-private/base.php';
dbStart();
require __DIR__.'/marmorini-private/jobs.php';
ignore_user_abort(true);set_time_limit(120);
try{processQueue(null,4);}catch(Throwable $e){if($db->inTransaction())$db->rollBack();error_log('Marmorini: '.$e->getMessage());}
http_response_code(204);
