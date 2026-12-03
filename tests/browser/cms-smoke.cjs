const assert = require('node:assert/strict');
const path = require('node:path');
const { chromium } = require('playwright');

const baseUrl = process.env.BASE_URL || 'http://localhost:3000';
const logoPath = path.resolve(__dirname, '../../public/assets/images/smartstudypro-logo.png');

(async () => {
  const browser = await chromium.launch({ headless: true });
  const page = await browser.newPage({ viewport: { width: 1440, height: 960 } });
  const pageErrors = [];
  const consoleErrors = [];
  page.on('console', message => { if (message.type() === 'error') consoleErrors.push(message.text()); });
  page.on('pageerror', error => pageErrors.push(error.message));

  try {
    const scriptAsset = await page.request.get(baseUrl + '/assets/js/app.js');
    const styleAsset = await page.request.get(baseUrl + '/assets/css/admin-workspace.css');
    assert.equal(scriptAsset.status(), 200, 'development router must serve JavaScript assets');
    assert.equal(styleAsset.status(), 200, 'development router must serve stylesheet assets');

    await page.goto(baseUrl + '/login', { waitUntil: 'domcontentloaded' });
    await page.locator('input[name="email"]').fill('cms-browser@example.com');
    await page.locator('input[name="password"]').fill('test-password-123');
    await page.locator('form[action="/login"] button[type="submit"]').click();
    await page.waitForURL(url => url.pathname === '/admin', { timeout: 15000 });

    await page.goto(baseUrl + '/admin/media');
    await page.locator('[data-media-upload-form] input[name="files[]"]').setInputFiles([logoPath, logoPath]);
    await page.locator('[data-media-upload-form] button[type="submit"]').click();
    await page.waitForURL(url => url.pathname === '/admin/media');
    await page.getByText('smartstudypro-logo.png', { exact: true }).first().waitFor({ timeout: 10000 });
    assert.equal(await page.getByText('smartstudypro-logo.png', { exact: true }).count(), 2, 'bulk upload should create both media items');
    const firstMediaCard = page.locator('.ssp-admin-media-card').first();
    const stableMediaUrl = await firstMediaCard.locator('img').getAttribute('src');
    await firstMediaCard.locator('form[action$="/replace"] input[name="file"]').setInputFiles(logoPath);
    await firstMediaCard.locator('form[action$="/replace"] button[type="submit"]').click();
    await page.waitForURL(url => url.pathname === '/admin/media');
    assert.equal(await page.locator('.ssp-admin-media-card').first().locator('img').getAttribute('src'), stableMediaUrl, 'replacement must preserve the media reference used by pages');

    await page.goto(baseUrl + '/admin/pages');
    await page.locator('form[action="/admin/pages"] input[name="title"]').fill('Browser Builder QA');
    await page.locator('form[action="/admin/pages"] input[name="slug"]').fill('browser-builder-qa');
    await page.locator('form[action="/admin/pages"] input[name="template"][value="course"]').check();
    await page.locator('form[action="/admin/pages"] button[type="submit"]').click();
    await page.waitForURL(/\/admin\/pages\/\d+$/);
    const pageId = new URL(page.url()).pathname.split('/').pop();
    assert.equal(await page.locator('.ssp-admin-page-builder-aside [data-preview-stage]').count(), 1, 'the live canvas should sit beside the block editor');

    await page.setViewportSize({ width: 390, height: 844 });
    assert.equal(await page.locator('.ssp-admin-page-builder-aside').evaluate(element => getComputedStyle(element).order), '-1', 'mobile layout should prioritize the preview canvas');
    await page.setViewportSize({ width: 1440, height: 960 });

    await page.locator('[data-preview-width="tablet"]').click();
    assert.equal(await page.locator('[data-preview-stage]').getAttribute('data-viewport'), 'tablet', 'tablet preview button should update the canvas; browser errors: ' + pageErrors.concat(consoleErrors).join(' | '));
    await page.locator('[data-preview-width="mobile"]').click();
    assert.equal(await page.locator('[data-preview-stage]').getAttribute('data-viewport'), 'mobile');
    await page.frameLocator('[data-preview-stage] iframe').locator('.preview-banner').waitFor({ timeout: 15000 });
    await page.waitForFunction(() => {
      const frame = document.querySelector('[data-preview-stage] iframe');
      return !!(frame && frame.contentDocument && frame.contentDocument.documentElement.getAttribute('data-cms-editor-bound') === 'true');
    }, null, { timeout: 15000 });

    const draftFrame = page.frameLocator('[data-preview-stage] iframe');
    const canvasHeading = draftFrame.locator('[data-cms-editable][data-cms-field="heading"]').first();
    const canvasBlockId = await canvasHeading.evaluate(element => element.closest('[data-cms-block-id]')?.getAttribute('data-cms-block-id') || '');
    assert.ok(canvasBlockId, 'editable preview text must belong to a CMS block');
    const textEditorBlock = page.locator('[data-sortable-block][data-block-id="' + canvasBlockId + '"]');
    assert.equal(await textEditorBlock.count(), 1, 'editable preview text must map to exactly one editor block');
    await canvasHeading.click();
    await page.waitForFunction(id => !!document.querySelector('[data-sortable-block][data-block-id="' + id + '"]')?.open, canvasBlockId, { timeout: 5000 });
    assert.equal(await textEditorBlock.evaluate(element => element.open), true, 'clicking canvas text should open its matching block editor');
    await canvasHeading.dblclick();
    assert.equal(await canvasHeading.evaluate(element => element.isContentEditable), true, 'double-clicking canvas text should enable inline editing');
    const contentHeading = textEditorBlock.locator('[name="c[heading]"]');
    await contentHeading.fill('A browser-edited learning promise');
    await textEditorBlock.locator('[data-autosave-status]').filter({ hasText: 'Saved' }).waitFor({ timeout: 15000 });
    assert.equal(await contentHeading.inputValue(), 'A browser-edited learning promise');

    const heroEditorBlock = page.locator('[data-sortable-block][data-block-type="hero"]').first();
    if (!(await heroEditorBlock.evaluate(element => element.open))) await heroEditorBlock.locator('summary').click();
    await heroEditorBlock.locator('[data-media-picker-open]').first().click();
    await page.locator('[data-media-picker]').waitFor({ state: 'visible' });
    const heroImageSearchResponse = page.waitForResponse(response => response.url().includes('/admin/media/search') && response.status() === 200);
    await page.locator('[data-media-picker-search]').fill('smartstudypro-logo');
    await heroImageSearchResponse;
    await page.locator('[data-media-picker-item][data-media-name="smartstudypro-logo.png"]').first().click();
    await heroEditorBlock.locator('[data-autosave-status]').filter({ hasText: 'Saved' }).waitFor({ timeout: 15000 });
    await page.waitForFunction(() => {
      const frame = document.querySelector('[data-preview-stage] iframe');
      return !!(frame && frame.contentDocument && frame.contentDocument.querySelector('.hero-m-bg'));
    }, null, { timeout: 15000 });
    await heroEditorBlock.locator('[data-position-value="right bottom"]').click();
    assert.equal(await heroEditorBlock.locator('[data-position-value-input]').inputValue(), 'right bottom');
    await heroEditorBlock.locator('[data-autosave-status]').filter({ hasText: 'Saved' }).waitFor({ timeout: 15000 });
    const zoomField = heroEditorBlock.locator('[data-range-value]');
    await zoomField.evaluate(input => { input.value = '125'; input.dispatchEvent(new Event('input', {bubbles:true})); input.dispatchEvent(new Event('change', {bubbles:true})); });
    await heroEditorBlock.locator('[data-autosave-status]').filter({ hasText: 'Saved' }).waitFor({ timeout: 15000 });
    await page.waitForFunction(() => {
      const frame = document.querySelector('[data-preview-stage] iframe');
      const image = frame && frame.contentDocument && frame.contentDocument.querySelector('.hero-m-bg');
      return !!image && image.style.objectPosition === 'right bottom' && image.style.transform === 'scale(1.25)';
    }, null, { timeout: 15000 });
    assert.equal(await draftFrame.locator('.hero-m-bg').evaluate(image => image.style.objectPosition), 'right bottom');

    await heroEditorBlock.locator('[name="c[section_background]"]').selectOption('soft');
    await heroEditorBlock.locator('[data-autosave-status]').filter({ hasText: 'Saved' }).waitFor({ timeout: 15000 });
    await page.waitForFunction(() => {
      const frame = document.querySelector('[data-preview-stage] iframe');
      const block = frame && frame.contentDocument && frame.contentDocument.querySelector('[data-cms-block-type="hero"]');
      return !!block && block.classList.contains('ssp-cms-layout-bg-soft');
    }, null, { timeout: 15000 });

    await heroEditorBlock.locator('[name="c[mobile_section_width]"]').selectOption('full');
    await heroEditorBlock.locator('[name="c[mobile_section_spacing]"]').selectOption('compact');
    await heroEditorBlock.locator('[name="c[mobile_section_alignment]"]').selectOption('center');
    await heroEditorBlock.locator('[name="c[mobile_section_visibility]"]').selectOption('hide');
    await heroEditorBlock.locator('[data-autosave-status]').filter({ hasText: 'Saved' }).waitFor({ timeout: 15000 });
    await page.locator('[data-preview-width="mobile"]').click();
    await page.waitForFunction(() => {
      const frame = document.querySelector('[data-preview-stage] iframe');
      const block = frame && frame.contentDocument && frame.contentDocument.querySelector('[data-cms-block-type="hero"]');
      return !!block && frame.contentDocument.documentElement.clientWidth <= 650 && block.classList.contains('ssp-cms-layout-mobile-width-full') && getComputedStyle(block).display === 'none';
    }, null, { timeout: 15000 });
    await page.locator('[data-preview-width="desktop"]').click();
    await page.waitForFunction(() => {
      const frame = document.querySelector('[data-preview-stage] iframe');
      const block = frame && frame.contentDocument && frame.contentDocument.querySelector('[data-cms-block-type="hero"]');
      return !!block && frame.contentDocument.documentElement.clientWidth > 650 && getComputedStyle(block).display !== 'none';
    }, null, { timeout: 15000 });
    await page.waitForFunction(() => {
      const frame = document.querySelector('[data-preview-stage] iframe');
      return !!(frame && frame.contentDocument && frame.contentDocument.documentElement.getAttribute('data-cms-editor-bound') === 'true');
    }, null, { timeout: 15000 });

    const primaryLabel = draftFrame.locator('[data-cms-editable][data-cms-field="primary_label"]');
    const primaryLabelBlockId = await primaryLabel.evaluate(element => element.closest('[data-cms-block-id]')?.getAttribute('data-cms-block-id') || '');
    const primaryLabelEditorBlock = page.locator('[data-sortable-block][data-block-id="' + primaryLabelBlockId + '"]');
    assert.equal(await primaryLabelEditorBlock.count(), 1, 'canvas button text must map to its own editor block');
    assert.equal(await primaryLabelEditorBlock.locator('[name="c[primary_label]"]').count(), 1, 'button label must have a matching editable form field');
    await page.waitForFunction(() => {
      const frame = document.querySelector('[data-preview-stage] iframe');
      const label = frame && frame.contentDocument && frame.contentDocument.querySelector('[data-cms-field="primary_label"]');
      return !!label && label.getAttribute('data-cms-inline-ready') === 'true';
    }, null, { timeout: 15000 });
    await primaryLabel.dblclick();
    assert.equal(await primaryLabel.evaluate(element => element.isContentEditable), true, 'button labels support inline editing');
    await primaryLabel.fill('Explore learning');
    await page.locator('[data-preview-status]').click();
    await primaryLabelEditorBlock.locator('[data-autosave-status]').filter({ hasText: 'Saved' }).waitFor({ timeout: 15000 });
    assert.equal(await draftFrame.locator('.hero-m-actions a').first().innerText(), 'Explore learning');

    await page.locator('[data-block-search]').fill('statistics');
    const statsChoice = page.locator('[data-cms-block-choice][data-block-type="stats"]');
    await statsChoice.waitFor({ state: 'visible' });
    await statsChoice.locator('button[type="submit"]').click();
    await page.waitForURL(url => url.pathname === '/admin/pages/' + pageId);

    await draftFrame.locator('[data-cms-image-edit="image"]').click();
    await page.locator('[data-media-picker]').waitFor({ state: 'visible' });
    const searchResponse = page.waitForResponse(response => response.url().includes('/admin/media/search') && response.status() === 200);
    await page.locator('[data-media-picker-search]').fill('smartstudypro-logo');
    await searchResponse;
    const logoChoice = page.locator('[data-media-picker-item][data-media-name="smartstudypro-logo.png"]').first();
    await logoChoice.waitFor({ state: 'visible', timeout: 10000 });
    await logoChoice.click();
    await page.locator('[data-media-picker]').waitFor({ state: 'hidden' });
    await page.waitForFunction(() => {
      const select = document.querySelector('[data-media-select]');
      return !!select && !!select.value;
    });
    await page.locator('[data-autosave-status]').first().filter({ hasText: 'Saved' }).waitFor({ timeout: 15000 });

    await page.locator('[data-block-search]').fill('gallery');
    const galleryChoice = page.locator('[data-cms-block-choice][data-block-type="gallery"]');
    await galleryChoice.waitFor({ state: 'visible' });
    await galleryChoice.locator('button[type="submit"]').click();
    await page.waitForURL(url => url.pathname === '/admin/pages/' + pageId);
    const galleryBlock = page.locator('[data-sortable-block]').last();
    await galleryBlock.locator('summary').click();
    await galleryBlock.locator('[data-media-picker-open]').first().click();
    await page.locator('[data-media-picker]').waitFor({ state: 'visible' });
    const gallerySearchResponse = page.waitForResponse(response => response.url().includes('/admin/media/search') && response.status() === 200);
    await page.locator('[data-media-picker-search]').fill('smartstudypro-logo');
    await gallerySearchResponse;
    await page.locator('[data-media-picker-item][data-media-name="smartstudypro-logo.png"]').first().click();
    await galleryBlock.locator('[name="c[items][0][alt]"]').fill('SmartStudyPro brand mark');
    await galleryBlock.locator('[data-autosave-status]').filter({ hasText: 'Saved' }).waitFor({ timeout: 15000 });
    await draftFrame.locator('.ssp-cms-gallery-item img').waitFor({ timeout: 15000 });
    await draftFrame.locator('.ssp-cms-gallery-item [data-cms-image-edit="image"]').click();
    await page.locator('[data-media-picker]').waitFor({ state: 'visible' });
    assert.ok(await galleryBlock.locator('[name="c[items][0][image]"]').inputValue(), 'gallery canvas image control must target the correct item field');
    await page.locator('[data-media-picker-close]').click();

    const undo = page.locator('[data-cms-history-action="undo"]');
    await undo.waitFor({ state: 'visible' });
    assert.equal(await undo.isDisabled(), false);
    await Promise.all([page.waitForNavigation({ waitUntil: 'domcontentloaded' }), undo.click()]);
    const redo = page.locator('[data-cms-history-action="redo"]');
    await redo.waitFor({ state: 'visible' });
    assert.equal(await redo.isDisabled(), false);
    await Promise.all([page.waitForNavigation({ waitUntil: 'domcontentloaded' }), redo.click()]);

    const orderBefore = await page.locator('[data-sortable-block]').evaluateAll(blocks => blocks.map(block => block.getAttribute('data-block-id')));
    await page.evaluate(() => {
      const list = document.querySelector('[data-sortable-list]');
      const blocks = list ? list.querySelectorAll('[data-sortable-block]') : [];
      if (blocks.length < 2) return;
      const handle = blocks[0].querySelector('.ssp-admin-drag-handle');
      const transfer = new DataTransfer();
      handle.dispatchEvent(new DragEvent('dragstart', { bubbles: true, dataTransfer: transfer }));
      list.insertBefore(blocks[0], blocks[1].nextSibling);
      list.dispatchEvent(new DragEvent('drop', { bubbles: true, dataTransfer: transfer }));
    });
    await page.locator('[data-preview-status]').filter({ hasText: 'Order saved' }).waitFor({ timeout: 10000 });
    const orderAfter = await page.locator('[data-sortable-block]').evaluateAll(blocks => blocks.map(block => block.getAttribute('data-block-id')));
    assert.notDeepEqual(orderAfter, orderBefore, 'drag reorder should change the persisted section order');

    await page.locator('form[action="/admin/pages/' + pageId + '/publish"] button[type="submit"]').click();
    await page.waitForURL(new RegExp('/admin/pages/' + pageId + '$'));
    await page.goto(baseUrl + '/browser-builder-qa');
    await page.getByRole('heading', { name: 'A browser-edited learning promise' }).waitFor({ timeout: 10000 });

    await page.goto(baseUrl + '/admin/storefront');
    await page.locator('[data-storefront-preview-stage]').scrollIntoViewIfNeeded();
    const storefrontFrame = page.frameLocator('[data-storefront-preview-stage] iframe');
    await storefrontFrame.locator('[data-storefront-section="results"]').waitFor({ timeout: 15000 });
    await page.locator('[data-storefront-copy-input="catalogue_heading"]').fill('Unsaved catalogue preview headline');
    await page.waitForFunction(() => {
      const frame = document.querySelector('[data-storefront-preview-stage] iframe');
      const heading = frame && frame.contentDocument && frame.contentDocument.querySelector('[data-storefront-copy="catalogue_heading"]');
      return !!heading && heading.textContent === 'Unsaved catalogue preview headline';
    }, null, { timeout: 10000 });
    await page.locator('[data-layout-editor][data-storefront-layout="catalogue"] [data-layout-up]').last().click();
    await page.waitForFunction(() => {
      const frame = document.querySelector('[data-storefront-preview-stage] iframe');
      const container = frame && frame.contentDocument && frame.contentDocument.querySelector('.ssp-catalogue-layout');
      return !!container && container.querySelector('[data-storefront-section]')?.getAttribute('data-storefront-section') === 'results';
    }, null, { timeout: 10000 });
    const filtersRow = page.locator('[data-storefront-layout="catalogue"] [data-layout-row]').filter({ hasText: 'Search and filters' });
    await filtersRow.locator('input[type="checkbox"]').uncheck();
    await page.waitForFunction(() => {
      const frame = document.querySelector('[data-storefront-preview-stage] iframe');
      const filters = frame && frame.contentDocument && frame.contentDocument.querySelector('[data-storefront-section="filters"]');
      return !!filters && filters.hidden;
    }, null, { timeout: 10000 });
    await page.locator('[data-storefront-preview-page]').filter({ hasText: 'Product detail' }).click();
    await storefrontFrame.locator('[data-storefront-copy="product_description_heading"]').waitFor({ timeout: 15000 });
    await page.locator('[data-storefront-copy-input="product_description_heading"]').fill('Unsaved product detail heading');
    await page.waitForFunction(() => {
      const frame = document.querySelector('[data-storefront-preview-stage] iframe');
      const heading = frame && frame.contentDocument && frame.contentDocument.querySelector('[data-storefront-copy="product_description_heading"]');
      return !!heading && heading.textContent === 'Unsaved product detail heading';
    }, null, { timeout: 10000 });
    await page.goto(baseUrl + '/products');
    await page.getByRole('heading', { name: 'Books and materials for your next lesson' }).waitFor({ timeout: 10000 });
    await page.locator('.ssp-catalogue-filters').waitFor({ state: 'visible' });

    assert.deepEqual(pageErrors.concat(consoleErrors), [], 'CMS browser flow must not emit browser errors');
    process.stdout.write('CMS browser acceptance passed: upload, page creation, responsive draft preview, section insertion, canvas text and image editing, image search, autosave, undo/redo and publishing.\n');
  } finally {
    await browser.close();
  }
})().catch(error => {
  process.stderr.write((error && error.stack) ? error.stack + '\n' : String(error) + '\n');
  process.exit(1);
});
