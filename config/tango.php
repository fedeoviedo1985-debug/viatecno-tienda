<?php

return [
    // Gate de seguridad de la Fase F. Con false, la web NUNCA escribe en Tango
    // (solo genera/preview). Se pone en true (TANGO_WRITE_ENABLED=true en .env)
    // recién para la prueba controlada y la operación real, con OK de Federico.
    'write_enabled' => env('TANGO_WRITE_ENABLED', false),
];
