<?php

namespace Jovian\Toolkits\Qt\Video\Multimedia;

use QUrl;
use QBrush;
use QColor;
use QEvent;
use QIcon;
use QLabel;
use QRectF;
use QSizeF;
use QSlider;
use QObject;
use QWidget;
use QHBoxLayout;
use QVBoxLayout;
use QToolButton;
use QAudioOutput;
use QEventFilter;
use QMediaPlayer;
use QGraphicsView;
use WeakReference;
use QGraphicsScene;
use Qt\FocusPolicy;
use Qt\Orientation;
use QFrame\Shape;
use QGraphicsVideoItem;
use Qt\ScrollBarPolicy;
use QEvent\Type as EventType;
use QStyle\StandardPixmap;
use QMetaObject\Connection;
use QMediaPlayer\MediaStatus;
use QMediaPlayer\PlaybackState;
use Jovian\Toolkits\Qt\Video\QtVideoPlayer;
use Jovian\Toolkits\Qt\Video\QtVideoListener;

/**
 * A host widget holding a QGraphicsView whose scene is one QGraphicsVideoItem fed by a
 * QMediaPlayer (with its QAudioOutput), above a control bar, shown while the view has controls:
 * play or pause, a position slider, the time and the sound, each with Qt's own theme icon. The
 * item is drawn in the view's viewport, an ordinary widget, so the picture scrolls and clips
 * with its parents; QVideoWidget embeds a native window, which on xcb stayed where it was
 * drawn when a scroll view scrolled. The item and the scene follow the view's size. Qt Multimedia
 * has no transport of its own, where AVPlayerView and GtkVideo show theirs. The bar's sound
 * button tells the listener the muting changed; the slider follows the player except while it
 * is held.
 *
 * A stopped QMediaPlayer shows no frame, so with media that has video the player pauses once
 * it loads (its first frame) and at the end (its last frame); a recording stays stopped.
 * play() after the end starts again from the start.
 * Playing is the playing state with media it can play (buffering or buffered): macOS's
 * backend enters the playing state on play() while the media is still loading. Each state or
 * status change recomputes it and reports a change; the stopped state is never a pause. The end
 * reports ended, an error failed with Qt's message. Each start and each stop is reported once.
 */
final class MultimediaVideoPlayer implements QtVideoPlayer
{
    private QWidget $host;

    private QMediaPlayer $player;

    private QAudioOutput $audio;

    private QGraphicsView $picture;

    private QGraphicsScene $scene;

    private QGraphicsVideoItem $item;

    private QEventFilter $resizes;

    private QWidget $bar;

    private QToolButton $toggle;

    private QSlider $scrub;

    private QLabel $time;

    private QToolButton $sound;

    /** @var list<Connection> */
    private array $connections = [];

    /** @var WeakReference<QtVideoListener> */
    private WeakReference $listener;

    /** Playing was reported, and nothing has stopped it since. */
    private bool $playing = false;

    /** Paused on the last frame after the end: play() starts again from the start. */
    private bool $at_end = false;

    /** The slider is held: the player's position does not move it. */
    private bool $scrubbing = false;

    private bool $released = false;

    public function __construct(QtVideoListener $listener)
    {
        $this->listener = WeakReference::create($listener);
        $this->host = new QWidget();
        $this->buildPicture();
        $this->buildBar();

        $column = new QVBoxLayout($this->host);
        $column->setContentsMargins(0, 0, 0, 0);
        $column->setSpacing(4);
        $column->addWidget($this->picture, 1);
        $column->addWidget($this->bar);
        $this->bar->setVisible(false);

        $this->player = new QMediaPlayer($this->picture);
        $this->audio = new QAudioOutput($this->player);
        $this->player->setAudioOutput($this->audio);
        $this->player->setVideoOutput($this->item);

        // The player's slots can outlive the widget while the backend winds down: they reach the
        // player through a weak reference, so a released one is freed.
        $self = WeakReference::create($this);
        $live = static fn (): ?self => ($player = $self->get()) === null || $player->released ? null : $player;
        $this->connections[] = QObject::connect($this->player, 'playbackStateChanged(QMediaPlayer::PlaybackState)', static function () use ($live): void {
            $live()?->report();
        });
        $this->connections[] = QObject::connect($this->player, 'mediaStatusChanged(QMediaPlayer::MediaStatus)', static function () use ($live): void {
            $live()?->statusChanged();
        });
        $this->connections[] = QObject::connect($this->player, 'positionChanged(qint64)', static function (int $ms) use ($live): void {
            $live()?->showPosition($ms);
        });
        $this->connections[] = QObject::connect($this->player, 'durationChanged(qint64)', static function (int $ms) use ($live): void {
            $player = $live();
            if (! is_null($player)) {
                $player->scrub->setRange(0, max(0, $ms));
                $player->showPosition($player->player->position());
            }
        });
        $this->connections[] = QObject::connect($this->player, 'errorOccurred(QMediaPlayer::Error,QString)', static function (int $error, string $message) use ($live): void {
            $player = $live();
            if (! is_null($player)) {
                $player->playing = false;
                $player->listener->get()?->videoFailed($message !== '' ? $message : "Qt Multimedia error {$error}.");
            }
        });
    }

    public function widget(): QWidget
    {
        return $this->host;
    }

    /** The view whose scene holds the video item the player draws into. */
    public function picture(): QGraphicsView
    {
        return $this->picture;
    }

    /** The control bar under the picture. */
    public function controls(): QWidget
    {
        return $this->bar;
    }

    /** The player itself. */
    public function mediaPlayer(): QMediaPlayer
    {
        return $this->player;
    }

    /** The output the sound goes to. */
    public function audioOutput(): QAudioOutput
    {
        return $this->audio;
    }

    public function load(?string $url, bool $muted, bool $loop, bool $controls): void
    {
        $this->setMuted($muted);
        $this->setLoop($loop);
        $this->setControls($controls);

        // An empty URL unloads the media.
        $this->playing = false;
        $this->at_end = false;
        $this->player->setSource(new QUrl($url ?? ''));
        $this->scrub->setRange(0, 0);
        $this->showPosition(0);
    }

    public function play(): void
    {
        if ($this->at_end) {
            $this->player->setPosition(0);
        }
        $this->at_end = false;
        $this->player->play();
    }

    public function pause(): void
    {
        $this->player->pause();
    }

    public function seek(float $seconds): void
    {
        $this->at_end = false;
        $this->player->setPosition((int) round($seconds * 1000));
    }

    public function setMuted(bool $muted): void
    {
        $this->audio->setMuted($muted);
        $this->sound->setIcon($muted ? $this->icon('audio-volume-muted', StandardPixmap::MEDIA_VOLUME_MUTED) : $this->icon('audio-volume-high', StandardPixmap::MEDIA_VOLUME));
        $this->sound->setAccessibleName($muted ? 'Unmute' : 'Mute');
        $this->sound->setToolTip($muted ? 'Unmute' : 'Mute');
    }

    public function setLoop(bool $loop): void
    {
        $this->player->setLoops($loop ? QMediaPlayer::INFINITE_LOOPS : 1);
    }

    public function setControls(bool $controls): void
    {
        $this->bar->setVisible($controls);
    }

    public function position(): float
    {
        return $this->player->position() / 1000;
    }

    public function duration(): ?float
    {
        $duration = $this->player->duration();

        return $duration > 0 ? $duration / 1000 : null;
    }

    public function release(): void
    {
        if ($this->released) {
            return;
        }

        $this->released = true;
        foreach ($this->connections as $connection) {
            QObject::disconnect($connection);
        }
        $this->connections = [];
        $this->player->stop();
    }

    /**
     * The picture: a view with no frame, no scroll bars and no focus (as QVideoWidget), black
     * behind the video, its scene (the view's child) one video item (the scene's); both take
     * the view's size on each resize.
     */
    private function buildPicture(): void
    {
        $this->picture = new QGraphicsView();
        $this->scene = new QGraphicsScene($this->picture);
        $this->item = new QGraphicsVideoItem();
        $this->scene->addItem($this->item);
        $this->picture->setFrameShape(Shape::NO_FRAME);
        $this->picture->setFocusPolicy(FocusPolicy::NO_FOCUS);
        $this->picture->setHorizontalScrollBarPolicy(ScrollBarPolicy::ALWAYS_OFF);
        $this->picture->setVerticalScrollBarPolicy(ScrollBarPolicy::ALWAYS_OFF);
        $this->picture->setBackgroundBrush(new QBrush(new QColor(0, 0, 0)));
        $this->picture->setScene($this->scene);

        $self = WeakReference::create($this);
        $this->resizes = new QEventFilter(static function (QObject $watched, QEvent $event) use ($self): bool {
            if ($event->type() === EventType::RESIZE) {
                $self->get()?->fitPicture();
            }

            return false;
        });
        $this->picture->installEventFilter($this->resizes);
    }

    /** The scene and the video item at the view's size. */
    private function fitPicture(): void
    {
        $width = (float) $this->picture->width();
        $height = (float) $this->picture->height();
        $this->scene->setSceneRect(new QRectF(0.0, 0.0, $width, $height));
        $this->item->setSize(new QSizeF($width, $height));
    }

    /** The control bar: play or pause, the position, the time, the sound. */
    private function buildBar(): void
    {
        $this->bar = new QWidget();
        $row = new QHBoxLayout($this->bar);
        $row->setContentsMargins(0, 0, 0, 0);
        $row->setSpacing(8);
        $this->toggle = $this->barButton($this->icon('media-playback-start', StandardPixmap::MEDIA_PLAY), 'Play');
        $this->scrub = new QSlider(Orientation::HORIZONTAL);
        $this->scrub->setRange(0, 0);
        $this->scrub->setAccessibleName('Position');
        $this->time = new QLabel('0:00 / 0:00');
        $this->sound = $this->barButton($this->icon('audio-volume-high', StandardPixmap::MEDIA_VOLUME), 'Mute');
        $row->addWidget($this->toggle);
        $row->addWidget($this->scrub, 1);
        $row->addWidget($this->time);
        $row->addWidget($this->sound);

        $self = WeakReference::create($this);
        $live = static fn (): ?self => ($player = $self->get()) === null || $player->released ? null : $player;
        $this->connections[] = QObject::connect($this->toggle, 'clicked()', static function () use ($live): void {
            $player = $live();
            is_null($player) || ($player->playing ? $player->pause() : $player->play());
        });
        $this->connections[] = QObject::connect($this->sound, 'clicked()', static function () use ($live): void {
            $player = $live();
            if (! is_null($player)) {
                $muted = ! $player->audio->isMuted();
                $player->setMuted($muted);
                $player->listener->get()?->videoMuted($muted);
            }
        });
        $this->connections[] = QObject::connect($this->scrub, 'sliderPressed()', static function () use ($live): void {
            $player = $live();
            is_null($player) || $player->scrubbing = true;
        });
        $this->connections[] = QObject::connect($this->scrub, 'sliderMoved(int)', static function (int $ms) use ($live): void {
            $live()?->seek($ms / 1000);
        });
        $this->connections[] = QObject::connect($this->scrub, 'sliderReleased()', static function () use ($live): void {
            $player = $live();
            is_null($player) || $player->scrubbing = false;
        });
    }

    /**
     * The icon theme's icon of that freedesktop name, or the style's own where the theme has
     * none (a desktop with no icon theme): the bar always shows its buttons.
     * QIcon::fromTheme(QIcon::ThemeIcon) is Qt 6.7's and looks up the same name, so the name
     * serves every Qt 6.
     */
    private function icon(string $name, StandardPixmap $standard): QIcon
    {
        $icon = QIcon::fromTheme($name);

        return $icon->isNull() ? $this->host->style()->standardIcon($standard) : $icon;
    }

    private function barButton(QIcon $icon, string $name): QToolButton
    {
        $button = new QToolButton();
        $button->setAutoRaise(true);
        $button->setIcon($icon);
        $button->setAccessibleName($name);
        $button->setToolTip($name);

        return $button;
    }

    private function statusChanged(): void
    {
        $this->showFirstFrame($this->player->hasVideo());
        $this->report();
    }

    /**
     * A stopped player shows no frame: paused, it shows the first one once loaded and the last
     * one at the end. Media with no video has no frame and is left stopped: Qt 6.4's GStreamer
     * backend ends a network recording at once when it is paused before its first play().
     */
    private function showFirstFrame(bool $video): void
    {
        if ($video
            && $this->player->mediaStatus() === MediaStatus::LOADED
            && $this->player->playbackState() === PlaybackState::STOPPED) {
            $this->player->pause();
        }
    }

    /**
     * Read whether the media plays from the player, and report a change. The stopped state is
     * never a pause: Qt enters it at the end (the state turns stopped while the status still
     * reads buffered, and END_OF_MEDIA follows), on an error, and on an unload, each reported
     * on its own.
     */
    private function report(): void
    {
        if ($this->player->mediaStatus() === MediaStatus::END_OF_MEDIA && ! $this->at_end) {
            $this->at_end = true;
            $this->playing = false;
            $this->listener->get()?->videoEnded();
            if ($this->player->hasVideo()) {
                $this->player->setPosition(max(0, $this->player->duration() - 1));
                $this->player->pause();
            }
        }

        $state = $this->player->playbackState();
        $playing = $state === PlaybackState::PLAYING
            && in_array($this->player->mediaStatus(), [MediaStatus::BUFFERING, MediaStatus::BUFFERED], true);

        if ($playing && ! $this->playing) {
            $this->playing = true;
            $this->listener->get()?->videoPlaying();
        } elseif (! $playing && $this->playing && $state !== PlaybackState::STOPPED) {
            $this->playing = false;
            $this->listener->get()?->videoPaused();
        }
        $this->toggle->setIcon($this->playing ? $this->icon('media-playback-pause', StandardPixmap::MEDIA_PAUSE) : $this->icon('media-playback-start', StandardPixmap::MEDIA_PLAY));
        $this->toggle->setAccessibleName($this->playing ? 'Pause' : 'Play');
        $this->toggle->setToolTip($this->playing ? 'Pause' : 'Play');
    }

    /** The slider and the time at $ms, unless the slider is held. */
    private function showPosition(int $ms): void
    {
        $this->scrubbing || $this->scrub->setValue($ms);
        $this->time->setText(self::clock($ms).' / '.self::clock($this->player->duration()));
    }

    /** m:ss, or h:mm:ss from an hour. */
    private static function clock(int $ms): string
    {
        $s = intdiv(max(0, $ms), 1000);

        return $s >= 3600 ? sprintf('%d:%02d:%02d', intdiv($s, 3600), intdiv($s % 3600, 60), $s % 60) : sprintf('%d:%02d', intdiv($s, 60), $s % 60);
    }
}
