(function () {
    'use strict';

    var questions = document.querySelectorAll('.faq-question');

    questions.forEach(function (button) {
        button.addEventListener('click', function () {
            var expanded = button.getAttribute('aria-expanded') === 'true';
            var panelId = button.getAttribute('aria-controls');
            var panel = panelId ? document.getElementById(panelId) : null;

            questions.forEach(function (other) {
                var otherPanelId = other.getAttribute('aria-controls');
                var otherPanel = otherPanelId ? document.getElementById(otherPanelId) : null;
                other.setAttribute('aria-expanded', 'false');
                if (otherPanel) {
                    otherPanel.hidden = true;
                }
            });

            if (!expanded && panel) {
                button.setAttribute('aria-expanded', 'true');
                panel.hidden = false;
            }
        });
    });
})();
