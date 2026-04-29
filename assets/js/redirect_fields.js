document.querySelector('#add-redirect').addEventListener('click', function () {

    const container = document.querySelector('.redirects-container');
    const template = document.querySelector('#redirect-template').innerHTML;

    let index = container.children.length;

    let html = template.replace(/__NUM__/g, index);

    let div = document.createElement('div');
    div.innerHTML = html.trim();

    const block = div.firstElementChild;

    let newPriority = 5;

    const allPriorityInputs = container.querySelectorAll('.redirect-input input[name*="[priority]"]');

    if (allPriorityInputs.length > 0) {
        // берём предыдущее значение
        let lastVal = parseInt(allPriorityInputs[allPriorityInputs.length - 1].value || '0', 10);

        if (isNaN(lastVal) || lastVal <= 0) {
            newPriority = 5;
        } else {
            if (lastVal % 5 === 0) {
                newPriority = lastVal + 5;
            } else {
                newPriority = lastVal + (5 - (lastVal % 5));
            }
        }
    }

    // вставляем priority в новый блок
    const priorityInput = block.querySelector('input[name="redirect_fields[' + index + '][priority]"]');
    if (priorityInput) {
        priorityInput.value = newPriority;
    }

    // добавляем новый блок в контейнер
    container.appendChild(block);
});

document.addEventListener('click', function (e) {
    // Проверяем — кликнули ли по кнопке удаления
    if (e.target.matches('.redirect-delete span')) {

        const wrap = e.target.closest('.redirect-field-wrap');
        if (!wrap) return;

        // Анимация исчезновения
        wrap.style.transition = '0.25s';
        wrap.style.opacity = '0';
        wrap.style.transform = 'translateX(-10px)';

        setTimeout(() => {
            wrap.remove();
            renumberRedirectItems();
        }, 250);
    }
});