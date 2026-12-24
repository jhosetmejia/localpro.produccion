<?php

// WhatsApp masivo por la API oficial de Meta (Cloud API). Sin intermediarios: cada negocio conecta su número y le paga sus mensajes a Meta.
return [
    // Configuración de "Registro integrado" (Embedded Signup) de la app de Meta; también se puede poner en Admin → Planes y cobros
    'config_id' => env('META_WA_CONFIG_ID'),

    // Tarifas de Meta para números de Colombia, en dólares por mensaje entregado (vigentes desde el 1-oct-2026).
    // Solo se usan para mostrar un costo aproximado antes de enviar.
    'precios' => ['MARKETING' => 0.0125, 'UTILITY' => 0.0008],
    'tasa_cop' => 3700, // si no hay tasa en Admin → Planes y cobros

    // Envío: mensajes a la vez y segundos mínimos por tanda (los números que siguen en el celular aceptan máximo 20 por segundo)
    'por_tanda' => 10,
    'segundos_tanda' => 0.7,
];
