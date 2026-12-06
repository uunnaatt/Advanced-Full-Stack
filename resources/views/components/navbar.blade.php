<nav class="navbar">
    <a href="{{ url('/') }}" class="brand">Training Institute</a>
    <div class="nav-links">
        @auth
            <a href="{{ route('courses.index') }}"
               class="{{ request()->routeIs('courses.*') ? 'active' : '' }}">
                Courses
            </a>
            <a href="{{ route('students.index') }}"
               class="{{ request()->routeIs('students.*') ? 'active' : '' }}">
                Students
            </a>
            <span class="nav-user">
                {{ auth()->user()->name }}@if(auth()->user()->isAdmin()) (Admin)@endif
            </span>
            <form action="{{ route('logout') }}" method="POST" class="inline-form">
                @csrf
                <button type="submit" class="btn btn-logout">Log Out</button>
            </form>
        @endauth

        @guest
            <a href="{{ route('register') }}"
               class="{{ request()->routeIs('register') ? 'active' : '' }}">
                Register
            </a>
            <a href="{{ route('login') }}"
               class="{{ request()->routeIs('login') ? 'active' : '' }}">
                Login
            </a>
        @endguest
    </div>
</nav>
