// Handles bell toggle, dropdown positioning, item click -> modal (decodes base64 content)

document.addEventListener('DOMContentLoaded', function () {
    const toggle = document.getElementById('notifToggle');
    const dropdown = document.getElementById('notifDropdown');
    const modal = document.getElementById('notifModal');
    const modalTitle = document.getElementById('notifModalTitle');
    const modalContent = document.getElementById('notifModalContent');
    const modalClose = document.getElementById('notifModalClose');
    const badge = document.querySelector('.notif-badge');

    if (!toggle || !dropdown || !modal) return;

    // Read/unread state stored in localStorage under key 'notif_read_ids'
    const STORAGE_KEY = 'notif_read_ids';
    function loadReadSet() {
        try {
            const raw = localStorage.getItem(STORAGE_KEY);
            return raw ? JSON.parse(raw) : {};
        } catch (e) {
            return {};
        }
    }
    function saveReadSet(set) {
        try { localStorage.setItem(STORAGE_KEY, JSON.stringify(set)); } catch (e) {}
    }

    const readSet = loadReadSet();

    function isReadKey(type, id) {
        return type + '-' + id;
    }

    function markItemReadEl(el) {
        el.classList.add('notif-read');
        const key = isReadKey(el.dataset.type, el.dataset.id);
        readSet[key] = true;
        saveReadSet(readSet);
        updateBadge();
    }

    function updateBadge() {
        // compute unread count from rendered items
        const items = Array.from(document.querySelectorAll('.notif-item'));
        let unread = 0;
        items.forEach(function(it){
            const key = isReadKey(it.dataset.type, it.dataset.id);
            if (!readSet[key]) unread++;
        });
        if (badge) {
            if (unread > 0) {
                badge.textContent = unread;
                badge.style.display = '';
            } else {
                badge.style.display = 'none';
            }
        }
    }

    function showDropdown() {
        dropdown.style.display = 'block';
        toggle.setAttribute('aria-expanded', 'true');
        adjustDropdown();
    }
    function hideDropdown() {
        dropdown.style.display = 'none';
        toggle.setAttribute('aria-expanded', 'false');
    }

    toggle.addEventListener('click', function (e) {
        e.stopPropagation();
        if (dropdown.style.display === 'block') hideDropdown(); else showDropdown();
    });

    // click outside closes dropdown
    document.addEventListener('click', function (e) {
        if (!dropdown.contains(e.target) && e.target !== toggle) hideDropdown();
    });

    // item clicks -> show modal with full detail (content is base64 encoded)
    document.querySelectorAll('.notif-item').forEach(function (el) {
        // mark read visually if stored
        const key = isReadKey(el.dataset.type, el.dataset.id);
        if (readSet[key]) el.classList.add('notif-read');

        el.addEventListener('click', function (evt) {
            evt.preventDefault();
            const title = el.dataset.title || '';
            const encoded = el.dataset.content || '';
            let content = '';
            try {
                content = encoded ? atob(encoded) : '';
            } catch (err) {
                content = '';
            }
            // mark as read and update badge BEFORE opening modal
            markItemReadEl(el);

            // insert content (preserve newlines)
            modalTitle.textContent = title;
            modalContent.innerHTML = content.replace(/\n/g, '<br>');
            modal.style.display = 'block';
            hideDropdown();
        });
    });

    // update badge on load
    updateBadge();

    modalClose.addEventListener('click', function () {
        modal.style.display = 'none';
    });

    // ESC closes modal
    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape') {
            if (modal.style.display === 'block') modal.style.display = 'none';
            if (dropdown.style.display === 'block') hideDropdown();
        }
    });

    // reposition dropdown and align its right edge with the toggle's right edge when possible
    function adjustDropdown() {
        const rect = toggle.getBoundingClientRect();
        const ddRect = dropdown.getBoundingClientRect();

        // prefer aligning dropdown right edge with toggle right edge
        let left = rect.right - ddRect.width;
        if (left < 8) left = 8; // don't overflow left
        if (left + ddRect.width > window.innerWidth - 8) {
            left = Math.max(8, window.innerWidth - ddRect.width - 8);
        }

        // prefer opening below the toggle; if not enough space, open above
        let top = rect.bottom + 8;
        if (top + ddRect.height > window.innerHeight - 8) {
            top = rect.top - ddRect.height - 8;
            if (top < 8) top = 8; // fallback
        }

        dropdown.style.left = Math.round(left) + 'px';
        dropdown.style.top = Math.round(top) + 'px';
    }

    window.addEventListener('resize', function () {
        if (dropdown.style.display === 'block') adjustDropdown();
    });
    window.addEventListener('scroll', function () {
        if (dropdown.style.display === 'block') adjustDropdown();
    }, true);
});
