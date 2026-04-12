<h1 align="center">Filament Chat Bubbles</h1>

<p align="center">
Chat Heads for Filament panels with real-time messaging, file sharing, and presence tracking.
</p>

<p align="center">
  <a href="https://packagist.org/packages/aaix/filament-chat-bubbles"><img src="https://img.shields.io/packagist/v/aaix/filament-chat-bubbles.svg?style=flat-square" alt="Latest Version on Packagist"></a>
  <a href="https://packagist.org/packages/aaix/filament-chat-bubbles"><img src="https://img.shields.io/packagist/dt/aaix/filament-chat-bubbles.svg?style=flat-square" alt="Total Downloads"></a>
  <a href="https://github.com/aaix/filament-chat-bubbles/blob/main/LICENSE"><img src="https://img.shields.io/packagist/l/aaix/filament-chat-bubbles.svg?style=flat-square" alt="License"></a>
</p>

---

**Filament Chat Bubbles** brings a complete real-time messaging experience to your Filament panel. Floating chat heads, a slide-over modal, and a dedicated full-page view — all powered by Laravel Echo with zero npm dependencies in the host project.

## Screenshots

<p align="center">
  <img src="docs/screenshots/messages.jpg" alt="Messages Page" width="800">
  <br><em>Full-page messages view with sidebar, search, and cross-pattern background</em>
</p>

<p align="center">
  <img src="docs/screenshots/bubbles.jpg" alt="Floating Chat Bubbles" width="48%">
  <img src="docs/screenshots/slideover.jpg" alt="Slide-Over Chat" width="48%">
  <br><em>Floating chat bubbles &nbsp;·&nbsp; Slide-over modal</em>
</p>

## Key Features

- **💬 Floating Bubbles:** Draggable, dockable chat heads with edge snapping and drag-drop sorting.
- **📱 Slide-Over Modal:** Conversation list, chat detail, group management, and settings in one panel.
- **🖥️ Full-Page Messages:** Dedicated Filament page with sidebar, search panel, and cross-pattern background.
- **⚡ Real-Time:** Typing indicators, presence channels, and instant message delivery via Echo/Reverb.
- **📎 File Attachments:** Images, documents, and videos with AVIF thumbnails, grid layout, and lightbox gallery.
- **🔗 Link Previews:** Automatic OG meta fetching with inline preview cards.
- **😀 Emoji Picker:** Full categorized picker loaded via CDN. Large emoji rendering for emoji-only messages.
- **🟢 Online Status:** Presence dots, idle detection, heartbeat, and "last seen" timestamps.
- **🔍 Search:** Conversation-scoped and global message search with highlighted results.
- **✏️ Rich Messaging:** Reply-to, edit, delete, emoji reactions, inline markdown, and code blocks.
- **👥 Groups:** Create, rename, and manage group conversations with member count and online indicators.
- **⌨️ Keyboard Shortcuts:** `Ctrl+E` code, `Ctrl+B` bold, `Ctrl+I` italic, `Arrow-Up` edit last, `Escape` cancel.

## Requirements

- PHP 8.2+
- Laravel 12+
- Filament 5+
- Laravel Echo + Reverb (or Pusher/Ably)
- Intervention Image 3+

## Installation

You can install the package via Composer:

```bash
composer require aaix/filament-chat-bubbles
```

Run migrations and publish assets:

```bash
php artisan migrate
php artisan filament:assets
```

Add the package views to your panel's theme CSS so Tailwind picks up all utility classes:

```css
/* resources/css/filament/admin/theme.css */
@source '../../../../vendor/aaix/filament-chat-bubbles/resources/views/**/*';
```

Then rebuild your theme:

```bash
npm run build
```

Optionally publish the configuration:

```bash
php artisan vendor:publish --tag=filament-chat-bubbles-config
```

Optionally publish the notification sound:

```bash
php artisan vendor:publish --tag=filament-chat-bubbles-assets
```

## Quick Setup

1. **Register the plugin** in your Filament panel provider:

   ```php
   use Aaix\FilamentChatBubbles\ChatBubblesPlugin;

   public function panel(Panel $panel): Panel
   {
       return $panel
           ->plugins([
               ChatBubblesPlugin::make(),
           ]);
   }
   ```

2. **Ensure broadcasting is configured:**

   ```bash
   php artisan install:broadcasting
   ```

3. **Create the storage symlink** (for file attachments):

   ```bash
   php artisan storage:link
   ```

That's it. Chat bubbles will appear in the bottom-right corner of your panel, and the slide-over is accessible from the topbar.

## Configuration

The configuration file (`config/filament-chat-bubbles.php`) allows you to customize:

| Option | Default | Description |
|--------|---------|-------------|
| `user_model` | `App\Models\User` | Your User model class |
| `user_name_attribute` | `name` | Attribute used for display name |
| `user_avatar_attribute` | `profile_picture_url` | Attribute used for avatar URL |
| `table_prefix` | `fcb_` | Database table prefix |
| `bubble_size` | `48` | Bubble diameter in pixels |
| `max_message_length` | `5000` | Maximum message body length |
| `attachments.disk` | `public` | Storage disk for file uploads |
| `attachments.max_size` | `50 MB` | Maximum upload file size |
| `attachments.max_per_message` | `20` | Maximum attachments per message |
| `link_previews.enabled` | `true` | Enable link preview fetching |
| `presence.enabled` | `true` | Enable online/idle tracking |
| `presence.idle_after` | `300` | Seconds before user is marked idle |

## Testing

```bash
composer install
php artisan test --filter=ChatBubbles
```

## Contributing

Contributions are welcome! Please open an issue or submit a pull request.

## License

The MIT License (MIT). Please see [License File](LICENSE) for more information.
