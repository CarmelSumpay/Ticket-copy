<?php
session_start();

if (($_SESSION['user']['role'] ?? null) !== 'admin') {
    header('Location: login.php');
    exit;
}

if (!isset($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

require_once __DIR__ . '/../includes/functions.php';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>GAD Participation Report | GATEPASS</title>
    <link rel="stylesheet" href="../assets/style.css">
</head>
<body>
<header>
    <h1>GATEPASS</h1>
    <div class="admin-header-meta">
        <p class="header-counter">Admin: <?= e($_SESSION['user']['name']) ?></p>
        <a class="admin-link" href="../index.php">Ticketing site</a>
    </div>
    <nav class="admin-nav" aria-label="Admin navigation">
        <a class="admin-link" href="events.php">Manage events</a>
        <a class="admin-link is-active" href="index.php" aria-current="page">GAD reports</a>
    </nav>
</header>
<main>
    <section class="box gad-dashboard" aria-labelledby="gad-title">
        <div class="section-head">
            <p class="hero-eyebrow">GAD / EQUITY REPORT</p>
            <h2 class="section-title" id="gad-title">Participation by Gender</h2>
            <p class="section-sub">
                Compare registrations, tickets, and sales across gender groups and events.
                Results are aggregated and contain no attendee names or contact details.
            </p>
        </div>
        <div class="gad-toolbar">
            <p id="gad-status" aria-live="polite">Loading report...</p>
            <button class="gad-refresh" id="gad-refresh" type="button">Refresh report</button>
        </div>
        <div class="gad-summary" id="gad-summary" aria-live="polite"></div>
        <h3>Overall by gender</h3>
        <div class="gad-chart" id="gad-chart" aria-label="Registration volume by gender"></div>
        <h3>Event breakdown</h3>
        <div class="table-wrap">
            <table class="attendee-table gad-table">
                <thead>
                    <tr>
                        <th scope="col">Event</th>
                        <th scope="col">Gender</th>
                        <th scope="col" class="num">Registrations</th>
                        <th scope="col" class="num">Tickets</th>
                        <th scope="col" class="num">Sales</th>
                    </tr>
                </thead>
                <tbody id="gad-event-rows"></tbody>
            </table>
        </div>
        <p class="field-hint">Gender information is voluntarily provided and used only to understand participation and inform equitable planning.</p>
    </section>
    <form method="post" action="logout.php">
        <input type="hidden" name="csrf_token" value="<?= e($_SESSION['csrf_token']) ?>">
        <button type="submit" class="gad-logout">Sign out</button>
    </form>
</main>
<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
<script>
function addCell(row, value, className) {
    const cell = document.createElement('td');
    cell.textContent = value;
    if (className) cell.className = className;
    row.appendChild(cell);
}

function formatPeso(value) {
    return 'PHP ' + Number(value).toLocaleString('en-PH', {
        minimumFractionDigits: 2,
        maximumFractionDigits: 2
    });
}

function renderGadReport(report) {
    const summary = report.summary;
    const cards = [
        ['Registrations', summary.registrations],
        ['Tickets issued', summary.tickets],
        ['Total sales', formatPeso(summary.revenue)]
    ];
    const summaryNode = document.getElementById('gad-summary');
    summaryNode.replaceChildren();

    cards.forEach(function (item) {
        const card = document.createElement('article');
        const value = document.createElement('strong');
        const label = document.createElement('span');
        value.textContent = item[1];
        label.textContent = item[0];
        card.append(value, label);
        summaryNode.appendChild(card);
    });

    const chart = document.getElementById('gad-chart');
    chart.replaceChildren();
    const maximum = Math.max(1, ...report.by_gender.map(function (row) {
        return Number(row.registrations);
    }));

    report.by_gender.forEach(function (row) {
        const item = document.createElement('article');
        item.className = 'gad-bar-row';
        const heading = document.createElement('div');
        const gender = document.createElement('strong');
        const detail = document.createElement('span');
        const track = document.createElement('div');
        const bar = document.createElement('span');
        const count = Number(row.registrations);

        gender.textContent = row.gender;
        detail.textContent = count + ' registration(s), ' + row.tickets + ' ticket(s), ' + formatPeso(row.revenue);
        track.className = 'gad-bar-track';
        bar.className = 'gad-bar';
        bar.style.width = Math.max(2, (count / maximum) * 100) + '%';
        heading.append(gender, detail);
        track.appendChild(bar);
        item.append(heading, track);
        chart.appendChild(item);
    });
    if (report.by_gender.length === 0) {
        const empty = document.createElement('p');
        empty.textContent = 'No registrations have been recorded yet.';
        chart.appendChild(empty);
    }

    const body = document.getElementById('gad-event-rows');
    body.replaceChildren();
    report.by_event.forEach(function (item) {
        const row = document.createElement('tr');
        addCell(row, item.event_name);
        addCell(row, item.gender);
        addCell(row, item.registrations, 'num');
        addCell(row, item.tickets, 'num');
        addCell(row, formatPeso(item.revenue), 'num');
        body.appendChild(row);
    });

    if (report.by_event.length === 0) {
        const row = document.createElement('tr');
        const cell = document.createElement('td');
        cell.colSpan = 5;
        cell.textContent = 'No registrations have been recorded yet.';
        row.appendChild(cell);
        body.appendChild(row);
    }
}

function refreshGadReport() {
    $('#gad-status').text('Updating report...');
    $('#gad-refresh').prop('disabled', true);
    $.ajax({
        url: '../api/gad.php',
        method: 'GET',
        dataType: 'json',
        cache: false
    }).done(function (response) {
        if (!response.ok) {
            $('#gad-status').text(response.error || 'The report could not be loaded.');
            return;
        }
        renderGadReport(response.reports);
        $('#gad-status').text('Report updated ' + new Date().toLocaleTimeString());
    }).fail(function () {
        $('#gad-status').text('Report unavailable. Check your connection and try again.');
    }).always(function () {
        $('#gad-refresh').prop('disabled', false);
    });
}

$('#gad-refresh').on('click', refreshGadReport);
refreshGadReport();
window.setInterval(refreshGadReport, 30000);
</script>
</body>
</html>
