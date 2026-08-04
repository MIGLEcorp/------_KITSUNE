/* ============================================================
   faq.js — раскрывающийся блок «Часто задаваемые вопросы».
   При клике по вопросу открывается ответ, а ранее открытый
   пункт закрывается, чтобы на экране был только один ответ.
   ============================================================ */

document.addEventListener('DOMContentLoaded', function () {

    var questions = document.querySelectorAll('.faq-question');

    questions.forEach(function (question) {
        question.addEventListener('click', function () {
            var item   = question.parentElement;
            var isOpen = item.classList.contains('is-open');

            /* Закрываем все пункты списка */
            document.querySelectorAll('.faq-item').forEach(function (other) {
                other.classList.remove('is-open');
                other.querySelector('.sign').textContent = '+';
            });

            /* Открываем текущий, если он был закрыт */
            if (!isOpen) {
                item.classList.add('is-open');
                question.querySelector('.sign').textContent = '−';
            }
        });
    });

});
