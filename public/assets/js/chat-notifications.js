(function() {
    var app = window.TradeApp || {};
    var endpoint = app.endpoints && app.endpoints.chatUnread;
    var badge = document.querySelector('[data-nav-chat-badge]');
    var timer = null;

    if (!app.isAuthenticated || !endpoint || !badge) return;

    function setBadge(total) {
        total = Math.max(0, Number(total || 0));
        if (total <= 0) {
            badge.hidden = true;
            badge.textContent = '0';
            return;
        }

        badge.hidden = false;
        badge.textContent = total > 99 ? '99+' : String(total);
    }

    function refresh() {
        if (document.hidden) return;

        fetch(endpoint, {
            headers: {'Accept': 'application/json'},
            credentials: 'same-origin'
        })
            .then(function(response) {
                if (!response.ok) throw new Error('Unread refresh failed');
                return response.json();
            })
            .then(function(payload) {
                setBadge(payload.total_unread || 0);
            })
            .catch(function() {});
    }

    window.TradeChatNotifications = {
        refresh: refresh,
        setUnread: setBadge
    };

    window.addEventListener('trade-chat-unread-change', function(event) {
        setBadge(event.detail && event.detail.totalUnread);
    });

    document.addEventListener('visibilitychange', function() {
        if (!document.hidden) refresh();
    });

    timer = window.setInterval(refresh, 15000);
    window.setTimeout(refresh, 1500);

    window.addEventListener('beforeunload', function() {
        window.clearInterval(timer);
    });
})();
