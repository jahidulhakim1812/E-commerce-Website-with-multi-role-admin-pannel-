
<?php
require_once 'includes/core.php';

$o = row(
    'SELECT * FROM orders WHERE order_no=?',
    [$_GET['no'] ?? '']
);

if (!$o || !(is_staff() || (user() && user()['id'] == $o['user_id']))) {
    http_response_code(403);
    die('Not allowed');
}

$its = rows(
    'SELECT * FROM order_items WHERE order_id=?',
    [$o['id']]
);

$logo = has_img(S('logo'))
    ? img(S('logo'))
    : asset('img/logo-mark.png');

$deliveryZone = '';

if (!empty($o['delivery_zone'])) {
    $deliveryZone = $o['delivery_zone'] === 'inside'
        ? 'Inside Dhaka'
        : 'Outside Dhaka';
}

$paymentMethod = strtoupper($o['payment_method'] ?? 'N/A');
$paymentStatus = ucfirst(str_replace('_', ' ', $o['payment_status'] ?? 'Pending'));
?>

<!DOCTYPE html>
<html lang="en">

<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">

<title>Invoice <?= e($o['order_no']) ?> | DryNutri</title>

<style>
:root {
    --green: #285B35;
    --dark: #174426;
    --lime: #82C822;
    --pale: #F1F7ED;
    --light: #F8FAF7;
    --border: #E1E9DF;
    --text: #26332A;
    --muted: #778178;
}

* {
    box-sizing: border-box;
}

body {
    margin: 0;
    padding: 30px 15px;
    background: #F0F2EF;
    color: var(--text);
    font-family: Arial, Helvetica, sans-serif;
    font-size: 13px;
    line-height: 1.55;
}

.invoice-wrap {
    max-width: 850px;
    margin: auto;
}

.toolbar {
    display: flex;
    justify-content: flex-end;
    margin-bottom: 14px;
}

.toolbar button {
    border: none;
    border-radius: 5px;
    padding: 11px 20px;
    background: var(--green);
    color: #fff;
    font-weight: bold;
    cursor: pointer;
}

.toolbar button:hover {
    background: var(--dark);
}

.invoice {
    background: #fff;
    overflow: hidden;
    box-shadow: 0 4px 25px rgba(20,60,35,.07);
}

/* HEADER */

.header {
    display: grid;
    grid-template-columns: 1fr 1fr;
    align-items: center;
    gap: 25px;
    padding: 30px 38px 23px;
    border-bottom: 1px solid var(--green);
}

.brand-logo img {
    display: block;
    max-width: 190px;
    max-height: 68px;
    object-fit: contain;
    object-position: left center;
}

.brand-tagline {
    margin-top: 5px;
    color: var(--green);
    font-size: 12px;
    font-style: italic;
}

.business-contact {
    margin-top: 13px;
    color: #505C52;
    font-size: 11px;
    line-height: 1.85;
}

.invoice-heading {
    text-align: right;
}

.invoice-heading h1 {
    margin: 0 0 13px;
    color: var(--dark);
    font-size: 35px;
    letter-spacing: 4px;
    font-weight: 800;
}

.invoice-number {
    display: inline-block;
    padding: 8px 13px;
    background: var(--pale);
    border-radius: 5px;
    color: var(--green);
    font-size: 12px;
    font-weight: bold;
}

.invoice-date {
    margin-top: 11px;
    color: #515C53;
    font-size: 12px;
}

/* MAIN BODY */

.invoice-body {
    padding: 27px 38px 28px;
}

/* CUSTOMER AND ORDER CARDS */

.info-grid {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 20px;
    margin-bottom: 30px;
}

.info-card {
    min-width: 0;
    padding: 18px;
    background: var(--light);
    border: 1px solid var(--border);
    border-radius: 9px;
}

.card-heading {
    margin: -18px -18px 14px;
    padding: 12px 18px;
    background: var(--pale);
    border-radius: 9px 9px 0 0;
    color: var(--green);
    font-size: 15px;
    font-weight: 800;
    text-transform: uppercase;
}

.customer-name {
    margin: 0 0 8px;
    color: var(--dark);
    font-size: 15px;
    font-weight: bold;
    overflow-wrap: anywhere;
}

.info-line {
    margin-top: 7px;
    font-size: 12px;
    line-height: 1.65;
    overflow-wrap: anywhere;
}

.info-line strong {
    display: inline-block;
    min-width: 105px;
    color: #354338;
}

.status {
    display: inline-block;
    padding: 4px 11px;
    background: #E5F1D9;
    color: var(--green);
    border-radius: 20px;
    font-size: 10px;
    font-weight: bold;
    text-transform: uppercase;
}

/* PRODUCT TABLE */

.table-title {
    margin: 0 0 12px;
    color: var(--dark);
    font-size: 16px;
    font-weight: 800;
}

.product-table {
    width: 100%;
    border-collapse: collapse;
}

.product-table thead th {
    padding: 13px 10px;
    background: var(--green);
    color: #fff;
    text-align: left;
    font-size: 11px;
    font-weight: bold;
}

.product-table thead th:first-child {
    border-radius: 7px 0 0 0;
}

.product-table thead th:last-child {
    border-radius: 0 7px 0 0;
}

.product-table tbody tr:nth-child(even) {
    background: var(--pale);
}

.product-table td {
    padding: 13px 10px;
    border-bottom: 1px solid var(--border);
    font-size: 12px;
    vertical-align: middle;
}

.product-name {
    color: #26332A;
    font-weight: bold;
}

.product-variant {
    color: var(--muted);
    font-weight: normal;
}

.right {
    text-align: right !important;
}

.center {
    text-align: center !important;
}

.nowrap {
    white-space: nowrap;
}

/* TOTAL SECTION */

.total-area {
    display: flex;
    justify-content: flex-end;
    margin-top: 25px;
}

.summary-table {
    width: 58%;
    border-collapse: collapse;
}

.summary-table td {
    padding: 10px 12px;
    border-bottom: 1px solid var(--border);
    font-size: 12px;
}

.summary-table td:last-child {
    text-align: right;
    font-weight: bold;
    white-space: nowrap;
}

.discount {
    color: #B44336;
}

.grand-total td {
    padding: 15px 13px;
    background: var(--green);
    color: #fff;
    border: none;
    font-size: 17px;
    font-weight: bold;
}

.grand-total td:first-child {
    border-radius: 7px 0 0 7px;
}

.grand-total td:last-child {
    border-radius: 0 7px 7px 0;
    font-size: 22px;
}

/* DELIVERY AND SUPPORT */

.service-panel {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 15px;
    margin-top: 30px;
    padding: 17px 20px;
    background: var(--light);
    border: 1px solid var(--border);
    border-radius: 8px;
}

.service-item {
    min-width: 0;
}

.service-item + .service-item {
    border-left: 1px solid var(--green);
    padding-left: 20px;
}

.service-heading {
    display: block;
    color: var(--green);
    font-size: 12px;
    font-weight: bold;
    margin-bottom: 4px;
}

.service-value {
    font-size: 12px;
    overflow-wrap: anywhere;
}

/* FOOTER */

.footer {
    padding: 27px 20px;
    background: var(--dark);
    border-top: 5px solid var(--lime);
    color: #fff;
    text-align: center;
}

.footer-thanks {
    font-size: 20px;
    font-weight: bold;
    font-style: italic;
    letter-spacing: .2px;
}

/* MOBILE */

@media(max-width: 600px) {
    body {
        padding: 8px;
    }

    .header {
        padding: 20px 15px;
        gap: 12px;
    }

    .brand-logo img {
        max-width: 125px;
    }

    .brand-tagline {
        font-size: 10px;
    }

    .business-contact {
        font-size: 9px;
    }

    .invoice-heading h1 {
        font-size: 23px;
        letter-spacing: 2px;
    }

    .invoice-number {
        font-size: 9px;
        padding: 5px;
    }

    .invoice-body {
        padding: 20px 13px;
    }

    .info-grid {
        grid-template-columns: 1fr;
        gap: 12px;
    }

    .product-table th,
    .product-table td {
        padding: 9px 5px;
        font-size: 10px;
    }

    .summary-table {
        width: 100%;
    }

    .service-panel {
        grid-template-columns: 1fr;
    }

    .service-item + .service-item {
        border-left: 0;
        border-top: 1px solid var(--border);
        padding: 12px 0 0;
    }

    .footer-thanks {
        font-size: 16px;
    }
}

/* PRINT */

@media print {
    @page {
        size: A4;
        margin: 10mm;
    }

    body {
        padding: 0;
        background: #fff;
        -webkit-print-color-adjust: exact;
        print-color-adjust: exact;
    }

    .toolbar {
        display: none !important;
    }

    .invoice-wrap {
        max-width: none;
    }

    .invoice {
        box-shadow: none;
        overflow: visible;
    }

    .header {
        padding: 20px 25px;
    }

    .invoice-body {
        padding: 20px 25px;
    }

    .info-card,
    .product-table tr,
    .summary-table tr,
    .service-panel {
        break-inside: avoid;
    }

    .product-table thead {
        display: table-header-group;
    }
}
</style>
</head>

<body>

<div class="invoice-wrap">

    <div class="toolbar np">
        <button onclick="window.print()">
            Print / Save as PDF
        </button>
    </div>

    <main class="invoice">

        <!-- HEADER -->
        <header class="header">

            <div class="brand">

                <div class="brand-logo">
                    <img src="<?= e($logo) ?>" alt="DryNutri Logo">
                </div>

                <div class="brand-tagline">
                    Pure Nutrition in Every Bite
                </div>

                <div class="business-contact">
                    <?= e(S('address_en')) ?><br>
                    <?= e(S('phone')) ?><br>
                    <?= e(S('email')) ?><br>
                    www.drynutri.com
                </div>

            </div>

            <div class="invoice-heading">

                <h1>INVOICE</h1>

                <div class="invoice-number">
                    Invoice No: <?= e($o['order_no']) ?>
                </div>

                <div class="invoice-date">
                    <?= date('d M Y, h:i A', strtotime($o['created_at'])) ?>
                </div>

            </div>

        </header>

        <div class="invoice-body">

            <!-- BILL TO AND ORDER DETAILS -->
            <div class="info-grid">

                <section class="info-card">

                    <h3 class="card-heading">Bill To</h3>

                    <div class="customer-name">
                        <?= e($o['name']) ?>
                    </div>

                    <div class="info-line">
                        <?= e($o['phone']) ?>
                    </div>

                    <div class="info-line">
                        <?= e($o['address']) ?>,
                        <?= e($o['city']) ?>
                    </div>

                </section>

                <section class="info-card">

                    <h3 class="card-heading">Order Details</h3>

                    <div class="info-line">
                        <strong>Order ID</strong>:
                        <?= e($o['order_no']) ?>
                    </div>

                    <div class="info-line">
                        <strong>Payment Method</strong>:
                        <?= e($paymentMethod) ?>
                    </div>

                    <div class="info-line">
                        <strong>Delivery Area</strong>:
                        <?= e($deliveryZone ?: 'N/A') ?>
                    </div>

                    <div class="info-line">
                        <strong>Payment Status</strong>:
                        <span class="status">
                            <?= e($paymentStatus) ?>
                        </span>
                    </div>

                </section>

            </div>

            <!-- PRODUCTS -->
            <h3 class="table-title">Order Summary</h3>

            <table class="product-table">

                <thead>
                    <tr>
                        <th style="width:7%">#</th>
                        <th style="width:43%">Product</th>
                        <th class="right">Unit Price</th>
                        <th class="center">Qty</th>
                        <th class="right">Total</th>
                    </tr>
                </thead>

                <tbody>

                <?php foreach ($its as $index => $i): ?>

                    <tr>

                        <td><?= $index + 1 ?></td>

                        <td>
                            <span class="product-name">
                                <?= e($i['name']) ?>
                            </span>

                            <?php if (!empty($i['variant'])): ?>
                                <span class="product-variant">
                                    (<?= e($i['variant']) ?>)
                                </span>
                            <?php endif; ?>
                        </td>

                        <td class="right nowrap">
                            <?= money($i['price']) ?>
                        </td>

                        <td class="center">
                            <?= e($i['qty']) ?>
                        </td>

                        <td class="right nowrap">
                            <strong>
                                <?= money($i['price'] * $i['qty']) ?>
                            </strong>
                        </td>

                    </tr>

                <?php endforeach; ?>

                </tbody>

            </table>

            <!-- TOTALS -->
            <div class="total-area">

                <table class="summary-table">

                    <tr>
                        <td>Subtotal</td>
                        <td><?= money($o['subtotal']) ?></td>
                    </tr>

                    <tr>
                        <td>Delivery Charge</td>
                        <td><?= money($o['shipping']) ?></td>
                    </tr>

                    <tr>
                        <td>Discount</td>
                        <td class="discount">
                            -<?= money($o['discount']) ?>
                        </td>
                    </tr>

                    <tr class="grand-total">
                        <td>Grand Total</td>
                        <td><?= money($o['total']) ?></td>
                    </tr>

                </table>

            </div>

            <!-- DELIVERY AND SUPPORT -->
            <div class="service-panel">

                <div class="service-item">

                    <span class="service-heading">
                        Delivery Partner
                    </span>

                    <span class="service-value">
                        <strong>Pathao Courier</strong>
                    </span>

                </div>

                <div class="service-item">

                    <span class="service-heading">
                        Need Help?
                    </span>

                    <span class="service-value">
                        <?= e(S('phone')) ?>

                        <?php if (S('email')): ?>
                            &nbsp; | &nbsp; <?= e(S('email')) ?>
                        <?php endif; ?>
                    </span>

                </div>

            </div>

        </div>

        <!-- FOOTER -->
        <footer class="footer">

            <div class="footer-thanks">
                Thank You for Choosing DryNutri!
            </div>

        </footer>

    </main>

</div>

</body>
</html>
