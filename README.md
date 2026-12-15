# LEAP CPD Hub — Headless WordPress

The WordPress (content) side of the **LEAP CPD Training Hub**. The frontend
lives in a separate repo: [femisowems/leap-cpd-hub](https://github.com/femisowems/leap-cpd-hub)
(Next.js + TypeScript, deployed on Vercel at https://leap-cpd-hub.vercel.app).

This repo contains only the parts authored for this project — the must-use
plugin that registers the Course content type, and setup documentation.
WordPress core, third-party plugins, `wp-config.php`, uploads, and the
database are **not** committed; they are installed/imported per the steps below.

## Architecture

```
┌─────────────────────────────┐        WPGraphQL (HTTPS POST /graphql)
│  Marketing / editors        │        ┌──────────────────────────────┐
│  wp-admin → Courses         │───────▶│  Next.js frontend            │
│  (edit title, hours, dates) │        │  femisowems/leap-cpd-hub     │
└─────────────────────────────┘        │  Vercel: leap-cpd-hub        │
            │                          │  .vercel.app                 │
            ▼                          └──────────────────────────────┘
┌─────────────────────────────┐                     ▲
│  Headless WordPress         │                     │ server-side fetch,
│  Course CPT + ACF fields    │─────────────────────┘ 60s revalidation
│  WPGraphQL endpoint         │   NEXT_PUBLIC_WPGRAPHQL_ENDPOINT
└─────────────────────────────┘
```

- WordPress is the **content backend only**. Visitors never see a WordPress
  theme; they see the Next.js frontend.
- The frontend fetches courses server-side with 60-second revalidation, so
  a wp-admin edit appears on the site within about a minute.
- If WordPress is unreachable (or the endpoint variable is unset), the
  frontend silently falls back to bundled demo course data, so the site
  never breaks because the CMS is down.

## What's in this repo

| Path | Purpose |
| --- | --- |
| `mu-plugins/leap-cpd-headless.php` | Registers the `course` post type and the ACF `courseFields` group in code, exposed via WPGraphQL. Install at `wp-content/mu-plugins/leap-cpd-headless.php`. |
| `HEADLESS-SETUP.md` | LocalWP import notes for the pre-built local site. |
| `README.md` | This file. |

Registering the post type and fields **in code** (rather than only in the
database) means the schema survives import/export and can be recreated on
any fresh WordPress install.

## Required plugins

Install and activate these in WordPress (Plugins → Add New):

| Plugin | Version used | Why |
| --- | --- | --- |
| [WPGraphQL](https://wordpress.org/plugins/wp-graphql/) | 2.30.0 | GraphQL API at `/graphql` |
| [Advanced Custom Fields](https://wordpress.org/plugins/advanced-custom-fields/) | 6.8.13 | Course fields (hours, format, …) |
| [WPGraphQL for ACF](https://wordpress.org/plugins/wpgraphql-acf/) | 3.3.0 | Exposes ACF fields in GraphQL |
| [Custom Post Type UI](https://wordpress.org/plugins/custom-post-type-ui/) | 1.19.3 | Admin visibility for the Course type (optional; the mu-plugin registers it) |

WordPress 7.2 / PHP 8.x were used locally. In **Settings → Permalinks**,
use **Post name** (`/%postname%/`) — WPGraphQL needs pretty permalinks.
In **GraphQL → Settings**, leave "Only allow logged-in users" **unchecked**
so the frontend can query without authentication.

## Course content model

Post type: `course` (GraphQL: single `course`, plural `courses`).
Standard fields used: `title`, `excerpt`, `slug`.

ACF field group **Course Fields** (`courseFields` in GraphQL):

| Field | GraphQL name | Type | Notes |
| --- | --- | --- | --- |
| Hours | `hours` | number (0.5 steps) | Total CPD hours |
| Professionalism Hours | `professionalismHours` | number (0.5 steps) | LSO professionalism portion |
| Format | `format` | radio | `live` or `on-demand` |
| Date (display text) | `date` | text | e.g. `Demo date — Jan 2027`, `On-demand` |
| Practice Area | `practiceArea` | text | e.g. `Accounting`, `Real Estate` |
| Flagship | `flagship` | true/false | Flagship course sorts first / is featured |

### GraphQL query the frontend runs

```graphql
query Courses {
  courses(first: 50) {
    nodes {
      slug
      title
      excerpt
      courseFields {
        hours
        professionalismHours
        format
        date
        practiceArea
        flagship
      }
    }
  }
}
```

Test it from a terminal (replace the host with yours):

```bash
curl -s http://localhost:10175/graphql \
  -H 'Content-Type: application/json' \
  -d '{"query":"{ courses(first:50){ nodes { title } } }"}'
```

A JSON response listing course titles means WordPress is answering.

## Option A — Local setup with LocalWP (fastest)

A pre-built LocalWP export (WordPress + plugins + mu-plugin + 6 seeded
courses) was used during development. To recreate locally:

1. Install [Local](https://localwp.com/) (LocalWP).
2. Create a **new** site (or import the LocalWP zip if you have it:
   drag it onto the Local window, accept defaults, Start the site).
   Import as a new site — do not reuse an empty headless Node shell site
   with no `wp-config.php`; that causes 502 errors in wp-admin.
3. If starting fresh: install/activate the four plugins above, copy
   `mu-plugins/leap-cpd-headless.php` into `wp-content/mu-plugins/`,
   set permalinks to Post name, then add courses under **Courses → Add New**
   and fill in the Course Fields.
4. Note the site's address. Local's headless routing often serves wp-admin
   at a `localhost:<port>` address (for example `http://localhost:10175`)
   even when the site domain is something like `leap-prep-interview.local`.
   **Use whichever host actually answers the curl test above** — that host
   + `/graphql` is your endpoint.

### Connect the frontend locally

In the frontend repo root (`leap-cpd-hub`), create `.env.local` containing
exactly one line (adjust the port to your Local site):

```
NEXT_PUBLIC_WPGRAPHQL_ENDPOINT=http://localhost:10175/graphql
```

Gotchas that cost real debugging time:

- The file must contain **only** that line — not a shell command, not quotes.
- No trailing literal `\n` at the end of the URL; it becomes part of the
  address and the fetch fails silently into demo data.
- Restart `npm run dev` after changing `.env.local`; env vars load at startup.
- Verify with the curl test before blaming the frontend: because of the
  demo-data fallback, a wrong endpoint looks identical to a working one
  until you edit a course title in wp-admin and watch it change (or not)
  on the homepage.

## Option B — Production hosting + Vercel

For the live site, WordPress must be reachable over the public internet —
Vercel cannot reach a laptop.

1. Host WordPress on a subdomain, e.g. `cms.example.com`, with HTTPS.
2. Install/activate the four plugins, copy the mu-plugin into
   `wp-content/mu-plugins/`, set permalinks to Post name, and create/import
   the courses.
3. Confirm the endpoint answers publicly:
   `curl -s https://cms.example.com/graphql -H 'Content-Type: application/json' -d '{"query":"{ courses(first:50){ nodes { title } } }"}'`
4. In Vercel → project `leap-cpd-hub` → **Settings → Environment Variables**,
   set (Production):
   - `NEXT_PUBLIC_WPGRAPHQL_ENDPOINT=https://cms.example.com/graphql`
   - `SENDGRID_API_KEY=<your SendGrid Mail Send key>` (for the site's
     invite/confirmation emails; never commit this key to Git)
5. Redeploy (Deployments → ⋯ → Redeploy, or push a commit). Environment
   variable changes do not apply to existing deployments.
6. Verify: edit a course title in wp-admin, wait ~60 seconds, refresh
   https://leap-cpd-hub.vercel.app and confirm the change appears, then
   revert the title.

A LocalWP **Live Link** tunnel URL can stand in for hosted WordPress for a
short demo, but it dies when the laptop sleeps or Local stops — at which
point the live site falls back to demo data. Use real hosting for anything
permanent. Unsetting `NEXT_PUBLIC_WPGRAPHQL_ENDPOINT` in Vercel and
redeploying reverts the live site safely to demo data.

## Editing courses (for Marketing)

1. Go to wp-admin → **Courses**.
2. Edit a course: title, excerpt, and the Course Fields (hours,
   professionalism hours, format, date text, practice area, flagship).
3. Click **Update**. The frontend picks the change up within about a
   minute — no deploy needed.
4. New course: **Courses → Add New**, fill in the same fields, **Publish**.
   Tick **Flagship** only for the featured program.

## Security notes

- Never commit `wp-config.php`, database dumps, or API keys.
- The GraphQL endpoint is public read-only for published courses; keep
  wp-admin accounts limited to editors who need them, with strong passwords.
- Keep WordPress and plugins updated on the hosted install.
