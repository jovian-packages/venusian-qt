<?php

namespace Jovian\Toolkits\Qt;

use QColor;
use QObject;
use QWidget;
use QStyleHints;
use QApplication;
use QGuiApplication;
use QMessageBox;
use Qt\WidgetAttribute;
use QPalette\ColorRole;
use QPalette\ColorGroup;
use Qt\ColorScheme as QtColorScheme;
use Surface\NutsAndBolts\Color;
use Surface\Toolkits\ToolkitSession;
use Surface\Toolkits\ToolkitException;
use Surface\Contracts\Toolkits\Styling\ColorScheme;
use Surface\Toolkits\Menus\AboutPanel;
use Voyager\Contracts\Core\FrameworkCore;

class QtSession extends ToolkitSession
{
    /** The About box while it is open. Qt has no About panel of its own: this one is built. */
    protected ?QMessageBox $about_box = null;

    public function __construct(
        FrameworkCore $app,
        protected readonly string $application_name,
        protected readonly string $desktop_file_name,
    ) {
        parent::__construct($app);
    }

    /**
     * A box with the application's fields, not modal. Asked again while it is open, the same
     * box comes forward with the new fields.
     */
    public function showAbout(AboutPanel $panel, ?QWidget $over = null): QMessageBox
    {
        if (is_null($this->about_box)) {
            $this->about_box = new QMessageBox($over);
            $this->about_box->setModal(false);
            $this->about_box->setAttribute(WidgetAttribute::DELETE_ON_CLOSE);
            QObject::connect($this->about_box, 'destroyed(QObject*)', function (): void {
                $this->about_box = null;
            });
        }

        $box = $this->about_box;
        $box->setWindowTitle("About {$panel->name}");
        $box->setText(is_null($panel->version) ? $panel->name : "{$panel->name} {$panel->version}");
        $box->setInformativeText(implode("\n\n", array_filter([$panel->copyright, $panel->credits])));
        $box->show();
        $box->raise();
        $box->activateWindow();

        return $box;
    }

    public function aboutBox(): ?QMessageBox
    {
        return $this->about_box;
    }

    protected function bootstrapToolkitLibrary(): void
    {
        $this->application = new Qt()
            ->setQApplicationNames($this->application_name, $this->desktop_file_name)
            ->setTimerBudget();
    }

    /**
     * Qt's own application-wide scheme where ext-qt has QStyleHints::setColorScheme() (Qt 6.8):
     * forced for DARK and LIGHT, unset (the system's) for SYSTEM. On an older Qt, DARK and LIGHT
     * are the Fusion style with the qt.palettes palette of that scheme, and SYSTEM leaves Qt as
     * it is, in the system's scheme: topside applies the scheme once, as the toolkit starts.
     */
    protected function applyColorScheme(ColorScheme $scheme): void
    {
        if (method_exists(QStyleHints::class, 'setColorScheme')) {
            $hints = QGuiApplication::styleHints();

            match ($scheme) {
                ColorScheme::DARK => $hints->setColorScheme(QtColorScheme::DARK),
                ColorScheme::LIGHT => $hints->setColorScheme(QtColorScheme::LIGHT),
                ColorScheme::SYSTEM => $hints->unsetColorScheme(),
            };

            return;
        }

        if ($scheme === ColorScheme::SYSTEM) {
            return;
        }

        $palette = QGuiApplication::palette();
        $colors = (array) config("qt.palettes.{$scheme->value}");
        foreach (['all' => ColorGroup::ALL, 'disabled' => ColorGroup::DISABLED] as $key => $group) {
            foreach ((array) ($colors[$key] ?? []) as $role => $hex) {
                $palette->setColor($group, self::colorRole($scheme, $key, (string) $role), self::qColor(Color::hex((string) $hex)));
            }
        }

        QApplication::setStyle('Fusion');
        QApplication::setPalette($palette);
    }

    /**
     * @throws ToolkitException When the key names no QPalette\ColorRole case.
     */
    private static function colorRole(ColorScheme $scheme, string $group, string $role): ColorRole
    {
        foreach (ColorRole::cases() as $case) {
            if (strtolower($case->name) === $role) {
                return $case;
            }
        }

        throw new ToolkitException("qt.palettes.{$scheme->value}.{$group}.{$role} names no QPalette\\ColorRole case.");
    }

    private static function qColor(Color $color): QColor
    {
        return new QColor(
            (int) round($color->red * 255),
            (int) round($color->green * 255),
            (int) round($color->blue * 255),
            (int) round($color->alpha * 255),
        );
    }
}
