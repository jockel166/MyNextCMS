<?php
declare(strict_types=1);

namespace MyNextCMS\Core;

/**
 * Vollständiges Clean-Room Datenbankschema (50 InnoDB/utf8mb4-Tabellen), Standard-Seeds & sicheres Auto-Schema-Upgrade.
 */
final class Schema
{
    /**
     * Liefert alle CREATE TABLE Statements der Core-Tabellen.
     *
     * @return array<string, string> Map von Tabellen-Basisname => SQL
     */
    public static function tables(string $prefix = Version::DEFAULT_PREFIX): array
    {
        $p = Database::validateIdentifier($prefix, true);
        $engine = 'ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci';

        return [
            'config' => "CREATE TABLE IF NOT EXISTS `{$p}config` (
                `config_key` VARCHAR(100) NOT NULL,
                `config_value` MEDIUMTEXT NOT NULL,
                `value_type` VARCHAR(16) NOT NULL DEFAULT 'string',
                `group_name` VARCHAR(48) NOT NULL DEFAULT 'general',
                `updated_at` INT UNSIGNED NOT NULL DEFAULT 0,
                PRIMARY KEY (`config_key`),
                KEY `idx_group_name` (`group_name`)
            ) {$engine};",

            'roles' => "CREATE TABLE IF NOT EXISTS `{$p}roles` (
                `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
                `slug` VARCHAR(32) NOT NULL,
                `label` VARCHAR(64) NOT NULL,
                `level` SMALLINT UNSIGNED NOT NULL DEFAULT 0,
                `color_hex` VARCHAR(6) NOT NULL DEFAULT '1d6b34',
                `is_system` TINYINT(1) UNSIGNED NOT NULL DEFAULT 1,
                PRIMARY KEY (`id`),
                UNIQUE KEY `uniq_slug` (`slug`),
                KEY `idx_level` (`level`)
            ) {$engine};",

            'groups' => "CREATE TABLE IF NOT EXISTS `{$p}groups` (
                `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
                `name` VARCHAR(80) NOT NULL,
                `description` TEXT NULL,
                `permissions_json` MEDIUMTEXT NOT NULL,
                `is_system` TINYINT(1) UNSIGNED NOT NULL DEFAULT 0,
                `created_at` INT UNSIGNED NOT NULL DEFAULT 0,
                PRIMARY KEY (`id`),
                UNIQUE KEY `uniq_name` (`name`)
            ) {$engine};",

            'users' => "CREATE TABLE IF NOT EXISTS `{$p}users` (
                `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
                `email` VARCHAR(191) NOT NULL,
                `username` VARCHAR(64) NOT NULL,
                `nickname` VARCHAR(64) NOT NULL DEFAULT '',
                `password_hash` VARCHAR(255) NOT NULL,
                `role_slug` VARCHAR(32) NOT NULL DEFAULT 'user',
                `group_id` INT UNSIGNED NOT NULL DEFAULT 0,
                `status` TINYINT(1) UNSIGNED NOT NULL DEFAULT 1 COMMENT '0=pending,1=active,2=banned',
                `is_main_admin` TINYINT(1) UNSIGNED NOT NULL DEFAULT 0,
                `avatar_path` VARCHAR(255) NOT NULL DEFAULT '',
                `photo_path` VARCHAR(255) NOT NULL DEFAULT '',
                `photo_visibility` VARCHAR(16) NOT NULL DEFAULT 'users',
                `signature` TEXT NULL,
                `sig_image_path` VARCHAR(255) NOT NULL DEFAULT '',
                `bio` TEXT NULL,
                `quote` VARCHAR(255) NOT NULL DEFAULT '',
                `hobbies` TEXT NULL,
                `homepage` VARCHAR(255) NOT NULL DEFAULT '',
                `country_code` VARCHAR(3) NOT NULL DEFAULT '',
                `region` VARCHAR(64) NOT NULL DEFAULT '',
                `city` VARCHAR(80) NOT NULL DEFAULT '',
                `postal_code` VARCHAR(16) NOT NULL DEFAULT '',
                `phone` VARCHAR(32) NOT NULL DEFAULT '',
                `birthday` DATE NULL,
                `gender` VARCHAR(16) NOT NULL DEFAULT '',
                `discord` VARCHAR(64) NOT NULL DEFAULT '',
                `messenger` VARCHAR(100) NOT NULL DEFAULT '',
                `whatsapp` VARCHAR(32) NOT NULL DEFAULT '',
                `steam_id` VARCHAR(80) NOT NULL DEFAULT '',
                `battlenet_id` VARCHAR(80) NOT NULL DEFAULT '',
                `xbox_id` VARCHAR(80) NOT NULL DEFAULT '',
                `psn_id` VARCHAR(80) NOT NULL DEFAULT '',
                `ea_id` VARCHAR(80) NOT NULL DEFAULT '',
                `theme_override` VARCHAR(48) NOT NULL DEFAULT '',
                `is_ghost` TINYINT(1) UNSIGNED NOT NULL DEFAULT 0,
                `ghost_locked` TINYINT(1) UNSIGNED NOT NULL DEFAULT 0,
                `newsletter_optin` TINYINT(1) UNSIGNED NOT NULL DEFAULT 0,
                `pn_sound` TINYINT UNSIGNED NOT NULL DEFAULT 1,
                `profile_gb_enabled` TINYINT(1) UNSIGNED NOT NULL DEFAULT 1,
                `profile_edit_locked` TINYINT(1) UNSIGNED NOT NULL DEFAULT 0,
                `timezone` VARCHAR(64) NOT NULL DEFAULT 'Europe/Berlin',
                `email_visible` TINYINT(1) UNSIGNED NOT NULL DEFAULT 0,
                `pm_allow` VARCHAR(16) NOT NULL DEFAULT 'all',
                `pm_locked` TINYINT(1) UNSIGNED NOT NULL DEFAULT 0,
                `pm_notify_email` TINYINT(1) UNSIGNED NOT NULL DEFAULT 0,
                `forum_notify_email` TINYINT(1) UNSIGNED NOT NULL DEFAULT 0,
                `show_signatures` TINYINT(1) UNSIGNED NOT NULL DEFAULT 1,
                `show_avatars` TINYINT(1) UNSIGNED NOT NULL DEFAULT 1,
                `posts_per_page_pref` SMALLINT UNSIGNED NOT NULL DEFAULT 0,
                `forum_posts_offset` INT NOT NULL DEFAULT 0,
                `activation_token` VARCHAR(64) NOT NULL DEFAULT '',
                `reset_token` VARCHAR(64) NOT NULL DEFAULT '',
                `reset_expires_at` INT UNSIGNED NOT NULL DEFAULT 0,
                `pending_email` VARCHAR(191) NOT NULL DEFAULT '',
                `email_confirm_token` VARCHAR(64) NOT NULL DEFAULT '',
                `profile_views` INT UNSIGNED NOT NULL DEFAULT 0,
                `last_login_at` INT UNSIGNED NOT NULL DEFAULT 0,
                `last_activity_at` INT UNSIGNED NOT NULL DEFAULT 0,
                `created_at` INT UNSIGNED NOT NULL DEFAULT 0,
                PRIMARY KEY (`id`),
                UNIQUE KEY `uniq_email` (`email`),
                UNIQUE KEY `uniq_username` (`username`),
                KEY `idx_role_status` (`role_slug`, `status`),
                KEY `idx_last_activity` (`last_activity_at`)
            ) {$engine};",

            'user_friends' => "CREATE TABLE IF NOT EXISTS `{$p}user_friends` (
                `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
                `user_id` INT UNSIGNED NOT NULL,
                `friend_id` INT UNSIGNED NOT NULL,
                `status` VARCHAR(16) NOT NULL DEFAULT 'pending',
                `created_at` INT UNSIGNED NOT NULL DEFAULT 0,
                PRIMARY KEY (`id`),
                UNIQUE KEY `uniq_pair` (`user_id`, `friend_id`),
                KEY `idx_friend_status` (`friend_id`, `status`)
            ) {$engine};",

            'sessions' => "CREATE TABLE IF NOT EXISTS `{$p}sessions` (
                `session_id` VARCHAR(128) NOT NULL,
                `user_id` INT UNSIGNED NOT NULL DEFAULT 0,
                `ip_address` VARCHAR(45) NOT NULL DEFAULT '',
                `user_agent` VARCHAR(255) NOT NULL DEFAULT '',
                `current_path` VARCHAR(255) NOT NULL DEFAULT '',
                `is_bot` TINYINT(1) UNSIGNED NOT NULL DEFAULT 0,
                `expires_at` INT UNSIGNED NOT NULL DEFAULT 0,
                `updated_at` INT UNSIGNED NOT NULL DEFAULT 0,
                PRIMARY KEY (`session_id`),
                KEY `idx_expires` (`expires_at`),
                KEY `idx_user` (`user_id`)
            ) {$engine};",

            'content_categories' => "CREATE TABLE IF NOT EXISTS `{$p}content_categories` (
                `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
                `parent_id` INT UNSIGNED NOT NULL DEFAULT 0,
                `content_type` VARCHAR(24) NOT NULL DEFAULT 'news',
                `slug` VARCHAR(96) NOT NULL,
                `title` VARCHAR(160) NOT NULL,
                `description` TEXT NULL,
                `teaser_image` VARCHAR(255) NOT NULL DEFAULT '',
                `min_role` VARCHAR(32) NOT NULL DEFAULT 'guest',
                `sorting` INT NOT NULL DEFAULT 0,
                `created_at` INT UNSIGNED NOT NULL DEFAULT 0,
                PRIMARY KEY (`id`),
                UNIQUE KEY `uniq_type_slug` (`content_type`, `slug`),
                KEY `idx_parent_sort` (`parent_id`, `sorting`)
            ) {$engine};",

            'content_themes' => "CREATE TABLE IF NOT EXISTS `{$p}content_themes` (
                `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
                `category_id` INT UNSIGNED NOT NULL DEFAULT 0,
                `slug` VARCHAR(96) NOT NULL,
                `title` VARCHAR(160) NOT NULL,
                `description` TEXT NULL,
                `sorting` INT NOT NULL DEFAULT 0,
                `created_at` INT UNSIGNED NOT NULL DEFAULT 0,
                PRIMARY KEY (`id`),
                UNIQUE KEY `uniq_theme_slug` (`slug`),
                KEY `idx_cat_sort` (`category_id`, `sorting`)
            ) {$engine};",

            'contents' => "CREATE TABLE IF NOT EXISTS `{$p}contents` (
                `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
                `category_id` INT UNSIGNED NOT NULL DEFAULT 0,
                `theme_id` INT UNSIGNED NOT NULL DEFAULT 0,
                `content_type` VARCHAR(24) NOT NULL DEFAULT 'news' COMMENT 'news,article,page,download,link',
                `slug` VARCHAR(140) NOT NULL,
                `title` VARCHAR(255) NOT NULL,
                `teaser` TEXT NULL,
                `body` LONGTEXT NOT NULL,
                `teaser_image` VARCHAR(255) NOT NULL DEFAULT '',
                `download_file` VARCHAR(255) NOT NULL DEFAULT '',
                `download_size` BIGINT UNSIGNED NOT NULL DEFAULT 0,
                `external_url` VARCHAR(500) NOT NULL DEFAULT '',
                `source_name` VARCHAR(160) NOT NULL DEFAULT '',
                `source_url` VARCHAR(500) NOT NULL DEFAULT '',
                `source_text` TEXT NULL,
                `author_id` INT UNSIGNED NOT NULL DEFAULT 0,
                `author_name` VARCHAR(64) NOT NULL DEFAULT '',
                `min_role` VARCHAR(32) NOT NULL DEFAULT 'guest',
                `status` VARCHAR(16) NOT NULL DEFAULT 'published' COMMENT 'draft,pending,published,archived',
                `allow_comments` TINYINT(1) UNSIGNED NOT NULL DEFAULT 1,
                `allow_rating` TINYINT(1) UNSIGNED NOT NULL DEFAULT 1,
                `allow_print` TINYINT(1) UNSIGNED NOT NULL DEFAULT 1,
                `attachment_display_mode` VARCHAR(24) NOT NULL DEFAULT 'gallery',
                `require_dl_terms` TINYINT(1) UNSIGNED NOT NULL DEFAULT 0,
                `is_pinned` TINYINT(1) UNSIGNED NOT NULL DEFAULT 0,
                `is_broken` TINYINT(1) UNSIGNED NOT NULL DEFAULT 0,
                `views_count` INT UNSIGNED NOT NULL DEFAULT 0,
                `downloads_count` INT UNSIGNED NOT NULL DEFAULT 0,
                `published_at` INT UNSIGNED NOT NULL DEFAULT 0,
                `expires_at` INT UNSIGNED NOT NULL DEFAULT 0,
                `updated_at` INT UNSIGNED NOT NULL DEFAULT 0,
                `created_at` INT UNSIGNED NOT NULL DEFAULT 0,
                PRIMARY KEY (`id`),
                UNIQUE KEY `uniq_type_slug` (`content_type`, `slug`),
                KEY `idx_list` (`content_type`, `status`, `is_pinned`, `published_at`),
                KEY `idx_cat` (`category_id`)
            ) {$engine};",

            'comments' => "CREATE TABLE IF NOT EXISTS `{$p}comments` (
                `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
                `scope` VARCHAR(32) NOT NULL DEFAULT 'content',
                `target_id` INT UNSIGNED NOT NULL,
                `author_id` INT UNSIGNED NOT NULL DEFAULT 0,
                `author_name` VARCHAR(64) NOT NULL DEFAULT '',
                `ip_hash` VARCHAR(64) NOT NULL DEFAULT '',
                `body` TEXT NOT NULL,
                `status` VARCHAR(16) NOT NULL DEFAULT 'approved',
                `created_at` INT UNSIGNED NOT NULL DEFAULT 0,
                `updated_at` INT UNSIGNED NOT NULL DEFAULT 0,
                PRIMARY KEY (`id`),
                KEY `idx_scope_target` (`scope`, `target_id`, `status`, `created_at`)
            ) {$engine};",

            'attachments' => "CREATE TABLE IF NOT EXISTS `{$p}attachments` (
                `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
                `scope` VARCHAR(32) NOT NULL DEFAULT 'content',
                `target_id` INT UNSIGNED NOT NULL DEFAULT 0,
                `owner_id` INT UNSIGNED NOT NULL DEFAULT 0,
                `original_name` VARCHAR(255) NOT NULL,
                `stored_name` VARCHAR(255) NOT NULL,
                `mime_type` VARCHAR(100) NOT NULL DEFAULT 'application/octet-stream',
                `file_size` BIGINT UNSIGNED NOT NULL DEFAULT 0,
                `is_image` TINYINT(1) UNSIGNED NOT NULL DEFAULT 0,
                `downloads_count` INT UNSIGNED NOT NULL DEFAULT 0,
                `created_at` INT UNSIGNED NOT NULL DEFAULT 0,
                PRIMARY KEY (`id`),
                KEY `idx_scope_target` (`scope`, `target_id`),
                KEY `idx_owner` (`owner_id`)
            ) {$engine};",

            'nav_items' => "CREATE TABLE IF NOT EXISTS `{$p}nav_items` (
                `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
                `parent_id` INT UNSIGNED NOT NULL DEFAULT 0,
                `menu_zone` VARCHAR(24) NOT NULL DEFAULT 'top',
                `title` VARCHAR(100) NOT NULL,
                `url` VARCHAR(255) NOT NULL DEFAULT '',
                `open_new_tab` TINYINT(1) UNSIGNED NOT NULL DEFAULT 0,
                `min_role` VARCHAR(32) NOT NULL DEFAULT 'guest',
                `is_active` TINYINT(1) UNSIGNED NOT NULL DEFAULT 1,
                `sorting` INT NOT NULL DEFAULT 0,
                PRIMARY KEY (`id`),
                KEY `idx_zone_parent_sort` (`menu_zone`, `parent_id`, `is_active`, `sorting`)
            ) {$engine};",

            'widgets' => "CREATE TABLE IF NOT EXISTS `{$p}widgets` (
                `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
                `zone` VARCHAR(24) NOT NULL DEFAULT 'left' COMMENT 'left,right,top,bottom',
                `widget_key` VARCHAR(64) NOT NULL,
                `title` VARCHAR(120) NOT NULL,
                `config_json` TEXT NULL,
                `min_role` VARCHAR(32) NOT NULL DEFAULT 'guest',
                `is_active` TINYINT(1) UNSIGNED NOT NULL DEFAULT 1,
                `sorting` INT NOT NULL DEFAULT 0,
                PRIMARY KEY (`id`),
                KEY `idx_zone_active_sort` (`zone`, `is_active`, `sorting`)
            ) {$engine};",

            'faq_categories' => "CREATE TABLE IF NOT EXISTS `{$p}faq_categories` (
                `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
                `title` VARCHAR(140) NOT NULL,
                `description` VARCHAR(255) NOT NULL DEFAULT '',
                `min_role` VARCHAR(32) NOT NULL DEFAULT 'guest',
                `sorting` INT NOT NULL DEFAULT 0,
                `plugin_slug` VARCHAR(64) NOT NULL DEFAULT '',
                PRIMARY KEY (`id`),
                KEY `idx_sort` (`sorting`)
            ) {$engine};",

            'faqs' => "CREATE TABLE IF NOT EXISTS `{$p}faqs` (
                `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
                `category_id` INT UNSIGNED NOT NULL,
                `question` VARCHAR(255) NOT NULL,
                `subtitle` VARCHAR(255) NOT NULL DEFAULT '',
                `answer` MEDIUMTEXT NOT NULL,
                `min_role` VARCHAR(32) NOT NULL DEFAULT 'guest',
                `is_active` TINYINT(1) UNSIGNED NOT NULL DEFAULT 1,
                `sorting` INT NOT NULL DEFAULT 0,
                `plugin_slug` VARCHAR(64) NOT NULL DEFAULT '',
                `created_at` INT UNSIGNED NOT NULL DEFAULT 0,
                PRIMARY KEY (`id`),
                KEY `idx_cat_active` (`category_id`, `is_active`, `sorting`)
            ) {$engine};",

            'banners' => "CREATE TABLE IF NOT EXISTS `{$p}banners` (
                `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
                `title` VARCHAR(120) NOT NULL,
                `html_code` TEXT NOT NULL,
                `image_url` VARCHAR(255) NOT NULL DEFAULT '',
                `target_url` VARCHAR(500) NOT NULL DEFAULT '',
                `zone` VARCHAR(32) NOT NULL DEFAULT 'header',
                `weight` SMALLINT UNSIGNED NOT NULL DEFAULT 1,
                `views_count` INT UNSIGNED NOT NULL DEFAULT 0,
                `clicks_count` INT UNSIGNED NOT NULL DEFAULT 0,
                `starts_at` INT UNSIGNED NOT NULL DEFAULT 0,
                `ends_at` INT UNSIGNED NOT NULL DEFAULT 0,
                `is_active` TINYINT(1) UNSIGNED NOT NULL DEFAULT 1,
                `created_at` INT UNSIGNED NOT NULL DEFAULT 0,
                PRIMARY KEY (`id`),
                KEY `idx_zone_active` (`zone`, `is_active`)
            ) {$engine};",

            'plugins' => "CREATE TABLE IF NOT EXISTS `{$p}plugins` (
                `slug` VARCHAR(64) NOT NULL,
                `version` VARCHAR(32) NOT NULL DEFAULT '1.0.0',
                `is_active` TINYINT(1) UNSIGNED NOT NULL DEFAULT 0,
                `installed_at` INT UNSIGNED NOT NULL DEFAULT 0,
                `updated_at` INT UNSIGNED NOT NULL DEFAULT 0,
                PRIMARY KEY (`slug`)
            ) {$engine};",

            'stats_daily' => "CREATE TABLE IF NOT EXISTS `{$p}stats_daily` (
                `stat_date` DATE NOT NULL,
                `visitors` INT UNSIGNED NOT NULL DEFAULT 0,
                `pageviews` INT UNSIGNED NOT NULL DEFAULT 0,
                PRIMARY KEY (`stat_date`)
            ) {$engine};",

            'referrers' => "CREATE TABLE IF NOT EXISTS `{$p}referrers` (
                `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
                `host` VARCHAR(191) NOT NULL,
                `target_path` VARCHAR(255) NOT NULL DEFAULT '',
                `hit_at` INT UNSIGNED NOT NULL DEFAULT 0,
                PRIMARY KEY (`id`),
                KEY `idx_hit_at` (`hit_at`),
                KEY `idx_host` (`host`)
            ) {$engine};",

            'audit_log' => "CREATE TABLE IF NOT EXISTS `{$p}audit_log` (
                `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
                `user_id` INT UNSIGNED NOT NULL DEFAULT 0,
                `action` VARCHAR(64) NOT NULL,
                `context_json` TEXT NULL,
                `ip_address` VARCHAR(45) NOT NULL DEFAULT '',
                `created_at` INT UNSIGNED NOT NULL DEFAULT 0,
                PRIMARY KEY (`id`),
                KEY `idx_action_time` (`action`, `created_at`)
            ) {$engine};",

            // --- Stufe 2: Forum (8 Tabellen) ---
            'forum_boards' => "CREATE TABLE IF NOT EXISTS `{$p}forum_boards` (
                `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
                `parent_id` INT UNSIGNED NOT NULL DEFAULT 0,
                `is_category` TINYINT(1) UNSIGNED NOT NULL DEFAULT 0,
                `slug` VARCHAR(96) NOT NULL,
                `title` VARCHAR(160) NOT NULL,
                `description` VARCHAR(255) NOT NULL DEFAULT '',
                `teaser_image` VARCHAR(255) NOT NULL DEFAULT '',
                `min_role_read` VARCHAR(32) NOT NULL DEFAULT 'guest',
                `min_role_post` VARCHAR(32) NOT NULL DEFAULT 'user',
                `settings_json` TEXT NULL,
                `is_locked` TINYINT(1) UNSIGNED NOT NULL DEFAULT 0,
                `sorting` INT NOT NULL DEFAULT 0,
                `topics_count` INT UNSIGNED NOT NULL DEFAULT 0,
                `posts_count` INT UNSIGNED NOT NULL DEFAULT 0,
                `last_post_id` INT UNSIGNED NOT NULL DEFAULT 0,
                `last_post_at` INT UNSIGNED NOT NULL DEFAULT 0,
                PRIMARY KEY (`id`),
                UNIQUE KEY `uniq_slug` (`slug`),
                KEY `idx_parent_sort` (`parent_id`, `sorting`)
            ) {$engine};",

            'forum_prefixes' => "CREATE TABLE IF NOT EXISTS `{$p}forum_prefixes` (
                `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
                `board_id` INT UNSIGNED NOT NULL DEFAULT 0,
                `label` VARCHAR(48) NOT NULL,
                `color_hex` VARCHAR(6) NOT NULL DEFAULT '147a42',
                `sorting` INT NOT NULL DEFAULT 0,
                PRIMARY KEY (`id`),
                KEY `idx_board_sort` (`board_id`, `sorting`)
            ) {$engine};",

            'forum_ranks' => "CREATE TABLE IF NOT EXISTS `{$p}forum_ranks` (
                `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
                `title` VARCHAR(64) NOT NULL,
                `min_posts` INT UNSIGNED NOT NULL DEFAULT 0,
                `badge_color` VARCHAR(6) NOT NULL DEFAULT '147a42',
                `image_path` VARCHAR(255) NOT NULL DEFAULT '',
                `sorting` INT NOT NULL DEFAULT 0,
                PRIMARY KEY (`id`),
                KEY `idx_min_posts` (`min_posts`)
            ) {$engine};",

            'forum_topics' => "CREATE TABLE IF NOT EXISTS `{$p}forum_topics` (
                `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
                `board_id` INT UNSIGNED NOT NULL,
                `prefix_id` INT UNSIGNED NOT NULL DEFAULT 0,
                `title` VARCHAR(200) NOT NULL,
                `icon` VARCHAR(32) NOT NULL DEFAULT '',
                `author_id` INT UNSIGNED NOT NULL DEFAULT 0,
                `author_name` VARCHAR(64) NOT NULL DEFAULT '',
                `is_pinned` TINYINT(1) UNSIGNED NOT NULL DEFAULT 0,
                `is_locked` TINYINT(1) UNSIGNED NOT NULL DEFAULT 0,
                `is_solved` TINYINT(1) UNSIGNED NOT NULL DEFAULT 0,
                `views_count` INT UNSIGNED NOT NULL DEFAULT 0,
                `replies_count` INT UNSIGNED NOT NULL DEFAULT 0,
                `last_post_id` INT UNSIGNED NOT NULL DEFAULT 0,
                `last_post_author_id` INT UNSIGNED NOT NULL DEFAULT 0,
                `last_post_author_name` VARCHAR(64) NOT NULL DEFAULT '',
                `last_post_at` INT UNSIGNED NOT NULL DEFAULT 0,
                `created_at` INT UNSIGNED NOT NULL DEFAULT 0,
                PRIMARY KEY (`id`),
                KEY `idx_board_list` (`board_id`, `is_pinned`, `last_post_at`)
            ) {$engine};",

            'forum_posts' => "CREATE TABLE IF NOT EXISTS `{$p}forum_posts` (
                `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
                `topic_id` INT UNSIGNED NOT NULL,
                `board_id` INT UNSIGNED NOT NULL,
                `author_id` INT UNSIGNED NOT NULL DEFAULT 0,
                `author_name` VARCHAR(64) NOT NULL DEFAULT '',
                `ip_hash` VARCHAR(64) NOT NULL DEFAULT '',
                `icon` VARCHAR(32) NOT NULL DEFAULT '',
                `body` MEDIUMTEXT NOT NULL,
                `edited_by` INT UNSIGNED NOT NULL DEFAULT 0,
                `edited_at` INT UNSIGNED NOT NULL DEFAULT 0,
                `edit_reason` VARCHAR(255) NOT NULL DEFAULT '',
                `edit_count` INT UNSIGNED NOT NULL DEFAULT 0,
                `created_at` INT UNSIGNED NOT NULL DEFAULT 0,
                PRIMARY KEY (`id`),
                KEY `idx_topic_time` (`topic_id`, `created_at`),
                KEY `idx_author` (`author_id`)
            ) {$engine};",

            'forum_polls' => "CREATE TABLE IF NOT EXISTS `{$p}forum_polls` (
                `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
                `topic_id` INT UNSIGNED NOT NULL,
                `question` VARCHAR(255) NOT NULL,
                `allow_multiple` TINYINT(1) UNSIGNED NOT NULL DEFAULT 0,
                `hide_results` TINYINT(1) UNSIGNED NOT NULL DEFAULT 0,
                `show_results_nonvoters` TINYINT(1) UNSIGNED NOT NULL DEFAULT 0,
                `min_role` VARCHAR(32) NOT NULL DEFAULT 'user',
                `ends_at` INT UNSIGNED NOT NULL DEFAULT 0,
                `created_at` INT UNSIGNED NOT NULL DEFAULT 0,
                PRIMARY KEY (`id`),
                UNIQUE KEY `uniq_topic` (`topic_id`)
            ) {$engine};",

            'forum_poll_options' => "CREATE TABLE IF NOT EXISTS `{$p}forum_poll_options` (
                `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
                `poll_id` INT UNSIGNED NOT NULL,
                `label` VARCHAR(160) NOT NULL,
                `votes_count` INT UNSIGNED NOT NULL DEFAULT 0,
                `sorting` INT NOT NULL DEFAULT 0,
                PRIMARY KEY (`id`),
                KEY `idx_poll_sort` (`poll_id`, `sorting`)
            ) {$engine};",

            'forum_poll_votes' => "CREATE TABLE IF NOT EXISTS `{$p}forum_poll_votes` (
                `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
                `poll_id` INT UNSIGNED NOT NULL,
                `option_id` INT UNSIGNED NOT NULL,
                `user_id` INT UNSIGNED NOT NULL,
                `created_at` INT UNSIGNED NOT NULL DEFAULT 0,
                PRIMARY KEY (`id`),
                UNIQUE KEY `uniq_poll_user_opt` (`poll_id`, `user_id`, `option_id`),
                KEY `idx_poll_user` (`poll_id`, `user_id`)
            ) {$engine};",

            // --- Stufe 2.2: PN-Center, Gästebuch & Portal-Umfragen (5 Tabellen) ---
            'private_messages' => "CREATE TABLE IF NOT EXISTS `{$p}private_messages` (
                `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
                `sender_id` INT UNSIGNED NOT NULL,
                `recipient_id` INT UNSIGNED NOT NULL,
                `subject` VARCHAR(180) NOT NULL,
                `body` MEDIUMTEXT NOT NULL,
                `is_read` TINYINT(1) UNSIGNED NOT NULL DEFAULT 0,
                `read_at` INT UNSIGNED NOT NULL DEFAULT 0,
                `deleted_by_sender` TINYINT(1) UNSIGNED NOT NULL DEFAULT 0,
                `deleted_by_recipient` TINYINT(1) UNSIGNED NOT NULL DEFAULT 0,
                `created_at` INT UNSIGNED NOT NULL DEFAULT 0,
                PRIMARY KEY (`id`),
                KEY `idx_recipient_inbox` (`recipient_id`, `deleted_by_recipient`, `is_read`, `created_at`),
                KEY `idx_sender_outbox` (`sender_id`, `deleted_by_sender`, `created_at`)
            ) {$engine};",

            'guestbook_entries' => "CREATE TABLE IF NOT EXISTS `{$p}guestbook_entries` (
                `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
                `author_id` INT UNSIGNED NOT NULL DEFAULT 0,
                `author_name` VARCHAR(64) NOT NULL,
                `author_email` VARCHAR(191) NOT NULL DEFAULT '',
                `homepage` VARCHAR(255) NOT NULL DEFAULT '',
                `ip_hash` VARCHAR(64) NOT NULL DEFAULT '',
                `body` TEXT NOT NULL,
                `admin_reply` TEXT NULL,
                `status` VARCHAR(16) NOT NULL DEFAULT 'approved',
                `created_at` INT UNSIGNED NOT NULL DEFAULT 0,
                PRIMARY KEY (`id`),
                KEY `idx_status_created` (`status`, `created_at`)
            ) {$engine};",

            'polls' => "CREATE TABLE IF NOT EXISTS `{$p}polls` (
                `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
                `question` VARCHAR(255) NOT NULL,
                `description` TEXT NULL,
                `allow_multiple` TINYINT(1) UNSIGNED NOT NULL DEFAULT 0,
                `min_role` VARCHAR(32) NOT NULL DEFAULT 'guest',
                `is_active` TINYINT(1) UNSIGNED NOT NULL DEFAULT 1,
                `starts_at` INT UNSIGNED NOT NULL DEFAULT 0,
                `ends_at` INT UNSIGNED NOT NULL DEFAULT 0,
                `max_votes` INT UNSIGNED NOT NULL DEFAULT 0,
                `allow_comments` TINYINT(1) UNSIGNED NOT NULL DEFAULT 1,
                `hide_results` TINYINT(1) UNSIGNED NOT NULL DEFAULT 0,
                `created_at` INT UNSIGNED NOT NULL DEFAULT 0,
                PRIMARY KEY (`id`),
                KEY `idx_active_created` (`is_active`, `created_at`)
            ) {$engine};",

            'poll_options' => "CREATE TABLE IF NOT EXISTS `{$p}poll_options` (
                `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
                `poll_id` INT UNSIGNED NOT NULL,
                `label` VARCHAR(160) NOT NULL,
                `votes_count` INT UNSIGNED NOT NULL DEFAULT 0,
                `sorting` INT NOT NULL DEFAULT 0,
                PRIMARY KEY (`id`),
                KEY `idx_poll_sort` (`poll_id`, `sorting`)
            ) {$engine};",

            'poll_votes' => "CREATE TABLE IF NOT EXISTS `{$p}poll_votes` (
                `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
                `poll_id` INT UNSIGNED NOT NULL,
                `option_id` INT UNSIGNED NOT NULL,
                `user_id` INT UNSIGNED NOT NULL DEFAULT 0,
                `ip_hash` VARCHAR(64) NOT NULL DEFAULT '',
                `created_at` INT UNSIGNED NOT NULL DEFAULT 0,
                PRIMARY KEY (`id`),
                KEY `idx_poll_user` (`poll_id`, `user_id`),
                KEY `idx_poll_ip` (`poll_id`, `ip_hash`)
            ) {$engine};",

            // --- Stufe 2.3: Bildergalerie, Eventkalender & Shoutbox (5 Tabellen) ---
            'gallery_albums' => "CREATE TABLE IF NOT EXISTS `{$p}gallery_albums` (
                `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
                `slug` VARCHAR(96) NOT NULL,
                `title` VARCHAR(160) NOT NULL,
                `description` VARCHAR(255) NOT NULL DEFAULT '',
                `cover_path` VARCHAR(255) NOT NULL DEFAULT '',
                `min_role` VARCHAR(32) NOT NULL DEFAULT 'guest',
                `sorting` INT NOT NULL DEFAULT 0,
                `created_at` INT UNSIGNED NOT NULL DEFAULT 0,
                PRIMARY KEY (`id`),
                UNIQUE KEY `uniq_slug` (`slug`),
                KEY `idx_sort` (`sorting`)
            ) {$engine};",

            'gallery_images' => "CREATE TABLE IF NOT EXISTS `{$p}gallery_images` (
                `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
                `album_id` INT UNSIGNED NOT NULL,
                `owner_id` INT UNSIGNED NOT NULL DEFAULT 0,
                `title` VARCHAR(160) NOT NULL,
                `caption` TEXT NULL,
                `image_path` VARCHAR(255) NOT NULL,
                `thumb_path` VARCHAR(255) NOT NULL DEFAULT '',
                `views_count` INT UNSIGNED NOT NULL DEFAULT 0,
                `created_at` INT UNSIGNED NOT NULL DEFAULT 0,
                PRIMARY KEY (`id`),
                KEY `idx_album_created` (`album_id`, `created_at`)
            ) {$engine};",

            'events' => "CREATE TABLE IF NOT EXISTS `{$p}events` (
                `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
                `title` VARCHAR(180) NOT NULL,
                `description` TEXT NULL,
                `location` VARCHAR(160) NOT NULL DEFAULT '',
                `starts_at` INT UNSIGNED NOT NULL,
                `ends_at` INT UNSIGNED NOT NULL DEFAULT 0,
                `category` VARCHAR(48) NOT NULL DEFAULT 'Community',
                `min_role` VARCHAR(32) NOT NULL DEFAULT 'guest',
                `author_id` INT UNSIGNED NOT NULL DEFAULT 0,
                `created_at` INT UNSIGNED NOT NULL DEFAULT 0,
                PRIMARY KEY (`id`),
                KEY `idx_starts_at` (`starts_at`)
            ) {$engine};",

            'event_rsvps' => "CREATE TABLE IF NOT EXISTS `{$p}event_rsvps` (
                `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
                `event_id` INT UNSIGNED NOT NULL,
                `user_id` INT UNSIGNED NOT NULL,
                `status` VARCHAR(16) NOT NULL DEFAULT 'yes',
                `note` VARCHAR(160) NOT NULL DEFAULT '',
                `updated_at` INT UNSIGNED NOT NULL DEFAULT 0,
                PRIMARY KEY (`id`),
                UNIQUE KEY `uniq_event_user` (`event_id`, `user_id`),
                KEY `idx_event_status` (`event_id`, `status`)
            ) {$engine};",

            'shoutbox_messages' => "CREATE TABLE IF NOT EXISTS `{$p}shoutbox_messages` (
                `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
                `author_id` INT UNSIGNED NOT NULL DEFAULT 0,
                `author_name` VARCHAR(64) NOT NULL,
                `ip_hash` VARCHAR(64) NOT NULL DEFAULT '',
                `body` VARCHAR(320) NOT NULL,
                `created_at` INT UNSIGNED NOT NULL DEFAULT 0,
                PRIMARY KEY (`id`),
                KEY `idx_created` (`created_at`)
            ) {$engine};",

            'links' => "CREATE TABLE IF NOT EXISTS `{$p}links` (
                `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
                `category_id` INT UNSIGNED NOT NULL DEFAULT 0,
                `title` VARCHAR(180) NOT NULL,
                `url` VARCHAR(500) NOT NULL,
                `description` TEXT NULL,
                `preview_image` VARCHAR(255) NOT NULL DEFAULT '',
                `author_id` INT UNSIGNED NOT NULL DEFAULT 0,
                `author_name` VARCHAR(64) NOT NULL DEFAULT '',
                `status` VARCHAR(16) NOT NULL DEFAULT 'published',
                `min_role` VARCHAR(32) NOT NULL DEFAULT 'guest',
                `clicks_count` INT UNSIGNED NOT NULL DEFAULT 0,
                `is_broken` TINYINT(1) UNSIGNED NOT NULL DEFAULT 0,
                `created_at` INT UNSIGNED NOT NULL DEFAULT 0,
                `updated_at` INT UNSIGNED NOT NULL DEFAULT 0,
                PRIMARY KEY (`id`),
                KEY `idx_status_cat` (`status`, `category_id`),
                KEY `idx_clicks` (`clicks_count`)
            ) {$engine};",

            'content_ratings' => "CREATE TABLE IF NOT EXISTS `{$p}content_ratings` (
                `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
                `scope` VARCHAR(24) NOT NULL DEFAULT 'content',
                `target_id` INT UNSIGNED NOT NULL,
                `user_id` INT UNSIGNED NOT NULL DEFAULT 0,
                `ip_hash` VARCHAR(64) NOT NULL DEFAULT '',
                `rating` TINYINT UNSIGNED NOT NULL DEFAULT 5,
                `created_at` INT UNSIGNED NOT NULL DEFAULT 0,
                PRIMARY KEY (`id`),
                KEY `idx_scope_target` (`scope`, `target_id`),
                KEY `idx_user_vote` (`scope`, `target_id`, `user_id`),
                KEY `idx_ip_vote` (`scope`, `target_id`, `ip_hash`)
            ) {$engine};",

            'broken_reports' => "CREATE TABLE IF NOT EXISTS `{$p}broken_reports` (
                `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
                `scope` VARCHAR(24) NOT NULL DEFAULT 'download',
                `target_id` INT UNSIGNED NOT NULL,
                `target_title` VARCHAR(200) NOT NULL DEFAULT '',
                `reporter_id` INT UNSIGNED NOT NULL DEFAULT 0,
                `reporter_name` VARCHAR(64) NOT NULL DEFAULT '',
                `reason` VARCHAR(400) NOT NULL DEFAULT '',
                `status` VARCHAR(16) NOT NULL DEFAULT 'open',
                `resolved_by` INT UNSIGNED NOT NULL DEFAULT 0,
                `resolved_at` INT UNSIGNED NOT NULL DEFAULT 0,
                `created_at` INT UNSIGNED NOT NULL DEFAULT 0,
                PRIMARY KEY (`id`),
                KEY `idx_status_scope` (`status`, `scope`),
                KEY `idx_target` (`scope`, `target_id`)
            ) {$engine};",

            'profile_fields' => "CREATE TABLE IF NOT EXISTS `{$p}profile_fields` (
                `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
                `field_key` VARCHAR(64) NOT NULL,
                `label` VARCHAR(100) NOT NULL,
                `field_type` VARCHAR(16) NOT NULL DEFAULT 'text',
                `options_json` TEXT NULL,
                `is_required` TINYINT(1) UNSIGNED NOT NULL DEFAULT 0,
                `is_public` TINYINT(1) UNSIGNED NOT NULL DEFAULT 1,
                `sorting` INT NOT NULL DEFAULT 0,
                `created_at` INT UNSIGNED NOT NULL DEFAULT 0,
                PRIMARY KEY (`id`),
                UNIQUE KEY `uniq_field_key` (`field_key`),
                KEY `idx_sorting` (`sorting`)
            ) {$engine};",

            'user_field_values' => "CREATE TABLE IF NOT EXISTS `{$p}user_field_values` (
                `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
                `user_id` INT UNSIGNED NOT NULL,
                `field_id` INT UNSIGNED NOT NULL,
                `field_value` TEXT NOT NULL,
                `updated_at` INT UNSIGNED NOT NULL DEFAULT 0,
                PRIMARY KEY (`id`),
                UNIQUE KEY `uniq_user_field` (`user_id`, `field_id`),
                KEY `idx_field_id` (`field_id`)
            ) {$engine};",

            'profile_guestbook' => "CREATE TABLE IF NOT EXISTS `{$p}profile_guestbook` (
                `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
                `profile_user_id` INT UNSIGNED NOT NULL,
                `author_id` INT UNSIGNED NOT NULL DEFAULT 0,
                `author_name` VARCHAR(64) NOT NULL,
                `body` TEXT NOT NULL,
                `created_at` INT UNSIGNED NOT NULL DEFAULT 0,
                PRIMARY KEY (`id`),
                KEY `idx_profile_created` (`profile_user_id`, `created_at`)
            ) {$engine};",

            'forum_notices' => "CREATE TABLE IF NOT EXISTS `{$p}forum_notices` (
                `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
                `board_id` INT UNSIGNED NOT NULL DEFAULT 0,
                `title` VARCHAR(160) NOT NULL,
                `body` TEXT NOT NULL,
                `target_url` VARCHAR(255) NOT NULL DEFAULT '',
                `show_on_index` TINYINT(1) UNSIGNED NOT NULL DEFAULT 1,
                `style_type` VARCHAR(16) NOT NULL DEFAULT 'info',
                `is_active` TINYINT(1) UNSIGNED NOT NULL DEFAULT 1,
                `starts_at` INT UNSIGNED NOT NULL DEFAULT 0,
                `ends_at` INT UNSIGNED NOT NULL DEFAULT 0,
                `created_at` INT UNSIGNED NOT NULL DEFAULT 0,
                PRIMARY KEY (`id`),
                KEY `idx_board_active` (`board_id`, `is_active`)
            ) {$engine};",

            'forum_favorites' => "CREATE TABLE IF NOT EXISTS `{$p}forum_favorites` (
                `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
                `user_id` INT UNSIGNED NOT NULL,
                `topic_id` INT UNSIGNED NOT NULL,
                `notify_reply` TINYINT(1) UNSIGNED NOT NULL DEFAULT 1,
                `created_at` INT UNSIGNED NOT NULL DEFAULT 0,
                PRIMARY KEY (`id`),
                UNIQUE KEY `uniq_user_topic` (`user_id`, `topic_id`),
                KEY `idx_topic_notify` (`topic_id`, `notify_reply`)
            ) {$engine};",

            'forum_reads' => "CREATE TABLE IF NOT EXISTS `{$p}forum_reads` (
                `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
                `user_id` INT UNSIGNED NOT NULL,
                `topic_id` INT UNSIGNED NOT NULL,
                `last_read_at` INT UNSIGNED NOT NULL DEFAULT 0,
                PRIMARY KEY (`id`),
                UNIQUE KEY `uniq_read_user_topic` (`user_id`, `topic_id`),
                KEY `idx_read_user` (`user_id`)
            ) {$engine};",

            'forum_thanks' => "CREATE TABLE IF NOT EXISTS `{$p}forum_thanks` (
                `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
                `post_id` INT UNSIGNED NOT NULL,
                `user_id` INT UNSIGNED NOT NULL,
                `created_at` INT UNSIGNED NOT NULL DEFAULT 0,
                PRIMARY KEY (`id`),
                UNIQUE KEY `uniq_post_user` (`post_id`, `user_id`),
                KEY `idx_post` (`post_id`)
            ) {$engine};",

            'smilies' => "CREATE TABLE IF NOT EXISTS `{$p}smilies` (
                `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
                `code` VARCHAR(32) NOT NULL,
                `symbol` VARCHAR(16) NOT NULL DEFAULT '',
                `label` VARCHAR(64) NOT NULL DEFAULT '',
                `image_path` VARCHAR(255) NOT NULL DEFAULT '',
                `sorting` INT NOT NULL DEFAULT 0,
                `is_active` TINYINT(1) UNSIGNED NOT NULL DEFAULT 1,
                PRIMARY KEY (`id`),
                UNIQUE KEY `uniq_smiley_code` (`code`),
                KEY `idx_smiley_sort` (`sorting`)
            ) {$engine};",

            'styles' => "CREATE TABLE IF NOT EXISTS `{$p}styles` (
                `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
                `slug` VARCHAR(64) NOT NULL,
                `name` VARCHAR(120) NOT NULL,
                `base_theme` VARCHAR(32) NOT NULL DEFAULT 'default',
                `color_preset` VARCHAR(32) NOT NULL DEFAULT 'petrol',
                `mng_mode` VARCHAR(16) NOT NULL DEFAULT 'dark',
                `portal_width` SMALLINT UNSIGNED NOT NULL DEFAULT 1120,
                `font_size_px` TINYINT UNSIGNED NOT NULL DEFAULT 14,
                `vars_json` TEXT NULL,
                `custom_css` MEDIUMTEXT NULL,
                `is_default` TINYINT(1) UNSIGNED NOT NULL DEFAULT 0,
                `allow_user_switch` TINYINT(1) UNSIGNED NOT NULL DEFAULT 1,
                `created_at` INT UNSIGNED NOT NULL DEFAULT 0,
                `updated_at` INT UNSIGNED NOT NULL DEFAULT 0,
                PRIMARY KEY (`id`),
                UNIQUE KEY `uniq_style_slug` (`slug`),
                KEY `idx_style_default` (`is_default`)
            ) {$engine};",

            'wrappers' => "CREATE TABLE IF NOT EXISTS `{$p}wrappers` (
                `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
                `slug` VARCHAR(64) NOT NULL,
                `title` VARCHAR(160) NOT NULL,
                `target_url` VARCHAR(500) NOT NULL,
                `height_px` SMALLINT UNSIGNED NOT NULL DEFAULT 680,
                `min_role` VARCHAR(32) NOT NULL DEFAULT 'guest',
                `require_consent` TINYINT(1) UNSIGNED NOT NULL DEFAULT 1,
                `description` TEXT NULL,
                `is_active` TINYINT(1) UNSIGNED NOT NULL DEFAULT 1,
                `created_at` INT UNSIGNED NOT NULL DEFAULT 0,
                PRIMARY KEY (`id`),
                UNIQUE KEY `uniq_wrapper_slug` (`slug`)
            ) {$engine};",

            'user_ignores' => "CREATE TABLE IF NOT EXISTS `{$p}user_ignores` (
                `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
                `user_id` INT UNSIGNED NOT NULL,
                `ignored_user_id` INT UNSIGNED NOT NULL,
                `created_at` INT UNSIGNED NOT NULL DEFAULT 0,
                PRIMARY KEY (`id`),
                UNIQUE KEY `uniq_ignore_pair` (`user_id`, `ignored_user_id`),
                KEY `idx_ignore_user` (`user_id`)
            ) {$engine};",

            'template_overrides' => "CREATE TABLE IF NOT EXISTS `{$p}template_overrides` (
                `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
                `slot_key` VARCHAR(64) NOT NULL,
                `title` VARCHAR(160) NOT NULL,
                `content_html` MEDIUMTEXT NULL,
                `is_active` TINYINT(1) UNSIGNED NOT NULL DEFAULT 1,
                `updated_at` INT UNSIGNED NOT NULL DEFAULT 0,
                PRIMARY KEY (`id`),
                UNIQUE KEY `uniq_slot_key` (`slot_key`)
            ) {$engine};",

            'teasers' => "CREATE TABLE IF NOT EXISTS `{$p}teasers` (
                `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
                `title` VARCHAR(180) NOT NULL,
                `subtitle` VARCHAR(320) NOT NULL DEFAULT '',
                `image_url` VARCHAR(255) NOT NULL DEFAULT '',
                `target_url` VARCHAR(500) NOT NULL DEFAULT '',
                `button_label` VARCHAR(64) NOT NULL DEFAULT 'Mehr erfahren',
                `sorting` INT NOT NULL DEFAULT 0,
                `is_active` TINYINT(1) UNSIGNED NOT NULL DEFAULT 1,
                `starts_at` INT UNSIGNED NOT NULL DEFAULT 0,
                `ends_at` INT UNSIGNED NOT NULL DEFAULT 0,
                `created_at` INT UNSIGNED NOT NULL DEFAULT 0,
                PRIMARY KEY (`id`),
                KEY `idx_teaser_active_sort` (`is_active`, `sorting`)
            ) {$engine};",
        ];
    }

    /**
     * Standard-Rollen mit konfigurierbaren Statusfarben (dynamisch aus dem ACP).
     *
     * @return list<array{slug: string, label: string, level: int, color_hex: string}>
     */
    public static function defaultRoles(): array
    {
        return [
            ['slug' => 'guest', 'label' => 'Gast', 'level' => 0, 'color_hex' => '64748b'],
            ['slug' => 'banned', 'label' => 'Gesperrt', 'level' => 1, 'color_hex' => '991b1b'],
            ['slug' => 'user', 'label' => 'Benutzer', 'level' => 10, 'color_hex' => '1d8434'],
            ['slug' => 'junior', 'label' => 'Junior-Mitglied', 'level' => 20, 'color_hex' => 'b8860b'],
            ['slug' => 'member', 'label' => 'Mitglied', 'level' => 30, 'color_hex' => 'd85a00'],
            ['slug' => 'vip', 'label' => 'VIP', 'level' => 40, 'color_hex' => '0097a7'],
            ['slug' => 'mod', 'label' => 'Moderator', 'level' => 50, 'color_hex' => '16a34a'],
            ['slug' => 'supermod', 'label' => 'Super-Moderator', 'level' => 70, 'color_hex' => '9333ea'],
            ['slug' => 'admin', 'label' => 'Administrator', 'level' => 90, 'color_hex' => 'dc2626'],
            ['slug' => 'mainadmin', 'label' => 'Hauptadministrator', 'level' => 100, 'color_hex' => '2563eb'],
        ];
    }

    /**
     * Standard-Konfigurationswerte bei Neuinstallation.
     *
     * @return array<string, array{0: mixed, 1: string}> key => [value, group]
     */
    public static function defaultConfig(): array
    {
        return [
            'site_name' => ['MyNextCMS', 'general'],
            'site_slogan' => ['Modernes Community- & Portal-CMS', 'general'],
            'site_url' => ['https://localhost', 'general'],
            'site_email' => ['info@example.org', 'general'],
            'site_theme' => ['default', 'design'],
            'site_color_preset' => ['petrol', 'design'],
            'mng_theme_mode' => ['light', 'design'],
            'site_ticker_text' => ['Herzlich willkommen in unserer Community – alle Neuigkeiten, Forenthemen und Events auf einen Blick!', 'design'],
            'site_bg_path' => ['', 'design'],
            'site_maintenance' => [false, 'maintenance'],
            'site_maintenance_msg' => ['Die Website befindet sich kurzzeitig im Wartungsmodus.', 'maintenance'],
            'service_mode_routes' => [[], 'maintenance'],
            'captcha_enabled' => [true, 'security'],
            'captcha_provider' => ['local', 'security'],
            'captcha_sitekey' => ['', 'security'],
            'captcha_secretkey' => ['', 'security'],
            'contact_rate_limit' => [3, 'security'],
            'word_filter' => ['', 'security'],
            'banned_ips' => ['', 'security'],
            'mail_transport' => ['php', 'mailer'],
            'smtp_host' => ['', 'mailer'],
            'smtp_port' => [587, 'mailer'],
            'smtp_encryption' => ['tls', 'mailer'],
            'smtp_user' => ['', 'mailer'],
            'smtp_pass' => ['', 'mailer'],
            'registration_enabled' => [true, 'users'],
            'registration_require_activation' => [true, 'users'],
            'status_colors_body' => [true, 'users'],
            'status_colors_left' => [true, 'users'],
            'status_colors_right' => [true, 'users'],
            'meta_description' => ['', 'meta'],
            'meta_keywords' => ['', 'meta'],
            'meta_og_image' => ['', 'meta'],
            'legal_imprint' => ['', 'legal'],
            'legal_privacy' => ['', 'legal'],
            'legal_rules' => ['', 'legal'],
            'social_links' => [[], 'social'],
            'frontpage_mode' => ['classic_grid', 'frontpage'],
            'frontpage_page_id' => [0, 'frontpage'],
            'frontpage_news_limit' => [6, 'frontpage'],
            'frontpage_articles_limit' => [5, 'frontpage'],
            'frontpage_forum_limit' => [5, 'frontpage'],
            'frontpage_downloads_limit' => [5, 'frontpage'],
            'notify_new_submission' => [true, 'notify'],
            'notify_broken_report' => [true, 'notify'],
            'notify_profile_gb_pm' => [true, 'notify'],
            'notify_friend_pm' => [true, 'notify'],
            'notify_forum_reply_pm' => [true, 'notify'],
            'avatar_max_kb' => [512, 'avatar'],
            'avatar_max_px' => [256, 'avatar'],
            'photo_max_kb' => [2048, 'avatar'],
            'photo_max_px' => [1200, 'avatar'],
            'text_imgresize' => [true, 'design'],
            'image_resize_width' => [800, 'design'],
            'image_resize_height' => [600, 'design'],
            'user_imgresize' => [true, 'avatar'],
            'sig_image_max_width' => [500, 'avatar'],
            'sig_image_max_height' => [150, 'avatar'],
            'rss_enabled' => [true, 'rss'],
            'rss_limit' => [20, 'rss'],
            'forum_topics_per_page' => [20, 'forum'],
            'forum_posts_per_page' => [15, 'forum'],
            'forum_max_sig_len' => [600, 'forum'],
            'forum_thanks_enabled' => [true, 'forum'],
            'forum_attachments_enabled' => [true, 'forum'],
            'guestbook_per_page' => [15, 'guestbook'],
            'guestbook_guests_allowed' => [true, 'guestbook'],
            'guestbook_moderate' => [false, 'guestbook'],
            'guestbook_flood_sec' => [30, 'guestbook'],
            'content_news_per_page' => [10, 'content'],
            'content_articles_per_page' => [12, 'content'],
            'content_downloads_per_page' => [15, 'content'],
            'content_links_per_page' => [20, 'content'],
            'content_ratings_enabled' => [true, 'content'],
            'content_print_enabled' => [true, 'content'],
            'content_submissions_enabled' => [true, 'content'],
            'comment_guests_allowed' => [false, 'comment'],
            'comment_moderate' => [false, 'comment'],
            'comment_flood_sec' => [20, 'comment'],
            'comment_max_len' => [2500, 'comment'],
            'member_list_public' => [true, 'member'],
            'member_profile_gb_global' => [true, 'member'],
            'member_friends_enabled' => [true, 'member'],
            'member_online_timeout_min' => [15, 'member'],
            'register_require_rules' => [true, 'register'],
            'register_min_password_len' => [8, 'register'],
            'register_welcome_pm' => [true, 'register'],
            'avatar_gallery_enabled' => [true, 'avatar'],
            'avatar_upload_enabled' => [true, 'avatar'],
            'brokenlink_guests_allowed' => [true, 'brokenlink'],
            'download_require_terms' => [false, 'brokenlink'],
            'fileservice_max_mb' => [10, 'fileservice'],
            'fileservice_allowed_ext' => ['zip,pdf,png,jpg,jpeg,webp,txt,mp3,mp4', 'fileservice'],
            'referer_tracking_enabled' => [true, 'referer'],
            'stats_tracking_enabled' => [true, 'referer'],
            'referer_retention_days' => [90, 'referer'],
            'teaser_slider_enabled' => [true, 'frontpage'],
            'teaser_autoplay_sec' => [6, 'frontpage'],
            'frontpage_title' => ['', 'frontpage'],
            'meta_author_email' => ['', 'meta'],
            'meta_robots_revisit' => ['', 'meta'],
            'site_bodyclass' => ['', 'meta'],
            'contact_page_title' => ['Kontakt', 'mailer'],
            'contact_page_text' => ['', 'mailer'],
            'mail_footer_text' => ['', 'mailer'],
            'mail_footer_html' => ['', 'mailer'],
            'captcha_bypass_role' => ['', 'security'],
            'banned_referrers' => ['', 'security'],
            'comment_order' => ['asc', 'comment'],
            'guestbook_enabled' => [true, 'guestbook'],
            'guestbook_title' => ['Gästebuch', 'guestbook'],
            'guestbook_welcome' => ['', 'guestbook'],
            'guestbook_max_len' => [4000, 'guestbook'],
            'download_terms_text' => ['', 'brokenlink'],
            'download_min_role' => ['guest', 'brokenlink'],
            'content_teaser_len' => [240, 'content'],
            'member_per_page' => [24, 'member'],
            'member_name_min' => [3, 'member'],
            'member_name_max' => [32, 'member'],
            'member_allow_ghost' => [true, 'member'],
            'member_allow_delete' => [true, 'member'],
            'member_allow_design_switch' => [true, 'member'],
            'referer_filter' => ['', 'referer'],
            'legal_liability' => ['', 'legal'],
        ];
    }

    /**
     * Führt alle CREATE TABLE Statements & Default-Seeds idempotent aus.
     */
    public static function installAll(Database $db): void
    {
        foreach (self::tables($db->prefix()) as $sql) {
            $db->pdo()->exec($sql);
        }

        $rolesTable = $db->table('roles');
        foreach (self::defaultRoles() as $role) {
            $db->execute(
                "INSERT IGNORE INTO {$rolesTable} (slug, label, level, color_hex, is_system)
                 VALUES (:slug, :label, :level, :color, 1)",
                [
                    'slug' => $role['slug'],
                    'label' => $role['label'],
                    'level' => $role['level'],
                    'color' => $role['color_hex'],
                ]
            );
        }

        $cfg = new Config();
        foreach (self::defaultConfig() as $key => [$value, $group]) {
            $exists = $db->fetchValue(
                'SELECT 1 FROM ' . $db->table('config') . ' WHERE config_key = ? LIMIT 1',
                [$key]
            );
            if ($exists === null) {
                $cfg->save($db, $key, $value, $group);
            }
        }

        // Standard-Forenränge & Demo-Board idempotent anlegen
        (new \MyNextCMS\Models\Forum($db))->seedDefaults();
    }

    /**
     * Sicheres, nicht-destruktives Schema-Upgrade für laufende Live- & Test-Installationen (MySQL & SQLite).
     * Legt fehlende Core-Tabellen sowie neue Spalten auf Bestandstabellen an, ohne bestehende Daten anzutasten.
     *
     * @return array{checked: int, created: list<string>, columns_added: list<string>, driver: string}
     */
    public static function ensureUpToDate(Database $db): array
    {
        $pdo = $db->pdo();
        $driver = strtolower((string)$pdo->getAttribute(\PDO::ATTR_DRIVER_NAME));
        $prefix = $db->prefix();

        $existing = [];
        if ($driver === 'sqlite') {
            $rows = $db->fetchAll("SELECT name FROM sqlite_master WHERE type = 'table'");
            foreach ($rows as $r) {
                $existing[(string)$r['name']] = true;
            }
        } else {
            $stmt = $pdo->query('SHOW TABLES');
            if ($stmt !== false) {
                foreach ($stmt->fetchAll(\PDO::FETCH_NUM) as $row) {
                    if (isset($row[0])) {
                        $existing[(string)$row[0]] = true;
                    }
                }
            }
        }

        $tables = self::tables($prefix);
        $created = [];
        foreach ($tables as $baseName => $mysqlDdl) {
            $fullName = $prefix . $baseName;
            if (isset($existing[$fullName])) {
                continue;
            }

            $ddl = $driver === 'sqlite' ? self::convertMysqlDdlToSqlite($mysqlDdl) : $mysqlDdl;
            $pdo->exec($ddl);
            $created[] = $fullName;
            $existing[$fullName] = true;
        }

        // Sichere Spalten-Erweiterungen auf bestehenden Tabellen
        $columnsAdded = [];
        foreach (self::columnUpgrades() as $spec) {
            $fullTable = $prefix . $spec['table'];
            if (!isset($existing[$fullTable])) {
                continue;
            }
            if (!self::tableHasColumn($db, $driver, $fullTable, $spec['column'])) {
                $colDef = $driver === 'sqlite' ? $spec['sqlite'] : $spec['mysql'];
                $quotedTable = $db->table($spec['table']);
                $quotedCol = '`' . Database::validateIdentifier($spec['column'], false) . '`';
                $pdo->exec("ALTER TABLE {$quotedTable} ADD COLUMN {$quotedCol} {$colDef}");
                $columnsAdded[] = $fullTable . '.' . $spec['column'];
            }
        }

        // Fehlende Standard-Konfigurationskeys idempotent ergänzen
        if (isset($existing[$prefix . 'config'])) {
            $cfg = new Config();
            foreach (self::defaultConfig() as $key => [$value, $group]) {
                $hasKey = $db->fetchValue(
                    'SELECT 1 FROM ' . $db->table('config') . ' WHERE config_key = ? LIMIT 1',
                    [$key]
                );
                if ($hasKey === null) {
                    $cfg->save($db, $key, $value, $group);
                }
            }
        }

        // Einmalige, idempotente Migration alter mnc_links-Zeilen in die vereinte Tabelle mnc_contents (content_type='link')
        $migratedLinks = 0;
        if (isset($existing[$prefix . 'links']) && isset($existing[$prefix . 'contents'])) {
            $migratedLinks = self::migrateLegacyLinksToContents($db);
        }

        return [
            'checked' => count($tables),
            'created' => $created,
            'columns_added' => $columnsAdded,
            'migrated_links' => $migratedLinks,
            'driver' => $driver,
        ];
    }

    /**
     * Überführt verbliebene Zeilen aus der Alttabelle mnc_links verlustfrei nach mnc_contents (content_type='link')
     * und passt zugehörige Bewertungen, Kommentare und Defekt-Meldungen (scope='link') auf die neue Inhalts-ID an.
     */
    public static function migrateLegacyLinksToContents(Database $db): int
    {
        $lTbl = $db->table('links');
        $cTbl = $db->table('contents');
        $rows = $db->fetchAll("SELECT * FROM {$lTbl} ORDER BY id ASC");
        if ($rows === []) {
            return 0;
        }

        $migrated = 0;
        $idMap = [];
        foreach ($rows as $row) {
            $oldId = (int)($row['id'] ?? 0);
            $title = trim((string)($row['title'] ?? ''));
            if ($title === '') {
                $title = 'Verweis #' . $oldId;
            }
            $baseSlug = \MyNextCMS\Models\Content::slugify($title) ?: ('link-' . $oldId);
            $slug = $baseSlug;
            $idx = 2;
            while ($db->fetchValue("SELECT id FROM {$cTbl} WHERE content_type = 'link' AND slug = ? LIMIT 1", [$slug]) !== null) {
                $slug = mb_substr($baseSlug, 0, 120) . '-' . $idx++;
            }

            $createdAt = max(1, (int)($row['created_at'] ?? time()));
            $updatedAt = max($createdAt, (int)($row['updated_at'] ?? $createdAt));
            $rawStatus = (string)($row['status'] ?? 'published');
            $status = in_array($rawStatus, \MyNextCMS\Models\Content::STATUSES, true) ? $rawStatus : 'published';

            $newId = $db->insert('contents', [
                'category_id' => max(0, (int)($row['category_id'] ?? 0)),
                'theme_id' => 0,
                'content_type' => 'link',
                'slug' => $slug,
                'title' => mb_substr($title, 0, 255),
                'teaser' => '',
                'body' => (string)($row['description'] ?? ''),
                'teaser_image' => (string)($row['preview_image'] ?? ''),
                'download_file' => '',
                'download_size' => 0,
                'external_url' => mb_substr((string)($row['url'] ?? ''), 0, 500),
                'source_name' => '',
                'source_url' => '',
                'source_text' => '',
                'author_id' => max(0, (int)($row['author_id'] ?? 0)),
                'author_name' => mb_substr((string)($row['author_name'] ?? ''), 0, 64),
                'min_role' => (string)($row['min_role'] ?? 'guest'),
                'status' => $status,
                'allow_comments' => 1,
                'allow_rating' => 1,
                'allow_print' => 1,
                'attachment_display_mode' => 'gallery',
                'require_dl_terms' => 0,
                'is_pinned' => 0,
                'is_broken' => !empty($row['is_broken']) ? 1 : 0,
                'views_count' => max(0, (int)($row['clicks_count'] ?? 0)),
                'downloads_count' => 0,
                'published_at' => $createdAt,
                'expires_at' => 0,
                'updated_at' => $updatedAt,
                'created_at' => $createdAt,
            ]);
            if ($oldId > 0) {
                $idMap[$oldId] = $newId;
            }
            $migrated++;
        }

        // Zugehörige Kommentare, Bewertungen und Defekt-Meldungen (scope='link') kollisionsfrei auf neue IDs umhängen
        $offset = 100000000;
        foreach (['comments', 'content_ratings', 'broken_reports'] as $relTbl) {
            try {
                $fullRel = $db->table($relTbl);
                foreach ($idMap as $oldId => $newId) {
                    $db->execute("UPDATE {$fullRel} SET target_id = ? WHERE scope = 'link' AND target_id = ?", [$offset + $newId, $oldId]);
                }
                foreach ($idMap as $newId) {
                    $db->execute("UPDATE {$fullRel} SET target_id = ? WHERE scope = 'link' AND target_id = ?", [$newId, $offset + $newId]);
                }
            } catch (\Throwable) {
            }
        }

        $db->execute("DELETE FROM {$lTbl}");
        return $migrated;
    }

    /**
     * Liste nachgerüsteter Spalten für Live-Upgrades bestehender Installationen.
     *
     * @return list<array{table: string, column: string, mysql: string, sqlite: string}>
     */
    private static function columnUpgrades(): array
    {
        return [
            [
                'table' => 'users',
                'column' => 'profile_gb_enabled',
                'mysql' => 'TINYINT(1) UNSIGNED NOT NULL DEFAULT 1',
                'sqlite' => 'INTEGER NOT NULL DEFAULT 1',
            ],
            [
                'table' => 'forum_topics',
                'column' => 'is_solved',
                'mysql' => 'TINYINT(1) UNSIGNED NOT NULL DEFAULT 0',
                'sqlite' => 'INTEGER NOT NULL DEFAULT 0',
            ],
            [
                'table' => 'banners',
                'column' => 'image_url',
                'mysql' => "VARCHAR(255) NOT NULL DEFAULT ''",
                'sqlite' => "TEXT NOT NULL DEFAULT ''",
            ],
            [
                'table' => 'banners',
                'column' => 'target_url',
                'mysql' => "VARCHAR(500) NOT NULL DEFAULT ''",
                'sqlite' => "TEXT NOT NULL DEFAULT ''",
            ],
            [
                'table' => 'banners',
                'column' => 'clicks_count',
                'mysql' => 'INT UNSIGNED NOT NULL DEFAULT 0',
                'sqlite' => 'INTEGER NOT NULL DEFAULT 0',
            ],
            [
                'table' => 'banners',
                'column' => 'starts_at',
                'mysql' => 'INT UNSIGNED NOT NULL DEFAULT 0',
                'sqlite' => 'INTEGER NOT NULL DEFAULT 0',
            ],
            [
                'table' => 'banners',
                'column' => 'ends_at',
                'mysql' => 'INT UNSIGNED NOT NULL DEFAULT 0',
                'sqlite' => 'INTEGER NOT NULL DEFAULT 0',
            ],
            [
                'table' => 'users',
                'column' => 'timezone',
                'mysql' => "VARCHAR(64) NOT NULL DEFAULT 'Europe/Berlin'",
                'sqlite' => "TEXT NOT NULL DEFAULT 'Europe/Berlin'",
            ],
            [
                'table' => 'users',
                'column' => 'email_visible',
                'mysql' => 'TINYINT(1) UNSIGNED NOT NULL DEFAULT 0',
                'sqlite' => 'INTEGER NOT NULL DEFAULT 0',
            ],
            [
                'table' => 'forum_notices',
                'column' => 'target_url',
                'mysql' => "VARCHAR(255) NOT NULL DEFAULT ''",
                'sqlite' => "TEXT NOT NULL DEFAULT ''",
            ],
            [
                'table' => 'forum_notices',
                'column' => 'show_on_index',
                'mysql' => 'TINYINT(1) UNSIGNED NOT NULL DEFAULT 1',
                'sqlite' => 'INTEGER NOT NULL DEFAULT 1',
            ],
            [
                'table' => 'users',
                'column' => 'pm_allow',
                'mysql' => "VARCHAR(16) NOT NULL DEFAULT 'all'",
                'sqlite' => "TEXT NOT NULL DEFAULT 'all'",
            ],
            [
                'table' => 'users',
                'column' => 'pm_notify_email',
                'mysql' => 'TINYINT(1) UNSIGNED NOT NULL DEFAULT 0',
                'sqlite' => 'INTEGER NOT NULL DEFAULT 0',
            ],
            [
                'table' => 'users',
                'column' => 'forum_notify_email',
                'mysql' => 'TINYINT(1) UNSIGNED NOT NULL DEFAULT 0',
                'sqlite' => 'INTEGER NOT NULL DEFAULT 0',
            ],
            [
                'table' => 'users',
                'column' => 'show_signatures',
                'mysql' => 'TINYINT(1) UNSIGNED NOT NULL DEFAULT 1',
                'sqlite' => 'INTEGER NOT NULL DEFAULT 1',
            ],
            [
                'table' => 'users',
                'column' => 'show_avatars',
                'mysql' => 'TINYINT(1) UNSIGNED NOT NULL DEFAULT 1',
                'sqlite' => 'INTEGER NOT NULL DEFAULT 1',
            ],
            [
                'table' => 'users',
                'column' => 'posts_per_page_pref',
                'mysql' => 'SMALLINT UNSIGNED NOT NULL DEFAULT 0',
                'sqlite' => 'INTEGER NOT NULL DEFAULT 0',
            ],
            [
                'table' => 'contents',
                'column' => 'source_name',
                'mysql' => "VARCHAR(160) NOT NULL DEFAULT ''",
                'sqlite' => "TEXT NOT NULL DEFAULT ''",
            ],
            [
                'table' => 'contents',
                'column' => 'source_url',
                'mysql' => "VARCHAR(500) NOT NULL DEFAULT ''",
                'sqlite' => "TEXT NOT NULL DEFAULT ''",
            ],
            [
                'table' => 'users',
                'column' => 'nickname',
                'mysql' => "VARCHAR(64) NOT NULL DEFAULT ''",
                'sqlite' => "TEXT NOT NULL DEFAULT ''",
            ],
            [
                'table' => 'users',
                'column' => 'sig_image_path',
                'mysql' => "VARCHAR(255) NOT NULL DEFAULT ''",
                'sqlite' => "TEXT NOT NULL DEFAULT ''",
            ],
            [
                'table' => 'users',
                'column' => 'quote',
                'mysql' => "VARCHAR(255) NOT NULL DEFAULT ''",
                'sqlite' => "TEXT NOT NULL DEFAULT ''",
            ],
            [
                'table' => 'users',
                'column' => 'hobbies',
                'mysql' => 'TEXT NULL',
                'sqlite' => 'TEXT NULL',
            ],
            [
                'table' => 'users',
                'column' => 'region',
                'mysql' => "VARCHAR(64) NOT NULL DEFAULT ''",
                'sqlite' => "TEXT NOT NULL DEFAULT ''",
            ],
            [
                'table' => 'users',
                'column' => 'city',
                'mysql' => "VARCHAR(80) NOT NULL DEFAULT ''",
                'sqlite' => "TEXT NOT NULL DEFAULT ''",
            ],
            [
                'table' => 'users',
                'column' => 'postal_code',
                'mysql' => "VARCHAR(16) NOT NULL DEFAULT ''",
                'sqlite' => "TEXT NOT NULL DEFAULT ''",
            ],
            [
                'table' => 'users',
                'column' => 'phone',
                'mysql' => "VARCHAR(32) NOT NULL DEFAULT ''",
                'sqlite' => "TEXT NOT NULL DEFAULT ''",
            ],
            [
                'table' => 'users',
                'column' => 'steam_id',
                'mysql' => "VARCHAR(80) NOT NULL DEFAULT ''",
                'sqlite' => "TEXT NOT NULL DEFAULT ''",
            ],
            [
                'table' => 'users',
                'column' => 'battlenet_id',
                'mysql' => "VARCHAR(80) NOT NULL DEFAULT ''",
                'sqlite' => "TEXT NOT NULL DEFAULT ''",
            ],
            [
                'table' => 'users',
                'column' => 'xbox_id',
                'mysql' => "VARCHAR(80) NOT NULL DEFAULT ''",
                'sqlite' => "TEXT NOT NULL DEFAULT ''",
            ],
            [
                'table' => 'users',
                'column' => 'psn_id',
                'mysql' => "VARCHAR(80) NOT NULL DEFAULT ''",
                'sqlite' => "TEXT NOT NULL DEFAULT ''",
            ],
            [
                'table' => 'users',
                'column' => 'ea_id',
                'mysql' => "VARCHAR(80) NOT NULL DEFAULT ''",
                'sqlite' => "TEXT NOT NULL DEFAULT ''",
            ],
            [
                'table' => 'users',
                'column' => 'ghost_locked',
                'mysql' => 'TINYINT(1) UNSIGNED NOT NULL DEFAULT 0',
                'sqlite' => 'INTEGER NOT NULL DEFAULT 0',
            ],
            [
                'table' => 'users',
                'column' => 'pm_locked',
                'mysql' => 'TINYINT(1) UNSIGNED NOT NULL DEFAULT 0',
                'sqlite' => 'INTEGER NOT NULL DEFAULT 0',
            ],
            [
                'table' => 'users',
                'column' => 'profile_edit_locked',
                'mysql' => 'TINYINT(1) UNSIGNED NOT NULL DEFAULT 0',
                'sqlite' => 'INTEGER NOT NULL DEFAULT 0',
            ],
            [
                'table' => 'users',
                'column' => 'forum_posts_offset',
                'mysql' => 'INT NOT NULL DEFAULT 0',
                'sqlite' => 'INTEGER NOT NULL DEFAULT 0',
            ],
            [
                'table' => 'contents',
                'column' => 'theme_id',
                'mysql' => 'INT UNSIGNED NOT NULL DEFAULT 0',
                'sqlite' => 'INTEGER NOT NULL DEFAULT 0',
            ],
            [
                'table' => 'faqs',
                'column' => 'subtitle',
                'mysql' => "VARCHAR(255) NOT NULL DEFAULT ''",
                'sqlite' => "TEXT NOT NULL DEFAULT ''",
            ],
            [
                'table' => 'contents',
                'column' => 'expires_at',
                'mysql' => 'INT UNSIGNED NOT NULL DEFAULT 0',
                'sqlite' => 'INTEGER NOT NULL DEFAULT 0',
            ],
            [
                'table' => 'contents',
                'column' => 'allow_rating',
                'mysql' => 'TINYINT(1) UNSIGNED NOT NULL DEFAULT 1',
                'sqlite' => 'INTEGER NOT NULL DEFAULT 1',
            ],
            [
                'table' => 'contents',
                'column' => 'allow_print',
                'mysql' => 'TINYINT(1) UNSIGNED NOT NULL DEFAULT 1',
                'sqlite' => 'INTEGER NOT NULL DEFAULT 1',
            ],
            [
                'table' => 'contents',
                'column' => 'attachment_display_mode',
                'mysql' => "VARCHAR(24) NOT NULL DEFAULT 'gallery'",
                'sqlite' => "TEXT NOT NULL DEFAULT 'gallery'",
            ],
            [
                'table' => 'polls',
                'column' => 'description',
                'mysql' => 'TEXT NULL',
                'sqlite' => 'TEXT NULL',
            ],
            [
                'table' => 'polls',
                'column' => 'starts_at',
                'mysql' => 'INT UNSIGNED NOT NULL DEFAULT 0',
                'sqlite' => 'INTEGER NOT NULL DEFAULT 0',
            ],
            [
                'table' => 'polls',
                'column' => 'max_votes',
                'mysql' => 'INT UNSIGNED NOT NULL DEFAULT 0',
                'sqlite' => 'INTEGER NOT NULL DEFAULT 0',
            ],
            [
                'table' => 'polls',
                'column' => 'hide_results',
                'mysql' => 'TINYINT(1) UNSIGNED NOT NULL DEFAULT 0',
                'sqlite' => 'INTEGER NOT NULL DEFAULT 0',
            ],
            [
                'table' => 'contents',
                'column' => 'source_text',
                'mysql' => 'TEXT NULL',
                'sqlite' => 'TEXT NULL',
            ],
            [
                'table' => 'contents',
                'column' => 'is_broken',
                'mysql' => 'TINYINT(1) UNSIGNED NOT NULL DEFAULT 0',
                'sqlite' => 'INTEGER NOT NULL DEFAULT 0',
            ],
            [
                'table' => 'forum_boards',
                'column' => 'teaser_image',
                'mysql' => "VARCHAR(255) NOT NULL DEFAULT ''",
                'sqlite' => "TEXT NOT NULL DEFAULT ''",
            ],
            [
                'table' => 'forum_boards',
                'column' => 'settings_json',
                'mysql' => 'TEXT NULL',
                'sqlite' => 'TEXT NULL',
            ],
            [
                'table' => 'forum_ranks',
                'column' => 'image_path',
                'mysql' => "VARCHAR(255) NOT NULL DEFAULT ''",
                'sqlite' => "TEXT NOT NULL DEFAULT ''",
            ],
            [
                'table' => 'forum_polls',
                'column' => 'hide_results',
                'mysql' => 'TINYINT(1) UNSIGNED NOT NULL DEFAULT 0',
                'sqlite' => 'INTEGER NOT NULL DEFAULT 0',
            ],
            [
                'table' => 'forum_polls',
                'column' => 'min_role',
                'mysql' => "VARCHAR(32) NOT NULL DEFAULT 'user'",
                'sqlite' => "TEXT NOT NULL DEFAULT 'user'",
            ],
            [
                'table' => 'forum_polls',
                'column' => 'show_results_nonvoters',
                'mysql' => 'TINYINT(1) UNSIGNED NOT NULL DEFAULT 0',
                'sqlite' => 'INTEGER NOT NULL DEFAULT 0',
            ],
            [
                'table' => 'forum_topics',
                'column' => 'icon',
                'mysql' => "VARCHAR(32) NOT NULL DEFAULT ''",
                'sqlite' => "TEXT NOT NULL DEFAULT ''",
            ],
            [
                'table' => 'forum_posts',
                'column' => 'icon',
                'mysql' => "VARCHAR(32) NOT NULL DEFAULT ''",
                'sqlite' => "TEXT NOT NULL DEFAULT ''",
            ],
            [
                'table' => 'forum_posts',
                'column' => 'edit_reason',
                'mysql' => "VARCHAR(255) NOT NULL DEFAULT ''",
                'sqlite' => "TEXT NOT NULL DEFAULT ''",
            ],
            [
                'table' => 'forum_posts',
                'column' => 'edit_count',
                'mysql' => 'INT UNSIGNED NOT NULL DEFAULT 0',
                'sqlite' => 'INTEGER NOT NULL DEFAULT 0',
            ],
            [
                'table' => 'polls',
                'column' => 'allow_comments',
                'mysql' => 'TINYINT(1) UNSIGNED NOT NULL DEFAULT 1',
                'sqlite' => 'INTEGER NOT NULL DEFAULT 1',
            ],
            [
                'table' => 'faq_categories',
                'column' => 'plugin_slug',
                'mysql' => "VARCHAR(64) NOT NULL DEFAULT ''",
                'sqlite' => "TEXT NOT NULL DEFAULT ''",
            ],
            [
                'table' => 'faqs',
                'column' => 'plugin_slug',
                'mysql' => "VARCHAR(64) NOT NULL DEFAULT ''",
                'sqlite' => "TEXT NOT NULL DEFAULT ''",
            ],
        ];
    }

    private static function tableHasColumn(Database $db, string $driver, string $fullTable, string $column): bool
    {
        $pdo = $db->pdo();
        if ($driver === 'sqlite') {
            $stmt = $pdo->query('PRAGMA table_info(`' . str_replace('`', '', $fullTable) . '`)');
            if ($stmt === false) {
                return false;
            }
            foreach ($stmt->fetchAll(\PDO::FETCH_ASSOC) as $col) {
                if (strtolower((string)($col['name'] ?? '')) === strtolower($column)) {
                    return true;
                }
            }
            return false;
        }

        $stmt = $pdo->query('SHOW COLUMNS FROM `' . str_replace('`', '', $fullTable) . '`');
        if ($stmt === false) {
            return false;
        }
        foreach ($stmt->fetchAll(\PDO::FETCH_ASSOC) as $col) {
            if (strtolower((string)($col['Field'] ?? '')) === strtolower($column)) {
                return true;
            }
        }
        return false;
    }

    /**
     * Wandelt MySQL-CREATE-TABLE-DDL aus tables() sauber in SQLite-DDL um (für Tests & SQLite-Vorschau).
     */
    private static function convertMysqlDdlToSqlite(string $mysqlSql): string
    {
        $sql = preg_replace('/\)\s*ENGINE=InnoDB[^;]*;/i', ');', $mysqlSql) ?? $mysqlSql;
        $lines = preg_split('/\R/', $sql) ?: [];
        $hasAutoInc = (bool)preg_match('/AUTO_INCREMENT/i', $sql);
        $out = [];

        foreach ($lines as $line) {
            $trim = trim($line);
            if ($trim === '') {
                continue;
            }
            if (preg_match('/^KEY\s+`/i', $trim)) {
                continue;
            }
            if ($hasAutoInc && preg_match('/^PRIMARY\s+KEY\s*\(`id`\)/i', $trim)) {
                continue;
            }
            if (preg_match('/^UNIQUE\s+KEY\s+`[^`]+`\s*(\([^)]+\))/i', $trim, $m)) {
                $out[] = '    UNIQUE ' . $m[1] . ',';
                continue;
            }

            $clean = $line;
            $clean = preg_replace('/\s+COMMENT\s+\'[^\']*\'/i', '', $clean) ?? $clean;
            $clean = preg_replace('/\b(?:BIGINT|INT|SMALLINT|TINYINT)(?:\(\d+\))?\s+UNSIGNED\s+NOT\s+NULL\s+AUTO_INCREMENT\b/i', 'INTEGER PRIMARY KEY AUTOINCREMENT', $clean) ?? $clean;
            $clean = preg_replace('/\b(?:BIGINT|INT|SMALLINT|TINYINT)(?:\(\d+\))?(?:\s+UNSIGNED)?\b/i', 'INTEGER', $clean) ?? $clean;
            $clean = preg_replace('/\b(?:VARCHAR\(\d+\)|MEDIUMTEXT|LONGTEXT|DATE)\b/i', 'TEXT', $clean) ?? $clean;
            $out[] = $clean;
        }

        // Überhängendes Komma vor schließender Klammer entfernen
        $joined = implode("\n", $out);
        $joined = preg_replace('/,(\s*\)\s*;)/', '$1', $joined) ?? $joined;
        return $joined;
    }
}
