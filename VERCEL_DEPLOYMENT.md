# Vercel Deployment

This Laravel landing page is configured for Vercel using the `vercel-php` community runtime.

## Required Vercel Environment Variables

Add these in Vercel Project Settings -> Environment Variables for Production and Preview:

```env
APP_NAME=NikoStop
APP_ENV=production
APP_KEY=base64:your-laravel-app-key
APP_DEBUG=false
APP_URL=https://your-vercel-domain.vercel.app

LOG_CHANNEL=stderr
LOG_LEVEL=warning

SESSION_DRIVER=cookie
SESSION_SECURE_COOKIE=true
CACHE_STORE=array
QUEUE_CONNECTION=sync
DB_CONNECTION=sqlite

SUPABASE_URL=https://drbpysumezfjbudxzxzj.supabase.co
SUPABASE_ANON_KEY=your-supabase-anon-key
SUPABASE_ORDERS_TABLE=orders
SUPABASE_VERIFY_SSL=true
```

Use the existing local `.env` value for `APP_KEY`, or generate one with:

```bash
php artisan key:generate --show
```

## Deploy Commands

First-time setup:

```bash
npx vercel@latest login
npx vercel@latest link
```

Preview deploy:

```bash
npx vercel@latest
```

Production deploy:

```bash
npx vercel@latest --prod
```

## Important Notes

- Do not commit `.env`; it is ignored.
- Vercel has a read-only deployment filesystem. The app uses `/tmp` storage at runtime through `api/index.php`.
- Orders are only considered successful after Supabase accepts the insert.
- Local JSONL backup is best-effort only and is not persistent on Vercel.
