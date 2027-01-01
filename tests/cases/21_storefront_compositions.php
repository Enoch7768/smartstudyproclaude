<?php

T::group('Course and product storefront compositions');
$root = dirname(__DIR__, 2);
$courses = (string) file_get_contents($root . '/resources/views/public/courses.php');
$course = (string) file_get_contents($root . '/resources/views/public/course.php');
$products = (string) file_get_contents($root . '/resources/views/public/products.php');
$product = (string) file_get_contents($root . '/resources/views/public/product.php');
$courseCard = (string) file_get_contents($root . '/resources/views/components/course-card.php');
$productCard = (string) file_get_contents($root . '/resources/views/components/product-card.php');
$css = (string) file_get_contents($root . '/public/assets/css/storefront.css');
$head = (string) file_get_contents($root . '/resources/views/components/head.php');

T::ok(str_contains($courses, 'ssp-course-catalogue') && str_contains($courseCard, 'course-card'), 'course discovery retains its dedicated programme catalogue and cards');
T::ok(str_contains($products, 'ssp-product-catalogue') && str_contains($productCard, 'product-card'), 'product discovery retains its dedicated resource catalogue and cards');
T::ok(str_contains($course, 'ssp-course-layout') && str_contains($course, 'ssp-enrol-card'), 'course detail preserves learning content and enrolment purchase panel');
T::ok(str_contains($product, 'ssp-product-layout') && str_contains($product, 'ssp-purchase-card'), 'product detail preserves product information and purchase options');
T::ok(str_contains($css, '.ssp-course-catalogue .course-card') && str_contains($css, '.ssp-product-catalogue .product-card'), 'course and product cards have separate visual treatments');
T::ok(str_contains($css, '.ssp-catalogue-heading') && str_contains($css, '.ssp-product-index-heading'), 'course and product catalogue headers have distinct compositions');
T::ok(str_contains($css, '.ssp-course-heading') && str_contains($css, '.ssp-product-heading'), 'course and product detail headers have distinct compositions');
T::ok(str_contains($css, '@media(max-width:720px)') && str_contains($css, '@media(prefers-reduced-motion:reduce)'), 'storefront layouts adapt to mobile and respect reduced-motion preferences');
T::ok(str_contains($head, "asset('css/storefront.css')") && str_contains($head, "str_starts_with(app('request')->path, '/courses/')"), 'storefront stylesheet loads only for course and product routes');
