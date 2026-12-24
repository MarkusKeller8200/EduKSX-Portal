<?php

/*
 * Inertia: nur Abweichungen von der Vorgabe. Seiten im Browserverlauf sind verschlüsselt; beim Abmelden verfällt der
 * Schlüssel, «Zurück» zeigt danach nichts mehr.
 */
return [
    'history' => ['encrypt' => true],
];
