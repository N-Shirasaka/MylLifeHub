<?php
// データベースに接続
require_once __DIR__ . '/../app/db.php';

// 今日の日付を取得
$today = new DateTime();

// 今週の月曜日を取得
$weekStart = clone $today;
$weekStart->modify('monday this week');

// 今週の日曜日を取得
$weekEnd = clone $weekStart;
$weekEnd->modify('+6 days');

// 日付を文字列に変換
$weekStartDate = $weekStart->format('Y-m-d');
$weekEndDate = $weekEnd->format('Y-m-d');

// 最も古い週の履歴を取得
$sql = "SELECT MIN(week_start)
        FROM weekly_task_history";

$stmt = $pdo->prepare($sql);
$stmt->execute();

$oldestWeekDate = $stmt->fetchColumn();

// 履歴が存在する場合
if ($oldestWeekDate !== false && $oldestWeekDate !== null) {

    // 最も古い週の日付をDateTimeに変換
    $checkWeek = new DateTime($oldestWeekDate);

    // 今週より前の週を順番に確認
    while ($checkWeek < $weekStart) {

        // 現在確認している週の日付
        $checkWeekDate = $checkWeek->format('Y-m-d');

        // 次の週の日付
        $nextWeek = clone $checkWeek;
        $nextWeek->modify('+1 week');

        $nextWeekDate = $nextWeek->format('Y-m-d');

        // 今週の履歴は作らず、過去の週から次の週へ繰り越す
        if ($nextWeek <= $weekStart) {

            // 現在の週の未完了Todoを取得
            $sql = "SELECT
                        weekly_task_history.task_id
                    FROM weekly_task_history
                    INNER JOIN weekly_tasks
                        ON weekly_task_history.task_id = weekly_tasks.id
                    WHERE weekly_task_history.week_start = :week_start
                    AND weekly_task_history.is_completed = FALSE
                    AND weekly_tasks.is_deleted = FALSE";

            $stmt = $pdo->prepare($sql);

            $stmt->execute([
                ':week_start' => $checkWeekDate
            ]);

            $unfinishedTasks = $stmt->fetchAll(PDO::FETCH_COLUMN);

            // 次の週に未完了Todoを登録
            foreach ($unfinishedTasks as $taskId) {

                $sql = "INSERT INTO weekly_task_history
                        (task_id, week_start, is_completed, carried_over)
                        VALUES (:task_id, :week_start, FALSE, TRUE)
                                ON DUPLICATE KEY UPDATE
                                    carried_over = TRUE";

                $stmt = $pdo->prepare($sql);

                $stmt->execute([
                    ':task_id' => $taskId,
                    ':week_start' => $nextWeekDate
                ]);
            }
        }

        // 確認する週を1週間進める
        $checkWeek->modify('+1 week');
    }
}

// JavaScriptから完了状態の変更が送信された場合
if (
    $_SERVER['REQUEST_METHOD'] === 'POST'
    && isset($_POST['ajax_toggle'])
) {
    $id = (int)$_POST['toggle_id'];
    $isCompleted = (int)$_POST['is_completed'];

    $sql = "UPDATE weekly_task_history
            SET is_completed = :is_completed
            WHERE task_id = :task_id
            AND week_start = :week_start";

    $stmt = $pdo->prepare($sql);

    $stmt->execute([
        ':is_completed' => $isCompleted,
        ':task_id' => $id,
        ':week_start' => $weekStartDate
    ]);

    // JavaScriptに結果を返す
    header('Content-Type: application/json; charset=UTF-8');

    echo json_encode([
        'success' => true,
        'is_completed' => $isCompleted
    ]);

    exit;
}

// POST送信された場合
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // 入力された値を取得
    $title = trim($_POST['title'] ?? '');
    $description = trim($_POST['description'] ?? '');

    // Todoの論理削除（データは消えてないけど見えなくする）
    if (isset($_POST['delete_id'])) {

        $id = (int)$_POST['delete_id'];
        // ↓↓DELETEするわけではなく、UPDATEでis_deletedをTRUEにすることで見えなくする
        $sql = "UPDATE weekly_tasks
            SET is_deleted = TRUE
            WHERE id = :id";

        $stmt = $pdo->prepare($sql);

        $stmt->execute([
            ':id' => $id
        ]);

        header('Location: /weekly-todo.php');
        exit;
    }

    // 完了状態を切り替える
    if (isset($_POST['toggle_id'])) {

        $id = (int)$_POST['toggle_id'];
        $isCompleted = (int)$_POST['is_completed'];

        $sql = "UPDATE weekly_task_history
            SET is_completed = :is_completed
            WHERE task_id = :task_id
            AND week_start = :week_start";

        $stmt = $pdo->prepare($sql);

        $stmt->execute([
            ':is_completed' => $isCompleted,
            ':task_id' => $id,
            ':week_start' => $weekStartDate
        ]);

        header('Location: /weekly-todo.php');
        exit;
    }

    // タスク名が入力されている場合
    if ($title !== '') {

        try {
            // トランザクション開始
            $pdo->beginTransaction();

            // タスクを登録
            $sql = "INSERT INTO weekly_tasks
                (title, description)
                VALUES (:title, :description)";

            $stmt = $pdo->prepare($sql);

            $stmt->execute([
                ':title' => $title,
                ':description' => $description
            ]);

            // 登録したタスクのIDを取得
            // 直前にインサートしたデータの自動採番idを取得する
            $taskId = $pdo->lastInsertId();

            // 今週の履歴を登録
            $sql = "INSERT INTO weekly_task_history
                (task_id, week_start)
                VALUES (:task_id, :week_start)";

            $stmt = $pdo->prepare($sql);

            $stmt->execute([
                ':task_id' => $taskId,
                ':week_start' => $weekStartDate
            ]);

            // トランザクションを確定
            $pdo->commit();

            // 登録後、週間Todoページに戻る
            header('Location: /weekly-todo.php');
            exit;
        } catch (Exception $e) {
            // エラーが発生した場合は取り消す
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            // エラー内容を記録
            error_log($e->getMessage());
            echo "Todoの登録に失敗しました。";
            echo "<br>";
            echo htmlspecialchars($e->getMessage(), ENT_QUOTES, 'UTF-8');
        }
    }
}

// 今週のTodo一覧を取得
$sql = "SELECT
            weekly_tasks.id,
            weekly_tasks.title,
            weekly_tasks.description,
            weekly_task_history.is_completed,
            weekly_task_history.carried_over
        FROM weekly_task_history
        -- ↓↓２つのテーブルをtask.idで結合する
        INNER JOIN weekly_tasks
            ON weekly_task_history.task_id = weekly_tasks.id
        WHERE weekly_task_history.week_start = :week_start
        AND weekly_tasks.is_deleted=FALSE
        ORDER BY weekly_task_history.is_completed ASC,weekly_tasks.id DESC";

$stmt = $pdo->prepare($sql);

$stmt->execute([
    ':week_start' => $weekStartDate
]);

$tasks = $stmt->fetchAll(PDO::FETCH_ASSOC);

require_once __DIR__ . '/../views/header.php';
?>
<main class="p-6 space-y-6">
    <section>
        <h1 class="text-2xl font-bold mb-4">
            週間Todo
        </h1>

        <p class="mb-4">
            <?= htmlspecialchars($weekStartDate) ?>
            ～
            <?= htmlspecialchars($weekEndDate) ?>
        </p>
    </section>

    <!--上下２枚のカードをまとめるdiv  -->
    <div class="space-y-6">

        <!-- Todo登録カード -->
        <section class="card bg-base-100 shadow-sm">
            <div class="card-body">

                <!-- 登録フォーム -->
                <h2 class="card-title">Todoを追加</h2>
                <form method="POST" class="space-y-3">

                    <!-- タスク名（必須） -->
                    <div class="form-control w-full">
                        <label class="label">
                            <span class="label-text font-bold text-base">
                                タスク名
                                <span class="text-error">
                                    *
                                </span>
                            </span>
                            <span class="badge badge-error badge-outline">
                                必須
                            </span>
                        </label>

                        <input
                            type="text"
                            name="title"
                            class="input input-bordered w-full"
                            placeholder="例：役所での手続き"
                            required>
                    </div>

                    <textarea
                        name="description"
                        class="textarea textarea-bordered w-full"
                        placeholder="詳細（任意）"></textarea>

                    <button type="submit" class="btn btn-primary">
                        登録する
                    </button>
                </form>
            </div>
        </section>

        <!-- Todo一覧を表示 -->
        <section class="card bg-base-100 shadow-sm">
            <div class="card-body">

                <h2 class="card-title">今週のTodo一覧</h2>
                <!-- ↓↓登録されている件数分だけ取り出す処理を繰り返す -->
                <?php foreach ($tasks as $task): ?>

                    <!-- 完了と未完了のチェックボックスを追加 -->
                    <div
                        id="task-<?= (int)$task['id'] ?>"
                        data-task-row
                        data-completed="<?= (int)$task['is_completed'] ?>"
                        class="flex items-center gap-4 p-4 rounded-xl border border-base-300 bg-base-100 shadow-sm mb-3">
                        <form method="POST" class="toggle-form">
                        <input type="hidden" name="toggle_id"
                            value="<?= (int)$task['id'] ?>">

                        <input type="hidden" name="is_completed"
                            value="<?= $task['is_completed'] ? 0 : 1 ?>">

                        <input type="checkbox"
                            class="checkbox checkbox-primary"
                            <?= $task['is_completed'] ? 'checked' : '' ?>>
                        </form>

                        <div class="flex-1">

                            <p class="font-bold">
                                <?= htmlspecialchars($task['title'], ENT_QUOTES, 'UTF-8') ?>
                            </p>

                            <p class="text-sm text-base-content/60">
                                <?= htmlspecialchars($task['description'] ?? '', ENT_QUOTES, 'UTF-8') ?>
                            </p>

                        </div>
                        <div class="flex items-center gap-2 shrink-0">
                            <!-- 削除ボタン -->
                            <button
                                type="button"
                                class="btn btn-error btn-sm"
                                onclick="document.getElementById('delete_modal_<?= (int)$task['id'] ?>').showModal()">
                                削除
                            </button>

                            <!-- 完了、未完了を切り替え -->
                            <span
                                id="status-<?= (int)$task['id'] ?>"
                                class="task-status badge <?= $task['is_completed'] ? 'badge-success' : 'badge-warning' ?>">

                                <?= $task['is_completed'] ? '完　了' : '未完了' ?>

                            </span>
                        </div>
                    </div>
                    <!-- 削除時のダイアログ -->
                    <dialog
                        id="delete_modal_<?= (int)$task['id'] ?>"
                        class="modal">
                        <div class="modal-box">

                            <h3 class="font-bold text-lg">
                                Todoの削除
                            </h3>

                            <p class="py-4">
                                このTodoを一覧から削除しますか？
                                過去の履歴は残ります。
                            </p>

                            <form method="POST" action="">

                                <input
                                    type="hidden"
                                    name="delete_id"
                                    value="<?= (int)$task['id'] ?>">

                                <div class="modal-action">

                                    <button
                                        type="button"
                                        class="btn"
                                        onclick="document.getElementById('delete_modal_<?= (int)$task['id'] ?>').close()">
                                        キャンセル
                                    </button>

                                    <button
                                        type="submit"
                                        class="btn btn-error">
                                        削除する
                                    </button>

                                </div>
                            </form>
                        </div>
                    </dialog>

                <?php endforeach; ?>

            </div>
        </section>
    </div>
</main>

<!-- JavaScript -->
<script>
    document.querySelectorAll('.toggle-form').forEach(form => {

        const checkbox = form.querySelector('input[type="checkbox"]');

        checkbox.addEventListener('change', async () => {

            // フォームのデータを取得
            const formData = new FormData(form);

            // 非同期通信であることをPHPに伝える
            formData.append('ajax_toggle', '1');

            // チェック状態を取得
            formData.set('is_completed', checkbox.checked ? 1 : 0);

            try {
                // PHPにデータを送信
                const response = await fetch(location.href, {
                    method: 'POST',
                    body: formData
                });

                // PHPからの返答を取得
                const result = await response.json();

                if (!result.success) {
                    throw new Error('更新に失敗しました');
                }
                // 対象のTodoを取得
                const taskId = formData.get('toggle_id');
                const task = document.getElementById(`task-${taskId}`);

                // 完了状態を取得
                const isCompleted = Number(result.is_completed);

                // バッジを更新
                const badge = document.getElementById(`status-${taskId}`);

                if (isCompleted === 1) {
                    badge.textContent = '完了';
                    badge.className = 'task-status badge badge-success';
                } else {
                    badge.textContent = '未完了';
                    badge.className = 'task-status badge badge-warning';
                }

                // Todoの完了状態を記録
                task.dataset.completed = isCompleted;

                // Todoを並び替える
                const rows = [...document.querySelectorAll('[data-task-row]')];

                rows.sort((a, b) => {
                    return Number(a.dataset.completed) - Number(b.dataset.completed);
                });

                // Todo一覧を並び替えた順番に配置
                const list = task.parentElement;
                const firstDialog = list.querySelector('dialog');

                rows.forEach(row => {
                    list.insertBefore(row, firstDialog);
                });

            } catch (error) {
                // 通信に失敗したらチェック状態を元に戻す
                checkbox.checked = !checkbox.checked;
                alert('更新に失敗しました。もう一度試してください。');
                console.error(error);
            }
        });
    });
</script>

<?php
require_once __DIR__ . '/../views/footer.php';
?>