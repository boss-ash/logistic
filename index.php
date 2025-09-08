<?php
require __DIR__ . '/db.php';

function fetchAll($mysqli, $sql) {
  $res = $mysqli->query($sql);
  if (!$res) { return []; }
  return $res->fetch_all(MYSQLI_ASSOC);
}
function fetchOne($mysqli, $sql) {
  $res = $mysqli->query($sql);
  if (!$res) { return null; }
  return $res->fetch_assoc();
}

// --- Pull data from DB ---
$orders        = fetchAll($mysqli, "SELECT day_of_week, day_label, order_count FROM orders_weekly ORDER BY day_of_week");
$warehouses    = fetchAll($mysqli, "SELECT name, capacity_used_percent FROM warehouses ORDER BY id");
$packages      = fetchAll($mysqli, "SELECT status, count FROM packages ORDER BY id");
$shipments     = fetchAll($mysqli, "SELECT code, route_from, route_to, status, eta_text FROM shipments WHERE active=1 ORDER BY id");
$wh_stats      = fetchOne($mysqli, "SELECT capacity_used_overall, items_in_stock, order_accuracy FROM warehouse_stats LIMIT 1");
$proc_activity = fetchAll($mysqli, "SELECT icon, title, subtitle, time_ago FROM procurement_activities ORDER BY id DESC LIMIT 3");
$assets        = fetchAll($mysqli, "SELECT name, count, value_text FROM asset_categories ORDER BY id");
$doc_stats     = fetchOne($mysqli, "SELECT total_docs, added_this_month, storage_used_text FROM document_stats LIMIT 1");
$docs_recent   = fetchAll($mysqli, "SELECT icon, name, modified_text, size_text FROM documents_recent ORDER BY id DESC LIMIT 3");

// --- Transform for charts ---
$ordersLabels     = array_map(fn($r) => $r['day_label'], $orders);
$ordersCounts     = array_map(fn($r) => (int)$r['order_count'], $orders);
$warehouseLabels  = array_map(fn($r) => $r['name'], $warehouses);
$warehouseUsage   = array_map(fn($r) => (int)$r['capacity_used_percent'], $warehouses);
$packageLabels    = array_map(fn($r) => $r['status'], $packages);
$packageCounts    = array_map(fn($r) => (int)$r['count'], $packages);

// --- Simple calcs ---
$totalPackages = array_sum($packageCounts);
$deliveredIdx  = array_search('Delivered', $packageLabels);
$deliveredCnt  = $deliveredIdx !== false ? $packageCounts[$deliveredIdx] : 0;
$shipmentSuccessPct = $totalPackages > 0 ? round(($deliveredCnt / $totalPackages) * 100) : 0;

// Fallbacks for header stats
$capUsed = $wh_stats ? (int)$wh_stats['capacity_used_overall'] : 85;
$itemsInStock = $wh_stats ? (int)$wh_stats['items_in_stock'] : 1247;
$orderAccuracy = $wh_stats ? (float)$wh_stats['order_accuracy'] : 98.5;
$totalDocs = $doc_stats ? (int)$doc_stats['total_docs'] : 3456;
$docsAdded = $doc_stats ? (int)$doc_stats['added_this_month'] : 145;
$storageUsed = $doc_stats ? $doc_stats['storage_used_text'] : '2.3GB';
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Logistics Dashboard (PHP)</title>
  <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
  <style>
    * { margin:0; padding:0; box-sizing:border-box; font-family:'Segoe UI', Tahoma, sans-serif; }
    body { background:#f5f6fa; display:flex; min-height:100vh; color:#333; }
    .sidebar { width:260px; background:#fff; padding:20px; box-shadow:2px 0 8px rgba(0,0,0,0.05); display:flex; flex-direction:column; }
    .sidebar h2 { margin-bottom:30px; font-size:20px; color:#2563eb; text-align:center; }
    .sidebar a { text-decoration:none; color:#333; padding:12px 15px; border-radius:8px; margin:6px 0; display:block; transition:0.3s; cursor:pointer; }
    .sidebar a:hover { background:#2563eb; color:#fff; }
    .sidebar a.active { background:linear-gradient(135deg, #4f46e5 0%, #7c3aed 100%); color:#fff; }
    .main { flex:1; padding:20px; display:flex; flex-direction:column; }
    .topbar { background:#fff; padding:15px 20px; border-radius:12px; margin-bottom:20px; display:flex; justify-content:space-between; align-items:center; box-shadow:0 2px 8px rgba(0,0,0,0.05); }
    .topbar h1 { font-size:20px; font-weight:bold; color:#333; }
    .user { display:flex; align-items:center; gap:10px; }
    .user img { width:35px; height:35px; border-radius:50%; }
    .content-section { display:none; animation:fadeIn 0.3s ease; }
    .content-section.active { display:block; }
    @keyframes fadeIn { from { opacity:0; transform:translateY(10px);} to{ opacity:1; transform:translateY(0);} }
    .section-header { background:#fff; padding:30px; border-radius:14px; margin-bottom:20px; box-shadow:0 2px 8px rgba(0,0,0,0.08); }
    .section-title { font-size:28px; font-weight:700; color:#111827; margin-bottom:16px; }
    .section-description { color:#6b7280; line-height:1.6; font-size:16px; }
    .feature-grid { display:grid; grid-template-columns:repeat(auto-fit, minmax(280px,1fr)); gap:20px; margin-bottom:30px; }
    .feature-card { background:#fff; border:1px solid #e2e8f0; border-radius:14px; padding:24px; transition:all 0.3s ease; box-shadow:0 2px 8px rgba(0,0,0,0.08); }
    .feature-card:hover { transform:translateY(-4px); box-shadow:0 8px 25px rgba(0,0,0,0.15); border-color:#cbd5e1; }
    .feature-icon { font-size:32px; margin-bottom:16px; display:block; }
    .feature-card h3 { font-size:18px; font-weight:600; color:#1e293b; margin-bottom:12px; }
    .feature-card p { color:#64748b; font-size:14px; line-height:1.5; }
    .stats-section, .activity-section, .shipment-section, .asset-section, .document-section { background:#fff; padding:30px; border-radius:14px; margin-bottom:30px; box-shadow:0 2px 8px rgba(0,0,0,0.08); }
    .stats-title { font-size:20px; font-weight:600; color:#1e293b; margin-bottom:24px; }
    .stats-grid { display:grid; grid-template-columns:repeat(auto-fit, minmax(200px,1fr)); gap:20px; }
    .stat-item { text-align:center; padding:24px; background:linear-gradient(135deg,#667eea 0%, #764ba2 100%); border-radius:12px; color:white; }
    .stat-number { font-size:36px; font-weight:700; margin-bottom:8px; }
    .stat-label { font-size:14px; opacity:0.9; }
    .activity-list { margin-top:20px; }
    .activity-item { display:flex; align-items:center; padding:16px; background:#f8fafc; border-radius:8px; margin-bottom:12px; transition:background 0.2s ease; }
    .activity-item:hover { background:#f1f5f9; }
    .activity-icon { width:40px; height:40px; display:flex; align-items:center; justify-content:center; background:white; border-radius:8px; margin-right:16px; font-size:18px; }
    .activity-content { flex:1; }
    .activity-title { font-weight:600; color:#1e293b; font-size:14px; }
    .activity-subtitle { color:#64748b; font-size:13px; margin-top:4px; }
    .activity-time { color:#94a3b8; font-size:12px; }
    .shipment-list { background:#f8fafc; border-radius:12px; overflow:hidden; margin-top:20px; }
    .shipment-item { display:grid; grid-template-columns: 1fr 1fr auto auto; gap:16px; align-items:center; padding:16px 20px; border-bottom:1px solid #e2e8f0; }
    .shipment-item:last-child { border-bottom:none; }
    .shipment-id { font-weight:600; color:#1e293b; }
    .shipment-route { color:#64748b; }
    .shipment-status { padding:4px 12px; border-radius:20px; font-size:12px; font-weight:500; }
    .shipment-status.in-transit { background:#fef3c7; color:#d97706; }
    .shipment-status.delivered { background:#d1fae5; color:#059669; }
    .shipment-status.pending { background:#e0e7ff; color:#4f46e5; }
    .shipment-eta { color:#64748b; font-size:14px; }
    .asset-categories { display:grid; grid-template-columns:repeat(auto-fit, minmax(250px,1fr)); gap:20px; margin-top:20px; }
    .category-item { background:#f8fafc; border:1px solid #e2e8f0; border-radius:8px; padding:20px; text-align:center; }
    .category-name { font-weight:600; color:#1e293b; margin-bottom:8px; }
    .category-count { color:#64748b; font-size:14px; margin-bottom:12px; }
    .category-value { font-size:20px; font-weight:700; color:#4f46e5; }
    .doc-stats-grid { display:grid; grid-template-columns:repeat(auto-fit, minmax(180px,1fr)); gap:20px; margin-top:20px; }
    .doc-stat { background:#f8fafc; border:1px solid #e2e8f0; border-radius:8px; padding:20px; text-align:center; }
    .doc-stat-number { font-size:28px; font-weight:700; color:#1e293b; margin-bottom:8px; }
    .doc-stat-label { color:#64748b; font-size:14px; }
    .document-list { margin-top:20px; }
    .document-item { display:flex; align-items:center; padding:16px; background:#f8fafc; border-radius:8px; margin-bottom:12px; transition:background 0.2s ease; }
    .document-item:hover { background:#f1f5f9; }
    .doc-icon { width:40px; height:40px; display:flex; align-items:center; justify-content:center; background:white; border-radius:8px; margin-right:16px; font-size:18px; }
    .doc-info { flex:1; }
    .doc-name { font-weight:600; color:#1e293b; font-size:14px; }
    .doc-details { color:#64748b; font-size:13px; margin-top:4px; }
    .dashboard-grid { display:grid; grid-template-columns:repeat(auto-fit, minmax(280px,1fr)); gap:20px; }
    .card { background:#fff; padding:20px; border-radius:14px; box-shadow:0 2px 8px rgba(0,0,0,0.08); }
    .card h3 { font-size:16px; margin-bottom:10px; color:#2563eb; }
    .progress { background:#e5e7eb; height:10px; border-radius:8px; overflow:hidden; margin-top:8px; }
    .progress span { display:block; height:100%; background:#2563eb; width: <?php echo max(0, min(100, (int)$shipmentSuccessPct)); ?>%; }
    .map { height:200px; background:#eef2ff; border-radius:12px; display:flex; align-items:center; justify-content:center; color:#555; font-size:14px; }
    @media (max-width:1024px) {
      body { flex-direction:column; }
      .sidebar { width:100%; flex-direction:row; overflow-x:auto; }
      .feature-grid { grid-template-columns:1fr; }
      .shipment-item { grid-template-columns:1fr; gap:8px; }
    }
  </style>
</head>
<body>

  <div class="sidebar">
    <h2>📦 Logistics Hub</h2>
    <a href="#" class="nav-item" data-section="warehousing">🏭 Warehousing</a>
    <a href="#" class="nav-item" data-section="procurement">📑 Procurement</a>
    <a href="#" class="nav-item active" data-section="logistics">🚚 Logistics Tracker</a>
    <a href="#" class="nav-item" data-section="assets">⚙️ Assets</a>
    <a href="#" class="nav-item" data-section="documents">🗂️ Documents</a>
  </div>

  <div class="main">
    <div class="topbar">
      <h1 id="page-title">Logistics Tracker</h1>
      <div class="user">
        <span>Michael</span>
        <img src="https://i.pravatar.cc/100" alt="user">
      </div>
    </div>

    <!-- Warehousing -->
    <div class="content-section" id="warehousing">
      <div class="section-header">
        <h2 class="section-title">Warehousing Management</h2>
        <p class="section-description">Comprehensive warehouse operations management system designed to optimize your storage and inventory processes.</p>
      </div>

      <div class="feature-grid">
        <div class="feature-card" id="inventory-control-card" style="cursor: pointer;">
          <div class="feature-icon">📦</div>
          <h3>Inventory Control</h3>
          <p>Real-time stock level monitoring, automated reorder points, and cycle counting management.</p>
        </div>
        <div class="feature-card"><div class="feature-icon">🏢</div><h3>Space Optimization</h3><p>Warehouse layout planning, storage zone allocation, and capacity utilization analytics.</p></div>
        <div class="feature-card"><div class="feature-icon">📊</div><h3>Performance Analytics</h3><p>Key performance indicators, productivity metrics, and operational efficiency reports.</p></div>
        <div class="feature-card"><div class="feature-icon">🔄</div><h3>Process Automation</h3><p>Automated picking routes, barcode scanning integration, and workflow optimization.</p></div>
      </div>

      <div class="stats-section">
        <h3 class="stats-title">Current Warehouse Status</h3>
        <div class="stats-grid">
          <div class="stat-item">
            <div class="stat-number"><?php echo (int)$capUsed; ?>%</div>
            <div class="stat-label">Capacity Used</div>
          </div>
          <div class="stat-item">
            <div class="stat-number"><?php echo number_format($itemsInStock); ?></div>
            <div class="stat-label">Items in Stock</div>
          </div>
          <div class="stat-item">
            <div class="stat-number"><?php echo number_format($orderAccuracy, 1); ?>%</div>
            <div class="stat-label">Order Accuracy</div>
          </div>
        </div>
      </div>
    </div>

    <!-- Procurement -->
    <div class="content-section" id="procurement">
      <div class="section-header">
        <h2 class="section-title">Procurement Management</h2>
        <p class="section-description">Streamline your procurement process from supplier selection to contract management and purchase order fulfillment.</p>
      </div>

      <div class="feature-grid">
        <div class="feature-card"><div class="feature-icon">🤝</div><h3>Supplier Management</h3><p>Vendor database, performance tracking, and relationship management tools.</p></div>
        <div class="feature-card"><div class="feature-icon">📝</div><h3>Purchase Orders</h3><p>Automated PO generation, approval workflows, and order tracking systems.</p></div>
        <div class="feature-card"><div class="feature-icon">💰</div><h3>Cost Management</h3><p>Budget tracking, cost analysis, and spend optimization recommendations.</p></div>
        <div class="feature-card"><div class="feature-icon">📋</div><h3>Contract Management</h3><p>Contract lifecycle management, renewal alerts, and compliance monitoring.</p></div>
      </div>

      <div class="activity-section">
        <h3 class="stats-title">Recent Procurement Activity</h3>
        <div class="activity-list">
          <?php foreach ($proc_activity as $act): ?>
          <div class="activity-item">
            <div class="activity-icon"><?php echo htmlspecialchars($act['icon']); ?></div>
            <div class="activity-content">
              <div class="activity-title"><?php echo htmlspecialchars($act['title']); ?></div>
              <div class="activity-subtitle"><?php echo htmlspecialchars($act['subtitle']); ?></div>
            </div>
            <div class="activity-time"><?php echo htmlspecialchars($act['time_ago']); ?></div>
          </div>
          <?php endforeach; ?>
        </div>
      </div>
    </div>

    <!-- Logistics -->
    <div class="content-section active" id="logistics">
      <div class="section-header">
        <h2 class="section-title">Logistics Tracker</h2>
        <p class="section-description">Real-time shipment tracking and transportation management for efficient supply chain operations.</p>
      </div>

      <div class="dashboard-grid">
        <div class="card">
          <h3>This Month Order</h3>
          <canvas id="orderChart"></canvas>
        </div>

        <div class="card">
          <h3>Shipment Success</h3>
          <p><?php echo (int)$shipmentSuccessPct; ?>% Completed</p>
          <div class="progress"><span></span></div>
        </div>

        <div class="card">
          <h3>Capacity</h3>
          <canvas id="capacityChart"></canvas>
        </div>

        <div class="card">
          <h3>Tracking History</h3>
          <p><strong>ID#2039</strong> – Gateway Logistics</p>
          <p>Status: <span style="color:green;">In Transit</span></p>
        </div>

        <div class="card">
          <h3>Vehicle</h3>
          <img src="https://img.icons8.com/fluency/96/delivery--v2.png" alt="truck">
        </div>

        <div class="card map">
          Live Map Tracking (Embed Map API here)
        </div>

        <div class="card">
          <h3>Package Details</h3>
          <p>Total Packages: <?php echo number_format($totalPackages); ?></p>
          <canvas id="packageChart"></canvas>
        </div>
      </div>

      <div class="shipment-section">
        <h3 class="stats-title">Active Shipments</h3>
        <div class="shipment-list">
          <?php foreach ($shipments as $s): 
            $statusClass = strtolower(str_replace(' ', '-', $s['status']));
          ?>
          <div class="shipment-item">
            <div class="shipment-id"><?php echo htmlspecialchars($s['code']); ?></div>
            <div class="shipment-route"><?php echo htmlspecialchars($s['route_from'] . ' → ' . $s['route_to']); ?></div>
            <div class="shipment-status <?php echo $statusClass; ?>"><?php echo htmlspecialchars($s['status']); ?></div>
            <div class="shipment-eta"><?php echo htmlspecialchars($s['eta_text']); ?></div>
          </div>
          <?php endforeach; ?>
        </div>
      </div>
    </div>

    <!-- Assets -->
    <div class="content-section" id="assets">
      <div class="section-header">
        <h2 class="section-title">Assets Management</h2>
        <p class="section-description">Comprehensive asset lifecycle management system for tracking, maintaining, and optimizing your company resources.</p>
      </div>

      <div class="feature-grid">
        <div class="feature-card"><div class="feature-icon">🏭</div><h3>Equipment Tracking</h3><p>Complete asset registry, location tracking, and utilization monitoring.</p></div>
        <div class="feature-card"><div class="feature-icon">🔧</div><h3>Maintenance Scheduling</h3><p>Preventive maintenance planning, work order management, and service history.</p></div>
        <div class="feature-card"><div class="feature-icon">📊</div><h3>Asset Performance</h3><p>Performance analytics, depreciation tracking, and ROI calculations.</p></div>
        <div class="feature-card"><div class="feature-icon">🔔</div><h3>Alerts & Notifications</h3><p>Maintenance reminders, warranty expiration alerts, and compliance notifications.</p></div>
      </div>

      <div class="asset-section">
        <h3 class="stats-title">Asset Portfolio Overview</h3>
        <div class="asset-categories">
          <?php foreach ($assets as $a): ?>
          <div class="category-item">
            <div class="category-name"><?php echo htmlspecialchars($a['name']); ?></div>
            <div class="category-count"><?php echo number_format($a['count']); ?> items</div>
            <div class="category-value"><?php echo htmlspecialchars($a['value_text']); ?></div>
          </div>
          <?php endforeach; ?>
        </div>
      </div>
    </div>

    <!-- Documents -->
    <div class="content-section" id="documents">
      <div class="section-header">
        <h2 class="section-title">Document Management</h2>
        <p class="section-description">Centralized document management system with advanced search, version control, and collaboration features.</p>
      </div>

      <div class="feature-grid">
        <div class="feature-card"><div class="feature-icon">🗂️</div><h3>Document Organization</h3><p>Hierarchical folder structure, tagging system, and metadata management.</p></div>
        <div class="feature-card"><div class="feature-icon">🔒</div><h3>Security & Access</h3><p>Role-based permissions, encryption, and audit trail for document access.</p></div>
        <div class="feature-card"><div class="feature-icon">🔍</div><h3>Advanced Search</h3><p>Full-text search, filter options, and AI-powered content discovery.</p></div>
        <div class="feature-card"><div class="feature-icon">📝</div><h3>Collaboration Tools</h3><p>Document sharing, real-time editing, and approval workflows.</p></div>
      </div>

      <div class="document-section">
        <h3 class="stats-title">Document Library Statistics</h3>
        <div class="doc-stats-grid">
          <div class="doc-stat"><div class="doc-stat-number"><?php echo number_format($totalDocs); ?></div><div class="doc-stat-label">Total Documents</div></div>
          <div class="doc-stat"><div class="doc-stat-number"><?php echo number_format($docsAdded); ?></div><div class="doc-stat-label">Added This Month</div></div>
          <div class="doc-stat"><div class="doc-stat-number"><?php echo htmlspecialchars($storageUsed); ?></div><div class="doc-stat-label">Storage Used</div></div>
        </div>
      </div>

      <div class="activity-section">
        <h3 class="stats-title">Recently Accessed Documents</h3>
        <div class="document-list">
          <?php foreach ($docs_recent as $d): ?>
          <div class="document-item">
            <div class="doc-icon"><?php echo htmlspecialchars($d['icon']); ?></div>
            <div class="doc-info">
              <div class="doc-name"><?php echo htmlspecialchars($d['name']); ?></div>
              <div class="doc-details">Modified <?php echo htmlspecialchars($d['modified_text']); ?> • <?php echo htmlspecialchars($d['size_text']); ?></div>
            </div>
          </div>
          <?php endforeach; ?>
        </div>
      </div>
    </div>

  </div>

  <script>
    // Navigation functionality
    document.querySelectorAll('.nav-item').forEach(item => {
      item.addEventListener('click', function(e) {
        e.preventDefault();
        document.querySelectorAll('.nav-item').forEach(nav => nav.classList.remove('active'));
        document.querySelectorAll('.content-section').forEach(section => section.classList.remove('active'));
        this.classList.add('active');
        const sectionId = this.getAttribute('data-section');
        const section = document.getElementById(sectionId);
        if (section) { section.classList.add('active'); }
        const pageTitle = document.getElementById('page-title');
        const sectionTitles = {
          'warehousing': 'Warehousing Management',
          'procurement': 'Procurement Management',
          'logistics': 'Logistics Tracker',
          'assets': 'Assets Management',
          'documents': 'Document Management'
        };
        pageTitle.textContent = sectionTitles[sectionId] || 'Dashboard';
        if (sectionId === 'logistics') {
          setTimeout(() => initializeCharts(), 100);
        }
      });
    });

    // PHP -> JS data
    const ORDERS_LABELS    = <?php echo json_encode($ordersLabels, JSON_UNESCAPED_UNICODE); ?>;
    const ORDERS_COUNTS    = <?php echo json_encode($ordersCounts, JSON_UNESCAPED_UNICODE); ?>;
    const WH_LABELS        = <?php echo json_encode($warehouseLabels, JSON_UNESCAPED_UNICODE); ?>;
    const WH_USAGE         = <?php echo json_encode($warehouseUsage, JSON_UNESCAPED_UNICODE); ?>;
    const PACKAGE_LABELS   = <?php echo json_encode($packageLabels, JSON_UNESCAPED_UNICODE); ?>;
    const PACKAGE_COUNTS   = <?php echo json_encode($packageCounts, JSON_UNESCAPED_UNICODE); ?>;

    function initializeCharts() {
      // Orders Chart
      const orderCtx = document.getElementById('orderChart');
      if (orderCtx && !orderCtx.chartInstance) {
        orderCtx.chartInstance = new Chart(orderCtx, {
          type: 'line',
          data: { labels: ORDERS_LABELS, datasets: [{
            label: 'Orders', data: ORDERS_COUNTS,
            borderColor: '#2563eb',
            backgroundColor: 'rgba(37, 99, 235, 0.1)',
            fill: true, tension: 0.4, pointRadius: 4, pointHoverRadius: 6
          }]},
          options: {
            responsive:true, maintainAspectRatio:false,
            plugins:{ legend:{ display:false } },
            scales:{ y:{ beginAtZero:true, grid:{ color:'rgba(0,0,0,0.1)'} }, x:{ grid:{ display:false } } }
          }
        });
      }
      // Capacity Chart
      const capacityCtx = document.getElementById('capacityChart');
      if (capacityCtx && !capacityCtx.chartInstance) {
        capacityCtx.chartInstance = new Chart(capacityCtx, {
          type: 'bar',
          data: { labels: WH_LABELS, datasets: [{
            label:'Capacity Used (%)', data: WH_USAGE,
            backgroundColor: ['#2563eb','#3b82f6','#60a5fa'],
            borderRadius:6, borderSkipped:false
          }]},
          options: {
            responsive:true, maintainAspectRatio:false,
            plugins:{ legend:{ display:false } },
            scales:{ y:{ beginAtZero:true, max:100, grid:{ color:'rgba(0,0,0,0.1)'} }, x:{ grid:{ display:false } } }
          }
        });
      }
      // Package Chart
      const packageCtx = document.getElementById('packageChart');
      if (packageCtx && !packageCtx.chartInstance) {
        packageCtx.chartInstance = new Chart(packageCtx, {
          type: 'doughnut',
          data: { labels: PACKAGE_LABELS, datasets: [{
            data: PACKAGE_COUNTS, backgroundColor:['#22c55e','#f59e0b','#2563eb'], borderWidth:0, cutout:'60%'
          }]},
          options: {
            responsive:true, maintainAspectRatio:false,
            plugins:{
              legend:{
                position:'bottom',
                labels:{ padding:15, usePointStyle:true, font:{ size:12 } }
              }
            }
          }
        });
      }
    }

    document.addEventListener('DOMContentLoaded', function(){ initializeCharts(); });

    // Nice hovers
    document.querySelectorAll('.feature-card').forEach(card => {
      card.addEventListener('mouseenter', function(){ this.style.transform='translateY(-6px) scale(1.02)'; });
      card.addEventListener('mouseleave', function(){ this.style.transform='translateY(0) scale(1)'; });
    });
    document.querySelectorAll('.stat-item').forEach(item => {
      item.addEventListener('click', function(){
        this.style.transform='scale(0.95)';
        setTimeout(()=>{ this.style.transform='scale(1)'; },150);
      });
    });

    // Simulated real-time status feedback
    function updateShipmentStatus() {
      const statusElements = document.querySelectorAll('.shipment-status.in-transit');
      statusElements.forEach((el) => {
        setTimeout(()=>{
          el.style.opacity='0.7';
          setTimeout(()=>{ el.style.opacity='1'; }, 500);
        }, Math.random()*30000);
      });
    }
    updateShipmentStatus();

    // Document search (front-end only demo)
    function addSearchFunctionality() {
      const searchInput = document.createElement('input');
      searchInput.type='text';
      searchInput.placeholder='Search documents...';
      searchInput.style.cssText='width:100%; padding:12px 16px; border:1px solid #e2e8f0; border-radius:8px; font-size:14px; margin-bottom:20px;';
      searchInput.addEventListener('input', function(){
        const q = this.value.toLowerCase();
        document.querySelectorAll('.document-item').forEach(item => {
          const name = item.querySelector('.doc-name').textContent.toLowerCase();
          item.style.display = (!q || name.includes(q)) ? 'flex' : 'none';
        });
      });
      const documentsSection = document.querySelector('#documents .activity-section');
      if (documentsSection) {
        documentsSection.insertBefore(searchInput, documentsSection.querySelector('.document-list'));
      }
    }
    setTimeout(addSearchFunctionality, 500);

    // Toast
    function showNotification(message, type='info') {
      const notification = document.createElement('div');
      notification.style.cssText = `position:fixed; top:20px; right:20px; padding:16px 24px; background:${type==='success' ? '#22c55e' : type==='warning' ? '#f59e0b' : '#3b82f6'}; color:white; border-radius:8px; box-shadow:0 4px 12px rgba(0,0,0,0.15); z-index:1000; transform:translateX(100%); transition:transform 0.3s ease;`;
      notification.textContent = message;
      document.body.appendChild(notification);
      setTimeout(()=>{ notification.style.transform='translateX(0)'; },100);
      setTimeout(()=>{
        notification.style.transform='translateX(100%)';
        setTimeout(()=>{ document.body.removeChild(notification); }, 300);
      }, 3000);
    }
    setTimeout(()=>{ showNotification('Welcome to the Logistics Dashboard!', 'success'); }, 1000);

    // Keyboard shortcuts
    document.addEventListener('keydown', function(e) {
      if (e.altKey) {
        switch(e.key) {
          case '1': document.querySelector('[data-section="warehousing"]').click(); break;
          case '2': document.querySelector('[data-section="procurement"]').click(); break;
          case '3': document.querySelector('[data-section="logistics"]').click(); break;
          case '4': document.querySelector('[data-section="assets"]').click(); break;
          case '5': document.querySelector('[data-section="documents"]').click(); break;
        }
      }
    });
  </script>
</body>
</html>
