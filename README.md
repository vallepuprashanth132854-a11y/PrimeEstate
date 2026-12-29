# PrimeEstate

A real-estate listing & discovery platform built with **PHP + MySQL + Bootstrap 5**, styled after 99acres.

## Features
- Homepage with hero search (city, property type, buy/rent)
- Property listings with sidebar filters (type, price range, bedrooms, city) + sort (newest, price, most viewed)
- **Multi-image upload** — sellers can upload up to 8 photos per property, with a gallery carousel + thumbnail strip on the detail page
- **Interactive map** — sellers pin their property's exact location (Leaflet.js + OpenStreetMap, no API key needed); buyers see the map + a "Get Directions" link on the detail page
- Property detail page with image gallery, live view counter, and inquiry form
- User registration/login (secure bcrypt password hashing)
- Post Property & **Edit Property** (update details, manage photos, reposition map pin)
- User Dashboard (manage/edit/delete your listings, view counts)
- Favorites (AJAX heart-toggle, save/unsave properties)
- **Admin Panel** (admin-only):
  - Dashboard with stats (total/active/sold properties, users, inquiries, total views)
  - Manage all properties — inline status change (Active/Sold/Inactive), edit any listing, delete any listing
  - Manage users — block/unblock accounts, delete users
  - View & manage all inquiries sent through the site
- **Discovery & UX extras**:
  - Similar Properties on the detail page (matched by city + property type)
  - Recently Viewed widget (session-based, shown on homepage and detail page)
  - Property Comparison — pick up to 3 listings from the listings page (floating compare bar) and view a side-by-side spec table
  - Breadcrumb navigation (Home → City/Type → Listing)
  - City/locality autocomplete on the hero search and filter sidebar
  - Grid / List view toggle on the listings page (persisted via localStorage)
- **Financial tools**:
  - EMI calculator on Sale listings — principal (defaults to 80% of price), rate and tenure → live monthly EMI, total interest, total payment
  - Affordability calculator (`affordability.php`, linked in the navbar) — income and obligations → estimated loan eligibility and a "browse properties in this range" shortcut
  - Price trend badge on the detail page — compares a listing's price/sqft against other Active listings of the same type in the same city ("14.2% below average", etc.), only shown when there are at least 2 comparable listings
- Fully responsive Bootstrap 5 UI

## Setup (XAMPP / WAMP / LAMP)
1. Copy the `PrimeEstate` folder into your server's root (e.g. `htdocs/`).
2. Create the database: open phpMyAdmin → Import → select `database.sql`
   (or run: `mysql -u root -p < database.sql`).
   This creates the schema **and** seeds a default admin account.
3. Edit `config/db.php` if your MySQL username/password differ from defaults (`root` / empty).
4. Make sure `assets/uploads/properties/` is writable (for image uploads).
5. Visit `http://localhost/PrimeEstate/` in your browser.

## Sample Data & Property Images
`database.sql` seeds **10 sample listings** across 5 Gujarat cities (Rajkot, Ahmedabad, Surat,
Vadodara, Gandhinagar) covering all property types — apartments, villas, an independent house,
commercial space and a plot. Each listing has a **3-4 photo gallery of real, freely-licensed
reference photos** (sourced from Unsplash, hotlinked by URL) so the site looks like a genuine
real-estate platform out of the box, instead of grey placeholder boxes.

**Want a much bigger demo dataset?** Two optional companion scripts (provided alongside this
project, not bundled in the zip) add:
- `schema_role_migration.sql` — adds the `role` (Customer/Agent) column to `users`
- `add_50_properties.sql` — adds 8 agent accounts, 12 customer accounts, and **55 more
  properties** spread across 18 Indian cities, each with its own unique real reference
  photo (no two properties share a photo). Run the role migration first, then this file.
  All seeded accounts use the same demo password: `admin123`.

- These are **hotlinked URLs**, not files copied into the project — your server needs an internet
  connection for these specific sample images to load. Anything a real seller uploads through
  **Post Property** is stored locally as normal in `assets/uploads/properties/`.
- The `image` column (cover photo) and `property_images.image` (gallery) both accept either a
  local filename or a full `https://` URL — `propertyImageSrc()` in `includes/functions.php`
  detects which one it's looking at automatically, so you can freely mix seeded sample photos
  with real uploads.
- Want fully offline sample data instead? Upload your own photos through **Post Property**, or
  replace the `image` values in `database.sql` with local filenames placed in
  `assets/uploads/properties/` before importing.

## User Roles
Every user has a `role` — **Customer** (browses, favorites, sends inquiries) or **Agent**
(does all of that, plus lists properties). This is separate from `is_admin`, which only
controls access to the admin panel. New sign-ups choose their role on the registration form.

The property detail page shows a **"Verified Agent"** or **"Owner"** badge next to the
listing contact based on this role.

## Default Admin Login
```
Email:    admin@primeestate.com
Password: admin123
```
**Change this password immediately after first login** (there's no in-app "change password" screen yet —
update it directly in the `users` table via phpMyAdmin using `password_hash()`/bcrypt, or add a change-password
feature). After logging in as admin, click your name in the navbar → **Admin Panel**, or go to `/admin/index.php`.

A regular demo agent account (`agent@primeestate.com` / same password) is also seeded with sample listings.

## Folder Structure
```
PrimeEstate/
├── actions/                    # AJAX endpoints (favorites, delete image)
├── admin/                      # Admin-only panel (protected by requireAdmin())
│   ├── actions/                 # Admin AJAX endpoints (status change, block user)
│   ├── includes/                # Admin sidebar layout (header/footer)
│   ├── index.php                # Admin dashboard + stats
│   ├── properties.php           # Manage all properties (status, edit, delete)
│   ├── edit-property.php        # Admin override edit for any property
│   ├── users.php                # Manage users (block/unblock, delete)
│   └── inquiries.php            # View/delete all inquiries
├── assets/
│   ├── css/style.css
│   └── uploads/properties/      # uploaded property images
├── config/db.php               # database connection
├── includes/                   # header, footer, helper functions
├── index.php                   # homepage
├── listings.php                # search/filter/sort results + compare/view-toggle
├── compare.php                  # side-by-side property comparison (up to 3)
├── property.php                # detail page: gallery, map, EMI calc, price trend, similar/recently-viewed, inquiry form
├── affordability.php            # standalone loan-eligibility calculator
├── register.php / login.php / logout.php
├── post-property.php           # add listing + multi-image upload + map picker
├── edit-property.php           # edit your own listing (owner only)
├── dashboard.php                # manage your listings
├── favorites.php                # saved properties
└── database.sql                 # schema + sample data + admin seed
```

## How the new features work
- **Images**: each property can have many rows in `property_images` (linked by `property_id`). The first
  uploaded image is also copied into `properties.image` as the "cover photo" shown on listing cards.
  Image values can be a local filename or a full `https://` URL (see Sample Data section above).
- **Map**: `properties.latitude` / `properties.longitude` store the pinned coordinates. Sellers click
  on a Leaflet map (post/edit forms) to drop a pin; the detail page renders a read-only map + directions link.
  No Google Maps API key is required — it uses free OpenStreetMap tiles.
- **Admin access**: controlled by a `users.is_admin` flag (not a separate login system). Any user with
  `is_admin = 1` sees an "Admin Panel" link in their account dropdown and can access `/admin/*`. All admin
  pages call `requireAdmin()`, which redirects non-admins back to the public site.
- **Security notes**: all queries use prepared statements; uploaded files are validated by extension and
  `getimagesize()`; ownership checks prevent users from editing/deleting each other's listings; admin actions
  are separately privilege-checked server-side (not just hidden in the UI).

## Notes
This is an educational/portfolio project inspired by 99acres' functionality and layout.
It is an original codebase and does not use any of 99acres' proprietary code, assets, or trademarks.
