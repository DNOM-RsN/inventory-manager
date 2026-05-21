<?php

namespace Database\Seeders;

use App\Models\CrmTemplate;
use Illuminate\Database\Seeder;

class CrmTemplateSeeder extends Seeder
{
    public function run(): void
    {
        $templates = [
            'payment_reminder' => [
                'Hola {nombre}, te saludamos de Multiservice Solutions. Te recordamos que tu cuota de ${monto} vence el {fecha}. ¡Que tengas un gran día!',
                'Estimado(a) {nombre}, para mantener tu servicio GPS activo sin interrupciones, recuerda realizar tu pago de ${monto} antes del {fecha}.',
                '¡Buen día {nombre}! Evita recargos por mora. Tu pago por el vehículo {vehiculo} vence este {fecha}. Monto: ${monto}.',
                'Aviso de cortesía: Tu mensualidad de monitoreo vence en 48 horas. Puedes realizar tu depósito de ${monto} y enviarnos el comprobante por aquí.',
                'Hola {nombre}, un recordatorio amigable: el pago de tu plan de seguridad vence el {fecha}. Monto a cancelar: ${monto}.',
                'Multiservice Solutions informa: Su fecha límite de pago es el {fecha}. Monto: ${monto}. Gracias por su preferencia.',
                'Estimado cliente, le recordamos que su factura vence pronto. Monto: ${monto}. Si ya realizó su pago, por favor ignore este mensaje.',
                '{nombre}, no olvides tu pago mensual de ${monto} para este {fecha}. ¡Seguimos protegiendo tu camino!',
                'Recordatorio de pago: Plan de Monitoreo. Monto: ${monto}. Vence: {fecha}. Quedamos atentos a tu comprobante.',
                '¡Hola! Te recordamos que tu servicio de seguridad GPS vence este {fecha}. Monto: ${monto}. ¡Saludos!',
            ],
            'promise_followup' => [
                'Hola {nombre}, según lo acordado, hoy es la fecha para tu promesa de pago de ${monto}. ¿Podrías confirmarnos si ya realizaste el depósito?',
                'Estimado(a) {nombre}, estamos atentos a tu comprobante de pago programado para hoy. ¡Muchas gracias!',
                'Hola {nombre}, te escribimos para dar seguimiento a tu compromiso de pago del día de hoy. Quedamos a la espera de la confirmación.',
                'Buen día, {nombre}. ¿Lograste realizar el pago de ${monto} acordado para hoy? Envíanos una foto del voucher por aquí.',
                '{nombre}, recordamos que hoy vence tu promesa de pago. Si tienes algún inconveniente, por favor háznoslo saber.',
                'Seguimiento de Pago: Hola {nombre}, ¿tienes noticias sobre el depósito programado para hoy? ¡Saludos!',
                'Estimado cliente, estamos verificando los ingresos de hoy y aún no vemos tu pago de ${monto}. ¿Nos podrías ayudar con el comprobante?',
                '¡Hola {nombre}! Esperamos que estés bien. Te escribimos para validar el cumplimiento de tu promesa de pago de este día.',
                '{nombre}, quedamos atentos al envío de tu comprobante de hoy para actualizar tu estado en el sistema. ¡Gracias!',
                'Hola, un recordatorio sobre el acuerdo de pago para hoy {fecha}. ¿Podemos contar con tu confirmación!',
            ],
            'contract_renewal' => [
                '¡Hola {nombre}! Te informamos que tu contrato anual de monitoreo vence el {fecha}. ¿Te gustaría renovar por otro año más?',
                'Estimado(a) {nombre}, tu contrato para el vehículo {vehiculo} está próximo a vencer. Contáctanos para mantener tu protección activa.',
                'Aviso de Renovación: Tu plan de seguridad expira el {fecha}. Tenemos promociones especiales por renovación anticipada.',
                'Hola {nombre}, para que tu vehículo nunca deje de estar protegido, te recordamos que tu contrato vence el {fecha}.',
                '¡Felicidades! Has completado un año con nosotros. Tu contrato vence el {fecha}. ¿Hablamos para la renovación?',
                '{nombre}, el servicio para {vehiculo} vencerá pronto. Evita la desactivación del GPS renovando tu contrato antes del {fecha}.',
                'Estimado cliente, tu seguridad es nuestra prioridad. Tu contrato vence en 15 días. ¿Deseas que un asesor te llame?',
                'Hola {nombre}, recuerda renovar tu servicio de monitoreo antes del {fecha} para conservar tu tarifa actual.',
                'Aviso importante: El contrato de monitoreo para tu flota vence el {fecha}. Quedamos a tu disposición para renovar.',
                '{nombre}, no te quedes sin protección. Tu contrato vence este {fecha}. ¡Renueva hoy mismo!',
            ],
            'post_sale' => [
                'Hola {nombre}, ¡gracias por confiar en Multiservice Solutions! ¿Cómo ha sido tu experiencia con el sistema GPS hasta ahora?',
                '¡Bienvenido a la familia, {nombre}! Esperamos que el servicio para tu vehículo {vehiculo} esté cumpliendo tus expectativas.',
                'Hola {nombre}, solo pasamos a saludar y confirmar que tu acceso a la plataforma esté funcionando correctamente. ¿Todo bien?',
                '{nombre}, ¿tienes alguna duda sobre el uso de la App o la plataforma GPS? Estamos aquí para apoyarte.',
                '¡Hola! Gracias por tu reciente compra. ¿Qué te pareció la atención de nuestro técnico instalador?',
                'Estimado(a) {nombre}, nos importa tu opinión. ¿Del 1 al 10, cómo calificarías nuestro servicio de seguridad?',
                'Hola {nombre}, esperamos que estés disfrutando de la tranquilidad de tener tu vehículo monitoreado. ¡Cualquier duda, avísanos!',
                '¡Hola! Queremos asegurarnos de que estés aprovechando todas las funciones de tu GPS. ¿Necesitas una breve capacitación?',
                '{nombre}, gracias por elegirnos. Recuerda que nuestro equipo de monitoreo 24/7 está a tu servicio.',
                'Hola {nombre}, esperamos que tu instalación haya sido satisfactoria. ¿Podemos ayudarte en algo más el día de hoy?',
            ],
        ];

        foreach ($templates as $category => $messages) {
            foreach ($messages as $msg) {
                CrmTemplate::create([
                    'category' => $category,
                    'message' => $msg,
                ]);
            }
        }
    }
}
