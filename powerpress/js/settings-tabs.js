/** sidebar button expand on settings tab entry */
(function () {
    const EXPAND_MS = 300;

    /** tab bar state + sidebar button expand for the entered tab */
    const expand = (evt) => {
        // 1. TAB LEFT + TAB ENTERED
        const bar = document.getElementById('pp-settings-tab-bar');
        const enteredTab = evt.currentTarget.dataset.ppTab;
        const left = document.querySelector(`[data-pp-subnav="${bar.dataset.currentTab}"]`);
        const entered = document.querySelector(`[data-pp-subnav="${enteredTab}"]`);
        bar.dataset.currentTab = enteredTab;

        // 2. USER CLICK + SIDEBAR BUTTONS GAINED + MOTION ALLOWED
        const reduced = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
        if (!evt.isTrusted || !entered || left || reduced) {
            return;
        }

        // 3. HEIGHT 0 TO FULL + CLIP UNTIL THE LAST EXPAND ENDS
        entered.style.overflow = 'hidden';
        const animation = entered.animate(
            [{ height: '0px' }, { height: `${entered.scrollHeight}px` }],
            { duration: EXPAND_MS, easing: 'ease' }
        );
        const unclip = () => {
            if (entered.getAnimations().length === 0) {
                entered.style.overflow = '';
            }
        };
        animation.addEventListener('finish', unclip);
        animation.addEventListener('cancel', unclip);
    };

    document.querySelectorAll('[data-pp-tab]').forEach((button) => {
        button.addEventListener('click', expand);
    });

    window.powerpressSettingsTabs = { expand };
})();
