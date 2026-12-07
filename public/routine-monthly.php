<?php
require_once __DIR__ . '/../app/db.php';

// Pythonから分析結果を取得
$pythonUrl = 'http://python:5000/analysis';

$pythonResponse = @file_get_contents($pythonUrl);

$pythonAnalysis = [];

if ($pythonResponse !== false) {
    $pythonAnalysis = json_decode(
        $pythonResponse,
        true
    ) ?? [];
}

// 選択された月を取得
$selectedMonth = $_GET['month'] ?? date('Y-m');

// 月の形式を確認
$date = DateTime::createFromFormat('!Y-m', $selectedMonth);

if (
    !$date ||
    $date->format('Y-m') !== $selectedMonth
) {
    exit('月の指定が正しくありません。');
}

// 月の開始日と終了日
$startDate = $date->format('Y-m-01');
$endDate = $date->format('Y-m-t');

// 月全体の実績を集計
$sql = "SELECT
            COUNT(*) AS total_count,
            SUM(CASE WHEN is_completed = TRUE THEN 1 ELSE 0 END) AS completed_count,
            COALESCE(SUM(weight), 0) AS total_weight,
            COALESCE(SUM(CASE WHEN is_completed = TRUE THEN weight ELSE 0 END), 0) AS completed_weight,
            COUNT(DISTINCT task_date) AS recorded_days
        FROM routine_task_history
        WHERE task_date BETWEEN :start_date AND :end_date";

$stmt = $pdo->prepare($sql);

$stmt->execute([
    ':start_date' => $startDate,
    ':end_date' => $endDate
]);

$monthlySummary = $stmt->fetch();

// 達成率を計算
$achievementRate = 0;

// 日ごとの実績を取得
$sql = "SELECT
            task_date,
            SUM(weight) AS total_weight,
            SUM(
                CASE
                    WHEN is_completed = TRUE THEN weight
                    ELSE 0
                END
            ) AS completed_weight
        FROM routine_task_history
        WHERE task_date BETWEEN :start_date AND :end_date
        GROUP BY task_date
        ORDER BY task_date ASC";

$stmt = $pdo->prepare($sql);

$stmt->execute([
    ':start_date' => $startDate,
    ':end_date' => $endDate
]);

$dailyStats = $stmt->fetchAll();

// 日別データを日付ごとに整理
$dailyStatsByDate = [];

foreach ($dailyStats as $day) {
    $dailyStatsByDate[$day['task_date']] = $day;
}

// 月の全日付分のデータを作成
$dailyChartData = [];

$currentDate = new DateTime($startDate);
$lastDate = new DateTime($endDate);

while ($currentDate <= $lastDate) {

    $dateKey = $currentDate->format('Y-m-d');

    if (isset($dailyStatsByDate[$dateKey])) {

        $day = $dailyStatsByDate[$dateKey];

        $rate = 0;

        if ($day['total_weight'] > 0) {
            $rate = round(
                ($day['completed_weight'] / $day['total_weight']) * 100
            );
        }
    } else {
        // 履歴がない日は null
        $rate = null;
    }

    $dailyChartData[] = [
        'date' => $dateKey,
        'achievement_rate' => $rate
    ];

    $currentDate->modify('+1 day');
}

unset($day);

if ($monthlySummary['total_weight'] > 0) {
    $achievementRate = round(
        ($monthlySummary['completed_weight'] / $monthlySummary['total_weight']) * 100
    );
}

// 共通ヘッダー
require_once __DIR__ . '/../views/header.php';
?>

<!-- Chart.jsをインターネット経由で読み込む -->
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

<main class="p-6 space-y-6">

    <section>
        <h1 class="text-2xl font-bold">
            ルーチンワーク月別分析
        </h1>
        <p class="text-base-content/60">
            毎日の取り組みを月単位で振り返ろう
        </p>
    </section>

    <!-- 月の選択 -->
    <section class="card bg-base-100 shadow-sm">
        <div class="card-body">

            <h2 class="card-title">
                集計する月
            </h2>

            <form method="GET" class="flex gap-2">

                <input
                    type="month"
                    name="month"
                    class="input input-bordered flex-1"
                    value="<?= htmlspecialchars($selectedMonth, ENT_QUOTES, 'UTF-8') ?>">

                <button type="submit" class="btn btn-primary">
                    表示
                </button>

            </form>

        </div>
    </section>

    <!-- 月間集計結果 -->
    <section class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4">

        <!-- 達成率 -->
        <div class="card bg-base-100 shadow-sm">
            <div class="card-body">
                <h2 class="text-sm text-base-content/60">
                    月間達成率
                </h2>
                <p class="text-3xl font-bold">
                    <?= $achievementRate ?>%
                </p>
                <progress
                    class="progress progress-primary w-full"
                    value="<?= $achievementRate ?>"
                    max="100">
                </progress>
            </div>
        </div>

        <!-- 完了タスク数 -->
        <div class="card bg-base-100 shadow-sm">
            <div class="card-body">
                <h2 class="text-sm text-base-content/60">
                    完了タスク数
                </h2>
                <p class="text-3xl font-bold">
                    <?= (int)$monthlySummary['completed_count'] ?>
                    <span class="text-base font-normal">件</span>
                </p>
            </div>
        </div>

        <!-- 獲得ポイント -->
        <div class="card bg-base-100 shadow-sm">
            <div class="card-body">
                <h2 class="text-sm text-base-content/60">
                    獲得ポイント
                </h2>
                <p class="text-3xl font-bold">
                    <?= (int)$monthlySummary['completed_weight'] ?>
                    <span class="text-base font-normal">pt</span>
                </p>
            </div>
        </div>

        <!-- 記録日数 -->
        <div class="card bg-base-100 shadow-sm">
            <div class="card-body">
                <h2 class="text-sm text-base-content/60">
                    記録日数
                </h2>
                <p class="text-3xl font-bold">
                    <?= (int)$monthlySummary['recorded_days'] ?>
                    <span class="text-base font-normal">日</span>
                </p>
            </div>
        </div>

    </section>

    <!-- 日別達成率グラフ -->
    <section class="card bg-base-100 shadow-sm">
        <div class="card-body">

            <h2 class="card-title">
                日別達成率
            </h2>

            <!-- 表示切り替え -->
            <div class="flex flex-wrap items-center gap-3">

                <!-- 月全体表示・週ごと表示 -->
                <div class="flex items-center gap-2">

                    <button
                        type="button"
                        id="monthlyViewButton"
                        class="btn btn-primary btn-sm">
                        月全体
                    </button>

                    <button
                        type="button"
                        id="weeklyViewButton"
                        class="btn btn-outline btn-sm">
                        週ごと
                    </button>

                </div>

                <!-- 週の切り替え -->
                <div id="weekNavigation"
                    class="hidden items-center gap-4">

                    <button
                        type="button"
                        id="previousWeekButton"
                        class="btn btn-outline btn-sm">
                        前の週
                    </button>

                    <span id="weekLabel"
                        class="font-bold text-center whitespace-nowrap px-4">
                        第1週
                    </span>

                    <button
                        type="button"
                        id="nextWeekButton"
                        class="btn btn-outline btn-sm">
                        次の週
                    </button>

                </div>

            </div>

            <p class="text-sm text-base-content/60">
                1日ごとのルーチンワーク達成率の推移
            </p>

            <!-- 横方向にはみ出した部分をスクロール可能にする -->
            <div class="w-full overflow-x-auto">
                <div
                    id="chartContainer"
                    style="height: 320px; min-width: 900px;">
                    <canvas id="dailyAchievementChart"></canvas>
                </div>
            </div>

        </div>
    </section>


    <!-- Pythonによる分析結果 -->
    <section class="grid grid-cols-1 md:grid-cols-2 gap-4">

        <!-- 年間達成率 -->
        <div class="card bg-base-100 shadow-sm">
            <div class="card-body">
                <h2 class="card-title">年間達成率</h2>

                <?php if (!empty($pythonAnalysis['yearly'])): ?>
                    <?php foreach ($pythonAnalysis['yearly'] as $year): ?>
                        <div class="flex justify-between items-center">
                            <span><?= htmlspecialchars($year['year'], ENT_QUOTES, 'UTF-8') ?>年</span>
                            <span class="text-2xl font-bold">
                                <?= (int)$year['rate'] ?>%
                            </span>
                        </div>

                        <progress
                            class="progress progress-primary w-full"
                            value="<?= (int)$year['rate'] ?>"
                            max="100">
                        </progress>
                    <?php endforeach; ?>
                <?php else: ?>
                    <p class="text-base-content/60">分析データがありません。</p>
                <?php endif; ?>
            </div>
        </div>

        <!-- 月別達成率 -->
        <div class="card bg-base-100 shadow-sm">
            <div class="card-body">
                <h2 class="card-title">月別達成率</h2>

                <?php if (!empty($pythonAnalysis['monthly'])): ?>
                    <?php foreach ($pythonAnalysis['monthly'] as $month): ?>
                        <div class="flex justify-between items-center">
                            <span>
                                <?= htmlspecialchars($month['period'], ENT_QUOTES, 'UTF-8') ?>
                            </span>
                            <span class="font-bold">
                                <?= (int)$month['rate'] ?>%
                            </span>
                        </div>

                        <progress
                            class="progress progress-primary w-full"
                            value="<?= (int)$month['rate'] ?>"
                            max="100">
                        </progress>
                    <?php endforeach; ?>
                <?php else: ?>
                    <p class="text-base-content/60">分析データがありません。</p>
                <?php endif; ?>
            </div>
        </div>

    </section>

    <!-- 項目別達成率 -->
    <section class="card bg-base-100 shadow-sm">
        <div class="card-body">
            <h2 class="card-title">項目別達成率</h2>

            <?php if (!empty($pythonAnalysis['items'])): ?>
                <?php foreach ($pythonAnalysis['items'] as $item): ?>
                    <div class="space-y-1">
                        <div class="flex justify-between items-center">
                            <span>
                                <?= htmlspecialchars($item['title'], ENT_QUOTES, 'UTF-8') ?>
                            </span>
                            <span class="font-bold">
                                <?= (int)$item['rate'] ?>%
                            </span>
                        </div>

                        <progress
                            class="progress progress-primary w-full"
                            value="<?= (int)$item['rate'] ?>"
                            max="100">
                        </progress>

                        <p class="text-xs text-base-content/60">
                            <?= (int)$item['completed'] ?> / <?= (int)$item['total'] ?> pt
                        </p>
                    </div>
                <?php endforeach; ?>
            <?php else: ?>
                <p class="text-base-content/60">分析データがありません。</p>
            <?php endif; ?>
        </div>
    </section>


    <!-- Chart.jsを使用してグラフ作成 -->
    <script>
        // PHPから日別データを受け取る
        const dailyChartData = <?= json_encode(
                                    $dailyChartData,
                                    JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT
                                ) ?>;

        // 横軸：月の全日付
        const labels = dailyChartData.map(day => day.date);

        // 縦軸：達成率（履歴なしはnull）
        const achievementRates = dailyChartData.map(
            day => day.achievement_rate === null ?
            null :
            Number(day.achievement_rate)
        );

        // 曜日に応じて棒グラフの色を設定
        const barColors = dailyChartData.map(day => {
            const date = new Date(day.date + 'T00:00:00');
            const dayOfWeek = date.getDay();

            if (dayOfWeek === 0) {
                return '#E57373'; // 日曜日：赤
            }

            if (dayOfWeek === 6) {
                return '#66BB6A'; // 土曜日：緑
            }

            return '#3984C6'; // 平日：青
        });

        // グラフを描画
        const ctx = document.getElementById('dailyAchievementChart');

        // グラフの表示領域を取得
        const chartContainer = document.getElementById('chartContainer');

        // 現在の表示モード
        let currentView = 'monthly';

        let currentWeek = 1;

        // 月の週数を計算
        const firstDate = new Date(dailyChartData[0].date + 'T00:00:00');
        const lastDate = new Date(
            dailyChartData[dailyChartData.length - 1].date + 'T00:00:00'
        );

        // 月初が何曜日か（日曜=0、月曜=1）
        const firstDay = firstDate.getDay();

        // 月曜日始まりに調整
        const offset = firstDay === 0 ? 6 : firstDay - 1;

        // 月の週数を計算
        const totalWeeks = Math.ceil(
            (dailyChartData.length + offset) / 7
        );

        // 指定した週のデータを取得する
        function getWeeklyData(weekNumber) {

            const data = [...dailyChartData];

            // 月初の曜日を取得
            const firstDate = new Date(data[0].date + 'T00:00:00');
            const firstDay = firstDate.getDay();

            // 月曜日始まりに調整
            const offset = firstDay === 0 ? 6 : firstDay - 1;

            // その週の開始位置
            const startIndex = (weekNumber - 1) * 7 - offset;

            // 必ず7日分のデータを作る
            return Array.from({
                length: 7
            }, (_, i) => {

                const dataIndex = startIndex + i;

                // 月の範囲外なら空欄
                if (dataIndex < 0 || dataIndex >= data.length) {
                    return null;
                }

                return data[dataIndex];
            });
        }

        // 切り替えボタンを取得
        const monthlyViewButton =
            document.getElementById('monthlyViewButton');

        // 週切り替え用の要素を取得
        const weekNavigation =
            document.getElementById('weekNavigation');

        const weekLabel =
            document.getElementById('weekLabel');

        const previousWeekButton =
            document.getElementById('previousWeekButton');

        const nextWeekButton =
            document.getElementById('nextWeekButton');

        const weeklyViewButton =
            document.getElementById('weeklyViewButton');


        // グラフ
        const achievementChart = new Chart(ctx, {
            // グラフの種類
            type: 'bar',
            // グラフに表示するデータ
            data: {
                labels: labels,

                datasets: [{
                    label: '達成率（%）',
                    data: achievementRates,
                    backgroundColor: barColors,
                    borderWidth: 1,
                    barPercentage: 0.7,
                    categoryPercentage: 0.8
                }]
            },

            // グラフの表示設定
            options: {
                responsive: true,
                maintainAspectRatio: false,

                scales: {
                    x: {
                        ticks: {
                            autoSkip: true,
                            maxTicksLimit: 15
                        }
                    },

                    y: {
                        min: 0,
                        max: 100,
                        ticks: {
                            stepSize: 20,
                            callback: value => value + '%'
                        }
                    }
                },

                plugins: {
                    tooltip: {
                        callbacks: {
                            label: function(context) {
                                if (context.raw === null) {
                                    return '履歴なし';
                                }

                                return '達成率：' + context.raw + '%';
                            }
                        }
                    }
                }
            }
        });

        // グラフの表示データを更新する関数
        function updateChart(data) {

            // 横軸の日付
            achievementChart.data.labels = data.map(day => {

                // 空欄の場合
                if (day === null) {
                    return '';
                }

                const date = new Date(day.date + 'T00:00:00');

                return `${date.getMonth() + 1}/${date.getDate()}`;
            });

            // 縦軸の達成率
            achievementChart.data.datasets[0].data =
                data.map(day => {
                    return day === null ? null : day.achievement_rate;
                });

            // 曜日に応じて色を設定
            achievementChart.data.datasets[0].backgroundColor =
                data.map(day => {

                    // 空欄の場合は透明
                    if (day === null) {
                        return 'transparent';
                    }

                    const date = new Date(day.date + 'T00:00:00');
                    const dayOfWeek = date.getDay();

                    if (dayOfWeek === 0) {
                        return '#E57373'; // 日曜日
                    }

                    if (dayOfWeek === 6) {
                        return '#66BB6A'; // 土曜日
                    }

                    return '#3984C6'; // 平日
                });

            // グラフを再描画
            achievementChart.update();
        }

        // 選択した週のグラフを表示
        function updateWeeklyChart() {

            // 選択中の週のデータを取得
            const weeklyData = getWeeklyData(currentWeek);

            // グラフを更新
            updateChart(weeklyData);

            // 週番号を表示
            weekLabel.textContent = `第${currentWeek}週`;

            // 前週・次週ボタンの有効・無効を設定
            previousWeekButton.disabled = currentWeek === 1;
            nextWeekButton.disabled = currentWeek === totalWeeks;
        }

        // 前の週へ
        previousWeekButton.addEventListener('click', () => {

            if (currentWeek > 1) {
                currentWeek--;
                updateWeeklyChart();
            }
        });

        // 次の週へ
        nextWeekButton.addEventListener('click', () => {

            if (currentWeek < totalWeeks) {
                currentWeek++;
                updateWeeklyChart();
            }
        });

        // 月全体表示に切り替え
        monthlyViewButton.addEventListener('click', () => {

            currentView = 'monthly';

            chartContainer.style.minWidth = '900px';

            weekNavigation.classList.add('hidden');

            monthlyViewButton.classList.add('btn-primary');
            monthlyViewButton.classList.remove('btn-outline');

            weeklyViewButton.classList.remove('btn-primary');
            weeklyViewButton.classList.add('btn-outline');

            updateChart(dailyChartData);
        });

        // 週ごと表示に切り替え
        weeklyViewButton.addEventListener('click', () => {

            currentView = 'weekly';
            currentWeek = 1;

            chartContainer.style.minWidth = '500px';

            weekNavigation.classList.remove('hidden');
            weekNavigation.classList.add('flex');

            weeklyViewButton.classList.add('btn-primary');
            weeklyViewButton.classList.remove('btn-outline');

            monthlyViewButton.classList.remove('btn-primary');
            monthlyViewButton.classList.add('btn-outline');

            updateWeeklyChart();
        });
    </script>

</main>

<?php require_once __DIR__ . '/../views/footer.php'; ?>