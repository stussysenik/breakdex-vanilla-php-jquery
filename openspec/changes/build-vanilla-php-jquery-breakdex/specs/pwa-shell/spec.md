# Spec: pwa-shell

## ADDED Requirements

### Requirement: Web App Manifest
The app SHALL include a manifest file for installability.

#### Scenario: Manifest present
- **WHEN** the browser requests `/manifest.webmanifest`
- **THEN** a valid JSON manifest is returned with:
  - `name`: "Breakdex"
  - `short_name`: "Breakdex"
  - `start_url`: "/"
  - `display`: "standalone"
  - `theme_color`: "#0a0a0a"
  - `background_color`: "#0a0a0a"
  - `icons`: 192x192 and 512x512 PNG icons

#### Scenario: Manifest linked
- **WHEN** `index.html` is rendered
- **THEN** `<link rel="manifest" href="/manifest.webmanifest">` is present

---

### Requirement: Service Worker
The app SHALL register a service worker for offline support.

#### Scenario: Service worker registers
- **WHEN** the app loads
- **THEN** `navigator.serviceWorker.register('/sw.js')` is called
- **AND** registration succeeds

#### Scenario: App shell cached
- **WHEN** the service worker installs
- **THEN** it caches: `index.html`, CSS, JS, jQuery, icons
- **AND** `skipWaiting()` activates immediately

#### Scenario: Cache-first for assets
- **WHEN** a cached asset (CSS, JS, icon) is requested
- **THEN** the cached version is returned
- **AND** no network request is made

#### Scenario: Network-first for API
- **WHEN** an API request (`index.php`) is made
- **THEN** the network is tried first
- **AND** on failure, the cached response is returned (if any)

#### Scenario: Cache versioning
- **WHEN** the service worker file changes
- **THEN** the new worker activates
- **AND** old caches are deleted in the `activate` event

---

### Requirement: Install Prompt
The app SHALL support installation to the home screen.

#### Scenario: Beforeinstallprompt captured
- **WHEN** the browser fires `beforeinstallprompt`
- **THEN** the event is prevented and stored
- **AND** a subtle "Install Breakdex" banner appears

#### Scenario: Install completes
- **WHEN** the user taps "Install"
- **THEN** the browser's install prompt is shown
- **AND** on acceptance, the app launches in standalone mode

#### Scenario: Installed detection
- **WHEN** `window.matchMedia('(display-mode: standalone)').matches`
- **THEN** the install banner is hidden

---

### Requirement: Offline Fallback
The app SHALL remain functional without network access.

#### Scenario: Cached shell loads offline
- **WHEN** the user opens the app with no connection
- **THEN** the cached app shell loads
- **AND** the Arsenal screen shows locally-stored moves

#### Scenario: API calls queued
- **WHEN** a create/update/delete is attempted offline
- **THEN** the change is stored in a pending queue
- **AND** a banner shows: "Changes will sync when online"

#### Scenario: Sync on reconnect
- **WHEN** connectivity is restored
- **THEN** the pending queue is flushed
- **AND** the offline banner dismisses
