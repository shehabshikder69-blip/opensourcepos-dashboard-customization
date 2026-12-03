<?php
$allowedModuleIds = array_fill_keys(array_map(
    static fn (object $module): string => $module->module_id,
    $allowed_modules
), true);

$navigationGroups = [
    'Sales' => [
        ['label' => 'Point of Sale', 'module' => 'sales', 'icon' => 'bi-cash-register'],
        ['label' => 'AI Recommendations', 'module' => 'sales', 'href' => '#ai-predictions', 'icon' => 'bi-stars'],
        ['label' => 'Sales History', 'module' => 'sales', 'href' => site_url('sales/manage'), 'grant' => 'sales_history', 'icon' => 'bi-clock-history']
    ],
    'Inventory' => [
        ['label' => 'Items', 'module' => 'items', 'icon' => 'bi-box-seam'],
        ['label' => 'Item Kits', 'module' => 'item_kits', 'icon' => 'bi-grid-3x3-gap'],
        ['label' => 'Attributes', 'module' => 'attributes', 'icon' => 'bi-sliders']
    ],
    'People' => [
        ['label' => 'Customers', 'module' => 'customers', 'icon' => 'bi-people'],
        ['label' => 'Employees', 'module' => 'employees', 'icon' => 'bi-person-badge'],
        ['label' => 'Suppliers', 'module' => 'suppliers', 'icon' => 'bi-truck'],
        ['label' => 'Messages', 'module' => 'messages', 'icon' => 'bi-chat-dots']
    ],
    'Purchases' => [
        ['label' => 'Receiving', 'module' => 'receivings', 'icon' => 'bi-box-arrow-in-down']
    ],
    'Finance' => [
        ['label' => 'Expenses', 'module' => 'expenses', 'icon' => 'bi-cash-coin'],
        ['label' => 'Cash Management', 'module' => 'cashups', 'icon' => 'bi-wallet2'],
        ['label' => 'Gift Cards', 'module' => 'giftcards', 'icon' => 'bi-gift'],
        ['label' => 'Reports', 'module' => 'reports', 'icon' => 'bi-bar-chart']
    ],
    'Admin' => [
        ['label' => 'Settings', 'module' => 'config', 'icon' => 'bi-gear'],
        ['label' => 'Taxes', 'module' => 'taxes', 'icon' => 'bi-receipt'],
        ['label' => 'Office', 'module' => 'office', 'icon' => 'bi-building']
    ]
];

$quickActions = [
    ['label' => 'New Sale', 'module' => 'sales', 'icon' => 'bi-cash-register'],
    ['label' => 'Inventory', 'module' => 'items', 'icon' => 'bi-archive'],
    ['label' => 'Customers', 'module' => 'customers', 'icon' => 'bi-people'],
    ['label' => 'Receiving', 'module' => 'receivings', 'icon' => 'bi-box-arrow-in-down'],
    ['label' => 'Reports', 'module' => 'reports', 'icon' => 'bi-bar-chart'],
    ['label' => 'Expenses', 'module' => 'expenses', 'icon' => 'bi-cash-coin'],
    ['label' => 'Gift Cards', 'module' => 'giftcards', 'icon' => 'bi-gift'],
    ['label' => 'Settings', 'module' => 'config', 'icon' => 'bi-gear']
];

$statCards = [
    ['label' => "Today's Sales", 'value' => to_currency((string) $dashboard['today_sales']), 'icon' => 'bi-graph-up-arrow', 'tone' => 'green'],
    ['label' => 'Orders', 'value' => number_format($dashboard['today_orders']), 'icon' => 'bi-receipt', 'tone' => 'purple'],
    ['label' => 'Items', 'value' => number_format($dashboard['item_count']), 'icon' => 'bi-archive', 'tone' => 'orange'],
    ['label' => 'Customers', 'value' => number_format($dashboard['customer_count']), 'icon' => 'bi-people', 'tone' => 'blue']
];

$firstName = $user_info->first_name ?? '';
$avatarInitial = mb_strtoupper(mb_substr($firstName, 0, 1));
?>

<div class="ospos-dashboard">
    <aside class="ospos-sidebar" aria-label="Main navigation">
        <a class="ospos-brand" href="<?= site_url('home') ?>">
            <span class="ospos-brand-icon"><i class="bi bi-shop"></i></span>
            <span>OSPOS</span>
        </a>

        <nav class="ospos-sidebar-nav">
            <?php foreach ($navigationGroups as $groupName => $items): ?>
                <?php
                $visibleItems = array_filter($items, static function (array $item) use ($allowedModuleIds, $dashboard): bool {
                    if (!isset($allowedModuleIds[$item['module']])) {
                        return false;
                    }

                    return !isset($item['grant']) || $dashboard['can_view_sales_history'];
                });
                ?>
                <?php if ($visibleItems !== []): ?>
                    <section class="ospos-nav-group">
                        <h2><?= esc($groupName) ?></h2>
                        <?php foreach ($visibleItems as $item): ?>
                            <?php $href = $item['href'] ?? site_url($item['module']); ?>
                            <a class="ospos-nav-link" href="<?= esc($href, 'attr') ?>">
                                <i class="bi <?= esc($item['icon'], 'attr') ?>" aria-hidden="true"></i>
                                <span><?= esc($item['label']) ?></span>
                            </a>
                        <?php endforeach; ?>
                    </section>
                <?php endif; ?>
            <?php endforeach; ?>
        </nav>

        <div class="ospos-sidebar-account">
            <div class="ospos-account-button">
                <span class="ospos-avatar"><?= esc($avatarInitial) ?></span>
                <span class="ospos-account-name">
                    <strong><?= esc($user_info->first_name . ' ' . $user_info->last_name) ?></strong>
                    <small><?= esc($user_info->username) ?></small>
                </span>
            </div>
            <a class="ospos-logout" href="<?= site_url('home/logout') ?>" aria-label="Log out" title="Log out">
                <i class="bi bi-box-arrow-right" aria-hidden="true"></i>
            </a>
        </div>
    </aside>

    <main class="ospos-dashboard-main">
        <div class="ospos-dashboard-topbar">
            <div>
                <p><?= esc(date('D, M j')) ?></p>
                <h1>Dashboard</h1>
            </div>
            <button type="button" class="ospos-refresh" onclick="window.location.reload()" aria-label="Refresh dashboard" title="Refresh dashboard">
                <i class="bi bi-arrow-clockwise" aria-hidden="true"></i>
            </button>
        </div>

        <section class="ospos-stat-grid" aria-label="Today's business summary">
            <?php foreach ($statCards as $card): ?>
                <article class="ospos-stat-card">
                    <i class="bi <?= esc($card['icon'], 'attr') ?> ospos-tone-<?= esc($card['tone'], 'attr') ?>" aria-hidden="true"></i>
                    <strong><?= esc($card['value']) ?></strong>
                    <span><?= esc($card['label']) ?></span>
                </article>
            <?php endforeach; ?>
        </section>

        <section class="ospos-forecast-card" id="ai-predictions">
            <div class="ospos-forecast-heading">
                <i class="bi bi-lightbulb-fill" aria-hidden="true"></i>
                <div>
                    <div class="ospos-forecast-title">
                        <h2>AI Predictions</h2>
                        <span>Simple</span>
                    </div>
                    <p>
                        <?= $dashboard['has_forecast_data']
                            ? 'Simple average based on the last 7 days of sales'
                            : 'Record sales to create a simple 7-day estimate' ?>
                    </p>
                </div>
            </div>
            <div class="ospos-forecast-days">
                <?php foreach ($dashboard['forecast'] as $day): ?>
                    <div class="ospos-forecast-day">
                        <span><?= esc($day['day']) ?></span>
                        <strong><?= $dashboard['has_forecast_data'] ? esc(to_currency((string) $day['amount'])) : '—' ?></strong>
                    </div>
                <?php endforeach; ?>
            </div>
        </section>

        <section class="ospos-quick-actions">
            <h2>Quick Actions</h2>
            <div class="ospos-action-grid">
                <?php foreach ($quickActions as $action): ?>
                    <?php if (isset($allowedModuleIds[$action['module']])): ?>
                        <a class="ospos-action-card" href="<?= site_url($action['module']) ?>">
                            <i class="bi <?= esc($action['icon'], 'attr') ?>" aria-hidden="true"></i>
                            <span><?= esc($action['label']) ?></span>
                        </a>
                    <?php endif; ?>
                <?php endforeach; ?>
            </div>
        </section>
    </main>
</div>
