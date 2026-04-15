<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Product Inventory</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-QWTKZyjpPEjISv5WaRU9OFeRpok6YctnYmDr5pNlyT2bRjXh0JMhjY6hW+ALEwIH" crossorigin="anonymous">
    <style>
        body {
            background: #f5f7fb;
        }
        .page-card {
            border-radius: 12px;
            box-shadow: 0 6px 24px rgba(15, 23, 42, 0.08);
        }
        .currency {
            text-align: right;
            white-space: nowrap;
        }
    </style>
</head>
<body>
<div class="container py-5">
    <div class="card page-card">
        <div class="card-body p-4 p-md-5">
            <h1 class="h3 mb-4">Product Inventory Form</h1>

            <div id="alertBox" class="alert d-none" role="alert"></div>

            <form id="productForm" class="row g-3 mb-4">
                <div class="col-md-4">
                    <label for="product_name" class="form-label">Product name</label>
                    <input type="text" id="product_name" name="product_name" class="form-control" required maxlength="255">
                </div>
                <div class="col-md-4">
                    <label for="quantity_in_stock" class="form-label">Quantity in stock</label>
                    <input type="number" id="quantity_in_stock" name="quantity_in_stock" class="form-control" min="0" step="1" required>
                </div>
                <div class="col-md-4">
                    <label for="price_per_item" class="form-label">Price per item</label>
                    <input type="number" id="price_per_item" name="price_per_item" class="form-control" min="0" step="0.01" required>
                </div>
                <div class="col-12 d-flex gap-2">
                    <button type="submit" class="btn btn-primary" id="submitBtn">Add product</button>
                    <button type="button" class="btn btn-secondary d-none" id="cancelEditBtn">Cancel edit</button>
                </div>
            </form>

            <div class="table-responsive">
                <table class="table table-striped align-middle">
                    <thead class="table-dark">
                    <tr>
                        <th>Product name</th>
                        <th>Quantity in stock</th>
                        <th>Price per item</th>
                        <th>Datetime submitted</th>
                        <th class="text-end">Total value number</th>
                        <th>Actions</th>
                    </tr>
                    </thead>
                    <tbody id="recordsTableBody">
                    <tr>
                        <td colspan="6" class="text-center text-muted py-4">No records submitted yet.</td>
                    </tr>
                    </tbody>
                    <tfoot>
                    <tr class="table-light fw-bold">
                        <td colspan="4">Sum total</td>
                        <td id="sumTotalValue" class="text-end currency">0.00</td>
                        <td></td>
                    </tr>
                    </tfoot>
                </table>
            </div>
        </div>
    </div>
</div>

<script>
    const csrfToken = document.querySelector('meta[name="csrf-token"]').getAttribute('content');
    const form = document.getElementById('productForm');
    const tableBody = document.getElementById('recordsTableBody');
    const sumTotalValueElement = document.getElementById('sumTotalValue');
    const submitBtn = document.getElementById('submitBtn');
    const cancelEditBtn = document.getElementById('cancelEditBtn');
    const alertBox = document.getElementById('alertBox');
    const fields = {
        product_name: document.getElementById('product_name'),
        quantity_in_stock: document.getElementById('quantity_in_stock'),
        price_per_item: document.getElementById('price_per_item'),
    };

    let editingId = null;

    function formatCurrency(value) {
        return Number(value).toFixed(2);
    }

    function formatDateTime(isoDate) {
        const date = new Date(isoDate);
        if (Number.isNaN(date.getTime())) {
            return isoDate;
        }
        return date.toLocaleString();
    }

    function showAlert(message, type = 'success') {
        alertBox.classList.remove('d-none', 'alert-success', 'alert-danger');
        alertBox.classList.add(type === 'success' ? 'alert-success' : 'alert-danger');
        alertBox.textContent = message;
    }

    function clearAlert() {
        alertBox.classList.add('d-none');
        alertBox.textContent = '';
    }

    function resetFormState() {
        form.reset();
        editingId = null;
        submitBtn.textContent = 'Add product';
        cancelEditBtn.classList.add('d-none');
    }

    function renderRows(items, sumTotalValue) {
        if (!Array.isArray(items) || items.length === 0) {
            tableBody.innerHTML = '<tr><td colspan="6" class="text-center text-muted py-4">No records submitted yet.</td></tr>';
            sumTotalValueElement.textContent = formatCurrency(0);
            return;
        }

        tableBody.innerHTML = items.map((item) => {
            const quantity = Number(item.quantity_in_stock);
            const price = Number(item.price_per_item);
            const total = quantity * price;

            return `
                <tr>
                    <td>${escapeHtml(item.product_name)}</td>
                    <td>${quantity}</td>
                    <td class="currency">${formatCurrency(price)}</td>
                    <td>${formatDateTime(item.datetime_submitted)}</td>
                    <td class="currency">${formatCurrency(total)}</td>
                    <td>
                        <button
                            type="button"
                            class="btn btn-sm btn-outline-primary edit-btn"
                            data-id="${item.id}"
                            data-name="${escapeHtml(item.product_name)}"
                            data-qty="${quantity}"
                            data-price="${price}"
                        >
                            Edit
                        </button>
                    </td>
                </tr>
            `;
        }).join('');

        sumTotalValueElement.textContent = formatCurrency(sumTotalValue);
    }

    function escapeHtml(value) {
        return String(value)
            .replaceAll('&', '&amp;')
            .replaceAll('<', '&lt;')
            .replaceAll('>', '&gt;')
            .replaceAll('"', '&quot;')
            .replaceAll("'", '&#039;');
    }

    async function loadRows() {
        const response = await fetch('{{ route('products.list') }}');
        const data = await response.json();
        renderRows(data.items ?? [], data.sum_total_value ?? 0);
    }

    async function handleSubmit(event) {
        event.preventDefault();
        clearAlert();

        const payload = {
            product_name: fields.product_name.value.trim(),
            quantity_in_stock: fields.quantity_in_stock.value,
            price_per_item: fields.price_per_item.value,
        };

        const endpoint = editingId ? `/products/${editingId}` : '{{ route('products.store') }}';
        const method = editingId ? 'PUT' : 'POST';

        const response = await fetch(endpoint, {
            method,
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': csrfToken,
                'Accept': 'application/json',
            },
            body: JSON.stringify(payload),
        });

        const data = await response.json();

        if (!response.ok) {
            if (data?.errors) {
                const firstError = Object.values(data.errors)[0]?.[0] ?? 'Validation failed.';
                showAlert(firstError, 'danger');
                return;
            }
            showAlert(data?.message || 'Request failed.', 'danger');
            return;
        }

        renderRows(data.items ?? [], data.sum_total_value ?? 0);
        showAlert(data.message || 'Saved successfully.');
        resetFormState();
    }

    tableBody.addEventListener('click', (event) => {
        const button = event.target.closest('.edit-btn');
        if (!button) {
            return;
        }

        editingId = button.dataset.id;
        fields.product_name.value = button.dataset.name || '';
        fields.quantity_in_stock.value = button.dataset.qty || '';
        fields.price_per_item.value = button.dataset.price || '';

        submitBtn.textContent = 'Update product';
        cancelEditBtn.classList.remove('d-none');
        clearAlert();
        window.scrollTo({top: 0, behavior: 'smooth'});
    });

    cancelEditBtn.addEventListener('click', () => {
        resetFormState();
        clearAlert();
    });

    form.addEventListener('submit', (event) => {
        handleSubmit(event).catch(() => {
            showAlert('Unexpected error occurred.', 'danger');
        });
    });

    loadRows().catch(() => {
        showAlert('Unable to load existing records.', 'danger');
    });
</script>
</body>
</html>
