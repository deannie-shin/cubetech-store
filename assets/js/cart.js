// The cart is kept in LocalStorage, so it survives a page refresh.
// Shape: { "5": { qty: 2, price: 12000 } }   (price is in centavos)
const CART_KEY = 'technest_cart';

function loadCart() {
    try {
        const cart = JSON.parse(localStorage.getItem(CART_KEY)) || {};
        for (const id in cart) {
            if (!Number.isInteger(cart[id]?.qty) || cart[id].qty < 1) delete cart[id];
        }
        return cart;
    } catch (error) {
        return {};
    }
}

function saveCart(cart) {
    localStorage.setItem(CART_KEY, JSON.stringify(cart));
    updateCount();
}

function updateCount() {
    const count = Object.values(loadCart()).reduce((sum, item) => sum + item.qty, 0);
    document.getElementById('cart-count').textContent = count;
}

const money = centavos => 'PHP ' + (centavos / 100).toLocaleString('en-US',
    { minimumFractionDigits: 2, maximumFractionDigits: 2 });

// Creates a page element. textContent keeps text from being treated as HTML.
function el(tag, text, className) {
    const node = document.createElement(tag);
    if (text !== undefined) node.textContent = text;
    if (className) node.className = className;
    return node;
}

// ----- Add to Cart buttons -----
document.querySelectorAll('.add-to-cart').forEach(button => {
    button.addEventListener('click', () => {
        const id = button.dataset.id;
        const stock = Number(button.dataset.stock);
        const price = Number(button.dataset.price);
        const input = button.closest('.details')?.querySelector('#quantity');
        const qty = input ? Number(input.value) : 1;

        if (!Number.isInteger(qty) || qty < 1) {
            alert('Quantity must be a whole number of 1 or more.');
            return;
        }
        const cart = loadCart();
        const inCart = cart[id]?.qty || 0;
        if (inCart + qty > stock) {
            alert(`Only ${stock} in stock. You already have ${inCart} in your cart.`);
            return;
        }
        cart[id] = { qty: inCart + qty, price };   // same product = one line
        saveCart(cart);
        button.textContent = 'Added!';
        setTimeout(() => button.textContent = 'Add to Cart', 1000);
    });
});

// ----- Minus and plus buttons on the product page -----
document.querySelectorAll('.step').forEach(button => {
    button.addEventListener('click', () => {
        const input = document.getElementById('quantity');
        const value = (Number(input.value) || 1) + Number(button.dataset.step);
        input.value = Math.max(1, Math.min(value, Number(input.max)));
    });
});

// ----- Cart and checkout pages -----
const view = document.getElementById('cart-view');
const notices = [];

function render() {
    const onCartPage = view.dataset.page === 'cart';
    const cart = loadCart();
    const ids = Object.keys(cart);
    let total = 0;
    let blocked = false;
    view.replaceChildren();

    // Tell the customer about price changes, then remember the new price.
    ids.forEach(id => {
        const product = CATALOG[id];
        if (product && cart[id].price !== product.price) {
            notices.push(`${product.name}: price changed from ${money(cart[id].price)} to ${money(product.price)}.`);
            cart[id].price = product.price;
            saveCart(cart);
        }
    });
    notices.forEach(text => view.append(el('p', text, 'alert')));

    const form = document.getElementById('checkout-form');
    if (form) form.hidden = ids.length === 0;

    if (ids.length === 0) {
        const empty = el('p', 'Your cart is empty. ', 'empty');
        const link = el('a', 'Continue Shopping', 'button i-bag');
        link.href = 'products.php';
        empty.append(link);
        view.append(empty);
        return;
    }

    const table = el('table');
    const head = table.insertRow();
    ['Product', 'Unit price', 'Qty', 'Line total', ''].forEach(t => head.append(el('th', t)));

    ids.forEach(id => {
        const product = CATALOG[id] || { name: 'Unavailable product', price: cart[id].price, stock: 0 };
        const qty = cart[id].qty;
        const row = table.insertRow();
        const nameCell = row.insertCell();
        nameCell.className = 'item';
        const picture = el('img', undefined, 'thumb');
        picture.src = product.image || 'assets/images/fallback.svg';
        picture.alt = '';
        nameCell.append(picture, el('span', product.name));

        if (qty > product.stock) {
            blocked = true;
            nameCell.append(el('div', product.stock ? `Only ${product.stock} left. Lower the quantity.`
                : 'No longer available. Please remove it.', 'out-stock'));
        }
        row.insertCell().textContent = money(product.price);

        const qtyCell = row.insertCell();
        if (onCartPage) {
            const input = el('input');
            Object.assign(input, { type: 'number', min: 1, max: product.stock, step: 1, value: qty, className: 'qty' });
            input.setAttribute('aria-label', 'Quantity of ' + product.name);
            input.addEventListener('change', () => {
                const value = Number(input.value);
                if (!Number.isInteger(value) || value < 1 || value > product.stock) {
                    alert(`Enter a whole number from 1 to ${product.stock}.`);
                } else {
                    cart[id].qty = value;
                    saveCart(cart);
                }
                render();
            });
            const stepper = el('div', undefined, 'stepper');
            [-1, 1].forEach(step => {
                const button = el('button', step < 0 ? '−' : '+', 'button secondary');
                button.type = 'button';
                button.setAttribute('aria-label', (step < 0 ? 'Decrease ' : 'Increase ') + product.name);
                button.disabled = step < 0 ? qty <= 1 : qty >= product.stock;
                button.addEventListener('click', () => {
                    cart[id].qty = Math.min(qty + step, product.stock);
                    saveCart(cart);
                    render();
                });
                if (step < 0) stepper.append(button, input);
                else stepper.append(button);
            });
            qtyCell.append(stepper);
        } else {
            qtyCell.textContent = qty;
        }

        row.insertCell().textContent = money(product.price * qty);
        total += product.price * qty;

        const remove = el('button', 'Remove', 'button danger i-trash');
        remove.type = 'button';
        remove.addEventListener('click', () => { delete cart[id]; saveCart(cart); render(); });
        row.insertCell().append(remove);
    });

    const wrap = el('div', undefined, 'table-wrap');
    wrap.append(table);
    const summary = el('div', undefined, 'summary');
    summary.append(el('p', 'Subtotal: ' + money(total)), el('p', 'Total: ' + money(total), 'price'));
    view.append(wrap, summary);
    labelTables();

    if (onCartPage) {
        if (blocked) {
            summary.append(el('p', 'Fix the items above before checkout.', 'out-stock'));
        }
        const checkout = el(blocked ? 'button' : 'a', 'Proceed to Checkout', 'button large i-arrow');
        if (blocked) checkout.disabled = true;
        else checkout.href = 'checkout.php';
        const back = el('a', 'Continue Shopping', 'button secondary i-back');
        back.href = 'products.php';
        summary.append(checkout, back);
    } else {
        document.getElementById('cart-field').value = JSON.stringify(
            ids.map(id => ({ id: Number(id), qty: cart[id].qty, price: cart[id].price })));
        document.getElementById('place-order').disabled = blocked;
    }
}

if (view) {
    render();
    document.getElementById('checkout-form')?.addEventListener('submit', () => {
        const button = document.getElementById('place-order');
        button.disabled = true;            // prevents double clicks
        button.textContent = 'Saving...';
    });
}
// Reload if the browser restores an old copy of the page (Back button).
window.addEventListener('pageshow', event => { if (event.persisted) location.reload(); });
updateCount();
