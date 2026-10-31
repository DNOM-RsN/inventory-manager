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
