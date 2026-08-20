# Spec: flow-screen

## ADDED Requirements

### Requirement: Graph Rendering
The Flow screen SHALL render moves as nodes and transitions as edges in an SVG canvas.

#### Scenario: Nodes render as circles
- **WHEN** the Flow screen mounts with existing moves
- **THEN** each move renders as an SVG circle with the move name as text

#### Scenario: Edges render as lines
- **WHEN** moves have transitions (move A → move B)
- **THEN** a line connects the two corresponding nodes

#### Scenario: Pan and zoom
- **WHEN** the user drags on empty SVG space
- **THEN** the graph pans
- **AND** pinch-to-zoom on mobile scales the SVG viewBox

---

### Requirement: Focus Mode
Tapping a node SHALL enter focus mode showing connected moves.

#### Scenario: Focus highlights connections
- **WHEN** the user taps a node
- **THEN** that node and its edges highlight
- **AND** unconnected nodes dim

#### Scenario: Inspector panel
- **WHEN** a node is in focus
- **THEN** an inspector shows: connection count, category, last reviewed

#### Scenario: Tap background exits focus
- **WHEN** the user taps empty space
- **THEN** focus mode exits and all nodes return to full opacity

---

### Requirement: Multi-Select Set Creation
Users SHALL be able to select multiple moves and create a set.

#### Scenario: Multi-select mode
- **WHEN** the user long-presses a node (or enters select mode)
- **THEN** nodes become selectable (tap to toggle)

#### Scenario: Create set action
- **WHEN** 2+ nodes are selected
- **THEN** a "Create Set" button appears
- **AND** tapping it prompts for a set name
- **AND** saving creates a set with the selected moves as combos
