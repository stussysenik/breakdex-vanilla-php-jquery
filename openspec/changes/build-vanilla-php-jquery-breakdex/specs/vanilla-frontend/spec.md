# Spec: vanilla-frontend

## ADDED Requirements

### Requirement: Hash Router
The frontend SHALL use hash-based routing to navigate between screens without page
reload.

#### Scenario: Initial load redirects to arsenal
- **WHEN** the app loads with no hash
- **THEN** the URL becomes `#/arsenal`
- **AND** the Arsenal screen mounts

#### Scenario: Hash change triggers screen mount
- **WHEN** the URL hash changes to `#/review`
- **THEN** the current screen unmounts
- **AND** the Review screen mounts

#### Scenario: Nested route parameters
- **WHEN** the URL hash is `#/move/abc-123`
- **AND** the route pattern is `#/move/{id}`
- **THEN** the Move Detail screen mounts with `params.id = "abc-123"`

#### Scenario: 404 for unknown routes
- **WHEN** the URL hash is `#/nonexistent`
- **THEN** an empty state is shown: "Screen not found"

---

### Requirement: API Client
The frontend SHALL provide a centralized API client wrapper around `$.ajax`.

#### Scenario: GET request returns parsed JSON
- **WHEN** `API.get('moves', {action: 'list'})` is called
- **THEN** a GET request is sent to `index.php?route=moves&action=list`
- **AND** the response `data` field is returned

#### Scenario: POST request sends JSON body
- **WHEN** `API.post('moves', {action: 'create', name: 'Windmill'})` is called
- **THEN** a POST request is sent to `index.php?route=moves&action=create`
- **AND** the body contains the form data

#### Scenario: Error handling shows user feedback
- **WHEN** any API call returns `{ok: false, error: {...}}`
- **THEN** a toast/banner displays the error message
- **AND** the error is logged to console

#### Scenario: Network failure handling
- **WHEN** the API call fails due to network error (no connection)
- **THEN** a toast displays "Offline — changes will sync when connected"
- **AND** the app continues to function (local data still accessible)

---

### Requirement: Screen Lifecycle
Each screen module SHALL implement a consistent mount/unmount contract.

#### Scenario: Screen mount receives container and params
- **WHEN** the router mounts ArsenalScreen with `params = {category: 'Power'}`
- **THEN** `ArsenalScreen.mount($('#content'), params)` is called

#### Scenario: Screen unmount cleans up
- **WHEN** navigating away from a screen
- **THEN** its `unmount()` method is called
- **AND** all event listeners registered during mount are removed
- **AND** no memory leaks remain (timers cleared, requests aborted)

#### Scenario: Screen can prevent navigation
- **WHEN** a screen has unsaved changes
- **AND** the user attempts to navigate away
- **THEN** `unmount()` returns `false`
- **AND** a confirm dialog asks "Discard changes?"
- **AND** navigation proceeds only on confirm

---

### Requirement: App Frame (Stacked Papers)
Every screen SHALL render inside the same frame structure.

#### Scenario: Frame structure present
- **WHEN** any screen mounts
- **THEN** the DOM contains `.app-frame` with children:
  - `.app-header` (56pt, contains screen title + actions)
  - `.app-content` (scrollable, flexible height)
  - `.app-nav` (56pt, fixed bottom, 5 nav items)

#### Scenario: Header shows screen title
- **WHEN** the Arsenal screen mounts
- **THEN** `.app-header` displays "Arsenal"

#### Scenario: Nav highlights active screen
- **WHEN** the current route is `#/review`
- **THEN** the Review nav item has class `.active`

#### Scenario: One primary action in header
- **WHEN** any screen header is rendered
- **THEN** there is exactly one visually-primary action button
- **AND** secondary actions are ghost/text buttons

---

### Requirement: Mobile Touch
All interactive elements SHALL be touch-friendly.

#### Scenario: Tap targets at least 44x44px
- **WHEN** any button, nav item, or card action is rendered
- **THEN** its minimum touch target is 44x44 CSS pixels

#### Scenario: No hover-dependent interactions
- **WHEN** using the app on a touch device
- **THEN** all functionality is accessible without hover state
- **AND** tooltips are either omitted or tap-to-show

#### Scenario: Video controls work on touch
- **WHEN** tapping a video player on mobile
- **THEN** native HTML5 controls are accessible
- **AND** play/pause responds to tap

---

### Requirement: Offline Awareness
The frontend SHALL detect and respond to connectivity changes.

#### Scenario: Online status tracked
- **WHEN** the browser goes offline
- **THEN** a banner appears: "Offline — working from local data"

#### Scenario: Online restores sync
- **WHEN** connectivity is restored
- **THEN** the offline banner dismisses
- **AND** any queued sync operations execute
