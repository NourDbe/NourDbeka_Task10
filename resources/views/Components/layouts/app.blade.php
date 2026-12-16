<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>{{ $title ?? config('app.name', 'Lamma') }}</title>

    <style>
        body {
            font-family: Arial, sans-serif;
            margin: 0;
            background: #f5f7fb;
            color: #202938;
        }

        nav {
            background: #172554;
            color: white;
            padding: 16px 5%;
        }

        nav a {
            color: white;
            text-decoration: none;
            margin-left: 18px;
        }

        main {
            max-width: 1200px;
            margin: 30px auto;
            padding: 0 20px;
        }

        .page-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 20px;
            margin-bottom: 25px;
        }

        .event-card, .stat-card, .empty-state {
            background: white;
            padding: 20px;
            border-radius: 10px;
            margin-bottom: 15px;
        }

        .badge {
            display: inline-block;
            padding: 5px 10px;
            border-radius: 5px;
        }

        .badge-success { background: #dcfce7; color: #166534; }
        .badge-warning { background: #fef3c7; color: #92400e; }
        .badge-danger { background: #fee2e2; color: #991b1b; }
        .badge-secondary { background: #e5e7eb; color: #374151; }

        footer {
            text-align: center;
            padding: 20px;
            color: #64748b;
        }
    </style>
</head>
<body>

    <nav>
        <a href="{{ url('/') }}">Lamma</a>
        <a href="{{ route('events.index') }}">الفعاليات</a>
        <a href="{{ route('communities.index') }}">المجتمعات</a>

        @auth
    <span>مرحباً، {{ auth()->user()->name }}</span>
@else
    <span>أهلاً بك في لمّة</span>
@endauth
    </nav>

    <main>
    <header class="page-header">
        <h1>{{ $title ?? config('app.name', 'Lamma') }}</h1>

        <div class="page-header-actions">
            {{ $actions ?? '' }}
        </div>
    </header>

    {{ $slot }}
</main>

    <footer>
        Lamma &copy; {{ date('Y') }}
    </footer>

</body>
</html>
