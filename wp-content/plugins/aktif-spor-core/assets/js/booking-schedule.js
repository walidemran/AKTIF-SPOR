/**
 * Two-step day + time picker for the AKTİF SPOR booking forms.
 * Progressive enhancement: the server-rendered radios remain the source of truth.
 */
(function () {
  'use strict';

  function initCalendar(root) {
    var cards = Array.prototype.slice.call(root.querySelectorAll('.as-gun-kart'));
    var panels = Array.prototype.slice.call(root.querySelectorAll('.as-slot-panel'));
    if (!cards.length) return;

    var form = root.closest('form');
    var summary = form ? form.querySelector('[data-as-secilen]') : null;

    function selectDay(card, focusPanel) {
      cards.forEach(function (item) {
        var active = item === card;
        item.classList.toggle('is-active', active);
        item.setAttribute('aria-selected', active ? 'true' : 'false');
      });

      panels.forEach(function (panel) {
        var active = panel.getAttribute('data-date') === card.getAttribute('data-date');
        panel.hidden = !active;
        panel.classList.toggle('is-visible', active);
      });

      if (focusPanel && window.matchMedia('(max-width: 640px)').matches) {
        var visible = panels.filter(function (panel) { return !panel.hidden; })[0];
        if (visible && root.scrollIntoView) root.scrollIntoView({ block: 'nearest' });
      }

      updateSummary();
    }

    function updateSummary() {
      if (!summary) return;
      var checked = form.querySelector('input[name="as_slot"]:checked');
      if (!checked) {
        summary.hidden = true;
        summary.textContent = '';
        return;
      }

      var card = cards.filter(function (item) {
        return item.classList.contains('is-active');
      })[0];
      if (!card) card = cards[0];

      var label = form.querySelector('label[for="' + checked.id + '"]');
      var time = label ? label.querySelector('.as-slot-zaman').textContent.trim() : checked.value;
      var prefix = summary.getAttribute('data-label') || '';
      summary.textContent = prefix + ': ' + card.getAttribute('data-date-label') + ' • ' + time;
      summary.hidden = false;
    }

    cards.forEach(function (card) {
      card.addEventListener('click', function () { selectDay(card, true); });
    });

    if (form) {
      form.addEventListener('change', function (event) {
        if (event.target && event.target.name === 'as_slot') {
          root.querySelectorAll('.as-slot-pill').forEach(function (pill) {
            pill.classList.remove('is-selected');
          });
          var label = form.querySelector('label[for="' + event.target.id + '"]');
          if (label) label.classList.add('is-selected');
          updateSummary();
        }
      });
    }

    var firstOpen = cards.filter(function (card) {
      return parseInt(card.getAttribute('data-open'), 10) > 0;
    })[0] || cards[0];

    var checked = form ? form.querySelector('input[name="as_slot"]:checked') : null;
    if (checked) {
      var checkedLabel = form.querySelector('label[for="' + checked.id + '"]');
      var panel = checkedLabel ? checkedLabel.closest('.as-slot-panel') : null;
      var match = panel ? cards.filter(function (card) {
        return card.getAttribute('data-date') === panel.getAttribute('data-date');
      })[0] : null;
      if (match) firstOpen = match;
      if (checkedLabel) checkedLabel.classList.add('is-selected');
    }

    selectDay(firstOpen, false);
  }

  function init() {
    document.querySelectorAll('[data-as-takvim]').forEach(initCalendar);
  }

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', init);
  } else {
    init();
  }
})();
