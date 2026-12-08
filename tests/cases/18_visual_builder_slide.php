<?php
use App\Services\Builder\DocumentSchema;

T::group('Visual builder: slide grid placement');
$valid = new ReflectionMethod(DocumentSchema::class, 'validStyleValue');
$ok = fn(string $k, $v): bool => (bool) $valid->invoke(null, $k, $v);
T::ok($ok('gridColumn', '3 / span 4'), 'accepts a column placement');
T::ok(!$ok('gridColumn', '10 / span 6'), 'rejects a placement past column 12');
T::ok($ok('gridRow', '5 / span 2'), 'accepts a row placement');
T::ok(!$ok('gridRow', '1;color:red'), 'rejects CSS injection');
