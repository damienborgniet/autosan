/* Coche en direct les règles du mot de passe sous chaque champ « nouveau mot de passe » (data-pw). */
(function () {
  'use strict';
  var tests = {
    len: function (v) { return v.length >= 12; },
    lower: function (v) { return /\p{Ll}/u.test(v); },
    upper: function (v) { return /\p{Lu}/u.test(v); },
    digit: function (v) { return /\d/.test(v); },
    symbol: function (v) { return /[^\p{L}\d]/u.test(v); }
  };
  Array.prototype.forEach.call(document.querySelectorAll('input[data-pw]'), function (input) {
    var list = input.closest('label, .adm-field') && input.closest('label, .adm-field').querySelector('[data-pw-rules]');
    if (!list) return;
    var update = function () {
      Array.prototype.forEach.call(list.querySelectorAll('[data-rule]'), function (li) {
        var ok = tests[li.getAttribute('data-rule')](input.value);
        li.classList.toggle('ok', ok);
      });
    };
    input.addEventListener('input', update);
    update();
  });
})();
