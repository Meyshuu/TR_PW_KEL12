const formatRupiah = (cents) => new Intl.NumberFormat('id-ID', {
    minimumFractionDigits: 2,
    maximumFractionDigits: 2,
}).format(cents / 100);

const updatePreorderCapacity = () => {
    const form = document.querySelector('[data-max-preorder-units]');
    if (!form) {
        return;
    }

    const maxUnits = Number(form.dataset.maxPreorderUnits);
    const totalUnits = [...document.querySelectorAll('[data-unit-card]')].length;
    const countElement = form.querySelector('[data-total-preorder-count]');

    if (countElement) {
        countElement.textContent = String(totalUnits);
    }

    form.querySelectorAll('[data-add-unit]').forEach((button) => {
        button.disabled = totalUnits >= maxUnits;
    });
};

const updateTotals = () => {
    const subtotalElement = document.querySelector('[data-checkout-subtotal]');
    let subtotalCents = Number(subtotalElement?.dataset.baseCents ?? 0);

    document.querySelectorAll('[data-preorder-summary]').forEach((line) => {
        const productId = line.dataset.preorderSummary;
        const group = document.querySelector(`[data-preorder-group][data-product-id="${productId}"]`);
        const count = group?.querySelectorAll('[data-unit-card]').length ?? 1;
        const priceCents = Number(line.dataset.priceCents);
        const lineCents = priceCents * count;

        line.querySelector('[data-summary-quantity]').textContent = String(count);
        line.querySelector('[data-summary-total]').textContent = `Rp ${formatRupiah(lineCents)}`;
        subtotalCents += priceCents * (count - 1);
    });

    document.querySelectorAll('[data-preorder-group]').forEach((group) => {
        const cards = [...group.querySelectorAll('[data-unit-card]')];
        const unitCount = cards.length;
        const headingCount = group.querySelector('[data-unit-count]');
        if (headingCount) {
            headingCount.textContent = String(unitCount);
        }

        cards.forEach((card, index) => {
            const label = card.querySelector('[data-unit-label]');
            if (label) {
                label.textContent = String(index + 1);
            }
        });
    });

    document.querySelectorAll('[data-checkout-subtotal]').forEach((subtotal) => {
        subtotal.textContent = `Rp ${formatRupiah(subtotalCents)}`;
    });

    updatePreorderCapacity();
};

const renumberUnits = (group) => {
    const productId = group.dataset.productId;
    [...group.querySelectorAll('[data-unit-card]')].forEach((card, index) => {
        const unitNumber = index + 1;
        card.dataset.unitNumber = String(unitNumber);
        card.querySelector('[data-unit-label]').textContent = String(unitNumber);

        const photo = card.querySelector('input[type="file"]');
        const photoId = `preorder-${productId}-${unitNumber}-photo`;
        photo.id = photoId;
        photo.name = `preorder_units[${productId}][${unitNumber}][reference_photo]`;
        photo.closest('div').querySelector('label').htmlFor = photoId;

        const description = card.querySelector('textarea');
        const descriptionId = `preorder-${productId}-${unitNumber}-description`;
        description.id = descriptionId;
        description.name = `preorder_units[${productId}][${unitNumber}][description]`;
        description.closest('div').querySelector('label').htmlFor = descriptionId;

        const removeButton = card.querySelector('[data-remove-unit]');
        if (removeButton) {
            removeButton.textContent = `Hapus unit ${unitNumber}`;
        }
    });
};

document.addEventListener('click', (event) => {
    const addButton = event.target.closest('[data-add-unit]');
    if (addButton) {
        if (addButton.disabled) {
            return;
        }

        const group = addButton.closest('[data-preorder-group]');
        const list = group.querySelector('[data-unit-list]');
        const template = group.querySelector('[data-unit-template]');
        const nextUnit = list.querySelectorAll('[data-unit-card]').length + 1;
        const markup = template.innerHTML.replaceAll('__UNIT__', String(nextUnit));
        list.insertAdjacentHTML('beforeend', markup);
        const newCard = list.querySelector(`[data-unit-card][data-unit-number="${nextUnit}"]`);
        newCard.querySelector('input[type="file"]').focus();
        updateTotals();
        return;
    }

    const removeButton = event.target.closest('[data-remove-unit]');
    if (removeButton) {
        const card = removeButton.closest('[data-unit-card]');
        const group = removeButton.closest('[data-preorder-group]');
        if (group.querySelectorAll('[data-unit-card]').length > 1) {
            card.remove();
            renumberUnits(group);
            updateTotals();
        }
    }
});

updateTotals();
