<?php
$page_title = 'Admin Dashboard';
include __DIR__ . '/includes/header.php';
$s = dashboard_stats();
$recent = fetch_all("SELECT b.*, c.name AS customer_name, v.vehicle_no
  FROM bookings b JOIN customers c ON c.id = b.customer_id
  LEFT JOIN vehicles v ON v.id = b.vehicle_id
  ORDER BY b.id DESC LIMIT 8");
$due = fetch_all("SELECT i.*, c.name AS customer_name FROM invoices i JOIN customers c ON c.id = i.customer_id
  WHERE i.status <> 'Paid' ORDER BY i.due_date ASC LIMIT 6");
?>
<div class="kpis" id="kpiRow">
  <div class="kpi accent">
    <div class="label"><?= t('This month revenue') ?></div>
    <div class="value" id="kpi_revenue"><?= money($s['revenue_month']) ?></div>
    <div class="hint"><?= t('Invoiced totals with GST') ?></div>
  </div>
  <div class="kpi">
    <div class="label"><?= t('Journeys today') ?></div>
    <div class="value" id="kpi_today"><?= (int) $s['bookings_today'] ?></div>
    <div class="hint"><?= (int) $s['bookings_month'] ?> <?= t('this month') ?></div>
  </div>
  <div class="kpi">
    <div class="label"><?= t('In transit') ?></div>
    <div class="value" id="kpi_transit"><?= (int) $s['in_transit'] ?></div>
    <div class="hint"><?= t('Live fleet movement') ?></div>
  </div>
  <div class="kpi">
    <div class="label"><?= t('Outstanding') ?></div>
    <div class="value" id="kpi_unpaid"><?= money($s['unpaid']) ?></div>
    <div class="hint"><?= t('Unpaid + partial invoices') ?></div>
  </div>
</div>
<div class="kpis">
  <div class="kpi"><div class="label"><?= t('Customers') ?></div><div class="value"><?= (int) $s['customers'] ?></div></div>
  <div class="kpi"><div class="label"><?= t('Vehicles') ?></div><div class="value"><?= (int) $s['vehicles'] ?></div></div>
  <div class="kpi"><div class="label"><?= t('Month expenses') ?></div><div class="value"><?= money($s['expenses_month']) ?></div></div>
  <div class="kpi"><div class="label"><?= t('Salary pending') ?></div><div class="value"><?= money($s['salary_pending']) ?></div></div>
</div>
<div class="grid-2">
  <div class="card">
    <h3><?= t('14-day booking & freight trend') ?></h3>
    <canvas id="trendChart" height="120"></canvas>
  </div>
  <div class="card">
    <h3><?= t('Journey status mix') ?></h3>
    <canvas id="statusChart" height="120"></canvas>
  </div>
</div>
<div class="grid-2">
  <div class="card">
    <h3><?= t('Latest journeys') ?></h3>
    <div class="table-wrap">
      <table class="data">
        <thead><tr><th><?= t('No') ?></th><th><?= t('Lane') ?></th><th><?= t('Customer') ?></th><th><?= t('Status') ?></th><th><?= t('Amount') ?></th></tr></thead>
        <tbody>
        <?php foreach ($recent as $r): ?>
          <tr>
            <td><?= h($r['booking_no']) ?></td>
            <td><?= h($r['origin']) ?> → <?= h($r['destination']) ?></td>
            <td><?= h($r['customer_name']) ?></td>
            <td><span class="badge <?= status_class($r['status']) ?>"><?= h(t($r['status'])) ?></span></td>
            <td><?= money((float) $r['total_amount']) ?></td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
  <div class="card">
    <h3><?= t('Collections due') ?></h3>
    <div class="table-wrap">
      <table class="data">
        <thead><tr><th><?= t('Invoice') ?></th><th><?= t('Customer') ?></th><th><?= t('Due') ?></th><th><?= t('Balance') ?></th></tr></thead>
        <tbody>
        <?php foreach ($due as $r): ?>
          <tr>
            <td><a href="invoice-view.php?id=<?= (int) $r['id'] ?>"><?= h($r['invoice_no']) ?></a></td>
            <td><?= h($r['customer_name']) ?></td>
            <td><?= h($r['due_date']) ?></td>
            <td><?= money((float) $r['total'] - (float) $r['paid_amount']) ?></td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>
<script>
let trendChart, statusChart;
function moneyFmt(n){ return '₹' + Number(n).toLocaleString('en-IN', {minimumFractionDigits:2, maximumFractionDigits:2}); }
async function refreshDash(){
  const res = await fetch('api/stats.php');
  const data = await res.json();
  const s = data.stats;
  document.getElementById('kpi_revenue').textContent = moneyFmt(s.revenue_month);
  document.getElementById('kpi_today').textContent = s.bookings_today;
  document.getElementById('kpi_transit').textContent = s.in_transit;
  document.getElementById('kpi_unpaid').textContent = moneyFmt(s.unpaid);
  const labels = data.trend.map(x => x.d);
  const counts = data.trend.map(x => Number(x.c));
  const revenue = data.trend.map(x => Number(x.revenue));
  if (!trendChart) {
    trendChart = new Chart(document.getElementById('trendChart'), {
      type: 'line',
      data: { labels, datasets: [
        { label: '<?= t('Journeys') ?>', data: counts, borderColor: '#c45c26', backgroundColor: 'rgba(196,92,38,.15)', tension: .35, fill: true },
        { label: 'Freight ₹', data: revenue, borderColor: '#1f6f6a', yAxisID: 'y1', tension: .35 }
      ]},
      options: { responsive: true, scales: { y: { beginAtZero: true }, y1: { position: 'right', beginAtZero: true, grid: { drawOnChartArea: false } } } }
    });
  } else {
    trendChart.data.labels = labels;
    trendChart.data.datasets[0].data = counts;
    trendChart.data.datasets[1].data = revenue;
    trendChart.update();
  }
  if (!statusChart) {
    statusChart = new Chart(document.getElementById('statusChart'), {
      type: 'doughnut',
      data: { labels: data.status.map(x => x.status), datasets: [{ data: data.status.map(x => Number(x.c)), backgroundColor: ['#c45c26','#1f6f6a','#d4a017','#2563eb','#6b7280'] }] },
      options: { plugins: { legend: { position: 'bottom' } } }
    });
  } else {
    statusChart.data.labels = data.status.map(x => x.status);
    statusChart.data.datasets[0].data = data.status.map(x => Number(x.c));
    statusChart.update();
  }
}
refreshDash();
setInterval(refreshDash, 8000);
</script>
<?php include __DIR__ . '/includes/footer.php'; ?>
