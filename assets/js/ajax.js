import { post } from './api';

let timeout, newCategoryInput;

document.addEventListener('turbo:load', initAjax);

// Autosave of .api-form forms. Delegated: live refresh may replace the inputs.
for (const type of ['input', 'change']) {
    document.addEventListener(type, function (e) {
        const input = e.target.closest('.api-form input, .api-form select, .api-form textarea');
        if (!input || input.closest('[data-action-form]')) return;
        clearTimeout(timeout);
        timeout = setTimeout(function () {
            if (input.value.length > 0) {
                sendForm(input.form);
            }
        }, 300);
    });
}

function initAjax() {
    let pnjSearch = document.getElementById("pnj-search");
    if (pnjSearch) {
        pnjSearch.addEventListener("input", filterPnjs);
    }

    let newCategoryBtn = document.getElementById("newCategoryBtn");
    newCategoryInput = document.getElementById("newCategory");
    if (newCategoryBtn) {
        newCategoryBtn.addEventListener('click', newCategory);
        newCategoryInput.addEventListener('keypress', (e) => {
            if (e.key === 'Enter') {
                newCategory();
            }
        })
    }

    let gold = document.getElementById("gold");
    if (gold) {
        gold.addEventListener('input', () => {
            clearTimeout(timeout);
            timeout = setTimeout(function () {
                updateGold(gold.value);
            }, 300);
        })
    }
}

// Something changed in the game (assets/js/live.js): refresh forms and gold, except the field being edited.
document.addEventListener('game:changed', function () {
    for (let form of document.querySelectorAll('form.api-form[update]')) {
        fetch('/api/' + form.getAttribute('update'))
            .then(response => response.ok ? response.json() : null)
            .then(data => data && updateFormInputs(form, data));
    }

    let gold = document.getElementById("gold");
    if (gold && gold !== document.activeElement) {
        fetch('/api/gold/get')
            .then(response => response.ok ? response.json() : null)
            .then(value => { if (value !== null) gold.value = value; });
    }

    filterPnjs();
});

// Resource +/- buttons (PV/PC/PM). Delegated so cards replaced by live refresh keep working.
// Clicks are batched per stat and sent as one delta; [data-pending] keeps live.js from replacing the card meanwhile.
document.addEventListener('click', function (e) {
    const btn = e.target.closest('.stat-controls > button');
    if (!btn) return;

    const container = btn.parentElement,
        op = btn.textContent.trim() === '+' ? 1 : -1,
        max = parseInt(container.getAttribute('max')),
        span = container.querySelector('span'),
        actual = parseInt(span.textContent);

    if (!((op === 1 && actual < max) || (op === -1 && actual > 0))) return;

    clearTimeout(container.updateTimeout);
    container.delta = (container.delta || 0) + op;
    container.dataset.pending = '';
    container.querySelector('.mask').style.height = Math.min(100, 100 - Math.round((actual + op) * 100 / max)) + '%';
    span.textContent = actual + op;

    container.updateTimeout = setTimeout(function () {
        const delta = container.delta;
        container.delta = 0;
        post('/api/stat/' + container.getAttribute('type').toLowerCase() + '/' + container.getAttribute('id') + '/' + container.getAttribute('stat') + '/' + delta)
            .then(response => response.ok ? response.json() : Promise.reject(response))
            .then(value => { span.textContent = value; })
            .catch(fail)
            .finally(() => { if (!container.delta) delete container.dataset.pending; });
    }, 300);
});


document.addEventListener("click", function(e){
    let deleteCategoryBtn = e.target.closest(".deleteCategoryBtn");
    let addItemBtn = e.target.closest(".newItemBtn");
    let deleteItemBtn = e.target.closest(".deleteItemBtn");
    let increaseCountBtn = e.target.closest(".addQuantity");
    let decreaseCountBtn = e.target.closest(".removeQuantity");

    if(deleteCategoryBtn){
        deleteCategory(deleteCategoryBtn.parentElement.parentElement.parentElement);
    }
    else if (addItemBtn) {
        newItem(addItemBtn.parentElement.previousElementSibling);
    }
    else if (deleteItemBtn) {
        deleteItem(deleteItemBtn.parentElement);
    }
    else if (increaseCountBtn) {
        changeCount(1, increaseCountBtn);
    }
    else if (decreaseCountBtn) {
        changeCount(-1, decreaseCountBtn);
    }
});

document.addEventListener("keydown", function(e){
    let categoryNameInput = e.target.closest(".categoryName");
    let itemNameInput = e.target.closest(".itemName");
    let itemCountInput = e.target.closest(".itemCount");
    let newItemInput = e.target.closest(".newItem");

    if(categoryNameInput){
        clearTimeout(timeout);
        timeout = setTimeout(function() {
            updateCategory(categoryNameInput);
        }, 100);
    }
    else if (newItemInput && e.key === 'Enter') {
        newItem(newItemInput);
    }
    else if(itemNameInput){
        clearTimeout(timeout);
        timeout = setTimeout(function() {
            updateItem(itemNameInput.parentElement);
        }, 100);
    }
    else if(itemCountInput){
        clearTimeout(timeout);
        timeout = setTimeout(function() {
            updateItem(itemCountInput.parentElement);
        }, 100);
    }
});

function sendForm (form) {
    post(form.action, new FormData(form))
        .then(function (response) {
            if (response.status !== 200) {
                console.log(response);
                fail();
            }
            else {
                validate();
                document.dispatchEvent(new Event('live:refresh'));
            }
        });
}

function validate () {
    document.getElementById('validate').style.opacity = "1";
    document.getElementById('validate').style.fontSize = "40px";
    setTimeout(function() {
        document.getElementById('validate').style.opacity = "0";
        setTimeout(function() {
            document.getElementById('validate').style.transition = "none";
            document.getElementById('validate').style.fontSize = "20px";
            document.getElementById('validate').style.transition = "0.3s";

        }, 400)
    }, 2000)
}

function fail () {
    document.getElementById('fail').style.opacity = "1";
    document.getElementById('fail').style.fontSize = "40px";
    setTimeout(function() {
        document.getElementById('fail').style.opacity = "0";
        setTimeout(function() {
            document.getElementById('fail').style.transition = "none";
            document.getElementById('fail').style.fontSize = "20px";
            document.getElementById('fail').style.transition = "0.3s";

        }, 400)
    }, 2000)
}

function updateFormInputs(form, data) {
    let elements = form.querySelectorAll("input:not([type='hidden']), select, textarea");
    for (let element of elements) {
        // [data-no-sync]: shows a value the server doesn't hold yet (pending change request)
        if (element !== document.activeElement && !element.hasAttribute('data-no-sync') && element.id) {
            let ids = element.getAttribute('id').split('_');
            let attribute = ids[ids.length - 1]
            if (attribute === 'token') {
                element.value = data.token?.id ?? ''
            }
            else if (attribute in data) {
                element.value = data[attribute] ?? '';
            }
        }
    }
}

function filterPnjs () {
    const pnjSearch = document.getElementById("pnj-search");
    if (!pnjSearch) return;
    for (let pnj of document.getElementsByClassName("pnj-card")) {
        if (pnj.querySelector('h6').textContent.toLowerCase().includes(pnjSearch.value.toLowerCase()) || pnjSearch.value === '') {
            pnj.classList.remove('hidden');
        }
        else {
            pnj.classList.add('hidden');
        }
    }
}

function newCategory () {
    let value = newCategoryInput.value;
    if (value.length > 0) {
        post('/api/category/create', { name: value })
            .then(function (response) {
                if (response.status === 200) {
                    response.json()
                        .then(function (category) {
                            let html = `
                                    <div class="col col-6 category" data-id="` + category.id + `">
                                        <div class="border border-darker rounded">
                                            <div class="input-group d-flex justify-content-between">
                                                <input class="form-control border-0 categoryName" style="font-size: 24px">
                                                <button class="btn btn-dark rounded-0 deleteCategoryBtn" style="max-width: 55px;"><i class="bi-trash"></i></button>
                                            </div>
                                            <ul class="list-group">
                                                    <li class="list-group-item d-flex justify-content-between align-items-center input-group bg-transparent border-darker p-0 rounded-0 border-bottom-0 border-end-0 border-start-0">
                                                    <input class="form-control border-0 newItem" id="newItem" placeholder="Nouvel objet" aria-label="Nouvel objet">
                                                    <div class="input-group-append ">
                                                        <button class="btn btn-dark rounded-0 newItemBtn" type="button">Ajouter</button>
                                                    </div>
                                                </li>
                                            </ul>
                                        </div>
                                    </div>
                                `
                            let elem = fromHTML(html);
                            elem.querySelector('.categoryName').value = category.name;
                            document.getElementById("categories").insertBefore(elem, document.getElementById("lastCategory"));
                            newCategoryInput.value = "";
                        });
                } else {
                    response.json()
                        .then(response => console.log(response));
                }
            });
    }
}

function deleteCategory(categoryElem) {
    post('/api/category/delete/' + categoryElem.dataset.id)
        .then(function (response) {
            if (response.status === 200) {
                categoryElem.remove()
            } else {
                response.json()
                    .then(response => console.log(response));
            }
        });
}

function updateCategory(categoryNameInput) {
    if (categoryNameInput.value.length > 0) {
        post('/api/category/update/' + categoryNameInput.closest('.category').dataset.id, { name: categoryNameInput.value })
            .then(function (response) {
                if (response.status === 200) {
                    validate();
                } else {
                    response.json()
                        .then(response => console.log(response));
                }
            });
    }
}

function fromHTML(html, trim = true) {
    // Process the HTML string.
    html = trim ? html.trim() : html;
    if (!html) return null;

    // Then set up a new template element.
    const template = document.createElement('template');
    template.innerHTML = html;
    const result = template.content.children;

    // Then return either an HTMLElement or HTMLCollection,
    // based on whether the input HTML had one or more roots.
    if (result.length === 1) return result[0];
    return result;
}

function newItem (newItemInput) {
    let value = newItemInput.value;
    if (value.length > 0) {
        post('/api/item/create/' + newItemInput.closest('.category').dataset.id, { name: value })
            .then(function (response) {
                if (response.status === 200) {
                    response.json()
                        .then(function (item) {
                            let html = `
                                    <li class="list-group-item d-flex justify-content-between align-items-center input-group bg-transparent border-darker item p-0 rounded-0 border-start-0 border-end-0" data-id="` + item.id + `">
                                        <input class="form-control border-0 itemName">
                                        <button class="input-group-text border-0 bg-dark text-light removeQuantity">-</button>
                                        <input class="form-control border-0 itemCount" value="1" type="text" style="max-width: 55px;">
                                        <button class="input-group-text border-0 bg-dark text-light addQuantity">+</button>
                                        <button class="input-group-text border-0 bg-danger text-light rounded-0 deleteItemBtn"><i class="bi-trash"></i></button>
                                    </li>
                                `
                            let elem = fromHTML(html);
                            elem.querySelector('.itemName').value = item.name;
                            newItemInput.parentElement.parentElement.insertBefore(elem, newItemInput.parentElement);
                            newItemInput.value = "";
                        });
                } else {
                    response.json()
                        .then(response => console.log(response));
                }
            });
    }
}

function deleteItem(itemElem) {
    post('/api/item/delete/' + itemElem.dataset.id)
        .then(function (response) {
            if (response.status === 200) {
                itemElem.remove()
            } else {
                response.json()
                    .then(response => console.log(response));
            }
        });
}

function updateItem(itemElem) {
    let itemNameInput = itemElem.querySelector('.itemName');
    let itemCountInput = itemElem.querySelector('.itemCount');
    if (itemNameInput.value.length > 0) {
        post('/api/item/update/' + itemElem.dataset.id, { name: itemNameInput.value, count: itemCountInput.value })
            .then(function (response) {
                if (response.status === 200) {
                    validate();
                } else {
                    response.json()
                        .then(response => console.log(response));
                }
            });
    }
}

function changeCount(amount, button) {
    let input = button.parentElement.querySelector('.itemCount');
    input.value = parseInt(input.value) + amount;
    clearTimeout(timeout);
    timeout = setTimeout(function() {
        updateItem(button.parentElement);
    }, 100);
}

function updateGold(value) {
    if (value.length > 0) {
        post('/api/gold/update/' + parseInt(value, 10))
            .then(function (response) {
                if (response.status === 200) {
                    validate();
                } else {
                    response.json()
                        .then(response => console.log(response));
                }
            });
    }
}


// −/+ next to a number input (character sheet): change it and let the autosave send it.
document.addEventListener('click', function (e) {
    const button = e.target.closest('button.step[data-step]');
    if (!button) return;
    const input = button.parentElement.querySelector('input');
    input.value = (parseInt(input.value, 10) || 0) + parseInt(button.dataset.step, 10);
    input.dispatchEvent(new Event('input', { bubbles: true }));
});
