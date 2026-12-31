/**
 * Hejazer Kafela Admin JavaScript
 *
 * Vanilla JS only, no external dependencies, no jQuery.
 * Scoped under IIFE with window.pothikAdmin.
 */
(function () {
    'use strict';

    window.pothikAdmin = window.pothikAdmin || {};
    var config = window.pothikAdmin;
    var i18n = config.i18n || {};
    var moneyCfg = config.money || {};
    function pkGroup(digits, cfg) {
        cfg = cfg || {};
        var sep = typeof cfg.sep === 'string' ? cfg.sep : ',';
        var lakh = cfg.group ? cfg.group === 'lakh' : true;
        digits = String(digits).replace(/\D/g, '');
        if (digits.length > 3) {
            var tail = digits.slice(-3);
            var head = digits.slice(0, -3).replace(lakh ? /\B(?=(\d{2})+(?!\d))/g : /\B(?=(\d{3})+(?!\d))/g, sep);
            digits = head + sep + tail;
        }
        return digits;
    }
    // Whole amount as 0-9 digits: Bangla, Arabic and Persian digits count, the part after the decimal mark does not.
    function pkDigits(value) {
        var mark = moneyCfg.sep === '.' ? ',' : '.';
        return String(value == null ? '' : value)
            .replace(/[\u09E6-\u09EF]/g, function (d) { return String(d.charCodeAt(0) - 0x09E6); })
            .replace(/[\u0660-\u0669]/g, function (d) { return String(d.charCodeAt(0) - 0x0660); })
            .replace(/[\u06F0-\u06F9]/g, function (d) { return String(d.charCodeAt(0) - 0x06F0); })
            .split(mark)[0]
            .replace(/\D/g, '');
    }
    function pkMoney(amount, cfg) {
        cfg = cfg || {};
        var symbol = typeof cfg.symbol === 'string' ? cfg.symbol : '৳';
        var digits = pkGroup(Math.abs(parseInt(amount, 10) || 0), cfg);
        return cfg.after ? digits + ' ' + symbol.trim() : symbol + digits;
    }

    function teamData() {
        var node = document.getElementById('pkTeamData');
        if (!node) {
            return {};
        }
        if (node._pkTeam) {
            return node._pkTeam;
        }
        try {
            node._pkTeam = JSON.parse(node.textContent || '{}');
        } catch (err) {
            node._pkTeam = {};
        }
        if (!node._pkLive) {
            node._pkLive = node._pkTeam.matrix || {};
        }
        return node._pkTeam;
    }

    function teamLive() {
        teamData();
        var node = document.getElementById('pkTeamData');
        return node && node._pkLive ? node._pkLive : {};
    }

    window.pothikTeamTab = function (name) {
        var tabs = document.getElementById('tmTabs');
        if (tabs) {
            tabs.querySelectorAll('[data-t]').forEach(function (button) {
                button.classList.toggle('on', button.getAttribute('data-t') === name);
            });
        }
        document.querySelectorAll('[data-tp]').forEach(function (pane) {
            var on = pane.getAttribute('data-tp') === name;
            pane.hidden = !on;
            if (on) {
                pane.style.removeProperty('display');
            }
        });
        if (name === 'preview') {
            window.pothikTeamPaint();
        }
    };

    window.pothikTeamAdd = function () {
        var drawer = document.getElementById('inv');
        var bg = document.getElementById('invBg');
        var action = document.getElementById('invAction');
        var userId = document.getElementById('invUserId');
        var mode = document.getElementById('invMode');
        if (action) {
            action.value = 'pothik_pro_add_member';
        }
        if (userId) {
            userId.value = '';
        }
        if (mode) {
            mode.hidden = false;
        }
        window.pothikTeamMode('existing');
        var title = document.getElementById('invTitle');
        var add = document.getElementById('tmAdd');
        if (title && add) {
            title.textContent = add.textContent.replace(/\s+/g, ' ').trim();
        }
        if (drawer) {
            drawer.hidden = false;
            drawer.classList.add('show');
        }
        if (bg) {
            bg.hidden = false;
            bg.classList.add('show');
        }
    };

    window.pothikTeamClose = function () {
        var drawer = document.getElementById('inv');
        var bg = document.getElementById('invBg');
        if (drawer) {
            drawer.classList.remove('show');
        }
        if (bg) {
            bg.classList.remove('show');
        }
    };

    window.pothikTeamMode = function (next) {
        var action = document.getElementById('invAction');
        document.querySelectorAll('#invMode [data-m]').forEach(function (button) {
            button.classList.toggle('on', button.getAttribute('data-m') === next);
        });
        document.querySelectorAll('[data-im]').forEach(function (block) {
            block.hidden = block.getAttribute('data-im') !== next;
        });
        if (action && action.value !== 'pothik_pro_set_groups') {
            action.value = next === 'new' ? 'pothik_pro_invite' : 'pothik_pro_add_member';
        }
    };

    window.pothikTeamLevel = function (button) {
        var wrap = button.closest('.lvl');
        if (!wrap || wrap.classList.contains('lock')) {
            return;
        }
        wrap.querySelectorAll('button').forEach(function (one) {
            one.classList.toggle('on', one === button);
        });
        var input = wrap.querySelector('input');
        if (input) {
            input.value = button.getAttribute('data-v') || 'none';
            input.dispatchEvent(new Event('change', { bubbles: true }));
        }
        var parts = (wrap.getAttribute('data-lvl') || '').split(':');
        var live = teamLive();
        if (parts[0] && parts[1]) {
            live[parts[0]] = live[parts[0]] || {};
            live[parts[0]][parts[1]] = button.getAttribute('data-v') || 'none';
            window.pothikTeamPaint();
        }
    };

    window.pothikTeamPreview = function (button) {
        var seg = document.getElementById('pvSeg');
        if (seg) {
            seg.querySelectorAll('[data-pv]').forEach(function (one) {
                one.classList.toggle('on', one === button);
            });
        }
        window.pothikTeamPaint();
    };

    window.pothikTeamPaint = function () {
        var data = teamData();
        var live = teamLive();
        var current = document.querySelector('#pvSeg [data-pv].on');
        var role = current ? current.getAttribute('data-pv') : 'staff';
        var side = document.getElementById('pvSide');
        var note = document.getElementById('pvNote');
        if (!side || !note) {
            return;
        }
        function level(area) {
            if (role === 'manager') {
                return 'edit';
            }
            if (area === 'team') {
                return 'none';
            }
            return (live[role] && live[role][area]) || 'none';
        }
        var phrases = data.phrases || {};
        var html = '<div class="h"><span class="mark"><svg class="i sm" aria-hidden="true"><use href="#i-pin"/></svg></span><div><b>Hejazer Kafela</b><small>' + (phrases.desk || 'Umrah desk') + '</small></div></div>';
        var group = '';
        var buckets = { edit: [], view: [], none: [] };
        (data.nav || []).forEach(function (item) {
            var lv = item.area ? level(item.area) : 'edit';
            if (item.editOnly && lv !== 'edit') {
                lv = 'none';
            }
            if (item.group !== group) {
                group = item.group;
                html += '<div class="g">' + group + '</div>';
            }
            html += '<span class="pv-row' + (lv === 'none' ? ' hid' : '') + '"><svg class="i sm" aria-hidden="true"><use href="#' + (item.icon || 'i-spark') + '"/></svg><span>' + item.label + '</span>';
            if (lv === 'view') {
                html += '<em>' + (phrases.view || 'VIEW') + '</em>';
            }
            html += '</span>';
            if (item.area && buckets[lv] && buckets[lv].indexOf(item.label) === -1 && !item.editOnly) {
                buckets[lv].push(item.label);
            }
        });
        side.innerHTML = html;
        function list(items) {
            return items.length ? items.map(function (item) {
                return '<li>' + item + '</li>';
            }).join('') : '<li>—</li>';
        }
        note.innerHTML = '<b>' + (phrases.change || 'Can change') + '</b><ul>' + list(buckets.edit) + '</ul>'
            + '<b>' + (phrases.read || 'Read-only') + '</b><ul>' + list(buckets.view) + '</ul>'
            + '<b>' + (phrases.hidden || 'Hidden') + '</b><ul>' + list(buckets.none) + '</ul>'
            + '<ul><li>' + (phrases.rule1 || '') + '</li><li>' + (phrases.rule2 || '') + '</li></ul>';
    };

    window.pothikTeamSearch = function (value) {
        var q = String(value || '').toLowerCase();
        document.querySelectorAll('#tmBody tr').forEach(function (row) {
            var hay = (row.getAttribute('data-name') || '') + ' ' + (row.getAttribute('data-email') || '');
            row.hidden = q !== '' && hay.indexOf(q) === -1;
        });
    };

    window.pothikTeamGroups = function (box) {
        var groups = document.getElementById('invGroups');
        if (groups) {
            groups.hidden = box.checked;
        }
    };

    window.pothikTeamEdit = function (button) {
        var drawer = document.getElementById('inv');
        var bg = document.getElementById('invBg');
        var action = document.getElementById('invAction');
        var userId = document.getElementById('invUserId');
        var form = document.getElementById('invForm');
        var allBox = document.getElementById('invAll');
        var groups = document.getElementById('invGroups');
        if (action) {
            action.value = 'pothik_pro_set_groups';
        }
        if (userId) {
            userId.value = button.getAttribute('data-edit') || '';
        }
        var role = button.getAttribute('data-role') || 'staff';
        var radio = form ? form.querySelector('input[name="role"][value="' + role + '"]') : null;
        if (radio) {
            radio.checked = true;
        }
        var all = button.getAttribute('data-all') === '1';
        if (allBox) {
            allBox.checked = all;
        }
        if (groups) {
            groups.hidden = all;
            var ids = (button.getAttribute('data-ids') || '').split(',');
            groups.querySelectorAll('input').forEach(function (box) {
                box.checked = ids.indexOf(box.value) !== -1;
            });
        }
        var title = document.getElementById('invTitle');
        if (title) {
            title.textContent = button.getAttribute('data-name') || '';
        }
        var mode = document.getElementById('invMode');
        if (mode) {
            mode.hidden = true;
        }
        document.querySelectorAll('[data-im]').forEach(function (block) {
            block.hidden = true;
        });
        var ok = document.querySelector('#invOk span');
        var data = teamData();
        if (ok && data.phrases) {
            ok.textContent = data.phrases.save || 'Save';
        }
        if (drawer) {
            drawer.hidden = false;
            drawer.classList.add('show');
        }
        if (bg) {
            bg.hidden = false;
            bg.classList.add('show');
        }
    };

    function teamClickNode(event) {
        var path = event.composedPath ? event.composedPath() : [];
        var node = path.length ? path[0] : event.target;
        if (node && node.nodeType !== 1) {
            node = node.parentElement;
        }
        return node && node.closest ? node : null;
    }

    function teamApplyUrl(href) {
        var url = new URL(href, window.location.href);
        var tab = url.searchParams.get('tab') || 'people';
        if (tab !== 'roles' && tab !== 'preview') {
            tab = 'people';
        }
        var seg = document.getElementById('pvSeg');
        var as = url.searchParams.get('as') || 'staff';
        if (seg) {
            seg.querySelectorAll('[data-pv]').forEach(function (one) {
                one.classList.toggle('on', one.getAttribute('data-pv') === as);
            });
        }
        window.pothikTeamTab(tab);
        var drawer = document.getElementById('inv');
        if (url.searchParams.get('open') === '1') {
            if (!drawer || !drawer.classList.contains('show')) {
                window.pothikTeamAdd();
            }
            window.pothikTeamMode(url.searchParams.get('mode') === 'new' ? 'new' : 'existing');
        } else {
            window.pothikTeamClose();
        }
    }

    document.addEventListener('click', function (event) {
        if (event.button !== 0 || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) {
            return;
        }
        var node = teamClickNode(event);
        if (!node) {
            return;
        }
        var link = node.closest('#tmTabs a[data-t], a[data-role-card], #tmAdd, #invClose, #invCancel, #invBg, #invMode a[data-m], #pvSeg a[data-pv]');
        if (!link || !link.getAttribute('href')) {
            return;
        }
        event.preventDefault();
        event.stopPropagation();
        teamApplyUrl(link.href);
        var next = new URL(link.href, window.location.href);
        if (next.search !== window.location.search) {
            window.history.pushState({ pothik: true }, '', next.href);
            softSearch = next.search;
        }
    }, true);

    /* =========================================================
       0. SCREEN LIFECYCLE
       Screens are swapped without a reload (see SOFT NAVIGATION).
       Listeners / timers a screen adds on document or window go
       through these helpers so they end with that screen.
       ========================================================= */

    var pageCtl = new AbortController();
    var pageTimers = [];
    var pageGuards = [];

    function pageOn(target, type, fn, opts) {
        var o = (opts && typeof opts === 'object') ? Object.assign({}, opts) : { capture: !!opts };
        o.signal = pageCtl.signal;
        target.addEventListener(type, fn, o);
    }

    function pageInterval(fn, ms) {
        var id = setInterval(fn, ms);
        pageTimers.push(id);
        return id;
    }

    // A screen with its own unsaved-changes flag registers it here.
    function pageGuard(isDirty) {
        pageGuards.push(isDirty);
    }

    function endPage() {
        pageCtl.abort();
        pageCtl = new AbortController();
        pageTimers.forEach(clearInterval);
        pageTimers = [];
        pageGuards = [];
    }

    /* =========================================================
       1. TOAST NOTIFICATIONS
       ========================================================= */

    function getToastContainer() {
        var container = document.getElementById('toasts') || document.querySelector('.pk-toasts');
        if (!container) {
            container = document.createElement('div');
            container.id = 'toasts';
            container.className = 'pk-toasts toasts';
            container.setAttribute('aria-live', 'polite');
            document.body.appendChild(container);
        }
        return container;
    }

        window.pothikAdmin.toast = function (msg, undo) {
            toast(msg, undo);
        };

        function toast(msg, undo) {
        if (!msg) {
            return;
        }
        var container = getToastContainer();
        var t = document.createElement('div');
        t.className = 'pk-toast toast';
        t.setAttribute('role', 'alert');

        var iconSpan = document.createElement('span');
        iconSpan.className = 't-ico';
        iconSpan.innerHTML = '<svg class="i sm" aria-hidden="true"><use href="#i-check"/></svg>';

        var textSpan = document.createElement('span');
        textSpan.textContent = msg;

        t.appendChild(iconSpan);
        t.appendChild(textSpan);

        if (typeof undo === 'function') {
            var b = document.createElement('button');
            b.type = 'button';
            b.textContent = i18n.undo || 'Undo';
            b.onclick = function () {
                undo();
                t.remove();
            };
            t.appendChild(b);
        }

        container.appendChild(t);
        var timer = setTimeout(function () {
            if (t.parentNode) {
                t.style.transition = 'opacity 0.25s, transform 0.25s';
                t.style.opacity = '0';
                t.style.transform = 'translateY(8px)';
                setTimeout(function () {
                    t.remove();
                }, 260);
            }
        }, 3600);

        t.addEventListener('mouseenter', function () {
            clearTimeout(timer);
        });
        t.addEventListener('mouseleave', function () {
            timer = setTimeout(function () {
                if (t.parentNode) {
                    t.remove();
                }
            }, 1800);
        });
    }

    config.toast = toast;

    /* Read flash notices generated by PHP */
    function readFlashes() {
        document.querySelectorAll('[data-pk-flash]').forEach(function (el) {
            var msg = el.getAttribute('data-pk-flash');
            if (msg) {
                toast(msg);
            }
            el.remove();
        });
    }

    /* =========================================================
       2. APP BAR STICKY STATE
       ========================================================= */

    function checkAppbar() {
        var appbar = document.getElementById('appbar') || document.querySelector('.pk-appbar');
        if (appbar) {
            appbar.classList.toggle('is-stuck', window.scrollY > 10);
        }
    }

    window.addEventListener('scroll', checkAppbar, { passive: true });

    /* =========================================================
       3. COUNT-UP ANIMATION & METERS
       ========================================================= */

    function animateCount(el) {
        if (el.__counted) {
            return;
        }
        el.__counted = true;

        var target = parseFloat(el.getAttribute('data-pk-count') || el.getAttribute('data-count') || '0');
        var isMoney = el.hasAttribute('data-pk-money') || el.hasAttribute('data-money');
        var suffix = el.getAttribute('data-pk-suffix') || el.getAttribute('data-suffix') || '';
        var startTs = null;
        var duration = 900;

        function step(ts) {
            startTs = startTs || ts;
            var progress = Math.min(1, (ts - startTs) / duration);
            var eased = 1 - Math.pow(1 - progress, 3);
            var currentVal = Math.round(target * eased);

            el.textContent = (isMoney ? money(currentVal) : currentVal) + suffix;

            if (progress < 1) {
                requestAnimationFrame(step);
            } else {
                el.textContent = (isMoney ? money(target) : target) + suffix;
            }
        }

        requestAnimationFrame(step);
    }

    function initMeters() {
        document.querySelectorAll('.meter i[data-pk-w], .meter i[data-w], .pk-meter i[data-pk-w], .pk-meter i[data-w]').forEach(function (i) {
            var width = i.getAttribute('data-pk-w') || i.getAttribute('data-w') || '0';
            i.style.width = width + '%';
        });
    }

    function initCounts() {
        if ('IntersectionObserver' in window) {
            var observer = new IntersectionObserver(function (entries) {
                entries.forEach(function (entry) {
                    if (entry.isIntersecting) {
                        animateCount(entry.target);
                        observer.unobserve(entry.target);
                    }
                });
            }, { threshold: 0.1 });

            document.querySelectorAll('[data-pk-count], [data-count]').forEach(function (el) {
                observer.observe(el);
            });
        } else {
            document.querySelectorAll('[data-pk-count], [data-count]').forEach(function (el) {
                animateCount(el);
            });
        }

        setTimeout(initMeters, 60);
    }

    config.countUp = initCounts;

    /* =========================================================
       4. COMMAND PALETTE (Ctrl/Cmd+K)
       ========================================================= */

    var cmdkBg = null;
    var cmdkIn = null;
    var cmdkList = null;
    var cmdkIndex = 0;
    var cmdkItems = [];
    var lastActiveElement = null;
    var searchTimer = null;

    var adminBase = (config.i18n && config.i18n.adminUrl) || 'admin.php';

    var DEFAULT_COMMANDS = [
        { g: i18n.goTo || 'Go to', l: i18n.desk || 'Desk', url: adminBase + '?page=pothik' },
        { g: i18n.goTo || 'Go to', l: i18n.packages || 'Packages', url: adminBase + '?page=pothik-package' },
        { g: i18n.goTo || 'Go to', l: i18n.inquiries || 'Inquiries', url: adminBase + '?page=pothik-inquiries' },
        { g: i18n.goTo || 'Go to', l: i18n.receipt || 'Receipt', url: adminBase + '?page=pothik-receipt' },
        { g: i18n.goTo || 'Go to', l: i18n.analytics || 'Analytics', url: adminBase + '?page=pothik-analytics' },
        { g: i18n.goTo || 'Go to', l: i18n.settings || 'Settings', url: adminBase + '?page=pothik-settings' },
        { g: i18n.actions || 'Actions', l: i18n.newPackage || 'New package', action: 'new_package' },
        { g: i18n.actions || 'Actions', l: i18n.exportCsv || 'Export inquiries CSV', action: 'export_csv' },
        { g: i18n.actions || 'Actions', l: i18n.copyCatalog || 'Copy [hejazer_kafela_catalog]', action: 'copy_catalog' }
    ];

    function ensureCmdkElements() {
        cmdkBg = document.getElementById('cmdk') || document.querySelector('.pk-cmdk-bg');
        if (cmdkBg) {
            cmdkIn = cmdkBg.querySelector('#cmdkIn');
            cmdkList = cmdkBg.querySelector('#cmdkList');
        }
    }

    function renderCmdkList() {
        if (!cmdkList) {
            return;
        }
        var query = (cmdkIn && cmdkIn.value ? cmdkIn.value : '').toLowerCase().trim();

        var filtered = DEFAULT_COMMANDS.filter(function (c) {
            return !query || c.l.toLowerCase().indexOf(query) !== -1;
        });

        cmdkItems = filtered.concat(cmdkRemotePilgrims || []);
        if (cmdkIndex >= cmdkItems.length) {
            cmdkIndex = Math.max(0, cmdkItems.length - 1);
        }

        var currentGroup = '';
        var html = '';

        if (!cmdkItems.length) {
            cmdkList.innerHTML = '<li class="grp">' + (i18n.noResults || 'No results') + '</li>';
            return;
        }

        cmdkItems.forEach(function (it, idx) {
            if (it.g !== currentGroup) {
                currentGroup = it.g;
                html += '<li class="grp">' + escapeHtml(currentGroup) + '</li>';
            }
            var isAct = (idx === cmdkIndex) ? ' act' : '';
            var iconHtml = it.isPilgrim
                ? '<svg class="i sm"><use href="#i-users"/></svg>'
                : (it.g === (i18n.actions || 'Actions')
                    ? '<svg class="i sm"><use href="#i-spark"/></svg>'
                    : '<svg class="i sm"><use href="#i-arrow"/></svg>');

            html += '<li data-ci="' + idx + '" class="' + isAct + '">' +
                iconHtml +
                '<span>' + escapeHtml(it.l) + '</span>' +
                (idx === cmdkIndex ? '<small>↵</small>' : '') +
                '</li>';
        });

        cmdkList.innerHTML = html;
    }

    var cmdkRemotePilgrims = [];

    function fetchPilgrims(query) {
        if (!config.ajax || !config.nonce || query.length < 2) {
            cmdkRemotePilgrims = [];
            renderCmdkList();
            return;
        }

        var url = config.ajax + '?action=pothik_search_inquiries&nonce=' + encodeURIComponent(config.nonce) + '&q=' + encodeURIComponent(query);
        fetch(url)
            .then(function (res) { return res.json(); })
            .then(function (json) {
                if (json && json.success && Array.isArray(json.data)) {
                    cmdkRemotePilgrims = json.data.map(function (p) {
                        return {
                            g: i18n.pilgrims || 'Pilgrims',
                            l: p.name + ' · ' + p.phone + (p.city ? ' · ' + p.city : ''),
                            url: p.url,
                            isPilgrim: true
                        };
                    });
                } else {
                    cmdkRemotePilgrims = [];
                }
                renderCmdkList();
            })
            .catch(function () {
                cmdkRemotePilgrims = [];
                renderCmdkList();
            });
    }

    function openCmdk() {
        ensureCmdkElements();
        if (!cmdkBg) {
            return;
        }
        lastActiveElement = document.activeElement;
        cmdkBg.hidden = false;
        cmdkRemotePilgrims = [];
        cmdkIndex = 0;
        if (cmdkIn) {
            cmdkIn.value = '';
            cmdkIn.focus();
        }
        renderCmdkList();
    }

    function closeCmdk() {
        if (cmdkBg) {
            cmdkBg.hidden = true;
        }
        if (lastActiveElement && typeof lastActiveElement.focus === 'function') {
            lastActiveElement.focus();
        }
    }

    function runCmdk(item) {
        if (!item) {
            return;
        }
        closeCmdk();

        if (item.url) {
            var target = softUrl(item.url);
            if (target) {
                softGo(target, true);
            } else {
                window.location.href = item.url;
            }
            return;
        }

        if (item.action === 'new_package') {
            var f1 = document.getElementById('pk-cmdk-new-pkg') || document.querySelector('form[action*="pothik_new_package"]');
            if (f1) {
                f1.submit();
            }
            return;
        }

        if (item.action === 'export_csv') {
            var f2 = document.getElementById('pk-cmdk-export-csv') || document.querySelector('form[action*="pothik_export_inquiries"]');
            if (f2) {
                f2.submit();
                toast(i18n.csvDownloaded || 'CSV export started');
            }
            return;
        }

        if (item.action === 'copy_catalog') {
            copyText('[hejazer_kafela_catalog]').then(function () {
                toast(i18n.catalogCopied || 'Copied [hejazer_kafela_catalog]');
            });
            return;
        }
    }

    document.addEventListener('click', function (e) {
        var trigger = e.target.closest('[data-pk-cmdk], [data-cmdk]');
        if (trigger) {
            e.preventDefault();
            openCmdk();
            return;
        }

        if (cmdkBg && !cmdkBg.hidden) {
            if (e.target === cmdkBg) {
                closeCmdk();
                return;
            }
            var li = e.target.closest('li[data-ci]');
            if (li) {
                var idx = parseInt(li.getAttribute('data-ci'), 10);
                if (cmdkItems[idx]) {
                    runCmdk(cmdkItems[idx]);
                }
            }
        }
    });

    document.addEventListener('keydown', function (e) {
        var k = e.key ? e.key.toLowerCase() : '';

        // Ctrl/Cmd + K
        if ((e.ctrlKey || e.metaKey) && k === 'k') {
            e.preventDefault();
            if (cmdkBg && !cmdkBg.hidden) {
                closeCmdk();
            } else {
                openCmdk();
            }
            return;
        }

        // Palette active key handlers
        if (cmdkBg && !cmdkBg.hidden) {
            if (k === 'escape') {
                e.preventDefault();
                closeCmdk();
                return;
            }
            if (k === 'arrowdown') {
                e.preventDefault();
                cmdkIndex = Math.min(cmdkItems.length - 1, cmdkIndex + 1);
                renderCmdkList();
                scrollCmdkActive();
                return;
            }
            if (k === 'arrowup') {
                e.preventDefault();
                cmdkIndex = Math.max(0, cmdkIndex - 1);
                renderCmdkList();
                scrollCmdkActive();
                return;
            }
            if (k === 'enter') {
                e.preventDefault();
                if (cmdkItems[cmdkIndex]) {
                    runCmdk(cmdkItems[cmdkIndex]);
                }
                return;
            }
        }
    });

    function scrollCmdkActive() {
        if (!cmdkList) {
            return;
        }
        var act = cmdkList.querySelector('li.act');
        if (act && typeof act.scrollIntoView === 'function') {
            act.scrollIntoView({ block: 'nearest' });
        }
    }

    document.addEventListener('input', function (e) {
        if (cmdkIn && e.target === cmdkIn) {
            cmdkIndex = 0;
            renderCmdkList();
            clearTimeout(searchTimer);
            var q = cmdkIn.value.trim();
            if (q.length >= 2) {
                searchTimer = setTimeout(function () {
                    fetchPilgrims(q);
                }, 250);
            } else {
                cmdkRemotePilgrims = [];
                renderCmdkList();
            }
        }
    });

    /* =========================================================
       5. GENERIC COPY TO CLIPBOARD ([data-pk-copy])
       ========================================================= */

    document.addEventListener('click', function (e) {
        var c = e.target.closest('[data-pk-copy], [data-copy]');
        if (!c || c.hasAttribute('data-pk-slip-copy-handled')) {
            return;
        }
        var text = c.getAttribute('data-pk-copy') || c.getAttribute('data-copy');
        if (text) {
            e.preventDefault();
            copyText(text).then(function () {
                toast((i18n.copied || 'Copied') + ': ' + text);
            });
        }
    });

    /* =========================================================
       6. UNSAVED CHANGES SAVE BAR HELPER ([data-pk-dirty])
       ========================================================= */

    var dirtyForms = new Set();

    document.addEventListener('input', function (e) {
        var form = e.target.closest('form[data-pk-dirty]');
        if (form) {
            markFormDirty(form);
        }
    });

    document.addEventListener('change', function (e) {
        var form = e.target.closest('form[data-pk-dirty]');
        if (form) {
            markFormDirty(form);
        }
    });

    function markFormDirty(form) {
        if (!dirtyForms.has(form)) {
            dirtyForms.add(form);
            var savebar = document.getElementById('savebar') || form.querySelector('.pk-savebar') || document.querySelector('.pk-savebar');
            if (savebar) {
                savebar.classList.add('show');
            }
        }
    }

    function clearFormDirty(form) {
        dirtyForms.delete(form);
        var savebar = document.getElementById('savebar') || document.querySelector('.pk-savebar');
        if (savebar && dirtyForms.size === 0) {
            savebar.classList.remove('show');
        }
    }

    // A real save navigates away. Drop the dirty flag first, or the
    // browser asks "Leave site?" on the way out.
    document.addEventListener('submit', function (e) {
        var form = e.target;
        if (!form || !form.hasAttribute || !form.hasAttribute('data-pk-dirty')) {
            return;
        }
        clearFormDirty(form);
    });

    window.addEventListener('beforeunload', function (e) {
        if (dirtyForms.size > 0) {
            var msg = i18n.unsavedChanges || 'You have unsaved changes.';
            e.returnValue = msg;
            return msg;
        }
    });

    // Ctrl/Cmd + S shortcut on dirty forms
    document.addEventListener('keydown', function (e) {
        var k = e.key ? e.key.toLowerCase() : '';
        if ((e.ctrlKey || e.metaKey) && k === 's') {
            if (dirtyForms.size > 0) {
                e.preventDefault();
                var first = dirtyForms.values().next().value;
                if (first) {
                    clearFormDirty(first);
                    first.submit();
                }
            }
        }
    });

    document.addEventListener('click', function (e) {
        var discard = e.target.closest('[data-pk-discard], #discard');
        if (discard) {
            e.preventDefault();
            dirtyForms.clear();
            var savebar = document.getElementById('savebar') || document.querySelector('.pk-savebar');
            if (savebar) {
                savebar.classList.remove('show');
            }
            window.location.reload();
        }
    });

    /* =========================================================
       7. PRESERVED LEGACY HANDLERS (for uninterrupted screens)
       ========================================================= */

    document.addEventListener('input', onFilter);
    document.addEventListener('click', onChips);
    document.addEventListener('input', onReceipt);
    document.addEventListener('change', onReceipt);
    document.addEventListener('submit', onConfirm);
    document.addEventListener('click', onMore);
    document.addEventListener('keydown', onMoreKey);
    document.addEventListener('click', onSlip);
    document.addEventListener('click', onLogoPicker);
    document.addEventListener('click', onLogoRemove);

    window.addEventListener('afterprint', function () {
        document.body.classList.remove('pothik-print-slip');
    });

    function onFilter(event) {
        var input = event.target;
        if (!input || !input.getAttribute || !input.hasAttribute('data-pk-filter')) {
            return;
        }
        var body = document.getElementById(input.getAttribute('data-pk-filter') || '');
        if (!body) {
            return;
        }
        var query = String(input.value || '').trim().toLowerCase();
        var active = document.querySelector('[data-pk-status-filter] button.is-on');
        var status = active ? String(active.getAttribute('data-pk-status') || '') : '';
        var shown = 0;
        body.querySelectorAll('[data-pk-hay]').forEach(function (row) {
            var hay = String(row.getAttribute('data-pk-hay') || '').toLowerCase();
            var rowStatus = String(row.getAttribute('data-pk-status') || '');
            var match = (query === '' || hay.indexOf(query) !== -1) && (status === '' || rowStatus === status);
            row.hidden = !match;
            if (match) {
                shown += 1;
            }
        });
        var empty = document.querySelector('[data-pk-filter-empty]');
        if (empty) {
            empty.hidden = shown !== 0;
        }
    }

    function onChips(event) {
        var button = event.target && event.target.closest ? event.target.closest('[data-pk-status-filter] button') : null;
        if (!button) {
            return;
        }
        var group = button.parentElement;
        if (!group) {
            return;
        }
        group.querySelectorAll('button').forEach(function (item) {
            item.classList.toggle('is-on', item === button);
        });
        var input = document.querySelector('[data-pk-filter]');
        if (input) {
            onFilter({ target: input });
        }
    }

    function onReceipt(event) {
        var node = event.target;
        var form = node && node.closest ? node.closest('[data-pk-receipt]') : null;
        if (!form) {
            return;
        }
        var slip = document.querySelector('[data-pk-slip]');
        if (!slip) {
            return;
        }
        var amount = form.querySelector('[name="amount"]');
        var name = form.querySelector('[name="name"]');
        var trx = form.querySelector('[name="trx"]');
        var channel = form.querySelector('[name="channel"]');
        var date = form.querySelector('[name="date"]');
        var note = form.querySelector('[name="note"]');
        var amountNode = slip.querySelector('[data-pk-slip-amount]');
        var who = slip.querySelector('[data-pk-slip-who]');
        var trxNode = slip.querySelector('[data-pk-slip-trx]');
        var dateNode = slip.querySelector('[data-pk-slip-date]');
        var noteNode = slip.querySelector('[data-pk-slip-note]');
        if (amountNode && amount) {
            amountNode.textContent = money(amount.value);
        }
        if (who && name && channel) {
            var label = channel.options && channel.selectedIndex >= 0 ? channel.options[channel.selectedIndex].text : '';
            who.textContent = [name.value, label].filter(Boolean).join(' · ');
        }
        if (trxNode && trx) {
            trxNode.textContent = trx.value;
        }
        if (dateNode && date) {
            dateNode.textContent = date.value;
        }
        if (noteNode && note) {
            noteNode.textContent = note.value;
        }
    }

    function onSlip(event) {
        var copy = event.target && event.target.closest ? event.target.closest('[data-pk-copy-slip], [data-pk-slip] [data-pk-copy]') : null;
        var printButton = event.target && event.target.closest ? event.target.closest('[data-pk-print]') : null;
        if (copy) {
            var slip = document.querySelector('[data-pk-slip]');
            if (!slip) {
                return;
            }
            var parts = ['[data-pk-slip-amount]', '[data-pk-slip-who]', '[data-pk-slip-trx]', '[data-pk-slip-date]', '[data-pk-slip-note]'].map(function (selector) {
                var node = slip.querySelector(selector);
                return node ? String(node.textContent || '').trim() : '';
            }).filter(Boolean);
            var done = slip.querySelector('[data-pk-copied]');
            copyText(parts.join('\n')).then(function () {
                if (done) {
                    done.hidden = false;
                    window.setTimeout(function () {
                        done.hidden = true;
                    }, 1600);
                }
                toast(i18n.copied || 'Copied receipt details');
            });
        }
        if (printButton) {
            document.body.classList.add('pothik-print-slip');
            window.print();
        }
    }

    // Pictures of a package: the hidden field holds media library ids, comma separated.
    function onPhotos(event) {
        var target = event.target;
        var field = target && target.closest ? target.closest('[data-pk-photos]') : null;
        if (!field) {
            return;
        }
        var input = field.querySelector('input[type="hidden"]');
        var list = field.querySelector('.pk-photo-list');
        function sync() {
            input.value = Array.prototype.map.call(list.children, function (item) { return item.getAttribute('data-id'); }).join(',');
            input.dispatchEvent(new Event('input', { bubbles: true }));
        }
        if (target.closest('.pk-photo-list button')) {
            event.preventDefault();
            target.closest('span[data-id]').remove();
            sync();
            return;
        }
        if (!target.closest('[data-pk-photo-add]') || typeof wp === 'undefined' || !wp.media) {
            return;
        }
        var many = field.getAttribute('data-pk-photos') === 'many';
        var words = (window.pothikAdmin && window.pothikAdmin.i18n) || {};
        var frame = wp.media({
            title: words.choosePhotos || 'Choose pictures',
            button: { text: words.usePhotos || 'Use these' },
            library: { type: 'image' },
            multiple: many ? 'add' : false
        });
        frame.on('select', function () {
            if (!many) {
                list.textContent = '';
            }
            frame.state().get('selection').toJSON().forEach(function (photo) {
                if (list.querySelector('[data-id="' + Number(photo.id) + '"]') || list.children.length >= 8) {
                    return;
                }
                var item = document.createElement('span');
                item.setAttribute('data-id', String(Number(photo.id)));
                var img = document.createElement('img');
                img.src = photo.sizes && photo.sizes.thumbnail ? photo.sizes.thumbnail.url : photo.url;
                img.alt = '';
                var remove = document.createElement('button');
                remove.type = 'button';
                remove.textContent = '×';
                remove.setAttribute('aria-label', words.remove || 'Remove');
                item.appendChild(img);
                item.appendChild(remove);
                list.appendChild(item);
            });
            sync();
        });
        frame.open();
    }
    document.addEventListener('click', onPhotos);

    function onLogoPicker(event) {
        var button = event.target && event.target.closest ? event.target.closest('[data-pk-media-btn]') : null;
        if (!button || typeof wp === 'undefined' || !wp.media) {
            return;
        }
        event.preventDefault();
        var frame = wp.media({
            title: button.getAttribute('data-title') || 'Select Logo',
            button: { text: button.getAttribute('data-select') || 'Use this logo' },
            multiple: false
        });
        frame.on('select', function () {
            var attachment = frame.state().get('selection').first().toJSON();
            var idInput = document.querySelector('[name="logo_id"]');
            var urlInput = document.querySelector('[name="logo_url"]');
            var preview = document.getElementById('pk-logo-preview');
            if (idInput) {
                idInput.value = attachment.id;
            }
            if (urlInput) {
                urlInput.value = attachment.url;
            }
            if (preview) {
                preview.src = attachment.url;
                preview.style.display = 'block';
            }
            var dropCard = button.closest('.drop, .pk-drop');
            if (dropCard) {
                dropCard.classList.add('has-logo');
            }
        });
        frame.open();
    }

    function onLogoRemove(event) {
        var button = event.target && event.target.closest ? event.target.closest('[data-pk-media-remove]') : null;
        if (!button) {
            return;
        }
        event.preventDefault();
        var idInput = document.querySelector('[name="logo_id"]');
        var urlInput = document.querySelector('[name="logo_url"]');
        var preview = document.getElementById('pk-logo-preview');
        if (idInput) {
            idInput.value = '0';
        }
        if (urlInput) {
            urlInput.value = '';
        }
        if (preview) {
            preview.src = '';
            preview.style.display = 'none';
        }
    }

    function copyText(text) {
        if (navigator.clipboard && navigator.clipboard.writeText) {
            return navigator.clipboard.writeText(text);
        }
        return new Promise(function (resolve) {
            var area = document.createElement('textarea');
            area.value = text;
            area.style.position = 'fixed';
            area.style.left = '-9999px';
            document.body.appendChild(area);
            area.select();
            try {
                document.execCommand('copy');
            } catch (err) {}
            area.remove();
            resolve();
        });
    }

    function closeMenus() {
        document.querySelectorAll('[data-pk-more-menu]').forEach(function (menu) {
            menu.hidden = true;
        });
        document.querySelectorAll('[data-pk-more]').forEach(function (button) {
            button.setAttribute('aria-expanded', 'false');
        });
    }

    function onMore(event) {
        var button = event.target.closest ? event.target.closest('[data-pk-more]') : null;
        if (button) {
            event.preventDefault();
            var menu = button.parentElement ? (button.parentElement.querySelector('[data-pk-more-menu]') || button.nextElementSibling) : null;
            var willOpen = menu && menu.hidden;
            closeMenus();
            if (willOpen && menu) {
                menu.hidden = false;
                button.setAttribute('aria-expanded', 'true');
            }
            return;
        }
        if (!event.target.closest || !event.target.closest('[data-pk-more-menu]')) {
            closeMenus();
        }
    }

    function onMoreKey(event) {
        if (event.key === 'Escape') {
            closeMenus();
        }
    }

    function onConfirm(event) {
        var form = event.target;
        if (!form || !form.getAttribute) {
            return;
        }
        var button = event.submitter && event.submitter.getAttribute ? event.submitter : null;
        var message = (button && button.getAttribute('data-pk-confirm')) || form.getAttribute('data-pk-confirm');
        if (message && !window.confirm(message)) {
            event.preventDefault();
        }
    }

    function money(raw) {
        return pkMoney(raw, moneyCfg);
    }


    function escapeHtml(str) {
        var div = document.createElement('div');
        div.textContent = str || '';
        return div.innerHTML;
    }

    /* =========================================================
       8. DESK INTERACTIONS & SEASON COUNTDOWN (Prompt 1)
       ========================================================= */

    function initDesk() {
        var countCard = document.querySelector('.count-card');
        var deskScreen = document.querySelector('[data-screen="desk"]');
        if (!countCard && !deskScreen) {
            return;
        }

        var isReducedMotion = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;

        // 1. Hijri date fallback (Umm al-Qura)
        try {
            var hijriSpan = document.getElementById('hijri');
            var now = new Date();
            if (hijriSpan && (!hijriSpan.textContent || hijriSpan.textContent.indexOf('—') !== -1 || hijriSpan.textContent.trim() === '')) {
                var isBn = document.documentElement.lang === 'bn' || document.body.classList.contains('pothik-bn');
                var loc = isBn ? 'bn-u-ca-islamic-umalqura' : 'en-GB-u-ca-islamic-umalqura';
                var hStr = new Intl.DateTimeFormat(loc, { day: 'numeric', month: 'long', year: 'numeric' }).format(now);
                hijriSpan.textContent = hStr.replace(/\s?AH$/i, '') + (isBn ? ' হিজরি' : ' AH');
            }
        } catch (e) {}

        // 2. Season Countdown Card & Live Ticking Timer
        (function () {
            var parts = function (d, o) {
                try {
                    return new Intl.DateTimeFormat('en-u-ca-islamic-umalqura', o).formatToParts(d).reduce(function (a, p) {
                        a[p.type] = p.value;
                        return a;
                    }, {});
                } catch (err) {
                    return {};
                }
            };

            var nowDate = new Date();
            var currParts = parts(nowDate, { month: 'numeric', day: 'numeric', year: 'numeric' });
            var currMonth = parseInt(currParts.month, 10);
            var currDay = parseInt(currParts.day, 10);

            var findDay = function (m, dd) {
                for (var i = 0; i < 400; i++) {
                    var d = new Date(nowDate.getFullYear(), nowDate.getMonth(), nowDate.getDate() + i, 0, 0, 0);
                    var p = parts(d, { month: 'numeric', day: 'numeric', year: 'numeric' });
                    if (parseInt(p.month, 10) === m && parseInt(p.day, 10) === dd) {
                        return { d: d, y: p.year };
                    }
                }
                return null;
            };

            var T = {
                ram: {
                    f: findDay(9, 1),
                    n: i18n.ramadan || 'Ramadan',
                    tip: i18n.ramadanTip || 'Publish your Ramadan Umrah packages early.'
                },
                hajj: {
                    f: findDay(12, 8),
                    n: i18n.hajj || 'Hajj',
                    tip: i18n.hajjTip || 'Hajj files and visas take time — start collecting passports.'
                }
            };

            var k = 'ram';
            try {
                var savedTab = localStorage.getItem('pothik_season_tab');
                if (savedTab === 'hajj' || savedTab === 'ram') {
                    k = savedTab;
                }
            } catch (err) {}

            var cSeg = document.getElementById('cSeg');
            if (cSeg) {
                cSeg.querySelectorAll('button').forEach(function (btn) {
                    btn.classList.toggle('on', btn.getAttribute('data-k') === k);
                });
            }

            var pad = function (n) { return String(n).padStart(2, '0'); };

            var set = function () {
                var t = T[k];
                if (!t || !t.f) return;
                var cName = document.getElementById('cName');
                var cDate = document.getElementById('cDate');
                var cTip = document.getElementById('cTip');
                var yearClean = String(t.f.y || '').replace(/\D/g, '');

                if (cName) cName.textContent = t.n + (yearClean ? ' ' + yearClean : '');
                if (cDate) {
                    try {
                        cDate.textContent = t.f.d.toLocaleDateString(document.documentElement.lang === 'bn' ? 'bn-BD' : 'en-GB', { day: 'numeric', month: 'long', year: 'numeric' });
                    } catch (err) {
                        cDate.textContent = t.f.d.toDateString();
                    }
                }
                if (cTip) cTip.textContent = t.tip;
                tick();
            };

            function tick() {
                var timer = document.getElementById('timer');
                if (!timer) return;

                // Check special season windows
                if (currMonth === 9) {
                    timer.innerHTML = '<div style="min-width:auto;padding:6px 12px"><b>' + (i18n.ramadanMubarak || 'Ramadan Mubarak 🌙') + '</b></div>';
                    return;
                }
                if (currMonth === 12 && currDay >= 8 && currDay <= 13) {
                    timer.innerHTML = '<div style="min-width:auto;padding:6px 12px"><b>' + (i18n.hajjDays || 'Hajj days 🤍') + '</b></div>';
                    return;
                }

                var t = T[k];
                if (!t || !t.f) return;

                var targetTime = t.f.d.getTime();
                var nowMs = new Date().getTime();
                var ms = Math.max(0, targetTime - nowMs);

                var d = Math.floor(ms / 86400000);
                ms -= d * 86400000;
                var h = Math.floor(ms / 3600000);
                ms -= h * 3600000;
                var m = Math.floor(ms / 60000);
                var s = Math.floor((ms - m * 60000) / 1000);

                var elD = timer.querySelector('[data-t="d"]');
                var elH = timer.querySelector('[data-t="h"]');
                var elM = timer.querySelector('[data-t="m"]');
                var elS = timer.querySelector('[data-t="s"]');

                if (elD) elD.textContent = String(d).padStart(2, '0');
                if (elH) elH.textContent = pad(h);
                if (elM) elM.textContent = pad(m);
                if (elS) elS.textContent = pad(s);
            }

            set();
            pageInterval(tick, 1000);

            if (cSeg) {
                cSeg.addEventListener('click', function (e) {
                    var btn = e.target.closest('button');
                    if (!btn) return;
                    cSeg.querySelectorAll('button').forEach(function (b) {
                        b.classList.toggle('on', b === btn);
                    });
                    k = btn.getAttribute('data-k') || 'ram';
                    try {
                        localStorage.setItem('pothik_season_tab', k);
                    } catch (err) {}
                    set();
                });
            }
        })();

        // 3. Local Makkah Time in [data-tz-time]
        function updateMakkahTime() {
            var timeStr = '';
            try {
                timeStr = new Date().toLocaleTimeString('en-GB', {
                    timeZone: 'Asia/Riyadh',
                    hour: '2-digit',
                    minute: '2-digit'
                });
            } catch (err) {
                timeStr = '—';
            }
            document.querySelectorAll('[data-tz-time]').forEach(function (el) {
                el.textContent = timeStr;
            });
        }
        updateMakkahTime();
        pageInterval(updateMakkahTime, 30000);

        // 4. Skyline Scene Switcher (Makkah & Madinah)
        var scMakkah = document.getElementById('scMakkah');
        var scMadinah = document.getElementById('scMadinah');
        var sceneButtons = document.querySelectorAll('[data-scene]');

        function showScene(sceneName) {
            if (scMakkah && scMadinah) {
                scMakkah.classList.toggle('off', sceneName !== 'Makkah');
                scMadinah.classList.toggle('off', sceneName !== 'Madinah');
            }
            sceneButtons.forEach(function (b) {
                b.classList.toggle('on', b.getAttribute('data-scene') === sceneName);
            });
            try {
                localStorage.setItem('pothik_scene', sceneName);
            } catch (err) {}
        }

        var savedScene = null;
        try {
            savedScene = localStorage.getItem('pothik_scene');
        } catch (err) {}
        if (savedScene === 'Madinah' || savedScene === 'Makkah') {
            showScene(savedScene);
        }

        var autoScene = null;
        if (!isReducedMotion) {
            autoScene = pageInterval(function () {
                if (!scMakkah) return;
                var next = scMakkah.classList.contains('off') ? 'Makkah' : 'Madinah';
                showScene(next);
            }, 9000);
        }

        sceneButtons.forEach(function (btn) {
            btn.addEventListener('click', function () {
                if (autoScene) {
                    clearInterval(autoScene);
                    autoScene = null;
                }
                showScene(btn.getAttribute('data-scene'));
            });
        });

        // 5. Rotating Quote in Notice Strip [data-wait-pill]
        var waitPill = document.querySelector('[data-wait-pill]');
        if (waitPill && !isReducedMotion) {
            var lines = [
                i18n.deskLine1 || "Every reply could be someone's first step towards the Haram.",
                i18n.deskLine2 || "May Allah accept the Umrah of every pilgrim you serve.",
                i18n.deskLine3 || "Serve the guests of Ar-Rahman with ihsan."
            ];
            var lIdx = 0;
            pageInterval(function () {
                waitPill.style.transition = 'opacity 0.5s';
                waitPill.style.opacity = '0';
                setTimeout(function () {
                    lIdx = (lIdx + 1) % lines.length;
                    waitPill.textContent = lines[lIdx];
                    waitPill.style.opacity = '1';
                }, 500);
            }, 7000);
        }
    }

    // 6. Reply Queue AJAX Mark Replied
    document.addEventListener('submit', function (e) {
        var form = e.target.closest('.pk-reply-form');
        if (!form) {
            return;
        }

        var row = form.closest('.q-row');
        if (!row) {
            return;
        }

        if (!config.ajax || !config.nonce) {
            return;
        }

        e.preventDefault();
        var id = form.querySelector('[name="id"]') ? form.querySelector('[name="id"]').value : '';
        var name = row.getAttribute('data-pk-inq-name') || '';
        var checkBtn = form.querySelector('.check-btn');
        if (checkBtn) {
            checkBtn.classList.add('on');
        }

        var formData = new FormData();
        formData.append('action', 'pothik_toggle_reply');
        formData.append('nonce', config.nonce);
        formData.append('id', id);

        fetch(config.ajax, {
            method: 'POST',
            body: formData
        })
            .then(function (res) { return res.json(); })
            .then(function (json) {
                if (json && json.success) {
                    row.classList.add('leaving');
                    setTimeout(function () {
                        row.remove();
                        var queue = document.getElementById('queue');
                        if (queue && !queue.querySelector('.q-row')) {
                            queue.innerHTML = '<li class="pk-empty empty"><div class="em-ico"><svg class="i lg"><use href="#i-check"/></svg></div><b>' + (i18n.allCaughtUp || 'All caught up, alhamdulillah') + '</b><div class="sub">' + (i18n.newInquiriesHere || 'New inquiries will appear here.') + '</div></li>';
                        }
                    }, 350);

                    var newCount = json.data.waiting_count;
                    updateWaitCounts(newCount);

                    toast((name || i18n.inquiry) + ' ' + (i18n.markedReplied || 'marked replied'), function () {
                        var undoData = new FormData();
                        undoData.append('action', 'pothik_toggle_reply');
                        undoData.append('nonce', config.nonce);
                        undoData.append('id', id);
                        fetch(config.ajax, { method: 'POST', body: undoData })
                            .then(function (r) { return r.json(); })
                            .then(function (uJson) {
                                if (uJson && uJson.success) {
                                    updateWaitCounts(uJson.data.waiting_count);
                                    window.location.reload();
                                }
                            });
                    });
                } else {
                    if (checkBtn) checkBtn.classList.remove('on');
                    toast('Error updating inquiry status');
                }
            })
            .catch(function () {
                if (checkBtn) checkBtn.classList.remove('on');
                toast('Network error');
            });
    });

    function updateWaitCounts(count) {
        document.querySelectorAll('[data-pk-wait-count], [data-wait-count]').forEach(function (el) {
            el.textContent = count;
            if (el.hasAttribute('data-pk-count')) {
                el.setAttribute('data-pk-count', count);
            }
        });

        // Update notice strip text & link dynamically
        var noticeP = document.querySelector('.notice p, .pk-notice p');
        var noticeA = document.querySelector('.notice a, .pk-notice a');
        if (noticeP && noticeA) {
            if (count === 1) {
                noticeP.innerHTML = '<b data-wait-count data-pk-wait-count>1</b> ' + (i18n.guestWaiting || 'guest of Allah is waiting for your reply.') + ' <em data-wait-pill>' + (i18n.deskLine1 || "Every reply could be someone's first step towards the Haram.") + '</em>';
                noticeA.href = 'admin.php?page=pothik-inquiries&status=waiting&_pkv=' + encodeURIComponent(config.viewNonce || '');
                noticeA.innerHTML = (i18n.replyNow || 'Reply now') + ' <svg class="i sm"><use href="#i-arrow"/></svg>';
            } else if (count > 1) {
                noticeP.innerHTML = '<b data-wait-count data-pk-wait-count>' + count + '</b> ' + (i18n.guestsWaiting || 'guests of Allah are waiting for your reply.') + ' <em data-wait-pill>' + (i18n.deskLine1 || "Every reply could be someone's first step towards the Haram.") + '</em>';
                noticeA.href = 'admin.php?page=pothik-inquiries&status=waiting&_pkv=' + encodeURIComponent(config.viewNonce || '');
                noticeA.innerHTML = (i18n.replyNow || 'Reply now') + ' <svg class="i sm"><use href="#i-arrow"/></svg>';
            } else {
                noticeP.innerHTML = '<b data-wait-count data-pk-wait-count>0</b> ' + (i18n.guestsWaitingShort || 'guests of Allah waiting.') + ' <em data-wait-pill>' + (i18n.allGuestsAnswered || 'All guests of Allah have been answered. Alhamdulillah.') + '</em>';
                noticeA.href = 'admin.php?page=pothik-inquiries';
                noticeA.innerHTML = (i18n.viewInquiries || 'View inquiries') + ' <svg class="i sm"><use href="#i-arrow"/></svg>';
            }
        }
    }

    // 7. Packages list interactions (search, filter, ajax switch, duplicate, delete)
    function initPackages() {
        var grid = document.getElementById('pkgGrid');
        if (!grid) return;

        var searchInput = document.getElementById('pkgSearch');
        var chipsContainer = document.getElementById('pkgChips');

        function updateCounts() {
            var cards = grid.querySelectorAll('.pkg');
            var total = cards.length;
            var live = 0;
            var draft = 0;
            cards.forEach(function (c) {
                if (c.getAttribute('data-status') === 'live') {
                    live++;
                } else {
                    draft++;
                }
            });
            if (chipsContainer) {
                var allBtn = chipsContainer.querySelector('[data-f=""] b');
                var liveBtn = chipsContainer.querySelector('[data-f="live"] b');
                var draftBtn = chipsContainer.querySelector('[data-f="draft"] b');
                if (allBtn) allBtn.textContent = total;
                if (liveBtn) liveBtn.textContent = live;
                if (draftBtn) draftBtn.textContent = draft;
            }
        }

        function filterCards() {
            var q = (searchInput && searchInput.value || '').toLowerCase().trim();
            var activeChip = chipsContainer ? chipsContainer.querySelector('.chip.on') : null;
            var filter = activeChip ? (activeChip.getAttribute('data-f') || '') : '';

            grid.querySelectorAll('.pkg').forEach(function (card) {
                var status = card.getAttribute('data-status') || '';
                var search = card.getAttribute('data-search') || card.textContent.toLowerCase();
                var matchesSearch = !q || search.indexOf(q) !== -1;
                var matchesFilter = !filter || (filter === status);
                card.style.display = (matchesSearch && matchesFilter) ? '' : 'none';
            });
        }

        if (searchInput) {
            searchInput.addEventListener('input', filterCards);
        }

        if (chipsContainer) {
            chipsContainer.addEventListener('click', function (e) {
                var btn = e.target.closest('.chip');
                if (!btn) return;
                chipsContainer.querySelectorAll('.chip').forEach(function (c) {
                    c.classList.toggle('on', c === btn);
                });
                filterCards();
            });
        }

        // Publish status toggle
        grid.addEventListener('change', function (e) {
            var input = e.target;
            var form = input.closest('.pk-status-form');
            if (!form) return;
            e.preventDefault();

            var card = form.closest('.pkg');
            var id = card ? card.getAttribute('data-id') : '';
            var isChecked = input.checked;

            var fd = new FormData();
            fd.append('action', 'pothik_toggle_package_status_ajax');
            fd.append('nonce', config.nonce);
            fd.append('package_id', id);

            fetch(config.ajax, { method: 'POST', body: fd })
                .then(function (res) { return res.json(); })
                .then(function (json) {
                    if (json && json.success) {
                        var newStatus = json.data.status;
                        var isLive = newStatus === 'published';
                        card.setAttribute('data-status', isLive ? 'live' : 'draft');
                        var pill = card.querySelector('.pkg-cover .pill');
                        if (pill) {
                            pill.className = 'pill pk-pill ' + (isLive ? 'live' : 'draft');
                            pill.textContent = isLive ? (i18n.published || 'Published') : (i18n.draft || 'Draft');
                        }
                        updateCounts();
                        filterCards();
                        toast(isLive ? (i18n.publishedLive || 'Published — live on your site') : (i18n.movedToDraft || 'Moved to draft'));
                    } else {
                        input.checked = !isChecked;
                        toast('Error updating package status');
                    }
                })
                .catch(function () {
                    input.checked = !isChecked;
                    toast('Network error');
                });
        });

        // Duplicate package AJAX
        grid.addEventListener('submit', function (e) {
            var form = e.target.closest('.pk-duplicate-form');
            if (!form) return;
            e.preventDefault();

            var card = form.closest('.pkg');
            var id = card ? card.getAttribute('data-id') : '';

            var fd = new FormData();
            fd.append('action', 'pothik_duplicate_package_ajax');
            fd.append('nonce', config.nonce);
            fd.append('package_id', id);

            fetch(config.ajax, { method: 'POST', body: fd })
                .then(function (res) { return res.json(); })
                .then(function (json) {
                    if (json && json.success && json.data.html) {
                        var temp = document.createElement('div');
                        temp.innerHTML = json.data.html.trim();
                        var newCard = temp.firstElementChild;
                        var addBtn = grid.querySelector('.pkg-add');
                        if (addBtn && addBtn.closest('form')) {
                            grid.insertBefore(newCard, addBtn.closest('form'));
                        } else {
                            grid.appendChild(newCard);
                        }
                        var pop = form.closest('.menu-pop');
                        if (pop) pop.hidden = true;
                        updateCounts();
                        filterCards();
                        toast(i18n.packageDuplicated || 'Package duplicated');
                    } else {
                        toast('Could not duplicate package');
                    }
                })
                .catch(function () {
                    toast('Network error');
                });
        });

        // Delete package inline confirm & AJAX
        grid.addEventListener('click', function (e) {
            var delBtn = e.target.closest('.pk-del-btn');
            if (delBtn) {
                e.preventDefault();
                var wrap = delBtn.closest('.pk-del-wrap');
                if (wrap) {
                    delBtn.closest('form').hidden = true;
                    var confirmBox = wrap.querySelector('.pk-del-confirm');
                    if (confirmBox) confirmBox.hidden = false;
                }
                return;
            }

            var cancelBtn = e.target.closest('.pk-confirm-no');
            if (cancelBtn) {
                var wrap = cancelBtn.closest('.pk-del-wrap');
                if (wrap) {
                    var form = wrap.querySelector('.pk-delete-form');
                    if (form) form.hidden = false;
                    var confirmBox = wrap.querySelector('.pk-del-confirm');
                    if (confirmBox) confirmBox.hidden = true;
                }
                return;
            }

            var yesBtn = e.target.closest('.pk-confirm-yes');
            if (yesBtn) {
                var card = yesBtn.closest('.pkg');
                var id = card ? card.getAttribute('data-id') : '';

                var fd = new FormData();
                fd.append('action', 'pothik_delete_package_ajax');
                fd.append('nonce', config.nonce);
                fd.append('package_id', id);

                fetch(config.ajax, { method: 'POST', body: fd })
                    .then(function (res) { return res.json(); })
                    .then(function (json) {
                        if (json && json.success) {
                            card.style.transition = 'all 0.3s ease';
                            card.style.opacity = '0';
                            card.style.transform = 'scale(0.95)';
                            setTimeout(function () {
                                card.remove();
                                updateCounts();
                                filterCards();
                            }, 300);
                            toast(i18n.packageDeleted || 'Moved to the trash.', function () {
                                var back = new FormData();
                                back.append('action', 'pothik_undo_delete');
                                back.append('nonce', config.nonce);
                                back.append('package_id', id);
                                fetch(config.ajax, { method: 'POST', body: back })
                                    .then(function (res) { return res.json(); })
                                    .then(function (json) {
                                        if (json && json.success) {
                                            window.location.reload();
                                        } else {
                                            toast(i18n.restoreFailed || 'This could not be restored.');
                                        }
                                    })
                                    .catch(function () { toast('Network error'); });
                            });
                        } else {
                            toast('Could not delete package');
                        }
                    })
                    .catch(function () {
                        toast('Network error');
                    });
            }
        });
    }

    // 8. Package Editor interactions (live preview, steppers, stars, ranges, tags, timeline, savebar)
    function initEditor() {
        var form = document.getElementById('edForm');
        if (!form) return;

        var savebar = document.getElementById('savebar');
        var dirty = false;

        function markDirty() {
            if (!dirty) {
                dirty = true;
                if (savebar) savebar.classList.add('show');
            }
        }

        // Check if just saved
        if (window.location.search.indexOf('updated=1') !== -1) {
            toast(i18n.packageSaved || 'Package saved');
            var titleEl = document.getElementById('edTitle');
            if (titleEl) {
                titleEl.style.transition = 'color 0.4s ease';
                titleEl.style.color = 'var(--gold)';
                setTimeout(function () { titleEl.style.color = ''; }, 1200);
            }
        }

        // Status segmented control
        var statusSeg = document.getElementById('statusSeg');
        var statusInput = document.getElementById('statusInput');
        if (statusSeg && statusInput) {
            statusSeg.addEventListener('click', function (e) {
                var btn = e.target.closest('button');
                if (!btn) return;
                statusSeg.querySelectorAll('button').forEach(function (b) {
                    b.classList.toggle('on', b === btn);
                });
                var s = btn.getAttribute('data-s') === 'live' ? 'published' : 'draft';
                statusInput.value = s;
                markDirty();
            });
        }

        // Stepper buttons
        document.querySelectorAll('.stepper button, .pk-stepper button').forEach(function (btn) {
            btn.addEventListener('click', function () {
                var step = parseInt(btn.getAttribute('data-step') || '0', 10);
                var input = btn.parentElement.querySelector('input');
                if (!input) return;
                var val = Math.max(0, (parseInt(input.value || '0', 10) + step));
                input.value = val;
                input.dispatchEvent(new Event('input', { bubbles: true }));
                markDirty();
            });
        });

        // Night check calculation
        function nightCheck() {
            var daysInp = form.querySelector('[data-pv="days"]');
            var nmInp = form.querySelector('[data-pv="nm"]');
            var ndInp = form.querySelector('[data-pv="nd"]');
            var warn = document.getElementById('nightWarn');
            if (!daysInp || !nmInp || !ndInp || !warn) return;

            var d = parseInt(daysInp.value || '0', 10);
            var n = parseInt(nmInp.value || '0', 10) + parseInt(ndInp.value || '0', 10);
            if (n >= d) {
                warn.textContent = '⚠ ' + n + ' nights do not fit inside ' + d + ' days';
                warn.style.color = 'var(--clay)';
            } else {
                warn.textContent = '✓ ' + n + ' nights fit inside ' + d + ' days';
                warn.style.color = '';
            }
        }

        // Walk text helper
        function walkText(m) {
            if (m <= 100) return '≈ 1 min walk';
            if (m <= 1000) return '≈ ' + Math.round(m / 80) + ' min walk';
            return 'shuttle bus';
        }

        // Distance range sliders
        document.querySelectorAll('[data-range]').forEach(function (rng) {
            var key = rng.getAttribute('data-range');
            var out = document.querySelector('[data-out="' + key + '"]');
            var walk = document.querySelector('[data-walk="' + key + '"]');
            var pvoTxt = document.querySelector('[data-pvo="' + key + 'txt"]');
            var hiddenInp = document.getElementById(key === 'mm' ? 'makkahMetersInput' : 'madinahMetersInput');

            function syncDist() {
                var val = rng.value;
                if (out) out.textContent = val + ' m';
                if (walk) walk.textContent = walkText(parseInt(val, 10));
                if (hiddenInp) hiddenInp.value = val;
                if (pvoTxt) {
                    pvoTxt.textContent = val + (key === 'mm' ? ' m to the Haram' : " m to the Prophet's Mosque");
                }
            }

            rng.addEventListener('input', function () {
                syncDist();
                markDirty();
            });
            syncDist();
        });

        // Star rating widget
        document.querySelectorAll('[data-rate]').forEach(function (rateBox) {
            var key = rateBox.getAttribute('data-rate');
            var hiddenInput = document.getElementById(key === 'ms' ? 'makkahStarsInput' : 'madinahStarsInput');
            var initialVal = parseInt(rateBox.getAttribute('data-val') || (hiddenInput ? hiddenInput.value : '4') || '4', 10);
            var currentVal = initialVal;

            rateBox.innerHTML = '';
            for (var i = 1; i <= 5; i++) {
                (function (starIdx) {
                    var btn = document.createElement('button');
                    btn.type = 'button';
                    btn.textContent = '★';
                    btn.setAttribute('aria-label', starIdx + ' stars');
                    btn.addEventListener('click', function () {
                        currentVal = starIdx;
                        if (hiddenInput) hiddenInput.value = starIdx;
                        paint();
                        markDirty();
                    });
                    btn.addEventListener('mouseenter', function () { paint(starIdx); });
                    rateBox.appendChild(btn);
                })(i);
            }

            rateBox.addEventListener('mouseleave', function () { paint(); });

            function paint(hoverIdx) {
                var active = hoverIdx || currentVal;
                var btns = rateBox.querySelectorAll('button');
                btns.forEach(function (b, idx) {
                    b.classList.toggle('on', (idx + 1) <= active);
                    b.style.color = (idx + 1) <= active ? 'var(--gold)' : '#ddd3c2';
                });
            }

            paint();
        });

        // Money formatting helper (South-Asian grouping e.g. 1,45,000)
        function formatSouthAsian(val) {
            var str = (val + '').replace(/\D/g, '');
            return str ? pkGroup(str, moneyCfg) : '';
        }


        document.querySelectorAll('[data-money-in]').forEach(function (inp) {
            inp.addEventListener('input', function () {
                var cursor = inp.selectionStart;
                var oldLen = inp.value.length;
                var clean = pkDigits(inp.value);
                inp.value = clean ? formatSouthAsian(clean) : '';
                var newLen = inp.value.length;
                inp.setSelectionRange(cursor + (newLen - oldLen), cursor + (newLen - oldLen));
                markDirty();
            });
        });

        // Tag inputs (Inclusions & Exclusions)
        function initTags(box, hiddenId) {
            if (!box) return;
            var hiddenArea = document.getElementById(hiddenId);
            var input = box.querySelector('input');
            if (!input || !hiddenArea) return;

            function syncHidden() {
                var tags = [];
                box.querySelectorAll('.tag span').forEach(function (s) {
                    tags.push(s.textContent.trim());
                });
                hiddenArea.value = tags.join('\n');
                markDirty();
            }

            function addTag(val) {
                val = (val || '').trim();
                if (!val) return;
                var tag = document.createElement('span');
                tag.className = 'tag pk-tag';
                tag.draggable = true;
                tag.innerHTML = '<span></span><button type="button" aria-label="Remove">×</button>';
                tag.querySelector('span').textContent = val;
                tag.querySelector('button').addEventListener('click', function () {
                    tag.remove();
                    syncHidden();
                });
                box.insertBefore(tag, input);
                syncHidden();
            }

            // Load existing tags from hidden area
            var initLines = (hiddenArea.value || '').split('\n');
            initLines.forEach(function (l) {
                var t = l.trim();
                if (t) addTag(t);
            });

            input.addEventListener('keydown', function (e) {
                if (e.key === 'Enter' || e.key === ',') {
                    e.preventDefault();
                    addTag(input.value);
                    input.value = '';
                } else if (e.key === 'Backspace' && !input.value) {
                    var last = input.previousElementSibling;
                    if (last && last.classList.contains('tag')) {
                        last.remove();
                        syncHidden();
                    }
                }
            });

            input.addEventListener('paste', function (e) {
                var paste = (e.clipboardData || window.clipboardData).getData('text');
                if (paste && (paste.indexOf('\n') !== -1 || paste.indexOf(',') !== -1)) {
                    e.preventDefault();
                    paste.split(/[\n,]/).forEach(function (p) {
                        addTag(p);
                    });
                }
            });
        }

        initTags(document.querySelector('[data-tags="inc"]'), 'incArea');
        initTags(document.querySelector('[data-tags="exc"]'), 'excArea');

        // Timeline (Day by day)
        var tlList = document.getElementById('tl');
        var addDayBtn = document.getElementById('addDay');
        var itinArea = document.getElementById('itinArea');

        if (tlList && itinArea) {
            function syncItinerary() {
                var days = [];
                tlList.querySelectorAll('li input').forEach(function (inp) {
                    days.push(inp.value.trim());
                });
                itinArea.value = days.join('\n');
                markDirty();
            }

            function renderTimeline(days) {
                tlList.innerHTML = '';
                days.forEach(function (dText, idx) {
                    var li = document.createElement('li');
                    li.innerHTML = '<span class="d">D' + (idx + 1) + '</span><input value="' + (dText || '').replace(/"/g, '&quot;') + '"><button type="button" class="icon-btn pk-icon-btn" aria-label="Remove day"><svg class="i sm"><use href="#i-trash"/></svg></button>';
                    li.querySelector('input').placeholder = dayHints[idx] || '';
                    li.querySelector('input').addEventListener('input', function () {
                        syncItinerary();
                    });
                    li.querySelector('button').addEventListener('click', function () {
                        li.remove();
                        // Re-index D1, D2...
                        tlList.querySelectorAll('li').forEach(function (item, i) {
                            var dSpan = item.querySelector('.d');
                            if (dSpan) dSpan.textContent = 'D' + (i + 1);
                        });
                        syncItinerary();
                    });
                    tlList.appendChild(li);
                });
                syncItinerary();
            }

            var initDays = (itinArea.value || '').split('\n').filter(function (s) { return s.trim() !== ''; });
            var dayHints = (itinArea.getAttribute('data-ph') || '').split('\n').filter(function (s) { return s.trim() !== ''; });
            if (initDays.length === 0) {
                // Examples are shown as hints only; saved as text they would go live as the package's day plan.
                initDays = [''];
            }
            if (dayHints.length === 0) {
                var fromCity = typeof moneyCfg.city === 'string' ? moneyCfg.city : 'Dhaka';
                dayHints = [(fromCity ? fromCity + ' → ' : '') + 'Jeddah, transfer to Makkah, perform Umrah', 'Masjid al-Haram, ibadah', 'Train to Madinah', 'Madinah ziyarah', 'Madinah' + (fromCity ? ' → ' + fromCity : '')];
            }
            renderTimeline(initDays);

            if (addDayBtn) {
                addDayBtn.addEventListener('click', function () {
                    var count = tlList.querySelectorAll('li').length;
                    var li = document.createElement('li');
                    li.innerHTML = '<span class="d">D' + (count + 1) + '</span><input value=""><button type="button" class="icon-btn pk-icon-btn" aria-label="Remove day"><svg class="i sm"><use href="#i-trash"/></svg></button>';
                    li.querySelector('input').placeholder = dayHints[count] || '';
                    li.querySelector('input').addEventListener('input', syncItinerary);
                    li.querySelector('button').addEventListener('click', function () {
                        li.remove();
                        tlList.querySelectorAll('li').forEach(function (item, i) {
                            var dSpan = item.querySelector('.d');
                            if (dSpan) dSpan.textContent = 'D' + (i + 1);
                        });
                        syncItinerary();
                    });
                    tlList.appendChild(li);
                    li.querySelector('input').focus();
                    syncItinerary();
                });
            }
        }

        // Nav Progress calculation
        function updateNavProgress() {
            var title = (form.querySelector('[name="title"]') ? form.querySelector('[name="title"]').value : '').trim();
            var days = parseInt(form.querySelector('[name="days"]') ? form.querySelector('[name="days"]').value : '0', 10);
            var mh = (form.querySelector('[name="makkah_hotel"]') ? form.querySelector('[name="makkah_hotel"]').value : '').trim();
            var dh = (form.querySelector('[name="madinah_hotel"]') ? form.querySelector('[name="madinah_hotel"]').value : '').trim();
            var pq = (form.querySelector('[name="price_quad"]') ? form.querySelector('[name="price_quad"]').value.replace(/\D/g, '') : '');
            var inc = document.getElementById('incArea') ? document.getElementById('incArea').value.trim() : '';

            var bOk = title !== '' && days > 0;
            var hOk = mh !== '' && dh !== '';
            var pOk = parseInt(pq || '0', 10) > 0;
            var jOk = inc !== '';
            var cOk = true;

            var nav = document.getElementById('edNav');
            if (nav) {
                var links = nav.querySelectorAll('a');
                if (links[0]) links[0].classList.toggle('ok', bOk);
                if (links[1]) links[1].classList.toggle('ok', hOk);
                if (links[2]) links[2].classList.toggle('ok', pOk);
                if (links[3]) links[3].classList.toggle('ok', jOk);
                if (links[4]) links[4].classList.toggle('ok', cOk);
            }

            var score = (bOk ? 20 : 0) + (hOk ? 20 : 0) + (pOk ? 20 : 0) + (jOk ? 20 : 0) + (cOk ? 20 : 0);
            var meter = document.getElementById('edMeter');
            var text = document.getElementById('edPctText');
            if (meter) meter.style.width = score + '%';
            if (text) text.textContent = score + '% ' + (i18n.complete || 'complete');
        }

        // Form input listener for live preview & progress
        form.addEventListener('input', function (e) {
            markDirty();
            var pv = e.target.getAttribute('data-pv');
            if (pv) {
                var val = e.target.value;
                document.querySelectorAll('[data-pvo="' + pv + '"]').forEach(function (el) {
                    el.textContent = val || '—';
                });
                if (pv === 'title') {
                    var edTitle = document.getElementById('edTitle');
                    if (edTitle) edTitle.textContent = val || (i18n.untitledPackage || 'Untitled package');
                }
            }
            nightCheck();
            updateNavProgress();
        });

        // Savebar save action
        function doSave() {
            // Strip commas from money fields before form submission
            document.querySelectorAll('[data-money-in]').forEach(function (inp) {
                inp.value = pkDigits(inp.value);
            });
            dirty = false;
            // form.submit() fires no submit event, so the browser would ask "Leave site?" on every save.
            clearFormDirty(form);
            form.submit();
        }

        var saveBtn = document.getElementById('saveBtn');
        if (saveBtn) {
            saveBtn.addEventListener('click', function (e) {
                e.preventDefault();
                doSave();
            });
        }

        var discardBtn = document.getElementById('discard');
        if (discardBtn) {
            discardBtn.addEventListener('click', function () {
                dirty = false;
                window.location.reload();
            });
        }

        pageOn(document, 'keydown', function (e) {
            if ((e.ctrlKey || e.metaKey) && e.key === 's') {
                e.preventDefault();
                doSave();
            }
        });

        // Building the tag lists and the day plan above is not an edit by the user.
        dirty = false;
        if (savebar) savebar.classList.remove('show');

        pageGuard(function () { return dirty; });

        pageOn(window, 'beforeunload', function (e) {
            if (dirty) {
                e.preventDefault();
                e.returnValue = i18n.unsavedChanges || 'You have unsaved changes.';
            }
        });

        nightCheck();
        updateNavProgress();
    }

    // 9. Inquiries interactions (AJAX table filter, bulk bar, detail drawer, quick WhatsApp templates)
    function initInquiries() {
        var tbody = document.getElementById('inqBody');
        if (!tbody) return;

        var searchInp = document.getElementById('inqSearch');
        var chipsBox = document.getElementById('inqChips');
        var shareSel = document.getElementById('shareSel');
        var emptyBox = document.getElementById('inqEmpty');
        var showingEl = document.getElementById('inqShowing');
        var bulkBar = document.getElementById('bulk');
        var bulkN = document.getElementById('bulkN');
        var cbAll = document.getElementById('cbAll');
        var bulkForm = document.getElementById('bulkForm');

        var drawer = document.getElementById('drawer');
        var drBg = document.getElementById('drBg');
        var drClose = document.getElementById('drClose');
        var activeRow = null;

        // "/" shortcut to focus search
        pageOn(document, 'keydown', function (e) {
            if (e.key === '/' && document.activeElement !== searchInp && !document.activeElement.matches('input, textarea')) {
                e.preventDefault();
                if (searchInp) searchInp.focus();
            }
        });

        var debounceTimer = null;
        function loadTable(page) {
            var activeChip = chipsBox ? chipsBox.querySelector('.chip.on') : null;
            var st = activeChip ? (activeChip.getAttribute('data-f') || '') : '';
            var q = searchInp ? searchInp.value.trim() : '';
            var sh = shareSel ? shareSel.value : '';
            var p = page || 1;

            var fd = new FormData();
            fd.append('action', 'pothik_inquiries_table');
            fd.append('nonce', config.nonce);
            fd.append('status', st);
            fd.append('s', q);
            fd.append('share', sh);
            fd.append('paged', p);
            try {
                var stage = new URL(window.location.href).searchParams.get('stage') || '';
                if (stage) fd.append('stage', stage);
            } catch (err) {}

            fetch(config.ajax, { method: 'POST', body: fd })
                .then(function (res) { return res.json(); })
                .then(function (json) {
                    if (json && json.success) {
                        tbody.innerHTML = json.data.tbody;
                        if (emptyBox) emptyBox.hidden = (json.data.total > 0);
                        if (showingEl) showingEl.textContent = json.data.showing;
                        var pages = document.getElementById('inqPages');
                        if (pages && typeof json.data.pager === 'string') pages.outerHTML = json.data.pager;

                        if (json.data.counts && chipsBox) {
                            var allB = chipsBox.querySelector('[data-c="all"]');
                            var waitB = chipsBox.querySelector('[data-c="wait"]');
                            var doneB = chipsBox.querySelector('[data-c="done"]');
                            if (allB) allB.textContent = json.data.counts.all;
                            if (waitB) waitB.textContent = json.data.counts.waiting;
                            if (doneB) doneB.textContent = json.data.counts.replied;
                        }

                        // Reset selection
                        if (cbAll) cbAll.checked = false;
                        updateBulk();

                        // Update URL without reload
                        try {
                            var u = new URL(window.location.href);
                            if (st) u.searchParams.set('status', st); else u.searchParams.delete('status');
                            if (q) u.searchParams.set('s', q); else u.searchParams.delete('s');
                            if (sh) u.searchParams.set('share', sh); else u.searchParams.delete('share');
                            if (p > 1) u.searchParams.set('paged', p); else u.searchParams.delete('paged');
                            if (config.viewNonce) u.searchParams.set('_pkv', config.viewNonce);
                            window.history.replaceState({}, '', u.toString());
                        } catch (e) {}
                    }
                })
                .catch(function () {});
        }

        if (searchInp) {
            searchInp.addEventListener('input', function () {
                clearTimeout(debounceTimer);
                debounceTimer = setTimeout(function () { loadTable(1); }, 300);
            });
        }

        if (chipsBox) {
            chipsBox.addEventListener('click', function (e) {
                var btn = e.target.closest('.chip');
                if (!btn) return;
                chipsBox.querySelectorAll('.chip').forEach(function (c) {
                    c.classList.toggle('on', c === btn);
                });
                loadTable(1);
            });
        }

        if (shareSel) {
            shareSel.addEventListener('change', function () {
                loadTable(1);
            });
        }

        // Checkbox & Bulk Actions
        function updateBulk() {
            var checkedCbs = tbody.querySelectorAll('.cb:checked');
            var count = checkedCbs.length;
            if (bulkBar) bulkBar.hidden = (count === 0);
            if (bulkN) bulkN.textContent = count + ' ' + (i18n.selected || 'selected');
            if (cbAll) {
                var allRows = tbody.querySelectorAll('.cb');
                cbAll.checked = (allRows.length > 0 && count === allRows.length);
            }
        }

        if (cbAll) {
            cbAll.addEventListener('change', function () {
                tbody.querySelectorAll('.cb').forEach(function (cb) {
                    cb.checked = cbAll.checked;
                    var tr = cb.closest('tr');
                    if (tr) tr.classList.toggle('sel', cbAll.checked);
                });
                updateBulk();
            });
        }

        tbody.addEventListener('change', function (e) {
            if (e.target.matches('.cb')) {
                var tr = e.target.closest('tr');
                if (tr) tr.classList.toggle('sel', e.target.checked);
                updateBulk();
            }
        });

        var bulkReply = document.getElementById('bulkReply');
        if (bulkReply && bulkForm) {
            bulkReply.addEventListener('click', function () {
                var opInp = document.getElementById('bulkOp');
                if (opInp) opInp.value = 'reply';
                bulkForm.submit();
            });
        }

        var bulkExport = document.getElementById('bulkExport');
        if (bulkExport && bulkForm) {
            bulkExport.addEventListener('click', function () {
                var opInp = document.getElementById('bulkOp');
                if (opInp) opInp.value = 'export';
                bulkForm.submit();
            });
        }

        var bulkDel = document.getElementById('bulkDel');
        var bulkDelConfirm = document.getElementById('bulkDelConfirm');
        var bulkDelPrompt = document.getElementById('bulkDelPrompt');
        var bulkDelYes = document.getElementById('bulkDelYes');
        var bulkDelCancel = document.getElementById('bulkDelCancel');

        if (bulkDel && bulkDelConfirm && bulkForm) {
            bulkDel.addEventListener('click', function () {
                var count = tbody.querySelectorAll('.cb:checked').length;
                bulkDel.hidden = true;
                if (bulkDelPrompt) bulkDelPrompt.textContent = (i18n.deleteSelected || 'Delete') + ' ' + count + '?';
                bulkDelConfirm.hidden = false;
            });
            if (bulkDelCancel) {
                bulkDelCancel.addEventListener('click', function () {
                    bulkDelConfirm.hidden = true;
                    bulkDel.hidden = false;
                });
            }
            if (bulkDelYes) {
                bulkDelYes.addEventListener('click', function () {
                    var opInp = document.getElementById('bulkOp');
                    if (opInp) opInp.value = 'delete';
                    bulkForm.submit();
                });
            }
        }

        // Status pill toggle on table row
        tbody.addEventListener('click', function (e) {
            var stBtn = e.target.closest('.status-btn');
            if (stBtn) {
                e.stopPropagation();
                var id = stBtn.getAttribute('data-inq-id');
                var tr = stBtn.closest('tr');
                var name = tr ? tr.getAttribute('data-name') : '';

                var fd = new FormData();
                fd.append('action', 'pothik_toggle_reply');
                fd.append('nonce', config.nonce);
                fd.append('id', id);

                fetch(config.ajax, { method: 'POST', body: fd })
                    .then(function (res) { return res.json(); })
                    .then(function (json) {
                        if (json && json.success) {
                            var replied = json.data.replied;
                            stBtn.className = 'pill pk-pill status-btn ' + (replied ? 'done' : 'wait');
                            stBtn.textContent = replied ? (i18n.replied || 'Replied') : (i18n.waiting || 'Waiting');
                            if (tr) tr.setAttribute('data-replied', replied ? '1' : '0');
                            updateWaitCounts(json.data.waiting_count);
                            toast(name + (replied ? ' marked replied' : ' moved back to waiting'));
                        }
                    })
                    .catch(function () {});
                return;
            }

            // Open drawer on row click (if not on links or checkboxes)
            var tr = e.target.closest('.inq-tr');
            if (tr && !e.target.closest('.cb, a, button')) {
                openDrawer(tr);
            }
        });

        // Detail Drawer Logic
        function openDrawer(tr) {
            activeRow = tr;
            if (!drawer) return;

            var id = tr.getAttribute('data-id');
            var name = tr.getAttribute('data-name') || '';
            var phone = tr.getAttribute('data-phone') || '';
            var wa = tr.getAttribute('data-wa') || phone;
            var city = tr.getAttribute('data-city') || '';
            var pkg = tr.getAttribute('data-pkg') || '';
            var share = tr.getAttribute('data-share') || '';
            var a = tr.getAttribute('data-adults') || '1';
            var c = tr.getAttribute('data-children') || '0';
            var inf = tr.getAttribute('data-infants') || '0';
            var trip = tr.getAttribute('data-trip') || 'Umrah';
            var note = tr.getAttribute('data-note') || '';
            var time = tr.getAttribute('data-time') || '';
            var replied = tr.getAttribute('data-replied') === '1';

            var drAva = document.getElementById('drAva');
            var drName = document.getElementById('drName');
            var drPkg = document.getElementById('drPkg');
            var drState = document.getElementById('drState');
            var drFacts = document.getElementById('drFacts');
            var drNote = document.getElementById('drNote');
            var drCall = document.getElementById('drCall');
            var drWa = document.getElementById('drWa');
            var drMarkText = document.getElementById('drMarkText');

            if (drAva) {
                var rowAva = tr.querySelector('.ava');
                drAva.textContent = rowAva ? rowAva.textContent : (name[0] || '?');
                drAva.style.background = rowAva ? rowAva.style.background : 'var(--g700)';
            }
            if (drName) drName.textContent = name;
            if (drPkg) drPkg.textContent = pkg + ' · ' + time;
            if (drState) {
                drState.innerHTML = '<span class="pill pk-pill ' + (replied ? 'done' : 'wait') + '">' + (replied ? (i18n.replied || 'Replied') : (i18n.waitingForReply || 'Waiting for reply')) + '</span>';
                var refCode = tr.getAttribute('data-ref') || '';
                if (refCode) {
                    var refChip = document.createElement('span');
                    refChip.className = 'pill pk-pill';
                    refChip.id = 'drRef';
                    refChip.textContent = 'Ref: ' + refCode;
                    drState.appendChild(document.createTextNode(' '));
                    drState.appendChild(refChip);
                    if (typeof window.pothikProAgentRef === 'function') {
                        window.pothikProAgentRef(refCode, refChip);
                    }
                }
            }

            var paxStr = a + ' adults';
            if (parseInt(c, 10) > 0) paxStr += ', ' + c + ' children';
            if (parseInt(inf, 10) > 0) paxStr += ', ' + inf + ' infants';

            if (drFacts) {
                var factsList = [
                    ['Phone', phone],
                    ['City', city],
                    ['Room share', share],
                    ['Pilgrims', paxStr],
                    ['Trip', trip],
                    ['Received', time]
                ];
                drFacts.innerHTML = factsList.map(function (f) {
                    return '<div class="fact pk-fact"><small>' + escapeHtml(f[0]) + '</small><b>' + escapeHtml(f[1] || '—') + '</b></div>';
                }).join('');
            }

            if (drNote) {
                if (note) {
                    drNote.hidden = false;
                    drNote.textContent = '"' + note + '"';
                } else {
                    drNote.hidden = true;
                }
            }

            if (drCall) {
                drCall.href = tr.getAttribute('data-tel') || ('tel:' + phone);
            }
            if (drWa) {
                var cleanPhone = tr.getAttribute('data-msisdn') || '';
                drWa.hidden = cleanPhone === '';
                drWa.href = 'https://wa.me/' + cleanPhone + '?text=' + encodeURIComponent('Assalamu alaikum ' + name + ', office reply about your ' + (pkg ? pkg + ' ' : '') + 'inquiry.');
            }
            if (drMarkText) {
                drMarkText.textContent = replied ? (i18n.markWaiting || 'Mark waiting') : (i18n.markReplied || 'Mark replied');
            }

            drawer.classList.add('show');
            if (drBg) drBg.classList.add('show');
            if (typeof window.pothikProLead === 'function') {
                window.pothikProLead(id, 'info');
            }
        }

        function closeDrawer() {
            if (drawer) drawer.classList.remove('show');
            if (drBg) drBg.classList.remove('show');
            activeRow = null;
        }

        if (drClose) drClose.addEventListener('click', closeDrawer);
        if (drBg) drBg.addEventListener('click', closeDrawer);

        pageOn(document, 'keydown', function (e) {
            if (e.key === 'Escape' && drawer && drawer.classList.contains('show')) {
                closeDrawer();
            }
        });

        // Mark replied button in drawer
        var drMark = document.getElementById('drMark');
        if (drMark) {
            drMark.addEventListener('click', function () {
                if (!activeRow) return;
                var id = activeRow.getAttribute('data-id');
                var name = activeRow.getAttribute('data-name');

                var fd = new FormData();
                fd.append('action', 'pothik_toggle_reply');
                fd.append('nonce', config.nonce);
                fd.append('id', id);

                fetch(config.ajax, { method: 'POST', body: fd })
                    .then(function (res) { return res.json(); })
                    .then(function (json) {
                        if (json && json.success) {
                            var replied = json.data.replied;
                            activeRow.setAttribute('data-replied', replied ? '1' : '0');
                            var pill = activeRow.querySelector('.status-btn');
                            if (pill) {
                                pill.className = 'pill pk-pill status-btn ' + (replied ? 'done' : 'wait');
                                pill.textContent = replied ? (i18n.replied || 'Replied') : (i18n.waiting || 'Waiting');
                            }
                            updateWaitCounts(json.data.waiting_count);
                            toast(name + (replied ? ' marked replied' : ' moved back to waiting'));
                            closeDrawer();
                        }
                    })
                    .catch(function () {});
            });
        }

        // WhatsApp template click handler in drawer
        document.querySelectorAll('.pk-templates .tpl').forEach(function (btn) {
            btn.addEventListener('click', function () {
                if (!activeRow) return;
                var phone = activeRow.getAttribute('data-msisdn') || '';
                if (!phone) {
                    toast(i18n.badNumber || 'This number cannot be opened in WhatsApp');
                    return;
                }
                var name = activeRow.getAttribute('data-name') || '';
                var tpl = btn.getAttribute('data-tpl') || btn.textContent.trim();
                var msg = tpl.replace('{name}', name);
                window.open('https://wa.me/' + phone + '?text=' + encodeURIComponent(msg), '_blank');
            });
        });
    }

    // 10. Receipt interactions (live slip preview, bump, quick adds, words, copy WhatsApp)
    function initReceipt() {
        var form = document.getElementById('rcForm');
        var slipEl = document.getElementById('slip');
        if (!form || !slipEl) return;

        var rcAmt = document.getElementById('rcAmt');
        var rcWords = document.getElementById('rcWords');
        var rcName = document.getElementById('rcName');
        var rcDate = document.getElementById('rcDate');
        var rcTrx = document.getElementById('rcTrx');
        var rcNote = document.getElementById('rcNote');

        var sAmt = document.getElementById('sAmt');
        var sWords = document.getElementById('sWords');
        var sName = document.getElementById('sName');
        var sCh = document.getElementById('sCh');
        var sTrx = document.getElementById('sTrx');
        var sDate = document.getElementById('sDate');
        var sNote = document.getElementById('sNote');
        var copyBtn = document.getElementById('copySlip');

        var ones = ['', 'one', 'two', 'three', 'four', 'five', 'six', 'seven', 'eight', 'nine', 'ten', 'eleven', 'twelve', 'thirteen', 'fourteen', 'fifteen', 'sixteen', 'seventeen', 'eighteen', 'nineteen'];
        var tens = ['', '', 'twenty', 'thirty', 'forty', 'fifty', 'sixty', 'seventy', 'eighty', 'ninety'];

        function w2(n) { return n < 20 ? ones[n] : tens[Math.floor(n / 10)] + (n % 10 ? '-' + ones[n % 10] : ''); }
        function w3(n) { return (n >= 100 ? ones[Math.floor(n / 100)] + ' hundred' + (n % 100 ? ' ' : '') : '') + w2(n % 100); }

        function numToWords(n) {
            if (!n || n <= 0) return '';
            var isBn = document.documentElement.lang && document.documentElement.lang.indexOf('bn') !== -1;
            if (isBn) {
                var bnNums = ['', 'এক', 'দুই', 'তিন', 'চার', 'পাঁচ', 'ছয়', 'সাত', 'আট', 'নয়', 'দশ', 'এগারো', 'বারো', 'তেরো', 'চৌদ্দ', 'পনেরো', 'ষোলো', 'সতেরো', 'আঠারো', 'উনিশ', 'বিশ', 'একুশ', 'বাইশ', 'তেইশ', 'চব্বিশ', 'পঁচিশ', 'ছাব্বিশ', 'সাতাশ', 'আটাশ', 'উনত্রিশ', 'ত্রিশ', 'একত্রিশ', 'বত্রিশ', 'তেত্রিশ', 'চৌত্রিশ', 'পঁয়ত্রিশ', 'ছত্রিশ', 'সাঁইত্রিশ', 'আটত্রিশ', 'উনচল্লিশ', 'চল্লিশ', 'একচল্লিশ', 'বিয়াল্লিশ', 'তেতাল্লিশ', 'চুয়াল্লিশ', 'পঁয়তাল্লিশ', 'ছেচল্লিশ', 'সাতচল্লিশ', 'আটচল্লিশ', 'উনপঞ্চাশ', 'পঞ্চাশ', 'একান্ন', 'বায়ান্ন', 'তিপ্পান্ন', 'চুয়ান্ন', 'পঞ্চান্ন', 'ছাপ্পান্ন', 'সাতান্ন', 'আটান্ন', 'উনষাট', 'ষাট', 'একষট্টি', 'বাষট্টি', 'তেষট্টি', 'চৌষট্টি', 'পঁয়ষট্টি', 'ছেষট্টি', 'সাতষট্টি', 'আটষট্টি', 'উনসত্তর', 'সত্তর', 'একাত্তর', 'বাহাত্তর', 'তিয়াত্তর', 'চুয়াত্তর', 'পঁচাত্তর', 'ছিয়াত্তর', 'সাতাত্তর', 'আটাত্তর', 'উনআশি', 'আশি', 'একাশি', 'বিরাশি', 'তিরাশি', 'চুরাশি', 'পঁচাশি', 'ছিয়াশি', 'সাতাশি', 'অষ্টআশি', 'ঊননব্বই', 'নব্বই', 'একানব্বই', 'বিরানব্বই', 'তিরানব্বই', 'চুরানব্বই', 'পঁচানব্বই', 'ছিয়ানব্বই', 'সাতানব্বই', 'আটানব্বই', 'নিরানব্বই'];
                var cr = Math.floor(n / 1e7);
                var lk = Math.floor(n / 1e5) % 100;
                var th = Math.floor(n / 1e3) % 100;
                var r = n % 1000;
                var p = [];
                if (cr) p.push((bnNums[cr] || cr) + ' কোটি');
                if (lk) p.push((bnNums[lk] || lk) + ' লাখ');
                if (th) p.push((bnNums[th] || th) + ' হাজার');
                if (Math.floor(r / 100)) p.push((bnNums[Math.floor(r / 100)] || '') + ' শত');
                if (r % 100) p.push(bnNums[r % 100] || (r % 100));
                return p.join(' ') + ' ' + (moneyCfg.wordBn || 'টাকা') + ' মাত্র';
            }

            var s = [];
            if (moneyCfg.group && moneyCfg.group !== 'lakh') {
                var left = n;
                [[1e9, 'billion'], [1e6, 'million'], [1e3, 'thousand']].forEach(function (unit) {
                    if (left >= unit[0]) {
                        s.push(w3(Math.floor(left / unit[0]) % 1000) + ' ' + unit[1]);
                        left = left % unit[0];
                    }
                });
                if (left) s.push(w3(left));
                var intl = s.join(' ');
                return intl ? intl.charAt(0).toUpperCase() + intl.slice(1) + ' ' + (moneyCfg.wordEn || 'taka') + ' only' : '';
            }
            var cr2 = Math.floor(n / 1e7);
            var lk2 = Math.floor(n / 1e5) % 100;
            var th2 = Math.floor(n / 1e3) % 100;
            var r2 = n % 1000;
            if (cr2) s.push(w3(cr2) + ' crore');
            if (lk2) s.push(w2(lk2) + ' lakh');
            if (th2) s.push(w2(th2) + ' thousand');
            if (r2) s.push(w3(r2));
            var full = s.join(' ');
            return full ? full.charAt(0).toUpperCase() + full.slice(1) + ' ' + (moneyCfg.wordEn || 'taka') + ' only' : '';
        }

        function formatMoneySA(val) {
            var str = (val + '').replace(/\D/g, '');
            return str ? pkGroup(str, moneyCfg) : '0';
        }


        function updateSlip() {
            var rawAmt = rcAmt ? parseInt(pkDigits(rcAmt.value) || '0', 10) : 0;
            var newAmtStr = pkMoney(rawAmt, moneyCfg);

            if (sAmt) {
                if (sAmt.textContent !== newAmtStr) {
                    sAmt.textContent = newAmtStr;
                    sAmt.classList.remove('bump');
                    void sAmt.offsetWidth;
                    sAmt.classList.add('bump');
                }
            }

            var wordsStr = numToWords(rawAmt);
            if (rcWords) rcWords.textContent = wordsStr;
            if (sWords) sWords.textContent = wordsStr;

            if (sName && rcName) sName.textContent = rcName.value || '—';

            var checkedCh = form.querySelector('input[name="channel"]:checked');
            if (sCh && checkedCh) {
                var chLabels = moneyCfg.channels || { bkash: 'bKash', nagad: 'Nagad', rocket: 'Rocket', bank: 'Bank', cash: 'Cash' };
                sCh.textContent = chLabels[checkedCh.value] || checkedCh.value;
            }

            if (sTrx && rcTrx) sTrx.textContent = rcTrx.value || '—';

            if (sDate && rcDate) {
                if (rcDate.value) {
                    try {
                        var d = new Date(rcDate.value);
                        sDate.textContent = d.toLocaleDateString(undefined, { day: 'numeric', month: 'long', year: 'numeric' });
                    } catch (e) {
                        sDate.textContent = rcDate.value;
                    }
                } else {
                    sDate.textContent = '—';
                }
            }

            if (sNote && rcNote) sNote.textContent = rcNote.value || '—';
        }

        form.addEventListener('input', updateSlip);
        form.addEventListener('change', updateSlip);

        // Quick amount buttons
        document.querySelectorAll('.pk-quick-amt button').forEach(function (btn) {
            btn.addEventListener('click', function () {
                var addAmt = parseInt(btn.getAttribute('data-amt') || '0', 10);
                if (addAmt === 0) {
                    if (rcAmt) rcAmt.value = '';
                } else {
                    var cur = rcAmt ? parseInt(pkDigits(rcAmt.value) || '0', 10) : 0;
                    if (rcAmt) rcAmt.value = formatMoneySA(cur + addAmt);
                }
                updateSlip();
            });
        });

        // Copy for WhatsApp
        if (copyBtn) {
            copyBtn.addEventListener('click', function () {
                var agency = slipEl.querySelector('.slip-top b') ? slipEl.querySelector('.slip-top b').textContent : 'Hejazer Kafela';
                var textParts = [
                    'Payment received — ' + agency,
                    (sAmt ? sAmt.textContent : '') + ' (' + (sWords ? sWords.textContent : '') + ')',
                    'Paid by: ' + (sName ? sName.textContent : ''),
                    'Channel: ' + (sCh ? sCh.textContent : ''),
                    'TrxID: ' + (sTrx ? sTrx.textContent : ''),
                    'Date: ' + (sDate ? sDate.textContent : '')
                ];
                if (sNote && sNote.textContent && sNote.textContent !== '—') {
                    textParts.push('Note: ' + sNote.textContent);
                }
                var summary = textParts.join('\n');
                if (navigator.clipboard) {
                    navigator.clipboard.writeText(summary).then(function () {
                        toast(i18n.copiedWhatsapp || 'Copied — paste it in WhatsApp');
                    }).catch(function () {});
                }
            });
        }

        // Strip commas before form submission
        form.addEventListener('submit', function () {
            if (rcAmt) {
                rcAmt.value = pkDigits(rcAmt.value);
            }
        });

        updateSlip();
    }

    // 11. Analytics interactions (chart hover tooltip, donut hover, gauge animation)
    function initAnalytics() {
        var dayChart = document.getElementById('dayChart');
        if (dayChart) {
            var tip = document.getElementById('tip');
            var rects = dayChart.querySelectorAll('.day-bar');

            dayChart.addEventListener('mousemove', function (e) {
                var bar = e.target.closest('.day-bar');
                if (!bar || !tip) {
                    if (tip) tip.style.opacity = '0';
                    rects.forEach(function (r) { r.style.opacity = '1'; });
                    return;
                }
                var lbl = bar.getAttribute('data-label') || '';
                var val = bar.getAttribute('data-v') || '0';
                tip.textContent = lbl + ' · ' + val + ' ' + (i18n.inquiries || 'inquiries');

                var boxRect = dayChart.getBoundingClientRect();
                var barRect = bar.getBoundingClientRect();
                var leftPos = (barRect.left - boxRect.left) + (barRect.width / 2);
                var topPos = (barRect.top - boxRect.top);

                tip.style.left = leftPos + 'px';
                tip.style.top = topPos + 'px';
                tip.style.opacity = '1';

                rects.forEach(function (r) {
                    r.style.opacity = (r === bar) ? '1' : '0.4';
                });
            });

            dayChart.addEventListener('mouseleave', function () {
                if (tip) tip.style.opacity = '0';
                rects.forEach(function (r) { r.style.opacity = '1'; });
            });
        }

        // Donut hover highlight
        var donut = document.getElementById('donut');
        var legend = document.getElementById('legend');
        if (donut && legend) {
            var dnum = document.getElementById('dnum');
            var dlab = document.getElementById('dlab');
            var defaultTotal = dnum ? dnum.textContent : '';
            var defaultLabel = dlab ? dlab.textContent : '';

            var segs = donut.querySelectorAll('.donut-seg');
            var legItems = legend.querySelectorAll('.legend-item');

            function highlightShare(k) {
                segs.forEach(function (c) {
                    var match = (k !== null && c.getAttribute('data-k') === k);
                    c.setAttribute('stroke-width', match ? '24' : '18');
                    c.style.opacity = (k === null || match) ? '1' : '0.35';
                });
                legItems.forEach(function (l) {
                    var match = (k !== null && l.getAttribute('data-k') === k);
                    l.style.opacity = (k === null || match) ? '1' : '0.45';
                    l.style.fontWeight = match ? '800' : '';
                });

                if (k !== null) {
                    var activeSeg = donut.querySelector('.donut-seg[data-k="' + k + '"]');
                    if (activeSeg) {
                        if (dnum) dnum.textContent = activeSeg.getAttribute('data-val');
                        if (dlab) dlab.textContent = activeSeg.getAttribute('data-name');
                    }
                } else {
                    if (dnum) dnum.textContent = defaultTotal;
                    if (dlab) dlab.textContent = defaultLabel;
                }
            }

            segs.forEach(function (el) {
                el.addEventListener('mouseenter', function () { highlightShare(el.getAttribute('data-k')); });
                el.addEventListener('mouseleave', function () { highlightShare(null); });
            });

            legItems.forEach(function (el) {
                el.addEventListener('mouseenter', function () { highlightShare(el.getAttribute('data-k')); });
                el.addEventListener('mouseleave', function () { highlightShare(null); });
            });
        }
    }

    // 12. Settings screen interactions (tabs, email tags, media logo, rate limit, savebar, test email)
    function initSettings() {
        var settingsScreen = document.querySelector('[data-screen="settings"]');
        if (!settingsScreen) {
            return;
        }

        var nav = document.getElementById('stNav');
        var form = document.getElementById('stForm');
        var savebar = document.getElementById('stSave');
        var isDirty = false;

        function markDirty() {
            isDirty = true;
            if (savebar) {
                savebar.classList.add('show');
            }
        }

        if (form) {
            form.addEventListener('input', markDirty);
            form.addEventListener('change', markDirty);
            form.addEventListener('submit', function () {
                isDirty = false;
            });
        }

        pageGuard(function () { return isDirty; });

        pageOn(window, 'beforeunload', function (e) {
            if (isDirty) {
                e.preventDefault();
                e.returnValue = '';
            }
        });

        // Tab switching
        if (nav) {
            var buttons = nav.querySelectorAll('button[data-p]');
            var panes = settingsScreen.querySelectorAll('.st-pane[data-pane]');

            function switchTab(paneKey, updateHash) {
                if (!paneKey) return;
                buttons.forEach(function (btn) {
                    var match = btn.getAttribute('data-p') === paneKey;
                    btn.classList.toggle('on', match);
                });

                panes.forEach(function (pane) {
                    var match = pane.getAttribute('data-pane') === paneKey;
                    pane.hidden = !match;
                });

                if (updateHash) {
                    if (window.history && window.history.replaceState) {
                        window.history.replaceState(null, '', '#' + paneKey);
                    } else {
                        window.location.hash = '#' + paneKey;
                    }
                }
            }

            buttons.forEach(function (btn) {
                btn.addEventListener('click', function () {
                    switchTab(btn.getAttribute('data-p'), true);
                });
            });

            // Initial tab from hash or default
            var initialTab = (window.location.hash || '').replace('#', '');
            var validTabs = ['agency', 'notify', 'page', 'data'];
            if (validTabs.indexOf(initialTab) !== -1) {
                switchTab(initialTab, false);
            } else {
                switchTab('agency', false);
            }
        }

        // Logo Media Library drop-zone
        var drop = document.getElementById('drop');
        var logoIdInput = document.getElementById('logoIdInput');
        var logoUrlInput = document.getElementById('logoUrlInput');
        var logoPreview = document.getElementById('pk-logo-preview');
        var logoFallback = document.getElementById('pk-logo-fallback');
        var removeLogoBtn = document.getElementById('removeLogoBtn');

        function openLogoMedia() {
            if (typeof wp === 'undefined' || !wp.media) {
                return;
            }
            var frame = wp.media({
                title: i18n.select_logo || 'Select Agency Logo',
                button: { text: i18n.use_logo || 'Use this logo' },
                multiple: false
            });
            frame.on('select', function () {
                var attachment = frame.state().get('selection').first().toJSON();
                if (logoIdInput) logoIdInput.value = attachment.id;
                if (logoUrlInput) logoUrlInput.value = attachment.url;
                if (logoPreview) {
                    logoPreview.src = attachment.url;
                    logoPreview.style.display = 'block';
                }
                if (logoFallback) {
                    logoFallback.style.display = 'none';
                }
                if (removeLogoBtn) {
                    removeLogoBtn.style.display = 'inline-block';
                }
                markDirty();
            });
            frame.open();
        }

        if (drop) {
            drop.addEventListener('click', function (e) {
                if (e.target.closest('#removeLogoBtn')) {
                    return;
                }
                openLogoMedia();
            });

            drop.addEventListener('dragover', function (e) {
                e.preventDefault();
                drop.classList.add('over');
            });
            drop.addEventListener('dragleave', function () {
                drop.classList.remove('over');
            });
            drop.addEventListener('drop', function (e) {
                e.preventDefault();
                drop.classList.remove('over');
                openLogoMedia();
            });
        }

        if (removeLogoBtn) {
            removeLogoBtn.addEventListener('click', function (e) {
                e.preventDefault();
                e.stopPropagation();
                if (logoIdInput) logoIdInput.value = '0';
                if (logoUrlInput) logoUrlInput.value = '';
                if (logoPreview) {
                    logoPreview.src = '';
                    logoPreview.style.display = 'none';
                }
                if (logoFallback) {
                    logoFallback.style.display = 'block';
                }
                removeLogoBtn.style.display = 'none';
                markDirty();
            });
        }

        // Email tagger
        var mailTagsContainer = document.querySelector('[data-tags="mail"]');
        var mailHidden = document.getElementById('notificationEmailsInput');
        if (mailTagsContainer && mailHidden) {
            var input = mailTagsContainer.querySelector('input');
            var populatingEmails = false;
            var emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;

            function syncEmails() {
                var list = [];
                mailTagsContainer.querySelectorAll('.tag span').forEach(function (sp) {
                    var val = sp.textContent.trim();
                    if (val) list.push(val);
                });
                mailHidden.value = list.join(', ');
                if (!populatingEmails) {
                    markDirty();
                }
            }

            function addEmailTag(rawVal) {
                var text = (rawVal || '').trim();
                if (!text) return;

                if (!emailRegex.test(text)) {
                    if (input) {
                        input.classList.add('shake');
                        setTimeout(function () { input.classList.remove('shake'); }, 400);
                    }
                    return;
                }

                var existing = [];
                mailTagsContainer.querySelectorAll('.tag span').forEach(function (sp) {
                    existing.push(sp.textContent.trim().toLowerCase());
                });
                if (existing.indexOf(text.toLowerCase()) !== -1) {
                    return;
                }

                var span = document.createElement('span');
                span.className = 'tag';
                span.innerHTML = '<span>' + text.replace(/</g, '&lt;').replace(/>/g, '&gt;') + '</span><button type="button" aria-label="' + (i18n.remove || 'Remove') + '">&times;</button>';
                span.querySelector('button').addEventListener('click', function (e) {
                    e.stopPropagation();
                    span.remove();
                    syncEmails();
                });

                if (input) {
                    mailTagsContainer.insertBefore(span, input);
                    input.value = '';
                } else {
                    mailTagsContainer.appendChild(span);
                }
                syncEmails();
            }

            // Populate initial emails (showing the saved list is not an edit).
            var initialEmails = (mailHidden.value || '').split(',').map(function (e) { return e.trim(); }).filter(Boolean);
            populatingEmails = true;
            initialEmails.forEach(function (em) {
                addEmailTag(em);
            });
            populatingEmails = false;

            if (input) {
                input.addEventListener('keydown', function (e) {
                    if (e.key === 'Enter' || e.key === ',') {
                        e.preventDefault();
                        addEmailTag(input.value);
                    } else if (e.key === 'Backspace' && !input.value) {
                        var lastTag = input.previousElementSibling;
                        if (lastTag && lastTag.classList.contains('tag')) {
                            lastTag.remove();
                            syncEmails();
                        }
                    }
                });

                input.addEventListener('paste', function (e) {
                    var paste = (e.clipboardData || window.clipboardData).getData('text');
                    if (paste && (paste.indexOf(',') !== -1 || paste.indexOf('\n') !== -1 || paste.indexOf(';') !== -1)) {
                        e.preventDefault();
                        paste.split(/[\n,;]/).forEach(function (item) {
                            addEmailTag(item);
                        });
                    }
                });
            }

            mailTagsContainer.addEventListener('click', function () {
                if (input) input.focus();
            });
        }

        // Test email AJAX button
        var testEmailBtn = document.getElementById('testEmailBtn');
        if (testEmailBtn) {
            testEmailBtn.addEventListener('click', function () {
                var origHtml = testEmailBtn.innerHTML;
                testEmailBtn.disabled = true;
                testEmailBtn.innerHTML = '<svg class="i sm spin" aria-hidden="true"><use href="#i-refresh"/></svg> ' + (i18n.sending || 'Sending...');

                var data = new URLSearchParams();
                data.append('action', 'pothik_test_email');
                data.append('nonce', config.nonce || '');

                fetch(config.ajaxUrl || window.ajaxurl, {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8' },
                    body: data.toString()
                })
                .then(function (res) { return res.json(); })
                .then(function (res) {
                    testEmailBtn.disabled = false;
                    testEmailBtn.innerHTML = origHtml;
                    if (res && res.success) {
                        toast(res.data && res.data.message ? res.data.message : 'Test email sent.');
                    } else {
                        toast((res && res.data && res.data.message) ? res.data.message : 'Failed to send test email.');
                    }
                })
                .catch(function () {
                    testEmailBtn.disabled = false;
                    testEmailBtn.innerHTML = origHtml;
                    toast('Failed to send test email.');
                });
            });
        }

        // Rate limit range slider
        var rlSlider = document.getElementById('rl');
        var rlOutput = document.getElementById('rlo');
        var rlInput = document.getElementById('rateLimitInput');
        if (rlSlider && rlOutput && rlInput) {
            rlSlider.addEventListener('input', function () {
                rlOutput.textContent = rlSlider.value;
                rlInput.value = rlSlider.value;
                markDirty();
            });
        }

        // Single package shortcode picker
        var pkgSelect = document.getElementById('pkgCodeSelect');
        var singleCode = document.getElementById('singlePkgCode');
        var copyBtn = document.getElementById('copySinglePkgCode');
        if (pkgSelect && singleCode && copyBtn) {
            pkgSelect.addEventListener('change', function () {
                var code = '[hejazer_kafela_package id="' + pkgSelect.value + '"]';
                singleCode.textContent = code;
                copyBtn.setAttribute('data-pk-copy', code);
            });
        }
    }

    /* =========================================================
       SOFT NAVIGATION
       Moving between Hejazer Kafela screens fetches the next screen and
       swaps .pk-admin in place: no full page reload, the WordPress
       chrome stays, the URL / history / title / menu follow along.
       Anything unusual falls back to a normal page load.
       ========================================================= */

    function menuIsSlim() {
        if (document.body.classList.contains('folded')) {
            return true;
        }
        return document.body.classList.contains('auto-fold') && window.innerWidth > 782 && window.innerWidth <= 960;
    }

    function restoreFlyout(sub) {
        if (!sub || !sub._pkHome) {
            return;
        }
        sub.classList.remove('pk-wp-flyout', 'is-slim');
        sub.style.top = '';
        sub.style.left = '';
        var home = sub._pkHome;
        if (home.next && home.next.parentNode === home.parent) {
            home.parent.insertBefore(sub, home.next);
        } else if (home.parent) {
            home.parent.appendChild(sub);
        }
        delete sub._pkHome;
    }

    function placeFlyout(li) {
        if (window.innerWidth <= 782 || document.body.classList.contains('pothik-focus')) {
            return;
        }
        var sub = li.querySelector(':scope > .wp-submenu');
        if (!sub) {
            return;
        }
        var slim = menuIsSlim();
        if (!slim && li.classList.contains('wp-has-current-submenu')) {
            return;
        }
        document.querySelectorAll('body > .pk-wp-flyout').forEach(function (open) {
            if (open !== sub) {
                restoreFlyout(open);
            }
        });
        var wrap = document.getElementById('adminmenuwrap');
        var left = wrap ? wrap.getBoundingClientRect().right : (slim ? 36 : 160);
        if (!sub._pkHome) {
            sub._pkHome = { parent: li, next: sub.nextSibling };
        }
        document.body.appendChild(sub);
        sub.classList.add('pk-wp-flyout');
        sub.classList.toggle('is-slim', slim);
        var top = li.getBoundingClientRect().top;
        sub.style.left = left + 'px';
        sub.style.top = top + 'px';
        var height = sub.offsetHeight;
        if (top + height > window.innerHeight - 8) {
            sub.style.top = Math.max(8, window.innerHeight - height - 8) + 'px';
        }
    }

    function pinWpMenu() {
        if (window.__pothikWpMenuBound) {
            return;
        }
        window.__pothikWpMenuBound = true;
        var menu = document.getElementById('adminmenu');
        var wrap = document.getElementById('adminmenuwrap');
        if (!menu || !wrap) {
            return;
        }
        menu.querySelectorAll(':scope > li.menu-top').forEach(function (li) {
            li.addEventListener('mouseenter', function () {
                placeFlyout(li);
            });
            li.addEventListener('mouseleave', function (event) {
                var sub = li._pkHeld || null;
                var moved = document.querySelector('body > .pk-wp-flyout');
                if (moved && moved._pkHome && moved._pkHome.parent === li) {
                    sub = moved;
                    li._pkHeld = moved;
                }
                var to = event.relatedTarget;
                if (sub && to && (to === sub || sub.contains(to))) {
                    return;
                }
                restoreFlyout(sub);
                li._pkHeld = null;
            });
        });
        document.addEventListener('mouseout', function (event) {
            var sub = event.target && event.target.closest ? event.target.closest('body > .pk-wp-flyout') : null;
            if (!sub || !sub._pkHome) {
                return;
            }
            var to = event.relatedTarget;
            var li = sub._pkHome.parent;
            if (to && (sub.contains(to) || (li && li.contains(to)))) {
                return;
            }
            restoreFlyout(sub);
        });
        wrap.addEventListener('scroll', function () {
            document.querySelectorAll('body > .pk-wp-flyout').forEach(restoreFlyout);
        }, { passive: true });
    }

    function initShell() {
        pinWpMenu();
        // 1. Focus / Full-screen toggle
        var focusBtn = document.getElementById('focusBtn');
        if (focusBtn && !focusBtn.dataset.bound) {
            focusBtn.dataset.bound = 'true';
            focusBtn.addEventListener('click', function () {
                var isFocus = document.body.classList.toggle('pothik-focus');
                var span = focusBtn.querySelector('span');
                if (span) {
                    span.textContent = isFocus ? (i18n.showWpMenu || 'Show WP menu') : (i18n.wpMenu || 'WP menu');
                }
                focusBtn.setAttribute('aria-pressed', isFocus ? 'true' : 'false');
                toast(isFocus ? (i18n.focusEnabled || 'WordPress menu hidden — full-screen desk') : (i18n.focusDisabled || 'WordPress menu shown'));

                var fd = new FormData();
                fd.append('action', 'pothik_ui_pref');
                fd.append('key', 'focus');
                fd.append('value', isFocus ? '1' : '0');
                fd.append('nonce', config.nonce);
                fetch(config.ajax, { method: 'POST', body: fd });
            });
        }

        // Global shortcut Ctrl/Cmd+Shift+F
        if (!window.__pothikFocusShortcutBound) {
            window.__pothikFocusShortcutBound = true;
            document.addEventListener('keydown', function (e) {
                if ((e.ctrlKey || e.metaKey) && e.shiftKey && (e.key === 'F' || e.key === 'f')) {
                    e.preventDefault();
                    var btn = document.getElementById('focusBtn');
                    if (btn) btn.click();
                }
            });
        }

        // 2. Sidebar Mini Mode toggle
        var sideToggle = document.getElementById('sideToggle');
        var pkApp = document.getElementById('pkApp');
        if (sideToggle && !sideToggle.dataset.bound) {
            sideToggle.dataset.bound = 'true';
            sideToggle.addEventListener('click', function () {
                if (!pkApp) return;
                var isMini = pkApp.classList.toggle('mini');
                document.body.classList.toggle('pothik-side-mini', isMini);

                var fd = new FormData();
                fd.append('action', 'pothik_ui_pref');
                fd.append('key', 'side_mini');
                fd.append('value', isMini ? '1' : '0');
                fd.append('nonce', config.nonce);
                fetch(config.ajax, { method: 'POST', body: fd });
            });
        }

        var shell = document.querySelector('.pk-admin');
        if (shell) {
            shell.classList.add('is-js');
        }
        var sideOpen = document.getElementById('pkSideOpen');
        var sideScrim = document.getElementById('pkSideScrim');
        function closeSide() {
            document.body.classList.remove('pothik-side-open');
        }
        if (sideOpen && !sideOpen.dataset.bound) {
            sideOpen.dataset.bound = 'true';
            sideOpen.addEventListener('click', function () {
                document.body.classList.toggle('pothik-side-open');
            });
        }
        if (sideScrim && !sideScrim.dataset.bound) {
            sideScrim.dataset.bound = 'true';
            sideScrim.addEventListener('click', closeSide);
        }
        document.querySelectorAll('.pk-side a').forEach(function (link) {
            link.addEventListener('click', closeSide);
        });
        var current = document.querySelector('.pk-side .side-nav a.on');
        if (current && typeof current.scrollIntoView === 'function') {
            current.scrollIntoView({ block: 'nearest' });
        }

        document.querySelectorAll('[data-pk-seg]').forEach(function (group) {
            var name = group.getAttribute('data-bind') || '';
            var select = group.parentElement ? group.parentElement.querySelector('select[name="' + name + '"]') : null;
            if (!select || select.dataset.bound) {
                return;
            }
            select.dataset.bound = 'true';
            var hidden = document.createElement('input');
            hidden.type = 'hidden';
            hidden.name = select.name;
            hidden.value = select.value;
            select.disabled = true;
            select.after(hidden);
            group.addEventListener('click', function (event) {
                var button = event.target.closest('button');
                if (!button || !group.contains(button)) {
                    return;
                }
                group.querySelectorAll('button').forEach(function (item) {
                    item.classList.toggle('on', item === button);
                });
                hidden.value = button.getAttribute('data-v') || '';
                select.value = hidden.value;
                var form = group.closest('form');
                if (form) {
                    form.dispatchEvent(new Event('input', { bubbles: true }));
                }
            });
        });

        document.querySelectorAll('.pk-stepper [data-step], .stepper [data-step]').forEach(function (button) {
            if (button.dataset.bound) {
                return;
            }
            button.dataset.bound = 'true';
            button.addEventListener('click', function () {
                var input = button.parentElement ? button.parentElement.querySelector('input') : null;
                if (!input) {
                    return;
                }
                var next = Math.max(0, (parseInt(input.value, 10) || 0) + (parseInt(button.getAttribute('data-step'), 10) || 0));
                var max = input.getAttribute('max');
                if (max !== null && max !== '' && next > parseInt(max, 10)) {
                    next = parseInt(max, 10);
                }
                input.value = String(next);
                input.dispatchEvent(new Event('input', { bubbles: true }));
            });
        });

        document.querySelectorAll('form[data-pk-dirty]').forEach(function (form) {
            if (form.dataset.barBound) {
                return;
            }
            form.dataset.barBound = 'true';
            var bar = form.querySelector('[data-pk-savebar]');
            if (!bar) {
                return;
            }
            var show = function () {
                bar.classList.add('show');
            };
            form.addEventListener('input', show);
            form.addEventListener('change', show);
            var discard = form.querySelector('[data-pk-discard]');
            if (discard) {
                discard.addEventListener('click', function () {
                    window.location.reload();
                });
            }
        });
    }

    function menuCard(node) {
        return node && node.closest ? node.closest('.pkg, .dc') : null;
    }

    function closeKebab() {
        document.querySelectorAll('.menu-pop, .pk-menu-pop').forEach(function (pop) {
            pop.hidden = true;
            pop.style.top = '';
            pop.style.bottom = '';
            if (pop.previousElementSibling) {
                pop.previousElementSibling.setAttribute('aria-expanded', 'false');
            }
            var card = menuCard(pop);
            if (card) {
                card.classList.remove('has-menu-open');
            }
        });
    }

    // Kebab menus on every screen. Package list used to own this, so
    // departure cards never received the click.
    function initMenus() {
        pageOn(document, 'click', function (e) {
            var menuBtn = e.target.closest('[data-menu]');
            var insidePop = e.target.closest('.menu-pop, .pk-menu-pop');

            if (menuBtn) {
                e.preventDefault();
                e.stopPropagation();
                var pop = menuBtn.nextElementSibling || (menuBtn.parentElement ? menuBtn.parentElement.querySelector('.menu-pop, .pk-menu-pop') : null);
                if (!pop) {
                    return;
                }
                var open = pop.hidden;
                closeKebab();
                if (open) {
                    pop.hidden = false;
                    menuBtn.setAttribute('aria-expanded', 'true');
                    var card = menuCard(menuBtn);
                    if (card) {
                        card.classList.add('has-menu-open');
                    }
                    var rect = pop.getBoundingClientRect();
                    var winHeight = window.innerHeight || document.documentElement.clientHeight;
                    if (rect.top < 60) {
                        pop.style.top = 'calc(100% + 6px)';
                        pop.style.bottom = 'auto';
                    } else if (rect.bottom > winHeight) {
                        pop.style.top = 'auto';
                        pop.style.bottom = 'calc(100% + 6px)';
                    }
                }
                return;
            }

            if (!insidePop) {
                closeKebab();
            }
        });

        pageOn(document, 'keydown', function (e) {
            if (e.key === 'Escape') {
                closeKebab();
            }
        });
    }

    function lockReadonly() {
        if (!document.body.classList.contains('pothik-readonly')) {
            return;
        }
        var root = document.querySelector('.pk-admin') || document;
        root.querySelectorAll('form[method="post"], form:not([method])').forEach(function (form) {
            var method = (form.getAttribute('method') || 'get').toLowerCase();
            if (method !== 'post') {
                return;
            }
            form.querySelectorAll('input, textarea, select, button').forEach(function (el) {
                if (el.type === 'hidden') {
                    return;
                }
                el.disabled = true;
            });
        });
        root.querySelectorAll('.pk-savebar, .savebar').forEach(function (bar) {
            bar.hidden = true;
        });
    }

    function bootPage() {
        lockReadonly();
        readFlashes();
        checkAppbar();
        initShell();
        initCounts();
        initDesk();
        initMenus();
        initPackages();
        initEditor();
        initInquiries();
        initReceipt();
        initAnalytics();
        initSettings();
        if (typeof window.pothikProTeam === 'function') {
            window.pothikProTeam();
        }
        if (typeof window.pothikProActivity === 'function') {
            window.pothikProActivity();
        }
        if (typeof window.pothikProLead === 'function') {
            window.pothikProLead();
        }
        if (typeof window.pothikProPay === 'function') {
            window.pothikProPay();
        }
        if (typeof window.pothikProAgent === 'function') {
            window.pothikProAgent();
        }
        if (typeof window.pothikProDocs === 'function') {
            window.pothikProDocs();
        }
    }

    // URL of a Hejazer Kafela screen we can swap in, or null.
    function softUrl(href) {
        var url;
        try {
            url = new URL(href, window.location.href);
        } catch (err) {
            return null;
        }
        if (url.origin !== window.location.origin || !/\/wp-admin\/admin\.php$/.test(url.pathname)) {
            return null;
        }
        var page = url.searchParams.get('page') || '';
        if (page.indexOf('pothik') !== 0) {
            return null;
        }
        // Nonce / action links need a real page load.
        if (url.searchParams.has('_wpnonce') || url.searchParams.has('action')) {
            return null;
        }
        // Settings uses the media library, which WordPress only loads on that screen's own load.
        if (page === 'pothik-settings' && !(window.wp && window.wp.media)) {
            return null;
        }
        return url;
    }

    function hasUnsavedChanges() {
        if (dirtyForms.size > 0) {
            return true;
        }
        return pageGuards.some(function (isDirty) {
            try {
                return !!isDirty();
            } catch (err) {
                return false;
            }
        });
    }

    function markActiveTab(url) {
        var page = url.searchParams.get('page') || 'pothik';
        document.querySelectorAll('.pk-tabs a.pk-tab-btn, .side-nav a').forEach(function (a) {
            var target = softUrl(a.href);
            var tabPage = target ? (target.searchParams.get('page') || '') : '';
            var on = tabPage === page || (tabPage === 'pothik-package' && (page === 'pothik-packages' || page === 'pothik-package'));
            a.classList.toggle('on', on);
            if (on) {
                a.setAttribute('aria-current', 'page');
            } else {
                a.removeAttribute('aria-current');
            }
        });
    }

    // Keep the WordPress sidebar (current item, counts) in step with the new screen.
    function syncAdminMenu(doc) {
        var next = doc.getElementById('toplevel_page_pothik');
        var current = document.getElementById('toplevel_page_pothik');
        if (next && current) {
            current.replaceWith(document.importNode(next, true));
        }
    }

    var softRequest = null;
    var softSearch = window.location.search;

    function softGo(url, push) {
        var root = document.querySelector('.pk-admin');
        if (!root || !window.fetch || !window.DOMParser) {
            window.location.href = url.href;
            return;
        }
        if (hasUnsavedChanges() && !window.confirm(i18n.unsavedChanges || 'You have unsaved changes. Are you sure you want to leave?')) {
            return;
        }

        if (softRequest) {
            softRequest.abort();
        }
        var request = softRequest = new AbortController();
        root.classList.add('pk-is-loading');
        markActiveTab(url);

        fetch(url.href, { credentials: 'same-origin', signal: request.signal })
            .then(function (res) {
                // Logged out, error page, or redirected away from Hejazer Kafela: load it for real.
                if (!res.ok || (res.redirected && !softUrl(res.url))) {
                    throw new Error('pk-soft-fallback');
                }
                return res.text().then(function (html) {
                    return { html: html, url: res.url || url.href };
                });
            })
            .then(function (res) {
                var doc = new DOMParser().parseFromString(res.html, 'text/html');
                var next = doc.querySelector('.pk-admin');
                if (!next) {
                    throw new Error('pk-soft-fallback');
                }

                endPage();
                dirtyForms.clear();

                var fresh = document.importNode(next, true);
                fresh.classList.add('pk-enter');
                root.replaceWith(fresh);

                if (doc.title) {
                    document.title = doc.title;
                }
                syncAdminMenu(doc);

                var finalUrl = new URL(res.url, window.location.href);
                finalUrl.hash = url.hash;
                if (push) {
                    window.history.pushState({ pothik: true }, '', finalUrl.href);
                }
                softSearch = finalUrl.search;

                window.scrollTo(0, 0);
                bootPage();

                // Two frames: the new screen paints once hidden, then fades in.
                window.requestAnimationFrame(function () {
                    window.requestAnimationFrame(function () {
                        fresh.classList.remove('pk-enter');
                    });
                });
                var heading = fresh.querySelector('.pk-page-head h1');
                if (heading) {
                    heading.setAttribute('tabindex', '-1');
                    heading.focus({ preventScroll: true });
                }
                softRequest = null;
            })
            .catch(function (err) {
                if (err && err.name === 'AbortError') {
                    return;
                }
                window.location.href = url.href;
            });
    }

    document.addEventListener('click', function (e) {
        if (e.defaultPrevented || e.button !== 0 || e.metaKey || e.ctrlKey || e.shiftKey || e.altKey) {
            return;
        }
        var origin = e.target && e.target.nodeType === 1 ? e.target : (e.target && e.target.parentElement);
        var a = origin && origin.closest ? origin.closest('a[href]') : null;
        if (!a || (a.target && a.target !== '_self') || a.hasAttribute('download')) {
            return;
        }
        // Hejazer Kafela's own links, and the Hejazer Kafela items in the WordPress sidebar.
        if (!a.closest('.pk-admin') && !a.closest('#toplevel_page_pothik')) {
            return;
        }
        var url = softUrl(a.href);
        if (!url) {
            return;
        }
        // Same screen, only the #hash changes (e.g. Settings tabs): leave it to the page.
        if (url.search === window.location.search && url.hash) {
            return;
        }
        e.preventDefault();
        softGo(url, true);
    });

    window.addEventListener('popstate', function () {
        if (window.location.search === softSearch) {
            return; // Only the #hash changed.
        }
        var here = new URL(window.location.href);
        if ((here.searchParams.get('page') || '') === 'pothik-team' && document.getElementById('pkTeamData')) {
            teamApplyUrl(window.location.href);
            softSearch = window.location.search;
            return;
        }
        var url = softUrl(window.location.href);
        if (url) {
            softGo(url, false);
        } else {
            window.location.reload();
        }
    });

    /* Boot when DOM is ready */
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', bootPage);
    } else {
        bootPage();
    }
}());
(function () {
    document.addEventListener('click', function (e) {
        var btn = e.target.closest ? e.target.closest('[data-pk-lang]') : null;
        var config = window.pothikAdmin;
        if (!btn || !config) {
            return;
        }
        e.preventDefault();
        var lang = btn.getAttribute('data-pk-lang') === 'bn' ? 'bn' : 'en';
        document.cookie = 'pothik_lang=' + lang + '; path=/; max-age=31536000; SameSite=Lax' + (location.protocol === 'https:' ? '; Secure' : '');
        var fd = new FormData();
        fd.append('action', 'pothik_ui_pref');
        fd.append('key', 'lang');
        fd.append('value', lang);
        fd.append('nonce', config.nonce);
        fetch(config.ajax, { method: 'POST', body: fd, credentials: 'same-origin' }).then(function () { location.reload(); }, function () { location.reload(); });
    });
})();
