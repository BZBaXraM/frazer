(function ($) {
    'use strict';
    if (!$ || window.FlazerSite) return;
    window.FlazerSite = {initialized: true};
    $(function () {
        var mobile = window.matchMedia('(max-width: 992px)');
        var reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)');
        var finePointer = window.matchMedia('(hover: hover) and (pointer: fine)');
        var header = document.querySelector('.header'), toggler = document.querySelector('.scrolled-menu');
        var close = document.querySelector('.header-close'), language = document.querySelector('.header-lng');
        var languageButton = document.querySelector('.header-lng__span');
        var isOpen = false, isSticky = false, wasMobile = mobile.matches;
        var headerSpace = 143, scrollFrame = 0, resizeFrame = 0;
        var sections = Array.from(document.querySelectorAll('.scrollspy-item[id]'));
        function closeLanguages() {
            if (language) language.classList.remove('is-language-open');
            if (languageButton) languageButton.setAttribute('aria-expanded', 'false');
        }
        function syncMenu() {
            if (!header || !toggler) return;
            var visible = mobile.matches ? isOpen : (!isSticky || isOpen);
            header.classList.toggle('header-scrolled', !mobile.matches && isSticky);
            header.classList.toggle('is-menu-open', isOpen);
            header.setAttribute('aria-hidden', String(!visible)); header.inert = !visible;
            toggler.setAttribute('aria-expanded', String(isOpen));
            toggler.classList.toggle('is-visible', !isOpen && (mobile.matches || isSticky));
            document.body.classList.toggle('menu-open', mobile.matches && isOpen);
            document.body.classList.toggle('body-scrolled', !mobile.matches && isSticky);
        }
        function setMenu(open, restoreFocus) {
            isOpen = open; closeLanguages(); syncMenu();
            if (open && close) close.focus(); else if (restoreFocus && toggler) toggler.focus();
        }
        function measureHeader() {
            if (!header || mobile.matches) return;
            header.classList.remove('header-scrolled', 'is-menu-open');
            headerSpace = Math.ceil(header.getBoundingClientRect().height + 25);
            document.documentElement.style.setProperty('--flazer-header-space', headerSpace + 'px');
        }
        function updateScroll() {
            scrollFrame = 0;
            var nextSticky = !mobile.matches && window.scrollY > headerSpace;
            if (nextSticky !== isSticky) { isSticky = nextSticky; isOpen = false; }
            syncMenu();
            var active;
            sections.forEach(function (section) { var b = section.getBoundingClientRect(); if (b.top <= 60 && b.bottom > 60) active = section.id; });
            document.querySelectorAll('.sidebar a[href^="#"]').forEach(function (link) {
                var current = link.getAttribute('href') === '#' + active;
                link.classList.toggle('active', current);
                if (current) link.setAttribute('aria-current', 'location'); else link.removeAttribute('aria-current');
            });
        }
        function updateLayout() {
            resizeFrame = 0;
            if (wasMobile !== mobile.matches) { isOpen = false; closeLanguages(); }
            wasMobile = mobile.matches; measureHeader(); updateScroll();
            if (mobile.matches || !finePointer.matches || reducedMotion.matches) {
                document.querySelectorAll('.mouse-parallax-bg, .mouse-parallax-bg1, .mouse-parallax-bg2').forEach(function (node) { node.style.removeProperty('transform'); });
            }
        }
        if (toggler) toggler.addEventListener('click', function () { setMenu(!isOpen, !isOpen); });
        if (close) close.addEventListener('click', function () { setMenu(false, true); });
        document.addEventListener('click', function (event) {
            if (languageButton && languageButton.contains(event.target)) {
                var expanded = language.classList.toggle('is-language-open'); languageButton.setAttribute('aria-expanded', String(expanded));
            } else if (language && !language.contains(event.target)) closeLanguages();
            if (header && header.contains(event.target) && event.target.closest('a[href]') && mobile.matches) setMenu(false, false);
        });
        document.addEventListener('keydown', function (event) {
            if (event.key === 'Escape') {
                if (language && language.classList.contains('is-language-open')) { closeLanguages(); languageButton.focus(); }
                else if (isOpen) { event.preventDefault(); setMenu(false, true); }
            }
            if (event.key === 'Tab' && mobile.matches && isOpen && header) {
                var focusable = Array.from(header.querySelectorAll('a[href],button:not([disabled]),input:not([disabled]),[tabindex="0"]')).filter(function (node) { return node.getClientRects().length > 0; });
                var first = focusable[0], last = focusable[focusable.length - 1];
                if (event.shiftKey && document.activeElement === first) { event.preventDefault(); last.focus(); }
                else if (!event.shiftKey && document.activeElement === last) { event.preventDefault(); first.focus(); }
            }
        });
        window.addEventListener('scroll', function () { if (!scrollFrame) scrollFrame = requestAnimationFrame(updateScroll); }, {passive: true});
        window.addEventListener('resize', function () { if (!resizeFrame) resizeFrame = requestAnimationFrame(updateLayout); }, {passive: true});
        window.addEventListener('load', updateLayout, {once: true});
        document.addEventListener('show.bs.modal', function () { if (isOpen) setMenu(false, false); });
        // Slick owns its responsive resize. Initialization is guarded at script and element level.
        function slider(selector, options) {
            if (!$.fn.slick) return;
            $(selector).not('.slick-initialized').each(function () { $(this).slick(options); });
        }
        slider('.first-slider', {infinite:true, slidesToShow:2, slidesToScroll:1, arrows:false, dots:true, autoplay:!reducedMotion.matches, responsive:[{breakpoint:993,settings:{slidesToShow:1,slidesToScroll:1}}]});
        slider('.logo-slider', {infinite:true, slidesToShow:5, slidesToScroll:5, arrows:false, autoplay:!reducedMotion.matches, responsive:[{breakpoint:993,settings:{slidesToShow:1,slidesToScroll:1}}]});
        slider('.page-block6', {infinite:true, slidesToShow:2, slidesToScroll:2, dots:true, arrows:false, responsive:[{breakpoint:768,settings:{slidesToShow:1,slidesToScroll:1}}]});
        if ($.fn.fancybox) $('[data-fancybox="gallery"]').fancybox({animationEffect:false});
        $('.page-block3__name').attr({role:'button',tabindex:'0'});
        $(document).on('click.flazerSite', '.page-block3__name', function () {
            var block = $(this).closest('.page-block3'), name = $(this).attr('data-name');
            block.find('.page-block3__name').removeClass('active'); $(this).addClass('active');
            block.find('.page-block3__content').hide().filter(function () { return this.getAttribute('data-content') === name; }).show();
        }).on('keydown.flazerSite', '.page-block3__name', function (event) { if (event.key === 'Enter' || event.key === ' ') { event.preventDefault(); $(this).trigger('click'); } });
        $(document).on('click.flazerSite', '.sidebar-down', function () { $(this).siblings('ul').stop(true,true).slideToggle(reducedMotion.matches?0:200); $(this).toggleClass('sidebar-down-opened'); });
        $(document).on('click.flazerSite', '.sidebar a[href]', function (event) {
            var url; try { url = new URL(this.href, location.href); } catch (error) { return; }
            if (!url.hash || url.origin !== location.origin || url.pathname !== location.pathname) return;
            var id; try { id = decodeURIComponent(url.hash.slice(1)); } catch (error) { return; }
            var target = document.getElementById(id); if (!target) return;
            event.preventDefault(); target.scrollIntoView({behavior:reducedMotion.matches?'auto':'smooth',block:'start'});
        });
        var parallax = Array.from(document.querySelectorAll('.mouse-parallax-bg, .mouse-parallax-bg1, .mouse-parallax-bg2'));
        var pointerFrame = 0, pointerX = 0, pointerY = 0;
        if (parallax.length) window.addEventListener('pointermove', function (event) {
            if (mobile.matches || !finePointer.matches || reducedMotion.matches) return;
            pointerX = event.clientX / window.innerWidth; pointerY = event.clientY / window.innerHeight;
            if (!pointerFrame) pointerFrame = requestAnimationFrame(function () { pointerFrame = 0; parallax.forEach(function (node) { node.style.transform = 'translate(' + (-pointerX*50) + 'px,' + (-pointerY*50) + 'px)'; }); });
        }, {passive:true});
        updateLayout();
        if (!window.FLAZER_AI_DISABLED && !window.__flazerAiWidgetLoaded && !document.querySelector('script[src*="ai-widget.js"]')) {
            var aiScript = document.createElement('script');
            aiScript.src = '/assets/apps/js/ai-widget.js?v=20261224-lead-name';
            aiScript.defer = true;
            document.body.appendChild(aiScript);
        }
    });
}(window.jQuery));
