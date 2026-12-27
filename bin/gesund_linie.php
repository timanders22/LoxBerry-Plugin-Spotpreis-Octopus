<?php
/* Angaben fuer den Healthcheck (bin/healthcheck, gesund.php). */
return array(
    'name' => 'Octopus Dynamic',
    'bibliothek' => 'html/oc_lib.php',
    'lage' => 'oc_gesund_lage',
    'takt' => array('cron.01min'),
    'konfig' => array('octopus.json' => '.backup.json'),
    'vorher' => function () { oc_nur_lesen(true); oc_kein_abruf(true); oc_tmpdir(false); },
);
