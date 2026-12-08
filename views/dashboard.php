<?php
// データベースに接続
require_once __DIR__ . '/../app/db.php';

// 今日の日付
$today = date('Y-m-d');

// 今週の月曜日と日曜日
$weekStart = new DateTime();
$weekStart->modify('monday this week');
$weekStartDate = $weekStart->format('Y-m-d');

// 今週の日曜日
$weekEnd = clone $weekStart;
$weekEnd->modify('sunday this week');
$weekEndDate = $weekEnd->format('Y-m-d');

// 表示用の日付
$todayDisplay = date('n月j日');
$weekDisplay = $weekStart->format('n/j') . '〜' . $weekEnd->format('n/j');

// 今日の日付指定Todoを取得
$sql = "SELECT id, title, is_completed
        FROM daily_tasks
        WHERE task_date = :today
        ORDER BY id DESC";

$stmt = $pdo->prepare($sql);
$stmt->execute([':today' => $today]);
$dailyTasks = $stmt->fetchAll(PDO::FETCH_ASSOC);

// 今週の週間Todoを取得
$sql = "SELECT
            weekly_tasks.id,
            weekly_tasks.title,
            weekly_task_history.is_completed,
            weekly_task_history.carried_over
        FROM weekly_task_history
        INNER JOIN weekly_tasks
            ON weekly_task_history.task_id = weekly_tasks.id
        WHERE weekly_task_history.week_start = :week_start
        AND weekly_tasks.is_deleted = FALSE
        ORDER BY weekly_task_history.is_completed ASC,
                 weekly_tasks.id DESC";

$stmt = $pdo->prepare($sql);
$stmt->execute([':week_start' => $weekStartDate]);
$weeklyTasks = $stmt->fetchAll(PDO::FETCH_ASSOC);

// 今日のルーチン履歴を準備
$sql = "INSERT INTO routine_task_history
        (routine_task_id, task_date, weight)
        SELECT id, :today, weight
        FROM routine_tasks
        WHERE is_active = TRUE
        ON DUPLICATE KEY UPDATE
            routine_task_id = routine_task_id";

$stmt = $pdo->prepare($sql);
$stmt->execute([':today' => $today]);

// 今日のルーチン一覧を取得
$sql = "SELECT
            routine_tasks.id,
            routine_tasks.title,
            routine_task_history.weight,
            routine_task_history.is_completed
        FROM routine_tasks
        INNER JOIN routine_task_history
            ON routine_tasks.id = routine_task_history.routine_task_id
        WHERE routine_tasks.is_active = TRUE
        AND routine_task_history.task_date = :today
        ORDER BY routine_tasks.id DESC";

$stmt = $pdo->prepare($sql);
$stmt->execute([':today' => $today]);
$routineTasks = $stmt->fetchAll(PDO::FETCH_ASSOC);

// 件数を集計
$dailyTotal = count($dailyTasks);
$dailyCompleted = count(array_filter(
    $dailyTasks,
    fn($task) => $task['is_completed']
));

$weeklyTotal = count($weeklyTasks);
$weeklyCompleted = count(array_filter(
    $weeklyTasks,
    fn($task) => $task['is_completed']
));

// ルーチンの達成率を計算
$routineTotal = 0;
$routineCompleted = 0;

foreach ($routineTasks as $task) {
    $routineTotal += (int)$task['weight'];

    if ($task['is_completed']) {
        $routineCompleted += (int)$task['weight'];
    }
}

$routineRate = 0;

if ($routineTotal > 0) {
    $routineRate = round(
        ($routineCompleted / $routineTotal) * 100
    );
}
?>

<main class="p-6 space-y-6">

    <!-- ページタイトル -->
    <section>
        <h1 class="text-2xl font-bold">
            ダッシュボード
        </h1>
        <p class="text-base-content/60 mt-1">
            今日の生活を整理しましょう。
        </p>
    </section>

    <!-- Todoの状況 -->
    <section class="grid grid-cols-2 md:grid-cols-3 gap-3 md:gap-4">
        <!-- 今日のTodo -->
        <div
            class="card bg-base-100 shadow-sm cursor-pointer hover:shadow-md transition-shadow"
            onclick="location.href='/daily-todo.php'">
            <div class="card-body p-3 md:p-5 gap-2">
                <div class="flex justify-between items-center">
                    <h2 class="text-sm md:text-base font-semibold">今日のTodo</h2>
                    <span class="text-primary">日付指定</span>
                </div>
                <p class="text-xl md:text-3xl font-bold" id="daily-progress">
                    <?= $dailyCompleted ?> / <?= $dailyTotal ?> 件
                </p>
                <p class="text-sm text-base-content/60">
                    <?= $todayDisplay ?> の進捗
                </p>
            </div>
        </div>

        <!-- ルーチン -->
        <div
            class="card bg-base-100 shadow-sm cursor-pointer hover:shadow-md transition-shadow"
            onclick="location.href='/routine-todo.php'">
            <div class="card-body p-3 md:p-5 gap-2">
                <div class="flex justify-between items-center">
                    <h2 class="font-semibold">ルーチンワーク</h2>
                    <span class="text-success">毎日</span>
                </div>
                <p class="text-xl md:text-3xl font-bold" id="routine-progress-rate">
                    <?= $routineRate ?>%
                </p>
                <p class="text-sm text-base-content/60" id="routine-progress-points">
                    <?= $routineCompleted ?> / <?= $routineTotal ?> ポイント達成
                </p>
            </div>
        </div>

        <!-- 週間Todo -->
        <div
            class="card bg-base-100 shadow-sm cursor-pointer hover:shadow-md transition-shadow"
            onclick="location.href='/weekly-todo.php'">
            <div class="card-body p-3 md:p-5 gap-2">
                <div class="flex justify-between items-center">
                    <h2 class="font-semibold">週間Todo</h2>
                    <span class="text-warning">今週中</span>
                </div>
                <p class="text-xl md:text-3xl font-bold"> <?= $weeklyCompleted ?> / <?= $weeklyTotal ?> 件
                </p>
                <p class="text-sm text-base-content/60">
                    <?= $weekDisplay ?> の進捗
                </p>
            </div>
        </div>


    </section>



    <!-- Todo一覧とルーチン -->
    <section class="grid grid-cols-1 lg:grid-cols-2 gap-6 items-start">

        <!-- 左側：日付Todo・週間Todo -->
        <div class="contents lg:flex lg:flex-col gap-6 lg:col-start-1">
         
        <!-- 今日のTodo一覧 -->
            <div
                class="order-1 card bg-base-100 shadow-sm cursor-pointer hover:shadow-md transition-shadow"
                onclick="location.href='/daily-todo.php'">

                <div class="card-body p-5">

                    <h2 class="card-title">
                        今日やること
                    </h2>

                    <div class="text-sm text-base-content/60">
                        日付指定Todo ・ <?= $todayDisplay ?>
                    </div>

                    <?php if (count($dailyTasks) > 0): ?>
                        <ul class="space-y-3 mt-2">
                            <?php foreach ($dailyTasks as $task): ?>
                                <li
                                    class="flex items-center justify-between gap-3 border-b border-base-300 pb-2 cursor-pointer hover:bg-base-200/50 transition-colors"
                                    data-daily-row
                                    data-completed="<?= (int)$task['is_completed'] ?>"
                                    onclick="if (!event.target.closest('input')) location.href='/daily-todo.php?date=<?= urlencode($today) ?>'">

                                    <div class="flex items-center gap-3">
                                        <input
                                            type="checkbox"
                                            class="checkbox checkbox-primary dashboard-daily-checkbox"
                                            data-task-id="<?= (int)$task['id'] ?>"
                                            onclick="event.stopPropagation()"
                                            <?= $task['is_completed'] ? 'checked' : '' ?>>

                                        <span
                                            class="<?= $task['is_completed'] ? 'line-through text-base-content/50' : '' ?>"
                                            data-task-title>
                                            <?= htmlspecialchars($task['title'], ENT_QUOTES, 'UTF-8') ?>
                                        </span>
                                    </div>

                                    <span
                                        class="badge <?= $task['is_completed'] ? 'badge-success' : 'badge-warning' ?>"
                                        data-task-status>
                                        <?= $task['is_completed'] ? '完　了' : '未完了' ?>
                                    </span>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                    <?php else: ?>
                        <div class="py-8 text-center">
                            <p class="text-base-content/50">
                                まだTodoが登録されていません。
                            </p>
                        </div>
                    <?php endif; ?>

                </div>
            </div>

            <!-- 週間Todo -->
            <section
                class="order-3 card bg-base-100 shadow-sm cursor-pointer hover:shadow-md transition-shadow"
                onclick="location.href='/weekly-todo.php'">

                <div class="card-body p-5">

                    <h2 class="card-title">
                        今週中にやること
                    </h2>

                    <p class="text-sm text-base-content/60">
                        <?= $weekDisplay ?> ・ 期限が決まっていない週間Todo
                    </p>

                    <?php if (count($weeklyTasks) > 0): ?>
                        <ul class="space-y-3 mt-2">
                            <?php foreach ($weeklyTasks as $task): ?>
                                <li class="flex items-center justify-between gap-3 border-b border-base-300 pb-2">

                                    <div class="flex items-center gap-2">
                                        <span class="<?= $task['is_completed'] ? 'line-through text-base-content/50' : '' ?>">
                                            <?= htmlspecialchars($task['title'], ENT_QUOTES, 'UTF-8') ?>
                                        </span>

                                        <?php if ($task['carried_over']): ?>
                                            <span class="badge badge-warning badge-sm">
                                                繰越
                                            </span>
                                        <?php endif; ?>
                                    </div>

                                    <span
                                        class="badge <?= $task['is_completed'] ? 'badge-success' : 'badge-warning' ?>"
                                        data-task-status>
                                        <?= $task['is_completed'] ? '完　了' : '未完了' ?>
                                    </span>

                                </li>
                            <?php endforeach; ?>
                        </ul>
                    <?php else: ?>
                        <div class="py-6 text-center">
                            <p class="text-base-content/50">
                                今週のTodoはありません。
                            </p>
                        </div>
                    <?php endif; ?>

                </div>
            </section>

        </div>

        <!-- ルーチン一覧 -->
        <div
            class="order-2 lg:col-start-2 lg:row-start-1 card bg-base-100 shadow-sm cursor-pointer hover:shadow-md transition-shadow"
            onclick="if (!event.target.closest('input, button, a, label')) location.href='/routine-todo.php'">

            <div class="card-body p-5">

                <h2 class="card-title">
                    今日のルーチン
                </h2>

                <p class="text-sm text-base-content/60">
                    毎日繰り返す作業
                </p>

                <?php if (count($routineTasks) > 0): ?>
                    <ul class="space-y-3 mt-2">
                        <?php foreach ($routineTasks as $task): ?>
                            <li
                                class="flex items-center justify-between gap-3 border-b border-base-300 pb-2"
                                data-routine-row
                                data-completed="<?= (int)$task['is_completed'] ?>"
                                data-weight="<?= (int)$task['weight'] ?>">

                                <div class="flex items-center gap-3">
                                    <input
                                        type="checkbox"
                                        class="checkbox checkbox-primary dashboard-routine-checkbox"
                                        data-task-id="<?= (int)$task['id'] ?>"
                                        <?= $task['is_completed'] ? 'checked' : '' ?>>

                                    <span
                                        class="<?= $task['is_completed'] ? 'line-through text-base-content/50' : '' ?>"
                                        data-task-title>
                                        <?= htmlspecialchars($task['title'], ENT_QUOTES, 'UTF-8') ?>
                                    </span>
                                </div>

                                <div class="flex items-center gap-2">
                                    <span class="badge badge-outline">
                                        <?= (int)$task['weight'] ?> pt
                                    </span>

                                    <span
                                        class="badge <?= $task['is_completed'] ? 'badge-success' : 'badge-warning' ?>"
                                        data-task-status>
                                        <?= $task['is_completed'] ? '完　了' : '未完了' ?>
                                    </span>
                                </div>

                            </li>
                        <?php endforeach; ?>
                    </ul>
                <?php else: ?>
                    <div class="py-8 text-center">
                        <p class="text-base-content/50">
                            ルーチンが登録されていません。
                        </p>
                    </div>
                <?php endif; ?>

            </div>
        </div>

    </section>


</main>

<!-- javascript -->
<script>
    document.querySelectorAll('.dashboard-daily-checkbox').forEach(checkbox => {

        checkbox.addEventListener('change', async () => {

            const taskId = checkbox.dataset.taskId;
            const isCompleted = checkbox.checked ? 1 : 0;

            const formData = new FormData();
            formData.append('ajax_daily_toggle', '1');
            formData.append('task_id', taskId);
            formData.append('is_completed', isCompleted);

            try {
                const response = await fetch('/index.php', {
                    method: 'POST',
                    body: formData
                });

                const result = await response.json();

                if (!response.ok || !result.success) {
                    throw new Error('更新に失敗しました');
                }

                // 対象のTodo行を取得
                const row = checkbox.closest('[data-daily-row]');
                const title = row.querySelector('[data-task-title]');
                const status = row.querySelector('[data-task-status]');

                // 完了状態を更新
                row.dataset.completed = result.is_completed;

                if (result.is_completed === 1) {
                    title.classList.add('line-through', 'text-base-content/50');
                    status.textContent = '完了';
                    status.className = 'badge badge-success';
                } else {
                    title.classList.remove('line-through', 'text-base-content/50');
                    status.textContent = '未完了';
                    status.className = 'badge badge-warning';
                }

                // 進捗件数を再計算
                const rows = [...document.querySelectorAll('[data-daily-row]')];

                const completed = rows.filter(row =>
                    Number(row.dataset.completed) === 1
                ).length;

                document.getElementById('daily-progress').textContent =
                    `${completed} / ${rows.length} 件`;

            } catch (error) {
                // 更新失敗時はチェック状態を元に戻す
                checkbox.checked = !checkbox.checked;

                alert('更新に失敗しました。もう一度試してください。');
                console.error(error);
            }
        });
    });
</script>

<script>
    // 日付TodoのJavaScript
    document.querySelectorAll('.dashboard-daily-checkbox').forEach(checkbox => {
        // 処理
    });
</script>


<script>
    // ルーチンワークのJavaScript
    document.querySelectorAll('.dashboard-routine-checkbox').forEach(checkbox => {

        checkbox.addEventListener('change', async () => {

            const taskId = checkbox.dataset.taskId;
            const isCompleted = checkbox.checked ? 1 : 0;

            const formData = new FormData();
            formData.append('ajax_routine_toggle', '1');
            formData.append('routine_task_id', taskId);
            formData.append('is_completed', isCompleted);

            try {
                const response = await fetch('/index.php', {
                    method: 'POST',
                    body: formData
                });

                const result = await response.json();

                if (!response.ok || !result.success) {
                    throw new Error('更新に失敗しました');
                }

                // 対象のルーチン行を取得
                const row = checkbox.closest('[data-routine-row]');
                const title = row.querySelector('[data-task-title]');
                const status = row.querySelector('[data-task-status]');

                // 完了状態を更新
                row.dataset.completed = result.is_completed;

                if (result.is_completed === 1) {
                    title.classList.add('line-through', 'text-base-content/50');
                    status.textContent = '完　了';
                    status.className = 'badge badge-success';
                } else {
                    title.classList.remove('line-through', 'text-base-content/50');
                    status.textContent = '未完了';
                    status.className = 'badge badge-warning';
                }

                // ポイントと達成率を再計算
                const rows = [...document.querySelectorAll('[data-routine-row]')];

                let totalPoints = 0;
                let completedPoints = 0;

                rows.forEach(row => {
                    const weight = Number(row.dataset.weight);

                    totalPoints += weight;

                    if (Number(row.dataset.completed) === 1) {
                        completedPoints += weight;
                    }
                });

                const rate = totalPoints > 0 ?
                    Math.round((completedPoints / totalPoints) * 100) :
                    0;

                document.getElementById('routine-progress-rate').textContent =
                    `${rate}%`;

                document.getElementById('routine-progress-points').textContent =
                    `${completedPoints} / ${totalPoints} ポイント達成`;

            } catch (error) {
                // 更新失敗時はチェック状態を元に戻す
                checkbox.checked = !checkbox.checked;

                alert('更新に失敗しました。もう一度試してください。');
                console.error(error);
            }
        });
    });
</script>