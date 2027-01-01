import './floating-cart';

(function () {
    const focusableSelector = 'a[href], button:not([disabled]), input:not([disabled]):not([type="hidden"]), select:not([disabled]), textarea:not([disabled]), [tabindex]:not([tabindex="-1"])';
    const previousFocusMap = new WeakMap();

    const getVisibleDialogs = () =>
        Array.from(document.querySelectorAll('[role="dialog"], [role="alertdialog"]')).filter(
            (el) => !el.classList.contains('hidden')
        );

    const observer = new MutationObserver((mutations) => {
        mutations.forEach((m) => {
            const target = m.target;
            if (!(target instanceof HTMLElement)) return;
            const role = target.getAttribute('role');
            if (role !== 'dialog' && role !== 'alertdialog') return;

            const isOpen = !target.classList.contains('hidden');
            if (isOpen && !previousFocusMap.has(target)) {
                previousFocusMap.set(target, document.activeElement instanceof HTMLElement ? document.activeElement : null);
                const firstFocusable = target.querySelector(focusableSelector);
                if (firstFocusable instanceof HTMLElement) {
                    setTimeout(() => firstFocusable.focus(), 10);
                }
            } else if (!isOpen && previousFocusMap.has(target)) {
                const prev = previousFocusMap.get(target);
                previousFocusMap.delete(target);
                if (prev && document.contains(prev) && typeof prev.focus === 'function') {
                    prev.focus();
                }
            }
        });
    });

    const startObserver = () => {
        observer.observe(document.body, {
            subtree: true,
            attributes: true,
            attributeFilter: ['class'],
        });
    };

    document.addEventListener('keydown', (e) => {
        if (e.key !== 'Tab') return;
        const openDialogs = getVisibleDialogs();
        if (openDialogs.length === 0) return;

        const topDialog = openDialogs[openDialogs.length - 1];
        const focusables = Array.from(topDialog.querySelectorAll(focusableSelector)).filter(
            (el) => el instanceof HTMLElement && el.offsetParent !== null
        );
        if (focusables.length === 0) return;

        const first = focusables[0];
        const last = focusables[focusables.length - 1];

        if (e.shiftKey && (document.activeElement === first || !topDialog.contains(document.activeElement))) {
            e.preventDefault();
            last.focus();
        } else if (!e.shiftKey && (document.activeElement === last || !topDialog.contains(document.activeElement))) {
            e.preventDefault();
            first.focus();
        }
    });

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', startObserver);
    } else {
        startObserver();
    }
})();
