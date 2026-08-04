/* ============================================================
   main.js — общие динамические элементы сайта KITSUNE:
   бургер-меню, окно поиска, переключение категорий меню.
   ============================================================ */

document.addEventListener('DOMContentLoaded', function () {

    var burgerToggle = document.getElementById('burgerToggle');
    var burgerPanel  = document.getElementById('burgerPanel');
    var searchToggle = document.getElementById('searchToggle');
    var searchPanel  = document.getElementById('searchPanel');
    var searchClose  = document.getElementById('searchClose');

    /* ---------- Бургер-меню ---------- */
    if (burgerToggle && burgerPanel) {
        burgerToggle.addEventListener('click', function () {
            burgerPanel.classList.toggle('is-open');
            if (searchPanel) {
                searchPanel.classList.remove('is-open');
            }
        });
    }

    /* ---------- Окно поиска ---------- */
    if (searchToggle && searchPanel) {
        searchToggle.addEventListener('click', function () {
            searchPanel.classList.toggle('is-open');
            if (burgerPanel) {
                burgerPanel.classList.remove('is-open');
            }
            var field = searchPanel.querySelector('input');
            if (field) {
                field.focus();
            }
        });
    }

    /* Кнопке «Закрыть» задан type="button", иначе она отправляет форму
       и браузер переходит на страницу результатов поиска. */
    if (searchClose && searchPanel) {
        searchClose.addEventListener('click', function () {
            searchPanel.classList.remove('is-open');
        });
    }

    /* Закрытие всплывающих окон по клику вне их области */
    document.addEventListener('click', function (event) {
        var insideHeader = event.target.closest('.header');
        var insidePanel  = event.target.closest('.burger-panel, .search-panel');

        if (!insideHeader && !insidePanel) {
            if (burgerPanel) { burgerPanel.classList.remove('is-open'); }
            if (searchPanel) { searchPanel.classList.remove('is-open'); }
        }
    });

    /* ---------- Переключение категорий меню ---------- */
    var categories = document.querySelectorAll('.category');

    categories.forEach(function (category) {
        category.addEventListener('click', function () {
            categories.forEach(function (item) {
                item.classList.remove('is-active');
            });
            category.classList.add('is-active');
        });
    });

});
