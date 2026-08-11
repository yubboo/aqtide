<?php
declare(strict_types=1);

/**
 * AqTide English (US) Installer language: environment checks.
 *
 * Language files return data only and do not execute database, IO, or business logic.
 */
return [
    'eyebrow' => 'System readiness',
    'title' => 'Make sure the server is ready',
    'description' => 'All required checks must pass. Optional capabilities do not block installation, but may affect caching, image processing, or internationalization.',
    'required' => 'Required',
    'optional' => 'Optional',
    'passed' => 'Passed',
    'failed' => 'Failed',
    'unavailable' => 'Unavailable',
    'refresh' => 'Run again',
    'columns' => ['item' => 'Check', 'requirement' => 'Requirement', 'current' => 'Current', 'result' => 'Result'],
    'summary' => [
        'required' => 'Required',
        'optional' => 'Optional',
        'status' => 'Install status',
        'all_passed' => 'All passed',
        'need_fix' => 'Needs attention',
        'optional_hint' => 'Enhanced capabilities enabled',
        'ready' => 'Ready',
        'blocked' => 'Blocked',
        'status_hint' => 'Determined by required checks',
    ],
    'footer_ready' => 'All required checks passed. You can continue to site setup.',
    'footer_blocked' => 'Some required checks failed. Fix them and run the checks again.',
];
