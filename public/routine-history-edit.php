<?php
require_once __DIR__ . '/../app/db.php';

// URLからIDと日付を取得
$id = (int)($_GET['id'] ?? 0);
$selectedDate = $_GET['date'] ?? '';

// 日付形式を確認
$date = DateTime::createFromFormat('Y-m-d', $selectedDate);

if (
    $id <= 0 ||
    !$date ||
    $date->format('Y-m-d') !== $selectedDate
) {
    exit('指定内容が正しくありません。');
}

// 指定した日の履歴を取得
$sql = "SELECT
            routine_task_id,
            task_date,
            weight,
            is_completed
        FROM routine_task_history
        WHERE routine_task_id = :id
        AND task_date = :task_date";

$stmt = $pdo->prepare($sql);

$stmt->execute([
    ':id' => $id,
    ':task_date' => $selectedDate
]);

$history = $stmt->fetch();

// 履歴が存在しない場合
if (!$history) {
    exit('履歴が見つかりません。');
}

// 履歴更新処理
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_history'])) {

    $isCompleted = (int)$_POST['is_completed'];
    $weight = (int)$_POST['weight'];

    // 入力値の確認
    if (
        !in_array($isCompleted, [0, 1], true) ||
        $weight < 1 ||
        $weight > 7
    ) {
        exit('入力内容が正しくありません。');
    }

    // 履歴だけを更新
    $sql = "UPDATE routine_task_history
            SET is_completed = :is_completed,
                weight = :weight
            WHERE routine_task_id = :id
            AND task_date = :task_date";

    $stmt = $pdo->prepare($sql);

    $stmt->execute([
        ':is_completed' => $isCompleted,
        ':weight' => $weight,
        ':id' => $id,
        ':task_date' => $selectedDate
    ]);

    // 更新後、元の日付の履歴画面へ戻る
    header('Location: routine-history.php?date=' . urlencode($selectedDate));
    exit;
}

// 共通ヘッダー
require_once __DIR__ . '/../views/header.php';
?>

<main class="p-6 space-y-6">

    <section>
        <h1 class="text-2xl font-bold">
            ルーチン履歴の編集
        </h1>
        <p class="text-base-content/60">
            <?= htmlspecialchars($selectedDate, ENT_QUOTES, 'UTF-8') ?>
        </p>
    </section>

    <section class="card bg-base-100 shadow-sm">
        <div class="card-body">

            <form method="POST" class="space-y-4">

                <!-- 完了状態 -->
                <div>
                    <label class="label">
                        <span class="label-text">完了状態</span>
                    </label>

                    <select name="is_completed" class="select select-bordered w-full">
                        <option value="0" <?= !$history['is_completed'] ? 'selected' : '' ?>>
                            未完了
                        </option>

                        <option value="1" <?= $history['is_completed'] ? 'selected' : '' ?>>
                            完了
                        </option>
                    </select>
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
                                <?= (int)$history['weight'] === $i ? 'selected' : '' ?>>
                                <?= $i ?> pt
                            </option>
                        <?php endfor; ?>
                    </select>
                </div>

                <div class="flex gap-2">
                    <button
                        type="submit"
                        name="update_history"
                        class="btn btn-primary">
                        保存する
                    </button>

                    <a
                        href="routine-history.php?date=<?= htmlspecialchars($selectedDate, ENT_QUOTES, 'UTF-8') ?>"
                        class="btn btn-ghost">
                        戻る
                    </a>
                </div>

            </form>

        </div>
    </section>

</main>

<?php require_once __DIR__ . '/../views/footer.php'; ?>