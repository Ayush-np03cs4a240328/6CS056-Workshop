<x-layouts.app title="Login">
    <h1>Login</h1>

    <form action="{{ route('login') }}" method="POST" class="form-card">
        @csrf

        <x-form-input name="email" label="Email" type="email" />
        <x-form-input name="password" label="Password" type="password" />

        <div class="form-group checkbox">
            <input type="checkbox" id="remember" name="remember" value="1">
            <label for="remember">Remember</label>
        </div>

        <button type="submit" class="btn">Login</button>
        <a href="{{ route('register') }}" class="btn btn-secondary">Create an account</a>
    </form>
</x-layouts.app>