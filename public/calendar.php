<?php
// データベースに接続
require_once __DIR__ . '/../app/db.php';

// 表示する月を取得（指定がなければ今月）
$selectedMonth = $_GET['month'] ?? date('Y-m');

// 月の形式を確認
$date = DateTime::createFromFormat('!Y-m', $selectedMonth);

if (!$date || $date->format('Y-m') !== $selectedMonth) {
    exit('月の指定が正しくありません。');
}

// 月の開始日と終了日
$startDate = $date->format('Y-m-01');
$endDate = $date->format('Y-m-t');

// カレンダーの開始曜日を取得（月曜日始まり）
// N は月曜日=1、日曜日=7
$firstDay = (int)$date->format('N');

// 月の日数
$daysInMonth = (int)$date->format('t');

// Todoが登録されている日を取得
$sql = "SELECT task_date, COUNT(*) AS task_count
        FROM daily_tasks
        GROUP BY task_date";

$stmt = $pdo->prepare($sql);
$stmt->execute();

$taskCounts = [];

foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
    $taskCounts[$row['task_date']] = $row['task_count'];
}

// 前月・翌月
$previousMonth = (clone $date)->modify('-1 month')->format('Y-m');
$nextMonth = (clone $date)->modify('+1 month')->format('Y-m');

// 共通ヘッダー
require_once __DIR__ . '/../views/header.php';
?>

<!-- カレンダーの中身 -->
<main class="p-6 space-y-6">

    <!-- タイトル -->
    <section>
        <h1 class="text-2xl font-bold">カレンダー</h1>
        <p class="text-base-content/60">Todoを日付ごとに確認できます。</p>
    </section>

    <!-- 月の切り替え -->
    <section class="flex items-center justify-between">

        <a href="?month=<?= $previousMonth ?>"
            class="btn btn-outline btn-sm">
            前月
        </a>

        <h2 class="text-xl font-bold">
            <?= $date->format('Y年n月') ?>
        </h2>

        <a href="?month=<?= $nextMonth ?>"
            class="btn btn-outline btn-sm">
            翌月
        </a>

    </section>

    <!-- カレンダー -->
    <section class="card bg-base-100 shadow-sm">
        <div class="card-body">

            <!-- 曜日 -->
            <div style="display: grid; grid-template-columns: repeat(7, minmax(0, 1fr)); gap: 8px;"
                class="text-center font-bold">

                <?php foreach (['月', '火', '水', '木', '金', '土', '日'] as $index => $day): ?>

                    <div class="py-2 rounded-lg
    <?= $index === 5 ? 'text-[#7895A5]' : '' ?>
    <?= $index === 6 ? 'text-[#B96B61]' : '' ?>">
                        <?= $day ?>
                    </div>

                <?php endforeach; ?>

            </div>


            <!-- 日付 -->
            <div style="display: grid; grid-template-columns: repeat(7, 1fr); gap: 8px;">
                <?php
                // 1日の前に空白を作る
                for ($i = 1; $i < $firstDay; $i++):
                ?>
                    <div></div>
                <?php endfor; ?>

                <?php
                // 1日から月末まで繰り返す
                for ($day = 1; $day <= $daysInMonth; $day++):

                    $currentDate = $date->format('Y-m-') . sprintf('%02d', $day);

                    $taskCount = $taskCounts[$currentDate] ?? 0;
                ?>

                    <a href="/daily-todo.php?date=<?= $currentDate ?>"
                        class="block border rounded-lg p-2 min-h-20 hover:bg-base-200 transition-colors
    <?= $currentDate === date('Y-m-d') ? 'border-2 border-primary bg-primary/10' : 'border-base-300' ?>">
                        <div class="font-bold
    <?= $date->format('Y-m-') === $date->format('Y-m-') && $currentDate === date('Y-m-d') ? 'text-primary' : '' ?>
    <?= (int)(new DateTime($currentDate))->format('N') === 6 ? 'text-[#7895A5]' : '' ?>
    <?= (int)(new DateTime($currentDate))->format('N') === 7 ? 'text-[#B96B61]' : '' ?>">
                            <?= $day ?>
                        </div>
                        <!-- 色分けでタスクの多重度を表示する -->
                        <?php if ($taskCount > 0): ?>
                            <?php
                            if ($taskCount >= 5) {
                                $badgeColor = 'badge-error';
                            } elseif ($taskCount >= 3) {
                                $badgeColor = 'badge-warning';
                            } else {
                                $badgeColor = 'badge-success';
                            }
                            ?>

                            <div class="badge <?= $badgeColor ?> mt-2 px-2 py-2 text-xs whitespace-nowrap">
                                <span class="hidden sm:inline"><?= $taskCount ?>件</span>
                                <span class="sm:hidden"><?= $taskCount ?></span>
                            </div>
                        <?php endif; ?>

                    </a>

                <?php endfor; ?>

            </div>

        </div>
    </section>

</main>

<?php require_once __DIR__ . '/../views/footer.php'; ?>