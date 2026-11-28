<?php

declare(strict_types=1);

use Jovian\Toolkits\Qt\QtSession;
use Jovian\Toolkits\Qt\Qt;
use Surface\Contracts\Toolkits\Styling\ColorScheme;
use Surface\Toolkits\ToolkitException;

it('connects one session for the driver', function (): void {
    $session = session();

    expect($session)->toBeInstanceOf(QtSession::class)
        ->and($session->connected())->toBeTrue()
        ->and($session->application())->toBeInstanceOf(Qt::class)
        ->and(driver()->connect())->toBe($session);
});

it('names the QApplication from config', function (): void {
    session();

    expect(QCoreApplication::applicationName())->toBe('Qt Integration Tests')
        ->and(QGuiApplication::desktopFileName())->toBe(APPLICATION_ID);
});

it('reconnects to the same toolkit library', function (): void {
    $toolkit = session()->application();

    session()->disconnect();
    expect(session()->connected())->toBeTrue()
        ->and(session()->application())->toBe($toolkit);
});

it('draws in the colour scheme it is given: forced for dark and light, the system\'s again for none', function (): void {
    $apply = new ReflectionMethod(QtSession::class, 'applyColorScheme');
    $hints = QGuiApplication::styleHints();
    $system = $hints->colorScheme();

    $apply->invoke(session(), ColorScheme::DARK);
    // A platform with no colour scheme (offscreen) reports UNKNOWN whatever is asked, as Qt
    // documents setColorScheme(): there is nothing to check.
    if ($system === \Qt\ColorScheme::UNKNOWN && $hints->colorScheme() === \Qt\ColorScheme::UNKNOWN) {
        $apply->invoke(session(), ColorScheme::SYSTEM);
        test()->markTestSkipped("The '".QGuiApplication::platformName()."' platform has no colour scheme.");
    }
    expect($hints->colorScheme())->toBe(\Qt\ColorScheme::DARK);

    $apply->invoke(session(), ColorScheme::LIGHT);
    expect($hints->colorScheme())->toBe(\Qt\ColorScheme::LIGHT);

    $apply->invoke(session(), ColorScheme::SYSTEM);
    expect($hints->colorScheme())->toBe($system);
})->skip(! method_exists(QStyleHints::class, 'setColorScheme'), 'QStyleHints::setColorScheme() is Qt 6.8 and later');

it('draws dark and light in the Fusion style with the qt.palettes palette where Qt has no setColorScheme(), and leaves Qt as it is for the system\'s', function (): void {
    $apply = new ReflectionMethod(QtSession::class, 'applyColorScheme');
    $style = (new QWidget())->style()->objectName();
    $before = QGuiApplication::palette();
    $rgba = static function (QPalette\ColorGroup $group, QPalette\ColorRole $role): array {
        $palette = QGuiApplication::palette();
        $palette->setCurrentColorGroup($group);
        $color = $palette->color($role);

        return [$color->red(), $color->green(), $color->blue(), $color->alpha()];
    };
    $hex = static fn (string $hex): array => array_map('hexdec', str_split(ltrim($hex, '#').(strlen(ltrim($hex, '#')) === 6 ? 'ff' : ''), 2));
    $dark = config('qt.palettes.dark');
    $window = $rgba(QPalette\ColorGroup::ACTIVE, QPalette\ColorRole::WINDOW);
    $disabled = $rgba(QPalette\ColorGroup::DISABLED, QPalette\ColorRole::TEXT);

    try {
        $apply->invoke(session(), ColorScheme::SYSTEM);
        expect($rgba(QPalette\ColorGroup::ACTIVE, QPalette\ColorRole::WINDOW))->toBe($window)
            ->and($rgba(QPalette\ColorGroup::DISABLED, QPalette\ColorRole::TEXT))->toBe($disabled)
            ->and((new QWidget())->style()->objectName())->toBe($style);

        foreach (['dark' => ColorScheme::DARK, 'light' => ColorScheme::LIGHT] as $name => $scheme) {
            $apply->invoke(session(), $scheme);

            expect((new QWidget())->style()->objectName())->toBe('fusion')
                ->and($rgba(QPalette\ColorGroup::ACTIVE, QPalette\ColorRole::WINDOW))->toBe($hex(config("qt.palettes.{$name}.all.window")))
                ->and($rgba(QPalette\ColorGroup::INACTIVE, QPalette\ColorRole::WINDOW))->toBe($hex(config("qt.palettes.{$name}.all.window")))
                ->and($rgba(QPalette\ColorGroup::ACTIVE, QPalette\ColorRole::PLACEHOLDER_TEXT))->toBe($hex(config("qt.palettes.{$name}.all.placeholder_text")))
                ->and($rgba(QPalette\ColorGroup::DISABLED, QPalette\ColorRole::TEXT))->toBe($hex(config("qt.palettes.{$name}.disabled.text")))
                ->and($rgba(QPalette\ColorGroup::DISABLED, QPalette\ColorRole::WINDOW))->toBe($hex(config("qt.palettes.{$name}.all.window")));
        }

        config()->set('qt.palettes.dark.all.window', '#102030');
        $apply->invoke(session(), ColorScheme::DARK);
        expect($rgba(QPalette\ColorGroup::ACTIVE, QPalette\ColorRole::WINDOW))->toBe([16, 32, 48, 255]);

        config()->set('qt.palettes.dark.all.no_such_role', '#102030');
        expect(fn () => $apply->invoke(session(), ColorScheme::DARK))
            ->toThrow(ToolkitException::class, 'qt.palettes.dark.all.no_such_role names no QPalette\ColorRole case.');
    } finally {
        config()->set('qt.palettes.dark', $dark);
        QApplication::setStyle($style);
        QApplication::setPalette($before);
    }
})->skip(method_exists(QStyleHints::class, 'setColorScheme'), 'Qt has QStyleHints::setColorScheme() (6.8 and later): the scheme is Qt\'s own');
