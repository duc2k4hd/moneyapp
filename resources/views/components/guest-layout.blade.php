@props([
    'pageTitle' => null,
])

@include('layouts.guest', ['pageTitle' => $pageTitle, 'slot' => $slot])
