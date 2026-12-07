<?php
// データベースに接続
require_once __DIR__ . '/../app/db.php';

// ダッシュボードの日付Todoを非同期更新
if (
    $_SERVER['REQUEST_METHOD'] === 'POST'
    && isset($_POST['ajax_daily_toggle'])
) {
    header('Content-Type: application/json; charset=UTF-8');

    try {
        $id = (int)($_POST['task_id'] ?? 0);
        $isCompleted = (int)($_POST['is_completed'] ?? -1);

        // 入力値を確認
        if ($id <= 0 || !in_array($isCompleted, [0, 1], true)) {
            http_response_code(400);
            echo json_encode(['success' => false]);
            exit;
        }

        // 今日の日付
        $today = date('Y-m-d');

        // 完了状態を更新
        $sql = "UPDATE daily_tasks
                SET is_completed = :is_completed
                WHERE id = :id
                AND task_date = :today";

        $stmt = $pdo->prepare($sql);

        $stmt->execute([
            ':is_completed' => $isCompleted,
            ':id' => $id,
            ':today' => $today
        ]);

        // 更新対象が存在するか確認
        $sql = "SELECT is_completed
                FROM daily_tasks
                WHERE id = :id
                AND task_date = :today";

        $stmt = $pdo->prepare($sql);
        $stmt->execute([
            ':id' => $id,
            ':today' => $today
        ]);

        $result = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$result) {
            http_response_code(404);
            echo json_encode(['success' => false]);
            exit;
        }

        echo json_encode([
            'success' => true,
            'is_completed' => (int)$result['is_completed']
        ]);

    } catch (Exception $e) {
        error_log($e->getMessage());
        http_response_code(500);

        echo json_encode([
            'success' => false
        ]);
    }

    exit;
}


// ダッシュボードのルーチンワークを非同期更新
if (
    $_SERVER['REQUEST_METHOD'] === 'POST'
    && isset($_POST['ajax_routine_toggle'])
) {
    header('Content-Type: application/json; charset=UTF-8');

    try {
        $id = (int)($_POST['routine_task_id'] ?? 0);
        $isCompleted = (int)($_POST['is_completed'] ?? -1);

        // 入力値を確認
        if ($id <= 0 || !in_array($isCompleted, [0, 1], true)) {
            http_response_code(400);
            echo json_encode(['success' => false]);
            exit;
        }

        // 今日の日付
        $today = date('Y-m-d');

        // 完了状態を更新
        $sql = "UPDATE routine_task_history
                SET is_completed = :is_completed
                WHERE routine_task_id = :id
                AND task_date = :today";

        $stmt = $pdo->prepare($sql);

        $stmt->execute([
            ':is_completed' => $isCompleted,
            ':id' => $id,
            ':today' => $today
        ]);

        // 更新後の状態を取得
        $sql = "SELECT is_completed
                FROM routine_task_history
                WHERE routine_task_id = :id
                AND task_date = :today";

        $stmt = $pdo->prepare($sql);

        $stmt->execute([
            ':id' => $id,
            ':today' => $today
        ]);

        $result = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$result) {
            http_response_code(404);
            echo json_encode(['success' => false]);
            exit;
        }

        echo json_encode([
            'success' => true,
            'is_completed' => (int)$result['is_completed']
        ]);
        
    } catch (Exception $e) {
        error_log($e->getMessage());
        http_response_code(500);

        echo json_encode([
            'success' => false
        ]);
    }

    exit;
}


// ヘッダーを読み込む
require_once __DIR__ . '/../views/header.php';

// ダッシュボードを読み込む
require_once __DIR__ . '/../views/dashboard.php';

// フッターを読み込む
require_once __DIR__ . '/../views/footer.php';

