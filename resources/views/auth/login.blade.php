<x-layouts.app title="Login">
    <h1>Login</h1>

    <form action="{{ route('login.submit') }}" method="POST">
        @csrf
        <x-form-input name="email" label="Email" type="email" required autofocus />
        <x-form-input name="password" label="Password" type="password" required />

        <div class="form-group checkbox">
            <input type="checkbox" id="remember" name="remember" value="1">
            <label for="remember">Remember me</label>
        </div>

        <button type="submit" class="btn">Login</button>
        <a href="{{ route('register') }}">Don't have an account? Register</a>
    </form>
</x-layouts.app>
