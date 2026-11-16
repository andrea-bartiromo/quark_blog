{{-- Kairus — Blog di divulgazione scientifica --}}
@php($seasonalTheme = app(\App\Services\SeasonalThemeResolver::class)->forRequest(request()))
<!DOCTYPE html>
<html lang="it">
<head>
  @include('layouts.partials.head')
</head>

<body @class([$seasonalTheme['class'] ?? null])>

<a href="#main-content" class="skip-link">Vai al contenuto principale</a>

@include('components.header')
@include('components.ticker')
@include('components.category-bar')
@if($seasonalTheme !== null && $seasonalTheme['theme']->theme === 'christmas')
  @include('components.seasonal.christmas-editorial-band')
@endif
@include('components.newsletter-alert')

<main id="main-content" tabindex="-1">
  @yield('content')
</main>

@include('components.footer')
@include('components.cookie-bar')
@include('components.newsletter-popup')

@include('layouts.partials.newsletter-scripts')
@include('partials.saved-articles-script')

@stack('scripts')

</body>
</html>
