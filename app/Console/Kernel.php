<?php

namespace App\Console;

use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Console\Kernel as ConsoleKernel;

class Kernel extends ConsoleKernel
{
    /**
     * Define the application's command schedule.
     *
     * @param  \Illuminate\Console\Scheduling\Schedule  $schedule
     * @return void
     */
    protected function schedule(Schedule $schedule)
    {
        // $schedule->command('inspire')->hourly();
        $schedule->command('wompi:conciliar')->everyTenMinutes()->withoutOverlapping();
        // 2026-12-19: Bre-B con OnePay: pagos pendientes cuyo aviso no llegó
        $schedule->command('onepay:conciliar')->everyFiveMinutes()->withoutOverlapping();
        // Vigilante de errores: si alguien recibe un error, le llega un correo al súper administrador
        $schedule->command('localpro:vigilar-errores')->everyFiveMinutes()->withoutOverlapping();
        $schedule->command('localpro:vigilar-respaldos')->hourlyAt(35)->withoutOverlapping();
        $schedule->command('localpro:vigilar-centro')->everyTenMinutes()->withoutOverlapping(15);
        $schedule->command('localpro:vigilar-centro --resumen')->dailyAt('07:00')->withoutOverlapping();
        // Opiniones y fallas que manda la gente (botón Opinar) + errores del navegador: correo al súper administrador
        $schedule->command('localpro:opiniones --avisar')->everyTenMinutes()->withoutOverlapping();
        // LocalProCut: ciudad aproximada de cada visita (y se borra la IP)
        $schedule->command('localpro:cut-geo')->everyFiveMinutes()->withoutOverlapping();
        // Videos: la subida a YouTube puede tardar minutos, así que corre aparte para no frenar las demás tareas
        // Página de LocalPro: programa lo que haya nuevo en resources/publicaciones/localpro/calendario.json
        $schedule->command('redes:cargar-localpro')->everyFiveMinutes()->withoutOverlapping();
        $schedule->command('redes:foto-localpro')->everyFiveMinutes()->withoutOverlapping();
        $schedule->command('redes:medir-localpro')->everyTwoHours()->withoutOverlapping()->runInBackground();
        $schedule->command('asesores:retomar-curso')->dailyAt('10:10')->timezone('America/Bogota')->withoutOverlapping();
        $schedule->command('asesores:primer-negocio')->dailyAt('09:40')->timezone('America/Bogota')->withoutOverlapping();
        $schedule->command('negocios:listos-plan')->everyFiveMinutes()->timezone('America/Bogota')->between('08:00', '18:00')->withoutOverlapping();
        $schedule->command('negocios:activar')->everyFiveMinutes()->timezone('America/Bogota')->between('08:00', '18:00')->withoutOverlapping();
        $schedule->command('asesores:curso-corto')->everyFiveMinutes()->timezone('America/Bogota')->between('08:00', '18:00')->withoutOverlapping();
        $schedule->command('asesores:solo-prueba')->everyFiveMinutes()->timezone('America/Bogota')->between('08:00', '19:30')->withoutOverlapping();
        $schedule->command('asesores:negocio-semana')->everyFiveMinutes()->timezone('America/Bogota')->between('08:00', '19:30')->withoutOverlapping();
        $schedule->command('lpchat:mensajes-clientes')->everyFiveMinutes()->withoutOverlapping();
        $schedule->command('redes:publicar-programadas')->everyMinute()->withoutOverlapping(15)->runInBackground();
        // Plan B de mensajes: revisa chats nuevos aunque los avisos en tiempo real de Meta no lleguen
        $schedule->command('redes:sincronizar --limite=10')->everyTwoMinutes()->withoutOverlapping(10)->runInBackground();
        // WhatsApp masivo por la API oficial (respeta el horario de la Ley 2300)
        $schedule->command('whatsapp:enviar')->everyMinute()->withoutOverlapping(5)->runInBackground();
        $schedule->command('dian:enviar')->everyMinute()->withoutOverlapping();
        // Correos de fin de prueba (por vencer, vencida, último aviso) con constancia de envío
        // LocalPro gratis: 1 mes por cada emprendedor invitado que cumplió los pasos (antes de los avisos de plan)
        $schedule->command('localpro:referidos-meses')->dailyAt('07:50')->withoutOverlapping();
        $schedule->command('localpro:avisos-plan')->dailyAt('08:10')->withoutOverlapping();
        // Recordatorio a los contadores: declaraciones de sus clientes que vencen hoy o en 3 días
        $schedule->command('contabilidad:recordatorios')->dailyAt('07:20')->withoutOverlapping();
        // Consultorios: recordatorio por correo de las citas de mañana, con enlace para confirmar o cancelar
        $schedule->command('consultorio:recordatorios')->dailyAt('09:05')->withoutOverlapping();
        // Separados por vencer: correo al cliente 3 días antes, el día que vence y al día siguiente
        // LP Chat: los chats guardan 7 días y los estados 24 horas
        $schedule->command('lpchat:limpiar')->hourlyAt(17)->withoutOverlapping(30);
        // 2026-12-12: LocalPro (patrocinador de PFN/NES) le escribe una vez a esa gente; responde la IA de LocalPro
        $schedule->command('lpchat:campana-localpro')->everyFiveMinutes()->withoutOverlapping(10)->runInBackground();
        // LP Chat: copia aquí las fotos de PFN/NES (llegan como enlaces de Backblaze que se vencen)
        $schedule->command('lpchat:fotos')->everyFiveMinutes()->withoutOverlapping(10)->runInBackground();
        $schedule->command('cajas:sin-cerrar')->dailyAt('09:15')->withoutOverlapping();
        $schedule->command('separados:avisos')->dailyAt('09:20')->withoutOverlapping();
        // Prospección: busca firmas contables y su correo; envía la secuencia repartida en el día (lunes a viernes, 8 a 5)
        $schedule->command('prospectos:buscar')->dailyAt('06:30')->withoutOverlapping(60)->runInBackground();
        $schedule->command('prospectos:enviar')->weekdays()->everyFifteenMinutes()->between('08:00', '16:59')->withoutOverlapping(14);
        $schedule->command('prospectos:respuestas')->everyThirtyMinutes()->between('07:00', '21:00')->withoutOverlapping(25);
        $schedule->command('planes:precio-nuevo')->dailyAt('00:10')->timezone('America/Bogota')->withoutOverlapping();
        // Pagos en voz: los pagos avisados traen nombres de clientes; se borran a los 90 días
        $schedule->call(fn () => \App\Models\PagoAnunciado::withoutGlobalScopes()->where('created_at', '<', now()->subDays(\App\Support\PagosVoz::DIAS))->delete())->dailyAt('04:10');
        // Negocios que terminaron la prueba sin pagar: se borran productos, imágenes, ventas… (quedan los datos de contacto)
        $schedule->command('localpro:depurar-pruebas')->dailyAt('04:30')->withoutOverlapping();
        // Comprime las imágenes pesadas que hayan quedado guardadas (libera espacio)
        $schedule->command('imagenes:optimizar --dias=2')->dailyAt('03:40')->withoutOverlapping(120)->runInBackground();
    }

    /**
     * Register the commands for the application.
     *
     * @return void
     */
    protected function commands()
    {
        $this->load(__DIR__.'/Commands');

        require base_path('routes/console.php');
    }
}
