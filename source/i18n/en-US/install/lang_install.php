<?php
declare(strict_types=1);

/**
 * AqTide en-US Installer 语言：lang_install.php。
 *
 * 参考 Discuz Installer：语言 Key 使用单层扁平数组，模板一次加载后直接通过变量索引读取。
 * 文件仍遵守 AqTide 既定 source/i18n/{locale}/install/ 骨架，文件直接定义 $clang，并 return 同一数组供 Core i18n / 审核器兼容读取。
 */
$clang = [
    'title' => 'Install AqTide',
    'step_navigation' => 'Installation steps',
    'step_label' => 'Step',
    'language' => 'Installer language',
    'previous' => 'Previous',
    'next' => 'Next',
    'error_title' => 'Cannot continue',
    'success_title' => 'Completed',
    'header_wizard_badge' => 'Setup wizard',
    'header_version' => 'Installer {version}',
    'header_shell_label' => 'AqTide setup wizard',
    'progress_label' => 'Installation progress',
    'progress_hint' => 'Progress and status update as the installation advances.',
    'progress_stage' => 'Stage',
    'progress_license_reading' => 'Reading license',
    'progress_license_confirm' => 'Awaiting confirmation',
    'progress_environment_checking' => 'Verifying environment',
    'progress_environment_ready' => 'Environment ready',
    'progress_database_select' => 'Choose data services',
    'progress_database_fill' => 'Enter database connection',
    'progress_site_fill' => 'Enter site and administrator',
    'progress_review' => 'Review installation details',
    'progress_installing' => 'Installing securely',
    'sidebar_note' => 'The Installer is only for first-time setup. Delete the root install/ directory after the site is running normally.',
    'steps_welcome_title' => 'Welcome',
    'steps_welcome_description' => 'Start the AqTide installer',
    'steps_license_title' => 'License',
    'steps_license_description' => 'Read and confirm the installation license',
    'steps_check_title' => 'Environment',
    'steps_check_description' => 'Check runtime and file integrity',
    'steps_database_title' => 'Database',
    'steps_database_description' => 'Choose and verify data services',
    'steps_site_title' => 'Site & administrator',
    'steps_site_description' => 'Enter site and administrator details',
    'steps_review_title' => 'Review',
    'steps_review_description' => 'Verify the final installation details',
    'steps_install_title' => 'Install',
    'steps_install_description' => 'Run the protected installation transaction',
    'steps_finish_title' => 'Complete',
    'steps_finish_description' => 'Finish initialization and security cleanup',
    'welcome_eyebrow' => 'AqTide Installer',
    'welcome_title' => 'Your site starts here',
    'welcome_description' => 'AqTide is a modern PHP platform that brings CMS, BBS, AI, themes, and plugins into one clear architecture. The Installer checks the server first, then safely initializes the database and administrator account.',
    'welcome_start' => 'Start installation',
    'welcome_duration' => 'Usually takes only a few minutes',
    'welcome_safety_title' => 'Start safely',
    'welcome_safety_description' => 'Environment, file, and permission checks run before any installation write. Existing site configuration or matching table prefixes block destructive overwrites.',
    'welcome_clock_label' => 'Current time',
    'theme_toggle_to_dark' => 'Switch to dark mode',
    'theme_toggle_to_light' => 'Switch to light mode',
    'welcome_overview_label' => 'AqTide capabilities',
    'welcome_overview_title' => 'One foundation for content, community, and intelligence',
    'welcome_capabilities_content_title' => 'Content management',
    'welcome_capabilities_content_description' => 'Blog, taxonomy, tags, and media share one consistent data and theme foundation.',
    'welcome_capabilities_community_title' => 'Community forum',
    'welcome_capabilities_community_description' => 'A strong forum foundation for boards, threads, replies, permissions, and moderation.',
    'welcome_capabilities_ai_title' => 'AI-native foundation',
    'welcome_capabilities_ai_description' => 'Clear module boundaries for models, assistants, content processing, and future intelligent extensions.',
    'welcome_overview_hint' => 'The Installer is only used for first-time setup. After verifying the site, you can physically remove install/.',
    'welcome_meta_label' => 'Current installation environment',
    'welcome_footer_hint' => 'Nothing is written to the database and no existing site files are changed before installation starts.',
    'license_reader_label' => 'AqTide installation license text',
    'license_countdown' => 'Confirm in {seconds}s',
    'license_read_complete' => 'Read · ready to confirm',
    'license_error_reading' => 'Read the license in full or wait for the countdown to finish before continuing.',
    'license_error_confirm' => 'Check “I agree to and will comply with the license” before continuing.',
    'license_confirm' => 'I agree to and will comply with the license',
    'license_accept' => 'Agree and continue',
    'license_reject' => 'Disagree and return',
    'license_footer_wait' => 'Read the license or wait for the countdown to finish.',
    'license_footer_ready' => 'License reading complete. Check the explicit agreement box to continue.',
    'license_footer_confirmed' => 'Agreement confirmed. You can continue to the environment check.',
    'license_document' => <<<'AQTIDE_LANG_TEXT'
AqTide Installation License and Use Notice
Version: {version} (development validation stage)

Thank you for choosing AqTide.

User Notice

Installer Reading and Confirmation Flow

1. The license text shown on this page is provided by the active Installer language pack. Switching language uses the corresponding localized agreement.
2. Scrolling to the end completes the reading gate immediately. If you do not scroll, remaining on the license page for 10 seconds also unlocks the explicit agreement controls.
3. “Reading complete” only unlocks the next confirmation step and does not automatically accept this agreement. You must actively check “I agree to and will comply with the license” and then select “Agree and continue”.
4. If the reading gate is incomplete, the agreement box is not checked, or the server does not receive a valid confirmation value, the Installer will not continue to the environment check.
5. If you do not agree, choose “Disagree and return” and stop installation.

Read this notice in full before installing, deploying, testing, modifying, or otherwise using AqTide. After completing the reading gate, checking the explicit agreement box and selecting “Agree and continue” means that you have read, understood, and expressly accepted the license and use boundaries supplied with this version.

Important: AqTide 0.1.x remains in product development and validation. This notice defines the basic boundaries of development source packages, formal test packages, and installation behavior at this stage. It is not the final commercial licensing scheme. Future commercial licensing, redistribution, brand use, paid extensions, technical services, and other terms will be defined separately by the project for the relevant release. The LICENSE, authorization file, or written agreement included with that release will control.

1. Permitted use at the current stage

1. You may install, run, and evaluate AqTide for project development, testing, deployment validation, and compatibility validation.
2. Within development and validation work, you may modify source code, themes, styles, configuration, and interface implementations to validate requirements, performance, security, and compatibility.
3. This version does not separately grant the right to sell, rent, sublicense, or redistribute AqTide as an official product, commercially licensed product, sublicensed product, or third-party distribution.
4. Separate written authorization, commercial licensing, or version-specific terms supplied by the project may supplement or replace the relevant provisions of this notice.

2. Site data, content, and operational responsibility

1. AqTide may store member accounts, articles, threads, replies, media, settings, and extension-generated data. Site operators are responsible for business data management, moderation, access permissions, and data compliance.
2. Operators must ensure that uploaded, published, stored, and processed content has an appropriate legal basis and complies with applicable laws and service-provider rules.
3. AqTide does not acquire ownership of site business data merely through installation or upgrade. Third-party content, assets, software, and extensions remain subject to their respective rights and licenses.
4. Before deleting users, migrating databases, importing external-system data, or running bulk conversions, operators should create recoverable backups and verify the intended scope.

3. Source modification, branding, and derivative versions

1. During development validation, AqTide source and interfaces may be modified for project work, but the modifier assumes resulting compatibility, security, and upgrade risk.
2. Without explicit authorization, modified, repackaged, or derivative builds must not be presented as official AqTide releases, official update packages, official extension-center artifacts, or official security patches.
3. AqTide, AqTideEC, AEC, related official marks, signatures, version information, update sources, and authorization status must not be forged to mislead users or bypass supply-chain verification.
4. Changes to Core, Installer, Updater, Package Installer, signature validation, permissions, or security boundaries should receive independent review and regression testing.

4. Installer, upgrade, and security boundaries

1. The Installer is for first-time installation. AqTide uses aq-config.php, a private install.lock, database installation markers, and existing-table checks together to block accidental reinstall or overwrite of an existing instance.
2. Installation locks, security checks, CSRF, signature validation, or permission checks must not be deleted, forged, bypassed, or altered to force a data-bearing site through a fresh-install path.
3. After installation and verification, physically remove the root install/ directory and point the Web Root to public/ to reduce unnecessary public attack surface.
4. aq-config.php contains instance connection and security configuration. Keep it outside the public Web Root with restricted read permission. Upgrade software must not overwrite the existing file.
5. Before upgrades, database conversion, theme/plugin updates, or bulk data operations, create recoverable backups of the database and persistent storage data.
6. Server, PHP, database, Redis, reverse proxy, filesystem permissions, TLS certificates, and operating-system hardening remain deployment responsibilities. Installer checks are not a substitute for ongoing operations.

5. Databases and data migration

1. AqTide may use supported database drivers through implemented adapters. Choose a database according to the actual support of the current release and server capabilities.
2. Cross-database migration, import, and conversion are high-risk data operations. Row counts, summaries, or structural checks do not replace complete backups, rehearsal, and business validation.
3. Test-environment migration results are not a guarantee of production success. Production migration should run in a maintenance window with rollback paths to the original database and configuration.
4. Tables, fields, and storage formats created by third-party plugins may not be portable across databases. The extension provider is responsible for compatibility notes or migration logic.

6. Plugins, themes, AqTideEC, and third-party components

1. AqTide Core, official modules, themes, plugins, AqUnit, Preset, language packs, Connectors, and extensions obtained from AqTideEC are separate software boundaries.
2. Third-party extensions may use separate licenses, pricing rules, privacy policies, or service terms. Review them and their requested permissions before installation.
3. Packages from AqTideEC or other sources must still pass local hash, signature, path, type, and compatibility validation. No source should justify skipping local security verification.
4. Unofficial, private, or locally modified extensions are the responsibility of their developers or deployers for function, security, data handling, and compatibility.
5. Copyright and licensing for third-party PHP libraries, JavaScript libraries, fonts, images, protocol implementations, and other components remain with their respective rights holders.

7. Privacy, external services, and network connections

1. Basic AqTide site functionality should remain usable without depending on AqTideEC being online. The extension center, update checks, external AI, email, object storage, and similar capabilities are optional external services.
2. Before enabling an external service, review its data handling, transfer region, credential permissions, pricing, and privacy rules.
3. API keys, database passwords, Redis passwords, signing private keys, Cookie secrets, and other sensitive values must not be written to public pages, logs, theme templates, client-side JavaScript, or publicly downloadable extension packages.
4. Data and cost responsibility created by an operator’s use of third-party APIs, models, payments, analytics, advertising, or other services is governed by the corresponding service relationship.

8. Prohibited security and supply-chain conduct

1. Do not intentionally insert backdoors, malicious code, hidden administrators, credential theft, remote control, arbitrary file-write capabilities, or other functions not explicitly authorized by the site owner.
2. Do not forge official package signatures, hashes, Key IDs, update sources, or version metadata, and do not alter validation logic to present unverified artifacts as verified.
3. Do not use AqTide, AqTideEC, or the extension ecosystem to infringe lawful rights, damage other systems, obtain unauthorized access, or conduct unlawful activity.
4. If a security issue may affect AqTide Core, Installer, Updater, identity, permissions, database migration, or the extension supply chain, stop unnecessary dissemination of exploitable details and use a project-approved security reporting channel.

9. Limited warranty and risk notice

1. AqTide 0.1.x is under continuous development and validation. Features, interfaces, database structures, extension protocols, and compatibility may change, and suitability for every production environment or third-party component is not promised.
2. To the extent permitted by applicable law, development-stage software is provided in its current state without additional warranties of fitness for a particular purpose, continuous availability, freedom from defects, or third-party compatibility.
3. Risk arising from misconfiguration, unbacked-up operations, server failure, third-party extensions, external services, unreviewed source modification, or bypassed security boundaries is borne by the party performing the relevant action.
4. Important workloads should complete upgrade, migration, and extension-compatibility validation in an independent test environment before production rollout.

10. Version, upgrade, and agreement changes

1. Each AqTide release is governed by the LICENSE, updata-log.md, and version information included with that release. Do not replace the current package agreement with one from another version.
2. Later releases may change functions, interfaces, dependencies, security policies, and license notices. Review release and migration notes before upgrading.
3. If a future commercial agreement differs from this development-stage notice, the agreement explicitly made effective for that commercial release will govern. Hidden parameters or undisplayed text will not silently change the current installation confirmation.

11. Installation confirmation

1. The Installer requires a completed reading state before agreement. Countdown or scrolling only unlocks the confirmation controls and is not automatic acceptance.
2. After reading is complete, you must actively check “I agree to and will comply with the license”. Without that explicit confirmation value, the server must not record acceptance or enter the environment-check step.
3. Selecting “Agree and continue” after checking the box confirms that you have read, understood, and accepted the installation license and use notice for this version and wish to continue installing and validating AqTide within these boundaries.
4. If you do not agree, choose “Disagree and return” and stop installation.

— End of AqTide {version} development validation license notice —
AQTIDE_LANG_TEXT,
    'finish_eyebrow' => 'Installation complete',
    'finish_title' => 'AqTide is ready to run',
    'finish_description' => 'The database, administrator, and site instance configuration have been initialized. Verify the home page, then remove the Installer immediately.',
    'finish_config_label' => 'Site instance configuration',
    'finish_config_hint' => 'Never overwritten by upgrades',
    'finish_webroot_label' => 'Recommended Web Root',
    'finish_webroot_hint' => 'Expose public/ only',
    'finish_security_label' => 'One-time installer',
    'finish_security_hint' => 'Delete it after verification',
    'finish_delete_title' => 'Final step: delete install/',
    'finish_delete_description' => 'The Installer is not used during normal runtime. After confirming the home page works, delete the root install/ directory to reduce the reinstall attack surface.',
    'finish_footer_hint' => 'The site is installed. The Installer will not overwrite aq-config.php.',
    'finish_enter' => 'Enter AqTide',
    'finish_enter_home' => 'Open homepage',
    'finish_enter_admin' => 'Open admin',
    'finish_delete_installer' => 'Delete install/',
    'finish_delete_cancel' => 'Keep it for now',
    'finish_delete_confirm' => 'Confirm deletion',
    'finish_cleanup_success' => 'install/ was removed safely.',
    'finish_cleanup_failed' => 'Automatic cleanup failed. Delete install/ manually on the server.',
];

return $clang;
