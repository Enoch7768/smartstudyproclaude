<?php

T::group('Responsive and keyboard accessibility safeguards');
$root = dirname(__DIR__, 2);
$admin = (string) file_get_contents($root . '/public/assets/css/admin-workspace.css');
$states = (string) file_get_contents($root . '/public/assets/css/interface-states.css');
$mentor = (string) file_get_contents($root . '/public/assets/css/mentor.css');
T::ok(str_contains($admin, '@media(max-width:1050px)'), 'admin builder has a compact desktop breakpoint');
T::ok(str_contains($admin, '@media(max-width:820px)'), 'admin builder collapses for tablet widths');
T::ok(str_contains($admin, '@media(max-width:600px)'), 'admin builder stacks for narrow mobile and foldable widths');
T::ok(str_contains($admin, '@media(prefers-reduced-motion:reduce)'), 'admin motion respects reduced-motion preferences');
T::ok(str_contains($admin, 'summary:focus-visible{outline:2px solid var(--focus)'), 'admin builder controls have visible keyboard focus');
T::ok(str_contains($states, 'min-width:44px;min-height:44px'), 'navigation toggles meet minimum touch target dimensions');
T::ok(str_contains($states, 'min-height:44px'), 'primary navigation links have minimum touch target height');
T::ok(str_contains($states, '@media(max-width:700px)'), 'shared interface states adapt to mobile widths');
T::ok(str_contains($states, '@media(prefers-reduced-motion:reduce)'), 'shared interface motion respects reduced-motion preferences');
T::ok(str_contains($mentor, '@media (max-width: 640px)'), 'shared layouts adapt to small phone widths');
T::ok(str_contains($mentor, '@media (max-width: 560px)'), 'shared layouts include a narrow-screen breakpoint');
T::ok(str_contains($mentor, '@media (prefers-reduced-motion: reduce)'), 'global motion respects reduced-motion preferences');
T::ok(str_contains($mentor, 'overflow-x: auto'), 'wide data tables can scroll without forcing page overflow');
