<?php

return [

    // ----- User Model -----
    'user_model' => \App\Models\User::class,

    // ----- User Display Attributes -----
    'user_name_attribute' => 'name',
    'user_avatar_attribute' => 'profile_picture_url',

    // ----- User List Scope -----
    // Optional callback to filter the "new chat" user picker, e.g. fn ($q) => $q->where('active', true)
    'user_list_scope' => null,
    'user_order_by' => 'created_at',
    'user_order_direction' => 'desc',

    // ----- Features -----
    // Toggle individual features on/off
    'features' => [
        'bubbles' => true,
        'slideover' => true,
        'reactions' => true,
        'replies' => true,
        'editing' => true,
        'deleting' => true,
        'attachments' => true,
        'emoji_picker' => true,
        'markdown' => true,
        'typing_indicators' => true,
        'read_receipts' => true,
        'search' => true,
        'messages_page' => true,
    ],

    // ----- Database -----
    // Prefix for tables: {prefix}conversations, {prefix}participants, {prefix}messages, {prefix}reactions
    'table_prefix' => 'fcb_',

    // ----- Bubbles -----
    'bubble_size' => 48,
    'max_bubbles_free' => 5,
    'max_bubbles_dock' => 5,

    // ----- Messages -----
    'messages_per_page' => 50,
    'max_message_length' => 5000,

    // ----- Link Previews -----
    'link_previews' => [
        'enabled' => true,
        'max_per_message' => 3,
        'cache_days' => 7,
        'timeout' => 2,
        'blocked_domains' => [],
    ],

    // ----- Attachments -----
    'attachments' => [
        'disk' => 'public',
        'max_size' => 50 * 1024 * 1024,
        'max_per_message' => 20,
        'allowed_mimes' => [
            'image/jpeg', 'image/png', 'image/gif', 'image/webp', 'image/svg+xml', 'image/vnd.adobe.photoshop',
            'application/pdf',
            'text/plain', 'text/csv',
            'application/msword', 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
            'application/vnd.ms-excel', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'video/mp4', 'video/quicktime', 'video/webm',
            'application/zip', 'application/x-7z-compressed', 'application/x-rar-compressed',
        ],
    ],

    // ----- Presence -----
    'presence' => [
        'enabled' => true,
        'idle_after' => 300,
    ],

    // ----- Notification Sound -----
    'notification_sound' => '/vendor/filament-chat-bubbles/chat-pop.mp3',

    // ----- Notifications -----
    // Supported channels: 'broadcast', 'database', 'mail'
    'notifications' => [
        'channels' => ['broadcast'],
    ],

];
