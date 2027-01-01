<?php

T::group('Public homepage composition');
$root = dirname(__DIR__, 2);
$view = (string) file_get_contents($root . '/resources/views/public/home-fallback.php');
$css = (string) file_get_contents($root . '/public/assets/css/home.css');
$head = (string) file_get_contents($root . '/resources/views/components/head.php');

T::ok(str_contains($view, 'id="ssp-home-title"') && str_contains($view, 'class="ssp-home-hero"'), 'fallback homepage exposes a labelled, dedicated hero composition');
T::ok(str_contains($view, 'href="/courses"') && str_contains($view, 'href="/products"') && str_contains($view, 'href="/contact"'), 'homepage pathways lead to existing public destinations');
T::ok(str_contains($view, 'class="ssp-home-path-grid"') && str_contains($view, 'class="ssp-home-belief"'), 'homepage separates discovery pathways from its brand story');
T::ok(str_contains($css, '.ssp-home-hero') && str_contains($css, '.ssp-home-path-grid'), 'homepage visual styles are isolated in the homepage stylesheet');
T::ok(str_contains($css, '@media(max-width:640px)') && str_contains($css, 'prefers-reduced-motion:reduce'), 'homepage adapts to mobile and respects reduced-motion preferences');
T::ok(str_contains($head, "asset('css/home.css')") && str_contains($head, "app('request')->path === '/'"), 'homepage stylesheet is loaded only on the root route');
