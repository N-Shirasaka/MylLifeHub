<?php
require_once __DIR__ . '/../app/db.php';

// 選択された日付を取得
$selectedDate = $_GET['date'] ?? date('Y-m-d');

// 日付形式を確認
$date = DateTime::createFromFormat('Y-m-d', $selectedDate);

if (!$date || $date->format('Y-m-d') !== $selectedDate) {
    exit('日付の指定が正しくありません。');
}

// 選択した日のルーチン履歴を取得
$sql = "SELECT
            routine_task_history.routine_task_id,
            routine_tasks.title,
            routine_tasks.description,
            routine_task_history.weight,
            routine_task_history.is_completed
        FROM routine_task_history
        INNER JOIN routine_tasks
            ON routine_task_history.routine_task_id = routine_tasks.id
        WHERE routine_task_history.task_date = :selected_date
        ORDER BY routine_task_history.routine_task_id DESC";

$stmt = $pdo->prepare($sql);

$stmt->execute([
    ':selected_date' => $selectedDate
]);

$tasks = $stmt->fetchAll();

// 履歴の集計
$totalWeight = 0;
$completedWeight = 0;
$completedCount = 0;

foreach ($tasks as $task) {

    // 全タスクのポイント
    $totalWeight += (int)$task['weight'];

    // 完了済みタスクの集計
    if ($task['is_completed']) {
        $completedWeight += (int)$task['weight'];
        $completedCount++;
    }
}

// 達成率を計算
$achievementRate = 0;

if ($totalWeight > 0) {
    $achievementRate = round(
        ($completedWeight / $totalWeight) * 100
    );
}

// タスク件数
$totalCount = count($tasks);

// 共通ヘッダー
require_once __DIR__ . '/../views/header.php';
?>

<main class="p-6 space-y-6">

    <section>
        <h1 class="text-2xl font-bold">
            ルーチンワーク履歴
        </h1>
        <p class="text-base-content/60">
            過去の取り組みを確認・編集できます
        </p>
    </section>

    <section class="card bg-base-100 shadow-sm">
        <div class="card-body">

            <h2 class="card-title">
                確認する日付
            </h2>

            <form method="GET" class="flex gap-2">

                <input
                    type="date"
                    name="date"
                    class="input input-bordered flex-1"
                    value="<?= htmlspecialchars($selectedDate, ENT_QUOTES, 'UTF-8') ?>">

                <button type="submit" class="btn btn-primary">
                    表示
                </button>

            </form>

            <!-- 達成状況 -->
            <section class="card bg-base-100 shadow-sm">
                <div class="card-body">

                    <h2 class="card-title">
                        達成状況
                    </h2>

                    <div class="grid grid-cols-2 gap-4">

                        <!-- 達成率 -->
                        <div>
                            <p class="text-sm text-base-content/60">
                                達成率
                            </p>
                            <p class="text-3xl font-bold">
                                <?= $achievementRate ?>%
                            </p>
                        </div>

                        <!-- 獲得ポイント -->
                        <div>
                            <p class="text-sm text-base-content/60">
                                獲得ポイント
                            </p>
                            <p class="text-3xl font-bold">
                                <?= $completedWeight ?> pt
                            </p>
                            <p class="text-sm text-base-content/60">
                                / <?= $totalWeight ?> pt
                            </p>
                        </div>

                    </div>

                    <!-- 進捗バー -->
                    <progress
                        class="progress progress-primary w-full"
                        value="<?= $achievementRate ?>"
                        max="100">
                    </progress>

                    <!-- 完了件数 -->
                    <p class="text-sm text-base-content/60">
                        完了タスク：<?= $completedCount ?> / <?= $totalCount ?> 件
                    </p>

                </div>
            </section>

            <!-- 履歴一覧 -->
            <section class="card bg-base-100 shadow-sm">
                <div class="card-body">

                    <h2 class="card-title">
                        タスク履歴
                    </h2>

                    <div class="space-y-3">

                        <?php if (empty($tasks)): ?>

                            <p class="text-base-content/60">
                                この日の履歴はありません。
                            </p>

                        <?php else: ?>

                            <?php foreach ($tasks as $task): ?>

                                <div class="flex items-center justify-between p-4 rounded-xl bg-base-200">

                                    <div>
                                        <h3 class="font-semibold">
                                            <?= htmlspecialchars($task['title'], ENT_QUOTES, 'UTF-8') ?>
                                        </h3>

                                        <p class="text-sm text-base-content/60 mt-1">
                                            <?= htmlspecialchars($task['description'] ?? '', ENT_QUOTES, 'UTF-8') ?>
                                        </p>
                                    </div>

                                    <div class="flex items-center gap-3">

                                        <span class="badge <?= $task['is_completed'] ? 'badge-success' : 'badge-ghost' ?>">
                                            <?= $task['is_completed'] ? '完　了' : '未完了' ?>
                                        </span>

                                        <div class="flex items-center gap-2">

                                            <span class="badge badge-primary">
                                                <?= (int)$task['weight'] ?> pt
                                            </span>

                                            <a
                                                href="routine-history-edit.php?id=<?= (int)$task['routine_task_id'] ?>&date=<?= htmlspecialchars($selectedDate, ENT_QUOTES, 'UTF-8') ?>"
                                                class="btn btn-sm btn-outline">
                                                編集
                                            </a>

                                        </div>

                                    </div>

                                </div>

                            <?php endforeach; ?>

                        <?php endif; ?>

                    </div>
                </div>
            </section>

        </div>
    </section>

</main>

<?php require_once __DIR__ . '/../views/footer.php'; ?>