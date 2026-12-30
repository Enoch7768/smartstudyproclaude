
(function() {
    const canvas = document.getElementById('canvas');
    const sidebar = document.getElementById('property-sidebar');
    const builderState = JSON.parse(document.getElementById('builder-state').textContent);

    // 1. Component Library (The "Block Adder")
    const componentLibrary = ['text', 'heading', 'button', 'image', 'spacer', 'grid'];
    const libraryMenu = document.createElement('div');
    libraryMenu.className = 'library-menu';
    libraryMenu.innerHTML = '<h3>Add Block</h3>' + componentLibrary.map(type => `<button class="add-btn" data-type="${type}">+${type.toUpperCase()}</button>`).join('');
    document.body.appendChild(libraryMenu);
    
    // 2. Media Picker Integration
    const openMediaLibrary = (inputEl) => {
        // Shopify-like: Open actual media library modal
        window.open('/admin/media', 'MediaLibrary', 'width=800,height=600');
        window.onmessage = (e) => { if(e.data.url) inputEl.value = e.data.url; inputEl.dispatchEvent(new Event('input')); };
    };

    // 3. Finalized Rendering Logic
    const renderSidebar = (node, el) => {
        sidebar.innerHTML = '<h3>${node.type.toUpperCase()}</h3>';
        Object.entries(node.props).forEach(([key, value]) => {
            const wrapper = document.createElement('div');
            wrapper.className = 'prop-field';
            let inputHtml = `<input type="text" value="${value}" data-key="${key}">`;
            if (key === 'src') {
                inputHtml = `<button class="media-btn">Pick Image</button><input type="hidden" value="${value}" data-key="${key}">`;
            }
            wrapper.innerHTML = `<label>${key}</label>${inputHtml}`;
            
            // Add Media Picker listener
            if (key === 'src') {
                wrapper.querySelector('.media-btn').onclick = () => openMediaLibrary(wrapper.querySelector('input'));
            }
            // ... (save listeners)
            sidebar.appendChild(wrapper);
        });
    };

    // Add Block Logic
    libraryMenu.addEventListener('click', (e) => {
        if (!e.target.classList.contains('add-btn')) return;
        const type = e.target.dataset.type;
        const newNode = { type: type, props: { text: 'New ' + type } };
        // ... (Append to canvas and save)
    });
})();
