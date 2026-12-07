<?php

T::group('Visual builder Phase 3: editor shell and access');
T::fresh();
make_user('builder-phase3-admin@example.com', 'Builder Admin', 'admin');
$admin = new Client();
$admin->login('builder-phase3-admin@example.com');
$admin->post('/admin/pages', ['title' => 'Visual Workspace', 'slug' => 'visual-workspace']);
$pageId = (int) db()->value("SELECT id FROM pages WHERE slug = 'visual-workspace'");
T::ok($pageId > 0, 'visual editor test page is created');
$editor = $admin->get('/admin/builder/pages/' . $pageId);
T::eq($editor->status, 200, 'administrator can open the visual editor');
T::ok(str_contains($editor->body, 'data-builder-editor'), 'editor shell exposes its application root');
T::ok(str_contains($editor->body, 'data-canvas'), 'editor includes a same-origin canvas iframe');
T::ok(str_contains($editor->body, 'data-layer-tree'), 'editor includes a nested layers panel');
T::ok(str_contains($editor->body, 'builder-editor.js'), 'editor loads its vanilla JavaScript module');
T::ok(str_contains($editor->body, 'data-builder-undo'), 'editor exposes undo and redo controls');
T::ok(str_contains($editor->body, 'data-editor-inspector'), 'editor exposes the contextual property inspector');
T::ok(str_contains($editor->body, 'Design your page'), 'editor presents visual design controls instead of a developer inspector');
T::ok(str_contains($editor->body, 'data-panel="inspector">✦<small>Design</small>'), 'editor names the visual design panel for administrators');
T::ok(str_contains($editor->body, 'double-click text to edit it'), 'editor explains direct on-canvas text editing');
T::ok(str_contains($editor->body, 'draggable="true"'), 'add palette elements can be dragged onto the canvas');
T::ok(str_contains($editor->body, 'Open visual editor') === false, 'editor route is separate from the legacy page form');
$student = new Client();
make_user('builder-phase3-student@example.com', 'Builder Student');
$student->login('builder-phase3-student@example.com');
T::eq($student->get('/admin/builder/pages/' . $pageId)->status, 403, 'students cannot open the visual editor');
