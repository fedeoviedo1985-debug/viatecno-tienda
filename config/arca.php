<?php

// Factura electrónica ARCA (ex AFIP) por Web Services: WSAA (autenticación) + WSFEv1 (CAE).
// La web emite la factura de cada pedido PAGADO (decisión Federico 12/12/2026: el Tango del
// local no tiene módulo de factura electrónica). Todo se configura por .env; el certificado
// y la clave privada viven FUERA de git (storage/app/private/arca).
return [

    // Apagado por defecto: sin esto en true NO se crea ni se emite ninguna factura.
    'habilitado' => (bool) env('ARCA_HABILITADO', false),

    // 'homologacion' (pruebas, sin validez fiscal) | 'produccion' (comprobantes REALES).
    'entorno' => env('ARCA_ENTORNO', 'homologacion'),

    // CUIT emisor (sin guiones) y punto de venta electrónico (Web Services) dado de alta en ARCA.
    'cuit'    => preg_replace('/\D/', '', (string) env('ARCA_CUIT', '')),
    'pto_vta' => (int) env('ARCA_PTO_VTA', 0),

    // Desde este total (IVA incluido) ARCA exige identificar al consumidor final (DNI).
    // Dato de la contadora (16/12/2026): 10 millones. Se actualiza por .env sin tocar código.
    'monto_identificacion' => (int) env('ARCA_MONTO_IDENTIFICACION', 10000000),

    // Datos del emisor que exige el comprobante impreso (no van a ARCA, solo al PDF).
    'emisor' => [
        'domicilio' => env('ARCA_DOMICILIO', ''),
        'iibb'      => env('ARCA_IIBB', ''),
        'inicio'    => env('ARCA_INICIO_ACTIVIDADES', ''),
    ],

    'cert'       => env('ARCA_CERT', storage_path('app/private/arca/certificado.crt')),
    'key'        => env('ARCA_KEY', storage_path('app/private/arca/clave.key')),
    'passphrase' => env('ARCA_KEY_PASS', ''),

    // Ticket de acceso (TA) de WSAA: dura 12 h y ARCA rechaza pedir otro mientras está vigente,
    // así que se persiste en disco (sobrevive a un cache:clear).
    'ta_dir' => storage_path('app/private/arca'),

    'url' => [
        'homologacion' => [
            'wsaa' => 'https://wsaahomo.afip.gov.ar/ws/services/LoginCms?wsdl',
            'wsfe' => 'https://wswhomo.afip.gov.ar/wsfev1/service.asmx?WSDL',
        ],
        'produccion' => [
            'wsaa' => 'https://wsaa.afip.gov.ar/ws/services/LoginCms?wsdl',
            'wsfe' => 'https://servicios1.afip.gov.ar/wsfev1/service.asmx?WSDL',
        ],
    ],

    // Reintentos automáticos de una factura con error técnico (red, ARCA caída).
    'max_intentos' => 12,
];
