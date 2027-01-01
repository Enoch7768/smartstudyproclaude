<?php

declare(strict_types=1);

T::group('Media reader experience: cinematic playback and document workspace');

$viewerJs = file_get_contents(BASE_PATH . '/public/assets/js/media-viewer.js');
$viewerCss = file_get_contents(BASE_PATH . '/public/assets/css/media-viewer.css');
$lessonView = file_get_contents(BASE_PATH . '/resources/views/learn/lesson.php');
$libraryView = file_get_contents(BASE_PATH . '/resources/views/student/reader.php');

T::ok(is_string($viewerJs) && strlen($viewerJs) > 10000, 'media viewer client is present');
T::contains($viewerJs, 'ssp-player-center', 'video player has a cinematic central play control');
T::contains($viewerJs, 'playbackRate', 'video player supports playback speed');
T::contains($viewerJs, 'requestPictureInPicture', 'video player supports picture-in-picture when available');
T::contains($viewerJs, 'renderTextLayer', 'PDF reader renders a selectable text layer');
T::contains($viewerJs, 'data-pdf-search', 'PDF reader supports document search');
T::contains($viewerJs, 'data-thumbnail-list', 'PDF reader supports page thumbnails');
T::contains($viewerJs, 'function fitPage()', 'PDF reader supports fit-to-page');
T::contains($viewerJs, 'credentials: \'same-origin\'', 'text documents are fetched with same-origin credentials');
T::contains($viewerCss, '.ssp-cinema-player', 'cinematic player styles are present');
T::contains($viewerCss, '.ssp-pdf-text-layer', 'selectable PDF text layer styles are present');
T::contains($viewerCss, '.ssp-doc-sidebar-open', 'document thumbnail sidebar styles are present');
T::contains($lessonView, 'data-pdf-search', 'course lesson uses the enhanced PDF workspace');
T::contains($libraryView, 'data-pdf-search', 'student library uses the enhanced PDF workspace');
T::contains($lessonView, 'ssp-cinema-player', 'course lesson uses the cinematic media player');
T::contains($libraryView, 'ssp-cinema-player', 'student library uses the cinematic media player');
