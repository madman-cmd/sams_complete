<?php

function renderApprovableTable($pdo) {
    // Fetch pending requests
    $stmt = $pdo->query("
        SELECT request_id, item_name, item_type, borrower_name, borrower_role, quantity, request_date, status
        FROM borrow_requests
        WHERE status = 'Pending'    
        ORDER BY request_date DESC
    ");
    $requests = $stmt->fetchAll(PDO::FETCH_ASSOC);
    ?>
    <div class="borrow-requests">
        <h3>Pending Borrow Requests</h3>
        <table>
            <thead>
                <tr>
                    <th>#</th>
                    <th>Item</th>
                    <th>Type</th>
                    <th>Borrower</th>
                    <th>Role</th>
                    <th>Qty</th>
                    <th>Requested</th>
                    <th>Status</th>
                    <th>Action</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($requests as $row): ?>
                    <tr>
                        <td><?= htmlspecialchars($row['request_id']) ?></td>
                        <td><?= htmlspecialchars($row['item_name']) ?></td>
                        <td><?= htmlspecialchars($row['item_type']) ?></td>
                        <td><?= htmlspecialchars($row['borrower_name']) ?></td>
                        <td><?= htmlspecialchars($row['borrower_role']) ?></td>
                        <td><?= htmlspecialchars($row['quantity']) ?></td>
                        <td><?= htmlspecialchars($row['request_date']) ?></td>
                        <td><?= htmlspecialchars($row['status']) ?></td>
                        <td>
                            <form method="post" action="process-request.php" style="display:inline;">
                                <input type="hidden" name="request_id" value="<?= $row['request_id'] ?>">
                                <button type="submit" name="action" value="Approved">✅ Approve</button>
                                <button type="submit" name="action" value="Rejected">❌ Reject</button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php
}
?>