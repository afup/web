// Limite le nombre de cases cochées dans chaque élément [data-max-checked="N"] : une fois N cases cochées,
// les autres sont désactivées. La validation côté serveur reste la garantie.
document.querySelectorAll('[data-max-checked]').forEach(function (container) {
    var max = parseInt(container.getAttribute('data-max-checked'), 10);
    var checkboxes = container.querySelectorAll('input[type="checkbox"]');

    var update = function () {
        var checked = Array.prototype.filter.call(checkboxes, function (checkbox) {
            return checkbox.checked;
        }).length;
        checkboxes.forEach(function (checkbox) {
            checkbox.disabled = !checkbox.checked && checked >= max;
        });
    };

    checkboxes.forEach(function (checkbox) {
        checkbox.addEventListener('change', update);
    });
    update();
});
