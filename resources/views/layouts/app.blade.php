{{-- Used by views that @extend a layout. It reuses the shared component so both stay identical. --}}
<x-layouts.app :title="$__env->yieldContent('title', 'Home')">
    @yield('content')
</x-layouts.app>
