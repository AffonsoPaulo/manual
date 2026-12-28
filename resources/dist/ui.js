(function () {
    'use strict';

    var root    = document.documentElement;
    var shell   = document.querySelector('.manual-shell');
    var main    = document.querySelector('.manual-main');
    var article = document.querySelector('.manual-article');
    var phone   = window.matchMedia('(max-width: 720px)');
    var narrow  = window.matchMedia('(max-width: 1180px)');
    var calm    = window.matchMedia('(prefers-reduced-motion: reduce)');
    var mac     = /mac|iphone|ipad/i.test((navigator.userAgentData && navigator.userAgentData.platform) || navigator.platform);
    var texts   = {};

    try { texts = JSON.parse(shell.getAttribute('data-manual-texts')) || {}; } catch (e) { /* Custom view without texts. */ }

    /* ── Helpers ─────────────────────────────────────────────────────────────── */
    function text(key, replacements) {
        return Object.keys(replacements || {}).reduce(function (result, name) {
            return result.replace(':' + name, function () { return replacements[name]; });
        }, texts[key] || '');
    }

    function all(selector, parent) {
        return Array.prototype.slice.call((parent || document).querySelectorAll(selector));
    }

    /* Never interprets HTML: every child is a node or a text. */
    function create(tag, attributes, children) {
        var element = document.createElement(tag);

        Object.keys(attributes || {}).forEach(function (name) { element.setAttribute(name, attributes[name]); });
        [].concat(children || []).forEach(function (child) {
            if (child) { element.appendChild(typeof child === 'string' ? document.createTextNode(child) : child); }
        });

        return element;
    }

    /* The icons used here come drawn in a <template> of the layout. */
    function icon(name) {
        var template = document.querySelector('template[data-manual-icons]');
        var found = template && template.content.querySelector('.manual-icon-' + name);

        return found ? found.cloneNode(true) : null;
    }

    /* What the reader chose, kept in the browser. Storage may be blocked or full: then it applies to this page only. */
    var memory = {};
    var store = {
        get: function (key) {
            if (Object.prototype.hasOwnProperty.call(memory, key)) { return memory[key]; }
            try { return localStorage.getItem('manual-' + key); } catch (e) { return null; }
        },
        set: function (key, value) {
            try {
                if (value === null) { localStorage.removeItem('manual-' + key); } else { localStorage.setItem('manual-' + key, value); }
                delete memory[key];
            } catch (e) { memory[key] = value; }
        },
        object: function (key) { return parsed(store.get(key)); },
        list: function (key) { var value = parsed(store.get(key)); return Array.isArray(value) ? value : []; },
    };

    function parsed(json) {
        try { var value = JSON.parse(json); return value && typeof value === 'object' ? value : null; } catch (e) { return null; }
    }

    function isSafeUrl(url) {
        return typeof url === 'string' && /^https?:\/\//i.test(url);
    }

    function still() { return calm.matches || root.getAttribute('data-animations') === 'off'; }

    var easing = 'cubic-bezier(.22, 1, .36, 1)';

    /* At its own height, which is the one to measure. */
    function settle(box) {
        if (box.moving) { box.moving.cancel(); }
        box.moving = null;
        box.removeAttribute('data-moving');
    }

    /* What is below follows, instead of jumping. */
    function resize(box, from, to, done) {
        box.setAttribute('data-moving', '');
        box.moving = box.animate([{ height: from + 'px' }, { height: to + 'px' }], { duration: 240, easing: easing });
        box.moving.onfinish = function () { settle(box); if (done) { done(); } };
    }

    var toastTimer = 0;
    var toastBox = document.body.appendChild(create('div', { 'class': 'manual-toast', role: 'status' }));

    function toast(message) {
        toastBox.textContent = message;
        clearTimeout(toastTimer);
        toastTimer = setTimeout(function () { toastBox.textContent = ''; }, 3800);
    }

    function copyByHand(value) {
        var active = document.activeElement;
        var field = document.body.appendChild(create('textarea', { 'class': 'manual-visually-hidden', readonly: '' }));
        var done = false;

        field.value = value;
        field.style.whiteSpace = 'pre'; /* Otherwise some browsers join the lines. */
        field.focus({ preventScroll: true });
        field.select();
        try { done = document.execCommand('copy'); } catch (e) { /* The message says what to do. */ }
        field.remove();
        if (active) { active.focus({ preventScroll: true }); }

        return done ? Promise.resolve() : Promise.reject();
    }

    function copy(value, message, button) {
        function failed() { toast(text('copyFailed', { keys: (mac ? '⌘' : 'Ctrl') + ' + C' })); }

        /* The clipboard is only available in https and in localhost, and internal systems often have neither. */
        (navigator.clipboard ? navigator.clipboard.writeText(value) : copyByHand(value)).then(function () {
            toast(message);
            var before = button && button.querySelector('.manual-icon');
            var done = before && icon('check');
            if (!done || button.hasAttribute('data-copied')) { return; }

            button.setAttribute('data-copied', '');
            done.classList.add('manual-icon-done');
            before.replaceWith(done);
            setTimeout(function () { done.replaceWith(before); button.removeAttribute('data-copied'); }, 1800);
        }, failed);
    }

    /* A marker that slides to the element. When it was not visible, it appears in place. */
    function glide(host, element, name, jump) {
        var marker = host.querySelector(':scope > .manual-glide-' + name);

        if (!marker) { marker = create('i', { 'class': 'manual-glide manual-glide-' + name, 'aria-hidden': 'true' }); host.prepend(marker); }
        if (!element || !element.offsetParent) { marker.removeAttribute('data-on'); return marker; }

        var from = host.getBoundingClientRect();
        var to   = element.getBoundingClientRect();

        jump = jump || !marker.hasAttribute('data-on');
        if (jump) { marker.style.transitionProperty = 'opacity'; }
        marker.style.translate = (to.left - from.left - host.clientLeft + host.scrollLeft) + 'px ' + (to.top - from.top - host.clientTop + host.scrollTop) + 'px';
        marker.style.width = to.width + 'px';
        marker.style.height = to.height + 'px';
        if (jump) { void marker.offsetWidth; marker.style.transitionProperty = ''; }
        marker.setAttribute('data-on', '');

        return marker;
    }

    /* Changes the whole screen at once. With an origin, the new one opens in a circle from it. */
    var switches = 0;

    function transition(change, origin) {
        if (still() || !document.startViewTransition) { change(); return; }

        var number = ++switches;
        root.setAttribute('data-switching', origin ? 'circle' : 'fade');
        var view = document.startViewTransition(change);
        view.ready.catch(function () { /* The page was hidden or changed again. */ });

        if (origin) {
            var box = origin.getBoundingClientRect();
            var x = box.left + box.width / 2;
            var y = box.top + box.height / 2;
            var radius = Math.hypot(Math.max(x, innerWidth - x), Math.max(y, innerHeight - y));

            view.ready.then(function () {
                root.animate(
                    { clipPath: ['circle(0 at ' + x + 'px ' + y + 'px)', 'circle(' + radius + 'px at ' + x + 'px ' + y + 'px)'] },
                    { duration: 420, easing: 'cubic-bezier(.4, 0, .2, 1)', pseudoElement: '::view-transition-new(root)' }
                );
            }).catch(function () { /* The same. */ });
        }

        view.finished.finally(function () { if (number === switches) { root.removeAttribute('data-switching'); } });
    }

    /* ── Menu ────────────────────────────────────────────────────────────────── */
    var sidebar = document.querySelector('.manual-sidebar');
    var closeSidebar = function () { /* Replaced when there is a menu. */ };

    (function initSidebar() {
        var toggle  = document.querySelector('[data-sidebar-toggle]');
        var openLabel = toggle && toggle.getAttribute('aria-label');
        var show    = document.querySelector('[data-sidebar-show]');
        var hide    = document.querySelector('[data-sidebar-hide]');
        var overlay = document.querySelector('[data-sidebar-overlay]');
        var behind  = all('.manual-main, .manual-topbar, .manual-skip-link');

        if (!sidebar) { return; }

        /* On large screens the menu belongs to the page, and hiding it is a choice that is kept. */
        function setVisible(visible) {
            root.toggleAttribute('data-menu', !visible);
            if (!visible) { root.setAttribute('data-menu', 'closed'); }
            store.set('menu', visible ? null : 'closed');
            refresh();
        }

        /* On small ones it opens over the page. */
        function setOpen(open) {
            sidebar.toggleAttribute('data-open', open);
            if (overlay) { overlay.toggleAttribute('data-visible', open); }
            behind.forEach(function (element) { element.inert = open; });
            document.body.style.overflow = open ? 'hidden' : '';
            refresh();
        }

        function refresh() {
            var visible = phone.matches ? sidebar.hasAttribute('data-open') : root.getAttribute('data-menu') !== 'closed';
            var label = phone.matches ? openLabel : text(visible ? 'navHide' : 'navShow');

            [toggle, show, hide].forEach(function (button) { if (button) { button.setAttribute('aria-expanded', String(visible)); } });
            if (toggle && label) { toggle.setAttribute('aria-label', label); toggle.title = label; }
        }

        closeSidebar = function () {
            if (!sidebar.hasAttribute('data-open')) { return false; }
            setOpen(false);
            if (toggle) { toggle.focus(); }
            return true;
        };

        if (toggle) {
            toggle.addEventListener('click', function () {
                if (!phone.matches) { setVisible(root.getAttribute('data-menu') === 'closed'); return; }

                setOpen(true);
                var button = sidebar.querySelector('[data-sidebar-close]');
                if (button) { button.focus(); }
            });
        }

        if (hide) { hide.addEventListener('click', function () { setVisible(false); if (show) { show.focus({ preventScroll: true }); } }); }
        if (show) { show.addEventListener('click', function () { setVisible(true); if (hide) { hide.focus({ preventScroll: true }); } }); }

        all('[data-sidebar-close], [data-sidebar-overlay]').forEach(function (element) { element.addEventListener('click', closeSidebar); });
        phone.addEventListener('change', function () { setOpen(false); });
        /* The Back button may restore the page with the menu open. */
        window.addEventListener('pageshow', function (e) {
            if (!e.persisted) { return; }
            root.toggleAttribute('data-menu', store.get('menu') === 'closed');
            if (store.get('menu') === 'closed') { root.setAttribute('data-menu', 'closed'); }
            setOpen(false);
        });
        refresh();
    }());

    (function initNavigation() {
        var nav  = document.querySelector('.manual-nav');
        var body = document.querySelector('.manual-sidebar-body');

        if (!nav || !body) { return; }

        /* Sections the reader closed or opened, for as long as the tab is open. */
        var chosen = {};
        try { chosen = parsed(sessionStorage.getItem('manual-sections')) || {}; } catch (e) { /* Starts again on each page. */ }

        /* With the names of the sections around it, because two of them may have an "Examples". */
        function nameOf(button) {
            var names = [];
            for (var group = button.closest('.manual-nav-group'); group; group = group.parentElement.closest('.manual-nav-group')) {
                names.unshift(group.querySelector('.manual-nav-row').textContent.trim());
            }
            return names.join(' / ');
        }
        function listOf(button) { return button.closest('.manual-nav-group').querySelector('.manual-nav-children'); }

        /* The color of the marker is the one of the section it is in. */
        function mark(jump) {
            var current = nav.querySelector('[aria-current]');
            var marker  = glide(nav, current, 'current', jump);
            var section = current && current.closest('[class*="manual-color-"]');
            var color   = section && section.className.match(/manual-color-\w+/);
            marker.className = 'manual-glide manual-glide-current' + (color ? ' ' + color[0] : '');
        }

        function fold(list, open) {
            var from = list.hidden ? 0 : list.offsetHeight;

            if (list.running) { list.running.cancel(); list.running = null; }
            list.hidden = false;
            if (still()) { list.hidden = !open; mark(true); return; }

            var to = open ? list.scrollHeight : 0;
            list.style.overflow = 'hidden';
            list.running = list.animate(
                [{ height: from + 'px', opacity: open ? 0 : 1 }, { height: to + 'px', opacity: open ? 1 : 0 }],
                { duration: 240, easing: easing }
            );
            list.running.onfinish = function () { list.running = null; list.style.overflow = ''; list.hidden = !open; mark(true); };
        }

        all('[data-nav-toggle]', nav).forEach(function (button) {
            var saved = chosen[nameOf(button)];
            var list  = listOf(button);

            /* Without this script, every section is open. */
            if (list.hasAttribute('data-folded')) { list.hidden = true; list.removeAttribute('data-folded'); }

            if (saved !== undefined && !button.closest('.manual-nav-group').hasAttribute('data-current')) {
                button.setAttribute('aria-expanded', String(saved));
                list.hidden = !saved;
            }

            button.addEventListener('click', function () {
                var open = button.getAttribute('aria-expanded') !== 'true';
                button.setAttribute('aria-expanded', String(open));
                chosen[nameOf(button)] = open;
                try { sessionStorage.setItem('manual-sections', JSON.stringify(chosen)); } catch (e) { /* Applies to this page only. */ }
                fold(listOf(button), open);
            });
        });

        var current = nav.querySelector('[aria-current="page"]');

        if (current) {
            var item = current.getBoundingClientRect();
            var view = body.getBoundingClientRect();
            if (item.bottom > view.bottom - 8) { body.scrollTop += item.top - view.top - view.height / 3; }
        }

        mark(true);
        new ResizeObserver(function () { mark(true); }).observe(nav);

        if (window.matchMedia('(hover: hover)').matches) {
            nav.addEventListener('pointerover', function (e) {
                var item = e.target.closest('.manual-nav-item');
                if (item) { glide(nav, item, 'hover'); }
            });
            nav.addEventListener('pointerleave', function () { glide(nav, null, 'hover'); });
        }
    }());

    /* ── Theme and reading settings ──────────────────────────────────────────── */
    (function initTheme() {
        var system  = window.matchMedia('(prefers-color-scheme: dark)');
        var initial = root.getAttribute('data-default-theme') || '';
        var buttons = all('[data-theme-toggle]');
        var names   = { light: 'themeLight', dark: 'themeDark', system: 'themeSystem' };

        function chosen() {
            var value = buttons.length ? store.get('theme') : null;
            return names[value] ? value : initial || 'system';
        }

        /* From the system, the first click leads to the opposite theme, so that the screen always changes. */
        function following(theme) {
            var opposite = system.matches ? 'light' : 'dark';
            return theme === 'system' ? opposite : theme === opposite ? (opposite === 'dark' ? 'light' : 'dark') : 'system';
        }

        function refresh() {
            var theme = chosen();
            var label = text('theme', { name: text(names[theme]) });

            if (theme === 'system') { root.removeAttribute('data-theme'); } else { root.setAttribute('data-theme', theme); }

            buttons.forEach(function (button) {
                all('.manual-icon', button).forEach(function (drawing) {
                    drawing.toggleAttribute('hidden', !drawing.classList.contains('manual-icon-' + theme));
                });
                button.hidden = false;
                button.title = label;
                button.setAttribute('aria-label', label + '. ' + text('themeNext', { name: text(names[following(theme)]) }));
            });
        }

        buttons.forEach(function (button) {
            button.addEventListener('click', function () {
                var next = following(chosen());
                store.set('theme', next === 'system' && !initial ? null : next);

                /* Back to the system only the icon changes, so a notice says it. */
                if (next !== 'system') { transition(refresh, button); } else { refresh(); toast(text('theme', { name: text('themeSystem') })); }
            });
        });

        system.addEventListener('change', refresh);
        /* The Back button may restore a page from before the theme was changed. */
        window.addEventListener('pageshow', function (e) { if (e.persisted) { refresh(); } });
        refresh();
    }());

    all('[data-reading-settings]').forEach(function (menu) {
        function choose(selector, attribute, key, initial) {
            function check() { all(selector, menu).forEach(function (input) { input.checked = input.value === (root.getAttribute(attribute) || initial); }); }

            check();
            window.addEventListener('pageshow', function (e) {
                if (!e.persisted || !store.get(key)) { return; }
                root.setAttribute(attribute, store.get(key));
                check();
                fitBlocks();
            });
            all(selector, menu).forEach(function (input) {
                input.addEventListener('change', function () {
                    store.set(key, input.value);
                    transition(function () { root.setAttribute(attribute, input.value); fitBlocks(); });
                    /* The settings exist twice, one for each header. */
                    all(selector).forEach(function (other) { other.checked = other.value === input.value; });
                });
            });
        }

        choose('[data-reader-size]', 'data-text-size', 'text-size', 'medium');
        choose('[data-reader-width]', 'data-width', 'width', 'wide');
        menu.hidden = false;
        menu.querySelector('form').addEventListener('submit', function (e) { e.preventDefault(); });
    });

    /* ── Menus that open under a button ──────────────────────────────────────── */
    function closeOutside(menu) {
        document.addEventListener('click', function (e) { if (!menu.contains(e.target)) { menu.open = false; } });
        menu.addEventListener('focusout', function (e) {
            if (e.relatedTarget && !menu.contains(e.relatedTarget)) { menu.open = false; }
        });
        menu.addEventListener('keydown', function (e) {
            if (e.key === 'Escape' && menu.open) {
                e.stopPropagation();
                menu.open = false;
                menu.querySelector('summary').focus();
            }
        });
        /* The Back button may restore the page with the menu open. */
        window.addEventListener('pageshow', function (e) { if (e.persisted) { menu.open = false; } });
    }

    all('details[data-manual-menu]').forEach(closeOutside);

    /* ── Code and tables ─────────────────────────────────────────────────────── */
    var tabGroups = [];

    /* Each line becomes an element, so that what continues below starts further in than the line. */
    function splitLines(code) {
        var lines = [];
        var path = [];

        function startLine() {
            var line = create('span', { 'class': 'manual-code-line' });
            var parent = line;
            path = path.map(function (element) { parent = parent.appendChild(element.cloneNode(false)); return parent; });
            lines.push(line);
        }

        function add(node) { (path[path.length - 1] || lines[lines.length - 1]).appendChild(node); }

        function visit(node) {
            if (node.nodeType !== Node.TEXT_NODE) {
                var element = node.cloneNode(false);
                add(element);
                path.push(element);
                Array.prototype.slice.call(node.childNodes).forEach(visit);
                path.pop();
                return;
            }

            node.data.split('\n').forEach(function (part, i, parts) {
                /* Options such as --tag are not broken after the hyphens. */
                part.split(/((?:^|(?<=[\s(]))--?[\w-]{1,28})/).forEach(function (piece, n) {
                    if (piece) { add(n % 2 ? create('span', { 'class': 'manual-code-word' }, piece) : document.createTextNode(piece)); }
                });
                if (i < parts.length - 1) { add(document.createTextNode('\n')); startLine(); }
            });
        }

        var source = Array.prototype.slice.call(code.childNodes);
        startLine();
        source.forEach(visit);
        if (lines.length > 1 && !lines[lines.length - 1].textContent) { lines.pop(); }
        markedLines(code.closest('.manual-code'), lines.length).forEach(function (number) { lines[number - 1].setAttribute('data-marked', ''); lines[number - 1].setAttribute('role', 'mark'); });

        lines.forEach(function (line) { line.style.setProperty('--indent', line.textContent.match(/^ */)[0].length + 2 + 'ch'); });
        code.replaceChildren.apply(code, lines);
        code.setAttribute('data-lines', '');
    }

    /* "2,4-6" in the options of the code. */
    function markedLines(block, count) {
        var numbers = [];

        ((block && block.getAttribute('data-mark')) || '').split(',').forEach(function (part) {
            var range = part.match(/^\s*(\d+)(?:-(\d+))?\s*$/);
            for (var i = range ? Math.max(1, Number(range[1])) : 1, last = range ? Math.min(count, Number(range[2] || range[1])) : 0; i <= last; i++) { numbers.push(i); }
        });

        return numbers;
    }

    all('.manual-code[data-mark] code').forEach(splitLines);

    all('.manual-code').forEach(function (block) {
        var head = block.querySelector('.manual-code-head');
        var code = block.querySelector('code');

        if (!head || !code) { return; }

        var wrap = head.appendChild(create('button', { type: 'button', 'class': 'manual-code-button', 'data-wrap': '', hidden: '', 'aria-label': text('wrap'), title: text('wrap') }, icon('wrap-text')));
        var button = head.appendChild(create('button', { type: 'button', 'class': 'manual-code-button', 'aria-label': text('copyLabel'), title: text('copyLabel') }, icon('copy')));

        wrap.addEventListener('click', function () {
            block.setAttribute('data-chosen', block.hasAttribute('data-wrapped') ? 'scroll' : 'wrap');
            block.querySelector('pre').scrollLeft = 0;
            fitBlocks();
        });
        button.addEventListener('click', function () { copy(code.textContent.replace(/\n$/, ''), text('codeCopied'), button); });
    });

    all('.manual-table-wrap').forEach(function (wrap) {
        var table = create('div', { 'class': 'manual-table' });
        wrap.replaceWith(table);
        table.appendChild(wrap);
    });

    /* The last choice applies to every group with the same name, on this page and on the others. */
    all('.manual-tabs').forEach(function (group, number) {
        var panels = all(':scope > [data-tab]', group);
        var isCode = panels.length > 0 && panels[0].classList.contains('manual-code');
        if (!panels.length) { return; }

        var names  = panels.map(function (panel) { return panel.getAttribute('data-tab'); });
        var list   = create('div', { 'class': 'manual-tabs-list', role: 'tablist', 'aria-label': text(isCode ? 'codeTabs' : 'tabs') });

        var tabs = panels.map(function (panel, i) {
            panel.id = 'manual-tab-panel-' + number + '-' + i;
            panel.setAttribute('role', 'tabpanel');
            if (!isCode) { panel.tabIndex = 0; }
            panel.setAttribute('aria-labelledby', 'manual-tab-' + number + '-' + i);

            return list.appendChild(create('button', { type: 'button', role: 'tab', id: 'manual-tab-' + number + '-' + i, 'aria-controls': panel.id }, names[i]));
        });

        var entry = {
            group: group,
            names: names,
            panels: panels,
            show: function (position) {
                tabs.forEach(function (tab, i) {
                    tab.setAttribute('aria-selected', String(i === position));
                    tab.tabIndex = i === position ? 0 : -1;
                    panels[i].hidden = i !== position;
                });

                var tab = tabs[position];
                if (tab.offsetLeft < list.scrollLeft || tab.offsetLeft + tab.offsetWidth > list.scrollLeft + list.clientWidth) { list.scrollLeft = tab.offsetLeft - 20; }
            },
            /* From the side of the tab that was chosen. The button that copies the code does not move. */
            enter: function (position, side) {
                all(isCode ? ':scope pre' : ':scope > *', panels[position]).forEach(function (part) {
                    part.animate([{ opacity: 0, translate: side * 12 + 'px 0' }, { opacity: 1, translate: '0 0' }], { duration: 240, easing: easing });
                });
            },
            mark: function (jump) { glide(list, list.querySelector('[aria-selected="true"]'), 'tab', jump); },
        };

        function choose(position, focus) {
            var top = group.getBoundingClientRect().top;
            var name = names[position];
            var height = group.offsetHeight;
            var below = [];
            settle(group);

            tabGroups.forEach(function (other) {
                var same = other === entry ? position : other.names.indexOf(name);
                if (same === -1) { return; }
                var before = other.panels.findIndex(function (panel) { return !panel.hidden; });
                /* The ones above only make this one move. */
                if (other.group !== group && group.compareDocumentPosition(other.group) === Node.DOCUMENT_POSITION_FOLLOWING) {
                    settle(other.group);
                    below.push([other.group, other.group.offsetHeight]);
                }
                other.show(same);
                if (before !== same && !still()) { other.enter(same, before < same ? 1 : -1); }
            });
            store.set('tabs', JSON.stringify([name].concat(store.list('tabs').filter(function (item) { return item !== name; })).slice(0, 20)));
            fitBlocks(true);
            /* Groups above may have changed height. This one stays under the pointer. */
            window.scrollBy({ top: group.getBoundingClientRect().top - top, behavior: 'instant' });
            below.concat([[group, height]]).forEach(function (item) {
                if (!still() && item[0].offsetHeight !== item[1]) { resize(item[0], item[1], item[0].offsetHeight); }
            });
            if (focus) { tabs[position].focus({ preventScroll: true }); }
        }

        tabs.forEach(function (tab, i) { tab.addEventListener('click', function () { choose(i); }); });
        list.addEventListener('keydown', function (e) {
            var i = tabs.indexOf(e.target.closest('[role="tab"]'));
            var next = { ArrowRight: (i + 1) % tabs.length, ArrowLeft: (i - 1 + tabs.length) % tabs.length, Home: 0, End: tabs.length - 1 }[e.key];
            if (i !== -1 && next !== undefined) { e.preventDefault(); choose(next, true); }
        });

        group.prepend(list);
        group.setAttribute('data-ready', '');
        tabGroups.push(entry);

        var saved = store.list('tabs').filter(function (name) { return names.indexOf(name) !== -1; })[0];
        entry.show(saved === undefined ? 0 : names.indexOf(saved));
    });

    all('.manual-details > summary').forEach(function (summary) {
        var block = summary.parentNode;

        summary.addEventListener('click', function (e) {
            if (still()) { return; }
            e.preventDefault();

            var from = block.offsetHeight;
            var open = !block.open || block.hasAttribute('data-closing');
            settle(block);
            /* It closes at the end, or its content would disappear first. */
            block.toggleAttribute('data-closing', !open);
            block.open = true;
            resize(block, from, open ? block.offsetHeight : summary.offsetHeight + block.offsetHeight - block.clientHeight, function () {
                if (!open) { block.open = false; block.removeAttribute('data-closing'); }
            });
            all(':scope > :not(summary)', block).forEach(function (content) {
                content.animate([{ opacity: open ? 0 : 1 }, { opacity: open ? 1 : 0 }], { duration: 240, easing: easing });
            });
        });
    });

    /* What an address points to may be inside a closed block or in another tab. */
    function reveal() {
        var target = null;
        var changed = false;

        try { target = document.getElementById(decodeURIComponent(location.hash.slice(1))); } catch (e) { /* Not an address of ours. */ }

        for (var element = target; element && element !== article; element = element.parentElement) {
            if (element.matches('details:not([open])')) { element.open = changed = true; }
            if (!element.hidden) { continue; }
            tabGroups.forEach(function (group) {
                var position = group.panels.indexOf(element);
                if (position !== -1) { group.show(position); changed = true; }
            });
        }

        if (changed) { fitBlocks(true); target.scrollIntoView(); }
    }

    if (article) {
        window.addEventListener('hashchange', reveal);
        /* The same address again does not change it. */
        document.addEventListener('click', function (e) { if (e.target.closest('a[href^="#"]')) { setTimeout(reveal); } });
        article.addEventListener('toggle', function () { fitBlocks(true); }, true);
        window.addEventListener('beforeprint', function () { all('.manual-details:not([open])').forEach(function (block) { block.open = true; block.setAttribute('data-printed', ''); }); });
        window.addEventListener('afterprint', function () { all('[data-printed]').forEach(function (block) { block.open = false; block.removeAttribute('data-printed'); }); });
        if (location.hash) { setTimeout(reveal); }
    }

    /* Decides, for each block wider than the text, between scrolling, wrapping and using the space beside. */
    function fitBlocks(slide) {
        var blocks = all('.manual-code, .manual-table');

        blocks.forEach(function (block) { block.removeAttribute('data-wrapped'); block.removeAttribute('data-expanded'); });
        var fits = blocks.map(function (block) { var box = block.lastElementChild; return box.scrollWidth <= box.clientWidth + 1; });

        blocks.forEach(function (block, i) {
            var isCode = block.classList.contains('manual-code');
            var mode = fits[i] ? 'scroll' : isCode
                ? block.getAttribute('data-chosen') || block.getAttribute('data-overflow') || root.getAttribute('data-code')
                : root.getAttribute('data-table');
            var code = isCode && mode === 'wrap' && block.querySelector('code');

            if (code && !code.hasAttribute('data-lines')) { splitLines(code); }
            block.toggleAttribute('data-wrapped', mode === 'wrap');
            block.toggleAttribute('data-expanded', mode === 'wide');
        });

        blocks.forEach(function (block) {
            var button = block.querySelector('[data-wrap]');
            if (!button) { return; }

            var box = block.lastElementChild;
            var wrapped = block.hasAttribute('data-wrapped');
            button.hidden = !wrapped && box.scrollWidth <= box.clientWidth + 1;
            button.setAttribute('aria-pressed', String(wrapped));
        });

        tabGroups.forEach(function (group) { group.mark(slide !== true); });
        markScroll();
    }

    /* Only what scrolls stops the Tab key and has a shadow. */
    function markScroll() {
        all('.manual-code > pre, .manual-table > .manual-table-wrap').forEach(function (box) {
            var hidden = box.scrollWidth - box.clientWidth;
            var block = box.parentElement;

            block.toggleAttribute('data-scrolls', hidden > 1);
            block.toggleAttribute('data-hidden-before', hidden > 1 && box.scrollLeft > 1);
            block.toggleAttribute('data-hidden-after', hidden > 1 && box.scrollLeft < hidden - 1);

            if (hidden > 1) {
                box.tabIndex = 0;
                box.setAttribute('role', 'region');
                box.setAttribute('aria-label', text(box.tagName === 'PRE' ? 'codeScroll' : 'tableScroll'));
            } else {
                ['tabindex', 'role', 'aria-label'].forEach(function (name) { box.removeAttribute(name); });
            }
        });
    }

    if (main) {
        var width = 0;
        main.addEventListener('scroll', function () { requestAnimationFrame(markScroll); }, { passive: true, capture: true });
        new ResizeObserver(function () { if (main.clientWidth !== width) { width = main.clientWidth; fitBlocks(); } }).observe(main);
        if (document.fonts) { document.fonts.ready.then(function () { fitBlocks(); }); }
    }

    /* ── Headings and buttons of the page ────────────────────────────────────── */
    all('.manual-article:not(.manual-home) :is(h1, h2, h3, h4, h5, h6)[id]').forEach(function (heading) {
        var anchor = heading.appendChild(create('a', { href: '#' + encodeURIComponent(heading.id), 'class': 'manual-heading-anchor', 'aria-label': text('anchorLabel') }, '#'));
        anchor.addEventListener('click', function () { copy(anchor.href, text('linkCopied')); });
    });

    all('[data-copy-page]').forEach(function (button) {
        var source = document.querySelector('template[data-page-markdown]');
        var isLink = button.getAttribute('data-copy-page') === 'link';

        if (!isLink && !source) { return; }

        button.hidden = false;
        button.addEventListener('click', function () {
            copy(isLink ? location.href.split('#')[0] : source.content.textContent, text(isLink ? 'linkCopied' : 'pageCopied'), button);
        });
    });

    all('[data-to-top]').forEach(function (link) {
        link.addEventListener('click', function (e) {
            e.preventDefault();
            window.scrollTo({ top: 0, behavior: still() ? 'auto' : 'smooth' });
            main.focus({ preventScroll: true });
        });
    });

    /* An image linked to itself opens larger. The versions for each theme come along. */
    if (article) {
        article.addEventListener('click', function (e) {
            var link = e.target.closest('a[data-manual-zoom]');
            if (!link || e.ctrlKey || e.metaKey || e.shiftKey) { return; }

            e.preventDefault();
            var images = all('img', link).map(function (image) {
                var larger = image.cloneNode();
                ['width', 'height'].forEach(function (name) { larger.removeAttribute(name); });
                return larger;
            });
            var dialog = document.body.appendChild(create('dialog', { 'class': 'manual-dialog manual-zoom', 'aria-label': images[0].alt }, [
                create('button', { type: 'button', 'class': 'manual-icon-button', 'aria-label': text('close'), 'data-dialog-close': '' }, icon('x')),
                create('div', {}, images),
            ]));
            dialog.addEventListener('click', function (event) { if (event.target.tagName === 'IMG') { dialog.close(); } });
            dialog.addEventListener('close', function () { setTimeout(function () { dialog.remove(); }, 300); });
            dialog.showModal();
        });
    }

    /* ── Videos ──────────────────────────────────────────────────────────────── */
    /* Without JavaScript, the player of the browser is used. The one of YouTube and of Vimeo belongs to them. */
    function player(video, number) {
        var box    = video.parentNode;
        var wanted = (shell.getAttribute('data-video-controls') || '').split(' ');
        var skip   = 5;
        var frame  = 0;
        var rest   = 0;
        var only   = false;

        function clock(seconds) {
            var whole = Math.floor(seconds || 0);
            var parts = [Math.floor(whole / 60) % 60, whole % 60];
            if (whole >= 3600) { parts.unshift(Math.floor(whole / 3600)); }

            return parts.map(function (part, i) { return i && part < 10 ? '0' + part : String(part); }).join(':');
        }

        /* Some recordings do not tell how long they are. */
        function total() { return isFinite(video.duration) ? video.duration : 0; }

        function control(name, action) {
            var button = create('button', { type: 'button', 'class': 'manual-code-button' }, icon(name));
            button.addEventListener('click', action);

            return button;
        }

        function show(button, name, label) {
            button.replaceChildren(icon(name) || '');
            button.setAttribute('aria-label', label);
            button.title = label;
        }

        function range(name, max) {
            return create('input', { type: 'range', 'class': 'manual-video-range', min: 0, max: max, step: 'any', value: 0, 'aria-label': text(name) });
        }

        /* A file of another site opens instead, because browsers do not save it. */
        function download() {
            var url  = new URL(video.src);
            var link = create('a', { href: url.href.replace(/#.*$/, ''), 'class': 'manual-video-action' }, [icon('download'), text('videoDownload')]);

            if (url.origin === location.origin) { link.download = decodeURIComponent(url.pathname.split('/').pop()); }
            else { link.target = '_blank'; link.rel = 'noopener'; }
            link.addEventListener('click', function () { settings.open = false; });

            return link;
        }

        function small() {
            if (!document.pictureInPictureEnabled || !video.requestPictureInPicture) { return null; }
            var button = create('button', { type: 'button', 'class': 'manual-video-action' }, [icon('picture-in-picture-2'), text('videoPip')]);

            button.addEventListener('click', function () {
                settings.open = false;
                (document.pictureInPictureElement === video ? document.exitPictureInPicture() : video.requestPictureInPicture())
                    .catch(function () { /* Not allowed, or the video did not load yet. */ });
            });

            return button;
        }

        /* Says what is under the pointer, or what the keys chose. */
        function slider(input, label) {
            var tip = create('span', { 'class': 'manual-video-tip', 'aria-hidden': 'true' });

            function tell(part) {
                tip.textContent = label(part);
                /* The handle, 12px wide, never leaves the line. */
                tip.style.left = 6 + part * (input.offsetWidth - 12) + 'px';
            }

            input.addEventListener('pointermove', function (e) {
                tell(Math.max(0, Math.min(1, (e.clientX - input.getBoundingClientRect().left - 6) / (input.offsetWidth - 12))));
            });
            ['input', 'focus', 'keyup'].forEach(function (name) {
                input.addEventListener(name, function () { tell(input.value / input.max); });
            });

            return create('span', { 'class': 'manual-video-slider' }, [input, tip]);
        }

        function fill(input, value, max) {
            input.max = max || 1;
            input.value = value;
            input.style.setProperty('--filled', (max ? Math.min(100, value / max * 100) : 0) + '%');
        }

        function toggle() {
            if (!video.paused) { video.pause(); return; }
            var playing = video.play();
            if (playing) { playing.catch(function () { /* "error" tells it. */ }); }
        }

        function seek(seconds) {
            if (total()) { video.currentTime = Math.max(0, Math.min(total(), seconds)); }
            move();
        }

        function has(name) { return wanted.indexOf(name) !== -1; }

        function full() {
            if (!has('fullscreen')) { return; }
            if (document.fullscreenElement === box) { document.exitFullscreen(); }
            else if (box.requestFullscreen) { box.requestFullscreen().catch(function () { /* Not allowed here. */ }); }
            /* The iPhone only opens the video itself. */
            else if (video.webkitEnterFullscreen) { video.webkitEnterFullscreen(); }
        }

        var play     = control('play', toggle);
        var start    = create('button', { type: 'button', 'class': 'manual-video-start', 'aria-label': text('videoPlay') }, icon('play'));
        var length   = create('span', { 'class': 'manual-video-length', 'aria-hidden': 'true' });
        var position = range('videoPosition', 1);
        var time     = create('span', { 'class': 'manual-video-time' });
        var end      = create('span', { 'class': 'manual-video-time' });
        var sound    = control('volume-2', function () {
            video.muted = !video.muted;
            if (!video.muted && !video.volume) { video.volume = 1; }
        });
        var volume   = range('videoVolume', 1);
        var back     = control('rotate-ccw', function () { seek(video.currentTime - skip); });
        var forward  = control('rotate-cw', function () { seek(video.currentTime + skip); });
        /* Drawn here, because the ones of the browser would be under the controls. */
        var track    = has('subtitles') && video.textTracks[0];
        var cues     = create('div', { 'class': 'manual-video-cues' });
        var words    = track && control('captions', function () {
            store.set('subtitles', words.getAttribute('aria-pressed') === 'true' ? null : 'on');
            /* The choice is for every video. */
            all('.manual-video > video').forEach(function (other) { other.dispatchEvent(new Event('manual-subtitles')); });
        });
        var speeds   = [0.75, 1, 1.25, 1.5, 2].map(function (rate) {
            var input = create('input', { type: 'radio', name: 'video-speed-' + number, value: rate });
            input.addEventListener('change', function () { video.playbackRate = rate; });

            return input;
        });
        var settings = create('details', { 'class': 'manual-video-settings' }, [
            create('summary', { 'class': 'manual-code-button' }, icon('settings')),
            create('div', { 'class': 'manual-video-panel' }, [
                has('speed') && create('fieldset', {}, [
                    create('legend', {}, text('videoSpeed')),
                    create('div', { 'class': 'manual-segmented' }, speeds.map(function (input) {
                        return create('label', {}, [input, Number(input.value).toLocaleString(root.lang || undefined) + '×']);
                    }))
                ]),
                has('download') && download(),
                has('pip') && small()
            ])
        ]);
        var screen   = control('maximize', full);
        var bar      = create('div', { 'class': 'manual-video-bar' }, [
            play, has('skip') && back, has('skip') && forward, time,
            slider(position, function (part) { return clock(part * total()); }), end,
            has('volume') && create('div', { 'class': 'manual-video-sound' }, [sound, slider(volume, function (part) { return Math.round(part * 100) + '%'; })]),
            words, settings.lastChild.firstChild && settings, has('fullscreen') && screen
        ]);

        function move() {
            var label = text('videoTime', { time: clock(video.currentTime), total: clock(total()) });
            fill(position, video.currentTime, total());
            position.disabled = !total();
            position.setAttribute('aria-valuetext', label);
            time.textContent = clock(video.currentTime);
            end.textContent = length.textContent = total() ? clock(total()) : '';
        }

        /* "timeupdate" comes four times a second, which is not enough for a line that moves. */
        function follow() {
            move();
            frame = video.paused || video.ended ? 0 : requestAnimationFrame(follow);
        }

        function state() {
            show(play, video.paused ? 'play' : 'pause', text(video.paused ? 'videoPlay' : 'videoPause'));
            if (!video.paused) { box.setAttribute('data-started', ''); }
            wake();
            cancelAnimationFrame(frame);
            follow();
        }

        /* The controls leave the video alone while nobody moves. */
        function wake() {
            box.removeAttribute('data-idle');
            clearTimeout(rest);
            rest = setTimeout(function () {
                if (!video.paused && !settings.open && !bar.matches(':hover')) { box.setAttribute('data-idle', ''); }
            }, 2200);
        }

        function hear() {
            var silent = video.muted || !video.volume;
            show(sound, silent ? 'volume-x' : 'volume-2', text(silent ? 'videoUnmute' : 'videoMute'));
            fill(volume, silent ? 0 : video.volume, 1);
        }

        function caption() {
            var on = store.get('subtitles') === 'on';
            track.mode = on ? 'hidden' : 'disabled';
            words.setAttribute('aria-pressed', String(on));
            speak();
        }

        function speak() {
            cues.replaceChildren.apply(cues, Array.prototype.map.call((track.mode === 'hidden' && track.activeCues) || [], function (cue) {
                return create('span', {}, cue.getCueAsHTML());
            }));
        }

        function pace() {
            speeds.forEach(function (input) { input.checked = Number(input.value) === video.playbackRate; });
        }

        function fail() {
            box.setAttribute('data-failed', '');
            [start, length, cues, bar].forEach(function (part) { part.remove(); });
            box.appendChild(create('span', { role: 'status' }, text('videoError')));
        }

        video.removeAttribute('controls');
        video.setAttribute('playsinline', '');
        video.disablePictureInPicture = !has('pip');
        [start, length, cues, bar].forEach(function (part) { box.appendChild(part); });
        state();
        hear();
        pace();
        show(screen, 'maximize', text('videoFullscreen'));
        show(settings.firstChild, 'settings', text('videoSettings'));
        [[back, 'rotate-ccw', 'videoBack'], [forward, 'rotate-cw', 'videoForward']].forEach(function (part) {
            show(part[0], part[1], text(part[2]));
            part[0].appendChild(create('span', { 'aria-hidden': 'true' }, String(skip)));
            part[0].classList.add('manual-video-skip');
        });
        closeOutside(settings);

        if (track) {
            show(words, 'captions', text('videoSubtitles'));
            caption();
            track.addEventListener('cuechange', speak);
            video.addEventListener('manual-subtitles', caption);
            /* On the iPhone, the whole screen has only the video. */
            video.addEventListener('webkitbeginfullscreen', function () { if (track.mode === 'hidden') { track.mode = 'showing'; } });
            video.addEventListener('webkitendfullscreen', caption);
        }

        start.addEventListener('click', function () { box.setAttribute('data-started', ''); toggle(); play.focus({ preventScroll: true }); });
        /* What closes the settings, or brings the controls back with a finger, does only that. */
        box.addEventListener('pointerdown', function (e) {
            only = settings.open || (e.pointerType !== 'mouse' && box.hasAttribute('data-idle'));
            wake();
        });
        box.addEventListener('pointermove', wake);
        box.addEventListener('pointerleave', function (e) {
            if (e.pointerType === 'mouse' && !settings.open) { box.setAttribute('data-idle', ''); }
        });
        video.addEventListener('click', function () {
            if (only) { return; }
            toggle();
            /* For the keys to be of the video. */
            play.focus({ preventScroll: true });
        });
        video.addEventListener('dblclick', full);
        position.addEventListener('input', function () { seek(Number(position.value)); });
        volume.addEventListener('input', function () { video.muted = false; video.volume = Number(volume.value); });

        ['play', 'pause', 'ended'].forEach(function (name) { video.addEventListener(name, state); });
        ['loadedmetadata', 'durationchange', 'seeked'].forEach(function (name) { video.addEventListener(name, move); });
        video.addEventListener('volumechange', hear);
        video.addEventListener('ratechange', pace);
        ['waiting', 'playing', 'pause', 'canplay'].forEach(function (name) {
            video.addEventListener(name, function () { box.toggleAttribute('data-waiting', name === 'waiting'); });
        });
        /* One at a time. */
        video.addEventListener('play', function () {
            all('.manual-video > video').forEach(function (other) { if (other !== video) { other.pause(); } });
        });

        box.addEventListener('keydown', function (e) {
            wake();
            if ((e.target.tagName === 'INPUT' && e.target !== position) || e.ctrlKey || e.metaKey || e.altKey || (e.key !== 'ArrowLeft' && e.key !== 'ArrowRight')) { return; }
            e.preventDefault();
            seek(video.currentTime + (e.key === 'ArrowLeft' ? -skip : skip));
        });
        document.addEventListener('fullscreenchange', function () {
            var open = document.fullscreenElement === box;
            show(screen, open ? 'minimize' : 'maximize', text(open ? 'videoFullscreenExit' : 'videoFullscreen'));
        });

        if (video.error) { fail(); } else { video.addEventListener('error', fail); }
    }

    all('.manual-video > video[controls]').forEach(function (video, number) {
        /* With an address that cannot be read, the player of the browser stays. */
        try { player(video, number); } catch (e) { /* The rest of the page still works. */ }
    });

    /* ── Table of contents and last page read ────────────────────────────────── */
    (function followReading() {
        var lists = all('[data-toc]');
        var side = document.querySelector('.manual-page-side > .manual-toc');
        var progress = document.querySelector('.manual-outline-progress');
        var label = document.querySelector('[data-outline-current]');
        var pending = false;
        var shown = null;

        var headings = lists.length ? all('a', lists[0]).map(function (link) {
            return document.getElementById(decodeURIComponent(link.hash.slice(1)));
        }).filter(Boolean) : [];

        function fade() {
            if (!side) { return; }
            side.toggleAttribute('data-more', side.scrollHeight - side.scrollTop - side.clientHeight > 4);
            side.toggleAttribute('data-less', side.scrollTop > 4);
        }

        function line(jump) { lists.forEach(function (list) { glide(list, list.querySelector('[aria-current]'), 'line', jump); }); }

        function update() {
            pending = false;
            var limit = narrow.matches ? 170 : 130;
            var end = root.scrollHeight - window.innerHeight;
            var shownHeadings = headings.filter(function (heading) { return !heading.closest('details:not([open]), [hidden]'); });
            if (!shownHeadings.length) { return; }
            var current = shownHeadings[0];

            shownHeadings.forEach(function (heading) { if (heading.getBoundingClientRect().top < limit) { current = heading; } });
            if (end > 0 && window.scrollY >= end - 2) { current = shownHeadings[shownHeadings.length - 1]; }

            if (progress) { progress.style.setProperty('--progress', Math.min(100, end > 0 ? window.scrollY / end * 100 : 0) + '%'); }
            if (label) { label.textContent = window.scrollY < 120 ? label.getAttribute('data-text') : titleOf(current); }
            if (current === shown) { return; }
            shown = current;

            lists.forEach(function (list) {
                all('a', list).forEach(function (link) {
                    if (decodeURIComponent(link.hash.slice(1)) === current.id) { link.setAttribute('aria-current', 'location'); } else { link.removeAttribute('aria-current'); }
                });
            });
            line();

            /* A long table of contents follows the reading. */
            var active = side && side.querySelector('[aria-current]');
            if (active && side.clientHeight) {
                var y = active.getBoundingClientRect().top - side.getBoundingClientRect().top;
                if (y < 36 || y > side.clientHeight - 64) { side.scrollTo({ top: side.scrollTop + y - side.clientHeight / 2, behavior: still() ? 'auto' : 'smooth' }); }
            }
            fade();
        }

        function titleOf(heading) {
            var link = all('a', lists[0]).filter(function (item) { return decodeURIComponent(item.hash.slice(1)) === heading.id; })[0];
            return link ? link.textContent : '';
        }

        if (!headings.length) { return; }

        if (side) { side.addEventListener('scroll', fade, { passive: true }); }
        lists.forEach(function (list) {
            var menu = list.closest('details');
            if (!menu) { return; }
            menu.addEventListener('toggle', function () { line(true); });
            list.addEventListener('click', function (e) { if (e.target.closest('a')) { menu.open = false; } });
        });
        window.addEventListener('scroll', function () {
            if (!pending) { pending = true; requestAnimationFrame(update); }
        }, { passive: true });
        window.addEventListener('resize', function () { line(true); fade(); });
        update();
    }());

    /* Only pages of this manual, in the language on the screen. */
    function lastPage() {
        var last = store.object('last');
        var home = shell && shell.getAttribute('data-manual-home');

        return last && home && last.lang === root.lang && typeof last.title === 'string' && isSafeUrl(last.url)
            && last.url.indexOf(home.replace(/\/$/, '') + '/') === 0 && last.url !== address() ? last : null;
    }

    function address() { return location.origin + location.pathname; }

    function offerLastPage(block) {
        var last = lastPage();
        var description = block.querySelector('[data-continue-description]');

        if (!last) { return; }
        block.querySelector('a').href = last.url;
        block.querySelector('[data-continue-title]').textContent = last.title;
        if (description) { description.textContent = last.description || ''; }
        block.hidden = false;
    }

    all('[data-manual-continue]').forEach(offerLastPage);
    /* With the Back button, the page left behind is only stored after this one is on the screen. */
    window.addEventListener('storage', function (e) { if (e.key === 'manual-last') { all('[data-manual-continue]').forEach(offerLastPage); } });

    (function rememberPage() {
        var title = document.querySelector('.manual-page-header h1');
        var description = document.querySelector('.manual-page-header .manual-meta');
        var home = shell && shell.getAttribute('data-manual-home');

        if (!title || !home || address().replace(/\/$/, '') === home.replace(/\/$/, '')) { return; }

        var page = { url: address(), title: title.textContent.trim(), description: description ? description.textContent.trim() : '', lang: root.lang };
        /* The search of this page still offers the one before. */
        window.addEventListener('pagehide', function () { store.set('last', JSON.stringify(page)); });
    }());

    /* ── Dialogs ─────────────────────────────────────────────────────────────── */
    /* A text selected with the mouse may end outside, and that is not a click there. */
    var pressedInside = false;
    document.addEventListener('pointerdown', function (e) {
        var dialog = e.target.closest('dialog.manual-dialog');
        pressedInside = !!dialog && inside(dialog, e);
    });
    document.addEventListener('click', function (e) {
        var dialog = e.target.closest('dialog.manual-dialog');
        if (dialog && (e.target === dialog && !inside(dialog, e) && !pressedInside || e.target.closest('[data-dialog-close]'))) { dialog.close(); }
    });

    /* A click on the space of the dialog itself is not a click outside. */
    function inside(dialog, e) {
        var box = dialog.getBoundingClientRect();
        return e.clientX >= box.left && e.clientX <= box.right && e.clientY >= box.top && e.clientY <= box.bottom;
    }

    /* The same accent can be written as one or as two characters. */
    function compose(value) { return String(value || '').normalize('NFC'); }

    /* Case and accent insensitive form. Keeps one output character per input character,
       so positions found in it are valid in the original text. */
    function fold(value) {
        return Array.from(compose(value).replace(/’/g, "'")).map(function (character) {
            var folded = character.normalize('NFD').replace(/[\u0300-\u036f]/g, '').toLowerCase();
            return folded.length === character.length ? folded.replace('ς', 'σ') : character;
        }).join('');
    }

    /* ── Search ──────────────────────────────────────────────────────────────── */
    var openSearch = null;

    (function initSearch() {
        var endpoint = shell && shell.getAttribute('data-search-endpoint');
        var dialog   = document.querySelector('[data-search-dialog]');
        var input    = document.querySelector('[data-manual-search]');
        var results  = document.querySelector('[data-manual-search-results]');
        var list     = results && results.querySelector('[role="listbox"]');
        var status   = document.querySelector('[data-search-status]');
        var scope    = document.querySelector('[data-search-scope]');

        if (!endpoint || !dialog || !input || !list || !status) { return; }

        var MAX_RESULTS = 30;
        var MAX_PARTS   = 2;
        var index   = null;
        var loading = false;
        var failed  = false;
        var active  = 0;
        var places  = null;
        var words   = null;
        var similar = new Map();

        /* The menu knows the section of each page, with its icon and color. */
        function placeOf(url) {
            if (!places) {
                places = new Map();
                all('.manual-nav > ul > li').forEach(function (item) {
                    var isSection = item.classList.contains('manual-nav-group');
                    var color = item.className.match(/manual-color-\w+/);
                    var place = {
                        item: item,
                        section: isSection ? item.querySelector('.manual-nav-item').textContent.trim() : '',
                        color: color ? color[0] : '',
                        icon: item.querySelector('.manual-nav-icon .manual-icon, .manual-nav-page > .manual-nav-item > .manual-icon, :scope > .manual-nav-item > .manual-icon'),
                    };
                    all('a.manual-nav-item', item).forEach(function (link) { places.set(link.href, place); });
                });
            }

            return places.get(new URL(url, location.href).href) || { item: null, section: '', color: '', icon: null };
        }

        var currentSection = document.querySelector('.manual-nav > ul > [data-current]');

        if (scope && currentSection) {
            scope.nextElementSibling.textContent = text('searchScope', { section: currentSection.querySelector('.manual-nav-item').textContent.trim() });
            scope.closest('label').hidden = false;
            scope.addEventListener('change', function () { search(); input.focus(); });
        }

        function load() {
            if (index || loading) { return; }
            loading = true;
            failed = false;

            fetch(endpoint, { headers: { Accept: 'application/json' } })
                .then(function (response) {
                    if (!response.ok) { throw new Error('Search failed'); }
                    return response.json();
                })
                .then(function (payload) {
                    index = payload.documents.map(prepare);
                    loading = false;
                    search();
                })
                .catch(function () {
                    loading = false;
                    failed = true;
                    search();
                });
        }

        /* The text of a page is split where each of its headings starts. */
        function prepare(item) {
            var characters = Array.from(item.content || '');
            var sections = item.sections || [];
            var starts = [0].concat(sections.map(function (section) { return section.start || 0; }), characters.length);

            item.title = compose(item.title);
            item.description = compose(item.description || '');

            var parts = starts.slice(0, -1).map(function (start, i) {
                var section = sections[i - 1];
                var title = section ? compose(section.title) : '';
                var content = compose(characters.slice(start, starts[i + 1]).join('')).trim();
                if (title && content.indexOf(title) === 0) { content = content.slice(title.length).trim(); }

                /* The first heading is usually the title of the page. */
                return { title: i === 1 && title === item.title ? '' : title, anchor: section ? section.anchor : '', content: content, foldedTitle: fold(title), folded: fold(content) };
            });

            return { item: item, title: fold(item.title), description: fold(item.description), parts: parts };
        }

        function isWordCharacter(character) { return character !== undefined && /[\p{L}\p{N}]/u.test(character); }

        /* What was typed is found anywhere. The words similar to it, only whole. */
        function find(value, needle, from) {
            var at = value.indexOf(needle.text, from || 0);

            while (at !== -1 && needle.whole && (isWordCharacter(value[at - 1]) || isWordCharacter(value[at + needle.text.length]))) {
                at = value.indexOf(needle.text, at + 1);
            }

            return at;
        }

        /* 1 at the start of a word, 0.5 only inside one ("api" in "rapid"), 0 when missing. */
        function match(value, needle) {
            var at = find(value, needle);
            var found = at === -1 ? 0 : 0.5;

            for (; at !== -1; at = find(value, needle, at + 1)) {
                if (!isWordCharacter(value[at - 1])) { return 1; }
            }

            return found;
        }

        /* The same for the singular and the plural: "button" and "buttons", "botao" and "botoes", "company" and "companies". */
        function stem(word) {
            if (word.length > 4) { word = word.replace(/oes$/, 'ao').replace(/([aeou])is$/, '$1l').replace(/([^aeiou])is$/, '$1el'); }

            /* More than once, because the singular may also end like a plural: "pais" and "paises", "alias" and "aliases". */
            for (var before = ''; before !== word;) {
                before = word;
                word = word.replace(/(..[^s])s$/, '$1').replace(/(.{3}[^m]|[rzxs])e$/, '$1');
            }

            return word.replace(/(?:y|ie)$/, 'i').replace(/il$/, 'el').replace(/m$/, 'n');
        }

        /* All the words of the manual, by their stems. */
        function collectWords() {
            words = new Map();

            function add(word) {
                var key = stem(word);
                if (!words.has(key)) { words.set(key, new Set()); }
                words.get(key).add(word);
            }

            index.forEach(function (entry) {
                [entry.title, entry.description].concat(entry.parts.map(function (part) { return part.foldedTitle + ' ' + part.folded; })).forEach(function (value) {
                    (value.match(/[\p{L}\p{N}]+(?:[-_.:'’][\p{L}\p{N}]+)*/gu) || []).forEach(function (word) {
                        add(word);
                        var pieces = word.split(/[^\p{L}\p{N}]+/u);
                        if (pieces.length > 1) { pieces.forEach(add); }
                    });
                });
            });
        }

        /* How many letters are missing, extra, changed or in the opposite order, up to the limit. A long word may still be
           incomplete. A short one is compared with whole words, or too many would be close. */
        function mistakes(typed, word, limit) {
            var before = [];
            var row = [];
            word = word.slice(0, typed.length + limit + (typed.length < 6 ? 1 : 0));
            for (var j = 0; j <= word.length; j++) { row.push(j); }

            for (var i = 1; i <= typed.length; i++) {
                var next = [i];

                for (j = 1; j <= word.length; j++) {
                    next[j] = Math.min(row[j] + 1, next[j - 1] + 1, row[j - 1] + (typed[i - 1] === word[j - 1] ? 0 : 1));
                    if (i > 1 && j > 1 && typed[i - 1] === word[j - 2] && typed[i - 2] === word[j - 1]) { next[j] = Math.min(next[j], before[j - 2] + 1); }
                }

                if (Math.min.apply(null, next) > limit) { return limit + 1; }
                before = row;
                row = next;
            }

            return typed.length < 6 ? row[row.length - 1] : Math.min.apply(null, row);
        }

        function lettersOf(word) { return Array.from(word).sort().join(''); }

        /* The stems of the words closest to one that the manual does not have. In short words, almost any other is close. */
        function closest(term) {
            var best = term.length < 4 ? 0 : term.length < 8 ? 1 : 2;
            var stems = [];
            /* Another year, version or error code is not a mistake. */
            if (!best || /\p{N}/u.test(term)) { return stems; }

            words.forEach(function (forms, key) {
                var least = best + 1;
                forms.forEach(function (word) {
                    var sameStart = word[0] === term[0];
                    /* "import" is not "export", nor "install" the same as "uninstall". */
                    var allowed = sameStart ? best : term.length > 5 ? 1 : 0;
                    var found = word.length > 3 && allowed ? mistakes(term, word, allowed) : best + 1;
                    if (found <= allowed) { least = Math.min(least, found); }
                });

                if (least < best) { best = least; stems = []; }
                if (least === best) { stems.push(key); }
            });

            /* With two mistakes, a word of this size is only close when it has the same letters: "bottun" and "button". */
            if (!stems.length && term.length > 4 && term.length < 8) {
                words.forEach(function (forms, key) {
                    forms.forEach(function (word) {
                        if (word[0] === term[0] && lettersOf(word) === lettersOf(term) && stems.indexOf(key) === -1) { stems.push(key); }
                    });
                });
            }

            return stems.slice(0, 20);
        }

        /* What to look for: the term, its singular or plural and, when no word starts with it, the ones with a similar spelling. */
        function needlesOf(term) {
            if (!words) { collectWords(); }

            if (!similar.has(term)) {
                var typed = { text: term, whole: false, weight: 1 };
                var needles = [typed];
                var add = function (key, weight) {
                    (words.get(key) || []).forEach(function (word) {
                        if (word.indexOf(term) !== 0) { needles.push({ text: word, whole: true, weight: weight }); }
                    });
                };
                var exists = index.some(function (entry) {
                    return [entry.title, entry.description].concat(entry.parts.map(function (part) { return part.foldedTitle; }), entry.parts.map(function (part) { return part.folded; }))
                        .some(function (value) { return match(value, typed) === 1; });
                });

                add(stem(term), 0.8);
                if (!exists && needles.length === 1) { closest(term).forEach(function (key) { add(key, 0.5); }); }
                similar.set(term, needles);
            }

            return similar.get(term);
        }

        /* Every term must be found somewhere; where it is found decides the relevance. */
        function score(entry, groups) {
            var total = 0;
            var parts = entry.parts.map(function () { return 0; });

            for (var i = 0; i < groups.length; i++) {
                var needles = groups[i];
                var best = function (points) { return Math.max.apply(null, needles.map(function (needle) { return points(needle) * needle.weight; })); };
                var found = best(function (needle) {
                    return Math.max(
                        find(entry.title, needle) === 0 ? 100 : [0, 25, 60][match(entry.title, needle) * 2],
                        find(entry.description, needle) !== -1 ? 15 : 0
                    );
                });

                entry.parts.forEach(function (part, n) {
                    var here = (part.title && best(function (needle) { return [0, 12, 30][match(part.foldedTitle, needle) * 2]; }))
                        || best(function (needle) { return [0, 2, 5][match(part.folded, needle) * 2]; });
                    parts[n] += here;
                    found = Math.max(found, here);
                });

                if (!found) { return null; }
                total += found;
            }

            return { entry: entry, total: total, parts: bestParts(entry, parts) };
        }

        /* Among equals, the shortest title: "Notes" before "Cancel notes". */
        function bestParts(entry, scores) {
            return entry.parts
                .map(function (part, n) { return { part: part, score: scores[n] }; })
                .filter(function (found) { return found.score > 0 && found.part.title; })
                .sort(function (a, b) { return b.score - a.score || a.part.title.length - b.part.title.length; })
                .slice(0, MAX_PARTS)
                .map(function (found) { return found.part; });
        }

        /* The part of the text around the first term found. */
        function excerpt(content, needles) {
            var folded = fold(content);
            var positions = needles.map(function (needle) { return find(folded, needle); }).filter(function (at) { return at !== -1; });
            var position = positions.length ? Math.min.apply(null, positions) : 0;
            var start = position < 40 ? 0 : content.lastIndexOf(' ', position - 30) + 1;
            if (position - start > 80) { start = position - 30; } // Languages without spaces.
            var piece = content.slice(start, start + 110).trim();
            var cut   = start + 110 < content.length;

            if (cut && piece.lastIndexOf(' ') > 70) { piece = piece.slice(0, piece.lastIndexOf(' ')); } // Not in the middle of a word.

            return (start > 0 ? '… ' : '') + piece + (cut ? ' …' : '');
        }

        /* Appends the text with the matching terms emphasized. Never interprets HTML. */
        function appendHighlighted(parent, value, needles) {
            var folded = fold(value);
            var offset = 0;

            while (offset < value.length) {
                var next = -1;
                var size = 0;

                needles.forEach(function (needle) {
                    var at = find(folded, needle, offset);
                    if (at !== -1 && (next === -1 || at < next || (at === next && needle.text.length > size))) { next = at; size = needle.text.length; }
                });

                if (next === -1) { break; }

                parent.appendChild(document.createTextNode(value.slice(offset, next)));
                var mark = document.createElement('mark');
                mark.textContent = value.slice(next, next + size);
                parent.appendChild(mark);
                offset = next + size;
            }

            parent.appendChild(document.createTextNode(value.slice(offset)));
        }

        function addResult(page, part, needles) {
            var place = placeOf(page.url);
            var link  = create('a', {
                id: 'manual-search-result-' + results.querySelectorAll('a').length,
                role: 'option',
                tabindex: '-1',
                'aria-selected': 'false',
                'class': place.color,
                href: page.url + (part ? '#' + encodeURIComponent(part.anchor) : ''),
            });
            var body  = create('span', {}, create('strong'));
            var small = part ? excerpt(part.content, needles) : page.description;

            if (part) { link.setAttribute('data-part', ''); }
            link.appendChild((part ? icon('hash') : place.icon ? place.icon.cloneNode(true) : icon('file-text')) || create('span'));
            appendHighlighted(body.firstChild, part ? part.title : page.title, needles);
            if (small) { appendHighlighted(body.appendChild(create('small')), small, needles); }
            link.appendChild(body);
            if (!part && place.section && place.section !== page.title) { link.appendChild(create('em', {}, place.section)); }
            list.appendChild(link);
        }

        function heading(key) { list.appendChild(create('p', { 'class': 'manual-search-heading', role: 'presentation' }, text(key))); }

        /* Before typing: the last page read and where the manual starts. */
        function suggest() {
            var last = lastPage();
            var here = address();

            if (last) { heading('continueTitle'); addResult(last, null, []); }

            var pages = index.filter(function (entry) {
                return isSafeUrl(entry.item.url) && entry.item.path !== '' && entry.item.url !== here && !(last && last.url === entry.item.url)
                    && !index.some(function (other) { return other.item.path.indexOf(entry.item.path + '/') === 0; });
            }).slice(0, 5);

            if (pages.length) { heading('suggestions'); }
            pages.forEach(function (entry) { addResult(entry.item, null, []); });
        }

        function empty(query) {
            var scoped = scope && scope.checked;
            /* Before the list, which can only have what is chosen with the arrows. */
            var box = create('div', { 'class': 'manual-search-empty' }, [
                create('p', {}, create('strong', {}, text('searchEmpty', { query: query }))),
                create('p', {}, text('searchHint') + (scoped ? ' ' + text('searchScoped') : '')),
            ]);
            list.before(box);

            if (scoped) {
                box.appendChild(create('button', { type: 'button', 'class': 'manual-button manual-button-outline' }, text('searchAll')))
                    .addEventListener('click', function () { scope.checked = false; search(); input.focus(); });
            }

            var sections = index.filter(function (entry) {
                return isSafeUrl(entry.item.url) && entry.item.path && entry.item.path.indexOf('/') === -1
                    && index.some(function (other) { return other.item.path.indexOf(entry.item.path + '/') === 0; });
            });

            if (sections.length) { heading('sections'); }
            sections.forEach(function (entry) { addResult(entry.item, null, []); });
        }

        function search() {
            var query = input.value.trim();
            /* Punctuation around a word does not hide the page: "front matter", logo? */
            var terms = fold(query).split(/[\s"“”„«»]+/).map(function (term) {
                return term.replace(/^[,;!?¿¡'‘`]+|[,;:.!?'’`]+$/g, '');
            }).filter(Boolean);

            list.textContent = '';
            all('.manual-search-empty', results).forEach(function (box) { box.remove(); });
            results.scrollTop = 0;
            status.textContent = '';

            if (!index) { status.textContent = text(failed ? 'searchError' : 'searchLoading'); return; }

            if (!terms.length) {
                suggest();
            } else {
                var groups = terms.map(needlesOf);
                var needles = [].concat.apply([], groups);
                var matches = index
                    .filter(function (entry) { return !(scope && scope.checked) || placeOf(entry.item.url).item === currentSection; })
                    .map(function (entry) { return isSafeUrl(entry.item.url) ? score(entry, groups) : null; })
                    .filter(Boolean)
                    .sort(function (a, b) { return b.total - a.total; });

                matches.slice(0, MAX_RESULTS).forEach(function (found) {
                    addResult(found.entry.item, null, needles);
                    found.parts.forEach(function (part) { addResult(found.entry.item, part, needles); });
                });

                if (!matches.length) { empty(query); }
                status.textContent = matches.length === 1 ? text('searchCountOne') : text('searchCount', { count: matches.length });
            }

            select(0, true);
        }

        function select(position, jump, keepScroll) {
            var links = all('a', results);
            active = position;
            input.removeAttribute('aria-activedescendant');
            links.forEach(function (link, i) { link.setAttribute('aria-selected', String(i === position)); });

            var link = links[position];
            if (link) {
                input.setAttribute('aria-activedescendant', link.id);
                if (!keepScroll) { link.scrollIntoView({ block: 'nearest' }); }
            }
            glide(results, link, 'result', jump);
        }

        input.addEventListener('input', function () { if (failed) { load(); } search(); });
        input.addEventListener('keydown', function (e) {
            var count = all('a', results).length;
            /* These keys belong to the keyboard of the language while it writes a word. Safari says it only with 229. */
            if (!count || e.isComposing || e.keyCode === 229) { return; }

            if (e.key === 'ArrowDown' || e.key === 'ArrowUp') {
                e.preventDefault();
                select((active + (e.key === 'ArrowDown' ? 1 : -1) + count) % count);
            } else if (e.key === 'Enter') {
                e.preventDefault();
                /* With Ctrl, in another tab, as with the mouse. */
                all('a', results)[active].dispatchEvent(new MouseEvent('click', { bubbles: true, cancelable: true, ctrlKey: e.ctrlKey, metaKey: e.metaKey, shiftKey: e.shiftKey }));
            }
        });

        results.addEventListener('mousemove', function (e) {
            var position = all('a', results).indexOf(e.target.closest('a'));
            if (position !== -1 && position !== active) { select(position, false, true); }
        });
        results.addEventListener('click', function (e) {
            if (!e.target.closest('a')) { return; }
            /* In another tab: the search stays, ready for the next result. */
            if (e.ctrlKey || e.metaKey || e.shiftKey) { input.focus(); } else { dialog.close(); }
        });

        openSearch = function () {
            if (dialog.open) { dialog.close(); return; }

            all('dialog[open]').forEach(function (other) { other.close(); });
            closeSidebar();
            input.value = '';
            if (scope) { scope.checked = false; }
            dialog.showModal();
            load();
            search();
            input.focus();
        };

        all('[data-search-open]').forEach(function (button) {
            button.hidden = false;
            button.addEventListener('click', openSearch);
        });
        all('[data-modifier-key]').forEach(function (key) { if (mac) { key.textContent = '⌘'; } });
    }());

    /* ── Keyboard ────────────────────────────────────────────────────────────── */
    (function initShortcuts() {
        var dialog = document.querySelector('[data-shortcuts]');
        var single = document.querySelector('[data-single-keys]');

        if (single) {
            single.checked = store.get('single-keys') !== 'off';
            single.addEventListener('change', function () { store.set('single-keys', single.checked ? null : 'off'); });
        }

        function showList() { if (dialog && !dialog.open) { dialog.showModal(); } }
        all('[data-shortcuts-open]').forEach(function (button) {
            button.addEventListener('click', function () {
                var menu = button.closest('details');

                /* Where the focus returns to when the dialog closes, because the button is hidden by then. */
                menu.querySelector('summary').focus();
                menu.open = false;
                showList();
            });
        });

        document.addEventListener('keydown', function (e) {
            if ((e.metaKey || e.ctrlKey) && !e.shiftKey && !e.altKey && e.key.toLowerCase() === 'k') {
                if (openSearch) { e.preventDefault(); openSearch(); }
                return;
            }

            if (e.key === 'Escape') { closeSidebar(); return; }

            if (e.defaultPrevented || e.ctrlKey || e.metaKey || e.altKey || (single && !single.checked) || document.querySelector('dialog[open]')
                || e.target.closest('input, select, textarea, .manual-video, video, audio, [contenteditable], [role="tablist"], [role="region"], [data-manual-menu][open], .manual-sidebar[data-open]')) { return; }

            if (e.key === '/' && openSearch) {
                e.preventDefault();
                openSearch();
            } else if (e.key === '?') {
                showList();
            } else if ((e.key === 'ArrowRight' || e.key === 'ArrowLeft') && !e.shiftKey) {
                var link = document.querySelector('.manual-pagination a[rel="' + (e.key === 'ArrowRight' ? 'next' : 'prev') + '"]');
                if (link) { link.click(); }
            }
        });
    }());

    /* From here on, what changes place slides. */
    requestAnimationFrame(function () { requestAnimationFrame(function () { root.setAttribute('data-ready', ''); }); });

    /* The social links go to the end of the menu when they do not fit beside the search.
       It comes last because the parts above show their buttons. */
    (function placeSocial() {
        if (!document.querySelector('.manual-social')) { return; }

        function measure() {
            var bar = document.querySelector(root.getAttribute('data-header') === 'bar' ? '.manual-topbar' : '.manual-strip');
            var button = bar && bar.querySelector('.manual-search-button');

            root.removeAttribute('data-social');
            if (phone.matches || (bar && (bar.scrollWidth > bar.clientWidth || (button && button.offsetWidth < 240)))) { root.setAttribute('data-social', 'menu'); }
        }

        /* The bar also changes when the menu is hidden. */
        new ResizeObserver(measure).observe(document.querySelector(root.getAttribute('data-header') === 'bar' ? '.manual-topbar' : '.manual-strip') || document.body);
        measure();
    }());
}());
    /* ── While writing ───────────────────────────────────────────────────────── */
    /* With APP_DEBUG on, coming back from the editor shows what was saved. */
    (function followFile() {
        var version = document.body.getAttribute('data-debug');
        var asking = false;

        function check() {
            if (asking || document.visibilityState !== 'visible') { return; }
            asking = true;

            fetch(location.href, { cache: 'no-store', headers: { Accept: 'text/html' } }).then(function (response) { return response.text(); }).then(function (html) {
                var latest = new DOMParser().parseFromString(html, 'text/html').body.getAttribute('data-debug');
                if (latest && latest !== version) { location.reload(); }
            }).catch(function () { /* The server is stopped. */ }).then(function () { asking = false; });
        }

        if (!version) { return; }
        window.addEventListener('focus', check);
        document.addEventListener('visibilitychange', check);
    })();

