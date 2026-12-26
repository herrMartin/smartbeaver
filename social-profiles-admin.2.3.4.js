(function () {
    'use strict';

    document.querySelectorAll('[data-social-profile]').forEach(function (profile) {
        const url = profile.querySelector('input[type="url"]');
        const placements = profile.querySelectorAll('input[type="checkbox"]');

        function updatePlacements() {
            const empty = url.value.trim() === '';
            placements.forEach(function (placement) {
                placement.disabled = empty;
                if (empty) {
                    placement.checked = false;
                }
            });
        }

        url.addEventListener('input', updatePlacements);
        window.addEventListener('pageshow', updatePlacements);
        updatePlacements();
    });
})();
