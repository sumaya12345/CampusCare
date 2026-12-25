<?php
/**
 * Where users land after login until their dashboard file exists.
 * Once it does, this page forwards to it and nothing here needs changing.
 */
require_once __DIR__ . '/includes/init.php';
require_login();

if (dashboard_path() !== 'workspace.php') {
    redirect(dashboard_path());
}

$pageTitle = 'Dashboard';
$pageHeading = 'Welcome back, ' . current_user()['first_name'];
require APP_ROOT . '/includes/header.php';
?>
        <div class="card card-body">
            <h2>You are logged in as <?= e(ucfirst(current_role())) ?></h2>
            <p>The <?= e(ucfirst(current_role())) ?> dashboard has not been added yet. It will open here automatically when <code><?= e(ROLE_DASHBOARDS[current_role()]) ?></code> exists.</p>
        </div>
<?php require APP_ROOT . '/includes/footer.php'; ?>
