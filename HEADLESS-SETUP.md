# LEAP CPD Hub — Headless WordPress (LocalWP import)

## IMPORTANT: import as a NEW site
Do NOT try to reuse the existing "Leap Interview Prep" Local site
(leap-interview-prep.local) — it is a headless Node shell with NO
wp-config.php / WordPress files, which causes 502 errors in wp-admin.
Import this zip as a brand-new site instead:
LocalWP → drag `leap-cpd-hub-local-import.zip` onto the Local window
(or File → Import), accept the defaults, then Start the new site.

Site domain after import: leap-prep-interview.local
(if Local assigns a different domain, use that domain everywhere below)
GraphQL endpoint: http://leap-prep-interview.local/graphql
wp-admin: http://leap-prep-interview.local/wp-admin/ → Courses

Installed & active: WPGraphQL, Advanced Custom Fields, WPGraphQL for ACF,
Custom Post Type UI.
Course post type + ACF field group (courseFields: hours,
professionalismHours, format, date, practiceArea, flagship) are registered
in code via app/public/wp-content/mu-plugins/leap-cpd-headless.php so they
survive import/export.
6 courses seeded and published (Initial Training flagship, 3 Professionalism
Hours). Verified: GraphQL query returns all 6 with courseFields.

Frontend wiring: in the leap-cpd-hub Next.js repo root create `.env.local`:
NEXT_PUBLIC_WPGRAPHQL_ENDPOINT=http://leap-prep-interview.local/graphql
then restart `npm run dev`. The frontend fetches courses server-side
(60s revalidation) and falls back to demo data if WordPress is unreachable.
For the live Vercel site, set the same variable in Vercel to a Local
Live Link/tunnel URL or hosted WordPress endpoint, then redeploy.
Unsetting it reverts safely to demo data.

Edit courses in wp-admin → Courses → edit → Update; the frontend picks
changes up within about a minute. Existing users/content preserved.
