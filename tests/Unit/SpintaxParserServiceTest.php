<?php

use App\Services\SpintaxParserService;

test('it parses simple spintax block', function () {
    $service = new SpintaxParserService;
    $template = '{Hola|Buen día|Saludos} estimado.';

    $result = $service->parse($template);

    expect($result)->toBeIn([
        'Hola estimado.',
        'Buen día estimado.',
        'Saludos estimado.',
    ]);
});

test('it parses nested spintax blocks', function () {
    $service = new SpintaxParserService;
    $template = '{Hola|{Buenos|Muy buenos} días} {amigo|cliente}.';

    $result = $service->parse($template);

    $possibleStarts = ['Hola', 'Buenos días', 'Muy buenos días'];
    $possibleEnds = ['amigo.', 'cliente.'];

    $matched = false;
    foreach ($possibleStarts as $start) {
        foreach ($possibleEnds as $end) {
            if ($result === "{$start} {$end}") {
                $matched = true;
                break 2;
            }
        }
    }

    expect($matched)->toBeTrue();
});

test('it replaces variables correctly', function () {
    $service = new SpintaxParserService;
    $template = '{Hola|Buen día} {cliente}, su saldo es de {monto}.';

    $result = $service->parse($template, [
        'cliente' => 'Darwin Martínez',
        'monto' => 'L. 1,250.00',
    ]);

    expect($result)->toContain('Darwin Martínez')
        ->and($result)->toContain('L. 1,250.00')
        ->and($result)->toMatch('/^(Hola|Buen día) Darwin Martínez, su saldo es de L\. 1,250\.00\.$/');
});

test('it extracts variable placeholders correctly', function () {
    $service = new SpintaxParserService;
    $template = '{Hola|Buen día} {cliente}, su vehículo {placa} tiene cuota pendiente de {monto}.';

    $variables = $service->extractVariables($template);

    expect($variables)->toEqualCanonicalizing(['cliente', 'placa', 'monto']);
});

test('it generates multiple distinct variants when available', function () {
    $service = new SpintaxParserService;
    $template = '{Hola|Buenos días|Qué tal|Estimado} {cliente}, {aviso|recordatorio} de pago.';

    $variants = $service->generateVariants($template, 3, ['cliente' => 'Juan']);

    expect($variants)->toBeArray()
        ->and(count($variants))->toBeGreaterThanOrEqual(1)
        ->and(count($variants))->toBeLessThanOrEqual(3);

    foreach ($variants as $variant) {
        expect($variant)->toContain('Juan');
    }
});
