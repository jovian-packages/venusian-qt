<?php

namespace Jovian\Toolkits\Qt\UI;

use QEvent;
use QEventFilter;
use QGridLayout;
use QImage;
use QLabel;
use QObject;
use QPixmap;
use QWidget;
use WeakReference;
use QSizePolicy\Policy;
use QEvent\Type as EventType;
use Surface\Engines\PixelMemory;
use Surface\NutsAndBolts\FormatSpec;
use Surface\Toolkits\UI\TKCanvas;
use Surface\Toolkits\ToolkitException;
use Jovian\Toolkits\Qt\UI\Concerns\QtNative;

/**
 * A QLabel that shows a frame from its memory, scaled to the label, inside a host widget of its own. The label's size
 * policy is Ignored on both axes, so a layout never asks for its pixmap's size and the canvas's size is the layout's
 * alone. The host is what the primitive's fill and alignment set a size policy on: they write the native's policy each
 * time, which would take Ignored back from the label, and a label with a pixmap cannot be smaller than it.
 *
 * Each frame is a QImage that borrows the memory, made into a pixmap (the one copy) set to the canvas's scale, and the
 * label shows the whole pixmap: it has no partial update. Nothing here keeps the image.
 *
 * Its size is heard as any view's is, from the host's Resize events; a change of scale alone moves no widget, so the
 * same filter also hears the device pixel ratio change and the screen change, as the window does.
 */
class QtCanvas extends TKCanvas
{
    use QtNative {
        applyWatchSize as private watchResizes;
        releaseNative as private releaseWidget;
    }

    private ?QLabel $label = null;

    /** Hears a change of scale alone, while the size is watched. */
    private ?QEventFilter $scales = null;

    protected function bootstrapNative(): void
    {
        $host = new QWidget();
        $cell = new QGridLayout($host);
        $cell->setContentsMargins(0, 0, 0, 0);

        $this->label = new QLabel();
        $this->label->setScaledContents(true);
        $this->label->setSizePolicy(Policy::IGNORED, Policy::IGNORED);
        $cell->addWidget($this->label, 0, 0);

        $this->adoptNative($host);
    }

    protected function applyWatchSize(bool $on): void
    {
        $this->watchResizes($on);

        if (! $on) {
            $this->dropScaleFilter();

            return;
        }

        if (is_null($this->scales)) {
            $self = WeakReference::create($this);
            $this->scales = new QEventFilter(static function (QObject $watched, QEvent $event) use ($self): bool {
                $type = $event->type();
                if ($type === EventType::DEVICE_PIXEL_RATIO_CHANGE || $type === EventType::SCREEN_CHANGE_INTERNAL) {
                    $self->get()?->sizeChanged();
                }

                return false;
            });
            $this->native->installEventFilter($this->scales);
        }
    }

    private function dropScaleFilter(): void
    {
        if (! is_null($this->scales)) {
            $this->native?->removeEventFilter($this->scales);
            $this->scales = null;
        }
    }

    protected function readPixelSize(): array
    {
        $scale = $this->readScale();

        return [(int) round($this->native->width() * $scale), (int) round($this->native->height() * $scale)];
    }

    protected function readScale(): float
    {
        return $this->native->devicePixelRatioF();
    }

    protected function readFormat(): FormatSpec
    {
        return FormatSpec::bgra8Premultiplied();
    }

    /**
     * @throws ToolkitException When Qt makes no image of the memory (rows not 32-bit aligned, or no address).
     */
    protected function applyMemory(PixelMemory $memory, array $rects): void
    {
        $image = new QImage($memory->address, $memory->width, $memory->height, $memory->stride, QImage\Format::ARGB32_PREMULTIPLIED);
        if ($image->isNull()) {
            throw new ToolkitException("Qt makes no image of {$memory->width} by {$memory->height} pixels, rows of {$memory->stride} bytes, for '{$this->path()}'.");
        }

        $pixmap = QPixmap::fromImage($image);
        $pixmap->setDevicePixelRatio($this->readScale());
        $this->label->setPixmap($pixmap);
    }

    protected function releaseNative(): void
    {
        $this->dropScaleFilter();
        $this->label?->setPixmap(null);
        $this->label = null;
        $this->releaseWidget();
    }
}
