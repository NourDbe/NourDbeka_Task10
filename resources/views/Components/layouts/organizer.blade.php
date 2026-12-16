<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>{{ $title ?? 'لوحة المنظّم - Lamma' }}</title>

    <style>
        body {
            font-family: Arial, sans-serif;
            margin: 0;
            background: #f1f5f9;
            color: #1e293b;
        }

        .organizer-nav {
            background: #172554;
            color: white;
            padding: 18px 5%;
        }

        .organizer-nav a {
            color: white;
            margin-left: 20px;
            text-decoration: none;
        }

        .organizer-container {
            max-width: 1200px;
            margin: 30px auto;
            padding: 0 20px;
        }

        .organizer-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 20px;
            margin-bottom: 25px;
        }

        .organizer-content {
            background: white;
            padding: 25px;
            border-radius: 12px;
        }
    </style>
</head>
<body>

    <nav class="organizer-nav">
        <a href="{{ url('/') }}">Lamma</a>
        <a href="{{ route('events.index') }}">الفعاليات</a>
        <span>لوحة المنظّم</span>
    </nav>

    <main class="organizer-container">
        <header class="organizer-header">
            <h1>{{ $title ?? 'لوحة المنظّم' }}</h1>

            <div>
                {{ $actions ?? '' }}
            </div>
        </header>

        <section class="organizer-content">
            {{ $slot }}
        </section>
    </main>

</body>
</html>
