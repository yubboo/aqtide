<?php
declare(strict_types=1);

/**
 * AqTide English Installer language: base installation flow.
 *
 * Language files return pure arrays and do not execute database, IO, or business logic.
 */
return [
    'title' => 'Install AqTide',
    'step_navigation' => 'Installation steps',
    'step_label' => 'Step',
    'language' => 'Installer language',
    'previous' => 'Previous',
    'next' => 'Next',
    'error_title' => 'Cannot continue',
    'success_title' => 'Completed',
    'progress' => [
        'label' => 'Installation progress',
        'hint' => 'Progress and status update as the installation advances.',
        'stage' => 'Stage',
        'license_reading' => 'Reading license',
        'license_confirm' => 'Awaiting confirmation',
        'environment_checking' => 'Verifying environment',
        'environment_ready' => 'Environment ready',
        'database_select' => 'Choose data services',
        'database_fill' => 'Enter database connection',
        'site_fill' => 'Enter site and administrator',
        'review' => 'Review installation details',
        'installing' => 'Installing securely',
    ],
    'sidebar_note' => 'The Installer is only for first-time setup. Delete the root install/ directory after the site is running normally.',
    'steps' => [
        'welcome' => [
            'title' => 'Welcome',
            'description' => 'Start the AqTide installer',
        ],
        'license' => [
            'title' => 'License',
            'description' => 'Read and confirm the installation license',
        ],
        'check' => [
            'title' => 'Environment',
            'description' => 'Check runtime and file integrity',
        ],
        'database' => [
            'title' => 'Database',
            'description' => 'Choose and verify data services',
        ],
        'site' => [
            'title' => 'Site & administrator',
            'description' => 'Enter site and administrator details',
        ],
        'review' => [
            'title' => 'Review',
            'description' => 'Verify the final installation details',
        ],
        'install' => [
            'title' => 'Install',
            'description' => 'Run the protected installation transaction',
        ],
        'finish' => [
            'title' => 'Complete',
            'description' => 'Finish initialization and security cleanup',
        ],
    ],
    'welcome' => [
        'eyebrow' => 'AqTide Installer',
        'title' => 'Start with content, community, and AI',
        'description' => 'AqTide is a modern PHP platform that brings CMS, BBS, AI, themes, and plugins into one clear architecture. The Installer checks the server first, then safely initializes the database and administrator account.',
        'start' => 'Start installation',
        'duration' => 'Usually takes only a few minutes',
        'safety_title' => 'Start safely',
        'safety_description' => 'Environment, file, and permission checks run before any installation write. Existing site configuration or matching table prefixes block destructive overwrites.',
        'overview_label' => 'AqTide capabilities',
        'overview_title' => 'One foundation for content, community, and intelligence',
        'capabilities' => [
            'content_title' => 'Content management',
            'content_description' => 'Blog, taxonomy, tags, and media share one consistent data and theme foundation.',
            'community_title' => 'Community forum',
            'community_description' => 'A strong forum foundation for boards, threads, replies, permissions, and moderation.',
            'ai_title' => 'AI-native foundation',
            'ai_description' => 'Clear module boundaries for models, assistants, content processing, and future intelligent extensions.',
        ],
        'overview_hint' => 'The Installer is only used for first-time setup. After verifying the site, you can physically remove install/.',
        'meta_label' => 'Current installation environment',
        'footer_hint' => 'Nothing is written to the database and no existing site files are changed before installation starts.',
    ],
    'license' => [
        'reader_label' => 'AqTide installation license text',
        'reading' => 'Reading the license',
        'ready' => 'License reading complete',
        'scroll_hint' => 'Scroll to the end to unlock “Agree and continue” immediately.',
        'ready_hint' => 'The reading requirement is complete. Check “I agree to and will comply with the license” to continue.',
        'read_complete' => 'Read',
        'confirm' => 'I agree to and will comply with the license',
        'accept' => 'Agree and continue',
        'reject' => 'Disagree and return',
        'footer_wait' => 'Read the license or wait for the countdown to finish.',
        'footer_ready' => 'License reading complete. Check the explicit agreement box to continue.',
        'footer_confirmed' => 'Agreement confirmed. You can continue to the environment check.',
    ],
    'finish' => [
        'eyebrow' => 'Installation complete',
        'title' => 'AqTide is ready to run',
        'description' => 'The database, administrator, and site instance configuration have been initialized. Verify the home page, then remove the Installer immediately.',
        'config_label' => 'Site instance configuration',
        'config_hint' => 'Never overwritten by upgrades',
        'webroot_label' => 'Recommended Web Root',
        'webroot_hint' => 'Expose public/ only',
        'security_label' => 'One-time installer',
        'security_hint' => 'Delete it after verification',
        'delete_title' => 'Final step: delete install/',
        'delete_description' => 'The Installer is not used during normal runtime. After confirming the home page works, delete the root install/ directory to reduce the reinstall attack surface.',
        'footer_hint' => 'The site is installed. The Installer will not overwrite aq-config.php.',
        'enter' => 'Enter AqTide',
        'enter_home' => 'Open homepage',
        'enter_admin' => 'Open admin',
        'delete_installer' => 'Delete install/',
        'cleanup_success' => 'install/ was removed safely.',
        'cleanup_failed' => 'Automatic cleanup failed. Delete install/ manually on the server.',
    ],
];
