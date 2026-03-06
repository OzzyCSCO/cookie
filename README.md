# Cookie Tracker

A Laravel-based first-party cookie tracking system for capturing campaign data, UTM parameters, ad platform click IDs, and form submissions at the web level.

## Overview

Cookie Tracker provides:

- **Visitor identification** — assigns a persistent first-party cookie to each visitor
- **UTM tracking** — records UTM parameters on every page load, preserving the full history
- **Ad click IDs** — dedicated `gclid` column plus a flexible `custom_params` JSON field for any other parameters
- **Form submission tracking** — captures email addresses and associates them with the visitor's cookie
- **API key security** — optional `X-Api-Key` header authentication on all tracking endpoints
- **CORS restrictions** — configurable allowed origins for cross-domain script embedding

## Requirements

- PHP 8.2+
- Composer
- A database supported by Laravel (SQLite, MySQL, PostgreSQL, etc.)
- Node.js & npm (for building the JavaScript tracking snippet)

## Installation

```bash
# Clone the repository
git clone https://github.com/OzzyCSCO/cookie.git
cd cookie

# Install PHP dependencies
composer install

# Copy environment file and generate app key
cp .env.example .env
php artisan key:generate

# Run migrations
php artisan migrate

# Install JS dependencies and build
npm install
npm run build
```

## Environment Variables

Add these to your `.env` file:

| Variable | Default | Description |
|---|---|---|
| `TRACKING_COOKIE_NAME` | `_ck_id` | Name of the first-party cookie |
| `TRACKING_COOKIE_MAX_DAYS` | `365` | Cookie lifetime in days |
| `TRACKING_ALLOWED_DOMAINS` | *(empty)* | Comma-separated list of allowed CORS origins (e.g. `https://example.com,https://other.com`). Leave empty to allow all. |
| `TRACKING_API_KEY` | *(empty)* | API key required in the `X-Api-Key` header. Leave empty to disable authentication. |

## API Endpoints

All endpoints are prefixed with `/api/track` and protected by the API key middleware when `TRACKING_API_KEY` is set.

### POST /api/track/identify

Called on every page load to identify the visitor and record UTM parameters.

**Request body:**

```json
{
    "cookie_id": "550e8400-e29b-41d4-a716-446655440000",
    "page_url": "https://example.com/landing?utm_source=google",
    "referrer": "https://google.com",
    "utm_source": "google",
    "utm_medium": "cpc",
    "utm_campaign": "spring-sale",
    "utm_term": "running shoes",
    "utm_content": "ad-variant-a",
    "gclid": "EAIaIQobChMI...",
    "custom_params": {
        "fbclid": "abc123",
        "msclkid": "def456"
    }
}
```

**Response:** Cookie payload (see below).

### POST /api/track/form

Called on form submissions to capture email addresses.

**Request body:**

```json
{
    "cookie_id": "550e8400-e29b-41d4-a716-446655440000",
    "email": "user@example.com",
    "form_identifier": "newsletter-signup",
    "page_url": "https://example.com/contact",
    "extra_fields": {
        "first_name": "Jane",
        "company": "Acme"
    }
}
```

**Response:** Cookie payload (see below).

### GET /api/track/visitor

Retrieve the current cookie payload for a visitor.

**Query parameters:** `cookie_id` (required)

**Response:**

```json
{
    "visitor_id": "550e8400-e29b-41d4-a716-446655440000",
    "utm": {
        "utm_source": "google",
        "utm_medium": "cpc",
        "utm_campaign": "spring-sale",
        "utm_term": "running shoes",
        "utm_content": "ad-variant-a"
    },
    "gclid": "EAIaIQobChMI...",
    "custom_params": {
        "fbclid": "abc123"
    },
    "emails": ["user@example.com"]
}
```

## Embedding the Tracking Snippet

Include the compiled JavaScript on any page you want to track. The snippet is served via Vite and configured through `data-` attributes on the script tag:

```html
<script
    src="https://your-tracker-domain.com/build/assets/cookie-tracker-XXXXX.js"
    data-endpoint="https://your-tracker-domain.com"
    data-api-key="your-api-key-here"
    data-domain=".example.com"
    data-cookie-name="_ck_id"
    data-max-days="365"
></script>
```

| Attribute | Required | Description |
|---|---|---|
| `data-endpoint` | Yes | Base URL of this Laravel app |
| `data-api-key` | No | API key (must match `TRACKING_API_KEY`) |
| `data-domain` | No | Cookie domain (use leading dot for subdomains, e.g. `.example.com`) |
| `data-cookie-name` | No | Override the cookie name (default: `_ck_id`) |
| `data-max-days` | No | Override the cookie lifetime in days (default: `365`) |

The snippet automatically:

1. Generates a UUID and sets the first-party cookie if one doesn't exist
2. Parses UTM parameters and `gclid` from the URL; all other query parameters go into `custom_params`
3. Sends an identify request on page load
4. Listens for form submissions and captures email addresses

## Database Schema

Three tables are created by migrations:

- **tracked_visitors** — one row per unique cookie ID; stores first page URL, referrer, hashed IP, and user agent
- **tracked_utm_params** — one row per UTM observation; tracks the full UTM set, `gclid`, `custom_params`, landing page, referrer, and whether it was the visitor's first (original) set
- **tracked_form_submissions** — one row per form submit; stores email, form identifier, page URL, a snapshot of the current UTMs, and any extra fields

## Running Tests

```bash
php artisan test
```

The test suite uses an in-memory SQLite database and covers the service layer, controller endpoints, model relationships, and API key middleware (51 tests, 118 assertions).

## Project Structure

```
app/
├── Http/
│   ├── Controllers/
│   │   └── TrackingController.php    # API endpoints
│   └── Middleware/
│       └── VerifyTrackingApiKey.php   # X-Api-Key authentication
├── Models/
│   ├── TrackedVisitor.php
│   ├── TrackedFormSubmission.php
│   └── TrackedUtmParam.php
└── Services/
    └── CookieTrackingService.php      # Core business logic

config/
├── tracking.php                       # Cookie & API key settings
└── cors.php                           # CORS configuration

resources/js/
└── cookie-tracker.js                  # Client-side tracking snippet

routes/
├── api.php                            # Tracking API routes
└── web.php                            # Script-serving route
```
