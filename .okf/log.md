# Log

## 2026-12-02

* **New**: [UI primitives](/architecture/ui-primitives.md): `QtCanvas`, a label in a host widget that shows a topside canvas's frame from its memory, registered for `TKCanvas` in `QtAdapterDriver`. Tests: `tests/Windowless/CanvasTest.php` (the driver makes it, its format) and `tests/Integration/CanvasTest.php` (its pixel size and scale, and its size mail: each state once while watched, nothing unwatched, nothing once removed). Whether the scale events reach a child widget is for a run on two screens.

## 2026-11-28

* **CI**: the Linux cells set `QTWEBENGINE_DISABLE_SANDBOX=1`. The `php-qt` container runs as root, and Chromium will not start as root with its sandbox on: the first web view (the `webview` video driver's) ended the PHP process before Pest reported, in both suites. Qt WebEngine reads the variable when it is set at all (`qEnvironmentVariableIsSet`), so the macOS cells leave it unset. `tests/Integration/DropdownIconTest.php` takes its 32 x 32 red icon from `tests/fixtures/red-32.png`; it drew one with GD, which the image's PHP does not have, and its three cases failed there.

* **Version**: 0.11.3 in composer.json, with ext-qt `^0.11.3`; nothing else changed.
* **Fix**: [UI primitives](/architecture/ui-primitives.md): a recording (media with no video) did not play on the `qt` driver on Qt 6.4.2 (Ubuntu 24.04): the player paused it once loaded, and that Qt's GStreamer backend ends a network mp3 at once on the `play()` after such a pause (raw Qt: paused then played, `END_OF_MEDIA` after 0.2 s; not paused, or on the FFmpeg backend, it plays). The pause at load and at the end is for a video's frame: the player makes it only when `hasVideo()`, which reads true at `LOADED` on GStreamer 6.4.2 and on macOS 6.11.2. Checked on Ubuntu 24.04 through `MultimediaVideoPlayer`: a NASA library mp3 plays with sound, an mp4 pauses on its first frame and plays.

* **Fix**: [UI primitives](/architecture/ui-primitives.md): on xcb (Ubuntu 24.04, Qt 6.4.2) the `qt` video stayed where it was drawn while its scroll view scrolled, and played in jerks: `QVideoWidget` embeds a native window. `MultimediaVideoPlayer` draws into a `QGraphicsVideoItem` in a `QGraphicsView` instead (no frame, no focus, no scroll bars, black behind the video; the scene and the item take the view's size on each resize). Needs ext-qt 341733a. Checked in stargazer2 on Ubuntu 24.04: the video scrolls with the page and plays evenly. `tests/Windowless/VideoManagerTest.php`: Qt 6.11.2 offscreen 5 passed, NTS and ZTS.

* **Fix**: [UI primitives](/architecture/ui-primitives.md): the `qt` video bar showed no play or sound button where Qt has no icon theme (Ubuntu 24.04, a process with no `XDG_CURRENT_DESKTOP`: `QIcon::fromTheme()` gives null icons). Each button takes the theme's icon or, where it is null, the style's own `QStyle::standardIcon()` (ext-qt cdd555f). `tests/Windowless/VideoManagerTest.php`: Qt 6.4.2 offscreen Windowless 29 passed, 3 skipped; Qt 6.11.2, NTS and ZTS: `VideoManagerTest` 5 passed, `VideoTest` 34 passed.

* **Fix**: [UI primitives](/architecture/ui-primitives.md): the `qt` video bar and the search field's glyph took `QIcon\ThemeIcon`, which ext-qt has only on Qt 6.7 and later: on Qt 6.4.2 making a `qt` player threw `Class "QIcon\ThemeIcon" not found` and stopped the app. They pass the freedesktop names instead; Qt's `QIcon::fromTheme(ThemeIcon)` is `fromTheme(themeIconName(icon))` (qtbase 6.11 qicon.cpp), so nothing changes on 6.7 and later (macOS, Qt 6.11.2: each name resolves as its enum did). `VideoManagerTest`: Qt 6.4.2 offscreen 4 passed (it had failed), Windowless 28 passed, 3 skipped; Qt 6.11.2, NTS and ZTS: `VideoManagerTest` 4 passed, `VideoTest` 34 passed. [Config](/api/config.md): `qt.video.driver` reads `QT_VIDEO_DRIVER`, `qt` by default.

* **Update**: [Session](/architecture/session.md), [Config](/api/config.md), [Color scheme on Qt before 6.8](/design/color-scheme.md) (approved, built): `applyColorScheme()` calls `QStyleHints::setColorScheme()` where ext-qt has it; otherwise dark and light are the Fusion style and the `qt.palettes` palette (`config/qt.php`, defaults Qt 6.8.0's `qt_fusionPalette()`), and system leaves Qt as it is. Needs ext-qt a0b4555 and 7e08a2f. `tests/Integration/SessionTest.php`: the scheme case runs where Qt has `setColorScheme()`, a palette case where it does not. Qt 6.4.2 (Ubuntu 24.04, offscreen) and Qt 6.11.2 (cocoa, NTS and ZTS): SessionTest 4 passed, 1 skipped. stargazer2 on Qt 6.4.2 starts with `color_scheme` dark.

* **Creation**: [Color scheme on Qt before 6.8](/design/color-scheme.md): a draft design, waiting for approval. `applyColorScheme()` calls `QStyleHints::setColorScheme()`, which Qt has from 6.8; on Qt 6.4.2 (Ubuntu 24.04) the toolkit stops as it starts. The design: where ext-qt has no `setColorScheme()`, the Fusion style and an application palette from `qt.palettes.dark` / `qt.palettes.light`, whose defaults are Qt 6.8.0's `qt_fusionPalette()`; four ext-qt bindings to add.

## 2026-11-27

* **Fix**: a video played on in a hidden container (a drawer slid away). `QtVideo` watches its widget with a `QEventFilter` and pauses on Qt's hide event, which Qt sends to every widget inside a container it hides; both drivers. `VideoTest`'s hide case on NTS and ZTS.
* **Update**: [UI primitives](/architecture/ui-primitives.md), [Config](/api/config.md), [Video](/design/video.md): `QtVideo` through `QtVideoManager` (`qt.video.driver`): `qt` (`MultimediaVideoPlayer`, the former `QtVideo` code) and `webview` (`WebEngineVideoPlayer`, the media as a `QWebEngineView`'s document; ext-qt 18395eb). `QtAdapterDriver::video()`, `QtWindow::adapter()`. Scripts removed one by one: Qt's `clearAllScripts()` then a navigation segfaults. Windowless 31 and Integration 78 (34 skipped) passed offscreen, `VideoTest` 32 passed on Cocoa, NTS and ZTS.
* **Creation**: [Video](/design/video.md): a draft design for TKVideo on Qt, waiting for approval. A video manager with drivers in this package; `qt` (today's `QtVideo`, moved) the default, `webview` a `QWebEngineView` showing the media as its document. Probe results are in the document. No code yet.
* **Update**: [UI primitives](/architecture/ui-primitives.md): `QtVideo` for topside's `TKVideo` (topside adb4852): `QMediaPlayer`, `QAudioOutput` and `QVideoWidget` with a bar of Qt's theme icons while it has controls; no new bindings. `tests/fixtures/clip.mp4` (1.2 s 160 x 120 H.264, ext-gtk's) and `tone.m4a` (1 s 440 Hz AAC). `VideoTest` 6 passed on Cocoa, NTS and ZTS, three runs each; offscreen it skips. Windowless 27, Integration 78 passed and 8 skipped offscreen, NTS and ZTS.
* **Update**: [UI primitives](/architecture/ui-primitives.md): a dropdown's option icons and icon-only face (topside 1a701c6): a holder with the combo box and an icon-only tool button with its menu (ext-qt `QAction::setIcon`, `QComboBox::setItemIcon`); the combo box sizes to its contents whenever they change (`setSizeAdjustPolicy`). The file-or-theme icon moves to `UI/Support/QtIcon`, shared with the button. `SessionTest`'s colour-scheme case skips on a platform with no colour scheme (offscreen reports `UNKNOWN` whatever is asked); it runs and passes on Cocoa. Windowless 27, Integration 78 passed and 2 skipped offscreen, NTS and ZTS.

## 2026-11-26

* **New**: [UI primitives](/architecture/ui-primitives.md), [Window](/architecture/window.md): topside 9ca0235. A view reports its size (`applyWatchSize()`, a `RESIZE` filter in `QtNative`); a save panel (`showSave()`/`closeSave()`, a window-modal `QFileDialog` in save mode); `QtFlow` on `TKFlow`, in the primitive map: children placed from their size hints, wrapping, minimum height from the lines. No new bindings. `QtFlow`'s minimum width is the widest shown child's box plus the left and right padding. `ViewResizedTest`, `SaveTest`, `FlowTest` (18 cases); Windowless 27, Integration 74 pass, 1 skipped, on 8.4 NTS and ZTS offscreen (`SessionTest`'s colour scheme case fails offscreen as before).
* **Update**: [UI primitives](/architecture/ui-primitives.md): a label truncates (topside dd88b89): the text cut to the label's width with `QFontMetricsF::elidedText` (ext-qt aae5370) on resize, font change and new text; runs cut run by run; minimum width 1, width policy `IGNORED` while not filling. `tests/Integration/LabelTruncateTest.php` (5 cases); Integration 56 pass, 1 skipped, on 8.4 NTS and ZTS offscreen (`SessionTest`'s colour scheme case fails offscreen as before).
* **Update**: [UI primitives](/architecture/ui-primitives.md): margin on a tab page, a split pane and a scroll view's content. Each child there is always in a holder widget whose layout's contents margins are its margin; a hidden pane is hidden with its child. `tests/Integration/MarginTest.php` 14 cases; Integration 51 pass, 1 skipped, on 8.4 NTS and ZTS offscreen (`SessionTest`'s colour scheme case fails offscreen as before). Checked in the app on Qt offscreen: the story's 780 pt column centred in its scroll view (x 113 of 1006).
* **Update**: [UI primitives](/architecture/ui-primitives.md): margin on every kind in a column, row, overlay, grid and fixed. The parent keeps it (`QtHeldMargin`): a nested `QHBoxLayout` holder whose contents margins are the margin, or the frame moved in a fixed; the five sheet-margin kinds are `QtKeepsOwnMargin` and keep theirs. No new bindings. `tests/Integration/MarginTest.php` (11 cases) on 8.4 NTS and ZTS, offscreen; Integration 48 pass, 1 skipped, and `SessionTest`'s colour scheme case fails offscreen as it did before this change (offscreen reports `UNKNOWN`).
* **Update**: [Session](/architecture/session.md), [Menu bar](/architecture/menu-bar.md): `applyColorScheme()` through `QStyleHints` (needs ext-qt d8a404d); `StandardKind::PASTE_AND_MATCH_STYLE` is `paste()` on a line edit or plain text edit. Tests in `tests/Integration/SessionTest.php` and `tests/Windowless/MenuBarTest.php`.

* **Update**: [UI primitives](/architecture/ui-primitives.md): `QtScrollView` reports scrolling from its bars' `valueChanged(int)`, the position from each bar's value, page step and maximum (needs ext-qt 1729b39). `tests/Integration/ScrollViewWatchTest.php` (3 cases) on 8.4 NTS and ZTS.
* **Update**: [UI primitives](/architecture/ui-primitives.md), [Window](/architecture/window.md): `ButtonStyle::HELP` drawn as DEFAULT (Qt has no help button); `openUrl()` through `QDesktopServices`. Pest 27 windowless, 34 integration (1 skipped) on 8.4 NTS and ZTS.

## 2026-11-25

* **Fix**: [Window](/architecture/window.md): an alert's text that looked like HTML showed as HTML in Qt's own box; the box is `PLAIN_TEXT` now (needs ext-qt 52cd709). `tests/Integration/AlertTest.php` (6 pass, 1 skipped on macOS) on 8.4 NTS and ZTS.
* **Update**: [Window](/architecture/window.md): alerts (topside 85ef6af), a window-modal `QMessageBox` (an `NSAlert` sheet on macOS); plain text keeps it native. `tests/Integration/AlertTest.php` (5 pass, 1 skipped on macOS) on 8.4 NTS and ZTS.
* **Fix**: [UI primitives](/architecture/ui-primitives.md): an appearing move (MOVE_*) painted the widget in place before it slid in (measured: three paints at rest over 47 ms, then a jump to the edge): the container's layout pass, asked for after `applyVisible()` returns, put it back where it rests. It is now drawn at opacity 0 until the next turn of the loop, when every pending layout is applied (`sendPostedEvents(null, LayoutRequest)`), then measured and started from the edge, and drawn again on the animation's first `valueChanged`. First paint now at x=927 of 1024, sliding. Pest 27 windowless, 28 integration on 8.4 NTS and ZTS.
* **Fix**: [UI primitives](/architecture/ui-primitives.md): in a column, a child aligned across or filling up to a maximum width sits in a row of its own (`QtBoxChildren`), so Qt measures its height at the width it gets: wrapped text in a centred, capped column no longer gets too little height, and what follows no longer overlaps it (a video story's credit band over the player). Needs ext-qt 3ac68d5 / eb6c7d3. `tests/Integration/ColumnPlacementTest.php` (4 cases; fails on the old code); Pest 27 windowless, 28 integration on 8.4 NTS and ZTS.
* **Fix**: [UI primitives](/architecture/ui-primitives.md): a web view opened by a click blanked the whole window on Qt (Qt recreates the window's surface for the QQuickWidget inside an input event). `Qt` sets `QT_WIDGETS_RHI=1` if unset and `AA_ShareOpenGLContexts` before creating the `QApplication`. Checked in the real app: story, player, playing video, bottom of the page.
* **New**: [UI primitives](/architecture/ui-primitives.md): `QtWebView` on topside's `TKWebView` (c0bb08a), in the primitive map: a `QWebEngineView`, url/title/loading read from its page, `loadingChanged` posts `WebViewLoaded` / `WebViewFailed` with Qt's error string; needs ext-qt 1f55bfe. **New**: button padding (`applyPadding`), a per-side style sheet `padding` that replaces the adapter's own and restores it when cleared. Checked entry with the numbers; `tests/Integration/WebViewTest.php` (4 cases).
* **Fix**: [UI primitives](/architecture/ui-primitives.md): a scroll view is transparent, as on the other toolkits: its viewport and the widget it holds no longer fill the palette's window colour (`setAutoFillBackground(false)`; `QScrollArea::setWidget()` had turned it on), so a column's background shows through; a background set on the scroll view still paints. Needs ext-qt 43f9f95 (`QWidget::setAutoFillBackground`, `QScrollArea::viewport`). 5 real-window pixel checks and the Pest suite pass on 8.4 NTS and ZTS.
* **Update**: [UI primitives](/architecture/ui-primitives.md): homogeneous columns and rows (topside 2b5ee38): each child stretch 1 and `IGNORED` along the axis, so Qt shares the room equally whatever the children's sizes; off restores each child's stretch and policy. 10 real-window checks and the Pest suite (27 windowless, 20 integration) pass on 8.4 NTS and ZTS.
* **Update**: [UI primitives](/architecture/ui-primitives.md): topside b83f741 on Qt. Label runs as Qt rich text (escaped, `<b>`, `<i>`, coloured spans, `white-space: pre-wrap`), plain text again on `setText()`. Maximum size as `setMaximumWidth/Height` (ext-qt e8c174d); a filling column, row or overlay makes its own layout prefer the maximum, so centred it takes its room up to it. A button's icon position stays leading: Qt has no trailing icon on a push button. A drawer built visible and played with `playAppear()` (topside a3245fd) slides in eased from the right over the one under it, as the toggle does; no change was needed, 7 more real-window checks. 20 real-window checks and the Pest suite (27 windowless, 20 integration) pass on 8.4 NTS and ZTS.
* **Update**: [UI primitives](/architecture/ui-primitives.md): a move follows topside's curve (81fdf27): a `BEZIER_SPLINE` `QEasingCurve` with one cubic segment (ext-qt c65bd19), easeOutQuint in, easeInQuint out, in place of OutCubic and InCubic. A 1 s move is 0.82 of the way in at 0.3 s (the curve gives 0.832) and 0.993 at 0.7 s; out mirrored. 11 real-window checks and the Pest suite (27 windowless, 20 integration) pass on 8.4 NTS and ZTS.
* **Update**: [UI primitives](/architecture/ui-primitives.md): clickable groups (topside 22f5126) on every Qt group, through a watching `QEventFilter` on the group's widget: a left press that reached it and a release inside post `GroupClicked`; controls keep their own clicks, labels and pictures pass theirs. Move transitions (`MOVE_RIGHT`/`LEFT`/`TOP`/`BOTTOM`): a `pos` animation of one own width or height, `OutCubic` in and `InCubic` out (ext-qt c193382), no fade, hidden when it finishes; FADE and SLIDE unchanged. 25 real-window checks with real clicks and the Pest suite (27 windowless, 20 integration) pass on 8.4 NTS and ZTS.
* **Update**: [UI primitives](/architecture/ui-primitives.md): `QtOverlay` on topside's `TKOverlay` (c6a57e2, 951f8b1), in the primitive map: a one-cell `QGridLayout`, children raised back to front, a child filling both ways `IGNORED` so it never sizes the overlay. Per-corner radius as the four `border-*-radius` sheet properties (the single radius writes them too). Clip unshown (Qt Widgets clip to the rectangle only); a picture with corners is drawn rounded through a `QPainterPath` into a transparent pixmap (ext-qt `QPainter` on `QPixmap`). 28 real-window checks and the Pest suite (27 windowless, 20 integration) pass on 8.4 NTS and ZTS.

## 2026-11-24
* **Fix**: [UI primitives](architecture/ui-primitives.md): a search field's leading glyph is `QIcon::ThemeIcon::SYSTEM_SEARCH`, the plain magnifier on macOS; `EDIT_FIND` drew a document with a magnifier. Seen in a real window.

* **Update**: [UI primitives](/architecture/ui-primitives.md): a label or link with a margin has `QLabel::setIndent(0)` (ext-qt 53b591e), so its hint grows by exactly the margin; -1 again when the margin goes. The text input hands topside the text Qt cut to a maximum length (`cutTo()`, topside 9d9e6f1) from `applyValue()` and `applyMaxLength()`, the latter inside `write()` since Qt signals the cut as `textChanged`; nothing is posted. A window's `column()` with `Insets` padding works unchanged. 14 real-window checks and the Pest suite (27 windowless, 20 integration) pass on 8.4 NTS and ZTS.
* **Update**: [UI primitives](/architecture/ui-primitives.md): topside's new settings, with Qt's own API only. Padding per side, live, on column, row, grid and tab pages; margin as a style sheet `margin` on label, link, check box, text input and progress bar (measured: the only kinds whose sheet box Qt keeps without changing the control), unshown elsewhere; cursor, tooltip and border on every primitive (a border keeps `STYLED_BACKGROUND` on, and takes the place of the scroll view's and the button's own); button borderless and link styles, font, colour, alignment, icon and default role (cancel unshown: no native cancel button outside a dialog); search, borderless, read-only and maximum length on the text input; link colour on the anchor. 83 real-window checks pass on 8.4 NTS and ZTS; Pest 27 windowless and 20 integration pass on both.
* **Version**: 0.11.2 in composer.json, with ext-qt `^0.11.2`; venusian/framework and venusian/topside required at `^0.11.0`, and the `../../venusian/*` path repository dropped.
* **CI**: `.github/workflows/tests.yml` runs the Windowless and Integration suites, each in its own process, offscreen, on ubuntu-24.04 and macos-15, PHP 8.4 and 8.5, NTS and ZTS. ext-qt is built from its `0.11.x` branch and venusian/topside resolved from its `0.11.x` checkout. Linux cells run in `usftechacg/php-qt:<php>-<ts>` (PHP and Qt preinstalled); macOS installs Homebrew's `qt`.
* **README**: house style (badges, about, learning, AI note, contributing, conduct, security, license); the reference lives in the docs guides.

## 2026-11-22

* **Creation**: [Menu bar](/architecture/menu-bar.md): `QtMenuBar` on topside's `TKMenuBar`, with Qt's own menu API only; needs ext-qt `e3d2a60` (`QWidget::insertAction`, `removeAction`). [Window](/architecture/window.md) reports activation and deactivation to topside's menus; [Testing](/runbooks/testing.md) gains the Windowless suite. 27 windowless and 20 integration checks pass offscreen on 8.4 NTS and ZTS.
* **Update**: [UI primitives](/architecture/ui-primitives.md): list, collection and tree on Topside's TK classes, in the primitive map.
* **Update**: [UI primitives](/architecture/ui-primitives.md): table and text area on Topside's TK classes, in the primitive map.
* **Update**: [UI primitives](/architecture/ui-primitives.md): scroll view, tab view, split view and grid on Topside's TK classes, in the primitive map.
* **Update**: [UI primitives](/architecture/ui-primitives.md): separator, progress bar, spinner, slider, toggle button, segmented control and image on Topside's TK classes, in the primitive map.

## 2026-11-21

* **Update**: [UI primitives](/architecture/ui-primitives.md): text input, combo box, date picker and link on Topside's TK classes; text styling moved from the label to `QtText`. 30 real-window checks pass.
* **Update**: [UI primitives](/architecture/ui-primitives.md): check box, switch and dropdown on Topside's `TKCheckbox`, `TKToggle`, `TKDropdown`, in the primitive map. 11 real-window checks pass.
* **Creation**: [UI primitives](/architecture/ui-primitives.md): column, row, fixed, label and button on Topside's TK classes; the driver declares the primitive map and the window mounts the content column. 35 real-window harness checks pass. Commit f743cc7, 7dd0367.
* **Update**: [Session](/architecture/session.md) rewritten for the Surface toolkit layer: `Qt` (the Toolkit), `QtSession`, `QtAdapterDriver` replace the bridge session and driver; the window list and after-pump settle are Topside's. Commit `c25d167`.
* **Creation**: [Window](/architecture/window.md): `QtWindow` on Topside's `ToolkitWindow` lifecycle (`allowsUserClose()`, `closeNative()`, `releaseNative()`, `resized()`); gains `isOpen()` and `size()`. Checked in a scratch topside-dev: open, resize from code, confirm-close and `close()` post the right mail.
* **Update**: [Config](/api/config.md): keys are now `qt.application_id`, `qt.application_name`, `qt.loop_drain_limit`; the provider is on `ToolkitAdapterServiceProvider` and builds no driver until `toolkits.default` asks for `qt`.
* **Deprecation**: [Windows and menus](/architecture/windows-and-menus.md) and [Primitives](/architecture/primitives.md) describe code now under `deprecated/` and `deprecated2/`; kept for history.
* Not reviewed: [Testing](/runbooks/testing.md) still describes the bridge-era helpers; `tests/Pest.php` builds the new driver, and the suite was not run.

## 2026-11-19

* `QtCanvas` offers kind `qt.widget`, its own `QWidget`, on every platform; the embedded `QWindow`, the macOS-only check and `appkit.view` are gone. Asking for the handle adds nothing; checked in a hidden window, and the check fails when asking adds a child. [primitives](architecture/primitives.md)
* On macOS `QtCanvas` offers a native handle, kind `appkit.view`, the `NSView` of a `QWindow` embedded in the canvas. Checked in a hidden window: the address is that view. No kind on Linux until a presenter has worked on what `winId()` returns there. [primitives](architecture/primitives.md)

## 2026-11-10

* [Primitives](architecture/primitives.md): web view (`QtWebView`, `TKWebView`) over `QWebEngineView`. `tests/Primitives/WebViewTest.php`: 2 passed.
* [Primitives](architecture/primitives.md): video shows the first frame once loaded and the last at the end (paused, not stopped); `play()` after the end starts over. `tests/Primitives/VideoTest.php`: 4 passed, 1 skipped.
* [Primitives](architecture/primitives.md): video gets a control bar (play/pause, position, time, mute) under the QVideoWidget, which has none; the native is now the host `QWidget`, `videoWidget()` the video. `tests/Primitives/VideoTest.php`: 3 passed, 1 skipped.
* [Primitives](architecture/primitives.md): collection cells paint `CollectionItem::$icons` on discs over the top-right corner, left of the action. `tests/Primitives/ItemViewsTest.php`: 4 passed.
* [Primitives](architecture/primitives.md): a FIT image's natural height follows its width (`QtImage::fitHeight()`). `tests/Primitives/LeavesTest.php` (new case); suite 400 passed, 22 skipped.
* [Primitives](architecture/primitives.md): segmented control, collection view and list view (`QtSegmentedControl`, `QtCollectionView`, `QtListView`, shared `Concerns/QtItemView`). `tests/Primitives/ItemViewsTest.php` (3 passed, no window shown; painted rows wait for a shown-window run).

## 2026-11-08

* `QtCanvas::sameLoader()` compares loaders by address: ext-posi `dlopen()` of the name Qt would load, `dlsym('vkGetInstanceProcAddr')` against ext-vulkan's `vkGetInstanceProcAddr(null, ...)`. `loaderPath()`, the `/proc/self/maps` read and the `vkGetLoaderPath()` ask are gone. Needs ext-vulkan's `vkGetInstanceProcAddr` (bindings list D; not yet bound, so the lend is refused until it is) and ext-posi 8da2c36. Not run: the Qt suite needs a Qt display.

* `QtCanvas` finds ext-vulkan's loader through ext-posi and ext-vulkan alone (see the entry above): Linux and macOS take the same path, and `composer.json` suggests ext-posi. Not run: the Qt suite needs a Qt display.

## 2026-11-05

* Fix (X11): a text area's font change posted ViewScrolled for the scroll clamp its relayout makes. On X11 the viewport's paint, which lays the text out again, waits for the X server's configure reply (the new font changes the window's size constraints), so no posted event sent inside the write reaches it. The area now holds the clamp as code-driven until the viewport has painted (a `PAINT` in the viewport filter, cleared a turn later, which also rebuilds the last line's rows). A user scroll in that interval posts nothing. Tests: the font-change test waits for the scroll bars to move; the wrapped-line test narrows the window until the last row starts elsewhere (the gaming PC's font put it at the same column at 300 and 220 px). Both rows failed on the gaming PC since C14; both pass there and on the Mac now.

## 2026-11-04

* Native text: `QtFonts` (`Primitives/Concerns`) turns a FontSpec into the QFont the style sheet asks for (family, or the system's general or fixed family; CSS weight; italic; point size) and measures it with `QFontMetricsF` and `QFontInfo`; the driver's `fontMetrics()` connects first (font classes need the QApplication). Style sheet `font-style: italic`. Text areas: run extra selections carry `FONT_WEIGHT` 700, `FONT_ITALIC`, `TEXT_UNDERLINE_STYLE` 1 (single) and `FONT_STRIKE_OUT` by property id; `setTabStopDistance` at columns × the space advance, re-set on a font change; alignment through the document's default `QTextOption`. Inputs: `setAlignment`. Buttons: style sheet `text-align`. `QtPrimitive::textAlignmentFlags()` (horizontal flag with `V_CENTER`) shared by labels and inputs. Needs ext-qt ded4ede (int properties stored as `QMetaType::Int`, read by `intProperty`).

## 2026-10-28

* **Version**: 0.11.0 with the Venusian 0.11 ecosystem: `dev-main` → `0.11.x-dev`, `version` 0.11.0, its extensions, `venusian-surface/*`, `venusian-voyager/*` and the jovian siblings at `^0.11.0`, PHP `~8.4.27||^8.5.12`, homepage `0.11.x`. No API change. 371 to 376 passed, 21 skipped on Homebrew PHP 8.4 NTS and ZTS (focus- and timing-sensitive rows vary run to run; 71 of 71 on a quiet ZTS rerun of those files); 363 passed, 34 skipped, 3 failed on the Pi (8.4 ZTS).
* **Open — PRIMARY selection on Linux**: on the Pi three `ComboBoxTest` rows ("chooses the highlighted completion", "replaces shown rows with nothing", "hides on Escape") receive `ClipboardChanged` mail they do not expect, every run; completion selecting line-edit text sets the PRIMARY selection, and the driver reports it as a clipboard change.

## 2026-10-27

* No `AlertTitle` on macOS (a window-modal box is a sheet). `QtClipboard::compare()` on window activation posts `ClipboardChanged` when the text or formats differ from the last seen: on macOS a clipboard read swallows Qt's own change report. Needs ext-qt 31fcbaf (`QMimeData::formats`). [windows and menus](architecture/windows-and-menus.md)
* Services: message box icons from the alert style, the suppression check box (answered as `suppressed`) and the window title; `supports()` gives both capabilities; file dialog name filters and hidden files (`QDir\Filter::HIDDEN` added to the dialog's filter); `QtClipboard` reads text, `hasText()` from `mimeData()`, `ClipboardChanged` from `dataChanged()`. Needs ext-qt 9e06ac5. [windows and menus](architecture/windows-and-menus.md)

## 2026-10-26

* Canvas keys: `QtCanvasKeys` replaces the canvas's Tab-only filter: `KeyPress` posts `KeyPressed` and `EditCommanded` (the first `QKeySequence\StandardKey` the event matches) or `TextCommitted`; `KeyRelease` posts `KeyReleased`; an `InputMethod` commit posts `TextCommitted` (`WA_InputMethodEnabled` while focusable); a focused canvas takes every key. `QtWindowKeys::keyOf()` and `character()` shared. Needs ext-qt 0312633. [windows and menus](architecture/windows-and-menus.md)
* Canvas releases post only after their press; a lone modifier's press carries its modifier and its release does not; a real macOS A (native codes 0, with a timestamp) reads `Key::A`; macOS Control+K and Control+Y post DeleteToLineEnd and Yank. [windows and menus](architecture/windows-and-menus.md)

## 2026-10-24

* By-eye fix (C11): an image-above button's picture and text touched the macOS bezel (labels on a fixed 4 px margin). The face now lies inside the style's `SE_PushButtonContents` rect, measured at the button's size (twice: macOS draws a tall push button as a bevel with other insets), and the minimum size is content plus those insets. Needs ext-qt ea23fb2.

## 2026-10-23

* Menus: radio items in the bar (checkable `QAction`s in one exclusive `QActionGroup` per group; `triggered(bool)` posts `MenuRadioChosen` when another item is chosen; `setChecked` emits `toggled`, never `triggered`, so `setRadio()` posts nothing), relabel (`setText`), `setRadio()` / `radio()` / `setItemLabel()` / `itemLabel()` on the window and the driver's default bar; `QtMenuBar` takes a `MenuStates` to share with the driver. Menu labels go to Qt literally (`&` doubled, as button text), at build and on relabel. `QtContextMenu` takes checkable toggles and radio groups and an owner told the user's choices; `QtPrimitive::applyPopupMenu()` ends an owned canvas press and pops the menu at `mapToGlobal` of the point, returning at once (`openPopup()` while it shows); removal closes it. `QtTabView` inserts with `insertTab`. Fix (C12): the window's ratio is read at its first show, and a ratio change before it posts nothing (a window shown on a 1× screen posted WindowScaleChanged). [primitives](architecture/primitives.md)
* Canvas scrolling: `QtScrollBar` (a standalone `QScrollBar`, range 0..max(0, maximum − page), page and single steps; the user's `valueChanged(int)` posts `ScrollChanged` latest-wins), hover in `QtCanvasPointer` (every canvas host tracks the mouse; an unpressed move with no button posts `CanvasMoved` latest-wins and is the canvas's enter too; ENTER and LEAVE count on the canvas's own widget or lent window only, a child's crossings being inside it; nothing during an owned press; a release away posts `CanvasLeft` after `CanvasReleased`; the canvas's pending move flushed before its exit), wheel phases (`QtCanvasPointer::phase()`: a scroll end after momentum is MOMENTUM_ENDED), `WindowScaleChanged` from the window's DEVICE_PIXEL_RATIO_CHANGE or SCREEN_CHANGE_INTERNAL (Qt 6.4) when `devicePixelRatioF()` changed. Found: neither scale event nor ENTER is a plain QEvent the ext makes, so tests run the handlers directly and enter by a move. [primitives](architecture/primitives.md)
* Path bar and toolbar: `QtComboBox` (an editable `QComboBox`, no insert, no completer of its own; completions through a `QCompleter` over a `QStringListModel` on its line edit, unfiltered popup; `activated(int)` a choice of an option, the completer's `activated(QString)` a choice of a completion), button images (`QtButtonImage`, `QtPixmap`: a Framebuffer as a `QPixmap` whose device pixel ratio is the scale; ABOVE lays out a pixmap label over a text label, transparent for mouse events) and `setFlat` on push and toggle buttons, `QtMenuButton` (a `QToolButton`, instant popup, the QMenu `QtContextMenu` builds). Found: one Return emits the combo's line edit `returnPressed` twice, and `activated(int)` with each on a matching option, so a key filter marks the press; focus is the combo's, not the line edit's, and the completer keeps its popup through a focus move made from code, so the combo's focus filter hides it; a Down that steps the combo sets the edit text before `activated(int)`, so that text change posts no TextChanged. Window keys pass a combo's Return as they pass a text input's. [primitives](architecture/primitives.md)
* Review fixes (C9): Return or Enter a focused text input submits posts no WindowKeyPressed (a line edit leaves the key unaccepted for a default button); hiding, disabling or removing the focused primitive or a container holding it posts no focus mail (`QtFocus::within`); a canvas that stops being focusable lets go (`clearFocus`); `present()` arms Qt's first focus only for a window not yet shown or active; Super and Hyper pressed alone post nothing; `setInitialFocus()` refuses another window's primitive. [windows and menus](architecture/windows-and-menus.md)

## 2026-10-22

* A modifier pressed alone (Shift, Control, Meta, Alt, Caps Lock, AltGr) posts no WindowKeyPressed, as AppKit sends none.
* Hide and disable of the focused widget post no focus mail: they run in `quietly(null)`, and the holder becomes the widget Qt passed focus to. [windows and menus](architecture/windows-and-menus.md)
* Focus and window keys: `focus()` / `hasFocus()` on every primitive, `focused()` / `setInitialFocus()` on the window, focus mail from `FocusIn` (`QtFocus`), focusable canvases, `WindowKeyPressed` from the keys that reach the window (`QtWindowKeys`). Now requires `venusian-surface/human-input` (the keymaps). [windows and menus](architecture/windows-and-menus.md)
* Dialogs, clipboard and desktop: `QtDialogs` (`QMessageBox` with action-role buttons, default and escape buttons; `QFileDialog` modes; window-modal, `open()`; `finished(int)` answers; the parent's close disconnects it, then closes the dialog), `QtClipboard` (`QGuiApplication::clipboard()`), `QtDesktop` (`QDesktopServices::openUrl`). A window with an open dialog keeps the window manager's close. [windows and menus](architecture/windows-and-menus.md)

## 2026-10-20

* Modal children, close veto and button roles: window-modal children (sheet on macOS, dialog elsewhere), `confirmClose()` in the window filter, `QtButtonKeys` (application key filter), an empty parentless bar on macOS when no default profile is set. [windows and menus](architecture/windows-and-menus.md)
* Menu enabled state and accelerators: folder `menuAction()`s, `setItemEnabled()` on bars, windows and the driver's default profile, `shortcut()` from `Accelerator`, `QtMenuKeys` so a shortcut gets its key before a focused text widget. [windows and menus](architecture/windows-and-menus.md)
* By-eye fixes on the gaming PC (X11, Qt 6.4.2): a top level's own `QWindow`, which real input reaches before the widget, no longer counts as a lent canvas (clicks were lost on every platform); a wheel is precise by platform (cocoa: source, wayland: pixel delta, xcb: never, as xcb fills `pixelDelta` with the raw valuator, 120 a notch); the second click of a double click posts `view.clicked` (Qt delivers it as a double-click event). [windows and menus](architecture/windows-and-menus.md)

## 2026-10-19

* Canvas pointer and wheel: `QtCanvasPointer` per window, an application event filter posting `CanvasPressed`, `CanvasDragged`, `CanvasReleased` and `CanvasWheeled` for a canvas that watches the pointer, one press owned at a time, clicks counted with Qt's double-click hints, a wheel over a watching canvas eaten. `QtRightClicks` releases an owned press when its menu opens. Clicks and right clicks now work on a canvas lent to Metal or Vulkan (its `QWindow`, `QtCanvas::lentWindow()`): before, both posted nothing there. Requires ext-qt ^0.10.3 with `QWheelEvent`. [windows and menus](architecture/windows-and-menus.md)
* Removed primitives are freed. QtVideo's player slots can outlive the widget while the media backend winds down (Linux), and held the primitive; they now reach it through a WeakReference from static closures. `FreedTest` builds, removes and collects every kind Qt has.

## 2026-10-18

* QtTree: a read-only QTreeWidget, one QTreeWidgetItem per node (id in the user role, coloured foregrounds). NodeSelected, NodeExpanded and NodeActivated post only for user actions; Return and Enter go through an event filter on every platform. Opening a node closes the children Qt remembers expanded that the record has collapsed. Requires ext-qt ^0.10.3 and Surface contracts and windows ^0.10.3.

* QtSplitView: SplitMoved only when a divider moved between the handle's press and release (splitterMoved fires on every move); the handle filter goes on every handle after each add, with no object-id bookkeeping.
* QtSplitView (QSplitter, equal first layout, positions as fractions from sizes() and the handle width, SplitMoved at the release of a handle drag that splitterMoved marked) and QtTabView (QTabWidget, TabSelected for user switches; a page's removal is not one); venusian-surface contracts and windows ^0.10.2, which carry TKSplitView and TKTabView. 0.10.5.

## 2026-10-14

* QtTextArea: read-only, wrap, monospace (system fixed font), extra-selection line backgrounds and range colours, line selection over UTF-16, scroll-bar scroll position and ViewScrolled.

## 2026-10-10

* QtLink: TKLink over a rich-text QLabel that opens its link (toolkit links).
* Edit menu: edit roles call the focused line edit's or plain text edit's own slot, no shortcut.

## 2026-10-09

* Canvas clicks: `QtCanvasClicks` posts `view.clicked` with the point for a press and release on a canvas. [windows and menus](architecture/windows-and-menus.md)
* Context menus: `QtContextMenu`, a `QMenu` popped up by `QtRightClicks` for the primitive or nearest group with a menu, the widget's own menu kept shut; items post `MenuActivated`. Requires ext-qt `QMenu::popup`. [windows and menus](architecture/windows-and-menus.md)
* Right-click mail: `QtRightClicks` posts `view.right-clicked` / `window.right-clicked` for Qt's context-menu request (right button, Ctrl-click on macOS) and a touchscreen long press; `QtWindow::contentArea()`. [windows and menus](architecture/windows-and-menus.md)
* The desktop identity is `config/app.php` `app.id`; `bridge.qt.desktop_file_name` and the `org.venusian.Surface` default are gone, and connect throws without `app.id`. A packaged build names its `.desktop` file after the same id. [Config](api/config.md).

## 2026-10-08

* `QtCanvas::applyPixels()` takes the damage list Surface now passes; the whole frame is still shown.

## 2026-10-06

* Vulkan lending review fixes: explicit Qt teardown on reclaim, the canvas takes the surface back when the device lets go first, Qt must load ext-vulkan's own loader; verified on xcb too. [primitives](architecture/primitives.md)
* `QtCanvas` lends a Vulkan surface to the `vulkan` engine on macOS and Linux: a Vulkan `QWindow` whose `QVulkanInstance` is the engine's `VkInstance`, the surface Qt makes for it, first in `surfaces()`. macOS needs `QT_VULKAN_LIB`. [primitives](architecture/primitives.md)
* `QtCanvas` lends its `QOpenGLWidget`'s context to the `opengl` engine on macOS and Linux: 4.1 core on macOS, ES 3 elsewhere; `paintGL()` copies the frame. [primitives](architecture/primitives.md)

## 2026-10-05

* `QtCanvas` lends an SDL window over Qt's `NSWindow` to the `sdl3` engine on macOS: SDL's swapchain view moved into the Metal `QWindow`'s view, the window destroyed once the device lets go. [primitives](architecture/primitives.md)
* The canvas restores the responder chain SDL rewires; the session sweeps parked SDL windows every pump. [primitives](architecture/primitives.md)
* `QtCanvas` lends Qt's `CAMetalLayer` (a Metal `QWindow` in a window container, the layer read through ext-appkit) to the `metal` engine on macOS. [primitives](architecture/primitives.md)

## 2026-10-04

* `QtCanvas` pipes an ext-fb framebuffer: the `QImage` copies its memory by address, so no pixel byte passes through PHP. [primitives](architecture/primitives.md)

## 2026-10-03

* `QtCanvas`: the framebuffer a `TKCanvas` hands out, shown as a `QLabel`'s pixmap. [primitives](architecture/primitives.md)

## 2026-10-02

* New: [primitives](architecture/primitives.md) — factory, containers, shared hooks, leaves, table, video.
* Review fixes: fill = spare space by stretch factors (stack spacer, grid spare line); fixed covers its frames; image host sized by a spacer, smooth DPR scaling; literal button/label text; slider steps; date picker range 100..9999 and today-pick; `handling()` guard; push-button backgrounds with a border; filter closures hold owners weakly (no leaked images or closed windows). [Testing](runbooks/testing.md): lifetime test, `pendingLatest()`.
* [Windows and menus](architecture/windows-and-menus.md): content hosting, `centralWidget()`, coalesced `WindowResized`, close removes the content tree. [Testing](runbooks/testing.md): `pumpFor()` through `ToolkitPump`, primitive coverage, `afterEach` close.

## 2026-10-01

* Bundle created: [session](architecture/session.md), [windows and menus](architecture/windows-and-menus.md), [config](api/config.md), [testing](runbooks/testing.md).
