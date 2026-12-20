<x-layouts.app title="Register">
    <div class="mx-auto my-auto w-full max-w-md">
        <div class="rounded-lg border border-gray-200 bg-white p-6 shadow-sm md:p-8">
            <h1 class="mb-6 text-center text-2xl font-bold text-gray-900 md:text-3xl">Register</h1>

            <form action="{{ route('register.submit') }}" method="POST" class="space-y-5">
                @csrf
                <x-form-input name="name" label="Name" required autofocus />
                <x-form-input name="email" label="Email" type="email" required />
                <x-form-input name="password" label="Password" type="password" required />
                <x-form-input name="password_confirmation" label="Confirm Password" type="password" required />

                <x-button type="submit" class="w-full">Register</x-button>
            </form>

            <p class="mt-6 text-center text-sm">
                <a href="{{ route('login') }}" class="font-medium text-blue-600 hover:text-blue-800 hover:underline">Already registered? Login</a>
            </p>
        </div>
    </div>
</x-layouts.app>
