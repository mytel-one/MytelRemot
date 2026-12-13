/**
 * CortenDesk console shell: sidebar, theme toggle, fullscreen, password
 * reveal, Bootstrap tooltips, the scroll cue of dialogs and lists, the hint
 * of a search field, and the confirmation dialog of wire:confirm. Plain
 * script, no jQuery, no build step.
 * Needs bootstrap.bundle.min.js loaded first.
 *
 * Sidebar states live on <html data-rd-sidebar="...">:
 *   expanded   full-width sidebar (wide screens)
 *   condensed  icon rail; labels fly out on hover (768-1140px, or toggled)
 *   offcanvas  hidden off-screen; the menu button slides it in over a
 *              backdrop (phones, below 768px)
 * The menu button switches between expanded and condensed for the current
 * page only. A resize re-derives the state from the width, as before.
 */
(function () {
    'use strict';

    var html = document.documentElement;
    var OPEN = 'rd-sidebar-open';

    function widthState() {
        var w = window.innerWidth;
        if (w < 768) {
            return 'offcanvas';
        }
        return w <= 1140 ? 'condensed' : 'expanded';
    }

    function setSidebar(state) {
        html.setAttribute('data-rd-sidebar', state);
        if (state !== 'offcanvas') {
            closeOffcanvas();
        }
    }

    // --- Off-canvas sidebar (phones) ------------------------------------

    function openOffcanvas() {
        if (html.classList.contains(OPEN)) {
            return;
        }
        html.classList.add(OPEN);
        var shade = document.createElement('div');
        shade.className = 'rd-sidebar-backdrop';
        shade.addEventListener('click', closeOffcanvas);
        document.body.appendChild(shade);
        document.body.style.overflow = 'hidden';
    }

    function closeOffcanvas() {
        html.classList.remove(OPEN);
        var shade = document.querySelector('.rd-sidebar-backdrop');
        if (shade) {
            shade.remove();
        }
        document.body.style.overflow = '';
    }

    function onMenuButton() {
        var state = html.getAttribute('data-rd-sidebar');
        if (state === 'offcanvas') {
            if (html.classList.contains(OPEN)) {
                closeOffcanvas();
            } else {
                openOffcanvas();
            }
            return;
        }
        setSidebar(state === 'condensed' ? 'expanded' : 'condensed');
    }

    // --- Theme ------------------------------------------------------------

    // The choice is saved on the account (POST /account/theme), so it holds in
    // every tab and browser (issue #94), and in localStorage for the sign-in
    // page. "system" follows the browser's colour scheme until the user picks.
    var systemLight = window.matchMedia ? window.matchMedia('(prefers-color-scheme: light)') : null;

    function resolveTheme(pref) {
        if (pref === 'system') {
            return systemLight && systemLight.matches ? 'light' : 'dark';
        }
        return pref === 'light' ? 'light' : 'dark';
    }

    function applyTheme(pref) {
        html.setAttribute('data-rd-theme-pref', pref);
        html.setAttribute('data-bs-theme', resolveTheme(pref));
        try {
            window.localStorage.setItem('rd-theme', pref);
        } catch (e) {
            // Storage blocked: the account still keeps the choice.
        }
    }

    function saveTheme(pref) {
        var token = document.querySelector('meta[name="csrf-token"]');
        if (!token || !window.fetch) {
            return;
        }
        window.fetch('/account/theme', {
            method: 'POST',
            credentials: 'same-origin',
            keepalive: true,
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'X-CSRF-TOKEN': token.getAttribute('content'),
            },
            body: JSON.stringify({ theme: pref }),
        }).catch(function () {
            // Offline or signed out: this page still switched.
        });
    }

    function toggleTheme() {
        var next = html.getAttribute('data-bs-theme') === 'light' ? 'dark' : 'light';
        applyTheme(next);
        saveTheme(next);

        // A page that shows the choice (the Appearance selector of the account
        // page) hears it, as it announces its own choice here.
        try {
            window.dispatchEvent(new CustomEvent('rd-theme', { detail: { theme: next } }));
        } catch (e) {
            // Without CustomEvent the page still switched.
        }
    }

    if (systemLight && systemLight.addEventListener) {
        systemLight.addEventListener('change', function () {
            if (html.getAttribute('data-rd-theme-pref') === 'system') {
                html.setAttribute('data-bs-theme', resolveTheme('system'));
            }
        });
    }

    // My Account saves the choice through Livewire and announces it here.
    window.addEventListener('rd-theme', function (event) {
        var pref = event.detail && event.detail.theme;
        if (pref === 'dark' || pref === 'light' || pref === 'system') {
            applyTheme(pref);
        }
    });

    // --- Fullscreen -------------------------------------------------------

    function toggleFullscreen(event) {
        event.preventDefault();
        var doc = document;
        var root = doc.documentElement;
        if (!doc.fullscreenElement && !doc.webkitFullscreenElement) {
            var enter = root.requestFullscreen || root.webkitRequestFullscreen;
            if (enter) {
                enter.call(root);
            }
        } else {
            var exit = doc.exitFullscreen || doc.webkitExitFullscreen;
            if (exit) {
                exit.call(doc);
            }
        }
    }

    function syncFullscreenClass() {
        var on = !!(document.fullscreenElement || document.webkitFullscreenElement);
        html.classList.toggle('rd-is-fullscreen', on);
    }

    // --- Password reveal ---------------------------------------------------
    // Markup: an .input-group holding the <input> and a sibling
    // <div data-password="false"> with an eye icon inside.

    function togglePassword(button) {
        var input = button.parentElement && button.parentElement.querySelector('input');
        if (!input) {
            return;
        }
        var reveal = button.getAttribute('data-password') !== 'true';
        input.type = reveal ? 'text' : 'password';
        button.setAttribute('data-password', reveal ? 'true' : 'false');
        button.classList.toggle('show-password', reveal);
    }

    // --- Dialogs taller than the window ---------------------------------------
    // Markup: a .modal-body that scrolls, or a list with the class rd-scrollbox
    // inside a dialog. A sheet .rd-scrollcue is added after it by this script.
    //
    // The scrollbars of the theme are thin on a clear track, so a form that
    // went on below the footer of its dialog looked complete where the footer
    // cut it. While the box has more below, its lower edge fades into the
    // dialog and its scrollbar is drawn; at the end of the box both go away.
    // The sheet takes its height back with its margin, so nothing moves when
    // it appears.

    function syncScrollCue(box) {
        var more = box.scrollHeight - box.clientHeight > 1;
        var atEnd = box.scrollTop + box.clientHeight >= box.scrollHeight - 2;
        var after = box.classList.contains('modal-body');
        var sheet = after ? box.nextElementSibling : box.lastElementChild;
        var isSheet = sheet && sheet.classList.contains('rd-scrollcue');

        if (more && !isSheet) {
            sheet = document.createElement('div');
            sheet.className = 'rd-scrollcue';
            sheet.setAttribute('aria-hidden', 'true');
            // A box with a ground of its own fades into that ground.
            var ground = getComputedStyle(box).backgroundColor;
            if (ground !== 'rgba(0, 0, 0, 0)' && ground !== 'transparent') {
                sheet.style.setProperty('--rd-scrollcue-to', ground);
            }
            if (after) {
                box.after(sheet);
            } else {
                box.append(sheet);
            }
            // The menu of the sidebar is the one box whose end is out of sight on a
            // laptop screen, and not every browser draws its scrollbar: its sheet
            // carries a mark, so that the menu is known to go on. The body of a
            // dialog carries one too (the sheet that stands after it): its fade
            // alone let a box that began under the footer look cut off, not gone on.
            if (box.classList.contains('rd-sidebar-scroll') || after) {
                sheet.classList.add('rd-scrollcue-mark');
                sheet.innerHTML = '<i class="ri-arrow-down-s-line" aria-hidden="true"></i>';
            }
        }

        if (box.classList.contains('rd-sidebar-scroll')) {
            // Its start is out of sight: the top edge of the menu fades too, so
            // that an entry cut up there is known to go on upward.
            box.classList.toggle('rd-past-start', box.scrollTop > 2);
        }

        box.classList.toggle('rd-scrolls', more);
        if (isSheet) {
            sheet.hidden = !more || atEnd;
        }
    }

    var scrollCueWatched = new WeakSet();

    function watchScrollCue(box) {
        if (scrollCueWatched.has(box)) {
            syncScrollCue(box);
            return;
        }
        scrollCueWatched.add(box);
        box.addEventListener('scroll', function () { syncScrollCue(box); }, { passive: true });
        if (window.ResizeObserver) {
            new ResizeObserver(function () {
                if (box.classList.contains('rd-sidebar-scroll')) {
                    fitMenuEnd(box);
                }
                syncScrollCue(box);
            }).observe(box);
        }
        syncScrollCue(box);
    }

    function watchScrollCues(scope) {
        scope.querySelectorAll('.modal-body, .rd-scrollbox, .rd-sidebar-scroll').forEach(watchScrollCue);
    }

    // --- The menu of the sidebar ---------------------------------------------
    // The menu is longer than the window on every laptop screen (22 lines, about a
    // thousand pixels, in a box of six hundred), and where it came to rest the entry at
    // the top stood sliced in half under the brand. It rests on the edge of a line now:
    // the style asks the browser for that on a scroll made by hand, and the rest is done
    // here, for the scrolls the browser does not snap.

    // Where each line of the menu begins, counted from the start of the menu.
    function menuLineTops(scroller) {
        var origin = scroller.getBoundingClientRect().top - scroller.scrollTop;
        return Array.prototype.map.call(scroller.querySelectorAll(':scope > ul > li'), function (line) {
            return line.getBoundingClientRect().top - origin;
        });
    }

    // The edge of the last line that begins at or above a place of the menu.
    function menuEdgeBelow(scroller, place) {
        var rest = 0;
        var tops = menuLineTops(scroller);
        for (var i = 0; i < tops.length && tops[i] <= place + 0.5; i += 1) {
            rest = tops[i];
        }
        return rest;
    }

    // The end of the menu is the edge of a line too. The last place of the scroll was
    // wherever the content happened to stop. The list takes as much room under its last
    // line as makes the end of the scroll fall on the edge of the first line that still
    // leaves the last entry whole.
    function fitMenuEnd(scroller) {
        var list = scroller.querySelector(':scope > ul');
        if (!list || !list.children.length) {
            return;
        }
        list.style.marginBottom = '0';
        list.style.paddingBottom = '0';
        var tops = menuLineTops(scroller);
        var last = tops[tops.length - 1] + list.lastElementChild.getBoundingClientRect().height;
        var room = scroller.clientHeight;
        var first = 0;
        while (first < tops.length - 1 && last - tops[first] > room) {
            first += 1;
        }
        // A menu that fits its box whole takes no room under its last line.
        var pad = scroller.scrollHeight > room ? tops[first] + room - scroller.scrollHeight : 0;
        list.style.paddingBottom = (pad > 0 ? pad : 0) + 'px';
    }

    // --- The hint of a search field ------------------------------------------
    // Markup: an input[type="search"] whose placeholder lists what the search
    // reads, and the short word on <html data-rd-search-short>. On a phone the
    // browser ended that list with an ellipsis, in the middle of a word, on
    // every list whose search shares its line with another control. Where the
    // whole hint does not fit its field the short word stands in; where it fits
    // again the whole hint returns. The whole hint is kept on the field itself:
    // a re-render brings the placeholder anew.

    function fitSearchHint(input) {
        var full = input.getAttribute('data-full-placeholder') || input.getAttribute('placeholder');
        if (!full) {
            return;
        }
        input.setAttribute('data-full-placeholder', full);
        // A field that is not shown has no width to measure against.
        if (!input.getClientRects().length) {
            return;
        }
        var short = html.getAttribute('data-rd-search-short') || '';
        var context = fitSearchHint.context || (fitSearchHint.context = document.createElement('canvas').getContext('2d'));
        if (!short || !context) {
            return;
        }
        var style = getComputedStyle(input);
        context.font = [style.fontStyle, style.fontWeight, style.fontSize, style.fontFamily].join(' ');
        var room = input.clientWidth - parseFloat(style.paddingLeft) - parseFloat(style.paddingRight);
        input.placeholder = context.measureText(full).width > room ? short : full;
    }

    function fitSearchHints() {
        document.querySelectorAll('input[type="search"]').forEach(fitSearchHint);
    }

    // --- Confirmation ---------------------------------------------------------
    // Markup: the dialog #rd-confirm in the layout, with .rd-confirm-text and
    // .rd-confirm-yes. Livewire asks "are you sure?" with the box of the
    // browser — in the language of the browser, without the theme, the brand
    // or the direction of the page. The question goes to the dialog instead.

    var confirmAnswer = null;

    // tone: '' for any question; 'delete' when the button that asks destroys something.
    // A deletion is drawn as one everywhere: the word of the action as the title and
    // on a red button, as the dialog that deletes a device is. Before, the deletion
    // of a user — the one action of its list that cannot be undone — was asked with
    // the orange button of every safe action.
    function askConfirmation(message, answer, tone) {
        var dialog = document.getElementById('rd-confirm');
        if (!dialog || !window.bootstrap) {
            answer(window.confirm(message));
            return;
        }
        var deleting = tone === 'delete';
        var title = dialog.querySelector('.modal-title');
        var yes = dialog.querySelector('.rd-confirm-yes');
        title.textContent = deleting ? yes.getAttribute('data-delete-text') : title.getAttribute('data-plain-title');
        yes.textContent = deleting ? yes.getAttribute('data-delete-text') : yes.getAttribute('data-plain-text');
        yes.classList.toggle('btn-danger', deleting);
        yes.classList.toggle('btn-primary', !deleting);
        dialog.querySelector('.rd-confirm-text').textContent = message;
        confirmAnswer = answer;
        window.bootstrap.Modal.getOrCreateInstance(dialog).show();
    }

    function brandConfirm(el) {
        var native = el.__livewire_confirm;
        if (!el.hasAttribute('wire:confirm') || typeof native !== 'function' || native.rdBranded) {
            return;
        }
        var message = el.getAttribute('wire:confirm').split('\\n').join('\n');
        var branded = function (action, instead) {
            // The tone is read when the button is used: a re-render brings the attribute anew.
            askConfirmation(message, function (agreed) {
                if (agreed) {
                    action();
                } else {
                    instead();
                }
            }, el.getAttribute('data-rd-confirm') || '');
        };
        branded.rdBranded = true;
        el.__livewire_confirm = branded;
    }

    function initConfirmation() {
        var dialog = document.getElementById('rd-confirm');
        if (!dialog || !window.bootstrap || !window.Livewire) {
            return;
        }
        dialog.querySelector('.rd-confirm-yes').addEventListener('click', function () {
            var answer = confirmAnswer;
            confirmAnswer = null;
            window.bootstrap.Modal.getInstance(dialog).hide();
            if (answer) {
                answer(true);
            }
        });
        dialog.addEventListener('hidden.bs.modal', function () {
            var answer = confirmAnswer;
            confirmAnswer = null;
            if (answer) {
                answer(false);
            }
        });
        // The safe answer has the focus: a slip on Enter asks nothing of the kind.
        dialog.addEventListener('shown.bs.modal', function () {
            dialog.querySelector('.rd-confirm-no').focus();
        });

        // A question that was on the page from the start, and one that a
        // re-render brings: each is read when its directive is set up.
        document.querySelectorAll('[wire\\:confirm]').forEach(brandConfirm);
        window.Livewire.hook('directive.init', function (payload) {
            if (payload.directive.value === 'confirm') {
                brandConfirm(payload.el);
            }
        });
        window.Livewire.hook('morphed', function () {
            watchScrollCues(document);
            fitSearchHints();
        });
    }

    // --- Wire up -----------------------------------------------------------

    function init() {
        document.querySelectorAll('[data-rd-toggle="sidebar"]').forEach(function (el) {
            el.addEventListener('click', onMenuButton);
        });
        document.querySelectorAll('[data-rd-dismiss="sidebar"]').forEach(function (el) {
            el.addEventListener('click', closeOffcanvas);
        });
        document.querySelectorAll('[data-rd-toggle="theme"]').forEach(function (el) {
            el.addEventListener('click', toggleTheme);
        });
        document.querySelectorAll('[data-rd-toggle="fullscreen"]').forEach(function (el) {
            el.addEventListener('click', toggleFullscreen);
        });
        document.addEventListener('fullscreenchange', syncFullscreenClass);
        document.addEventListener('webkitfullscreenchange', syncFullscreenClass);

        // A dialog is asked about once it is open: until then its body has no size.
        document.addEventListener('shown.bs.modal', function (event) {
            watchScrollCues(event.target);
            fitSearchHints();
        });
        watchScrollCues(document);
        fitSearchHints();
        // The face of the page may still be loading: a field is measured again then.
        if (document.fonts && document.fonts.ready && document.fonts.ready.then) {
            document.fonts.ready.then(fitSearchHints);
        }
        // Livewire may load after this script: its own start says so.
        if (window.Livewire) {
            initConfirmation();
        } else {
            document.addEventListener('livewire:initializing', initConfirmation);
        }

        document.querySelectorAll('[data-password]').forEach(function (el) {
            el.addEventListener('click', function () { togglePassword(el); });
        });

        if (window.bootstrap) {
            document.querySelectorAll('[data-bs-toggle="tooltip"]').forEach(function (el) {
                window.bootstrap.Tooltip.getOrCreateInstance(el);
            });
            document.querySelectorAll('[data-bs-toggle="popover"]').forEach(function (el) {
                window.bootstrap.Popover.getOrCreateInstance(el);
            });
        }

        // Bring the current page's menu entry into view when the menu is
        // taller than the window (a phone, or a short laptop screen): an
        // entry more than 400px down is scrolled to sit 300px from the top.
        var scroller = document.querySelector('.rd-sidebar-scroll');
        if (scroller) {
            fitMenuEnd(scroller);
        }
        var entries = scroller ? scroller.querySelectorAll('.rd-current > a') : [];
        var current = entries.length ? entries[entries.length - 1] : null;
        if (current) {
            var offset = current.getBoundingClientRect().top - scroller.getBoundingClientRect().top + scroller.scrollTop;
            if (offset - 300 > 100) {
                scroller.scrollTop = offset - 300;
            }
        }

        // The menu rests on the edge of an entry, never through the middle of one. The
        // style asks the browser for that on a scroll made by hand; it does not do it
        // for a scroll made here, nor for one the browser gives back on a second visit.
        // So the edge is chosen: the last one above the place where the scroll stopped.
        if (scroller && scroller.scrollTop > 2) {
            scroller.scrollTop = menuEdgeBelow(scroller, scroller.scrollTop);
        }

        // A section of the menu that opens or closes moves its end.
        ['shown.bs.collapse', 'hidden.bs.collapse'].forEach(function (name) {
            document.addEventListener(name, function (event) {
                if (scroller && scroller.contains(event.target)) {
                    fitMenuEnd(scroller);
                }
            });
        });

        var lastWidth = window.innerWidth;
        window.addEventListener('resize', function () {
            // Phones fire resize when the URL bar hides; only a width change
            // means the layout should be re-derived.
            if (window.innerWidth !== lastWidth) {
                lastWidth = window.innerWidth;
                setSidebar(widthState());
                document.querySelectorAll('.rd-scrolls').forEach(syncScrollCue);
                fitSearchHints();
            }
        });
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', init);
    } else {
        init();
    }
})();
