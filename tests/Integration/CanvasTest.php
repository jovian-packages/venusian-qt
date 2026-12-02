<?php

declare(strict_types=1);

use Surface\Contracts\Toolkits\Mail\Views\CanvasResized;
use Surface\NutsAndBolts\FormatSpec;

/*
| A canvas on Qt windows that are shown: a widget has a size and a scale only in one. A canvas is a label in a host
| widget; surface() reports its pixel size (its size in units times its window's scale) and the one format it shows,
| and a watched canvas says when its size changes.
*/
afterEach(fn () => closeAll());

/** A window with a canvas that fills it, given time to finish opening and take the size the layout gives it. */
function canvasWindow(): array
{
    $window = openWindow('main', 400, 300);
    $canvas = $window->column('root')->canvas('draw')->fill();
    pumpUntil(fn (): bool => ! in_array(0, $canvas->size(), true));
    pumpFor(0.4);
    takeMail();

    return [$window, $canvas];
}

/** @return list<CanvasResized> */
function canvasResizes(array $mail): array
{
    return array_values(array_filter($mail, fn (object $m): bool => $m instanceof CanvasResized));
}

it('reports its size in pixels, the scale of its own window and the one format Qt takes', function (): void {
    [$window, $canvas] = canvasWindow();

    $surface = $canvas->surface();
    $scale = $window->native()->devicePixelRatioF();
    [$width, $height] = $canvas->size();

    expect($surface->scale())->toBe($scale)
        ->and($surface->size())->toBe([(int) round($width * $scale), (int) round($height * $scale)])
        ->and($width)->toBeGreaterThan(0)
        ->and($surface->formats())->toEqual([FormatSpec::bgra8Premultiplied()]);
});

it('says that its size changed while it is watched, each state once', function (): void {
    [$window, $canvas] = canvasWindow();

    $canvas->watchSize();

    $before = $canvas->size();
    nativeResize($window, 520, 410);
    pumpUntil(fn (): bool => $canvas->size() !== $before);
    pumpFor(0.2);
    $posted = canvasResizes(takeMail());
    $surface = $canvas->surface();
    $states = array_map(fn (CanvasResized $mail): array => [$mail->width, $mail->height, $mail->scale], $posted);

    expect($posted)->not->toBeEmpty();
    foreach ($states as $i => $state) {
        if ($i > 0) {
            expect($state)->not->toBe($states[$i - 1]);
        }
    }

    expect(end($states))->toBe([...$surface->size(), $surface->scale()])
        ->and(end($posted)->path)->toBe($canvas->path());

    pumpFor(0.3);

    expect(canvasResizes(takeMail()))->toBe([]);
});

it('says nothing about its size while it is not watched', function (): void {
    [$window, $canvas] = canvasWindow();

    $before = $canvas->size();
    nativeResize($window, 520, 410);
    pumpUntil(fn (): bool => $canvas->size() !== $before);
    pumpFor(0.2);

    expect(canvasResizes(takeMail()))->toBe([]);
});

it('says nothing about its size once it is removed', function (): void {
    [$window, $canvas] = canvasWindow();
    $canvas->watchSize();
    mailUntil('CanvasResized');
    $canvas->remove();
    takeMail();

    nativeResize($window, 520, 410);
    pumpFor(0.4);

    expect(canvasResizes(takeMail()))->toBe([]);
});
