---
type: Design
title: Color scheme on Qt before 6.8
description: A draft design for applyColorScheme() on a Qt older than 6.8, where QStyleHints::setColorScheme() does not exist - the Fusion style with an application palette whose colors are Qt 6.8's own qt_fusionPalette(), four ext-qt bindings to add, what was measured on Qt 6.4.2, and the build stages.
tags: [qt, toolkits, session, color-scheme, design]
status: approved
generated: { by: claude-opus/5.5, at: 2026-11-28T19:20:00Z }
sources:
  - id: session
    resource: src/QtSession.php
    title: QtSession::applyColorScheme() (QStyleHints, commit ef47100)
  - id: toolkit-session
    resource: ../../venusian/topside/src/Surface/Toolkits/ToolkitSession.php
    title: ToolkitSession::startSession() (applies toolkits.color_scheme once, as the toolkit starts)
  - id: ext-hints
    resource: ../../php-io-extensions/qt/src/QInputEvents.cpp
    title: ext-qt QStyleHints::setColorScheme(), compiled for Qt 6.8 and newer (line 638)
  - id: ext-palette
    resource: ../../php-io-extensions/qt/stubs/QText.stub.php
    title: ext-qt QPalette (color() only) and QPalette\ColorRole
  - id: qt-fusion
    resource: https://raw.githubusercontent.com/qt/qtbase/v6.8.0/src/gui/kernel/qplatformtheme.cpp
    title: Qt 6.8.0 qt_fusionPalette() (lines 356-410), the source of both palettes
  - id: headers
    resource: /usr/include/x86_64-linux-gnu/qt6 (Qt 6.4.2, Ubuntu 24.04)
    title: qstylehints.h, qpalette.h, qapplication.h
  - id: measured
    resource: runs 2026-11-28, Qt 6.4.2, Ubuntu 24.04 x86_64, PHP 8.4.27 NTS, ext-qt 0.11.2
    title: C++ and PHP checks on Qt 6.4.2
---

# Status: approved, built

Angel approved this document on 2026-11-28. Built: ext-qt a0b4555 (the four bindings) and 7e08a2f; this package's `QtSession`, `config/qt.php` and `SessionTest`.

**Built beyond the draft:** ext-qt also binds `QPalette::currentColorGroup()` and `setCurrentColorGroup()` (7e08a2f), Qt 6.4 members: `color()` reads only the current group, and the session case reads the disabled group's colors back. ext-qt's `SurfaceTest` now counts a declaration under `#if QT_VERSION >= QT_VERSION_CHECK(…)` only on a Qt that has it; on Qt 6.4.2 it had failed on `QIcon\ThemeIcon` (6.7).

# The problem

`QtSession::applyColorScheme()` calls `QStyleHints::setColorScheme()` or `unsetColorScheme()` for every scheme.[^session] Qt added both in 6.8, and ext-qt compiles them only for Qt 6.8 and newer.[^ext-hints] ext-qt's floor is Qt 6.4, and Ubuntu 24.04 ships Qt 6.4.2. There, an app whose `toolkits.color_scheme` is `dark` or `light` stops as the toolkit starts: `Call to undefined method QStyleHints::setColorScheme()`. `system` stops the same way, on `unsetColorScheme()`.

# What the author gets

`toolkits.color_scheme` works on every Qt 6.4 and newer. Nothing changes in topside, the framework or an app. On Qt 6.8 and newer nothing changes at all.

# Design

`applyColorScheme()` asks once whether ext-qt has `QStyleHints::setColorScheme()` (`method_exists`), the same question `GstreamerVideoDriver` asks of `GObject::fromPointer()`. The check is the binding, never a version number.

| ext-qt has `setColorScheme()` | DARK, LIGHT | SYSTEM |
|---|---|---|
| yes (Qt 6.8 and newer) | `setColorScheme()`, as today | `unsetColorScheme()`, as today |
| no (Qt 6.4 to 6.7) | `QApplication::setStyle('Fusion')`, then `QApplication::setPalette()` with that scheme's palette | nothing: Qt already draws in the system's |

topside applies the scheme once, as the toolkit starts,[^toolkit-session] so on the older path SYSTEM has nothing to put back.

The palette is a copy of `QGuiApplication::palette()` with every role below set: the `all` colors with `QPalette\ColorGroup::ALL`, then the `disabled` colors with `QPalette\ColorGroup::DISABLED`. Fusion is the style because it draws from the palette on every platform; a platform's own style may not.

The older path replaces the platform's style with Fusion. On the measured machine the default style is already Fusion. A Mac on Qt 6.4 to 6.7 would lose Qt's native macOS style under DARK or LIGHT; Homebrew ships Qt 6.11, which takes the 6.8 path.

# The palettes

Both are Qt's own: `qt_fusionPalette()` of Qt 6.8.0, the palette Fusion uses for each scheme there.[^qt-fusion] The values below are that function computed with `QColor` on Qt 6.4.2, with its `darkAppearance` true and false. The light one equals `QStyle::standardPalette()` of Fusion on Qt 6.4.2 in all 21 roles and three groups.[^measured]

They are the defaults of two new config keys, `qt.palettes.dark` and `qt.palettes.light`, in `config/qt.php`. Each key is a `QPalette\ColorRole` case in lower case; each value is `#rrggbb` or `#rrggbbaa`, read with topside's `Color::hex()`.

| Role | dark `all` | dark `disabled` | light `all` | light `disabled` |
|---|---|---|---|---|
| `window_text` | `#f0f0f0` | `#828282` | `#000000` | `#bebebe` |
| `button` | `#323232` | | `#efefef` | |
| `light` | `#4b4b4b` | | `#ffffff` | |
| `midlight` | `#2a2a2a` | | `#cacaca` | |
| `dark` | `#212121` | `#bebebe` | `#9f9f9f` | `#bebebe` |
| `mid` | `#262626` | | `#b8b8b8` | |
| `text` | `#f0f0f0` | `#828282` | `#000000` | `#bebebe` |
| `bright_text` | `#4b4b4b` | | `#ffffff` | |
| `button_text` | `#f0f0f0` | `#828282` | `#000000` | `#bebebe` |
| `base` | `#242424` | `#323232` | `#ffffff` | `#efefef` |
| `window` | `#323232` | | `#efefef` | |
| `shadow` | `#191919` | `#252525` | `#767676` | `#b1b1b1` |
| `highlight` | `#308cc6` | `#919191` | `#308cc6` | `#919191` |
| `highlighted_text` | `#f0f0f0` | | `#ffffff` | |
| `link` | `#308cc6` | | `#0000ff` | |
| `link_visited` | `#ff00ff` | | `#ff00ff` | |
| `alternate_base` | `#2b2b2b` | | `#f7f7f7` | |
| `tool_tip_base` | `#ffffdc` | | `#ffffdc` | |
| `tool_tip_text` | `#000000` | | `#000000` | |
| `placeholder_text` | `#f0f0f080` | | `#00000080` | |

An empty `disabled` cell is the `all` color.

# ext-qt: four bindings to add

Each is a Qt 6.4 member (Qt 6.4.2 headers), so none needs a version guard.[^headers]

| Binding | Header | Why |
|---|---|---|
| `QApplication::setStyle(string $style): ?QStyle` | qapplication.h:57 | Fusion as the application's style |
| `QApplication::setPalette(QPalette $palette, ?string $className = null): void` | qapplication.h:62 | the scheme's palette for every widget |
| `QPalette::setColor(QPalette\ColorGroup $cg, QPalette\ColorRole $cr, QColor $color): void` | qpalette.h:68 | one role's color in one group |
| the `QPalette\ColorGroup` enum | qpalette.h, `enum ColorGroup` | the group `setColor()` takes |

`QPalette` keeps its private constructor: the palette to change is the copy `QGuiApplication::palette()` returns, which ext-qt binds today.[^ext-palette]

# Measured

Qt 6.4.2 on Ubuntu 24.04, 2026-11-28.[^measured]

| Case | Result |
|---|---|
| `qstylehints.h` | no `setColorScheme`; ext-qt there has neither `setColorScheme()` nor `colorScheme()` (Qt 6.5) |
| `QStyleFactory::keys()` | `Windows`, `Fusion`; the default style is `fusion` |
| C++: `setStyle("Fusion")`, then a palette with a dark window and button | the application's window color goes from `#efefef` to the one set; a `QPushButton` grabbed to an image draws dark (`#3f3f3f` where the button color is `#2d2d2d`) |
| `qt_fusionPalette()` with `darkAppearance` false against Fusion's `standardPalette()` | 0 differences in 21 roles and three groups |
| `SessionTest`, built | Qt 6.4.2 (offscreen): the palette case passes, 26 assertions, the 6.8 case skips; Qt 6.11.2 (cocoa), NTS and ZTS: the 6.8 case passes, the palette case skips |
| stargazer2, `TOOLKIT_DRIVER=qt`, `toolkits.color_scheme` dark | Qt 6.4.2 on Ubuntu 24.04 (X11): starts and shows its window; it had stopped on `setColorScheme()` |

# Tests

ext-qt, `tests/TextTest.php` beside the palette cases there: `setColor()` then `color()` reads the color back for the group set; `QApplication::setPalette()` then `QGuiApplication::palette()` reads it back; `tests/StyleTest.php`: `QApplication::setStyle('Fusion')` returns a `QStyle` and an unknown name returns null, as Qt does.

This package, `tests/Integration/SessionTest.php`: today's case reads `QStyleHints::colorScheme()`, which Qt 6.4 does not have. It becomes two cases. One runs where ext-qt has `setColorScheme()` and is today's case unchanged. The other runs where it does not: after DARK the application palette's `WINDOW` is `qt.palettes.dark`'s and a disabled `TEXT` is its `disabled` color; after LIGHT they are `qt.palettes.light`'s; a color changed in config is the one applied. Each case skips on the other path, naming the Qt it needs.

# Stages

1. The four ext-qt bindings with their tests; README table, ext-qt's surface page and log. Built on the Mac (NTS, ZTS) and on Ubuntu 24.04.
2. `config/qt.php`: `palettes.dark` and `palettes.light`.
3. `QtSession::applyColorScheme()` on both paths; the two session cases.
4. This bundle: the session page, the config page, this page's status and the log.
5. stargazer2 with `TOOLKIT_DRIVER=qt` on Ubuntu 24.04 (Qt 6.4.2) and on the Mac (Qt 6.11.2).

# Not in this work

* The `ACCENT` role (Qt 6.6): role 21 is not a role of Qt 6.4 or 6.5, and `qt_fusionPalette()` sets it only where Qt has it. No machine here runs Qt 6.6 or 6.7 to measure it on.
* Following a system scheme change while the app runs: topside applies the scheme once.

[^session]: src/QtSession.php
[^toolkit-session]: ../../venusian/topside/src/Surface/Toolkits/ToolkitSession.php
[^ext-hints]: ../../php-io-extensions/qt/src/QInputEvents.cpp
[^ext-palette]: ../../php-io-extensions/qt/stubs/QText.stub.php
[^qt-fusion]: Qt 6.8.0 qplatformtheme.cpp, qt_fusionPalette()
[^headers]: Qt 6.4.2 headers, /usr/include/x86_64-linux-gnu/qt6
[^measured]: runs 2026-11-28 on Qt 6.4.2
