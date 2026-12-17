<x-layouts.app>
    <x-slot:title>تسجيل الدخول - لمّة</x-slot:title>

    <section class="container">
        <x-page-header
            title="أهلاً بعودتك"
            description="سجّل دخولك لمتابعة مجتمعاتك وفعالياتك."
        />

        <form method="POST" action="{{ route('login.store') }}">
            @csrf

            <div>
                <label for="email">البريد الإلكتروني</label>
                <input
                    id="email"
                    type="email"
                    name="email"
                    value="{{ old('email') }}"
                    required
                    autofocus
                >
                @error('email')
                    <p>{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="password">كلمة المرور</label>
                <input
                    id="password"
                    type="password"
                    name="password"
                    required
                >
                @error('password')
                    <p>{{ $message }}</p>
                @enderror
            </div>

            <label>
                <input type="checkbox" name="remember" value="1">
                تذكرني
            </label>

            <button type="submit">تسجيل الدخول</button>
        </form>
    </section>
</x-layouts.app>
