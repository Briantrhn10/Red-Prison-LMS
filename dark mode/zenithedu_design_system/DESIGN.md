---
name: Red Prison Design System
colors:
  surface: '#fcf8ff'
  surface-dim: '#dcd8e5'
  surface-bright: '#fcf8ff'
  surface-container-lowest: '#ffffff'
  surface-container-low: '#f5f2ff'
  surface-container: '#f0ecf9'
  surface-container-high: '#eae6f4'
  surface-container-highest: '#e4e1ee'
  on-surface: '#1b1b24'
  on-surface-variant: '#464555'
  inverse-surface: '#302f39'
  inverse-on-surface: '#f3effc'
  outline: '#777587'
  outline-variant: '#c7c4d8'
  surface-tint: '#4d44e3'
  primary: '#3525cd'
  on-primary: '#ffffff'
  primary-container: '#4f46e5'
  on-primary-container: '#dad7ff'
  inverse-primary: '#c3c0ff'
  secondary: '#545f73'
  on-secondary: '#ffffff'
  secondary-container: '#d5e0f8'
  on-secondary-container: '#586377'
  tertiary: '#7e3000'
  on-tertiary: '#ffffff'
  tertiary-container: '#a44100'
  on-tertiary-container: '#ffd2be'
  error: '#ba1a1a'
  on-error: '#ffffff'
  error-container: '#ffdad6'
  on-error-container: '#93000a'
  primary-fixed: '#e2dfff'
  primary-fixed-dim: '#c3c0ff'
  on-primary-fixed: '#0f0069'
  on-primary-fixed-variant: '#3323cc'
  secondary-fixed: '#d8e3fb'
  secondary-fixed-dim: '#bcc7de'
  on-secondary-fixed: '#111c2d'
  on-secondary-fixed-variant: '#3c475a'
  tertiary-fixed: '#ffdbcc'
  tertiary-fixed-dim: '#ffb695'
  on-tertiary-fixed: '#351000'
  on-tertiary-fixed-variant: '#7b2f00'
  background: '#fcf8ff'
  on-background: '#1b1b24'
  surface-variant: '#e4e1ee'
  surface-light: '#FFFFFF'
  background-light: '#F8FAFC'
  surface-dark: '#1E293B'
  background-dark: '#0F172A'
  status-success: '#10B981'
  status-warning: '#F59E0B'
  status-danger: '#EF4444'
  status-info: '#3B82F6'
typography:
  display-lg:
    fontFamily: Inter
    fontSize: 48px
    fontWeight: '700'
    lineHeight: '1.2'
    letterSpacing: -0.02em
  headline-lg:
    fontFamily: Inter
    fontSize: 32px
    fontWeight: '700'
    lineHeight: '1.25'
    letterSpacing: -0.01em
  headline-lg-mobile:
    fontFamily: Inter
    fontSize: 24px
    fontWeight: '700'
    lineHeight: '1.3'
  headline-md:
    fontFamily: Inter
    fontSize: 24px
    fontWeight: '600'
    lineHeight: '1.3'
  headline-sm:
    fontFamily: Inter
    fontSize: 20px
    fontWeight: '600'
    lineHeight: '1.4'
  body-lg:
    fontFamily: Inter
    fontSize: 18px
    fontWeight: '400'
    lineHeight: '1.6'
  body-md:
    fontFamily: Inter
    fontSize: 16px
    fontWeight: '400'
    lineHeight: '1.5'
  body-sm:
    fontFamily: Inter
    fontSize: 14px
    fontWeight: '400'
    lineHeight: '1.5'
  label-md:
    fontFamily: Inter
    fontSize: 14px
    fontWeight: '600'
    lineHeight: '1'
    letterSpacing: 0.01em
  label-sm:
    fontFamily: Inter
    fontSize: 12px
    fontWeight: '500'
    lineHeight: '1'
    letterSpacing: 0.02em
rounded:
  sm: 0.25rem
  DEFAULT: 0.5rem
  md: 0.75rem
  lg: 1rem
  xl: 1.5rem
  full: 9999px
spacing:
  container-max: 1440px
  gutter: 1.5rem
  margin-desktop: 2rem
  margin-mobile: 1rem
  stack-sm: 0.5rem
  stack-md: 1rem
  stack-lg: 2rem
---

## Brand & Style

The design system is engineered to feel like a high-fidelity, professional academic environment—bridging the gap between a focused administrative tool and an inspiring learning space. It prioritizes clarity, focus, and a "premium utility" aesthetic.

**Design Style: Modern Glassmorphism & Tonal Minimalism**
This design system utilizes a sophisticated blend of **Corporate Modern** and **Glassmorphism**. It relies on deep indigo primaries to convey authority and intelligence, while using soft, translucent layers (frosted glass) to handle secondary information and overlays.

**Key Visual Principles:**
- **Clarity over Clutter:** Generous whitespace ensures that complex data (like gradebooks and attendance matrices) remains legible.
- **Glassmorphism Touches:** Used sparingly for sidebars, modals, and navigation headers to create a sense of depth and modernity without compromising performance.
- **Soft Precision:** Large corner radii (1rem+) provide a friendly, approachable feel, while crisp typography and subtle 1px borders maintain professional rigor.

## Colors

The color palette is anchored by **Electric Indigo**, a color that represents both technology and education. 

- **Light Mode (Default):** Uses a multi-layered grayscale. `#F8FAFC` serves as the canvas, while `#FFFFFF` is used for elevated cards and interactive components to create a "layered" effect.
- **Dark Mode:** Transitions to a deep oceanic palette. `#0F172A` acts as the void, with `#1E293B` providing the surface for interactive elements.
- **Semantic Logic:** Status colors (Success, Warning, Danger, Info) are highly saturated to ensure they stand out against neutral backgrounds, essential for quick-glance student monitoring (e.g., attendance badges).

## Typography

This design system uses **Inter** exclusively to achieve a systematic, utilitarian, and clean aesthetic. The hierarchy is designed to handle dense information—like task lists and grade reports—without overwhelming the user.

- **Weight Usage:** Bold (700) is reserved for page titles and display metrics. Semibold (600) is used for card titles and navigation labels to ensure clear information architecture.
- **Readability:** Body text uses a generous 1.5–1.6 line-height to ensure long course descriptions and assignment instructions are comfortable to read.
- **Scale:** On mobile, large headlines scale down significantly to prevent awkward word wrapping in the dashboard widgets.

## Layout & Spacing

The layout utilizes a **12-column Fluid Grid** for the main content area, with a fixed-width collapsible sidebar.

- **Grid Behavior:** On desktop, the sidebar is fixed at 280px, and the content area expands up to a maximum width of 1440px. On mobile, the sidebar becomes a slide-over "drawer," and margins shrink to 1rem to maximize screen real estate.
- **The 8px Rhythm:** All spacing (padding, margins, gaps) is derived from an 8px base unit to ensure visual consistency.
- **Vertical Rhythm:** Use "stack" spacing for vertical flow. `stack-md` is the default gap for card contents, while `stack-lg` separates major sections or dashboard widgets.

## Elevation & Depth

Hierarchy is established through a combination of **Tonal Layering** and **Ambient Shadows**.

- **Level 0 (Background):** `#F8FAFC` (Light) or `#0F172A` (Dark). The base canvas.
- **Level 1 (Cards/Sidebar):** White surface with a `0 4px 6px -1px rgb(0 0 0 / 0.1)` shadow. This level is used for the primary dashboard items and navigation.
- **Level 2 (Hover/Active):** Surfaces slightly lift with a more diffused shadow: `0 10px 15px -3px rgb(0 0 0 / 0.1)`.
- **Level 3 (Modals/Pop-overs):** Utilizes Glassmorphism. A white surface at 80% opacity with a `20px` backdrop-blur filter and a crisp 1px border (`rgba(255,255,255,0.2)`). This draws attention to critical actions like "Submit Assignment."

## Shapes

The shape language is consistently "Rounded" to provide a friendly, modern, and accessible feel.

- **Default (0.5rem):** Used for input fields, small buttons, and list items.
- **Large (1rem):** Used for Content Cards (Materi, Tugas) and Sidebar containers.
- **Extra Large (1.5rem):** Reserved for the "Quick Check-in" buttons and major dashboard widgets to make them feel distinct and tactile.
- **Pill (Full):** Exclusively for Status Badges (Success, Warning, etc.) and search bars.

## Components

### Buttons
- **Primary:** Solid Indigo (`#4F46E5`) with white text. High-contrast, 0.5rem radius. On hover, darken by 10%.
- **Secondary:** Light Indigo tint or transparent background with Indigo border.
- **Glass (Tertiary):** Semi-transparent background with backdrop-blur, used for secondary actions on vibrant backgrounds.

### Status Badges
- Small, pill-shaped labels.
- Use a "Soft Tint" style: A background with 15% opacity of the status color and a text color of 100% opacity (e.g., Success badge has a light green background and dark green text).

### Cards
- **Container:** White surface, 1rem radius, subtle 1px border (`#E2E8F0`).
- **Interaction:** On hover, the card should lift slightly (Level 2 elevation) and the border color should shift to Primary Indigo.

### Input Fields
- **Standard:** 0.5rem radius, 1px border. Focus state uses a 2px indigo ring with an offset.
- **File Upload:** A dashed border area with a soft indigo background tint, signaling a drag-and-drop zone.

### Sidebar Navigation
- **Active State:** A vertical indigo "pill" on the left edge of the menu item, with a light indigo background highlight for the entire row.
- **Icons:** Use 24px stroke-based icons (e.g., Feather or Lucide) for a clean, lightweight look.

### Data Tables
- Header uses a subtle gray background (`#F1F5F9`) with uppercase `label-sm` typography.
- Rows have a subtle hover effect (change to `#F8FAFC`).
- Vertical borders are removed; use horizontal dividers only for a clean, modern table look.