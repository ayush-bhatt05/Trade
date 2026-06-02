(function() {
    var config = window.TradeApp || {};
    var csrf = document.querySelector('meta[name="csrf-token"]');
    var favoriteTimers = new Map();
    var channel = 'BroadcastChannel' in window ? new BroadcastChannel('trade-marketplace') : null;

    function token() {
        return csrf ? csrf.getAttribute('content') : '';
    }

    function redirectToLogin() {
        window.location.href = config.loginUrl || '/login';
    }

    function toast(message, type) {
        var stack = document.querySelector('[data-toast-stack]');
        if (!stack || !message) return;

        var el = document.createElement('div');
        el.className = 'trade-toast ' + (type || 'success');
        el.setAttribute('role', 'status');
        el.innerHTML = '<span class="trade-toast-icon"><i class="fa ' + (type === 'error' ? 'fa-exclamation-circle' : 'fa-check-circle') + '"></i></span><span>' + escapeHtml(message) + '</span>';
        stack.appendChild(el);

        requestAnimationFrame(function() {
            el.classList.add('show');
        });

        window.setTimeout(function() {
            el.classList.remove('show');
            window.setTimeout(function() { el.remove(); }, 220);
        }, 3200);
    }

    function escapeHtml(value) {
        return String(value).replace(/[&<>"']/g, function(char) {
            return {
                '&': '&amp;',
                '<': '&lt;',
                '>': '&gt;',
                '"': '&quot;',
                "'": '&#039;'
            }[char];
        });
    }

    function post(url, data) {
        var body = new URLSearchParams(data || {});
        body.set('_csrf', token());

        return fetch(url, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded;charset=UTF-8',
                'X-CSRF-TOKEN': token(),
                'Accept': 'application/json'
            },
            body: body.toString(),
            credentials: 'same-origin'
        }).then(function(response) {
            return response.json().catch(function() {
                return {};
            }).then(function(payload) {
                if (!response.ok) {
                    payload.status = response.status;
                    throw payload;
                }

                return payload;
            });
        });
    }

    function setFavoriteState(adId, liked, count) {
        document.querySelectorAll('[data-favorite-button][data-ad-id="' + adId + '"]').forEach(function(button) {
            button.classList.toggle('active', liked);
            button.setAttribute('aria-pressed', liked ? 'true' : 'false');
            button.setAttribute('title', liked ? 'Remove from favorites' : 'Save to favorites');

            var icon = button.querySelector('i');
            if (icon) icon.className = liked ? 'fa fa-heart' : 'fa fa-heart-o';
        });

        document.querySelectorAll('[data-favorite-count][data-ad-id="' + adId + '"]').forEach(function(node) {
            node.textContent = String(count || 0);
        });
    }

    function handleFavoriteClick(event) {
        var button = event.currentTarget;
        var adId = button.getAttribute('data-ad-id');
        if (!adId) return;

        event.preventDefault();
        event.stopPropagation();

        if (!config.isAuthenticated) {
            redirectToLogin();
            return;
        }

        if (button.dataset.pending === '1') return;

        window.clearTimeout(favoriteTimers.get(adId));
        favoriteTimers.set(adId, window.setTimeout(function() {
            var liked = button.getAttribute('aria-pressed') === 'true';
            var currentCountNode = document.querySelector('[data-favorite-count][data-ad-id="' + adId + '"]');
            var currentCount = currentCountNode ? parseInt(currentCountNode.textContent || '0', 10) : 0;
            var optimisticCount = Math.max(0, currentCount + (liked ? -1 : 1));

            button.dataset.pending = '1';
            button.classList.add('is-loading', 'pop');
            setFavoriteState(adId, !liked, optimisticCount);

            post(config.endpoints.favorite, { ad_id: adId })
                .then(function(payload) {
                    setFavoriteState(adId, !!payload.liked, payload.count);
                    if (!payload.liked) {
                        document.querySelectorAll('[data-favorite-card][data-ad-id="' + adId + '"]').forEach(function(card) {
                            card.classList.add('favorite-card-removing');
                            window.setTimeout(function() { card.remove(); }, 220);
                        });
                    }
                    toast(payload.message || (payload.liked ? 'Added to Favorites' : 'Removed from Favorites'));
                    if (channel) channel.postMessage({ type: 'favorite', adId: adId, liked: !!payload.liked, count: payload.count });
                })
                .catch(function(error) {
                    setFavoriteState(adId, liked, currentCount);
                    if (error.status === 401 && error.login_url) {
                        window.location.href = error.login_url;
                        return;
                    }
                    toast(error.message || 'Could not update favorites. Try again.', 'error');
                })
                .finally(function() {
                    button.dataset.pending = '0';
                    window.setTimeout(function() { button.classList.remove('is-loading', 'pop'); }, 260);
                });
        }, 180));
    }

    function initFavorites() {
        document.querySelectorAll('[data-favorite-button]').forEach(function(button) {
            button.addEventListener('click', handleFavoriteClick);
        });

        if (channel) {
            channel.onmessage = function(event) {
                if (event.data && event.data.type === 'favorite') {
                    setFavoriteState(event.data.adId, event.data.liked, event.data.count);
                }
            };
        }
    }

    function initShare() {
        document.querySelectorAll('[data-share-listing]').forEach(function(button) {
            button.addEventListener('click', function() {
                var title = button.getAttribute('data-share-title') || document.title;
                var url = button.getAttribute('data-share-url') || window.location.href;

                if (navigator.share && window.matchMedia('(max-width: 768px)').matches) {
                    navigator.share({ title: title, url: url }).catch(function() {});
                    return;
                }

                navigator.clipboard.writeText(url).then(function() {
                    toast('Link copied successfully');
                }).catch(function() {
                    var temp = document.createElement('input');
                    temp.value = url;
                    document.body.appendChild(temp);
                    temp.select();
                    document.execCommand('copy');
                    temp.remove();
                    toast('Link copied successfully');
                });
            });
        });
    }

    function openModal(modal) {
        if (!modal) return;
        modal.classList.add('open');
        modal.setAttribute('aria-hidden', 'false');
        var focusable = modal.querySelector('button, [href], input, select, textarea');
        if (focusable) focusable.focus();
        document.body.classList.add('modal-lock');
    }

    function closeModal(modal) {
        if (!modal) return;
        modal.classList.remove('open');
        modal.setAttribute('aria-hidden', 'true');
        document.body.classList.remove('modal-lock');
    }

    function initModals() {
        document.querySelectorAll('[data-modal-close]').forEach(function(button) {
            button.addEventListener('click', function() {
                closeModal(button.closest('[data-modal]'));
            });
        });

        document.querySelectorAll('[data-modal]').forEach(function(modal) {
            modal.addEventListener('click', function(event) {
                if (event.target === modal) closeModal(modal);
            });
        });

        document.addEventListener('keydown', function(event) {
            if (event.key === 'Escape') {
                document.querySelectorAll('[data-modal].open').forEach(closeModal);
            }
        });
    }

    function initPhoneReveal() {
        var button = document.querySelector('[data-phone-reveal]');
        if (!button) return;

        button.addEventListener('click', function() {
            if (!config.isAuthenticated) {
                redirectToLogin();
                return;
            }

            if (button.getAttribute('data-premium') !== '1') {
                openModal(document.getElementById('premiumModal'));
                return;
            }

            button.classList.add('btn-loading');
            post(config.endpoints.phone, { ad_id: button.getAttribute('data-ad-id') })
                .then(function(payload) {
                    button.classList.remove('btn-contact-phone');
                    button.classList.add('btn-premium-unlocked');
                    button.innerHTML = '<i class="fa fa-phone"></i> ' + escapeHtml(payload.phone || 'Phone unavailable');
                    toast(payload.message || 'Phone number unlocked');
                })
                .catch(function(error) {
                    if (error.status === 402) {
                        var preview = document.querySelector('[data-masked-phone]');
                        if (preview && error.masked_phone) preview.textContent = error.masked_phone;
                        openModal(document.getElementById('premiumModal'));
                        return;
                    }
                    if (error.status === 401 && error.login_url) {
                        window.location.href = error.login_url;
                        return;
                    }
                    toast(error.message || 'Could not reveal phone number.', 'error');
                })
                .finally(function() {
                    button.classList.remove('btn-loading');
                });
        });
    }

    function initReport() {
        var openButton = document.querySelector('[data-report-open]');
        var modal = document.getElementById('reportModal');
        var form = document.querySelector('[data-report-form]');
        if (!openButton || !modal || !form) return;

        openButton.addEventListener('click', function() {
            if (!config.isAuthenticated) {
                redirectToLogin();
                return;
            }

            openModal(modal);
        });

        form.addEventListener('submit', function(event) {
            event.preventDefault();
            var submit = form.querySelector('[type="submit"]');
            var formData = new FormData(form);
            var payload = {};
            formData.forEach(function(value, key) {
                payload[key] = value;
            });

            if (submit) submit.classList.add('btn-loading');

            post(config.endpoints.report, payload)
                .then(function(response) {
                    closeModal(modal);
                    form.reset();
                    toast(response.message || 'Report submitted successfully');
                })
                .catch(function(error) {
                    if (error.status === 401 && error.login_url) {
                        window.location.href = error.login_url;
                        return;
                    }
                    toast(error.message || 'Could not submit report. Try again.', 'error');
                })
                .finally(function() {
                    if (submit) submit.classList.remove('btn-loading');
                });
        });
    }

    document.addEventListener('DOMContentLoaded', function() {
        initFavorites();
        initShare();
        initModals();
        initPhoneReveal();
        initReport();
    });
})();
