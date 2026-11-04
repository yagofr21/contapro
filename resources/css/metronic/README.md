# Metronic stylesheet

Copied from `painel-beneficios/public/assets/css/style.bundle.css` on 2026-11-04, using the existing licensed Metronic package supplied by the project owner. Original copyright notices are retained. The redundant UTF-8 `@charset` declaration is removed because the file is imported inside a CSS layer.

Imported into the `metronic` CSS layer before Tailwind base, components and utilities. Vue owns menus, modals and other interactions; the Bootstrap/KT JavaScript bundles are intentionally unnecessary here. `data-bs-theme` follows the existing persisted theme selection.

To update, replace the stylesheet from the same licensed source, inspect external asset URLs, then validate forms, navigation, dialogs, charts and responsive layouts in both themes.

Vendor `!important` flags are normalized away in this integration copy. Bootstrap utilities share names with Tailwind; important declarations invert CSS layer priority and would override responsive spacing, border colors, dark mode and focus states. The application uses Vue interactions and Tailwind utilities; vendor theme/component defaults remain available in the lower layer. Repeat this normalization whenever updating the bundle.
