<?php

// Material de publicidad por tipo de negocio: imágenes (public/img/{clave}) y videos (public/videos/{clave}) hechos con el manual de marca.
// Sale en la página pública /ferreterias, en Admin → Asistente (Mía) y Mía comparte el enlace cuando le preguntan.
return [
    'ferreterias' => [
        'nombre' => 'Ferreterías', 'tipo' => 'ferreteria', 'ruta' => 'ferreterias',
        'videos' => [
            ['ferreteria', '¿Tiene una ferretería?', 'Venta por metro, por kilo o por unidad, cotizaciones y tienda en Google.',
                "¿Tiene una ferretería? 🔨 Venda por metro, por kilo o por unidad, haga cotizaciones y aparezca en Google. Todo desde el celular, con app.\n🎁 1 mes gratis 👉 {enlace}"],
            ['fiados', 'Los fiados, sin cuaderno', 'Quién le debe, cuánto y cómo cobrar por WhatsApp.',
                "¿Los fiados de su ferretería en un cuaderno? 📒 Con LocalPro sabe quién le debe, cuánto y desde cuándo, y les recuerda por WhatsApp.\n🎁 1 mes gratis 👉 {enlace}"],
        ],
        'imagenes' => [
            ['su-ferreteria', 'Su ferretería, en su celular', "Su ferretería, en su celular 🔨 Ventas, caja, inventario y tienda en línea en un solo lugar, con app.\n🎁 1 mes gratis 👉 {enlace}"],
            ['fiados', 'Fíe sin cuaderno', "Fíe sin cuaderno 📒 Sepa quién le debe, cuánto y desde cuándo. Todo desde el celular, con app.\n🎁 1 mes gratis 👉 {enlace}"],
            ['cotizaciones', 'Cotice y venda en un toque', "Cotice y venda en un toque 📄 Mande la cotización en PDF por WhatsApp y, si le dicen que sí, pásela a la caja sin escribir nada otra vez.\n🎁 1 mes gratis 👉 {enlace}"],
            ['por-metro', 'Por metro, por kilo o suelto', "Cable por metro, puntilla por kilo o tornillo suelto 🔩 y el inventario se descuenta solo. Todo desde el celular, con app.\n🎁 1 mes gratis 👉 {enlace}"],
            ['google', 'Que la vean en Google', "Que encuentren su ferretería en Google 🔍 Su tienda en línea con pedidos por WhatsApp. Todo desde el celular, con app.\n🎁 1 mes gratis 👉 {enlace}"],
        ],
    ],
];
