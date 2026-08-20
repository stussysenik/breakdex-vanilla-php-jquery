# Spec: review-screen

## ADDED Requirements

### Requirement: Pre-Screen
The review flow SHALL start with a deck/selection screen.

#### Scenario: Due count displayed
- **WHEN** the review pre-screen mounts
- **THEN** the number of due moves is shown prominently
- **AND** "Start Session" CTA is enabled only when due count > 0

#### Scenario: No due moves
- **WHEN** zero moves are due
- **THEN** the pre-screen shows "All caught up!" with a checkmark
- **AND** the Start button is disabled

---

### Requirement: Review Session
A session SHALL show one move at a time with grade buttons.

#### Scenario: Move video plays
- **WHEN** a review card is shown
- **THEN** the move video plays full-bleed
- **AND** the move name is hidden until grade is given

#### Scenario: Show answer reveals name
- **WHEN** the user taps "Show Answer"
- **THEN** the move name appears below the video

#### Scenario: Four grade buttons
- **WHEN** the answer is revealed
- **THEN** four buttons appear: Again, Hard, Good, Easy
- **AND** each has a distinct color (red, orange, green, blue)
- **AND** each shows the next interval (e.g., "1d", "3d", "7d")

#### Scenario: Grading advances to next card
- **WHEN** the user taps "Good"
- **THEN** the FSRS state is updated via API
- **AND** the next due move is shown

#### Scenario: Keyboard shortcuts work
- **WHEN** the user presses 1/2/3/4
- **THEN** the corresponding grade is submitted
- **AND** pressing Space shows/hides the answer

---

### Requirement: Session Completion
When all due moves are reviewed, a completion screen SHALL appear.

#### Scenario: Completion stats
- **WHEN** the last card is graded
- **THEN** the completion screen shows: moves reviewed, accuracy %, time elapsed

#### Scenario: Return to arsenal
- **WHEN** "Done" is tapped on the completion screen
- **THEN** the app navigates to `#/arsenal`

---

### Requirement: FSRS Scheduling
The spaced-repetition algorithm SHALL match FSRS 2.0 parameters.

#### Scenario: New move first review
- **WHEN** a new move (state=0) is graded "Good"
- **THEN** its next interval is approximately 1 day

#### Scenario: Correct recall increases interval
- **WHEN** a move is graded "Good" twice in a row
- **THEN** the second interval is longer than the first

#### Scenario: "Again" resets interval
- **WHEN** a move is graded "Again"
- **THEN** its interval resets to ~10 minutes (shown again in same session)

#### Scenario: Ease factor adjusts
- **WHEN** a move is consistently graded "Easy"
- **THEN** its ease factor increases over time
- **AND** intervals grow faster
