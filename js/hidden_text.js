/* ============================================================
   hidden_text.js — сокрытие длинного текста в заголовках
   карточек. Текст обрезается по заданному числу символов,
   в конец подставляется многоточие. Полный текст сохраняется
   в атрибуте title, поэтому доступен во всплывающей подсказке.
   ============================================================ */

document.addEventListener('DOMContentLoaded', function () {

    /* Ограничения длины для разных типов элементов */
    var LIMITS = {
        '.cut-title': 52,   /* заголовки новостей и акций */
        '.cut-text':  70    /* описания блюд в карточках  */
    };

    function cutText(selector, limit) {
        document.querySelectorAll(selector).forEach(function (element) {
            var fullText = element.textContent.trim();

            if (fullText.length > limit) {
                element.setAttribute('title', fullText);
                element.textContent = fullText.slice(0, limit).trim() + '…';
            }
        });
    }

    for (var selector in LIMITS) {
        if (Object.prototype.hasOwnProperty.call(LIMITS, selector)) {
            cutText(selector, LIMITS[selector]);
        }
    }

});
