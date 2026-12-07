<?php
require_once __DIR__ . '/../app/db.php';

// 今日の日付を取得
$today = date('Y-m-d');

// 今日のルーチンタスク履歴を作成
$sql = "INSERT INTO routine_task_history
        (routine_task_id, task_date, weight)
        SELECT id, :today, weight
        FROM routine_tasks
        WHERE is_active = TRUE
        ON DUPLICATE KEY UPDATE
            routine_task_id = routine_task_id"; #すでに今日の履歴がある場合は重複登録しない」

$stmt = $pdo->prepare($sql);

$stmt->execute([
    ':today' => $today
]);

// タスク完了状態の更新処理
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['toggle_id'])) {

    $id = (int)$_POST['toggle_id'];
    $isCompleted = (int)$_POST['is_completed'];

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

    // 更新後にページを再読み込み
    header('Location: routine-todo.php');
    exit;
}

// タスク無効化処理
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['deactivate_task'])) {

    $id = (int)$_POST['deactivate_id'];

    $sql = "UPDATE routine_tasks
            SET is_active = FALSE
            WHERE id = :id";

    $stmt = $pdo->prepare($sql);

    $stmt->execute([
        ':id' => $id
    ]);

    // 更新後にページを再読み込み
    header('Location: routine-todo.php');
    exit;
}

// タスク登録処理
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_task'])) {

    $title = trim($_POST['title']);
    $description = trim($_POST['description'] ?? '');
    $weight = (int)$_POST['weight'];

    // ポイントが1〜7の範囲か確認
    if ($weight < 1 || $weight > 7) {
        exit('ポイントの設定が不正です。');
    }

    // データベースに登録
    $sql = "INSERT INTO routine_tasks
            (title, description, weight)
            VALUES (:title, :description, :weight)";

    $stmt = $pdo->prepare($sql);

    $stmt->execute([
        ':title' => $title,
        ':description' => $description,
        ':weight' => $weight
    ]);

    // 登録後にページを再読み込み
    header('Location: routine-todo.php');
    exit;
}

// 今日のルーチンタスクを取得
$sql = "SELECT
            routine_tasks.id,
            routine_tasks.title,
            routine_tasks.description,
            routine_task_history.weight,
            routine_task_history.is_completed
        FROM routine_tasks
        INNER JOIN routine_task_history
            ON routine_tasks.id = routine_task_history.routine_task_id
        WHERE routine_tasks.is_active = TRUE
        AND routine_task_history.task_date = :today
        ORDER BY routine_tasks.id DESC";

$stmt = $pdo->prepare($sql);

$stmt->execute([
    ':today' => $today
]);

$tasks = $stmt->fetchAll();

// 今日のポイントを集計
$totalWeight = 0;
$completedWeight = 0;

foreach ($tasks as $task) {

    // 全タスクのポイントを加算
    $totalWeight += (int)$task['weight'];

    // 完了済みタスクのポイントを加算
    if ($task['is_completed']) {
        $completedWeight += (int)$task['weight'];
    }
}

// 達成率を計算
// 達成率=獲得ポイント/合計ポイント*100
// round()で小数点以下を四捨五入する
$achievementRate = 0;

if ($totalWeight > 0) {
    $achievementRate = round(
        ($completedWeight / $totalWeight) * 100
    );
}

// 共通ヘッダー
require_once __DIR__ . '/../views/header.php';

?>

<!-- ページ全体の領域 -->
<main class="p-6 space-y-6">

    <!-- ページタイトル -->
    <section>
        <h1 class="text-2xl font-bold">
            ルーチンワーク
        </h1>
        <p class="text-base-content/60">
            毎日の習慣を記録・管理しよう
        </p>
    </section>


    <!-- 今日の達成状況 -->
    <section class="card bg-base-100 shadow-sm">
        <div class="card-body">

            <h2 class="card-title">
                今日の達成状況
            </h2>

            <div class="flex items-end gap-2">
                <span class="text-3xl font-bold">
                    <?= $achievementRate ?>%
                </span>

                <span class="text-sm text-base-content/60">
                    <?= $completedWeight ?> / <?= $totalWeight ?> pt
                </span>
            </div>

            <!-- 進捗バー -->
            <progress
                class="progress progress-primary w-full"
                value="<?= $achievementRate ?>"
                max="100">
            </progress>

        </div>
    </section>

    <!-- タスク一覧 -->
    <section class="card bg-base-100 shadow-sm">
        <div class="card-body">
            <h2 class="card-title">
                ルーチンタスク一覧
            </h2>
            <div class="space-y-3">

                <?php foreach ($tasks as $task): ?>
                    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 p-4 rounded-xl border border-base-300 bg-base-100 shadow-sm">
                        <div class="flex items-center gap-4 flex-1 min-w-0">

                            <!-- チェックボックス -->
                            <form method="POST">
                                <input
                                    type="hidden"
                                    name="toggle_id"
                                    value="<?= (int)$task['id'] ?>">

                                <input
                                    type="hidden"
                                    name="is_completed"
                                    value="<?= $task['is_completed'] ? 0 : 1 ?>">

                                <input
                                    type="checkbox"
                                    class="checkbox checkbox-primary"
                                    <?= $task['is_completed'] ? 'checked' : '' ?>
                                    onchange="this.form.submit()">
                            </form>

                            <!-- タイトル・ポイント・詳細 -->
                            <div class="min-w-0">

                                <div class="flex flex-wrap items-center gap-2">
                                    <h3 class="font-semibold">
                                        <?= htmlspecialchars($task['title'], ENT_QUOTES, 'UTF-8') ?>
                                    </h3>
                                    <span class="badge badge-primary shrink-0"
                                        style="min-width: 56px; height: 32px; padding: 0 12px; font-size: 14px; display: inline-flex; justify-content: center;">
                                        <?= (int)$task['weight'] ?> pt
                                    </span>
                                </div>

                                <p class="text-sm text-base-content/60 mt-1">
                                    <?= htmlspecialchars($task['description'] ?? '', ENT_QUOTES, 'UTF-8') ?>
                                </p>

                            </div>

                        </div>

                        <!-- ポイントと編集ボタン -->
                        <div class="flex flex-wrap items-center gap-2 sm:shrink-0">

                            <a
                                href="routine-edit.php?id=<?= (int)$task['id'] ?>" class="btn btn-sm text-white border-2 border-[#9F8A73] bg-[#7895A5] hover:bg-[#627F90] hover:border-[#9F8A73]">
                                編集
                            </a>

                            <!-- 無効化ボタン -->
                            <form method="POST"
                                onsubmit="return confirm('このタスクを削除しますか？');">

                                <input
                                    type="hidden"
                                    name="deactivate_id"
                                    value="<?= (int)$task['id'] ?>">

                                <button
                                    type="submit"
                                    name="deactivate_task"
                                    class="btn btn-sm text-white border-2 border-[#9F8A73] bg-[#B96B61] hover:bg-[#A85B52] hover:border-[#9F8A73]">
                                    削除する
                                </button>
                            </form>
                        </div>


                    </div>

                <?php endforeach; ?>
            </div>

        </div>
    </section>

    <!-- タスク新規登録 -->
    <section class="card bg-base-100 shadow-sm">
        <div class="card-body">

            <h2 class="card-title">
                ルーチンタスクを追加
            </h2>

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
                        placeholder="例：部屋の片づけ"
                        required>
                </div>

                <!-- 説明 -->
                <div>
                    <label class="label">
                        <span class="label-text">説明</span>
                    </label>
                    <textarea
                        name="description"
                        class="textarea textarea-bordered w-full"
                        placeholder="例:床のや机周りの掃除を10分間"></textarea>
                </div>

                <div>
                    <label class="label">
                        <span class="label-text">努力量ポイント</span>
                    </label>

                    <select name="weight" class="select select-bordered w-full">
                        <?php for ($i = 1; $i <= 7; $i++): ?>
                            <option value="<?= $i ?>">
                                <?= $i ?> pt
                            </option>
                        <?php endfor; ?>
                    </select>
                </div>

                <button type="submit" name="add_task" class="btn btn-primary">
                    登録する
                </button>

            </form>

        </div>
    </section>

</main>

<?php require_once __DIR__ . '/../views/footer.php'; ?>