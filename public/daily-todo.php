<?php

require_once __DIR__ . '/../app/db.php';

// フォームから送信された場合
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // Todoの削除
    if (isset($_POST['delete_id'])) {
        // ↑削除対象のidが届いたか確認
        $id = (int)$_POST['delete_id'];
        // ↑idをint型に変換
        $sql = "DELETE FROM daily_tasks
            WHERE id = :id";
        // ↑指定したidだけを削除
        $stmt = $pdo->prepare($sql);

        $stmt->execute([
            ':id' => $id
        ]);
        // 同じ日付の画面に戻る
        header('Location: /daily-todo.php?date=' . urlencode($_POST['selected_date']));
        exit;
    }

    // Todoの完了状態を更新
    if (isset($_POST['toggle_id'])) {

        $id = (int)$_POST['toggle_id']; #更新するtodoのid
        $isCompleted = (int)$_POST['is_completed']; #完了状態=in_completed

        $sql = "UPDATE daily_tasks #データベースの既存データを更新
            SET is_completed = :is_completed
            WHERE id = :id";

        $stmt = $pdo->prepare($sql);

        $stmt->execute([
            ':is_completed' => $isCompleted,
            ':id' => $id
        ]);
        # 更新後、同じ日付の画面に戻る
        header('Location: /daily-todo.php?date=' . urlencode($_POST['selected_date']));
        exit;
    }

    $title = trim($_POST['title'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $taskDate = $_POST['task_date'] ?? '';

    if ($title !== '' && $taskDate !== '') {

        // Todo登録
        $sql = "INSERT INTO daily_tasks
                (title, description, task_date)
                VALUES (:title, :description, :task_date)";

        $stmt = $pdo->prepare($sql);

        $stmt->execute([
            ':title' => $title,
            ':description' => $description,
            ':task_date' => $taskDate
        ]);

        // 登録後にリダイレクト
        header('Location: /daily-todo.php?date=' . urlencode($taskDate));
        exit;
    }
}

// 表示する日付
$selectedDate = $_GET['date'] ?? date('Y-m-d');

// Todo一覧を取得
$sql = "SELECT * FROM daily_tasks
        WHERE task_date = :task_date
        ORDER BY is_completed ASC,id DESC";

$stmt = $pdo->prepare($sql);

$stmt->execute([
    ':task_date' => $selectedDate
]);

$tasks = $stmt->fetchAll(PDO::FETCH_ASSOC);

// HTMLを読み込む
require_once __DIR__ . '/../views/header.php';
?>

<main class="p-6 space-y-6">

    <section>
        <h1 class="text-2xl font-bold">日付指定Todo</h1>
        <p class="text-base-content/60 mt-1">
            日付ごとにやることを管理しましょう。
        </p>
    </section>

    <!-- 日付選択 -->
    <section class="card bg-base-100 shadow-sm">
        <div class="card-body">
            <h2 class="card-title">日付を選択</h2>

            <form method="GET" action="">
                <input
                    type="date"
                    name="date"
                    value="<?= htmlspecialchars($selectedDate, ENT_QUOTES, 'UTF-8') ?>"
                    class="input input-bordered w-full max-w-xs"
                    onchange="this.form.submit()">
            </form>
        </div>
    </section>

    <!-- Todo一覧 -->
    <section class="card bg-base-100 shadow-sm">
        <div class="card-body">

            <div class="flex justify-between items-center">
                <h2 class="card-title">Todo一覧</h2>

                <button
                    type="button"
                    class="btn btn-primary"
                    onclick="document.getElementById('todo_modal').showModal()">
                    ＋ Todoを追加
                </button>
            </div>

            <div class="space-y-3">

                <?php if (empty($tasks)): ?>

                    <p class="py-12 text-center text-base-content/50">
                        Todoはまだ登録されていません。
                    </p>

                <?php else: ?>

                    <?php foreach ($tasks as $task): ?>

                        <div class="flex items-center gap-4 p-4 rounded-xl border border-base-300 bg-base-100 shadow-sm mb-3">
                            <!-- チェックボックスをフォームにする -->
                            <form method="post" action="">
                                <!-- todoのidを送信する -->
                                <input type="hidden"
                                    name="toggle_id"
                                    value="<?= (int)$task['id'] ?>">
                                <input
                                    type="hidden"
                                    name="is_completed"
                                    value="<?= $task['is_completed'] ? 0 : 1 ?>">
                                <!--↑↑三項演算子、、条件？正しい場合：間違ってる場合  -->
                                <input
                                    type="hidden"
                                    name="selected_date"
                                    value="<?= htmlspecialchars($selectedDate, ENT_QUOTES, 'UTF-8') ?>">
                                <!-- ↑↑現在の日付を更新 -->
                                <!-- チェックボックス本体 -->
                                <input
                                    type="checkbox"
                                    class="checkbox checkbox-primary"
                                    <?= $task['is_completed'] ? 'checked' : '' ?>
                                    onchange="this.form.submit()">
                                <!-- ↑↑チェックを入れたり外したりすると、フォームが自動で送信される -->

                            </form>

                            <div class=" flex-1">
                                <p class="font-medium">
                                    <?= htmlspecialchars($task['title'], ENT_QUOTES, 'UTF-8') ?>
                                </p>

                                <p class="text-sm text-base-content/60">
                                    <?= htmlspecialchars($task['description'] ?? '', ENT_QUOTES, 'UTF-8') ?>
                                </p>
                            </div>
                            <button
                                type="button"
                                class="btn btn-error btn-sm"
                                onclick="document.getElementById('delete_modal_<?= (int)$task['id'] ?>').showModal()">
                                削除
                            </button>

                        </div>
                        <dialog id="delete_modal_<?= (int)$task['id'] ?>" class="modal">
                            <div class="modal-box">
                                <h3 class="font-bold text-lg">Todoの削除</h3>

                                <p class="py-4">
                                    このTodoを削除してもよろしいですか？
                                </p>

                                <form method="POST" action="">
                                    <input type="hidden"
                                        name="delete_id"
                                        value="<?= (int)$task['id'] ?>">

                                    <input type="hidden"
                                        name="selected_date"
                                        value="<?= htmlspecialchars($selectedDate, ENT_QUOTES, 'UTF-8') ?>">

                                    <div class="modal-action">
                                        <button
                                            type="button"
                                            class="btn"
                                            onclick="document.getElementById('delete_modal_<?= (int)$task['id'] ?>').close()">
                                            キャンセル
                                        </button>

                                        <button type="submit" class="btn btn-error">
                                            削除する
                                        </button>
                                    </div>
                                </form>
                            </div>
                        </dialog>
                    <?php endforeach; ?>

                <?php endif; ?>

            </div>
        </div>
    </section>

</main>

<!-- Todo追加モーダル -->
<dialog id="todo_modal" class="modal">
    <div class="modal-box">

        <h3 class="font-bold text-lg">Todoを追加</h3>

        <form method="POST" action="" class="space-y-4 mt-4">

            <div>
                <label class="label">Todoのタイトル</label>
                <input
                    type="text"
                    name="title"
                    class="input input-bordered w-full"
                    required>
            </div>

            <div>
                <label class="label">詳細・メモ</label>
                <textarea
                    name="description"
                    class="textarea textarea-bordered w-full"></textarea>
            </div>

            <div>
                <label class="label">日付</label>
                <input
                    type="date"
                    name="task_date"
                    value="<?= htmlspecialchars($selectedDate, ENT_QUOTES, 'UTF-8') ?>"
                    class="input input-bordered w-full"
                    required>
            </div>

            <div class="modal-action">

                <button
                    type="button"
                    class="btn"
                    onclick="document.getElementById('todo_modal').close()">
                    キャンセル
                </button>

                <button type="submit" class="btn btn-primary">
                    登録する
                </button>

            </div>

        </form>
    </div>
</dialog>

<?php
require_once __DIR__ . '/../views/footer.php';
?>