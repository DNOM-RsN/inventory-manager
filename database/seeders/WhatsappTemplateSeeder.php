<?php

namespace Database\Seeders;

use App\Models\WhatsappTemplate;
use App\Services\SpintaxParserService;
use Illuminate\Database\Seeder;

class WhatsappTemplateSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $spintax = app(SpintaxParserService::class);

        $templates = [
            [
                'title' => 'Recordatorio Preventivo de Pago',
                'category' => 'payment_reminder',
                'content' => '{Hola|Buen día|Hola qué tal} {cliente}, {esperamos que se encuentre bien|un gusto saludarle}. {Le recordamos que|Queremos avisarle que|Le informamos que} la cuota de su servicio de rastreo GPS {vence el próximo|tiene fecha límite el} {fecha} por un valor de *{monto}*. {Agradecemos su preferencia y puntualidad.|Para su comodidad puede realizar su pago por transferencia o depósito.|Quedamos a su disposición ante cualquier consulta.} 🚗',
            ],
            [
                'title' => 'Aviso de Cuota Vencida / Cobranza',
                'category' => 'payment_reminder',
                'content' => '{Estimado/a|Hola} {cliente}, {le notificamos que|le informamos amablemente que} su servicio de monitoreo GPS {presenta una cuota pendiente de|tiene un saldo por regularizar de} *{monto}* correspondiente al {fecha}. {Le invitamos a realizar su pago para garantizar la continuidad del servicio.|Por favor comparta su comprobante de pago por este medio una vez realizado.|Si ya realizó su pago, por favor ignore este mensaje.} 🙏',
            ],
            [
                'title' => 'Bienvenida y Credenciales de Plataforma',
                'category' => 'welcome',
                'content' => "{¡Bienvenido a nuestro servicio!|Hola {cliente}, le damos la más cordial bienvenida a nuestra plataforma de monitoreo GPS.} {A continuación le compartimos|Aquí tiene} sus credenciales de acceso:\n\n👤 *Usuario:* {usuario}\n🔑 *Contraseña:* {password}\n🌐 *Plataforma:* {url}\n\n{Cualquier consulta técnica estamos a su entera disposición.|Esperamos que disfrute la experiencia con nuestra aplicación.}",
            ],
            [
                'title' => 'Mensaje Automático Fuera de Horario',
                'category' => 'general',
                'content' => '{Hola|Buen día} {cliente}, {gracias por escribirnos|hemos recibido tu mensaje}. En este momento {nuestras oficinas se encuentran cerradas|nuestro equipo está fuera de horario de atención}. {Te responderemos con gusto a primera hora del siguiente día hábil.|Un asesor revisará tu solicitud lo más pronto posible.} ¡{Que tengas un excelente día|Saludos cordiales}! ⏳',
            ],
            [
                'title' => 'Promoción GPS Anual con Descuento',
                'category' => 'marketing',
                'content' => '{¡Hola|Buen día|Hola qué tal} {cliente}! 🔥 {Queremos contarte que tenemos|Aprovecha hoy nuestra} *Promoción Exclusiva*: Adquiere tu dispositivo GPS vehicular con *20% de descuento* en tu suscripción anual. {Incluye instalación, garantía total y plataforma en vivo.|Protege tu inversión con apagado de motor remoto y alertas 24/7.} {¿Te gustaría que te reservemos esta promoción para tu vehículo?|¿Te gustaría agendar tu instalación?}',
            ],
            [
                'title' => 'Oferta 2x1 en Rastreo Vehicular',
                'category' => 'marketing',
                'content' => '{Hola|Estimado/a} {cliente}, {esperamos que estés teniendo un excelente día|un gusto saludarte}. 🚗✨ {Tenemos activa la súper promo 2x1|Queremos premiarte con nuestra promo 2x1}: En la instalación de tu segundo GPS, {te regalamos los primeros 2 meses de plataforma|recibes descuento especial de flotilla}. {¿Te gustaría conocer los detalles para tus vehículos?|¿Cuántos vehículos deseas proteger hoy?}',
            ],
            [
                'title' => 'Seguimiento Paso 1: Interés y Consultas (24h)',
                'category' => 'marketing',
                'content' => '{Hola|Buen día} {cliente}, {un gusto saludarte de nuevo|espero te encuentres muy bien}. {Te escribo para saber si pudiste revisar la información|Quería consultarte si tienes alguna duda sobre el plan de rastreo GPS} que conversamos previamente. {Con gusto te puedo aclarar cualquier detalle o coordinar una prueba.|Quedo a tu total disposición.} 🤝',
            ],
            [
                'title' => 'Seguimiento Paso 2: Cierre y Reserva (48h)',
                'category' => 'marketing',
                'content' => '{Hola|Estimado/a} {cliente}, {te saludo nuevamente|un placer saludarte}. {Solo pasaba a recordarte que los cupos promocionales con descuento que vimos están por finalizar.|Queremos asegurarnos de que no pierdas el precio especial reservado para tu vehículo.} {¿Te gustaría que dejemos programada tu instalación esta semana?|¿Procedemos con la activación de tu servicio?}',
            ],
            [
                'title' => WhatsappTemplate::CREDENTIALS_TITLE,
                'category' => 'welcome',
                'content' => WhatsappTemplate::defaultCredentialsContent(),
            ],
        ];

        foreach ($templates as $data) {
            $variables = $spintax->extractVariables($data['content']);
            WhatsappTemplate::updateOrCreate(
                ['title' => $data['title']],
                [
                    'category' => $data['category'],
                    'content' => $data['content'],
                    'variables' => $variables,
                    'is_active' => true,
                ]
            );
        }
    }
}
