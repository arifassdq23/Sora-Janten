<?php
require_once __DIR__ . '/subscriptions.php';
$subs = list_subscribers(false);
?>
<!doctype html>
<html><head><meta charset="utf-8"><title>Subscriber List</title>
<link href="https://stackpath.bootstrapcdn.com/bootstrap/4.4.1/css/bootstrap.min.css" rel="stylesheet">
</head><body class="p-4">
<h2>Subscribers</h2>
<table class="table table-bordered table-sm">
    <thead><tr><th>Email</th><th>Date</th><th>Status</th><th>Actions</th></tr></thead>
    <tbody>
    <?php foreach ($subs as $s): ?>
        <tr>
            <td><?php echo htmlspecialchars($s['email']); ?></td>
            <td><?php echo htmlspecialchars($s['date']); ?></td>
            <td><?php echo htmlspecialchars($s['status']); ?></td>
            <td>
                <?php if (!empty($s['token'])): ?>
                    <a href="confirm.php?token=<?php echo urlencode($s['token']); ?>" class="btn btn-sm btn-success">Confirm</a>
                <?php endif; ?>
                <a href="unsubscribe.php?token=<?php echo urlencode($s['token']); ?>" class="btn btn-sm btn-danger" onclick="return confirm('Unsubscribe this user?');">Remove</a>
            </td>
        </tr>
    <?php endforeach; ?>
    </tbody>
</table>
<p><a href="subscribers.csv" class="btn btn-outline-primary" download>Download CSV</a></p>
</body></html>