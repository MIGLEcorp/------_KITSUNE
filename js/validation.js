/* ============================================================
   validation.js — механизм проверки корректности данных,
   вводимых пользователем в форму обратной связи.
   Проверка выполняется на клиенте до отправки формы;
   повторная проверка тех же правил выполняется на сервере
   в файле php/feedback.php.
   ============================================================ */

document.addEventListener('DOMContentLoaded', function () {

    var form = document.getElementById('feedbackForm');

    if (!form) {
        return;
    }

    /* Правила проверки: поле — функция, возвращающая true при корректном значении */
    var RULES = {
        name: function (value) {
            return value.trim().length >= 2;
        },
        phone: function (value) {
            /* Допускаются пробелы, скобки и дефисы, значимых цифр — 11 */
            var digits = value.replace(/\D/g, '');
            return /^[78]\d{10}$/.test(digits);
        },
        message: function (value) {
            return value.trim().length >= 10;
        }
    };

    function validateField(field) {
        var rule = RULES[field.name];

        if (!rule) {
            return true;
        }

        var isValid = rule(field.value);
        field.parentElement.classList.toggle('is-invalid', !isValid);

        return isValid;
    }

    /* Проверка поля при потере фокуса — пользователь видит ошибку сразу */
    Object.keys(RULES).forEach(function (name) {
        var field = form.elements[name];

        if (field) {
            field.addEventListener('blur', function () {
                validateField(field);
            });
        }
    });

    /* Итоговая проверка перед отправкой формы */
    form.addEventListener('submit', function (event) {
        var isFormValid = true;

        Object.keys(RULES).forEach(function (name) {
            var field = form.elements[name];

            if (field && !validateField(field)) {
                isFormValid = false;
            }
        });

        if (!isFormValid) {
            event.preventDefault();
            var firstInvalid = form.querySelector('.field.is-invalid input, .field.is-invalid textarea');

            if (firstInvalid) {
                firstInvalid.focus();
            }
        }
    });

});
