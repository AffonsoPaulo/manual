(function () {
    'use strict';

    var root  = document.documentElement;
    var shell = document.querySelector('.manual-shell');
    var texts = {};

    try { texts = JSON.parse(shell.getAttribute('data-manual-texts')) || {}; } catch (e) { /* Custom view without texts. */ }

    function text(key, replacements) {
        return Object.keys(replacements || {}).reduce(function (result, name) {
            return result.replace(':' + name, function () { return replacements[name]; });
        }, texts[key] || '');
    }

    function all(selector, parent) {
        return Array.prototype.slice.call((parent || document).querySelectorAll(selector));
    }

    /* The same accent can be written as one or as two characters. */
    function compose(value) { return String(value || '').normalize('NFC'); }

    /* Case and accent insensitive form. Keeps one output character per input character,
       so positions found in it are valid in the original text. */
    function fold(value) {
        return Array.from(compose(value).replace(/’/g, "'")).map(function (character) {
            var folded = character.normalize('NFD').replace(/[\u0300-\u036f]/g, '').toLowerCase();
            return folded.length === character.length ? folded : character;
        }).join('');
    }

    /* ── Search ──────────────────────────────────────────────────────────────── */
    (function initSearch() {
        var endpoint = shell && shell.getAttribute('data-search-endpoint');
        var wrap     = document.querySelector('[data-search-wrap]');
        var input    = document.querySelector('[data-manual-search]');
        var panel    = document.querySelector('[data-search-panel]');
        var results  = document.querySelector('[data-manual-search-results]');
        var status   = document.querySelector('[data-search-status]');

        if (!endpoint || !wrap || !input || !panel || !results || !status) { return; }

        var MAX_RESULTS = 50;
        var index  = null;
        var loading = false;
        var active = -1;

        function isSafeUrl(url) {
            return typeof url === 'string' && /^https?:\/\//i.test(url);
        }

        /* The reader may have moved on while the index was loading. */
        function isFocused() { return wrap.contains(document.activeElement); }

        function open(message) {
            status.textContent = message;
            panel.hidden = false;
            input.setAttribute('aria-expanded', 'true');
        }

        function close() {
            panel.hidden = true;
            input.setAttribute('aria-expanded', 'false');
            setActive(-1);
        }

        function setActive(position) {
            active = position;
            input.removeAttribute('aria-activedescendant');

            all('a', results).forEach(function (link, i) {
                link.setAttribute('aria-selected', i === position ? 'true' : 'false');
                if (i === position) {
                    input.setAttribute('aria-activedescendant', link.id);
                    link.scrollIntoView({ block: 'nearest' });
                }
            });
        }

        function load() {
            if (index || loading) { return; }
            loading = true;

            fetch(endpoint, { headers: { Accept: 'application/json' } })
                .then(function (response) {
                    if (!response.ok) { throw new Error('Search failed'); }
                    return response.json();
                })
                .then(function (payload) {
                    index = payload.documents.map(function (item) {
                        item.title = compose(item.title);
                        item.description = compose(item.description || '');
                        item.content = compose(item.content);

                        return {
                            item: item,
                            title: fold(item.title),
                            description: fold(item.description),
                            content: fold(item.content),
                            sections: (item.sections || []).map(function (section) {
                                return { title: compose(section.title), anchor: section.anchor, folded: fold(section.title) };
                            }),
                        };
                    });
                    loading = false;
                    if (isFocused()) { search(); }
                })
                .catch(function () {
                    loading = false;
                    if (input.value.trim() && isFocused()) { open(text('searchError')); }
                });
        }

        /* 1 at the start of a word, 0.5 only inside one ("api" in "rapid"), 0 when missing. */
        function match(value, term) {
            var at = value.indexOf(term);
            var found = at === -1 ? 0 : 0.5;

            for (; at !== -1; at = value.indexOf(term, at + 1)) {
                if (at === 0 || !/[\p{L}\p{N}]/u.test(value[at - 1])) { return 1; }
            }

            return found;
        }

        /* Every term must be found somewhere; where it is found decides the relevance. */
        function score(entry, terms) {
            var total = 0;

            for (var i = 0; i < terms.length; i++) {
                var term    = terms[i];
                var title   = match(entry.title, term);
                var section = Math.max.apply(null, [0].concat(entry.sections.map(function (item) { return match(item.folded, term); })));
                var found   = Math.max(
                    entry.title.indexOf(term) === 0 ? 100 : [0, 25, 60][title * 2],
                    [0, 12, 30][section * 2],
                    entry.description.indexOf(term) !== -1 ? 15 : 0
                );

                if (!found && entry.content.indexOf(term) !== -1) { found = 5; }
                if (!found) { return null; }

                total += found;
            }

            return { entry: entry, total: total, section: bestSection(entry, terms) };
        }

        /* The section with the most terms and, among equals, the shortest title: "Notes" before "Cancel notes". */
        function bestSection(entry, terms) {
            var best = null;
            var most = 0;

            entry.sections.forEach(function (section) {
                var found = terms.reduce(function (sum, term) {
                    var here = match(section.folded, term);

                    /* What the title of the page matches as well only decides between equals. */
                    return sum + (here > match(entry.title, term) ? here : here * 0.01);
                }, 0);

                if (found < 0.5) { return; }
                if (found > most || (found === most && section.folded.length < best.folded.length)) {
                    most = found;
                    best = section;
                }
            });

            return best;
        }

        /* The part of the content around the first term found. */
        function snippet(entry, terms) {
            var inDescription = terms.some(function (term) { return entry.description.indexOf(term) !== -1; });
            var position = -1;

            if (!inDescription) {
                terms.forEach(function (term) {
                    var at = entry.content.indexOf(term);
                    if (at !== -1 && (position === -1 || at < position)) { position = at; }
                });
            }

            if (position === -1) { return (entry.item.description || entry.item.content).slice(0, 220); }

            var start = Math.max(0, position - 40);
            if (start > 0) { start = entry.item.content.indexOf(' ', start) + 1 || position; }
            if (start > position) { start = position; }

            return (start > 0 ? '…' : '') + entry.item.content.slice(start, start + 160);
        }

        /* Appends the text with the matching terms emphasized. Never interprets HTML. */
        function appendHighlighted(parent, value, terms) {
            var folded = fold(value);
            var offset = 0;

            while (offset < value.length) {
                var next = -1;
                var size = 0;

                terms.forEach(function (term) {
                    var at = folded.indexOf(term, offset);
                    if (at !== -1 && (next === -1 || at < next || (at === next && term.length > size))) { next = at; size = term.length; }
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

        function buildResult(match, position, terms) {
            var item    = match.entry.item;
            var link    = document.createElement('a');
            var title   = document.createElement('strong');
            var excerpt = document.createElement('small');

            link.id = 'manual-search-result-' + position;
            link.setAttribute('role', 'option');
            link.setAttribute('aria-selected', 'false');
            link.setAttribute('href', item.url + (match.section ? '#' + encodeURIComponent(match.section.anchor) : ''));
            appendHighlighted(title, item.title + (match.section ? ' › ' + match.section.title : ''), terms);
            appendHighlighted(excerpt, snippet(match.entry, terms), terms);
            link.appendChild(title);
            link.appendChild(excerpt);

            return link;
        }

        function search() {
            var query = input.value.trim();
            /* Punctuation around a word does not hide the page: "front matter", logo? */
            var terms = fold(query).split(/[\s"“”„«»]+/).map(function (term) {
                return term.replace(/^[,;!?¿¡'‘`]+|[,;:.!?'’`]+$/g, '');
            }).filter(Boolean);

            results.textContent = '';
            setActive(-1);

            if (!terms.length) { close(); return; }
            if (!index) { open(text('searchLoading')); load(); return; }

            var matches = index
                .map(function (entry) { return isSafeUrl(entry.item.url) ? score(entry, terms) : null; })
                .filter(Boolean)
                .sort(function (a, b) { return b.total - a.total; });

            matches.slice(0, MAX_RESULTS).forEach(function (match, position) {
                results.appendChild(buildResult(match, position, terms));
            });

            open(!matches.length ? text('searchEmpty', { query: query })
                : matches.length === 1 ? text('searchCountOne')
                : text('searchCount', { count: matches.length }));
        }

        input.addEventListener('focus', function () {
            load();
            if (input.value.trim() && panel.hidden) { search(); }
        });
        input.addEventListener('input', search);

        input.addEventListener('keydown', function (e) {
            var links = all('a', results);

            if (e.key === 'ArrowDown' && links.length) {
                e.preventDefault();
                setActive((active + 1) % links.length);
            } else if (e.key === 'ArrowUp' && links.length) {
                e.preventDefault();
                setActive(active <= 0 ? links.length - 1 : active - 1);
            } else if (e.key === 'Enter' && links.length) {
                e.preventDefault();
                links[Math.max(active, 0)].click();
            }
        });

        wrap.addEventListener('keydown', function (e) {
            if (e.key === 'Escape' && !panel.hidden) {
                e.stopPropagation();
                input.focus();
                close();
            }
        });

        results.addEventListener('click', function (e) {
            if (e.target.closest('a')) { close(); document.dispatchEvent(new CustomEvent('manual:close-sidebar')); }
        });

        document.addEventListener('click', function (e) {
            if (!wrap.contains(e.target)) { close(); }
        });

        wrap.addEventListener('focusout', function (e) {
            if (e.relatedTarget && !wrap.contains(e.relatedTarget)) { close(); }
        });

        function focusSearch() {
            document.dispatchEvent(new CustomEvent('manual:open-sidebar'));
            input.focus();
            input.select();
        }

        document.addEventListener('keydown', function (e) {
            if ((e.metaKey || e.ctrlKey) && !e.shiftKey && !e.altKey && e.key.toLowerCase() === 'k') {
                e.preventDefault();
                focusSearch();
            }
        });

        all('[data-search-open]').forEach(function (button) { button.addEventListener('click', focusSearch); });

        if (/mac|iphone|ipad/i.test(navigator.platform)) {
            all('[data-search-shortcut]').forEach(function (hint) { hint.textContent = '⌘ K'; });
        }
    }());

    /* ── Sidebar on small screens ────────────────────────────────────────────── */
    (function initSidebar() {
        var sidebar = document.querySelector('.manual-sidebar');
        var toggle  = document.querySelector('[data-sidebar-toggle]');
        var overlay = document.querySelector('[data-sidebar-overlay]');
        var behind  = all('.manual-main, .manual-topbar, .manual-skip-link');
        var small   = window.matchMedia('(max-width: 960px)');

        if (!sidebar || !toggle) { return; }

        function set(open) {
            sidebar.toggleAttribute('data-open', open);
            toggle.setAttribute('aria-expanded', String(open));
            if (overlay) { overlay.toggleAttribute('data-visible', open); }
            behind.forEach(function (element) { element.inert = open; });
            document.body.style.overflow = open ? 'hidden' : '';
        }

        function open() { if (small.matches) { set(true); } }
        function close() { if (sidebar.hasAttribute('data-open')) { set(false); toggle.focus(); } }

        toggle.addEventListener('click', function () {
            open();
            var button = sidebar.querySelector('[data-sidebar-close]');
            if (button) { button.focus(); }
        });

        all('[data-sidebar-close], [data-sidebar-overlay]').forEach(function (element) { element.addEventListener('click', close); });
        document.addEventListener('manual:open-sidebar', open);
        document.addEventListener('manual:close-sidebar', close);
        document.addEventListener('keydown', function (e) { if (e.key === 'Escape') { close(); } });
        small.addEventListener('change', function () { set(false); });
        /* The Back button may restore the page with the menu open. */
        window.addEventListener('pageshow', function (e) { if (e.persisted) { set(false); } });
    }());

    /* ── Navigation sections ─────────────────────────────────────────────────── */
    all('[data-nav-toggle]').forEach(function (button) {
        button.addEventListener('click', function () {
            button.setAttribute('aria-expanded', String(button.getAttribute('aria-expanded') !== 'true'));
        });
    });

    (function revealCurrentPage() {
        var body    = document.querySelector('.manual-sidebar-body');
        var current = body && body.querySelector('[aria-current="page"]');

        if (current && current.offsetTop > body.clientHeight) { body.scrollTop = current.offsetTop - body.clientHeight / 2; }
    }());

    /* ── Theme ───────────────────────────────────────────────────────────────── */
    (function initTheme() {
        var system = window.matchMedia('(prefers-color-scheme: dark)');
        var buttons = all('[data-theme-toggle]');

        function effective() { return root.getAttribute('data-theme') || (system.matches ? 'dark' : 'light'); }
        function refresh() { root.setAttribute('data-effective-theme', effective()); }

        buttons.forEach(function (button) {
            button.hidden = false;
            button.addEventListener('click', function () {
                var next = effective() === 'dark' ? 'light' : 'dark';
                root.setAttribute('data-theme', next);
                try { localStorage.setItem('manual-theme', next); } catch (e) { /* Applies to this page only. */ }
                refresh();
            });
        });

        /* The Back button may restore a page from before the theme was changed. */
        window.addEventListener('pageshow', function (e) {
            if (!e.persisted || !buttons.length) { return; }
            try {
                var saved = localStorage.getItem('manual-theme');
                if (saved === 'light' || saved === 'dark') { root.setAttribute('data-theme', saved); }
            } catch (error) { /* Storage may be blocked. */ }
            refresh();
        });

        system.addEventListener('change', refresh);
        refresh();
    }());

    /* ── Languages ───────────────────────────────────────────────────────────── */
    all('[data-language-switcher]').forEach(function (menu) {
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
    });

    /* ── Code blocks ─────────────────────────────────────────────────────────── */
    all('.manual-article .manual-code').forEach(function (block) {
        var code = block.querySelector('code');

        if (!navigator.clipboard || !code) { return; }

        var button = document.createElement('button');
        button.type = 'button';
        button.className = 'manual-copy-btn';
        button.textContent = text('copy');
        button.setAttribute('aria-label', text('copyLabel'));

        function report(key, copied) {
            button.textContent = text(key);
            button.setAttribute('aria-label', text(key));
            button.toggleAttribute('data-copied', copied);
            setTimeout(function () {
                button.textContent = text('copy');
                button.setAttribute('aria-label', text('copyLabel'));
                button.removeAttribute('data-copied');
            }, 2000);
        }

        button.addEventListener('click', function () {
            navigator.clipboard.writeText(code.textContent.replace(/\n$/, '')).then(
                function () { report('copied', true); },
                function () { report('copyFailed', false); }
            );
        });

        block.appendChild(button);
    });

    /* ── Heading anchors ─────────────────────────────────────────────────────── */
    all('.manual-article').forEach(function (article) {
        all('h1[id], h2[id], h3[id], h4[id], h5[id], h6[id]', article).forEach(function (heading) {
            var anchor = document.createElement('a');
            anchor.href = '#' + encodeURIComponent(heading.id);
            anchor.className = 'manual-heading-anchor';
            anchor.textContent = '#';
            anchor.setAttribute('aria-label', text('anchorLabel'));
            heading.appendChild(anchor);
        });
    });

    /* ── Table of contents ───────────────────────────────────────────────────── */
    (function initToc() {
        var links = all('[data-toc] a');
        var box = document.querySelector('[data-toc]');
        var shown = null;
        var pending = false;

        var sections = links.map(function (link) {
            return { link: link, heading: document.getElementById(decodeURIComponent(link.hash.slice(1))) };
        }).filter(function (section) { return section.heading; });

        if (!sections.length) { return; }

        function update() {
            pending = false;
            var atEnd = window.innerHeight + window.scrollY >= root.scrollHeight - 4;
            var current = null;

            sections.forEach(function (section) {
                if (section.heading.getBoundingClientRect().top <= 120 || (atEnd && section.heading.getBoundingClientRect().top < window.innerHeight)) { current = section; }
            });

            sections.forEach(function (section) {
                if (section === current) { section.link.setAttribute('aria-current', 'true'); } else { section.link.removeAttribute('aria-current'); }
            });

            /* A long table of contents follows the reading. */
            if (current !== shown && box.scrollHeight > box.clientHeight) {
                box.scrollTop = current ? current.link.offsetTop - box.clientHeight / 2 : 0;
            }
            shown = current;
        }

        window.addEventListener('scroll', function () {
            if (!pending) { pending = true; requestAnimationFrame(update); }
        }, { passive: true });
        update();
    }());
}());
