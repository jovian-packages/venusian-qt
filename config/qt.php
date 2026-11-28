<?php

return [
    'application_id' => env('APP_ID', 'com.venusian.qt'),
    'application_name' => env('APP_NAME', 'Venusian'),
    'loop_drain_limit' => 64,
    'video' => [
        'driver' => env('QT_VIDEO_DRIVER', 'qt'),
    ],
    /*
     * The application palette of toolkits.color_scheme 'dark' and 'light' on a Qt before 6.8,
     * which has no QStyleHints::setColorScheme(): drawn with the Fusion style. Each key is a
     * QPalette\ColorRole case in lower case, each value #rrggbb or #rrggbbaa; 'all' sets the
     * role in every group, 'disabled' then the disabled group. The defaults are Qt 6.8.0's own
     * qt_fusionPalette() for each scheme.
     */
    'palettes' => [
        'dark' => [
            'all' => [
                'window_text' => '#f0f0f0',
                'button' => '#323232',
                'light' => '#4b4b4b',
                'midlight' => '#2a2a2a',
                'dark' => '#212121',
                'mid' => '#262626',
                'text' => '#f0f0f0',
                'bright_text' => '#4b4b4b',
                'button_text' => '#f0f0f0',
                'base' => '#242424',
                'window' => '#323232',
                'shadow' => '#191919',
                'highlight' => '#308cc6',
                'highlighted_text' => '#f0f0f0',
                'link' => '#308cc6',
                'link_visited' => '#ff00ff',
                'alternate_base' => '#2b2b2b',
                'tool_tip_base' => '#ffffdc',
                'tool_tip_text' => '#000000',
                'placeholder_text' => '#f0f0f080',
            ],
            'disabled' => [
                'window_text' => '#828282',
                'dark' => '#bebebe',
                'text' => '#828282',
                'button_text' => '#828282',
                'base' => '#323232',
                'shadow' => '#252525',
                'highlight' => '#919191',
            ],
        ],
        'light' => [
            'all' => [
                'window_text' => '#000000',
                'button' => '#efefef',
                'light' => '#ffffff',
                'midlight' => '#cacaca',
                'dark' => '#9f9f9f',
                'mid' => '#b8b8b8',
                'text' => '#000000',
                'bright_text' => '#ffffff',
                'button_text' => '#000000',
                'base' => '#ffffff',
                'window' => '#efefef',
                'shadow' => '#767676',
                'highlight' => '#308cc6',
                'highlighted_text' => '#ffffff',
                'link' => '#0000ff',
                'link_visited' => '#ff00ff',
                'alternate_base' => '#f7f7f7',
                'tool_tip_base' => '#ffffdc',
                'tool_tip_text' => '#000000',
                'placeholder_text' => '#00000080',
            ],
            'disabled' => [
                'window_text' => '#bebebe',
                'dark' => '#bebebe',
                'text' => '#bebebe',
                'button_text' => '#bebebe',
                'base' => '#efefef',
                'shadow' => '#b1b1b1',
                'highlight' => '#919191',
            ],
        ],
    ],
];