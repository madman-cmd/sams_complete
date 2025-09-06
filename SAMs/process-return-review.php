<?php
session_start();
require_once 'db-connect.php';

function syncReservedCount(PDO $pdo): void {
    $pdo->prepare("
        UPDATE inventory i
        SET reserved_count = (
            SELECT COALESCE(SUM(br.quantity), 0)
            FROM borrow_requests br
            WHERE br.item_id = i.id AND br.status = 'Pending'
        )
    ")->execute();
}

function syncBorrowedCount(PDO $pdo): void {
    $pdo->prepare("
        UPDATE inventory i
        SET borrowed = (
            SELECT COALESCE(SUM(br.quantity), 0)
            FROM borrow_requests br
            WHERE br.item_id = i.id AND br.status = 'Approved'
        )
    ")->execute();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $returnId = isset($_POST['return_id']) ? (int) $_POST['return_id'] : null;
    $action = $_POST['action'] ?? '';
    $borrowRequestId = null;

    // First, get the borrow_request_id for all actions
    if ($returnId) {
        $stmt = $pdo->prepare("SELECT borrow_request_id FROM return_requests WHERE id = ?");
        $stmt->execute([$returnId]);
        $borrowRequestId = $stmt->fetchColumn();
    }

    // Use 'Rejected' instead of 'Flagged' to match your database enum
    $status = match($action) {
        'approve' => 'Approved',
        'flag' => 'Rejected',
        'unflag' => 'Pending', // Add unflag action
        default => null
    };

    if ($returnId && $status) {
        // Check current review status
        $stmt = $pdo->prepare("SELECT review_status FROM return_requests WHERE id = ?");
        $stmt->execute([$returnId]);
        $currentStatus = $stmt->fetchColumn();

        // Only proceed if not already finalized
        if (!in_array($currentStatus, ['Approved', 'Force Returned'])) {
            $pdo->beginTransaction();
            try {
                // Update review status
                $stmt = $pdo->prepare("
                    UPDATE return_requests 
                    SET review_status = ?, last_updated = NOW() 
                    WHERE id = ?
                ");
                $stmt->execute([$status, $returnId]);

                // If approved, mark borrow request as returned and update inventory
                if ($status === 'Approved' && $borrowRequestId) {
                    $stmt = $pdo->prepare("
                        UPDATE borrow_requests 
                        SET status = 'Returned' 
                        WHERE id = ?
                    ");
                    $stmt->execute([$borrowRequestId]);

                    // Get item details to update inventory
                    $stmt = $pdo->prepare("
                        SELECT item_id, quantity 
                        FROM borrow_requests 
                        WHERE id = ?
                    ");
                    $stmt->execute([$borrowRequestId]);
                    $borrow = $stmt->fetch(PDO::FETCH_ASSOC);

                    if ($borrow) {
                        $stmt = $pdo->prepare("
                            UPDATE inventory 
                            SET borrowed = borrowed - ? 
                            WHERE id = ?
                        ");
                        $stmt->execute([$borrow['quantity'], $borrow['item_id']]);
                    }
                }
                // If rejected (previously flagged), ensure borrow request stays in Approved status
                elseif ($status === 'Rejected' && $borrowRequestId) {
                    $stmt = $pdo->prepare("
                        UPDATE borrow_requests 
                        SET status = 'Approved' 
                        WHERE id = ?
                    ");
                    $stmt->execute([$borrowRequestId]);
                }
                // If unflagging, set status back to Pending Return
                elseif ($status === 'Pending' && $borrowRequestId) {
                    $stmt = $pdo->prepare("
                        UPDATE borrow_requests 
                        SET status = 'Pending Return' 
                        WHERE id = ?
                    ");
                    $stmt->execute([$borrowRequestId]);
                }

                syncReservedCount($pdo);
                syncBorrowedCount($pdo);
                $pdo->commit();

            } catch (Exception $e) {
                $pdo->rollBack();
                // Optional: log error $e->getMessage();
            }
        }
    }

    // Handle force return
    if ($returnId && $action === 'force_return' && $borrowRequestId) {
        $stmt = $pdo->prepare("SELECT item_id, quantity FROM borrow_requests WHERE id = ?");
        $stmt->execute([$borrowRequestId]);
        $borrow = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($borrow) {
            $pdo->beginTransaction();
            try {
                // Update borrow request to Terminated
                $pdo->prepare("
                    UPDATE borrow_requests 
                    SET status = 'Terminated' 
                    WHERE id = ?
                ")->execute([$borrowRequestId]);

                // Update inventory - reduce borrowed count
                $pdo->prepare("
                    UPDATE inventory 
                    SET borrowed = borrowed - ? 
                    WHERE id = ?
                ")->execute([$borrow['quantity'], $borrow['item_id']]);

                // Mark return as Force Returned
                $pdo->prepare("
                    UPDATE return_requests 
                    SET review_status = 'Force Returned', last_updated = NOW() 
                    WHERE id = ?
                ")->execute([$returnId]);

                syncReservedCount($pdo);
                syncBorrowedCount($pdo);

                $pdo->commit();
            } catch (Exception $e) {
                $pdo->rollBack();
                // Optional: log error
            }
        }
    }

    header('Location: staff-dashboard.php');
    exit();
}
?>