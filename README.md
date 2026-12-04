# Store Locator
Version 1.0.0

A WordPress plugin for a branded, searchable store locator. It includes a scrollable store list, Google Maps JavaScript API map, clickable yellow cap store markers, information popups, directions links, browser-based "Use my location", and a WordPress admin area for managing stores.

## Features
- Dedicated **Store Locator** menu in WordPress admin.
- Add, edit, publish, unpublish or delete store locations.
- Store name, address, phone, email, website, latitude and longitude.
- Mark stores as Featured; featured stores are listed first.
- Search by store name, address, suburb/city, phone or email.
- "Use my location" sorts stores by distance using browser location permission.
- Google Map with yellow cap markers and clickable information windows.
- "Get Directions" opens Google Maps Directions in a new tab.
- Responsive layout: list and map side-by-side on desktop; map above list on smaller screens.
- Shortcode can be embedded on any page, including pages built with Avada.

## Installation
1. In WordPress, go to **Plugins → Add New Plugin → Upload Plugin**.
2. Upload `twentyfour-store-locator.zip`.
3. Click **Install Now**, then **Activate Plugin**.
4. In the WordPress dashboard, open **Store Locator → Settings**.
5. Paste a Google Maps API key and save.
6. Open **Store Locator → Add New Store** to add your locations.

## Google Maps demo key / production key
Google provides a no-cost Maps Demo Key for prototyping with supported Maps JavaScript API features, including map rendering, markers, events and info windows. It is for testing/prototyping only and is not intended for production. Demo key eligibility and limits are controlled by Google.

- Demo key guide: https://developers.google.com/maps/documentation/javascript/demo-key
- Standard API key setup: https://developers.google.com/maps/documentation/javascript/get-api-key
- Maps usage and billing: https://developers.google.com/maps/documentation/javascript/usage-and-billing

For a production deployment:
1. Create/select a Google Cloud project.
2. Enable **Maps JavaScript API**.
3. Create an API key.
4. Restrict the key to the website's HTTP referrers (for example `https://example.com/*` and `https://www.example.com/*`).
5. Restrict the key to the APIs the site uses.
6. Add billing and configure budget alerts / quotas in Google Cloud.
7. Paste the key in **Store Locator → Settings**.

Google's pricing and free monthly usage allowances can change. Check the current official pricing page before launch: https://developers.google.com/maps/billing-and-pricing/overview

## Add stores
1. Go to **Store Locator → Add New Store**.
2. Enter the store name in the title field.
3. Fill in the address and any contact details.
4. Add latitude and longitude so the yellow marker can be placed precisely.
5. Optionally tick **Feature this store**.
6. Click **Publish**.

### Finding coordinates
1. Open Google Maps in a browser.
2. Search for the store's exact address.
3. Right-click the exact point on the map.
4. Click the coordinates shown in the context menu to copy them.
5. Paste the first number into Latitude and the second into Longitude.

A store without valid coordinates will still appear in the list and search results, but will not have a map marker.

## Embed on a WordPress page
Use this shortcode:

`[twentyfour_store_locator]`

### Avada Builder
1. Edit the page with Avada Builder.
2. Add a **Code Block** or **Text Block** element where the locator should appear.
3. Paste `[twentyfour_store_locator]`.
4. Save/update the page.
5. Preview the page on desktop and mobile.

The plugin outputs its own responsive two-column layout. For the best result, place it in a full-width Avada container and avoid adding extra column padding around the shortcode.

## Branding
The frontend uses twentyfour.store-inspired black, white and bright yellow (`#FFDE00`) styling, with a clean sans-serif font stack. If the official brand font is a locally hosted webfont, it can be added to the CSS font-family stack in `assets/store-locator.css` or loaded by the active theme.

## Notes
- The map requires a valid Google Maps key. Without one, the store list remains available and the map area displays a setup message.
- Browser geolocation requires visitor permission and a secure HTTPS page (localhost is generally allowed for development).
- "Use my location" sorts the store list by straight-line distance; it does not calculate driving distance.
- Directions are opened using Google's public Maps Directions URL. No Directions API call is made by this plugin.
- Store locations are saved as a WordPress custom post type and remain in WordPress when the plugin is deactivated. Deleting the plugin files does not automatically delete store records.
- This plugin does not import or geocode addresses automatically; add coordinates manually for accurate markers.

## Troubleshooting
**The map does not appear**
- Confirm the API key is saved in Store Locator → Settings.
- Confirm Maps JavaScript API is enabled for the key's project.
- Check key referrer restrictions and browser console errors.
- For production keys, confirm billing is enabled.

**A store is missing from the map**
- Confirm the store is Published.
- Confirm latitude and longitude are entered as decimal numbers.
- Confirm the coordinates are within valid ranges.

**Search or layout does not update**
- Clear WordPress/page/CDN cache and browser cache.
- Confirm the shortcode is placed in the page content and the plugin is activated.

## Support / customization
The plugin is supplied as a starter implementation. Test it on a staging site before using it on a live production website. Back up the WordPress site before installing updates or custom modifications.

## Import locations from another locator
Open **WordPress Dashboard → Store Locator → Import Stores** and upload a CSV (`.csv`), JSON (`.json`) or GeoJSON (`.geojson`) export. CSV files need a header row. JSON may be an array of store objects or an object containing a `stores` or `locations` array. GeoJSON FeatureCollections with Point features are supported; GeoJSON coordinate order is longitude, latitude.

Common recognised fields include `name` / `store_name` / `title`, `address` / `formatted_address`, `phone` / `telephone`, `email`, `website` / `url`, `latitude` / `lat`, `longitude` / `lng` / `lon`, and `featured`. Store name is required. Imported records are published immediately. Importing adds records; it does not overwrite or delete existing stores. Check the imported stores and correct any missing coordinates before publishing the locator.

Front End Design:
<img width="2023" height="1162" alt="Screenshot 2026-12-04 082911" src="https://github.com/user-attachments/assets/e6758131-c3e1-4834-a4e3-462b4fc33dbd" />

Back End Stores Layout:
<img width="3448" height="634" alt="Screenshot 2026-12-04 082956" src="https://github.com/user-attachments/assets/1c064b03-477b-4a23-aaa1-2e763b09863a" />

Add a New Store:
<img width="3173" height="1103" alt="Screenshot 2026-12-04 083014" src="https://github.com/user-attachments/assets/cff791c7-336c-4aca-b700-ff81af10cf78" />

Import Stores:
<img width="1592" height="718" alt="Screenshot 2026-12-04 083024" src="https://github.com/user-attachments/assets/0b0b85a0-342d-48b0-a7cf-6c2734d61b4c" />

Settings (API Key):
<img width="1754" height="603" alt="Screenshot 2026-12-04 083033" src="https://github.com/user-attachments/assets/1311b3c1-3f35-4e4b-8ccf-aa32b1b119f9" />
