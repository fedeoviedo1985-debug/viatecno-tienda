<?php

namespace App\Support\Arca;

/** Falla técnica al hablar con ARCA (reintentable): red, WSAA, servicio caído. */
class ArcaException extends \RuntimeException
{
}
