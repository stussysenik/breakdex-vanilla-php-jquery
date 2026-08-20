# Spec: arsenal-screen

## ADDED Requirements

### Requirement: Move Grid
The Arsenal screen SHALL display moves in a responsive grid layout.

#### Scenario: Grid shows move cards
- **WHEN** the Arsenal screen mounts with existing moves
- **THEN** each move renders as a card with video thumbnail, name, category

#### Scenario: Empty state
- **WHEN** no moves exist
- **THEN** the content area shows "No moves yet" with a prominent "+" button

#### Scenario: Grid is responsive
- **WHEN** viewport is < 480px: 2 columns
- **WHEN** viewport is 480-768px: 3 columns
- **WHEN** viewport is > 768px: 4 columns

#### Scenario: Due count badge
- **WHEN** a move is due for review
- **THEN** its card shows a small red badge with the due count

---

### Requirement: Search and Filter
Users SHALL be able to search moves by name and filter by category.

#### Scenario: Search filters in real-time
- **WHEN** the user types "wind" in the search input
- **THEN** after 300ms debounce, only moves containing "wind" are shown

#### Scenario: Category filter chips
- **WHEN** category chips are displayed horizontally
- **THEN** tapping "Power" filters to only Power moves
- **AND** tapping "All" clears the filter

#### Scenario: Search + filter combine
- **WHEN** category is "Power" AND search is "mill"
- **THEN** only Power moves containing "mill" are shown

---

### Requirement: Add Move Flow
Users SHALL be able to add a new move with a video.

#### Scenario: File picker opens
- **WHEN** the "+" button is tapped
- **THEN** a modal appears with a file input accepting `video/*`

#### Scenario: Camera capture on mobile
- **WHEN** the file input is on a mobile device
- **THEN** the `capture="camera"` attribute is present
- **AND** tapping the input opens the device camera

#### Scenario: Upload with progress
- **WHEN** a video file is selected
- **THEN** an upload progress bar appears
- **AND** on completion, the move appears in the grid

#### Scenario: Name and category prompt
- **WHEN** upload completes
- **THEN** the user is prompted to name the move and pick a category
- **AND** saving creates the move record

#### Scenario: Duplicate detection
- **WHEN** a video matching an existing move's hash is uploaded
- **THEN** a message shows: "This video already exists as {move name}"

---

### Requirement: Move Detail
Tapping a move card SHALL open a detail view with video playback.

#### Scenario: Video plays inline
- **WHEN** the detail view mounts
- **THEN** the move's video plays in an HTML5 player
- **AND** native controls are visible

#### Scenario: Metadata displayed
- **WHEN** the detail view is visible
- **THEN** move name, category, dimensions, duration, codec are shown

#### Scenario: Notes editable
- **WHEN** the notes section is tapped
- **THEN** it becomes an editable textarea
- **AND** changes auto-save on blur

#### Scenario: Edit and delete actions
- **WHEN** the detail view shows action buttons
- **THEN** "Edit" and "Delete" are present
- **AND** Delete asks for confirmation before removing the move
