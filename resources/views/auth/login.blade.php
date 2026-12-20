<x-layouts.app title="Login">
    <div class="mx-auto my-auto w-full max-w-md">
        <div class="rounded-lg border border-gray-200 bg-white p-6 shadow-sm md:p-8">
            <h1 class="mb-6 text-center text-2xl font-bold text-gray-900 md:text-3xl">Login</h1>

            <form action="{{ route('login.submit') }}" method="POST" class="space-y-5">
                @csrf
                <x-form-input name="email" label="Email" type="email" required autofocus />
                <x-form-input name="password" label="Password" type="password" required />

                <div class="flex items-center gap-2">
                    <input type="checkbox" id="remember" name="remember" value="1"
                           class="size-4 rounded border-gray-300 accent-blue-600">
                    <label for="remember" class="text-sm text-gray-700">Remember me</label>
                </div>

                <x-button type="submit" class="w-full">Login</x-button>
            </form>

            <p class="mt-6 text-center text-sm">
                <a href="{{ route('register') }}" class="font-medium text-blue-600 hover:text-blue-800 hover:underline">Don't have an account? Register</a>
            </p>
        </div>
    </div>
</x-layouts.app>
