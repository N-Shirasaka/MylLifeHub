<?php
require_once __DIR__ . '/../app/db.php';

// URLからタスクIDを取得
$id = (int)($_GET['id'] ?? 0);

// タスク情報を取得
$sql = "SELECT *
        FROM routine_tasks
        WHERE id = :id
        AND is_active = TRUE";

$stmt = $pdo->prepare($sql);

$stmt->execute([
    ':id' => $id
]);

$task = $stmt->fetch();

// タスクが存在しない場合
if (!$task) {
    exit('タスクが見つかりません。');
}

// タスク更新処理
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_task'])) {

    $title = trim($_POST['title']);
    $description = trim($_POST['description'] ?? '');
    $weight = (int)$_POST['weight'];

    // ポイントが1〜7の範囲か確認
    if ($weight < 1 || $weight > 7) {
        exit('ポイントの設定が不正です。');
    }

    // タスク情報を更新
    $sql = "UPDATE routine_tasks
            SET title = :title,
                description = :description,
                weight = :weight
            WHERE id = :id
            AND is_active = TRUE";

    $stmt = $pdo->prepare($sql);

    $stmt->execute([
        ':title' => $title,
        ':description' => $description,
        ':weight' => $weight,
        ':id' => $id
    ]);

    // 今日の履歴のポイントも更新
    $sql = "UPDATE routine_task_history
        SET weight = :weight
        WHERE routine_task_id = :id
        AND task_date = :today";

    $stmt = $pdo->prepare($sql);

    $stmt->execute([
        ':weight' => $weight,
        ':id' => $id,
        ':today' => date('Y-m-d')
    ]);

    // 更新後に一覧へ戻る
    header('Location: routine-todo.php');
    exit;
}

// 共通ヘッダー
require_once __DIR__ . '/../views/header.php';
?>

<main class="p-6 space-y-6">

    <section>
        <h1 class="text-2xl font-bold">
            ルーチンタスクの編集
        </h1>
        <p class="text-base-content/60">
            タスクの内容や努力量ポイントを変更できます
        </p>
    </section>

    <section class="card bg-base-100 shadow-sm">
        <div class="card-body">

            <form method="POST" class="space-y-4">

                <!-- タスク名 -->
                <div>
                    <label class="label">
                        <span class="label-text">タスク名</span>
                    </label>

                    <input
                        type="text"
                        name="title"
                        class="input input-bordered w-full"
                        value="<?= htmlspecialchars($task['title'], ENT_QUOTES, 'UTF-8') ?>"
                        required>
                </div>

                <!-- 説明 -->
                <div>
                    <label class="label">
                        <span class="label-text">説明</span>
                    </label>

                    <textarea
                        name="description"
                        class="textarea textarea-bordered w-full"><?= htmlspecialchars($task['description'] ?? '', ENT_QUOTES, 'UTF-8') ?></textarea>
                </div>

                <!-- 努力量ポイント -->
                <div>
                    <label class="label">
                        <span class="label-text">努力量ポイント</span>
                    </label>

                    <select name="weight" class="select select-bordered w-full">
                        <?php for ($i = 1; $i <= 7; $i++): ?>
                            <option
                                value="<?= $i ?>"
                                <?= (int)$task['weight'] === $i ? 'selected' : '' ?>>
                                <?= $i ?> pt
                            </option>
                        <?php endfor; ?>
                    </select>
                </div>

                <div class="flex gap-2">
                    <button type="submit" name="update_task" class="btn btn-primary">
                        保存する
                    </button>

                    <a href="routine-todo.php" class="btn btn-ghost">
                        戻る
                    </a>
                </div>

            </form>

        </div>
    </section>

</main>

<?php require_once __DIR__ . '/../views/footer.php'; ?>