document.addEventListener('DOMContentLoaded', () => {
    const notifToggle = document.querySelector('.notif-toggle');
    const notifDropdown = document.querySelector('.notif-dropdown');
    
    if (!notifToggle || !notifDropdown) return;

    // Create badge element
    const badge = document.createElement('span');
    badge.className = 'notif-badge';
    badge.style.display = 'none';
    
    // The toggle icon might be inside a relative container.
    // Ensure the parent is position: relative
    notifToggle.parentElement.style.position = 'relative';
    notifToggle.parentElement.appendChild(badge);

    const fetchNotifications = async () => {
        try {
            const res = await fetch('/api/get_notif.php');
            const data = await res.json();
            
            if (data.status === 'success') {
                updateUI(data.unread_count, data.data);
            }
        } catch(e) {
            console.error('Error fetching notifications:', e);
        }
    };

    const updateUI = (unreadCount, notifs) => {
        // Update badge
        if (unreadCount > 0) {
            badge.style.display = 'flex';
            badge.innerText = unreadCount > 9 ? '9+' : unreadCount;
        } else {
            badge.style.display = 'none';
        }

        // Update dropdown content
        let html = '<h4 style="font-size: 0.95rem; margin-bottom: 10px; padding-bottom: 8px; border-bottom: 1px solid var(--border-color); color: var(--text-primary); display:flex; justify-content:space-between; align-items: center;">Notifikasi <span style="font-size:0.75rem; color:var(--primary-color); cursor:pointer;" id="markAllRead">Tandai semua dibaca</span></h4>';
        
        if (notifs.length === 0) {
            html += '<div style="font-size: 0.85rem; color: var(--text-secondary); text-align: center; padding: 10px 0;">Belum ada pemberitahuan baru.</div>';
        } else {
            html += '<div style="max-height: 350px; overflow-y: auto; display: flex; flex-direction: column; gap: 8px; padding-right: 5px;" class="custom-scroll">';
            notifs.forEach(n => {
                const isReadStyle = n.is_read == 1 ? 'opacity: 0.7;' : 'background: var(--bg-color); font-weight: 500;';
                const dot = n.is_read == 0 ? '<div style="min-width:8px; height:8px; border-radius:50%; background:var(--danger-color); margin-top:4px;"></div>' : '';
                
                // Format date relative or simple
                const dateObj = new Date(n.created_at);
                const dateStr = dateObj.toLocaleDateString('id-ID', {day:'numeric', month:'short', hour:'2-digit', minute:'2-digit'});

                html += `
                    <a href="${n.link_url}" class="notif-item" data-id="${n.id}" style="display: flex; gap: 10px; padding: 10px; border-radius: 8px; text-decoration: none; color: var(--text-primary); transition: background 0.2s; ${isReadStyle}">
                        ${dot}
                        <div style="flex:1;">
                            <div style="font-size: 0.85rem;">${n.pesan}</div>
                            <div style="font-size: 0.7rem; color: var(--text-secondary); margin-top: 4px;">${dateStr}</div>
                        </div>
                    </a>
                `;
            });
            html += '</div>';
        }
        
        notifDropdown.innerHTML = html;

        // Attach event listener for mark all read
        const btnMarkAll = document.getElementById('markAllRead');
        if (btnMarkAll) {
            btnMarkAll.addEventListener('click', async (e) => {
                e.stopPropagation();
                await fetch('/api/read_notif.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                    body: 'action=read_all'
                });
                fetchNotifications();
            });
        }

        // Attach event listeners for individual items
        const items = notifDropdown.querySelectorAll('.notif-item');
        items.forEach(item => {
            item.addEventListener('click', async (e) => {
                // If it's a link, let it navigate, but we send the fetch request first
                const id = item.getAttribute('data-id');
                // send read request asynchronously without waiting
                fetch('/api/read_notif.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                    body: 'id=' + id
                });
            });
        });
    };

    // Toggle dropdown
    notifToggle.addEventListener('click', (e) => {
        e.stopPropagation();
        const isShowing = notifDropdown.style.display === 'block';
        
        // Hide all other dropdowns if any
        document.querySelectorAll('.notif-dropdown').forEach(el => el.style.display = 'none');
        
        if (!isShowing) {
            notifDropdown.style.display = 'block';
        }
    });

    // Close when clicking outside
    document.addEventListener('click', (e) => {
        if (!notifDropdown.contains(e.target) && e.target !== notifToggle) {
            notifDropdown.style.display = 'none';
        }
    });

    // Fetch initially
    fetchNotifications();

    // Poll every 10 seconds
    setInterval(fetchNotifications, 10000);
});
