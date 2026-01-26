# Web UI Upgrade Roadmap: SkillsMP "Terminal-Core" Aesthetic

**Objective:** Transform the existing Laravel `web-ui` into a modern, technical "geek-chic" interface inspired by [skillsmp.com](https://skillsmp.com/), featuring a terminal-like aesthetic, robust dark/light mode support, and card-based navigation.

---

## 🏗️ 1. Technical Foundation

### 1.1 Technology Stack

- **Backend:** Laravel 11.x (Existing)
- **Frontend:** Blade Templates + Tailwind CSS v4
- **Interactivity:** Alpine.js (Recommended for lighter toggles/dropdowns) or Vanilla JS.
- **Typography:** [JetBrains Mono](https://fonts.google.com/specimen/JetBrains+Mono) (Headings/Code) + System Sans (Body).

### 1.2 Design System Tokens

These tokens should be defined in `app.css` (`@theme` for Tailwind v4).

#### Color Palette

| Token             | Dark Mode (`.dark`)         | Light Mode            | Usage                               |
| :---------------- | :-------------------------- | :-------------------- | :---------------------------------- |
| `--bg-app`        | `#0A0A0A`                   | `#FFFFFF`             | Global background                   |
| `--bg-card`       | `rgba(255, 255, 255, 0.02)` | `rgba(0, 0, 0, 0.01)` | Card backgrounds (Backdrop blur)    |
| `--border-subtle` | `rgba(255, 255, 255, 0.1)`  | `rgba(0, 0, 0, 0.1)`  | Card borders, dividers              |
| `--text-primary`  | `#EDEDED`                   | `#111827`             | Headings, main text                 |
| `--text-muted`    | `#A1A1AA`                   | `#6B7280`             | Metadata, descriptions              |
| `--accent-orange` | `#D99178`                   | `#CC7A60`             | Highlights, active states           |
| `--accent-green`  | `#4ADE80`                   | `#16A34A`             | "Success" indicators, online status |

---

## 🗺️ 2. Component Strategy

### 2.1 The "Terminal" Card (`x-card`)

A reusable Blade component representing a station or device.

- **Header:** Imitates a macOS terminal window.
  - Three dots: Red, Yellow, Green (`w-3 h-3 rounded-full`).
  - Title: Monospace font (e.g., `station-01.json`).
- **Body:**
  - Wait for content simulation (syntax highlighting colors).
  - Gutter column (Line numbers `1, 2, 3...`) for "code" feel.

### 2.2 Global Navigation (`x-navbar`)

- **Layout:** Fixed top or sticky.
- **Search Bar:**
  - Styled like a command prompt: `> find /stations...`
  - Monospace font.
  - Focus state: Green/Orange border glow.
- **Theme Toggle:** Simple sun/moon icon switch.

### 2.3 Home Page Filtering

- **Location:** Top of the content grid.
- **Style:** Pill-shaped toggles (`rounded-full`).
- **Interaction:** "Active" state fills with Accent Color; "Inactive" is transparent with subtle border.

---

## 🚀 3. Implementation Phases

### Phase 1: Setup & Styling

1.  **Install Fonts:** Add `JetBrains Mono` via Google Fonts in `app.blade.php`.
2.  **Tailwind Configuration:** Update `resources/css/app.css` to include the specific color palette variables (`--bg-app`, `--text-primary`, etc.).
3.  **Layout Reset:** Clear existing `welcome.blade.php` styles to start with a clean Slate/zinc base.

### Phase 2: Core Components

4.  **Create Layout:** Build `layouts/app.blade.php` with the new background colors and font classes.
5.  **Build Navbar:** Implement the "Command Bar" header.
6.  **Build Card Component:** Create `components/terminal-card.blade.php` with the traffic-light header.

### Phase 3: Page Construction

7.  **Home Page Grid:** Implement a responsive grid (`grid-cols-1 md:grid-cols-2 lg:grid-cols-3`) in `welcome.blade.php`.
8.  **Filter Logic:** Add simple JavaScript/Alpine to toggle visibility of cards based on category (Station vs. Device).

### Phase 4: Polish

9.  **Micro-interactions:** Add hover effects (`hover:border-accent-orange`) and transitions (`transition-all duration-300`).
10. **Scrollbars:** Custom CSS to make scrollbars thin and dark-mode compatible.

---

## ⚠️ Key Considerations

- **Visibility:** Ensure text contrast is high enough in Dark Mode.
- **Consistency:** Always use `font-mono` for IDs, technical terms, and headers. Use `font-sans` for long descriptions to maintain readability.
- **Mobile:** Ensure the "Terminal" cards stack typically on mobile screens.
