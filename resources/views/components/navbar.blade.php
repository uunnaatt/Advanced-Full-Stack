@php
    $link = 'rounded-md px-3 py-2 text-sm font-medium transition-colors hover:bg-gray-700 hover:text-white';
    $active = 'bg-gray-700 text-white';
    $inactive = 'text-gray-300';
@endphp

<nav class="bg-gray-900 text-white">
    <div class="mx-auto flex w-full flex-col gap-3 px-4 py-3 md:flex-row md:items-center md:justify-between md:px-6 lg:max-w-6xl lg:px-8">
        <a href="{{ url('/') }}" class="text-xl font-bold tracking-tight">Training Institute</a>
        <div class="flex flex-wrap items-center gap-2">
            @auth
                <a href="{{ route('courses.index') }}"
                   class="{{ $link }} {{ request()->routeIs('courses.*') ? $active : $inactive }}">
                    Courses
                </a>
                <a href="{{ route('students.index') }}"
                   class="{{ $link }} {{ request()->routeIs('students.*') ? $active : $inactive }}">
                    Students
                </a>
                <span class="min-w-0 px-3 py-2 text-sm wrap-anywhere text-gray-400">
                    {{ auth()->user()->name }}@if(auth()->user()->isAdmin()) (Admin)@endif
                </span>
                <form action="{{ route('logout') }}" method="POST">
                    @csrf
                    <button type="submit" class="{{ $link }} {{ $inactive }} cursor-pointer">Log Out</button>
                </form>
            @endauth

            @guest
                <a href="{{ route('register') }}"
                   class="{{ $link }} {{ request()->routeIs('register') ? $active : $inactive }}">
                    Register
                </a>
                <a href="{{ route('login') }}"
                   class="{{ $link }} {{ request()->routeIs('login') ? $active : $inactive }}">
                    Login
                </a>
            @endguest
        </div>
    </div>
</nav>
