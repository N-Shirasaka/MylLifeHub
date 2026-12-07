<!DOCTYPE html>
<html lang="ja">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Life Hub</title>
    <link href="/assets/css/app.css" rel="stylesheet">
</head>

<body class="bg-base-200 min-h-screen">
    <!-- 上部ヘッダー -->
    <header class="navbar shadow-md px-6"
        style="background-color: #665343; color: #E8DED0;">
        <div class="flex-1">
            <a href="/" class="text-xl font-bold"
                style="color: #F4EFE5;">
                My Life Hub
            </a>
        </div>
        <div>
            <span class="text-sm">
                Personal Dashboard
            </span>
        </div>
    </header>
    <!-- メインレイアウト -->
    <div class="flex min-h-screen">
        <!-- サイドバー -->
        <aside class="hidden md:block w-60 shadow-md p-4 shrink-0"
            style="background-color: #665343; color: #E8DED0;">
            <p class="text-xs font-bold mb-4"
                style="color: #D1C4B3;">
                MENU
            </p>
            <ul class="menu w-full gap-2">

                <li>
                    <a href="/" class="active sidebar-link">
                        <span>⌂</span>
                        ダッシュボード
                    </a>
                </li>

                <li>
                    <a href="/daily-todo.php"
                        class="sidebar-link">
                        <span>☑</span>
                        日付指定Todo
                    </a>
                </li>
                <li>
                    <a href="/routine-todo.php" class="sidebar-link">
                        <span>↻</span>
                        ルーチンワーク
                    </a>
                </li>

                <li>
                    <a href="/routine-monthly.php" class="sidebar-link">
                        <span>▥</span>
                        ルーチン分析
                    </a>
                </li>

                <li>
                    <a href="/weekly-todo.php" class="sidebar-link">
                        <span>▤</span>
                        週間Todo
                    </a>
                </li>

                <li>
                    <a href="/calendar.php" class="sidebar-link">
                        <span>▦</span>
                        カレンダー
                    </a>
                </li>

            </ul>
        </aside>


        <!-- コンテンツ領域 -->
        <div class="flex-1 min-w-0">
            <!-- スマホ用メニュー -->
            <nav class="md:hidden border-b p-2"
                style="background-color: #665343; color: #E8DED0;">
                <ul class="menu menu-horizontal flex-nowrap overflow-x-auto w-full">
                    <li><a href="/" class="sidebar-link">ホーム</a></li>
                    <li><a href="/daily-todo.php" class="sidebar-link">日付Todo</a></li>
                    <li><a href="/weekly-todo.php" class="sidebar-link">週間Todo</a></li>
                    <li><a href="/routine-todo.php" class="sidebar-link">ルーチン</a></li>
                    <li><a href="/routine-monthly.php" class="sidebar-link">ルーチン分析</a></li>
                    <li><a href="/calendar.php" class="sidebar-link">カレンダー</a></li>
                </ul>
            </nav>